<?php

namespace App\Enums;

use App\Models\AuditLog;
use App\Models\Lease;
use App\Models\RentPayment;
use App\Models\Tenant;

enum UserRole: string
{
    case SystemOwner = 'system_owner';
    case PropertyAdministrator = 'property_administrator';
    case OperationsSupervisor = 'operations_supervisor';
    case Stakeholder = 'stakeholder';

    public function label(): string
    {
        return match ($this) {
            self::SystemOwner => 'System Owner',
            self::PropertyAdministrator => 'Property Administrator',
            self::OperationsSupervisor => 'Operations Supervisor',
            self::Stakeholder => 'Stakeholder',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::SystemOwner => 'role-owner',
            self::PropertyAdministrator => 'role-administrator',
            self::OperationsSupervisor => 'role-supervisor',
            self::Stakeholder => 'role-stakeholder',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::SystemOwner => 'role-crown',
            self::PropertyAdministrator => 'heroicon-o-shield-check',
            self::OperationsSupervisor => 'heroicon-o-key',
            self::Stakeholder => 'heroicon-o-eye',
        };
    }

    /**
     * @return array{background: string, foreground: string, border: string, dot: string}
     */
    public function theme(): array
    {
        return match ($this) {
            self::SystemOwner => [
                'background' => '#D4AF37',
                'foreground' => '#111827',
                'border' => '#B89624',
                'dot' => '#D4AF37',
            ],
            self::PropertyAdministrator => [
                'background' => '#1D4ED8',
                'foreground' => '#FFFFFF',
                'border' => '#1E40AF',
                'dot' => '#2563EB',
            ],
            self::OperationsSupervisor => [
                'background' => '#059669',
                'foreground' => '#FFFFFF',
                'border' => '#047857',
                'dot' => '#10B981',
            ],
            self::Stakeholder => [
                'background' => '#6B21A8',
                'foreground' => '#E2E8F0',
                'border' => '#475569',
                'dot' => '#A855F7',
            ],
        };
    }

    public function dashboardPath(): string
    {
        return match ($this) {
            self::SystemOwner => '/owner/dashboard',
            self::PropertyAdministrator => '/admin/dashboard',
            self::OperationsSupervisor => '/supervisor/dashboard',
            self::Stakeholder => '/stakeholder/dashboard',
        };
    }

    public function capacity(): int
    {
        return match ($this) {
            self::SystemOwner => 1,
            self::PropertyAdministrator => 2,
            self::OperationsSupervisor => 1,
            self::Stakeholder => 4,
        };
    }

    public function canAccessDashboard(): bool
    {
        return auth()->user()?->role === $this;
    }

    public static function maximumUsers(): int
    {
        return array_sum(array_map(
            static fn (self $role): int => $role->capacity(),
            self::cases(),
        ));
    }

    public function allows(?string $modelClass, string $ability): bool
    {
        if ($this === self::SystemOwner) {
            return true;
        }

        if ($this === self::PropertyAdministrator) {
            if ($modelClass === AuditLog::class) {
                return in_array($ability, ['viewAny', 'view'], true);
            }

            return true;
        }

        return match ($modelClass) {
            Tenant::class => match ($ability) {
                'viewAny', 'view' => true,
                'create', 'update' => $this === self::OperationsSupervisor,
                default => false,
            },
            Lease::class, RentPayment::class => in_array($ability, ['viewAny', 'view'], true),
            default => false,
        };
    }
}
