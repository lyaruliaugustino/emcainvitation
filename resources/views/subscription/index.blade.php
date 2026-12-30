@extends('layouts.dashboard')

@section('title', __('Subscription'))
@section('heading', __('Subscription'))
@section('subheading', __('Choose how long you want to use Jumuika Pass. The price depends on the period you choose.'))

@php
    $paymentErrors = $errors->getBag('subscriptionPayment');
    $isActive = $user->hasActiveSubscription();
    $startStep = $paymentErrors->any() ? 3 : ($errors->has('wallet') ? 2 : 1);
    $openSubscriptionModal = $plans->isNotEmpty() && (! $isActive || $paymentErrors->any() || $errors->has('period') || $errors->has('wallet'));
@endphp

@section('actions')
    @if ($plans->isNotEmpty())
        <button type="button" class="btn btn-primary waves-effect waves-light" data-bs-toggle="modal" data-bs-target="#hostSubscriptionModal">
            <i class="fi fi-rr-calendar-clock me-1"></i> {{ $isActive ? __('Add more time') : __('Subscribe') }}
        </button>
    @endif
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            @if ($isActive)
                <div class="alert alert-success d-flex gap-3 align-items-center" role="status" data-emca-persist>
                    <i class="fi fi-rr-badge-check fs-4"></i>
                    <div>
                        <strong class="d-block">{{ __('Your subscription is active') }}</strong>
                        {{ trans_choice('Active until :date, :count day left. Paying now adds time after that date.|Active until :date, :count days left. Paying now adds time after that date.', $user->subscriptionDaysLeft(), ['date' => $user->subscription_ends_at->timezone(config('app.timezone'))->translatedFormat('j F Y'), 'count' => $user->subscriptionDaysLeft()]) }}
                    </div>
                </div>
            @else
                <div class="alert alert-warning d-flex gap-3 align-items-center" role="alert">
                    <i class="fi fi-rr-lock fs-4"></i>
                    <div>
                        <strong class="d-block">{{ __('Your account is not active yet') }}</strong>
                        {{ $user->subscription_ends_at
                            ? __('Your subscription ended on :date. Subscribe again to open your events, guests and wallet.', ['date' => $user->subscription_ends_at->timezone(config('app.timezone'))->translatedFormat('j F Y')])
                            : __('Choose a subscription to start using your dashboard.') }}
                    </div>
                </div>
            @endif

            @foreach ($pendingPayments as $pendingPayment)
                <div class="alert alert-info d-flex gap-3 align-items-center" role="status">
                    <img src="{{ $pendingPayment->method->logo() }}" alt="" class="emca-method-logo-sm">
                    <span>{{ __('We are checking your payment of TZS :amount (:reference) for :period. Your account opens as soon as it is confirmed.', ['amount' => number_format($pendingPayment->amount), 'reference' => $pendingPayment->reference, 'period' => mb_strtolower($pendingPayment->subscription_period->label())]) }}</span>
                </div>
            @endforeach

            @if ($plans->isEmpty())
                <div class="card"><div class="card-body"><div class="emca-empty">{{ __('Subscriptions are not open yet. Please contact Jumuika Pass support.') }}</div></div></div>
            @else
                <div class="card">
                    <div class="card-body">
                        <p class="text-body mb-0">{{ __('Choose a period, then pay from your wallet or with mobile money.') }}</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h2 class="card-title h6 mb-0">{{ __('What you get') }}</h2></div>
                <div class="card-body">
                    <ul class="emca-check-list mb-0">
                        <li>{{ __('Unlimited events, guest lists and check-in at the door') }}</li>
                        <li>{{ __('Card designer with every template') }}</li>
                        <li>{{ __('Pledges, budget, tasks and vendors') }}</li>
                        <li>{{ __('Messages are still paid per guest or by package') }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h2 class="card-title h6 mb-0">{{ __('Subscription history') }}</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse ($history as $subscription)
                        <li class="list-group-item d-flex justify-content-between gap-2">
                            <span>
                                <span class="d-block fw-semibold">{{ $subscription->period->label() }}</span>
                                <small class="text-body">{{ $subscription->starts_at->timezone(config('app.timezone'))->translatedFormat('j M Y') }} – {{ $subscription->ends_at->timezone(config('app.timezone'))->translatedFormat('j M Y') }}</small>
                            </span>
                            <strong class="text-nowrap">TZS {{ number_format($subscription->amount) }}</strong>
                        </li>
                    @empty
                        <li class="list-group-item"><div class="emca-empty py-3">{{ __('No subscriptions yet.') }}</div></li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @if ($plans->isNotEmpty())
        <style>
            /* The form sits between the window and its body, so it has to pass the scrolling on. */
            #hostSubscriptionModal form {
                display: flex;
                flex-direction: column;
                min-height: 0;
                max-height: 100%;
                overflow: hidden;
            }

            #hostSubscriptionModal .modal-body {
                min-height: 0;
                overflow-y: auto;
            }

            #hostSubscriptionModal .modal-footer .btn {
                width: auto;
            }

            #hostSubscriptionModal .emca-transaction-code:not(:placeholder-shown) {
                text-transform: uppercase;
            }

            @media (max-width: 575.98px) {
                #hostSubscriptionModal .emca-plan-option {
                    padding: 0.75rem 1rem !important;
                }
            }
        </style>
        <div class="modal fade" id="hostSubscriptionModal" tabindex="-1" aria-labelledby="hostSubscriptionModalLabel" aria-hidden="true" @if ($openSubscriptionModal) data-emca-open="1" @endif>
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form method="POST" action="{{ route('subscription.store') }}" data-subscription-form data-multistep data-multistep-ready="1" data-start-step="{{ $startStep }}">
                        @csrf
                        <div class="modal-header">
                            <div>
                                <h2 class="modal-title h5" id="hostSubscriptionModalLabel">{{ $isActive ? __('Add more time') : __('Subscribe') }}</h2>
                                <p class="text-body small mb-0">{{ __('Choose a period, then pay from your wallet or with mobile money.') }}</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex flex-wrap gap-2 mb-3 emca-subscription-steps" aria-label="{{ __('Subscription') }}">
                                <button type="button" class="badge bg-primary" data-step-indicator="1" data-step-jump="1">{{ __('1. Period') }}</button>
                                <button type="button" class="badge bg-light text-dark border" data-step-indicator="2" data-step-jump="2">{{ __('2. Payment') }}</button>
                                <button type="button" class="badge bg-light text-dark border" data-step-indicator="3" data-step-jump="3">{{ __('3. Details') }}</button>
                            </div>

                            <div class="border rounded-3 px-3 py-2 mb-3" data-subscription-summary hidden>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                <span><strong data-selected-label></strong> <small class="text-body d-block" data-selected-until></small></span>
                                <strong class="emca-plan-price text-nowrap">TZS <span data-selected-price></span></strong>
                                </div>
                            </div>

                            <section data-step-panel="1">
                                <div class="row g-3">
                                    @foreach ($plans as $plan)
                                        @php($endsOn = $plan->period->endsAfter($isActive ? $user->subscription_ends_at : now()))
                                        <div class="col-sm-6">
                                            <label class="d-block border rounded-3 p-3 h-100 emca-plan-option">
                                                <span class="d-flex justify-content-between align-items-start gap-2">
                                                    <span class="fw-semibold">{{ $plan->period->label() }}</span>
                                                    <input class="form-check-input" type="radio" name="period" value="{{ $plan->period->value }}" data-price="{{ $plan->price }}" data-label="{{ $plan->period->label() }}" data-until="{{ __('Until :date', ['date' => $endsOn->timezone(config('app.timezone'))->translatedFormat('j M Y')]) }}" @checked($selectedPeriod === $plan->period->value) required>
                                                </span>
                                                <span class="d-block emca-plan-price mt-2">TZS {{ number_format($plan->price) }}</span>
                                                <small class="d-block text-body">{{ __('About TZS :amount a day', ['amount' => number_format((int) round($plan->price / $plan->period->approximateDays()))]) }}</small>
                                                <small class="d-block text-body mt-1">{{ __('Until :date', ['date' => $endsOn->timezone(config('app.timezone'))->translatedFormat('j M Y')]) }}</small>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('period')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
                                @if ($paymentErrors->has('period'))<div class="invalid-feedback d-block mt-2">{{ $paymentErrors->first('period') }}</div>@endif
                            </section>

                            <section data-step-panel="2" hidden>
                                @error('wallet')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <div class="border rounded-3 p-3 h-100 d-flex flex-column">
                                            <span class="fw-semibold"><i class="fi fi-rr-wallet me-1" aria-hidden="true"></i> {{ __('Wallet') }}</span>
                                            <span class="text-body small mt-1">{{ __('Wallet balance') }}: <strong class="text-nowrap" data-wallet-balance="{{ $user->wallet_balance }}">TZS {{ number_format($user->wallet_balance) }}</strong></span>
                                            <p class="text-body small mt-1 mb-0" data-wallet-short hidden>{{ __('Your balance is not enough for this period. Pay with mobile money instead.') }}</p>
                                            <div class="mt-auto pt-3">
                                                <button type="submit" class="btn btn-primary waves-effect waves-light w-100" formaction="{{ route('subscription.store') }}" formnovalidate data-wallet-pay>{{ __('Pay from wallet') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="border rounded-3 p-3 h-100 d-flex flex-column">
                                            <span class="fw-semibold"><i class="fi fi-rr-mobile-notch me-1" aria-hidden="true"></i> {{ __('Mobile money or bank') }}</span>
                                            <span class="text-body small mt-1">{{ __('Send the money first, then enter the transaction code.') }}</span>
                                            <div class="mt-auto pt-3">
                                                <button type="button" class="btn btn-dark waves-effect waves-light w-100" data-step-next>{{ __('Pay with mobile money') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section data-step-panel="3" hidden>
                                <p class="text-body small">{{ __('Send exactly TZS') }} <strong data-selected-price></strong>, {{ __('then enter the transaction code. We confirm it and open your account.') }}</p>
                                <x-payment-method-options :methods="$methods" :selected="old('method', 'mpesa')" :error="$paymentErrors->first('method') ?: null" :required="false" />
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="subscription-reference">{{ __('Transaction code') }}</label>
                                        <input type="text" class="form-control emca-transaction-code @if ($paymentErrors->has('reference')) is-invalid @endif" id="subscription-reference" name="reference" value="{{ old('reference') }}" maxlength="64" placeholder="{{ __('For example: QK71ABC2XY') }}" autocomplete="off" data-step-required>
                                        @if ($paymentErrors->has('reference'))<div class="invalid-feedback">{{ $paymentErrors->first('reference') }}</div>@endif
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="subscription-payer-phone">{{ __('Number you paid from (optional)') }}</label>
                                        <input type="tel" class="form-control @if ($paymentErrors->has('payer_phone')) is-invalid @endif" id="subscription-payer-phone" name="payer_phone" value="{{ old('payer_phone', $user->localPhone()) }}" maxlength="32">
                                        @if ($paymentErrors->has('payer_phone'))<div class="invalid-feedback">{{ $paymentErrors->first('payer_phone') }}</div>@endif
                                    </div>
                                </div>
                            </section>
                        </div>
                        <div class="modal-footer flex-nowrap">
                            <button type="button" class="btn btn-light waves-effect waves-light me-auto" data-step-back hidden>{{ __('Back') }}</button>
                            <button type="button" class="btn btn-primary waves-effect waves-light" data-step-next data-step-only="1">{{ __('Continue') }} <i class="fi fi-rr-arrow-small-right ms-1"></i></button>
                            <button type="submit" class="btn btn-primary waves-effect waves-light" formaction="{{ route('subscription.payment') }}" data-step-submit data-step-only="3" hidden>
                                <i class="fi fi-rr-paper-plane me-1"></i> {{ __('Send payment for confirmation') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endpush

@push('scripts')
    <script>
        document.querySelectorAll('#hostSubscriptionModal form[data-subscription-form]').forEach((form) => {
            if (form.dataset.subscriptionStepsReady === '1') {
                return;
            }

            form.dataset.subscriptionStepsReady = '1';

            const panels = [...form.querySelectorAll('[data-step-panel]')];
            let current = Number(form.dataset.startStep || 1);

            const show = (step) => {
                current = Math.min(Math.max(step, 1), panels.length);
                form.dataset.currentStep = String(current);

                panels.forEach((panel) => {
                    const active = Number(panel.dataset.stepPanel) === current;

                    panel.hidden = ! active;
                    panel.querySelectorAll('[data-step-required]').forEach((input) => {
                        input.required = active;
                    });
                });

                form.querySelectorAll('[data-step-only]').forEach((button) => {
                    button.hidden = Number(button.dataset.stepOnly) !== current;
                });

                form.querySelectorAll('.modal-footer [data-step-back]').forEach((button) => {
                    button.hidden = current === 1;
                });

                form.querySelector('[data-subscription-summary]').hidden = current === 1;
                form.querySelector('.modal-body')?.scrollTo({ top: 0 });

                form.querySelectorAll('[data-step-indicator]').forEach((indicator) => {
                    const active = Number(indicator.dataset.stepIndicator) === current;

                    indicator.classList.toggle('bg-primary', active);
                    indicator.classList.toggle('bg-light', ! active);
                    indicator.classList.toggle('text-dark', ! active);
                    indicator.classList.toggle('border', ! active);
                    indicator.setAttribute('aria-current', active ? 'step' : 'false');
                });
            };

            const syncPrice = () => {
                const selected = form.querySelector('[name="period"]:checked');
                const price = Number(selected?.dataset.price ?? 0);
                const balance = Number(form.querySelector('[data-wallet-balance]')?.dataset.walletBalance ?? 0);
                const walletButton = form.querySelector('[data-wallet-pay]');
                const shortNote = form.querySelector('[data-wallet-short]');

                form.querySelectorAll('[data-selected-price]').forEach((node) => {
                    node.textContent = price.toLocaleString('en-US');
                });

                form.querySelectorAll('[data-selected-label]').forEach((node) => {
                    node.textContent = selected?.dataset.label ?? '';
                });

                form.querySelectorAll('[data-selected-until]').forEach((node) => {
                    node.textContent = selected?.dataset.until ?? '';
                });

                if (walletButton) {
                    const canAfford = selected !== null && balance >= price;

                    walletButton.disabled = ! canAfford;

                    if (shortNote) {
                        shortNote.hidden = canAfford || selected === null;
                    }
                }
            };

            const periodChosen = () => form.querySelector('[name="period"]:checked') instanceof HTMLInputElement;

            form.addEventListener('click', (event) => {
                const next = event.target instanceof Element ? event.target.closest('[data-step-next]') : null;
                const back = event.target instanceof Element ? event.target.closest('[data-step-back]') : null;
                const jump = event.target instanceof Element ? event.target.closest('[data-step-jump]') : null;

                if (next) {
                    if (current === 1 && ! periodChosen()) {
                        form.querySelector('[name="period"]')?.focus();

                        return;
                    }

                    show(current + 1);
                    syncPrice();

                    return;
                }

                if (back) {
                    show(current - 1);

                    return;
                }

                if (! jump) {
                    return;
                }

                const target = Number(jump.dataset.stepJump || 1);

                if (target > current && current === 1 && ! periodChosen()) {
                    form.querySelector('[name="period"]')?.focus();

                    return;
                }

                show(target);
                syncPrice();
            });

            // Pressing Enter would use the first submit button, which pays from the wallet. Send the open step instead.
            form.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter' || ! (event.target instanceof HTMLInputElement)) {
                    return;
                }

                event.preventDefault();
                form.querySelector(`[data-step-only="${current}"]`)?.click();
            });

            form.addEventListener('change', (event) => {
                if (event.target instanceof HTMLInputElement && event.target.name === 'period') {
                    syncPrice();
                }
            });

            show(current);
            syncPrice();
        });
    </script>
@endpush
