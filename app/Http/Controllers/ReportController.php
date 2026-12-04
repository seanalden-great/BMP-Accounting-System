<?php

// namespace App\Http\Controllers;

// use App\Models\Account;
// use App\Models\JournalEntry;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

// class ReportController extends Controller
// {
//     // GET /reports
//     // public function index()
//     // {
//     //     $accounts = Account::all();

//     //     // Agregasi mutasi debit dan kredit
//     //     $summaries = JournalEntry::select(
//     //             'account_code',
//     //             DB::raw('COALESCE(SUM(debit), 0) as total_debit'),
//     //             DB::raw('COALESCE(SUM(credit), 0) as total_credit')
//     //         )
//     //         ->groupBy('account_code')
//     //         ->get()
//     //         ->keyBy('account_code');

//     //     $reportData = [];
//     //     $netProfit = 0;

//     //     foreach ($accounts as $acc) {
//     //         // Hanya ambil akun detail (bukan header)
//     //         if ($acc->is_header) continue;

//     //         $sum = $summaries->get($acc->code);
//     //         if (!$sum) continue; // Lewati jika tidak ada transaksi

//     //         $totalDebit = $sum->total_debit;
//     //         $totalCredit = $sum->total_credit;
//     //         $balance = 0;
//     //         $accType = "";

//     //         // LOGIKA SALDO BERDASARKAN COA EXCEL BARU (AWALAN KODE)
//     //         if (str_starts_with($acc->code, '1') || str_starts_with($acc->code, '2')) {
//     //             // 1 = Aktiva Lancar, 2 = Aktiva Tetap & Penyusutan
//     //             $accType = "Harta";
//     //             // Saldo normal Harta adalah Debit, KECUALI Akumulasi Penyusutan (21) yang bersaldo Kredit
//     //             if (str_starts_with($acc->code, '21')) {
//     //                 $balance = $totalCredit - $totalDebit;
//     //             } else {
//     //                 $balance = $totalDebit - $totalCredit;
//     //             }
//     //         }
//     //         elseif (str_starts_with($acc->code, '3')) {
//     //             $accType = "Kewajiban";
//     //             $balance = $totalCredit - $totalDebit;
//     //         }
//     //         elseif (str_starts_with($acc->code, '4')) {
//     //             $accType = "Modal";
//     //             $balance = $totalCredit - $totalDebit;
//     //         }
//     //         elseif (str_starts_with($acc->code, '5')) {
//     //             $accType = "Pendapatan";
//     //             $balance = $totalCredit - $totalDebit;
//     //             $netProfit += $balance; // Pendapatan menambah laba bersih
//     //         }
//     //         elseif (str_starts_with($acc->code, '6')) {
//     //             $accType = "HPP";
//     //             $balance = $totalDebit - $totalCredit;
//     //             $netProfit -= $balance; // HPP mengurangi laba bersih
//     //         }
//     //         elseif (str_starts_with($acc->code, '7')) {
//     //             $accType = "Beban";
//     //             $balance = $totalDebit - $totalCredit;
//     //             $netProfit -= $balance; // Beban operasional mengurangi laba bersih
//     //         }

//     //         if ($balance != 0) {
//     //             $reportData[] = [
//     //                 'code'    => $acc->code,
//     //                 'name'    => $acc->name,
//     //                 'type'    => $accType,
//     //                 'balance' => $balance,
//     //             ];
//     //         }
//     //     }

//     //     // FITUR BARU: Ambil Rincian Transaksi Jurnal untuk Pendapatan (Awalan 5) dan HPP (Awalan 6)
//     //     // Kita menggunakan sortByDesc secara dinamis agar urutan waktu transaksi (terbaru ke terlama) akurat
//     //     $detailPendapatan = JournalEntry::with(['journal', 'account'])
//     //         ->where('account_code', 'LIKE', '5%')
//     //         ->get()
//     //         ->sortByDesc(fn($entry) => $entry->journal->date ?? $entry->created_at);

//     //     $detailHPP = JournalEntry::with(['journal', 'account'])
//     //         ->where('account_code', 'LIKE', '6%')
//     //         ->get()
//     //         ->sortByDesc(fn($entry) => $entry->journal->date ?? $entry->created_at);

//     //     // Return ke view Laporan beserta variabel rincian (detail) yang baru dibuat
//     //     return view('reports.index', compact('reportData', 'netProfit', 'detailPendapatan', 'detailHPP'));
//     // }

//     // GET /reports
//     public function index()
//     {
//         $accounts = Account::all();

//         // Agregasi mutasi debit dan kredit
//         $summaries = JournalEntry::select(
//                 'account_code',
//                 DB::raw('COALESCE(SUM(debit), 0) as total_debit'),
//                 DB::raw('COALESCE(SUM(credit), 0) as total_credit')
//             )
//             ->groupBy('account_code')
//             ->get()
//             ->keyBy('account_code');

//         $reportData = [];
//         $netProfit = 0;

//         foreach ($accounts as $acc) {
//             if ($acc->is_header) continue;

//             $sum = $summaries->get($acc->code);
//             if (!$sum) continue;

//             $totalDebit = $sum->total_debit;
//             $totalCredit = $sum->total_credit;
//             $balance = 0;
//             $accType = "";

//             if (str_starts_with($acc->code, '1') || str_starts_with($acc->code, '2')) {
//                 $accType = "Harta";
//                 if (str_starts_with($acc->code, '21')) {
//                     $balance = $totalCredit - $totalDebit;
//                 } else {
//                     $balance = $totalDebit - $totalCredit;
//                 }
//             } elseif (str_starts_with($acc->code, '3')) {
//                 $accType = "Kewajiban";
//                 $balance = $totalCredit - $totalDebit;
//             } elseif (str_starts_with($acc->code, '4')) {
//                 $accType = "Modal";
//                 $balance = $totalCredit - $totalDebit;
//             } elseif (str_starts_with($acc->code, '5')) {
//                 $accType = "Pendapatan";
//                 $balance = $totalCredit - $totalDebit;
//                 $netProfit += $balance;
//             } elseif (str_starts_with($acc->code, '6')) {
//                 $accType = "HPP";
//                 $balance = $totalDebit - $totalCredit;
//                 $netProfit -= $balance;
//             } elseif (str_starts_with($acc->code, '7')) {
//                 $accType = "Beban";
//                 $balance = $totalDebit - $totalCredit;
//                 $netProfit -= $balance;
//             }

//             if ($balance != 0) {
//                 $reportData[] = [
//                     'code'    => $acc->code,
//                     'name'    => $acc->name,
//                     'type'    => $accType,
//                     'balance' => $balance,
//                 ];
//             }
//         }

//         // ==============================================================
//         // FITUR BARU: ALGORITMA LAPORAN ARUS KAS (CASH FLOW - DIRECT)
//         // ==============================================================
//         $cashFlowData = [
//             'operating_in' => 0, 'operating_out' => 0,
//             'investing_in' => 0, 'investing_out' => 0,
//             'financing_in' => 0, 'financing_out' => 0,
//         ];

//         // 1. Identifikasi mana saja yang merupakan akun Kas & Bank (Awalan 10 & 11)
//         $bankCodes = Account::where(function($q) {
//             $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//         })->pluck('code')->toArray();

//         // 2. Tarik semua jurnal yang memotong Kas/Bank
//         $bankEntries = JournalEntry::with('journal.entries')
//             ->whereIn('account_code', $bankCodes)
//             ->get();

//         foreach ($bankEntries as $bankEntry) {
//             $journal = $bankEntry->journal;
//             // 3. Intip akun lawan dari jurnal tersebut untuk mengetahui ALASAN uang tersebut masuk/keluar
//             $lawanEntry = $journal->entries->whereNotIn('account_code', $bankCodes)->first();

//             if ($lawanEntry) {
//                 $lawanCode = $lawanEntry->account_code;
//                 $isCashIn = $bankEntry->debit > 0; // Jika bank di-debit, artinya ada kas masuk
//                 $amount = $isCashIn ? $bankEntry->debit : $bankEntry->credit;

//                 // 4. Pengelompokan Aktivitas berdasar PSAK
//                 if (str_starts_with($lawanCode, '20')) {
//                     // ASET TETAP (20) -> Masuk ke Aktivitas Investasi
//                     if ($isCashIn) $cashFlowData['investing_in'] += $amount;
//                     else $cashFlowData['investing_out'] += $amount;
//                 } elseif (str_starts_with($lawanCode, '4') || (str_starts_with($lawanCode, '3') && !str_starts_with($lawanCode, '31'))) {
//                     // MODAL (4) ATAU HUTANG BANK (3 SELAIN 31 Hutang Usaha) -> Masuk ke Aktivitas Pendanaan
//                     if ($isCashIn) $cashFlowData['financing_in'] += $amount;
//                     else $cashFlowData['financing_out'] += $amount;
//                 } else {
//                     // SISA-NYA (Piutang 12, Hutang Usaha 31, Pendapatan 5, HPP 6, Beban 7) -> Masuk ke Aktivitas Operasi
//                     if ($isCashIn) $cashFlowData['operating_in'] += $amount;
//                     else $cashFlowData['operating_out'] += $amount;
//                 }
//             }
//         }

//         // Ambil Rincian Transaksi Jurnal untuk Laba Rugi
//         $detailPendapatan = JournalEntry::with(['journal', 'account'])
//             ->where('account_code', 'LIKE', '5%')->get()->sortByDesc(fn($entry) => $entry->journal->date ?? $entry->created_at);

//         $detailHPP = JournalEntry::with(['journal', 'account'])
//             ->where('account_code', 'LIKE', '6%')->get()->sortByDesc(fn($entry) => $entry->journal->date ?? $entry->created_at);

//         // Jangan lupa lempar variabel $cashFlowData ke View
//         return view('reports.index', compact('reportData', 'netProfit', 'detailPendapatan', 'detailHPP', 'cashFlowData'));
//     }
// }

// namespace App\Http\Controllers;

// use App\Models\Account;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

// class ReportController extends Controller
// {
//     // Helper terpusat untuk menghitung Laba Rugi, Neraca, dan Arus Kas
//     private function buildFinancialData(): array
//     {
//         $accounts = Account::orderBy('code', 'asc')->get();

//         $summaries = JournalEntry::select(
//                 'account_code',
//                 DB::raw('COALESCE(SUM(debit), 0) as total_debit'),
//                 DB::raw('COALESCE(SUM(credit), 0) as total_credit')
//             )
//             ->groupBy('account_code')
//             ->get()
//             ->keyBy('account_code');

//         $reportData = [];
//         $netProfit = 0;

//         foreach ($accounts as $acc) {
//             if ($acc->is_header) continue;

//             $sum = $summaries->get($acc->code);
//             if (!$sum) continue;

//             $totalDebit = $sum->total_debit;
//             $totalCredit = $sum->total_credit;
//             $balance = 0;
//             $accType = '';

//             if (str_starts_with($acc->code, '1') || str_starts_with($acc->code, '2')) {
//                 $accType = 'Harta';
//                 $balance = str_starts_with($acc->code, '21')
//                     ? ($totalCredit - $totalDebit)
//                     : ($totalDebit - $totalCredit);
//             } elseif (str_starts_with($acc->code, '3')) {
//                 $accType = 'Kewajiban';
//                 $balance = $totalCredit - $totalDebit;
//             } elseif (str_starts_with($acc->code, '4')) {
//                 $accType = 'Modal';
//                 $balance = $totalCredit - $totalDebit;
//             } elseif (str_starts_with($acc->code, '5')) {
//                 $accType = 'Pendapatan';
//                 $balance = $totalCredit - $totalDebit;
//                 $netProfit += $balance;
//             } elseif (str_starts_with($acc->code, '6')) {
//                 $accType = 'HPP';
//                 $balance = $totalDebit - $totalCredit;
//                 $netProfit -= $balance;
//             } elseif (str_starts_with($acc->code, '7')) {
//                 $accType = 'Beban';
//                 $balance = $totalDebit - $totalCredit;
//                 $netProfit -= $balance;
//             }

//             if ($balance != 0) {
//                 $reportData[] = [
//                     'code'    => $acc->code,
//                     'name'    => $acc->name,
//                     'type'    => $accType,
//                     'balance' => $balance,
//                 ];
//             }
//         }

//         // Algoritma Laporan Arus Kas (Direct Method)
//         $cashFlowData = [
//             'operating_in'  => 0, 'operating_out' => 0,
//             'investing_in'  => 0, 'investing_out' => 0,
//             'financing_in'  => 0, 'financing_out' => 0,
//         ];

//         $bankCodes = Account::where(function ($q) {
//             $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//         })->pluck('code')->toArray();

//         $bankEntries = JournalEntry::with('journal.entries')
//             ->whereIn('account_code', $bankCodes)
//             ->get();

//         foreach ($bankEntries as $bankEntry) {
//             $journal = $bankEntry->journal;
//             if (!$journal) continue;

//             $lawanEntry = $journal->entries->whereNotIn('account_code', $bankCodes)->first();
//             if ($lawanEntry) {
//                 $lawanCode = $lawanEntry->account_code;
//                 $isCashIn = $bankEntry->debit > 0;
//                 $amount = $isCashIn ? $bankEntry->debit : $bankEntry->credit;

//                 if (str_starts_with($lawanCode, '20')) {
//                     if ($isCashIn) $cashFlowData['investing_in'] += $amount;
//                     else $cashFlowData['investing_out'] += $amount;
//                 } elseif (str_starts_with($lawanCode, '4') || (str_starts_with($lawanCode, '3') && !str_starts_with($lawanCode, '31'))) {
//                     if ($isCashIn) $cashFlowData['financing_in'] += $amount;
//                     else $cashFlowData['financing_out'] += $amount;
//                 } else {
//                     if ($isCashIn) $cashFlowData['operating_in'] += $amount;
//                     else $cashFlowData['operating_out'] += $amount;
//                 }
//             }
//         }

//         return compact('reportData', 'netProfit', 'cashFlowData');
//     }

//     // GET /reports
//     public function index()
//     {
//         $data = $this->buildFinancialData();

//         $detailPendapatan = JournalEntry::with(['journal', 'account'])
//             ->where('account_code', 'LIKE', '5%')
//             ->get()
//             ->sortByDesc(fn($entry) => $entry->journal->date ?? $entry->created_at);

//         $detailHPP = JournalEntry::with(['journal', 'account'])
//             ->where('account_code', 'LIKE', '6%')
//             ->get()
//             ->sortByDesc(fn($entry) => $entry->journal->date ?? $entry->created_at);

//         return view('reports.index', array_merge($data, compact('detailPendapatan', 'detailHPP')));
//     }

//     // GET /reports/export?type=profit-loss&format=excel|pdf
//     public function export(Request $request)
//     {
//         $reportType = $request->query('type', 'profit-loss'); // profit-loss | balance-sheet | cash-flow
//         $format = $request->query('format', 'pdf');           // excel | pdf

//         $data = $this->buildFinancialData();
//         $reportCollection = collect($data['reportData']);

//         $revenues = $reportCollection->where('type', 'Pendapatan');
//         $cogs = $reportCollection->where('type', 'HPP');
//         $expenses = $reportCollection->where('type', 'Beban');

//         $assets = $reportCollection->where('type', 'Harta');
//         $liabilities = $reportCollection->where('type', 'Kewajiban');
//         $equities = $reportCollection->where('type', 'Modal');

//         $totalRevenues = $revenues->sum('balance');
//         $totalCogs = $cogs->sum('balance');
//         $totalExpenses = $expenses->sum('balance');
//         $grossProfit = $totalRevenues - $totalCogs;
//         $netProfit = $data['netProfit'];

//         $totalAssets = $assets->sum('balance');
//         $totalLiabilities = $liabilities->sum('balance');
//         $totalEquities = $equities->sum('balance');
//         $liabilitiesAndEquity = $totalLiabilities + $totalEquities + $netProfit;

//         $cashFlowData = $data['cashFlowData'];
//         $netOperating = $cashFlowData['operating_in'] - $cashFlowData['operating_out'];
//         $netInvesting = $cashFlowData['investing_in'] - $cashFlowData['investing_out'];
//         $netFinancing = $cashFlowData['financing_in'] - $cashFlowData['financing_out'];
//         $netCashIncrease = $netOperating + $netInvesting + $netFinancing;

//         $titles = [
//             'profit-loss'   => 'LAPORAN LABA RUGI (PROFIT & LOSS)',
//             'balance-sheet' => 'NERACA KEUANGAN (BALANCE SHEET)',
//             'cash-flow'     => 'LAPORAN ARUS KAS (CASH FLOW)',
//         ];
//         $filePrefixes = [
//             'profit-loss'   => 'Laba_Rugi',
//             'balance-sheet' => 'Neraca_Keuangan',
//             'cash-flow'     => 'Arus_Kas',
//         ];

//         $reportTitle = $titles[$reportType] ?? $titles['profit-loss'];
//         $filePrefix = $filePrefixes[$reportType] ?? 'Laporan_Keuangan';
//         $printDate = Carbon::now()->translatedFormat('d F Y H:i');

//         // 1. EKSPOR EXCEL (.xls)
//         if ($format === 'excel') {
//             $filename = "{$filePrefix}_" . Carbon::now()->format('Ymd') . ".xls";
//             $headers = [
//                 "Content-type"        => "application/vnd.ms-excel",
//                 "Content-Disposition" => "attachment; filename={$filename}",
//                 "Pragma"              => "no-cache",
//                 "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
//                 "Expires"             => "0"
//             ];

//             $fmt = fn($val) => $val < 0
//                 ? '(Rp ' . number_format(abs($val), 0, ',', '.') . ')'
//                 : 'Rp ' . number_format($val, 0, ',', '.');

//             $callback = function () use (
//                 $reportType, $reportTitle, $printDate, $fmt,
//                 $revenues, $cogs, $expenses, $totalRevenues, $totalCogs, $totalExpenses, $grossProfit, $netProfit,
//                 $assets, $liabilities, $equities, $totalAssets, $totalLiabilities, $totalEquities, $liabilitiesAndEquity,
//                 $cashFlowData, $netOperating, $netInvesting, $netFinancing, $netCashIncrease
//             ) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="3" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="3" style="font-size:13px; font-weight:bold; text-align:center;">' . e($reportTitle) . '</th></tr>';
//                 echo '<tr><td colspan="3" style="font-size:11px; text-align:center;">Dicetak pada: ' . e($printDate) . '</td></tr>';
//                 echo '<tr><td colspan="3"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color:#e2e8f0;"><tr><th style="padding:8px; width:100px;">Kode</th><th style="padding:8px; width:360px;">Keterangan / Akun</th><th style="padding:8px; width:180px;">Jumlah</th></tr></thead><tbody>';

//                 if ($reportType === 'profit-loss') {
//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">PENDAPATAN</td></tr>';
//                     foreach ($revenues as $a) {
//                         echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     }
//                     echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Total Pendapatan</td><td style="padding:8px; text-align:right;">' . $fmt($totalRevenues) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">HARGA POKOK PENJUALAN (HPP)</td></tr>';
//                     foreach ($cogs as $a) {
//                         echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     }
//                     echo '<tr style="font-weight:bold; background-color:#fff7ed;"><td colspan="2" style="padding:8px;">Total HPP</td><td style="padding:8px; text-align:right;">' . $fmt($totalCogs) . '</td></tr>';
//                     echo '<tr style="font-weight:bold; background-color:#e2e8f0;"><td colspan="2" style="padding:8px;">LABA KOTOR</td><td style="padding:8px; text-align:right;">' . $fmt($grossProfit) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">BEBAN OPERASIONAL</td></tr>';
//                     foreach ($expenses as $a) {
//                         echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     }
//                     echo '<tr style="font-weight:bold; background-color:#fef2f2;"><td colspan="2" style="padding:8px;">Total Beban Operasional</td><td style="padding:8px; text-align:right;">' . $fmt($totalExpenses) . '</td></tr>';
//                     echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:10px;">LABA (RUGI) BERSIH</td><td style="padding:10px; text-align:right;">' . $fmt($netProfit) . '</td></tr>';
//                 } elseif ($reportType === 'balance-sheet') {
//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">AKTIVA (HARTA)</td></tr>';
//                     foreach ($assets as $a) {
//                         echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     }
//                     echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:8px;">TOTAL AKTIVA</td><td style="padding:8px; text-align:right;">' . $fmt($totalAssets) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">KEWAJIBAN (UTANG)</td></tr>';
//                     foreach ($liabilities as $a) {
//                         echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     }
//                     echo '<tr style="font-weight:bold;"><td colspan="2" style="padding:8px;">Total Kewajiban</td><td style="padding:8px; text-align:right;">' . $fmt($totalLiabilities) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">MODAL EKUITAS</td></tr>';
//                     foreach ($equities as $a) {
//                         echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     }
//                     echo '<tr><td style="padding:6px; text-align:center;">-</td><td style="padding:6px; font-weight:bold;">Laba Berjalan (Tahun Ini)</td><td style="padding:6px; text-align:right; font-weight:bold;">' . $fmt($netProfit) . '</td></tr>';
//                     echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:10px;">TOTAL PASIVA (KEWAJIBAN + MODAL)</td><td style="padding:10px; text-align:right;">' . $fmt($liabilitiesAndEquity) . '</td></tr>';
//                 } elseif ($reportType === 'cash-flow') {
//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">ARUS KAS DARI AKTIVITAS OPERASI</td></tr>';
//                     echo '<tr><td style="padding:6px; text-align:center;">IN</td><td style="padding:6px;">Penerimaan Kas dari Pelanggan &amp; Pendapatan Lain</td><td style="padding:6px; text-align:right;">' . $fmt($cashFlowData['operating_in']) . '</td></tr>';
//                     echo '<tr><td style="padding:6px; text-align:center;">OUT</td><td style="padding:6px;">Pembayaran Kas ke Pemasok &amp; Biaya Operasional</td><td style="padding:6px; text-align:right;">' . $fmt(-$cashFlowData['operating_out']) . '</td></tr>';
//                     echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Kas Bersih Aktivitas Operasi</td><td style="padding:8px; text-align:right;">' . $fmt($netOperating) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">ARUS KAS DARI AKTIVITAS INVESTASI</td></tr>';
//                     echo '<tr><td style="padding:6px; text-align:center;">IN</td><td style="padding:6px;">Penerimaan dari Penjualan Aset Tetap</td><td style="padding:6px; text-align:right;">' . $fmt($cashFlowData['investing_in']) . '</td></tr>';
//                     echo '<tr><td style="padding:6px; text-align:center;">OUT</td><td style="padding:6px;">Pembayaran untuk Pembelian Aset Tetap Baru</td><td style="padding:6px; text-align:right;">' . $fmt(-$cashFlowData['investing_out']) . '</td></tr>';
//                     echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Kas Bersih Aktivitas Investasi</td><td style="padding:8px; text-align:right;">' . $fmt($netInvesting) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">ARUS KAS DARI AKTIVITAS PENDANAAN</td></tr>';
//                     echo '<tr><td style="padding:6px; text-align:center;">IN</td><td style="padding:6px;">Penerimaan dari Setoran Modal / Pinjaman Bank</td><td style="padding:6px; text-align:right;">' . $fmt($cashFlowData['financing_in']) . '</td></tr>';
//                     echo '<tr><td style="padding:6px; text-align:center;">OUT</td><td style="padding:6px;">Pembayaran Dividen / Pelunasan Hutang Bank</td><td style="padding:6px; text-align:right;">' . $fmt(-$cashFlowData['financing_out']) . '</td></tr>';
//                     echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Kas Bersih Aktivitas Pendanaan</td><td style="padding:8px; text-align:right;">' . $fmt($netFinancing) . '</td></tr>';

//                     echo '<tr style="font-weight:bold; background-color:#f3e8ff;"><td colspan="2" style="padding:10px;">KENAIKAN (PENURUNAN) KAS BERSIH</td><td style="padding:10px; text-align:right;">' . $fmt($netCashIncrease) . '</td></tr>';
//                 }

//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         // 2. CETAK PDF (LAYAR HTML PRINT)
//         return view('reports.export_print', compact(
//             'reportType', 'reportTitle', 'printDate',
//             'revenues', 'cogs', 'expenses', 'totalRevenues', 'totalCogs', 'totalExpenses', 'grossProfit', 'netProfit',
//             'assets', 'liabilities', 'equities', 'totalAssets', 'totalLiabilities', 'totalEquities', 'liabilitiesAndEquity',
//             'cashFlowData', 'netOperating', 'netInvesting', 'netFinancing', 'netCashIncrease'
//         ));
//     }
// }

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // Helper untuk menerjemahkan filter (Semua / Harian / Bulanan / Tahunan / Rentang)
    private function resolvePeriod(Request $request): array
    {
        $period = $request->query('period', 'all'); // all | daily | monthly | yearly | custom
        $date   = $request->query('date', Carbon::today()->toDateString());
        $month  = $request->query('month', Carbon::today()->format('Y-m'));
        $year   = $request->query('year', Carbon::today()->format('Y'));
        $customStart = $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
        $customEnd   = $request->query('end_date', Carbon::today()->toDateString());

        $startDate = null;
        $endDate = null;
        $periodLabel = 'Semua Periode';

        if ($period === 'daily' && $date) {
            $d = Carbon::parse($date);
            $startDate = $d->toDateString();
            $endDate = $d->toDateString();
            $periodLabel = 'Harian: ' . $d->translatedFormat('d F Y');
        } elseif ($period === 'monthly' && $month) {
            $m = Carbon::createFromFormat('Y-m', $month);
            $startDate = $m->copy()->startOfMonth()->toDateString();
            $endDate = $m->copy()->endOfMonth()->toDateString();
            $periodLabel = 'Bulanan: ' . $m->translatedFormat('F Y');
        } elseif ($period === 'yearly' && $year) {
            $y = (int) $year;
            $startDate = Carbon::create($y, 1, 1)->toDateString();
            $endDate = Carbon::create($y, 12, 31)->toDateString();
            $periodLabel = 'Tahunan: Tahun ' . $y;
        } elseif ($period === 'custom' && $customStart && $customEnd) {
            $s = Carbon::parse($customStart);
            $e = Carbon::parse($customEnd);
            if ($s->gt($e)) {
                [$s, $e] = [$e, $s];
            }
            $startDate = $s->toDateString();
            $endDate = $e->toDateString();
            $periodLabel = 'Periode: ' . $s->translatedFormat('d M Y') . ' s/d ' . $e->translatedFormat('d M Y');
        }

        return [
            'period'      => $period,
            'date'        => $date,
            'month'       => $month,
            'year'        => $year,
            'start_date'  => $customStart,
            'end_date'    => $customEnd,
            'queryStart'  => $startDate,
            'queryEnd'    => $endDate,
            'periodLabel' => $periodLabel,
        ];
    }

    // Helper terpusat untuk menghitung Laba Rugi, Neraca, dan Arus Kas sesuai periode
    private function buildFinancialData(?string $startDate, ?string $endDate, string $reportType): array
    {
        $accounts = Account::orderBy('code', 'asc')->get();

        $summaryQuery = JournalEntry::join('journals', 'journal_entries.journal_id', '=', 'journals.id')
            ->select(
                'journal_entries.account_code',
                DB::raw('COALESCE(SUM(journal_entries.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(journal_entries.credit), 0) as total_credit')
            );

        // Neraca bersifat kumulatif s/d tanggal akhir; Laba Rugi & Arus Kas sesuai rentang periode
        if ($reportType === 'balance-sheet') {
            if ($endDate) {
                $summaryQuery->whereDate('journals.date', '<=', $endDate);
            }
        } else {
            if ($startDate && $endDate) {
                $summaryQuery->whereBetween(DB::raw('DATE(journals.date)'), [$startDate, $endDate]);
            }
        }

        $summaries = $summaryQuery
            ->groupBy('journal_entries.account_code')
            ->get()
            ->keyBy('account_code');

        $reportData = [];
        $netProfit = 0;

        foreach ($accounts as $acc) {
            if ($acc->is_header) continue;

            $sum = $summaries->get($acc->code);
            if (!$sum) continue;

            $totalDebit = $sum->total_debit;
            $totalCredit = $sum->total_credit;
            $balance = 0;
            $accType = '';

            if (str_starts_with($acc->code, '1') || str_starts_with($acc->code, '2')) {
                $accType = 'Harta';
                $balance = str_starts_with($acc->code, '21')
                    ? ($totalCredit - $totalDebit)
                    : ($totalDebit - $totalCredit);
            } elseif (str_starts_with($acc->code, '3')) {
                $accType = 'Kewajiban';
                $balance = $totalCredit - $totalDebit;
            } elseif (str_starts_with($acc->code, '4')) {
                $accType = 'Modal';
                $balance = $totalCredit - $totalDebit;
            } elseif (str_starts_with($acc->code, '5')) {
                $accType = 'Pendapatan';
                $balance = $totalCredit - $totalDebit;
                $netProfit += $balance;
            } elseif (str_starts_with($acc->code, '6')) {
                $accType = 'HPP';
                $balance = $totalDebit - $totalCredit;
                $netProfit -= $balance;
            } elseif (str_starts_with($acc->code, '7')) {
                $accType = 'Beban';
                $balance = $totalDebit - $totalCredit;
                $netProfit -= $balance;
            }

            if ($balance != 0) {
                $reportData[] = [
                    'code'    => $acc->code,
                    'name'    => $acc->name,
                    'type'    => $accType,
                    'balance' => $balance,
                ];
            }
        }

        // Algoritma Laporan Arus Kas (Direct Method) sesuai periode
        $cashFlowData = [
            'operating_in'  => 0, 'operating_out' => 0,
            'investing_in'  => 0, 'investing_out' => 0,
            'financing_in'  => 0, 'financing_out' => 0,
        ];

        $bankCodes = Account::where(function ($q) {
            $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
        })->pluck('code')->toArray();

        $bankEntriesQuery = JournalEntry::with('journal.entries')
            ->whereIn('account_code', $bankCodes);

        if ($startDate && $endDate) {
            $bankEntriesQuery->whereHas('journal', function ($q) use ($startDate, $endDate) {
                $q->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate]);
            });
        }

        $bankEntries = $bankEntriesQuery->get();

        foreach ($bankEntries as $bankEntry) {
            $journal = $bankEntry->journal;
            if (!$journal) continue;

            $lawanEntry = $journal->entries->whereNotIn('account_code', $bankCodes)->first();
            if ($lawanEntry) {
                $lawanCode = $lawanEntry->account_code;
                $isCashIn = $bankEntry->debit > 0;
                $amount = $isCashIn ? $bankEntry->debit : $bankEntry->credit;

                if (str_starts_with($lawanCode, '20')) {
                    if ($isCashIn) $cashFlowData['investing_in'] += $amount;
                    else $cashFlowData['investing_out'] += $amount;
                } elseif (str_starts_with($lawanCode, '4') || (str_starts_with($lawanCode, '3') && !str_starts_with($lawanCode, '31'))) {
                    if ($isCashIn) $cashFlowData['financing_in'] += $amount;
                    else $cashFlowData['financing_out'] += $amount;
                } else {
                    if ($isCashIn) $cashFlowData['operating_in'] += $amount;
                    else $cashFlowData['operating_out'] += $amount;
                }
            }
        }

        return compact('reportData', 'netProfit', 'cashFlowData');
    }

    // GET /reports
    public function index(Request $request)
    {
        $reportType = $request->query('type', 'profit-loss');
        $filter = $this->resolvePeriod($request);

        $data = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);

        $detailPendapatanQuery = JournalEntry::with(['journal', 'account'])
            ->where('account_code', 'LIKE', '5%');
        $detailHppQuery = JournalEntry::with(['journal', 'account'])
            ->where('account_code', 'LIKE', '6%');

        if ($filter['queryStart'] && $filter['queryEnd']) {
            $detailPendapatanQuery->whereHas('journal', fn($q) => $q->whereBetween(DB::raw('DATE(date)'), [$filter['queryStart'], $filter['queryEnd']]));
            $detailHppQuery->whereHas('journal', fn($q) => $q->whereBetween(DB::raw('DATE(date)'), [$filter['queryStart'], $filter['queryEnd']]));
        }

        $detailPendapatan = $detailPendapatanQuery->get()->sortByDesc(fn($entry) => $entry->journal->date ?? $entry->created_at);
        $detailHPP = $detailHppQuery->get()->sortByDesc(fn($entry) => $entry->journal->date ?? $entry->created_at);

        return view('reports.index', array_merge($data, compact('detailPendapatan', 'detailHPP', 'filter')));
    }

    // GET /reports/export?type=profit-loss&format=excel|pdf&period=...
    public function export(Request $request)
    {
        $reportType = $request->query('type', 'profit-loss');
        $format = $request->query('format', 'pdf');
        $filter = $this->resolvePeriod($request);

        $data = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);
        $reportCollection = collect($data['reportData']);

        $revenues = $reportCollection->where('type', 'Pendapatan');
        $cogs = $reportCollection->where('type', 'HPP');
        $expenses = $reportCollection->where('type', 'Beban');

        $assets = $reportCollection->where('type', 'Harta');
        $liabilities = $reportCollection->where('type', 'Kewajiban');
        $equities = $reportCollection->where('type', 'Modal');

        $totalRevenues = $revenues->sum('balance');
        $totalCogs = $cogs->sum('balance');
        $totalExpenses = $expenses->sum('balance');
        $grossProfit = $totalRevenues - $totalCogs;
        $netProfit = $data['netProfit'];

        $totalAssets = $assets->sum('balance');
        $totalLiabilities = $liabilities->sum('balance');
        $totalEquities = $equities->sum('balance');
        $liabilitiesAndEquity = $totalLiabilities + $totalEquities + $netProfit;

        $cashFlowData = $data['cashFlowData'];
        $netOperating = $cashFlowData['operating_in'] - $cashFlowData['operating_out'];
        $netInvesting = $cashFlowData['investing_in'] - $cashFlowData['investing_out'];
        $netFinancing = $cashFlowData['financing_in'] - $cashFlowData['financing_out'];
        $netCashIncrease = $netOperating + $netInvesting + $netFinancing;

        $titles = [
            'profit-loss'   => 'LAPORAN LABA RUGI (PROFIT & LOSS)',
            'balance-sheet' => 'NERACA KEUANGAN (BALANCE SHEET)',
            'cash-flow'     => 'LAPORAN ARUS KAS (CASH FLOW)',
        ];
        $filePrefixes = [
            'profit-loss'   => 'Laba_Rugi',
            'balance-sheet' => 'Neraca_Keuangan',
            'cash-flow'     => 'Arus_Kas',
        ];

        $reportTitle = $titles[$reportType] ?? $titles['profit-loss'];
        $filePrefix = $filePrefixes[$reportType] ?? 'Laporan_Keuangan';
        $printDate = Carbon::now()->translatedFormat('d F Y H:i');

        $periodLabel = $filter['periodLabel'];
        if ($reportType === 'balance-sheet' && $filter['queryEnd']) {
            $periodLabel = 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y');
        }

        // 1. EKSPOR EXCEL (.xls)
        if ($format === 'excel') {
            $suffix = $filter['queryEnd'] ? $filter['queryEnd'] : Carbon::now()->format('Ymd');
            $filename = "{$filePrefix}_{$suffix}.xls";
            $headers = [
                "Content-type"        => "application/vnd.ms-excel",
                "Content-Disposition" => "attachment; filename={$filename}",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            $fmt = fn($val) => $val < 0
                ? '(Rp ' . number_format(abs($val), 0, ',', '.') . ')'
                : 'Rp ' . number_format($val, 0, ',', '.');

            $callback = function () use (
                $reportType, $reportTitle, $periodLabel, $printDate, $fmt,
                $revenues, $cogs, $expenses, $totalRevenues, $totalCogs, $totalExpenses, $grossProfit, $netProfit,
                $assets, $liabilities, $equities, $totalAssets, $totalLiabilities, $totalEquities, $liabilitiesAndEquity,
                $cashFlowData, $netOperating, $netInvesting, $netFinancing, $netCashIncrease
            ) {
                echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
                echo '<table border="0" style="font-family: Arial, sans-serif;">';
                echo '<tr><th colspan="3" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
                echo '<tr><th colspan="3" style="font-size:13px; font-weight:bold; text-align:center;">' . e($reportTitle) . '</th></tr>';
                echo '<tr><td colspan="3" style="font-size:11px; font-weight:bold; text-align:center;">' . e($periodLabel) . '</td></tr>';
                echo '<tr><td colspan="3" style="font-size:10px; text-align:center;">Dicetak pada: ' . e($printDate) . '</td></tr>';
                echo '<tr><td colspan="3"></td></tr></table>';

                echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
                echo '<thead style="background-color:#e2e8f0;"><tr><th style="padding:8px; width:100px;">Kode</th><th style="padding:8px; width:360px;">Keterangan / Akun</th><th style="padding:8px; width:180px;">Jumlah</th></tr></thead><tbody>';

                if ($reportType === 'profit-loss') {
                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">PENDAPATAN</td></tr>';
                    foreach ($revenues as $a) {
                        echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
                    }
                    echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Total Pendapatan</td><td style="padding:8px; text-align:right;">' . $fmt($totalRevenues) . '</td></tr>';

                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">HARGA POKOK PENJUALAN (HPP)</td></tr>';
                    foreach ($cogs as $a) {
                        echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
                    }
                    echo '<tr style="font-weight:bold; background-color:#fff7ed;"><td colspan="2" style="padding:8px;">Total HPP</td><td style="padding:8px; text-align:right;">' . $fmt($totalCogs) . '</td></tr>';
                    echo '<tr style="font-weight:bold; background-color:#e2e8f0;"><td colspan="2" style="padding:8px;">LABA KOTOR</td><td style="padding:8px; text-align:right;">' . $fmt($grossProfit) . '</td></tr>';

                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">BEBAN OPERASIONAL</td></tr>';
                    foreach ($expenses as $a) {
                        echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
                    }
                    echo '<tr style="font-weight:bold; background-color:#fef2f2;"><td colspan="2" style="padding:8px;">Total Beban Operasional</td><td style="padding:8px; text-align:right;">' . $fmt($totalExpenses) . '</td></tr>';
                    echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:10px;">LABA (RUGI) BERSIH</td><td style="padding:10px; text-align:right;">' . $fmt($netProfit) . '</td></tr>';
                } elseif ($reportType === 'balance-sheet') {
                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">AKTIVA (HARTA)</td></tr>';
                    foreach ($assets as $a) {
                        echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
                    }
                    echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:8px;">TOTAL AKTIVA</td><td style="padding:8px; text-align:right;">' . $fmt($totalAssets) . '</td></tr>';

                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">KEWAJIBAN (UTANG)</td></tr>';
                    foreach ($liabilities as $a) {
                        echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
                    }
                    echo '<tr style="font-weight:bold;"><td colspan="2" style="padding:8px;">Total Kewajiban</td><td style="padding:8px; text-align:right;">' . $fmt($totalLiabilities) . '</td></tr>';

                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">MODAL EKUITAS</td></tr>';
                    foreach ($equities as $a) {
                        echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
                    }
                    echo '<tr><td style="padding:6px; text-align:center;">-</td><td style="padding:6px; font-weight:bold;">Laba Berjalan</td><td style="padding:6px; text-align:right; font-weight:bold;">' . $fmt($netProfit) . '</td></tr>';
                    echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:10px;">TOTAL PASIVA (KEWAJIBAN + MODAL)</td><td style="padding:10px; text-align:right;">' . $fmt($liabilitiesAndEquity) . '</td></tr>';
                } elseif ($reportType === 'cash-flow') {
                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">ARUS KAS DARI AKTIVITAS OPERASI</td></tr>';
                    echo '<tr><td style="padding:6px; text-align:center;">IN</td><td style="padding:6px;">Penerimaan Kas dari Pelanggan &amp; Pendapatan Lain</td><td style="padding:6px; text-align:right;">' . $fmt($cashFlowData['operating_in']) . '</td></tr>';
                    echo '<tr><td style="padding:6px; text-align:center;">OUT</td><td style="padding:6px;">Pembayaran Kas ke Pemasok &amp; Biaya Operasional</td><td style="padding:6px; text-align:right;">' . $fmt(-$cashFlowData['operating_out']) . '</td></tr>';
                    echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Kas Bersih Aktivitas Operasi</td><td style="padding:8px; text-align:right;">' . $fmt($netOperating) . '</td></tr>';

                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">ARUS KAS DARI AKTIVITAS INVESTASI</td></tr>';
                    echo '<tr><td style="padding:6px; text-align:center;">IN</td><td style="padding:6px;">Penerimaan dari Penjualan Aset Tetap</td><td style="padding:6px; text-align:right;">' . $fmt($cashFlowData['investing_in']) . '</td></tr>';
                    echo '<tr><td style="padding:6px; text-align:center;">OUT</td><td style="padding:6px;">Pembayaran untuk Pembelian Aset Tetap Baru</td><td style="padding:6px; text-align:right;">' . $fmt(-$cashFlowData['investing_out']) . '</td></tr>';
                    echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Kas Bersih Aktivitas Investasi</td><td style="padding:8px; text-align:right;">' . $fmt($netInvesting) . '</td></tr>';

                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">ARUS KAS DARI AKTIVITAS PENDANAAN</td></tr>';
                    echo '<tr><td style="padding:6px; text-align:center;">IN</td><td style="padding:6px;">Penerimaan dari Setoran Modal / Pinjaman Bank</td><td style="padding:6px; text-align:right;">' . $fmt($cashFlowData['financing_in']) . '</td></tr>';
                    echo '<tr><td style="padding:6px; text-align:center;">OUT</td><td style="padding:6px;">Pembayaran Dividen / Pelunasan Hutang Bank</td><td style="padding:6px; text-align:right;">' . $fmt(-$cashFlowData['financing_out']) . '</td></tr>';
                    echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Kas Bersih Aktivitas Pendanaan</td><td style="padding:8px; text-align:right;">' . $fmt($netFinancing) . '</td></tr>';

                    echo '<tr style="font-weight:bold; background-color:#f3e8ff;"><td colspan="2" style="padding:10px;">KENAIKAN (PENURUNAN) KAS BERSIH</td><td style="padding:10px; text-align:right;">' . $fmt($netCashIncrease) . '</td></tr>';
                }

                echo '</tbody></table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        // 2. CETAK PDF (LAYAR HTML PRINT)
        return view('reports.export_print', compact(
            'reportType', 'reportTitle', 'periodLabel', 'printDate',
            'revenues', 'cogs', 'expenses', 'totalRevenues', 'totalCogs', 'totalExpenses', 'grossProfit', 'netProfit',
            'assets', 'liabilities', 'equities', 'totalAssets', 'totalLiabilities', 'totalEquities', 'liabilitiesAndEquity',
            'cashFlowData', 'netOperating', 'netInvesting', 'netFinancing', 'netCashIncrease'
        ));
    }
}
