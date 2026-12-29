<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\AuditLog;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;

// class AuditLogController extends Controller
// {
//     private function normalizePayload($value)
//     {
//         if (is_string($value)) {
//             $decoded = json_decode($value, true);
//             return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
//         }
//         return $value;
//     }

//     // GET /api/web/audit-logs?search=...&action=...&table_name=...&date=...&page=1
//     public function index(Request $request): JsonResponse
//     {
//         $user = $request->user();
//         $userRole = $user->role ?? '';

//         if (!in_array($userRole, ['Direktur', 'Developer', 'Admin', 'HEAD/SPV'])) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin melihat Activity Log.',
//             ], 403);
//         }

//         $query = AuditLog::with('user')
//             ->orderBy('created_at', 'desc')
//             ->orderBy('id', 'desc');

//         if ($request->filled('action')) {
//             $query->where('action', $request->action);
//         }

//         if ($request->filled('table_name')) {
//             $query->where('table_name', $request->table_name);
//         }

//         if ($request->filled('date')) {
//             $query->whereDate('created_at', $request->date);
//         }

//         if ($request->filled('search')) {
//             $search = $request->search;
//             $query->where(function ($q) use ($search) {
//                 $q->where('description', 'like', "%{$search}%")
//                     ->orWhere('module', 'like', "%{$search}%")
//                     ->orWhere('table_name', 'like', "%{$search}%")
//                     ->orWhere('ip_address', 'like', "%{$search}%")
//                     ->orWhereHas('user', function ($u) use ($search) {
//                         $u->where('name', 'like', "%{$search}%")
//                             ->orWhere('full_name', 'like', "%{$search}%");
//                     });
//             });
//         }

//         $paginated = $query->paginate(20)->withQueryString();

//         $logs = collect($paginated->items())->map(function ($log) {
//             return [
//                 'id'          => $log->id,
//                 'user_id'     => $log->user_id,
//                 'action'      => $log->action,
//                 'module'      => $log->module,
//                 'table_name'  => $log->table_name,
//                 'description' => $log->description,
//                 'ip_address'  => $log->ip_address,
//                 'old_data'    => $this->normalizePayload($log->old_data),
//                 'new_data'    => $this->normalizePayload($log->new_data),
//                 'created_at'  => $log->created_at ? $log->created_at->toIso8601String() : null,
//                 'user'        => $log->user ? [
//                     'id'        => $log->user->id,
//                     'name'      => $log->user->name,
//                     'full_name' => $log->user->full_name,
//                     'role'      => $log->user->role,
//                 ] : null,
//             ];
//         })->values();

//         $tables = AuditLog::whereNotNull('table_name')
//             ->where('table_name', '!=', '')
//             ->distinct()
//             ->orderBy('table_name')
//             ->pluck('table_name')
//             ->values();

//         $actions = AuditLog::whereNotNull('action')
//             ->where('action', '!=', '')
//             ->distinct()
//             ->orderBy('action')
//             ->pluck('action')
//             ->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'logs'       => $logs,
//                 'pagination' => [
//                     'current_page' => $paginated->currentPage(),
//                     'last_page'    => $paginated->lastPage(),
//                     'per_page'     => $paginated->perPage(),
//                     'total'        => $paginated->total(),
//                     'from'         => $paginated->firstItem(),
//                     'to'           => $paginated->lastItem(),
//                 ],
//                 'tables'     => $tables,
//                 'actions'    => $actions,
//             ],
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuditLogController extends Controller
{
    private const META_CACHE_KEY = 'api_web_audit_logs_meta_v1';

    private function normalizePayload($value)
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
        }
        return $value;
    }

    // GET /api/web/audit-logs?search=...&action=...&table_name=...&date=...&page=1
    public function index(Request $request): JsonResponse
    {
        $user     = $request->user();
        $userRole = $user->role ?? '';

        if (!in_array($userRole, ['Direktur', 'Developer', 'Admin', 'HEAD/SPV'], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin melihat Activity Log.',
            ], 403);
        }

        $search    = trim((string) $request->query('search', ''));
        $action    = trim((string) $request->query('action', ''));
        $tableName = trim((string) $request->query('table_name', ''));
        $date      = trim((string) $request->query('date', ''));
        $page      = max(1, (int) $request->query('page', 1));
        $perPage   = min(500, max(1, (int) $request->query('per_page', 20)));
        $refresh   = $request->boolean('refresh');

        $queryCacheKey = 'api_web_audit_logs_v2_' . md5("{$page}|{$action}|{$tableName}|{$date}|" . strtolower($search));

        if ($refresh) {
            Cache::forget($queryCacheKey);
            Cache::forget(self::META_CACHE_KEY);
        }

        // 1. Cache daftar dropdown filter (tables & actions) selama 5 menit agar tidak scan DISTINCT tiap klik halaman
        $meta = Cache::remember(self::META_CACHE_KEY, now()->addMinutes(5), function () {
            $tables = DB::table('audit_logs')
                ->whereNotNull('table_name')
                ->where('table_name', '!=', '')
                ->distinct()
                ->orderBy('table_name', 'asc')
                ->pluck('table_name')
                ->values();

            $actions = DB::table('audit_logs')
                ->whereNotNull('action')
                ->where('action', '!=', '')
                ->distinct()
                ->orderBy('action', 'asc')
                ->pluck('action')
                ->values();

            return [
                'tables'  => $tables,
                'actions' => $actions,
            ];
        });

        // 2. Cache hasil paginasi log selama 30 detik (bypass otomatis via ?refresh=1)
        $result = Cache::remember($queryCacheKey, now()->addSeconds(30), function () use ($search, $action, $tableName, $date, $page, $perPage) {
            $query = DB::table('audit_logs')
                ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
                ->orderByDesc('audit_logs.created_at')
                ->orderByDesc('audit_logs.id');

            if ($action !== '') {
                $query->where('audit_logs.action', $action);
            }

            if ($tableName !== '') {
                $query->where('audit_logs.table_name', $tableName);
            }

            // Range scan ramah Index MySQL (menggantikan whereDate)
            if ($date !== '') {
                $dayStart = Carbon::parse($date)->startOfDay()->toDateTimeString();
                $nextDay  = Carbon::parse($date)->addDay()->startOfDay()->toDateTimeString();
                $query->where('audit_logs.created_at', '>=', $dayStart)
                    ->where('audit_logs.created_at', '<', $nextDay);
            }

            if ($search !== '') {
                $like = "%{$search}%";
                $query->where(function ($q) use ($like) {
                    $q->where('audit_logs.description', 'like', $like)
                        ->orWhere('audit_logs.module', 'like', $like)
                        ->orWhere('audit_logs.table_name', 'like', $like)
                        ->orWhere('audit_logs.ip_address', 'like', $like)
                        ->orWhere('users.name', 'like', $like)
                        ->orWhere('users.full_name', 'like', $like);
                });
            }

            $paginated = $query->paginate(20, [
                'audit_logs.id',
                'audit_logs.user_id',
                'audit_logs.action',
                'audit_logs.module',
                'audit_logs.table_name',
                'audit_logs.description',
                'audit_logs.ip_address',
                'audit_logs.old_data',
                'audit_logs.new_data',
                'audit_logs.created_at',
                'users.id as u_id',
                'users.name as u_name',
                'users.full_name as u_full_name',
                'users.role as u_role',
            ], 'page', $page);

            $logs = collect($paginated->items())->map(function ($log) {
                return [
                    'id'          => (int) $log->id,
                    'user_id'     => $log->user_id !== null ? (int) $log->user_id : null,
                    'action'      => $log->action,
                    'module'      => $log->module,
                    'table_name'  => $log->table_name,
                    'description' => $log->description,
                    'ip_address'  => $log->ip_address,
                    'old_data'    => $this->normalizePayload($log->old_data),
                    'new_data'    => $this->normalizePayload($log->new_data),
                    'created_at'  => $log->created_at ? Carbon::parse($log->created_at)->toIso8601String() : null,
                    'user'        => $log->u_id !== null ? [
                        'id'        => (int) $log->u_id,
                        'name'      => $log->u_name,
                        'full_name' => $log->u_full_name,
                        'role'      => $log->u_role,
                    ] : null,
                ];
            })->values();

            return [
                'logs'       => $logs,
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'per_page'     => $paginated->perPage(),
                    'total'        => $paginated->total(),
                    'from'         => $paginated->firstItem(),
                    'to'           => $paginated->lastItem(),
                ],
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => [
                'logs'       => $result['logs'],
                'pagination' => $result['pagination'],
                'tables'     => $meta['tables'],
                'actions'    => $meta['actions'],
            ],
        ]);
    }
}
