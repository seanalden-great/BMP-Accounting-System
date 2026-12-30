<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\CompanySetting;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

// class JournalController extends Controller
// {
//     private function getBankAccounts()
//     {
//         return Account::where(function ($query) {
//             $query->where('code', 'LIKE', '10%')
//                 ->orWhere('code', 'LIKE', '11%');
//         })
//             ->where('is_header', false)
//             ->orderBy('code', 'asc')
//             ->get();
//     }

//     // GET /api/web/journals?account_code=...&start_date=...&end_date=...
//     public function index(Request $request): JsonResponse
//     {
//         $banks       = $this->getBankAccounts();
//         $accountCode = $request->query('account_code');
//         $startDate   = $request->query('start_date');
//         $endDate     = $request->query('end_date');
//         $saldoAwal   = 0.0;
//         $journals    = collect();

//         if ($accountCode) {
//             $journalIDs = JournalEntry::where('account_code', $accountCode)
//                 ->pluck('journal_id')
//                 ->unique();

//             if ($journalIDs->isNotEmpty()) {
//                 $query = Journal::with(['entries.account'])
//                     ->whereIn('id', $journalIDs);

//                 if ($startDate) {
//                     $query->whereDate('date', '>=', $startDate);

//                     $openingDebits = (float) JournalEntry::where('account_code', $accountCode)
//                         ->whereHas('journal', fn($q) => $q->whereDate('date', '<', $startDate))
//                         ->sum('debit');

//                     $openingCredits = (float) JournalEntry::where('account_code', $accountCode)
//                         ->whereHas('journal', fn($q) => $q->whereDate('date', '<', $startDate))
//                         ->sum('credit');

//                     $saldoAwal = $openingDebits - $openingCredits;
//                 }

//                 if ($endDate) {
//                     $query->whereDate('date', '<=', $endDate);
//                 }

//                 $journals = $query->orderBy('date', 'asc')
//                     ->orderBy('id', 'asc')
//                     ->get()
//                     ->map(function ($j) {
//                         return [
//                             'id'           => $j->id,
//                             'date'         => $j->date,
//                             'description'  => $j->description,
//                             'reference_no' => $j->reference_no,
//                             'entries'      => $j->entries->map(fn($e) => [
//                                 'id'           => $e->id,
//                                 'account_code' => $e->account_code,
//                                 'debit'        => (float) $e->debit,
//                                 'credit'       => (float) $e->credit,
//                                 'account'      => $e->account ? [
//                                     'code' => $e->account->code,
//                                     'name' => $e->account->name,
//                                 ] : null,
//                             ])->values(),
//                         ];
//                     })
//                     ->values();
//             }
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'banks'       => $banks,
//                 'journals'    => $journals,
//                 'accountCode' => $accountCode,
//                 'startDate'   => $startDate,
//                 'endDate'     => $endDate,
//                 'saldoAwal'   => $saldoAwal,
//             ],
//         ]);
//     }

//     // POST /api/web/journals
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'                   => 'required|date',
//             'description'            => 'required|string',
//             'reference_no'           => 'nullable|string',
//             'entries'                => 'required|array|min:2',
//             'entries.*.account_code' => 'required|exists:accounts,code',
//             'entries.*.debit'        => 'nullable|numeric|min:0',
//             'entries.*.credit'       => 'nullable|numeric|min:0',
//         ]);

//         $totalDebit  = 0.0;
//         $totalCredit = 0.0;
//         foreach ($validated['entries'] as $entry) {
//             $totalDebit  += (float) ($entry['debit'] ?? 0);
//             $totalCredit += (float) ($entry['credit'] ?? 0);
//         }

//         if (abs($totalDebit - $totalCredit) > 0.01) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal: Total Debit harus sama dengan Total Kredit!',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $journal = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => $validated['description'],
//                 'reference_no' => $validated['reference_no'] ?? '',
//             ]);

//             foreach ($validated['entries'] as $entry) {
//                 $d = (float) ($entry['debit'] ?? 0);
//                 $c = (float) ($entry['credit'] ?? 0);
//                 if ($d > 0 || $c > 0) {
//                     JournalEntry::create([
//                         'journal_id'   => $journal->id,
//                         'account_code' => $entry['account_code'],
//                         'debit'        => $d,
//                         'credit'       => $c,
//                     ]);
//                 }
//             }

//             DB::commit();
//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Jurnal Manual berhasil disimpan.',
//                 'data'    => $journal->load('entries.account'),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan transaksi jurnal: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/journals/export?account_code=...&start_date=...&end_date=...&type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $accountCode = $request->query('account_code');
//         $startDate   = $request->query('start_date');
//         $endDate     = $request->query('end_date');
//         $type        = $request->query('type', 'internal');
//         $format      = $request->query('format', 'json');

//         if (!$accountCode) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Pilih rekening bank terlebih dahulu.',
//             ], 422);
//         }

//         $bank = Account::where('code', $accountCode)->firstOrFail();
//         $saldoAwal = 0.0;
//         $journalIDs = JournalEntry::where('account_code', $accountCode)->pluck('journal_id')->unique();
//         $journals = collect();

//         if ($journalIDs->isNotEmpty()) {
//             $query = Journal::with(['entries.account'])->whereIn('id', $journalIDs);
//             if ($startDate) {
//                 $query->whereDate('date', '>=', $startDate);
//                 $saldoAwal = (float) (JournalEntry::where('account_code', $accountCode)
//                     ->whereHas('journal', fn($q) => $q->whereDate('date', '<', $startDate))
//                     ->selectRaw('SUM(debit) - SUM(credit) as balance')
//                     ->value('balance') ?? 0);
//             }
//             if ($endDate) {
//                 $query->whereDate('date', '<=', $endDate);
//             }
//             $journals = $query->orderBy('date', 'asc')->orderBy('id', 'asc')->get();
//         }

//         $reportName = $type === 'pajak'
//             ? 'LAPORAN MUTASI BANK (PAJAK)'
//             : 'LAPORAN MUTASI BANK (INTERNAL)';

//         if ($format === 'csv') {
//             $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $bank->name);
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=Mutasi_{$type}_{$safeName}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($journals, $bank, $saldoAwal, $reportName, $startDate, $endDate) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="9" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="9" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="9"></td></tr>';
//                 echo '<tr><td colspan="2"><strong>Buku Besar Akun:</strong></td><td colspan="7">' . e($bank->name) . ' (' . e($bank->code) . ')</td></tr>';
//                 $tglAwal  = $startDate ? Carbon::parse($startDate)->format('d/m/Y') : 'Awal';
//                 $tglAkhir = $endDate ? Carbon::parse($endDate)->format('d/m/Y') : 'Akhir';
//                 echo '<tr><td colspan="2"><strong>Periode:</strong></td><td colspan="7">' . $tglAwal . ' s/d ' . $tglAkhir . '</td></tr>';
//                 echo '<tr><td colspan="9"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #f1f5f9;"><tr>';
//                 echo '<th style="padding:8px; text-align:center;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center;">Tanggal</th>';
//                 echo '<th style="padding:8px; text-align:center;">Uraian / Keterangan</th>';
//                 echo '<th style="padding:8px; text-align:center;">No. AKUN</th>';
//                 echo '<th style="padding:8px; text-align:center;">DEBET</th>';
//                 echo '<th style="padding:8px; text-align:center;">KREDIT</th>';
//                 echo '<th style="padding:8px; text-align:center;">SISA SALDO</th>';
//                 echo '<th style="padding:8px; background-color: #ffffff; border:none;"></th>';
//                 echo '<th style="padding:8px; text-align:center;">KETERANGAN / LAWAN</th>';
//                 echo '</tr></thead><tbody>';

//                 $runningBalance = $saldoAwal;
//                 $rowNumber = 1;

//                 if ($startDate) {
//                     $color  = $runningBalance < 0 ? '#dc2626' : '#1d4ed8';
//                     $salStr = $runningBalance < 0
//                         ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
//                         : 'Rp ' . number_format($runningBalance, 0, ',', '.');

//                     echo '<tr style="background-color: #eff6ff;">';
//                     echo '<td style="padding:8px; text-align:center; color: #94a3b8;">-</td>';
//                     echo '<td style="padding:8px; text-align:center; color: #475569;">' . Carbon::parse($startDate)->format('d-M-Y') . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold; color: #1e40af;">SALDO AWAL (Pindahan)</td>';
//                     echo '<td></td><td></td><td></td>';
//                     echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $color . ';">' . $salStr . '</td>';
//                     echo '<td style="background-color: #ffffff; border:none;"></td>';
//                     echo '<td style="padding:8px; text-align:center; color: #64748b; font-style: italic;">Akumulasi historis</td>';
//                     echo '</tr>';
//                 }

//                 foreach ($journals as $journal) {
//                     foreach ($journal->entries as $entry) {
//                         $isBankRow = ($entry->account_code == $bank->code);
//                         if ($isBankRow) {
//                             $runningBalance += ($entry->debit - $entry->credit);
//                         }

//                         $desc = $journal->description;
//                         if ($journal->reference_no && strpos($journal->description, $journal->reference_no) === false) {
//                             $desc .= ' - ' . $journal->reference_no;
//                         }

//                         $debit    = $entry->debit > 0 ? 'Rp ' . number_format($entry->debit, 0, ',', '.') : '';
//                         $credit   = $entry->credit > 0 ? 'Rp ' . number_format($entry->credit, 0, ',', '.') : '';
//                         $balColor = $runningBalance < 0 ? '#dc2626' : '#2563eb';
//                         $balStr   = '';
//                         if ($isBankRow) {
//                             $balStr = $runningBalance < 0
//                                 ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
//                                 : 'Rp ' . number_format($runningBalance, 0, ',', '.');
//                         }
//                         $lawanName = $entry->account ? $entry->account->name : 'Tanpa Keterangan';

//                         echo '<tr>';
//                         echo '<td style="padding:8px; text-align:center;">' . $rowNumber++ . '</td>';
//                         echo '<td style="padding:8px; text-align:center;">' . Carbon::parse($journal->date)->format('d-M-Y') . '</td>';
//                         echo '<td style="padding:8px;">' . e($desc) . '</td>';
//                         echo '<td style="padding:8px; text-align:center; font-weight:bold;">' . e($entry->account_code) . '</td>';
//                         echo '<td style="padding:8px; text-align:right;">' . $debit . '</td>';
//                         echo '<td style="padding:8px; text-align:right;">' . $credit . '</td>';
//                         echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $balColor . ';">' . $balStr . '</td>';
//                         echo '<td style="background-color: #ffffff; border:none;"></td>';
//                         echo '<td style="padding:8px; text-align:center; color: #475569;">' . e($lawanName) . '</td>';
//                         echo '</tr>';
//                     }
//                 }
//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'bank'       => $bank,
//                 'saldoAwal'  => $saldoAwal,
//                 'startDate'  => $startDate,
//                 'endDate'    => $endDate,
//                 'journals'   => $journals,
//             ],
//         ]);
//     }

//     // GET /api/web/journals/reconciliation?account_code=...&month=YYYY-MM
//     public function reconciliation(Request $request): JsonResponse
//     {
//         $banks         = $this->getBankAccounts();
//         $selectedBank  = $request->query('account_code');
//         $selectedMonth = $request->query('month', date('Y-m'));

//         $entries             = collect();
//         $systemBalance       = 0.0;
//         $beginningReconciled = 0.0;

//         if ($selectedBank) {
//             $year         = (int) substr($selectedMonth, 0, 4);
//             $month        = (int) substr($selectedMonth, 5, 2);
//             $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfDay();
//             $endOfMonth   = Carbon::createFromDate($year, $month, 1)->endOfMonth();

//             $entries = JournalEntry::with('journal')
//                 ->where('account_code', $selectedBank)
//                 ->whereHas('journal', fn($q) => $q->whereYear('date', $year)->whereMonth('date', $month))
//                 ->get()
//                 ->sortBy(fn($e) => ($e->journal->date ?? '') . '-' . str_pad((string) $e->journal_id, 10, '0', STR_PAD_LEFT))
//                 ->map(fn($e) => [
//                     'id'            => $e->id,
//                     'journal_id'    => $e->journal_id,
//                     'debit'         => (float) $e->debit,
//                     'credit'        => (float) $e->credit,
//                     'is_reconciled' => (bool) $e->is_reconciled,
//                     'journal'       => $e->journal ? [
//                         'date'         => $e->journal->date,
//                         'reference_no' => $e->journal->reference_no,
//                         'description'  => $e->journal->description,
//                     ] : null,
//                 ])
//                 ->values();

//             $systemBalance = (float) (JournalEntry::where('account_code', $selectedBank)
//                 ->whereHas('journal', fn($q) => $q->whereDate('date', '<=', $endOfMonth))
//                 ->selectRaw('SUM(debit) - SUM(credit) as balance')
//                 ->value('balance') ?? 0);

//             $beginningReconciled = (float) (JournalEntry::where('account_code', $selectedBank)
//                 ->where('is_reconciled', 1)
//                 ->whereHas('journal', fn($q) => $q->whereDate('date', '<', $startOfMonth))
//                 ->selectRaw('SUM(debit) - SUM(credit) as balance')
//                 ->value('balance') ?? 0);
//         }

//         $expenseAccounts = Account::where(function ($q) {
//             $q->where('code', 'LIKE', '7%')->orWhere('code', 'LIKE', '8%');
//         })->where('is_header', false)->orderBy('code', 'asc')->get();

//         $incomeAccounts = Account::where(function ($q) {
//             $q->where('code', 'LIKE', '4%')->orWhere('code', 'LIKE', '9%');
//         })->where('is_header', false)->orderBy('code', 'asc')->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'banks'               => $banks,
//                 'selectedBank'        => $selectedBank,
//                 'selectedMonth'       => $selectedMonth,
//                 'entries'             => $entries,
//                 'systemBalance'       => $systemBalance,
//                 'beginningReconciled' => $beginningReconciled,
//                 'expenseAccounts'     => $expenseAccounts,
//                 'incomeAccounts'      => $incomeAccounts,
//                 'permissions'         => [
//                     'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
//                     'can_update' => CompanySetting::canAction('U', 'Kas & Bank'),
//                 ],
//             ],
//         ]);
//     }

//     // POST /api/web/journals/reconciliation/save
//     public function saveReconciliation(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Kas & Bank')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin menyimpan rekonsiliasi.'], 403);
//         }

//         $validated = $request->validate([
//             'account_code' => 'required|exists:accounts,code',
//             'month'        => 'required|string',
//             'entry_ids'    => 'nullable|array',
//             'entry_ids.*'  => 'integer',
//         ]);

//         $year  = (int) substr($validated['month'], 0, 4);
//         $month = (int) substr($validated['month'], 5, 2);

//         DB::beginTransaction();
//         try {
//             $entriesInMonth = JournalEntry::where('account_code', $validated['account_code'])
//                 ->whereHas('journal', fn($q) => $q->whereYear('date', $year)->whereMonth('date', $month))
//                 ->pluck('id');

//             JournalEntry::whereIn('id', $entriesInMonth)->update(['is_reconciled' => 0]);

//             if (!empty($validated['entry_ids'])) {
//                 JournalEntry::whereIn('id', $validated['entry_ids'])
//                     ->whereIn('id', $entriesInMonth)
//                     ->update(['is_reconciled' => 1]);
//             }

//             DB::commit();
//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Hebat! Data Rekonsiliasi Bank bulan ini berhasil dicocokkan dan disimpan.',
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan rekonsiliasi: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/journals/reconciliation/adjust
//     public function reconciliationAdjust(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Kas & Bank')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah penyesuaian bank.'], 403);
//         }

//         $validated = $request->validate([
//             'date'             => 'required|date',
//             'bank_code'        => 'required|exists:accounts,code',
//             'adj_account_code' => 'required|exists:accounts,code',
//             'type'             => 'required|in:in,out',
//             'amount'           => 'required|numeric|min:1',
//             'description'      => 'required|string',
//         ]);

//         DB::beginTransaction();
//         try {
//             $jCode = 'ADJ-BNK-' . Carbon::parse($validated['date'])->format('YmdHis');
//             $journal = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => '[Rekonsiliasi] ' . $validated['description'],
//                 'reference_no' => $jCode,
//             ]);

//             if ($validated['type'] === 'in') {
//                 JournalEntry::create([
//                     'journal_id'    => $journal->id,
//                     'account_code'  => $validated['bank_code'],
//                     'debit'         => $validated['amount'],
//                     'credit'        => 0,
//                     'is_reconciled' => 1,
//                 ]);
//                 JournalEntry::create([
//                     'journal_id'   => $journal->id,
//                     'account_code' => $validated['adj_account_code'],
//                     'debit'        => 0,
//                     'credit'       => $validated['amount'],
//                 ]);
//             } else {
//                 JournalEntry::create([
//                     'journal_id'   => $journal->id,
//                     'account_code' => $validated['adj_account_code'],
//                     'debit'        => $validated['amount'],
//                     'credit'       => 0,
//                 ]);
//                 JournalEntry::create([
//                     'journal_id'    => $journal->id,
//                     'account_code'  => $validated['bank_code'],
//                     'debit'         => 0,
//                     'credit'        => $validated['amount'],
//                     'is_reconciled' => 1,
//                 ]);
//             }

//             DB::commit();
//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Jurnal Penyesuaian berhasil ditambahkan dan otomatis terekonsiliasi.',
//                 'data'    => $journal->load('entries'),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menambah penyesuaian: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/journals/ledger?account_code=...&start_date=...&end_date=...
//     public function ledger(Request $request): JsonResponse
//     {
//         $accounts = Account::where('is_header', false)->orderBy('code', 'asc')->get();

//         $selectedAccountCode = $request->query('account_code');
//         $startDate           = $request->query('start_date', Carbon::now()->startOfMonth()->toDateString());
//         $endDate             = $request->query('end_date', Carbon::now()->endOfMonth()->toDateString());

//         $entries          = collect();
//         $beginningBalance = 0.0;
//         $selectedAccount  = null;

//         if ($selectedAccountCode) {
//             $selectedAccount = Account::where('code', $selectedAccountCode)->first();

//             if ($selectedAccount) {
//                 $prevEntries = JournalEntry::where('account_code', $selectedAccountCode)
//                     ->whereHas('journal', fn($q) => $q->whereDate('date', '<', $startDate))
//                     ->get();

//                 $prevDebit  = (float) $prevEntries->sum('debit');
//                 $prevKredit = (float) $prevEntries->sum('credit');

//                 $beginningBalance = $selectedAccount->normal_balance === 'K'
//                     ? ($prevKredit - $prevDebit)
//                     : ($prevDebit - $prevKredit);

//                 $entries = JournalEntry::with('journal')
//                     ->where('account_code', $selectedAccountCode)
//                     ->whereHas('journal', fn($q) => $q->whereBetween('date', [$startDate, $endDate]))
//                     ->get()
//                     ->sortBy(fn($e) => ($e->journal->date ?? '') . '-' . str_pad((string) $e->journal_id, 10, '0', STR_PAD_LEFT))
//                     ->map(fn($e) => [
//                         'id'         => $e->id,
//                         'journal_id' => $e->journal_id,
//                         'debit'      => (float) $e->debit,
//                         'credit'     => (float) $e->credit,
//                         'journal'    => $e->journal ? [
//                             'date'         => $e->journal->date,
//                             'reference_no' => $e->journal->reference_no,
//                             'description'  => $e->journal->description,
//                         ] : null,
//                     ])
//                     ->values();
//             }
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'accounts'            => $accounts,
//                 'selectedAccountCode' => $selectedAccountCode,
//                 'selectedAccount'     => $selectedAccount,
//                 'startDate'           => $startDate,
//                 'endDate'             => $endDate,
//                 'entries'             => $entries,
//                 'beginningBalance'    => $beginningBalance,
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\CompanySetting;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class JournalController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_journals_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_journals_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::forget('api_web_dashboard_v2');
//     }

//     private function getBankAccounts()
//     {
//         return Account::where(function ($query) {
//             $query->where('code', 'LIKE', '10%')
//                 ->orWhere('code', 'LIKE', '11%');
//         })
//             ->where('is_header', false)
//             ->orderBy('code', 'asc')
//             ->get(['code', 'name']);
//     }

//     private function fetchBankJournals(string $accountCode, string $startDate, string $endDate): array
//     {
//         $saldoAwal  = 0.0;
//         $endNextDay = $endDate !== '' ? Carbon::parse($endDate)->addDay()->toDateString() : '';

//         if ($startDate !== '') {
//             $saldoAwal = (float) (DB::table('journal_entries')
//                 ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                 ->where('journal_entries.account_code', $accountCode)
//                 ->where('journals.date', '<', $startDate)
//                 ->selectRaw('COALESCE(SUM(journal_entries.debit) - SUM(journal_entries.credit), 0) as balance')
//                 ->value('balance') ?? 0);
//         }

//         // Ambil hanya ID jurnal yang masuk dalam rentang tanggal terpilih
//         $journalIDs = DB::table('journal_entries')
//             ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//             ->where('journal_entries.account_code', $accountCode)
//             ->when($startDate !== '', fn($q) => $q->where('journals.date', '>=', $startDate))
//             ->when($endNextDay !== '', fn($q) => $q->where('journals.date', '<', $endNextDay))
//             ->distinct()
//             ->pluck('journals.id');

//         if ($journalIDs->isEmpty()) {
//             return ['saldoAwal' => $saldoAwal, 'journals' => collect()];
//         }

//         $journals = Journal::with([
//             'entries:id,journal_id,account_code,debit,credit',
//             'entries.account:code,name',
//         ])
//             ->whereIn('id', $journalIDs)
//             ->orderBy('date', 'asc')
//             ->orderBy('id', 'asc')
//             ->get(['id', 'date', 'description', 'reference_no'])
//             ->map(function ($j) {
//                 return [
//                     'id'           => (int) $j->id,
//                     'date'         => $j->date,
//                     'description'  => $j->description,
//                     'reference_no' => $j->reference_no,
//                     'entries'      => $j->entries->map(fn($e) => [
//                         'id'           => (int) $e->id,
//                         'account_code' => $e->account_code,
//                         'debit'        => (float) $e->debit,
//                         'credit'       => (float) $e->credit,
//                         'account'      => $e->account ? [
//                             'code' => $e->account->code,
//                             'name' => $e->account->name,
//                         ] : null,
//                     ])->values(),
//                 ];
//             })
//             ->values();

//         return ['saldoAwal' => $saldoAwal, 'journals' => $journals];
//     }

//     // GET /api/web/journals?account_code=...&start_date=...&end_date=...
//     public function index(Request $request): JsonResponse
//     {
//         $accountCode = trim((string) $request->query('account_code', ''));
//         $startDate   = trim((string) $request->query('start_date', ''));
//         $endDate     = trim((string) $request->query('end_date', ''));

//         $key = $this->cacheKey('index_' . md5("{$accountCode}|{$startDate}|{$endDate}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($accountCode, $startDate, $endDate) {
//             $banks     = $this->getBankAccounts();
//             $saldoAwal = 0.0;
//             $journals  = collect();

//             if ($accountCode !== '') {
//                 $result    = $this->fetchBankJournals($accountCode, $startDate, $endDate);
//                 $saldoAwal = $result['saldoAwal'];
//                 $journals  = $result['journals'];
//             }

//             return [
//                 'banks'       => $banks,
//                 'journals'    => $journals,
//                 'accountCode' => $accountCode !== '' ? $accountCode : null,
//                 'startDate'   => $startDate !== '' ? $startDate : null,
//                 'endDate'     => $endDate !== '' ? $endDate : null,
//                 'saldoAwal'   => $saldoAwal,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/journals
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'                   => 'required|date',
//             'description'            => 'required|string',
//             'reference_no'           => 'nullable|string',
//             'entries'                => 'required|array|min:2',
//             'entries.*.account_code' => 'required|exists:accounts,code',
//             'entries.*.debit'        => 'nullable|numeric|min:0',
//             'entries.*.credit'       => 'nullable|numeric|min:0',
//         ]);

//         $totalDebit  = 0.0;
//         $totalCredit = 0.0;
//         foreach ($validated['entries'] as $entry) {
//             $totalDebit  += (float) ($entry['debit'] ?? 0);
//             $totalCredit += (float) ($entry['credit'] ?? 0);
//         }

//         if (abs($totalDebit - $totalCredit) > 0.01) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal: Total Debit harus sama dengan Total Kredit!',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $journal = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => $validated['description'],
//                 'reference_no' => $validated['reference_no'] ?? '',
//             ]);

//             $rows = [];
//             foreach ($validated['entries'] as $entry) {
//                 $d = (float) ($entry['debit'] ?? 0);
//                 $c = (float) ($entry['credit'] ?? 0);
//                 if ($d > 0 || $c > 0) {
//                     $rows[] = [
//                         'journal_id'   => $journal->id,
//                         'account_code' => $entry['account_code'],
//                         'debit'        => $d,
//                         'credit'       => $c,
//                     ];
//                 }
//             }

//             if (!empty($rows)) {
//                 JournalEntry::insert($rows);
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Jurnal Manual berhasil disimpan.',
//                 'data'    => $journal->load(['entries:id,journal_id,account_code,debit,credit', 'entries.account:code,name']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan transaksi jurnal: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/journals/export?account_code=...&start_date=...&end_date=...&type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $accountCode = trim((string) $request->query('account_code', ''));
//         $startDate   = trim((string) $request->query('start_date', ''));
//         $endDate     = trim((string) $request->query('end_date', ''));
//         $type        = $request->query('type', 'internal');
//         $format      = $request->query('format', 'json');

//         if ($accountCode === '') {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Pilih rekening bank terlebih dahulu.',
//             ], 422);
//         }

//         $bank      = Account::where('code', $accountCode)->firstOrFail(['code', 'name']);
//         $result    = $this->fetchBankJournals($accountCode, $startDate, $endDate);
//         $saldoAwal = $result['saldoAwal'];
//         $journals  = $result['journals'];

//         $reportName = $type === 'pajak'
//             ? 'LAPORAN MUTASI BANK (PAJAK)'
//             : 'LAPORAN MUTASI BANK (INTERNAL)';

//         if ($format === 'csv') {
//             $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $bank->name);
//             $headers  = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=Mutasi_{$type}_{$safeName}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($journals, $bank, $saldoAwal, $reportName, $startDate, $endDate) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="9" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="9" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="9"></td></tr>';
//                 echo '<tr><td colspan="2"><strong>Buku Besar Akun:</strong></td><td colspan="7">' . e($bank->name) . ' (' . e($bank->code) . ')</td></tr>';
//                 $tglAwal  = $startDate !== '' ? Carbon::parse($startDate)->format('d/m/Y') : 'Awal';
//                 $tglAkhir = $endDate !== '' ? Carbon::parse($endDate)->format('d/m/Y') : 'Akhir';
//                 echo '<tr><td colspan="2"><strong>Periode:</strong></td><td colspan="7">' . $tglAwal . ' s/d ' . $tglAkhir . '</td></tr>';
//                 echo '<tr><td colspan="9"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #f1f5f9;"><tr>';
//                 echo '<th style="padding:8px; text-align:center;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center;">Tanggal</th>';
//                 echo '<th style="padding:8px; text-align:center;">Uraian / Keterangan</th>';
//                 echo '<th style="padding:8px; text-align:center;">No. AKUN</th>';
//                 echo '<th style="padding:8px; text-align:center;">DEBET</th>';
//                 echo '<th style="padding:8px; text-align:center;">KREDIT</th>';
//                 echo '<th style="padding:8px; text-align:center;">SISA SALDO</th>';
//                 echo '<th style="padding:8px; background-color: #ffffff; border:none;"></th>';
//                 echo '<th style="padding:8px; text-align:center;">KETERANGAN / LAWAN</th>';
//                 echo '</tr></thead><tbody>';

//                 $runningBalance = $saldoAwal;
//                 $rowNumber      = 1;

//                 if ($startDate !== '') {
//                     $color  = $runningBalance < 0 ? '#dc2626' : '#1d4ed8';
//                     $salStr = $runningBalance < 0
//                         ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
//                         : 'Rp ' . number_format($runningBalance, 0, ',', '.');

//                     echo '<tr style="background-color: #eff6ff;">';
//                     echo '<td style="padding:8px; text-align:center; color: #94a3b8;">-</td>';
//                     echo '<td style="padding:8px; text-align:center; color: #475569;">' . Carbon::parse($startDate)->format('d-M-Y') . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold; color: #1e40af;">SALDO AWAL (Pindahan)</td>';
//                     echo '<td></td><td></td><td></td>';
//                     echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $color . ';">' . $salStr . '</td>';
//                     echo '<td style="background-color: #ffffff; border:none;"></td>';
//                     echo '<td style="padding:8px; text-align:center; color: #64748b; font-style: italic;">Akumulasi historis</td>';
//                     echo '</tr>';
//                 }

//                 foreach ($journals as $journal) {
//                     foreach ($journal['entries'] as $entry) {
//                         $isBankRow = ($entry['account_code'] == $bank->code);
//                         if ($isBankRow) {
//                             $runningBalance += ($entry['debit'] - $entry['credit']);
//                         }

//                         $desc = $journal['description'];
//                         if (!empty($journal['reference_no']) && strpos($journal['description'], $journal['reference_no']) === false) {
//                             $desc .= ' - ' . $journal['reference_no'];
//                         }

//                         $debit    = $entry['debit'] > 0 ? 'Rp ' . number_format($entry['debit'], 0, ',', '.') : '';
//                         $credit   = $entry['credit'] > 0 ? 'Rp ' . number_format($entry['credit'], 0, ',', '.') : '';
//                         $balColor = $runningBalance < 0 ? '#dc2626' : '#2563eb';
//                         $balStr   = '';
//                         if ($isBankRow) {
//                             $balStr = $runningBalance < 0
//                                 ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
//                                 : 'Rp ' . number_format($runningBalance, 0, ',', '.');
//                         }
//                         $lawanName = $entry['account']['name'] ?? 'Tanpa Keterangan';

//                         echo '<tr>';
//                         echo '<td style="padding:8px; text-align:center;">' . $rowNumber++ . '</td>';
//                         echo '<td style="padding:8px; text-align:center;">' . Carbon::parse($journal['date'])->format('d-M-Y') . '</td>';
//                         echo '<td style="padding:8px;">' . e($desc) . '</td>';
//                         echo '<td style="padding:8px; text-align:center; font-weight:bold;">' . e($entry['account_code']) . '</td>';
//                         echo '<td style="padding:8px; text-align:right;">' . $debit . '</td>';
//                         echo '<td style="padding:8px; text-align:right;">' . $credit . '</td>';
//                         echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $balColor . ';">' . $balStr . '</td>';
//                         echo '<td style="background-color: #ffffff; border:none;"></td>';
//                         echo '<td style="padding:8px; text-align:center; color: #475569;">' . e($lawanName) . '</td>';
//                         echo '</tr>';
//                     }
//                 }
//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'bank'       => $bank,
//                 'saldoAwal'  => $saldoAwal,
//                 'startDate'  => $startDate !== '' ? $startDate : null,
//                 'endDate'    => $endDate !== '' ? $endDate : null,
//                 'journals'   => $journals,
//             ],
//         ]);
//     }

//     // GET /api/web/journals/reconciliation?account_code=...&month=YYYY-MM
//     public function reconciliation(Request $request): JsonResponse
//     {
//         $selectedBank  = trim((string) $request->query('account_code', ''));
//         $selectedMonth = trim((string) $request->query('month', date('Y-m')));

//         $key = $this->cacheKey('recon_' . md5("{$selectedBank}|{$selectedMonth}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         // Cache data non-user-specific selama 60 detik
//         $cached = Cache::remember($key, now()->addSeconds(60), function () use ($selectedBank, $selectedMonth) {
//             // 1 query tunggal untuk seluruh akun Bank (10%,11%), Beban (7%,8%), & Pendapatan (4%,9%)
//             $allAccounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '10%')
//                         ->orWhere('code', 'LIKE', '11%')
//                         ->orWhere('code', 'LIKE', '7%')
//                         ->orWhere('code', 'LIKE', '8%')
//                         ->orWhere('code', 'LIKE', '4%')
//                         ->orWhere('code', 'LIKE', '9%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $banks = $allAccounts
//                 ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
//                 ->values();

//             $expenseAccounts = $allAccounts
//                 ->filter(fn($a) => str_starts_with($a->code, '7') || str_starts_with($a->code, '8'))
//                 ->values();

//             $incomeAccounts = $allAccounts
//                 ->filter(fn($a) => str_starts_with($a->code, '4') || str_starts_with($a->code, '9'))
//                 ->values();

//             $entries             = collect();
//             $systemBalance       = 0.0;
//             $beginningReconciled = 0.0;

//             if ($selectedBank !== '') {
//                 $year           = (int) substr($selectedMonth, 0, 4);
//                 $month          = (int) substr($selectedMonth, 5, 2);
//                 $startOfMonth   = Carbon::createFromDate($year, $month, 1)->toDateString();
//                 $nextMonthStart = Carbon::createFromDate($year, $month, 1)->addMonth()->toDateString();

//                 // 1 query JOIN untuk daftar mutasi bulan ini (langsung diurutkan di MySQL)
//                 $entries = DB::table('journal_entries')
//                     ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                     ->where('journal_entries.account_code', $selectedBank)
//                     ->where('journals.date', '>=', $startOfMonth)
//                     ->where('journals.date', '<', $nextMonthStart)
//                     ->orderBy('journals.date', 'asc')
//                     ->orderBy('journal_entries.journal_id', 'asc')
//                     ->orderBy('journal_entries.id', 'asc')
//                     ->get([
//                         'journal_entries.id',
//                         'journal_entries.journal_id',
//                         'journal_entries.debit',
//                         'journal_entries.credit',
//                         'journal_entries.is_reconciled',
//                         'journals.date as journal_date',
//                         'journals.reference_no',
//                         'journals.description',
//                     ])
//                     ->map(fn($e) => [
//                         'id'            => (int) $e->id,
//                         'journal_id'    => (int) $e->journal_id,
//                         'debit'         => (float) $e->debit,
//                         'credit'        => (float) $e->credit,
//                         'is_reconciled' => (bool) $e->is_reconciled,
//                         'journal'       => [
//                             'date'         => $e->journal_date,
//                             'reference_no' => $e->reference_no,
//                             'description'  => $e->description,
//                         ],
//                     ])
//                     ->values();

//                 // 1 query agregasi tunggal untuk systemBalance + beginningReconciled sekaligus
//                 $balances = DB::table('journal_entries')
//                     ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                     ->where('journal_entries.account_code', $selectedBank)
//                     ->where('journals.date', '<', $nextMonthStart)
//                     ->selectRaw(
//                         'COALESCE(SUM(journal_entries.debit) - SUM(journal_entries.credit), 0) as system_balance, ' .
//                         'COALESCE(SUM(CASE WHEN journals.date < ? AND journal_entries.is_reconciled = 1 THEN journal_entries.debit - journal_entries.credit ELSE 0 END), 0) as beginning_reconciled',
//                         [$startOfMonth]
//                     )
//                     ->first();

//                 $systemBalance       = (float) ($balances->system_balance ?? 0);
//                 $beginningReconciled = (float) ($balances->beginning_reconciled ?? 0);
//             }

//             return [
//                 'banks'               => $banks,
//                 'selectedBank'        => $selectedBank !== '' ? $selectedBank : null,
//                 'selectedMonth'       => $selectedMonth,
//                 'entries'             => $entries,
//                 'systemBalance'       => $systemBalance,
//                 'beginningReconciled' => $beginningReconciled,
//                 'expenseAccounts'     => $expenseAccounts,
//                 'incomeAccounts'      => $incomeAccounts,
//             ];
//         });

//         // Permission dihitung di luar cache agar akurat per role user
//         $cached['permissions'] = [
//             'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
//             'can_update' => CompanySetting::canAction('U', 'Kas & Bank'),
//         ];

//         return response()->json([
//             'status' => 'success',
//             'data'   => $cached,
//         ]);
//     }

//     // POST /api/web/journals/reconciliation/save
//     public function saveReconciliation(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Kas & Bank')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin menyimpan rekonsiliasi.'], 403);
//         }

//         $validated = $request->validate([
//             'account_code' => 'required|exists:accounts,code',
//             'month'        => 'required|string',
//             'entry_ids'    => 'nullable|array',
//             'entry_ids.*'  => 'integer',
//         ]);

//         $year           = (int) substr($validated['month'], 0, 4);
//         $month          = (int) substr($validated['month'], 5, 2);
//         $startOfMonth   = Carbon::createFromDate($year, $month, 1)->toDateString();
//         $nextMonthStart = Carbon::createFromDate($year, $month, 1)->addMonth()->toDateString();

//         DB::beginTransaction();
//         try {
//             $entriesInMonth = DB::table('journal_entries')
//                 ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                 ->where('journal_entries.account_code', $validated['account_code'])
//                 ->where('journals.date', '>=', $startOfMonth)
//                 ->where('journals.date', '<', $nextMonthStart)
//                 ->pluck('journal_entries.id')
//                 ->all();

//             if (!empty($entriesInMonth)) {
//                 JournalEntry::whereIn('id', $entriesInMonth)->update(['is_reconciled' => 0]);

//                 $validCheckedIds = array_values(array_intersect(
//                     array_map('intval', $validated['entry_ids'] ?? []),
//                     array_map('intval', $entriesInMonth)
//                 ));

//                 if (!empty($validCheckedIds)) {
//                     JournalEntry::whereIn('id', $validCheckedIds)->update(['is_reconciled' => 1]);
//                 }
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Hebat! Data Rekonsiliasi Bank bulan ini berhasil dicocokkan dan disimpan.',
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan rekonsiliasi: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/journals/reconciliation/adjust
//     public function reconciliationAdjust(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Kas & Bank')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah penyesuaian bank.'], 403);
//         }

//         $validated = $request->validate([
//             'date'             => 'required|date',
//             'bank_code'        => 'required|exists:accounts,code',
//             'adj_account_code' => 'required|exists:accounts,code',
//             'type'             => 'required|in:in,out',
//             'amount'           => 'required|numeric|min:1',
//             'description'      => 'required|string',
//         ]);

//         DB::beginTransaction();
//         try {
//             $jCode   = 'ADJ-BNK-' . Carbon::parse($validated['date'])->format('YmdHis');
//             $journal = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => '[Rekonsiliasi] ' . $validated['description'],
//                 'reference_no' => $jCode,
//             ]);

//             if ($validated['type'] === 'in') {
//                 JournalEntry::insert([
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['bank_code'],
//                         'debit'         => $validated['amount'],
//                         'credit'        => 0,
//                         'is_reconciled' => 1,
//                     ],
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['adj_account_code'],
//                         'debit'         => 0,
//                         'credit'        => $validated['amount'],
//                         'is_reconciled' => 0,
//                     ],
//                 ]);
//             } else {
//                 JournalEntry::insert([
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['adj_account_code'],
//                         'debit'         => $validated['amount'],
//                         'credit'        => 0,
//                         'is_reconciled' => 0,
//                     ],
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['bank_code'],
//                         'debit'         => 0,
//                         'credit'        => $validated['amount'],
//                         'is_reconciled' => 1,
//                     ],
//                 ]);
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Jurnal Penyesuaian berhasil ditambahkan dan otomatis terekonsiliasi.',
//                 'data'    => $journal->load('entries:id,journal_id,account_code,debit,credit,is_reconciled'),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menambah penyesuaian: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/journals/ledger?account_code=...&start_date=...&end_date=...
//     public function ledger(Request $request): JsonResponse
//     {
//         $selectedAccountCode = trim((string) $request->query('account_code', ''));
//         $startDate           = trim((string) $request->query('start_date', Carbon::now()->startOfMonth()->toDateString()));
//         $endDate             = trim((string) $request->query('end_date', Carbon::now()->endOfMonth()->toDateString()));

//         $key = $this->cacheKey('ledger_' . md5("{$selectedAccountCode}|{$startDate}|{$endDate}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($selectedAccountCode, $startDate, $endDate) {
//             $accounts = Account::where('is_header', false)
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name', 'normal_balance']);

//             $entries          = collect();
//             $beginningBalance = 0.0;
//             $selectedAccount  = null;

//             if ($selectedAccountCode !== '') {
//                 $selectedAccount = $accounts->firstWhere('code', $selectedAccountCode)
//                     ?? Account::where('code', $selectedAccountCode)->first(['code', 'name', 'normal_balance']);

//                 if ($selectedAccount) {
//                     $endNextDay = Carbon::parse($endDate)->addDay()->toDateString();

//                     // 1 query agregasi SQL (tidak load seluruh histori ke memori PHP!)
//                     $prev = DB::table('journal_entries')
//                         ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                         ->where('journal_entries.account_code', $selectedAccountCode)
//                         ->where('journals.date', '<', $startDate)
//                         ->selectRaw('COALESCE(SUM(journal_entries.debit), 0) as total_debit, COALESCE(SUM(journal_entries.credit), 0) as total_credit')
//                         ->first();

//                     $prevDebit  = (float) ($prev->total_debit ?? 0);
//                     $prevKredit = (float) ($prev->total_credit ?? 0);

//                     $beginningBalance = $selectedAccount->normal_balance === 'K'
//                         ? ($prevKredit - $prevDebit)
//                         : ($prevDebit - $prevKredit);

//                     // 1 query JOIN + range scan + SQL ORDER BY
//                     $entries = DB::table('journal_entries')
//                         ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                         ->where('journal_entries.account_code', $selectedAccountCode)
//                         ->where('journals.date', '>=', $startDate)
//                         ->where('journals.date', '<', $endNextDay)
//                         ->orderBy('journals.date', 'asc')
//                         ->orderBy('journal_entries.journal_id', 'asc')
//                         ->orderBy('journal_entries.id', 'asc')
//                         ->get([
//                             'journal_entries.id',
//                             'journal_entries.journal_id',
//                             'journal_entries.debit',
//                             'journal_entries.credit',
//                             'journals.date as journal_date',
//                             'journals.reference_no',
//                             'journals.description',
//                         ])
//                         ->map(fn($e) => [
//                             'id'         => (int) $e->id,
//                             'journal_id' => (int) $e->journal_id,
//                             'debit'      => (float) $e->debit,
//                             'credit'     => (float) $e->credit,
//                             'journal'    => [
//                                 'date'         => $e->journal_date,
//                                 'reference_no' => $e->reference_no,
//                                 'description'  => $e->description,
//                             ],
//                         ])
//                         ->values();
//                 }
//             }

//             return [
//                 'accounts'            => $accounts,
//                 'selectedAccountCode' => $selectedAccountCode !== '' ? $selectedAccountCode : null,
//                 'selectedAccount'     => $selectedAccount,
//                 'startDate'           => $startDate,
//                 'endDate'             => $endDate,
//                 'entries'             => $entries,
//                 'beginningBalance'    => $beginningBalance,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\CompanySetting;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class JournalController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_journals_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_journals_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         if (Cache::has('api_web_accounts_ver')) {
//             Cache::put('api_web_accounts_ver', (int) Cache::get('api_web_accounts_ver', 1) + 1, now()->addDays(7));
//         }
//         Cache::forget('api_web_dashboard_v2');
//     }

//     private function getBankAccounts()
//     {
//         return Account::where(function ($query) {
//             $query->where('code', 'LIKE', '10%')
//                 ->orWhere('code', 'LIKE', '11%');
//         })
//             ->where('is_header', false)
//             ->orderBy('code', 'asc')
//             ->get(['code', 'name']);
//     }

//     private function fetchBankJournals(string $accountCode, string $startDate, string $endDate): array
//     {
//         $saldoAwal  = 0.0;
//         $endNextDay = $endDate !== '' ? Carbon::parse($endDate)->addDay()->toDateString() : '';

//         if ($startDate !== '') {
//             $saldoAwal = (float) (DB::table('journal_entries')
//                 ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                 ->where('journal_entries.account_code', $accountCode)
//                 ->where('journals.date', '<', $startDate)
//                 ->selectRaw('COALESCE(SUM(journal_entries.debit) - SUM(journal_entries.credit), 0) as balance')
//                 ->value('balance') ?? 0);
//         }

//         $journalIDs = DB::table('journal_entries')
//             ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//             ->where('journal_entries.account_code', $accountCode)
//             ->when($startDate !== '', fn($q) => $q->where('journals.date', '>=', $startDate))
//             ->when($endNextDay !== '', fn($q) => $q->where('journals.date', '<', $endNextDay))
//             ->distinct()
//             ->pluck('journals.id');

//         if ($journalIDs->isEmpty()) {
//             return ['saldoAwal' => $saldoAwal, 'journals' => collect()];
//         }

//         // $journals = Journal::with([
//         //     'entries:id,journal_id,account_code,debit,credit',
//         //     'entries.account:code,name',
//         // ])
//         //     ->whereIn('id', $journalIDs)
//         //     ->orderBy('date', 'asc')
//         //     ->orderBy('id', 'asc')
//         //     ->get(['id', 'date', 'description', 'reference_no'])
//         //     ->map(function ($j) {
//         //         return [
//         //             'id'           => (int) $j->id,
//         //             'date'         => $j->date,
//         //             'description'  => $j->description,
//         //             'reference_no' => $j->reference_no,
//         //             'entries'      => $j->entries->map(fn($e) => [
//         //                 'id'           => (int) $e->id,
//         //                 'account_code' => $e->account_code,
//         //                 'debit'        => (float) $e->debit,
//         //                 'credit'       => (float) $e->credit,
//         //                 'account'      => $e->account ? [
//         //                     'code' => $e->account->code,
//         //                     'name' => $e->account->name,
//         //                 ] : null,
//         //             ])->values(),
//         //         ];
//         //     })
//         //     ->values();

//         $journals = Journal::with([
//             'entries:id,journal_id,account_code,debit,credit,is_reconciled',
//             'entries.account:code,name,normal_balance',
//         ])
//             ->whereIn('id', $journalIDs)
//             ->orderBy('date', 'asc')
//             ->orderBy('id', 'asc')
//             ->get(['id', 'date', 'description', 'reference_no'])
//             ->map(function ($j) {
//                 return [
//                     'id'           => (int) $j->id,
//                     'date'         => $j->date,
//                     'description'  => $j->description,
//                     'reference_no' => $j->reference_no,
//                     'entries'      => $j->entries->map(fn($e) => [
//                         'id'            => (int) $e->id,
//                         'account_code'  => $e->account_code,
//                         'debit'         => (float) $e->debit,
//                         'credit'        => (float) $e->credit,
//                         'is_reconciled' => (bool) ($e->is_reconciled ?? false),
//                         'account'       => $e->account ? [
//                             'code'           => $e->account->code,
//                             'name'           => $e->account->name,
//                             'normal_balance' => $e->account->normal_balance,
//                         ] : null,
//                     ])->values(),
//                 ];
//             })
//             ->values();

//         return ['saldoAwal' => $saldoAwal, 'journals' => $journals];
//     }

//     // GET /api/web/journals?account_code=...&start_date=...&end_date=...
//     public function index(Request $request): JsonResponse
//     {
//         $accountCode = trim((string) $request->query('account_code', ''));
//         $startDate   = trim((string) $request->query('start_date', ''));
//         $endDate     = trim((string) $request->query('end_date', ''));

//         $key = $this->cacheKey('index_v2_' . md5("{$accountCode}|{$startDate}|{$endDate}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($accountCode, $startDate, $endDate) {
//             $banks     = $this->getBankAccounts();
//             $saldoAwal = 0.0;
//             $journals  = collect();

//             if ($accountCode !== '') {
//                 $result    = $this->fetchBankJournals($accountCode, $startDate, $endDate);
//                 $saldoAwal = $result['saldoAwal'];
//                 $journals  = $result['journals'];
//             }

//             return [
//                 'banks'       => $banks,
//                 'journals'    => $journals,
//                 'accountCode' => $accountCode !== '' ? $accountCode : null,
//                 'startDate'   => $startDate !== '' ? $startDate : null,
//                 'endDate'     => $endDate !== '' ? $endDate : null,
//                 'saldoAwal'   => $saldoAwal,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/journals/memorial?start_date=...&end_date=...&scope=memorial|all
//     public function memorialIndex(Request $request): JsonResponse
//     {
//         $startDate = trim((string) $request->query('start_date', ''));
//         $endDate   = trim((string) $request->query('end_date', ''));
//         $scope     = $request->query('scope', 'memorial') === 'all' ? 'all' : 'memorial';

//         $key = $this->cacheKey('memorial_v2_' . md5("{$scope}|{$startDate}|{$endDate}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($startDate, $endDate, $scope) {
//             $accounts = Account::where('is_header', false)
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name', 'normal_balance']);

//             $endNextDay = $endDate !== '' ? Carbon::parse($endDate)->addDay()->toDateString() : '';

//             // $query = Journal::with([
//             //     'entries:id,journal_id,account_code,debit,credit',
//             //     'entries.account:code,name',
//             // ])
//             //     ->select(['id', 'date', 'description', 'reference_no'])
//             //     ->when($scope === 'memorial', function ($q) {
//             //         $q->where(function ($sub) {
//             //             $sub->where('reference_no', 'LIKE', 'MEM-%')
//             //                 ->orWhere('reference_no', 'LIKE', 'JU-%')
//             //                 ->orWhere('reference_no', 'LIKE', 'OB-%');
//             //         });
//             //     })
//             //     ->when($startDate !== '', fn($q) => $q->where('date', '>=', $startDate))
//             //     ->when($endNextDay !== '', fn($q) => $q->where('date', '<', $endNextDay))
//             //     ->orderByDesc('date')
//             //     ->orderByDesc('id');

//             // if ($startDate === '' && $endDate === '') {
//             //     $query->limit(200);
//             // }

//             // $journals = $query->get()->map(function ($j) {
//             //     $entries = $j->entries->map(fn($e) => [
//             //         'id'           => (int) $e->id,
//             //         'account_code' => $e->account_code,
//             //         'debit'        => (float) $e->debit,
//             //         'credit'       => (float) $e->credit,
//             //         'account'      => $e->account ? [
//             //             'code' => $e->account->code,
//             //             'name' => $e->account->name,
//             //         ] : null,
//             //     ])->values();

//             //     return [
//             //         'id'           => (int) $j->id,
//             //         'date'         => $j->date,
//             //         'description'  => $j->description,
//             //         'reference_no' => $j->reference_no,
//             //         'total_debit'  => (float) $entries->sum('debit'),
//             //         'total_credit' => (float) $entries->sum('credit'),
//             //         'entries'      => $entries,
//             //     ];
//             // })->values();

//             $query = Journal::with([
//                 'entries:id,journal_id,account_code,debit,credit,is_reconciled',
//                 'entries.account:code,name,normal_balance',
//             ])
//                 ->select(['id', 'date', 'description', 'reference_no'])
//                 ->when($scope === 'memorial', function ($q) {
//                     $q->where(function ($sub) {
//                         $sub->where('reference_no', 'LIKE', 'MEM-%')
//                             ->orWhere('reference_no', 'LIKE', 'JU-%')
//                             ->orWhere('reference_no', 'LIKE', 'OB-%');
//                     });
//                 })
//                 ->when($startDate !== '', fn($q) => $q->where('date', '>=', $startDate))
//                 ->when($endNextDay !== '', fn($q) => $q->where('date', '<', $endNextDay))
//                 ->orderByDesc('date')
//                 ->orderByDesc('id');

//             if ($startDate === '' && $endDate === '') {
//                 $query->limit(200);
//             }

//             $journals = $query->get()->map(function ($j) {
//                 $entries = $j->entries->map(fn($e) => [
//                     'id'            => (int) $e->id,
//                     'account_code'  => $e->account_code,
//                     'debit'         => (float) $e->debit,
//                     'credit'        => (float) $e->credit,
//                     'is_reconciled' => (bool) ($e->is_reconciled ?? false),
//                     'account'       => $e->account ? [
//                         'code'           => $e->account->code,
//                         'name'           => $e->account->name,
//                         'normal_balance' => $e->account->normal_balance,
//                     ] : null,
//                 ])->values();

//                 return [
//                     'id'           => (int) $j->id,
//                     'date'         => $j->date,
//                     'description'  => $j->description,
//                     'reference_no' => $j->reference_no,
//                     'total_debit'  => (float) $entries->sum('debit'),
//                     'total_credit' => (float) $entries->sum('credit'),
//                     'entries'      => $entries,
//                 ];
//             })->values();

//             return [
//                 'accounts' => $accounts,
//                 'journals' => $journals,
//                 'scope'    => $scope,
//             ];
//         });

//         $payload['permissions'] = [
//             'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
//         ];

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/journals
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Kas & Bank')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat jurnal.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'date'                   => 'required|date',
//             'description'            => 'required|string|max:500',
//             'reference_no'           => 'nullable|string|max:100',
//             'is_memorial'            => 'nullable|boolean',
//             'entries'                => 'required|array|min:2',
//             'entries.*.account_code' => 'required|exists:accounts,code',
//             'entries.*.debit'        => 'nullable|numeric|min:0',
//             'entries.*.credit'       => 'nullable|numeric|min:0',
//         ]);

//         $totalDebit  = 0.0;
//         $totalCredit = 0.0;
//         $validRows   = [];

//         foreach ($validated['entries'] as $entry) {
//             $d = (float) ($entry['debit'] ?? 0);
//             $c = (float) ($entry['credit'] ?? 0);

//             if ($d > 0 && $c > 0) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Gagal: Satu baris akun hanya boleh diisi Debit ATAU Kredit, tidak keduanya.',
//                 ], 422);
//             }

//             if ($d > 0 || $c > 0) {
//                 $totalDebit  += $d;
//                 $totalCredit += $c;
//                 $validRows[]  = [
//                     'account_code' => $entry['account_code'],
//                     'debit'        => $d,
//                     'credit'       => $c,
//                 ];
//             }
//         }

//         if (count($validRows) < 2 || $totalDebit <= 0) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal: Minimal harus terdapat 2 baris akun aktif dengan nominal lebih dari 0.',
//             ], 422);
//         }

//         if (abs($totalDebit - $totalCredit) > 0.01) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal: Total Debit harus sama dengan Total Kredit!',
//             ], 422);
//         }

//         $refNo      = trim((string) ($validated['reference_no'] ?? ''));
//         $isMemorial = (bool) ($validated['is_memorial'] ?? false);

//         if ($isMemorial && $refNo === '') {
//             $refNo = 'MEM-' . Carbon::parse($validated['date'])->format('Ymd') . '-' . Carbon::now()->format('His');
//         }

//         DB::beginTransaction();
//         try {
//             $journal = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => trim($validated['description']),
//                 'reference_no' => $refNo,
//             ]);

//             $insertRows = array_map(fn($row) => [
//                 'journal_id'   => $journal->id,
//                 'account_code' => $row['account_code'],
//                 'debit'        => $row['debit'],
//                 'credit'       => $row['credit'],
//             ], $validRows);

//             JournalEntry::insert($insertRows);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $isMemorial
//                     ? "Jurnal Umum / Memorial ({$refNo}) berhasil disimpan."
//                     : 'Jurnal Manual berhasil disimpan.',
//                 'data'    => $journal->load([
//                     'entries:id,journal_id,account_code,debit,credit',
//                     'entries.account:code,name',
//                 ]),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan transaksi jurnal: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/journals/export?account_code=...&start_date=...&end_date=...&type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $accountCode = trim((string) $request->query('account_code', ''));
//         $startDate   = trim((string) $request->query('start_date', ''));
//         $endDate     = trim((string) $request->query('end_date', ''));
//         $type        = $request->query('type', 'internal');
//         $format      = $request->query('format', 'json');

//         if ($accountCode === '') {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Pilih rekening bank terlebih dahulu.',
//             ], 422);
//         }

//         $bank      = Account::where('code', $accountCode)->firstOrFail(['code', 'name']);
//         $result    = $this->fetchBankJournals($accountCode, $startDate, $endDate);
//         $saldoAwal = $result['saldoAwal'];
//         $journals  = $result['journals'];

//         $reportName = $type === 'pajak'
//             ? 'LAPORAN MUTASI BANK (PAJAK)'
//             : 'LAPORAN MUTASI BANK (INTERNAL)';

//         if ($format === 'csv') {
//             $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $bank->name);
//             $headers  = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=Mutasi_{$type}_{$safeName}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($journals, $bank, $saldoAwal, $reportName, $startDate, $endDate) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="9" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="9" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="9"></td></tr>';
//                 echo '<tr><td colspan="2"><strong>Buku Besar Akun:</strong></td><td colspan="7">' . e($bank->name) . ' (' . e($bank->code) . ')</td></tr>';
//                 $tglAwal  = $startDate !== '' ? Carbon::parse($startDate)->format('d/m/Y') : 'Awal';
//                 $tglAkhir = $endDate !== '' ? Carbon::parse($endDate)->format('d/m/Y') : 'Akhir';
//                 echo '<tr><td colspan="2"><strong>Periode:</strong></td><td colspan="7">' . $tglAwal . ' s/d ' . $tglAkhir . '</td></tr>';
//                 echo '<tr><td colspan="9"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #f1f5f9;"><tr>';
//                 echo '<th style="padding:8px; text-align:center;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center;">Tanggal</th>';
//                 echo '<th style="padding:8px; text-align:center;">Uraian / Keterangan</th>';
//                 echo '<th style="padding:8px; text-align:center;">No. AKUN</th>';
//                 echo '<th style="padding:8px; text-align:center;">DEBET</th>';
//                 echo '<th style="padding:8px; text-align:center;">KREDIT</th>';
//                 echo '<th style="padding:8px; text-align:center;">SISA SALDO</th>';
//                 echo '<th style="padding:8px; background-color: #ffffff; border:none;"></th>';
//                 echo '<th style="padding:8px; text-align:center;">KETERANGAN / LAWAN</th>';
//                 echo '</tr></thead><tbody>';

//                 $runningBalance = $saldoAwal;
//                 $rowNumber      = 1;

//                 if ($startDate !== '') {
//                     $color  = $runningBalance < 0 ? '#dc2626' : '#1d4ed8';
//                     $salStr = $runningBalance < 0
//                         ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
//                         : 'Rp ' . number_format($runningBalance, 0, ',', '.');

//                     echo '<tr style="background-color: #eff6ff;">';
//                     echo '<td style="padding:8px; text-align:center; color: #94a3b8;">-</td>';
//                     echo '<td style="padding:8px; text-align:center; color: #475569;">' . Carbon::parse($startDate)->format('d-M-Y') . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold; color: #1e40af;">SALDO AWAL (Pindahan)</td>';
//                     echo '<td></td><td></td><td></td>';
//                     echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $color . ';">' . $salStr . '</td>';
//                     echo '<td style="background-color: #ffffff; border:none;"></td>';
//                     echo '<td style="padding:8px; text-align:center; color: #64748b; font-style: italic;">Akumulasi historis</td>';
//                     echo '</tr>';
//                 }

//                 foreach ($journals as $journal) {
//                     foreach ($journal['entries'] as $entry) {
//                         $isBankRow = ($entry['account_code'] == $bank->code);
//                         if ($isBankRow) {
//                             $runningBalance += ($entry['debit'] - $entry['credit']);
//                         }

//                         $desc = $journal['description'];
//                         if (!empty($journal['reference_no']) && strpos($journal['description'], $journal['reference_no']) === false) {
//                             $desc .= ' - ' . $journal['reference_no'];
//                         }

//                         $debit    = $entry['debit'] > 0 ? 'Rp ' . number_format($entry['debit'], 0, ',', '.') : '';
//                         $credit   = $entry['credit'] > 0 ? 'Rp ' . number_format($entry['credit'], 0, ',', '.') : '';
//                         $balColor = $runningBalance < 0 ? '#dc2626' : '#2563eb';
//                         $balStr   = '';
//                         if ($isBankRow) {
//                             $balStr = $runningBalance < 0
//                                 ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
//                                 : 'Rp ' . number_format($runningBalance, 0, ',', '.');
//                         }
//                         $lawanName = $entry['account']['name'] ?? 'Tanpa Keterangan';

//                         echo '<tr>';
//                         echo '<td style="padding:8px; text-align:center;">' . $rowNumber++ . '</td>';
//                         echo '<td style="padding:8px; text-align:center;">' . Carbon::parse($journal['date'])->format('d-M-Y') . '</td>';
//                         echo '<td style="padding:8px;">' . e($desc) . '</td>';
//                         echo '<td style="padding:8px; text-align:center; font-weight:bold;">' . e($entry['account_code']) . '</td>';
//                         echo '<td style="padding:8px; text-align:right;">' . $debit . '</td>';
//                         echo '<td style="padding:8px; text-align:right;">' . $credit . '</td>';
//                         echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $balColor . ';">' . $balStr . '</td>';
//                         echo '<td style="background-color: #ffffff; border:none;"></td>';
//                         echo '<td style="padding:8px; text-align:center; color: #475569;">' . e($lawanName) . '</td>';
//                         echo '</tr>';
//                     }
//                 }
//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'bank'       => $bank,
//                 'saldoAwal'  => $saldoAwal,
//                 'startDate'  => $startDate !== '' ? $startDate : null,
//                 'endDate'    => $endDate !== '' ? $endDate : null,
//                 'journals'   => $journals,
//             ],
//         ]);
//     }

//     // GET /api/web/journals/reconciliation?account_code=...&month=YYYY-MM
//     public function reconciliation(Request $request): JsonResponse
//     {
//         $selectedBank  = trim((string) $request->query('account_code', ''));
//         $selectedMonth = trim((string) $request->query('month', date('Y-m')));

//         $key = $this->cacheKey('recon_' . md5("{$selectedBank}|{$selectedMonth}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $cached = Cache::remember($key, now()->addSeconds(60), function () use ($selectedBank, $selectedMonth) {
//             $allAccounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '10%')
//                         ->orWhere('code', 'LIKE', '11%')
//                         ->orWhere('code', 'LIKE', '7%')
//                         ->orWhere('code', 'LIKE', '8%')
//                         ->orWhere('code', 'LIKE', '4%')
//                         ->orWhere('code', 'LIKE', '9%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $banks = $allAccounts
//                 ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
//                 ->values();

//             $expenseAccounts = $allAccounts
//                 ->filter(fn($a) => str_starts_with($a->code, '7') || str_starts_with($a->code, '8'))
//                 ->values();

//             $incomeAccounts = $allAccounts
//                 ->filter(fn($a) => str_starts_with($a->code, '4') || str_starts_with($a->code, '9'))
//                 ->values();

//             $entries             = collect();
//             $systemBalance       = 0.0;
//             $beginningReconciled = 0.0;

//             if ($selectedBank !== '') {
//                 $year           = (int) substr($selectedMonth, 0, 4);
//                 $month          = (int) substr($selectedMonth, 5, 2);
//                 $startOfMonth   = Carbon::createFromDate($year, $month, 1)->toDateString();
//                 $nextMonthStart = Carbon::createFromDate($year, $month, 1)->addMonth()->toDateString();

//                 $entries = DB::table('journal_entries')
//                     ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                     ->where('journal_entries.account_code', $selectedBank)
//                     ->where('journals.date', '>=', $startOfMonth)
//                     ->where('journals.date', '<', $nextMonthStart)
//                     ->orderBy('journals.date', 'asc')
//                     ->orderBy('journal_entries.journal_id', 'asc')
//                     ->orderBy('journal_entries.id', 'asc')
//                     ->get([
//                         'journal_entries.id',
//                         'journal_entries.journal_id',
//                         'journal_entries.debit',
//                         'journal_entries.credit',
//                         'journal_entries.is_reconciled',
//                         'journals.date as journal_date',
//                         'journals.reference_no',
//                         'journals.description',
//                     ])
//                     ->map(fn($e) => [
//                         'id'            => (int) $e->id,
//                         'journal_id'    => (int) $e->journal_id,
//                         'debit'         => (float) $e->debit,
//                         'credit'        => (float) $e->credit,
//                         'is_reconciled' => (bool) $e->is_reconciled,
//                         'journal'       => [
//                             'date'         => $e->journal_date,
//                             'reference_no' => $e->reference_no,
//                             'description'  => $e->description,
//                         ],
//                     ])
//                     ->values();

//                 $balances = DB::table('journal_entries')
//                     ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                     ->where('journal_entries.account_code', $selectedBank)
//                     ->where('journals.date', '<', $nextMonthStart)
//                     ->selectRaw(
//                         'COALESCE(SUM(journal_entries.debit) - SUM(journal_entries.credit), 0) as system_balance, ' .
//                             'COALESCE(SUM(CASE WHEN journals.date < ? AND journal_entries.is_reconciled = 1 THEN journal_entries.debit - journal_entries.credit ELSE 0 END), 0) as beginning_reconciled',
//                         [$startOfMonth]
//                     )
//                     ->first();

//                 $systemBalance       = (float) ($balances->system_balance ?? 0);
//                 $beginningReconciled = (float) ($balances->beginning_reconciled ?? 0);
//             }

//             return [
//                 'banks'               => $banks,
//                 'selectedBank'        => $selectedBank !== '' ? $selectedBank : null,
//                 'selectedMonth'       => $selectedMonth,
//                 'entries'             => $entries,
//                 'systemBalance'       => $systemBalance,
//                 'beginningReconciled' => $beginningReconciled,
//                 'expenseAccounts'     => $expenseAccounts,
//                 'incomeAccounts'      => $incomeAccounts,
//             ];
//         });

//         $cached['permissions'] = [
//             'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
//             'can_update' => CompanySetting::canAction('U', 'Kas & Bank'),
//         ];

//         return response()->json([
//             'status' => 'success',
//             'data'   => $cached,
//         ]);
//     }

//     // POST /api/web/journals/reconciliation/save
//     public function saveReconciliation(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Kas & Bank')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin menyimpan rekonsiliasi.'], 403);
//         }

//         $validated = $request->validate([
//             'account_code' => 'required|exists:accounts,code',
//             'month'        => 'required|string',
//             'entry_ids'    => 'nullable|array',
//             'entry_ids.*'  => 'integer',
//         ]);

//         $year           = (int) substr($validated['month'], 0, 4);
//         $month          = (int) substr($validated['month'], 5, 2);
//         $startOfMonth   = Carbon::createFromDate($year, $month, 1)->toDateString();
//         $nextMonthStart = Carbon::createFromDate($year, $month, 1)->addMonth()->toDateString();

//         DB::beginTransaction();
//         try {
//             $entriesInMonth = DB::table('journal_entries')
//                 ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                 ->where('journal_entries.account_code', $validated['account_code'])
//                 ->where('journals.date', '>=', $startOfMonth)
//                 ->where('journals.date', '<', $nextMonthStart)
//                 ->pluck('journal_entries.id')
//                 ->all();

//             if (!empty($entriesInMonth)) {
//                 JournalEntry::whereIn('id', $entriesInMonth)->update(['is_reconciled' => 0]);

//                 $validCheckedIds = array_values(array_intersect(
//                     array_map('intval', $validated['entry_ids'] ?? []),
//                     array_map('intval', $entriesInMonth)
//                 ));

//                 if (!empty($validCheckedIds)) {
//                     JournalEntry::whereIn('id', $validCheckedIds)->update(['is_reconciled' => 1]);
//                 }
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Hebat! Data Rekonsiliasi Bank bulan ini berhasil dicocokkan dan disimpan.',
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan rekonsiliasi: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/journals/reconciliation/adjust
//     public function reconciliationAdjust(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Kas & Bank')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah penyesuaian bank.'], 403);
//         }

//         $validated = $request->validate([
//             'date'             => 'required|date',
//             'bank_code'        => 'required|exists:accounts,code',
//             'adj_account_code' => 'required|exists:accounts,code',
//             'type'             => 'required|in:in,out',
//             'amount'           => 'required|numeric|min:1',
//             'description'      => 'required|string',
//         ]);

//         DB::beginTransaction();
//         try {
//             $jCode   = 'ADJ-BNK-' . Carbon::parse($validated['date'])->format('YmdHis');
//             $journal = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => '[Rekonsiliasi] ' . $validated['description'],
//                 'reference_no' => $jCode,
//             ]);

//             if ($validated['type'] === 'in') {
//                 JournalEntry::insert([
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['bank_code'],
//                         'debit'         => $validated['amount'],
//                         'credit'        => 0,
//                         'is_reconciled' => 1,
//                     ],
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['adj_account_code'],
//                         'debit'         => 0,
//                         'credit'        => $validated['amount'],
//                         'is_reconciled' => 0,
//                     ],
//                 ]);
//             } else {
//                 JournalEntry::insert([
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['adj_account_code'],
//                         'debit'         => $validated['amount'],
//                         'credit'        => 0,
//                         'is_reconciled' => 0,
//                     ],
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['bank_code'],
//                         'debit'         => 0,
//                         'credit'        => $validated['amount'],
//                         'is_reconciled' => 1,
//                     ],
//                 ]);
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Jurnal Penyesuaian berhasil ditambahkan dan otomatis terekonsiliasi.',
//                 'data'    => $journal->load('entries:id,journal_id,account_code,debit,credit,is_reconciled'),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menambah penyesuaian: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/journals/ledger?account_code=...&start_date=...&end_date=...
//     public function ledger(Request $request): JsonResponse
//     {
//         $selectedAccountCode = trim((string) $request->query('account_code', ''));
//         $startDate           = trim((string) $request->query('start_date', Carbon::now()->startOfMonth()->toDateString()));
//         $endDate             = trim((string) $request->query('end_date', Carbon::now()->endOfMonth()->toDateString()));

//         $key = $this->cacheKey('ledger_' . md5("{$selectedAccountCode}|{$startDate}|{$endDate}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($selectedAccountCode, $startDate, $endDate) {
//             $accounts = Account::where('is_header', false)
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name', 'normal_balance']);

//             $entries          = collect();
//             $beginningBalance = 0.0;
//             $selectedAccount  = null;

//             if ($selectedAccountCode !== '') {
//                 $selectedAccount = $accounts->firstWhere('code', $selectedAccountCode)
//                     ?? Account::where('code', $selectedAccountCode)->first(['code', 'name', 'normal_balance']);

//                 if ($selectedAccount) {
//                     $endNextDay = Carbon::parse($endDate)->addDay()->toDateString();

//                     $prev = DB::table('journal_entries')
//                         ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                         ->where('journal_entries.account_code', $selectedAccountCode)
//                         ->where('journals.date', '<', $startDate)
//                         ->selectRaw('COALESCE(SUM(journal_entries.debit), 0) as total_debit, COALESCE(SUM(journal_entries.credit), 0) as total_credit')
//                         ->first();

//                     $prevDebit  = (float) ($prev->total_debit ?? 0);
//                     $prevKredit = (float) ($prev->total_credit ?? 0);

//                     $beginningBalance = $selectedAccount->normal_balance === 'K'
//                         ? ($prevKredit - $prevDebit)
//                         : ($prevDebit - $prevKredit);

//                     $entries = DB::table('journal_entries')
//                         ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                         ->where('journal_entries.account_code', $selectedAccountCode)
//                         ->where('journals.date', '>=', $startDate)
//                         ->where('journals.date', '<', $endNextDay)
//                         ->orderBy('journals.date', 'asc')
//                         ->orderBy('journal_entries.journal_id', 'asc')
//                         ->orderBy('journal_entries.id', 'asc')
//                         ->get([
//                             'journal_entries.id',
//                             'journal_entries.journal_id',
//                             'journal_entries.debit',
//                             'journal_entries.credit',
//                             'journals.date as journal_date',
//                             'journals.reference_no',
//                             'journals.description',
//                         ])
//                         ->map(fn($e) => [
//                             'id'         => (int) $e->id,
//                             'journal_id' => (int) $e->journal_id,
//                             'debit'      => (float) $e->debit,
//                             'credit'     => (float) $e->credit,
//                             'journal'    => [
//                                 'date'         => $e->journal_date,
//                                 'reference_no' => $e->reference_no,
//                                 'description'  => $e->description,
//                             ],
//                         ])
//                         ->values();
//                 }
//             }

//             return [
//                 'accounts'            => $accounts,
//                 'selectedAccountCode' => $selectedAccountCode !== '' ? $selectedAccountCode : null,
//                 'selectedAccount'     => $selectedAccount,
//                 'startDate'           => $startDate,
//                 'endDate'             => $endDate,
//                 'entries'             => $entries,
//                 'beginningBalance'    => $beginningBalance,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\AuditLog;
// use App\Models\CompanySetting;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Collection;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class JournalController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_journals_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_journals_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::forget('api_web_accounts_coa_v1');
//         if (Cache::has('api_web_accounts_ver')) {
//             Cache::put('api_web_accounts_ver', (int) Cache::get('api_web_accounts_ver', 1) + 1, now()->addDays(7));
//         }
//         Cache::forget('api_web_dashboard_v2');
//         Cache::forget('api_web_global_notifications_v2');
//     }

//     /**
//      * Inspeksi ketat status kunci jurnal:
//      * 1. Jurnal yang sudah terekonsiliasi bank (is_reconciled = 1) dikunci agar saldo rekonsiliasi tidak rusak.
//      * 2. Jurnal otomatis dari sub-modul (Penjualan, Pembelian, Biaya, Inventori, Payroll, Aset Tetap) dikunci
//      *    agar saldo sub-ledger (stok, HPP, piutang, hutang, KBD) selalu 100% sinkron dengan Buku Besar.
//      * 3. Hanya jurnal Manual, Memorial (MEM/JU/OB), dan Penyesuaian Bank belum terekonsiliasi yang boleh diubah/dihapus.
//      */
//     private function inspectJournalLock(?string $referenceNo, Collection $entries): array
//     {
//         $ref          = trim((string) ($referenceNo ?? ''));
//         $refUpper     = strtoupper($ref);
//         $isReconciled = $entries->contains(fn($e) => (bool) ($e->is_reconciled ?? false));

//         $moduleSource = null;
//         $moduleMenu   = null;

//         if (preg_match('/\/SJ\//i', $ref)) {
//             $moduleSource = 'Pengiriman Penjualan (Surat Jalan)';
//             $moduleMenu   = 'Pengiriman Penjualan';
//         } elseif (preg_match('/\/GKP\//i', $ref)) {
//             $moduleSource = 'Pembayaran Tagihan Penjualan';
//             $moduleMenu   = 'Tagihan Penjualan';
//         } elseif (preg_match('/\/SO\//i', $ref) || str_starts_with($refUpper, 'SO-')) {
//             $moduleSource = 'Pesanan Penjualan (SO)';
//             $moduleMenu   = 'Pesanan Penjualan';
//         } elseif (preg_match('/\/PI\//i', $ref)) {
//             $moduleSource = 'Pembayaran Tagihan Pembelian';
//             $moduleMenu   = 'Tagihan Pembelian';
//         } elseif (str_starts_with($refUpper, 'RCV-P-') || preg_match('/\/PO\//i', $ref) || str_starts_with($refUpper, 'PO-')) {
//             $moduleSource = 'Penerimaan / Pesanan Pembelian';
//             $moduleMenu   = 'Pengiriman / Pesanan Pembelian';
//         } elseif (preg_match('/\/RET\//i', $ref) || str_starts_with($refUpper, 'RET-')) {
//             $moduleSource = 'Retur Penjualan / Pembelian';
//             $moduleMenu   = 'Pengiriman Penjualan / Pembelian';
//         } elseif (str_starts_with($refUpper, 'EXP-') || str_starts_with($refUpper, 'PAY-EXP-')) {
//             $moduleSource = 'Pengeluaran Biaya (KBD)';
//             $moduleMenu   = 'Biaya & Pengeluaran';
//         } elseif (
//             str_starts_with($refUpper, 'IN-') ||
//             (str_starts_with($refUpper, 'ADJ-') && !str_starts_with($refUpper, 'ADJ-BNK-'))
//         ) {
//             $moduleSource = 'Inventori (Barang Masuk / Keluar / Stock Opname)';
//             $moduleMenu   = 'Inventori';
//         } elseif (
//             str_starts_with($refUpper, 'PAYROLL-') ||
//             str_starts_with($refUpper, 'GAJI-') ||
//             str_starts_with($refUpper, 'PYR-')
//         ) {
//             $moduleSource = 'Penggajian Karyawan (Payroll)';
//             $moduleMenu   = 'Payroll / Penggajian';
//         } elseif (
//             str_starts_with($refUpper, 'DEPR-') ||
//             str_starts_with($refUpper, 'DEP-') ||
//             str_starts_with($refUpper, 'FA-') ||
//             str_starts_with($refUpper, 'AST-')
//         ) {
//             $moduleSource = 'Aset Tetap & Penyusutan';
//             $moduleMenu   = 'Aset Tetap';
//         }

//         if ($moduleSource !== null) {
//             return [
//                 'is_locked'     => true,
//                 'is_reconciled' => $isReconciled,
//                 'source_module' => $moduleSource,
//                 'lock_reason'   => "Terkunci: Jurnal otomatis dari modul {$moduleSource}. Untuk menjaga keakuratan angka & stok, ubah atau hapus transaksi dari menu {$moduleMenu}.",
//             ];
//         }

//         if ($isReconciled) {
//             return [
//                 'is_locked'     => true,
//                 'is_reconciled' => true,
//                 'source_module' => str_starts_with($refUpper, 'ADJ-BNK-')
//                     ? 'Penyesuaian Rekonsiliasi Bank'
//                     : 'Jurnal Manual / Memorial',
//                 'lock_reason'   => 'Terkunci: Jurnal ini sudah dicocokkan (Terekonsiliasi) pada Rekonsiliasi Bank. Lepas centang rekonsiliasi terlebih dahulu jika ingin mengubah atau menghapus.',
//             ];
//         }

//         $sourceLabel = 'Jurnal Manual';
//         if (
//             str_starts_with($refUpper, 'MEM-') ||
//             str_starts_with($refUpper, 'JU-') ||
//             str_starts_with($refUpper, 'OB-')
//         ) {
//             $sourceLabel = 'Jurnal Umum / Memorial';
//         } elseif (str_starts_with($refUpper, 'ADJ-BNK-')) {
//             $sourceLabel = 'Penyesuaian Rekonsiliasi Bank';
//         }

//         return [
//             'is_locked'     => false,
//             'is_reconciled' => false,
//             'source_module' => $sourceLabel,
//             'lock_reason'   => null,
//         ];
//     }

//     /**
//      * Urutkan baris entri dalam 1 jurnal secara konsisten:
//      * seluruh baris DEBIT di atas, diikuti seluruh baris KREDIT di bawah
//      * (urutan relatif antar-debit maupun antar-kredit tetap terjaga).
//      */
//     private function sortEntriesDebitFirst(Collection $entries): Collection
//     {
//         return $entries->values()->sortBy(function ($entry, $idx) {
//             $debit  = (float) (is_array($entry) ? ($entry['debit'] ?? 0) : ($entry->debit ?? 0));
//             $credit = (float) (is_array($entry) ? ($entry['credit'] ?? 0) : ($entry->credit ?? 0));

//             $sideRank = $debit > 0 ? 0 : ($credit > 0 ? 1 : 2);
//             $idRank   = (int) (is_array($entry) ? ($entry['id'] ?? $idx) : ($entry->id ?? $idx));

//             return sprintf('%d_%012d_%06d', $sideRank, $idRank, $idx);
//         })->values();
//     }

//     /**
//      * Validasi ketat baris entri jurnal (Double-Entry, non-header COA, nominal valid, dan seimbang).
//      */
//     private function validateJournalEntries(array $rawEntries): array
//     {
//         $totalDebit  = 0.0;
//         $totalCredit = 0.0;
//         $validRows   = [];
//         $codes       = [];

//         foreach ($rawEntries as $entry) {
//             $code = trim((string) ($entry['account_code'] ?? ''));
//             $d    = round((float) ($entry['debit'] ?? 0), 2);
//             $c    = round((float) ($entry['credit'] ?? 0), 2);

//             if ($d > 0 && $c > 0) {
//                 return [
//                     'error' => 'Gagal: Satu baris akun hanya boleh diisi Debit ATAU Kredit, tidak keduanya.',
//                 ];
//             }

//             if ($d > 0 || $c > 0) {
//                 $totalDebit  += $d;
//                 $totalCredit += $c;
//                 $codes[]      = $code;
//                 $validRows[]  = [
//                     'account_code' => $code,
//                     'debit'        => $d,
//                     'credit'       => $c,
//                 ];
//             }
//         }

//         if (count($validRows) < 2 || $totalDebit <= 0) {
//             return [
//                 'error' => 'Gagal: Minimal harus terdapat 2 baris akun aktif dengan nominal lebih dari 0.',
//             ];
//         }

//         if (abs($totalDebit - $totalCredit) > 0.01) {
//             return [
//                 'error' => 'Gagal: Total Debit harus sama dengan Total Kredit (selisih: Rp ' . number_format(abs($totalDebit - $totalCredit), 0, ',', '.') . ').',
//             ];
//         }

//         // Pastikan tidak ada baris yang memposting ke akun Header (is_header = true)
//         $headerCodes = Account::whereIn('code', array_unique($codes))
//             ->where('is_header', true)
//             ->pluck('code')
//             ->all();

//         if (!empty($headerCodes)) {
//             return [
//                 'error' => 'Gagal: Akun Header (' . implode(', ', $headerCodes) . ') tidak boleh digunakan untuk transaksi jurnal. Pilih akun detail.',
//             ];
//         }

//         $debitRows  = [];
//         $creditRows = [];
//         foreach ($validRows as $row) {
//             if ($row['debit'] > 0) {
//                 $debitRows[] = $row;
//             } else {
//                 $creditRows[] = $row;
//             }
//         }

//         // return [
//         //     'rows'        => $validRows,
//         //     'totalDebit'  => $totalDebit,
//         //     'totalCredit' => $totalCredit,
//         // ];

//         return [
//             'rows'        => array_merge($debitRows, $creditRows),
//             'totalDebit'  => $totalDebit,
//             'totalCredit' => $totalCredit,
//         ];
//     }

//     // private function formatJournalPayload(Journal $j): array
//     // {
//     //     $lock = $this->inspectJournalLock($j->reference_no, $j->entries);

//     //     $entries = $j->entries->map(fn($e) => [
//     //         'id'            => (int) $e->id,
//     //         'account_code'  => $e->account_code,
//     //         'debit'         => (float) $e->debit,
//     //         'credit'        => (float) $e->credit,
//     //         'is_reconciled' => (bool) ($e->is_reconciled ?? false),
//     //         'account'       => $e->account ? [
//     //             'code'           => $e->account->code,
//     //             'name'           => $e->account->name,
//     //             'normal_balance' => $e->account->normal_balance,
//     //         ] : null,
//     //     ])->values();

//     //     return [
//     //         'id'            => (int) $j->id,
//     //         'date'          => $j->date,
//     //         'description'   => $j->description,
//     //         'reference_no'  => $j->reference_no,
//     //         'total_debit'   => (float) $entries->sum('debit'),
//     //         'total_credit'  => (float) $entries->sum('credit'),
//     //         'is_locked'     => $lock['is_locked'],
//     //         'is_reconciled' => $lock['is_reconciled'],
//     //         'source_module' => $lock['source_module'],
//     //         'lock_reason'   => $lock['lock_reason'],
//     //         'entries'       => $entries,
//     //     ];
//     // }

//     private function formatJournalPayload(Journal $j): array
//     {
//         $lock          = $this->inspectJournalLock($j->reference_no, $j->entries);
//         $sortedEntries = $this->sortEntriesDebitFirst($j->entries);

//         $entries = $sortedEntries->map(fn($e) => [
//             'id'            => (int) $e->id,
//             'account_code'  => $e->account_code,
//             'debit'         => (float) $e->debit,
//             'credit'        => (float) $e->credit,
//             'is_reconciled' => (bool) ($e->is_reconciled ?? false),
//             'account'       => $e->account ? [
//                 'code'           => $e->account->code,
//                 'name'           => $e->account->name,
//                 'normal_balance' => $e->account->normal_balance,
//             ] : null,
//         ])->values();

//         return [
//             'id'            => (int) $j->id,
//             'date'          => $j->date,
//             'description'   => $j->description,
//             'reference_no'  => $j->reference_no,
//             'total_debit'   => (float) $entries->sum('debit'),
//             'total_credit'  => (float) $entries->sum('credit'),
//             'is_locked'     => $lock['is_locked'],
//             'is_reconciled' => $lock['is_reconciled'],
//             'source_module' => $lock['source_module'],
//             'lock_reason'   => $lock['lock_reason'],
//             'entries'       => $entries,
//         ];
//     }

//     private function getBankAccounts()
//     {
//         return Account::where(function ($query) {
//             $query->where('code', 'LIKE', '10%')
//                 ->orWhere('code', 'LIKE', '11%');
//         })
//             ->where('is_header', false)
//             ->orderBy('code', 'asc')
//             ->get(['code', 'name']);
//     }

//     private function fetchBankJournals(string $accountCode, string $startDate, string $endDate): array
//     {
//         $saldoAwal  = 0.0;
//         $endNextDay = $endDate !== '' ? Carbon::parse($endDate)->addDay()->toDateString() : '';

//         if ($startDate !== '') {
//             $saldoAwal = (float) (DB::table('journal_entries')
//                 ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                 ->where('journal_entries.account_code', $accountCode)
//                 ->where('journals.date', '<', $startDate)
//                 ->selectRaw('COALESCE(SUM(journal_entries.debit) - SUM(journal_entries.credit), 0) as balance')
//                 ->value('balance') ?? 0);
//         }

//         $journalIDs = DB::table('journal_entries')
//             ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//             ->where('journal_entries.account_code', $accountCode)
//             ->when($startDate !== '', fn($q) => $q->where('journals.date', '>=', $startDate))
//             ->when($endNextDay !== '', fn($q) => $q->where('journals.date', '<', $endNextDay))
//             ->distinct()
//             ->pluck('journals.id');

//         if ($journalIDs->isEmpty()) {
//             return ['saldoAwal' => $saldoAwal, 'journals' => collect()];
//         }

//         $journals = Journal::with([
//             'entries:id,journal_id,account_code,debit,credit,is_reconciled',
//             'entries.account:code,name,normal_balance',
//         ])
//             ->whereIn('id', $journalIDs)
//             ->orderBy('date', 'asc')
//             ->orderBy('id', 'asc')
//             ->get(['id', 'date', 'description', 'reference_no'])
//             ->map(fn($j) => $this->formatJournalPayload($j))
//             ->values();

//         return ['saldoAwal' => $saldoAwal, 'journals' => $journals];
//     }

//     // GET /api/web/journals?account_code=...&start_date=...&end_date=...
//     public function index(Request $request): JsonResponse
//     {
//         $accountCode = trim((string) $request->query('account_code', ''));
//         $startDate   = trim((string) $request->query('start_date', ''));
//         $endDate     = trim((string) $request->query('end_date', ''));

//         $key = $this->cacheKey('index_v4_' . md5("{$accountCode}|{$startDate}|{$endDate}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($accountCode, $startDate, $endDate) {
//             $banks    = $this->getBankAccounts();
//             $accounts = Account::where('is_header', false)
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name', 'normal_balance']);

//             $saldoAwal = 0.0;
//             $journals  = collect();

//             if ($accountCode !== '') {
//                 $result    = $this->fetchBankJournals($accountCode, $startDate, $endDate);
//                 $saldoAwal = $result['saldoAwal'];
//                 $journals  = $result['journals'];
//             }

//             return [
//                 'banks'       => $banks,
//                 'accounts'    => $accounts,
//                 'journals'    => $journals,
//                 'accountCode' => $accountCode !== '' ? $accountCode : null,
//                 'startDate'   => $startDate !== '' ? $startDate : null,
//                 'endDate'     => $endDate !== '' ? $endDate : null,
//                 'saldoAwal'   => $saldoAwal,
//             ];
//         });

//         // Permission dihitung di luar cache agar selalu akurat per role user
//         $payload['permissions'] = [
//             'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
//             'can_update' => CompanySetting::canAction('U', 'Kas & Bank'),
//             'can_delete' => CompanySetting::canAction('D', 'Kas & Bank'),
//         ];

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // GET /api/web/journals/memorial?start_date=...&end_date=...&scope=memorial|all
//     public function memorialIndex(Request $request): JsonResponse
//     {
//         $startDate = trim((string) $request->query('start_date', ''));
//         $endDate   = trim((string) $request->query('end_date', ''));
//         $scope     = $request->query('scope', 'memorial') === 'all' ? 'all' : 'memorial';

//         $key = $this->cacheKey('memorial_v4_' . md5("{$scope}|{$startDate}|{$endDate}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($startDate, $endDate, $scope) {
//             $accounts = Account::where('is_header', false)
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name', 'normal_balance']);

//             $endNextDay = $endDate !== '' ? Carbon::parse($endDate)->addDay()->toDateString() : '';

//             $query = Journal::with([
//                 'entries:id,journal_id,account_code,debit,credit,is_reconciled',
//                 'entries.account:code,name,normal_balance',
//             ])
//                 ->select(['id', 'date', 'description', 'reference_no'])
//                 ->when($scope === 'memorial', function ($q) {
//                     $q->where(function ($sub) {
//                         $sub->where('reference_no', 'LIKE', 'MEM-%')
//                             ->orWhere('reference_no', 'LIKE', 'JU-%')
//                             ->orWhere('reference_no', 'LIKE', 'OB-%');
//                     });
//                 })
//                 ->when($startDate !== '', fn($q) => $q->where('date', '>=', $startDate))
//                 ->when($endNextDay !== '', fn($q) => $q->where('date', '<', $endNextDay))
//                 ->orderByDesc('date')
//                 ->orderByDesc('id');

//             if ($startDate === '' && $endDate === '') {
//                 $query->limit(200);
//             }

//             $journals = $query->get()
//                 ->map(fn($j) => $this->formatJournalPayload($j))
//                 ->values();

//             return [
//                 'accounts' => $accounts,
//                 'journals' => $journals,
//                 'scope'    => $scope,
//             ];
//         });

//         $payload['permissions'] = [
//             'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
//             'can_update' => CompanySetting::canAction('U', 'Kas & Bank'),
//             'can_delete' => CompanySetting::canAction('D', 'Kas & Bank'),
//         ];

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/journals
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Kas & Bank')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat jurnal.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'date'                   => 'required|date',
//             'description'            => 'required|string|max:500',
//             'reference_no'           => 'nullable|string|max:100',
//             'is_memorial'            => 'nullable|boolean',
//             'entries'                => 'required|array|min:2',
//             'entries.*.account_code' => 'required|exists:accounts,code',
//             'entries.*.debit'        => 'nullable|numeric|min:0',
//             'entries.*.credit'       => 'nullable|numeric|min:0',
//         ]);

//         $check = $this->validateJournalEntries($validated['entries']);
//         if (isset($check['error'])) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => $check['error'],
//             ], 422);
//         }

//         $refNo      = trim((string) ($validated['reference_no'] ?? ''));
//         $isMemorial = (bool) ($validated['is_memorial'] ?? false);

//         if ($isMemorial && $refNo === '') {
//             $refNo = 'MEM-' . Carbon::parse($validated['date'])->format('Ymd') . '-' . Carbon::now()->format('His');
//         }

//         // Cegah user mengetik manual prefix sistem agar tidak bertabrakan dengan integritas sub-modul
//         if ($refNo !== '') {
//             $dummyCheck = $this->inspectJournalLock($refNo, collect());
//             if ($dummyCheck['is_locked']) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Nomor referensi \"{$refNo}\" menggunakan kode khusus modul {$dummyCheck['source_module']}. Gunakan awalan lain seperti MEM- atau JU-.",
//                 ], 422);
//             }
//         }

//         DB::beginTransaction();
//         try {
//             $journal = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => trim($validated['description']),
//                 'reference_no' => $refNo,
//             ]);

//             $insertRows = array_map(fn($row) => [
//                 'journal_id'    => $journal->id,
//                 'account_code'  => $row['account_code'],
//                 'debit'         => $row['debit'],
//                 'credit'        => $row['credit'],
//                 'is_reconciled' => 0,
//             ], $check['rows']);

//             JournalEntry::insert($insertRows);

//             $loaded = $journal->fresh()->load([
//                 'entries:id,journal_id,account_code,debit,credit,is_reconciled',
//                 'entries.account:code,name,normal_balance',
//             ]);

//             AuditLog::record(
//                 'TAMBAH',
//                 'Kas & Bank',
//                 'Mencatat ' . ($isMemorial ? "Jurnal Memorial ({$refNo})" : 'Jurnal Manual') . ': ' . $journal->description . ' (Rp ' . number_format($check['totalDebit'], 0, ',', '.') . ')',
//                 'journals',
//                 null,
//                 $this->formatJournalPayload($loaded)
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $isMemorial
//                     ? "Jurnal Umum / Memorial ({$refNo}) berhasil disimpan."
//                     : 'Jurnal Manual berhasil disimpan.',
//                 'data'    => $this->formatJournalPayload($loaded),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan transaksi jurnal: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/journals/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Kas & Bank')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah jurnal.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'date'                   => 'required|date',
//             'description'            => 'required|string|max:500',
//             'reference_no'           => 'nullable|string|max:100',
//             'entries'                => 'required|array|min:2',
//             'entries.*.account_code' => 'required|exists:accounts,code',
//             'entries.*.debit'        => 'nullable|numeric|min:0',
//             'entries.*.credit'       => 'nullable|numeric|min:0',
//         ]);

//         $check = $this->validateJournalEntries($validated['entries']);
//         if (isset($check['error'])) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => $check['error'],
//             ], 422);
//         }

//         $newRefNo = trim((string) ($validated['reference_no'] ?? ''));

//         DB::beginTransaction();
//         try {
//             $journal = Journal::with([
//                 'entries:id,journal_id,account_code,debit,credit,is_reconciled',
//                 'entries.account:code,name,normal_balance',
//             ])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             // Kunci baris entries juga selama transaksi berlangsung
//             $lockedEntries = JournalEntry::where('journal_id', $journal->id)
//                 ->lockForUpdate()
//                 ->get(['id', 'journal_id', 'account_code', 'debit', 'credit', 'is_reconciled']);

//             // Cek ketat: tolak jika jurnal berasal dari sub-modul atau sudah terekonsiliasi
//             $lock = $this->inspectJournalLock($journal->reference_no, $lockedEntries);
//             if ($lock['is_locked']) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => $lock['lock_reason'],
//                 ], 422);
//             }

//             // Cegah pengubahan reference_no menjadi kode sistem sub-modul
//             if ($newRefNo !== '' && strcasecmp($newRefNo, (string) ($journal->reference_no ?? '')) !== 0) {
//                 $newRefCheck = $this->inspectJournalLock($newRefNo, collect());
//                 if ($newRefCheck['is_locked']) {
//                     DB::rollBack();
//                     return response()->json([
//                         'status'  => 'error',
//                         'message' => "Nomor referensi \"{$newRefNo}\" merupakan kode khusus modul {$newRefCheck['source_module']}. Gunakan kode referensi lain.",
//                     ], 422);
//                 }
//             }

//             $oldSnapshot = $this->formatJournalPayload($journal);

//             $journal->update([
//                 'date'         => $validated['date'],
//                 'description'  => trim($validated['description']),
//                 'reference_no' => $newRefNo,
//             ]);

//             JournalEntry::where('journal_id', $journal->id)->delete();

//             $insertRows = array_map(fn($row) => [
//                 'journal_id'    => $journal->id,
//                 'account_code'  => $row['account_code'],
//                 'debit'         => $row['debit'],
//                 'credit'        => $row['credit'],
//                 'is_reconciled' => 0,
//             ], $check['rows']);

//             JournalEntry::insert($insertRows);

//             $fresh = $journal->fresh()->load([
//                 'entries:id,journal_id,account_code,debit,credit,is_reconciled',
//                 'entries.account:code,name,normal_balance',
//             ]);
//             $newSnapshot = $this->formatJournalPayload($fresh);

//             $refLabel = $fresh->reference_no ?: "JRN-#{$fresh->id}";
//             AuditLog::record(
//                 'UBAH',
//                 'Kas & Bank',
//                 "Memperbarui jurnal {$refLabel}: {$fresh->description} (Total: Rp " . number_format($check['totalDebit'], 0, ',', '.') . ')',
//                 'journals',
//                 $oldSnapshot,
//                 $newSnapshot
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Jurnal {$refLabel} berhasil diperbarui. Saldo Buku Besar & Neraca telah disesuaikan otomatis.",
//                 'data'    => $newSnapshot,
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui transaksi jurnal: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/journals/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('D', 'Kas & Bank')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus jurnal.',
//             ], 403);
//         }

//         DB::beginTransaction();
//         try {
//             $journal = Journal::with([
//                 'entries:id,journal_id,account_code,debit,credit,is_reconciled',
//                 'entries.account:code,name,normal_balance',
//             ])
//                 ->lockForUpdate()
//                 ->findOrFail($id);

//             $lockedEntries = JournalEntry::where('journal_id', $journal->id)
//                 ->lockForUpdate()
//                 ->get(['id', 'journal_id', 'account_code', 'debit', 'credit', 'is_reconciled']);

//             // Cek ketat: tolak jika jurnal berasal dari sub-modul atau sudah terekonsiliasi
//             $lock = $this->inspectJournalLock($journal->reference_no, $lockedEntries);
//             if ($lock['is_locked']) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => $lock['lock_reason'],
//                 ], 422);
//             }

//             $oldSnapshot = $this->formatJournalPayload($journal);
//             $refLabel    = $journal->reference_no ?: "JRN-#{$journal->id}";
//             $totalDebit  = (float) $lockedEntries->sum('debit');

//             JournalEntry::where('journal_id', $journal->id)->delete();
//             $journal->delete();

//             AuditLog::record(
//                 'HAPUS',
//                 'Kas & Bank',
//                 "Menghapus jurnal {$refLabel}: {$oldSnapshot['description']} (Rp " . number_format($totalDebit, 0, ',', '.') . ')',
//                 'journals',
//                 $oldSnapshot,
//                 null
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Jurnal {$refLabel} berhasil dihapus. Saldo akun, mutasi bank, dan laporan keuangan telah dihitung ulang secara otomatis.",
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus transaksi jurnal: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/journals/export?account_code=...&start_date=...&end_date=...&type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $accountCode = trim((string) $request->query('account_code', ''));
//         $startDate   = trim((string) $request->query('start_date', ''));
//         $endDate     = trim((string) $request->query('end_date', ''));
//         $type        = $request->query('type', 'internal');
//         $format      = $request->query('format', 'json');

//         if ($accountCode === '') {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Pilih rekening bank terlebih dahulu.',
//             ], 422);
//         }

//         $bank      = Account::where('code', $accountCode)->firstOrFail(['code', 'name']);
//         $result    = $this->fetchBankJournals($accountCode, $startDate, $endDate);
//         $saldoAwal = $result['saldoAwal'];
//         $journals  = $result['journals'];

//         $reportName = $type === 'pajak'
//             ? 'LAPORAN MUTASI BANK (PAJAK)'
//             : 'LAPORAN MUTASI BANK (INTERNAL)';

//         if ($format === 'csv') {
//             $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $bank->name);
//             $headers  = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=Mutasi_{$type}_{$safeName}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($journals, $bank, $saldoAwal, $reportName, $startDate, $endDate) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="9" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="9" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="9"></td></tr>';
//                 echo '<tr><td colspan="2"><strong>Buku Besar Akun:</strong></td><td colspan="7">' . e($bank->name) . ' (' . e($bank->code) . ')</td></tr>';
//                 $tglAwal  = $startDate !== '' ? Carbon::parse($startDate)->format('d/m/Y') : 'Awal';
//                 $tglAkhir = $endDate !== '' ? Carbon::parse($endDate)->format('d/m/Y') : 'Akhir';
//                 echo '<tr><td colspan="2"><strong>Periode:</strong></td><td colspan="7">' . $tglAwal . ' s/d ' . $tglAkhir . '</td></tr>';
//                 echo '<tr><td colspan="9"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #f1f5f9;"><tr>';
//                 echo '<th style="padding:8px; text-align:center;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center;">Tanggal</th>';
//                 echo '<th style="padding:8px; text-align:center;">Uraian / Keterangan</th>';
//                 echo '<th style="padding:8px; text-align:center;">No. AKUN</th>';
//                 echo '<th style="padding:8px; text-align:center;">DEBET</th>';
//                 echo '<th style="padding:8px; text-align:center;">KREDIT</th>';
//                 echo '<th style="padding:8px; text-align:center;">SISA SALDO</th>';
//                 echo '<th style="padding:8px; background-color: #ffffff; border:none;"></th>';
//                 echo '<th style="padding:8px; text-align:center;">KETERANGAN / LAWAN</th>';
//                 echo '</tr></thead><tbody>';

//                 $runningBalance = $saldoAwal;
//                 $rowNumber      = 1;

//                 if ($startDate !== '') {
//                     $color  = $runningBalance < 0 ? '#dc2626' : '#1d4ed8';
//                     $salStr = $runningBalance < 0
//                         ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
//                         : 'Rp ' . number_format($runningBalance, 0, ',', '.');

//                     echo '<tr style="background-color: #eff6ff;">';
//                     echo '<td style="padding:8px; text-align:center; color: #94a3b8;">-</td>';
//                     echo '<td style="padding:8px; text-align:center; color: #475569;">' . Carbon::parse($startDate)->format('d-M-Y') . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold; color: #1e40af;">SALDO AWAL (Pindahan)</td>';
//                     echo '<td></td><td></td><td></td>';
//                     echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $color . ';">' . $salStr . '</td>';
//                     echo '<td style="background-color: #ffffff; border:none;"></td>';
//                     echo '<td style="padding:8px; text-align:center; color: #64748b; font-style: italic;">Akumulasi historis</td>';
//                     echo '</tr>';
//                 }

//                 // foreach ($journals as $journal) {
//                 //     foreach ($journal['entries'] as $entry) {
//                 //         $isBankRow = ($entry['account_code'] == $bank->code);
//                 //         if ($isBankRow) {
//                 //             $runningBalance += ($entry['debit'] - $entry['credit']);
//                 //         }

//                 //         $desc = $journal['description'];
//                 //         if (!empty($journal['reference_no']) && strpos($journal['description'], $journal['reference_no']) === false) {
//                 //             $desc .= ' - ' . $journal['reference_no'];
//                 //         }

//                 //         $debit    = $entry['debit'] > 0 ? 'Rp ' . number_format($entry['debit'], 0, ',', '.') : '';
//                 //         $credit   = $entry['credit'] > 0 ? 'Rp ' . number_format($entry['credit'], 0, ',', '.') : '';
//                 //         $balColor = $runningBalance < 0 ? '#dc2626' : '#2563eb';
//                 //         $balStr   = '';
//                 //         if ($isBankRow) {
//                 //             $balStr = $runningBalance < 0
//                 //                 ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
//                 //                 : 'Rp ' . number_format($runningBalance, 0, ',', '.');
//                 //         }
//                 //         $lawanName = $entry['account']['name'] ?? 'Tanpa Keterangan';

//                 //         echo '<tr>';
//                 //         echo '<td style="padding:8px; text-align:center;">' . $rowNumber++ . '</td>';
//                 //         echo '<td style="padding:8px; text-align:center;">' . Carbon::parse($journal['date'])->format('d-M-Y') . '</td>';
//                 //         echo '<td style="padding:8px;">' . e($desc) . '</td>';
//                 //         echo '<td style="padding:8px; text-align:center; font-weight:bold;">' . e($entry['account_code']) . '</td>';
//                 //         echo '<td style="padding:8px; text-align:right;">' . $debit . '</td>';
//                 //         echo '<td style="padding:8px; text-align:right;">' . $credit . '</td>';
//                 //         echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $balColor . ';">' . $balStr . '</td>';
//                 //         echo '<td style="background-color: #ffffff; border:none;"></td>';
//                 //         echo '<td style="padding:8px; text-align:center; color: #475569;">' . e($lawanName) . '</td>';
//                 //         echo '</tr>';
//                 //     }
//                 // }

//                 foreach ($journals as $journal) {
//                     $entryList  = array_values($journal['entries']->all());
//                     $entryCount = count($entryList);

//                     foreach ($entryList as $eIdx => $entry) {
//                         $isBankRow       = ($entry['account_code'] == $bank->code);
//                         $isLastInJournal = ($eIdx === $entryCount - 1);
//                         if ($isBankRow) {
//                             $runningBalance += ($entry['debit'] - $entry['credit']);
//                         }

//                         $desc = $journal['description'];
//                         if (!empty($journal['reference_no']) && strpos($journal['description'], $journal['reference_no']) === false) {
//                             $desc .= ' - ' . $journal['reference_no'];
//                         }

//                         $debit    = $entry['debit'] > 0 ? 'Rp ' . number_format($entry['debit'], 0, ',', '.') : '';
//                         $credit   = $entry['credit'] > 0 ? 'Rp ' . number_format($entry['credit'], 0, ',', '.') : '';
//                         $balColor = $runningBalance < 0 ? '#dc2626' : '#2563eb';
//                         $balStr   = '';
//                         if ($isBankRow) {
//                             $balStr = $runningBalance < 0
//                                 ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
//                                 : 'Rp ' . number_format($runningBalance, 0, ',', '.');
//                         }
//                         $lawanName = $entry['account']['name'] ?? 'Tanpa Keterangan';
//                         $rowBorder = $isLastInJournal ? 'border-bottom: 2px solid #475569;' : '';

//                         echo '<tr>';
//                         echo '<td style="padding:8px; text-align:center; ' . $rowBorder . '">' . $rowNumber++ . '</td>';
//                         echo '<td style="padding:8px; text-align:center; ' . $rowBorder . '">' . Carbon::parse($journal['date'])->format('d-M-Y') . '</td>';
//                         echo '<td style="padding:8px; ' . $rowBorder . '">' . e($desc) . '</td>';
//                         echo '<td style="padding:8px; text-align:center; font-weight:bold; ' . $rowBorder . '">' . e($entry['account_code']) . '</td>';
//                         echo '<td style="padding:8px; text-align:right; ' . $rowBorder . '">' . $debit . '</td>';
//                         echo '<td style="padding:8px; text-align:right; ' . $rowBorder . '">' . $credit . '</td>';
//                         echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $balColor . '; ' . $rowBorder . '">' . $balStr . '</td>';
//                         echo '<td style="background-color: #ffffff; border:none;"></td>';
//                         echo '<td style="padding:8px; text-align:center; color: #475569; ' . $rowBorder . '">' . e($lawanName) . '</td>';
//                         echo '</tr>';
//                     }
//                 }
//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'bank'       => $bank,
//                 'saldoAwal'  => $saldoAwal,
//                 'startDate'  => $startDate !== '' ? $startDate : null,
//                 'endDate'    => $endDate !== '' ? $endDate : null,
//                 'journals'   => $journals,
//             ],
//         ]);
//     }

//     // GET /api/web/journals/reconciliation?account_code=...&month=YYYY-MM
//     public function reconciliation(Request $request): JsonResponse
//     {
//         $selectedBank  = trim((string) $request->query('account_code', ''));
//         $selectedMonth = trim((string) $request->query('month', date('Y-m')));

//         $key = $this->cacheKey('recon_' . md5("{$selectedBank}|{$selectedMonth}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $cached = Cache::remember($key, now()->addSeconds(60), function () use ($selectedBank, $selectedMonth) {
//             $allAccounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '10%')
//                         ->orWhere('code', 'LIKE', '11%')
//                         ->orWhere('code', 'LIKE', '7%')
//                         ->orWhere('code', 'LIKE', '8%')
//                         ->orWhere('code', 'LIKE', '4%')
//                         ->orWhere('code', 'LIKE', '9%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $banks = $allAccounts
//                 ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
//                 ->values();

//             $expenseAccounts = $allAccounts
//                 ->filter(fn($a) => str_starts_with($a->code, '7') || str_starts_with($a->code, '8'))
//                 ->values();

//             $incomeAccounts = $allAccounts
//                 ->filter(fn($a) => str_starts_with($a->code, '4') || str_starts_with($a->code, '9'))
//                 ->values();

//             $entries             = collect();
//             $systemBalance       = 0.0;
//             $beginningReconciled = 0.0;

//             if ($selectedBank !== '') {
//                 $year           = (int) substr($selectedMonth, 0, 4);
//                 $month          = (int) substr($selectedMonth, 5, 2);
//                 $startOfMonth   = Carbon::createFromDate($year, $month, 1)->toDateString();
//                 $nextMonthStart = Carbon::createFromDate($year, $month, 1)->addMonth()->toDateString();

//                 $entries = DB::table('journal_entries')
//                     ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                     ->where('journal_entries.account_code', $selectedBank)
//                     ->where('journals.date', '>=', $startOfMonth)
//                     ->where('journals.date', '<', $nextMonthStart)
//                     ->orderBy('journals.date', 'asc')
//                     ->orderBy('journal_entries.journal_id', 'asc')
//                     ->orderBy('journal_entries.id', 'asc')
//                     ->get([
//                         'journal_entries.id',
//                         'journal_entries.journal_id',
//                         'journal_entries.debit',
//                         'journal_entries.credit',
//                         'journal_entries.is_reconciled',
//                         'journals.date as journal_date',
//                         'journals.reference_no',
//                         'journals.description',
//                     ])
//                     ->map(fn($e) => [
//                         'id'            => (int) $e->id,
//                         'journal_id'    => (int) $e->journal_id,
//                         'debit'         => (float) $e->debit,
//                         'credit'        => (float) $e->credit,
//                         'is_reconciled' => (bool) $e->is_reconciled,
//                         'journal'       => [
//                             'date'         => $e->journal_date,
//                             'reference_no' => $e->reference_no,
//                             'description'  => $e->description,
//                         ],
//                     ])
//                     ->values();

//                 $balances = DB::table('journal_entries')
//                     ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                     ->where('journal_entries.account_code', $selectedBank)
//                     ->where('journals.date', '<', $nextMonthStart)
//                     ->selectRaw(
//                         'COALESCE(SUM(journal_entries.debit) - SUM(journal_entries.credit), 0) as system_balance, ' .
//                             'COALESCE(SUM(CASE WHEN journals.date < ? AND journal_entries.is_reconciled = 1 THEN journal_entries.debit - journal_entries.credit ELSE 0 END), 0) as beginning_reconciled',
//                         [$startOfMonth]
//                     )
//                     ->first();

//                 $systemBalance       = (float) ($balances->system_balance ?? 0);
//                 $beginningReconciled = (float) ($balances->beginning_reconciled ?? 0);
//             }

//             return [
//                 'banks'               => $banks,
//                 'selectedBank'        => $selectedBank !== '' ? $selectedBank : null,
//                 'selectedMonth'       => $selectedMonth,
//                 'entries'             => $entries,
//                 'systemBalance'       => $systemBalance,
//                 'beginningReconciled' => $beginningReconciled,
//                 'expenseAccounts'     => $expenseAccounts,
//                 'incomeAccounts'      => $incomeAccounts,
//             ];
//         });

//         $cached['permissions'] = [
//             'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
//             'can_update' => CompanySetting::canAction('U', 'Kas & Bank'),
//         ];

//         return response()->json([
//             'status' => 'success',
//             'data'   => $cached,
//         ]);
//     }

//     // POST /api/web/journals/reconciliation/save
//     public function saveReconciliation(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Kas & Bank')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin menyimpan rekonsiliasi.'], 403);
//         }

//         $validated = $request->validate([
//             'account_code' => 'required|exists:accounts,code',
//             'month'        => 'required|string',
//             'entry_ids'    => 'nullable|array',
//             'entry_ids.*'  => 'integer',
//         ]);

//         $year           = (int) substr($validated['month'], 0, 4);
//         $month          = (int) substr($validated['month'], 5, 2);
//         $startOfMonth   = Carbon::createFromDate($year, $month, 1)->toDateString();
//         $nextMonthStart = Carbon::createFromDate($year, $month, 1)->addMonth()->toDateString();

//         DB::beginTransaction();
//         try {
//             $entriesInMonth = DB::table('journal_entries')
//                 ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                 ->where('journal_entries.account_code', $validated['account_code'])
//                 ->where('journals.date', '>=', $startOfMonth)
//                 ->where('journals.date', '<', $nextMonthStart)
//                 ->pluck('journal_entries.id')
//                 ->all();

//             if (!empty($entriesInMonth)) {
//                 JournalEntry::whereIn('id', $entriesInMonth)->update(['is_reconciled' => 0]);

//                 $validCheckedIds = array_values(array_intersect(
//                     array_map('intval', $validated['entry_ids'] ?? []),
//                     array_map('intval', $entriesInMonth)
//                 ));

//                 if (!empty($validCheckedIds)) {
//                     JournalEntry::whereIn('id', $validCheckedIds)->update(['is_reconciled' => 1]);
//                 }
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Hebat! Data Rekonsiliasi Bank bulan ini berhasil dicocokkan dan disimpan.',
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan rekonsiliasi: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/journals/reconciliation/adjust
//     public function reconciliationAdjust(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Kas & Bank')) {
//             return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah penyesuaian bank.'], 403);
//         }

//         $validated = $request->validate([
//             'date'             => 'required|date',
//             'bank_code'        => 'required|exists:accounts,code',
//             'adj_account_code' => 'required|exists:accounts,code',
//             'type'             => 'required|in:in,out',
//             'amount'           => 'required|numeric|min:1',
//             'description'      => 'required|string',
//         ]);

//         DB::beginTransaction();
//         try {
//             $jCode   = 'ADJ-BNK-' . Carbon::parse($validated['date'])->format('YmdHis');
//             $journal = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => '[Rekonsiliasi] ' . $validated['description'],
//                 'reference_no' => $jCode,
//             ]);

//             if ($validated['type'] === 'in') {
//                 JournalEntry::insert([
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['bank_code'],
//                         'debit'         => $validated['amount'],
//                         'credit'        => 0,
//                         'is_reconciled' => 1,
//                     ],
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['adj_account_code'],
//                         'debit'         => 0,
//                         'credit'        => $validated['amount'],
//                         'is_reconciled' => 0,
//                     ],
//                 ]);
//             } else {
//                 JournalEntry::insert([
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['adj_account_code'],
//                         'debit'         => $validated['amount'],
//                         'credit'        => 0,
//                         'is_reconciled' => 0,
//                     ],
//                     [
//                         'journal_id'    => $journal->id,
//                         'account_code'  => $validated['bank_code'],
//                         'debit'         => 0,
//                         'credit'        => $validated['amount'],
//                         'is_reconciled' => 1,
//                     ],
//                 ]);
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Jurnal Penyesuaian berhasil ditambahkan dan otomatis terekonsiliasi.',
//                 'data'    => $journal->load('entries:id,journal_id,account_code,debit,credit,is_reconciled'),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menambah penyesuaian: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/journals/ledger?account_code=...&start_date=...&end_date=...
//     public function ledger(Request $request): JsonResponse
//     {
//         $selectedAccountCode = trim((string) $request->query('account_code', ''));
//         $startDate           = trim((string) $request->query('start_date', Carbon::now()->startOfMonth()->toDateString()));
//         $endDate             = trim((string) $request->query('end_date', Carbon::now()->endOfMonth()->toDateString()));

//         $key = $this->cacheKey('ledger_' . md5("{$selectedAccountCode}|{$startDate}|{$endDate}"));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($selectedAccountCode, $startDate, $endDate) {
//             $accounts = Account::where('is_header', false)
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name', 'normal_balance']);

//             $entries          = collect();
//             $beginningBalance = 0.0;
//             $selectedAccount  = null;

//             if ($selectedAccountCode !== '') {
//                 $selectedAccount = $accounts->firstWhere('code', $selectedAccountCode)
//                     ?? Account::where('code', $selectedAccountCode)->first(['code', 'name', 'normal_balance']);

//                 if ($selectedAccount) {
//                     $endNextDay = Carbon::parse($endDate)->addDay()->toDateString();

//                     $prev = DB::table('journal_entries')
//                         ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                         ->where('journal_entries.account_code', $selectedAccountCode)
//                         ->where('journals.date', '<', $startDate)
//                         ->selectRaw('COALESCE(SUM(journal_entries.debit), 0) as total_debit, COALESCE(SUM(journal_entries.credit), 0) as total_credit')
//                         ->first();

//                     $prevDebit  = (float) ($prev->total_debit ?? 0);
//                     $prevKredit = (float) ($prev->total_credit ?? 0);

//                     $beginningBalance = $selectedAccount->normal_balance === 'K'
//                         ? ($prevKredit - $prevDebit)
//                         : ($prevDebit - $prevKredit);

//                     $entries = DB::table('journal_entries')
//                         ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
//                         ->where('journal_entries.account_code', $selectedAccountCode)
//                         ->where('journals.date', '>=', $startDate)
//                         ->where('journals.date', '<', $endNextDay)
//                         ->orderBy('journals.date', 'asc')
//                         ->orderBy('journal_entries.journal_id', 'asc')
//                         ->orderBy('journal_entries.id', 'asc')
//                         ->get([
//                             'journal_entries.id',
//                             'journal_entries.journal_id',
//                             'journal_entries.debit',
//                             'journal_entries.credit',
//                             'journals.date as journal_date',
//                             'journals.reference_no',
//                             'journals.description',
//                         ])
//                         ->map(fn($e) => [
//                             'id'         => (int) $e->id,
//                             'journal_id' => (int) $e->journal_id,
//                             'debit'      => (float) $e->debit,
//                             'credit'     => (float) $e->credit,
//                             'journal'    => [
//                                 'date'         => $e->journal_date,
//                                 'reference_no' => $e->reference_no,
//                                 'description'  => $e->description,
//                             ],
//                         ])
//                         ->values();
//                 }
//             }

//             return [
//                 'accounts'            => $accounts,
//                 'selectedAccountCode' => $selectedAccountCode !== '' ? $selectedAccountCode : null,
//                 'selectedAccount'     => $selectedAccount,
//                 'startDate'           => $startDate,
//                 'endDate'             => $endDate,
//                 'entries'             => $entries,
//                 'beginningBalance'    => $beginningBalance,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\Journal;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class JournalController extends Controller
{
    private const CACHE_VER_KEY = 'api_web_journals_ver';

    private function cacheKey(string $suffix): string
    {
        $ver = Cache::get(self::CACHE_VER_KEY, 1);
        return "api_web_journals_v{$ver}_{$suffix}";
    }

    private function clearRelatedCaches(): void
    {
        Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
        Cache::forget('api_web_accounts_coa_v1');
        if (Cache::has('api_web_accounts_ver')) {
            Cache::put('api_web_accounts_ver', (int) Cache::get('api_web_accounts_ver', 1) + 1, now()->addDays(7));
        }
        Cache::forget('api_web_dashboard_v2');
        Cache::forget('api_web_global_notifications_v2');
    }

    private function resolveEffectiveNormalBalance(string $code, ?string $pos): string
    {
        if ($pos === 'D' || $pos === 'K') {
            return $pos;
        }

        // 21 (Akum. Penyusutan), 27 (Akum. Amortisasi), 3 (Kewajiban), 4 (Modal), 5 (Pendapatan), 8 (Pend. Lain-Lain), 9 (Ekuitas)
        if (
            str_starts_with($code, '21') ||
            str_starts_with($code, '27') ||
            str_starts_with($code, '3') ||
            str_starts_with($code, '4') ||
            str_starts_with($code, '5') ||
            str_starts_with($code, '8') ||
            str_starts_with($code, '9')
        ) {
            return 'K';
        }

        return 'D';
    }

    /**
     * Inspeksi ketat status kunci jurnal:
     * 1. Jurnal yang sudah terekonsiliasi bank (is_reconciled = 1) dikunci agar saldo rekonsiliasi tidak rusak.
     * 2. Jurnal otomatis dari sub-modul (Penjualan, Pembelian, Biaya/KBD, Inventori, Payroll, Aset Tetap) dikunci
     *    agar saldo sub-ledger (stok, HPP, piutang, hutang, KBD) selalu sinkron dengan Buku Besar.
     * 3. Hanya jurnal Manual, Memorial (MEM/JU/OB), dan Penyesuaian Bank belum terekonsiliasi yang boleh diubah/dihapus.
     */
    private function inspectJournalLock(?string $referenceNo, Collection $entries): array
    {
        $ref          = trim((string) ($referenceNo ?? ''));
        $refUpper     = strtoupper($ref);
        $isReconciled = $entries->contains(fn($e) => (bool) ($e->is_reconciled ?? false));

        $moduleSource = null;
        $moduleMenu   = null;

        if (preg_match('/\/SJ\//i', $ref)) {
            $moduleSource = 'Pengiriman Penjualan (Surat Jalan)';
            $moduleMenu   = 'Pengiriman Penjualan';
        } elseif (preg_match('/\/GKP\//i', $ref)) {
            $moduleSource = 'Pembayaran Tagihan Penjualan';
            $moduleMenu   = 'Tagihan Penjualan';
        } elseif (preg_match('/\/SO\//i', $ref) || str_starts_with($refUpper, 'SO-')) {
            $moduleSource = 'Pesanan Penjualan (SO)';
            $moduleMenu   = 'Pesanan Penjualan';
        } elseif (preg_match('/\/PI\//i', $ref)) {
            $moduleSource = 'Pembayaran Tagihan Pembelian';
            $moduleMenu   = 'Tagihan Pembelian';
        } elseif (str_starts_with($refUpper, 'RCV-P-') || preg_match('/\/PO\//i', $ref) || str_starts_with($refUpper, 'PO-')) {
            $moduleSource = 'Penerimaan / Pesanan Pembelian';
            $moduleMenu   = 'Pengiriman / Pesanan Pembelian';
        } elseif (preg_match('/\/RET\//i', $ref) || str_starts_with($refUpper, 'RET-')) {
            $moduleSource = 'Retur Penjualan / Pembelian';
            $moduleMenu   = 'Pengiriman Penjualan / Pembelian';
        } elseif (
            str_starts_with($refUpper, 'EXP-') ||
            str_starts_with($refUpper, 'PAY-EXP-') ||
            str_contains($refUpper, 'KBD')
        ) {
            $moduleSource = 'Pengeluaran Biaya (KBD)';
            $moduleMenu   = 'Biaya & Pengeluaran';
        } elseif (
            str_starts_with($refUpper, 'IN-') ||
            (str_starts_with($refUpper, 'ADJ-') && !str_starts_with($refUpper, 'ADJ-BNK-'))
        ) {
            $moduleSource = 'Inventori (Barang Masuk / Keluar / Stock Opname)';
            $moduleMenu   = 'Inventori';
        } elseif (
            str_starts_with($refUpper, 'PAYROLL-') ||
            str_starts_with($refUpper, 'GAJI-') ||
            str_starts_with($refUpper, 'PYR-')
        ) {
            $moduleSource = 'Penggajian Karyawan (Payroll)';
            $moduleMenu   = 'Payroll / Penggajian';
        } elseif (
            str_starts_with($refUpper, 'DEPR-') ||
            str_starts_with($refUpper, 'DEP-') ||
            str_starts_with($refUpper, 'FA-') ||
            str_starts_with($refUpper, 'AST-')
        ) {
            $moduleSource = 'Aset Tetap & Penyusutan';
            $moduleMenu   = 'Aset Tetap';
        }

        if ($moduleSource !== null) {
            return [
                'is_locked'     => true,
                'is_reconciled' => $isReconciled,
                'source_module' => $moduleSource,
                'lock_reason'   => "Terkunci: Jurnal otomatis dari modul {$moduleSource}. Untuk menjaga keakuratan angka & stok, ubah atau hapus transaksi dari menu {$moduleMenu}.",
            ];
        }

        if ($isReconciled) {
            return [
                'is_locked'     => true,
                'is_reconciled' => true,
                'source_module' => str_starts_with($refUpper, 'ADJ-BNK-')
                    ? 'Penyesuaian Rekonsiliasi Bank'
                    : 'Jurnal Manual / Memorial',
                'lock_reason'   => 'Terkunci: Jurnal ini sudah dicocokkan (Terekonsiliasi) pada Rekonsiliasi Bank. Lepas centang rekonsiliasi terlebih dahulu jika ingin mengubah atau menghapus.',
            ];
        }

        $sourceLabel = 'Jurnal Manual';
        if (
            str_starts_with($refUpper, 'MEM-') ||
            str_starts_with($refUpper, 'JU-') ||
            str_starts_with($refUpper, 'OB-')
        ) {
            $sourceLabel = 'Jurnal Umum / Memorial';
        } elseif (str_starts_with($refUpper, 'ADJ-BNK-')) {
            $sourceLabel = 'Penyesuaian Rekonsiliasi Bank';
        }

        return [
            'is_locked'     => false,
            'is_reconciled' => false,
            'source_module' => $sourceLabel,
            'lock_reason'   => null,
        ];
    }

    /**
     * Urutkan baris entri dalam 1 jurnal secara konsisten:
     * seluruh baris DEBIT di atas, diikuti seluruh baris KREDIT di bawah
     * (urutan relatif antar-debit maupun antar-kredit tetap terjaga).
     */
    private function sortEntriesDebitFirst(Collection $entries): Collection
    {
        return $entries->values()->sortBy(function ($entry, $idx) {
            $debit  = (float) (is_array($entry) ? ($entry['debit'] ?? 0) : ($entry->debit ?? 0));
            $credit = (float) (is_array($entry) ? ($entry['credit'] ?? 0) : ($entry->credit ?? 0));

            $sideRank = $debit > 0 ? 0 : ($credit > 0 ? 1 : 2);
            $idRank   = (int) (is_array($entry) ? ($entry['id'] ?? $idx) : ($entry->id ?? $idx));

            return sprintf('%d_%012d_%06d', $sideRank, $idRank, $idx);
        })->values();
    }

    /**
     * Validasi ketat baris entri jurnal (Double-Entry, non-header COA, nominal valid, dan seimbang).
     */
    private function validateJournalEntries(array $rawEntries): array
    {
        $totalDebit  = 0.0;
        $totalCredit = 0.0;
        $validRows   = [];
        $codes       = [];

        foreach ($rawEntries as $entry) {
            $code = trim((string) ($entry['account_code'] ?? ''));
            $d    = round((float) ($entry['debit'] ?? 0), 2);
            $c    = round((float) ($entry['credit'] ?? 0), 2);

            if ($d > 0 && $c > 0) {
                return [
                    'error' => 'Gagal: Satu baris akun hanya boleh diisi Debit ATAU Kredit, tidak keduanya.',
                ];
            }

            if ($d > 0 || $c > 0) {
                $totalDebit  += $d;
                $totalCredit += $c;
                $codes[]      = $code;
                $validRows[]  = [
                    'account_code' => $code,
                    'debit'        => $d,
                    'credit'       => $c,
                ];
            }
        }

        if (count($validRows) < 2 || $totalDebit <= 0) {
            return [
                'error' => 'Gagal: Minimal harus terdapat 2 baris akun aktif dengan nominal lebih dari 0.',
            ];
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return [
                'error' => 'Gagal: Total Debit harus sama dengan Total Kredit (selisih: Rp ' . number_format(abs($totalDebit - $totalCredit), 0, ',', '.') . ').',
            ];
        }

        // Pastikan tidak ada baris yang memposting ke akun Header (is_header = true)
        $headerCodes = Account::whereIn('code', array_unique($codes))
            ->where('is_header', true)
            ->pluck('code')
            ->all();

        if (!empty($headerCodes)) {
            return [
                'error' => 'Gagal: Akun Header (' . implode(', ', $headerCodes) . ') tidak boleh digunakan untuk transaksi jurnal. Pilih akun detail.',
            ];
        }

        $debitRows  = [];
        $creditRows = [];
        foreach ($validRows as $row) {
            if ($row['debit'] > 0) {
                $debitRows[] = $row;
            } else {
                $creditRows[] = $row;
            }
        }

        return [
            'rows'        => array_merge($debitRows, $creditRows),
            'totalDebit'  => $totalDebit,
            'totalCredit' => $totalCredit,
        ];
    }

    private function formatJournalPayload(Journal $j): array
    {
        $lock          = $this->inspectJournalLock($j->reference_no, $j->entries);
        $sortedEntries = $this->sortEntriesDebitFirst($j->entries);

        $entries = $sortedEntries->map(fn($e) => [
            'id'            => (int) $e->id,
            'account_code'  => $e->account_code,
            'debit'         => (float) $e->debit,
            'credit'        => (float) $e->credit,
            'is_reconciled' => (bool) ($e->is_reconciled ?? false),
            'account'       => $e->account ? [
                'code'           => $e->account->code,
                'name'           => $e->account->name,
                'normal_balance' => $e->account->normal_balance,
            ] : null,
        ])->values();

        return [
            'id'            => (int) $j->id,
            'date'          => $j->date,
            'description'   => $j->description,
            'reference_no'  => $j->reference_no,
            'total_debit'   => (float) $entries->sum('debit'),
            'total_credit'  => (float) $entries->sum('credit'),
            'is_locked'     => $lock['is_locked'],
            'is_reconciled' => $lock['is_reconciled'],
            'source_module' => $lock['source_module'],
            'lock_reason'   => $lock['lock_reason'],
            'entries'       => $entries,
        ];
    }

    private function getBankAccounts()
    {
        return Account::where(function ($query) {
            $query->where('code', 'LIKE', '10%')
                ->orWhere('code', 'LIKE', '11%');
        })
            ->where('is_header', false)
            ->orderBy('code', 'asc')
            ->get(['code', 'name']);
    }

    private function fetchBankJournals(string $accountCode, string $startDate, string $endDate): array
    {
        $saldoAwal  = 0.0;
        $endNextDay = $endDate !== '' ? Carbon::parse($endDate)->addDay()->toDateString() : '';

        if ($startDate !== '') {
            $saldoAwal = (float) (DB::table('journal_entries')
                ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
                ->where('journal_entries.account_code', $accountCode)
                ->where('journals.date', '<', $startDate)
                ->selectRaw('COALESCE(SUM(journal_entries.debit) - SUM(journal_entries.credit), 0) as balance')
                ->value('balance') ?? 0);
        }

        $journalIDs = DB::table('journal_entries')
            ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
            ->where('journal_entries.account_code', $accountCode)
            ->when($startDate !== '', fn($q) => $q->where('journals.date', '>=', $startDate))
            ->when($endNextDay !== '', fn($q) => $q->where('journals.date', '<', $endNextDay))
            ->distinct()
            ->pluck('journals.id');

        if ($journalIDs->isEmpty()) {
            return ['saldoAwal' => $saldoAwal, 'journals' => collect()];
        }

        $journals = Journal::with([
            'entries:id,journal_id,account_code,debit,credit,is_reconciled',
            'entries.account:code,name,normal_balance',
        ])
            ->whereIn('id', $journalIDs)
            ->orderBy('date', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'date', 'description', 'reference_no'])
            ->map(fn($j) => $this->formatJournalPayload($j))
            ->values();

        return ['saldoAwal' => $saldoAwal, 'journals' => $journals];
    }

    // GET /api/web/journals?account_code=...&start_date=...&end_date=...
    public function index(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('R', 'Kas & Bank')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin melihat data Kas & Bank.',
            ], 403);
        }

        $accountCode = trim((string) $request->query('account_code', ''));
        $startDate   = trim((string) $request->query('start_date', ''));
        $endDate     = trim((string) $request->query('end_date', ''));

        $key = $this->cacheKey('index_v5_' . md5("{$accountCode}|{$startDate}|{$endDate}"));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () use ($accountCode, $startDate, $endDate) {
            $banks    = $this->getBankAccounts();
            $accounts = Account::where('is_header', false)
                ->orderBy('code', 'asc')
                ->get(['code', 'name', 'normal_balance']);

            $saldoAwal = 0.0;
            $journals  = collect();

            if ($accountCode !== '') {
                $result    = $this->fetchBankJournals($accountCode, $startDate, $endDate);
                $saldoAwal = $result['saldoAwal'];
                $journals  = $result['journals'];
            }

            return [
                'banks'       => $banks,
                'accounts'    => $accounts,
                'journals'    => $journals,
                'accountCode' => $accountCode !== '' ? $accountCode : null,
                'startDate'   => $startDate !== '' ? $startDate : null,
                'endDate'     => $endDate !== '' ? $endDate : null,
                'saldoAwal'   => $saldoAwal,
            ];
        });

        // Permission dihitung di luar cache agar selalu akurat per role user
        $payload['permissions'] = [
            'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
            'can_update' => CompanySetting::canAction('U', 'Kas & Bank'),
            'can_delete' => CompanySetting::canAction('D', 'Kas & Bank'),
        ];

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/journals/memorial?start_date=...&end_date=...&scope=memorial|all
    public function memorialIndex(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('R', 'Kas & Bank')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin melihat Jurnal Umum / Memorial.',
            ], 403);
        }

        $startDate = trim((string) $request->query('start_date', ''));
        $endDate   = trim((string) $request->query('end_date', ''));
        $scope     = $request->query('scope', 'memorial') === 'all' ? 'all' : 'memorial';

        $key = $this->cacheKey('memorial_v5_' . md5("{$scope}|{$startDate}|{$endDate}"));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () use ($startDate, $endDate, $scope) {
            $accounts = Account::where('is_header', false)
                ->orderBy('code', 'asc')
                ->get(['code', 'name', 'normal_balance']);

            $endNextDay = $endDate !== '' ? Carbon::parse($endDate)->addDay()->toDateString() : '';

            $query = Journal::with([
                'entries:id,journal_id,account_code,debit,credit,is_reconciled',
                'entries.account:code,name,normal_balance',
            ])
                ->select(['id', 'date', 'description', 'reference_no'])
                ->when($scope === 'memorial', function ($q) {
                    $q->where(function ($sub) {
                        $sub->where('reference_no', 'LIKE', 'MEM-%')
                            ->orWhere('reference_no', 'LIKE', 'JU-%')
                            ->orWhere('reference_no', 'LIKE', 'OB-%');
                    });
                })
                ->when($startDate !== '', fn($q) => $q->where('date', '>=', $startDate))
                ->when($endNextDay !== '', fn($q) => $q->where('date', '<', $endNextDay))
                ->orderByDesc('date')
                ->orderByDesc('id');

            if ($startDate === '' && $endDate === '') {
                $query->limit(200);
            }

            $journals = $query->get()
                ->map(fn($j) => $this->formatJournalPayload($j))
                ->values();

            return [
                'accounts' => $accounts,
                'journals' => $journals,
                'scope'    => $scope,
            ];
        });

        $payload['permissions'] = [
            'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
            'can_update' => CompanySetting::canAction('U', 'Kas & Bank'),
            'can_delete' => CompanySetting::canAction('D', 'Kas & Bank'),
        ];

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // POST /api/web/journals
    public function store(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Kas & Bank')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin mencatat jurnal.',
            ], 403);
        }

        $validated = $request->validate([
            'date'                   => 'required|date',
            'description'            => 'required|string|max:500',
            'reference_no'           => 'nullable|string|max:100',
            'is_memorial'            => 'nullable|boolean',
            'entries'                => 'required|array|min:2',
            'entries.*.account_code' => 'required|exists:accounts,code',
            'entries.*.debit'        => 'nullable|numeric|min:0',
            'entries.*.credit'       => 'nullable|numeric|min:0',
        ]);

        $check = $this->validateJournalEntries($validated['entries']);
        if (isset($check['error'])) {
            return response()->json([
                'status'  => 'error',
                'message' => $check['error'],
            ], 422);
        }

        $refNo      = trim((string) ($validated['reference_no'] ?? ''));
        $isMemorial = (bool) ($validated['is_memorial'] ?? false);

        if ($isMemorial && $refNo === '') {
            $refNo = 'MEM-' . Carbon::parse($validated['date'])->format('Ymd') . '-' . Carbon::now()->format('His');
        }

        // Cegah user mengetik manual prefix sistem agar tidak bertabrakan dengan integritas sub-modul
        if ($refNo !== '') {
            $dummyCheck = $this->inspectJournalLock($refNo, collect());
            if ($dummyCheck['is_locked']) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Nomor referensi \"{$refNo}\" menggunakan kode khusus modul {$dummyCheck['source_module']}. Gunakan awalan lain seperti MEM- atau JU-.",
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $journal = Journal::create([
                'date'         => $validated['date'],
                'description'  => trim($validated['description']),
                'reference_no' => $refNo,
            ]);

            $insertRows = array_map(fn($row) => [
                'journal_id'    => $journal->id,
                'account_code'  => $row['account_code'],
                'debit'         => $row['debit'],
                'credit'        => $row['credit'],
                'is_reconciled' => 0,
            ], $check['rows']);

            JournalEntry::insert($insertRows);

            $loaded = $journal->fresh()->load([
                'entries:id,journal_id,account_code,debit,credit,is_reconciled',
                'entries.account:code,name,normal_balance',
            ]);

            AuditLog::record(
                'TAMBAH',
                'Kas & Bank',
                'Mencatat ' . ($isMemorial ? "Jurnal Memorial ({$refNo})" : 'Jurnal Manual') . ': ' . $journal->description . ' (Rp ' . number_format($check['totalDebit'], 0, ',', '.') . ')',
                'journals',
                null,
                $this->formatJournalPayload($loaded)
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => $isMemorial
                    ? "Jurnal Umum / Memorial ({$refNo}) berhasil disimpan."
                    : 'Jurnal Manual berhasil disimpan.',
                'data'    => $this->formatJournalPayload($loaded),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan transaksi jurnal: ' . $e->getMessage(),
            ], 500);
        }
    }

    // PUT /api/web/journals/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        if (!CompanySetting::canAction('U', 'Kas & Bank')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah jurnal.',
            ], 403);
        }

        $validated = $request->validate([
            'date'                   => 'required|date',
            'description'            => 'required|string|max:500',
            'reference_no'           => 'nullable|string|max:100',
            'entries'                => 'required|array|min:2',
            'entries.*.account_code' => 'required|exists:accounts,code',
            'entries.*.debit'        => 'nullable|numeric|min:0',
            'entries.*.credit'       => 'nullable|numeric|min:0',
        ]);

        $check = $this->validateJournalEntries($validated['entries']);
        if (isset($check['error'])) {
            return response()->json([
                'status'  => 'error',
                'message' => $check['error'],
            ], 422);
        }

        $newRefNo = trim((string) ($validated['reference_no'] ?? ''));

        DB::beginTransaction();
        try {
            $journal = Journal::with([
                'entries:id,journal_id,account_code,debit,credit,is_reconciled',
                'entries.account:code,name,normal_balance',
            ])
                ->lockForUpdate()
                ->findOrFail($id);

            // Kunci baris entries juga selama transaksi berlangsung
            $lockedEntries = JournalEntry::where('journal_id', $journal->id)
                ->lockForUpdate()
                ->get(['id', 'journal_id', 'account_code', 'debit', 'credit', 'is_reconciled']);

            // Cek ketat: tolak jika jurnal berasal dari sub-modul atau sudah terekonsiliasi
            $lock = $this->inspectJournalLock($journal->reference_no, $lockedEntries);
            if ($lock['is_locked']) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => $lock['lock_reason'],
                ], 422);
            }

            // Cegah pengubahan reference_no menjadi kode sistem sub-modul
            if ($newRefNo !== '' && strcasecmp($newRefNo, (string) ($journal->reference_no ?? '')) !== 0) {
                $newRefCheck = $this->inspectJournalLock($newRefNo, collect());
                if ($newRefCheck['is_locked']) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Nomor referensi \"{$newRefNo}\" merupakan kode khusus modul {$newRefCheck['source_module']}. Gunakan kode referensi lain.",
                    ], 422);
                }
            }

            $oldSnapshot = $this->formatJournalPayload($journal);

            $journal->update([
                'date'         => $validated['date'],
                'description'  => trim($validated['description']),
                'reference_no' => $newRefNo,
            ]);

            JournalEntry::where('journal_id', $journal->id)->delete();

            $insertRows = array_map(fn($row) => [
                'journal_id'    => $journal->id,
                'account_code'  => $row['account_code'],
                'debit'         => $row['debit'],
                'credit'        => $row['credit'],
                'is_reconciled' => 0,
            ], $check['rows']);

            JournalEntry::insert($insertRows);

            $fresh = $journal->fresh()->load([
                'entries:id,journal_id,account_code,debit,credit,is_reconciled',
                'entries.account:code,name,normal_balance',
            ]);
            $newSnapshot = $this->formatJournalPayload($fresh);

            $refLabel = $fresh->reference_no ?: "JRN-#{$fresh->id}";
            AuditLog::record(
                'UBAH',
                'Kas & Bank',
                "Memperbarui jurnal {$refLabel}: {$fresh->description} (Total: Rp " . number_format($check['totalDebit'], 0, ',', '.') . ')',
                'journals',
                $oldSnapshot,
                $newSnapshot
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Jurnal {$refLabel} berhasil diperbarui. Saldo Buku Besar & Neraca telah disesuaikan otomatis.",
                'data'    => $newSnapshot,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui transaksi jurnal: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/journals/{id}
    public function destroy(int $id): JsonResponse
    {
        if (!CompanySetting::canAction('D', 'Kas & Bank')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus jurnal.',
            ], 403);
        }

        DB::beginTransaction();
        try {
            $journal = Journal::with([
                'entries:id,journal_id,account_code,debit,credit,is_reconciled',
                'entries.account:code,name,normal_balance',
            ])
                ->lockForUpdate()
                ->findOrFail($id);

            $lockedEntries = JournalEntry::where('journal_id', $journal->id)
                ->lockForUpdate()
                ->get(['id', 'journal_id', 'account_code', 'debit', 'credit', 'is_reconciled']);

            // Cek ketat: tolak jika jurnal berasal dari sub-modul atau sudah terekonsiliasi
            $lock = $this->inspectJournalLock($journal->reference_no, $lockedEntries);
            if ($lock['is_locked']) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => $lock['lock_reason'],
                ], 422);
            }

            $oldSnapshot = $this->formatJournalPayload($journal);
            $refLabel    = $journal->reference_no ?: "JRN-#{$journal->id}";
            $totalDebit  = (float) $lockedEntries->sum('debit');

            JournalEntry::where('journal_id', $journal->id)->delete();
            $journal->delete();

            AuditLog::record(
                'HAPUS',
                'Kas & Bank',
                "Menghapus jurnal {$refLabel}: {$oldSnapshot['description']} (Rp " . number_format($totalDebit, 0, ',', '.') . ')',
                'journals',
                $oldSnapshot,
                null
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Jurnal {$refLabel} berhasil dihapus. Saldo akun, mutasi bank, dan laporan keuangan telah dihitung ulang secara otomatis.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus transaksi jurnal: ' . $e->getMessage(),
            ], 500);
        }
    }

    // GET /api/web/journals/export?account_code=...&start_date=...&end_date=...&type=internal|pajak&format=csv|json
    public function export(Request $request)
    {
        if (!CompanySetting::canAction('R', 'Kas & Bank')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin mengekspor mutasi Kas & Bank.',
            ], 403);
        }

        $accountCode = trim((string) $request->query('account_code', ''));
        $startDate   = trim((string) $request->query('start_date', ''));
        $endDate     = trim((string) $request->query('end_date', ''));
        $type        = $request->query('type', 'internal');
        $format      = $request->query('format', 'json');

        if ($accountCode === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pilih rekening bank terlebih dahulu.',
            ], 422);
        }

        $bank      = Account::where('code', $accountCode)->firstOrFail(['code', 'name']);
        $result    = $this->fetchBankJournals($accountCode, $startDate, $endDate);
        $saldoAwal = $result['saldoAwal'];
        $journals  = $result['journals'];

        $reportName = $type === 'pajak'
            ? 'LAPORAN MUTASI BANK (PAJAK)'
            : 'LAPORAN MUTASI BANK (INTERNAL)';

        if ($format === 'csv') {
            $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $bank->name);
            $headers  = [
                'Content-type'        => 'application/vnd.ms-excel',
                'Content-Disposition' => "attachment; filename=Mutasi_{$type}_{$safeName}.xls",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($journals, $bank, $saldoAwal, $reportName, $startDate, $endDate) {
                echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
                echo '<table border="0" style="font-family: Arial, sans-serif;">';
                echo '<tr><th colspan="9" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
                echo '<tr><th colspan="9" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
                echo '<tr><td colspan="9"></td></tr>';
                echo '<tr><td colspan="2"><strong>Buku Besar Akun:</strong></td><td colspan="7">' . e($bank->name) . ' (' . e($bank->code) . ')</td></tr>';
                $tglAwal  = $startDate !== '' ? Carbon::parse($startDate)->format('d/m/Y') : 'Awal';
                $tglAkhir = $endDate !== '' ? Carbon::parse($endDate)->format('d/m/Y') : 'Akhir';
                echo '<tr><td colspan="2"><strong>Periode:</strong></td><td colspan="7">' . $tglAwal . ' s/d ' . $tglAkhir . '</td></tr>';
                echo '<tr><td colspan="9"></td></tr></table>';

                echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
                echo '<thead style="background-color: #f1f5f9;"><tr>';
                echo '<th style="padding:8px; text-align:center;">No.</th>';
                echo '<th style="padding:8px; text-align:center;">Tanggal</th>';
                echo '<th style="padding:8px; text-align:center;">Uraian / Keterangan</th>';
                echo '<th style="padding:8px; text-align:center;">No. AKUN</th>';
                echo '<th style="padding:8px; text-align:center;">DEBET</th>';
                echo '<th style="padding:8px; text-align:center;">KREDIT</th>';
                echo '<th style="padding:8px; text-align:center;">SISA SALDO</th>';
                echo '<th style="padding:8px; background-color: #ffffff; border:none;"></th>';
                echo '<th style="padding:8px; text-align:center;">KETERANGAN / LAWAN</th>';
                echo '</tr></thead><tbody>';

                $runningBalance = $saldoAwal;
                $rowNumber      = 1;

                if ($startDate !== '') {
                    $color  = $runningBalance < 0 ? '#dc2626' : '#1d4ed8';
                    $salStr = $runningBalance < 0
                        ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
                        : 'Rp ' . number_format($runningBalance, 0, ',', '.');

                    echo '<tr style="background-color: #eff6ff;">';
                    echo '<td style="padding:8px; text-align:center; color: #94a3b8;">-</td>';
                    echo '<td style="padding:8px; text-align:center; color: #475569;">' . Carbon::parse($startDate)->format('d-M-Y') . '</td>';
                    echo '<td style="padding:8px; font-weight:bold; color: #1e40af;">SALDO AWAL (Pindahan)</td>';
                    echo '<td></td><td></td><td></td>';
                    echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $color . ';">' . $salStr . '</td>';
                    echo '<td style="background-color: #ffffff; border:none;"></td>';
                    echo '<td style="padding:8px; text-align:center; color: #64748b; font-style: italic;">Akumulasi historis</td>';
                    echo '</tr>';
                }

                foreach ($journals as $journal) {
                    $entryList  = array_values($journal['entries']->all());
                    $entryCount = count($entryList);

                    foreach ($entryList as $eIdx => $entry) {
                        $isBankRow       = ($entry['account_code'] == $bank->code);
                        $isLastInJournal = ($eIdx === $entryCount - 1);
                        if ($isBankRow) {
                            $runningBalance += ($entry['debit'] - $entry['credit']);
                        }

                        $desc = $journal['description'];
                        if (!empty($journal['reference_no']) && strpos($journal['description'], $journal['reference_no']) === false) {
                            $desc .= ' - ' . $journal['reference_no'];
                        }

                        $debit    = $entry['debit'] > 0 ? 'Rp ' . number_format($entry['debit'], 0, ',', '.') : '';
                        $credit   = $entry['credit'] > 0 ? 'Rp ' . number_format($entry['credit'], 0, ',', '.') : '';
                        $balColor = $runningBalance < 0 ? '#dc2626' : '#2563eb';
                        $balStr   = '';
                        if ($isBankRow) {
                            $balStr = $runningBalance < 0
                                ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
                                : 'Rp ' . number_format($runningBalance, 0, ',', '.');
                        }
                        $lawanName = $entry['account']['name'] ?? 'Tanpa Keterangan';
                        $rowBorder = $isLastInJournal ? 'border-bottom: 2px solid #475569;' : '';

                        echo '<tr>';
                        echo '<td style="padding:8px; text-align:center; ' . $rowBorder . '">' . $rowNumber++ . '</td>';
                        echo '<td style="padding:8px; text-align:center; ' . $rowBorder . '">' . Carbon::parse($journal['date'])->format('d-M-Y') . '</td>';
                        echo '<td style="padding:8px; ' . $rowBorder . '">' . e($desc) . '</td>';
                        echo '<td style="padding:8px; text-align:center; font-weight:bold; mso-number-format:\'\\@\'; ' . $rowBorder . '">' . e($entry['account_code']) . '</td>';
                        echo '<td style="padding:8px; text-align:right; ' . $rowBorder . '">' . $debit . '</td>';
                        echo '<td style="padding:8px; text-align:right; ' . $rowBorder . '">' . $credit . '</td>';
                        echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $balColor . '; ' . $rowBorder . '">' . $balStr . '</td>';
                        echo '<td style="background-color: #ffffff; border:none;"></td>';
                        echo '<td style="padding:8px; text-align:center; color: #475569; ' . $rowBorder . '">' . e($lawanName) . '</td>';
                        echo '</tr>';
                    }
                }
                echo '</tbody></table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'reportName' => $reportName,
                'bank'       => $bank,
                'saldoAwal'  => $saldoAwal,
                'startDate'  => $startDate !== '' ? $startDate : null,
                'endDate'    => $endDate !== '' ? $endDate : null,
                'journals'   => $journals,
            ],
        ]);
    }

    // GET /api/web/journals/reconciliation?account_code=...&month=YYYY-MM
    public function reconciliation(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('R', 'Kas & Bank')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin melihat Rekonsiliasi Bank.',
            ], 403);
        }

        $selectedBank  = trim((string) $request->query('account_code', ''));
        $selectedMonth = trim((string) $request->query('month', date('Y-m')));

        $key = $this->cacheKey('recon_v2_' . md5("{$selectedBank}|{$selectedMonth}"));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $cached = Cache::remember($key, now()->addSeconds(60), function () use ($selectedBank, $selectedMonth) {
            $allAccounts = Account::where('is_header', false)
                ->where(function ($q) {
                    $q->where('code', 'LIKE', '10%')
                        ->orWhere('code', 'LIKE', '11%')
                        ->orWhere('code', 'LIKE', '5%')
                        ->orWhere('code', 'LIKE', '6%')
                        ->orWhere('code', 'LIKE', '7%')
                        ->orWhere('code', 'LIKE', '8%');
                })
                ->orderBy('code', 'asc')
                ->get(['code', 'name']);

            $banks = $allAccounts
                ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
                ->values();

            // Beban: 7xx (termasuk 741 Admin Bank, 742 Provisi, 784/785 Pajak Bunga) & 62x-69x (kecuali 60x HPP)
            $expenseAccounts = $allAccounts
                ->filter(fn($a) => str_starts_with($a->code, '7') || (str_starts_with($a->code, '6') && !str_starts_with($a->code, '60')))
                ->values();

            // Pendapatan: 5xx (Penjualan) & 8xx (809 Pendapatan Lain-Lain / Bunga Bank)
            $incomeAccounts = $allAccounts
                ->filter(fn($a) => str_starts_with($a->code, '5') || str_starts_with($a->code, '8'))
                ->values();

            $entries             = collect();
            $systemBalance       = 0.0;
            $beginningReconciled = 0.0;

            if ($selectedBank !== '') {
                $year           = (int) substr($selectedMonth, 0, 4);
                $month          = (int) substr($selectedMonth, 5, 2);
                $startOfMonth   = Carbon::createFromDate($year, $month, 1)->toDateString();
                $nextMonthStart = Carbon::createFromDate($year, $month, 1)->addMonth()->toDateString();

                $entries = DB::table('journal_entries')
                    ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
                    ->where('journal_entries.account_code', $selectedBank)
                    ->where('journals.date', '>=', $startOfMonth)
                    ->where('journals.date', '<', $nextMonthStart)
                    ->orderBy('journals.date', 'asc')
                    ->orderBy('journal_entries.journal_id', 'asc')
                    ->orderBy('journal_entries.id', 'asc')
                    ->get([
                        'journal_entries.id',
                        'journal_entries.journal_id',
                        'journal_entries.debit',
                        'journal_entries.credit',
                        'journal_entries.is_reconciled',
                        'journals.date as journal_date',
                        'journals.reference_no',
                        'journals.description',
                    ])
                    ->map(fn($e) => [
                        'id'            => (int) $e->id,
                        'journal_id'    => (int) $e->journal_id,
                        'debit'         => (float) $e->debit,
                        'credit'        => (float) $e->credit,
                        'is_reconciled' => (bool) $e->is_reconciled,
                        'journal'       => [
                            'date'         => $e->journal_date,
                            'reference_no' => $e->reference_no,
                            'description'  => $e->description,
                        ],
                    ])
                    ->values();

                $balances = DB::table('journal_entries')
                    ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
                    ->where('journal_entries.account_code', $selectedBank)
                    ->where('journals.date', '<', $nextMonthStart)
                    ->selectRaw(
                        'COALESCE(SUM(journal_entries.debit) - SUM(journal_entries.credit), 0) as system_balance, ' .
                            'COALESCE(SUM(CASE WHEN journals.date < ? AND journal_entries.is_reconciled = 1 THEN journal_entries.debit - journal_entries.credit ELSE 0 END), 0) as beginning_reconciled',
                        [$startOfMonth]
                    )
                    ->first();

                $systemBalance       = (float) ($balances->system_balance ?? 0);
                $beginningReconciled = (float) ($balances->beginning_reconciled ?? 0);
            }

            return [
                'banks'               => $banks,
                'selectedBank'        => $selectedBank !== '' ? $selectedBank : null,
                'selectedMonth'       => $selectedMonth,
                'entries'             => $entries,
                'systemBalance'       => $systemBalance,
                'beginningReconciled' => $beginningReconciled,
                'expenseAccounts'     => $expenseAccounts,
                'incomeAccounts'      => $incomeAccounts,
            ];
        });

        $cached['permissions'] = [
            'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
            'can_update' => CompanySetting::canAction('U', 'Kas & Bank'),
        ];

        return response()->json([
            'status' => 'success',
            'data'   => $cached,
        ]);
    }

    // POST /api/web/journals/reconciliation/save
    public function saveReconciliation(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('U', 'Kas & Bank')) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin menyimpan rekonsiliasi.'], 403);
        }

        $validated = $request->validate([
            'account_code' => 'required|exists:accounts,code',
            'month'        => 'required|string',
            'entry_ids'    => 'nullable|array',
            'entry_ids.*'  => 'integer',
        ]);

        $year           = (int) substr($validated['month'], 0, 4);
        $month          = (int) substr($validated['month'], 5, 2);
        $startOfMonth   = Carbon::createFromDate($year, $month, 1)->toDateString();
        $nextMonthStart = Carbon::createFromDate($year, $month, 1)->addMonth()->toDateString();

        DB::beginTransaction();
        try {
            $entriesInMonth = DB::table('journal_entries')
                ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
                ->where('journal_entries.account_code', $validated['account_code'])
                ->where('journals.date', '>=', $startOfMonth)
                ->where('journals.date', '<', $nextMonthStart)
                ->pluck('journal_entries.id')
                ->all();

            if (!empty($entriesInMonth)) {
                JournalEntry::whereIn('id', $entriesInMonth)->update(['is_reconciled' => 0]);

                $validCheckedIds = array_values(array_intersect(
                    array_map('intval', $validated['entry_ids'] ?? []),
                    array_map('intval', $entriesInMonth)
                ));

                if (!empty($validCheckedIds)) {
                    JournalEntry::whereIn('id', $validCheckedIds)->update(['is_reconciled' => 1]);
                }
            }

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Hebat! Data Rekonsiliasi Bank bulan ini berhasil dicocokkan dan disimpan.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan rekonsiliasi: ' . $e->getMessage(),
            ], 500);
        }
    }

    // POST /api/web/journals/reconciliation/adjust
    public function reconciliationAdjust(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Kas & Bank')) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah penyesuaian bank.'], 403);
        }

        $validated = $request->validate([
            'date'             => 'required|date',
            'bank_code'        => 'required|exists:accounts,code',
            'adj_account_code' => 'required|exists:accounts,code',
            'type'             => 'required|in:in,out',
            'amount'           => 'required|numeric|min:1',
            'description'      => 'required|string|max:500',
        ]);

        if ($validated['bank_code'] === $validated['adj_account_code']) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun Bank dan Akun Lawan tidak boleh sama.',
            ], 422);
        }

        $hasHeader = Account::whereIn('code', [$validated['bank_code'], $validated['adj_account_code']])
            ->where('is_header', true)
            ->exists();

        if ($hasHeader) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun Header tidak boleh digunakan pada jurnal penyesuaian bank.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $jCode   = 'ADJ-BNK-' . Carbon::parse($validated['date'])->format('Ymd') . '-' . Carbon::now()->format('His');
            $journal = Journal::create([
                'date'         => $validated['date'],
                'description'  => '[Rekonsiliasi] ' . trim($validated['description']),
                'reference_no' => $jCode,
            ]);

            if ($validated['type'] === 'in') {
                JournalEntry::insert([
                    [
                        'journal_id'    => $journal->id,
                        'account_code'  => $validated['bank_code'],
                        'debit'         => $validated['amount'],
                        'credit'        => 0,
                        'is_reconciled' => 1,
                    ],
                    [
                        'journal_id'    => $journal->id,
                        'account_code'  => $validated['adj_account_code'],
                        'debit'         => 0,
                        'credit'        => $validated['amount'],
                        'is_reconciled' => 0,
                    ],
                ]);
            } else {
                JournalEntry::insert([
                    [
                        'journal_id'    => $journal->id,
                        'account_code'  => $validated['adj_account_code'],
                        'debit'         => $validated['amount'],
                        'credit'        => 0,
                        'is_reconciled' => 0,
                    ],
                    [
                        'journal_id'    => $journal->id,
                        'account_code'  => $validated['bank_code'],
                        'debit'         => 0,
                        'credit'        => $validated['amount'],
                        'is_reconciled' => 1,
                    ],
                ]);
            }

            $loaded = $journal->fresh()->load([
                'entries:id,journal_id,account_code,debit,credit,is_reconciled',
                'entries.account:code,name,normal_balance',
            ]);

            AuditLog::record(
                'TAMBAH',
                'Kas & Bank',
                "Mencatat Penyesuaian Rekonsiliasi Bank ({$jCode}): {$journal->description} (Rp " . number_format((float) $validated['amount'], 0, ',', '.') . ')',
                'journals',
                null,
                $this->formatJournalPayload($loaded)
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Jurnal Penyesuaian berhasil ditambahkan dan otomatis terekonsiliasi.',
                'data'    => $journal->load('entries:id,journal_id,account_code,debit,credit,is_reconciled'),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menambah penyesuaian: ' . $e->getMessage(),
            ], 500);
        }
    }

    // GET /api/web/journals/ledger?account_code=...&start_date=...&end_date=...
    public function ledger(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('R', 'Kas & Bank')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin melihat Buku Besar (General Ledger).',
            ], 403);
        }

        $selectedAccountCode = trim((string) $request->query('account_code', ''));
        $startDate           = trim((string) $request->query('start_date', Carbon::now()->startOfMonth()->toDateString()));
        $endDate             = trim((string) $request->query('end_date', Carbon::now()->endOfMonth()->toDateString()));

        $key = $this->cacheKey('ledger_v2_' . md5("{$selectedAccountCode}|{$startDate}|{$endDate}"));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () use ($selectedAccountCode, $startDate, $endDate) {
            $accounts = Account::where('is_header', false)
                ->orderBy('code', 'asc')
                ->get(['code', 'name', 'normal_balance']);

            $entries          = collect();
            $beginningBalance = 0.0;
            $selectedAccount  = null;

            if ($selectedAccountCode !== '') {
                $selectedAccount = $accounts->firstWhere('code', $selectedAccountCode)
                    ?? Account::where('code', $selectedAccountCode)->first(['code', 'name', 'normal_balance']);

                if ($selectedAccount) {
                    $endNextDay      = Carbon::parse($endDate)->addDay()->toDateString();
                    $effectiveNormal = $this->resolveEffectiveNormalBalance(
                        (string) $selectedAccount->code,
                        $selectedAccount->normal_balance
                    );

                    $prev = DB::table('journal_entries')
                        ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
                        ->where('journal_entries.account_code', $selectedAccountCode)
                        ->where('journals.date', '<', $startDate)
                        ->selectRaw('COALESCE(SUM(journal_entries.debit), 0) as total_debit, COALESCE(SUM(journal_entries.credit), 0) as total_credit')
                        ->first();

                    $prevDebit  = (float) ($prev->total_debit ?? 0);
                    $prevKredit = (float) ($prev->total_credit ?? 0);

                    $beginningBalance = $effectiveNormal === 'K'
                        ? ($prevKredit - $prevDebit)
                        : ($prevDebit - $prevKredit);

                    $entries = DB::table('journal_entries')
                        ->join('journals', 'journal_entries.journal_id', '=', 'journals.id')
                        ->where('journal_entries.account_code', $selectedAccountCode)
                        ->where('journals.date', '>=', $startDate)
                        ->where('journals.date', '<', $endNextDay)
                        ->orderBy('journals.date', 'asc')
                        ->orderBy('journal_entries.journal_id', 'asc')
                        ->orderBy('journal_entries.id', 'asc')
                        ->get([
                            'journal_entries.id',
                            'journal_entries.journal_id',
                            'journal_entries.debit',
                            'journal_entries.credit',
                            'journals.date as journal_date',
                            'journals.reference_no',
                            'journals.description',
                        ])
                        ->map(fn($e) => [
                            'id'         => (int) $e->id,
                            'journal_id' => (int) $e->journal_id,
                            'debit'      => (float) $e->debit,
                            'credit'     => (float) $e->credit,
                            'journal'    => [
                                'date'         => $e->journal_date,
                                'reference_no' => $e->reference_no,
                                'description'  => $e->description,
                            ],
                        ])
                        ->values();
                }
            }

            return [
                'accounts'            => $accounts,
                'selectedAccountCode' => $selectedAccountCode !== '' ? $selectedAccountCode : null,
                'selectedAccount'     => $selectedAccount,
                'startDate'           => $startDate,
                'endDate'             => $endDate,
                'entries'             => $entries,
                'beginningBalance'    => $beginningBalance,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }
}
