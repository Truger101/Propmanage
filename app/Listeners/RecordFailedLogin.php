<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\DB;

class RecordFailedLogin
{
    public function handle(Failed $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        DB::transaction(function () use ($event): void {
            $user = User::query()
                ->whereKey($event->user->getKey())
                ->lockForUpdate()
                ->first();

            if (! $user || $user->pin_locked_until?->isFuture()) {
                return;
            }

            $failedAttempts = $user->failed_pin_attempts + 1;

            $user->forceFill([
                'failed_pin_attempts' => $failedAttempts,
                'pin_locked_until' => $failedAttempts >= 3 ? now()->addMinutes(15) : null,
            ])->saveQuietly();
        });
    }
}
