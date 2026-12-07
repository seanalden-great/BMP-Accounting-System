<?php

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\CompanySetting;
use App\Models\Journal;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalController extends Controller
{
    private function getBankAccounts()
    {
        return Account::where(function ($query) {
            $query->where('code', 'LIKE', '10%')
                ->orWhere('code', 'LIKE', '11%');
        })
            ->where('is_header', false)
            ->orderBy('code', 'asc')
            ->get();
    }

    // GET /api/web/journals?account_code=...&start_date=...&end_date=...
    public function index(Request $request): JsonResponse
    {
        $banks       = $this->getBankAccounts();
        $accountCode = $request->query('account_code');
        $startDate   = $request->query('start_date');
        $endDate     = $request->query('end_date');
        $saldoAwal   = 0.0;
        $journals    = collect();

        if ($accountCode) {
            $journalIDs = JournalEntry::where('account_code', $accountCode)
                ->pluck('journal_id')
                ->unique();

            if ($journalIDs->isNotEmpty()) {
                $query = Journal::with(['entries.account'])
                    ->whereIn('id', $journalIDs);

                if ($startDate) {
                    $query->whereDate('date', '>=', $startDate);

                    $openingDebits = (float) JournalEntry::where('account_code', $accountCode)
                        ->whereHas('journal', fn($q) => $q->whereDate('date', '<', $startDate))
                        ->sum('debit');

                    $openingCredits = (float) JournalEntry::where('account_code', $accountCode)
                        ->whereHas('journal', fn($q) => $q->whereDate('date', '<', $startDate))
                        ->sum('credit');

                    $saldoAwal = $openingDebits - $openingCredits;
                }

                if ($endDate) {
                    $query->whereDate('date', '<=', $endDate);
                }

                $journals = $query->orderBy('date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get()
                    ->map(function ($j) {
                        return [
                            'id'           => $j->id,
                            'date'         => $j->date,
                            'description'  => $j->description,
                            'reference_no' => $j->reference_no,
                            'entries'      => $j->entries->map(fn($e) => [
                                'id'           => $e->id,
                                'account_code' => $e->account_code,
                                'debit'        => (float) $e->debit,
                                'credit'       => (float) $e->credit,
                                'account'      => $e->account ? [
                                    'code' => $e->account->code,
                                    'name' => $e->account->name,
                                ] : null,
                            ])->values(),
                        ];
                    })
                    ->values();
            }
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'banks'       => $banks,
                'journals'    => $journals,
                'accountCode' => $accountCode,
                'startDate'   => $startDate,
                'endDate'     => $endDate,
                'saldoAwal'   => $saldoAwal,
            ],
        ]);
    }

    // POST /api/web/journals
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date'                   => 'required|date',
            'description'            => 'required|string',
            'reference_no'           => 'nullable|string',
            'entries'                => 'required|array|min:2',
            'entries.*.account_code' => 'required|exists:accounts,code',
            'entries.*.debit'        => 'nullable|numeric|min:0',
            'entries.*.credit'       => 'nullable|numeric|min:0',
        ]);

        $totalDebit  = 0.0;
        $totalCredit = 0.0;
        foreach ($validated['entries'] as $entry) {
            $totalDebit  += (float) ($entry['debit'] ?? 0);
            $totalCredit += (float) ($entry['credit'] ?? 0);
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal: Total Debit harus sama dengan Total Kredit!',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $journal = Journal::create([
                'date'         => $validated['date'],
                'description'  => $validated['description'],
                'reference_no' => $validated['reference_no'] ?? '',
            ]);

            foreach ($validated['entries'] as $entry) {
                $d = (float) ($entry['debit'] ?? 0);
                $c = (float) ($entry['credit'] ?? 0);
                if ($d > 0 || $c > 0) {
                    JournalEntry::create([
                        'journal_id'   => $journal->id,
                        'account_code' => $entry['account_code'],
                        'debit'        => $d,
                        'credit'       => $c,
                    ]);
                }
            }

            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => 'Jurnal Manual berhasil disimpan.',
                'data'    => $journal->load('entries.account'),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan transaksi jurnal: ' . $e->getMessage(),
            ], 500);
        }
    }

    // GET /api/web/journals/export?account_code=...&start_date=...&end_date=...&type=internal|pajak&format=csv|json
    public function export(Request $request)
    {
        $accountCode = $request->query('account_code');
        $startDate   = $request->query('start_date');
        $endDate     = $request->query('end_date');
        $type        = $request->query('type', 'internal');
        $format      = $request->query('format', 'json');

        if (!$accountCode) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pilih rekening bank terlebih dahulu.',
            ], 422);
        }

        $bank = Account::where('code', $accountCode)->firstOrFail();
        $saldoAwal = 0.0;
        $journalIDs = JournalEntry::where('account_code', $accountCode)->pluck('journal_id')->unique();
        $journals = collect();

        if ($journalIDs->isNotEmpty()) {
            $query = Journal::with(['entries.account'])->whereIn('id', $journalIDs);
            if ($startDate) {
                $query->whereDate('date', '>=', $startDate);
                $saldoAwal = (float) (JournalEntry::where('account_code', $accountCode)
                    ->whereHas('journal', fn($q) => $q->whereDate('date', '<', $startDate))
                    ->selectRaw('SUM(debit) - SUM(credit) as balance')
                    ->value('balance') ?? 0);
            }
            if ($endDate) {
                $query->whereDate('date', '<=', $endDate);
            }
            $journals = $query->orderBy('date', 'asc')->orderBy('id', 'asc')->get();
        }

        $reportName = $type === 'pajak'
            ? 'LAPORAN MUTASI BANK (PAJAK)'
            : 'LAPORAN MUTASI BANK (INTERNAL)';

        if ($format === 'csv') {
            $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $bank->name);
            $headers = [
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
                $tglAwal  = $startDate ? Carbon::parse($startDate)->format('d/m/Y') : 'Awal';
                $tglAkhir = $endDate ? Carbon::parse($endDate)->format('d/m/Y') : 'Akhir';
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
                $rowNumber = 1;

                if ($startDate) {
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
                    foreach ($journal->entries as $entry) {
                        $isBankRow = ($entry->account_code == $bank->code);
                        if ($isBankRow) {
                            $runningBalance += ($entry->debit - $entry->credit);
                        }

                        $desc = $journal->description;
                        if ($journal->reference_no && strpos($journal->description, $journal->reference_no) === false) {
                            $desc .= ' - ' . $journal->reference_no;
                        }

                        $debit    = $entry->debit > 0 ? 'Rp ' . number_format($entry->debit, 0, ',', '.') : '';
                        $credit   = $entry->credit > 0 ? 'Rp ' . number_format($entry->credit, 0, ',', '.') : '';
                        $balColor = $runningBalance < 0 ? '#dc2626' : '#2563eb';
                        $balStr   = '';
                        if ($isBankRow) {
                            $balStr = $runningBalance < 0
                                ? '(Rp ' . number_format(abs($runningBalance), 0, ',', '.') . ')'
                                : 'Rp ' . number_format($runningBalance, 0, ',', '.');
                        }
                        $lawanName = $entry->account ? $entry->account->name : 'Tanpa Keterangan';

                        echo '<tr>';
                        echo '<td style="padding:8px; text-align:center;">' . $rowNumber++ . '</td>';
                        echo '<td style="padding:8px; text-align:center;">' . Carbon::parse($journal->date)->format('d-M-Y') . '</td>';
                        echo '<td style="padding:8px;">' . e($desc) . '</td>';
                        echo '<td style="padding:8px; text-align:center; font-weight:bold;">' . e($entry->account_code) . '</td>';
                        echo '<td style="padding:8px; text-align:right;">' . $debit . '</td>';
                        echo '<td style="padding:8px; text-align:right;">' . $credit . '</td>';
                        echo '<td style="padding:8px; text-align:right; font-weight:bold; color: ' . $balColor . ';">' . $balStr . '</td>';
                        echo '<td style="background-color: #ffffff; border:none;"></td>';
                        echo '<td style="padding:8px; text-align:center; color: #475569;">' . e($lawanName) . '</td>';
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
                'startDate'  => $startDate,
                'endDate'    => $endDate,
                'journals'   => $journals,
            ],
        ]);
    }

    // GET /api/web/journals/reconciliation?account_code=...&month=YYYY-MM
    public function reconciliation(Request $request): JsonResponse
    {
        $banks         = $this->getBankAccounts();
        $selectedBank  = $request->query('account_code');
        $selectedMonth = $request->query('month', date('Y-m'));

        $entries             = collect();
        $systemBalance       = 0.0;
        $beginningReconciled = 0.0;

        if ($selectedBank) {
            $year         = (int) substr($selectedMonth, 0, 4);
            $month        = (int) substr($selectedMonth, 5, 2);
            $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfDay();
            $endOfMonth   = Carbon::createFromDate($year, $month, 1)->endOfMonth();

            $entries = JournalEntry::with('journal')
                ->where('account_code', $selectedBank)
                ->whereHas('journal', fn($q) => $q->whereYear('date', $year)->whereMonth('date', $month))
                ->get()
                ->sortBy(fn($e) => ($e->journal->date ?? '') . '-' . str_pad((string) $e->journal_id, 10, '0', STR_PAD_LEFT))
                ->map(fn($e) => [
                    'id'            => $e->id,
                    'journal_id'    => $e->journal_id,
                    'debit'         => (float) $e->debit,
                    'credit'        => (float) $e->credit,
                    'is_reconciled' => (bool) $e->is_reconciled,
                    'journal'       => $e->journal ? [
                        'date'         => $e->journal->date,
                        'reference_no' => $e->journal->reference_no,
                        'description'  => $e->journal->description,
                    ] : null,
                ])
                ->values();

            $systemBalance = (float) (JournalEntry::where('account_code', $selectedBank)
                ->whereHas('journal', fn($q) => $q->whereDate('date', '<=', $endOfMonth))
                ->selectRaw('SUM(debit) - SUM(credit) as balance')
                ->value('balance') ?? 0);

            $beginningReconciled = (float) (JournalEntry::where('account_code', $selectedBank)
                ->where('is_reconciled', 1)
                ->whereHas('journal', fn($q) => $q->whereDate('date', '<', $startOfMonth))
                ->selectRaw('SUM(debit) - SUM(credit) as balance')
                ->value('balance') ?? 0);
        }

        $expenseAccounts = Account::where(function ($q) {
            $q->where('code', 'LIKE', '7%')->orWhere('code', 'LIKE', '8%');
        })->where('is_header', false)->orderBy('code', 'asc')->get();

        $incomeAccounts = Account::where(function ($q) {
            $q->where('code', 'LIKE', '4%')->orWhere('code', 'LIKE', '9%');
        })->where('is_header', false)->orderBy('code', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'banks'               => $banks,
                'selectedBank'        => $selectedBank,
                'selectedMonth'       => $selectedMonth,
                'entries'             => $entries,
                'systemBalance'       => $systemBalance,
                'beginningReconciled' => $beginningReconciled,
                'expenseAccounts'     => $expenseAccounts,
                'incomeAccounts'      => $incomeAccounts,
                'permissions'         => [
                    'can_create' => CompanySetting::canAction('C', 'Kas & Bank'),
                    'can_update' => CompanySetting::canAction('U', 'Kas & Bank'),
                ],
            ],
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

        $year  = (int) substr($validated['month'], 0, 4);
        $month = (int) substr($validated['month'], 5, 2);

        DB::beginTransaction();
        try {
            $entriesInMonth = JournalEntry::where('account_code', $validated['account_code'])
                ->whereHas('journal', fn($q) => $q->whereYear('date', $year)->whereMonth('date', $month))
                ->pluck('id');

            JournalEntry::whereIn('id', $entriesInMonth)->update(['is_reconciled' => 0]);

            if (!empty($validated['entry_ids'])) {
                JournalEntry::whereIn('id', $validated['entry_ids'])
                    ->whereIn('id', $entriesInMonth)
                    ->update(['is_reconciled' => 1]);
            }

            DB::commit();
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
            'description'      => 'required|string',
        ]);

        DB::beginTransaction();
        try {
            $jCode = 'ADJ-BNK-' . Carbon::parse($validated['date'])->format('YmdHis');
            $journal = Journal::create([
                'date'         => $validated['date'],
                'description'  => '[Rekonsiliasi] ' . $validated['description'],
                'reference_no' => $jCode,
            ]);

            if ($validated['type'] === 'in') {
                JournalEntry::create([
                    'journal_id'    => $journal->id,
                    'account_code'  => $validated['bank_code'],
                    'debit'         => $validated['amount'],
                    'credit'        => 0,
                    'is_reconciled' => 1,
                ]);
                JournalEntry::create([
                    'journal_id'   => $journal->id,
                    'account_code' => $validated['adj_account_code'],
                    'debit'        => 0,
                    'credit'       => $validated['amount'],
                ]);
            } else {
                JournalEntry::create([
                    'journal_id'   => $journal->id,
                    'account_code' => $validated['adj_account_code'],
                    'debit'        => $validated['amount'],
                    'credit'       => 0,
                ]);
                JournalEntry::create([
                    'journal_id'    => $journal->id,
                    'account_code'  => $validated['bank_code'],
                    'debit'         => 0,
                    'credit'        => $validated['amount'],
                    'is_reconciled' => 1,
                ]);
            }

            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => 'Jurnal Penyesuaian berhasil ditambahkan dan otomatis terekonsiliasi.',
                'data'    => $journal->load('entries'),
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
        $accounts = Account::where('is_header', false)->orderBy('code', 'asc')->get();

        $selectedAccountCode = $request->query('account_code');
        $startDate           = $request->query('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate             = $request->query('end_date', Carbon::now()->endOfMonth()->toDateString());

        $entries          = collect();
        $beginningBalance = 0.0;
        $selectedAccount  = null;

        if ($selectedAccountCode) {
            $selectedAccount = Account::where('code', $selectedAccountCode)->first();

            if ($selectedAccount) {
                $prevEntries = JournalEntry::where('account_code', $selectedAccountCode)
                    ->whereHas('journal', fn($q) => $q->whereDate('date', '<', $startDate))
                    ->get();

                $prevDebit  = (float) $prevEntries->sum('debit');
                $prevKredit = (float) $prevEntries->sum('credit');

                $beginningBalance = $selectedAccount->normal_balance === 'K'
                    ? ($prevKredit - $prevDebit)
                    : ($prevDebit - $prevKredit);

                $entries = JournalEntry::with('journal')
                    ->where('account_code', $selectedAccountCode)
                    ->whereHas('journal', fn($q) => $q->whereBetween('date', [$startDate, $endDate]))
                    ->get()
                    ->sortBy(fn($e) => ($e->journal->date ?? '') . '-' . str_pad((string) $e->journal_id, 10, '0', STR_PAD_LEFT))
                    ->map(fn($e) => [
                        'id'         => $e->id,
                        'journal_id' => $e->journal_id,
                        'debit'      => (float) $e->debit,
                        'credit'     => (float) $e->credit,
                        'journal'    => $e->journal ? [
                            'date'         => $e->journal->date,
                            'reference_no' => $e->journal->reference_no,
                            'description'  => $e->journal->description,
                        ] : null,
                    ])
                    ->values();
            }
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'accounts'            => $accounts,
                'selectedAccountCode' => $selectedAccountCode,
                'selectedAccount'     => $selectedAccount,
                'startDate'           => $startDate,
                'endDate'             => $endDate,
                'entries'             => $entries,
                'beginningBalance'    => $beginningBalance,
            ],
        ]);
    }
}