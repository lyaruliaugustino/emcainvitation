@extends('layouts.dashboard')

@section('title', __('Contact book'))
@section('heading', __('Contact book'))
@section('subheading', __('Each event keeps its own guests and its main committee leaders.'))

@php
    $openContactModal = match (true) {
        $errors->has('file') => 'import',
        $errors->hasAny(['name', 'phone', 'email', 'notes', 'gender']) => 'add',
        default => null,
    };
@endphp

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="card mb-3">
        <div class="card-header">
            <h2 class="card-title mb-0">{{ __('People on your events') }}</h2>
        </div>
        <div class="card-body">
            @forelse ($events as $event)
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border rounded p-3 mb-3">
                    <div>
                        <h3 class="h6 mb-1"><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h3>
                        @if ($event->event_date)
                            <span class="small text-body">{{ $event->event_date->timezone($event->scheduleTimezone())->translatedFormat('d M Y') }}</span>
                        @endif
                    </div>
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#contact-event-{{ $event->getRouteKey() }}">
                        <i class="fi fi-rr-eye me-1" aria-hidden="true"></i>{{ __('View') }}
                    </button>
                </div>
            @empty
                <p class="text-body mb-0">{{ __('No events yet') }}</p>
            @endforelse
        </div>
        @if ($events->hasPages())
            <div class="card-footer d-flex justify-content-end gap-2">
                @if ($events->previousPageUrl())
                    <a class="btn btn-outline-secondary btn-sm" href="{{ $events->previousPageUrl() }}">{{ __('Previous') }}</a>
                @endif
                @if ($events->hasMorePages())
                    <a class="btn btn-primary btn-sm" href="{{ $events->nextPageUrl() }}">{{ __('Next') }}</a>
                @endif
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="card-title mb-0">{{ __('Saved contacts') }}</h2>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#contact-add-modal">
                    <i class="fi fi-rr-user-add me-1" aria-hidden="true"></i>{{ __('Add a contact') }}
                </button>
                <x-overflow-menu>
                    <li>
                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#contact-import-modal">
                            <i class="fi fi-rr-file-import me-2" aria-hidden="true"></i>{{ __('Import a CSV') }}
                        </button>
                    </li>
                </x-overflow-menu>
            </div>
        </div>
        <div class="card-body emca-fit-content">
            <ul class="list-group list-group-flush emca-fit-content">
                @forelse ($contacts as $contact)
                    <li class="list-group-item px-0 d-flex justify-content-between gap-2">
                        <span>
                            <strong>{{ $contact->name }}</strong>
                            <span class="text-body d-block">{{ $contact->phone }} {{ $contact->email }}</span>
                            @if ($contact->notes)
                                <span class="text-body d-block small">{{ $contact->notes }}</span>
                            @endif
                        </span>
                        <form method="POST" action="{{ route('contacts.destroy', $contact) }}" data-emca-confirm="{{ __('Remove this contact?') }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit">{{ __('Remove') }}</button>
                        </form>
                    </li>
                @empty
                    <li class="list-group-item px-0 text-body">{{ __('No contacts yet. Add someone here, or add a guest on an event.') }}</li>
                @endforelse
            </ul>
        </div>
        @if ($contacts->hasPages())
            <div class="card-footer d-flex justify-content-end gap-2">
                @if ($contacts->previousPageUrl())
                    <a class="btn btn-outline-secondary btn-sm" href="{{ $contacts->previousPageUrl() }}">{{ __('Previous') }}</a>
                @endif
                @if ($contacts->hasMorePages())
                    <a class="btn btn-primary btn-sm" href="{{ $contacts->nextPageUrl() }}">{{ __('Next') }}</a>
                @endif
            </div>
        @endif
    </div>
@endsection

@push('modals')
    <div class="modal fade" id="contact-add-modal" tabindex="-1" aria-labelledby="contact-add-modal-label" aria-hidden="true" @if ($openContactModal === 'add') data-emca-open="1" @endif>
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="contact-add-modal-label">{{ __('Add a contact') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ route('contacts.store') }}">
                        @csrf
                        <x-field name="name" label="{{ __('Name') }}">
                            <x-input id="contact-add-name" name="name" value="{{ old('name') }}" required />
                        </x-field>
                        <x-field name="phone" label="{{ __('Phone') }}">
                            <x-input id="contact-add-phone" name="phone" value="{{ old('phone') }}" />
                        </x-field>
                        <x-field name="email" label="{{ __('Email') }}">
                            <x-input id="contact-add-email" name="email" type="email" value="{{ old('email') }}" />
                        </x-field>
                        <x-field name="notes" label="{{ __('Notes') }}">
                            <textarea id="contact-add-notes" name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                        </x-field>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <x-button>{{ __('Save contact') }}</x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="contact-import-modal" tabindex="-1" aria-labelledby="contact-import-modal-label" aria-hidden="true" @if ($openContactModal === 'import') data-emca-open="1" @endif>
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="contact-import-modal-label">{{ __('Import a CSV') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ route('contacts.import') }}" enctype="multipart/form-data">
                        @csrf
                        <p class="text-body">{{ __('Upload a list to fill your book quickly. Matching phone numbers update the saved contact.') }}</p>
                        <p><a href="{{ route('contacts.template') }}">{{ __('Download the CSV template') }}</a></p>
                        <x-field name="file" label="{{ __('File') }}">
                            <input id="contact-import-file" name="file" type="file" accept=".csv,.txt" class="form-control" required>
                        </x-field>
                        @error('file')
                            <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                        @enderror
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <x-button>{{ __('Import contacts') }}</x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @foreach ($events as $event)
        <div class="modal fade" id="contact-event-{{ $event->getRouteKey() }}" tabindex="-1" aria-labelledby="contact-event-{{ $event->getRouteKey() }}-label" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="contact-event-{{ $event->getRouteKey() }}-label">{{ $event->title }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        @if ($event->event_date)
                            <p class="small text-body">{{ $event->event_date->timezone($event->scheduleTimezone())->translatedFormat('d M Y') }}</p>
                        @endif
                        @include('contacts.partials.event-people', ['event' => $event, 'inModal' => true])
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endpush
