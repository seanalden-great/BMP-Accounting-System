<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\AuditLog;
// use App\Models\CompanySetting;
// use App\Models\Contact;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use App\Models\Product;
// use App\Models\ProductStock;
// use App\Models\PurchaseItem;
// use App\Models\SaleItem;
// use App\Models\StockAdjustment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Storage;

// class InventoryController extends Controller
// {
//     private function convertToTon($qty, $unit): float
//     {
//         $u = strtolower(trim($unit ?? ''));
//         if ($u === 'ton') return (float) $qty;
//         if ($u === 'kg' || $u === 'kilogram') return (float) $qty / 1000;
//         if ($u === 'karung' || $u === 'sak') return ((float) $qty * 50) / 1000;
//         return 0;
//     }

//     private function resolveS3Url(?string $path): ?string
//     {
//         if (!$path) {
//             return null;
//         }
//         try {
//             return Storage::disk('s3')->url($path);
//         } catch (\Throwable $e) {
//             return $path;
//         }
//     }

//     private function formatAdjustment(StockAdjustment $adj): array
//     {
//         $arr = $adj->toArray();
//         $arr['quantity']           = (int) $adj->quantity;
//         $arr['total_value']        = (float) ($adj->total_value ?? 0);
//         $arr['evidence_photo_url'] = $this->resolveS3Url($adj->evidence_photo);
//         return $arr;
//     }

//     // GET /api/web/inventory
//     public function index(): JsonResponse
//     {
//         $adjustments = StockAdjustment::with(['product', 'warehouse'])
//             ->orderBy('date', 'desc')
//             ->orderBy('id', 'desc')
//             ->get()
//             ->map(fn($adj) => $this->formatAdjustment($adj))
//             ->values();

//         $products   = Product::orderBy('name', 'asc')->get();
//         $warehouses = Warehouse::orderBy('name', 'asc')->get();
//         $suppliers  = Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'adjustments' => $adjustments,
//                 'products'    => $products,
//                 'warehouses'  => $warehouses,
//                 'suppliers'   => $suppliers,
//             ],
//         ]);
//     }

//     // GET /api/web/inventory/dashboard
//     public function dashboard(): JsonResponse
//     {
//         $today = Carbon::today();
//         $thirtyDaysAgo = Carbon::today()->subDays(29);

//         $totalStock = (int) ProductStock::sum('quantity');

//         $todayInPurchase = (int) PurchaseItem::whereHas('purchase', fn($q) => $q->whereDate('date', $today))->sum('quantity');
//         $todayInAdj = (int) StockAdjustment::whereDate('date', $today)
//             ->where('type', 'Penambahan')
//             ->where('status', 'Approved')
//             ->where('reason', 'NOT LIKE', '%[MUTASI%')
//             ->sum('quantity');
//         $todayIn = $todayInPurchase + $todayInAdj;

//         $todayOutSale = (int) SaleItem::whereHas('sale', fn($q) => $q->whereDate('date', $today))->sum('quantity');
//         $todayOutAdj = (int) StockAdjustment::whereDate('date', $today)
//             ->where('type', 'Pengurangan')
//             ->where('status', 'Approved')
//             ->where('reason', 'NOT LIKE', '%[MUTASI%')
//             ->sum('quantity');
//         $todayOut = $todayOutSale + $todayOutAdj;

//         $lowStockProducts = Product::withSum('stocks as total_stock', 'quantity')
//             ->get()
//             ->filter(function ($p) {
//                 $qty = (int) ($p->total_stock ?? 0);
//                 return ($p->min_stock > 0 && $qty < $p->min_stock) || $qty <= 0;
//             })
//             ->sortBy(fn($p) => (int) ($p->total_stock ?? 0))
//             ->map(fn($p) => [
//                 'id'          => $p->id,
//                 'sku'         => $p->sku,
//                 'name'        => $p->name,
//                 'category'    => $p->category,
//                 'unit'        => $p->unit ?: 'Unit',
//                 'min_stock'   => (int) ($p->min_stock ?? 0),
//                 'total_stock' => (int) ($p->total_stock ?? 0),
//             ])
//             ->values();

//         // Grafik 7 Hari: Masuk vs Keluar
//         $chart7Labels = [];
//         $chart7In = [];
//         $chart7Out = [];

//         for ($i = 6; $i >= 0; $i--) {
//             $dateObj = Carbon::today()->subDays($i);
//             $dateStr = $dateObj->toDateString();
//             $chart7Labels[] = $dateObj->translatedFormat('d M');

//             $inP = PurchaseItem::whereHas('purchase', fn($q) => $q->whereDate('date', $dateStr))->sum('quantity');
//             $inA = StockAdjustment::whereDate('date', $dateStr)
//                 ->where('type', 'Penambahan')
//                 ->where('status', 'Approved')
//                 ->where('reason', 'NOT LIKE', '%[MUTASI%')
//                 ->sum('quantity');

//             $outS = SaleItem::whereHas('sale', fn($q) => $q->whereDate('date', $dateStr))->sum('quantity');
//             $outA = StockAdjustment::whereDate('date', $dateStr)
//                 ->where('type', 'Pengurangan')
//                 ->where('status', 'Approved')
//                 ->where('reason', 'NOT LIKE', '%[MUTASI%')
//                 ->sum('quantity');

//             $chart7In[] = (int) ($inP + $inA);
//             $chart7Out[] = (int) ($outS + $outA);
//         }

//         // Grafik 30 Hari: Gula Keluar Terbanyak per PG / Kategori
//         $topPgOut = DB::table('sale_items')
//             ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
//             ->join('products', 'sale_items.product_sku', '=', 'products.sku')
//             ->whereDate('sales.date', '>=', $thirtyDaysAgo)
//             ->select(
//                 DB::raw("COALESCE(NULLIF(products.category, ''), 'Tanpa Kategori / PG') as pg_name"),
//                 DB::raw('SUM(sale_items.quantity) as total_out')
//             )
//             ->groupBy('pg_name')
//             ->orderByDesc('total_out')
//             ->limit(7)
//             ->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'totalStock'       => $totalStock,
//                 'todayIn'          => $todayIn,
//                 'todayOut'         => $todayOut,
//                 'lowStockProducts' => $lowStockProducts,
//                 'chart7Labels'     => $chart7Labels,
//                 'chart7In'         => $chart7In,
//                 'chart7Out'        => $chart7Out,
//                 'chart30Labels'    => $topPgOut->pluck('pg_name')->values(),
//                 'chart30Values'    => $topPgOut->pluck('total_out')->map(fn($v) => (int) $v)->values(),
//             ],
//         ]);
//     }

//     // GET /api/web/inventory/current-stock?warehouse_id=...&product_sku=...
//     public function getCurrentStock(Request $request): JsonResponse
//     {
//         $warehouseId = $request->query('warehouse_id');
//         $productSku  = $request->query('product_sku');

//         if (!$warehouseId || !$productSku) {
//             return response()->json(['stock' => 0, 'unit' => 'Unit', 'hpp' => 0]);
//         }

//         $product = Product::where('sku', $productSku)->first();
//         $stockRecord = ProductStock::where('warehouse_id', $warehouseId)
//             ->where('product_sku', $productSku)
//             ->first();

//         return response()->json([
//             'stock' => $stockRecord ? (int) $stockRecord->quantity : 0,
//             'unit'  => $product ? ($product->unit ?: 'Unit') : 'Unit',
//             'hpp'   => $product ? (float) $product->hpp : 0,
//         ]);
//     }

//     // POST /api/web/inventory/adjust (Stock Opname + Foto Bukti S3)
//     public function adjustStock(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Inventori')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin melakukan Stock Opname.'], 403);
//         }

//         $validated = $request->validate([
//             'date'           => 'required|date',
//             'warehouse_id'   => 'required|exists:warehouses,id',
//             'product_sku'    => 'required|exists:products,sku',
//             'physical_stock' => 'required|integer|min:0',
//             'reason'         => 'nullable|string|max:255',
//             'evidence_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
//         ]);

//         DB::beginTransaction();
//         try {
//             $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
//             $stockRecord = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );

//             $systemStock   = (int) $stockRecord->quantity;
//             $physicalStock = (int) $validated['physical_stock'];
//             $diff          = $physicalStock - $systemStock;

//             if ($diff === 0) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'success',
//                     'message' => 'Stok fisik sama persis dengan stok sistem (Selisih 0). Tidak perlu penyesuaian.',
//                 ]);
//             }

//             if (empty(trim($validated['reason'] ?? ''))) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Selisih stok terdeteksi! Berita Acara / Alasan wajib diisi.'], 422);
//             }
//             if (!$request->hasFile('evidence_photo')) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Selisih stok terdeteksi! Foto Bukti Opname wajib diunggah (Max 2MB).'], 422);
//             }

//             $photoPath  = $request->file('evidence_photo')->storePublicly('opname_evidences', 's3');
//             $type       = $diff > 0 ? 'Penambahan' : 'Pengurangan';
//             $qty        = abs($diff);
//             $totalValue = $qty * (float) $product->hpp;

//             $adj = StockAdjustment::create([
//                 'date'           => $validated['date'],
//                 'warehouse_id'   => $validated['warehouse_id'],
//                 'product_sku'    => $validated['product_sku'],
//                 'type'           => $type,
//                 'quantity'       => $qty,
//                 'reason'         => "[OPNAME: Sistem {$systemStock} -> Fisik {$physicalStock}] " . $validated['reason'],
//                 'purpose'        => 'Stock Opname',
//                 'status'         => 'Approved',
//                 'evidence_photo' => $photoPath,
//                 'total_value'    => $totalValue,
//             ]);

//             $stockRecord->quantity = $physicalStock;
//             $stockRecord->save();

//             $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, $type, $totalValue, $validated['reason']);

//             AuditLog::record(
//                 'TAMBAH',
//                 'Inventori',
//                 "Stock Opname SKU {$product->sku}: Sistem {$systemStock} -> Fisik {$physicalStock} ({$type} {$qty})",
//                 'stock_adjustments',
//                 [
//                     'warehouse_id' => $validated['warehouse_id'],
//                     'product_sku'  => $product->sku,
//                     'system_stock' => $systemStock,
//                 ],
//                 array_merge($adj->toArray(), ['new_stock' => $physicalStock])
//             );

//             DB::commit();
//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Stock Opname berhasil! Selisih {$type} {$qty} {$product->unit} telah disesuaikan & dijurnal.",
//                 'data'    => $this->formatAdjustment($adj->load(['product', 'warehouse'])),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()], 500);
//         }
//     }

//     // PUT /api/web/inventory/{id} (Dikunci demi audit)
//     public function update(): JsonResponse
//     {
//         return response()->json([
//             'status'  => 'error',
//             'message' => 'Akses dikunci: Transaksi inventori lama tidak dapat diedit demi integritas audit.',
//         ], 403);
//     }

//     // DELETE /api/web/inventory/{id} (Dikunci demi audit)
//     public function destroy(): JsonResponse
//     {
//         return response()->json([
//             'status'  => 'error',
//             'message' => 'Akses dikunci: Transaksi inventori lama tidak dapat dihapus. Gunakan Stock Opname baru jika perlu koreksi.',
//         ], 403);
//     }

//     // POST /api/web/inventory/transfer
//     public function transferStock(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'              => 'required|date',
//             'from_warehouse_id' => 'required|exists:warehouses,id',
//             'to_warehouse_id'   => 'required|exists:warehouses,id|different:from_warehouse_id',
//             'product_sku'       => 'required|exists:products,sku',
//             'quantity'          => 'required|integer|min:1',
//             'notes'             => 'nullable|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();

//             $sourceStock = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['from_warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );
//             if ($sourceStock->quantity < $validated['quantity']) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Gagal: Stok di Gudang Asal tidak mencukupi untuk dipindahkan.'], 422);
//             }

//             $oldSourceQty = (int) $sourceStock->quantity;
//             $sourceStock->quantity -= $validated['quantity'];
//             $sourceStock->save();

//             $destStock = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['to_warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );
//             $oldDestQty = (int) $destStock->quantity;
//             $destStock->quantity += $validated['quantity'];
//             $destStock->save();

//             $sjCode    = 'TRF-' . Carbon::now()->format('His');
//             $reasonOut = "[MUTASI KELUAR] Ke Gudang ID: {$validated['to_warehouse_id']} (SJ: {$sjCode}) - " . ($validated['notes'] ?? '');
//             $reasonIn  = "[MUTASI MASUK] Dari Gudang ID: {$validated['from_warehouse_id']} (SJ: {$sjCode}) - " . ($validated['notes'] ?? '');

//             StockAdjustment::create([
//                 'date'         => $validated['date'],
//                 'warehouse_id' => $validated['from_warehouse_id'],
//                 'product_sku'  => $validated['product_sku'],
//                 'type'         => 'Pengurangan',
//                 'quantity'     => $validated['quantity'],
//                 'reason'       => $reasonOut,
//                 'status'       => 'Approved',
//                 'total_value'  => 0,
//             ]);

//             StockAdjustment::create([
//                 'date'         => $validated['date'],
//                 'warehouse_id' => $validated['to_warehouse_id'],
//                 'product_sku'  => $validated['product_sku'],
//                 'type'         => 'Penambahan',
//                 'quantity'     => $validated['quantity'],
//                 'reason'       => $reasonIn,
//                 'status'       => 'Approved',
//                 'total_value'  => 0,
//             ]);

//             AuditLog::record(
//                 'TAMBAH',
//                 'Inventori',
//                 "Mutasi internal {$validated['quantity']} unit SKU: {$product->sku} ({$sjCode})",
//                 'stock_adjustments',
//                 [
//                     'from_warehouse_id' => $validated['from_warehouse_id'],
//                     'from_stock_before' => $oldSourceQty,
//                     'to_warehouse_id'   => $validated['to_warehouse_id'],
//                     'to_stock_before'   => $oldDestQty,
//                 ],
//                 [
//                     'sj_code'          => $sjCode,
//                     'product_sku'      => $product->sku,
//                     'transfer_qty'     => (int) $validated['quantity'],
//                     'from_stock_after' => (int) $sourceStock->quantity,
//                     'to_stock_after'   => (int) $destStock->quantity,
//                 ]
//             );

//             DB::commit();
//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Mutasi antar gudang berhasil! Surat Jalan Internal ({$sjCode}) otomatis dicatat.",
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses mutasi stok: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/inventory/stock-in
//     public function stockInIndex(): JsonResponse
//     {
//         $stockIns = StockAdjustment::with(['product', 'warehouse'])
//             ->where('type', 'Penambahan')
//             ->where(function ($q) {
//                 $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
//             })
//             ->orderBy('date', 'desc')
//             ->orderBy('id', 'desc')
//             ->get()
//             ->map(fn($adj) => $this->formatAdjustment($adj))
//             ->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'stockIns'   => $stockIns,
//                 'products'   => Product::orderBy('name', 'asc')->get(),
//                 'warehouses' => Warehouse::orderBy('name', 'asc')->get(),
//                 'suppliers'  => Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get(),
//             ],
//         ]);
//     }

//     // POST /api/web/inventory/stock-in
//     public function stockIn(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Inventori')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat barang masuk.'], 403);
//         }

//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'contact_id'   => 'required|exists:contacts,id',
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'product_sku'  => 'required|exists:products,sku',
//             'quantity'     => 'required|integer|min:1',
//             'price'        => 'required|numeric|min:0',
//             'tax_mode'     => 'required|in:include,exclude',
//             'surat_jalan'  => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
//             'notes'        => 'nullable|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $supplier  = Contact::findOrFail($validated['contact_id']);
//             $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
//             $product   = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();

//             $qty        = (int) $validated['quantity'];
//             $inputPrice = (float) $validated['price'];

//             if ($validated['tax_mode'] === 'include') {
//                 $unitDpp    = $inputPrice / 1.11;
//                 $totalDpp   = $unitDpp * $qty;
//                 $grandTotal = $inputPrice * $qty;
//                 $totalPpn   = $grandTotal - $totalDpp;
//                 $taxLabel   = 'Include PPN';
//             } else {
//                 $unitDpp    = $inputPrice;
//                 $totalDpp   = $unitDpp * $qty;
//                 $totalPpn   = $totalDpp * 0.11;
//                 $grandTotal = $totalDpp + $totalPpn;
//                 $taxLabel   = 'Exclude PPN';
//             }

//             $sjPath = $request->file('surat_jalan')->storePublicly('surat_jalan', 's3');

//             $globalStock   = ProductStock::where('product_sku', $product->sku)->sum('quantity');
//             $oldTotalValue = $globalStock * (float) $product->hpp;
//             $newTotalStock = $globalStock + $qty;
//             $newHpp        = $newTotalStock > 0 ? ($oldTotalValue + $totalDpp) / $newTotalStock : $unitDpp;
//             $oldHpp        = (float) $product->hpp;
//             $oldBuyPrice   = (float) $product->buy_price;

//             $product->update([
//                 'hpp'       => $newHpp,
//                 'buy_price' => $unitDpp,
//             ]);

//             $stockRecord = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $warehouse->id, 'product_sku' => $product->sku],
//                 ['quantity' => 0]
//             );
//             $oldWhStock = (int) $stockRecord->quantity;
//             $stockRecord->quantity += $qty;
//             $stockRecord->save();

//             $reasonText = "[MASUK - {$supplier->name} | {$taxLabel}] "
//                 . 'DPP: Rp ' . number_format($totalDpp, 0, ',', '.')
//                 . ' | PPN: Rp ' . number_format($totalPpn, 0, ',', '.')
//                 . (!empty($validated['notes']) ? ' | ' . $validated['notes'] : '');

//             $adj = StockAdjustment::create([
//                 'date'           => $validated['date'],
//                 'warehouse_id'   => $warehouse->id,
//                 'product_sku'    => $product->sku,
//                 'type'           => 'Penambahan',
//                 'quantity'       => $qty,
//                 'purpose'        => 'Barang Masuk',
//                 'reason'         => $reasonText,
//                 'status'         => 'Approved',
//                 'evidence_photo' => $sjPath,
//                 'total_value'    => $grandTotal,
//             ]);

//             if ($grandTotal > 0) {
//                 $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first()
//                     ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();
//                 $apAcc = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first()
//                     ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first();

//                 if ($invAcc && $apAcc) {
//                     $jCode = 'IN-' . $product->sku . '-' . Carbon::now()->format('YmdHis');
//                     $journal = Journal::create([
//                         'date'         => $validated['date'],
//                         'description'  => "Barang Masuk ({$supplier->name}) ke {$warehouse->name} - SKU {$product->sku} ({$jCode})",
//                         'reference_no' => $jCode,
//                     ]);
//                     JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $grandTotal, 'credit' => 0]);
//                     JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $apAcc->code, 'debit' => 0, 'credit' => $grandTotal]);
//                 }
//             }

//             AuditLog::record(
//                 'TAMBAH',
//                 'Inventori',
//                 "Barang Masuk {$qty} {$product->unit} SKU {$product->sku} dari {$supplier->name} ke {$warehouse->name} (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ')',
//                 'stock_adjustments',
//                 [
//                     'warehouse_stock' => $oldWhStock,
//                     'hpp'             => $oldHpp,
//                     'buy_price'       => $oldBuyPrice,
//                 ],
//                 array_merge($adj->toArray(), [
//                     'warehouse_stock_after' => (int) $stockRecord->quantity,
//                     'hpp_after'             => round($newHpp, 2),
//                     'buy_price_after'       => round($unitDpp, 2),
//                 ])
//             );

//             DB::commit();
//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Barang Masuk berhasil! Stok {$product->name} di {$warehouse->name} bertambah +{$qty} {$product->unit}.",
//                 'data'    => $this->formatAdjustment($adj->load(['product', 'warehouse'])),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses barang masuk: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/inventory/stock-out
//     public function stockOutIndex(): JsonResponse
//     {
//         $stockOuts = StockAdjustment::with(['product', 'warehouse'])
//             ->where('type', 'Pengurangan')
//             ->where(function ($q) {
//                 $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
//             })
//             ->orderBy('date', 'desc')
//             ->orderBy('id', 'desc')
//             ->get()
//             ->map(fn($adj) => $this->formatAdjustment($adj))
//             ->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'stockOuts'  => $stockOuts,
//                 'products'   => Product::orderBy('name', 'asc')->get(),
//                 'warehouses' => Warehouse::orderBy('name', 'asc')->get(),
//             ],
//         ]);
//     }

//     // POST /api/web/inventory/stock-out
//     public function stockOut(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Inventori')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat barang keluar.'], 403);
//         }

//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'product_sku'  => 'required|exists:products,sku',
//             'quantity'     => 'required|integer|min:1',
//             'purpose'      => 'required|in:Produksi,Penjualan,Rusak',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
//             $stockRecord = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );

//             if ($stockRecord->quantity < $validated['quantity']) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Stok tidak mencukupi! Sisa stok di gudang hanya {$stockRecord->quantity} {$product->unit}.",
//                 ], 422);
//             }

//             $totalValue    = $validated['quantity'] * (float) $product->hpp;
//             $needsApproval = $totalValue > 1000000;
//             $oldQty        = (int) $stockRecord->quantity;

//             $adj = StockAdjustment::create([
//                 'date'         => $validated['date'],
//                 'warehouse_id' => $validated['warehouse_id'],
//                 'product_sku'  => $validated['product_sku'],
//                 'type'         => 'Pengurangan',
//                 'quantity'     => $validated['quantity'],
//                 'purpose'      => $validated['purpose'],
//                 'reason'       => "[KELUAR - {$validated['purpose']}] " . $validated['reason'],
//                 'status'       => $needsApproval ? 'Menunggu Approval' : 'Approved',
//                 'total_value'  => $totalValue,
//             ]);

//             if ($needsApproval) {
//                 AuditLog::record(
//                     'TAMBAH',
//                     'Inventori',
//                     "Pengajuan Barang Keluar ({$validated['purpose']}) SKU {$product->sku} senilai Rp " . number_format($totalValue, 0, ',', '.') . ' - Menunggu Approval Bos',
//                     'stock_adjustments',
//                     ['warehouse_stock' => $oldQty],
//                     $adj->toArray()
//                 );
//                 DB::commit();
//                 return response()->json([
//                     'status'  => 'success',
//                     'message' => 'Transaksi di atas Rp 1.000.000! Pengajuan Barang Keluar tersimpan dengan status Menunggu Approval Bos.',
//                     'data'    => $this->formatAdjustment($adj->load(['product', 'warehouse'])),
//                 ], 201);
//             }

//             $stockRecord->quantity -= $validated['quantity'];
//             $stockRecord->save();

//             $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, 'Pengurangan', $totalValue, $adj->reason);

//             AuditLog::record(
//                 'TAMBAH',
//                 'Inventori',
//                 "Barang Keluar ({$validated['purpose']}) {$validated['quantity']} {$product->unit} SKU {$product->sku}",
//                 'stock_adjustments',
//                 ['warehouse_stock' => $oldQty],
//                 array_merge($adj->toArray(), ['warehouse_stock_after' => (int) $stockRecord->quantity])
//             );

//             DB::commit();
//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Barang keluar berhasil dicatat dan stok telah dikurangi.',
//                 'data'    => $this->formatAdjustment($adj->load(['product', 'warehouse'])),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses barang keluar: ' . $e->getMessage()], 500);
//         }
//     }

//     // POST /api/web/inventory/{id}/approve
//     public function approveAdjustment(Request $request, int $id): JsonResponse
//     {
//         $user = $request->user();
//         $allowedRoles = ['Direktur', 'Developer', 'HEAD/SPV'];
//         if (!in_array($user->role, $allowedRoles) && !CompanySetting::canAction('U', 'Persetujuan')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Hanya SuperAdmin / Direktur yang dapat menyetujui transaksi ini.'], 403);
//         }

//         DB::beginTransaction();
//         try {
//             $adj = StockAdjustment::lockForUpdate()->findOrFail($id);
//             if ($adj->status !== 'Menunggu Approval') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Transaksi ini sudah diproses sebelumnya.'], 422);
//             }

//             $product = Product::where('sku', $adj->product_sku)->lockForUpdate()->first();
//             $stockRecord = ProductStock::where('warehouse_id', $adj->warehouse_id)
//                 ->where('product_sku', $adj->product_sku)
//                 ->lockForUpdate()
//                 ->first();

//             if (!$stockRecord || $stockRecord->quantity < $adj->quantity) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Approval gagal: Stok di gudang saat ini tidak lagi mencukupi.'], 422);
//             }

//             $oldData = [
//                 'adjustment_id'   => $adj->id,
//                 'status'          => $adj->status,
//                 'warehouse_stock' => (int) $stockRecord->quantity,
//             ];

//             $stockRecord->quantity -= $adj->quantity;
//             $stockRecord->save();

//             $adj->status = 'Approved';
//             $adj->save();

//             $this->createAdjustmentJournal($adj->date, $adj->warehouse_id, $product, 'Pengurangan', (float) $adj->total_value, $adj->reason);

//             AuditLog::record(
//                 'APPROVE',
//                 'Inventori',
//                 "Menyetujui Barang Keluar ID #{$adj->id} (SKU {$adj->product_sku}, Qty {$adj->quantity})",
//                 'stock_adjustments',
//                 $oldData,
//                 [
//                     'adjustment_id'   => $adj->id,
//                     'status'          => $adj->status,
//                     'warehouse_stock' => (int) $stockRecord->quantity,
//                 ]
//             );

//             DB::commit();
//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Transaksi berhasil disetujui! Stok telah dipotong dan jurnal tercatat.',
//                 'data'    => $this->formatAdjustment($adj->load(['product', 'warehouse'])),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal menyetujui transaksi: ' . $e->getMessage()], 500);
//         }
//     }

//     private function createAdjustmentJournal($date, $warehouseId, $product, $type, $totalValue, $reason): void
//     {
//         if ($totalValue <= 0) return;

//         $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first()
//             ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();
//         $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first()
//             ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();

//         if ($invAcc && $cogsAcc) {
//             $jCode = 'ADJ-' . $product->sku . '-' . Carbon::now()->format('YmdHis');
//             $journal = Journal::create([
//                 'date'         => $date,
//                 'description'  => "Penyesuaian Stok Gudang ID:{$warehouseId} - {$reason} ({$jCode})",
//                 'reference_no' => $jCode,
//             ]);

//             if ($type === 'Penambahan') {
//                 JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $totalValue, 'credit' => 0]);
//                 JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalValue]);
//             } else {
//                 JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => $totalValue, 'credit' => 0]);
//                 JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalValue]);
//             }
//         }
//     }

//     private function buildReportData(Request $request): array
//     {
//         $startDate   = $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
//         $endDate     = $request->query('end_date', Carbon::today()->toDateString());
//         $warehouseId = $request->query('warehouse_id');
//         $category    = $request->query('category');

//         $productsQuery = Product::with(['stocks'])->orderBy('name', 'asc');
//         if ($category) {
//             $productsQuery->where('category', $category);
//         }
//         $products = $productsQuery->get();

//         $warehouses        = Warehouse::orderBy('name', 'asc')->get();
//         $selectedWarehouse = $warehouseId ? $warehouses->firstWhere('id', $warehouseId) : null;
//         $whNameFilter      = $selectedWarehouse ? $selectedWarehouse->name : null;

//         $rows = [];
//         $totalInQty = 0;
//         $totalOutQty = 0;
//         $totalInTon = 0;
//         $totalOutTon = 0;
//         $totalCurrentStock = 0;

//         foreach ($products as $p) {
//             $currentStock = $warehouseId
//                 ? (int) ($p->stocks->where('warehouse_id', $warehouseId)->first()->quantity ?? 0)
//                 : (int) $p->stocks->sum('quantity');

//             $inPo = PurchaseItem::where('product_sku', $p->sku)
//                 ->whereHas('purchase', function ($q) use ($startDate, $endDate, $whNameFilter) {
//                     $q->whereBetween('date', [$startDate, $endDate]);
//                     if ($whNameFilter) $q->where('notes', 'LIKE', '%' . $whNameFilter . '%');
//                 })->sum('quantity');

//             $inAdj = StockAdjustment::where('product_sku', $p->sku)
//                 ->whereBetween('date', [$startDate, $endDate])
//                 ->where('type', 'Penambahan')
//                 ->where('status', 'Approved')
//                 ->where('reason', 'NOT LIKE', '%[MUTASI%')
//                 ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
//                 ->sum('quantity');

//             $outSo = SaleItem::where('product_sku', $p->sku)
//                 ->whereHas('sale', function ($q) use ($startDate, $endDate, $whNameFilter) {
//                     $q->whereBetween('date', [$startDate, $endDate]);
//                     if ($whNameFilter) $q->where('notes', 'LIKE', '%' . $whNameFilter . '%');
//                 })->sum('quantity');

//             $outAdj = StockAdjustment::where('product_sku', $p->sku)
//                 ->whereBetween('date', [$startDate, $endDate])
//                 ->where('type', 'Pengurangan')
//                 ->where('status', 'Approved')
//                 ->where('reason', 'NOT LIKE', '%[MUTASI%')
//                 ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
//                 ->sum('quantity');

//             $qtyIn  = (int) ($inPo + $inAdj);
//             $qtyOut = (int) ($outSo + $outAdj);
//             $inTon  = $this->convertToTon($qtyIn, $p->unit);
//             $outTon = $this->convertToTon($qtyOut, $p->unit);

//             $totalInQty += $qtyIn;
//             $totalOutQty += $qtyOut;
//             $totalInTon += $inTon;
//             $totalOutTon += $outTon;
//             $totalCurrentStock += $currentStock;

//             $lastPoDate = PurchaseItem::where('product_sku', $p->sku)
//                 ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
//                 ->whereBetween('purchases.date', [$startDate, $endDate])
//                 ->when($whNameFilter, fn($q) => $q->where('purchases.notes', 'LIKE', '%' . $whNameFilter . '%'))
//                 ->max('purchases.date');

//             $lastSoDate = SaleItem::where('product_sku', $p->sku)
//                 ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
//                 ->whereBetween('sales.date', [$startDate, $endDate])
//                 ->when($whNameFilter, fn($q) => $q->where('sales.notes', 'LIKE', '%' . $whNameFilter . '%'))
//                 ->max('sales.date');

//             $lastAdjDate = StockAdjustment::where('product_sku', $p->sku)
//                 ->whereBetween('date', [$startDate, $endDate])
//                 ->where('status', 'Approved')
//                 ->where('reason', 'NOT LIKE', '%[MUTASI%')
//                 ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
//                 ->max('date');

//             $lastDate = collect([$lastPoDate, $lastSoDate, $lastAdjDate])->filter()->max();

//             $rows[] = [
//                 'last_date'     => $lastDate,
//                 'sku'           => $p->sku,
//                 'name'          => $p->name,
//                 'category'      => $p->category ?: '-',
//                 'unit'          => $p->unit ?: 'Unit',
//                 'min_stock'     => (int) $p->min_stock,
//                 'qty_in'        => $qtyIn,
//                 'qty_out'       => $qtyOut,
//                 'in_ton'        => $inTon,
//                 'out_ton'       => $outTon,
//                 'current_stock' => $currentStock,
//                 'hpp'           => (float) $p->hpp,
//             ];
//         }

//         $categories = Product::whereNotNull('category')->where('category', '!=', '')
//             ->distinct()->orderBy('category', 'asc')->pluck('category')->values();

//         return compact(
//             'rows',
//             'warehouses',
//             'categories',
//             'selectedWarehouse',
//             'startDate',
//             'endDate',
//             'warehouseId',
//             'category',
//             'totalInQty',
//             'totalOutQty',
//             'totalInTon',
//             'totalOutTon',
//             'totalCurrentStock'
//         );
//     }

//     // GET /api/web/inventory/report
//     public function report(Request $request): JsonResponse
//     {
//         return response()->json([
//             'status' => 'success',
//             'data'   => $this->buildReportData($request),
//         ]);
//     }

//     // GET /api/web/inventory/report/export?format=excel|json
//     public function exportReport(Request $request)
//     {
//         $format = $request->query('format', 'json');
//         $data   = $this->buildReportData($request);

//         if ($format === 'excel') {
//             $filename = "Laporan_Stok_{$data['startDate']}_sd_{$data['endDate']}.xls";
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename={$filename}",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($data) {
//                 $whName  = $data['selectedWarehouse'] ? $data['selectedWarehouse']->name : 'Semua Gudang';
//                 $catName = $data['category'] ?: 'Semua Kategori / PG';

//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="9" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="9" style="font-size:13px; font-weight:bold; text-align:center;">LAPORAN STOK & MUTASI GULA HARIAN</th></tr>';
//                 echo '<tr><td colspan="9" style="text-align:center; font-size:11px;">Periode: ' . e($data['startDate']) . ' s/d ' . e($data['endDate']) . ' | Gudang: ' . e($whName) . ' | Kategori: ' . e($catName) . '</td></tr>';
//                 echo '<tr><td colspan="9"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 11px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;"><tr>';
//                 echo '<th style="padding:6px;">Tanggal</th><th style="padding:6px;">SKU</th><th style="padding:6px;">Nama Barang</th><th style="padding:6px;">Kategori / PG</th>';
//                 echo '<th style="padding:6px;">Satuan</th><th style="padding:6px;">Masuk (Qty)</th><th style="padding:6px;">Masuk (Ton)</th>';
//                 echo '<th style="padding:6px;">Keluar (Qty)</th><th style="padding:6px;">Stok Akhir</th>';
//                 echo '</tr></thead><tbody>';

//                 foreach ($data['rows'] as $r) {
//                     $tgl = !empty($r['last_date']) ? Carbon::parse($r['last_date'])->format('d/m/Y') : '-';
//                     echo '<tr>';
//                     echo '<td style="padding:6px; text-align:center;">' . e($tgl) . '</td>';
//                     echo '<td style="padding:6px; font-weight:bold;">' . e($r['sku']) . '</td>';
//                     echo '<td style="padding:6px;">' . e($r['name']) . '</td>';
//                     echo '<td style="padding:6px; text-align:center;">' . e($r['category']) . '</td>';
//                     echo '<td style="padding:6px; text-align:center;">' . e($r['unit']) . '</td>';
//                     echo '<td style="padding:6px; text-align:right; color:#059669;">' . number_format($r['qty_in'], 0, ',', '.') . '</td>';
//                     echo '<td style="padding:6px; text-align:right; font-weight:bold;">' . number_format($r['in_ton'], 2, ',', '.') . '</td>';
//                     echo '<td style="padding:6px; text-align:right; color:#dc2626;">' . number_format($r['qty_out'], 0, ',', '.') . '</td>';
//                     echo '<td style="padding:6px; text-align:right; font-weight:bold;">' . number_format($r['current_stock'], 0, ',', '.') . '</td>';
//                     echo '</tr>';
//                 }

//                 echo '<tr style="background-color:#f8fafc; font-weight:bold;">';
//                 echo '<td colspan="5" style="padding:6px; text-align:right;">TOTAL</td>';
//                 echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalInQty'], 0, ',', '.') . '</td>';
//                 echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalInTon'], 2, ',', '.') . ' Ton</td>';
//                 echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalOutQty'], 0, ',', '.') . '</td>';
//                 echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalCurrentStock'], 0, ',', '.') . '</td>';
//                 echo '</tr></tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => $data,
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\AuditLog;
// use App\Models\CompanySetting;
// use App\Models\Contact;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use App\Models\Product;
// use App\Models\ProductStock;
// use App\Models\StockAdjustment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Storage;

// class InventoryController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_inventory_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_inventory_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::put('api_web_products_ver', (int) Cache::get('api_web_products_ver', 1) + 1, now()->addDays(7));
//         Cache::put('api_web_purchases_ver', (int) Cache::get('api_web_purchases_ver', 1) + 1, now()->addDays(7));
//         Cache::put('api_web_sales_ver', (int) Cache::get('api_web_sales_ver', 1) + 1, now()->addDays(7));
//         Cache::forget('api_web_dashboard_v2');
//     }

//     private function convertToTon($qty, $unit): float
//     {
//         $u = strtolower(trim($unit ?? ''));
//         if ($u === 'ton') {
//             return (float) $qty;
//         }
//         if ($u === 'kg' || $u === 'kilogram') {
//             return (float) $qty / 1000;
//         }
//         if ($u === 'karung' || $u === 'sak') {
//             return ((float) $qty * 50) / 1000;
//         }
//         return 0.0;
//     }

//     private function resolveS3Url(?string $path): ?string
//     {
//         if (!$path) {
//             return null;
//         }
//         try {
//             return Storage::disk('s3')->url($path);
//         } catch (\Throwable $e) {
//             return $path;
//         }
//     }

//     private function formatAdjustment(StockAdjustment $adj): array
//     {
//         $arr                       = $adj->toArray();
//         $arr['quantity']           = (int) $adj->quantity;
//         $arr['total_value']        = (float) ($adj->total_value ?? 0);
//         $arr['evidence_photo_url'] = $this->resolveS3Url($adj->evidence_photo);
//         return $arr;
//     }

//     // GET /api/web/inventory
//     public function index(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('index');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $adjustments = StockAdjustment::with([
//                 'product:sku,name,unit',
//                 'warehouse:id,name',
//             ])
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get([
//                     'id',
//                     'date',
//                     'warehouse_id',
//                     'product_sku',
//                     'type',
//                     'quantity',
//                     'purpose',
//                     'reason',
//                     'status',
//                     'evidence_photo',
//                     'total_value',
//                 ])
//                 ->map(fn($adj) => $this->formatAdjustment($adj))
//                 ->values();

//             $products   = Product::orderBy('name', 'asc')->get(['sku', 'name', 'unit']);
//             $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);
//             $suppliers  = Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get(['id', 'name']);

//             return [
//                 'adjustments' => $adjustments,
//                 'products'    => $products,
//                 'warehouses'  => $warehouses,
//                 'suppliers'   => $suppliers,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/inventory/dashboard
//     // public function dashboard(Request $request, Product $products): JsonResponse
//     // {
//     //     $inStockProducts = $products
//     //         ->filter(fn($p) => (float) $p->total_stock > 0)
//     //         ->sortByDesc('total_stock')
//     //         ->values();

//     //     $key = $this->cacheKey('dashboard');

//     //     if ($request->boolean('refresh')) {
//     //         Cache::forget($key);
//     //     }

//     //     $payload = Cache::remember($key, now()->addSeconds(60), function () {
//     //         $today         = Carbon::today();
//     //         $todayStr      = $today->toDateString();
//     //         $tomorrowStr   = $today->copy()->addDay()->toDateString();
//     //         $sevenDaysFrom = $today->copy()->subDays(6)->toDateString();
//     //         $thirtyDaysAgo = $today->copy()->subDays(29)->toDateString();

//     //         // 1. Total Stok Seluruh Gudang
//     //         $totalStock = (int) ProductStock::sum('quantity');

//     //         // 2. Pergerakan 7 Hari (termasuk Hari Ini) -> 3 query GROUP BY (menggantikan 32 query loop!)
//     //         $purchase7Map = DB::table('purchase_items')
//     //             ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
//     //             ->where('purchases.date', '>=', $sevenDaysFrom)
//     //             ->where('purchases.date', '<', $tomorrowStr)
//     //             ->select(
//     //                 DB::raw('DATE(purchases.date) as d'),
//     //                 DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as qty')
//     //             )
//     //             ->groupBy('d')
//     //             ->pluck('qty', 'd');

//     //         $sale7Map = DB::table('sale_items')
//     //             ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
//     //             ->where('sales.date', '>=', $sevenDaysFrom)
//     //             ->where('sales.date', '<', $tomorrowStr)
//     //             ->select(
//     //                 DB::raw('DATE(sales.date) as d'),
//     //                 DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty')
//     //             )
//     //             ->groupBy('d')
//     //             ->pluck('qty', 'd');

//     //         $adj7Map = DB::table('stock_adjustments')
//     //             ->where('date', '>=', $sevenDaysFrom)
//     //             ->where('date', '<', $tomorrowStr)
//     //             ->where('status', 'Approved')
//     //             ->where(function ($q) {
//     //                 $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
//     //             })
//     //             ->select(
//     //                 DB::raw('DATE(date) as d'),
//     //                 DB::raw("COALESCE(SUM(CASE WHEN type = 'Penambahan' THEN quantity ELSE 0 END), 0) as qty_in"),
//     //                 DB::raw("COALESCE(SUM(CASE WHEN type = 'Pengurangan' THEN quantity ELSE 0 END), 0) as qty_out")
//     //             )
//     //             ->groupBy('d')
//     //             ->get()
//     //             ->keyBy('d');

//     //         $chart7Labels = [];
//     //         $chart7In     = [];
//     //         $chart7Out    = [];

//     //         for ($i = 6; $i >= 0; $i--) {
//     //             $dateObj        = $today->copy()->subDays($i);
//     //             $dateStr        = $dateObj->toDateString();
//     //             $adjRow         = $adj7Map->get($dateStr);
//     //             $chart7Labels[] = $dateObj->translatedFormat('d M');
//     //             $chart7In[]     = (int) ($purchase7Map[$dateStr] ?? 0) + (int) ($adjRow->qty_in ?? 0);
//     //             $chart7Out[]    = (int) ($sale7Map[$dateStr] ?? 0) + (int) ($adjRow->qty_out ?? 0);
//     //         }

//     //         // Hari ini = elemen terakhir grafik 7 hari (0 query tambahan!)
//     //         $todayIn  = end($chart7In) ?: 0;
//     //         $todayOut = end($chart7Out) ?: 0;

//     //         // 3. Produk Stok Menipis -> filter langsung di MySQL (tanpa load semua produk)
//     //         $lowStockProducts = Product::query()
//     //             ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
//     //             ->select(
//     //                 'products.id',
//     //                 'products.sku',
//     //                 'products.name',
//     //                 'products.category',
//     //                 'products.unit',
//     //                 'products.min_stock',
//     //                 DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
//     //             )
//     //             ->groupBy(
//     //                 'products.id',
//     //                 'products.sku',
//     //                 'products.name',
//     //                 'products.category',
//     //                 'products.unit',
//     //                 'products.min_stock'
//     //             )
//     //             ->havingRaw('(products.min_stock > 0 AND COALESCE(SUM(product_stocks.quantity), 0) < products.min_stock) OR COALESCE(SUM(product_stocks.quantity), 0) <= 0')
//     //             ->orderBy('total_stock', 'asc')
//     //             ->get()
//     //             ->map(fn($p) => [
//     //                 'id'          => (int) $p->id,
//     //                 'sku'         => $p->sku,
//     //                 'name'        => $p->name,
//     //                 'category'    => $p->category,
//     //                 'unit'        => $p->unit ?: 'Unit',
//     //                 'min_stock'   => (int) ($p->min_stock ?? 0),
//     //                 'total_stock' => (int) ($p->total_stock ?? 0),
//     //             ])
//     //             ->values();

//     //         // 4. Grafik 30 Hari: Gula Keluar Terbanyak per PG / Kategori (range scan ramah index)
//     //         $topPgOut = DB::table('sale_items')
//     //             ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
//     //             ->join('products', 'sale_items.product_sku', '=', 'products.sku')
//     //             ->where('sales.date', '>=', $thirtyDaysAgo)
//     //             ->where('sales.date', '<', $tomorrowStr)
//     //             ->select(
//     //                 DB::raw("COALESCE(NULLIF(products.category, ''), 'Tanpa Kategori / PG') as pg_name"),
//     //                 DB::raw('SUM(sale_items.quantity) as total_out')
//     //             )
//     //             ->groupBy('pg_name')
//     //             ->orderByDesc('total_out')
//     //             ->limit(7)
//     //             ->get();

//     //         return [
//     //             'totalStock'       => $totalStock,
//     //             'todayIn'          => (int) $todayIn,
//     //             'todayOut'         => (int) $todayOut,
//     //             'lowStockProducts' => $lowStockProducts,
//     //             'chart7Labels'     => $chart7Labels,
//     //             'chart7In'         => $chart7In,
//     //             'chart7Out'        => $chart7Out,
//     //             'chart30Labels'    => $topPgOut->pluck('pg_name')->values(),
//     //             'chart30Values'    => $topPgOut->pluck('total_out')->map(fn($v) => (int) $v)->values(),
//     //         ];
//     //     });

//     //     return response()->json([
//     //         'status' => 'success',
//     //         'data'   => $payload,
//     //         'inStockProducts' => $inStockProducts,
//     //     ]);
//     // }

//     // GET /api/web/inventory/dashboard
//     public function dashboard(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('dashboard_v2');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $today         = Carbon::today();
//             $tomorrowStr   = $today->copy()->addDay()->toDateString();
//             $sevenDaysFrom = $today->copy()->subDays(6)->toDateString();
//             $thirtyDaysAgo = $today->copy()->subDays(29)->toDateString();

//             // 1. Total Stok Seluruh Gudang
//             $totalStock = (int) ProductStock::sum('quantity');

//             // 2. Pergerakan 7 Hari (termasuk Hari Ini) -> 3 query GROUP BY
//             $purchase7Map = DB::table('purchase_items')
//                 ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
//                 ->where('purchases.date', '>=', $sevenDaysFrom)
//                 ->where('purchases.date', '<', $tomorrowStr)
//                 ->select(
//                     DB::raw('DATE(purchases.date) as d'),
//                     DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as qty')
//                 )
//                 ->groupBy('d')
//                 ->pluck('qty', 'd');

//             $sale7Map = DB::table('sale_items')
//                 ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
//                 ->where('sales.date', '>=', $sevenDaysFrom)
//                 ->where('sales.date', '<', $tomorrowStr)
//                 ->select(
//                     DB::raw('DATE(sales.date) as d'),
//                     DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty')
//                 )
//                 ->groupBy('d')
//                 ->pluck('qty', 'd');

//             $adj7Map = DB::table('stock_adjustments')
//                 ->where('date', '>=', $sevenDaysFrom)
//                 ->where('date', '<', $tomorrowStr)
//                 ->where('status', 'Approved')
//                 ->where(function ($q) {
//                     $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
//                 })
//                 ->select(
//                     DB::raw('DATE(date) as d'),
//                     DB::raw("COALESCE(SUM(CASE WHEN type = 'Penambahan' THEN quantity ELSE 0 END), 0) as qty_in"),
//                     DB::raw("COALESCE(SUM(CASE WHEN type = 'Pengurangan' THEN quantity ELSE 0 END), 0) as qty_out")
//                 )
//                 ->groupBy('d')
//                 ->get()
//                 ->keyBy('d');

//             $chart7Labels = [];
//             $chart7In     = [];
//             $chart7Out    = [];

//             for ($i = 6; $i >= 0; $i--) {
//                 $dateObj        = $today->copy()->subDays($i);
//                 $dateStr        = $dateObj->toDateString();
//                 $adjRow         = $adj7Map->get($dateStr);
//                 $chart7Labels[] = $dateObj->translatedFormat('d M');
//                 $chart7In[]     = (int) ($purchase7Map[$dateStr] ?? 0) + (int) ($adjRow->qty_in ?? 0);
//                 $chart7Out[]    = (int) ($sale7Map[$dateStr] ?? 0) + (int) ($adjRow->qty_out ?? 0);
//             }

//             // Hari ini = elemen terakhir grafik 7 hari
//             $todayIn  = end($chart7In) ?: 0;
//             $todayOut = end($chart7Out) ?: 0;

//             // 3. Rekap stok semua produk dalam 1 query GROUP BY (untuk lowStockProducts & inStockProducts)
//             $allProductStocks = Product::query()
//                 ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
//                 ->select(
//                     'products.id',
//                     'products.sku',
//                     'products.name',
//                     'products.category',
//                     'products.unit',
//                     'products.min_stock',
//                     DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
//                 )
//                 ->groupBy(
//                     'products.id',
//                     'products.sku',
//                     'products.name',
//                     'products.category',
//                     'products.unit',
//                     'products.min_stock'
//                 )
//                 ->get()
//                 ->map(fn($p) => [
//                     'id'          => (int) $p->id,
//                     'sku'         => $p->sku,
//                     'name'        => $p->name,
//                     'category'    => $p->category,
//                     'unit'        => $p->unit ?: 'Unit',
//                     'min_stock'   => (int) ($p->min_stock ?? 0),
//                     'total_stock' => (int) ($p->total_stock ?? 0),
//                 ]);

//             $lowStockProducts = $allProductStocks
//                 ->filter(fn($p) => ($p['min_stock'] > 0 && $p['total_stock'] <= $p['min_stock']) || $p['total_stock'] <= 0)
//                 ->sortBy('total_stock')
//                 ->values();

//             $inStockProducts = $allProductStocks
//                 ->filter(fn($p) => $p['total_stock'] > 0)
//                 ->sortByDesc('total_stock')
//                 ->values();

//             // 4. Grafik 30 Hari: Gula Keluar Terbanyak per PG / Kategori
//             $topPgOut = DB::table('sale_items')
//                 ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
//                 ->join('products', 'sale_items.product_sku', '=', 'products.sku')
//                 ->where('sales.date', '>=', $thirtyDaysAgo)
//                 ->where('sales.date', '<', $tomorrowStr)
//                 ->select(
//                     DB::raw("COALESCE(NULLIF(products.category, ''), 'Tanpa Kategori / PG') as pg_name"),
//                     DB::raw('SUM(sale_items.quantity) as total_out')
//                 )
//                 ->groupBy('pg_name')
//                 ->orderByDesc('total_out')
//                 ->limit(7)
//                 ->get();

//             return [
//                 'totalStock'       => $totalStock,
//                 'todayIn'          => (int) $todayIn,
//                 'todayOut'         => (int) $todayOut,
//                 'lowStockProducts' => $lowStockProducts,
//                 'inStockProducts'  => $inStockProducts,
//                 'chart7Labels'     => $chart7Labels,
//                 'chart7In'         => $chart7In,
//                 'chart7Out'        => $chart7Out,
//                 'chart30Labels'    => $topPgOut->pluck('pg_name')->values(),
//                 'chart30Values'    => $topPgOut->pluck('total_out')->map(fn($v) => (int) $v)->values(),
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/inventory/current-stock?warehouse_id=...&product_sku=...
//     public function getCurrentStock(Request $request): JsonResponse
//     {
//         $warehouseId = $request->query('warehouse_id');
//         $productSku  = $request->query('product_sku');

//         if (!$warehouseId || !$productSku) {
//             return response()->json(['stock' => 0, 'unit' => 'Unit', 'hpp' => 0]);
//         }

//         $row = DB::table('products')
//             ->leftJoin('product_stocks', function ($join) use ($warehouseId) {
//                 $join->on('products.sku', '=', 'product_stocks.product_sku')
//                     ->where('product_stocks.warehouse_id', '=', (int) $warehouseId);
//             })
//             ->where('products.sku', $productSku)
//             ->first([
//                 'products.unit',
//                 'products.hpp',
//                 'product_stocks.quantity',
//             ]);

//         return response()->json([
//             'stock' => (int) ($row->quantity ?? 0),
//             'unit'  => ($row && $row->unit) ? $row->unit : 'Unit',
//             'hpp'   => (float) ($row->hpp ?? 0),
//         ]);
//     }

//     // POST /api/web/inventory/adjust (Stock Opname + Foto Bukti S3)
//     public function adjustStock(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Inventori')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin melakukan Stock Opname.'], 403);
//         }

//         $validated = $request->validate([
//             'date'           => 'required|date',
//             'warehouse_id'   => 'required|exists:warehouses,id',
//             'product_sku'    => 'required|exists:products,sku',
//             'physical_stock' => 'required|integer|min:0',
//             'reason'         => 'nullable|string|max:255',
//             'evidence_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
//         ]);

//         DB::beginTransaction();
//         try {
//             $product     = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
//             $stockRecord = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );

//             $systemStock   = (int) $stockRecord->quantity;
//             $physicalStock = (int) $validated['physical_stock'];
//             $diff          = $physicalStock - $systemStock;

//             if ($diff === 0) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'success',
//                     'message' => 'Stok fisik sama persis dengan stok sistem (Selisih 0). Tidak perlu penyesuaian.',
//                 ]);
//             }

//             if (empty(trim($validated['reason'] ?? ''))) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Selisih stok terdeteksi! Berita Acara / Alasan wajib diisi.'], 422);
//             }
//             if (!$request->hasFile('evidence_photo')) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Selisih stok terdeteksi! Foto Bukti Opname wajib diunggah (Max 2MB).'], 422);
//             }

//             $photoPath  = $request->file('evidence_photo')->storePublicly('opname_evidences', 's3');
//             $type       = $diff > 0 ? 'Penambahan' : 'Pengurangan';
//             $qty        = abs($diff);
//             $totalValue = $qty * (float) $product->hpp;

//             $adj = StockAdjustment::create([
//                 'date'           => $validated['date'],
//                 'warehouse_id'   => $validated['warehouse_id'],
//                 'product_sku'    => $validated['product_sku'],
//                 'type'           => $type,
//                 'quantity'       => $qty,
//                 'reason'         => "[OPNAME: Sistem {$systemStock} -> Fisik {$physicalStock}] " . $validated['reason'],
//                 'purpose'        => 'Stock Opname',
//                 'status'         => 'Approved',
//                 'evidence_photo' => $photoPath,
//                 'total_value'    => $totalValue,
//             ]);

//             $stockRecord->quantity = $physicalStock;
//             $stockRecord->save();

//             $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, $type, $totalValue, $validated['reason']);

//             AuditLog::record(
//                 'TAMBAH',
//                 'Inventori',
//                 "Stock Opname SKU {$product->sku}: Sistem {$systemStock} -> Fisik {$physicalStock} ({$type} {$qty})",
//                 'stock_adjustments',
//                 [
//                     'warehouse_id' => $validated['warehouse_id'],
//                     'product_sku'  => $product->sku,
//                     'system_stock' => $systemStock,
//                 ],
//                 array_merge($adj->toArray(), ['new_stock' => $physicalStock])
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Stock Opname berhasil! Selisih {$type} {$qty} {$product->unit} telah disesuaikan & dijurnal.",
//                 'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()], 500);
//         }
//     }

//     // PUT /api/web/inventory/{id} (Dikunci demi audit)
//     public function update(): JsonResponse
//     {
//         return response()->json([
//             'status'  => 'error',
//             'message' => 'Akses dikunci: Transaksi inventori lama tidak dapat diedit demi integritas audit.',
//         ], 403);
//     }

//     // DELETE /api/web/inventory/{id} (Dikunci demi audit)
//     public function destroy(): JsonResponse
//     {
//         return response()->json([
//             'status'  => 'error',
//             'message' => 'Akses dikunci: Transaksi inventori lama tidak dapat dihapus. Gunakan Stock Opname baru jika perlu koreksi.',
//         ], 403);
//     }

//     // POST /api/web/inventory/transfer
//     public function transferStock(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'              => 'required|date',
//             'from_warehouse_id' => 'required|exists:warehouses,id',
//             'to_warehouse_id'   => 'required|exists:warehouses,id|different:from_warehouse_id',
//             'product_sku'       => 'required|exists:products,sku',
//             'quantity'          => 'required|integer|min:1',
//             'notes'             => 'nullable|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();

//             $sourceStock = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['from_warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );
//             if ($sourceStock->quantity < $validated['quantity']) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Gagal: Stok di Gudang Asal tidak mencukupi untuk dipindahkan.'], 422);
//             }

//             $oldSourceQty           = (int) $sourceStock->quantity;
//             $sourceStock->quantity -= $validated['quantity'];
//             $sourceStock->save();

//             $destStock = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['to_warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );
//             $oldDestQty           = (int) $destStock->quantity;
//             $destStock->quantity += $validated['quantity'];
//             $destStock->save();

//             $sjCode    = 'TRF-' . Carbon::now()->format('His');
//             $reasonOut = "[MUTASI KELUAR] Ke Gudang ID: {$validated['to_warehouse_id']} (SJ: {$sjCode}) - " . ($validated['notes'] ?? '');
//             $reasonIn  = "[MUTASI MASUK] Dari Gudang ID: {$validated['from_warehouse_id']} (SJ: {$sjCode}) - " . ($validated['notes'] ?? '');

//             $nowTs = now();
//             StockAdjustment::insert([
//                 [
//                     'date'         => $validated['date'],
//                     'warehouse_id' => $validated['from_warehouse_id'],
//                     'product_sku'  => $validated['product_sku'],
//                     'type'         => 'Pengurangan',
//                     'quantity'     => $validated['quantity'],
//                     'reason'       => $reasonOut,
//                     'status'       => 'Approved',
//                     'total_value'  => 0,
//                     'created_at'   => $nowTs,
//                     'updated_at'   => $nowTs,
//                 ],
//                 [
//                     'date'         => $validated['date'],
//                     'warehouse_id' => $validated['to_warehouse_id'],
//                     'product_sku'  => $validated['product_sku'],
//                     'type'         => 'Penambahan',
//                     'quantity'     => $validated['quantity'],
//                     'reason'       => $reasonIn,
//                     'status'       => 'Approved',
//                     'total_value'  => 0,
//                     'created_at'   => $nowTs,
//                     'updated_at'   => $nowTs,
//                 ],
//             ]);

//             AuditLog::record(
//                 'TAMBAH',
//                 'Inventori',
//                 "Mutasi internal {$validated['quantity']} unit SKU: {$product->sku} ({$sjCode})",
//                 'stock_adjustments',
//                 [
//                     'from_warehouse_id' => $validated['from_warehouse_id'],
//                     'from_stock_before' => $oldSourceQty,
//                     'to_warehouse_id'   => $validated['to_warehouse_id'],
//                     'to_stock_before'   => $oldDestQty,
//                 ],
//                 [
//                     'sj_code'          => $sjCode,
//                     'product_sku'      => $product->sku,
//                     'transfer_qty'     => (int) $validated['quantity'],
//                     'from_stock_after' => (int) $sourceStock->quantity,
//                     'to_stock_after'   => (int) $destStock->quantity,
//                 ]
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Mutasi antar gudang berhasil! Surat Jalan Internal ({$sjCode}) otomatis dicatat.",
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses mutasi stok: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/inventory/stock-in
//     public function stockInIndex(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('stock_in');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $stockIns = StockAdjustment::with([
//                 'product:sku,name,unit',
//                 'warehouse:id,name',
//             ])
//                 ->where('type', 'Penambahan')
//                 ->where(function ($q) {
//                     $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
//                 })
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get([
//                     'id',
//                     'date',
//                     'warehouse_id',
//                     'product_sku',
//                     'type',
//                     'quantity',
//                     'total_value',
//                     'reason',
//                     'status',
//                     'evidence_photo',
//                 ])
//                 ->map(fn($adj) => $this->formatAdjustment($adj))
//                 ->values();

//             return [
//                 'stockIns'   => $stockIns,
//                 'products'   => Product::orderBy('name', 'asc')->get(['sku', 'name', 'unit']),
//                 'warehouses' => Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']),
//                 'suppliers'  => Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get(['id', 'name']),
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/inventory/stock-in
//     public function stockIn(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Inventori')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat barang masuk.'], 403);
//         }

//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'contact_id'   => 'required|exists:contacts,id',
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'product_sku'  => 'required|exists:products,sku',
//             'quantity'     => 'required|integer|min:1',
//             'price'        => 'required|numeric|min:0',
//             'tax_mode'     => 'required|in:include,exclude',
//             'surat_jalan'  => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
//             'notes'        => 'nullable|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $supplier  = Contact::findOrFail($validated['contact_id']);
//             $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
//             $product   = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();

//             $qty        = (int) $validated['quantity'];
//             $inputPrice = (float) $validated['price'];

//             if ($validated['tax_mode'] === 'include') {
//                 $unitDpp    = $inputPrice / 1.11;
//                 $totalDpp   = $unitDpp * $qty;
//                 $grandTotal = $inputPrice * $qty;
//                 $totalPpn   = $grandTotal - $totalDpp;
//                 $taxLabel   = 'Include PPN';
//             } else {
//                 $unitDpp    = $inputPrice;
//                 $totalDpp   = $unitDpp * $qty;
//                 $totalPpn   = $totalDpp * 0.11;
//                 $grandTotal = $totalDpp + $totalPpn;
//                 $taxLabel   = 'Exclude PPN';
//             }

//             $sjPath = $request->file('surat_jalan')->storePublicly('surat_jalan', 's3');

//             $globalStock   = ProductStock::where('product_sku', $product->sku)->sum('quantity');
//             $oldTotalValue = $globalStock * (float) $product->hpp;
//             $newTotalStock = $globalStock + $qty;
//             $newHpp        = $newTotalStock > 0 ? ($oldTotalValue + $totalDpp) / $newTotalStock : $unitDpp;
//             $oldHpp        = (float) $product->hpp;
//             $oldBuyPrice   = (float) $product->buy_price;

//             $product->update([
//                 'hpp'       => $newHpp,
//                 'buy_price' => $unitDpp,
//             ]);

//             $stockRecord = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $warehouse->id, 'product_sku' => $product->sku],
//                 ['quantity' => 0]
//             );
//             $oldWhStock             = (int) $stockRecord->quantity;
//             $stockRecord->quantity += $qty;
//             $stockRecord->save();

//             $reasonText = "[MASUK - {$supplier->name} | {$taxLabel}] "
//                 . 'DPP: Rp ' . number_format($totalDpp, 0, ',', '.')
//                 . ' | PPN: Rp ' . number_format($totalPpn, 0, ',', '.')
//                 . (!empty($validated['notes']) ? ' | ' . $validated['notes'] : '');

//             $adj = StockAdjustment::create([
//                 'date'           => $validated['date'],
//                 'warehouse_id'   => $warehouse->id,
//                 'product_sku'    => $product->sku,
//                 'type'           => 'Penambahan',
//                 'quantity'       => $qty,
//                 'purpose'        => 'Barang Masuk',
//                 'reason'         => $reasonText,
//                 'status'         => 'Approved',
//                 'evidence_photo' => $sjPath,
//                 'total_value'    => $grandTotal,
//             ]);

//             if ($grandTotal > 0) {
//                 $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                     ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);
//                 $apAcc = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
//                     ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);

//                 if ($invAcc && $apAcc) {
//                     $jCode   = 'IN-' . $product->sku . '-' . Carbon::now()->format('YmdHis');
//                     $journal = Journal::create([
//                         'date'         => $validated['date'],
//                         'description'  => "Barang Masuk ({$supplier->name}) ke {$warehouse->name} - SKU {$product->sku} ({$jCode})",
//                         'reference_no' => $jCode,
//                     ]);
//                     JournalEntry::insert([
//                         ['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $grandTotal, 'credit' => 0],
//                         ['journal_id' => $journal->id, 'account_code' => $apAcc->code, 'debit' => 0, 'credit' => $grandTotal],
//                     ]);
//                 }
//             }

//             AuditLog::record(
//                 'TAMBAH',
//                 'Inventori',
//                 "Barang Masuk {$qty} {$product->unit} SKU {$product->sku} dari {$supplier->name} ke {$warehouse->name} (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ')',
//                 'stock_adjustments',
//                 [
//                     'warehouse_stock' => $oldWhStock,
//                     'hpp'             => $oldHpp,
//                     'buy_price'       => $oldBuyPrice,
//                 ],
//                 array_merge($adj->toArray(), [
//                     'warehouse_stock_after' => (int) $stockRecord->quantity,
//                     'hpp_after'             => round($newHpp, 2),
//                     'buy_price_after'       => round($unitDpp, 2),
//                 ])
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Barang Masuk berhasil! Stok {$product->name} di {$warehouse->name} bertambah +{$qty} {$product->unit}.",
//                 'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses barang masuk: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/inventory/stock-out
//     public function stockOutIndex(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('stock_out');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $stockOuts = StockAdjustment::with([
//                 'product:sku,name,unit',
//                 'warehouse:id,name',
//             ])
//                 ->where('type', 'Pengurangan')
//                 ->where(function ($q) {
//                     $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
//                 })
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get([
//                     'id',
//                     'date',
//                     'warehouse_id',
//                     'product_sku',
//                     'type',
//                     'quantity',
//                     'purpose',
//                     'total_value',
//                     'reason',
//                     'status',
//                     'evidence_photo',
//                 ])
//                 ->map(fn($adj) => $this->formatAdjustment($adj))
//                 ->values();

//             return [
//                 'stockOuts'  => $stockOuts,
//                 'products'   => Product::orderBy('name', 'asc')->get(['sku', 'name', 'unit']),
//                 'warehouses' => Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']),
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/inventory/stock-out
//     // public function stockOut(Request $request): JsonResponse
//     // {
//     //     if (!CompanySetting::canAction('C', 'Inventori')) {
//     //         return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat barang keluar.'], 403);
//     //     }

//     //     $validated = $request->validate([
//     //         'date'         => 'required|date',
//     //         'warehouse_id' => 'required|exists:warehouses,id',
//     //         'product_sku'  => 'required|exists:products,sku',
//     //         'quantity'     => 'required|integer|min:1',
//     //         'purpose'      => 'required|in:Produksi,Penjualan,Rusak',
//     //         'reason'       => 'required|string|max:255',
//     //     ]);

//     //     DB::beginTransaction();
//     //     try {
//     //         $product     = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
//     //         $stockRecord = ProductStock::firstOrCreate(
//     //             ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
//     //             ['quantity' => 0]
//     //         );

//     //         if ($stockRecord->quantity < $validated['quantity']) {
//     //             DB::rollBack();
//     //             return response()->json([
//     //                 'status'  => 'error',
//     //                 'message' => "Stok tidak mencukupi! Sisa stok di gudang hanya {$stockRecord->quantity} {$product->unit}.",
//     //             ], 422);
//     //         }

//     //         $totalValue    = $validated['quantity'] * (float) $product->hpp;
//     //         $needsApproval = $totalValue > 1000000;
//     //         $oldQty        = (int) $stockRecord->quantity;

//     //         $adj = StockAdjustment::create([
//     //             'date'         => $validated['date'],
//     //             'warehouse_id' => $validated['warehouse_id'],
//     //             'product_sku'  => $validated['product_sku'],
//     //             'type'         => 'Pengurangan',
//     //             'quantity'     => $validated['quantity'],
//     //             'purpose'      => $validated['purpose'],
//     //             'reason'       => "[KELUAR - {$validated['purpose']}] " . $validated['reason'],
//     //             'status'       => $needsApproval ? 'Menunggu Approval' : 'Approved',
//     //             'total_value'  => $totalValue,
//     //         ]);

//     //         if ($needsApproval) {
//     //             AuditLog::record(
//     //                 'TAMBAH',
//     //                 'Inventori',
//     //                 "Pengajuan Barang Keluar ({$validated['purpose']}) SKU {$product->sku} senilai Rp " . number_format($totalValue, 0, ',', '.') . ' - Menunggu Approval Bos',
//     //                 'stock_adjustments',
//     //                 ['warehouse_stock' => $oldQty],
//     //                 $adj->toArray()
//     //             );
//     //             DB::commit();
//     //             $this->clearRelatedCaches();

//     //             return response()->json([
//     //                 'status'  => 'success',
//     //                 'message' => 'Transaksi di atas Rp 1.000.000! Pengajuan Barang Keluar tersimpan dengan status Menunggu Approval Bos.',
//     //                 'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
//     //             ], 201);
//     //         }

//     //         $stockRecord->quantity -= $validated['quantity'];
//     //         $stockRecord->save();

//     //         $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, 'Pengurangan', $totalValue, $adj->reason);

//     //         AuditLog::record(
//     //             'TAMBAH',
//     //             'Inventori',
//     //             "Barang Keluar ({$validated['purpose']}) {$validated['quantity']} {$product->unit} SKU {$product->sku}",
//     //             'stock_adjustments',
//     //             ['warehouse_stock' => $oldQty],
//     //             array_merge($adj->toArray(), ['warehouse_stock_after' => (int) $stockRecord->quantity])
//     //         );

//     //         DB::commit();
//     //         $this->clearRelatedCaches();

//     //         return response()->json([
//     //             'status'  => 'success',
//     //             'message' => 'Barang keluar berhasil dicatat dan stok telah dikurangi.',
//     //             'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
//     //         ], 201);
//     //     } catch (\Exception $e) {
//     //         DB::rollBack();
//     //         return response()->json(['status' => 'error', 'message' => 'Gagal memproses barang keluar: ' . $e->getMessage()], 500);
//     //     }
//     // }

//     // POST /api/web/inventory/stock-out
//     public function stockOut(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Inventori')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat barang keluar.'], 403);
//         }

//         $validated = $request->validate([
//             'date'          => 'required|date',
//             'warehouse_id'  => 'required|exists:warehouses,id',
//             'product_sku'   => 'required|exists:products,sku',
//             'sak_qty'       => 'nullable|integer|min:1',
//             'quantity'      => 'required_without:sak_qty|integer|min:1',
//             'purpose'       => 'required|in:Produksi,Penjualan,Rusak',
//             'driver_name'   => 'nullable|string|max:100',
//             'vehicle_plate' => 'nullable|string|max:30',
//             'reason'        => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $product     = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
//             $stockRecord = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );

//             // Konversi otomatis Sak -> Kg (1 Sak = 50 Kg)
//             $sakQty       = isset($validated['sak_qty']) ? (int) $validated['sak_qty'] : null;
//             $qty          = $sakQty !== null ? ($sakQty * 50) : (int) $validated['quantity'];
//             $driverName   = trim((string) ($validated['driver_name'] ?? ''));
//             $vehiclePlate = trim((string) ($validated['vehicle_plate'] ?? ''));

//             if ($stockRecord->quantity < $qty) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Stok tidak mencukupi! Diminta {$qty} Kg, sisa stok di gudang hanya {$stockRecord->quantity} {$product->unit}.",
//                 ], 422);
//             }

//             $totalValue    = $qty * (float) $product->hpp;
//             $needsApproval = $totalValue > 1000000;
//             $oldQty        = (int) $stockRecord->quantity;

//             $metaParts = [];
//             if ($sakQty !== null) {
//                 $metaParts[] = "{$sakQty} Sak ({$qty} Kg)";
//             }
//             if ($driverName !== '') {
//                 $metaParts[] = "Supir: {$driverName}";
//             }
//             if ($vehiclePlate !== '') {
//                 $metaParts[] = "Plat: {$vehiclePlate}";
//             }
//             $metaParts[] = trim($validated['reason']);

//             $reasonText = "[KELUAR - {$validated['purpose']}] " . implode(' | ', $metaParts);

//             $adj = StockAdjustment::create([
//                 'date'         => $validated['date'],
//                 'warehouse_id' => $validated['warehouse_id'],
//                 'product_sku'  => $validated['product_sku'],
//                 'type'         => 'Pengurangan',
//                 'quantity'     => $qty,
//                 'purpose'      => $validated['purpose'],
//                 'reason'       => $reasonText,
//                 'status'       => $needsApproval ? 'Menunggu Approval' : 'Approved',
//                 'total_value'  => $totalValue,
//             ]);

//             $qtySummary = $sakQty !== null ? "{$sakQty} Sak ({$qty} Kg)" : "{$qty} {$product->unit}";

//             if ($needsApproval) {
//                 AuditLog::record(
//                     'TAMBAH',
//                     'Inventori',
//                     "Pengajuan Barang Keluar ({$validated['purpose']}) {$qtySummary} SKU {$product->sku} - Menunggu Approval Bos",
//                     'stock_adjustments',
//                     ['warehouse_stock' => $oldQty],
//                     $adj->toArray()
//                 );
//                 DB::commit();
//                 $this->clearRelatedCaches();

//                 return response()->json([
//                     'status'  => 'success',
//                     'message' => 'Transaksi di atas Rp 1.000.000! Pengajuan Barang Keluar tersimpan dengan status Menunggu Approval Bos.',
//                     'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
//                 ], 201);
//             }

//             $stockRecord->quantity -= $qty;
//             $stockRecord->save();

//             $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, 'Pengurangan', $totalValue, $adj->reason);

//             AuditLog::record(
//                 'TAMBAH',
//                 'Inventori',
//                 "Barang Keluar ({$validated['purpose']}) {$qtySummary} SKU {$product->sku}"
//                     . ($driverName !== '' ? " | Supir: {$driverName}" : '')
//                     . ($vehiclePlate !== '' ? " | Plat: {$vehiclePlate}" : ''),
//                 'stock_adjustments',
//                 ['warehouse_stock' => $oldQty],
//                 array_merge($adj->toArray(), ['warehouse_stock_after' => (int) $stockRecord->quantity])
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Barang keluar ({$qtySummary}) berhasil dicatat dan stok telah dikurangi.",
//                 'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses barang keluar: ' . $e->getMessage()], 500);
//         }
//     }

//     // POST /api/web/inventory/{id}/approve
//     public function approveAdjustment(Request $request, int $id): JsonResponse
//     {
//         $user         = $request->user();
//         $allowedRoles = ['Direktur', 'Developer', 'HEAD/SPV'];
//         if (!in_array($user->role, $allowedRoles, true) && !CompanySetting::canAction('U', 'Persetujuan')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Hanya SuperAdmin / Direktur yang dapat menyetujui transaksi ini.'], 403);
//         }

//         DB::beginTransaction();
//         try {
//             $adj = StockAdjustment::lockForUpdate()->findOrFail($id);
//             if ($adj->status !== 'Menunggu Approval') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Transaksi ini sudah diproses sebelumnya.'], 422);
//             }

//             $product     = Product::where('sku', $adj->product_sku)->lockForUpdate()->first();
//             $stockRecord = ProductStock::where('warehouse_id', $adj->warehouse_id)
//                 ->where('product_sku', $adj->product_sku)
//                 ->lockForUpdate()
//                 ->first();

//             if (!$stockRecord || $stockRecord->quantity < $adj->quantity) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Approval gagal: Stok di gudang saat ini tidak lagi mencukupi.'], 422);
//             }

//             $oldData = [
//                 'adjustment_id'   => $adj->id,
//                 'status'          => $adj->status,
//                 'warehouse_stock' => (int) $stockRecord->quantity,
//             ];

//             $stockRecord->quantity -= $adj->quantity;
//             $stockRecord->save();

//             $adj->status = 'Approved';
//             $adj->save();

//             $this->createAdjustmentJournal($adj->date, $adj->warehouse_id, $product, 'Pengurangan', (float) $adj->total_value, $adj->reason);

//             AuditLog::record(
//                 'APPROVE',
//                 'Inventori',
//                 "Menyetujui Barang Keluar ID #{$adj->id} (SKU {$adj->product_sku}, Qty {$adj->quantity})",
//                 'stock_adjustments',
//                 $oldData,
//                 [
//                     'adjustment_id'   => $adj->id,
//                     'status'          => $adj->status,
//                     'warehouse_stock' => (int) $stockRecord->quantity,
//                 ]
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Transaksi berhasil disetujui! Stok telah dipotong dan jurnal tercatat.',
//                 'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal menyetujui transaksi: ' . $e->getMessage()], 500);
//         }
//     }

//     private function createAdjustmentJournal($date, $warehouseId, $product, $type, $totalValue, $reason): void
//     {
//         if ($totalValue <= 0) {
//             return;
//         }

//         $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//             ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);
//         $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//             ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);

//         if ($invAcc && $cogsAcc) {
//             $jCode   = 'ADJ-' . $product->sku . '-' . Carbon::now()->format('YmdHis');
//             $journal = Journal::create([
//                 'date'         => $date,
//                 'description'  => "Penyesuaian Stok Gudang ID:{$warehouseId} - {$reason} ({$jCode})",
//                 'reference_no' => $jCode,
//             ]);

//             if ($type === 'Penambahan') {
//                 JournalEntry::insert([
//                     ['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $totalValue, 'credit' => 0],
//                     ['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalValue],
//                 ]);
//             } else {
//                 JournalEntry::insert([
//                     ['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => $totalValue, 'credit' => 0],
//                     ['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalValue],
//                 ]);
//             }
//         }
//     }

//     // OPTIMASI MASSIF: Dari 7*N query menjadi 5 query konstan GROUP BY product_sku!
//     private function buildReportData(Request $request): array
//     {
//         $startDate   = (string) $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
//         $endDate     = (string) $request->query('end_date', Carbon::today()->toDateString());
//         $warehouseId = $request->query('warehouse_id');
//         $category    = trim((string) $request->query('category', ''));

//         $endNextDay = Carbon::parse($endDate)->addDay()->toDateString();

//         $warehouses        = Warehouse::orderBy('name', 'asc')->get(['id', 'name']);
//         $selectedWarehouse = $warehouseId ? $warehouses->firstWhere('id', (int) $warehouseId) : null;
//         $whNameFilter      = $selectedWarehouse ? $selectedWarehouse->name : null;

//         $productsQuery = Product::orderBy('name', 'asc');
//         if ($category !== '') {
//             $productsQuery->where('category', $category);
//         }
//         $products = $productsQuery->get(['sku', 'name', 'category', 'unit', 'min_stock', 'hpp']);
//         $skus     = $products->pluck('sku')->all();

//         $stocksMap   = collect();
//         $poAggMap    = collect();
//         $soAggMap    = collect();
//         $adjAggMap   = collect();

//         if (!empty($skus)) {
//             // 1. Stok akhir per SKU
//             $stocksMap = DB::table('product_stocks')
//                 ->whereIn('product_sku', $skus)
//                 ->when($warehouseId, fn($q) => $q->where('warehouse_id', (int) $warehouseId))
//                 ->select('product_sku', DB::raw('COALESCE(SUM(quantity), 0) as total_qty'))
//                 ->groupBy('product_sku')
//                 ->pluck('total_qty', 'product_sku');

//             // 2. Total Masuk & Tanggal Terakhir dari PO (1 query GROUP BY)
//             $poAggMap = DB::table('purchase_items')
//                 ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
//                 ->whereIn('purchase_items.product_sku', $skus)
//                 ->where('purchases.date', '>=', $startDate)
//                 ->where('purchases.date', '<', $endNextDay)
//                 ->when($whNameFilter, fn($q) => $q->where('purchases.notes', 'LIKE', '%' . $whNameFilter . '%'))
//                 ->select(
//                     'purchase_items.product_sku',
//                     DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as qty_in'),
//                     DB::raw('MAX(purchases.date) as last_date')
//                 )
//                 ->groupBy('purchase_items.product_sku')
//                 ->get()
//                 ->keyBy('product_sku');

//             // 3. Total Keluar & Tanggal Terakhir dari SO (1 query GROUP BY)
//             $soAggMap = DB::table('sale_items')
//                 ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
//                 ->whereIn('sale_items.product_sku', $skus)
//                 ->where('sales.date', '>=', $startDate)
//                 ->where('sales.date', '<', $endNextDay)
//                 ->when($whNameFilter, fn($q) => $q->where('sales.notes', 'LIKE', '%' . $whNameFilter . '%'))
//                 ->select(
//                     'sale_items.product_sku',
//                     DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty_out'),
//                     DB::raw('MAX(sales.date) as last_date')
//                 )
//                 ->groupBy('sale_items.product_sku')
//                 ->get()
//                 ->keyBy('product_sku');

//             // 4. Total Penyesuaian Masuk/Keluar & Tanggal Terakhir (1 query GROUP BY)
//             $adjAggMap = DB::table('stock_adjustments')
//                 ->whereIn('product_sku', $skus)
//                 ->where('date', '>=', $startDate)
//                 ->where('date', '<', $endNextDay)
//                 ->where('status', 'Approved')
//                 ->where(function ($q) {
//                     $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
//                 })
//                 ->when($warehouseId, fn($q) => $q->where('warehouse_id', (int) $warehouseId))
//                 ->select(
//                     'product_sku',
//                     DB::raw("COALESCE(SUM(CASE WHEN type = 'Penambahan' THEN quantity ELSE 0 END), 0) as qty_in"),
//                     DB::raw("COALESCE(SUM(CASE WHEN type = 'Pengurangan' THEN quantity ELSE 0 END), 0) as qty_out"),
//                     DB::raw('MAX(date) as last_date')
//                 )
//                 ->groupBy('product_sku')
//                 ->get()
//                 ->keyBy('product_sku');
//         }

//         $rows              = [];
//         $totalInQty        = 0;
//         $totalOutQty       = 0;
//         $totalInTon        = 0.0;
//         $totalOutTon       = 0.0;
//         $totalCurrentStock = 0;

//         foreach ($products as $p) {
//             $poRow  = $poAggMap->get($p->sku);
//             $soRow  = $soAggMap->get($p->sku);
//             $adjRow = $adjAggMap->get($p->sku);

//             $currentStock = (int) ($stocksMap[$p->sku] ?? 0);
//             $qtyIn        = (int) ($poRow->qty_in ?? 0) + (int) ($adjRow->qty_in ?? 0);
//             $qtyOut       = (int) ($soRow->qty_out ?? 0) + (int) ($adjRow->qty_out ?? 0);
//             $inTon        = $this->convertToTon($qtyIn, $p->unit);
//             $outTon       = $this->convertToTon($qtyOut, $p->unit);

//             $totalInQty        += $qtyIn;
//             $totalOutQty       += $qtyOut;
//             $totalInTon        += $inTon;
//             $totalOutTon       += $outTon;
//             $totalCurrentStock += $currentStock;

//             $lastDate = collect([
//                 $poRow->last_date ?? null,
//                 $soRow->last_date ?? null,
//                 $adjRow->last_date ?? null,
//             ])->filter()->max();

//             $rows[] = [
//                 'last_date'     => $lastDate,
//                 'sku'           => $p->sku,
//                 'name'          => $p->name,
//                 'category'      => $p->category ?: '-',
//                 'unit'          => $p->unit ?: 'Unit',
//                 'min_stock'     => (int) $p->min_stock,
//                 'qty_in'        => $qtyIn,
//                 'qty_out'       => $qtyOut,
//                 'in_ton'        => $inTon,
//                 'out_ton'       => $outTon,
//                 'current_stock' => $currentStock,
//                 'hpp'           => (float) $p->hpp,
//             ];
//         }

//         $categories = Product::whereNotNull('category')
//             ->where('category', '!=', '')
//             ->distinct()
//             ->orderBy('category', 'asc')
//             ->pluck('category')
//             ->values();

//         return [
//             'rows'              => $rows,
//             'warehouses'        => $warehouses,
//             'categories'        => $categories,
//             'selectedWarehouse' => $selectedWarehouse,
//             'startDate'         => $startDate,
//             'endDate'           => $endDate,
//             'warehouseId'       => $warehouseId,
//             'category'          => $category !== '' ? $category : null,
//             'totalInQty'        => $totalInQty,
//             'totalOutQty'       => $totalOutQty,
//             'totalInTon'        => $totalInTon,
//             'totalOutTon'       => $totalOutTon,
//             'totalCurrentStock' => $totalCurrentStock,
//         ];
//     }

//     // GET /api/web/inventory/report
//     public function report(Request $request): JsonResponse
//     {
//         $startDate   = (string) $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
//         $endDate     = (string) $request->query('end_date', Carbon::today()->toDateString());
//         $warehouseId = (string) $request->query('warehouse_id', '');
//         $category    = trim((string) $request->query('category', ''));

//         $key = $this->cacheKey('report_' . md5("{$startDate}|{$endDate}|{$warehouseId}|" . strtolower($category)));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $data = Cache::remember($key, now()->addSeconds(60), fn() => $this->buildReportData($request));

//         return response()->json([
//             'status' => 'success',
//             'data'   => $data,
//         ]);
//     }

//     // GET /api/web/inventory/report/export?format=excel|json
//     public function exportReport(Request $request)
//     {
//         $format = $request->query('format', 'json');
//         $data   = $this->buildReportData($request);

//         if ($format === 'excel') {
//             $filename = "Laporan_Stok_{$data['startDate']}_sd_{$data['endDate']}.xls";
//             $headers  = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename={$filename}",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($data) {
//                 $whName  = $data['selectedWarehouse'] ? $data['selectedWarehouse']->name : 'Semua Gudang';
//                 $catName = $data['category'] ?: 'Semua Kategori / PG';

//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="9" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="9" style="font-size:13px; font-weight:bold; text-align:center;">LAPORAN STOK & MUTASI GULA HARIAN</th></tr>';
//                 echo '<tr><td colspan="9" style="text-align:center; font-size:11px;">Periode: ' . e($data['startDate']) . ' s/d ' . e($data['endDate']) . ' | Gudang: ' . e($whName) . ' | Kategori: ' . e($catName) . '</td></tr>';
//                 echo '<tr><td colspan="9"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 11px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;"><tr>';
//                 echo '<th style="padding:6px;">Tanggal</th><th style="padding:6px;">SKU</th><th style="padding:6px;">Nama Barang</th><th style="padding:6px;">Kategori / PG</th>';
//                 echo '<th style="padding:6px;">Satuan</th><th style="padding:6px;">Masuk (Qty)</th><th style="padding:6px;">Masuk (Ton)</th>';
//                 echo '<th style="padding:6px;">Keluar (Qty)</th><th style="padding:6px;">Stok Akhir</th>';
//                 echo '</tr></thead><tbody>';

//                 foreach ($data['rows'] as $r) {
//                     $tgl = !empty($r['last_date']) ? Carbon::parse($r['last_date'])->format('d/m/Y') : '-';
//                     echo '<tr>';
//                     echo '<td style="padding:6px; text-align:center;">' . e($tgl) . '</td>';
//                     echo '<td style="padding:6px; font-weight:bold;">' . e($r['sku']) . '</td>';
//                     echo '<td style="padding:6px;">' . e($r['name']) . '</td>';
//                     echo '<td style="padding:6px; text-align:center;">' . e($r['category']) . '</td>';
//                     echo '<td style="padding:6px; text-align:center;">' . e($r['unit']) . '</td>';
//                     echo '<td style="padding:6px; text-align:right; color:#059669;">' . number_format($r['qty_in'], 0, ',', '.') . '</td>';
//                     echo '<td style="padding:6px; text-align:right; font-weight:bold;">' . number_format($r['in_ton'], 2, ',', '.') . '</td>';
//                     echo '<td style="padding:6px; text-align:right; color:#dc2626;">' . number_format($r['qty_out'], 0, ',', '.') . '</td>';
//                     echo '<td style="padding:6px; text-align:right; font-weight:bold;">' . number_format($r['current_stock'], 0, ',', '.') . '</td>';
//                     echo '</tr>';
//                 }

//                 echo '<tr style="background-color:#f8fafc; font-weight:bold;">';
//                 echo '<td colspan="5" style="padding:6px; text-align:right;">TOTAL</td>';
//                 echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalInQty'], 0, ',', '.') . '</td>';
//                 echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalInTon'], 2, ',', '.') . ' Ton</td>';
//                 echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalOutQty'], 0, ',', '.') . '</td>';
//                 echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalCurrentStock'], 0, ',', '.') . '</td>';
//                 echo '</tr></tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => $data,
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\Contact;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InventoryController extends Controller
{
    private const CACHE_VER_KEY = 'api_web_inventory_ver';

    private function cacheKey(string $suffix): string
    {
        $ver = Cache::get(self::CACHE_VER_KEY, 1);
        return "api_web_inventory_v{$ver}_{$suffix}";
    }

    private function clearRelatedCaches(): void
    {
        Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
        Cache::put('api_web_products_ver', (int) Cache::get('api_web_products_ver', 1) + 1, now()->addDays(7));
        Cache::put('api_web_purchases_ver', (int) Cache::get('api_web_purchases_ver', 1) + 1, now()->addDays(7));
        Cache::put('api_web_sales_ver', (int) Cache::get('api_web_sales_ver', 1) + 1, now()->addDays(7));
        Cache::put('api_web_journals_ver', (int) Cache::get('api_web_journals_ver', 1) + 1, now()->addDays(7));
        Cache::forget('api_web_accounts_coa_v1');
        Cache::forget('api_web_dashboard_v2');
    }

    /**
     * Cocokkan sub-akun detail berdasarkan prefix CoA (16% Persediaan, 31% Hutang Usaha, 60% HPP)
     * dan kata kunci komoditas pada nama produk (Gula / Beras / Minyak / Susu).
     */
    private function resolveAccountCodeByPrefixAndProduct(string $prefix, ?string $productName = null): ?string
    {
        $accounts = Account::where('code', 'LIKE', $prefix . '%')
            ->where('is_header', false)
            ->orderBy('code', 'asc')
            ->get(['code', 'name']);

        if ($accounts->isEmpty()) {
            return null;
        }

        $haystack = mb_strtolower(trim((string) ($productName ?? '')));
        if ($haystack !== '') {
            foreach (['gula', 'beras', 'minyak', 'susu'] as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    $matched = $accounts->first(
                        fn($acc) => str_contains(mb_strtolower($acc->name), $keyword)
                    );
                    if ($matched) {
                        return $matched->code;
                    }
                }
            }
        }

        return $accounts->first()->code;
    }

    private function convertToTon($qty, $unit): float
    {
        $u = strtolower(trim($unit ?? ''));
        if ($u === 'ton') {
            return (float) $qty;
        }
        if ($u === 'kg' || $u === 'kilogram') {
            return (float) $qty / 1000;
        }
        if ($u === 'karung' || $u === 'sak') {
            return ((float) $qty * 50) / 1000;
        }
        return 0.0;
    }

    private function resolveS3Url(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        try {
            return Storage::disk('s3')->url($path);
        } catch (\Throwable $e) {
            return $path;
        }
    }

    private function formatAdjustment(StockAdjustment $adj): array
    {
        $arr                       = $adj->toArray();
        $arr['quantity']           = (int) $adj->quantity;
        $arr['total_value']        = (float) ($adj->total_value ?? 0);
        $arr['evidence_photo_url'] = $this->resolveS3Url($adj->evidence_photo);
        return $arr;
    }

    // GET /api/web/inventory
    public function index(Request $request): JsonResponse
    {
        $key = $this->cacheKey('index');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $adjustments = StockAdjustment::with([
                'product:sku,name,unit',
                'warehouse:id,name',
            ])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get([
                    'id',
                    'date',
                    'warehouse_id',
                    'product_sku',
                    'type',
                    'quantity',
                    'purpose',
                    'reason',
                    'status',
                    'evidence_photo',
                    'total_value',
                ])
                ->map(fn($adj) => $this->formatAdjustment($adj))
                ->values();

            $products   = Product::orderBy('name', 'asc')->get(['sku', 'name', 'unit']);
            $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);
            $suppliers  = Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get(['id', 'name']);

            return [
                'adjustments' => $adjustments,
                'products'    => $products,
                'warehouses'  => $warehouses,
                'suppliers'   => $suppliers,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/inventory/dashboard
    public function dashboard(Request $request): JsonResponse
    {
        $key = $this->cacheKey('dashboard_v2');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $today         = Carbon::today();
            $tomorrowStr   = $today->copy()->addDay()->toDateString();
            $sevenDaysFrom = $today->copy()->subDays(6)->toDateString();
            $thirtyDaysAgo = $today->copy()->subDays(29)->toDateString();

            // 1. Total Stok Seluruh Gudang
            $totalStock = (int) ProductStock::sum('quantity');

            // 2. Pergerakan 7 Hari (termasuk Hari Ini) -> 3 query GROUP BY
            $purchase7Map = DB::table('purchase_items')
                ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
                ->where('purchases.date', '>=', $sevenDaysFrom)
                ->where('purchases.date', '<', $tomorrowStr)
                ->select(
                    DB::raw('DATE(purchases.date) as d'),
                    DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as qty')
                )
                ->groupBy('d')
                ->pluck('qty', 'd');

            $sale7Map = DB::table('sale_items')
                ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->where('sales.date', '>=', $sevenDaysFrom)
                ->where('sales.date', '<', $tomorrowStr)
                ->select(
                    DB::raw('DATE(sales.date) as d'),
                    DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty')
                )
                ->groupBy('d')
                ->pluck('qty', 'd');

            $adj7Map = DB::table('stock_adjustments')
                ->where('date', '>=', $sevenDaysFrom)
                ->where('date', '<', $tomorrowStr)
                ->where('status', 'Approved')
                ->where(function ($q) {
                    $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
                })
                ->select(
                    DB::raw('DATE(date) as d'),
                    DB::raw("COALESCE(SUM(CASE WHEN type = 'Penambahan' THEN quantity ELSE 0 END), 0) as qty_in"),
                    DB::raw("COALESCE(SUM(CASE WHEN type = 'Pengurangan' THEN quantity ELSE 0 END), 0) as qty_out")
                )
                ->groupBy('d')
                ->get()
                ->keyBy('d');

            $chart7Labels = [];
            $chart7In     = [];
            $chart7Out    = [];

            for ($i = 6; $i >= 0; $i--) {
                $dateObj        = $today->copy()->subDays($i);
                $dateStr        = $dateObj->toDateString();
                $adjRow         = $adj7Map->get($dateStr);
                $chart7Labels[] = $dateObj->translatedFormat('d M');
                $chart7In[]     = (int) ($purchase7Map[$dateStr] ?? 0) + (int) ($adjRow->qty_in ?? 0);
                $chart7Out[]    = (int) ($sale7Map[$dateStr] ?? 0) + (int) ($adjRow->qty_out ?? 0);
            }

            // Hari ini = elemen terakhir grafik 7 hari
            $todayIn  = end($chart7In) ?: 0;
            $todayOut = end($chart7Out) ?: 0;

            // 3. Rekap stok semua produk dalam 1 query GROUP BY (untuk lowStockProducts & inStockProducts)
            $allProductStocks = Product::query()
                ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
                ->select(
                    'products.id',
                    'products.sku',
                    'products.name',
                    'products.category',
                    'products.unit',
                    'products.min_stock',
                    DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
                )
                ->groupBy(
                    'products.id',
                    'products.sku',
                    'products.name',
                    'products.category',
                    'products.unit',
                    'products.min_stock'
                )
                ->get()
                ->map(fn($p) => [
                    'id'          => (int) $p->id,
                    'sku'         => $p->sku,
                    'name'        => $p->name,
                    'category'    => $p->category,
                    'unit'        => $p->unit ?: 'Unit',
                    'min_stock'   => (int) ($p->min_stock ?? 0),
                    'total_stock' => (int) ($p->total_stock ?? 0),
                ]);

            $lowStockProducts = $allProductStocks
                ->filter(fn($p) => ($p['min_stock'] > 0 && $p['total_stock'] <= $p['min_stock']) || $p['total_stock'] <= 0)
                ->sortBy('total_stock')
                ->values();

            $inStockProducts = $allProductStocks
                ->filter(fn($p) => $p['total_stock'] > 0)
                ->sortByDesc('total_stock')
                ->values();

            // 4. Grafik 30 Hari: Gula Keluar Terbanyak per PG / Kategori
            $topPgOut = DB::table('sale_items')
                ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->join('products', 'sale_items.product_sku', '=', 'products.sku')
                ->where('sales.date', '>=', $thirtyDaysAgo)
                ->where('sales.date', '<', $tomorrowStr)
                ->select(
                    DB::raw("COALESCE(NULLIF(products.category, ''), 'Tanpa Kategori / PG') as pg_name"),
                    DB::raw('SUM(sale_items.quantity) as total_out')
                )
                ->groupBy('pg_name')
                ->orderByDesc('total_out')
                ->limit(7)
                ->get();

            return [
                'totalStock'       => $totalStock,
                'todayIn'          => (int) $todayIn,
                'todayOut'         => (int) $todayOut,
                'lowStockProducts' => $lowStockProducts,
                'inStockProducts'  => $inStockProducts,
                'chart7Labels'     => $chart7Labels,
                'chart7In'         => $chart7In,
                'chart7Out'        => $chart7Out,
                'chart30Labels'    => $topPgOut->pluck('pg_name')->values(),
                'chart30Values'    => $topPgOut->pluck('total_out')->map(fn($v) => (int) $v)->values(),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/inventory/current-stock?warehouse_id=...&product_sku=...
    public function getCurrentStock(Request $request): JsonResponse
    {
        $warehouseId = $request->query('warehouse_id');
        $productSku  = $request->query('product_sku');

        if (!$warehouseId || !$productSku) {
            return response()->json(['stock' => 0, 'unit' => 'Unit', 'hpp' => 0]);
        }

        $row = DB::table('products')
            ->leftJoin('product_stocks', function ($join) use ($warehouseId) {
                $join->on('products.sku', '=', 'product_stocks.product_sku')
                    ->where('product_stocks.warehouse_id', '=', (int) $warehouseId);
            })
            ->where('products.sku', $productSku)
            ->first([
                'products.unit',
                'products.hpp',
                'product_stocks.quantity',
            ]);

        return response()->json([
            'stock' => (int) ($row->quantity ?? 0),
            'unit'  => ($row && $row->unit) ? $row->unit : 'Unit',
            'hpp'   => (float) ($row->hpp ?? 0),
        ]);
    }

    // POST /api/web/inventory/adjust (Stock Opname + Foto Bukti S3)
    public function adjustStock(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Inventori')) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin melakukan Stock Opname.'], 403);
        }

        $validated = $request->validate([
            'date'           => 'required|date',
            'warehouse_id'   => 'required|exists:warehouses,id',
            'product_sku'    => 'required|exists:products,sku',
            'physical_stock' => 'required|integer|min:0',
            'reason'         => 'nullable|string|max:255',
            'evidence_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        DB::beginTransaction();
        try {
            $product     = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
            $stockRecord = ProductStock::firstOrCreate(
                ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
                ['quantity' => 0]
            );

            $systemStock   = (int) $stockRecord->quantity;
            $physicalStock = (int) $validated['physical_stock'];
            $diff          = $physicalStock - $systemStock;

            if ($diff === 0) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'success',
                    'message' => 'Stok fisik sama persis dengan stok sistem (Selisih 0). Tidak perlu penyesuaian.',
                ]);
            }

            if (empty(trim($validated['reason'] ?? ''))) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Selisih stok terdeteksi! Berita Acara / Alasan wajib diisi.'], 422);
            }
            if (!$request->hasFile('evidence_photo')) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Selisih stok terdeteksi! Foto Bukti Opname wajib diunggah (Max 2MB).'], 422);
            }

            $photoPath  = $request->file('evidence_photo')->storePublicly('opname_evidences', 's3');
            $type       = $diff > 0 ? 'Penambahan' : 'Pengurangan';
            $qty        = abs($diff);
            $totalValue = $qty * (float) $product->hpp;

            $adj = StockAdjustment::create([
                'date'           => $validated['date'],
                'warehouse_id'   => $validated['warehouse_id'],
                'product_sku'    => $validated['product_sku'],
                'type'           => $type,
                'quantity'       => $qty,
                'reason'         => "[OPNAME: Sistem {$systemStock} -> Fisik {$physicalStock}] " . $validated['reason'],
                'purpose'        => 'Stock Opname',
                'status'         => 'Approved',
                'evidence_photo' => $photoPath,
                'total_value'    => $totalValue,
            ]);

            $stockRecord->quantity = $physicalStock;
            $stockRecord->save();

            $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, $type, $totalValue, $validated['reason']);

            AuditLog::record(
                'TAMBAH',
                'Inventori',
                "Stock Opname SKU {$product->sku}: Sistem {$systemStock} -> Fisik {$physicalStock} ({$type} {$qty})",
                'stock_adjustments',
                [
                    'warehouse_id' => $validated['warehouse_id'],
                    'product_sku'  => $product->sku,
                    'system_stock' => $systemStock,
                ],
                array_merge($adj->toArray(), ['new_stock' => $physicalStock])
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Stock Opname berhasil! Selisih {$type} {$qty} {$product->unit} telah disesuaikan & dijurnal.",
                'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()], 500);
        }
    }

    // PUT /api/web/inventory/{id} (Dikunci demi audit)
    public function update(): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => 'Akses dikunci: Transaksi inventori lama tidak dapat diedit demi integritas audit.',
        ], 403);
    }

    // DELETE /api/web/inventory/{id} (Dikunci demi audit)
    public function destroy(): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => 'Akses dikunci: Transaksi inventori lama tidak dapat dihapus. Gunakan Stock Opname baru jika perlu koreksi.',
        ], 403);
    }

    // POST /api/web/inventory/transfer
    public function transferStock(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Inventori')) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin melakukan mutasi antar gudang.'], 403);
        }

        $validated = $request->validate([
            'date'              => 'required|date',
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'to_warehouse_id'   => 'required|exists:warehouses,id|different:from_warehouse_id',
            'product_sku'       => 'required|exists:products,sku',
            'quantity'          => 'required|integer|min:1',
            'notes'             => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();

            $sourceStock = ProductStock::firstOrCreate(
                ['warehouse_id' => $validated['from_warehouse_id'], 'product_sku' => $validated['product_sku']],
                ['quantity' => 0]
            );
            if ($sourceStock->quantity < $validated['quantity']) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Gagal: Stok di Gudang Asal tidak mencukupi untuk dipindahkan.'], 422);
            }

            $oldSourceQty           = (int) $sourceStock->quantity;
            $sourceStock->quantity -= $validated['quantity'];
            $sourceStock->save();

            $destStock = ProductStock::firstOrCreate(
                ['warehouse_id' => $validated['to_warehouse_id'], 'product_sku' => $validated['product_sku']],
                ['quantity' => 0]
            );
            $oldDestQty           = (int) $destStock->quantity;
            $destStock->quantity += $validated['quantity'];
            $destStock->save();

            $sjCode    = 'TRF-' . Carbon::now()->format('His');
            $reasonOut = "[MUTASI KELUAR] Ke Gudang ID: {$validated['to_warehouse_id']} (SJ: {$sjCode}) - " . ($validated['notes'] ?? '');
            $reasonIn  = "[MUTASI MASUK] Dari Gudang ID: {$validated['from_warehouse_id']} (SJ: {$sjCode}) - " . ($validated['notes'] ?? '');

            $nowTs = now();
            StockAdjustment::insert([
                [
                    'date'         => $validated['date'],
                    'warehouse_id' => $validated['from_warehouse_id'],
                    'product_sku'  => $validated['product_sku'],
                    'type'         => 'Pengurangan',
                    'quantity'     => $validated['quantity'],
                    'reason'       => $reasonOut,
                    'status'       => 'Approved',
                    'total_value'  => 0,
                    'created_at'   => $nowTs,
                    'updated_at'   => $nowTs,
                ],
                [
                    'date'         => $validated['date'],
                    'warehouse_id' => $validated['to_warehouse_id'],
                    'product_sku'  => $validated['product_sku'],
                    'type'         => 'Penambahan',
                    'quantity'     => $validated['quantity'],
                    'reason'       => $reasonIn,
                    'status'       => 'Approved',
                    'total_value'  => 0,
                    'created_at'   => $nowTs,
                    'updated_at'   => $nowTs,
                ],
            ]);

            AuditLog::record(
                'TAMBAH',
                'Inventori',
                "Mutasi internal {$validated['quantity']} unit SKU: {$product->sku} ({$sjCode})",
                'stock_adjustments',
                [
                    'from_warehouse_id' => $validated['from_warehouse_id'],
                    'from_stock_before' => $oldSourceQty,
                    'to_warehouse_id'   => $validated['to_warehouse_id'],
                    'to_stock_before'   => $oldDestQty,
                ],
                [
                    'sj_code'          => $sjCode,
                    'product_sku'      => $product->sku,
                    'transfer_qty'     => (int) $validated['quantity'],
                    'from_stock_after' => (int) $sourceStock->quantity,
                    'to_stock_after'   => (int) $destStock->quantity,
                ]
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Mutasi antar gudang berhasil! Surat Jalan Internal ({$sjCode}) otomatis dicatat.",
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal memproses mutasi stok: ' . $e->getMessage()], 500);
        }
    }

    // GET /api/web/inventory/stock-in
    public function stockInIndex(Request $request): JsonResponse
    {
        $key = $this->cacheKey('stock_in');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $stockIns = StockAdjustment::with([
                'product:sku,name,unit',
                'warehouse:id,name',
            ])
                ->where('type', 'Penambahan')
                ->where(function ($q) {
                    $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
                })
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get([
                    'id',
                    'date',
                    'warehouse_id',
                    'product_sku',
                    'type',
                    'quantity',
                    'total_value',
                    'reason',
                    'status',
                    'evidence_photo',
                ])
                ->map(fn($adj) => $this->formatAdjustment($adj))
                ->values();

            return [
                'stockIns'   => $stockIns,
                'products'   => Product::orderBy('name', 'asc')->get(['sku', 'name', 'unit']),
                'warehouses' => Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']),
                'suppliers'  => Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get(['id', 'name']),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // POST /api/web/inventory/stock-in
    public function stockIn(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Inventori')) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat barang masuk.'], 403);
        }

        $validated = $request->validate([
            'date'         => 'required|date',
            'contact_id'   => 'required|exists:contacts,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_sku'  => 'required|exists:products,sku',
            'quantity'     => 'required|integer|min:1',
            'price'        => 'required|numeric|min:0',
            'tax_mode'     => 'required|in:include,exclude',
            'surat_jalan'  => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'notes'        => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $supplier  = Contact::findOrFail($validated['contact_id']);
            $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
            $product   = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();

            $qty        = (int) $validated['quantity'];
            $inputPrice = (float) $validated['price'];

            if ($validated['tax_mode'] === 'include') {
                $unitDpp    = $inputPrice / 1.11;
                $totalDpp   = $unitDpp * $qty;
                $grandTotal = $inputPrice * $qty;
                $totalPpn   = $grandTotal - $totalDpp;
                $taxLabel   = 'Include PPN';
            } else {
                $unitDpp    = $inputPrice;
                $totalDpp   = $unitDpp * $qty;
                $totalPpn   = $totalDpp * 0.11;
                $grandTotal = $totalDpp + $totalPpn;
                $taxLabel   = 'Exclude PPN';
            }

            $sjPath = $request->file('surat_jalan')->storePublicly('surat_jalan', 's3');

            $globalStock   = ProductStock::where('product_sku', $product->sku)->sum('quantity');
            $oldTotalValue = $globalStock * (float) $product->hpp;
            $newTotalStock = $globalStock + $qty;
            $newHpp        = $newTotalStock > 0 ? ($oldTotalValue + $totalDpp) / $newTotalStock : $unitDpp;
            $oldHpp        = (float) $product->hpp;
            $oldBuyPrice   = (float) $product->buy_price;

            $product->update([
                'hpp'       => $newHpp,
                'buy_price' => $unitDpp,
            ]);

            $stockRecord = ProductStock::firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'product_sku' => $product->sku],
                ['quantity' => 0]
            );
            $oldWhStock             = (int) $stockRecord->quantity;
            $stockRecord->quantity += $qty;
            $stockRecord->save();

            $reasonText = "[MASUK - {$supplier->name} | {$taxLabel}] "
                . 'DPP: Rp ' . number_format($totalDpp, 0, ',', '.')
                . ' | PPN: Rp ' . number_format($totalPpn, 0, ',', '.')
                . (!empty($validated['notes']) ? ' | ' . $validated['notes'] : '');

            $adj = StockAdjustment::create([
                'date'           => $validated['date'],
                'warehouse_id'   => $warehouse->id,
                'product_sku'    => $product->sku,
                'type'           => 'Penambahan',
                'quantity'       => $qty,
                'purpose'        => 'Barang Masuk',
                'reason'         => $reasonText,
                'status'         => 'Approved',
                'evidence_photo' => $sjPath,
                'total_value'    => $grandTotal,
            ]);

            if ($grandTotal > 0) {
                $invCode = $this->resolveAccountCodeByPrefixAndProduct('16', $product->name);
                $apCode  = $this->resolveAccountCodeByPrefixAndProduct('31', $product->name)
                    ?? $this->resolveAccountCodeByPrefixAndProduct('3');
                $ppnCode = Account::where('code', '185')->where('is_header', false)->value('code');

                if ($invCode && $apCode) {
                    $jCode   = 'IN-' . $product->sku . '-' . Carbon::now()->format('YmdHis');
                    $journal = Journal::create([
                        'date'         => $validated['date'],
                        'description'  => "Barang Masuk ({$supplier->name}) ke {$warehouse->name} - SKU {$product->sku} ({$jCode})",
                        'reference_no' => $jCode,
                    ]);

                    $dppRounded   = round($totalDpp, 2);
                    $ppnRounded   = round($totalPpn, 2);
                    $totalRounded = round($grandTotal, 2);

                    if ($ppnRounded > 0 && $ppnCode) {
                        // Pisahkan DPP ke Persediaan (16x) dan PPN ke PPN Masukan (185)
                        $entries = [
                            ['journal_id' => $journal->id, 'account_code' => $invCode, 'debit' => $dppRounded, 'credit' => 0],
                            ['journal_id' => $journal->id, 'account_code' => $ppnCode, 'debit' => $ppnRounded, 'credit' => 0],
                            ['journal_id' => $journal->id, 'account_code' => $apCode, 'debit' => 0, 'credit' => round($dppRounded + $ppnRounded, 2)],
                        ];
                    } else {
                        $entries = [
                            ['journal_id' => $journal->id, 'account_code' => $invCode, 'debit' => $totalRounded, 'credit' => 0],
                            ['journal_id' => $journal->id, 'account_code' => $apCode, 'debit' => 0, 'credit' => $totalRounded],
                        ];
                    }

                    JournalEntry::insert($entries);
                }
            }

            AuditLog::record(
                'TAMBAH',
                'Inventori',
                "Barang Masuk {$qty} {$product->unit} SKU {$product->sku} dari {$supplier->name} ke {$warehouse->name} (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ')',
                'stock_adjustments',
                [
                    'warehouse_stock' => $oldWhStock,
                    'hpp'             => $oldHpp,
                    'buy_price'       => $oldBuyPrice,
                ],
                array_merge($adj->toArray(), [
                    'warehouse_stock_after' => (int) $stockRecord->quantity,
                    'hpp_after'             => round($newHpp, 2),
                    'buy_price_after'       => round($unitDpp, 2),
                ])
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Barang Masuk berhasil! Stok {$product->name} di {$warehouse->name} bertambah +{$qty} {$product->unit}.",
                'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal memproses barang masuk: ' . $e->getMessage()], 500);
        }
    }

    // GET /api/web/inventory/stock-out
    public function stockOutIndex(Request $request): JsonResponse
    {
        $key = $this->cacheKey('stock_out');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $stockOuts = StockAdjustment::with([
                'product:sku,name,unit',
                'warehouse:id,name',
            ])
                ->where('type', 'Pengurangan')
                ->where(function ($q) {
                    $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
                })
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get([
                    'id',
                    'date',
                    'warehouse_id',
                    'product_sku',
                    'type',
                    'quantity',
                    'purpose',
                    'total_value',
                    'reason',
                    'status',
                    'evidence_photo',
                ])
                ->map(fn($adj) => $this->formatAdjustment($adj))
                ->values();

            return [
                'stockOuts'  => $stockOuts,
                'products'   => Product::orderBy('name', 'asc')->get(['sku', 'name', 'unit']),
                'warehouses' => Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // POST /api/web/inventory/stock-out
    public function stockOut(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Inventori')) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat barang keluar.'], 403);
        }

        $validated = $request->validate([
            'date'          => 'required|date',
            'warehouse_id'  => 'required|exists:warehouses,id',
            'product_sku'   => 'required|exists:products,sku',
            'sak_qty'       => 'nullable|integer|min:1',
            'quantity'      => 'required_without:sak_qty|integer|min:1',
            'purpose'       => 'required|in:Produksi,Penjualan,Rusak',
            'driver_name'   => 'nullable|string|max:100',
            'vehicle_plate' => 'nullable|string|max:30',
            'reason'        => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $product     = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
            $stockRecord = ProductStock::firstOrCreate(
                ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
                ['quantity' => 0]
            );

            // Konversi otomatis Sak -> Kg (1 Sak = 50 Kg)
            $sakQty       = isset($validated['sak_qty']) ? (int) $validated['sak_qty'] : null;
            $qty          = $sakQty !== null ? ($sakQty * 50) : (int) $validated['quantity'];
            $driverName   = trim((string) ($validated['driver_name'] ?? ''));
            $vehiclePlate = trim((string) ($validated['vehicle_plate'] ?? ''));

            if ($stockRecord->quantity < $qty) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "Stok tidak mencukupi! Diminta {$qty} Kg, sisa stok di gudang hanya {$stockRecord->quantity} {$product->unit}.",
                ], 422);
            }

            $totalValue    = $qty * (float) $product->hpp;
            $needsApproval = $totalValue > 1000000;
            $oldQty        = (int) $stockRecord->quantity;

            $metaParts = [];
            if ($sakQty !== null) {
                $metaParts[] = "{$sakQty} Sak ({$qty} Kg)";
            }
            if ($driverName !== '') {
                $metaParts[] = "Supir: {$driverName}";
            }
            if ($vehiclePlate !== '') {
                $metaParts[] = "Plat: {$vehiclePlate}";
            }
            $metaParts[] = trim($validated['reason']);

            $reasonText = "[KELUAR - {$validated['purpose']}] " . implode(' | ', $metaParts);

            $adj = StockAdjustment::create([
                'date'         => $validated['date'],
                'warehouse_id' => $validated['warehouse_id'],
                'product_sku'  => $validated['product_sku'],
                'type'         => 'Pengurangan',
                'quantity'     => $qty,
                'purpose'      => $validated['purpose'],
                'reason'       => $reasonText,
                'status'       => $needsApproval ? 'Menunggu Approval' : 'Approved',
                'total_value'  => $totalValue,
            ]);

            $qtySummary = $sakQty !== null ? "{$sakQty} Sak ({$qty} Kg)" : "{$qty} {$product->unit}";

            if ($needsApproval) {
                AuditLog::record(
                    'TAMBAH',
                    'Inventori',
                    "Pengajuan Barang Keluar ({$validated['purpose']}) {$qtySummary} SKU {$product->sku} - Menunggu Approval Bos",
                    'stock_adjustments',
                    ['warehouse_stock' => $oldQty],
                    $adj->toArray()
                );
                DB::commit();
                $this->clearRelatedCaches();

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Transaksi di atas Rp 1.000.000! Pengajuan Barang Keluar tersimpan dengan status Menunggu Approval Bos.',
                    'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
                ], 201);
            }

            $stockRecord->quantity -= $qty;
            $stockRecord->save();

            $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, 'Pengurangan', $totalValue, $adj->reason);

            AuditLog::record(
                'TAMBAH',
                'Inventori',
                "Barang Keluar ({$validated['purpose']}) {$qtySummary} SKU {$product->sku}"
                    . ($driverName !== '' ? " | Supir: {$driverName}" : '')
                    . ($vehiclePlate !== '' ? " | Plat: {$vehiclePlate}" : ''),
                'stock_adjustments',
                ['warehouse_stock' => $oldQty],
                array_merge($adj->toArray(), ['warehouse_stock_after' => (int) $stockRecord->quantity])
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Barang keluar ({$qtySummary}) berhasil dicatat dan stok telah dikurangi.",
                'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal memproses barang keluar: ' . $e->getMessage()], 500);
        }
    }

    // POST /api/web/inventory/{id}/approve
    public function approveAdjustment(Request $request, int $id): JsonResponse
    {
        $user         = $request->user();
        $allowedRoles = ['Direktur', 'Developer', 'HEAD/SPV'];
        if (!in_array($user->role, $allowedRoles, true) && !CompanySetting::canAction('U', 'Persetujuan')) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Hanya SuperAdmin / Direktur yang dapat menyetujui transaksi ini.'], 403);
        }

        DB::beginTransaction();
        try {
            $adj = StockAdjustment::lockForUpdate()->findOrFail($id);
            if ($adj->status !== 'Menunggu Approval') {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Transaksi ini sudah diproses sebelumnya.'], 422);
            }

            $product     = Product::where('sku', $adj->product_sku)->lockForUpdate()->first();
            $stockRecord = ProductStock::where('warehouse_id', $adj->warehouse_id)
                ->where('product_sku', $adj->product_sku)
                ->lockForUpdate()
                ->first();

            if (!$stockRecord || $stockRecord->quantity < $adj->quantity) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Approval gagal: Stok di gudang saat ini tidak lagi mencukupi.'], 422);
            }

            $oldData = [
                'adjustment_id'   => $adj->id,
                'status'          => $adj->status,
                'warehouse_stock' => (int) $stockRecord->quantity,
            ];

            $stockRecord->quantity -= $adj->quantity;
            $stockRecord->save();

            $adj->status = 'Approved';
            $adj->save();

            $this->createAdjustmentJournal($adj->date, $adj->warehouse_id, $product, 'Pengurangan', (float) $adj->total_value, $adj->reason);

            AuditLog::record(
                'APPROVE',
                'Inventori',
                "Menyetujui Barang Keluar ID #{$adj->id} (SKU {$adj->product_sku}, Qty {$adj->quantity})",
                'stock_adjustments',
                $oldData,
                [
                    'adjustment_id'   => $adj->id,
                    'status'          => $adj->status,
                    'warehouse_stock' => (int) $stockRecord->quantity,
                ]
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Transaksi berhasil disetujui! Stok telah dipotong dan jurnal tercatat.',
                'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal menyetujui transaksi: ' . $e->getMessage()], 500);
        }
    }

    private function createAdjustmentJournal($date, $warehouseId, $product, $type, $totalValue, $reason): void
    {
        $amount = round((float) $totalValue, 2);
        if ($amount <= 0) {
            return;
        }

        $invCode  = $this->resolveAccountCodeByPrefixAndProduct('16', $product?->name);
        $cogsCode = $this->resolveAccountCodeByPrefixAndProduct('60', $product?->name);

        if ($invCode && $cogsCode) {
            $jCode   = 'ADJ-' . $product->sku . '-' . Carbon::now()->format('YmdHis');
            $journal = Journal::create([
                'date'         => $date,
                'description'  => "Penyesuaian Stok Gudang ID:{$warehouseId} - {$reason} ({$jCode})",
                'reference_no' => $jCode,
            ]);

            if ($type === 'Penambahan') {
                JournalEntry::insert([
                    ['journal_id' => $journal->id, 'account_code' => $invCode, 'debit' => $amount, 'credit' => 0],
                    ['journal_id' => $journal->id, 'account_code' => $cogsCode, 'debit' => 0, 'credit' => $amount],
                ]);
            } else {
                JournalEntry::insert([
                    ['journal_id' => $journal->id, 'account_code' => $cogsCode, 'debit' => $amount, 'credit' => 0],
                    ['journal_id' => $journal->id, 'account_code' => $invCode, 'debit' => 0, 'credit' => $amount],
                ]);
            }
        }
    }

    // OPTIMASI MASSIF: Dari 7*N query menjadi 5 query konstan GROUP BY product_sku!
    private function buildReportData(Request $request): array
    {
        $startDate   = (string) $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
        $endDate     = (string) $request->query('end_date', Carbon::today()->toDateString());
        $warehouseId = $request->query('warehouse_id');
        $category    = trim((string) $request->query('category', ''));

        $endNextDay = Carbon::parse($endDate)->addDay()->toDateString();

        $warehouses        = Warehouse::orderBy('name', 'asc')->get(['id', 'name']);
        $selectedWarehouse = $warehouseId ? $warehouses->firstWhere('id', (int) $warehouseId) : null;
        $whNameFilter      = $selectedWarehouse ? $selectedWarehouse->name : null;

        $productsQuery = Product::orderBy('name', 'asc');
        if ($category !== '') {
            $productsQuery->where('category', $category);
        }
        $products = $productsQuery->get(['sku', 'name', 'category', 'unit', 'min_stock', 'hpp']);
        $skus     = $products->pluck('sku')->all();

        $stocksMap = collect();
        $poAggMap  = collect();
        $soAggMap  = collect();
        $adjAggMap = collect();

        if (!empty($skus)) {
            // 1. Stok akhir per SKU
            $stocksMap = DB::table('product_stocks')
                ->whereIn('product_sku', $skus)
                ->when($warehouseId, fn($q) => $q->where('warehouse_id', (int) $warehouseId))
                ->select('product_sku', DB::raw('COALESCE(SUM(quantity), 0) as total_qty'))
                ->groupBy('product_sku')
                ->pluck('total_qty', 'product_sku');

            // 2. Total Masuk & Tanggal Terakhir dari PO (1 query GROUP BY)
            $poAggMap = DB::table('purchase_items')
                ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
                ->whereIn('purchase_items.product_sku', $skus)
                ->where('purchases.date', '>=', $startDate)
                ->where('purchases.date', '<', $endNextDay)
                ->when($whNameFilter, fn($q) => $q->where('purchases.notes', 'LIKE', '%' . $whNameFilter . '%'))
                ->select(
                    'purchase_items.product_sku',
                    DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as qty_in'),
                    DB::raw('MAX(purchases.date) as last_date')
                )
                ->groupBy('purchase_items.product_sku')
                ->get()
                ->keyBy('product_sku');

            // 3. Total Keluar & Tanggal Terakhir dari SO (1 query GROUP BY)
            $soAggMap = DB::table('sale_items')
                ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->whereIn('sale_items.product_sku', $skus)
                ->where('sales.date', '>=', $startDate)
                ->where('sales.date', '<', $endNextDay)
                ->when($whNameFilter, fn($q) => $q->where('sales.notes', 'LIKE', '%' . $whNameFilter . '%'))
                ->select(
                    'sale_items.product_sku',
                    DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty_out'),
                    DB::raw('MAX(sales.date) as last_date')
                )
                ->groupBy('sale_items.product_sku')
                ->get()
                ->keyBy('product_sku');

            // 4. Total Penyesuaian Masuk/Keluar & Tanggal Terakhir (1 query GROUP BY)
            $adjAggMap = DB::table('stock_adjustments')
                ->whereIn('product_sku', $skus)
                ->where('date', '>=', $startDate)
                ->where('date', '<', $endNextDay)
                ->where('status', 'Approved')
                ->where(function ($q) {
                    $q->whereNull('reason')->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
                })
                ->when($warehouseId, fn($q) => $q->where('warehouse_id', (int) $warehouseId))
                ->select(
                    'product_sku',
                    DB::raw("COALESCE(SUM(CASE WHEN type = 'Penambahan' THEN quantity ELSE 0 END), 0) as qty_in"),
                    DB::raw("COALESCE(SUM(CASE WHEN type = 'Pengurangan' THEN quantity ELSE 0 END), 0) as qty_out"),
                    DB::raw('MAX(date) as last_date')
                )
                ->groupBy('product_sku')
                ->get()
                ->keyBy('product_sku');
        }

        $rows              = [];
        $totalInQty        = 0;
        $totalOutQty       = 0;
        $totalInTon        = 0.0;
        $totalOutTon       = 0.0;
        $totalCurrentStock = 0;

        foreach ($products as $p) {
            $poRow  = $poAggMap->get($p->sku);
            $soRow  = $soAggMap->get($p->sku);
            $adjRow = $adjAggMap->get($p->sku);

            $currentStock = (int) ($stocksMap[$p->sku] ?? 0);
            $qtyIn        = (int) ($poRow->qty_in ?? 0) + (int) ($adjRow->qty_in ?? 0);
            $qtyOut       = (int) ($soRow->qty_out ?? 0) + (int) ($adjRow->qty_out ?? 0);
            $inTon        = $this->convertToTon($qtyIn, $p->unit);
            $outTon       = $this->convertToTon($qtyOut, $p->unit);

            $totalInQty        += $qtyIn;
            $totalOutQty       += $qtyOut;
            $totalInTon        += $inTon;
            $totalOutTon       += $outTon;
            $totalCurrentStock += $currentStock;

            $lastDate = collect([
                $poRow->last_date ?? null,
                $soRow->last_date ?? null,
                $adjRow->last_date ?? null,
            ])->filter()->max();

            $rows[] = [
                'last_date'     => $lastDate,
                'sku'           => $p->sku,
                'name'          => $p->name,
                'category'      => $p->category ?: '-',
                'unit'          => $p->unit ?: 'Unit',
                'min_stock'     => (int) $p->min_stock,
                'qty_in'        => $qtyIn,
                'qty_out'       => $qtyOut,
                'in_ton'        => $inTon,
                'out_ton'       => $outTon,
                'current_stock' => $currentStock,
                'hpp'           => (float) $p->hpp,
            ];
        }

        $categories = Product::whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category', 'asc')
            ->pluck('category')
            ->values();

        return [
            'rows'              => $rows,
            'warehouses'        => $warehouses,
            'categories'        => $categories,
            'selectedWarehouse' => $selectedWarehouse,
            'startDate'         => $startDate,
            'endDate'           => $endDate,
            'warehouseId'       => $warehouseId,
            'category'          => $category !== '' ? $category : null,
            'totalInQty'        => $totalInQty,
            'totalOutQty'       => $totalOutQty,
            'totalInTon'        => $totalInTon,
            'totalOutTon'       => $totalOutTon,
            'totalCurrentStock' => $totalCurrentStock,
        ];
    }

    // GET /api/web/inventory/report
    public function report(Request $request): JsonResponse
    {
        $startDate   = (string) $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
        $endDate     = (string) $request->query('end_date', Carbon::today()->toDateString());
        $warehouseId = (string) $request->query('warehouse_id', '');
        $category    = trim((string) $request->query('category', ''));

        $key = $this->cacheKey('report_' . md5("{$startDate}|{$endDate}|{$warehouseId}|" . strtolower($category)));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $data = Cache::remember($key, now()->addSeconds(60), fn() => $this->buildReportData($request));

        return response()->json([
            'status' => 'success',
            'data'   => $data,
        ]);
    }

    // GET /api/web/inventory/report/export?format=excel|json
    public function exportReport(Request $request)
    {
        $format = $request->query('format', 'json');
        $data   = $this->buildReportData($request);

        if ($format === 'excel') {
            $filename = "Laporan_Stok_{$data['startDate']}_sd_{$data['endDate']}.xls";
            $headers  = [
                'Content-type'        => 'application/vnd.ms-excel',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($data) {
                $whName  = $data['selectedWarehouse'] ? $data['selectedWarehouse']->name : 'Semua Gudang';
                $catName = $data['category'] ?: 'Semua Kategori / PG';

                echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
                echo '<table border="0" style="font-family: Arial, sans-serif;">';
                echo '<tr><th colspan="9" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
                echo '<tr><th colspan="9" style="font-size:13px; font-weight:bold; text-align:center;">LAPORAN STOK & MUTASI GULA HARIAN</th></tr>';
                echo '<tr><td colspan="9" style="text-align:center; font-size:11px;">Periode: ' . e($data['startDate']) . ' s/d ' . e($data['endDate']) . ' | Gudang: ' . e($whName) . ' | Kategori: ' . e($catName) . '</td></tr>';
                echo '<tr><td colspan="9"></td></tr></table>';

                echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 11px; border-collapse: collapse;">';
                echo '<thead style="background-color: #e2e8f0;"><tr>';
                echo '<th style="padding:6px;">Tanggal</th><th style="padding:6px;">SKU</th><th style="padding:6px;">Nama Barang</th><th style="padding:6px;">Kategori / PG</th>';
                echo '<th style="padding:6px;">Satuan</th><th style="padding:6px;">Masuk (Qty)</th><th style="padding:6px;">Masuk (Ton)</th>';
                echo '<th style="padding:6px;">Keluar (Qty)</th><th style="padding:6px;">Stok Akhir</th>';
                echo '</tr></thead><tbody>';

                foreach ($data['rows'] as $r) {
                    $tgl = !empty($r['last_date']) ? Carbon::parse($r['last_date'])->format('d/m/Y') : '-';
                    echo '<tr>';
                    echo '<td style="padding:6px; text-align:center;">' . e($tgl) . '</td>';
                    echo '<td style="padding:6px; font-weight:bold; mso-number-format:\'\\@\';">' . e($r['sku']) . '</td>';
                    echo '<td style="padding:6px;">' . e($r['name']) . '</td>';
                    echo '<td style="padding:6px; text-align:center;">' . e($r['category']) . '</td>';
                    echo '<td style="padding:6px; text-align:center;">' . e($r['unit']) . '</td>';
                    echo '<td style="padding:6px; text-align:right; color:#059669;">' . number_format($r['qty_in'], 0, ',', '.') . '</td>';
                    echo '<td style="padding:6px; text-align:right; font-weight:bold;">' . number_format($r['in_ton'], 2, ',', '.') . '</td>';
                    echo '<td style="padding:6px; text-align:right; color:#dc2626;">' . number_format($r['qty_out'], 0, ',', '.') . '</td>';
                    echo '<td style="padding:6px; text-align:right; font-weight:bold;">' . number_format($r['current_stock'], 0, ',', '.') . '</td>';
                    echo '</tr>';
                }

                echo '<tr style="background-color:#f8fafc; font-weight:bold;">';
                echo '<td colspan="5" style="padding:6px; text-align:right;">TOTAL</td>';
                echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalInQty'], 0, ',', '.') . '</td>';
                echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalInTon'], 2, ',', '.') . ' Ton</td>';
                echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalOutQty'], 0, ',', '.') . '</td>';
                echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalCurrentStock'], 0, ',', '.') . '</td>';
                echo '</tr></tbody></table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $data,
        ]);
    }
}
