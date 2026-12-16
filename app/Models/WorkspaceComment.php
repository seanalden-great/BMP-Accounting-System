<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceComment extends Model
{
    protected $fillable = [
        'card_id',
        'user_id',
        'body',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(WorkspaceCard::class, 'card_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
