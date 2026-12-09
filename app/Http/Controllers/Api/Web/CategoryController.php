<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Category;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;

// class CategoryController extends Controller
// {
//     // GET /api/web/categories
//     public function index(): JsonResponse
//     {
//         $categories = Category::orderBy('name', 'asc')->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'categories' => $categories,
//             ],
//         ]);
//     }

//     // POST /api/web/categories
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'name'        => 'required|string|max:100|unique:categories,name',
//             'description' => 'nullable|string',
//         ]);

//         try {
//             $category = Category::create($validated);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kategori berhasil disimpan.',
//                 'data'    => $category,
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Kategori dengan nama tersebut mungkin sudah ada.',
//             ], 500);
//         }
//     }

//     // PUT /api/web/categories/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         $category = Category::findOrFail($id);

//         $validated = $request->validate([
//             'name'        => 'required|string|max:100|unique:categories,name,' . $category->id,
//             'description' => 'nullable|string',
//         ]);

//         try {
//             $category->update($validated);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kategori berhasil diperbarui.',
//                 'data'    => $category->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mengupdate kategori.',
//             ], 500);
//         }
//     }

//     // DELETE /api/web/categories/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         try {
//             $category = Category::findOrFail($id);
//             $category->delete();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kategori berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus kategori. Data ini mungkin terikat dengan tabel produk.',
//             ], 422);
//         }
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    private const CACHE_KEY = 'api_web_categories_v1';

    private function clearRelatedCaches(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('api_web_dashboard_v2');

        foreach ([
            'api_web_products_ver',
            'api_web_inventory_ver',
        ] as $verKey) {
            Cache::put($verKey, (int) Cache::get($verKey, 1) + 1, now()->addDays(7));
        }
    }

    // GET /api/web/categories
    public function index(Request $request): JsonResponse
    {
        if ($request->boolean('refresh')) {
            Cache::forget(self::CACHE_KEY);
        }

        $categories = Cache::remember(self::CACHE_KEY, now()->addMinutes(5), function () {
            return DB::table('categories')
                ->orderBy('name', 'asc')
                ->get(['id', 'name', 'description'])
                ->map(fn($c) => [
                    'id'          => (int) $c->id,
                    'name'        => $c->name,
                    'description' => $c->description,
                ])
                ->values();
        });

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
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Kategori berhasil disimpan.',
                'data'    => [
                    'id'          => (int) $category->id,
                    'name'        => $category->name,
                    'description' => $category->description,
                ],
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
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Kategori berhasil diperbarui.',
                'data'    => [
                    'id'          => (int) $category->id,
                    'name'        => $category->name,
                    'description' => $category->description,
                ],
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
            $this->clearRelatedCaches();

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
