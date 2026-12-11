<?php

namespace App\Filament\Pages\Dashboards;

use App\Enums\UserRole;
use App\Filament\Widgets\LoginHistoryWidget;
use App\Filament\Widgets\RecentRentPayments;
use App\Filament\Widgets\RentalStatsOverview;
use App\Filament\Widgets\RentVsExpensesChart;
use Filament\Pages\Dashboard;

class SystemOwnerDashboard extends Dashboard
{
    protected static string $routePath = 'owner/dashboard';

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        return UserRole::SystemOwner->canAccessDashboard();
    }

    public function getWidgets(): array
    {
        return [
            RentalStatsOverview::class,
            RentVsExpensesChart::class,
            RecentRentPayments::class,
            LoginHistoryWidget::class,
        ];
    }
}
