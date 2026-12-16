<?php

namespace App\Http\Requests;

use App\GuestGender;
use App\Models\Event;
use App\Support\EventPledgeGate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if (filled($this->input('website'))) {
            return [
                'website' => ['nullable', 'string', 'max:200'],
            ];
        }

        $event = Event::query()
            ->where('registration_token', $this->route('token'))
            ->first();

        $gated = $event instanceof Event && EventPledgeGate::requiresPaidPledge($event);

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', Rule::enum(GuestGender::class)],
            'party_size' => ['nullable', 'integer', 'min:1', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'pledge_amount' => [$gated ? 'required' : 'nullable', 'integer', 'min:'.($gated ? '1' : '0'), 'max:100000000'],
            'pledge_notes' => ['nullable', 'string', 'max:1000'],
            'website' => ['nullable', 'string', 'max:200'],
        ];
    }
}
