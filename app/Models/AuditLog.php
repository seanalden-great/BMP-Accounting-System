<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id',
        'action',
        'module',
        'table_name',
        'description',
        'old_data',
        'new_data',
        'ip_address',
    ];

    protected $casts = [
        'old_data' => 'array',
        'new_data' => 'array',
    ];

    // KEAMANAN MUTLAK: Cegah siapa pun mengedit atau menghapus log via Eloquent
    protected static function booted()
    {
        static::updating(function () {
            return false;
        });

        static::deleting(function () {
            return false;
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Catat aktivitas sistem secara otomatis beserta IP & snapshot data.
     */
    public static function record(
        string $action,
        string $module,
        string $description,
        ?string $tableName = null,
        $oldData = null,
        $newData = null
    ) {
        return self::create([
            'user_id'     => Auth::id(),
            'action'      => strtoupper($action),
            'module'      => $module,
            'table_name'  => $tableName ?? strtolower($module),
            'description' => $description,
            'old_data'    => $oldData,
            'new_data'    => $newData,
            'ip_address'  => request()->ip(),
        ]);
    }
}
