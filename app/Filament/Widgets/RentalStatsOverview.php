<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use App\Models\Lease;
use App\Models\RentalUnit;
use App\Models\RentPayment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RentalStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $period = now()->format('Y-m');

        $totalUnits = RentalUnit::query()->count();

        $occupiedUnits = RentalUnit::query()
            ->where('status', 'occupied')
            ->count();

        $occupancyRate = $totalUnits > 0
            ? round(($occupiedUnits / $totalUnits) * 100, 1)
            : 0;

        $expectedRent = (float) Lease::query()
            ->where('status', 'active')
            ->sum('monthly_rent');

        $collectedRent = (float) RentPayment::query()
            ->where('billing_period', $period)
            ->sum('amount_paid');

        $currency = auth()->user()?->currency ?? 'KES';

        $stats = [
            Stat::make('Occupancy Rate', "{$occupancyRate}%")
                ->description("{$occupiedUnits} of {$totalUnits} units occupied")
                ->color('primary'),
            Stat::make("Collected ({$period})", "{$currency} ".number_format($collectedRent, 2))
                ->description('Expected: '.$currency.' '.number_format($expectedRent, 2))
                ->color($collectedRent >= $expectedRent ? 'success' : 'warning'),
        ];

        if (auth()->user()?->canManageProperties()) {
            $monthStart = now()->startOfMonth();
            $monthEnd = $monthStart->copy()->addMonth();

            $expensesThisMonth = (float) Expense::query()
                ->where('spent_at', '>=', $monthStart->toDateString())
                ->where('spent_at', '<', $monthEnd->toDateString())
                ->sum('amount');

            $netCashflow = $collectedRent - $expensesThisMonth;

            $stats[] = Stat::make("Net Cashflow ({$period})", "{$currency} ".number_format($netCashflow, 2))
                ->description('Expenses: '.$currency.' '.number_format($expensesThisMonth, 2))
                ->color($netCashflow >= 0 ? 'success' : 'danger');
        }

        return $stats;
    }
}
