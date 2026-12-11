<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use App\Models\RentPayment;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;

class RentVsExpensesChart extends ChartWidget
{
    protected ?string $heading = 'Rent Collected vs. Expenses (Last 6 Months)';

    public function getHeading(): ?string
    {
        return auth()->user()?->canManageProperties()
            ? $this->heading
            : 'Rent Collected (Last 6 Months)';
    }

    protected function getData(): array
    {
        $currentMonth = now()->startOfMonth();
        $firstMonth = $currentMonth->copy()->subMonths(5);
        $months = [];

        for ($month = $firstMonth->copy(); $month->lte($currentMonth); $month = $month->addMonth()) {
            $months[] = $month->copy();
        }

        $rentTotals = RentPayment::query()
            ->whereBetween('billing_period', [
                $firstMonth->format('Y-m'),
                $currentMonth->format('Y-m'),
            ])
            ->selectRaw('billing_period, SUM(amount_paid) as total')
            ->groupBy('billing_period')
            ->pluck('total', 'billing_period');

        $labels = [];
        $periods = [];
        $rentData = [];

        foreach ($months as $month) {
            $period = $month->format('Y-m');
            $labels[] = $month->format('M Y');
            $periods[] = $period;
            $rentData[] = (float) ($rentTotals->get($period) ?? 0);
        }

        $datasets = [[
            'label' => 'Rent Collected',
            'data' => $rentData,
        ]];

        if (auth()->user()?->canManageProperties()) {
            $expenseTotals = Expense::query()
                ->whereBetween('spent_at', [
                    $firstMonth->toDateString(),
                    $currentMonth->copy()->endOfMonth()->toDateString(),
                ])
                ->get(['spent_at', 'amount'])
                ->groupBy(fn (Expense $expense): string => $expense->spent_at->format('Y-m'))
                ->map(fn (Collection $expenses): float => (float) $expenses->sum('amount'));

            $datasets[] = [
                'label' => 'Expenses',
                'data' => array_map(
                    static fn (string $period): float => $expenseTotals->get($period, 0.0),
                    $periods,
                ),
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
