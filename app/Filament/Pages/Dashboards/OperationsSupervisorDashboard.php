<?php

namespace App\Filament\Pages\Dashboards;

use App\Enums\UserRole;
use App\Filament\Widgets\RecentRentPayments;
use App\Filament\Widgets\RentalStatsOverview;
use Filament\Pages\Dashboard;

class OperationsSupervisorDashboard extends Dashboard
{
    protected static string $routePath = 'supervisor/dashboard';

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        return UserRole::OperationsSupervisor->canAccessDashboard();
    }

    public function getWidgets(): array
    {
        return [
            RentalStatsOverview::class,
            RecentRentPayments::class,
        ];
    }
}
