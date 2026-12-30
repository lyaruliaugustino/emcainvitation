<?php

namespace App\Support;

use App\Models\Event;
use App\RsvpStatus;

final class EventAnalytics
{
    public function __construct(
        public int $invited,
        public int $sent,
        public int $opened,
        public int $attending,
        public int $declined,
        public int $pending,
        public int $checkedIn,
        public int $vip,
        public int $headcount,
        public int $openRate,
        public int $rsvpRate,
        public int $checkInRate,
        public ?int $maxAttendance = null,
        public ?int $mealsAnswered = null,
        public bool $checkInEnabled = true,
        public int $attendingCheckedIn = 0,
        /** @var list<array{label: string, total: int}> */
        public array $meals = [],
    ) {}

    public static function for(Event $event, ?int $headcount = null): self
    {
        $invited = self::count($event, 'guests_count', fn (): int => $event->guests()->count());
        $sent = self::count($event, 'sent_count', fn (): int => $event->guests()->whereNotNull('sent_at')->count());
        $opened = self::count($event, 'opened_count', fn (): int => $event->guests()->whereNotNull('opened_at')->count());
        $attending = self::count($event, 'attending_count', fn (): int => $event->guests()->where('rsvp_status', RsvpStatus::Attending)->count());
        $declined = self::count($event, 'declined_count', fn (): int => $event->guests()->where('rsvp_status', RsvpStatus::Declined)->count());
        $pending = self::count($event, 'pending_count', fn (): int => $event->guests()->where('rsvp_status', RsvpStatus::Pending)->count());
        $checkedIn = self::count($event, 'checked_in_count', fn (): int => $event->guests()->whereNotNull('checked_in_at')->count());
        // Guests can arrive without having replied yes, so they must not push the rate past 100%.
        $attendingCheckedIn = $checkedIn > 0
            ? $event->guests()->where('rsvp_status', RsvpStatus::Attending)->whereNotNull('checked_in_at')->count()
            : 0;
        $vip = self::count($event, 'vip_count', fn (): int => $event->guests()->where('is_vip', true)->count());

        $seats = $headcount;
        if ($seats === null) {
            $seats = (int) $event->guests()->where('rsvp_status', RsvpStatus::Attending)->sum('party_size');
        }

        $openRate = $sent > 0 ? (int) round(($opened / $sent) * 100) : 0;
        $rsvpRate = $invited > 0 ? (int) round((($attending + $declined) / $invited) * 100) : 0;
        $checkInRate = $attending > 0 ? (int) round(($attendingCheckedIn / $attending) * 100) : 0;

        $mealsAnswered = null;
        $meals = [];
        if ($event->meal_preferences_enabled) {
            $mealsAnswered = self::count(
                $event,
                'meals_answered_count',
                fn (): int => $event->guests()
                    ->whereNotNull('meal_preference')
                    ->where('meal_preference', '!=', '')
                    ->count()
            );
            $meals = $event->guests()
                ->whereNotNull('meal_preference')
                ->where('meal_preference', '!=', '')
                ->selectRaw('meal_preference, count(*) as total')
                ->groupBy('meal_preference')
                ->orderByDesc('total')
                ->orderBy('meal_preference')
                ->get()
                ->map(fn ($row): array => [
                    'label' => (string) $row->meal_preference,
                    'total' => (int) $row->total,
                ])
                ->all();
        }

        return new self(
            invited: $invited,
            sent: $sent,
            opened: $opened,
            attending: $attending,
            declined: $declined,
            pending: $pending,
            checkedIn: $checkedIn,
            vip: $vip,
            headcount: $seats,
            openRate: $openRate,
            rsvpRate: $rsvpRate,
            checkInRate: $checkInRate,
            maxAttendance: $event->max_attendance,
            mealsAnswered: $mealsAnswered,
            checkInEnabled: $event->moduleEnabled('check_in'),
            attendingCheckedIn: $attendingCheckedIn,
            meals: $meals,
        );
    }

    public function isEmpty(): bool
    {
        return $this->invited === 0;
    }

    public function capacityLabel(): ?string
    {
        if ($this->maxAttendance === null) {
            return null;
        }

        return $this->headcount.' / '.$this->maxAttendance;
    }

    public function capacityPercent(): ?int
    {
        if ($this->maxAttendance === null || $this->maxAttendance <= 0) {
            return null;
        }

        return (int) min(100, round(($this->headcount / $this->maxAttendance) * 100));
    }

    /**
     * Chart.js / Apex payload matching host dashboard (`emca-dashboard.js`).
     *
     * @return array<string, mixed>
     */
    public function chart(): array
    {
        $funnelCategories = [
            __('Invited'),
            __('Sent'),
            __('Opened'),
            __('Attending'),
        ];
        $funnelData = [
            $this->invited,
            $this->sent,
            $this->opened,
            $this->attending,
        ];

        if ($this->checkInEnabled) {
            $funnelCategories[] = __('Checked in');
            $funnelData[] = $this->checkedIn;
        }

        $chart = [
            'replies' => [
                'labels' => [
                    RsvpStatus::Attending->label(),
                    RsvpStatus::Declined->label(),
                    RsvpStatus::Pending->label(),
                ],
                'data' => [$this->attending, $this->declined, $this->pending],
                'centerLabel' => __('Guests'),
            ],
            'funnel' => [
                'categories' => $funnelCategories,
                'series' => [
                    [
                        'name' => __('Guests'),
                        'data' => $funnelData,
                    ],
                ],
            ],
        ];

        if ($this->checkInEnabled) {
            $chart['checkIn'] = [
                'percent' => $this->checkInRate,
            ];
        }

        $capacityPercent = $this->capacityPercent();

        if ($capacityPercent !== null) {
            $chart['capacity'] = [
                'percent' => $capacityPercent,
            ];
        }

        if ($this->meals !== []) {
            $chart['meals'] = [
                'labels' => array_column($this->meals, 'label'),
                'data' => array_column($this->meals, 'total'),
                'centerLabel' => __('Meal replies'),
            ];
        }

        return $chart;
    }

    /**
     * @param  callable(): int  $fallback
     */
    private static function count(Event $event, string $attribute, callable $fallback): int
    {
        if (array_key_exists($attribute, $event->getAttributes())) {
            return (int) $event->getAttribute($attribute);
        }

        return $fallback();
    }
}
