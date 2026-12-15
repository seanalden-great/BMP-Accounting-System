<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Purchase;
// use App\Models\Sale;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;

// class ApprovalController extends Controller
// {
//     // GET /api/web/approvals
//     public function index(): JsonResponse
//     {
//         // 1. Tarik Dokumen Penjualan (SO) yang menunggu persetujuan
//         $sales = Sale::with(['contact', 'items.product'])
//             ->where('status', 'Menunggu Persetujuan')
//             ->get()
//             ->map(function ($item) {
//                 return [
//                     'id'               => $item->id,
//                     'module'           => 'sale',
//                     'doc_type'         => 'Pesanan Penjualan (SO)',
//                     'reference_no'     => $item->reference_no ?: 'SO #' . $item->id,
//                     'date'             => $item->date,
//                     'due_date'         => $item->due_date,
//                     'person'           => $item->contact->name ?? 'Pelanggan Umum',
//                     'amount'           => (float) $item->total,
//                     'status'           => $item->status,
//                     'notes'            => $item->notes ?? '',
//                     'icon'             => 'shopping-bag',
//                     'approve_endpoint' => "/approvals/sale/{$item->id}/approve",
//                     'reject_endpoint'  => "/approvals/sale/{$item->id}/reject",
//                     'items'            => $item->items->map(fn($i) => [
//                         'product_sku'  => $i->product_sku,
//                         'product_name' => $i->product->name ?? $i->product_sku,
//                         'quantity'     => (int) $i->quantity,
//                         'unit'         => $i->product->unit ?? 'Unit',
//                         'price'        => (float) $i->price,
//                         'discount'     => (float) ($i->discount ?? 0),
//                         'sub_total'    => (float) $i->sub_total,
//                     ])->values(),
//                 ];
//             });

//         // 2. Tarik Dokumen Pembelian (PO) yang menunggu persetujuan
//         $purchases = Purchase::with(['contact', 'items.product'])
//             ->where('status', 'Menunggu Persetujuan')
//             ->get()
//             ->map(function ($item) {
//                 return [
//                     'id'               => $item->id,
//                     'module'           => 'purchase',
//                     'doc_type'         => 'Pesanan Pembelian (PO)',
//                     'reference_no'     => $item->reference_no ?: 'PO #' . $item->id,
//                     'date'             => $item->date,
//                     'due_date'         => $item->due_date,
//                     'person'           => $item->contact->name ?? 'Pemasok Umum',
//                     'amount'           => (float) $item->total,
//                     'status'           => $item->status,
//                     'notes'            => $item->notes ?? '',
//                     'icon'             => 'shopping-cart',
//                     'approve_endpoint' => "/approvals/purchase/{$item->id}/approve",
//                     'reject_endpoint'  => "/approvals/purchase/{$item->id}/reject",
//                     'items'            => $item->items->map(fn($i) => [
//                         'product_sku'  => $i->product_sku,
//                         'product_name' => $i->product->name ?? $i->product_sku,
//                         'quantity'     => (int) $i->quantity,
//                         'unit'         => $i->product->unit ?? 'Unit',
//                         'price'        => (float) $i->price,
//                         'discount'     => (float) ($i->discount ?? 0),
//                         'sub_total'    => (float) $i->sub_total,
//                     ])->values(),
//                 ];
//             });

//         // Gabungkan semua dokumen lalu urutkan dari tanggal paling lampau
//         $pendingDocuments = collect()
//             ->merge($sales)
//             ->merge($purchases)
//             ->sortBy('date')
//             ->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'pendingDocuments' => $pendingDocuments,
//                 'summary'          => [
//                     'total'           => $pendingDocuments->count(),
//                     'sales_count'     => $sales->count(),
//                     'purchases_count' => $purchases->count(),
//                 ],
//             ],
//         ]);
//     }

//     // POST /api/web/approvals/{type}/{id}/approve
//     public function approve(Request $request, string $type, int $id): JsonResponse
//     {
//         $user = $request->user();
//         if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'])) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak! Hanya Direktur, Admin, atau Developer yang berhak menyetujui dokumen ini.',
//             ], 403);
//         }

//         if (!in_array($type, ['sale', 'purchase'])) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Tipe dokumen tidak valid.',
//             ], 422);
//         }

//         $doc = $type === 'sale' ? Sale::findOrFail($id) : Purchase::findOrFail($id);

//         if ($doc->status !== 'Menunggu Persetujuan') {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.',
//             ], 422);
//         }

//         $approverName = $user->full_name ?: $user->name;
//         $doc->update([
//             'status' => 'Pesanan',
//             'notes'  => trim($doc->notes . "\n[DISETUJUI] Oleh: {$approverName} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         $label = $type === 'sale' ? 'Pesanan Penjualan (SO)' : 'Pesanan Pembelian (PO)';

//         return response()->json([
//             'status'  => 'success',
//             'message' => "{$label} berhasil DISETUJUI dan siap diproses oleh Gudang.",
//             'data'    => $doc,
//         ]);
//     }

//     // POST /api/web/approvals/{type}/{id}/reject
//     public function reject(Request $request, string $type, int $id): JsonResponse
//     {
//         $user = $request->user();
//         if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'])) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak! Hanya Direktur, Admin, atau Developer yang berhak menolak dokumen ini.',
//             ], 403);
//         }

//         if (!in_array($type, ['sale', 'purchase'])) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Tipe dokumen tidak valid.',
//             ], 422);
//         }

//         $doc = $type === 'sale' ? Sale::findOrFail($id) : Purchase::findOrFail($id);

//         if ($doc->status !== 'Menunggu Persetujuan') {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.',
//             ], 422);
//         }

//         $approverName = $user->full_name ?: $user->name;
//         $doc->update([
//             'status' => 'Ditolak',
//             'notes'  => trim($doc->notes . "\n[DITOLAK] Oleh: {$approverName} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         $label = $type === 'sale' ? 'Pesanan Penjualan (SO)' : 'Pesanan Pembelian (PO)';

//         return response()->json([
//             'status'  => 'success',
//             'message' => "{$label} telah DITOLAK secara permanen.",
//             'data'    => $doc,
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ApprovalController extends Controller
{
    private const CACHE_KEY = 'api_web_approvals_v1';

    private function clearRelatedCaches(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('api_web_dashboard_v2');
        Cache::forget('api_web_global_notifications_v2');
    }

    // GET /api/web/approvals
    public function index(Request $request): JsonResponse
    {
        if ($request->boolean('refresh')) {
            Cache::forget(self::CACHE_KEY);
        }

        $payload = Cache::remember(self::CACHE_KEY, now()->addSeconds(30), function () {
            // 1. Tarik SO menunggu persetujuan dengan 1 query JOIN (tanpa Eloquent hydration berat)
            $salesRaw = DB::table('sales')
                ->leftJoin('contacts', 'sales.contact_id', '=', 'contacts.id')
                ->where('sales.status', 'Menunggu Persetujuan')
                ->orderBy('sales.date', 'asc')
                ->get([
                    'sales.id',
                    'sales.reference_no',
                    'sales.date',
                    'sales.due_date',
                    'sales.total',
                    'sales.status',
                    'sales.notes',
                    'contacts.name as contact_name',
                ]);

            // 2. Tarik PO menunggu persetujuan dengan 1 query JOIN
            $purchasesRaw = DB::table('purchases')
                ->leftJoin('contacts', 'purchases.contact_id', '=', 'contacts.id')
                ->where('purchases.status', 'Menunggu Persetujuan')
                ->orderBy('purchases.date', 'asc')
                ->get([
                    'purchases.id',
                    'purchases.reference_no',
                    'purchases.date',
                    'purchases.due_date',
                    'purchases.total',
                    'purchases.status',
                    'purchases.notes',
                    'contacts.name as contact_name',
                ]);

            // 3. Batch load item HANYA jika ada dokumen pending (hemat query saat antrean kosong)
            $saleIds = $salesRaw->pluck('id')->all();
            $saleItemsBySale = !empty($saleIds)
                ? DB::table('sale_items')
                    ->leftJoin('products', 'sale_items.product_sku', '=', 'products.sku')
                    ->whereIn('sale_items.sale_id', $saleIds)
                    ->get([
                        'sale_items.sale_id',
                        'sale_items.product_sku',
                        'sale_items.quantity',
                        'sale_items.price',
                        'sale_items.discount',
                        'sale_items.sub_total',
                        'products.name as product_name',
                        'products.unit as product_unit',
                    ])
                    ->groupBy('sale_id')
                : collect();

            $purchaseIds = $purchasesRaw->pluck('id')->all();
            $purchaseItemsByPurchase = !empty($purchaseIds)
                ? DB::table('purchase_items')
                    ->leftJoin('products', 'purchase_items.product_sku', '=', 'products.sku')
                    ->whereIn('purchase_items.purchase_id', $purchaseIds)
                    ->get([
                        'purchase_items.purchase_id',
                        'purchase_items.product_sku',
                        'purchase_items.quantity',
                        'purchase_items.price',
                        'purchase_items.discount',
                        'purchase_items.sub_total',
                        'products.name as product_name',
                        'products.unit as product_unit',
                    ])
                    ->groupBy('purchase_id')
                : collect();

            $mapItems = fn($rows) => collect($rows)->map(fn($i) => [
                'product_sku'  => $i->product_sku,
                'product_name' => $i->product_name ?? $i->product_sku,
                'quantity'     => (int) $i->quantity,
                'unit'         => $i->product_unit ?? 'Unit',
                'price'        => (float) $i->price,
                'discount'     => (float) ($i->discount ?? 0),
                'sub_total'    => (float) $i->sub_total,
            ])->values();

            $sales = $salesRaw->map(function ($item) use ($saleItemsBySale, $mapItems) {
                return [
                    'id'               => (int) $item->id,
                    'module'           => 'sale',
                    'doc_type'         => 'Pesanan Penjualan (SO)',
                    'reference_no'     => $item->reference_no ?: 'SO #' . $item->id,
                    'date'             => $item->date,
                    'due_date'         => $item->due_date,
                    'person'           => $item->contact_name ?? 'Pelanggan Umum',
                    'amount'           => (float) $item->total,
                    'status'           => $item->status,
                    'notes'            => $item->notes ?? '',
                    'icon'             => 'shopping-bag',
                    'approve_endpoint' => "/approvals/sale/{$item->id}/approve",
                    'reject_endpoint'  => "/approvals/sale/{$item->id}/reject",
                    'items'            => $mapItems($saleItemsBySale->get($item->id, [])),
                ];
            });

            $purchases = $purchasesRaw->map(function ($item) use ($purchaseItemsByPurchase, $mapItems) {
                return [
                    'id'               => (int) $item->id,
                    'module'           => 'purchase',
                    'doc_type'         => 'Pesanan Pembelian (PO)',
                    'reference_no'     => $item->reference_no ?: 'PO #' . $item->id,
                    'date'             => $item->date,
                    'due_date'         => $item->due_date,
                    'person'           => $item->contact_name ?? 'Pemasok Umum',
                    'amount'           => (float) $item->total,
                    'status'           => $item->status,
                    'notes'            => $item->notes ?? '',
                    'icon'             => 'shopping-cart',
                    'approve_endpoint' => "/approvals/purchase/{$item->id}/approve",
                    'reject_endpoint'  => "/approvals/purchase/{$item->id}/reject",
                    'items'            => $mapItems($purchaseItemsByPurchase->get($item->id, [])),
                ];
            });

            $pendingDocuments = collect()
                ->merge($sales)
                ->merge($purchases)
                ->sortBy('date')
                ->values();

            return [
                'pendingDocuments' => $pendingDocuments,
                'summary'          => [
                    'total'           => $pendingDocuments->count(),
                    'sales_count'     => $sales->count(),
                    'purchases_count' => $purchases->count(),
                ],
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // POST /api/web/approvals/{type}/{id}/approve
    public function approve(Request $request, string $type, int $id): JsonResponse
    {
        $user = $request->user();
        if (!in_array($user->role, ['Direktur', 'Admin', 'Developer', 'HEAD/SPV'], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses Ditolak! Hanya Direktur, Admin, atau HEAD/SPV yang berhak menyetujui dokumen ini.',
            ], 403);
        }

        if (!in_array($type, ['sale', 'purchase'], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tipe dokumen tidak valid.',
            ], 422);
        }

        $doc = $type === 'sale' ? Sale::findOrFail($id) : Purchase::findOrFail($id);

        if ($doc->status !== 'Menunggu Persetujuan') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.',
            ], 422);
        }

        $approverName = $user->full_name ?: $user->name;
        $doc->update([
            'status' => 'Pesanan',
            'notes'  => trim($doc->notes . "\n[DISETUJUI] Oleh: {$approverName} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
        ]);

        $this->clearRelatedCaches();

        $label = $type === 'sale' ? 'Pesanan Penjualan (SO)' : 'Pesanan Pembelian (PO)';

        return response()->json([
            'status'  => 'success',
            'message' => "{$label} berhasil DISETUJUI dan siap diproses oleh Gudang.",
            'data'    => $doc,
        ]);
    }

    // POST /api/web/approvals/{type}/{id}/reject
    public function reject(Request $request, string $type, int $id): JsonResponse
    {
        $user = $request->user();
        if (!in_array($user->role, ['Direktur', 'Admin', 'Developer', 'HEAD/SPV'], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses Ditolak! Hanya Direktur, Admin, atau HEAD/SPV yang berhak menolak dokumen ini.',
            ], 403);
        }

        if (!in_array($type, ['sale', 'purchase'], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tipe dokumen tidak valid.',
            ], 422);
        }

        $doc = $type === 'sale' ? Sale::findOrFail($id) : Purchase::findOrFail($id);

        if ($doc->status !== 'Menunggu Persetujuan') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.',
            ], 422);
        }

        $approverName = $user->full_name ?: $user->name;
        $doc->update([
            'status' => 'Ditolak',
            'notes'  => trim($doc->notes . "\n[DITOLAK] Oleh: {$approverName} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
        ]);

        $this->clearRelatedCaches();

        $label = $type === 'sale' ? 'Pesanan Penjualan (SO)' : 'Pesanan Pembelian (PO)';

        return response()->json([
            'status'  => 'success',
            'message' => "{$label} telah DITOLAK secara permanen.",
            'data'    => $doc,
        ]);
    }
}
