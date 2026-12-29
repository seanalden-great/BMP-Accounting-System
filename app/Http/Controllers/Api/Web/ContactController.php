<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\CompanySetting;
// use App\Models\Contact;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;

// class ContactController extends Controller
// {
//     // GET /api/web/contacts?type=Customer&search=...&page=1
//     public function index(Request $request): JsonResponse
//     {
//         $query = Contact::orderBy('name', 'asc');

//         if ($request->filled('type')) {
//             $query->where('type', $request->type);
//         }

//         if ($request->filled('search')) {
//             $search = $request->search;
//             $query->where(function ($q) use ($search) {
//                 $q->where('name', 'like', "%{$search}%")
//                     ->orWhere('phone', 'like', "%{$search}%")
//                     ->orWhere('email', 'like', "%{$search}%")
//                     ->orWhere('address', 'like', "%{$search}%");
//             });
//         }

//         $paginated = $query->paginate(15)->withQueryString();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'contacts'    => $paginated->items(),
//                 'pagination'  => [
//                     'current_page' => $paginated->currentPage(),
//                     'last_page'    => $paginated->lastPage(),
//                     'per_page'     => $paginated->perPage(),
//                     'total'        => $paginated->total(),
//                     'from'         => $paginated->firstItem(),
//                     'to'           => $paginated->lastItem(),
//                 ],
//                 'permissions' => [
//                     'can_create' => CompanySetting::canAction('C', 'Kontak'),
//                     'can_update' => CompanySetting::canAction('U', 'Kontak'),
//                     'can_delete' => CompanySetting::canAction('D', 'Kontak'),
//                 ],
//             ],
//         ]);
//     }

//     // POST /api/web/contacts
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Kontak')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah kontak.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'name'    => 'required|string|max:150',
//             'type'    => 'required|in:Customer,Supplier',
//             'phone'   => 'nullable|string|max:20',
//             'email'   => 'nullable|email|max:100',
//             'address' => 'nullable|string',
//         ]);

//         try {
//             $contact = Contact::create($validated);

//             return response()->json([
//                 'status'  => 'success',
//                 'success' => true,
//                 'message' => 'Kontak berhasil ditambahkan.',
//                 'data'    => $contact,
//                 'contact' => $contact,
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Gagal menyimpan kontak: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/contacts/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Kontak')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah kontak.',
//             ], 403);
//         }

//         $contact = Contact::findOrFail($id);

//         $validated = $request->validate([
//             'name'    => 'required|string|max:150',
//             'type'    => 'required|in:Customer,Supplier',
//             'phone'   => 'nullable|string|max:20',
//             'email'   => 'nullable|email|max:100',
//             'address' => 'nullable|string',
//         ]);

//         try {
//             $contact->update($validated);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kontak berhasil diperbarui.',
//                 'data'    => $contact->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui kontak: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/contacts/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('D', 'Kontak')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus kontak.',
//             ], 403);
//         }

//         try {
//             $contact = Contact::findOrFail($id);
//             $contact->delete();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kontak berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus kontak. Pastikan kontak ini belum dipakai di transaksi Pembelian/Penjualan.',
//             ], 422);
//         }
//     }

//     // GET /api/web/contacts/export?contact_type=...&search=...&type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $contactType = $request->query('contact_type');
//         $search      = $request->query('search');
//         $type        = $request->query('type', 'internal');
//         $format      = $request->query('format', 'json');

//         $query = Contact::orderBy('name', 'asc');
//         if ($contactType) {
//             $query->where('type', $contactType);
//         }
//         if ($search) {
//             $query->where(function ($q) use ($search) {
//                 $q->where('name', 'like', "%{$search}%")
//                     ->orWhere('phone', 'like', "%{$search}%")
//                     ->orWhere('email', 'like', "%{$search}%")
//                     ->orWhere('address', 'like', "%{$search}%");
//             });
//         }
//         $contacts = $query->get();

//         $reportName = $type === 'pajak'
//             ? 'DAFTAR KONTAK / RELASI BUKU (PAJAK)'
//             : 'DAFTAR KONTAK / RELASI (INTERNAL)';
//         if ($contactType) {
//             $reportName .= ' - ' . strtoupper($contactType);
//         }

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=Kontak_{$type}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($contacts, $reportName) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="6" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="6" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="6"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;"><tr>';
//                 echo '<th style="padding:8px; text-align:center; width:50px;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center; width:200px;">Nama Kontak</th>';
//                 echo '<th style="padding:8px; text-align:center; width:100px;">Tipe</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">No. Telepon</th>';
//                 echo '<th style="padding:8px; text-align:center; width:200px;">Email</th>';
//                 echo '<th style="padding:8px; text-align:center; width:300px;">Alamat Lengkap</th>';
//                 echo '</tr></thead><tbody>';

//                 $no = 1;
//                 foreach ($contacts as $contact) {
//                     echo '<tr>';
//                     echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold;">' . e($contact->name) . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . e($contact->type) . '</td>';
//                     echo '<td style="padding:8px;">' . e($contact->phone ?: '-') . '</td>';
//                     echo '<td style="padding:8px;">' . e($contact->email ?: '-') . '</td>';
//                     echo '<td style="padding:8px;">' . e($contact->address ?: '-') . '</td>';
//                     echo '</tr>';
//                 }

//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'contacts'   => $contacts,
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\CompanySetting;
// use App\Models\Contact;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;

// class ContactController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_contacts_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_contacts_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         foreach ([
//             self::CACHE_VER_KEY,
//             'api_web_sales_ver',
//             'api_web_purchases_ver',
//             'api_web_expenses_ver',
//             'api_web_inventory_ver',
//         ] as $verKey) {
//             Cache::put($verKey, (int) Cache::get($verKey, 1) + 1, now()->addDays(7));
//         }

//         Cache::forget('api_web_dashboard_v2');
//     }

//     // GET /api/web/contacts?type=Customer&search=...&page=1
//     public function index(Request $request): JsonResponse
//     {
//         $type   = trim((string) $request->query('type', ''));
//         $search = trim((string) $request->query('search', ''));
//         $page   = max(1, (int) $request->query('page', 1));

//         $key = $this->cacheKey('index_' . md5("{$page}|{$type}|" . strtolower($search)));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         // Cache hasil paginasi (non-user-specific) selama 60 detik
//         $cached = Cache::remember($key, now()->addSeconds(60), function () use ($type, $search, $page) {
//             $query = Contact::select(['id', 'name', 'type', 'phone', 'email', 'address'])
//                 ->orderBy('name', 'asc');

//             if ($type !== '') {
//                 $query->where('type', $type);
//             }

//             if ($search !== '') {
//                 $query->where(function ($q) use ($search) {
//                     $q->where('name', 'like', "%{$search}%")
//                         ->orWhere('phone', 'like', "%{$search}%")
//                         ->orWhere('email', 'like', "%{$search}%")
//                         ->orWhere('address', 'like', "%{$search}%");
//                 });
//             }

//             $paginated = $query->paginate(15, ['*'], 'page', $page);

//             return [
//                 'contacts'   => collect($paginated->items())->values(),
//                 'pagination' => [
//                     'current_page' => $paginated->currentPage(),
//                     'last_page'    => $paginated->lastPage(),
//                     'per_page'     => $paginated->perPage(),
//                     'total'        => $paginated->total(),
//                     'from'         => $paginated->firstItem(),
//                     'to'           => $paginated->lastItem(),
//                 ],
//             ];
//         });

//         // Permission dihitung di luar cache agar selalu akurat per role user yang login
//         $cached['permissions'] = [
//             'can_create' => CompanySetting::canAction('C', 'Kontak'),
//             'can_update' => CompanySetting::canAction('U', 'Kontak'),
//             'can_delete' => CompanySetting::canAction('D', 'Kontak'),
//         ];

//         return response()->json([
//             'status' => 'success',
//             'data'   => $cached,
//         ]);
//     }

//     // POST /api/web/contacts
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Kontak')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah kontak.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'name'    => 'required|string|max:150',
//             'type'    => 'required|in:Customer,Supplier',
//             'phone'   => 'nullable|string|max:20',
//             'email'   => 'nullable|email|max:100',
//             'address' => 'nullable|string',
//         ]);

//         try {
//             $contact = Contact::create($validated);
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'success' => true,
//                 'message' => 'Kontak berhasil ditambahkan.',
//                 'data'    => $contact,
//                 'contact' => $contact,
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Gagal menyimpan kontak: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/contacts/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Kontak')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah kontak.',
//             ], 403);
//         }

//         $contact = Contact::findOrFail($id);

//         $validated = $request->validate([
//             'name'    => 'required|string|max:150',
//             'type'    => 'required|in:Customer,Supplier',
//             'phone'   => 'nullable|string|max:20',
//             'email'   => 'nullable|email|max:100',
//             'address' => 'nullable|string',
//         ]);

//         try {
//             $contact->update($validated);
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kontak berhasil diperbarui.',
//                 'data'    => $contact->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui kontak: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/contacts/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('D', 'Kontak')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus kontak.',
//             ], 403);
//         }

//         try {
//             $contact = Contact::findOrFail($id);
//             $contact->delete();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kontak berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus kontak. Pastikan kontak ini belum dipakai di transaksi Pembelian/Penjualan.',
//             ], 422);
//         }
//     }

//     // GET /api/web/contacts/export?contact_type=...&search=...&type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $contactType = trim((string) $request->query('contact_type', ''));
//         $search      = trim((string) $request->query('search', ''));
//         $type        = $request->query('type', 'internal');
//         $format      = $request->query('format', 'json');

//         $query = Contact::select(['id', 'name', 'type', 'phone', 'email', 'address'])
//             ->orderBy('name', 'asc');

//         if ($contactType !== '') {
//             $query->where('type', $contactType);
//         }
//         if ($search !== '') {
//             $query->where(function ($q) use ($search) {
//                 $q->where('name', 'like', "%{$search}%")
//                     ->orWhere('phone', 'like', "%{$search}%")
//                     ->orWhere('email', 'like', "%{$search}%")
//                     ->orWhere('address', 'like', "%{$search}%");
//             });
//         }
//         $contacts = $query->get();

//         $reportName = $type === 'pajak'
//             ? 'DAFTAR KONTAK / RELASI BUKU (PAJAK)'
//             : 'DAFTAR KONTAK / RELASI (INTERNAL)';
//         if ($contactType !== '') {
//             $reportName .= ' - ' . strtoupper($contactType);
//         }

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=Kontak_{$type}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($contacts, $reportName) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="6" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="6" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="6"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;"><tr>';
//                 echo '<th style="padding:8px; text-align:center; width:50px;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center; width:200px;">Nama Kontak</th>';
//                 echo '<th style="padding:8px; text-align:center; width:100px;">Tipe</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">No. Telepon</th>';
//                 echo '<th style="padding:8px; text-align:center; width:200px;">Email</th>';
//                 echo '<th style="padding:8px; text-align:center; width:300px;">Alamat Lengkap</th>';
//                 echo '</tr></thead><tbody>';

//                 $no = 1;
//                 foreach ($contacts as $contact) {
//                     echo '<tr>';
//                     echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold;">' . e($contact->name) . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . e($contact->type) . '</td>';
//                     echo '<td style="padding:8px;">' . e($contact->phone ?: '-') . '</td>';
//                     echo '<td style="padding:8px;">' . e($contact->email ?: '-') . '</td>';
//                     echo '<td style="padding:8px;">' . e($contact->address ?: '-') . '</td>';
//                     echo '</tr>';
//                 }

//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'contacts'   => $contacts,
//             ],
//         ]);
//     }
// }

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\CompanySetting;
// use App\Models\Contact;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Cache;

// class ContactController extends Controller
// {
//     private const CACHE_VER_KEY = 'api_web_contacts_ver';

//     private function cacheKey(string $suffix): string
//     {
//         $ver = Cache::get(self::CACHE_VER_KEY, 1);
//         return "api_web_contacts_v{$ver}_{$suffix}";
//     }

//     private function clearRelatedCaches(): void
//     {
//         foreach ([
//             self::CACHE_VER_KEY,
//             'api_web_sales_ver',
//             'api_web_purchases_ver',
//             'api_web_expenses_ver',
//             'api_web_inventory_ver',
//         ] as $verKey) {
//             Cache::put($verKey, (int) Cache::get($verKey, 1) + 1, now()->addDays(7));
//         }

//         Cache::forget('api_web_dashboard_v2');
//     }

//     private function normalizeTaxId(array $validated): array
//     {
//         $number = trim((string) ($validated['tax_id_number'] ?? ''));
//         if ($number === '') {
//             $validated['tax_id_type']   = null;
//             $validated['tax_id_number'] = null;
//         } else {
//             $type = strtoupper(trim((string) ($validated['tax_id_type'] ?? '')));
//             $validated['tax_id_type']   = in_array($type, ['NIK', 'NPWP'], true) ? $type : 'NPWP';
//             $validated['tax_id_number'] = $number;
//         }

//         return $validated;
//     }

//     // GET /api/web/contacts?type=Customer&search=...&page=1
//     public function index(Request $request): JsonResponse
//     {
//         $type   = trim((string) $request->query('type', ''));
//         $search = trim((string) $request->query('search', ''));
//         $page   = max(1, (int) $request->query('page', 1));

//         $key = $this->cacheKey('index_v2_' . md5("{$page}|{$type}|" . strtolower($search)));

//         if ($request->boolean('refresh')) {
//             Cache::forget($key);
//         }

//         $cached = Cache::remember($key, now()->addSeconds(60), function () use ($type, $search, $page) {
//             $query = Contact::select([
//                 'id',
//                 'name',
//                 'type',
//                 'tax_id_type',
//                 'tax_id_number',
//                 'phone',
//                 'email',
//                 'address',
//             ])->orderBy('name', 'asc');

//             if ($type !== '') {
//                 $query->where('type', $type);
//             }

//             if ($search !== '') {
//                 $query->where(function ($q) use ($search) {
//                     $q->where('name', 'like', "%{$search}%")
//                         ->orWhere('tax_id_number', 'like', "%{$search}%")
//                         ->orWhere('phone', 'like', "%{$search}%")
//                         ->orWhere('email', 'like', "%{$search}%")
//                         ->orWhere('address', 'like', "%{$search}%");
//                 });
//             }

//             $paginated = $query->paginate(15, ['*'], 'page', $page);

//             return [
//                 'contacts'   => collect($paginated->items())->values(),
//                 'pagination' => [
//                     'current_page' => $paginated->currentPage(),
//                     'last_page'    => $paginated->lastPage(),
//                     'per_page'     => $paginated->perPage(),
//                     'total'        => $paginated->total(),
//                     'from'         => $paginated->firstItem(),
//                     'to'           => $paginated->lastItem(),
//                 ],
//             ];
//         });

//         $cached['permissions'] = [
//             'can_create' => CompanySetting::canAction('C', 'Kontak'),
//             'can_update' => CompanySetting::canAction('U', 'Kontak'),
//             'can_delete' => CompanySetting::canAction('D', 'Kontak'),
//         ];

//         return response()->json([
//             'status' => 'success',
//             'data'   => $cached,
//         ]);
//     }

//     // POST /api/web/contacts
//     public function store(Request $request): JsonResponse
//     {
//         if (!CompanySetting::canAction('C', 'Kontak')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menambah kontak.',
//             ], 403);
//         }

//         $validated = $request->validate([
//             'name'          => 'required|string|max:150',
//             'type'          => 'required|in:Customer,Supplier',
//             'tax_id_type'   => 'nullable|in:NIK,NPWP',
//             'tax_id_number' => 'nullable|string|max:30',
//             'phone'         => 'nullable|string|max:20',
//             'email'         => 'nullable|email|max:100',
//             'address'       => 'nullable|string',
//         ]);

//         $validated = $this->normalizeTaxId($validated);

//         try {
//             $contact = Contact::create($validated);
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'success' => true,
//                 'message' => 'Kontak berhasil ditambahkan.',
//                 'data'    => $contact,
//                 'contact' => $contact,
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'success' => false,
//                 'message' => 'Gagal menyimpan kontak: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/contacts/{id}
//     public function update(Request $request, int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('U', 'Kontak')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah kontak.',
//             ], 403);
//         }

//         $contact = Contact::findOrFail($id);

//         $validated = $request->validate([
//             'name'          => 'required|string|max:150',
//             'type'          => 'required|in:Customer,Supplier',
//             'tax_id_type'   => 'nullable|in:NIK,NPWP',
//             'tax_id_number' => 'nullable|string|max:30',
//             'phone'         => 'nullable|string|max:20',
//             'email'         => 'nullable|email|max:100',
//             'address'       => 'nullable|string',
//         ]);

//         $validated = $this->normalizeTaxId($validated);

//         try {
//             $contact->update($validated);
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kontak berhasil diperbarui.',
//                 'data'    => $contact->fresh(),
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui kontak: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/contacts/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         if (!CompanySetting::canAction('D', 'Kontak')) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus kontak.',
//             ], 403);
//         }

//         try {
//             $contact = Contact::findOrFail($id);
//             $contact->delete();
//             $this->clearRelatedCaches();

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Kontak berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus kontak. Pastikan kontak ini belum dipakai di transaksi Pembelian/Penjualan.',
//             ], 422);
//         }
//     }

//     // GET /api/web/contacts/export?contact_type=...&search=...&type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $contactType = trim((string) $request->query('contact_type', ''));
//         $search      = trim((string) $request->query('search', ''));
//         $type        = $request->query('type', 'internal');
//         $format      = $request->query('format', 'json');

//         $query = Contact::select([
//             'id',
//             'name',
//             'type',
//             'tax_id_type',
//             'tax_id_number',
//             'phone',
//             'email',
//             'address',
//         ])->orderBy('name', 'asc');

//         if ($contactType !== '') {
//             $query->where('type', $contactType);
//         }
//         if ($search !== '') {
//             $query->where(function ($q) use ($search) {
//                 $q->where('name', 'like', "%{$search}%")
//                     ->orWhere('tax_id_number', 'like', "%{$search}%")
//                     ->orWhere('phone', 'like', "%{$search}%")
//                     ->orWhere('email', 'like', "%{$search}%")
//                     ->orWhere('address', 'like', "%{$search}%");
//             });
//         }
//         $contacts = $query->get();

//         $reportName = $type === 'pajak'
//             ? 'DAFTAR KONTAK / RELASI BUKU (PAJAK)'
//             : 'DAFTAR KONTAK / RELASI (INTERNAL)';
//         if ($contactType !== '') {
//             $reportName .= ' - ' . strtoupper($contactType);
//         }

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=Kontak_{$type}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($contacts, $reportName) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="7" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="7" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="7"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;"><tr>';
//                 echo '<th style="padding:8px; text-align:center; width:50px;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center; width:200px;">Nama Kontak</th>';
//                 echo '<th style="padding:8px; text-align:center; width:100px;">Tipe</th>';
//                 echo '<th style="padding:8px; text-align:center; width:180px;">NIK / NPWP</th>';
//                 echo '<th style="padding:8px; text-align:center; width:150px;">No. Telepon</th>';
//                 echo '<th style="padding:8px; text-align:center; width:200px;">Email</th>';
//                 echo '<th style="padding:8px; text-align:center; width:300px;">Alamat Lengkap</th>';
//                 echo '</tr></thead><tbody>';

//                 $no = 1;
//                 foreach ($contacts as $contact) {
//                     $taxDisplay = $contact->tax_id_number
//                         ? (($contact->tax_id_type ?: 'NPWP') . ': ' . $contact->tax_id_number)
//                         : '-';
//                     echo '<tr>';
//                     echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold;">' . e($contact->name) . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . e($contact->type) . '</td>';
//                     echo '<td style="padding:8px;">' . e($taxDisplay) . '</td>';
//                     echo '<td style="padding:8px;">' . e($contact->phone ?: '-') . '</td>';
//                     echo '<td style="padding:8px;">' . e($contact->email ?: '-') . '</td>';
//                     echo '<td style="padding:8px;">' . e($contact->address ?: '-') . '</td>';
//                     echo '</tr>';
//                 }

//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'contacts'   => $contacts,
//             ],
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ContactController extends Controller
{
    private const CACHE_VER_KEY = 'api_web_contacts_ver';

    private function cacheKey(string $suffix): string
    {
        $ver = Cache::get(self::CACHE_VER_KEY, 1);
        return "api_web_contacts_v{$ver}_{$suffix}";
    }

    private function clearRelatedCaches(): void
    {
        foreach ([
            self::CACHE_VER_KEY,
            'api_web_sales_ver',
            'api_web_purchases_ver',
            'api_web_expenses_ver',
            'api_web_inventory_ver',
        ] as $verKey) {
            Cache::put($verKey, (int) Cache::get($verKey, 1) + 1, now()->addDays(7));
        }

        Cache::forget('api_web_dashboard_v2');
    }

    private function normalizeContactFields(array $validated): array
    {
        $number = trim((string) ($validated['tax_id_number'] ?? ''));
        if ($number === '') {
            $validated['tax_id_type']   = null;
            $validated['tax_id_number'] = null;
        } else {
            $type = strtoupper(trim((string) ($validated['tax_id_type'] ?? '')));
            $validated['tax_id_type']   = in_array($type, ['NIK', 'NPWP'], true) ? $type : 'NPWP';
            $validated['tax_id_number'] = $number;
        }

        $bankAcc = trim((string) ($validated['bank_account_number'] ?? ''));
        $validated['bank_account_number'] = $bankAcc !== '' ? $bankAcc : null;

        return $validated;
    }

    // GET /api/web/contacts?type=Customer&search=...&page=1
    // public function index(Request $request): JsonResponse
    // {
    //     $type   = trim((string) $request->query('type', ''));
    //     $search = trim((string) $request->query('search', ''));
    //     $page   = max(1, (int) $request->query('page', 1));

    //     $key = $this->cacheKey('index_v3_' . md5("{$page}|{$type}|" . strtolower($search)));

    //     if ($request->boolean('refresh')) {
    //         Cache::forget($key);
    //     }

    //     $cached = Cache::remember($key, now()->addSeconds(60), function () use ($type, $search, $page) {
    //         $query = Contact::select([
    //             'id',
    //             'name',
    //             'type',
    //             'tax_id_type',
    //             'tax_id_number',
    //             'bank_account_number',
    //             'phone',
    //             'email',
    //             'address',
    //         ])->orderBy('name', 'asc');

    //         if ($type !== '') {
    //             $query->where('type', $type);
    //         }

    //         if ($search !== '') {
    //             $query->where(function ($q) use ($search) {
    //                 $q->where('name', 'like', "%{$search}%")
    //                     ->orWhere('tax_id_number', 'like', "%{$search}%")
    //                     ->orWhere('bank_account_number', 'like', "%{$search}%")
    //                     ->orWhere('phone', 'like', "%{$search}%")
    //                     ->orWhere('email', 'like', "%{$search}%")
    //                     ->orWhere('address', 'like', "%{$search}%");
    //             });
    //         }

    //         $paginated = $query->paginate(15, ['*'], 'page', $page);

    //         return [
    //             'contacts'   => collect($paginated->items())->values(),
    //             'pagination' => [
    //                 'current_page' => $paginated->currentPage(),
    //                 'last_page'    => $paginated->lastPage(),
    //                 'per_page'     => $paginated->perPage(),
    //                 'total'        => $paginated->total(),
    //                 'from'         => $paginated->firstItem(),
    //                 'to'           => $paginated->lastItem(),
    //             ],
    //         ];
    //     });

    //     $cached['permissions'] = [
    //         'can_create' => CompanySetting::canAction('C', 'Kontak'),
    //         'can_update' => CompanySetting::canAction('U', 'Kontak'),
    //         'can_delete' => CompanySetting::canAction('D', 'Kontak'),
    //     ];

    //     return response()->json([
    //         'status' => 'success',
    //         'data'   => $cached,
    //     ]);
    // }

    // GET /api/web/contacts?type=Customer&search=...&page=1&per_page=15
    public function index(Request $request): JsonResponse
    {
        $type    = trim((string) $request->query('type', ''));
        $search  = trim((string) $request->query('search', ''));
        $page    = max(1, (int) $request->query('page', 1));
        $perPage = min(1000, max(1, (int) $request->query('per_page', 15)));

        $key = $this->cacheKey('index_v4_' . md5("{$page}|{$perPage}|{$type}|" . strtolower($search)));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $cached = Cache::remember($key, now()->addSeconds(60), function () use ($type, $search, $page, $perPage) {
            $query = Contact::select([
                'id',
                'name',
                'type',
                'tax_id_type',
                'tax_id_number',
                'bank_account_number',
                'phone',
                'email',
                'address',
            ])->orderBy('name', 'asc');

            if ($type !== '') {
                $query->where('type', $type);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('tax_id_number', 'like', "%{$search}%")
                        ->orWhere('bank_account_number', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            }

            $paginated = $query->paginate($perPage, ['*'], 'page', $page);

            return [
                'contacts'   => collect($paginated->items())->values(),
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

        $cached['permissions'] = [
            'can_create' => CompanySetting::canAction('C', 'Kontak'),
            'can_update' => CompanySetting::canAction('U', 'Kontak'),
            'can_delete' => CompanySetting::canAction('D', 'Kontak'),
        ];

        return response()->json([
            'status' => 'success',
            'data'   => $cached,
        ]);
    }

    // POST /api/web/contacts
    public function store(Request $request): JsonResponse
    {
        if (!CompanySetting::canAction('C', 'Kontak')) {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Akses ditolak: Anda tidak memiliki izin menambah kontak.',
            ], 403);
        }

        $validated = $request->validate([
            'name'                => 'required|string|max:150',
            'type'                => 'required|in:Customer,Supplier',
            'tax_id_type'         => 'nullable|in:NIK,NPWP',
            'tax_id_number'       => 'nullable|string|max:30',
            'bank_account_number' => 'nullable|string|max:100',
            'phone'               => 'nullable|string|max:20',
            'email'               => 'nullable|email|max:100',
            'address'             => 'nullable|string',
        ]);

        $validated = $this->normalizeContactFields($validated);

        try {
            $contact = Contact::create($validated);
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'success' => true,
                'message' => 'Kontak berhasil ditambahkan.',
                'data'    => $contact,
                'contact' => $contact,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Gagal menyimpan kontak: ' . $e->getMessage(),
            ], 500);
        }
    }

    // PUT /api/web/contacts/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        if (!CompanySetting::canAction('U', 'Kontak')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin mengubah kontak.',
            ], 403);
        }

        $contact = Contact::findOrFail($id);

        $validated = $request->validate([
            'name'                => 'required|string|max:150',
            'type'                => 'required|in:Customer,Supplier',
            'tax_id_type'         => 'nullable|in:NIK,NPWP',
            'tax_id_number'       => 'nullable|string|max:30',
            'bank_account_number' => 'nullable|string|max:100',
            'phone'               => 'nullable|string|max:20',
            'email'               => 'nullable|email|max:100',
            'address'             => 'nullable|string',
        ]);

        $validated = $this->normalizeContactFields($validated);

        try {
            $contact->update($validated);
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Kontak berhasil diperbarui.',
                'data'    => $contact->fresh(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui kontak: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/contacts/{id}
    public function destroy(int $id): JsonResponse
    {
        if (!CompanySetting::canAction('D', 'Kontak')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin menghapus kontak.',
            ], 403);
        }

        try {
            $contact = Contact::findOrFail($id);
            $contact->delete();
            $this->clearRelatedCaches();

            return response()->json([
                'status'  => 'success',
                'message' => 'Kontak berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus kontak. Pastikan kontak ini belum dipakai di transaksi Pembelian/Penjualan.',
            ], 422);
        }
    }

    // GET /api/web/contacts/export?contact_type=...&search=...&type=internal|pajak&format=csv|json
    public function export(Request $request)
    {
        $contactType = trim((string) $request->query('contact_type', ''));
        $search      = trim((string) $request->query('search', ''));
        $type        = $request->query('type', 'internal');
        $format      = $request->query('format', 'json');

        $query = Contact::select([
            'id',
            'name',
            'type',
            'tax_id_type',
            'tax_id_number',
            'bank_account_number',
            'phone',
            'email',
            'address',
        ])->orderBy('name', 'asc');

        if ($contactType !== '') {
            $query->where('type', $contactType);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('tax_id_number', 'like', "%{$search}%")
                    ->orWhere('bank_account_number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }
        $contacts = $query->get();

        $reportName = $type === 'pajak'
            ? 'DAFTAR KONTAK / RELASI BUKU (PAJAK)'
            : 'DAFTAR KONTAK / RELASI (INTERNAL)';
        if ($contactType !== '') {
            $reportName .= ' - ' . strtoupper($contactType);
        }

        if ($format === 'csv') {
            $headers = [
                'Content-type'        => 'application/vnd.ms-excel',
                'Content-Disposition' => "attachment; filename=Kontak_{$type}.xls",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($contacts, $reportName) {
                echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
                echo '<table border="0" style="font-family: Arial, sans-serif;">';
                echo '<tr><th colspan="8" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
                echo '<tr><th colspan="8" style="font-size:14px; font-weight:bold; text-align:center;">' . e($reportName) . '</th></tr>';
                echo '<tr><td colspan="8"></td></tr></table>';

                echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
                echo '<thead style="background-color: #e2e8f0;"><tr>';
                echo '<th style="padding:8px; text-align:center; width:50px;">No.</th>';
                echo '<th style="padding:8px; text-align:center; width:200px;">Nama Kontak</th>';
                echo '<th style="padding:8px; text-align:center; width:100px;">Tipe</th>';
                echo '<th style="padding:8px; text-align:center; width:180px;">NIK / NPWP</th>';
                echo '<th style="padding:8px; text-align:center; width:180px;">No. Rekening</th>';
                echo '<th style="padding:8px; text-align:center; width:150px;">No. Telepon</th>';
                echo '<th style="padding:8px; text-align:center; width:200px;">Email</th>';
                echo '<th style="padding:8px; text-align:center; width:300px;">Alamat Lengkap</th>';
                echo '</tr></thead><tbody>';

                $no = 1;
                foreach ($contacts as $contact) {
                    $taxDisplay = $contact->tax_id_number
                        ? (($contact->tax_id_type ?: 'NPWP') . ': ' . $contact->tax_id_number)
                        : '-';
                    echo '<tr>';
                    echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
                    echo '<td style="padding:8px; font-weight:bold;">' . e($contact->name) . '</td>';
                    echo '<td style="padding:8px; text-align:center;">' . e($contact->type) . '</td>';
                    echo '<td style="padding:8px;">' . e($taxDisplay) . '</td>';
                    echo '<td style="padding:8px; mso-number-format:\'\\@\';">' . e($contact->bank_account_number ?: '-') . '</td>';
                    echo '<td style="padding:8px; mso-number-format:\'\\@\';">' . e($contact->phone ?: '-') . '</td>';
                    echo '<td style="padding:8px;">' . e($contact->email ?: '-') . '</td>';
                    echo '<td style="padding:8px;">' . e($contact->address ?: '-') . '</td>';
                    echo '</tr>';
                }

                echo '</tbody></table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'reportName' => $reportName,
                'contacts'   => $contacts,
            ],
        ]);
    }
}
