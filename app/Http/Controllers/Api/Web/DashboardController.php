<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\Category;
// use App\Models\Contact;
// use App\Models\Expense;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use App\Models\Product;
// use App\Models\Purchase;
// use App\Models\Sale;
// use App\Models\SaleItem;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Support\Facades\DB;

// class DashboardController extends Controller
// {
//     public function index(): JsonResponse
//     {
//         $currentMonth = Carbon::now()->month;
//         $currentYear = Carbon::now()->year;

//         // --- SISTEM PERINGATAN DINI (KLASIFIKASI 3 LEVEL) ---
//         $today = Carbon::today()->toDateString();
//         $sevenDays = Carbon::today()->addDays(7)->toDateString();

//         $poAlertsRaw = Purchase::with('contact')
//             ->whereIn('status', ['Pesanan', 'Pengiriman', 'Dibayar Sebagian'])
//             ->whereDate('due_date', '<=', $sevenDays)
//             ->orderBy('due_date', 'asc')
//             ->get();

//         $soAlertsRaw = Sale::with('contact')
//             ->whereIn('status', ['Pesanan', 'Pengiriman', 'Dibayar Sebagian'])
//             ->whereDate('due_date', '<=', $sevenDays)
//             ->orderBy('due_date', 'asc')
//             ->get();

//         $poOverdue  = $poAlertsRaw->filter(fn($item) => $item->due_date < $today)->values();
//         $poToday    = $poAlertsRaw->filter(fn($item) => $item->due_date == $today)->values();
//         $poUpcoming = $poAlertsRaw->filter(fn($item) => $item->due_date > $today)->values();

//         $soOverdue  = $soAlertsRaw->filter(fn($item) => $item->due_date < $today)->values();
//         $soToday    = $soAlertsRaw->filter(fn($item) => $item->due_date == $today)->values();
//         $soUpcoming = $soAlertsRaw->filter(fn($item) => $item->due_date > $today)->values();

//         $totalOverdue  = $poOverdue->count() + $soOverdue->count();
//         $totalToday    = $poToday->count() + $soToday->count();
//         $totalUpcoming = $poUpcoming->count() + $soUpcoming->count();
//         $totalAlerts   = $totalOverdue + $totalToday + $totalUpcoming;

//         // 1. TOTAL PENDAPATAN
//         $pendapatanBulanIni = (float) Sale::whereIn('status', ['Pengiriman', 'Dibayar Sebagian', 'Tagihan'])
//             ->whereMonth('date', $currentMonth)
//             ->whereYear('date', $currentYear)
//             ->sum('total');

//         // 2. TOTAL PENGELUARAN
//         $pembelianBulanIni = (float) Purchase::whereIn('status', ['Pengiriman', 'Dibayar Sebagian', 'Tagihan'])
//             ->whereMonth('date', $currentMonth)
//             ->whereYear('date', $currentYear)
//             ->sum('total');

//         $biayaBulanIni = (float) Expense::whereMonth('date', $currentMonth)
//             ->whereYear('date', $currentYear)
//             ->sum('amount');

//         $pengeluaranBulanIni = $pembelianBulanIni + $biayaBulanIni;

//         // 3. LABA BERSIH
//         $labaBersih = $pendapatanBulanIni - $pengeluaranBulanIni;

//         // 4. SALDO KAS & BANK
//         $bankAccounts = Account::where(function ($query) {
//             $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//         })->where('is_header', false)->get();

//         $bankCodes = $bankAccounts->pluck('code')->toArray();
//         $totalKasBank = (float) (JournalEntry::whereIn('account_code', $bankCodes)
//             ->selectRaw('SUM(debit) - SUM(credit) as balance')
//             ->value('balance') ?? 0);

//         $rekeningDetails = [];
//         foreach ($bankAccounts as $bank) {
//             $bal = (float) (JournalEntry::where('account_code', $bank->code)
//                 ->selectRaw('SUM(debit) - SUM(credit) as balance')
//                 ->value('balance') ?? 0);

//             if ($bal != 0) {
//                 $rekeningDetails[] = [
//                     'name'    => $bank->name,
//                     'code'    => $bank->code,
//                     'balance' => $bal,
//                 ];
//             }
//         }

//         // 5 & 6. RINCIAN PIUTANG & HUTANG (Menghitung sisa tagihan jika ada DP)
//         $piutangList = Sale::with('contact')
//             ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
//             ->orderBy('due_date', 'asc')
//             ->get();
//         $totalPiutang = (float) $piutangList->sum(fn($s) => max(0, (float) $s->total - (float) ($s->paid_amount ?? 0)));

//         $hutangList = Purchase::with('contact')
//             ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
//             ->orderBy('due_date', 'asc')
//             ->get();
//         $totalHutang = (float) $hutangList->sum(fn($p) => max(0, (float) $p->total - (float) ($p->paid_amount ?? 0)));

//         // 7. GRAFIK ARUS KAS (6 BULAN TERAKHIR)
//         $chartLabels = [];
//         $chartInflows = [];
//         $chartOutflows = [];

//         for ($i = 5; $i >= 0; $i--) {
//             $date = Carbon::now()->subMonths($i);
//             $chartLabels[] = $date->translatedFormat('M Y');

//             $chartInflows[] = (float) JournalEntry::whereIn('account_code', $bankCodes)
//                 ->whereHas('journal', function ($q) use ($date) {
//                     $q->whereMonth('date', $date->month)->whereYear('date', $date->year);
//                 })
//                 ->sum('debit');

//             $chartOutflows[] = (float) JournalEntry::whereIn('account_code', $bankCodes)
//                 ->whereHas('journal', function ($q) use ($date) {
//                     $q->whereMonth('date', $date->month)->whereYear('date', $date->year);
//                 })
//                 ->sum('credit');
//         }

//         // 8. DATA TAMBAHAN (STATISTIK MASTER)
//         $totalProduk    = Product::count();
//         $totalKategori  = Category::count();
//         $totalPelanggan = Contact::where('type', 'Customer')->count();
//         $totalPemasok   = Contact::where('type', 'Supplier')->count();
//         $totalSO        = Sale::count();
//         $totalPO        = Purchase::count();
//         $totalExpense   = Expense::count();

//         // 9. TOP 5 PRODUK TERLARIS BULAN INI
//         $topProducts = SaleItem::select('product_sku', DB::raw('SUM(quantity) as total_qty'))
//             ->whereHas('sale', function ($q) use ($currentMonth, $currentYear) {
//                 $q->whereMonth('date', $currentMonth)->whereYear('date', $currentYear);
//             })
//             ->groupBy('product_sku')
//             ->orderBy('total_qty', 'desc')
//             ->take(5)
//             ->with('product')
//             ->get();

//         // 10. AKTIVITAS JURNAL TERAKHIR (LIVE FEED)
//         $recentActivities = Journal::orderBy('id', 'desc')->take(5)->get();

//         // 11. KPI BISNIS: PROFIT MARGIN & TARGET PENJUALAN
//         $profitMargin = $pendapatanBulanIni > 0 ? round(($labaBersih / $pendapatanBulanIni) * 100, 1) : 0;
//         $targetPenjualan = 250000000;
//         $persentaseTarget = $pendapatanBulanIni > 0 ? min(100, round(($pendapatanBulanIni / $targetPenjualan) * 100, 1)) : 0;

//         // 12. PERINGATAN STOK MENIPIS (CRITICAL STOCK <= 10)
//         $allProducts = Product::withSum('stocks as total_stock', 'quantity')->get();
//         $lowStocks = $allProducts
//             ->filter(fn($p) => ($p->total_stock ?? 0) <= 10)
//             ->sortBy('total_stock')
//             ->take(4)
//             ->values();

//         // 13. TOP 5 KLIEN (CUSTOMER TERBAIK / TOP SPENDER)
//         $topCustomers = Sale::select('contact_id', DB::raw('SUM(total) as total_spent'))
//             ->whereMonth('date', $currentMonth)
//             ->whereYear('date', $currentYear)
//             ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian', 'Tagihan'])
//             ->groupBy('contact_id')
//             ->orderBy('total_spent', 'desc')
//             ->take(5)
//             ->with('contact')
//             ->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'pendapatanBulanIni'  => $pendapatanBulanIni,
//                 'pengeluaranBulanIni' => $pengeluaranBulanIni,
//                 'pembelianBulanIni'   => $pembelianBulanIni,
//                 'biayaBulanIni'       => $biayaBulanIni,
//                 'labaBersih'          => $labaBersih,
//                 'totalKasBank'        => $totalKasBank,
//                 'rekeningDetails'     => $rekeningDetails,
//                 'bankAccounts'        => $bankAccounts,
//                 'piutangList'         => $piutangList,
//                 'totalPiutang'        => $totalPiutang,
//                 'hutangList'          => $hutangList,
//                 'totalHutang'         => $totalHutang,
//                 'chartLabels'         => $chartLabels,
//                 'chartInflows'        => $chartInflows,
//                 'chartOutflows'       => $chartOutflows,
//                 'poOverdue'           => $poOverdue,
//                 'poToday'             => $poToday,
//                 'poUpcoming'          => $poUpcoming,
//                 'soOverdue'           => $soOverdue,
//                 'soToday'             => $soToday,
//                 'soUpcoming'          => $soUpcoming,
//                 'totalOverdue'        => $totalOverdue,
//                 'totalToday'          => $totalToday,
//                 'totalUpcoming'       => $totalUpcoming,
//                 'totalAlerts'         => $totalAlerts,
//                 'totalProduk'         => $totalProduk,
//                 'totalKategori'       => $totalKategori,
//                 'totalPelanggan'      => $totalPelanggan,
//                 'totalPemasok'        => $totalPemasok,
//                 'totalSO'             => $totalSO,
//                 'totalPO'             => $totalPO,
//                 'totalExpense'        => $totalExpense,
//                 'topProducts'         => $topProducts,
//                 'recentActivities'    => $recentActivities,
//                 'profitMargin'        => $profitMargin,
//                 'targetPenjualan'     => $targetPenjualan,
//                 'persentaseTarget'    => $persentaseTarget,
//                 'lowStocks'           => $lowStocks,
//                 'topCustomers'        => $topCustomers,
//             ],
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        // --- SISTEM PERINGATAN DINI (KLASIFIKASI 3 LEVEL) ---
        $today = Carbon::today()->toDateString();
        $sevenDays = Carbon::today()->addDays(7)->toDateString();

        $poAlertsRaw = Purchase::with('contact')
            ->whereIn('status', ['Pesanan', 'Pengiriman', 'Dibayar Sebagian'])
            ->whereDate('due_date', '<=', $sevenDays)
            ->orderBy('due_date', 'asc')
            ->get();

        $soAlertsRaw = Sale::with('contact')
            ->whereIn('status', ['Pesanan', 'Pengiriman', 'Dibayar Sebagian'])
            ->whereDate('due_date', '<=', $sevenDays)
            ->orderBy('due_date', 'asc')
            ->get();

        $mapAlert = fn($item) => [
            'id'           => $item->id,
            'reference_no' => $item->reference_no ?: '#' . $item->id,
            'contact_name' => $item->contact->name ?? '-',
            'due_date'     => $item->due_date,
            'total'        => max(0, (float) $item->total - (float) ($item->paid_amount ?? 0)),
        ];

        $poOverdue  = $poAlertsRaw->filter(fn($item) => $item->due_date < $today)->map($mapAlert)->values();
        $poToday    = $poAlertsRaw->filter(fn($item) => $item->due_date == $today)->map($mapAlert)->values();
        $poUpcoming = $poAlertsRaw->filter(fn($item) => $item->due_date > $today)->map($mapAlert)->values();

        $soOverdue  = $soAlertsRaw->filter(fn($item) => $item->due_date < $today)->map($mapAlert)->values();
        $soToday    = $soAlertsRaw->filter(fn($item) => $item->due_date == $today)->map($mapAlert)->values();
        $soUpcoming = $soAlertsRaw->filter(fn($item) => $item->due_date > $today)->map($mapAlert)->values();

        $totalOverdue  = $poOverdue->count() + $soOverdue->count();
        $totalToday    = $poToday->count() + $soToday->count();
        $totalUpcoming = $poUpcoming->count() + $soUpcoming->count();
        $totalAlerts   = $totalOverdue + $totalToday + $totalUpcoming;

        // 1. TOTAL PENDAPATAN
        $pendapatanBulanIni = (float) Sale::whereIn('status', ['Pengiriman', 'Dibayar Sebagian', 'Tagihan'])
            ->whereMonth('date', $currentMonth)
            ->whereYear('date', $currentYear)
            ->sum('total');

        // 2. TOTAL PENGELUARAN
        $pembelianBulanIni = (float) Purchase::whereIn('status', ['Pengiriman', 'Dibayar Sebagian', 'Tagihan'])
            ->whereMonth('date', $currentMonth)
            ->whereYear('date', $currentYear)
            ->sum('total');

        $biayaBulanIni = (float) Expense::whereMonth('date', $currentMonth)
            ->whereYear('date', $currentYear)
            ->sum('amount');

        $pengeluaranBulanIni = $pembelianBulanIni + $biayaBulanIni;

        // 3. LABA BERSIH
        $labaBersih = $pendapatanBulanIni - $pengeluaranBulanIni;

        // 4. SALDO KAS & BANK
        $bankAccounts = Account::where(function ($query) {
            $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
        })->where('is_header', false)->get();

        $bankCodes = $bankAccounts->pluck('code')->toArray();
        $totalKasBank = (float) (JournalEntry::whereIn('account_code', $bankCodes)
            ->selectRaw('SUM(debit) - SUM(credit) as balance')
            ->value('balance') ?? 0);

        $rekeningDetails = [];
        foreach ($bankAccounts as $bank) {
            $bal = (float) (JournalEntry::where('account_code', $bank->code)
                ->selectRaw('SUM(debit) - SUM(credit) as balance')
                ->value('balance') ?? 0);

            if ($bal != 0) {
                $rekeningDetails[] = [
                    'name'    => $bank->name,
                    'code'    => $bank->code,
                    'balance' => $bal,
                ];
            }
        }

        // 5 & 6. RINCIAN PIUTANG & HUTANG (Menghitung sisa tagihan jika ada DP)
        $piutangListRaw = Sale::with('contact')
            ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
            ->orderBy('due_date', 'asc')
            ->get();
        $piutangList = $piutangListRaw->map($mapAlert)->values();
        $totalPiutang = (float) $piutangList->sum('total');

        $hutangListRaw = Purchase::with('contact')
            ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian'])
            ->orderBy('due_date', 'asc')
            ->get();
        $hutangList = $hutangListRaw->map($mapAlert)->values();
        $totalHutang = (float) $hutangList->sum('total');

        // 7. GRAFIK ARUS KAS (6 BULAN TERAKHIR)
        $chartLabels = [];
        $chartInflows = [];
        $chartOutflows = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $chartLabels[] = $date->translatedFormat('M Y');

            $chartInflows[] = (float) JournalEntry::whereIn('account_code', $bankCodes)
                ->whereHas('journal', function ($q) use ($date) {
                    $q->whereMonth('date', $date->month)->whereYear('date', $date->year);
                })
                ->sum('debit');

            $chartOutflows[] = (float) JournalEntry::whereIn('account_code', $bankCodes)
                ->whereHas('journal', function ($q) use ($date) {
                    $q->whereMonth('date', $date->month)->whereYear('date', $date->year);
                })
                ->sum('credit');
        }

        // 8. DATA TAMBAHAN (STATISTIK MASTER)
        $totalProduk    = Product::count();
        $totalKategori  = Category::count();
        $totalPelanggan = Contact::where('type', 'Customer')->count();
        $totalPemasok   = Contact::where('type', 'Supplier')->count();
        $totalSO        = Sale::count();
        $totalPO        = Purchase::count();
        $totalExpense   = Expense::count();

        // 9. TOP 5 PRODUK TERLARIS BULAN INI
        $topProducts = SaleItem::select('product_sku', DB::raw('SUM(quantity) as total_qty'))
            ->whereHas('sale', function ($q) use ($currentMonth, $currentYear) {
                $q->whereMonth('date', $currentMonth)->whereYear('date', $currentYear);
            })
            ->groupBy('product_sku')
            ->orderBy('total_qty', 'desc')
            ->take(5)
            ->with('product')
            ->get()
            ->map(fn($tp) => [
                'product_sku'  => $tp->product_sku,
                'product_name' => $tp->product->name ?? $tp->product_sku,
                'total_qty'    => (int) $tp->total_qty,
            ])
            ->values();

        // 10. AKTIVITAS JURNAL TERAKHIR (LIVE FEED)
        $recentActivities = Journal::orderBy('id', 'desc')
            ->take(5)
            ->get()
            ->map(fn($j) => [
                'id'           => $j->id,
                'reference_no' => $j->reference_no ?: '#' . $j->id,
                'description'  => $j->description,
                'date'         => $j->date,
            ])
            ->values();

        // 11. KPI BISNIS: PROFIT MARGIN & TARGET PENJUALAN
        $profitMargin = $pendapatanBulanIni > 0 ? round(($labaBersih / $pendapatanBulanIni) * 100, 1) : 0;
        $targetPenjualan = 250000000;
        $persentaseTarget = $pendapatanBulanIni > 0 ? min(100, round(($pendapatanBulanIni / $targetPenjualan) * 100, 1)) : 0;

        // 12. PERINGATAN STOK MENIPIS (CRITICAL STOCK <= 10)
        $lowStocks = Product::withSum('stocks as total_stock', 'quantity')
            ->get()
            ->filter(fn($p) => ($p->total_stock ?? 0) <= 10)
            ->sortBy('total_stock')
            ->take(4)
            ->map(fn($p) => [
                'id'          => $p->id,
                'name'        => $p->name,
                'sku'         => $p->sku,
                'total_stock' => (int) ($p->total_stock ?? 0),
            ])
            ->values();

        // 13. TOP 5 KLIEN (CUSTOMER TERBAIK / TOP SPENDER)
        $topCustomers = Sale::select('contact_id', DB::raw('SUM(total) as total_spent'))
            ->whereMonth('date', $currentMonth)
            ->whereYear('date', $currentYear)
            ->whereIn('status', ['Pengiriman', 'Dibayar Sebagian', 'Tagihan'])
            ->groupBy('contact_id')
            ->orderBy('total_spent', 'desc')
            ->take(5)
            ->with('contact')
            ->get()
            ->map(fn($tc) => [
                'contact_id'   => $tc->contact_id,
                'contact_name' => $tc->contact->name ?? 'Pelanggan Umum',
                'total_spent'  => (float) $tc->total_spent,
            ])
            ->values();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'pendapatanBulanIni'  => $pendapatanBulanIni,
                'pengeluaranBulanIni' => $pengeluaranBulanIni,
                'pembelianBulanIni'   => $pembelianBulanIni,
                'biayaBulanIni'       => $biayaBulanIni,
                'labaBersih'          => $labaBersih,
                'totalKasBank'        => $totalKasBank,
                'rekeningDetails'     => $rekeningDetails,
                'bankAccounts'        => $bankAccounts,
                'piutangList'         => $piutangList,
                'totalPiutang'        => $totalPiutang,
                'hutangList'          => $hutangList,
                'totalHutang'         => $totalHutang,
                'chartLabels'         => $chartLabels,
                'chartInflows'        => $chartInflows,
                'chartOutflows'       => $chartOutflows,
                'poOverdue'           => $poOverdue,
                'poToday'             => $poToday,
                'poUpcoming'          => $poUpcoming,
                'soOverdue'           => $soOverdue,
                'soToday'             => $soToday,
                'soUpcoming'          => $soUpcoming,
                'totalOverdue'        => $totalOverdue,
                'totalToday'          => $totalToday,
                'totalUpcoming'       => $totalUpcoming,
                'totalAlerts'         => $totalAlerts,
                'totalProduk'         => $totalProduk,
                'totalKategori'       => $totalKategori,
                'totalPelanggan'      => $totalPelanggan,
                'totalPemasok'        => $totalPemasok,
                'totalSO'             => $totalSO,
                'totalPO'             => $totalPO,
                'totalExpense'        => $totalExpense,
                'topProducts'         => $topProducts,
                'recentActivities'    => $recentActivities,
                'profitMargin'        => $profitMargin,
                'targetPenjualan'     => $targetPenjualan,
                'persentaseTarget'    => $persentaseTarget,
                'lowStocks'           => $lowStocks,
                'topCustomers'        => $topCustomers,
            ],
        ]);
    }

    // GET /api/web/global-notifications (Untuk Lonceng Header & Modal Quick Pay Global)
    public function globalNotifications(): JsonResponse
    {
        $sevenDays = Carbon::today()->addDays(7)->toDateString();

        $mapAlert = fn($item) => [
            'id'           => $item->id,
            'reference_no' => $item->reference_no ?: '#' . $item->id,
            'contact_name' => $item->contact->name ?? '-',
            'due_date'     => Carbon::parse($item->due_date)->toDateString(),
            'total'        => max(0, (float) $item->total - (float) ($item->paid_amount ?? 0)),
        ];

        $poAlerts = Purchase::with('contact')
            ->whereIn('status', ['Pesanan', 'Pengiriman', 'Dibayar Sebagian'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $sevenDays)
            ->orderBy('due_date', 'asc')
            ->get()
            ->map($mapAlert)
            ->values();

        $soAlerts = Sale::with('contact')
            ->whereIn('status', ['Pesanan', 'Pengiriman', 'Dibayar Sebagian'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $sevenDays)
            ->orderBy('due_date', 'asc')
            ->get()
            ->map($mapAlert)
            ->values();

        $bankAccounts = Account::where(function ($query) {
            $query->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
        })
            ->where('is_header', false)
            ->orderBy('code', 'asc')
            ->get(['code', 'name']);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'poAlerts'     => $poAlerts,
                'soAlerts'     => $soAlerts,
                'bankAccounts' => $bankAccounts,
            ],
        ]);
    }

    // GET /api/web/calendar/feed.ics (Download File Kalender Tagihan .ics)
    public function calendarFeed()
    {
        $purchases = Purchase::with('contact')
            ->whereIn('status', ['Pesanan', 'Pengiriman', 'Dibayar Sebagian'])
            ->whereNotNull('due_date')
            ->get();

        $sales = Sale::with('contact')
            ->whereIn('status', ['Pesanan', 'Pengiriman', 'Dibayar Sebagian'])
            ->whereNotNull('due_date')
            ->get();

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//PT Berlian Mandiri Perkasa//ERP Finance//ID',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:Jadwal Tagihan PT Berlian Mandiri Perkasa',
        ];

        $dtStamp = Carbon::now('UTC')->format('Ymd\THis\Z');

        foreach ($purchases as $po) {
            $due   = Carbon::parse($po->due_date)->format('Ymd');
            $ref   = $po->reference_no ?: 'PO #' . $po->id;
            $rem   = max(0, (float) $po->total - (float) ($po->paid_amount ?? 0));
            $nama  = $po->contact->name ?? 'Supplier';
            $total = number_format($rem, 0, ',', '.');

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:po-{$po->id}@bmp-erp.local";
            $lines[] = "DTSTAMP:{$dtStamp}";
            $lines[] = "DTSTART;VALUE=DATE:{$due}";
            $lines[] = "SUMMARY:[HUTANG] {$ref} - {$nama} (Rp {$total})";
            $lines[] = "DESCRIPTION:Jatuh tempo pembayaran tagihan pembelian {$ref} kepada {$nama} sebesar Rp {$total}.";
            $lines[] = 'END:VEVENT';
        }

        foreach ($sales as $so) {
            $due   = Carbon::parse($so->due_date)->format('Ymd');
            $ref   = $so->reference_no ?: 'SO #' . $so->id;
            $rem   = max(0, (float) $so->total - (float) ($so->paid_amount ?? 0));
            $nama  = $so->contact->name ?? 'Customer';
            $total = number_format($rem, 0, ',', '.');

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:so-{$so->id}@bmp-erp.local";
            $lines[] = "DTSTAMP:{$dtStamp}";
            $lines[] = "DTSTART;VALUE=DATE:{$due}";
            $lines[] = "SUMMARY:[PIUTANG] {$ref} - {$nama} (Rp {$total})";
            $lines[] = "DESCRIPTION:Jatuh tempo penagihan piutang penjualan {$ref} dari {$nama} sebesar Rp {$total}.";
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines), 200, [
            'Content-Type'        => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="jadwal_tagihan_bmp.ics"',
            'Cache-Control'       => 'no-cache, must-revalidate',
        ]);
    }
}
