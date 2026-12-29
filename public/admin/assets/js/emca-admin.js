(() => {
    const keepBrandTheme = () => {
        document.documentElement.setAttribute('data-admin-theme', 'emca');
        document.documentElement.setAttribute('data-color-theme', 'emca');
    };

    keepBrandTheme();

    const moneyFormatter = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 });
    const moneyDigits = (value) => String(value ?? '').replace(/[^\d]/g, '').replace(/^0+(?=\d)/, '');
    const formatMoney = (value) => {
        const digits = moneyDigits(value);

        return digits === '' ? '' : moneyFormatter.format(Number(digits));
    };

    const formatMoneyInput = (input, keepCaret = false) => {
        const caret = keepCaret ? input.selectionStart ?? input.value.length : null;
        const digitsBeforeCaret = caret === null ? 0 : moneyDigits(input.value.slice(0, caret)).length;
        const formatted = formatMoney(input.value);

        if (input.value === formatted) {
            return;
        }

        input.value = formatted;

        if (caret === null) {
            return;
        }

        let position = 0;
        let seen = 0;

        while (position < formatted.length && seen < digitsBeforeCaret) {
            if (/\d/.test(formatted[position])) {
                seen++;
            }

            position++;
        }

        input.setSelectionRange(position, position);
    };

    window.emcaFormatMoney = formatMoney;

    const listPanelSelector = [
        '.app-wrapper .emca-scroll-card',
        '.app-wrapper .emca-data-panel',
        '.app-wrapper .card > .table-responsive',
        '.app-wrapper .card > .card-body > .table-responsive',
    ].join(', ');

    const fillListPanels = () => {
        const footer = document.querySelector('.footer-wrapper');
        const footerHeight = footer ? Math.ceil(footer.getBoundingClientRect().height) : 0;
        const main = document.querySelector('main.app-wrapper');
        const panels = [...document.querySelectorAll(listPanelSelector)].filter((panel) => {
            if (!(panel instanceof HTMLElement)) {
                return false;
            }

            if (panel.classList.contains('emca-fit-content') || panel.closest('.modal, .emca-admin-dashboard, .emca-host-dashboard, form, [hidden]')) {
                return false;
            }

            if (panel.classList.contains('emca-scroll-card') && panel.closest('[class*="col-"]')) {
                return false;
            }

            return panel.getClientRects().length > 0;
        });

        const applyCaps = () => {
            panels.forEach((panel) => {
                panel.style.maxHeight = '';
            });

            const last = panels.at(-1);

            panels.forEach((panel) => {
                const top = panel.getBoundingClientRect().top;
                const card = panel.closest('.card');
                const wrapper = panel.closest('.app-wrapper');
                const extraBelow = card
                    ? Math.max(0, Math.ceil(card.getBoundingClientRect().bottom - panel.getBoundingClientRect().bottom))
                    : 0;
                const cardMargin = card ? Math.ceil(Number.parseFloat(getComputedStyle(card).marginBottom) || 0) : 0;
                const mainPad = wrapper ? Math.ceil(Number.parseFloat(getComputedStyle(wrapper).paddingBottom) || 0) : 0;
                const reserve = panel === last
                    ? extraBelow + cardMargin + mainPad + footerHeight + 4
                    : extraBelow + 20;
                const available = Math.floor(window.innerHeight - top - reserve);

                if (available < 220) {
                    return;
                }

                const cap = panel === last ? available : Math.min(available, Math.round(window.innerHeight * 0.62));
                panel.style.maxHeight = `${cap}px`;
                window.SimpleBar?.instances?.get(panel)?.recalculate();
            });
        };

        main?.classList.remove('emca-list-filled');
        applyCaps();

        const last = panels.at(-1);

        if (main && last && last.scrollHeight > last.clientHeight + 1) {
            main.classList.add('emca-list-filled');
            applyCaps();
        }
    };

    const bindMenubarBackdrop = () => {
        const menubar = document.getElementById('appMenubar');
        const backdrop = document.querySelector('[data-emca-menubar-close]');

        if (!menubar || !backdrop || backdrop.dataset.emcaBound === '1') {
            return;
        }

        backdrop.dataset.emcaBound = '1';

        const sync = () => backdrop.classList.toggle('is-visible', menubar.classList.contains('open'));

        new MutationObserver(sync).observe(menubar, { attributes: true, attributeFilter: ['class'] });
        backdrop.addEventListener('click', () => menubar.classList.remove('open'));
        sync();
    };

    const closeMobileSidebar = () => {
        if (window.innerWidth >= 1200) {
            return;
        }

        document.getElementById('appMenubar')?.classList.remove('open');
        document.querySelectorAll('.app-toggler.active').forEach((toggler) => {
            toggler.classList.remove('active');
        });
    };

    const initPage = () => {
        keepBrandTheme();
        bindMenubarBackdrop();
        closeMobileSidebar();
        fillListPanels();

        if (window.bootstrap?.Tooltip) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
                window.bootstrap.Tooltip.getOrCreateInstance(element);
            });
        }

        document.querySelectorAll('input[data-emca-money]').forEach((input) => formatMoneyInput(input));

        if (window.bootstrap?.Modal) {
            document.querySelectorAll('.modal[data-emca-open="1"]').forEach((modal) => {
                window.bootstrap.Modal.getOrCreateInstance(modal).show();
            });
        }

        highlightEventSection();
        dismissSuccessMessages();
        scrollSidebarToActive();
        scrollEventRailToActive();
    };

    const scrollEventRailToActive = () => {
        const rail = document.querySelector('.emca-event-rail:not([hidden])');
        const scroller = rail?.querySelector('.menubar');
        const active = rail?.querySelector('a.menu-link.active');

        if (!scroller || !active || scroller.scrollWidth <= scroller.clientWidth + 1) {
            return;
        }

        const left = active.offsetLeft - ((scroller.clientWidth - active.offsetWidth) / 2);

        scroller.scrollTo({
            left: Math.max(0, left),
            behavior: 'smooth',
        });
    };

    const scrollSidebarToActive = () => {
        const nav = document.querySelector('.app-navbar');

        if (!nav) {
            return;
        }

        const reveal = () => {
            window.SimpleBar?.instances?.get(nav)?.recalculate();

            const active = [...nav.querySelectorAll('a.menu-link.active')].at(-1);

            if (!active) {
                return;
            }

            const scroller = nav.querySelector('.simplebar-content-wrapper') ?? nav;
            const scrollerBox = scroller.getBoundingClientRect();
            const itemBox = active.getBoundingClientRect();
            const padding = 8;

            if (itemBox.top >= scrollerBox.top + padding && itemBox.bottom <= scrollerBox.bottom - padding) {
                return;
            }

            const top = scroller.scrollTop
                + (itemBox.top - scrollerBox.top)
                - ((scroller.clientHeight - itemBox.height) / 2);

            scroller.scrollTo({
                top: Math.max(0, top),
                behavior: 'smooth',
            });
        };

        const animated = window.jQuery
            ? [...nav.querySelectorAll('.menu-inner')].filter((inner) => window.jQuery(inner).is(':animated'))
            : [];

        if (animated.length === 0) {
            window.requestAnimationFrame(reveal);

            return;
        }

        let remaining = animated.length;

        animated.forEach((inner) => {
            window.jQuery(inner).promise().done(() => {
                remaining -= 1;

                if (remaining === 0) {
                    reveal();
                }
            });
        });
    };

    const dismissSuccessMessages = () => {
        if (!document.body.dataset.emcaLayout?.startsWith('dashboard')) {
            return;
        }

        document.querySelectorAll('.alert-success:not([data-door-result]):not([data-emca-persist])').forEach((message) => {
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

    const highlightEventSection = () => {
        const here = window.location.pathname;

        document.querySelectorAll('.emca-event-rail a[data-emca-event-link]').forEach((link) => {
            const path = new URL(link.href).pathname;
            const on = link.dataset.emcaEventLink === 'overview'
                ? path === here
                : path === here || here.startsWith(`${path}/`);

            link.classList.toggle('active', on);

            if (on) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        document.querySelectorAll('.menubar > li.menu-arrow > a.menu-link').forEach((link) => {
            link.classList.remove('active');
        });

        const links = [...document.querySelectorAll('a[data-emca-section]')];
        const visible = links.filter((link) => document.getElementById(link.dataset.emcaSection));

        if (visible.length === 0) {
            return;
        }

        const line = 96;
        let current = visible[0];

        visible.forEach((link) => {
            const section = document.getElementById(link.dataset.emcaSection);

            if (section.getBoundingClientRect().top <= line) {
                current = link;
            }
        });

        document.querySelectorAll('a[data-emca-event-link]').forEach((link) => {
            link.classList.toggle('active', link === current);
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        window.setTimeout(keepBrandTheme, 0);

        initPage();

        if (!window.emcaSectionSpy) {
            window.emcaSectionSpy = true;
            let frame = 0;

            document.addEventListener('scroll', () => {
                if (frame) {
                    return;
                }

                frame = window.requestAnimationFrame(() => {
                    frame = 0;
                    highlightEventSection();
                });
            }, { passive: true, capture: true });

            window.addEventListener('hashchange', highlightEventSection);
        }
    });

    document.addEventListener('emca:page-load', initPage);
    window.addEventListener('resize', fillListPanels);

    document.addEventListener('click', (event) => {
        if (window.innerWidth >= 1200 || !(event.target instanceof Element)) {
            return;
        }

        if (event.target.closest('#appMenubar [data-bs-toggle="modal"]')) {
            closeMobileSidebar();
            return;
        }

        const link = event.target.closest('#appMenubar a[href]');

        if (!(link instanceof HTMLAnchorElement)) {
            return;
        }

        const href = link.getAttribute('href') || '';

        if (href === '' || href.startsWith('javascript:')) {
            return;
        }

        try {
            const next = new URL(link.href, window.location.href);

            if (next.href.split('#')[0] === window.location.href.split('#')[0]) {
                closeMobileSidebar();
            }
        } catch (error) {
            return;
        }
    });

    document.addEventListener('input', (event) => {
        if (event.target instanceof HTMLInputElement && event.target.hasAttribute('data-emca-money')) {
            formatMoneyInput(event.target, true);
        }
    });

    document.addEventListener('formdata', (event) => {
        event.target.querySelectorAll('input[data-emca-money][name]').forEach((input) => {
            if (!input.disabled) {
                event.formData.set(input.name, moneyDigits(input.value));
            }
        });
    }, true);

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-emca-fill]');

        if (!trigger) {
            return;
        }

        const target = document.querySelector(trigger.dataset.bsTarget);
        const values = JSON.parse(trigger.dataset.emcaFill || '{}');

        if (!target) {
            return;
        }

        const form = target.querySelector('form[data-emca-main]') || target.querySelector('form');
        const fieldRoot = form || target;

        if (form && trigger.dataset.emcaAction) {
            form.action = trigger.dataset.emcaAction;
            form.querySelectorAll('[name="_form_action"]').forEach((field) => {
                field.value = trigger.dataset.emcaAction;
            });
        }

        Object.entries(values).forEach(([name, value]) => {
            fieldRoot.querySelectorAll(`[name="${name}"]`).forEach((field) => {
                if (field.type === 'hidden' && typeof value === 'boolean') {
                    return;
                }

                if (field.type === 'checkbox') {
                    field.checked = Boolean(value);
                } else if (field.type === 'radio') {
                    field.checked = String(field.value) === String(value);
                } else if (field.type === 'file') {
                    field.value = '';
                } else if (field.hasAttribute('data-emca-money')) {
                    field.value = formatMoney(value);
                } else {
                    field.value = value ?? '';
                }
            });

            target.querySelectorAll(`[data-emca-text="${name}"]`).forEach((node) => {
                node.textContent = value ?? '';
            });
        });
    });

    // Confirmations (form[data-emca-confirm]) are handled by resources/js/emca-swal.js.

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (form instanceof HTMLFormElement && form.closest('#messages')) {
            form.classList.add('is-sending');
        }
    });
})();
