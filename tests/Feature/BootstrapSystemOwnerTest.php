<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

it('creates only one initial System Owner and hashes the PIN', function () {
    $result = Artisan::call('app:bootstrap-system-owner', [
        '--name' => 'Bootstrap Owner',
        '--phone' => '+254700000001',
        '--pin' => '0042',
        '--no-interaction' => true,
    ]);

    $user = User::query()->sole();

    expect($result)->toBe(0)
        ->and($user->role)->toBe(UserRole::SystemOwner)
        ->and(Hash::check('0042', $user->pin))->toBeTrue();

    $secondAttempt = Artisan::call('app:bootstrap-system-owner', [
        '--name' => 'Second Owner',
        '--phone' => '+254700000002',
        '--pin' => '1234',
        '--no-interaction' => true,
    ]);

    expect($secondAttempt)->toBe(1)
        ->and(User::query()->count())->toBe(1);
});
