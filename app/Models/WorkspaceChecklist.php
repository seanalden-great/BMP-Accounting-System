<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceChecklist extends Model
{
    protected $fillable = [
        'card_id',
        'title',
        'is_done',
        'position',
    ];

    protected $casts = [
        'is_done' => 'boolean',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(WorkspaceCard::class, 'card_id');
    }
}
