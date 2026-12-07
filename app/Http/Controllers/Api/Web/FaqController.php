<?php

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stichoza\GoogleTranslate\GoogleTranslate;

class FaqController extends Controller
{
    private function canManage(Request $request): bool
    {
        $role = $request->user()->role ?? 'Staff';
        return in_array($role, ['Admin', 'Direktur', 'Developer']);
    }

    // GET /api/web/faqs?locale=id|en
    public function index(Request $request): JsonResponse
    {
        $faqs = Faq::orderBy('category', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        $locale = (string) $request->query('locale', app()->getLocale() ?: 'id');

        $tr = null;
        if ($locale !== 'id' && class_exists(GoogleTranslate::class)) {
            $tr = new GoogleTranslate();
            $tr->setSource('id');
            $tr->setTarget($locale);
        }

        $items = $faqs->map(function (Faq $faq) use ($tr) {
            $category = $faq->category;
            $question = $faq->question;
            $answer   = $faq->answer;

            if ($tr) {
                try {
                    $category = $tr->translate($faq->category) ?: $faq->category;
                    $question = $tr->translate($faq->question) ?: $faq->question;
                    $answer   = $tr->translate($faq->answer) ?: $faq->answer;
                } catch (\Throwable $e) {
                    // Biarkan dalam bahasa asli jika Google Translate gagal
                }
            }

            return [
                'id'           => $faq->id,
                'category'     => $category,
                'question'     => $question,
                'answer'       => $answer,
                'raw_category' => $faq->category,
                'raw_question' => $faq->question,
                'raw_answer'   => $faq->answer,
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'faqs'        => $items,
                'locale'      => $locale,
                'permissions' => [
                    'can_manage' => $this->canManage($request),
                ],
            ],
        ]);
    }

    // POST /api/web/faqs
    public function store(Request $request): JsonResponse
    {
        if (!$this->canManage($request)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Hanya Admin atau Direktur yang dapat menambah FAQ.',
            ], 403);
        }

        $validated = $request->validate([
            'category' => 'required|string|max:50',
            'question' => 'required|string',
            'answer'   => 'required|string',
        ]);

        try {
            $faq = Faq::create($validated);

            return response()->json([
                'status'  => 'success',
                'message' => 'FAQ berhasil ditambahkan!',
                'data'    => $faq,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan FAQ: ' . $e->getMessage(),
            ], 500);
        }
    }

    // PUT /api/web/faqs/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        if (!$this->canManage($request)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Hanya Admin atau Direktur yang dapat mengubah FAQ.',
            ], 403);
        }

        $faq = Faq::findOrFail($id);

        $validated = $request->validate([
            'category' => 'required|string|max:50',
            'question' => 'required|string',
            'answer'   => 'required|string',
        ]);

        try {
            $faq->update($validated);

            return response()->json([
                'status'  => 'success',
                'message' => 'FAQ berhasil diperbarui!',
                'data'    => $faq->fresh(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui FAQ: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/faqs/{id}
    public function destroy(Request $request, int $id): JsonResponse
    {
        if (!$this->canManage($request)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Hanya Admin atau Direktur yang dapat menghapus FAQ.',
            ], 403);
        }

        try {
            $faq = Faq::findOrFail($id);
            $faq->delete();

            return response()->json([
                'status'  => 'success',
                'message' => 'FAQ berhasil dihapus!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus FAQ: ' . $e->getMessage(),
            ], 500);
        }
    }
}