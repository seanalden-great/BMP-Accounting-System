<?php

// namespace App\Http\Controllers;

// use App\Models\AuditLog;
// use Illuminate\Http\Request;

// class AuditLogController extends Controller
// {
//     public function index(Request $request)
//     {
//         // Pastikan hanya atasan yang boleh mengintip log ini
//         if (!in_array(auth()->user()->role, ['Admin', 'Direktur'])) {
//             return redirect()->route('dashboard')->with('error', 'Akses ditolak ke Audit Trail.');
//         }

//         $query = AuditLog::with('user')->orderBy('id', 'desc');

//         if ($request->has('module') && $request->module != '') {
//             $query->where('module', $request->module);
//         }

//         $logs = $query->paginate(50); // Pagination agar tidak berat saat data mencapai ribuan
//         $modules = AuditLog::select('module')->distinct()->pluck('module');

//         return view('audit_logs.index', compact('logs', 'modules'));
//     }
// }

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        // Hanya SuperAdmin / Direktur / Developer / Admin (atau sesuai RBAC) yang bisa melihat Log
        $userRole = Auth::user()->role ?? '';
        if (!in_array($userRole, ['Direktur', 'Developer', 'Admin', 'HEAD/SPV'])) {
            return redirect()->route('dashboard')->with('error', 'Akses ditolak: Anda tidak memiliki izin melihat Activity Log.');
        }

        $query = AuditLog::with('user')->orderBy('created_at', 'desc')->orderBy('id', 'desc');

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
                  ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%")->orWhere('full_name', 'like', "%{$search}%"));
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        $tables = AuditLog::whereNotNull('table_name')->distinct()->orderBy('table_name')->pluck('table_name');
        $actions = AuditLog::whereNotNull('action')->distinct()->orderBy('action')->pluck('action');

        return view('audit_logs.index', compact('logs', 'tables', 'actions'));
    }
}
