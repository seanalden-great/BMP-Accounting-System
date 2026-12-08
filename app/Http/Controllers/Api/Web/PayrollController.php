<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\Account;
// use App\Models\CompanySetting;
// use App\Models\Employee;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use App\Models\Payroll;
// use App\Models\PayrollDetail;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

// class PayrollController extends Controller
// {
//     private function cleanNumeric($value): float
//     {
//         if (is_numeric($value)) {
//             return (float) $value;
//         }
//         $cleaned = preg_replace('/[^0-9]/', '', (string) $value);
//         return (float) ($cleaned ?: 0);
//     }

//     // GET /api/web/payroll
//     public function index(): JsonResponse
//     {
//         $employees = Employee::orderBy('name', 'asc')->get()->map(function ($emp) {
//             return [
//                 'id'           => $emp->id,
//                 'nik'          => $emp->nik,
//                 'name'         => $emp->name,
//                 'position'     => $emp->position,
//                 'basic_salary' => (float) $emp->basic_salary,
//                 'has_bpjs'     => (bool) $emp->has_bpjs,
//                 'bank_account' => $emp->bank_account,
//                 'absent_days'  => (int) ($emp->absent_days ?? 0),
//             ];
//         })->values();

//         $payrolls = Payroll::with('details.employee')
//             ->orderBy('period_year', 'desc')
//             ->orderBy('period_month', 'desc')
//             ->get()
//             ->map(function ($pr) {
//                 return [
//                     'id'              => $pr->id,
//                     'period_month'    => (int) $pr->period_month,
//                     'period_year'     => (int) $pr->period_year,
//                     'status'          => $pr->status,
//                     'total_gross'     => (float) ($pr->total_gross ?? 0),
//                     'total_deduction' => (float) ($pr->total_deduction ?? 0),
//                     'total_net'       => (float) ($pr->total_net ?? 0),
//                     'created_at'      => $pr->created_at,
//                     'details'         => $pr->details->map(function ($det) {
//                         return [
//                             'id'                => $det->id,
//                             'payroll_id'        => $det->payroll_id,
//                             'employee_id'       => $det->employee_id,
//                             'basic_salary'      => (float) $det->basic_salary,
//                             'allowance'         => (float) ($det->allowance ?? 0),
//                             'bpjs_deduction'    => (float) ($det->bpjs_deduction ?? 0),
//                             'absence_deduction' => (float) ($det->absence_deduction ?? 0),
//                             'tax_deduction'     => (float) ($det->tax_deduction ?? 0),
//                             'net_salary'        => (float) $det->net_salary,
//                             'employee'          => $det->employee ? [
//                                 'id'           => $det->employee->id,
//                                 'nik'          => $det->employee->nik,
//                                 'name'         => $det->employee->name,
//                                 'position'     => $det->employee->position,
//                                 'bank_account' => $det->employee->bank_account,
//                             ] : null,
//                         ];
//                     })->values(),
//                 ];
//             })->values();

//         $totalEmployees    = $employees->count();
//         $estimasiGajiPokok = (float) $employees->sum('basic_salary');

//         $estimasiPotongan = 0.0;
//         foreach ($employees as $emp) {
//             $bpjs  = $emp['has_bpjs'] ? ($emp['basic_salary'] * 0.03) : 0;
//             $absen = $emp['absent_days'] * ($emp['basic_salary'] / 22);
//             $estimasiPotongan += ($bpjs + $absen);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'employees'         => $employees,
//                 'payrolls'          => $payrolls,
//                 'totalEmployees'    => $totalEmployees,
//                 'estimasiGajiPokok' => $estimasiGajiPokok,
//                 'estimasiPotongan'  => $estimasiPotongan,
//                 'permissions'       => [
//                     'can_create' => CompanySetting::canAction('C', 'Penggajian'),
//                     'can_update' => CompanySetting::canAction('U', 'Penggajian'),
//                     'can_delete' => CompanySetting::canAction('D', 'Penggajian'),
//                 ],
//             ],
//         ]);
//     }

//     // POST /api/web/payroll/employees
//     public function storeEmployee(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Penggajian')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah karyawan.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'nik'          => 'required|string|max:50|unique:employees,nik',
//             'name'         => 'required|string|max:150',
//             'position'     => 'required|string|max:100',
//             'basic_salary' => 'required',
//             'has_bpjs'     => 'required|boolean',
//             'bank_account' => 'nullable|string|max:100',
//             'absent_days'  => 'required|integer|min:0|max:31',
//         ]);

//         try {
//             $validated['nik']          = strtoupper(trim($validated['nik']));
//             $validated['basic_salary'] = $this->cleanNumeric($validated['basic_salary']);

//             $employee = Employee::create($validated);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Data Karyawan Baru berhasil ditambahkan ke dalam sistem HRD.',
//                 'data'    => $employee,
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menambahkan karyawan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/payroll/employees/{id}
//     public function updateEmployee(Request $request, int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Penggajian')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah data karyawan.',
//             ], 403);
//         }

//         $employee = Employee::findOrFail($id);

//         $validated = $request->validate([
//             'nik'          => 'required|string|max:50|unique:employees,nik,' . $employee->id,
//             'name'         => 'required|string|max:150',
//             'position'     => 'required|string|max:100',
//             'basic_salary' => 'required',
//             'has_bpjs'     => 'required|boolean',
//             'bank_account' => 'nullable|string|max:100',
//             'absent_days'  => 'required|integer|min:0|max:31',
//         ]);

//         try {
//             $validated['nik']          = strtoupper(trim($validated['nik']));
//             $validated['basic_salary'] = $this->cleanNumeric($validated['basic_salary']);

//             $employee->update($validated);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Data Karyawan berhasil diperbarui.',
//                 'data'    => $employee->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui data karyawan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/payroll/employees/{id}
//     public function destroyEmployee(int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('D', 'Penggajian')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus data karyawan.',
//             ], 403);
//         }

//         try {
//             $employee = Employee::findOrFail($id);
//             $employee->delete();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Data Karyawan berhasil dihapus dari sistem HRD.',
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus karyawan. Data mungkin sudah terikat dengan riwayat penggajian.',
//             ], 422);
//         }
//     }

//     // POST /api/web/payroll/process
//     public function processPayroll(): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Penggajian')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin memproses penggajian.',
//             ], 403);
//         }

//         $now   = Carbon::now();
//         $month = $now->month;
//         $year  = $now->year;

//         $existing = Payroll::where('period_month', $month)->where('period_year', $year)->first();
//         if ($existing) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal: Penggajian untuk bulan ini sudah diproses dan dijurnal sebelumnya!',
//             ], 422);
//         }

//         $employees = Employee::all();
//         if ($employees->isEmpty()) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Tidak ada data karyawan aktif untuk diproses.',
//             ], 422);
//         }

//         DB::beginTransaction();
//         try {
//             $totalGross     = 0.0;
//             $totalDeduction = 0.0;
//             $totalNet       = 0.0;

//             $payroll = Payroll::create([
//                 'period_month' => $month,
//                 'period_year'  => $year,
//                 'status'       => 'Dibayar',
//             ]);

//             foreach ($employees as $emp) {
//                 $basicSalary   = (float) $emp->basic_salary;
//                 $bpjsDeduct    = $emp->has_bpjs ? ($basicSalary * 0.03) : 0.0;
//                 $absenceDeduct = ((int) $emp->absent_days) * ($basicSalary / 22);
//                 $net           = $basicSalary - $bpjsDeduct - $absenceDeduct;

//                 PayrollDetail::create([
//                     'payroll_id'        => $payroll->id,
//                     'employee_id'       => $emp->id,
//                     'basic_salary'      => $basicSalary,
//                     'allowance'         => 0,
//                     'bpjs_deduction'    => $bpjsDeduct,
//                     'absence_deduction' => $absenceDeduct,
//                     'tax_deduction'     => 0,
//                     'net_salary'        => $net,
//                 ]);

//                 $totalGross     += $basicSalary;
//                 $totalDeduction += ($bpjsDeduct + $absenceDeduct);
//                 $totalNet       += $net;

//                 // Reset absensi karyawan untuk periode bulan depan
//                 $emp->update(['absent_days' => 0]);
//             }

//             // Otomasi Jurnal Akuntansi
//             $salaryExpenseAcc = Account::where('code', 'LIKE', '6%')->where('is_header', false)->first()
//                 ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();

//             $bankAcc = Account::where('code', 'LIKE', '10%')->where('is_header', false)->first()
//                 ?? Account::where('code', 'LIKE', '11%')->where('is_header', false)->first();

//             $payableAcc = Account::where('code', 'LIKE', '2%')->where('is_header', false)->first();

//             if (!$salaryExpenseAcc || !$bankAcc) {
//                 DB::rollBack();
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Konfigurasi Akun Gagal: Akun Beban Gaji (6xx) atau Akun Kas/Bank (10x) tidak ditemukan di CoA.',
//                 ], 422);
//             }

//             Carbon::setLocale('id');
//             $journalCode = 'PAY-' . $now->format('Ymd') . '-' . $payroll->id;
//             $journal = Journal::create([
//                 'date'         => $now,
//                 'description'  => 'Beban Gaji Karyawan Periode ' . $now->translatedFormat('F Y'),
//                 'reference_no' => $journalCode,
//             ]);

//             JournalEntry::create([
//                 'journal_id'   => $journal->id,
//                 'account_code' => $salaryExpenseAcc->code,
//                 'debit'        => $totalGross,
//                 'credit'       => 0,
//             ]);

//             JournalEntry::create([
//                 'journal_id'   => $journal->id,
//                 'account_code' => $bankAcc->code,
//                 'debit'        => 0,
//                 'credit'       => $totalNet,
//             ]);

//             if ($totalDeduction > 0 && $payableAcc) {
//                 JournalEntry::create([
//                     'journal_id'   => $journal->id,
//                     'account_code' => $payableAcc->code,
//                     'debit'        => 0,
//                     'credit'       => $totalDeduction,
//                 ]);
//             }

//             $payroll->update([
//                 'total_gross'     => $totalGross,
//                 'total_deduction' => $totalDeduction,
//                 'total_net'       => $totalNet,
//             ]);

//             DB::commit();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => "Penggajian bulan ini berhasil diproses dan dijurnal otomatis (Ref: {$journalCode})!",
//                 'data'    => $payroll->load('details.employee'),
//             ], 201);
//         } catch (\Exception $e) {
//             DB::rollBack();
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Sistem gagal memproses penggajian: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/payroll/{id}/slip/{employee_id}
//     public function printSlip(int $id, int $employee_id): JsonResponse
//     {
//         $payroll = Payroll::findOrFail($id);
//         $detail  = PayrollDetail::with('employee')
//             ->where('payroll_id', $id)
//             ->where('employee_id', $employee_id)
//             ->firstOrFail();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'payroll' => [
//                     'id'           => $payroll->id,
//                     'period_month' => (int) $payroll->period_month,
//                     'period_year'  => (int) $payroll->period_year,
//                     'created_at'   => $payroll->created_at,
//                 ],
//                 'detail'  => [
//                     'id'                => $detail->id,
//                     'basic_salary'      => (float) $detail->basic_salary,
//                     'allowance'         => (float) ($detail->allowance ?? 0),
//                     'bpjs_deduction'    => (float) ($detail->bpjs_deduction ?? 0),
//                     'absence_deduction' => (float) ($detail->absence_deduction ?? 0),
//                     'tax_deduction'     => (float) ($detail->tax_deduction ?? 0),
//                     'net_salary'        => (float) $detail->net_salary,
//                     'employee'          => $detail->employee ? [
//                         'id'           => $detail->employee->id,
//                         'nik'          => $detail->employee->nik,
//                         'name'         => $detail->employee->name,
//                         'position'     => $detail->employee->position,
//                         'bank_account' => $detail->employee->bank_account,
//                     ] : null,
//                 ],
//             ],
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    private const CACHE_KEY = 'api_web_payroll_index_v1';

    private function clearPayrollCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function clearAccountingCaches(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('api_web_dashboard_v2');
        Cache::forget('api_web_accounts_coa_v1');
        Cache::put('api_web_journals_ver', (int) Cache::get('api_web_journals_ver', 1) + 1, now()->addDays(7));
    }

    private function cleanNumeric($value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }
        $cleaned = preg_replace('/[^0-9]/', '', (string) $value);
        return (float) ($cleaned ?: 0);
    }

    // GET /api/web/payroll
    public function index(Request $request): JsonResponse
    {
        if ($request->boolean('refresh')) {
            Cache::forget(self::CACHE_KEY);
        }

        // Cache data HRD & riwayat penggajian (non-user-specific) selama 60 detik
        $cached = Cache::remember(self::CACHE_KEY, now()->addSeconds(60), function () {
            $employees = Employee::orderBy('name', 'asc')
                ->get(['id', 'nik', 'name', 'position', 'basic_salary', 'has_bpjs', 'bank_account', 'absent_days'])
                ->map(function ($emp) {
                    return [
                        'id'           => (int) $emp->id,
                        'nik'          => $emp->nik,
                        'name'         => $emp->name,
                        'position'     => $emp->position,
                        'basic_salary' => (float) $emp->basic_salary,
                        'has_bpjs'     => (bool) $emp->has_bpjs,
                        'bank_account' => $emp->bank_account,
                        'absent_days'  => (int) ($emp->absent_days ?? 0),
                    ];
                })
                ->values();

            $payrolls = Payroll::with([
                'details:id,payroll_id,employee_id,basic_salary,allowance,bpjs_deduction,absence_deduction,tax_deduction,net_salary',
                'details.employee:id,nik,name,position,bank_account',
            ])
                ->orderByDesc('period_year')
                ->orderByDesc('period_month')
                ->get(['id', 'period_month', 'period_year', 'status', 'total_gross', 'total_deduction', 'total_net', 'created_at'])
                ->map(function ($pr) {
                    return [
                        'id'              => (int) $pr->id,
                        'period_month'    => (int) $pr->period_month,
                        'period_year'     => (int) $pr->period_year,
                        'status'          => $pr->status,
                        'total_gross'     => (float) ($pr->total_gross ?? 0),
                        'total_deduction' => (float) ($pr->total_deduction ?? 0),
                        'total_net'       => (float) ($pr->total_net ?? 0),
                        'created_at'      => $pr->created_at,
                        'details'         => $pr->details->map(function ($det) {
                            return [
                                'id'                => (int) $det->id,
                                'payroll_id'        => (int) $det->payroll_id,
                                'employee_id'       => (int) $det->employee_id,
                                'basic_salary'      => (float) $det->basic_salary,
                                'allowance'         => (float) ($det->allowance ?? 0),
                                'bpjs_deduction'    => (float) ($det->bpjs_deduction ?? 0),
                                'absence_deduction' => (float) ($det->absence_deduction ?? 0),
                                'tax_deduction'     => (float) ($det->tax_deduction ?? 0),
                                'net_salary'        => (float) $det->net_salary,
                                'employee'          => $det->employee ? [
                                    'id'           => (int) $det->employee->id,
                                    'nik'          => $det->employee->nik,
                                    'name'         => $det->employee->name,
                                    'position'     => $det->employee->position,
                                    'bank_account' => $det->employee->bank_account,
                                ] : null,
                            ];
                        })->values(),
                    ];
                })
                ->values();

            $totalEmployees    = $employees->count();
            $estimasiGajiPokok = (float) $employees->sum('basic_salary');

            $estimasiPotongan = 0.0;
            foreach ($employees as $emp) {
                $bpjs  = $emp['has_bpjs'] ? ($emp['basic_salary'] * 0.03) : 0.0;
                $absen = $emp['absent_days'] * ($emp['basic_salary'] / 22);
                $estimasiPotongan += ($bpjs + $absen);
            }

            return [
                'employees'         => $employees,
                'payrolls'          => $payrolls,
                'totalEmployees'    => $totalEmployees,
                'estimasiGajiPokok' => $estimasiGajiPokok,
                'estimasiPotongan'  => $estimasiPotongan,
            ];
        });

        // Permission dihitung di luar cache agar selalu akurat per role user yang login
        $cached['permissions'] = [
            'can_create' => CompanySetting::canAction('C', 'Penggajian'),
            'can_update' => CompanySetting::canAction('U', 'Penggajian'),
            'can_delete' => CompanySetting::canAction('D', 'Penggajian'),
        ];

        return response()->json([
            'status' => 'success',
            'data'   => $cached,
        ]);
    }

    // POST /api/web/payroll/employees
    public function storeEmployee(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Penggajian')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin menambah karyawan.',
            ], 403);
        }

        $validated = $request->validate([
            'nik'          => 'required|string|max:50|unique:employees,nik',
            'name'         => 'required|string|max:150',
            'position'     => 'required|string|max:100',
            'basic_salary' => 'required',
            'has_bpjs'     => 'required|boolean',
            'bank_account' => 'nullable|string|max:100',
            'absent_days'  => 'required|integer|min:0|max:31',
        ]);

        try {
            $validated['nik']          = strtoupper(trim($validated['nik']));
            $validated['basic_salary'] = $this->cleanNumeric($validated['basic_salary']);

            $employee = Employee::create($validated);
            $this->clearPayrollCache();

            return response()->json([
                'status'  => 'success',
                'message' => 'Data Karyawan Baru berhasil ditambahkan ke dalam sistem HRD.',
                'data'    => $employee,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menambahkan karyawan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // PUT /api/web/payroll/employees/{id}
    public function updateEmployee(Request $request, int $id): JsonResponse
    {
        if (!CompanySetting::canAction('U', 'Penggajian')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah data karyawan.',
            ], 403);
        }

        $employee = Employee::findOrFail($id);

        $validated = $request->validate([
            'nik'          => 'required|string|max:50|unique:employees,nik,' . $employee->id,
            'name'         => 'required|string|max:150',
            'position'     => 'required|string|max:100',
            'basic_salary' => 'required',
            'has_bpjs'     => 'required|boolean',
            'bank_account' => 'nullable|string|max:100',
            'absent_days'  => 'required|integer|min:0|max:31',
        ]);

        try {
            $validated['nik']          = strtoupper(trim($validated['nik']));
            $validated['basic_salary'] = $this->cleanNumeric($validated['basic_salary']);

            $employee->update($validated);
            $this->clearPayrollCache();

            return response()->json([
                'status'  => 'success',
                'message' => 'Data Karyawan berhasil diperbarui.',
                'data'    => $employee->fresh(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui data karyawan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/payroll/employees/{id}
    public function destroyEmployee(int $id): JsonResponse
    {
        if (!CompanySetting::canAction('D', 'Penggajian')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus data karyawan.',
            ], 403);
        }

        try {
            $employee = Employee::findOrFail($id);
            $employee->delete();
            $this->clearPayrollCache();

            return response()->json([
                'status'  => 'success',
                'message' => 'Data Karyawan berhasil dihapus dari sistem HRD.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus karyawan. Data mungkin sudah terikat dengan riwayat penggajian.',
            ], 422);
        }
    }

    // POST /api/web/payroll/process
    public function processPayroll(): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Penggajian')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin memproses penggajian.',
            ], 403);
        }

        $now   = Carbon::now();
        $month = $now->month;
        $year  = $now->year;

        if (Payroll::where('period_month', $month)->where('period_year', $year)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal: Penggajian untuk bulan ini sudah diproses dan dijurnal sebelumnya!',
            ], 422);
        }

        $employees = Employee::get(['id', 'basic_salary', 'has_bpjs', 'absent_days']);
        if ($employees->isEmpty()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak ada data karyawan aktif untuk diproses.',
            ], 422);
        }

        // 1 query tunggal untuk mengambil akun Beban Gaji (6/5), Kas/Bank (10/11), dan Hutang (2)
        $accCandidates = Account::where('is_header', false)
            ->where(function ($q) {
                $q->where('code', 'LIKE', '6%')
                    ->orWhere('code', 'LIKE', '5%')
                    ->orWhere('code', 'LIKE', '10%')
                    ->orWhere('code', 'LIKE', '11%')
                    ->orWhere('code', 'LIKE', '2%');
            })
            ->orderBy('code', 'asc')
            ->get(['code']);

        $salaryExpenseAcc = $accCandidates->first(fn($a) => str_starts_with($a->code, '6'))
            ?? $accCandidates->first(fn($a) => str_starts_with($a->code, '5'));
        $bankAcc = $accCandidates->first(fn($a) => str_starts_with($a->code, '10'))
            ?? $accCandidates->first(fn($a) => str_starts_with($a->code, '11'));
        $payableAcc = $accCandidates->first(fn($a) => str_starts_with($a->code, '2'));

        if (!$salaryExpenseAcc || !$bankAcc) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Konfigurasi Akun Gagal: Akun Beban Gaji (6xx) atau Akun Kas/Bank (10x) tidak ditemukan di CoA.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $totalGross     = 0.0;
            $totalDeduction = 0.0;
            $totalNet       = 0.0;
            $detailRows     = [];
            $resetIds       = [];
            $nowTs          = $now->toDateTimeString();

            $payroll = Payroll::create([
                'period_month' => $month,
                'period_year'  => $year,
                'status'       => 'Dibayar',
            ]);

            foreach ($employees as $emp) {
                $basicSalary   = (float) $emp->basic_salary;
                $absentDays    = (int) ($emp->absent_days ?? 0);
                $bpjsDeduct    = $emp->has_bpjs ? ($basicSalary * 0.03) : 0.0;
                $absenceDeduct = $absentDays * ($basicSalary / 22);
                $net           = $basicSalary - $bpjsDeduct - $absenceDeduct;

                $detailRows[] = [
                    'payroll_id'        => $payroll->id,
                    'employee_id'       => $emp->id,
                    'basic_salary'      => $basicSalary,
                    'allowance'         => 0,
                    'bpjs_deduction'    => $bpjsDeduct,
                    'absence_deduction' => $absenceDeduct,
                    'tax_deduction'     => 0,
                    'net_salary'        => $net,
                    'created_at'        => $nowTs,
                    'updated_at'        => $nowTs,
                ];

                $totalGross     += $basicSalary;
                $totalDeduction += ($bpjsDeduct + $absenceDeduct);
                $totalNet       += $net;

                if ($absentDays > 0) {
                    $resetIds[] = $emp->id;
                }
            }

            // 1 batch INSERT detail gaji + 1 bulk UPDATE reset absensi
            PayrollDetail::insert($detailRows);
            if (!empty($resetIds)) {
                Employee::whereIn('id', $resetIds)->update(['absent_days' => 0]);
            }

            Carbon::setLocale('id');
            $journalCode = 'PAY-' . $now->format('Ymd') . '-' . $payroll->id;
            $journal     = Journal::create([
                'date'         => $now,
                'description'  => 'Beban Gaji Karyawan Periode ' . $now->translatedFormat('F Y'),
                'reference_no' => $journalCode,
            ]);

            $journalEntries = [
                [
                    'journal_id'   => $journal->id,
                    'account_code' => $salaryExpenseAcc->code,
                    'debit'        => $totalGross,
                    'credit'       => 0,
                ],
                [
                    'journal_id'   => $journal->id,
                    'account_code' => $bankAcc->code,
                    'debit'        => 0,
                    'credit'       => $totalNet,
                ],
            ];

            if ($totalDeduction > 0 && $payableAcc) {
                $journalEntries[] = [
                    'journal_id'   => $journal->id,
                    'account_code' => $payableAcc->code,
                    'debit'        => 0,
                    'credit'       => $totalDeduction,
                ];
            }

            JournalEntry::insert($journalEntries);

            $payroll->update([
                'total_gross'     => $totalGross,
                'total_deduction' => $totalDeduction,
                'total_net'       => $totalNet,
            ]);

            DB::commit();
            $this->clearAccountingCaches();

            return response()->json([
                'status'  => 'success',
                'message' => "Penggajian bulan ini berhasil diproses dan dijurnal otomatis (Ref: {$journalCode})!",
                'data'    => $payroll->load(['details.employee:id,nik,name,position,bank_account']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Sistem gagal memproses penggajian: ' . $e->getMessage(),
            ], 500);
        }
    }

    // GET /api/web/payroll/{id}/slip/{employee_id}
    public function printSlip(int $id, int $employee_id): JsonResponse
    {
        $payroll = Payroll::select(['id', 'period_month', 'period_year', 'created_at'])->findOrFail($id);
        $detail  = PayrollDetail::with('employee:id,nik,name,position,bank_account')
            ->where('payroll_id', $id)
            ->where('employee_id', $employee_id)
            ->firstOrFail([
                'id',
                'payroll_id',
                'employee_id',
                'basic_salary',
                'allowance',
                'bpjs_deduction',
                'absence_deduction',
                'tax_deduction',
                'net_salary',
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'payroll' => [
                    'id'           => (int) $payroll->id,
                    'period_month' => (int) $payroll->period_month,
                    'period_year'  => (int) $payroll->period_year,
                    'created_at'   => $payroll->created_at,
                ],
                'detail'  => [
                    'id'                => (int) $detail->id,
                    'basic_salary'      => (float) $detail->basic_salary,
                    'allowance'         => (float) ($detail->allowance ?? 0),
                    'bpjs_deduction'    => (float) ($detail->bpjs_deduction ?? 0),
                    'absence_deduction' => (float) ($detail->absence_deduction ?? 0),
                    'tax_deduction'     => (float) ($detail->tax_deduction ?? 0),
                    'net_salary'        => (float) $detail->net_salary,
                    'employee'          => $detail->employee ? [
                        'id'           => (int) $detail->employee->id,
                        'nik'          => $detail->employee->nik,
                        'name'         => $detail->employee->name,
                        'position'     => $detail->employee->position,
                        'bank_account' => $detail->employee->bank_account,
                    ] : null,
                ],
            ],
        ]);
    }
}
