<?php

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // GET /api/web/categories
    public function index(): JsonResponse
    {
        $categories = Category::orderBy('name', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'categories' => $categories,
            ],
        ]);
    }

    // POST /api/web/categories
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string',
        ]);

        try {
            $category = Category::create($validated);

            return response()->json([
                'status'  => 'success',
                'message' => 'Kategori berhasil disimpan.',
                'data'    => $category,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kategori dengan nama tersebut mungkin sudah ada.',
            ], 500);
        }
    }

    // PUT /api/web/categories/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'required|string|max:100|unique:categories,name,' . $category->id,
            'description' => 'nullable|string',
        ]);

        try {
            $category->update($validated);

            return response()->json([
                'status'  => 'success',
                'message' => 'Kategori berhasil diperbarui.',
                'data'    => $category->fresh(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengupdate kategori.',
            ], 500);
        }
    }

    // DELETE /api/web/categories/{id}
    public function destroy(int $id): JsonResponse
    {
        try {
            $category = Category::findOrFail($id);
            $category->delete();

            return response()->json([
                'status'  => 'success',
                'message' => 'Kategori berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus kategori. Data ini mungkin terikat dengan tabel produk.',
            ], 422);
        }
    }
}
