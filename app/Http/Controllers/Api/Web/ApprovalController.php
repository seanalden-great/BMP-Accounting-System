<?php

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    // GET /api/web/approvals
    public function index(): JsonResponse
    {
        // 1. Tarik Dokumen Penjualan (SO) yang menunggu persetujuan
        $sales = Sale::with(['contact', 'items.product'])
            ->where('status', 'Menunggu Persetujuan')
            ->get()
            ->map(function ($item) {
                return [
                    'id'               => $item->id,
                    'module'           => 'sale',
                    'doc_type'         => 'Pesanan Penjualan (SO)',
                    'reference_no'     => $item->reference_no ?: 'SO #' . $item->id,
                    'date'             => $item->date,
                    'due_date'         => $item->due_date,
                    'person'           => $item->contact->name ?? 'Pelanggan Umum',
                    'amount'           => (float) $item->total,
                    'status'           => $item->status,
                    'notes'            => $item->notes ?? '',
                    'icon'             => 'shopping-bag',
                    'approve_endpoint' => "/approvals/sale/{$item->id}/approve",
                    'reject_endpoint'  => "/approvals/sale/{$item->id}/reject",
                    'items'            => $item->items->map(fn($i) => [
                        'product_sku'  => $i->product_sku,
                        'product_name' => $i->product->name ?? $i->product_sku,
                        'quantity'     => (int) $i->quantity,
                        'unit'         => $i->product->unit ?? 'Unit',
                        'price'        => (float) $i->price,
                        'discount'     => (float) ($i->discount ?? 0),
                        'sub_total'    => (float) $i->sub_total,
                    ])->values(),
                ];
            });

        // 2. Tarik Dokumen Pembelian (PO) yang menunggu persetujuan
        $purchases = Purchase::with(['contact', 'items.product'])
            ->where('status', 'Menunggu Persetujuan')
            ->get()
            ->map(function ($item) {
                return [
                    'id'               => $item->id,
                    'module'           => 'purchase',
                    'doc_type'         => 'Pesanan Pembelian (PO)',
                    'reference_no'     => $item->reference_no ?: 'PO #' . $item->id,
                    'date'             => $item->date,
                    'due_date'         => $item->due_date,
                    'person'           => $item->contact->name ?? 'Pemasok Umum',
                    'amount'           => (float) $item->total,
                    'status'           => $item->status,
                    'notes'            => $item->notes ?? '',
                    'icon'             => 'shopping-cart',
                    'approve_endpoint' => "/approvals/purchase/{$item->id}/approve",
                    'reject_endpoint'  => "/approvals/purchase/{$item->id}/reject",
                    'items'            => $item->items->map(fn($i) => [
                        'product_sku'  => $i->product_sku,
                        'product_name' => $i->product->name ?? $i->product_sku,
                        'quantity'     => (int) $i->quantity,
                        'unit'         => $i->product->unit ?? 'Unit',
                        'price'        => (float) $i->price,
                        'discount'     => (float) ($i->discount ?? 0),
                        'sub_total'    => (float) $i->sub_total,
                    ])->values(),
                ];
            });

        // Gabungkan semua dokumen lalu urutkan dari tanggal paling lampau
        $pendingDocuments = collect()
            ->merge($sales)
            ->merge($purchases)
            ->sortBy('date')
            ->values();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'pendingDocuments' => $pendingDocuments,
                'summary'          => [
                    'total'           => $pendingDocuments->count(),
                    'sales_count'     => $sales->count(),
                    'purchases_count' => $purchases->count(),
                ],
            ],
        ]);
    }

    // POST /api/web/approvals/{type}/{id}/approve
    public function approve(Request $request, string $type, int $id): JsonResponse
    {
        $user = $request->user();
        if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses Ditolak! Hanya Direktur, Admin, atau Developer yang berhak menyetujui dokumen ini.',
            ], 403);
        }

        if (!in_array($type, ['sale', 'purchase'])) {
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
        if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses Ditolak! Hanya Direktur, Admin, atau Developer yang berhak menolak dokumen ini.',
            ], 403);
        }

        if (!in_array($type, ['sale', 'purchase'])) {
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

        $label = $type === 'sale' ? 'Pesanan Penjualan (SO)' : 'Pesanan Pembelian (PO)';

        return response()->json([
            'status'  => 'success',
            'message' => "{$label} telah DITOLAK secara permanen.",
            'data'    => $doc,
        ]);
    }
}
