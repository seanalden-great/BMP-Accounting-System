<?php

// namespace App\Http\Controllers;

// use App\Models\StockAdjustment;
// use App\Models\Product;
// use App\Models\Account;
// use App\Models\Journal;
// use App\Models\JournalEntry;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;
// use Carbon\Carbon;

// class InventoryController extends Controller
// {
//     // Menampilkan halaman riwayat penyesuaian stok (GET /inventory)
//     public function index()
//     {
//         // Ambil data penyesuaian beserta relasi produknya
//         $adjustments = StockAdjustment::with('product')
//             ->orderBy('date', 'desc')
//             ->orderBy('id', 'desc')
//             ->get();

//         // Ambil data produk untuk dropdown di modal/form penyesuaian
//         $products = Product::orderBy('name', 'asc')->get();

//         return view('inventory.index', compact('adjustments', 'products'));
//     }

//     // Memproses penyesuaian stok (POST /inventory/adjust)
//     public function adjustStock(Request $request)
//     {
//         $validated = $request->validate([
//             'date'        => 'required|date',
//             'product_sku' => 'required|exists:products,sku',
//             'type'        => 'required|in:Penambahan,Pengurangan',
//             'quantity'    => 'required|integer|min:1',
//             'reason'      => 'required|string|max:255',
//         ]);

//         DB::beginTransaction();

//         try {
//             $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();

//             // Validasi jika pengurangan melebihi stok yang ada
//             if ($validated['type'] == 'Pengurangan' && $product->stock < $validated['quantity']) {
//                 return redirect()->back()
//                     ->withInput()
//                     ->with('error', 'Stok tidak mencukupi untuk dikurangi.');
//             }

//             // Nilai penyesuaian dihitung berdasarkan HPP produk saat ini
//             $totalValue = $validated['quantity'] * $product->hpp;

//             // 1. Simpan Riwayat Penyesuaian
//             StockAdjustment::create([
//                 'date'        => $validated['date'],
//                 'product_sku' => $validated['product_sku'],
//                 'type'        => $validated['type'],
//                 'quantity'    => $validated['quantity'],
//                 'reason'      => $validated['reason'],
//                 'total_value' => $totalValue,
//             ]);

//             // 2. Update Master Stok Produk
//             if ($validated['type'] == 'Penambahan') {
//                 $product->stock += $validated['quantity'];
//             } else {
//                 $product->stock -= $validated['quantity'];
//             }
//             $product->save();

//             // 3. Catat Jurnal Akuntansi (Jika total nilai > 0)
//             if ($totalValue > 0) {
//                 // PERBAIKAN PENCARIAN AKUN (Sesuai CoA Excel Anda)
//                 // Cari Persediaan (13% - is_header = false)
//                 $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first();
//                 if (!$invAcc) {
//                     $invAcc = Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();
//                 }

//                 // Cari HPP / Beban Penyusutan Stok (60% - is_header = false)
//                 $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first();
//                 if (!$cogsAcc) {
//                     $cogsAcc = Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();
//                 }

//                 if ($invAcc && $cogsAcc) {
//                     $jCode = "ADJ-" . $product->sku . "-" . Carbon::now()->format('His');

//                     $journal = Journal::create([
//                         'date'         => $validated['date'],
//                         'description'  => "Penyesuaian Stok: " . $validated['reason'] . " (" . $jCode . ")",
//                         'reference_no' => $jCode,
//                     ]);

//                     if ($validated['type'] == 'Penambahan') {
//                         // Jurnal Penambahan: Persediaan Bertambah (D), Beban/HPP Berkurang (K)
//                         JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $totalValue, 'credit' => 0]);
//                         JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalValue]);
//                     } else {
//                         // Jurnal Pengurangan: Beban/HPP Bertambah (D), Persediaan Berkurang (K)
//                         JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => $totalValue, 'credit' => 0]);
//                         JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalValue]);
//                     }
//                 }
//             }

//             DB::commit();
//             return redirect()->route('inventory.index')
//                 ->with('success', 'Stok berhasil disesuaikan dan jurnal telah dicatat.');

//         } catch (\Exception $e) {
//             DB::rollBack();
//             return redirect()->back()
//                 ->withInput()
//                 ->with('error', 'Terjadi kesalahan sistem saat memproses penyesuaian stok.');
//         }
//     }
// }

namespace App\Http\Controllers;

use App\Models\StockAdjustment;
use App\Models\Product;
use App\Models\Warehouse; // Tambahkan ini
use App\Models\ProductStock; // Tambahkan ini
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\PurchaseItem;
use App\Models\SaleItem;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class InventoryController extends Controller
{
    // Helper konversi satuan ke Ton (untuk Laporan Gula Harian)
    private function convertToTon($qty, $unit): float
    {
        $u = strtolower(trim($unit ?? ''));
        if ($u === 'ton') return (float) $qty;
        if ($u === 'kg' || $u === 'kilogram') return (float) $qty / 1000;
        if ($u === 'karung' || $u === 'sak') return ((float) $qty * 50) / 1000; // Standar 1 karung gula = 50 Kg
        return 0;
    }

    // public function index()
    // {
    //     // Ambil riwayat penyesuaian
    //     $adjustments = StockAdjustment::with(['product', 'warehouse']) // Relasikan dengan warehouse
    //         ->orderBy('date', 'desc')
    //         ->orderBy('id', 'desc')
    //         ->get();

    //     // Ambil Master Data untuk Form Penyesuaian
    //     $products = Product::orderBy('name', 'asc')->get();
    //     $warehouses = Warehouse::orderBy('name', 'asc')->get(); // Ambil data Gudang

    //     return view('inventory.index', compact('adjustments', 'products', 'warehouses'));
    // }

    public function index()
    {
        $adjustments = StockAdjustment::with(['product', 'warehouse'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $products = Product::orderBy('name', 'asc')->get();
        $warehouses = Warehouse::orderBy('name', 'asc')->get();
        $suppliers = Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get();

        return view('inventory.index', compact('adjustments', 'products', 'warehouses', 'suppliers'));
    }

    // public function adjustStock(Request $request)
    // {
    //     $validated = $request->validate([
    //         'date'         => 'required|date',
    //         'warehouse_id' => 'required|exists:warehouses,id', // Tambahkan validasi gudang
    //         'product_sku'  => 'required|exists:products,sku',
    //         'type'         => 'required|in:Penambahan,Pengurangan',
    //         'quantity'     => 'required|integer|min:1',
    //         'reason'       => 'required|string|max:255',
    //     ]);

    //     DB::beginTransaction();

    //     try {
    //         $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();

    //         // Cari stok produk di gudang yang dipilih (jika belum ada, buat baru qty 0)
    //         $stockRecord = ProductStock::firstOrCreate(
    //             ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
    //             ['quantity' => 0]
    //         );

    //         // Validasi pengurangan stok
    //         if ($validated['type'] == 'Pengurangan' && $stockRecord->quantity < $validated['quantity']) {
    //             return redirect()->back()->withInput()->with('error', 'Stok di gudang tersebut tidak mencukupi untuk dikurangi.');
    //         }

    //         $totalValue = $validated['quantity'] * $product->hpp;

    //         // 1. Simpan Riwayat
    //         StockAdjustment::create([
    //             'date'         => $validated['date'],
    //             'warehouse_id' => $validated['warehouse_id'],
    //             'product_sku'  => $validated['product_sku'],
    //             'type'         => $validated['type'],
    //             'quantity'     => $validated['quantity'],
    //             'reason'       => $validated['reason'],
    //             'total_value'  => $totalValue,
    //         ]);

    //         // 2. Update Stok di Tabel product_stocks (bukan lagi di products)
    //         if ($validated['type'] == 'Penambahan') {
    //             $stockRecord->quantity += $validated['quantity'];
    //         } else {
    //             $stockRecord->quantity -= $validated['quantity'];
    //         }
    //         $stockRecord->save();

    //         // 3. Catat Jurnal (Kode Jurnal Tetap Sama)
    //         if ($totalValue > 0) {
    //             $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();
    //             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();

    //             if ($invAcc && $cogsAcc) {
    //                 $jCode = "ADJ-" . $product->sku . "-" . Carbon::now()->format('His');
    //                 $journal = Journal::create([
    //                     'date'         => $validated['date'],
    //                     'description'  => "Penyesuaian Stok Gudang ID:".$validated['warehouse_id']." - " . $validated['reason'] . " (" . $jCode . ")",
    //                     'reference_no' => $jCode,
    //                 ]);

    //                 if ($validated['type'] == 'Penambahan') {
    //                     JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $totalValue, 'credit' => 0]);
    //                     JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalValue]);
    //                 } else {
    //                     JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => $totalValue, 'credit' => 0]);
    //                     JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalValue]);
    //                 }
    //             }
    //         }

    //         DB::commit();
    //         return redirect()->route('inventory.index')->with('success', 'Stok berhasil disesuaikan dan jurnal telah dicatat.');

    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
    //     }
    // }

    // 1. STOCK OPNAME (INPUT STOK FISIK + FOTO BUKTI BERITA ACARA)
    public function adjustStock(Request $request)
    {
        if (!\App\Models\CompanySetting::canAction('C', 'Inventori')) {
            return redirect()->back()->with('error', 'Akses ditolak: Anda tidak memiliki izin melakukan Stock Opname.');
        }

        $validated = $request->validate([
            'date'           => 'required|date',
            'warehouse_id'   => 'required|exists:warehouses,id',
            'product_sku'    => 'required|exists:products,sku',
            'physical_stock' => 'required|integer|min:0',
            'reason'         => 'nullable|string|max:255',
            'evidence_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        DB::beginTransaction();
        try {
            $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
            $stockRecord = ProductStock::firstOrCreate(
                ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
                ['quantity' => 0]
            );

            $systemStock = (int) $stockRecord->quantity;
            $physicalStock = (int) $validated['physical_stock'];
            $diff = $physicalStock - $systemStock;

            if ($diff === 0) {
                DB::rollBack();
                return redirect()->route('inventory.index')->with('success', 'Stok fisik sama persis dengan stok sistem (Selisih 0). Tidak perlu penyesuaian.');
            }

            // Jika selisih != 0, WAJIB Berita Acara & Foto Bukti
            if (empty(trim($validated['reason'] ?? ''))) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', 'Selisih stok terdeteksi! Berita Acara / Alasan wajib diisi.');
            }
            if (!$request->hasFile('evidence_photo')) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', 'Selisih stok terdeteksi! Foto Bukti Opname wajib diunggah (Max 2MB).');
            }

            // $photoPath = $request->file('evidence_photo')->store('opname_evidences', 'public');
            // Di dalam method adjustStock()
            $photoPath = $request->file('evidence_photo')->storePublicly('opname_evidences', 's3');
            $type = $diff > 0 ? 'Penambahan' : 'Pengurangan';
            $qty = abs($diff);
            $totalValue = $qty * $product->hpp;

            // // Simpan Riwayat Opname
            // StockAdjustment::create([
            //     'date'           => $validated['date'],
            //     'warehouse_id'   => $validated['warehouse_id'],
            //     'product_sku'    => $validated['product_sku'],
            //     'type'           => $type,
            //     'quantity'       => $qty,
            //     'reason'         => "[OPNAME: Sistem {$systemStock} -> Fisik {$physicalStock}] " . $validated['reason'],
            //     'purpose'        => 'Stock Opname',
            //     'status'         => 'Approved',
            //     'evidence_photo' => $photoPath,
            //     'total_value'    => $totalValue,
            // ]);

            // // Update Stok Fisik
            // $stockRecord->quantity = $physicalStock;
            // $stockRecord->save();

            // // Buat Jurnal Penyesuaian Otomatis
            // $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, $type, $totalValue, $validated['reason']);

            // \App\Models\AuditLog::record('MEMBUAT', 'Inventori', "Stock Opname SKU {$product->sku}: Sistem {$systemStock} -> Fisik {$physicalStock} ({$type} {$qty})");

            // Simpan Riwayat Opname
            $adj = StockAdjustment::create([
                'date'           => $validated['date'],
                'warehouse_id'   => $validated['warehouse_id'],
                'product_sku'    => $validated['product_sku'],
                'type'           => $type,
                'quantity'       => $qty,
                'reason'         => "[OPNAME: Sistem {$systemStock} -> Fisik {$physicalStock}] " . $validated['reason'],
                'purpose'        => 'Stock Opname',
                'status'         => 'Approved',
                'evidence_photo' => $photoPath,
                'total_value'    => $totalValue,
            ]);

            // Update Stok Fisik
            $stockRecord->quantity = $physicalStock;
            $stockRecord->save();

            // Buat Jurnal Penyesuaian Otomatis
            $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, $type, $totalValue, $validated['reason']);

            AuditLog::record(
                'TAMBAH',
                'Inventori',
                "Stock Opname SKU {$product->sku}: Sistem {$systemStock} -> Fisik {$physicalStock} ({$type} {$qty})",
                'stock_adjustments',
                [
                    'warehouse_id' => $validated['warehouse_id'],
                    'product_sku'  => $product->sku,
                    'system_stock' => $systemStock,
                ],
                array_merge($adj->toArray(), ['new_stock' => $physicalStock])
            );

            DB::commit();
            return redirect()->route('inventory.index')->with('success', "Stock Opname berhasil! Selisih {$type} {$qty} {$product->unit} telah disesuaikan & dijurnal.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }

    // --- FITUR BARU: UPDATE KETERANGAN ---
    // Di dalam sistem ERP yang ketat, Update Stok Opname HANYA diizinkan pada bagian 'Keterangan'.
    // Jika angka qty salah, dokumen harus dihapus dan dibuat ulang untuk menjaga integritas Jurnal.
    // public function update(Request $request, $id)
    // {
    //     $validated = $request->validate(['reason' => 'required|string|max:255']);
    //     try {
    //         $adj = StockAdjustment::findOrFail($id);
    //         $adj->update(['reason' => $validated['reason']]);

    //         // Lacak aktivitas untuk keamanan
    //         \App\Models\AuditLog::record('MENGUBAH', 'Inventori', 'Mengubah alasan penyesuaian stok ID: ' . $id);

    //         return redirect()->route('inventory.index')->with('success', 'Keterangan penyesuaian berhasil diperbarui.');
    //     } catch (\Exception $e) {
    //         return redirect()->back()->with('error', 'Gagal mengubah penyesuaian.');
    //     }
    // }

    // --- FITUR UPDATE (FULL EDIT) ---
    // public function update(Request $request, $id)
    // {
    //     $validated = $request->validate([
    //         'date'         => 'required|date',
    //         'warehouse_id' => 'required|exists:warehouses,id',
    //         'product_sku'  => 'required|exists:products,sku',
    //         'type'         => 'required|in:Penambahan,Pengurangan',
    //         'quantity'     => 'required|integer|min:1',
    //         'reason'       => 'required|string|max:255',
    //     ]);

    //     DB::beginTransaction();
    //     try {
    //         $adj = StockAdjustment::findOrFail($id);

    //         // ==========================================
    //         // FASE 1: ROLLBACK (TARIK KEMBALI DATA LAMA)
    //         // ==========================================
    //         $oldStock = ProductStock::where('warehouse_id', $adj->warehouse_id)
    //                                 ->where('product_sku', $adj->product_sku)->first();
    //         if ($oldStock) {
    //             if ($adj->type === 'Penambahan') {
    //                 $oldStock->quantity -= $adj->quantity; // Tarik kembali
    //             } else {
    //                 $oldStock->quantity += $adj->quantity; // Kembalikan yang terpotong
    //             }
    //             $oldStock->save();
    //         }

    //         // Lacak dan Hapus Jurnal Lama
    //         $oldJournal = Journal::where('description', 'LIKE', "Penyesuaian Stok Gudang ID:".$adj->warehouse_id." - ".$adj->reason."%")->first();
    //         if ($oldJournal) {
    //             JournalEntry::where('journal_id', $oldJournal->id)->delete();
    //             $oldJournal->delete();
    //         }

    //         // ==========================================
    //         // FASE 2: TERAPKAN DATA BARU HASIL EDITAN
    //         // ==========================================
    //         $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
    //         $newStock = ProductStock::firstOrCreate(
    //             ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
    //             ['quantity' => 0]
    //         );

    //         // Validasi jangan sampai stok minus saat dikurangi
    //         if ($validated['type'] == 'Pengurangan' && $newStock->quantity < $validated['quantity']) {
    //             DB::rollBack();
    //             return redirect()->back()->withInput()->with('error', 'Stok di gudang tidak mencukupi untuk dikurangi.');
    //         }

    //         // Update stok fisik
    //         if ($validated['type'] == 'Penambahan') {
    //             $newStock->quantity += $validated['quantity'];
    //         } else {
    //             $newStock->quantity -= $validated['quantity'];
    //         }
    //         $newStock->save();

    //         $totalValue = $validated['quantity'] * $product->hpp;

    //         // Buat Jurnal Baru
    //         if ($totalValue > 0) {
    //             $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();
    //             $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first() ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();

    //             if ($invAcc && $cogsAcc) {
    //                 $jCode = "ADJ-" . $product->sku . "-" . Carbon::now()->format('His');
    //                 $journal = Journal::create([
    //                     'date'         => $validated['date'],
    //                     'description'  => "Penyesuaian Stok Gudang ID:".$validated['warehouse_id']." - " . $validated['reason'] . " (" . $jCode . ")",
    //                     'reference_no' => $jCode,
    //                 ]);

    //                 if ($validated['type'] == 'Penambahan') {
    //                     JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $totalValue, 'credit' => 0]);
    //                     JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalValue]);
    //                 } else {
    //                     JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => $totalValue, 'credit' => 0]);
    //                     JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalValue]);
    //                 }
    //             }
    //         }

    //         // ==========================================
    //         // FASE 3: SIMPAN PERUBAHAN KE DATABASE
    //         // ==========================================
    //         $adj->update([
    //             'date'         => $validated['date'],
    //             'warehouse_id' => $validated['warehouse_id'],
    //             'product_sku'  => $validated['product_sku'],
    //             'type'         => $validated['type'],
    //             'quantity'     => $validated['quantity'],
    //             'reason'       => $validated['reason'],
    //             'total_value'  => $totalValue,
    //         ]);

    //         \App\Models\AuditLog::record('MENGUBAH', 'Inventori', 'Mengubah data penyesuaian stok ID: ' . $id . ' secara penuh');

    //         DB::commit();
    //         return redirect()->route('inventory.index')->with('success', 'Data Stock Opname berhasil diubah secara penuh beserta Jurnalnya.');
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         return redirect()->back()->with('error', 'Gagal mengubah penyesuaian: ' . $e->getMessage());
    //     }
    // }

    // 4. KUNCI EDIT & HAPUS TRANSAKSI LAMA (SESUAI ATURAN AUDIT MANAJEMEN)
    public function update(Request $request, $id)
    {
        return redirect()->back()->with('error', 'Akses dikunci: Transaksi inventori lama tidak dapat diedit demi integritas audit.');
    }

    // --- FITUR BARU: DELETE (ROLLBACK STOK & JURNAL) ---
    // public function destroy($id)
    // {
    //     DB::beginTransaction();
    //     try {
    //         $adj = StockAdjustment::findOrFail($id);

    //         if(str_contains($adj->reason, '[MUTASI')) return redirect()->back()->with('error', 'Data Mutasi Antar Gudang terenkripsi. Silakan buat form mutasi balik secara manual jika terjadi kesalahan.');

    //         // 1. Rollback (Kembalikan) Stok Fisik Gudang
    //         $stockRecord = ProductStock::where('warehouse_id', $adj->warehouse_id)
    //                                    ->where('product_sku', $adj->product_sku)->first();
    //         if ($stockRecord) {
    //             if ($adj->type === 'Penambahan') {
    //                 $stockRecord->quantity -= $adj->quantity; // Jika dulu ditambah, sekarang dikurangi
    //             } else {
    //                 $stockRecord->quantity += $adj->quantity; // Jika dulu dikurangi, sekarang dikembalikan
    //             }
    //             $stockRecord->save();
    //         }

    //         // 2. Lacak dan Hapus Jurnal Akuntansinya (Gunakan pola string di deskripsi)
    //         $journal = Journal::where('description', 'LIKE', "Penyesuaian Stok Gudang ID:".$adj->warehouse_id." - ".$adj->reason."%")->first();
    //         if ($journal) {
    //             JournalEntry::where('journal_id', $journal->id)->delete();
    //             $journal->delete();
    //         }

    //         // Lacak aktivitas
    //         \App\Models\AuditLog::record('MENGHAPUS', 'Inventori', 'Menghapus/Membatalkan penyesuaian stok ('.$adj->quantity.' unit) pada SKU: ' . $adj->product_sku);

    //         $adj->delete();
    //         DB::commit();

    //         return redirect()->route('inventory.index')->with('success', 'Penyesuaian stok berhasil dibatalkan. Stok dan Jurnal telah dikembalikan seperti semula.');
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         return redirect()->back()->with('error', 'Gagal membatalkan penyesuaian: ' . $e->getMessage());
    //     }
    // }

    public function destroy($id)
    {
        return redirect()->back()->with('error', 'Akses dikunci: Transaksi inventori lama tidak dapat dihapus. Gunakan Stock Opname baru jika perlu koreksi.');
    }

    // --- FITUR BARU: MUTASI ANTAR GUDANG (TANPA JURNAL) ---
    public function transferStock(Request $request)
    {
        $validated = $request->validate([
            'date'              => 'required|date',
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'to_warehouse_id'   => 'required|exists:warehouses,id|different:from_warehouse_id',
            'product_sku'       => 'required|exists:products,sku',
            'quantity'          => 'required|integer|min:1',
            'notes'             => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();

            // 1. Cek & Potong Stok Gudang Asal
            $sourceStock = ProductStock::firstOrCreate(
                ['warehouse_id' => $validated['from_warehouse_id'], 'product_sku' => $validated['product_sku']],
                ['quantity' => 0]
            );
            if ($sourceStock->quantity < $validated['quantity']) {
                return redirect()->back()->withInput()->with('error', 'Gagal: Stok di Gudang Asal tidak mencukupi untuk dipindahkan.');
            }
            // $sourceStock->quantity -= $validated['quantity'];
            // $sourceStock->save();

            // 2. Tambah Stok Gudang Tujuan
            // $destStock = ProductStock::firstOrCreate(
            //     ['warehouse_id' => $validated['to_warehouse_id'], 'product_sku' => $validated['product_sku']],
            //     ['quantity' => 0]
            // );
            // $destStock->quantity += $validated['quantity'];
            // $destStock->save();

            $oldSourceQty = (int) $sourceStock->quantity;
            $sourceStock->quantity -= $validated['quantity'];
            $sourceStock->save();

            // 2. Tambah Stok Gudang Tujuan
            $destStock = ProductStock::firstOrCreate(
                ['warehouse_id' => $validated['to_warehouse_id'], 'product_sku' => $validated['product_sku']],
                ['quantity' => 0]
            );
            $oldDestQty = (int) $destStock->quantity;
            $destStock->quantity += $validated['quantity'];
            $destStock->save();

            // 3. Catat Riwayat (2 Baris Berlawanan Tanpa Total Value / Rp 0)
            $sjCode = "TRF-" . Carbon::now()->format('His');
            $reasonOut = "[MUTASI KELUAR] Ke Gudang ID: {$validated['to_warehouse_id']} (SJ: {$sjCode}) - " . ($validated['notes'] ?? '');
            $reasonIn  = "[MUTASI MASUK] Dari Gudang ID: {$validated['from_warehouse_id']} (SJ: {$sjCode}) - " . ($validated['notes'] ?? '');

            StockAdjustment::create([
                'date'         => $validated['date'],
                'warehouse_id' => $validated['from_warehouse_id'],
                'product_sku'  => $validated['product_sku'],
                'type'         => 'Pengurangan',
                'quantity'     => $validated['quantity'],
                'reason'       => $reasonOut,
                'total_value'  => 0, // Rp 0 agar tidak dijurnal
            ]);

            StockAdjustment::create([
                'date'         => $validated['date'],
                'warehouse_id' => $validated['to_warehouse_id'],
                'product_sku'  => $validated['product_sku'],
                'type'         => 'Penambahan',
                'quantity'     => $validated['quantity'],
                'reason'       => $reasonIn,
                'total_value'  => 0, // Rp 0 agar tidak dijurnal
            ]);

            // \App\Models\AuditLog::record('MEMBUAT', 'Inventori', "Mutasi internal {$validated['quantity']} unit SKU: {$product->sku} ({$sjCode})");

            AuditLog::record(
                'TAMBAH',
                'Inventori',
                "Mutasi internal {$validated['quantity']} unit SKU: {$product->sku} ({$sjCode})",
                'stock_adjustments',
                [
                    'from_warehouse_id' => $validated['from_warehouse_id'],
                    'from_stock_before' => $oldSourceQty,
                    'to_warehouse_id'   => $validated['to_warehouse_id'],
                    'to_stock_before'   => $oldDestQty,
                ],
                [
                    'sj_code'          => $sjCode,
                    'product_sku'      => $product->sku,
                    'transfer_qty'     => (int) $validated['quantity'],
                    'from_stock_after' => (int) $sourceStock->quantity,
                    'to_stock_after'   => (int) $destStock->quantity,
                ]
            );

            DB::commit();
            return redirect()->route('inventory.index')->with('success', 'Mutasi antar gudang berhasil! Surat Jalan Internal otomatis dicatat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal memproses mutasi stok: ' . $e->getMessage());
        }
    }

    public function dashboard()
    {
        $today = Carbon::today();
        $sevenDaysAgo = Carbon::today()->subDays(6);
        $thirtyDaysAgo = Carbon::today()->subDays(29);

        // 1. TOTAL STOK KESELURUHAN (Semua Gudang)
        $totalStock = ProductStock::sum('quantity');

        // // 2. TOTAL GULA MASUK & KELUAR HARI INI (PO/SO + Opname non-mutasi)
        // $todayInPurchase = PurchaseItem::whereHas('purchase', fn($q) => $q->whereDate('date', $today))->sum('quantity');
        // $todayInAdj = StockAdjustment::whereDate('date', $today)
        //     ->where('type', 'Penambahan')
        //     ->where('reason', 'NOT LIKE', '%[MUTASI%')
        //     ->sum('quantity');
        // $todayIn = $todayInPurchase + $todayInAdj;

        // $todayOutSale = SaleItem::whereHas('sale', fn($q) => $q->whereDate('date', $today))->sum('quantity');
        // $todayOutAdj = StockAdjustment::whereDate('date', $today)
        //     ->where('type', 'Pengurangan')
        //     ->where('reason', 'NOT LIKE', '%[MUTASI%')
        //     ->sum('quantity');
        // $todayOut = $todayOutSale + $todayOutAdj;

        // 2. TOTAL GULA MASUK & KELUAR HARI INI (Hanya yang Approved)
        $todayInPurchase = PurchaseItem::whereHas('purchase', fn($q) => $q->whereDate('date', $today))->sum('quantity');
        $todayInAdj = StockAdjustment::whereDate('date', $today)
            ->where('type', 'Penambahan')
            ->where('status', 'Approved')
            ->where('reason', 'NOT LIKE', '%[MUTASI%')
            ->sum('quantity');
        $todayIn = $todayInPurchase + $todayInAdj;

        $todayOutSale = SaleItem::whereHas('sale', fn($q) => $q->whereDate('date', $today))->sum('quantity');
        $todayOutAdj = StockAdjustment::whereDate('date', $today)
            ->where('type', 'Pengurangan')
            ->where('status', 'Approved')
            ->where('reason', 'NOT LIKE', '%[MUTASI%')
            ->sum('quantity');
        $todayOut = $todayOutSale + $todayOutAdj;

        // 3. TABEL STOK MENIPIS (Stok Akhir < Stok Minimum)
        $lowStockProducts = Product::withSum('stocks as total_stock', 'quantity')
            ->get()
            ->filter(function ($p) {
                $qty = $p->total_stock ?? 0;
                return ($p->min_stock > 0 && $qty < $p->min_stock) || $qty <= 0;
            })
            ->sortBy(fn($p) => $p->total_stock ?? 0)
            ->values();

        // 4. GRAFIK 7 HARI: MASUK VS KELUAR
        $chart7Labels = [];
        $chart7In = [];
        $chart7Out = [];

        for ($i = 6; $i >= 0; $i--) {
            $dateObj = Carbon::today()->subDays($i);
            $dateStr = $dateObj->toDateString();
            $chart7Labels[] = $dateObj->translatedFormat('d M');

            $inP = PurchaseItem::whereHas('purchase', fn($q) => $q->whereDate('date', $dateStr))->sum('quantity');
            // $inA = StockAdjustment::whereDate('date', $dateStr)
            //     ->where('type', 'Penambahan')
            //     ->where('reason', 'NOT LIKE', '%[MUTASI%')
            //     ->sum('quantity');

            $inA = StockAdjustment::whereDate('date', $dateStr)
                ->where('type', 'Penambahan')
                ->where('status', 'Approved')
                ->where('reason', 'NOT LIKE', '%[MUTASI%')
                ->sum('quantity');

            $outS = SaleItem::whereHas('sale', fn($q) => $q->whereDate('date', $dateStr))->sum('quantity');
            // $outA = StockAdjustment::whereDate('date', $dateStr)
            //     ->where('type', 'Pengurangan')
            //     ->where('reason', 'NOT LIKE', '%[MUTASI%')
            //     ->sum('quantity');

            $outA = StockAdjustment::whereDate('date', $dateStr)
                ->where('type', 'Pengurangan')
                ->where('status', 'Approved')
                ->where('reason', 'NOT LIKE', '%[MUTASI%')
                ->sum('quantity');

            $chart7In[] = (int) ($inP + $inA);
            $chart7Out[] = (int) ($outS + $outA);
        }

        // 5. GRAFIK 30 HARI: GULA KELUAR TERBANYAK PER PG / KATEGORI
        $topPgOut = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_sku', '=', 'products.sku')
            ->whereDate('sales.date', '>=', $thirtyDaysAgo)
            ->select(
                DB::raw("COALESCE(NULLIF(products.category, ''), 'Tanpa Kategori / PG') as pg_name"),
                DB::raw('SUM(sale_items.quantity) as total_out')
            )
            ->groupBy('pg_name')
            ->orderByDesc('total_out')
            ->limit(7)
            ->get();

        $chart30Labels = $topPgOut->pluck('pg_name')->toArray();
        $chart30Values = $topPgOut->pluck('total_out')->map(fn($v) => (int) $v)->toArray();

        return view('inventory.dashboard', compact(
            'totalStock',
            'todayIn',
            'todayOut',
            'lowStockProducts',
            'chart7Labels',
            'chart7In',
            'chart7Out',
            'chart30Labels',
            'chart30Values'
        ));
    }

    // AJAX: Ambil stok sistem & HPP saat ini untuk form Stock Opname & Barang Keluar
    public function getCurrentStock(Request $request)
    {
        $warehouseId = $request->query('warehouse_id');
        $productSku = $request->query('product_sku');

        if (!$warehouseId || !$productSku) {
            return response()->json(['stock' => 0, 'unit' => '', 'hpp' => 0]);
        }

        $product = Product::where('sku', $productSku)->first();
        $stockRecord = ProductStock::where('warehouse_id', $warehouseId)
            ->where('product_sku', $productSku)
            ->first();

        return response()->json([
            'stock' => $stockRecord ? (int) $stockRecord->quantity : 0,
            'unit'  => $product ? ($product->unit ?: 'Unit') : 'Unit',
            'hpp'   => $product ? (float) $product->hpp : 0,
        ]);
    }

    // 2. BARANG KELUAR (PRODUKSI / PENJUALAN / RUSAK + APPROVAL > 1 JUTA)
    public function stockOut(Request $request)
    {
        if (!\App\Models\CompanySetting::canAction('C', 'Inventori')) {
            return redirect()->back()->with('error', 'Akses ditolak: Anda tidak memiliki izin mencatat barang keluar.');
        }

        $validated = $request->validate([
            'date'         => 'required|date',
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_sku'  => 'required|exists:products,sku',
            'quantity'     => 'required|integer|min:1',
            'purpose'      => 'required|in:Produksi,Penjualan,Rusak',
            'reason'       => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();
            $stockRecord = ProductStock::firstOrCreate(
                ['warehouse_id' => $validated['warehouse_id'], 'product_sku' => $validated['product_sku']],
                ['quantity' => 0]
            );

            // Validasi: Stok tidak boleh minus
            if ($stockRecord->quantity < $validated['quantity']) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', "Stok tidak mencukupi! Sisa stok di gudang hanya {$stockRecord->quantity} {$product->unit}.");
            }

            $totalValue = $validated['quantity'] * $product->hpp;
            $needsApproval = $totalValue > 1000000;

            $oldQty = (int) $stockRecord->quantity;

            $adj = StockAdjustment::create([
                'date'         => $validated['date'],
                'warehouse_id' => $validated['warehouse_id'],
                'product_sku'  => $validated['product_sku'],
                'type'         => 'Pengurangan',
                'quantity'     => $validated['quantity'],
                'purpose'      => $validated['purpose'],
                'reason'       => "[KELUAR - {$validated['purpose']}] " . $validated['reason'],
                'status'       => $needsApproval ? 'Menunggu Approval' : 'Approved',
                'total_value'  => $totalValue,
            ]);

            // if ($needsApproval) {
            //     \App\Models\AuditLog::record('MEMBUAT', 'Inventori', "Pengajuan Barang Keluar ({$validated['purpose']}) SKU {$product->sku} senilai Rp " . number_format($totalValue, 0, ',', '.') . " - Menunggu Approval Bos");
            //     DB::commit();
            //     return redirect()->route('inventory.index')->with('success', 'Transaksi > Rp 1.000.000! Pengajuan Barang Keluar tersimpan dengan status Menunggu Approval Bos.');
            // }

            // // Jika <= 1 Juta, langsung potong stok & buat jurnal
            // $stockRecord->quantity -= $validated['quantity'];
            // $stockRecord->save();

            // $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, 'Pengurangan', $totalValue, $adj->reason);

            // \App\Models\AuditLog::record('MEMBUAT', 'Inventori', "Barang Keluar ({$validated['purpose']}) {$validated['quantity']} {$product->unit} SKU {$product->sku}");

            if ($needsApproval) {
                AuditLog::record(
                    'TAMBAH',
                    'Inventori',
                    "Pengajuan Barang Keluar ({$validated['purpose']}) SKU {$product->sku} senilai Rp " . number_format($totalValue, 0, ',', '.') . " - Menunggu Approval Bos",
                    'stock_adjustments',
                    ['warehouse_stock' => $oldQty],
                    $adj->toArray()
                );
                DB::commit();
                return redirect()->route('inventory.index')->with('success', 'Transaksi > Rp 1.000.000! Pengajuan Barang Keluar tersimpan dengan status Menunggu Approval Bos.');
            }

            // Jika <= 1 Juta, langsung potong stok & buat jurnal
            $stockRecord->quantity -= $validated['quantity'];
            $stockRecord->save();

            $this->createAdjustmentJournal($validated['date'], $validated['warehouse_id'], $product, 'Pengurangan', $totalValue, $adj->reason);

            AuditLog::record(
                'TAMBAH',
                'Inventori',
                "Barang Keluar ({$validated['purpose']}) {$validated['quantity']} {$product->unit} SKU {$product->sku}",
                'stock_adjustments',
                ['warehouse_stock' => $oldQty],
                array_merge($adj->toArray(), ['warehouse_stock_after' => (int) $stockRecord->quantity])
            );

            DB::commit();
            // return redirect()->route('inventory.index')->with('success', 'Barang keluar berhasil dicatat dan stok telah dikurangi.');
            return redirect()->back()->with('success', 'Barang keluar berhasil dicatat dan stok telah dikurangi.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal memproses barang keluar: ' . $e->getMessage());
        }
    }

    // 3. APPROVE TRANSAKSI KELUAR > 1 JUTA (KHUSUS SUPERADMIN / DIREKTUR)
    public function approveAdjustment($id)
    {
        $allowedRoles = ['Direktur', 'Developer', 'HEAD/SPV'];
        if (!in_array(Auth::user()->role, $allowedRoles) && !\App\Models\CompanySetting::canAction('U', 'Persetujuan')) {
            return redirect()->back()->with('error', 'Akses ditolak: Hanya SuperAdmin / Direktur yang dapat menyetujui transaksi ini.');
        }

        DB::beginTransaction();
        try {
            $adj = StockAdjustment::lockForUpdate()->findOrFail($id);
            if ($adj->status !== 'Menunggu Approval') {
                DB::rollBack();
                return redirect()->back()->with('error', 'Transaksi ini sudah diproses sebelumnya.');
            }

            $product = Product::where('sku', $adj->product_sku)->lockForUpdate()->first();
            $stockRecord = ProductStock::where('warehouse_id', $adj->warehouse_id)
                ->where('product_sku', $adj->product_sku)
                ->lockForUpdate()
                ->first();

            if (!$stockRecord || $stockRecord->quantity < $adj->quantity) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Approval gagal: Stok di gudang saat ini tidak lagi mencukupi.');
            }

            // // Potong stok & buat jurnal
            // $stockRecord->quantity -= $adj->quantity;
            // $stockRecord->save();

            // $adj->status = 'Approved';
            // $adj->save();

            // $this->createAdjustmentJournal($adj->date, $adj->warehouse_id, $product, 'Pengurangan', $adj->total_value, $adj->reason);

            // \App\Models\AuditLog::record('APPROVE', 'Inventori', "Menyetujui Barang Keluar ID #{$adj->id} (SKU {$adj->product_sku}, Qty {$adj->quantity})");

            $oldData = [
                'adjustment_id'   => $adj->id,
                'status'          => $adj->status,
                'warehouse_stock' => (int) $stockRecord->quantity,
            ];

            // Potong stok & buat jurnal
            $stockRecord->quantity -= $adj->quantity;
            $stockRecord->save();

            $adj->status = 'Approved';
            $adj->save();

            $this->createAdjustmentJournal($adj->date, $adj->warehouse_id, $product, 'Pengurangan', $adj->total_value, $adj->reason);

            AuditLog::record(
                'APPROVE',
                'Inventori',
                "Menyetujui Barang Keluar ID #{$adj->id} (SKU {$adj->product_sku}, Qty {$adj->quantity})",
                'stock_adjustments',
                $oldData,
                [
                    'adjustment_id'   => $adj->id,
                    'status'          => $adj->status,
                    'warehouse_stock' => (int) $stockRecord->quantity,
                ]
            );

            DB::commit();
            // return redirect()->route('inventory.index')->with('success', 'Transaksi berhasil disetujui! Stok telah dipotong dan jurnal tercatat.');
            return redirect()->back()->with('success', 'Transaksi berhasil disetujui! Stok telah dipotong dan jurnal tercatat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyetujui transaksi: ' . $e->getMessage());
        }
    }

    // HELPER: CATAT JURNAL PENYESUAIAN / BARANG KELUAR
    private function createAdjustmentJournal($date, $warehouseId, $product, $type, $totalValue, $reason)
    {
        if ($totalValue <= 0) return;

        $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first()
            ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();
        $cogsAcc = Account::where('code', 'LIKE', '60%')->where('is_header', false)->first()
            ?? Account::where('code', 'LIKE', '5%')->where('is_header', false)->first();

        if ($invAcc && $cogsAcc) {
            $jCode = "ADJ-" . $product->sku . "-" . Carbon::now()->format('YmdHis');
            $journal = Journal::create([
                'date'         => $date,
                'description'  => "Penyesuaian Stok Gudang ID:{$warehouseId} - {$reason} ({$jCode})",
                'reference_no' => $jCode,
            ]);

            if ($type === 'Penambahan') {
                JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $totalValue, 'credit' => 0]);
                JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => 0, 'credit' => $totalValue]);
            } else {
                JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $cogsAcc->code, 'debit' => $totalValue, 'credit' => 0]);
                JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => 0, 'credit' => $totalValue]);
            }
        }
    }

    // Helper terpusat untuk menarik data Laporan Stok & Gula Harian
    private function buildReportData(Request $request): array
    {
        $startDate   = $request->query('start_date', Carbon::today()->startOfMonth()->toDateString());
        $endDate     = $request->query('end_date', Carbon::today()->toDateString());
        $warehouseId = $request->query('warehouse_id');
        $category    = $request->query('category');

        $productsQuery = Product::with(['stocks'])->orderBy('name', 'asc');
        if ($category) {
            $productsQuery->where('category', $category);
        }
        $products = $productsQuery->get();

        $rows = [];
        $totalInQty = 0;
        $totalOutQty = 0;
        $totalInTon = 0;
        $totalOutTon = 0;
        $totalCurrentStock = 0;

        $warehouses = Warehouse::orderBy('name', 'asc')->get();
        $selectedWarehouse = $warehouseId ? $warehouses->firstWhere('id', $warehouseId) : null;
        $whNameFilter = $selectedWarehouse ? $selectedWarehouse->name : null;

        foreach ($products as $p) {
            // 1. Stok Akhir saat ini (sesuai filter gudang atau semua gudang)
            $currentStock = $warehouseId
                ? (int) ($p->stocks->where('warehouse_id', $warehouseId)->first()->quantity ?? 0)
                : (int) $p->stocks->sum('quantity');

            // // 2. Barang Masuk pada rentang tanggal (PO + Opname Penambahan non-mutasi)
            // $inPo = PurchaseItem::where('product_sku', $p->sku)
            //     ->whereHas('purchase', function ($q) use ($startDate, $endDate, $warehouseId) {
            //         $q->whereBetween('date', [$startDate, $endDate]);
            //         if ($warehouseId) $q->where('warehouse_id', $warehouseId);
            //     })->sum('quantity');

            // $inAdj = StockAdjustment::where('product_sku', $p->sku)
            //     ->whereBetween('date', [$startDate, $endDate])
            //     ->where('type', 'Penambahan')
            //     ->where('status', 'Approved')
            //     ->where('reason', 'NOT LIKE', '%[MUTASI%')
            //     ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
            //     ->sum('quantity');

            // // 3. Barang Keluar pada rentang tanggal (SO + Opname/Keluar Pengurangan non-mutasi)
            // $outSo = SaleItem::where('product_sku', $p->sku)
            //     ->whereHas('sale', function ($q) use ($startDate, $endDate, $warehouseId) {
            //         $q->whereBetween('date', [$startDate, $endDate]);
            //         if ($warehouseId) $q->where('warehouse_id', $warehouseId);
            //     })->sum('quantity');

            // 2. Barang Masuk pada rentang tanggal (PO + Opname/Barang Masuk non-mutasi)
            $inPo = PurchaseItem::where('product_sku', $p->sku)
                ->whereHas('purchase', function ($q) use ($startDate, $endDate, $whNameFilter) {
                    $q->whereBetween('date', [$startDate, $endDate]);
                    if ($whNameFilter) {
                        $q->where('notes', 'LIKE', '%' . $whNameFilter . '%');
                    }
                })->sum('quantity');

            $inAdj = StockAdjustment::where('product_sku', $p->sku)
                ->whereBetween('date', [$startDate, $endDate])
                ->where('type', 'Penambahan')
                ->where('status', 'Approved')
                ->where('reason', 'NOT LIKE', '%[MUTASI%')
                ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
                ->sum('quantity');

            // 3. Barang Keluar pada rentang tanggal (SO + Opname/Barang Keluar non-mutasi)
            $outSo = SaleItem::where('product_sku', $p->sku)
                ->whereHas('sale', function ($q) use ($startDate, $endDate, $whNameFilter) {
                    $q->whereBetween('date', [$startDate, $endDate]);
                    if ($whNameFilter) {
                        $q->where('notes', 'LIKE', '%' . $whNameFilter . '%');
                    }
                })->sum('quantity');

            $outAdj = StockAdjustment::where('product_sku', $p->sku)
                ->whereBetween('date', [$startDate, $endDate])
                ->where('type', 'Pengurangan')
                ->where('status', 'Approved')
                ->where('reason', 'NOT LIKE', '%[MUTASI%')
                ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
                ->sum('quantity');

            $qtyIn = (int) ($inPo + $inAdj);
            $qtyOut = (int) ($outSo + $outAdj);
            $inTon = $this->convertToTon($qtyIn, $p->unit);
            $outTon = $this->convertToTon($qtyOut, $p->unit);

            $totalInQty += $qtyIn;
            $totalOutQty += $qtyOut;
            $totalInTon += $inTon;
            $totalOutTon += $outTon;
            $totalCurrentStock += $currentStock;

            // Cari tanggal mutasi terakhir (Masuk / Keluar) pada periode ini
            $lastPoDate = PurchaseItem::where('product_sku', $p->sku)
                ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
                ->whereBetween('purchases.date', [$startDate, $endDate])
                ->when($whNameFilter, fn($q) => $q->where('purchases.notes', 'LIKE', '%' . $whNameFilter . '%'))
                ->max('purchases.date');

            $lastSoDate = SaleItem::where('product_sku', $p->sku)
                ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->whereBetween('sales.date', [$startDate, $endDate])
                ->when($whNameFilter, fn($q) => $q->where('sales.notes', 'LIKE', '%' . $whNameFilter . '%'))
                ->max('sales.date');

            $lastAdjDate = StockAdjustment::where('product_sku', $p->sku)
                ->whereBetween('date', [$startDate, $endDate])
                ->where('status', 'Approved')
                ->where('reason', 'NOT LIKE', '%[MUTASI%')
                ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
                ->max('date');

            $lastDate = collect([$lastPoDate, $lastSoDate, $lastAdjDate])->filter()->max();

            $rows[] = [
                'last_date'     => $lastDate,
                'sku'           => $p->sku,
                'name'          => $p->name,
                'category'      => $p->category ?: '-',
                'unit'          => $p->unit ?: 'Unit',
                'min_stock'     => (int) $p->min_stock,
                'qty_in'        => $qtyIn,
                'qty_out'       => $qtyOut,
                'in_ton'        => $inTon,
                'out_ton'       => $outTon,
                'current_stock' => $currentStock,
                'hpp'           => (float) $p->hpp,
            ];
        }

        $warehouses = Warehouse::orderBy('name', 'asc')->get();
        $categories = Product::whereNotNull('category')->where('category', '!=', '')
            ->distinct()->orderBy('category', 'asc')->pluck('category');

        $selectedWarehouse = $warehouseId ? $warehouses->firstWhere('id', $warehouseId) : null;

        return compact(
            'rows',
            'warehouses',
            'categories',
            'selectedWarehouse',
            'startDate',
            'endDate',
            'warehouseId',
            'category',
            'totalInQty',
            'totalOutQty',
            'totalInTon',
            'totalOutTon',
            'totalCurrentStock'
        );
    }

    // Halaman Laporan Stok & Gula Harian
    public function report(Request $request)
    {
        $data = $this->buildReportData($request);
        return view('inventory.report', $data);
    }

    // Export Excel (.xls) & Cetak PDF 1 Halaman
    public function exportReport(Request $request)
    {
        $format = $request->query('format', 'pdf');
        $data = $this->buildReportData($request);

        if ($format === 'excel') {
            $filename = "Laporan_Stok_{$data['startDate']}_sd_{$data['endDate']}.xls";
            $headers = [
                "Content-type"        => "application/vnd.ms-excel",
                "Content-Disposition" => "attachment; filename={$filename}",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            $callback = function () use ($data) {
                $whName = $data['selectedWarehouse'] ? $data['selectedWarehouse']->name : 'Semua Gudang';
                $catName = $data['category'] ?: 'Semua Kategori / PG';

                echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
                echo '<table border="0" style="font-family: Arial, sans-serif;">';
                echo '<tr><th colspan="8" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
                echo '<tr><th colspan="8" style="font-size:13px; font-weight:bold; text-align:center;">LAPORAN STOK & MUTASI GULA HARIAN</th></tr>';
                echo '<tr><td colspan="8" style="text-align:center; font-size:11px;">Periode: ' . e($data['startDate']) . ' s/d ' . e($data['endDate']) . ' | Gudang: ' . e($whName) . ' | Kategori: ' . e($catName) . '</td></tr>';
                echo '<tr><td colspan="8"></td></tr></table>';

                echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 11px; border-collapse: collapse;">';
                echo '<thead style="background-color: #e2e8f0;"><tr>';
                echo '<th style="padding:6px;">SKU</th><th style="padding:6px;">Nama Barang</th><th style="padding:6px;">Kategori / PG</th>';
                echo '<th style="padding:6px;">Satuan</th><th style="padding:6px;">Masuk (Qty)</th><th style="padding:6px;">Masuk (Ton)</th>';
                echo '<th style="padding:6px;">Keluar (Qty)</th><th style="padding:6px;">Stok Akhir</th>';
                echo '</tr></thead><tbody>';

                foreach ($data['rows'] as $r) {
                    echo '<tr>';
                    echo '<td style="padding:6px; font-weight:bold;">' . e($r['sku']) . '</td>';
                    echo '<td style="padding:6px;">' . e($r['name']) . '</td>';
                    echo '<td style="padding:6px; text-align:center;">' . e($r['category']) . '</td>';
                    echo '<td style="padding:6px; text-align:center;">' . e($r['unit']) . '</td>';
                    echo '<td style="padding:6px; text-align:right; color:#059669;">' . number_format($r['qty_in'], 0, ',', '.') . '</td>';
                    echo '<td style="padding:6px; text-align:right; font-weight:bold;">' . number_format($r['in_ton'], 2, ',', '.') . '</td>';
                    echo '<td style="padding:6px; text-align:right; color:#dc2626;">' . number_format($r['qty_out'], 0, ',', '.') . '</td>';
                    echo '<td style="padding:6px; text-align:right; font-weight:bold;">' . number_format($r['current_stock'], 0, ',', '.') . '</td>';
                    echo '</tr>';
                }

                echo '<tr style="background-color:#f8fafc; font-weight:bold;">';
                echo '<td colspan="4" style="padding:6px; text-align:right;">TOTAL</td>';
                echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalInQty'], 0, ',', '.') . '</td>';
                echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalInTon'], 2, ',', '.') . ' Ton</td>';
                echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalOutQty'], 0, ',', '.') . '</td>';
                echo '<td style="padding:6px; text-align:right;">' . number_format($data['totalCurrentStock'], 0, ',', '.') . '</td>';
                echo '</tr></tbody></table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        return view('inventory.report_print', $data);
    }

    // BARANG MASUK (INCLUDE/EXCLUDE PPN + UPLOAD SURAT JALAN KE S3)
    public function stockIn(Request $request)
    {
        if (!\App\Models\CompanySetting::canAction('C', 'Inventori')) {
            return redirect()->back()->with('error', 'Akses ditolak: Anda tidak memiliki izin mencatat barang masuk.');
        }

        $validated = $request->validate([
            'date'         => 'required|date',
            'contact_id'   => 'required|exists:contacts,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_sku'  => 'required|exists:products,sku',
            'quantity'     => 'required|integer|min:1',
            'price'        => 'required|numeric|min:0',
            'tax_mode'     => 'required|in:include,exclude',
            'surat_jalan'  => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'notes'        => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $supplier = Contact::findOrFail($validated['contact_id']);
            $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
            $product = Product::where('sku', $validated['product_sku'])->lockForUpdate()->first();

            // 1. Hitung DPP & PPN (11%)
            $qty = (int) $validated['quantity'];
            $inputPrice = (float) $validated['price'];

            if ($validated['tax_mode'] === 'include') {
                // DPP = Harga Include / 1.11, PPN = Selisih
                $unitDpp = $inputPrice / 1.11;
                $unitPpn = $inputPrice - $unitDpp;
                $totalDpp = $unitDpp * $qty;
                $totalPpn = $unitPpn * $qty;
                $grandTotal = $inputPrice * $qty;
                $taxLabel = 'Include PPN';
            } else {
                // Exclude PPN: DPP = Harga Input, PPN = 11% dari DPP
                $unitDpp = $inputPrice;
                $unitPpn = $inputPrice * 0.11;
                $totalDpp = $unitDpp * $qty;
                $totalPpn = $unitPpn * $qty;
                $grandTotal = $totalDpp + $totalPpn;
                $taxLabel = 'Exclude PPN';
            }

            // 2. Upload Surat Jalan (JPG/PNG/PDF max 2MB) ke Clever Cloud Cellar S3
            $sjPath = $request->file('surat_jalan')->storePublicly('surat_jalan', 's3');

            // 3. Update HPP (Moving Average berbasis DPP) & Harga Beli Akhir
            $globalStock = ProductStock::where('product_sku', $product->sku)->sum('quantity');
            $oldTotalValue = $globalStock * $product->hpp;
            $newTotalStock = $globalStock + $qty;
            $newHpp = $newTotalStock > 0 ? ($oldTotalValue + $totalDpp) / $newTotalStock : $unitDpp;
            $oldHpp = (float) $product->hpp;
            $oldBuyPrice = (float) $product->buy_price;

            $product->update([
                'hpp'       => $newHpp,
                'buy_price' => $unitDpp,
            ]);

            // 4. Tambah Stok di Gudang Tujuan
            // $stockRecord = ProductStock::firstOrCreate(
            //     ['warehouse_id' => $warehouse->id, 'product_sku' => $product->sku],
            //     ['quantity' => 0]
            // );
            // $stockRecord->quantity += $qty;
            // $stockRecord->save();

            $stockRecord = ProductStock::firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'product_sku' => $product->sku],
                ['quantity' => 0]
            );
            $oldWhStock = (int) $stockRecord->quantity;
            $stockRecord->quantity += $qty;
            $stockRecord->save();

            // 5. Simpan Riwayat Barang Masuk
            $reasonText = "[MASUK - {$supplier->name} | {$taxLabel}] "
                . "DPP: Rp " . number_format($totalDpp, 0, ',', '.')
                . " | PPN: Rp " . number_format($totalPpn, 0, ',', '.')
                . ($validated['notes'] ? " | " . $validated['notes'] : '');

            // StockAdjustment::create([
            //     'date'           => $validated['date'],
            //     'warehouse_id'   => $warehouse->id,
            //     'product_sku'    => $product->sku,
            //     'type'           => 'Penambahan',
            //     'quantity'       => $qty,
            //     'purpose'        => 'Barang Masuk',
            //     'reason'         => $reasonText,
            //     'status'         => 'Approved',
            //     'evidence_photo' => $sjPath,
            //     'total_value'    => $grandTotal,
            // ]);

            $adj = StockAdjustment::create([
                'date'           => $validated['date'],
                'warehouse_id'   => $warehouse->id,
                'product_sku'    => $product->sku,
                'type'           => 'Penambahan',
                'quantity'       => $qty,
                'purpose'        => 'Barang Masuk',
                'reason'         => $reasonText,
                'status'         => 'Approved',
                'evidence_photo' => $sjPath,
                'total_value'    => $grandTotal,
            ]);

            // 6. Catat Jurnal Persediaan (Debit: Persediaan, Kredit: Hutang Usaha)
            if ($grandTotal > 0) {
                $invAcc = Account::where('code', 'LIKE', '13%')->where('is_header', false)->first()
                    ?? Account::where('code', 'LIKE', '16%')->where('is_header', false)->first();
                $apAcc = Account::where('code', 'LIKE', '31%')->where('is_header', false)->first()
                    ?? Account::where('code', 'LIKE', '3%')->where('is_header', false)->first();

                if ($invAcc && $apAcc) {
                    $jCode = "IN-" . $product->sku . "-" . Carbon::now()->format('YmdHis');
                    $journal = Journal::create([
                        'date'         => $validated['date'],
                        'description'  => "Barang Masuk ({$supplier->name}) ke {$warehouse->name} - SKU {$product->sku} ({$jCode})",
                        'reference_no' => $jCode,
                    ]);

                    JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $invAcc->code, 'debit' => $grandTotal, 'credit' => 0]);
                    JournalEntry::create(['journal_id' => $journal->id, 'account_code' => $apAcc->code, 'debit' => 0, 'credit' => $grandTotal]);
                }
            }

            // \App\Models\AuditLog::record('MEMBUAT', 'Inventori', "Barang Masuk {$qty} {$product->unit} SKU {$product->sku} dari {$supplier->name} ke {$warehouse->name} (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ")");

            AuditLog::record(
                'TAMBAH',
                'Inventori',
                "Barang Masuk {$qty} {$product->unit} SKU {$product->sku} dari {$supplier->name} ke {$warehouse->name} (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ")",
                'stock_adjustments',
                [
                    'warehouse_stock' => $oldWhStock,
                    'hpp'             => $oldHpp,
                    'buy_price'       => $oldBuyPrice,
                ],
                array_merge($adj->toArray(), [
                    'warehouse_stock_after' => (int) $stockRecord->quantity,
                    'hpp_after'             => round($newHpp, 2),
                    'buy_price_after'       => round($unitDpp, 2),
                ])
            );

            DB::commit();
            // return redirect()->route('inventory.index')->with('success', "Barang Masuk berhasil! Stok {$product->name} di {$warehouse->name} bertambah +{$qty} {$product->unit}.");
            return redirect()->back()->with('success', "Barang Masuk berhasil! Stok {$product->name} di {$warehouse->name} bertambah +{$qty} {$product->unit}.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal memproses barang masuk: ' . $e->getMessage());
        }
    }

    // Halaman Khusus Barang Masuk
    // public function stockInIndex()
    // {
    //     $stockIns = StockAdjustment::with(['product', 'warehouse'])
    //         ->where(function ($q) {
    //             $q->where('purpose', 'Barang Masuk')
    //               ->orWhere('reason', 'LIKE', '[MASUK%');
    //         })
    //         ->orderBy('date', 'desc')
    //         ->orderBy('id', 'desc')
    //         ->get();

    //     $products = Product::orderBy('name', 'asc')->get();
    //     $warehouses = Warehouse::orderBy('name', 'asc')->get();
    //     $suppliers = Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get();

    //     return view('inventory.stock_in', compact('stockIns', 'products', 'warehouses', 'suppliers'));
    // }

    // // Halaman Khusus Barang Keluar
    // public function stockOutIndex()
    // {
    //     $stockOuts = StockAdjustment::with(['product', 'warehouse'])
    //         ->where(function ($q) {
    //             $q->whereIn('purpose', ['Produksi', 'Penjualan', 'Rusak'])
    //               ->orWhere('reason', 'LIKE', '[KELUAR%');
    //         })
    //         ->orderBy('date', 'desc')
    //         ->orderBy('id', 'desc')
    //         ->get();

    //     $products = Product::orderBy('name', 'asc')->get();
    //     $warehouses = Warehouse::orderBy('name', 'asc')->get();

    //     return view('inventory.stock_out', compact('stockOuts', 'products', 'warehouses'));
    // }

    // Halaman Khusus Barang Masuk
    public function stockInIndex()
    {
        $stockIns = StockAdjustment::with(['product', 'warehouse'])
            ->where('type', 'Penambahan')
            ->where(function ($q) {
                $q->whereNull('reason')
                  ->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
            })
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $products = Product::orderBy('name', 'asc')->get();
        $warehouses = Warehouse::orderBy('name', 'asc')->get();
        $suppliers = Contact::where('type', 'Supplier')->orderBy('name', 'asc')->get();

        return view('inventory.stock_in', compact('stockIns', 'products', 'warehouses', 'suppliers'));
    }

    // Halaman Khusus Barang Keluar
    public function stockOutIndex()
    {
        $stockOuts = StockAdjustment::with(['product', 'warehouse'])
            ->where('type', 'Pengurangan')
            ->where(function ($q) {
                $q->whereNull('reason')
                  ->orWhere('reason', 'NOT LIKE', '%[MUTASI%');
            })
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $products = Product::orderBy('name', 'asc')->get();
        $warehouses = Warehouse::orderBy('name', 'asc')->get();

        return view('inventory.stock_out', compact('stockOuts', 'products', 'warehouses'));
    }
}
