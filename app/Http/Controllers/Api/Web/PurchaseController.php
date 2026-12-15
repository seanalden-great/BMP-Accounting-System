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

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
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
    private const CACHE_VER_KEY = 'api_web_purchases_ver';

    private function cacheKey(string $suffix): string
    {
        $ver = Cache::get(self::CACHE_VER_KEY, 1);
        return "api_web_purchases_v{$ver}_{$suffix}";
    }

    private function clearRelatedCaches(): void
    {
        // Naikkan versi cache agar seluruh sub-halaman pembelian (termasuk filter status) langsung segar
        Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
        Cache::forget('api_web_approvals_v1');
        Cache::forget('api_web_dashboard_v2');
        Cache::forget('api_web_global_notifications_v2');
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
        $status = (string) $request->query('status', '');
        $key    = $this->cacheKey('index_' . ($status !== '' ? md5($status) : 'all'));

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
            ]);

            $nextDocNumber = $this->generateDocNumber('PO', Carbon::now()->toDateString());
            $suppliers     = Contact::where('type', 'Supplier')
                ->orderBy('name', 'asc')
                ->get(['id', 'name']);

            // 1 query LEFT JOIN untuk daftar produk + total stok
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

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/purchases/{id}
    public function show(int $id): JsonResponse
    {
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

            DB::commit();
            $this->clearRelatedCaches();

            $msg = ($action === 'quotation') ? 'Draf Permintaan (RFQ)' : 'Pesanan Pembelian (PO)';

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
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
        ]);

        DB::beginTransaction();
        try {
            $purchase  = Purchase::with('items')->findOrFail($id);
            $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

            if ($purchase->status !== 'Pesanan') {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Pesanan ini sudah diproses atau dibatalkan.'], 422);
            }

            foreach ($purchase->items as $item) {
                $product     = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
                $globalStock = ProductStock::where('product_sku', $item->product_sku)->sum('quantity');

                $bruto            = $item->quantity * $item->price;
                $netIncomingValue = max(0, $bruto - (float) ($item->discount ?? 0));
                $netUnitPrice     = $item->quantity > 0 ? ($netIncomingValue / $item->quantity) : $item->price;

                $oldTotalValue = $globalStock * $product->hpp;
                $newTotalStock = $globalStock + $item->quantity;
                $newHPP        = $newTotalStock > 0 ? ($oldTotalValue + $netIncomingValue) / $newTotalStock : 0;

                $product->update([
                    'hpp'       => $newHPP,
                    'buy_price' => $netUnitPrice,
                ]);

                $stockRecord = ProductStock::firstOrCreate(
                    ['warehouse_id' => $warehouse->id, 'product_sku' => $item->product_sku],
                    ['quantity' => 0]
                );
                $stockRecord->quantity += $item->quantity;
                $stockRecord->save();
            }

            $inventoryAccount = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
                ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);
            $payableAccount = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
                ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);

            if (!$inventoryAccount || !$payableAccount) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Akun Persediaan (13) atau Akun Hutang Usaha (3) belum ditemukan di CoA!'], 422);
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

            JournalEntry::insert([
                ['journal_id' => $journal->id, 'account_code' => $inventoryAccount->code, 'debit' => $purchase->total, 'credit' => 0],
                ['journal_id' => $journal->id, 'account_code' => $payableAccount->code, 'debit' => 0, 'credit' => $purchase->total],
            ]);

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

            $payableAccount = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
                ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);
            $bankAccount = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);

            if (!$payableAccount || !$bankAccount) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Akun Hutang Usaha atau Akun Bank tidak valid.'], 422);
            }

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
                ['journal_id' => $journal->id, 'account_code' => $payableAccount->code, 'debit' => $payAmount, 'credit' => 0],
                ['journal_id' => $journal->id, 'account_code' => $bankAccount->code, 'debit' => 0, 'credit' => $payAmount],
            ]);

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

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/purchases/bills
    public function showBills(Request $request): JsonResponse
    {
        $key = $this->cacheKey('bills');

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
            ];

            $relations = [
                'contact:id,name',
                'paymentAccount:code,name',
                'items:id,purchase_id,product_sku,quantity,price,discount,sub_total',
                'items.product:sku,name,unit',
                'payments:id,purchase_id,date,payment_type,payment_account_code,amount,reference_no',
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

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/purchases/overview
    public function overview(Request $request): JsonResponse
    {
        $key = $this->cacheKey('overview');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            // Tidak perlu load items.product karena halaman Overview hanya menampilkan log gudang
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

                // 1 query JOIN + GROUP BY (menggantikan 6 query loop whereHas)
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

                $n = count($historicalData);
                $sumX = 0; $sumY = 0; $sumXY = 0; $sumX2 = 0;
                foreach ($historicalData as $i => $data) {
                    $x = $i + 1;
                    $y = $data['qty'];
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

        if (!in_array($user->role, ['Direktur', 'Admin', 'HEAD/SPV', 'Developer'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur, HEAD/SPV atau Admin yang berhak menyetujui dokumen ini.'], 403);
        }
        if ($purchase->status !== 'Menunggu Persetujuan') {
            return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
        }

        $purchase->update([
            'status' => 'Pesanan',
            'notes'  => trim($purchase->notes . "\n[DISETUJUI] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
        ]);

        $this->clearRelatedCaches();

        return response()->json(['status' => 'success', 'message' => 'Pesanan Pembelian (PO) berhasil DISETUJUI.', 'data' => $purchase]);
    }

    // POST /api/web/purchases/{id}/reject
    public function reject(Request $request, int $id): JsonResponse
    {
        $purchase = Purchase::findOrFail($id);
        $user     = $request->user();

        if (!in_array($user->role, ['Direktur', 'Admin', 'Developer', 'HEAD/SPV'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur, HEAD/SPV atau Admin yang berhak menolak dokumen.'], 403);
        }

        $purchase->update([
            'status' => 'Ditolak',
            'notes'  => trim($purchase->notes . "\n[DITOLAK] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
        ]);

        $this->clearRelatedCaches();

        return response()->json(['status' => 'success', 'message' => 'Pesanan Pembelian (PO) telah DITOLAK secara permanen.', 'data' => $purchase]);
    }

    // POST /api/web/purchases/{id}/return
    public function processReturn(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'reason'       => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $purchase = Purchase::with('items')->findOrFail($id);

            if (!in_array($purchase->status, ['Pengiriman', 'Tagihan', 'Selesai', 'Dibayar Sebagian'], true)) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Hanya pesanan yang sudah diterima di gudang yang dapat diretur.'], 422);
            }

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
            }

            $now     = Carbon::now();
            $retCode = $this->generateDocNumber('RET', $now->toDateString());

            $apAcc = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first(['code'])
                ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first(['code']);
            $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
                ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

            $j1 = Journal::create([
                'date'         => $now,
                'description'  => "Retur Pembelian (Debit Note) PO #{$purchase->id} - {$validated['reason']}",
                'reference_no' => $retCode,
            ]);

            JournalEntry::insert([
                ['journal_id' => $j1->id, 'account_code' => $apAcc->code, 'debit' => $purchase->total, 'credit' => 0],
                ['journal_id' => $j1->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $purchase->total],
            ]);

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
        $purchase = Purchase::findOrFail($id);

        if ($purchase->status !== 'Penawaran') {
            return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran (RFQ) yang dapat diubah ke PO.'], 422);
        }

        $refNo = $this->generateDocNumber('PO', Carbon::now()->toDateString());
        $purchase->update([
            'status'       => 'Menunggu Persetujuan',
            'reference_no' => $refNo,
            'notes'        => trim($purchase->notes . "\n[Sistem] Harga disepakati Supplier. Diubah dari Draf RFQ ke PO pada " . Carbon::now()->format('d/m/Y')),
        ]);

        $this->clearRelatedCaches();

        return response()->json([
            'status'  => 'success',
            'message' => 'Penawaran disepakati! Draf berhasil diubah menjadi Pesanan Pembelian resmi (Menunggu Persetujuan).',
            'data'    => $purchase,
        ]);
    }
}
