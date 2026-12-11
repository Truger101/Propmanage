<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Login;

class RecordSuccessfulLogin
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $user = $event->user;
        $user->forceFill([
            'failed_pin_attempts' => 0,
            'pin_locked_until' => null,
        ])->saveQuietly();

        if (request()->hasSession()) {
            request()->session()->put('auth_version', $user->auth_version);
            request()->session()->put('url.intended', url($user->role->dashboardPath()));
        }

        app(AuditLogger::class)->record('logged_in', $user);
    }
}
