{{-- Analytics module: charts (dashboard stack) + compact extras. --}}
@php
    $guestsIndex = route('events.guests.index', $event);
    $attendingUrl = route('events.guests.index', ['event' => $event, 'rsvp' => \App\RsvpStatus::Attending->value]);
    $pendingUrl = route('events.guests.index', ['event' => $event, 'rsvp' => \App\RsvpStatus::Pending->value]);
    $declinedUrl = route('events.guests.index', ['event' => $event, 'rsvp' => \App\RsvpStatus::Declined->value]);
    $capacity = $analytics->capacityLabel();
    $besideCard = $besideCard ?? false;
    $chartColClass = $besideCard
        ? 'col-md-6'
        : 'col-lg-'.($analytics->capacityPercent() !== null ? '4' : '6');
    $rsvpLegend = [
        ['label' => \App\RsvpStatus::Attending->label(), 'total' => $analytics->attending, 'href' => $attendingUrl],
        ['label' => \App\RsvpStatus::Declined->label(), 'total' => $analytics->declined, 'href' => $declinedUrl],
        ['label' => \App\RsvpStatus::Pending->label(), 'total' => $analytics->pending, 'href' => $pendingUrl],
    ];
@endphp
<section id="analytics" @class(['mt-1', 'mb-5' => ! $besideCard, 'mb-0' => $besideCard])>
    @if ($analytics->isEmpty())
        <div class="card">
            <div class="card-header">
                <h2 class="h6 mb-0">{{ __('Snapshot') }}</h2>
            </div>
            <div class="card-body">
                <p class="text-body">{{ __('No guests yet. Add guests or share the signup link to see RSVP and open rates here.') }}</p>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <a class="btn btn-primary" href="{{ route('events.guests.index', ['event' => $event, 'modal' => 'add']) }}">
                        <i class="fi fi-rr-user-add me-1" aria-hidden="true"></i>{{ __('Add guest') }}
                    </a>
                    <x-overflow-menu>
                        <li>
                            <a class="dropdown-item" href="{{ $guestsIndex }}">{{ __('Open guests') }}</a>
                        </li>
                    </x-overflow-menu>
                </div>
            </div>
        </div>
    @else
        <div class="row g-3 mb-3">
            <div class="{{ $chartColClass }}">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between border-0 pb-0">
                        <h2 class="h6 card-title mb-0">{{ __('Guest replies') }}</h2>
                        <span class="badge bg-primary-subtle text-primary">{{ __(':percent% replied', ['percent' => $analytics->rsvpRate]) }}</span>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div style="flex: 1 1 8.5rem;">
                                <div class="ratio ratio-1x1 mx-auto" style="max-width: 11rem;">
                                    <canvas data-emca-chart="replies" data-emca-kind="doughnut" data-emca-style="thin"></canvas>
                                </div>
                            </div>
                            <div style="flex: 1 1 10.5rem;">
                                <div class="d-grid gap-3">
                                    @foreach ($rsvpLegend as $status)
                                        <a href="{{ $status['href'] }}" class="d-flex gap-1 align-items-center mx-1 text-decoration-none text-body">
                                            <i class="fa fa-circle text-2xs me-1" data-emca-swatch="{{ $loop->index }}"></i>
                                            <strong class="text-dark fw-semibold">{{ $analytics->invited === 0 ? 0 : round($status['total'] / $analytics->invited * 100) }}%</strong>
                                            {{ $status['label'] }}
                                            <span class="ms-auto text-body">{{ number_format($status['total']) }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($analytics->checkInEnabled)
                <div class="{{ $chartColClass }}">
                    <div class="card h-100">
                        <div class="card-header d-flex align-items-center justify-content-between border-0 pb-0">
                            <h2 class="h6 card-title mb-0">{{ __('Door check-in') }}</h2>
                            <span class="badge bg-light text-dark border">{{ $analytics->checkInRate }}%</span>
                        </div>
                        <div class="card-body pb-0">
                            <div data-emca-chart="checkIn" data-emca-kind="gauge" class="emca-gauge"></div>
                            <p class="text-center mb-0">{{ __(':checked of :total attending guests are checked in.', ['checked' => number_format($analytics->attendingCheckedIn), 'total' => number_format($analytics->attending)]) }}</p>
                            @if ($analytics->checkedIn > $analytics->attendingCheckedIn)
                                <p class="text-center small text-body-secondary mb-0">{{ __('Arrived without replying yes: :count', ['count' => number_format($analytics->checkedIn - $analytics->attendingCheckedIn)]) }}</p>
                            @endif
                        </div>
                        <div class="card-footer border-0">
                            <a href="{{ $attendingUrl }}" class="btn btn-sm btn-outline-primary w-100">
                                <i class="fi fi-rr-users me-1" aria-hidden="true"></i>{{ __('Open attending') }}
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            @if ($analytics->capacityPercent() !== null)
                <div class="{{ $chartColClass }}">
                    <div class="card h-100">
                        <div class="card-header d-flex align-items-center justify-content-between border-0 pb-0">
                            <h2 class="h6 card-title mb-0">{{ __('Capacity') }}</h2>
                            <span class="badge bg-light text-dark border">{{ $capacity }}</span>
                        </div>
                        <div class="card-body pb-0">
                            <div data-emca-chart="capacity" data-emca-kind="gauge" class="emca-gauge"></div>
                            <p class="text-center mb-0">{{ __(':seats of :max seats are booked by attending guests.', ['seats' => number_format($analytics->headcount), 'max' => number_format($analytics->maxAttendance)]) }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="h6 mb-0">{{ __('Guest funnel') }}</h2>
                <span class="badge bg-light text-dark border">{{ __('Open rate') }}: {{ $analytics->openRate }}%</span>
            </div>
            <div class="card-body py-2">
                <div data-emca-chart="funnel" data-emca-kind="bar" data-emca-style="compact"></div>
            </div>
        </div>

        @if ($analytics->meals !== [])
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between border-0 pb-0">
                    <h2 class="h6 card-title mb-0">
                        <a href="{{ $guestsIndex }}" class="text-decoration-none text-body">{{ __('Meal replies') }}</a>
                    </h2>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-sm-6">
                            <div class="maxw-250px ratio ratio-1x1 mx-auto">
                                <canvas data-emca-chart="meals" data-emca-kind="doughnut" data-emca-style="thin"></canvas>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-grid gap-3 mt-3 mt-sm-0">
                                @foreach ($analytics->meals as $meal)
                                    <div class="d-flex gap-1 align-items-center mx-1 text-body">
                                        <i class="fa fa-circle text-2xs me-1" data-emca-swatch="{{ $loop->index }}"></i>
                                        <strong class="text-dark fw-semibold">{{ number_format($meal['total']) }}</strong>
                                        {{ $meal['label'] }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif
</section>
