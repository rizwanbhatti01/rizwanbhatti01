<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

/** Append-only, hash-chained audit trail. Each row's hash covers the previous row's hash. */
class AuditLogger
{
    public static function log(string $action, ?string $entity = null, string|int|null $entityId = null, array $meta = [], ?int $userId = null): AuditLog
    {
        return DB::transaction(function () use ($action, $entity, $entityId, $meta, $userId) {
            $prev = AuditLog::orderByDesc('id')->value('hash');
            $now = now();
            $userId ??= auth()->id();
            $payload = json_encode([$prev, $userId, $action, $entity, (string) $entityId, $meta, $now->toIso8601String()]);
            return AuditLog::create([
                'user_id' => $userId, 'action' => $action, 'entity' => $entity,
                'entity_id' => $entityId === null ? null : (string) $entityId, 'meta' => $meta,
                'ip' => request()?->ip(), 'prev_hash' => $prev, 'hash' => hash('sha256', $payload),
                'created_at' => $now,
            ]);
        });
    }

    /** Verify chain continuity (detects deleted/reordered rows; row edits are detected by the DB-level triggers/WORM in production). */
    public static function chainIntact(): bool
    {
        $prev = null;
        foreach (AuditLog::orderBy('id')->cursor() as $row) {
            if ($row->prev_hash !== $prev) return false;
            $prev = $row->hash;
        }
        return true;
    }
}
