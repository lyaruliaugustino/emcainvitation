@php
    $control = $control ?? 'form-select';
    $open = ($openGuestModal ?? null) === 'add';
@endphp
<div class="modal fade" id="guest-add-modal" tabindex="-1" aria-labelledby="guest-add-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="guest-add-modal-label">{{ __('Add a guest') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @if (auth()->user()->isLead() && $event->trialGuestsRemaining() === 0)
                    @include('partials.trial-lock')
                @else
                    @include('events.partials.modals.guest-copy')
                    <h3 class="h6 mb-3">{{ __('Or type a new guest') }}</h3>
                    <form method="POST" action="{{ route('events.guests.store', $event) }}">
                        @csrf
                        <x-field name="name" label="{{ __('Name') }}">
                            <x-input id="guest-add-name" name="name" value="{{ old('name') }}" required />
                        </x-field>
                        <div class="row">
                            <div class="col-md-6">
                                <x-field name="phone" label="{{ __('Phone') }}">
                                    <x-input id="guest-add-phone" name="phone" value="{{ old('phone') }}" />
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="email" label="{{ __('Email') }}">
                                    <x-input id="guest-add-email" name="email" type="email" value="{{ old('email') }}" />
                                </x-field>
                            </div>
                        </div>
                        <x-field name="gender" label="{{ __('Gender') }}">
                            <select id="guest-add-gender" name="gender" class="form-select">
                                <option value="">{{ __('Prefer not to say') }}</option>
                                @foreach (\App\GuestGender::cases() as $gender)
                                    <option value="{{ $gender->value }}" @selected(old('gender') === $gender->value)>{{ $gender->label() }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        @include('events.partials.guest-ticket-preset', ['prefix' => 'guest-add', 'partySize' => old('party_size', 1)])
                        <div class="row">
                            <div class="col-md-6">
                                <x-field name="rsvp_status" label="{{ __('Reply') }}">
                                    <select id="guest-add-rsvp_status" name="rsvp_status" class="{{ $control }}">
                                        @foreach (\App\RsvpStatus::cases() as $status)
                                            <option value="{{ $status->value }}" @selected(old('rsvp_status', \App\RsvpStatus::Pending->value) === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                </x-field>
                            </div>
                        </div>
                        <x-field name="notes" label="{{ __('Notes') }}">
                            <textarea id="guest-add-notes" name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                        </x-field>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <x-button>{{ __('Add guest') }}</x-button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
