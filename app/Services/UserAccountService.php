<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserAccountService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): User
    {
        Gate::forUser($actor)->authorize('create', User::class);
        $data = $this->validatedData($data, requirePin: true);

        return DB::transaction(function () use ($actor, $data): User {
            DB::table('user_creation_locks')->where('id', 1)->lockForUpdate()->first();

            if (User::query()->count() >= UserRole::maximumUsers()) {
                throw ValidationException::withMessages([
                    'data.phone_number' => 'System Locked - Maximum 8 users reached.',
                ]);
            }

            $role = UserRole::from($data['role']);
            $this->authorizeRoleAssignment($actor, $role);
            $this->ensureRoleCapacity($role);

            return User::query()->create([
                'name' => $data['name'],
                'phone_number' => $data['phone_number'],
                'pin' => $data['pin'] ?? null,
                'role' => $role,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, User $target, array $data): User
    {
        Gate::forUser($actor)->authorize('update', $target);
        $data = $this->validatedData($data, requirePin: false, ignore: $target);

        return DB::transaction(function () use ($actor, $target, $data): User {
            DB::table('user_creation_locks')->where('id', 1)->lockForUpdate()->first();

            $role = UserRole::from($data['role']);

            if ($role !== $target->role) {
                $this->authorizeRoleAssignment($actor, $role);
                $this->ensureRoleCapacity($role, $target);
            }

            $target->fill([
                'name' => $data['name'],
                'phone_number' => $data['phone_number'],
                'role' => $role,
            ]);

            if (filled($data['pin'] ?? null)) {
                $target->pin = $data['pin'];
            }

            $target->save();

            return $target;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, phone_number: string, pin: string|null, role: string}
     */
    private function validatedData(array $data, bool $requirePin, ?User $ignore = null): array
    {
        if (($data['role'] ?? null) instanceof UserRole) {
            $data['role'] = $data['role']->value;
        }

        $validated = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => [
                'required',
                'string',
                'regex:/^\+254[0-9]{9}$/',
                Rule::unique('users', 'phone_number')->ignore($ignore),
            ],
            'pin' => [
                $requirePin ? 'required' : 'nullable',
                'string',
                'regex:/^[0-9]{4}$/',
            ],
            'role' => ['required', 'string', Rule::in(array_map(
                static fn (UserRole $role): string => $role->value,
                UserRole::cases(),
            ))],
        ])->validate();

        $name = $validated['name'] ?? null;
        $phoneNumber = $validated['phone_number'] ?? null;
        $pin = $validated['pin'] ?? null;
        $role = $validated['role'] ?? null;

        if (! is_string($name) || ! is_string($phoneNumber) || ! is_string($role)
            || ($pin !== null && ! is_string($pin))) {
            throw ValidationException::withMessages([
                'data' => 'The submitted user details are invalid.',
            ]);
        }

        return [
            'name' => $name,
            'phone_number' => $phoneNumber,
            'pin' => $pin,
            'role' => $role,
        ];
    }

    private function authorizeRoleAssignment(User $actor, UserRole $role): void
    {
        if ($role === UserRole::SystemOwner && ! $actor->isSystemOwner()) {
            abort(403);
        }
    }

    private function ensureRoleCapacity(UserRole $role, ?User $except = null): void
    {
        $count = User::query()
            ->where('role', $role->value)
            ->when($except, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->count();

        if ($count >= $role->capacity()) {
            throw ValidationException::withMessages([
                'data.role' => 'This role has reached its user limit.',
            ]);
        }
    }
}
