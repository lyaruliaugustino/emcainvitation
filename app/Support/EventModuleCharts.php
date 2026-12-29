<?php

namespace App\Support;

use App\BudgetKind;
use App\MessagePurpose;
use App\Models\Event;
use App\PledgeStatus;
use App\TaskStatus;
use BackedEnum;
use Illuminate\Database\Eloquent\Relations\Relation;

final class EventModuleCharts
{
    /**
     * @param  list<array{
     *     key: string,
     *     title: string,
     *     href: string,
     *     kind: 'doughnut'|'bar',
     *     money: bool,
     *     centerLabel: string,
     *     legend: list<array{label: string, total: int}>
     * }>  $charts
     */
    public function __construct(public array $charts) {}

    public static function for(Event $event, int $income, int $expense): self
    {
        $charts = [];

        if ($event->moduleEnabled('pledges')) {
            $legend = self::present(self::enumLegend(
                PledgeStatus::cases(),
                self::groupedSums($event->pledges(), 'status', 'amount'),
            ));

            if ($legend !== []) {
                $charts[] = self::doughnut(
                    'pledges',
                    __('Pledges'),
                    route('events.pledges.index', $event),
                    __('Pledges'),
                    $legend,
                    true,
                );
            }
        }

        if ($event->moduleEnabled('budget') && ($income > 0 || $expense > 0)) {
            $charts[] = self::doughnut(
                'budget',
                __('Budget'),
                route('events.budget.index', $event),
                __('Budget'),
                self::budgetLegend($event, $income, $expense),
                true,
            );
        }

        if ($event->moduleEnabled('tasks')) {
            $legend = self::present(self::enumLegend(
                TaskStatus::cases(),
                self::groupedCounts($event->tasks(), 'status'),
            ));

            if ($legend !== []) {
                $charts[] = self::doughnut(
                    'tasks',
                    __('Tasks'),
                    route('events.tasks.index', $event),
                    __('Tasks'),
                    $legend,
                    false,
                );
            }
        }

        if ($event->moduleEnabled('vendors')) {
            $legend = self::vendorLegend($event);

            if ($legend !== []) {
                $charts[] = self::doughnut(
                    'vendors',
                    __('Vendors'),
                    route('events.vendors.index', $event),
                    __('Vendors'),
                    $legend,
                    false,
                );
            }
        }

        if ($event->moduleEnabled('messages')) {
            $counts = self::groupedCounts($event->messages(), 'purpose');
            $legend = [];

            foreach (MessagePurpose::cases() as $purpose) {
                if ($purpose === MessagePurpose::Trial) {
                    continue;
                }

                $legend[] = [
                    'label' => $purpose->label(),
                    'total' => $counts[$purpose->value] ?? 0,
                ];
            }

            $legend = self::present($legend);

            if ($legend !== []) {
                $charts[] = self::doughnut(
                    'messages',
                    __('Messages'),
                    route('events.messages.index', $event),
                    __('Messages'),
                    $legend,
                    false,
                );
            }
        }

        if ($event->moduleEnabled('committees')) {
            $legend = $event->committees()
                ->withCount('guests')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($committee): array => [
                    'label' => $committee->name,
                    'total' => (int) $committee->guests_count,
                ])
                ->all();

            if ($legend !== []) {
                $charts[] = [
                    'key' => 'committees',
                    'title' => __('Committees'),
                    'href' => route('events.committees.index', $event),
                    'kind' => 'bar',
                    'money' => false,
                    'centerLabel' => __('Committees'),
                    'legend' => $legend,
                ];
            }
        }

        if ($event->hasPackage()) {
            $legend = self::packageLegend($event);

            if ($legend !== []) {
                $charts[] = [
                    'key' => 'package',
                    'title' => __('Package and wallet'),
                    'href' => route('events.billing', $event),
                    'kind' => 'bar',
                    'money' => false,
                    'centerLabel' => __('Package and wallet'),
                    'legend' => $legend,
                ];
            }
        }

        return new self($charts);
    }

    public function isEmpty(): bool
    {
        return $this->charts === [];
    }

    /**
     * @return array<string, mixed>
     */
    public function chart(): array
    {
        $payload = [];

        foreach ($this->charts as $chart) {
            if ($chart['kind'] === 'bar') {
                $payload[$chart['key']] = [
                    'categories' => array_column($chart['legend'], 'label'),
                    'series' => [
                        [
                            'name' => $chart['title'],
                            'data' => array_column($chart['legend'], 'total'),
                        ],
                    ],
                ];

                continue;
            }

            $payload[$chart['key']] = [
                'labels' => array_column($chart['legend'], 'label'),
                'data' => array_column($chart['legend'], 'total'),
                'centerLabel' => $chart['centerLabel'],
            ];
        }

        return $payload;
    }

    /**
     * @param  list<array{label: string, total: int}>  $legend
     * @return array{
     *     key: string,
     *     title: string,
     *     href: string,
     *     kind: 'doughnut',
     *     money: bool,
     *     centerLabel: string,
     *     legend: list<array{label: string, total: int}>
     * }
     */
    private static function doughnut(
        string $key,
        string $title,
        string $href,
        string $centerLabel,
        array $legend,
        bool $money,
    ): array {
        return [
            'key' => $key,
            'title' => $title,
            'href' => $href,
            'kind' => 'doughnut',
            'money' => $money,
            'centerLabel' => $centerLabel,
            'legend' => $legend,
        ];
    }

    /**
     * @return list<array{label: string, total: int}>
     */
    private static function budgetLegend(Event $event, int $income, int $expense): array
    {
        $hasSector = $event->budgetItems()
            ->whereNotNull('sector')
            ->where('sector', '!=', '')
            ->exists();

        if ($hasSector) {
            return $event->budgetItems()
                ->get(['id', 'label', 'amount', 'sector'])
                ->groupBy(fn ($item): string => filled($item->sector) ? (string) $item->sector : (string) $item->label)
                ->map(fn ($items, string $bucket): array => [
                    'label' => $bucket,
                    'total' => (int) $items->sum('amount'),
                ])
                ->sortKeys()
                ->values()
                ->all();
        }

        return self::present([
            ['label' => BudgetKind::Income->label(), 'total' => $income],
            ['label' => BudgetKind::Expense->label(), 'total' => $expense],
        ]);
    }

    /**
     * @return list<array{label: string, total: int}>
     */
    private static function vendorLegend(Event $event): array
    {
        $counts = self::groupedCounts($event->vendors(), 'category');
        $legend = [];

        foreach ($counts as $category => $total) {
            $legend[] = [
                'label' => __('labels.vendor_categories.'.$category),
                'total' => $total,
            ];
        }

        usort($legend, fn (array $left, array $right): int => $left['label'] <=> $right['label']);

        return $legend;
    }

    /**
     * @return list<array{label: string, total: int}>
     */
    private static function packageLegend(Event $event): array
    {
        $left = $event->packageAllowancesLeft();
        $legend = [];

        foreach (MessagePurpose::cases() as $purpose) {
            if (! $purpose->isEventMessage()) {
                continue;
            }

            $covers = match ($purpose) {
                MessagePurpose::Invitation => $event->package_guest_limit > 0,
                MessagePurpose::Reminder => ($event->package_guest_limit * $event->package_reminder_rounds) > 0,
                MessagePurpose::Thanks => (bool) $event->package_includes_thanks,
                default => false,
            };

            if (! $covers) {
                continue;
            }

            $legend[] = [
                'label' => $purpose->label(),
                'total' => $left[$purpose->value] ?? 0,
            ];
        }

        return $legend;
    }

    /**
     * @param  list<BackedEnum>  $cases
     * @param  array<string, int>  $totals
     * @return list<array{label: string, total: int}>
     */
    private static function enumLegend(array $cases, array $totals): array
    {
        $legend = [];

        foreach ($cases as $case) {
            $legend[] = [
                'label' => method_exists($case, 'label') ? $case->label() : (string) $case->value,
                'total' => $totals[$case->value] ?? 0,
            ];
        }

        return $legend;
    }

    /**
     * @param  list<array{label: string, total: int}>  $legend
     * @return list<array{label: string, total: int}>
     */
    private static function present(array $legend): array
    {
        return array_values(array_filter(
            $legend,
            fn (array $item): bool => $item['total'] > 0,
        ));
    }

    /**
     * @param  Relation<*, *, *>  $query
     * @return array<string, int>
     */
    private static function groupedCounts(Relation $query, string $column): array
    {
        return $query
            ->selectRaw($column.', count(*) as total')
            ->groupBy($column)
            ->get()
            ->mapWithKeys(fn ($row): array => [self::groupKey($row->{$column}) => (int) $row->total])
            ->all();
    }

    /**
     * @param  Relation<*, *, *>  $query
     * @return array<string, int>
     */
    private static function groupedSums(Relation $query, string $column, string $sumColumn): array
    {
        return $query
            ->selectRaw($column.', coalesce(sum('.$sumColumn.'), 0) as total')
            ->groupBy($column)
            ->get()
            ->mapWithKeys(fn ($row): array => [self::groupKey($row->{$column}) => (int) $row->total])
            ->all();
    }

    private static function groupKey(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return (string) $value;
    }
}
