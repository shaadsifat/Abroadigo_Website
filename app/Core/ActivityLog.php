<?php

declare(strict_types=1);

namespace App\Core;

/** Writes to `activity_log` (PLAN 10.2 Activity Log, 16.2 #20). Never throws. */
final class ActivityLog
{
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, ?string $summary = null, ?int $adminId = null): void
    {
        try {
            DB::insert('activity_log', [
                'admin_id'    => $adminId ?? Auth::id(),
                'action'      => substr($action, 0, 50),
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'summary'     => $summary !== null ? mb_substr($summary, 0, 255) : null,
                'ip'          => DB::ip($_SERVER['REMOTE_ADDR'] ?? null),
            ]);
        } catch (\Throwable $e) {
            Logger::error('Activity log failed: ' . $e->getMessage());
        }
    }
}
