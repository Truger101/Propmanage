<?php

namespace App\Observers;

use App\Models\User;
use App\Services\AuditLogger;

class UserObserver
{
    public function created(User $user): void
    {
        if (auth()->check()) {
            app(AuditLogger::class)->record('user_created', $user);
        }
    }
}
