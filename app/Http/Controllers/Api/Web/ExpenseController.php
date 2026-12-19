<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\Contact;
// use App\Models\Expense;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\DB;

// class ExpenseController extends Controller
// {
//     // GET /api/web/expenses
//     public function index(Request $request): JsonResponse
//     {
//         $startDate = $request->query('start_date');
//         $endDate = $request->query('end_date');

//         $query = Expense::with(['contact', 'account', 'paymentAccount']);

//         if ($startDate) {
//             $query->whereDate('date', '>=', $startDate);
//         }
//         if ($endDate) {
//             $query->whereDate('date', '<=', $endDate);
//         }

//         $expenses = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->get();

//         $contacts = Contact::orderBy('name', 'asc')->get();
//         $expenseAccounts = Account::where('code', 'LIKE', '7%')->where('is_header', false)->orderBy('code', 'asc')->get();
//         $paymentAccounts = Account::where(function ($q) {
//             $q->where('code', 'LIKE', '10%')->orWhere('code', 'LIKE', '11%');
//         })->where('is_header', false)->orderBy('code', 'asc')->get();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'expenses'        => $expenses,
//                 'contacts'        => $contacts,
//                 'expenseAccounts' => $expenseAccounts,
//                 'paymentAccounts' => $paymentAccounts,
//                 'startDate'       => $startDate,
//                 'endDate'         => $endDate,
//             ],
//         ]);
//     }

//     // POST /api/web/expenses
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'payment_code' => 'required|exists:accounts,code',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         DB::beginTransaction();
//         try {
//             $ppn = (float) ($validated['ppn_amount'] ?? 0);
//             $pph = (float) ($validated['pph_amount'] ?? 0);
//             $netAmount = (float) $validated['amount'] + $ppn - $pph;

//             $expense = Expense::create([
//                 'date'         => $validated['date'],
//                 'reference_no' => $validated['reference_no'] ?? '',
//                 'contact_id'   => $validated['contact_id'] ?? null,
//                 'account_code' => $validated['account_code'],
//                 'payment_code' => $validated['payment_code'],
//                 'amount'       => $validated['amount'],
//                 'ppn_amount'   => $ppn,
//                 'pph_amount'   => $pph,
//                 'description'  => $validated['description'],
//             ]);

//             $jDesc = 'Biaya: ' . $validated['description'];
//             if (!empty($validated['reference_no'])) {
//                 $jDesc .= ' (Ref: ' . $validated['reference_no'] . ')';
//             }

//             $journalCode = 'EXP-' . Carbon::now()->format('Ymd') . '-' . $expense->id;
//             $journal = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => $jDesc,
//                 'reference_no' => $journalCode,
//             ]);

//             // Jurnal Beban (Debit)
//             JournalEntry::create([
//                 'journal_id'   => $journal->id,
//                 'account_code' => $validated['account_code'],
//                 'debit'        => $validated['amount'],
//                 'credit'       => 0,
//             ]);

//             // Jurnal PPN Masukan (Debit) jika ada
//             if ($ppn > 0) {
//                 $ppnAcc = Account::where('name', 'LIKE', '%PPN Masukan%')->first()
//                     ?? Account::where('code', $validated['account_code'])->first();
//                 JournalEntry::create([
//                     'journal_id'   => $journal->id,
//                     'account_code' => $ppnAcc->code,
//                     'debit'        => $ppn,
//                     'credit'       => 0,
//                 ]);
//             }

//             // Jurnal Hutang PPh (Kredit) jika ada
//             if ($pph > 0) {
//                 $pphAcc = Account::where('name', 'LIKE', '%PPh%')->where('code', 'LIKE', '2%')->first()
//                     ?? Account::where('code', $validated['payment_code'])->first();
//                 JournalEntry::create([
//                     'journal_id'   => $journal->id,
//                     'account_code' => $pphAcc->code,
//                     'debit'        => 0,
//                     'credit'       => $pph,
//                 ]);
//             }

//             // Jurnal Kas/Bank (Kredit Sebesar Netto)
//             JournalEntry::create([
//                 'journal_id'   => $journal->id,
//                 'account_code' => $validated['payment_code'],
//                 'debit'        => 0,
//                 'credit'       => $netAmount,
//             ]);

//             DB::commit();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Biaya dan Pajaknya berhasil dicatat beserta Jurnalnya!',
//                 'data'    => $expense->load(['contact', 'account', 'paymentAccount']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mencatat pengeluaran biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/expenses/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'payment_code' => 'required|exists:accounts,code',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         DB::beginTransaction();
//         try {
//             $expense = Expense::findOrFail($id);
//             $oldDate = Carbon::parse($expense->date)->format('Ymd');

//             $ppn = (float) ($validated['ppn_amount'] ?? 0);
//             $pph = (float) ($validated['pph_amount'] ?? 0);
//             $netAmount = (float) $validated['amount'] + $ppn - $pph;

//             $expense->update([
//                 'date'         => $validated['date'],
//                 'reference_no' => $validated['reference_no'] ?? '',
//                 'contact_id'   => $validated['contact_id'] ?? null,
//                 'account_code' => $validated['account_code'],
//                 'payment_code' => $validated['payment_code'],
//                 'amount'       => $validated['amount'],
//                 'ppn_amount'   => $ppn,
//                 'pph_amount'   => $pph,
//                 'description'  => $validated['description'],
//             ]);

//             $jDesc = 'Biaya: ' . $validated['description'];
//             if (!empty($validated['reference_no'])) {
//                 $jDesc .= ' (Ref: ' . $validated['reference_no'] . ')';
//             }

//             $journalCode = 'EXP-' . $oldDate . '-' . $expense->id;
//             $journal = Journal::where('reference_no', $journalCode)->first();

//             if ($journal) {
//                 $journal->update([
//                     'date'        => $validated['date'],
//                     'description' => $jDesc,
//                 ]);
//                 JournalEntry::where('journal_id', $journal->id)->delete();

//                 JournalEntry::create([
//                     'journal_id'   => $journal->id,
//                     'account_code' => $validated['account_code'],
//                     'debit'        => $validated['amount'],
//                     'credit'       => 0,
//                 ]);
//                 if ($ppn > 0) {
//                     $ppnAcc = Account::where('name', 'LIKE', '%PPN Masukan%')->first()
//                         ?? Account::where('code', $validated['account_code'])->first();
//                     JournalEntry::create([
//                         'journal_id'   => $journal->id,
//                         'account_code' => $ppnAcc->code,
//                         'debit'        => $ppn,
//                         'credit'       => 0,
//                     ]);
//                 }
//                 if ($pph > 0) {
//                     $pphAcc = Account::where('name', 'LIKE', '%PPh%')->where('code', 'LIKE', '2%')->first()
//                         ?? Account::where('code', $validated['payment_code'])->first();
//                     JournalEntry::create([
//                         'journal_id'   => $journal->id,
//                         'account_code' => $pphAcc->code,
//                         'debit'        => 0,
//                         'credit'       => $pph,
//                     ]);
//                 }
//                 JournalEntry::create([
//                     'journal_id'   => $journal->id,
//                     'account_code' => $validated['payment_code'],
//                     'debit'        => 0,
//                     'credit'       => $netAmount,
//                 ]);
//             }

//             DB::commit();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan jurnal akuntansinya berhasil diperbarui.',
//                 'data'    => $expense->load(['contact', 'account', 'paymentAccount']),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/expenses/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $expense = Expense::findOrFail($id);
//             $oldDate = Carbon::parse($expense->date)->format('Ymd');
//             $journalCode = 'EXP-' . $oldDate . '-' . $expense->id;

//             $journal = Journal::where('reference_no', $journalCode)->first();
//             if ($journal) {
//                 JournalEntry::where('journal_id', $journal->id)->delete();
//                 $journal->delete();
//             }

//             $expense->delete();
//             DB::commit();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan jurnal terkait berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // --- LOGIKA KBD (Anggaran Dana) ---
//     private function generateKbdNumber(): string
//     {
//         $now = Carbon::now();
//         $month = $now->month;
//         $year = $now->year;

//         $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
//         $romanMonth = $romanMonths[$month];

//         $existingKbdCount = Expense::whereYear('date', $year)
//             ->whereMonth('date', $month)
//             ->whereNotNull('kbd_no')
//             ->distinct('kbd_no')
//             ->count('kbd_no');

//         $nextSeq = $existingKbdCount + 1;
//         $seqStr = str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

//         return "{$seqStr}/KBD-BMP/{$romanMonth}/{$year}";
//     }

//     // GET /api/web/expenses/export-kbd?ids=1,2&format=csv|json&type=internal|pajak
//     public function exportKbd(Request $request)
//     {
//         $rawIds = (string) $request->query('ids', '');
//         $ids = array_filter(explode(',', $rawIds));
//         $format = $request->query('format', 'json');
//         $type = $request->query('type', 'internal');

//         $expenses = Expense::whereIn('id', $ids)->orderBy('date', 'asc')->get();
//         if ($expenses->isEmpty()) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//             ], 422);
//         }

//         $kbdNo = $expenses->first()->kbd_no;
//         if (!$kbdNo) {
//             $kbdNo = $this->generateKbdNumber();
//             Expense::whereIn('id', $ids)->update(['kbd_no' => $kbdNo]);
//             $expenses = Expense::whereIn('id', $ids)->orderBy('date', 'asc')->get();
//         }

//         $total = (float) $expenses->sum(function ($exp) {
//             return (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//         });

//         $user = $request->user() ?? Auth::user();
//         $creatorName = $user?->full_name ?? ($user?->name ?? 'Nita');
//         Carbon::setLocale('id');
//         $dateStr = Carbon::now()->translatedFormat('d F Y');
//         $reportTitle = $type === 'pajak' ? 'ANGGARAN DANA (PAJAK)' : 'ANGGARAN DANA (INTERNAL)';

//         if ($format === 'csv') {
//             $safeKbdFile = str_replace('/', '-', $kbdNo);
//             $headers = [
//                 'Content-type'        => 'text/csv',
//                 'Content-Disposition' => "attachment; filename=KBD_{$type}_{$safeKbdFile}.csv",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($expenses, $kbdNo, $total, $dateStr, $creatorName, $reportTitle) {
//                 $file = fopen('php://output', 'w');
//                 fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
//                 fputcsv($file, [$reportTitle]);
//                 fputcsv($file, ['No. ' . $kbdNo]);
//                 fputcsv($file, []);
//                 fputcsv($file, ['Keperluan :']);

//                 $i = 1;
//                 foreach ($expenses as $exp) {
//                     $netPaid = (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//                     fputcsv($file, [$i++, $exp->description, 'Rp', $netPaid]);
//                 }

//                 fputcsv($file, []);
//                 fputcsv($file, ['', 'TOTAL', 'Rp', $total]);
//                 fputcsv($file, []);

//                 fputcsv($file, ['Surabaya, ' . $dateStr]);
//                 fputcsv($file, ['Dibuat Oleh', 'Mengetahui', 'Menyetujui']);
//                 fputcsv($file, []);
//                 fputcsv($file, []);
//                 fputcsv($file, [$creatorName, 'Melisa', 'HARIJANTO']);
//                 fclose($file);
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'expenses'    => $expenses,
//                 'kbdNo'       => $kbdNo,
//                 'total'       => $total,
//                 'dateStr'     => $dateStr,
//                 'creatorName' => $creatorName,
//                 'reportTitle' => $reportTitle,
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\Contact;
// use App\Models\Expense;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class ExpenseController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_expenses_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_expenses_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::forget('api_web_dashboard_v2');
//     }

//     // GET /api/web/expenses?start_date=...&end_date=...
//     public function index(Request $request): JsonResponse
//     {
//         $startDate = (string) $request->query('start_date', '');
//         $endDate   = (string) $request->query('end_date', '');
//         $key       = $this->cacheKey('index_' . md5($startDate . '|' . $endDate));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($startDate, $endDate) {
//             $query = Expense::with([
//                 'contact:id,name',
//                 'account:code,name',
//                 'paymentAccount:code,name',
//             ]);

//             // Range scan ramah Index MySQL (aman untuk kolom DATE maupun DATETIME)
//             if ($startDate !== '') {
//                 $query->where('date', '>=', $startDate);
//             }
//             if ($endDate !== '') {
//                 $nextDay = Carbon::parse($endDate)->addDay()->toDateString();
//                 $query->where('date', '<', $nextDay);
//             }

//             $expenses = $query->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get([
//                     'id',
//                     'date',
//                     'kbd_no',
//                     'reference_no',
//                     'contact_id',
//                     'account_code',
//                     'payment_code',
//                     'amount',
//                     'ppn_amount',
//                     'pph_amount',
//                     'description',
//                 ]);

//             $contacts = Contact::orderBy('name', 'asc')->get(['id', 'name']);

//             // 1 query untuk akun beban (7%) + akun kas/bank (10% & 11%)
//             $accounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '7%')
//                         ->orWhere('code', 'LIKE', '10%')
//                         ->orWhere('code', 'LIKE', '11%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $expenseAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '7'))
//                 ->values();

//             $paymentAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
//                 ->values();

//             return [
//                 'expenses'        => $expenses,
//                 'contacts'        => $contacts,
//                 'expenseAccounts' => $expenseAccounts,
//                 'paymentAccounts' => $paymentAccounts,
//                 'startDate'       => $startDate !== '' ? $startDate : null,
//                 'endDate'         => $endDate !== '' ? $endDate : null,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // POST /api/web/expenses
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'payment_code' => 'required|exists:accounts,code',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         DB::beginTransaction();
//         try {
//             $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//             $pph       = (float) ($validated['pph_amount'] ?? 0);
//             $netAmount = (float) $validated['amount'] + $ppn -$pph;

//             $expense = Expense::create([
//                 'date'         => $validated['date'],
//                 'reference_no' => $validated['reference_no'] ?? '',
//                 'contact_id'   => $validated['contact_id'] ?? null,
//                 'account_code' => $validated['account_code'],
//                 'payment_code' => $validated['payment_code'],
//                 'amount'       => $validated['amount'],
//                 'ppn_amount'   => $ppn,
//                 'pph_amount'   => $pph,
//                 'description'  => $validated['description'],
//             ]);

//             $jDesc = 'Biaya: ' .$validated['description'];
//             if (!empty($validated['reference_no'])) {
//                 $jDesc .= ' (Ref: ' .$validated['reference_no'] . ')';
//             }

//             $journalCode = 'EXP-' . Carbon::parse($validated['date'])->format('Ymd') . '-' .$expense->id;
//             $journal     = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => $jDesc,
//                 'reference_no' => $journalCode,
//             ]);

//             $entries = [
//                 [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $validated['account_code'],
//                     'debit'        => $validated['amount'],
//                     'credit'       => 0,
//                 ],
//             ];

//             if ($ppn > 0) {
//                 $ppnAcc    = Account::where('name', 'LIKE', '%PPN Masukan%')->first(['code']);$entries[] = [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $ppnAcc ? $ppnAcc->code :$validated['account_code'],
//                     'debit'        => $ppn,
//                     'credit'       => 0,
//                 ];
//             }

//             if ($pph > 0) {
//                 $pphAcc    = Account::where('name', 'LIKE', '%PPh%')->where('code', 'LIKE', '2%')->first(['code']);$entries[] = [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $pphAcc ? $pphAcc->code :$validated['payment_code'],
//                     'debit'        => 0,
//                     'credit'       => $pph,
//                 ];
//             }

//             $entries[] = [
//                 'journal_id'   => $journal->id,
//                 'account_code' => $validated['payment_code'],
//                 'debit'        => 0,
//                 'credit'       => $netAmount,
//             ];

//             JournalEntry::insert($entries);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Biaya dan Pajaknya berhasil dicatat beserta Jurnalnya!',
//                 'data'    => $expense->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']),
//             ], 201);
//         } catch (\Exception$e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mencatat pengeluaran biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/expenses/{id}
//     public function update(Request $request, int$id): JsonResponse
//     {
//         $validated =$request->validate([
//             'date'         => 'required|date',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'payment_code' => 'required|exists:accounts,code',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         DB::beginTransaction();
//         try {
//             $expense = Expense::findOrFail($id);
//             $oldDate = Carbon::parse($expense->date)->format('Ymd');

//             $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//             $pph       = (float) ($validated['pph_amount'] ?? 0);
//             $netAmount = (float)$validated['amount'] + $ppn -$pph;

//             $expense->update([
//                 'date'         => $validated['date'],
//                 'reference_no' => $validated['reference_no'] ?? '',
//                 'contact_id'   => $validated['contact_id'] ?? null,
//                 'account_code' => $validated['account_code'],
//                 'payment_code' => $validated['payment_code'],
//                 'amount'       => $validated['amount'],
//                 'ppn_amount'   => $ppn,
//                 'pph_amount'   => $pph,
//                 'description'  => $validated['description'],
//             ]);

//             $jDesc = 'Biaya: ' .$validated['description'];
//             if (!empty($validated['reference_no'])) {
//                 $jDesc .= ' (Ref: ' .$validated['reference_no'] . ')';
//             }

//             $journal = Journal::where('reference_no', 'EXP-' . $oldDate . '-' .$expense->id)->first()
//                 ?? Journal::where('reference_no', 'LIKE', 'EXP-%-' . $expense->id)->first();

//             if ($journal) {$journal->update([
//                     'date'        => $validated['date'],
//                     'description' => $jDesc,
//                 ]);
//                 JournalEntry::where('journal_id', $journal->id)->delete();

//                 $entries = [
//                     [
//                         'journal_id'   => $journal->id,
//                         'account_code' => $validated['account_code'],
//                         'debit'        => $validated['amount'],
//                         'credit'       => 0,
//                     ],
//                 ];

//                 if ($ppn > 0) {
//                     $ppnAcc    = Account::where('name', 'LIKE', '%PPN Masukan%')->first(['code']);$entries[] = [
//                         'journal_id'   => $journal->id,
//                         'account_code' => $ppnAcc ? $ppnAcc->code :$validated['account_code'],
//                         'debit'        => $ppn,
//                         'credit'       => 0,
//                     ];
//                 }

//                 if ($pph > 0) {
//                     $pphAcc    = Account::where('name', 'LIKE', '%PPh%')->where('code', 'LIKE', '2%')->first(['code']);$entries[] = [
//                         'journal_id'   => $journal->id,
//                         'account_code' => $pphAcc ? $pphAcc->code :$validated['payment_code'],
//                         'debit'        => 0,
//                         'credit'       => $pph,
//                     ];
//                 }

//                 $entries[] = [
//                     'journal_id'   => $journal->id,
//                     'account_code' => $validated['payment_code'],
//                     'debit'        => 0,
//                     'credit'       => $netAmount,
//                 ];

//                 JournalEntry::insert($entries);
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan jurnal akuntansinya berhasil diperbarui.',
//                 'data'    => $expense->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/expenses/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $expense = Expense::findOrFail($id);
//             $oldDate = Carbon::parse($expense->date)->format('Ymd');

//             $journal = Journal::where('reference_no', 'EXP-' . $oldDate . '-' .$expense->id)->first()
//                 ?? Journal::where('reference_no', 'LIKE', 'EXP-%-' . $expense->id)->first();

//             if ($journal) {
//                 JournalEntry::where('journal_id', $journal->id)->delete();$journal->delete();
//             }

//             $expense->delete();
//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan jurnal terkait berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // --- LOGIKA KBD (Anggaran Dana) ---
//     private function generateKbdNumber(): string
//     {
//         $now            = Carbon::now();
//         $month          =$now->month;
//         $year           =$now->year;
//         $startOfMonth   =$now->copy()->startOfMonth()->toDateString();
//         $nextMonthStart =$now->copy()->addMonth()->startOfMonth()->toDateString();

//         $romanMonths = [
//             1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
//             7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
//         ];$romanMonth = $romanMonths[$month];

//         // Range scan ramah index MySQL
//         $existingKbdCount = Expense::where('date', '>=',$startOfMonth)
//             ->where('date', '<', $nextMonthStart)
//             ->whereNotNull('kbd_no')
//             ->distinct('kbd_no')
//             ->count('kbd_no');

//         $nextSeq =$existingKbdCount + 1;
//         $seqStr  = str_pad((string)$nextSeq, 3, '0', STR_PAD_LEFT);

//         return "{$seqStr}/KBD-BMP/{$romanMonth}/{$year}";
//     }

//     // GET /api/web/expenses/export-kbd?ids=1,2&format=csv|json&type=internal|pajak
//     public function exportKbd(Request $request)
//     {
//         $rawIds = (string)$request->query('ids', '');
//         $ids    = array_values(array_filter(explode(',',$rawIds), fn($v) => is_numeric($v)));
//         $format =$request->query('format', 'json');
//         $type   =$request->query('type', 'internal');

//         if (empty($ids)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//             ], 422);
//         }

//         $expenses = Expense::whereIn('id',$ids)
//             ->orderBy('date', 'asc')
//             ->get(['id', 'date', 'kbd_no', 'reference_no', 'account_code', 'payment_code', 'amount', 'ppn_amount', 'pph_amount', 'description']);

//         if ($expenses->isEmpty()) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//             ], 422);
//         }

//         $kbdNo =$expenses->first()->kbd_no;
//         if (!$kbdNo) {
//             $kbdNo =$this->generateKbdNumber();
//             Expense::whereIn('id', $ids)->update(['kbd_no' => $kbdNo]);$expenses->each(fn($e) =>$e->kbd_no = $kbdNo);$this->clearRelatedCaches();
//         }

//         $total = (float) $expenses->sum(function ($exp) {
//             return (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//         });

//         $user        =$request->user() ?? Auth::user();
//         $creatorName = $user?->full_name ?: ($user?->name ?? 'Nita');
//         Carbon::setLocale('id');
//         $dateStr     = Carbon::now()->translatedFormat('d F Y');
//         $reportTitle =$type === 'pajak' ? 'ANGGARAN DANA (PAJAK)' : 'ANGGARAN DANA (INTERNAL)';

//         if ($format === 'csv') {$safeKbdFile = str_replace('/', '-', $kbdNo);$headers     = [
//                 'Content-type'        => 'text/csv',
//                 'Content-Disposition' => "attachment; filename=KBD_{$type}_{$safeKbdFile}.csv",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($expenses, $kbdNo,$total, $dateStr,$creatorName, $reportTitle) {$file = fopen('php://output', 'w');
//                 fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
//                 fputcsv($file, [$reportTitle]);
//                 fputcsv($file, ['No. ' .$kbdNo]);
//                 fputcsv($file, []);
//                 fputcsv($file, ['Keperluan :']);

//                 $i = 1;
//                 foreach ($expenses as$exp) {
//                     $netPaid = (float)$exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//                     fputcsv($file, [$i++, $exp->description, 'Rp',$netPaid]);
//                 }

//                 fputcsv($file, []);
//                 fputcsv($file, ['', 'TOTAL', 'Rp',$total]);
//                 fputcsv($file, []);

//                 fputcsv($file, ['Surabaya, ' .$dateStr]);
//                 fputcsv($file, ['Dibuat Oleh', 'Mengetahui', 'Menyetujui']);
//                 fputcsv($file, []);
//                 fputcsv($file, []);
//                 fputcsv($file, [$creatorName, 'Melisa', 'HARIJANTO']);
//                 fclose($file);
//             };

//             return response()->stream($callback, 200,$headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'expenses'    => $expenses,
//                 'kbdNo'       => $kbdNo,
//                 'total'       => $total,
//                 'dateStr'     => $dateStr,
//                 'creatorName' => $creatorName,
//                 'reportTitle' => $reportTitle,
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\Contact;
// use App\Models\Expense;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class ExpenseController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_expenses_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_expenses_v{$ver}_{$suffix}";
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
//      * Cari akun kewajiban penampung (Hutang Biaya / Hutang Usaha) untuk jurnal akrual Tahap 1.
//      */
//     private function findPayableAccount(): ?Account
//     {
//         return Account::where('is_header', false)
//             ->where(function ($q) {
//                 $q->where('name', 'LIKE', '%Hutang Biaya%')
//                     ->orWhere('name', 'LIKE', '%Beban Yang Masih Harus Dibayar%');
//             })
//             ->orderBy('code', 'asc')
//             ->first(['code', 'name'])
//             ?? Account::where('is_header', false)
//                 ->where('code', 'LIKE', '31%')
//                 ->orderBy('code', 'asc')
//                 ->first(['code', 'name'])
//             ?? Account::where('is_header', false)
//                 ->where('code', 'LIKE', '3%')
//                 ->orderBy('code', 'asc')
//                 ->first(['code', 'name']);
//     }

//     private function buildAccrualEntries(
//         int $journalId,
//         string $expenseAccountCode,
//         float $amount,
//         float $ppn,
//         float $pph,
//         string $creditAccountCode
//     ): array {
//         $netAmount = $amount + $ppn - $pph;

//         $entries = [
//             [
//                 'journal_id'   => $journalId,
//                 'account_code' => $expenseAccountCode,
//                 'debit'        => $amount,
//                 'credit'       => 0,
//             ],
//         ];

//         if ($ppn > 0) {
//             $ppnAcc = Account::where('is_header', false)
//                 ->where('name', 'LIKE', '%PPN Masukan%')
//                 ->first(['code']);

//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $ppnAcc ? $ppnAcc->code : $expenseAccountCode,
//                 'debit'        => $ppn,
//                 'credit'       => 0,
//             ];
//         }

//         if ($pph > 0) {
//             $pphAcc = Account::where('is_header', false)
//                 ->where('name', 'LIKE', '%PPh%')
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '3%')->orWhere('code', 'LIKE', '2%');
//                 })
//                 ->first(['code']);

//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $pphAcc ? $pphAcc->code : $creditAccountCode,
//                 'debit'        => 0,
//                 'credit'       => $pph,
//             ];
//         }

//         if ($netAmount > 0) {
//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $creditAccountCode,
//                 'debit'        => 0,
//                 'credit'       => $netAmount,
//             ];
//         }

//         return $entries;
//     }

//     // GET /api/web/expenses?start_date=...&end_date=...
//     public function index(Request $request): JsonResponse
//     {
//         $startDate = (string) $request->query('start_date', '');
//         $endDate   = (string) $request->query('end_date', '');
//         $key       = $this->cacheKey('index_' . md5($startDate . '|' . $endDate));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($startDate, $endDate) {
//             $query = Expense::with([
//                 'contact:id,name',
//                 'account:code,name',
//                 'paymentAccount:code,name',
//             ]);

//             if ($startDate !== '') {
//                 $query->where('date', '>=', $startDate);
//             }
//             if ($endDate !== '') {
//                 $nextDay = Carbon::parse($endDate)->addDay()->toDateString();
//                 $query->where('date', '<', $nextDay);
//             }

//             $expenses = $query->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get([
//                     'id',
//                     'date',
//                     'kbd_no',
//                     'reference_no',
//                     'contact_id',
//                     'account_code',
//                     'payment_code',
//                     'status',
//                     'paid_at',
//                     'amount',
//                     'ppn_amount',
//                     'pph_amount',
//                     'description',
//                 ]);

//             $contacts = Contact::orderBy('name', 'asc')->get(['id', 'name']);

//             // 1 query untuk akun beban (7%) + akun kas/bank (10% & 11%)
//             $accounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '7%')
//                         ->orWhere('code', 'LIKE', '10%')
//                         ->orWhere('code', 'LIKE', '11%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $expenseAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '7'))
//                 ->values();

//             $paymentAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
//                 ->values();

//             return [
//                 'expenses'        => $expenses,
//                 'contacts'        => $contacts,
//                 'expenseAccounts' => $expenseAccounts,
//                 'paymentAccounts' => $paymentAccounts,
//                 'startDate'       => $startDate !== '' ? $startDate : null,
//                 'endDate'         => $endDate !== '' ? $endDate : null,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // TAHAP 1: POST /api/web/expenses (Catat Beban Debit -> Status Menunggu Pembayaran)
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         $amount    = (float) $validated['amount'];
//         $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//         $pph       = (float) ($validated['pph_amount'] ?? 0);
//         $netAmount = $amount + $ppn - $pph;

//         if ($netAmount < 0) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
//             ], 422);
//         }

//         $payableAcc = $this->findPayableAccount();
//         if (!$payableAcc) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akun Hutang Biaya / Hutang Usaha (31x / 3x) belum ditemukan di CoA.',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $expense = Expense::create([
//                 'date'         => $validated['date'],
//                 'reference_no' => $validated['reference_no'] ?? '',
//                 'contact_id'   => $validated['contact_id'] ?? null,
//                 'account_code' => $validated['account_code'],
//                 'payment_code' => null,
//                 'status'       => 'Belum Dibayar',
//                 'paid_at'      => null,
//                 'amount'       => $amount,
//                 'ppn_amount'   => $ppn,
//                 'pph_amount'   => $pph,
//                 'description'  => $validated['description'],
//             ]);

//             $jDesc = 'Biaya (Menunggu Pembayaran): ' . $validated['description'];
//             if (!empty($validated['reference_no'])) {
//                 $jDesc .= ' (Ref: ' . $validated['reference_no'] . ')';
//             }

//             $journalCode = 'EXP-' . Carbon::parse($validated['date'])->format('Ymd') . '-' . $expense->id;
//             $journal     = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => $jDesc,
//                 'reference_no' => $journalCode,
//             ]);

//             $entries = $this->buildAccrualEntries(
//                 $journal->id,
//                 $validated['account_code'],
//                 $amount,
//                 $ppn,
//                 $pph,
//                 $payableAcc->code
//             );

//             JournalEntry::insert($entries);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Biaya berhasil dicatat (Menunggu Pembayaran). Jurnal beban telah terbentuk.',
//                 'data'    => $expense->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mencatat pengeluaran biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // TAHAP 2: POST /api/web/expenses/{id}/pay (Pelunasan Biaya -> Jurnal Kredit Kas/Bank)
//     public function pay(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'payment_code' => 'required|exists:accounts,code',
//             'paid_at'      => 'required|date',
//         ]);

//         $payableAcc = $this->findPayableAccount();
//         if (!$payableAcc) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akun Hutang Biaya / Hutang Usaha (31x / 3x) belum ditemukan di CoA.',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $expense = Expense::lockForUpdate()->findOrFail($id);

//             if ($expense->status === 'Lunas') {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Pengeluaran biaya ini sudah berstatus Lunas.',
//                 ], 422);
//             }

//             $netAmount = (float) $expense->amount + (float) ($expense->ppn_amount ?? 0) - (float) ($expense->pph_amount ?? 0);
//             $bankAcc   = Account::where('code', $validated['payment_code'])->first(['code', 'name']);

//             $expense->update([
//                 'payment_code' => $validated['payment_code'],
//                 'status'       => 'Lunas',
//                 'paid_at'      => $validated['paid_at'],
//             ]);

//             if ($netAmount > 0) {
//                 $payDesc = 'Pembayaran Biaya: ' . $expense->description;
//                 if (!empty($expense->kbd_no)) {
//                     $payDesc .= ' (KBD: ' . $expense->kbd_no . ')';
//                 } elseif (!empty($expense->reference_no)) {
//                     $payDesc .= ' (Ref: ' . $expense->reference_no . ')';
//                 }

//                 $payJournalCode = 'PAY-EXP-' . Carbon::parse($validated['paid_at'])->format('Ymd') . '-' . $expense->id;
//                 $payJournal     = Journal::create([
//                     'date'         => $validated['paid_at'],
//                     'description'  => $payDesc,
//                     'reference_no' => $payJournalCode,
//                 ]);

//                 JournalEntry::insert([
//                     [
//                         'journal_id'   => $payJournal->id,
//                         'account_code' => $payableAcc->code,
//                         'debit'        => $netAmount,
//                         'credit'       => 0,
//                     ],
//                     [
//                         'journal_id'   => $payJournal->id,
//                         'account_code' => $validated['payment_code'],
//                         'debit'        => 0,
//                         'credit'       => $netAmount,
//                     ],
//                 ]);
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             $bankName = $bankAcc ? $bankAcc->name : $validated['payment_code'];

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Pembayaran biaya berhasil dicatat via {$bankName} (Lunas)!",
//                 'data'    => $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses pembayaran biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/expenses/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'payment_code' => 'nullable|exists:accounts,code',
//             'paid_at'      => 'nullable|date',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         $amount    = (float) $validated['amount'];
//         $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//         $pph       = (float) ($validated['pph_amount'] ?? 0);
//         $netAmount = $amount + $ppn - $pph;

//         if ($netAmount < 0) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $expense = Expense::lockForUpdate()->findOrFail($id);
//             $oldDate = Carbon::parse($expense->date)->format('Ymd');
//             $isPaid  = $expense->status === 'Lunas';

//             $effectivePaymentCode = $isPaid
//                 ? ($validated['payment_code'] ?: $expense->payment_code)
//                 : null;
//             $effectivePaidAt = $isPaid
//                 ? ($validated['paid_at'] ?: ($expense->paid_at ?: $validated['date']))
//                 : null;

//             $expense->update([
//                 'date'         => $validated['date'],
//                 'reference_no' => $validated['reference_no'] ?? '',
//                 'contact_id'   => $validated['contact_id'] ?? null,
//                 'account_code' => $validated['account_code'],
//                 'payment_code' => $effectivePaymentCode,
//                 'paid_at'      => $effectivePaidAt,
//                 'amount'       => $amount,
//                 'ppn_amount'   => $ppn,
//                 'pph_amount'   => $pph,
//                 'description'  => $validated['description'],
//             ]);

//             $accrualJournal = Journal::where('reference_no', 'EXP-' . $oldDate . '-' . $expense->id)->first()
//                 ?? Journal::where('reference_no', 'LIKE', 'EXP-%-' . $expense->id)->first();

//             $payJournal = Journal::where('reference_no', 'LIKE', 'PAY-EXP-%-' . $expense->id)->first();
//             $payableAcc = $this->findPayableAccount();

//             // 1. Perbarui jurnal pengakuan biaya (EXP-...)
//             if ($accrualJournal) {
//                 $isLegacyDirectPaid = $isPaid && !$payJournal && !empty($effectivePaymentCode);
//                 $creditCodeForExp   = $isLegacyDirectPaid
//                     ? $effectivePaymentCode
//                     : ($payableAcc ? $payableAcc->code : $effectivePaymentCode);

//                 $jDesc = ($isPaid ? 'Biaya: ' : 'Biaya (Menunggu Pembayaran): ') . $validated['description'];
//                 if (!empty($validated['reference_no'])) {
//                     $jDesc .= ' (Ref: ' . $validated['reference_no'] . ')';
//                 }

//                 $accrualJournal->update([
//                     'date'        => $validated['date'],
//                     'description' => $jDesc,
//                 ]);
//                 JournalEntry::where('journal_id', $accrualJournal->id)->delete();

//                 if ($creditCodeForExp) {
//                     $entries = $this->buildAccrualEntries(
//                         $accrualJournal->id,
//                         $validated['account_code'],
//                         $amount,
//                         $ppn,
//                         $pph,
//                         $creditCodeForExp
//                     );
//                     JournalEntry::insert($entries);
//                 }
//             }

//             // 2. Perbarui jurnal pelunasan (PAY-EXP-...) jika sudah berstatus Lunas
//             if ($payJournal && $isPaid && $payableAcc && !empty($effectivePaymentCode)) {
//                 $payDesc = 'Pembayaran Biaya: ' . $validated['description'];
//                 if (!empty($expense->kbd_no)) {
//                     $payDesc .= ' (KBD: ' . $expense->kbd_no . ')';
//                 } elseif (!empty($validated['reference_no'])) {
//                     $payDesc .= ' (Ref: ' . $validated['reference_no'] . ')';
//                 }

//                 $payJournal->update([
//                     'date'        => $effectivePaidAt,
//                     'description' => $payDesc,
//                 ]);
//                 JournalEntry::where('journal_id', $payJournal->id)->delete();

//                 if ($netAmount > 0) {
//                     JournalEntry::insert([
//                         [
//                             'journal_id'   => $payJournal->id,
//                             'account_code' => $payableAcc->code,
//                             'debit'        => $netAmount,
//                             'credit'       => 0,
//                         ],
//                         [
//                             'journal_id'   => $payJournal->id,
//                             'account_code' => $effectivePaymentCode,
//                             'debit'        => 0,
//                             'credit'       => $netAmount,
//                         ],
//                     ]);
//                 }
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan jurnal akuntansinya berhasil diperbarui.',
//                 'data'    => $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/expenses/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $expense = Expense::findOrFail($id);
//             $oldDate = Carbon::parse($expense->date)->format('Ymd');

//             // Hapus jurnal beban (EXP-...) maupun jurnal pembayaran (PAY-EXP-...) jika ada
//             $journals = Journal::where('reference_no', 'EXP-' . $oldDate . '-' . $expense->id)
//                 ->orWhere('reference_no', 'LIKE', 'EXP-%-' . $expense->id)
//                 ->orWhere('reference_no', 'LIKE', 'PAY-EXP-%-' . $expense->id)
//                 ->get();

//             foreach ($journals as $journal) {
//                 JournalEntry::where('journal_id', $journal->id)->delete();
//                 $journal->delete();
//             }

//             $expense->delete();
//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan seluruh jurnal terkait berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // --- LOGIKA KBD (Anggaran Dana) ---
//     private function generateKbdNumber(): string
//     {
//         $now            = Carbon::now();
//         $month          = $now->month;
//         $year           = $now->year;
//         $startOfMonth   = $now->copy()->startOfMonth()->toDateString();
//         $nextMonthStart = $now->copy()->addMonth()->startOfMonth()->toDateString();

//         $romanMonths = [
//             1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
//             7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
//         ];
//         $romanMonth = $romanMonths[$month];

//         $existingKbdCount = Expense::where('date', '>=', $startOfMonth)
//             ->where('date', '<', $nextMonthStart)
//             ->whereNotNull('kbd_no')
//             ->distinct('kbd_no')
//             ->count('kbd_no');

//         $nextSeq = $existingKbdCount + 1;
//         $seqStr  = str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

//         return "{$seqStr}/KBD-BMP/{$romanMonth}/{$year}";
//     }

//     // GET /api/web/expenses/export-kbd?ids=1,2&format=csv|json
//     public function exportKbd(Request $request)
//     {
//         $rawIds = (string) $request->query('ids', '');
//         $ids    = array_values(array_filter(explode(',', $rawIds), fn($v) => is_numeric($v)));
//         $format = $request->query('format', 'json');

//         if (empty($ids)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//             ], 422);
//         }

//         $expenses = Expense::whereIn('id', $ids)
//             ->orderBy('date', 'asc')
//             ->get([
//                 'id',
//                 'date',
//                 'kbd_no',
//                 'reference_no',
//                 'account_code',
//                 'payment_code',
//                 'status',
//                 'paid_at',
//                 'amount',
//                 'ppn_amount',
//                 'pph_amount',
//                 'description',
//             ]);

//         if ($expenses->isEmpty()) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//             ], 422);
//         }

//         $kbdNo = $expenses->first()->kbd_no;
//         if (!$kbdNo) {
//             $kbdNo = $this->generateKbdNumber();
//             Expense::whereIn('id', $ids)->update(['kbd_no' => $kbdNo]);
//             $expenses->each(fn($e) => $e->kbd_no = $kbdNo);
//             $this->clearRelatedCaches();
//         }

//         $total = (float) $expenses->sum(function ($exp) {
//             return (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//         });

//         $user        = $request->user() ?? Auth::user();
//         $creatorName = $user?->full_name ?: ($user?->name ?? 'Nita');
//         Carbon::setLocale('id');
//         $dateStr     = Carbon::now()->translatedFormat('d F Y');
//         $reportTitle = 'ANGGARAN DANA';

//         if ($format === 'csv') {
//             $safeKbdFile = str_replace('/', '-', $kbdNo);
//             $headers     = [
//                 'Content-type'        => 'text/csv',
//                 'Content-Disposition' => "attachment; filename=KBD_{$safeKbdFile}.csv",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($expenses, $kbdNo, $total, $dateStr, $creatorName, $reportTitle) {
//                 $file = fopen('php://output', 'w');
//                 fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
//                 fputcsv($file, [$reportTitle]);
//                 fputcsv($file, ['No. ' . $kbdNo]);
//                 fputcsv($file, []);
//                 fputcsv($file, ['Keperluan :']);

//                 $i = 1;
//                 foreach ($expenses as $exp) {
//                     $netPaid = (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//                     fputcsv($file, [$i++, $exp->description, 'Rp', $netPaid]);
//                 }

//                 fputcsv($file, []);
//                 fputcsv($file, ['', 'TOTAL', 'Rp', $total]);
//                 fputcsv($file, []);

//                 fputcsv($file, ['Surabaya, ' . $dateStr]);
//                 fputcsv($file, ['Dibuat Oleh', 'Finance', 'Mengetahui']);
//                 fputcsv($file, []);
//                 fputcsv($file, []);
//                 fputcsv($file, [$creatorName, 'Melisa', 'Reynold Tomy Harijanto']);
//                 fclose($file);
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'expenses'    => $expenses,
//                 'kbdNo'       => $kbdNo,
//                 'total'       => $total,
//                 'dateStr'     => $dateStr,
//                 'creatorName' => $creatorName,
//                 'reportTitle' => $reportTitle,
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\Contact;
// use App\Models\Expense;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class ExpenseController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_expenses_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_expenses_v{$ver}_{$suffix}";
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
//      * Cari akun kewajiban penampung (Hutang Biaya / Hutang Usaha) untuk jurnal akrual Tahap 1.
//      */
//     private function findPayableAccount(): ?Account
//     {
//         return Account::where('is_header', false)
//             ->where(function ($q) {
//                 $q->where('name', 'LIKE', '%Hutang Biaya%')
//                     ->orWhere('name', 'LIKE', '%Beban Yang Masih Harus Dibayar%');
//             })
//             ->orderBy('code', 'asc')
//             ->first(['code', 'name'])
//             ?? Account::where('is_header', false)
//                 ->where('code', 'LIKE', '31%')
//                 ->orderBy('code', 'asc')
//                 ->first(['code', 'name'])
//             ?? Account::where('is_header', false)
//                 ->where('code', 'LIKE', '3%')
//                 ->orderBy('code', 'asc')
//                 ->first(['code', 'name']);
//     }

//     private function buildAccrualEntries(
//         int $journalId,
//         string $expenseAccountCode,
//         float $amount,
//         float $ppn,
//         float $pph,
//         string $creditAccountCode
//     ): array {
//         $netAmount = $amount + $ppn - $pph;

//         $entries = [
//             [
//                 'journal_id'   => $journalId,
//                 'account_code' => $expenseAccountCode,
//                 'debit'        => $amount,
//                 'credit'       => 0,
//             ],
//         ];

//         if ($ppn > 0) {
//             $ppnAcc = Account::where('is_header', false)
//                 ->where('name', 'LIKE', '%PPN Masukan%')
//                 ->first(['code']);

//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $ppnAcc ? $ppnAcc->code : $expenseAccountCode,
//                 'debit'        => $ppn,
//                 'credit'       => 0,
//             ];
//         }

//         if ($pph > 0) {
//             $pphAcc = Account::where('is_header', false)
//                 ->where('name', 'LIKE', '%PPh%')
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '3%')->orWhere('code', 'LIKE', '2%');
//                 })
//                 ->first(['code']);

//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $pphAcc ? $pphAcc->code : $creditAccountCode,
//                 'debit'        => 0,
//                 'credit'       => $pph,
//             ];
//         }

//         if ($netAmount > 0) {
//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $creditAccountCode,
//                 'debit'        => 0,
//                 'credit'       => $netAmount,
//             ];
//         }

//         return $entries;
//     }

//     /**
//      * Eksekusi pembayaran + jurnal pelunasan untuk 1 entitas Expense (dipakai oleh pay & payByKbd).
//      */
//     private function settleSingleExpense(
//         Expense $expense,
//         string $paymentCode,
//         string $paidAt,
//         string $payableAccountCode
//     ): float {
//         $netAmount = (float) $expense->amount + (float) ($expense->ppn_amount ?? 0) - (float) ($expense->pph_amount ?? 0);

//         $expense->update([
//             'payment_code' => $paymentCode,
//             'status'       => 'Lunas',
//             'paid_at'      => $paidAt,
//         ]);

//         if ($netAmount > 0) {
//             $payDesc = 'Pembayaran Biaya: ' . $expense->description;
//             if (!empty($expense->kbd_no)) {
//                 $payDesc .= ' (KBD: ' . $expense->kbd_no . ')';
//             } elseif (!empty($expense->reference_no)) {
//                 $payDesc .= ' (Ref: ' . $expense->reference_no . ')';
//             }

//             $payJournalCode = 'PAY-EXP-' . Carbon::parse($paidAt)->format('Ymd') . '-' . $expense->id;
//             $payJournal     = Journal::create([
//                 'date'         => $paidAt,
//                 'description'  => $payDesc,
//                 'reference_no' => $payJournalCode,
//             ]);

//             JournalEntry::insert([
//                 [
//                     'journal_id'   => $payJournal->id,
//                     'account_code' => $payableAccountCode,
//                     'debit'        => $netAmount,
//                     'credit'       => 0,
//                 ],
//                 [
//                     'journal_id'   => $payJournal->id,
//                     'account_code' => $paymentCode,
//                     'debit'        => 0,
//                     'credit'       => $netAmount,
//                 ],
//             ]);
//         }

//         return max(0, $netAmount);
//     }

//     // GET /api/web/expenses?start_date=...&end_date=...
//     public function index(Request $request): JsonResponse
//     {
//         $startDate = (string) $request->query('start_date', '');
//         $endDate   = (string) $request->query('end_date', '');
//         $key       = $this->cacheKey('index_' . md5($startDate . '|' . $endDate));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($startDate, $endDate) {
//             $query = Expense::with([
//                 'contact:id,name',
//                 'account:code,name',
//                 'paymentAccount:code,name',
//             ]);

//             if ($startDate !== '') {
//                 $query->where('date', '>=', $startDate);
//             }
//             if ($endDate !== '') {
//                 $nextDay = Carbon::parse($endDate)->addDay()->toDateString();
//                 $query->where('date', '<', $nextDay);
//             }

//             $expenses = $query->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get([
//                     'id',
//                     'date',
//                     'kbd_no',
//                     'reference_no',
//                     'contact_id',
//                     'account_code',
//                     'payment_code',
//                     'status',
//                     'paid_at',
//                     'amount',
//                     'ppn_amount',
//                     'pph_amount',
//                     'description',
//                 ]);

//             $contacts = Contact::orderBy('name', 'asc')->get(['id', 'name']);

//             $accounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '7%')
//                         ->orWhere('code', 'LIKE', '10%')
//                         ->orWhere('code', 'LIKE', '11%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $expenseAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '7'))
//                 ->values();

//             $paymentAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
//                 ->values();

//             return [
//                 'expenses'        => $expenses,
//                 'contacts'        => $contacts,
//                 'expenseAccounts' => $expenseAccounts,
//                 'paymentAccounts' => $paymentAccounts,
//                 'startDate'       => $startDate !== '' ? $startDate : null,
//                 'endDate'         => $endDate !== '' ? $endDate : null,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // TAHAP 1: POST /api/web/expenses (Catat Beban Debit -> Status Menunggu Pembayaran)
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'kbd_no'       => 'nullable|string|max:50',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         $amount    = (float) $validated['amount'];
//         $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//         $pph       = (float) ($validated['pph_amount'] ?? 0);
//         $netAmount = $amount + $ppn - $pph;

//         if ($netAmount < 0) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
//             ], 422);
//         }

//         $payableAcc = $this->findPayableAccount();
//         if (!$payableAcc) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akun Hutang Biaya / Hutang Usaha (31x / 3x) belum ditemukan di CoA.',
//             ], 422);
//         }

//         // Jika user mengisi nomor berformat KBD di reference_no namun kbd_no kosong, sinkronkan ke kbd_no
//         $kbdNo = trim((string) ($validated['kbd_no'] ?? ''));
//         $refNo = trim((string) ($validated['reference_no'] ?? ''));
//         if ($kbdNo === '' && $refNo !== '' && stripos($refNo, 'KBD') !== false) {
//             $kbdNo = $refNo;
//         }

//         DB::beginTransaction();
//         try {
//             $expense = Expense::create([
//                 'date'         => $validated['date'],
//                 'kbd_no'       => $kbdNo !== '' ? $kbdNo : null,
//                 'reference_no' => $refNo,
//                 'contact_id'   => $validated['contact_id'] ?? null,
//                 'account_code' => $validated['account_code'],
//                 'payment_code' => null,
//                 'status'       => 'Belum Dibayar',
//                 'paid_at'      => null,
//                 'amount'       => $amount,
//                 'ppn_amount'   => $ppn,
//                 'pph_amount'   => $pph,
//                 'description'  => $validated['description'],
//             ]);

//             $jDesc = 'Biaya (Menunggu Pembayaran): ' . $validated['description'];
//             if ($kbdNo !== '') {
//                 $jDesc .= " (KBD: {$kbdNo})";
//             } elseif ($refNo !== '') {
//                 $jDesc .= " (Ref: {$refNo})";
//             }

//             $journalCode = 'EXP-' . Carbon::parse($validated['date'])->format('Ymd') . '-' . $expense->id;
//             $journal     = Journal::create([
//                 'date'         => $validated['date'],
//                 'description'  => $jDesc,
//                 'reference_no' => $journalCode,
//             ]);

//             $entries = $this->buildAccrualEntries(
//                 $journal->id,
//                 $validated['account_code'],
//                 $amount,
//                 $ppn,
//                 $pph,
//                 $payableAcc->code
//             );

//             JournalEntry::insert($entries);

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Biaya berhasil dicatat (Menunggu Pembayaran). Jurnal beban telah terbentuk.',
//                 'data'    => $expense->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mencatat pengeluaran biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // TAHAP 2 (SATUAN): POST /api/web/expenses/{id}/pay
//     public function pay(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'payment_code' => 'required|exists:accounts,code',
//             'paid_at'      => 'required|date',
//         ]);

//         $payableAcc = $this->findPayableAccount();
//         if (!$payableAcc) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akun Hutang Biaya / Hutang Usaha (31x / 3x) belum ditemukan di CoA.',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $expense = Expense::lockForUpdate()->findOrFail($id);

//             if ($expense->status === 'Lunas') {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Pengeluaran biaya ini sudah berstatus Lunas.',
//                 ], 422);
//             }

//             $bankAcc = Account::where('code', $validated['payment_code'])->first(['code', 'name']);

//             $this->settleSingleExpense(
//                 $expense,
//                 $validated['payment_code'],
//                 $validated['paid_at'],
//                 $payableAcc->code
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             $bankName = $bankAcc ? $bankAcc->name : $validated['payment_code'];

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Pembayaran biaya berhasil dicatat via {$bankName} (Lunas)!",
//                 'data'    => $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses pembayaran biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // TAHAP 2 (PER NO. KBD SEKALIGUS): POST /api/web/expenses/pay-kbd
//     public function payByKbd(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'kbd_no'       => 'required|string|max:100',
//             'payment_code' => 'required|exists:accounts,code',
//             'paid_at'      => 'required|date',
//         ]);

//         $kbdNo      = trim($validated['kbd_no']);
//         $payableAcc = $this->findPayableAccount();

//         if (!$payableAcc) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akun Hutang Biaya / Hutang Usaha (31x / 3x) belum ditemukan di CoA.',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $unpaidExpenses = Expense::where('kbd_no', $kbdNo)
//                 ->where(function ($q) {
//                     $q->whereNull('status')->orWhere('status', '!=', 'Lunas');
//                 })
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->lockForUpdate()
//                 ->get();

//             if ($unpaidExpenses->isEmpty()) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Tidak ada item biaya yang menunggu pembayaran pada No. KBD {$kbdNo}.",
//                 ], 422);
//             }

//             $bankAcc   = Account::where('code', $validated['payment_code'])->first(['code', 'name']);
//             $totalPaid = 0.0;
//             $paidCount = 0;

//             foreach ($unpaidExpenses as $expense) {
//                 $totalPaid += $this->settleSingleExpense(
//                     $expense,
//                     $validated['payment_code'],
//                     $validated['paid_at'],
//                     $payableAcc->code
//                 );
//                 $paidCount++;
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             $bankName  = $bankAcc ? $bankAcc->name : $validated['payment_code'];
//             $formatted = number_format($totalPaid, 0, ',', '.');

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Pelunasan KBD {$kbdNo} ({$paidCount} item, Total Rp {$formatted}) berhasil dicatat via {$bankName}!",
//                 'data'    => [
//                     'kbd_no'     => $kbdNo,
//                     'paid_count' => $paidCount,
//                     'total_paid' => $totalPaid,
//                 ],
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses pembayaran KBD: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/expenses/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'kbd_no'       => 'nullable|string|max:50',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'payment_code' => 'nullable|exists:accounts,code',
//             'paid_at'      => 'nullable|date',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         $amount    = (float) $validated['amount'];
//         $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//         $pph       = (float) ($validated['pph_amount'] ?? 0);
//         $netAmount = $amount + $ppn - $pph;

//         if ($netAmount < 0) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $expense = Expense::lockForUpdate()->findOrFail($id);
//             $oldDate = Carbon::parse($expense->date)->format('Ymd');
//             $isPaid  = $expense->status === 'Lunas';

//             $kbdNo = array_key_exists('kbd_no', $validated)
//                 ? trim((string) ($validated['kbd_no'] ?? ''))
//                 : trim((string) ($expense->kbd_no ?? ''));
//             $refNo = trim((string) ($validated['reference_no'] ?? ''));

//             if ($kbdNo === '' && $refNo !== '' && stripos($refNo, 'KBD') !== false) {
//                 $kbdNo = $refNo;
//             }

//             $effectivePaymentCode = $isPaid
//                 ? ($validated['payment_code'] ?: $expense->payment_code)
//                 : null;
//             $effectivePaidAt = $isPaid
//                 ? ($validated['paid_at'] ?: ($expense->paid_at ?: $validated['date']))
//                 : null;

//             $expense->update([
//                 'date'         => $validated['date'],
//                 'kbd_no'       => $kbdNo !== '' ? $kbdNo : null,
//                 'reference_no' => $refNo,
//                 'contact_id'   => $validated['contact_id'] ?? null,
//                 'account_code' => $validated['account_code'],
//                 'payment_code' => $effectivePaymentCode,
//                 'paid_at'      => $effectivePaidAt,
//                 'amount'       => $amount,
//                 'ppn_amount'   => $ppn,
//                 'pph_amount'   => $pph,
//                 'description'  => $validated['description'],
//             ]);

//             $accrualJournal = Journal::where('reference_no', 'EXP-' . $oldDate . '-' . $expense->id)->first()
//                 ?? Journal::where('reference_no', 'LIKE', 'EXP-%-' . $expense->id)->first();

//             $payJournal = Journal::where('reference_no', 'LIKE', 'PAY-EXP-%-' . $expense->id)->first();
//             $payableAcc = $this->findPayableAccount();

//             // 1. Perbarui jurnal pengakuan biaya (EXP-...)
//             if ($accrualJournal) {
//                 $isLegacyDirectPaid = $isPaid && !$payJournal && !empty($effectivePaymentCode);
//                 $creditCodeForExp   = $isLegacyDirectPaid
//                     ? $effectivePaymentCode
//                     : ($payableAcc ? $payableAcc->code : $effectivePaymentCode);

//                 $jDesc = ($isPaid ? 'Biaya: ' : 'Biaya (Menunggu Pembayaran): ') . $validated['description'];
//                 if ($kbdNo !== '') {
//                     $jDesc .= " (KBD: {$kbdNo})";
//                 } elseif ($refNo !== '') {
//                     $jDesc .= " (Ref: {$refNo})";
//                 }

//                 $accrualJournal->update([
//                     'date'        => $validated['date'],
//                     'description' => $jDesc,
//                 ]);
//                 JournalEntry::where('journal_id', $accrualJournal->id)->delete();

//                 if ($creditCodeForExp) {
//                     $entries = $this->buildAccrualEntries(
//                         $accrualJournal->id,
//                         $validated['account_code'],
//                         $amount,
//                         $ppn,
//                         $pph,
//                         $creditCodeForExp
//                     );
//                     JournalEntry::insert($entries);
//                 }
//             }

//             // 2. Perbarui jurnal pelunasan (PAY-EXP-...) jika sudah berstatus Lunas
//             if ($payJournal && $isPaid && $payableAcc && !empty($effectivePaymentCode)) {
//                 $payDesc = 'Pembayaran Biaya: ' . $validated['description'];
//                 if ($kbdNo !== '') {
//                     $payDesc .= " (KBD: {$kbdNo})";
//                 } elseif ($refNo !== '') {
//                     $payDesc .= " (Ref: {$refNo})";
//                 }

//                 $payJournal->update([
//                     'date'        => $effectivePaidAt,
//                     'description' => $payDesc,
//                 ]);
//                 JournalEntry::where('journal_id', $payJournal->id)->delete();

//                 if ($netAmount > 0) {
//                     JournalEntry::insert([
//                         [
//                             'journal_id'   => $payJournal->id,
//                             'account_code' => $payableAcc->code,
//                             'debit'        => $netAmount,
//                             'credit'       => 0,
//                         ],
//                         [
//                             'journal_id'   => $payJournal->id,
//                             'account_code' => $effectivePaymentCode,
//                             'debit'        => 0,
//                             'credit'       => $netAmount,
//                         ],
//                     ]);
//                 }
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan jurnal akuntansinya berhasil diperbarui.',
//                 'data'    => $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/expenses/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $expense = Expense::findOrFail($id);
//             $oldDate = Carbon::parse($expense->date)->format('Ymd');

//             $journals = Journal::where('reference_no', 'EXP-' . $oldDate . '-' . $expense->id)
//                 ->orWhere('reference_no', 'LIKE', 'EXP-%-' . $expense->id)
//                 ->orWhere('reference_no', 'LIKE', 'PAY-EXP-%-' . $expense->id)
//                 ->get();

//             foreach ($journals as $journal) {
//                 JournalEntry::where('journal_id', $journal->id)->delete();
//                 $journal->delete();
//             }

//             $expense->delete();
//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan seluruh jurnal terkait berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // --- LOGIKA KBD (Anggaran Dana) ---
//     private function generateKbdNumber(): string
//     {
//         $now   = Carbon::now();
//         $month = $now->month;
//         $year  = $now->year;

//         $romanMonths = [
//             1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
//             7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
//         ];
//         $suffix = "/KBD-BMP/{$romanMonths[$month]}/{$year}";

//         // Ambil nomor urut terbesar bulan ini agar tidak bentrok meski ada KBD lama yang dihapus
//         $existingKbds = Expense::whereNotNull('kbd_no')
//             ->where('kbd_no', 'LIKE', '%' . $suffix)
//             ->distinct()
//             ->pluck('kbd_no');

//         $maxSeq = 0;
//         foreach ($existingKbds as $code) {
//             $parts = explode('/', (string) $code);
//             if (isset($parts[0]) && is_numeric($parts[0])) {
//                 $seq = (int) $parts[0];
//                 if ($seq > $maxSeq) {
//                     $maxSeq = $seq;
//                 }
//             }
//         }

//         $seqStr = str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);

//         return "{$seqStr}{$suffix}";
//     }

//     // GET /api/web/expenses/export-kbd?ids=1,2&format=csv|json
//     // public function exportKbd(Request $request)
//     // {
//     //     $rawIds = (string) $request->query('ids', '');
//     //     $ids    = array_values(array_filter(explode(',', $rawIds), fn($v) => is_numeric($v)));
//     //     $format = $request->query('format', 'json');

//     //     if (empty($ids)) {
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//     //         ], 422);
//     //     }

//     //     $expenses = Expense::whereIn('id', $ids)
//     //         ->orderBy('date', 'asc')
//     //         ->orderBy('id', 'asc')
//     //         ->get([
//     //             'id',
//     //             'date',
//     //             'kbd_no',
//     //             'reference_no',
//     //             'account_code',
//     //             'payment_code',
//     //             'status',
//     //             'paid_at',
//     //             'amount',
//     //             'ppn_amount',
//     //             'pph_amount',
//     //             'description',
//     //         ]);

//     //     if ($expenses->isEmpty()) {
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//     //         ], 422);
//     //     }

//     //     // 1. Cari No. KBD eksisting dari SALAH SATU item terpilih (bukan hanya item pertama)
//     //     $kbdNo = $expenses
//     //         ->pluck('kbd_no')
//     //         ->map(fn($v) => trim((string) $v))
//     //         ->first(fn($v) => $v !== '');

//     //     // 2. Jika belum ada kbd_no, cek apakah user menulis format KBD di reference_no
//     //     if (!$kbdNo) {
//     //         $manualKbd = $expenses
//     //             ->pluck('reference_no')
//     //             ->map(fn($v) => trim((string) $v))
//     //             ->first(fn($v) => $v !== '' && stripos($v, 'KBD') !== false);

//     //         $kbdNo = $manualKbd ?: $this->generateKbdNumber();
//     //     }

//     //     // 3. WAJIB: sinkronkan $kbdNo ke SELURUH item yang dicentang (jangan dilewati!)
//     //     $needsSync = $expenses->contains(
//     //         fn($e) => trim((string) ($e->kbd_no ?? '')) !== $kbdNo
//     //     );

//     //     if ($needsSync) {
//     //         Expense::whereIn('id', $ids)->update(['kbd_no' => $kbdNo]);
//     //         $expenses->each(fn($e) => $e->kbd_no = $kbdNo);
//     //         $this->clearRelatedCaches();
//     //     }

//     //     $total = (float) $expenses->sum(function ($exp) {
//     //         return (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//     //     });

//     //     $user        = $request->user() ?? Auth::user();
//     //     $creatorName = $user?->full_name ?: ($user?->name ?? 'Nita');
//     //     Carbon::setLocale('id');
//     //     $dateStr     = Carbon::now()->translatedFormat('d F Y');
//     //     $reportTitle = 'ANGGARAN DANA';

//     //     if ($format === 'csv') {
//     //         $safeKbdFile = str_replace('/', '-', $kbdNo);
//     //         $headers     = [
//     //             'Content-type'        => 'text/csv',
//     //             'Content-Disposition' => "attachment; filename=KBD_{$safeKbdFile}.csv",
//     //             'Pragma'              => 'no-cache',
//     //             'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//     //             'Expires'             => '0',
//     //         ];

//     //         $callback = function () use ($expenses, $kbdNo, $total, $dateStr, $creatorName, $reportTitle) {
//     //             $file = fopen('php://output', 'w');
//     //             fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
//     //             fputcsv($file, [$reportTitle]);
//     //             fputcsv($file, ['No. ' . $kbdNo]);
//     //             fputcsv($file, []);
//     //             fputcsv($file, ['Keperluan :']);

//     //             $i = 1;
//     //             foreach ($expenses as $exp) {
//     //                 $netPaid = (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//     //                 fputcsv($file, [$i++, $exp->description, 'Rp', $netPaid]);
//     //             }

//     //             fputcsv($file, []);
//     //             fputcsv($file, ['', 'TOTAL', 'Rp', $total]);
//     //             fputcsv($file, []);

//     //             fputcsv($file, ['Surabaya, ' . $dateStr]);
//     //             fputcsv($file, ['Dibuat Oleh', 'Finance', 'Mengetahui']);
//     //             fputcsv($file, []);
//     //             fputcsv($file, []);
//     //             fputcsv($file, [$creatorName, 'Melisa', 'Reynold Tomy Harijanto']);
//     //             fclose($file);
//     //         };

//     //         return response()->stream($callback, 200, $headers);
//     //     }

//     //     return response()->json([
//     //         'status' => 'success',
//     //         'data'   => [
//     //             'expenses'    => $expenses,
//     //             'kbdNo'       => $kbdNo,
//     //             'total'       => $total,
//     //             'dateStr'     => $dateStr,
//     //             'creatorName' => $creatorName,
//     //             'reportTitle' => $reportTitle,
//     //         ],
//     //     ]);
//     // }

//     // GET /api/web/expenses/export-kbd?ids=1,2&format=csv|json
//     // atau GET /api/web/expenses/export-kbd?kbd_no=001/KBD-BMP/XII/2026&format=csv|json
//     public function exportKbd(Request $request)
//     {
//         $kbdNoParam = trim((string) $request->query('kbd_no', ''));
//         $rawIds     = (string) $request->query('ids', '');
//         $ids        = array_values(array_filter(explode(',', $rawIds), fn($v) => is_numeric($v)));
//         $format     = $request->query('format', 'json');

//         $cols = [
//             'id',
//             'date',
//             'kbd_no',
//             'reference_no',
//             'account_code',
//             'payment_code',
//             'status',
//             'paid_at',
//             'amount',
//             'ppn_amount',
//             'pph_amount',
//             'description',
//         ];

//         if ($kbdNoParam !== '') {
//             $expenses = Expense::where('kbd_no', $kbdNoParam)
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->get($cols);

//             if ($expenses->isEmpty()) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Data pengeluaran untuk No. KBD {$kbdNoParam} tidak ditemukan.",
//                 ], 404);
//             }

//             $kbdNo = $kbdNoParam;
//         } else {
//             if (empty($ids)) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//                 ], 422);
//             }

//             $expenses = Expense::whereIn('id', $ids)
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->get($cols);

//             if ($expenses->isEmpty()) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//                 ], 422);
//             }

//             // 1. Cari No. KBD eksisting dari salah satu item terpilih
//             $kbdNo = $expenses
//                 ->pluck('kbd_no')
//                 ->map(fn($v) => trim((string) $v))
//                 ->first(fn($v) => $v !== '');

//             // 2. Jika belum ada kbd_no, cek apakah user menulis format KBD di reference_no
//             if (!$kbdNo) {
//                 $manualKbd = $expenses
//                     ->pluck('reference_no')
//                     ->map(fn($v) => trim((string) $v))
//                     ->first(fn($v) => $v !== '' && stripos($v, 'KBD') !== false);

//                 $kbdNo = $manualKbd ?: $this->generateKbdNumber();
//             }

//             // 3. Sinkronkan $kbdNo ke seluruh item yang dicentang
//             $needsSync = $expenses->contains(
//                 fn($e) => trim((string) ($e->kbd_no ?? '')) !== $kbdNo
//             );

//             if ($needsSync) {
//                 Expense::whereIn('id', $ids)->update(['kbd_no' => $kbdNo]);
//                 $expenses->each(fn($e) => $e->kbd_no = $kbdNo);
//                 $this->clearRelatedCaches();
//             }
//         }

//         $total = (float) $expenses->sum(function ($exp) {
//             return (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//         });

//         $user        = $request->user() ?? Auth::user();
//         $creatorName = $user?->full_name ?: ($user?->name ?? 'Nita');
//         Carbon::setLocale('id');
//         $dateStr     = Carbon::now()->translatedFormat('d F Y');
//         $reportTitle = 'ANGGARAN DANA';

//         if ($format === 'csv') {
//             $safeKbdFile = str_replace('/', '-', $kbdNo);
//             $headers     = [
//                 'Content-type'        => 'text/csv',
//                 'Content-Disposition' => "attachment; filename=KBD_{$safeKbdFile}.csv",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($expenses, $kbdNo, $total, $dateStr, $creatorName, $reportTitle) {
//                 $file = fopen('php://output', 'w');
//                 fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
//                 fputcsv($file, [$reportTitle]);
//                 fputcsv($file, ['No. ' . $kbdNo]);
//                 fputcsv($file, []);
//                 fputcsv($file, ['Keperluan :']);

//                 $i = 1;
//                 foreach ($expenses as $exp) {
//                     $netPaid = (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//                     fputcsv($file, [$i++, $exp->description, 'Rp', $netPaid]);
//                 }

//                 fputcsv($file, []);
//                 fputcsv($file, ['', 'TOTAL', 'Rp', $total]);
//                 fputcsv($file, []);

//                 fputcsv($file, ['Surabaya, ' . $dateStr]);
//                 fputcsv($file, ['Dibuat Oleh', 'Finance', 'Mengetahui']);
//                 fputcsv($file, []);
//                 fputcsv($file, []);
//                 fputcsv($file, [$creatorName, 'Melisa', 'Reynold Tomy Harijanto']);
//                 fclose($file);
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'expenses'    => $expenses,
//                 'kbdNo'       => $kbdNo,
//                 'total'       => $total,
//                 'dateStr'     => $dateStr,
//                 'creatorName' => $creatorName,
//                 'reportTitle' => $reportTitle,
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\Contact;
// use App\Models\Expense;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Storage;

// class ExpenseController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_expenses_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_expenses_v{$ver}_{$suffix}";
//     }

//     // private function clearRelatedCaches(): void
//     // {
//     //     Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//     //     Cache::put('api_web_journals_ver', (int) Cache::get('api_web_journals_ver', 1) + 1, now()->addDays(7));
//     //     if (Cache::has('api_web_accounts_ver')) {
//     //         Cache::put('api_web_accounts_ver', (int) Cache::get('api_web_accounts_ver', 1) + 1, now()->addDays(7));
//     //     }
//     //     Cache::forget('api_web_dashboard_v2');
//     // }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::put('api_web_journals_ver', (int) Cache::get('api_web_journals_ver', 1) + 1, now()->addDays(7));
//         Cache::forget('api_web_accounts_coa_v1');
//         Cache::forget('api_web_dashboard_v2');
//     }

//     /**
//      * Susun baris jurnal langsung: Debit Beban (7xx) + PPN Masukan / Kredit PPh + Kas/Bank (10x/11x).
//      */
//     private function buildExpenseEntries(
//         int $journalId,
//         string $expenseAccountCode,
//         float $amount,
//         float $ppn,
//         float $pph,
//         string $paymentAccountCode
//     ): array {
//         $netAmount = $amount + $ppn - $pph;

//         $entries = [
//             [
//                 'journal_id'   => $journalId,
//                 'account_code' => $expenseAccountCode,
//                 'debit'        => $amount,
//                 'credit'       => 0,
//             ],
//         ];

//         if ($ppn > 0) {
//             $ppnAcc = Account::where('is_header', false)
//                 ->where('name', 'LIKE', '%PPN Masukan%')
//                 ->first(['code']);

//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $ppnAcc ? $ppnAcc->code : $expenseAccountCode,
//                 'debit'        => $ppn,
//                 'credit'       => 0,
//             ];
//         }

//         if ($pph > 0) {
//             $pphAcc = Account::where('is_header', false)
//                 ->where('name', 'LIKE', '%PPh%')
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '3%')->orWhere('code', 'LIKE', '2%');
//                 })
//                 ->first(['code']);

//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $pphAcc ? $pphAcc->code : $paymentAccountCode,
//                 'debit'        => 0,
//                 'credit'       => $pph,
//             ];
//         }

//         if ($netAmount > 0) {
//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $paymentAccountCode,
//                 'debit'        => 0,
//                 'credit'       => $netAmount,
//             ];
//         }

//         return $entries;
//     }

//     /**
//      * Hapus jurnal lama milik Expense terkait (baik EXP-... maupun PAY-EXP-... versi akrual lama).
//      */
//     private function deleteExpenseJournals(int $expenseId): void
//     {
//         $journals = Journal::where('reference_no', 'LIKE', 'EXP-%-' . $expenseId)
//             ->orWhere('reference_no', 'LIKE', 'PAY-EXP-%-' . $expenseId)
//             ->get(['id']);

//         foreach ($journals as $journal) {
//             JournalEntry::where('journal_id', $journal->id)->delete();
//             $journal->delete();
//         }
//     }

//     /**
//      * Eksekusi pelunasan 1 Expense -> 1 Jurnal langsung (Debit 7xx Beban / Kredit 10x-11x Kas & Bank).
//      */
//     private function settleSingleExpense(
//         Expense $expense,
//         string $paymentCode,
//         string $paidAt,
//         ?string $paymentProofPath = null
//     ): float {
//         $amount    = (float) $expense->amount;
//         $ppn       = (float) ($expense->ppn_amount ?? 0);
//         $pph       = (float) ($expense->pph_amount ?? 0);
//         $netAmount = $amount + $ppn - $pph;

//         $updateData = [
//             'payment_code' => $paymentCode,
//             'status'       => 'Lunas',
//             'paid_at'      => $paidAt,
//         ];

//         if ($paymentProofPath !== null && $paymentProofPath !== '') {
//             $updateData['payment_proof'] = $paymentProofPath;
//         }

//         $expense->update($updateData);

//         // Bersihkan jurnal akrual lama (jika biaya dibuat sebelum pembaruan ini) agar tidak dobel/nyangkut di 311
//         $this->deleteExpenseJournals((int) $expense->id);

//         if ($amount > 0) {
//             $jDesc = 'Biaya: ' . $expense->description;
//             if (!empty($expense->kbd_no)) {
//                 $jDesc .= ' (KBD: ' . $expense->kbd_no . ')';
//             } elseif (!empty($expense->reference_no)) {
//                 $jDesc .= ' (Ref: ' . $expense->reference_no . ')';
//             }

//             $journalCode = 'EXP-' . Carbon::parse($paidAt)->format('Ymd') . '-' . $expense->id;
//             $journal     = Journal::create([
//                 'date'         => $paidAt,
//                 'description'  => $jDesc,
//                 'reference_no' => $journalCode,
//             ]);

//             $entries = $this->buildExpenseEntries(
//                 $journal->id,
//                 $expense->account_code,
//                 $amount,
//                 $ppn,
//                 $pph,
//                 $paymentCode
//             );

//             JournalEntry::insert($entries);
//         }

//         return max(0, $netAmount);
//     }

//     // TAHAP 1: POST /api/web/expenses (Catat Pengajuan Biaya -> Menunggu Pembayaran, belum dijurnal)
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'kbd_no'       => 'nullable|string|max:50',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         $amount    = (float) $validated['amount'];
//         $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//         $pph       = (float) ($validated['pph_amount'] ?? 0);
//         $netAmount = $amount + $ppn - $pph;

//         if ($netAmount < 0) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
//             ], 422);
//         }

//         $kbdNo = trim((string) ($validated['kbd_no'] ?? ''));
//         $refNo = trim((string) ($validated['reference_no'] ?? ''));
//         if ($kbdNo === '' && $refNo !== '' && stripos($refNo, 'KBD') !== false) {
//             $kbdNo = $refNo;
//         }

//         DB::beginTransaction();
//         try {
//             $expense = Expense::create([
//                 'date'          => $validated['date'],
//                 'kbd_no'        => $kbdNo !== '' ? $kbdNo : null,
//                 'reference_no'  => $refNo,
//                 'contact_id'    => $validated['contact_id'] ?? null,
//                 'account_code'  => $validated['account_code'],
//                 'payment_code'  => null,
//                 'status'        => 'Belum Dibayar',
//                 'paid_at'       => null,
//                 'payment_proof' => null,
//                 'amount'        => $amount,
//                 'ppn_amount'    => $ppn,
//                 'pph_amount'    => $pph,
//                 'description'   => $validated['description'],
//             ]);

//             DB::commit();
//             $this->clearRelatedCaches();

//             $expense->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Biaya berhasil dicatat (Menunggu Pembayaran). Jurnal akan terbentuk otomatis saat dibayar.',
//                 'data'    => $this->formatExpense($expense),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mencatat pengeluaran biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // TAHAP 2 (SATUAN): POST /api/web/expenses/{id}/pay (Jurnal Debit 7xx / Kredit Kas & Bank)
//     public function pay(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'payment_code'  => 'required|exists:accounts,code',
//             'paid_at'       => 'required|date',
//             'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
//         ]);

//         $uploadedPath = null;

//         DB::beginTransaction();
//         try {
//             $expense = Expense::lockForUpdate()->findOrFail($id);

//             if ($expense->status === 'Lunas') {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Pengeluaran biaya ini sudah berstatus Lunas.',
//                 ], 422);
//             }

//             if ($request->hasFile('payment_proof')) {
//                 $disk = $this->resolveDisk();
//                 $uploadedPath = $disk === 's3'
//                     ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
//                     : $request->file('payment_proof')->store('expense_payment_proofs', 'public');
//             }

//             $bankAcc = Account::where('code', $validated['payment_code'])->first(['code', 'name']);

//             $this->settleSingleExpense(
//                 $expense,
//                 $validated['payment_code'],
//                 $validated['paid_at'],
//                 $uploadedPath
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             $bankName = $bankAcc ? $bankAcc->name : $validated['payment_code'];
//             $fresh    = $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Pembayaran biaya berhasil dicatat via {$bankName} (Lunas)!",
//                 'data'    => $this->formatExpense($fresh),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             if ($uploadedPath) {
//                 try {
//                     Storage::disk($this->resolveDisk())->delete($uploadedPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses pembayaran biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // TAHAP 2 (PER NO. KBD SEKALIGUS): POST /api/web/expenses/pay-kbd
//     public function payByKbd(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'kbd_no'        => 'required|string|max:100',
//             'payment_code'  => 'required|exists:accounts,code',
//             'paid_at'       => 'required|date',
//             'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
//         ]);

//         $kbdNo        = trim($validated['kbd_no']);
//         $uploadedPath = null;

//         DB::beginTransaction();
//         try {
//             $unpaidExpenses = Expense::where('kbd_no', $kbdNo)
//                 ->where(function ($q) {
//                     $q->whereNull('status')->orWhere('status', '!=', 'Lunas');
//                 })
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->lockForUpdate()
//                 ->get();

//             if ($unpaidExpenses->isEmpty()) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Tidak ada item biaya yang menunggu pembayaran pada No. KBD {$kbdNo}.",
//                 ], 422);
//             }

//             if ($request->hasFile('payment_proof')) {
//                 $disk = $this->resolveDisk();
//                 $uploadedPath = $disk === 's3'
//                     ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
//                     : $request->file('payment_proof')->store('expense_payment_proofs', 'public');
//             }

//             $bankAcc   = Account::where('code', $validated['payment_code'])->first(['code', 'name']);
//             $totalPaid = 0.0;
//             $paidCount = 0;

//             foreach ($unpaidExpenses as $expense) {
//                 $totalPaid += $this->settleSingleExpense(
//                     $expense,
//                     $validated['payment_code'],
//                     $validated['paid_at'],
//                     $uploadedPath
//                 );
//                 $paidCount++;
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             $bankName  = $bankAcc ? $bankAcc->name : $validated['payment_code'];
//             $formatted = number_format($totalPaid, 0, ',', '.');

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Pelunasan KBD {$kbdNo} ({$paidCount} item, Total Rp {$formatted}) berhasil dicatat via {$bankName}!",
//                 'data'    => [
//                     'kbd_no'            => $kbdNo,
//                     'paid_count'        => $paidCount,
//                     'total_paid'        => $totalPaid,
//                     'payment_proof_url' => $this->resolveProofUrl($uploadedPath),
//                 ],
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             if ($uploadedPath) {
//                 try {
//                     Storage::disk($this->resolveDisk())->delete($uploadedPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses pembayaran KBD: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/expenses/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'kbd_no'       => 'nullable|string|max:50',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'payment_code' => 'nullable|exists:accounts,code',
//             'paid_at'      => 'nullable|date',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         $amount    = (float) $validated['amount'];
//         $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//         $pph       = (float) ($validated['pph_amount'] ?? 0);
//         $netAmount = $amount + $ppn - $pph;

//         if ($netAmount < 0) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $expense = Expense::lockForUpdate()->findOrFail($id);
//             $isPaid  = $expense->status === 'Lunas';

//             $kbdNo = array_key_exists('kbd_no', $validated)
//                 ? trim((string) ($validated['kbd_no'] ?? ''))
//                 : trim((string) ($expense->kbd_no ?? ''));
//             $refNo = trim((string) ($validated['reference_no'] ?? ''));

//             if ($kbdNo === '' && $refNo !== '' && stripos($refNo, 'KBD') !== false) {
//                 $kbdNo = $refNo;
//             }

//             $effectivePaymentCode = $isPaid
//                 ? ($validated['payment_code'] ?: $expense->payment_code)
//                 : null;
//             $effectivePaidAt = $isPaid
//                 ? ($validated['paid_at'] ?: ($expense->paid_at ?: $validated['date']))
//                 : null;

//             $expense->update([
//                 'date'         => $validated['date'],
//                 'kbd_no'       => $kbdNo !== '' ? $kbdNo : null,
//                 'reference_no' => $refNo,
//                 'contact_id'   => $validated['contact_id'] ?? null,
//                 'account_code' => $validated['account_code'],
//                 'payment_code' => $effectivePaymentCode,
//                 'paid_at'      => $effectivePaidAt,
//                 'amount'       => $amount,
//                 'ppn_amount'   => $ppn,
//                 'pph_amount'   => $pph,
//                 'description'  => $validated['description'],
//             ]);

//             // Rebuild jurnal hanya jika sudah Lunas (hapus juga jejak PAY-EXP lama jika ada)
//             $this->deleteExpenseJournals((int) $expense->id);

//             if ($isPaid && !empty($effectivePaymentCode)) {
//                 $jDesc = 'Biaya: ' . $validated['description'];
//                 if ($kbdNo !== '') {
//                     $jDesc .= " (KBD: {$kbdNo})";
//                 } elseif ($refNo !== '') {
//                     $jDesc .= " (Ref: {$refNo})";
//                 }

//                 $journalDate = $effectivePaidAt ?: $validated['date'];
//                 $journalCode = 'EXP-' . Carbon::parse($journalDate)->format('Ymd') . '-' . $expense->id;

//                 $journal = Journal::create([
//                     'date'         => $journalDate,
//                     'description'  => $jDesc,
//                     'reference_no' => $journalCode,
//                 ]);

//                 $entries = $this->buildExpenseEntries(
//                     $journal->id,
//                     $validated['account_code'],
//                     $amount,
//                     $ppn,
//                     $pph,
//                     $effectivePaymentCode
//                 );

//                 JournalEntry::insert($entries);
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             $fresh = $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan jurnal akuntansinya berhasil diperbarui.',
//                 'data'    => $this->formatExpense($fresh),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     private function resolveDisk(): string
//     {
//         $s3Bucket = config('filesystems.disks.s3.bucket');
//         return !empty($s3Bucket) ? 's3' : 'public';
//     }

//     private function resolveProofUrl(?string $path): ?string
//     {
//         if (!$path) {
//             return null;
//         }
//         if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
//             return $path;
//         }
//         try {
//             return Storage::disk($this->resolveDisk())->url($path);
//         } catch (\Throwable $e) {
//             return $path;
//         }
//     }

//     private function formatExpense(Expense $exp): array
//     {
//         $arr                      = $exp->toArray();
//         $arr['amount']            = (float) ($exp->amount ?? 0);
//         $arr['ppn_amount']        = (float) ($exp->ppn_amount ?? 0);
//         $arr['pph_amount']        = (float) ($exp->pph_amount ?? 0);
//         $arr['payment_proof_url'] = $this->resolveProofUrl($exp->payment_proof);
//         return $arr;
//     }

//     /**
//      * Cari akun kewajiban penampung (Hutang Biaya / Hutang Usaha) untuk jurnal akrual Tahap 1.
//      */
//     private function findPayableAccount(): ?Account
//     {
//         return Account::where('is_header', false)
//             ->where(function ($q) {
//                 $q->where('name', 'LIKE', '%Hutang Biaya%')
//                     ->orWhere('name', 'LIKE', '%Beban Yang Masih Harus Dibayar%');
//             })
//             ->orderBy('code', 'asc')
//             ->first(['code', 'name'])
//             ?? Account::where('is_header', false)
//                 ->where('code', 'LIKE', '31%')
//                 ->orderBy('code', 'asc')
//                 ->first(['code', 'name'])
//             ?? Account::where('is_header', false)
//                 ->where('code', 'LIKE', '3%')
//                 ->orderBy('code', 'asc')
//                 ->first(['code', 'name']);
//     }

//     private function buildAccrualEntries(
//         int $journalId,
//         string $expenseAccountCode,
//         float $amount,
//         float $ppn,
//         float $pph,
//         string $creditAccountCode
//     ): array {
//         $netAmount = $amount + $ppn - $pph;

//         $entries = [
//             [
//                 'journal_id'   => $journalId,
//                 'account_code' => $expenseAccountCode,
//                 'debit'        => $amount,
//                 'credit'       => 0,
//             ],
//         ];

//         if ($ppn > 0) {
//             $ppnAcc = Account::where('is_header', false)
//                 ->where('name', 'LIKE', '%PPN Masukan%')
//                 ->first(['code']);

//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $ppnAcc ? $ppnAcc->code : $expenseAccountCode,
//                 'debit'        => $ppn,
//                 'credit'       => 0,
//             ];
//         }

//         if ($pph > 0) {
//             $pphAcc = Account::where('is_header', false)
//                 ->where('name', 'LIKE', '%PPh%')
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '3%')->orWhere('code', 'LIKE', '2%');
//                 })
//                 ->first(['code']);

//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $pphAcc ? $pphAcc->code : $creditAccountCode,
//                 'debit'        => 0,
//                 'credit'       => $pph,
//             ];
//         }

//         if ($netAmount > 0) {
//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $creditAccountCode,
//                 'debit'        => 0,
//                 'credit'       => $netAmount,
//             ];
//         }

//         return $entries;
//     }

//     /**
//      * Eksekusi pembayaran + simpan path bukti bayar + jurnal pelunasan untuk 1 Expense.
//      */
//     // private function settleSingleExpense(
//     //     Expense $expense,
//     //     string $paymentCode,
//     //     string $paidAt,
//     //     string $payableAccountCode,
//     //     ?string $paymentProofPath = null
//     // ): float {
//     //     $netAmount = (float) $expense->amount + (float) ($expense->ppn_amount ?? 0) - (float) ($expense->pph_amount ?? 0);

//     //     $updateData = [
//     //         'payment_code' => $paymentCode,
//     //         'status'       => 'Lunas',
//     //         'paid_at'      => $paidAt,
//     //     ];

//     //     if ($paymentProofPath !== null && $paymentProofPath !== '') {
//     //         $updateData['payment_proof'] = $paymentProofPath;
//     //     }

//     //     $expense->update($updateData);

//     //     if ($netAmount > 0) {
//     //         $payDesc = 'Pembayaran Biaya: ' . $expense->description;
//     //         if (!empty($expense->kbd_no)) {
//     //             $payDesc .= ' (KBD: ' . $expense->kbd_no . ')';
//     //         } elseif (!empty($expense->reference_no)) {
//     //             $payDesc .= ' (Ref: ' . $expense->reference_no . ')';
//     //         }

//     //         $payJournalCode = 'PAY-EXP-' . Carbon::parse($paidAt)->format('Ymd') . '-' . $expense->id;
//     //         $payJournal     = Journal::create([
//     //             'date'         => $paidAt,
//     //             'description'  => $payDesc,
//     //             'reference_no' => $payJournalCode,
//     //         ]);

//     //         JournalEntry::insert([
//     //             [
//     //                 'journal_id'   => $payJournal->id,
//     //                 'account_code' => $payableAccountCode,
//     //                 'debit'        => $netAmount,
//     //                 'credit'       => 0,
//     //             ],
//     //             [
//     //                 'journal_id'   => $payJournal->id,
//     //                 'account_code' => $paymentCode,
//     //                 'debit'        => 0,
//     //                 'credit'       => $netAmount,
//     //             ],
//     //         ]);
//     //     }

//     //     return max(0, $netAmount);
//     // }

//     // GET /api/web/expenses?start_date=...&end_date=...
//     public function index(Request $request): JsonResponse
//     {
//         $startDate = (string) $request->query('start_date', '');
//         $endDate   = (string) $request->query('end_date', '');
//         $key       = $this->cacheKey('index_' . md5($startDate . '|' . $endDate));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($startDate, $endDate) {
//             $query = Expense::with([
//                 'contact:id,name',
//                 'account:code,name',
//                 'paymentAccount:code,name',
//             ]);

//             if ($startDate !== '') {
//                 $query->where('date', '>=', $startDate);
//             }
//             if ($endDate !== '') {
//                 $nextDay = Carbon::parse($endDate)->addDay()->toDateString();
//                 $query->where('date', '<', $nextDay);
//             }

//             $expenses = $query->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get([
//                     'id',
//                     'date',
//                     'kbd_no',
//                     'reference_no',
//                     'contact_id',
//                     'account_code',
//                     'payment_code',
//                     'status',
//                     'paid_at',
//                     'payment_proof',
//                     'amount',
//                     'ppn_amount',
//                     'pph_amount',
//                     'description',
//                 ])
//                 ->map(fn($exp) => $this->formatExpense($exp))
//                 ->values();

//             $contacts = Contact::orderBy('name', 'asc')->get(['id', 'name']);

//             $accounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '7%')
//                         ->orWhere('code', 'LIKE', '10%')
//                         ->orWhere('code', 'LIKE', '11%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $expenseAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '7'))
//                 ->values();

//             $paymentAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
//                 ->values();

//             return [
//                 'expenses'        => $expenses,
//                 'contacts'        => $contacts,
//                 'expenseAccounts' => $expenseAccounts,
//                 'paymentAccounts' => $paymentAccounts,
//                 'startDate'       => $startDate !== '' ? $startDate : null,
//                 'endDate'         => $endDate !== '' ? $endDate : null,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // TAHAP 1: POST /api/web/expenses (Catat Beban Debit -> Status Menunggu Pembayaran)
//     // public function store(Request $request): JsonResponse
//     // {
//     //     $validated = $request->validate([
//     //         'date'         => 'required|date',
//     //         'kbd_no'       => 'nullable|string|max:50',
//     //         'reference_no' => 'nullable|string|max:50',
//     //         'contact_id'   => 'nullable|exists:contacts,id',
//     //         'account_code' => 'required|exists:accounts,code',
//     //         'amount'       => 'required|numeric|min:1',
//     //         'ppn_amount'   => 'nullable|numeric|min:0',
//     //         'pph_amount'   => 'nullable|numeric|min:0',
//     //         'description'  => 'required|string',
//     //     ]);

//     //     $amount    = (float) $validated['amount'];
//     //     $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//     //     $pph       = (float) ($validated['pph_amount'] ?? 0);
//     //     $netAmount = $amount + $ppn - $pph;

//     //     if ($netAmount < 0) {
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
//     //         ], 422);
//     //     }

//     //     $payableAcc = $this->findPayableAccount();
//     //     if (!$payableAcc) {
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Akun Hutang Biaya / Hutang Usaha (31x / 3x) belum ditemukan di CoA.',
//     //         ], 422);
//     //     }

//     //     $kbdNo = trim((string) ($validated['kbd_no'] ?? ''));
//     //     $refNo = trim((string) ($validated['reference_no'] ?? ''));
//     //     if ($kbdNo === '' && $refNo !== '' && stripos($refNo, 'KBD') !== false) {
//     //         $kbdNo = $refNo;
//     //     }

//     //     DB::beginTransaction();
//     //     try {
//     //         $expense = Expense::create([
//     //             'date'          => $validated['date'],
//     //             'kbd_no'        => $kbdNo !== '' ? $kbdNo : null,
//     //             'reference_no'  => $refNo,
//     //             'contact_id'    => $validated['contact_id'] ?? null,
//     //             'account_code'  => $validated['account_code'],
//     //             'payment_code'  => null,
//     //             'status'        => 'Belum Dibayar',
//     //             'paid_at'       => null,
//     //             'payment_proof' => null,
//     //             'amount'        => $amount,
//     //             'ppn_amount'    => $ppn,
//     //             'pph_amount'    => $pph,
//     //             'description'   => $validated['description'],
//     //         ]);

//     //         $jDesc = 'Biaya (Menunggu Pembayaran): ' . $validated['description'];
//     //         if ($kbdNo !== '') {
//     //             $jDesc .= " (KBD: {$kbdNo})";
//     //         } elseif ($refNo !== '') {
//     //             $jDesc .= " (Ref: {$refNo})";
//     //         }

//     //         $journalCode = 'EXP-' . Carbon::parse($validated['date'])->format('Ymd') . '-' . $expense->id;
//     //         $journal     = Journal::create([
//     //             'date'         => $validated['date'],
//     //             'description'  => $jDesc,
//     //             'reference_no' => $journalCode,
//     //         ]);

//     //         $entries = $this->buildAccrualEntries(
//     //             $journal->id,
//     //             $validated['account_code'],
//     //             $amount,
//     //             $ppn,
//     //             $pph,
//     //             $payableAcc->code
//     //         );

//     //         JournalEntry::insert($entries);

//     //         DB::commit();
//     //         $this->clearRelatedCaches();

//     //         $expense->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//     //         return response()->json([
//     //             'status'  => 'success',
//     //             'message' => 'Biaya berhasil dicatat (Menunggu Pembayaran). Jurnal beban telah terbentuk.',
//     //             'data'    => $this->formatExpense($expense),
//     //         ], 201);
//     //     } catch (\Exception $e) {
//     //         DB::rollBack();
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Gagal mencatat pengeluaran biaya: ' . $e->getMessage(),
//     //         ], 500);
//     //     }
//     // }

//     // TAHAP 2 (SATUAN): POST /api/web/expenses/{id}/pay (dengan Upload Bukti Bayar)
//     // public function pay(Request $request, int $id): JsonResponse
//     // {
//     //     $validated = $request->validate([
//     //         'payment_code'  => 'required|exists:accounts,code',
//     //         'paid_at'       => 'required|date',
//     //         'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
//     //     ]);

//     //     $payableAcc = $this->findPayableAccount();
//     //     if (!$payableAcc) {
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Akun Hutang Biaya / Hutang Usaha (31x / 3x) belum ditemukan di CoA.',
//     //         ], 422);
//     //     }

//     //     $uploadedPath = null;

//     //     DB::beginTransaction();
//     //     try {
//     //         $expense = Expense::lockForUpdate()->findOrFail($id);

//     //         if ($expense->status === 'Lunas') {
//     //             DB::rollBack();
//     //             return response()->json([
//     //                 'status'  => 'error',
//     //                 'message' => 'Pengeluaran biaya ini sudah berstatus Lunas.',
//     //             ], 422);
//     //         }

//     //         if ($request->hasFile('payment_proof')) {
//     //             $disk = $this->resolveDisk();
//     //             $uploadedPath = $disk === 's3'
//     //                 ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
//     //                 : $request->file('payment_proof')->store('expense_payment_proofs', 'public');
//     //         }

//     //         $bankAcc = Account::where('code', $validated['payment_code'])->first(['code', 'name']);

//     //         $this->settleSingleExpense(
//     //             $expense,
//     //             $validated['payment_code'],
//     //             $validated['paid_at'],
//     //             $payableAcc->code,
//     //             $uploadedPath
//     //         );

//     //         DB::commit();
//     //         $this->clearRelatedCaches();

//     //         $bankName = $bankAcc ? $bankAcc->name : $validated['payment_code'];
//     //         $fresh    = $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//     //         return response()->json([
//     //             'status'  => 'success',
//     //             'message' => "Pembayaran biaya berhasil dicatat via {$bankName} (Lunas)!",
//     //             'data'    => $this->formatExpense($fresh),
//     //         ]);
//     //     } catch (\Exception $e) {
//     //         DB::rollBack();
//     //         if ($uploadedPath) {
//     //             try {
//     //                 Storage::disk($this->resolveDisk())->delete($uploadedPath);
//     //             } catch (\Throwable $ignore) {
//     //             }
//     //         }
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Gagal memproses pembayaran biaya: ' . $e->getMessage(),
//     //         ], 500);
//     //     }
//     // }

//     // TAHAP 2 (PER NO. KBD SEKALIGUS): POST /api/web/expenses/pay-kbd (dengan Upload Bukti Bayar)
//     // public function payByKbd(Request $request): JsonResponse
//     // {
//     //     $validated = $request->validate([
//     //         'kbd_no'        => 'required|string|max:100',
//     //         'payment_code'  => 'required|exists:accounts,code',
//     //         'paid_at'       => 'required|date',
//     //         'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
//     //     ]);

//     //     $kbdNo      = trim($validated['kbd_no']);
//     //     $payableAcc = $this->findPayableAccount();

//     //     if (!$payableAcc) {
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Akun Hutang Biaya / Hutang Usaha (31x / 3x) belum ditemukan di CoA.',
//     //         ], 422);
//     //     }

//     //     $uploadedPath = null;

//     //     DB::beginTransaction();
//     //     try {
//     //         $unpaidExpenses = Expense::where('kbd_no', $kbdNo)
//     //             ->where(function ($q) {
//     //                 $q->whereNull('status')->orWhere('status', '!=', 'Lunas');
//     //             })
//     //             ->orderBy('date', 'asc')
//     //             ->orderBy('id', 'asc')
//     //             ->lockForUpdate()
//     //             ->get();

//     //         if ($unpaidExpenses->isEmpty()) {
//     //             DB::rollBack();
//     //             return response()->json([
//     //                 'status'  => 'error',
//     //                 'message' => "Tidak ada item biaya yang menunggu pembayaran pada No. KBD {$kbdNo}.",
//     //             ], 422);
//     //         }

//     //         if ($request->hasFile('payment_proof')) {
//     //             $disk = $this->resolveDisk();
//     //             $uploadedPath = $disk === 's3'
//     //                 ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
//     //                 : $request->file('payment_proof')->store('expense_payment_proofs', 'public');
//     //         }

//     //         $bankAcc   = Account::where('code', $validated['payment_code'])->first(['code', 'name']);
//     //         $totalPaid = 0.0;
//     //         $paidCount = 0;

//     //         foreach ($unpaidExpenses as $expense) {
//     //             $totalPaid += $this->settleSingleExpense(
//     //                 $expense,
//     //                 $validated['payment_code'],
//     //                 $validated['paid_at'],
//     //                 $payableAcc->code,
//     //                 $uploadedPath
//     //             );
//     //             $paidCount++;
//     //         }

//     //         DB::commit();
//     //         $this->clearRelatedCaches();

//     //         $bankName  = $bankAcc ? $bankAcc->name : $validated['payment_code'];
//     //         $formatted = number_format($totalPaid, 0, ',', '.');

//     //         return response()->json([
//     //             'status'  => 'success',
//     //             'message' => "Pelunasan KBD {$kbdNo} ({$paidCount} item, Total Rp {$formatted}) berhasil dicatat via {$bankName}!",
//     //             'data'    => [
//     //                 'kbd_no'            => $kbdNo,
//     //                 'paid_count'        => $paidCount,
//     //                 'total_paid'        => $totalPaid,
//     //                 'payment_proof_url' => $this->resolveProofUrl($uploadedPath),
//     //             ],
//     //         ]);
//     //     } catch (\Exception $e) {
//     //         DB::rollBack();
//     //         if ($uploadedPath) {
//     //             try {
//     //                 Storage::disk($this->resolveDisk())->delete($uploadedPath);
//     //             } catch (\Throwable $ignore) {
//     //             }
//     //         }
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Gagal memproses pembayaran KBD: ' . $e->getMessage(),
//     //         ], 500);
//     //     }
//     // }

//     // UPLOAD / GANTI BUKTI BAYAR SUSULAN (SATUAN): POST /api/web/expenses/{id}/upload-proof
//     public function uploadProof(Request $request, int $id): JsonResponse
//     {
//         $request->validate([
//             'payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
//         ]);

//         $uploadedPath = null;

//         DB::beginTransaction();
//         try {
//             $expense = Expense::lockForUpdate()->findOrFail($id);

//             $isPaid = $expense->status === 'Lunas'
//                 || (empty($expense->status) && !empty($expense->payment_code));

//             if (!$isPaid) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Biaya ini belum dilunasi. Gunakan tombol Bayar untuk melunasi sekaligus mengunggah bukti.',
//                 ], 422);
//             }

//             $oldProofPath = $expense->payment_proof;
//             $disk         = $this->resolveDisk();

//             $uploadedPath = $disk === 's3'
//                 ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
//                 : $request->file('payment_proof')->store('expense_payment_proofs', 'public');

//             $expense->update([
//                 'payment_proof' => $uploadedPath,
//             ]);

//             // Hapus file bukti lama jika sudah tidak dipakai item biaya lain
//             if (
//                 $oldProofPath
//                 && $oldProofPath !== $uploadedPath
//                 && !Expense::where('payment_proof', $oldProofPath)->exists()
//             ) {
//                 try {
//                     Storage::disk($disk)->delete($oldProofPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             $fresh = $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Bukti pembayaran berhasil diunggah!',
//                 'data'    => $this->formatExpense($fresh),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             if ($uploadedPath) {
//                 try {
//                     Storage::disk($this->resolveDisk())->delete($uploadedPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mengunggah bukti pembayaran: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // UPLOAD / GANTI BUKTI BAYAR SUSULAN (PER NO. KBD SEKALIGUS): POST /api/web/expenses/upload-proof-kbd
//     public function uploadProofByKbd(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'kbd_no'        => 'required|string|max:100',
//             'payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
//         ]);

//         $kbdNo        = trim($validated['kbd_no']);
//         $uploadedPath = null;

//         DB::beginTransaction();
//         try {
//             $paidExpenses = Expense::where('kbd_no', $kbdNo)
//                 ->where(function ($q) {
//                     $q->where('status', 'Lunas')
//                         ->orWhere(function ($legacy) {
//                             $legacy->whereNull('status')->whereNotNull('payment_code');
//                         });
//                 })
//                 ->lockForUpdate()
//                 ->get();

//             if ($paidExpenses->isEmpty()) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Tidak ada item biaya berstatus Lunas pada No. KBD {$kbdNo}.",
//                 ], 422);
//             }

//             $oldProofPaths = $paidExpenses
//                 ->pluck('payment_proof')
//                 ->filter()
//                 ->unique()
//                 ->values();

//             $disk = $this->resolveDisk();
//             $uploadedPath = $disk === 's3'
//                 ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
//                 : $request->file('payment_proof')->store('expense_payment_proofs', 'public');

//             Expense::whereIn('id', $paidExpenses->pluck('id'))
//                 ->update(['payment_proof' => $uploadedPath]);

//             // Bersihkan file bukti lama yang sudah tidak direferensikan item mana pun
//             foreach ($oldProofPaths as $oldPath) {
//                 if ($oldPath !== $uploadedPath && !Expense::where('payment_proof', $oldPath)->exists()) {
//                     try {
//                         Storage::disk($disk)->delete($oldPath);
//                     } catch (\Throwable $ignore) {
//                     }
//                 }
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             $updatedCount = $paidExpenses->count();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Bukti pembayaran untuk KBD {$kbdNo} ({$updatedCount} item Lunas) berhasil diunggah!",
//                 'data'    => [
//                     'kbd_no'            => $kbdNo,
//                     'updated_count'     => $updatedCount,
//                     'payment_proof_url' => $this->resolveProofUrl($uploadedPath),
//                 ],
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             if ($uploadedPath) {
//                 try {
//                     Storage::disk($this->resolveDisk())->delete($uploadedPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mengunggah bukti pembayaran KBD: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/expenses/{id}
//     // public function update(Request $request, int $id): JsonResponse
//     // {
//     //     $validated = $request->validate([
//     //         'date'         => 'required|date',
//     //         'kbd_no'       => 'nullable|string|max:50',
//     //         'reference_no' => 'nullable|string|max:50',
//     //         'contact_id'   => 'nullable|exists:contacts,id',
//     //         'account_code' => 'required|exists:accounts,code',
//     //         'payment_code' => 'nullable|exists:accounts,code',
//     //         'paid_at'      => 'nullable|date',
//     //         'amount'       => 'required|numeric|min:1',
//     //         'ppn_amount'   => 'nullable|numeric|min:0',
//     //         'pph_amount'   => 'nullable|numeric|min:0',
//     //         'description'  => 'required|string',
//     //     ]);

//     //     $amount    = (float) $validated['amount'];
//     //     $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//     //     $pph       = (float) ($validated['pph_amount'] ?? 0);
//     //     $netAmount = $amount + $ppn - $pph;

//     //     if ($netAmount < 0) {
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
//     //         ], 422);
//     //     }

//     //     DB::beginTransaction();
//     //     try {
//     //         $expense = Expense::lockForUpdate()->findOrFail($id);
//     //         $oldDate = Carbon::parse($expense->date)->format('Ymd');
//     //         $isPaid  = $expense->status === 'Lunas';

//     //         $kbdNo = array_key_exists('kbd_no', $validated)
//     //             ? trim((string) ($validated['kbd_no'] ?? ''))
//     //             : trim((string) ($expense->kbd_no ?? ''));
//     //         $refNo = trim((string) ($validated['reference_no'] ?? ''));

//     //         if ($kbdNo === '' && $refNo !== '' && stripos($refNo, 'KBD') !== false) {
//     //             $kbdNo = $refNo;
//     //         }

//     //         $effectivePaymentCode = $isPaid
//     //             ? ($validated['payment_code'] ?: $expense->payment_code)
//     //             : null;
//     //         $effectivePaidAt = $isPaid
//     //             ? ($validated['paid_at'] ?: ($expense->paid_at ?: $validated['date']))
//     //             : null;

//     //         $expense->update([
//     //             'date'         => $validated['date'],
//     //             'kbd_no'       => $kbdNo !== '' ? $kbdNo : null,
//     //             'reference_no' => $refNo,
//     //             'contact_id'   => $validated['contact_id'] ?? null,
//     //             'account_code' => $validated['account_code'],
//     //             'payment_code' => $effectivePaymentCode,
//     //             'paid_at'      => $effectivePaidAt,
//     //             'amount'       => $amount,
//     //             'ppn_amount'   => $ppn,
//     //             'pph_amount'   => $pph,
//     //             'description'  => $validated['description'],
//     //         ]);

//     //         $accrualJournal = Journal::where('reference_no', 'EXP-' . $oldDate . '-' . $expense->id)->first()
//     //             ?? Journal::where('reference_no', 'LIKE', 'EXP-%-' . $expense->id)->first();

//     //         $payJournal = Journal::where('reference_no', 'LIKE', 'PAY-EXP-%-' . $expense->id)->first();
//     //         $payableAcc = $this->findPayableAccount();

//     //         // 1. Perbarui jurnal pengakuan biaya (EXP-...)
//     //         if ($accrualJournal) {
//     //             $isLegacyDirectPaid = $isPaid && !$payJournal && !empty($effectivePaymentCode);
//     //             $creditCodeForExp   = $isLegacyDirectPaid
//     //                 ? $effectivePaymentCode
//     //                 : ($payableAcc ? $payableAcc->code : $effectivePaymentCode);

//     //             $jDesc = ($isPaid ? 'Biaya: ' : 'Biaya (Menunggu Pembayaran): ') . $validated['description'];
//     //             if ($kbdNo !== '') {
//     //                 $jDesc .= " (KBD: {$kbdNo})";
//     //             } elseif ($refNo !== '') {
//     //                 $jDesc .= " (Ref: {$refNo})";
//     //             }

//     //             $accrualJournal->update([
//     //                 'date'        => $validated['date'],
//     //                 'description' => $jDesc,
//     //             ]);
//     //             JournalEntry::where('journal_id', $accrualJournal->id)->delete();

//     //             if ($creditCodeForExp) {
//     //                 $entries = $this->buildAccrualEntries(
//     //                     $accrualJournal->id,
//     //                     $validated['account_code'],
//     //                     $amount,
//     //                     $ppn,
//     //                     $pph,
//     //                     $creditCodeForExp
//     //                 );
//     //                 JournalEntry::insert($entries);
//     //             }
//     //         }

//     //         // 2. Perbarui jurnal pelunasan (PAY-EXP-...) jika sudah berstatus Lunas
//     //         if ($payJournal && $isPaid && $payableAcc && !empty($effectivePaymentCode)) {
//     //             $payDesc = 'Pembayaran Biaya: ' . $validated['description'];
//     //             if ($kbdNo !== '') {
//     //                 $payDesc .= " (KBD: {$kbdNo})";
//     //             } elseif ($refNo !== '') {
//     //                 $payDesc .= " (Ref: {$refNo})";
//     //             }

//     //             $payJournal->update([
//     //                 'date'        => $effectivePaidAt,
//     //                 'description' => $payDesc,
//     //             ]);
//     //             JournalEntry::where('journal_id', $payJournal->id)->delete();

//     //             if ($netAmount > 0) {
//     //                 JournalEntry::insert([
//     //                     [
//     //                         'journal_id'   => $payJournal->id,
//     //                         'account_code' => $payableAcc->code,
//     //                         'debit'        => $netAmount,
//     //                         'credit'       => 0,
//     //                     ],
//     //                     [
//     //                         'journal_id'   => $payJournal->id,
//     //                         'account_code' => $effectivePaymentCode,
//     //                         'debit'        => 0,
//     //                         'credit'       => $netAmount,
//     //                     ],
//     //                 ]);
//     //             }
//     //         }

//     //         DB::commit();
//     //         $this->clearRelatedCaches();

//     //         $fresh = $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//     //         return response()->json([
//     //             'status'  => 'success',
//     //             'message' => 'Catatan biaya dan jurnal akuntansinya berhasil diperbarui.',
//     //             'data'    => $this->formatExpense($fresh),
//     //         ]);
//     //     } catch (\Exception $e) {
//     //         DB::rollBack();
//     //         return response()->json([
//     //             'status'  => 'error',
//     //             'message' => 'Gagal memperbarui catatan biaya: ' . $e->getMessage(),
//     //         ], 500);
//     //     }
//     // }

//     // DELETE /api/web/expenses/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         DB::beginTransaction();
//         try {
//             $expense   = Expense::findOrFail($id);
//             $oldDate   = Carbon::parse($expense->date)->format('Ymd');
//             $proofPath = $expense->payment_proof;

//             $journals = Journal::where('reference_no', 'EXP-' . $oldDate . '-' . $expense->id)
//                 ->orWhere('reference_no', 'LIKE', 'EXP-%-' . $expense->id)
//                 ->orWhere('reference_no', 'LIKE', 'PAY-EXP-%-' . $expense->id)
//                 ->get();

//             foreach ($journals as $journal) {
//                 JournalEntry::where('journal_id', $journal->id)->delete();
//                 $journal->delete();
//             }

//             $expense->delete();

//             // Hapus file bukti bayar dari storage hanya jika tidak dipakai item KBD lainnya
//             if ($proofPath && !Expense::where('payment_proof', $proofPath)->exists()) {
//                 try {
//                     Storage::disk($this->resolveDisk())->delete($proofPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan seluruh jurnal terkait berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // --- LOGIKA KBD (Anggaran Dana) ---
//     private function generateKbdNumber(): string
//     {
//         $now   = Carbon::now();
//         $month = $now->month;
//         $year  = $now->year;

//         $romanMonths = [
//             1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
//             7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
//         ];
//         $suffix = "/KBD-BMP/{$romanMonths[$month]}/{$year}";

//         $existingKbds = Expense::whereNotNull('kbd_no')
//             ->where('kbd_no', 'LIKE', '%' . $suffix)
//             ->distinct()
//             ->pluck('kbd_no');

//         $maxSeq = 0;
//         foreach ($existingKbds as $code) {
//             $parts = explode('/', (string) $code);
//             if (isset($parts[0]) && is_numeric($parts[0])) {
//                 $seq = (int) $parts[0];
//                 if ($seq > $maxSeq) {
//                     $maxSeq = $seq;
//                 }
//             }
//         }

//         $seqStr = str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);

//         return "{$seqStr}{$suffix}";
//     }

//     // GET /api/web/expenses/export-kbd?ids=1,2&format=csv|json
//     // atau GET /api/web/expenses/export-kbd?kbd_no=001/KBD-BMP/XII/2026&format=csv|json
//     public function exportKbd(Request $request)
//     {
//         $kbdNoParam = trim((string) $request->query('kbd_no', ''));
//         $rawIds     = (string) $request->query('ids', '');
//         $ids        = array_values(array_filter(explode(',', $rawIds), fn($v) => is_numeric($v)));
//         $format     = $request->query('format', 'json');

//         $cols = [
//             'id',
//             'date',
//             'kbd_no',
//             'reference_no',
//             'account_code',
//             'payment_code',
//             'status',
//             'paid_at',
//             'payment_proof',
//             'amount',
//             'ppn_amount',
//             'pph_amount',
//             'description',
//         ];

//         if ($kbdNoParam !== '') {
//             $expenses = Expense::where('kbd_no', $kbdNoParam)
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->get($cols);

//             if ($expenses->isEmpty()) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Data pengeluaran untuk No. KBD {$kbdNoParam} tidak ditemukan.",
//                 ], 404);
//             }

//             $kbdNo = $kbdNoParam;
//         } else {
//             if (empty($ids)) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//                 ], 422);
//             }

//             $expenses = Expense::whereIn('id', $ids)
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->get($cols);

//             if ($expenses->isEmpty()) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//                 ], 422);
//             }

//             $kbdNo = $expenses
//                 ->pluck('kbd_no')
//                 ->map(fn($v) => trim((string) $v))
//                 ->first(fn($v) => $v !== '');

//             if (!$kbdNo) {
//                 $manualKbd = $expenses
//                     ->pluck('reference_no')
//                     ->map(fn($v) => trim((string) $v))
//                     ->first(fn($v) => $v !== '' && stripos($v, 'KBD') !== false);

//                 $kbdNo = $manualKbd ?: $this->generateKbdNumber();
//             }

//             $needsSync = $expenses->contains(
//                 fn($e) => trim((string) ($e->kbd_no ?? '')) !== $kbdNo
//             );

//             if ($needsSync) {
//                 Expense::whereIn('id', $ids)->update(['kbd_no' => $kbdNo]);
//                 $expenses->each(fn($e) => $e->kbd_no = $kbdNo);
//                 $this->clearRelatedCaches();
//             }
//         }

//         $total = (float) $expenses->sum(function ($exp) {
//             return (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//         });

//         $user        = $request->user() ?? Auth::user();
//         $creatorName = $user?->full_name ?: ($user?->name ?? 'Nita');
//         Carbon::setLocale('id');
//         $dateStr     = Carbon::now()->translatedFormat('d F Y');
//         $reportTitle = 'ANGGARAN DANA';

//         if ($format === 'csv') {
//             $safeKbdFile = str_replace('/', '-', $kbdNo);
//             $headers     = [
//                 'Content-type'        => 'text/csv',
//                 'Content-Disposition' => "attachment; filename=KBD_{$safeKbdFile}.csv",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($expenses, $kbdNo, $total, $dateStr, $creatorName, $reportTitle) {
//                 $file = fopen('php://output', 'w');
//                 fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
//                 fputcsv($file, [$reportTitle]);
//                 fputcsv($file, ['No. ' . $kbdNo]);
//                 fputcsv($file, []);
//                 fputcsv($file, ['Keperluan :']);

//                 $i = 1;
//                 foreach ($expenses as $exp) {
//                     $netPaid = (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//                     fputcsv($file, [$i++, $exp->description, 'Rp', $netPaid]);
//                 }

//                 fputcsv($file, []);
//                 fputcsv($file, ['', 'TOTAL', 'Rp', $total]);
//                 fputcsv($file, []);

//                 fputcsv($file, ['Surabaya, ' . $dateStr]);
//                 fputcsv($file, ['Dibuat Oleh', 'Finance', 'Mengetahui']);
//                 fputcsv($file, []);
//                 fputcsv($file, []);
//                 fputcsv($file, [$creatorName, 'Melisa', 'Reynold Tomy Harijanto']);
//                 fclose($file);
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'expenses'    => $expenses->map(fn($e) => $this->formatExpense($e))->values(),
//                 'kbdNo'       => $kbdNo,
//                 'total'       => $total,
//                 'dateStr'     => $dateStr,
//                 'creatorName' => $creatorName,
//                 'reportTitle' => $reportTitle,
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\AuditLog;
// use App\Models\CompanySetting;
// use App\Models\Contact;
// use App\Models\Expense;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Storage;

// class ExpenseController extends Controller
// {
//     private const MODULE_NAME   = 'Biaya';
//     private const CACHE_VER_KEY = 'api_web_expenses_ver';

//     private function expensePermissions(): array
//     {
//         return [
//             'can_create' => CompanySetting::canAction('C', self::MODULE_NAME),
//             'can_read'   => CompanySetting::canAction('R', self::MODULE_NAME),
//             'can_update' => CompanySetting::canAction('U', self::MODULE_NAME),
//             'can_delete' => CompanySetting::canAction('D', self::MODULE_NAME),
//         ];
//     }

//     private function denyUnless(array|string $actions, string $message): ?JsonResponse
//     {
//         foreach ((array) $actions as $action) {
//             if (CompanySetting::canAction($action, self::MODULE_NAME)) {
//                 return null;
//             }
//         }

//         return response()->json([
//             'status'  => 'error',
//             'message' => $message,
//         ], 403);
//     }

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_expenses_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
//         Cache::put('api_web_journals_ver', (int) Cache::get('api_web_journals_ver', 1) + 1, now()->addDays(7));
//         if (Cache::has('api_web_accounts_ver')) {
//             Cache::put('api_web_accounts_ver', (int) Cache::get('api_web_accounts_ver', 1) + 1, now()->addDays(7));
//         }
//         Cache::forget('api_web_accounts_coa_v1');
//         Cache::forget('api_web_dashboard_v2');
//     }

//     private function resolveDisk(): string
//     {
//         $s3Bucket = config('filesystems.disks.s3.bucket');
//         return !empty($s3Bucket) ? 's3' : 'public';
//     }

//     private function resolveProofUrl(?string $path): ?string
//     {
//         if (!$path) {
//             return null;
//         }
//         if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
//             return $path;
//         }
//         try {
//             return Storage::disk($this->resolveDisk())->url($path);
//         } catch (\Throwable $e) {
//             return $path;
//         }
//     }

//     private function formatExpense(Expense $exp): array
//     {
//         $arr                      = $exp->toArray();
//         $arr['amount']            = (float) ($exp->amount ?? 0);
//         $arr['ppn_amount']        = (float) ($exp->ppn_amount ?? 0);
//         $arr['pph_amount']        = (float) ($exp->pph_amount ?? 0);
//         $arr['payment_proof_url'] = $this->resolveProofUrl($exp->payment_proof);
//         return $arr;
//     }

//     /**
//      * Susun baris jurnal langsung: Debit Beban (7xx) + PPN Masukan / Kredit PPh + Kas/Bank (10x/11x).
//      */
//     private function buildExpenseEntries(
//         int $journalId,
//         string $expenseAccountCode,
//         float $amount,
//         float $ppn,
//         float $pph,
//         string $paymentAccountCode
//     ): array {
//         $netAmount = $amount + $ppn - $pph;

//         $entries = [
//             [
//                 'journal_id'   => $journalId,
//                 'account_code' => $expenseAccountCode,
//                 'debit'        => $amount,
//                 'credit'       => 0,
//             ],
//         ];

//         if ($ppn > 0) {
//             $ppnAcc = Account::where('is_header', false)
//                 ->where('name', 'LIKE', '%PPN Masukan%')
//                 ->first(['code']);

//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $ppnAcc ? $ppnAcc->code : $expenseAccountCode,
//                 'debit'        => $ppn,
//                 'credit'       => 0,
//             ];
//         }

//         if ($pph > 0) {
//             $pphAcc = Account::where('is_header', false)
//                 ->where('name', 'LIKE', '%PPh%')
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '3%')->orWhere('code', 'LIKE', '2%');
//                 })
//                 ->first(['code']);

//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $pphAcc ? $pphAcc->code : $paymentAccountCode,
//                 'debit'        => 0,
//                 'credit'       => $pph,
//             ];
//         }

//         if ($netAmount > 0) {
//             $entries[] = [
//                 'journal_id'   => $journalId,
//                 'account_code' => $paymentAccountCode,
//                 'debit'        => 0,
//                 'credit'       => $netAmount,
//             ];
//         }

//         return $entries;
//     }

//     /**
//      * Hapus jurnal lama milik Expense terkait (baik EXP-... maupun PAY-EXP-... versi akrual lama).
//      */
//     private function deleteExpenseJournals(int $expenseId): void
//     {
//         $journals = Journal::where('reference_no', 'LIKE', 'EXP-%-' . $expenseId)
//             ->orWhere('reference_no', 'LIKE', 'PAY-EXP-%-' . $expenseId)
//             ->get(['id']);

//         foreach ($journals as $journal) {
//             JournalEntry::where('journal_id', $journal->id)->delete();
//             $journal->delete();
//         }
//     }

//     /**
//      * Eksekusi pelunasan 1 Expense -> 1 Jurnal langsung (Debit 7xx Beban / Kredit 10x-11x Kas & Bank).
//      */
//     private function settleSingleExpense(
//         Expense $expense,
//         string $paymentCode,
//         string $paidAt,
//         ?string $paymentProofPath = null
//     ): float {
//         $amount    = (float) $expense->amount;
//         $ppn       = (float) ($expense->ppn_amount ?? 0);
//         $pph       = (float) ($expense->pph_amount ?? 0);
//         $netAmount = $amount + $ppn - $pph;

//         $updateData = [
//             'payment_code' => $paymentCode,
//             'status'       => 'Lunas',
//             'paid_at'      => $paidAt,
//         ];

//         if ($paymentProofPath !== null && $paymentProofPath !== '') {
//             $updateData['payment_proof'] = $paymentProofPath;
//         }

//         $expense->update($updateData);

//         $this->deleteExpenseJournals((int) $expense->id);

//         if ($amount > 0) {
//             $jDesc = 'Biaya: ' . $expense->description;
//             if (!empty($expense->kbd_no)) {
//                 $jDesc .= ' (KBD: ' . $expense->kbd_no . ')';
//             } elseif (!empty($expense->reference_no)) {
//                 $jDesc .= ' (Ref: ' . $expense->reference_no . ')';
//             }

//             $journalCode = 'EXP-' . Carbon::parse($paidAt)->format('Ymd') . '-' . $expense->id;
//             $journal     = Journal::create([
//                 'date'         => $paidAt,
//                 'description'  => $jDesc,
//                 'reference_no' => $journalCode,
//             ]);

//             $entries = $this->buildExpenseEntries(
//                 $journal->id,
//                 $expense->account_code,
//                 $amount,
//                 $ppn,
//                 $pph,
//                 $paymentCode
//             );

//             JournalEntry::insert($entries);
//         }

//         return max(0, $netAmount);
//     }

//     // GET /api/web/expenses?start_date=...&end_date=...
//     public function index(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat data Biaya.')) {
//             return $denied;
//         }

//         $startDate = (string) $request->query('start_date', '');
//         $endDate   = (string) $request->query('end_date', '');
//         $key       = $this->cacheKey('index_' . md5($startDate . '|' . $endDate));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $payload = Cache::remember($key, now()->addSeconds(60), function () use ($startDate, $endDate) {
//             $query = Expense::with([
//                 'contact:id,name',
//                 'account:code,name',
//                 'paymentAccount:code,name',
//             ]);

//             if ($startDate !== '') {
//                 $query->where('date', '>=', $startDate);
//             }
//             if ($endDate !== '') {
//                 $nextDay = Carbon::parse($endDate)->addDay()->toDateString();
//                 $query->where('date', '<', $nextDay);
//             }

//             $expenses = $query->orderByDesc('date')
//                 ->orderByDesc('id')
//                 ->get([
//                     'id',
//                     'date',
//                     'kbd_no',
//                     'reference_no',
//                     'contact_id',
//                     'account_code',
//                     'payment_code',
//                     'status',
//                     'paid_at',
//                     'payment_proof',
//                     'amount',
//                     'ppn_amount',
//                     'pph_amount',
//                     'description',
//                 ])
//                 ->map(fn($exp) => $this->formatExpense($exp))
//                 ->values();

//             $contacts = Contact::orderBy('name', 'asc')->get(['id', 'name']);

//             $accounts = Account::where('is_header', false)
//                 ->where(function ($q) {
//                     $q->where('code', 'LIKE', '7%')
//                         ->orWhere('code', 'LIKE', '10%')
//                         ->orWhere('code', 'LIKE', '11%');
//                 })
//                 ->orderBy('code', 'asc')
//                 ->get(['code', 'name']);

//             $expenseAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '7'))
//                 ->values();

//             $paymentAccounts = $accounts
//                 ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
//                 ->values();

//             return [
//                 'expenses'        => $expenses,
//                 'contacts'        => $contacts,
//                 'expenseAccounts' => $expenseAccounts,
//                 'paymentAccounts' => $paymentAccounts,
//                 'startDate'       => $startDate !== '' ? $startDate : null,
//                 'endDate'         => $endDate !== '' ? $endDate : null,
//             ];
//         });

//         $payload['permissions'] = $this->expensePermissions();

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // TAHAP 1: POST /api/web/expenses (Catat Pengajuan Biaya -> Menunggu Pembayaran, belum dijurnal)
//     public function store(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin mencatat pengeluaran Biaya.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'kbd_no'       => 'nullable|string|max:50',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         $amount    = (float) $validated['amount'];
//         $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//         $pph       = (float) ($validated['pph_amount'] ?? 0);
//         $netAmount = $amount + $ppn - $pph;

//         if ($netAmount < 0) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
//             ], 422);
//         }

//         $kbdNo = trim((string) ($validated['kbd_no'] ?? ''));
//         $refNo = trim((string) ($validated['reference_no'] ?? ''));
//         if ($kbdNo === '' && $refNo !== '' && stripos($refNo, 'KBD') !== false) {
//             $kbdNo = $refNo;
//         }

//         DB::beginTransaction();
//         try {
//             $expense = Expense::create([
//                 'date'          => $validated['date'],
//                 'kbd_no'        => $kbdNo !== '' ? $kbdNo : null,
//                 'reference_no'  => $refNo,
//                 'contact_id'    => $validated['contact_id'] ?? null,
//                 'account_code'  => $validated['account_code'],
//                 'payment_code'  => null,
//                 'status'        => 'Belum Dibayar',
//                 'paid_at'       => null,
//                 'payment_proof' => null,
//                 'amount'        => $amount,
//                 'ppn_amount'    => $ppn,
//                 'pph_amount'    => $pph,
//                 'description'   => $validated['description'],
//             ]);

//             AuditLog::record(
//                 'TAMBAH',
//                 'Biaya',
//                 'Mencatat biaya: ' . $expense->description . ' (Netto: Rp ' . number_format($netAmount, 0, ',', '.') . ')',
//                 'expenses',
//                 null,
//                 $expense->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             $expense->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Biaya berhasil dicatat (Menunggu Pembayaran). Jurnal akan terbentuk otomatis saat dibayar.',
//                 'data'    => $this->formatExpense($expense),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mencatat pengeluaran biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // TAHAP 2 (SATUAN): POST /api/web/expenses/{id}/pay (Jurnal Debit 7xx / Kredit Kas & Bank)
//     public function pay(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin memproses pembayaran Biaya.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'payment_code'  => 'required|exists:accounts,code',
//             'paid_at'       => 'required|date',
//             'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
//         ]);

//         $uploadedPath = null;

//         DB::beginTransaction();
//         try {
//             $expense = Expense::lockForUpdate()->findOrFail($id);

//             if ($expense->status === 'Lunas') {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Pengeluaran biaya ini sudah berstatus Lunas.',
//                 ], 422);
//             }

//             $oldData = $expense->toArray();

//             if ($request->hasFile('payment_proof')) {
//                 $disk = $this->resolveDisk();
//                 $uploadedPath = $disk === 's3'
//                     ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
//                     : $request->file('payment_proof')->store('expense_payment_proofs', 'public');
//             }

//             $bankAcc = Account::where('code', $validated['payment_code'])->first(['code', 'name']);

//             $netPaid = $this->settleSingleExpense(
//                 $expense,
//                 $validated['payment_code'],
//                 $validated['paid_at'],
//                 $uploadedPath
//             );

//             $bankName = $bankAcc ? $bankAcc->name : $validated['payment_code'];

//             AuditLog::record(
//                 'BAYAR',
//                 'Biaya',
//                 "Melunasi biaya \"{$expense->description}\" sebesar Rp " . number_format($netPaid, 0, ',', '.') . " via {$bankName}",
//                 'expenses',
//                 $oldData,
//                 $expense->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             $fresh = $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Pembayaran biaya berhasil dicatat via {$bankName} (Lunas)!",
//                 'data'    => $this->formatExpense($fresh),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             if ($uploadedPath) {
//                 try {
//                     Storage::disk($this->resolveDisk())->delete($uploadedPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses pembayaran biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // TAHAP 2 (PER NO. KBD SEKALIGUS): POST /api/web/expenses/pay-kbd
//     public function payByKbd(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin melunasi KBD Biaya.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'kbd_no'        => 'required|string|max:100',
//             'payment_code'  => 'required|exists:accounts,code',
//             'paid_at'       => 'required|date',
//             'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
//         ]);

//         $kbdNo        = trim($validated['kbd_no']);
//         $uploadedPath = null;

//         DB::beginTransaction();
//         try {
//             $unpaidExpenses = Expense::where('kbd_no', $kbdNo)
//                 ->where(function ($q) {
//                     $q->whereNull('status')->orWhere('status', '!=', 'Lunas');
//                 })
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->lockForUpdate()
//                 ->get();

//             if ($unpaidExpenses->isEmpty()) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Tidak ada item biaya yang menunggu pembayaran pada No. KBD {$kbdNo}.",
//                 ], 422);
//             }

//             if ($request->hasFile('payment_proof')) {
//                 $disk = $this->resolveDisk();
//                 $uploadedPath = $disk === 's3'
//                     ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
//                     : $request->file('payment_proof')->store('expense_payment_proofs', 'public');
//             }

//             $bankAcc   = Account::where('code', $validated['payment_code'])->first(['code', 'name']);
//             $totalPaid = 0.0;
//             $paidCount = 0;

//             foreach ($unpaidExpenses as $expense) {
//                 $totalPaid += $this->settleSingleExpense(
//                     $expense,
//                     $validated['payment_code'],
//                     $validated['paid_at'],
//                     $uploadedPath
//                 );
//                 $paidCount++;
//             }

//             $bankName  = $bankAcc ? $bankAcc->name : $validated['payment_code'];
//             $formatted = number_format($totalPaid, 0, ',', '.');

//             AuditLog::record(
//                 'BAYAR',
//                 'Biaya',
//                 "Melunasi KBD {$kbdNo} ({$paidCount} item, Total Rp {$formatted}) via {$bankName}",
//                 'expenses',
//                 null,
//                 ['kbd_no' => $kbdNo, 'paid_count' => $paidCount, 'total_paid' => $totalPaid, 'payment_code' => $validated['payment_code']]
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Pelunasan KBD {$kbdNo} ({$paidCount} item, Total Rp {$formatted}) berhasil dicatat via {$bankName}!",
//                 'data'    => [
//                     'kbd_no'            => $kbdNo,
//                     'paid_count'        => $paidCount,
//                     'total_paid'        => $totalPaid,
//                     'payment_proof_url' => $this->resolveProofUrl($uploadedPath),
//                 ],
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             if ($uploadedPath) {
//                 try {
//                     Storage::disk($this->resolveDisk())->delete($uploadedPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memproses pembayaran KBD: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // UPLOAD / GANTI BUKTI BAYAR SUSULAN (SATUAN): POST /api/web/expenses/{id}/upload-proof
//     public function uploadProof(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin mengunggah bukti pembayaran Biaya.')) {
//             return $denied;
//         }

//         $request->validate([
//             'payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
//         ]);

//         $uploadedPath = null;

//         DB::beginTransaction();
//         try {
//             $expense = Expense::lockForUpdate()->findOrFail($id);

//             $isPaid = $expense->status === 'Lunas'
//                 || (empty($expense->status) && !empty($expense->payment_code));

//             if (!$isPaid) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Biaya ini belum dilunasi. Gunakan tombol Bayar untuk melunasi sekaligus mengunggah bukti.',
//                 ], 422);
//             }

//             $oldProofPath = $expense->payment_proof;
//             $disk         = $this->resolveDisk();

//             $uploadedPath = $disk === 's3'
//                 ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
//                 : $request->file('payment_proof')->store('expense_payment_proofs', 'public');

//             $expense->update([
//                 'payment_proof' => $uploadedPath,
//             ]);

//             if (
//                 $oldProofPath
//                 && $oldProofPath !== $uploadedPath
//                 && !Expense::where('payment_proof', $oldProofPath)->exists()
//             ) {
//                 try {
//                     Storage::disk($disk)->delete($oldProofPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }

//             AuditLog::record(
//                 'UBAH',
//                 'Biaya',
//                 "Mengunggah bukti pembayaran untuk biaya \"{$expense->description}\"",
//                 'expenses',
//                 ['payment_proof' => $oldProofPath],
//                 ['payment_proof' => $uploadedPath]
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             $fresh = $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Bukti pembayaran berhasil diunggah!',
//                 'data'    => $this->formatExpense($fresh),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             if ($uploadedPath) {
//                 try {
//                     Storage::disk($this->resolveDisk())->delete($uploadedPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mengunggah bukti pembayaran: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // UPLOAD / GANTI BUKTI BAYAR SUSULAN (PER NO. KBD SEKALIGUS): POST /api/web/expenses/upload-proof-kbd
//     public function uploadProofByKbd(Request $request): JsonResponse
//     {
//         if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin mengunggah bukti pembayaran KBD.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'kbd_no'        => 'required|string|max:100',
//             'payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
//         ]);

//         $kbdNo        = trim($validated['kbd_no']);
//         $uploadedPath = null;

//         DB::beginTransaction();
//         try {
//             $paidExpenses = Expense::where('kbd_no', $kbdNo)
//                 ->where(function ($q) {
//                     $q->where('status', 'Lunas')
//                         ->orWhere(function ($legacy) {
//                             $legacy->whereNull('status')->whereNotNull('payment_code');
//                         });
//                 })
//                 ->lockForUpdate()
//                 ->get();

//             if ($paidExpenses->isEmpty()) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Tidak ada item biaya berstatus Lunas pada No. KBD {$kbdNo}.",
//                 ], 422);
//             }

//             $oldProofPaths = $paidExpenses
//                 ->pluck('payment_proof')
//                 ->filter()
//                 ->unique()
//                 ->values();

//             $disk = $this->resolveDisk();
//             $uploadedPath = $disk === 's3'
//                 ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
//                 : $request->file('payment_proof')->store('expense_payment_proofs', 'public');

//             Expense::whereIn('id', $paidExpenses->pluck('id'))
//                 ->update(['payment_proof' => $uploadedPath]);

//             foreach ($oldProofPaths as $oldPath) {
//                 if ($oldPath !== $uploadedPath && !Expense::where('payment_proof', $oldPath)->exists()) {
//                     try {
//                         Storage::disk($disk)->delete($oldPath);
//                     } catch (\Throwable $ignore) {
//                     }
//                 }
//             }

//             $updatedCount = $paidExpenses->count();

//             AuditLog::record(
//                 'UBAH',
//                 'Biaya',
//                 "Mengunggah bukti pembayaran untuk KBD {$kbdNo} ({$updatedCount} item Lunas)",
//                 'expenses',
//                 null,
//                 ['kbd_no' => $kbdNo, 'updated_count' => $updatedCount, 'payment_proof' => $uploadedPath]
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Bukti pembayaran untuk KBD {$kbdNo} ({$updatedCount} item Lunas) berhasil diunggah!",
//                 'data'    => [
//                     'kbd_no'            => $kbdNo,
//                     'updated_count'     => $updatedCount,
//                     'payment_proof_url' => $this->resolveProofUrl($uploadedPath),
//                 ],
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             if ($uploadedPath) {
//                 try {
//                     Storage::disk($this->resolveDisk())->delete($uploadedPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mengunggah bukti pembayaran KBD: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/expenses/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah catatan Biaya.')) {
//             return $denied;
//         }

//         $validated = $request->validate([
//             'date'         => 'required|date',
//             'kbd_no'       => 'nullable|string|max:50',
//             'reference_no' => 'nullable|string|max:50',
//             'contact_id'   => 'nullable|exists:contacts,id',
//             'account_code' => 'required|exists:accounts,code',
//             'payment_code' => 'nullable|exists:accounts,code',
//             'paid_at'      => 'nullable|date',
//             'amount'       => 'required|numeric|min:1',
//             'ppn_amount'   => 'nullable|numeric|min:0',
//             'pph_amount'   => 'nullable|numeric|min:0',
//             'description'  => 'required|string',
//         ]);

//         $amount    = (float) $validated['amount'];
//         $ppn       = (float) ($validated['ppn_amount'] ?? 0);
//         $pph       = (float) ($validated['pph_amount'] ?? 0);
//         $netAmount = $amount + $ppn - $pph;

//         if ($netAmount < 0) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $expense = Expense::lockForUpdate()->findOrFail($id);
//             $oldData = $expense->toArray();
//             $isPaid  = $expense->status === 'Lunas';

//             $kbdNo = array_key_exists('kbd_no', $validated)
//                 ? trim((string) ($validated['kbd_no'] ?? ''))
//                 : trim((string) ($expense->kbd_no ?? ''));
//             $refNo = trim((string) ($validated['reference_no'] ?? ''));

//             if ($kbdNo === '' && $refNo !== '' && stripos($refNo, 'KBD') !== false) {
//                 $kbdNo = $refNo;
//             }

//             $effectivePaymentCode = $isPaid
//                 ? ($validated['payment_code'] ?: $expense->payment_code)
//                 : null;
//             $effectivePaidAt = $isPaid
//                 ? ($validated['paid_at'] ?: ($expense->paid_at ?: $validated['date']))
//                 : null;

//             $expense->update([
//                 'date'         => $validated['date'],
//                 'kbd_no'       => $kbdNo !== '' ? $kbdNo : null,
//                 'reference_no' => $refNo,
//                 'contact_id'   => $validated['contact_id'] ?? null,
//                 'account_code' => $validated['account_code'],
//                 'payment_code' => $effectivePaymentCode,
//                 'paid_at'      => $effectivePaidAt,
//                 'amount'       => $amount,
//                 'ppn_amount'   => $ppn,
//                 'pph_amount'   => $pph,
//                 'description'  => $validated['description'],
//             ]);

//             // Rebuild jurnal hanya jika sudah Lunas (hapus juga jejak PAY-EXP lama jika ada)
//             $this->deleteExpenseJournals((int) $expense->id);

//             if ($isPaid && !empty($effectivePaymentCode)) {
//                 $jDesc = 'Biaya: ' . $validated['description'];
//                 if ($kbdNo !== '') {
//                     $jDesc .= " (KBD: {$kbdNo})";
//                 } elseif ($refNo !== '') {
//                     $jDesc .= " (Ref: {$refNo})";
//                 }

//                 $journalDate = $effectivePaidAt ?: $validated['date'];
//                 $journalCode = 'EXP-' . Carbon::parse($journalDate)->format('Ymd') . '-' . $expense->id;

//                 $journal = Journal::create([
//                     'date'         => $journalDate,
//                     'description'  => $jDesc,
//                     'reference_no' => $journalCode,
//                 ]);

//                 $entries = $this->buildExpenseEntries(
//                     $journal->id,
//                     $validated['account_code'],
//                     $amount,
//                     $ppn,
//                     $pph,
//                     $effectivePaymentCode
//                 );

//                 JournalEntry::insert($entries);
//             }

//             AuditLog::record(
//                 'UBAH',
//                 'Biaya',
//                 'Memperbarui biaya: ' . $expense->description . ' (Netto: Rp ' . number_format($netAmount, 0, ',', '.') . ')',
//                 'expenses',
//                 $oldData,
//                 $expense->fresh()->toArray()
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             $fresh = $expense->fresh()->load(['contact:id,name', 'account:code,name', 'paymentAccount:code,name']);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan jurnal akuntansinya berhasil diperbarui.',
//                 'data'    => $this->formatExpense($fresh),
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/expenses/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus catatan Biaya.')) {
//             return $denied;
//         }

//         DB::beginTransaction();
//         try {
//             $expense   = Expense::lockForUpdate()->findOrFail($id);
//             $oldData   = $expense->toArray();
//             $oldDate   = Carbon::parse($expense->date)->format('Ymd');
//             $proofPath = $expense->payment_proof;

//             $journals = Journal::where('reference_no', 'EXP-' . $oldDate . '-' . $expense->id)
//                 ->orWhere('reference_no', 'LIKE', 'EXP-%-' . $expense->id)
//                 ->orWhere('reference_no', 'LIKE', 'PAY-EXP-%-' . $expense->id)
//                 ->get();

//             foreach ($journals as $journal) {
//                 JournalEntry::where('journal_id', $journal->id)->delete();
//                 $journal->delete();
//             }

//             $expense->delete();

//             if ($proofPath && !Expense::where('payment_proof', $proofPath)->exists()) {
//                 try {
//                     Storage::disk($this->resolveDisk())->delete($proofPath);
//                 } catch (\Throwable $ignore) {
//                 }
//             }

//             AuditLog::record(
//                 'HAPUS',
//                 'Biaya',
//                 'Menghapus biaya: ' . ($oldData['description'] ?? "#{$id}"),
//                 'expenses',
//                 $oldData,
//                 null
//             );

//             DB::commit();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Catatan biaya dan seluruh jurnal terkait berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus catatan biaya: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // --- LOGIKA KBD (Anggaran Dana) ---
//     private function generateKbdNumber(): string
//     {
//         $now   = Carbon::now();
//         $month = $now->month;
//         $year  = $now->year;

//         $romanMonths = [
//             1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
//             7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
//         ];
//         $suffix = "/KBD-BMP/{$romanMonths[$month]}/{$year}";

//         $existingKbds = Expense::whereNotNull('kbd_no')
//             ->where('kbd_no', 'LIKE', '%' . $suffix)
//             ->distinct()
//             ->pluck('kbd_no');

//         $maxSeq = 0;
//         foreach ($existingKbds as $code) {
//             $parts = explode('/', (string) $code);
//             if (isset($parts[0]) && is_numeric($parts[0])) {
//                 $seq = (int) $parts[0];
//                 if ($seq > $maxSeq) {
//                     $maxSeq = $seq;
//                 }
//             }
//         }

//         $seqStr = str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);

//         return "{$seqStr}{$suffix}";
//     }

//     // GET /api/web/expenses/export-kbd?ids=1,2&format=csv|json
//     // atau GET /api/web/expenses/export-kbd?kbd_no=001/KBD-BMP/XII/2026&format=csv|json
//     public function exportKbd(Request $request)
//     {
//         if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin mencetak/mengekspor KBD Biaya.')) {
//             return $denied;
//         }

//         $kbdNoParam = trim((string) $request->query('kbd_no', ''));
//         $rawIds     = (string) $request->query('ids', '');
//         $ids        = array_values(array_filter(explode(',', $rawIds), fn($v) => is_numeric($v)));
//         $format     = $request->query('format', 'json');

//         $cols = [
//             'id',
//             'date',
//             'kbd_no',
//             'reference_no',
//             'account_code',
//             'payment_code',
//             'status',
//             'paid_at',
//             'payment_proof',
//             'amount',
//             'ppn_amount',
//             'pph_amount',
//             'description',
//         ];

//         if ($kbdNoParam !== '') {
//             $expenses = Expense::where('kbd_no', $kbdNoParam)
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->get($cols);

//             if ($expenses->isEmpty()) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => "Data pengeluaran untuk No. KBD {$kbdNoParam} tidak ditemukan.",
//                 ], 404);
//             }

//             $kbdNo = $kbdNoParam;
//         } else {
//             if (empty($ids)) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//                 ], 422);
//             }

//             $expenses = Expense::whereIn('id', $ids)
//                 ->orderBy('date', 'asc')
//                 ->orderBy('id', 'asc')
//                 ->get($cols);

//             if ($expenses->isEmpty()) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
//                 ], 422);
//             }

//             $kbdNo = $expenses
//                 ->pluck('kbd_no')
//                 ->map(fn($v) => trim((string) $v))
//                 ->first(fn($v) => $v !== '');

//             if (!$kbdNo) {
//                 $manualKbd = $expenses
//                     ->pluck('reference_no')
//                     ->map(fn($v) => trim((string) $v))
//                     ->first(fn($v) => $v !== '' && stripos($v, 'KBD') !== false);

//                 $kbdNo = $manualKbd ?: $this->generateKbdNumber();
//             }

//             $needsSync = $expenses->contains(
//                 fn($e) => trim((string) ($e->kbd_no ?? '')) !== $kbdNo
//             );

//             if ($needsSync && (CompanySetting::canAction('C', self::MODULE_NAME) || CompanySetting::canAction('U', self::MODULE_NAME))) {
//                 Expense::whereIn('id', $ids)->update(['kbd_no' => $kbdNo]);
//                 $expenses->each(fn($e) => $e->kbd_no = $kbdNo);
//                 $this->clearRelatedCaches();
//             }
//         }

//         $total = (float) $expenses->sum(function ($exp) {
//             return (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//         });

//         $user        = $request->user() ?? Auth::user();
//         $creatorName = $user?->full_name ?: ($user?->name ?? 'Nita');
//         Carbon::setLocale('id');
//         $dateStr     = Carbon::now()->translatedFormat('d F Y');
//         $reportTitle = 'ANGGARAN DANA';

//         if ($format === 'csv') {
//             $safeKbdFile = str_replace('/', '-', $kbdNo);
//             $headers     = [
//                 'Content-type'        => 'text/csv',
//                 'Content-Disposition' => "attachment; filename=KBD_{$safeKbdFile}.csv",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($expenses, $kbdNo, $total, $dateStr, $creatorName, $reportTitle) {
//                 $file = fopen('php://output', 'w');
//                 fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
//                 fputcsv($file, [$reportTitle]);
//                 fputcsv($file, ['No. ' . $kbdNo]);
//                 fputcsv($file, []);
//                 fputcsv($file, ['Keperluan :']);

//                 $i = 1;
//                 foreach ($expenses as $exp) {
//                     $netPaid = (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
//                     fputcsv($file, [$i++, $exp->description, 'Rp', $netPaid]);
//                 }

//                 fputcsv($file, []);
//                 fputcsv($file, ['', 'TOTAL', 'Rp', $total]);
//                 fputcsv($file, []);

//                 fputcsv($file, ['Surabaya, ' . $dateStr]);
//                 fputcsv($file, ['Dibuat Oleh', 'Finance', 'Mengetahui']);
//                 fputcsv($file, []);
//                 fputcsv($file, []);
//                 fputcsv($file, [$creatorName, 'Melisa', 'Reynold Tomy Harijanto']);
//                 fclose($file);
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'expenses'    => $expenses->map(fn($e) => $this->formatExpense($e))->values(),
//                 'kbdNo'       => $kbdNo,
//                 'total'       => $total,
//                 'dateStr'     => $dateStr,
//                 'creatorName' => $creatorName,
//                 'reportTitle' => $reportTitle,
//             ],
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\Journal;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    private const MODULE_NAME   = 'Biaya';
    private const CACHE_VER_KEY = 'api_web_expenses_ver';

    private ?bool $hasTaxAccountColumns = null;

    private function supportsTaxAccountColumns(): bool
    {
        if ($this->hasTaxAccountColumns === null) {$this->hasTaxAccountColumns = Schema::hasColumn('expenses', 'ppn_account_code')
                && Schema::hasColumn('expenses', 'pph_account_code');
        }

        return $this->hasTaxAccountColumns;
    }

    private function expensePermissions(): array
    {
        return [
            'can_create' => CompanySetting::canAction('C', self::MODULE_NAME),
            'can_read'   => CompanySetting::canAction('R', self::MODULE_NAME),
            'can_update' => CompanySetting::canAction('U', self::MODULE_NAME),
            'can_delete' => CompanySetting::canAction('D', self::MODULE_NAME),
        ];
    }

    private function denyUnless(array|string $actions, string$message): ?JsonResponse
    {
        foreach ((array) $actions as$action) {
            if (CompanySetting::canAction($action, self::MODULE_NAME)) {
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
        return "api_web_expenses_v{$ver}_{$suffix}";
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

    private function resolveDisk(): string
    {
        $s3Bucket = config('filesystems.disks.s3.bucket');
        return !empty($s3Bucket) ? 's3' : 'public';
    }

    private function resolveProofUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        try {
            return Storage::disk($this->resolveDisk())->url($path);
        } catch (\Throwable $e) {
            return $path;
        }
    }

    private function formatExpense(Expense $exp): array
    {
        $arr                      =$exp->toArray();
        $arr['amount']            = (float) ($exp->amount ?? 0);
        $arr['ppn_amount']        = (float) ($exp->ppn_amount ?? 0);
        $arr['pph_amount']        = (float) ($exp->pph_amount ?? 0);
        $arr['ppn_account_code']  =$exp->ppn_account_code ?? null;
        $arr['pph_account_code']  =$exp->pph_account_code ?? null;
        $arr['payment_proof_url'] = $this->resolveProofUrl($exp->payment_proof);
        return $arr;
    }

    private function expenseRelations(): array
    {
        $relations = [
            'contact:id,name',
            'account:code,name',
            'paymentAccount:code,name',
        ];

        if ($this->supportsTaxAccountColumns()) {
            $relations[] = 'ppnAccount:code,name';$relations[] = 'pphAccount:code,name';
        }

        return $relations;
    }

    /**
     * Tentukan akun PPN secara akurat (prioritas: pilihan user -> PPN Masukan 151 -> Hutang PPN 327).
     * Tidak pernah jatuh ke akun Beban (7xx) ataupun Kas/Bank (10x/11x).
     */
    private function resolvePpnAccountCode(?string $requestedCode): ?string
    {
        $code = trim((string) ($requestedCode ?? ''));
        if ($code !== '') {
            $valid = Account::where('code', $code)
                ->where('is_header', false)
                ->first(['code']);
            if ($valid) {
                return $valid->code;
            }
        }

        $ppnMasukan = Account::where('is_header', false)
            ->whereRaw('LOWER(name) LIKE ?', ['%ppn masukan%'])
            ->orderBy('code', 'asc')
            ->first(['code']);

        if ($ppnMasukan) {
            return $ppnMasukan->code;
        }

        $anyPpn = Account::where('is_header', false)
            ->whereRaw('LOWER(name) LIKE ?', ['%ppn%'])
            ->orderBy('code', 'asc')
            ->first(['code']);

        return $anyPpn?->code;
    }

    /**
     * Tentukan akun Hutang PPh secara akurat (prioritas: pilihan user -> pemetaan jenis beban -> 323/321).
     * Tidak pernah jatuh ke akun Kas/Bank (10x/11x).
     */
    private function resolvePphAccountCode(
        ?string $requestedCode,
        ?string $expenseAccountCode = null,
        ?string $description = null
    ): ?string {
        $code = trim((string) ($requestedCode ?? ''));
        if ($code !== '') {
            $valid = Account::where('code', $code)
                ->where('is_header', false)
                ->first(['code']);
            if ($valid) {
                return $valid->code;
            }
        }

        $descLower = mb_strtolower((string) ($description ?? ''));
        $expCode   = trim((string) ($expenseAccountCode ?? ''));

        // Pemetaan cerdas bila user belum memilih akun PPh secara eksplisit
        $preferredCodes = [];
        if (
            in_array($expCode, ['721', '722', '723', '725'], true)
            || str_contains($descLower, 'komisi')
            || str_contains($descLower, 'gaji')
            || str_contains($descLower, 'lembur')
            || str_contains($descLower, 'pph 21')
        ) {
            $preferredCodes = ['321', '323'];
        } elseif (
            in_array($expCode, ['741', '742'], true)
            || str_contains($descLower, 'sewa')
            || str_contains($descLower, '4(2)')
            || str_contains($descLower, '4 (2)')
        ) {
            $preferredCodes = ['326', '323'];
        } else {
            $preferredCodes = ['323', '321'];
        }

        foreach ($preferredCodes as $prefCode) {
            $found = Account::where('code', $prefCode)
                ->where('is_header', false)
                ->first(['code']);
            if ($found) {
                return $found->code;
            }
        }

        $anyPph = Account::where('is_header', false)
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%pph%'])
                    ->where(function ($sub) {
                        $sub->where('code', 'LIKE', '3%')->orWhere('code', 'LIKE', '2%');
                    });
            })
            ->orderBy('code', 'asc')
            ->first(['code']);

        return $anyPph?->code;
    }

    /**
     * Susun baris jurnal standar PSAK:
     *   Debit  : Beban (7xx) = DPP
     *   Debit  : PPN Masukan (151) / Hutang PPN (327) = PPN
     *   Kredit : Hutang PPh (321/322/323/326) = PPh
     *   Kredit : Kas/Bank (10x/11x) = Netto (DPP + PPN - PPh)
     */
    private function buildExpenseEntries(
        int $journalId,
        string $expenseAccountCode,
        float $amount,
        float $ppn,
        ?string $ppnAccountCode,
        float $pph,
        ?string $pphAccountCode,
        string $paymentAccountCode,
        ?string $description = null
    ): array {
        $netAmount = round($amount + $ppn - $pph, 2);

        $entries = [
            [
                'journal_id'   => $journalId,
                'account_code' => $expenseAccountCode,
                'debit'        => round($amount, 2),
                'credit'       => 0,
            ],
        ];

        if ($ppn > 0) {
            $resolvedPpnCode = $this->resolvePpnAccountCode($ppnAccountCode);
            if (!$resolvedPpnCode) {
                throw new \RuntimeException('Akun PPN (PPN Masukan 151 / Hutang PPN 327) tidak ditemukan di CoA.');
            }

            $entries[] = [
                'journal_id'   => $journalId,
                'account_code' => $resolvedPpnCode,
                'debit'        => round($ppn, 2),
                'credit'       => 0,
            ];
        }

        if ($pph > 0) {
            $resolvedPphCode = $this->resolvePphAccountCode($pphAccountCode, $expenseAccountCode, $description);
            if (!$resolvedPphCode) {
                throw new \RuntimeException('Akun Hutang PPh (321–326) tidak ditemukan di CoA.');
            }

            $entries[] = [
                'journal_id'   => $journalId,
                'account_code' => $resolvedPphCode,
                'debit'        => 0,
                'credit'       => round($pph, 2),
            ];
        }

        if ($netAmount > 0) {
            $entries[] = [
                'journal_id'   => $journalId,
                'account_code' => $paymentAccountCode,
                'debit'        => 0,
                'credit'       => $netAmount,
            ];
        }

        return $entries;
    }

    /**
     * Hapus jurnal lama milik Expense terkait (baik EXP-... maupun PAY-EXP-... versi akrual lama).
     */
    private function deleteExpenseJournals(int $expenseId): void
    {
        $journals = Journal::where('reference_no', 'LIKE', 'EXP-%-' . $expenseId)
            ->orWhere('reference_no', 'LIKE', 'PAY-EXP-%-' . $expenseId)
            ->get(['id']);

        foreach ($journals as $journal) {
            JournalEntry::where('journal_id', $journal->id)->delete();
            $journal->delete();
        }
    }

    /**
     * Eksekusi pelunasan 1 Expense -> 1 Jurnal langsung (Debit Beban + PPN / Kredit Hutang PPh + Kas/Bank).
     */
    private function settleSingleExpense(
        Expense $expense,
        string $paymentCode,
        string $paidAt,
        ?string $paymentProofPath = null
    ): float {
        $amount    = (float) $expense->amount;
        $ppn       = (float) ($expense->ppn_amount ?? 0);
        $pph       = (float) ($expense->pph_amount ?? 0);
        $netAmount = round($amount + $ppn - $pph, 2);

        $ppnAccCode = $ppn > 0
            ? $this->resolvePpnAccountCode($expense->ppn_account_code ?? null)
            : null;
        $pphAccCode = $pph > 0
            ? $this->resolvePphAccountCode($expense->pph_account_code ?? null, $expense->account_code, $expense->description)
            : null;

        if ($ppn > 0 && !$ppnAccCode) {
            throw new \RuntimeException('Akun PPN (PPN Masukan / Hutang PPN) belum tersedia di CoA.');
        }
        if ($pph > 0 && !$pphAccCode) {
            throw new \RuntimeException('Akun Hutang PPh (321–326) belum tersedia di CoA.');
        }

        $updateData = [
            'payment_code' => $paymentCode,
            'status'       => 'Lunas',
            'paid_at'      => $paidAt,
        ];

        if ($this->supportsTaxAccountColumns()) {
            $updateData['ppn_account_code'] = $ppnAccCode;
            $updateData['pph_account_code'] = $pphAccCode;
        }

        if ($paymentProofPath !== null && $paymentProofPath !== '') {
            $updateData['payment_proof'] = $paymentProofPath;
        }

        $expense->update($updateData);

        $this->deleteExpenseJournals((int) $expense->id);

        if ($amount > 0) {
            $jDesc = 'Biaya: ' . $expense->description;
            if (!empty($expense->kbd_no)) {
                $jDesc .= ' (KBD: ' . $expense->kbd_no . ')';
            } elseif (!empty($expense->reference_no)) {
                $jDesc .= ' (Ref: ' . $expense->reference_no . ')';
            }

            $journalCode = 'EXP-' . Carbon::parse($paidAt)->format('Ymd') . '-' . $expense->id;
            $journal     = Journal::create([
                'date'         => $paidAt,
                'description'  => $jDesc,
                'reference_no' => $journalCode,
            ]);

            $entries = $this->buildExpenseEntries(
                $journal->id,
                $expense->account_code,
                $amount,
                $ppn,
                $ppnAccCode,
                $pph,
                $pphAccCode,
                $paymentCode,
                $expense->description
            );

            JournalEntry::insert($entries);
        }

        return max(0, $netAmount);
    }

    // GET /api/web/expenses?start_date=...&end_date=...
    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin melihat data Biaya.')) {
            return $denied;
        }

        $startDate = (string) $request->query('start_date', '');
        $endDate   = (string) $request->query('end_date', '');
        $key       = $this->cacheKey('index_v2_' . md5($startDate . '|' . $endDate));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () use ($startDate, $endDate) {
            $selectCols = [
                'id',
                'date',
                'kbd_no',
                'reference_no',
                'contact_id',
                'account_code',
                'payment_code',
                'status',
                'paid_at',
                'payment_proof',
                'amount',
                'ppn_amount',
                'pph_amount',
                'description',
            ];

            if ($this->supportsTaxAccountColumns()) {
                $selectCols[] = 'ppn_account_code';
                $selectCols[] = 'pph_account_code';
            }

            $query = Expense::with($this->expenseRelations());

            if ($startDate !== '') {
                $query->where('date', '>=', $startDate);
            }
            if ($endDate !== '') {
                $nextDay = Carbon::parse($endDate)->addDay()->toDateString();
                $query->where('date', '<', $nextDay);
            }

            $expenses = $query->orderByDesc('date')
                ->orderByDesc('id')
                ->get($selectCols)
                ->map(fn($exp) => $this->formatExpense($exp))
                ->values();

            $contacts = Contact::orderBy('name', 'asc')->get(['id', 'name']);

            $accounts = Account::where('is_header', false)
                ->where(function ($q) {
                    $q->where('code', 'LIKE', '7%')
                        ->orWhere('code', 'LIKE', '10%')
                        ->orWhere('code', 'LIKE', '11%')
                        ->orWhere('code', 'LIKE', '15%')
                        ->orWhere('code', 'LIKE', '32%')
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%ppn%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%pph%']);
                })
                ->orderBy('code', 'asc')
                ->get(['code', 'name']);

            $expenseAccounts = $accounts
                ->filter(fn($a) => str_starts_with($a->code, '7'))
                ->values();

            $paymentAccounts = $accounts
                ->filter(fn($a) => str_starts_with($a->code, '10') || str_starts_with($a->code, '11'))
                ->values();

            $ppnAccounts = $accounts
                ->filter(fn($a) => str_contains(mb_strtolower($a->name), 'ppn') || str_starts_with($a->code, '15'))
                ->values();

            $pphAccounts = $accounts
                ->filter(
                    fn($a) => str_contains(mb_strtolower($a->name), 'pph')
                        && (str_starts_with($a->code, '3') || str_starts_with($a->code, '2'))
                )
                ->values();

            return [
                'expenses'        => $expenses,
                'contacts'        => $contacts,
                'expenseAccounts' => $expenseAccounts,
                'paymentAccounts' => $paymentAccounts,
                'ppnAccounts'     => $ppnAccounts,
                'pphAccounts'     => $pphAccounts,
                'startDate'       => $startDate !== '' ? $startDate : null,
                'endDate'         => $endDate !== '' ? $endDate : null,
            ];
        });

        $payload['permissions'] = $this->expensePermissions();

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // TAHAP 1: POST /api/web/expenses (Catat Pengajuan Biaya -> Menunggu Pembayaran, belum dijurnal)
    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless('C', 'Akses ditolak: Anda tidak memiliki izin mencatat pengeluaran Biaya.')) {
            return $denied;
        }

        $validated = $request->validate([
            'date'             => 'required|date',
            'kbd_no'           => 'nullable|string|max:50',
            'reference_no'     => 'nullable|string|max:50',
            'contact_id'       => 'nullable|exists:contacts,id',
            'account_code'     => 'required|exists:accounts,code',
            'amount'           => 'required|numeric|min:1',
            'ppn_amount'       => 'nullable|numeric|min:0',
            'ppn_account_code' => 'nullable|exists:accounts,code',
            'pph_amount'       => 'nullable|numeric|min:0',
            'pph_account_code' => 'nullable|exists:accounts,code',
            'description'      => 'required|string',
        ]);

        $amount    = (float) $validated['amount'];
        $ppn       = (float) ($validated['ppn_amount'] ?? 0);
        $pph       = (float) ($validated['pph_amount'] ?? 0);
        $netAmount = $amount + $ppn - $pph;

        if ($netAmount < 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
            ], 422);
        }

        $resolvedPpnCode = $ppn > 0
            ? $this->resolvePpnAccountCode($validated['ppn_account_code'] ?? null)
            : null;
        $resolvedPphCode = $pph > 0
            ? $this->resolvePphAccountCode($validated['pph_account_code'] ?? null, $validated['account_code'], $validated['description'])
            : null;

        if ($ppn > 0 && !$resolvedPpnCode) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun PPN (PPN Masukan 151 / Hutang PPN 327) tidak ditemukan di CoA.',
            ], 422);
        }

        if ($pph > 0 && !$resolvedPphCode) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun Hutang PPh (321–326) tidak ditemukan di CoA.',
            ], 422);
        }

        $kbdNo = trim((string) ($validated['kbd_no'] ?? ''));
        $refNo = trim((string) ($validated['reference_no'] ?? ''));
        if ($kbdNo === '' && $refNo !== '' && stripos($refNo, 'KBD') !== false) {
            $kbdNo = $refNo;
        }

        DB::beginTransaction();
        try {
            $createData = [
                'date'          => $validated['date'],
                'kbd_no'        => $kbdNo !== '' ? $kbdNo : null,
                'reference_no'  => $refNo,
                'contact_id'    => $validated['contact_id'] ?? null,
                'account_code'  => $validated['account_code'],
                'payment_code'  => null,
                'status'        => 'Belum Dibayar',
                'paid_at'       => null,
                'payment_proof' => null,
                'amount'        => $amount,
                'ppn_amount'    => $ppn,
                'pph_amount'    => $pph,
                'description'   => $validated['description'],
            ];

            if ($this->supportsTaxAccountColumns()) {
                $createData['ppn_account_code'] = $resolvedPpnCode;
                $createData['pph_account_code'] = $resolvedPphCode;
            }

            $expense = Expense::create($createData);

            AuditLog::record(
                'TAMBAH',
                'Biaya',
                'Mencatat biaya: ' . $expense->description . ' (Netto: Rp ' . number_format($netAmount, 0, ',', '.') . ')',
                'expenses',
                null,
                $expense->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            $expense->load($this->expenseRelations());

            return response()->json([
                'status'  => 'success',
                'message' => 'Biaya berhasil dicatat (Menunggu Pembayaran). Jurnal akan terbentuk otomatis saat dibayar.',
                'data'    => $this->formatExpense($expense),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mencatat pengeluaran biaya: ' . $e->getMessage(),
            ], 500);
        }
    }

    // TAHAP 2 (SATUAN): POST /api/web/expenses/{id}/pay (Jurnal Debit 7xx + PPN / Kredit Hutang PPh + Kas & Bank)
    public function pay(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin memproses pembayaran Biaya.')) {
            return $denied;
        }

        $validated = $request->validate([
            'payment_code'  => 'required|exists:accounts,code',
            'paid_at'       => 'required|date',
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $uploadedPath = null;

        DB::beginTransaction();
        try {
            $expense = Expense::lockForUpdate()->findOrFail($id);

            if ($expense->status === 'Lunas') {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Pengeluaran biaya ini sudah berstatus Lunas.',
                ], 422);
            }

            $oldData = $expense->toArray();

            if ($request->hasFile('payment_proof')) {
                $disk = $this->resolveDisk();
                $uploadedPath = $disk === 's3'
                    ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
                    : $request->file('payment_proof')->store('expense_payment_proofs', 'public');
            }

            $bankAcc = Account::where('code', $validated['payment_code'])->first(['code', 'name']);

            $netPaid = $this->settleSingleExpense(
                $expense,
                $validated['payment_code'],
                $validated['paid_at'],
                $uploadedPath
            );

            $bankName = $bankAcc ? $bankAcc->name : $validated['payment_code'];

            AuditLog::record(
                'BAYAR',
                'Biaya',
                "Melunasi biaya \"{$expense->description}\" sebesar Rp " . number_format($netPaid, 0, ',', '.') . " via {$bankName}",
                'expenses',
                $oldData,
                $expense->fresh()->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            $fresh = $expense->fresh()->load($this->expenseRelations());

            return response()->json([
                'status'  => 'success',
                'message' => "Pembayaran biaya berhasil dicatat via {$bankName} (Lunas)!",
                'data'    => $this->formatExpense($fresh),
            ]);
        } catch (\RuntimeException $e) {
            DB::rollBack();
            if ($uploadedPath) {
                try {
                    Storage::disk($this->resolveDisk())->delete($uploadedPath);
                } catch (\Throwable $ignore) {
                }
            }
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            if ($uploadedPath) {
                try {
                    Storage::disk($this->resolveDisk())->delete($uploadedPath);
                } catch (\Throwable $ignore) {
                }
            }
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memproses pembayaran biaya: ' . $e->getMessage(),
            ], 500);
        }
    }

    // TAHAP 2 (PER NO. KBD SEKALIGUS): POST /api/web/expenses/pay-kbd
    public function payByKbd(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin melunasi KBD Biaya.')) {
            return $denied;
        }

        $validated = $request->validate([
            'kbd_no'        => 'required|string|max:100',
            'payment_code'  => 'required|exists:accounts,code',
            'paid_at'       => 'required|date',
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $kbdNo        = trim($validated['kbd_no']);
        $uploadedPath = null;

        DB::beginTransaction();
        try {
            $unpaidExpenses = Expense::where('kbd_no', $kbdNo)
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'Lunas');
                })
                ->orderBy('date', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            if ($unpaidExpenses->isEmpty()) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "Tidak ada item biaya yang menunggu pembayaran pada No. KBD {$kbdNo}.",
                ], 422);
            }

            if ($request->hasFile('payment_proof')) {
                $disk = $this->resolveDisk();
                $uploadedPath = $disk === 's3'
                    ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
                    : $request->file('payment_proof')->store('expense_payment_proofs', 'public');
            }

            $bankAcc   = Account::where('code', $validated['payment_code'])->first(['code', 'name']);
            $totalPaid = 0.0;
            $paidCount = 0;

            foreach ($unpaidExpenses as $expense) {
                $totalPaid += $this->settleSingleExpense(
                    $expense,
                    $validated['payment_code'],
                    $validated['paid_at'],
                    $uploadedPath
                );
                $paidCount++;
            }

            $bankName  = $bankAcc ? $bankAcc->name : $validated['payment_code'];
            $formatted = number_format($totalPaid, 0, ',', '.');

            AuditLog::record(
                'BAYAR',
                'Biaya',
                "Melunasi KBD {$kbdNo} ({$paidCount} item, Total Rp {$formatted}) via {$bankName}",
                'expenses',
                null,
                ['kbd_no' => $kbdNo, 'paid_count' => $paidCount, 'total_paid' => $totalPaid, 'payment_code' => $validated['payment_code']]
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Pelunasan KBD {$kbdNo} ({$paidCount} item, Total Rp {$formatted}) berhasil dicatat via {$bankName}!",
                'data'    => [
                    'kbd_no'            => $kbdNo,
                    'paid_count'        => $paidCount,
                    'total_paid'        => $totalPaid,
                    'payment_proof_url' => $this->resolveProofUrl($uploadedPath),
                ],
            ]);
        } catch (\RuntimeException $e) {
            DB::rollBack();
            if ($uploadedPath) {
                try {
                    Storage::disk($this->resolveDisk())->delete($uploadedPath);
                } catch (\Throwable $ignore) {
                }
            }
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            if ($uploadedPath) {
                try {
                    Storage::disk($this->resolveDisk())->delete($uploadedPath);
                } catch (\Throwable $ignore) {
                }
            }
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memproses pembayaran KBD: ' . $e->getMessage(),
            ], 500);
        }
    }

    // UPLOAD / GANTI BUKTI BAYAR SUSULAN (SATUAN): POST /api/web/expenses/{id}/upload-proof
    public function uploadProof(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin mengunggah bukti pembayaran Biaya.')) {
            return $denied;
        }

        $request->validate([
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $uploadedPath = null;

        DB::beginTransaction();
        try {
            $expense = Expense::lockForUpdate()->findOrFail($id);

            $isPaid = $expense->status === 'Lunas'
                || (empty($expense->status) && !empty($expense->payment_code));

            if (!$isPaid) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Biaya ini belum dilunasi. Gunakan tombol Bayar untuk melunasi sekaligus mengunggah bukti.',
                ], 422);
            }

            $oldProofPath = $expense->payment_proof;
            $disk         = $this->resolveDisk();

            $uploadedPath = $disk === 's3'
                ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
                : $request->file('payment_proof')->store('expense_payment_proofs', 'public');

            $expense->update([
                'payment_proof' => $uploadedPath,
            ]);

            if (
                $oldProofPath
                && $oldProofPath !== $uploadedPath
                && !Expense::where('payment_proof', $oldProofPath)->exists()
            ) {
                try {
                    Storage::disk($disk)->delete($oldProofPath);
                } catch (\Throwable $ignore) {
                }
            }

            AuditLog::record(
                'UBAH',
                'Biaya',
                "Mengunggah bukti pembayaran untuk biaya \"{$expense->description}\"",
                'expenses',
                ['payment_proof' => $oldProofPath],
                ['payment_proof' => $uploadedPath]
            );

            DB::commit();
            $this->clearRelatedCaches();

            $fresh = $expense->fresh()->load($this->expenseRelations());

            return response()->json([
                'status'  => 'success',
                'message' => 'Bukti pembayaran berhasil diunggah!',
                'data'    => $this->formatExpense($fresh),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            if ($uploadedPath) {
                try {
                    Storage::disk($this->resolveDisk())->delete($uploadedPath);
                } catch (\Throwable $ignore) {
                }
            }
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengunggah bukti pembayaran: ' . $e->getMessage(),
            ], 500);
        }
    }

    // UPLOAD / GANTI BUKTI BAYAR SUSULAN (PER NO. KBD SEKALIGUS): POST /api/web/expenses/upload-proof-kbd
    public function uploadProofByKbd(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless(['C', 'U'], 'Akses ditolak: Anda tidak memiliki izin mengunggah bukti pembayaran KBD.')) {
            return $denied;
        }

        $validated = $request->validate([
            'kbd_no'        => 'required|string|max:100',
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $kbdNo        = trim($validated['kbd_no']);
        $uploadedPath = null;

        DB::beginTransaction();
        try {
            $paidExpenses = Expense::where('kbd_no', $kbdNo)
                ->where(function ($q) {
                    $q->where('status', 'Lunas')
                        ->orWhere(function ($legacy) {
                            $legacy->whereNull('status')->whereNotNull('payment_code');
                        });
                })
                ->lockForUpdate()
                ->get();

            if ($paidExpenses->isEmpty()) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "Tidak ada item biaya berstatus Lunas pada No. KBD {$kbdNo}.",
                ], 422);
            }

            $oldProofPaths = $paidExpenses
                ->pluck('payment_proof')
                ->filter()
                ->unique()
                ->values();

            $disk = $this->resolveDisk();
            $uploadedPath = $disk === 's3'
                ? $request->file('payment_proof')->storePublicly('expense_payment_proofs', 's3')
                : $request->file('payment_proof')->store('expense_payment_proofs', 'public');

            Expense::whereIn('id', $paidExpenses->pluck('id'))
                ->update(['payment_proof' => $uploadedPath]);

            foreach ($oldProofPaths as $oldPath) {
                if ($oldPath !== $uploadedPath && !Expense::where('payment_proof', $oldPath)->exists()) {
                    try {
                        Storage::disk($disk)->delete($oldPath);
                    } catch (\Throwable $ignore) {
                    }
                }
            }

            $updatedCount = $paidExpenses->count();

            AuditLog::record(
                'UBAH',
                'Biaya',
                "Mengunggah bukti pembayaran untuk KBD {$kbdNo} ({$updatedCount} item Lunas)",
                'expenses',
                null,
                ['kbd_no' => $kbdNo, 'updated_count' => $updatedCount, 'payment_proof' => $uploadedPath]
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Bukti pembayaran untuk KBD {$kbdNo} ({$updatedCount} item Lunas) berhasil diunggah!",
                'data'    => [
                    'kbd_no'            => $kbdNo,
                    'updated_count'     => $updatedCount,
                    'payment_proof_url' => $this->resolveProofUrl($uploadedPath),
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            if ($uploadedPath) {
                try {
                    Storage::disk($this->resolveDisk())->delete($uploadedPath);
                } catch (\Throwable $ignore) {
                }
            }
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengunggah bukti pembayaran KBD: ' . $e->getMessage(),
            ], 500);
        }
    }

    // PUT /api/web/expenses/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('U', 'Akses ditolak: Anda tidak memiliki izin mengubah catatan Biaya.')) {
            return $denied;
        }

        $validated = $request->validate([
            'date'             => 'required|date',
            'kbd_no'           => 'nullable|string|max:50',
            'reference_no'     => 'nullable|string|max:50',
            'contact_id'       => 'nullable|exists:contacts,id',
            'account_code'     => 'required|exists:accounts,code',
            'payment_code'     => 'nullable|exists:accounts,code',
            'paid_at'          => 'nullable|date',
            'amount'           => 'required|numeric|min:1',
            'ppn_amount'       => 'nullable|numeric|min:0',
            'ppn_account_code' => 'nullable|exists:accounts,code',
            'pph_amount'       => 'nullable|numeric|min:0',
            'pph_account_code' => 'nullable|exists:accounts,code',
            'description'      => 'required|string',
        ]);

        $amount    = (float) $validated['amount'];
        $ppn       = (float) ($validated['ppn_amount'] ?? 0);
        $pph       = (float) ($validated['pph_amount'] ?? 0);
        $netAmount = $amount + $ppn - $pph;

        if ($netAmount < 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Potongan PPh tidak boleh melebihi total nominal biaya + PPN.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $expense = Expense::lockForUpdate()->findOrFail($id);
            $oldData = $expense->toArray();
            $isPaid  = $expense->status === 'Lunas';

            $requestedPpnCode = array_key_exists('ppn_account_code', $validated)
                ? $validated['ppn_account_code']
                : ($expense->ppn_account_code ?? null);
            $requestedPphCode = array_key_exists('pph_account_code', $validated)
                ? $validated['pph_account_code']
                : ($expense->pph_account_code ?? null);

            $resolvedPpnCode = $ppn > 0
                ? $this->resolvePpnAccountCode($requestedPpnCode)
                : null;
            $resolvedPphCode = $pph > 0
                ? $this->resolvePphAccountCode($requestedPphCode, $validated['account_code'], $validated['description'])
                : null;

            if ($ppn > 0 && !$resolvedPpnCode) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Akun PPN (PPN Masukan 151 / Hutang PPN 327) tidak ditemukan di CoA.',
                ], 422);
            }

            if ($pph > 0 && !$resolvedPphCode) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Akun Hutang PPh (321–326) tidak ditemukan di CoA.',
                ], 422);
            }

            $kbdNo = array_key_exists('kbd_no', $validated)
                ? trim((string) ($validated['kbd_no'] ?? ''))
                : trim((string) ($expense->kbd_no ?? ''));
            $refNo = trim((string) ($validated['reference_no'] ?? ''));

            if ($kbdNo === '' && $refNo !== '' && stripos($refNo, 'KBD') !== false) {
                $kbdNo = $refNo;
            }

            $effectivePaymentCode = $isPaid
                ? ($validated['payment_code'] ?: $expense->payment_code)
                : null;
            $effectivePaidAt = $isPaid
                ? ($validated['paid_at'] ?: ($expense->paid_at ?: $validated['date']))
                : null;

            $updateData = [
                'date'         => $validated['date'],
                'kbd_no'       => $kbdNo !== '' ? $kbdNo : null,
                'reference_no' => $refNo,
                'contact_id'   => $validated['contact_id'] ?? null,
                'account_code' => $validated['account_code'],
                'payment_code' => $effectivePaymentCode,
                'paid_at'      => $effectivePaidAt,
                'amount'       => $amount,
                'ppn_amount'   => $ppn,
                'pph_amount'   => $pph,
                'description'  => $validated['description'],
            ];

            if ($this->supportsTaxAccountColumns()) {
                $updateData['ppn_account_code'] = $resolvedPpnCode;
                $updateData['pph_account_code'] = $resolvedPphCode;
            }

            $expense->update($updateData);

            // Rebuild jurnal hanya jika sudah Lunas (hapus juga jejak PAY-EXP lama jika ada)
            $this->deleteExpenseJournals((int) $expense->id);

            if ($isPaid && !empty($effectivePaymentCode)) {
                $jDesc = 'Biaya: ' . $validated['description'];
                if ($kbdNo !== '') {
                    $jDesc .= " (KBD: {$kbdNo})";
                } elseif ($refNo !== '') {
                    $jDesc .= " (Ref: {$refNo})";
                }

                $journalDate = $effectivePaidAt ?: $validated['date'];
                $journalCode = 'EXP-' . Carbon::parse($journalDate)->format('Ymd') . '-' . $expense->id;

                $journal = Journal::create([
                    'date'         => $journalDate,
                    'description'  => $jDesc,
                    'reference_no' => $journalCode,
                ]);

                $entries = $this->buildExpenseEntries(
                    $journal->id,
                    $validated['account_code'],
                    $amount,
                    $ppn,
                    $resolvedPpnCode,
                    $pph,
                    $resolvedPphCode,
                    $effectivePaymentCode,
                    $validated['description']
                );

                JournalEntry::insert($entries);
            }

            AuditLog::record(
                'UBAH',
                'Biaya',
                'Memperbarui biaya: ' . $expense->description . ' (Netto: Rp ' . number_format($netAmount, 0, ',', '.') . ')',
                'expenses',
                $oldData,
                $expense->fresh()->toArray()
            );

            DB::commit();
            $this->clearRelatedCaches();

            $fresh = $expense->fresh()->load($this->expenseRelations());

            return response()->json([
                'status'  => 'success',
                'message' => 'Catatan biaya dan jurnal akuntansinya berhasil diperbarui.',
                'data'    => $this->formatExpense($fresh),
            ]);
        } catch (\RuntimeException $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui catatan biaya: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/expenses/{id}
    public function destroy(int $id): JsonResponse
    {
        if ($denied = $this->denyUnless('D', 'Akses ditolak: Anda tidak memiliki izin menghapus catatan Biaya.')) {
            return $denied;
        }

        DB::beginTransaction();
        try {
            $expense   = Expense::lockForUpdate()->findOrFail($id);
            $oldData   = $expense->toArray();
            $oldDate   = Carbon::parse($expense->date)->format('Ymd');
            $proofPath = $expense->payment_proof;

            $journals = Journal::where('reference_no', 'EXP-' . $oldDate . '-' . $expense->id)
                ->orWhere('reference_no', 'LIKE', 'EXP-%-' . $expense->id)
                ->orWhere('reference_no', 'LIKE', 'PAY-EXP-%-' . $expense->id)
                ->get();

            foreach ($journals as $journal) {
                JournalEntry::where('journal_id', $journal->id)->delete();
                $journal->delete();
            }

            $expense->delete();

            if ($proofPath && !Expense::where('payment_proof', $proofPath)->exists()) {
                try {
                    Storage::disk($this->resolveDisk())->delete($proofPath);
                } catch (\Throwable $ignore) {
                }
            }

            AuditLog::record(
                'HAPUS',
                'Biaya',
                'Menghapus biaya: ' . ($oldData['description'] ?? "#{$id}"),
                'expenses',
                $oldData,
                null
            );

            DB::commit();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Catatan biaya dan seluruh jurnal terkait berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus catatan biaya: ' . $e->getMessage(),
            ], 500);
        }
    }

    // --- LOGIKA KBD (Anggaran Dana) ---
    private function generateKbdNumber(): string
    {
        $now   = Carbon::now();
        $month = $now->month;
        $year  = $now->year;

        $romanMonths = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $suffix = "/KBD-BMP/{$romanMonths[$month]}/{$year}";

        $existingKbds = Expense::whereNotNull('kbd_no')
            ->where('kbd_no', 'LIKE', '%' . $suffix)
            ->distinct()
            ->pluck('kbd_no');

        $maxSeq = 0;
        foreach ($existingKbds as $code) {
            $parts = explode('/', (string) $code);
            if (isset($parts[0]) && is_numeric($parts[0])) {
                $seq = (int) $parts[0];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $seqStr = str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);

        return "{$seqStr}{$suffix}";
    }

    // GET /api/web/expenses/export-kbd?ids=1,2&format=csv|json
    // atau GET /api/web/expenses/export-kbd?kbd_no=001/KBD-BMP/XII/2026&format=csv|json
    public function exportKbd(Request $request)
    {
        if ($denied = $this->denyUnless('R', 'Akses ditolak: Anda tidak memiliki izin mencetak/mengekspor KBD Biaya.')) {
            return $denied;
        }

        $kbdNoParam = trim((string) $request->query('kbd_no', ''));
        $rawIds     = (string) $request->query('ids', '');
        $ids        = array_values(array_filter(explode(',', $rawIds), fn($v) => is_numeric($v)));
        $format     = $request->query('format', 'json');

        $cols = [
            'id',
            'date',
            'kbd_no',
            'reference_no',
            'account_code',
            'payment_code',
            'status',
            'paid_at',
            'payment_proof',
            'amount',
            'ppn_amount',
            'pph_amount',
            'description',
        ];

        if ($this->supportsTaxAccountColumns()) {
            $cols[] = 'ppn_account_code';
            $cols[] = 'pph_account_code';
        }

        if ($kbdNoParam !== '') {
            $expenses = Expense::where('kbd_no', $kbdNoParam)
                ->orderBy('date', 'asc')
                ->orderBy('id', 'asc')
                ->get($cols);

            if ($expenses->isEmpty()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Data pengeluaran untuk No. KBD {$kbdNoParam} tidak ditemukan.",
                ], 404);
            }

            $kbdNo = $kbdNoParam;
        } else {
            if (empty($ids)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
                ], 422);
            }

            $expenses = Expense::whereIn('id', $ids)
                ->orderBy('date', 'asc')
                ->orderBy('id', 'asc')
                ->get($cols);

            if ($expenses->isEmpty()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Pilih minimal 1 pengeluaran untuk dicetak/ekspor.',
                ], 422);
            }

            $kbdNo = $expenses
                ->pluck('kbd_no')
                ->map(fn($v) => trim((string) $v))
                ->first(fn($v) => $v !== '');

            if (!$kbdNo) {
                $manualKbd = $expenses
                    ->pluck('reference_no')
                    ->map(fn($v) => trim((string) $v))
                    ->first(fn($v) => $v !== '' && stripos($v, 'KBD') !== false);

                $kbdNo = $manualKbd ?: $this->generateKbdNumber();
            }

            $needsSync = $expenses->contains(
                fn($e) => trim((string) ($e->kbd_no ?? '')) !== $kbdNo
            );

            if ($needsSync && (CompanySetting::canAction('C', self::MODULE_NAME) || CompanySetting::canAction('U', self::MODULE_NAME))) {
                Expense::whereIn('id', $ids)->update(['kbd_no' => $kbdNo]);
                $expenses->each(fn($e) => $e->kbd_no = $kbdNo);
                $this->clearRelatedCaches();
            }
        }

        $total = (float) $expenses->sum(function ($exp) {
            return (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
        });

        $user        = $request->user() ?? Auth::user();
        $creatorName = $user?->full_name ?: ($user?->name ?? 'Nita');
        Carbon::setLocale('id');
        $dateStr     = Carbon::now()->translatedFormat('d F Y');
        $reportTitle = 'ANGGARAN DANA';

        if ($format === 'csv') {
            $safeKbdFile = str_replace('/', '-', $kbdNo);
            $headers     = [
                'Content-type'        => 'text/csv',
                'Content-Disposition' => "attachment; filename=KBD_{$safeKbdFile}.csv",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($expenses, $kbdNo, $total, $dateStr, $creatorName, $reportTitle) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
                fputcsv($file, [$reportTitle]);
                fputcsv($file, ['No. ' . $kbdNo]);
                fputcsv($file, []);
                fputcsv($file, ['Keperluan :']);

                $i = 1;
                foreach ($expenses as $exp) {
                    $netPaid = (float) $exp->amount + (float) ($exp->ppn_amount ?? 0) - (float) ($exp->pph_amount ?? 0);
                    fputcsv($file, [$i++, $exp->description, 'Rp', $netPaid]);
                }

                fputcsv($file, []);
                fputcsv($file, ['', 'TOTAL', 'Rp', $total]);
                fputcsv($file, []);

                fputcsv($file, ['Surabaya, ' . $dateStr]);
                fputcsv($file, ['Dibuat Oleh', 'Finance', 'Mengetahui']);
                fputcsv($file, []);
                fputcsv($file, []);
                fputcsv($file, [$creatorName, 'Melisa', 'Reynold Tomy Harijanto']);
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'expenses'    => $expenses->map(fn($e) => $this->formatExpense($e))->values(),
                'kbdNo'       => $kbdNo,
                'total'       => $total,
                'dateStr'     => $dateStr,
                'creatorName' => $creatorName,
                'reportTitle' => $reportTitle,
            ],
        ]);
    }
}
