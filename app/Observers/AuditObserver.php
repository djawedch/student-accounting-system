<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditObserver
{
    public function created(Model $model): void
    {
        $this->record('create', $model);
    }

    public function updated(Model $model): void
    {
        $this->record('update', $model);
    }

    public function deleted(Model $model): void
    {
        $this->record('delete', $model);
    }

    protected function record(string $eventType, Model $model): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        $request = app()->runningInConsole() ? null : request();

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => $eventType,
            'model_type' => class_basename($model),
            'model_id' => $model->getKey(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }
}
