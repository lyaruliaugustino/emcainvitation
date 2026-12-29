{{-- Guest management module (workspace page). --}}
@php
    $control = $control ?? 'form-select';
    $tz = $event->scheduleTimezone();
    $rsvpFilter = $rsvpFilter ?? '';
    $openGuestModal = $openGuestModal ?? null;
    $editGuest = $editGuest ?? null;
@endphp
<section id="guests" class="mt-1">
    <div class="row g-3 mb-3">
        @foreach ([
            [__('Guests'), $event->guests_count, 'bg-primary', 'fi-sr-users'],
            [\App\RsvpStatus::Pending->label(), $event->pending_count, 'bg-warning', 'fi-sr-clock'],
            [\App\RsvpStatus::Attending->label(), $event->attending_count, 'bg-success', 'fi-sr-user-add'],
            [\App\RsvpStatus::Declined->label(), $event->declined_count, 'bg-secondary', 'fi-sr-cross'],
        ] as [$label, $value, $tone, $icon])
            <div class="col-6 col-lg-3">
                <div class="card {{ $tone }} bg-opacity-05 shadow-none border-0 h-100">
                    <div class="card-body py-3">
                        <div class="avatar avatar-sm {{ $tone }} rounded-circle text-white mb-2">
                            <i class="fi {{ $icon }}"></i>
                        </div>
                        <h3 class="mb-0 h4">{{ $value }}</h3>
                        <p class="mb-0 small">{{ $label }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="card-title mb-0">{{ __('Guest list') }}</h2>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#guest-add-modal">
                    <i class="fi fi-rr-user-add me-1" aria-hidden="true"></i>{{ __('Add guest') }}
                </button>
                <x-overflow-menu>
                    <li>
                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#guest-import-modal">
                            <i class="fi fi-rr-file-import me-2" aria-hidden="true"></i>{{ __('Import CSV') }}
                        </button>
                    </li>
                </x-overflow-menu>
            </div>
        </div>
        <div class="px-3 py-3 border-bottom">
            <form method="GET" action="{{ route('events.guests.index', $event) }}" class="d-flex flex-column gap-3" id="guest-filters">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <input name="q" value="{{ request('q') }}" placeholder="{{ __('Name, phone, or card') }}" class="form-control form-control-sm" style="width: 16rem; max-width: 100%;" aria-label="{{ __('Name, phone, or card') }}">
                    @if ($rsvpFilter !== '')
                        <input type="hidden" name="rsvp" value="{{ $rsvpFilter }}">
                    @endif
                    <x-button variant="secondary" class="btn-sm text-nowrap flex-shrink-0"><i class="fi fi-rr-search me-1" aria-hidden="true"></i>{{ __('Search') }}</x-button>
                </div>
                <div class="emca-filter-pills" role="group" aria-label="{{ __('Reply') }}">
                    <a href="{{ route('events.guests.index', array_filter(['event' => $event, 'q' => request('q') ?: null])) }}" @class(['active' => $rsvpFilter === ''])>{{ __('All') }}</a>
                    @foreach (\App\RsvpStatus::cases() as $status)
                        <a
                            href="{{ route('events.guests.index', array_filter(['event' => $event, 'q' => request('q') ?: null, 'rsvp' => $status->value])) }}"
                            @class(['active' => $rsvpFilter === $status->value])
                        >{{ $status->label() }}</a>
                    @endforeach
                </div>
            </form>
        </div>

        <div class="table-responsive emca-data-panel" data-simplebar>
            <table class="table table-hover align-middle mb-0 emca-guest-table">
                <thead>
                    <tr>
                        <th>{{ __('Guest') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Gender') }}</th>
                        <th>{{ __('Card') }}</th>
                        <th>{{ __('Reply') }}</th>
                        <th>{{ __('Door') }}</th>
                        <th class="text-center">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($guests as $guest)
                        <tr>
                            <td>
                                <p class="fw-semibold mb-0">{{ $guest->name }}</p>
                                @if ($guest->phone)
                                    <p class="text-body mb-0">{{ $guest->phone }}</p>
                                @endif
                                @if (filled($guest->meal_preference))
                                    <p class="text-body mb-0">{{ __('Meal') }}: {{ $guest->meal_preference }}</p>
                                @endif
                            </td>
                            <td>{{ $guest->email ?: '—' }}</td>
                            <td>{{ $guest->gender?->label() ?? '—' }}</td>
                            <td class="font-monospace">
                                @if ($guest->cardIsIssued())
                                    {{ $guest->serial }}
                                @else
                                    <span class="text-body">{{ __('Waiting for payment') }}</span>
                                @endif
                            </td>
                            <td>
                                {{ $guest->rsvp_status->label() }}, {{ $guest->party_size }}
                                <span class="d-block text-body">{{ $guest->opened_at ? __('Opened :date', ['date' => $guest->opened_at->timezone($tz)->translatedFormat('j M, g:i A')]) : __('Not opened') }}</span>
                            </td>
                            <td>{{ $guest->checked_in_at ? $guest->checked_in_at->timezone($tz)->translatedFormat('j M, g:i A') : __('Not yet') }}</td>
                            <td class="text-center">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light btn-icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Action') }}">
                                        <i class="fi fi-rr-menu-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        @if ($guest->cardIsIssued())
                                            @if ($guest->whatsAppUrl())
                                                <li><a class="dropdown-item" href="{{ $guest->whatsAppUrl() }}" target="_blank" rel="noopener"><i class="fi fi-brands-whatsapp me-2"></i>{{ __('WhatsApp') }}</a></li>
                                            @endif
                                            @if ($guest->smsUrl())
                                                <li><a class="dropdown-item" href="{{ $guest->smsUrl() }}"><i class="fi fi-rr-comment me-2"></i>{{ __('SMS') }}</a></li>
                                            @endif
                                            <li><button type="button" class="dropdown-item" data-copy="{{ route('invitations.show', $guest->token) }}" data-copied="{{ __('Copied') }}">{{ __('Copy link') }}</button></li>
                                            <li>
                                                <form method="POST" action="{{ route('events.guests.regenerate-token', [$event, $guest]) }}" data-emca-confirm="{{ __('Renew this invitation link? The old link will stop working.') }}">
                                                    @csrf
                                                    <button class="dropdown-item" type="submit">{{ __('Renew invitation link') }}</button>
                                                </form>
                                            </li>
                                        @elseif ($guest->claimUrl())
                                            <li><button type="button" class="dropdown-item" data-copy="{{ $guest->claimUrl() }}" data-copied="{{ __('Copied') }}">{{ __('Copy payment status link') }}</button></li>
                                        @endif
                                        <li>
                                            <a class="dropdown-item" href="{{ route('events.guests.index', ['event' => $event, 'edit' => $guest->getRouteKey()]) }}">{{ __('Edit') }}</a>
                                        </li>
                                        <li>
                                            <form method="POST" action="{{ route('events.guests.destroy', [$event, $guest]) }}" data-emca-confirm-title="{{ __('Remove this guest?') }}" data-emca-confirm-ok="{{ __('Yes, remove') }}" data-emca-confirm="{{ __('Remove :name?', ['name' => $guest->name]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="dropdown-item text-danger" type="submit">{{ __('Remove') }}</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-body" colspan="7">{{ __('No guests match this list.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($guests->hasPages())
            <div class="card-footer">{{ $guests->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>

    <div class="card">
        <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div class="flex-grow-1">
                <h2 class="h6 mb-1">{{ __('Guest signup link') }}</h2>
                <p class="mb-0 text-body">{{ __('Share this link so people can add themselves (and an optional pledge).') }}</p>
                <code class="d-block mt-2 text-break" data-registration-url>{{ $event->registrationUrl() }}</code>
            </div>
            <x-overflow-menu>
                <li>
                    <button type="button" class="dropdown-item" data-copy-registration-url data-copied="{{ __('Link copied') }}">{{ __('Copy link') }}</button>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ $event->registrationUrl() }}" target="_blank" rel="noopener">{{ __('Open form') }}</a>
                </li>
                <li>
                    <form method="POST" action="{{ route('events.registration.rotate', $event) }}" data-emca-confirm="{{ __('Create a new signup link? The old link will stop working.') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">{{ __('New link') }}</button>
                    </form>
                </li>
            </x-overflow-menu>
        </div>
    </div>
</section>

@include('events.partials.modals.guest-add')
@include('events.partials.modals.guest-import')
@include('events.partials.modals.guest-edit')

<script>
    document.addEventListener('change', (event) => {
        const select = event.target.closest('[data-contact-fill]');

        if (! select) {
            return;
        }

        const option = select.selectedOptions[0];
        const form = select.closest('form');

        if (! option || ! form || option.value === '') {
            return;
        }

        ['name', 'phone', 'email', 'gender'].forEach((name) => {
            const field = form.querySelector(`[name="${name}"]`);
            const value = option.dataset[name] || '';

            if (field && value !== '') {
                field.value = value;
            }
        });
    });
</script>
