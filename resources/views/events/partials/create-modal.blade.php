@php
    $openCreateEventModal = request()->boolean('new') || $errors->getBag('createEvent')->any();
    $restoreCreateInput = $errors->getBag('createEvent')->any();
    $previewTemplateId = $restoreCreateInput ? old('invitation_template_id', $selectedTemplate ?? '') : ($selectedTemplate ?? '');
    $previewTemplate = $templates->firstWhere('id', (int) $previewTemplateId);
    $previewDesign = $previewTemplate?->design() ?? \App\Models\InvitationTemplate::defaultDesign();
    $previewType = $types->firstWhere('slug', $restoreCreateInput ? old('type') : null) ?? $types->first();
    $previewWording = \App\Support\CategoryCardWording::for($previewType?->slug);
    $categoryWordingMap = \App\Support\CategoryCardWording::mapFor($types);
    $previewHosts = $restoreCreateInput ? old('hosts_line', '') : '';
    $previewDressCodeColors = $restoreCreateInput ? old('dress_code_colors', []) : [];
    $previewDressCodeColors = is_array($previewDressCodeColors) ? $previewDressCodeColors : [];
    $previewTemplates = $templates->mapWithKeys(fn ($template) => [(string) $template->id => $template->previewPayload()])->all();
    $defaultDesign = \App\Models\InvitationTemplate::defaultDesign();
    $previewDefaultDesign = [
        'paper' => $defaultDesign['paper'],
        'ink' => $defaultDesign['ink'],
        'accent' => $defaultDesign['accent'],
        'fontFamily' => $defaultDesign['font']->family(),
        'layout' => $defaultDesign['layout']->value,
    ];
    $canPlaceText = auth()->user() && ! auth()->user()->isLead();
    $createTextSlots = \App\Support\CardTextSlots::forEditor(
        $previewTemplate?->textSlots()
    );
    $createSlotsValue = old('text_slots', $createTextSlots);
    $createSlotsValue = is_string($createSlotsValue) ? $createSlotsValue : json_encode($createSlotsValue);
    if ($canPlaceText && is_array($previewDesign)) {
        $previewDesign['text_slots'] = is_string(old('text_slots'))
            ? (\App\Support\CardTextSlots::normalize(json_decode(old('text_slots'), true)) ?? $createTextSlots)
            : $createTextSlots;
    }
@endphp

<style>
        /*
         * Hakuna parent card: modal shell ni transparent.
         * Cards mbili pekee zinafloat (form + preview) kwa grid.
         */
        #createEventModal .emca-create-event-dialog {
            --emca-create-panel-height: min(90vh, 56rem);
            --emca-create-panel-radius: 24px;
            --emca-create-panel-shadow: 0 18px 48px -12px rgba(15, 23, 42, 0.35);
            width: min(96vw, 92rem);
            max-width: min(96vw, 92rem);
            margin: 1rem auto;
        }

        #createEventModal .emca-create-event-content {
            height: auto;
            max-height: none;
            overflow: visible;
            border: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
        }

        #createEventModal .emca-create-event-form-shell {
            display: block;
            background: transparent;
        }

        #createEventModal .emca-create-event-layout {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr) minmax(420px, 460px) !important;
            gap: 40px;
            align-items: start;
            background: transparent;
            padding: 0;
            margin: 0;
            border: 0;
            box-shadow: none;
        }

        @media (min-width: 1200px) {
            #createEventModal .emca-create-event-layout {
                grid-template-columns: minmax(700px, 1fr) 460px !important;
            }
        }

        /* Left floating card: steps + form + actions */
        #createEventModal .emca-create-event-form {
            display: flex;
            flex-direction: column;
            min-width: 0;
            height: var(--emca-create-panel-height);
            max-height: var(--emca-create-panel-height);
            overflow: hidden;
            border: 0;
            border-radius: var(--emca-create-panel-radius);
            background: #fff;
            box-shadow: var(--emca-create-panel-shadow);
        }

        #createEventModal .emca-create-event-form__head {
            flex: 0 0 auto;
            padding: 1.15rem 1.35rem 1rem;
        }

        #createEventModal .emca-create-event-icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            padding: 0;
            border: 0;
            border-radius: 50%;
            font-size: 1.15rem;
            line-height: 1;
            cursor: pointer;
        }

        #createEventModal .emca-create-event-icon-btn--close {
            background: var(--bs-danger);
            color: #fff;
        }

        #createEventModal .emca-create-event-icon-btn--close:hover {
            background: rgba(var(--bs-danger-rgb), 0.85);
        }

        #createEventModal .emca-create-event-icon-btn--refresh {
            background: var(--bs-light);
            color: var(--bs-body-color);
            border: 1px solid var(--bs-border-color);
        }

        #createEventModal .emca-create-event-icon-btn--refresh:hover {
            border-color: var(--bs-danger);
            color: var(--bs-danger);
        }

        #createEventModal .emca-create-event-icon-btn:focus-visible {
            outline: 2px solid var(--bs-danger);
            outline-offset: 2px;
        }

        #createEventModal .emca-create-event-form-scroll {
            flex: 1 1 auto;
            min-height: 0;
            overflow-x: hidden;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 0.25rem 1.35rem 1rem;
        }

        #createEventModal .emca-create-event-form__actions {
            flex: 0 0 auto;
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            justify-content: space-between;
            align-items: center;
            padding: 0.85rem 1.35rem 1.15rem;
            background: #fff;
        }

        /* Right: invitation floats alone — height matches left panel */
        #createEventModal .emca-create-event-preview-pane {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-width: 0;
            height: var(--emca-create-panel-height);
            max-height: var(--emca-create-panel-height);
            overflow: visible;
            padding: 0;
            border: 0;
            border-radius: 0;
            background: transparent;
            box-shadow: none;
        }

        /* Long sample names stay on fewer lines so the examples do not sit on each other. */
        #createEventModal .jp-card--placed .jp-card__hosts.jp-card__is-placeholder {
            font-size: 3.2cqi;
            text-wrap: balance;
        }

        /* Phones and tablets: the form fills the screen and the card opens from the Preview button. */
        @media (max-width: 991.98px) {
            #createEventModal .emca-create-event-dialog {
                --emca-create-panel-height: calc(100vh - 1rem);
                --emca-create-panel-height: calc(100dvh - 1rem);
                --emca-create-panel-radius: 14px;
                width: auto;
                max-width: 44rem;
                min-height: 0;
                margin: 0.5rem auto;
                padding-inline: 0.5rem;
            }

            #createEventModal .emca-create-event-layout {
                grid-template-columns: minmax(0, 1fr) !important;
                gap: 0;
            }

            #createEventModal .emca-create-event-layout:not(.is-previewing) .emca-create-event-preview-pane,
            #createEventModal .emca-create-event-layout.is-previewing .emca-create-event-form {
                display: none;
            }

            #createEventModal .emca-create-event-form__head {
                padding: 0.9rem 1rem 0.75rem;
            }

            #createEventModal .emca-create-event-form-scroll {
                padding: 0.15rem 1rem 0.75rem;
            }

            #createEventModal .emca-create-event-form__actions {
                padding: 0.75rem 1rem;
                border-top: 1px solid var(--bs-border-color);
            }

            #createEventModal .emca-create-event-preview-pane {
                padding: 0.5rem 0;
            }
        }

        @media (max-width: 575.98px) {
            #createEventModal .emca-create-event-preview-pane__label {
                display: none;
            }

            #createEventModal .emca-create-event-steps {
                gap: 0.35rem !important;
            }

            #createEventModal .emca-create-event-steps .badge {
                padding-inline: 0.5rem;
                font-size: 0.68rem;
            }

            #createEventModal .emca-create-event-form__actions > [data-bs-dismiss] {
                display: none;
            }

            #createEventModal .emca-create-event-form__actions > .ms-auto {
                flex-wrap: nowrap !important;
                width: 100%;
            }

            #createEventModal .emca-create-event-form__actions .btn {
                flex: 1 1 auto;
                padding-inline: 0.6rem;
                font-size: 0.8125rem;
                white-space: nowrap;
            }
        }
</style>

<div class="modal fade" id="createEventModal" tabindex="-1" aria-labelledby="createEventModalLabel" aria-hidden="true" @if ($openCreateEventModal) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered emca-create-event-dialog">
        <div class="modal-content emca-create-event-content">
            <form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data" autocomplete="off" class="emca-create-event-form-shell" data-event-form data-event-preview-form data-multistep data-start-step="1"
                data-preview-templates="{{ json_encode((object) $previewTemplates, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                data-preview-default="{{ json_encode($previewDefaultDesign, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                data-preview-slot-defaults="{{ json_encode(\App\Support\CardTextSlots::defaults(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                data-preview-invite-headline="{{ $previewWording['headline'] }}"
                data-preview-dress-prefix="{{ __('Dress') }}"
                data-preview-bride-family="{{ __('Bride’s family: :name', ['name' => '__VALUE__']) }}"
                data-preview-groom-family="{{ __('Groom’s family: :name', ['name' => '__VALUE__']) }}"
                data-preview-hosted-by="{{ __('Hosted by :names', ['names' => '__VALUE__']) }}"
                data-preview-vows="{{ __('Vows at :place', ['place' => '__VALUE__']) }}"
                data-preview-arrive="{{ __('Arrive by :time', ['time' => '__VALUE__']) }}"
                data-category-wording="{{ json_encode((object) $categoryWordingMap, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                data-preview-placeholder-title="{{ $previewWording['title'] }}"
                data-preview-placeholder-when="{{ __('Your date and time') }}"
                data-preview-placeholder-venue="{{ $previewWording['venue'] }}"
                data-preview-placeholder-message="{{ $previewWording['message'] }}"
                data-preview-placeholder-guest="{{ __('A guest\'s name') }}"
                data-preview-placeholder-hosts="{{ __('Your names here') }}"
                data-preview-placeholder-invite="{{ $previewWording['invite_line'] }}"
                data-preview-placeholder-guest-titles="{{ $previewWording['guest_title_line'] }}"
                data-preview-placeholder-closing="{{ $previewWording['closing_line'] }}"
                data-preview-placeholder-contact="{{ $previewWording['contact_line'] }}"
                data-preview-placeholder-kicker="{{ $previewWording['kicker'] }}"
                data-preview-placeholder-headline="{{ $previewWording['headline'] }}"
                data-preview-placeholder-dress="{{ $previewWording['dress_code'] }}"
                data-event-field-prefix="create-event-">
                @csrf
                {{-- Grid only — no shared parent card around both panels --}}
                <div class="emca-create-event-layout">
                    <section class="emca-create-event-form" aria-label="{{ __('Host details') }}">
                        <div class="emca-create-event-form__head">
                            <div class="d-flex gap-2 align-items-start justify-content-between mb-3">
                                <div class="pe-2">
                                    <h5 class="modal-title h5 mb-1" id="createEventModalLabel">{{ __('New event') }}</h5>
                                    <p class="small text-body-secondary mb-0 d-none d-sm-block">{{ __('Type here step by step. Save a draft anytime and continue later.') }}</p>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <button type="button" class="btn btn-sm btn-light d-lg-none" data-create-preview-toggle><i class="fi fi-rr-eye me-1" aria-hidden="true"></i>{{ __('Preview') }}</button>
                                    <button type="button" class="emca-create-event-icon-btn emca-create-event-icon-btn--refresh" data-create-event-reset data-confirm-title="{{ __('Start again?') }}" data-confirm-ok="{{ __('Yes, clear it') }}" data-confirm="{{ __('Clear everything you typed and start again? Only a draft you saved will stay.') }}" aria-label="{{ __('Start again') }}" title="{{ __('Start again') }}">
                                        <i class="fi fi-rr-refresh" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" class="emca-create-event-icon-btn emca-create-event-icon-btn--close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}" title="{{ __('Close') }}">
                                        <i class="fi fi-rr-cross-small" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2 emca-create-event-steps" aria-label="{{ __('New event steps') }}">
                                <button type="button" class="badge bg-primary is-active" data-step-indicator="1" data-step-jump="1">{{ __('1. Event info') }}</button>
                                <button type="button" class="badge bg-light text-dark border" data-step-indicator="2" data-step-jump="2">{{ __('2. Template') }}</button>
                                <button type="button" class="badge bg-light text-dark border" data-step-indicator="3" data-step-jump="3">{{ __('3. RSVP') }}</button>
                                <button type="button" class="badge bg-light text-dark border" data-step-indicator="4" data-step-jump="4">{{ __('4. Submit') }}</button>
                            </div>
                        </div>
                        <div class="emca-create-event-form-scroll">
                            @include('events.partials.fields', [
                                'fieldId' => 'create-event-',
                                'errorBag' => 'createEvent',
                                'event' => null,
                                'wizard' => true,
                                'templateSource' => route('events.templates'),
                            ])

                            @if ($canPlaceText)
                                {{-- Text blocks are moved by dragging them on the live preview; the saved positions travel in this hidden field. --}}
                                <input type="hidden" name="text_slots" value="{{ $createSlotsValue }}" data-create-slots>
                            @endif
                        </div>
                        <div class="emca-create-event-form__actions">
                            <button type="button" class="btn btn-light waves-effect waves-light" data-bs-dismiss="modal"><i class="fi fi-rr-cross me-1" aria-hidden="true"></i>{{ __('Close') }}</button>
                            <div class="d-flex flex-wrap gap-2 ms-auto">
                                <button type="button" class="btn btn-light waves-effect waves-light" data-step-back hidden><i class="fi fi-rr-angle-left me-1" aria-hidden="true"></i>{{ __('Back') }}</button>
                                <button type="submit" class="btn btn-light waves-effect waves-light" name="intent" value="draft" formnovalidate><i class="fi fi-rr-disk me-1" aria-hidden="true"></i>{{ __('Save draft') }}</button>
                                <button type="button" class="btn btn-primary waves-effect waves-light" data-step-next>{{ __('Continue') }}<i class="fi fi-rr-angle-right ms-1" aria-hidden="true"></i></button>
                                <button type="submit" class="btn btn-primary waves-effect waves-light" name="intent" value="submit" data-step-submit hidden><i class="fi fi-rr-check me-1" aria-hidden="true"></i>{{ __('Publish') }}</button>
                            </div>
                        </div>
                    </section>

                    <x-live-card-preview>
                        <x-slot:actions>
                            @if ($canPlaceText)
                                <button type="button" class="btn btn-sm btn-light" data-move-text data-label-on="{{ __('Done moving') }}" data-label-off="{{ __('Move text') }}" aria-pressed="false">{{ __('Move text') }}</button>
                            @endif
                            <button type="button" class="btn btn-sm btn-primary d-lg-none" data-create-preview-toggle>{{ __('Back to the form') }}</button>
                        </x-slot:actions>
                        <x-invitation-card
                            :design="$previewDesign"
                            :category-slug="$previewType?->slug"
                            :kicker="$restoreCreateInput ? old('kicker', '') : ''"
                            :title="$restoreCreateInput ? old('title', '') : ''"
                            :hosts="$previewHosts"
                            :invite-line="$restoreCreateInput ? old('invite_line') : null"
                            :guest-title-line="$restoreCreateInput ? old('guest_title_line') : null"
                            :headline="$restoreCreateInput ? old('headline') : null"
                            :when="''"
                            :venue="$restoreCreateInput ? old('venue', '') : ''"
                            :message="$restoreCreateInput ? old('message') : null"
                            :closing-line="$restoreCreateInput ? old('closing_line') : null"
                            :contact-line="$restoreCreateInput ? old('contact_line') : null"
                            :hosted-by="(! $restoreCreateInput || old('show_hosted_by')) ? auth()->user()->name : null"
                            :dress-code="$restoreCreateInput ? old('dress_code') : null"
                            :dress-code-colors="$previewDressCodeColors"
                            placeholders
                            class="emca-create-event-preview"
                            data-preview-card
                            data-preview-placeholders="1"
                        />
                    </x-live-card-preview>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
        (() => {
            if (window.emcaCreateEventModal) {
                return;
            }

            window.emcaCreateEventModal = true;

            const currentForm = () => document.getElementById('createEventModal')?.querySelector('form');

            // Fit, flip and colours of the card frame live in resources/js/live-card-preview.js (shared with Edit invitation).
            const refreshPreview = () => {
                const form = currentForm();
                form?.querySelector('[data-organization-host-toggle]')?.dispatchEvent(new Event('change'));
                form?.dispatchEvent(new Event('input'));
                form?.dispatchEvent(new Event('change'));
            };

            document.addEventListener('click', (event) => {
                const trigger = event.target.closest('[data-bs-target="#createEventModal"]');
                const modal = document.getElementById('createEventModal');
                const form = currentForm();

                if (!form || !trigger) {
                    return;
                }

                const draftKey = form.dataset.eventDraftKey;
                const keepValues = Boolean(draftKey && window.sessionStorage.getItem(draftKey))
                    || modal?.dataset.emcaOpen === '1';

                if (! keepValues) {
                    form.reset();
                }

                queueMicrotask(refreshPreview);
            }, true);

            document.addEventListener('click', (event) => {
                if (! event.target.closest('[data-create-preview-toggle]')) {
                    return;
                }

                document.querySelector('#createEventModal .emca-create-event-layout')?.classList.toggle('is-previewing');
                // The card is measured when it becomes visible.
                window.dispatchEvent(new Event('resize'));
            });

            const openIfRequested = () => {
                const modal = document.getElementById('createEventModal');

                if (modal?.dataset.emcaOpen === '1' && window.bootstrap?.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(modal).show();
                    refreshPreview();
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', openIfRequested);
            } else {
                openIfRequested();
            }
        })();
    </script>