<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\LoginActivity;
// use App\Models\User;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Hash;

// class ProfileController extends Controller
// {
//     private function formatUser(User $user): array
//     {
//         return [
//             'id'                  => $user->id,
//             'full_name'           => $user->full_name,
//             'name'                => $user->name,
//             'username'            => $user->username,
//             'email'               => $user->email,
//             'phone'               => $user->phone,
//             'role'                => $user->role ?? 'Staff',
//             'email_notifications' => (bool) ($user->email_notifications ?? true),
//         ];
//     }

//     // GET /api/web/profile
//     public function index(Request $request): JsonResponse
//     {
//         /** @var User $user */
//         $user = $request->user();

//         Carbon::setLocale('id');
//         $loginLogs = LoginActivity::where('user_id', $user->id)
//             ->orderBy('created_at', 'desc')
//             ->take(5)
//             ->get()
//             ->map(function ($log) {
//                 return [
//                     'id'              => $log->id,
//                     'ip_address'      => $log->ip_address,
//                     'user_agent'      => $log->user_agent,
//                     'created_at'      => $log->created_at ? $log->created_at->toIso8601String() : null,
//                     'formatted_time'  => $log->created_at
//                         ? Carbon::parse($log->created_at)->translatedFormat('d M Y, H:i') . ' WIB'
//                         : '-',
//                 ];
//             })
//             ->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'user'      => $this->formatUser($user),
//                 'loginLogs' => $loginLogs,
//             ],
//         ]);
//     }

//     // PUT /api/web/profile
//     public function update(Request $request): JsonResponse
//     {
//         /** @var User $user */
//         $user = $request->user();

//         $validated = $request->validate([
//             'full_name'           => 'nullable|string|max:255',
//             'name'                => 'required|string|max:255',
//             'username'            => 'required|string|max:255|unique:users,username,' . $user->id,
//             'email'               => 'nullable|email|max:255|unique:users,email,' . $user->id,
//             'phone'               => 'nullable|string|max:50',
//             'email_notifications' => 'nullable|boolean',
//             'password'            => 'nullable|string|min:6|confirmed',
//         ]);

//         try {
//             $user->full_name           = $validated['full_name'] ?? null;
//             $user->name                = $validated['name'];
//             $user->username            = $validated['username'];
//             $user->email               = $validated['email'] ?? $user->email;
//             $user->phone               = $validated['phone'] ?? $user->phone;
//             $user->email_notifications = $request->boolean('email_notifications') ? 1 : 0;

//             if (!empty($validated['password'])) {
//                 $user->password = Hash::make($validated['password']);
//             }

//             $user->save();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Data profil dan keamanan berhasil diperbarui!',
//                 'data'    => $this->formatUser($user->fresh()),
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui profil: ' . $e->getMessage(),
//             ], 500);
//         }
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    private function loginLogsCacheKey(int $userId): string
    {
        return "api_web_profile_logs_u{$userId}_v1";
    }

    private function formatUser(User $user): array
    {
        return [
            'id'                  => (int) $user->id,
            'full_name'           => $user->full_name,
            'name'                => $user->name,
            'username'            => $user->username,
            'email'               => $user->email,
            'phone'               => $user->phone,
            'role'                => $user->role ?? 'Staff',
            'email_notifications' => (bool) ($user->email_notifications ?? true),
        ];
    }

    // GET /api/web/profile
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user     = $request->user();
        $cacheKey = $this->loginLogsCacheKey($user->id);

        if ($request->boolean('refresh')) {
            Cache::forget($cacheKey);
        }

        // Cache 5 aktivitas login terakhir per user selama 60 detik (kolom minimal, tanpa Eloquent hydration)
        $loginLogs = Cache::remember($cacheKey, now()->addSeconds(60), function () use ($user) {
            Carbon::setLocale('id');

            return DB::table('login_activities')
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'ip_address', 'user_agent', 'created_at'])
                ->map(function ($log) {
                    $dt = $log->created_at ? Carbon::parse($log->created_at) : null;

                    return [
                        'id'             => (int) $log->id,
                        'ip_address'     => $log->ip_address,
                        'user_agent'     => $log->user_agent,
                        'created_at'     => $dt ? $dt->toIso8601String() : null,
                        'formatted_time' => $dt ? $dt->translatedFormat('d M Y, H:i') . ' WIB' : '-',
                    ];
                })
                ->values();
        });

        return response()->json([
            'status' => 'success',
            'data'   => [
                'user'      => $this->formatUser($user),
                'loginLogs' => $loginLogs,
            ],
        ]);
    }

    // PUT /api/web/profile
    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'full_name'           => 'nullable|string|max:255',
            'name'                => 'required|string|max:255',
            'username'            => 'required|string|max:255|unique:users,username,' . $user->id,
            'email'               => 'nullable|email|max:255|unique:users,email,' . $user->id,
            'phone'               => 'nullable|string|max:50',
            'email_notifications' => 'nullable|boolean',
            'password'            => 'nullable|string|min:6|confirmed',
        ]);

        try {
            $user->full_name           = $validated['full_name'] ?? null;
            $user->name                = $validated['name'];
            $user->username            = $validated['username'];
            $user->email               = $validated['email'] ?? $user->email;
            $user->phone               = $validated['phone'] ?? $user->phone;
            $user->email_notifications = $request->boolean('email_notifications') ? 1 : 0;

            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();

            // Invalidasi cache daftar pengguna agar perubahan nama/email langsung sinkron di Pengaturan
            Cache::forget('api_web_settings_users_v1');

            return response()->json([
                'status'  => 'success',
                'message' => 'Data profil dan keamanan berhasil diperbarui!',
                'data'    => $this->formatUser($user),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui profil: ' . $e->getMessage(),
            ], 500);
        }
    }
}