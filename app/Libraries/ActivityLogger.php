<?php

namespace App\Libraries;

use App\Models\ActivityLogModel;
use Throwable;

/**
 * Mencatat jejak audit keamanan dan perubahan data ke tabel activity_logs.
 */
class ActivityLogger
{
    public static function record(
        string $module,
        string $action,
        string $description,
        ?string $targetTable = null,
        ?int $targetId = null,
        array $changes = [],
        ?int $actorId = null,
        ?string $actorName = null,
        ?string $actorRole = null
    ): void {
        try {
            $db = db_connect();
            if (! $db->tableExists('activity_logs')) {
                return;
            }

            $request   = service('request');
            $ipAddress = method_exists($request, 'getIPAddress') ? (string) $request->getIPAddress() : '127.0.0.1';
            $userAgent = '';
            if (method_exists($request, 'getUserAgent')) {
                $userAgent = mb_substr((string) $request->getUserAgent(), 0, 255);
            }

            $uid  = $actorId ?? (session()->get('user_id') ? (int) session()->get('user_id') : null);
            $name = $actorName ?? (string) (session()->get('user_name') ?: 'Guest / System');
            $role = $actorRole ?? (string) (session()->get('user_role') ?: 'guest');

            (new ActivityLogModel())->insert([
                'user_id'      => $uid,
                'actor_name'   => mb_substr($name, 0, 120),
                'actor_role'   => mb_substr($role, 0, 20),
                'module'       => mb_substr($module, 0, 50),
                'action'       => mb_substr($action, 0, 50),
                'target_table' => $targetTable ? mb_substr($targetTable, 0, 60) : null,
                'target_id'    => $targetId,
                'description'  => mb_substr($description, 0, 255),
                'changes_json' => ! empty($changes) ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'   => mb_substr($ipAddress ?: '127.0.0.1', 0, 45),
                'user_agent'   => $userAgent ?: null,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            // Audit log tidak boleh menggagalkan transaksi utama.
        }
    }
}
