<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\User;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Hash;

// class AuthController extends Controller
// {
//     // POST /api/web/auth/login
//     public function login(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'username' => 'required|string',
//             'password' => 'required|string',
//             'remember' => 'nullable|boolean',
//         ]);

//         $loginField = filter_var($validated['username'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

//         $user = User::where($loginField, $validated['username'])->first();

//         if (!$user || !Hash::check($validated['password'], $user->password)) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Username/Email atau Password salah.',
//                 'error'   => 'Username/Email atau Password salah.',
//             ], 401);
//         }

//         // Buat token Sanctum baru
//         $token = $user->createToken('web-auth-token')->plainTextToken;

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Login berhasil.',
//             'token'   => $token,
//             'user'    => [
//                 'id'          => $user->id,
//                 'username'    => $user->username,
//                 'full_name'   => $user->full_name ?: $user->name,
//                 'email'       => $user->email,
//                 'role'        => $user->role,
//                 'permissions' => $user->permissions ?? '',
//             ],
//         ]);
//     }

//     // POST /api/web/auth/register
//     public function register(Request $request): JsonResponse
//     {
//         // Ubah string kosong pada email menjadi null agar validasi unique/email tidak gagal
//         if ($request->has('email') && trim((string) $request->email) === '') {
//             $request->merge(['email' => null]);
//         }

//         $validated = $request->validate([
//             'full_name' => 'required|string|max:100',
//             'username'  => 'required|string|max:50|unique:users,username',
//             'email'     => 'nullable|email|max:255|unique:users,email',
//             'password'  => 'required|string|min:6',
//             'role'      => 'required|in:Admin,Gudang,Developer,Direktur,HEAD/SPV,Purchasing',
//         ]);

//         try {
//             $user = User::create([
//                 'name'        => $validated['full_name'],
//                 'full_name'   => $validated['full_name'],
//                 'username'    => $validated['username'],
//                 'email'       => $validated['email'] ?? null,
//                 'password'    => Hash::make($validated['password']),
//                 'role'        => $validated['role'],
//                 'permissions' => '',
//             ]);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Akun berhasil didaftarkan! Silakan Login.',
//                 'user'    => [
//                     'id'          => $user->id,
//                     'username'    => $user->username,
//                     'full_name'   => $user->full_name,
//                     'email'       => $user->email,
//                     'role'        => $user->role,
//                     'permissions' => $user->permissions ?? '',
//                 ],
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal mendaftarkan akun.',
//                 'error'   => 'Gagal mendaftarkan akun.',
//             ], 500);
//         }
//     }

//     // GET /api/web/auth/me (Cek sesi token aktif)
//     public function me(Request $request): JsonResponse
//     {
//         $user = $request->user();

//         return response()->json([
//             'status' => 'success',
//             'user'   => [
//                 'id'          => $user->id,
//                 'username'    => $user->username,
//                 'full_name'   => $user->full_name ?: $user->name,
//                 'email'       => $user->email,
//                 'role'        => $user->role,
//                 'permissions' => $user->permissions ?? '',
//             ],
//         ]);
//     }

//     // POST /api/web/auth/logout
//     public function logout(Request $request): JsonResponse
//     {
//         $request->user()?->currentAccessToken()?->delete();

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Logout berhasil.',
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
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public const ROLE_PERM_CACHE_KEY = 'api_web_auth_role_permissions_v1';

    // private function getRolePermissions(): ?array
    // {
    //     return Cache::remember(self::ROLE_PERM_CACHE_KEY, now()->addSeconds(60), function () {
    //         $raw = CompanySetting::where('id', 1)->value('role_permissions');
    //         if (!$raw) {
    //             return null;
    //         }

    //         $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
    //         if (!is_array($decoded) || empty($decoded)) {
    //             return null;
    //         }

    //         // Normalisasi format lama (array nama menu 1D) ke format 2D CRUD agar konsisten
    //         $normalized = [];
    //         foreach ($decoded as $role => $rolePerms) {
    //             if (!is_array($rolePerms)) {
    //                 continue;
    //             }
    //             $isOldFormat = !empty($rolePerms) && isset($rolePerms[0]) && is_string($rolePerms[0]);
    //             if ($isOldFormat) {
    //                 $mapped = [];
    //                 foreach ($rolePerms as $oldMenu) {
    //                     $mapped[$oldMenu] = ['C', 'R', 'U', 'D'];
    //                 }
    //                 $normalized[$role] = $mapped;
    //             } else {
    //                 $normalized[$role] = $rolePerms;
    //             }
    //         }

    //         return empty($normalized) ? null : $normalized;
    //     });
    // }

    private function getRolePermissions(bool $forceRefresh = false): ?array
    {
        return CompanySetting::getNormalizedPermissions($forceRefresh);
    }

    private function formatUserPayload(User $user): array
    {
        return [
            'id'               => $user->id,
            'username'         => $user->username,
            'full_name'        => $user->full_name ?: $user->name,
            'email'            => $user->email,
            'role'             => $user->role,
            'permissions'      => $user->permissions ?? '',
            'role_permissions' => $this->getRolePermissions(),
        ];
    }

    // POST /api/web/auth/login
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'remember' => 'nullable|boolean',
        ]);

        $loginField = filter_var($validated['username'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($loginField, $validated['username'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Username/Email atau Password salah.',
                'error'   => 'Username/Email atau Password salah.',
            ], 401);
        }

        $token = $user->createToken('web-auth-token')->plainTextToken;

        return response()->json([
            'status'  => 'success',
            'message' => 'Login berhasil.',
            'token'   => $token,
            'user'    => $this->formatUserPayload($user),
        ]);
    }

    // POST /api/web/auth/register
    public function register(Request $request): JsonResponse
    {
        if ($request->has('email') && trim((string) $request->email) === '') {
            $request->merge(['email' => null]);
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:100',
            'username'  => 'required|string|max:50|unique:users,username',
            'email'     => 'nullable|email|max:255|unique:users,email',
            'password'  => 'required|string|min:6',
            'role'      => 'required|in:Admin,Gudang,Developer,Direktur,HEAD/SPV,Purchasing',
        ]);

        try {
            $user = User::create([
                'name'        => $validated['full_name'],
                'full_name'   => $validated['full_name'],
                'username'    => $validated['username'],
                'email'       => $validated['email'] ?? null,
                'password'    => Hash::make($validated['password']),
                'role'        => $validated['role'],
                'permissions' => '',
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Akun berhasil didaftarkan! Silakan Login.',
                'user'    => $this->formatUserPayload($user),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mendaftarkan akun.',
                'error'   => 'Gagal mendaftarkan akun.',
            ], 500);
        }
    }

    // GET /api/web/auth/me (Cek sesi token aktif + sync role & matrix terbaru)
    public function me(Request $request): JsonResponse
    {
        if ($request->boolean('refresh')) {
            Cache::forget(self::ROLE_PERM_CACHE_KEY);
        }

        $user = $request->user();

        return response()->json([
            'status' => 'success',
            'user'   => $this->formatUserPayload($user),
        ]);
    }

    // POST /api/web/auth/logout
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Logout berhasil.',
        ]);
    }
}
