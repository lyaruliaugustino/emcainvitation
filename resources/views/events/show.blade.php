@extends('layouts.dashboard')

@section('title', $event->title)
@section('heading', $event->title)

@php
    $tz = $event->scheduleTimezone();
    $when = $event->event_date->timezone($tz)->translatedFormat('l, j F Y, g:i A');
    $statusBits = $event->status->label();
    if ($event->isOngoing()) {
        $statusBits .= ' · '.__('Ongoing');
    }
    if ($event->isCompletedDerived()) {
        $statusBits .= ' · '.__('Completed');
    }
    $workspaceSubheading = $event->type->label().', '.$statusBits.' · '.$event->hostsLabel().', '.$when.' · '.$event->venue;
@endphp

@section('subheading', $workspaceSubheading)

@section('content')
    @if ($event->needsScheduleChangeNotice())
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4" role="status" data-schedule-change-notice>
            <div>
                <strong class="d-block">{{ __('Date or venue changed after publish') }}</strong>
                <p class="mb-0 small">{{ __('Guests are not notified automatically. Send an update yourself (Messages) with the new time or place.') }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                @if ($event->moduleEnabled('messages'))
                    <a href="{{ route('events.messages.index', $event) }}" class="btn btn-sm btn-outline-dark"><i class="fi fi-rr-paper-plane me-1" aria-hidden="true"></i>{{ __('Go to messages') }}</a>
                    <x-overflow-menu>
                        <li>
                            <form method="POST" action="{{ route('events.schedule-notice.dismiss', $event) }}">
                                @csrf
                                <button type="submit" class="dropdown-item">{{ __('Dismiss') }}</button>
                            </form>
                        </li>
                    </x-overflow-menu>
                @else
                    <form method="POST" action="{{ route('events.schedule-notice.dismiss', $event) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning"><i class="fi fi-rr-cross me-1" aria-hidden="true"></i>{{ __('Dismiss') }}</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    <section id="overview" class="mb-4">
        <div class="card">
            <div class="card-body">
                <p class="mb-0">
                    <span class="badge text-bg-secondary">{{ $event->status->label() }}</span>
                    @if ($event->isOngoing())
                        <span class="badge text-bg-success">{{ __('Ongoing') }}</span>
                    @endif
                    @if ($event->isCompletedDerived())
                        <span class="badge text-bg-dark">{{ __('Completed') }}</span>
                    @endif
                    @if ($event->payment_status)
                        <span class="badge text-bg-light text-dark border">{{ $event->payment_status->label() }}</span>
                    @endif
                    @if ($event->package)
                        <span class="badge text-bg-primary">{{ $event->package->name }}</span>
                    @endif
                </p>
                @if ($event->cover_path)
                    <img src="{{ asset('storage/'.$event->cover_path) }}" alt="" class="img-fluid rounded mt-3" style="max-height: 12rem; object-fit: cover; width: 100%;">
                @endif
                @if ($event->description)
                    <p class="mt-3 mb-0 text-body">{{ $event->description }}</p>
                @endif

                <div class="row g-3 emca-overview-stats {{ ($event->cover_path || $event->description) ? 'mt-3' : 'mt-1' }}">
                    @foreach ([
                        [__('Guests'), $event->guests_count, 'bg-primary', 'fi-sr-users'],
                        [__('Attending seats'), $headcount, 'bg-success', 'fi-sr-user-add'],
                        [__('Checked in'), $event->checked_in_count, 'bg-warning', 'fi-sr-check-circle'],
                        [__('Balance'), 'TZS '.number_format($income - $expense), 'bg-info', 'fi-sr-coins'],
                    ] as [$label, $value, $tone, $icon])
                        <div class="col-6 col-lg-3">
                            <div class="card {{ $tone }} bg-opacity-05 shadow-none border-0 h-100">
                                <div class="card-body">
                                    <div class="avatar avatar-sm {{ $tone }} rounded-circle text-white mb-3">
                                        <i class="fi {{ $icon }}"></i>
                                    </div>
                                    <h3 class="mb-1">{{ $value }}</h3>
                                    <h6 class="mb-0">{{ $label }}</h6>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Card stays ~1/3 width; analytics sits beside it. --}}
    <div class="row g-3 mb-4 align-items-start">
        <div class="col-12 col-lg-4">
            <x-invitation-card
                :design="$event->cardDesign()"
                :kicker="$event->cardKicker()"
                :title="$event->title"
                :hosts="$event->cardHostsLabel()"
                :invite-line="$event->invite_line"
                :guest-title-line="$event->guest_title_line"
                :headline="$event->cardHeadline()"
                :when="$when"
                :venue="$event->venue"
                :message="$event->cardMessage()"
                :closing-line="$event->closing_line"
                :contact-line="$event->contact_line"
                :hosted-by="$event->cardHostedBy()"
                :dress-code="$event->dress_code"
                :dress-code-colors="$event->dress_code_colors ?? []"
                :lines="$event->weddingCardLines()"
                compact
            />
            <div class="d-flex flex-wrap gap-2 mt-3">
                <a href="{{ route('events.design.edit', $event) }}" class="btn btn-primary waves-effect waves-light">
                    <i class="fi fi-rr-palette me-1"></i> {{ __('Edit invitation') }}
                </a>
            </div>
        </div>
        <div class="col-12 col-lg-8">
            @include('events.partials.workspace-analytics', ['besideCard' => true])
        </div>
    </div>

    @include('events.partials.workspace-module-charts')

    @if ($chartData !== [])
        <script type="application/json" id="emca-dashboard-data">@json($chartData)</script>
    @endif
@endsection

@if ($chartData !== [])
    @push('scripts')
        <script src="{{ asset('admin/assets/libs/chartjs/chart.js') }}"></script>
        <script src="{{ asset('admin/assets/libs/apexcharts/apexcharts.min.js') }}"></script>
        <script src="{{ asset('admin/assets/js/emca-dashboard.js') }}?v={{ filemtime(public_path('admin/assets/js/emca-dashboard.js')) }}" data-emca-rerun></script>
    @endpush
@endif
