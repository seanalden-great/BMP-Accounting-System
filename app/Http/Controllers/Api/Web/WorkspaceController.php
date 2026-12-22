<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\AuditLog;
// use App\Models\User;
// use App\Models\WorkspaceAttachment;
// use App\Models\WorkspaceBoard;
// use App\Models\WorkspaceCard;
// use App\Models\WorkspaceChecklist;
// use App\Models\WorkspaceComment;
// use App\Models\WorkspaceList;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Storage;

// class WorkspaceController extends Controller
// {
//     private function resolveDisk(): string
//     {
//         $s3Bucket = config('filesystems.disks.s3.bucket');
//         return !empty($s3Bucket) ? 's3' : 'public';
//     }

//     private function resolveFileUrl(string $disk, string $path): string
//     {
//         try {
//             return Storage::disk($disk)->url($path);
//         } catch (\Throwable $e) {
//             return $path;
//         }
//     }

//     private function formatAttachment(WorkspaceAttachment $att): array
//     {
//         return [
//             'id'            => $att->id,
//             'card_id'       => $att->card_id,
//             'file_name'     => $att->file_name,
//             'mime_type'     => $att->mime_type,
//             'file_size'     => (int) $att->file_size,
//             'is_image'      => (bool) $att->is_image,
//             'url'           => $this->resolveFileUrl($att->disk ?: 'public', $att->file_path),
//             'uploaded_by'   => $att->uploaded_by,
//             'uploader_name' => $att->uploader?->full_name ?: ($att->uploader?->name ?? 'User'),
//             'created_at'    => $att->created_at?->toIso8601String(),
//         ];
//     }

//     private function formatCard(WorkspaceCard $card): array
//     {
//         $attachments = $card->attachments
//             ->map(fn($a) => $this->formatAttachment($a))
//             ->values()
//             ->all();

//         $coverUrl = null;
//         if ($card->cover_attachment_id) {
//             $coverAtt = collect($attachments)->firstWhere('id', $card->cover_attachment_id);
//             if ($coverAtt && $coverAtt['is_image']) {
//                 $coverUrl = $coverAtt['url'];
//             }
//         }

//         $checklists = $card->checklists->map(fn($ck) => [
//             'id'       => $ck->id,
//             'card_id'  => $ck->card_id,
//             'title'    => $ck->title,
//             'is_done'  => (bool) $ck->is_done,
//             'position' => (int) $ck->position,
//         ])->values()->all();

//         $comments = $card->comments->map(fn($cm) => [
//             'id'         => $cm->id,
//             'card_id'    => $cm->card_id,
//             'user_id'    => $cm->user_id,
//             'user_name'  => $cm->user?->full_name ?: ($cm->user?->name ?? 'Sistem'),
//             'body'       => $cm->body,
//             'is_system'  => (bool) $cm->is_system,
//             'created_at' => $cm->created_at?->toIso8601String(),
//         ])->values()->all();

//         return [
//             'id'                  => $card->id,
//             'board_id'            => $card->board_id,
//             'list_id'             => $card->list_id,
//             'title'               => $card->title,
//             'description'         => $card->description ?? '',
//             'reference_code'      => $card->reference_code ?? '',
//             'labels'              => is_array($card->labels) ? $card->labels : [],
//             'assignee_ids'        => is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [],
//             'due_date'            => $card->due_date,
//             'is_completed'        => (bool) $card->is_completed,
//             'cover_attachment_id' => $card->cover_attachment_id,
//             'cover_url'           => $coverUrl,
//             'position'            => (int) $card->position,
//             'created_by'          => $card->created_by,
//             'created_at'          => $card->created_at?->toIso8601String(),
//             'updated_at'          => $card->updated_at?->toIso8601String(),
//             'attachments'         => $attachments,
//             'checklists'          => $checklists,
//             'comments'            => $comments,
//         ];
//     }

//     private function formatBoardPayload(WorkspaceBoard $board): array
//     {
//         $board->load([
//             'lists' => fn($q) => $q->orderBy('position')->orderBy('id'),
//             'lists.cards' => fn($q) => $q->orderBy('position')->orderBy('id'),
//             'lists.cards.attachments.uploader:id,name,full_name',
//             'lists.cards.checklists',
//             'lists.cards.comments.user:id,name,full_name',
//         ]);

//         return [
//             'id'          => $board->id,
//             'name'        => $board->name,
//             'description' => $board->description ?? '',
//             'theme'       => $board->theme ?: 'trello-blue',
//             'is_starred'  => (bool) $board->is_starred,
//             'lists'       => $board->lists->map(fn($list) => [
//                 'id'       => $list->id,
//                 'board_id' => $list->board_id,
//                 'title'    => $list->title,
//                 'position' => (int) $list->position,
//                 'cards'    => $list->cards->map(fn($card) => $this->formatCard($card))->values()->all(),
//             ])->values()->all(),
//         ];
//     }

//     private function ensureDefaultBoard(?int $userId): WorkspaceBoard
//     {
//         $existing = WorkspaceBoard::orderByDesc('is_starred')->orderBy('id')->first();
//         if ($existing) {
//             return $existing;
//         }

//         return DB::transaction(function () use ($userId) {
//             $board = WorkspaceBoard::create([
//                 'name'        => 'PT BMP Accounting',
//                 'description' => 'Papan kerja & arsip dokumen akuntansi, rekening koran, KBD, dan memo internal.',
//                 'theme'       => 'trello-blue',
//                 'is_starred'  => true,
//                 'created_by'  => $userId,
//             ]);

//             $defaultLists = [
//                 'Resource',
//                 'Ongoing "Daily & Monthly"',
//                 'E-Statement',
//                 'To-Do (KBD)',
//                 'KBD Payment Complete (Bisa di print untuk di cek/acc)',
//                 'Done',
//                 'MEMO INTERNAL',
//             ];

//             foreach ($defaultLists as $idx => $title) {
//                 WorkspaceList::create([
//                     'board_id' => $board->id,
//                     'title'    => $title,
//                     'position' => $idx,
//                 ]);
//             }

//             return $board;
//         });
//     }

//     // ==================== BOARDS ====================

//     // GET /api/web/workspace/boards?board_id=...
//     public function index(Request $request): JsonResponse
//     {
//         $userId = $request->user()?->id;
//         $defaultBoard = $this->ensureDefaultBoard($userId);

//         $boards = WorkspaceBoard::orderByDesc('is_starred')
//             ->orderBy('id')
//             ->get(['id', 'name', 'description', 'theme', 'is_starred']);

//         $requestedBoardId = (int) $request->query('board_id', 0);
//         $activeBoard = $requestedBoardId > 0
//             ? (WorkspaceBoard::find($requestedBoardId) ?? $defaultBoard)
//             : $defaultBoard;

//         $users = User::orderBy('name', 'asc')->get(['id', 'name', 'full_name', 'role']);

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'boards'      => $boards,
//                 'activeBoard' => $this->formatBoardPayload($activeBoard),
//                 'users'       => $users,
//             ],
//         ]);
//     }

//     // POST /api/web/workspace/boards
//     public function storeBoard(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'name'        => 'required|string|max:150',
//             'description' => 'nullable|string|max:500',
//             'theme'       => 'nullable|string|max:40',
//             'with_preset' => 'nullable|boolean',
//         ]);

//         $board = DB::transaction(function () use ($validated, $request) {
//             $b = WorkspaceBoard::create([
//                 'name'        => trim($validated['name']),
//                 'description' => $validated['description'] ?? '',
//                 'theme'       => $validated['theme'] ?? 'trello-blue',
//                 'is_starred'  => false,
//                 'created_by'  => $request->user()?->id,
//             ]);

//             $presetLists = !empty($validated['with_preset'])
//                 ? ['Resource', 'E-Statement', 'To-Do (KBD)', 'Done', 'MEMO INTERNAL']
//                 : ['To-Do', 'In Progress', 'Done'];

//             foreach ($presetLists as $idx => $title) {
//                 WorkspaceList::create([
//                     'board_id' => $b->id,
//                     'title'    => $title,
//                     'position' => $idx,
//                 ]);
//             }

//             return $b;
//         });

//         AuditLog::record('TAMBAH', 'Workspace', "Membuat board baru: {$board->name}");

//         return response()->json([
//             'status'  => 'success',
//             'message' => "Board \"{$board->name}\" berhasil dibuat.",
//             'data'    => $this->formatBoardPayload($board),
//         ], 201);
//     }

//     // PUT /api/web/workspace/boards/{id}
//     public function updateBoard(Request $request, int $id): JsonResponse
//     {
//         $board = WorkspaceBoard::findOrFail($id);

//         $validated = $request->validate([
//             'name'        => 'sometimes|required|string|max:150',
//             'description' => 'nullable|string|max:500',
//             'theme'       => 'sometimes|string|max:40',
//             'is_starred'  => 'sometimes|boolean',
//         ]);

//         $board->update($validated);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Pengaturan board berhasil diperbarui.',
//             'data'    => $this->formatBoardPayload($board),
//         ]);
//     }

//     // DELETE /api/web/workspace/boards/{id}
//     public function destroyBoard(int $id): JsonResponse
//     {
//         if (WorkspaceBoard::count() <= 1) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Minimal harus ada 1 board aktif di Workspace.',
//             ], 422);
//         }

//         $board = WorkspaceBoard::with('cards.attachments')->findOrFail($id);
//         $name  = $board->name;

//         foreach ($board->cards as $card) {
//             foreach ($card->attachments as $att) {
//                 try {
//                     Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//                 } catch (\Throwable $e) {
//                 }
//             }
//         }

//         $board->delete();
//         AuditLog::record('HAPUS', 'Workspace', "Menghapus board: {$name}");

//         return response()->json([
//             'status'  => 'success',
//             'message' => "Board \"{$name}\" berhasil dihapus.",
//         ]);
//     }

//     // ==================== LISTS (KOLOM) ====================

//     // POST /api/web/workspace/boards/{boardId}/lists
//     public function storeList(Request $request, int $boardId): JsonResponse
//     {
//         $board = WorkspaceBoard::findOrFail($boardId);
//         $validated = $request->validate([
//             'title' => 'required|string|max:180',
//         ]);

//         $maxPos = (int) WorkspaceList::where('board_id', $board->id)->max('position');
//         $count  = WorkspaceList::where('board_id', $board->id)->count();

//         $list = WorkspaceList::create([
//             'board_id' => $board->id,
//             'title'    => trim($validated['title']),
//             'position' => $count > 0 ? $maxPos + 1 : 0,
//         ]);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Kolom baru berhasil ditambahkan.',
//             'data'    => [
//                 'id'       => $list->id,
//                 'board_id' => $list->board_id,
//                 'title'    => $list->title,
//                 'position' => (int) $list->position,
//                 'cards'    => [],
//             ],
//         ], 201);
//     }

//     // PUT /api/web/workspace/lists/{id}
//     public function updateList(Request $request, int $id): JsonResponse
//     {
//         $list = WorkspaceList::findOrFail($id);
//         $validated = $request->validate([
//             'title' => 'required|string|max:180',
//         ]);

//         $list->update(['title' => trim($validated['title'])]);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Nama kolom diperbarui.',
//             'data'    => $list,
//         ]);
//     }

//     // POST /api/web/workspace/lists/reorder
//     public function reorderLists(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'board_id'   => 'required|exists:workspace_boards,id',
//             'list_ids'   => 'required|array|min:1',
//             'list_ids.*' => 'integer|exists:workspace_lists,id',
//         ]);

//         DB::transaction(function () use ($validated) {
//             foreach ($validated['list_ids'] as $pos => $listId) {
//                 WorkspaceList::where('id', $listId)
//                     ->where('board_id', $validated['board_id'])
//                     ->update(['position' => $pos]);
//             }
//         });

//         return response()->json(['status' => 'success']);
//     }

//     // DELETE /api/web/workspace/lists/{id}
//     public function destroyList(int $id): JsonResponse
//     {
//         $list = WorkspaceList::with('cards.attachments')->findOrFail($id);

//         foreach ($list->cards as $card) {
//             foreach ($card->attachments as $att) {
//                 try {
//                     Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//                 } catch (\Throwable $e) {
//                 }
//             }
//         }

//         $list->delete();

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Kolom dan seluruh kartunya berhasil dihapus.',
//         ]);
//     }

//     // ==================== CARDS ====================

//     // POST /api/web/workspace/lists/{listId}/cards
//     public function storeCard(Request $request, int $listId): JsonResponse
//     {
//         $list = WorkspaceList::findOrFail($listId);

//         $validated = $request->validate([
//             'title'          => 'required|string|max:255',
//             'description'    => 'nullable|string',
//             'reference_code' => 'nullable|string|max:100',
//             'due_date'       => 'nullable|date',
//             'labels'         => 'nullable|array',
//             'assignee_ids'   => 'nullable|array',
//         ]);

//         $count  = WorkspaceCard::where('list_id', $list->id)->count();
//         $maxPos = (int) WorkspaceCard::where('list_id', $list->id)->max('position');

//         $card = WorkspaceCard::create([
//             'board_id'       => $list->board_id,
//             'list_id'        => $list->id,
//             'title'          => trim($validated['title']),
//             'description'    => $validated['description'] ?? '',
//             'reference_code' => $validated['reference_code'] ?? null,
//             'due_date'       => $validated['due_date'] ?? null,
//             'labels'         => $validated['labels'] ?? [],
//             'assignee_ids'   => $validated['assignee_ids'] ?? [],
//             'position'       => $count > 0 ? $maxPos + 1 : 0,
//             'created_by'     => $request->user()?->id,
//         ]);

//         WorkspaceComment::create([
//             'card_id'   => $card->id,
//             'user_id'   => $request->user()?->id,
//             'body'      => "Menambahkan kartu ini ke kolom \"{$list->title}\".",
//             'is_system' => true,
//         ]);

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Kartu berhasil ditambahkan.',
//             'data'    => $this->formatCard($card),
//         ], 201);
//     }

//     // PUT /api/web/workspace/cards/{id}
//     public function updateCard(Request $request, int $id): JsonResponse
//     {
//         $card = WorkspaceCard::findOrFail($id);

//         $validated = $request->validate([
//             'title'               => 'sometimes|required|string|max:255',
//             'description'         => 'nullable|string',
//             'reference_code'      => 'nullable|string|max:100',
//             'labels'              => 'nullable|array',
//             'assignee_ids'        => 'nullable|array',
//             'assignee_ids.*'      => 'integer',
//             'due_date'            => 'nullable|date',
//             'is_completed'        => 'sometimes|boolean',
//             'cover_attachment_id' => 'nullable|integer',
//         ]);

//         $card->update($validated);
//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Perubahan kartu tersimpan.',
//             'data'    => $this->formatCard($card),
//         ]);
//     }

//     // POST /api/web/workspace/cards/{id}/move (Drag & Drop antar kolom / urut ulang)
//     public function moveCard(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'target_list_id'  => 'required|exists:workspace_lists,id',
//             'target_position' => 'required|integer|min:0',
//         ]);

//         $card = WorkspaceCard::findOrFail($id);
//         $oldListId = (int) $card->list_id;
//         $newListId = (int) $validated['target_list_id'];
//         $targetPos = (int) $validated['target_position'];
//         $targetList = WorkspaceList::findOrFail($newListId);

//         DB::transaction(function () use ($card, $oldListId, $newListId, $targetPos, $targetList, $request) {
//             if ($oldListId === $newListId) {
//                 $siblings = WorkspaceCard::where('list_id', $newListId)
//                     ->where('id', '!=', $card->id)
//                     ->orderBy('position')
//                     ->orderBy('id')
//                     ->get();

//                 $ordered = $siblings->values()->all();
//                 $insertIdx = min($targetPos, count($ordered));
//                 array_splice($ordered, $insertIdx, 0, [$card]);

//                 foreach ($ordered as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
//                 }
//             } else {
//                 $oldList = WorkspaceList::find($oldListId);

//                 // Rapatkan urutan kolom lama
//                 $oldSiblings = WorkspaceCard::where('list_id', $oldListId)
//                     ->where('id', '!=', $card->id)
//                     ->orderBy('position')
//                     ->orderBy('id')
//                     ->get();
//                 foreach ($oldSiblings as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
//                 }

//                 // Sisipkan ke kolom baru
//                 $newSiblings = WorkspaceCard::where('list_id', $newListId)
//                     ->orderBy('position')
//                     ->orderBy('id')
//                     ->get();

//                 $ordered = $newSiblings->values()->all();
//                 $insertIdx = min($targetPos, count($ordered));
//                 array_splice($ordered, $insertIdx, 0, [$card]);

//                 foreach ($ordered as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update([
//                         'list_id'  => $newListId,
//                         'board_id' => $targetList->board_id,
//                         'position' => $idx,
//                     ]);
//                 }

//                 $fromName = $oldList ? $oldList->title : 'kolom lain';
//                 WorkspaceComment::create([
//                     'card_id'   => $card->id,
//                     'user_id'   => $request->user()?->id,
//                     'body'      => "Memindahkan kartu dari \"{$fromName}\" ke \"{$targetList->title}\".",
//                     'is_system' => true,
//                 ]);
//             }
//         });

//         $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ]);
//     }

//     // DELETE /api/web/workspace/cards/{id}
//     public function destroyCard(int $id): JsonResponse
//     {
//         $card = WorkspaceCard::with('attachments')->findOrFail($id);

//         foreach ($card->attachments as $att) {
//             try {
//                 Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//             } catch (\Throwable $e) {
//             }
//         }

//         $card->delete();

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Kartu berhasil dihapus.',
//         ]);
//     }

//     // ==================== ATTACHMENTS (UPLOAD DOKUMEN & GAMBAR) ====================

//     // POST /api/web/workspace/cards/{cardId}/attachments
//     public function uploadAttachment(Request $request, int $cardId): JsonResponse
//     {
//         $card = WorkspaceCard::findOrFail($cardId);

//         $request->validate([
//             'files'   => 'required|array|min:1',
//             'files.*' => 'required|file|mimes:jpg,jpeg,png,webp,gif,pdf,xls,xlsx,csv,doc,docx,txt,zip|max:10240',
//         ]);

//         $disk    = $this->resolveDisk();
//         $created = [];

//         DB::beginTransaction();
//         try {
//             foreach ($request->file('files') as $file) {
//                 $origName = $file->getClientOriginalName();
//                 $mime     = $file->getClientMimeType() ?: 'application/octet-stream';
//                 $size     = (int) $file->getSize();
//                 $isImage  = str_starts_with(strtolower($mime), 'image/');

//                 $path = $disk === 's3'
//                     ? $file->storePublicly('workspace_files', 's3')
//                     : $file->store('workspace_files', 'public');

//                 $att = WorkspaceAttachment::create([
//                     'card_id'     => $card->id,
//                     'file_name'   => $origName,
//                     'file_path'   => $path,
//                     'disk'        => $disk,
//                     'mime_type'   => $mime,
//                     'file_size'   => $size,
//                     'is_image'    => $isImage,
//                     'uploaded_by' => $request->user()?->id,
//                 ]);

//                 // Jika gambar dan kartu belum punya cover, jadikan cover otomatis (persis Trello)
//                 if ($isImage && !$card->cover_attachment_id) {
//                     $card->update(['cover_attachment_id' => $att->id]);
//                 }

//                 $created[] = $att->file_name;
//             }

//             WorkspaceComment::create([
//                 'card_id'   => $card->id,
//                 'user_id'   => $request->user()?->id,
//                 'body'      => 'Mengunggah lampiran: ' . implode(', ', $created),
//                 'is_system' => true,
//             ]);

//             DB::commit();

//             $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => count($created) . ' file berhasil diunggah.',
//                 'data'    => $this->formatCard($card),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mengunggah file: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/workspace/attachments/{id}
//     public function destroyAttachment(int $id): JsonResponse
//     {
//         $att  = WorkspaceAttachment::findOrFail($id);
//         $card = WorkspaceCard::findOrFail($att->card_id);

//         try {
//             Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//         } catch (\Throwable $e) {
//         }

//         $wasCover = ((int) $card->cover_attachment_id === (int) $att->id);
//         $att->delete();

//         if ($wasCover) {
//             $nextImg = WorkspaceAttachment::where('card_id', $card->id)
//                 ->where('is_image', true)
//                 ->orderByDesc('id')
//                 ->first();
//             $card->update(['cover_attachment_id' => $nextImg?->id]);
//         }

//         $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Lampiran berhasil dihapus.',
//             'data'    => $this->formatCard($card),
//         ]);
//     }

//     // ==================== CHECKLISTS ====================

//     // POST /api/web/workspace/cards/{cardId}/checklists
//     public function storeChecklist(Request $request, int $cardId): JsonResponse
//     {
//         $card = WorkspaceCard::findOrFail($cardId);
//         $validated = $request->validate([
//             'title' => 'required|string|max:255',
//         ]);

//         $maxPos = (int) WorkspaceChecklist::where('card_id', $card->id)->max('position');
//         $count  = WorkspaceChecklist::where('card_id', $card->id)->count();

//         WorkspaceChecklist::create([
//             'card_id'  => $card->id,
//             'title'    => trim($validated['title']),
//             'is_done'  => false,
//             'position' => $count > 0 ? $maxPos + 1 : 0,
//         ]);

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ], 201);
//     }

//     // PUT /api/web/workspace/checklists/{id}
//     public function updateChecklist(Request $request, int $id): JsonResponse
//     {
//         $item = WorkspaceChecklist::findOrFail($id);
//         $validated = $request->validate([
//             'title'   => 'sometimes|required|string|max:255',
//             'is_done' => 'sometimes|boolean',
//         ]);

//         $item->update($validated);

//         $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($item->card_id);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ]);
//     }

//     // DELETE /api/web/workspace/checklists/{id}
//     public function destroyChecklist(int $id): JsonResponse
//     {
//         $item   = WorkspaceChecklist::findOrFail($id);
//         $cardId = $item->card_id;
//         $item->delete();

//         $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($cardId);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ]);
//     }

//     // ==================== COMMENTS ====================

//     // POST /api/web/workspace/cards/{cardId}/comments
//     public function storeComment(Request $request, int $cardId): JsonResponse
//     {
//         $card = WorkspaceCard::findOrFail($cardId);
//         $validated = $request->validate([
//             'body' => 'required|string|max:2000',
//         ]);

//         WorkspaceComment::create([
//             'card_id'   => $card->id,
//             'user_id'   => $request->user()?->id,
//             'body'      => trim($validated['body']),
//             'is_system' => false,
//         ]);

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ], 201);
//     }

//     // DELETE /api/web/workspace/comments/{id}
//     public function destroyComment(int $id): JsonResponse
//     {
//         $comment = WorkspaceComment::findOrFail($id);
//         $cardId  = $comment->card_id;
//         $comment->delete();

//         $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($cardId);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\AuditLog;
// use App\Models\User;
// use App\Models\WorkspaceActivity;
// use App\Models\WorkspaceAttachment;
// use App\Models\WorkspaceBoard;
// use App\Models\WorkspaceCard;
// use App\Models\WorkspaceChecklist;
// use App\Models\WorkspaceComment;
// use App\Models\WorkspaceList;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Http\UploadedFile;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Storage;
// use Illuminate\Support\Str;

// class WorkspaceController extends Controller
// {
//     private const PRESENCE_TTL_SECONDS = 45;

//     private function resolveDisk(): string
//     {
//         $s3Bucket = config('filesystems.disks.s3.bucket');
//         return !empty($s3Bucket) ? 's3' : 'public';
//     }

//     private function resolveFileUrl(string $disk, string $path, string $type = 'file'): string
//     {
//         if ($type === 'link' || $disk === 'url' || preg_match('#^https?://#i', $path)) {
//             return $path;
//         }
//         try {
//             return Storage::disk($disk)->url($path);
//         } catch (\Throwable $e) {
//             return $path;
//         }
//     }

//     private function deleteAttachmentFromStorage(WorkspaceAttachment $att): void
//     {
//         if ($att->type === 'link' || $att->disk === 'url') {
//             return;
//         }
//         try {
//             Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//         } catch (\Throwable $e) {
//         }
//     }

//     private function normalizeUrl(string $rawUrl): string
//     {
//         $url = trim($rawUrl);
//         if ($url !== '' && !preg_match('#^[a-z][a-z0-9+\-.]*://#i', $url)) {
//             $url = 'https://' . $url;
//         }
//         return $url;
//     }

//     private function inferLinkLabel(string $url): string
//     {
//         $lower = strtolower($url);
//         if (str_contains($lower, 'docs.google.com/document')) {
//             return 'Google Docs';
//         }
//         if (str_contains($lower, 'docs.google.com/spreadsheets')) {
//             return 'Google Sheets';
//         }
//         if (str_contains($lower, 'docs.google.com/presentation')) {
//             return 'Google Slides';
//         }
//         if (str_contains($lower, 'drive.google.com')) {
//             return 'Google Drive';
//         }
//         $host = parse_url($url, PHP_URL_HOST) ?: $url;
//         $path = trim((string) (parse_url($url, PHP_URL_PATH) ?: ''), '/');
//         return $path !== '' ? "{$host}/" . Str::limit($path, 35) : $host;
//     }

//     private function storeUploadedFile(WorkspaceCard $card, UploadedFile $file, ?int $userId): WorkspaceAttachment
//     {
//         $disk     = $this->resolveDisk();
//         $origName = $file->getClientOriginalName() ?: 'file';
//         $mime     = $file->getClientMimeType() ?: 'application/octet-stream';
//         $size     = (int) $file->getSize();
//         $ext      = strtolower((string) $file->getClientOriginalExtension());
//         $isImage  = (str_starts_with(strtolower($mime), 'image/') && !str_contains(strtolower($mime), 'svg'))
//             || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true);

//         $baseName   = pathinfo($origName, PATHINFO_FILENAME);
//         $safeBase   = Str::slug($baseName) ?: 'file';
//         $storedName = date('YmdHis') . '_' . Str::random(8) . '_' . substr($safeBase, 0, 80)
//             . ($ext !== '' ? '.' . $ext : '');

//         $path = $disk === 's3'
//             ? $file->storePubliclyAs('workspace_files', $storedName, 's3')
//             : $file->storeAs('workspace_files', $storedName, 'public');

//         $att = WorkspaceAttachment::create([
//             'card_id'     => $card->id,
//             'type'        => 'file',
//             'file_name'   => Str::limit($origName, 250, ''),
//             'file_path'   => $path,
//             'disk'        => $disk,
//             'mime_type'   => Str::limit($mime, 120, ''),
//             'file_size'   => $size,
//             'is_image'    => $isImage,
//             'uploaded_by' => $userId,
//         ]);

//         if ($isImage && !$card->cover_attachment_id) {
//             $card->update(['cover_attachment_id' => $att->id]);
//         }

//         return $att;
//     }

//     private function storeLinkAttachment(WorkspaceCard $card, string $rawUrl, ?string $customName, ?int $userId): ?WorkspaceAttachment
//     {
//         $url = $this->normalizeUrl($rawUrl);
//         if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
//             return null;
//         }

//         $label = trim((string) ($customName ?? ''));
//         if ($label === '') {
//             $label = $this->inferLinkLabel($url);
//         }

//         return WorkspaceAttachment::create([
//             'card_id'     => $card->id,
//             'type'        => 'link',
//             'file_name'   => Str::limit($label, 250, ''),
//             'file_path'   => $url,
//             'disk'        => 'url',
//             'mime_type'   => 'text/url',
//             'file_size'   => 0,
//             'is_image'    => false,
//             'uploaded_by' => $userId,
//         ]);
//     }

//     private function recordActivity(
//         int $boardId,
//         ?int $userId,
//         string $action,
//         string $targetType,
//         ?string $targetTitle,
//         string $summary,
//         array $details = [],
//         ?int $listId = null,
//         ?int $cardId = null
//     ): void {
//         try {
//             WorkspaceActivity::create([
//                 'board_id'     => $boardId,
//                 'list_id'      => $listId,
//                 'card_id'      => $cardId,
//                 'user_id'      => $userId,
//                 'action'       => $action,
//                 'target_type'  => $targetType,
//                 'target_title' => $targetTitle ? Str::limit($targetTitle, 250, '') : null,
//                 'summary'      => $summary,
//                 'details'      => $details,
//             ]);
//         } catch (\Throwable $e) {
//         }
//     }

//     private function formatActivity(WorkspaceActivity $act): array
//     {
//         return [
//             'id'           => (int) $act->id,
//             'board_id'     => (int) $act->board_id,
//             'list_id'      => $act->list_id ? (int) $act->list_id : null,
//             'card_id'      => $act->card_id ? (int) $act->card_id : null,
//             'user_id'      => $act->user_id ? (int) $act->user_id : null,
//             'user_name'    => $act->user?->full_name ?: ($act->user?->name ?? 'Sistem'),
//             'user_role'    => $act->user?->role ?? 'Staff',
//             'action'       => $act->action,
//             'target_type'  => $act->target_type,
//             'target_title' => $act->target_title,
//             'summary'      => $act->summary,
//             'details'      => is_array($act->details) ? $act->details : [],
//             'created_at'   => $act->created_at?->toIso8601String(),
//         ];
//     }

//     private function presenceCacheKey(int $boardId): string
//     {
//         return "workspace_presence_v1_board_{$boardId}";
//     }

//     private function touchBoardPresence(int $boardId, ?User $user, bool $leaving = false): array
//     {
//         $key      = $this->presenceCacheKey($boardId);
//         $now      = now()->timestamp;
//         $existing = Cache::get($key, []);
//         if (!is_array($existing)) {
//             $existing = [];
//         }

//         $active = [];
//         foreach ($existing as $uid => $info) {
//             if (is_array($info) && isset($info['last_seen']) && ($now - (int) $info['last_seen']) <= self::PRESENCE_TTL_SECONDS) {
//                 $active[(int) $uid] = $info;
//             }
//         }

//         $currentUserId = $user ? (int) $user->id : null;

//         if ($user) {
//             if ($leaving) {
//                 unset($active[$currentUserId]);
//             } else {
//                 $active[$currentUserId] = [
//                     'id'        => $currentUserId,
//                     'name'      => $user->full_name ?: ($user->name ?? 'User'),
//                     'role'      => $user->role ?? 'Staff',
//                     'last_seen' => $now,
//                 ];
//             }
//         }

//         Cache::put($key, $active, now()->addMinutes(2));

//         // User yang sedang login selalu diletakkan di urutan pertama
//         $result = [];
//         if ($currentUserId !== null && isset($active[$currentUserId])) {
//             $me               = $active[$currentUserId];
//             $me['is_current'] = true;
//             $result[]         = $me;
//         }

//         foreach ($active as $uid => $info) {
//             if ($uid === $currentUserId) {
//                 continue;
//             }
//             $info['is_current'] = false;
//             $result[]           = $info;
//         }

//         return $result;
//     }

//     private function formatAttachment(WorkspaceAttachment $att): array
//     {
//         $type = $att->type ?: ($att->disk === 'url' ? 'link' : 'file');

//         return [
//             'id'            => $att->id,
//             'card_id'       => $att->card_id,
//             'type'          => $type,
//             'file_name'     => $att->file_name,
//             'mime_type'     => $att->mime_type,
//             'file_size'     => (int) $att->file_size,
//             'is_image'      => $type === 'file' && (bool) $att->is_image,
//             'url'           => $this->resolveFileUrl($att->disk ?: 'public', $att->file_path, $type),
//             'uploaded_by'   => $att->uploaded_by,
//             'uploader_name' => $att->uploader?->full_name ?: ($att->uploader?->name ?? 'User'),
//             'created_at'    => $att->created_at?->toIso8601String(),
//         ];
//     }

//     private function formatCard(WorkspaceCard $card): array
//     {
//         $attachments = $card->attachments
//             ->map(fn($a) => $this->formatAttachment($a))
//             ->values()
//             ->all();

//         $coverUrl = null;
//         if ($card->cover_attachment_id) {
//             $coverAtt = collect($attachments)->firstWhere('id', $card->cover_attachment_id);
//             if ($coverAtt && $coverAtt['is_image']) {
//                 $coverUrl = $coverAtt['url'];
//             }
//         }

//         $checklists = $card->checklists->map(fn($ck) => [
//             'id'       => $ck->id,
//             'card_id'  => $ck->card_id,
//             'title'    => $ck->title,
//             'is_done'  => (bool) $ck->is_done,
//             'position' => (int) $ck->position,
//         ])->values()->all();

//         $comments = $card->comments->map(fn($cm) => [
//             'id'         => $cm->id,
//             'card_id'    => $cm->card_id,
//             'user_id'    => $cm->user_id,
//             'user_name'  => $cm->user?->full_name ?: ($cm->user?->name ?? 'Sistem'),
//             'body'       => $cm->body,
//             'is_system'  => (bool) $cm->is_system,
//             'created_at' => $cm->created_at?->toIso8601String(),
//         ])->values()->all();

//         return [
//             'id'                  => $card->id,
//             'board_id'            => $card->board_id,
//             'list_id'             => $card->list_id,
//             'title'               => $card->title,
//             'description'         => $card->description ?? '',
//             'reference_code'      => $card->reference_code ?? '',
//             'labels'              => is_array($card->labels) ? $card->labels : [],
//             'assignee_ids'        => is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [],
//             'due_date'            => $card->due_date,
//             'is_completed'        => (bool) $card->is_completed,
//             'cover_attachment_id' => $card->cover_attachment_id,
//             'cover_url'           => $coverUrl,
//             'position'            => (int) $card->position,
//             'created_by'          => $card->created_by,
//             'created_at'          => $card->created_at?->toIso8601String(),
//             'updated_at'          => $card->updated_at?->toIso8601String(),
//             'attachments'         => $attachments,
//             'checklists'          => $checklists,
//             'comments'            => $comments,
//         ];
//     }

//     private function formatBoardPayload(WorkspaceBoard $board): array
//     {
//         $board->load([
//             'lists' => fn($q) => $q->orderBy('position')->orderBy('id'),
//             'lists.cards' => fn($q) => $q->orderBy('position')->orderBy('id'),
//             'lists.cards.attachments.uploader:id,name,full_name',
//             'lists.cards.checklists',
//             'lists.cards.comments.user:id,name,full_name',
//         ]);

//         return [
//             'id'          => $board->id,
//             'name'        => $board->name,
//             'description' => $board->description ?? '',
//             'theme'       => $board->theme ?: 'trello-blue',
//             'is_starred'  => (bool) $board->is_starred,
//             'lists'       => $board->lists->map(fn($list) => [
//                 'id'       => $list->id,
//                 'board_id' => $list->board_id,
//                 'title'    => $list->title,
//                 'position' => (int) $list->position,
//                 'cards'    => $list->cards->map(fn($card) => $this->formatCard($card))->values()->all(),
//             ])->values()->all(),
//         ];
//     }

//     private function ensureDefaultBoard(?int $userId): WorkspaceBoard
//     {
//         $existing = WorkspaceBoard::orderByDesc('is_starred')->orderBy('id')->first();
//         if ($existing) {
//             return $existing;
//         }

//         return DB::transaction(function () use ($userId) {
//             $board = WorkspaceBoard::create([
//                 'name'        => 'PT BMP Accounting',
//                 'description' => 'Papan kerja & arsip dokumen akuntansi, rekening koran, KBD, dan memo internal.',
//                 'theme'       => 'trello-blue',
//                 'is_starred'  => true,
//                 'created_by'  => $userId,
//             ]);

//             $defaultLists = [
//                 'Resource',
//                 'Ongoing "Daily & Monthly"',
//                 'E-Statement',
//                 'To-Do (KBD)',
//                 'KBD Payment Complete (Bisa di print untuk di cek/acc)',
//                 'Done',
//                 'MEMO INTERNAL',
//             ];

//             foreach ($defaultLists as $idx => $title) {
//                 WorkspaceList::create([
//                     'board_id' => $board->id,
//                     'title'    => $title,
//                     'position' => $idx,
//                 ]);
//             }

//             return $board;
//         });
//     }

//     // ==================== BOARDS, PRESENCE & ACTIVITIES ====================

//     public function index(Request $request): JsonResponse
//     {
//         $user         = $request->user();
//         $defaultBoard = $this->ensureDefaultBoard($user?->id);

//         $boards = WorkspaceBoard::orderByDesc('is_starred')
//             ->orderBy('id')
//             ->get(['id', 'name', 'description', 'theme', 'is_starred']);

//         $requestedBoardId = (int) $request->query('board_id', 0);
//         $activeBoard = $requestedBoardId > 0
//             ? (WorkspaceBoard::find($requestedBoardId) ?? $defaultBoard)
//             : $defaultBoard;

//         $users         = User::orderBy('name', 'asc')->get(['id', 'name', 'full_name', 'role']);
//         $activeViewers = $this->touchBoardPresence($activeBoard->id, $user, false);

//         $activities = WorkspaceActivity::with('user:id,name,full_name,role')
//             ->where('board_id', $activeBoard->id)
//             ->orderByDesc('created_at')
//             ->orderByDesc('id')
//             ->limit(60)
//             ->get()
//             ->map(fn($act) => $this->formatActivity($act))
//             ->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'boards'        => $boards,
//                 'activeBoard'   => $this->formatBoardPayload($activeBoard),
//                 'users'         => $users,
//                 'activeViewers' => $activeViewers,
//                 'activities'    => $activities,
//             ],
//         ]);
//     }

//     public function heartbeat(Request $request, int $boardId): JsonResponse
//     {
//         $board   = WorkspaceBoard::findOrFail($boardId);
//         $leaving = $request->boolean('leaving', false);
//         $viewers = $this->touchBoardPresence($board->id, $request->user(), $leaving);

//         return response()->json([
//             'status' => 'success',
//             'data'   => ['activeViewers' => $viewers],
//         ]);
//     }

//     public function activities(int $boardId): JsonResponse
//     {
//         $board = WorkspaceBoard::findOrFail($boardId);

//         $activities = WorkspaceActivity::with('user:id,name,full_name,role')
//             ->where('board_id', $board->id)
//             ->orderByDesc('created_at')
//             ->orderByDesc('id')
//             ->limit(100)
//             ->get()
//             ->map(fn($act) => $this->formatActivity($act))
//             ->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => ['activities' => $activities],
//         ]);
//     }

//     public function storeBoard(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'name'        => 'required|string|max:150',
//             'description' => 'nullable|string|max:500',
//             'theme'       => 'nullable|string|max:40',
//             'with_preset' => 'nullable|boolean',
//         ]);

//         $board = DB::transaction(function () use ($validated, $request) {
//             $b = WorkspaceBoard::create([
//                 'name'        => trim($validated['name']),
//                 'description' => $validated['description'] ?? '',
//                 'theme'       => $validated['theme'] ?? 'trello-blue',
//                 'is_starred'  => false,
//                 'created_by'  => $request->user()?->id,
//             ]);

//             $presetLists = !empty($validated['with_preset'])
//                 ? ['Resource', 'E-Statement', 'To-Do (KBD)', 'Done', 'MEMO INTERNAL']
//                 : ['To-Do', 'In Progress', 'Done'];

//             foreach ($presetLists as $idx => $title) {
//                 WorkspaceList::create([
//                     'board_id' => $b->id,
//                     'title'    => $title,
//                     'position' => $idx,
//                 ]);
//             }

//             return $b;
//         });

//         $this->recordActivity(
//             $board->id,
//             $request->user()?->id,
//             'create',
//             'board',
//             $board->name,
//             "Membuat board baru \"{$board->name}\"",
//             ['changes' => [['field' => 'Nama Board', 'before' => null, 'after' => $board->name]]]
//         );

//         AuditLog::record('TAMBAH', 'Workspace', "Membuat board baru: {$board->name}");

//         return response()->json([
//             'status'  => 'success',
//             'message' => "Board \"{$board->name}\" berhasil dibuat.",
//             'data'    => $this->formatBoardPayload($board),
//         ], 201);
//     }

//     public function updateBoard(Request $request, int $id): JsonResponse
//     {
//         $board     = WorkspaceBoard::findOrFail($id);
//         $validated = $request->validate([
//             'name'        => 'sometimes|required|string|max:150',
//             'description' => 'nullable|string|max:500',
//             'theme'       => 'sometimes|string|max:40',
//             'is_starred'  => 'sometimes|boolean',
//         ]);

//         $changes = [];
//         if (array_key_exists('name', $validated) && $validated['name'] !== $board->name) {
//             $changes[] = ['field' => 'Nama Board', 'before' => $board->name, 'after' => $validated['name']];
//         }
//         if (array_key_exists('theme', $validated) && $validated['theme'] !== $board->theme) {
//             $changes[] = ['field' => 'Tema Board', 'before' => $board->theme, 'after' => $validated['theme']];
//         }
//         if (array_key_exists('is_starred', $validated) && (bool) $validated['is_starred'] !== (bool) $board->is_starred) {
//             $changes[] = ['field' => 'Favorit Board', 'before' => $board->is_starred ? 'Ya' : 'Tidak', 'after' => $validated['is_starred'] ? 'Ya' : 'Tidak'];
//         }

//         $board->update($validated);

//         if (!empty($changes)) {
//             $this->recordActivity(
//                 $board->id,
//                 $request->user()?->id,
//                 'update',
//                 'board',
//                 $board->name,
//                 "Memperbarui pengaturan board \"{$board->name}\"",
//                 ['changes' => $changes]
//             );
//         }

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Pengaturan board berhasil diperbarui.',
//             'data'    => $this->formatBoardPayload($board),
//         ]);
//     }

//     public function destroyBoard(int $id): JsonResponse
//     {
//         if (WorkspaceBoard::count() <= 1) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Minimal harus ada 1 board aktif di Workspace.',
//             ], 422);
//         }

//         $board = WorkspaceBoard::with('cards.attachments')->findOrFail($id);
//         $name  = $board->name;

//         foreach ($board->cards as $card) {
//             foreach ($card->attachments as $att) {
//                 $this->deleteAttachmentFromStorage($att);
//             }
//         }

//         $board->delete();
//         AuditLog::record('HAPUS', 'Workspace', "Menghapus board: {$name}");

//         return response()->json([
//             'status'  => 'success',
//             'message' => "Board \"{$name}\" berhasil dihapus.",
//         ]);
//     }

//     // ==================== LISTS ====================

//     public function storeList(Request $request, int $boardId): JsonResponse
//     {
//         $board     = WorkspaceBoard::findOrFail($boardId);
//         $validated = $request->validate(['title' => 'required|string|max:180']);

//         $maxPos = (int) WorkspaceList::where('board_id', $board->id)->max('position');
//         $count  = WorkspaceList::where('board_id', $board->id)->count();

//         $list = WorkspaceList::create([
//             'board_id' => $board->id,
//             'title'    => trim($validated['title']),
//             'position' => $count > 0 ? $maxPos + 1 : 0,
//         ]);

//         $this->recordActivity(
//             $board->id,
//             $request->user()?->id,
//             'create',
//             'list',
//             $list->title,
//             "Menambahkan kolom baru \"{$list->title}\"",
//             ['changes' => [['field' => 'Kolom Baru', 'before' => null, 'after' => $list->title]]],
//             $list->id
//         );

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Kolom baru berhasil ditambahkan.',
//             'data'    => [
//                 'id'       => $list->id,
//                 'board_id' => $list->board_id,
//                 'title'    => $list->title,
//                 'position' => (int) $list->position,
//                 'cards'    => [],
//             ],
//         ], 201);
//     }

//     public function updateList(Request $request, int $id): JsonResponse
//     {
//         $list      = WorkspaceList::findOrFail($id);
//         $validated = $request->validate(['title' => 'required|string|max:180']);

//         $oldTitle = $list->title;
//         $newTitle = trim($validated['title']);
//         $list->update(['title' => $newTitle]);

//         if ($oldTitle !== $newTitle) {
//             $this->recordActivity(
//                 $list->board_id,
//                 $request->user()?->id,
//                 'update',
//                 'list',
//                 $newTitle,
//                 "Mengubah nama kolom \"{$oldTitle}\" menjadi \"{$newTitle}\"",
//                 ['changes' => [['field' => 'Nama Kolom', 'before' => $oldTitle, 'after' => $newTitle]]],
//                 $list->id
//             );
//         }

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Nama kolom diperbarui.',
//             'data'    => $list,
//         ]);
//     }

//     public function reorderLists(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'board_id'   => 'required|exists:workspace_boards,id',
//             'list_ids'   => 'required|array|min:1',
//             'list_ids.*' => 'integer|exists:workspace_lists,id',
//         ]);

//         $beforeOrder = WorkspaceList::where('board_id', $validated['board_id'])
//             ->orderBy('position')->orderBy('id')->pluck('title')->all();

//         DB::transaction(function () use ($validated) {
//             foreach ($validated['list_ids'] as $pos => $listId) {
//                 WorkspaceList::where('id', $listId)
//                     ->where('board_id', $validated['board_id'])
//                     ->update(['position' => $pos]);
//             }
//         });

//         $afterOrder = WorkspaceList::where('board_id', $validated['board_id'])
//             ->orderBy('position')->orderBy('id')->pluck('title')->all();

//         if ($beforeOrder !== $afterOrder) {
//             $this->recordActivity(
//                 (int) $validated['board_id'],
//                 $request->user()?->id,
//                 'move',
//                 'list',
//                 'Urutan Kolom',
//                 'Mengubah urutan posisi kolom pada board',
//                 ['changes' => [['field' => 'Urutan Kolom', 'before' => implode(' → ', $beforeOrder), 'after' => implode(' → ', $afterOrder)]]]
//             );
//         }

//         return response()->json(['status' => 'success']);
//     }

//     public function destroyList(Request $request, int $id): JsonResponse
//     {
//         $list      = WorkspaceList::with('cards.attachments')->findOrFail($id);
//         $boardId   = (int) $list->board_id;
//         $listTitle = $list->title;
//         $cardCount = $list->cards->count();

//         foreach ($list->cards as $card) {
//             foreach ($card->attachments as $att) {
//                 $this->deleteAttachmentFromStorage($att);
//             }
//         }

//         $list->delete();

//         $this->recordActivity(
//             $boardId,
//             $request->user()?->id,
//             'delete',
//             'list',
//             $listTitle,
//             "Menghapus kolom \"{$listTitle}\" ({$cardCount} kartu)",
//             ['changes' => [['field' => 'Kolom Dihapus', 'before' => "{$listTitle} ({$cardCount} kartu)", 'after' => null]]]
//         );

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Kolom dan seluruh kartunya berhasil dihapus.',
//         ]);
//     }

//     // ==================== CARDS ====================

//     // Mendukung JSON & multipart/form-data: teks, link/URL (Docs/Sheets/Slides/dll), & SEMUA tipe file (.*)
//     public function storeCard(Request $request, int $listId): JsonResponse
//     {
//         $list      = WorkspaceList::findOrFail($listId);
//         $validated = $request->validate([
//             'title'          => 'nullable|string|max:2000',
//             'description'    => 'nullable|string',
//             'reference_code' => 'nullable|string|max:100',
//             'due_date'       => 'nullable|date',
//             'labels'         => 'nullable|array',
//             'assignee_ids'   => 'nullable|array',
//             'files'          => 'nullable|array',
//             'files.*'        => 'file|max:51200', // Semua ekstensi file (.*) tanpa batasan MIME, maks 50MB
//             'links'          => 'nullable',
//         ]);

//         $rawLinks = $request->input('links', []);
//         if (is_string($rawLinks)) {
//             $decoded  = json_decode($rawLinks, true);
//             $rawLinks = is_array($decoded) ? $decoded : [];
//         }
//         $linksInput = is_array($rawLinks) ? $rawLinks : [];
//         $filesInput = $request->file('files', []);
//         $rawTitle   = trim((string) ($validated['title'] ?? ''));

//         // Deteksi otomatis URL yang ditempel langsung di kolom teks judul kartu
//         if ($rawTitle !== '' && preg_match_all('#https?://[^\s<>"\']+#i', $rawTitle, $matches)) {
//             foreach ($matches[0] as $foundUrl) {
//                 $cleanUrl   = rtrim($foundUrl, '.,;)');
//                 $alreadyHas = collect($linksInput)->contains(function ($item) use ($cleanUrl) {
//                     $u = is_array($item) ? ($item['url'] ?? '') : (string) $item;
//                     return trim($u) === $cleanUrl;
//                 });
//                 if (!$alreadyHas) {
//                     $linksInput[] = ['url' => $cleanUrl, 'name' => $this->inferLinkLabel($cleanUrl)];
//                 }
//             }
//         }

//         // Jika teks judul kosong, gunakan nama file/link pertama sebagai judul otomatis
//         if ($rawTitle === '') {
//             if (!empty($filesInput) && $filesInput[0] instanceof UploadedFile) {
//                 $rawTitle = $filesInput[0]->getClientOriginalName();
//             } elseif (!empty($linksInput)) {
//                 $first    = $linksInput[0];
//                 $firstUrl = is_array($first) ? (string) ($first['url'] ?? '') : (string) $first;
//                 $firstLbl = is_array($first) ? trim((string) ($first['name'] ?? '')) : '';
//                 $rawTitle = $firstLbl !== '' ? $firstLbl : $this->inferLinkLabel($this->normalizeUrl($firstUrl));
//             }
//         }

//         if ($rawTitle === '') {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Isi judul kartu, tempel link/URL, atau lampirkan minimal 1 file.',
//             ], 422);
//         }

//         $userId = $request->user()?->id;

//         DB::beginTransaction();
//         try {
//             $count  = WorkspaceCard::where('list_id', $list->id)->count();
//             $maxPos = (int) WorkspaceCard::where('list_id', $list->id)->max('position');

//             $card = WorkspaceCard::create([
//                 'board_id'       => $list->board_id,
//                 'list_id'        => $list->id,
//                 'title'          => Str::limit($rawTitle, 255, ''),
//                 'description'    => $validated['description'] ?? '',
//                 'reference_code' => $validated['reference_code'] ?? null,
//                 'due_date'       => $validated['due_date'] ?? null,
//                 'labels'         => $validated['labels'] ?? [],
//                 'assignee_ids'   => $validated['assignee_ids'] ?? [],
//                 'position'       => $count > 0 ? $maxPos + 1 : 0,
//                 'created_by'     => $userId,
//             ]);

//             $attachedNames = [];
//             foreach ($filesInput as $file) {
//                 if ($file instanceof UploadedFile) {
//                     $att             = $this->storeUploadedFile($card, $file, $userId);
//                     $attachedNames[] = $att->file_name;
//                 }
//             }

//             foreach ($linksInput as $linkItem) {
//                 $url  = is_array($linkItem) ? (string) ($linkItem['url'] ?? '') : (string) $linkItem;
//                 $name = is_array($linkItem) ? ($linkItem['name'] ?? null) : null;
//                 $att  = $this->storeLinkAttachment($card, $url, $name, $userId);
//                 if ($att) {
//                     $attachedNames[] = "Link: {$att->file_name}";
//                 }
//             }

//             $commentBody = "Menambahkan kartu ini ke kolom \"{$list->title}\".";
//             if (!empty($attachedNames)) {
//                 $commentBody .= ' Lampiran awal: ' . implode(', ', $attachedNames) . '.';
//             }

//             WorkspaceComment::create([
//                 'card_id'   => $card->id,
//                 'user_id'   => $userId,
//                 'body'      => $commentBody,
//                 'is_system' => true,
//             ]);

//             $changes = [
//                 ['field' => 'Kolom', 'before' => null, 'after' => $list->title],
//                 ['field' => 'Judul Kartu', 'before' => null, 'after' => $card->title],
//             ];
//             if (!empty($attachedNames)) {
//                 $changes[] = ['field' => 'Lampiran Awal', 'before' => null, 'after' => implode(', ', $attachedNames)];
//             }

//             $this->recordActivity(
//                 $list->board_id,
//                 $userId,
//                 'create',
//                 'card',
//                 $card->title,
//                 "Menambahkan kartu \"{$card->title}\" ke kolom \"{$list->title}\"",
//                 ['list_title' => $list->title, 'changes' => $changes],
//                 $list->id,
//                 $card->id
//             );

//             DB::commit();

//             $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kartu berhasil ditambahkan.',
//                 'data'    => $this->formatCard($card),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menambahkan kartu: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     public function updateCard(Request $request, int $id): JsonResponse
//     {
//         $card      = WorkspaceCard::with('list:id,title')->findOrFail($id);
//         $validated = $request->validate([
//             'title'               => 'sometimes|required|string|max:255',
//             'description'         => 'nullable|string',
//             'reference_code'      => 'nullable|string|max:100',
//             'labels'              => 'nullable|array',
//             'assignee_ids'        => 'nullable|array',
//             'assignee_ids.*'      => 'integer',
//             'due_date'            => 'nullable|date',
//             'is_completed'        => 'sometimes|boolean',
//             'cover_attachment_id' => 'nullable|integer',
//         ]);

//         $changes = [];
//         if (array_key_exists('title', $validated) && trim($validated['title']) !== $card->title) {
//             $changes[] = ['field' => 'Judul Kartu', 'before' => $card->title, 'after' => trim($validated['title'])];
//         }
//         if (array_key_exists('description', $validated) && (string) ($validated['description'] ?? '') !== (string) ($card->description ?? '')) {
//             $changes[] = [
//                 'field'  => 'Deskripsi',
//                 'before' => !empty($card->description) ? Str::limit($card->description, 160) : '-',
//                 'after'  => !empty($validated['description']) ? Str::limit($validated['description'], 160) : '-',
//             ];
//         }
//         if (array_key_exists('reference_code', $validated) && (string) ($validated['reference_code'] ?? '') !== (string) ($card->reference_code ?? '')) {
//             $changes[] = ['field' => 'Ref ERP', 'before' => $card->reference_code ?: '-', 'after' => $validated['reference_code'] ?: '-'];
//         }
//         if (array_key_exists('due_date', $validated) && (string) ($validated['due_date'] ?? '') !== (string) ($card->due_date ?? '')) {
//             $changes[] = ['field' => 'Tenggat Waktu', 'before' => $card->due_date ?: '-', 'after' => $validated['due_date'] ?: '-'];
//         }
//         if (array_key_exists('is_completed', $validated) && (bool) $validated['is_completed'] !== (bool) $card->is_completed) {
//             $changes[] = ['field' => 'Status Selesai', 'before' => $card->is_completed ? 'Selesai' : 'Belum Selesai', 'after' => $validated['is_completed'] ? 'Selesai' : 'Belum Selesai'];
//         }
//         if (array_key_exists('labels', $validated)) {
//             $oldLabels = is_array($card->labels) ? $card->labels : [];
//             $newLabels = is_array($validated['labels']) ? $validated['labels'] : [];
//             if ($oldLabels != $newLabels) {
//                 $changes[] = ['field' => 'Label', 'before' => !empty($oldLabels) ? implode(', ', $oldLabels) : '-', 'after' => !empty($newLabels) ? implode(', ', $newLabels) : '-'];
//             }
//         }
//         if (array_key_exists('assignee_ids', $validated)) {
//             $oldIds = array_map('intval', is_array($card->assignee_ids) ? $card->assignee_ids : []);
//             $newIds = array_map('intval', is_array($validated['assignee_ids']) ? $validated['assignee_ids'] : []);
//             if ($oldIds != $newIds) {
//                 $allIds  = array_unique(array_merge($oldIds, $newIds));
//                 $nameMap = User::whereIn('id', $allIds)->get(['id', 'name', 'full_name'])
//                     ->mapWithKeys(fn($u) => [$u->id => $u->full_name ?: $u->name])->all();
//                 $oldNames  = array_map(fn($uid) => $nameMap[$uid] ?? "#{$uid}", $oldIds);
//                 $newNames  = array_map(fn($uid) => $nameMap[$uid] ?? "#{$uid}", $newIds);
//                 $changes[] = ['field' => 'PIC / Anggota', 'before' => !empty($oldNames) ? implode(', ', $oldNames) : '-', 'after' => !empty($newNames) ? implode(', ', $newNames) : '-'];
//             }
//         }
//         if (array_key_exists('cover_attachment_id', $validated) && $validated['cover_attachment_id'] !== $card->cover_attachment_id) {
//             $changes[] = ['field' => 'Cover Kartu', 'before' => $card->cover_attachment_id ? 'Ada Cover' : 'Tanpa Cover', 'after' => $validated['cover_attachment_id'] ? 'Cover Diperbarui' : 'Cover Dihapus'];
//         }

//         $card->update($validated);

//         if (!empty($changes)) {
//             $fieldsList = implode(', ', array_map(fn($c) => $c['field'], $changes));
//             $this->recordActivity(
//                 $card->board_id,
//                 $request->user()?->id,
//                 'update',
//                 'card',
//                 $card->title,
//                 "Mengubah {$fieldsList} pada kartu \"{$card->title}\"",
//                 ['list_title' => $card->list?->title, 'changes' => $changes],
//                 $card->list_id,
//                 $card->id
//             );
//         }

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Perubahan kartu tersimpan.',
//             'data'    => $this->formatCard($card),
//         ]);
//     }

//     public function moveCard(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'target_list_id'  => 'required|exists:workspace_lists,id',
//             'target_position' => 'required|integer|min:0',
//         ]);

//         $card       = WorkspaceCard::findOrFail($id);
//         $oldListId  = (int) $card->list_id;
//         $newListId  = (int) $validated['target_list_id'];
//         $targetPos  = (int) $validated['target_position'];
//         $oldPos     = (int) $card->position;
//         $targetList = WorkspaceList::findOrFail($newListId);
//         $oldList    = WorkspaceList::find($oldListId);

//         DB::transaction(function () use ($card, $oldListId, $newListId, $targetPos, $targetList, $oldList, $request) {
//             if ($oldListId === $newListId) {
//                 $siblings  = WorkspaceCard::where('list_id', $newListId)->where('id', '!=', $card->id)->orderBy('position')->orderBy('id')->get();
//                 $ordered   = $siblings->values()->all();
//                 $insertIdx = min($targetPos, count($ordered));
//                 array_splice($ordered, $insertIdx, 0, [$card]);
//                 foreach ($ordered as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
//                 }
//             } else {
//                 $oldSiblings = WorkspaceCard::where('list_id', $oldListId)->where('id', '!=', $card->id)->orderBy('position')->orderBy('id')->get();
//                 foreach ($oldSiblings as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
//                 }

//                 $newSiblings = WorkspaceCard::where('list_id', $newListId)->orderBy('position')->orderBy('id')->get();
//                 $ordered     = $newSiblings->values()->all();
//                 $insertIdx   = min($targetPos, count($ordered));
//                 array_splice($ordered, $insertIdx, 0, [$card]);

//                 foreach ($ordered as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update([
//                         'list_id'  => $newListId,
//                         'board_id' => $targetList->board_id,
//                         'position' => $idx,
//                     ]);
//                 }

//                 $fromName = $oldList ? $oldList->title : 'kolom lain';
//                 WorkspaceComment::create([
//                     'card_id'   => $card->id,
//                     'user_id'   => $request->user()?->id,
//                     'body'      => "Memindahkan kartu dari \"{$fromName}\" ke \"{$targetList->title}\".",
//                     'is_system' => true,
//                 ]);
//             }
//         });

//         $fromName = $oldList ? $oldList->title : 'kolom lain';
//         if ($oldListId !== $newListId) {
//             $this->recordActivity(
//                 $targetList->board_id,
//                 $request->user()?->id,
//                 'move',
//                 'card',
//                 $card->title,
//                 "Memindahkan kartu \"{$card->title}\" dari \"{$fromName}\" ke \"{$targetList->title}\"",
//                 ['list_title' => $targetList->title, 'changes' => [['field' => 'Kolom', 'before' => $fromName, 'after' => $targetList->title]]],
//                 $newListId,
//                 $card->id
//             );
//         } elseif ($oldPos !== $targetPos) {
//             $this->recordActivity(
//                 $targetList->board_id,
//                 $request->user()?->id,
//                 'move',
//                 'card',
//                 $card->title,
//                 "Mengubah urutan kartu \"{$card->title}\" di kolom \"{$targetList->title}\"",
//                 ['list_title' => $targetList->title, 'changes' => [['field' => 'Urutan di Kolom', 'before' => 'Posisi #' . ($oldPos + 1), 'after' => 'Posisi #' . ($targetPos + 1)]]],
//                 $newListId,
//                 $card->id
//             );
//         }

//         $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ]);
//     }

//     public function destroyCard(Request $request, int $id): JsonResponse
//     {
//         $card      = WorkspaceCard::with(['attachments', 'list:id,title'])->findOrFail($id);
//         $boardId   = (int) $card->board_id;
//         $listId    = (int) $card->list_id;
//         $listTitle = $card->list?->title ?? '-';
//         $cardTitle = $card->title;

//         foreach ($card->attachments as $att) {
//             $this->deleteAttachmentFromStorage($att);
//         }

//         $card->delete();

//         $this->recordActivity(
//             $boardId,
//             $request->user()?->id,
//             'delete',
//             'card',
//             $cardTitle,
//             "Menghapus kartu \"{$cardTitle}\" dari kolom \"{$listTitle}\"",
//             ['list_title' => $listTitle, 'changes' => [['field' => 'Kartu Dihapus', 'before' => $cardTitle, 'after' => null]]],
//             $listId,
//             null
//         );

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Kartu berhasil dihapus.',
//         ]);
//     }

//     // ==================== ATTACHMENTS (SEMUA TIPE FILE .* & LINK/URL) ====================

//     public function uploadAttachment(Request $request, int $cardId): JsonResponse
//     {
//         $card = WorkspaceCard::with('list:id,title')->findOrFail($cardId);

//         // Semua ekstensi/format file (.*) diperbolehkan tanpa batasan MIME (maks 50MB per file)
//         $request->validate([
//             'files'   => 'required|array|min:1',
//             'files.*' => 'required|file|max:51200',
//         ]);

//         $userId  = $request->user()?->id;
//         $created = [];

//         DB::beginTransaction();
//         try {
//             foreach ($request->file('files') as $file) {
//                 $att       = $this->storeUploadedFile($card, $file, $userId);
//                 $created[] = $att->file_name;
//             }

//             WorkspaceComment::create([
//                 'card_id'   => $card->id,
//                 'user_id'   => $userId,
//                 'body'      => 'Mengunggah lampiran: ' . implode(', ', $created),
//                 'is_system' => true,
//             ]);

//             $this->recordActivity(
//                 $card->board_id,
//                 $userId,
//                 'attachment',
//                 'card',
//                 $card->title,
//                 'Mengunggah ' . count($created) . " file ke kartu \"{$card->title}\"",
//                 ['list_title' => $card->list?->title, 'changes' => [['field' => 'Lampiran File', 'before' => null, 'after' => implode(', ', $created)]]],
//                 $card->list_id,
//                 $card->id
//             );

//             DB::commit();

//             $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => count($created) . ' file berhasil diunggah.',
//                 'data'    => $this->formatCard($card),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mengunggah file: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     public function storeLink(Request $request, int $cardId): JsonResponse
//     {
//         $card      = WorkspaceCard::with('list:id,title')->findOrFail($cardId);
//         $validated = $request->validate([
//             'url'  => 'required|string|max:2000',
//             'name' => 'nullable|string|max:250',
//         ]);

//         $normalized = $this->normalizeUrl($validated['url']);
//         if (!filter_var($normalized, FILTER_VALIDATE_URL)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Format URL / link tidak valid. Pastikan alamat link benar.',
//             ], 422);
//         }

//         $userId = $request->user()?->id;

//         DB::beginTransaction();
//         try {
//             $att = $this->storeLinkAttachment($card, $normalized, $validated['name'] ?? null, $userId);
//             if (!$att) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Gagal menyimpan link.'], 422);
//             }

//             WorkspaceComment::create([
//                 'card_id'   => $card->id,
//                 'user_id'   => $userId,
//                 'body'      => "Menambahkan tautan: {$att->file_name} ({$att->file_path})",
//                 'is_system' => true,
//             ]);

//             $this->recordActivity(
//                 $card->board_id,
//                 $userId,
//                 'attachment',
//                 'card',
//                 $card->title,
//                 "Menambahkan tautan \"{$att->file_name}\" ke kartu \"{$card->title}\"",
//                 ['list_title' => $card->list?->title, 'changes' => [['field' => 'Lampiran Link / URL', 'before' => null, 'after' => "{$att->file_name} ({$att->file_path})"]]],
//                 $card->list_id,
//                 $card->id
//             );

//             DB::commit();

//             $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Link / URL berhasil dilampirkan.',
//                 'data'    => $this->formatCard($card),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan link: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     public function destroyAttachment(Request $request, int $id): JsonResponse
//     {
//         $att     = WorkspaceAttachment::findOrFail($id);
//         $card    = WorkspaceCard::with('list:id,title')->findOrFail($att->card_id);
//         $attName = $att->file_name;
//         $attType = ($att->type === 'link' || $att->disk === 'url') ? 'Link / URL' : 'File';

//         $this->deleteAttachmentFromStorage($att);

//         $wasCover = ((int) $card->cover_attachment_id === (int) $att->id);
//         $att->delete();

//         if ($wasCover) {
//             $nextImg = WorkspaceAttachment::where('card_id', $card->id)->where('is_image', true)->orderByDesc('id')->first();
//             $card->update(['cover_attachment_id' => $nextImg?->id]);
//         }

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'delete',
//             'card',
//             $card->title,
//             "Menghapus lampiran {$attType} \"{$attName}\" dari kartu \"{$card->title}\"",
//             ['list_title' => $card->list?->title, 'changes' => [['field' => "Lampiran {$attType}", 'before' => $attName, 'after' => null]]],
//             $card->list_id,
//             $card->id
//         );

//         $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Lampiran berhasil dihapus.',
//             'data'    => $this->formatCard($card),
//         ]);
//     }

//     // ==================== CHECKLISTS ====================

//     public function storeChecklist(Request $request, int $cardId): JsonResponse
//     {
//         $card      = WorkspaceCard::with('list:id,title')->findOrFail($cardId);
//         $validated = $request->validate(['title' => 'required|string|max:255']);

//         $maxPos = (int) WorkspaceChecklist::where('card_id', $card->id)->max('position');
//         $count  = WorkspaceChecklist::where('card_id', $card->id)->count();

//         $item = WorkspaceChecklist::create([
//             'card_id'  => $card->id,
//             'title'    => trim($validated['title']),
//             'is_done'  => false,
//             'position' => $count > 0 ? $maxPos + 1 : 0,
//         ]);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'checklist',
//             'card',
//             $card->title,
//             "Menambahkan checklist \"{$item->title}\" pada kartu \"{$card->title}\"",
//             ['list_title' => $card->list?->title, 'changes' => [['field' => 'Checklist Baru', 'before' => null, 'after' => $item->title]]],
//             $card->list_id,
//             $card->id
//         );

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json(['status' => 'success', 'data' => $this->formatCard($card)], 201);
//     }

//     public function updateChecklist(Request $request, int $id): JsonResponse
//     {
//         $item      = WorkspaceChecklist::findOrFail($id);
//         $validated = $request->validate([
//             'title'   => 'sometimes|required|string|max:255',
//             'is_done' => 'sometimes|boolean',
//         ]);

//         $wasDone  = (bool) $item->is_done;
//         $oldTitle = $item->title;
//         $item->update($validated);

//         $card = WorkspaceCard::with(['list:id,title', 'attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($item->card_id);

//         $changes = [];
//         if (array_key_exists('is_done', $validated) && (bool) $validated['is_done'] !== $wasDone) {
//             $changes[] = ['field' => "Checklist: {$item->title}", 'before' => $wasDone ? 'Selesai' : 'Belum Selesai', 'after' => $validated['is_done'] ? 'Selesai' : 'Belum Selesai'];
//         }
//         if (array_key_exists('title', $validated) && $validated['title'] !== $oldTitle) {
//             $changes[] = ['field' => 'Judul Checklist', 'before' => $oldTitle, 'after' => $validated['title']];
//         }

//         if (!empty($changes)) {
//             $word = !empty($validated['is_done']) ? 'menyelesaikan' : 'membuka kembali';
//             $this->recordActivity(
//                 $card->board_id,
//                 $request->user()?->id,
//                 'checklist',
//                 'card',
//                 $card->title,
//                 "Memperbarui checklist ({$word}) \"{$item->title}\" pada kartu \"{$card->title}\"",
//                 ['list_title' => $card->list?->title, 'changes' => $changes],
//                 $card->list_id,
//                 $card->id
//             );
//         }

//         return response()->json(['status' => 'success', 'data' => $this->formatCard($card)]);
//     }

//     public function destroyChecklist(Request $request, int $id): JsonResponse
//     {
//         $item      = WorkspaceChecklist::findOrFail($id);
//         $cardId    = $item->card_id;
//         $itemTitle = $item->title;
//         $item->delete();

//         $card = WorkspaceCard::with(['list:id,title', 'attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($cardId);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'checklist',
//             'card',
//             $card->title,
//             "Menghapus checklist \"{$itemTitle}\" dari kartu \"{$card->title}\"",
//             ['list_title' => $card->list?->title, 'changes' => [['field' => 'Checklist Dihapus', 'before' => $itemTitle, 'after' => null]]],
//             $card->list_id,
//             $card->id
//         );

//         return response()->json(['status' => 'success', 'data' => $this->formatCard($card)]);
//     }

//     // ==================== COMMENTS ====================

//     public function storeComment(Request $request, int $cardId): JsonResponse
//     {
//         $card      = WorkspaceCard::with('list:id,title')->findOrFail($cardId);
//         $validated = $request->validate(['body' => 'required|string|max:2000']);
//         $body      = trim($validated['body']);

//         WorkspaceComment::create([
//             'card_id'   => $card->id,
//             'user_id'   => $request->user()?->id,
//             'body'      => $body,
//             'is_system' => false,
//         ]);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'comment',
//             'card',
//             $card->title,
//             "Mengomentari kartu \"{$card->title}\"",
//             ['list_title' => $card->list?->title, 'changes' => [['field' => 'Komentar', 'before' => null, 'after' => Str::limit($body, 200)]]],
//             $card->list_id,
//             $card->id
//         );

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json(['status' => 'success', 'data' => $this->formatCard($card)], 201);
//     }

//     public function destroyComment(Request $request, int $id): JsonResponse
//     {
//         $comment = WorkspaceComment::findOrFail($id);
//         $cardId  = $comment->card_id;
//         $oldBody = $comment->body;
//         $comment->delete();

//         $card = WorkspaceCard::with(['list:id,title', 'attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($cardId);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'delete',
//             'card',
//             $card->title,
//             "Menghapus komentar pada kartu \"{$card->title}\"",
//             ['list_title' => $card->list?->title, 'changes' => [['field' => 'Komentar Dihapus', 'before' => Str::limit($oldBody, 200), 'after' => null]]],
//             $card->list_id,
//             $card->id
//         );

//         return response()->json(['status' => 'success', 'data' => $this->formatCard($card)]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\AuditLog;
// use App\Models\User;
// use App\Models\WorkspaceActivity;
// use App\Models\WorkspaceAttachment;
// use App\Models\WorkspaceBoard;
// use App\Models\WorkspaceCard;
// use App\Models\WorkspaceChecklist;
// use App\Models\WorkspaceComment;
// use App\Models\WorkspaceList;
// use App\Models\WorkspacePresence;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Http\UploadedFile;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Storage;
// use Illuminate\Support\Str;

// class WorkspaceController extends Controller
// {
//     private const PRESENCE_TTL_SECONDS = 45;

//     private function resolveDisk(): string
//     {
//         $s3Bucket = config('filesystems.disks.s3.bucket');
//         return !empty($s3Bucket) ? 's3' : 'public';
//     }

//     private function resolveFileUrl(string $disk, string $path): string
//     {
//         if ($disk === 'url' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
//             return $path;
//         }
//         try {
//             return Storage::disk($disk)->url($path);
//         } catch (\Throwable $e) {
//             return $path;
//         }
//     }

//     private function normalizeUrl(string $rawUrl): string
//     {
//         $url = trim($rawUrl);
//         if ($url === '') {
//             return '';
//         }
//         if (!preg_match('/^https?:\/\//i', $url)) {
//             $url = 'https://' . $url;
//         }
//         return $url;
//     }

//     private function isLikelyUrl(string $text): bool
//     {
//         $trimmed = trim($text);
//         if ($trimmed === '' || preg_match('/\s/', $trimmed)) {
//             return false;
//         }
//         return (bool) preg_match('/^(https?:\/\/|www\.|docs\.google\.com|drive\.google\.com|sheets\.google\.com|slides\.google\.com)/i', $trimmed);
//     }

//     private function deriveLinkLabel(string $url): string
//     {
//         $lower = strtolower($url);
//         if (str_contains($lower, 'docs.google.com/document')) {
//             return 'Google Docs';
//         }
//         if (str_contains($lower, 'docs.google.com/spreadsheets')) {
//             return 'Google Sheets';
//         }
//         if (str_contains($lower, 'docs.google.com/presentation')) {
//             return 'Google Slides';
//         }
//         if (str_contains($lower, 'drive.google.com')) {
//             return 'Google Drive';
//         }
//         $host = parse_url($url, PHP_URL_HOST);
//         return $host ? preg_replace('/^www\./i', '', $host) : Str::limit($url, 60);
//     }

//     private function saveUploadedFile(UploadedFile $file, string $disk): string
//     {
//         $ext = strtolower((string) $file->getClientOriginalExtension());
//         $safeExt = preg_replace('/[^a-z0-9]/', '', $ext);
//         $storedName = Str::uuid()->toString() . ($safeExt !== '' ? '.' . $safeExt : '');

//         if ($disk === 's3') {
//             return $file->storePubliclyAs('workspace_files', $storedName, 's3');
//         }
//         return $file->storeAs('workspace_files', $storedName, 'public');
//     }

//     private function recordActivity(
//         int $boardId,
//         ?int $userId,
//         string $action,
//         string $targetType,
//         ?string $targetTitle,
//         string $summary,
//         array $changes = [],
//         ?int $listId = null,
//         ?int $cardId = null
//     ): void {
//         WorkspaceActivity::create([
//             'board_id'     => $boardId,
//             'list_id'      => $listId,
//             'card_id'      => $cardId,
//             'user_id'      => $userId,
//             'action'       => $action,
//             'target_type'  => $targetType,
//             'target_title' => $targetTitle ? Str::limit($targetTitle, 250) : null,
//             'summary'      => Str::limit($summary, 495),
//             'changes'      => $changes,
//         ]);
//     }

//     private function touchPresence(int $boardId, ?int $userId, ?int $activeCardId = null): void
//     {
//         if (!$userId) {
//             return;
//         }
//         WorkspacePresence::updateOrCreate(
//             ['board_id' => $boardId, 'user_id' => $userId],
//             [
//                 'active_card_id' => $activeCardId,
//                 'last_seen_at'   => now(),
//             ]
//         );
//     }

//     private function getOnlineUsers(int $boardId): array
//     {
//         $cutoff = now()->subSeconds(self::PRESENCE_TTL_SECONDS);

//         $presences = WorkspacePresence::with('user:id,name,full_name,role')
//             ->where('board_id', $boardId)
//             ->where('last_seen_at', '>=', $cutoff)
//             ->orderByDesc('last_seen_at')
//             ->get();

//         $cardIds = $presences->pluck('active_card_id')->filter()->unique()->all();
//         $cardTitles = !empty($cardIds)
//             ? WorkspaceCard::whereIn('id', $cardIds)->pluck('title', 'id')->all()
//             : [];

//         return $presences
//             ->filter(fn($p) => $p->user !== null)
//             ->map(fn($p) => [
//                 'id'                => (int) $p->user->id,
//                 'name'              => $p->user->name,
//                 'full_name'         => $p->user->full_name,
//                 'role'              => $p->user->role,
//                 'active_card_id'    => $p->active_card_id ? (int) $p->active_card_id : null,
//                 'active_card_title' => $p->active_card_id ? ($cardTitles[$p->active_card_id] ?? null) : null,
//                 'last_seen_at'      => $p->last_seen_at?->toIso8601String(),
//             ])
//             ->values()
//             ->all();
//     }

//     private function getBoardActivities(int $boardId, int $limit = 80): array
//     {
//         $activities = WorkspaceActivity::with('user:id,name,full_name,role')
//             ->where('board_id', $boardId)
//             ->orderByDesc('id')
//             ->limit($limit)
//             ->get();

//         return $activities->map(fn($act) => [
//             'id'           => (int) $act->id,
//             'board_id'     => (int) $act->board_id,
//             'list_id'      => $act->list_id ? (int) $act->list_id : null,
//             'card_id'      => $act->card_id ? (int) $act->card_id : null,
//             'user_id'      => $act->user_id ? (int) $act->user_id : null,
//             'user_name'    => $act->user?->full_name ?: ($act->user?->name ?? 'Sistem'),
//             'user_role'    => $act->user?->role ?? 'Staff',
//             'action'       => $act->action,
//             'target_type'  => $act->target_type,
//             'target_title' => $act->target_title,
//             'summary'      => $act->summary,
//             'changes'      => is_array($act->changes) ? $act->changes : [],
//             'created_at'   => $act->created_at?->toIso8601String(),
//         ])->values()->all();
//     }

//     private function formatAttachment(WorkspaceAttachment $att): array
//     {
//         $attType = $att->attachment_type ?: ($att->disk === 'url' ? 'link' : 'file');

//         return [
//             'id'              => $att->id,
//             'card_id'         => $att->card_id,
//             'attachment_type' => $attType,
//             'file_name'       => $att->file_name,
//             'mime_type'       => $att->mime_type,
//             'file_size'       => (int) $att->file_size,
//             'is_image'        => (bool) $att->is_image,
//             'url'             => $attType === 'link'
//                 ? $att->file_path
//                 : $this->resolveFileUrl($att->disk ?: 'public', $att->file_path),
//             'uploaded_by'     => $att->uploaded_by,
//             'uploader_name'   => $att->uploader?->full_name ?: ($att->uploader?->name ?? 'User'),
//             'created_at'      => $att->created_at?->toIso8601String(),
//         ];
//     }

//     private function formatCard(WorkspaceCard $card): array
//     {
//         $attachments = $card->attachments
//             ->map(fn($a) => $this->formatAttachment($a))
//             ->values()
//             ->all();

//         $coverUrl = null;
//         if ($card->cover_attachment_id) {
//             $coverAtt = collect($attachments)->firstWhere('id', $card->cover_attachment_id);
//             if ($coverAtt && $coverAtt['is_image']) {
//                 $coverUrl = $coverAtt['url'];
//             }
//         }

//         $checklists = $card->checklists->map(fn($ck) => [
//             'id'       => $ck->id,
//             'card_id'  => $ck->card_id,
//             'title'    => $ck->title,
//             'is_done'  => (bool) $ck->is_done,
//             'position' => (int) $ck->position,
//         ])->values()->all();

//         $comments = $card->comments->map(fn($cm) => [
//             'id'         => $cm->id,
//             'card_id'    => $cm->card_id,
//             'user_id'    => $cm->user_id,
//             'user_name'  => $cm->user?->full_name ?: ($cm->user?->name ?? 'Sistem'),
//             'body'       => $cm->body,
//             'is_system'  => (bool) $cm->is_system,
//             'created_at' => $cm->created_at?->toIso8601String(),
//         ])->values()->all();

//         return [
//             'id'                  => $card->id,
//             'board_id'            => $card->board_id,
//             'list_id'             => $card->list_id,
//             'title'               => $card->title,
//             'description'         => $card->description ?? '',
//             'reference_code'      => $card->reference_code ?? '',
//             'labels'              => is_array($card->labels) ? $card->labels : [],
//             'assignee_ids'        => is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [],
//             'due_date'            => $card->due_date,
//             'is_completed'        => (bool) $card->is_completed,
//             'cover_attachment_id' => $card->cover_attachment_id,
//             'cover_url'           => $coverUrl,
//             'position'            => (int) $card->position,
//             'created_by'          => $card->created_by,
//             'created_at'          => $card->created_at?->toIso8601String(),
//             'updated_at'          => $card->updated_at?->toIso8601String(),
//             'attachments'         => $attachments,
//             'checklists'          => $checklists,
//             'comments'            => $comments,
//         ];
//     }

//     private function formatBoardPayload(WorkspaceBoard $board): array
//     {
//         $board->load([
//             'lists' => fn($q) => $q->orderBy('position')->orderBy('id'),
//             'lists.cards' => fn($q) => $q->orderBy('position')->orderBy('id'),
//             'lists.cards.attachments.uploader:id,name,full_name',
//             'lists.cards.checklists',
//             'lists.cards.comments.user:id,name,full_name',
//         ]);

//         return [
//             'id'          => $board->id,
//             'name'        => $board->name,
//             'description' => $board->description ?? '',
//             'theme'       => $board->theme ?: 'trello-blue',
//             'is_starred'  => (bool) $board->is_starred,
//             'lists'       => $board->lists->map(fn($list) => [
//                 'id'       => $list->id,
//                 'board_id' => $list->board_id,
//                 'title'    => $list->title,
//                 'position' => (int) $list->position,
//                 'cards'    => $list->cards->map(fn($card) => $this->formatCard($card))->values()->all(),
//             ])->values()->all(),
//         ];
//     }

//     private function ensureDefaultBoard(?int $userId): WorkspaceBoard
//     {
//         $existing = WorkspaceBoard::orderByDesc('is_starred')->orderBy('id')->first();
//         if ($existing) {
//             return $existing;
//         }

//         return DB::transaction(function () use ($userId) {
//             $board = WorkspaceBoard::create([
//                 'name'        => 'PT BMP Accounting',
//                 'description' => 'Papan kerja & arsip dokumen akuntansi, rekening koran, KBD, dan memo internal.',
//                 'theme'       => 'trello-blue',
//                 'is_starred'  => true,
//                 'created_by'  => $userId,
//             ]);

//             $defaultLists = [
//                 'Resource',
//                 'Ongoing "Daily & Monthly"',
//                 'E-Statement',
//                 'To-Do (KBD)',
//                 'KBD Payment Complete (Bisa di print untuk di cek/acc)',
//                 'Done',
//                 'MEMO INTERNAL',
//             ];

//             foreach ($defaultLists as $idx => $title) {
//                 WorkspaceList::create([
//                     'board_id' => $board->id,
//                     'title'    => $title,
//                     'position' => $idx,
//                 ]);
//             }

//             return $board;
//         });
//     }

//     // ==================== BOARDS & PRESENCE ====================

//     // GET /api/web/workspace/boards?board_id=...
//     public function index(Request $request): JsonResponse
//     {
//         $user         = $request->user();
//         $userId       = $user?->id;
//         $defaultBoard = $this->ensureDefaultBoard($userId);

//         $boards = WorkspaceBoard::orderByDesc('is_starred')
//             ->orderBy('id')
//             ->get(['id', 'name', 'description', 'theme', 'is_starred']);

//         $requestedBoardId = (int) $request->query('board_id', 0);
//         $activeBoard = $requestedBoardId > 0
//             ? (WorkspaceBoard::find($requestedBoardId) ?? $defaultBoard)
//             : $defaultBoard;

//         // Catat kehadiran user yang sedang membuka board ini
//         $this->touchPresence($activeBoard->id, $userId, null);

//         $users = User::orderBy('name', 'asc')->get(['id', 'name', 'full_name', 'role']);

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'boards'      => $boards,
//                 'activeBoard' => $this->formatBoardPayload($activeBoard),
//                 'users'       => $users,
//                 'currentUser' => $user ? [
//                     'id'        => (int) $user->id,
//                     'name'      => $user->name,
//                     'full_name' => $user->full_name,
//                     'role'      => $user->role,
//                 ] : null,
//                 'onlineUsers' => $this->getOnlineUsers($activeBoard->id),
//                 'activities'  => $this->getBoardActivities($activeBoard->id),
//             ],
//         ]);
//     }

//     // POST /api/web/workspace/boards/{boardId}/presence (Heartbeat setiap ~15 detik)
//     public function heartbeat(Request $request, int $boardId): JsonResponse
//     {
//         $board = WorkspaceBoard::findOrFail($boardId);
//         $activeCardId = $request->input('active_card_id')
//             ? (int) $request->input('active_card_id')
//             : null;

//         $this->touchPresence($board->id, $request->user()?->id, $activeCardId);

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'onlineUsers' => $this->getOnlineUsers($board->id),
//                 'activities'  => $this->getBoardActivities($board->id, 50),
//             ],
//         ]);
//     }

//     // POST /api/web/workspace/boards/{boardId}/leave
//     public function leavePresence(Request $request, int $boardId): JsonResponse
//     {
//         if ($request->user()?->id) {
//             WorkspacePresence::where('board_id', $boardId)
//                 ->where('user_id', $request->user()->id)
//                 ->delete();
//         }
//         return response()->json(['status' => 'success']);
//     }

//     // GET /api/web/workspace/boards/{boardId}/activities
//     public function activities(int $boardId): JsonResponse
//     {
//         WorkspaceBoard::findOrFail($boardId);

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'activities' => $this->getBoardActivities($boardId, 100),
//             ],
//         ]);
//     }

//     // POST /api/web/workspace/boards
//     public function storeBoard(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'name'        => 'required|string|max:150',
//             'description' => 'nullable|string|max:500',
//             'theme'       => 'nullable|string|max:40',
//             'with_preset' => 'nullable|boolean',
//         ]);

//         $board = DB::transaction(function () use ($validated, $request) {
//             $b = WorkspaceBoard::create([
//                 'name'        => trim($validated['name']),
//                 'description' => $validated['description'] ?? '',
//                 'theme'       => $validated['theme'] ?? 'trello-blue',
//                 'is_starred'  => false,
//                 'created_by'  => $request->user()?->id,
//             ]);

//             $presetLists = !empty($validated['with_preset'])
//                 ? ['Resource', 'E-Statement', 'To-Do (KBD)', 'Done', 'MEMO INTERNAL']
//                 : ['To-Do', 'In Progress', 'Done'];

//             foreach ($presetLists as $idx => $title) {
//                 WorkspaceList::create([
//                     'board_id' => $b->id,
//                     'title'    => $title,
//                     'position' => $idx,
//                 ]);
//             }

//             $this->recordActivity(
//                 $b->id,
//                 $request->user()?->id,
//                 'CREATE_BOARD',
//                 'board',
//                 $b->name,
//                 "Membuat board baru \"{$b->name}\"",
//                 [['field' => 'name', 'label' => 'Nama Board', 'before' => null, 'after' => $b->name]]
//             );

//             return $b;
//         });

//         AuditLog::record('TAMBAH', 'Workspace', "Membuat board baru: {$board->name}");

//         return response()->json([
//             'status'  => 'success',
//             'message' => "Board \"{$board->name}\" berhasil dibuat.",
//             'data'    => $this->formatBoardPayload($board),
//         ], 201);
//     }

//     // PUT /api/web/workspace/boards/{id}
//     public function updateBoard(Request $request, int $id): JsonResponse
//     {
//         $board = WorkspaceBoard::findOrFail($id);

//         $validated = $request->validate([
//             'name'        => 'sometimes|required|string|max:150',
//             'description' => 'nullable|string|max:500',
//             'theme'       => 'sometimes|string|max:40',
//             'is_starred'  => 'sometimes|boolean',
//         ]);

//         $changes = [];
//         if (isset($validated['name']) && trim($validated['name']) !== $board->name) {
//             $changes[] = ['field' => 'name', 'label' => 'Nama Board', 'before' => $board->name, 'after' => trim($validated['name'])];
//         }
//         if (array_key_exists('theme', $validated) && $validated['theme'] !== $board->theme) {
//             $changes[] = ['field' => 'theme', 'label' => 'Tema Board', 'before' => $board->theme, 'after' => $validated['theme']];
//         }
//         if (array_key_exists('is_starred', $validated) && (bool) $validated['is_starred'] !== (bool) $board->is_starred) {
//             $changes[] = ['field' => 'is_starred', 'label' => 'Status Favorit', 'before' => $board->is_starred ? 'Favorit' : 'Biasa', 'after' => $validated['is_starred'] ? 'Favorit' : 'Biasa'];
//         }

//         $board->update($validated);

//         if (!empty($changes)) {
//             $this->recordActivity(
//                 $board->id,
//                 $request->user()?->id,
//                 'UPDATE_BOARD',
//                 'board',
//                 $board->name,
//                 "Memperbarui pengaturan board \"{$board->name}\"",
//                 $changes
//             );
//         }

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Pengaturan board berhasil diperbarui.',
//             'data'    => $this->formatBoardPayload($board),
//         ]);
//     }

//     // DELETE /api/web/workspace/boards/{id}
//     public function destroyBoard(int $id): JsonResponse
//     {
//         if (WorkspaceBoard::count() <= 1) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Minimal harus ada 1 board aktif di Workspace.',
//             ], 422);
//         }

//         $board = WorkspaceBoard::with('cards.attachments')->findOrFail($id);
//         $name  = $board->name;

//         foreach ($board->cards as $card) {
//             foreach ($card->attachments as $att) {
//                 if (($att->attachment_type ?: 'file') === 'file') {
//                     try {
//                         Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//                     } catch (\Throwable $e) {
//                     }
//                 }
//             }
//         }

//         $board->delete();
//         AuditLog::record('HAPUS', 'Workspace', "Menghapus board: {$name}");

//         return response()->json([
//             'status'  => 'success',
//             'message' => "Board \"{$name}\" berhasil dihapus.",
//         ]);
//     }

//     // ==================== LISTS (KOLOM) ====================

//     // POST /api/web/workspace/boards/{boardId}/lists
//     public function storeList(Request $request, int $boardId): JsonResponse
//     {
//         $board = WorkspaceBoard::findOrFail($boardId);
//         $validated = $request->validate([
//             'title' => 'required|string|max:180',
//         ]);

//         $maxPos = (int) WorkspaceList::where('board_id', $board->id)->max('position');
//         $count  = WorkspaceList::where('board_id', $board->id)->count();

//         $list = WorkspaceList::create([
//             'board_id' => $board->id,
//             'title'    => trim($validated['title']),
//             'position' => $count > 0 ? $maxPos + 1 : 0,
//         ]);

//         $this->recordActivity(
//             $board->id,
//             $request->user()?->id,
//             'CREATE_LIST',
//             'list',
//             $list->title,
//             "Menambahkan kolom baru \"{$list->title}\"",
//             [['field' => 'title', 'label' => 'Nama Kolom', 'before' => null, 'after' => $list->title]],
//             $list->id
//         );

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Kolom baru berhasil ditambahkan.',
//             'data'    => [
//                 'id'       => $list->id,
//                 'board_id' => $list->board_id,
//                 'title'    => $list->title,
//                 'position' => (int) $list->position,
//                 'cards'    => [],
//             ],
//         ], 201);
//     }

//     // PUT /api/web/workspace/lists/{id}
//     public function updateList(Request $request, int $id): JsonResponse
//     {
//         $list = WorkspaceList::findOrFail($id);
//         $validated = $request->validate([
//             'title' => 'required|string|max:180',
//         ]);

//         $oldTitle = $list->title;
//         $newTitle = trim($validated['title']);
//         $list->update(['title' => $newTitle]);

//         if ($oldTitle !== $newTitle) {
//             $this->recordActivity(
//                 $list->board_id,
//                 $request->user()?->id,
//                 'RENAME_LIST',
//                 'list',
//                 $newTitle,
//                 "Mengubah nama kolom \"{$oldTitle}\" menjadi \"{$newTitle}\"",
//                 [['field' => 'title', 'label' => 'Nama Kolom', 'before' => $oldTitle, 'after' => $newTitle]],
//                 $list->id
//             );
//         }

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Nama kolom diperbarui.',
//             'data'    => $list,
//         ]);
//     }

//     // POST /api/web/workspace/lists/reorder
//     public function reorderLists(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'board_id'   => 'required|exists:workspace_boards,id',
//             'list_ids'   => 'required|array|min:1',
//             'list_ids.*' => 'integer|exists:workspace_lists,id',
//         ]);

//         $beforeOrder = WorkspaceList::where('board_id', $validated['board_id'])
//             ->orderBy('position')
//             ->orderBy('id')
//             ->pluck('title')
//             ->all();

//         DB::transaction(function () use ($validated) {
//             foreach ($validated['list_ids'] as $pos => $listId) {
//                 WorkspaceList::where('id', $listId)
//                     ->where('board_id', $validated['board_id'])
//                     ->update(['position' => $pos]);
//             }
//         });

//         $afterOrder = WorkspaceList::where('board_id', $validated['board_id'])
//             ->orderBy('position')
//             ->orderBy('id')
//             ->pluck('title')
//             ->all();

//         if ($beforeOrder !== $afterOrder) {
//             $this->recordActivity(
//                 (int) $validated['board_id'],
//                 $request->user()?->id,
//                 'REORDER_LIST',
//                 'list',
//                 'Urutan Kolom',
//                 'Mengubah posisi urutan kolom pada board',
//                 [[
//                     'field'  => 'order',
//                     'label'  => 'Urutan Kolom',
//                     'before' => implode(' → ', $beforeOrder),
//                     'after'  => implode(' → ', $afterOrder),
//                 ]]
//             );
//         }

//         return response()->json(['status' => 'success']);
//     }

//     // DELETE /api/web/workspace/lists/{id}
//     public function destroyList(Request $request, int $id): JsonResponse
//     {
//         $list      = WorkspaceList::with('cards.attachments')->findOrFail($id);
//         $boardId   = $list->board_id;
//         $listTitle = $list->title;
//         $cardCount = $list->cards->count();

//         foreach ($list->cards as $card) {
//             foreach ($card->attachments as $att) {
//                 if (($att->attachment_type ?: 'file') === 'file') {
//                     try {
//                         Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//                     } catch (\Throwable $e) {
//                     }
//                 }
//             }
//         }

//         $list->delete();

//         $this->recordActivity(
//             $boardId,
//             $request->user()?->id,
//             'DELETE_LIST',
//             'list',
//             $listTitle,
//             "Menghapus kolom \"{$listTitle}\" ({$cardCount} kartu)",
//             [['field' => 'list', 'label' => 'Kolom Dihapus', 'before' => "{$listTitle} ({$cardCount} kartu)", 'after' => null]]
//         );

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Kolom dan seluruh kartunya berhasil dihapus.',
//         ]);
//     }

//     // ==================== CARDS (MENERIMA TEKS, LINK/URL APAPUN, & SEMUA FORMAT FILE *.*) ====================

//     // POST /api/web/workspace/lists/{listId}/cards
//     public function storeCard(Request $request, int $listId): JsonResponse
//     {
//         $list = WorkspaceList::findOrFail($listId);

//         $validated = $request->validate([
//             'title'          => 'nullable|string|max:255',
//             'description'    => 'nullable|string',
//             'reference_code' => 'nullable|string|max:100',
//             'due_date'       => 'nullable|date',
//             'labels'         => 'nullable|array',
//             'assignee_ids'   => 'nullable|array',
//             'link_url'       => 'nullable|string|max:2000',
//             'link_title'     => 'nullable|string|max:255',
//             'files'          => 'nullable|array',
//             'files.*'        => 'file|max:51200', // Semua tipe/ekstensi file (*.*) diterima hingga 50MB
//         ]);

//         $rawTitle = trim((string) ($validated['title'] ?? ''));
//         $rawLink  = trim((string) ($validated['link_url'] ?? ''));
//         $uploadedFiles = $request->file('files') ?? [];

//         // Jika user menempelkan URL langsung di kolom judul, jadikan juga lampiran link otomatis
//         if ($rawLink === '' && $this->isLikelyUrl($rawTitle)) {
//             $rawLink = $rawTitle;
//         }

//         // Fallback judul jika user hanya mengunggah file atau menempelkan link
//         if ($rawTitle === '') {
//             if ($rawLink !== '') {
//                 $normUrl  = $this->normalizeUrl($rawLink);
//                 $rawTitle = trim((string) ($validated['link_title'] ?? '')) ?: $this->deriveLinkLabel($normUrl);
//             } elseif (!empty($uploadedFiles)) {
//                 $rawTitle = $uploadedFiles[0]->getClientOriginalName();
//             } else {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Masukkan judul kartu, tautan/URL, atau lampirkan minimal 1 file.',
//                 ], 422);
//             }
//         }

//         $disk = $this->resolveDisk();

//         DB::beginTransaction();
//         try {
//             $count  = WorkspaceCard::where('list_id', $list->id)->count();
//             $maxPos = (int) WorkspaceCard::where('list_id', $list->id)->max('position');

//             $card = WorkspaceCard::create([
//                 'board_id'       => $list->board_id,
//                 'list_id'        => $list->id,
//                 'title'          => Str::limit($rawTitle, 250, ''),
//                 'description'    => $validated['description'] ?? '',
//                 'reference_code' => $validated['reference_code'] ?? null,
//                 'due_date'       => $validated['due_date'] ?? null,
//                 'labels'         => $validated['labels'] ?? [],
//                 'assignee_ids'   => $validated['assignee_ids'] ?? [],
//                 'position'       => $count > 0 ? $maxPos + 1 : 0,
//                 'created_by'     => $request->user()?->id,
//             ]);

//             $activityChanges = [
//                 ['field' => 'list', 'label' => 'Kolom', 'before' => null, 'after' => $list->title],
//                 ['field' => 'title', 'label' => 'Judul Kartu', 'before' => null, 'after' => $card->title],
//             ];

//             // Simpan lampiran Link / URL jika ada
//             if ($rawLink !== '') {
//                 $normalizedUrl = $this->normalizeUrl($rawLink);
//                 $linkLabel     = trim((string) ($validated['link_title'] ?? '')) ?: $this->deriveLinkLabel($normalizedUrl);

//                 WorkspaceAttachment::create([
//                     'card_id'         => $card->id,
//                     'attachment_type' => 'link',
//                     'file_name'       => $linkLabel,
//                     'file_path'       => $normalizedUrl,
//                     'disk'            => 'url',
//                     'mime_type'       => 'text/uri-list',
//                     'file_size'       => 0,
//                     'is_image'        => false,
//                     'uploaded_by'     => $request->user()?->id,
//                 ]);

//                 $activityChanges[] = ['field' => 'link', 'label' => 'Tautan / URL', 'before' => null, 'after' => "{$linkLabel} ({$normalizedUrl})"];
//             }

//             // Simpan semua file lampiran (segala format *.*) jika ada
//             $uploadedNames = [];
//             foreach ($uploadedFiles as $file) {
//                 $origName = $file->getClientOriginalName();
//                 $mime     = $file->getClientMimeType() ?: 'application/octet-stream';
//                 $size     = (int) $file->getSize();
//                 $isImage  = str_starts_with(strtolower($mime), 'image/');
//                 $path     = $this->saveUploadedFile($file, $disk);

//                 $att = WorkspaceAttachment::create([
//                     'card_id'         => $card->id,
//                     'attachment_type' => 'file',
//                     'file_name'       => $origName,
//                     'file_path'       => $path,
//                     'disk'            => $disk,
//                     'mime_type'       => $mime,
//                     'file_size'       => $size,
//                     'is_image'        => $isImage,
//                     'uploaded_by'     => $request->user()?->id,
//                 ]);

//                 if ($isImage && !$card->cover_attachment_id) {
//                     $card->update(['cover_attachment_id' => $att->id]);
//                 }

//                 $uploadedNames[] = $origName;
//             }

//             if (!empty($uploadedNames)) {
//                 $activityChanges[] = ['field' => 'files', 'label' => 'File Diunggah', 'before' => null, 'after' => implode(', ', $uploadedNames)];
//             }

//             WorkspaceComment::create([
//                 'card_id'   => $card->id,
//                 'user_id'   => $request->user()?->id,
//                 'body'      => "Menambahkan kartu ini ke kolom \"{$list->title}\".",
//                 'is_system' => true,
//             ]);

//             $this->recordActivity(
//                 $list->board_id,
//                 $request->user()?->id,
//                 'CREATE_CARD',
//                 'card',
//                 $card->title,
//                 "Menambahkan kartu \"{$card->title}\" ke kolom \"{$list->title}\"",
//                 $activityChanges,
//                 $list->id,
//                 $card->id
//             );

//             DB::commit();

//             $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kartu berhasil ditambahkan.',
//                 'data'    => $this->formatCard($card),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menambahkan kartu: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/workspace/cards/{id}
//     public function updateCard(Request $request, int $id): JsonResponse
//     {
//         $card = WorkspaceCard::findOrFail($id);

//         $validated = $request->validate([
//             'title'               => 'sometimes|required|string|max:255',
//             'description'         => 'nullable|string',
//             'reference_code'      => 'nullable|string|max:100',
//             'labels'              => 'nullable|array',
//             'assignee_ids'        => 'nullable|array',
//             'assignee_ids.*'      => 'integer',
//             'due_date'            => 'nullable|date',
//             'is_completed'        => 'sometimes|boolean',
//             'cover_attachment_id' => 'nullable|integer',
//         ]);

//         // Deteksi perubahan per field untuk Activity Log ala Google Docs
//         $changes = [];
//         $summaryParts = [];

//         if (isset($validated['title']) && trim($validated['title']) !== $card->title) {
//             $changes[] = ['field' => 'title', 'label' => 'Judul Kartu', 'before' => $card->title, 'after' => trim($validated['title'])];
//             $summaryParts[] = 'judul';
//         }
//         if (array_key_exists('description', $validated) && (string) ($validated['description'] ?? '') !== (string) ($card->description ?? '')) {
//             $changes[] = [
//                 'field'  => 'description',
//                 'label'  => 'Deskripsi & Catatan',
//                 'before' => ($card->description ?? '') !== '' ? Str::limit($card->description, 160) : '(kosong)',
//                 'after'  => ($validated['description'] ?? '') !== '' ? Str::limit($validated['description'], 160) : '(kosong)',
//             ];
//             $summaryParts[] = 'deskripsi';
//         }
//         if (array_key_exists('reference_code', $validated) && (string) ($validated['reference_code'] ?? '') !== (string) ($card->reference_code ?? '')) {
//             $changes[] = [
//                 'field'  => 'reference_code',
//                 'label'  => 'Nomor Referensi ERP',
//                 'before' => $card->reference_code ?: '(kosong)',
//                 'after'  => $validated['reference_code'] ?: '(kosong)',
//             ];
//             $summaryParts[] = 'nomor referensi';
//         }
//         if (array_key_exists('due_date', $validated) && (string) ($validated['due_date'] ?? '') !== (string) ($card->due_date ?? '')) {
//             $changes[] = [
//                 'field'  => 'due_date',
//                 'label'  => 'Tenggat Waktu',
//                 'before' => $card->due_date ?: '(tidak ada)',
//                 'after'  => $validated['due_date'] ?: '(dihapus)',
//             ];
//             $summaryParts[] = 'tenggat waktu';
//         }
//         if (array_key_exists('is_completed', $validated) && (bool) $validated['is_completed'] !== (bool) $card->is_completed) {
//             $changes[] = [
//                 'field'  => 'is_completed',
//                 'label'  => 'Status Selesai',
//                 'before' => $card->is_completed ? 'Selesai' : 'Belum Selesai',
//                 'after'  => $validated['is_completed'] ? 'Selesai' : 'Belum Selesai',
//             ];
//             $summaryParts[] = 'status selesai';
//         }
//         if (array_key_exists('labels', $validated)) {
//             $oldLabels = is_array($card->labels) ? $card->labels : [];
//             $newLabels = is_array($validated['labels']) ? $validated['labels'] : [];
//             if ($oldLabels != $newLabels) {
//                 $changes[] = [
//                     'field'  => 'labels',
//                     'label'  => 'Label Kategori',
//                     'before' => !empty($oldLabels) ? implode(', ', $oldLabels) : '(kosong)',
//                     'after'  => !empty($newLabels) ? implode(', ', $newLabels) : '(kosong)',
//                 ];
//                 $summaryParts[] = 'label';
//             }
//         }
//         if (array_key_exists('assignee_ids', $validated)) {
//             $oldIds = is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [];
//             $newIds = is_array($validated['assignee_ids']) ? array_map('intval', $validated['assignee_ids']) : [];
//             if ($oldIds != $newIds) {
//                 $allIds = array_unique(array_merge($oldIds, $newIds));
//                 $names  = !empty($allIds)
//                     ? User::whereIn('id', $allIds)->get(['id', 'name', 'full_name'])->mapWithKeys(fn($u) => [$u->id => $u->full_name ?: $u->name])->all()
//                     : [];
//                 $oldNames = array_map(fn($uid) => $names[$uid] ?? "User #{$uid}", $oldIds);
//                 $newNames = array_map(fn($uid) => $names[$uid] ?? "User #{$uid}", $newIds);
//                 $changes[] = [
//                     'field'  => 'assignee_ids',
//                     'label'  => 'PIC / Anggota',
//                     'before' => !empty($oldNames) ? implode(', ', $oldNames) : '(kosong)',
//                     'after'  => !empty($newNames) ? implode(', ', $newNames) : '(kosong)',
//                 ];
//                 $summaryParts[] = 'anggota PIC';
//             }
//         }
//         if (array_key_exists('cover_attachment_id', $validated) && (int) ($validated['cover_attachment_id'] ?? 0) !== (int) ($card->cover_attachment_id ?? 0)) {
//             $changes[] = [
//                 'field'  => 'cover_attachment_id',
//                 'label'  => 'Cover Kartu',
//                 'before' => $card->cover_attachment_id ? 'Ada Cover' : 'Tanpa Cover',
//                 'after'  => $validated['cover_attachment_id'] ? 'Cover Diperbarui' : 'Cover Dihapus',
//             ];
//             $summaryParts[] = 'cover kartu';
//         }

//         $card->update($validated);

//         if (!empty($changes)) {
//             $changedList = implode(', ', array_unique($summaryParts));
//             $this->recordActivity(
//                 $card->board_id,
//                 $request->user()?->id,
//                 'UPDATE_CARD',
//                 'card',
//                 $card->title,
//                 "Mengubah {$changedList} pada kartu \"{$card->title}\"",
//                 $changes,
//                 $card->list_id,
//                 $card->id
//             );
//         }

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Perubahan kartu tersimpan.',
//             'data'    => $this->formatCard($card),
//         ]);
//     }

//     // POST /api/web/workspace/cards/{id}/move
//     public function moveCard(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'target_list_id'  => 'required|exists:workspace_lists,id',
//             'target_position' => 'required|integer|min:0',
//         ]);

//         $card       = WorkspaceCard::findOrFail($id);
//         $oldListId  = (int) $card->list_id;
//         $oldPos     = (int) $card->position;
//         $newListId  = (int) $validated['target_list_id'];
//         $targetPos  = (int) $validated['target_position'];
//         $targetList = WorkspaceList::findOrFail($newListId);

//         DB::transaction(function () use ($card, $oldListId, $oldPos, $newListId, $targetPos, $targetList, $request) {
//             if ($oldListId === $newListId) {
//                 $siblings = WorkspaceCard::where('list_id', $newListId)
//                     ->where('id', '!=', $card->id)
//                     ->orderBy('position')
//                     ->orderBy('id')
//                     ->get();

//                 $ordered   = $siblings->values()->all();
//                 $insertIdx = min($targetPos, count($ordered));
//                 array_splice($ordered, $insertIdx, 0, [$card]);

//                 foreach ($ordered as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
//                 }

//                 if ($oldPos !== $insertIdx) {
//                     $this->recordActivity(
//                         $targetList->board_id,
//                         $request->user()?->id,
//                         'MOVE_CARD',
//                         'card',
//                         $card->title,
//                         "Mengubah urutan kartu \"{$card->title}\" di kolom \"{$targetList->title}\"",
//                         [[
//                             'field'  => 'position',
//                             'label'  => "Posisi di \"{$targetList->title}\"",
//                             'before' => 'Urutan #' . ($oldPos + 1),
//                             'after'  => 'Urutan #' . ($insertIdx + 1),
//                         ]],
//                         $newListId,
//                         $card->id
//                     );
//                 }
//             } else {
//                 $oldList = WorkspaceList::find($oldListId);

//                 $oldSiblings = WorkspaceCard::where('list_id', $oldListId)
//                     ->where('id', '!=', $card->id)
//                     ->orderBy('position')
//                     ->orderBy('id')
//                     ->get();
//                 foreach ($oldSiblings as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
//                 }

//                 $newSiblings = WorkspaceCard::where('list_id', $newListId)
//                     ->orderBy('position')
//                     ->orderBy('id')
//                     ->get();

//                 $ordered   = $newSiblings->values()->all();
//                 $insertIdx = min($targetPos, count($ordered));
//                 array_splice($ordered, $insertIdx, 0, [$card]);

//                 foreach ($ordered as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update([
//                         'list_id'  => $newListId,
//                         'board_id' => $targetList->board_id,
//                         'position' => $idx,
//                     ]);
//                 }

//                 $fromName = $oldList ? $oldList->title : 'kolom lain';
//                 WorkspaceComment::create([
//                     'card_id'   => $card->id,
//                     'user_id'   => $request->user()?->id,
//                     'body'      => "Memindahkan kartu dari \"{$fromName}\" ke \"{$targetList->title}\".",
//                     'is_system' => true,
//                 ]);

//                 $this->recordActivity(
//                     $targetList->board_id,
//                     $request->user()?->id,
//                     'MOVE_CARD',
//                     'card',
//                     $card->title,
//                     "Memindahkan kartu \"{$card->title}\" dari \"{$fromName}\" ke \"{$targetList->title}\"",
//                     [['field' => 'list_id', 'label' => 'Perpindahan Kolom', 'before' => $fromName, 'after' => $targetList->title]],
//                     $newListId,
//                     $card->id
//                 );
//             }
//         });

//         $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ]);
//     }

//     // DELETE /api/web/workspace/cards/{id}
//     public function destroyCard(Request $request, int $id): JsonResponse
//     {
//         $card      = WorkspaceCard::with(['attachments', 'list:id,title'])->findOrFail($id);
//         $boardId   = $card->board_id;
//         $listTitle = $card->list?->title ?? '-';
//         $cardTitle = $card->title;

//         foreach ($card->attachments as $att) {
//             if (($att->attachment_type ?: 'file') === 'file') {
//                 try {
//                     Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//                 } catch (\Throwable $e) {
//                 }
//             }
//         }

//         $card->delete();

//         $this->recordActivity(
//             $boardId,
//             $request->user()?->id,
//             'DELETE_CARD',
//             'card',
//             $cardTitle,
//             "Menghapus kartu \"{$cardTitle}\" dari kolom \"{$listTitle}\"",
//             [['field' => 'card', 'label' => 'Kartu Dihapus', 'before' => "{$cardTitle} (Kolom: {$listTitle})", 'after' => null]]
//         );

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Kartu berhasil dihapus.',
//         ]);
//     }

//     // ==================== ATTACHMENTS (SEMUA JENIS FILE *.* & LINK/URL APAPUN) ====================

//     // POST /api/web/workspace/cards/{cardId}/attachments
//     public function uploadAttachment(Request $request, int $cardId): JsonResponse
//     {
//         $card = WorkspaceCard::findOrFail($cardId);

//         // Terima SEMUA format file (*.*) tanpa batasan mimes — batas ukuran 50MB per file
//         $request->validate([
//             'files'   => 'required|array|min:1',
//             'files.*' => 'required|file|max:51200',
//         ]);

//         $disk    = $this->resolveDisk();
//         $created = [];

//         DB::beginTransaction();
//         try {
//             foreach ($request->file('files') as $file) {
//                 $origName = $file->getClientOriginalName();
//                 $mime     = $file->getClientMimeType() ?: 'application/octet-stream';
//                 $size     = (int) $file->getSize();
//                 $isImage  = str_starts_with(strtolower($mime), 'image/');
//                 $path     = $this->saveUploadedFile($file, $disk);

//                 $att = WorkspaceAttachment::create([
//                     'card_id'         => $card->id,
//                     'attachment_type' => 'file',
//                     'file_name'       => $origName,
//                     'file_path'       => $path,
//                     'disk'            => $disk,
//                     'mime_type'       => $mime,
//                     'file_size'       => $size,
//                     'is_image'        => $isImage,
//                     'uploaded_by'     => $request->user()?->id,
//                 ]);

//                 if ($isImage && !$card->cover_attachment_id) {
//                     $card->update(['cover_attachment_id' => $att->id]);
//                 }

//                 $created[] = $att->file_name;
//             }

//             $fileListText = implode(', ', $created);

//             WorkspaceComment::create([
//                 'card_id'   => $card->id,
//                 'user_id'   => $request->user()?->id,
//                 'body'      => 'Mengunggah lampiran: ' . $fileListText,
//                 'is_system' => true,
//             ]);

//             $this->recordActivity(
//                 $card->board_id,
//                 $request->user()?->id,
//                 'UPLOAD_FILE',
//                 'attachment',
//                 $card->title,
//                 "Mengunggah " . count($created) . " file ke kartu \"{$card->title}\"",
//                 [['field' => 'attachments', 'label' => 'File Diunggah', 'before' => null, 'after' => $fileListText]],
//                 $card->list_id,
//                 $card->id
//             );

//             DB::commit();

//             $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => count($created) . ' file berhasil diunggah.',
//                 'data'    => $this->formatCard($card),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mengunggah file: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/workspace/cards/{cardId}/links (Tambah Link Docs, Slides, Sheets, Drive, URL apapun)
//     public function storeLinkAttachment(Request $request, int $cardId): JsonResponse
//     {
//         $card = WorkspaceCard::findOrFail($cardId);

//         $validated = $request->validate([
//             'url'   => 'required|string|max:2000',
//             'title' => 'nullable|string|max:255',
//         ]);

//         $url = $this->normalizeUrl($validated['url']);
//         if (!filter_var($url, FILTER_VALIDATE_URL)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Format tautan / URL tidak valid.',
//             ], 422);
//         }

//         $label = trim((string) ($validated['title'] ?? '')) ?: $this->deriveLinkLabel($url);

//         DB::beginTransaction();
//         try {
//             WorkspaceAttachment::create([
//                 'card_id'         => $card->id,
//                 'attachment_type' => 'link',
//                 'file_name'       => $label,
//                 'file_path'       => $url,
//                 'disk'            => 'url',
//                 'mime_type'       => 'text/uri-list',
//                 'file_size'       => 0,
//                 'is_image'        => false,
//                 'uploaded_by'     => $request->user()?->id,
//             ]);

//             WorkspaceComment::create([
//                 'card_id'   => $card->id,
//                 'user_id'   => $request->user()?->id,
//                 'body'      => "Menambahkan tautan: {$label} ({$url})",
//                 'is_system' => true,
//             ]);

//             $this->recordActivity(
//                 $card->board_id,
//                 $request->user()?->id,
//                 'ADD_LINK',
//                 'attachment',
//                 $card->title,
//                 "Menambahkan tautan \"{$label}\" ke kartu \"{$card->title}\"",
//                 [['field' => 'link', 'label' => 'Tautan / URL', 'before' => null, 'after' => "{$label} ({$url})"]],
//                 $card->list_id,
//                 $card->id
//             );

//             DB::commit();

//             $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Tautan berhasil ditambahkan.',
//                 'data'    => $this->formatCard($card),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menambahkan tautan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/workspace/attachments/{id}
//     public function destroyAttachment(Request $request, int $id): JsonResponse
//     {
//         $att     = WorkspaceAttachment::findOrFail($id);
//         $card    = WorkspaceCard::findOrFail($att->card_id);
//         $attName = $att->file_name;
//         $isLink  = ($att->attachment_type ?: 'file') === 'link';

//         if (!$isLink) {
//             try {
//                 Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//             } catch (\Throwable $e) {
//             }
//         }

//         $wasCover = ((int) $card->cover_attachment_id === (int) $att->id);
//         $att->delete();

//         if ($wasCover) {
//             $nextImg = WorkspaceAttachment::where('card_id', $card->id)
//                 ->where('is_image', true)
//                 ->orderByDesc('id')
//                 ->first();
//             $card->update(['cover_attachment_id' => $nextImg?->id]);
//         }

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'DELETE_ATTACHMENT',
//             'attachment',
//             $card->title,
//             "Menghapus " . ($isLink ? 'tautan' : 'file') . " \"{$attName}\" dari kartu \"{$card->title}\"",
//             [['field' => 'attachments', 'label' => $isLink ? 'Tautan Dihapus' : 'File Dihapus', 'before' => $attName, 'after' => null]],
//             $card->list_id,
//             $card->id
//         );

//         $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Lampiran berhasil dihapus.',
//             'data'    => $this->formatCard($card),
//         ]);
//     }

//     // ==================== CHECKLISTS ====================

//     // POST /api/web/workspace/cards/{cardId}/checklists
//     public function storeChecklist(Request $request, int $cardId): JsonResponse
//     {
//         $card = WorkspaceCard::findOrFail($cardId);
//         $validated = $request->validate([
//             'title' => 'required|string|max:255',
//         ]);

//         $maxPos = (int) WorkspaceChecklist::where('card_id', $card->id)->max('position');
//         $count  = WorkspaceChecklist::where('card_id', $card->id)->count();
//         $title  = trim($validated['title']);

//         WorkspaceChecklist::create([
//             'card_id'  => $card->id,
//             'title'    => $title,
//             'is_done'  => false,
//             'position' => $count > 0 ? $maxPos + 1 : 0,
//         ]);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'ADD_CHECKLIST',
//             'checklist',
//             $card->title,
//             "Menambahkan checklist \"{$title}\" pada kartu \"{$card->title}\"",
//             [['field' => 'checklist', 'label' => 'Item Checklist', 'before' => null, 'after' => $title]],
//             $card->list_id,
//             $card->id
//         );

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ], 201);
//     }

//     // PUT /api/web/workspace/checklists/{id}
//     public function updateChecklist(Request $request, int $id): JsonResponse
//     {
//         $item = WorkspaceChecklist::findOrFail($id);
//         $validated = $request->validate([
//             'title'   => 'sometimes|required|string|max:255',
//             'is_done' => 'sometimes|boolean',
//         ]);

//         $oldDone = (bool) $item->is_done;
//         $item->update($validated);

//         $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($item->card_id);

//         if (array_key_exists('is_done', $validated) && (bool) $validated['is_done'] !== $oldDone) {
//             $this->recordActivity(
//                 $card->board_id,
//                 $request->user()?->id,
//                 'UPDATE_CHECKLIST',
//                 'checklist',
//                 $card->title,
//                 ($validated['is_done'] ? 'Mencentang' : 'Membatalkan centang') . " checklist \"{$item->title}\" di kartu \"{$card->title}\"",
//                 [[
//                     'field'  => 'checklist',
//                     'label'  => "Checklist: {$item->title}",
//                     'before' => $oldDone ? 'Selesai' : 'Belum Selesai',
//                     'after'  => $validated['is_done'] ? 'Selesai' : 'Belum Selesai',
//                 ]],
//                 $card->list_id,
//                 $card->id
//             );
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ]);
//     }

//     // DELETE /api/web/workspace/checklists/{id}
//     public function destroyChecklist(Request $request, int $id): JsonResponse
//     {
//         $item   = WorkspaceChecklist::findOrFail($id);
//         $cardId = $item->card_id;
//         $title  = $item->title;
//         $item->delete();

//         $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($cardId);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'DELETE_CHECKLIST',
//             'checklist',
//             $card->title,
//             "Menghapus checklist \"{$title}\" dari kartu \"{$card->title}\"",
//             [['field' => 'checklist', 'label' => 'Checklist Dihapus', 'before' => $title, 'after' => null]],
//             $card->list_id,
//             $card->id
//         );

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ]);
//     }

//     // ==================== COMMENTS ====================

//     // POST /api/web/workspace/cards/{cardId}/comments
//     public function storeComment(Request $request, int $cardId): JsonResponse
//     {
//         $card = WorkspaceCard::findOrFail($cardId);
//         $validated = $request->validate([
//             'body' => 'required|string|max:2000',
//         ]);

//         $body = trim($validated['body']);

//         WorkspaceComment::create([
//             'card_id'   => $card->id,
//             'user_id'   => $request->user()?->id,
//             'body'      => $body,
//             'is_system' => false,
//         ]);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'ADD_COMMENT',
//             'comment',
//             $card->title,
//             "Menulis komentar pada kartu \"{$card->title}\"",
//             [['field' => 'comment', 'label' => 'Isi Komentar', 'before' => null, 'after' => Str::limit($body, 200)]],
//             $card->list_id,
//             $card->id
//         );

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ], 201);
//     }

//     // DELETE /api/web/workspace/comments/{id}
//     public function destroyComment(Request $request, int $id): JsonResponse
//     {
//         $comment = WorkspaceComment::findOrFail($id);
//         $cardId  = $comment->card_id;
//         $body    = $comment->body;
//         $comment->delete();

//         $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($cardId);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'DELETE_COMMENT',
//             'comment',
//             $card->title,
//             "Menghapus komentar pada kartu \"{$card->title}\"",
//             [['field' => 'comment', 'label' => 'Komentar Dihapus', 'before' => Str::limit($body, 160), 'after' => null]],
//             $card->list_id,
//             $card->id
//         );

//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->formatCard($card),
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\AuditLog;
// use App\Models\CompanySetting;
// use App\Models\User;
// use App\Models\WorkspaceActivity;
// use App\Models\WorkspaceAttachment;
// use App\Models\WorkspaceBoard;
// use App\Models\WorkspaceCard;
// use App\Models\WorkspaceChecklist;
// use App\Models\WorkspaceComment;
// use App\Models\WorkspaceList;
// use App\Models\WorkspacePresence;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Http\UploadedFile;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Schema;
// use Illuminate\Support\Facades\Storage;
// use Illuminate\Support\Str;

// class WorkspaceController extends Controller
// {
//     private const MODULE_NAME = 'Workspace';

//     private const PRESENCE_TTL_SECONDS = 45;

//     private ?bool $hasListExtendedCols = null;

//     private ?bool $hasCardArchivedCol = null;

//     private function supportsListExtendedColumns(): bool
//     {
//         if ($this->hasListExtendedCols === null) {
//             $this->hasListExtendedCols = Schema::hasColumn('workspace_lists', 'is_pinned')
//                 && Schema::hasColumn('workspace_lists', 'is_archived')
//                 && Schema::hasColumn('workspace_lists', 'watcher_ids')
//                 && Schema::hasColumn('workspace_lists', 'automation_rules');
//         }

//         return $this->hasListExtendedCols;
//     }

//     private function supportsCardArchivedColumn(): bool
//     {
//         if ($this->hasCardArchivedCol === null) {
//             $this->hasCardArchivedCol = Schema::hasColumn('workspace_cards', 'is_archived');
//         }

//         return $this->hasCardArchivedCol;
//     }

//     private function applySortCardsInList(int $listId, string $sortBy): void
//     {
//         $query = WorkspaceCard::where('list_id', $listId);
//         if ($this->supportsCardArchivedColumn()) {
//             $query->where('is_archived', false);
//         }

//         switch ($sortBy) {
//             case 'newest':
//                 $query->orderByDesc('created_at')->orderByDesc('id');
//                 break;
//             case 'oldest':
//                 $query->orderBy('created_at')->orderBy('id');
//                 break;
//             case 'title_asc':
//                 $query->orderByRaw('LOWER(title) ASC')->orderBy('id');
//                 break;
//             case 'title_desc':
//                 $query->orderByRaw('LOWER(title) DESC')->orderBy('id');
//                 break;
//             case 'due_date':
//                 $query->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END ASC')
//                     ->orderBy('due_date', 'asc')
//                     ->orderBy('id', 'asc');
//                 break;
//             default:
//                 $query->orderBy('position')->orderBy('id');
//                 break;
//         }

//         $cards = $query->get(['id']);
//         foreach ($cards as $idx => $c) {
//             WorkspaceCard::where('id', $c->id)->update(['position' => $idx]);
//         }
//     }

//     /**
//      * Jalankan rule otomatisasi "when_card_added" saat kartu dibuat atau dipindahkan ke kolom ini.
//      */
//     private function runCardAddedAutomations(WorkspaceList $list, WorkspaceCard $card): void
//     {
//         if (! $this->supportsListExtendedColumns()) {
//             return;
//         }

//         $rules = is_array($list->automation_rules) ? $list->automation_rules : [];
//         if (empty($rules)) {
//             return;
//         }

//         $sortAfter = null;

//         foreach ($rules as $rule) {
//             if (($rule['enabled'] ?? true) === false) {
//                 continue;
//             }
//             if (($rule['trigger'] ?? '') !== 'when_card_added') {
//                 continue;
//             }

//             $actionType = (string) ($rule['action_type'] ?? '');
//             $actionValue = $rule['action_value'] ?? null;

//             if ($actionType === 'add_label' && is_string($actionValue) && $actionValue !== '') {
//                 $labels = is_array($card->labels) ? $card->labels : [];
//                 if (! in_array($actionValue, $labels, true)) {
//                     $labels[] = $actionValue;
//                     $card->update(['labels' => $labels]);
//                 }
//             } elseif ($actionType === 'assign_member' && is_numeric($actionValue)) {
//                 $assignees = is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [];
//                 $uid = (int) $actionValue;
//                 if (! in_array($uid, $assignees, true)) {
//                     $assignees[] = $uid;
//                     $card->update(['assignee_ids' => $assignees]);
//                 }
//             } elseif ($actionType === 'mark_complete') {
//                 $card->update(['is_completed' => true]);
//             } elseif ($actionType === 'sort_by' && is_string($actionValue) && $actionValue !== '') {
//                 $sortAfter = $actionValue;
//             }
//         }

//         if ($sortAfter !== null) {
//             $this->applySortCardsInList($list->id, $sortAfter);
//             $card->refresh();
//         }
//     }

//     private function workspacePermissions(): array
//     {
//         return [
//             'can_create' => CompanySetting::canAction('C', self::MODULE_NAME),
//             'can_read' => CompanySetting::canAction('R', self::MODULE_NAME),
//             'can_update' => CompanySetting::canAction('U', self::MODULE_NAME),
//             'can_delete' => CompanySetting::canAction('D', self::MODULE_NAME),
//         ];
//     }

//     private function denyUnless(array|string $actions, string $message): ?JsonResponse
//     {
//         foreach ((array) $actions as $action) {
//             if (CompanySetting::canAction($action, self::MODULE_NAME)) {
//                 return null;
//             }
//         }

//         return response()->json([
//             'status' => 'error',
//             'message' => $message,
//         ], 403);
//     }

//     private function resolveDisk(): string
//     {
//         $s3Bucket = config('filesystems.disks.s3.bucket');

//         return ! empty($s3Bucket) ? 's3' : 'public';
//     }

//     private function resolveFileUrl(string $disk, string $path): string
//     {
//         if ($disk === 'url' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
//             return $path;
//         }
//         try {
//             return Storage::disk($disk)->url($path);
//         } catch (\Throwable $e) {
//             return $path;
//         }
//     }

//     private function normalizeUrl(string $rawUrl): string
//     {
//         $url = trim($rawUrl);
//         if ($url === '') {
//             return '';
//         }
//         if (! preg_match('/^https?:\/\//i', $url)) {
//             $url = 'https://'.$url;
//         }

//         return $url;
//     }

//     private function isLikelyUrl(string $text): bool
//     {
//         $trimmed = trim($text);
//         if ($trimmed === '' || preg_match('/\s/', $trimmed)) {
//             return false;
//         }

//         return (bool) preg_match('/^(https?:\/\/|www\.|docs\.google\.com|drive\.google\.com|sheets\.google\.com|slides\.google\.com)/i', $trimmed);
//     }

//     private function deriveLinkLabel(string $url): string
//     {
//         $lower = strtolower($url);
//         if (str_contains($lower, 'docs.google.com/document')) {
//             return 'Google Docs';
//         }
//         if (str_contains($lower, 'docs.google.com/spreadsheets')) {
//             return 'Google Sheets';
//         }
//         if (str_contains($lower, 'docs.google.com/presentation')) {
//             return 'Google Slides';
//         }
//         if (str_contains($lower, 'drive.google.com')) {
//             return 'Google Drive';
//         }
//         $host = parse_url($url, PHP_URL_HOST);

//         return $host ? preg_replace('/^www\./i', '', $host) : Str::limit($url, 60);
//     }

//     private function saveUploadedFile(UploadedFile $file, string $disk): string
//     {
//         $ext = strtolower((string) $file->getClientOriginalExtension());
//         $safeExt = preg_replace('/[^a-z0-9]/', '', $ext);
//         $storedName = Str::uuid()->toString().($safeExt !== '' ? '.'.$safeExt : '');

//         if ($disk === 's3') {
//             return $file->storePubliclyAs('workspace_files', $storedName, 's3');
//         }

//         return $file->storeAs('workspace_files', $storedName, 'public');
//     }

//     private function recordActivity(
//         int $boardId,
//         ?int $userId,
//         string $action,
//         string $targetType,
//         ?string $targetTitle,
//         string $summary,
//         array $changes = [],
//         ?int $listId = null,
//         ?int $cardId = null
//     ): void {
//         WorkspaceActivity::create([
//             'board_id' => $boardId,
//             'list_id' => $listId,
//             'card_id' => $cardId,
//             'user_id' => $userId,
//             'action' => $action,
//             'target_type' => $targetType,
//             'target_title' => $targetTitle ? Str::limit($targetTitle, 250) : null,
//             'summary' => Str::limit($summary, 495),
//             'changes' => $changes,
//         ]);
//     }

//     private function touchPresence(int $boardId, ?int $userId, ?int $activeCardId = null): void
//     {
//         if (! $userId) {
//             return;
//         }
//         WorkspacePresence::updateOrCreate(
//             ['board_id' => $boardId, 'user_id' => $userId],
//             [
//                 'active_card_id' => $activeCardId,
//                 'last_seen_at' => now(),
//             ]
//         );
//     }

//     private function getOnlineUsers(int $boardId): array
//     {
//         $cutoff = now()->subSeconds(self::PRESENCE_TTL_SECONDS);

//         $presences = WorkspacePresence::with('user:id,name,full_name,role')
//             ->where('board_id', $boardId)
//             ->where('last_seen_at', '>=', $cutoff)
//             ->orderByDesc('last_seen_at')
//             ->get();

//         $cardIds = $presences->pluck('active_card_id')->filter()->unique()->all();
//         $cardTitles = ! empty($cardIds)
//             ? WorkspaceCard::whereIn('id', $cardIds)->pluck('title', 'id')->all()
//             : [];

//         return $presences
//             ->filter(fn ($p) => $p->user !== null)
//             ->map(fn ($p) => [
//                 'id' => (int) $p->user->id,
//                 'name' => $p->user->name,
//                 'full_name' => $p->user->full_name,
//                 'role' => $p->user->role,
//                 'active_card_id' => $p->active_card_id ? (int) $p->active_card_id : null,
//                 'active_card_title' => $p->active_card_id ? ($cardTitles[$p->active_card_id] ?? null) : null,
//                 'last_seen_at' => $p->last_seen_at?->toIso8601String(),
//             ])
//             ->values()
//             ->all();
//     }

//     private function getBoardActivities(int $boardId, int $limit = 80): array
//     {
//         $activities = WorkspaceActivity::with('user:id,name,full_name,role')
//             ->where('board_id', $boardId)
//             ->orderByDesc('id')
//             ->limit($limit)
//             ->get();

//         return $activities->map(fn ($act) => [
//             'id' => (int) $act->id,
//             'board_id' => (int) $act->board_id,
//             'list_id' => $act->list_id ? (int) $act->list_id : null,
//             'card_id' => $act->card_id ? (int) $act->card_id : null,
//             'user_id' => $act->user_id ? (int) $act->user_id : null,
//             'user_name' => $act->user?->full_name ?: ($act->user?->name ?? 'Sistem'),
//             'user_role' => $act->user?->role ?? 'Staff',
//             'action' => $act->action,
//             'target_type' => $act->target_type,
//             'target_title' => $act->target_title,
//             'summary' => $act->summary,
//             'changes' => is_array($act->changes) ? $act->changes : [],
//             'created_at' => $act->created_at?->toIso8601String(),
//         ])->values()->all();
//     }

//     private function formatAttachment(WorkspaceAttachment $att): array
//     {
//         $attType = $att->attachment_type ?: ($att->disk === 'url' ? 'link' : 'file');

//         return [
//             'id' => $att->id,
//             'card_id' => $att->card_id,
//             'attachment_type' => $attType,
//             'file_name' => $att->file_name,
//             'mime_type' => $att->mime_type,
//             'file_size' => (int) $att->file_size,
//             'is_image' => (bool) $att->is_image,
//             'url' => $attType === 'link'
//                 ? $att->file_path
//                 : $this->resolveFileUrl($att->disk ?: 'public', $att->file_path),
//             'uploaded_by' => $att->uploaded_by,
//             'uploader_name' => $att->uploader?->full_name ?: ($att->uploader?->name ?? 'User'),
//             'created_at' => $att->created_at?->toIso8601String(),
//         ];
//     }

//     private function formatCard(WorkspaceCard $card): array
//     {
//         $attachments = $card->attachments
//             ->map(fn ($a) => $this->formatAttachment($a))
//             ->values()
//             ->all();

//         $coverUrl = null;
//         if ($card->cover_attachment_id) {
//             $coverAtt = collect($attachments)->firstWhere('id', $card->cover_attachment_id);
//             if ($coverAtt && $coverAtt['is_image']) {
//                 $coverUrl = $coverAtt['url'];
//             }
//         }

//         $checklists = $card->checklists->map(fn ($ck) => [
//             'id' => $ck->id,
//             'card_id' => $ck->card_id,
//             'title' => $ck->title,
//             'is_done' => (bool) $ck->is_done,
//             'position' => (int) $ck->position,
//         ])->values()->all();

//         $comments = $card->comments->map(fn ($cm) => [
//             'id' => $cm->id,
//             'card_id' => $cm->card_id,
//             'user_id' => $cm->user_id,
//             'user_name' => $cm->user?->full_name ?: ($cm->user?->name ?? 'Sistem'),
//             'body' => $cm->body,
//             'is_system' => (bool) $cm->is_system,
//             'created_at' => $cm->created_at?->toIso8601String(),
//         ])->values()->all();

//         return [
//             'id' => $card->id,
//             'board_id' => $card->board_id,
//             'list_id' => $card->list_id,
//             'title' => $card->title,
//             'description' => $card->description ?? '',
//             'reference_code' => $card->reference_code ?? '',
//             'labels' => is_array($card->labels) ? $card->labels : [],
//             'assignee_ids' => is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [],
//             'due_date' => $card->due_date,
//             'is_completed' => (bool) $card->is_completed,
//             'cover_attachment_id' => $card->cover_attachment_id,
//             'cover_url' => $coverUrl,
//             'position' => (int) $card->position,
//             'created_by' => $card->created_by,
//             'created_at' => $card->created_at?->toIso8601String(),
//             'updated_at' => $card->updated_at?->toIso8601String(),
//             'attachments' => $attachments,
//             'checklists' => $checklists,
//             'comments' => $comments,
//         ];
//     }

//     // private function formatBoardPayload(WorkspaceBoard $board): array
//     // {
//     //     $board->load([
//     //         'lists' => fn($q) => $q->orderBy('position')->orderBy('id'),
//     //         'lists.cards' => fn($q) => $q->orderBy('position')->orderBy('id'),
//     //         'lists.cards.attachments.uploader:id,name,full_name',
//     //         'lists.cards.checklists',
//     //         'lists.cards.comments.user:id,name,full_name',
//     //     ]);

//     //     return [
//     //         'id'          => $board->id,
//     //         'name'        => $board->name,
//     //         'description' => $board->description ?? '',
//     //         'theme'       => $board->theme ?: 'trello-blue',
//     //         'is_starred'  => (bool) $board->is_starred,
//     //         'lists'       => $board->lists->map(fn($list) => [
//     //             'id'       => $list->id,
//     //             'board_id' => $list->board_id,
//     //             'title'    => $list->title,
//     //             'position' => (int) $list->position,
//     //             'cards'    => $list->cards->map(fn($card) => $this->formatCard($card))->values()->all(),
//     //         ])->values()->all(),
//     //     ];
//     // }

//     private function formatBoardPayload(WorkspaceBoard $board, ?int $currentUserId = null): array
//     {
//         $hasListExt = $this->supportsListExtendedColumns();
//         $hasCardArc = $this->supportsCardArchivedColumn();

//         $board->load([
//             'lists' => function ($q) use ($hasListExt) {
//                 if ($hasListExt) {
//                     $q->where('is_archived', false)
//                         ->orderByDesc('is_pinned');
//                 }
//                 $q->orderBy('position')->orderBy('id');
//             },
//             'lists.cards' => function ($q) use ($hasCardArc) {
//                 if ($hasCardArc) {
//                     $q->where('is_archived', false);
//                 }
//                 $q->orderBy('position')->orderBy('id');
//             },
//             'lists.cards.attachments.uploader:id,name,full_name',
//             'lists.cards.checklists',
//             'lists.cards.comments.user:id,name,full_name',
//         ]);

//         // Jalankan jadwal auto-sort (daily_sort / monday_sort) bila sudah waktunya
//         if ($hasListExt) {
//             $todayDate = now()->toDateString();
//             $isMonday = now()->isMonday();

//             foreach ($board->lists as $list) {
//                 $rules = is_array($list->automation_rules) ? $list->automation_rules : [];
//                 $changed = false;

//                 foreach ($rules as $idx => $rule) {
//                     if (($rule['enabled'] ?? true) === false) {
//                         continue;
//                     }
//                     $trigger = $rule['trigger'] ?? '';
//                     $lastRun = $rule['last_run_date'] ?? null;

//                     if (
//                         ($trigger === 'daily_sort' && $lastRun !== $todayDate) ||
//                         ($trigger === 'monday_sort' && $isMonday && $lastRun !== $todayDate)
//                     ) {
//                         $sortKey = (string) ($rule['action_value'] ?? 'newest');
//                         $this->applySortCardsInList($list->id, $sortKey);
//                         $rules[$idx]['last_run_date'] = $todayDate;
//                         $changed = true;
//                     }
//                 }

//                 if ($changed) {
//                     $list->update(['automation_rules' => $rules]);
//                     $list->load(['cards' => function ($q) use ($hasCardArc) {
//                         if ($hasCardArc) {
//                             $q->where('is_archived', false);
//                         }
//                         $q->orderBy('position')->orderBy('id');
//                     }, 'cards.attachments.uploader:id,name,full_name', 'cards.checklists', 'cards.comments.user:id,name,full_name']);
//                 }
//             }
//         }

//         $archivedLists = $hasListExt
//             ? WorkspaceList::where('board_id', $board->id)
//                 ->where('is_archived', true)
//                 ->orderByDesc('id')
//                 ->get(['id', 'title'])
//                 ->map(fn ($l) => ['id' => (int) $l->id, 'title' => $l->title])
//                 ->values()
//                 ->all()
//             : [];

//         $archivedCards = $hasCardArc
//             ? WorkspaceCard::with('list:id,title')
//                 ->where('board_id', $board->id)
//                 ->where('is_archived', true)
//                 ->orderByDesc('updated_at')
//                 ->limit(100)
//                 ->get(['id', 'list_id', 'title', 'reference_code'])
//                 ->map(fn ($c) => [
//                     'id' => (int) $c->id,
//                     'list_id' => (int) $c->list_id,
//                     'list_title' => $c->list?->title ?? '-',
//                     'title' => $c->title,
//                     'reference_code' => $c->reference_code ?? '',
//                 ])
//                 ->values()
//                 ->all()
//             : [];

//         return [
//             'id' => $board->id,
//             'name' => $board->name,
//             'description' => $board->description ?? '',
//             'theme' => $board->theme ?: 'trello-blue',
//             'is_starred' => (bool) $board->is_starred,
//             'archivedLists' => $archivedLists,
//             'archivedCards' => $archivedCards,
//             'lists' => $board->lists->map(function ($list) use ($currentUserId) {
//                 $watchers = is_array($list->watcher_ids) ? array_map('intval', $list->watcher_ids) : [];
//                 $rules = is_array($list->automation_rules) ? $list->automation_rules : [];

//                 return [
//                     'id' => $list->id,
//                     'board_id' => $list->board_id,
//                     'title' => $list->title,
//                     'position' => (int) $list->position,
//                     'is_pinned' => (bool) ($list->is_pinned ?? false),
//                     'is_archived' => (bool) ($list->is_archived ?? false),
//                     'watcher_ids' => $watchers,
//                     'is_watching' => $currentUserId ? in_array($currentUserId, $watchers, true) : false,
//                     'automation_rules' => $rules,
//                     'cards' => $list->cards->map(fn ($card) => $this->formatCard($card))->values()->all(),
//                 ];
//             })->values()->all(),
//         ];
//     }

//     private function ensureDefaultBoard(?int $userId): WorkspaceBoard
//     {
//         $existing = WorkspaceBoard::orderByDesc('is_starred')->orderBy('id')->first();
//         if ($existing) {
//             return $existing;
//         }

//         return DB::transaction(function () use ($userId) {
//             $board = WorkspaceBoard::create([
//                 'name' => 'PT BMP Accounting',
//                 'description' => 'Papan kerja & arsip dokumen akuntansi, rekening koran, KBD, dan memo internal.',
//                 'theme' => 'trello-blue',
//                 'is_starred' => true,
//                 'created_by' => $userId,
//             ]);

//             $defaultLists = [
//                 'Resource',
//                 'Ongoing "Daily & Monthly"',
//                 'E-Statement',
//                 'To-Do (KBD)',
//                 'KBD Payment Complete (Bisa di print untuk di cek/acc)',
//                 'Done',
//                 'MEMO INTERNAL',
//             ];

//             foreach ($defaultLists as $idx => $title) {
//                 WorkspaceList::create([
//                     'board_id' => $board->id,
//                     'title' => $title,
//                     'position' => $idx,
//                 ]);
//             }

//             return $board;
//         });
//     }

//     // ==================== BOARDS & PRESENCE ====================

//     // GET /api/web/workspace/boards?board_id=...
//     public function index(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat modul Workspace.')) {
//             return $denied;
//         }

//         $user = $request->user();
//         $userId = $user?->id;
        
//         $defaultBoard = $this->ensureDefaultBoard($userId);

//         $boards = WorkspaceBoard::orderByDesc('is_starred')
//             ->orderBy('id')
//             ->get(['id', 'name', 'description', 'theme', 'is_starred']);

//         $requestedBoardId = (int) $request->query('board_id', 0);
//         $activeBoard = $requestedBoardId > 0
//             ? (WorkspaceBoard::find($requestedBoardId) ?? $defaultBoard)
//             : $defaultBoard;

//         $this->formatBoardPayload($activeBoard, $userId);

//         // Catat kehadiran user yang sedang membuka board ini
//         $this->touchPresence($activeBoard->id, $userId, null);

//         $users = User::orderBy('name', 'asc')->get(['id', 'name', 'full_name', 'role']);

//         return response()->json([
//             'status' => 'success',
//             'data' => [
//                 'boards' => $boards,
//                 'activeBoard' => $this->formatBoardPayload($activeBoard),
//                 'users' => $users,
//                 'currentUser' => $user ? [
//                     'id' => (int) $user->id,
//                     'name' => $user->name,
//                     'full_name' => $user->full_name,
//                     'role' => $user->role,
//                 ] : null,
//                 'onlineUsers' => $this->getOnlineUsers($activeBoard->id),
//                 'activities' => $this->getBoardActivities($activeBoard->id),
//                 'permissions' => $this->workspacePermissions(),
//             ],
//         ]);
//     }

//     // POST /api/web/workspace/boards/{boardId}/presence (Heartbeat setiap ~15 detik)
//     public function heartbeat(Request $request, int $boardId): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat modul Workspace.')) {
//             return $denied;
//         }

//         $board = WorkspaceBoard::findOrFail($boardId);
//         $activeCardId = $request->input('active_card_id')
//             ? (int) $request->input('active_card_id')
//             : null;

//         $this->touchPresence($board->id, $request->user()?->id, $activeCardId);

//         return response()->json([
//             'status' => 'success',
//             'data' => [
//                 'onlineUsers' => $this->getOnlineUsers($board->id),
//                 'activities' => $this->getBoardActivities($board->id, 50),
//             ],
//         ]);
//     }

//     // POST /api/web/workspace/boards/{boardId}/leave
//     public function leavePresence(Request $request, int $boardId): JsonResponse
//     {
//         if ($request->user()?->id) {
//             WorkspacePresence::where('board_id', $boardId)
//                 ->where('user_id', $request->user()->id)
//                 ->delete();
//         }

//         return response()->json(['status' => 'success']);
//     }

//     // GET /api/web/workspace/boards/{boardId}/activities
//     public function activities(int $boardId): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat aktivitas Workspace.')) {
//             return $denied;
//         }

//         WorkspaceBoard::findOrFail($boardId);

//         return response()->json([
//             'status' => 'success',
//             'data' => [
//                 'activities' => $this->getBoardActivities($boardId, 100),
//             ],
//         ]);
//     }

//     // POST /api/web/workspace/boards
//     public function storeBoard(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin membuat board baru di Workspace.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'name' => 'required|string|max:150',
//             'description' => 'nullable|string|max:500',
//             'theme' => 'nullable|string|max:40',
//             'with_preset' => 'nullable|boolean',
//         ]);

//         $board = DB::transaction(function () use ($validated, $request) {
//             $b = WorkspaceBoard::create([
//                 'name' => trim($validated['name']),
//                 'description' => $validated['description'] ?? '',
//                 'theme' => $validated['theme'] ?? 'trello-blue',
//                 'is_starred' => false,
//                 'created_by' => $request->user()?->id,
//             ]);

//             $presetLists = ! empty($validated['with_preset'])
//                 ? ['Resource', 'E-Statement', 'To-Do (KBD)', 'Done', 'MEMO INTERNAL']
//                 : ['To-Do', 'In Progress', 'Done'];

//             foreach ($presetLists as $idx => $title) {
//                 WorkspaceList::create([
//                     'board_id' => $b->id,
//                     'title' => $title,
//                     'position' => $idx,
//                 ]);
//             }

//             $this->recordActivity(
//                 $b->id,
//                 $request->user()?->id,
//                 'CREATE_BOARD',
//                 'board',
//                 $b->name,
//                 "Membuat board baru \"{$b->name}\"",
//                 [['field' => 'name', 'label' => 'Nama Board', 'before' => null, 'after' => $b->name]]
//             );

//             return $b;
//         });

//         AuditLog::record('TAMBAH', 'Workspace', "Membuat board baru: {$board->name}");

//         return response()->json([
//             'status' => 'success',
//             'message' => "Board \"{$board->name}\" berhasil dibuat.",
//             'data' => $this->formatBoardPayload($board),
//         ], 201);
//     }

//     // PUT /api/web/workspace/boards/{id}
//     public function updateBoard(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah pengaturan board Workspace.')) {
//             return $denied;
//         }

//         $board = WorkspaceBoard::findOrFail($id);

//         $validated = $request->validate([
//             'name' => 'sometimes|required|string|max:150',
//             'description' => 'nullable|string|max:500',
//             'theme' => 'sometimes|string|max:40',
//             'is_starred' => 'sometimes|boolean',
//         ]);

//         $changes = [];
//         if (isset($validated['name']) && trim($validated['name']) !== $board->name) {
//             $changes[] = ['field' => 'name', 'label' => 'Nama Board', 'before' => $board->name, 'after' => trim($validated['name'])];
//         }
//         if (array_key_exists('theme', $validated) && $validated['theme'] !== $board->theme) {
//             $changes[] = ['field' => 'theme', 'label' => 'Tema Board', 'before' => $board->theme, 'after' => $validated['theme']];
//         }
//         if (array_key_exists('is_starred', $validated) && (bool) $validated['is_starred'] !== (bool) $board->is_starred) {
//             $changes[] = ['field' => 'is_starred', 'label' => 'Status Favorit', 'before' => $board->is_starred ? 'Favorit' : 'Biasa', 'after' => $validated['is_starred'] ? 'Favorit' : 'Biasa'];
//         }

//         $board->update($validated);

//         if (! empty($changes)) {
//             $this->recordActivity(
//                 $board->id,
//                 $request->user()?->id,
//                 'UPDATE_BOARD',
//                 'board',
//                 $board->name,
//                 "Memperbarui pengaturan board \"{$board->name}\"",
//                 $changes
//             );
//         }

//         return response()->json([
//             'status' => 'success',
//             'message' => 'Pengaturan board berhasil diperbarui.',
//             'data' => $this->formatBoardPayload($board),
//         ]);
//     }

//     // DELETE /api/web/workspace/boards/{id}
//     public function destroyBoard(int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus board Workspace.')) {
//             return $denied;
//         }

//         if (WorkspaceBoard::count() <= 1) {
//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Minimal harus ada 1 board aktif di Workspace.',
//             ], 422);
//         }

//         $board = WorkspaceBoard::with('cards.attachments')->findOrFail($id);
//         $name = $board->name;

//         foreach ($board->cards as $card) {
//             foreach ($card->attachments as $att) {
//                 if (($att->attachment_type ?: 'file') === 'file') {
//                     try {
//                         Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//                     } catch (\Throwable $e) {
//                     }
//                 }
//             }
//         }

//         $board->delete();
//         AuditLog::record('HAPUS', 'Workspace', "Menghapus board: {$name}");

//         return response()->json([
//             'status' => 'success',
//             'message' => "Board \"{$name}\" berhasil dihapus.",
//         ]);
//     }

//     // ==================== LISTS (KOLOM) ====================

//     // POST /api/web/workspace/boards/{boardId}/lists
//     public function storeList(Request $request, int $boardId): JsonResponse
//     {
//         if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin menambahkan kolom di Workspace.')) {
//             return $denied;
//         }

//         $board = WorkspaceBoard::findOrFail($boardId);
//         $validated = $request->validate([
//             'title' => 'required|string|max:180',
//         ]);

//         $maxPos = (int) WorkspaceList::where('board_id', $board->id)->max('position');
//         $count = WorkspaceList::where('board_id', $board->id)->count();

//         $list = WorkspaceList::create([
//             'board_id' => $board->id,
//             'title' => trim($validated['title']),
//             'position' => $count > 0 ? $maxPos + 1 : 0,
//         ]);

//         $this->recordActivity(
//             $board->id,
//             $request->user()?->id,
//             'CREATE_LIST',
//             'list',
//             $list->title,
//             "Menambahkan kolom baru \"{$list->title}\"",
//             [['field' => 'title', 'label' => 'Nama Kolom', 'before' => null, 'after' => $list->title]],
//             $list->id
//         );

//         return response()->json([
//             'status' => 'success',
//             'message' => 'Kolom baru berhasil ditambahkan.',
//             'data' => [
//                 'id' => $list->id,
//                 'board_id' => $list->board_id,
//                 'title' => $list->title,
//                 'position' => (int) $list->position,
//                 'cards' => [],
//             ],
//         ], 201);
//     }

//     // PUT /api/web/workspace/lists/{id}
//     public function updateList(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah nama kolom di Workspace.')) {
//             return $denied;
//         }

//         $list = WorkspaceList::findOrFail($id);
//         $validated = $request->validate([
//             'title' => 'required|string|max:180',
//         ]);

//         $oldTitle = $list->title;
//         $newTitle = trim($validated['title']);
//         $list->update(['title' => $newTitle]);

//         if ($oldTitle !== $newTitle) {
//             $this->recordActivity(
//                 $list->board_id,
//                 $request->user()?->id,
//                 'RENAME_LIST',
//                 'list',
//                 $newTitle,
//                 "Mengubah nama kolom \"{$oldTitle}\" menjadi \"{$newTitle}\"",
//                 [['field' => 'title', 'label' => 'Nama Kolom', 'before' => $oldTitle, 'after' => $newTitle]],
//                 $list->id
//             );
//         }

//         return response()->json([
//             'status' => 'success',
//             'message' => 'Nama kolom diperbarui.',
//             'data' => $list,
//         ]);
//     }

//     // POST /api/web/workspace/lists/reorder
//     public function reorderLists(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah urutan kolom di Workspace.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'board_id' => 'required|exists:workspace_boards,id',
//             'list_ids' => 'required|array|min:1',
//             'list_ids.*' => 'integer|exists:workspace_lists,id',
//         ]);

//         $beforeOrder = WorkspaceList::where('board_id', $validated['board_id'])
//             ->orderBy('position')
//             ->orderBy('id')
//             ->pluck('title')
//             ->all();

//         DB::transaction(function () use ($validated) {
//             foreach ($validated['list_ids'] as $pos => $listId) {
//                 WorkspaceList::where('id', $listId)
//                     ->where('board_id', $validated['board_id'])
//                     ->update(['position' => $pos]);
//             }
//         });

//         $afterOrder = WorkspaceList::where('board_id', $validated['board_id'])
//             ->orderBy('position')
//             ->orderBy('id')
//             ->pluck('title')
//             ->all();

//         if ($beforeOrder !== $afterOrder) {
//             $this->recordActivity(
//                 (int) $validated['board_id'],
//                 $request->user()?->id,
//                 'REORDER_LIST',
//                 'list',
//                 'Urutan Kolom',
//                 'Mengubah posisi urutan kolom pada board',
//                 [[
//                     'field' => 'order',
//                     'label' => 'Urutan Kolom',
//                     'before' => implode(' → ', $beforeOrder),
//                     'after' => implode(' → ', $afterOrder),
//                 ]]
//             );
//         }

//         return response()->json(['status' => 'success']);
//     }

//     // DELETE /api/web/workspace/lists/{id}
//     public function destroyList(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus kolom di Workspace.')) {
//             return $denied;
//         }

//         $list = WorkspaceList::with('cards.attachments')->findOrFail($id);
//         $boardId = $list->board_id;
//         $listTitle = $list->title;
//         $cardCount = $list->cards->count();

//         foreach ($list->cards as $card) {
//             foreach ($card->attachments as $att) {
//                 if (($att->attachment_type ?: 'file') === 'file') {
//                     try {
//                         Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//                     } catch (\Throwable $e) {
//                     }
//                 }
//             }
//         }

//         $list->delete();

//         $this->recordActivity(
//             $boardId,
//             $request->user()?->id,
//             'DELETE_LIST',
//             'list',
//             $listTitle,
//             "Menghapus kolom \"{$listTitle}\" ({$cardCount} kartu)",
//             [['field' => 'list', 'label' => 'Kolom Dihapus', 'before' => "{$listTitle} ({$cardCount} kartu)", 'after' => null]]
//         );

//         return response()->json([
//             'status' => 'success',
//             'message' => 'Kolom dan seluruh kartunya berhasil dihapus.',
//         ]);
//     }

//     // ==================== CARDS (MENERIMA TEKS, LINK/URL APAPUN, & SEMUA FORMAT FILE *.*) ====================

//     // POST /api/web/workspace/lists/{listId}/cards
//     public function storeCard(Request $request, int $listId): JsonResponse
//     {
//         if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin menambahkan kartu di Workspace.')) {
//             return $denied;
//         }

//         $list = WorkspaceList::findOrFail($listId);

//         $validated = $request->validate([
//             'title' => 'nullable|string|max:255',
//             'description' => 'nullable|string',
//             'reference_code' => 'nullable|string|max:100',
//             'due_date' => 'nullable|date',
//             'labels' => 'nullable|array',
//             'assignee_ids' => 'nullable|array',
//             'link_url' => 'nullable|string|max:2000',
//             'link_title' => 'nullable|string|max:255',
//             'files' => 'nullable|array',
//             'files.*' => 'file|max:51200', // Semua tipe/ekstensi file (*.*) diterima hingga 50MB
//         ]);

//         $rawTitle = trim((string) ($validated['title'] ?? ''));
//         $rawLink = trim((string) ($validated['link_url'] ?? ''));
//         $uploadedFiles = $request->file('files') ?? [];

//         if ($rawLink === '' && $this->isLikelyUrl($rawTitle)) {
//             $rawLink = $rawTitle;
//         }

//         if ($rawTitle === '') {
//             if ($rawLink !== '') {
//                 $normUrl = $this->normalizeUrl($rawLink);
//                 $rawTitle = trim((string) ($validated['link_title'] ?? '')) ?: $this->deriveLinkLabel($normUrl);
//             } elseif (! empty($uploadedFiles)) {
//                 $rawTitle = $uploadedFiles[0]->getClientOriginalName();
//             } else {
//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'Masukkan judul kartu, tautan/URL, atau lampirkan minimal 1 file.',
//                 ], 422);
//             }
//         }

//         $disk = $this->resolveDisk();

//         DB::beginTransaction();
//         try {
//             $count = WorkspaceCard::where('list_id', $list->id)->count();
//             $maxPos = (int) WorkspaceCard::where('list_id', $list->id)->max('position');

//             $card = WorkspaceCard::create([
//                 'board_id' => $list->board_id,
//                 'list_id' => $list->id,
//                 'title' => Str::limit($rawTitle, 250, ''),
//                 'description' => $validated['description'] ?? '',
//                 'reference_code' => $validated['reference_code'] ?? null,
//                 'due_date' => $validated['due_date'] ?? null,
//                 'labels' => $validated['labels'] ?? [],
//                 'assignee_ids' => $validated['assignee_ids'] ?? [],
//                 'position' => $count > 0 ? $maxPos + 1 : 0,
//                 'created_by' => $request->user()?->id,
//             ]);

//             $activityChanges = [
//                 ['field' => 'list', 'label' => 'Kolom', 'before' => null, 'after' => $list->title],
//                 ['field' => 'title', 'label' => 'Judul Kartu', 'before' => null, 'after' => $card->title],
//             ];

//             if ($rawLink !== '') {
//                 $normalizedUrl = $this->normalizeUrl($rawLink);
//                 $linkLabel = trim((string) ($validated['link_title'] ?? '')) ?: $this->deriveLinkLabel($normalizedUrl);

//                 WorkspaceAttachment::create([
//                     'card_id' => $card->id,
//                     'attachment_type' => 'link',
//                     'file_name' => $linkLabel,
//                     'file_path' => $normalizedUrl,
//                     'disk' => 'url',
//                     'mime_type' => 'text/uri-list',
//                     'file_size' => 0,
//                     'is_image' => false,
//                     'uploaded_by' => $request->user()?->id,
//                 ]);

//                 $activityChanges[] = ['field' => 'link', 'label' => 'Tautan / URL', 'before' => null, 'after' => "{$linkLabel} ({$normalizedUrl})"];
//             }

//             $uploadedNames = [];
//             foreach ($uploadedFiles as $file) {
//                 $origName = $file->getClientOriginalName();
//                 $mime = $file->getClientMimeType() ?: 'application/octet-stream';
//                 $size = (int) $file->getSize();
//                 $isImage = str_starts_with(strtolower($mime), 'image/');
//                 $path = $this->saveUploadedFile($file, $disk);

//                 $att = WorkspaceAttachment::create([
//                     'card_id' => $card->id,
//                     'attachment_type' => 'file',
//                     'file_name' => $origName,
//                     'file_path' => $path,
//                     'disk' => $disk,
//                     'mime_type' => $mime,
//                     'file_size' => $size,
//                     'is_image' => $isImage,
//                     'uploaded_by' => $request->user()?->id,
//                 ]);

//                 if ($isImage && ! $card->cover_attachment_id) {
//                     $card->update(['cover_attachment_id' => $att->id]);
//                 }

//                 $uploadedNames[] = $origName;
//             }

//             if (! empty($uploadedNames)) {
//                 $activityChanges[] = ['field' => 'files', 'label' => 'File Diunggah', 'before' => null, 'after' => implode(', ', $uploadedNames)];
//             }

//             WorkspaceComment::create([
//                 'card_id' => $card->id,
//                 'user_id' => $request->user()?->id,
//                 'body' => "Menambahkan kartu ini ke kolom \"{$list->title}\".",
//                 'is_system' => true,
//             ]);

//             $this->recordActivity(
//                 $list->board_id,
//                 $request->user()?->id,
//                 'CREATE_CARD',
//                 'card',
//                 $card->title,
//                 "Menambahkan kartu \"{$card->title}\" ke kolom \"{$list->title}\"",
//                 $activityChanges,
//                 $list->id,
//                 $card->id
//             );

//             $this->runCardAddedAutomations($list, $card); // di storeCard()
//             $this->runCardAddedAutomations($targetList, $card); // di moveCard()

//             DB::commit();

//             $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//             return response()->json([
//                 'status' => 'success',
//                 'message' => 'Kartu berhasil ditambahkan.',
//                 'data' => $this->formatCard($card),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Gagal menambahkan kartu: '.$e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/workspace/cards/{id}
//     public function updateCard(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah kartu di Workspace.')) {
//             return $denied;
//         }

//         $card = WorkspaceCard::findOrFail($id);

//         $validated = $request->validate([
//             'title' => 'sometimes|required|string|max:255',
//             'description' => 'nullable|string',
//             'reference_code' => 'nullable|string|max:100',
//             'labels' => 'nullable|array',
//             'assignee_ids' => 'nullable|array',
//             'assignee_ids.*' => 'integer',
//             'due_date' => 'nullable|date',
//             'is_completed' => 'sometimes|boolean',
//             'cover_attachment_id' => 'nullable|integer',
//         ]);

//         $changes = [];
//         $summaryParts = [];

//         if (isset($validated['title']) && trim($validated['title']) !== $card->title) {
//             $changes[] = ['field' => 'title', 'label' => 'Judul Kartu', 'before' => $card->title, 'after' => trim($validated['title'])];
//             $summaryParts[] = 'judul';
//         }
//         if (array_key_exists('description', $validated) && (string) ($validated['description'] ?? '') !== (string) ($card->description ?? '')) {
//             $changes[] = [
//                 'field' => 'description',
//                 'label' => 'Deskripsi & Catatan',
//                 'before' => ($card->description ?? '') !== '' ? Str::limit($card->description, 160) : '(kosong)',
//                 'after' => ($validated['description'] ?? '') !== '' ? Str::limit($validated['description'], 160) : '(kosong)',
//             ];
//             $summaryParts[] = 'deskripsi';
//         }
//         if (array_key_exists('reference_code', $validated) && (string) ($validated['reference_code'] ?? '') !== (string) ($card->reference_code ?? '')) {
//             $changes[] = [
//                 'field' => 'reference_code',
//                 'label' => 'Nomor Referensi ERP',
//                 'before' => $card->reference_code ?: '(kosong)',
//                 'after' => $validated['reference_code'] ?: '(kosong)',
//             ];
//             $summaryParts[] = 'nomor referensi';
//         }
//         if (array_key_exists('due_date', $validated) && (string) ($validated['due_date'] ?? '') !== (string) ($card->due_date ?? '')) {
//             $changes[] = [
//                 'field' => 'due_date',
//                 'label' => 'Tenggat Waktu',
//                 'before' => $card->due_date ?: '(tidak ada)',
//                 'after' => $validated['due_date'] ?: '(dihapus)',
//             ];
//             $summaryParts[] = 'tenggat waktu';
//         }
//         if (array_key_exists('is_completed', $validated) && (bool) $validated['is_completed'] !== (bool) $card->is_completed) {
//             $changes[] = [
//                 'field' => 'is_completed',
//                 'label' => 'Status Selesai',
//                 'before' => $card->is_completed ? 'Selesai' : 'Belum Selesai',
//                 'after' => $validated['is_completed'] ? 'Selesai' : 'Belum Selesai',
//             ];
//             $summaryParts[] = 'status selesai';
//         }
//         if (array_key_exists('labels', $validated)) {
//             $oldLabels = is_array($card->labels) ? $card->labels : [];
//             $newLabels = is_array($validated['labels']) ? $validated['labels'] : [];
//             if ($oldLabels != $newLabels) {
//                 $changes[] = [
//                     'field' => 'labels',
//                     'label' => 'Label Kategori',
//                     'before' => ! empty($oldLabels) ? implode(', ', $oldLabels) : '(kosong)',
//                     'after' => ! empty($newLabels) ? implode(', ', $newLabels) : '(kosong)',
//                 ];
//                 $summaryParts[] = 'label';
//             }
//         }
//         if (array_key_exists('assignee_ids', $validated)) {
//             $oldIds = is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [];
//             $newIds = is_array($validated['assignee_ids']) ? array_map('intval', $validated['assignee_ids']) : [];
//             if ($oldIds != $newIds) {
//                 $allIds = array_unique(array_merge($oldIds, $newIds));
//                 $names = ! empty($allIds)
//                     ? User::whereIn('id', $allIds)->get(['id', 'name', 'full_name'])->mapWithKeys(fn ($u) => [$u->id => $u->full_name ?: $u->name])->all()
//                     : [];
//                 $oldNames = array_map(fn ($uid) => $names[$uid] ?? "User #{$uid}", $oldIds);
//                 $newNames = array_map(fn ($uid) => $names[$uid] ?? "User #{$uid}", $newIds);
//                 $changes[] = [
//                     'field' => 'assignee_ids',
//                     'label' => 'PIC / Anggota',
//                     'before' => ! empty($oldNames) ? implode(', ', $oldNames) : '(kosong)',
//                     'after' => ! empty($newNames) ? implode(', ', $newNames) : '(kosong)',
//                 ];
//                 $summaryParts[] = 'anggota PIC';
//             }
//         }
//         if (array_key_exists('cover_attachment_id', $validated) && (int) ($validated['cover_attachment_id'] ?? 0) !== (int) ($card->cover_attachment_id ?? 0)) {
//             $changes[] = [
//                 'field' => 'cover_attachment_id',
//                 'label' => 'Cover Kartu',
//                 'before' => $card->cover_attachment_id ? 'Ada Cover' : 'Tanpa Cover',
//                 'after' => $validated['cover_attachment_id'] ? 'Cover Diperbarui' : 'Cover Dihapus',
//             ];
//             $summaryParts[] = 'cover kartu';
//         }

//         $card->update($validated);

//         if (! empty($changes)) {
//             $changedList = implode(', ', array_unique($summaryParts));
//             $this->recordActivity(
//                 $card->board_id,
//                 $request->user()?->id,
//                 'UPDATE_CARD',
//                 'card',
//                 $card->title,
//                 "Mengubah {$changedList} pada kartu \"{$card->title}\"",
//                 $changes,
//                 $card->list_id,
//                 $card->id
//             );
//         }

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'message' => 'Perubahan kartu tersimpan.',
//             'data' => $this->formatCard($card),
//         ]);
//     }

//     // POST /api/web/workspace/cards/{id}/move
//     public function moveCard(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin memindahkan kartu di Workspace.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'target_list_id' => 'required|exists:workspace_lists,id',
//             'target_position' => 'required|integer|min:0',
//         ]);

//         $card = WorkspaceCard::findOrFail($id);
//         $oldListId = (int) $card->list_id;
//         $oldPos = (int) $card->position;
//         $newListId = (int) $validated['target_list_id'];
//         $targetPos = (int) $validated['target_position'];
//         $targetList = WorkspaceList::findOrFail($newListId);

//         DB::transaction(function () use ($card, $oldListId, $oldPos, $newListId, $targetPos, $targetList, $request) {
//             if ($oldListId === $newListId) {
//                 $siblings = WorkspaceCard::where('list_id', $newListId)
//                     ->where('id', '!=', $card->id)
//                     ->orderBy('position')
//                     ->orderBy('id')
//                     ->get();

//                 $ordered = $siblings->values()->all();
//                 $insertIdx = min($targetPos, count($ordered));
//                 array_splice($ordered, $insertIdx, 0, [$card]);

//                 foreach ($ordered as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
//                 }

//                 if ($oldPos !== $insertIdx) {
//                     $this->recordActivity(
//                         $targetList->board_id,
//                         $request->user()?->id,
//                         'MOVE_CARD',
//                         'card',
//                         $card->title,
//                         "Mengubah urutan kartu \"{$card->title}\" di kolom \"{$targetList->title}\"",
//                         [[
//                             'field' => 'position',
//                             'label' => "Posisi di \"{$targetList->title}\"",
//                             'before' => 'Urutan #'.($oldPos + 1),
//                             'after' => 'Urutan #'.($insertIdx + 1),
//                         ]],
//                         $newListId,
//                         $card->id
//                     );
//                 }
//             } else {
//                 $oldList = WorkspaceList::find($oldListId);

//                 $oldSiblings = WorkspaceCard::where('list_id', $oldListId)
//                     ->where('id', '!=', $card->id)
//                     ->orderBy('position')
//                     ->orderBy('id')
//                     ->get();
//                 foreach ($oldSiblings as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
//                 }

//                 $newSiblings = WorkspaceCard::where('list_id', $newListId)
//                     ->orderBy('position')
//                     ->orderBy('id')
//                     ->get();

//                 $ordered = $newSiblings->values()->all();
//                 $insertIdx = min($targetPos, count($ordered));
//                 array_splice($ordered, $insertIdx, 0, [$card]);

//                 foreach ($ordered as $idx => $item) {
//                     WorkspaceCard::where('id', $item->id)->update([
//                         'list_id' => $newListId,
//                         'board_id' => $targetList->board_id,
//                         'position' => $idx,
//                     ]);
//                 }

//                 $fromName = $oldList ? $oldList->title : 'kolom lain';
//                 WorkspaceComment::create([
//                     'card_id' => $card->id,
//                     'user_id' => $request->user()?->id,
//                     'body' => "Memindahkan kartu dari \"{$fromName}\" ke \"{$targetList->title}\".",
//                     'is_system' => true,
//                 ]);

//                 $this->recordActivity(
//                     $targetList->board_id,
//                     $request->user()?->id,
//                     'MOVE_CARD',
//                     'card',
//                     $card->title,
//                     "Memindahkan kartu \"{$card->title}\" dari \"{$fromName}\" ke \"{$targetList->title}\"",
//                     [['field' => 'list_id', 'label' => 'Perpindahan Kolom', 'before' => $fromName, 'after' => $targetList->title]],
//                     $newListId,
//                     $card->id
//                 );
//             }
//         });

//         $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'data' => $this->formatCard($card),
//         ]);
//     }

//     // DELETE /api/web/workspace/cards/{id}
//     public function destroyCard(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus kartu di Workspace.')) {
//             return $denied;
//         }

//         $card = WorkspaceCard::with(['attachments', 'list:id,title'])->findOrFail($id);
//         $boardId = $card->board_id;
//         $listTitle = $card->list?->title ?? '-';
//         $cardTitle = $card->title;

//         foreach ($card->attachments as $att) {
//             if (($att->attachment_type ?: 'file') === 'file') {
//                 try {
//                     Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//                 } catch (\Throwable $e) {
//                 }
//             }
//         }

//         $card->delete();

//         $this->recordActivity(
//             $boardId,
//             $request->user()?->id,
//             'DELETE_CARD',
//             'card',
//             $cardTitle,
//             "Menghapus kartu \"{$cardTitle}\" dari kolom \"{$listTitle}\"",
//             [['field' => 'card', 'label' => 'Kartu Dihapus', 'before' => "{$cardTitle} (Kolom: {$listTitle})", 'after' => null]]
//         );

//         return response()->json([
//             'status' => 'success',
//             'message' => 'Kartu berhasil dihapus.',
//         ]);
//     }

//     // ==================== ATTACHMENTS (SEMUA JENIS FILE *.* & LINK/URL APAPUN) ====================

//     // POST /api/web/workspace/cards/{cardId}/attachments
//     public function uploadAttachment(Request $request, int $cardId): JsonResponse
//     {
//         if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin mengunggah lampiran di Workspace.')) {
//             return $denied;
//         }

//         $card = WorkspaceCard::findOrFail($cardId);

//         $request->validate([
//             'files' => 'required|array|min:1',
//             'files.*' => 'required|file|max:51200',
//         ]);

//         $disk = $this->resolveDisk();
//         $created = [];

//         DB::beginTransaction();
//         try {
//             foreach ($request->file('files') as $file) {
//                 $origName = $file->getClientOriginalName();
//                 $mime = $file->getClientMimeType() ?: 'application/octet-stream';
//                 $size = (int) $file->getSize();
//                 $isImage = str_starts_with(strtolower($mime), 'image/');
//                 $path = $this->saveUploadedFile($file, $disk);

//                 $att = WorkspaceAttachment::create([
//                     'card_id' => $card->id,
//                     'attachment_type' => 'file',
//                     'file_name' => $origName,
//                     'file_path' => $path,
//                     'disk' => $disk,
//                     'mime_type' => $mime,
//                     'file_size' => $size,
//                     'is_image' => $isImage,
//                     'uploaded_by' => $request->user()?->id,
//                 ]);

//                 if ($isImage && ! $card->cover_attachment_id) {
//                     $card->update(['cover_attachment_id' => $att->id]);
//                 }

//                 $created[] = $att->file_name;
//             }

//             $fileListText = implode(', ', $created);

//             WorkspaceComment::create([
//                 'card_id' => $card->id,
//                 'user_id' => $request->user()?->id,
//                 'body' => 'Mengunggah lampiran: '.$fileListText,
//                 'is_system' => true,
//             ]);

//             $this->recordActivity(
//                 $card->board_id,
//                 $request->user()?->id,
//                 'UPLOAD_FILE',
//                 'attachment',
//                 $card->title,
//                 'Mengunggah '.count($created)." file ke kartu \"{$card->title}\"",
//                 [['field' => 'attachments', 'label' => 'File Diunggah', 'before' => null, 'after' => $fileListText]],
//                 $card->list_id,
//                 $card->id
//             );

//             DB::commit();

//             $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//             return response()->json([
//                 'status' => 'success',
//                 'message' => count($created).' file berhasil diunggah.',
//                 'data' => $this->formatCard($card),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Gagal mengunggah file: '.$e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/workspace/cards/{cardId}/links (Tambah Link Docs, Slides, Sheets, Drive, URL apapun)
//     public function storeLinkAttachment(Request $request, int $cardId): JsonResponse
//     {
//         if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin menambahkan tautan di Workspace.')) {
//             return $denied;
//         }

//         $card = WorkspaceCard::findOrFail($cardId);

//         $validated = $request->validate([
//             'url' => 'required|string|max:2000',
//             'title' => 'nullable|string|max:255',
//         ]);

//         $url = $this->normalizeUrl($validated['url']);
//         if (! filter_var($url, FILTER_VALIDATE_URL)) {
//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Format tautan / URL tidak valid.',
//             ], 422);
//         }

//         $label = trim((string) ($validated['title'] ?? '')) ?: $this->deriveLinkLabel($url);

//         DB::beginTransaction();
//         try {
//             WorkspaceAttachment::create([
//                 'card_id' => $card->id,
//                 'attachment_type' => 'link',
//                 'file_name' => $label,
//                 'file_path' => $url,
//                 'disk' => 'url',
//                 'mime_type' => 'text/uri-list',
//                 'file_size' => 0,
//                 'is_image' => false,
//                 'uploaded_by' => $request->user()?->id,
//             ]);

//             WorkspaceComment::create([
//                 'card_id' => $card->id,
//                 'user_id' => $request->user()?->id,
//                 'body' => "Menambahkan tautan: {$label} ({$url})",
//                 'is_system' => true,
//             ]);

//             $this->recordActivity(
//                 $card->board_id,
//                 $request->user()?->id,
//                 'ADD_LINK',
//                 'attachment',
//                 $card->title,
//                 "Menambahkan tautan \"{$label}\" ke kartu \"{$card->title}\"",
//                 [['field' => 'link', 'label' => 'Tautan / URL', 'before' => null, 'after' => "{$label} ({$url})"]],
//                 $card->list_id,
//                 $card->id
//             );

//             DB::commit();

//             $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//             return response()->json([
//                 'status' => 'success',
//                 'message' => 'Tautan berhasil ditambahkan.',
//                 'data' => $this->formatCard($card),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Gagal menambahkan tautan: '.$e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/workspace/attachments/{id}
//     public function destroyAttachment(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus lampiran di Workspace.')) {
//             return $denied;
//         }

//         $att = WorkspaceAttachment::findOrFail($id);
//         $card = WorkspaceCard::findOrFail($att->card_id);
//         $attName = $att->file_name;
//         $isLink = ($att->attachment_type ?: 'file') === 'link';

//         if (! $isLink) {
//             try {
//                 Storage::disk($att->disk ?: 'public')->delete($att->file_path);
//             } catch (\Throwable $e) {
//             }
//         }

//         $wasCover = ((int) $card->cover_attachment_id === (int) $att->id);
//         $att->delete();

//         if ($wasCover) {
//             $nextImg = WorkspaceAttachment::where('card_id', $card->id)
//                 ->where('is_image', true)
//                 ->orderByDesc('id')
//                 ->first();
//             $card->update(['cover_attachment_id' => $nextImg?->id]);
//         }

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'DELETE_ATTACHMENT',
//             'attachment',
//             $card->title,
//             'Menghapus '.($isLink ? 'tautan' : 'file')." \"{$attName}\" dari kartu \"{$card->title}\"",
//             [['field' => 'attachments', 'label' => $isLink ? 'Tautan Dihapus' : 'File Dihapus', 'before' => $attName, 'after' => null]],
//             $card->list_id,
//             $card->id
//         );

//         $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'message' => 'Lampiran berhasil dihapus.',
//             'data' => $this->formatCard($card),
//         ]);
//     }

//     // ==================== CHECKLISTS ====================

//     // POST /api/web/workspace/cards/{cardId}/checklists
//     public function storeChecklist(Request $request, int $cardId): JsonResponse
//     {
//         if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin menambahkan checklist di Workspace.')) {
//             return $denied;
//         }

//         $card = WorkspaceCard::findOrFail($cardId);
//         $validated = $request->validate([
//             'title' => 'required|string|max:255',
//         ]);

//         $maxPos = (int) WorkspaceChecklist::where('card_id', $card->id)->max('position');
//         $count = WorkspaceChecklist::where('card_id', $card->id)->count();
//         $title = trim($validated['title']);

//         WorkspaceChecklist::create([
//             'card_id' => $card->id,
//             'title' => $title,
//             'is_done' => false,
//             'position' => $count > 0 ? $maxPos + 1 : 0,
//         ]);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'ADD_CHECKLIST',
//             'checklist',
//             $card->title,
//             "Menambahkan checklist \"{$title}\" pada kartu \"{$card->title}\"",
//             [['field' => 'checklist', 'label' => 'Item Checklist', 'before' => null, 'after' => $title]],
//             $card->list_id,
//             $card->id
//         );

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'data' => $this->formatCard($card),
//         ], 201);
//     }

//     // PUT /api/web/workspace/checklists/{id}
//     public function updateChecklist(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah checklist di Workspace.')) {
//             return $denied;
//         }

//         $item = WorkspaceChecklist::findOrFail($id);
//         $validated = $request->validate([
//             'title' => 'sometimes|required|string|max:255',
//             'is_done' => 'sometimes|boolean',
//         ]);

//         $oldDone = (bool) $item->is_done;
//         $item->update($validated);

//         $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($item->card_id);

//         if (array_key_exists('is_done', $validated) && (bool) $validated['is_done'] !== $oldDone) {
//             $this->recordActivity(
//                 $card->board_id,
//                 $request->user()?->id,
//                 'UPDATE_CHECKLIST',
//                 'checklist',
//                 $card->title,
//                 ($validated['is_done'] ? 'Mencentang' : 'Membatalkan centang')." checklist \"{$item->title}\" di kartu \"{$card->title}\"",
//                 [[
//                     'field' => 'checklist',
//                     'label' => "Checklist: {$item->title}",
//                     'before' => $oldDone ? 'Selesai' : 'Belum Selesai',
//                     'after' => $validated['is_done'] ? 'Selesai' : 'Belum Selesai',
//                 ]],
//                 $card->list_id,
//                 $card->id
//             );
//         }

//         return response()->json([
//             'status' => 'success',
//             'data' => $this->formatCard($card),
//         ]);
//     }

//     // DELETE /api/web/workspace/checklists/{id}
//     public function destroyChecklist(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus checklist di Workspace.')) {
//             return $denied;
//         }

//         $item = WorkspaceChecklist::findOrFail($id);
//         $cardId = $item->card_id;
//         $title = $item->title;
//         $item->delete();

//         $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($cardId);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'DELETE_CHECKLIST',
//             'checklist',
//             $card->title,
//             "Menghapus checklist \"{$title}\" dari kartu \"{$card->title}\"",
//             [['field' => 'checklist', 'label' => 'Checklist Dihapus', 'before' => $title, 'after' => null]],
//             $card->list_id,
//             $card->id
//         );

//         return response()->json([
//             'status' => 'success',
//             'data' => $this->formatCard($card),
//         ]);
//     }

//     // ==================== COMMENTS ====================

//     // POST /api/web/workspace/cards/{cardId}/comments
//     public function storeComment(Request $request, int $cardId): JsonResponse
//     {
//         if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin menulis komentar di Workspace.')) {
//             return $denied;
//         }

//         $card = WorkspaceCard::findOrFail($cardId);
//         $validated = $request->validate([
//             'body' => 'required|string|max:2000',
//         ]);

//         $body = trim($validated['body']);

//         WorkspaceComment::create([
//             'card_id' => $card->id,
//             'user_id' => $request->user()?->id,
//             'body' => $body,
//             'is_system' => false,
//         ]);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'ADD_COMMENT',
//             'comment',
//             $card->title,
//             "Menulis komentar pada kartu \"{$card->title}\"",
//             [['field' => 'comment', 'label' => 'Isi Komentar', 'before' => null, 'after' => Str::limit($body, 200)]],
//             $card->list_id,
//             $card->id
//         );

//         $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

//         return response()->json([
//             'status' => 'success',
//             'data' => $this->formatCard($card),
//         ], 201);
//     }

//     // DELETE /api/web/workspace/comments/{id}
//     public function destroyComment(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus komentar di Workspace.')) {
//             return $denied;
//         }

//         $comment = WorkspaceComment::findOrFail($id);
//         $cardId = $comment->card_id;
//         $body = $comment->body;
//         $comment->delete();

//         $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
//             ->findOrFail($cardId);

//         $this->recordActivity(
//             $card->board_id,
//             $request->user()?->id,
//             'DELETE_COMMENT',
//             'comment',
//             $card->title,
//             "Menghapus komentar pada kartu \"{$card->title}\"",
//             [['field' => 'comment', 'label' => 'Komentar Dihapus', 'before' => Str::limit($body, 160), 'after' => null]],
//             $card->list_id,
//             $card->id
//         );

//         return response()->json([
//             'status' => 'success',
//             'data' => $this->formatCard($card),
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\User;
use App\Models\WorkspaceActivity;
use App\Models\WorkspaceAttachment;
use App\Models\WorkspaceBoard;
use App\Models\WorkspaceCard;
use App\Models\WorkspaceChecklist;
use App\Models\WorkspaceComment;
use App\Models\WorkspaceList;
use App\Models\WorkspacePresence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WorkspaceController extends Controller
{
    private const MODULE_NAME = 'Workspace';

    private const PRESENCE_TTL_SECONDS = 45;

    private ?bool $hasListExtendedCols = null;

    private ?bool $hasCardArchivedCol = null;

    private function supportsListExtendedColumns(): bool
    {
        if ($this->hasListExtendedCols === null) {
            $this->hasListExtendedCols = Schema::hasColumn('workspace_lists', 'is_pinned')
                && Schema::hasColumn('workspace_lists', 'is_archived')
                && Schema::hasColumn('workspace_lists', 'watcher_ids')
                && Schema::hasColumn('workspace_lists', 'automation_rules');
        }

        return $this->hasListExtendedCols;
    }

    private function supportsCardArchivedColumn(): bool
    {
        if ($this->hasCardArchivedCol === null) {
            $this->hasCardArchivedCol = Schema::hasColumn('workspace_cards', 'is_archived');
        }

        return $this->hasCardArchivedCol;
    }

    private function applySortCardsInList(int $listId, string $sortBy): void
    {
        $query = WorkspaceCard::where('list_id', $listId);
        if ($this->supportsCardArchivedColumn()) {
            $query->where('is_archived', false);
        }

        switch ($sortBy) {
            case 'newest':
                $query->orderByDesc('created_at')->orderByDesc('id');
                break;
            case 'oldest':
                $query->orderBy('created_at')->orderBy('id');
                break;
            case 'title_asc':
                $query->orderByRaw('LOWER(title) ASC')->orderBy('id');
                break;
            case 'title_desc':
                $query->orderByRaw('LOWER(title) DESC')->orderBy('id');
                break;
            case 'due_date':
                $query->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('due_date', 'asc')
                    ->orderBy('id', 'asc');
                break;
            default:
                $query->orderBy('position')->orderBy('id');
                break;
        }

        $cards = $query->get(['id']);
        foreach ($cards as $idx => $c) {
            WorkspaceCard::where('id', $c->id)->update(['position' => $idx]);
        }
    }

    /**
     * Jalankan rule otomatisasi "when_card_added" saat kartu dibuat atau dipindahkan ke kolom ini.
     */
    private function runCardAddedAutomations(WorkspaceList $list, WorkspaceCard $card): void
    {
        if (! $this->supportsListExtendedColumns()) {
            return;
        }

        $rules = is_array($list->automation_rules) ? $list->automation_rules : [];
        if (empty($rules)) {
            return;
        }

        $sortAfter = null;

        foreach ($rules as $rule) {
            if (($rule['enabled'] ?? true) === false) {
                continue;
            }
            if (($rule['trigger'] ?? '') !== 'when_card_added') {
                continue;
            }

            $actionType = (string) ($rule['action_type'] ?? '');
            $actionValue = $rule['action_value'] ?? null;

            if ($actionType === 'add_label' && is_string($actionValue) && $actionValue !== '') {
                $labels = is_array($card->labels) ? $card->labels : [];
                if (! in_array($actionValue, $labels, true)) {
                    $labels[] = $actionValue;
                    $card->update(['labels' => $labels]);
                }
            } elseif ($actionType === 'assign_member' && is_numeric($actionValue)) {
                $assignees = is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [];
                $uid = (int) $actionValue;
                if (! in_array($uid, $assignees, true)) {
                    $assignees[] = $uid;
                    $card->update(['assignee_ids' => $assignees]);
                }
            } elseif ($actionType === 'mark_complete') {
                $card->update(['is_completed' => true]);
            } elseif ($actionType === 'sort_by' && is_string($actionValue) && $actionValue !== '') {
                $sortAfter = $actionValue;
            }
        }

        if ($sortAfter !== null) {
            $this->applySortCardsInList($list->id, $sortAfter);
            $card->refresh();
        }
    }

    private function workspacePermissions(): array
    {
        return [
            'can_create' => CompanySetting::canAction('C', self::MODULE_NAME),
            'can_read' => CompanySetting::canAction('R', self::MODULE_NAME),
            'can_update' => CompanySetting::canAction('U', self::MODULE_NAME),
            'can_delete' => CompanySetting::canAction('D', self::MODULE_NAME),
        ];
    }

    private function denyUnless(array|string $actions, string $message): ?JsonResponse
    {
        foreach ((array) $actions as $action) {
            if (CompanySetting::canAction($action, self::MODULE_NAME)) {
                return null;
            }
        }

        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 403);
    }

    private function resolveDisk(): string
    {
        $s3Bucket = config('filesystems.disks.s3.bucket');

        return ! empty($s3Bucket) ? 's3' : 'public';
    }

    private function resolveFileUrl(string $disk, string $path): string
    {
        if ($disk === 'url' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        try {
            return Storage::disk($disk)->url($path);
        } catch (\Throwable $e) {
            return $path;
        }
    }

    private function normalizeUrl(string $rawUrl): string
    {
        $url = trim($rawUrl);
        if ($url === '') {
            return '';
        }
        if (! preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://'.$url;
        }

        return $url;
    }

    private function isLikelyUrl(string $text): bool
    {
        $trimmed = trim($text);
        if ($trimmed === '' || preg_match('/\s/', $trimmed)) {
            return false;
        }

        return (bool) preg_match('/^(https?:\/\/|www\.|docs\.google\.com|drive\.google\.com|sheets\.google\.com|slides\.google\.com)/i', $trimmed);
    }

    private function deriveLinkLabel(string $url): string
    {
        $lower = strtolower($url);
        if (str_contains($lower, 'docs.google.com/document')) {
            return 'Google Docs';
        }
        if (str_contains($lower, 'docs.google.com/spreadsheets')) {
            return 'Google Sheets';
        }
        if (str_contains($lower, 'docs.google.com/presentation')) {
            return 'Google Slides';
        }
        if (str_contains($lower, 'drive.google.com')) {
            return 'Google Drive';
        }
        $host = parse_url($url, PHP_URL_HOST);

        return $host ? preg_replace('/^www\./i', '', $host) : Str::limit($url, 60);
    }

    private function saveUploadedFile(UploadedFile $file, string $disk): string
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $safeExt = preg_replace('/[^a-z0-9]/', '', $ext);
        $storedName = Str::uuid()->toString().($safeExt !== '' ? '.'.$safeExt : '');

        if ($disk === 's3') {
            return $file->storePubliclyAs('workspace_files', $storedName, 's3');
        }

        return $file->storeAs('workspace_files', $storedName, 'public');
    }

    private function recordActivity(
        int $boardId,
        ?int $userId,
        string $action,
        string $targetType,
        ?string $targetTitle,
        string $summary,
        array $changes = [],
        ?int $listId = null,
        ?int $cardId = null
    ): void {
        WorkspaceActivity::create([
            'board_id' => $boardId,
            'list_id' => $listId,
            'card_id' => $cardId,
            'user_id' => $userId,
            'action' => $action,
            'target_type' => $targetType,
            'target_title' => $targetTitle ? Str::limit($targetTitle, 250) : null,
            'summary' => Str::limit($summary, 495),
            'changes' => $changes,
        ]);
    }

    private function touchPresence(int $boardId, ?int $userId, ?int $activeCardId = null): void
    {
        if (! $userId) {
            return;
        }
        WorkspacePresence::updateOrCreate(
            ['board_id' => $boardId, 'user_id' => $userId],
            [
                'active_card_id' => $activeCardId,
                'last_seen_at' => now(),
            ]
        );
    }

    private function getOnlineUsers(int $boardId): array
    {
        $cutoff = now()->subSeconds(self::PRESENCE_TTL_SECONDS);

        $presences = WorkspacePresence::with('user:id,name,full_name,role')
            ->where('board_id', $boardId)
            ->where('last_seen_at', '>=', $cutoff)
            ->orderByDesc('last_seen_at')
            ->get();

        $cardIds = $presences->pluck('active_card_id')->filter()->unique()->all();
        $cardTitles = ! empty($cardIds)
            ? WorkspaceCard::whereIn('id', $cardIds)->pluck('title', 'id')->all()
            : [];

        return $presences
            ->filter(fn ($p) => $p->user !== null)
            ->map(fn ($p) => [
                'id' => (int) $p->user->id,
                'name' => $p->user->name,
                'full_name' => $p->user->full_name,
                'role' => $p->user->role,
                'active_card_id' => $p->active_card_id ? (int) $p->active_card_id : null,
                'active_card_title' => $p->active_card_id ? ($cardTitles[$p->active_card_id] ?? null) : null,
                'last_seen_at' => $p->last_seen_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    private function getBoardActivities(int $boardId, int $limit = 80): array
    {
        $activities = WorkspaceActivity::with('user:id,name,full_name,role')
            ->where('board_id', $boardId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return $activities->map(fn ($act) => [
            'id' => (int) $act->id,
            'board_id' => (int) $act->board_id,
            'list_id' => $act->list_id ? (int) $act->list_id : null,
            'card_id' => $act->card_id ? (int) $act->card_id : null,
            'user_id' => $act->user_id ? (int) $act->user_id : null,
            'user_name' => $act->user?->full_name ?: ($act->user?->name ?? 'Sistem'),
            'user_role' => $act->user?->role ?? 'Staff',
            'action' => $act->action,
            'target_type' => $act->target_type,
            'target_title' => $act->target_title,
            'summary' => $act->summary,
            'changes' => is_array($act->changes) ? $act->changes : [],
            'created_at' => $act->created_at?->toIso8601String(),
        ])->values()->all();
    }

    private function formatAttachment(WorkspaceAttachment $att): array
    {
        $attType = $att->attachment_type ?: ($att->disk === 'url' ? 'link' : 'file');

        return [
            'id' => $att->id,
            'card_id' => $att->card_id,
            'attachment_type' => $attType,
            'file_name' => $att->file_name,
            'mime_type' => $att->mime_type,
            'file_size' => (int) $att->file_size,
            'is_image' => (bool) $att->is_image,
            'url' => $attType === 'link'
                ? $att->file_path
                : $this->resolveFileUrl($att->disk ?: 'public', $att->file_path),
            'uploaded_by' => $att->uploaded_by,
            'uploader_name' => $att->uploader?->full_name ?: ($att->uploader?->name ?? 'User'),
            'created_at' => $att->created_at?->toIso8601String(),
        ];
    }

    private function formatCard(WorkspaceCard $card): array
    {
        $attachments = $card->attachments
            ->map(fn ($a) => $this->formatAttachment($a))
            ->values()
            ->all();

        $coverUrl = null;
        if ($card->cover_attachment_id) {
            $coverAtt = collect($attachments)->firstWhere('id', $card->cover_attachment_id);
            if ($coverAtt && $coverAtt['is_image']) {
                $coverUrl = $coverAtt['url'];
            }
        }

        $checklists = $card->checklists->map(fn ($ck) => [
            'id' => $ck->id,
            'card_id' => $ck->card_id,
            'title' => $ck->title,
            'is_done' => (bool) $ck->is_done,
            'position' => (int) $ck->position,
        ])->values()->all();

        $comments = $card->comments->map(fn ($cm) => [
            'id' => $cm->id,
            'card_id' => $cm->card_id,
            'user_id' => $cm->user_id,
            'user_name' => $cm->user?->full_name ?: ($cm->user?->name ?? 'Sistem'),
            'body' => $cm->body,
            'is_system' => (bool) $cm->is_system,
            'created_at' => $cm->created_at?->toIso8601String(),
        ])->values()->all();

        return [
            'id' => $card->id,
            'board_id' => $card->board_id,
            'list_id' => $card->list_id,
            'title' => $card->title,
            'description' => $card->description ?? '',
            'reference_code' => $card->reference_code ?? '',
            'labels' => is_array($card->labels) ? $card->labels : [],
            'assignee_ids' => is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [],
            'due_date' => $card->due_date,
            'is_completed' => (bool) $card->is_completed,
            'cover_attachment_id' => $card->cover_attachment_id,
            'cover_url' => $coverUrl,
            'position' => (int) $card->position,
            'created_by' => $card->created_by,
            'created_at' => $card->created_at?->toIso8601String(),
            'updated_at' => $card->updated_at?->toIso8601String(),
            'attachments' => $attachments,
            'checklists' => $checklists,
            'comments' => $comments,
        ];
    }

    private function formatBoardPayload(WorkspaceBoard $board, ?int $currentUserId = null): array
    {
        $hasListExt = $this->supportsListExtendedColumns();
        $hasCardArc = $this->supportsCardArchivedColumn();

        $board->load([
            'lists' => function ($q) use ($hasListExt) {
                if ($hasListExt) {
                    $q->where('is_archived', false)
                        ->orderByDesc('is_pinned');
                }
                $q->orderBy('position')->orderBy('id');
            },
            'lists.cards' => function ($q) use ($hasCardArc) {
                if ($hasCardArc) {
                    $q->where('is_archived', false);
                }
                $q->orderBy('position')->orderBy('id');
            },
            'lists.cards.attachments.uploader:id,name,full_name',
            'lists.cards.checklists',
            'lists.cards.comments.user:id,name,full_name',
        ]);

        // Jalankan jadwal auto-sort (daily_sort / monday_sort) bila sudah waktunya
        if ($hasListExt) {
            $todayDate = now()->toDateString();
            $isMonday = now()->isMonday();

            foreach ($board->lists as $list) {
                $rules = is_array($list->automation_rules) ? $list->automation_rules : [];
                $changed = false;

                foreach ($rules as $idx => $rule) {
                    if (($rule['enabled'] ?? true) === false) {
                        continue;
                    }
                    $trigger = $rule['trigger'] ?? '';
                    $lastRun = $rule['last_run_date'] ?? null;

                    if (
                        ($trigger === 'daily_sort' && $lastRun !== $todayDate) ||
                        ($trigger === 'monday_sort' && $isMonday && $lastRun !== $todayDate)
                    ) {
                        $sortKey = (string) ($rule['action_value'] ?? 'newest');
                        $this->applySortCardsInList($list->id, $sortKey);
                        $rules[$idx]['last_run_date'] = $todayDate;
                        $changed = true;
                    }
                }

                if ($changed) {
                    $list->update(['automation_rules' => $rules]);
                    $list->load([
                        'cards' => function ($q) use ($hasCardArc) {
                            if ($hasCardArc) {
                                $q->where('is_archived', false);
                            }
                            $q->orderBy('position')->orderBy('id');
                        },
                        'cards.attachments.uploader:id,name,full_name',
                        'cards.checklists',
                        'cards.comments.user:id,name,full_name',
                    ]);
                }
            }
        }

        $archivedLists = $hasListExt
            ? WorkspaceList::where('board_id', $board->id)
                ->where('is_archived', true)
                ->orderByDesc('id')
                ->get(['id', 'title'])
                ->map(fn ($l) => ['id' => (int) $l->id, 'title' => $l->title])
                ->values()
                ->all()
            : [];

        $archivedCards = $hasCardArc
            ? WorkspaceCard::with('list:id,title')
                ->where('board_id', $board->id)
                ->where('is_archived', true)
                ->orderByDesc('updated_at')
                ->limit(100)
                ->get(['id', 'list_id', 'title', 'reference_code'])
                ->map(fn ($c) => [
                    'id' => (int) $c->id,
                    'list_id' => (int) $c->list_id,
                    'list_title' => $c->list?->title ?? '-',
                    'title' => $c->title,
                    'reference_code' => $c->reference_code ?? '',
                ])
                ->values()
                ->all()
            : [];

        return [
            'id' => $board->id,
            'name' => $board->name,
            'description' => $board->description ?? '',
            'theme' => $board->theme ?: 'trello-blue',
            'is_starred' => (bool) $board->is_starred,
            'archivedLists' => $archivedLists,
            'archivedCards' => $archivedCards,
            'lists' => $board->lists->map(function ($list) use ($currentUserId) {
                $watchers = is_array($list->watcher_ids) ? array_map('intval', $list->watcher_ids) : [];
                $rules = is_array($list->automation_rules) ? $list->automation_rules : [];

                return [
                    'id' => $list->id,
                    'board_id' => $list->board_id,
                    'title' => $list->title,
                    'position' => (int) $list->position,
                    'is_pinned' => (bool) ($list->is_pinned ?? false),
                    'is_archived' => (bool) ($list->is_archived ?? false),
                    'watcher_ids' => $watchers,
                    'is_watching' => $currentUserId ? in_array($currentUserId, $watchers, true) : false,
                    'automation_rules' => $rules,
                    'cards' => $list->cards->map(fn ($card) => $this->formatCard($card))->values()->all(),
                ];
            })->values()->all(),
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
                'name' => 'PT BMP Accounting',
                'description' => 'Papan kerja & arsip dokumen akuntansi, rekening koran, KBD, dan memo internal.',
                'theme' => 'trello-blue',
                'is_starred' => true,
                'created_by' => $userId,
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
                    'title' => $title,
                    'position' => $idx,
                ]);
            }

            return $board;
        });
    }

    // ==================== BOARDS & PRESENCE ====================

    // GET /api/web/workspace/boards?board_id=...
    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat modul Workspace.')) {
            return $denied;
        }

        $user = $request->user();
        $userId = $user?->id;

        $defaultBoard = $this->ensureDefaultBoard($userId);

        $boards = WorkspaceBoard::orderByDesc('is_starred')
            ->orderBy('id')
            ->get(['id', 'name', 'description', 'theme', 'is_starred']);

        $requestedBoardId = (int) $request->query('board_id', 0);
        $activeBoard = $requestedBoardId > 0
            ? (WorkspaceBoard::find($requestedBoardId) ?? $defaultBoard)
            : $defaultBoard;

        // Catat kehadiran user yang sedang membuka board ini
        $this->touchPresence($activeBoard->id, $userId, null);

        $users = User::orderBy('name', 'asc')->get(['id', 'name', 'full_name', 'role']);

        return response()->json([
            'status' => 'success',
            'data' => [
                'boards' => $boards,
                'activeBoard' => $this->formatBoardPayload($activeBoard, $userId),
                'users' => $users,
                'currentUser' => $user ? [
                    'id' => (int) $user->id,
                    'name' => $user->name,
                    'full_name' => $user->full_name,
                    'role' => $user->role,
                ] : null,
                'onlineUsers' => $this->getOnlineUsers($activeBoard->id),
                'activities' => $this->getBoardActivities($activeBoard->id),
                'permissions' => $this->workspacePermissions(),
            ],
        ]);
    }

    // POST /api/web/workspace/boards/{boardId}/presence (Heartbeat setiap ~15 detik)
    public function heartbeat(Request $request, int $boardId): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat modul Workspace.')) {
            return $denied;
        }

        $board = WorkspaceBoard::findOrFail($boardId);
        $activeCardId = $request->input('active_card_id')
            ? (int) $request->input('active_card_id')
            : null;

        $this->touchPresence($board->id, $request->user()?->id, $activeCardId);

        return response()->json([
            'status' => 'success',
            'data' => [
                'onlineUsers' => $this->getOnlineUsers($board->id),
                'activities' => $this->getBoardActivities($board->id, 50),
            ],
        ]);
    }

    // POST /api/web/workspace/boards/{boardId}/leave
    public function leavePresence(Request $request, int $boardId): JsonResponse
    {
        if ($request->user()?->id) {
            WorkspacePresence::where('board_id', $boardId)
                ->where('user_id', $request->user()->id)
                ->delete();
        }

        return response()->json(['status' => 'success']);
    }

    // GET /api/web/workspace/boards/{boardId}/activities
    public function activities(int $boardId): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat aktivitas Workspace.')) {
            return $denied;
        }

        WorkspaceBoard::findOrFail($boardId);

        return response()->json([
            'status' => 'success',
            'data' => [
                'activities' => $this->getBoardActivities($boardId, 100),
            ],
        ]);
    }

    // POST /api/web/workspace/boards
    public function storeBoard(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin membuat board baru di Workspace.')) {
            return $denied;
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'theme' => 'nullable|string|max:40',
            'with_preset' => 'nullable|boolean',
        ]);

        $board = DB::transaction(function () use ($validated, $request) {
            $b = WorkspaceBoard::create([
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? '',
                'theme' => $validated['theme'] ?? 'trello-blue',
                'is_starred' => false,
                'created_by' => $request->user()?->id,
            ]);

            $presetLists = ! empty($validated['with_preset'])
                ? ['Resource', 'E-Statement', 'To-Do (KBD)', 'Done', 'MEMO INTERNAL']
                : ['To-Do', 'In Progress', 'Done'];

            foreach ($presetLists as $idx => $title) {
                WorkspaceList::create([
                    'board_id' => $b->id,
                    'title' => $title,
                    'position' => $idx,
                ]);
            }

            $this->recordActivity(
                $b->id,
                $request->user()?->id,
                'CREATE_BOARD',
                'board',
                $b->name,
                "Membuat board baru \"{$b->name}\"",
                [['field' => 'name', 'label' => 'Nama Board', 'before' => null, 'after' => $b->name]]
            );

            return $b;
        });

        AuditLog::record('TAMBAH', 'Workspace', "Membuat board baru: {$board->name}");

        return response()->json([
            'status' => 'success',
            'message' => "Board \"{$board->name}\" berhasil dibuat.",
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ], 201);
    }

    // PUT /api/web/workspace/boards/{id}
    public function updateBoard(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah pengaturan board Workspace.')) {
            return $denied;
        }

        $board = WorkspaceBoard::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'description' => 'nullable|string|max:500',
            'theme' => 'sometimes|string|max:40',
            'is_starred' => 'sometimes|boolean',
        ]);

        $changes = [];
        if (isset($validated['name']) && trim($validated['name']) !== $board->name) {
            $changes[] = ['field' => 'name', 'label' => 'Nama Board', 'before' => $board->name, 'after' => trim($validated['name'])];
        }
        if (array_key_exists('theme', $validated) && $validated['theme'] !== $board->theme) {
            $changes[] = ['field' => 'theme', 'label' => 'Tema Board', 'before' => $board->theme, 'after' => $validated['theme']];
        }
        if (array_key_exists('is_starred', $validated) && (bool) $validated['is_starred'] !== (bool) $board->is_starred) {
            $changes[] = ['field' => 'is_starred', 'label' => 'Status Favorit', 'before' => $board->is_starred ? 'Favorit' : 'Biasa', 'after' => $validated['is_starred'] ? 'Favorit' : 'Biasa'];
        }

        $board->update($validated);

        if (! empty($changes)) {
            $this->recordActivity(
                $board->id,
                $request->user()?->id,
                'UPDATE_BOARD',
                'board',
                $board->name,
                "Memperbarui pengaturan board \"{$board->name}\"",
                $changes
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan board berhasil diperbarui.',
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ]);
    }

    // DELETE /api/web/workspace/boards/{id}
    public function destroyBoard(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus board Workspace.')) {
            return $denied;
        }

        if (WorkspaceBoard::count() <= 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'Minimal harus ada 1 board aktif di Workspace.',
            ], 422);
        }

        $board = WorkspaceBoard::with('cards.attachments')->findOrFail($id);
        $name = $board->name;

        foreach ($board->cards as $card) {
            foreach ($card->attachments as $att) {
                if (($att->attachment_type ?: 'file') === 'file') {
                    try {
                        Storage::disk($att->disk ?: 'public')->delete($att->file_path);
                    } catch (\Throwable $e) {
                    }
                }
            }
        }

        $board->delete();
        AuditLog::record('HAPUS', 'Workspace', "Menghapus board: {$name}");

        return response()->json([
            'status' => 'success',
            'message' => "Board \"{$name}\" berhasil dihapus.",
        ]);
    }

    // ==================== LISTS (KOLOM) ====================

    // POST /api/web/workspace/boards/{boardId}/lists
    public function storeList(Request $request, int $boardId): JsonResponse
    {
        if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin menambahkan kolom di Workspace.')) {
            return $denied;
        }

        $board = WorkspaceBoard::findOrFail($boardId);
        $validated = $request->validate([
            'title' => 'required|string|max:180',
        ]);

        $maxPos = (int) WorkspaceList::where('board_id', $board->id)->max('position');
        $count = WorkspaceList::where('board_id', $board->id)->count();

        $list = WorkspaceList::create([
            'board_id' => $board->id,
            'title' => trim($validated['title']),
            'position' => $count > 0 ? $maxPos + 1 : 0,
        ]);

        $this->recordActivity(
            $board->id,
            $request->user()?->id,
            'CREATE_LIST',
            'list',
            $list->title,
            "Menambahkan kolom baru \"{$list->title}\"",
            [['field' => 'title', 'label' => 'Nama Kolom', 'before' => null, 'after' => $list->title]],
            $list->id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Kolom baru berhasil ditambahkan.',
            'data' => [
                'id' => $list->id,
                'board_id' => $list->board_id,
                'title' => $list->title,
                'position' => (int) $list->position,
                'is_pinned' => false,
                'is_archived' => false,
                'watcher_ids' => [],
                'is_watching' => false,
                'automation_rules' => [],
                'cards' => [],
            ],
        ], 201);
    }

    // PUT /api/web/workspace/lists/{id}
    public function updateList(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah nama kolom di Workspace.')) {
            return $denied;
        }

        $list = WorkspaceList::findOrFail($id);
        $validated = $request->validate([
            'title' => 'required|string|max:180',
        ]);

        $oldTitle = $list->title;
        $newTitle = trim($validated['title']);
        $list->update(['title' => $newTitle]);

        if ($oldTitle !== $newTitle) {
            $this->recordActivity(
                $list->board_id,
                $request->user()?->id,
                'RENAME_LIST',
                'list',
                $newTitle,
                "Mengubah nama kolom \"{$oldTitle}\" menjadi \"{$newTitle}\"",
                [['field' => 'title', 'label' => 'Nama Kolom', 'before' => $oldTitle, 'after' => $newTitle]],
                $list->id
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Nama kolom diperbarui.',
            'data' => $list,
        ]);
    }

    // POST /api/web/workspace/lists/reorder
    public function reorderLists(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah urutan kolom di Workspace.')) {
            return $denied;
        }

        $validated = $request->validate([
            'board_id' => 'required|exists:workspace_boards,id',
            'list_ids' => 'required|array|min:1',
            'list_ids.*' => 'integer|exists:workspace_lists,id',
        ]);

        $beforeOrder = WorkspaceList::where('board_id', $validated['board_id'])
            ->when($this->supportsListExtendedColumns(), fn ($q) => $q->where('is_archived', false))
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('title')
            ->all();

        DB::transaction(function () use ($validated) {
            foreach ($validated['list_ids'] as $pos => $listId) {
                WorkspaceList::where('id', $listId)
                    ->where('board_id', $validated['board_id'])
                    ->update(['position' => $pos]);
            }
        });

        $afterOrder = WorkspaceList::where('board_id', $validated['board_id'])
            ->when($this->supportsListExtendedColumns(), fn ($q) => $q->where('is_archived', false))
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('title')
            ->all();

        if ($beforeOrder !== $afterOrder) {
            $this->recordActivity(
                (int) $validated['board_id'],
                $request->user()?->id,
                'REORDER_LIST',
                'list',
                'Urutan Kolom',
                'Mengubah posisi urutan kolom pada board',
                [[
                    'field' => 'order',
                    'label' => 'Urutan Kolom',
                    'before' => implode(' → ', $beforeOrder),
                    'after' => implode(' → ', $afterOrder),
                ]]
            );
        }

        return response()->json(['status' => 'success']);
    }

    // DELETE /api/web/workspace/lists/{id}
    public function destroyList(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus kolom di Workspace.')) {
            return $denied;
        }

        $list = WorkspaceList::with('cards.attachments')->findOrFail($id);
        $boardId = $list->board_id;
        $listTitle = $list->title;
        $cardCount = $list->cards->count();

        foreach ($list->cards as $card) {
            foreach ($card->attachments as $att) {
                if (($att->attachment_type ?: 'file') === 'file') {
                    try {
                        Storage::disk($att->disk ?: 'public')->delete($att->file_path);
                    } catch (\Throwable $e) {
                    }
                }
            }
        }

        $list->delete();

        $this->recordActivity(
            $boardId,
            $request->user()?->id,
            'DELETE_LIST',
            'list',
            $listTitle,
            "Menghapus kolom \"{$listTitle}\" ({$cardCount} kartu)",
            [['field' => 'list', 'label' => 'Kolom Dihapus', 'before' => "{$listTitle} ({$cardCount} kartu)", 'after' => null]]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Kolom dan seluruh kartunya berhasil dihapus.',
        ]);
    }

    // POST /api/web/workspace/lists/{id}/copy
    public function copyList(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin menyalin kolom di Workspace.')) {
            return $denied;
        }

        $sourceList = WorkspaceList::with([
            'cards' => function ($q) {
                if ($this->supportsCardArchivedColumn()) {
                    $q->where('is_archived', false);
                }
                $q->orderBy('position')->orderBy('id');
            },
            'cards.checklists',
            'cards.attachments',
        ])->findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:180',
        ]);

        $newTitle = trim($validated['title']);

        $board = DB::transaction(function () use ($sourceList, $newTitle, $request) {
            WorkspaceList::where('board_id', $sourceList->board_id)
                ->where('position', '>', $sourceList->position)
                ->increment('position');

            $clonedList = WorkspaceList::create([
                'board_id' => $sourceList->board_id,
                'title' => $newTitle,
                'position' => (int) $sourceList->position + 1,
            ]);

            foreach ($sourceList->cards as $idx => $srcCard) {
                $newCard = WorkspaceCard::create([
                    'board_id' => $sourceList->board_id,
                    'list_id' => $clonedList->id,
                    'title' => $srcCard->title,
                    'description' => $srcCard->description ?? '',
                    'reference_code' => $srcCard->reference_code,
                    'labels' => $srcCard->labels ?? [],
                    'assignee_ids' => $srcCard->assignee_ids ?? [],
                    'due_date' => $srcCard->due_date,
                    'is_completed' => (bool) $srcCard->is_completed,
                    'position' => $idx,
                    'created_by' => $request->user()?->id,
                ]);

                foreach ($srcCard->checklists as $ck) {
                    WorkspaceChecklist::create([
                        'card_id' => $newCard->id,
                        'title' => $ck->title,
                        'is_done' => (bool) $ck->is_done,
                        'position' => (int) $ck->position,
                    ]);
                }

                foreach ($srcCard->attachments as $att) {
                    if (($att->attachment_type ?: 'file') === 'link' || $att->disk === 'url') {
                        WorkspaceAttachment::create([
                            'card_id' => $newCard->id,
                            'attachment_type' => 'link',
                            'file_name' => $att->file_name,
                            'file_path' => $att->file_path,
                            'disk' => 'url',
                            'mime_type' => 'text/uri-list',
                            'file_size' => 0,
                            'is_image' => false,
                            'uploaded_by' => $request->user()?->id,
                        ]);
                    }
                }
            }

            $this->recordActivity(
                $sourceList->board_id,
                $request->user()?->id,
                'CREATE_LIST',
                'list',
                $newTitle,
                "Menyalin kolom \"{$sourceList->title}\" menjadi \"{$newTitle}\" ({$sourceList->cards->count()} kartu)",
                [['field' => 'copy_list', 'label' => 'Salin Kolom', 'before' => $sourceList->title, 'after' => $newTitle]],
                $clonedList->id
            );

            return WorkspaceBoard::findOrFail($sourceList->board_id);
        });

        return response()->json([
            'status' => 'success',
            'message' => "Kolom berhasil disalin sebagai \"{$newTitle}\".",
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ], 201);
    }

    // POST /api/web/workspace/lists/{id}/move
    public function moveList(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin memindahkan kolom di Workspace.')) {
            return $denied;
        }

        $validated = $request->validate([
            'target_board_id' => 'required|exists:workspace_boards,id',
            'target_position' => 'required|integer|min:0',
        ]);

        $list = WorkspaceList::findOrFail($id);
        $oldBoardId = (int) $list->board_id;
        $targetBoardId = (int) $validated['target_board_id'];
        $targetPos = (int) $validated['target_position'];

        DB::transaction(function () use ($list, $oldBoardId, $targetBoardId, $targetPos, $request) {
            if ($oldBoardId !== $targetBoardId) {
                $list->update(['board_id' => $targetBoardId]);
                WorkspaceCard::where('list_id', $list->id)->update(['board_id' => $targetBoardId]);
            }

            $siblings = WorkspaceList::where('board_id', $targetBoardId)
                ->where('id', '!=', $list->id)
                ->when($this->supportsListExtendedColumns(), fn ($q) => $q->where('is_archived', false))
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            $ordered = $siblings->values()->all();
            $insertIdx = min($targetPos, count($ordered));
            array_splice($ordered, $insertIdx, 0, [$list]);

            foreach ($ordered as $idx => $item) {
                WorkspaceList::where('id', $item->id)->update(['position' => $idx]);
            }

            $targetBoard = WorkspaceBoard::find($targetBoardId);
            $this->recordActivity(
                $oldBoardId,
                $request->user()?->id,
                'REORDER_LIST',
                'list',
                $list->title,
                $oldBoardId === $targetBoardId
                    ? "Memindahkan kolom \"{$list->title}\" ke posisi #".($insertIdx + 1)
                    : "Memindahkan kolom \"{$list->title}\" ke board \"{$targetBoard?->name}\"",
                [['field' => 'move_list', 'label' => 'Pindah Kolom', 'before' => null, 'after' => ($targetBoard?->name ?? '').' (#'.($insertIdx + 1).')']],
                $list->id
            );
        });

        $currentBoard = WorkspaceBoard::findOrFail($oldBoardId);

        return response()->json([
            'status' => 'success',
            'message' => "Kolom \"{$list->title}\" berhasil dipindahkan.",
            'data' => $this->formatBoardPayload($currentBoard, $request->user()?->id),
        ]);
    }

    // POST /api/web/workspace/lists/{id}/move-all-cards
    public function moveAllCards(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin memindahkan kartu di Workspace.')) {
            return $denied;
        }

        $validated = $request->validate([
            'target_list_id' => 'required|exists:workspace_lists,id',
        ]);

        $sourceList = WorkspaceList::findOrFail($id);
        $targetList = WorkspaceList::findOrFail((int) $validated['target_list_id']);

        if ($sourceList->id === $targetList->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pilih kolom tujuan yang berbeda.',
            ], 422);
        }

        $movedCount = 0;

        DB::transaction(function () use ($sourceList, $targetList, $request, &$movedCount) {
            $cardsQuery = WorkspaceCard::where('list_id', $sourceList->id);
            if ($this->supportsCardArchivedColumn()) {
                $cardsQuery->where('is_archived', false);
            }
            $cards = $cardsQuery->orderBy('position')->orderBy('id')->get();
            $movedCount = $cards->count();

            $basePos = (int) WorkspaceCard::where('list_id', $targetList->id)->max('position');
            $hasAny = WorkspaceCard::where('list_id', $targetList->id)->exists();
            $nextPos = $hasAny ? $basePos + 1 : 0;

            foreach ($cards as $card) {
                $card->update([
                    'list_id' => $targetList->id,
                    'board_id' => $targetList->board_id,
                    'position' => $nextPos++,
                ]);
                $this->runCardAddedAutomations($targetList, $card);
            }

            if ($movedCount > 0) {
                $this->recordActivity(
                    $sourceList->board_id,
                    $request->user()?->id,
                    'MOVE_CARD',
                    'list',
                    $sourceList->title,
                    "Memindahkan semua kartu ({$movedCount} kartu) dari \"{$sourceList->title}\" ke \"{$targetList->title}\"",
                    [['field' => 'move_all_cards', 'label' => 'Pindah Semua Kartu', 'before' => $sourceList->title, 'after' => $targetList->title]],
                    $targetList->id
                );
            }
        });

        $board = WorkspaceBoard::findOrFail($sourceList->board_id);

        return response()->json([
            'status' => 'success',
            'message' => $movedCount > 0
                ? "{$movedCount} kartu dipindahkan ke \"{$targetList->title}\"."
                : 'Tidak ada kartu aktif untuk dipindahkan.',
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ]);
    }

    // POST /api/web/workspace/lists/{id}/sort
    public function sortListCards(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengurutkan kartu di Workspace.')) {
            return $denied;
        }

        $validated = $request->validate([
            'sort_by' => 'required|in:newest,oldest,title_asc,title_desc,due_date',
        ]);

        $list = WorkspaceList::findOrFail($id);
        $sortBy = $validated['sort_by'];

        DB::transaction(function () use ($list, $sortBy, $request) {
            $this->applySortCardsInList($list->id, $sortBy);

            $labels = [
                'newest' => 'Terbaru dibuat',
                'oldest' => 'Terlama dibuat',
                'title_asc' => 'Abjad (A–Z)',
                'title_desc' => 'Abjad (Z–A)',
                'due_date' => 'Tenggat Waktu',
            ];

            $this->recordActivity(
                $list->board_id,
                $request->user()?->id,
                'REORDER_LIST',
                'list',
                $list->title,
                "Mengurutkan kartu di kolom \"{$list->title}\" berdasarkan ".($labels[$sortBy] ?? $sortBy),
                [['field' => 'sort_by', 'label' => 'Urutkan Kartu', 'before' => null, 'after' => $labels[$sortBy] ?? $sortBy]],
                $list->id
            );
        });

        $board = WorkspaceBoard::findOrFail($list->board_id);

        return response()->json([
            'status' => 'success',
            'message' => "Kartu pada kolom \"{$list->title}\" berhasil diurutkan.",
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ]);
    }

    // POST /api/web/workspace/lists/{id}/pin
    public function togglePinList(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin menyematkan kolom di Workspace.')) {
            return $denied;
        }

        if (! $this->supportsListExtendedColumns()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kolom is_pinned belum tersedia di database. Jalankan SQL migrasi terlebih dahulu.',
            ], 422);
        }

        $list = WorkspaceList::findOrFail($id);
        $nextPin = ! (bool) ($list->is_pinned ?? false);
        $list->update(['is_pinned' => $nextPin]);

        $this->recordActivity(
            $list->board_id,
            $request->user()?->id,
            'UPDATE_LIST',
            'list',
            $list->title,
            ($nextPin ? 'Menyematkan (Pin)' : 'Melepas sematan (Unpin)')." kolom \"{$list->title}\"",
            [['field' => 'is_pinned', 'label' => 'Pin Kolom', 'before' => $nextPin ? 'Biasa' : 'Disematkan', 'after' => $nextPin ? 'Disematkan' : 'Biasa']],
            $list->id
        );

        $board = WorkspaceBoard::findOrFail($list->board_id);

        return response()->json([
            'status' => 'success',
            'message' => $nextPin ? "Kolom \"{$list->title}\" disematkan di kiri." : "Sematan kolom \"{$list->title}\" dilepas.",
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ]);
    }

    // POST /api/web/workspace/lists/{id}/watch
    public function toggleWatchList(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin mengakses kolom Workspace.')) {
            return $denied;
        }

        if (! $this->supportsListExtendedColumns()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kolom watcher_ids belum tersedia di database. Jalankan SQL migrasi terlebih dahulu.',
            ], 422);
        }

        $userId = (int) ($request->user()?->id ?? 0);
        $list = WorkspaceList::findOrFail($id);

        $watchers = is_array($list->watcher_ids) ? array_map('intval', $list->watcher_ids) : [];
        if (in_array($userId, $watchers, true)) {
            $watchers = array_values(array_filter($watchers, fn ($uid) => $uid !== $userId));
            $isWatching = false;
        } else {
            $watchers[] = $userId;
            $isWatching = true;
        }

        $list->update(['watcher_ids' => array_values(array_unique($watchers))]);

        $board = WorkspaceBoard::findOrFail($list->board_id);

        return response()->json([
            'status' => 'success',
            'message' => $isWatching
                ? "Anda kini memantau (Watch) kolom \"{$list->title}\"."
                : "Berhenti memantau kolom \"{$list->title}\".",
            'data' => $this->formatBoardPayload($board, $userId),
        ]);
    }

    // POST /api/web/workspace/lists/{id}/automation
    public function saveListAutomation(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengatur Automation di Workspace.')) {
            return $denied;
        }

        if (! $this->supportsListExtendedColumns()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kolom automation_rules belum tersedia di database. Jalankan SQL migrasi terlebih dahulu.',
            ], 422);
        }

        $validated = $request->validate([
            'mode' => 'required|in:add,remove',
            'rule_id' => 'nullable|string|max:80',
            'trigger' => 'required_if:mode,add|in:when_card_added,daily_sort,monday_sort',
            'action_type' => 'required_if:mode,add|in:add_label,assign_member,mark_complete,sort_by',
            'action_value' => 'nullable|string|max:120',
            'label' => 'nullable|string|max:200',
            'run_now' => 'nullable|boolean',
        ]);

        $list = WorkspaceList::findOrFail($id);
        $rules = is_array($list->automation_rules) ? $list->automation_rules : [];

        if ($validated['mode'] === 'remove' && ! empty($validated['rule_id'])) {
            $rules = array_values(array_filter(
                $rules,
                fn ($r) => (string) ($r['id'] ?? '') !== (string) $validated['rule_id']
            ));
            $summary = "Menghapus aturan Automation pada kolom \"{$list->title}\"";
        } else {
            $newRule = [
                'id' => 'rule_'.Str::random(8),
                'trigger' => $validated['trigger'],
                'action_type' => $validated['action_type'],
                'action_value' => $validated['action_value'] ?? null,
                'label' => trim((string) ($validated['label'] ?? '')) ?: "{$validated['trigger']} -> {$validated['action_type']}",
                'enabled' => true,
                'last_run_date' => null,
            ];

            if (in_array($validated['trigger'], ['daily_sort', 'monday_sort'], true)) {
                $rules = array_values(array_filter(
                    $rules,
                    fn ($r) => ($r['trigger'] ?? '') !== $validated['trigger']
                ));
            }

            if (! empty($validated['run_now']) && $validated['action_type'] === 'sort_by' && ! empty($validated['action_value'])) {
                $this->applySortCardsInList($list->id, (string) $validated['action_value']);
                $newRule['last_run_date'] = now()->toDateString();
            }

            $rules[] = $newRule;
            $summary = "Menambahkan Automation pada kolom \"{$list->title}\": {$newRule['label']}";
        }

        $list->update(['automation_rules' => $rules]);

        $this->recordActivity(
            $list->board_id,
            $request->user()?->id,
            'UPDATE_LIST',
            'list',
            $list->title,
            $summary,
            [['field' => 'automation_rules', 'label' => 'Automation', 'before' => null, 'after' => $summary]],
            $list->id
        );

        $board = WorkspaceBoard::findOrFail($list->board_id);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan Automation berhasil disimpan.',
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ]);
    }

    // POST /api/web/workspace/lists/{id}/archive
    public function archiveList(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless(['U', 'D'], 'Akses ditolak: Anda tidak memiliki izin mengarsipkan kolom di Workspace.')) {
            return $denied;
        }

        $list = WorkspaceList::findOrFail($id);

        if (! $this->supportsListExtendedColumns()) {
            return $this->destroyList($request, $id);
        }

        $list->update(['is_archived' => true, 'is_pinned' => false]);

        $this->recordActivity(
            $list->board_id,
            $request->user()?->id,
            'UPDATE_LIST',
            'list',
            $list->title,
            "Mengarsipkan kolom \"{$list->title}\"",
            [['field' => 'is_archived', 'label' => 'Arsip Kolom', 'before' => 'Aktif', 'after' => 'Diarsipkan']],
            $list->id
        );

        $board = WorkspaceBoard::findOrFail($list->board_id);

        return response()->json([
            'status' => 'success',
            'message' => "Kolom \"{$list->title}\" berhasil diarsipkan.",
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ]);
    }

    // POST /api/web/workspace/lists/{id}/restore
    public function restoreList(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin memulihkan kolom Workspace.')) {
            return $denied;
        }

        $list = WorkspaceList::findOrFail($id);
        if ($this->supportsListExtendedColumns()) {
            $list->update(['is_archived' => false]);
        }

        $board = WorkspaceBoard::findOrFail($list->board_id);

        return response()->json([
            'status' => 'success',
            'message' => "Kolom \"{$list->title}\" berhasil dikembalikan ke papan.",
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ]);
    }

    // POST /api/web/workspace/lists/{id}/archive-all-cards
    public function archiveAllCards(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless(['U', 'D'], 'Akses ditolak: Anda tidak memiliki izin mengarsipkan kartu di Workspace.')) {
            return $denied;
        }

        $list = WorkspaceList::findOrFail($id);

        if (! $this->supportsCardArchivedColumn()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kolom is_archived belum tersedia di tabel workspace_cards. Jalankan SQL migrasi terlebih dahulu.',
            ], 422);
        }

        $count = WorkspaceCard::where('list_id', $list->id)
            ->where('is_archived', false)
            ->update(['is_archived' => true]);

        if ($count > 0) {
            $this->recordActivity(
                $list->board_id,
                $request->user()?->id,
                'UPDATE_LIST',
                'list',
                $list->title,
                "Mengarsipkan seluruh kartu ({$count} kartu) di kolom \"{$list->title}\"",
                [['field' => 'archive_cards', 'label' => 'Arsip Semua Kartu', 'before' => "{$count} kartu aktif", 'after' => 'Diarsipkan']],
                $list->id
            );
        }

        $board = WorkspaceBoard::findOrFail($list->board_id);

        return response()->json([
            'status' => 'success',
            'message' => $count > 0
                ? "{$count} kartu di kolom \"{$list->title}\" berhasil diarsipkan."
                : 'Tidak ada kartu aktif di kolom ini.',
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ]);
    }

    // POST /api/web/workspace/cards/{id}/restore
    public function restoreCard(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin memulihkan kartu Workspace.')) {
            return $denied;
        }

        $card = WorkspaceCard::findOrFail($id);
        if ($this->supportsCardArchivedColumn()) {
            $card->update(['is_archived' => false]);
        }

        $board = WorkspaceBoard::findOrFail($card->board_id);

        return response()->json([
            'status' => 'success',
            'message' => "Kartu \"{$card->title}\" berhasil dikembalikan.",
            'data' => $this->formatBoardPayload($board, $request->user()?->id),
        ]);
    }

    // ==================== CARDS (MENERIMA TEKS, LINK/URL APAPUN, & SEMUA FORMAT FILE *.*) ====================

    // POST /api/web/workspace/lists/{listId}/cards
    public function storeCard(Request $request, int $listId): JsonResponse
    {
        if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin menambahkan kartu di Workspace.')) {
            return $denied;
        }

        $list = WorkspaceList::findOrFail($listId);

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'reference_code' => 'nullable|string|max:100',
            'due_date' => 'nullable|date',
            'labels' => 'nullable|array',
            'assignee_ids' => 'nullable|array',
            'link_url' => 'nullable|string|max:2000',
            'link_title' => 'nullable|string|max:255',
            'files' => 'nullable|array',
            'files.*' => 'file|max:51200', // Semua tipe/ekstensi file (*.*) diterima hingga 50MB
        ]);

        $rawTitle = trim((string) ($validated['title'] ?? ''));
        $rawLink = trim((string) ($validated['link_url'] ?? ''));
        $uploadedFiles = $request->file('files') ?? [];

        if ($rawLink === '' && $this->isLikelyUrl($rawTitle)) {
            $rawLink = $rawTitle;
        }

        if ($rawTitle === '') {
            if ($rawLink !== '') {
                $normUrl = $this->normalizeUrl($rawLink);
                $rawTitle = trim((string) ($validated['link_title'] ?? '')) ?: $this->deriveLinkLabel($normUrl);
            } elseif (! empty($uploadedFiles)) {
                $rawTitle = $uploadedFiles[0]->getClientOriginalName();
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Masukkan judul kartu, tautan/URL, atau lampirkan minimal 1 file.',
                ], 422);
            }
        }

        $disk = $this->resolveDisk();

        DB::beginTransaction();
        try {
            $count = WorkspaceCard::where('list_id', $list->id)
                ->when($this->supportsCardArchivedColumn(), fn ($q) => $q->where('is_archived', false))
                ->count();
            $maxPos = (int) WorkspaceCard::where('list_id', $list->id)
                ->when($this->supportsCardArchivedColumn(), fn ($q) => $q->where('is_archived', false))
                ->max('position');

            $card = WorkspaceCard::create([
                'board_id' => $list->board_id,
                'list_id' => $list->id,
                'title' => Str::limit($rawTitle, 250, ''),
                'description' => $validated['description'] ?? '',
                'reference_code' => $validated['reference_code'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'labels' => $validated['labels'] ?? [],
                'assignee_ids' => $validated['assignee_ids'] ?? [],
                'position' => $count > 0 ? $maxPos + 1 : 0,
                'created_by' => $request->user()?->id,
            ]);

            $activityChanges = [
                ['field' => 'list', 'label' => 'Kolom', 'before' => null, 'after' => $list->title],
                ['field' => 'title', 'label' => 'Judul Kartu', 'before' => null, 'after' => $card->title],
            ];

            if ($rawLink !== '') {
                $normalizedUrl = $this->normalizeUrl($rawLink);
                $linkLabel = trim((string) ($validated['link_title'] ?? '')) ?: $this->deriveLinkLabel($normalizedUrl);

                WorkspaceAttachment::create([
                    'card_id' => $card->id,
                    'attachment_type' => 'link',
                    'file_name' => $linkLabel,
                    'file_path' => $normalizedUrl,
                    'disk' => 'url',
                    'mime_type' => 'text/uri-list',
                    'file_size' => 0,
                    'is_image' => false,
                    'uploaded_by' => $request->user()?->id,
                ]);

                $activityChanges[] = ['field' => 'link', 'label' => 'Tautan / URL', 'before' => null, 'after' => "{$linkLabel} ({$normalizedUrl})"];
            }

            $uploadedNames = [];
            foreach ($uploadedFiles as $file) {
                $origName = $file->getClientOriginalName();
                $mime = $file->getClientMimeType() ?: 'application/octet-stream';
                $size = (int) $file->getSize();
                $isImage = str_starts_with(strtolower($mime), 'image/');
                $path = $this->saveUploadedFile($file, $disk);

                $att = WorkspaceAttachment::create([
                    'card_id' => $card->id,
                    'attachment_type' => 'file',
                    'file_name' => $origName,
                    'file_path' => $path,
                    'disk' => $disk,
                    'mime_type' => $mime,
                    'file_size' => $size,
                    'is_image' => $isImage,
                    'uploaded_by' => $request->user()?->id,
                ]);

                if ($isImage && ! $card->cover_attachment_id) {
                    $card->update(['cover_attachment_id' => $att->id]);
                }

                $uploadedNames[] = $origName;
            }

            if (! empty($uploadedNames)) {
                $activityChanges[] = ['field' => 'files', 'label' => 'File Diunggah', 'before' => null, 'after' => implode(', ', $uploadedNames)];
            }

            WorkspaceComment::create([
                'card_id' => $card->id,
                'user_id' => $request->user()?->id,
                'body' => "Menambahkan kartu ini ke kolom \"{$list->title}\".",
                'is_system' => true,
            ]);

            $this->recordActivity(
                $list->board_id,
                $request->user()?->id,
                'CREATE_CARD',
                'card',
                $card->title,
                "Menambahkan kartu \"{$card->title}\" ke kolom \"{$list->title}\"",
                $activityChanges,
                $list->id,
                $card->id
            );

            $this->runCardAddedAutomations($list, $card);

            DB::commit();

            $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

            return response()->json([
                'status' => 'success',
                'message' => 'Kartu berhasil ditambahkan.',
                'data' => $this->formatCard($card),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menambahkan kartu: '.$e->getMessage(),
            ], 500);
        }
    }

    // PUT /api/web/workspace/cards/{id}
    public function updateCard(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah kartu di Workspace.')) {
            return $denied;
        }

        $card = WorkspaceCard::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'reference_code' => 'nullable|string|max:100',
            'labels' => 'nullable|array',
            'assignee_ids' => 'nullable|array',
            'assignee_ids.*' => 'integer',
            'due_date' => 'nullable|date',
            'is_completed' => 'sometimes|boolean',
            'cover_attachment_id' => 'nullable|integer',
        ]);

        $changes = [];
        $summaryParts = [];

        if (isset($validated['title']) && trim($validated['title']) !== $card->title) {
            $changes[] = ['field' => 'title', 'label' => 'Judul Kartu', 'before' => $card->title, 'after' => trim($validated['title'])];
            $summaryParts[] = 'judul';
        }
        if (array_key_exists('description', $validated) && (string) ($validated['description'] ?? '') !== (string) ($card->description ?? '')) {
            $changes[] = [
                'field' => 'description',
                'label' => 'Deskripsi & Catatan',
                'before' => ($card->description ?? '') !== '' ? Str::limit($card->description, 160) : '(kosong)',
                'after' => ($validated['description'] ?? '') !== '' ? Str::limit($validated['description'], 160) : '(kosong)',
            ];
            $summaryParts[] = 'deskripsi';
        }
        if (array_key_exists('reference_code', $validated) && (string) ($validated['reference_code'] ?? '') !== (string) ($card->reference_code ?? '')) {
            $changes[] = [
                'field' => 'reference_code',
                'label' => 'Nomor Referensi ERP',
                'before' => $card->reference_code ?: '(kosong)',
                'after' => $validated['reference_code'] ?: '(kosong)',
            ];
            $summaryParts[] = 'nomor referensi';
        }
        if (array_key_exists('due_date', $validated) && (string) ($validated['due_date'] ?? '') !== (string) ($card->due_date ?? '')) {
            $changes[] = [
                'field' => 'due_date',
                'label' => 'Tenggat Waktu',
                'before' => $card->due_date ?: '(tidak ada)',
                'after' => $validated['due_date'] ?: '(dihapus)',
            ];
            $summaryParts[] = 'tenggat waktu';
        }
        if (array_key_exists('is_completed', $validated) && (bool) $validated['is_completed'] !== (bool) $card->is_completed) {
            $changes[] = [
                'field' => 'is_completed',
                'label' => 'Status Selesai',
                'before' => $card->is_completed ? 'Selesai' : 'Belum Selesai',
                'after' => $validated['is_completed'] ? 'Selesai' : 'Belum Selesai',
            ];
            $summaryParts[] = 'status selesai';
        }
        if (array_key_exists('labels', $validated)) {
            $oldLabels = is_array($card->labels) ? $card->labels : [];
            $newLabels = is_array($validated['labels']) ? $validated['labels'] : [];
            if ($oldLabels != $newLabels) {
                $changes[] = [
                    'field' => 'labels',
                    'label' => 'Label Kategori',
                    'before' => ! empty($oldLabels) ? implode(', ', $oldLabels) : '(kosong)',
                    'after' => ! empty($newLabels) ? implode(', ', $newLabels) : '(kosong)',
                ];
                $summaryParts[] = 'label';
            }
        }
        if (array_key_exists('assignee_ids', $validated)) {
            $oldIds = is_array($card->assignee_ids) ? array_map('intval', $card->assignee_ids) : [];
            $newIds = is_array($validated['assignee_ids']) ? array_map('intval', $validated['assignee_ids']) : [];
            if ($oldIds != $newIds) {
                $allIds = array_unique(array_merge($oldIds, $newIds));
                $names = ! empty($allIds)
                    ? User::whereIn('id', $allIds)->get(['id', 'name', 'full_name'])->mapWithKeys(fn ($u) => [$u->id => $u->full_name ?: $u->name])->all()
                    : [];
                $oldNames = array_map(fn ($uid) => $names[$uid] ?? "User #{$uid}", $oldIds);
                $newNames = array_map(fn ($uid) => $names[$uid] ?? "User #{$uid}", $newIds);
                $changes[] = [
                    'field' => 'assignee_ids',
                    'label' => 'PIC / Anggota',
                    'before' => ! empty($oldNames) ? implode(', ', $oldNames) : '(kosong)',
                    'after' => ! empty($newNames) ? implode(', ', $newNames) : '(kosong)',
                ];
                $summaryParts[] = 'anggota PIC';
            }
        }
        if (array_key_exists('cover_attachment_id', $validated) && (int) ($validated['cover_attachment_id'] ?? 0) !== (int) ($card->cover_attachment_id ?? 0)) {
            $changes[] = [
                'field' => 'cover_attachment_id',
                'label' => 'Cover Kartu',
                'before' => $card->cover_attachment_id ? 'Ada Cover' : 'Tanpa Cover',
                'after' => $validated['cover_attachment_id'] ? 'Cover Diperbarui' : 'Cover Dihapus',
            ];
            $summaryParts[] = 'cover kartu';
        }

        $card->update($validated);

        if (! empty($changes)) {
            $changedList = implode(', ', array_unique($summaryParts));
            $this->recordActivity(
                $card->board_id,
                $request->user()?->id,
                'UPDATE_CARD',
                'card',
                $card->title,
                "Mengubah {$changedList} pada kartu \"{$card->title}\"",
                $changes,
                $card->list_id,
                $card->id
            );
        }

        $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status' => 'success',
            'message' => 'Perubahan kartu tersimpan.',
            'data' => $this->formatCard($card),
        ]);
    }

    // POST /api/web/workspace/cards/{id}/move
    public function moveCard(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin memindahkan kartu di Workspace.')) {
            return $denied;
        }

        $validated = $request->validate([
            'target_list_id' => 'required|exists:workspace_lists,id',
            'target_position' => 'required|integer|min:0',
        ]);

        $card = WorkspaceCard::findOrFail($id);
        $oldListId = (int) $card->list_id;
        $oldPos = (int) $card->position;
        $newListId = (int) $validated['target_list_id'];
        $targetPos = (int) $validated['target_position'];
        $targetList = WorkspaceList::findOrFail($newListId);

        DB::transaction(function () use ($card, $oldListId, $oldPos, $newListId, $targetPos, $targetList, $request) {
            if ($oldListId === $newListId) {
                $siblings = WorkspaceCard::where('list_id', $newListId)
                    ->where('id', '!=', $card->id)
                    ->when($this->supportsCardArchivedColumn(), fn ($q) => $q->where('is_archived', false))
                    ->orderBy('position')
                    ->orderBy('id')
                    ->get();

                $ordered = $siblings->values()->all();
                $insertIdx = min($targetPos, count($ordered));
                array_splice($ordered, $insertIdx, 0, [$card]);

                foreach ($ordered as $idx => $item) {
                    WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
                }

                if ($oldPos !== $insertIdx) {
                    $this->recordActivity(
                        $targetList->board_id,
                        $request->user()?->id,
                        'MOVE_CARD',
                        'card',
                        $card->title,
                        "Mengubah urutan kartu \"{$card->title}\" di kolom \"{$targetList->title}\"",
                        [[
                            'field' => 'position',
                            'label' => "Posisi di \"{$targetList->title}\"",
                            'before' => 'Urutan #'.($oldPos + 1),
                            'after' => 'Urutan #'.($insertIdx + 1),
                        ]],
                        $newListId,
                        $card->id
                    );
                }
            } else {
                $oldList = WorkspaceList::find($oldListId);

                $oldSiblings = WorkspaceCard::where('list_id', $oldListId)
                    ->where('id', '!=', $card->id)
                    ->when($this->supportsCardArchivedColumn(), fn ($q) => $q->where('is_archived', false))
                    ->orderBy('position')
                    ->orderBy('id')
                    ->get();
                foreach ($oldSiblings as $idx => $item) {
                    WorkspaceCard::where('id', $item->id)->update(['position' => $idx]);
                }

                $newSiblings = WorkspaceCard::where('list_id', $newListId)
                    ->when($this->supportsCardArchivedColumn(), fn ($q) => $q->where('is_archived', false))
                    ->orderBy('position')
                    ->orderBy('id')
                    ->get();

                $ordered = $newSiblings->values()->all();
                $insertIdx = min($targetPos, count($ordered));
                array_splice($ordered, $insertIdx, 0, [$card]);

                foreach ($ordered as $idx => $item) {
                    WorkspaceCard::where('id', $item->id)->update([
                        'list_id' => $newListId,
                        'board_id' => $targetList->board_id,
                        'position' => $idx,
                    ]);
                }

                $card->refresh();
                $this->runCardAddedAutomations($targetList, $card);

                $fromName = $oldList ? $oldList->title : 'kolom lain';
                WorkspaceComment::create([
                    'card_id' => $card->id,
                    'user_id' => $request->user()?->id,
                    'body' => "Memindahkan kartu dari \"{$fromName}\" ke \"{$targetList->title}\".",
                    'is_system' => true,
                ]);

                $this->recordActivity(
                    $targetList->board_id,
                    $request->user()?->id,
                    'MOVE_CARD',
                    'card',
                    $card->title,
                    "Memindahkan kartu \"{$card->title}\" dari \"{$fromName}\" ke \"{$targetList->title}\"",
                    [['field' => 'list_id', 'label' => 'Perpindahan Kolom', 'before' => $fromName, 'after' => $targetList->title]],
                    $newListId,
                    $card->id
                );
            }
        });

        $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status' => 'success',
            'data' => $this->formatCard($card),
        ]);
    }

    // DELETE /api/web/workspace/cards/{id}
    public function destroyCard(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus kartu di Workspace.')) {
            return $denied;
        }

        $card = WorkspaceCard::with(['attachments', 'list:id,title'])->findOrFail($id);
        $boardId = $card->board_id;
        $listTitle = $card->list?->title ?? '-';
        $cardTitle = $card->title;

        foreach ($card->attachments as $att) {
            if (($att->attachment_type ?: 'file') === 'file') {
                try {
                    Storage::disk($att->disk ?: 'public')->delete($att->file_path);
                } catch (\Throwable $e) {
                }
            }
        }

        $card->delete();

        $this->recordActivity(
            $boardId,
            $request->user()?->id,
            'DELETE_CARD',
            'card',
            $cardTitle,
            "Menghapus kartu \"{$cardTitle}\" dari kolom \"{$listTitle}\"",
            [['field' => 'card', 'label' => 'Kartu Dihapus', 'before' => "{$cardTitle} (Kolom: {$listTitle})", 'after' => null]]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Kartu berhasil dihapus.',
        ]);
    }

    // ==================== ATTACHMENTS (SEMUA JENIS FILE *.* & LINK/URL APAPUN) ====================

    // POST /api/web/workspace/cards/{cardId}/attachments
    public function uploadAttachment(Request $request, int $cardId): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin mengunggah lampiran di Workspace.')) {
            return $denied;
        }

        $card = WorkspaceCard::findOrFail($cardId);

        $request->validate([
            'files' => 'required|array|min:1',
            'files.*' => 'required|file|max:51200',
        ]);

        $disk = $this->resolveDisk();
        $created = [];

        DB::beginTransaction();
        try {
            foreach ($request->file('files') as $file) {
                $origName = $file->getClientOriginalName();
                $mime = $file->getClientMimeType() ?: 'application/octet-stream';
                $size = (int) $file->getSize();
                $isImage = str_starts_with(strtolower($mime), 'image/');
                $path = $this->saveUploadedFile($file, $disk);

                $att = WorkspaceAttachment::create([
                    'card_id' => $card->id,
                    'attachment_type' => 'file',
                    'file_name' => $origName,
                    'file_path' => $path,
                    'disk' => $disk,
                    'mime_type' => $mime,
                    'file_size' => $size,
                    'is_image' => $isImage,
                    'uploaded_by' => $request->user()?->id,
                ]);

                if ($isImage && ! $card->cover_attachment_id) {
                    $card->update(['cover_attachment_id' => $att->id]);
                }

                $created[] = $att->file_name;
            }

            $fileListText = implode(', ', $created);

            WorkspaceComment::create([
                'card_id' => $card->id,
                'user_id' => $request->user()?->id,
                'body' => 'Mengunggah lampiran: '.$fileListText,
                'is_system' => true,
            ]);

            $this->recordActivity(
                $card->board_id,
                $request->user()?->id,
                'UPLOAD_FILE',
                'attachment',
                $card->title,
                'Mengunggah '.count($created)." file ke kartu \"{$card->title}\"",
                [['field' => 'attachments', 'label' => 'File Diunggah', 'before' => null, 'after' => $fileListText]],
                $card->list_id,
                $card->id
            );

            DB::commit();

            $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

            return response()->json([
                'status' => 'success',
                'message' => count($created).' file berhasil diunggah.',
                'data' => $this->formatCard($card),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengunggah file: '.$e->getMessage(),
            ], 500);
        }
    }

    // POST /api/web/workspace/cards/{cardId}/links (Tambah Link Docs, Slides, Sheets, Drive, URL apapun)
    public function storeLinkAttachment(Request $request, int $cardId): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin menambahkan tautan di Workspace.')) {
            return $denied;
        }

        $card = WorkspaceCard::findOrFail($cardId);

        $validated = $request->validate([
            'url' => 'required|string|max:2000',
            'title' => 'nullable|string|max:255',
        ]);

        $url = $this->normalizeUrl($validated['url']);
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Format tautan / URL tidak valid.',
            ], 422);
        }

        $label = trim((string) ($validated['title'] ?? '')) ?: $this->deriveLinkLabel($url);

        DB::beginTransaction();
        try {
            WorkspaceAttachment::create([
                'card_id' => $card->id,
                'attachment_type' => 'link',
                'file_name' => $label,
                'file_path' => $url,
                'disk' => 'url',
                'mime_type' => 'text/uri-list',
                'file_size' => 0,
                'is_image' => false,
                'uploaded_by' => $request->user()?->id,
            ]);

            WorkspaceComment::create([
                'card_id' => $card->id,
                'user_id' => $request->user()?->id,
                'body' => "Menambahkan tautan: {$label} ({$url})",
                'is_system' => true,
            ]);

            $this->recordActivity(
                $card->board_id,
                $request->user()?->id,
                'ADD_LINK',
                'attachment',
                $card->title,
                "Menambahkan tautan \"{$label}\" ke kartu \"{$card->title}\"",
                [['field' => 'link', 'label' => 'Tautan / URL', 'before' => null, 'after' => "{$label} ({$url})"]],
                $card->list_id,
                $card->id
            );

            DB::commit();

            $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

            return response()->json([
                'status' => 'success',
                'message' => 'Tautan berhasil ditambahkan.',
                'data' => $this->formatCard($card),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menambahkan tautan: '.$e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/workspace/attachments/{id}
    public function destroyAttachment(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus lampiran di Workspace.')) {
            return $denied;
        }

        $att = WorkspaceAttachment::findOrFail($id);
        $card = WorkspaceCard::findOrFail($att->card_id);
        $attName = $att->file_name;
        $isLink = ($att->attachment_type ?: 'file') === 'link';

        if (! $isLink) {
            try {
                Storage::disk($att->disk ?: 'public')->delete($att->file_path);
            } catch (\Throwable $e) {
            }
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

        $this->recordActivity(
            $card->board_id,
            $request->user()?->id,
            'DELETE_ATTACHMENT',
            'attachment',
            $card->title,
            'Menghapus '.($isLink ? 'tautan' : 'file')." \"{$attName}\" dari kartu \"{$card->title}\"",
            [['field' => 'attachments', 'label' => $isLink ? 'Tautan Dihapus' : 'File Dihapus', 'before' => $attName, 'after' => null]],
            $card->list_id,
            $card->id
        );

        $card->refresh()->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status' => 'success',
            'message' => 'Lampiran berhasil dihapus.',
            'data' => $this->formatCard($card),
        ]);
    }

    // ==================== CHECKLISTS ====================

    // POST /api/web/workspace/cards/{cardId}/checklists
    public function storeChecklist(Request $request, int $cardId): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin menambahkan checklist di Workspace.')) {
            return $denied;
        }

        $card = WorkspaceCard::findOrFail($cardId);
        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $maxPos = (int) WorkspaceChecklist::where('card_id', $card->id)->max('position');
        $count = WorkspaceChecklist::where('card_id', $card->id)->count();
        $title = trim($validated['title']);

        WorkspaceChecklist::create([
            'card_id' => $card->id,
            'title' => $title,
            'is_done' => false,
            'position' => $count > 0 ? $maxPos + 1 : 0,
        ]);

        $this->recordActivity(
            $card->board_id,
            $request->user()?->id,
            'ADD_CHECKLIST',
            'checklist',
            $card->title,
            "Menambahkan checklist \"{$title}\" pada kartu \"{$card->title}\"",
            [['field' => 'checklist', 'label' => 'Item Checklist', 'before' => null, 'after' => $title]],
            $card->list_id,
            $card->id
        );

        $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status' => 'success',
            'data' => $this->formatCard($card),
        ], 201);
    }

    // PUT /api/web/workspace/checklists/{id}
    public function updateChecklist(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah checklist di Workspace.')) {
            return $denied;
        }

        $item = WorkspaceChecklist::findOrFail($id);
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'is_done' => 'sometimes|boolean',
        ]);

        $oldDone = (bool) $item->is_done;
        $item->update($validated);

        $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
            ->findOrFail($item->card_id);

        if (array_key_exists('is_done', $validated) && (bool) $validated['is_done'] !== $oldDone) {
            $this->recordActivity(
                $card->board_id,
                $request->user()?->id,
                'UPDATE_CHECKLIST',
                'checklist',
                $card->title,
                ($validated['is_done'] ? 'Mencentang' : 'Membatalkan centang')." checklist \"{$item->title}\" di kartu \"{$card->title}\"",
                [[
                    'field' => 'checklist',
                    'label' => "Checklist: {$item->title}",
                    'before' => $oldDone ? 'Selesai' : 'Belum Selesai',
                    'after' => $validated['is_done'] ? 'Selesai' : 'Belum Selesai',
                ]],
                $card->list_id,
                $card->id
            );
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->formatCard($card),
        ]);
    }

    // DELETE /api/web/workspace/checklists/{id}
    public function destroyChecklist(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus checklist di Workspace.')) {
            return $denied;
        }

        $item = WorkspaceChecklist::findOrFail($id);
        $cardId = $item->card_id;
        $title = $item->title;
        $item->delete();

        $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
            ->findOrFail($cardId);

        $this->recordActivity(
            $card->board_id,
            $request->user()?->id,
            'DELETE_CHECKLIST',
            'checklist',
            $card->title,
            "Menghapus checklist \"{$title}\" dari kartu \"{$card->title}\"",
            [['field' => 'checklist', 'label' => 'Checklist Dihapus', 'before' => $title, 'after' => null]],
            $card->list_id,
            $card->id
        );

        return response()->json([
            'status' => 'success',
            'data' => $this->formatCard($card),
        ]);
    }

    // ==================== COMMENTS ====================

    // POST /api/web/workspace/cards/{cardId}/comments
    public function storeComment(Request $request, int $cardId): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin menulis komentar di Workspace.')) {
            return $denied;
        }

        $card = WorkspaceCard::findOrFail($cardId);
        $validated = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        $body = trim($validated['body']);

        WorkspaceComment::create([
            'card_id' => $card->id,
            'user_id' => $request->user()?->id,
            'body' => $body,
            'is_system' => false,
        ]);

        $this->recordActivity(
            $card->board_id,
            $request->user()?->id,
            'ADD_COMMENT',
            'comment',
            $card->title,
            "Menulis komentar pada kartu \"{$card->title}\"",
            [['field' => 'comment', 'label' => 'Isi Komentar', 'before' => null, 'after' => Str::limit($body, 200)]],
            $card->list_id,
            $card->id
        );

        $card->load(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name']);

        return response()->json([
            'status' => 'success',
            'data' => $this->formatCard($card),
        ], 201);
    }

    // DELETE /api/web/workspace/comments/{id}
    public function destroyComment(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus komentar di Workspace.')) {
            return $denied;
        }

        $comment = WorkspaceComment::findOrFail($id);
        $cardId = $comment->card_id;
        $body = $comment->body;
        $comment->delete();

        $card = WorkspaceCard::with(['attachments.uploader:id,name,full_name', 'checklists', 'comments.user:id,name,full_name'])
            ->findOrFail($cardId);

        $this->recordActivity(
            $card->board_id,
            $request->user()?->id,
            'DELETE_COMMENT',
            'comment',
            $card->title,
            "Menghapus komentar pada kartu \"{$card->title}\"",
            [['field' => 'comment', 'label' => 'Komentar Dihapus', 'before' => Str::limit($body, 160), 'after' => null]],
            $card->list_id,
            $card->id
        );

        return response()->json([
            'status' => 'success',
            'data' => $this->formatCard($card),
        ]);
    }
}
