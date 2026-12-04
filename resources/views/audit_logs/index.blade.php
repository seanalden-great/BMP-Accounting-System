<!-- resources/views/audit_logs/index.blade.php -->
{{-- @extends('layouts.app')

@section('content')
<div class="space-y-6 pb-10 relative">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                <i data-feather="shield" class="w-7 h-7 text-rose-600"></i> Audit Trail (Log Aktivitas)
            </h1>
            <p class="text-slate-500 mt-1">Pantau seluruh rekam jejak perubahan data krusial di dalam sistem ERP</p>
        </div>
    </div>

    <!-- FILTER PENCARIAN BERDASARKAN MODUL -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
        <form method="GET" action="{{ route('audit.index') }}" class="flex flex-col sm:flex-row items-center gap-4">
            <div class="flex items-center gap-3 w-full sm:w-auto">
                <div class="p-2 bg-rose-50 text-rose-600 rounded-lg shrink-0">
                    <i data-feather="filter" class="w-5 h-5"></i>
                </div>
                <select name="module" onchange="this.form.submit()" class="w-full sm:w-64 border border-slate-300 rounded-lg px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-rose-500 text-slate-700 font-medium transition-all">
                    <option value="">-- Semua Modul Sistem --</option>
                    @foreach($modules as $mod)
                        <option value="{{ $mod }}" {{ request('module') == $mod ? 'selected' : '' }}>{{ $mod }}</option>
                    @endforeach
                </select>
            </div>

            @if(request('module'))
                <a href="{{ route('audit.index') }}" class="text-slate-500 hover:text-rose-600 text-sm font-bold flex items-center gap-1 bg-slate-100 hover:bg-rose-50 px-4 py-2.5 rounded-lg transition-colors">
                    <i data-feather="x" class="w-4 h-4"></i> Reset Filter
                </a>
            @endif
        </form>
    </div>

    <!-- TABEL REKAM JEJAK -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[1000px]">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="p-4 text-sm font-semibold text-slate-600 w-40">Waktu Kejadian</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 w-48">User Pelaku</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center w-32">Aksi</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 w-40">Modul</th>
                        <th class="p-4 text-sm font-semibold text-slate-600">Rincian Aktivitas</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center w-32">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($logs as $log)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="p-4 text-sm text-slate-600 font-mono">{{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s') }}</td>
                        <td class="p-4">
                            <p class="text-sm font-bold text-slate-800">{{ $log->user->name ?? 'Sistem / Guest' }}</p>
                            <p class="text-[10px] text-slate-400 font-medium uppercase mt-0.5">{{ $log->user->role ?? 'SISTEM' }}</p>
                        </td>
                        <td class="p-4 text-center">
                            @php
                                $action = strtoupper($log->action);
                                // Logika Label Warna Otomatis berdasarkan Kata Kunci
                                $color = 'bg-slate-100 text-slate-700 border-slate-200';

                                if (str_contains($action, 'BUAT') || str_contains($action, 'TAMBAH')) {
                                    $color = 'bg-emerald-100 text-emerald-700 border-emerald-200';
                                } elseif (str_contains($action, 'UBAH') || str_contains($action, 'EDIT')) {
                                    $color = 'bg-blue-100 text-blue-700 border-blue-200';
                                } elseif (str_contains($action, 'HAPUS') || str_contains($action, 'DELETE')) {
                                    $color = 'bg-red-100 text-red-700 border-red-200';
                                } elseif (str_contains($action, 'SETUJU') || str_contains($action, 'APPROVE')) {
                                    $color = 'bg-indigo-100 text-indigo-700 border-indigo-200';
                                } elseif (str_contains($action, 'TOLAK') || str_contains($action, 'REJECT')) {
                                    $color = 'bg-orange-100 text-orange-700 border-orange-200';
                                }
                            @endphp
                            <span class="px-2.5 py-1.5 rounded text-[10px] font-black uppercase tracking-wider border {{ $color }}">
                                {{ $action }}
                            </span>
                        </td>
                        <td class="p-4 text-sm font-semibold text-slate-600">{{ $log->module }}</td>
                        <td class="p-4 text-sm text-slate-700 leading-relaxed">{{ $log->description }}</td>
                        <td class="p-4 text-xs text-center text-slate-400 font-mono bg-slate-50/50">{{ $log->ip_address ?? 'Tidak Terdeteksi' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="p-10 text-center">
                            <i data-feather="shield-off" class="w-10 h-10 text-slate-300 mx-auto mb-3"></i>
                            <p class="text-slate-500 font-medium">Belum ada aktivitas krusial yang terekam di sistem.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- PAGINATION (Link Halaman Selanjutnya) -->
        @if($logs->hasPages())
        <div class="p-4 border-t border-slate-200 bg-slate-50">
            {{ $logs->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
</div>
@endsection --}}

@extends('layouts.app')

@section('content')
<div class="space-y-6 pb-10 relative">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                <i data-feather="shield" class="w-7 h-7 text-indigo-600 dark:text-indigo-400"></i> {{ __('Activity Log (Audit Trail)') }}
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">
                {{ __('Rekam jejak seluruh aktivitas pengguna secara permanen (Read-Only, tidak dapat diubah atau dihapus)') }}
            </p>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 border border-slate-300 dark:border-slate-600">
            <i data-feather="lock" class="w-3.5 h-3.5"></i> {{ __('Log Permanen (Terkunci)') }}
        </span>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 transition-colors">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('Cari User / Keterangan / IP') }}</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Ketik kata kunci...') }}"
                    class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-sm outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('Aksi') }}</label>
                <select name="action" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-sm">
                    <option value="">{{ __('Semua Aksi') }}</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ request('action') == $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('Tabel / Modul') }}</label>
                <select name="table_name" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-sm">
                    <option value="">{{ __('Semua Tabel') }}</option>
                    @foreach($tables as $tbl)
                        <option value="{{ $tbl }}" {{ request('table_name') == $tbl ? 'selected' : '' }}>{{ $tbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('Tanggal') }}</label>
                <input type="date" name="date" value="{{ request('date') }}"
                    class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-sm dark:color-scheme-dark">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white py-2 px-4 rounded-lg text-sm font-bold shadow-sm transition-colors">
                    {{ __('Filter') }}
                </button>
                @if(request()->anyFilled(['search', 'action', 'table_name', 'date']))
                <a href="{{ route('audit-logs.index') }}" class="px-3 py-2 bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 rounded-lg text-sm font-bold hover:bg-slate-200 dark:hover:bg-slate-600" title="Reset">
                    <i data-feather="rotate-ccw" class="w-4 h-4"></i>
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- TABEL ACTIVITY LOG -->
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[1000px]">
                <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 text-xs uppercase text-slate-600 dark:text-slate-300">
                    <tr>
                        <th class="p-4 font-semibold w-40">{{ __('Waktu') }}</th>
                        <th class="p-4 font-semibold w-44">{{ __('User') }}</th>
                        <th class="p-4 font-semibold text-center w-28">{{ __('Aksi') }}</th>
                        <th class="p-4 font-semibold w-36">{{ __('Tabel / Modul') }}</th>
                        <th class="p-4 font-semibold">{{ __('Keterangan Aktivitas') }}</th>
                        <th class="p-4 font-semibold text-center w-32">{{ __('IP Address') }}</th>
                        <th class="p-4 font-semibold text-center w-28">{{ __('Data Lama/Baru') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    @php
                        $actUpper = strtoupper($log->action);
                        $badgeClass = match (true) {
                            str_contains($actUpper, 'APPROVE') => 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800',
                            str_contains($actUpper, 'HAPUS') || str_contains($actUpper, 'DELETE') => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 border-red-200 dark:border-red-800',
                            str_contains($actUpper, 'UBAH') || str_contains($actUpper, 'EDIT') => 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-800',
                            default => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800',
                        };
                        $userName = $log->user ? ($log->user->full_name ?: $log->user->name) : 'System / User #' . $log->user_id;
                    @endphp
                    <tr class="border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                        <td class="p-4 text-xs font-mono text-slate-600 dark:text-slate-400">
                            {{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s') : '-' }}
                        </td>
                        <td class="p-4 text-sm font-bold text-slate-800 dark:text-white">
                            {{ $userName }}
                            @if($log->user && $log->user->role)
                                <div class="text-[10px] font-medium text-slate-400">{{ $log->user->role }}</div>
                            @endif
                        </td>
                        <td class="p-4 text-center">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $badgeClass }}">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="p-4 text-xs font-mono font-semibold text-indigo-600 dark:text-indigo-400">
                            {{ $log->table_name ?: ($log->module ?: '-') }}
                        </td>
                        <td class="p-4 text-sm text-slate-700 dark:text-slate-300">
                            {{ $log->description }}
                        </td>
                        <td class="p-4 text-center text-xs font-mono text-slate-500 dark:text-slate-400">
                            {{ $log->ip_address ?: '-' }}
                        </td>
                        <td class="p-4 text-center">
                            @if($log->old_data || $log->new_data)
                                <button type="button"
                                    data-old="{{ json_encode($log->old_data) }}"
                                    data-new="{{ json_encode($log->new_data) }}"
                                    onclick="openLogDiffModal(this)"
                                    class="bg-indigo-50 dark:bg-indigo-900/30 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-indigo-700 dark:text-indigo-400 px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1 transition-colors">
                                    <i data-feather="eye" class="w-3.5 h-3.5"></i> {{ __('Detail') }}
                                </button>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-10 text-center text-slate-500 dark:text-slate-400">
                            {{ __('Belum ada data Activity Log yang tercatat.') }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
        <div class="p-4 border-t border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
            {{ $logs->links() }}
        </div>
        @endif
    </div>
</div>

<!-- MODAL PERBANDINGAN DATA LAMA VS DATA BARU -->
<div id="logDiffModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm">
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-4xl overflow-hidden flex flex-col max-h-[85vh] border-t-4 border-indigo-600">
        <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">{{ __('Perbandingan Data Lama vs Data Baru') }}</h3>
            <button type="button" onclick="closeLogDiffModal()" class="text-slate-400 hover:text-red-500 bg-white dark:bg-slate-700 rounded-full p-1">
                <i data-feather="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="p-6 overflow-y-auto grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <p class="text-xs font-bold uppercase text-rose-600 dark:text-rose-400 mb-2">{{ __('Data Lama (Before)') }}</p>
                <pre id="diffOldBox" class="p-3 bg-rose-50/50 dark:bg-slate-900 border border-rose-200 dark:border-slate-700 rounded-lg text-xs font-mono text-slate-700 dark:text-slate-300 overflow-x-auto whitespace-pre-wrap"></pre>
            </div>
            <div>
                <p class="text-xs font-bold uppercase text-emerald-600 dark:text-emerald-400 mb-2">{{ __('Data Baru (After)') }}</p>
                <pre id="diffNewBox" class="p-3 bg-emerald-50/50 dark:bg-slate-900 border border-emerald-200 dark:border-slate-700 rounded-lg text-xs font-mono text-slate-700 dark:text-slate-300 overflow-x-auto whitespace-pre-wrap"></pre>
            </div>
        </div>
    </div>
</div>

<script>
    function openLogDiffModal(btn) {
        const oldRaw = btn.getAttribute('data-old');
        const newRaw = btn.getAttribute('data-new');
        let oldObj = null, newObj = null;
        try { oldObj = JSON.parse(oldRaw); } catch (e) {}
        try { newObj = JSON.parse(newRaw); } catch (e) {}

        document.getElementById('diffOldBox').textContent = oldObj ? JSON.stringify(oldObj, null, 2) : '(Tidak ada data lama)';
        document.getElementById('diffNewBox').textContent = newObj ? JSON.stringify(newObj, null, 2) : '(Tidak ada data baru)';
        document.getElementById('logDiffModal').classList.remove('hidden');
    }

    function closeLogDiffModal() {
        document.getElementById('logDiffModal').classList.add('hidden');
    }
</script>
@endsection
