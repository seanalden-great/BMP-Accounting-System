<?php

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\Relations\BelongsTo;

// class WorkspaceActivity extends Model
// {
//     protected $fillable = [
//         'board_id',
//         'list_id',
//         'card_id',
//         'user_id',
//         'action',
//         'target_type',
//         'target_title',
//         'summary',
//         'details',
//     ];

//     protected $casts = [
//         'details' => 'array',
//     ];

//     public function board(): BelongsTo
//     {
//         return $this->belongsTo(WorkspaceBoard::class, 'board_id');
//     }

//     public function user(): BelongsTo
//     {
//         return $this->belongsTo(User::class, 'user_id');
//     }
// }

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceActivity extends Model
{
    protected $fillable = [
        'board_id',
        'list_id',
        'card_id',
        'user_id',
        'action',
        'target_type',
        'target_title',
        'summary',
        'changes',
    ];

    protected $casts = [
        'changes' => 'array',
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
