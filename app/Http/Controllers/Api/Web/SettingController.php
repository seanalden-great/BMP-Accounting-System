<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\CompanySetting;
// use App\Models\User;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

// class SettingController extends Controller
// {
//     private const ROLES = [
//         'Admin',
//         'Direktur',
//         'HEAD/SPV',
//         'Purchasing',
//         'Gudang',
//         'Developer',
//     ];

//     private const MENUS = [
//         'Dashboard',
//         'Persetujuan',
//         'Penjualan',
//         'Pembelian',
//         'Biaya',
//         'Produk',
//         'Inventori',
//         'Aset Tetap',
//         'Kas & Bank',
//         'Akun CoA',
//         'Kontak',
//         'Laporan Keuangan',
//         'Pengaturan',
//         'Penggajian',
//     ];

//     // GET /api/web/settings
//     public function index(): JsonResponse
//     {
//         $setting = CompanySetting::firstOrCreate(
//             ['id' => 1],
//             ['name' => 'PT Berlianmandiri Perkasa', 'tax_rate' => 11.0]
//         );

//         $totalUsers = User::count();
//         $adminCount = User::whereIn('role', ['Admin', 'Direktur'])->count();
//         $staffCount = $totalUsers - $adminCount;

//         $dbSize = 'N/A';
//         try {
//             $connection = config('database.default');
//             $dbName = config("database.connections.{$connection}.database");
//             if ($dbName) {
//                 $sizeResult = DB::select(
//                     'SELECT SUM(data_length + index_length) / 1024 / 1024 AS size FROM information_schema.tables WHERE table_schema = ?',
//                     [$dbName]
//                 );
//                 $dbSize = round((float) ($sizeResult[0]->size ?? 0), 2);
//             }
//         } catch (\Throwable $e) {
//             $dbSize = 'N/A';
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'setting'    => [
//                     'id'       => $setting->id,
//                     'name'     => $setting->name,
//                     'address'  => $setting->address,
//                     'phone'    => $setting->phone,
//                     'email'    => $setting->email,
//                     'tax_rate' => (float) $setting->tax_rate,
//                 ],
//                 'totalUsers' => $totalUsers,
//                 'adminCount' => $adminCount,
//                 'staffCount' => $staffCount,
//                 'dbSize'     => $dbSize,
//             ],
//         ]);
//     }

//     // PUT /api/web/settings
//     public function update(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'name'     => 'required|string|max:100',
//             'address'  => 'nullable|string',
//             'phone'    => 'nullable|string|max:20',
//             'email'    => 'nullable|email|max:100',
//             'tax_rate' => 'required|numeric|min:0',
//         ]);

//         try {
//             $setting = CompanySetting::firstOrCreate(
//                 ['id' => 1],
//                 ['name' => 'PT Berlianmandiri Perkasa', 'tax_rate' => 11.0]
//             );
//             $setting->update($validated);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Profil Perusahaan berhasil diperbarui!',
//                 'data'    => $setting->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan pengaturan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/settings/roles
//     public function rolePermissions(): JsonResponse
//     {
//         $setting = CompanySetting::firstOrCreate(
//             ['id' => 1],
//             ['name' => 'PT Berlianmandiri Perkasa', 'tax_rate' => 11.0]
//         );

//         $rawPermissions = $setting->role_permissions
//             ? json_decode($setting->role_permissions, true)
//             : [];

//         // Normalisasi format lama (array nama menu) ke format 2D CRUD agar konsisten di React
//         $normalized = [];
//         foreach (self::ROLES as $role) {
//             $rolePerms = $rawPermissions[$role] ?? [];
//             $isOldFormat = !empty($rolePerms) && isset($rolePerms[0]) && is_string($rolePerms[0]);

//             if ($isOldFormat) {
//                 $mapped = [];
//                 foreach ($rolePerms as $oldMenu) {
//                     $mapped[$oldMenu] = ['C', 'R', 'U', 'D'];
//                 }
//                 $normalized[$role] = $mapped;
//             } else {
//                 $normalized[$role] = is_array($rolePerms) ? $rolePerms : [];
//             }
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'roles'       => self::ROLES,
//                 'menus'       => self::MENUS,
//                 'permissions' => $normalized,
//             ],
//         ]);
//     }

//     // PUT /api/web/settings/roles
//     public function updateRolePermissions(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'permissions' => 'nullable|array',
//         ]);

//         try {
//             $setting = CompanySetting::firstOrCreate(
//                 ['id' => 1],
//                 ['name' => 'PT Berlianmandiri Perkasa', 'tax_rate' => 11.0]
//             );

//             $setting->role_permissions = json_encode($validated['permissions'] ?? []);
//             $setting->save();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Matriks Hak Akses (Role) berhasil diperbarui dan diterapkan!',
//                 'data'    => $validated['permissions'] ?? [],
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan matriks hak akses: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/settings/users
//     public function users(): JsonResponse
//     {
//         $users = User::orderBy('name', 'asc')
//             ->get()
//             ->map(fn($u) => [
//                 'id'        => $u->id,
//                 'name'      => $u->name,
//                 'full_name' => $u->full_name,
//                 'username'  => $u->username,
//                 'email'     => $u->email,
//                 'role'      => $u->role ?? 'Staff',
//             ])
//             ->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'users' => $users,
//                 'roles' => self::ROLES,
//             ],
//         ]);
//     }

//     // PUT /api/web/settings/users/{id}
//     public function updateUser(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'role' => 'required|string|max:50',
//         ]);

//         $user = User::findOrFail($id);
//         $authUser = $request->user();

//         if ($authUser && $user->id === $authUser->id && !in_array($validated['role'], ['Admin', 'Direktur'])) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak: Anda tidak diizinkan menurunkan jabatan akun Anda sendiri (Anti-Lockout).',
//             ], 403);
//         }

//         $user->update(['role' => $validated['role']]);
//         $displayName = $user->full_name ?: $user->name;

//         return response()->json([
//             'status'  => 'success',
//             'message' => "Hak akses untuk {$displayName} berhasil diperbarui menjadi {$validated['role']}!",
//             'data'    => [
//                 'id'        => $user->id,
//                 'name'      => $user->name,
//                 'full_name' => $user->full_name,
//                 'email'     => $user->email,
//                 'role'      => $user->role,
//             ],
//         ]);
//     }

//     // DELETE /api/web/settings/users/{id}
//     public function deleteUser(Request $request, int $id): JsonResponse
//     {
//         $user = User::findOrFail($id);
//         $authUser = $request->user();

//         if ($authUser && $user->id === $authUser->id) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak: Anda tidak dapat menghapus akun Anda sendiri.',
//             ], 403);
//         }

//         $user->delete();

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Akun pengguna berhasil dihapus permanen dari sistem ERP.',
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\CompanySetting;
// use App\Models\User;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\DB;

// class SettingController extends Controller
// {
//     private const CACHE_INDEX_KEY  = 'api_web_settings_index_v1';
//     private const CACHE_ROLES_KEY  = 'api_web_settings_roles_v1';
//     private const CACHE_USERS_KEY  = 'api_web_settings_users_v1';
//     private const CACHE_DBSIZE_KEY = 'api_web_settings_dbsize_v1';

//     private const ROLES = [
//         'Admin',
//         'Direktur',
//         'HEAD/SPV',
//         'Purchasing',
//         'Gudang',
//         'Developer',
//     ];

//     private const MENUS = [
//         'Dashboard',
//         'Persetujuan',
//         'Penjualan',
//         'Pembelian',
//         'Biaya',
//         'Produk',
//         'Inventori',
//         'Aset Tetap',
//         'Kas & Bank',
//         'Akun CoA',
//         'Kontak',
//         'Laporan Keuangan',
//         'Pengaturan',
//         'Penggajian',
//     ];

//     private function clearSettingsCaches(bool $clearUsers = false, bool $clearRoles = false): void
//     {
//         Cache::forget(self::CACHE_INDEX_KEY);
//         if ($clearUsers) {
//             Cache::forget(self::CACHE_USERS_KEY);
//         }
//         if ($clearRoles) {
//             Cache::forget(self::CACHE_ROLES_KEY);
//             Cache::forget(AuthController::ROLE_PERM_CACHE_KEY);
//         }
//     }

//     // GET /api/web/settings
//     public function index(Request $request): JsonResponse
//     {
//         if ($request->boolean('refresh')) {
//             Cache::forget(self::CACHE_INDEX_KEY);
//             Cache::forget(self::CACHE_DBSIZE_KEY);
//         }

//         // Ukuran DB di-cache 10 menit tersendiri karena query information_schema cukup berat
//         $dbSize = Cache::remember(self::CACHE_DBSIZE_KEY, now()->addMinutes(10), function () {
//             try {
//                 $connection = config('database.default');
//                 $dbName     = config("database.connections.{$connection}.database");
//                 if ($dbName) {
//                     $sizeResult = DB::selectOne(
//                         'SELECT SUM(data_length + index_length) / 1024 / 1024 AS size FROM information_schema.tables WHERE table_schema = ?',
//                         [$dbName]
//                     );
//                     return round((float) ($sizeResult->size ?? 0), 2);
//                 }
//             } catch (\Throwable $e) {
//                 return 'N/A';
//             }

//             return 'N/A';
//         });

//         $payload = Cache::remember(self::CACHE_INDEX_KEY, now()->addSeconds(60), function () {
//             $setting = CompanySetting::select(['id', 'name', 'address', 'phone', 'email', 'tax_rate'])
//                 ->where('id', 1)
//                 ->first();

//             if (!$setting) {
//                 $setting = CompanySetting::create([
//                     'id'       => 1,
//                     'name'     => 'PT Berlianmandiri Perkasa',
//                     'tax_rate' => 11.0,
//                 ]);
//             }

//             // 1 query tunggal untuk totalUsers + adminCount sekaligus
//             $userStats = DB::table('users')
//                 ->selectRaw("COUNT(*) as total_users, COALESCE(SUM(CASE WHEN role IN ('Admin', 'Direktur') THEN 1 ELSE 0 END), 0) as admin_count")
//                 ->first();

//             $totalUsers = (int) ($userStats->total_users ?? 0);
//             $adminCount = (int) ($userStats->admin_count ?? 0);
//             $staffCount = max(0, $totalUsers - $adminCount);

//             return [
//                 'setting'    => [
//                     'id'       => (int) $setting->id,
//                     'name'     => $setting->name,
//                     'address'  => $setting->address,
//                     'phone'    => $setting->phone,
//                     'email'    => $setting->email,
//                     'tax_rate' => (float) $setting->tax_rate,
//                 ],
//                 'totalUsers' => $totalUsers,
//                 'adminCount' => $adminCount,
//                 'staffCount' => $staffCount,
//             ];
//         });

//         $payload['dbSize'] = $dbSize;

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // PUT /api/web/settings
//     public function update(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'name'     => 'required|string|max:100',
//             'address'  => 'nullable|string',
//             'phone'    => 'nullable|string|max:20',
//             'email'    => 'nullable|email|max:100',
//             'tax_rate' => 'required|numeric|min:0',
//         ]);

//         try {
//             $setting = CompanySetting::firstOrCreate(
//                 ['id' => 1],
//                 ['name' => 'PT Berlianmandiri Perkasa', 'tax_rate' => 11.0]
//             );
//             $setting->update($validated);
//             $this->clearSettingsCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Profil Perusahaan berhasil diperbarui!',
//                 'data'    => $setting->fresh(['id', 'name', 'address', 'phone', 'email', 'tax_rate']),
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan pengaturan: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/settings/roles
//     public function rolePermissions(Request $request): JsonResponse
//     {
//         if ($request->boolean('refresh')) {
//             Cache::forget(self::CACHE_ROLES_KEY);
//         }

//         $payload = Cache::remember(self::CACHE_ROLES_KEY, now()->addSeconds(60), function () {
//             $setting = CompanySetting::select(['id', 'role_permissions'])
//                 ->where('id', 1)
//                 ->first();

//             if (!$setting) {
//                 $setting = CompanySetting::create([
//                     'id'       => 1,
//                     'name'     => 'PT Berlianmandiri Perkasa',
//                     'tax_rate' => 11.0,
//                 ]);
//             }

//             $rawPermissions = $setting->role_permissions
//                 ? json_decode($setting->role_permissions, true)
//                 : [];

//             // Normalisasi format lama (array nama menu) ke format 2D CRUD agar konsisten di React
//             $normalized = [];
//             foreach (self::ROLES as $role) {
//                 $rolePerms   = $rawPermissions[$role] ?? [];
//                 $isOldFormat = !empty($rolePerms) && isset($rolePerms[0]) && is_string($rolePerms[0]);

//                 if ($isOldFormat) {
//                     $mapped = [];
//                     foreach ($rolePerms as $oldMenu) {
//                         $mapped[$oldMenu] = ['C', 'R', 'U', 'D'];
//                     }
//                     $normalized[$role] = $mapped;
//                 } else {
//                     $normalized[$role] = is_array($rolePerms) ? $rolePerms : [];
//                 }
//             }

//             return [
//                 'roles'       => self::ROLES,
//                 'menus'       => self::MENUS,
//                 'permissions' => $normalized,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // PUT /api/web/settings/roles
//     public function updateRolePermissions(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'permissions' => 'nullable|array',
//         ]);

//         try {
//             $setting = CompanySetting::firstOrCreate(
//                 ['id' => 1],
//                 ['name' => 'PT Berlianmandiri Perkasa', 'tax_rate' => 11.0]
//             );

//             $setting->role_permissions = json_encode($validated['permissions'] ?? []);
//             $setting->save();

//             $this->clearSettingsCaches(false, true);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Matriks Hak Akses (Role) berhasil diperbarui dan diterapkan!',
//                 'data'    => $validated['permissions'] ?? [],
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan matriks hak akses: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // GET /api/web/settings/users
//     public function users(Request $request): JsonResponse
//     {
//         if ($request->boolean('refresh')) {
//             Cache::forget(self::CACHE_USERS_KEY);
//         }

//         $payload = Cache::remember(self::CACHE_USERS_KEY, now()->addSeconds(60), function () {
//             $users = User::orderBy('name', 'asc')
//                 ->get(['id', 'name', 'full_name', 'username', 'email', 'role'])
//                 ->map(fn($u) => [
//                     'id'        => (int) $u->id,
//                     'name'      => $u->name,
//                     'full_name' => $u->full_name,
//                     'username'  => $u->username,
//                     'email'     => $u->email,
//                     'role'      => $u->role ?? 'Staff',
//                 ])
//                 ->values();

//             return [
//                 'users' => $users,
//                 'roles' => self::ROLES,
//             ];
//         });

//         return response()->json([
//             'status' => 'success',
//             'data'   => $payload,
//         ]);
//     }

//     // PUT /api/web/settings/users/{id}
//     public function updateUser(Request $request, int $id): JsonResponse
//     {
//         $validated = $request->validate([
//             'role' => 'required|string|max:50',
//         ]);

//         $user     = User::findOrFail($id);
//         $authUser = $request->user();

//         if ($authUser && $user->id === $authUser->id && !in_array($validated['role'], ['Admin', 'Direktur'], true)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak: Anda tidak diizinkan menurunkan jabatan akun Anda sendiri (Anti-Lockout).',
//             ], 403);
//         }

//         $user->update(['role' => $validated['role']]);
//         $this->clearSettingsCaches(true, false);

//         $displayName = $user->full_name ?: $user->name;

//         return response()->json([
//             'status'  => 'success',
//             'message' => "Hak akses untuk {$displayName} berhasil diperbarui menjadi {$validated['role']}!",
//             'data'    => [
//                 'id'        => (int) $user->id,
//                 'name'      => $user->name,
//                 'full_name' => $user->full_name,
//                 'email'     => $user->email,
//                 'role'      => $user->role,
//             ],
//         ]);
//     }

//     // DELETE /api/web/settings/users/{id}
//     public function deleteUser(Request $request, int $id): JsonResponse
//     {
//         $user     = User::findOrFail($id);
//         $authUser = $request->user();

//         if ($authUser && $user->id === $authUser->id) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses Ditolak: Anda tidak dapat menghapus akun Anda sendiri.',
//             ], 403);
//         }

//         $user->delete();
//         $this->clearSettingsCaches(true, false);

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Akun pengguna berhasil dihapus permanen dari sistem ERP.',
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    private const CACHE_INDEX_KEY  = 'api_web_settings_index_v1';
    private const CACHE_ROLES_KEY  = 'api_web_settings_roles_v1';
    private const CACHE_USERS_KEY  = 'api_web_settings_users_v1';
    private const CACHE_DBSIZE_KEY = 'api_web_settings_dbsize_v1';

    private const ROLES = [
        'Admin',
        'Direktur',
        'HEAD/SPV',
        'Purchasing',
        'Gudang',
        'Developer',
    ];

    private const MENUS = [
        'Dashboard',
        'Persetujuan',
        'Penjualan',
        'Pembelian',
        'Biaya',
        'Produk',
        'Inventori',
        'Aset Tetap',
        'Kas & Bank',
        'Akun CoA',
        'Kontak',
        'Laporan Keuangan',
        'Pengaturan',
        'Penggajian',
    ];

    private function resolveSetting(array $columns = ['*']): CompanySetting
    {
        $setting = CompanySetting::select($columns)
            ->orderBy('id', 'asc')
            ->first();

        if (!$setting) {
            $setting = CompanySetting::create([
                'name'     => 'PT Berlianmandiri Perkasa',
                'tax_rate' => 11.0,
            ]);
        }

        return $setting;
    }

    private function clearSettingsCaches(bool $clearUsers = false, bool $clearRoles = false): void
    {
        Cache::forget(self::CACHE_INDEX_KEY);

        if ($clearUsers) {
            Cache::forget(self::CACHE_USERS_KEY);
        }

        if ($clearRoles) {
            Cache::forget(self::CACHE_ROLES_KEY);
            Cache::forget(AuthController::ROLE_PERM_CACHE_KEY);
            CompanySetting::clearPermissionsCache();
        }
    }

    // GET /api/web/settings
    public function index(Request $request): JsonResponse
    {
        if ($request->boolean('refresh')) {
            Cache::forget(self::CACHE_INDEX_KEY);
            Cache::forget(self::CACHE_DBSIZE_KEY);
        }

        // Ukuran DB di-cache 10 menit tersendiri karena query information_schema cukup berat
        $dbSize = Cache::remember(self::CACHE_DBSIZE_KEY, now()->addMinutes(10), function () {
            try {
                $connection = config('database.default');
                $dbName     = config("database.connections.{$connection}.database");
                if ($dbName) {
                    $sizeResult = DB::selectOne(
                        'SELECT SUM(data_length + index_length) / 1024 / 1024 AS size FROM information_schema.tables WHERE table_schema = ?',
                        [$dbName]
                    );
                    return round((float) ($sizeResult->size ?? 0), 2);
                }
            } catch (\Throwable $e) {
                return 'N/A';
            }

            return 'N/A';
        });

        $payload = Cache::remember(self::CACHE_INDEX_KEY, now()->addSeconds(60), function () {
            $setting = $this->resolveSetting(['id', 'name', 'address', 'phone', 'email', 'tax_rate']);

            // 1 query agregasi tunggal untuk totalUsers + adminCount
            $userStats = DB::table('users')
                ->selectRaw("COUNT(*) as total_users, COALESCE(SUM(CASE WHEN role IN ('Admin', 'Direktur') THEN 1 ELSE 0 END), 0) as admin_count")
                ->first();

            $totalUsers = (int) ($userStats->total_users ?? 0);
            $adminCount = (int) ($userStats->admin_count ?? 0);
            $staffCount = max(0, $totalUsers - $adminCount);

            return [
                'setting'    => [
                    'id'       => (int) $setting->id,
                    'name'     => $setting->name,
                    'address'  => $setting->address,
                    'phone'    => $setting->phone,
                    'email'    => $setting->email,
                    'tax_rate' => (float) $setting->tax_rate,
                ],
                'totalUsers' => $totalUsers,
                'adminCount' => $adminCount,
                'staffCount' => $staffCount,
            ];
        });

        $payload['dbSize'] = $dbSize;

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // PUT /api/web/settings
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'address'  => 'nullable|string',
            'phone'    => 'nullable|string|max:20',
            'email'    => 'nullable|email|max:100',
            'tax_rate' => 'required|numeric|min:0',
        ]);

        try {
            $setting = $this->resolveSetting();
            $setting->update($validated);
            $this->clearSettingsCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Profil Perusahaan berhasil diperbarui!',
                'data'    => [
                    'id'       => (int) $setting->id,
                    'name'     => $setting->name,
                    'address'  => $setting->address,
                    'phone'    => $setting->phone,
                    'email'    => $setting->email,
                    'tax_rate' => (float) $setting->tax_rate,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan pengaturan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // GET /api/web/settings/roles
    public function rolePermissions(Request $request): JsonResponse
    {
        if ($request->boolean('refresh')) {
            Cache::forget(self::CACHE_ROLES_KEY);
        }

        $payload = Cache::remember(self::CACHE_ROLES_KEY, now()->addSeconds(60), function () {
            $setting = $this->resolveSetting(['id', 'role_permissions']);

            $rawPermissions = $setting->role_permissions
                ? json_decode($setting->role_permissions, true)
                : [];

            // Normalisasi format lama (array nama menu 1D) ke format 2D CRUD agar konsisten di React
            $normalized = [];
            foreach (self::ROLES as $role) {
                $rolePerms   = $rawPermissions[$role] ?? [];
                $isOldFormat = !empty($rolePerms) && isset($rolePerms[0]) && is_string($rolePerms[0]);

                if ($isOldFormat) {
                    $mapped = [];
                    foreach ($rolePerms as $oldMenu) {
                        $mapped[$oldMenu] = ['C', 'R', 'U', 'D'];
                    }
                    $normalized[$role] = $mapped;
                } else {
                    $normalized[$role] = is_array($rolePerms) ? $rolePerms : [];
                }
            }

            return [
                'roles'       => self::ROLES,
                'menus'       => self::MENUS,
                'permissions' => $normalized,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // PUT /api/web/settings/roles
    public function updateRolePermissions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'permissions' => 'nullable|array',
        ]);

        try {
            $setting                   = $this->resolveSetting();
            $setting->role_permissions = json_encode($validated['permissions'] ?? []);
            $setting->save();

            $this->clearSettingsCaches(false, true);

            return response()->json([
                'status'  => 'success',
                'message' => 'Matriks Hak Akses (Role) berhasil diperbarui dan diterapkan!',
                'data'    => $validated['permissions'] ?? [],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan matriks hak akses: ' . $e->getMessage(),
            ], 500);
        }
    }

    // GET /api/web/settings/users
    public function users(Request $request): JsonResponse
    {
        if ($request->boolean('refresh')) {
            Cache::forget(self::CACHE_USERS_KEY);
        }

        $payload = Cache::remember(self::CACHE_USERS_KEY, now()->addSeconds(60), function () {
            // Query ringan tanpa Eloquent hydration
            $users = DB::table('users')
                ->orderBy('name', 'asc')
                ->get(['id', 'name', 'full_name', 'username', 'email', 'role'])
                ->map(fn($u) => [
                    'id'        => (int) $u->id,
                    'name'      => $u->name,
                    'full_name' => $u->full_name,
                    'username'  => $u->username,
                    'email'     => $u->email,
                    'role'      => $u->role ?? 'Staff',
                ])
                ->values();

            return [
                'users' => $users,
                'roles' => self::ROLES,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // PUT /api/web/settings/users/{id}
    public function updateUser(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', 'max:50', Rule::in(self::ROLES)],
        ]);

        $user     = User::findOrFail($id);
        $authUser = $request->user();

        if (
            $authUser &&
            $user->id === $authUser->id &&
            !in_array($validated['role'], ['Admin', 'Direktur', 'Developer'], true)
        ) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses Ditolak: Anda tidak diizinkan menurunkan jabatan akun Anda sendiri (Anti-Lockout).',
            ], 403);
        }

        $user->update(['role' => $validated['role']]);
        $this->clearSettingsCaches(true, false);

        $displayName = $user->full_name ?: $user->name;

        return response()->json([
            'status'  => 'success',
            'message' => "Hak akses untuk {$displayName} berhasil diperbarui menjadi {$validated['role']}!",
            'data'    => [
                'id'        => (int) $user->id,
                'name'      => $user->name,
                'full_name' => $user->full_name,
                'username'  => $user->username,
                'email'     => $user->email,
                'role'      => $user->role,
            ],
        ]);
    }

    // DELETE /api/web/settings/users/{id}
    public function deleteUser(Request $request, int $id): JsonResponse
    {
        $user     = User::findOrFail($id);
        $authUser = $request->user();

        if ($authUser && $user->id === $authUser->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses Ditolak: Anda tidak dapat menghapus akun Anda sendiri.',
            ], 403);
        }

        $user->delete();
        $this->clearSettingsCaches(true, false);

        return response()->json([
            'status'  => 'success',
            'message' => 'Akun pengguna berhasil dihapus permanen dari sistem ERP.',
        ]);
    }
}
