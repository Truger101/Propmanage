<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboards\OperationsSupervisorDashboard;
use App\Filament\Pages\Dashboards\PropertyAdministratorDashboard;
use App\Filament\Pages\Dashboards\StakeholderDashboard;
use App\Filament\Pages\Dashboards\SystemOwnerDashboard;
use App\Filament\Widgets\RecentRentPayments;
use App\Filament\Widgets\RentalStatsOverview;
use App\Filament\Widgets\RentVsExpensesChart;
use App\Http\Middleware\EnforceSessionVersion;
use App\Http\Middleware\EnsureRoleDashboard;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('')
            ->login(Login::class)
            ->profile(EditProfile::class)
            ->brandName('PropManage')
            ->colors([
                'primary' => Color::Teal,
                'role-owner' => Color::hex('#D4AF37'),
                'role-administrator' => Color::hex('#1D4ED8'),
                'role-supervisor' => Color::hex('#059669'),
                'role-stakeholder' => Color::hex('#6B21A8'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                SystemOwnerDashboard::class,
                PropertyAdministratorDashboard::class,
                OperationsSupervisorDashboard::class,
                StakeholderDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                RentalStatsOverview::class,
                RentVsExpensesChart::class,
                RecentRentPayments::class,
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureRoleDashboard::class,
                EnforceSessionVersion::class,
            ])
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.role-badge'),
            );
    }
}
