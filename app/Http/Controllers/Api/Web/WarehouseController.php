<?php

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ProductStock;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data'   => Warehouse::orderBy('id', 'asc')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code'     => 'required|string|max:50|unique:warehouses,code',
            'name'     => 'required|string|max:150',
            'location' => 'nullable|string|max:255',
            'pic_name' => 'nullable|string|max:100',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $warehouse = Warehouse::create($validated);

        AuditLog::record('TAMBAH', 'Inventori', "Menambah Master Gudang: [{$warehouse->code}] {$warehouse->name}", 'warehouses', null, $warehouse->toArray());

        return response()->json([
            'status'    => 'success',
            'message'   => 'Gudang berhasil ditambahkan.',
            'data'      => $warehouse,
            'warehouse' => $warehouse,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $warehouse = Warehouse::findOrFail($id);

        $validated = $request->validate([
            'code'     => 'required|string|max:50|unique:warehouses,code,' . $warehouse->id,
            'name'     => 'required|string|max:150',
            'location' => 'nullable|string|max:255',
            'pic_name' => 'nullable|string|max:100',
        ]);

        $old = $warehouse->toArray();
        $validated['code'] = strtoupper(trim($validated['code']));
        $warehouse->update($validated);

        AuditLog::record('EDIT', 'Inventori', "Mengubah Master Gudang: [{$warehouse->code}] {$warehouse->name}", 'warehouses', $old, $warehouse->fresh()->toArray());

        return response()->json([
            'status'  => 'success',
            'message' => 'Data gudang berhasil diperbarui.',
            'data'    => $warehouse->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        if ($id === 1) {
            return response()->json(['status' => 'error', 'message' => 'Gudang Bawaan tidak dapat dihapus.'], 422);
        }

        $warehouse = Warehouse::findOrFail($id);
        $hasStock = ProductStock::where('warehouse_id', $warehouse->id)->where('quantity', '>', 0)->exists();
        if ($hasStock) {
            return response()->json(['status' => 'error', 'message' => 'Gagal: Gudang ini masih memiliki sisa stok barang.'], 422);
        }

        $old = $warehouse->toArray();
        $warehouse->delete();
        AuditLog::record('HAPUS', 'Inventori', "Menghapus Gudang: [{$warehouse->code}] {$warehouse->name}", 'warehouses', $old, null);

        return response()->json([
            'status'  => 'success',
            'message' => 'Gudang berhasil dihapus.',
        ]);
    }
}
