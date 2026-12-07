<?php

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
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
        $user = $request->user();
        $userRole = $user->role ?? '';

        if (!in_array($userRole, ['Direktur', 'Developer', 'Admin', 'HEAD/SPV'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin melihat Activity Log.',
            ], 403);
        }

        $query = AuditLog::with('user')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('table_name')) {
            $query->where('table_name', $request->table_name);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%")
                    ->orWhere('table_name', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('name', 'like', "%{$search}%")
                            ->orWhere('full_name', 'like', "%{$search}%");
                    });
            });
        }

        $paginated = $query->paginate(20)->withQueryString();

        $logs = collect($paginated->items())->map(function ($log) {
            return [
                'id'          => $log->id,
                'user_id'     => $log->user_id,
                'action'      => $log->action,
                'module'      => $log->module,
                'table_name'  => $log->table_name,
                'description' => $log->description,
                'ip_address'  => $log->ip_address,
                'old_data'    => $this->normalizePayload($log->old_data),
                'new_data'    => $this->normalizePayload($log->new_data),
                'created_at'  => $log->created_at ? $log->created_at->toIso8601String() : null,
                'user'        => $log->user ? [
                    'id'        => $log->user->id,
                    'name'      => $log->user->name,
                    'full_name' => $log->user->full_name,
                    'role'      => $log->user->role,
                ] : null,
            ];
        })->values();

        $tables = AuditLog::whereNotNull('table_name')
            ->where('table_name', '!=', '')
            ->distinct()
            ->orderBy('table_name')
            ->pluck('table_name')
            ->values();

        $actions = AuditLog::whereNotNull('action')
            ->where('action', '!=', '')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->values();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'logs'       => $logs,
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'per_page'     => $paginated->perPage(),
                    'total'        => $paginated->total(),
                    'from'         => $paginated->firstItem(),
                    'to'           => $paginated->lastItem(),
                ],
                'tables'     => $tables,
                'actions'    => $actions,
            ],
        ]);
    }
}