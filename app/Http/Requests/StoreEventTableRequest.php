<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventTableRequest extends FormRequest
{
    use AuthorizesOwnedEvent;

    public function getRedirectUrl(): string
    {
        $event = $this->route('event');

        if (! $event instanceof Event) {
            return parent::getRedirectUrl();
        }

        return route('events.guests.index', [
            'event' => $event,
            'modal' => 'seating',
        ]);
    }

    protected function prepareForValidation(): void
    {
        $amount = preg_replace('/\D+/', '', (string) $this->input('amount', ''));
        $seats = trim((string) $this->input('seat_limit', ''));

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'amount' => $amount === '' ? null : (int) $amount,
            'seat_limit' => $seats === '' ? null : (int) $seats,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $event = $this->route('event');

        return [
            'name' => [
                'required',
                'string',
                'max:40',
                Rule::unique('event_tables', 'name')->where(
                    fn ($query) => $query->where('event_id', $event instanceof Event ? $event->id : 0)
                ),
            ],
            'seat_limit' => ['nullable', 'integer', 'min:1', 'max:500'],
            'amount' => ['nullable', 'integer', 'min:1', 'max:100000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => __('A table with this name already exists.'),
        ];
    }
}
