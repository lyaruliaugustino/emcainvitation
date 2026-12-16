<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Models\Event;
use App\Models\EventTable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RenameEventTableRequest extends FormRequest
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
            'from' => trim((string) $this->input('from', '')),
            'to' => trim((string) $this->input('to', '')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['required', 'string', 'max:40'],
            'to' => ['required', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $event = $this->route('event');

                if (! $event instanceof Event) {
                    return;
                }

                $from = $this->string('from')->toString();
                $to = $this->string('to')->toString();
                $defined = $event->tables()->get();
                $source = $defined->first(
                    fn (EventTable $table): bool => mb_strtolower($table->name) === mb_strtolower($from)
                );
                $target = $defined->first(
                    fn (EventTable $table): bool => mb_strtolower($table->name) === mb_strtolower($to)
                );

                if (! $event->guests()->where('table_name', $from)->exists() && $source === null) {
                    $validator->errors()->add('from', __('That table was not found.'));
                }

                if ($target !== null && ($source === null || $target->isNot($source))) {
                    $validator->errors()->add('to', __('A table with this name already exists.'));
                }
            },
        ];
    }
}
