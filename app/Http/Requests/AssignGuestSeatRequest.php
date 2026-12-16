<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Models\Event;
use App\Models\EventTable;
use App\Models\Guest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AssignGuestSeatRequest extends FormRequest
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
        $this->merge([
            'table_name' => $this->filled('table_name') ? trim((string) $this->input('table_name')) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'table_name' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('table_name')) {
                    return;
                }

                $event = $this->route('event');
                $guest = $this->route('guest');

                if (! $event instanceof Event || ! $guest instanceof Guest) {
                    return;
                }

                $name = mb_strtolower($this->string('table_name')->toString());
                $table = $event->tables()->get()->first(
                    fn (EventTable $row): bool => mb_strtolower($row->name) === $name
                );

                if (! $table instanceof EventTable || $table->seat_limit === null) {
                    return;
                }

                $used = (int) $event->guests()
                    ->whereRaw('lower(table_name) = ?', [$name])
                    ->whereKeyNot($guest->id)
                    ->sum('party_size');
                $needed = (int) $guest->party_size;
                $left = $table->seat_limit - $used;

                if ($left <= 0) {
                    $validator->errors()->add('table_name', __('This table is full.'));

                    return;
                }

                if ($needed > $left) {
                    $validator->errors()->add('table_name', __('This table has :count seats left.', ['count' => $left]));
                }
            },
        ];
    }
}
