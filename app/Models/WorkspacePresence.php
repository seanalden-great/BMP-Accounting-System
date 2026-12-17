<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspacePresence extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'board_id',
        'user_id',
        'active_card_id',
        'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(WorkspaceBoard::class, 'board_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
