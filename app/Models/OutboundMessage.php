<?php

namespace App\Models;

use App\MessageChannel;
use App\MessagePurpose;
use App\MessageStatus;
use Database\Factories\OutboundMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['guest_id', 'recipient_name', 'recipient_address', 'channel', 'purpose', 'body', 'status', 'cost', 'covered_by_package', 'sent_at', 'failure_reason'])]
class OutboundMessage extends Model
{
    /** @use HasFactory<OutboundMessageFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => MessageChannel::class,
            'purpose' => MessagePurpose::class,
            'status' => MessageStatus::class,
            'cost' => 'integer',
            'covered_by_package' => 'boolean',
            'sent_at' => 'datetime',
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
     * @return BelongsTo<Guest, $this>
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return array{messages: int, covered: int, charged: int, queued: int, delivered: int, failed: int}
     */
    public static function reportTotals(Builder $query): array
    {
        $row = (clone $query)
            ->toBase()
            ->selectRaw(
                'count(*) as messages,
                coalesce(sum(case when covered_by_package = 1 then 1 else 0 end), 0) as covered,
                coalesce(sum(cost), 0) as charged,
                coalesce(sum(case when status = ? then 1 else 0 end), 0) as queued,
                coalesce(sum(case when status = ? then 1 else 0 end), 0) as delivered,
                coalesce(sum(case when status = ? then 1 else 0 end), 0) as failed',
                [
                    MessageStatus::Queued->value,
                    MessageStatus::Delivered->value,
                    MessageStatus::Failed->value,
                ],
            )
            ->first();

        return [
            'messages' => (int) ($row->messages ?? 0),
            'covered' => (int) ($row->covered ?? 0),
            'charged' => (int) ($row->charged ?? 0),
            'queued' => (int) ($row->queued ?? 0),
            'delivered' => (int) ($row->delivered ?? 0),
            'failed' => (int) ($row->failed ?? 0),
        ];
    }
}
