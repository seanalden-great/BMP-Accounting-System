<?php

// namespace App\Http\Controllers\Api\Mobile;

// use App\Http\Controllers\Controller;
// use App\Models\StockAdjustment;
// use App\Models\Product;
// use App\Models\Warehouse;
// use App\Models\ProductStock;
// use App\Models\Account;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;
// use Carbon\Carbon;

// class InventoryController extends Controller
// {
//     // Mengambil data master (Gudang & Produk) untuk form mobile
//     public function getMasterData()
//     {
//         $products = Product::orderBy('name', 'asc')->get(['sku', 'name', 'hpp', 'unit']);
//         $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);

//         return response()->json([
//             'success' => true,
//             'data' => [
//                 'products' => $products,
//                 'warehouses' => $warehouses
//             ]
//         ], 200);
//     }

//     // Mengambil riwayat penyesuaian untuk ditampilkan di list mobile
//     public function getHistory()
//     {
//         $adjustments = StockAdjustment::with(['product:sku,name,unit', 'warehouse:id,name'])
//             ->orderBy('date', 'desc')
//             ->orderBy('id', 'desc')
//             ->take(50) // Batasi 50 terakhir agar mobile tidak berat
//             ->get();

//         return response()->json([
//             'success' => true,
//             'data' => $adjustments
//         ], 200);
//     }

//     // Proses Submit Penyesuaian Stok dari Mobile
//     public function adjustStock(Request $request)
//     {
//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'product_sku'  => 'required|exists:products,sku',
//             'type'         => 'required|in:Penambahan,Pengurangan',
//             'quantity'     => 'required|integer|min:1',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
//             $stockRecord = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );

//             if ($validated['type'] == 'Pengurangan' && $stockRecord->quantity < $validated['quantity']) {
//                 return response()->json(['success' => false, 'message' => 'Stok gudang tidak mencukupi.'], 400);
//             }

//             $totalValue = $validated['quantity'] * $product->hpp;

//             // 1. Simpan Riwayat
//             $adj = StockAdjustment::create([
//                 'date'         => $validated['date'],
//                 'warehouse_id' => $validated['warehouse_id'],
//                 'product_sku'  => $validated['product_sku'],
//                 'type'         => $validated['type'],
//                 'quantity'     => $validated['quantity'],
//                 'reason'       => '[MOBILE] ' . $validated['reason'], // Tandai bahwa ini dari HP
//                 'total_value'  => $totalValue,
//             ]);

//             // 2. Update Stok
//             if ($validated['type'] == 'Penambahan') { $stockRecord->quantity += $validated['quantity']; }
//             else { $stockRecord->quantity -= $validated['quantity']; }
//             $stockRecord->save();

//             // 3. Catat Jurnal
//             if ($totalValue > 0) {
//                 $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();
//                 $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();

//                 if ($invAcc && $cogsAcc) {
//                     $jCode = "ADJ-" . $product->sku . "-" . Carbon::now()->format('His');
//                     $journal = Journal::create([
//                         'date'         => $validated['date'],
//                         'description'  => "Stok Opname (Mobile) ID:".$validated['warehouse_id']." - ".$validated['reason']." (".$jCode.")",
//                         'reference_no' => $jCode,
//                     ]);

//                     if ($validated['type'] == 'Penambahan') {
//                         JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $totalValue, 'credit' => 0]);
//                         JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalValue]);
//                     } else {
//                         JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => $totalValue, 'credit' => 0]);
//                         JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalValue]);
//                     }
//                 }
//             }

//             DB::commit();
//             return response()->json(['success' => true, 'message' => 'Stok berhasil disesuaikan secara real-time.'], 200);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['success' => false, 'message' => 'Terjadi kesalahan sistem.', 'error' => $e->getMessage()], 500);
//         }
//     }

//     // --- TAMBAHKAN FUNGSI INI DI DALAM Api/InventoryController.php ---
//     public function transferStock(Request $request)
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

//             // 1. Cek & Potong Stok Gudang Asal
//             $sourceStock = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['from_warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );
//             if ($sourceStock->quantity < $validated['quantity']) {
//                 return response()->json(['success' => false, 'message' => 'Gagal: Stok di Gudang Asal tidak mencukupi.'], 400);
//             }
//             $sourceStock->quantity -= $validated['quantity'];
//             $sourceStock->save();

//             // 2. Tambah Stok Gudang Tujuan
//             $destStock = ProductStock::firstOrCreate(
//                 ['warehouse_id' => $validated['to_warehouse_id'], 'product_sku' => $validated['product_sku']],
//                 ['quantity' => 0]
//             );
//             $destStock->quantity += $validated['quantity'];
//             $destStock->save();

//             // 3. Catat Riwayat Mutasi Fisik (Tanpa Jurnal / Nilai 0)
//             $sjCode = "TRF-" . Carbon::now()->format('His');
//             $reasonOut = "[MUTASI KELUAR] Ke Gudang ID: {$validated['to_warehouse_id']} (SJ: {$sjCode}) - " . ($validated['notes'] ?? '');
//             $reasonIn  = "[MUTASI MASUK] Dari Gudang ID: {$validated['from_warehouse_id']} (SJ: {$sjCode}) - " . ($validated['notes'] ?? '');

//             StockAdjustment::create([
//                 'date'         => $validated['date'],
//                 'warehouse_id' => $validated['from_warehouse_id'],
//                 'product_sku'  => $validated['product_sku'],
//                 'type'         => 'Pengurangan',
//                 'quantity'     => $validated['quantity'],
//                 'reason'       => '[MOBILE] ' . $reasonOut,
//                 'total_value'  => 0,
//             ]);

//             StockAdjustment::create([
//                 'date'         => $validated['date'],
//                 'warehouse_id' => $validated['to_warehouse_id'],
//                 'product_sku'  => $validated['product_sku'],
//                 'type'         => 'Penambahan',
//                 'quantity'     => $validated['quantity'],
//                 'reason'       => '[MOBILE] ' . $reasonIn,
//                 'total_value'  => 0,
//             ]);

//             DB::commit();
//             return response()->json(['success' => true, 'message' => 'Mutasi antar gudang berhasil dicatat!'], 200);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['success' => false, 'message' => 'Gagal memproses mutasi.', 'error' => $e->getMessage()], 500);
//         }
//     }
// }

namespace App\Http\Controllers\Api\Mobile;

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
        Cache::forget('api_web_dashboard_v2');
    }

    private function canApproveUser($user): bool
    {
        if (!$user) {
            return false;
        }
        $allowedRoles = ['Direktur', 'Developer', 'HEAD/SPV'];
        return in_array($user->role, $allowedRoles, true)
            || CompanySetting::canAction('U', 'Persetujuan');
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

    // Kompatibilitas endpoint lama: GET /api/inventory/master-data
    public function getMasterData(): JsonResponse
    {
        return response()->json([
            'status'  => 'success',
            'success' => true,
            'data'    => [
                'products'   => Product::orderBy('name', 'asc')->get(['sku', 'name', 'hpp', 'unit']),
                'warehouses' => Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']),
                'suppliers'  => Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get(['id', 'name']),
            ],
        ]);
    }

    // Kompatibilitas endpoint lama: GET /api/inventory/history
    public function getHistory(Request $request): JsonResponse
    {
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

        return response()->json([
            'status'  => 'success',
            'success' => true,
            'data'    => $adjustments,
        ]);
    }

    // GET /api/inventory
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

            $products   = Product::orderBy('name', 'asc')->get(['sku', 'name', 'unit', 'hpp']);
            $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);
            $suppliers  = Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get(['id', 'name']);

            return [
                'adjustments' => $adjustments,
                'products'    => $products,
                'warehouses'  => $warehouses,
                'suppliers'   => $suppliers,
            ];
        });

        $payload['can_approve'] = $this->canApproveUser($request->user());

        return response()->json([
            'status'  => 'success',
            'success' => true,
            'data'    => $payload,
        ]);
    }

    // GET /api/inventory/dashboard
    public function dashboard(Request $request): JsonResponse
    {
        $key = $this->cacheKey('dashboard');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $today         = Carbon::today();
            $tomorrowStr   = $today->copy()->addDay()->toDateString();
            $sevenDaysFrom = $today->copy()->subDays(6)->toDateString();
            $thirtyDaysAgo = $today->copy()->subDays(29)->toDateString();

            $totalStock = (int) ProductStock::sum('quantity');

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

            $todayIn  = end($chart7In) ?: 0;
            $todayOut = end($chart7Out) ?: 0;

            $lowStockProducts = Product::query()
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
                ->havingRaw('(products.min_stock > 0 AND COALESCE(SUM(product_stocks.quantity), 0) < products.min_stock) OR COALESCE(SUM(product_stocks.quantity), 0) <= 0')
                ->orderBy('total_stock', 'asc')
                ->get()
                ->map(fn($p) => [
                    'id'          => (int) $p->id,
                    'sku'         => $p->sku,
                    'name'        => $p->name,
                    'category'    => $p->category,
                    'unit'        => $p->unit ?: 'Unit',
                    'min_stock'   => (int) ($p->min_stock ?? 0),
                    'total_stock' => (int) ($p->total_stock ?? 0),
                ])
                ->values();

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
                'chart7Labels'     => $chart7Labels,
                'chart7In'         => $chart7In,
                'chart7Out'        => $chart7Out,
                'chart30Labels'    => $topPgOut->pluck('pg_name')->values(),
                'chart30Values'    => $topPgOut->pluck('total_out')->map(fn($v) => (int) $v)->values(),
            ];
        });

        return response()->json([
            'status'  => 'success',
            'success' => true,
            'data'    => $payload,
        ]);
    }

    // GET /api/inventory/current-stock?warehouse_id=...&product_sku=...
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

    // POST /api/inventory/adjust (Stock Opname + Foto Bukti S3 — persis Web)
    public function adjustStock(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Inventori')) {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Akses ditolak: Anda tidak memiliki izin melakukan Stock Opname.',
            ], 403);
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
                    'success' => true,
                    'message' => 'Stok fisik sama persis dengan stok sistem (Selisih 0). Tidak perlu penyesuaian.',
                ]);
            }

            if (empty(trim($validated['reason'] ?? ''))) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'success' => false,
                    'message' => 'Selisih stok terdeteksi! Berita Acara / Alasan wajib diisi.',
                ], 422);
            }
            if (!$request->hasFile('evidence_photo')) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'success' => false,
                    'message' => 'Selisih stok terdeteksi! Foto Bukti Opname wajib diunggah (Max 2MB).',
                ], 422);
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

            $this->createAdjustmentJournal(
                $validated['date'],
                $validated['warehouse_id'],
                $product,
                $type,
                $totalValue,
                $validated['reason']
            );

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
                'success' => true,
                'message' => "Stock Opname berhasil! Selisih {$type} {$qty} {$product->unit} telah disesuaikan & dijurnal.",
                'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
            ], 500);
        }
    }

    // POST /api/inventory/transfer
    public function transferStock(Request $request): JsonResponse
    {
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
                return response()->json([
                    'status'  => 'error',
                    'success' => false,
                    'message' => 'Gagal: Stok di Gudang Asal tidak mencukupi untuk dipindahkan.',
                ], 422);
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
                'success' => true,
                'message' => "Mutasi antar gudang berhasil! Surat Jalan Internal ({$sjCode}) otomatis dicatat.",
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Gagal memproses mutasi stok: ' . $e->getMessage(),
            ], 500);
        }
    }

    // GET /api/inventory/stock-in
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
                'products'   => Product::orderBy('name', 'asc')->get(['sku', 'name', 'unit', 'hpp']),
                'warehouses' => Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']),
                'suppliers'  => Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get(['id', 'name']),
            ];
        });

        return response()->json([
            'status'  => 'success',
            'success' => true,
            'data'    => $payload,
        ]);
    }

    // POST /api/inventory/stock-in (Include/Exclude PPN 11% + Upload Surat Jalan S3 + HPP Moving Average)
    public function stockIn(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Inventori')) {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat barang masuk.',
            ], 403);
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
                $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
                    ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);
                $apAcc = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
                    ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);

                if ($invAcc && $apAcc) {
                    $jCode   = 'IN-' . $product->sku . '-' . Carbon::now()->format('YmdHis');
                    $journal = Journal::create([
                        'date'         => $validated['date'],
                        'description'  => "Barang Masuk ({$supplier->name}) ke {$warehouse->name} - SKU {$product->sku} ({$jCode})",
                        'reference_no' => $jCode,
                    ]);
                    JournalEntry::insert([
                        ['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $grandTotal, 'credit' => 0],
                        ['journal_id' => $journal->id, 'account_code' => $apAcc->code, 'debit' => 0, 'credit' => $grandTotal],
                    ]);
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
                'success' => true,
                'message' => "Barang Masuk berhasil! Stok {$product->name} di {$warehouse->name} bertambah +{$qty} {$product->unit}.",
                'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Gagal memproses barang masuk: ' . $e->getMessage(),
            ], 500);
        }
    }

    // GET /api/inventory/stock-out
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
                'products'   => Product::orderBy('name', 'asc')->get(['sku', 'name', 'unit', 'hpp']),
                'warehouses' => Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']),
            ];
        });

        $payload['can_approve'] = $this->canApproveUser($request->user());

        return response()->json([
            'status'  => 'success',
            'success' => true,
            'data'    => $payload,
        ]);
    }

    // POST /api/inventory/stock-out (Auto-Approval > Rp 1.000.000)
    public function stockOut(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Inventori')) {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat barang keluar.',
            ], 403);
        }

        $validated = $request->validate([
            'date'         => 'required|date',
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_sku'  => 'required|exists:products,sku',
            'quantity'     => 'required|integer|min:1',
            'purpose'      => 'required|in:Produksi,Penjualan,Rusak',
            'reason'       => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $product     = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
            $stockRecord = ProductStock::firstOrCreate(
                ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
                ['quantity' => 0]
            );

            if ($stockRecord->quantity < $validated['quantity']) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'success' => false,
                    'message' => "Stok tidak mencukupi! Sisa stok di gudang hanya {$stockRecord->quantity} {$product->unit}.",
                ], 422);
            }

            $totalValue    = $validated['quantity'] * (float) $product->hpp;
            $needsApproval = $totalValue > 1000000;
            $oldQty        = (int) $stockRecord->quantity;

            $adj = StockAdjustment::create([
                'date'         => $validated['date'],
                'warehouse_id' => $validated['warehouse_id'],
                'product_sku'  => $validated['product_sku'],
                'type'         => 'Pengurangan',
                'quantity'     => $validated['quantity'],
                'purpose'      => $validated['purpose'],
                'reason'       => "[KELUAR - {$validated['purpose']}] " . $validated['reason'],
                'status'       => $needsApproval ? 'Menunggu Approval' : 'Approved',
                'total_value'  => $totalValue,
            ]);

            if ($needsApproval) {
                AuditLog::record(
                    'TAMBAH',
                    'Inventori',
                    "Pengajuan Barang Keluar ({$validated['purpose']}) SKU {$product->sku} senilai Rp " . number_format($totalValue, 0, ',', '.') . ' - Menunggu Approval Bos',
                    'stock_adjustments',
                    ['warehouse_stock' => $oldQty],
                    $adj->toArray()
                );
                DB::commit();
                $this->clearRelatedCaches();

                return response()->json([
                    'status'  => 'success',
                    'success' => true,
                    'message' => 'Transaksi di atas Rp 1.000.000! Pengajuan Barang Keluar tersimpan dengan status Menunggu Approval Bos.',
                    'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
                ], 201);
            }

            $stockRecord->quantity -= $validated['quantity'];
            $stockRecord->save();

            $this->createAdjustmentJournal(
                $validated['date'],
                $validated['warehouse_id'],
                $product,
                'Pengurangan',
                $totalValue,
                $adj->reason
            );

            AuditLog::record(
                'TAMBAH',
                'Inventori',
                "Barang Keluar ({$validated['purpose']}) {$validated['quantity']} {$product->unit} SKU {$product->sku}",
                'stock_adjustments',
                ['warehouse_stock' => $oldQty],
                array_merge($adj->toArray(), ['warehouse_stock_after' => (int) $stockRecord->quantity])
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'success' => true,
                'message' => 'Barang keluar berhasil dicatat dan stok telah dikurangi.',
                'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Gagal memproses barang keluar: ' . $e->getMessage(),
            ], 500);
        }
    }

    // POST /api/inventory/{id}/approve
    public function approveAdjustment(Request $request, int $id): JsonResponse
    {
        if (!$this->canApproveUser($request->user())) {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Akses ditolak: Hanya SuperAdmin / Direktur yang dapat menyetujui transaksi ini.',
            ], 403);
        }

        DB::beginTransaction();
        try {
            $adj = StockAdjustment::lockForUpdate()->findOrFail($id);
            if ($adj->status !== 'Menunggu Approval') {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'success' => false,
                    'message' => 'Transaksi ini sudah diproses sebelumnya.',
                ], 422);
            }

            $product     = Product::where('sku', $adj->product_sku)->lockForUpdate()->first();
            $stockRecord = ProductStock::where('warehouse_id', $adj->warehouse_id)
                ->where('product_sku', $adj->product_sku)
                ->lockForUpdate()
                ->first();

            if (!$stockRecord || $stockRecord->quantity < $adj->quantity) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'success' => false,
                    'message' => 'Approval gagal: Stok di gudang saat ini tidak lagi mencukupi.',
                ], 422);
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

            $this->createAdjustmentJournal(
                $adj->date,
                $adj->warehouse_id,
                $product,
                'Pengurangan',
                (float) $adj->total_value,
                $adj->reason
            );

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
                'success' => true,
                'message' => 'Transaksi berhasil disetujui! Stok telah dipotong dan jurnal tercatat.',
                'data'    => $this->formatAdjustment($adj->load(['product:sku,name,unit', 'warehouse:id,name'])),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Gagal menyetujui transaksi: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function createAdjustmentJournal($date, $warehouseId, $product, $type, $totalValue, $reason): void
    {
        if ($totalValue <= 0) {
            return;
        }

        $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
            ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);
        $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
            ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);

        if ($invAcc && $cogsAcc) {
            $jCode   = 'ADJ-' . $product->sku . '-' . Carbon::now()->format('YmdHis');
            $journal = Journal::create([
                'date'         => $date,
                'description'  => "Penyesuaian Stok Gudang ID:{$warehouseId} - {$reason} ({$jCode})",
                'reference_no' => $jCode,
            ]);

            if ($type === 'Penambahan') {
                JournalEntry::insert([
                    ['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $totalValue, 'credit' => 0],
                    ['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalValue],
                ]);
            } else {
                JournalEntry::insert([
                    ['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => $totalValue, 'credit' => 0],
                    ['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalValue],
                ]);
            }
        }
    }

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
            $stocksMap = DB::table('product_stocks')
                ->whereIn('product_sku', $skus)
                ->when($warehouseId, fn($q) => $q->where('warehouse_id', (int) $warehouseId))
                ->select('product_sku', DB::raw('COALESCE(SUM(quantity), 0) as total_qty'))
                ->groupBy('product_sku')
                ->pluck('total_qty', 'product_sku');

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

    // GET /api/inventory/report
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
            'status'  => 'success',
            'success' => true,
            'data'    => $data,
        ]);
    }

    // GET /api/inventory/report/export?format=excel|json
    public function exportReport(Request $request)
    {
        $format = $request->query('format', 'json');
        $data   = $this->buildReportData($request);

        return response()->json([
            'status'  => 'success',
            'success' => true,
            'format'  => $format,
            'data'    => $data,
        ]);
    }
}