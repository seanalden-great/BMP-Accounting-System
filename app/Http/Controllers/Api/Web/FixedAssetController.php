<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\CompanySetting;
// use App\Models\FixedAsset;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

// class FixedAssetController extends Controller
// {
//     private function formatAsset(FixedAsset $ast): array
//     {
//         $purchasePrice = (float) $ast->purchase_price;
//         $accumDepr     = (float) ($ast->accum_depreciation ?? 0);

//         return [
//             'id'                 => $ast->id,
//             'name'               => $ast->name,
//             'purchase_date'      => $ast->purchase_date,
//             'purchase_price'     => $purchasePrice,
//             'useful_life'        => (int) $ast->useful_life,
//             'accum_depreciation' => $accumDepr,
//             'book_value'         => max(0, $purchasePrice - $accumDepr),
//             'status'             => $ast->status,
//         ];
//     }

//     // GET /api/web/fixed-assets?status=...&search=...&page=1
//     public function index(Request $request): JsonResponse
//     {
//         $query = FixedAsset::orderBy('purchase_date', 'desc')
//             ->orderBy('id', 'desc');

//         if ($request->filled('status')) {
//             $query->where('status', $request->status);
//         }

//         if ($request->filled('search')) {
//             $query->where('name', 'like', '%' . $request->search . '%');
//         }

//         $paginated = $query->paginate(15)->withQueryString();

//         $banks = Account::where(function ($q) {
//             $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//         })->where('is_header', false)->orderBy('code', 'asc')->get();

//         $assetAccounts = Account::where('code', 'LIKE', '20%')
//             ->where('is_header', false)
//             ->orderBy('code', 'asc')
//             ->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'assets'        => collect($paginated->items())->map(fn($a) => $this->formatAsset($a))->values(),
//                 'pagination'    => [
//                     'current_page' => $paginated->currentPage(),
//                     'last_page'    => $paginated->lastPage(),
//                     'per_page'     => $paginated->perPage(),
//                     'total'        => $paginated->total(),
//                     'from'         => $paginated->firstItem(),
//                     'to'           => $paginated->lastItem(),
//                 ],
//                 'banks'         => $banks,
//                 'assetAccounts' => $assetAccounts,
//                 'permissions'   => [
//                     'can_create' => CompanySetting::canAction('C', 'Aset Tetap'),
//                     'can_update' => CompanySetting::canAction('U', 'Aset Tetap'),
//                 ],
//             ],
//         ]);
//     }

//     // POST /api/web/fixed-assets
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Aset Tetap')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah aset tetap.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'name'            => 'required|string|max:100',
//             'purchase_date'   => 'required|date',
//             'purchase_price'  => 'required|numeric|min:1',
//             'useful_life'     => 'required|integer|min:1',
//             'payment_account' => 'required|exists:accounts,code',
//             'asset_account'   => 'required|exists:accounts,code',
//         ]);

//         DB::beginTransaction();
//         try {
//             $asset = FixedAsset::create([
//                 'name'               => $validated['name'],
//                 'purchase_date'      => $validated['purchase_date'],
//                 'purchase_price'     => $validated['purchase_price'],
//                 'useful_life'        => $validated['useful_life'],
//                 'accum_depreciation' => 0,
//                 'status'             => 'Aktif',
//             ]);

//             $journalCode = 'AST-' . Carbon::now()->format('Ymd') . '-' . $asset->id;

//             $journal = Journal::create([
//                 'date'         => $validated['purchase_date'],
//                 'description'  => 'Pembelian Aset Tetap: ' . $validated['name'] . ' (' . $journalCode . ')',
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::create([
//                 'journal_id'   => $journal->id,
//                 'account_code' => $validated['asset_account'],
//                 'debit'        => $validated['purchase_price'],
//                 'credit'       => 0,
//             ]);

//             JournalEntry::create([
//                 'journal_id'   => $journal->id,
//                 'account_code' => $validated['payment_account'],
//                 'debit'        => 0,
//                 'credit'       => $validated['purchase_price'],
//             ]);

//             DB::commit();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Aset berhasil didaftarkan dan dibayar!',
//                 'data'    => $this->formatAsset($asset),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan aset: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/fixed-assets/{id}/depreciate
//     public function depreciate(int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Aset Tetap')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menyusutkan aset.',
//             ], 403);
//         }

//         DB::beginTransaction();
//         try {
//             $asset = FixedAsset::lockForUpdate()->findOrFail($id);

//             if ($asset->status !== 'Aktif') {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Aset sudah lunas disusutkan atau tidak aktif.',
//                 ], 422);
//             }

//             // Hitung penyusutan 1 bulan (Garis Lurus)
//             $deprAmount = (float) $asset->purchase_price / (int) $asset->useful_life;

//             if (((float) $asset->accum_depreciation + $deprAmount) >= (float) $asset->purchase_price) {
//                 $deprAmount = (float) $asset->purchase_price - (float) $asset->accum_depreciation;
//                 $asset->status = 'Lunas Disusutkan';
//             }

//             $asset->accum_depreciation = (float) $asset->accum_depreciation + $deprAmount;
//             $asset->save();

//             // 1. Lacak Akun Aset Tetap (20x) saat pembelian awal
//             $assetKeyword = '';
//             $buyJournal = Journal::where('reference_no', 'LIKE', 'AST-%-' . $asset->id)->first();

//             if ($buyJournal) {
//                 $buyEntry = JournalEntry::with('account')
//                     ->where('journal_id', $buyJournal->id)
//                     ->where('account_code', 'LIKE', '20%')
//                     ->first();

//                 if ($buyEntry && $buyEntry->account) {
//                     $assetKeyword = $buyEntry->account->name;
//                 }
//             }

//             // 2. Cari Akun Akumulasi Penyusutan (21x) yang cocok
//             $accumAcc = null;
//             if ($assetKeyword !== '') {
//                 $accumAcc = Account::where('code', 'LIKE', '21%')
//                     ->where('is_header', false)
//                     ->where('name', 'LIKE', '%' . trim($assetKeyword) . '%')
//                     ->first();
//             }
//             if (!$accumAcc) {
//                 $accumAcc = Account::where('code', 'LIKE', '21%')->where('is_header', false)->first();
//             }

//             // 3. Cari Akun Beban Penyusutan (77x) yang cocok
//             $deprExpAcc = null;
//             if ($assetKeyword !== '') {
//                 $deprExpAcc = Account::where('code', 'LIKE', '77%')
//                     ->where('is_header', false)
//                     ->where('name', 'LIKE', '%' . trim($assetKeyword) . '%')
//                     ->first();
//             }
//             if (!$deprExpAcc) {
//                 $deprExpAcc = Account::where('code', 'LIKE', '77%')->where('is_header', false)->first();
//             }

//             if (!$deprExpAcc || !$accumAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun Beban Penyusutan (77x) atau Akumulasi (21x) tidak cocok atau belum ada di sistem!',
//                 ], 422);
//             }

//             $journalCode = 'DPR-' . Carbon::now()->format('YmdHis') . '-' . $asset->id;

//             $journal = Journal::create([
//                 'date'         => Carbon::now(),
//                 'description'  => 'Penyusutan 1 Bln: ' . $asset->name . ' (' . $journalCode . ')',
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::create([
//                 'journal_id'   => $journal->id,
//                 'account_code' => $deprExpAcc->code,
//                 'debit'        => $deprAmount,
//                 'credit'       => 0,
//             ]);

//             JournalEntry::create([
//                 'journal_id'   => $journal->id,
//                 'account_code' => $accumAcc->code,
//                 'debit'        => 0,
//                 'credit'       => $deprAmount,
//             ]);

//             DB::commit();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Penyusutan 1 bulan berhasil diproses otomatis ke akun {$accumAcc->name} ({$accumAcc->code})!",
//                 'data'    => $this->formatAsset($asset->fresh()),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses penyusutan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/fixed-assets/export?type=internal|pajak&format=csv|json&status=...&search=...
//     public function export(Request $request)
//     {
//         $type   = $request->query('type', 'internal');
//         $format = $request->query('format', 'json');
//         $status = $request->query('status');
//         $search = $request->query('search');

//         $query = FixedAsset::orderBy('purchase_date', 'desc')->orderBy('id', 'desc');
//         if ($status) {
//             $query->where('status', $status);
//         }
//         if ($search) {
//             $query->where('name', 'like', '%' . $search . '%');
//         }
//         $assets = $query->get();

//         $reportName = $type === 'pajak'
//             ? 'DAFTAR ASET TETAP & PENYUSUTAN (PAJAK)'
//             : 'DAFTAR ASET TETAP & PENYUSUTAN (INTERNAL)';
//         if ($status) {
//             $reportName .= ' - ' . strtoupper($status);
//         }

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=AsetTetap_{$type}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($assets, $reportName) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="7" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="7" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="7"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;"><tr>';
//                 echo '<th style="padding:8px; text-align:center; width:50px;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center; width:250px;">Nama Aset / Inventaris</th>';
//                 echo '<th style="padding:8px; text-align:center; width:120px;">Tgl Beli</th>';
//                 echo '<th style="padding:8px; text-align:center; width:100px;">Umur (Bln)</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">Harga Beli Awal</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">Akumulasi Susut</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">Nilai Buku (Sisa)</th>';
//                 echo '</tr></thead><tbody>';

//                 $no = 1;
//                 $totalBeli = 0;
//                 $totalSusut = 0;
//                 $totalBuku = 0;

//                 foreach ($assets as $ast) {
//                     $bookValue = $ast->purchase_price - $ast->accum_depreciation;
//                     $totalBeli += $ast->purchase_price;
//                     $totalSusut += $ast->accum_depreciation;
//                     $totalBuku += $bookValue;

//                     echo '<tr>';
//                     echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold;">' . e($ast->name) . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . Carbon::parse($ast->purchase_date)->format('d/m/Y') . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . e($ast->useful_life) . '</td>';
//                     echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($ast->purchase_price, 0, ',', '.') . '</td>';
//                     echo '<td style="padding:8px; text-align:right; color: #dc2626;">Rp ' . number_format($ast->accum_depreciation, 0, ',', '.') . '</td>';
//                     echo '<td style="padding:8px; text-align:right; font-weight:bold; color: #047857;">Rp ' . number_format($bookValue, 0, ',', '.') . '</td>';
//                     echo '</tr>';
//                 }

//                 echo '<tr style="background-color: #f8fafc; font-weight: bold;">';
//                 echo '<td colspan="4" style="padding:8px; text-align:right;">TOTAL KESELURUHAN</td>';
//                 echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($totalBeli, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:right; color: #dc2626;">Rp ' . number_format($totalSusut, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:right; color: #047857;">Rp ' . number_format($totalBuku, 0, ',', '.') . '</td>';
//                 echo '</tr>';

//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         $formatted = $assets->map(fn($a) => $this->formatAsset($a))->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'assets'     => $formatted,
//                 'totals'     => [
//                     'purchase_price'     => (float) $formatted->sum('purchase_price'),
//                     'accum_depreciation' => (float) $formatted->sum('accum_depreciation'),
//                     'book_value'         => (float) $formatted->sum('book_value'),
//                 ],
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\CompanySetting;
// use App\Models\FixedAsset;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class FixedAssetController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_fixed_assets_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_fixed_assets_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::forget('api_web_dashboard_v2');
//     }

//     private function formatAsset(FixedAsset $ast): array
//     {
//         $purchasePrice = (float) $ast->purchase_price;
//         $accumDepr     = (float) ($ast->accum_depreciation ?? 0);

//         return [
//             'id'                 => (int) $ast->id,
//             'name'               => $ast->name,
//             'purchase_date'      => $ast->purchase_date,
//             'purchase_price'     => $purchasePrice,
//             'useful_life'        => (int) $ast->useful_life,
//             'accum_depreciation' => $accumDepr,
//             'book_value'         => max(0, $purchasePrice - $accumDepr),
//             'status'             => $ast->status,
//         ];
//     }

//     // GET /api/web/fixed-assets?status=...&search=...&page=1
//     public function index(Request $request): JsonResponse
//     {
//         $status = trim((string) $request->query('status', ''));
//         $search = trim((string) $request->query('search', ''));
//         $page   = max(1, (int) $request->query('page', 1));

//         $key = $this->cacheKey('index_' . md5("{$page}|{$status}|" . strtolower($search)));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         // Cache data aset & daftar akun bersama (non-user-specific) selama 60 detik
//         $cached = Cache::remember($key, now()->addSeconds(60), function () use ($status, $search, $page) {
//             $query = FixedAsset::select([
//                 'id',
//                 'name',
//                 'purchase_date',
//                 'purchase_price',
//                 'useful_life',
//                 'accum_depreciation',
//                 'status',
//             ])
//                 ->orderByDesc('purchase_date')
//                 ->orderByDesc('id');

//             if ($status !== '') {
//                 $query->where('status', $status);
//             }

//             if ($search !== '') {
//                 $query->where('name', 'like', '%' . $search . '%');
//             }

//             $paginated = $query->paginate(15, ['*'], 'page', $page);

//             // 1 query untuk akun Kas/Bank (10%, 11%) + Akun Aset Tetap (20%)
//             $accounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '10%')
//                         ->orWhere('code', 'LIKE', '11%')
//                         ->orWhere('code', 'LIKE', '20%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $banks = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
//                 ->values();

//             $assetAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '20'))
//                 ->values();

//             return [
//                 'assets'        => collect($paginated->items())->map(fn($a) => $this->formatAsset($a))->values(),
//                 'pagination'    => [
//                     'current_page' => $paginated->currentPage(),
//                     'last_page'    => $paginated->lastPage(),
//                     'per_page'     => $paginated->perPage(),
//                     'total'        => $paginated->total(),
//                     'from'         => $paginated->firstItem(),
//                     'to'           => $paginated->lastItem(),
//                 ],
//                 'banks'         => $banks,
//                 'assetAccounts' => $assetAccounts,
//             ];
//         });

//         // Permission dihitung di luar cache agar selalu akurat per role user yang login
//         $cached['permissions'] = [
//             'can_create' => CompanySetting::canAction('C', 'Aset Tetap'),
//             'can_update' => CompanySetting::canAction('U', 'Aset Tetap'),
//         ];

//         return response()->json([
//             'status' => 'success',
//             'data'   => $cached,
//         ]);
//     }

//     // POST /api/web/fixed-assets
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Aset Tetap')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah aset tetap.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'name'            => 'required|string|max:100',
//             'purchase_date'   => 'required|date',
//             'purchase_price'  => 'required|numeric|min:1',
//             'useful_life'     => 'required|integer|min:1',
//             'payment_account' => 'required|exists:accounts,code',
//             'asset_account'   => 'required|exists:accounts,code',
//         ]);

//         DB::beginTransaction();
//         try {
//             $asset = FixedAsset::create([
//                 'name'               => $validated['name'],
//                 'purchase_date'      => $validated['purchase_date'],
//                 'purchase_price'     => $validated['purchase_price'],
//                 'useful_life'        => $validated['useful_life'],
//                 'accum_depreciation' => 0,
//                 'status'             => 'Aktif',
//             ]);

//             $journalCode = 'AST-' . Carbon::now()->format('Ymd') . '-' . $asset->id;

//             $journal = Journal::create([
//                 'date'         => $validated['purchase_date'],
//                 'description'  => 'Pembelian Aset Tetap: ' . $validated['name'] . ' (' . $journalCode . ')',
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $validated['asset_account'],
//                     'debit'        => $validated['purchase_price'],
//                     'credit'       => 0,
//                 ],
//                 [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $validated['payment_account'],
//                     'debit'        => 0,
//                     'credit'       => $validated['purchase_price'],
//                 ],
//             ]);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Aset berhasil didaftarkan dan dibayar!',
//                 'data'    => $this->formatAsset($asset),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan aset: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/fixed-assets/{id}/depreciate
//     public function depreciate(int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Aset Tetap')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menyusutkan aset.',
//             ], 403);
//         }

//         DB::beginTransaction();
//         try {
//             $asset = FixedAsset::lockForUpdate()->findOrFail($id);

//             if ($asset->status !== 'Aktif') {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Aset sudah lunas disusutkan atau tidak aktif.',
//                 ], 422);
//             }

//             // Hitung penyusutan 1 bulan (Garis Lurus)
//             $deprAmount = (float) $asset->purchase_price / (int) $asset->useful_life;

//             if (((float) $asset->accum_depreciation + $deprAmount) >= (float) $asset->purchase_price) {
//                 $deprAmount    = (float) $asset->purchase_price - (float) $asset->accum_depreciation;
//                 $asset->status = 'Lunas Disusutkan';
//             }

//             $asset->accum_depreciation = (float) $asset->accum_depreciation + $deprAmount;
//             $asset->save();

//             // 1. Lacak nama Akun Aset Tetap (20x) saat pembelian awal dalam 1 query JOIN
//             $assetKeyword = (string) (DB::table('journals')
//                 ->join('journal_entries', 'journals.id', '=', 'journal_entries.journal_id')
//                 ->join('accounts', 'journal_entries.account_code', '=', 'accounts.code')
//                 ->where('journals.reference_no', 'LIKE', 'AST-%-' . $asset->id)
//                 ->where('journal_entries.account_code', 'LIKE', '20%')
//                 ->value('accounts.name') ?? '');

//             $keywordLower = mb_strtolower(trim($assetKeyword));

//             // 2. Tarik seluruh akun Akumulasi (21x) & Beban Penyusutan (77x) dalam 1 query
//             $deprAccounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '21%')->orWhere('code', 'LIKE', '77%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $accumCandidates = $deprAccounts->filter(fn($a) => str_starts_with($a->code, '21'));
//             $expCandidates   = $deprAccounts->filter(fn($a) => str_starts_with($a->code, '77'));

//             $accumAcc = ($keywordLower !== ''
//                 ? $accumCandidates->first(fn($a) => str_contains(mb_strtolower($a->name), $keywordLower))
//                 : null) ?? $accumCandidates->first();

//             $deprExpAcc = ($keywordLower !== ''
//                 ? $expCandidates->first(fn($a) => str_contains(mb_strtolower($a->name), $keywordLower))
//                 : null) ?? $expCandidates->first();

//             if (!$deprExpAcc || !$accumAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun Beban Penyusutan (77x) atau Akumulasi (21x) tidak cocok atau belum ada di sistem!',
//                 ], 422);
//             }

//             $journalCode = 'DPR-' . Carbon::now()->format('YmdHis') . '-' . $asset->id;

//             $journal = Journal::create([
//                 'date'         => Carbon::now(),
//                 'description'  => 'Penyusutan 1 Bln: ' . $asset->name . ' (' . $journalCode . ')',
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $deprExpAcc->code,
//                     'debit'        => $deprAmount,
//                     'credit'       => 0,
//                 ],
//                 [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $accumAcc->code,
//                     'debit'        => 0,
//                     'credit'       => $deprAmount,
//                 ],
//             ]);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Penyusutan 1 bulan berhasil diproses otomatis ke akun {$accumAcc->name} ({$accumAcc->code})!",
//                 'data'    => $this->formatAsset($asset->fresh()),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses penyusutan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/fixed-assets/export?type=internal|pajak&format=csv|json&status=...&search=...
//     public function export(Request $request)
//     {
//         $type   = $request->query('type', 'internal');
//         $format = $request->query('format', 'json');
//         $status = trim((string) $request->query('status', ''));
//         $search = trim((string) $request->query('search', ''));

//         $query = FixedAsset::select([
//             'id',
//             'name',
//             'purchase_date',
//             'purchase_price',
//             'useful_life',
//             'accum_depreciation',
//             'status',
//         ])
//             ->orderByDesc('purchase_date')
//             ->orderByDesc('id');

//         if ($status !== '') {
//             $query->where('status', $status);
//         }
//         if ($search !== '') {
//             $query->where('name', 'like', '%' . $search . '%');
//         }
//         $assets = $query->get();

//         $reportName = $type === 'pajak'
//             ? 'DAFTAR ASET TETAP & PENYUSUTAN (PAJAK)'
//             : 'DAFTAR ASET TETAP & PENYUSUTAN (INTERNAL)';
//         if ($status !== '') {
//             $reportName .= ' - ' . strtoupper($status);
//         }

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=AsetTetap_{$type}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($assets, $reportName) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="7" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="7" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="7"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;"><tr>';
//                 echo '<th style="padding:8px; text-align:center; width:50px;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center; width:250px;">Nama Aset / Inventaris</th>';
//                 echo '<th style="padding:8px; text-align:center; width:120px;">Tgl Beli</th>';
//                 echo '<th style="padding:8px; text-align:center; width:100px;">Umur (Bln)</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">Harga Beli Awal</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">Akumulasi Susut</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">Nilai Buku (Sisa)</th>';
//                 echo '</tr></thead><tbody>';

//                 $no         = 1;
//                 $totalBeli  = 0;
//                 $totalSusut = 0;
//                 $totalBuku  = 0;

//                 foreach ($assets as $ast) {
//                     $bookValue   = $ast->purchase_price - $ast->accum_depreciation;
//                     $totalBeli  += $ast->purchase_price;
//                     $totalSusut += $ast->accum_depreciation;
//                     $totalBuku  += $bookValue;

//                     echo '<tr>';
//                     echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold;">' . e($ast->name) . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . Carbon::parse($ast->purchase_date)->format('d/m/Y') . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . e($ast->useful_life) . '</td>';
//                     echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($ast->purchase_price, 0, ',', '.') . '</td>';
//                     echo '<td style="padding:8px; text-align:right; color: #dc2626;">Rp ' . number_format($ast->accum_depreciation, 0, ',', '.') . '</td>';
//                     echo '<td style="padding:8px; text-align:right; font-weight:bold; color: #047857;">Rp ' . number_format($bookValue, 0, ',', '.') . '</td>';
//                     echo '</tr>';
//                 }

//                 echo '<tr style="background-color: #f8fafc; font-weight: bold;">';
//                 echo '<td colspan="4" style="padding:8px; text-align:right;">TOTAL KESELURUHAN</td>';
//                 echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($totalBeli, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:right; color: #dc2626;">Rp ' . number_format($totalSusut, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:right; color: #047857;">Rp ' . number_format($totalBuku, 0, ',', '.') . '</td>';
//                 echo '</tr>';

//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         $formatted = $assets->map(fn($a) => $this->formatAsset($a))->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'assets'     => $formatted,
//                 'totals'     => [
//                     'purchase_price'     => (float) $formatted->sum('purchase_price'),
//                     'accum_depreciation' => (float) $formatted->sum('accum_depreciation'),
//                     'book_value'         => (float) $formatted->sum('book_value'),
//                 ],
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\CompanySetting;
// use App\Models\FixedAsset;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Collection;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class FixedAssetController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_fixed_assets_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_fixed_assets_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::put('api_web_journals_ver', (int) Cache::get('api_web_journals_ver', 1) + 1, now()->addDays(7));
//         if (Cache::has('api_web_accounts_ver')) {
//             Cache::put('api_web_accounts_ver', (int) Cache::get('api_web_accounts_ver', 1) + 1, now()->addDays(7));
//         }
//         Cache::forget('api_web_dashboard_v2');
//     }

//     /**
//      * Kembalikan map [asset_id => true] untuk aset yang sudah disusutkan pada bulan YYYY-MM.
//      * Bekerja langsung di tabel journals (reference_no = DPR-...-{asset_id}) tanpa perlu migrasi baru.
//      */
//     private function getDepreciatedAssetMapForMonth(string $yearMonth): array
//     {
//         $startOfMonth   = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth()->toDateString();
//         $nextMonthStart = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth()->addMonth()->toDateString();

//         $refs = DB::table('journals')
//             ->where('reference_no', 'LIKE', 'DPR-%')
//             ->where('date', '>=', $startOfMonth)
//             ->where('date', '<', $nextMonthStart)
//             ->pluck('reference_no');

//         $map = [];
//         foreach ($refs as $ref) {
//             $parts   = explode('-', (string) $ref);
//             $assetId = (int) end($parts);
//             if ($assetId > 0) {
//                 $map[$assetId] = true;
//             }
//         }

//         return $map;
//     }

//     /**
//      * Ambil map [asset_id => nama_akun_aset_20x] dalam 1 query JOIN untuk semua aset kandidat.
//      */
//     private function loadAssetKeywordsMap(array $assetIds): array
//     {
//         if (empty($assetIds)) {
//             return [];
//         }

//         $idLookup = array_flip($assetIds);
//         $rows     = DB::table('journals')
//             ->join('journal_entries', 'journals.id', '=', 'journal_entries.journal_id')
//             ->join('accounts', 'journal_entries.account_code', '=', 'accounts.code')
//             ->where('journals.reference_no', 'LIKE', 'AST-%')
//             ->where('journal_entries.account_code', 'LIKE', '20%')
//             ->get(['journals.reference_no', 'accounts.name']);

//         $map = [];
//         foreach ($rows as $row) {
//             $parts = explode('-', (string) $row->reference_no);
//             $id    = (int) end($parts);
//             if ($id > 0 && isset($idLookup[$id])) {
//                 $map[$id] = (string) $row->name;
//             }
//         }

//         return $map;
//     }

//     private function matchDepreciationAccounts(string $assetKeyword, Collection $accumCandidates, Collection $expCandidates): array
//     {
//         $keywordLower = mb_strtolower(trim($assetKeyword));

//         $accumAcc = ($keywordLower !== ''
//             ? $accumCandidates->first(fn($a) => str_contains(mb_strtolower($a->name), $keywordLower))
//             : null) ?? $accumCandidates->first();

//         $deprExpAcc = ($keywordLower !== ''
//             ? $expCandidates->first(fn($a) => str_contains(mb_strtolower($a->name), $keywordLower))
//             : null) ?? $expCandidates->first();

//         return [$deprExpAcc, $accumAcc];
//     }

//     private function formatAsset(FixedAsset $ast, bool $depreciatedThisMonth = false): array
//     {
//         $purchasePrice = (float) $ast->purchase_price;
//         $accumDepr     = (float) ($ast->accum_depreciation ?? 0);

//         return [
//             'id'                     => (int) $ast->id,
//             'name'                   => $ast->name,
//             'purchase_date'          => $ast->purchase_date,
//             'purchase_price'         => $purchasePrice,
//             'useful_life'            => (int) $ast->useful_life,
//             'accum_depreciation'     => $accumDepr,
//             'book_value'             => max(0, $purchasePrice - $accumDepr),
//             'status'                 => $ast->status,
//             'depreciated_this_month' => $depreciatedThisMonth,
//         ];
//     }

//     // GET /api/web/fixed-assets?status=...&search=...&page=1
//     public function index(Request $request): JsonResponse
//     {
//         $status    = trim((string) $request->query('status', ''));
//         $search    = trim((string) $request->query('search', ''));
//         $page      = max(1, (int) $request->query('page', 1));
//         $currentYm = Carbon::now()->format('Y-m');

//         $key = $this->cacheKey('index_' . md5("{$currentYm}|{$page}|{$status}|" . strtolower($search)));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $cached = Cache::remember($key, now()->addSeconds(60), function () use ($status, $search, $page, $currentYm) {
//             $query = FixedAsset::select([
//                 'id',
//                 'name',
//                 'purchase_date',
//                 'purchase_price',
//                 'useful_life',
//                 'accum_depreciation',
//                 'status',
//             ])
//                 ->orderByDesc('purchase_date')
//                 ->orderByDesc('id');

//             if ($status !== '') {
//                 $query->where('status', $status);
//             }

//             if ($search !== '') {
//                 $query->where('name', 'like', '%' . $search . '%');
//             }

//             $paginated      = $query->paginate(15, ['*'], 'page', $page);
//             $depMap         = $this->getDepreciatedAssetMapForMonth($currentYm);
//             $nextMonthStart = Carbon::createFromFormat('Y-m', $currentYm)->startOfMonth()->addMonth()->toDateString();

//             $activeIdsEligible = FixedAsset::where('status', 'Aktif')
//                 ->where('purchase_date', '<', $nextMonthStart)
//                 ->pluck('id');

//             $pendingCount = $activeIdsEligible->filter(fn($id) => !isset($depMap[(int) $id]))->count();

//             $accounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '10%')
//                         ->orWhere('code', 'LIKE', '11%')
//                         ->orWhere('code', 'LIKE', '20%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $banks = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
//                 ->values();

//             $assetAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '20'))
//                 ->values();

//             return [
//                 'assets'                     => collect($paginated->items())
//                     ->map(fn($a) => $this->formatAsset($a, isset($depMap[(int) $a->id])))
//                     ->values(),
//                 'current_month'              => $currentYm,
//                 'pending_depreciation_count' => $pendingCount,
//                 'pagination'                 => [
//                     'current_page' => $paginated->currentPage(),
//                     'last_page'    => $paginated->lastPage(),
//                     'per_page'     => $paginated->perPage(),
//                     'total'        => $paginated->total(),
//                     'from'         => $paginated->firstItem(),
//                     'to'           => $paginated->lastItem(),
//                 ],
//                 'banks'                      => $banks,
//                 'assetAccounts'              => $assetAccounts,
//             ];
//         });

//         $cached['permissions'] = [
//             'can_create' => CompanySetting::canAction('C', 'Aset Tetap'),
//             'can_update' => CompanySetting::canAction('U', 'Aset Tetap'),
//         ];

//         return response()->json([
//             'status' => 'success',
//             'data'   => $cached,
//         ]);
//     }

//     // POST /api/web/fixed-assets
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Aset Tetap')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah aset tetap.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'name'            => 'required|string|max:100',
//             'purchase_date'   => 'required|date',
//             'purchase_price'  => 'required|numeric|min:1',
//             'useful_life'     => 'required|integer|min:1',
//             'payment_account' => 'required|exists:accounts,code',
//             'asset_account'   => 'required|exists:accounts,code',
//         ]);

//         DB::beginTransaction();
//         try {
//             $asset = FixedAsset::create([
//                 'name'               => $validated['name'],
//                 'purchase_date'      => $validated['purchase_date'],
//                 'purchase_price'     => $validated['purchase_price'],
//                 'useful_life'        => $validated['useful_life'],
//                 'accum_depreciation' => 0,
//                 'status'             => 'Aktif',
//             ]);

//             $journalCode = 'AST-' . Carbon::now()->format('Ymd') . '-' . $asset->id;

//             $journal = Journal::create([
//                 'date'         => $validated['purchase_date'],
//                 'description'  => 'Pembelian Aset Tetap: ' . $validated['name'] . ' (' . $journalCode . ')',
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $validated['asset_account'],
//                     'debit'        => $validated['purchase_price'],
//                     'credit'       => 0,
//                 ],
//                 [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $validated['payment_account'],
//                     'debit'        => 0,
//                     'credit'       => $validated['purchase_price'],
//                 ],
//             ]);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Aset berhasil didaftarkan dan dibayar!',
//                 'data'    => $this->formatAsset($asset, false),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan aset: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/fixed-assets/{id}/depreciate
//     public function depreciate(int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Aset Tetap')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menyusutkan aset.',
//             ], 403);
//         }

//         $currentYm = Carbon::now()->format('Y-m');
//         $ymCompact = Carbon::now()->format('Ym');

//         DB::beginTransaction();
//         try {
//             $asset = FixedAsset::lockForUpdate()->findOrFail($id);

//             if ($asset->status !== 'Aktif') {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Aset sudah lunas disusutkan atau tidak aktif.',
//                 ], 422);
//             }

//             // Proteksi Anti-Dobel untuk bulan berjalan
//             $depMap = $this->getDepreciatedAssetMapForMonth($currentYm);
//             if (isset($depMap[(int) $asset->id])) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Aset \"{$asset->name}\" sudah disusutkan pada periode {$currentYm} (proteksi anti-dobel).",
//                 ], 422);
//             }

//             $usefulLife = max(1, (int) $asset->useful_life);
//             $deprAmount = (float) $asset->purchase_price / $usefulLife;

//             if (((float) $asset->accum_depreciation + $deprAmount) >= (float) $asset->purchase_price) {
//                 $deprAmount    = (float) $asset->purchase_price - (float) $asset->accum_depreciation;
//                 $asset->status = 'Lunas Disusutkan';
//             }

//             $asset->accum_depreciation = (float) $asset->accum_depreciation + $deprAmount;
//             $asset->save();

//             $keywordsMap  = $this->loadAssetKeywordsMap([(int) $asset->id]);
//             $deprAccounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '21%')->orWhere('code', 'LIKE', '77%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $accumCandidates = $deprAccounts->filter(fn($a) => str_starts_with($a->code, '21'));
//             $expCandidates   = $deprAccounts->filter(fn($a) => str_starts_with($a->code, '77'));

//             [$deprExpAcc, $accumAcc] = $this->matchDepreciationAccounts(
//                 $keywordsMap[(int) $asset->id] ?? '',
//                 $accumCandidates,
//                 $expCandidates
//             );

//             if (!$deprExpAcc || !$accumAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun Beban Penyusutan (77x) atau Akumulasi (21x) tidak cocok atau belum ada di sistem!',
//                 ], 422);
//             }

//             $journalCode = "DPR-{$ymCompact}-{$asset->id}";

//             $journal = Journal::create([
//                 'date'         => Carbon::now()->toDateString(),
//                 'description'  => "Penyusutan 1 Bln ({$currentYm}): {$asset->name} ({$journalCode})",
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::insert([
//                 [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $deprExpAcc->code,
//                     'debit'        => $deprAmount,
//                     'credit'       => 0,
//                 ],
//                 [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $accumAcc->code,
//                     'debit'        => 0,
//                     'credit'       => $deprAmount,
//                 ],
//             ]);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Penyusutan 1 bulan ({$currentYm}) berhasil diproses otomatis ke akun {$accumAcc->name} ({$accumAcc->code})!",
//                 'data'    => $this->formatAsset($asset->fresh(), true),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses penyusutan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // POST /api/web/fixed-assets/depreciate-all
//     public function depreciateAll(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Aset Tetap')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menyusutkan aset.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
//         ]);

//         $targetMonth    = $validated['month'] ?? Carbon::now()->format('Y-m');
//         $monthDt        = Carbon::createFromFormat('Y-m', $targetMonth)->startOfMonth();
//         $nextMonthStart = $monthDt->copy()->addMonth()->toDateString();
//         $ymCompact      = $monthDt->format('Ym');
//         $journalDate    = $targetMonth === Carbon::now()->format('Y-m')
//             ? Carbon::now()->toDateString()
//             : $monthDt->copy()->endOfMonth()->toDateString();

//         DB::beginTransaction();
//         try {
//             $activeAssets = FixedAsset::where('status', 'Aktif')
//                 ->where('purchase_date', '<', $nextMonthStart)
//                 ->lockForUpdate()
//                 ->orderBy('id', 'asc')
//                 ->get();

//             if ($activeAssets->isEmpty()) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Tidak ada aset aktif yang dapat disusutkan untuk periode {$targetMonth}.",
//                 ], 422);
//             }

//             $alreadyDepreciatedMap = $this->getDepreciatedAssetMapForMonth($targetMonth);

//             $deprAccounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '21%')->orWhere('code', 'LIKE', '77%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $accumCandidates = $deprAccounts->filter(fn($a) => str_starts_with($a->code, '21'));
//             $expCandidates   = $deprAccounts->filter(fn($a) => str_starts_with($a->code, '77'));

//             if ($accumCandidates->isEmpty() || $expCandidates->isEmpty()) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun Beban Penyusutan (77x) atau Akumulasi (21x) belum tersedia di CoA!',
//                 ], 422);
//             }

//             $candidateIds = $activeAssets
//                 ->filter(fn($a) => !isset($alreadyDepreciatedMap[(int) $a->id]))
//                 ->pluck('id')
//                 ->map(fn($id) => (int) $id)
//                 ->values()
//                 ->all();

//             $keywordsMap    = $this->loadAssetKeywordsMap($candidateIds);
//             $processedCount = 0;
//             $skippedCount   = 0;
//             $totalAmount    = 0.0;
//             $entriesToSave  = [];

//             foreach ($activeAssets as $asset) {
//                 $assetId = (int) $asset->id;
//                 if (isset($alreadyDepreciatedMap[$assetId])) {
//                     $skippedCount++;
//                     continue;
//                 }

//                 $usefulLife = max(1, (int) $asset->useful_life);
//                 $deprAmount = (float) $asset->purchase_price / $usefulLife;

//                 if (((float) $asset->accum_depreciation + $deprAmount) >= (float) $asset->purchase_price) {
//                     $deprAmount    = (float) $asset->purchase_price - (float) $asset->accum_depreciation;
//                     $asset->status = 'Lunas Disusutkan';
//                 }

//                 if ($deprAmount <= 0) {
//                     $skippedCount++;
//                     continue;
//                 }

//                 $asset->accum_depreciation = (float) $asset->accum_depreciation + $deprAmount;
//                 $asset->save();

//                 [$deprExpAcc, $accumAcc] = $this->matchDepreciationAccounts(
//                     $keywordsMap[$assetId] ?? '',
//                     $accumCandidates,
//                     $expCandidates
//                 );

//                 $journalCode = "DPR-{$ymCompact}-{$assetId}";

//                 $journal = Journal::create([
//                     'date'         => $journalDate,
//                     'description'  => "Penyusutan Bulanan ({$targetMonth}): {$asset->name} ({$journalCode})",
//                     'reference_no' => $journalCode,
//                 ]);

//                 $entriesToSave[] = [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $deprExpAcc->code,
//                     'debit'        => $deprAmount,
//                     'credit'       => 0,
//                 ];
//                 $entriesToSave[] = [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $accumAcc->code,
//                     'debit'        => 0,
//                     'credit'       => $deprAmount,
//                 ];

//                 $processedCount++;
//                 $totalAmount += $deprAmount;
//             }

//             if ($processedCount === 0) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Semua aset aktif sudah disusutkan untuk periode {$targetMonth} (proteksi anti-dobel aktif).",
//                 ], 422);
//             }

//             JournalEntry::insert($entriesToSave);

//             DB::commit();
//             $this->clearRelatedCaches();

//             $formattedTotal = 'Rp ' . number_format(round($totalAmount), 0, ',', '.');
//             $skipNote       = $skippedCount > 0 ? " ({$skippedCount} aset dilewati karena sudah disusutkan bulan ini)" : '';

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Penyusutan massal periode {$targetMonth} selesai: {$processedCount} aset diproses senilai {$formattedTotal}{$skipNote}.",
//                 'data'    => [
//                     'month'           => $targetMonth,
//                     'processed_count' => $processedCount,
//                     'skipped_count'   => $skippedCount,
//                     'total_amount'    => $totalAmount,
//                 ],
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses penyusutan massal: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/fixed-assets/export?type=internal|pajak&format=csv|json&status=...&search=...
//     public function export(Request $request)
//     {
//         $type   = $request->query('type', 'internal');
//         $format = $request->query('format', 'json');
//         $status = trim((string) $request->query('status', ''));
//         $search = trim((string) $request->query('search', ''));

//         $query = FixedAsset::select([
//             'id',
//             'name',
//             'purchase_date',
//             'purchase_price',
//             'useful_life',
//             'accum_depreciation',
//             'status',
//         ])
//             ->orderByDesc('purchase_date')
//             ->orderByDesc('id');

//         if ($status !== '') {
//             $query->where('status', $status);
//         }
//         if ($search !== '') {
//             $query->where('name', 'like', '%' . $search . '%');
//         }
//         $assets = $query->get();

//         $reportName = $type === 'pajak'
//             ? 'DAFTAR ASET TETAP & PENYUSUTAN (PAJAK)'
//             : 'DAFTAR ASET TETAP & PENYUSUTAN (INTERNAL)';
//         if ($status !== '') {
//             $reportName .= ' - ' . strtoupper($status);
//         }

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=AsetTetap_{$type}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($assets, $reportName) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="7" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="7" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="7"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;"><tr>';
//                 echo '<th style="padding:8px; text-align:center; width:50px;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center; width:250px;">Nama Aset / Inventaris</th>';
//                 echo '<th style="padding:8px; text-align:center; width:120px;">Tgl Beli</th>';
//                 echo '<th style="padding:8px; text-align:center; width:100px;">Umur (Bln)</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">Harga Beli Awal</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">Akumulasi Susut</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">Nilai Buku (Sisa)</th>';
//                 echo '</tr></thead><tbody>';

//                 $no         = 1;
//                 $totalBeli  = 0;
//                 $totalSusut = 0;
//                 $totalBuku  = 0;

//                 foreach ($assets as $ast) {
//                     $bookValue   = $ast->purchase_price - $ast->accum_depreciation;
//                     $totalBeli  += $ast->purchase_price;
//                     $totalSusut += $ast->accum_depreciation;
//                     $totalBuku  += $bookValue;

//                     echo '<tr>';
//                     echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold;">' . e($ast->name) . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . Carbon::parse($ast->purchase_date)->format('d/m/Y') . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . e($ast->useful_life) . '</td>';
//                     echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($ast->purchase_price, 0, ',', '.') . '</td>';
//                     echo '<td style="padding:8px; text-align:right; color: #dc2626;">Rp ' . number_format($ast->accum_depreciation, 0, ',', '.') . '</td>';
//                     echo '<td style="padding:8px; text-align:right; font-weight:bold; color: #047857;">Rp ' . number_format($bookValue, 0, ',', '.') . '</td>';
//                     echo '</tr>';
//                 }

//                 echo '<tr style="background-color: #f8fafc; font-weight: bold;">';
//                 echo '<td colspan="4" style="padding:8px; text-align:right;">TOTAL KESELURUHAN</td>';
//                 echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($totalBeli, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:right; color: #dc2626;">Rp ' . number_format($totalSusut, 0, ',', '.') . '</td>';
//                 echo '<td style="padding:8px; text-align:right; color: #047857;">Rp ' . number_format($totalBuku, 0, ',', '.') . '</td>';
//                 echo '</tr>';

//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         $formatted = $assets->map(fn($a) => $this->formatAsset($a))->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'assets'     => $formatted,
//                 'totals'     => [
//                     'purchase_price'     => (float) $formatted->sum('purchase_price'),
//                     'accum_depreciation' => (float) $formatted->sum('accum_depreciation'),
//                     'book_value'         => (float) $formatted->sum('book_value'),
//                 ],
//             ],
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\FixedAsset;
use App\Models\Journal;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FixedAssetController extends Controller
{
    private const MODULE_NAME   = 'Aset Tetap';
    private const CACHE_VER_KEY = 'api_web_fixed_assets_ver';

    private function cacheKey(string $suffix): string
    {
        $ver = Cache::get(self::CACHE_VER_KEY, 1);
        return "api_web_fixed_assets_v{$ver}_{$suffix}";
    }

    private function clearRelatedCaches(): void
    {
        Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
        Cache::put('api_web_journals_ver', (int) Cache::get('api_web_journals_ver', 1) + 1, now()->addDays(7));
        if (Cache::has('api_web_accounts_ver')) {
            Cache::put('api_web_accounts_ver', (int) Cache::get('api_web_accounts_ver', 1) + 1, now()->addDays(7));
        }
        Cache::forget('api_web_accounts_coa_v1');
        Cache::forget('api_web_dashboard_v2');
    }

    private function nonHeaderAccountRule()
    {
        return Rule::exists('accounts', 'code')->where('is_header', false);
    }

    /**
     * Kembalikan map [asset_id => true] untuk aset yang sudah disusutkan pada bulan YYYY-MM.
     * Bekerja langsung di tabel journals (reference_no = DPR-...-{asset_id} / DEPR-...-{asset_id})
     * tanpa perlu migrasi baru.
     */
    private function getDepreciatedAssetMapForMonth(string $yearMonth): array
    {
        $startOfMonth   = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth()->toDateString();
        $nextMonthStart = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth()->addMonth()->toDateString();

        $refs = DB::table('journals')
            ->where(function ($q) {
                $q->where('reference_no', 'LIKE', 'DPR-%')
                    ->orWhere('reference_no', 'LIKE', 'DEPR-%');
            })
            ->where('date', '>=', $startOfMonth)
            ->where('date', '<', $nextMonthStart)
            ->pluck('reference_no');

        $map = [];
        foreach ($refs as $ref) {
            $parts   = explode('-', (string) $ref);
            $assetId = (int) end($parts);
            if ($assetId > 0) {
                $map[$assetId] = true;
            }
        }

        return $map;
    }

    /**
     * Ambil map [asset_id => ['code' => kode_akun_20x, 'name' => nama_akun_20x]]
     * dalam 1 query JOIN untuk semua aset kandidat.
     */
    private function loadAssetAccountMap(array $assetIds): array
    {
        if (empty($assetIds)) {
            return [];
        }

        $idLookup = array_flip($assetIds);
        $rows     = DB::table('journals')
            ->join('journal_entries', 'journals.id', '=', 'journal_entries.journal_id')
            ->join('accounts', 'journal_entries.account_code', '=', 'accounts.code')
            ->where('journals.reference_no', 'LIKE', 'AST-%')
            ->where('journal_entries.account_code', 'LIKE', '20%')
            ->get(['journals.reference_no', 'accounts.code', 'accounts.name']);

        $map = [];
        foreach ($rows as $row) {
            $parts = explode('-', (string) $row->reference_no);
            $id    = (int) end($parts);
            if ($id > 0 && isset($idLookup[$id])) {
                $map[$id] = [
                    'code' => (string) $row->code,
                    'name' => (string) $row->name,
                ];
            }
        }

        return $map;
    }

    /**
     * Cocokkan akun Beban Penyusutan (66x) & Akumulasi Penyusutan (21x) berdasarkan kode akun 20x,
     * dengan fallback pencocokan kata kunci nama akun.
     */
    private function matchDepreciationAccounts(
        ?array $assetAccountInfo,
        Collection $accumCandidates,
        Collection $expCandidates
    ): array {
        // Pemetaan langsung sesuai tabel accounts: 20x => [beban 66x, akumulasi 21x]
        $directMap = [
            '202' => ['661', '211'], // Bangunan -> Biaya Peny. Gudang & Akum. Peny. Bangunan
            '203' => ['663', '213'], // Kendaraan -> Biaya Peny. Kendaraan & Akum. Peny. Kendaraan
            '204' => ['665', '212'], // Inventaris Kantor -> Biaya Peny. Inv. Kantor & Akum. Peny. Inv. Kantor
            '205' => ['664', '214'], // Sarana & Instalasi -> Biaya Peny. Sarana & Inst. & Akum. Peny. Sarana & Inst.
            '206' => ['665', '212'], // Peralatan -> fallback ke Inventaris Kantor
        ];

        $assetCode = trim((string) ($assetAccountInfo['code'] ?? ''));
        if ($assetCode !== '' && isset($directMap[$assetCode])) {
            [$expCode, $accumCode] = $directMap[$assetCode];
            $deprExpAcc = $expCandidates->firstWhere('code', $expCode);
            $accumAcc   = $accumCandidates->firstWhere('code', $accumCode);
            if ($deprExpAcc && $accumAcc) {
                return [$deprExpAcc, $accumAcc];
            }
        }

        $keywordLower = mb_strtolower(trim((string) ($assetAccountInfo['name'] ?? '')));
        $firstToken   = $keywordLower !== '' ? strtok($keywordLower, ' /&') : '';

        $accumAcc = ($firstToken !== ''
            ? $accumCandidates->first(fn($a) => str_contains(mb_strtolower($a->name), $firstToken))
            : null) ?? $accumCandidates->first();

        $deprExpAcc = ($firstToken !== ''
            ? $expCandidates->first(fn($a) => str_contains(mb_strtolower($a->name), $firstToken))
            : null) ?? $expCandidates->first();

        return [$deprExpAcc, $accumAcc];
    }

    private function formatAsset(FixedAsset $ast, bool $depreciatedThisMonth = false): array
    {
        $purchasePrice = (float) $ast->purchase_price;
        $accumDepr     = (float) ($ast->accum_depreciation ?? 0);

        return [
            'id'                     => (int) $ast->id,
            'name'                   => $ast->name,
            'purchase_date'          => $ast->purchase_date,
            'purchase_price'         => $purchasePrice,
            'useful_life'            => (int) $ast->useful_life,
            'accum_depreciation'     => $accumDepr,
            'book_value'             => max(0, round($purchasePrice - $accumDepr, 2)),
            'status'                 => $ast->status,
            'depreciated_this_month' => $depreciatedThisMonth,
        ];
    }

    // GET /api/web/fixed-assets?status=...&search=...&page=1
    public function index(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('R', self::MODULE_NAME)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin melihat data Aset Tetap.',
            ], 403);
        }

        $status    = trim((string) $request->query('status', ''));
        $search    = trim((string) $request->query('search', ''));
        $page      = max(1, (int) $request->query('page', 1));
        $currentYm = Carbon::now()->format('Y-m');

        $key = $this->cacheKey('index_v2_' . md5("{$currentYm}|{$page}|{$status}|" . strtolower($search)));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $cached = Cache::remember($key, now()->addSeconds(60), function () use ($status, $search, $page, $currentYm) {
            $query = FixedAsset::select([
                'id',
                'name',
                'purchase_date',
                'purchase_price',
                'useful_life',
                'accum_depreciation',
                'status',
            ])
                ->orderByDesc('purchase_date')
                ->orderByDesc('id');

            if ($status !== '') {
                $query->where('status', $status);
            }

            if ($search !== '') {
                $query->where('name', 'like', '%' . $search . '%');
            }

            $paginated      = $query->paginate(15, ['*'], 'page', $page);
            $depMap         = $this->getDepreciatedAssetMapForMonth($currentYm);
            $nextMonthStart = Carbon::createFromFormat('Y-m', $currentYm)->startOfMonth()->addMonth()->toDateString();

            $activeIdsEligible = FixedAsset::where('status', 'Aktif')
                ->where('purchase_date', '<', $nextMonthStart)
                ->pluck('id');

            $pendingCount = $activeIdsEligible->filter(fn($id) => !isset($depMap[(int) $id]))->count();

            $accounts = Account::where('is_header', false)
                ->where(function ($q) {
                    $q->where('code', 'LIKE', '10%')
                        ->orWhere('code', 'LIKE', '11%')
                        ->orWhere('code', 'LIKE', '20%');
                })
                ->orderBy('code', 'asc')
                ->get(['code', 'name']);

            $banks = $accounts
                ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
                ->values();

            $assetAccounts = $accounts
                ->filter(fn($a) => str_starts_with($a->code, '20'))
                ->values();

            return [
                'assets'                     => collect($paginated->items())
                    ->map(fn($a) => $this->formatAsset($a, isset($depMap[(int) $a->id])))
                    ->values(),
                'current_month'              => $currentYm,
                'pending_depreciation_count' => $pendingCount,
                'pagination'                 => [
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'per_page'     => $paginated->perPage(),
                    'total'        => $paginated->total(),
                    'from'         => $paginated->firstItem(),
                    'to'           => $paginated->lastItem(),
                ],
                'banks'                      => $banks,
                'assetAccounts'              => $assetAccounts,
            ];
        });

        $cached['permissions'] = [
            'can_create' => CompanySetting::canAction('C', self::MODULE_NAME),
            'can_update' => CompanySetting::canAction('U', self::MODULE_NAME),
        ];

        return response()->json([
            'status' => 'success',
            'data'   => $cached,
        ]);
    }

    // POST /api/web/fixed-assets
    public function store(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', self::MODULE_NAME)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin menambah aset tetap.',
            ], 403);
        }

        $validated = $request->validate([
            'name'            => 'required|string|max:100',
            'purchase_date'   => 'required|date',
            'purchase_price'  => 'required|numeric|min:1',
            'useful_life'     => 'required|integer|min:1',
            'payment_account' => ['required', $this->nonHeaderAccountRule()],
            'asset_account'   => ['required', $this->nonHeaderAccountRule()],
        ]);

        $purchasePrice = round((float) $validated['purchase_price'], 2);

        DB::beginTransaction();
        try {
            $asset = FixedAsset::create([
                'name'               => trim($validated['name']),
                'purchase_date'      => $validated['purchase_date'],
                'purchase_price'     => $purchasePrice,
                'useful_life'        => (int) $validated['useful_life'],
                'accum_depreciation' => 0,
                'status'             => 'Aktif',
            ]);

            $journalCode = 'AST-' . Carbon::now()->format('Ymd') . '-' . $asset->id;

            $journal = Journal::create([
                'date'         => $validated['purchase_date'],
                'description'  => 'Pembelian Aset Tetap: ' . $asset->name . ' (' . $journalCode . ')',
                'reference_no' => $journalCode,
            ]);

            JournalEntry::insert([
                [
                    'journal_id'   => $journal->id,
                    'account_code' => $validated['asset_account'],
                    'debit'        => $purchasePrice,
                    'credit'       => 0,
                ],
                [
                    'journal_id'   => $journal->id,
                    'account_code' => $validated['payment_account'],
                    'debit'        => 0,
                    'credit'       => $purchasePrice,
                ],
            ]);

            AuditLog::record(
                'TAMBAH',
                self::MODULE_NAME,
                "Mendaftarkan aset tetap baru: {$asset->name} (Rp " . number_format($purchasePrice, 0, ',', '.') . ", Akun: {$validated['asset_account']}, Ref: {$journalCode})",
                'fixed_assets',
                null,
                $asset->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Aset berhasil didaftarkan dan dibayar!',
                'data'    => $this->formatAsset($asset, false),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan aset: ' . $e->getMessage(),
            ], 500);
        }
    }

    // POST /api/web/fixed-assets/{id}/depreciate
    public function depreciate(int $id): JsonResponse
    {
        if (!CompanySetting::canAction('U', self::MODULE_NAME)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin menyusutkan aset.',
            ], 403);
        }

        $currentYm = Carbon::now()->format('Y-m');
        $ymCompact = Carbon::now()->format('Ym');

        DB::beginTransaction();
        try {
            $asset = FixedAsset::lockForUpdate()->findOrFail($id);

            if ($asset->status !== 'Aktif') {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Aset sudah lunas disusutkan atau tidak aktif.',
                ], 422);
            }

            // Proteksi Anti-Dobel untuk bulan berjalan
            $depMap = $this->getDepreciatedAssetMapForMonth($currentYm);
            if (isset($depMap[(int) $asset->id])) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "Aset \"{$asset->name}\" sudah disusutkan pada periode {$currentYm} (proteksi anti-dobel).",
                ], 422);
            }

            $assetAccMap  = $this->loadAssetAccountMap([(int) $asset->id]);
            $deprAccounts = Account::where('is_header', false)
                ->where(function ($q) {
                    $q->where('code', 'LIKE', '21%')->orWhere('code', 'LIKE', '66%');
                })
                ->orderBy('code', 'asc')
                ->get(['code', 'name']);

            $accumCandidates = $deprAccounts->filter(fn($a) => str_starts_with($a->code, '21'));
            $expCandidates   = $deprAccounts->filter(fn($a) => str_starts_with($a->code, '66'));

            [$deprExpAcc, $accumAcc] = $this->matchDepreciationAccounts(
                $assetAccMap[(int) $asset->id] ?? null,
                $accumCandidates,
                $expCandidates
            );

            if (!$deprExpAcc || !$accumAcc) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Konfigurasi Akun Beban Penyusutan (66x) atau Akumulasi Penyusutan (21x) tidak cocok atau belum ada di CoA!',
                ], 422);
            }

            $oldData       = $asset->toArray();
            $usefulLife    = max(1, (int) $asset->useful_life);
            $purchasePrice = (float) $asset->purchase_price;
            $currentAccum  = (float) $asset->accum_depreciation;
            $deprAmount    = round($purchasePrice / $usefulLife, 2);

            if (round($currentAccum + $deprAmount, 2) >= round($purchasePrice, 2)) {
                $deprAmount    = round($purchasePrice - $currentAccum, 2);
                $asset->status = 'Lunas Disusutkan';
            }

            if ($deprAmount <= 0) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Nilai buku aset sudah habis disusutkan.',
                ], 422);
            }

            $asset->accum_depreciation = round($currentAccum + $deprAmount, 2);
            $asset->save();

            $journalCode = "DPR-{$ymCompact}-{$asset->id}";

            $journal = Journal::create([
                'date'         => Carbon::now()->toDateString(),
                'description'  => "Penyusutan 1 Bln ({$currentYm}): {$asset->name} ({$journalCode})",
                'reference_no' => $journalCode,
            ]);

            JournalEntry::insert([
                [
                    'journal_id'   => $journal->id,
                    'account_code' => $deprExpAcc->code,
                    'debit'        => $deprAmount,
                    'credit'       => 0,
                ],
                [
                    'journal_id'   => $journal->id,
                    'account_code' => $accumAcc->code,
                    'debit'        => 0,
                    'credit'       => $deprAmount,
                ],
            ]);

            AuditLog::record(
                'UBAH',
                self::MODULE_NAME,
                "Menyusutkan aset \"{$asset->name}\" periode {$currentYm} sebesar Rp " . number_format($deprAmount, 0, ',', '.') . " (D: {$deprExpAcc->code}, K: {$accumAcc->code}, Ref: {$journalCode})",
                'fixed_assets',
                $oldData,
                $asset->fresh()->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Penyusutan 1 bulan ({$currentYm}) berhasil diproses otomatis ke akun {$deprExpAcc->name} ({$deprExpAcc->code}) & {$accumAcc->name} ({$accumAcc->code})!",
                'data'    => $this->formatAsset($asset->fresh(), true),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memproses penyusutan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // POST /api/web/fixed-assets/depreciate-all
    public function depreciateAll(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('U', self::MODULE_NAME)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin menyusutkan aset.',
            ], 403);
        }

        $validated = $request->validate([
            'month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $targetMonth    = $validated['month'] ?? Carbon::now()->format('Y-m');
        $monthDt        = Carbon::createFromFormat('Y-m', $targetMonth)->startOfMonth();
        $nextMonthStart = $monthDt->copy()->addMonth()->toDateString();
        $ymCompact      = $monthDt->format('Ym');
        $journalDate    = $targetMonth === Carbon::now()->format('Y-m')
            ? Carbon::now()->toDateString()
            : $monthDt->copy()->endOfMonth()->toDateString();

        DB::beginTransaction();
        try {
            $activeAssets = FixedAsset::where('status', 'Aktif')
                ->where('purchase_date', '<', $nextMonthStart)
                ->lockForUpdate()
                ->orderBy('id', 'asc')
                ->get();

            if ($activeAssets->isEmpty()) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "Tidak ada aset aktif yang dapat disusutkan untuk periode {$targetMonth}.",
                ], 422);
            }

            $alreadyDepreciatedMap = $this->getDepreciatedAssetMapForMonth($targetMonth);

            $deprAccounts = Account::where('is_header', false)
                ->where(function ($q) {
                    $q->where('code', 'LIKE', '21%')->orWhere('code', 'LIKE', '66%');
                })
                ->orderBy('code', 'asc')
                ->get(['code', 'name']);

            $accumCandidates = $deprAccounts->filter(fn($a) => str_starts_with($a->code, '21'));
            $expCandidates   = $deprAccounts->filter(fn($a) => str_starts_with($a->code, '66'));

            if ($accumCandidates->isEmpty() || $expCandidates->isEmpty()) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Konfigurasi Akun Beban Penyusutan (66x) atau Akumulasi Penyusutan (21x) belum tersedia di CoA!',
                ], 422);
            }

            $candidateIds = $activeAssets
                ->filter(fn($a) => !isset($alreadyDepreciatedMap[(int) $a->id]))
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->values()
                ->all();

            $assetAccMap    = $this->loadAssetAccountMap($candidateIds);
            $processedCount = 0;
            $skippedCount   = 0;
            $totalAmount    = 0.0;
            $entriesToSave  = [];

            foreach ($activeAssets as $asset) {
                $assetId = (int) $asset->id;
                if (isset($alreadyDepreciatedMap[$assetId])) {
                    $skippedCount++;
                    continue;
                }

                $usefulLife    = max(1, (int) $asset->useful_life);
                $purchasePrice = (float) $asset->purchase_price;
                $currentAccum  = (float) $asset->accum_depreciation;
                $deprAmount    = round($purchasePrice / $usefulLife, 2);

                if (round($currentAccum + $deprAmount, 2) >= round($purchasePrice, 2)) {
                    $deprAmount    = round($purchasePrice - $currentAccum, 2);
                    $asset->status = 'Lunas Disusutkan';
                }

                if ($deprAmount <= 0) {
                    $skippedCount++;
                    continue;
                }

                $asset->accum_depreciation = round($currentAccum + $deprAmount, 2);
                $asset->save();

                [$deprExpAcc, $accumAcc] = $this->matchDepreciationAccounts(
                    $assetAccMap[$assetId] ?? null,
                    $accumCandidates,
                    $expCandidates
                );

                $journalCode = "DPR-{$ymCompact}-{$assetId}";

                $journal = Journal::create([
                    'date'         => $journalDate,
                    'description'  => "Penyusutan Bulanan ({$targetMonth}): {$asset->name} ({$journalCode})",
                    'reference_no' => $journalCode,
                ]);

                $entriesToSave[] = [
                    'journal_id'   => $journal->id,
                    'account_code' => $deprExpAcc->code,
                    'debit'        => $deprAmount,
                    'credit'       => 0,
                ];
                $entriesToSave[] = [
                    'journal_id'   => $journal->id,
                    'account_code' => $accumAcc->code,
                    'debit'        => 0,
                    'credit'       => $deprAmount,
                ];

                $processedCount++;
                $totalAmount = round($totalAmount + $deprAmount, 2);
            }

            if ($processedCount === 0) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "Semua aset aktif sudah disusutkan untuk periode {$targetMonth} (proteksi anti-dobel aktif).",
                ], 422);
            }

            JournalEntry::insert($entriesToSave);

            AuditLog::record(
                'UBAH',
                self::MODULE_NAME,
                "Memproses penyusutan massal periode {$targetMonth}: {$processedCount} aset senilai Rp " . number_format($totalAmount, 0, ',', '.') . ($skippedCount > 0 ? " ({$skippedCount} dilewati)" : ''),
                'fixed_assets',
                null,
                [
                    'month'           => $targetMonth,
                    'processed_count' => $processedCount,
                    'skipped_count'   => $skippedCount,
                    'total_amount'    => $totalAmount,
                ]
            );

            DB::commit();
            $this->clearRelatedCaches();

            $formattedTotal = 'Rp ' . number_format(round($totalAmount), 0, ',', '.');
            $skipNote       = $skippedCount > 0 ? " ({$skippedCount} aset dilewati karena sudah disusutkan bulan ini)" : '';

            return response()->json([
                'status'  => 'success',
                'message' => "Penyusutan massal periode {$targetMonth} selesai: {$processedCount} aset diproses senilai {$formattedTotal}{$skipNote}.",
                'data'    => [
                    'month'           => $targetMonth,
                    'processed_count' => $processedCount,
                    'skipped_count'   => $skippedCount,
                    'total_amount'    => $totalAmount,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memproses penyusutan massal: ' . $e->getMessage(),
            ], 500);
        }
    }

    // GET /api/web/fixed-assets/export?type=internal|pajak&format=csv|json&status=...&search=...
    public function export(Request $request)
    {
        if (!CompanySetting::canAction('R', self::MODULE_NAME)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin mengekspor data Aset Tetap.',
            ], 403);
        }

        $type   = $request->query('type', 'internal');
        $format = $request->query('format', 'json');
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $query = FixedAsset::select([
            'id',
            'name',
            'purchase_date',
            'purchase_price',
            'useful_life',
            'accum_depreciation',
            'status',
        ])
            ->orderByDesc('purchase_date')
            ->orderByDesc('id');

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }
        $assets = $query->get();

        $reportName = $type === 'pajak'
            ? 'DAFTAR ASET TETAP & PENYUSUTAN (PAJAK)'
            : 'DAFTAR ASET TETAP & PENYUSUTAN (INTERNAL)';
        if ($status !== '') {
            $reportName .= ' - ' . strtoupper($status);
        }

        if ($format === 'csv') {
            $headers = [
                'Content-type'        => 'application/vnd.ms-excel',
                'Content-Disposition' => "attachment; filename=AsetTetap_{$type}.xls",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($assets, $reportName) {
                echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
                echo '<table border="0" style="font-family: Arial, sans-serif;">';
                echo '<tr><th colspan="7" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
                echo '<tr><th colspan="7" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
                echo '<tr><td colspan="7"></td></tr></table>';

                echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
                echo '<thead style="background-color: #e2e8f0;"><tr>';
                echo '<th style="padding:8px; text-align:center; width:50px;">No.</th>';
                echo '<th style="padding:8px; text-align:center; width:250px;">Nama Aset / Inventaris</th>';
                echo '<th style="padding:8px; text-align:center; width:120px;">Tgl Beli</th>';
                echo '<th style="padding:8px; text-align:center; width:100px;">Umur (Bln)</th>';
                echo '<th style="padding:8px; text-align:center; width:150px;">Harga Beli Awal</th>';
                echo '<th style="padding:8px; text-align:center; width:150px;">Akumulasi Susut</th>';
                echo '<th style="padding:8px; text-align:center; width:150px;">Nilai Buku (Sisa)</th>';
                echo '</tr></thead><tbody>';

                $no         = 1;
                $totalBeli  = 0;
                $totalSusut = 0;
                $totalBuku  = 0;

                foreach ($assets as $ast) {
                    $bookValue   = max(0, (float) $ast->purchase_price - (float) $ast->accum_depreciation);
                    $totalBeli  += (float) $ast->purchase_price;
                    $totalSusut += (float) $ast->accum_depreciation;
                    $totalBuku  += $bookValue;

                    echo '<tr>';
                    echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
                    echo '<td style="padding:8px; font-weight:bold;">' . e($ast->name) . '</td>';
                    echo '<td style="padding:8px; text-align:center;">' . Carbon::parse($ast->purchase_date)->format('d/m/Y') . '</td>';
                    echo '<td style="padding:8px; text-align:center;">' . e($ast->useful_life) . '</td>';
                    echo '<td style="padding:8px; text-align:right;">Rp ' . number_format((float) $ast->purchase_price, 0, ',', '.') . '</td>';
                    echo '<td style="padding:8px; text-align:right; color: #dc2626;">Rp ' . number_format((float) $ast->accum_depreciation, 0, ',', '.') . '</td>';
                    echo '<td style="padding:8px; text-align:right; font-weight:bold; color: #047857;">Rp ' . number_format($bookValue, 0, ',', '.') . '</td>';
                    echo '</tr>';
                }

                echo '<tr style="background-color: #f8fafc; font-weight: bold;">';
                echo '<td colspan="4" style="padding:8px; text-align:right;">TOTAL KESELURUHAN</td>';
                echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($totalBeli, 0, ',', '.') . '</td>';
                echo '<td style="padding:8px; text-align:right; color: #dc2626;">Rp ' . number_format($totalSusut, 0, ',', '.') . '</td>';
                echo '<td style="padding:8px; text-align:right; color: #047857;">Rp ' . number_format($totalBuku, 0, ',', '.') . '</td>';
                echo '</tr>';

                echo '</tbody></table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        $formatted = $assets->map(fn($a) => $this->formatAsset($a))->values();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'reportName' => $reportName,
                'assets'     => $formatted,
                'totals'     => [
                    'purchase_price'     => (float) $formatted->sum('purchase_price'),
                    'accum_depreciation' => (float) $formatted->sum('accum_depreciation'),
                    'book_value'         => (float) $formatted->sum('book_value'),
                ],
            ],
        ]);
    }
}
