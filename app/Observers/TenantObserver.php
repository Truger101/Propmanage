<?php

namespace App\Observers;

use App\Models\Tenant;
use App\Services\AuditLogger;

class TenantObserver
{
    public function created(Tenant $tenant): void
    {
        app(AuditLogger::class)->record('tenant_created', $tenant);
    }

    public function updated(Tenant $tenant): void
    {
        app(AuditLogger::class)->record('tenant_updated', $tenant);
    }

    public function deleted(Tenant $tenant): void
    {
        app(AuditLogger::class)->record('tenant_removed', $tenant);
    }

    public function restored(Tenant $tenant): void
    {
        app(AuditLogger::class)->record('tenant_restored', $tenant);
    }
}
