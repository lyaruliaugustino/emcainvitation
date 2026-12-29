/**
 * Submits forms in the background, shows a loading state on the button and a page-loading indicator,
 * then swaps the changed parts of the page instead of letting the browser reload it.
 *
 * Markup contract:
 * - body[data-emca-layout]      layouts with the same value swap their regions; a different layout replaces the page.
 * - body[data-emca-swap="all"]  replace every [data-emca-region]; otherwise only the region around the form.
 * - [data-emca-region="name"]   parts of the page that are replaced after a submit.
 * - [data-emca-sync="name"]     small pieces outside the regions (wallet chip, badges, menu) refreshed when they change.
 * - form[data-emca-native]      submit normally, with the loading state only.
 * - script[data-emca-rerun]     external page script that must run again after a swap.
 */
(() => {
    if (window.emcaAjax) {
        return;
    }

    const config = document.currentScript?.dataset ?? {};
    const messages = {
        error: config.error || 'Something went wrong. Please try again.',
        offline: config.offline || 'We could not reach the server. Check your connection and try again.',
        expired: config.expired || 'Your session expired. Reloading the page…',
        throttled: config.throttled || 'Too many attempts. Wait a moment and try again.',
        forbidden: config.forbidden || 'You are not allowed to do that.',
        close: config.close || 'Close',
    };

    const stripHash = (url) => url.split('#')[0];
    const hashFrom = (url) => {
        try {
            return new URL(url, window.location.href).hash;
        } catch (error) {
            return '';
        }
    };
    const scrollToHash = (url) => {
        const hash = hashFrom(url);

        if (! hash || hash === '#') {
            return false;
        }

        const target = document.getElementById(decodeURIComponent(hash.slice(1)));

        if (! target) {
            return false;
        }

        target.scrollIntoView();

        return true;
    };
    let renderedUrl = stripHash(window.location.href);
    const loadedScripts = new Set(
        [...document.querySelectorAll('script[src]')].map((script) => new URL(script.getAttribute('src'), window.location.href).href),
    );
    const isRuntimeStyle = (style) => {
        const css = style.textContent || '';

        return css.includes('.swal2-container')
            || css.includes('.apexcharts-')
            || css.includes('.flatpickr-');
    };
    const markPageStyles = (root = document) => {
        root.querySelectorAll('style').forEach((style) => {
            if (! isRuntimeStyle(style)) {
                style.setAttribute('data-emca-page-style', '1');
            }
        });
    };

    markPageStyles();
    let serverBodyClasses = [...document.body.classList];
    const menuSignature = (menu) => [...menu.querySelectorAll('a, button')]
        .map((link) => `${link.getAttribute('href') ?? ''}|${link.textContent.replace(/\s+/g, ' ').trim()}`)
        .join('\n');
    const keepMenuLinksInSameTab = (root = document) => {
        root.querySelectorAll('.menubar a[href]').forEach((link) => {
            try {
                if (new URL(link.href, window.location.href).origin === window.location.origin) {
                    link.removeAttribute('target');
                    link.removeAttribute('rel');
                }
            } catch (error) {
                return;
            }
        });
    };

    const progress = (() => {
        let bar = null;
        let clickTimer = null;
        let finishTimer = null;
        let clickActive = false;
        let active = 0;

        const element = () => {
            if (!bar || !bar.isConnected) {
                bar = document.createElement('div');
                bar.className = 'emca-progress';
                bar.setAttribute('aria-hidden', 'true');
                bar.innerHTML = `<div class="emca-progress-dots">${Array.from({ length: 11 }, () => '<span class="emca-progress-dot"></span>').join('')}</div>`;
                document.body.appendChild(bar);
            }

            return bar;
        };

        const show = () => {
            const indicator = element();

            window.clearTimeout(finishTimer);
            indicator.classList.remove('is-done');
            indicator.classList.add('is-active');
        };

        const hide = () => {
            if (active > 0 || clickActive) {
                return;
            }

            const indicator = element();
            indicator.classList.remove('is-active');
            indicator.classList.add('is-done');
            window.clearTimeout(finishTimer);
            finishTimer = window.setTimeout(() => {
                if (active === 0 && !clickActive) {
                    indicator.classList.remove('is-done');
                }
            }, 420);
        };

        return {
            start() {
                active++;
                show();
            },
            done() {
                active = Math.max(0, active - 1);

                hide();
            },
            flash(duration = 800) {
                clickActive = true;
                show();
                window.clearTimeout(clickTimer);
                clickTimer = window.setTimeout(() => {
                    clickActive = false;
                    hide();
                }, duration);
            },
            isActive() {
                return active > 0 || clickActive;
            },
            reset() {
                active = 0;
                clickActive = false;
                window.clearTimeout(clickTimer);
                window.clearTimeout(finishTimer);
                bar?.classList.remove('is-active', 'is-done');
            },
        };
    })();

    const setLoading = (button, loading) => {
        if (!(button instanceof HTMLElement)) {
            return;
        }

        if (loading) {
            if (button.classList.contains('emca-is-loading')) {
                return;
            }

            button.style.setProperty('--emca-spinner-color', window.getComputedStyle(button).color);
            button.style.setProperty('--emca-loading-width', `${button.offsetWidth}px`);

            if (button instanceof HTMLButtonElement) {
                const spinner = document.createElement('span');
                spinner.className = 'emca-btn-spinner';
                spinner.setAttribute('aria-hidden', 'true');
                button.appendChild(spinner);
            }

            button.classList.add('emca-is-loading');
            button.setAttribute('aria-busy', 'true');
            button.setAttribute('aria-disabled', 'true');

            return;
        }

        button.classList.remove('emca-is-loading');
        button.removeAttribute('aria-busy');
        button.removeAttribute('aria-disabled');
        button.style.removeProperty('--emca-spinner-color');
        button.style.removeProperty('--emca-loading-width');
        button.querySelectorAll(':scope > .emca-btn-spinner').forEach((spinner) => spinner.remove());
    };

    const toast = (message, tone = 'error') => {
        let stack = document.querySelector('.emca-toast-stack');

        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'emca-toast-stack';
            stack.setAttribute('aria-live', 'assertive');
            document.body.appendChild(stack);
        }

        const item = document.createElement('div');
        item.className = `emca-toast emca-toast-${tone}`;
        item.setAttribute('role', 'alert');
        item.innerHTML = '<span class="emca-toast-icon" aria-hidden="true"></span><span class="emca-toast-text"></span><button type="button" class="emca-toast-close"></button>';
        item.querySelector('.emca-toast-text').textContent = message;
        item.querySelector('.emca-toast-close').setAttribute('aria-label', messages.close);
        item.querySelector('.emca-toast-close').textContent = '×';

        const dismiss = () => {
            item.classList.remove('is-visible');
            window.setTimeout(() => item.remove(), 250);
        };

        item.querySelector('.emca-toast-close').addEventListener('click', dismiss);
        stack.appendChild(item);
        window.requestAnimationFrame(() => item.classList.add('is-visible'));
        window.setTimeout(dismiss, 3000);
    };

    const dismissFlashes = () => {
        document.querySelectorAll('[data-emca-dismiss]').forEach((message) => {
            if (message.dataset.emcaDismissReady === '1') {
                return;
            }

            message.dataset.emcaDismissReady = '1';
            window.setTimeout(() => {
                message.style.transition = 'opacity 0.2s ease';
                message.style.setProperty('opacity', '0', 'important');
                window.setTimeout(() => message.remove(), 200);
            }, 3000);
        });
    };

    const closeOpenModals = () => {
        const openIds = [];

        document.querySelectorAll('.modal.show').forEach((modal) => {
            if (modal.id) {
                openIds.push(modal.id);
            }

            modal.classList.remove('fade');
            window.bootstrap?.Modal?.getInstance(modal)?.hide();
        });

        document.querySelectorAll('.modal-backdrop').forEach((backdrop) => backdrop.remove());
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');

        return openIds;
    };

    const scriptPath = (absolute) => new URL(absolute, window.location.href).pathname;

    const libraryAlreadyOnPage = (absolute) => {
        const path = scriptPath(absolute);

        if (window.jQuery && /\/jquery(?:\.min)?\.js$/i.test(path)) {
            return true;
        }

        return Boolean(window.bootstrap && /\/bootstrap(?:\.min)?\.js$/i.test(path));
    };

    const scriptCanBindBootstrap = (absolute) => /\/(?:bootstrap(?:\.min)?\.js|global\.min\.js)$/i.test(scriptPath(absolute));

    const isBootstrapListener = (listener) => Boolean(
        listener
        && typeof listener.uidEvent === 'string'
        && typeof listener.callable === 'function',
    );

    const withSingleBootstrap = async (absolute, load) => {
        if (! window.bootstrap || ! absolute || ! scriptCanBindBootstrap(absolute)) {
            return load();
        }

        const existing = window.bootstrap;
        const added = [];
        const original = document.addEventListener;

        document.addEventListener = function (type, listener, options) {
            added.push({ type, listener, options });

            return original.call(this, type, listener, options);
        };

        try {
            return await load();
        } finally {
            document.addEventListener = original;
            added.forEach(({ type, listener, options }) => {
                if (isBootstrapListener(listener)) {
                    document.removeEventListener(type, listener, options);
                }
            });
            window.bootstrap = existing;
        }
    };

    const waitForScript = (live) => new Promise((resolve) => {
        let settled = false;
        const finish = (loaded) => {
            if (settled) {
                return;
            }

            settled = true;
            window.clearTimeout(timer);
            resolve(loaded);
        };
        const timer = window.setTimeout(() => finish(false), 8000);

        live.addEventListener('load', () => finish(true), { once: true });
        live.addEventListener('error', () => finish(false), { once: true });
    });

    const runScripts = async (scripts) => {
        if (scripts.length === 0) {
            return;
        }

        const originalDocumentListener = document.addEventListener;
        const originalWindowListener = window.addEventListener;
        const runNow = (original, target) => function (type, listener, options) {
            if (type === 'DOMContentLoaded' || type === 'load') {
                window.queueMicrotask(() => {
                    const event = new Event(type);

                    typeof listener === 'function' ? listener.call(target, event) : listener?.handleEvent?.(event);
                });

                return undefined;
            }

            return original.call(this, type, listener, options);
        };

        document.addEventListener = runNow(originalDocumentListener, document);
        window.addEventListener = runNow(originalWindowListener, window);

        try {
            for (const inert of scripts) {
                if (!inert.isConnected) {
                    continue;
                }

                const type = (inert.getAttribute('type') || '').toLowerCase();

                if (type && !['text/javascript', 'application/javascript', 'module'].includes(type)) {
                    continue;
                }

                const source = inert.getAttribute('src');

                if (source) {
                    const absolute = new URL(source, window.location.href).href;

                    if ((loadedScripts.has(absolute) && !inert.hasAttribute('data-emca-rerun'))
                        || libraryAlreadyOnPage(absolute)) {
                        loadedScripts.add(absolute);
                        continue;
                    }

                    loadedScripts.add(absolute);
                }

                const live = document.createElement('script');
                [...inert.attributes].forEach((attribute) => live.setAttribute(attribute.name, attribute.value));
                live.textContent = inert.textContent;

                const loaded = source ? waitForScript(live) : null;

                if (source) {
                    live.async = false;
                }

                await withSingleBootstrap(source ? new URL(source, window.location.href).href : '', async () => {
                    inert.replaceWith(live);

                    if (loaded) {
                        await loaded;
                    }
                });
            }
        } finally {
            await Promise.resolve();
            document.addEventListener = originalDocumentListener;
            window.addEventListener = originalWindowListener;
        }
    };

    const syncHead = (doc) => {
        document.title = doc.title || document.title;

        const present = new Set(
            [...document.head.querySelectorAll('link[rel="stylesheet"]')].map((link) => link.href),
        );

        doc.head.querySelectorAll('link[rel="stylesheet"]').forEach((link) => {
            const href = new URL(link.getAttribute('href'), window.location.href).href;

            if (!present.has(href)) {
                document.head.appendChild(document.importNode(link, true));
            }
        });
    };

    const stylesheetHref = (link) => new URL(link.getAttribute('href'), window.location.href).href;

    const replaceHeadForLayout = async (doc) => {
        document.title = doc.title || document.title;

        [...document.documentElement.attributes].forEach((attribute) => {
            if (attribute.name === 'data-app-sidebar') {
                return;
            }

            if (! doc.documentElement.hasAttribute(attribute.name)) {
                document.documentElement.removeAttribute(attribute.name);
            }
        });
        [...doc.documentElement.attributes].forEach((attribute) => {
            document.documentElement.setAttribute(attribute.name, attribute.value);
        });

        const wantedStyles = [...doc.head.querySelectorAll('link[rel="stylesheet"]')];
        const wantedHrefs = new Set(wantedStyles.map(stylesheetHref));

        document.head.querySelectorAll('link[rel="stylesheet"]').forEach((link) => {
            if (! wantedHrefs.has(link.href)) {
                link.remove();
            }
        });

        const presentStyles = new Set(
            [...document.head.querySelectorAll('link[rel="stylesheet"]')].map((link) => link.href),
        );

        wantedStyles.forEach((link) => {
            if (! presentStyles.has(stylesheetHref(link))) {
                document.head.appendChild(document.importNode(link, true));
            }
        });

        // Keep styles that libraries inject at runtime, such as SweetAlert2.
        // Those scripts do not run again after a layout swap, so dropping the
        // style leaves the alert unstyled at the bottom of the page.
        document.head.querySelectorAll('style[data-emca-page-style]').forEach((style) => style.remove());
        doc.head.querySelectorAll('style').forEach((style) => {
            const copy = document.importNode(style, true);
            copy.setAttribute('data-emca-page-style', '1');
            document.head.appendChild(copy);
        });

        for (const inert of doc.head.querySelectorAll('script')) {
            const source = inert.getAttribute('src');

            if (! source) {
                continue;
            }

            const absolute = new URL(source, window.location.href).href;

            if (loadedScripts.has(absolute) || libraryAlreadyOnPage(absolute)) {
                loadedScripts.add(absolute);
                continue;
            }

            loadedScripts.add(absolute);

            const live = document.createElement('script');
            [...inert.attributes].forEach((attribute) => live.setAttribute(attribute.name, attribute.value));
            live.async = false;

            const loaded = await withSingleBootstrap(absolute, async () => {
                document.head.appendChild(live);

                return waitForScript(live);
            });

            if (! loaded) {
                return false;
            }
        }

        return true;
    };

    const rememberHistory = (finalUrl) => {
        if (finalUrl === window.location.href) {
            return;
        }

        if (stripHash(new URL(finalUrl).href) === stripHash(new URL(renderedUrl, window.location.href).href)) {
            window.history.replaceState(window.history.state, '', finalUrl);
        } else {
            window.history.pushState({ emca: true }, '', finalUrl);
        }
    };

    const adoptDocument = async (doc, finalUrl) => {
        if (! doc.body?.dataset.emcaLayout) {
            return false;
        }

        closeOpenModals();

        if (! await replaceHeadForLayout(doc)) {
            return false;
        }

        document.body.replaceWith(document.importNode(doc.body, true));
        serverBodyClasses = [...document.body.classList];
        rememberHistory(finalUrl);
        renderedUrl = stripHash(finalUrl);
        keepMenuLinksInSameTab();
        await runScripts([...document.body.querySelectorAll('script')]);
        document.dispatchEvent(new CustomEvent('emca:page-load', { detail: { url: finalUrl } }));
        dismissFlashes();
        if (! scrollToHash(finalUrl)) {
            window.scrollTo({ top: 0 });
        }

        return true;
    };

    const syncPieces = (doc, pathChanged) => {
        document.querySelectorAll('[data-emca-sync]').forEach((current) => {
            const key = current.dataset.emcaSync;
            const next = doc.querySelector(`[data-emca-sync="${key}"]`);

            if (!next) {
                return;
            }

            if (key === 'menu') {
                if (!pathChanged && menuSignature(current) === menuSignature(next)) {
                    return;
                }

                current.replaceWith(document.importNode(next, true));

                if (typeof window.initSidebarMenu === 'function') {
                    window.initSidebarMenu();
                }

                return;
            }

            if (current.outerHTML !== next.outerHTML) {
                current.replaceWith(document.importNode(next, true));
            }
        });
    };

    const scrollToFeedback = (regions, pathChanged) => {
        if (pathChanged) {
            window.scrollTo({ top: 0 });

            return;
        }

        if (document.querySelector('.modal[data-emca-open="1"]')) {
            return;
        }

        const feedback = regions
            .map((region) => region.querySelector('.alert, .is-invalid, .form-error, .invalid-feedback.d-block'))
            .find(Boolean);

        if (!feedback) {
            return;
        }

        const box = feedback.getBoundingClientRect();

        if (box.top < 80 || box.bottom > window.innerHeight) {
            feedback.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    };

    const swap = async (doc, form, finalUrl) => {
        const swapAll = document.body.dataset.emcaSwap === 'all';
        const names = swapAll
            ? [...document.querySelectorAll('[data-emca-region]')].map((region) => region.dataset.emcaRegion)
            : [form?.closest('[data-emca-region]')?.dataset.emcaRegion].filter(Boolean);
        const pairs = names.map((name) => [
            document.querySelector(`[data-emca-region="${name}"]`),
            doc.querySelector(`[data-emca-region="${name}"]`),
        ]);

        if (pairs.length === 0 || pairs.some(([current, next]) => !current || !next)) {
            return false;
        }

        const previousPath = renderedUrl;
        const pathChanged = new URL(finalUrl).pathname !== new URL(previousPath).pathname;
        const reopened = closeOpenModals();

        syncHead(doc);

        if (swapAll) {
            document.body.classList.remove(...serverBodyClasses);
            serverBodyClasses = [...doc.body.classList];
            document.body.classList.add(...serverBodyClasses);
        }

        const regions = pairs.map(([current, next]) => {
            const imported = document.importNode(next, true);
            current.replaceWith(imported);

            return imported;
        });

        if (finalUrl !== window.location.href) {
            if (stripHash(new URL(finalUrl).href) === stripHash(new URL(previousPath, window.location.href).href)) {
                window.history.replaceState(window.history.state, '', finalUrl);
            } else {
                window.history.pushState({ emca: true }, '', finalUrl);
            }
        }

        renderedUrl = stripHash(finalUrl);
        syncPieces(doc, pathChanged);
        keepMenuLinksInSameTab();

        reopened.forEach((id) => {
            const modal = document.getElementById(id);

            if (modal?.dataset.emcaOpen === '1' && modal.classList.contains('fade')) {
                modal.classList.remove('fade');
                modal.addEventListener('shown.bs.modal', () => modal.classList.add('fade'), { once: true });
            }
        });

        await runScripts(regions.flatMap((region) => [...region.querySelectorAll('script')]));

        document.dispatchEvent(new CustomEvent('emca:page-load', { detail: { url: finalUrl } }));
        dismissFlashes();
        window.ScrollTrigger?.refresh?.();
        scrollToFeedback(regions, pathChanged);
        scrollToHash(finalUrl);

        return true;
    };

    const download = async (response) => {
        const disposition = response.headers.get('content-disposition') || '';
        const match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition);
        const link = document.createElement('a');
        const url = URL.createObjectURL(await response.blob());

        link.href = url;
        link.download = match ? decodeURIComponent(match[1]) : '';
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    };

    const failureMessage = (status) => {
        if (status === 429) {
            return messages.throttled;
        }

        if (status === 403) {
            return messages.forbidden;
        }

        return messages.error;
    };

    const handleResponse = async (response, form, requestUrl) => {
        const responseUrl = response.url || requestUrl;
        const finalUrl = stripHash(responseUrl) + (hashFrom(requestUrl) || hashFrom(responseUrl));
        const type = response.headers.get('content-type') || '';

        if (response.status === 419) {
            toast(messages.expired, 'info');
            window.setTimeout(() => window.location.reload(), 1400);

            return 'leaving';
        }

        if (/attachment/i.test(response.headers.get('content-disposition') || '')) {
            await download(response);

            return 'done';
        }

        if (!type.includes('text/html')) {
            if (!response.ok) {
                toast(failureMessage(response.status));

                return 'done';
            }

            if (/attachment/i.test(response.headers.get('content-disposition') || '') || type.includes('text/csv') || type.includes('octet-stream')) {
                await download(response);

                return 'done';
            }

            window.location.assign(finalUrl);

            return 'leaving';
        }

        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const sameLayout = doc.body?.dataset.emcaLayout && doc.body.dataset.emcaLayout === document.body.dataset.emcaLayout;

        if (!sameLayout) {
            if (!response.ok) {
                toast(failureMessage(response.status));

                return 'done';
            }

            // Marketing pages load Insectra Bootstrap and jQuery. The host panel
            // loads the admin bundle. Keep the copy already on the page so a
            // layout swap does not bind each dropdown twice.
            if (await adoptDocument(doc, finalUrl)) {
                return 'done';
            }

            window.location.assign(finalUrl);

            return 'leaving';
        }

        if (await swap(doc, form, finalUrl)) {
            return 'done';
        }

        window.location.assign(finalUrl);

        return 'leaving';
    };

    const defaultSubmitter = (form) => form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]')
        ?? (form.id ? document.querySelector(`button[form="${form.id}"][type="submit"], button[form="${form.id}"]:not([type])`) : null);

    const buildFormData = (form, submitter) => {
        try {
            return new FormData(form, submitter ?? undefined);
        } catch {
            const data = new FormData(form);

            if (submitter?.name) {
                data.append(submitter.name, submitter.value);
            }

            return data;
        }
    };

    const submit = async (form, submitter, method) => {
        const action = submitter?.hasAttribute('formaction') ? submitter.formAction : form.action;
        const requestUrl = new URL(action || window.location.href, window.location.href);

        if (requestUrl.origin !== window.location.origin) {
            HTMLFormElement.prototype.submit.call(form);

            return;
        }

        const data = buildFormData(form, submitter);
        const init = {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'text/html, application/xhtml+xml',
                'X-Emca-Layout': document.body.dataset.emcaLayout,
                'X-Emca-Swap': '1',
            },
        };

        if (method === 'GET') {
            requestUrl.search = new URLSearchParams(
                [...data].filter(([, value]) => typeof value === 'string'),
            ).toString();
        } else {
            init.body = data;
        }

        form.dataset.emcaBusy = '1';
        form.classList.add('emca-form-busy');
        document.documentElement.classList.add('emca-busy');
        setLoading(submitter, true);
        progress.start();

        let outcome = 'done';

        try {
            const response = await window.fetch(requestUrl.href, init);
            outcome = await handleResponse(response, form, requestUrl.href);
        } catch (error) {
            console.error(error);
            toast(messages.offline);
        } finally {
            if (outcome !== 'leaving') {
                delete form.dataset.emcaBusy;
                form.classList.remove('emca-form-busy');
                document.documentElement.classList.remove('emca-busy');
                setLoading(submitter, false);
                progress.done();
            }
        }
    };

    const hideNearestDropdown = (from) => {
        const dropdown = from.closest('.dropdown');
        const toggle = dropdown?.querySelector('[data-bs-toggle="dropdown"]');

        if (! toggle || ! window.bootstrap?.Dropdown) {
            return;
        }

        window.bootstrap.Dropdown.getInstance(toggle)?.hide();
    };

    const waitForEmcaConfirm = async () => {
        if (typeof window.emcaConfirm === 'function') {
            return window.emcaConfirm;
        }

        for (let attempt = 0; attempt < 100; attempt += 1) {
            await new Promise((resolve) => window.setTimeout(resolve, 50));

            if (typeof window.emcaConfirm === 'function') {
                return window.emcaConfirm;
            }
        }

        return null;
    };

    const afterDropdownClosed = () => new Promise((resolve) => {
        window.requestAnimationFrame(() => {
            window.setTimeout(resolve, 180);
        });
    });

    // Host + admin Sign out: always SweetAlert (never the browser confirm box).
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-emca-sign-out]');

        if (! (button instanceof HTMLElement)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        const form = button.closest('form[data-emca-sign-out-form]');

        if (! (form instanceof HTMLFormElement) || form.dataset.emcaBusy === '1') {
            return;
        }

        hideNearestDropdown(button);

        afterDropdownClosed()
            .then(() => waitForEmcaConfirm())
            .then(async (confirmFn) => {
                if (typeof confirmFn !== 'function') {
                    console.error('emcaConfirm is not available; sign out was cancelled.');

                    return false;
                }

                try {
                    return await confirmFn({
                        title: form.dataset.emcaConfirmTitle || undefined,
                        text: form.dataset.emcaConfirm,
                        confirmButtonText: form.dataset.emcaConfirmOk || undefined,
                        cancelButtonText: form.dataset.emcaConfirmCancel || undefined,
                        target: 'body',
                    });
                } catch (error) {
                    console.error(error);

                    return confirmFn({
                        title: form.dataset.emcaConfirmTitle || undefined,
                        text: form.dataset.emcaConfirm,
                        confirmButtonText: form.dataset.emcaConfirmOk || undefined,
                        cancelButtonText: form.dataset.emcaConfirmCancel || undefined,
                        target: 'body',
                    });
                }
            })
            .then((confirmed) => {
                if (! confirmed) {
                    return;
                }

                form.dataset.emcaConfirmed = '1';

                if (canSwapPages()) {
                    submit(form, button, 'POST');

                    return;
                }

                form.dataset.emcaBusy = '1';
                progress.start();
                HTMLFormElement.prototype.submit.call(form);
            });
    });

    const canSwapPages = () => document.body.dataset.emcaLayout
        && document.body.dataset.emcaSwap === 'all'
        && typeof window.fetch === 'function';

    let createModalRequest = null;

    const refreshCreateModal = () => {
        const modal = document.getElementById('createEventModal');
        const form = modal?.querySelector('form');

        if (!form) {
            return;
        }

        const draftKey = form.dataset.eventDraftKey;
        const keepValues = Boolean(draftKey && window.sessionStorage.getItem(draftKey))
            || modal?.dataset.emcaOpen === '1';

        if (!keepValues) {
            form.reset();
        }

        form.querySelector('[data-organization-host-toggle]')?.dispatchEvent(new Event('change'));
        form.dispatchEvent(new Event('input'));
        form.dispatchEvent(new Event('change'));
    };

    const loadCreateModal = async () => {
        if (document.getElementById('createEventModal')) {
            return document.getElementById('createEventModal');
        }

        const url = document.body.dataset.emcaCreateModalUrl;
        const pending = document.querySelector('[data-emca-create-modal="pending"]');

        if (!url || !pending) {
            return null;
        }

        if (!createModalRequest) {
            createModalRequest = window.fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html, application/xhtml+xml' },
            }).then(async (response) => {
                if (!response.ok) {
                    throw new Error('create-modal');
                }

                return response.text();
            }).finally(() => {
                createModalRequest = null;
            });
        }

        const html = await createModalRequest;
        const holder = document.createElement('div');
        holder.innerHTML = html;
        const nodes = [...holder.childNodes];
        pending.replaceWith(...nodes);
        await runScripts(nodes.flatMap((node) => (
            node instanceof Element
                ? [...(node.matches('script') ? [node] : []), ...node.querySelectorAll('script')]
                : []
        )));
        document.dispatchEvent(new CustomEvent('emca:page-load', { detail: { url: window.location.href } }));

        return document.getElementById('createEventModal');
    };

    document.addEventListener('click', async (event) => {
        const trigger = event.target instanceof Element
            ? event.target.closest('[data-bs-target="#createEventModal"]')
            : null;

        if (!(trigger instanceof HTMLElement) || document.getElementById('createEventModal')) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        setLoading(trigger, true);
        progress.start();

        try {
            const modal = await loadCreateModal();

            if (!modal || !window.bootstrap?.Modal) {
                window.location.assign(trigger.getAttribute('href') || document.body.dataset.emcaCreateEventUrl || document.body.dataset.emcaCreateModalUrl);

                return;
            }

            refreshCreateModal();
            window.bootstrap.Modal.getOrCreateInstance(modal).show();
        } catch (error) {
            console.error(error);
            toast(messages.offline);
        } finally {
            setLoading(trigger, false);
            progress.done();
        }
    }, true);

    const visit = async (url, trigger) => {
        document.documentElement.classList.add('emca-busy');
        setLoading(trigger, true);
        progress.start();

        let outcome = 'done';

        try {
            const response = await window.fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/html, application/xhtml+xml',
                    'X-Emca-Layout': document.body.dataset.emcaLayout,
                    'X-Emca-Swap': '1',
                },
            });
            outcome = await handleResponse(response, trigger, url);
        } catch (error) {
            console.error(error);
            toast(messages.offline);
            window.location.assign(url);
            outcome = 'leaving';
        } finally {
            if (outcome !== 'leaving') {
                document.documentElement.classList.remove('emca-busy');
                setLoading(trigger, false);
                progress.done();
            }
        }
    };

    document.addEventListener('click', (event) => {
        const control = event.target instanceof Element
            ? event.target.closest('a')
            : null;

        if (!(control instanceof HTMLAnchorElement)
            || control.matches(':disabled')
            || control.getAttribute('aria-disabled') === 'true'
            || !control.href
            || control.hasAttribute('download')
            || control.hasAttribute('data-emca-native')
            || control.hasAttribute('data-emca-canva-open')
            || control.hasAttribute('data-bs-toggle')
            || (control.target && control.target !== '_self' && !control.closest('.menubar'))
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
            || event.button !== 0) {
            return;
        }

        const nextUrl = new URL(control.href, window.location.href);

        if (!['http:', 'https:'].includes(nextUrl.protocol)
            || nextUrl.origin !== window.location.origin
            || nextUrl.href.split('#')[0] === window.location.href.split('#')[0]) {
            return;
        }

        if (event.defaultPrevented) {
            return;
        }

        if (canSwapPages()) {
            event.preventDefault();
            visit(nextUrl.href, control);

            return;
        }

        progress.start();
        window.addEventListener('pagehide', () => progress.done(), { once: true });
    });

    window.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
            return;
        }

        // SweetAlert (emca-swal) owns data-emca-confirm; do not mark busy until the user accepts.
        if (form.dataset.emcaConfirm && form.dataset.emcaConfirmed !== '1') {
            return;
        }

        if (form.dataset.emcaBusy === '1') {
            event.preventDefault();

            return;
        }

        const submitter = event.submitter ?? defaultSubmitter(form);
        const method = (submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'GET').toUpperCase();
        const target = submitter?.getAttribute('formtarget') || form.getAttribute('target');

        if (method === 'DIALOG' || (target && target !== '_self')) {
            return;
        }

        const canSwap = document.body.dataset.emcaLayout
            && (document.body.dataset.emcaSwap === 'all' || form.closest('[data-emca-region]'))
            && typeof window.fetch === 'function';

        if (form.hasAttribute('data-emca-native') || !canSwap) {
            form.dataset.emcaBusy = '1';
            setLoading(submitter, true);
            progress.start();

            return;
        }

        event.preventDefault();
        submit(form, submitter, method);
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        document.querySelectorAll('form[data-emca-busy]').forEach((form) => delete form.dataset.emcaBusy);
        document.querySelectorAll('.emca-is-loading').forEach((button) => setLoading(button, false));
        progress.reset();
    });

    window.addEventListener('popstate', () => {
        if (stripHash(window.location.href) !== renderedUrl) {
            window.location.reload();
        }
    });

    keepMenuLinksInSameTab();
    document.addEventListener('emca:page-load', () => keepMenuLinksInSameTab());
    dismissFlashes();

    window.emcaAjax = { toast, progress, setLoading, dismissFlashes, visit };
})();
