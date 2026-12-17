<?php

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\Relations\BelongsTo;

// class WorkspaceAttachment extends Model
// {
//     protected $fillable = [
//         'card_id',
//         'file_name',
//         'file_path',
//         'disk',
//         'mime_type',
//         'file_size',
//         'is_image',
//         'uploaded_by',
//     ];

//     protected $casts = [
//         'is_image'  => 'boolean',
//         'file_size' => 'integer',
//     ];

//     public function card(): BelongsTo
//     {
//         return $this->belongsTo(WorkspaceCard::class, 'card_id');
//     }

//     public function uploader(): BelongsTo
//     {
//         return $this->belongsTo(User::class, 'uploaded_by');
//     }
// }

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\Relations\BelongsTo;

// class WorkspaceAttachment extends Model
// {
//     protected $fillable = [
//         'card_id',
//         'type',
//         'file_name',
//         'file_path',
//         'disk',
//         'mime_type',
//         'file_size',
//         'is_image',
//         'uploaded_by',
//     ];

//     protected $casts = [
//         'is_image'  => 'boolean',
//         'file_size' => 'integer',
//     ];

//     public function card(): BelongsTo
//     {
//         return $this->belongsTo(WorkspaceCard::class, 'card_id');
//     }

//     public function uploader(): BelongsTo
//     {
//         return $this->belongsTo(User::class, 'uploaded_by');
//     }
// }

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceAttachment extends Model
{
    protected $fillable = [
        'card_id',
        'attachment_type', // 'file' atau 'link'
        'file_name',
        'file_path',
        'disk',
        'mime_type',
        'file_size',
        'is_image',
        'uploaded_by',
    ];

    protected $casts = [
        'is_image'  => 'boolean',
        'file_size' => 'integer',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(WorkspaceCard::class, 'card_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
