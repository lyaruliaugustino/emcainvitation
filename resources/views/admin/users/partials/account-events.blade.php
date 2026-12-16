<div class="card overflow-hidden">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h6 class="card-title mb-0">{{ __('Events') }} <span class="badge bg-light text-dark ms-1">{{ $user->events_count }}</span></h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('Event') }}</th>
                    <th>{{ __('Date') }}</th>
                    <th class="text-center">{{ __('Guests') }}</th>
                    <th>{{ __('Package') }}</th>
                    <th>{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($events as $event)
                    <tr>
                        <td>
                            <a href="{{ route($eventRoute, $event) }}" class="fw-semibold text-dark">{{ $event->title }}</a>
                            <small class="d-block text-body">{{ $event->type->label() }} · {{ $event->venue }}</small>
                        </td>
                        <td class="text-nowrap">{{ $event->event_date->translatedFormat('d M Y') }}</td>
                        <td class="text-center">{{ $event->guests_count }}</td>
                        <td>{{ $event->package?->name ?? __('Pay as you go') }}</td>
                        <td><span class="badge bg-light text-dark">{{ $event->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="emca-empty">{{ $user->isLead() ? __('This lead has not created an event yet.') : __('This host has not created an event yet.') }}</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
