<?php

namespace App\Support;

use App\Models\Event;
use App\Models\EventTable;
use App\Models\Guest;
use Illuminate\Support\Collection;

class EventSeatingBoard
{
    /**
     * @return array{tables: Collection<int, array{name: string, guests: Collection<int, Guest>, seats: int, count: int, seatLimit: ?int, amount: ?int, full: bool, remaining: ?int, publicId: ?string}>, unassigned: Collection<int, Guest>, totalSeats: int, assignedSeats: int}
     */
    public static function for(Event $event): array
    {
        $guests = $event->guests()
            ->orderBy('name')
            ->get(['id', 'public_id', 'name', 'party_size', 'table_name', 'rsvp_status', 'is_vip']);

        $defined = $event->tables()->with('pledgeTier')->get();

        $names = collect($defined->pluck('name'))
            ->merge($guests->pluck('table_name')->filter())
            ->unique(fn (string $name): string => mb_strtolower($name))
            ->values();

        $tables = $names->map(function (string $name) use ($defined, $guests): array {
            $plan = $defined->first(
                fn (EventTable $table): bool => mb_strtolower($table->name) === mb_strtolower($name)
            );
            $rows = $guests
                ->filter(fn (Guest $guest): bool => filled($guest->table_name) && mb_strtolower((string) $guest->table_name) === mb_strtolower($plan->name ?? $name))
                ->values();
            $occupied = (int) $rows->sum('party_size');
            $limit = $plan?->seat_limit;
            $remaining = $limit === null ? null : max(0, $limit - $occupied);

            return [
                'name' => $plan->name ?? $name,
                'guests' => $rows,
                'seats' => $occupied,
                'count' => $rows->count(),
                'seatLimit' => $limit,
                'amount' => $plan?->pledgeTier?->amount,
                'full' => $limit !== null && $occupied >= $limit,
                'remaining' => $remaining,
                'publicId' => $plan?->public_id,
                'sortOrder' => $plan->sort_order ?? 1000,
            ];
        })->sortBy([
            ['sortOrder', 'asc'],
            ['name', 'asc'],
        ])->map(function (array $table): array {
            unset($table['sortOrder']);

            return $table;
        })->values();

        $unassigned = $guests->filter(fn (Guest $guest): bool => blank($guest->table_name))->values();

        return [
            'tables' => $tables,
            'unassigned' => $unassigned,
            'totalSeats' => (int) $guests->sum('party_size'),
            'assignedSeats' => (int) $guests->filter(fn (Guest $guest): bool => filled($guest->table_name))->sum('party_size'),
        ];
    }
}
