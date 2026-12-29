@php
    $open = $open ?? false;
    $tz = $event->scheduleTimezone();
@endphp
<div class="modal fade" id="committee-meeting-view-modal" tabindex="-1" aria-labelledby="committee-meeting-view-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="committee-meeting-view-modal-label">{{ __('View meeting') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold mb-1 text-break">{{ $meeting->title }}</p>
                <p class="text-body mb-3">{{ $meeting->committee?->name }} · {{ $meeting->held_at?->timezone($tz)->translatedFormat('j M Y, g:i A') }}</p>

                <h3 class="h6">{{ __('Agenda') }}</h3>
                @if (filled($meeting->agenda))
                    <p class="text-body text-break" style="white-space: pre-wrap;">{{ $meeting->agenda }}</p>
                @else
                    <p class="text-body">{{ __('No agenda recorded.') }}</p>
                @endif

                <h3 class="h6">{{ __('Minutes / decisions') }}</h3>
                @if (filled($meeting->minutes))
                    <p class="text-body text-break" style="white-space: pre-wrap;">{{ $meeting->minutes }}</p>
                @else
                    <p class="text-body">{{ __('No minutes recorded.') }}</p>
                @endif

                <h3 class="h6">{{ __('Attendance') }}</h3>
                @forelse ($meeting->attendees as $guest)
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom py-1">
                        <span class="text-break">{{ $guest->name }}</span>
                        <span class="badge bg-light text-dark">{{ $meeting->attendanceFor($guest)?->label() ?? __('Member') }}</span>
                    </div>
                @empty
                    <p class="text-body mb-0">{{ __('No attendance recorded.') }}</p>
                @endforelse
            </div>
            <div class="modal-footer">
                <a class="btn btn-light" href="{{ route('events.committees.index', ['event' => $event, 'meeting' => $meeting->getRouteKey()]) }}">{{ __('Edit') }}</a>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
