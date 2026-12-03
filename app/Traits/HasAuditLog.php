<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait HasAuditLog
{
    public static function bootHasAuditLog(): void
    {
        static::created(function ($model) {
            $model->logAudit('created', null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $model->logAudit('updated', $model->getOriginal(), $model->getChanges());
        });

        static::deleted(function ($model) {
            $model->logAudit('deleted', $model->getAttributes(), null);
        });
    }

    protected function logAudit(string $event, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'organization_id' => $this->organization_id ?? null,
            'user_id'         => Auth::id(),
            'event'           => $event,
            'auditable_type'  => static::class,
            'auditable_id'    => $this->getKey(),
            'old_values'      => $old,
            'new_values'      => $new,
            'ip_address'      => Request::ip(),
            'user_agent'      => Request::userAgent(),
        ]);
    }
}
