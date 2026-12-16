<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CopyRelatedGuestsRequest extends FormRequest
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
            'modal' => 'add',
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source_event' => ['required', 'string'],
            'guest_ids' => ['required', 'array', 'min:1', 'max:100'],
            'guest_ids.*' => ['required', 'string'],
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

                $target = $this->route('event');
                $user = $this->user();

                if (! $target instanceof Event || $user === null) {
                    return;
                }

                $source = Event::query()
                    ->where('user_id', $user->id)
                    ->where('public_id', $this->string('source_event')->toString())
                    ->first();

                if (! $source instanceof Event || $source->is($target)) {
                    $validator->errors()->add('source_event', __('Choose one of your events.'));

                    return;
                }

                $guestIds = array_values(array_unique($this->input('guest_ids', [])));
                $found = $source->guests()->whereIn('public_id', $guestIds)->count();

                if ($found !== count($guestIds)) {
                    $validator->errors()->add('guest_ids', __('Choose guests from that event.'));
                }
            },
        ];
    }
}
