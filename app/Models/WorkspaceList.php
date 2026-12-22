<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceList extends Model
{
    protected $fillable = [
        'board_id',
        'title',
        'position',
        'is_pinned',
        'is_archived',
        'watcher_ids',
        'automation_rules',
    ];

    protected $casts = [
        'position'         => 'integer',
        'is_pinned'        => 'boolean',
        'is_archived'      => 'boolean',
        'watcher_ids'      => 'array',
        'automation_rules' => 'array',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(WorkspaceBoard::class, 'board_id');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(WorkspaceCard::class, 'list_id')->orderBy('position')->orderBy('id');
    }
}
