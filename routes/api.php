<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Mobile\AuthController;
use App\Http\Controllers\Api\Mobile\InventoryController;
use App\Http\Controllers\Api\Mobile\ApprovalController;
use App\Http\Controllers\Api\Mobile\DashboardController;
use App\Http\Controllers\Api\Mobile\ProductController;
use App\Http\Controllers\Api\Mobile\ProfileController;
use App\Http\Controllers\Api\Mobile\RolePermissionController;
use App\Http\Controllers\Api\Web\ApprovalController as WebApprovalController;
use App\Http\Controllers\Api\Web\DashboardController as WebDashboardController;
use App\Http\Controllers\Api\Web\ExpenseController;
use App\Http\Controllers\Api\Web\PurchaseController;
use App\Http\Controllers\Api\Web\SaleController;
use App\Http\Controllers\Api\Web\WarehouseController;

// Rute Publik (Otentikasi)
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// Rute Terlindungi (Wajib Bawa Token Sanctum di Header Authorization: Bearer <token>)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Modul Inventori
    Route::get('/inventory/master-data', [InventoryController::class, 'getMasterData']);
    Route::get('/inventory/history', [InventoryController::class, 'getHistory']);
    Route::post('/inventory/adjust', [InventoryController::class, 'adjustStock']);
    Route::post('/inventory/transfer', [InventoryController::class, 'transferStock']);

    // Modul Dashboard Eksekutif
    Route::get('/dashboard', [DashboardController::class, 'index']);
    // Modul Pusat Persetujuan Eksekutif
    Route::get('/approvals', [ApprovalController::class, 'index']);

    // Aksi Persetujuan (Approve & Reject) Sales & Purchases
    Route::post('/sales/{id}/approve', [ApprovalController::class, 'approveSale']);
    Route::post('/sales/{id}/reject', [ApprovalController::class, 'rejectSale']);
    Route::post('/purchases/{id}/approve', [ApprovalController::class, 'approvePurchase']);
    Route::post('/purchases/{id}/reject', [ApprovalController::class, 'rejectPurchase']);

    // Modul Profil
    Route::get('/profile', [ProfileController::class, 'index']);
    Route::put('/profile/update', [ProfileController::class, 'update']);

    // Modul Master Produk & Kartu Stok
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);

    // Modul Pengaturan Hak Akses (RBAC)
    Route::get('/settings/roles', [RolePermissionController::class, 'index']);
    Route::put('/settings/roles', [RolePermissionController::class, 'update']);
});

Route::prefix('web')->group(function () {
    // Public Auth Routes
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/register', [AuthController::class, 'register']);

    // Protected Routes (Wajib Bearer Token Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/dashboard', [WebDashboardController::class, 'index']);
    });
});

Route::middleware('auth:sanctum')->prefix('web')->group(function () {
    Route::get('/approvals', [WebApprovalController::class, 'index']);
    Route::post('/approvals/{type}/{id}/approve', [WebApprovalController::class, 'approve']);
    Route::post('/approvals/{type}/{id}/reject', [WebApprovalController::class, 'reject']);

    Route::get('/sales', [SaleController::class, 'index']);
    Route::post('/sales', [SaleController::class, 'store']);
    Route::get('/sales/overview', [SaleController::class, 'overview']);
    Route::get('/sales/deliveries', [SaleController::class, 'showDeliveries']);
    Route::get('/sales/invoices', [SaleController::class, 'showInvoices']);
    Route::get('/sales/aging', [SaleController::class, 'receivableAging']);
    Route::get('/sales/efaktur', [SaleController::class, 'exportEfaktur']);
    Route::get('/sales/{id}', [SaleController::class, 'show']);
    Route::post('/sales/{id}/deliver', [SaleController::class, 'deliver']);
    Route::post('/sales/{id}/invoice', [SaleController::class, 'invoice']);
    Route::post('/sales/{id}/approve', [SaleController::class, 'approve']);
    Route::post('/sales/{id}/reject', [SaleController::class, 'reject']);
    Route::post('/sales/{id}/return', [SaleController::class, 'processReturn']);
    Route::post('/sales/{id}/convert', [SaleController::class, 'convertToSo']);

    Route::get('/purchases', [PurchaseController::class, 'index']);
    Route::post('/purchases', [PurchaseController::class, 'store']);
    Route::get('/purchases/overview', [PurchaseController::class, 'overview']);
    Route::get('/purchases/deliveries', [PurchaseController::class, 'showDeliveries']);
    Route::get('/purchases/bills', [PurchaseController::class, 'showBills']);
    Route::get('/purchases/aging', [PurchaseController::class, 'payableAging']);
    Route::get('/purchases/{id}', [PurchaseController::class, 'show']);
    Route::post('/purchases/{id}/receive', [PurchaseController::class, 'receive']);
    Route::post('/purchases/{id}/bill', [PurchaseController::class, 'bill']);
    Route::post('/purchases/{id}/approve', [PurchaseController::class, 'approve']);
    Route::post('/purchases/{id}/reject', [PurchaseController::class, 'reject']);
    Route::post('/purchases/{id}/return', [PurchaseController::class, 'processReturn']);
    Route::post('/purchases/{id}/convert', [PurchaseController::class, 'convertToPo']);

    Route::get('/expenses', [ExpenseController::class, 'index']);
    Route::post('/expenses', [ExpenseController::class, 'store']);
    Route::put('/expenses/{id}', [ExpenseController::class, 'update']);
    Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy']);
    Route::get('/expenses/export-kbd', [ExpenseController::class, 'exportKbd']);

    Route::get('/products/export', [ProductController::class, 'export']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);
    Route::get('/products/{id}/export-ledger', [ProductController::class, 'exportLedger']);

    // Inventori
    Route::get('/inventory/dashboard', [InventoryController::class, 'dashboard']);
    Route::get('/inventory/current-stock', [InventoryController::class, 'getCurrentStock']);
    Route::get('/inventory/stock-in', [InventoryController::class, 'stockInIndex']);
    Route::post('/inventory/stock-in', [InventoryController::class, 'stockIn']);
    Route::get('/inventory/stock-out', [InventoryController::class, 'stockOutIndex']);
    Route::post('/inventory/stock-out', [InventoryController::class, 'stockOut']);
    Route::get('/inventory/report', [InventoryController::class, 'report']);
    Route::get('/inventory/report/export', [InventoryController::class, 'exportReport']);
    Route::post('/inventory/adjust', [InventoryController::class, 'adjustStock']);
    Route::post('/inventory/transfer', [InventoryController::class, 'transferStock']);
    Route::post('/inventory/{id}/approve', [InventoryController::class, 'approveAdjustment']);
    Route::get('/inventory', [InventoryController::class, 'index']);
    Route::put('/inventory/{id}', [InventoryController::class, 'update']);
    Route::delete('/inventory/{id}', [InventoryController::class, 'destroy']);

    // Gudang (Warehouses)
    Route::get('/warehouses', [WarehouseController::class, 'index']);
    Route::post('/warehouses', [WarehouseController::class, 'store']);
    Route::put('/warehouses/{id}', [WarehouseController::class, 'update']);
    Route::delete('/warehouses/{id}', [WarehouseController::class, 'destroy']);
});
