<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\AuditLog;
// use App\Models\Contact;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use App\Models\Product;
// use App\Models\ProductStock;
// use App\Models\Purchase;
// use App\Models\PurchaseItem;
// use App\Models\PurchasePayment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

// class PurchaseController extends Controller
// {
//     private function generateDocNumber(string $type, string $dateString): string
//     {
//         $date = Carbon::parse($dateString);
//         $month = $date->month;
//         $year = $date->year;

//         $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
//         $romanMonth = $romanMonths[$month];
//         $suffix = "/{$type}/BMP/{$romanMonth}/{$year}";

//         if ($type === 'PO') {
//             $latestDoc = Purchase::whereYear('date', $year)
//                 ->whereMonth('date', $month)
//                 ->where('reference_no', 'LIKE', '%' . $suffix)
//                 ->orderBy('id', 'desc')
//                 ->first();
//         } else {
//             $latestDoc = Journal::whereYear('date', $year)
//                 ->whereMonth('date', $month)
//                 ->where('reference_no', 'LIKE', '%' . $suffix)
//                 ->orderBy('id', 'desc')
//                 ->first();
//         }

//         $nextSeq = 1;
//         if ($latestDoc && $latestDoc->reference_no) {
//             $parts = explode('/', $latestDoc->reference_no);
//             if (isset($parts[0]) && is_numeric($parts[0])) {
//                 $nextSeq = intval($parts[0]) + 1;
//             }
//         }

//         return str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT) . $suffix;
//     }

//     // GET /api/web/purchases
//     public function index(Request $request): JsonResponse
//     {
//         $query = Purchase::with(['contact', 'items.product', 'paymentAccount'])
//             ->orderBy('date', 'desc')
//             ->orderBy('id', 'desc');

//         if ($request->filled('status')) {
//             $query->where('status', $request->status);
//         }

//         $purchases = $query->get();
//         $nextDocNumber = $this->generateDocNumber('PO', Carbon::now()->toDateString());
//         $suppliers = Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get();
//         $products = Product::withSum('stocks as total_stock', 'quantity')->orderBy('name', 'asc')->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'purchases'     => $purchases,
//                 'nextDocNumber' => $nextDocNumber,
//                 'suppliers'     => $suppliers,
//                 'products'      => $products,
//             ],
//         ]);
//     }

//     // GET /api/web/purchases/{id}
//     public function show(int $id): JsonResponse
//     {
//         $purchase = Purchase::with(['contact', 'items.product', 'payments.paymentAccount'])->findOrFail($id);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $purchase,
//         ]);
//     }

//     // POST /api/web/purchases
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'                => 'required|date',
//             'due_date'            => 'nullable|date',
//             'contact_id'          => 'required|exists:contacts,id',
//             'notes'               => 'nullable|string',
//             'action'              => 'nullable|in:po,quotation',
//             'items'               => 'required|array|min:1',
//             'items.*.product_sku' => 'required|exists:products,sku',
//             'items.*.quantity'    => 'required|integer|min:1',
//             'items.*.price'       => 'required|numeric|min:0',
//             'items.*.discount'    => 'nullable|numeric|min:0',
//             'items.*.tax_rate'    => 'required|integer|in:0,11,12',
//         ]);

//         DB::beginTransaction();
//         try {
//             $action = $validated['action'] ?? 'po';
//             $prefix = ($action === 'quotation') ? 'RFQ' : 'PO';
//             $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
//             $refNo = $this->generateDocNumber($prefix, $validated['date']);

//             $purchase = Purchase::create([
//                 'date'           => $validated['date'],
//                 'due_date'       => $validated['due_date'] ?? $validated['date'],
//                 'reference_no'   => $refNo,
//                 'contact_id'     => $validated['contact_id'],
//                 'status'         => $status,
//                 'notes'          => $validated['notes'] ?? '',
//                 'total'          => 0,
//                 'paid_amount'    => 0,
//                 'total_tax'      => 0,
//                 'total_discount' => 0,
//             ]);

//             $grandTotal = 0;
//             $grandTax = 0;
//             $grandDiscount = 0;

//             foreach ($validated['items'] as $item) {
//                 $bruto = $item['quantity'] * $item['price'];
//                 $discount = min($bruto, (float) ($item['discount'] ?? 0));
//                 $dpp = $bruto - $discount;
//                 $taxAmount = $dpp * ($item['tax_rate'] / 100);
//                 $subTotal = $dpp + $taxAmount;

//                 $grandDiscount += $discount;
//                 $grandTax += $taxAmount;
//                 $grandTotal += $subTotal;

//                 PurchaseItem::create([
//                     'purchase_id' => $purchase->id,
//                     'product_sku' => $item['product_sku'],
//                     'quantity'    => $item['quantity'],
//                     'price'       => $item['price'],
//                     'discount'    => $discount,
//                     'tax_rate'    => $item['tax_rate'],
//                     'tax_amount'  => $taxAmount,
//                     'sub_total'   => $subTotal,
//                 ]);
//             }

//             $purchase->update([
//                 'total'          => $grandTotal,
//                 'total_tax'      => $grandTax,
//                 'total_discount' => $grandDiscount,
//             ]);

//             DB::commit();
//             $msg = ($action === 'quotation') ? 'Draf Permintaan (RFQ)' : 'Pesanan Pembelian (PO)';

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
//                 'data'    => $purchase->load(['contact', 'items.product']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan dokumen pembelian: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/purchases/{id}/receive
//     public function receive(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with('items')->findOrFail($id);
//             $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

//             if ($purchase->status !== 'Pesanan') {
//                 return response()->json(['status' => 'error', 'message' => 'Pesanan ini sudah diproses atau dibatalkan.'], 422);
//             }

//             foreach ($purchase->items as $item) {
//                 $product = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
//                 $globalStock = ProductStock::where('product_sku', $item->product_sku)->sum('quantity');

//                 $bruto = $item->quantity * $item->price;
//                 $netIncomingValue = max(0, $bruto - (float) ($item->discount ?? 0));
//                 $netUnitPrice = $item->quantity > 0 ? ($netIncomingValue / $item->quantity) : $item->price;

//                 $oldTotalValue = $globalStock * $product->hpp;
//                 $newTotalStock = $globalStock + $item->quantity;
//                 $newHPP = $newTotalStock > 0 ? ($oldTotalValue + $netIncomingValue) / $newTotalStock : 0;

//                 $product->update([
//                     'hpp'       => $newHPP,
//                     'buy_price' => $netUnitPrice,
//                 ]);

//                 $stockRecord = ProductStock::firstOrCreate(
//                     ['warehouse_id' => $warehouse->id, 'product_sku' => $item->product_sku],
//                     ['quantity' => 0]
//                 );
//                 $stockRecord->quantity += $item->quantity;
//                 $stockRecord->save();
//             }

//             $inventoryAccount = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();
//             $payableAccount = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first();

//             if (!$inventoryAccount || !$payableAccount) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Akun Persediaan (13) atau Akun Hutang Usaha (3) belum ditemukan di CoA!'], 422);
//             }

//             $purchase->update([
//                 'status' => 'Pengiriman',
//                 'notes'  => trim($purchase->notes . "\n[Masuk Gudang] Diterima dan disimpan di: " . $warehouse->name),
//             ]);

//             $journalCode = 'RCV-P-' . Carbon::now()->format('Ymd') . '-' . $purchase->id;
//             $journal = Journal::create([
//                 'date'         => Carbon::now(),
//                 'description'  => "Penerimaan Barang PO #{$purchase->id} (Gudang: {$warehouse->name})",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $inventoryAccount->code, 'debit' => $purchase->total, 'credit' => 0]);
//             JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $payableAccount->code, 'debit' => 0, 'credit' => $purchase->total]);

//             DB::commit();
//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Barang diterima di {$warehouse->name}! Stok, HPP, dan Jurnal Hutang berhasil dicatat.",
//                 'data'    => $purchase,
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses penerimaan: ' . $e->getMessage()], 500);
//         }
//     }

//     // POST /api/web/purchases/{id}/bill (DP / Cicilan / Pelunasan Multi-Bank)
//     public function bill(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'due_date'        => 'required|date',
//             'payment_account' => 'required|exists:accounts,code',
//             'amount'          => 'nullable|numeric|min:1',
//             'payment_type'    => 'nullable|in:DP,Cicilan,Pelunasan',
//             'payment_notes'   => 'nullable|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::lockForUpdate()->findOrFail($id);

//             if (!in_array($purchase->status, ['Pengiriman', 'Dibayar Sebagian'])) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Pengiriman atau Dibayar Sebagian yang dapat dibayar.'], 422);
//             }

//             $remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount);
//             if ($remaining <= 0) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Tagihan pembelian ini sudah lunas sepenuhnya.'], 422);
//             }

//             $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

//             if ($payAmount > ($remaining + 1)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa hutang.'], 422);
//             }

//             $payableAccount = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first();
//             $bankAccount = Account::where('code', $validated['payment_account'])->where('is_header', false)->first();

//             if (!$payableAccount || !$bankAccount) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Akun Hutang Usaha atau Akun Bank tidak valid.'], 422);
//             }

//             $paymentDate = Carbon::parse($validated['due_date']);
//             $journalCode = $this->generateDocNumber('PI', $validated['due_date']);

//             $newPaidAmount = min((float) $purchase->total, (float) $purchase->paid_amount + $payAmount);
//             $isFullyPaid = ($purchase->total - $newPaidAmount) <= 1;
//             $paymentType = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($purchase->paid_amount == 0 ? 'DP' : 'Cicilan'));

//             PurchasePayment::create([
//                 'purchase_id'          => $purchase->id,
//                 'date'                 => $validated['due_date'],
//                 'payment_account_code' => $validated['payment_account'],
//                 'amount'               => $payAmount,
//                 'payment_type'         => $paymentType,
//                 'reference_no'         => $journalCode,
//                 'notes'                => $validated['payment_notes'] ?? null,
//             ]);

//             $noteTag = $isFullyPaid ? "Lunas tgl {$paymentDate->format('d/m/Y')}" : "{$paymentType} Rp " . number_format($payAmount, 0, ',', '.') . " tgl {$paymentDate->format('d/m/Y')}";
//             $purchase->update([
//                 'status'               => $isFullyPaid ? 'Tagihan' : 'Dibayar Sebagian',
//                 'paid_amount'          => $newPaidAmount,
//                 'due_date'             => $isFullyPaid ? $validated['due_date'] : $purchase->due_date,
//                 'payment_account_code' => $validated['payment_account'],
//                 'notes'                => trim($purchase->notes . "\n[{$noteTag} | {$bankAccount->name}] Ref: {$journalCode}"),
//             ]);

//             $journal = Journal::create([
//                 'date'         => $validated['due_date'],
//                 'description'  => "{$paymentType} Hutang PO #{$purchase->id} ({$bankAccount->name}) - Ref: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $payableAccount->code, 'debit' => $payAmount, 'credit' => 0]);
//             JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $bankAccount->code, 'debit' => 0, 'credit' => $payAmount]);

//             DB::commit();
//             $statusMsg = $isFullyPaid
//                 ? "Tagihan Pembelian LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
//                 : "{$paymentType} sebesar Rp " . number_format($payAmount, 0, ',', '.') . " dari {$bankAccount->name} berhasil dicatat!";

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $statusMsg,
//                 'data'    => $purchase->load('payments.paymentAccount'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran hutang: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/purchases/deliveries
//     public function showDeliveries(): JsonResponse
//     {
//         $deliveries = Purchase::with(['contact', 'items.product'])->where('status', 'Pengiriman')->orderBy('date', 'desc')->get();
//         $pendingOrders = Purchase::with(['contact', 'items.product'])->where('status', 'Pesanan')->get();
//         $warehouses = Warehouse::orderBy('name', 'asc')->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'deliveries'    => $deliveries,
//                 'pendingOrders' => $pendingOrders,
//                 'warehouses'    => $warehouses,
//             ],
//         ]);
//     }

//     // GET /api/web/purchases/bills
//     public function showBills(): JsonResponse
//     {
//         $bills = Purchase::with(['contact', 'paymentAccount', 'items.product', 'payments.paymentAccount'])
//             ->where('status', 'Tagihan')
//             ->orderBy('due_date', 'desc')
//             ->get();

//         $readyDeliveries = Purchase::with(['contact', 'items.product', 'payments.paymentAccount'])
//             ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
//             ->orderBy('due_date', 'asc')
//             ->get();

//         $banks = Account::where(function ($query) {
//             $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//         })->where('is_header', false)->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'bills'           => $bills,
//                 'readyDeliveries' => $readyDeliveries,
//                 'banks'           => $banks,
//             ],
//         ]);
//     }

//     // GET /api/web/purchases/overview
//     public function overview(): JsonResponse
//     {
//         $purchases = Purchase::with(['contact', 'items.product'])->orderBy('date', 'desc')->get();

//         $topProducts = PurchaseItem::select('product_sku', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(sub_total) as total_revenue'))
//             ->groupBy('product_sku')
//             ->orderBy('total_qty', 'desc')
//             ->take(5)
//             ->with('product')
//             ->get();

//         $predictions = null;
//         if ($topProducts->isNotEmpty()) {
//             $topProductSku = $topProducts->first()->product_sku;
//             $historicalData = [];

//             for ($i = 5; $i >= 0; $i--) {
//                 $date = Carbon::now()->subMonths($i);
//                 $qty = (int) PurchaseItem::where('product_sku', $topProductSku)
//                     ->whereHas('purchase', fn($q) => $q->whereMonth('date', $date->month)->whereYear('date', $date->year))
//                     ->sum('quantity');
//                 $historicalData[] = ['month' => $date->translatedFormat('M Y'), 'qty' => $qty];
//             }

//             $n = count($historicalData);
//             $sumX = 0; $sumY = 0; $sumXY = 0; $sumX2 = 0;
//             foreach ($historicalData as $i => $data) {
//                 $x = $i + 1; $y = $data['qty'];
//                 $sumX += $x; $sumY += $y; $sumXY += ($x * $y); $sumX2 += ($x * $x);
//             }

//             $denominator = ($n * $sumX2) - ($sumX * $sumX);
//             $b = $denominator != 0 ? (($n * $sumXY) - ($sumX * $sumY)) / $denominator : 0;
//             $a = ($sumY - ($b * $sumX)) / $n;
//             $predictionValue = max(0, round($a + ($b * ($n + 1))));

//             $predictions = [
//                 'product'               => $topProducts->first()->product->name ?? $topProductSku,
//                 'history'               => $historicalData,
//                 'next_month_prediction' => $predictionValue,
//                 'trend'                 => $b > 0 ? 'Meningkat Tajam 📈' : ($b < 0 ? 'Menurun 📉' : 'Cenderung Stabil ➖'),
//             ];
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'purchases'   => $purchases,
//                 'topProducts' => $topProducts,
//                 'predictions' => $predictions,
//             ],
//         ]);
//     }

//     // POST /api/web/purchases/{id}/approve
//     public function approve(Request $request, int $id): JsonResponse
//     {
//         $purchase = Purchase::findOrFail($id);
//         $user = $request->user();

//         if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'])) {
//             return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur atau Admin yang berhak menyetujui dokumen ini.'], 403);
//         }
//         if ($purchase->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
//         }

//         $purchase->update([
//             'status' => 'Pesanan',
//             'notes'  => trim($purchase->notes . "\n[DISETUJUI] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Pembelian (PO) berhasil DISETUJUI.', 'data' => $purchase]);
//     }

//     // POST /api/web/purchases/{id}/reject
//     public function reject(Request $request, int $id): JsonResponse
//     {
//         $purchase = Purchase::findOrFail($id);
//         $user = $request->user();

//         if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'])) {
//             return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur atau Admin yang berhak menolak dokumen.'], 403);
//         }

//         $purchase->update([
//             'status' => 'Ditolak',
//             'notes'  => trim($purchase->notes . "\n[DITOLAK] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Pembelian (PO) telah DITOLAK secara permanen.', 'data' => $purchase]);
//     }

//     // POST /api/web/purchases/{id}/return
//     public function processReturn(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with('items')->findOrFail($id);

//             if (!in_array($purchase->status, ['Pengiriman', 'Tagihan', 'Selesai', 'Dibayar Sebagian'])) {
//                 return response()->json(['status' => 'error', 'message' => 'Hanya pesanan yang sudah diterima di gudang yang dapat diretur.'], 422);
//             }

//             foreach ($purchase->items as $item) {
//                 $stock = ProductStock::where('warehouse_id', $validated['warehouse_id'])
//                     ->where('product_sku', $item->product_sku)
//                     ->lockForUpdate()
//                     ->first();

//                 if (!$stock || $stock->quantity < $item->quantity) {
//                     DB::rollBack();
//                     return response()->json(['status' => 'error', 'message' => 'Stok di gudang pilihan tidak mencukupi untuk diretur.'], 422);
//                 }

//                 $stock->quantity -= $item->quantity;
//                 $stock->save();
//             }

//             $now = Carbon::now();
//             $retCode = $this->generateDocNumber('RET', $now->toDateString());

//             $apAcc = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first();
//             $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();

//             $j1 = Journal::create([
//                 'date'         => $now,
//                 'description'  => "Retur Pembelian (Debit Note) PO #{$purchase->id} - {$validated['reason']}",
//                 'reference_no' => $retCode,
//             ]);
//             JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $apAcc->code, 'debit' => $purchase->total, 'credit' => 0]);
//             JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $purchase->total]);

//             $purchase->update([
//                 'status' => 'Diretur',
//                 'notes'  => trim($purchase->notes . "\n[RETUR] {$validated['reason']} (Surat Jalan Retur: {$retCode})"),
//             ]);

//             AuditLog::record('MENGEMBALIKAN', 'Pembelian', 'Memproses Retur Pembelian (Debit Note) untuk PO #' . $purchase->id);

//             DB::commit();
//             return response()->json(['status' => 'success', 'message' => 'Retur Pembelian (Debit Note) berhasil diproses!', 'data' => $purchase]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/purchases/aging
//     public function payableAging(): JsonResponse
//     {
//         $unpaidPurchases = Purchase::with(['contact', 'items.product'])
//             ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
//             ->orderBy('due_date', 'asc')
//             ->get();

//         $now = Carbon::now()->startOfDay();
//         $agingData = [
//             'belum_jatuh_tempo' => 0,
//             '1_30_hari'         => 0,
//             '31_60_hari'        => 0,
//             '61_90_hari'        => 0,
//             'lebih_90_hari'     => 0,
//         ];
//         $details = [];

//         foreach ($unpaidPurchases as $purchase) {
//             $remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount);
//             if ($remaining <= 0) continue;

//             $dueDate = Carbon::parse($purchase->due_date)->startOfDay();
//             $diff = $dueDate->diffInDays($now, false);
//             $daysOverdue = 0;

//             if ($diff <= 0) {
//                 $category = 'belum_jatuh_tempo';
//                 $agingData['belum_jatuh_tempo'] += $remaining;
//             } else {
//                 $daysOverdue = intval($diff);
//                 if ($daysOverdue <= 30) { $category = '1_30_hari'; $agingData['1_30_hari'] += $remaining; }
//                 elseif ($daysOverdue <= 60) { $category = '31_60_hari'; $agingData['31_60_hari'] += $remaining; }
//                 elseif ($daysOverdue <= 90) { $category = '61_90_hari'; $agingData['61_90_hari'] += $remaining; }
//                 else { $category = 'lebih_90_hari'; $agingData['lebih_90_hari'] += $remaining; }
//             }

//             $details[] = [
//                 'id'           => $purchase->id,
//                 'reference_no' => $purchase->reference_no ?: 'PO #' . $purchase->id,
//                 'supplier'     => $purchase->contact->name ?? '-',
//                 'phone'        => $purchase->contact->phone ?? '',
//                 'due_date'     => $purchase->due_date,
//                 'total'        => $remaining,
//                 'category'     => $category,
//                 'days_overdue' => $daysOverdue,
//                 'items'        => $purchase->items,
//             ];
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'agingData'   => $agingData,
//                 'details'     => $details,
//                 'totalHutang' => array_sum($agingData),
//             ],
//         ]);
//     }

//     // POST /api/web/purchases/{id}/convert
//     public function convertToPo(int $id): JsonResponse
//     {
//         $purchase = Purchase::findOrFail($id);

//         if ($purchase->status !== 'Penawaran') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran (RFQ) yang dapat diubah ke PO.'], 422);
//         }

//         $refNo = $this->generateDocNumber('PO', Carbon::now()->toDateString());
//         $purchase->update([
//             'status'       => 'Menunggu Persetujuan',
//             'reference_no' => $refNo,
//             'notes'        => trim($purchase->notes . "\n[Sistem] Harga disepakati Supplier. Diubah dari Draf RFQ ke PO pada " . Carbon::now()->format('d/m/Y')),
//         ]);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Penawaran disepakati! Draf berhasil diubah menjadi Pesanan Pembelian resmi (Menunggu Persetujuan).',
//             'data'    => $purchase,
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\AuditLog;
// use App\Models\Contact;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use App\Models\Product;
// use App\Models\ProductStock;
// use App\Models\Purchase;
// use App\Models\PurchaseItem;
// use App\Models\PurchasePayment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class PurchaseController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_purchases_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_purchases_v{$ver}_{$suffix}";
//     }

//     // private function clearRelatedCaches(): void
//     // {
//     //     // Naikkan versi cache agar seluruh sub-halaman pembelian (termasuk filter status) langsung segar
//     //     Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//     //     Cache::forget('api_web_approvals_v1');
//     //     Cache::forget('api_web_dashboard_v2');
//     //     Cache::forget('api_web_global_notifications_v2');
//     // }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::put('api_web_products_ver', (int) Cache::get('api_web_products_ver', 1) + 1, now()->addDays(7));
//         Cache::put('api_web_inventory_ver', (int) Cache::get('api_web_inventory_ver', 1) + 1, now()->addDays(7));
//         Cache::put('api_web_journals_ver', (int) Cache::get('api_web_journals_ver', 1) + 1, now()->addDays(7));
//         Cache::forget('api_web_accounts_coa_v1');
//         Cache::forget('api_web_approvals_v1');
//         Cache::forget('api_web_dashboard_v2');
//         Cache::forget('api_web_global_notifications_v2');
//     }

//     private function generateDocNumber(string $type, string $dateString): string
//     {
//         $date           = Carbon::parse($dateString);
//         $month          = $date->month;
//         $year           = $date->year;
//         $startOfMonth   = $date->copy()->startOfMonth()->toDateString();
//         $nextMonthStart = $date->copy()->addMonth()->startOfMonth()->toDateString();

//         $romanMonths = [
//             1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
//             7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
//         ];
//         $suffix = "/{$type}/BMP/{$romanMonths[$month]}/{$year}";

//         if ($type === 'PO' || $type === 'RFQ') {
//             $latestDoc = Purchase::where('date', '>=', $startOfMonth)
//                 ->where('date', '<', $nextMonthStart)
//                 ->where('reference_no', 'LIKE', '%' . $suffix)
//                 ->orderByDesc('id')
//                 ->first(['reference_no']);
//         } else {
//             $latestDoc = Journal::where('date', '>=', $startOfMonth)
//                 ->where('date', '<', $nextMonthStart)
//                 ->where('reference_no', 'LIKE', '%' . $suffix)
//                 ->orderByDesc('id')
//                 ->first(['reference_no']);
//         }

//         $nextSeq = 1;
//         if ($latestDoc && $latestDoc->reference_no) {
//             $parts = explode('/', $latestDoc->reference_no);
//             if (isset($parts[0]) && is_numeric($parts[0])) {
//                 $nextSeq = intval($parts[0]) + 1;
//             }
//         }

//         return str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT) . $suffix;
//     }

//     // GET /api/web/purchases
//     public function index(Request $request): JsonResponse
//     {
//         $status = (string) $request->query('status', '');
//         $key    = $this->cacheKey('index_v2_' . ($status !== '' ? md5($status) : 'all'));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($status) {
//             $query = Purchase::with([
//                 'contact:id,name',
//                 'items:id,purchase_id,product_sku,quantity,price,discount,tax_rate,sub_total',
//                 'items.product:sku,name,unit',
//                 'paymentAccount:code,name',
//             ])
//                 ->orderByDesc('date')
//                 ->orderByDesc('id');

//             if ($status !== '') {
//                 $query->where('status', $status);
//             }

//             $purchases = $query->get([
//                 'id',
//                 'date',
//                 'due_date',
//                 'reference_no',
//                 'contact_id',
//                 'payment_account_code',
//                 'total',
//                 'paid_amount',
//                 'status',
//                 'notes'
//             ]);

//             $nextDocNumber = $this->generateDocNumber('PO', Carbon::now()->toDateString());
//             $suppliers     = Contact::where('type', 'Supplier')
//                 ->orderBy('name', 'asc')
//                 ->get(['id', 'name']);

//             // 1 query LEFT JOIN untuk daftar produk + total stok
//             $products = Product::query()
//                 ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
//                 ->select(
//                     'products.sku',
//                     'products.name',
//                     'products.unit',
//                     'products.buy_price',
//                     DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
//                 )
//                 ->groupBy('products.sku', 'products.name', 'products.unit', 'products.buy_price')
//                 ->orderBy('products.name', 'asc')
//                 ->get();

//             return [
//                 'purchases'     => $purchases,
//                 'nextDocNumber' => $nextDocNumber,
//                 'suppliers'     => $suppliers,
//                 'products'      => $products,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/purchases/{id}
//     public function show(int $id): JsonResponse
//     {
//         $purchase = Purchase::with([
//             'contact:id,name,phone',
//             'items:id,purchase_id,product_sku,quantity,price,discount,tax_rate,sub_total',
//             'items.product:sku,name,unit',
//             'payments:id,purchase_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//             'payments.paymentAccount:code,name',
//         ])->findOrFail($id);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $purchase,
//         ]);
//     }

//     // POST /api/web/purchases
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'                => 'required|date',
//             'due_date'            => 'nullable|date',
//             'contact_id'          => 'required|exists:contacts,id',
//             'notes'               => 'nullable|string',
//             'action'              => 'nullable|in:po,quotation',
//             'items'               => 'required|array|min:1',
//             'items.*.product_sku' => 'required|exists:products,sku',
//             'items.*.quantity'    => 'required|integer|min:1',
//             'items.*.price'       => 'required|numeric|min:0',
//             'items.*.discount'    => 'nullable|numeric|min:0',
//             'items.*.tax_rate'    => 'required|integer|in:0,11,12',
//         ]);

//         DB::beginTransaction();
//         try {
//             $action = $validated['action'] ?? 'po';
//             $prefix = ($action === 'quotation') ? 'RFQ' : 'PO';
//             $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
//             $refNo  = $this->generateDocNumber($prefix, $validated['date']);

//             $purchase = Purchase::create([
//                 'date'           => $validated['date'],
//                 'due_date'       => $validated['due_date'] ?? $validated['date'],
//                 'reference_no'   => $refNo,
//                 'contact_id'     => $validated['contact_id'],
//                 'status'         => $status,
//                 'notes'          => $validated['notes'] ?? '',
//                 'total'          => 0,
//                 'paid_amount'    => 0,
//                 'total_tax'      => 0,
//                 'total_discount' => 0,
//             ]);

//             $grandTotal    = 0;
//             $grandTax      = 0;
//             $grandDiscount = 0;
//             $rowsToInsert  = [];

//             foreach ($validated['items'] as $item) {
//                 $bruto     = $item['quantity'] * $item['price'];
//                 $discount  = min($bruto, (float) ($item['discount'] ?? 0));
//                 $dpp       = $bruto - $discount;
//                 $taxAmount = $dpp * ($item['tax_rate'] / 100);
//                 $subTotal  = $dpp + $taxAmount;

//                 $grandDiscount += $discount;
//                 $grandTax      += $taxAmount;
//                 $grandTotal    += $subTotal;

//                 $rowsToInsert[] = [
//                     'purchase_id' => $purchase->id,
//                     'product_sku' => $item['product_sku'],
//                     'quantity'    => $item['quantity'],
//                     'price'       => $item['price'],
//                     'discount'    => $discount,
//                     'tax_rate'    => $item['tax_rate'],
//                     'tax_amount'  => $taxAmount,
//                     'sub_total'   => $subTotal,
//                 ];
//             }

//             PurchaseItem::insert($rowsToInsert);

//             $purchase->update([
//                 'total'          => $grandTotal,
//                 'total_tax'      => $grandTax,
//                 'total_discount' => $grandDiscount,
//             ]);

//             DB::commit();
//             $this->clearRelatedCaches();

//             $msg = ($action === 'quotation') ? 'Draf Permintaan (RFQ)' : 'Pesanan Pembelian (PO)';

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
//                 'data'    => $purchase->load(['contact:id,name', 'items.product:sku,name,unit']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan dokumen pembelian: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/purchases/{id}/receive
//     public function receive(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase  = Purchase::with('items')->findOrFail($id);
//             $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

//             if ($purchase->status !== 'Pesanan') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Pesanan ini sudah diproses atau dibatalkan.'], 422);
//             }

//             foreach ($purchase->items as $item) {
//                 $product     = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
//                 $globalStock = ProductStock::where('product_sku', $item->product_sku)->sum('quantity');

//                 $bruto            = $item->quantity * $item->price;
//                 $netIncomingValue = max(0, $bruto - (float) ($item->discount ?? 0));
//                 $netUnitPrice     = $item->quantity > 0 ? ($netIncomingValue / $item->quantity) : $item->price;

//                 $oldTotalValue = $globalStock * $product->hpp;
//                 $newTotalStock = $globalStock + $item->quantity;
//                 $newHPP        = $newTotalStock > 0 ? ($oldTotalValue + $netIncomingValue) / $newTotalStock : 0;

//                 $product->update([
//                     'hpp'       => $newHPP,
//                     'buy_price' => $netUnitPrice,
//                 ]);

//                 $stockRecord = ProductStock::firstOrCreate(
//                     ['warehouse_id' => $warehouse->id, 'product_sku' => $item->product_sku],
//                     ['quantity' => 0]
//                 );
//                 $stockRecord->quantity += $item->quantity;
//                 $stockRecord->save();
//             }

//             $inventoryAccount = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);
//             $payableAccount = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);

//             if (!$inventoryAccount || !$payableAccount) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Akun Persediaan (13) atau Akun Hutang Usaha (3) belum ditemukan di CoA!'], 422);
//             }

//             $purchase->update([
//                 'status' => 'Pengiriman',
//                 'notes'  => trim($purchase->notes . "\n[Masuk Gudang] Diterima dan disimpan di: " . $warehouse->name),
//             ]);

//             $journalCode = 'RCV-P-' . Carbon::now()->format('Ymd') . '-' . $purchase->id;
//             $journal     = Journal::create([
//                 'date'         => Carbon::now(),
//                 'description'  => "Penerimaan Barang PO #{$purchase->id} (Gudang: {$warehouse->name})",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 ['journal_id' => $journal->id, 'account_code' => $inventoryAccount->code, 'debit' => $purchase->total, 'credit' => 0],
//                 ['journal_id' => $journal->id, 'account_code' => $payableAccount->code, 'debit' => 0, 'credit' => $purchase->total],
//             ]);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Barang diterima di {$warehouse->name}! Stok, HPP, dan Jurnal Hutang berhasil dicatat.",
//                 'data'    => $purchase,
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses penerimaan: ' . $e->getMessage()], 500);
//         }
//     }

//     // POST /api/web/purchases/{id}/bill (DP / Cicilan / Pelunasan Multi-Bank)
//     public function bill(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'due_date'        => 'required|date',
//             'payment_account' => 'required|exists:accounts,code',
//             'amount'          => 'nullable|numeric|min:1',
//             'payment_type'    => 'nullable|in:DP,Cicilan,Pelunasan',
//             'payment_notes'   => 'nullable|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::lockForUpdate()->findOrFail($id);

//             if (!in_array($purchase->status, ['Pengiriman', 'Dibayar Sebagian'], true)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Pengiriman atau Dibayar Sebagian yang dapat dibayar.'], 422);
//             }

//             $remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount);
//             if ($remaining <= 0) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Tagihan pembelian ini sudah lunas sepenuhnya.'], 422);
//             }

//             $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

//             if ($payAmount > ($remaining + 1)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa hutang.'], 422);
//             }

//             $payableAccount = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);
//             $bankAccount = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);

//             if (!$payableAccount || !$bankAccount) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Akun Hutang Usaha atau Akun Bank tidak valid.'], 422);
//             }

//             $paymentDate = Carbon::parse($validated['due_date']);
//             $journalCode = $this->generateDocNumber('PI', $validated['due_date']);

//             $newPaidAmount = min((float) $purchase->total, (float) $purchase->paid_amount + $payAmount);
//             $isFullyPaid   = ($purchase->total - $newPaidAmount) <= 1;
//             $paymentType   = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($purchase->paid_amount == 0 ? 'DP' : 'Cicilan'));

//             PurchasePayment::create([
//                 'purchase_id'          => $purchase->id,
//                 'date'                 => $validated['due_date'],
//                 'payment_account_code' => $validated['payment_account'],
//                 'amount'               => $payAmount,
//                 'payment_type'         => $paymentType,
//                 'reference_no'         => $journalCode,
//                 'notes'                => $validated['payment_notes'] ?? null,
//             ]);

//             $noteTag = $isFullyPaid
//                 ? "Lunas tgl {$paymentDate->format('d/m/Y')}"
//                 : "{$paymentType} Rp " . number_format($payAmount, 0, ',', '.') . " tgl {$paymentDate->format('d/m/Y')}";

//             $purchase->update([
//                 'status'               => $isFullyPaid ? 'Tagihan' : 'Dibayar Sebagian',
//                 'paid_amount'          => $newPaidAmount,
//                 'due_date'             => $isFullyPaid ? $validated['due_date'] : $purchase->due_date,
//                 'payment_account_code' => $validated['payment_account'],
//                 'notes'                => trim($purchase->notes . "\n[{$noteTag} | {$bankAccount->name}] Ref: {$journalCode}"),
//             ]);

//             $journal = Journal::create([
//                 'date'         => $validated['due_date'],
//                 'description'  => "{$paymentType} Hutang PO #{$purchase->id} ({$bankAccount->name}) - Ref: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 ['journal_id' => $journal->id, 'account_code' => $payableAccount->code, 'debit' => $payAmount, 'credit' => 0],
//                 ['journal_id' => $journal->id, 'account_code' => $bankAccount->code, 'debit' => 0, 'credit' => $payAmount],
//             ]);

//             DB::commit();
//             $this->clearRelatedCaches();

//             $statusMsg = $isFullyPaid
//                 ? "Tagihan Pembelian LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
//                 : "{$paymentType} sebesar Rp " . number_format($payAmount, 0, ',', '.') . " dari {$bankAccount->name} berhasil dicatat!";

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $statusMsg,
//                 'data'    => $purchase->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran hutang: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/purchases/deliveries
//     public function showDeliveries(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('deliveries');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $cols = ['id', 'date', 'reference_no', 'contact_id', 'total', 'notes'];

//             $deliveries = Purchase::with([
//                 'contact:id,name',
//                 'items:id,purchase_id,product_sku,quantity,price,sub_total',
//                 'items.product:sku,name,unit',
//             ])
//                 ->where('status', 'Pengiriman')
//                 ->orderByDesc('date')
//                 ->get($cols);

//             $pendingOrders = Purchase::with([
//                 'contact:id,name',
//                 'items:id,purchase_id,product_sku,quantity,price,sub_total',
//                 'items.product:sku,name,unit',
//             ])
//                 ->where('status', 'Pesanan')
//                 ->orderByDesc('date')
//                 ->get($cols);

//             $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);

//             return [
//                 'deliveries'    => $deliveries,
//                 'pendingOrders' => $pendingOrders,
//                 'warehouses'    => $warehouses,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/purchases/bills
//     public function showBills(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('bills_v2');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $cols = [
//                 'id',
//                 'reference_no',
//                 'contact_id',
//                 'due_date',
//                 'total',
//                 'paid_amount',
//                 'status',
//                 'payment_account_code',
//                 'notes'
//             ];

//             $relations = [
//                 'contact:id,name',
//                 'paymentAccount:code,name',
//                 'items:id,purchase_id,product_sku,quantity,price,discount,sub_total',
//                 'items.product:sku,name,unit',
//                 'payments:id,purchase_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//                 'payments.paymentAccount:code,name',
//             ];

//             $bills = Purchase::with($relations)
//                 ->where('status', 'Tagihan')
//                 ->orderByDesc('due_date')
//                 ->get($cols);

//             $readyDeliveries = Purchase::with($relations)
//                 ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
//                 ->orderBy('due_date', 'asc')
//                 ->get($cols);

//             $banks = Account::where(function ($query) {
//                 $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//             })
//                 ->where('is_header', false)
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             return [
//                 'bills'           => $bills,
//                 'readyDeliveries' => $readyDeliveries,
//                 'banks'           => $banks,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/purchases/overview
//     public function overview(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('overview');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             // Tidak perlu load items.product karena halaman Overview hanya menampilkan log gudang
//             $purchases = Purchase::with('contact:id,name')
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get(['id', 'date', 'reference_no', 'notes', 'contact_id']);

//             $topProducts = PurchaseItem::select(
//                 'product_sku',
//                 DB::raw('SUM(quantity) as total_qty'),
//                 DB::raw('SUM(sub_total) as total_revenue')
//             )
//                 ->groupBy('product_sku')
//                 ->orderByDesc('total_qty')
//                 ->limit(5)
//                 ->with('product:sku,name')
//                 ->get();

//             $predictions = null;
//             if ($topProducts->isNotEmpty()) {
//                 $now            = Carbon::now();
//                 $topProductSku  = $topProducts->first()->product_sku;
//                 $sixMonthsStart = $now->copy()->subMonths(5)->startOfMonth()->toDateString();
//                 $nextMonthStart = $now->copy()->addMonth()->startOfMonth()->toDateString();

//                 // 1 query JOIN + GROUP BY (menggantikan 6 query loop whereHas)
//                 $monthlyQtyMap = PurchaseItem::join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
//                     ->where('purchase_items.product_sku', $topProductSku)
//                     ->where('purchases.date', '>=', $sixMonthsStart)
//                     ->where('purchases.date', '<', $nextMonthStart)
//                     ->select(
//                         DB::raw("DATE_FORMAT(purchases.date, '%Y-%m') as ym"),
//                         DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as qty')
//                     )
//                     ->groupBy('ym')
//                     ->pluck('qty', 'ym');

//                 $historicalData = [];
//                 for ($i = 5; $i >= 0; $i--) {
//                     $date             = $now->copy()->subMonths($i);
//                     $ymKey            = $date->format('Y-m');
//                     $historicalData[] = [
//                         'month' => $date->translatedFormat('M Y'),
//                         'qty'   => (int) ($monthlyQtyMap[$ymKey] ?? 0),
//                     ];
//                 }

//                 $n = count($historicalData);
//                 $sumX = 0; $sumY = 0; $sumXY = 0; $sumX2 = 0;
//                 foreach ($historicalData as $i => $data) {
//                     $x = $i + 1;
//                     $y = $data['qty'];
//                     $sumX  += $x;
//                     $sumY  += $y;
//                     $sumXY += ($x * $y);
//                     $sumX2 += ($x * $x);
//                 }

//                 $denominator     = ($n * $sumX2) - ($sumX * $sumX);
//                 $b               = $denominator != 0 ? (($n * $sumXY) - ($sumX * $sumY)) / $denominator : 0;
//                 $a               = ($sumY - ($b * $sumX)) / $n;
//                 $predictionValue = max(0, round($a + ($b * ($n + 1))));

//                 $predictions = [
//                     'product'               => $topProducts->first()->product->name ?? $topProductSku,
//                     'history'               => $historicalData,
//                     'next_month_prediction' => $predictionValue,
//                     'trend'                 => $b > 0 ? 'Meningkat Tajam 📈' : ($b < 0 ? 'Menurun 📉' : 'Cenderung Stabil ➖'),
//                 ];
//             }

//             return [
//                 'purchases'   => $purchases,
//                 'topProducts' => $topProducts,
//                 'predictions' => $predictions,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/purchases/{id}/approve
//     public function approve(Request $request, int $id): JsonResponse
//     {
//         $purchase = Purchase::findOrFail($id);
//         $user     = $request->user();

//         if (!in_array($user->role, ['Direktur', 'Admin', 'HEAD/SPV', 'Developer'], true)) {
//             return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur, HEAD/SPV atau Admin yang berhak menyetujui dokumen ini.'], 403);
//         }
//         if ($purchase->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
//         }

//         $purchase->update([
//             'status' => 'Pesanan',
//             'notes'  => trim($purchase->notes . "\n[DISETUJUI] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Pembelian (PO) berhasil DISETUJUI.', 'data' => $purchase]);
//     }

//     // POST /api/web/purchases/{id}/reject
//     public function reject(Request $request, int $id): JsonResponse
//     {
//         $purchase = Purchase::findOrFail($id);
//         $user     = $request->user();

//         if (!in_array($user->role, ['Direktur', 'Admin', 'Developer', 'HEAD/SPV'], true)) {
//             return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur, HEAD/SPV atau Admin yang berhak menolak dokumen.'], 403);
//         }

//         $purchase->update([
//             'status' => 'Ditolak',
//             'notes'  => trim($purchase->notes . "\n[DITOLAK] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Pembelian (PO) telah DITOLAK secara permanen.', 'data' => $purchase]);
//     }

//     // POST /api/web/purchases/{id}/return
//     public function processReturn(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with('items')->findOrFail($id);

//             if (!in_array($purchase->status, ['Pengiriman', 'Tagihan', 'Selesai', 'Dibayar Sebagian'], true)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Hanya pesanan yang sudah diterima di gudang yang dapat diretur.'], 422);
//             }

//             foreach ($purchase->items as $item) {
//                 $stock = ProductStock::where('warehouse_id', $validated['warehouse_id'])
//                     ->where('product_sku', $item->product_sku)
//                     ->lockForUpdate()
//                     ->first();

//                 if (!$stock || $stock->quantity < $item->quantity) {
//                     DB::rollBack();
//                     return response()->json(['status' => 'error', 'message' => 'Stok di gudang pilihan tidak mencukupi untuk diretur.'], 422);
//                 }

//                 $stock->quantity -= $item->quantity;
//                 $stock->save();
//             }

//             $now     = Carbon::now();
//             $retCode = $this->generateDocNumber('RET', $now->toDateString());

//             $apAcc = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);
//             $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             $j1 = Journal::create([
//                 'date'         => $now,
//                 'description'  => "Retur Pembelian (Debit Note) PO #{$purchase->id} - {$validated['reason']}",
//                 'reference_no' => $retCode,
//             ]);

//             JournalEntry::insert([
//                 ['journal_id' => $j1->id, 'account_code' => $apAcc->code, 'debit' => $purchase->total, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $purchase->total],
//             ]);

//             $purchase->update([
//                 'status' => 'Diretur',
//                 'notes'  => trim($purchase->notes . "\n[RETUR] {$validated['reason']} (Surat Jalan Retur: {$retCode})"),
//             ]);

//             AuditLog::record('MENGEMBALIKAN', 'Pembelian', 'Memproses Retur Pembelian (Debit Note) untuk PO #' . $purchase->id);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json(['status' => 'success', 'message' => 'Retur Pembelian (Debit Note) berhasil diproses!', 'data' => $purchase]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/purchases/aging
//     public function payableAging(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('aging');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $unpaidPurchases = Purchase::with([
//                 'contact:id,name,phone',
//                 'items:id,purchase_id,product_sku,quantity',
//                 'items.product:sku,name,unit',
//             ])
//                 ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
//                 ->orderBy('due_date', 'asc')
//                 ->get(['id', 'reference_no', 'contact_id', 'due_date', 'total', 'paid_amount']);

//             $now       = Carbon::now()->startOfDay();
//             $agingData = [
//                 'belum_jatuh_tempo' => 0,
//                 '1_30_hari'         => 0,
//                 '31_60_hari'        => 0,
//                 '61_90_hari'        => 0,
//                 'lebih_90_hari'     => 0,
//             ];
//             $details = [];

//             foreach ($unpaidPurchases as $purchase) {
//                 $remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount);
//                 if ($remaining <= 0) {
//                     continue;
//                 }

//                 $dueDate     = Carbon::parse($purchase->due_date)->startOfDay();
//                 $diff        = $dueDate->diffInDays($now, false);
//                 $daysOverdue = 0;

//                 if ($diff <= 0) {
//                     $category                        = 'belum_jatuh_tempo';
//                     $agingData['belum_jatuh_tempo'] += $remaining;
//                 } else {
//                     $daysOverdue = intval($diff);
//                     if ($daysOverdue <= 30) {
//                         $category                = '1_30_hari';
//                         $agingData['1_30_hari'] += $remaining;
//                     } elseif ($daysOverdue <= 60) {
//                         $category                 = '31_60_hari';
//                         $agingData['31_60_hari'] += $remaining;
//                     } elseif ($daysOverdue <= 90) {
//                         $category                 = '61_90_hari';
//                         $agingData['61_90_hari'] += $remaining;
//                     } else {
//                         $category                    = 'lebih_90_hari';
//                         $agingData['lebih_90_hari'] += $remaining;
//                     }
//                 }

//                 $details[] = [
//                     'id'           => $purchase->id,
//                     'reference_no' => $purchase->reference_no ?: 'PO #' . $purchase->id,
//                     'supplier'     => $purchase->contact->name ?? '-',
//                     'phone'        => $purchase->contact->phone ?? '',
//                     'due_date'     => $purchase->due_date,
//                     'total'        => $remaining,
//                     'category'     => $category,
//                     'days_overdue' => $daysOverdue,
//                     'items'        => $purchase->items,
//                 ];
//             }

//             return [
//                 'agingData'   => $agingData,
//                 'details'     => $details,
//                 'totalHutang' => array_sum($agingData),
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/purchases/{id}/convert
//     public function convertToPo(int $id): JsonResponse
//     {
//         $purchase = Purchase::findOrFail($id);

//         if ($purchase->status !== 'Penawaran') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran (RFQ) yang dapat diubah ke PO.'], 422);
//         }

//         $refNo = $this->generateDocNumber('PO', Carbon::now()->toDateString());
//         $purchase->update([
//             'status'       => 'Menunggu Persetujuan',
//             'reference_no' => $refNo,
//             'notes'        => trim($purchase->notes . "\n[Sistem] Harga disepakati Supplier. Diubah dari Draf RFQ ke PO pada " . Carbon::now()->format('d/m/Y')),
//         ]);

//         $this->clearRelatedCaches();

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Penawaran disepakati! Draf berhasil diubah menjadi Pesanan Pembelian resmi (Menunggu Persetujuan).',
//             'data'    => $purchase,
//         ]);
//     }

//     // ==================== EDIT & HAPUS PESANAN PEMBELIAN (PO / RFQ / TAGIHAN) ====================

//     // PUT /api/web/purchases/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'                => 'sometimes|required|date',
//             'due_date'            => 'nullable|date',
//             'contact_id'          => 'sometimes|required|exists:contacts,id',
//             'notes'               => 'nullable|string',
//             'items'               => 'sometimes|required|array|min:1',
//             'items.*.product_sku' => 'required_with:items|exists:products,sku',
//             'items.*.quantity'    => 'required_with:items|integer|min:1',
//             'items.*.price'       => 'required_with:items|numeric|min:0',
//             'items.*.discount'    => 'nullable|numeric|min:0',
//             'items.*.tax_rate'    => 'required_with:items|integer|in:0,11,12',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with(['items', 'payments'])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             $oldData       = $purchase->toArray();
//             $isReceived    = in_array($purchase->status, ['Pengiriman', 'Dibayar Sebagian', 'Tagihan', 'Selesai', 'Diretur'], true);
//             $hasPayments   = $purchase->payments->isNotEmpty() || (float) $purchase->paid_amount > 0;
//             $isEditingCore = array_key_exists('items', $validated)
//                 || (isset($validated['contact_id']) && (int) $validated['contact_id'] !== (int) $purchase->contact_id);

//             if ($isEditingCore && ($isReceived || $hasPayments)) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Item atau supplier tidak dapat diubah karena barang sudah diterima di gudang / sudah ada pembayaran. Batalkan penerimaan barang terlebih dahulu di menu Pengiriman Pembelian.',
//                 ], 422);
//             }

//             $updatePayload = [];
//             if (array_key_exists('date', $validated)) {
//                 $updatePayload['date'] = $validated['date'];
//             }
//             if (array_key_exists('due_date', $validated)) {
//                 $updatePayload['due_date'] = $validated['due_date'];
//             }
//             if (array_key_exists('contact_id', $validated)) {
//                 $updatePayload['contact_id'] = $validated['contact_id'];
//             }
//             if (array_key_exists('notes', $validated)) {
//                 $updatePayload['notes'] = $validated['notes'] ?? '';
//             }

//             if (array_key_exists('items', $validated)) {
//                 PurchaseItem::where('purchase_id', $purchase->id)->delete();

//                 $grandTotal    = 0;
//                 $grandTax      = 0;
//                 $grandDiscount = 0;
//                 $rowsToInsert  = [];

//                 foreach ($validated['items'] as $item) {
//                     $bruto     = $item['quantity'] * $item['price'];
//                     $discount  = min($bruto, (float) ($item['discount'] ?? 0));
//                     $dpp       = $bruto - $discount;
//                     $taxAmount = $dpp * ($item['tax_rate'] / 100);
//                     $subTotal  = $dpp + $taxAmount;

//                     $grandDiscount += $discount;
//                     $grandTax      += $taxAmount;
//                     $grandTotal    += $subTotal;

//                     $rowsToInsert[] = [
//                         'purchase_id' => $purchase->id,
//                         'product_sku' => $item['product_sku'],
//                         'quantity'    => $item['quantity'],
//                         'price'       => $item['price'],
//                         'discount'    => $discount,
//                         'tax_rate'    => $item['tax_rate'],
//                         'tax_amount'  => $taxAmount,
//                         'sub_total'   => $subTotal,
//                     ];
//                 }

//                 PurchaseItem::insert($rowsToInsert);

//                 $updatePayload['total']          = $grandTotal;
//                 $updatePayload['total_tax']      = $grandTax;
//                 $updatePayload['total_discount'] = $grandDiscount;
//             }

//             if (!empty($updatePayload)) {
//                 $purchase->update($updatePayload);
//             }

//             $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";
//             AuditLog::record(
//                 'UBAH',
//                 'Pembelian',
//                 "Memperbarui dokumen pembelian: {$refLabel} (Total: Rp " . number_format((float) $purchase->total, 0, ',', '.') . ')',
//                 'purchases',
//                 $oldData,
//                 $purchase->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Dokumen {$refLabel} berhasil diperbarui.",
//                 'data'    => $purchase->fresh()->load(['contact:id,name', 'items.product:sku,name,unit']),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui dokumen pembelian: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/purchases/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with(['items', 'payments'])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             if ($purchase->payments->isNotEmpty() || (float) $purchase->paid_amount > 0) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Dokumen tidak dapat dihapus karena sudah memiliki riwayat pembayaran. Hapus pembayaran terkait terlebih dahulu di detail Tagihan Pembelian.',
//                 ], 422);
//             }

//             if (in_array($purchase->status, ['Pengiriman', 'Dibayar Sebagian', 'Tagihan', 'Selesai', 'Diretur'], true)) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Dokumen tidak dapat dihapus karena barang sudah masuk gudang. Batalkan penerimaan barang terlebih dahulu di menu Pengiriman Pembelian agar stok dan jurnal dikembalikan.',
//                 ], 422);
//             }

//             $oldData  = $purchase->toArray();
//             $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";

//             PurchaseItem::where('purchase_id', $purchase->id)->delete();
//             $purchase->delete();

//             AuditLog::record(
//                 'HAPUS',
//                 'Pembelian',
//                 "Menghapus dokumen pembelian: {$refLabel}",
//                 'purchases',
//                 $oldData,
//                 null
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Dokumen {$refLabel} berhasil dihapus.",
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus dokumen pembelian: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // ==================== EDIT & BATALKAN PENERIMAAN BARANG (DELIVERY) ====================

//     // PUT /api/web/purchases/{id}/delivery
//     public function updateDelivery(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'  => 'required|date',
//             'notes' => 'nullable|string',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::lockForUpdate()->findOrFail($id);
//             if ($purchase->status !== 'Pengiriman') {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Hanya dokumen berstatus Diterima (Pengiriman) yang dapat diubah dari halaman ini.',
//                 ], 422);
//             }

//             $oldData = $purchase->toArray();
//             $purchase->update([
//                 'date'  => $validated['date'],
//                 'notes' => $validated['notes'] ?? '',
//             ]);

//             // Selaraskan tanggal jurnal penerimaan barang
//             Journal::where('reference_no', 'LIKE', 'RCV-P-%-' . $purchase->id)
//                 ->update(['date' => $validated['date']]);

//             $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";
//             AuditLog::record(
//                 'UBAH',
//                 'Pembelian',
//                 "Memperbarui penerimaan barang {$refLabel}",
//                 'purchases',
//                 $oldData,
//                 $purchase->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Data penerimaan {$refLabel} berhasil diperbarui.",
//                 'data'    => $purchase->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui penerimaan barang: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/purchases/{id}/receive (Batalkan penerimaan -> rollback stok, HPP, jurnal, status kembali ke Pesanan)
//     public function cancelReceive(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with(['items', 'payments'])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             if ($purchase->payments->isNotEmpty() || (float) $purchase->paid_amount > 0) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Penerimaan tidak dapat dibatalkan karena sudah memiliki pembayaran. Hapus riwayat pembayaran terlebih dahulu di menu Tagihan Pembelian.',
//                 ], 422);
//             }

//             if ($purchase->status !== 'Pengiriman') {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Hanya dokumen berstatus Pengiriman (Diterima) yang dapat dibatalkan penerimaannya.',
//                 ], 422);
//             }

//             $oldData = $purchase->toArray();

//             // Deteksi gudang tujuan penerimaan dari log notes
//             $targetWarehouseId = null;
//             if (preg_match('/Diterima dan disimpan di:\s*([^\r\n]+)/i', (string) ($purchase->notes ?? ''), $m)) {
//                 $wh = Warehouse::where('name', trim($m[1]))->first(['id']);
//                 if ($wh) {
//                     $targetWarehouseId = $wh->id;
//                 }
//             }

//             // Validasi & tarik kembali stok + koreksi HPP rata-rata tertimbang
//             foreach ($purchase->items as $item) {
//                 $product = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
//                 $qty     = (int) $item->quantity;

//                 $stockRecord = null;
//                 if ($targetWarehouseId) {
//                     $stockRecord = ProductStock::where('warehouse_id', $targetWarehouseId)
//                         ->where('product_sku', $item->product_sku)
//                         ->lockForUpdate()
//                         ->first();
//                 }

//                 if (!$stockRecord || $stockRecord->quantity < $qty) {
//                     $stockRecord = ProductStock::where('product_sku', $item->product_sku)
//                         ->where('quantity', '>=', $qty)
//                         ->orderByDesc('quantity')
//                         ->lockForUpdate()
//                         ->first();
//                 }

//                 if (!$stockRecord || $stockRecord->quantity < $qty) {
//                     DB::rollBack();
//                     $prodName = $product ? $product->name : $item->product_sku;
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => "Gagal membatalkan penerimaan: Stok {$prodName} ({$item->product_sku}) di gudang tidak mencukupi (kemungkinan sebagian stok sudah keluar/terjual).",
//                     ], 422);
//                 }

//                 $globalStockBefore = (int) ProductStock::where('product_sku', $item->product_sku)->sum('quantity');
//                 $stockRecord->quantity -= $qty;
//                 $stockRecord->save();

//                 if ($product) {
//                     $bruto            = $qty * (float) $item->price;
//                     $netIncomingValue = max(0, $bruto - (float) ($item->discount ?? 0));
//                     $remainingGlobal  = max(0, $globalStockBefore - $qty);

//                     if ($remainingGlobal > 0) {
//                         $revertedVal = ($globalStockBefore * (float) $product->hpp) - $netIncomingValue;
//                         $product->update(['hpp' => max(0, $revertedVal / $remainingGlobal)]);
//                     }
//                 }
//             }

//             // Hapus jurnal penerimaan barang (RCV-P-...)
//             $journals = Journal::where('reference_no', 'LIKE', 'RCV-P-%-' . $purchase->id)->get(['id']);
//             foreach ($journals as $journal) {
//                 JournalEntry::where('journal_id', $journal->id)->delete();
//                 $journal->delete();
//             }

//             // Bersihkan baris log [Masuk Gudang] dan kembalikan status PO ke Pesanan
//             $cleanedNotes = trim((string) preg_replace('/\r?\n?\[Masuk Gudang\][^\r\n]*/i', '', (string) ($purchase->notes ?? '')));
//             $purchase->update([
//                 'status' => 'Pesanan',
//                 'notes'  => $cleanedNotes,
//             ]);

//             $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";
//             AuditLog::record(
//                 'HAPUS',
//                 'Pembelian',
//                 "Membatalkan penerimaan barang {$refLabel} (stok gudang & jurnal penerimaan ditarik kembali, status kembali ke Pesanan)",
//                 'purchases',
//                 $oldData,
//                 $purchase->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Penerimaan {$refLabel} berhasil dibatalkan! Stok gudang & jurnal telah dikembalikan, dokumen kini dapat diedit atau dihapus di menu Pesanan Pembelian.",
//                 'data'    => $purchase->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal membatalkan penerimaan barang: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // ==================== EDIT & HAPUS PEMBAYARAN TAGIHAN PEMBELIAN ====================

//     // PUT /api/web/purchases/payments/{paymentId}
//     public function updatePayment(Request $request, int $paymentId): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'            => 'required|date',
//             'payment_account' => 'required|exists:accounts,code',
//             'amount'          => 'required|numeric|min:1',
//             'payment_type'    => 'required|in:DP,Cicilan,Pelunasan',
//             'notes'           => 'nullable|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $payment  = PurchasePayment::lockForUpdate()->findOrFail($paymentId);
//             $purchase = Purchase::lockForUpdate()->findOrFail($payment->purchase_id);

//             $otherPaid = (float) PurchasePayment::where('purchase_id', $purchase->id)
//                 ->where('id', '!=', $payment->id)
//                 ->sum('amount');

//             $newAmount = (float) $validated['amount'];
//             if (($otherPaid + $newAmount) > ((float) $purchase->total + 1)) {
//                 DB::rollBack();
//                 $maxAllowed = max(0, (float) $purchase->total - $otherPaid);
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Nominal melebihi sisa hutang. Maksimal yang dapat diinput: Rp ' . number_format($maxAllowed, 0, ',', '.'),
//                 ], 422);
//             }

//             $payableAccount = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);
//             $bankAccount = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);

//             if (!$payableAccount || !$bankAccount) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Akun Hutang Usaha atau Akun Kas/Bank tidak valid.',
//                 ], 422);
//             }

//             $oldPayment = $payment->toArray();

//             $payment->update([
//                 'date'                 => $validated['date'],
//                 'payment_account_code' => $validated['payment_account'],
//                 'amount'               => $newAmount,
//                 'payment_type'         => $validated['payment_type'],
//                 'notes'                => $validated['notes'] ?? null,
//             ]);

//             // Perbarui jurnal pembayaran hutang (PI)
//             if (!empty($payment->reference_no)) {
//                 $journal = Journal::where('reference_no', $payment->reference_no)->first();
//                 if ($journal) {
//                     $journal->update([
//                         'date'        => $validated['date'],
//                         'description' => "{$validated['payment_type']} Hutang PO #{$purchase->id} ({$bankAccount->name}) - Ref: {$payment->reference_no}",
//                     ]);
//                     JournalEntry::where('journal_id', $journal->id)->delete();
//                     JournalEntry::insert([
//                         ['journal_id' => $journal->id, 'account_code' => $payableAccount->code, 'debit' => $newAmount, 'credit' => 0],
//                         ['journal_id' => $journal->id, 'account_code' => $bankAccount->code, 'debit' => 0, 'credit' => $newAmount],
//                     ]);
//                 }
//             }

//             $totalPaidNow = min((float) $purchase->total, $otherPaid + $newAmount);
//             $isFullyPaid  = ((float) $purchase->total - $totalPaidNow) <= 1;
//             $latestPay    = PurchasePayment::where('purchase_id', $purchase->id)->orderByDesc('date')->orderByDesc('id')->first();

//             $purchase->update([
//                 'status'               => $isFullyPaid ? 'Tagihan' : ($totalPaidNow > 0 ? 'Dibayar Sebagian' : 'Pengiriman'),
//                 'paid_amount'          => $totalPaidNow,
//                 'payment_account_code' => $latestPay?->payment_account_code,
//             ]);

//             AuditLog::record(
//                 'UBAH',
//                 'Pembelian',
//                 "Memperbarui pembayaran ({$payment->reference_no}) pada " . ($purchase->reference_no ?: "PO #{$purchase->id}") . " menjadi Rp " . number_format($newAmount, 0, ',', '.') . " via {$bankAccount->name}",
//                 'purchase_payments',
//                 $oldPayment,
//                 $payment->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Pembayaran hutang dan jurnal kas/bank berhasil diperbarui.',
//                 'data'    => $purchase->fresh()->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui pembayaran: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/purchases/payments/{paymentId}
//     public function destroyPayment(int $paymentId): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $payment    = PurchasePayment::lockForUpdate()->findOrFail($paymentId);
//             $purchase   = Purchase::lockForUpdate()->findOrFail($payment->purchase_id);
//             $oldPayment = $payment->toArray();
//             $payRef     = $payment->reference_no;

//             if (!empty($payRef)) {
//                 $journals = Journal::where('reference_no', $payRef)->get(['id']);
//                 foreach ($journals as $journal) {
//                     JournalEntry::where('journal_id', $journal->id)->delete();
//                     $journal->delete();
//                 }
//             }

//             $payment->delete();

//             $remainingPaid = (float) PurchasePayment::where('purchase_id', $purchase->id)->sum('amount');
//             $latestPay     = PurchasePayment::where('purchase_id', $purchase->id)->orderByDesc('date')->orderByDesc('id')->first();

//             $purchase->update([
//                 'status'               => $remainingPaid > 0 ? 'Dibayar Sebagian' : 'Pengiriman',
//                 'paid_amount'          => $remainingPaid,
//                 'payment_account_code' => $latestPay?->payment_account_code,
//             ]);

//             AuditLog::record(
//                 'HAPUS',
//                 'Pembelian',
//                 "Menghapus pembayaran ({$payRef}) sebesar Rp " . number_format((float) $oldPayment['amount'], 0, ',', '.') . " dari " . ($purchase->reference_no ?: "PO #{$purchase->id}"),
//                 'purchase_payments',
//                 $oldPayment,
//                 null
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Pembayaran dan jurnal kas/bank terkait berhasil dihapus. Status hutang telah disesuaikan kembali.',
//                 'data'    => $purchase->fresh()->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus pembayaran: ' . $e->getMessage(),
//             ], 500);
//         }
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
// use App\Models\Purchase;
// use App\Models\PurchaseItem;
// use App\Models\PurchasePayment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class PurchaseController extends Controller
// {
//     private const MODULE_NAME = 'Pembelian';

//     private const CACHE_VER_KEY = 'api_web_purchases_ver';

//     // GET /api/web/purchases/approvals
//     public function pendingApprovals(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Persetujuan Pembelian.', 'Persetujuan')) {
//             return $denied;
//         }

//         $key = $this->cacheKey('approvals_v1');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $pendingDocuments = Cache::remember($key, now()->addSeconds(60), function () {
//             $purchases = Purchase::with([
//                 'contact:id,name',
//                 'items:id,purchase_id,product_sku,quantity,price,discount,tax_rate,sub_total',
//                 'items.product:sku,name,unit',
//             ])
//                 ->where('status', 'Menunggu Persetujuan')
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get([
//                     'id',
//                     'date',
//                     'due_date',
//                     'reference_no',
//                     'contact_id',
//                     'total',
//                     'status',
//                     'notes',
//                 ]);

//             return $purchases->map(function ($purchase) {
//                 return [
//                     'id' => $purchase->id,
//                     'module' => 'purchase',
//                     'doc_type' => 'Pesanan Pembelian (PO)',
//                     'date' => $purchase->date,
//                     'due_date' => $purchase->due_date,
//                     'reference_no' => $purchase->reference_no ?: "PO #{$purchase->id}",
//                     'person' => $purchase->contact->name ?? '-',
//                     'amount' => (float) $purchase->total,
//                     'status' => $purchase->status,
//                     'notes' => $purchase->notes,
//                     'approve_endpoint' => "/purchases/{$purchase->id}/approve",
//                     'reject_endpoint' => "/purchases/{$purchase->id}/reject",
//                     'items' => $purchase->items->map(function ($item) {
//                         return [
//                             'product_sku' => $item->product_sku,
//                             'product_name' => $item->product->name ?? $item->product_sku,
//                             'quantity' => (int) $item->quantity,
//                             'unit' => $item->product->unit ?? 'Unit',
//                             'price' => (float) $item->price,
//                             'discount' => (float) ($item->discount ?? 0),
//                             'sub_total' => (float) $item->sub_total,
//                         ];
//                     })->values(),
//                 ];
//             })->values();
//         });

//         return response()->json([
//             'status' => 'success',
//             'data' => [
//                 'pendingDocuments' => $pendingDocuments,
//                 'permissions' => $this->purchasePermissions(),
//             ],
//         ]);
//     }

//     private function purchasePermissions(): array
//     {
//         return [
//             'can_create' => CompanySetting::canAction('C', self::MODULE_NAME),
//             'can_read' => CompanySetting::canAction('R', self::MODULE_NAME),
//             'can_update' => CompanySetting::canAction('U', self::MODULE_NAME),
//             'can_delete' => CompanySetting::canAction('D', self::MODULE_NAME),
//             'can_approve' => CompanySetting::canAction('U', 'Persetujuan'),
//         ];
//     }

//     private function denyUnless(array|string $actions, string $message, string $module = self::MODULE_NAME): ?JsonResponse
//     {
//         foreach ((array) $actions as $action) {
//             if (CompanySetting::canAction($action, $module)) {
//                 return null;
//             }
//         }

//         return response()->json([
//             'status' => 'error',
//             'message' => $message,
//         ], 403);
//     }

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);

//         return "api_web_purchases_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::put('api_web_products_ver', (int) Cache::get('api_web_products_ver', 1) + 1, now()->addDays(7));
//         Cache::put('api_web_inventory_ver', (int) Cache::get('api_web_inventory_ver', 1) + 1, now()->addDays(7));
//         Cache::put('api_web_journals_ver', (int) Cache::get('api_web_journals_ver', 1) + 1, now()->addDays(7));
//         Cache::forget('api_web_accounts_coa_v1');
//         Cache::forget('api_web_approvals_v1');
//         Cache::forget('api_web_dashboard_v2');
//         Cache::forget('api_web_global_notifications_v2');
//     }

//     private function canApproveOrReject($user): bool
//     {
//         if (! $user) {
//             return false;
//         }

//         return CompanySetting::canAction('U', 'Persetujuan');
//     }

//     private function generateDocNumber(string $type, string $dateString): string
//     {
//         $date = Carbon::parse($dateString);
//         $month = $date->month;
//         $year = $date->year;
//         $startOfMonth = $date->copy()->startOfMonth()->toDateString();
//         $nextMonthStart = $date->copy()->addMonth()->startOfMonth()->toDateString();

//         $romanMonths = [
//             1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
//             7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
//         ];
//         $suffix = "/{$type}/BMP/{$romanMonths[$month]}/{$year}";

//         if ($type === 'PO' || $type === 'RFQ') {
//             $latestDoc = Purchase::where('date', '>=', $startOfMonth)
//                 ->where('date', '<', $nextMonthStart)
//                 ->where('reference_no', 'LIKE', '%'.$suffix)
//                 ->orderByDesc('id')
//                 ->first(['reference_no']);
//         } else {
//             $latestDoc = Journal::where('date', '>=', $startOfMonth)
//                 ->where('date', '<', $nextMonthStart)
//                 ->where('reference_no', 'LIKE', '%'.$suffix)
//                 ->orderByDesc('id')
//                 ->first(['reference_no']);
//         }

//         $nextSeq = 1;
//         if ($latestDoc && $latestDoc->reference_no) {
//             $parts = explode('/', $latestDoc->reference_no);
//             if (isset($parts[0]) && is_numeric($parts[0])) {
//                 $nextSeq = intval($parts[0]) + 1;
//             }
//         }

//         return str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT).$suffix;
//     }

//     // GET /api/web/purchases
//     public function index(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat data Pembelian.')) {
//             return $denied;
//         }

//         $status = (string) $request->query('status', '');
//         $key = $this->cacheKey('index_v2_'.($status !== '' ? md5($status) : 'all'));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($status) {
//             $query = Purchase::with([
//                 'contact:id,name',
//                 'items:id,purchase_id,product_sku,quantity,price,discount,tax_rate,sub_total',
//                 'items.product:sku,name,unit',
//                 'paymentAccount:code,name',
//             ])
//                 ->orderByDesc('date')
//                 ->orderByDesc('id');

//             if ($status !== '') {
//                 $query->where('status', $status);
//             }

//             $purchases = $query->get([
//                 'id',
//                 'date',
//                 'due_date',
//                 'reference_no',
//                 'contact_id',
//                 'payment_account_code',
//                 'total',
//                 'paid_amount',
//                 'status',
//                 'notes',
//             ]);

//             $nextDocNumber = $this->generateDocNumber('PO', Carbon::now()->toDateString());
//             $suppliers = Contact::where('type', 'Supplier')
//                 ->orderBy('name', 'asc')
//                 ->get(['id', 'name']);

//             $products = Product::query()
//                 ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
//                 ->select(
//                     'products.sku',
//                     'products.name',
//                     'products.unit',
//                     'products.buy_price',
//                     DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
//                 )
//                 ->groupBy('products.sku', 'products.name', 'products.unit', 'products.buy_price')
//                 ->orderBy('products.name', 'asc')
//                 ->get();

//             return [
//                 'purchases' => $purchases,
//                 'nextDocNumber' => $nextDocNumber,
//                 'suppliers' => $suppliers,
//                 'products' => $products,
//             ];
//         });

//         $payload['permissions'] = $this->purchasePermissions();

//         return response()->json([
//             'status' => 'success',
//             'data' => $payload,
//         ]);
//     }

//     // GET /api/web/purchases/{id}
//     public function show(int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat detail Pembelian.')) {
//             return $denied;
//         }

//         $purchase = Purchase::with([
//             'contact:id,name,phone',
//             'items:id,purchase_id,product_sku,quantity,price,discount,tax_rate,sub_total',
//             'items.product:sku,name,unit',
//             'payments:id,purchase_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//             'payments.paymentAccount:code,name',
//         ])->findOrFail($id);

//         return response()->json([
//             'status' => 'success',
//             'data' => $purchase,
//         ]);
//     }

//     // POST /api/web/purchases
//     public function store(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin membuat dokumen Pembelian.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'date' => 'required|date',
//             'due_date' => 'nullable|date',
//             'contact_id' => 'required|exists:contacts,id',
//             'notes' => 'nullable|string',
//             'action' => 'nullable|in:po,quotation',
//             'items' => 'required|array|min:1',
//             'items.*.product_sku' => 'required|exists:products,sku',
//             'items.*.quantity' => 'required|integer|min:1',
//             'items.*.price' => 'required|numeric|min:0',
//             'items.*.discount' => 'nullable|numeric|min:0',
//             'items.*.tax_rate' => 'required|integer|in:0,11,12',
//         ]);

//         DB::beginTransaction();
//         try {
//             $action = $validated['action'] ?? 'po';
//             $prefix = ($action === 'quotation') ? 'RFQ' : 'PO';
//             $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
//             $refNo = $this->generateDocNumber($prefix, $validated['date']);

//             $purchase = Purchase::create([
//                 'date' => $validated['date'],
//                 'due_date' => $validated['due_date'] ?? $validated['date'],
//                 'reference_no' => $refNo,
//                 'contact_id' => $validated['contact_id'],
//                 'status' => $status,
//                 'notes' => $validated['notes'] ?? '',
//                 'total' => 0,
//                 'paid_amount' => 0,
//                 'total_tax' => 0,
//                 'total_discount' => 0,
//             ]);

//             $grandTotal = 0;
//             $grandTax = 0;
//             $grandDiscount = 0;
//             $rowsToInsert = [];

//             foreach ($validated['items'] as $item) {
//                 $bruto = $item['quantity'] * $item['price'];
//                 $discount = min($bruto, (float) ($item['discount'] ?? 0));
//                 $dpp = $bruto - $discount;
//                 $taxAmount = $dpp * ($item['tax_rate'] / 100);
//                 $subTotal = $dpp + $taxAmount;

//                 $grandDiscount += $discount;
//                 $grandTax += $taxAmount;
//                 $grandTotal += $subTotal;

//                 $rowsToInsert[] = [
//                     'purchase_id' => $purchase->id,
//                     'product_sku' => $item['product_sku'],
//                     'quantity' => $item['quantity'],
//                     'price' => $item['price'],
//                     'discount' => $discount,
//                     'tax_rate' => $item['tax_rate'],
//                     'tax_amount' => $taxAmount,
//                     'sub_total' => $subTotal,
//                 ];
//             }

//             PurchaseItem::insert($rowsToInsert);

//             $purchase->update([
//                 'total' => $grandTotal,
//                 'total_tax' => $grandTax,
//                 'total_discount' => $grandDiscount,
//             ]);

//             $msg = ($action === 'quotation') ? 'Draf Permintaan (RFQ)' : 'Pesanan Pembelian (PO)';

//             AuditLog::record(
//                 'TAMBAH',
//                 'Pembelian',
//                 "Membuat {$msg} baru: {$refNo} (Total: Rp ".number_format($grandTotal, 0, ',', '.').')',
//                 'purchases',
//                 null,
//                 $purchase->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status' => 'success',
//                 'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
//                 'data' => $purchase->load(['contact:id,name', 'items.product:sku,name,unit']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Gagal menyimpan dokumen pembelian: '.$e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/purchases/{id}/receive
//     public function receive(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin memproses penerimaan barang Pembelian.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with('items')->lockForUpdate()->findOrFail($id);
//             $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

//             if ($purchase->status !== 'Pesanan') {
//                 DB::rollBack();

//                 return response()->json(['status' => 'error', 'message' => 'Pesanan ini sudah diproses atau dibatalkan.'], 422);
//             }

//             foreach ($purchase->items as $item) {
//                 $product = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
//                 $globalStock = ProductStock::where('product_sku', $item->product_sku)->sum('quantity');

//                 $bruto = $item->quantity * $item->price;
//                 $netIncomingValue = max(0, $bruto - (float) ($item->discount ?? 0));
//                 $netUnitPrice = $item->quantity > 0 ? ($netIncomingValue / $item->quantity) : $item->price;

//                 $oldTotalValue = $globalStock * $product->hpp;
//                 $newTotalStock = $globalStock + $item->quantity;
//                 $newHPP = $newTotalStock > 0 ? ($oldTotalValue + $netIncomingValue) / $newTotalStock : 0;

//                 $product->update([
//                     'hpp' => $newHPP,
//                     'buy_price' => $netUnitPrice,
//                 ]);

//                 $stockRecord = ProductStock::firstOrCreate(
//                     ['warehouse_id' => $warehouse->id, 'product_sku' => $item->product_sku],
//                     ['quantity' => 0]
//                 );
//                 $stockRecord->quantity += $item->quantity;
//                 $stockRecord->save();
//             }

//             $inventoryAccount = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);
//             $payableAccount = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);

//             if (! $inventoryAccount || ! $payableAccount) {
//                 DB::rollBack();

//                 return response()->json(['status' => 'error', 'message' => 'Akun Persediaan (13) atau Akun Hutang Usaha (3) belum ditemukan di CoA!'], 422);
//             }

//             $purchase->update([
//                 'status' => 'Pengiriman',
//                 'notes' => trim($purchase->notes."\n[Masuk Gudang] Diterima dan disimpan di: ".$warehouse->name),
//             ]);

//             $journalCode = 'RCV-P-'.Carbon::now()->format('Ymd').'-'.$purchase->id;
//             $journal = Journal::create([
//                 'date' => Carbon::now(),
//                 'description' => "Penerimaan Barang PO #{$purchase->id} (Gudang: {$warehouse->name})",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 ['journal_id' => $journal->id, 'account_code' => $inventoryAccount->code, 'debit' => $purchase->total, 'credit' => 0],
//                 ['journal_id' => $journal->id, 'account_code' => $payableAccount->code, 'debit' => 0, 'credit' => $purchase->total],
//             ]);

//             AuditLog::record(
//                 'TERIMA',
//                 'Pembelian',
//                 'Menerima barang '.($purchase->reference_no ?: "PO #{$purchase->id}")." ke {$warehouse->name} (Ref: {$journalCode})",
//                 'purchases',
//                 null,
//                 $purchase->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status' => 'success',
//                 'message' => "Barang diterima di {$warehouse->name}! Stok, HPP, dan Jurnal Hutang berhasil dicatat.",
//                 'data' => $purchase,
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses penerimaan: '.$e->getMessage()], 500);
//         }
//     }

//     // POST /api/web/purchases/{id}/bill (DP / Cicilan / Pelunasan Multi-Bank)
//     public function bill(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin mencatat pembayaran tagihan Pembelian.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'due_date' => 'required|date',
//             'payment_account' => 'required|exists:accounts,code',
//             'amount' => 'nullable|numeric|min:1',
//             'payment_type' => 'nullable|in:DP,Cicilan,Pelunasan',
//             'payment_notes' => 'nullable|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::lockForUpdate()->findOrFail($id);

//             if (! in_array($purchase->status, ['Pengiriman', 'Dibayar Sebagian'], true)) {
//                 DB::rollBack();

//                 return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Pengiriman atau Dibayar Sebagian yang dapat dibayar.'], 422);
//             }

//             $remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount);
//             if ($remaining <= 0) {
//                 DB::rollBack();

//                 return response()->json(['status' => 'error', 'message' => 'Tagihan pembelian ini sudah lunas sepenuhnya.'], 422);
//             }

//             $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

//             if ($payAmount > ($remaining + 1)) {
//                 DB::rollBack();

//                 return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa hutang.'], 422);
//             }

//             $payableAccount = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);
//             $bankAccount = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);

//             if (! $payableAccount || ! $bankAccount) {
//                 DB::rollBack();

//                 return response()->json(['status' => 'error', 'message' => 'Akun Hutang Usaha atau Akun Bank tidak valid.'], 422);
//             }

//             $oldData = $purchase->toArray();
//             $paymentDate = Carbon::parse($validated['due_date']);
//             $journalCode = $this->generateDocNumber('PI', $validated['due_date']);

//             $newPaidAmount = min((float) $purchase->total, (float) $purchase->paid_amount + $payAmount);
//             $isFullyPaid = ($purchase->total - $newPaidAmount) <= 1;
//             $paymentType = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($purchase->paid_amount == 0 ? 'DP' : 'Cicilan'));

//             PurchasePayment::create([
//                 'purchase_id' => $purchase->id,
//                 'date' => $validated['due_date'],
//                 'payment_account_code' => $validated['payment_account'],
//                 'amount' => $payAmount,
//                 'payment_type' => $paymentType,
//                 'reference_no' => $journalCode,
//                 'notes' => $validated['payment_notes'] ?? null,
//             ]);

//             $noteTag = $isFullyPaid
//                 ? "Lunas tgl {$paymentDate->format('d/m/Y')}"
//                 : "{$paymentType} Rp ".number_format($payAmount, 0, ',', '.')." tgl {$paymentDate->format('d/m/Y')}";

//             $purchase->update([
//                 'status' => $isFullyPaid ? 'Tagihan' : 'Dibayar Sebagian',
//                 'paid_amount' => $newPaidAmount,
//                 'due_date' => $isFullyPaid ? $validated['due_date'] : $purchase->due_date,
//                 'payment_account_code' => $validated['payment_account'],
//                 'notes' => trim($purchase->notes."\n[{$noteTag} | {$bankAccount->name}] Ref: {$journalCode}"),
//             ]);

//             $journal = Journal::create([
//                 'date' => $validated['due_date'],
//                 'description' => "{$paymentType} Hutang PO #{$purchase->id} ({$bankAccount->name}) - Ref: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 ['journal_id' => $journal->id, 'account_code' => $payableAccount->code, 'debit' => $payAmount, 'credit' => 0],
//                 ['journal_id' => $journal->id, 'account_code' => $bankAccount->code, 'debit' => 0, 'credit' => $payAmount],
//             ]);

//             AuditLog::record(
//                 'BAYAR',
//                 'Pembelian',
//                 "Mencatat {$paymentType} Rp ".number_format($payAmount, 0, ',', '.').' untuk '.($purchase->reference_no ?: "PO #{$purchase->id}")." via {$bankAccount->name} (Ref: {$journalCode})",
//                 'purchases',
//                 $oldData,
//                 $purchase->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             $statusMsg = $isFullyPaid
//                 ? "Tagihan Pembelian LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
//                 : "{$paymentType} sebesar Rp ".number_format($payAmount, 0, ',', '.')." dari {$bankAccount->name} berhasil dicatat!";

//             return response()->json([
//                 'status' => 'success',
//                 'message' => $statusMsg,
//                 'data' => $purchase->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran hutang: '.$e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/purchases/deliveries
//     public function showDeliveries(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Penerimaan Pembelian.')) {
//             return $denied;
//         }

//         $key = $this->cacheKey('deliveries');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $cols = ['id', 'date', 'reference_no', 'contact_id', 'total', 'notes'];

//             $deliveries = Purchase::with([
//                 'contact:id,name',
//                 'items:id,purchase_id,product_sku,quantity,price,sub_total',
//                 'items.product:sku,name,unit',
//             ])
//                 ->where('status', 'Pengiriman')
//                 ->orderByDesc('date')
//                 ->get($cols);

//             $pendingOrders = Purchase::with([
//                 'contact:id,name',
//                 'items:id,purchase_id,product_sku,quantity,price,sub_total',
//                 'items.product:sku,name,unit',
//             ])
//                 ->where('status', 'Pesanan')
//                 ->orderByDesc('date')
//                 ->get($cols);

//             $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);

//             return [
//                 'deliveries' => $deliveries,
//                 'pendingOrders' => $pendingOrders,
//                 'warehouses' => $warehouses,
//             ];
//         });

//         $payload['permissions'] = $this->purchasePermissions();

//         return response()->json([
//             'status' => 'success',
//             'data' => $payload,
//         ]);
//     }

//     // GET /api/web/purchases/bills
//     public function showBills(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Tagihan Pembelian.')) {
//             return $denied;
//         }

//         $key = $this->cacheKey('bills_v2');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $cols = [
//                 'id',
//                 'reference_no',
//                 'contact_id',
//                 'due_date',
//                 'total',
//                 'paid_amount',
//                 'status',
//                 'payment_account_code',
//                 'notes',
//             ];

//             $relations = [
//                 'contact:id,name',
//                 'paymentAccount:code,name',
//                 'items:id,purchase_id,product_sku,quantity,price,discount,sub_total',
//                 'items.product:sku,name,unit',
//                 'payments:id,purchase_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//                 'payments.paymentAccount:code,name',
//             ];

//             $bills = Purchase::with($relations)
//                 ->where('status', 'Tagihan')
//                 ->orderByDesc('due_date')
//                 ->get($cols);

//             $readyDeliveries = Purchase::with($relations)
//                 ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
//                 ->orderBy('due_date', 'asc')
//                 ->get($cols);

//             $banks = Account::where(function ($query) {
//                 $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//             })
//                 ->where('is_header', false)
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             return [
//                 'bills' => $bills,
//                 'readyDeliveries' => $readyDeliveries,
//                 'banks' => $banks,
//             ];
//         });

//         $payload['permissions'] = $this->purchasePermissions();

//         return response()->json([
//             'status' => 'success',
//             'data' => $payload,
//         ]);
//     }

//     // GET /api/web/purchases/overview
//     public function overview(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Overview Pembelian.')) {
//             return $denied;
//         }

//         $key = $this->cacheKey('overview');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $purchases = Purchase::with('contact:id,name')
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get(['id', 'date', 'reference_no', 'notes', 'contact_id']);

//             $topProducts = PurchaseItem::select(
//                 'product_sku',
//                 DB::raw('SUM(quantity) as total_qty'),
//                 DB::raw('SUM(sub_total) as total_revenue')
//             )
//                 ->groupBy('product_sku')
//                 ->orderByDesc('total_qty')
//                 ->limit(5)
//                 ->with('product:sku,name')
//                 ->get();

//             $predictions = null;
//             if ($topProducts->isNotEmpty()) {
//                 $now = Carbon::now();
//                 $topProductSku = $topProducts->first()->product_sku;
//                 $sixMonthsStart = $now->copy()->subMonths(5)->startOfMonth()->toDateString();
//                 $nextMonthStart = $now->copy()->addMonth()->startOfMonth()->toDateString();

//                 $monthlyQtyMap = PurchaseItem::join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
//                     ->where('purchase_items.product_sku', $topProductSku)
//                     ->where('purchases.date', '>=', $sixMonthsStart)
//                     ->where('purchases.date', '<', $nextMonthStart)
//                     ->select(
//                         DB::raw("DATE_FORMAT(purchases.date, '%Y-%m') as ym"),
//                         DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as qty')
//                     )
//                     ->groupBy('ym')
//                     ->pluck('qty', 'ym');

//                 $historicalData = [];
//                 for ($i = 5; $i >= 0; $i--) {
//                     $date = $now->copy()->subMonths($i);
//                     $ymKey = $date->format('Y-m');
//                     $historicalData[] = [
//                         'month' => $date->translatedFormat('M Y'),
//                         'qty' => (int) ($monthlyQtyMap[$ymKey] ?? 0),
//                     ];
//                 }

//                 $n = count($historicalData);
//                 $sumX = 0;
//                 $sumY = 0;
//                 $sumXY = 0;
//                 $sumX2 = 0;
//                 foreach ($historicalData as $i => $data) {
//                     $x = $i + 1;
//                     $y = $data['qty'];
//                     $sumX += $x;
//                     $sumY += $y;
//                     $sumXY += ($x * $y);
//                     $sumX2 += ($x * $x);
//                 }

//                 $denominator = ($n * $sumX2) - ($sumX * $sumX);
//                 $b = $denominator != 0 ? (($n * $sumXY) - ($sumX * $sumY)) / $denominator : 0;
//                 $a = ($sumY - ($b * $sumX)) / $n;
//                 $predictionValue = max(0, round($a + ($b * ($n + 1))));

//                 $predictions = [
//                     'product' => $topProducts->first()->product->name ?? $topProductSku,
//                     'history' => $historicalData,
//                     'next_month_prediction' => $predictionValue,
//                     'trend' => $b > 0 ? 'Meningkat Tajam 📈' : ($b < 0 ? 'Menurun 📉' : 'Cenderung Stabil ➖'),
//                 ];
//             }

//             return [
//                 'purchases' => $purchases,
//                 'topProducts' => $topProducts,
//                 'predictions' => $predictions,
//             ];
//         });

//         $payload['permissions'] = $this->purchasePermissions();

//         return response()->json([
//             'status' => 'success',
//             'data' => $payload,
//         ]);
//     }

//     // POST /api/web/purchases/{id}/approve
//     public function approve(Request $request, int $id): JsonResponse
//     {
//         $purchase = Purchase::findOrFail($id);
//         $user = $request->user();

//         if (! $this->canApproveOrReject($user)) {
//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Akses Ditolak! Role Anda tidak memiliki izin Persetujuan (U) untuk menyetujui dokumen ini.',
//             ], 403);
//         }

//         if ($purchase->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
//         }

//         $oldData = $purchase->toArray();
//         $approver = $user->full_name ?: $user->name;

//         $purchase->update([
//             'status' => 'Pesanan',
//             'notes' => trim($purchase->notes."\n[DISETUJUI] Oleh: {$approver} (".Carbon::now()->format('d/m/Y H:i').')'),
//         ]);

//         AuditLog::record(
//             'APPROVE',
//             'Pembelian',
//             'Menyetujui Pesanan Pembelian: '.($purchase->reference_no ?: "PO #{$purchase->id}"),
//             'purchases',
//             $oldData,
//             $purchase->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Pembelian (PO) berhasil DISETUJUI.', 'data' => $purchase]);
//     }

//     // POST /api/web/purchases/{id}/reject
//     public function reject(Request $request, int $id): JsonResponse
//     {
//         $purchase = Purchase::findOrFail($id);
//         $user = $request->user();

//         if (! $this->canApproveOrReject($user)) {
//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Akses Ditolak! Role Anda tidak memiliki izin Persetujuan (U) untuk menolak dokumen ini.',
//             ], 403);
//         }

//         if ($purchase->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Menunggu Persetujuan yang dapat ditolak.'], 422);
//         }

//         $oldData = $purchase->toArray();
//         $rejecter = $user->full_name ?: $user->name;

//         $purchase->update([
//             'status' => 'Ditolak',
//             'notes' => trim($purchase->notes."\n[DITOLAK] Oleh: {$rejecter} (".Carbon::now()->format('d/m/Y H:i').')'),
//         ]);

//         AuditLog::record(
//             'TOLAK',
//             'Pembelian',
//             'Menolak Pesanan Pembelian: '.($purchase->reference_no ?: "PO #{$purchase->id}"),
//             'purchases',
//             $oldData,
//             $purchase->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Pembelian (PO) telah DITOLAK secara permanen.', 'data' => $purchase]);
//     }

//     // POST /api/web/purchases/{id}/return
//     public function processReturn(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin memproses retur Pembelian.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'reason' => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with('items')->lockForUpdate()->findOrFail($id);

//             if (! in_array($purchase->status, ['Pengiriman', 'Tagihan', 'Selesai', 'Dibayar Sebagian'], true)) {
//                 DB::rollBack();

//                 return response()->json(['status' => 'error', 'message' => 'Hanya pesanan yang sudah diterima di gudang yang dapat diretur.'], 422);
//             }

//             foreach ($purchase->items as $item) {
//                 $stock = ProductStock::where('warehouse_id', $validated['warehouse_id'])
//                     ->where('product_sku', $item->product_sku)
//                     ->lockForUpdate()
//                     ->first();

//                 if (! $stock || $stock->quantity < $item->quantity) {
//                     DB::rollBack();

//                     return response()->json(['status' => 'error', 'message' => 'Stok di gudang pilihan tidak mencukupi untuk diretur.'], 422);
//                 }

//                 $stock->quantity -= $item->quantity;
//                 $stock->save();
//             }

//             $now = Carbon::now();
//             $retCode = $this->generateDocNumber('RET', $now->toDateString());

//             $apAcc = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);
//             $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             $j1 = Journal::create([
//                 'date' => $now,
//                 'description' => "Retur Pembelian (Debit Note) PO #{$purchase->id} - {$validated['reason']}",
//                 'reference_no' => $retCode,
//             ]);

//             JournalEntry::insert([
//                 ['journal_id' => $j1->id, 'account_code' => $apAcc->code, 'debit' => $purchase->total, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $purchase->total],
//             ]);

//             $purchase->update([
//                 'status' => 'Diretur',
//                 'notes' => trim($purchase->notes."\n[RETUR] {$validated['reason']} (Surat Jalan Retur: {$retCode})"),
//             ]);

//             AuditLog::record('MENGEMBALIKAN', 'Pembelian', 'Memproses Retur Pembelian (Debit Note) untuk PO #'.$purchase->id);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json(['status' => 'success', 'message' => 'Retur Pembelian (Debit Note) berhasil diproses!', 'data' => $purchase]);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: '.$e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/purchases/aging
//     public function payableAging(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Umur Hutang (AP).')) {
//             return $denied;
//         }

//         $key = $this->cacheKey('aging');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $unpaidPurchases = Purchase::with([
//                 'contact:id,name,phone',
//                 'items:id,purchase_id,product_sku,quantity',
//                 'items.product:sku,name,unit',
//             ])
//                 ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
//                 ->orderBy('due_date', 'asc')
//                 ->get(['id', 'reference_no', 'contact_id', 'due_date', 'total', 'paid_amount']);

//             $now = Carbon::now()->startOfDay();
//             $agingData = [
//                 'belum_jatuh_tempo' => 0,
//                 '1_30_hari' => 0,
//                 '31_60_hari' => 0,
//                 '61_90_hari' => 0,
//                 'lebih_90_hari' => 0,
//             ];
//             $details = [];

//             foreach ($unpaidPurchases as $purchase) {
//                 $remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount);
//                 if ($remaining <= 0) {
//                     continue;
//                 }

//                 $dueDate = Carbon::parse($purchase->due_date)->startOfDay();
//                 $diff = $dueDate->diffInDays($now, false);
//                 $daysOverdue = 0;

//                 if ($diff <= 0) {
//                     $category = 'belum_jatuh_tempo';
//                     $agingData['belum_jatuh_tempo'] += $remaining;
//                 } else {
//                     $daysOverdue = intval($diff);
//                     if ($daysOverdue <= 30) {
//                         $category = '1_30_hari';
//                         $agingData['1_30_hari'] += $remaining;
//                     } elseif ($daysOverdue <= 60) {
//                         $category = '31_60_hari';
//                         $agingData['31_60_hari'] += $remaining;
//                     } elseif ($daysOverdue <= 90) {
//                         $category = '61_90_hari';
//                         $agingData['61_90_hari'] += $remaining;
//                     } else {
//                         $category = 'lebih_90_hari';
//                         $agingData['lebih_90_hari'] += $remaining;
//                     }
//                 }

//                 $details[] = [
//                     'id' => $purchase->id,
//                     'reference_no' => $purchase->reference_no ?: 'PO #'.$purchase->id,
//                     'supplier' => $purchase->contact->name ?? '-',
//                     'phone' => $purchase->contact->phone ?? '',
//                     'due_date' => $purchase->due_date,
//                     'total' => $remaining,
//                     'category' => $category,
//                     'days_overdue' => $daysOverdue,
//                     'items' => $purchase->items,
//                 ];
//             }

//             return [
//                 'agingData' => $agingData,
//                 'details' => $details,
//                 'totalHutang' => array_sum($agingData),
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data' => $payload,
//         ]);
//     }

//     // POST /api/web/purchases/{id}/convert
//     public function convertToPo(int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengonversi RFQ menjadi PO.')) {
//             return $denied;
//         }

//         $purchase = Purchase::findOrFail($id);

//         if ($purchase->status !== 'Penawaran') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran (RFQ) yang dapat diubah ke PO.'], 422);
//         }

//         $oldData = $purchase->toArray();
//         $refNo = $this->generateDocNumber('PO', Carbon::now()->toDateString());
//         $purchase->update([
//             'status' => 'Menunggu Persetujuan',
//             'reference_no' => $refNo,
//             'notes' => trim($purchase->notes."\n[Sistem] Harga disepakati Supplier. Diubah dari Draf RFQ ke PO pada ".Carbon::now()->format('d/m/Y')),
//         ]);

//         AuditLog::record(
//             'UBAH',
//             'Pembelian',
//             "Mengonversi Draf RFQ menjadi PO: {$refNo}",
//             'purchases',
//             $oldData,
//             $purchase->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json([
//             'status' => 'success',
//             'message' => 'Penawaran disepakati! Draf berhasil diubah menjadi Pesanan Pembelian resmi (Menunggu Persetujuan).',
//             'data' => $purchase,
//         ]);
//     }

//     // ==================== EDIT & HAPUS PESANAN PEMBELIAN (PO / RFQ / TAGIHAN) ====================

//     // PUT /api/web/purchases/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah dokumen Pembelian.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'date' => 'sometimes|required|date',
//             'due_date' => 'nullable|date',
//             'contact_id' => 'sometimes|required|exists:contacts,id',
//             'notes' => 'nullable|string',
//             'items' => 'sometimes|required|array|min:1',
//             'items.*.product_sku' => 'required_with:items|exists:products,sku',
//             'items.*.quantity' => 'required_with:items|integer|min:1',
//             'items.*.price' => 'required_with:items|numeric|min:0',
//             'items.*.discount' => 'nullable|numeric|min:0',
//             'items.*.tax_rate' => 'required_with:items|integer|in:0,11,12',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with(['items', 'payments'])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             $oldData = $purchase->toArray();
//             $isReceived = in_array($purchase->status, ['Pengiriman', 'Dibayar Sebagian', 'Tagihan', 'Selesai', 'Diretur'], true);
//             $hasPayments = $purchase->payments->isNotEmpty() || (float) $purchase->paid_amount > 0;
//             $isEditingCore = array_key_exists('items', $validated)
//                 || (isset($validated['contact_id']) && (int) $validated['contact_id'] !== (int) $purchase->contact_id);

//             if ($isEditingCore && ($isReceived || $hasPayments)) {
//                 DB::rollBack();

//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'Item atau supplier tidak dapat diubah karena barang sudah diterima di gudang / sudah ada pembayaran. Batalkan penerimaan barang terlebih dahulu di menu Pengiriman Pembelian.',
//                 ], 422);
//             }

//             $updatePayload = [];
//             if (array_key_exists('date', $validated)) {
//                 $updatePayload['date'] = $validated['date'];
//             }
//             if (array_key_exists('due_date', $validated)) {
//                 $updatePayload['due_date'] = $validated['due_date'];
//             }
//             if (array_key_exists('contact_id', $validated)) {
//                 $updatePayload['contact_id'] = $validated['contact_id'];
//             }
//             if (array_key_exists('notes', $validated)) {
//                 $updatePayload['notes'] = $validated['notes'] ?? '';
//             }

//             if (array_key_exists('items', $validated)) {
//                 PurchaseItem::where('purchase_id', $purchase->id)->delete();

//                 $grandTotal = 0;
//                 $grandTax = 0;
//                 $grandDiscount = 0;
//                 $rowsToInsert = [];

//                 foreach ($validated['items'] as $item) {
//                     $bruto = $item['quantity'] * $item['price'];
//                     $discount = min($bruto, (float) ($item['discount'] ?? 0));
//                     $dpp = $bruto - $discount;
//                     $taxAmount = $dpp * ($item['tax_rate'] / 100);
//                     $subTotal = $dpp + $taxAmount;

//                     $grandDiscount += $discount;
//                     $grandTax += $taxAmount;
//                     $grandTotal += $subTotal;

//                     $rowsToInsert[] = [
//                         'purchase_id' => $purchase->id,
//                         'product_sku' => $item['product_sku'],
//                         'quantity' => $item['quantity'],
//                         'price' => $item['price'],
//                         'discount' => $discount,
//                         'tax_rate' => $item['tax_rate'],
//                         'tax_amount' => $taxAmount,
//                         'sub_total' => $subTotal,
//                     ];
//                 }

//                 PurchaseItem::insert($rowsToInsert);

//                 $updatePayload['total'] = $grandTotal;
//                 $updatePayload['total_tax'] = $grandTax;
//                 $updatePayload['total_discount'] = $grandDiscount;
//             }

//             if (! empty($updatePayload)) {
//                 $purchase->update($updatePayload);
//             }

//             $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";
//             AuditLog::record(
//                 'UBAH',
//                 'Pembelian',
//                 "Memperbarui dokumen pembelian: {$refLabel} (Total: Rp ".number_format((float) $purchase->total, 0, ',', '.').')',
//                 'purchases',
//                 $oldData,
//                 $purchase->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status' => 'success',
//                 'message' => "Dokumen {$refLabel} berhasil diperbarui.",
//                 'data' => $purchase->fresh()->load(['contact:id,name', 'items.product:sku,name,unit']),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Gagal memperbarui dokumen pembelian: '.$e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/purchases/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus dokumen Pembelian.')) {
//             return $denied;
//         }

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with(['items', 'payments'])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             if ($purchase->payments->isNotEmpty() || (float) $purchase->paid_amount > 0) {
//                 DB::rollBack();

//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'Dokumen tidak dapat dihapus karena sudah memiliki riwayat pembayaran. Hapus pembayaran terkait terlebih dahulu di detail Tagihan Pembelian.',
//                 ], 422);
//             }

//             if (in_array($purchase->status, ['Pengiriman', 'Dibayar Sebagian', 'Tagihan', 'Selesai', 'Diretur'], true)) {
//                 DB::rollBack();

//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'Dokumen tidak dapat dihapus karena barang sudah masuk gudang. Batalkan penerimaan barang terlebih dahulu di menu Pengiriman Pembelian agar stok dan jurnal dikembalikan.',
//                 ], 422);
//             }

//             $oldData = $purchase->toArray();
//             $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";

//             PurchaseItem::where('purchase_id', $purchase->id)->delete();
//             $purchase->delete();

//             AuditLog::record(
//                 'HAPUS',
//                 'Pembelian',
//                 "Menghapus dokumen pembelian: {$refLabel}",
//                 'purchases',
//                 $oldData,
//                 null
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status' => 'success',
//                 'message' => "Dokumen {$refLabel} berhasil dihapus.",
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Gagal menghapus dokumen pembelian: '.$e->getMessage(),
//             ], 500);
//         }
//     }

//     // ==================== EDIT & BATALKAN PENERIMAAN BARANG (DELIVERY) ====================

//     // PUT /api/web/purchases/{id}/delivery
//     public function updateDelivery(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah penerimaan barang Pembelian.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'date' => 'required|date',
//             'notes' => 'nullable|string',
//         ]);

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::lockForUpdate()->findOrFail($id);
//             if ($purchase->status !== 'Pengiriman') {
//                 DB::rollBack();

//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'Hanya dokumen berstatus Diterima (Pengiriman) yang dapat diubah dari halaman ini.',
//                 ], 422);
//             }

//             $oldData = $purchase->toArray();
//             $purchase->update([
//                 'date' => $validated['date'],
//                 'notes' => $validated['notes'] ?? '',
//             ]);

//             Journal::where('reference_no', 'LIKE', 'RCV-P-%-'.$purchase->id)
//                 ->update(['date' => $validated['date']]);

//             $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";
//             AuditLog::record(
//                 'UBAH',
//                 'Pembelian',
//                 "Memperbarui penerimaan barang {$refLabel}",
//                 'purchases',
//                 $oldData,
//                 $purchase->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status' => 'success',
//                 'message' => "Data penerimaan {$refLabel} berhasil diperbarui.",
//                 'data' => $purchase->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Gagal memperbarui penerimaan barang: '.$e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/purchases/{id}/receive (Batalkan penerimaan -> rollback stok, HPP, jurnal, status kembali ke Pesanan)
//     public function cancelReceive(int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin membatalkan penerimaan barang Pembelian.')) {
//             return $denied;
//         }

//         DB::beginTransaction();
//         try {
//             $purchase = Purchase::with(['items', 'payments'])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             if ($purchase->payments->isNotEmpty() || (float) $purchase->paid_amount > 0) {
//                 DB::rollBack();

//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'Penerimaan tidak dapat dibatalkan karena sudah memiliki pembayaran. Hapus riwayat pembayaran terlebih dahulu di menu Tagihan Pembelian.',
//                 ], 422);
//             }

//             if ($purchase->status !== 'Pengiriman') {
//                 DB::rollBack();

//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'Hanya dokumen berstatus Pengiriman (Diterima) yang dapat dibatalkan penerimaannya.',
//                 ], 422);
//             }

//             $oldData = $purchase->toArray();

//             $targetWarehouseId = null;
//             if (preg_match('/Diterima dan disimpan di:\s*([^\r\n]+)/i', (string) ($purchase->notes ?? ''), $m)) {
//                 $wh = Warehouse::where('name', trim($m[1]))->first(['id']);
//                 if ($wh) {
//                     $targetWarehouseId = $wh->id;
//                 }
//             }

//             foreach ($purchase->items as $item) {
//                 $product = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
//                 $qty = (int) $item->quantity;

//                 $stockRecord = null;
//                 if ($targetWarehouseId) {
//                     $stockRecord = ProductStock::where('warehouse_id', $targetWarehouseId)
//                         ->where('product_sku', $item->product_sku)
//                         ->lockForUpdate()
//                         ->first();
//                 }

//                 if (! $stockRecord || $stockRecord->quantity < $qty) {
//                     $stockRecord = ProductStock::where('product_sku', $item->product_sku)
//                         ->where('quantity', '>=', $qty)
//                         ->orderByDesc('quantity')
//                         ->lockForUpdate()
//                         ->first();
//                 }

//                 if (! $stockRecord || $stockRecord->quantity < $qty) {
//                     DB::rollBack();
//                     $prodName = $product ? $product->name : $item->product_sku;

//                     return response()->json([
//                         'status' => 'error',
//                         'message' => "Gagal membatalkan penerimaan: Stok {$prodName} ({$item->product_sku}) di gudang tidak mencukupi (kemungkinan sebagian stok sudah keluar/terjual).",
//                     ], 422);
//                 }

//                 $globalStockBefore = (int) ProductStock::where('product_sku', $item->product_sku)->sum('quantity');
//                 $stockRecord->quantity -= $qty;
//                 $stockRecord->save();

//                 if ($product) {
//                     $bruto = $qty * (float) $item->price;
//                     $netIncomingValue = max(0, $bruto - (float) ($item->discount ?? 0));
//                     $remainingGlobal = max(0, $globalStockBefore - $qty);

//                     if ($remainingGlobal > 0) {
//                         $revertedVal = ($globalStockBefore * (float) $product->hpp) - $netIncomingValue;
//                         $product->update(['hpp' => max(0, $revertedVal / $remainingGlobal)]);
//                     }
//                 }
//             }

//             $journals = Journal::where('reference_no', 'LIKE', 'RCV-P-%-'.$purchase->id)->get(['id']);
//             foreach ($journals as $journal) {
//                 JournalEntry::where('journal_id', $journal->id)->delete();
//                 $journal->delete();
//             }

//             $cleanedNotes = trim((string) preg_replace('/\r?\n?\[Masuk Gudang\][^\r\n]*/i', '', (string) ($purchase->notes ?? '')));
//             $purchase->update([
//                 'status' => 'Pesanan',
//                 'notes' => $cleanedNotes,
//             ]);

//             $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";
//             AuditLog::record(
//                 'HAPUS',
//                 'Pembelian',
//                 "Membatalkan penerimaan barang {$refLabel} (stok gudang & jurnal penerimaan ditarik kembali, status kembali ke Pesanan)",
//                 'purchases',
//                 $oldData,
//                 $purchase->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status' => 'success',
//                 'message' => "Penerimaan {$refLabel} berhasil dibatalkan! Stok gudang & jurnal telah dikembalikan, dokumen kini dapat diedit atau dihapus di menu Pesanan Pembelian.",
//                 'data' => $purchase->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Gagal membatalkan penerimaan barang: '.$e->getMessage(),
//             ], 500);
//         }
//     }

//     // ==================== EDIT & HAPUS PEMBAYARAN TAGIHAN PEMBELIAN ====================

//     // PUT /api/web/purchases/payments/{paymentId}
//     public function updatePayment(Request $request, int $paymentId): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah pembayaran Pembelian.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'date' => 'required|date',
//             'payment_account' => 'required|exists:accounts,code',
//             'amount' => 'required|numeric|min:1',
//             'payment_type' => 'required|in:DP,Cicilan,Pelunasan',
//             'notes' => 'nullable|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $payment = PurchasePayment::lockForUpdate()->findOrFail($paymentId);
//             $purchase = Purchase::lockForUpdate()->findOrFail($payment->purchase_id);

//             $otherPaid = (float) PurchasePayment::where('purchase_id', $purchase->id)
//                 ->where('id', '!=', $payment->id)
//                 ->sum('amount');

//             $newAmount = (float) $validated['amount'];
//             if (($otherPaid + $newAmount) > ((float) $purchase->total + 1)) {
//                 DB::rollBack();
//                 $maxAllowed = max(0, (float) $purchase->total - $otherPaid);

//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'Nominal melebihi sisa hutang. Maksimal yang dapat diinput: Rp '.number_format($maxAllowed, 0, ',', '.'),
//                 ], 422);
//             }

//             $payableAccount = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);
//             $bankAccount = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);

//             if (! $payableAccount || ! $bankAccount) {
//                 DB::rollBack();

//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'Akun Hutang Usaha atau Akun Kas/Bank tidak valid.',
//                 ], 422);
//             }

//             $oldPayment = $payment->toArray();

//             $payment->update([
//                 'date' => $validated['date'],
//                 'payment_account_code' => $validated['payment_account'],
//                 'amount' => $newAmount,
//                 'payment_type' => $validated['payment_type'],
//                 'notes' => $validated['notes'] ?? null,
//             ]);

//             if (! empty($payment->reference_no)) {
//                 $journal = Journal::where('reference_no', $payment->reference_no)->first();
//                 if ($journal) {
//                     $journal->update([
//                         'date' => $validated['date'],
//                         'description' => "{$validated['payment_type']} Hutang PO #{$purchase->id} ({$bankAccount->name}) - Ref: {$payment->reference_no}",
//                     ]);
//                     JournalEntry::where('journal_id', $journal->id)->delete();
//                     JournalEntry::insert([
//                         ['journal_id' => $journal->id, 'account_code' => $payableAccount->code, 'debit' => $newAmount, 'credit' => 0],
//                         ['journal_id' => $journal->id, 'account_code' => $bankAccount->code, 'debit' => 0, 'credit' => $newAmount],
//                     ]);
//                 }
//             }

//             $totalPaidNow = min((float) $purchase->total, $otherPaid + $newAmount);
//             $isFullyPaid = ((float) $purchase->total - $totalPaidNow) <= 1;
//             $latestPay = PurchasePayment::where('purchase_id', $purchase->id)->orderByDesc('date')->orderByDesc('id')->first();

//             $purchase->update([
//                 'status' => $isFullyPaid ? 'Tagihan' : ($totalPaidNow > 0 ? 'Dibayar Sebagian' : 'Pengiriman'),
//                 'paid_amount' => $totalPaidNow,
//                 'payment_account_code' => $latestPay?->payment_account_code,
//             ]);

//             AuditLog::record(
//                 'UBAH',
//                 'Pembelian',
//                 "Memperbarui pembayaran ({$payment->reference_no}) pada ".($purchase->reference_no ?: "PO #{$purchase->id}").' menjadi Rp '.number_format($newAmount, 0, ',', '.')." via {$bankAccount->name}",
//                 'purchase_payments',
//                 $oldPayment,
//                 $payment->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status' => 'success',
//                 'message' => 'Pembayaran hutang dan jurnal kas/bank berhasil diperbarui.',
//                 'data' => $purchase->fresh()->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Gagal memperbarui pembayaran: '.$e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/purchases/payments/{paymentId}
//     public function destroyPayment(int $paymentId): JsonResponse
//     {
//         if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus pembayaran Pembelian.')) {
//             return $denied;
//         }

//         DB::beginTransaction();
//         try {
//             $payment = PurchasePayment::lockForUpdate()->findOrFail($paymentId);
//             $purchase = Purchase::lockForUpdate()->findOrFail($payment->purchase_id);
//             $oldPayment = $payment->toArray();
//             $payRef = $payment->reference_no;

//             if (! empty($payRef)) {
//                 $journals = Journal::where('reference_no', $payRef)->get(['id']);
//                 foreach ($journals as $journal) {
//                     JournalEntry::where('journal_id', $journal->id)->delete();
//                     $journal->delete();
//                 }
//             }

//             $payment->delete();

//             $remainingPaid = (float) PurchasePayment::where('purchase_id', $purchase->id)->sum('amount');
//             $latestPay = PurchasePayment::where('purchase_id', $purchase->id)->orderByDesc('date')->orderByDesc('id')->first();

//             $purchase->update([
//                 'status' => $remainingPaid > 0 ? 'Dibayar Sebagian' : 'Pengiriman',
//                 'paid_amount' => $remainingPaid,
//                 'payment_account_code' => $latestPay?->payment_account_code,
//             ]);

//             AuditLog::record(
//                 'HAPUS',
//                 'Pembelian',
//                 "Menghapus pembayaran ({$payRef}) sebesar Rp ".number_format((float) $oldPayment['amount'], 0, ',', '.').' dari '.($purchase->reference_no ?: "PO #{$purchase->id}"),
//                 'purchase_payments',
//                 $oldPayment,
//                 null
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status' => 'success',
//                 'message' => 'Pembayaran dan jurnal kas/bank terkait berhasil dihapus. Status hutang telah disesuaikan kembali.',
//                 'data' => $purchase->fresh()->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Gagal menghapus pembayaran: '.$e->getMessage(),
//             ], 500);
//         }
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
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchasePayment;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    private const MODULE_NAME = 'Pembelian';

    private const CACHE_VER_KEY = 'api_web_purchases_ver';

    // GET /api/web/purchases/approvals
    public function pendingApprovals(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Persetujuan Pembelian.', 'Persetujuan')) {
            return $denied;
        }

        $key = $this->cacheKey('approvals_v1');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $pendingDocuments = Cache::remember($key, now()->addSeconds(60), function () {
            $purchases = Purchase::with([
                'contact:id,name',
                'items:id,purchase_id,product_sku,quantity,price,discount,tax_rate,sub_total',
                'items.product:sku,name,unit',
            ])
                ->where('status', 'Menunggu Persetujuan')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get([
                    'id',
                    'date',
                    'due_date',
                    'reference_no',
                    'contact_id',
                    'total',
                    'status',
                    'notes',
                ]);

            return $purchases->map(function ($purchase) {
                return [
                    'id'               => $purchase->id,
                    'module'           => 'purchase',
                    'doc_type'         => 'Pesanan Pembelian (PO)',
                    'date'             => $purchase->date,
                    'due_date'         => $purchase->due_date,
                    'reference_no'     => $purchase->reference_no ?: "PO #{$purchase->id}",
                    'person'           => $purchase->contact->name ?? '-',
                    'amount'           => (float) $purchase->total,
                    'status'           => $purchase->status,
                    'notes'            => $purchase->notes,
                    'approve_endpoint' => "/purchases/{$purchase->id}/approve",
                    'reject_endpoint'  => "/purchases/{$purchase->id}/reject",
                    'items'            => $purchase->items->map(function ($item) {
                        return [
                            'product_sku'  => $item->product_sku,
                            'product_name' => $item->product->name ?? $item->product_sku,
                            'quantity'     => (int) $item->quantity,
                            'unit'         => $item->product->unit ?? 'Unit',
                            'price'        => (float) $item->price,
                            'discount'     => (float) ($item->discount ?? 0),
                            'sub_total'    => (float) $item->sub_total,
                        ];
                    })->values(),
                ];
            })->values();
        });

        return response()->json([
            'status' => 'success',
            'data'   => [
                'pendingDocuments' => $pendingDocuments,
                'permissions'      => $this->purchasePermissions(),
            ],
        ]);
    }

    private function purchasePermissions(): array
    {
        return [
            'can_create'  => CompanySetting::canAction('C', self::MODULE_NAME),
            'can_read'    => CompanySetting::canAction('R', self::MODULE_NAME),
            'can_update'  => CompanySetting::canAction('U', self::MODULE_NAME),
            'can_delete'  => CompanySetting::canAction('D', self::MODULE_NAME),
            'can_approve' => CompanySetting::canAction('U', 'Persetujuan'),
        ];
    }

    private function denyUnless(array|string $actions, string $message, string $module = self::MODULE_NAME): ?JsonResponse
    {
        foreach ((array) $actions as $action) {
            if (CompanySetting::canAction($action, $module)) {
                return null;
            }
        }

        return response()->json([
            'status'  => 'error',
            'message' => $message,
        ], 403);
    }

    private function cacheKey(string $suffix): string
    {
        $ver = Cache::get(self::CACHE_VER_KEY, 1);

        return "api_web_purchases_v{$ver}_{$suffix}";
    }

    private function clearRelatedCaches(): void
    {
        Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
        Cache::put('api_web_products_ver', (int) Cache::get('api_web_products_ver', 1) + 1, now()->addDays(7));
        Cache::put('api_web_inventory_ver', (int) Cache::get('api_web_inventory_ver', 1) + 1, now()->addDays(7));
        Cache::put('api_web_journals_ver', (int) Cache::get('api_web_journals_ver', 1) + 1, now()->addDays(7));
        Cache::forget('api_web_accounts_coa_v1');
        Cache::forget('api_web_approvals_v1');
        Cache::forget('api_web_dashboard_v2');
        Cache::forget('api_web_global_notifications_v2');
    }

    private function canApproveOrReject($user): bool
    {
        if (!$user) {
            return false;
        }

        return CompanySetting::canAction('U', 'Persetujuan');
    }

    /**
     * Cocokkan akun Persediaan (16%: 162 Gula, 165 Beras, 166 Minyak, 167 Susu)
     * berdasarkan nama produk agar tidak salah masuk ke Piutang Usaha (13%).
     */
    private function resolveInventoryAccountCode(?string $productName = null): ?string
    {
        $accounts = Account::where('code', 'LIKE', '16%')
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

    /**
     * Cocokkan akun Hutang Usaha (31%: 311 Gula, 312 Minyak).
     * Jika jurnal penerimaan (RCV-P) sudah ada, pakai akun Hutang Usaha yang sama agar saldo selalu klop.
     */
    private function resolvePayableAccountCode(Purchase $purchase): ?string
    {
        $existingJournal = Journal::where('reference_no', 'LIKE', 'RCV-P-%-' . $purchase->id)
            ->orderByDesc('id')
            ->first(['id']);

        if ($existingJournal) {
            $creditedAp = JournalEntry::where('journal_id', $existingJournal->id)
                ->where('credit', '>', 0)
                ->where('account_code', 'LIKE', '3%')
                ->value('account_code');

            if ($creditedAp) {
                return (string) $creditedAp;
            }
        }

        $accounts = Account::where('code', 'LIKE', '31%')
            ->where('is_header', false)
            ->orderBy('code', 'asc')
            ->get(['code', 'name']);

        if ($accounts->isEmpty()) {
            return Account::where('code', 'LIKE', '3%')
                ->where('is_header', false)
                ->orderBy('code', 'asc')
                ->value('code');
        }

        $purchase->loadMissing('items.product:sku,name');
        $combinedNames = mb_strtolower(
            $purchase->items->map(fn($it) => $it->product->name ?? $it->product_sku)->implode(' ')
        );

        foreach (['minyak', 'gula'] as $keyword) {
            if (str_contains($combinedNames, $keyword)) {
                $matched = $accounts->first(
                    fn($acc) => str_contains(mb_strtolower($acc->name), $keyword)
                );
                if ($matched) {
                    return $matched->code;
                }
            }
        }

        return $accounts->first()->code;
    }

    private function generateDocNumber(string $type, string $dateString): string
    {
        $date           = Carbon::parse($dateString);
        $month          = $date->month;
        $year           = $date->year;
        $startOfMonth   = $date->copy()->startOfMonth()->toDateString();
        $nextMonthStart = $date->copy()->addMonth()->startOfMonth()->toDateString();

        $romanMonths = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $suffix = "/{$type}/BMP/{$romanMonths[$month]}/{$year}";

        if ($type === 'PO' || $type === 'RFQ') {
            $latestDoc = Purchase::where('date', '>=', $startOfMonth)
                ->where('date', '<', $nextMonthStart)
                ->where('reference_no', 'LIKE', '%' . $suffix)
                ->orderByDesc('id')
                ->first(['reference_no']);
        } else {
            $latestDoc = Journal::where('date', '>=', $startOfMonth)
                ->where('date', '<', $nextMonthStart)
                ->where('reference_no', 'LIKE', '%' . $suffix)
                ->orderByDesc('id')
                ->first(['reference_no']);
        }

        $nextSeq = 1;
        if ($latestDoc && $latestDoc->reference_no) {
            $parts = explode('/', $latestDoc->reference_no);
            if (isset($parts[0]) && is_numeric($parts[0])) {
                $nextSeq = intval($parts[0]) + 1;
            }
        }

        return str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT) . $suffix;
    }

    // GET /api/web/purchases
    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat data Pembelian.')) {
            return $denied;
        }

        $status = (string) $request->query('status', '');
        $key    = $this->cacheKey('index_v2_' . ($status !== '' ? md5($status) : 'all'));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () use ($status) {
            $query = Purchase::with([
                'contact:id,name',
                'items:id,purchase_id,product_sku,quantity,price,discount,tax_rate,sub_total',
                'items.product:sku,name,unit',
                'paymentAccount:code,name',
            ])
                ->orderByDesc('date')
                ->orderByDesc('id');

            if ($status !== '') {
                $query->where('status', $status);
            }

            $purchases = $query->get([
                'id',
                'date',
                'due_date',
                'reference_no',
                'contact_id',
                'payment_account_code',
                'total',
                'paid_amount',
                'status',
                'notes',
            ]);

            $nextDocNumber = $this->generateDocNumber('PO', Carbon::now()->toDateString());
            $suppliers     = Contact::where('type', 'Supplier')
                ->orderBy('name', 'asc')
                ->get(['id', 'name']);

            $products = Product::query()
                ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
                ->select(
                    'products.sku',
                    'products.name',
                    'products.unit',
                    'products.buy_price',
                    DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
                )
                ->groupBy('products.sku', 'products.name', 'products.unit', 'products.buy_price')
                ->orderBy('products.name', 'asc')
                ->get();

            return [
                'purchases'     => $purchases,
                'nextDocNumber' => $nextDocNumber,
                'suppliers'     => $suppliers,
                'products'      => $products,
            ];
        });

        $payload['permissions'] = $this->purchasePermissions();

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/purchases/{id}
    public function show(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat detail Pembelian.')) {
            return $denied;
        }

        $purchase = Purchase::with([
            'contact:id,name,phone',
            'items:id,purchase_id,product_sku,quantity,price,discount,tax_rate,sub_total',
            'items.product:sku,name,unit',
            'payments:id,purchase_id,date,payment_type,payment_account_code,amount,reference_no,notes',
            'payments.paymentAccount:code,name',
        ])->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => $purchase,
        ]);
    }

    // POST /api/web/purchases
    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin membuat dokumen Pembelian.')) {
            return $denied;
        }

        $validated = $request->validate([
            'date'                => 'required|date',
            'due_date'            => 'nullable|date',
            'contact_id'          => 'required|exists:contacts,id',
            'notes'               => 'nullable|string',
            'action'              => 'nullable|in:po,quotation',
            'items'               => 'required|array|min:1',
            'items.*.product_sku' => 'required|exists:products,sku',
            'items.*.quantity'    => 'required|integer|min:1',
            'items.*.price'       => 'required|numeric|min:0',
            'items.*.discount'    => 'nullable|numeric|min:0',
            'items.*.tax_rate'    => 'required|integer|in:0,11,12',
        ]);

        DB::beginTransaction();
        try {
            $action = $validated['action'] ?? 'po';
            $prefix = ($action === 'quotation') ? 'RFQ' : 'PO';
            $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
            $refNo  = $this->generateDocNumber($prefix, $validated['date']);

            $purchase = Purchase::create([
                'date'           => $validated['date'],
                'due_date'       => $validated['due_date'] ?? $validated['date'],
                'reference_no'   => $refNo,
                'contact_id'     => $validated['contact_id'],
                'status'         => $status,
                'notes'          => $validated['notes'] ?? '',
                'total'          => 0,
                'paid_amount'    => 0,
                'total_tax'      => 0,
                'total_discount' => 0,
            ]);

            $grandTotal    = 0;
            $grandTax      = 0;
            $grandDiscount = 0;
            $rowsToInsert  = [];

            foreach ($validated['items'] as $item) {
                $bruto     = $item['quantity'] * $item['price'];
                $discount  = min($bruto, (float) ($item['discount'] ?? 0));
                $dpp       = $bruto - $discount;
                $taxAmount = $dpp * ($item['tax_rate'] / 100);
                $subTotal  = $dpp + $taxAmount;

                $grandDiscount += $discount;
                $grandTax      += $taxAmount;
                $grandTotal    += $subTotal;

                $rowsToInsert[] = [
                    'purchase_id' => $purchase->id,
                    'product_sku' => $item['product_sku'],
                    'quantity'    => $item['quantity'],
                    'price'       => $item['price'],
                    'discount'    => $discount,
                    'tax_rate'    => $item['tax_rate'],
                    'tax_amount'  => $taxAmount,
                    'sub_total'   => $subTotal,
                ];
            }

            PurchaseItem::insert($rowsToInsert);

            $purchase->update([
                'total'          => $grandTotal,
                'total_tax'      => $grandTax,
                'total_discount' => $grandDiscount,
            ]);

            $msg = ($action === 'quotation') ? 'Draf Permintaan (RFQ)' : 'Pesanan Pembelian (PO)';

            AuditLog::record(
                'TAMBAH',
                'Pembelian',
                "Membuat {$msg} baru: {$refNo} (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ')',
                'purchases',
                null,
                $purchase->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
                'data'    => $purchase->load(['contact:id,name', 'items.product:sku,name,unit']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan dokumen pembelian: ' . $e->getMessage(),
            ], 500);
        }
    }

    // POST /api/web/purchases/{id}/receive
    public function receive(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin memproses penerimaan barang Pembelian.')) {
            return $denied;
        }

        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
        ]);

        DB::beginTransaction();
        try {
            $purchase  = Purchase::with('items')->lockForUpdate()->findOrFail($id);
            $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

            if ($purchase->status !== 'Pesanan') {
                DB::rollBack();

                return response()->json(['status' => 'error', 'message' => 'Pesanan ini sudah diproses atau dibatalkan.'], 422);
            }

            $defaultInvCode = $this->resolveInventoryAccountCode();
            $payableCode    = $this->resolvePayableAccountCode($purchase);

            if (!$defaultInvCode || !$payableCode) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Akun Persediaan (16%) atau Akun Hutang Usaha (31%) belum ditemukan di CoA!',
                ], 422);
            }

            $invByAccount = [];

            foreach ($purchase->items as $item) {
                $product     = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
                $globalStock = ProductStock::where('product_sku', $item->product_sku)->sum('quantity');

                $bruto            = $item->quantity * $item->price;
                $netIncomingValue = max(0, $bruto - (float) ($item->discount ?? 0));
                $netUnitPrice     = $item->quantity > 0 ? ($netIncomingValue / $item->quantity) : $item->price;

                if ($product) {
                    $oldTotalValue = $globalStock * (float) $product->hpp;
                    $newTotalStock = $globalStock + $item->quantity;
                    $newHPP        = $newTotalStock > 0 ? ($oldTotalValue + $netIncomingValue) / $newTotalStock : 0;

                    $product->update([
                        'hpp'       => $newHPP,
                        'buy_price' => $netUnitPrice,
                    ]);
                }

                $stockRecord = ProductStock::firstOrCreate(
                    ['warehouse_id' => $warehouse->id, 'product_sku' => $item->product_sku],
                    ['quantity' => 0]
                );
                $stockRecord->quantity += $item->quantity;
                $stockRecord->save();

                $itemInvCode = $this->resolveInventoryAccountCode($product?->name) ?? $defaultInvCode;
                $invByAccount[$itemInvCode] = ($invByAccount[$itemInvCode] ?? 0) + (float) $item->sub_total;
            }

            // Pastikan total debit persediaan persis sama dengan $purchase->total
            $sumInv = array_sum($invByAccount);
            if (empty($invByAccount)) {
                $invByAccount[$defaultInvCode] = (float) $purchase->total;
            } elseif (abs($sumInv - (float) $purchase->total) > 0.001) {
                $lastInvKey = array_key_last($invByAccount);
                $invByAccount[$lastInvKey] += ((float) $purchase->total - $sumInv);
            }

            $purchase->update([
                'status' => 'Pengiriman',
                'notes'  => trim($purchase->notes . "\n[Masuk Gudang] Diterima dan disimpan di: " . $warehouse->name),
            ]);

            $journalCode = 'RCV-P-' . Carbon::now()->format('Ymd') . '-' . $purchase->id;
            $journal     = Journal::create([
                'date'         => Carbon::now(),
                'description'  => "Penerimaan Barang PO #{$purchase->id} (Gudang: {$warehouse->name})",
                'reference_no' => $journalCode,
            ]);

            $entries = [];
            foreach ($invByAccount as $accCode => $amt) {
                if ($amt > 0) {
                    $entries[] = ['journal_id' => $journal->id, 'account_code' => $accCode, 'debit' => $amt, 'credit' => 0];
                }
            }
            $entries[] = ['journal_id' => $journal->id, 'account_code' => $payableCode, 'debit' => 0, 'credit' => (float) $purchase->total];

            JournalEntry::insert($entries);

            AuditLog::record(
                'TERIMA',
                'Pembelian',
                'Menerima barang ' . ($purchase->reference_no ?: "PO #{$purchase->id}") . " ke {$warehouse->name} (Ref: {$journalCode})",
                'purchases',
                null,
                $purchase->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Barang diterima di {$warehouse->name}! Stok, HPP, dan Jurnal Hutang berhasil dicatat.",
                'data'    => $purchase,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'message' => 'Gagal memproses penerimaan: ' . $e->getMessage()], 500);
        }
    }

    // POST /api/web/purchases/{id}/bill (DP / Cicilan / Pelunasan Multi-Bank)
    public function bill(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin mencatat pembayaran tagihan Pembelian.')) {
            return $denied;
        }

        $validated = $request->validate([
            'due_date'        => 'required|date',
            'payment_account' => 'required|exists:accounts,code',
            'amount'          => 'nullable|numeric|min:1',
            'payment_type'    => 'nullable|in:DP,Cicilan,Pelunasan',
            'payment_notes'   => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $purchase = Purchase::lockForUpdate()->findOrFail($id);

            if (!in_array($purchase->status, ['Pengiriman', 'Dibayar Sebagian'], true)) {
                DB::rollBack();

                return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Pengiriman atau Dibayar Sebagian yang dapat dibayar.'], 422);
            }

            $remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount);
            if ($remaining <= 0) {
                DB::rollBack();

                return response()->json(['status' => 'error', 'message' => 'Tagihan pembelian ini sudah lunas sepenuhnya.'], 422);
            }

            $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

            if ($payAmount > ($remaining + 1)) {
                DB::rollBack();

                return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa hutang.'], 422);
            }

            $payableCode = $this->resolvePayableAccountCode($purchase);
            $bankAccount = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);

            if (!$payableCode || !$bankAccount) {
                DB::rollBack();

                return response()->json(['status' => 'error', 'message' => 'Akun Hutang Usaha (31%) atau Akun Bank tidak valid.'], 422);
            }

            $oldData     = $purchase->toArray();
            $paymentDate = Carbon::parse($validated['due_date']);
            $journalCode = $this->generateDocNumber('PI', $validated['due_date']);

            $newPaidAmount = min((float) $purchase->total, (float) $purchase->paid_amount + $payAmount);
            $isFullyPaid   = ($purchase->total - $newPaidAmount) <= 1;
            $paymentType   = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($purchase->paid_amount == 0 ? 'DP' : 'Cicilan'));

            PurchasePayment::create([
                'purchase_id'          => $purchase->id,
                'date'                 => $validated['due_date'],
                'payment_account_code' => $validated['payment_account'],
                'amount'               => $payAmount,
                'payment_type'         => $paymentType,
                'reference_no'         => $journalCode,
                'notes'                => $validated['payment_notes'] ?? null,
            ]);

            $noteTag = $isFullyPaid
                ? "Lunas tgl {$paymentDate->format('d/m/Y')}"
                : "{$paymentType} Rp " . number_format($payAmount, 0, ',', '.') . " tgl {$paymentDate->format('d/m/Y')}";

            $purchase->update([
                'status'               => $isFullyPaid ? 'Tagihan' : 'Dibayar Sebagian',
                'paid_amount'          => $newPaidAmount,
                'due_date'             => $isFullyPaid ? $validated['due_date'] : $purchase->due_date,
                'payment_account_code' => $validated['payment_account'],
                'notes'                => trim($purchase->notes . "\n[{$noteTag} | {$bankAccount->name}] Ref: {$journalCode}"),
            ]);

            $journal = Journal::create([
                'date'         => $validated['due_date'],
                'description'  => "{$paymentType} Hutang PO #{$purchase->id} ({$bankAccount->name}) - Ref: {$journalCode}",
                'reference_no' => $journalCode,
            ]);

            JournalEntry::insert([
                ['journal_id' => $journal->id, 'account_code' => $payableCode, 'debit' => $payAmount, 'credit' => 0],
                ['journal_id' => $journal->id, 'account_code' => $bankAccount->code, 'debit' => 0, 'credit' => $payAmount],
            ]);

            AuditLog::record(
                'BAYAR',
                'Pembelian',
                "Mencatat {$paymentType} Rp " . number_format($payAmount, 0, ',', '.') . ' untuk ' . ($purchase->reference_no ?: "PO #{$purchase->id}") . " via {$bankAccount->name} (Ref: {$journalCode})",
                'purchases',
                $oldData,
                $purchase->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            $statusMsg = $isFullyPaid
                ? "Tagihan Pembelian LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
                : "{$paymentType} sebesar Rp " . number_format($payAmount, 0, ',', '.') . " dari {$bankAccount->name} berhasil dicatat!";

            return response()->json([
                'status'  => 'success',
                'message' => $statusMsg,
                'data'    => $purchase->load('payments.paymentAccount:code,name'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran hutang: ' . $e->getMessage()], 500);
        }
    }

    // GET /api/web/purchases/deliveries
    public function showDeliveries(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Penerimaan Pembelian.')) {
            return $denied;
        }

        $key = $this->cacheKey('deliveries');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $cols = ['id', 'date', 'reference_no', 'contact_id', 'total', 'notes'];

            $deliveries = Purchase::with([
                'contact:id,name',
                'items:id,purchase_id,product_sku,quantity,price,sub_total',
                'items.product:sku,name,unit',
            ])
                ->where('status', 'Pengiriman')
                ->orderByDesc('date')
                ->get($cols);

            $pendingOrders = Purchase::with([
                'contact:id,name',
                'items:id,purchase_id,product_sku,quantity,price,sub_total',
                'items.product:sku,name,unit',
            ])
                ->where('status', 'Pesanan')
                ->orderByDesc('date')
                ->get($cols);

            $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);

            return [
                'deliveries'    => $deliveries,
                'pendingOrders' => $pendingOrders,
                'warehouses'    => $warehouses,
            ];
        });

        $payload['permissions'] = $this->purchasePermissions();

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/purchases/bills
    public function showBills(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Tagihan Pembelian.')) {
            return $denied;
        }

        $key = $this->cacheKey('bills_v2');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $cols = [
                'id',
                'reference_no',
                'contact_id',
                'due_date',
                'total',
                'paid_amount',
                'status',
                'payment_account_code',
                'notes',
            ];

            $relations = [
                'contact:id,name',
                'paymentAccount:code,name',
                'items:id,purchase_id,product_sku,quantity,price,discount,sub_total',
                'items.product:sku,name,unit',
                'payments:id,purchase_id,date,payment_type,payment_account_code,amount,reference_no,notes',
                'payments.paymentAccount:code,name',
            ];

            $bills = Purchase::with($relations)
                ->where('status', 'Tagihan')
                ->orderByDesc('due_date')
                ->get($cols);

            $readyDeliveries = Purchase::with($relations)
                ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
                ->orderBy('due_date', 'asc')
                ->get($cols);

            $banks = Account::where(function ($query) {
                $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
            })
                ->where('is_header', false)
                ->orderBy('code', 'asc')
                ->get(['code', 'name']);

            return [
                'bills'           => $bills,
                'readyDeliveries' => $readyDeliveries,
                'banks'           => $banks,
            ];
        });

        $payload['permissions'] = $this->purchasePermissions();

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/purchases/overview
    public function overview(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Overview Pembelian.')) {
            return $denied;
        }

        $key = $this->cacheKey('overview');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $purchases = Purchase::with('contact:id,name')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get(['id', 'date', 'reference_no', 'notes', 'contact_id']);

            $topProducts = PurchaseItem::select(
                'product_sku',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(sub_total) as total_revenue')
            )
                ->groupBy('product_sku')
                ->orderByDesc('total_qty')
                ->limit(5)
                ->with('product:sku,name')
                ->get();

            $predictions = null;
            if ($topProducts->isNotEmpty()) {
                $now            = Carbon::now();
                $topProductSku  = $topProducts->first()->product_sku;
                $sixMonthsStart = $now->copy()->subMonths(5)->startOfMonth()->toDateString();
                $nextMonthStart = $now->copy()->addMonth()->startOfMonth()->toDateString();

                $monthlyQtyMap = PurchaseItem::join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
                    ->where('purchase_items.product_sku', $topProductSku)
                    ->where('purchases.date', '>=', $sixMonthsStart)
                    ->where('purchases.date', '<', $nextMonthStart)
                    ->select(
                        DB::raw("DATE_FORMAT(purchases.date, '%Y-%m') as ym"),
                        DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as qty')
                    )
                    ->groupBy('ym')
                    ->pluck('qty', 'ym');

                $historicalData = [];
                for ($i = 5; $i >= 0; $i--) {
                    $date             = $now->copy()->subMonths($i);
                    $ymKey            = $date->format('Y-m');
                    $historicalData[] = [
                        'month' => $date->translatedFormat('M Y'),
                        'qty'   => (int) ($monthlyQtyMap[$ymKey] ?? 0),
                    ];
                }

                $n     = count($historicalData);
                $sumX  = 0;
                $sumY  = 0;
                $sumXY = 0;
                $sumX2 = 0;
                foreach ($historicalData as $i => $data) {
                    $x      = $i + 1;
                    $y      = $data['qty'];
                    $sumX  += $x;
                    $sumY  += $y;
                    $sumXY += ($x * $y);
                    $sumX2 += ($x * $x);
                }

                $denominator     = ($n * $sumX2) - ($sumX * $sumX);
                $b               = $denominator != 0 ? (($n * $sumXY) - ($sumX * $sumY)) / $denominator : 0;
                $a               = ($sumY - ($b * $sumX)) / $n;
                $predictionValue = max(0, round($a + ($b * ($n + 1))));

                $predictions = [
                    'product'               => $topProducts->first()->product->name ?? $topProductSku,
                    'history'               => $historicalData,
                    'next_month_prediction' => $predictionValue,
                    'trend'                 => $b > 0 ? 'Meningkat Tajam 📈' : ($b < 0 ? 'Menurun 📉' : 'Cenderung Stabil ➖'),
                ];
            }

            return [
                'purchases'   => $purchases,
                'topProducts' => $topProducts,
                'predictions' => $predictions,
            ];
        });

        $payload['permissions'] = $this->purchasePermissions();

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // POST /api/web/purchases/{id}/approve
    public function approve(Request $request, int $id): JsonResponse
    {
        $purchase = Purchase::findOrFail($id);
        $user     = $request->user();

        if (!$this->canApproveOrReject($user)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses Ditolak! Role Anda tidak memiliki izin Persetujuan (U) untuk menyetujui dokumen ini.',
            ], 403);
        }

        if ($purchase->status !== 'Menunggu Persetujuan') {
            return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
        }

        $oldData  = $purchase->toArray();
        $approver = $user->full_name ?: $user->name;

        $purchase->update([
            'status' => 'Pesanan',
            'notes'  => trim($purchase->notes . "\n[DISETUJUI] Oleh: {$approver} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
        ]);

        AuditLog::record(
            'APPROVE',
            'Pembelian',
            'Menyetujui Pesanan Pembelian: ' . ($purchase->reference_no ?: "PO #{$purchase->id}"),
            'purchases',
            $oldData,
            $purchase->toArray()
        );

        $this->clearRelatedCaches();

        return response()->json(['status' => 'success', 'message' => 'Pesanan Pembelian (PO) berhasil DISETUJUI.', 'data' => $purchase]);
    }

    // POST /api/web/purchases/{id}/reject
    public function reject(Request $request, int $id): JsonResponse
    {
        $purchase = Purchase::findOrFail($id);
        $user     = $request->user();

        if (!$this->canApproveOrReject($user)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses Ditolak! Role Anda tidak memiliki izin Persetujuan (U) untuk menolak dokumen ini.',
            ], 403);
        }

        if ($purchase->status !== 'Menunggu Persetujuan') {
            return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Menunggu Persetujuan yang dapat ditolak.'], 422);
        }

        $oldData  = $purchase->toArray();
        $rejecter = $user->full_name ?: $user->name;

        $purchase->update([
            'status' => 'Ditolak',
            'notes'  => trim($purchase->notes . "\n[DITOLAK] Oleh: {$rejecter} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
        ]);

        AuditLog::record(
            'TOLAK',
            'Pembelian',
            'Menolak Pesanan Pembelian: ' . ($purchase->reference_no ?: "PO #{$purchase->id}"),
            'purchases',
            $oldData,
            $purchase->toArray()
        );

        $this->clearRelatedCaches();

        return response()->json(['status' => 'success', 'message' => 'Pesanan Pembelian (PO) telah DITOLAK secara permanen.', 'data' => $purchase]);
    }

    // POST /api/web/purchases/{id}/return
    public function processReturn(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin memproses retur Pembelian.')) {
            return $denied;
        }

        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'reason'       => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $purchase = Purchase::with('items')->lockForUpdate()->findOrFail($id);

            if (!in_array($purchase->status, ['Pengiriman', 'Tagihan', 'Selesai', 'Dibayar Sebagian'], true)) {
                DB::rollBack();

                return response()->json(['status' => 'error', 'message' => 'Hanya pesanan yang sudah diterima di gudang yang dapat diretur.'], 422);
            }

            $apCode         = $this->resolvePayableAccountCode($purchase);
            $defaultInvCode = $this->resolveInventoryAccountCode();

            if (!$apCode || !$defaultInvCode) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Akun Persediaan (16%) atau Akun Hutang Usaha (31%) belum ditemukan di CoA!',
                ], 422);
            }

            $invByAccount = [];

            foreach ($purchase->items as $item) {
                $stock = ProductStock::where('warehouse_id', $validated['warehouse_id'])
                    ->where('product_sku', $item->product_sku)
                    ->lockForUpdate()
                    ->first();

                if (!$stock || $stock->quantity < $item->quantity) {
                    DB::rollBack();

                    return response()->json(['status' => 'error', 'message' => 'Stok di gudang pilihan tidak mencukupi untuk diretur.'], 422);
                }

                $stock->quantity -= $item->quantity;
                $stock->save();

                $prodName    = Product::withTrashed()->where('sku', $item->product_sku)->value('name');
                $itemInvCode = $this->resolveInventoryAccountCode($prodName) ?? $defaultInvCode;
                $invByAccount[$itemInvCode] = ($invByAccount[$itemInvCode] ?? 0) + (float) $item->sub_total;
            }

            $sumInv = array_sum($invByAccount);
            if (empty($invByAccount)) {
                $invByAccount[$defaultInvCode] = (float) $purchase->total;
            } elseif (abs($sumInv - (float) $purchase->total) > 0.001) {
                $lastInvKey = array_key_last($invByAccount);
                $invByAccount[$lastInvKey] += ((float) $purchase->total - $sumInv);
            }

            $now     = Carbon::now();
            $retCode = $this->generateDocNumber('RET', $now->toDateString());

            $j1 = Journal::create([
                'date'         => $now,
                'description'  => "Retur Pembelian (Debit Note) PO #{$purchase->id} - {$validated['reason']}",
                'reference_no' => $retCode,
            ]);

            $entries = [
                ['journal_id' => $j1->id, 'account_code' => $apCode, 'debit' => (float) $purchase->total, 'credit' => 0],
            ];
            foreach ($invByAccount as $accCode => $amt) {
                if ($amt > 0) {
                    $entries[] = ['journal_id' => $j1->id, 'account_code' => $accCode, 'debit' => 0, 'credit' => $amt];
                }
            }

            JournalEntry::insert($entries);

            $purchase->update([
                'status' => 'Diretur',
                'notes'  => trim($purchase->notes . "\n[RETUR] {$validated['reason']} (Surat Jalan Retur: {$retCode})"),
            ]);

            AuditLog::record('MENGEMBALIKAN', 'Pembelian', 'Memproses Retur Pembelian (Debit Note) untuk PO #' . $purchase->id);

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json(['status' => 'success', 'message' => 'Retur Pembelian (Debit Note) berhasil diproses!', 'data' => $purchase]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: ' . $e->getMessage()], 500);
        }
    }

    // GET /api/web/purchases/aging
    public function payableAging(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Umur Hutang (AP).')) {
            return $denied;
        }

        $key = $this->cacheKey('aging');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $unpaidPurchases = Purchase::with([
                'contact:id,name,phone',
                'items:id,purchase_id,product_sku,quantity',
                'items.product:sku,name,unit',
            ])
                ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
                ->orderBy('due_date', 'asc')
                ->get(['id', 'reference_no', 'contact_id', 'due_date', 'total', 'paid_amount']);

            $now       = Carbon::now()->startOfDay();
            $agingData = [
                'belum_jatuh_tempo' => 0,
                '1_30_hari'         => 0,
                '31_60_hari'        => 0,
                '61_90_hari'        => 0,
                'lebih_90_hari'     => 0,
            ];
            $details = [];

            foreach ($unpaidPurchases as $purchase) {
                $remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount);
                if ($remaining <= 0) {
                    continue;
                }

                $dueDate     = Carbon::parse($purchase->due_date)->startOfDay();
                $diff        = $dueDate->diffInDays($now, false);
                $daysOverdue = 0;

                if ($diff <= 0) {
                    $category                        = 'belum_jatuh_tempo';
                    $agingData['belum_jatuh_tempo'] += $remaining;
                } else {
                    $daysOverdue = intval($diff);
                    if ($daysOverdue <= 30) {
                        $category                = '1_30_hari';
                        $agingData['1_30_hari'] += $remaining;
                    } elseif ($daysOverdue <= 60) {
                        $category                 = '31_60_hari';
                        $agingData['31_60_hari'] += $remaining;
                    } elseif ($daysOverdue <= 90) {
                        $category                 = '61_90_hari';
                        $agingData['61_90_hari'] += $remaining;
                    } else {
                        $category                    = 'lebih_90_hari';
                        $agingData['lebih_90_hari'] += $remaining;
                    }
                }

                $details[] = [
                    'id'           => $purchase->id,
                    'reference_no' => $purchase->reference_no ?: 'PO #' . $purchase->id,
                    'supplier'     => $purchase->contact->name ?? '-',
                    'phone'        => $purchase->contact->phone ?? '',
                    'due_date'     => $purchase->due_date,
                    'total'        => $remaining,
                    'category'     => $category,
                    'days_overdue' => $daysOverdue,
                    'items'        => $purchase->items,
                ];
            }

            return [
                'agingData'   => $agingData,
                'details'     => $details,
                'totalHutang' => array_sum($agingData),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // POST /api/web/purchases/{id}/convert
    public function convertToPo(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengonversi RFQ menjadi PO.')) {
            return $denied;
        }

        $purchase = Purchase::findOrFail($id);

        if ($purchase->status !== 'Penawaran') {
            return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran (RFQ) yang dapat diubah ke PO.'], 422);
        }

        $oldData = $purchase->toArray();
        $refNo   = $this->generateDocNumber('PO', Carbon::now()->toDateString());
        $purchase->update([
            'status'       => 'Menunggu Persetujuan',
            'reference_no' => $refNo,
            'notes'        => trim($purchase->notes . "\n[Sistem] Harga disepakati Supplier. Diubah dari Draf RFQ ke PO pada " . Carbon::now()->format('d/m/Y')),
        ]);

        AuditLog::record(
            'UBAH',
            'Pembelian',
            "Mengonversi Draf RFQ menjadi PO: {$refNo}",
            'purchases',
            $oldData,
            $purchase->toArray()
        );

        $this->clearRelatedCaches();

        return response()->json([
            'status'  => 'success',
            'message' => 'Penawaran disepakati! Draf berhasil diubah menjadi Pesanan Pembelian resmi (Menunggu Persetujuan).',
            'data'    => $purchase,
        ]);
    }

    // ==================== EDIT & HAPUS PESANAN PEMBELIAN (PO / RFQ / TAGIHAN) ====================

    // PUT /api/web/purchases/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah dokumen Pembelian.')) {
            return $denied;
        }

        $validated = $request->validate([
            'date'                => 'sometimes|required|date',
            'due_date'            => 'nullable|date',
            'contact_id'          => 'sometimes|required|exists:contacts,id',
            'notes'               => 'nullable|string',
            'items'               => 'sometimes|required|array|min:1',
            'items.*.product_sku' => 'required_with:items|exists:products,sku',
            'items.*.quantity'    => 'required_with:items|integer|min:1',
            'items.*.price'       => 'required_with:items|numeric|min:0',
            'items.*.discount'    => 'nullable|numeric|min:0',
            'items.*.tax_rate'    => 'required_with:items|integer|in:0,11,12',
        ]);

        DB::beginTransaction();
        try {
            $purchase = Purchase::with(['items', 'payments'])
                ->lockForUpdate()
                ->findOrFail($id);

            $oldData       = $purchase->toArray();
            $isReceived    = in_array($purchase->status, ['Pengiriman', 'Dibayar Sebagian', 'Tagihan', 'Selesai', 'Diretur'], true);
            $hasPayments   = $purchase->payments->isNotEmpty() || (float) $purchase->paid_amount > 0;
            $isEditingCore = array_key_exists('items', $validated)
                || (isset($validated['contact_id']) && (int) $validated['contact_id'] !== (int) $purchase->contact_id);

            if ($isEditingCore && ($isReceived || $hasPayments)) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Item atau supplier tidak dapat diubah karena barang sudah diterima di gudang / sudah ada pembayaran. Batalkan penerimaan barang terlebih dahulu di menu Pengiriman Pembelian.',
                ], 422);
            }

            $updatePayload = [];
            if (array_key_exists('date', $validated)) {
                $updatePayload['date'] = $validated['date'];
            }
            if (array_key_exists('due_date', $validated)) {
                $updatePayload['due_date'] = $validated['due_date'];
            }
            if (array_key_exists('contact_id', $validated)) {
                $updatePayload['contact_id'] = $validated['contact_id'];
            }
            if (array_key_exists('notes', $validated)) {
                $updatePayload['notes'] = $validated['notes'] ?? '';
            }

            if (array_key_exists('items', $validated)) {
                PurchaseItem::where('purchase_id', $purchase->id)->delete();

                $grandTotal    = 0;
                $grandTax      = 0;
                $grandDiscount = 0;
                $rowsToInsert  = [];

                foreach ($validated['items'] as $item) {
                    $bruto     = $item['quantity'] * $item['price'];
                    $discount  = min($bruto, (float) ($item['discount'] ?? 0));
                    $dpp       = $bruto - $discount;
                    $taxAmount = $dpp * ($item['tax_rate'] / 100);
                    $subTotal  = $dpp + $taxAmount;

                    $grandDiscount += $discount;
                    $grandTax      += $taxAmount;
                    $grandTotal    += $subTotal;

                    $rowsToInsert[] = [
                        'purchase_id' => $purchase->id,
                        'product_sku' => $item['product_sku'],
                        'quantity'    => $item['quantity'],
                        'price'       => $item['price'],
                        'discount'    => $discount,
                        'tax_rate'    => $item['tax_rate'],
                        'tax_amount'  => $taxAmount,
                        'sub_total'   => $subTotal,
                    ];
                }

                PurchaseItem::insert($rowsToInsert);

                $updatePayload['total']          = $grandTotal;
                $updatePayload['total_tax']      = $grandTax;
                $updatePayload['total_discount'] = $grandDiscount;
            }

            if (!empty($updatePayload)) {
                $purchase->update($updatePayload);
            }

            $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";
            AuditLog::record(
                'UBAH',
                'Pembelian',
                "Memperbarui dokumen pembelian: {$refLabel} (Total: Rp " . number_format((float) $purchase->total, 0, ',', '.') . ')',
                'purchases',
                $oldData,
                $purchase->fresh()->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Dokumen {$refLabel} berhasil diperbarui.",
                'data'    => $purchase->fresh()->load(['contact:id,name', 'items.product:sku,name,unit']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui dokumen pembelian: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/purchases/{id}
    public function destroy(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus dokumen Pembelian.')) {
            return $denied;
        }

        DB::beginTransaction();
        try {
            $purchase = Purchase::with(['items', 'payments'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($purchase->payments->isNotEmpty() || (float) $purchase->paid_amount > 0) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Dokumen tidak dapat dihapus karena sudah memiliki riwayat pembayaran. Hapus pembayaran terkait terlebih dahulu di detail Tagihan Pembelian.',
                ], 422);
            }

            if (in_array($purchase->status, ['Pengiriman', 'Dibayar Sebagian', 'Tagihan', 'Selesai', 'Diretur'], true)) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Dokumen tidak dapat dihapus karena barang sudah masuk gudang. Batalkan penerimaan barang terlebih dahulu di menu Pengiriman Pembelian agar stok dan jurnal dikembalikan.',
                ], 422);
            }

            $oldData  = $purchase->toArray();
            $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";

            PurchaseItem::where('purchase_id', $purchase->id)->delete();
            $purchase->delete();

            AuditLog::record(
                'HAPUS',
                'Pembelian',
                "Menghapus dokumen pembelian: {$refLabel}",
                'purchases',
                $oldData,
                null
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Dokumen {$refLabel} berhasil dihapus.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus dokumen pembelian: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ==================== EDIT & BATALKAN PENERIMAAN BARANG (DELIVERY) ====================

    // PUT /api/web/purchases/{id}/delivery
    public function updateDelivery(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah penerimaan barang Pembelian.')) {
            return $denied;
        }

        $validated = $request->validate([
            'date'  => 'required|date',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $purchase = Purchase::lockForUpdate()->findOrFail($id);
            if ($purchase->status !== 'Pengiriman') {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Hanya dokumen berstatus Diterima (Pengiriman) yang dapat diubah dari halaman ini.',
                ], 422);
            }

            $oldData = $purchase->toArray();
            $purchase->update([
                'date'  => $validated['date'],
                'notes' => $validated['notes'] ?? '',
            ]);

            Journal::where('reference_no', 'LIKE', 'RCV-P-%-' . $purchase->id)
                ->update(['date' => $validated['date']]);

            $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";
            AuditLog::record(
                'UBAH',
                'Pembelian',
                "Memperbarui penerimaan barang {$refLabel}",
                'purchases',
                $oldData,
                $purchase->fresh()->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Data penerimaan {$refLabel} berhasil diperbarui.",
                'data'    => $purchase->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui penerimaan barang: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/purchases/{id}/receive (Batalkan penerimaan -> rollback stok, HPP, jurnal, status kembali ke Pesanan)
    public function cancelReceive(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin membatalkan penerimaan barang Pembelian.')) {
            return $denied;
        }

        DB::beginTransaction();
        try {
            $purchase = Purchase::with(['items', 'payments'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($purchase->payments->isNotEmpty() || (float) $purchase->paid_amount > 0) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Penerimaan tidak dapat dibatalkan karena sudah memiliki pembayaran. Hapus riwayat pembayaran terlebih dahulu di menu Tagihan Pembelian.',
                ], 422);
            }

            if ($purchase->status !== 'Pengiriman') {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Hanya dokumen berstatus Pengiriman (Diterima) yang dapat dibatalkan penerimaannya.',
                ], 422);
            }

            $oldData = $purchase->toArray();

            $targetWarehouseId = null;
            if (preg_match('/Diterima dan disimpan di:\s*([^\r\n]+)/i', (string) ($purchase->notes ?? ''), $m)) {
                $wh = Warehouse::where('name', trim($m[1]))->first(['id']);
                if ($wh) {
                    $targetWarehouseId = $wh->id;
                }
            }

            foreach ($purchase->items as $item) {
                $product = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
                $qty     = (int) $item->quantity;

                $stockRecord = null;
                if ($targetWarehouseId) {
                    $stockRecord = ProductStock::where('warehouse_id', $targetWarehouseId)
                        ->where('product_sku', $item->product_sku)
                        ->lockForUpdate()
                        ->first();
                }

                if (!$stockRecord || $stockRecord->quantity < $qty) {
                    $stockRecord = ProductStock::where('product_sku', $item->product_sku)
                        ->where('quantity', '>=', $qty)
                        ->orderByDesc('quantity')
                        ->lockForUpdate()
                        ->first();
                }

                if (!$stockRecord || $stockRecord->quantity < $qty) {
                    DB::rollBack();
                    $prodName = $product ? $product->name : $item->product_sku;

                    return response()->json([
                        'status'  => 'error',
                        'message' => "Gagal membatalkan penerimaan: Stok {$prodName} ({$item->product_sku}) di gudang tidak mencukupi (kemungkinan sebagian stok sudah keluar/terjual).",
                    ], 422);
                }

                $globalStockBefore       = (int) ProductStock::where('product_sku', $item->product_sku)->sum('quantity');
                $stockRecord->quantity  -= $qty;
                $stockRecord->save();

                if ($product) {
                    $bruto            = $qty * (float) $item->price;
                    $netIncomingValue = max(0, $bruto - (float) ($item->discount ?? 0));
                    $remainingGlobal  = max(0, $globalStockBefore - $qty);

                    if ($remainingGlobal > 0) {
                        $revertedVal = ($globalStockBefore * (float) $product->hpp) - $netIncomingValue;
                        $product->update(['hpp' => max(0, $revertedVal / $remainingGlobal)]);
                    }
                }
            }

            $journals = Journal::where('reference_no', 'LIKE', 'RCV-P-%-' . $purchase->id)->get(['id']);
            foreach ($journals as $journal) {
                JournalEntry::where('journal_id', $journal->id)->delete();
                $journal->delete();
            }

            $cleanedNotes = trim((string) preg_replace('/\r?\n?\[Masuk Gudang\][^\r\n]*/i', '', (string) ($purchase->notes ?? '')));
            $purchase->update([
                'status' => 'Pesanan',
                'notes'  => $cleanedNotes,
            ]);

            $refLabel = $purchase->reference_no ?: "PO #{$purchase->id}";
            AuditLog::record(
                'HAPUS',
                'Pembelian',
                "Membatalkan penerimaan barang {$refLabel} (stok gudang & jurnal penerimaan ditarik kembali, status kembali ke Pesanan)",
                'purchases',
                $oldData,
                $purchase->fresh()->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Penerimaan {$refLabel} berhasil dibatalkan! Stok gudang & jurnal telah dikembalikan, dokumen kini dapat diedit atau dihapus di menu Pesanan Pembelian.",
                'data'    => $purchase->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal membatalkan penerimaan barang: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ==================== EDIT & HAPUS PEMBAYARAN TAGIHAN PEMBELIAN ====================

    // PUT /api/web/purchases/payments/{paymentId}
    public function updatePayment(Request $request, int $paymentId): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah pembayaran Pembelian.')) {
            return $denied;
        }

        $validated = $request->validate([
            'date'            => 'required|date',
            'payment_account' => 'required|exists:accounts,code',
            'amount'          => 'required|numeric|min:1',
            'payment_type'    => 'required|in:DP,Cicilan,Pelunasan',
            'notes'           => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $payment  = PurchasePayment::lockForUpdate()->findOrFail($paymentId);
            $purchase = Purchase::lockForUpdate()->findOrFail($payment->purchase_id);

            $otherPaid = (float) PurchasePayment::where('purchase_id', $purchase->id)
                ->where('id', '!=', $payment->id)
                ->sum('amount');

            $newAmount = (float) $validated['amount'];
            if (($otherPaid + $newAmount) > ((float) $purchase->total + 1)) {
                DB::rollBack();
                $maxAllowed = max(0, (float) $purchase->total - $otherPaid);

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Nominal melebihi sisa hutang. Maksimal yang dapat diinput: Rp ' . number_format($maxAllowed, 0, ',', '.'),
                ], 422);
            }

            $payableCode = $this->resolvePayableAccountCode($purchase);
            $bankAccount = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);

            if (!$payableCode || !$bankAccount) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Akun Hutang Usaha (31%) atau Akun Kas/Bank tidak valid.',
                ], 422);
            }

            $oldPayment = $payment->toArray();

            $payment->update([
                'date'                 => $validated['date'],
                'payment_account_code' => $validated['payment_account'],
                'amount'               => $newAmount,
                'payment_type'         => $validated['payment_type'],
                'notes'                => $validated['notes'] ?? null,
            ]);

            if (!empty($payment->reference_no)) {
                $journal = Journal::where('reference_no', $payment->reference_no)->first();
                if ($journal) {
                    $journal->update([
                        'date'        => $validated['date'],
                        'description' => "{$validated['payment_type']} Hutang PO #{$purchase->id} ({$bankAccount->name}) - Ref: {$payment->reference_no}",
                    ]);
                    JournalEntry::where('journal_id', $journal->id)->delete();
                    JournalEntry::insert([
                        ['journal_id' => $journal->id, 'account_code' => $payableCode, 'debit' => $newAmount, 'credit' => 0],
                        ['journal_id' => $journal->id, 'account_code' => $bankAccount->code, 'debit' => 0, 'credit' => $newAmount],
                    ]);
                }
            }

            $totalPaidNow = min((float) $purchase->total, $otherPaid + $newAmount);
            $isFullyPaid  = ((float) $purchase->total - $totalPaidNow) <= 1;
            $latestPay    = PurchasePayment::where('purchase_id', $purchase->id)->orderByDesc('date')->orderByDesc('id')->first();

            $purchase->update([
                'status'               => $isFullyPaid ? 'Tagihan' : ($totalPaidNow > 0 ? 'Dibayar Sebagian' : 'Pengiriman'),
                'paid_amount'          => $totalPaidNow,
                'payment_account_code' => $latestPay?->payment_account_code,
            ]);

            AuditLog::record(
                'UBAH',
                'Pembelian',
                "Memperbarui pembayaran ({$payment->reference_no}) pada " . ($purchase->reference_no ?: "PO #{$purchase->id}") . ' menjadi Rp ' . number_format($newAmount, 0, ',', '.') . " via {$bankAccount->name}",
                'purchase_payments',
                $oldPayment,
                $payment->fresh()->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Pembayaran hutang dan jurnal kas/bank berhasil diperbarui.',
                'data'    => $purchase->fresh()->load('payments.paymentAccount:code,name'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui pembayaran: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/purchases/payments/{paymentId}
    public function destroyPayment(int $paymentId): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus pembayaran Pembelian.')) {
            return $denied;
        }

        DB::beginTransaction();
        try {
            $payment    = PurchasePayment::lockForUpdate()->findOrFail($paymentId);
            $purchase   = Purchase::lockForUpdate()->findOrFail($payment->purchase_id);
            $oldPayment = $payment->toArray();
            $payRef     = $payment->reference_no;

            if (!empty($payRef)) {
                $journals = Journal::where('reference_no', $payRef)->get(['id']);
                foreach ($journals as $journal) {
                    JournalEntry::where('journal_id', $journal->id)->delete();
                    $journal->delete();
                }
            }

            $payment->delete();

            $remainingPaid = (float) PurchasePayment::where('purchase_id', $purchase->id)->sum('amount');
            $latestPay     = PurchasePayment::where('purchase_id', $purchase->id)->orderByDesc('date')->orderByDesc('id')->first();

            $purchase->update([
                'status'               => $remainingPaid > 0 ? 'Dibayar Sebagian' : 'Pengiriman',
                'paid_amount'          => $remainingPaid,
                'payment_account_code' => $latestPay?->payment_account_code,
            ]);

            AuditLog::record(
                'HAPUS',
                'Pembelian',
                "Menghapus pembayaran ({$payRef}) sebesar Rp " . number_format((float) $oldPayment['amount'], 0, ',', '.') . ' dari ' . ($purchase->reference_no ?: "PO #{$purchase->id}"),
                'purchase_payments',
                $oldPayment,
                null
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Pembayaran dan jurnal kas/bank terkait berhasil dihapus. Status hutang telah disesuaikan kembali.',
                'data'    => $purchase->fresh()->load('payments.paymentAccount:code,name'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus pembayaran: ' . $e->getMessage(),
            ], 500);
        }
    }
}
