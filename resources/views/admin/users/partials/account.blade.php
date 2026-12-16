@php
    $ownAccount = $ownAccount ?? false;
    $eventRoute = ($ownAccount && ! $user->isSuperAdmin()) ? 'events.show' : 'admin.events.show';
@endphp

@if ($user->isSuperAdmin())
    <div class="row">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column align-items-center text-center justify-content-center py-4">
                    <div class="avatar avatar-xl rounded-circle bg-primary text-white fs-3 flex-shrink-0">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                    <h2 class="h4 mt-3 mb-2">{{ $user->name }}</h2>
                    <span class="badge bg-primary-subtle text-primary">{{ $user->role->label() }}</span>
                    <p class="text-body mt-3 mb-0">{{ __('This account manages the platform.') }}</p>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="card-title mb-0">{{ __('Profile details') }}</h6>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex gap-3 align-items-start">
                        <i class="fi fi-rr-phone-call text-primary mt-1"></i>
                        <div>
                            <span class="text-body d-block small">{{ __('Sign-in number') }}</span>
                            <span class="fw-semibold">{{ $user->localPhone() }}</span>
                            @if ($user->localPhone() !== $user->phone)
                                <small class="text-body d-block">{{ $user->phone }}</small>
                            @endif
                        </div>
                    </li>
                    <li class="list-group-item d-flex gap-3 align-items-start">
                        <i class="fi fi-rr-envelope text-primary mt-1"></i>
                        <div class="min-w-0">
                            <span class="text-body d-block small">{{ __('Email') }}</span>
                            <span class="fw-semibold text-break">{{ $user->email }}</span>
                        </div>
                    </li>
                    @foreach ($user->contactDetails as $detail)
                        <li class="list-group-item d-flex gap-3 align-items-start">
                            <i @class(['text-primary mt-1', 'fi fi-rr-phone-call' => $detail->kind === \App\UserContactDetailKind::Phone, 'fi fi-rr-envelope' => $detail->kind === \App\UserContactDetailKind::Email])></i>
                            <div class="min-w-0">
                                <span class="text-body d-block small">{{ $detail->kind === \App\UserContactDetailKind::Phone ? __('Other phone numbers') : __('Other email addresses') }}</span>
                                <span class="fw-semibold text-break">{{ $detail->displayValue() }}</span>
                            </div>
                        </li>
                    @endforeach
                    <li class="list-group-item d-flex gap-3 align-items-start">
                        <i class="fi fi-rr-calendar text-primary mt-1"></i>
                        <div>
                            <span class="fw-semibold">{{ __('Joined :date', ['date' => $user->created_at->translatedFormat('d M Y')]) }}</span>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
@else
<div class="row">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex gap-3 flex-column flex-sm-row align-items-sm-center">
                    <div class="avatar avatar-xl rounded-circle bg-primary text-white fs-3 flex-shrink-0">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                    <div class="min-w-0">
                        <h2 class="h5 mb-1">{{ $user->name }}</h2>
                        <span @class(['badge', 'bg-info-subtle text-dark' => $user->isLead(), 'bg-light text-dark' => ! $user->isLead()])>{{ $user->role->label() }}</span>
                    </div>
                </div>
                <ul class="list-unstyled mb-0 mt-4 row row-cols-1 row-cols-md-2 g-3">
                    <li class="col d-flex gap-2"><i class="fi fi-rr-phone-call text-primary"></i><span>{{ $user->localPhone() }} <small class="text-body">({{ $user->phone }})</small></span></li>
                    <li class="col d-flex gap-2"><i class="fi fi-rr-envelope text-primary"></i><span class="text-break">{{ $user->email }}</span></li>
                    @foreach ($user->contactDetails as $detail)
                        <li class="col d-flex gap-2">
                            <i @class(['text-primary', 'fi fi-rr-phone-call' => $detail->kind === \App\UserContactDetailKind::Phone, 'fi fi-rr-envelope' => $detail->kind === \App\UserContactDetailKind::Email])></i>
                            <span class="text-break">{{ $detail->displayValue() }}</span>
                        </li>
                    @endforeach
                    @if ($user->isLead())
                        <li class="col d-flex gap-2">
                            <i class="fi fi-rr-marker text-primary"></i>
                            <span>
                                @if ($user->hasCompletedProfile())
                                    {{ collect([$user->street, $user->ward, $user->district, $user->region, $user->country])->filter()->implode(', ') ?: __('Address not provided') }}
                                @else
                                    <span class="badge bg-warning-subtle text-dark">{{ __('Profile details pending') }}</span>
                                @endif
                            </span>
                        </li>
                    @endif
                    <li class="col d-flex gap-2"><i class="fi fi-rr-calendar text-primary"></i><span>{{ __('Joined :date', ['date' => $user->created_at->translatedFormat('d M Y')]) }}</span></li>
                        <li class="col d-flex gap-2">
                            <i class="fi fi-rr-calendar-clock text-primary"></i>
                            <span>
                                @if ($user->hasActiveSubscription())
                                    {{ __('Subscribed until :date', ['date' => $user->subscription_ends_at->timezone(config('app.timezone'))->translatedFormat('d M Y')]) }}
                                @else
                                    <span class="badge bg-warning-subtle text-warning">{{ __('No active subscription') }}</span>
                                @endif
                            </span>
                        </li>
                        <li class="col d-flex gap-2">
                            <i class="fi fi-rr-shield-check text-primary"></i>
                            <span>{{ $user->hasVerifiedPhone() ? __('Phone verified') : __('Phone not verified') }}</span>
                        </li>
                </ul>
            </div>
        </div>
    </div>

        <div class="col-lg-5">
            <div class="card emca-wallet-card h-100">
                <div class="card-body d-flex flex-column justify-content-center">
                    <span class="emca-card-label">{{ __('Wallet balance') }}</span>
                    <strong class="d-block display-6 fw-bold mb-3">TZS {{ number_format($user->wallet_balance) }}</strong>
                    <div class="emca-wallet-meta text-sm">
                        <span><small>{{ __('Topped up') }}</small><strong>TZS {{ number_format($toppedUp) }}</strong></span>
                        <span><small>{{ __('Spent') }}</small><strong>TZS {{ number_format($spent) }}</strong></span>
                    </div>
                </div>
            </div>
        </div>
</div>

    <div class="row">
        <div class="col-12">
            @include('admin.users.partials.account-events')
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5">
            <div class="card overflow-hidden">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="card-title mb-0">{{ __('Top-up requests') }}</h6>
                    <a href="{{ $ownAccount ? route('wallet.index') : route('admin.top-ups.index', ['q' => $user->phone]) }}" class="btn btn-sm btn-outline-light btn-shadow">{{ __('View all') }}</a>
                </div>
                <ul class="list-group list-group-flush">
                    @forelse ($topUps as $topUp)
                        <li class="list-group-item d-flex align-items-center gap-2">
                            <div class="min-w-0 me-auto">
                                <span class="d-block fw-semibold">TZS {{ number_format($topUp->amount) }}</span>
                                <small class="text-body">{{ $topUp->method->label() }} · {{ $topUp->reference }}</small>
                            </div>
                            <span class="badge {{ $topUp->status->badgeClass() }}">{{ $topUp->status->label() }}</span>
                        </li>
                    @empty
                        <li class="list-group-item"><div class="emca-empty py-3">{{ __('No top-ups yet.') }}</div></li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card overflow-hidden">
                <div class="card-header">
                    <h6 class="card-title mb-0">{{ __('Wallet statement') }}</h6>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Details') }}</th>
                                <th class="text-end">{{ __('Amount') }}</th>
                                <th class="text-end">{{ __('Balance') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $transaction)
                                <tr>
                                    <td class="text-nowrap">{{ $transaction->created_at->translatedFormat('d M Y, H:i') }}</td>
                                    <td>
                                        <span class="d-block">{{ $transaction->description }}</span>
                                        <small class="text-body">
                                            {{ $transaction->type->label() }}
                                            @if ($transaction->event)
                                                · {{ $transaction->event->title }}
                                            @endif
                                            @if ($transaction->recorder)
                                                · {{ __('by :name', ['name' => $transaction->recorder->name]) }}
                                            @endif
                                        </small>
                                    </td>
                                    <td @class(['text-end text-nowrap fw-semibold', 'emca-money-in' => $transaction->isCredit(), 'emca-money-out' => ! $transaction->isCredit()])>
                                        {{ $transaction->isCredit() ? '+' : '−' }}{{ number_format(abs($transaction->amount)) }}
                                    </td>
                                    <td class="text-end text-nowrap">{{ number_format($transaction->balance_after) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><div class="emca-empty">{{ __('No wallet activity yet.') }}</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($transactions->hasPages())
                    <div class="card-footer">{{ $transactions->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </div>

    @unless ($ownAccount)
        <div class="row">
            <div class="col-12">
                <div class="card overflow-hidden">
                    <div class="card-header">
                        <h6 class="card-title mb-0">{{ __('Recent activity') }}</h6>
                    </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('When') }}</th>
                                <th>{{ __('Action') }}</th>
                                <th>{{ __('Event') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($activities as $activity)
                                <tr>
                                    <td class="text-nowrap">{{ $activity->created_at?->diffForHumans() }}</td>
                                    <td>{{ $activity->label() }}</td>
                                    <td>
                                        @if ($activity->event)
                                            <a href="{{ route($eventRoute, $activity->event) }}">{{ $activity->event->title }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3"><div class="emca-empty">{{ __('No host activity recorded yet.') }}</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                </div>
            </div>
        </div>
    @endunless
@endif
