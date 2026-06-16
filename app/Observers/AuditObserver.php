<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditObserver
{
    public function created(Model $model)
    {
        $this->log($model, 'created');
    }

    public function updated(Model $model)
    {
        $this->log($model, 'updated', $model->getOriginal(), $model->getChanges());
    }

    public function deleted(Model $model)
    {
        $this->log($model, 'deleted', $model->getAttributes());
    }

    protected function log(Model $model, string $action, array $oldValues = [], array $newValues = [])
    {
        if (!Auth::check()) {
            return;
        }

        // Avoid logging AuditLog itself or Pivot models if not desired
        if ($model instanceof AuditLog) {
            return;
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            // 'team_id' => $model->team_id ?? null, // Optional if relevant
            'action' => $action,
            'auditable_type' => get_class($model),
            'auditable_id' => $model->id,
            'old_values' => !empty($oldValues) ? $oldValues : null,
            'new_values' => !empty($newValues) ? $newValues : null,
        ]);
    }
}
