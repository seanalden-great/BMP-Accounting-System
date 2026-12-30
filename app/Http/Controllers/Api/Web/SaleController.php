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
// use App\Models\Sale;
// use App\Models\SaleItem;
// use App\Models\SalePayment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

// class SaleController extends Controller
// {
//     private function generateDocNumber(string $type, string $dateString): string
//     {
//         $date = Carbon::parse($dateString);
//         $month = $date->month;
//         $year = $date->year;

//         $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
//         $romanMonth = $romanMonths[$month];
//         $suffix = "/{$type}/BMP/{$romanMonth}/{$year}";

//         if ($type === 'SO') {
//             $latestDoc = Sale::whereYear('date', $year)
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

//     // GET /api/web/sales
//     public function index(Request $request): JsonResponse
//     {
//         $query = Sale::with(['contact', 'items.product', 'paymentAccount'])
//             ->orderBy('date', 'desc')
//             ->orderBy('id', 'desc');

//         if ($request->filled('status')) {
//             $query->where('status', $request->status);
//         }

//         $sales = $query->get();
//         $nextDocNumber = $this->generateDocNumber('SO', Carbon::now()->toDateString());
//         $customers = Contact::where('type', 'Customer')->orderBy('name', 'asc')->get();
//         $products = Product::withSum('stocks as total_stock', 'quantity')->orderBy('name', 'asc')->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'sales'         => $sales,
//                 'nextDocNumber' => $nextDocNumber,
//                 'customers'     => $customers,
//                 'products'      => $products,
//             ],
//         ]);
//     }

//     // GET /api/web/sales/{id} (Untuk detail / cetak Surat Jalan & Quotation di Frontend)
//     public function show(int $id): JsonResponse
//     {
//         $sale = Sale::with(['contact', 'items.product', 'payments.paymentAccount'])->findOrFail($id);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $sale,
//         ]);
//     }

//     // POST /api/web/sales
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'                => 'required|date',
//             'due_date'            => 'nullable|date',
//             'contact_id'          => 'required|exists:contacts,id',
//             'notes'               => 'nullable|string',
//             'action'              => 'nullable|in:so,quotation',
//             'items'               => 'required|array|min:1',
//             'items.*.product_sku' => 'required|exists:products,sku',
//             'items.*.quantity'    => 'required|integer|min:1',
//             'items.*.price'       => 'required|numeric|min:0',
//             'items.*.discount'    => 'nullable|numeric|min:0',
//             'items.*.tax_rate'    => 'required|integer|in:0,11,12',
//         ]);

//         DB::beginTransaction();
//         try {
//             $action = $validated['action'] ?? 'so';
//             $prefix = ($action === 'quotation') ? 'QT' : 'SO';
//             $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
//             $refNo = $this->generateDocNumber($prefix, $validated['date']);

//             $sale = Sale::create([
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

//                 SaleItem::create([
//                     'sale_id'     => $sale->id,
//                     'product_sku' => $item['product_sku'],
//                     'quantity'    => $item['quantity'],
//                     'price'       => $item['price'],
//                     'discount'    => $discount,
//                     'tax_rate'    => $item['tax_rate'],
//                     'tax_amount'  => $taxAmount,
//                     'sub_total'   => $subTotal,
//                 ]);

//                 Product::where('sku', $item['product_sku'])->update(['sell_price' => $item['price']]);
//             }

//             $sale->update([
//                 'total'          => $grandTotal,
//                 'total_tax'      => $grandTax,
//                 'total_discount' => $grandDiscount,
//             ]);

//             DB::commit();
//             $msg = ($action === 'quotation') ? 'Draf Penawaran (Quotation)' : 'Pesanan Penjualan (SO)';

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
//                 'data'    => $sale->load(['contact', 'items.product']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan dokumen: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/sales/{id}/deliver
//     public function deliver(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $sale = Sale::with('items')->findOrFail($id);

//             if ($sale->status !== 'Pesanan') {
//                 return response()->json(['status' => 'error', 'message' => 'Status pesanan tidak valid untuk dikirim.'], 422);
//             }

//             $totalHPP = 0;
//             $deliveryLog = [];

//             foreach ($sale->items as $item) {
//                 $product = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
//                 $neededQty = $item->quantity;

//                 $availableStocks = ProductStock::with('warehouse')
//                     ->where('product_sku', $item->product_sku)
//                     ->where('quantity', '>', 0)
//                     ->orderBy('id', 'asc')
//                     ->lockForUpdate()
//                     ->get();

//                 if ($availableStocks->sum('quantity') < $neededQty) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => 'Stok gabungan seluruh gudang tidak mencukupi untuk produk: ' . ($product->name ?? $item->product_sku),
//                     ], 422);
//                 }

//                 $totalHPP += ($neededQty * $product->hpp);
//                 $takenNotes = [];

//                 foreach ($availableStocks as $stock) {
//                     if ($neededQty <= 0) break;
//                     $take = min($stock->quantity, $neededQty);
//                     $stock->quantity -= $take;
//                     $stock->save();
//                     $neededQty -= $take;

//                     $warehouseName = $stock->warehouse ? $stock->warehouse->name : 'Gudang Unknown';
//                     $takenNotes[] = "{$take} unit dari {$warehouseName}";
//                 }

//                 $deliveryLog[] = "{$product->name} (" . implode(', ', $takenNotes) . ")";
//             }

//             $arAcc = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first();
//             $revAcc = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first();
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();
//             $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();

//             if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!'], 422);
//             }

//             $now = Carbon::now();
//             $journalCode = $this->generateDocNumber('SJ', $now->toDateString());

//             $sale->update([
//                 'status' => 'Pengiriman',
//                 'notes'  => trim($sale->notes . "\n[No. SJ: {$journalCode}] [AUTO-FIFO] " . implode(' | ', $deliveryLog)),
//             ]);

//             $j1 = Journal::create([
//                 'date'         => $now,
//                 'description'  => "Pengiriman Penjualan SO #{$sale->id} - Surat Jalan: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);
//             JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => $sale->total, 'credit' => 0]);
//             JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => 0, 'credit' => $sale->total]);

//             if ($totalHPP > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "HPP Pengiriman SO #{$sale->id} (Surat Jalan: {$journalCode})",
//                     'reference_no' => $journalCode,
//                 ]);
//                 JournalEntry::create(['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => $totalHPP, 'credit' => 0]);
//                 JournalEntry::create(['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalHPP]);
//             }

//             DB::commit();
//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Barang berhasil dikirim dengan Surat Jalan Nomor: ' . $journalCode,
//                 'data'    => $sale,
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pengiriman: ' . $e->getMessage()], 500);
//         }
//     }

//     // POST /api/web/sales/{id}/invoice (DP / Cicilan / Pelunasan Multi-Bank)
//     public function invoice(Request $request, int $id): JsonResponse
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
//             $sale = Sale::with('items')->lockForUpdate()->findOrFail($id);

//             if (!in_array($sale->status, ['Pengiriman', 'Dibayar Sebagian'])) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Pengiriman atau Dibayar Sebagian yang dapat menerima pembayaran.'], 422);
//             }

//             $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
//             if ($remaining <= 0) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Tagihan ini sudah lunas sepenuhnya.'], 422);
//             }

//             $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

//             if ($payAmount > ($remaining + 1)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa tagihan.'], 422);
//             }

//             $bankAcc = Account::where('code', $validated['payment_account'])->where('is_header', false)->first();
//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first();

//             if (!$bankAcc || !$arAcc) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (12%) tidak ditemukan di CoA.'], 422);
//             }

//             $paymentDate = Carbon::parse($validated['due_date']);
//             $journalCode = $this->generateDocNumber('GKP', $validated['due_date']);

//             $newPaidAmount = min((float) $sale->total, (float) $sale->paid_amount + $payAmount);
//             $isFullyPaid = ($sale->total - $newPaidAmount) <= 1;
//             $paymentType = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($sale->paid_amount == 0 ? 'DP' : 'Cicilan'));

//             SalePayment::create([
//                 'sale_id'              => $sale->id,
//                 'date'                 => $validated['due_date'],
//                 'payment_account_code' => $validated['payment_account'],
//                 'amount'               => $payAmount,
//                 'payment_type'         => $paymentType,
//                 'reference_no'         => $journalCode,
//                 'notes'                => $validated['payment_notes'] ?? null,
//             ]);

//             $noteTag = $isFullyPaid ? "Lunas tgl {$paymentDate->format('d/m/Y')}" : "{$paymentType} Rp " . number_format($payAmount, 0, ',', '.') . " tgl {$paymentDate->format('d/m/Y')}";
//             $sale->update([
//                 'status'               => $isFullyPaid ? 'Tagihan' : 'Dibayar Sebagian',
//                 'paid_amount'          => $newPaidAmount,
//                 'due_date'             => $isFullyPaid ? $validated['due_date'] : $sale->due_date,
//                 'payment_account_code' => $validated['payment_account'],
//                 'notes'                => trim($sale->notes . "\n[{$noteTag} | {$bankAcc->name}] Ref: {$journalCode}"),
//             ]);

//             $j1 = Journal::create([
//                 'date'         => $validated['due_date'],
//                 'description'  => "{$paymentType} Piutang SO #{$sale->id} ({$bankAcc->name}) - Ref: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);
//             JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $bankAcc->code, 'debit' => $payAmount, 'credit' => 0]);
//             JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $payAmount]);

//             DB::commit();
//             $statusMsg = $isFullyPaid
//                 ? "Tagihan LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
//                 : "{$paymentType} sebesar Rp " . number_format($payAmount, 0, ',', '.') . " ke {$bankAcc->name} berhasil dicatat!";

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $statusMsg,
//                 'data'    => $sale->load('payments.paymentAccount'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/sales/deliveries
//     public function showDeliveries(): JsonResponse
//     {
//         $deliveries = Sale::with(['contact', 'items.product'])->where('status', 'Pengiriman')->orderBy('date', 'desc')->get();
//         $pendingOrders = Sale::with(['contact', 'items.product'])->where('status', 'Pesanan')->get();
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

//     // GET /api/web/sales/invoices
//     public function showInvoices(): JsonResponse
//     {
//         $invoices = Sale::with(['contact', 'paymentAccount', 'items.product', 'payments.paymentAccount'])
//             ->where('status', 'Tagihan')
//             ->orderBy('due_date', 'desc')
//             ->get();

//         $readyDeliveries = Sale::with(['contact', 'items.product', 'payments.paymentAccount'])
//             ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
//             ->orderBy('due_date', 'asc')
//             ->get();

//         $banks = Account::where(function ($query) {
//             $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//         })->where('is_header', false)->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'invoices'        => $invoices,
//                 'readyDeliveries' => $readyDeliveries,
//                 'banks'           => $banks,
//             ],
//         ]);
//     }

//     // GET /api/web/sales/overview
//     public function overview(): JsonResponse
//     {
//         $sales = Sale::with(['contact', 'items.product'])->orderBy('date', 'desc')->get();

//         $topProducts = SaleItem::select('product_sku', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(sub_total) as total_revenue'))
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
//                 $qty = (int) SaleItem::where('product_sku', $topProductSku)
//                     ->whereHas('sale', fn($q) => $q->whereMonth('date', $date->month)->whereYear('date', $date->year))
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
//                 'sales'       => $sales,
//                 'topProducts' => $topProducts,
//                 'predictions' => $predictions,
//             ],
//         ]);
//     }

//     // GET /api/web/sales/efaktur
//     public function exportEfaktur()
//     {
//         $sales = Sale::with(['contact', 'items.product'])->where('status', '!=', 'Pesanan')->where('total_tax', '>', 0)->get();

//         $headers = [
//             'Content-type'        => 'text/csv',
//             'Content-Disposition' => 'attachment; filename=eFaktur_Keluaran_' . Carbon::now()->format('Ymd') . '.csv',
//             'Pragma'              => 'no-cache',
//             'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//             'Expires'             => '0',
//         ];

//         $callback = function () use ($sales) {
//             $file = fopen('php://output', 'w');
//             fputcsv($file, ['FK', 'KD_JENIS_TRANSAKSI', 'FG_PENGGANTI', 'NOMOR_FAKTUR', 'MASA_PAJAK', 'TAHUN_PAJAK', 'TANGGAL_FAKTUR', 'NPWP', 'NAMA', 'ALAMAT_LENGKAP', 'JUMLAH_DPP', 'JUMLAH_PPN', 'JUMLAH_PPNBM', 'ID_KETERANGAN_TAMBAHAN', 'FG_UANG_MUKA', 'UANG_MUKA_DPP', 'UANG_MUKA_PPN', 'UANG_MUKA_PPNBM', 'REFERENSI']);
//             fputcsv($file, ['OF', 'KODE_OBJEK', 'NAMA', 'HARGA_SATUAN', 'JUMLAH_BARANG', 'TOTAL_HARGA', 'DISKON', 'DPP', 'PPN', 'TARIF_PPNBM', 'PPNBM']);

//             foreach ($sales as $sale) {
//                 $date = Carbon::parse($sale->date);
//                 $dppTotal = $sale->total - $sale->total_tax;
//                 fputcsv($file, [
//                     'FK', '01', '0', str_replace('/', '', $sale->reference_no), $date->month, $date->year, $date->format('d/m/Y'),
//                     '00.000.000.0-000.000', $sale->contact->name ?? '-', $sale->contact->address ?? '-',
//                     $dppTotal, $sale->total_tax, 0, '', '0', 0, 0, 0, $sale->reference_no,
//                 ]);
//                 foreach ($sale->items as $item) {
//                     if ($item->tax_rate > 0) {
//                         $bruto = $item->quantity * $item->price;
//                         $diskon = (float) ($item->discount ?? 0);
//                         fputcsv($file, [
//                             'OF', $item->product_sku, $item->product->name ?? $item->product_sku,
//                             $item->price, $item->quantity, $bruto, $diskon, $bruto - $diskon, $item->tax_amount, 0, 0,
//                         ]);
//                     }
//                 }
//             }
//             fclose($file);
//         };

//         return response()->stream($callback, 200, $headers);
//     }

//     // POST /api/web/sales/{id}/approve
//     public function approve(Request $request, int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);
//         $user = $request->user();

//         if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'])) {
//             return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur atau Admin yang berhak menyetujui dokumen ini.'], 403);
//         }
//         if ($sale->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
//         }

//         $sale->update([
//             'status' => 'Pesanan',
//             'notes'  => trim($sale->notes . "\n[DISETUJUI] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) berhasil DISETUJUI dan siap dikirim oleh Gudang.', 'data' => $sale]);
//     }

//     // POST /api/web/sales/{id}/reject
//     public function reject(Request $request, int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);
//         $user = $request->user();

//         if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'])) {
//             return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur atau Admin yang berhak menolak dokumen.'], 403);
//         }

//         $sale->update([
//             'status' => 'Ditolak',
//             'notes'  => trim($sale->notes . "\n[DITOLAK] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) telah DITOLAK secara permanen.', 'data' => $sale]);
//     }

//     // POST /api/web/sales/{id}/return
//     public function processReturn(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $sale = Sale::with('items')->findOrFail($id);

//             if (!in_array($sale->status, ['Pengiriman', 'Tagihan', 'Selesai', 'Dibayar Sebagian'])) {
//                 return response()->json(['status' => 'error', 'message' => 'Hanya pesanan yang sudah terkirim yang dapat diproses retur.'], 422);
//             }

//             $totalHPP = 0;
//             foreach ($sale->items as $item) {
//                 $product = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
//                 $stock = ProductStock::firstOrCreate(
//                     ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $item->product_sku],
//                     ['quantity' => 0]
//                 );
//                 $stock->quantity += $item->quantity;
//                 $stock->save();
//                 $totalHPP += ($item->quantity * $product->hpp);
//             }

//             $now = Carbon::now();
//             $retCode = $this->generateDocNumber('RET', $now->toDateString());

//             $arAcc = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first();
//             $revAcc = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first();
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();
//             $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();

//             $j1 = Journal::create([
//                 'date'         => $now,
//                 'description'  => "Retur Penjualan (Credit Note) SO #{$sale->id} - {$validated['reason']}",
//                 'reference_no' => $retCode,
//             ]);
//             JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => $sale->total, 'credit' => 0]);
//             JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $sale->total]);

//             if ($totalHPP > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "Pembalikan HPP Retur SO #{$sale->id}",
//                     'reference_no' => $retCode,
//                 ]);
//                 JournalEntry::create(['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => $totalHPP, 'credit' => 0]);
//                 JournalEntry::create(['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalHPP]);
//             }

//             $sale->update([
//                 'status' => 'Diretur',
//                 'notes'  => trim($sale->notes . "\n[RETUR] {$validated['reason']} (No. Dokumen: {$retCode})"),
//             ]);

//             AuditLog::record('MENGEMBALIKAN', 'Penjualan', 'Memproses Retur Penjualan penuh untuk SO #' . $sale->id);

//             DB::commit();
//             return response()->json(['status' => 'success', 'message' => 'Retur Penjualan (Credit Note) berhasil diproses!', 'data' => $sale]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/sales/aging
//     public function receivableAging(): JsonResponse
//     {
//         $unpaidSales = Sale::with(['contact', 'items.product'])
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

//         foreach ($unpaidSales as $sale) {
//             $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
//             if ($remaining <= 0) continue;

//             $dueDate = Carbon::parse($sale->due_date)->startOfDay();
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
//                 'id'           => $sale->id,
//                 'reference_no' => $sale->reference_no ?: 'SO #' . $sale->id,
//                 'customer'     => $sale->contact->name ?? '-',
//                 'phone'        => $sale->contact->phone ?? '',
//                 'due_date'     => $sale->due_date,
//                 'total'        => $remaining,
//                 'category'     => $category,
//                 'days_overdue' => $daysOverdue,
//                 'items'        => $sale->items,
//             ];
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'agingData'    => $agingData,
//                 'details'      => $details,
//                 'totalPiutang' => array_sum($agingData),
//             ],
//         ]);
//     }

//     // POST /api/web/sales/{id}/convert
//     public function convertToSo(int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);

//         if ($sale->status !== 'Penawaran') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran yang dapat diubah ke SO.'], 422);
//         }

//         $refNo = $this->generateDocNumber('SO', Carbon::now()->toDateString());
//         $sale->update([
//             'status'       => 'Menunggu Persetujuan',
//             'reference_no' => $refNo,
//             'notes'        => trim($sale->notes . "\n[Sistem] Klien Setuju. Diubah dari Draf Penawaran ke SO pada " . Carbon::now()->format('d/m/Y')),
//         ]);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Penawaran berhasil diubah menjadi Pesanan Penjualan resmi (Menunggu Persetujuan).',
//             'data'    => $sale,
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
// use App\Models\Sale;
// use App\Models\SaleItem;
// use App\Models\SalePayment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class SaleController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_sales_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_sales_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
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
//             1 => 'I',
//             2 => 'II',
//             3 => 'III',
//             4 => 'IV',
//             5 => 'V',
//             6 => 'VI',
//             7 => 'VII',
//             8 => 'VIII',
//             9 => 'IX',
//             10 => 'X',
//             11 => 'XI',
//             12 => 'XII',
//         ];
//         $suffix = "/{$type}/BMP/{$romanMonths[$month]}/{$year}";

//         if ($type === 'SO' || $type === 'QT') {
//             $latestDoc = Sale::where('date', '>=', $startOfMonth)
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

//     // GET /api/web/sales
//     public function index(Request $request): JsonResponse
//     {
//         $status = (string) $request->query('status', '');
//         $key    = $this->cacheKey('index_' . ($status !== '' ? md5($status) : 'all'));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($status) {
//             $query = Sale::with([
//                 'contact:id,name',
//                 'items:id,sale_id,product_sku,quantity,price,discount,tax_rate,sub_total',
//                 'items.product:sku,name,unit',
//                 'paymentAccount:code,name',
//             ])
//                 ->orderByDesc('date')
//                 ->orderByDesc('id');

//             if ($status !== '') {
//                 $query->where('status', $status);
//             }

//             $sales = $query->get([
//                 'id',
//                 'date',
//                 'due_date',
//                 'reference_no',
//                 'contact_id',
//                 'payment_account_code',
//                 'total',
//                 'paid_amount',
//                 'status',
//             ]);

//             $nextDocNumber = $this->generateDocNumber('SO', Carbon::now()->toDateString());
//             $customers     = Contact::where('type', 'Customer')
//                 ->orderBy('name', 'asc')
//                 ->get(['id', 'name']);

//             // 1 query LEFT JOIN untuk daftar produk + total stok
//             $products = Product::query()
//                 ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
//                 ->select(
//                     'products.sku',
//                     'products.name',
//                     'products.unit',
//                     'products.sell_price',
//                     DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
//                 )
//                 ->groupBy('products.sku', 'products.name', 'products.unit', 'products.sell_price')
//                 ->orderBy('products.name', 'asc')
//                 ->get();

//             return [
//                 'sales'         => $sales,
//                 'nextDocNumber' => $nextDocNumber,
//                 'customers'     => $customers,
//                 'products'      => $products,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/{id} (Untuk detail / cetak Surat Jalan & Quotation di Frontend)
//     public function show(int $id): JsonResponse
//     {
//         $sale = Sale::with([
//             'contact:id,name,phone,address',
//             'items:id,sale_id,product_sku,quantity,price,discount,tax_rate,sub_total',
//             'items.product:sku,name,unit',
//             'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//             'payments.paymentAccount:code,name',
//         ])->findOrFail($id);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $sale,
//         ]);
//     }

//     // POST /api/web/sales
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'                => 'required|date',
//             'due_date'            => 'nullable|date',
//             'contact_id'          => 'required|exists:contacts,id',
//             'notes'               => 'nullable|string',
//             'action'              => 'nullable|in:so,quotation',
//             'items'               => 'required|array|min:1',
//             'items.*.product_sku' => 'required|exists:products,sku',
//             'items.*.quantity'    => 'required|integer|min:1',
//             'items.*.price'       => 'required|numeric|min:0',
//             'items.*.discount'    => 'nullable|numeric|min:0',
//             'items.*.tax_rate'    => 'required|integer|in:0,11,12',
//         ]);

//         DB::beginTransaction();
//         try {
//             $action = $validated['action'] ?? 'so';
//             $prefix = ($action === 'quotation') ? 'QT' : 'SO';
//             $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
//             $refNo  = $this->generateDocNumber($prefix, $validated['date']);

//             $sale = Sale::create([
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
//                     'sale_id'     => $sale->id,
//                     'product_sku' => $item['product_sku'],
//                     'quantity'    => $item['quantity'],
//                     'price'       => $item['price'],
//                     'discount'    => $discount,
//                     'tax_rate'    => $item['tax_rate'],
//                     'tax_amount'  => $taxAmount,
//                     'sub_total'   => $subTotal,
//                 ];

//                 Product::where('sku', $item['product_sku'])->update(['sell_price' => $item['price']]);
//             }

//             SaleItem::insert($rowsToInsert);

//             $sale->update([
//                 'total'          => $grandTotal,
//                 'total_tax'      => $grandTax,
//                 'total_discount' => $grandDiscount,
//             ]);

//             DB::commit();
//             $this->clearRelatedCaches();

//             $msg = ($action === 'quotation') ? 'Draf Penawaran (Quotation)' : 'Pesanan Penjualan (SO)';

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
//                 'data'    => $sale->load(['contact:id,name', 'items.product:sku,name,unit']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan dokumen: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/sales/{id}/deliver
//     public function deliver(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $sale = Sale::with('items')->findOrFail($id);

//             if ($sale->status !== 'Pesanan') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Status pesanan tidak valid untuk dikirim.'], 422);
//             }

//             $totalHPP    = 0;
//             $deliveryLog = [];

//             foreach ($sale->items as $item) {
//                 $product   = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
//                 $neededQty = $item->quantity;

//                 $availableStocks = ProductStock::with('warehouse:id,name')
//                     ->where('product_sku', $item->product_sku)
//                     ->where('quantity', '>', 0)
//                     ->orderBy('id', 'asc')
//                     ->lockForUpdate()
//                     ->get();

//                 if ($availableStocks->sum('quantity') < $neededQty) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => 'Stok gabungan seluruh gudang tidak mencukupi untuk produk: ' . ($product->name ?? $item->product_sku),
//                     ], 422);
//                 }

//                 $totalHPP  += ($neededQty * $product->hpp);
//                 $takenNotes = [];

//                 foreach ($availableStocks as $stock) {
//                     if ($neededQty <= 0) {
//                         break;
//                     }
//                     $take             = min($stock->quantity, $neededQty);
//                     $stock->quantity -= $take;
//                     $stock->save();
//                     $neededQty -= $take;

//                     $warehouseName = $stock->warehouse ? $stock->warehouse->name : 'Gudang Unknown';
//                     $takenNotes[]  = "{$take} unit dari {$warehouseName}";
//                 }

//                 $deliveryLog[] = "{$product->name} (" . implode(', ', $takenNotes) . ')';
//             }

//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
//             $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
//             $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!'], 422);
//             }

//             $now         = Carbon::now();
//             $journalCode = $this->generateDocNumber('SJ', $now->toDateString());

//             $sale->update([
//                 'status' => 'Pengiriman',
//                 'notes'  => trim($sale->notes . "\n[No. SJ: {$journalCode}] [AUTO-FIFO] " . implode(' | ', $deliveryLog)),
//             ]);

//             $j1 = Journal::create([
//                 'date'         => $now,
//                 'description'  => "Pengiriman Penjualan SO #{$sale->id} - Surat Jalan: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);

//             $entries = [
//                 ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => $sale->total, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => 0, 'credit' => $sale->total],
//             ];

//             if ($totalHPP > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "HPP Pengiriman SO #{$sale->id} (Surat Jalan: {$journalCode})",
//                     'reference_no' => $journalCode,
//                 ]);
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => $totalHPP, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalHPP];
//             }

//             JournalEntry::insert($entries);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Barang berhasil dikirim dengan Surat Jalan Nomor: ' . $journalCode,
//                 'data'    => $sale,
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pengiriman: ' . $e->getMessage()], 500);
//         }
//     }

//     // POST /api/web/sales/{id}/invoice (DP / Cicilan / Pelunasan Multi-Bank)
//     public function invoice(Request $request, int $id): JsonResponse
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
//             $sale = Sale::lockForUpdate()->findOrFail($id);

//             if (!in_array($sale->status, ['Pengiriman', 'Dibayar Sebagian'], true)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Pengiriman atau Dibayar Sebagian yang dapat menerima pembayaran.'], 422);
//             }

//             $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
//             if ($remaining <= 0) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Tagihan ini sudah lunas sepenuhnya.'], 422);
//             }

//             $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

//             if ($payAmount > ($remaining + 1)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa tagihan.'], 422);
//             }

//             $bankAcc = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);
//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);

//             if (!$bankAcc || !$arAcc) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (12%) tidak ditemukan di CoA.'], 422);
//             }

//             $paymentDate = Carbon::parse($validated['due_date']);
//             $journalCode = $this->generateDocNumber('GKP', $validated['due_date']);

//             $newPaidAmount = min((float) $sale->total, (float) $sale->paid_amount + $payAmount);
//             $isFullyPaid   = ($sale->total - $newPaidAmount) <= 1;
//             $paymentType   = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($sale->paid_amount == 0 ? 'DP' : 'Cicilan'));

//             SalePayment::create([
//                 'sale_id'              => $sale->id,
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

//             $sale->update([
//                 'status'               => $isFullyPaid ? 'Tagihan' : 'Dibayar Sebagian',
//                 'paid_amount'          => $newPaidAmount,
//                 'due_date'             => $isFullyPaid ? $validated['due_date'] : $sale->due_date,
//                 'payment_account_code' => $validated['payment_account'],
//                 'notes'                => trim($sale->notes . "\n[{$noteTag} | {$bankAcc->name}] Ref: {$journalCode}"),
//             ]);

//             $j1 = Journal::create([
//                 'date'         => $validated['due_date'],
//                 'description'  => "{$paymentType} Piutang SO #{$sale->id} ({$bankAcc->name}) - Ref: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 ['journal_id' => $j1->id, 'account_code' => $bankAcc->code, 'debit' => $payAmount, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $payAmount],
//             ]);

//             DB::commit();
//             $this->clearRelatedCaches();

//             $statusMsg = $isFullyPaid
//                 ? "Tagihan LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
//                 : "{$paymentType} sebesar Rp " . number_format($payAmount, 0, ',', '.') . " ke {$bankAcc->name} berhasil dicatat!";

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $statusMsg,
//                 'data'    => $sale->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/sales/deliveries
//     public function showDeliveries(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('deliveries');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $cols = ['id', 'date', 'reference_no', 'contact_id', 'total', 'notes'];

//             // $deliveries = Sale::with([
//             //     'contact:id,name',
//             //     'items:id,sale_id,product_sku,quantity,price,sub_total',
//             //     'items.product:sku,name,unit',
//             // ])
//             //     ->where('status', 'Pengiriman')
//             //     ->orderByDesc('date')
//             //     ->get($cols);

//             $deliveries = Sale::with([
//                 'contact:id,name,address,phone',
//                 'items:id,sale_id,product_sku,quantity,price,sub_total',
//                 'items.product:sku,name,unit',
//             ])
//                 ->where('status', 'Pengiriman')
//                 ->orderByDesc('date')
//                 ->get($cols);

//             $pendingOrders = Sale::with([
//                 'contact:id,name',
//                 'items:id,sale_id,product_sku,quantity,price,sub_total',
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
//                 'company' => CompanySetting::orderBy('id', 'asc')->first(['name', 'address', 'phone', 'email'])
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/invoices
//     public function showInvoices(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('invoices');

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
//             ];

//             $relations = [
//                 'contact:id,name',
//                 'paymentAccount:code,name',
//                 'items:id,sale_id,product_sku,quantity,price,discount,sub_total',
//                 'items.product:sku,name,unit',
//                 'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no',
//                 'payments.paymentAccount:code,name',
//             ];

//             $invoices = Sale::with($relations)
//                 ->where('status', 'Tagihan')
//                 ->orderByDesc('due_date')
//                 ->get($cols);

//             $readyDeliveries = Sale::with($relations)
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
//                 'invoices'        => $invoices,
//                 'readyDeliveries' => $readyDeliveries,
//                 'banks'           => $banks,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/overview
//     public function overview(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('overview');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             // Tidak perlu load items.product karena halaman Overview hanya menampilkan log FIFO
//             $sales = Sale::with('contact:id,name')
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get(['id', 'date', 'reference_no', 'notes', 'contact_id']);

//             $topProducts = SaleItem::select(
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
//                 $monthlyQtyMap = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
//                     ->where('sale_items.product_sku', $topProductSku)
//                     ->where('sales.date', '>=', $sixMonthsStart)
//                     ->where('sales.date', '<', $nextMonthStart)
//                     ->select(
//                         DB::raw("DATE_FORMAT(sales.date, '%Y-%m') as ym"),
//                         DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty')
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
//                 $sumX = 0;
//                 $sumY = 0;
//                 $sumXY = 0;
//                 $sumX2 = 0;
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
//                 'sales'       => $sales,
//                 'topProducts' => $topProducts,
//                 'predictions' => $predictions,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/efaktur
//     public function exportEfaktur()
//     {
//         $sales = Sale::with([
//             'contact:id,name,address',
//             'items:id,sale_id,product_sku,quantity,price,discount,tax_rate,tax_amount',
//             'items.product:sku,name',
//         ])
//             // ->where('status', '!=', 'Pesanan')
//             // ->where('total_tax', '>', 0)

//             ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian', 'Tagihan', 'Selesai'])
//             ->where('total_tax', '>', 0)
//             ->get(['id', 'date', 'reference_no', 'contact_id', 'total', 'total_tax']);

//         $headers = [
//             'Content-type'        => 'text/csv',
//             'Content-Disposition' => 'attachment; filename=eFaktur_Keluaran_' . Carbon::now()->format('Ymd') . '.csv',
//             'Pragma'              => 'no-cache',
//             'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//             'Expires'             => '0',
//         ];

//         $callback = function () use ($sales) {
//             $file = fopen('php://output', 'w');
//             fputcsv($file, ['FK', 'KD_JENIS_TRANSAKSI', 'FG_PENGGANTI', 'NOMOR_FAKTUR', 'MASA_PAJAK', 'TAHUN_PAJAK', 'TANGGAL_FAKTUR', 'NPWP', 'NAMA', 'ALAMAT_LENGKAP', 'JUMLAH_DPP', 'JUMLAH_PPN', 'JUMLAH_PPNBM', 'ID_KETERANGAN_TAMBAHAN', 'FG_UANG_MUKA', 'UANG_MUKA_DPP', 'UANG_MUKA_PPN', 'UANG_MUKA_PPNBM', 'REFERENSI']);
//             fputcsv($file, ['OF', 'KODE_OBJEK', 'NAMA', 'HARGA_SATUAN', 'JUMLAH_BARANG', 'TOTAL_HARGA', 'DISKON', 'DPP', 'PPN', 'TARIF_PPNBM', 'PPNBM']);

//             foreach ($sales as $sale) {
//                 $date     = Carbon::parse($sale->date);
//                 $dppTotal = $sale->total - $sale->total_tax;
//                 fputcsv($file, [
//                     'FK',
//                     '01',
//                     '0',
//                     str_replace('/', '', $sale->reference_no),
//                     $date->month,
//                     $date->year,
//                     $date->format('d/m/Y'),
//                     '00.000.000.0-000.000',
//                     $sale->contact->name ?? '-',
//                     $sale->contact->address ?? '-',
//                     $dppTotal,
//                     $sale->total_tax,
//                     0,
//                     '',
//                     '0',
//                     0,
//                     0,
//                     0,
//                     $sale->reference_no,
//                 ]);
//                 foreach ($sale->items as $item) {
//                     if ($item->tax_rate > 0) {
//                         $bruto  = $item->quantity * $item->price;
//                         $diskon = (float) ($item->discount ?? 0);
//                         fputcsv($file, [
//                             'OF',
//                             $item->product_sku,
//                             $item->product->name ?? $item->product_sku,
//                             $item->price,
//                             $item->quantity,
//                             $bruto,
//                             $diskon,
//                             $bruto - $diskon,
//                             $item->tax_amount,
//                             0,
//                             0,
//                         ]);
//                     }
//                 }
//             }
//             fclose($file);
//         };

//         return response()->stream($callback, 200, $headers);
//     }

//     // POST /api/web/sales/{id}/approve
//     public function approve(Request $request, int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);
//         $user = $request->user();

//         // if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'], true)) {
//         //     return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur atau Admin yang berhak menyetujui dokumen ini.'], 403);
//         // }

//         if (
//             !in_array($user->role, ['Direktur', 'Admin', 'Developer', 'HEAD/SPV'], true) &&
//             !\App\Models\CompanySetting::canAction($user->role, 'Persetujuan', 'U')
//         ) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak! Role Anda tidak memiliki izin persetujuan dokumen ini.',
//             ], 403);
//         }
//         if ($sale->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
//         }

//         $sale->update([
//             'status' => 'Pesanan',
//             'notes'  => trim($sale->notes . "\n[DISETUJUI] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) berhasil DISETUJUI dan siap dikirim oleh Gudang.', 'data' => $sale]);
//     }

//     // POST /api/web/sales/{id}/reject
//     public function reject(Request $request, int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);
//         $user = $request->user();

//         // if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'], true)) {
//         //     return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur atau Admin yang berhak menolak dokumen.'], 403);
//         // }

//         if (
//             !in_array($user->role, ['Direktur', 'Admin', 'Developer', 'HEAD/SPV'], true) &&
//             !\App\Models\CompanySetting::canAction($user->role, 'Persetujuan', 'U')
//         ) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak! Role Anda tidak memiliki izin menolak dokumen ini.',
//             ], 403);
//         }

//         $sale->update([
//             'status' => 'Ditolak',
//             'notes'  => trim($sale->notes . "\n[DITOLAK] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) telah DITOLAK secara permanen.', 'data' => $sale]);
//     }

//     // POST /api/web/sales/{id}/return
//     public function processReturn(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $sale = Sale::with('items')->findOrFail($id);

//             if (!in_array($sale->status, ['Pengiriman', 'Tagihan', 'Selesai', 'Dibayar Sebagian'], true)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Hanya pesanan yang sudah terkirim yang dapat diproses retur.'], 422);
//             }

//             $totalHPP = 0;
//             foreach ($sale->items as $item) {
//                 $product = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
//                 $stock   = ProductStock::firstOrCreate(
//                     ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $item->product_sku],
//                     ['quantity' => 0]
//                 );
//                 $stock->quantity += $item->quantity;
//                 $stock->save();
//                 $totalHPP += ($item->quantity * $product->hpp);
//             }

//             $now     = Carbon::now();
//             $retCode = $this->generateDocNumber('RET', $now->toDateString());

//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
//             $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
//             $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             $j1 = Journal::create([
//                 'date'         => $now,
//                 'description'  => "Retur Penjualan (Credit Note) SO #{$sale->id} - {$validated['reason']}",
//                 'reference_no' => $retCode,
//             ]);

//             $entries = [
//                 ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => $sale->total, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $sale->total],
//             ];

//             if ($totalHPP > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "Pembalikan HPP Retur SO #{$sale->id}",
//                     'reference_no' => $retCode,
//                 ]);
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => $totalHPP, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalHPP];
//             }

//             JournalEntry::insert($entries);

//             $sale->update([
//                 'status' => 'Diretur',
//                 'notes'  => trim($sale->notes . "\n[RETUR] {$validated['reason']} (No. Dokumen: {$retCode})"),
//             ]);

//             AuditLog::record('MENGEMBALIKAN', 'Penjualan', 'Memproses Retur Penjualan penuh untuk SO #' . $sale->id);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json(['status' => 'success', 'message' => 'Retur Penjualan (Credit Note) berhasil diproses!', 'data' => $sale]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/sales/aging
//     public function receivableAging(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('aging');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $unpaidSales = Sale::with([
//                 'contact:id,name,phone',
//                 'items:id,sale_id,product_sku,quantity',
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

//             foreach ($unpaidSales as $sale) {
//                 $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
//                 if ($remaining <= 0) {
//                     continue;
//                 }

//                 $dueDate     = Carbon::parse($sale->due_date)->startOfDay();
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
//                     'id'           => $sale->id,
//                     'reference_no' => $sale->reference_no ?: 'SO #' . $sale->id,
//                     'customer'     => $sale->contact->name ?? '-',
//                     'phone'        => $sale->contact->phone ?? '',
//                     'due_date'     => $sale->due_date,
//                     'total'        => $remaining,
//                     'category'     => $category,
//                     'days_overdue' => $daysOverdue,
//                     'items'        => $sale->items,
//                 ];
//             }

//             return [
//                 'agingData'    => $agingData,
//                 'details'      => $details,
//                 'totalPiutang' => array_sum($agingData),
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/sales/{id}/convert
//     public function convertToSo(int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);

//         if ($sale->status !== 'Penawaran') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran yang dapat diubah ke SO.'], 422);
//         }

//         $refNo = $this->generateDocNumber('SO', Carbon::now()->toDateString());
//         $sale->update([
//             'status'       => 'Menunggu Persetujuan',
//             'reference_no' => $refNo,
//             'notes'        => trim($sale->notes . "\n[Sistem] Klien Setuju. Diubah dari Draf Penawaran ke SO pada " . Carbon::now()->format('d/m/Y')),
//         ]);

//         $this->clearRelatedCaches();

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Penawaran berhasil diubah menjadi Pesanan Penjualan resmi (Menunggu Persetujuan).',
//             'data'    => $sale,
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
// use App\Models\Sale;
// use App\Models\SaleItem;
// use App\Models\SalePayment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class SaleController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_sales_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_sales_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::put('api_web_products_ver', (int) Cache::get('api_web_products_ver', 1) + 1, now()->addDays(7));
//         Cache::put('api_web_inventory_ver', (int) Cache::get('api_web_inventory_ver', 1) + 1, now()->addDays(7));
//         Cache::forget('api_web_approvals_v1');
//         Cache::forget('api_web_dashboard_v2');
//         Cache::forget('api_web_global_notifications_v2');
//     }

//     private function canApproveOrReject($user): bool
//     {
//         if (!$user) {
//             return false;
//         }

//         if (in_array($user->role, ['Direktur', 'Admin', 'Developer', 'HEAD/SPV'], true)) {
//             return true;
//         }

//         return CompanySetting::canAction($user->role, 'Persetujuan', 'U');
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

//         if ($type === 'SO' || $type === 'QT') {
//             $latestDoc = Sale::where('date', '>=', $startOfMonth)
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

//     // GET /api/web/sales
//     public function index(Request $request): JsonResponse
//     {
//         $status = (string) $request->query('status', '');
//         $key    = $this->cacheKey('index_' . ($status !== '' ? md5($status) : 'all'));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($status) {
//             $query = Sale::with([
//                 'contact:id,name',
//                 'items:id,sale_id,product_sku,quantity,price,discount,tax_rate,sub_total',
//                 'items.product:sku,name,unit',
//                 'paymentAccount:code,name',
//             ])
//                 ->orderByDesc('date')
//                 ->orderByDesc('id');

//             if ($status !== '') {
//                 $query->where('status', $status);
//             }

//             $sales = $query->get([
//                 'id',
//                 'date',
//                 'due_date',
//                 'reference_no',
//                 'contact_id',
//                 'payment_account_code',
//                 'total',
//                 'paid_amount',
//                 'status',
//             ]);

//             $nextDocNumber = $this->generateDocNumber('SO', Carbon::now()->toDateString());
//             $customers     = Contact::where('type', 'Customer')
//                 ->orderBy('name', 'asc')
//                 ->get(['id', 'name']);

//             // 1 query LEFT JOIN untuk daftar produk + total stok
//             $products = Product::query()
//                 ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
//                 ->select(
//                     'products.sku',
//                     'products.name',
//                     'products.unit',
//                     'products.sell_price',
//                     DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
//                 )
//                 ->groupBy('products.sku', 'products.name', 'products.unit', 'products.sell_price')
//                 ->orderBy('products.name', 'asc')
//                 ->get();

//             return [
//                 'sales'         => $sales,
//                 'nextDocNumber' => $nextDocNumber,
//                 'customers'     => $customers,
//                 'products'      => $products,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/{id} (Untuk detail / cetak Surat Jalan & Quotation di Frontend)
//     public function show(int $id): JsonResponse
//     {
//         $sale = Sale::with([
//             'contact:id,name,phone,address',
//             'items:id,sale_id,product_sku,quantity,price,discount,tax_rate,sub_total',
//             'items.product:sku,name,unit',
//             'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//             'payments.paymentAccount:code,name',
//         ])->findOrFail($id);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $sale,
//         ]);
//     }

//     // POST /api/web/sales
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'                => 'required|date',
//             'due_date'            => 'nullable|date',
//             'contact_id'          => 'required|exists:contacts,id',
//             'notes'               => 'nullable|string',
//             'action'              => 'nullable|in:so,quotation',
//             'items'               => 'required|array|min:1',
//             'items.*.product_sku' => 'required|exists:products,sku',
//             'items.*.quantity'    => 'required|integer|min:1',
//             'items.*.price'       => 'required|numeric|min:0',
//             'items.*.discount'    => 'nullable|numeric|min:0',
//             'items.*.tax_rate'    => 'required|integer|in:0,11,12',
//         ]);

//         DB::beginTransaction();
//         try {
//             $action = $validated['action'] ?? 'so';
//             $prefix = ($action === 'quotation') ? 'QT' : 'SO';
//             $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
//             $refNo  = $this->generateDocNumber($prefix, $validated['date']);
//             $nowTs  = Carbon::now();

//             $sale = Sale::create([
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
//                     'sale_id'     => $sale->id,
//                     'product_sku' => $item['product_sku'],
//                     'quantity'    => $item['quantity'],
//                     'price'       => $item['price'],
//                     'discount'    => $discount,
//                     'tax_rate'    => $item['tax_rate'],
//                     'tax_amount'  => $taxAmount,
//                     'sub_total'   => $subTotal,
//                     'created_at'  => $nowTs,
//                     'updated_at'  => $nowTs,
//                 ];

//                 Product::where('sku', $item['product_sku'])->update(['sell_price' => $item['price']]);
//             }

//             SaleItem::insert($rowsToInsert);

//             $sale->update([
//                 'total'          => $grandTotal,
//                 'total_tax'      => $grandTax,
//                 'total_discount' => $grandDiscount,
//             ]);

//             $msg = ($action === 'quotation') ? 'Draf Penawaran (Quotation)' : 'Pesanan Penjualan (SO)';

//             AuditLog::record(
//                 'TAMBAH',
//                 'Penjualan',
//                 "Membuat {$msg} baru: {$refNo} (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ')',
//                 'sales',
//                 null,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
//                 'data'    => $sale->load(['contact:id,name', 'items.product:sku,name,unit']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan dokumen: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/sales/{id}/deliver
//     public function deliver(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $sale = Sale::with('items')->lockForUpdate()->findOrFail($id);

//             if ($sale->status !== 'Pesanan') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Status pesanan tidak valid untuk dikirim.'], 422);
//             }

//             $oldData     = $sale->toArray();
//             $totalHPP    = 0;
//             $deliveryLog = [];

//             foreach ($sale->items as $item) {
//                 $product = Product::withTrashed()
//                     ->where('sku', $item->product_sku)
//                     ->lockForUpdate()
//                     ->first();

//                 if (!$product) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => "Master produk dengan SKU {$item->product_sku} tidak ditemukan.",
//                     ], 422);
//                 }

//                 $neededQty = $item->quantity;

//                 $availableStocks = ProductStock::with('warehouse:id,name')
//                     ->where('product_sku', $item->product_sku)
//                     ->where('quantity', '>', 0)
//                     ->orderBy('id', 'asc')
//                     ->lockForUpdate()
//                     ->get();

//                 if ($availableStocks->sum('quantity') < $neededQty) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => 'Stok gabungan seluruh gudang tidak mencukupi untuk produk: ' . ($product->name ?? $item->product_sku),
//                     ], 422);
//                 }

//                 $totalHPP  += ($neededQty * (float) ($product->hpp ?? 0));
//                 $takenNotes = [];

//                 foreach ($availableStocks as $stock) {
//                     if ($neededQty <= 0) {
//                         break;
//                     }
//                     $take             = min($stock->quantity, $neededQty);
//                     $stock->quantity -= $take;
//                     $stock->save();
//                     $neededQty -= $take;

//                     $warehouseName = $stock->warehouse ? $stock->warehouse->name : 'Gudang Unknown';
//                     $takenNotes[]  = "{$take} unit dari {$warehouseName}";
//                 }

//                 $deliveryLog[] = "{$product->name} (" . implode(', ', $takenNotes) . ')';
//             }

//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
//             $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
//             $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!'], 422);
//             }

//             $now         = Carbon::now();
//             $journalCode = $this->generateDocNumber('SJ', $now->toDateString());

//             $sale->update([
//                 'status' => 'Pengiriman',
//                 'notes'  => trim($sale->notes . "\n[No. SJ: {$journalCode}] [AUTO-FIFO] " . implode(' | ', $deliveryLog)),
//             ]);

//             $j1 = Journal::create([
//                 'date'         => $now,
//                 'description'  => "Pengiriman Penjualan SO #{$sale->id} - Surat Jalan: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);

//             $entries = [
//                 ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => $sale->total, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => 0, 'credit' => $sale->total],
//             ];

//             if ($totalHPP > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "HPP Pengiriman SO #{$sale->id} (Surat Jalan: {$journalCode})",
//                     'reference_no' => $journalCode,
//                 ]);
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => $totalHPP, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalHPP];
//             }

//             JournalEntry::insert($entries);

//             AuditLog::record(
//                 'KIRIM',
//                 'Penjualan',
//                 "Memproses Pengiriman (FIFO) untuk " . ($sale->reference_no ?: "SO #{$sale->id}") . " - No. SJ: {$journalCode}",
//                 'sales',
//                 $oldData,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Barang berhasil dikirim dengan Surat Jalan Nomor: ' . $journalCode,
//                 'data'    => $sale,
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pengiriman: ' . $e->getMessage()], 500);
//         }
//     }

//     // POST /api/web/sales/{id}/invoice (DP / Cicilan / Pelunasan Multi-Bank)
//     public function invoice(Request $request, int $id): JsonResponse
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
//             $sale = Sale::lockForUpdate()->findOrFail($id);

//             if (!in_array($sale->status, ['Pengiriman', 'Dibayar Sebagian'], true)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Pengiriman atau Dibayar Sebagian yang dapat menerima pembayaran.'], 422);
//             }

//             $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
//             if ($remaining <= 0) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Tagihan ini sudah lunas sepenuhnya.'], 422);
//             }

//             $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

//             if ($payAmount > ($remaining + 1)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa tagihan.'], 422);
//             }

//             $bankAcc = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);
//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);

//             if (!$bankAcc || !$arAcc) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (12%) tidak ditemukan di CoA.'], 422);
//             }

//             $oldData     = $sale->toArray();
//             $paymentDate = Carbon::parse($validated['due_date']);
//             $journalCode = $this->generateDocNumber('GKP', $validated['due_date']);

//             $newPaidAmount = min((float) $sale->total, (float) $sale->paid_amount + $payAmount);
//             $isFullyPaid   = ($sale->total - $newPaidAmount) <= 1;
//             $paymentType   = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($sale->paid_amount == 0 ? 'DP' : 'Cicilan'));

//             SalePayment::create([
//                 'sale_id'              => $sale->id,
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

//             $sale->update([
//                 'status'               => $isFullyPaid ? 'Tagihan' : 'Dibayar Sebagian',
//                 'paid_amount'          => $newPaidAmount,
//                 'due_date'             => $isFullyPaid ? $validated['due_date'] : $sale->due_date,
//                 'payment_account_code' => $validated['payment_account'],
//                 'notes'                => trim($sale->notes . "\n[{$noteTag} | {$bankAcc->name}] Ref: {$journalCode}"),
//             ]);

//             $j1 = Journal::create([
//                 'date'         => $validated['due_date'],
//                 'description'  => "{$paymentType} Piutang SO #{$sale->id} ({$bankAcc->name}) - Ref: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 ['journal_id' => $j1->id, 'account_code' => $bankAcc->code, 'debit' => $payAmount, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $payAmount],
//             ]);

//             AuditLog::record(
//                 'BAYAR',
//                 'Penjualan',
//                 "Mencatat {$paymentType} Rp " . number_format($payAmount, 0, ',', '.') . " untuk " . ($sale->reference_no ?: "SO #{$sale->id}") . " via {$bankAcc->name} (Ref: {$journalCode})",
//                 'sales',
//                 $oldData,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             $statusMsg = $isFullyPaid
//                 ? "Tagihan LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
//                 : "{$paymentType} sebesar Rp " . number_format($payAmount, 0, ',', '.') . " ke {$bankAcc->name} berhasil dicatat!";

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $statusMsg,
//                 'data'    => $sale->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/sales/deliveries
//     public function showDeliveries(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('deliveries');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $cols = ['id', 'date', 'reference_no', 'contact_id', 'total', 'notes'];

//             $deliveries = Sale::with([
//                 'contact:id,name,address,phone',
//                 'items:id,sale_id,product_sku,quantity,price,sub_total',
//                 'items.product:sku,name,unit',
//             ])
//                 ->where('status', 'Pengiriman')
//                 ->orderByDesc('date')
//                 ->get($cols);

//             $pendingOrders = Sale::with([
//                 'contact:id,name,address,phone',
//                 'items:id,sale_id,product_sku,quantity,price,sub_total',
//                 'items.product:sku,name,unit',
//             ])
//                 ->where('status', 'Pesanan')
//                 ->orderByDesc('date')
//                 ->get($cols);

//             $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);
//             $company    = CompanySetting::orderBy('id', 'asc')->first(['name', 'address', 'phone', 'email']);

//             return [
//                 'deliveries'    => $deliveries,
//                 'pendingOrders' => $pendingOrders,
//                 'warehouses'    => $warehouses,
//                 'company'       => $company,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/invoices
//     public function showInvoices(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('invoices');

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
//             ];

//             $relations = [
//                 'contact:id,name',
//                 'paymentAccount:code,name',
//                 'items:id,sale_id,product_sku,quantity,price,discount,sub_total',
//                 'items.product:sku,name,unit',
//                 'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no',
//                 'payments.paymentAccount:code,name',
//             ];

//             $invoices = Sale::with($relations)
//                 ->where('status', 'Tagihan')
//                 ->orderByDesc('due_date')
//                 ->get($cols);

//             $readyDeliveries = Sale::with($relations)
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
//                 'invoices'        => $invoices,
//                 'readyDeliveries' => $readyDeliveries,
//                 'banks'           => $banks,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/overview
//     public function overview(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('overview');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             // Tidak perlu load items.product karena halaman Overview hanya menampilkan log FIFO
//             $sales = Sale::with('contact:id,name')
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get(['id', 'date', 'reference_no', 'notes', 'contact_id']);

//             $topProducts = SaleItem::select(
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
//                 $monthlyQtyMap = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
//                     ->where('sale_items.product_sku', $topProductSku)
//                     ->where('sales.date', '>=', $sixMonthsStart)
//                     ->where('sales.date', '<', $nextMonthStart)
//                     ->select(
//                         DB::raw("DATE_FORMAT(sales.date, '%Y-%m') as ym"),
//                         DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty')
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
//                 'sales'       => $sales,
//                 'topProducts' => $topProducts,
//                 'predictions' => $predictions,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/efaktur
//     public function exportEfaktur()
//     {
//         $sales = Sale::with([
//             'contact:id,name,address',
//             'items:id,sale_id,product_sku,quantity,price,discount,tax_rate,tax_amount',
//             'items.product:sku,name',
//         ])
//             ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian', 'Tagihan', 'Selesai'])
//             ->where('total_tax', '>', 0)
//             ->orderByDesc('date')
//             ->get(['id', 'date', 'reference_no', 'contact_id', 'total', 'total_tax']);

//         $headers = [
//             'Content-type'        => 'text/csv',
//             'Content-Disposition' => 'attachment; filename=eFaktur_Keluaran_' . Carbon::now()->format('Ymd') . '.csv',
//             'Pragma'              => 'no-cache',
//             'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//             'Expires'             => '0',
//         ];

//         $callback = function () use ($sales) {
//             $file = fopen('php://output', 'w');
//             fputcsv($file, ['FK', 'KD_JENIS_TRANSAKSI', 'FG_PENGGANTI', 'NOMOR_FAKTUR', 'MASA_PAJAK', 'TAHUN_PAJAK', 'TANGGAL_FAKTUR', 'NPWP', 'NAMA', 'ALAMAT_LENGKAP', 'JUMLAH_DPP', 'JUMLAH_PPN', 'JUMLAH_PPNBM', 'ID_KETERANGAN_TAMBAHAN', 'FG_UANG_MUKA', 'UANG_MUKA_DPP', 'UANG_MUKA_PPN', 'UANG_MUKA_PPNBM', 'REFERENSI']);
//             fputcsv($file, ['OF', 'KODE_OBJEK', 'NAMA', 'HARGA_SATUAN', 'JUMLAH_BARANG', 'TOTAL_HARGA', 'DISKON', 'DPP', 'PPN', 'TARIF_PPNBM', 'PPNBM']);

//             foreach ($sales as $sale) {
//                 $date     = Carbon::parse($sale->date);
//                 $dppTotal = $sale->total - $sale->total_tax;
//                 fputcsv($file, [
//                     'FK', '01', '0', str_replace('/', '', (string) $sale->reference_no), $date->month, $date->year, $date->format('d/m/Y'),
//                     '00.000.000.0-000.000', $sale->contact->name ?? '-', $sale->contact->address ?? '-',
//                     $dppTotal, $sale->total_tax, 0, '', '0', 0, 0, 0, $sale->reference_no,
//                 ]);
//                 foreach ($sale->items as $item) {
//                     if ($item->tax_rate > 0) {
//                         $bruto  = $item->quantity * $item->price;
//                         $diskon = (float) ($item->discount ?? 0);
//                         fputcsv($file, [
//                             'OF', $item->product_sku, $item->product->name ?? $item->product_sku,
//                             $item->price, $item->quantity, $bruto, $diskon, $bruto - $diskon, $item->tax_amount, 0, 0,
//                         ]);
//                     }
//                 }
//             }
//             fclose($file);
//         };

//         return response()->stream($callback, 200, $headers);
//     }

//     // POST /api/web/sales/{id}/approve
//     public function approve(Request $request, int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);
//         $user = $request->user();

//         if (!$this->canApproveOrReject($user)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak! Role Anda tidak memiliki izin untuk menyetujui dokumen ini.',
//             ], 403);
//         }

//         if ($sale->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
//         }

//         $oldData  = $sale->toArray();
//         $approver = $user->full_name ?: $user->name;

//         $sale->update([
//             'status' => 'Pesanan',
//             'notes'  => trim($sale->notes . "\n[DISETUJUI] Oleh: {$approver} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         AuditLog::record(
//             'APPROVE',
//             'Penjualan',
//             "Menyetujui Pesanan Penjualan: " . ($sale->reference_no ?: "SO #{$sale->id}"),
//             'sales',
//             $oldData,
//             $sale->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) berhasil DISETUJUI dan siap dikirim oleh Gudang.', 'data' => $sale]);
//     }

//     // POST /api/web/sales/{id}/reject
//     public function reject(Request $request, int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);
//         $user = $request->user();

//         if (!$this->canApproveOrReject($user)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak! Role Anda tidak memiliki izin untuk menolak dokumen ini.',
//             ], 403);
//         }

//         if ($sale->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Menunggu Persetujuan yang dapat ditolak.'], 422);
//         }

//         $oldData  = $sale->toArray();
//         $rejecter = $user->full_name ?: $user->name;

//         $sale->update([
//             'status' => 'Ditolak',
//             'notes'  => trim($sale->notes . "\n[DITOLAK] Oleh: {$rejecter} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         AuditLog::record(
//             'TOLAK',
//             'Penjualan',
//             "Menolak Pesanan Penjualan: " . ($sale->reference_no ?: "SO #{$sale->id}"),
//             'sales',
//             $oldData,
//             $sale->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) telah DITOLAK secara permanen.', 'data' => $sale]);
//     }

//     // POST /api/web/sales/{id}/return
//     public function processReturn(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $sale = Sale::with('items')->lockForUpdate()->findOrFail($id);

//             if (!in_array($sale->status, ['Pengiriman', 'Tagihan', 'Selesai', 'Dibayar Sebagian'], true)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Hanya pesanan yang sudah terkirim yang dapat diproses retur.'], 422);
//             }

//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
//             $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
//             $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
//                 ], 422);
//             }

//             $oldData  = $sale->toArray();
//             $totalHPP = 0;

//             foreach ($sale->items as $item) {
//                 $product = Product::withTrashed()
//                     ->where('sku', $item->product_sku)
//                     ->lockForUpdate()
//                     ->first();

//                 $stock = ProductStock::firstOrCreate(
//                     ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $item->product_sku],
//                     ['quantity' => 0]
//                 );
//                 $stock->quantity += $item->quantity;
//                 $stock->save();

//                 $totalHPP += ($item->quantity * (float) ($product->hpp ?? 0));
//             }

//             $now     = Carbon::now();
//             $retCode = $this->generateDocNumber('RET', $now->toDateString());

//             $j1 = Journal::create([
//                 'date'         => $now,
//                 'description'  => "Retur Penjualan (Credit Note) SO #{$sale->id} - {$validated['reason']}",
//                 'reference_no' => $retCode,
//             ]);

//             $entries = [
//                 ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => $sale->total, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $sale->total],
//             ];

//             if ($totalHPP > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "Pembalikan HPP Retur SO #{$sale->id}",
//                     'reference_no' => $retCode,
//                 ]);
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => $totalHPP, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalHPP];
//             }

//             JournalEntry::insert($entries);

//             $sale->update([
//                 'status' => 'Diretur',
//                 'notes'  => trim($sale->notes . "\n[RETUR] {$validated['reason']} (No. Dokumen: {$retCode})"),
//             ]);

//             AuditLog::record(
//                 'MENGEMBALIKAN',
//                 'Penjualan',
//                 "Memproses Retur Penjualan penuh untuk " . ($sale->reference_no ?: "SO #{$sale->id}") . " (No. Retur: {$retCode}) - {$validated['reason']}",
//                 'sales',
//                 $oldData,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json(['status' => 'success', 'message' => 'Retur Penjualan (Credit Note) berhasil diproses!', 'data' => $sale]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/sales/aging
//     public function receivableAging(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('aging');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $unpaidSales = Sale::with([
//                 'contact:id,name,phone',
//                 'items:id,sale_id,product_sku,quantity',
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

//             foreach ($unpaidSales as $sale) {
//                 $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
//                 if ($remaining <= 0) {
//                     continue;
//                 }

//                 $dueDate     = Carbon::parse($sale->due_date)->startOfDay();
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
//                     'id'           => $sale->id,
//                     'reference_no' => $sale->reference_no ?: 'SO #' . $sale->id,
//                     'customer'     => $sale->contact->name ?? '-',
//                     'phone'        => $sale->contact->phone ?? '',
//                     'due_date'     => $sale->due_date,
//                     'total'        => $remaining,
//                     'category'     => $category,
//                     'days_overdue' => $daysOverdue,
//                     'items'        => $sale->items,
//                 ];
//             }

//             return [
//                 'agingData'    => $agingData,
//                 'details'      => $details,
//                 'totalPiutang' => array_sum($agingData),
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/sales/{id}/convert
//     public function convertToSo(int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);

//         if ($sale->status !== 'Penawaran') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran yang dapat diubah ke SO.'], 422);
//         }

//         $oldData = $sale->toArray();
//         $refNo   = $this->generateDocNumber('SO', Carbon::now()->toDateString());

//         $sale->update([
//             'status'       => 'Menunggu Persetujuan',
//             'reference_no' => $refNo,
//             'notes'        => trim($sale->notes . "\n[Sistem] Klien Setuju. Diubah dari Draf Penawaran ke SO pada " . Carbon::now()->format('d/m/Y')),
//         ]);

//         AuditLog::record(
//             'UBAH',
//             'Penjualan',
//             "Mengonversi Draf Penawaran menjadi SO: {$refNo}",
//             'sales',
//             $oldData,
//             $sale->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Penawaran berhasil diubah menjadi Pesanan Penjualan resmi (Menunggu Persetujuan).',
//             'data'    => $sale,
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
// use App\Models\Sale;
// use App\Models\SaleDelivery;
// use App\Models\SaleDeliveryItem;
// use App\Models\SaleItem;
// use App\Models\SalePayment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class SaleController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_sales_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_sales_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::put('api_web_products_ver', (int) Cache::get('api_web_products_ver', 1) + 1, now()->addDays(7));
//         Cache::put('api_web_inventory_ver', (int) Cache::get('api_web_inventory_ver', 1) + 1, now()->addDays(7));
//         Cache::forget('api_web_approvals_v1');
//         Cache::forget('api_web_dashboard_v2');
//         Cache::forget('api_web_global_notifications_v2');
//     }

//     private function canApproveOrReject($user): bool
//     {
//         if (!$user) {
//             return false;
//         }

//         if (in_array($user->role, ['Direktur', 'Admin', 'Developer', 'HEAD/SPV'], true)) {
//             return true;
//         }

//         return CompanySetting::canAction($user->role, 'Persetujuan', 'U');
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

//         if ($type === 'SO' || $type === 'QT') {
//             $latestDoc = Sale::where('date', '>=', $startOfMonth)
//                 ->where('date', '<', $nextMonthStart)
//                 ->where('reference_no', 'LIKE', '%' . $suffix)
//                 ->orderByDesc('id')
//                 ->first(['reference_no']);
//         } elseif ($type === 'SJ') {
//             $latestDoc = SaleDelivery::where('delivery_date', '>=', $startOfMonth)
//                 ->where('delivery_date', '<', $nextMonthStart)
//                 ->where('sj_number', 'LIKE', '%' . $suffix)
//                 ->orderByDesc('id')
//                 ->first(['sj_number as reference_no']);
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

//     private function syncSaleStatuses(Sale $sale): void
//     {
//         $sale->load('items');

//         $totalOrdered   = (int) $sale->items->sum('quantity');
//         $totalDelivered = (int) $sale->items->sum('delivered_qty');

//         if ($totalDelivered <= 0) {
//             $deliveryStatus = 'Belum Dikirim';
//         } elseif ($totalDelivered < $totalOrdered) {
//             $deliveryStatus = 'Dikirim Sebagian';
//         } else {
//             $deliveryStatus = 'Terkirim Penuh';
//         }

//         $remainingPay = max(0, (float) $sale->total - (float) $sale->paid_amount);
//         if ($remainingPay <= 1 && (float) $sale->total > 0) {
//             $paymentStatus = 'Lunas';
//         } elseif ((float) $sale->paid_amount > 0) {
//             $paymentStatus = 'Dibayar Sebagian';
//         } else {
//             $paymentStatus = 'Belum Dibayar';
//         }

//         // Sinkronisasi kolom status utama agar kompatibel dengan seluruh modul lain
//         if ($sale->status !== 'Diretur' && $sale->status !== 'Ditolak') {
//             if ($paymentStatus === 'Lunas' && $deliveryStatus === 'Terkirim Penuh') {
//                 $mainStatus = 'Selesai';
//             } elseif ($paymentStatus === 'Lunas') {
//                 $mainStatus = 'Tagihan';
//             } elseif ($paymentStatus === 'Dibayar Sebagian') {
//                 $mainStatus = 'Dibayar Sebagian';
//             } elseif ($deliveryStatus !== 'Belum Dikirim') {
//                 $mainStatus = 'Pengiriman';
//             } else {
//                 $mainStatus = 'Pesanan';
//             }
//         } else {
//             $mainStatus = $sale->status;
//         }

//         $sale->update([
//             'status'          => $mainStatus,
//             'payment_status'  => $paymentStatus,
//             'delivery_status' => $deliveryStatus,
//         ]);
//     }

//     // GET /api/web/sales
//     public function index(Request $request): JsonResponse
//     {
//         $status = (string) $request->query('status', '');
//         $key    = $this->cacheKey('index_' . ($status !== '' ? md5($status) : 'all'));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($status) {
//             $query = Sale::with([
//                 'contact:id,name',
//                 'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,tax_rate,sub_total',
//                 'items.product:sku,name,unit',
//                 'paymentAccount:code,name',
//             ])
//                 ->orderByDesc('date')
//                 ->orderByDesc('id');

//             if ($status !== '') {
//                 $query->where('status', $status);
//             }

//             $sales = $query->get([
//                 'id',
//                 'date',
//                 'due_date',
//                 'reference_no',
//                 'contact_id',
//                 'payment_account_code',
//                 'total',
//                 'paid_amount',
//                 'status',
//                 'payment_status',
//                 'delivery_status',
//             ]);

//             $nextDocNumber = $this->generateDocNumber('SO', Carbon::now()->toDateString());
//             $customers     = Contact::where('type', 'Customer')
//                 ->orderBy('name', 'asc')
//                 ->get(['id', 'name']);

//             $products = Product::query()
//                 ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
//                 ->select(
//                     'products.sku',
//                     'products.name',
//                     'products.unit',
//                     'products.sell_price',
//                     DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
//                 )
//                 ->groupBy('products.sku', 'products.name', 'products.unit', 'products.sell_price')
//                 ->orderBy('products.name', 'asc')
//                 ->get();

//             return [
//                 'sales'         => $sales,
//                 'nextDocNumber' => $nextDocNumber,
//                 'customers'     => $customers,
//                 'products'      => $products,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/{id}
//     public function show(int $id): JsonResponse
//     {
//         $sale = Sale::with([
//             'contact:id,name,phone,address',
//             'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,tax_rate,sub_total',
//             'items.product:sku,name,unit',
//             'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//             'payments.paymentAccount:code,name',
//             'deliveryItems.delivery:id,sj_number,delivery_date,driver_info,status',
//         ])->findOrFail($id);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $sale,
//         ]);
//     }

//     // POST /api/web/sales
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'                => 'required|date',
//             'due_date'            => 'nullable|date',
//             'contact_id'          => 'required|exists:contacts,id',
//             'notes'               => 'nullable|string',
//             'action'              => 'nullable|in:so,quotation',
//             'items'               => 'required|array|min:1',
//             'items.*.product_sku' => 'required|exists:products,sku',
//             'items.*.quantity'    => 'required|integer|min:1',
//             'items.*.price'       => 'required|numeric|min:0',
//             'items.*.discount'    => 'nullable|numeric|min:0',
//             'items.*.tax_rate'    => 'required|integer|in:0,11,12',
//         ]);

//         DB::beginTransaction();
//         try {
//             $action = $validated['action'] ?? 'so';
//             $prefix = ($action === 'quotation') ? 'QT' : 'SO';
//             $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
//             $refNo  = $this->generateDocNumber($prefix, $validated['date']);

//             $sale = Sale::create([
//                 'date'            => $validated['date'],
//                 'due_date'        => $validated['due_date'] ?? $validated['date'],
//                 'reference_no'    => $refNo,
//                 'contact_id'      => $validated['contact_id'],
//                 'status'          => $status,
//                 'payment_status'  => 'Belum Dibayar',
//                 'delivery_status' => 'Belum Dikirim',
//                 'notes'           => $validated['notes'] ?? '',
//                 'total'           => 0,
//                 'paid_amount'     => 0,
//                 'total_tax'       => 0,
//                 'total_discount'  => 0,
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
//                     'sale_id'       => $sale->id,
//                     'product_sku'   => $item['product_sku'],
//                     'quantity'      => $item['quantity'],
//                     'delivered_qty' => 0,
//                     'price'         => $item['price'],
//                     'discount'      => $discount,
//                     'tax_rate'      => $item['tax_rate'],
//                     'tax_amount'    => $taxAmount,
//                     'sub_total'     => $subTotal,
//                 ];

//                 Product::where('sku', $item['product_sku'])->update(['sell_price' => $item['price']]);
//             }

//             SaleItem::insert($rowsToInsert);

//             $sale->update([
//                 'total'          => $grandTotal,
//                 'total_tax'      => $grandTax,
//                 'total_discount' => $grandDiscount,
//             ]);

//             $msg = ($action === 'quotation') ? 'Draf Penawaran (Quotation)' : 'Pesanan Penjualan (SO)';

//             AuditLog::record(
//                 'TAMBAH',
//                 'Penjualan',
//                 "Membuat {$msg} baru: {$refNo} (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ')',
//                 'sales',
//                 null,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
//                 'data'    => $sale->load(['contact:id,name', 'items.product:sku,name,unit']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan dokumen: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     /**
//      * POST /api/web/sales/deliveries
//      * Membuat 1 Surat Jalan (SJ) untuk 1 Pelanggan yang menampung 1 atau beberapa Invoice
//      * dengan kuantitas parsial per item (FIFO lintas gudang).
//      */
//     public function deliver(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'contact_id'           => 'required|exists:contacts,id',
//             'delivery_date'        => 'nullable|date',
//             'driver_info'          => 'nullable|string|max:150',
//             'notes'                => 'nullable|string|max:500',
//             'items'                => 'required|array|min:1',
//             'items.*.sale_id'      => 'required|exists:sales,id',
//             'items.*.sale_item_id' => 'required|exists:sale_items,id',
//             'items.*.quantity'     => 'required|integer|min:1',
//         ]);

//         DB::beginTransaction();
//         try {
//             $contactId    = (int) $validated['contact_id'];
//             $deliveryDate = $validated['delivery_date'] ?? Carbon::now()->toDateString();
//             $now          = Carbon::now();
//             $sjNumber     = $this->generateDocNumber('SJ', $deliveryDate);

//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
//             $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
//             $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
//                 ], 422);
//             }

//             $delivery = SaleDelivery::create([
//                 'sj_number'     => $sjNumber,
//                 'contact_id'    => $contactId,
//                 'delivery_date' => $deliveryDate,
//                 'driver_info'   => $validated['driver_info'] ?? null,
//                 'notes'         => $validated['notes'] ?? null,
//                 'status'        => 'Terkirim',
//                 'created_by'    => $request->user()?->id,
//             ]);

//             $totalDeliveredRevenue = 0;
//             $totalDeliveredHpp     = 0;
//             $touchedSaleIds        = [];
//             $logsBySale            = [];

//             foreach ($validated['items'] as $reqItem) {
//                 $saleId     = (int) $reqItem['sale_id'];
//                 $saleItemId = (int) $reqItem['sale_item_id'];
//                 $sendQty    = (int) $reqItem['quantity'];

//                 $sale = Sale::lockForUpdate()->findOrFail($saleId);

//                 if ((int) $sale->contact_id !== $contactId) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => '1 Surat Jalan hanya dapat menampung Invoice dari 1 Pelanggan yang sama.',
//                     ], 422);
//                 }

//                 if (in_array($sale->status, ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'], true)) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => 'Dokumen ' . ($sale->reference_no ?: "SO #{$sale->id}") . ' tidak valid untuk dikirim.',
//                     ], 422);
//                 }

//                 $saleItem = SaleItem::where('id', $saleItemId)
//                     ->where('sale_id', $saleId)
//                     ->lockForUpdate()
//                     ->firstOrFail();

//                 $remainingQty = max(0, (int) $saleItem->quantity - (int) $saleItem->delivered_qty);
//                 if ($sendQty > $remainingQty) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => "Kuantitas kirim ({$sendQty}) melebihi sisa item ({$remainingQty}) pada " . ($sale->reference_no ?: "SO #{$sale->id}"),
//                     ], 422);
//                 }

//                 $product = Product::withTrashed()
//                     ->where('sku', $saleItem->product_sku)
//                     ->lockForUpdate()
//                     ->first();

//                 if (!$product) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => "Master produk {$saleItem->product_sku} tidak ditemukan.",
//                     ], 422);
//                 }

//                 // Alokasi stok FIFO lintas gudang
//                 $availableStocks = ProductStock::with('warehouse:id,name')
//                     ->where('product_sku', $saleItem->product_sku)
//                     ->where('quantity', '>', 0)
//                     ->orderBy('id', 'asc')
//                     ->lockForUpdate()
//                     ->get();

//                 if ($availableStocks->sum('quantity') < $sendQty) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => 'Stok gabungan seluruh gudang tidak mencukupi untuk produk: ' . ($product->name ?? $saleItem->product_sku),
//                     ], 422);
//                 }

//                 $needed     = $sendQty;
//                 $takenNotes = [];
//                 foreach ($availableStocks as $stock) {
//                     if ($needed <= 0) {
//                         break;
//                     }
//                     $take             = min($stock->quantity, $needed);
//                     $stock->quantity -= $take;
//                     $stock->save();
//                     $needed -= $take;

//                     $whName       = $stock->warehouse ? $stock->warehouse->name : 'Gudang Utama';
//                     $takenNotes[] = "{$take} unit dari {$whName}";
//                 }

//                 $whLog      = "{$product->name} (" . implode(', ', $takenNotes) . ')';
//                 $unitHpp    = (float) ($product->hpp ?? 0);
//                 $itemHpp    = $sendQty * $unitHpp;
//                 $prevQty    = (int) $saleItem->delivered_qty;
//                 $newDeliv   = $prevQty + $sendQty;
//                 $itemTotal  = (float) $saleItem->sub_total;
//                 $prevRev    = $saleItem->quantity > 0 ? round(($prevQty / $saleItem->quantity) * $itemTotal, 2) : 0;
//                 $itemRev    = ($newDeliv >= $saleItem->quantity)
//                     ? max(0, $itemTotal - $prevRev)
//                     : round(($sendQty / $saleItem->quantity) * $itemTotal, 2);

//                 $totalDeliveredHpp     += $itemHpp;
//                 $totalDeliveredRevenue += $itemRev;

//                 SaleDeliveryItem::create([
//                     'sale_delivery_id' => $delivery->id,
//                     'sale_id'          => $saleId,
//                     'sale_item_id'     => $saleItemId,
//                     'product_sku'      => $saleItem->product_sku,
//                     'quantity'         => $sendQty,
//                     'hpp_unit'         => $unitHpp,
//                     'warehouse_log'    => $whLog,
//                 ]);

//                 $saleItem->update(['delivered_qty' => $newDeliv]);

//                 $touchedSaleIds[$saleId] = true;
//                 $logsBySale[$saleId][]   = $whLog;
//             }

//             // Perbarui status & catatan masing-masing Invoice yang ikut dimuat
//             $invoiceRefs = [];
//             foreach (array_keys($touchedSaleIds) as $sId) {
//                 $saleToSync = Sale::lockForUpdate()->findOrFail($sId);
//                 $saleToSync->update([
//                     'notes' => trim($saleToSync->notes . "\n[No. SJ: {$sjNumber}] [AUTO-FIFO] " . implode(' | ', $logsBySale[$sId])),
//                 ]);
//                 $this->syncSaleStatuses($saleToSync);
//                 $invoiceRefs[] = $saleToSync->reference_no ?: "SO #{$saleToSync->id}";
//             }

//             $invSummary = implode(', ', $invoiceRefs);

//             // Jurnal 1: Piutang & Pendapatan proporsional atas barang yang dikirim
//             $entries = [];
//             if ($totalDeliveredRevenue > 0) {
//                 $j1 = Journal::create([
//                     'date'         => $deliveryDate,
//                     'description'  => "Pengiriman Surat Jalan {$sjNumber} ({$invSummary})",
//                     'reference_no' => $sjNumber,
//                 ]);
//                 $entries[] = ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => $totalDeliveredRevenue, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => 0, 'credit' => $totalDeliveredRevenue];
//             }

//             // Jurnal 2: HPP & Persediaan proporsional atas barang yang keluar gudang
//             if ($totalDeliveredHpp > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $deliveryDate,
//                     'description'  => "HPP Pengiriman Surat Jalan {$sjNumber} ({$invSummary})",
//                     'reference_no' => $sjNumber,
//                 ]);
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => $totalDeliveredHpp, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalDeliveredHpp];
//             }

//             if (!empty($entries)) {
//                 JournalEntry::insert($entries);
//             }

//             AuditLog::record(
//                 'KIRIM',
//                 'Penjualan',
//                 "Membuat Surat Jalan {$sjNumber} untuk {$invSummary}",
//                 'sale_deliveries',
//                 null,
//                 $delivery->load('items')->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Surat Jalan {$sjNumber} berhasil dibuat untuk {$invSummary}!",
//                 'data'    => $delivery->load(['contact:id,name,address,phone', 'items.product:sku,name,unit', 'items.sale:id,reference_no']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses Surat Jalan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // Legacy single-SO endpoint (jika masih dipanggil dari klien lama)
//     public function deliverSingleLegacy(int $id): JsonResponse
//     {
//         $sale = Sale::with('items')->findOrFail($id);
//         $itemsPayload = $sale->items
//             ->map(fn($it) => [
//                 'sale_id'      => $sale->id,
//                 'sale_item_id' => $it->id,
//                 'quantity'     => max(0, (int) $it->quantity - (int) $it->delivered_qty),
//             ])
//             ->filter(fn($r) => $r['quantity'] > 0)
//             ->values()
//             ->all();

//         $subReq = new Request([
//             'contact_id' => $sale->contact_id,
//             'items'      => $itemsPayload,
//         ]);
//         $subReq->setUserResolver(fn() => request()->user());

//         return $this->deliver($subReq);
//     }

//     /**
//      * POST /api/web/sales/deliveries/{id}/return
//      * Retur per dokumen Surat Jalan (mengembalikan stok ke gudang & mengurangi delivered_qty pada Invoice terkait)
//      */
//     public function returnDelivery(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $delivery = SaleDelivery::with(['items.saleItem', 'items.sale'])->lockForUpdate()->findOrFail($id);

//             if ($delivery->status === 'Diretur') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Surat Jalan ini sudah pernah diretur.'], 422);
//             }

//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
//             $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
//             $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
//                 ], 422);
//             }

//             $oldData        = $delivery->toArray();
//             $totalRevReturn = 0;
//             $totalHppReturn = 0;
//             $touchedSaleIds = [];

//             foreach ($delivery->items as $dItem) {
//                 $stock = ProductStock::firstOrCreate(
//                     ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $dItem->product_sku],
//                     ['quantity' => 0]
//                 );
//                 $stock->quantity += $dItem->quantity;
//                 $stock->save();

//                 $totalHppReturn += ($dItem->quantity * (float) $dItem->hpp_unit);

//                 if ($dItem->saleItem) {
//                     $sItem       = SaleItem::lockForUpdate()->find($dItem->sale_item_id);
//                     $propRevenue = $sItem && $sItem->quantity > 0
//                         ? round(($dItem->quantity / $sItem->quantity) * (float) $sItem->sub_total, 2)
//                         : 0;
//                     $totalRevReturn += $propRevenue;

//                     if ($sItem) {
//                         $sItem->update([
//                             'delivered_qty' => max(0, (int) $sItem->delivered_qty - (int) $dItem->quantity),
//                         ]);
//                     }
//                 }

//                 $touchedSaleIds[$dItem->sale_id] = true;
//             }

//             $now     = Carbon::now();
//             $retCode = $this->generateDocNumber('RET', $now->toDateString());
//             $entries = [];

//             if ($totalRevReturn > 0) {
//                 $j1 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "Retur Surat Jalan {$delivery->sj_number} - {$validated['reason']}",
//                     'reference_no' => $retCode,
//                 ]);
//                 $entries[] = ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => $totalRevReturn, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $totalRevReturn];
//             }

//             if ($totalHppReturn > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "Pembalikan HPP Retur {$delivery->sj_number}",
//                     'reference_no' => $retCode,
//                 ]);
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => $totalHppReturn, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalHppReturn];
//             }

//             if (!empty($entries)) {
//                 JournalEntry::insert($entries);
//             }

//             $delivery->update([
//                 'status' => 'Diretur',
//                 'notes'  => trim(($delivery->notes ?? '') . "\n[RETUR] {$validated['reason']} (No. Retur: {$retCode})"),
//             ]);

//             foreach (array_keys($touchedSaleIds) as $sId) {
//                 $saleToSync = Sale::lockForUpdate()->find($sId);
//                 if ($saleToSync) {
//                     $saleToSync->update([
//                         'notes' => trim($saleToSync->notes . "\n[RETUR SJ {$delivery->sj_number}] {$validated['reason']} ({$retCode})"),
//                     ]);
//                     $this->syncSaleStatuses($saleToSync);
//                 }
//             }

//             AuditLog::record(
//                 'MENGEMBALIKAN',
//                 'Penjualan',
//                 "Memproses Retur Surat Jalan {$delivery->sj_number} (No. Retur: {$retCode}) - {$validated['reason']}",
//                 'sale_deliveries',
//                 $oldData,
//                 $delivery->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Retur Surat Jalan {$delivery->sj_number} berhasil diproses!",
//                 'data'    => $delivery,
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses retur Surat Jalan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/sales/{id}/invoice (DP / Cicilan / Pelunasan Multi-Bank — Invoice Dulu Baru SJ)
//     public function invoice(Request $request, int $id): JsonResponse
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
//             $sale = Sale::lockForUpdate()->findOrFail($id);

//             if (in_array($sale->status, ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'], true)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Dokumen belum disetujui atau sudah dibatalkan.'], 422);
//             }

//             $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
//             if ($remaining <= 0 || $sale->payment_status === 'Lunas') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Tagihan ini sudah lunas sepenuhnya.'], 422);
//             }

//             $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

//             if ($payAmount > ($remaining + 1)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa tagihan.'], 422);
//             }

//             $bankAcc = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);
//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);

//             if (!$bankAcc || !$arAcc) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (12%) tidak ditemukan di CoA.'], 422);
//             }

//             $oldData     = $sale->toArray();
//             $paymentDate = Carbon::parse($validated['due_date']);
//             $journalCode = $this->generateDocNumber('GKP', $validated['due_date']);

//             $newPaidAmount = min((float) $sale->total, (float) $sale->paid_amount + $payAmount);
//             $isFullyPaid   = ($sale->total - $newPaidAmount) <= 1;
//             $paymentType   = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($sale->paid_amount == 0 ? 'DP' : 'Cicilan'));

//             SalePayment::create([
//                 'sale_id'              => $sale->id,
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

//             $sale->update([
//                 'paid_amount'          => $newPaidAmount,
//                 'due_date'             => $isFullyPaid ? $validated['due_date'] : $sale->due_date,
//                 'payment_account_code' => $validated['payment_account'],
//                 'notes'                => trim($sale->notes . "\n[{$noteTag} | {$bankAcc->name}] Ref: {$journalCode}"),
//             ]);

//             $this->syncSaleStatuses($sale);

//             $j1 = Journal::create([
//                 'date'         => $validated['due_date'],
//                 'description'  => "{$paymentType} Invoice " . ($sale->reference_no ?: "SO #{$sale->id}") . " ({$bankAcc->name}) - Ref: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 ['journal_id' => $j1->id, 'account_code' => $bankAcc->code, 'debit' => $payAmount, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $payAmount],
//             ]);

//             AuditLog::record(
//                 'BAYAR',
//                 'Penjualan',
//                 "Mencatat {$paymentType} Rp " . number_format($payAmount, 0, ',', '.') . " untuk " . ($sale->reference_no ?: "SO #{$sale->id}") . " via {$bankAcc->name} (Ref: {$journalCode})",
//                 'sales',
//                 $oldData,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             $statusMsg = $isFullyPaid
//                 ? "Tagihan LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
//                 : "{$paymentType} sebesar Rp " . number_format($payAmount, 0, ',', '.') . " ke {$bankAcc->name} berhasil dicatat!";

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $statusMsg,
//                 'data'    => $sale->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/sales/deliveries
//     public function showDeliveries(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('deliveries_v2');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $deliveries = SaleDelivery::with([
//                 'contact:id,name,address,phone',
//                 'items:id,sale_delivery_id,sale_id,sale_item_id,product_sku,quantity,warehouse_log',
//                 'items.product:sku,name,unit',
//                 'items.sale:id,reference_no,date,payment_status',
//             ])
//                 ->orderByDesc('delivery_date')
//                 ->orderByDesc('id')
//                 ->get();

//             // Daftar Invoice aktif milik pelanggan yang masih memiliki sisa kuantitas belum terkirim
//             $eligibleInvoices = Sale::with([
//                 'contact:id,name,address,phone',
//                 'items:id,sale_id,product_sku,quantity,delivered_qty,price,sub_total',
//                 'items.product:sku,name,unit',
//             ])
//                 ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//                 ->where('delivery_status', '!=', 'Terkirim Penuh')
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->get([
//                     'id',
//                     'date',
//                     'due_date',
//                     'reference_no',
//                     'contact_id',
//                     'total',
//                     'paid_amount',
//                     'status',
//                     'payment_status',
//                     'delivery_status',
//                 ]);

//             $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);
//             $company    = CompanySetting::orderBy('id', 'asc')->first(['name', 'address', 'phone', 'email']);

//             return [
//                 'deliveries'       => $deliveries,
//                 'eligibleInvoices' => $eligibleInvoices,
//                 'warehouses'       => $warehouses,
//                 'company'          => $company,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/invoices (Invoice dulu baru SJ: menampilkan semua SO disetujui)
//     public function showInvoices(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('invoices_v2');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $cols = [
//                 'id',
//                 'date',
//                 'reference_no',
//                 'contact_id',
//                 'due_date',
//                 'total',
//                 'paid_amount',
//                 'status',
//                 'payment_status',
//                 'delivery_status',
//                 'payment_account_code',
//             ];

//             $relations = [
//                 'contact:id,name',
//                 'paymentAccount:code,name',
//                 'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,sub_total',
//                 'items.product:sku,name,unit',
//                 'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no',
//                 'payments.paymentAccount:code,name',
//             ];

//             $invoices = Sale::with($relations)
//                 ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//                 ->where('payment_status', 'Lunas')
//                 ->orderByDesc('due_date')
//                 ->orderByDesc('id')
//                 ->get($cols);

//             $readyDeliveries = Sale::with($relations)
//                 ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//                 ->where('payment_status', '!=', 'Lunas')
//                 ->orderBy('due_date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->get($cols);

//             $banks = Account::where(function ($query) {
//                 $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//             })
//                 ->where('is_header', false)
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             return [
//                 'invoices'        => $invoices,
//                 'readyDeliveries' => $readyDeliveries,
//                 'banks'           => $banks,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/overview
//     public function overview(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('overview');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $sales = Sale::with('contact:id,name')
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get(['id', 'date', 'reference_no', 'notes', 'contact_id']);

//             $topProducts = SaleItem::select(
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

//                 $monthlyQtyMap = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
//                     ->where('sale_items.product_sku', $topProductSku)
//                     ->where('sales.date', '>=', $sixMonthsStart)
//                     ->where('sales.date', '<', $nextMonthStart)
//                     ->select(
//                         DB::raw("DATE_FORMAT(sales.date, '%Y-%m') as ym"),
//                         DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty')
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
//                 'sales'       => $sales,
//                 'topProducts' => $topProducts,
//                 'predictions' => $predictions,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/efaktur
//     public function exportEfaktur()
//     {
//         $sales = Sale::with([
//             'contact:id,name,address',
//             'items:id,sale_id,product_sku,quantity,price,discount,tax_rate,tax_amount',
//             'items.product:sku,name',
//         ])
//             ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//             ->where('total_tax', '>', 0)
//             ->orderByDesc('date')
//             ->get(['id', 'date', 'reference_no', 'contact_id', 'total', 'total_tax']);

//         $headers = [
//             'Content-type'        => 'text/csv',
//             'Content-Disposition' => 'attachment; filename=eFaktur_Keluaran_' . Carbon::now()->format('Ymd') . '.csv',
//             'Pragma'              => 'no-cache',
//             'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//             'Expires'             => '0',
//         ];

//         $callback = function () use ($sales) {
//             $file = fopen('php://output', 'w');
//             fputcsv($file, ['FK', 'KD_JENIS_TRANSAKSI', 'FG_PENGGANTI', 'NOMOR_FAKTUR', 'MASA_PAJAK', 'TAHUN_PAJAK', 'TANGGAL_FAKTUR', 'NPWP', 'NAMA', 'ALAMAT_LENGKAP', 'JUMLAH_DPP', 'JUMLAH_PPN', 'JUMLAH_PPNBM', 'ID_KETERANGAN_TAMBAHAN', 'FG_UANG_MUKA', 'UANG_MUKA_DPP', 'UANG_MUKA_PPN', 'UANG_MUKA_PPNBM', 'REFERENSI']);
//             fputcsv($file, ['OF', 'KODE_OBJEK', 'NAMA', 'HARGA_SATUAN', 'JUMLAH_BARANG', 'TOTAL_HARGA', 'DISKON', 'DPP', 'PPN', 'TARIF_PPNBM', 'PPNBM']);

//             foreach ($sales as $sale) {
//                 $date     = Carbon::parse($sale->date);
//                 $dppTotal = $sale->total - $sale->total_tax;
//                 fputcsv($file, [
//                     'FK', '01', '0', str_replace('/', '', (string) $sale->reference_no), $date->month, $date->year, $date->format('d/m/Y'),
//                     '00.000.000.0-000.000', $sale->contact->name ?? '-', $sale->contact->address ?? '-',
//                     $dppTotal, $sale->total_tax, 0, '', '0', 0, 0, 0, $sale->reference_no,
//                 ]);
//                 foreach ($sale->items as $item) {
//                     if ($item->tax_rate > 0) {
//                         $bruto  = $item->quantity * $item->price;
//                         $diskon = (float) ($item->discount ?? 0);
//                         fputcsv($file, [
//                             'OF', $item->product_sku, $item->product->name ?? $item->product_sku,
//                             $item->price, $item->quantity, $bruto, $diskon, $bruto - $diskon, $item->tax_amount, 0, 0,
//                         ]);
//                     }
//                 }
//             }
//             fclose($file);
//         };

//         return response()->stream($callback, 200, $headers);
//     }

//     // POST /api/web/sales/{id}/approve
//     public function approve(Request $request, int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);
//         $user = $request->user();

//         if (!$this->canApproveOrReject($user)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak! Role Anda tidak memiliki izin untuk menyetujui dokumen ini.',
//             ], 403);
//         }

//         if ($sale->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
//         }

//         $oldData  = $sale->toArray();
//         $approver = $user->full_name ?: $user->name;

//         $sale->update([
//             'status'          => 'Pesanan',
//             'payment_status'  => 'Belum Dibayar',
//             'delivery_status' => 'Belum Dikirim',
//             'notes'           => trim($sale->notes . "\n[DISETUJUI] Oleh: {$approver} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         AuditLog::record(
//             'APPROVE',
//             'Penjualan',
//             "Menyetujui Pesanan Penjualan: " . ($sale->reference_no ?: "SO #{$sale->id}"),
//             'sales',
//             $oldData,
//             $sale->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) berhasil DISETUJUI dan siap diproses Invoice / Pengiriman.', 'data' => $sale]);
//     }

//     // POST /api/web/sales/{id}/reject
//     public function reject(Request $request, int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);
//         $user = $request->user();

//         if (!$this->canApproveOrReject($user)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak! Role Anda tidak memiliki izin untuk menolak dokumen ini.',
//             ], 403);
//         }

//         if ($sale->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Menunggu Persetujuan yang dapat ditolak.'], 422);
//         }

//         $oldData  = $sale->toArray();
//         $rejecter = $user->full_name ?: $user->name;

//         $sale->update([
//             'status' => 'Ditolak',
//             'notes'  => trim($sale->notes . "\n[DITOLAK] Oleh: {$rejecter} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         AuditLog::record(
//             'TOLAK',
//             'Penjualan',
//             "Menolak Pesanan Penjualan: " . ($sale->reference_no ?: "SO #{$sale->id}"),
//             'sales',
//             $oldData,
//             $sale->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) telah DITOLAK secara permanen.', 'data' => $sale]);
//     }

//     // POST /api/web/sales/{id}/return (Retur penuh seluruh sisa yang sudah terkirim pada SO)
//     public function processReturn(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $sale = Sale::with('items')->lockForUpdate()->findOrFail($id);

//             if ($sale->delivery_status === 'Belum Dikirim') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Belum ada barang yang dikirim pada dokumen ini.'], 422);
//             }

//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
//             $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
//             $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
//                 ], 422);
//             }

//             $oldData  = $sale->toArray();
//             $totalHPP = 0;

//             foreach ($sale->items as $item) {
//                 $qtyToReturn = (int) ($item->delivered_qty ?: $item->quantity);
//                 if ($qtyToReturn <= 0) {
//                     continue;
//                 }

//                 $product = Product::withTrashed()
//                     ->where('sku', $item->product_sku)
//                     ->lockForUpdate()
//                     ->first();

//                 $stock = ProductStock::firstOrCreate(
//                     ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $item->product_sku],
//                     ['quantity' => 0]
//                 );
//                 $stock->quantity += $qtyToReturn;
//                 $stock->save();

//                 $totalHPP += ($qtyToReturn * (float) ($product->hpp ?? 0));
//                 $item->update(['delivered_qty' => 0]);
//             }

//             $now     = Carbon::now();
//             $retCode = $this->generateDocNumber('RET', $now->toDateString());

//             $j1 = Journal::create([
//                 'date'         => $now,
//                 'description'  => "Retur Penjualan (Credit Note) SO #{$sale->id} - {$validated['reason']}",
//                 'reference_no' => $retCode,
//             ]);

//             $entries = [
//                 ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => $sale->total, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $sale->total],
//             ];

//             if ($totalHPP > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "Pembalikan HPP Retur SO #{$sale->id}",
//                     'reference_no' => $retCode,
//                 ]);
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => $totalHPP, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalHPP];
//             }

//             JournalEntry::insert($entries);

//             $sale->update([
//                 'status'          => 'Diretur',
//                 'delivery_status' => 'Belum Dikirim',
//                 'notes'           => trim($sale->notes . "\n[RETUR] {$validated['reason']} (No. Dokumen: {$retCode})"),
//             ]);

//             AuditLog::record(
//                 'MENGEMBALIKAN',
//                 'Penjualan',
//                 "Memproses Retur Penjualan penuh untuk " . ($sale->reference_no ?: "SO #{$sale->id}") . " (No. Retur: {$retCode}) - {$validated['reason']}",
//                 'sales',
//                 $oldData,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json(['status' => 'success', 'message' => 'Retur Penjualan (Credit Note) berhasil diproses!', 'data' => $sale]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/sales/aging
//     public function receivableAging(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('aging');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $unpaidSales = Sale::with([
//                 'contact:id,name,phone',
//                 'items:id,sale_id,product_sku,quantity',
//                 'items.product:sku,name,unit',
//             ])
//                 ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//                 ->where('payment_status', '!=', 'Lunas')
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

//             foreach ($unpaidSales as $sale) {
//                 $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
//                 if ($remaining <= 0) {
//                     continue;
//                 }

//                 $dueDate     = Carbon::parse($sale->due_date)->startOfDay();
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
//                     'id'           => $sale->id,
//                     'reference_no' => $sale->reference_no ?: 'SO #' . $sale->id,
//                     'customer'     => $sale->contact->name ?? '-',
//                     'phone'        => $sale->contact->phone ?? '',
//                     'due_date'     => $sale->due_date,
//                     'total'        => $remaining,
//                     'category'     => $category,
//                     'days_overdue' => $daysOverdue,
//                     'items'        => $sale->items,
//                 ];
//             }

//             return [
//                 'agingData'    => $agingData,
//                 'details'      => $details,
//                 'totalPiutang' => array_sum($agingData),
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/sales/{id}/convert
//     public function convertToSo(int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);

//         if ($sale->status !== 'Penawaran') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran yang dapat diubah ke SO.'], 422);
//         }

//         $oldData = $sale->toArray();
//         $refNo   = $this->generateDocNumber('SO', Carbon::now()->toDateString());

//         $sale->update([
//             'status'          => 'Menunggu Persetujuan',
//             'payment_status'  => 'Belum Dibayar',
//             'delivery_status' => 'Belum Dikirim',
//             'reference_no'    => $refNo,
//             'notes'           => trim($sale->notes . "\n[Sistem] Klien Setuju. Diubah dari Draf Penawaran ke SO pada " . Carbon::now()->format('d/m/Y')),
//         ]);

//         AuditLog::record(
//             'UBAH',
//             'Penjualan',
//             "Mengonversi Draf Penawaran menjadi SO: {$refNo}",
//             'sales',
//             $oldData,
//             $sale->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Penawaran berhasil diubah menjadi Pesanan Penjualan resmi (Menunggu Persetujuan).',
//             'data'    => $sale,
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
// use App\Models\Sale;
// use App\Models\SaleDelivery;
// use App\Models\SaleDeliveryItem;
// use App\Models\SaleItem;
// use App\Models\SalePayment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class SaleController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_sales_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_sales_v{$ver}_{$suffix}";
//     }

//     // private function clearRelatedCaches(): void
//     // {
//     //     Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//     //     Cache::put('api_web_products_ver', (int) Cache::get('api_web_products_ver', 1) + 1, now()->addDays(7));
//     //     Cache::put('api_web_inventory_ver', (int) Cache::get('api_web_inventory_ver', 1) + 1, now()->addDays(7));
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

//     private function canApproveOrReject($user): bool
//     {
//         if (!$user) {
//             return false;
//         }

//         if (in_array($user->role, ['Direktur', 'Admin', 'Developer', 'HEAD/SPV'], true)) {
//             return true;
//         }

//         return CompanySetting::canAction($user->role, 'Persetujuan', 'U');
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

//         if ($type === 'SO' || $type === 'QT') {
//             $latestDoc = Sale::where('date', '>=', $startOfMonth)
//                 ->where('date', '<', $nextMonthStart)
//                 ->where('reference_no', 'LIKE', '%' . $suffix)
//                 ->orderByDesc('id')
//                 ->first(['reference_no']);
//         } elseif ($type === 'SJ') {
//             $latestDoc = SaleDelivery::where('delivery_date', '>=', $startOfMonth)
//                 ->where('delivery_date', '<', $nextMonthStart)
//                 ->where('sj_number', 'LIKE', '%' . $suffix)
//                 ->orderByDesc('id')
//                 ->first(['sj_number as reference_no']);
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

//     private function syncSaleStatuses(Sale $sale): void
//     {
//         $sale->load('items');

//         $totalOrdered   = (int) $sale->items->sum('quantity');
//         $totalDelivered = (int) $sale->items->sum('delivered_qty');

//         if ($totalDelivered <= 0) {
//             $deliveryStatus = 'Belum Dikirim';
//         } elseif ($totalDelivered < $totalOrdered) {
//             $deliveryStatus = 'Dikirim Sebagian';
//         } else {
//             $deliveryStatus = 'Terkirim Penuh';
//         }

//         $remainingPay = max(0, (float) $sale->total - (float) $sale->paid_amount);
//         if ($remainingPay <= 1 && (float) $sale->total > 0) {
//             $paymentStatus = 'Lunas';
//         } elseif ((float) $sale->paid_amount > 0) {
//             $paymentStatus = 'Dibayar Sebagian';
//         } else {
//             $paymentStatus = 'Belum Dibayar';
//         }

//         // Sinkronisasi kolom status utama agar kompatibel dengan seluruh modul lain
//         if ($sale->status !== 'Diretur' && $sale->status !== 'Ditolak') {
//             if ($paymentStatus === 'Lunas' && $deliveryStatus === 'Terkirim Penuh') {
//                 $mainStatus = 'Selesai';
//             } elseif ($paymentStatus === 'Lunas') {
//                 $mainStatus = 'Tagihan';
//             } elseif ($paymentStatus === 'Dibayar Sebagian') {
//                 $mainStatus = 'Dibayar Sebagian';
//             } elseif ($deliveryStatus !== 'Belum Dikirim') {
//                 $mainStatus = 'Pengiriman';
//             } else {
//                 $mainStatus = 'Pesanan';
//             }
//         } else {
//             $mainStatus = $sale->status;
//         }

//         $sale->update([
//             'status'          => $mainStatus,
//             'payment_status'  => $paymentStatus,
//             'delivery_status' => $deliveryStatus,
//         ]);
//     }

//     // GET /api/web/sales
//     public function index(Request $request): JsonResponse
//     {
//         $status = (string) $request->query('status', '');
//         $key    = $this->cacheKey('index_' . ($status !== '' ? md5($status) : 'all'));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($status) {
//             $query = Sale::with([
//                 'contact:id,name',
//                 'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,tax_rate,sub_total',
//                 'items.product:sku,name,unit',
//                 'paymentAccount:code,name',
//             ])
//                 ->orderByDesc('date')
//                 ->orderByDesc('id');

//             if ($status !== '') {
//                 $query->where('status', $status);
//             }

//             $sales = $query->get([
//                 'id',
//                 'date',
//                 'due_date',
//                 'reference_no',
//                 'contact_id',
//                 'payment_account_code',
//                 'total',
//                 'paid_amount',
//                 'status',
//                 'payment_status',
//                 'delivery_status',
//                 'notes'
//             ]);

//             $nextDocNumber = $this->generateDocNumber('SO', Carbon::now()->toDateString());
//             $customers     = Contact::where('type', 'Customer')
//                 ->orderBy('name', 'asc')
//                 ->get(['id', 'name']);

//             $products = Product::query()
//                 ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
//                 ->select(
//                     'products.sku',
//                     'products.name',
//                     'products.unit',
//                     'products.sell_price',
//                     DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
//                 )
//                 ->groupBy('products.sku', 'products.name', 'products.unit', 'products.sell_price')
//                 ->orderBy('products.name', 'asc')
//                 ->get();

//             return [
//                 'sales'         => $sales,
//                 'nextDocNumber' => $nextDocNumber,
//                 'customers'     => $customers,
//                 'products'      => $products,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/{id}
//     public function show(int $id): JsonResponse
//     {
//         $sale = Sale::with([
//             'contact:id,name,phone,address',
//             'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,tax_rate,sub_total',
//             'items.product:sku,name,unit',
//             'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//             'payments.paymentAccount:code,name',
//             'deliveryItems.delivery:id,sj_number,delivery_date,driver_info,status',
//         ])->findOrFail($id);

//         return response()->json([
//             'status' => 'success',
//             'data'   => $sale,
//         ]);
//     }

//     // POST /api/web/sales
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'                => 'required|date',
//             'due_date'            => 'nullable|date',
//             'contact_id'          => 'required|exists:contacts,id',
//             'notes'               => 'nullable|string',
//             'action'              => 'nullable|in:so,quotation',
//             'items'               => 'required|array|min:1',
//             'items.*.product_sku' => 'required|exists:products,sku',
//             'items.*.quantity'    => 'required|integer|min:1',
//             'items.*.price'       => 'required|numeric|min:0',
//             'items.*.discount'    => 'nullable|numeric|min:0',
//             'items.*.tax_rate'    => 'required|integer|in:0,11,12',
//         ]);

//         DB::beginTransaction();
//         try {
//             $action = $validated['action'] ?? 'so';

//             // Validasi stok produk: jika kosong (0) atau tidak mencukupi, SO tidak dapat dibuat
//             if ($action === 'so') {
//                 $requestedBySku = [];
//                 foreach ($validated['items'] as $item) {
//                     $sku = $item['product_sku'];
//                     $requestedBySku[$sku] = ($requestedBySku[$sku] ?? 0) + (int) $item['quantity'];
//                 }

//                 foreach ($requestedBySku as $sku => $reqQty) {
//                     $product        = Product::where('sku', $sku)->lockForUpdate()->first();
//                     $availableStock = (int) ProductStock::where('product_sku', $sku)->sum('quantity');
//                     $prodName       = $product ? $product->name : $sku;

//                     if ($availableStock <= 0) {
//                         DB::rollBack();
//                         return response()->json([
//                             'status'  => 'error',
//                             'message' => "Gagal membuat SO: Stok produk {$prodName} ({$sku}) sedang kosong (0)!",
//                         ], 422);
//                     }

//                     if ($reqQty > $availableStock) {
//                         DB::rollBack();
//                         return response()->json([
//                             'status'  => 'error',
//                             'message' => "Gagal membuat SO: Stok produk {$prodName} ({$sku}) tidak mencukupi (Tersedia: {$availableStock}, Diminta: {$reqQty}).",
//                         ], 422);
//                     }
//                 }
//             }

//             $prefix = ($action === 'quotation') ? 'QT' : 'SO';
//             $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
//             $refNo  = $this->generateDocNumber($prefix, $validated['date']);

//             $sale = Sale::create([
//                 'date'            => $validated['date'],
//                 'due_date'        => $validated['due_date'] ?? $validated['date'],
//                 'reference_no'    => $refNo,
//                 'contact_id'      => $validated['contact_id'],
//                 'status'          => $status,
//                 'payment_status'  => 'Belum Dibayar',
//                 'delivery_status' => 'Belum Dikirim',
//                 'notes'           => $validated['notes'] ?? '',
//                 'total'           => 0,
//                 'paid_amount'     => 0,
//                 'total_tax'       => 0,
//                 'total_discount'  => 0,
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
//                     'sale_id'       => $sale->id,
//                     'product_sku'   => $item['product_sku'],
//                     'quantity'      => $item['quantity'],
//                     'delivered_qty' => 0,
//                     'price'         => $item['price'],
//                     'discount'      => $discount,
//                     'tax_rate'      => $item['tax_rate'],
//                     'tax_amount'    => $taxAmount,
//                     'sub_total'     => $subTotal,
//                 ];

//                 Product::where('sku', $item['product_sku'])->update(['sell_price' => $item['price']]);
//             }

//             SaleItem::insert($rowsToInsert);

//             $sale->update([
//                 'total'          => $grandTotal,
//                 'total_tax'      => $grandTax,
//                 'total_discount' => $grandDiscount,
//             ]);

//             $msg = ($action === 'quotation') ? 'Draf Penawaran (Quotation)' : 'Pesanan Penjualan (SO)';

//             AuditLog::record(
//                 'TAMBAH',
//                 'Penjualan',
//                 "Membuat {$msg} baru: {$refNo} (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ')',
//                 'sales',
//                 null,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
//                 'data'    => $sale->load(['contact:id,name', 'items.product:sku,name,unit']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan dokumen: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     /**
//      * POST /api/web/sales/deliveries
//      * Membuat 1 Surat Jalan (SJ) untuk 1 Pelanggan yang menampung 1 atau beberapa Invoice
//      * dengan kuantitas parsial per item (FIFO lintas gudang).
//      */
//     public function deliver(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'contact_id'           => 'required|exists:contacts,id',
//             'delivery_date'        => 'nullable|date',
//             'driver_info'          => 'nullable|string|max:150',
//             'notes'                => 'nullable|string|max:500',
//             'items'                => 'required|array|min:1',
//             'items.*.sale_id'      => 'required|exists:sales,id',
//             'items.*.sale_item_id' => 'required|exists:sale_items,id',
//             'items.*.quantity'     => 'required|integer|min:1',
//         ]);

//         DB::beginTransaction();
//         try {
//             $contactId    = (int) $validated['contact_id'];
//             $deliveryDate = $validated['delivery_date'] ?? Carbon::now()->toDateString();
//             $sjNumber     = $this->generateDocNumber('SJ', $deliveryDate);

//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
//             $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
//             $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
//                 ], 422);
//             }

//             $delivery = SaleDelivery::create([
//                 'sj_number'     => $sjNumber,
//                 'contact_id'    => $contactId,
//                 'delivery_date' => $deliveryDate,
//                 'driver_info'   => $validated['driver_info'] ?? null,
//                 'notes'         => $validated['notes'] ?? null,
//                 'status'        => 'Terkirim',
//                 'created_by'    => $request->user()?->id,
//             ]);

//             $totalDeliveredRevenue = 0;
//             $totalDeliveredHpp     = 0;
//             $touchedSaleIds        = [];
//             $logsBySale            = [];

//             foreach ($validated['items'] as $reqItem) {
//                 $saleId     = (int) $reqItem['sale_id'];
//                 $saleItemId = (int) $reqItem['sale_item_id'];
//                 $sendQty    = (int) $reqItem['quantity'];

//                 $sale = Sale::lockForUpdate()->findOrFail($saleId);

//                 if ((int) $sale->contact_id !== $contactId) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => '1 Surat Jalan hanya dapat menampung Invoice dari 1 Pelanggan yang sama.',
//                     ], 422);
//                 }

//                 if (in_array($sale->status, ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'], true)) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => 'Dokumen ' . ($sale->reference_no ?: "SO #{$sale->id}") . ' tidak valid untuk dikirim.',
//                     ], 422);
//                 }

//                 $saleItem = SaleItem::where('id', $saleItemId)
//                     ->where('sale_id', $saleId)
//                     ->lockForUpdate()
//                     ->firstOrFail();

//                 $remainingQty = max(0, (int) $saleItem->quantity - (int) $saleItem->delivered_qty);
//                 if ($sendQty > $remainingQty) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => "Kuantitas kirim ({$sendQty}) melebihi sisa item ({$remainingQty}) pada " . ($sale->reference_no ?: "SO #{$sale->id}"),
//                     ], 422);
//                 }

//                 $product = Product::withTrashed()
//                     ->where('sku', $saleItem->product_sku)
//                     ->lockForUpdate()
//                     ->first();

//                 if (!$product) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => "Master produk {$saleItem->product_sku} tidak ditemukan.",
//                     ], 422);
//                 }

//                 // Alokasi stok FIFO lintas gudang
//                 $availableStocks = ProductStock::with('warehouse:id,name')
//                     ->where('product_sku', $saleItem->product_sku)
//                     ->where('quantity', '>', 0)
//                     ->orderBy('id', 'asc')
//                     ->lockForUpdate()
//                     ->get();

//                 if ($availableStocks->sum('quantity') < $sendQty) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => 'Stok gabungan seluruh gudang tidak mencukupi untuk produk: ' . ($product->name ?? $saleItem->product_sku),
//                     ], 422);
//                 }

//                 $needed     = $sendQty;
//                 $takenNotes = [];
//                 foreach ($availableStocks as $stock) {
//                     if ($needed <= 0) {
//                         break;
//                     }
//                     $take             = min($stock->quantity, $needed);
//                     $stock->quantity -= $take;
//                     $stock->save();
//                     $needed -= $take;

//                     $whName       = $stock->warehouse ? $stock->warehouse->name : 'Gudang Utama';
//                     $takenNotes[] = "{$take} unit dari {$whName}";
//                 }

//                 $whLog      = "{$product->name} (" . implode(', ', $takenNotes) . ')';
//                 $unitHpp    = (float) ($product->hpp ?? 0);
//                 $itemHpp    = $sendQty * $unitHpp;
//                 $prevQty    = (int) $saleItem->delivered_qty;
//                 $newDeliv   = $prevQty + $sendQty;
//                 $itemTotal  = (float) $saleItem->sub_total;
//                 $prevRev    = $saleItem->quantity > 0 ? round(($prevQty / $saleItem->quantity) * $itemTotal, 2) : 0;
//                 $itemRev    = ($newDeliv >= $saleItem->quantity)
//                     ? max(0, $itemTotal - $prevRev)
//                     : round(($sendQty / $saleItem->quantity) * $itemTotal, 2);

//                 $totalDeliveredHpp     += $itemHpp;
//                 $totalDeliveredRevenue += $itemRev;

//                 SaleDeliveryItem::create([
//                     'sale_delivery_id' => $delivery->id,
//                     'sale_id'          => $saleId,
//                     'sale_item_id'     => $saleItemId,
//                     'product_sku'      => $saleItem->product_sku,
//                     'quantity'         => $sendQty,
//                     'hpp_unit'         => $unitHpp,
//                     'warehouse_log'    => $whLog,
//                 ]);

//                 $saleItem->update(['delivered_qty' => $newDeliv]);

//                 $touchedSaleIds[$saleId] = true;
//                 $logsBySale[$saleId][]   = $whLog;
//             }

//             // Perbarui status & catatan masing-masing Invoice yang ikut dimuat
//             $invoiceRefs = [];
//             foreach (array_keys($touchedSaleIds) as $sId) {
//                 $saleToSync = Sale::lockForUpdate()->findOrFail($sId);
//                 $saleToSync->update([
//                     'notes' => trim($saleToSync->notes . "\n[No. SJ: {$sjNumber}] [AUTO-FIFO] " . implode(' | ', $logsBySale[$sId])),
//                 ]);
//                 $this->syncSaleStatuses($saleToSync);
//                 $invoiceRefs[] = $saleToSync->reference_no ?: "SO #{$saleToSync->id}";
//             }

//             $invSummary = implode(', ', $invoiceRefs);

//             // Jurnal 1: Piutang & Pendapatan proporsional atas barang yang dikirim
//             $entries = [];
//             if ($totalDeliveredRevenue > 0) {
//                 $j1 = Journal::create([
//                     'date'         => $deliveryDate,
//                     'description'  => "Pengiriman Surat Jalan {$sjNumber} ({$invSummary})",
//                     'reference_no' => $sjNumber,
//                 ]);
//                 $entries[] = ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => $totalDeliveredRevenue, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => 0, 'credit' => $totalDeliveredRevenue];
//             }

//             // Jurnal 2: HPP & Persediaan proporsional atas barang yang keluar gudang
//             if ($totalDeliveredHpp > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $deliveryDate,
//                     'description'  => "HPP Pengiriman Surat Jalan {$sjNumber} ({$invSummary})",
//                     'reference_no' => $sjNumber,
//                 ]);
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => $totalDeliveredHpp, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalDeliveredHpp];
//             }

//             if (!empty($entries)) {
//                 JournalEntry::insert($entries);
//             }

//             AuditLog::record(
//                 'KIRIM',
//                 'Penjualan',
//                 "Membuat Surat Jalan {$sjNumber} untuk {$invSummary}",
//                 'sale_deliveries',
//                 null,
//                 $delivery->load('items')->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Surat Jalan {$sjNumber} berhasil dibuat untuk {$invSummary}!",
//                 'data'    => $delivery->load(['contact:id,name,address,phone', 'items.product:sku,name,unit', 'items.sale:id,reference_no']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses Surat Jalan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // Legacy single-SO endpoint (jika masih dipanggil dari klien lama)
//     public function deliverSingleLegacy(int $id): JsonResponse
//     {
//         $sale = Sale::with('items')->findOrFail($id);
//         $itemsPayload = $sale->items
//             ->map(fn($it) => [
//                 'sale_id'      => $sale->id,
//                 'sale_item_id' => $it->id,
//                 'quantity'     => max(0, (int) $it->quantity - (int) $it->delivered_qty),
//             ])
//             ->filter(fn($r) => $r['quantity'] > 0)
//             ->values()
//             ->all();

//         $subReq = new Request([
//             'contact_id' => $sale->contact_id,
//             'items'      => $itemsPayload,
//         ]);
//         $subReq->setUserResolver(fn() => request()->user());

//         return $this->deliver($subReq);
//     }

//     /**
//      * POST /api/web/sales/deliveries/{id}/return
//      * Retur per dokumen Surat Jalan (mengembalikan stok ke gudang & mengurangi delivered_qty pada Invoice terkait)
//      */
//     public function returnDelivery(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $delivery = SaleDelivery::with(['items.saleItem', 'items.sale'])->lockForUpdate()->findOrFail($id);

//             if ($delivery->status === 'Diretur') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Surat Jalan ini sudah pernah diretur.'], 422);
//             }

//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
//             $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
//             $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
//                 ], 422);
//             }

//             $oldData        = $delivery->toArray();
//             $totalRevReturn = 0;
//             $totalHppReturn = 0;
//             $touchedSaleIds = [];

//             foreach ($delivery->items as $dItem) {
//                 $stock = ProductStock::firstOrCreate(
//                     ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $dItem->product_sku],
//                     ['quantity' => 0]
//                 );
//                 $stock->quantity += $dItem->quantity;
//                 $stock->save();

//                 $totalHppReturn += ($dItem->quantity * (float) $dItem->hpp_unit);

//                 if ($dItem->saleItem) {
//                     $sItem       = SaleItem::lockForUpdate()->find($dItem->sale_item_id);
//                     $propRevenue = $sItem && $sItem->quantity > 0
//                         ? round(($dItem->quantity / $sItem->quantity) * (float) $sItem->sub_total, 2)
//                         : 0;
//                     $totalRevReturn += $propRevenue;

//                     if ($sItem) {
//                         $sItem->update([
//                             'delivered_qty' => max(0, (int) $sItem->delivered_qty - (int) $dItem->quantity),
//                         ]);
//                     }
//                 }

//                 $touchedSaleIds[$dItem->sale_id] = true;
//             }

//             $now     = Carbon::now();
//             $retCode = $this->generateDocNumber('RET', $now->toDateString());
//             $entries = [];

//             if ($totalRevReturn > 0) {
//                 $j1 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "Retur Surat Jalan {$delivery->sj_number} - {$validated['reason']}",
//                     'reference_no' => $retCode,
//                 ]);
//                 $entries[] = ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => $totalRevReturn, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $totalRevReturn];
//             }

//             if ($totalHppReturn > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "Pembalikan HPP Retur {$delivery->sj_number}",
//                     'reference_no' => $retCode,
//                 ]);
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => $totalHppReturn, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalHppReturn];
//             }

//             if (!empty($entries)) {
//                 JournalEntry::insert($entries);
//             }

//             $delivery->update([
//                 'status' => 'Diretur',
//                 'notes'  => trim(($delivery->notes ?? '') . "\n[RETUR] {$validated['reason']} (No. Retur: {$retCode})"),
//             ]);

//             foreach (array_keys($touchedSaleIds) as $sId) {
//                 $saleToSync = Sale::lockForUpdate()->find($sId);
//                 if ($saleToSync) {
//                     $saleToSync->update([
//                         'notes' => trim($saleToSync->notes . "\n[RETUR SJ {$delivery->sj_number}] {$validated['reason']} ({$retCode})"),
//                     ]);
//                     $this->syncSaleStatuses($saleToSync);
//                 }
//             }

//             AuditLog::record(
//                 'MENGEMBALIKAN',
//                 'Penjualan',
//                 "Memproses Retur Surat Jalan {$delivery->sj_number} (No. Retur: {$retCode}) - {$validated['reason']}",
//                 'sale_deliveries',
//                 $oldData,
//                 $delivery->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Retur Surat Jalan {$delivery->sj_number} berhasil diproses!",
//                 'data'    => $delivery,
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses retur Surat Jalan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/sales/{id}/invoice (DP / Cicilan / Pelunasan Multi-Bank — Invoice Dulu Baru SJ)
//     public function invoice(Request $request, int $id): JsonResponse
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
//             $sale = Sale::lockForUpdate()->findOrFail($id);

//             if (in_array($sale->status, ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'], true)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Dokumen belum disetujui atau sudah dibatalkan.'], 422);
//             }

//             $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
//             if ($remaining <= 0 || $sale->payment_status === 'Lunas') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Tagihan ini sudah lunas sepenuhnya.'], 422);
//             }

//             $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

//             if ($payAmount > ($remaining + 1)) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa tagihan.'], 422);
//             }

//             $bankAcc = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);
//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);

//             if (!$bankAcc || !$arAcc) {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (12%) tidak ditemukan di CoA.'], 422);
//             }

//             $oldData     = $sale->toArray();
//             $paymentDate = Carbon::parse($validated['due_date']);
//             $journalCode = $this->generateDocNumber('GKP', $validated['due_date']);

//             $newPaidAmount = min((float) $sale->total, (float) $sale->paid_amount + $payAmount);
//             $isFullyPaid   = ($sale->total - $newPaidAmount) <= 1;
//             $paymentType   = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($sale->paid_amount == 0 ? 'DP' : 'Cicilan'));

//             SalePayment::create([
//                 'sale_id'              => $sale->id,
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

//             $sale->update([
//                 'paid_amount'          => $newPaidAmount,
//                 'due_date'             => $isFullyPaid ? $validated['due_date'] : $sale->due_date,
//                 'payment_account_code' => $validated['payment_account'],
//                 'notes'                => trim($sale->notes . "\n[{$noteTag} | {$bankAcc->name}] Ref: {$journalCode}"),
//             ]);

//             $this->syncSaleStatuses($sale);

//             $j1 = Journal::create([
//                 'date'         => $validated['due_date'],
//                 'description'  => "{$paymentType} Invoice " . ($sale->reference_no ?: "SO #{$sale->id}") . " ({$bankAcc->name}) - Ref: {$journalCode}",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 ['journal_id' => $j1->id, 'account_code' => $bankAcc->code, 'debit' => $payAmount, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $payAmount],
//             ]);

//             AuditLog::record(
//                 'BAYAR',
//                 'Penjualan',
//                 "Mencatat {$paymentType} Rp " . number_format($payAmount, 0, ',', '.') . " untuk " . ($sale->reference_no ?: "SO #{$sale->id}") . " via {$bankAcc->name} (Ref: {$journalCode})",
//                 'sales',
//                 $oldData,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             $statusMsg = $isFullyPaid
//                 ? "Tagihan LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
//                 : "{$paymentType} sebesar Rp " . number_format($payAmount, 0, ',', '.') . " ke {$bankAcc->name} berhasil dicatat!";

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $statusMsg,
//                 'data'    => $sale->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/sales/deliveries
//     public function showDeliveries(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('deliveries_v2');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $deliveries = SaleDelivery::with([
//                 'contact:id,name,address,phone',
//                 'items:id,sale_delivery_id,sale_id,sale_item_id,product_sku,quantity,warehouse_log',
//                 'items.product:sku,name,unit',
//                 'items.sale:id,reference_no,date,payment_status',
//             ])
//                 ->orderByDesc('delivery_date')
//                 ->orderByDesc('id')
//                 ->get();

//             // Daftar Invoice aktif milik pelanggan yang masih memiliki sisa kuantitas belum terkirim
//             $eligibleInvoices = Sale::with([
//                 'contact:id,name,address,phone',
//                 'items:id,sale_id,product_sku,quantity,delivered_qty,price,sub_total',
//                 'items.product:sku,name,unit',
//             ])
//                 ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//                 ->where('delivery_status', '!=', 'Terkirim Penuh')
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->get([
//                     'id',
//                     'date',
//                     'due_date',
//                     'reference_no',
//                     'contact_id',
//                     'total',
//                     'paid_amount',
//                     'status',
//                     'payment_status',
//                     'delivery_status',
//                 ]);

//             $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);
//             $company    = CompanySetting::orderBy('id', 'asc')->first(['name', 'address', 'phone', 'email']);

//             return [
//                 'deliveries'       => $deliveries,
//                 'eligibleInvoices' => $eligibleInvoices,
//                 'warehouses'       => $warehouses,
//                 'company'          => $company,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/invoices (Invoice dulu baru SJ: menampilkan semua SO disetujui)
//     // public function showInvoices(Request $request): JsonResponse
//     // {
//     //     $key = $this->cacheKey('invoices_v2');

//     //     if ($request->boolean('refresh')) {
//     //         Cache::forget($key);
//     //     }

//     //     $payload = Cache::remember($key, now()->addSeconds(60), function () {
//     //         $cols = [
//     //             'id',
//     //             'date',
//     //             'reference_no',
//     //             'contact_id',
//     //             'due_date',
//     //             'total',
//     //             'paid_amount',
//     //             'status',
//     //             'payment_status',
//     //             'delivery_status',
//     //             'payment_account_code',
//     //         ];

//     //         $relations = [
//     //             'contact:id,name',
//     //             'paymentAccount:code,name',
//     //             'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,sub_total',
//     //             'items.product:sku,name,unit',
//     //             'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no',
//     //             'payments.paymentAccount:code,name',
//     //         ];

//     //         $invoices = Sale::with($relations)
//     //             ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//     //             ->where('payment_status', 'Lunas')
//     //             ->orderByDesc('due_date')
//     //             ->orderByDesc('id')
//     //             ->get($cols);

//     //         $readyDeliveries = Sale::with($relations)
//     //             ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//     //             ->where('payment_status', '!=', 'Lunas')
//     //             ->orderBy('due_date', 'asc')
//     //             ->orderBy('id', 'asc')
//     //             ->get($cols);

//     //         $banks = Account::where(function ($query) {
//     //             $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//     //         })
//     //             ->where('is_header', false)
//     //             ->orderBy('code', 'asc')
//     //             ->get(['code', 'name']);

//     //         return [
//     //             'invoices'        => $invoices,
//     //             'readyDeliveries' => $readyDeliveries,
//     //             'banks'           => $banks,
//     //         ];
//     //     });

//     //     return response()->json([
//     //         'status' => 'success',
//     //         'data'   => $payload,
//     //     ]);
//     // }

//     // GET /api/web/sales/invoices (Invoice dulu baru SJ: menampilkan semua SO disetujui)
//     // public function showInvoices(Request $request): JsonResponse
//     // {
//     //     $key =$this->cacheKey('invoices_v3');

//     //     if ($request->boolean('refresh')) {
//     //         Cache::forget($key);
//     //     }

//     //     $payload = Cache::remember($key, now()->addSeconds(60), function () {$cols = [
//     //             'id',
//     //             'date',
//     //             'reference_no',
//     //             'contact_id',
//     //             'due_date',
//     //             'total',
//     //             'total_tax',
//     //             'total_discount',
//     //             'paid_amount',
//     //             'status',
//     //             'payment_status',
//     //             'delivery_status',
//     //             'payment_account_code',
//     //             'notes',
//     //         ];

//     //         $relations = [
//     //             'contact:id,name,phone,address',
//     //             'paymentAccount:code,name',
//     //             'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,tax_rate,tax_amount,sub_total',
//     //             'items.product:sku,name,unit',
//     //             'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//     //             'payments.paymentAccount:code,name',
//     //             'deliveryItems:id,sale_id,sale_delivery_id',
//     //             'deliveryItems.delivery:id,sj_number,delivery_date,status',
//     //         ];

//     //         $invoices = Sale::with($relations)
//     //             ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//     //             ->where('payment_status', 'Lunas')
//     //             ->orderByDesc('due_date')
//     //             ->orderByDesc('id')
//     //             ->get($cols);

//     //         $readyDeliveries = Sale::with($relations)
//     //             ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//     //             ->where('payment_status', '!=', 'Lunas')
//     //             ->orderBy('due_date', 'asc')
//     //             ->orderBy('id', 'asc')
//     //             ->get($cols);

//     //         $banks = Account::where(function ($query) {$query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//     //         })
//     //             ->where('is_header', false)
//     //             ->orderBy('code', 'asc')
//     //             ->get(['code', 'name']);

//     //         $company = CompanySetting::orderBy('id', 'asc')
//     //             ->first(['name', 'address', 'phone', 'email']);

//     //         return [
//     //             'invoices'        => $invoices,
//     //             'readyDeliveries' => $readyDeliveries,
//     //             'banks'           => $banks,
//     //             'company'         => $company,
//     //         ];
//     //     });

//     //     return response()->json([
//     //         'status' => 'success',
//     //         'data'   => $payload,
//     //     ]);
//     // }

//     // public function showInvoices(Request $request): JsonResponse
//     // {
//     //     $key = $this->cacheKey('invoices_v4');

//     //     if ($request->boolean('refresh')) {
//     //         Cache::forget($key);
//     //     }

//     //     $payload = Cache::remember($key, now()->addSeconds(60), function () {
//     //         $cols = [
//     //             'id',
//     //             'date',
//     //             'reference_no',
//     //             'contact_id',
//     //             'due_date',
//     //             'total',
//     //             'total_tax',
//     //             'total_discount',
//     //             'paid_amount',
//     //             'status',
//     //             'payment_status',
//     //             'delivery_status',
//     //             'payment_account_code',
//     //             'notes',
//     //         ];

//     //         $relations = [
//     //             'contact:id,name,phone,address,tax_id_type,tax_id_number',
//     //             'paymentAccount:code,name',
//     //             'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,tax_rate,tax_amount,sub_total',
//     //             'items.product:sku,name,unit',
//     //             'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//     //             'payments.paymentAccount:code,name',
//     //             'deliveryItems:id,sale_id,sale_delivery_id',
//     //             'deliveryItems.delivery:id,sj_number,delivery_date,status',
//     //         ];

//     //         $invoices = Sale::with($relations)
//     //             ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//     //             ->where('payment_status', 'Lunas')
//     //             ->orderByDesc('due_date')
//     //             ->orderByDesc('id')
//     //             ->get($cols);

//     //         $readyDeliveries = Sale::with($relations)
//     //             ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//     //             ->where('payment_status', '!=', 'Lunas')
//     //             ->orderBy('due_date', 'asc')
//     //             ->orderBy('id', 'asc')
//     //             ->get($cols);

//     //         $banks = Account::where(function ($query) {
//     //             $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//     //         })
//     //             ->where('is_header', false)
//     //             ->orderBy('code', 'asc')
//     //             ->get(['code', 'name']);

//     //         $company = CompanySetting::orderBy('id', 'asc')
//     //             ->first(['name', 'address', 'phone', 'email']);

//     //         return [
//     //             'invoices'        => $invoices,
//     //             'readyDeliveries' => $readyDeliveries,
//     //             'banks'           => $banks,
//     //             'company'         => $company,
//     //         ];
//     //     });

//     //     return response()->json([
//     //         'status' => 'success',
//     //         'data'   => $payload,
//     //     ]);
//     // }

//     private function formatInvoiceNumber(?string $refNo, int $id): string
//     {
//         $raw = trim((string) ($refNo ?? ''));
//         if ($raw === '') {
//             return "INV #{$id}";
//         }

//         if (preg_match('/\/SO(\/|$)/i', $raw)) {
//             return (string) preg_replace('/\/SO(\/|$)/i', '/INV$1', $raw, 1);
//         }

//         if (preg_match('/^SO\b/i', $raw)) {
//             return (string) preg_replace('/^SO\b/i', 'INV', $raw, 1);
//         }

//         return $raw;
//     }

//     public function showInvoices(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('invoices_v5');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $cols = [
//                 'id',
//                 'date',
//                 'reference_no',
//                 'contact_id',
//                 'due_date',
//                 'total',
//                 'total_tax',
//                 'total_discount',
//                 'paid_amount',
//                 'status',
//                 'payment_status',
//                 'delivery_status',
//                 'payment_account_code',
//                 'notes',
//             ];

//             $relations = [
//                 'contact:id,name,phone,address,tax_id_type,tax_id_number',
//                 'paymentAccount:code,name',
//                 'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,tax_rate,tax_amount,sub_total',
//                 'items.product:sku,name,unit',
//                 'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no,notes',
//                 'payments.paymentAccount:code,name',
//                 'deliveryItems:id,sale_id,sale_delivery_id',
//                 'deliveryItems.delivery:id,sj_number,delivery_date,status',
//             ];

//             $appendInvoiceNo = function ($collection) {
//                 return $collection->each(function ($sale) {
//                     $sale->invoice_no = $this->formatInvoiceNumber($sale->reference_no, (int) $sale->id);
//                 });
//             };

//             $invoices = $appendInvoiceNo(
//                 Sale::with($relations)
//                     ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//                     ->where('payment_status', 'Lunas')
//                     ->orderByDesc('due_date')
//                     ->orderByDesc('id')
//                     ->get($cols)
//             );

//             $readyDeliveries = $appendInvoiceNo(
//                 Sale::with($relations)
//                     ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//                     ->where('payment_status', '!=', 'Lunas')
//                     ->orderBy('due_date', 'asc')
//                     ->orderBy('id', 'asc')
//                     ->get($cols)
//             );

//             $banks = Account::where(function ($query) {
//                 $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//             })
//                 ->where('is_header', false)
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $company = CompanySetting::orderBy('id', 'asc')
//                 ->first(['name', 'address', 'phone', 'email']);

//             return [
//                 'invoices'        => $invoices,
//                 'readyDeliveries' => $readyDeliveries,
//                 'banks'           => $banks,
//                 'company'         => $company,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/overview
//     public function overview(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('overview');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $sales = Sale::with('contact:id,name')
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get(['id', 'date', 'reference_no', 'notes', 'contact_id']);

//             $topProducts = SaleItem::select(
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

//                 $monthlyQtyMap = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
//                     ->where('sale_items.product_sku', $topProductSku)
//                     ->where('sales.date', '>=', $sixMonthsStart)
//                     ->where('sales.date', '<', $nextMonthStart)
//                     ->select(
//                         DB::raw("DATE_FORMAT(sales.date, '%Y-%m') as ym"),
//                         DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty')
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
//                 'sales'       => $sales,
//                 'topProducts' => $topProducts,
//                 'predictions' => $predictions,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/sales/efaktur
//     public function exportEfaktur()
//     {
//         $sales = Sale::with([
//             'contact:id,name,address',
//             'items:id,sale_id,product_sku,quantity,price,discount,tax_rate,tax_amount',
//             'items.product:sku,name',
//         ])
//             ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//             ->where('total_tax', '>', 0)
//             ->orderByDesc('date')
//             ->get(['id', 'date', 'reference_no', 'contact_id', 'total', 'total_tax']);

//         $headers = [
//             'Content-type'        => 'text/csv',
//             'Content-Disposition' => 'attachment; filename=eFaktur_Keluaran_' . Carbon::now()->format('Ymd') . '.csv',
//             'Pragma'              => 'no-cache',
//             'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//             'Expires'             => '0',
//         ];

//         $callback = function () use ($sales) {
//             $file = fopen('php://output', 'w');
//             fputcsv($file, ['FK', 'KD_JENIS_TRANSAKSI', 'FG_PENGGANTI', 'NOMOR_FAKTUR', 'MASA_PAJAK', 'TAHUN_PAJAK', 'TANGGAL_FAKTUR', 'NPWP', 'NAMA', 'ALAMAT_LENGKAP', 'JUMLAH_DPP', 'JUMLAH_PPN', 'JUMLAH_PPNBM', 'ID_KETERANGAN_TAMBAHAN', 'FG_UANG_MUKA', 'UANG_MUKA_DPP', 'UANG_MUKA_PPN', 'UANG_MUKA_PPNBM', 'REFERENSI']);
//             fputcsv($file, ['OF', 'KODE_OBJEK', 'NAMA', 'HARGA_SATUAN', 'JUMLAH_BARANG', 'TOTAL_HARGA', 'DISKON', 'DPP', 'PPN', 'TARIF_PPNBM', 'PPNBM']);

//             foreach ($sales as $sale) {
//                 $date     = Carbon::parse($sale->date);
//                 $dppTotal = $sale->total - $sale->total_tax;
//                 fputcsv($file, [
//                     'FK', '01', '0', str_replace('/', '', (string) $sale->reference_no), $date->month, $date->year, $date->format('d/m/Y'),
//                     '00.000.000.0-000.000', $sale->contact->name ?? '-', $sale->contact->address ?? '-',
//                     $dppTotal, $sale->total_tax, 0, '', '0', 0, 0, 0, $sale->reference_no,
//                 ]);
//                 foreach ($sale->items as $item) {
//                     if ($item->tax_rate > 0) {
//                         $bruto  = $item->quantity * $item->price;
//                         $diskon = (float) ($item->discount ?? 0);
//                         fputcsv($file, [
//                             'OF', $item->product_sku, $item->product->name ?? $item->product_sku,
//                             $item->price, $item->quantity, $bruto, $diskon, $bruto - $diskon, $item->tax_amount, 0, 0,
//                         ]);
//                     }
//                 }
//             }
//             fclose($file);
//         };

//         return response()->stream($callback, 200, $headers);
//     }

//     // POST /api/web/sales/{id}/approve
//     public function approve(Request $request, int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);
//         $user = $request->user();

//         if (!$this->canApproveOrReject($user)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak! Role Anda tidak memiliki izin untuk menyetujui dokumen ini.',
//             ], 403);
//         }

//         if ($sale->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
//         }

//         $oldData  = $sale->toArray();
//         $approver = $user->full_name ?: $user->name;

//         $sale->update([
//             'status'          => 'Pesanan',
//             'payment_status'  => 'Belum Dibayar',
//             'delivery_status' => 'Belum Dikirim',
//             'notes'           => trim($sale->notes . "\n[DISETUJUI] Oleh: {$approver} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         AuditLog::record(
//             'APPROVE',
//             'Penjualan',
//             "Menyetujui Pesanan Penjualan: " . ($sale->reference_no ?: "SO #{$sale->id}"),
//             'sales',
//             $oldData,
//             $sale->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) berhasil DISETUJUI dan siap diproses Invoice / Pengiriman.', 'data' => $sale]);
//     }

//     // POST /api/web/sales/{id}/reject
//     public function reject(Request $request, int $id): JsonResponse
//     {
//         $sale = Sale::findOrFail($id);
//         $user = $request->user();

//         if (!$this->canApproveOrReject($user)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak! Role Anda tidak memiliki izin untuk menolak dokumen ini.',
//             ], 403);
//         }

//         if ($sale->status !== 'Menunggu Persetujuan') {
//             return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Menunggu Persetujuan yang dapat ditolak.'], 422);
//         }

//         $oldData  = $sale->toArray();
//         $rejecter = $user->full_name ?: $user->name;

//         $sale->update([
//             'status' => 'Ditolak',
//             'notes'  => trim($sale->notes . "\n[DITOLAK] Oleh: {$rejecter} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
//         ]);

//         AuditLog::record(
//             'TOLAK',
//             'Penjualan',
//             "Menolak Pesanan Penjualan: " . ($sale->reference_no ?: "SO #{$sale->id}"),
//             'sales',
//             $oldData,
//             $sale->toArray()
//         );

//         $this->clearRelatedCaches();

//         return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) telah DITOLAK secara permanen.', 'data' => $sale]);
//     }

//     // POST /api/web/sales/{id}/return (Retur penuh seluruh sisa yang sudah terkirim pada SO)
//     public function processReturn(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'warehouse_id' => 'required|exists:warehouses,id',
//             'reason'       => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();
//         try {
//             $sale = Sale::with('items')->lockForUpdate()->findOrFail($id);

//             if ($sale->delivery_status === 'Belum Dikirim') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Belum ada barang yang dikirim pada dokumen ini.'], 422);
//             }

//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
//             $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
//             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
//             $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
//                 ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

//             if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
//                 ], 422);
//             }

//             $oldData  = $sale->toArray();
//             $totalHPP = 0;

//             foreach ($sale->items as $item) {
//                 $qtyToReturn = (int) ($item->delivered_qty ?: $item->quantity);
//                 if ($qtyToReturn <= 0) {
//                     continue;
//                 }

//                 $product = Product::withTrashed()
//                     ->where('sku', $item->product_sku)
//                     ->lockForUpdate()
//                     ->first();

//                 $stock = ProductStock::firstOrCreate(
//                     ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $item->product_sku],
//                     ['quantity' => 0]
//                 );
//                 $stock->quantity += $qtyToReturn;
//                 $stock->save();

//                 $totalHPP += ($qtyToReturn * (float) ($product->hpp ?? 0));
//                 $item->update(['delivered_qty' => 0]);
//             }

//             $now     = Carbon::now();
//             $retCode = $this->generateDocNumber('RET', $now->toDateString());

//             $j1 = Journal::create([
//                 'date'         => $now,
//                 'description'  => "Retur Penjualan (Credit Note) SO #{$sale->id} - {$validated['reason']}",
//                 'reference_no' => $retCode,
//             ]);

//             $entries = [
//                 ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => $sale->total, 'credit' => 0],
//                 ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $sale->total],
//             ];

//             if ($totalHPP > 0) {
//                 $j2 = Journal::create([
//                     'date'         => $now,
//                     'description'  => "Pembalikan HPP Retur SO #{$sale->id}",
//                     'reference_no' => $retCode,
//                 ]);
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => $totalHPP, 'credit' => 0];
//                 $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalHPP];
//             }

//             JournalEntry::insert($entries);

//             $sale->update([
//                 'status'          => 'Diretur',
//                 'delivery_status' => 'Belum Dikirim',
//                 'notes'           => trim($sale->notes . "\n[RETUR] {$validated['reason']} (No. Dokumen: {$retCode})"),
//             ]);

//             AuditLog::record(
//                 'MENGEMBALIKAN',
//                 'Penjualan',
//                 "Memproses Retur Penjualan penuh untuk " . ($sale->reference_no ?: "SO #{$sale->id}") . " (No. Retur: {$retCode}) - {$validated['reason']}",
//                 'sales',
//                 $oldData,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json(['status' => 'success', 'message' => 'Retur Penjualan (Credit Note) berhasil diproses!', 'data' => $sale]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: ' . $e->getMessage()], 500);
//         }
//     }

//     // GET /api/web/sales/aging
//     public function receivableAging(Request $request): JsonResponse
//     {
//         $key = $this->cacheKey('aging');

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () {
//             $unpaidSales = Sale::with([
//                 'contact:id,name,phone',
//                 'items:id,sale_id,product_sku,quantity',
//                 'items.product:sku,name,unit',
//             ])
//                 ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
//                 ->where('payment_status', '!=', 'Lunas')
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

//             foreach ($unpaidSales as $sale) {
//                 $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
//                 if ($remaining <= 0) {
//                     continue;
//                 }

//                 $dueDate     = Carbon::parse($sale->due_date)->startOfDay();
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
//                     'id'           => $sale->id,
//                     'reference_no' => $sale->reference_no ?: 'SO #' . $sale->id,
//                     'customer'     => $sale->contact->name ?? '-',
//                     'phone'        => $sale->contact->phone ?? '',
//                     'due_date'     => $sale->due_date,
//                     'total'        => $remaining,
//                     'category'     => $category,
//                     'days_overdue' => $daysOverdue,
//                     'items'        => $sale->items,
//                 ];
//             }

//             return [
//                 'agingData'    => $agingData,
//                 'details'      => $details,
//                 'totalPiutang' => array_sum($agingData),
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/sales/{id}/convert
//     public function convertToSo(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $sale = Sale::with('items')->lockForUpdate()->findOrFail($id);

//             if ($sale->status !== 'Penawaran') {
//                 DB::rollBack();
//                 return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran yang dapat diubah ke SO.'], 422);
//             }

//             // Pastikan stok seluruh item tidak kosong (0) dan mencukupi sebelum dikonversi menjadi SO
//             $requestedBySku = [];
//             foreach ($sale->items as $item) {
//                 $requestedBySku[$item->product_sku] = ($requestedBySku[$item->product_sku] ?? 0) + (int) $item->quantity;
//             }

//             foreach ($requestedBySku as $sku => $reqQty) {
//                 $product        = Product::where('sku', $sku)->lockForUpdate()->first();
//                 $availableStock = (int) ProductStock::where('product_sku', $sku)->sum('quantity');
//                 $prodName       = $product ? $product->name : $sku;

//                 if ($availableStock <= 0) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => "Gagal konversi ke SO: Stok produk {$prodName} ({$sku}) sedang kosong (0)!",
//                     ], 422);
//                 }

//                 if ($reqQty > $availableStock) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => "Gagal konversi ke SO: Stok produk {$prodName} ({$sku}) tidak mencukupi (Tersedia: {$availableStock}, Diminta: {$reqQty}).",
//                     ], 422);
//                 }
//             }

//             $oldData = $sale->toArray();
//             $refNo   = $this->generateDocNumber('SO', Carbon::now()->toDateString());

//             $sale->update([
//                 'status'          => 'Menunggu Persetujuan',
//                 'payment_status'  => 'Belum Dibayar',
//                 'delivery_status' => 'Belum Dikirim',
//                 'reference_no'    => $refNo,
//                 'notes'           => trim($sale->notes . "\n[Sistem] Klien Setuju. Diubah dari Draf Penawaran ke SO pada " . Carbon::now()->format('d/m/Y')),
//             ]);

//             AuditLog::record(
//                 'UBAH',
//                 'Penjualan',
//                 "Mengonversi Draf Penawaran menjadi SO: {$refNo}",
//                 'sales',
//                 $oldData,
//                 $sale->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Penawaran berhasil diubah menjadi Pesanan Penjualan resmi (Menunggu Persetujuan).',
//                 'data'    => $sale,
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mengonversi penawaran ke SO: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     /**
//      * Helper: Kembalikan stok ke gudang asal sesuai warehouse_log FIFO saat Surat Jalan dihapus.
//      */
//     private function restoreStockFromDeliveryItem(SaleDeliveryItem $dItem): void
//     {
//         $remainingToRestore = (int) $dItem->quantity;
//         if ($remainingToRestore <= 0) {
//             return;
//         }

//         $log = (string) ($dItem->warehouse_log ?? '');
//         if ($log !== '' && preg_match_all('/(\d+)\s+unit\s+dari\s+([^,)]+)/i', $log, $matches, PREG_SET_ORDER)) {
//             foreach ($matches as $m) {
//                 if ($remainingToRestore <= 0) {
//                     break;
//                 }
//                 $qty    = min($remainingToRestore, (int) $m[1]);
//                 $whName = trim($m[2]);
//                 if ($qty <= 0) {
//                     continue;
//                 }

//                 $wh = Warehouse::where('name', $whName)->first(['id']);
//                 if ($wh) {
//                     $stock = ProductStock::firstOrCreate(
//                         ['warehouse_id' => $wh->id, 'product_sku' => $dItem->product_sku],
//                         ['quantity' => 0]
//                     );
//                     $stock->quantity += $qty;
//                     $stock->save();
//                     $remainingToRestore -= $qty;
//                 }
//             }
//         }

//         // Fallback jika nama gudang tidak cocok / log kosong
//         if ($remainingToRestore > 0) {
//             $fallbackStock = ProductStock::where('product_sku', $dItem->product_sku)
//                 ->orderBy('id', 'asc')
//                 ->lockForUpdate()
//                 ->first();

//             if ($fallbackStock) {
//                 $fallbackStock->quantity += $remainingToRestore;
//                 $fallbackStock->save();
//             } else {
//                 $firstWh = Warehouse::orderBy('id', 'asc')->first(['id']);
//                 if ($firstWh) {
//                     ProductStock::create([
//                         'warehouse_id' => $firstWh->id,
//                         'product_sku'  => $dItem->product_sku,
//                         'quantity'     => $remainingToRestore,
//                     ]);
//                 }
//             }
//         }
//     }

//     // ==================== EDIT & HAPUS PESANAN PENJUALAN (SO / INVOICE) ====================

//     // PUT /api/web/sales/{id}
//     // Mendukung edit penuh SO (jika belum ada SJ & pembayaran) atau edit jatuh tempo & catatan saja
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
//             $sale = Sale::with(['items', 'deliveryItems', 'payments'])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             $oldData       = $sale->toArray();
//             $hasDeliveries = $sale->deliveryItems->isNotEmpty() || $sale->items->sum('delivered_qty') > 0;
//             $hasPayments   = $sale->payments->isNotEmpty() || (float) $sale->paid_amount > 0;
//             $isEditingItemsOrCustomer = array_key_exists('items', $validated)
//                 || (isset($validated['contact_id']) && (int) $validated['contact_id'] !== (int) $sale->contact_id);

//             if ($isEditingItemsOrCustomer && ($hasDeliveries || $hasPayments)) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Item atau pelanggan tidak dapat diubah karena dokumen sudah memiliki Surat Jalan atau Pembayaran. Hapus Surat Jalan / Pembayaran terkait terlebih dahulu.',
//                 ], 422);
//             }

//             // Validasi stok produk jika mengedit item pada SO aktif (bukan Penawaran / Ditolak)
//             if (array_key_exists('items', $validated) && !in_array($sale->status, ['Penawaran', 'Ditolak', 'Diretur'], true)) {
//                 $requestedBySku = [];
//                 foreach ($validated['items'] as $item) {
//                     $sku = $item['product_sku'];
//                     $requestedBySku[$sku] = ($requestedBySku[$sku] ?? 0) + (int) $item['quantity'];
//                 }

//                 foreach ($requestedBySku as $sku => $reqQty) {
//                     $product        = Product::where('sku', $sku)->lockForUpdate()->first();
//                     $availableStock = (int) ProductStock::where('product_sku', $sku)->sum('quantity');
//                     $prodName       = $product ? $product->name : $sku;

//                     if ($availableStock <= 0) {
//                         DB::rollBack();
//                         return response()->json([
//                             'status'  => 'error',
//                             'message' => "Gagal menyimpan perubahan: Stok produk {$prodName} ({$sku}) sedang kosong (0)!",
//                         ], 422);
//                     }

//                     if ($reqQty > $availableStock) {
//                         DB::rollBack();
//                         return response()->json([
//                             'status'  => 'error',
//                             'message' => "Gagal menyimpan perubahan: Stok produk {$prodName} ({$sku}) tidak mencukupi (Tersedia: {$availableStock}, Diminta: {$reqQty}).",
//                         ], 422);
//                     }
//                 }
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
//                 SaleItem::where('sale_id', $sale->id)->delete();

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
//                         'sale_id'       => $sale->id,
//                         'product_sku'   => $item['product_sku'],
//                         'quantity'      => $item['quantity'],
//                         'delivered_qty' => 0,
//                         'price'         => $item['price'],
//                         'discount'      => $discount,
//                         'tax_rate'      => $item['tax_rate'],
//                         'tax_amount'    => $taxAmount,
//                         'sub_total'     => $subTotal,
//                     ];

//                     Product::where('sku', $item['product_sku'])->update(['sell_price' => $item['price']]);
//                 }

//                 SaleItem::insert($rowsToInsert);

//                 $updatePayload['total']          = $grandTotal;
//                 $updatePayload['total_tax']      = $grandTax;
//                 $updatePayload['total_discount'] = $grandDiscount;
//             }

//             if (!empty($updatePayload)) {
//                 $sale->update($updatePayload);
//             }

//             $refLabel = $sale->reference_no ?: "SO #{$sale->id}";
//             AuditLog::record(
//                 'UBAH',
//                 'Penjualan',
//                 "Memperbarui dokumen penjualan: {$refLabel} (Total: Rp " . number_format((float) $sale->total, 0, ',', '.') . ')',
//                 'sales',
//                 $oldData,
//                 $sale->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Dokumen {$refLabel} berhasil diperbarui.",
//                 'data'    => $sale->fresh()->load(['contact:id,name', 'items.product:sku,name,unit']),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui dokumen penjualan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/sales/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $sale = Sale::with(['items', 'deliveryItems.delivery:id,sj_number', 'payments'])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             $sjNumbers = $sale->deliveryItems
//                 ->map(fn($di) => $di->delivery?->sj_number)
//                 ->filter()
//                 ->unique()
//                 ->values()
//                 ->all();

//             if (!empty($sjNumbers) || $sale->items->sum('delivered_qty') > 0) {
//                 DB::rollBack();
//                 $sjList = !empty($sjNumbers) ? ' (' . implode(', ', $sjNumbers) . ')' : '';
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Dokumen tidak dapat dihapus karena masih terhubung dengan Surat Jalan{$sjList}. Hapus Surat Jalan terkait terlebih dahulu di menu Pengiriman Penjualan.",
//                 ], 422);
//             }

//             if ($sale->payments->isNotEmpty() || (float) $sale->paid_amount > 0) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Dokumen tidak dapat dihapus karena sudah memiliki riwayat pembayaran. Hapus pembayaran terkait terlebih dahulu di detail Tagihan Penjualan.',
//                 ], 422);
//             }

//             $oldData  = $sale->toArray();
//             $refLabel = $sale->reference_no ?: "SO #{$sale->id}";

//             SaleItem::where('sale_id', $sale->id)->delete();
//             $sale->delete();

//             AuditLog::record(
//                 'HAPUS',
//                 'Penjualan',
//                 "Menghapus dokumen penjualan: {$refLabel}",
//                 'sales',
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
//                 'message' => 'Gagal menghapus dokumen penjualan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // ==================== EDIT & HAPUS SURAT JALAN (DELIVERY) ====================

//     // PUT /api/web/sales/deliveries/{id}
//     public function updateDelivery(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'delivery_date' => 'required|date',
//             'driver_info'   => 'nullable|string|max:150',
//             'notes'         => 'nullable|string|max:500',
//         ]);

//         DB::beginTransaction();
//         try {
//             $delivery = SaleDelivery::lockForUpdate()->findOrFail($id);
//             $oldData  = $delivery->toArray();

//             $delivery->update([
//                 'delivery_date' => $validated['delivery_date'],
//                 'driver_info'   => $validated['driver_info'] ?? null,
//                 'notes'         => $validated['notes'] ?? null,
//             ]);

//             // Selaraskan tanggal jurnal pengiriman agar buku besar & laporan tetap konsisten
//             Journal::where('reference_no', $delivery->sj_number)
//                 ->update(['date' => $validated['delivery_date']]);

//             AuditLog::record(
//                 'UBAH',
//                 'Penjualan',
//                 "Memperbarui Surat Jalan {$delivery->sj_number}",
//                 'sale_deliveries',
//                 $oldData,
//                 $delivery->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Surat Jalan {$delivery->sj_number} berhasil diperbarui.",
//                 'data'    => $delivery->fresh()->load(['contact:id,name,address,phone', 'items.product:sku,name,unit', 'items.sale:id,reference_no,date,payment_status']),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui Surat Jalan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/sales/deliveries/{id}
//     public function destroyDelivery(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $delivery = SaleDelivery::with(['items.saleItem'])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             $oldData        = $delivery->toArray();
//             $sjNumber       = $delivery->sj_number;
//             $wasReturned    = $delivery->status === 'Diretur';
//             $touchedSaleIds = [];

//             foreach ($delivery->items as $dItem) {
//                 // Jika SJ belum pernah diretur, kembalikan stok ke gudang asal & kurangi delivered_qty
//                 if (!$wasReturned) {
//                     $this->restoreStockFromDeliveryItem($dItem);

//                     if ($dItem->sale_item_id) {
//                         $sItem = SaleItem::lockForUpdate()->find($dItem->sale_item_id);
//                         if ($sItem) {
//                             $sItem->update([
//                                 'delivered_qty' => max(0, (int) $sItem->delivered_qty - (int) $dItem->quantity),
//                             ]);
//                         }
//                     }
//                 }

//                 $touchedSaleIds[$dItem->sale_id] = true;
//             }

//             // Hapus jurnal pengiriman (SJ) dan jurnal retur (jika SJ sebelumnya berstatus Diretur)
//             $refsToDelete = [$sjNumber];
//             if ($wasReturned && preg_match_all('/No\.\s*Retur:\s*([^\s)]+)/i', (string) ($delivery->notes ?? ''), $retMatches)) {
//                 foreach ($retMatches[1] as $retRef) {
//                     $refsToDelete[] = trim($retRef);
//                 }
//             }

//             $journals = Journal::whereIn('reference_no', array_unique($refsToDelete))->get(['id']);
//             foreach ($journals as $journal) {
//                 JournalEntry::where('journal_id', $journal->id)->delete();
//                 $journal->delete();
//             }

//             SaleDeliveryItem::where('sale_delivery_id', $delivery->id)->delete();
//             $delivery->delete();

//             // Sinkronisasi ulang status pengiriman semua Invoice terkait
//             foreach (array_keys($touchedSaleIds) as $sId) {
//                 $saleToSync = Sale::lockForUpdate()->find($sId);
//                 if ($saleToSync) {
//                     $this->syncSaleStatuses($saleToSync);
//                 }
//             }

//             AuditLog::record(
//                 'HAPUS',
//                 'Penjualan',
//                 "Menghapus Surat Jalan {$sjNumber} (stok & jurnal terkait telah dibatalkan)",
//                 'sale_deliveries',
//                 $oldData,
//                 null
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Surat Jalan {$sjNumber} berhasil dihapus. Stok gudang, jurnal, dan status pengiriman Invoice telah dikembalikan.",
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus Surat Jalan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // ==================== EDIT & HAPUS PEMBAYARAN INVOICE ====================

//     // PUT /api/web/sales/payments/{paymentId}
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
//             $payment = SalePayment::lockForUpdate()->findOrFail($paymentId);
//             $sale    = Sale::lockForUpdate()->findOrFail($payment->sale_id);

//             $otherPaid = (float) SalePayment::where('sale_id', $sale->id)
//                 ->where('id', '!=', $payment->id)
//                 ->sum('amount');

//             $newAmount = (float) $validated['amount'];
//             if (($otherPaid + $newAmount) > ((float) $sale->total + 1)) {
//                 DB::rollBack();
//                 $maxAllowed = max(0, (float) $sale->total - $otherPaid);
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Nominal melebihi sisa tagihan. Maksimal yang dapat diinput: Rp ' . number_format($maxAllowed, 0, ',', '.'),
//                 ], 422);
//             }

//             $bankAcc = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);
//             $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);

//             if (!$bankAcc || !$arAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (12%) tidak ditemukan di CoA.',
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

//             // Perbarui jurnal pembayaran (GKP)
//             if (!empty($payment->reference_no)) {
//                 $journal = Journal::where('reference_no', $payment->reference_no)->first();
//                 if ($journal) {
//                     $journal->update([
//                         'date'        => $validated['date'],
//                         'description' => "{$validated['payment_type']} Invoice " . ($sale->reference_no ?: "SO #{$sale->id}") . " ({$bankAcc->name}) - Ref: {$payment->reference_no}",
//                     ]);
//                     JournalEntry::where('journal_id', $journal->id)->delete();
//                     JournalEntry::insert([
//                         ['journal_id' => $journal->id, 'account_code' => $bankAcc->code, 'debit' => $newAmount, 'credit' => 0],
//                         ['journal_id' => $journal->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $newAmount],
//                     ]);
//                 }
//             }

//             $totalPaidNow = min((float) $sale->total, $otherPaid + $newAmount);
//             $latestPay    = SalePayment::where('sale_id', $sale->id)->orderByDesc('date')->orderByDesc('id')->first();

//             $sale->update([
//                 'paid_amount'          => $totalPaidNow,
//                 'payment_account_code' => $latestPay?->payment_account_code,
//             ]);
//             $this->syncSaleStatuses($sale);

//             AuditLog::record(
//                 'UBAH',
//                 'Penjualan',
//                 "Memperbarui pembayaran ({$payment->reference_no}) pada " . ($sale->reference_no ?: "SO #{$sale->id}") . " menjadi Rp " . number_format($newAmount, 0, ',', '.') . " via {$bankAcc->name}",
//                 'sale_payments',
//                 $oldPayment,
//                 $payment->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Data pembayaran dan jurnal kas/bank berhasil diperbarui.',
//                 'data'    => $sale->fresh()->load('payments.paymentAccount:code,name'),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui pembayaran: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/sales/payments/{paymentId}
//     public function destroyPayment(int $paymentId): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $payment    = SalePayment::lockForUpdate()->findOrFail($paymentId);
//             $sale       = Sale::lockForUpdate()->findOrFail($payment->sale_id);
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

//             $remainingPaid = (float) SalePayment::where('sale_id', $sale->id)->sum('amount');
//             $latestPay     = SalePayment::where('sale_id', $sale->id)->orderByDesc('date')->orderByDesc('id')->first();

//             $sale->update([
//                 'paid_amount'          => $remainingPaid,
//                 'payment_account_code' => $latestPay?->payment_account_code,
//             ]);
//             $this->syncSaleStatuses($sale);

//             AuditLog::record(
//                 'HAPUS',
//                 'Penjualan',
//                 "Menghapus pembayaran ({$payRef}) sebesar Rp " . number_format((float) $oldPayment['amount'], 0, ',', '.') . " dari " . ($sale->reference_no ?: "SO #{$sale->id}"),
//                 'sale_payments',
//                 $oldPayment,
//                 null
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Pembayaran dan jurnal terkait berhasil dihapus. Status tagihan telah disesuaikan kembali.',
//                 'data'    => $sale->fresh()->load('payments.paymentAccount:code,name'),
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
use App\Models\Sale;
use App\Models\SaleDelivery;
use App\Models\SaleDeliveryItem;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    private const MODULE_NAME   = 'Penjualan';
    private const CACHE_VER_KEY = 'api_web_sales_ver';

    private function resolveReceivableAccountCode(): ?string
    {
        return Account::where('code', 'LIKE', '13%')
            ->where('is_header', false)
            ->orderBy('code', 'asc')
            ->value('code');
    }

    /**
     * Cocokkan sub-akun detail berdasarkan prefix CoA (16% Persediaan, 50% Pendapatan, 60% HPP)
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

    // GET /api/web/sales/approvals
    public function pendingApprovals(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Persetujuan Penjualan.', 'Persetujuan')) {
            return $denied;
        }

        $key = $this->cacheKey('approvals_v1');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $pendingDocuments = Cache::remember($key, now()->addSeconds(60), function () {
            $sales = Sale::with([
                'contact:id,name',
                'items:id,sale_id,product_sku,quantity,price,discount,tax_rate,sub_total',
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

            return $sales->map(function ($sale) {
                return [
                    'id'               => $sale->id,
                    'module'           => 'sale',
                    'doc_type'         => 'Pesanan Penjualan (SO)',
                    'date'             => $sale->date,
                    'due_date'         => $sale->due_date,
                    'reference_no'     => $sale->reference_no ?: "SO #{$sale->id}",
                    'person'           => $sale->contact->name ?? '-',
                    'amount'           => (float) $sale->total,
                    'status'           => $sale->status,
                    'notes'            => $sale->notes,
                    'approve_endpoint' => "/sales/{$sale->id}/approve",
                    'reject_endpoint'  => "/sales/{$sale->id}/reject",
                    'items'            => $sale->items->map(function ($item) {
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
                'permissions'      => $this->salePermissions(),
            ],
        ]);
    }

    private function salePermissions(): array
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
        return "api_web_sales_v{$ver}_{$suffix}";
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

        if ($type === 'SO' || $type === 'QT') {
            $latestDoc = Sale::where('date', '>=', $startOfMonth)
                ->where('date', '<', $nextMonthStart)
                ->where('reference_no', 'LIKE', '%' . $suffix)
                ->orderByDesc('id')
                ->first(['reference_no']);
        } elseif ($type === 'SJ') {
            $latestDoc = SaleDelivery::where('delivery_date', '>=', $startOfMonth)
                ->where('delivery_date', '<', $nextMonthStart)
                ->where('sj_number', 'LIKE', '%' . $suffix)
                ->orderByDesc('id')
                ->first(['sj_number as reference_no']);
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

    private function syncSaleStatuses(Sale $sale): void
    {
        $sale->load('items');

        $totalOrdered   = (int) $sale->items->sum('quantity');
        $totalDelivered = (int) $sale->items->sum('delivered_qty');

        if ($totalDelivered <= 0) {
            $deliveryStatus = 'Belum Dikirim';
        } elseif ($totalDelivered < $totalOrdered) {
            $deliveryStatus = 'Dikirim Sebagian';
        } else {
            $deliveryStatus = 'Terkirim Penuh';
        }

        $remainingPay = max(0, (float) $sale->total - (float) $sale->paid_amount);
        if ($remainingPay <= 1 && (float) $sale->total > 0) {
            $paymentStatus = 'Lunas';
        } elseif ((float) $sale->paid_amount > 0) {
            $paymentStatus = 'Dibayar Sebagian';
        } else {
            $paymentStatus = 'Belum Dibayar';
        }

        if ($sale->status !== 'Diretur' && $sale->status !== 'Ditolak') {
            if ($paymentStatus === 'Lunas' && $deliveryStatus === 'Terkirim Penuh') {
                $mainStatus = 'Selesai';
            } elseif ($paymentStatus === 'Lunas') {
                $mainStatus = 'Tagihan';
            } elseif ($paymentStatus === 'Dibayar Sebagian') {
                $mainStatus = 'Dibayar Sebagian';
            } elseif ($deliveryStatus !== 'Belum Dikirim') {
                $mainStatus = 'Pengiriman';
            } else {
                $mainStatus = 'Pesanan';
            }
        } else {
            $mainStatus = $sale->status;
        }

        $sale->update([
            'status'          => $mainStatus,
            'payment_status'  => $paymentStatus,
            'delivery_status' => $deliveryStatus,
        ]);
    }

    private function formatInvoiceNumber(?string $refNo, int $id): string
    {
        $raw = trim((string) ($refNo ?? ''));
        if ($raw === '') {
            return "INV #{$id}";
        }

        if (preg_match('/\/SO(\/|$)/i', $raw)) {
            return (string) preg_replace('/\/SO(\/|$)/i', '/INV$1', $raw, 1);
        }

        if (preg_match('/^SO\b/i', $raw)) {
            return (string) preg_replace('/^SO\b/i', 'INV', $raw, 1);
        }

        return $raw;
    }

    // GET /api/web/sales
    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat data Penjualan.')) {
            return $denied;
        }

        $status = (string) $request->query('status', '');
        $key    = $this->cacheKey('index_' . ($status !== '' ? md5($status) : 'all'));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () use ($status) {
            $query = Sale::with([
                'contact:id,name',
                'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,tax_rate,sub_total',
                'items.product:sku,name,unit',
                'paymentAccount:code,name',
            ])
                ->orderByDesc('date')
                ->orderByDesc('id');

            if ($status !== '') {
                $query->where('status', $status);
            }

            $sales = $query->get([
                'id',
                'date',
                'due_date',
                'reference_no',
                'contact_id',
                'payment_account_code',
                'total',
                'paid_amount',
                'status',
                'payment_status',
                'delivery_status',
                'notes',
            ]);

            $nextDocNumber = $this->generateDocNumber('SO', Carbon::now()->toDateString());
            $customers     = Contact::where('type', 'Customer')
                ->orderBy('name', 'asc')
                ->get(['id', 'name']);

            $products = Product::query()
                ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
                ->select(
                    'products.sku',
                    'products.name',
                    'products.unit',
                    'products.sell_price',
                    DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
                )
                ->groupBy('products.sku', 'products.name', 'products.unit', 'products.sell_price')
                ->orderBy('products.name', 'asc')
                ->get();

            return [
                'sales'         => $sales,
                'nextDocNumber' => $nextDocNumber,
                'customers'     => $customers,
                'products'      => $products,
            ];
        });

        $payload['permissions'] = $this->salePermissions();

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/sales/{id}
    public function show(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat detail Penjualan.')) {
            return $denied;
        }

        $sale = Sale::with([
            'contact:id,name,phone,address',
            'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,tax_rate,sub_total',
            'items.product:sku,name,unit',
            'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no,notes',
            'payments.paymentAccount:code,name',
            'deliveryItems.delivery:id,sj_number,delivery_date,driver_info,status',
        ])->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => $sale,
        ]);
    }

    // POST /api/web/sales
    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin membuat dokumen Penjualan.')) {
            return $denied;
        }

        $validated = $request->validate([
            'date'                => 'required|date',
            'due_date'            => 'nullable|date',
            'contact_id'          => 'required|exists:contacts,id',
            'notes'               => 'nullable|string',
            'action'              => 'nullable|in:so,quotation',
            'items'               => 'required|array|min:1',
            'items.*.product_sku' => 'required|exists:products,sku',
            'items.*.quantity'    => 'required|integer|min:1',
            'items.*.price'       => 'required|numeric|min:0',
            'items.*.discount'    => 'nullable|numeric|min:0',
            'items.*.tax_rate'    => 'required|integer|in:0,11,12',
        ]);

        DB::beginTransaction();
        try {
            $action = $validated['action'] ?? 'so';

            if ($action === 'so') {
                $requestedBySku = [];
                foreach ($validated['items'] as $item) {
                    $sku = $item['product_sku'];
                    $requestedBySku[$sku] = ($requestedBySku[$sku] ?? 0) + (int) $item['quantity'];
                }

                foreach ($requestedBySku as $sku => $reqQty) {
                    $product        = Product::where('sku', $sku)->lockForUpdate()->first();
                    $availableStock = (int) ProductStock::where('product_sku', $sku)->sum('quantity');
                    $prodName       = $product ? $product->name : $sku;

                    if ($availableStock <= 0) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => 'error',
                            'message' => "Gagal membuat SO: Stok produk {$prodName} ({$sku}) sedang kosong (0)!",
                        ], 422);
                    }

                    if ($reqQty > $availableStock) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => 'error',
                            'message' => "Gagal membuat SO: Stok produk {$prodName} ({$sku}) tidak mencukupi (Tersedia: {$availableStock}, Diminta: {$reqQty}).",
                        ], 422);
                    }
                }
            }

            $prefix = ($action === 'quotation') ? 'QT' : 'SO';
            $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
            $refNo  = $this->generateDocNumber($prefix, $validated['date']);

            $sale = Sale::create([
                'date'            => $validated['date'],
                'due_date'        => $validated['due_date'] ?? $validated['date'],
                'reference_no'    => $refNo,
                'contact_id'      => $validated['contact_id'],
                'status'          => $status,
                'payment_status'  => 'Belum Dibayar',
                'delivery_status' => 'Belum Dikirim',
                'notes'           => $validated['notes'] ?? '',
                'total'           => 0,
                'paid_amount'     => 0,
                'total_tax'       => 0,
                'total_discount'  => 0,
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
                    'sale_id'       => $sale->id,
                    'product_sku'   => $item['product_sku'],
                    'quantity'      => $item['quantity'],
                    'delivered_qty' => 0,
                    'price'         => $item['price'],
                    'discount'      => $discount,
                    'tax_rate'      => $item['tax_rate'],
                    'tax_amount'    => $taxAmount,
                    'sub_total'     => $subTotal,
                ];

                Product::where('sku', $item['product_sku'])->update(['sell_price' => $item['price']]);
            }

            SaleItem::insert($rowsToInsert);

            $sale->update([
                'total'          => $grandTotal,
                'total_tax'      => $grandTax,
                'total_discount' => $grandDiscount,
            ]);

            $msg = ($action === 'quotation') ? 'Draf Penawaran (Quotation)' : 'Pesanan Penjualan (SO)';

            AuditLog::record(
                'TAMBAH',
                'Penjualan',
                "Membuat {$msg} baru: {$refNo} (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ')',
                'sales',
                null,
                $sale->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
                'data'    => $sale->load(['contact:id,name', 'items.product:sku,name,unit']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan dokumen: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/web/sales/deliveries
     * Membuat 1 Surat Jalan (SJ) untuk 1 Pelanggan yang menampung 1 atau beberapa Invoice
     * dengan kuantitas parsial per item (FIFO lintas gudang).
     */
    public function deliver(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin membuat Surat Jalan Penjualan.')) {
            return $denied;
        }

        $validated = $request->validate([
            'contact_id'           => 'required|exists:contacts,id',
            'delivery_date'        => 'nullable|date',
            'driver_info'          => 'nullable|string|max:150',
            'notes'                => 'nullable|string|max:500',
            'items'                => 'required|array|min:1',
            'items.*.sale_id'      => 'required|exists:sales,id',
            'items.*.sale_item_id' => 'required|exists:sale_items,id',
            'items.*.quantity'     => 'required|integer|min:1',
        ]);

        DB::beginTransaction();
        try {
            $contactId    = (int) $validated['contact_id'];
            $deliveryDate = $validated['delivery_date'] ?? Carbon::now()->toDateString();
            $sjNumber     = $this->generateDocNumber('SJ', $deliveryDate);

            // $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
            // $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
            //     ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
            // $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
            //     ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
            // $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
            //     ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

            // if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
            //     DB::rollBack();
            //     return response()->json([
            //         'status'  => 'error',
            //         'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
            //     ], 422);
            // }

            $arAccCode      = $this->resolveReceivableAccountCode();
            $defaultRevCode = $this->resolveAccountCodeByPrefixAndProduct('50')
                ?? $this->resolveAccountCodeByPrefixAndProduct('5');
            $defaultCogsCode = $this->resolveAccountCodeByPrefixAndProduct('60');
            $defaultInvCode  = $this->resolveAccountCodeByPrefixAndProduct('16');

            if (!$arAccCode || !$defaultRevCode || !$defaultCogsCode || !$defaultInvCode) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Konfigurasi Akun (Piutang Usaha 13%, Persediaan 16%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
                ], 422);
            }

            $delivery = SaleDelivery::create([
                'sj_number'     => $sjNumber,
                'contact_id'    => $contactId,
                'delivery_date' => $deliveryDate,
                'driver_info'   => $validated['driver_info'] ?? null,
                'notes'         => $validated['notes'] ?? null,
                'status'        => 'Terkirim',
                'created_by'    => $request->user()?->id,
            ]);

            $totalDeliveredRevenue = 0;
            $totalDeliveredHpp     = 0;
            $revByAccount  = [];
            $hppByAccount  = [];
            $invByAccount  = [];
            $touchedSaleIds        = [];
            $logsBySale            = [];

            foreach ($validated['items'] as $reqItem) {
                $saleId     = (int) $reqItem['sale_id'];
                $saleItemId = (int) $reqItem['sale_item_id'];
                $sendQty    = (int) $reqItem['quantity'];

                $sale = Sale::lockForUpdate()->findOrFail($saleId);

                if ((int) $sale->contact_id !== $contactId) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => '1 Surat Jalan hanya dapat menampung Invoice dari 1 Pelanggan yang sama.',
                    ], 422);
                }

                if (in_array($sale->status, ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'], true)) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Dokumen ' . ($sale->reference_no ?: "SO #{$sale->id}") . ' tidak valid untuk dikirim.',
                    ], 422);
                }

                $saleItem = SaleItem::where('id', $saleItemId)
                    ->where('sale_id', $saleId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $remainingQty = max(0, (int) $saleItem->quantity - (int) $saleItem->delivered_qty);
                if ($sendQty > $remainingQty) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Kuantitas kirim ({$sendQty}) melebihi sisa item ({$remainingQty}) pada " . ($sale->reference_no ?: "SO #{$sale->id}"),
                    ], 422);
                }

                $product = Product::withTrashed()
                    ->where('sku', $saleItem->product_sku)
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Master produk {$saleItem->product_sku} tidak ditemukan.",
                    ], 422);
                }

                $availableStocks = ProductStock::with('warehouse:id,name')
                    ->where('product_sku', $saleItem->product_sku)
                    ->where('quantity', '>', 0)
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                if ($availableStocks->sum('quantity') < $sendQty) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Stok gabungan seluruh gudang tidak mencukupi untuk produk: ' . ($product->name ?? $saleItem->product_sku),
                    ], 422);
                }

                $needed     = $sendQty;
                $takenNotes = [];
                foreach ($availableStocks as $stock) {
                    if ($needed <= 0) {
                        break;
                    }
                    $take             = min($stock->quantity, $needed);
                    $stock->quantity -= $take;
                    $stock->save();
                    $needed -= $take;

                    $whName       = $stock->warehouse ? $stock->warehouse->name : 'Gudang Utama';
                    $takenNotes[] = "{$take} unit dari {$whName}";
                }

                $whLog      = "{$product->name} (" . implode(', ', $takenNotes) . ')';
                $unitHpp    = (float) ($product->hpp ?? 0);
                $itemHpp    = $sendQty * $unitHpp;
                $prevQty    = (int) $saleItem->delivered_qty;
                $newDeliv   = $prevQty + $sendQty;
                $itemTotal  = (float) $saleItem->sub_total;
                $prevRev    = $saleItem->quantity > 0 ? round(($prevQty / $saleItem->quantity) * $itemTotal, 2) : 0;
                $itemRev    = ($newDeliv >= $saleItem->quantity)
                    ? max(0, $itemTotal - $prevRev)
                    : round(($sendQty / $saleItem->quantity) * $itemTotal, 2);

                $totalDeliveredHpp     += $itemHpp;
                $totalDeliveredRevenue += $itemRev;

                $itemRevCode  = $this->resolveAccountCodeByPrefixAndProduct('50', $product->name) ?? $defaultRevCode;
                $itemCogsCode = $this->resolveAccountCodeByPrefixAndProduct('60', $product->name) ?? $defaultCogsCode;
                $itemInvCode  = $this->resolveAccountCodeByPrefixAndProduct('16', $product->name) ?? $defaultInvCode;

                if ($itemRev > 0) {
                    $revByAccount[$itemRevCode] = ($revByAccount[$itemRevCode] ?? 0) + $itemRev;
                }
                if ($itemHpp > 0) {
                    $hppByAccount[$itemCogsCode] = ($hppByAccount[$itemCogsCode] ?? 0) + $itemHpp;
                    $invByAccount[$itemInvCode]  = ($invByAccount[$itemInvCode] ?? 0) + $itemHpp;
                }

                SaleDeliveryItem::create([
                    'sale_delivery_id' => $delivery->id,
                    'sale_id'          => $saleId,
                    'sale_item_id'     => $saleItemId,
                    'product_sku'      => $saleItem->product_sku,
                    'quantity'         => $sendQty,
                    'hpp_unit'         => $unitHpp,
                    'warehouse_log'    => $whLog,
                ]);

                $saleItem->update(['delivered_qty' => $newDeliv]);

                $touchedSaleIds[$saleId] = true;
                $logsBySale[$saleId][]   = $whLog;
            }

            $invoiceRefs = [];
            foreach (array_keys($touchedSaleIds) as $sId) {
                $saleToSync = Sale::lockForUpdate()->findOrFail($sId);
                $saleToSync->update([
                    'notes' => trim($saleToSync->notes . "\n[No. SJ: {$sjNumber}] [AUTO-FIFO] " . implode(' | ', $logsBySale[$sId])),
                ]);
                $this->syncSaleStatuses($saleToSync);
                $invoiceRefs[] = $saleToSync->reference_no ?: "SO #{$saleToSync->id}";
            }

            $invSummary = implode(', ', $invoiceRefs);

            // $entries = [];
            // if ($totalDeliveredRevenue > 0) {
            //     $j1 = Journal::create([
            //         'date'         => $deliveryDate,
            //         'description'  => "Pengiriman Surat Jalan {$sjNumber} ({$invSummary})",
            //         'reference_no' => $sjNumber,
            //     ]);
            //     $entries[] = ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => $totalDeliveredRevenue, 'credit' => 0];
            //     $entries[] = ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => 0, 'credit' => $totalDeliveredRevenue];
            // }

            // if ($totalDeliveredHpp > 0) {
            //     $j2 = Journal::create([
            //         'date'         => $deliveryDate,
            //         'description'  => "HPP Pengiriman Surat Jalan {$sjNumber} ({$invSummary})",
            //         'reference_no' => $sjNumber,
            //     ]);
            //     $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => $totalDeliveredHpp, 'credit' => 0];
            //     $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalDeliveredHpp];
            // }

            $entries = [];
            if ($totalDeliveredRevenue > 0) {
                $j1 = Journal::create([
                    'date'         => $deliveryDate,
                    'description'  => "Pengiriman Surat Jalan {$sjNumber} ({$invSummary})",
                    'reference_no' => $sjNumber,
                ]);
                $entries[] = ['journal_id' => $j1->id, 'account_code' => $arAccCode, 'debit' => $totalDeliveredRevenue, 'credit' => 0];
                foreach ($revByAccount as $accCode => $amt) {
                    $entries[] = ['journal_id' => $j1->id, 'account_code' => $accCode, 'debit' => 0, 'credit' => $amt];
                }
            }

            if ($totalDeliveredHpp > 0) {
                $j2 = Journal::create([
                    'date'         => $deliveryDate,
                    'description'  => "HPP Pengiriman Surat Jalan {$sjNumber} ({$invSummary})",
                    'reference_no' => $sjNumber,
                ]);
                foreach ($hppByAccount as $accCode => $amt) {
                    $entries[] = ['journal_id' => $j2->id, 'account_code' => $accCode, 'debit' => $amt, 'credit' => 0];
                }
                foreach ($invByAccount as $accCode => $amt) {
                    $entries[] = ['journal_id' => $j2->id, 'account_code' => $accCode, 'debit' => 0, 'credit' => $amt];
                }
            }

            if (!empty($entries)) {
                JournalEntry::insert($entries);
            }

            AuditLog::record(
                'KIRIM',
                'Penjualan',
                "Membuat Surat Jalan {$sjNumber} untuk {$invSummary}",
                'sale_deliveries',
                null,
                $delivery->load('items')->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Surat Jalan {$sjNumber} berhasil dibuat untuk {$invSummary}!",
                'data'    => $delivery->load(['contact:id,name,address,phone', 'items.product:sku,name,unit', 'items.sale:id,reference_no']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memproses Surat Jalan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // Legacy single-SO endpoint (jika masih dipanggil dari klien lama)
    public function deliverSingleLegacy(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin membuat Surat Jalan Penjualan.')) {
            return $denied;
        }

        $sale = Sale::with('items')->findOrFail($id);
        $itemsPayload = $sale->items
            ->map(fn($it) => [
                'sale_id'      => $sale->id,
                'sale_item_id' => $it->id,
                'quantity'     => max(0, (int) $it->quantity - (int) $it->delivered_qty),
            ])
            ->filter(fn($r) => $r['quantity'] > 0)
            ->values()
            ->all();

        $subReq = new Request([
            'contact_id' => $sale->contact_id,
            'items'      => $itemsPayload,
        ]);
        $subReq->setUserResolver(fn() => request()->user());

        return $this->deliver($subReq);
    }

    /**
     * POST /api/web/sales/deliveries/{id}/return
     * Retur per dokumen Surat Jalan (mengembalikan stok ke gudang & mengurangi delivered_qty pada Invoice terkait)
     */
    public function returnDelivery(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin memproses retur Surat Jalan Penjualan.')) {
            return $denied;
        }

        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'reason'       => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $delivery = SaleDelivery::with(['items.saleItem', 'items.sale'])->lockForUpdate()->findOrFail($id);

            if ($delivery->status === 'Diretur') {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Surat Jalan ini sudah pernah diretur.'], 422);
            }

            // $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
            // $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
            //     ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
            // $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
            //     ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
            // $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
            //     ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

            // if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
            //     DB::rollBack();
            //     return response()->json([
            //         'status'  => 'error',
            //         'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
            //     ], 422);
            // }

            $arAccCode       = $this->resolveReceivableAccountCode();
            $defaultRevCode  = $this->resolveAccountCodeByPrefixAndProduct('50')
                ?? $this->resolveAccountCodeByPrefixAndProduct('5');
            $defaultCogsCode = $this->resolveAccountCodeByPrefixAndProduct('60');
            $defaultInvCode  = $this->resolveAccountCodeByPrefixAndProduct('16');

            if (!$arAccCode || !$defaultRevCode || !$defaultCogsCode || !$defaultInvCode) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Konfigurasi Akun (Piutang Usaha 13%, Persediaan 16%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
                ], 422);
            }

            // $oldData        = $delivery->toArray();
            // $totalRevReturn = 0;
            // $totalHppReturn = 0;
            // $touchedSaleIds = [];

            // foreach ($delivery->items as $dItem) {
            //     $stock = ProductStock::firstOrCreate(
            //         ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $dItem->product_sku],
            //         ['quantity' => 0]
            //     );
            //     $stock->quantity += $dItem->quantity;
            //     $stock->save();

            //     $totalHppReturn += ($dItem->quantity * (float) $dItem->hpp_unit);

            //     if ($dItem->saleItem) {
            //         $sItem       = SaleItem::lockForUpdate()->find($dItem->sale_item_id);
            //         $propRevenue = $sItem && $sItem->quantity > 0
            //             ? round(($dItem->quantity / $sItem->quantity) * (float) $sItem->sub_total, 2)
            //             : 0;
            //         $totalRevReturn += $propRevenue;

            //         if ($sItem) {
            //             $sItem->update([
            //                 'delivered_qty' => max(0, (int) $sItem->delivered_qty - (int) $dItem->quantity),
            //             ]);
            //         }
            //     }

            //     $touchedSaleIds[$dItem->sale_id] = true;
            // }

            // $now     = Carbon::now();
            // $retCode = $this->generateDocNumber('RET', $now->toDateString());
            // $entries = [];

            // if ($totalRevReturn > 0) {
            //     $j1 = Journal::create([
            //         'date'         => $now,
            //         'description'  => "Retur Surat Jalan {$delivery->sj_number} - {$validated['reason']}",
            //         'reference_no' => $retCode,
            //     ]);
            //     $entries[] = ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => $totalRevReturn, 'credit' => 0];
            //     $entries[] = ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $totalRevReturn];
            // }

            // if ($totalHppReturn > 0) {
            //     $j2 = Journal::create([
            //         'date'         => $now,
            //         'description'  => "Pembalikan HPP Retur {$delivery->sj_number}",
            //         'reference_no' => $retCode,
            //     ]);
            //     $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => $totalHppReturn, 'credit' => 0];
            //     $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalHppReturn];
            // }

            // if (!empty($entries)) {
            //     JournalEntry::insert($entries);
            // }

            $oldData        = $delivery->toArray();
            $totalRevReturn = 0;
            $totalHppReturn = 0;
            $revByAccount   = [];
            $hppByAccount   = [];
            $invByAccount   = [];
            $touchedSaleIds = [];

            foreach ($delivery->items as $dItem) {
                $stock = ProductStock::firstOrCreate(
                    ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $dItem->product_sku],
                    ['quantity' => 0]
                );
                $stock->quantity += $dItem->quantity;
                $stock->save();

                $productName     = Product::withTrashed()->where('sku', $dItem->product_sku)->value('name');
                $itemHpp         = $dItem->quantity * (float) $dItem->hpp_unit;
                $totalHppReturn += $itemHpp;

                if ($itemHpp > 0) {
                    $itemCogsCode = $this->resolveAccountCodeByPrefixAndProduct('60', $productName) ?? $defaultCogsCode;
                    $itemInvCode  = $this->resolveAccountCodeByPrefixAndProduct('16', $productName) ?? $defaultInvCode;
                    $hppByAccount[$itemCogsCode] = ($hppByAccount[$itemCogsCode] ?? 0) + $itemHpp;
                    $invByAccount[$itemInvCode]  = ($invByAccount[$itemInvCode] ?? 0) + $itemHpp;
                }

                if ($dItem->saleItem) {
                    $sItem       = SaleItem::lockForUpdate()->find($dItem->sale_item_id);
                    $propRevenue = $sItem && $sItem->quantity > 0
                        ? round(($dItem->quantity / $sItem->quantity) * (float) $sItem->sub_total, 2)
                        : 0;
                    $totalRevReturn += $propRevenue;

                    if ($propRevenue > 0) {
                        $itemRevCode = $this->resolveAccountCodeByPrefixAndProduct('50', $productName) ?? $defaultRevCode;
                        $revByAccount[$itemRevCode] = ($revByAccount[$itemRevCode] ?? 0) + $propRevenue;
                    }

                    if ($sItem) {
                        $sItem->update([
                            'delivered_qty' => max(0, (int) $sItem->delivered_qty - (int) $dItem->quantity),
                        ]);
                    }
                }

                $touchedSaleIds[$dItem->sale_id] = true;
            }

            $now     = Carbon::now();
            $retCode = $this->generateDocNumber('RET', $now->toDateString());
            $entries = [];

            if ($totalRevReturn > 0) {
                $j1 = Journal::create([
                    'date'         => $now,
                    'description'  => "Retur Surat Jalan {$delivery->sj_number} - {$validated['reason']}",
                    'reference_no' => $retCode,
                ]);
                foreach ($revByAccount as $accCode => $amt) {
                    $entries[] = ['journal_id' => $j1->id, 'account_code' => $accCode, 'debit' => $amt, 'credit' => 0];
                }
                $entries[] = ['journal_id' => $j1->id, 'account_code' => $arAccCode, 'debit' => 0, 'credit' => $totalRevReturn];
            }

            if ($totalHppReturn > 0) {
                $j2 = Journal::create([
                    'date'         => $now,
                    'description'  => "Pembalikan HPP Retur {$delivery->sj_number}",
                    'reference_no' => $retCode,
                ]);
                foreach ($invByAccount as $accCode => $amt) {
                    $entries[] = ['journal_id' => $j2->id, 'account_code' => $accCode, 'debit' => $amt, 'credit' => 0];
                }
                foreach ($hppByAccount as $accCode => $amt) {
                    $entries[] = ['journal_id' => $j2->id, 'account_code' => $accCode, 'debit' => 0, 'credit' => $amt];
                }
            }

            if (!empty($entries)) {
                JournalEntry::insert($entries);
            }

            $delivery->update([
                'status' => 'Diretur',
                'notes'  => trim(($delivery->notes ?? '') . "\n[RETUR] {$validated['reason']} (No. Retur: {$retCode})"),
            ]);

            foreach (array_keys($touchedSaleIds) as $sId) {
                $saleToSync = Sale::lockForUpdate()->find($sId);
                if ($saleToSync) {
                    $saleToSync->update([
                        'notes' => trim($saleToSync->notes . "\n[RETUR SJ {$delivery->sj_number}] {$validated['reason']} ({$retCode})"),
                    ]);
                    $this->syncSaleStatuses($saleToSync);
                }
            }

            AuditLog::record(
                'MENGEMBALIKAN',
                'Penjualan',
                "Memproses Retur Surat Jalan {$delivery->sj_number} (No. Retur: {$retCode}) - {$validated['reason']}",
                'sale_deliveries',
                $oldData,
                $delivery->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Retur Surat Jalan {$delivery->sj_number} berhasil diproses!",
                'data'    => $delivery,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memproses retur Surat Jalan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // POST /api/web/sales/{id}/invoice (DP / Cicilan / Pelunasan Multi-Bank — Invoice Dulu Baru SJ)
    public function invoice(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin mencatat pembayaran tagihan Penjualan.')) {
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
            $sale = Sale::lockForUpdate()->findOrFail($id);

            if (in_array($sale->status, ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'], true)) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Dokumen belum disetujui atau sudah dibatalkan.'], 422);
            }

            $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
            if ($remaining <= 0 || $sale->payment_status === 'Lunas') {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Tagihan ini sudah lunas sepenuhnya.'], 422);
            }

            $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

            if ($payAmount > ($remaining + 1)) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa tagihan.'], 422);
            }

            // $bankAcc = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);
            // $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);

            // if (!$bankAcc || !$arAcc) {
            //     DB::rollBack();
            //     return response()->json(['status' => 'error', 'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (12%) tidak ditemukan di CoA.'], 422);
            // }

            $bankAcc   = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);
            $arAccCode = $this->resolveReceivableAccountCode();

            if (!$bankAcc || !$arAccCode) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (13%) tidak ditemukan di CoA.'], 422);
            }

            $oldData     = $sale->toArray();
            $paymentDate = Carbon::parse($validated['due_date']);
            $journalCode = $this->generateDocNumber('GKP', $validated['due_date']);

            $newPaidAmount = min((float) $sale->total, (float) $sale->paid_amount + $payAmount);
            $isFullyPaid   = ($sale->total - $newPaidAmount) <= 1;
            $paymentType   = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($sale->paid_amount == 0 ? 'DP' : 'Cicilan'));

            SalePayment::create([
                'sale_id'              => $sale->id,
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

            $sale->update([
                'paid_amount'          => $newPaidAmount,
                'due_date'             => $isFullyPaid ? $validated['due_date'] : $sale->due_date,
                'payment_account_code' => $validated['payment_account'],
                'notes'                => trim($sale->notes . "\n[{$noteTag} | {$bankAcc->name}] Ref: {$journalCode}"),
            ]);

            $this->syncSaleStatuses($sale);

            $j1 = Journal::create([
                'date'         => $validated['due_date'],
                'description'  => "{$paymentType} Invoice " . ($sale->reference_no ?: "SO #{$sale->id}") . " ({$bankAcc->name}) - Ref: {$journalCode}",
                'reference_no' => $journalCode,
            ]);

            // JournalEntry::insert([
            //     ['journal_id' => $j1->id, 'account_code' => $bankAcc->code, 'debit' => $payAmount, 'credit' => 0],
            //     ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $payAmount],
            // ]);

            JournalEntry::insert([
                ['journal_id' => $j1->id, 'account_code' => $bankAcc->code, 'debit' => $payAmount, 'credit' => 0],
                ['journal_id' => $j1->id, 'account_code' => $arAccCode, 'debit' => 0, 'credit' => $payAmount],
            ]);

            AuditLog::record(
                'BAYAR',
                'Penjualan',
                "Mencatat {$paymentType} Rp " . number_format($payAmount, 0, ',', '.') . " untuk " . ($sale->reference_no ?: "SO #{$sale->id}") . " via {$bankAcc->name} (Ref: {$journalCode})",
                'sales',
                $oldData,
                $sale->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            $statusMsg = $isFullyPaid
                ? "Tagihan LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
                : "{$paymentType} sebesar Rp " . number_format($payAmount, 0, ',', '.') . " ke {$bankAcc->name} berhasil dicatat!";

            return response()->json([
                'status'  => 'success',
                'message' => $statusMsg,
                'data'    => $sale->load('payments.paymentAccount:code,name'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran: ' . $e->getMessage()], 500);
        }
    }

    // GET /api/web/sales/deliveries
    public function showDeliveries(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Pengiriman Penjualan.')) {
            return $denied;
        }

        $key = $this->cacheKey('deliveries_v2');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $deliveries = SaleDelivery::with([
                'contact:id,name,address,phone',
                'items:id,sale_delivery_id,sale_id,sale_item_id,product_sku,quantity,warehouse_log',
                'items.product:sku,name,unit',
                'items.sale:id,reference_no,date,payment_status',
            ])
                ->orderByDesc('delivery_date')
                ->orderByDesc('id')
                ->get();

            $eligibleInvoices = Sale::with([
                'contact:id,name,address,phone',
                'items:id,sale_id,product_sku,quantity,delivered_qty,price,sub_total',
                'items.product:sku,name,unit',
            ])
                ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
                ->where('delivery_status', '!=', 'Terkirim Penuh')
                ->orderBy('date', 'asc')
                ->orderBy('id', 'asc')
                ->get([
                    'id',
                    'date',
                    'due_date',
                    'reference_no',
                    'contact_id',
                    'total',
                    'paid_amount',
                    'status',
                    'payment_status',
                    'delivery_status',
                ]);

            $warehouses = Warehouse::orderBy('name', 'asc')->get(['id', 'code', 'name']);
            $company    = CompanySetting::orderBy('id', 'asc')->first(['name', 'address', 'phone', 'email']);

            return [
                'deliveries'       => $deliveries,
                'eligibleInvoices' => $eligibleInvoices,
                'warehouses'       => $warehouses,
                'company'          => $company,
            ];
        });

        $payload['permissions'] = $this->salePermissions();

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/sales/invoices
    public function showInvoices(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Tagihan Penjualan.')) {
            return $denied;
        }

        $key = $this->cacheKey('invoices_v5');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $cols = [
                'id',
                'date',
                'reference_no',
                'contact_id',
                'due_date',
                'total',
                'total_tax',
                'total_discount',
                'paid_amount',
                'status',
                'payment_status',
                'delivery_status',
                'payment_account_code',
                'notes',
            ];

            $relations = [
                'contact:id,name,phone,address,tax_id_type,tax_id_number',
                'paymentAccount:code,name',
                'items:id,sale_id,product_sku,quantity,delivered_qty,price,discount,tax_rate,tax_amount,sub_total',
                'items.product:sku,name,unit',
                'payments:id,sale_id,date,payment_type,payment_account_code,amount,reference_no,notes',
                'payments.paymentAccount:code,name',
                'deliveryItems:id,sale_id,sale_delivery_id',
                'deliveryItems.delivery:id,sj_number,delivery_date,status',
            ];

            $appendInvoiceNo = function ($collection) {
                return $collection->each(function ($sale) {
                    $sale->invoice_no = $this->formatInvoiceNumber($sale->reference_no, (int) $sale->id);
                });
            };

            $invoices = $appendInvoiceNo(
                Sale::with($relations)
                    ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
                    ->where('payment_status', 'Lunas')
                    ->orderByDesc('due_date')
                    ->orderByDesc('id')
                    ->get($cols)
            );

            $readyDeliveries = $appendInvoiceNo(
                Sale::with($relations)
                    ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
                    ->where('payment_status', '!=', 'Lunas')
                    ->orderBy('due_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get($cols)
            );

            $banks = Account::where(function ($query) {
                $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
            })
                ->where('is_header', false)
                ->orderBy('code', 'asc')
                ->get(['code', 'name']);

            $company = CompanySetting::orderBy('id', 'asc')
                ->first(['name', 'address', 'phone', 'email']);

            return [
                'invoices'        => $invoices,
                'readyDeliveries' => $readyDeliveries,
                'banks'           => $banks,
                'company'         => $company,
            ];
        });

        $payload['permissions'] = $this->salePermissions();

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/sales/overview
    public function overview(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Overview Penjualan.')) {
            return $denied;
        }

        $key = $this->cacheKey('overview');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $sales = Sale::with('contact:id,name')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get(['id', 'date', 'reference_no', 'notes', 'contact_id']);

            $topProducts = SaleItem::select(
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

                $monthlyQtyMap = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
                    ->where('sale_items.product_sku', $topProductSku)
                    ->where('sales.date', '>=', $sixMonthsStart)
                    ->where('sales.date', '<', $nextMonthStart)
                    ->select(
                        DB::raw("DATE_FORMAT(sales.date, '%Y-%m') as ym"),
                        DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty')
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
                'sales'       => $sales,
                'topProducts' => $topProducts,
                'predictions' => $predictions,
            ];
        });

        $payload['permissions'] = $this->salePermissions();

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/sales/efaktur
    public function exportEfaktur()
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin mengekspor e-Faktur Penjualan.')) {
            return $denied;
        }

        $sales = Sale::with([
            'contact:id,name,address',
            'items:id,sale_id,product_sku,quantity,price,discount,tax_rate,tax_amount',
            'items.product:sku,name',
        ])
            ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
            ->where('total_tax', '>', 0)
            ->orderByDesc('date')
            ->get(['id', 'date', 'reference_no', 'contact_id', 'total', 'total_tax']);

        $headers = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename=eFaktur_Keluaran_' . Carbon::now()->format('Ymd') . '.csv',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($sales) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['FK', 'KD_JENIS_TRANSAKSI', 'FG_PENGGANTI', 'NOMOR_FAKTUR', 'MASA_PAJAK', 'TAHUN_PAJAK', 'TANGGAL_FAKTUR', 'NPWP', 'NAMA', 'ALAMAT_LENGKAP', 'JUMLAH_DPP', 'JUMLAH_PPN', 'JUMLAH_PPNBM', 'ID_KETERANGAN_TAMBAHAN', 'FG_UANG_MUKA', 'UANG_MUKA_DPP', 'UANG_MUKA_PPN', 'UANG_MUKA_PPNBM', 'REFERENSI']);
            fputcsv($file, ['OF', 'KODE_OBJEK', 'NAMA', 'HARGA_SATUAN', 'JUMLAH_BARANG', 'TOTAL_HARGA', 'DISKON', 'DPP', 'PPN', 'TARIF_PPNBM', 'PPNBM']);

            foreach ($sales as $sale) {
                $date     = Carbon::parse($sale->date);
                $dppTotal = $sale->total - $sale->total_tax;
                fputcsv($file, [
                    'FK', '01', '0', str_replace('/', '', (string) $sale->reference_no), $date->month, $date->year, $date->format('d/m/Y'),
                    '00.000.000.0-000.000', $sale->contact->name ?? '-', $sale->contact->address ?? '-',
                    $dppTotal, $sale->total_tax, 0, '', '0', 0, 0, 0, $sale->reference_no,
                ]);
                foreach ($sale->items as $item) {
                    if ($item->tax_rate > 0) {
                        $bruto  = $item->quantity * $item->price;
                        $diskon = (float) ($item->discount ?? 0);
                        fputcsv($file, [
                            'OF', $item->product_sku, $item->product->name ?? $item->product_sku,
                            $item->price, $item->quantity, $bruto, $diskon, $bruto - $diskon, $item->tax_amount, 0, 0,
                        ]);
                    }
                }
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // POST /api/web/sales/{id}/approve
    public function approve(Request $request, int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);
        $user = $request->user();

        if (!$this->canApproveOrReject($user)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses Ditolak! Role Anda tidak memiliki izin Persetujuan (U) untuk menyetujui dokumen ini.',
            ], 403);
        }

        if ($sale->status !== 'Menunggu Persetujuan') {
            return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
        }

        $oldData  = $sale->toArray();
        $approver = $user->full_name ?: $user->name;

        $sale->update([
            'status'          => 'Pesanan',
            'payment_status'  => 'Belum Dibayar',
            'delivery_status' => 'Belum Dikirim',
            'notes'           => trim($sale->notes . "\n[DISETUJUI] Oleh: {$approver} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
        ]);

        AuditLog::record(
            'APPROVE',
            'Penjualan',
            "Menyetujui Pesanan Penjualan: " . ($sale->reference_no ?: "SO #{$sale->id}"),
            'sales',
            $oldData,
            $sale->toArray()
        );

        $this->clearRelatedCaches();

        return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) berhasil DISETUJUI dan siap diproses Invoice / Pengiriman.', 'data' => $sale]);
    }

    // POST /api/web/sales/{id}/reject
    public function reject(Request $request, int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);
        $user = $request->user();

        if (!$this->canApproveOrReject($user)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses Ditolak! Role Anda tidak memiliki izin Persetujuan (U) untuk menolak dokumen ini.',
            ], 403);
        }

        if ($sale->status !== 'Menunggu Persetujuan') {
            return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Menunggu Persetujuan yang dapat ditolak.'], 422);
        }

        $oldData  = $sale->toArray();
        $rejecter = $user->full_name ?: $user->name;

        $sale->update([
            'status' => 'Ditolak',
            'notes'  => trim($sale->notes . "\n[DITOLAK] Oleh: {$rejecter} (" . Carbon::now()->format('d/m/Y H:i') . ')'),
        ]);

        AuditLog::record(
            'TOLAK',
            'Penjualan',
            "Menolak Pesanan Penjualan: " . ($sale->reference_no ?: "SO #{$sale->id}"),
            'sales',
            $oldData,
            $sale->toArray()
        );

        $this->clearRelatedCaches();

        return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) telah DITOLAK secara permanen.', 'data' => $sale]);
    }

    // POST /api/web/sales/{id}/return (Retur penuh seluruh sisa yang sudah terkirim pada SO)
    public function processReturn(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin memproses retur Penjualan.')) {
            return $denied;
        }

        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'reason'       => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $sale = Sale::with('items')->lockForUpdate()->findOrFail($id);

            if ($sale->delivery_status === 'Belum Dikirim') {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Belum ada barang yang dikirim pada dokumen ini.'], 422);
            }

            // $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);
            // $revAcc  = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first(['code'])
            //     ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first(['code']);
            // $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first(['code'])
            //     ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first(['code']);
            // $invAcc  = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first(['code'])
            //     ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first(['code']);

            // if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
            //     DB::rollBack();
            //     return response()->json([
            //         'status'  => 'error',
            //         'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
            //     ], 422);
            // }

            // $oldData  = $sale->toArray();
            // $totalHPP = 0;

            // foreach ($sale->items as $item) {
            //     $qtyToReturn = (int) ($item->delivered_qty ?: $item->quantity);
            //     if ($qtyToReturn <= 0) {
            //         continue;
            //     }

            //     $product = Product::withTrashed()
            //         ->where('sku', $item->product_sku)
            //         ->lockForUpdate()
            //         ->first();

            //     $stock = ProductStock::firstOrCreate(
            //         ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $item->product_sku],
            //         ['quantity' => 0]
            //     );
            //     $stock->quantity += $qtyToReturn;
            //     $stock->save();

            //     $totalHPP += ($qtyToReturn * (float) ($product->hpp ?? 0));
            //     $item->update(['delivered_qty' => 0]);
            // }

            // $now     = Carbon::now();
            // $retCode = $this->generateDocNumber('RET', $now->toDateString());

            // $j1 = Journal::create([
            //     'date'         => $now,
            //     'description'  => "Retur Penjualan (Credit Note) SO #{$sale->id} - {$validated['reason']}",
            //     'reference_no' => $retCode,
            // ]);

            // $entries = [
            //     ['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => $sale->total, 'credit' => 0],
            //     ['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $sale->total],
            // ];

            // if ($totalHPP > 0) {
            //     $j2 = Journal::create([
            //         'date'         => $now,
            //         'description'  => "Pembalikan HPP Retur SO #{$sale->id}",
            //         'reference_no' => $retCode,
            //     ]);
            //     $entries[] = ['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => $totalHPP, 'credit' => 0];
            //     $entries[] = ['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalHPP];
            // }

            // JournalEntry::insert($entries);

            $arAccCode       = $this->resolveReceivableAccountCode();
            $defaultRevCode  = $this->resolveAccountCodeByPrefixAndProduct('50')
                ?? $this->resolveAccountCodeByPrefixAndProduct('5');
            $defaultCogsCode = $this->resolveAccountCodeByPrefixAndProduct('60');
            $defaultInvCode  = $this->resolveAccountCodeByPrefixAndProduct('16');

            if (!$arAccCode || !$defaultRevCode || !$defaultCogsCode || !$defaultInvCode) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Konfigurasi Akun (Piutang Usaha 13%, Persediaan 16%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!',
                ], 422);
            }

            $oldData      = $sale->toArray();
            $totalHPP     = 0;
            $revByAccount = [];
            $hppByAccount = [];
            $invByAccount = [];

            foreach ($sale->items as $item) {
                $qtyToReturn = (int) ($item->delivered_qty ?: $item->quantity);
                if ($qtyToReturn <= 0) {
                    continue;
                }

                $product = Product::withTrashed()
                    ->where('sku', $item->product_sku)
                    ->lockForUpdate()
                    ->first();

                $stock = ProductStock::firstOrCreate(
                    ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $item->product_sku],
                    ['quantity' => 0]
                );
                $stock->quantity += $qtyToReturn;
                $stock->save();

                $prodName  = $product?->name;
                $itemHpp   = $qtyToReturn * (float) ($product->hpp ?? 0);
                $totalHPP += $itemHpp;

                $itemRevCode = $this->resolveAccountCodeByPrefixAndProduct('50', $prodName) ?? $defaultRevCode;
                $revByAccount[$itemRevCode] = ($revByAccount[$itemRevCode] ?? 0) + (float) $item->sub_total;

                if ($itemHpp > 0) {
                    $itemCogsCode = $this->resolveAccountCodeByPrefixAndProduct('60', $prodName) ?? $defaultCogsCode;
                    $itemInvCode  = $this->resolveAccountCodeByPrefixAndProduct('16', $prodName) ?? $defaultInvCode;
                    $hppByAccount[$itemCogsCode] = ($hppByAccount[$itemCogsCode] ?? 0) + $itemHpp;
                    $invByAccount[$itemInvCode]  = ($invByAccount[$itemInvCode] ?? 0) + $itemHpp;
                }

                $item->update(['delivered_qty' => 0]);
            }

            $sumRev = array_sum($revByAccount);
            if (empty($revByAccount)) {
                $revByAccount[$defaultRevCode] = (float) $sale->total;
            } elseif (abs($sumRev - (float) $sale->total) > 0.001) {
                $lastRevKey = array_key_last($revByAccount);
                $revByAccount[$lastRevKey] += ((float) $sale->total - $sumRev);
            }

            $now     = Carbon::now();
            $retCode = $this->generateDocNumber('RET', $now->toDateString());

            $j1 = Journal::create([
                'date'         => $now,
                'description'  => "Retur Penjualan (Credit Note) SO #{$sale->id} - {$validated['reason']}",
                'reference_no' => $retCode,
            ]);

            $entries = [];
            foreach ($revByAccount as $accCode => $amt) {
                if ($amt > 0) {
                    $entries[] = ['journal_id' => $j1->id, 'account_code' => $accCode, 'debit' => $amt, 'credit' => 0];
                }
            }
            $entries[] = ['journal_id' => $j1->id, 'account_code' => $arAccCode, 'debit' => 0, 'credit' => (float) $sale->total];

            if ($totalHPP > 0) {
                $j2 = Journal::create([
                    'date'         => $now,
                    'description'  => "Pembalikan HPP Retur SO #{$sale->id}",
                    'reference_no' => $retCode,
                ]);
                foreach ($invByAccount as $accCode => $amt) {
                    $entries[] = ['journal_id' => $j2->id, 'account_code' => $accCode, 'debit' => $amt, 'credit' => 0];
                }
                foreach ($hppByAccount as $accCode => $amt) {
                    $entries[] = ['journal_id' => $j2->id, 'account_code' => $accCode, 'debit' => 0, 'credit' => $amt];
                }
            }

            JournalEntry::insert($entries);

            $sale->update([
                'status'          => 'Diretur',
                'delivery_status' => 'Belum Dikirim',
                'notes'           => trim($sale->notes . "\n[RETUR] {$validated['reason']} (No. Dokumen: {$retCode})"),
            ]);

            AuditLog::record(
                'MENGEMBALIKAN',
                'Penjualan',
                "Memproses Retur Penjualan penuh untuk " . ($sale->reference_no ?: "SO #{$sale->id}") . " (No. Retur: {$retCode}) - {$validated['reason']}",
                'sales',
                $oldData,
                $sale->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json(['status' => 'success', 'message' => 'Retur Penjualan (Credit Note) berhasil diproses!', 'data' => $sale]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: ' . $e->getMessage()], 500);
        }
    }

    // GET /api/web/sales/aging
    public function receivableAging(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat Umur Piutang (AR).')) {
            return $denied;
        }

        $key = $this->cacheKey('aging');

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () {
            $unpaidSales = Sale::with([
                'contact:id,name,phone',
                'items:id,sale_id,product_sku,quantity',
                'items.product:sku,name,unit',
            ])
                ->whereNotIn('status', ['Penawaran', 'Menunggu Persetujuan', 'Ditolak', 'Diretur'])
                ->where('payment_status', '!=', 'Lunas')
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

            foreach ($unpaidSales as $sale) {
                $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
                if ($remaining <= 0) {
                    continue;
                }

                $dueDate     = Carbon::parse($sale->due_date)->startOfDay();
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
                    'id'           => $sale->id,
                    'reference_no' => $sale->reference_no ?: 'SO #' . $sale->id,
                    'customer'     => $sale->contact->name ?? '-',
                    'phone'        => $sale->contact->phone ?? '',
                    'due_date'     => $sale->due_date,
                    'total'        => $remaining,
                    'category'     => $category,
                    'days_overdue' => $daysOverdue,
                    'items'        => $sale->items,
                ];
            }

            return [
                'agingData'    => $agingData,
                'details'      => $details,
                'totalPiutang' => array_sum($agingData),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // POST /api/web/sales/{id}/convert
    public function convertToSo(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengonversi Penawaran ke SO.')) {
            return $denied;
        }

        DB::beginTransaction();
        try {
            $sale = Sale::with('items')->lockForUpdate()->findOrFail($id);

            if ($sale->status !== 'Penawaran') {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran yang dapat diubah ke SO.'], 422);
            }

            $requestedBySku = [];
            foreach ($sale->items as $item) {
                $requestedBySku[$item->product_sku] = ($requestedBySku[$item->product_sku] ?? 0) + (int) $item->quantity;
            }

            foreach ($requestedBySku as $sku => $reqQty) {
                $product        = Product::where('sku', $sku)->lockForUpdate()->first();
                $availableStock = (int) ProductStock::where('product_sku', $sku)->sum('quantity');
                $prodName       = $product ? $product->name : $sku;

                if ($availableStock <= 0) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Gagal konversi ke SO: Stok produk {$prodName} ({$sku}) sedang kosong (0)!",
                    ], 422);
                }

                if ($reqQty > $availableStock) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Gagal konversi ke SO: Stok produk {$prodName} ({$sku}) tidak mencukupi (Tersedia: {$availableStock}, Diminta: {$reqQty}).",
                    ], 422);
                }
            }

            $oldData = $sale->toArray();
            $refNo   = $this->generateDocNumber('SO', Carbon::now()->toDateString());

            $sale->update([
                'status'          => 'Menunggu Persetujuan',
                'payment_status'  => 'Belum Dibayar',
                'delivery_status' => 'Belum Dikirim',
                'reference_no'    => $refNo,
                'notes'           => trim($sale->notes . "\n[Sistem] Klien Setuju. Diubah dari Draf Penawaran ke SO pada " . Carbon::now()->format('d/m/Y')),
            ]);

            AuditLog::record(
                'UBAH',
                'Penjualan',
                "Mengonversi Draf Penawaran menjadi SO: {$refNo}",
                'sales',
                $oldData,
                $sale->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Penawaran berhasil diubah menjadi Pesanan Penjualan resmi (Menunggu Persetujuan).',
                'data'    => $sale,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengonversi penawaran ke SO: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper: Kembalikan stok ke gudang asal sesuai warehouse_log FIFO saat Surat Jalan dihapus.
     */
    private function restoreStockFromDeliveryItem(SaleDeliveryItem $dItem): void
    {
        $remainingToRestore = (int) $dItem->quantity;
        if ($remainingToRestore <= 0) {
            return;
        }

        $log = (string) ($dItem->warehouse_log ?? '');
        if ($log !== '' && preg_match_all('/(\d+)\s+unit\s+dari\s+([^,)]+)/i', $log, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                if ($remainingToRestore <= 0) {
                    break;
                }
                $qty    = min($remainingToRestore, (int) $m[1]);
                $whName = trim($m[2]);
                if ($qty <= 0) {
                    continue;
                }

                $wh = Warehouse::where('name', $whName)->first(['id']);
                if ($wh) {
                    $stock = ProductStock::firstOrCreate(
                        ['warehouse_id' => $wh->id, 'product_sku' => $dItem->product_sku],
                        ['quantity' => 0]
                    );
                    $stock->quantity += $qty;
                    $stock->save();
                    $remainingToRestore -= $qty;
                }
            }
        }

        if ($remainingToRestore > 0) {
            $fallbackStock = ProductStock::where('product_sku', $dItem->product_sku)
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->first();

            if ($fallbackStock) {
                $fallbackStock->quantity += $remainingToRestore;
                $fallbackStock->save();
            } else {
                $firstWh = Warehouse::orderBy('id', 'asc')->first(['id']);
                if ($firstWh) {
                    ProductStock::create([
                        'warehouse_id' => $firstWh->id,
                        'product_sku'  => $dItem->product_sku,
                        'quantity'     => $remainingToRestore,
                    ]);
                }
            }
        }
    }

    // ==================== EDIT & HAPUS PESANAN PENJUALAN (SO / INVOICE) ====================

    // PUT /api/web/sales/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah dokumen Penjualan.')) {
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
            $sale = Sale::with(['items', 'deliveryItems', 'payments'])
                ->lockForUpdate()
                ->findOrFail($id);

            $oldData       = $sale->toArray();
            $hasDeliveries = $sale->deliveryItems->isNotEmpty() || $sale->items->sum('delivered_qty') > 0;
            $hasPayments   = $sale->payments->isNotEmpty() || (float) $sale->paid_amount > 0;
            $isEditingItemsOrCustomer = array_key_exists('items', $validated)
                || (isset($validated['contact_id']) && (int) $validated['contact_id'] !== (int) $sale->contact_id);

            if ($isEditingItemsOrCustomer && ($hasDeliveries || $hasPayments)) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Item atau pelanggan tidak dapat diubah karena dokumen sudah memiliki Surat Jalan atau Pembayaran. Hapus Surat Jalan / Pembayaran terkait terlebih dahulu.',
                ], 422);
            }

            if (array_key_exists('items', $validated) && !in_array($sale->status, ['Penawaran', 'Ditolak', 'Diretur'], true)) {
                $requestedBySku = [];
                foreach ($validated['items'] as $item) {
                    $sku = $item['product_sku'];
                    $requestedBySku[$sku] = ($requestedBySku[$sku] ?? 0) + (int) $item['quantity'];
                }

                foreach ($requestedBySku as $sku => $reqQty) {
                    $product        = Product::where('sku', $sku)->lockForUpdate()->first();
                    $availableStock = (int) ProductStock::where('product_sku', $sku)->sum('quantity');
                    $prodName       = $product ? $product->name : $sku;

                    if ($availableStock <= 0) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => 'error',
                            'message' => "Gagal menyimpan perubahan: Stok produk {$prodName} ({$sku}) sedang kosong (0)!",
                        ], 422);
                    }

                    if ($reqQty > $availableStock) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => 'error',
                            'message' => "Gagal menyimpan perubahan: Stok produk {$prodName} ({$sku}) tidak mencukupi (Tersedia: {$availableStock}, Diminta: {$reqQty}).",
                        ], 422);
                    }
                }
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
                SaleItem::where('sale_id', $sale->id)->delete();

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
                        'sale_id'       => $sale->id,
                        'product_sku'   => $item['product_sku'],
                        'quantity'      => $item['quantity'],
                        'delivered_qty' => 0,
                        'price'         => $item['price'],
                        'discount'      => $discount,
                        'tax_rate'      => $item['tax_rate'],
                        'tax_amount'    => $taxAmount,
                        'sub_total'     => $subTotal,
                    ];

                    Product::where('sku', $item['product_sku'])->update(['sell_price' => $item['price']]);
                }

                SaleItem::insert($rowsToInsert);

                $updatePayload['total']          = $grandTotal;
                $updatePayload['total_tax']      = $grandTax;
                $updatePayload['total_discount'] = $grandDiscount;
            }

            if (!empty($updatePayload)) {
                $sale->update($updatePayload);
            }

            $refLabel = $sale->reference_no ?: "SO #{$sale->id}";
            AuditLog::record(
                'UBAH',
                'Penjualan',
                "Memperbarui dokumen penjualan: {$refLabel} (Total: Rp " . number_format((float) $sale->total, 0, ',', '.') . ')',
                'sales',
                $oldData,
                $sale->fresh()->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Dokumen {$refLabel} berhasil diperbarui.",
                'data'    => $sale->fresh()->load(['contact:id,name', 'items.product:sku,name,unit']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui dokumen penjualan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/sales/{id}
    public function destroy(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus dokumen Penjualan.')) {
            return $denied;
        }

        DB::beginTransaction();
        try {
            $sale = Sale::with(['items', 'deliveryItems.delivery:id,sj_number', 'payments'])
                ->lockForUpdate()
                ->findOrFail($id);

            $sjNumbers = $sale->deliveryItems
                ->map(fn($di) => $di->delivery?->sj_number)
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (!empty($sjNumbers) || $sale->items->sum('delivered_qty') > 0) {
                DB::rollBack();
                $sjList = !empty($sjNumbers) ? ' (' . implode(', ', $sjNumbers) . ')' : '';
                return response()->json([
                    'status'  => 'error',
                    'message' => "Dokumen tidak dapat dihapus karena masih terhubung dengan Surat Jalan{$sjList}. Hapus Surat Jalan terkait terlebih dahulu di menu Pengiriman Penjualan.",
                ], 422);
            }

            if ($sale->payments->isNotEmpty() || (float) $sale->paid_amount > 0) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Dokumen tidak dapat dihapus karena sudah memiliki riwayat pembayaran. Hapus pembayaran terkait terlebih dahulu di detail Tagihan Penjualan.',
                ], 422);
            }

            $oldData  = $sale->toArray();
            $refLabel = $sale->reference_no ?: "SO #{$sale->id}";

            SaleItem::where('sale_id', $sale->id)->delete();
            $sale->delete();

            AuditLog::record(
                'HAPUS',
                'Penjualan',
                "Menghapus dokumen penjualan: {$refLabel}",
                'sales',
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
                'message' => 'Gagal menghapus dokumen penjualan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ==================== EDIT & HAPUS SURAT JALAN (DELIVERY) ====================

    // PUT /api/web/sales/deliveries/{id}
    public function updateDelivery(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah Surat Jalan Penjualan.')) {
            return $denied;
        }

        $validated = $request->validate([
            'delivery_date' => 'required|date',
            'driver_info'   => 'nullable|string|max:150',
            'notes'         => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $delivery = SaleDelivery::lockForUpdate()->findOrFail($id);
            $oldData  = $delivery->toArray();

            $delivery->update([
                'delivery_date' => $validated['delivery_date'],
                'driver_info'   => $validated['driver_info'] ?? null,
                'notes'         => $validated['notes'] ?? null,
            ]);

            Journal::where('reference_no', $delivery->sj_number)
                ->update(['date' => $validated['delivery_date']]);

            AuditLog::record(
                'UBAH',
                'Penjualan',
                "Memperbarui Surat Jalan {$delivery->sj_number}",
                'sale_deliveries',
                $oldData,
                $delivery->fresh()->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Surat Jalan {$delivery->sj_number} berhasil diperbarui.",
                'data'    => $delivery->fresh()->load(['contact:id,name,address,phone', 'items.product:sku,name,unit', 'items.sale:id,reference_no,date,payment_status']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui Surat Jalan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/sales/deliveries/{id}
    public function destroyDelivery(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus Surat Jalan Penjualan.')) {
            return $denied;
        }

        DB::beginTransaction();
        try {
            $delivery = SaleDelivery::with(['items.saleItem'])
                ->lockForUpdate()
                ->findOrFail($id);

            $oldData        = $delivery->toArray();
            $sjNumber       = $delivery->sj_number;
            $wasReturned    = $delivery->status === 'Diretur';
            $touchedSaleIds = [];

            foreach ($delivery->items as $dItem) {
                if (!$wasReturned) {
                    $this->restoreStockFromDeliveryItem($dItem);

                    if ($dItem->sale_item_id) {
                        $sItem = SaleItem::lockForUpdate()->find($dItem->sale_item_id);
                        if ($sItem) {
                            $sItem->update([
                                'delivered_qty' => max(0, (int) $sItem->delivered_qty - (int) $dItem->quantity),
                            ]);
                        }
                    }
                }

                $touchedSaleIds[$dItem->sale_id] = true;
            }

            $refsToDelete = [$sjNumber];
            if ($wasReturned && preg_match_all('/No\.\s*Retur:\s*([^\s)]+)/i', (string) ($delivery->notes ?? ''), $retMatches)) {
                foreach ($retMatches[1] as $retRef) {
                    $refsToDelete[] = trim($retRef);
                }
            }

            $journals = Journal::whereIn('reference_no', array_unique($refsToDelete))->get(['id']);
            foreach ($journals as $journal) {
                JournalEntry::where('journal_id', $journal->id)->delete();
                $journal->delete();
            }

            SaleDeliveryItem::where('sale_delivery_id', $delivery->id)->delete();
            $delivery->delete();

            foreach (array_keys($touchedSaleIds) as $sId) {
                $saleToSync = Sale::lockForUpdate()->find($sId);
                if ($saleToSync) {
                    $this->syncSaleStatuses($saleToSync);
                }
            }

            AuditLog::record(
                'HAPUS',
                'Penjualan',
                "Menghapus Surat Jalan {$sjNumber} (stok & jurnal terkait telah dibatalkan)",
                'sale_deliveries',
                $oldData,
                null
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Surat Jalan {$sjNumber} berhasil dihapus. Stok gudang, jurnal, dan status pengiriman Invoice telah dikembalikan.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus Surat Jalan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ==================== EDIT & HAPUS PEMBAYARAN INVOICE ====================

    // PUT /api/web/sales/payments/{paymentId}
    public function updatePayment(Request $request, int $paymentId): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah pembayaran Penjualan.')) {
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
            $payment = SalePayment::lockForUpdate()->findOrFail($paymentId);
            $sale    = Sale::lockForUpdate()->findOrFail($payment->sale_id);

            $otherPaid = (float) SalePayment::where('sale_id', $sale->id)
                ->where('id', '!=', $payment->id)
                ->sum('amount');

            $newAmount = (float) $validated['amount'];
            if (($otherPaid + $newAmount) > ((float) $sale->total + 1)) {
                DB::rollBack();
                $maxAllowed = max(0, (float) $sale->total - $otherPaid);
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Nominal melebihi sisa tagihan. Maksimal yang dapat diinput: Rp ' . number_format($maxAllowed, 0, ',', '.'),
                ], 422);
            }

            // $bankAcc = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);
            // $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first(['code']);

            // if (!$bankAcc || !$arAcc) {
            //     DB::rollBack();
            //     return response()->json([
            //         'status'  => 'error',
            //         'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (12%) tidak ditemukan di CoA.',
            //     ], 422);
            // }

            $bankAcc   = Account::where('code', $validated['payment_account'])->where('is_header', false)->first(['code', 'name']);
            $arAccCode = $this->resolveReceivableAccountCode();

            if (!$bankAcc || !$arAccCode) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (13%) tidak ditemukan di CoA.',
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
                        'description' => "{$validated['payment_type']} Invoice " . ($sale->reference_no ?: "SO #{$sale->id}") . " ({$bankAcc->name}) - Ref: {$payment->reference_no}",
                    ]);
                    JournalEntry::where('journal_id', $journal->id)->delete();
                    // JournalEntry::insert([
                    //     ['journal_id' => $journal->id, 'account_code' => $bankAcc->code, 'debit' => $newAmount, 'credit' => 0],
                    //     ['journal_id' => $journal->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $newAmount],
                    // ]);

                    JournalEntry::insert([
                        ['journal_id' => $journal->id, 'account_code' => $bankAcc->code, 'debit' => $newAmount, 'credit' => 0],
                        ['journal_id' => $journal->id, 'account_code' => $arAccCode, 'debit' => 0, 'credit' => $newAmount],
                    ]);
                }
            }

            $totalPaidNow = min((float) $sale->total, $otherPaid + $newAmount);
            $latestPay    = SalePayment::where('sale_id', $sale->id)->orderByDesc('date')->orderByDesc('id')->first();

            $sale->update([
                'paid_amount'          => $totalPaidNow,
                'payment_account_code' => $latestPay?->payment_account_code,
            ]);
            $this->syncSaleStatuses($sale);

            AuditLog::record(
                'UBAH',
                'Penjualan',
                "Memperbarui pembayaran ({$payment->reference_no}) pada " . ($sale->reference_no ?: "SO #{$sale->id}") . " menjadi Rp " . number_format($newAmount, 0, ',', '.') . " via {$bankAcc->name}",
                'sale_payments',
                $oldPayment,
                $payment->fresh()->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Data pembayaran dan jurnal kas/bank berhasil diperbarui.',
                'data'    => $sale->fresh()->load('payments.paymentAccount:code,name'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui pembayaran: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/sales/payments/{paymentId}
    public function destroyPayment(int $paymentId): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus pembayaran Penjualan.')) {
            return $denied;
        }

        DB::beginTransaction();
        try {
            $payment    = SalePayment::lockForUpdate()->findOrFail($paymentId);
            $sale       = Sale::lockForUpdate()->findOrFail($payment->sale_id);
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

            $remainingPaid = (float) SalePayment::where('sale_id', $sale->id)->sum('amount');
            $latestPay     = SalePayment::where('sale_id', $sale->id)->orderByDesc('date')->orderByDesc('id')->first();

            $sale->update([
                'paid_amount'          => $remainingPaid,
                'payment_account_code' => $latestPay?->payment_account_code,
            ]);
            $this->syncSaleStatuses($sale);

            AuditLog::record(
                'HAPUS',
                'Penjualan',
                "Menghapus pembayaran ({$payRef}) sebesar Rp " . number_format((float) $oldPayment['amount'], 0, ',', '.') . " dari " . ($sale->reference_no ?: "SO #{$sale->id}"),
                'sale_payments',
                $oldPayment,
                null
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Pembayaran dan jurnal terkait berhasil dihapus. Status tagihan telah disesuaikan kembali.',
                'data'    => $sale->fresh()->load('payments.paymentAccount:code,name'),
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
