<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceCard extends Model
{
    protected $fillable = [
        'board_id',
        'list_id',
        'title',
        'description',
        'reference_code',
        'labels',
        'assignee_ids',
        'due_date',
        'is_completed',
        'cover_attachment_id',
        'position',
        'created_by',
        // Tambahkan 'is_archived' di $fillable, dan di $casts:
        'is_archived' => 'boolean',
    ];

    protected $casts = [
        'labels'       => 'array',
        'assignee_ids' => 'array',
        'is_completed' => 'boolean',
        // Tambahkan 'is_archived' di $fillable, dan di $casts:
        'is_archived' => 'boolean',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(WorkspaceBoard::class, 'board_id');
    }

    public function list(): BelongsTo
    {
        return $this->belongsTo(WorkspaceList::class, 'list_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(WorkspaceAttachment::class, 'card_id')->orderByDesc('id');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(WorkspaceChecklist::class, 'card_id')->orderBy('position')->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(WorkspaceComment::class, 'card_id')->orderByDesc('id');
    }
}
