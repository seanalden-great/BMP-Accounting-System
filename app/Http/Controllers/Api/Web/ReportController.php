<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

// class ReportController extends Controller
// {
//     // Helper untuk menerjemahkan filter (Semua / Harian / Bulanan / Tahunan / Rentang)
//     private function resolvePeriod(Request $request): array
//     {
//         Carbon::setLocale('id');

//         $period      = $request->query('period', 'all'); // all | daily | monthly | yearly | custom
//         $date        = $request->query('date', Carbon::today()->toDateString());
//         $month       = $request->query('month', Carbon::today()->format('Y-m'));
//         $year        = $request->query('year', Carbon::today()->format('Y'));
//         $customStart = $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
//         $customEnd   = $request->query('end_date', Carbon::today()->toDateString());

//         $startDate   = null;
//         $endDate     = null;
//         $periodLabel = 'Semua Periode';

//         if ($period === 'daily' && $date) {
//             $d           = Carbon::parse($date);
//             $startDate   = $d->toDateString();
//             $endDate     = $d->toDateString();
//             $periodLabel = 'Harian: ' . $d->translatedFormat('d F Y');
//         } elseif ($period === 'monthly' && $month) {
//             $m           = Carbon::createFromFormat('Y-m', $month);
//             $startDate   = $m->copy()->startOfMonth()->toDateString();
//             $endDate     = $m->copy()->endOfMonth()->toDateString();
//             $periodLabel = 'Bulanan: ' . $m->translatedFormat('F Y');
//         } elseif ($period === 'yearly' && $year) {
//             $y           = (int) $year;
//             $startDate   = Carbon::create($y, 1, 1)->toDateString();
//             $endDate     = Carbon::create($y, 12, 31)->toDateString();
//             $periodLabel = 'Tahunan: Tahun ' . $y;
//         } elseif ($period === 'custom' && $customStart && $customEnd) {
//             $s = Carbon::parse($customStart);
//             $e = Carbon::parse($customEnd);
//             if ($s->gt($e)) {
//                 [$s, $e] = [$e, $s];
//             }
//             $startDate   = $s->toDateString();
//             $endDate     = $e->toDateString();
//             $periodLabel = 'Periode: ' . $s->translatedFormat('d M Y') . ' s/d ' . $e->translatedFormat('d M Y');
//         }

//         return [
//             'period'      => $period,
//             'date'        => $date,
//             'month'       => $month,
//             'year'        => (string) $year,
//             'start_date'  => $customStart,
//             'end_date'    => $customEnd,
//             'queryStart'  => $startDate,
//             'queryEnd'    => $endDate,
//             'periodLabel' => $periodLabel,
//         ];
//     }

//     // Helper terpusat untuk menghitung Laba Rugi, Neraca, dan Arus Kas sesuai periode
//     private function buildFinancialData(?string $startDate, ?string $endDate, string $reportType): array
//     {
//         $accounts = Account::orderBy('code', 'asc')->get();

//         $summaryQuery = JournalEntry::join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//             ->select(
//                 'journal_entries.account_code',
//                 DB::raw('COALESCE(SUM(journal_entries.debit), 0) as total_debit'),
//                 DB::raw('COALESCE(SUM(journal_entries.credit), 0) as total_credit')
//             );

//         // Neraca bersifat kumulatif s/d tanggal akhir; Laba Rugi & Arus Kas sesuai rentang periode
//         if ($reportType === 'balance-sheet') {
//             if ($endDate) {
//                 $summaryQuery->whereDate('journals.date', '<=', $endDate);
//             }
//         } else {
//             if ($startDate && $endDate) {
//                 $summaryQuery->whereBetween(DB::raw('DATE(journals.date)'), [$startDate, $endDate]);
//             }
//         }

//         $summaries = $summaryQuery
//             ->groupBy('journal_entries.account_code')
//             ->get()
//             ->keyBy('account_code');

//         $reportData = [];
//         $netProfit  = 0.0;

//         foreach ($accounts as $acc) {
//             if ($acc->is_header) {
//                 continue;
//             }

//             $sum = $summaries->get($acc->code);
//             if (!$sum) {
//                 continue;
//             }

//             $totalDebit  = (float) $sum->total_debit;
//             $totalCredit = (float) $sum->total_credit;
//             $balance     = 0.0;
//             $accType     = '';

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
//                 $accType    = 'Pendapatan';
//                 $balance    = $totalCredit - $totalDebit;
//                 $netProfit += $balance;
//             } elseif (str_starts_with($acc->code, '6')) {
//                 $accType    = 'HPP';
//                 $balance    = $totalDebit - $totalCredit;
//                 $netProfit -= $balance;
//             } elseif (str_starts_with($acc->code, '7')) {
//                 $accType    = 'Beban';
//                 $balance    = $totalDebit - $totalCredit;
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

//         // Algoritma Laporan Arus Kas (Direct Method) sesuai periode
//         $cashFlowData = [
//             'operating_in'  => 0.0,
//             'operating_out' => 0.0,
//             'investing_in'  => 0.0,
//             'investing_out' => 0.0,
//             'financing_in'  => 0.0,
//             'financing_out' => 0.0,
//         ];

//         $bankCodes = Account::where(function ($q) {
//             $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//         })->pluck('code')->toArray();

//         $bankEntriesQuery = JournalEntry::with('journal.entries')
//             ->whereIn('account_code', $bankCodes);

//         if ($startDate && $endDate) {
//             $bankEntriesQuery->whereHas('journal', function ($q) use ($startDate, $endDate) {
//                 $q->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate]);
//             });
//         }

//         $bankEntries = $bankEntriesQuery->get();

//         foreach ($bankEntries as $bankEntry) {
//             $journal = $bankEntry->journal;
//             if (!$journal) {
//                 continue;
//             }

//             $lawanEntry = $journal->entries->whereNotIn('account_code', $bankCodes)->first();
//             if ($lawanEntry) {
//                 $lawanCode = $lawanEntry->account_code;
//                 $isCashIn  = (float) $bankEntry->debit > 0;
//                 $amount    = $isCashIn ? (float) $bankEntry->debit : (float) $bankEntry->credit;

//                 if (str_starts_with($lawanCode, '20')) {
//                     if ($isCashIn) {
//                         $cashFlowData['investing_in'] += $amount;
//                     } else {
//                         $cashFlowData['investing_out'] += $amount;
//                     }
//                 } elseif (
//                     str_starts_with($lawanCode, '4') ||
//                     (str_starts_with($lawanCode, '3') && !str_starts_with($lawanCode, '31'))
//                 ) {
//                     if ($isCashIn) {
//                         $cashFlowData['financing_in'] += $amount;
//                     } else {
//                         $cashFlowData['financing_out'] += $amount;
//                     }
//                 } else {
//                     if ($isCashIn) {
//                         $cashFlowData['operating_in'] += $amount;
//                     } else {
//                         $cashFlowData['operating_out'] += $amount;
//                     }
//                 }
//             }
//         }

//         return compact('reportData', 'netProfit', 'cashFlowData');
//     }

//     // GET /api/web/reports?type=profit-loss|balance-sheet|cash-flow&period=...
//     public function index(Request $request): JsonResponse
//     {
//         $reportType = $request->query('type', 'profit-loss');
//         $filter     = $this->resolvePeriod($request);
//         $data       = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);

//         $detailPendapatanQuery = JournalEntry::with(['journal', 'account'])
//             ->where('account_code', 'LIKE', '5%');
//         $detailHppQuery = JournalEntry::with(['journal', 'account'])
//             ->where('account_code', 'LIKE', '6%');

//         if ($filter['queryStart'] && $filter['queryEnd']) {
//             $detailPendapatanQuery->whereHas(
//                 'journal',
//                 fn($q) => $q->whereBetween(DB::raw('DATE(date)'), [$filter['queryStart'], $filter['queryEnd']])
//             );
//             $detailHppQuery->whereHas(
//                 'journal',
//                 fn($q) => $q->whereBetween(DB::raw('DATE(date)'), [$filter['queryStart'], $filter['queryEnd']])
//             );
//         }

//         $formatDetail = fn($entry) => [
//             'id'           => $entry->id,
//             'account_code' => $entry->account_code,
//             'debit'        => (float) $entry->debit,
//             'credit'       => (float) $entry->credit,
//             'journal'      => $entry->journal ? [
//                 'date'         => $entry->journal->date,
//                 'description'  => $entry->journal->description,
//                 'reference_no' => $entry->journal->reference_no,
//             ] : null,
//         ];

//         $detailPendapatan = $detailPendapatanQuery->get()
//             ->sortByDesc(fn($entry) => $entry->journal->date ?? $entry->created_at)
//             ->map($formatDetail)
//             ->values();

//         $detailHPP = $detailHppQuery->get()
//             ->sortByDesc(fn($entry) => $entry->journal->date ?? $entry->created_at)
//             ->map($formatDetail)
//             ->values();

//         $balanceSheetPeriodLabel = ($reportType === 'balance-sheet' && $filter['queryEnd'])
//             ? 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y')
//             : $filter['periodLabel'];

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportType'       => $reportType,
//                 'reportData'       => $data['reportData'],
//                 'netProfit'        => $data['netProfit'],
//                 'cashFlowData'     => $data['cashFlowData'],
//                 'detailPendapatan' => $detailPendapatan,
//                 'detailHPP'        => $detailHPP,
//                 'filter'           => array_merge($filter, [
//                     'displayLabel' => $balanceSheetPeriodLabel,
//                 ]),
//             ],
//         ]);
//     }

//     // GET /api/web/reports/export?type=profit-loss&format=excel|json&period=...
//     public function export(Request $request)
//     {
//         Carbon::setLocale('id');

//         $reportType = $request->query('type', 'profit-loss');
//         $format     = $request->query('format', 'json');
//         $filter     = $this->resolvePeriod($request);

//         $data             = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);
//         $reportCollection = collect($data['reportData']);

//         $revenues    = $reportCollection->where('type', 'Pendapatan')->values();
//         $cogs        = $reportCollection->where('type', 'HPP')->values();
//         $expenses    = $reportCollection->where('type', 'Beban')->values();
//         $assets      = $reportCollection->where('type', 'Harta')->values();
//         $liabilities = $reportCollection->where('type', 'Kewajiban')->values();
//         $equities    = $reportCollection->where('type', 'Modal')->values();

//         $totalRevenues        = (float) $revenues->sum('balance');
//         $totalCogs            = (float) $cogs->sum('balance');
//         $totalExpenses        = (float) $expenses->sum('balance');
//         $grossProfit          = $totalRevenues - $totalCogs;
//         $netProfit            = (float) $data['netProfit'];
//         $totalAssets          = (float) $assets->sum('balance');
//         $totalLiabilities     = (float) $liabilities->sum('balance');
//         $totalEquities        = (float) $equities->sum('balance');
//         $liabilitiesAndEquity = $totalLiabilities + $totalEquities + $netProfit;

//         $cashFlowData    = $data['cashFlowData'];
//         $netOperating    = $cashFlowData['operating_in'] - $cashFlowData['operating_out'];
//         $netInvesting    = $cashFlowData['investing_in'] - $cashFlowData['investing_out'];
//         $netFinancing    = $cashFlowData['financing_in'] - $cashFlowData['financing_out'];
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
//         $filePrefix  = $filePrefixes[$reportType] ?? 'Laporan_Keuangan';
//         $printDate   = Carbon::now()->translatedFormat('d F Y H:i');

//         $periodLabel = $filter['periodLabel'];
//         if ($reportType === 'balance-sheet' && $filter['queryEnd']) {
//             $periodLabel = 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y');
//         }

//         // 1. EKSPOR EXCEL (.xls)
//         if ($format === 'excel') {
//             $suffix   = $filter['queryEnd'] ? $filter['queryEnd'] : Carbon::now()->format('Ymd');
//             $filename = "{$filePrefix}_{$suffix}.xls";
//             $headers  = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename={$filename}",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $fmt = fn($val) => $val < 0
//                 ? '(Rp ' . number_format(abs($val), 0, ',', '.') . ')'
//                 : 'Rp ' . number_format($val, 0, ',', '.');

//             $callback = function () use (
//                 $reportType, $reportTitle, $periodLabel, $printDate, $fmt,
//                 $revenues, $cogs, $expenses, $totalRevenues, $totalCogs, $totalExpenses, $grossProfit, $netProfit,
//                 $assets, $liabilities, $equities, $totalAssets, $totalLiabilities, $totalEquities, $liabilitiesAndEquity,
//                 $cashFlowData, $netOperating, $netInvesting, $netFinancing, $netCashIncrease
//             ) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="3" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="3" style="font-size:13px; font-weight:bold; text-align:center;">' . e($reportTitle) . '</th></tr>';
//                 echo '<tr><td colspan="3" style="font-size:11px; font-weight:bold; text-align:center;">' . e($periodLabel) . '</td></tr>';
//                 echo '<tr><td colspan="3" style="font-size:10px; text-align:center;">Dicetak pada: ' . e($printDate) . '</td></tr>';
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
//                     echo '<tr><td style="padding:6px; text-align:center;">-</td><td style="padding:6px; font-weight:bold;">Laba Berjalan</td><td style="padding:6px; text-align:right; font-weight:bold;">' . $fmt($netProfit) . '</td></tr>';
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

//         // 2. JSON UNTUK PRINT PREVIEW A4 PORTRAIT DI REACT
//         return response()->json([
//             'status' => 'success',
//             'data'   => compact(
//                 'reportType',
//                 'reportTitle',
//                 'periodLabel',
//                 'printDate',
//                 'revenues',
//                 'cogs',
//                 'expenses',
//                 'totalRevenues',
//                 'totalCogs',
//                 'totalExpenses',
//                 'grossProfit',
//                 'netProfit',
//                 'assets',
//                 'liabilities',
//                 'equities',
//                 'totalAssets',
//                 'totalLiabilities',
//                 'totalEquities',
//                 'liabilitiesAndEquity',
//                 'cashFlowData',
//                 'netOperating',
//                 'netInvesting',
//                 'netFinancing',
//                 'netCashIncrease'
//             ),
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;
// use App\Models\CompanySetting;
// use Illuminate\Support\Facades\Schema;

// class ReportController extends Controller
// {
//     // Kunci cache otomatis berubah setiap ada mutasi di modul keuangan mana pun
//     private function cacheKey(string $suffix): string
//     {
//         $sig = implode('_', [
//             (int) Cache::get('api_web_journals_ver', 1),
//             (int) Cache::get('api_web_sales_ver', 1),
//             (int) Cache::get('api_web_purchases_ver', 1),
//             (int) Cache::get('api_web_expenses_ver', 1),
//             (int) Cache::get('api_web_fixed_assets_ver', 1),
//             (int) Cache::get('api_web_inventory_ver', 1),
//             (int) Cache::get('api_web_accounts_ver', 1),
//         ]);

//         return "api_web_reports_v{$sig}_{$suffix}";
//     }

//     private ?bool $hasExcludeReportColumn = null;

//     private function supportsExcludeReportColumn(): bool
//     {
//         if ($this->hasExcludeReportColumn === null) {
//             $this->hasExcludeReportColumn = Schema::hasColumn('accounts', 'exclude_from_report');
//         }

//         return $this->hasExcludeReportColumn;
//     }

//     /**
//      * Daftar akun detail yang ditandai "Abaikan di Laporan" oleh pengguna.
//      */
//     private function getExcludedAccountsInfo(): array
//     {
//         if (!$this->supportsExcludeReportColumn()) {
//             return ['codes' => [], 'items' => []];
//         }

//         $rows = DB::table('accounts')
//             ->where('is_header', false)
//             ->where('exclude_from_report', true)
//             ->orderBy('code', 'asc')
//             ->get(['code', 'name']);

//         return [
//             'codes' => $rows->pluck('code')->all(),
//             'items' => $rows->map(fn($r) => [
//                 'code' => $r->code,
//                 'name' => $r->name,
//             ])->values()->all(),
//         ];
//     }

//     // Helper untuk menerjemahkan filter (Semua / Harian / Bulanan / Tahunan / Rentang)
//     private function resolvePeriod(Request $request): array
//     {
//         Carbon::setLocale('id');

//         $period      = (string) $request->query('period', 'all'); // all | daily | monthly | yearly | custom
//         $date        = (string) $request->query('date', Carbon::today()->toDateString());
//         $month       = (string) $request->query('month', Carbon::today()->format('Y-m'));
//         $year        = (string) $request->query('year', Carbon::today()->format('Y'));
//         $customStart = (string) $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
//         $customEnd   = (string) $request->query('end_date', Carbon::today()->toDateString());

//         $startDate   = null;
//         $endDate     = null;
//         $periodLabel = 'Semua Periode';

//         if ($period === 'daily' && $date !== '') {
//             $d           = Carbon::parse($date);
//             $startDate   = $d->toDateString();
//             $endDate     = $d->toDateString();
//             $periodLabel = 'Harian: ' . $d->translatedFormat('d F Y');
//         } elseif ($period === 'monthly' && $month !== '') {
//             $m           = Carbon::createFromFormat('Y-m', $month);
//             $startDate   = $m->copy()->startOfMonth()->toDateString();
//             $endDate     = $m->copy()->endOfMonth()->toDateString();
//             $periodLabel = 'Bulanan: ' . $m->translatedFormat('F Y');
//         } elseif ($period === 'yearly' && $year !== '') {
//             $y           = (int) $year;
//             $startDate   = Carbon::create($y, 1, 1)->toDateString();
//             $endDate     = Carbon::create($y, 12, 31)->toDateString();
//             $periodLabel = 'Tahunan: Tahun ' . $y;
//         } elseif ($period === 'custom' && $customStart !== '' && $customEnd !== '') {
//             $s = Carbon::parse($customStart);
//             $e = Carbon::parse($customEnd);
//             if ($s->gt($e)) {
//                 [$s, $e] = [$e, $s];
//             }
//             $startDate   = $s->toDateString();
//             $endDate     = $e->toDateString();
//             $periodLabel = 'Periode: ' . $s->translatedFormat('d M Y') . ' s/d ' . $e->translatedFormat('d M Y');
//         }

//         return [
//             'period'      => $period,
//             'date'        => $date,
//             'month'       => $month,
//             'year'        => $year,
//             'start_date'  => $customStart,
//             'end_date'    => $customEnd,
//             'queryStart'  => $startDate,
//             'queryEnd'    => $endDate,
//             'periodLabel' => $periodLabel,
//         ];
//     }

//     // Hitung saldo akun & laba bersih dalam 1 query SQL (hanya untuk profit-loss & balance-sheet)
//     private function buildAccountSummary(?string $startDate, ?string $endDate, string $reportType): array
//     {
//         $endNextDay = $endDate ? Carbon::parse($endDate)->addDay()->toDateString() : null;

//         $query = DB::table('journal_entries')
//             ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//             ->join('accounts', 'journal_entries.account_code', '=', 'accounts.code')
//             ->where('accounts.is_header', false);

//         if ($this->supportsExcludeReportColumn()) {
//             $query->where('accounts.exclude_from_report', false);
//         }

//         if ($reportType === 'profit-loss') {
//             $query->where(function ($q) {
//                 $q->where('accounts.code', 'LIKE', '5%')
//                     ->orWhere('accounts.code', 'LIKE', '6%')
//                     ->orWhere('accounts.code', 'LIKE', '7%');
//             });
//         }

//         // Neraca bersifat kumulatif s/d tanggal akhir; Laba Rugi sesuai rentang periode
//         if ($reportType === 'balance-sheet') {
//             if ($endNextDay) {
//                 $query->where('journals.date', '<', $endNextDay);
//             }
//         } elseif ($startDate && $endNextDay) {
//             $query->where('journals.date', '>=', $startDate)
//                 ->where('journals.date', '<', $endNextDay);
//         }

//         $rows = $query->select(
//             'accounts.code',
//             'accounts.name',
//             DB::raw('COALESCE(SUM(journal_entries.debit), 0) as total_debit'),
//             DB::raw('COALESCE(SUM(journal_entries.credit), 0) as total_credit')
//         )
//             ->groupBy('accounts.code', 'accounts.name')
//             ->orderBy('accounts.code', 'asc')
//             ->get();

//         $reportData = [];
//         $netProfit  = 0.0;

//         foreach ($rows as $row) {
//             $code        = $row->code;
//             $totalDebit  = (float) $row->total_debit;
//             $totalCredit = (float) $row->total_credit;
//             $balance     = 0.0;
//             $accType     = '';

//             if (str_starts_with($code, '1') || str_starts_with($code, '2')) {
//                 $accType = 'Harta';
//                 $balance = str_starts_with($code, '21')
//                     ? ($totalCredit - $totalDebit)
//                     : ($totalDebit - $totalCredit);
//             } elseif (str_starts_with($code, '3')) {
//                 $accType = 'Kewajiban';
//                 $balance = $totalCredit - $totalDebit;
//             } elseif (str_starts_with($code, '4')) {
//                 $accType = 'Modal';
//                 $balance = $totalCredit - $totalDebit;
//             } elseif (str_starts_with($code, '5')) {
//                 $accType    = 'Pendapatan';
//                 $balance    = $totalCredit - $totalDebit;
//                 $netProfit += $balance;
//             } elseif (str_starts_with($code, '6')) {
//                 $accType    = 'HPP';
//                 $balance    = $totalDebit - $totalCredit;
//                 $netProfit -= $balance;
//             } elseif (str_starts_with($code, '7')) {
//                 $accType    = 'Beban';
//                 $balance    = $totalDebit - $totalCredit;
//                 $netProfit -= $balance;
//             }

//             if ($balance != 0.0) {
//                 $reportData[] = [
//                     'code'    => $code,
//                     'name'    => $row->name,
//                     'type'    => $accType,
//                     'balance' => $balance,
//                 ];
//             }
//         }

//         return compact('reportData', 'netProfit');
//     }

//     // Hitung Laporan Arus Kas (Direct Method) tanpa Eloquent hydration berat
//     private function buildCashFlowData(?string $startDate, ?string $endDate): array
//     {
//         $cashFlowData = [
//             'operating_in'  => 0.0,
//             'operating_out' => 0.0,
//             'investing_in'  => 0.0,
//             'investing_out' => 0.0,
//             'financing_in'  => 0.0,
//             'financing_out' => 0.0,
//         ];

//         // $bankCodes = DB::table('accounts')
//         //     ->where(function ($q) {
//         //         $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//         //     })
//         //     ->pluck('code')
//         //     ->all();

//         $excludedCodes = $this->getExcludedAccountsInfo()['codes'];

//         $bankCodes = DB::table('accounts')
//             ->where(function ($q) {
//                 $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//             })
//             ->when($this->supportsExcludeReportColumn(), function ($q) {
//                 $q->where('exclude_from_report', false);
//             })
//             ->pluck('code')
//             ->all();

//         if (empty($bankCodes)) {
//             return $cashFlowData;
//         }

//         $endNextDay  = $endDate ? Carbon::parse($endDate)->addDay()->toDateString() : null;
//         $bankEntries = DB::table('journal_entries')
//             ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//             ->whereIn('journal_entries.account_code', $bankCodes)
//             ->when($startDate && $endNextDay, function ($q) use ($startDate, $endNextDay) {
//                 $q->where('journals.date', '>=', $startDate)
//                     ->where('journals.date', '<', $endNextDay);
//             })
//             ->get([
//                 'journal_entries.journal_id',
//                 'journal_entries.debit',
//                 'journal_entries.credit',
//             ]);

//         if ($bankEntries->isEmpty()) {
//             return $cashFlowData;
//         }

//         $journalIds = $bankEntries->pluck('journal_id')->unique()->all();

//         // 1 query untuk akun lawan (non-bank) pertama pada tiap journal_id
//         $lawanRows = DB::table('journal_entries')
//             ->whereIn('journal_id', $journalIds)
//             ->whereNotIn('account_code', $bankCodes)
//             ->orderBy('id', 'asc')
//             ->get(['journal_id', 'account_code']);

//         $lawanByJournal = [];
//         foreach ($lawanRows as $row) {
//             if (!isset($lawanByJournal[$row->journal_id])) {
//                 $lawanByJournal[$row->journal_id] = $row->account_code;
//             }
//         }

//         // foreach ($bankEntries as $bankEntry) {
//         //     $lawanCode = $lawanByJournal[$bankEntry->journal_id] ?? null;
//         //     if (!$lawanCode) {
//         //         continue;
//         //     }

//         foreach ($bankEntries as $bankEntry) {
//             $lawanCode = $lawanByJournal[$bankEntry->journal_id] ?? null;
//             if (!$lawanCode || in_array($lawanCode, $excludedCodes, true)) {
//                 continue;
//             }

//             $isCashIn = (float) $bankEntry->debit > 0;
//             $amount   = $isCashIn ? (float) $bankEntry->debit : (float) $bankEntry->credit;

//             if (str_starts_with($lawanCode, '20')) {
//                 if ($isCashIn) {
//                     $cashFlowData['investing_in'] += $amount;
//                 } else {
//                     $cashFlowData['investing_out'] += $amount;
//                 }
//             } elseif (
//                 str_starts_with($lawanCode, '4') ||
//                 (str_starts_with($lawanCode, '3') && !str_starts_with($lawanCode, '31'))
//             ) {
//                 if ($isCashIn) {
//                     $cashFlowData['financing_in'] += $amount;
//                 } else {
//                     $cashFlowData['financing_out'] += $amount;
//                 }
//             } else {
//                 if ($isCashIn) {
//                     $cashFlowData['operating_in'] += $amount;
//                 } else {
//                     $cashFlowData['operating_out'] += $amount;
//                 }
//             }
//         }

//         return $cashFlowData;
//     }

//     // Helper gabungan yang hanya menghitung bagian yang dibutuhkan reportType
//     private function buildFinancialData(?string $startDate, ?string $endDate, string $reportType): array
//     {
//         $reportData   = [];
//         $netProfit    = 0.0;
//         $cashFlowData = [
//             'operating_in'  => 0.0,
//             'operating_out' => 0.0,
//             'investing_in'  => 0.0,
//             'investing_out' => 0.0,
//             'financing_in'  => 0.0,
//             'financing_out' => 0.0,
//         ];

//         if ($reportType === 'cash-flow') {
//             $cashFlowData = $this->buildCashFlowData($startDate, $endDate);
//         } else {
//             $summary    = $this->buildAccountSummary($startDate, $endDate, $reportType);
//             $reportData = $summary['reportData'];
//             $netProfit  = $summary['netProfit'];
//         }

//         return compact('reportData', 'netProfit', 'cashFlowData');
//     }

//     // GET /api/web/reports?type=profit-loss|balance-sheet|cash-flow&period=...
//     public function index(Request $request): JsonResponse
//     {
//         $reportType = (string) $request->query('type', 'profit-loss');
//         $filter     = $this->resolvePeriod($request);

//         $cacheSuffix = md5(implode('|', [
//             $reportType,
//             $filter['period'],
//             $filter['queryStart'] ?? '',
//             $filter['queryEnd'] ?? '',
//         ]));
//         $key = $this->cacheKey("index_{$cacheSuffix}");

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($reportType, $filter) {
//             $excluded         = $this->getExcludedAccountsInfo();
//             $excludedCodes    = $excluded['codes'];
//             $data             = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);
//             $detailPendapatan = [];
//             $detailHPP        = [];

//             // Detail modal Pendapatan & HPP hanya ditarik saat tab Laba Rugi aktif (1 query gabungan)
//             if ($reportType === 'profit-loss') {
//                 $endNextDay = $filter['queryEnd']
//                     ? Carbon::parse($filter['queryEnd'])->addDay()->toDateString()
//                     : null;

//                 // $detailRows = DB::table('journal_entries')
//                 //     ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                 //     ->where(function ($q) {
//                 //         $q->where('journal_entries.account_code', 'LIKE', '5%')
//                 //             ->orWhere('journal_entries.account_code', 'LIKE', '6%');
//                 //     })
//                 //     ->when($filter['queryStart'] && $endNextDay, function ($q) use ($filter, $endNextDay) {
//                 //         $q->where('journals.date', '>=', $filter['queryStart'])
//                 //             ->where('journals.date', '<', $endNextDay);
//                 //     })
//                 $detailRows = DB::table('journal_entries')
//                     ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                     ->where(function ($q) {
//                         $q->where('journal_entries.account_code', 'LIKE', '5%')
//                             ->orWhere('journal_entries.account_code', 'LIKE', '6%');
//                     })
//                     ->when(!empty($excludedCodes), function ($q) use ($excludedCodes) {
//                         $q->whereNotIn('journal_entries.account_code', $excludedCodes);
//                     })
//                     ->orderByDesc('journals.date')
//                     ->orderByDesc('journal_entries.id')
//                     ->get([
//                         'journal_entries.id',
//                         'journal_entries.account_code',
//                         'journal_entries.debit',
//                         'journal_entries.credit',
//                         'journals.date as journal_date',
//                         'journals.description as journal_description',
//                         'journals.reference_no as journal_reference_no',
//                     ]);

//                 foreach ($detailRows as $entry) {
//                     $formatted = [
//                         'id'           => (int) $entry->id,
//                         'account_code' => $entry->account_code,
//                         'debit'        => (float) $entry->debit,
//                         'credit'       => (float) $entry->credit,
//                         'journal'      => [
//                             'date'         => $entry->journal_date,
//                             'description'  => $entry->journal_description,
//                             'reference_no' => $entry->journal_reference_no,
//                         ],
//                     ];

//                     if (str_starts_with($entry->account_code, '5')) {
//                         $detailPendapatan[] = $formatted;
//                     } else {
//                         $detailHPP[] = $formatted;
//                     }
//                 }
//             }

//             $balanceSheetPeriodLabel = ($reportType === 'balance-sheet' && $filter['queryEnd'])
//                 ? 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y')
//                 : $filter['periodLabel'];

//             return [
//                 'reportType'       => $reportType,
//                 'reportData'       => $data['reportData'],
//                 'netProfit'        => $data['netProfit'],
//                 'cashFlowData'     => $data['cashFlowData'],
//                 'detailPendapatan' => $detailPendapatan,
//                 'detailHPP'        => $detailHPP,
//                 'filter'           => array_merge($filter, [
//                     'displayLabel' => $balanceSheetPeriodLabel,
//                 ]),
//                 'excludedAccounts' => $excluded['items'],
//             ];
//         });

//         $payload['canManageExcluded'] = CompanySetting::canAction('U', 'Akun CoA');

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/reports/export?type=profit-loss&format=excel|json&period=...
//     public function export(Request $request)
//     {
//         $excludedAccounts = $this->getExcludedAccountsInfo()['items'];

//         Carbon::setLocale('id');

//         $reportType = (string) $request->query('type', 'profit-loss');
//         $format     = (string) $request->query('format', 'json');
//         $filter     = $this->resolvePeriod($request);

//         $data             = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);
//         $reportCollection = collect($data['reportData']);

//         $revenues    = $reportCollection->where('type', 'Pendapatan')->values();
//         $cogs        = $reportCollection->where('type', 'HPP')->values();
//         $expenses    = $reportCollection->where('type', 'Beban')->values();
//         $assets      = $reportCollection->where('type', 'Harta')->values();
//         $liabilities = $reportCollection->where('type', 'Kewajiban')->values();
//         $equities    = $reportCollection->where('type', 'Modal')->values();

//         $totalRevenues        = (float) $revenues->sum('balance');
//         $totalCogs            = (float) $cogs->sum('balance');
//         $totalExpenses        = (float) $expenses->sum('balance');
//         $grossProfit          = $totalRevenues - $totalCogs;
//         $netProfit            = (float) $data['netProfit'];
//         $totalAssets          = (float) $assets->sum('balance');
//         $totalLiabilities     = (float) $liabilities->sum('balance');
//         $totalEquities        = (float) $equities->sum('balance');
//         $liabilitiesAndEquity = $totalLiabilities + $totalEquities + $netProfit;

//         $cashFlowData    = $data['cashFlowData'];
//         $netOperating    = $cashFlowData['operating_in'] - $cashFlowData['operating_out'];
//         $netInvesting    = $cashFlowData['investing_in'] - $cashFlowData['investing_out'];
//         $netFinancing    = $cashFlowData['financing_in'] - $cashFlowData['financing_out'];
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
//         $filePrefix  = $filePrefixes[$reportType] ?? 'Laporan_Keuangan';
//         $printDate   = Carbon::now()->translatedFormat('d F Y H:i');

//         $periodLabel = $filter['periodLabel'];
//         if ($reportType === 'balance-sheet' && $filter['queryEnd']) {
//             $periodLabel = 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y');
//         }

//         // 1. EKSPOR EXCEL (.xls)
//         if ($format === 'excel') {
//             $suffix   = $filter['queryEnd'] ? $filter['queryEnd'] : Carbon::now()->format('Ymd');
//             $filename = "{$filePrefix}_{$suffix}.xls";
//             $headers  = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename={$filename}",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $fmt = fn($val) => $val < 0
//                 ? '(Rp ' . number_format(abs($val), 0, ',', '.') . ')'
//                 : 'Rp ' . number_format($val, 0, ',', '.');

//             $callback = function () use (
//                 $reportType,
//                 $reportTitle,
//                 $periodLabel,
//                 $printDate,
//                 $fmt,
//                 $revenues,
//                 $cogs,
//                 $expenses,
//                 $totalRevenues,
//                 $totalCogs,
//                 $totalExpenses,
//                 $grossProfit,
//                 $netProfit,
//                 $assets,
//                 $liabilities,
//                 $equities,
//                 $totalAssets,
//                 $totalLiabilities,
//                 $totalEquities,
//                 $liabilitiesAndEquity,
//                 $cashFlowData,
//                 $netOperating,
//                 $netInvesting,
//                 $netFinancing,
//                 $netCashIncrease
//             ) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="3" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="3" style="font-size:13px; font-weight:bold; text-align:center;">' . e($reportTitle) . '</th></tr>';
//                 echo '<tr><td colspan="3" style="font-size:11px; font-weight:bold; text-align:center;">' . e($periodLabel) . '</td></tr>';
//                 echo '<tr><td colspan="3" style="font-size:10px; text-align:center;">Dicetak pada: ' . e($printDate) . '</td></tr>';
//                 if (!empty($excludedAccounts)) {
//                     $ignoredStr = implode(', ', array_map(fn($a) => "[{$a['code']}] {$a['name']}", $excludedAccounts));
//                     echo '<tr><td colspan="3" style="font-size:10px; text-align:center; color:#b45309;">Akun diabaikan: ' . e($ignoredStr) . '</td></tr>';
//                 }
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
//                     echo '<tr><td style="padding:6px; text-align:center;">-</td><td style="padding:6px; font-weight:bold;">Laba Berjalan</td><td style="padding:6px; text-align:right; font-weight:bold;">' . $fmt($netProfit) . '</td></tr>';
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

//         // 2. JSON UNTUK PRINT PREVIEW A4 PORTRAIT DI REACT
//         return response()->json([
//             'status' => 'success',
//             'data'   => compact(
//                 'reportType',
//                 'reportTitle',
//                 'periodLabel',
//                 'printDate',
//                 'revenues',
//                 'cogs',
//                 'expenses',
//                 'totalRevenues',
//                 'totalCogs',
//                 'totalExpenses',
//                 'grossProfit',
//                 'netProfit',
//                 'assets',
//                 'liabilities',
//                 'equities',
//                 'totalAssets',
//                 'totalLiabilities',
//                 'totalEquities',
//                 'liabilitiesAndEquity',
//                 'cashFlowData',
//                 'netOperating',
//                 'netInvesting',
//                 'netFinancing',
//                 'netCashIncrease',
//                 'excludedAccounts'
//             ),
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\CompanySetting;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Schema;

// class ReportController extends Controller
// {
//     // Kunci cache otomatis berubah setiap ada mutasi di modul keuangan mana pun
//     private function cacheKey(string $suffix): string
//     {
//         $sig = implode('_', [
//             (int) Cache::get('api_web_journals_ver', 1),
//             (int) Cache::get('api_web_sales_ver', 1),
//             (int) Cache::get('api_web_purchases_ver', 1),
//             (int) Cache::get('api_web_expenses_ver', 1),
//             (int) Cache::get('api_web_fixed_assets_ver', 1),
//             (int) Cache::get('api_web_inventory_ver', 1),
//             (int) Cache::get('api_web_accounts_ver', 1),
//         ]);

//         // return "api_web_reports_v{$sig}_{$suffix}";
//         // return "api_web_reports_v2_{$sig}_{$suffix}";
//         return "api_web_reports_v3_{$sig}_{$suffix}";
//     }

//     private ?bool $hasExcludeReportColumn = null;

//     private function supportsExcludeReportColumn(): bool
//     {
//         if ($this->hasExcludeReportColumn === null) {
//             $this->hasExcludeReportColumn = Schema::hasColumn('accounts', 'exclude_from_report');
//         }

//         return $this->hasExcludeReportColumn;
//     }

//     /**
//      * Daftar akun detail yang ditandai "Abaikan di Laporan" oleh pengguna.
//      */
//     private function getExcludedAccountsInfo(): array
//     {
//         if (!$this->supportsExcludeReportColumn()) {
//             return ['codes' => [], 'items' => []];
//         }

//         $rows = DB::table('accounts')
//             ->where('is_header', false)
//             ->where('exclude_from_report', true)
//             ->orderBy('code', 'asc')
//             ->get(['code', 'name']);

//         return [
//             'codes' => $rows->pluck('code')->all(),
//             'items' => $rows->map(fn($r) => [
//                 'code' => $r->code,
//                 'name' => $r->name,
//             ])->values()->all(),
//         ];
//     }

//     // Helper untuk menerjemahkan filter (Semua / Harian / Bulanan / Tahunan / Rentang)
//     private function resolvePeriod(Request $request): array
//     {
//         Carbon::setLocale('id');

//         $period      = (string) $request->query('period', 'all'); // all | daily | monthly | yearly | custom
//         $date        = (string) $request->query('date', Carbon::today()->toDateString());
//         $month       = (string) $request->query('month', Carbon::today()->format('Y-m'));
//         $year        = (string) $request->query('year', Carbon::today()->format('Y'));
//         $customStart = (string) $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
//         $customEnd   = (string) $request->query('end_date', Carbon::today()->toDateString());

//         $startDate   = null;
//         $endDate     = null;
//         $periodLabel = 'Semua Periode';

//         if ($period === 'daily' && $date !== '') {
//             $d           = Carbon::parse($date);
//             $startDate   = $d->toDateString();
//             $endDate     = $d->toDateString();
//             $periodLabel = 'Harian: ' . $d->translatedFormat('d F Y');
//         } elseif ($period === 'monthly' && $month !== '') {
//             $m           = Carbon::createFromFormat('Y-m', $month);
//             $startDate   = $m->copy()->startOfMonth()->toDateString();
//             $endDate     = $m->copy()->endOfMonth()->toDateString();
//             $periodLabel = 'Bulanan: ' . $m->translatedFormat('F Y');
//         } elseif ($period === 'yearly' && $year !== '') {
//             $y           = (int) $year;
//             $startDate   = Carbon::create($y, 1, 1)->toDateString();
//             $endDate     = Carbon::create($y, 12, 31)->toDateString();
//             $periodLabel = 'Tahunan: Tahun ' . $y;
//         } elseif ($period === 'custom' && $customStart !== '' && $customEnd !== '') {
//             $s = Carbon::parse($customStart);
//             $e = Carbon::parse($customEnd);
//             if ($s->gt($e)) {
//                 [$s, $e] = [$e, $s];
//             }
//             $startDate   = $s->toDateString();
//             $endDate     = $e->toDateString();
//             $periodLabel = 'Periode: ' . $s->translatedFormat('d M Y') . ' s/d ' . $e->translatedFormat('d M Y');
//         }

//         return [
//             'period'      => $period,
//             'date'        => $date,
//             'month'       => $month,
//             'year'        => $year,
//             'start_date'  => $customStart,
//             'end_date'    => $customEnd,
//             'queryStart'  => $startDate,
//             'queryEnd'    => $endDate,
//             'periodLabel' => $periodLabel,
//         ];
//     }

//     // Hitung saldo akun & laba bersih dalam 1 query SQL (hanya untuk profit-loss & balance-sheet)
//     // private function buildAccountSummary(?string $startDate, ?string $endDate, string $reportType): array
//     // {
//     //     $endNextDay = $endDate ? Carbon::parse($endDate)->addDay()->toDateString() : null;

//     //     $query = DB::table('journal_entries')
//     //         ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//     //         ->join('accounts', 'journal_entries.account_code', '=', 'accounts.code')
//     //         ->where('accounts.is_header', false);

//     //     if ($this->supportsExcludeReportColumn()) {
//     //         $query->where('accounts.exclude_from_report', false);
//     //     }

//     //     if ($reportType === 'profit-loss') {
//     //         $query->where(function ($q) {
//     //             $q->where('accounts.code', 'LIKE', '5%')
//     //                 ->orWhere('accounts.code', 'LIKE', '6%')
//     //                 ->orWhere('accounts.code', 'LIKE', '7%');
//     //         });
//     //     }

//     //     // Neraca bersifat kumulatif s/d tanggal akhir; Laba Rugi sesuai rentang periode
//     //     if ($reportType === 'balance-sheet') {
//     //         if ($endNextDay) {
//     //             $query->where('journals.date', '<', $endNextDay);
//     //         }
//     //     } elseif ($startDate && $endNextDay) {
//     //         $query->where('journals.date', '>=', $startDate)
//     //             ->where('journals.date', '<', $endNextDay);
//     //     }

//     //     $rows = $query->select(
//     //         'accounts.code',
//     //         'accounts.name',
//     //         DB::raw('COALESCE(SUM(journal_entries.debit), 0) as total_debit'),
//     //         DB::raw('COALESCE(SUM(journal_entries.credit), 0) as total_credit')
//     //     )
//     //         ->groupBy('accounts.code', 'accounts.name')
//     //         ->orderBy('accounts.code', 'asc')
//     //         ->get();

//     //     $reportData = [];
//     //     $netProfit  = 0.0;

//     //     foreach ($rows as $row) {
//     //         $code        = $row->code;
//     //         $totalDebit  = (float) $row->total_debit;
//     //         $totalCredit = (float) $row->total_credit;
//     //         $balance     = 0.0;
//     //         $accType     = '';

//     //         if (str_starts_with($code, '1') || str_starts_with($code, '2')) {
//     //             $accType = 'Harta';
//     //             $balance = str_starts_with($code, '21')
//     //                 ? ($totalCredit - $totalDebit)
//     //                 : ($totalDebit - $totalCredit);
//     //         } elseif (str_starts_with($code, '3')) {
//     //             $accType = 'Kewajiban';
//     //             $balance = $totalCredit - $totalDebit;
//     //         } elseif (str_starts_with($code, '4') || str_starts_with($code, '8')) {
//     //             $accType = 'Modal';
//     //             $balance = $totalCredit - $totalDebit;
//     //         } elseif (str_starts_with($code, '5')) {
//     //             $accType    = 'Pendapatan';
//     //             $balance    = $totalCredit - $totalDebit;
//     //             $netProfit += $balance;
//     //         } elseif (str_starts_with($code, '6')) {
//     //             $accType    = 'HPP';
//     //             $balance    = $totalDebit - $totalCredit;
//     //             $netProfit -= $balance;
//     //         } elseif (str_starts_with($code, '7')) {
//     //             $accType    = 'Beban';
//     //             $balance    = $totalDebit - $totalCredit;
//     //             $netProfit -= $balance;
//     //         }

//     //         if ($balance != 0.0) {
//     //             $reportData[] = [
//     //                 'code'    => $code,
//     //                 'name'    => $row->name,
//     //                 'type'    => $accType,
//     //                 'balance' => $balance,
//     //             ];
//     //         }
//     //     }

//     //     return compact('reportData', 'netProfit');
//     // }

//     private function resolveAccountType(string $code): string
//     {
//         if (str_starts_with($code, '1') || str_starts_with($code, '2')) {
//             return 'Harta';
//         }
//         if (str_starts_with($code, '3')) {
//             return 'Kewajiban';
//         }
//         if (str_starts_with($code, '4') || str_starts_with($code, '8')) {
//             return 'Modal';
//         }
//         if (str_starts_with($code, '5')) {
//             return 'Pendapatan';
//         }
//         if (str_starts_with($code, '6')) {
//             return 'HPP';
//         }
//         if (str_starts_with($code, '7')) {
//             return 'Beban';
//         }

//         return '';
//     }

//     // Hitung saldo akun detail + subtotal akun induk (header) secara hierarkis
//     private function buildAccountSummary(?string $startDate, ?string $endDate, string $reportType): array
//     {
//         $endNextDay = $endDate ? Carbon::parse($endDate)->addDay()->toDateString() : null;

//         $query = DB::table('journal_entries')
//             ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//             ->join('accounts', 'journal_entries.account_code', '=', 'accounts.code')
//             ->where('accounts.is_header', false);

//         if ($this->supportsExcludeReportColumn()) {
//             $query->where('accounts.exclude_from_report', false);
//         }

//         if ($reportType === 'profit-loss') {
//             $query->where(function ($q) {
//                 $q->where('accounts.code', 'LIKE', '5%')
//                     ->orWhere('accounts.code', 'LIKE', '6%')
//                     ->orWhere('accounts.code', 'LIKE', '7%');
//             });
//         }

//         // Neraca bersifat kumulatif s/d tanggal akhir; Laba Rugi sesuai rentang periode
//         if ($reportType === 'balance-sheet') {
//             if ($endNextDay) {
//                 $query->where('journals.date', '<', $endNextDay);
//             }
//         } elseif ($startDate && $endNextDay) {
//             $query->where('journals.date', '>=', $startDate)
//                 ->where('journals.date', '<', $endNextDay);
//         }

//         $rows = $query->select(
//             'accounts.code',
//             'accounts.name',
//             DB::raw('COALESCE(SUM(journal_entries.debit), 0) as total_debit'),
//             DB::raw('COALESCE(SUM(journal_entries.credit), 0) as total_credit')
//         )
//             ->groupBy('accounts.code', 'accounts.name')
//             ->orderBy('accounts.code', 'asc')
//             ->get();

//         $detailByCode = [];
//         $netProfit    = 0.0;

//         foreach ($rows as $row) {
//             $code        = (string) $row->code;
//             $accType     = $this->resolveAccountType($code);
//             $totalDebit  = (float) $row->total_debit;
//             $totalCredit = (float) $row->total_credit;
//             $balance     = 0.0;

//             if ($accType === 'Harta') {
//                 $balance = str_starts_with($code, '21')
//                     ? ($totalCredit - $totalDebit)
//                     : ($totalDebit - $totalCredit);
//             } elseif ($accType === 'Kewajiban' || $accType === 'Modal') {
//                 $balance = $totalCredit - $totalDebit;
//             } elseif ($accType === 'Pendapatan') {
//                 $balance    = $totalCredit - $totalDebit;
//                 $netProfit += $balance;
//             } elseif ($accType === 'HPP' || $accType === 'Beban') {
//                 $balance    = $totalDebit - $totalCredit;
//                 $netProfit -= $balance;
//             }

//             if ($accType !== '' && $balance != 0.0) {
//                 $detailByCode[$code] = [
//                     'code'    => $code,
//                     'name'    => (string) $row->name,
//                     'type'    => $accType,
//                     'balance' => $balance,
//                 ];
//             }
//         }

//         // Tarik struktur CoA (header + detail) agar setiap anak akun dipetakan ke akun induknya
//         $coaQuery = DB::table('accounts')
//             ->orderBy('code', 'asc')
//             ->select(['code', 'name', 'is_header', 'level']);

//         if ($reportType === 'profit-loss') {
//             $coaQuery->where(function ($q) {
//                 $q->where('code', 'LIKE', '5%')
//                     ->orWhere('code', 'LIKE', '6%')
//                     ->orWhere('code', 'LIKE', '7%');
//             });
//         }

//         $allAccounts          = $coaQuery->get();
//         $headerStackByType    = [];
//         $headerMeta           = [];
//         $headerTotals         = [];
//         $headerHasActiveChild = [];
//         $ancestorsByDetail    = [];

//         foreach ($allAccounts as $acc) {
//             $code    = (string) $acc->code;
//             $accType = $this->resolveAccountType($code);
//             if ($accType === '') {
//                 continue;
//             }

//             $level    = (int) ($acc->level ?? 0);
//             $isHeader = (bool) $acc->is_header;

//             if (!isset($headerStackByType[$accType])) {
//                 $headerStackByType[$accType] = [];
//             }

//             if ($isHeader) {
//                 while (
//                     !empty($headerStackByType[$accType]) &&
//                     end($headerStackByType[$accType])['level'] >= $level
//                 ) {
//                     array_pop($headerStackByType[$accType]);
//                 }

//                 $parentCodes = array_column($headerStackByType[$accType], 'code');
//                 $entry       = [
//                     'code'        => $code,
//                     'name'        => (string) $acc->name,
//                     'type'        => $accType,
//                     'level'       => $level,
//                     'parentCodes' => $parentCodes,
//                 ];

//                 $headerStackByType[$accType][] = $entry;
//                 $headerMeta[$code]             = $entry;
//                 continue;
//             }

//             if (!isset($detailByCode[$code])) {
//                 continue;
//             }

//             $stack            = $headerStackByType[$accType];
//             $matchedAncestors = [];

//             // 1. Utamakan akun induk pada stack yang level-nya lebih kecil dari akun anak
//             foreach ($stack as $h) {
//                 if ($h['level'] < $level) {
//                     $matchedAncestors[] = $h['code'];
//                 }
//             }

//             // 2. Fallback jika level belum diatur (mis. header & anak sama-sama level 0)
//             if (empty($matchedAncestors) && !empty($stack)) {
//                 foreach ($stack as $h) {
//                     if (str_starts_with($code, $h['code'])) {
//                         $matchedAncestors[] = $h['code'];
//                     }
//                 }
//                 if (empty($matchedAncestors)) {
//                     $topHeader = end($stack);
//                     if ($topHeader && $topHeader['level'] <= $level) {
//                         $matchedAncestors[] = $topHeader['code'];
//                     }
//                 }
//             }

//             $ancestorsByDetail[$code] = $matchedAncestors;
//             $detailBalance            = (float) $detailByCode[$code]['balance'];

//             foreach ($matchedAncestors as $hCode) {
//                 $headerHasActiveChild[$hCode] = true;
//                 $headerTotals[$hCode]         = ($headerTotals[$hCode] ?? 0.0) + $detailBalance;
//             }
//         }

//         // Susun output sesuai urutan kode CoA (hanya tampilkan akun induk yang memiliki anak aktif)
//         $reportData = [];
//         $emitted    = [];

//         foreach ($allAccounts as $acc) {
//             $code     = (string) $acc->code;
//             $isHeader = (bool) $acc->is_header;

//             if ($isHeader) {
//                 if (empty($headerHasActiveChild[$code])) {
//                     continue;
//                 }
//                 $meta         = $headerMeta[$code];
//                 $reportData[] = [
//                     'code'        => $code,
//                     'name'        => $meta['name'],
//                     'type'        => $meta['type'],
//                     'balance'     => (float) ($headerTotals[$code] ?? 0.0),
//                     'isHeader'    => true,
//                     'level'       => $meta['level'],
//                     'parentCodes' => $meta['parentCodes'],
//                 ];
//                 $emitted[$code] = true;
//             } elseif (isset($detailByCode[$code])) {
//                 $d            = $detailByCode[$code];
//                 $reportData[] = [
//                     'code'        => $code,
//                     'name'        => $d['name'],
//                     'type'        => $d['type'],
//                     'balance'     => $d['balance'],
//                     'isHeader'    => false,
//                     'level'       => (int) ($acc->level ?? 0),
//                     'parentCodes' => $ancestorsByDetail[$code] ?? [],
//                 ];
//                 $emitted[$code] = true;
//             }
//         }

//         foreach ($detailByCode as $code => $d) {
//             if (!isset($emitted[$code])) {
//                 $reportData[] = [
//                     'code'        => $code,
//                     'name'        => $d['name'],
//                     'type'        => $d['type'],
//                     'balance'     => $d['balance'],
//                     'isHeader'    => false,
//                     'level'       => 0,
//                     'parentCodes' => [],
//                 ];
//             }
//         }

//         return compact('reportData', 'netProfit');
//     }

//     // Hitung Laporan Arus Kas (Direct Method) tanpa Eloquent hydration berat
//     private function buildCashFlowData(?string $startDate, ?string $endDate): array
//     {
//         $cashFlowData = [
//             'operating_in'  => 0.0,
//             'operating_out' => 0.0,
//             'investing_in'  => 0.0,
//             'investing_out' => 0.0,
//             'financing_in'  => 0.0,
//             'financing_out' => 0.0,
//         ];

//         $excludedCodes = $this->getExcludedAccountsInfo()['codes'];

//         $bankCodes = DB::table('accounts')
//             ->where(function ($q) {
//                 $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//             })
//             ->when($this->supportsExcludeReportColumn(), function ($q) {
//                 $q->where('exclude_from_report', false);
//             })
//             ->pluck('code')
//             ->all();

//         if (empty($bankCodes)) {
//             return $cashFlowData;
//         }

//         $endNextDay  = $endDate ? Carbon::parse($endDate)->addDay()->toDateString() : null;
//         $bankEntries = DB::table('journal_entries')
//             ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//             ->whereIn('journal_entries.account_code', $bankCodes)
//             ->when($startDate && $endNextDay, function ($q) use ($startDate, $endNextDay) {
//                 $q->where('journals.date', '>=', $startDate)
//                     ->where('journals.date', '<', $endNextDay);
//             })
//             ->get([
//                 'journal_entries.journal_id',
//                 'journal_entries.debit',
//                 'journal_entries.credit',
//             ]);

//         if ($bankEntries->isEmpty()) {
//             return $cashFlowData;
//         }

//         $journalIds = $bankEntries->pluck('journal_id')->unique()->all();

//         // 1 query untuk akun lawan (non-bank) pertama pada tiap journal_id
//         $lawanRows = DB::table('journal_entries')
//             ->whereIn('journal_id', $journalIds)
//             ->whereNotIn('account_code', $bankCodes)
//             ->orderBy('id', 'asc')
//             ->get(['journal_id', 'account_code']);

//         $lawanByJournal = [];
//         foreach ($lawanRows as $row) {
//             if (!isset($lawanByJournal[$row->journal_id])) {
//                 $lawanByJournal[$row->journal_id] = $row->account_code;
//             }
//         }

//         foreach ($bankEntries as $bankEntry) {
//             $lawanCode = $lawanByJournal[$bankEntry->journal_id] ?? null;
//             if (!$lawanCode || in_array($lawanCode, $excludedCodes, true)) {
//                 continue;
//             }

//             $isCashIn = (float) $bankEntry->debit > 0;
//             $amount   = $isCashIn ? (float) $bankEntry->debit : (float) $bankEntry->credit;

//             if (str_starts_with($lawanCode, '20')) {
//                 if ($isCashIn) {
//                     $cashFlowData['investing_in'] += $amount;
//                 } else {
//                     $cashFlowData['investing_out'] += $amount;
//                 }
//                 // } elseif (
//                 //     str_starts_with($lawanCode, '4') ||
//                 //     (str_starts_with($lawanCode, '3') && !str_starts_with($lawanCode, '31'))
//                 // ) {
//                 //     if ($isCashIn) {
//                 //         $cashFlowData['financing_in'] += $amount;
//                 //     } else {
//                 //         $cashFlowData['financing_out'] += $amount;
//                 //     }
//             } elseif (
//                 str_starts_with($lawanCode, '4') ||
//                 str_starts_with($lawanCode, '8') ||
//                 (str_starts_with($lawanCode, '3') && !str_starts_with($lawanCode, '31'))
//             ) {
//                 if ($isCashIn) {
//                     $cashFlowData['financing_in'] += $amount;
//                 } else {
//                     $cashFlowData['financing_out'] += $amount;
//                 }
//             } else {
//                 if ($isCashIn) {
//                     $cashFlowData['operating_in'] += $amount;
//                 } else {
//                     $cashFlowData['operating_out'] += $amount;
//                 }
//             }
//         }

//         return $cashFlowData;
//     }

//     // Helper gabungan yang hanya menghitung bagian yang dibutuhkan reportType
//     private function buildFinancialData(?string $startDate, ?string $endDate, string $reportType): array
//     {
//         $reportData   = [];
//         $netProfit    = 0.0;
//         $cashFlowData = [
//             'operating_in'  => 0.0,
//             'operating_out' => 0.0,
//             'investing_in'  => 0.0,
//             'investing_out' => 0.0,
//             'financing_in'  => 0.0,
//             'financing_out' => 0.0,
//         ];

//         if ($reportType === 'cash-flow') {
//             $cashFlowData = $this->buildCashFlowData($startDate, $endDate);
//         } else {
//             $summary    = $this->buildAccountSummary($startDate, $endDate, $reportType);
//             $reportData = $summary['reportData'];
//             $netProfit  = $summary['netProfit'];
//         }

//         return compact('reportData', 'netProfit', 'cashFlowData');
//     }

//     // GET /api/web/reports?type=profit-loss|balance-sheet|cash-flow&period=...
//     public function index(Request $request): JsonResponse
//     {
//         $reportType = (string) $request->query('type', 'profit-loss');
//         $filter     = $this->resolvePeriod($request);

//         $cacheSuffix = md5(implode('|', [
//             $reportType,
//             $filter['period'],
//             $filter['queryStart'] ?? '',
//             $filter['queryEnd'] ?? '',
//         ]));
//         $key = $this->cacheKey("index_{$cacheSuffix}");

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($reportType, $filter) {
//             $excluded         = $this->getExcludedAccountsInfo();
//             $excludedCodes    = $excluded['codes'];
//             $data             = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);
//             $detailPendapatan = [];
//             $detailHPP        = [];

//             // Detail modal Pendapatan & HPP hanya ditarik saat tab Laba Rugi aktif (1 query gabungan)
//             if ($reportType === 'profit-loss') {
//                 $endNextDay = $filter['queryEnd']
//                     ? Carbon::parse($filter['queryEnd'])->addDay()->toDateString()
//                     : null;

//                 $detailRows = DB::table('journal_entries')
//                     ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                     ->where(function ($q) {
//                         $q->where('journal_entries.account_code', 'LIKE', '5%')
//                             ->orWhere('journal_entries.account_code', 'LIKE', '6%');
//                     })
//                     ->when($filter['queryStart'] && $endNextDay, function ($q) use ($filter, $endNextDay) {
//                         $q->where('journals.date', '>=', $filter['queryStart'])
//                             ->where('journals.date', '<', $endNextDay);
//                     })
//                     ->when(!empty($excludedCodes), function ($q) use ($excludedCodes) {
//                         $q->whereNotIn('journal_entries.account_code', $excludedCodes);
//                     })
//                     ->orderByDesc('journals.date')
//                     ->orderByDesc('journal_entries.id')
//                     ->get([
//                         'journal_entries.id',
//                         'journal_entries.account_code',
//                         'journal_entries.debit',
//                         'journal_entries.credit',
//                         'journals.date as journal_date',
//                         'journals.description as journal_description',
//                         'journals.reference_no as journal_reference_no',
//                     ]);

//                 foreach ($detailRows as $entry) {
//                     $formatted = [
//                         'id'           => (int) $entry->id,
//                         'account_code' => $entry->account_code,
//                         'debit'        => (float) $entry->debit,
//                         'credit'       => (float) $entry->credit,
//                         'journal'      => [
//                             'date'         => $entry->journal_date,
//                             'description'  => $entry->journal_description,
//                             'reference_no' => $entry->journal_reference_no,
//                         ],
//                     ];

//                     if (str_starts_with($entry->account_code, '5')) {
//                         $detailPendapatan[] = $formatted;
//                     } else {
//                         $detailHPP[] = $formatted;
//                     }
//                 }
//             }

//             $balanceSheetPeriodLabel = ($reportType === 'balance-sheet' && $filter['queryEnd'])
//                 ? 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y')
//                 : $filter['periodLabel'];

//             return [
//                 'reportType'       => $reportType,
//                 'reportData'       => $data['reportData'],
//                 'netProfit'        => $data['netProfit'],
//                 'cashFlowData'     => $data['cashFlowData'],
//                 'detailPendapatan' => $detailPendapatan,
//                 'detailHPP'        => $detailHPP,
//                 'filter'           => array_merge($filter, [
//                     'displayLabel' => $balanceSheetPeriodLabel,
//                 ]),
//                 'excludedAccounts' => $excluded['items'],
//             ];
//         });

//         $payload['canManageExcluded'] = CompanySetting::canAction('U', 'Akun CoA');

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/reports/export?type=profit-loss&format=excel|json&period=...
//     public function export(Request $request)
//     {
//         $excludedAccounts = $this->getExcludedAccountsInfo()['items'];

//         Carbon::setLocale('id');

//         $reportType = (string) $request->query('type', 'profit-loss');
//         $format     = (string) $request->query('format', 'json');
//         $filter     = $this->resolvePeriod($request);

//         $data             = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);
//         $reportCollection = collect($data['reportData']);

//         $revenues    = $reportCollection->where('type', 'Pendapatan')->values();
//         $cogs        = $reportCollection->where('type', 'HPP')->values();
//         $expenses    = $reportCollection->where('type', 'Beban')->values();
//         $assets      = $reportCollection->where('type', 'Harta')->values();
//         $liabilities = $reportCollection->where('type', 'Kewajiban')->values();
//         $equities    = $reportCollection->where('type', 'Modal')->values();

//         // $totalRevenues        = (float) $revenues->sum('balance');
//         // $totalCogs            = (float) $cogs->sum('balance');
//         // $totalExpenses        = (float) $expenses->sum('balance');
//         // $grossProfit          = $totalRevenues - $totalCogs;
//         // $netProfit            = (float) $data['netProfit'];
//         // $totalAssets          = (float) $assets->sum('balance');
//         // $totalLiabilities     = (float) $liabilities->sum('balance');
//         // $totalEquities        = (float) $equities->sum('balance');
//         // $liabilitiesAndEquity = $totalLiabilities + $totalEquities + $netProfit;

//         $totalRevenues        = (float) $revenues->where('isHeader', false)->sum('balance');
//         $totalCogs            = (float) $cogs->where('isHeader', false)->sum('balance');
//         $totalExpenses        = (float) $expenses->where('isHeader', false)->sum('balance');
//         $grossProfit          = $totalRevenues - $totalCogs;
//         $netProfit            = (float) $data['netProfit'];
//         $totalAssets          = (float) $assets->where('isHeader', false)->sum('balance');
//         $totalLiabilities     = (float) $liabilities->where('isHeader', false)->sum('balance');
//         $totalEquities        = (float) $equities->where('isHeader', false)->sum('balance');
//         $liabilitiesAndEquity = $totalLiabilities + $totalEquities + $netProfit;

//         $cashFlowData    = $data['cashFlowData'];
//         $netOperating    = $cashFlowData['operating_in'] - $cashFlowData['operating_out'];
//         $netInvesting    = $cashFlowData['investing_in'] - $cashFlowData['investing_out'];
//         $netFinancing    = $cashFlowData['financing_in'] - $cashFlowData['financing_out'];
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
//         $filePrefix  = $filePrefixes[$reportType] ?? 'Laporan_Keuangan';
//         $printDate   = Carbon::now()->translatedFormat('d F Y H:i');

//         $periodLabel = $filter['periodLabel'];
//         if ($reportType === 'balance-sheet' && $filter['queryEnd']) {
//             $periodLabel = 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y');
//         }

//         // 1. EKSPOR EXCEL (.xls)
//         if ($format === 'excel') {
//             $suffix   = $filter['queryEnd'] ? $filter['queryEnd'] : Carbon::now()->format('Ymd');
//             $filename = "{$filePrefix}_{$suffix}.xls";
//             $headers  = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename={$filename}",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $fmt = fn($val) => $val < 0
//                 ? '(Rp ' . number_format(abs($val), 0, ',', '.') . ')'
//                 : 'Rp ' . number_format($val, 0, ',', '.');

//             $renderExcelRows = function ($list) use ($fmt) {
//                 $minLevel = $list->min('level') ?? 0;
//                 foreach ($list as $a) {
//                     $isHeader    = !empty($a['isHeader']);
//                     $level       = (int) ($a['level'] ?? $minLevel);
//                     $parentCount = count($a['parentCodes'] ?? []);
//                     $relLevel    = max(0, $level - $minLevel);
//                     $indentLevel = $isHeader ? $relLevel : max($relLevel, $parentCount);
//                     $indent      = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $indentLevel);
//                     $rowStyle    = $isHeader
//                         ? 'background-color:#f8fafc; font-weight:bold; color:#0f172a;'
//                         : '';

//                     echo '<tr style="' . $rowStyle . '">';
//                     echo '<td style="padding:6px; text-align:center;">' . e($a['code']) . '</td>';
//                     echo '<td style="padding:6px;">' . $indent . e($a['name']) . '</td>';
//                     echo '<td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td>';
//                     echo '</tr>';
//                 }
//             };

//             $callback = function () use (
//                 $renderExcelRows,
//                 $reportType,
//                 $reportTitle,
//                 $periodLabel,
//                 $printDate,
//                 $fmt,
//                 $excludedAccounts,
//                 $revenues,
//                 $cogs,
//                 $expenses,
//                 $totalRevenues,
//                 $totalCogs,
//                 $totalExpenses,
//                 $grossProfit,
//                 $netProfit,
//                 $assets,
//                 $liabilities,
//                 $equities,
//                 $totalAssets,
//                 $totalLiabilities,
//                 $totalEquities,
//                 $liabilitiesAndEquity,
//                 $cashFlowData,
//                 $netOperating,
//                 $netInvesting,
//                 $netFinancing,
//                 $netCashIncrease,
//             ) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="3" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="3" style="font-size:13px; font-weight:bold; text-align:center;">' . e($reportTitle) . '</th></tr>';
//                 echo '<tr><td colspan="3" style="font-size:11px; font-weight:bold; text-align:center;">' . e($periodLabel) . '</td></tr>';
//                 echo '<tr><td colspan="3" style="font-size:10px; text-align:center;">Dicetak pada: ' . e($printDate) . '</td></tr>';
//                 if (!empty($excludedAccounts)) {
//                     $ignoredStr = implode(', ', array_map(fn($a) => "[{$a['code']}] {$a['name']}", $excludedAccounts));
//                     echo '<tr><td colspan="3" style="font-size:10px; text-align:center; color:#b45309;">Akun diabaikan: ' . e($ignoredStr) . '</td></tr>';
//                 }
//                 echo '<tr><td colspan="3"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color:#e2e8f0;"><tr><th style="padding:8px; width:100px;">Kode</th><th style="padding:8px; width:360px;">Keterangan / Akun</th><th style="padding:8px; width:180px;">Jumlah</th></tr></thead><tbody>';

//                 if ($reportType === 'profit-loss') {
//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">PENDAPATAN</td></tr>';
//                     // foreach ($revenues as $a) {
//                     //     echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     // }
//                     $renderExcelRows($revenues);
//                     echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Total Pendapatan</td><td style="padding:8px; text-align:right;">' . $fmt($totalRevenues) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">HARGA POKOK PENJUALAN (HPP)</td></tr>';
//                     // foreach ($cogs as $a) {
//                     //     echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     // }
//                     $renderExcelRows($cogs);
//                     echo '<tr style="font-weight:bold; background-color:#fff7ed;"><td colspan="2" style="padding:8px;">Total HPP</td><td style="padding:8px; text-align:right;">' . $fmt($totalCogs) . '</td></tr>';
//                     echo '<tr style="font-weight:bold; background-color:#e2e8f0;"><td colspan="2" style="padding:8px;">LABA KOTOR</td><td style="padding:8px; text-align:right;">' . $fmt($grossProfit) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">BEBAN</td></tr>';
//                     // foreach ($expenses as $a) {
//                     //     echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     // }
//                     $renderExcelRows($expenses);
//                     echo '<tr style="font-weight:bold; background-color:#fef2f2;"><td colspan="2" style="padding:8px;">Total Beban</td><td style="padding:8px; text-align:right;">' . $fmt($totalExpenses) . '</td></tr>';
//                     echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:10px;">LABA (RUGI) BERSIH</td><td style="padding:10px; text-align:right;">' . $fmt($netProfit) . '</td></tr>';
//                 } elseif ($reportType === 'balance-sheet') {
//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">AKTIVA (HARTA)</td></tr>';
//                     // foreach ($assets as $a) {
//                     //     echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     // }
//                     $renderExcelRows($assets);
//                     echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:8px;">TOTAL AKTIVA</td><td style="padding:8px; text-align:right;">' . $fmt($totalAssets) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">KEWAJIBAN (UTANG)</td></tr>';
//                     // foreach ($liabilities as $a) {
//                     //     echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     // }
//                     $renderExcelRows($liabilities);
//                     echo '<tr style="font-weight:bold;"><td colspan="2" style="padding:8px;">Total Kewajiban</td><td style="padding:8px; text-align:right;">' . $fmt($totalLiabilities) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">MODAL EKUITAS</td></tr>';
//                     // foreach ($equities as $a) {
//                     //     echo '<tr><td style="padding:6px; text-align:center;">' . e($a['code']) . '</td><td style="padding:6px;">' . e($a['name']) . '</td><td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td></tr>';
//                     // }
//                     $renderExcelRows($equities);
//                     echo '<tr><td style="padding:6px; text-align:center;">-</td><td style="padding:6px; font-weight:bold;">Laba Berjalan</td><td style="padding:6px; text-align:right; font-weight:bold;">' . $fmt($netProfit) . '</td></tr>';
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

//         // 2. JSON UNTUK PRINT PREVIEW A4 PORTRAIT DI REACT
//         return response()->json([
//             'status' => 'success',
//             'data'   => compact(
//                 'reportType',
//                 'reportTitle',
//                 'periodLabel',
//                 'printDate',
//                 'revenues',
//                 'cogs',
//                 'expenses',
//                 'totalRevenues',
//                 'totalCogs',
//                 'totalExpenses',
//                 'grossProfit',
//                 'netProfit',
//                 'assets',
//                 'liabilities',
//                 'equities',
//                 'totalAssets',
//                 'totalLiabilities',
//                 'totalEquities',
//                 'liabilitiesAndEquity',
//                 'cashFlowData',
//                 'netOperating',
//                 'netInvesting',
//                 'netFinancing',
//                 'netCashIncrease',
//                 'excludedAccounts'
//             ),
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\CompanySetting;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Schema;

// class ReportController extends Controller
// {
//     // Kunci cache otomatis berubah setiap ada mutasi di modul keuangan mana pun
//     private function cacheKey(string $suffix): string
//     {
//         $sig = implode('_', [
//             (int) Cache::get('api_web_journals_ver', 1),
//             (int) Cache::get('api_web_sales_ver', 1),
//             (int) Cache::get('api_web_purchases_ver', 1),
//             (int) Cache::get('api_web_expenses_ver', 1),
//             (int) Cache::get('api_web_fixed_assets_ver', 1),
//             (int) Cache::get('api_web_inventory_ver', 1),
//             (int) Cache::get('api_web_accounts_ver', 1),
//         ]);

//         return "api_web_reports_v4_{$sig}_{$suffix}";
//     }

//     private ?bool $hasExcludeReportColumn = null;

//     private function supportsExcludeReportColumn(): bool
//     {
//         if ($this->hasExcludeReportColumn === null) {
//             $this->hasExcludeReportColumn = Schema::hasColumn('accounts', 'exclude_from_report');
//         }

//         return $this->hasExcludeReportColumn;
//     }

//     /**
//      * Daftar akun detail yang ditandai "Abaikan di Laporan" oleh pengguna.
//      */
//     private function getExcludedAccountsInfo(): array
//     {
//         if (!$this->supportsExcludeReportColumn()) {
//             return ['codes' => [], 'items' => []];
//         }

//         $rows = DB::table('accounts')
//             ->where('is_header', false)
//             ->where('exclude_from_report', true)
//             ->orderBy('code', 'asc')
//             ->get(['code', 'name']);

//         return [
//             'codes' => $rows->pluck('code')->all(),
//             'items' => $rows->map(fn($r) => [
//                 'code' => $r->code,
//                 'name' => $r->name,
//             ])->values()->all(),
//         ];
//     }

//     // Helper untuk menerjemahkan filter (Semua / Harian / Bulanan / Tahunan / Rentang)
//     private function resolvePeriod(Request $request): array
//     {
//         Carbon::setLocale('id');

//         $period      = (string) $request->query('period', 'all'); // all | daily | monthly | yearly | custom
//         $date        = (string) $request->query('date', Carbon::today()->toDateString());
//         $month       = (string) $request->query('month', Carbon::today()->format('Y-m'));
//         $year        = (string) $request->query('year', Carbon::today()->format('Y'));
//         $customStart = (string) $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
//         $customEnd   = (string) $request->query('end_date', Carbon::today()->toDateString());

//         $startDate   = null;
//         $endDate     = null;
//         $periodLabel = 'Semua Periode';

//         if ($period === 'daily' && $date !== '') {
//             $d           = Carbon::parse($date);
//             $startDate   = $d->toDateString();
//             $endDate     = $d->toDateString();
//             $periodLabel = 'Harian: ' . $d->translatedFormat('d F Y');
//         } elseif ($period === 'monthly' && $month !== '') {
//             $m           = Carbon::createFromFormat('Y-m', $month);
//             $startDate   = $m->copy()->startOfMonth()->toDateString();
//             $endDate     = $m->copy()->endOfMonth()->toDateString();
//             $periodLabel = 'Bulanan: ' . $m->translatedFormat('F Y');
//         } elseif ($period === 'yearly' && $year !== '') {
//             $y           = (int) $year;
//             $startDate   = Carbon::create($y, 1, 1)->toDateString();
//             $endDate     = Carbon::create($y, 12, 31)->toDateString();
//             $periodLabel = 'Tahunan: Tahun ' . $y;
//         } elseif ($period === 'custom' && $customStart !== '' && $customEnd !== '') {
//             $s = Carbon::parse($customStart);
//             $e = Carbon::parse($customEnd);
//             if ($s->gt($e)) {
//                 [$s, $e] = [$e, $s];
//             }
//             $startDate   = $s->toDateString();
//             $endDate     = $e->toDateString();
//             $periodLabel = 'Periode: ' . $s->translatedFormat('d M Y') . ' s/d ' . $e->translatedFormat('d M Y');
//         }

//         return [
//             'period'      => $period,
//             'date'        => $date,
//             'month'       => $month,
//             'year'        => $year,
//             'start_date'  => $customStart,
//             'end_date'    => $customEnd,
//             'queryStart'  => $startDate,
//             'queryEnd'    => $endDate,
//             'periodLabel' => $periodLabel,
//         ];
//     }

//     /**
//      * Pemetaan kode CoA ke kategori laporan keuangan sesuai tabel `accounts`:
//      * - 1*, 2*          -> Harta (Aktiva)
//      * - 3*              -> Kewajiban (Hutang)
//      * - 4*, 9*          -> Modal (Ekuitas & Saldo Awal)
//      * - 5*, 8*          -> Pendapatan (Penjualan & Pendapatan Lain-Lain)
//      * - 6, 60*          -> HPP (Harga Pokok Penjualan)
//      * - 62*..69*, 7*    -> Beban (Biaya Perjalanan/Sewa/Pemasaran/Pemeliharaan/Penyusutan & Beban Umum)
//      */
//     private function resolveAccountType(string $code): string
//     {
//         if (str_starts_with($code, '1') || str_starts_with($code, '2')) {
//             return 'Harta';
//         }
//         if (str_starts_with($code, '3')) {
//             return 'Kewajiban';
//         }
//         if (str_starts_with($code, '4') || str_starts_with($code, '9')) {
//             return 'Modal';
//         }
//         if (str_starts_with($code, '5') || str_starts_with($code, '8')) {
//             return 'Pendapatan';
//         }
//         if ($code === '6' || str_starts_with($code, '60')) {
//             return 'HPP';
//         }
//         if (str_starts_with($code, '6') || str_starts_with($code, '7')) {
//             return 'Beban';
//         }

//         return '';
//     }

//     /**
//      * Kelompok akar agar header lintas kelas (mis. 800 level 2 setelah 5 level 0,
//      * atau 620-660 level 2 sebelum 7 level 0) tidak saling menyerap ke induk kelas lain.
//      */
//     private function resolveRootGroup(string $code): string
//     {
//         $trimmed = trim($code);
//         if ($trimmed === '') {
//             return '';
//         }

//         $first = $trimmed[0];
//         if ($first === '1' || $first === '2') {
//             return 'AKTIVA';
//         }

//         return $first;
//     }

//     // Hitung saldo akun detail + subtotal akun induk (header) secara hierarkis
//     private function buildAccountSummary(?string $startDate, ?string $endDate, string $reportType): array
//     {
//         $endNextDay = $endDate ? Carbon::parse($endDate)->addDay()->toDateString() : null;

//         $query = DB::table('journal_entries')
//             ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//             ->join('accounts', 'journal_entries.account_code', '=', 'accounts.code')
//             ->where('accounts.is_header', false);

//         if ($this->supportsExcludeReportColumn()) {
//             $query->where('accounts.exclude_from_report', false);
//         }

//         if ($reportType === 'profit-loss') {
//             $query->where(function ($q) {
//                 $q->where('accounts.code', 'LIKE', '5%')
//                     ->orWhere('accounts.code', 'LIKE', '6%')
//                     ->orWhere('accounts.code', 'LIKE', '7%')
//                     ->orWhere('accounts.code', 'LIKE', '8%');
//             });
//         }

//         // Neraca bersifat kumulatif s/d tanggal akhir; Laba Rugi sesuai rentang periode
//         if ($reportType === 'balance-sheet') {
//             if ($endNextDay) {
//                 $query->where('journals.date', '<', $endNextDay);
//             }
//         } elseif ($startDate && $endNextDay) {
//             $query->where('journals.date', '>=', $startDate)
//                 ->where('journals.date', '<', $endNextDay);
//         }

//         $rows = $query->select(
//             'accounts.code',
//             'accounts.name',
//             DB::raw('COALESCE(SUM(journal_entries.debit), 0) as total_debit'),
//             DB::raw('COALESCE(SUM(journal_entries.credit), 0) as total_credit')
//         )
//             ->groupBy('accounts.code', 'accounts.name')
//             ->orderBy('accounts.code', 'asc')
//             ->get();

//         $detailByCode = [];
//         $netProfit    = 0.0;

//         foreach ($rows as $row) {
//             $code        = (string) $row->code;
//             $accType     = $this->resolveAccountType($code);
//             $totalDebit  = (float) $row->total_debit;
//             $totalCredit = (float) $row->total_credit;
//             $balance     = 0.0;

//             if ($accType === 'Harta') {
//                 // Kontra-aset (21x Akum. Penyusutan) bernilai negatif agar mengurangi Aktiva & Neraca seimbang
//                 $balance = $totalDebit - $totalCredit;
//             } elseif ($accType === 'Kewajiban' || $accType === 'Modal') {
//                 $balance = $totalCredit - $totalDebit;
//             } elseif ($accType === 'Pendapatan') {
//                 $balance    = $totalCredit - $totalDebit;
//                 $netProfit += $balance;
//             } elseif ($accType === 'HPP' || $accType === 'Beban') {
//                 $balance    = $totalDebit - $totalCredit;
//                 $netProfit -= $balance;
//             }

//             if ($accType !== '' && $balance != 0.0) {
//                 $detailByCode[$code] = [
//                     'code'    => $code,
//                     'name'    => (string) $row->name,
//                     'type'    => $accType,
//                     'balance' => $balance,
//                 ];
//             }
//         }

//         // Tarik struktur CoA (header + detail) agar setiap anak akun dipetakan ke akun induknya
//         $coaQuery = DB::table('accounts')
//             ->orderBy('code', 'asc')
//             ->select(['code', 'name', 'is_header', 'level']);

//         if ($reportType === 'profit-loss') {
//             $coaQuery->where(function ($q) {
//                 $q->where('code', 'LIKE', '5%')
//                     ->orWhere('code', 'LIKE', '6%')
//                     ->orWhere('code', 'LIKE', '7%')
//                     ->orWhere('code', 'LIKE', '8%');
//             });
//         }

//         $allAccounts          = $coaQuery->get();
//         $headerStackByType    = [];
//         $headerMeta           = [];
//         $headerTotals         = [];
//         $headerHasActiveChild = [];
//         $ancestorsByDetail    = [];

//         foreach ($allAccounts as $acc) {
//             $code    = (string) $acc->code;
//             $accType = $this->resolveAccountType($code);
//             if ($accType === '') {
//                 continue;
//             }

//             $level     = (int) ($acc->level ?? 0);
//             $isHeader  = (bool) $acc->is_header;
//             $rootGroup = $this->resolveRootGroup($code);

//             if (!isset($headerStackByType[$accType])) {
//                 $headerStackByType[$accType] = [];
//             }

//             if ($isHeader) {
//                 while (
//                     !empty($headerStackByType[$accType]) &&
//                     (
//                         end($headerStackByType[$accType])['level'] >= $level ||
//                         end($headerStackByType[$accType])['rootGroup'] !== $rootGroup
//                     )
//                 ) {
//                     array_pop($headerStackByType[$accType]);
//                 }

//                 $parentCodes = array_column($headerStackByType[$accType], 'code');
//                 $entry       = [
//                     'code'        => $code,
//                     'name'        => (string) $acc->name,
//                     'type'        => $accType,
//                     'level'       => $level,
//                     'depth'       => count($parentCodes),
//                     'rootGroup'   => $rootGroup,
//                     'parentCodes' => $parentCodes,
//                 ];

//                 $headerStackByType[$accType][] = $entry;
//                 $headerMeta[$code]             = $entry;
//                 continue;
//             }

//             if (!isset($detailByCode[$code])) {
//                 continue;
//             }

//             $stack            = $headerStackByType[$accType];
//             $matchedAncestors = [];

//             // 1. Utamakan akun induk pada stack dalam kelompok akar yang sama dengan level lebih kecil
//             foreach ($stack as $h) {
//                 if ($h['rootGroup'] === $rootGroup && $h['level'] < $level) {
//                     $matchedAncestors[] = $h['code'];
//                 }
//             }

//             // 2. Fallback jika level belum diatur (mis. header & anak sama-sama level 0)
//             if (empty($matchedAncestors) && !empty($stack)) {
//                 foreach ($stack as $h) {
//                     if ($h['rootGroup'] === $rootGroup && str_starts_with($code, $h['code'])) {
//                         $matchedAncestors[] = $h['code'];
//                     }
//                 }
//                 if (empty($matchedAncestors)) {
//                     $topHeader = end($stack);
//                     if ($topHeader && $topHeader['rootGroup'] === $rootGroup && $topHeader['level'] <= $level) {
//                         $matchedAncestors[] = $topHeader['code'];
//                     }
//                 }
//             }

//             $ancestorsByDetail[$code] = $matchedAncestors;
//             $detailBalance            = (float) $detailByCode[$code]['balance'];

//             foreach ($matchedAncestors as $hCode) {
//                 $headerHasActiveChild[$hCode] = true;
//                 $headerTotals[$hCode]         = ($headerTotals[$hCode] ?? 0.0) + $detailBalance;
//             }
//         }

//         // Susun output sesuai urutan kode CoA (hanya tampilkan akun induk yang memiliki anak aktif)
//         $reportData = [];
//         $emitted    = [];

//         foreach ($allAccounts as $acc) {
//             $code     = (string) $acc->code;
//             $isHeader = (bool) $acc->is_header;

//             if ($isHeader) {
//                 if (empty($headerHasActiveChild[$code])) {
//                     continue;
//                 }
//                 $meta         = $headerMeta[$code];
//                 $reportData[] = [
//                     'code'        => $code,
//                     'name'        => $meta['name'],
//                     'type'        => $meta['type'],
//                     'balance'     => (float) ($headerTotals[$code] ?? 0.0),
//                     'isHeader'    => true,
//                     'level'       => $meta['depth'],
//                     'parentCodes' => $meta['parentCodes'],
//                 ];
//                 $emitted[$code] = true;
//             } elseif (isset($detailByCode[$code])) {
//                 $d            = $detailByCode[$code];
//                 $parentCodes  = $ancestorsByDetail[$code] ?? [];
//                 $reportData[] = [
//                     'code'        => $code,
//                     'name'        => $d['name'],
//                     'type'        => $d['type'],
//                     'balance'     => $d['balance'],
//                     'isHeader'    => false,
//                     'level'       => count($parentCodes),
//                     'parentCodes' => $parentCodes,
//                 ];
//                 $emitted[$code] = true;
//             }
//         }

//         foreach ($detailByCode as $code => $d) {
//             if (!isset($emitted[$code])) {
//                 $reportData[] = [
//                     'code'        => $code,
//                     'name'        => $d['name'],
//                     'type'        => $d['type'],
//                     'balance'     => $d['balance'],
//                     'isHeader'    => false,
//                     'level'       => 0,
//                     'parentCodes' => [],
//                 ];
//             }
//         }

//         return compact('reportData', 'netProfit');
//     }

//     // Hitung Laporan Arus Kas (Direct Method) tanpa Eloquent hydration berat
//     private function buildCashFlowData(?string $startDate, ?string $endDate): array
//     {
//         $cashFlowData = [
//             'operating_in'  => 0.0,
//             'operating_out' => 0.0,
//             'investing_in'  => 0.0,
//             'investing_out' => 0.0,
//             'financing_in'  => 0.0,
//             'financing_out' => 0.0,
//         ];

//         $excludedCodes = $this->getExcludedAccountsInfo()['codes'];

//         $bankCodes = DB::table('accounts')
//             ->where('is_header', false)
//             ->where(function ($q) {
//                 $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//             })
//             ->when($this->supportsExcludeReportColumn(), function ($q) {
//                 $q->where('exclude_from_report', false);
//             })
//             ->pluck('code')
//             ->all();

//         if (empty($bankCodes)) {
//             return $cashFlowData;
//         }

//         $endNextDay  = $endDate ? Carbon::parse($endDate)->addDay()->toDateString() : null;
//         $bankEntries = DB::table('journal_entries')
//             ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//             ->whereIn('journal_entries.account_code', $bankCodes)
//             ->when($startDate && $endNextDay, function ($q) use ($startDate, $endNextDay) {
//                 $q->where('journals.date', '>=', $startDate)
//                     ->where('journals.date', '<', $endNextDay);
//             })
//             ->get([
//                 'journal_entries.journal_id',
//                 'journal_entries.debit',
//                 'journal_entries.credit',
//             ]);

//         if ($bankEntries->isEmpty()) {
//             return $cashFlowData;
//         }

//         $journalIds = $bankEntries->pluck('journal_id')->unique()->all();

//         // 1 query untuk akun lawan (non-bank) pertama pada tiap journal_id
//         $lawanRows = DB::table('journal_entries')
//             ->whereIn('journal_id', $journalIds)
//             ->whereNotIn('account_code', $bankCodes)
//             ->orderBy('id', 'asc')
//             ->get(['journal_id', 'account_code']);

//         $lawanByJournal = [];
//         foreach ($lawanRows as $row) {
//             if (!isset($lawanByJournal[$row->journal_id])) {
//                 $lawanByJournal[$row->journal_id] = $row->account_code;
//             }
//         }

//         foreach ($bankEntries as $bankEntry) {
//             $lawanCode = $lawanByJournal[$bankEntry->journal_id] ?? null;
//             if (!$lawanCode || in_array($lawanCode, $excludedCodes, true)) {
//                 continue;
//             }

//             $isCashIn = (float) $bankEntry->debit > 0;
//             $amount   = $isCashIn ? (float) $bankEntry->debit : (float) $bankEntry->credit;

//             if (
//                 str_starts_with($lawanCode, '20') ||
//                 str_starts_with($lawanCode, '25') ||
//                 str_starts_with($lawanCode, '26')
//             ) {
//                 // Aktivitas Investasi: Aktiva Tetap (20x), Aktiva Lain-Lain (25x), Aktiva Tak Berwujud (26x)
//                 if ($isCashIn) {
//                     $cashFlowData['investing_in'] += $amount;
//                 } else {
//                     $cashFlowData['investing_out'] += $amount;
//                 }
//             } elseif (
//                 str_starts_with($lawanCode, '4') ||
//                 str_starts_with($lawanCode, '9') ||
//                 str_starts_with($lawanCode, '30')
//             ) {
//                 // Aktivitas Pendanaan: Modal (4xx), Ekuitas (9xx), Hutang Bank & Leasing (30x)
//                 if ($isCashIn) {
//                     $cashFlowData['financing_in'] += $amount;
//                 } else {
//                     $cashFlowData['financing_out'] += $amount;
//                 }
//             } else {
//                 // Aktivitas Operasi: Piutang, Persediaan, Hutang Usaha (31x), Hutang Pajak (34x), Pendapatan (5xx/8xx), HPP & Beban (6xx/7xx)
//                 if ($isCashIn) {
//                     $cashFlowData['operating_in'] += $amount;
//                 } else {
//                     $cashFlowData['operating_out'] += $amount;
//                 }
//             }
//         }

//         return $cashFlowData;
//     }

//     // Helper gabungan yang hanya menghitung bagian yang dibutuhkan reportType
//     private function buildFinancialData(?string $startDate, ?string $endDate, string $reportType): array
//     {
//         $reportData   = [];
//         $netProfit    = 0.0;
//         $cashFlowData = [
//             'operating_in'  => 0.0,
//             'operating_out' => 0.0,
//             'investing_in'  => 0.0,
//             'investing_out' => 0.0,
//             'financing_in'  => 0.0,
//             'financing_out' => 0.0,
//         ];

//         if ($reportType === 'cash-flow') {
//             $cashFlowData = $this->buildCashFlowData($startDate, $endDate);
//         } else {
//             $summary    = $this->buildAccountSummary($startDate, $endDate, $reportType);
//             $reportData = $summary['reportData'];
//             $netProfit  = $summary['netProfit'];
//         }

//         return compact('reportData', 'netProfit', 'cashFlowData');
//     }

//     // GET /api/web/reports?type=profit-loss|balance-sheet|cash-flow&period=...
//     public function index(Request $request): JsonResponse
//     {
//         $reportType = (string) $request->query('type', 'profit-loss');
//         $filter     = $this->resolvePeriod($request);

//         $cacheSuffix = md5(implode('|', [
//             $reportType,
//             $filter['period'],
//             $filter['queryStart'] ?? '',
//             $filter['queryEnd'] ?? '',
//         ]));
//         $key = $this->cacheKey("index_{$cacheSuffix}");

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($reportType, $filter) {
//             $excluded         = $this->getExcludedAccountsInfo();
//             $excludedCodes    = $excluded['codes'];
//             $data             = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);
//             $detailPendapatan = [];
//             $detailHPP        = [];

//             // Detail modal Pendapatan (5xx & 8xx) & HPP (60x) hanya ditarik saat tab Laba Rugi aktif
//             if ($reportType === 'profit-loss') {
//                 $endNextDay = $filter['queryEnd']
//                     ? Carbon::parse($filter['queryEnd'])->addDay()->toDateString()
//                     : null;

//                 $detailRows = DB::table('journal_entries')
//                     ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                     ->where(function ($q) {
//                         $q->where('journal_entries.account_code', 'LIKE', '5%')
//                             ->orWhere('journal_entries.account_code', 'LIKE', '8%')
//                             ->orWhere('journal_entries.account_code', 'LIKE', '60%');
//                     })
//                     ->when($filter['queryStart'] && $endNextDay, function ($q) use ($filter, $endNextDay) {
//                         $q->where('journals.date', '>=', $filter['queryStart'])
//                             ->where('journals.date', '<', $endNextDay);
//                     })
//                     ->when(!empty($excludedCodes), function ($q) use ($excludedCodes) {
//                         $q->whereNotIn('journal_entries.account_code', $excludedCodes);
//                     })
//                     ->orderByDesc('journals.date')
//                     ->orderByDesc('journal_entries.id')
//                     ->get([
//                         'journal_entries.id',
//                         'journal_entries.account_code',
//                         'journal_entries.debit',
//                         'journal_entries.credit',
//                         'journals.date as journal_date',
//                         'journals.description as journal_description',
//                         'journals.reference_no as journal_reference_no',
//                     ]);

//                 foreach ($detailRows as $entry) {
//                     $formatted = [
//                         'id'           => (int) $entry->id,
//                         'account_code' => $entry->account_code,
//                         'debit'        => (float) $entry->debit,
//                         'credit'       => (float) $entry->credit,
//                         'journal'      => [
//                             'date'         => $entry->journal_date,
//                             'description'  => $entry->journal_description,
//                             'reference_no' => $entry->journal_reference_no,
//                         ],
//                     ];

//                     if (str_starts_with($entry->account_code, '5') || str_starts_with($entry->account_code, '8')) {
//                         $detailPendapatan[] = $formatted;
//                     } else {
//                         $detailHPP[] = $formatted;
//                     }
//                 }
//             }

//             $balanceSheetPeriodLabel = ($reportType === 'balance-sheet' && $filter['queryEnd'])
//                 ? 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y')
//                 : $filter['periodLabel'];

//             return [
//                 'reportType'       => $reportType,
//                 'reportData'       => $data['reportData'],
//                 'netProfit'        => $data['netProfit'],
//                 'cashFlowData'     => $data['cashFlowData'],
//                 'detailPendapatan' => $detailPendapatan,
//                 'detailHPP'        => $detailHPP,
//                 'filter'           => array_merge($filter, [
//                     'displayLabel' => $balanceSheetPeriodLabel,
//                 ]),
//                 'excludedAccounts' => $excluded['items'],
//             ];
//         });

//         $payload['canManageExcluded'] = CompanySetting::canAction('U', 'Akun CoA');

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/reports/export?type=profit-loss&format=excel|json&period=...
//     public function export(Request $request)
//     {
//         $excludedAccounts = $this->getExcludedAccountsInfo()['items'];

//         Carbon::setLocale('id');

//         $reportType = (string) $request->query('type', 'profit-loss');
//         $format     = (string) $request->query('format', 'json');
//         $filter     = $this->resolvePeriod($request);

//         $data             = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);
//         $reportCollection = collect($data['reportData']);

//         $revenues    = $reportCollection->where('type', 'Pendapatan')->values();
//         $cogs        = $reportCollection->where('type', 'HPP')->values();
//         $expenses    = $reportCollection->where('type', 'Beban')->values();
//         $assets      = $reportCollection->where('type', 'Harta')->values();
//         $liabilities = $reportCollection->where('type', 'Kewajiban')->values();
//         $equities    = $reportCollection->where('type', 'Modal')->values();

//         $totalRevenues        = (float) $revenues->where('isHeader', false)->sum('balance');
//         $totalCogs            = (float) $cogs->where('isHeader', false)->sum('balance');
//         $totalExpenses        = (float) $expenses->where('isHeader', false)->sum('balance');
//         $grossProfit          = $totalRevenues - $totalCogs;
//         $netProfit            = (float) $data['netProfit'];
//         $totalAssets          = (float) $assets->where('isHeader', false)->sum('balance');
//         $totalLiabilities     = (float) $liabilities->where('isHeader', false)->sum('balance');
//         $totalEquities        = (float) $equities->where('isHeader', false)->sum('balance');
//         $liabilitiesAndEquity = $totalLiabilities + $totalEquities + $netProfit;

//         $cashFlowData    = $data['cashFlowData'];
//         $netOperating    = $cashFlowData['operating_in'] - $cashFlowData['operating_out'];
//         $netInvesting    = $cashFlowData['investing_in'] - $cashFlowData['investing_out'];
//         $netFinancing    = $cashFlowData['financing_in'] - $cashFlowData['financing_out'];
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
//         $filePrefix  = $filePrefixes[$reportType] ?? 'Laporan_Keuangan';
//         $printDate   = Carbon::now()->translatedFormat('d F Y H:i');

//         $periodLabel = $filter['periodLabel'];
//         if ($reportType === 'balance-sheet' && $filter['queryEnd']) {
//             $periodLabel = 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y');
//         }

//         // 1. EKSPOR EXCEL (.xls)
//         if ($format === 'excel') {
//             $suffix   = $filter['queryEnd'] ? $filter['queryEnd'] : Carbon::now()->format('Ymd');
//             $filename = "{$filePrefix}_{$suffix}.xls";
//             $headers  = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename={$filename}",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $fmt = fn($val) => $val < 0
//                 ? '(Rp ' . number_format(abs($val), 0, ',', '.') . ')'
//                 : 'Rp ' . number_format($val, 0, ',', '.');

//             $renderExcelRows = function ($list) use ($fmt) {
//                 $minLevel = $list->min('level') ?? 0;
//                 foreach ($list as $a) {
//                     $isHeader    = !empty($a['isHeader']);
//                     $level       = (int) ($a['level'] ?? $minLevel);
//                     $parentCount = count($a['parentCodes'] ?? []);
//                     $relLevel    = max(0, $level - $minLevel);
//                     $indentLevel = $isHeader ? $relLevel : max($relLevel, $parentCount);
//                     $indent      = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $indentLevel);
//                     $rowStyle    = $isHeader
//                         ? 'background-color:#f8fafc; font-weight:bold; color:#0f172a;'
//                         : '';

//                     echo '<tr style="' . $rowStyle . '">';
//                     echo '<td style="padding:6px; text-align:center;">' . e($a['code']) . '</td>';
//                     echo '<td style="padding:6px;">' . $indent . e($a['name']) . '</td>';
//                     echo '<td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td>';
//                     echo '</tr>';
//                 }
//             };

//             $callback = function () use (
//                 $renderExcelRows,
//                 $reportType,
//                 $reportTitle,
//                 $periodLabel,
//                 $printDate,
//                 $fmt,
//                 $excludedAccounts,
//                 $revenues,
//                 $cogs,
//                 $expenses,
//                 $totalRevenues,
//                 $totalCogs,
//                 $totalExpenses,
//                 $grossProfit,
//                 $netProfit,
//                 $assets,
//                 $liabilities,
//                 $equities,
//                 $totalAssets,
//                 $totalLiabilities,
//                 $totalEquities,
//                 $liabilitiesAndEquity,
//                 $cashFlowData,
//                 $netOperating,
//                 $netInvesting,
//                 $netFinancing,
//                 $netCashIncrease,
//             ) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="3" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="3" style="font-size:13px; font-weight:bold; text-align:center;">' . e($reportTitle) . '</th></tr>';
//                 echo '<tr><td colspan="3" style="font-size:11px; font-weight:bold; text-align:center;">' . e($periodLabel) . '</td></tr>';
//                 echo '<tr><td colspan="3" style="font-size:10px; text-align:center;">Dicetak pada: ' . e($printDate) . '</td></tr>';
//                 if (!empty($excludedAccounts)) {
//                     $ignoredStr = implode(', ', array_map(fn($a) => "[{$a['code']}] {$a['name']}", $excludedAccounts));
//                     echo '<tr><td colspan="3" style="font-size:10px; text-align:center; color:#b45309;">Akun diabaikan: ' . e($ignoredStr) . '</td></tr>';
//                 }
//                 echo '<tr><td colspan="3"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color:#e2e8f0;"><tr><th style="padding:8px; width:100px;">Kode</th><th style="padding:8px; width:360px;">Keterangan / Akun</th><th style="padding:8px; width:180px;">Jumlah</th></tr></thead><tbody>';

//                 if ($reportType === 'profit-loss') {
//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">PENDAPATAN</td></tr>';
//                     $renderExcelRows($revenues);
//                     echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Total Pendapatan</td><td style="padding:8px; text-align:right;">' . $fmt($totalRevenues) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">HARGA POKOK PENJUALAN (HPP)</td></tr>';
//                     $renderExcelRows($cogs);
//                     echo '<tr style="font-weight:bold; background-color:#fff7ed;"><td colspan="2" style="padding:8px;">Total HPP</td><td style="padding:8px; text-align:right;">' . $fmt($totalCogs) . '</td></tr>';
//                     echo '<tr style="font-weight:bold; background-color:#e2e8f0;"><td colspan="2" style="padding:8px;">LABA KOTOR</td><td style="padding:8px; text-align:right;">' . $fmt($grossProfit) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">BEBAN</td></tr>';
//                     $renderExcelRows($expenses);
//                     echo '<tr style="font-weight:bold; background-color:#fef2f2;"><td colspan="2" style="padding:8px;">Total Beban</td><td style="padding:8px; text-align:right;">' . $fmt($totalExpenses) . '</td></tr>';
//                     echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:10px;">LABA (RUGI) BERSIH</td><td style="padding:10px; text-align:right;">' . $fmt($netProfit) . '</td></tr>';
//                 } elseif ($reportType === 'balance-sheet') {
//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">AKTIVA (HARTA)</td></tr>';
//                     $renderExcelRows($assets);
//                     echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:8px;">TOTAL AKTIVA</td><td style="padding:8px; text-align:right;">' . $fmt($totalAssets) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">KEWAJIBAN (UTANG)</td></tr>';
//                     $renderExcelRows($liabilities);
//                     echo '<tr style="font-weight:bold;"><td colspan="2" style="padding:8px;">Total Kewajiban</td><td style="padding:8px; text-align:right;">' . $fmt($totalLiabilities) . '</td></tr>';

//                     echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">MODAL EKUITAS</td></tr>';
//                     $renderExcelRows($equities);
//                     echo '<tr><td style="padding:6px; text-align:center;">-</td><td style="padding:6px; font-weight:bold;">Laba Berjalan</td><td style="padding:6px; text-align:right; font-weight:bold;">' . $fmt($netProfit) . '</td></tr>';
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

//         // 2. JSON UNTUK PRINT PREVIEW A4 PORTRAIT DI REACT
//         return response()->json([
//             'status' => 'success',
//             'data'   => compact(
//                 'reportType',
//                 'reportTitle',
//                 'periodLabel',
//                 'printDate',
//                 'revenues',
//                 'cogs',
//                 'expenses',
//                 'totalRevenues',
//                 'totalCogs',
//                 'totalExpenses',
//                 'grossProfit',
//                 'netProfit',
//                 'assets',
//                 'liabilities',
//                 'equities',
//                 'totalAssets',
//                 'totalLiabilities',
//                 'totalEquities',
//                 'liabilitiesAndEquity',
//                 'cashFlowData',
//                 'netOperating',
//                 'netInvesting',
//                 'netFinancing',
//                 'netCashIncrease',
//                 'excludedAccounts'
//             ),
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportController extends Controller
{
    // Kunci cache otomatis berubah setiap ada mutasi di modul keuangan mana pun
    private function cacheKey(string $suffix): string
    {
        $sig = implode('_', [
            (int) Cache::get('api_web_journals_ver', 1),
            (int) Cache::get('api_web_sales_ver', 1),
            (int) Cache::get('api_web_purchases_ver', 1),
            (int) Cache::get('api_web_expenses_ver', 1),
            (int) Cache::get('api_web_fixed_assets_ver', 1),
            (int) Cache::get('api_web_inventory_ver', 1),
            (int) Cache::get('api_web_accounts_ver', 1),
        ]);

        return "api_web_reports_v5_{$sig}_{$suffix}";
    }

    private ?bool $hasExcludeReportColumn = null;

    private function supportsExcludeReportColumn(): bool
    {
        if ($this->hasExcludeReportColumn === null) {
            $this->hasExcludeReportColumn = Schema::hasColumn('accounts', 'exclude_from_report');
        }

        return $this->hasExcludeReportColumn;
    }

    /**
     * Daftar akun detail yang ditandai "Abaikan di Laporan" oleh pengguna.
     */
    private function getExcludedAccountsInfo(): array
    {
        if (!$this->supportsExcludeReportColumn()) {
            return ['codes' => [], 'items' => []];
        }

        $rows = DB::table('accounts')
            ->where('is_header', false)
            ->where('exclude_from_report', true)
            ->orderBy('code', 'asc')
            ->get(['code', 'name']);

        return [
            'codes' => $rows->pluck('code')->all(),
            'items' => $rows->map(fn($r) => [
                'code' => $r->code,
                'name' => $r->name,
            ])->values()->all(),
        ];
    }

    // Helper untuk menerjemahkan filter (Semua / Harian / Bulanan / Tahunan / Rentang)
    private function resolvePeriod(Request $request): array
    {
        Carbon::setLocale('id');

        $period      = (string) $request->query('period', 'all'); // all | daily | monthly | yearly | custom
        $date        = (string) $request->query('date', Carbon::today()->toDateString());
        $month       = (string) $request->query('month', Carbon::today()->format('Y-m'));
        $year        = (string) $request->query('year', Carbon::today()->format('Y'));
        $customStart = (string) $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
        $customEnd   = (string) $request->query('end_date', Carbon::today()->toDateString());

        $startDate   = null;
        $endDate     = null;
        $periodLabel = 'Semua Periode';

        if ($period === 'daily' && $date !== '') {
            $d           = Carbon::parse($date);
            $startDate   = $d->toDateString();
            $endDate     = $d->toDateString();
            $periodLabel = 'Harian: ' . $d->translatedFormat('d F Y');
        } elseif ($period === 'monthly' && $month !== '') {
            $m           = Carbon::createFromFormat('Y-m', $month);
            $startDate   = $m->copy()->startOfMonth()->toDateString();
            $endDate     = $m->copy()->endOfMonth()->toDateString();
            $periodLabel = 'Bulanan: ' . $m->translatedFormat('F Y');
        } elseif ($period === 'yearly' && $year !== '') {
            $y           = (int) $year;
            $startDate   = Carbon::create($y, 1, 1)->toDateString();
            $endDate     = Carbon::create($y, 12, 31)->toDateString();
            $periodLabel = 'Tahunan: Tahun ' . $y;
        } elseif ($period === 'custom' && $customStart !== '' && $customEnd !== '') {
            $s = Carbon::parse($customStart);
            $e = Carbon::parse($customEnd);
            if ($s->gt($e)) {
                [$s, $e] = [$e, $s];
            }
            $startDate   = $s->toDateString();
            $endDate     = $e->toDateString();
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

    /**
     * Pemetaan kode CoA ke kategori laporan keuangan sesuai tabel `accounts`:
     * - 1*, 2*       -> Harta (Aktiva, termasuk kontra-aset 21x & 27x bernilai negatif)
     * - 3*           -> Kewajiban (Hutang)
     * - 4*, 9*       -> Modal (Ekuitas & Saldo Awal)
     * - 5*, 8*       -> Pendapatan (Penjualan & Pendapatan Lain-Lain)
     * - 6, 60*       -> HPP (Harga Pokok Penjualan)
     * - 62*..69*, 7* -> Beban (Biaya Perjalanan/Sewa/Pemasaran/Pemeliharaan/Penyusutan & Beban Umum)
     */
    private function resolveAccountType(string $code): string
    {
        if (str_starts_with($code, '1') || str_starts_with($code, '2')) {
            return 'Harta';
        }
        if (str_starts_with($code, '3')) {
            return 'Kewajiban';
        }
        if (str_starts_with($code, '4') || str_starts_with($code, '9')) {
            return 'Modal';
        }
        if (str_starts_with($code, '5') || str_starts_with($code, '8')) {
            return 'Pendapatan';
        }
        if ($code === '6' || str_starts_with($code, '60')) {
            return 'HPP';
        }
        if (str_starts_with($code, '6') || str_starts_with($code, '7')) {
            return 'Beban';
        }

        return '';
    }

    /**
     * Kelompok akar agar header lintas kelas (mis. 800 level 2 setelah 5 level 0,
     * atau 620-660 level 2 sebelum 7 level 0) tidak saling menyerap ke induk kelas lain.
     */
    private function resolveRootGroup(string $code): string
    {
        $trimmed = trim($code);
        if ($trimmed === '') {
            return '';
        }

        $first = $trimmed[0];
        if ($first === '1' || $first === '2') {
            return 'AKTIVA';
        }

        return $first;
    }

    // Hitung saldo akun detail + subtotal akun induk (header) secara hierarkis
    private function buildAccountSummary(?string $startDate, ?string $endDate, string $reportType): array
    {
        $endNextDay = $endDate ? Carbon::parse($endDate)->addDay()->toDateString() : null;

        $query = DB::table('journal_entries')
            ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
            ->join('accounts', 'journal_entries.account_code', '=', 'accounts.code')
            ->where('accounts.is_header', false);

        if ($this->supportsExcludeReportColumn()) {
            $query->where('accounts.exclude_from_report', false);
        }

        if ($reportType === 'profit-loss') {
            $query->where(function ($q) {
                $q->where('accounts.code', 'LIKE', '5%')
                    ->orWhere('accounts.code', 'LIKE', '6%')
                    ->orWhere('accounts.code', 'LIKE', '7%')
                    ->orWhere('accounts.code', 'LIKE', '8%');
            });
        }

        // Neraca bersifat kumulatif s/d tanggal akhir; Laba Rugi sesuai rentang periode
        if ($reportType === 'balance-sheet') {
            if ($endNextDay) {
                $query->where('journals.date', '<', $endNextDay);
            }
        } elseif ($startDate && $endNextDay) {
            $query->where('journals.date', '>=', $startDate)
                ->where('journals.date', '<', $endNextDay);
        }

        $rows = $query->select(
            'accounts.code',
            'accounts.name',
            DB::raw('COALESCE(SUM(journal_entries.debit), 0) as total_debit'),
            DB::raw('COALESCE(SUM(journal_entries.credit), 0) as total_credit')
        )
            ->groupBy('accounts.code', 'accounts.name')
            ->orderBy('accounts.code', 'asc')
            ->get();

        $detailByCode = [];
        $netProfit    = 0.0;

        foreach ($rows as $row) {
            $code        = (string) $row->code;
            $accType     = $this->resolveAccountType($code);
            $totalDebit  = (float) $row->total_debit;
            $totalCredit = (float) $row->total_credit;
            $balance     = 0.0;

            if ($accType === 'Harta') {
                // Kontra-aset (21x Akum. Penyusutan & 27x Akum. Amortisasi) bernilai negatif agar mengurangi Aktiva & Neraca seimbang
                $balance = $totalDebit - $totalCredit;
            } elseif ($accType === 'Kewajiban' || $accType === 'Modal') {
                $balance = $totalCredit - $totalDebit;
            } elseif ($accType === 'Pendapatan') {
                $balance    = $totalCredit - $totalDebit;
                $netProfit += $balance;
            } elseif ($accType === 'HPP' || $accType === 'Beban') {
                $balance    = $totalDebit - $totalCredit;
                $netProfit -= $balance;
            }

            if ($accType !== '' && $balance != 0.0) {
                $detailByCode[$code] = [
                    'code'    => $code,
                    'name'    => (string) $row->name,
                    'type'    => $accType,
                    'balance' => $balance,
                ];
            }
        }

        // Tarik struktur CoA (header + detail) agar setiap anak akun dipetakan ke akun induknya
        $coaQuery = DB::table('accounts')
            ->orderBy('code', 'asc')
            ->select(['code', 'name', 'is_header', 'level']);

        if ($reportType === 'profit-loss') {
            $coaQuery->where(function ($q) {
                $q->where('code', 'LIKE', '5%')
                    ->orWhere('code', 'LIKE', '6%')
                    ->orWhere('code', 'LIKE', '7%')
                    ->orWhere('code', 'LIKE', '8%');
            });
        }

        $allAccounts          = $coaQuery->get();
        $headerStackByType    = [];
        $headerMeta           = [];
        $headerTotals         = [];
        $headerHasActiveChild = [];
        $ancestorsByDetail    = [];

        foreach ($allAccounts as $acc) {
            $code    = (string) $acc->code;
            $accType = $this->resolveAccountType($code);
            if ($accType === '') {
                continue;
            }

            $level     = (int) ($acc->level ?? 0);
            $isHeader  = (bool) $acc->is_header;
            $rootGroup = $this->resolveRootGroup($code);

            if (!isset($headerStackByType[$accType])) {
                $headerStackByType[$accType] = [];
            }

            if ($isHeader) {
                while (
                    !empty($headerStackByType[$accType]) &&
                    (
                        end($headerStackByType[$accType])['level'] >= $level ||
                        end($headerStackByType[$accType])['rootGroup'] !== $rootGroup
                    )
                ) {
                    array_pop($headerStackByType[$accType]);
                }

                $parentCodes = array_column($headerStackByType[$accType], 'code');
                $entry       = [
                    'code'        => $code,
                    'name'        => (string) $acc->name,
                    'type'        => $accType,
                    'level'       => $level,
                    'depth'       => count($parentCodes),
                    'rootGroup'   => $rootGroup,
                    'parentCodes' => $parentCodes,
                ];

                $headerStackByType[$accType][] = $entry;
                $headerMeta[$code]             = $entry;
                continue;
            }

            if (!isset($detailByCode[$code])) {
                continue;
            }

            $stack            = $headerStackByType[$accType];
            $matchedAncestors = [];

            // 1. Utamakan akun induk pada stack dalam kelompok akar yang sama dengan level lebih kecil
            foreach ($stack as $h) {
                if ($h['rootGroup'] === $rootGroup && $h['level'] < $level) {
                    $matchedAncestors[] = $h['code'];
                }
            }

            // 2. Fallback jika level belum diatur (mis. header & anak sama-sama level 0)
            if (empty($matchedAncestors) && !empty($stack)) {
                foreach ($stack as $h) {
                    if ($h['rootGroup'] === $rootGroup && str_starts_with($code, $h['code'])) {
                        $matchedAncestors[] = $h['code'];
                    }
                }
                if (empty($matchedAncestors)) {
                    $topHeader = end($stack);
                    if ($topHeader && $topHeader['rootGroup'] === $rootGroup && $topHeader['level'] <= $level) {
                        $matchedAncestors[] = $topHeader['code'];
                    }
                }
            }

            $ancestorsByDetail[$code] = $matchedAncestors;
            $detailBalance            = (float) $detailByCode[$code]['balance'];

            foreach ($matchedAncestors as $hCode) {
                $headerHasActiveChild[$hCode] = true;
                $headerTotals[$hCode]         = ($headerTotals[$hCode] ?? 0.0) + $detailBalance;
            }
        }

        // Susun output sesuai urutan kode CoA (hanya tampilkan akun induk yang memiliki anak aktif)
        $reportData = [];
        $emitted    = [];

        foreach ($allAccounts as $acc) {
            $code     = (string) $acc->code;
            $isHeader = (bool) $acc->is_header;

            if ($isHeader) {
                if (empty($headerHasActiveChild[$code])) {
                    continue;
                }
                $meta         = $headerMeta[$code];
                $reportData[] = [
                    'code'        => $code,
                    'name'        => $meta['name'],
                    'type'        => $meta['type'],
                    'balance'     => (float) ($headerTotals[$code] ?? 0.0),
                    'isHeader'    => true,
                    'level'       => $meta['depth'],
                    'parentCodes' => $meta['parentCodes'],
                ];
                $emitted[$code] = true;
            } elseif (isset($detailByCode[$code])) {
                $d            = $detailByCode[$code];
                $parentCodes  = $ancestorsByDetail[$code] ?? [];
                $reportData[] = [
                    'code'        => $code,
                    'name'        => $d['name'],
                    'type'        => $d['type'],
                    'balance'     => $d['balance'],
                    'isHeader'    => false,
                    'level'       => count($parentCodes),
                    'parentCodes' => $parentCodes,
                ];
                $emitted[$code] = true;
            }
        }

        foreach ($detailByCode as $code => $d) {
            if (!isset($emitted[$code])) {
                $reportData[] = [
                    'code'        => $code,
                    'name'        => $d['name'],
                    'type'        => $d['type'],
                    'balance'     => $d['balance'],
                    'isHeader'    => false,
                    'level'       => 0,
                    'parentCodes' => [],
                ];
            }
        }

        return compact('reportData', 'netProfit');
    }

    // Hitung Laporan Arus Kas (Direct Method) tanpa Eloquent hydration berat
    private function buildCashFlowData(?string $startDate, ?string $endDate): array
    {
        $cashFlowData = [
            'operating_in'  => 0.0,
            'operating_out' => 0.0,
            'investing_in'  => 0.0,
            'investing_out' => 0.0,
            'financing_in'  => 0.0,
            'financing_out' => 0.0,
        ];

        $excludedCodes = $this->getExcludedAccountsInfo()['codes'];

        $bankCodes = DB::table('accounts')
            ->where('is_header', false)
            ->where(function ($q) {
                $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
            })
            ->when($this->supportsExcludeReportColumn(), function ($q) {
                $q->where('exclude_from_report', false);
            })
            ->pluck('code')
            ->all();

        if (empty($bankCodes)) {
            return $cashFlowData;
        }

        $endNextDay  = $endDate ? Carbon::parse($endDate)->addDay()->toDateString() : null;
        $bankEntries = DB::table('journal_entries')
            ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
            ->whereIn('journal_entries.account_code', $bankCodes)
            ->when($startDate && $endNextDay, function ($q) use ($startDate, $endNextDay) {
                $q->where('journals.date', '>=', $startDate)
                    ->where('journals.date', '<', $endNextDay);
            })
            ->get([
                'journal_entries.journal_id',
                'journal_entries.debit',
                'journal_entries.credit',
            ]);

        if ($bankEntries->isEmpty()) {
            return $cashFlowData;
        }

        $journalIds = $bankEntries->pluck('journal_id')->unique()->all();

        // 1 query untuk akun lawan (non-bank) pertama pada tiap journal_id
        $lawanRows = DB::table('journal_entries')
            ->whereIn('journal_id', $journalIds)
            ->whereNotIn('account_code', $bankCodes)
            ->orderBy('id', 'asc')
            ->get(['journal_id', 'account_code']);

        $lawanByJournal = [];
        foreach ($lawanRows as $row) {
            if (!isset($lawanByJournal[$row->journal_id])) {
                $lawanByJournal[$row->journal_id] = $row->account_code;
            }
        }

        foreach ($bankEntries as $bankEntry) {
            $lawanCode = $lawanByJournal[$bankEntry->journal_id] ?? null;
            if (!$lawanCode || in_array($lawanCode, $excludedCodes, true)) {
                continue;
            }

            $isCashIn = (float) $bankEntry->debit > 0;
            $amount   = $isCashIn ? (float) $bankEntry->debit : (float) $bankEntry->credit;

            if (
                str_starts_with($lawanCode, '20') ||
                str_starts_with($lawanCode, '25') ||
                str_starts_with($lawanCode, '26')
            ) {
                // Aktivitas Investasi: Aktiva Tetap (20x), Aktiva Lain-Lain (25x), Aktiva Tak Berwujud (26x)
                if ($isCashIn) {
                    $cashFlowData['investing_in'] += $amount;
                } else {
                    $cashFlowData['investing_out'] += $amount;
                }
            } elseif (
                str_starts_with($lawanCode, '4') ||
                str_starts_with($lawanCode, '9') ||
                str_starts_with($lawanCode, '30')
            ) {
                // Aktivitas Pendanaan: Modal (4xx), Ekuitas (9xx), Hutang Bank & Leasing (30x)
                if ($isCashIn) {
                    $cashFlowData['financing_in'] += $amount;
                } else {
                    $cashFlowData['financing_out'] += $amount;
                }
            } else {
                // Aktivitas Operasi: Piutang, Persediaan, Hutang Usaha (31x), Hutang Pajak (34x), Pendapatan (5xx/8xx), HPP & Beban (6xx/7xx)
                if ($isCashIn) {
                    $cashFlowData['operating_in'] += $amount;
                } else {
                    $cashFlowData['operating_out'] += $amount;
                }
            }
        }

        return $cashFlowData;
    }

    // Helper gabungan yang hanya menghitung bagian yang dibutuhkan reportType
    private function buildFinancialData(?string $startDate, ?string $endDate, string $reportType): array
    {
        $reportData   = [];
        $netProfit    = 0.0;
        $cashFlowData = [
            'operating_in'  => 0.0,
            'operating_out' => 0.0,
            'investing_in'  => 0.0,
            'investing_out' => 0.0,
            'financing_in'  => 0.0,
            'financing_out' => 0.0,
        ];

        if ($reportType === 'cash-flow') {
            $cashFlowData = $this->buildCashFlowData($startDate, $endDate);
        } else {
            $summary    = $this->buildAccountSummary($startDate, $endDate, $reportType);
            $reportData = $summary['reportData'];
            $netProfit  = $summary['netProfit'];
        }

        return compact('reportData', 'netProfit', 'cashFlowData');
    }

    // GET /api/web/reports?type=profit-loss|balance-sheet|cash-flow&period=...
    public function index(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('R', 'Laporan Keuangan')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin melihat Laporan Keuangan.',
            ], 403);
        }

        $reportType = (string) $request->query('type', 'profit-loss');
        $filter     = $this->resolvePeriod($request);

        $cacheSuffix = md5(implode('|', [
            $reportType,
            $filter['period'],
            $filter['queryStart'] ?? '',
            $filter['queryEnd'] ?? '',
        ]));
        $key = $this->cacheKey("index_{$cacheSuffix}");

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () use ($reportType, $filter) {
            $excluded         = $this->getExcludedAccountsInfo();
            $data             = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);
            $detailPendapatan = [];
            $detailHPP        = [];

            // Detail modal Pendapatan (5xx & 8xx) & HPP (60x) sinkron dengan tabel accounts (is_header = false & tidak diabaikan)
            if ($reportType === 'profit-loss') {
                $endNextDay = $filter['queryEnd']
                    ? Carbon::parse($filter['queryEnd'])->addDay()->toDateString()
                    : null;

                $detailRows = DB::table('journal_entries')
                    ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
                    ->join('accounts', 'journal_entries.account_code', '=', 'accounts.code')
                    ->where('accounts.is_header', false)
                    ->when($this->supportsExcludeReportColumn(), function ($q) {
                        $q->where('accounts.exclude_from_report', false);
                    })
                    ->where(function ($q) {
                        $q->where('accounts.code', 'LIKE', '5%')
                            ->orWhere('accounts.code', 'LIKE', '8%')
                            ->orWhere('accounts.code', 'LIKE', '60%');
                    })
                    ->when($filter['queryStart'] && $endNextDay, function ($q) use ($filter, $endNextDay) {
                        $q->where('journals.date', '>=', $filter['queryStart'])
                            ->where('journals.date', '<', $endNextDay);
                    })
                    ->orderByDesc('journals.date')
                    ->orderByDesc('journal_entries.id')
                    ->get([
                        'journal_entries.id',
                        'journal_entries.account_code',
                        'journal_entries.debit',
                        'journal_entries.credit',
                        'journals.date as journal_date',
                        'journals.description as journal_description',
                        'journals.reference_no as journal_reference_no',
                    ]);

                foreach ($detailRows as $entry) {
                    $formatted = [
                        'id'           => (int) $entry->id,
                        'account_code' => $entry->account_code,
                        'debit'        => (float) $entry->debit,
                        'credit'       => (float) $entry->credit,
                        'journal'      => [
                            'date'         => $entry->journal_date,
                            'description'  => $entry->journal_description,
                            'reference_no' => $entry->journal_reference_no,
                        ],
                    ];

                    if (str_starts_with($entry->account_code, '5') || str_starts_with($entry->account_code, '8')) {
                        $detailPendapatan[] = $formatted;
                    } else {
                        $detailHPP[] = $formatted;
                    }
                }
            }

            $balanceSheetPeriodLabel = ($reportType === 'balance-sheet' && $filter['queryEnd'])
                ? 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y')
                : $filter['periodLabel'];

            return [
                'reportType'       => $reportType,
                'reportData'       => $data['reportData'],
                'netProfit'        => $data['netProfit'],
                'cashFlowData'     => $data['cashFlowData'],
                'detailPendapatan' => $detailPendapatan,
                'detailHPP'        => $detailHPP,
                'filter'           => array_merge($filter, [
                    'displayLabel' => $balanceSheetPeriodLabel,
                ]),
                'excludedAccounts' => $excluded['items'],
            ];
        });

        $payload['canManageExcluded'] = CompanySetting::canAction('U', 'Akun CoA');

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/reports/export?type=profit-loss&format=excel|json&period=...
    public function export(Request $request)
    {
        if (!CompanySetting::canAction('R', 'Laporan Keuangan')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin mengekspor Laporan Keuangan.',
            ], 403);
        }

        $excludedAccounts = $this->getExcludedAccountsInfo()['items'];

        Carbon::setLocale('id');

        $reportType = (string) $request->query('type', 'profit-loss');
        $format     = (string) $request->query('format', 'json');
        $filter     = $this->resolvePeriod($request);

        $data             = $this->buildFinancialData($filter['queryStart'], $filter['queryEnd'], $reportType);
        $reportCollection = collect($data['reportData']);

        $revenues    = $reportCollection->where('type', 'Pendapatan')->values();
        $cogs        = $reportCollection->where('type', 'HPP')->values();
        $expenses    = $reportCollection->where('type', 'Beban')->values();
        $assets      = $reportCollection->where('type', 'Harta')->values();
        $liabilities = $reportCollection->where('type', 'Kewajiban')->values();
        $equities    = $reportCollection->where('type', 'Modal')->values();

        $totalRevenues        = (float) $revenues->where('isHeader', false)->sum('balance');
        $totalCogs            = (float) $cogs->where('isHeader', false)->sum('balance');
        $totalExpenses        = (float) $expenses->where('isHeader', false)->sum('balance');
        $grossProfit          = $totalRevenues - $totalCogs;
        $netProfit            = (float) $data['netProfit'];
        $totalAssets          = (float) $assets->where('isHeader', false)->sum('balance');
        $totalLiabilities     = (float) $liabilities->where('isHeader', false)->sum('balance');
        $totalEquities        = (float) $equities->where('isHeader', false)->sum('balance');
        $liabilitiesAndEquity = $totalLiabilities + $totalEquities + $netProfit;

        $cashFlowData    = $data['cashFlowData'];
        $netOperating    = $cashFlowData['operating_in'] - $cashFlowData['operating_out'];
        $netInvesting    = $cashFlowData['investing_in'] - $cashFlowData['investing_out'];
        $netFinancing    = $cashFlowData['financing_in'] - $cashFlowData['financing_out'];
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
        $filePrefix  = $filePrefixes[$reportType] ?? 'Laporan_Keuangan';
        $printDate   = Carbon::now()->translatedFormat('d F Y H:i');

        $periodLabel = $filter['periodLabel'];
        if ($reportType === 'balance-sheet' && $filter['queryEnd']) {
            $periodLabel = 'Posisi Per Tanggal: ' . Carbon::parse($filter['queryEnd'])->translatedFormat('d F Y');
        }

        // 1. EKSPOR EXCEL (.xls)
        if ($format === 'excel') {
            $suffix   = $filter['queryEnd'] ? $filter['queryEnd'] : Carbon::now()->format('Ymd');
            $filename = "{$filePrefix}_{$suffix}.xls";
            $headers  = [
                'Content-type'        => 'application/vnd.ms-excel',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $fmt = fn($val) => $val < 0
                ? '(Rp ' . number_format(abs($val), 0, ',', '.') . ')'
                : 'Rp ' . number_format($val, 0, ',', '.');

            $renderExcelRows = function ($list) use ($fmt) {
                $minLevel = $list->min('level') ?? 0;
                foreach ($list as $a) {
                    $isHeader    = !empty($a['isHeader']);
                    $level       = (int) ($a['level'] ?? $minLevel);
                    $parentCount = count($a['parentCodes'] ?? []);
                    $relLevel    = max(0, $level - $minLevel);
                    $indentLevel = $isHeader ? $relLevel : max($relLevel, $parentCount);
                    $indent      = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $indentLevel);
                    $rowStyle    = $isHeader
                        ? 'background-color:#f8fafc; font-weight:bold; color:#0f172a;'
                        : '';

                    echo '<tr style="' . $rowStyle . '">';
                    echo '<td style="padding:6px; text-align:center; mso-number-format:\'\\@\';">' . e($a['code']) . '</td>';
                    echo '<td style="padding:6px;">' . $indent . e($a['name']) . '</td>';
                    echo '<td style="padding:6px; text-align:right;">' . $fmt($a['balance']) . '</td>';
                    echo '</tr>';
                }
            };

            $callback = function () use (
                $renderExcelRows,
                $reportType,
                $reportTitle,
                $periodLabel,
                $printDate,
                $fmt,
                $excludedAccounts,
                $revenues,
                $cogs,
                $expenses,
                $totalRevenues,
                $totalCogs,
                $totalExpenses,
                $grossProfit,
                $netProfit,
                $assets,
                $liabilities,
                $equities,
                $totalAssets,
                $totalLiabilities,
                $totalEquities,
                $liabilitiesAndEquity,
                $cashFlowData,
                $netOperating,
                $netInvesting,
                $netFinancing,
                $netCashIncrease,
            ) {
                echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
                echo '<table border="0" style="font-family: Arial, sans-serif;">';
                echo '<tr><th colspan="3" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
                echo '<tr><th colspan="3" style="font-size:13px; font-weight:bold; text-align:center;">' . e($reportTitle) . '</th></tr>';
                echo '<tr><td colspan="3" style="font-size:11px; font-weight:bold; text-align:center;">' . e($periodLabel) . '</td></tr>';
                echo '<tr><td colspan="3" style="font-size:10px; text-align:center;">Dicetak pada: ' . e($printDate) . '</td></tr>';
                if (!empty($excludedAccounts)) {
                    $ignoredStr = implode(', ', array_map(fn($a) => "[{$a['code']}] {$a['name']}", $excludedAccounts));
                    echo '<tr><td colspan="3" style="font-size:10px; text-align:center; color:#b45309;">Akun diabaikan: ' . e($ignoredStr) . '</td></tr>';
                }
                echo '<tr><td colspan="3"></td></tr></table>';

                echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
                echo '<thead style="background-color:#e2e8f0;"><tr><th style="padding:8px; width:100px;">Kode</th><th style="padding:8px; width:360px;">Keterangan / Akun</th><th style="padding:8px; width:180px;">Jumlah</th></tr></thead><tbody>';

                if ($reportType === 'profit-loss') {
                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">PENDAPATAN</td></tr>';
                    $renderExcelRows($revenues);
                    echo '<tr style="font-weight:bold; background-color:#eff6ff;"><td colspan="2" style="padding:8px;">Total Pendapatan</td><td style="padding:8px; text-align:right;">' . $fmt($totalRevenues) . '</td></tr>';

                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">HARGA POKOK PENJUALAN (HPP)</td></tr>';
                    $renderExcelRows($cogs);
                    echo '<tr style="font-weight:bold; background-color:#fff7ed;"><td colspan="2" style="padding:8px;">Total HPP</td><td style="padding:8px; text-align:right;">' . $fmt($totalCogs) . '</td></tr>';
                    echo '<tr style="font-weight:bold; background-color:#e2e8f0;"><td colspan="2" style="padding:8px;">LABA KOTOR</td><td style="padding:8px; text-align:right;">' . $fmt($grossProfit) . '</td></tr>';

                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">BEBAN</td></tr>';
                    $renderExcelRows($expenses);
                    echo '<tr style="font-weight:bold; background-color:#fef2f2;"><td colspan="2" style="padding:8px;">Total Beban</td><td style="padding:8px; text-align:right;">' . $fmt($totalExpenses) . '</td></tr>';
                    echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:10px;">LABA (RUGI) BERSIH</td><td style="padding:10px; text-align:right;">' . $fmt($netProfit) . '</td></tr>';
                } elseif ($reportType === 'balance-sheet') {
                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">AKTIVA (HARTA)</td></tr>';
                    $renderExcelRows($assets);
                    echo '<tr style="font-weight:bold; background-color:#d1fae5;"><td colspan="2" style="padding:8px;">TOTAL AKTIVA</td><td style="padding:8px; text-align:right;">' . $fmt($totalAssets) . '</td></tr>';

                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">KEWAJIBAN (UTANG)</td></tr>';
                    $renderExcelRows($liabilities);
                    echo '<tr style="font-weight:bold;"><td colspan="2" style="padding:8px;">Total Kewajiban</td><td style="padding:8px; text-align:right;">' . $fmt($totalLiabilities) . '</td></tr>';

                    echo '<tr style="background-color:#f1f5f9; font-weight:bold;"><td colspan="3" style="padding:8px;">MODAL EKUITAS</td></tr>';
                    $renderExcelRows($equities);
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

        // 2. JSON UNTUK PRINT PREVIEW A4 PORTRAIT DI REACT
        return response()->json([
            'status' => 'success',
            'data'   => compact(
                'reportType',
                'reportTitle',
                'periodLabel',
                'printDate',
                'revenues',
                'cogs',
                'expenses',
                'totalRevenues',
                'totalCogs',
                'totalExpenses',
                'grossProfit',
                'netProfit',
                'assets',
                'liabilities',
                'equities',
                'totalAssets',
                'totalLiabilities',
                'totalEquities',
                'liabilitiesAndEquity',
                'cashFlowData',
                'netOperating',
                'netInvesting',
                'netFinancing',
                'netCashIncrease',
                'excludedAccounts'
            ),
        ]);
    }
}
