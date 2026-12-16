<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceBoard extends Model
{
    protected $fillable = [
        'name',
        'description',
        'theme',
        'is_starred',
        'created_by',
    ];

    protected $casts = [
        'is_starred' => 'boolean',
    ];

    public function lists(): HasMany
    {
        return $this->hasMany(WorkspaceList::class, 'board_id')->orderBy('position')->orderBy('id');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(WorkspaceCard::class, 'board_id');
    }
}
