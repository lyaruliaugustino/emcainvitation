@php
    $relatedEvents = $relatedEvents ?? collect();
    $pickerSource = $pickerSource ?? null;
    $pickerGuests = $pickerGuests ?? collect();
    $pickerHasMore = $pickerHasMore ?? false;
    $fromQuery = $fromQuery ?? '';
@endphp
<div class="mb-4">
    <h3 class="h6">{{ __('From an earlier event') }}</h3>
    <p class="text-body">{{ __('Choose one event, then search by name or phone. A long list shows the first :count matches.', ['count' => \App\Support\RelatedEvents::PickerLimit]) }}</p>
    @error('source_event')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @error('guest_ids')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($relatedEvents->isEmpty())
        <p class="text-body mb-0">{{ __('No earlier events yet.') }}</p>
    @else
        @if ($pickerSource)
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h4 class="h6 mb-0">{{ $pickerSource->title }}</h4>
                <a class="btn btn-sm btn-light" href="{{ route('events.guests.index', ['event' => $event, 'modal' => 'add']) }}">{{ __('Change event') }}</a>
            </div>
        @endif
        <form method="GET" action="{{ route('events.guests.index', $event) }}" class="row g-2 align-items-end mb-3">
            <input type="hidden" name="modal" value="add">
            @if ($pickerSource)
                <input type="hidden" name="from_event" value="{{ $pickerSource->getRouteKey() }}">
            @else
                <div class="col-md-5">
                    <label class="form-label" for="copy-source-event">{{ __('Event') }}</label>
                    <select id="copy-source-event" name="from_event" class="form-select">
                        <option value="">{{ __('Choose an event') }}</option>
                        @foreach ($relatedEvents as $earlier)
                            <option value="{{ $earlier->getRouteKey() }}">{{ $earlier->title }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="{{ $pickerSource ? 'col-md-8' : 'col-md-5' }}">
                <label class="form-label" for="copy-source-query">{{ __('Name or phone') }}</label>
                <input id="copy-source-query" name="from_q" value="{{ $fromQuery }}" class="form-control">
            </div>
            <div class="{{ $pickerSource ? 'col-md-4' : 'col-md-2' }}">
                <x-button variant="secondary" class="btn-sm w-100">{{ __('Show guests') }}</x-button>
            </div>
        </form>
        @if ($pickerSource)
            @if ($pickerGuests->isEmpty())
                <p class="text-body mb-0">
                    @if ((int) $pickerSource->guests_count === 0)
                        {{ __('No guests on this event yet.') }}
                    @elseif ($fromQuery !== '')
                        {{ __('No guests match this list.') }}
                    @else
                        {{ __('These people are already on this event.') }}
                    @endif
                </p>
            @else
                <form method="POST" action="{{ route('events.guests.copy', $event) }}">
                    @csrf
                    <input type="hidden" name="source_event" value="{{ $pickerSource->getRouteKey() }}">
                    <div class="d-grid gap-2 mb-3 overflow-auto" style="max-height: 16rem;">
                        @foreach ($pickerGuests as $guest)
                            <div class="form-check mb-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="guest_ids[]"
                                    value="{{ $guest->getRouteKey() }}"
                                    id="copy-guest-{{ $guest->getRouteKey() }}"
                                    @checked(is_array(old('guest_ids')) && in_array($guest->getRouteKey(), old('guest_ids'), true))
                                >
                                <label class="form-check-label" for="copy-guest-{{ $guest->getRouteKey() }}">
                                    {{ $guest->name }}@if ($guest->phone) · {{ $guest->phone }}@endif
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @if ($pickerHasMore)
                        <p class="small text-body">{{ __('Showing the first :count guests. Search by name or phone to see others.', ['count' => \App\Support\RelatedEvents::PickerLimit]) }}</p>
                    @endif
                    <x-button>{{ __('Add selected guests') }}</x-button>
                </form>
            @endif
        @endif
    @endif
</div>
