@php
    $accountErrors = $errors->getBag('account');
@endphp

<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true" @if ($accountErrors->any()) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-3">
                <div>
                    <h5 class="modal-title" id="editProfileModalLabel">{{ __('Edit profile') }}</h5>
                    <p class="text-body mb-0 small">{{ $user->name }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <x-field name="first_name" for="profile-first-name" bag="account" label="{{ __('First name') }}">
                        <x-input id="profile-first-name" name="first_name" bag="account" value="{{ old('first_name', $user->first_name) }}" autocomplete="given-name" required />
                    </x-field>
                    <x-field name="last_name" for="profile-last-name" bag="account" label="{{ __('Last name') }}">
                        <x-input id="profile-last-name" name="last_name" bag="account" value="{{ old('last_name', $user->last_name) }}" autocomplete="family-name" required />
                    </x-field>
                    <x-field name="phone" for="profile-phone" bag="account" label="{{ __('Phone number') }}">
                        <x-input id="profile-phone" name="phone" bag="account" type="tel" value="{{ old('phone', $user->phone) }}" placeholder="+255692586046" inputmode="tel" autocomplete="tel" required />
                        <p class="form-text mb-0">{{ __('You sign in with the same number starting with 0. For +255692586046, the sign-in number is 0692586046.') }}</p>
                    </x-field>
                    <x-field name="email" for="profile-email" bag="account" label="{{ __('Email') }}">
                        <x-input id="profile-email" name="email" bag="account" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required />
                    </x-field>
                    @if ($user->contactDetails->where('kind', \App\UserContactDetailKind::Phone)->isNotEmpty())
                        <div class="mb-3">
                            <span class="form-label d-block">{{ __('Other phone numbers') }}</span>
                            @foreach ($user->contactDetails->where('kind', \App\UserContactDetailKind::Phone) as $detail)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remove_contact_details[]" value="{{ $detail->id }}" id="remove-contact-{{ $detail->id }}">
                                    <label class="form-check-label" for="remove-contact-{{ $detail->id }}">{{ $detail->displayValue() }} — {{ __('Remove') }}</label>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <x-field name="extra_phones" for="profile-extra-phone" bag="account" label="{{ __('Another phone number') }}">
                        <x-input id="profile-extra-phone" name="extra_phones[]" bag="account" type="tel" value="{{ old('extra_phones.0') }}" placeholder="+255692586046" inputmode="tel" autocomplete="tel" />
                        <p class="form-text mb-0">{{ __('Optional. This does not change the number you use to sign in.') }}</p>
                    </x-field>
                    @if ($user->contactDetails->where('kind', \App\UserContactDetailKind::Email)->isNotEmpty())
                        <div class="mb-3">
                            <span class="form-label d-block">{{ __('Other email addresses') }}</span>
                            @foreach ($user->contactDetails->where('kind', \App\UserContactDetailKind::Email) as $detail)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remove_contact_details[]" value="{{ $detail->id }}" id="remove-contact-{{ $detail->id }}">
                                    <label class="form-check-label" for="remove-contact-{{ $detail->id }}">{{ $detail->value }} — {{ __('Remove') }}</label>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <x-field name="extra_emails" for="profile-extra-email" bag="account" label="{{ __('Another email') }}">
                        <x-input id="profile-extra-email" name="extra_emails[]" bag="account" type="email" value="{{ old('extra_emails.0') }}" autocomplete="email" />
                    </x-field>
                    <x-field name="current_password" for="profile-current-password" bag="account" label="{{ __('Current password') }}">
                        <x-password-input id="profile-current-password" name="current_password" bag="account" autocomplete="current-password" />
                    </x-field>
                    <x-field name="password" for="profile-password" bag="account" label="{{ __('New password') }}">
                        <x-password-input id="profile-password" name="password" bag="account" autocomplete="new-password" />
                        <p class="form-text mb-0">{{ __('Leave the password blank to keep the current one.') }}</p>
                        <p class="form-text mb-0">{{ __('Use more than 8 characters, with an uppercase letter, a number, and a symbol.') }}</p>
                    </x-field>
                    <x-field name="password_confirmation" for="profile-password-confirmation" bag="account" label="{{ __('Repeat password') }}">
                        <x-password-input id="profile-password-confirmation" name="password_confirmation" bag="account" autocomplete="new-password" />
                    </x-field>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light waves-effect waves-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <x-button>{{ __('Save profile') }}</x-button>
                </div>
            </form>
        </div>
    </div>
</div>
