<?php

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\WorkspaceAttachment;
use App\Models\WorkspaceBoard;
use App\Models\WorkspaceCard;
use App\Models\WorkspaceChecklist;
use App\Models\WorkspaceComment;
use App\Models\WorkspaceList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WorkspaceController extends Controller
{
    private function resolveDisk(): string
    {
        $s3Bucket = config('filesystems.disks.s3.bucket');
        return !empty($s3Bucket) ? 's3' : 'public';
    }

    private function resolveFileUrl(string $disk, string $path): string
    {
        try {
            return Storage::disk($disk)->url($path);
        } catch (\Throwable $e) {
            return $path;
        }
    }

    private function formatAttachment(WorkspaceAttachment $att): array
    {
        return [
            'id'            => $att->id,
            'card_id'       => $att->card_id,
            'file_name'     => $att->file_name,
            'mime_type'     => $att->mime_type,
            'file_size'     => (int) $att->file_size,
            'is_image'      => (bool) $att->is_image,
            'url'           => $this->resolveFileUrl($att->disk ?: 'public', $att->file_path),
            'uploaded_by'   => $att->uploaded_by,
            'uploader_name' => $att->uploader?->full_name ?: ($att->uploader?->name ?? 'User'),
            'created_at'    => $att->created_at?->toIso8601String(),
        ];
    }

    private function formatCard(WorkspaceCard $card): array
    {
        $attachments = $card->attachments
            ->map(fn($a) => $this->formatAttachment($a))
            ->values()
            ->all();

        $coverUrl = null;
        if ($card->cover_attachment_id) {
            $coverAtt = collect($attachments)->firstWhere('id', $card->cover_attachment_id);
            if ($coverAtt && $coverAtt['is_image']) {
                $coverUrl = $coverAtt['url'];
            }
        }

        $checklists = $card->checklists->map(fn($ck) => [
            'id'       => $ck->id,
            'card_id'  => $ck->card_id,
            'title'    => $ck->title,
            'is_done'  => (bool) $ck->is_done,
            'position' => (int) $ck->position,
        ])->values()->all();

        $comments = $card->comments->map(fn($cm) => [
            'id'         => $cm->id,
            'card_id'    => $cm->card_id,
            'user_id'    => $cm->user_id,
            'user_name'  => $cm->user?->full_name ?: ($cm->user?->name ?? 'Sistem'),
            'body'       => $cm->body,
            'is_system'  => (bool) $cm->is_system,
            'created_at' => $cm->created_at?->toIso8601String(),
        ])->values()->all();

        return [
            'id'                  => $card->id,
            'board_id'            => $card->board_id,
            'list_id'             => $card->list_id,
            'title'               => $card->title,
            'description'         => $card->description ?? '',
            'reference_code'      => $card->reference_code ?? '',
            'labels'              => is_array($card->labels) ? $card->labels : [],
            'assignee_ids'        => is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [],
            'due_date'            => $card->due_date,
            'is_completed'        => (bool) $card->is_completed,
            'cover_attachment_id' => $card->cover_attachment_id,
            'cover_url'           => $coverUrl,
            'position'            => (int) $card->position,
            'created_by'          => $card->created_by,
            'created_at'          => $card->created_at?->toIso8601String(),
            'updated_at'          => $card->updated_at?->toIso8601String(),
            'attachments'         => $attachments,
            'checklists'          => $checklists,
            'comments'            => $comments,
        ];
    }

    private function formatBoardPayload(WorkspaceBoard $board): array
    {
        $board->load([
            'lists' => fn($q) => $q->orderBy('position')->orderBy('id'),
            'lists.cards' => fn($q) => $q->orderBy('position')->orderBy('id'),
            'lists.cards.attachments.uploader:id,name,full_name',
            'lists.cards.checklists',
            'lists.cards.comments.user:id,name,full_name',
        ]);

        return [
            'id'          => $board->id,
            'name'        => $board->name,
            'description' => $board->description ?? '',
            'theme'       => $board->theme ?: 'trello-blue',
            'is_starred'  => (bool) $board->is_starred,
            'lists'       => $board->lists->map(fn($list) => [
                'id'       => $list->id,
                'board_id' => $list->board_id,
                'title'    => $list->title,
                'position' => (int) $list->position,
                'cards'    => $list->cards->map(fn($card) => $this->formatCard($card))->values()->all(),
            ])->values()->all(),
        ];
    }

    private function ensureDefaultBoard(?int $userId): WorkspaceBoard
    {
        $existing = WorkspaceBoard::orderByDesc('is_starred')->orderBy('id')->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($userId) {
            $board = WorkspaceBoard::create([
                'name'        => 'PT BMP Accounting',
                'description' => 'Papan kerja & arsip dokumen akuntansi, rekening koran, KBD, dan memo internal.',
                'theme'       => 'trello-blue',
                'is_starred'  => true,
                'created_by'  => $userId,
            ]);

            $defaultLists = [
                'Resource',
                'Ongoing "Daily & Monthly"',
                'E-Statement',
                'To-Do (KBD)',
                'KBD Payment Complete (Bisa di print untuk di cek/acc)',
                'Done',
                'MEMO INTERNAL',
            ];

            foreach ($defaultLists as $idx => $title) {
                WorkspaceList::create([
                    'board_id' => $board->id,
                    'title'    => $title,
                    'position' => $idx,
                ]);
            }

            return $board;
        });
    }

    // ==================== BOARDS ====================

    // GET /api/web/workspace/boards?board_id=...
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $defaultBoard = $this->ensureDefaultBoard($userId);

        $boards = WorkspaceBoard::orderByDesc('is_starred')
            ->orderBy('id')
            ->get(['id', 'name', 'description', 'theme', 'is_starred']);

        $requestedBoardId = (int) $request->query('board_id', 0);
        $activeBoard = $requestedBoardId > 0
            ? (WorkspaceBoard::find($requestedBoardId) ?? $defaultBoard)
            : $defaultBoard;

        $users = User::orderBy('name', 'asc')->get(['id', 'name', 'full_name', 'role']);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'boards'      => $boards,
                'activeBoard' => $this->formatBoardPayload($activeBoard),
                'users'       => $users,
            ],
        ]);
    }

    // POST /api/web/workspace/boards
    public function storeBoard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'theme'       => 'nullable|string|max:40',
            'with_preset' => 'nullable|boolean',
        ]);

        $board = DB::transaction(function () use ($validated, $request) {
            $b = WorkspaceBoard::create([
                'name'        => trim($validated['name']),
                'description' => $validated['description'] ?? '',
                'theme'       => $validated['theme'] ?? 'trello-blue',
                'is_starred'  => false,
                'created_by'  => $request->user()?->id,
            ]);

            $presetLists = !empty($validated['with_preset'])
                ? ['Resource', 'E-Statement', 'To-Do (KBD)', 'Done', 'MEMO INTERNAL']
                : ['To-Do', 'In Progress', 'Done'];

            foreach ($presetLists as $idx => $title) {
                WorkspaceList::create([
                    'board_id' => $b->id,
                    'title'    => $title,
                    'position' => $idx,
                ]);
            }

            return $b;
        });

        AuditLog::record('TAMBAH', 'Workspace', "Membuat board baru: {$board->name}");

        return response()->json([
            'status'  => 'success',
            'message' => "Board \"{$board->name}\" berhasil dibuat.",
            'data'    => $this->formatBoardPayload($board),
        ], 201);
    }

    // PUT /api/web/workspace/boards/{id}
    public function updateBoard(Request $request, int $id): JsonResponse
    {
        $board = WorkspaceBoard::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'sometimes|required|string|max:150',
            'description' => 'nullable|string|max:500',
            'theme'       => 'sometimes|string|max:40',
            'is_starred'  => 'sometimes|boolean',
        ]);

        $board->update($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengaturan board berhasil diperbarui.',
            'data'    => $this->formatBoardPayload($board),
        ]);
    }

    // DELETE /api/web/workspace/boards/{id}
    public function destroyBoard(int $id): JsonResponse
    {
        if (WorkspaceBoard::count() <= 1) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Minimal harus ada 1 board aktif di Workspace.',
            ], 422);
        }

        $board = WorkspaceBoard::with('cards.attachments')->findOrFail($id);
        $name  = $board->name;

        foreach ($board->cards as $card) {
            foreach ($card->attachments as $att) {
                try {
                    Storage::disk($att->disk ?: 'public')->delete($att->file_path);
                } catch (\Throwable $e) {
                }
            }
        }

        $board->delete();
        AuditLog::record('HAPUS', 'Workspace', "Menghapus board: {$name}");

        return response()->json([
            'status'  => 'success',
            'message' => "Board \"{$name}\" berhasil dihapus.",
        ]);
    }

    // ==================== LISTS (KOLOM) ====================

    // POST /api/web/workspace/boards/{boardId}/lists
    public function storeList(Request $request, int $boardId): JsonResponse
    {
        $board = WorkspaceBoard::findOrFail($boardId);
        $validated = $request->validate([
            'title' => 'required|string|max:180',
        ]);

        $maxPos = (int) WorkspaceList::where('board_id', $board->id)->max('position');
        $count  = WorkspaceList::where('board_id', $board->id)->count();

        $list = WorkspaceList::create([
            'board_id' => $board->id,
            'title'    => trim($validated['title']),
            'position' => $count > 0 ? $maxPos + 1 : 0,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Kolom baru berhasil ditambahkan.',
            'data'    => [
                'id'       => $list->id,
                'board_id' => $list->board_id,
                'title'    => $list->title,
                'position' => (int) $list->position,
                'cards'    => [],
            ],
        ], 201);
    }

    // PUT /api/web/workspace/lists/{id}
    public function updateList(Request $request, int $id): JsonResponse
    {
        $list = WorkspaceList::findOrFail($id);
        $validated = $request->validate([
            'title' => 'required|string|max:180',
        ]);

        $list->update(['title' => trim($validated['title'])]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Nama kolom diperbarui.',
            'data'    => $list,
        ]);
    }

    // POST /api/web/workspace/lists/reorder
    public function reorderLists(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'board_id'   => 'required|exists:workspace_boards,id',
            'list_ids'   => 'required|array|min:1',
            'list_ids.*' => 'integer|exists:workspace_lists,id',
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['list_ids'] as $pos => $listId) {
                WorkspaceList::where('id', $listId)
                    ->where('board_id', $validated['board_id'])
                    ->update(['position' => $pos]);
            }
        });

        return response()->json(['status' => 'success']);
    }

    // DELETE /api/web/workspace/lists/{id}
    public function destroyList(int $id): JsonResponse
    {
        $list = WorkspaceList::with('cards.attachments')->findOrFail($id);

        foreach ($list->cards as $card) {
            foreach ($card->attachments as $att) {
                try {
                    Storage::disk($att->disk ?: 'public')->delete($att->file_path);
                } catch (\Throwable $e) {
                }
            }
        }

        $list->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Kolom dan seluruh kartunya berhasil dihapus.',
        ]);
    }

    // ==================== CARDS ====================

    // POST /api/web/workspace/lists/{listId}/cards
    public function storeCard(Request $request, int $listId): JsonResponse
    {
        $list = WorkspaceList::findOrFail($listId);

        $validated = $request->validate([
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string',
            'reference_code' => 'nullable|string|max:100',
            'due_date'       => 'nullable|date',
            'labels'         => 'nullable|array',
            'assignee_ids'   => 'nullable|array',
        ]);

        $count  = WorkspaceCard::where('list_id', $list->id)->count();
        $maxPos = (int) WorkspaceCard::where('list_id', $list->id)->max('position');

        $card = WorkspaceCard::create([
            'board_id'       => $list->board_id,
            'list_id'        => $list->id,
            'title'          => trim($validated['title']),
            'description'    => $validated['description'] ?? '',
            'reference_code' => $validated['reference_code'] ?? null,
            'due_date'       => $validated['due_date'] ?? null,
            'labels'         => $validated['labels'] ?? [],
            'assignee_ids'   => $validated['assignee_ids'] ?? [],
            'position'       => $count > 0 ? $maxPos + 1 : 0,
            'created_by'     => $request->user()?->id,
        ]);

        WorkspaceComment::create([
            'card_id'   => $card->id,
            'user_id'   => $request->user()?->id,
            'body'      => "Menambahkan kartu ini ke kolom \"{$list->title}\".",
            'is_system' => true,
        ]);

        $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status'  => 'success',
            'message' => 'Kartu berhasil ditambahkan.',
            'data'    => $this->formatCard($card),
        ], 201);
    }

    // PUT /api/web/workspace/cards/{id}
    public function updateCard(Request $request, int $id): JsonResponse
    {
        $card = WorkspaceCard::findOrFail($id);

        $validated = $request->validate([
            'title'               => 'sometimes|required|string|max:255',
            'description'         => 'nullable|string',
            'reference_code'      => 'nullable|string|max:100',
            'labels'              => 'nullable|array',
            'assignee_ids'        => 'nullable|array',
            'assignee_ids.*'      => 'integer',
            'due_date'            => 'nullable|date',
            'is_completed'        => 'sometimes|boolean',
            'cover_attachment_id' => 'nullable|integer',
        ]);

        $card->update($validated);
        $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status'  => 'success',
            'message' => 'Perubahan kartu tersimpan.',
            'data'    => $this->formatCard($card),
        ]);
    }

    // POST /api/web/workspace/cards/{id}/move (Drag & Drop antar kolom / urut ulang)
    public function moveCard(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'target_list_id'  => 'required|exists:workspace_lists,id',
            'target_position' => 'required|integer|min:0',
        ]);

        $card = WorkspaceCard::findOrFail($id);
        $oldListId = (int) $card->list_id;
        $newListId = (int) $validated['target_list_id'];
        $targetPos = (int) $validated['target_position'];
        $targetList = WorkspaceList::findOrFail($newListId);

        DB::transaction(function () use ($card, $oldListId, $newListId, $targetPos, $targetList, $request) {
            if ($oldListId === $newListId) {
                $siblings = WorkspaceCard::where('list_id', $newListId)
                    ->where('id', '!=', $card->id)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->get();

                $ordered = $siblings->values()->all();
                $insertIdx = min($targetPos, count($ordered));
                array_splice($ordered, $insertIdx, 0, [$card]);

                foreach ($ordered as $idx => $item) {
                    WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
                }
            } else {
                $oldList = WorkspaceList::find($oldListId);

                // Rapatkan urutan kolom lama
                $oldSiblings = WorkspaceCard::where('list_id', $oldListId)
                    ->where('id', '!=', $card->id)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->get();
                foreach ($oldSiblings as $idx => $item) {
                    WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
                }

                // Sisipkan ke kolom baru
                $newSiblings = WorkspaceCard::where('list_id', $newListId)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->get();

                $ordered = $newSiblings->values()->all();
                $insertIdx = min($targetPos, count($ordered));
                array_splice($ordered, $insertIdx, 0, [$card]);

                foreach ($ordered as $idx => $item) {
                    WorkspaceCard::where('id', $item->id)->update([
                        'list_id'  => $newListId,
                        'board_id' => $targetList->board_id,
                        'position' => $idx,
                    ]);
                }

                $fromName = $oldList ? $oldList->title : 'kolom lain';
                WorkspaceComment::create([
                    'card_id'   => $card->id,
                    'user_id'   => $request->user()?->id,
                    'body'      => "Memindahkan kartu dari \"{$fromName}\" ke \"{$targetList->title}\".",
                    'is_system' => true,
                ]);
            }
        });

        $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status' => 'success',
            'data'   => $this->formatCard($card),
        ]);
    }

    // DELETE /api/web/workspace/cards/{id}
    public function destroyCard(int $id): JsonResponse
    {
        $card = WorkspaceCard::with('attachments')->findOrFail($id);

        foreach ($card->attachments as $att) {
            try {
                Storage::disk($att->disk ?: 'public')->delete($att->file_path);
            } catch (\Throwable $e) {
            }
        }

        $card->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Kartu berhasil dihapus.',
        ]);
    }

    // ==================== ATTACHMENTS (UPLOAD DOKUMEN & GAMBAR) ====================

    // POST /api/web/workspace/cards/{cardId}/attachments
    public function uploadAttachment(Request $request, int $cardId): JsonResponse
    {
        $card = WorkspaceCard::findOrFail($cardId);

        $request->validate([
            'files'   => 'required|array|min:1',
            'files.*' => 'required|file|mimes:jpg,jpeg,png,webp,gif,pdf,xls,xlsx,csv,doc,docx,txt,zip|max:10240',
        ]);

        $disk    = $this->resolveDisk();
        $created = [];

        DB::beginTransaction();
        try {
            foreach ($request->file('files') as $file) {
                $origName = $file->getClientOriginalName();
                $mime     = $file->getClientMimeType() ?: 'application/octet-stream';
                $size     = (int) $file->getSize();
                $isImage  = str_starts_with(strtolower($mime), 'image/');

                $path = $disk === 's3'
                    ? $file->storePublicly('workspace_files', 's3')
                    : $file->store('workspace_files', 'public');

                $att = WorkspaceAttachment::create([
                    'card_id'     => $card->id,
                    'file_name'   => $origName,
                    'file_path'   => $path,
                    'disk'        => $disk,
                    'mime_type'   => $mime,
                    'file_size'   => $size,
                    'is_image'    => $isImage,
                    'uploaded_by' => $request->user()?->id,
                ]);

                // Jika gambar dan kartu belum punya cover, jadikan cover otomatis (persis Trello)
                if ($isImage && !$card->cover_attachment_id) {
                    $card->update(['cover_attachment_id' => $att->id]);
                }

                $created[] = $att->file_name;
            }

            WorkspaceComment::create([
                'card_id'   => $card->id,
                'user_id'   => $request->user()?->id,
                'body'      => 'Mengunggah lampiran: ' . implode(', ', $created),
                'is_system' => true,
            ]);

            DB::commit();

            $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

            return response()->json([
                'status'  => 'success',
                'message' => count($created) . ' file berhasil diunggah.',
                'data'    => $this->formatCard($card),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengunggah file: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/workspace/attachments/{id}
    public function destroyAttachment(int $id): JsonResponse
    {
        $att  = WorkspaceAttachment::findOrFail($id);
        $card = WorkspaceCard::findOrFail($att->card_id);

        try {
            Storage::disk($att->disk ?: 'public')->delete($att->file_path);
        } catch (\Throwable $e) {
        }

        $wasCover = ((int) $card->cover_attachment_id === (int) $att->id);
        $att->delete();

        if ($wasCover) {
            $nextImg = WorkspaceAttachment::where('card_id', $card->id)
                ->where('is_image', true)
                ->orderByDesc('id')
                ->first();
            $card->update(['cover_attachment_id' => $nextImg?->id]);
        }

        $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status'  => 'success',
            'message' => 'Lampiran berhasil dihapus.',
            'data'    => $this->formatCard($card),
        ]);
    }

    // ==================== CHECKLISTS ====================

    // POST /api/web/workspace/cards/{cardId}/checklists
    public function storeChecklist(Request $request, int $cardId): JsonResponse
    {
        $card = WorkspaceCard::findOrFail($cardId);
        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $maxPos = (int) WorkspaceChecklist::where('card_id', $card->id)->max('position');
        $count  = WorkspaceChecklist::where('card_id', $card->id)->count();

        WorkspaceChecklist::create([
            'card_id'  => $card->id,
            'title'    => trim($validated['title']),
            'is_done'  => false,
            'position' => $count > 0 ? $maxPos + 1 : 0,
        ]);

        $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status' => 'success',
            'data'   => $this->formatCard($card),
        ], 201);
    }

    // PUT /api/web/workspace/checklists/{id}
    public function updateChecklist(Request $request, int $id): JsonResponse
    {
        $item = WorkspaceChecklist::findOrFail($id);
        $validated = $request->validate([
            'title'   => 'sometimes|required|string|max:255',
            'is_done' => 'sometimes|boolean',
        ]);

        $item->update($validated);

        $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
            ->findOrFail($item->card_id);

        return response()->json([
            'status' => 'success',
            'data'   => $this->formatCard($card),
        ]);
    }

    // DELETE /api/web/workspace/checklists/{id}
    public function destroyChecklist(int $id): JsonResponse
    {
        $item   = WorkspaceChecklist::findOrFail($id);
        $cardId = $item->card_id;
        $item->delete();

        $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
            ->findOrFail($cardId);

        return response()->json([
            'status' => 'success',
            'data'   => $this->formatCard($card),
        ]);
    }

    // ==================== COMMENTS ====================

    // POST /api/web/workspace/cards/{cardId}/comments
    public function storeComment(Request $request, int $cardId): JsonResponse
    {
        $card = WorkspaceCard::findOrFail($cardId);
        $validated = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        WorkspaceComment::create([
            'card_id'   => $card->id,
            'user_id'   => $request->user()?->id,
            'body'      => trim($validated['body']),
            'is_system' => false,
        ]);

        $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status' => 'success',
            'data'   => $this->formatCard($card),
        ], 201);
    }

    // DELETE /api/web/workspace/comments/{id}
    public function destroyComment(int $id): JsonResponse
    {
        $comment = WorkspaceComment::findOrFail($id);
        $cardId  = $comment->card_id;
        $comment->delete();

        $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
            ->findOrFail($cardId);

        return response()->json([
            'status' => 'success',
            'data'   => $this->formatCard($card),
        ]);
    }
}
