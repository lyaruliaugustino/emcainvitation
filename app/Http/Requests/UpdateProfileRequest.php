<?php

namespace App\Http\Requests;

use App\Models\User;
use App\PhoneInput;
use App\Rules\TanzanianPhoneNumber;
use App\Support\TanzanianPhone;
use App\Support\WorldLocations;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return $this->isAccountEdit();
        }

        return true;
    }

    public function isAccountEdit(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && ! $user->isLead()
            && ! $this->exists('country');
    }

    protected function prepareForValidation(): void
    {
        if (! $this->isAccountEdit()) {
            return;
        }

        $this->errorBag = 'account';

        $phone = preg_replace('/\s+/', '', (string) $this->input('phone')) ?? '';

        $this->merge([
            'phone' => TanzanianPhone::normalize($phone, PhoneInput::Registration) ?? $phone,
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);

        if (! $this->filled('password')) {
            $this->merge([
                'password' => null,
                'password_confirmation' => null,
            ]);
        }

        $extraPhones = [];

        foreach ((array) $this->input('extra_phones', []) as $value) {
            $compact = preg_replace('/\s+/', '', (string) $value) ?? '';

            if ($compact === '') {
                continue;
            }

            $extraPhones[] = TanzanianPhone::normalize($compact, PhoneInput::Registration) ?? $compact;
        }

        $extraEmails = [];

        foreach ((array) $this->input('extra_emails', []) as $value) {
            $email = mb_strtolower(trim((string) $value));

            if ($email === '') {
                continue;
            }

            $extraEmails[] = $email;
        }

        $this->merge([
            'extra_phones' => $extraPhones,
            'extra_emails' => $extraEmails,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if (! $this->isAccountEdit()) {
            return WorldLocations::rules($this->all(), required: true);
        }

        $user = $this->user();

        return [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'phone' => [
                'required',
                'string',
                new TanzanianPhoneNumber(PhoneInput::Registration),
                Rule::unique('users', 'phone')->ignore($user instanceof User ? $user->id : null),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user instanceof User ? $user->id : null),
            ],
            'current_password' => ['exclude_without:password', 'required', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'extra_phones' => ['nullable', 'array', 'max:5'],
            'extra_phones.*' => ['nullable', 'string', 'max:20'],
            'extra_emails' => ['nullable', 'array', 'max:5'],
            'extra_emails.*' => ['nullable', 'string', 'max:255'],
            'remove_contact_details' => ['nullable', 'array', 'max:20'],
            'remove_contact_details.*' => ['integer'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        if (! $this->isAccountEdit()) {
            return [];
        }

        return [
            function (Validator $validator): void {
                foreach ((array) $this->input('extra_phones', []) as $phone) {
                    if (! is_string($phone) || TanzanianPhone::normalize($phone, PhoneInput::Registration) === null) {
                        $validator->errors()->add('extra_phones', __('Enter a Tanzanian phone number as 10 digits starting with 0 or 12 digits starting with 255, for example 0692586046 or 255692586046.'));

                        break;
                    }

                    if ($phone === $this->input('phone')) {
                        $validator->errors()->add('extra_phones', __('This number is already your sign-in phone.'));

                        break;
                    }
                }

                $primaryEmail = mb_strtolower((string) $this->input('email'));

                foreach ((array) $this->input('extra_emails', []) as $email) {
                    if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        $validator->errors()->add('extra_emails', __('Enter a valid email address.'));

                        break;
                    }

                    if ($email === $primaryEmail) {
                        $validator->errors()->add('extra_emails', __('This email is already on your profile.'));

                        break;
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        if (! $this->isAccountEdit()) {
            return [];
        }

        return [
            'phone.unique' => __('Another account already uses this phone number.'),
            'email.unique' => __('Another account already uses this email.'),
        ];
    }
}
