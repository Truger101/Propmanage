<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Observers\UserObserver;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property string $name
 * @property string|null $phone_number
 * @property string|null $pin
 * @property int $rent_due_day
 * @property UserRole $role
 * @property int $auth_version
 * @property int $failed_pin_attempts
 * @property Carbon|null $pin_locked_until
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'business_name', 'phone_number', 'pin', 'currency', 'rent_due_day', 'role'])]
#[Hidden(['pin', 'remember_token'])]
#[ObservedBy(UserObserver::class)]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'role' => UserRole::PropertyAdministrator->value,
        'auth_version' => 1,
        'failed_pin_attempts' => 0,
        'pin_locked_until' => null,
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'app';
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (static::query()->count() >= UserRole::maximumUsers()) {
                throw ValidationException::withMessages([
                    'data.phone_number' => 'System Locked - Maximum 8 users reached.',
                ]);
            }

            $role = $user->role instanceof UserRole
                ? $user->role
                : UserRole::from($user->role);

            if (static::query()->where('role', $role->value)->count() >= $role->capacity()) {
                throw ValidationException::withMessages([
                    'data.role' => 'This role has reached its user limit.',
                ]);
            }
        });

        static::updating(function (User $user): void {
            if (! $user->isDirty('role')) {
                return;
            }

            $role = $user->role instanceof UserRole
                ? $user->role
                : UserRole::from($user->role);

            $roleCount = static::query()
                ->where('role', $role->value)
                ->whereKeyNot($user->getKey())
                ->count();

            if ($roleCount >= $role->capacity()) {
                throw ValidationException::withMessages([
                    'data.role' => 'This role has reached its user limit.',
                ]);
            }
        });

        static::updated(function (User $user): void {
            if ($user->wasChanged(['phone_number', 'pin', 'role'])) {
                $user->forceFill([
                    'auth_version' => $user->auth_version + 1,
                    'failed_pin_attempts' => 0,
                    'pin_locked_until' => null,
                    'remember_token' => Str::random(60),
                ])->saveQuietly();
            }
        });
    }

    public function isSystemOwner(): bool
    {
        return $this->role === UserRole::SystemOwner;
    }

    public function canManageProperties(): bool
    {
        return in_array($this->role, [UserRole::SystemOwner, UserRole::PropertyAdministrator], true);
    }

    public function canManageUsers(): bool
    {
        return $this->canManageProperties();
    }

    public function canViewAuditLog(): bool
    {
        return $this->canManageProperties();
    }

    public function canManageUserRecord(User $target, string $ability): bool
    {
        if (! $this->canManageUsers()) {
            return false;
        }

        if ($target->isSystemOwner() && ! $this->isSystemOwner()) {
            return $ability === 'view';
        }

        if ($this->isSystemOwner() && $target->is($this)) {
            return $ability === 'view';
        }

        return in_array($ability, ['view', 'update', 'delete', 'forceDelete'], true);
    }

    public function getAuthPasswordName(): string
    {
        return 'pin';
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pin' => 'hashed',
            'pin_locked_until' => 'datetime',
            'auth_version' => 'integer',
            'failed_pin_attempts' => 'integer',
            'role' => UserRole::class,
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
