<?php

namespace App\Filament\Pages\Dashboards;

use App\Enums\UserRole;
use App\Filament\Widgets\RecentRentPayments;
use App\Filament\Widgets\RentalStatsOverview;
use App\Filament\Widgets\RentVsExpensesChart;
use Filament\Pages\Dashboard;

class PropertyAdministratorDashboard extends Dashboard
{
    protected static string $routePath = 'admin/dashboard';

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        return UserRole::PropertyAdministrator->canAccessDashboard();
    }

    public function getWidgets(): array
    {
        return [
            RentalStatsOverview::class,
            RentVsExpensesChart::class,
            RecentRentPayments::class,
        ];
    }
}
