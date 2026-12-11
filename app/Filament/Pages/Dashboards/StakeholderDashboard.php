<?php

namespace App\Filament\Pages\Dashboards;

use App\Enums\UserRole;
use App\Filament\Widgets\RecentRentPayments;
use App\Filament\Widgets\RentalStatsOverview;
use Filament\Pages\Dashboard;

class StakeholderDashboard extends Dashboard
{
    protected static string $routePath = 'stakeholder/dashboard';

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        return UserRole::Stakeholder->canAccessDashboard();
    }

    public function getWidgets(): array
    {
        return [
            RentalStatsOverview::class,
            RecentRentPayments::class,
        ];
    }
}
