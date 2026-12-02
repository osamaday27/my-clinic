<?php
namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    public function log(string $action, ?Model $subject = null, array $meta = []): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => $subject ? class_basename($subject) : null,
            'auditable_id' => $subject?->getKey(),
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'meta' => $meta ?: null,
        ]);
    }

    /** Record an EMR read at most once per user/patient per 10 minutes (avoids flooding the log on Livewire re-renders). */
    public function logView(Model $subject): void
    {
        $key = 'audit:view:'.auth()->id().':'.class_basename($subject).':'.$subject->getKey();
        if (\Illuminate\Support\Facades\Cache::add($key, 1, 600)) {
            $this->log(strtolower(class_basename($subject)).'.viewed', $subject);
        }
    }
}

/*
SYSTEM DESIGN:
Append-only audit trail for EMR access/edits, financial voids, deletions and admin changes.

DATA STRUCTURE:
audit_logs row + optional JSON meta. Cache::add acts as an atomic de-duplication lock for read events.
*/
