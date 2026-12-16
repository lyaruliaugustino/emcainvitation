@extends($user->isSuperAdmin() ? 'layouts.admin' : 'layouts.dashboard')

@section('title', $user->isLead() || $user->isSuperAdmin() ? __('Profile details') : $user->name)
@section('heading', $user->isLead() || $user->isSuperAdmin() ? __('Profile details') : $user->name)
@if ($user->isLead())
    @section('subheading', $profileRequired
        ? __('Add your location whenever you are ready.')
        : __('Update your location and address details.'))
@endif

@if (! $user->isLead())
    @section('actions')
        <button type="button" class="btn btn-primary waves-effect waves-light" data-bs-toggle="modal" data-bs-target="#editProfileModal">
            <i class="fi fi-rr-edit me-1"></i> {{ __('Edit profile') }}
        </button>
    @endsection
@endif

@unless ($user->isLead())
    @section('breadcrumb')
        @unless ($user->isSuperAdmin())
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        @endunless
        <li class="breadcrumb-item active" aria-current="page">{{ __('Profile details') }}</li>
    @endsection
@endunless

@push('styles')
    <style>
        .profile-edit-page-content [data-step-jump] {
            cursor: pointer;
        }
    </style>
@endpush

@section('content')
    <div class="profile-edit-page-content">
        @if ($user->isLead())
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form
                                method="POST"
                                action="{{ route('profile.update') }}"
                                data-multistep
                                data-location-form
                                data-locations-base="{{ url('/locations') }}"
                                data-profile-draft
                                data-profile-draft-key="emca-profile-draft:{{ $user->id }}"
                                data-start-step="{{ $errors->has('street') ? 1 : ($errors->has('address_line') ? 2 : 1) }}"
                            >
                                @csrf
                                @method('PUT')

                                <div class="d-flex flex-wrap gap-2 mb-4" aria-label="{{ __('Profile steps') }}">
                                    <button type="button" class="badge bg-primary border-0" data-step-indicator="1" data-step-jump="1">{{ __('1. Location') }}</button>
                                    <button type="button" class="badge bg-light text-dark border" data-step-indicator="2" data-step-jump="2">{{ __('2. Address') }}</button>
                                </div>
                                <p class="small text-body mb-3">{{ __('You can move between these steps. Your details stay here until you save.') }}</p>

                                <section data-step-panel="1">
                                    <h2 class="h6 mb-3">{{ __('Choose your location') }}</h2>
                                    <x-profile-location-fields :user="$user" :required-fields="true" id-prefix="profile-" />
                                    <div class="d-flex justify-content-end mt-4">
                                        <button type="button" class="btn btn-primary" data-step-next>{{ __('Continue') }} <i class="fi fi-rr-arrow-small-right ms-1"></i></button>
                                    </div>
                                </section>

                                <section data-step-panel="2" hidden>
                                    <div class="mb-3">
                                        <label class="form-label" for="profile-address-line">{{ __('House, building or landmark (optional)') }}</label>
                                        <input class="form-control @error('address_line') is-invalid @enderror" id="profile-address-line" type="text" name="address_line" value="{{ old('address_line', $user->address_line) }}" maxlength="255" data-draft-field>
                                        @error('address_line')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="d-flex justify-content-between gap-2 mt-4">
                                        <button type="button" class="btn btn-light" data-step-back>{{ __('Back') }}</button>
                                        <x-button data-step-submit>{{ __('Save and continue') }}</x-button>
                                    </div>
                                </section>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @else
            @include('admin.users.partials.account', ['ownAccount' => true])
        @endif
    </div>
@endsection

@if (! $user->isLead())
    @push('modals')
        @include('profile.partials.edit-modal')
    @endpush
@endif

@if ($user->isSuperAdmin() && $user->mustChangePassword())
    @push('modals')
        @include('auth.partials.choose-password-modal')
    @endpush
@endif
