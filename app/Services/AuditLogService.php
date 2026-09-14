<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public static function log(string $activity, string $module, ?int $dataId = null, ?User $user = null): AuditLog
    {
        $user = $user ?? Auth::user();
        return AuditLog::create([
            'user_id' => $user?->id,
            'aktivitas' => $activity,
            'modul' => $module,
            'id_data' => $dataId,
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'user_agent' => request()->userAgent() ?? 'CLI/System',
        ]);
    }
}