<?php

namespace App\Modules\Privacy\Application;

use App\Models\AuditLog;
use App\Models\DeviceToken;
use App\Models\NotificationDelivery;

/**
 * Deletes or deactivates personal and operational data past its retention
 * period (config `app.retention`). Competition attempts are kept with their
 * competition because published leaderboards are permanent records.
 */
class ApplyRetention
{
    /**
     * @return array{notification_deliveries_deleted: int, device_tokens_revoked: int, device_tokens_deleted: int, audit_logs_deleted: int}
     */
    public function handle(): array
    {
        $days = fn (string $key): int => max(1, (int) config("app.retention.{$key}"));
        $now = now();

        $deliveries = NotificationDelivery::query()
            ->where('created_at', '<', $now->copy()->subDays($days('notification_delivery_days')))
            ->delete();

        // Devices that have not opened the app for a long time stop receiving notifications.
        $revoked = DeviceToken::query()->active()
            ->where('last_seen_at', '<', $now->copy()->subDays($days('inactive_device_token_days')))
            ->update(['revoked_at' => $now, 'updated_at' => $now]);

        $tokens = DeviceToken::query()
            ->whereNotNull('revoked_at')
            ->where('revoked_at', '<', $now->copy()->subDays($days('revoked_device_token_days')))
            ->delete();

        $audits = AuditLog::query()
            ->where('created_at', '<', $now->copy()->subDays($days('audit_log_days')))
            ->delete();

        return [
            'notification_deliveries_deleted' => $deliveries,
            'device_tokens_revoked' => $revoked,
            'device_tokens_deleted' => $tokens,
            'audit_logs_deleted' => $audits,
        ];
    }
}
