<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Guest;
use Illuminate\Database\Eloquent\Collection;

final class RelatedEvents
{
    public const PickerLimit = 15;

    /**
     * The host's other events, newest first. Guest rows stay out of this list.
     *
     * @return Collection<int, Event>
     */
    public static function forEvent(Event $event): Collection
    {
        return Event::query()
            ->where('user_id', $event->user_id)
            ->whereKeyNot($event->id)
            ->withCount('guests')
            ->latest('event_date')
            ->latest('id')
            ->get();
    }

    /**
     * A short page of guests the host can copy from one earlier event.
     *
     * @return array{guests: Collection<int, Guest>, has_more: bool}
     */
    public static function guestsToCopy(Event $target, Event $source, string $search): array
    {
        $phones = $target->guests()->whereNotNull('phone')->pluck('phone')->all();
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';

        $candidates = $source->guests()
            ->when($search !== '', function ($query) use ($like): void {
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)->orWhere('phone', 'like', $like);
                });
            })
            ->when($phones !== [], function ($query) use ($phones): void {
                $query->where(function ($inner) use ($phones): void {
                    $inner->whereNull('phone')->orWhereNotIn('phone', $phones);
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->limit(self::PickerLimit + 1)
            ->get();

        $roster = GuestRoster::forEvent($target);
        $available = $candidates
            ->filter(fn (Guest $guest): bool => $roster->conflicts($guest->name, $guest->phone, $guest->email) === [])
            ->values();

        return [
            'guests' => $available->take(self::PickerLimit),
            'has_more' => $candidates->count() > self::PickerLimit,
        ];
    }
}
