<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkspaceAudit extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public static function record(int $workspaceId, ?int $userId, string $action, ?int $id = null): void
    {
        self::create(['workspace_id' => $workspaceId, 'user_id' => $userId, 'action' => $action, 'record_id' => $id, 'created_at' => now()]);
    }
}
