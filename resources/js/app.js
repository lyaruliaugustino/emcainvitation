import jsQR from 'jsqr';
import './emca-swal';
import { bindCardSlotInteractions } from './card-slots';
import { setupLivePreviews } from './live-card-preview';

window.emcaBindCardSlotInteractions = bindCardSlotInteractions;

/**
 * The searchable card list on the Edit invitation page, where every card is already on the page.
 */
const setupTemplateList = (form, onChange) => {
    const picker = form.querySelector('[data-template-picker]');
    const search = picker?.querySelector('[data-template-select-search]');
    const toggle = picker?.querySelector('[data-template-menu-toggle]');
    const menu = picker?.querySelector('[data-template-results]');
    const emptyNote = picker?.querySelector('[data-template-select-empty]');

    if (!search || !menu) {
        return;
    }

    const render = (open, query = '') => {
        let visibleCount = 0;

        menu.querySelectorAll('[data-template-choice]').forEach((choice) => {
            const matches = (choice.dataset.templateName ?? '').includes(query);

            choice.hidden = !matches;
            visibleCount += matches ? 1 : 0;
        });

        const none = menu.querySelector('[data-template-none]');

        if (none) {
            none.hidden = query !== '';
        }

        menu.hidden = !open;
        search.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle?.setAttribute('aria-expanded', open ? 'true' : 'false');

        if (emptyNote) {
            emptyNote.hidden = !open || query === '' || visibleCount > 0;
        }
    };

    toggle?.addEventListener('click', () => {
        const open = menu.hidden;

        render(open);

        if (open) {
            search.focus();
        }
    });
    search.addEventListener('focus', () => search.select());
    search.addEventListener('input', () => {
        const query = search.value.trim().toLowerCase();

        if (query === '') {
            const none = menu.querySelector('[data-template-none] input');

            if (none) {
                none.checked = true;
            }

            onChange();
        }

        render(query !== '', query);
    });
    menu.addEventListener('change', (event) => {
        const label = event.target.closest('[data-template-choice]')?.querySelector('span')?.textContent.trim() ?? '';

        search.value = label;
        render(false);
        onChange();
    });
    document.addEventListener('click', (event) => {
        if (!menu.hidden && !picker.contains(event.target)) {
            render(false);
        }
    });
    render(false);
};

const setupEventCreationForms = () => {
    document.querySelectorAll('form[data-event-form]').forEach((form) => {
        if (form.dataset.eventFormReady === '1') {
            return;
        }

        form.dataset.eventFormReady = '1';

        const organizationToggle = form.querySelector('input[data-organization-host-toggle]');
        const organizationPanel = form.querySelector('[data-organization-host-panel]');
        const organizationInput = organizationPanel?.querySelector('[name="organization_name"]');
        const colorList = form.querySelector('[data-dress-code-color-list]');
        const colorTemplate = form.querySelector('[data-dress-code-color-template]');
        const colorAddButton = form.querySelector('[data-add-dress-code-color]');
        const previewCard = form.querySelector('[data-preview-card]');
        const templatePicker = form.querySelector('[data-template-picker]');
        const templateSearch = form.querySelector('[data-template-select-search]');
        const templateMenu = form.querySelector('[data-template-results]');
        const templateTile = form.querySelector('template[data-template-tile]');
        const templateFoot = form.querySelector('[data-template-foot]');
        const moveTextButton = form.querySelector('[data-move-text]');
        const templateEmpty = form.querySelector('[data-template-select-empty]');
        const slotsInput = form.querySelector('[data-create-slots]');
        const slotKey = form.querySelector('[data-create-slot-key]');
        const slotTop = form.querySelector('[data-create-slot-top]');
        const slotLeft = form.querySelector('[data-create-slot-left]');
        const slotWidth = form.querySelector('[data-create-slot-width]');
        const slotHeight = form.querySelector('[data-create-slot-height]');
        const slotAlign = form.querySelector('[data-create-slot-align]');
        const canPlace = Boolean(slotsInput && previewCard);
        // The New event window keeps the card clean until the host asks to move the text.
        let movingText = canPlace && !moveTextButton;
        let templatesLoadedFor = null;
        let templateQuery = '';
        const selectedTemplateId = () => form.querySelector('[name="invitation_template_id"]:checked')?.value
            || form.querySelector('[name="invitation_template_id"]')?.value
            || '';
        const previewTemplates = form.dataset.previewTemplates ? JSON.parse(form.dataset.previewTemplates) : {};
        const templateSource = templatePicker?.dataset.templateSource || '';
        let templateFetchId = 0;
        let templateFetchTimer = null;
        const previewDefault = form.dataset.previewDefault ? JSON.parse(form.dataset.previewDefault) : {};
        const slotDefaults = form.dataset.previewSlotDefaults ? JSON.parse(form.dataset.previewSlotDefaults) : {};
        let nextColorIndex = colorList?.querySelectorAll('[data-dress-code-color-row]').length || 0;
        let slots = (() => {
            if (!slotsInput) {
                return { ...slotDefaults };
            }

            try {
                return { ...slotDefaults, ...JSON.parse(slotsInput.value || '{}') };
            } catch (error) {
                return { ...slotDefaults };
            }
        })();
        let activeSlotKey = slotKey?.value || 'headline';
        let lastTemplateId = selectedTemplateId();
        let slotBindings = null;
        const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
        const round = (value) => Math.round(value * 2) / 2;

        const readValue = (name) => {
            const field = form.querySelector(`[name="${name}"]`);

            return field && !field.disabled ? field.value.trim() : '';
        };
        const categoryWording = form.dataset.categoryWording ? JSON.parse(form.dataset.categoryWording) : {};
        const placeholderCopy = {
            title: form.dataset.previewPlaceholderTitle || 'Event title',
            when: form.dataset.previewPlaceholderWhen || 'Your date and time',
            venue: form.dataset.previewPlaceholderVenue || 'Your venue',
            guest: form.dataset.previewPlaceholderGuest || "A guest's name",
            hosts: form.dataset.previewPlaceholderHosts || 'Your names here',
            // Lines the host writes: the category example shows faded until they type their own words.
            kicker: form.dataset.previewPlaceholderKicker || '',
            invite_line: '',
            guest_title_line: '',
            message: '',
            headline: '',
            closing_line: '',
            contact_line: '',
            dress_code: form.dataset.previewPlaceholderDress || '',
        };
        const wordingInputMap = {
            title: 'title',
            kicker: 'kicker',
            hosts_line: 'hosts_line',
            headline: 'headline',
            invite_line: 'invite_line',
            guest_title_line: 'guest_title_line',
            message: 'message',
            closing_line: 'closing_line',
            contact_line: 'contact_line',
            venue: 'venue',
            dress_code: 'dress_code',
        };
        const resolvePreviewHosts = () => {
            const typed = readValue('hosts_line');

            if (typed || form.querySelector('[name="show_hosted_by"]')?.checked) {
                return typed;
            }

            // Same as the saved card: without a "who is inviting" line or a Hosted by credit, the host is printed here.
            const organizer = organizationToggle?.checked ? readValue('organization_name') : readValue('host_name');

            return [organizer, readValue('partner_name')].filter(Boolean).join(' & ');
        };
        const applyCategoryWording = () => {
            const slug = form.querySelector('[name="type"]')?.value;
            const wording = slug ? categoryWording[slug] : null;

            if (!wording) {
                return;
            }

            Object.entries(wordingInputMap).forEach(([inputName, key]) => {
                const input = form.querySelector(`[name="${inputName}"]`);

                if (input && wording[key]) {
                    input.placeholder = wording[key];
                }
            });

            placeholderCopy.title = wording.title || placeholderCopy.title;
            placeholderCopy.venue = wording.venue || placeholderCopy.venue;
            placeholderCopy.kicker = wording.kicker || placeholderCopy.kicker;
            placeholderCopy.dress_code = wording.dress_code || placeholderCopy.dress_code;
            placeholderCopy.hosts = wording.hosts_line || placeholderCopy.hosts;

            ['invite_line', 'guest_title_line', 'message', 'headline', 'closing_line', 'contact_line'].forEach((key) => {
                placeholderCopy[key] = wording[key] || '';
            });
        };
        const usesPlaceholders = previewCard?.dataset.previewPlaceholders === '1';
        const setCardText = (name, value, hideWhenEmpty = false) => {
            const field = previewCard?.querySelector(`[data-card-field="${name}"]`);

            if (!field) {
                return;
            }

            const empty = value === '';

            if (usesPlaceholders && empty && placeholderCopy[name]) {
                field.textContent = placeholderCopy[name];
                field.classList.add('jp-card__is-placeholder');
                field.hidden = false;

                return;
            }

            field.classList.remove('jp-card__is-placeholder');
            field.textContent = value;

            if (hideWhenEmpty) {
                field.hidden = empty;
            }
        };
        const writeSlots = () => {
            if (slotsInput) {
                slotsInput.value = JSON.stringify(slots);
            }
        };
        const applySlotStyles = () => {
            if (!previewCard) {
                return;
            }

            const placedSlots = canPlace
                ? slots
                : (previewTemplates[selectedTemplateId()]?.textSlots || null);
            const placed = Boolean(placedSlots && Object.keys(placedSlots).length);

            previewCard.classList.toggle('jp-card--placed', placed);
            previewCard.classList.toggle('is-editing', movingText && placed);

            if (!placed) {
                return;
            }

            previewCard.querySelectorAll('[data-card-slot]').forEach((node) => {
                const key = node.dataset.cardSlot;
                const slot = placedSlots[key];

                node.classList.toggle('is-active', movingText && key === activeSlotKey);

                if (!slot) {
                    return;
                }

                node.style.top = `${slot.top}%`;
                node.style.left = `${slot.left}%`;
                node.style.width = `${slot.width}%`;
                node.style.textAlign = slot.align;

                if (typeof slot.height === 'number') {
                    node.style.height = `${slot.height}%`;
                } else {
                    node.style.removeProperty('height');
                }
            });

            if (movingText) {
                slotBindings?.paintHandles();
            } else {
                previewCard.querySelectorAll('[data-slot-resize]').forEach((handle) => handle.remove());
            }
        };
        const syncSlotTools = () => {
            const slot = slots[activeSlotKey] || slotDefaults[activeSlotKey];

            if (!slot) {
                return;
            }

            if (slotKey) {
                slotKey.value = activeSlotKey;
            }

            if (slotTop) {
                slotTop.value = slot.top;
            }

            if (slotLeft) {
                slotLeft.value = slot.left;
            }

            if (slotWidth) {
                slotWidth.value = slot.width;
            }

            if (slotHeight) {
                slotHeight.value = typeof slot.height === 'number' ? slot.height : '';
            }

            if (slotAlign) {
                slotAlign.value = slot.align;
            }
        };
        const selectSlot = (key) => {
            if (!slots[key]) {
                return;
            }

            activeSlotKey = key;
            syncSlotTools();
            applySlotStyles();
        };
        const updateActiveSlot = (patch) => {
            const next = {
                ...slots[activeSlotKey],
                ...patch,
            };

            if (Object.prototype.hasOwnProperty.call(patch, 'height') && (patch.height === null || patch.height === '')) {
                delete next.height;
            }

            slots[activeSlotKey] = next;
            writeSlots();
            syncSlotTools();
            applySlotStyles();
        };
        const loadSlotsForTemplate = (templateId) => {
            if (!canPlace) {
                return;
            }

            slots = { ...slotDefaults, ...(previewTemplates[templateId]?.textSlots || {}) };
            writeSlots();
            syncSlotTools();
        };
        const updatePreview = () => {
            if (!previewCard) {
                return;
            }

            const selectedType = form.querySelector('[name="type"]');
            const selectedTypeLabel = selectedType?.selectedOptions[0]?.textContent.trim() || '';
            const templateId = selectedTemplateId();

            if (canPlace && templateId !== lastTemplateId) {
                lastTemplateId = templateId;
                loadSlotsForTemplate(templateId);
            }

            const design = templateId
                ? previewTemplates[templateId]
                : { ...previewDefault, kicker: selectedTypeLabel, headline: null, message: null };

            if (design) {
                ['classic', 'elegant', 'modern', 'minimal'].forEach((layout) => {
                    previewCard.classList.toggle(`jp-card--${layout}`, design.layout === layout);
                });
                previewCard.style.setProperty('--jp-paper', design.paper);
                previewCard.style.setProperty('--jp-ink', design.ink);
                previewCard.style.setProperty('--jp-accent', design.accent);
                previewCard.style.setProperty('--jp-font', design.fontFamily);
                previewCard.style.setProperty('--jp-bg', design.backgroundUrl
                    ? `url("${encodeURI(design.backgroundUrl).replaceAll('"', '%22')}")`
                    : 'none');

                const photo = previewCard.querySelector('[data-card-photo]');
                const showPhoto = Boolean(design.portraitSlot && design.portraitUrl);
                previewCard.classList.toggle('jp-card--has-photo', showPhoto);
                [...previewCard.classList].filter((name) => name === 'jp-card--scene' || name.startsWith('jp-card--scene-')).forEach((name) => previewCard.classList.remove(name));

                const placing = canPlace || Boolean(design.textSlots && Object.keys(design.textSlots).length);

                if (design.scene && !placing) {
                    previewCard.classList.add('jp-card--scene', `jp-card--scene-${design.scene}`);
                }

                if (photo) {
                    photo.hidden = !showPhoto;
                    photo.classList.remove('jp-card__photo--arch', 'jp-card__photo--circle', 'jp-card__photo--frame');
                    photo.classList.add(`jp-card__photo--${design.portraitSlot?.shape || 'frame'}`);
                    ['top', 'left', 'width', 'height', 'radius', 'clip'].forEach((key) => {
                        const value = design.portraitSlot?.box?.[key];

                        if (value) {
                            photo.style.setProperty(`--photo-${key}`, value);
                        } else {
                            photo.style.removeProperty(`--photo-${key}`);
                        }
                    });

                    if (design.portraitSlot?.box?.copy) {
                        previewCard.style.setProperty('--photo-copy', design.portraitSlot.box.copy);
                    } else {
                        previewCard.style.removeProperty('--photo-copy');
                    }

                    if (showPhoto) {
                        photo.src = design.portraitUrl;
                    }
                }
            }

            applySlotStyles();

            const dateValue = readValue('event_date');
            const eventDate = dateValue ? new Date(dateValue) : null;
            const formattedDate = eventDate && !Number.isNaN(eventDate.getTime())
                ? new Intl.DateTimeFormat(document.documentElement.lang || 'en', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric',
                    hour: 'numeric',
                    minute: '2-digit',
                }).format(eventDate)
                : '';
            const headline = readValue('headline') || design?.headline || '';
            const message = readValue('message') || design?.message || '';
            const dressCode = readValue('dress_code');
            const weddingLine = (name, pattern) => {
                const value = readValue(name);

                return value && pattern ? pattern.replace('__VALUE__', value) : '';
            };

            setCardText('kicker', readValue('kicker'), true);
            setCardText('title', readValue('title'), true);

            const titleField = previewCard?.querySelector('[data-card-field="title"]');

            if (titleField && (! previewCard.classList.contains('jp-card--scene') || previewCard.classList.contains('jp-card--placed'))) {
                titleField.hidden = true;
            }
            setCardText('hosts', resolvePreviewHosts(), true);
            setCardText('invite_line', readValue('invite_line'), true);
            setCardText('guest_title_line', readValue('guest_title_line'), true);
            setCardText('headline', headline, true);
            setCardText('when', formattedDate, true);
            setCardText('venue', readValue('venue'), true);
            setCardText('message', message, true);
            setCardText('closing_line', readValue('closing_line'), true);
            setCardText('contact_line', readValue('contact_line'), true);

            const hostedByField = previewCard.querySelector('[data-card-field="hosted_by"]');

            if (hostedByField) {
                const hostedByOn = Boolean(form.querySelector('[name="show_hosted_by"]')?.checked);
                const organizer = organizationToggle?.checked ? readValue('organization_name') : readValue('host_name');
                const hostedNames = [organizer, readValue('partner_name')].filter(Boolean).join(' & ');
                const alreadyPrinted = hostedNames.toLowerCase() === resolvePreviewHosts().toLowerCase();
                const showHostedBy = hostedByOn && hostedNames !== '' && ! alreadyPrinted;

                hostedByField.textContent = showHostedBy
                    ? (form.dataset.previewHostedBy || 'Hosted by __VALUE__').replace('__VALUE__', hostedNames)
                    : '';
                hostedByField.hidden = ! showHostedBy;
            }

            const linesHost = previewCard.querySelector('[data-card-lines]');

            if (linesHost) {
                const type = form.querySelector('[name="type"]')?.value;
                const lines = [];

                if (type === 'wedding') {
                    // Skip names the card already prints in the hosts, headline or title lines.
                    const printed = [resolvePreviewHosts(), readValue('headline'), readValue('guest_title_line')]
                        .join(' ')
                        .toLowerCase();
                    const unprinted = (value) => value && ! printed.includes(value.toLowerCase());
                    const couple = [readValue('bride_name'), readValue('groom_name')].filter(Boolean).join(' & ');

                    if (unprinted(couple)) {
                        lines.push(couple);
                    }

                    [
                        unprinted(readValue('bride_family')) ? weddingLine('bride_family', form.dataset.previewBrideFamily) : '',
                        unprinted(readValue('groom_family')) ? weddingLine('groom_family', form.dataset.previewGroomFamily) : '',
                    ].filter(Boolean).forEach((line) => lines.push(line));
                }

                linesHost.replaceChildren(...lines.map((text) => {
                    const line = document.createElement('p');
                    line.textContent = text;

                    return line;
                }));
            }

            const dressCodeField = previewCard.querySelector('[data-card-field="dress_code"]');
            if (dressCodeField) {
                dressCodeField.textContent = dressCode ? `${form.dataset.previewDressPrefix}: ${dressCode}` : '';
                dressCodeField.hidden = !dressCode;
            }

            const colorContainer = previewCard.querySelector('[data-card-field="dress_code_colors"]');
            const colors = [...(colorList?.querySelectorAll('[data-dress-code-color-input]') || [])]
                .map((input) => input.value)
                .filter((color) => /^#[0-9a-f]{6}$/i.test(color));

            if (colorContainer) {
                colorContainer.replaceChildren(...colors.map((color) => {
                    const swatch = document.createElement('span');
                    swatch.className = 'jp-card__color-swatch';
                    swatch.style.backgroundColor = color;
                    swatch.title = color;
                    swatch.setAttribute('aria-label', color);

                    return swatch;
                }));
                colorContainer.hidden = colors.length === 0;
            }
        };
        const syncOrganizationName = () => {
            const enabled = Boolean(organizationToggle?.checked);

            if (organizationPanel) {
                organizationPanel.hidden = !enabled;
            }

            if (organizationInput) {
                organizationInput.disabled = !enabled;
                organizationInput.required = enabled;
            }

            updatePreview();
        };
        const attachColorRow = (row) => {
            const input = row.querySelector('[data-dress-code-color-input]');
            const label = row.querySelector('[data-dress-code-color-label]');

            input?.addEventListener('input', () => {
                if (label) {
                    label.textContent = input.value;
                }

                updatePreview();
            });
            row.querySelector('[data-remove-dress-code-color]')?.addEventListener('click', () => {
                row.remove();
                updatePreview();
            });
        };

        colorList?.querySelectorAll('[data-dress-code-color-row]').forEach(attachColorRow);
        colorAddButton?.addEventListener('click', () => {
            const row = colorTemplate?.content.firstElementChild?.cloneNode(true);
            const input = row?.querySelector('[data-dress-code-color-input]');

            if (!row || !input || !colorList) {
                return;
            }

            input.id = `${form.dataset.eventFieldPrefix || 'event-'}dress_code_color_${nextColorIndex++}`;
            colorList.append(row);
            attachColorRow(row);
            updatePreview();
        });

        const paintTemplates = (items) => {
            items.forEach((item) => {
                previewTemplates[String(item.id)] = item.preview || {};

                if (templateMenu.querySelector(`[data-template-choice][data-template-id="${item.id}"]`)) {
                    return;
                }

                const tile = templateTile.content.firstElementChild.cloneNode(true);
                const input = tile.querySelector('input');
                const image = tile.querySelector('[data-tile-image]');
                const mark = tile.querySelector('[data-tile-mark]');
                const markText = item.host_card
                    ? templatePicker.dataset.templateMyCard
                    : (item.host_only ? templatePicker.dataset.templateForHosts : '');

                tile.dataset.templateId = String(item.id);
                input.value = String(item.id);
                input.disabled = Boolean(item.disabled);
                tile.querySelector('[data-tile-name]').textContent = item.name || '';
                tile.querySelector('[data-tile-art]').style.backgroundColor = item.preview?.paper || '';
                mark.textContent = markText;
                mark.hidden = markText === '';

                if (item.preview?.thumbnailUrl) {
                    image.src = item.preview.thumbnailUrl;
                    image.hidden = false;
                }

                templateMenu.append(tile);
            });
        };
        const fetchTemplates = async (parameters) => {
            const url = new URL(templateSource, window.location.href);

            Object.entries(parameters).forEach(([key, value]) => {
                if (value) {
                    url.searchParams.set(key, String(value));
                }
            });

            const response = await window.fetch(url.href, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error('templates');
            }

            return response.json();
        };
        const templateButton = (label, page) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-light w-100 mt-3';
            button.textContent = label || '';
            button.addEventListener('click', () => loadTemplates(page));

            return button;
        };
        const loadTemplates = async (page = 1) => {
            if (!templateSource || !templateMenu || !templateTile) {
                return;
            }

            const requestId = ++templateFetchId;
            const status = document.createElement('p');
            status.className = 'small text-body-secondary mb-0 mt-3 text-center';
            status.textContent = templatePicker.dataset.templateLoading || '';
            templateFoot?.replaceChildren(status);
            templatesLoadedFor = readValue('type');

            try {
                const payload = await fetchTemplates({ page, q: templateQuery, type: readValue('type') });

                if (requestId !== templateFetchId) {
                    return;
                }

                if (page === 1) {
                    templateMenu.querySelectorAll('[data-template-choice]').forEach((choice) => {
                        if (choice.dataset.templateId !== selectedTemplateId()) {
                            choice.remove();
                        }
                    });
                }

                paintTemplates(payload.data || []);
                templateFoot?.replaceChildren(...(payload.next_page
                    ? [templateButton(templatePicker.dataset.templateMore, payload.next_page)]
                    : []));

                if (templateEmpty) {
                    templateEmpty.hidden = page > 1 || (payload.data || []).length > 0;
                }
            } catch (error) {
                if (requestId === templateFetchId) {
                    templateFoot?.replaceChildren(templateButton(templatePicker.dataset.templateError, page));
                }
            }
        };
        // Pictures are fetched only when the host reaches the template step, for the event type they chose.
        const loadTemplatesWhenShown = () => {
            if (templateMenu?.offsetParent && templatesLoadedFor !== readValue('type')) {
                loadTemplates();
            }
        };
        // "Use this card" in the library names a card this window may not have loaded yet.
        const chooseTemplate = async (id) => {
            const find = () => templateMenu?.querySelector(`[name="invitation_template_id"][value="${id}"]`);

            if (!find() && templateSource && templateTile) {
                try {
                    paintTemplates((await fetchTemplates({ id })).data || []);
                } catch (error) {
                    window.emcaAjax?.toast?.(templatePicker.dataset.templateError || '');
                }
            }

            const input = find();
            const fallback = templateMenu?.querySelector('[data-template-none] input');

            if (input && !input.disabled) {
                input.checked = true;
            } else if (fallback) {
                fallback.checked = true;
            }

            form.dispatchEvent(new Event('change'));
        };

        form.addEventListener('emca:choose-template', (event) => chooseTemplate(event.detail));

        if (form.closest('#createEventModal') && document.body.dataset.chosenTemplate) {
            chooseTemplate(document.body.dataset.chosenTemplate);
        }

        organizationToggle?.addEventListener('change', syncOrganizationName);
        const isGallery = templateSource !== '' && Boolean(templateTile);

        if (!isGallery) {
            setupTemplateList(form, updatePreview);
        }

        templateSearch?.addEventListener('input', (event) => {
            if (!isGallery) {
                return;
            }

            // Searching only filters the pictures; the chosen card stays chosen.
            event.stopPropagation();
            templateQuery = templateSearch.value.trim();
            window.clearTimeout(templateFetchTimer);
            templateFetchTimer = window.setTimeout(() => loadTemplates(), 300);
        });
        moveTextButton?.addEventListener('click', () => {
            movingText = !movingText;
            moveTextButton.setAttribute('aria-pressed', movingText ? 'true' : 'false');
            moveTextButton.textContent = movingText ? moveTextButton.dataset.labelOn : moveTextButton.dataset.labelOff;
            moveTextButton.classList.toggle('btn-light', !movingText);
            moveTextButton.classList.toggle('btn-primary', movingText);
            applySlotStyles();
        });
        const templateChangeMessage = templatePicker?.dataset.templateChangeConfirm || '';
        const slotsDifferFromTemplate = (templateId = lastTemplateId) => {
            if (! canPlace) {
                return false;
            }

            const template = previewTemplates[templateId] || {};
            const baseline = JSON.stringify({ ...slotDefaults, ...(template.textSlots || {}) });
            const current = JSON.stringify({ ...slotDefaults, ...slots });

            return baseline !== current;
        };

        templateMenu?.addEventListener('change', async (event) => {
            const input = event.target instanceof HTMLInputElement ? event.target : null;
            const nextId = input?.value ?? '';

            if (templateChangeMessage && slotsDifferFromTemplate(lastTemplateId) && nextId !== lastTemplateId) {
                // Hold the change back from the form's own listeners until the host has answered.
                event.stopPropagation();

                if (! await window.emcaConfirm({ text: templateChangeMessage })) {
                    const previous = form.querySelector(`[name="invitation_template_id"][value="${lastTemplateId}"]`);

                    if (previous instanceof HTMLInputElement) {
                        previous.checked = true;
                    } else if (input) {
                        input.checked = false;
                    }

                    return;
                }
            }

            if (isGallery) {
                // The form's own change listener missed this when the host was asked first.
                form.dispatchEvent(new Event('change'));
            }
        });

        if (canPlace) {
            slotBindings = bindCardSlotInteractions({
                preview: previewCard,
                isEnabled: () => movingText,
                getSlots: () => slots,
                setSlots: (next) => {
                    slots = next;
                },
                selectSlot,
                onChange: () => {
                    writeSlots();
                    syncSlotTools();
                    applySlotStyles();
                },
            });

            slotKey?.addEventListener('change', () => selectSlot(slotKey.value));
            slotTop?.addEventListener('input', () => updateActiveSlot({ top: round(clamp(Number(slotTop.value) || 0, 0, 100)) }));
            slotLeft?.addEventListener('input', () => updateActiveSlot({ left: round(clamp(Number(slotLeft.value) || 0, 0, 100)) }));
            slotWidth?.addEventListener('input', () => updateActiveSlot({ width: round(clamp(Number(slotWidth.value) || 10, 10, 100)) }));
            slotHeight?.addEventListener('input', () => {
                if (slotHeight.value === '') {
                    updateActiveSlot({ height: null });

                    return;
                }

                updateActiveSlot({ height: round(clamp(Number(slotHeight.value) || 4, 4, 100)) });
            });
            slotAlign?.addEventListener('change', () => updateActiveSlot({ align: slotAlign.value }));
            form.querySelector('[data-create-reset-slots]')?.addEventListener('click', () => {
                loadSlotsForTemplate(selectedTemplateId());
                selectSlot(activeSlotKey);
                updatePreview();
            });
            writeSlots();
            syncSlotTools();
            applySlotStyles();
        }

        const checklist = form.querySelector('[data-publish-checklist]');
        const syncChecklist = () => {
            if (! checklist) {
                return;
            }

            let requiredReady = true;

            checklist.querySelectorAll('[data-checklist-field]').forEach((item) => {
                const name = item.dataset.checklistField;
                const ready = (name === 'invitation_template_id' ? selectedTemplateId() : readValue(name)) !== '';
                const required = item.dataset.checklistRequired === '1';
                const badge = item.querySelector('[data-checklist-badge]');

                badge.textContent = ready
                    ? checklist.dataset.labelReady
                    : (required ? checklist.dataset.labelMissing : checklist.dataset.labelOptional);
                badge.className = `badge ${ready ? 'text-bg-success' : (required ? 'text-bg-danger' : 'bg-light text-dark border')}`;
                requiredReady = requiredReady && (ready || ! required);
            });

            const hint = checklist.querySelector('[data-checklist-hint]');

            if (hint) {
                hint.hidden = requiredReady;
            }
        };

        form.addEventListener('input', syncChecklist);
        form.addEventListener('change', syncChecklist);
        syncChecklist();

        form.addEventListener('input', () => {
            updatePreview();
        });
        form.addEventListener('change', (event) => {
            if (event.target?.matches?.('[name="type"]') || event.target?.closest?.('[data-preview-input="type"]')) {
                applyCategoryWording();
            }

            updatePreview();
            loadTemplatesWhenShown();
        });
        applyCategoryWording();
        syncOrganizationName();
    });
};

// Runs before the window opens or is fetched, so the wizard knows which library card was tapped.
window.addEventListener('click', (event) => {
    const trigger = event.target instanceof Element ? event.target.closest('[data-bs-target="#createEventModal"]') : null;

    if (!trigger) {
        return;
    }

    let id = '';

    try {
        id = String(JSON.parse(trigger.dataset.emcaFill || '{}').invitation_template_id || '');
    } catch (error) {
        id = '';
    }

    document.body.dataset.chosenTemplate = id;

    if (id !== '') {
        window.setTimeout(() => {
            document.querySelector('#createEventModal form')?.dispatchEvent(new CustomEvent('emca:choose-template', { detail: id }));
        }, 0);
    }
}, true);

const isMobileDevice = () => {
    if (typeof navigator.userAgentData?.mobile === 'boolean') {
        return navigator.userAgentData.mobile;
    }

    const shortestSide = Math.min(window.screen.width, window.screen.height);

    return window.matchMedia('(pointer: coarse)').matches && shortestSide <= 900;
};

const doorWaitMs = 3000;
const doorMessageMs = 4000;
let doorCheckStartedAt = 0;

const showDoorLoading = () => {
    const card = document.querySelector('[data-door-card]');
    const body = card?.querySelector('.card-body');

    if (!body || body.querySelector('[data-door-loading]')) {
        return;
    }

    const loading = document.createElement('div');
    loading.dataset.doorLoading = '1';
    loading.setAttribute('role', 'status');
    loading.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span></span>';
    loading.lastElementChild.textContent = card.dataset.doorChecking || 'Checking the card…';
    body.prepend(loading);
};

const setDoorBusy = (busy) => {
    document.querySelectorAll('[data-door-card] button, [data-door-card] input').forEach((control) => {
        control.disabled = busy;
    });
};

const revealDoorResult = (result) => {
    document.querySelector('[data-door-loading]')?.remove();
    result.dataset.doorReady = '1';
    setDoorBusy(false);
    doorCheckStartedAt = 0;

    if (result.dataset.doorResult === 'denied' && isMobileDevice() && typeof navigator.vibrate === 'function') {
        navigator.vibrate([280, 120, 280, 120, 360]);
    }

    window.setTimeout(() => {
        result.style.transition = 'opacity 0.2s ease';
        result.style.opacity = '0';
        window.setTimeout(() => result.remove(), 200);
    }, doorMessageMs);
    showScannerVerdict(result.dataset.doorResult);
};

const showScannerVerdict = (kind) => {
    const stage = document.querySelector('[data-scanner-stage]');
    const verdict = document.querySelector('[data-scanner-verdict]');
    const icon = verdict?.querySelector('[data-scanner-icon]');

    if (!stage || !verdict || !icon || (kind !== 'verified' && kind !== 'denied')) {
        return;
    }

    const line = document.querySelector('[data-scanner-line]');

    if (line) {
        line.hidden = true;
    }
    const video = stage.querySelector('[data-scanner]');

    if (video) {
        video.hidden = true;
    }

    icon.className = kind === 'verified' ? 'fi fi-rr-check' : 'fi fi-rr-cross';
    verdict.dataset.scannerVerdict = kind;
    verdict.hidden = false;
    stage.hidden = false;

    window.setTimeout(() => {
        verdict.hidden = true;
        stage.hidden = true;
    }, 3000);
};

const settleDoorResult = () => {
    const result = document.querySelector('[data-door-result]:not([data-door-holding])');

    if (!result) {
        if (doorCheckStartedAt) {
            document.querySelector('[data-door-loading]')?.remove();
            setDoorBusy(false);
            doorCheckStartedAt = 0;
        }

        return;
    }

    result.dataset.doorHolding = '1';
    showDoorLoading();
    setDoorBusy(true);

    const started = doorCheckStartedAt || Date.now();
    const wait = Math.max(0, doorWaitMs - (Date.now() - started));

    window.setTimeout(() => revealDoorResult(result), wait);
};

const setupDoorArrivals = () => {
    document.querySelectorAll('[data-door-arrival-list]').forEach((list) => {
        if (list.dataset.doorArrivalReady === '1') {
            return;
        }

        list.dataset.doorArrivalReady = '1';

        const items = [...list.querySelectorAll('[data-door-arrival]')];
        const pager = list.parentElement?.querySelector('[data-door-arrival-pager]');
        const previous = pager?.querySelector('[data-door-arrival-prev]');
        const next = pager?.querySelector('[data-door-arrival-next]');
        const pageSize = 5;
        let page = 0;
        const lastPage = Math.max(0, Math.ceil(items.length / pageSize) - 1);

        const showPage = () => {
            items.forEach((item, index) => {
                item.hidden = index < page * pageSize || index >= (page + 1) * pageSize;
            });

            if (previous) {
                previous.hidden = page === 0;
            }

            if (next) {
                next.hidden = page >= lastPage;
            }
        };

        previous?.addEventListener('click', () => {
            page = Math.max(0, page - 1);
            showPage();
        });

        next?.addEventListener('click', () => {
            page = Math.min(lastPage, page + 1);
            showPage();
        });

        showPage();
    });
};

const setupGuestRows = () => {
    document.querySelectorAll('[data-guest-row-list]').forEach((list) => {
        if (list.dataset.guestRowReady === '1') {
            return;
        }

        list.dataset.guestRowReady = '1';

        const items = [...list.querySelectorAll('[data-guest-row]')];
        const pager = list.closest('[data-guest-list]')?.querySelector('[data-guest-row-pager]');
        const previous = pager?.querySelector('[data-guest-row-prev]');
        const next = pager?.querySelector('[data-guest-row-next]');
        const pageSize = 5;
        let page = 0;
        const lastPage = Math.max(0, Math.ceil(items.length / pageSize) - 1);

        const showPage = () => {
            items.forEach((item, index) => {
                item.hidden = index < page * pageSize || index >= (page + 1) * pageSize;
            });

            if (previous) {
                previous.hidden = page === 0;
            }

            if (next) {
                next.hidden = page >= lastPage;
            }
        };

        previous?.addEventListener('click', () => {
            page = Math.max(0, page - 1);
            showPage();
        });

        next?.addEventListener('click', () => {
            page = Math.min(lastPage, page + 1);
            showPage();
        });

        showPage();
    });
};

const setupGuestListToggles = () => {
    if (window.emcaGuestListReady) {
        return;
    }

    window.emcaGuestListReady = true;

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-guest-list-toggle]');

        if (!button) {
            return;
        }

        const list = document.getElementById(button.getAttribute('aria-controls'));

        if (!list) {
            return;
        }

        list.hidden = !list.hidden;
        const open = !list.hidden;
        button.setAttribute('aria-expanded', open ? 'true' : 'false');

        const label = button.querySelector('[data-guest-list-label]');

        if (label) {
            label.textContent = open ? button.dataset.guestListHide : button.dataset.guestListShow;
        }
    });
};

const setupSubscriptionForms = () => {
    document.querySelectorAll('[data-subscription-form]').forEach((form) => {
        if (form.dataset.subscriptionFormReady === '1') {
            return;
        }

        form.dataset.subscriptionFormReady = '1';

        const balance = Number(form.querySelector('[data-wallet-balance]')?.dataset.walletBalance ?? 0);
        const walletButton = form.querySelector('[data-wallet-pay]');
        const shortNote = form.querySelector('[data-wallet-short]');
        const paymentMethods = form.querySelector('[data-payment-methods]');
        let lastPeriod = form.querySelector('[name="period"]:checked')?.value || '';

        const syncPrices = () => {
            const selected = form.querySelector('[name="period"]:checked');
            const price = Number(selected?.dataset.price ?? 0);

            form.querySelectorAll('[data-selected-price]').forEach((node) => {
                node.textContent = price.toLocaleString('en-US');
            });

            if (walletButton) {
                const canAfford = selected !== null && balance >= price;
                walletButton.disabled = ! canAfford;

                if (shortNote) {
                    shortNote.hidden = canAfford || selected === null;
                }
            }
        };

        const scrollToPaymentMethods = () => {
            if (! paymentMethods || form.hasAttribute('data-multistep')) {
                return;
            }

            paymentMethods.scrollIntoView({ behavior: 'smooth', block: 'start' });
        };

        form.addEventListener('submit', (event) => {
            if (! form.hasAttribute('data-multistep')) {
                return;
            }

            const step = Number(form.dataset.currentStep || 1);
            const submitter = event.submitter;

            if (! (submitter instanceof HTMLButtonElement)) {
                event.preventDefault();

                return;
            }

            if (submitter.hasAttribute('data-wallet-pay') && step !== 2) {
                event.preventDefault();
            }

            if (submitter.hasAttribute('data-step-submit') && step !== 3) {
                event.preventDefault();
            }
        });

        form.addEventListener('change', (event) => {
            const target = event.target;

            if (! (target instanceof HTMLInputElement)) {
                syncPrices();

                return;
            }

            if (target.name === 'period') {
                const nextPeriod = target.value;

                if (nextPeriod !== lastPeriod) {
                    lastPeriod = nextPeriod;
                    scrollToPaymentMethods();
                }
            }

            syncPrices();
        });

        form.querySelectorAll('[name="period"]').forEach((input) => {
            input.addEventListener('click', () => {
                if (input instanceof HTMLInputElement && input.checked && input.value === lastPeriod) {
                    scrollToPaymentMethods();
                }
            });
        });

        syncPrices();
    });
};

const setupOtpFields = () => {
    document.querySelectorAll('[data-otp-input]').forEach((input) => {
        if (!(input instanceof HTMLInputElement) || input.dataset.otpReady === '1') {
            return;
        }

        input.dataset.otpReady = '1';

        const form = input.closest('form');
        const autoSubmit = Boolean(form?.hasAttribute('data-otp-auto-submit'));
        let submitting = false;

        const digits = () => input.value.replace(/\D/g, '').slice(0, 6);

        const syncValue = () => {
            const value = digits();
            input.value = value;

            return value;
        };

        input.addEventListener('input', () => {
            const value = syncValue();

            if (! autoSubmit || ! form || submitting || value.length < 6) {
                return;
            }

            if (typeof form.requestSubmit === 'function') {
                submitting = true;
                form.querySelectorAll('[type="submit"]').forEach((button) => {
                    button.disabled = true;
                });
                form.requestSubmit();

                return;
            }

            submitting = true;
            form.submit();
        });

        input.addEventListener('blur', () => {
            syncValue();
        });
    });
};

const setupRegistrationCopy = () => {
    document.querySelectorAll('[data-copy-registration-url]').forEach((button) => {
        if (button.dataset.copyReady === '1') {
            return;
        }

        button.dataset.copyReady = '1';
        button.addEventListener('click', async () => {
            const url = button.closest('.card-body')?.querySelector('[data-registration-url]')?.textContent?.trim();

            if (! url || ! navigator.clipboard?.writeText) {
                return;
            }

            try {
                await navigator.clipboard.writeText(url);
                window.emcaAlert?.({
                    icon: 'success',
                    title: button.dataset.copied || 'Link copied',
                    timer: 1600,
                    showConfirmButton: false,
                });
            } catch (error) {
                // Clipboard can fail without a secure context; leave the URL visible.
            }
        });
    });
};

const setupTemplateHoverPreview = () => {
    if (document.body.dataset.templateHoverReady === '1') {
        return;
    }

    document.body.dataset.templateHoverReady = '1';

    const findPreview = (choice) => choice?.closest('[data-template-picker]')?.querySelector('[data-template-hover-preview]');

    const hidePreview = (preview) => {
        if (!preview) {
            return;
        }

        preview.hidden = true;
        preview.setAttribute('aria-hidden', 'true');
    };

    const placePreview = (preview, event) => {
        const offset = 18;
        const margin = 12;
        const width = preview.offsetWidth;
        const height = preview.offsetHeight;
        let left = event.clientX + offset;
        let top = event.clientY + offset;

        if (left + width > window.innerWidth - margin) {
            left = Math.max(margin, event.clientX - offset - width);
        }

        if (top + height > window.innerHeight - margin) {
            top = Math.max(margin, window.innerHeight - margin - height);
        }

        preview.style.left = `${left}px`;
        preview.style.top = `${top}px`;
    };

    /**
     * Paint the hovered template onto a copy of the live preview card so the
     * host sees the real artwork, fonts, photo and text positions.
     */
    const renderTemplateCard = (preview, holder, choice, design) => {
        const form = choice.closest('form');
        // The New event modal and the Edit invitation page each have one live card.
        const live = form?.querySelector('[data-preview-card], [data-designer-preview]');

        if (!live) {
            return false;
        }

        const width = live.offsetWidth || 360;
        const height = live.offsetHeight || 560;
        const scale = Math.min(1, 220 / width);
        const clone = live.cloneNode(true);
        const photo = clone.querySelector('[data-card-photo]');
        const canPlace = Boolean(form.querySelector('[data-create-slots], [data-designer-slots]'));
        let slotDefaults = {};

        try {
            slotDefaults = form.dataset.previewSlotDefaults ? JSON.parse(form.dataset.previewSlotDefaults) : {};
        } catch (error) {
            slotDefaults = {};
        }

        // The copy must never be picked up by the form's own preview logic.
        ['data-preview-card', 'data-designer-preview', 'data-preview-placeholders'].forEach((attribute) => clone.removeAttribute(attribute));
        clone.querySelectorAll('[data-card-field], [data-card-photo], [data-card-lines]').forEach((node) => {
            ['data-card-field', 'data-card-photo', 'data-card-lines'].forEach((attribute) => node.removeAttribute(attribute));
        });
        clone.querySelectorAll('.jp-card__slot-resize').forEach((node) => node.remove());
        clone.querySelectorAll('.is-active').forEach((node) => node.classList.remove('is-active'));
        clone.classList.remove('is-editing');
        clone.setAttribute('aria-hidden', 'true');

        ['classic', 'elegant', 'modern', 'minimal'].forEach((layout) => {
            clone.classList.toggle(`jp-card--${layout}`, design.layout === layout);
        });
        clone.style.setProperty('--jp-paper', design.paper);
        clone.style.setProperty('--jp-ink', design.ink);
        clone.style.setProperty('--jp-accent', design.accent);
        clone.style.setProperty('--jp-font', design.fontFamily);
        clone.style.setProperty('--jp-bg', design.backgroundUrl
            ? `url("${encodeURI(design.backgroundUrl).replaceAll('"', '%22')}")`
            : 'none');

        const showPhoto = Boolean(design.portraitSlot && design.portraitUrl);
        clone.classList.toggle('jp-card--has-photo', showPhoto);

        if (photo) {
            photo.hidden = !showPhoto;
            photo.classList.remove('jp-card__photo--arch', 'jp-card__photo--circle', 'jp-card__photo--frame');
            photo.classList.add(`jp-card__photo--${design.portraitSlot?.shape || 'frame'}`);
            ['top', 'left', 'width', 'height', 'radius', 'clip'].forEach((key) => {
                const value = design.portraitSlot?.box?.[key];

                if (value) {
                    photo.style.setProperty(`--photo-${key}`, value);
                } else {
                    photo.style.removeProperty(`--photo-${key}`);
                }
            });

            if (design.portraitSlot?.box?.copy) {
                clone.style.setProperty('--photo-copy', design.portraitSlot.box.copy);
            } else {
                clone.style.removeProperty('--photo-copy');
            }

            if (showPhoto) {
                photo.src = design.portraitUrl;
            }
        }

        const placedSlots = canPlace
            ? { ...slotDefaults, ...(design.textSlots || {}) }
            : (design.textSlots || null);
        const placed = Boolean(placedSlots && Object.keys(placedSlots).length);

        [...clone.classList].filter((cls) => cls === 'jp-card--scene' || cls.startsWith('jp-card--scene-')).forEach((cls) => clone.classList.remove(cls));

        if (design.scene && !placed) {
            clone.classList.add('jp-card--scene', `jp-card--scene-${design.scene}`);
        }

        clone.classList.toggle('jp-card--placed', placed);
        clone.querySelectorAll('[data-card-slot]').forEach((node) => {
            ['top', 'left', 'width', 'height', 'textAlign'].forEach((property) => node.style.removeProperty(property.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`)));

            const slot = placed ? placedSlots[node.dataset.cardSlot] : null;

            if (!slot) {
                return;
            }

            node.style.top = `${slot.top}%`;
            node.style.left = `${slot.left}%`;
            node.style.width = `${slot.width}%`;
            node.style.textAlign = slot.align;

            if (typeof slot.height === 'number') {
                node.style.height = `${slot.height}%`;
            }
        });

        // Wording that comes from the template itself, unless the host typed their own.
        [['headline', design.headline], ['message', design.message]].forEach(([field, text]) => {
            const typed = form.querySelector(`[name="${field}"]`)?.value.trim();
            const target = clone.querySelector(`.jp-card__${field}`);

            if (target && !typed && text) {
                target.textContent = text;
                target.classList.remove('jp-card__is-placeholder');
                target.hidden = false;
            }
        });

        const title = clone.querySelector('.jp-card__title');

        if (title) {
            title.hidden = !(clone.classList.contains('jp-card--scene') && !placed) || title.textContent.trim() === '';
        }

        clone.style.width = `${width}px`;
        clone.style.height = `${height}px`;
        clone.style.minHeight = `${height}px`;
        clone.style.margin = '0';
        clone.style.transform = `scale(${scale})`;
        clone.style.transformOrigin = 'top left';

        holder.removeAttribute('style');
        holder.classList.add('is-live');
        holder.style.width = `${width * scale}px`;
        holder.style.height = `${height * scale}px`;
        holder.replaceChildren(clone);
        preview.style.width = `${width * scale + 16}px`;

        return true;
    };

    const showPreview = (choice, event) => {
        const preview = findPreview(choice);

        if (!preview || !choice.dataset.templatePreview) {
            return;
        }

        let design = null;

        try {
            design = JSON.parse(choice.dataset.templatePreview);
        } catch (error) {
            hidePreview(preview);

            return;
        }

        const card = preview.querySelector('[data-template-hover-card]');
        const name = preview.querySelector('[data-template-hover-name]');
        const label = choice.querySelector('span')?.childNodes[0]?.textContent?.trim()
            || choice.querySelector('span')?.textContent?.trim()
            || '';
        const choiceKey = choice.dataset.templateId || label;

        if (card && (preview.dataset.shownFor !== choiceKey || preview.hidden)) {
            // Prefer the real card (with the host's own words); fall back to a colour swatch.
            if (!renderTemplateCard(preview, card, choice, design)) {
                preview.style.width = '';
                card.classList.remove('is-live');
                card.removeAttribute('style');
                card.replaceChildren();
                card.style.background = design.paper || '#fff8f4';
                card.style.color = design.ink || '#1c1c1c';
                card.style.borderColor = design.accent || 'rgba(15, 23, 42, 0.12)';
                card.textContent = label;
            }

            preview.dataset.shownFor = choiceKey;
        }

        if (name) {
            name.textContent = label;
        }

        preview.hidden = false;
        preview.removeAttribute('aria-hidden');
        placePreview(preview, event);
    };

    document.addEventListener('mouseover', (event) => {
        const choice = event.target.closest('[data-template-choice]');

        if (!choice || choice.hidden || !choice.dataset.templatePreview) {
            return;
        }

        showPreview(choice, event);
    });

    document.addEventListener('mousemove', (event) => {
        const choice = event.target.closest('[data-template-choice]');

        if (!choice || choice.hidden || !choice.dataset.templatePreview) {
            return;
        }

        const preview = findPreview(choice);

        if (!preview || preview.hidden) {
            return;
        }

        placePreview(preview, event);
    });

    document.addEventListener('mouseout', (event) => {
        const choice = event.target.closest('[data-template-choice]');

        if (!choice || choice.contains(event.relatedTarget)) {
            return;
        }

        hidePreview(findPreview(choice));
    });
};

const initPage = () => {
    settleDoorResult();
    setupDoorArrivals();
    setupGuestRows();
    setupGuestListToggles();
    setupEventCreationForms();
    setupOtpFields();
    setupSubscriptionForms();
    setupTemplateHoverPreview();
    setupLivePreviews();
    setupRegistrationCopy();

    document.querySelectorAll('[data-qr]').forEach((node) => {
        if (!window.QRCode || !node.dataset.qr || node.dataset.qrReady === '1') {
            return;
        }

        node.dataset.qrReady = '1';

        new window.QRCode(node, {
            text: node.dataset.qr,
            width: 144,
            height: 144,
            colorDark: '#16171a',
            colorLight: '#ffffff',
            correctLevel: window.QRCode.CorrectLevel.M,
        });
    });

    {
        const setupFormDrafts = () => {
            document.querySelectorAll('form[data-profile-draft], form[data-event-draft]').forEach((form) => {
                if (form.dataset.formDraftReady === '1') {
                    return;
                }

                form.dataset.formDraftReady = '1';

                const storageKey = form.dataset.profileDraftKey || form.dataset.eventDraftKey;

                if (! storageKey) {
                    return;
                }

                const draftFields = () => [...form.querySelectorAll('[data-draft-field][name]')];

                const readDraft = () => {
                    try {
                        return JSON.parse(window.sessionStorage.getItem(storageKey) || 'null');
                    } catch (error) {
                        return null;
                    }
                };

                const readFieldValue = (field) => {
                    if (field instanceof HTMLInputElement && (field.type === 'checkbox' || field.type === 'radio')) {
                        return field.checked;
                    }

                    return field.value;
                };

                const applyFieldValue = (field, value) => {
                    if (field instanceof HTMLInputElement && field.type === 'checkbox') {
                        field.checked = Boolean(value);

                        return;
                    }

                    if (field instanceof HTMLInputElement && field.type === 'radio') {
                        field.checked = field.value === String(value);

                        return;
                    }

                    if (typeof value !== 'string') {
                        return;
                    }

                    field.value = value;

                    if (field.dataset.locationCountry !== undefined
                        || field.dataset.locationRegion !== undefined
                        || field.dataset.locationDistrict !== undefined
                        || field.dataset.locationWard !== undefined) {
                        field.dataset.current = value === '__manual__'
                            ? (readDraft()?.[`${field.name}_manual`] || value)
                            : value;
                    }
                };

                const savedLabel = form.querySelector('[data-event-draft-saved]');
                let savedTimer = 0;

                const markDraftSaved = () => {
                    if (! savedLabel) {
                        return;
                    }

                    const now = new Date();
                    const stamp = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                    savedLabel.textContent = `${savedLabel.dataset.savedPrefix || 'Saved'} ${stamp}`;
                };

                const writeDraft = () => {
                    const values = {};

                    draftFields().forEach((field) => {
                        if (field instanceof HTMLInputElement && field.type === 'radio') {
                            if (field.checked) {
                                values[field.name] = field.value;
                            }

                            return;
                        }

                        values[field.name] = readFieldValue(field);
                    });

                    values.__step = form.dataset.currentStep || form.dataset.startStep || '1';

                    window.sessionStorage.setItem(storageKey, JSON.stringify(values));

                    window.clearTimeout(savedTimer);
                    savedTimer = window.setTimeout(markDraftSaved, 400);
                };

                const applyDraft = () => {
                    const draft = readDraft();

                    if (! draft || typeof draft !== 'object') {
                        return;
                    }

                    draftFields().forEach((field) => {
                        if (! Object.prototype.hasOwnProperty.call(draft, field.name)) {
                            return;
                        }

                        applyFieldValue(field, draft[field.name]);
                    });

                    if (draft.__step) {
                        form.dataset.startStep = String(draft.__step);
                    }
                };

                applyDraft();
                form.dispatchEvent(new Event('input', { bubbles: true }));
                form.dispatchEvent(new Event('change', { bubbles: true }));

                form.addEventListener('input', writeDraft);
                form.addEventListener('change', writeDraft);
                form.addEventListener('submit', () => {
                    window.sessionStorage.removeItem(storageKey);
                });
            });
        };

        setupFormDrafts();

        document.addEventListener('click', async (event) => {
            const reset = event.target instanceof Element ? event.target.closest('[data-create-event-reset]') : null;

            if (! reset || ! await window.emcaConfirm({
                title: reset.dataset.confirmTitle || undefined,
                text: reset.dataset.confirm || undefined,
                confirmButtonText: reset.dataset.confirmOk || undefined,
            })) {
                return;
            }

            const url = new URL(window.location.href);
            url.searchParams.set('new', '1');
            window.emcaAjax?.progress.start();
            window.location.assign(url.toString());
        });

        const manualValue = '__manual__';
        const locationForms = [...document.querySelectorAll('[data-location-form]')];
        const locationKeys = ['country', 'region', 'district', 'ward', 'street'];
        const itemCache = new Map();

        const fetchItems = async (url) => {
            if (itemCache.has(url)) {
                return itemCache.get(url);
            }

            window.emcaAjax?.progress.start();

            const promise = fetch(url, { headers: { Accept: 'application/json' } }).then(async (response) => {
                if (! response.ok) {
                    throw new Error(`Location lookup failed with status ${response.status}.`);
                }

                const payload = await response.json();

                return Array.isArray(payload.items)
                    ? payload.items.map((item) => (typeof item === 'string' ? item : item.name)).filter(Boolean)
                    : [];
            }).finally(() => {
                window.emcaAjax?.progress.done();
            });

            itemCache.set(url, promise);
            promise.catch(() => itemCache.delete(url));

            return promise;
        };

        const setupLocationFields = (form) => {
            const fields = form.querySelector('[data-location-fields]');
            const base = (form.dataset.locationsBase || '').replace(/\/$/, '');

            if (! fields || ! base) {
                return;
            }

            const manualLabel = fields.dataset.locationManualLabel || 'Type a name that is not listed';
            const selects = {};
            const manuals = {};
            const tokens = {};
            const error = fields.querySelector('[data-location-error]');

            locationKeys.forEach((key) => {
                selects[key] = fields.querySelector(`[data-location-select="${key}"]`);
                manuals[key] = fields.querySelector(`[data-location-manual="${key}"]`);
                tokens[key] = 0;
            });

            if (locationKeys.some((key) => ! selects[key] || ! manuals[key])) {
                return;
            }

            const chosen = (key) => {
                if (selects[key].value === manualValue) {
                    return manuals[key].value.trim();
                }

                return selects[key].value.trim();
            };

            const fill = (key, names) => {
                const select = selects[key];
                const previous = select.value;
                const placeholder = select.dataset.placeholder || '';
                select.replaceChildren();

                const blank = document.createElement('option');
                blank.value = '';
                blank.textContent = placeholder;
                select.appendChild(blank);

                names.forEach((name) => {
                    const option = document.createElement('option');
                    option.value = name;
                    option.textContent = name;
                    select.appendChild(option);
                });

                const manual = document.createElement('option');
                manual.value = manualValue;
                manual.textContent = manualLabel;
                select.appendChild(manual);

                if (previous === manualValue || names.includes(previous)) {
                    select.value = previous;
                }
            };

            const endpoint = (key) => {
                const country = chosen('country');
                const region = chosen('region');
                const district = chosen('district');
                const ward = chosen('ward');
                const query = new URLSearchParams();

                if (country === '') {
                    return '';
                }

                query.set('country', country);
                query.set('limit', key === 'street' ? '40' : '200');

                if (key === 'region') {
                    return `${base}/regions?${query.toString()}`;
                }

                if (region === '') {
                    return '';
                }

                query.set('region', region);

                if (key === 'district') {
                    return `${base}/districts?${query.toString()}`;
                }

                if (district === '') {
                    return '';
                }

                query.set('district', district);

                if (key === 'ward') {
                    return `${base}/wards?${query.toString()}`;
                }

                query.set('ward', ward);
                query.set('q', manuals.street.value.trim());

                return `${base}/streets?${query.toString()}`;
            };

            const load = async (key) => {
                const url = endpoint(key);
                const token = ++tokens[key];

                if (url === '') {
                    if (key !== 'country') {
                        fill(key, []);
                    }

                    return;
                }

                try {
                    const names = await fetchItems(url);

                    if (token !== tokens[key]) {
                        return;
                    }

                    fill(key, names);
                    error?.classList.add('d-none');
                } catch (loadError) {
                    if (token !== tokens[key]) {
                        return;
                    }

                    error?.classList.remove('d-none');
                }
            };

            const clearAfter = (key) => {
                locationKeys.slice(locationKeys.indexOf(key) + 1).forEach((child) => {
                    tokens[child] += 1;
                    manuals[child].value = '';
                    fill(child, []);
                });
            };

            const resolveTyped = async (key) => {
                const typed = manuals[key].value.trim();

                if (typed === '' || key === 'street') {
                    return;
                }

                const country = key === 'country' ? typed : chosen('country');
                const query = new URLSearchParams();
                query.set('q', typed);
                query.set('limit', '10');

                let path = 'countries';

                if (key !== 'country') {
                    if (country === '') {
                        return;
                    }

                    query.set('country', country);
                    path = `${key}s`;
                }

                if (key === 'district' || key === 'ward') {
                    if (chosen('region') === '') {
                        return;
                    }

                    query.set('region', chosen('region'));
                }

                if (key === 'ward') {
                    if (chosen('district') === '') {
                        return;
                    }

                    query.set('district', chosen('district'));
                }

                try {
                    const names = await fetchItems(`${base}/${path}?${query.toString()}`);
                    const exact = names.find((name) => name.toLocaleLowerCase() === typed.toLocaleLowerCase());
                    const match = exact || (names.length === 1 ? names[0] : '');

                    if (match === '') {
                        return;
                    }

                    if (key === 'country' && ! [...selects.country.options].some((option) => option.value === match)) {
                        return;
                    }

                    if (key !== 'country' && ! [...selects[key].options].some((option) => option.value === match)) {
                        const existing = [...selects[key].options].map((option) => option.value).filter((value) => value && value !== manualValue);
                        fill(key, [...new Set([...existing, match])]);
                    }

                    manuals[key].value = '';
                    selects[key].value = match;
                    selects[key].dispatchEvent(new Event('change'));
                } catch (resolveError) {
                    error?.classList.remove('d-none');
                }
            };

            selects.country.addEventListener('change', () => {
                clearAfter('country');

                if (chosen('country') !== '') {
                    load('region');
                }
            });

            selects.region.addEventListener('change', () => {
                clearAfter('region');

                if (chosen('region') !== '') {
                    load('district');
                    load('street');
                }
            });

            selects.district.addEventListener('change', () => {
                clearAfter('district');

                if (chosen('district') !== '') {
                    load('ward');
                    load('street');
                }
            });

            selects.ward.addEventListener('change', () => {
                tokens.street += 1;
                fill('street', []);

                if (chosen('ward') !== '' || chosen('district') !== '') {
                    load('street');
                }
            });

            ['country', 'region', 'district', 'ward'].forEach((key) => {
                manuals[key].addEventListener('blur', () => {
                    resolveTyped(key);
                });
            });

            manuals.street.addEventListener('input', () => {
                window.clearTimeout(manuals.street.timer);
                manuals.street.timer = window.setTimeout(() => {
                    if (chosen('country') !== '' && chosen('region') !== '') {
                        load('street');
                    }
                }, 200);
            });

            if (chosen('country') !== '' && selects.region.options.length <= 2) {
                load('region');
            }

            if (chosen('region') !== '' && selects.district.options.length <= 2) {
                load('district');
            }

            if (chosen('district') !== '' && selects.ward.options.length <= 2) {
                load('ward');
            }

            if (chosen('country') !== '' && chosen('region') !== '') {
                load('street');
            }
        };

        locationForms.forEach((form) => {
            if (form.dataset.locationReady === '1') {
                return;
            }

            form.dataset.locationReady = '1';
            setupLocationFields(form);
        });

        document.querySelectorAll('form[data-multistep]').forEach((form) => {
            const panels = [...form.querySelectorAll('[data-step-panel]')];

            if (panels.length < 2 || form.dataset.multistepReady === '1') {
                return;
            }

            form.dataset.multistepReady = '1';

            const indicators = [...form.querySelectorAll('[data-step-indicator]')];
            const previousButtons = [...form.querySelectorAll('[data-step-back]')];
            const nextButtons = [...form.querySelectorAll('[data-step-next]')];
            const submitButton = form.querySelector('[data-step-submit]');
            let currentStep = Number(form.dataset.startStep || 1);

            // After a failed save, open the step that holds the first problem instead of hiding it.
            if (currentStep === 1) {
                const problemPanel = panels.find((panel) => panel.querySelector('.is-invalid, .invalid-feedback.d-block'));

                currentStep = Number(problemPanel?.dataset.stepPanel || 1);
            }

            const validateStep = (step) => {
                const activePanel = panels.find((panel) => Number(panel.dataset.stepPanel) === step);

                if (! activePanel) {
                    return true;
                }

                const invalidInputs = [...activePanel.querySelectorAll('input, select, textarea')]
                    .filter((input) => ! input.disabled && ! input.checkValidity());

                if (invalidInputs.length > 0) {
                    invalidInputs.forEach((input) => {
                        input.classList.add('is-invalid');

                        const details = input.closest('details');

                        if (details) {
                            details.open = true;
                        }
                    });
                    invalidInputs[0].reportValidity();

                    return false;
                }

                return true;
            };

            form.addEventListener('input', (event) => {
                if (event.target.classList?.contains('is-invalid') && event.target.checkValidity?.()) {
                    event.target.classList.remove('is-invalid');
                }
            });

            const persistStep = () => {
                form.dataset.currentStep = String(currentStep);
                form.dispatchEvent(new Event('change', { bubbles: true }));
            };

            const showStep = (step) => {
                currentStep = Math.min(Math.max(step, 1), panels.length);

                panels.forEach((panel) => {
                    const active = Number(panel.dataset.stepPanel) === currentStep;

                    panel.hidden = ! active;
                    panel.querySelectorAll('[data-step-required]').forEach((input) => {
                        input.required = active;
                    });
                });

                indicators.forEach((indicator) => {
                    const active = Number(indicator.dataset.stepIndicator) === currentStep;

                    indicator.classList.toggle('is-active', active);
                    indicator.classList.toggle('bg-primary', active);
                    indicator.classList.toggle('bg-light', ! active);
                    indicator.classList.toggle('text-dark', ! active);
                    indicator.classList.toggle('border', ! active);
                    indicator.setAttribute('aria-current', active ? 'step' : 'false');
                });

                previousButtons.forEach((button) => {
                    button.hidden = currentStep === 1;
                });

                nextButtons.forEach((button) => {
                    button.hidden = currentStep === panels.length;
                });

                if (submitButton) {
                    submitButton.hidden = currentStep !== panels.length;
                }

                form.querySelector('.emca-create-event-form-scroll')?.scrollTo({ top: 0 });
                persistStep();
            };

            const goToStep = (step) => {
                const target = Math.min(Math.max(step, 1), panels.length);

                if (target === currentStep) {
                    return;
                }

                if (target > currentStep) {
                    for (let stepNumber = currentStep; stepNumber < target; stepNumber += 1) {
                        if (! validateStep(stepNumber)) {
                            showStep(stepNumber);

                            return;
                        }
                    }
                }

                showStep(target);
            };

            nextButtons.forEach((button) => {
                button.addEventListener('click', () => goToStep(currentStep + 1));
            });

            previousButtons.forEach((button) => {
                button.addEventListener('click', () => goToStep(currentStep - 1));
            });

            form.querySelectorAll('[data-step-jump]').forEach((button) => {
                button.addEventListener('click', () => {
                    goToStep(Number(button.dataset.stepJump || 1));
                });
            });

            // Enter moves to the next step; without this it would press the first save button in the form.
            form.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter' || event.isComposing || ! (event.target instanceof HTMLInputElement) || currentStep === panels.length) {
                    return;
                }

                event.preventDefault();

                if (event.target.type !== 'search') {
                    goToStep(currentStep + 1);
                }
            });

            showStep(currentStep);
        });
    }

    const start = document.querySelector('[data-scanner-start]');
    const video = document.querySelector('[data-scanner]');
    const stage = document.querySelector('[data-scanner-stage]');
    const line = document.querySelector('[data-scanner-line]');
    const input = document.querySelector('[data-check-in-code]');
    const status = document.querySelector('[data-scanner-status]');
    const startLabel = start?.querySelector('[data-scanner-label]');

    if (!start || !video || !input || start.dataset.scannerReady === '1') {
        return;
    }

    start.dataset.scannerReady = '1';

    const setStartLabel = (label) => {
        if (startLabel) {
            startLabel.textContent = label;

            return;
        }

        start.textContent = label;
    };
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    let stream = null;
    let timer = 0;
    let detector = null;
    let submitted = false;

    input.form?.addEventListener('submit', () => {
        window.setTimeout(() => {
            input.form?.querySelectorAll('button[type="submit"]').forEach((button) => {
                button.disabled = true;
            });
        }, 0);
    });

    const setStatus = (message) => {
        if (!status) {
            return;
        }

        status.hidden = message === '';
        status.textContent = message;
    };
    const stopScanner = () => {
        window.clearInterval(timer);
        timer = 0;
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.pause();
        video.srcObject = null;
        video.hidden = true;

        if (line) {
            line.hidden = true;
        }

        // Keep the compact stage visible after Close camera (phones / tablets).
        if (stage) {
            stage.hidden = false;
            stage.classList.remove('is-scanning');
        }

        start.dataset.scannerActive = 'false';
        start.setAttribute('aria-pressed', 'false');
        setStartLabel(start.dataset.scannerStartLabel || start.textContent);
        setStatus('');
    };
    const finishScan = (value) => {
        if (submitted) {
            return;
        }

        submitted = true;
        const code = String(value ?? '').trim();

        if (code === '') {
            submitted = false;

            return;
        }

        stopScanner();
        input.value = code;
        input.form?.requestSubmit();
    };
    const readFrame = async () => {
        if (submitted || !stream || video.readyState < HTMLMediaElement.HAVE_CURRENT_DATA) {
            return;
        }

        if (detector) {
            try {
                const codes = await detector.detect(video);

                if (codes.length > 0) {
                    finishScan(codes[0].rawValue);

                    return;
                }
            } catch {
                detector = null;
            }
        }

        const width = video.videoWidth;
        const height = video.videoHeight;

        if (!width || !height || !context) {
            return;
        }

        const scale = Math.min(1, 480 / width);
        canvas.width = Math.floor(width * scale);
        canvas.height = Math.floor(height * scale);
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        const image = context.getImageData(0, 0, canvas.width, canvas.height);
        const code = jsQR(image.data, image.width, image.height, { inversionAttempts: 'dontInvert' });

        if (code?.data) {
            finishScan(code.data);
        }
    };

    start.addEventListener('click', async () => {
        if (stream) {
            stopScanner();

            return;
        }

        submitted = false;

        if (stage) {
            stage.hidden = false;
        }

        setStatus('');

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            setStatus(start.dataset.scannerInsecure || 'Open this site with https to use the camera, or type the card number.');

            return;
        }

        const openCamera = async (videoConstraints) => navigator.mediaDevices.getUserMedia({
            audio: false,
            video: videoConstraints,
        });

        try {
            stream = await openCamera({ facingMode: { ideal: 'environment' } });
        } catch {
            try {
                stream = await openCamera(true);
            } catch {
                setStatus(start.dataset.scannerDenied || 'Allow the camera, or type the card number.');

                return;
            }
        }

        if ('BarcodeDetector' in window) {
            try {
                const formats = typeof window.BarcodeDetector.getSupportedFormats === 'function'
                    ? await window.BarcodeDetector.getSupportedFormats()
                    : ['qr_code'];

                if (formats.includes('qr_code')) {
                    detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                }
            } catch {
                detector = null;
            }
        }

        if (!start.dataset.scannerStartLabel) {
            start.dataset.scannerStartLabel = start.textContent.trim();
        }

        video.srcObject = stream;
        video.hidden = false;

        if (stage) {
            stage.hidden = false;
            stage.classList.add('is-scanning');
        }

        if (line) {
            line.hidden = false;
        }

        const verdict = stage?.querySelector('[data-scanner-verdict]');

        if (verdict) {
            verdict.hidden = true;
        }

        try {
            await video.play();
        } catch {
            stopScanner();
            setStatus(start.dataset.scannerDenied || 'Allow the camera, or type the card number.');

            return;
        }

        start.dataset.scannerActive = 'true';
        start.setAttribute('aria-pressed', 'true');
        setStartLabel(start.dataset.scannerStopLabel || 'Stop scanning');
        setStatus(start.dataset.scannerLooking || 'Point the camera at the invitation code.');
        timer = window.setInterval(() => {
            readFrame();
        }, 300);
    });
};

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.querySelector('[data-check-in-code]')) {
        return;
    }

    doorCheckStartedAt = Date.now();
    showDoorLoading();
    window.setTimeout(() => {
        if (doorCheckStartedAt && !document.querySelector('[data-door-result]')) {
            document.querySelector('[data-door-loading]')?.remove();
            setDoorBusy(false);
            doorCheckStartedAt = 0;
        }
    }, 8000);
}, true);

document.addEventListener('emca:page-load', initPage);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPage);
} else {
    initPage();
}

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-emca-canva-open]');

    if (! link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const href = link.getAttribute('href');

    if (! href) {
        return;
    }

    event.preventDefault();

    const popup = window.open(
        href,
        'emca-canva',
        'popup=yes,width=1180,height=820,menubar=no,toolbar=no,location=yes,status=yes,resizable=yes,scrollbars=yes',
    );

    if (! popup) {
        window.emcaAjax?.progress.start();
        window.location.assign(href);
    }
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-door-refresh]')) {
        return;
    }

    window.emcaAjax?.progress.start();
    window.location.reload();
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');

    if (!button) {
        return;
    }

    await navigator.clipboard.writeText(button.dataset.copy);
    const original = button.textContent;
    button.textContent = button.dataset.copied || 'Copied';
    window.setTimeout(() => {
        button.textContent = original;
    }, 1600);
});

