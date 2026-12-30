<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\AuditLog;
// use App\Models\CompanySetting;
// use App\Models\JournalEntry;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

// class AccountController extends Controller
// {
//     // Helper terpusat untuk menghitung saldo & hierarki CoA
//     private function buildCoaData(): array
//     {
//         $accounts = Account::orderBy('code', 'asc')->get();

//         $sums = JournalEntry::select(
//             'account_code',
//             DB::raw('SUM(debit) as total_debit'),
//             DB::raw('SUM(credit) as total_credit')
//         )
//             ->groupBy('account_code')
//             ->get()
//             ->keyBy('account_code');

//         $response = [];
//         $grandTotalDebit = 0.0;
//         $grandTotalKredit = 0.0;

//         foreach ($accounts as $i => $acc) {
//             $debit = 0.0;
//             $kredit = 0.0;

//             if ($acc->is_header) {
//                 for ($j = $i + 1; $j < count($accounts); $j++) {
//                     $child = $accounts[$j];
//                     if ($child->level <= $acc->level) {
//                         break;
//                     }
//                     if (!$child->is_header && isset($sums[$child->code])) {
//                         $debit += (float) $sums[$child->code]->total_debit;
//                         $kredit += (float) $sums[$child->code]->total_credit;
//                     }
//                 }
//             } else {
//                 if (isset($sums[$acc->code])) {
//                     $debit = (float) $sums[$acc->code]->total_debit;
//                     $kredit = (float) $sums[$acc->code]->total_credit;
//                 }
//                 // Hanya akun detail yang masuk Grand Total agar tidak double-counting
//                 $grandTotalDebit += $debit;
//                 $grandTotalKredit += $kredit;
//             }

//             if ($acc->normal_balance === 'D') {
//                 $sisa = $debit - $kredit;
//             } elseif ($acc->normal_balance === 'K') {
//                 $sisa = $kredit - $debit;
//             } else {
//                 // Kelompok 3 (Kewajiban), 4 (Modal), 5 (Pendapatan), 21 (Akum. Penyusutan) bersaldo normal Kredit
//                 if (
//                     str_starts_with($acc->code, '3') ||
//                     str_starts_with($acc->code, '4') ||
//                     str_starts_with($acc->code, '5') ||
//                     str_starts_with($acc->code, '21')
//                 ) {
//                     $sisa = $kredit - $debit;
//                 } else {
//                     $sisa = $debit - $kredit;
//                 }
//             }

//             $response[] = [
//                 'code'     => $acc->code,
//                 'name'     => $acc->name,
//                 'isHeader' => (bool) $acc->is_header,
//                 'pos'      => $acc->normal_balance,
//                 'level'    => (int) $acc->level,
//                 'debit'    => $debit > 0 ? $debit : null,
//                 'kredit'   => $kredit > 0 ? $kredit : null,
//                 'sisa'     => $sisa,
//             ];
//         }

//         return compact('response', 'grandTotalDebit', 'grandTotalKredit');
//     }

//     // GET /api/web/accounts
//     public function index(): JsonResponse
//     {
//         $data = $this->buildCoaData();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'accounts'         => $data['response'],
//                 'grandTotalDebit'  => $data['grandTotalDebit'],
//                 'grandTotalKredit' => $data['grandTotalKredit'],
//                 'permissions'      => [
//                     'can_create' => CompanySetting::canAction('C', 'Akun CoA'),
//                     'can_update' => CompanySetting::canAction('U', 'Akun CoA'),
//                     'can_delete' => CompanySetting::canAction('D', 'Akun CoA'),
//                 ],
//             ],
//         ]);
//     }

//     // POST /api/web/accounts
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah akun CoA.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'code'           => 'required|string|unique:accounts,code',
//             'name'           => 'required|string',
//             'is_header'      => 'boolean',
//             'normal_balance' => 'required|in:D,K,-',
//             'level'          => 'required|integer|min:0|max:10',
//         ]);

//         try {
//             $validated['is_header'] = $request->boolean('is_header');
//             $account = Account::create($validated);

//             AuditLog::record('MEMBUAT', 'Akun COA', "Membuat akun COA baru: [{$account->code}] {$account->name}");

//             return response()->json([
//                 'status'  => 'success',
//                 'success' => true,
//                 'message' => 'Akun berhasil ditambahkan.',
//                 'data'    => $account,
//                 'account' => $account,
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Gagal menyimpan akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/accounts/{code}
//     public function update(Request $request, string $code): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah akun CoA.',
//             ], 403);
//         }

//         $account = Account::findOrFail($code);

//         $validated = $request->validate([
//             'name'           => 'required|string',
//             'is_header'      => 'boolean',
//             'normal_balance' => 'required|in:D,K,-',
//             'level'          => 'required|integer|min:0|max:10',
//         ]);

//         try {
//             $validated['is_header'] = $request->boolean('is_header');
//             $account->update($validated);

//             AuditLog::record('MENGUBAH', 'Akun COA', "Memperbarui akun COA: [{$account->code}] {$account->name}");

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Akun berhasil diperbarui.',
//                 'data'    => $account->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/accounts/{code}
//     public function destroy(string $code): JsonResponse
//     {
//         if (!CompanySetting::canAction('D', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus akun CoA.',
//             ], 403);
//         }

//         $count = JournalEntry::where('account_code', $code)->count();
//         if ($count > 0) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akun tidak bisa dihapus karena memiliki riwayat jurnal!',
//             ], 422);
//         }

//         try {
//             $account = Account::findOrFail($code);
//             $accInfo = "[{$account->code}] {$account->name}";
//             $account->delete();

//             AuditLog::record('MENGHAPUS', 'Akun COA', "Menghapus akun COA: {$accInfo}");

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Akun berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/accounts/export?type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $type   = $request->query('type', 'internal');
//         $format = $request->query('format', 'json');

//         $data             = $this->buildCoaData();
//         $response         = $data['response'];
//         $grandTotalDebit  = $data['grandTotalDebit'];
//         $grandTotalKredit = $data['grandTotalKredit'];

//         $reportName = $type === 'pajak'
//             ? 'CHART OF ACCOUNTS (PAJAK)'
//             : 'CHART OF ACCOUNTS (INTERNAL)';

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=CoA_{$type}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($response, $reportName, $grandTotalDebit, $grandTotalKredit) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0"><tr><th colspan="6" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="6" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="6"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;">';
//                 echo '<tr><th rowspan="2" style="padding:8px; text-align:center;">CoA</th><th rowspan="2" style="padding:8px; text-align:center;">Nama Account</th><th rowspan="2" style="padding:8px; text-align:center;">Pos</th><th colspan="2" style="padding:8px; text-align:center;">Saldo</th><th rowspan="2" style="padding:8px; text-align:center;">SISA SALDO</th></tr>';
//                 echo '<tr><th style="padding:8px; text-align:center; background-color: #f1f5f9;">D</th><th style="padding:8px; text-align:center; background-color: #f1f5f9;">K</th></tr></thead><tbody>';

//                 foreach ($response as $acc) {
//                     $fontWeight = $acc['isHeader'] ? 'font-weight:bold;' : 'font-weight:normal;';
//                     $indent     = ($acc['level'] * 15) . 'px';
//                     $debit      = $acc['debit'] ? 'Rp ' . number_format($acc['debit'], 0, ',', '.') : '';
//                     $kredit     = $acc['kredit'] ? 'Rp ' . number_format($acc['kredit'], 0, ',', '.') : '';

//                     $balColor = $acc['sisa'] < 0 ? '#dc2626' : '#1d4ed8';
//                     $balStr   = '';
//                     if ($acc['sisa'] > 0) {
//                         $balStr = 'Rp ' . number_format($acc['sisa'], 0, ',', '.');
//                     } elseif ($acc['sisa'] < 0) {
//                         $balStr = '(Rp ' . number_format(abs($acc['sisa']), 0, ',', '.') . ')';
//                     }

//                     echo '<tr><td style="padding:8px; ' . $fontWeight . '">' . e($acc['code']) . '</td>';
//                     echo '<td style="padding:8px; padding-left:' . $indent . '; ' . $fontWeight . '">' . e($acc['name']) . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . e($acc['pos']) . '</td>';
//                     echo '<td style="padding:8px; text-align:right;">' . $debit . '</td><td style="padding:8px; text-align:right;">' . $kredit . '</td>';
//                     echo '<td style="padding:8px; text-align:right; font-weight:bold; color:' . $balColor . ';">' . $balStr . '</td></tr>';
//                 }

//                 $isBalanced  = (round($grandTotalDebit, 2) === round($grandTotalKredit, 2));
//                 $status      = $isBalanced ? 'SEIMBANG (BALANCE)' : 'TIDAK SEIMBANG';
//                 $statusColor = $isBalanced ? '#10b981' : '#ef4444';

//                 echo '<tr style="background-color: #1e293b; color: white; font-weight: bold;">';
//                 echo '<td colspan="3" style="padding:8px; text-align:right;">TOTAL NERACA SALDO (MUTASI DETAIL)</td>';
//                 echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($grandTotalDebit, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($grandTotalKredit, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:center; color: ' . $statusColor . ';">' . $status . '</td>';
//                 echo '</tr></tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName'       => $reportName,
//                 'accounts'         => $response,
//                 'grandTotalDebit'  => $grandTotalDebit,
//                 'grandTotalKredit' => $grandTotalKredit,
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\AuditLog;
// use App\Models\CompanySetting;
// use App\Models\JournalEntry;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Schema;
// use Illuminate\Validation\Rule;

// class AccountController extends Controller
// {
//     private const CACHE_KEY = 'api_web_accounts_coa_v1';

//     private ?bool $hasExcludeReportColumn = null;

//     private function supportsExcludeReportColumn(): bool
//     {
//         if ($this->hasExcludeReportColumn === null) {
//             $this->hasExcludeReportColumn = Schema::hasColumn('accounts', 'exclude_from_report');
//         }

//         return $this->hasExcludeReportColumn;
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::forget(self::CACHE_KEY);
//         Cache::forget('api_web_dashboard_v2');
//         Cache::forget('api_web_global_notifications_v2');

//         foreach (
//             [
//                 'api_web_accounts_ver',
//                 'api_web_journals_ver',
//                 'api_web_expenses_ver',
//                 'api_web_fixed_assets_ver',
//                 'api_web_purchases_ver',
//                 'api_web_sales_ver',
//             ] as $verKey
//         ) {
//             Cache::put($verKey, (int) Cache::get($verKey, 1) + 1, now()->addDays(7));
//         }
//     }

//     // 1 Query SQL (LEFT JOIN agregasi jurnal) + single-pass stack O(N) untuk roll-up saldo header
//     private function buildCoaData(): array
//     {
//         $sumsSub = DB::table('journal_entries')
//             ->select(
//                 'account_code',
//                 DB::raw('COALESCE(SUM(debit), 0) as total_debit'),
//                 DB::raw('COALESCE(SUM(credit), 0) as total_credit')
//             )
//             ->groupBy('account_code');

//         // $accounts = DB::table('accounts')
//         //     ->leftJoinSub($sumsSub, 'je', function ($join) {
//         //         $join->on('accounts.code', '=', 'je.account_code');
//         //     })
//         //     ->orderBy('accounts.code', 'asc')
//         //     ->get([
//         //         'accounts.code',
//         //         'accounts.name',
//         //         'accounts.is_header',
//         //         'accounts.normal_balance',
//         //         'accounts.level',
//         //         DB::raw('COALESCE(je.total_debit, 0) as total_debit'),
//         //         DB::raw('COALESCE(je.total_credit, 0) as total_credit'),
//         //     ]);

//         $selectCols = [
//             'accounts.code',
//             'accounts.name',
//             'accounts.is_header',
//             'accounts.normal_balance',
//             'accounts.level',
//             DB::raw('COALESCE(je.total_debit, 0) as total_debit'),
//             DB::raw('COALESCE(je.total_credit, 0) as total_credit'),
//         ];

//         if ($this->supportsExcludeReportColumn()) {
//             $selectCols[] = 'accounts.exclude_from_report';
//         }

//         $accounts = DB::table('accounts')
//             ->leftJoinSub($sumsSub, 'je', function ($join) {
//                 $join->on('accounts.code', '=', 'je.account_code');
//             })
//             ->orderBy('accounts.code', 'asc')
//             ->get($selectCols);

//         $rawRows          = [];
//         $headerStack      = [];
//         $grandTotalDebit  = 0.0;
//         $grandTotalKredit = 0.0;

//         foreach ($accounts as $idx => $acc) {
//             $level    = (int) $acc->level;
//             $isHeader = (bool) $acc->is_header;
//             $debit    = $isHeader ? 0.0 : (float) $acc->total_debit;
//             $kredit   = $isHeader ? 0.0 : (float) $acc->total_credit;

//             // Tutup header yang levelnya >= level baris saat ini
//             while (!empty($headerStack) && $rawRows[end($headerStack)]['level'] >= $level) {
//                 array_pop($headerStack);
//             }

//             $rawRows[$idx] = [
//                 'code'     => $acc->code,
//                 'name'     => $acc->name,
//                 'isHeader' => $isHeader,
//                 'pos'      => $acc->normal_balance,
//                 'level'    => $level,
//                 'debit'    => $debit,
//                 'kredit'   => $kredit,
//                 'excludeFromReport' => (bool) ($acc->exclude_from_report ?? false),
//             ];

//             if ($isHeader) {
//                 $headerStack[] = $idx;
//             } else {
//                 // Akumulasikan saldo detail ke seluruh parent header yang sedang terbuka
//                 foreach ($headerStack as $headerIdx) {
//                     $rawRows[$headerIdx]['debit']  += $debit;
//                     $rawRows[$headerIdx]['kredit'] += $kredit;
//                 }
//                 $grandTotalDebit  += $debit;
//                 $grandTotalKredit += $kredit;
//             }
//         }

//         $response = [];
//         foreach ($rawRows as $row) {
//             $debit  = $row['debit'];
//             $kredit = $row['kredit'];
//             $code   = $row['code'];

//             if ($row['pos'] === 'D') {
//                 $sisa = $debit - $kredit;
//             } elseif ($row['pos'] === 'K') {
//                 $sisa = $kredit - $debit;
//             } else {
//                 // Kelompok 3 (Kewajiban), 4 (Modal), 5 (Pendapatan), 21 (Akum. Penyusutan) bersaldo normal Kredit
//                 if (
//                     str_starts_with($code, '3') ||
//                     str_starts_with($code, '4') ||
//                     str_starts_with($code, '5') ||
//                     str_starts_with($code, '21')
//                 ) {
//                     $sisa = $kredit - $debit;
//                 } else {
//                     $sisa = $debit - $kredit;
//                 }
//             }

//             $response[] = [
//                 'code'     => $code,
//                 'name'     => $row['name'],
//                 'isHeader' => $row['isHeader'],
//                 'pos'      => $row['pos'],
//                 'level'    => $row['level'],
//                 'debit'    => $debit > 0 ? $debit : null,
//                 'kredit'   => $kredit > 0 ? $kredit : null,
//                 'sisa'     => $sisa,
//                 'excludeFromReport' => $row['excludeFromReport'],
//             ];
//         }

//         return compact('response', 'grandTotalDebit', 'grandTotalKredit');
//     }

//     private function getCachedCoaData(bool $forceRefresh = false): array
//     {
//         if ($forceRefresh) {
//             Cache::forget(self::CACHE_KEY);
//         }

//         return Cache::remember(self::CACHE_KEY, now()->addSeconds(60), fn() => $this->buildCoaData());
//     }

//     // GET /api/web/accounts
//     public function index(Request $request): JsonResponse
//     {
//         $data = $this->getCachedCoaData($request->boolean('refresh'));

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'accounts'         => $data['response'],
//                 'grandTotalDebit'  => $data['grandTotalDebit'],
//                 'grandTotalKredit' => $data['grandTotalKredit'],
//                 // Permission dihitung di luar cache agar selalu akurat per role user
//                 'permissions'      => [
//                     'can_create' => CompanySetting::canAction('C', 'Akun CoA'),
//                     'can_update' => CompanySetting::canAction('U', 'Akun CoA'),
//                     'can_delete' => CompanySetting::canAction('D', 'Akun CoA'),
//                 ],
//             ],
//         ]);
//     }

//     // POST /api/web/accounts
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah akun CoA.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'code'           => 'required|string|unique:accounts,code',
//             'name'           => 'required|string',
//             'is_header'      => 'boolean',
//             'normal_balance' => 'required|in:D,K,-',
//             'level'          => 'required|integer|min:0|max:10',
//             'exclude_from_report' => 'sometimes|boolean'
//         ]);

//         try {
//             $validated['is_header'] = $request->boolean('is_header');

//             if ($this->supportsExcludeReportColumn()) {
//                 $validated['exclude_from_report'] = $request->boolean('exclude_from_report');
//             } else {
//                 unset($validated['exclude_from_report']);
//             }

//             $account                = Account::create($validated);

//             AuditLog::record('MEMBUAT', 'Akun COA', "Membuat akun COA baru: [{$account->code}] {$account->name}");
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'success' => true,
//                 'message' => 'Akun berhasil ditambahkan.',
//                 'data'    => $account,
//                 'account' => $account,
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Gagal menyimpan akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/accounts/{code}
//     // public function update(Request $request, string $code): JsonResponse
//     // {
//     //     if (!CompanySetting::canAction('U', 'Akun CoA')) {
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah akun CoA.',
//     //         ], 403);
//     //     }

//     //     $account = Account::findOrFail($code);

//     //     $validated = $request->validate([
//     //         'name'           => 'required|string',
//     //         'is_header'      => 'boolean',
//     //         'normal_balance' => 'required|in:D,K,-',
//     //         'level'          => 'required|integer|min:0|max:10',
//     //     ]);

//     //     try {
//     //         $validated['is_header'] = $request->boolean('is_header');
//     //         $account->update($validated);

//     //         AuditLog::record('MENGUBAH', 'Akun COA', "Memperbarui akun COA: [{$account->code}] {$account->name}");
//     //         $this->clearRelatedCaches();

//     //         return response()->json([
//     //             'status'  => 'success',
//     //             'message' => 'Akun berhasil diperbarui.',
//     //             'data'    => $account->fresh(),
//     //         ]);
//     //     } catch (\Exception $e) {
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Gagal memperbarui akun: ' . $e->getMessage(),
//     //         ], 500);
//     //     }
//     // }

//     /**
//      * Sinkronisasi perubahan kode akun CoA ke seluruh tabel transaksi & jurnal terkait
//      * agar saldo, mutasi, dan laporan keuangan lama tetap utuh.
//      */
//     private function cascadeAccountCodeUpdate(string $oldCode, string $newCode): void
//     {
//         $targets = [
//             'journal_entries'   => ['account_code'],
//             'expenses'          => ['account_code', 'payment_code'],
//             'sales'             => ['payment_account_code'],
//             'sale_payments'     => ['payment_account_code'],
//             'purchases'         => ['payment_account_code'],
//             'purchase_payments' => ['payment_account_code'],
//             'fixed_assets'      => [
//                 'asset_account_code',
//                 'depreciation_account_code',
//                 'accumulated_depreciation_account_code',
//                 'payment_account_code',
//             ],
//             'payrolls'          => ['payment_account_code', 'expense_account_code'],
//         ];

//         // Deteksi otomatis tabel/kolom lain yang memiliki Foreign Key ke accounts(code)
//         $driver = DB::getDriverName();
//         if (in_array($driver, ['mysql', 'mariadb'], true)) {
//             $fkRefs = DB::select("
//                 SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name
//                 FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
//                 WHERE TABLE_SCHEMA = DATABASE()
//                   AND REFERENCED_TABLE_NAME = 'accounts'
//                   AND REFERENCED_COLUMN_NAME = 'code'
//             ");

//             foreach ($fkRefs as $ref) {
//                 $tName = $ref->table_name;
//                 $cName = $ref->column_name;
//                 if (!isset($targets[$tName])) {
//                     $targets[$tName] = [];
//                 }
//                 if (!in_array($cName, $targets[$tName], true)) {
//                     $targets[$tName][] = $cName;
//                 }
//             }
//         }

//         foreach ($targets as $table => $columns) {
//             if (!Schema::hasTable($table)) {
//                 continue;
//             }
//             foreach ($columns as $column) {
//                 if (!Schema::hasColumn($table, $column)) {
//                     continue;
//                 }
//                 DB::table($table)
//                     ->where($column, $oldCode)
//                     ->update([$column => $newCode]);
//             }
//         }
//     }

//     // PUT /api/web/accounts/{code}
//     public function update(Request $request, string $code): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah akun CoA.',
//             ], 403);
//         }

//         $account = Account::findOrFail($code);

//         if ($request->has('code')) {
//             $request->merge(['code' => trim((string) $request->input('code'))]);
//         }

//         $validated = $request->validate([
//             'code'           => [
//                 'sometimes',
//                 'required',
//                 'string',
//                 'max:50',
//                 Rule::unique('accounts', 'code')->ignore($account->code, 'code'),
//             ],
//             'name'           => 'required|string',
//             'is_header'      => 'boolean',
//             'normal_balance' => 'required|in:D,K,-',
//             'level'          => 'required|integer|min:0|max:10',
//             'exclude_from_report' => 'sometimes|boolean',
//         ]);

//         $oldCode     = $account->code;
//         $newCode     = $validated['code'] ?? $oldCode;
//         $codeChanged = $newCode !== $oldCode;
//         $isMySql     = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

//         DB::beginTransaction();
//         try {
//             if ($codeChanged && $isMySql) {
//                 DB::statement('SET FOREIGN_KEY_CHECKS=0');
//             }

//             $updateFields = [
//                 'code'           => $newCode,
//                 'name'           => $validated['name'],
//                 'is_header'      => $request->boolean('is_header'),
//                 'normal_balance' => $validated['normal_balance'],
//                 'level'          => $validated['level'],
//             ];

//             if ($this->supportsExcludeReportColumn() && $request->has('exclude_from_report')) {
//                 $updateFields['exclude_from_report'] = $request->boolean('exclude_from_report');
//             }

//             DB::table('accounts')
//                 ->where('code', $oldCode)
//                 ->update($updateFields);

//             if ($codeChanged) {
//                 $this->cascadeAccountCodeUpdate($oldCode, $newCode);
//             }

//             if ($codeChanged && $isMySql) {
//                 DB::statement('SET FOREIGN_KEY_CHECKS=1');
//             }

//             $logDesc = $codeChanged
//                 ? "Mengubah kode akun COA [{$oldCode}] -> [{$newCode}] {$validated['name']} (seluruh riwayat jurnal & transaksi ikut disinkronkan)"
//                 : "Memperbarui akun COA: [{$newCode}] {$validated['name']}";

//             AuditLog::record('MENGUBAH', 'Akun COA', $logDesc);

//             DB::commit();
//             $this->clearRelatedCaches();

//             $updatedAccount = Account::find($newCode);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $codeChanged
//                     ? "Kode akun berhasil diubah dari {$oldCode} menjadi {$newCode} beserta seluruh data terkaitnya."
//                     : 'Akun berhasil diperbarui.',
//                 'data'    => $updatedAccount,
//             ]);
//         } catch (\Throwable $e) {
//             if ($codeChanged && $isMySql) {
//                 try {
//                     DB::statement('SET FOREIGN_KEY_CHECKS=1');
//                 } catch (\Throwable $ignore) {
//                 }
//             }
//             DB::rollBack();

//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/accounts/{code}
//     public function destroy(string $code): JsonResponse
//     {
//         if (!CompanySetting::canAction('D', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus akun CoA.',
//             ], 403);
//         }

//         // Pakai exists() agar MySQL langsung berhenti di baris pertama yang ditemukan
//         if (JournalEntry::where('account_code', $code)->exists()) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akun tidak bisa dihapus karena memiliki riwayat jurnal!',
//             ], 422);
//         }

//         try {
//             $account = Account::findOrFail($code);
//             $accInfo = "[{$account->code}] {$account->name}";
//             $account->delete();

//             AuditLog::record('MENGHAPUS', 'Akun COA', "Menghapus akun COA: {$accInfo}");
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Akun berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     /**
//      * Ambil seluruh kode akun di bawah sebuah Header (termasuk sub-header dan detail)
//      * agar toggle abaikan pada akun Header otomatis berlaku untuk seluruh sub-akunnya.
//      */
//     private function resolveSubtreeAccountCodes(Account $account): array
//     {
//         if (!$account->is_header) {
//             return [$account->code];
//         }

//         $allAccounts = DB::table('accounts')
//             ->orderBy('code', 'asc')
//             ->get(['code', 'level']);

//         $codes      = [$account->code];
//         $collecting = false;
//         $parentLvl  = (int) $account->level;

//         foreach ($allAccounts as $row) {
//             if ($row->code === $account->code) {
//                 $collecting = true;
//                 continue;
//             }
//             if (!$collecting) {
//                 continue;
//             }
//             if ((int) $row->level <= $parentLvl) {
//                 break;
//             }
//             $codes[] = $row->code;
//         }

//         return array_values(array_unique($codes));
//     }

//     // POST /api/web/accounts/{code}/toggle-report-exclude
//     public function toggleReportExclude(Request $request, string $code): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah pengaturan laporan akun CoA.',
//             ], 403);
//         }

//         if (!$this->supportsExcludeReportColumn()) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Kolom exclude_from_report belum tersedia di tabel accounts. Jalankan SQL migrasi terlebih dahulu.',
//             ], 422);
//         }

//         $account = Account::findOrFail($code);

//         $nextState = $request->has('exclude_from_report')
//             ? $request->boolean('exclude_from_report')
//             : !(bool) ($account->exclude_from_report ?? false);

//         $affectedCodes = $this->resolveSubtreeAccountCodes($account);

//         DB::beginTransaction();
//         try {
//             DB::table('accounts')
//                 ->whereIn('code', $affectedCodes)
//                 ->update(['exclude_from_report' => $nextState ? 1 : 0]);

//             $actionLabel = $nextState
//                 ? 'Mengabaikan akun dari Laporan Keuangan'
//                 : 'Mengikutsertakan kembali akun di Laporan Keuangan';
//             $extraInfo = count($affectedCodes) > 1
//                 ? ' (beserta ' . (count($affectedCodes) - 1) . ' sub-akun)'
//                 : '';

//             AuditLog::record(
//                 'MENGUBAH',
//                 'Akun COA',
//                 "{$actionLabel}: [{$account->code}] {$account->name}{$extraInfo}"
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $nextState
//                     ? "Akun [{$account->code}] {$account->name}{$extraInfo} kini diabaikan dari perhitungan Laporan Keuangan (tetap aktif di Jurnal & modul lainnya)."
//                     : "Akun [{$account->code}] {$account->name}{$extraInfo} kini diikutsertakan kembali di Laporan Keuangan.",
//                 'data'    => [
//                     'code'                => $account->code,
//                     'exclude_from_report' => $nextState,
//                     'affected_codes'      => $affectedCodes,
//                 ],
//             ]);
//         } catch (\Throwable $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui status pengabaian akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     /**
//      * Kumpulkan seluruh kode akun detail yang berada di bawah sebuah akun Header
//      * (mengikuti aturan hierarki level yang sama dengan buildCoaData).
//      */
//     private function resolveTargetAccountCodes(Account $account): array
//     {
//         if (!$account->is_header) {
//             return [$account->code];
//         }

//         $allAccounts = DB::table('accounts')
//             ->orderBy('code', 'asc')
//             ->get(['code', 'is_header', 'level']);

//         $codes      = [$account->code];
//         $collecting = false;
//         $parentLvl  = (int) $account->level;

//         foreach ($allAccounts as $row) {
//             if ($row->code === $account->code) {
//                 $collecting = true;
//                 continue;
//             }
//             if (!$collecting) {
//                 continue;
//             }
//             if ((int) $row->level <= $parentLvl) {
//                 break;
//             }
//             if (!(bool) $row->is_header) {
//                 $codes[] = $row->code;
//             }
//         }

//         return array_values(array_unique($codes));
//     }

//     private function resolveEffectiveNormalBalance(string $code, ?string $pos): string
//     {
//         if ($pos === 'D' || $pos === 'K') {
//             return $pos;
//         }

//         if (
//             str_starts_with($code, '3') ||
//             str_starts_with($code, '4') ||
//             str_starts_with($code, '5') ||
//             str_starts_with($code, '21')
//         ) {
//             return 'K';
//         }

//         return 'D';
//     }

//     private function detectActivitySource(?string $refNo, ?string $description): string
//     {
//         $ref  = strtoupper(trim((string) ($refNo ?? '')));
//         $desc = mb_strtolower(trim((string) ($description ?? '')));

//         if (str_starts_with($ref, 'PAY-EXP-') || str_starts_with($ref, 'EXP-') || str_contains($ref, 'KBD')) {
//             return 'Biaya / KBD';
//         }
//         if (str_contains($ref, '/GKP/')) {
//             return 'Pembayaran Penjualan';
//         }
//         if (str_contains($ref, '/SJ/')) {
//             return 'Pengiriman Penjualan';
//         }
//         if (str_contains($ref, '/SO/')) {
//             return 'Penjualan';
//         }
//         if (str_contains($ref, '/PI/')) {
//             return 'Pembayaran Pembelian';
//         }
//         if (str_starts_with($ref, 'RCV-P-')) {
//             return 'Penerimaan Pembelian';
//         }
//         if (str_contains($ref, '/PO/')) {
//             return 'Pembelian';
//         }
//         if (str_contains($ref, '/RET/')) {
//             return 'Retur';
//         }
//         if (str_starts_with($ref, 'MEM-') || str_starts_with($ref, 'JU-') || str_starts_with($ref, 'OB-')) {
//             return 'Jurnal Memorial';
//         }
//         if (str_starts_with($ref, 'ADJ-BNK-')) {
//             return 'Rekonsiliasi Bank';
//         }
//         if (str_starts_with($ref, 'IN-') || str_starts_with($ref, 'ADJ-')) {
//             return 'Inventori / Stok';
//         }
//         if (str_starts_with($ref, 'PAYROLL-') || str_starts_with($ref, 'GAJI-')) {
//             return 'Penggajian';
//         }
//         if (str_starts_with($ref, 'DEPR-') || str_starts_with($ref, 'FA-')) {
//             return 'Aset Tetap';
//         }
//         if (str_contains($desc, 'saldo awal')) {
//             return 'Saldo Awal';
//         }

//         return 'Jurnal Umum / Mutasi';
//     }

//     // GET /api/web/accounts/{code}/activities?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD
//     public function activities(Request $request, string $code): JsonResponse
//     {
//         if (!CompanySetting::canAction('R', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin melihat detail aktivitas akun CoA.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'start_date' => 'nullable|date',
//             'end_date'   => 'nullable|date|after_or_equal:start_date',
//         ]);

//         $account         = Account::findOrFail($code);
//         $startDate       = (string) ($validated['start_date'] ?? '');
//         $endDate         = (string) ($validated['end_date'] ?? '');
//         $targetCodes     = $this->resolveTargetAccountCodes($account);
//         $effectiveNormal = $this->resolveEffectiveNormalBalance($account->code, $account->normal_balance);

//         // 1. Hitung Saldo Awal (akumulasi sebelum start_date)
//         $openingDebit   = 0.0;
//         $openingCredit  = 0.0;
//         $openingBalance = 0.0;

//         if ($startDate !== '') {
//             $openingAgg = DB::table('journal_entries as je')
//                 ->join('journals as j', 'je.journal_id', '=', 'j.id')
//                 ->whereIn('je.account_code', $targetCodes)
//                 ->where('j.date', '<', $startDate)
//                 ->selectRaw('COALESCE(SUM(je.debit), 0) as total_debit, COALESCE(SUM(je.credit), 0) as total_credit')
//                 ->first();

//             $openingDebit   = (float) ($openingAgg->total_debit ?? 0);
//             $openingCredit  = (float) ($openingAgg->total_credit ?? 0);
//             $openingBalance = $effectiveNormal === 'K'
//                 ? ($openingCredit - $openingDebit)
//                 : ($openingDebit - $openingCredit);
//         }

//         // 2. Ambil seluruh aktivitas jurnal terkait akun ini (diurutkan kronologis)
//         $entriesQuery = DB::table('journal_entries as je')
//             ->join('journals as j', 'je.journal_id', '=', 'j.id')
//             ->leftJoin('accounts as a', 'je.account_code', '=', 'a.code')
//             ->whereIn('je.account_code', $targetCodes);

//         if ($startDate !== '') {
//             $entriesQuery->where('j.date', '>=', $startDate);
//         }
//         if ($endDate !== '') {
//             $entriesQuery->where('j.date', '<=', $endDate);
//         }

//         $rawEntries = $entriesQuery
//             ->orderBy('j.date', 'asc')
//             ->orderBy('j.id', 'asc')
//             ->orderBy('je.id', 'asc')
//             ->get([
//                 'je.id as entry_id',
//                 'je.journal_id',
//                 'je.account_code',
//                 'a.name as account_name',
//                 'je.debit',
//                 'je.credit',
//                 'je.is_reconciled',
//                 'j.date',
//                 'j.reference_no',
//                 'j.description',
//             ]);

//         // 3. Ambil seluruh akun lawan (contra accounts) dalam 1 query batch (tanpa N+1)
//         $journalIds = $rawEntries->pluck('journal_id')->unique()->values()->all();
//         $entriesByJournal = [];

//         if (!empty($journalIds)) {
//             $siblingEntries = DB::table('journal_entries as je')
//                 ->leftJoin('accounts as a', 'je.account_code', '=', 'a.code')
//                 ->whereIn('je.journal_id', $journalIds)
//                 ->orderBy('je.id', 'asc')
//                 ->get([
//                     'je.id',
//                     'je.journal_id',
//                     'je.account_code',
//                     'a.name as account_name',
//                     'je.debit',
//                     'je.credit',
//                 ]);

//             foreach ($siblingEntries as $sib) {
//                 $entriesByJournal[$sib->journal_id][] = [
//                     'id'           => (int) $sib->id,
//                     'account_code' => $sib->account_code,
//                     'account_name' => $sib->account_name ?? '-',
//                     'debit'        => (float) $sib->debit,
//                     'credit'       => (float) $sib->credit,
//                 ];
//             }
//         }

//         // 4. Hitung mutasi & saldo berjalan per baris aktivitas
//         $runningBalance = $openingBalance;
//         $totalDebit     = 0.0;
//         $totalCredit    = 0.0;
//         $activities     = [];

//         foreach ($rawEntries as $row) {
//             $debit  = (float) $row->debit;
//             $credit = (float) $row->credit;
//             $totalDebit  += $debit;
//             $totalCredit += $credit;

//             $runningBalance += $effectiveNormal === 'K'
//                 ? ($credit - $debit)
//                 : ($debit - $credit);

//             $siblings = $entriesByJournal[$row->journal_id] ?? [];
//             $contras  = array_values(array_filter(
//                 $siblings,
//                 fn($s) => $s['id'] !== (int) $row->entry_id
//             ));

//             $activities[] = [
//                 'entry_id'        => (int) $row->entry_id,
//                 'journal_id'      => (int) $row->journal_id,
//                 'date'            => $row->date,
//                 'reference_no'    => $row->reference_no ?: "JRN-{$row->journal_id}",
//                 'description'     => $row->description ?: '-',
//                 'source'          => $this->detectActivitySource($row->reference_no, $row->description),
//                 'account_code'    => $row->account_code,
//                 'account_name'    => $row->account_name ?? '-',
//                 'debit'           => $debit,
//                 'credit'          => $credit,
//                 'running_balance' => $runningBalance,
//                 'is_reconciled'   => (bool) $row->is_reconciled,
//                 'contra_accounts' => $contras,
//             ];
//         }

//         // 5. Deteksi pengajuan biaya yang masih berstatus Belum Dibayar (belum masuk jurnal)
//         $pendingExpenses = [];
//         if (Schema::hasTable('expenses')) {
//             $hasTaxCols = Schema::hasColumn('expenses', 'ppn_account_code')
//                 && Schema::hasColumn('expenses', 'pph_account_code');

//             $expQuery = DB::table('expenses')
//                 ->where(function ($q) {
//                     $q->whereNull('status')->orWhere('status', '!=', 'Lunas');
//                 })
//                 ->where(function ($q) use ($targetCodes, $hasTaxCols) {
//                     $q->whereIn('account_code', $targetCodes)
//                         ->orWhereIn('payment_code', $targetCodes);
//                     if ($hasTaxCols) {
//                         $q->orWhereIn('ppn_account_code', $targetCodes)
//                             ->orWhereIn('pph_account_code', $targetCodes);
//                     }
//                 });

//             if ($startDate !== '') {
//                 $expQuery->where('date', '>=', $startDate);
//             }
//             if ($endDate !== '') {
//                 $expQuery->where('date', '<=', $endDate);
//             }

//             $expCols = [
//                 'id',
//                 'date',
//                 'kbd_no',
//                 'reference_no',
//                 'account_code',
//                 'status',
//                 'amount',
//                 'ppn_amount',
//                 'pph_amount',
//                 'description',
//             ];
//             if (Schema::hasColumn('expenses', 'reimbursement_title')) {
//                 $expCols[] = 'reimbursement_title';
//             }

//             $pendingExpenses = $expQuery
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get($expCols)
//                 ->map(function ($e) {
//                     $amt = (float) ($e->amount ?? 0);
//                     $ppn = (float) ($e->ppn_amount ?? 0);
//                     $pph = (float) ($e->pph_amount ?? 0);

//                     return [
//                         'id'                  => (int) $e->id,
//                         'date'                => $e->date,
//                         'kbd_no'              => $e->kbd_no,
//                         'reference_no'        => $e->reference_no,
//                         'account_code'        => $e->account_code,
//                         'status'              => $e->status ?: 'Belum Dibayar',
//                         'amount'              => $amt,
//                         'ppn_amount'          => $ppn,
//                         'pph_amount'          => $pph,
//                         'net_amount'          => max(0, $amt + $ppn - $pph),
//                         'description'         => $e->description,
//                         'reimbursement_title' => $e->reimbursement_title ?? null,
//                     ];
//                 })
//                 ->values()
//                 ->all();
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'account' => [
//                     'code'           => $account->code,
//                     'name'           => $account->name,
//                     'isHeader'       => (bool) $account->is_header,
//                     'pos'            => $account->normal_balance,
//                     'effectivePos'   => $effectiveNormal,
//                     'level'          => (int) $account->level,
//                     'childCodeCount' => $account->is_header ? max(0, count($targetCodes) - 1) : 0,
//                 ],
//                 'filter' => [
//                     'start_date' => $startDate !== '' ? $startDate : null,
//                     'end_date'   => $endDate !== '' ? $endDate : null,
//                 ],
//                 'summary' => [
//                     'opening_balance' => $openingBalance,
//                     'total_debit'     => $totalDebit,
//                     'total_credit'    => $totalCredit,
//                     'ending_balance'  => $runningBalance,
//                     'activity_count'  => count($activities),
//                 ],
//                 'activities'      => $activities,
//                 'pendingExpenses' => $pendingExpenses,
//             ],
//         ]);
//     }

//     // GET /api/web/accounts/export?type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $type   = $request->query('type', 'internal');
//         $format = $request->query('format', 'json');

//         $data             = $this->getCachedCoaData($request->boolean('refresh'));
//         $response         = $data['response'];
//         $grandTotalDebit  = $data['grandTotalDebit'];
//         $grandTotalKredit = $data['grandTotalKredit'];

//         $reportName = $type === 'pajak'
//             ? 'CHART OF ACCOUNTS (PAJAK)'
//             : 'CHART OF ACCOUNTS (INTERNAL)';

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=CoA_{$type}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($response, $reportName, $grandTotalDebit, $grandTotalKredit) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0"><tr><th colspan="6" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="6" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="6"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;">';
//                 echo '<tr><th rowspan="2" style="padding:8px; text-align:center;">CoA</th><th rowspan="2" style="padding:8px; text-align:center;">Nama Account</th><th rowspan="2" style="padding:8px; text-align:center;">Pos</th><th colspan="2" style="padding:8px; text-align:center;">Saldo</th><th rowspan="2" style="padding:8px; text-align:center;">SISA SALDO</th></tr>';
//                 echo '<tr><th style="padding:8px; text-align:center; background-color: #f1f5f9;">D</th><th style="padding:8px; text-align:center; background-color: #f1f5f9;">K</th></tr></thead><tbody>';

//                 foreach ($response as $acc) {
//                     $fontWeight = $acc['isHeader'] ? 'font-weight:bold;' : 'font-weight:normal;';
//                     $indent     = ($acc['level'] * 15) . 'px';
//                     $debit      = $acc['debit'] ? 'Rp ' . number_format($acc['debit'], 0, ',', '.') : '';
//                     $kredit     = $acc['kredit'] ? 'Rp ' . number_format($acc['kredit'], 0, ',', '.') : '';

//                     $balColor = $acc['sisa'] < 0 ? '#dc2626' : '#1d4ed8';
//                     $balStr   = '';
//                     if ($acc['sisa'] > 0) {
//                         $balStr = 'Rp ' . number_format($acc['sisa'], 0, ',', '.');
//                     } elseif ($acc['sisa'] < 0) {
//                         $balStr = '(Rp ' . number_format(abs($acc['sisa']), 0, ',', '.') . ')';
//                     }

//                     echo '<tr><td style="padding:8px; ' . $fontWeight . '">' . e($acc['code']) . '</td>';
//                     echo '<td style="padding:8px; padding-left:' . $indent . '; ' . $fontWeight . '">' . e($acc['name']) . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . e($acc['pos']) . '</td>';
//                     echo '<td style="padding:8px; text-align:right;">' . $debit . '</td><td style="padding:8px; text-align:right;">' . $kredit . '</td>';
//                     echo '<td style="padding:8px; text-align:right; font-weight:bold; color:' . $balColor . ';">' . $balStr . '</td></tr>';
//                 }

//                 $isBalanced  = (round($grandTotalDebit, 2) === round($grandTotalKredit, 2));
//                 $status      = $isBalanced ? 'SEIMBANG (BALANCE)' : 'TIDAK SEIMBANG';
//                 $statusColor = $isBalanced ? '#10b981' : '#ef4444';

//                 echo '<tr style="background-color: #1e293b; color: white; font-weight: bold;">';
//                 echo '<td colspan="3" style="padding:8px; text-align:right;">TOTAL NERACA SALDO (MUTASI DETAIL)</td>';
//                 echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($grandTotalDebit, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($grandTotalKredit, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:center; color: ' . $statusColor . ';">' . $status . '</td>';
//                 echo '</tr></tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName'       => $reportName,
//                 'accounts'         => $response,
//                 'grandTotalDebit'  => $grandTotalDebit,
//                 'grandTotalKredit' => $grandTotalKredit,
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\AuditLog;
// use App\Models\CompanySetting;
// use App\Models\JournalEntry;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Schema;
// use Illuminate\Validation\Rule;

// class AccountController extends Controller
// {
//     private const CACHE_KEY = 'api_web_accounts_coa_v1';

//     private ?bool $hasExcludeReportColumn = null;

//     private function supportsExcludeReportColumn(): bool
//     {
//         if ($this->hasExcludeReportColumn === null) {
//             $this->hasExcludeReportColumn = Schema::hasColumn('accounts', 'exclude_from_report');
//         }

//         return $this->hasExcludeReportColumn;
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::forget(self::CACHE_KEY);
//         Cache::forget('api_web_dashboard_v2');
//         Cache::forget('api_web_global_notifications_v2');

//         foreach (
//             [
//                 'api_web_accounts_ver',
//                 'api_web_journals_ver',
//                 'api_web_expenses_ver',
//                 'api_web_fixed_assets_ver',
//                 'api_web_purchases_ver',
//                 'api_web_sales_ver',
//             ] as $verKey
//         ) {
//             Cache::put($verKey, (int) Cache::get($verKey, 1) + 1, now()->addDays(7));
//         }
//     }

//     /**
//      * Kelompok utama akuntansi agar header lintas kelas (mis. 800 level 2 setelah 7 level 0)
//      * tidak ikut masuk ke roll-up / subtree kelas sebelumnya, sedangkan 2xx tetap di bawah 1 (AKTIVA).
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

//     private function resolveEffectiveNormalBalance(string $code, ?string $pos): string
//     {
//         if ($pos === 'D' || $pos === 'K') {
//             return $pos;
//         }

//         // 21 (Akum. Penyusutan), 3 (Kewajiban), 4 (Modal), 5 (Pendapatan), 8 (Pend. Lain-Lain), 9 (Ekuitas)
//         if (
//             str_starts_with($code, '21') ||
//             str_starts_with($code, '3') ||
//             str_starts_with($code, '4') ||
//             str_starts_with($code, '5') ||
//             str_starts_with($code, '8') ||
//             str_starts_with($code, '9')
//         ) {
//             return 'K';
//         }

//         return 'D';
//     }

//     // 1 Query SQL (LEFT JOIN agregasi jurnal) + single-pass stack O(N) untuk roll-up saldo header
//     private function buildCoaData(): array
//     {
//         $sumsSub = DB::table('journal_entries')
//             ->select(
//                 'account_code',
//                 DB::raw('COALESCE(SUM(debit), 0) as total_debit'),
//                 DB::raw('COALESCE(SUM(credit), 0) as total_credit')
//             )
//             ->groupBy('account_code');

//         $selectCols = [
//             'accounts.code',
//             'accounts.name',
//             'accounts.is_header',
//             'accounts.normal_balance',
//             'accounts.level',
//             DB::raw('COALESCE(je.total_debit, 0) as total_debit'),
//             DB::raw('COALESCE(je.total_credit, 0) as total_credit'),
//         ];

//         if ($this->supportsExcludeReportColumn()) {
//             $selectCols[] = 'accounts.exclude_from_report';
//         }

//         $accounts = DB::table('accounts')
//             ->leftJoinSub($sumsSub, 'je', function ($join) {
//                 $join->on('accounts.code', '=', 'je.account_code');
//             })
//             ->orderBy('accounts.code', 'asc')
//             ->get($selectCols);

//         $rawRows          = [];
//         $headerStack      = [];
//         $grandTotalDebit  = 0.0;
//         $grandTotalKredit = 0.0;

//         foreach ($accounts as $idx => $acc) {
//             $level     = (int) $acc->level;
//             $isHeader  = (bool) $acc->is_header;
//             $debit     = $isHeader ? 0.0 : (float) $acc->total_debit;
//             $kredit    = $isHeader ? 0.0 : (float) $acc->total_credit;
//             $rootGroup = $this->resolveRootGroup((string) $acc->code);

//             // Tutup header yang levelnya >= level baris saat ini ATAU sudah berpindah kelompok utama
//             while (
//                 !empty($headerStack) &&
//                 (
//                     $rawRows[end($headerStack)]['level'] >= $level ||
//                     $rawRows[end($headerStack)]['rootGroup'] !== $rootGroup
//                 )
//             ) {
//                 array_pop($headerStack);
//             }

//             $rawRows[$idx] = [
//                 'code'              => $acc->code,
//                 'name'              => $acc->name,
//                 'isHeader'          => $isHeader,
//                 'pos'               => $acc->normal_balance,
//                 'level'             => $level,
//                 'rootGroup'         => $rootGroup,
//                 'debit'             => $debit,
//                 'kredit'            => $kredit,
//                 'excludeFromReport' => (bool) ($acc->exclude_from_report ?? false),
//             ];

//             if ($isHeader) {
//                 $headerStack[] = $idx;
//             } else {
//                 // Akumulasikan saldo detail ke seluruh parent header yang sedang terbuka
//                 foreach ($headerStack as $headerIdx) {
//                     $rawRows[$headerIdx]['debit']  += $debit;
//                     $rawRows[$headerIdx]['kredit'] += $kredit;
//                 }
//                 $grandTotalDebit  += $debit;
//                 $grandTotalKredit += $kredit;
//             }
//         }

//         $response = [];
//         foreach ($rawRows as $row) {
//             $debit        = $row['debit'];
//             $kredit       = $row['kredit'];
//             $code         = $row['code'];
//             $effectivePos = $this->resolveEffectiveNormalBalance($code, $row['pos']);
//             $sisa         = $effectivePos === 'K' ? ($kredit - $debit) : ($debit - $kredit);

//             $response[] = [
//                 'code'              => $code,
//                 'name'              => $row['name'],
//                 'isHeader'          => $row['isHeader'],
//                 'pos'               => $row['pos'],
//                 'level'             => $row['level'],
//                 'debit'             => $debit > 0 ? $debit : null,
//                 'kredit'            => $kredit > 0 ? $kredit : null,
//                 'sisa'              => $sisa,
//                 'excludeFromReport' => $row['excludeFromReport'],
//             ];
//         }

//         return compact('response', 'grandTotalDebit', 'grandTotalKredit');
//     }

//     private function getCachedCoaData(bool $forceRefresh = false): array
//     {
//         if ($forceRefresh) {
//             Cache::forget(self::CACHE_KEY);
//         }

//         return Cache::remember(self::CACHE_KEY, now()->addSeconds(60), fn() => $this->buildCoaData());
//     }

//     // GET /api/web/accounts
//     public function index(Request $request): JsonResponse
//     {
//         $data = $this->getCachedCoaData($request->boolean('refresh'));

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'accounts'         => $data['response'],
//                 'grandTotalDebit'  => $data['grandTotalDebit'],
//                 'grandTotalKredit' => $data['grandTotalKredit'],
//                 // Permission dihitung di luar cache agar selalu akurat per role user
//                 'permissions'      => [
//                     'can_create' => CompanySetting::canAction('C', 'Akun CoA'),
//                     'can_update' => CompanySetting::canAction('U', 'Akun CoA'),
//                     'can_delete' => CompanySetting::canAction('D', 'Akun CoA'),
//                 ],
//             ],
//         ]);
//     }

//     // POST /api/web/accounts
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah akun CoA.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'code'                => 'required|string|unique:accounts,code',
//             'name'                => 'required|string',
//             'is_header'           => 'boolean',
//             'normal_balance'      => 'required|in:D,K,-',
//             'level'               => 'required|integer|min:0|max:10',
//             'exclude_from_report' => 'sometimes|boolean',
//         ]);

//         try {
//             $validated['is_header'] = $request->boolean('is_header');

//             if ($this->supportsExcludeReportColumn()) {
//                 $validated['exclude_from_report'] = $request->boolean('exclude_from_report');
//             } else {
//                 unset($validated['exclude_from_report']);
//             }

//             $account = Account::create($validated);

//             AuditLog::record('MEMBUAT', 'Akun COA', "Membuat akun COA baru: [{$account->code}] {$account->name}");
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'success' => true,
//                 'message' => 'Akun berhasil ditambahkan.',
//                 'data'    => $account,
//                 'account' => $account,
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Gagal menyimpan akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     /**
//      * Sinkronisasi perubahan kode akun CoA ke seluruh tabel transaksi & jurnal terkait
//      * agar saldo, mutasi, dan laporan keuangan lama tetap utuh.
//      */
//     private function cascadeAccountCodeUpdate(string $oldCode, string $newCode): void
//     {
//         $targets = [
//             'journal_entries'   => ['account_code'],
//             'expenses'          => ['account_code', 'payment_code', 'ppn_account_code', 'pph_account_code'],
//             'sales'             => ['payment_account_code'],
//             'sale_payments'     => ['payment_account_code'],
//             'purchases'         => ['payment_account_code'],
//             'purchase_payments' => ['payment_account_code'],
//             'fixed_assets'      => [
//                 'asset_account_code',
//                 'depreciation_account_code',
//                 'accumulated_depreciation_account_code',
//                 'payment_account_code',
//             ],
//             'payrolls'          => ['payment_account_code', 'expense_account_code'],
//         ];

//         // Deteksi otomatis tabel/kolom lain yang memiliki Foreign Key ke accounts(code)
//         $driver = DB::getDriverName();
//         if (in_array($driver, ['mysql', 'mariadb'], true)) {
//             $fkRefs = DB::select("
//                 SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name
//                 FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
//                 WHERE TABLE_SCHEMA = DATABASE()
//                   AND REFERENCED_TABLE_NAME = 'accounts'
//                   AND REFERENCED_COLUMN_NAME = 'code'
//             ");

//             foreach ($fkRefs as $ref) {
//                 $tName = $ref->table_name;
//                 $cName = $ref->column_name;
//                 if (!isset($targets[$tName])) {
//                     $targets[$tName] = [];
//                 }
//                 if (!in_array($cName, $targets[$tName], true)) {
//                     $targets[$tName][] = $cName;
//                 }
//             }
//         }

//         foreach ($targets as $table => $columns) {
//             if (!Schema::hasTable($table)) {
//                 continue;
//             }
//             foreach ($columns as $column) {
//                 if (!Schema::hasColumn($table, $column)) {
//                     continue;
//                 }
//                 DB::table($table)
//                     ->where($column, $oldCode)
//                     ->update([$column => $newCode]);
//             }
//         }
//     }

//     // PUT /api/web/accounts/{code}
//     public function update(Request $request, string $code): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah akun CoA.',
//             ], 403);
//         }

//         $account = Account::findOrFail($code);

//         if ($request->has('code')) {
//             $request->merge(['code' => trim((string) $request->input('code'))]);
//         }

//         $validated = $request->validate([
//             'code'                => [
//                 'sometimes',
//                 'required',
//                 'string',
//                 'max:50',
//                 Rule::unique('accounts', 'code')->ignore($account->code, 'code'),
//             ],
//             'name'                => 'required|string',
//             'is_header'           => 'boolean',
//             'normal_balance'      => 'required|in:D,K,-',
//             'level'               => 'required|integer|min:0|max:10',
//             'exclude_from_report' => 'sometimes|boolean',
//         ]);

//         $oldCode     = $account->code;
//         $newCode     = $validated['code'] ?? $oldCode;
//         $codeChanged = $newCode !== $oldCode;
//         $isMySql     = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

//         DB::beginTransaction();
//         try {
//             if ($codeChanged && $isMySql) {
//                 DB::statement('SET FOREIGN_KEY_CHECKS=0');
//             }

//             $updateFields = [
//                 'code'           => $newCode,
//                 'name'           => $validated['name'],
//                 'is_header'      => $request->boolean('is_header'),
//                 'normal_balance' => $validated['normal_balance'],
//                 'level'          => $validated['level'],
//             ];

//             if ($this->supportsExcludeReportColumn() && $request->has('exclude_from_report')) {
//                 $updateFields['exclude_from_report'] = $request->boolean('exclude_from_report');
//             }

//             DB::table('accounts')
//                 ->where('code', $oldCode)
//                 ->update($updateFields);

//             if ($codeChanged) {
//                 $this->cascadeAccountCodeUpdate($oldCode, $newCode);
//             }

//             if ($codeChanged && $isMySql) {
//                 DB::statement('SET FOREIGN_KEY_CHECKS=1');
//             }

//             $logDesc = $codeChanged
//                 ? "Mengubah kode akun COA [{$oldCode}] -> [{$newCode}] {$validated['name']} (seluruh riwayat jurnal & transaksi ikut disinkronkan)"
//                 : "Memperbarui akun COA: [{$newCode}] {$validated['name']}";

//             AuditLog::record('MENGUBAH', 'Akun COA', $logDesc);

//             DB::commit();
//             $this->clearRelatedCaches();

//             $updatedAccount = Account::find($newCode);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $codeChanged
//                     ? "Kode akun berhasil diubah dari {$oldCode} menjadi {$newCode} beserta seluruh data terkaitnya."
//                     : 'Akun berhasil diperbarui.',
//                 'data'    => $updatedAccount,
//             ]);
//         } catch (\Throwable $e) {
//             if ($codeChanged && $isMySql) {
//                 try {
//                     DB::statement('SET FOREIGN_KEY_CHECKS=1');
//                 } catch (\Throwable $ignore) {
//                 }
//             }
//             DB::rollBack();

//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/accounts/{code}
//     public function destroy(string $code): JsonResponse
//     {
//         if (!CompanySetting::canAction('D', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus akun CoA.',
//             ], 403);
//         }

//         // Pakai exists() agar MySQL langsung berhenti di baris pertama yang ditemukan
//         if (JournalEntry::where('account_code', $code)->exists()) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akun tidak bisa dihapus karena memiliki riwayat jurnal!',
//             ], 422);
//         }

//         try {
//             $account = Account::findOrFail($code);
//             $accInfo = "[{$account->code}] {$account->name}";
//             $account->delete();

//             AuditLog::record('MENGHAPUS', 'Akun COA', "Menghapus akun COA: {$accInfo}");
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Akun berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     /**
//      * Ambil seluruh kode akun di bawah sebuah Header (termasuk sub-header dan detail)
//      * agar toggle abaikan pada akun Header otomatis berlaku untuk seluruh sub-akunnya.
//      */
//     private function resolveSubtreeAccountCodes(Account $account): array
//     {
//         if (!$account->is_header) {
//             return [$account->code];
//         }

//         $allAccounts = DB::table('accounts')
//             ->orderBy('code', 'asc')
//             ->get(['code', 'level']);

//         $codes           = [$account->code];
//         $collecting      = false;
//         $parentLvl       = (int) $account->level;
//         $parentRootGroup = $this->resolveRootGroup((string) $account->code);

//         foreach ($allAccounts as $row) {
//             if ($row->code === $account->code) {
//                 $collecting = true;
//                 continue;
//             }
//             if (!$collecting) {
//                 continue;
//             }
//             if ((int) $row->level <= $parentLvl || $this->resolveRootGroup((string) $row->code) !== $parentRootGroup) {
//                 break;
//             }
//             $codes[] = $row->code;
//         }

//         return array_values(array_unique($codes));
//     }

//     // POST /api/web/accounts/{code}/toggle-report-exclude
//     public function toggleReportExclude(Request $request, string $code): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah pengaturan laporan akun CoA.',
//             ], 403);
//         }

//         if (!$this->supportsExcludeReportColumn()) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Kolom exclude_from_report belum tersedia di tabel accounts. Jalankan SQL migrasi terlebih dahulu.',
//             ], 422);
//         }

//         $account = Account::findOrFail($code);

//         $nextState = $request->has('exclude_from_report')
//             ? $request->boolean('exclude_from_report')
//             : !(bool) ($account->exclude_from_report ?? false);

//         $affectedCodes = $this->resolveSubtreeAccountCodes($account);

//         DB::beginTransaction();
//         try {
//             DB::table('accounts')
//                 ->whereIn('code', $affectedCodes)
//                 ->update(['exclude_from_report' => $nextState ? 1 : 0]);

//             $actionLabel = $nextState
//                 ? 'Mengabaikan akun dari Laporan Keuangan'
//                 : 'Mengikutsertakan kembali akun di Laporan Keuangan';
//             $extraInfo = count($affectedCodes) > 1
//                 ? ' (beserta ' . (count($affectedCodes) - 1) . ' sub-akun)'
//                 : '';

//             AuditLog::record(
//                 'MENGUBAH',
//                 'Akun COA',
//                 "{$actionLabel}: [{$account->code}] {$account->name}{$extraInfo}"
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => $nextState
//                     ? "Akun [{$account->code}] {$account->name}{$extraInfo} kini diabaikan dari perhitungan Laporan Keuangan (tetap aktif di Jurnal & modul lainnya)."
//                     : "Akun [{$account->code}] {$account->name}{$extraInfo} kini diikutsertakan kembali di Laporan Keuangan.",
//                 'data'    => [
//                     'code'                => $account->code,
//                     'exclude_from_report' => $nextState,
//                     'affected_codes'      => $affectedCodes,
//                 ],
//             ]);
//         } catch (\Throwable $e) {
//             DB::rollBack();

//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui status pengabaian akun: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     /**
//      * Kumpulkan seluruh kode akun detail yang berada di bawah sebuah akun Header
//      * (mengikuti aturan hierarki level dan kelompok utama yang sama dengan buildCoaData).
//      */
//     private function resolveTargetAccountCodes(Account $account): array
//     {
//         if (!$account->is_header) {
//             return [$account->code];
//         }

//         $allAccounts = DB::table('accounts')
//             ->orderBy('code', 'asc')
//             ->get(['code', 'is_header', 'level']);

//         $codes           = [$account->code];
//         $collecting      = false;
//         $parentLvl       = (int) $account->level;
//         $parentRootGroup = $this->resolveRootGroup((string) $account->code);

//         foreach ($allAccounts as $row) {
//             if ($row->code === $account->code) {
//                 $collecting = true;
//                 continue;
//             }
//             if (!$collecting) {
//                 continue;
//             }
//             if ((int) $row->level <= $parentLvl || $this->resolveRootGroup((string) $row->code) !== $parentRootGroup) {
//                 break;
//             }
//             if (!(bool) $row->is_header) {
//                 $codes[] = $row->code;
//             }
//         }

//         return array_values(array_unique($codes));
//     }

//     private function detectActivitySource(?string $refNo, ?string $description): string
//     {
//         $ref  = strtoupper(trim((string) ($refNo ?? '')));
//         $desc = mb_strtolower(trim((string) ($description ?? '')));

//         if (str_starts_with($ref, 'PAY-EXP-') || str_starts_with($ref, 'EXP-') || str_contains($ref, 'KBD')) {
//             return 'Biaya / KBD';
//         }
//         if (str_contains($ref, '/GKP/')) {
//             return 'Pembayaran Penjualan';
//         }
//         if (str_contains($ref, '/SJ/')) {
//             return 'Pengiriman Penjualan';
//         }
//         if (str_contains($ref, '/SO/')) {
//             return 'Penjualan';
//         }
//         if (str_contains($ref, '/PI/')) {
//             return 'Pembayaran Pembelian';
//         }
//         if (str_starts_with($ref, 'RCV-P-')) {
//             return 'Penerimaan Pembelian';
//         }
//         if (str_contains($ref, '/PO/')) {
//             return 'Pembelian';
//         }
//         if (str_contains($ref, '/RET/')) {
//             return 'Retur';
//         }
//         if (str_starts_with($ref, 'MEM-') || str_starts_with($ref, 'JU-') || str_starts_with($ref, 'OB-')) {
//             return 'Jurnal Memorial';
//         }
//         if (str_starts_with($ref, 'ADJ-BNK-')) {
//             return 'Rekonsiliasi Bank';
//         }
//         if (str_starts_with($ref, 'IN-') || str_starts_with($ref, 'ADJ-')) {
//             return 'Inventori / Stok';
//         }
//         if (str_starts_with($ref, 'PAYROLL-') || str_starts_with($ref, 'GAJI-')) {
//             return 'Penggajian';
//         }
//         if (str_starts_with($ref, 'DEPR-') || str_starts_with($ref, 'FA-')) {
//             return 'Aset Tetap';
//         }
//         if (str_contains($desc, 'saldo awal')) {
//             return 'Saldo Awal';
//         }

//         return 'Jurnal Umum / Mutasi';
//     }

//     // GET /api/web/accounts/{code}/activities?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD
//     public function activities(Request $request, string $code): JsonResponse
//     {
//         if (!CompanySetting::canAction('R', 'Akun CoA')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin melihat detail aktivitas akun CoA.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'start_date' => 'nullable|date',
//             'end_date'   => 'nullable|date|after_or_equal:start_date',
//         ]);

//         $account         = Account::findOrFail($code);
//         $startDate       = (string) ($validated['start_date'] ?? '');
//         $endDate         = (string) ($validated['end_date'] ?? '');
//         $targetCodes     = $this->resolveTargetAccountCodes($account);
//         $effectiveNormal = $this->resolveEffectiveNormalBalance($account->code, $account->normal_balance);

//         // 1. Hitung Saldo Awal (akumulasi sebelum start_date)
//         $openingDebit   = 0.0;
//         $openingCredit  = 0.0;
//         $openingBalance = 0.0;

//         if ($startDate !== '') {
//             $openingAgg = DB::table('journal_entries as je')
//                 ->join('journals as j', 'je.journal_id', '=', 'j.id')
//                 ->whereIn('je.account_code', $targetCodes)
//                 ->where('j.date', '<', $startDate)
//                 ->selectRaw('COALESCE(SUM(je.debit), 0) as total_debit, COALESCE(SUM(je.credit), 0) as total_credit')
//                 ->first();

//             $openingDebit   = (float) ($openingAgg->total_debit ?? 0);
//             $openingCredit  = (float) ($openingAgg->total_credit ?? 0);
//             $openingBalance = $effectiveNormal === 'K'
//                 ? ($openingCredit - $openingDebit)
//                 : ($openingDebit - $openingCredit);
//         }

//         // 2. Ambil seluruh aktivitas jurnal terkait akun ini (diurutkan kronologis)
//         $entriesQuery = DB::table('journal_entries as je')
//             ->join('journals as j', 'je.journal_id', '=', 'j.id')
//             ->leftJoin('accounts as a', 'je.account_code', '=', 'a.code')
//             ->whereIn('je.account_code', $targetCodes);

//         if ($startDate !== '') {
//             $entriesQuery->where('j.date', '>=', $startDate);
//         }
//         if ($endDate !== '') {
//             $entriesQuery->where('j.date', '<=', $endDate);
//         }

//         $rawEntries = $entriesQuery
//             ->orderBy('j.date', 'asc')
//             ->orderBy('j.id', 'asc')
//             ->orderBy('je.id', 'asc')
//             ->get([
//                 'je.id as entry_id',
//                 'je.journal_id',
//                 'je.account_code',
//                 'a.name as account_name',
//                 'je.debit',
//                 'je.credit',
//                 'je.is_reconciled',
//                 'j.date',
//                 'j.reference_no',
//                 'j.description',
//             ]);

//         // 3. Ambil seluruh akun lawan (contra accounts) dalam 1 query batch (tanpa N+1)
//         $journalIds       = $rawEntries->pluck('journal_id')->unique()->values()->all();
//         $entriesByJournal = [];

//         if (!empty($journalIds)) {
//             $siblingEntries = DB::table('journal_entries as je')
//                 ->leftJoin('accounts as a', 'je.account_code', '=', 'a.code')
//                 ->whereIn('je.journal_id', $journalIds)
//                 ->orderBy('je.id', 'asc')
//                 ->get([
//                     'je.id',
//                     'je.journal_id',
//                     'je.account_code',
//                     'a.name as account_name',
//                     'je.debit',
//                     'je.credit',
//                 ]);

//             foreach ($siblingEntries as $sib) {
//                 $entriesByJournal[$sib->journal_id][] = [
//                     'id'           => (int) $sib->id,
//                     'account_code' => $sib->account_code,
//                     'account_name' => $sib->account_name ?? '-',
//                     'debit'        => (float) $sib->debit,
//                     'credit'       => (float) $sib->credit,
//                 ];
//             }
//         }

//         // 4. Hitung mutasi & saldo berjalan per baris aktivitas
//         $runningBalance = $openingBalance;
//         $totalDebit     = 0.0;
//         $totalCredit    = 0.0;
//         $activities     = [];

//         foreach ($rawEntries as $row) {
//             $debit        = (float) $row->debit;
//             $credit       = (float) $row->credit;
//             $totalDebit  += $debit;
//             $totalCredit += $credit;

//             $runningBalance += $effectiveNormal === 'K'
//                 ? ($credit - $debit)
//                 : ($debit - $credit);

//             $siblings = $entriesByJournal[$row->journal_id] ?? [];
//             $contras  = array_values(array_filter(
//                 $siblings,
//                 fn($s) => $s['id'] !== (int) $row->entry_id
//             ));

//             $activities[] = [
//                 'entry_id'        => (int) $row->entry_id,
//                 'journal_id'      => (int) $row->journal_id,
//                 'date'            => $row->date,
//                 'reference_no'    => $row->reference_no ?: "JRN-{$row->journal_id}",
//                 'description'     => $row->description ?: '-',
//                 'source'          => $this->detectActivitySource($row->reference_no, $row->description),
//                 'account_code'    => $row->account_code,
//                 'account_name'    => $row->account_name ?? '-',
//                 'debit'           => $debit,
//                 'credit'          => $credit,
//                 'running_balance' => $runningBalance,
//                 'is_reconciled'   => (bool) $row->is_reconciled,
//                 'contra_accounts' => $contras,
//             ];
//         }

//         // 5. Deteksi pengajuan biaya yang masih berstatus Belum Dibayar (belum masuk jurnal)
//         $pendingExpenses = [];
//         if (Schema::hasTable('expenses')) {
//             $hasTaxCols = Schema::hasColumn('expenses', 'ppn_account_code')
//                 && Schema::hasColumn('expenses', 'pph_account_code');

//             $expQuery = DB::table('expenses')
//                 ->where(function ($q) {
//                     $q->whereNull('status')->orWhere('status', '!=', 'Lunas');
//                 })
//                 ->where(function ($q) use ($targetCodes, $hasTaxCols) {
//                     $q->whereIn('account_code', $targetCodes)
//                         ->orWhereIn('payment_code', $targetCodes);
//                     if ($hasTaxCols) {
//                         $q->orWhereIn('ppn_account_code', $targetCodes)
//                             ->orWhereIn('pph_account_code', $targetCodes);
//                     }
//                 });

//             if ($startDate !== '') {
//                 $expQuery->where('date', '>=', $startDate);
//             }
//             if ($endDate !== '') {
//                 $expQuery->where('date', '<=', $endDate);
//             }

//             $expCols = [
//                 'id',
//                 'date',
//                 'kbd_no',
//                 'reference_no',
//                 'account_code',
//                 'status',
//                 'amount',
//                 'ppn_amount',
//                 'pph_amount',
//                 'description',
//             ];
//             if (Schema::hasColumn('expenses', 'reimbursement_title')) {
//                 $expCols[] = 'reimbursement_title';
//             }

//             $pendingExpenses = $expQuery
//                 ->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get($expCols)
//                 ->map(function ($e) {
//                     $amt = (float) ($e->amount ?? 0);
//                     $ppn = (float) ($e->ppn_amount ?? 0);
//                     $pph = (float) ($e->pph_amount ?? 0);

//                     return [
//                         'id'                  => (int) $e->id,
//                         'date'                => $e->date,
//                         'kbd_no'              => $e->kbd_no,
//                         'reference_no'        => $e->reference_no,
//                         'account_code'        => $e->account_code,
//                         'status'              => $e->status ?: 'Belum Dibayar',
//                         'amount'              => $amt,
//                         'ppn_amount'          => $ppn,
//                         'pph_amount'          => $pph,
//                         'net_amount'          => max(0, $amt + $ppn - $pph),
//                         'description'         => $e->description,
//                         'reimbursement_title' => $e->reimbursement_title ?? null,
//                     ];
//                 })
//                 ->values()
//                 ->all();
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'account' => [
//                     'code'           => $account->code,
//                     'name'           => $account->name,
//                     'isHeader'       => (bool) $account->is_header,
//                     'pos'            => $account->normal_balance,
//                     'effectivePos'   => $effectiveNormal,
//                     'level'          => (int) $account->level,
//                     'childCodeCount' => $account->is_header ? max(0, count($targetCodes) - 1) : 0,
//                 ],
//                 'filter' => [
//                     'start_date' => $startDate !== '' ? $startDate : null,
//                     'end_date'   => $endDate !== '' ? $endDate : null,
//                 ],
//                 'summary' => [
//                     'opening_balance' => $openingBalance,
//                     'total_debit'     => $totalDebit,
//                     'total_credit'    => $totalCredit,
//                     'ending_balance'  => $runningBalance,
//                     'activity_count'  => count($activities),
//                 ],
//                 'activities'      => $activities,
//                 'pendingExpenses' => $pendingExpenses,
//             ],
//         ]);
//     }

//     // GET /api/web/accounts/export?type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $type   = $request->query('type', 'internal');
//         $format = $request->query('format', 'json');

//         $data             = $this->getCachedCoaData($request->boolean('refresh'));
//         $response         = $data['response'];
//         $grandTotalDebit  = $data['grandTotalDebit'];
//         $grandTotalKredit = $data['grandTotalKredit'];

//         $reportName = $type === 'pajak'
//             ? 'CHART OF ACCOUNTS (PAJAK)'
//             : 'CHART OF ACCOUNTS (INTERNAL)';

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=CoA_{$type}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($response, $reportName, $grandTotalDebit, $grandTotalKredit) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0"><tr><th colspan="6" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="6" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="6"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;">';
//                 echo '<tr><th rowspan="2" style="padding:8px; text-align:center;">CoA</th><th rowspan="2" style="padding:8px; text-align:center;">Nama Account</th><th rowspan="2" style="padding:8px; text-align:center;">Pos</th><th colspan="2" style="padding:8px; text-align:center;">Saldo</th><th rowspan="2" style="padding:8px; text-align:center;">SISA SALDO</th></tr>';
//                 echo '<tr><th style="padding:8px; text-align:center; background-color: #f1f5f9;">D</th><th style="padding:8px; text-align:center; background-color: #f1f5f9;">K</th></tr></thead><tbody>';

//                 foreach ($response as $acc) {
//                     $fontWeight = $acc['isHeader'] ? 'font-weight:bold;' : 'font-weight:normal;';
//                     $indent     = ($acc['level'] * 15) . 'px';
//                     $debit      = $acc['debit'] ? 'Rp ' . number_format($acc['debit'], 0, ',', '.') : '';
//                     $kredit     = $acc['kredit'] ? 'Rp ' . number_format($acc['kredit'], 0, ',', '.') : '';

//                     $balColor = $acc['sisa'] < 0 ? '#dc2626' : '#1d4ed8';
//                     $balStr   = '';
//                     if ($acc['sisa'] > 0) {
//                         $balStr = 'Rp ' . number_format($acc['sisa'], 0, ',', '.');
//                     } elseif ($acc['sisa'] < 0) {
//                         $balStr = '(Rp ' . number_format(abs($acc['sisa']), 0, ',', '.') . ')';
//                     }

//                     echo '<tr><td style="padding:8px; ' . $fontWeight . '">' . e($acc['code']) . '</td>';
//                     echo '<td style="padding:8px; padding-left:' . $indent . '; ' . $fontWeight . '">' . e($acc['name']) . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . e($acc['pos']) . '</td>';
//                     echo '<td style="padding:8px; text-align:right;">' . $debit . '</td><td style="padding:8px; text-align:right;">' . $kredit . '</td>';
//                     echo '<td style="padding:8px; text-align:right; font-weight:bold; color:' . $balColor . ';">' . $balStr . '</td></tr>';
//                 }

//                 $isBalanced  = (round($grandTotalDebit, 2) === round($grandTotalKredit, 2));
//                 $status      = $isBalanced ? 'SEIMBANG (BALANCE)' : 'TIDAK SEIMBANG';
//                 $statusColor = $isBalanced ? '#10b981' : '#ef4444';

//                 echo '<tr style="background-color: #1e293b; color: white; font-weight: bold;">';
//                 echo '<td colspan="3" style="padding:8px; text-align:right;">TOTAL NERACA SALDO (MUTASI DETAIL)</td>';
//                 echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($grandTotalDebit, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($grandTotalKredit, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:center; color: ' . $statusColor . ';">' . $status . '</td>';
//                 echo '</tr></tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName'       => $reportName,
//                 'accounts'         => $response,
//                 'grandTotalDebit'  => $grandTotalDebit,
//                 'grandTotalKredit' => $grandTotalKredit,
//             ],
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    private const CACHE_KEY = 'api_web_accounts_coa_v1';

    private ?bool $hasExcludeReportColumn = null;

    private function supportsExcludeReportColumn(): bool
    {
        if ($this->hasExcludeReportColumn === null) {
            $this->hasExcludeReportColumn = Schema::hasColumn('accounts', 'exclude_from_report');
        }

        return $this->hasExcludeReportColumn;
    }

    private function clearRelatedCaches(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('api_web_dashboard_v2');
        Cache::forget('api_web_global_notifications_v2');

        foreach (
            [
                'api_web_accounts_ver',
                'api_web_journals_ver',
                'api_web_expenses_ver',
                'api_web_fixed_assets_ver',
                'api_web_purchases_ver',
                'api_web_sales_ver',
            ] as $verKey
        ) {
            Cache::put($verKey, (int) Cache::get($verKey, 1) + 1, now()->addDays(7));
        }
    }

    /**
     * Kelompok utama akuntansi agar header lintas kelas (mis. 800 level 2 setelah 7 level 0)
     * tidak ikut masuk ke roll-up / subtree kelas sebelumnya, sedangkan 2xx tetap di bawah 1 (AKTIVA).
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

    // 1 Query SQL (LEFT JOIN agregasi jurnal) + single-pass stack O(N) untuk roll-up saldo header
    private function buildCoaData(): array
    {
        $sumsSub = DB::table('journal_entries')
            ->select(
                'account_code',
                DB::raw('COALESCE(SUM(debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(credit), 0) as total_credit')
            )
            ->groupBy('account_code');

        $selectCols = [
            'accounts.code',
            'accounts.name',
            'accounts.is_header',
            'accounts.normal_balance',
            'accounts.level',
            DB::raw('COALESCE(je.total_debit, 0) as total_debit'),
            DB::raw('COALESCE(je.total_credit, 0) as total_credit'),
        ];

        if ($this->supportsExcludeReportColumn()) {
            $selectCols[] = 'accounts.exclude_from_report';
        }

        $accounts = DB::table('accounts')
            ->leftJoinSub($sumsSub, 'je', function ($join) {
                $join->on('accounts.code', '=', 'je.account_code');
            })
            ->orderBy('accounts.code', 'asc')
            ->get($selectCols);

        $rawRows          = [];
        $headerStack      = [];
        $grandTotalDebit  = 0.0;
        $grandTotalKredit = 0.0;

        foreach ($accounts as $idx => $acc) {
            $level     = (int) $acc->level;
            $isHeader  = (bool) $acc->is_header;
            $debit     = $isHeader ? 0.0 : (float) $acc->total_debit;
            $kredit    = $isHeader ? 0.0 : (float) $acc->total_credit;
            $rootGroup = $this->resolveRootGroup((string) $acc->code);

            // Tutup header yang levelnya >= level baris saat ini ATAU sudah berpindah kelompok utama
            while (
                !empty($headerStack) &&
                (
                    $rawRows[end($headerStack)]['level'] >= $level ||
                    $rawRows[end($headerStack)]['rootGroup'] !== $rootGroup
                )
            ) {
                array_pop($headerStack);
            }

            $rawRows[$idx] = [
                'code'              => $acc->code,
                'name'              => $acc->name,
                'isHeader'          => $isHeader,
                'pos'               => $acc->normal_balance,
                'level'             => $level,
                'rootGroup'         => $rootGroup,
                'debit'             => $debit,
                'kredit'            => $kredit,
                'excludeFromReport' => (bool) ($acc->exclude_from_report ?? false),
            ];

            if ($isHeader) {
                $headerStack[] = $idx;
            } else {
                // Akumulasikan saldo detail ke seluruh parent header yang sedang terbuka
                foreach ($headerStack as $headerIdx) {
                    $rawRows[$headerIdx]['debit']  += $debit;
                    $rawRows[$headerIdx]['kredit'] += $kredit;
                }
                $grandTotalDebit  += $debit;
                $grandTotalKredit += $kredit;
            }
        }

        $response = [];
        foreach ($rawRows as $row) {
            $debit        = $row['debit'];
            $kredit       = $row['kredit'];
            $code         = $row['code'];
            $effectivePos = $this->resolveEffectiveNormalBalance($code, $row['pos']);
            $sisa         = $effectivePos === 'K' ? ($kredit - $debit) : ($debit - $kredit);

            $response[] = [
                'code'              => $code,
                'name'              => $row['name'],
                'isHeader'          => $row['isHeader'],
                'pos'               => $row['pos'],
                'level'             => $row['level'],
                'debit'             => $debit > 0 ? $debit : null,
                'kredit'            => $kredit > 0 ? $kredit : null,
                'sisa'              => $sisa,
                'excludeFromReport' => $row['excludeFromReport'],
            ];
        }

        return compact('response', 'grandTotalDebit', 'grandTotalKredit');
    }

    private function getCachedCoaData(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, now()->addSeconds(60), fn() => $this->buildCoaData());
    }

    // GET /api/web/accounts
    public function index(Request $request): JsonResponse
    {
        $data = $this->getCachedCoaData($request->boolean('refresh'));

        return response()->json([
            'status' => 'success',
            'data'   => [
                'accounts'         => $data['response'],
                'grandTotalDebit'  => $data['grandTotalDebit'],
                'grandTotalKredit' => $data['grandTotalKredit'],
                // Permission dihitung di luar cache agar selalu akurat per role user
                'permissions'      => [
                    'can_create' => CompanySetting::canAction('C', 'Akun CoA'),
                    'can_update' => CompanySetting::canAction('U', 'Akun CoA'),
                    'can_delete' => CompanySetting::canAction('D', 'Akun CoA'),
                ],
            ],
        ]);
    }

    // POST /api/web/accounts
    public function store(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Akun CoA')) {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Akses ditolak: Anda tidak memiliki izin menambah akun CoA.',
            ], 403);
        }

        if ($request->has('code')) {
            $request->merge(['code' => trim((string) $request->input('code'))]);
        }

        $validated = $request->validate([
            'code'                => 'required|string|max:20|unique:accounts,code',
            'name'                => 'required|string|max:100',
            'is_header'           => 'boolean',
            'normal_balance'      => 'required|in:D,K,-',
            'level'               => 'required|integer|min:0|max:10',
            'exclude_from_report' => 'sometimes|boolean',
        ]);

        try {
            $validated['is_header'] = $request->boolean('is_header');

            if ($this->supportsExcludeReportColumn()) {
                $validated['exclude_from_report'] = $request->boolean('exclude_from_report');
            } else {
                unset($validated['exclude_from_report']);
            }

            $account = Account::create($validated);

            AuditLog::record('MEMBUAT', 'Akun COA', "Membuat akun COA baru: [{$account->code}] {$account->name}");
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'success' => true,
                'message' => 'Akun berhasil ditambahkan.',
                'data'    => $account,
                'account' => $account,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Gagal menyimpan akun: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sinkronisasi perubahan kode akun CoA ke seluruh tabel transaksi & jurnal terkait
     * agar saldo, mutasi, dan laporan keuangan lama tetap utuh.
     */
    private function cascadeAccountCodeUpdate(string $oldCode, string $newCode): void
    {
        $targets = [
            'journal_entries'   => ['account_code'],
            'expenses'          => ['account_code', 'payment_code', 'ppn_account_code', 'pph_account_code'],
            'sales'             => ['payment_account_code'],
            'sale_payments'     => ['payment_account_code'],
            'purchases'         => ['payment_account_code'],
            'purchase_payments' => ['payment_account_code'],
            'fixed_assets'      => [
                'asset_account_code',
                'depreciation_account_code',
                'accumulated_depreciation_account_code',
                'payment_account_code',
            ],
            'payrolls'          => ['payment_account_code', 'expense_account_code'],
        ];

        // Deteksi otomatis tabel/kolom lain yang memiliki Foreign Key ke accounts(code)
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $fkRefs = DB::select("
                SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name
                FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND REFERENCED_TABLE_NAME = 'accounts'
                  AND REFERENCED_COLUMN_NAME = 'code'
            ");

            foreach ($fkRefs as $ref) {
                $tName = $ref->table_name;
                $cName = $ref->column_name;
                if (!isset($targets[$tName])) {
                    $targets[$tName] = [];
                }
                if (!in_array($cName, $targets[$tName], true)) {
                    $targets[$tName][] = $cName;
                }
            }
        }

        foreach ($targets as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    continue;
                }
                DB::table($table)
                    ->where($column, $oldCode)
                    ->update([$column => $newCode]);
            }
        }
    }

    // PUT /api/web/accounts/{code}
    public function update(Request $request, string $code): JsonResponse
    {
        if (!CompanySetting::canAction('U', 'Akun CoA')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah akun CoA.',
            ], 403);
        }

        $account = Account::findOrFail($code);

        if ($request->has('code')) {
            $request->merge(['code' => trim((string) $request->input('code'))]);
        }

        $validated = $request->validate([
            'code'                => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('accounts', 'code')->ignore($account->code, 'code'),
            ],
            'name'                => 'required|string|max:100',
            'is_header'           => 'boolean',
            'normal_balance'      => 'required|in:D,K,-',
            'level'               => 'required|integer|min:0|max:10',
            'exclude_from_report' => 'sometimes|boolean',
        ]);

        $oldCode     = $account->code;
        $newCode     = $validated['code'] ?? $oldCode;
        $codeChanged = $newCode !== $oldCode;
        $isMySql     = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

        DB::beginTransaction();
        try {
            if ($codeChanged && $isMySql) {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
            }

            $updateFields = [
                'code'           => $newCode,
                'name'           => $validated['name'],
                'is_header'      => $request->boolean('is_header'),
                'normal_balance' => $validated['normal_balance'],
                'level'          => $validated['level'],
            ];

            if ($this->supportsExcludeReportColumn() && $request->has('exclude_from_report')) {
                $updateFields['exclude_from_report'] = $request->boolean('exclude_from_report');
            }

            DB::table('accounts')
                ->where('code', $oldCode)
                ->update($updateFields);

            if ($codeChanged) {
                $this->cascadeAccountCodeUpdate($oldCode, $newCode);
            }

            if ($codeChanged && $isMySql) {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }

            $logDesc = $codeChanged
                ? "Mengubah kode akun COA [{$oldCode}] -> [{$newCode}] {$validated['name']} (seluruh riwayat jurnal & transaksi ikut disinkronkan)"
                : "Memperbarui akun COA: [{$newCode}] {$validated['name']}";

            AuditLog::record('MENGUBAH', 'Akun COA', $logDesc);

            DB::commit();
            $this->clearRelatedCaches();

            $updatedAccount = Account::find($newCode);

            return response()->json([
                'status'  => 'success',
                'message' => $codeChanged
                    ? "Kode akun berhasil diubah dari {$oldCode} menjadi {$newCode} beserta seluruh data terkaitnya."
                    : 'Akun berhasil diperbarui.',
                'data'    => $updatedAccount,
            ]);
        } catch (\Throwable $e) {
            if ($codeChanged && $isMySql) {
                try {
                    DB::statement('SET FOREIGN_KEY_CHECKS=1');
                } catch (\Throwable $ignore) {
                }
            }
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui akun: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/accounts/{code}
    public function destroy(string $code): JsonResponse
    {
        if (!CompanySetting::canAction('D', 'Akun CoA')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus akun CoA.',
            ], 403);
        }

        $account = Account::findOrFail($code);

        if ($account->is_header && count($this->resolveSubtreeAccountCodes($account)) > 1) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun Header tidak bisa dihapus karena masih memiliki sub-akun di bawahnya!',
            ], 422);
        }

        // Pakai exists() agar MySQL langsung berhenti di baris pertama yang ditemukan
        if (JournalEntry::where('account_code', $code)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun tidak bisa dihapus karena memiliki riwayat jurnal!',
            ], 422);
        }

        if (Schema::hasTable('expenses')) {
            $hasPpnCol = Schema::hasColumn('expenses', 'ppn_account_code');
            $hasPphCol = Schema::hasColumn('expenses', 'pph_account_code');

            $usedInExpense = DB::table('expenses')
                ->where(function ($q) use ($code, $hasPpnCol, $hasPphCol) {
                    $q->where('account_code', $code)
                        ->orWhere('payment_code', $code);
                    if ($hasPpnCol) {
                        $q->orWhere('ppn_account_code', $code);
                    }
                    if ($hasPphCol) {
                        $q->orWhere('pph_account_code', $code);
                    }
                })
                ->exists();

            if ($usedInExpense) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Akun tidak bisa dihapus karena masih digunakan di modul Biaya (KBD)!',
                ], 422);
            }
        }

        if (Schema::hasTable('fixed_assets')) {
            $assetCols = array_values(array_filter(
                [
                    'asset_account_code',
                    'depreciation_account_code',
                    'accumulated_depreciation_account_code',
                    'payment_account_code',
                ],
                fn($col) => Schema::hasColumn('fixed_assets', $col)
            ));

            if (!empty($assetCols)) {
                $usedInAsset = DB::table('fixed_assets')
                    ->where(function ($q) use ($assetCols, $code) {
                        foreach ($assetCols as $i => $col) {
                            if ($i === 0) {
                                $q->where($col, $code);
                            } else {
                                $q->orWhere($col, $code);
                            }
                        }
                    })
                    ->exists();

                if ($usedInAsset) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Akun tidak bisa dihapus karena masih digunakan di modul Aset Tetap!',
                    ], 422);
                }
            }
        }

        try {
            $accInfo = "[{$account->code}] {$account->name}";
            $account->delete();

            AuditLog::record('MENGHAPUS', 'Akun COA', "Menghapus akun COA: {$accInfo}");
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Akun berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus akun: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ambil seluruh kode akun di bawah sebuah Header (termasuk sub-header dan detail)
     * agar toggle abaikan pada akun Header otomatis berlaku untuk seluruh sub-akunnya.
     */
    private function resolveSubtreeAccountCodes(Account $account): array
    {
        if (!$account->is_header) {
            return [$account->code];
        }

        $allAccounts = DB::table('accounts')
            ->orderBy('code', 'asc')
            ->get(['code', 'level']);

        $codes           = [$account->code];
        $collecting      = false;
        $parentLvl       = (int) $account->level;
        $parentRootGroup = $this->resolveRootGroup((string) $account->code);

        foreach ($allAccounts as $row) {
            if ($row->code === $account->code) {
                $collecting = true;
                continue;
            }
            if (!$collecting) {
                continue;
            }
            if ((int) $row->level <= $parentLvl || $this->resolveRootGroup((string) $row->code) !== $parentRootGroup) {
                break;
            }
            $codes[] = $row->code;
        }

        return array_values(array_unique($codes));
    }

    // POST /api/web/accounts/{code}/toggle-report-exclude
    public function toggleReportExclude(Request $request, string $code): JsonResponse
    {
        if (!CompanySetting::canAction('U', 'Akun CoA')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah pengaturan laporan akun CoA.',
            ], 403);
        }

        if (!$this->supportsExcludeReportColumn()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kolom exclude_from_report belum tersedia di tabel accounts. Jalankan SQL migrasi terlebih dahulu.',
            ], 422);
        }

        $account = Account::findOrFail($code);

        $nextState = $request->has('exclude_from_report')
            ? $request->boolean('exclude_from_report')
            : !(bool) ($account->exclude_from_report ?? false);

        $affectedCodes = $this->resolveSubtreeAccountCodes($account);

        DB::beginTransaction();
        try {
            DB::table('accounts')
                ->whereIn('code', $affectedCodes)
                ->update(['exclude_from_report' => $nextState ? 1 : 0]);

            $actionLabel = $nextState
                ? 'Mengabaikan akun dari Laporan Keuangan'
                : 'Mengikutsertakan kembali akun di Laporan Keuangan';
            $extraInfo = count($affectedCodes) > 1
                ? ' (beserta ' . (count($affectedCodes) - 1) . ' sub-akun)'
                : '';

            AuditLog::record(
                'MENGUBAH',
                'Akun COA',
                "{$actionLabel}: [{$account->code}] {$account->name}{$extraInfo}"
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => $nextState
                    ? "Akun [{$account->code}] {$account->name}{$extraInfo} kini diabaikan dari perhitungan Laporan Keuangan (tetap aktif di Jurnal & modul lainnya)."
                    : "Akun [{$account->code}] {$account->name}{$extraInfo} kini diikutsertakan kembali di Laporan Keuangan.",
                'data'    => [
                    'code'                => $account->code,
                    'exclude_from_report' => $nextState,
                    'affected_codes'      => $affectedCodes,
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui status pengabaian akun: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Kumpulkan seluruh kode akun detail yang berada di bawah sebuah akun Header
     * (mengikuti aturan hierarki level dan kelompok utama yang sama dengan buildCoaData).
     */
    private function resolveTargetAccountCodes(Account $account): array
    {
        if (!$account->is_header) {
            return [$account->code];
        }

        $allAccounts = DB::table('accounts')
            ->orderBy('code', 'asc')
            ->get(['code', 'is_header', 'level']);

        $codes           = [$account->code];
        $collecting      = false;
        $parentLvl       = (int) $account->level;
        $parentRootGroup = $this->resolveRootGroup((string) $account->code);

        foreach ($allAccounts as $row) {
            if ($row->code === $account->code) {
                $collecting = true;
                continue;
            }
            if (!$collecting) {
                continue;
            }
            if ((int) $row->level <= $parentLvl || $this->resolveRootGroup((string) $row->code) !== $parentRootGroup) {
                break;
            }
            if (!(bool) $row->is_header) {
                $codes[] = $row->code;
            }
        }

        return array_values(array_unique($codes));
    }

    private function detectActivitySource(?string $refNo, ?string $description): string
    {
        $ref  = strtoupper(trim((string) ($refNo ?? '')));
        $desc = mb_strtolower(trim((string) ($description ?? '')));

        if (str_starts_with($ref, 'PAY-EXP-') || str_starts_with($ref, 'EXP-') || str_contains($ref, 'KBD')) {
            return 'Biaya / KBD';
        }
        if (str_contains($ref, '/GKP/')) {
            return 'Pembayaran Penjualan';
        }
        if (str_contains($ref, '/SJ/')) {
            return 'Pengiriman Penjualan';
        }
        if (str_contains($ref, '/SO/')) {
            return 'Penjualan';
        }
        if (str_contains($ref, '/PI/')) {
            return 'Pembayaran Pembelian';
        }
        if (str_starts_with($ref, 'RCV-P-')) {
            return 'Penerimaan Pembelian';
        }
        if (str_contains($ref, '/PO/')) {
            return 'Pembelian';
        }
        if (str_contains($ref, '/RET/')) {
            return 'Retur';
        }
        if (str_starts_with($ref, 'MEM-') || str_starts_with($ref, 'JU-') || str_starts_with($ref, 'OB-')) {
            return 'Jurnal Memorial';
        }
        if (str_starts_with($ref, 'ADJ-BNK-')) {
            return 'Rekonsiliasi Bank';
        }
        if (str_starts_with($ref, 'IN-') || str_starts_with($ref, 'ADJ-')) {
            return 'Inventori / Stok';
        }
        if (str_starts_with($ref, 'PAYROLL-') || str_starts_with($ref, 'GAJI-')) {
            return 'Penggajian';
        }
        if (str_starts_with($ref, 'DEPR-') || str_starts_with($ref, 'FA-')) {
            return 'Aset Tetap';
        }
        if (str_contains($desc, 'saldo awal')) {
            return 'Saldo Awal';
        }

        return 'Jurnal Umum / Mutasi';
    }

    // GET /api/web/accounts/{code}/activities?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD
    public function activities(Request $request, string $code): JsonResponse
    {
        if (!CompanySetting::canAction('R', 'Akun CoA')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin melihat detail aktivitas akun CoA.',
            ], 403);
        }

        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
        ]);

        $account         = Account::findOrFail($code);
        $startDate       = (string) ($validated['start_date'] ?? '');
        $endDate         = (string) ($validated['end_date'] ?? '');
        $endNextDay      = $endDate !== '' ? Carbon::parse($endDate)->addDay()->toDateString() : '';
        $targetCodes     = $this->resolveTargetAccountCodes($account);
        $effectiveNormal = $this->resolveEffectiveNormalBalance($account->code, $account->normal_balance);

        // 1. Hitung Saldo Awal (akumulasi sebelum start_date)
        $openingDebit   = 0.0;
        $openingCredit  = 0.0;
        $openingBalance = 0.0;

        if ($startDate !== '') {
            $openingAgg = DB::table('journal_entries as je')
                ->join('journals as j', 'je.journal_id', '=', 'j.id')
                ->whereIn('je.account_code', $targetCodes)
                ->where('j.date', '<', $startDate)
                ->selectRaw('COALESCE(SUM(je.debit), 0) as total_debit, COALESCE(SUM(je.credit), 0) as total_credit')
                ->first();

            $openingDebit   = (float) ($openingAgg->total_debit ?? 0);
            $openingCredit  = (float) ($openingAgg->total_credit ?? 0);
            $openingBalance = $effectiveNormal === 'K'
                ? ($openingCredit - $openingDebit)
                : ($openingDebit - $openingCredit);
        }

        // 2. Ambil seluruh aktivitas jurnal terkait akun ini (diurutkan kronologis)
        $entriesQuery = DB::table('journal_entries as je')
            ->join('journals as j', 'je.journal_id', '=', 'j.id')
            ->leftJoin('accounts as a', 'je.account_code', '=', 'a.code')
            ->whereIn('je.account_code', $targetCodes);

        if ($startDate !== '') {
            $entriesQuery->where('j.date', '>=', $startDate);
        }
        if ($endNextDay !== '') {
            $entriesQuery->where('j.date', '<', $endNextDay);
        }

        $rawEntries = $entriesQuery
            ->orderBy('j.date', 'asc')
            ->orderBy('j.id', 'asc')
            ->orderBy('je.id', 'asc')
            ->get([
                'je.id as entry_id',
                'je.journal_id',
                'je.account_code',
                'a.name as account_name',
                'je.debit',
                'je.credit',
                'je.is_reconciled',
                'j.date',
                'j.reference_no',
                'j.description',
            ]);

        // 3. Ambil seluruh akun lawan (contra accounts) dalam 1 query batch (tanpa N+1)
        $journalIds       = $rawEntries->pluck('journal_id')->unique()->values()->all();
        $entriesByJournal = [];

        if (!empty($journalIds)) {
            $siblingEntries = DB::table('journal_entries as je')
                ->leftJoin('accounts as a', 'je.account_code', '=', 'a.code')
                ->whereIn('je.journal_id', $journalIds)
                ->orderBy('je.id', 'asc')
                ->get([
                    'je.id',
                    'je.journal_id',
                    'je.account_code',
                    'a.name as account_name',
                    'je.debit',
                    'je.credit',
                ]);

            foreach ($siblingEntries as $sib) {
                $entriesByJournal[$sib->journal_id][] = [
                    'id'           => (int) $sib->id,
                    'account_code' => $sib->account_code,
                    'account_name' => $sib->account_name ?? '-',
                    'debit'        => (float) $sib->debit,
                    'credit'       => (float) $sib->credit,
                ];
            }
        }

        // 4. Hitung mutasi & saldo berjalan per baris aktivitas
        $runningBalance = $openingBalance;
        $totalDebit     = 0.0;
        $totalCredit    = 0.0;
        $activities     = [];

        foreach ($rawEntries as $row) {
            $debit        = (float) $row->debit;
            $credit       = (float) $row->credit;
            $totalDebit  += $debit;
            $totalCredit += $credit;

            $runningBalance += $effectiveNormal === 'K'
                ? ($credit - $debit)
                : ($debit - $credit);

            $siblings = $entriesByJournal[$row->journal_id] ?? [];
            $contras  = array_values(array_filter(
                $siblings,
                fn($s) => $s['id'] !== (int) $row->entry_id
            ));

            $activities[] = [
                'entry_id'        => (int) $row->entry_id,
                'journal_id'      => (int) $row->journal_id,
                'date'            => $row->date,
                'reference_no'    => $row->reference_no ?: "JRN-{$row->journal_id}",
                'description'     => $row->description ?: '-',
                'source'          => $this->detectActivitySource($row->reference_no, $row->description),
                'account_code'    => $row->account_code,
                'account_name'    => $row->account_name ?? '-',
                'debit'           => $debit,
                'credit'          => $credit,
                'running_balance' => $runningBalance,
                'is_reconciled'   => (bool) $row->is_reconciled,
                'contra_accounts' => $contras,
            ];
        }

        // 5. Deteksi pengajuan biaya yang masih berstatus Belum Dibayar (belum masuk jurnal)
        $pendingExpenses = [];
        if (Schema::hasTable('expenses')) {
            $hasTaxCols = Schema::hasColumn('expenses', 'ppn_account_code')
                && Schema::hasColumn('expenses', 'pph_account_code');

            $expQuery = DB::table('expenses')
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'Lunas');
                })
                ->where(function ($q) use ($targetCodes, $hasTaxCols) {
                    $q->whereIn('account_code', $targetCodes)
                        ->orWhereIn('payment_code', $targetCodes);
                    if ($hasTaxCols) {
                        $q->orWhereIn('ppn_account_code', $targetCodes)
                            ->orWhereIn('pph_account_code', $targetCodes);
                    }
                });

            if ($startDate !== '') {
                $expQuery->where('date', '>=', $startDate);
            }
            if ($endNextDay !== '') {
                $expQuery->where('date', '<', $endNextDay);
            }

            $expCols = [
                'id',
                'date',
                'kbd_no',
                'reference_no',
                'account_code',
                'status',
                'amount',
                'ppn_amount',
                'pph_amount',
                'description',
            ];
            if (Schema::hasColumn('expenses', 'reimbursement_title')) {
                $expCols[] = 'reimbursement_title';
            }

            $pendingExpenses = $expQuery
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get($expCols)
                ->map(function ($e) {
                    $amt = (float) ($e->amount ?? 0);
                    $ppn = (float) ($e->ppn_amount ?? 0);
                    $pph = (float) ($e->pph_amount ?? 0);

                    return [
                        'id'                  => (int) $e->id,
                        'date'                => $e->date,
                        'kbd_no'              => $e->kbd_no,
                        'reference_no'        => $e->reference_no,
                        'account_code'        => $e->account_code,
                        'status'              => $e->status ?: 'Belum Dibayar',
                        'amount'              => $amt,
                        'ppn_amount'          => $ppn,
                        'pph_amount'          => $pph,
                        'net_amount'          => max(0, $amt + $ppn - $pph),
                        'description'         => $e->description,
                        'reimbursement_title' => $e->reimbursement_title ?? null,
                    ];
                })
                ->values()
                ->all();
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'account' => [
                    'code'           => $account->code,
                    'name'           => $account->name,
                    'isHeader'       => (bool) $account->is_header,
                    'pos'            => $account->normal_balance,
                    'effectivePos'   => $effectiveNormal,
                    'level'          => (int) $account->level,
                    'childCodeCount' => $account->is_header ? max(0, count($targetCodes) - 1) : 0,
                ],
                'filter' => [
                    'start_date' => $startDate !== '' ? $startDate : null,
                    'end_date'   => $endDate !== '' ? $endDate : null,
                ],
                'summary' => [
                    'opening_balance' => $openingBalance,
                    'total_debit'     => $totalDebit,
                    'total_credit'    => $totalCredit,
                    'ending_balance'  => $runningBalance,
                    'activity_count'  => count($activities),
                ],
                'activities'      => $activities,
                'pendingExpenses' => $pendingExpenses,
            ],
        ]);
    }

    // GET /api/web/accounts/export?type=internal|pajak&format=csv|json
    public function export(Request $request)
    {
        if (!CompanySetting::canAction('R', 'Akun CoA')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin mengekspor Chart of Accounts.',
            ], 403);
        }

        $type   = $request->query('type', 'internal');
        $format = $request->query('format', 'json');

        $data             = $this->getCachedCoaData($request->boolean('refresh'));
        $response         = $data['response'];
        $grandTotalDebit  = $data['grandTotalDebit'];
        $grandTotalKredit = $data['grandTotalKredit'];

        $reportName = $type === 'pajak'
            ? 'CHART OF ACCOUNTS (PAJAK)'
            : 'CHART OF ACCOUNTS (INTERNAL)';

        if ($format === 'csv') {
            $headers = [
                'Content-type'        => 'application/vnd.ms-excel',
                'Content-Disposition' => "attachment; filename=CoA_{$type}.xls",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($response, $reportName, $grandTotalDebit, $grandTotalKredit) {
                echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
                echo '<table border="0"><tr><th colspan="6" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
                echo '<tr><th colspan="6" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
                echo '<tr><td colspan="6"></td></tr></table>';

                echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
                echo '<thead style="background-color: #e2e8f0;">';
                echo '<tr><th rowspan="2" style="padding:8px; text-align:center;">CoA</th><th rowspan="2" style="padding:8px; text-align:center;">Nama Account</th><th rowspan="2" style="padding:8px; text-align:center;">Pos</th><th colspan="2" style="padding:8px; text-align:center;">Saldo</th><th rowspan="2" style="padding:8px; text-align:center;">SISA SALDO</th></tr>';
                echo '<tr><th style="padding:8px; text-align:center; background-color: #f1f5f9;">D</th><th style="padding:8px; text-align:center; background-color: #f1f5f9;">K</th></tr></thead><tbody>';

                foreach ($response as $acc) {
                    $fontWeight = $acc['isHeader'] ? 'font-weight:bold;' : 'font-weight:normal;';
                    $indent     = ($acc['level'] * 15) . 'px';
                    $debit      = $acc['debit'] ? 'Rp ' . number_format($acc['debit'], 0, ',', '.') : '';
                    $kredit     = $acc['kredit'] ? 'Rp ' . number_format($acc['kredit'], 0, ',', '.') : '';

                    $balColor = $acc['sisa'] < 0 ? '#dc2626' : '#1d4ed8';
                    $balStr   = '';
                    if ($acc['sisa'] > 0) {
                        $balStr = 'Rp ' . number_format($acc['sisa'], 0, ',', '.');
                    } elseif ($acc['sisa'] < 0) {
                        $balStr = '(Rp ' . number_format(abs($acc['sisa']), 0, ',', '.') . ')';
                    }

                    echo '<tr><td style="padding:8px; mso-number-format:\'\\@\'; ' . $fontWeight . '">' . e($acc['code']) . '</td>';
                    echo '<td style="padding:8px; padding-left:' . $indent . '; ' . $fontWeight . '">' . e($acc['name']) . '</td>';
                    echo '<td style="padding:8px; text-align:center;">' . e($acc['pos']) . '</td>';
                    echo '<td style="padding:8px; text-align:right;">' . $debit . '</td><td style="padding:8px; text-align:right;">' . $kredit . '</td>';
                    echo '<td style="padding:8px; text-align:right; font-weight:bold; color:' . $balColor . ';">' . $balStr . '</td></tr>';
                }

                $isBalanced  = (round($grandTotalDebit, 2) === round($grandTotalKredit, 2));
                $status      = $isBalanced ? 'SEIMBANG (BALANCE)' : 'TIDAK SEIMBANG';
                $statusColor = $isBalanced ? '#10b981' : '#ef4444';

                echo '<tr style="background-color: #1e293b; color: white; font-weight: bold;">';
                echo '<td colspan="3" style="padding:8px; text-align:right;">TOTAL NERACA SALDO (MUTASI DETAIL)</td>';
                echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($grandTotalDebit, 0, ',', '.') . '</td>';
                echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($grandTotalKredit, 0, ',', '.') . '</td>';
                echo '<td style="padding:8px; text-align:center; color: ' . $statusColor . ';">' . $status . '</td>';
                echo '</tr></tbody></table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'reportName'       => $reportName,
                'accounts'         => $response,
                'grandTotalDebit'  => $grandTotalDebit,
                'grandTotalKredit' => $grandTotalKredit,
            ],
        ]);
    }
}
