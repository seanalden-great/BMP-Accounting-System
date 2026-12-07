<?php

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    private function generateDocNumber(string $type, string $dateString): string
    {
        $date = Carbon::parse($dateString);
        $month = $date->month;
        $year = $date->year;

        $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $romanMonth = $romanMonths[$month];
        $suffix = "/{$type}/BMP/{$romanMonth}/{$year}";

        if ($type === 'SO') {
            $latestDoc = Sale::whereYear('date', $year)
                ->whereMonth('date', $month)
                ->where('reference_no', 'LIKE', '%' . $suffix)
                ->orderBy('id', 'desc')
                ->first();
        } else {
            $latestDoc = Journal::whereYear('date', $year)
                ->whereMonth('date', $month)
                ->where('reference_no', 'LIKE', '%' . $suffix)
                ->orderBy('id', 'desc')
                ->first();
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

    // GET /api/web/sales
    public function index(Request $request): JsonResponse
    {
        $query = Sale::with(['contact', 'items.product', 'paymentAccount'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $sales = $query->get();
        $nextDocNumber = $this->generateDocNumber('SO', Carbon::now()->toDateString());
        $customers = Contact::where('type', 'Customer')->orderBy('name', 'asc')->get();
        $products = Product::withSum('stocks as total_stock', 'quantity')->orderBy('name', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'sales'         => $sales,
                'nextDocNumber' => $nextDocNumber,
                'customers'     => $customers,
                'products'      => $products,
            ],
        ]);
    }

    // GET /api/web/sales/{id} (Untuk detail / cetak Surat Jalan & Quotation di Frontend)
    public function show(int $id): JsonResponse
    {
        $sale = Sale::with(['contact', 'items.product', 'payments.paymentAccount'])->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => $sale,
        ]);
    }

    // POST /api/web/sales
    public function store(Request $request): JsonResponse
    {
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
            $prefix = ($action === 'quotation') ? 'QT' : 'SO';
            $status = ($action === 'quotation') ? 'Penawaran' : 'Menunggu Persetujuan';
            $refNo = $this->generateDocNumber($prefix, $validated['date']);

            $sale = Sale::create([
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

            $grandTotal = 0;
            $grandTax = 0;
            $grandDiscount = 0;

            foreach ($validated['items'] as $item) {
                $bruto = $item['quantity'] * $item['price'];
                $discount = min($bruto, (float) ($item['discount'] ?? 0));
                $dpp = $bruto - $discount;
                $taxAmount = $dpp * ($item['tax_rate'] / 100);
                $subTotal = $dpp + $taxAmount;

                $grandDiscount += $discount;
                $grandTax += $taxAmount;
                $grandTotal += $subTotal;

                SaleItem::create([
                    'sale_id'     => $sale->id,
                    'product_sku' => $item['product_sku'],
                    'quantity'    => $item['quantity'],
                    'price'       => $item['price'],
                    'discount'    => $discount,
                    'tax_rate'    => $item['tax_rate'],
                    'tax_amount'  => $taxAmount,
                    'sub_total'   => $subTotal,
                ]);

                Product::where('sku', $item['product_sku'])->update(['sell_price' => $item['price']]);
            }

            $sale->update([
                'total'          => $grandTotal,
                'total_tax'      => $grandTax,
                'total_discount' => $grandDiscount,
            ]);

            DB::commit();
            $msg = ($action === 'quotation') ? 'Draf Penawaran (Quotation)' : 'Pesanan Penjualan (SO)';

            return response()->json([
                'status'  => 'success',
                'message' => "Dokumen {$msg} berhasil dibuat dengan nomor: {$refNo}",
                'data'    => $sale->load(['contact', 'items.product']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan dokumen: ' . $e->getMessage(),
            ], 500);
        }
    }

    // POST /api/web/sales/{id}/deliver
    public function deliver(int $id): JsonResponse
    {
        DB::beginTransaction();
        try {
            $sale = Sale::with('items')->findOrFail($id);

            if ($sale->status !== 'Pesanan') {
                return response()->json(['status' => 'error', 'message' => 'Status pesanan tidak valid untuk dikirim.'], 422);
            }

            $totalHPP = 0;
            $deliveryLog = [];

            foreach ($sale->items as $item) {
                $product = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
                $neededQty = $item->quantity;

                $availableStocks = ProductStock::with('warehouse')
                    ->where('product_sku', $item->product_sku)
                    ->where('quantity', '>', 0)
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                if ($availableStocks->sum('quantity') < $neededQty) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Stok gabungan seluruh gudang tidak mencukupi untuk produk: ' . ($product->name ?? $item->product_sku),
                    ], 422);
                }

                $totalHPP += ($neededQty * $product->hpp);
                $takenNotes = [];

                foreach ($availableStocks as $stock) {
                    if ($neededQty <= 0) break;
                    $take = min($stock->quantity, $neededQty);
                    $stock->quantity -= $take;
                    $stock->save();
                    $neededQty -= $take;

                    $warehouseName = $stock->warehouse ? $stock->warehouse->name : 'Gudang Unknown';
                    $takenNotes[] = "{$take} unit dari {$warehouseName}";
                }

                $deliveryLog[] = "{$product->name} (" . implode(', ', $takenNotes) . ")";
            }

            $arAcc = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first();
            $revAcc = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first();
            $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();
            $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();

            if (!$arAcc || !$revAcc || !$cogsAcc || !$invAcc) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Konfigurasi Akun (Piutang 12%, Persediaan 13%, Pendapatan 50%, HPP 60%) belum lengkap di CoA!'], 422);
            }

            $now = Carbon::now();
            $journalCode = $this->generateDocNumber('SJ', $now->toDateString());

            $sale->update([
                'status' => 'Pengiriman',
                'notes'  => trim($sale->notes . "\n[No. SJ: {$journalCode}] [AUTO-FIFO] " . implode(' | ', $deliveryLog)),
            ]);

            $j1 = Journal::create([
                'date'         => $now,
                'description'  => "Pengiriman Penjualan SO #{$sale->id} - Surat Jalan: {$journalCode}",
                'reference_no' => $journalCode,
            ]);
            JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => $sale->total, 'credit' => 0]);
            JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => 0, 'credit' => $sale->total]);

            if ($totalHPP > 0) {
                $j2 = Journal::create([
                    'date'         => $now,
                    'description'  => "HPP Pengiriman SO #{$sale->id} (Surat Jalan: {$journalCode})",
                    'reference_no' => $journalCode,
                ]);
                JournalEntry::create(['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => $totalHPP, 'credit' => 0]);
                JournalEntry::create(['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalHPP]);
            }

            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => 'Barang berhasil dikirim dengan Surat Jalan Nomor: ' . $journalCode,
                'data'    => $sale,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal memproses pengiriman: ' . $e->getMessage()], 500);
        }
    }

    // POST /api/web/sales/{id}/invoice (DP / Cicilan / Pelunasan Multi-Bank)
    public function invoice(Request $request, int $id): JsonResponse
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
            $sale = Sale::with('items')->lockForUpdate()->findOrFail($id);

            if (!in_array($sale->status, ['Pengiriman', 'Dibayar Sebagian'])) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Hanya dokumen berstatus Pengiriman atau Dibayar Sebagian yang dapat menerima pembayaran.'], 422);
            }

            $remaining = max(0, (float) $sale->total - (float) $sale->paid_amount);
            if ($remaining <= 0) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Tagihan ini sudah lunas sepenuhnya.'], 422);
            }

            $payAmount = isset($validated['amount']) && $validated['amount'] > 0 ? (float) $validated['amount'] : $remaining;

            if ($payAmount > ($remaining + 1)) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Nominal pembayaran melebihi sisa tagihan.'], 422);
            }

            $bankAcc = Account::where('code', $validated['payment_account'])->where('is_header', false)->first();
            $arAcc   = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first();

            if (!$bankAcc || !$arAcc) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Akun Kas/Bank atau Akun Piutang Usaha (12%) tidak ditemukan di CoA.'], 422);
            }

            $paymentDate = Carbon::parse($validated['due_date']);
            $journalCode = $this->generateDocNumber('GKP', $validated['due_date']);

            $newPaidAmount = min((float) $sale->total, (float) $sale->paid_amount + $payAmount);
            $isFullyPaid = ($sale->total - $newPaidAmount) <= 1;
            $paymentType = $validated['payment_type'] ?? ($isFullyPaid ? 'Pelunasan' : ($sale->paid_amount == 0 ? 'DP' : 'Cicilan'));

            SalePayment::create([
                'sale_id'              => $sale->id,
                'date'                 => $validated['due_date'],
                'payment_account_code' => $validated['payment_account'],
                'amount'               => $payAmount,
                'payment_type'         => $paymentType,
                'reference_no'         => $journalCode,
                'notes'                => $validated['payment_notes'] ?? null,
            ]);

            $noteTag = $isFullyPaid ? "Lunas tgl {$paymentDate->format('d/m/Y')}" : "{$paymentType} Rp " . number_format($payAmount, 0, ',', '.') . " tgl {$paymentDate->format('d/m/Y')}";
            $sale->update([
                'status'               => $isFullyPaid ? 'Tagihan' : 'Dibayar Sebagian',
                'paid_amount'          => $newPaidAmount,
                'due_date'             => $isFullyPaid ? $validated['due_date'] : $sale->due_date,
                'payment_account_code' => $validated['payment_account'],
                'notes'                => trim($sale->notes . "\n[{$noteTag} | {$bankAcc->name}] Ref: {$journalCode}"),
            ]);

            $j1 = Journal::create([
                'date'         => $validated['due_date'],
                'description'  => "{$paymentType} Piutang SO #{$sale->id} ({$bankAcc->name}) - Ref: {$journalCode}",
                'reference_no' => $journalCode,
            ]);
            JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $bankAcc->code, 'debit' => $payAmount, 'credit' => 0]);
            JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $payAmount]);

            DB::commit();
            $statusMsg = $isFullyPaid
                ? "Tagihan LUNAS untuk tanggal {$paymentDate->format('d/m/Y')}! Ref: {$journalCode}"
                : "{$paymentType} sebesar Rp " . number_format($payAmount, 0, ',', '.') . " ke {$bankAcc->name} berhasil dicatat!";

            return response()->json([
                'status'  => 'success',
                'message' => $statusMsg,
                'data'    => $sale->load('payments.paymentAccount'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal memproses pembayaran: ' . $e->getMessage()], 500);
        }
    }

    // GET /api/web/sales/deliveries
    public function showDeliveries(): JsonResponse
    {
        $deliveries = Sale::with(['contact', 'items.product'])->where('status', 'Pengiriman')->orderBy('date', 'desc')->get();
        $pendingOrders = Sale::with(['contact', 'items.product'])->where('status', 'Pesanan')->get();
        $warehouses = Warehouse::orderBy('name', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'deliveries'    => $deliveries,
                'pendingOrders' => $pendingOrders,
                'warehouses'    => $warehouses,
            ],
        ]);
    }

    // GET /api/web/sales/invoices
    public function showInvoices(): JsonResponse
    {
        $invoices = Sale::with(['contact', 'paymentAccount', 'items.product', 'payments.paymentAccount'])
            ->where('status', 'Tagihan')
            ->orderBy('due_date', 'desc')
            ->get();

        $readyDeliveries = Sale::with(['contact', 'items.product', 'payments.paymentAccount'])
            ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
            ->orderBy('due_date', 'asc')
            ->get();

        $banks = Account::where(function ($query) {
            $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
        })->where('is_header', false)->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'invoices'        => $invoices,
                'readyDeliveries' => $readyDeliveries,
                'banks'           => $banks,
            ],
        ]);
    }

    // GET /api/web/sales/overview
    public function overview(): JsonResponse
    {
        $sales = Sale::with(['contact', 'items.product'])->orderBy('date', 'desc')->get();

        $topProducts = SaleItem::select('product_sku', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(sub_total) as total_revenue'))
            ->groupBy('product_sku')
            ->orderBy('total_qty', 'desc')
            ->take(5)
            ->with('product')
            ->get();

        $predictions = null;
        if ($topProducts->isNotEmpty()) {
            $topProductSku = $topProducts->first()->product_sku;
            $historicalData = [];

            for ($i = 5; $i >= 0; $i--) {
                $date = Carbon::now()->subMonths($i);
                $qty = (int) SaleItem::where('product_sku', $topProductSku)
                    ->whereHas('sale', fn($q) => $q->whereMonth('date', $date->month)->whereYear('date', $date->year))
                    ->sum('quantity');
                $historicalData[] = ['month' => $date->translatedFormat('M Y'), 'qty' => $qty];
            }

            $n = count($historicalData);
            $sumX = 0; $sumY = 0; $sumXY = 0; $sumX2 = 0;
            foreach ($historicalData as $i => $data) {
                $x = $i + 1; $y = $data['qty'];
                $sumX += $x; $sumY += $y; $sumXY += ($x * $y); $sumX2 += ($x * $x);
            }

            $denominator = ($n * $sumX2) - ($sumX * $sumX);
            $b = $denominator != 0 ? (($n * $sumXY) - ($sumX * $sumY)) / $denominator : 0;
            $a = ($sumY - ($b * $sumX)) / $n;
            $predictionValue = max(0, round($a + ($b * ($n + 1))));

            $predictions = [
                'product'               => $topProducts->first()->product->name ?? $topProductSku,
                'history'               => $historicalData,
                'next_month_prediction' => $predictionValue,
                'trend'                 => $b > 0 ? 'Meningkat Tajam 📈' : ($b < 0 ? 'Menurun 📉' : 'Cenderung Stabil ➖'),
            ];
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'sales'       => $sales,
                'topProducts' => $topProducts,
                'predictions' => $predictions,
            ],
        ]);
    }

    // GET /api/web/sales/efaktur
    public function exportEfaktur()
    {
        $sales = Sale::with(['contact', 'items.product'])->where('status', '!=', 'Pesanan')->where('total_tax', '>', 0)->get();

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
                $date = Carbon::parse($sale->date);
                $dppTotal = $sale->total - $sale->total_tax;
                fputcsv($file, [
                    'FK', '01', '0', str_replace('/', '', $sale->reference_no), $date->month, $date->year, $date->format('d/m/Y'),
                    '00.000.000.0-000.000', $sale->contact->name ?? '-', $sale->contact->address ?? '-',
                    $dppTotal, $sale->total_tax, 0, '', '0', 0, 0, 0, $sale->reference_no,
                ]);
                foreach ($sale->items as $item) {
                    if ($item->tax_rate > 0) {
                        $bruto = $item->quantity * $item->price;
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

        if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'])) {
            return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur atau Admin yang berhak menyetujui dokumen ini.'], 403);
        }
        if ($sale->status !== 'Menunggu Persetujuan') {
            return response()->json(['status' => 'error', 'message' => 'Dokumen tidak dalam status Menunggu Persetujuan.'], 422);
        }

        $sale->update([
            'status' => 'Pesanan',
            'notes'  => trim($sale->notes . "\n[DISETUJUI] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) berhasil DISETUJUI dan siap dikirim oleh Gudang.', 'data' => $sale]);
    }

    // POST /api/web/sales/{id}/reject
    public function reject(Request $request, int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);
        $user = $request->user();

        if (!in_array($user->role, ['Direktur', 'Admin', 'Developer'])) {
            return response()->json(['status' => 'error', 'message' => 'Akses Ditolak! Hanya Direktur atau Admin yang berhak menolak dokumen.'], 403);
        }

        $sale->update([
            'status' => 'Ditolak',
            'notes'  => trim($sale->notes . "\n[DITOLAK] Oleh: " . ($user->full_name ?: $user->name) . ' (' . Carbon::now()->format('d/m/Y H:i') . ')'),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Pesanan Penjualan (SO) telah DITOLAK secara permanen.', 'data' => $sale]);
    }

    // POST /api/web/sales/{id}/return
    public function processReturn(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'reason'       => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $sale = Sale::with('items')->findOrFail($id);

            if (!in_array($sale->status, ['Pengiriman', 'Tagihan', 'Selesai', 'Dibayar Sebagian'])) {
                return response()->json(['status' => 'error', 'message' => 'Hanya pesanan yang sudah terkirim yang dapat diproses retur.'], 422);
            }

            $totalHPP = 0;
            foreach ($sale->items as $item) {
                $product = Product::where('sku', $item->product_sku)->lockForUpdate()->first();
                $stock = ProductStock::firstOrCreate(
                    ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $item->product_sku],
                    ['quantity' => 0]
                );
                $stock->quantity += $item->quantity;
                $stock->save();
                $totalHPP += ($item->quantity * $product->hpp);
            }

            $now = Carbon::now();
            $retCode = $this->generateDocNumber('RET', $now->toDateString());

            $arAcc = Account::where('code', 'LIKE', '12%')->where('is_header', false)->first();
            $revAcc = Account::where('code', 'LIKE', '50%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '4%')->where('is_header', false)->first();
            $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();
            $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();

            $j1 = Journal::create([
                'date'         => $now,
                'description'  => "Retur Penjualan (Credit Note) SO #{$sale->id} - {$validated['reason']}",
                'reference_no' => $retCode,
            ]);
            JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $revAcc->code, 'debit' => $sale->total, 'credit' => 0]);
            JournalEntry::create(['journal_id' => $j1->id, 'account_code' => $arAcc->code, 'debit' => 0, 'credit' => $sale->total]);

            if ($totalHPP > 0) {
                $j2 = Journal::create([
                    'date'         => $now,
                    'description'  => "Pembalikan HPP Retur SO #{$sale->id}",
                    'reference_no' => $retCode,
                ]);
                JournalEntry::create(['journal_id' => $j2->id, 'account_code' => $invAcc->code, 'debit' => $totalHPP, 'credit' => 0]);
                JournalEntry::create(['journal_id' => $j2->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalHPP]);
            }

            $sale->update([
                'status' => 'Diretur',
                'notes'  => trim($sale->notes . "\n[RETUR] {$validated['reason']} (No. Dokumen: {$retCode})"),
            ]);

            AuditLog::record('MENGEMBALIKAN', 'Penjualan', 'Memproses Retur Penjualan penuh untuk SO #' . $sale->id);

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Retur Penjualan (Credit Note) berhasil diproses!', 'data' => $sale]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal memproses retur: ' . $e->getMessage()], 500);
        }
    }

    // GET /api/web/sales/aging
    public function receivableAging(): JsonResponse
    {
        $unpaidSales = Sale::with(['contact', 'items.product'])
            ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
            ->orderBy('due_date', 'asc')
            ->get();

        $now = Carbon::now()->startOfDay();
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
            if ($remaining <= 0) continue;

            $dueDate = Carbon::parse($sale->due_date)->startOfDay();
            $diff = $dueDate->diffInDays($now, false);
            $daysOverdue = 0;

            if ($diff <= 0) {
                $category = 'belum_jatuh_tempo';
                $agingData['belum_jatuh_tempo'] += $remaining;
            } else {
                $daysOverdue = intval($diff);
                if ($daysOverdue <= 30) { $category = '1_30_hari'; $agingData['1_30_hari'] += $remaining; }
                elseif ($daysOverdue <= 60) { $category = '31_60_hari'; $agingData['31_60_hari'] += $remaining; }
                elseif ($daysOverdue <= 90) { $category = '61_90_hari'; $agingData['61_90_hari'] += $remaining; }
                else { $category = 'lebih_90_hari'; $agingData['lebih_90_hari'] += $remaining; }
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

        return response()->json([
            'status' => 'success',
            'data'   => [
                'agingData'    => $agingData,
                'details'      => $details,
                'totalPiutang' => array_sum($agingData),
            ],
        ]);
    }

    // POST /api/web/sales/{id}/convert
    public function convertToSo(int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);

        if ($sale->status !== 'Penawaran') {
            return response()->json(['status' => 'error', 'message' => 'Hanya dokumen draf Penawaran yang dapat diubah ke SO.'], 422);
        }

        $refNo = $this->generateDocNumber('SO', Carbon::now()->toDateString());
        $sale->update([
            'status'       => 'Menunggu Persetujuan',
            'reference_no' => $refNo,
            'notes'        => trim($sale->notes . "\n[Sistem] Klien Setuju. Diubah dari Draf Penawaran ke SO pada " . Carbon::now()->format('d/m/Y')),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Penawaran berhasil diubah menjadi Pesanan Penjualan resmi (Menunggu Persetujuan).',
            'data'    => $sale,
        ]);
    }
}
