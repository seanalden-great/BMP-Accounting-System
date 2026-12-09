<?php

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;
// use Illuminate\Support\Facades\Auth;

// class CompanySetting extends Model
// {
//     public $timestamps = false;
//     protected $table = 'company_settings'; // Menyesuaikan snake_case

//     protected $fillable = [
//         'name',
//         'address',
//         'phone',
//         'email',
//         'tax_rate',
//         'role_permissions'
//     ];

//     // ==============================================================
//     // FUNGSI HELPER GLOBAL UNTUK CEK HAK AKSES (BISA DIPANGGIL DARI VIEW MANAPUN)
//     // ==============================================================
//     public static function hasAccess($menuName)
//     {
//         $userRole = Auth::user()->role ?? 'Staff';
//         $setting = self::first();
//         $perms = $setting && $setting->role_permissions ? json_decode($setting->role_permissions, true) : [];

//         if (empty($perms)) return in_array($userRole, ['Admin', 'Direktur']);
//         if (isset($perms[$userRole][0]) && is_string($perms[$userRole][0])) return in_array($menuName, $perms[$userRole]);

//         return isset($perms[$userRole][$menuName]) && in_array('R', $perms[$userRole][$menuName]);
//     }

//     public static function canAction($actionLetter, $menuName)
//     {
//         $userRole = Auth::user()->role ?? 'Staff';
//         // Admin dan Direktur secara default kebal dan bisa melakukan semua aksi jika matriks kosong
//         if (in_array($userRole, ['Admin', 'Direktur']) && self::count() == 0) return true;

//         $setting = self::first();
//         $perms = $setting && $setting->role_permissions ? json_decode($setting->role_permissions, true) : [];

//         if (empty($perms)) return in_array($userRole, ['Admin', 'Direktur']);
//         // Jika masih pakai database versi lama (Array 1D), bebaskan aksi
//         if (isset($perms[$userRole][0]) && is_string($perms[$userRole][0])) return true;

//         return isset($perms[$userRole][$menuName]) && in_array($actionLetter, $perms[$userRole][$menuName]);
//     }
// }

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class CompanySetting extends Model
{
    public $timestamps = false;
    protected $table = 'company_settings';

    public const ROLE_PERM_CACHE_KEY = 'company_setting_role_permissions_v1';

    private static ?array $memoryPerms = null;
    private static bool $memoryLoaded  = false;

    protected $fillable = [
        'name',
        'address',
        'phone',
        'email',
        'tax_rate',
        'role_permissions',
    ];

    protected static function booted(): void
    {
        static::saved(fn() => self::clearPermissionsCache());
        static::deleted(fn() => self::clearPermissionsCache());
    }

    public static function clearPermissionsCache(): void
    {
        self::$memoryPerms  = null;
        self::$memoryLoaded = false;

        Cache::forget(self::ROLE_PERM_CACHE_KEY);
        Cache::forget('api_web_auth_role_permissions_v1');
        Cache::forget('api_web_settings_roles_v1');
    }

    private static function normalizeRoleName(string $role): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', $role));
    }

    private static function resolveUserRole(?string $overrideRole = null): string
    {
        if ($overrideRole !== null && $overrideRole !== '') {
            return $overrideRole;
        }

        $user = (function_exists('request') && request() ? request()->user() : null)
            ?? Auth::user();

        return (string) ($user->role ?? 'Staff');
    }

    /**
     * Ambil seluruh matriks role_permissions dalam format 2D CRUD terstandar:
     * [ 'HEAD/SPV' => [ 'Dashboard' => ['C', 'R', 'U', 'D'], ... ] ]
     */
    public static function getNormalizedPermissions(bool $forceRefresh = false): ?array
    {
        if ($forceRefresh) {
            self::clearPermissionsCache();
        }

        if (self::$memoryLoaded) {
            return self::$memoryPerms;
        }

        $perms = Cache::remember(self::ROLE_PERM_CACHE_KEY, now()->addSeconds(60), function () {
            $raw = self::where('id', 1)->value('role_permissions')
                ?? self::query()->value('role_permissions');

            if (!$raw) {
                return null;
            }

            $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
            if (!is_array($decoded) || empty($decoded)) {
                return null;
            }

            $normalized = [];
            foreach ($decoded as $role => $rolePerms) {
                if (!is_array($rolePerms)) {
                    continue;
                }

                $isOldFormat = !empty($rolePerms)
                    && isset($rolePerms[0])
                    && is_string($rolePerms[0]);

                if ($isOldFormat) {
                    $mapped = [];
                    foreach ($rolePerms as $oldMenu) {
                        $mapped[$oldMenu] = ['C', 'R', 'U', 'D'];
                    }
                    $normalized[$role] = $mapped;
                } else {
                    $normalized[$role] = $rolePerms;
                }
            }

            return empty($normalized) ? null : $normalized;
        });

        self::$memoryPerms  = $perms;
        self::$memoryLoaded = true;

        return $perms;
    }

    // ==============================================================
    // HELPER GLOBAL CEK HAK AKSES (SINKRON DENGAN FRONTEND RBAC)
    // ==============================================================
    public static function hasAccess(string $menuName, ?string $role = null): bool
    {
        return self::canAction('R', $menuName, $role);
    }

    public static function canAction(string $actionLetter, string $menuName, ?string $role = null): bool
    {
        $userRole     = self::resolveUserRole($role);
        $normUserRole = self::normalizeRoleName($userRole);
        $perms        = self::getNormalizedPermissions();

        // Fallback jika matriks belum pernah dikonfigurasi di database
        if (empty($perms)) {
            return in_array($normUserRole, ['ADMIN', 'DIREKTUR', 'DEVELOPER'], true);
        }

        // Cocokkan nama role secara toleran terhadap spasi & kapitalisasi (HEAD/SPV == HEAD / SPV)
        $roleData = null;
        foreach ($perms as $roleKey => $menuMap) {
            if (self::normalizeRoleName((string) $roleKey) === $normUserRole) {
                $roleData = $menuMap;
                break;
            }
        }

        if (!is_array($roleData) || !isset($roleData[$menuName])) {
            return false;
        }

        $actions = $roleData[$menuName];
        return is_array($actions) && in_array(strtoupper($actionLetter), $actions, true);
    }
}
