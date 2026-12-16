<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\EventTableFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'seat_limit', 'pledge_tier_id', 'sort_order'])]
class EventTable extends Model
{
    /** @use HasFactory<EventTableFactory> */
    use HasFactory;

    use HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seat_limit' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<PledgeTier, $this>
     */
    public function pledgeTier(): BelongsTo
    {
        return $this->belongsTo(PledgeTier::class);
    }
}
