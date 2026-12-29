<?php

namespace App\Actions;

use App\Models\Event;
use App\Models\User;
use App\RsvpStatus;
use App\Support\GuestRoster;
use Illuminate\Support\Facades\DB;

class CopyGuestsFromRelatedEvent
{
    public function __construct(
        private IssueGuestPass $issueGuestPass,
        private RecordActivity $recordActivity,
    ) {}

    /**
     * @param  list<string>  $guestPublicIds
     * @return array{added: int, skipped: int, stopped: bool}
     */
    public function handle(User $user, Event $target, Event $source, array $guestPublicIds): array
    {
        $guests = $source->guests()
            ->whereIn('public_id', $guestPublicIds)
            ->orderBy('name')
            ->get();

        return DB::transaction(function () use ($user, $target, $source, $guests): array {
            $roster = GuestRoster::forEvent($target);
            $remaining = $target->guestSlotsRemaining();
            $added = 0;
            $skipped = 0;
            $stopped = false;

            foreach ($guests as $guest) {
                if ($remaining !== null && $remaining <= 0) {
                    $stopped = true;
                    break;
                }

                if ($roster->conflicts($guest->name, $guest->phone, $guest->email) !== []) {
                    $skipped++;

                    continue;
                }

                $created = $this->issueGuestPass->handle($target, [
                    'name' => $guest->name,
                    'phone' => $guest->phone,
                    'email' => $guest->email,
                    'gender' => $guest->gender,
                    'party_size' => 1,
                    'rsvp_status' => RsvpStatus::Pending,
                ]);

                $roster->remember($created->name, $created->phone, $created->email);

                $this->recordActivity->handle($user, 'guest.created', $target, [
                    'guest_id' => $created->id,
                    'copied_from_event_id' => $source->id,
                ], $created);

                $added++;

                if ($remaining !== null) {
                    $remaining--;
                }
            }

            return [
                'added' => $added,
                'skipped' => $skipped,
                'stopped' => $stopped,
            ];
        });
    }
}
