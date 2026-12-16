<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Controllers\Concerns\ReturnsToGuestsModal;
use App\Http\Requests\StoreEventTableRequest;
use App\Models\Event;
use App\Models\EventTable;
use App\Models\PledgeTier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventTableController extends Controller
{
    use ManagesOwnedEvent;
    use ReturnsToGuestsModal;

    public function store(StoreEventTableRequest $request, Event $event): RedirectResponse
    {
        $this->requireEventModule($event, 'seating');

        $name = $request->validated('name');
        $seatLimit = $request->validated('seat_limit');
        $amount = $event->moduleEnabled('pledges') ? $request->validated('amount') : null;

        DB::transaction(function () use ($event, $name, $seatLimit, $amount): void {
            $tier = null;

            if (is_int($amount)) {
                $tier = $event->pledgeTiers()->where('label', $name)->first();

                if ($tier instanceof PledgeTier) {
                    $tier->update(['amount' => $amount]);
                } else {
                    $tier = $event->pledgeTiers()->create([
                        'label' => $name,
                        'amount' => $amount,
                        'sort_order' => ((int) $event->pledgeTiers()->max('sort_order')) + 1,
                    ]);
                }
            }

            $event->tables()->create([
                'name' => $name,
                'seat_limit' => $seatLimit,
                'pledge_tier_id' => $tier?->id,
                'sort_order' => ((int) $event->tables()->max('sort_order')) + 1,
            ]);
        });

        return $this->backToGuestsModal($event, 'seating', 'seating_notice', __('Table saved.'));
    }

    public function destroy(Request $request, Event $event, EventTable $table): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'seating');
        $this->ownedChild($event, $table);

        $table->delete();

        return $this->backToGuestsModal(
            $event,
            'seating',
            'seating_notice',
            __('Table removed. Guests keep that table name.'),
        );
    }
}
