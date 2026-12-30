<?php

// use Illuminate\Support\Facades\Route;
// use App\Http\Controllers\Api\Mobile\AuthController;
// use App\Http\Controllers\Api\Mobile\InventoryController;
// use App\Http\Controllers\Api\Mobile\ApprovalController;
// use App\Http\Controllers\Api\Mobile\DashboardController;
// use App\Http\Controllers\Api\Mobile\ProductController;
// use App\Http\Controllers\Api\Mobile\ProfileController;
// use App\Http\Controllers\Api\Mobile\RolePermissionController;
// use App\Http\Controllers\Api\Web\AccountController;
// use App\Http\Controllers\Api\Web\ApprovalController as WebApprovalController;
// use App\Http\Controllers\Api\Web\AuditLogController;
// use App\Http\Controllers\Api\Web\AuthController as WebAuthController;
// use App\Http\Controllers\Api\Web\CategoryController;
// use App\Http\Controllers\Api\Web\ContactController;
// use App\Http\Controllers\Api\Web\DashboardController as WebDashboardController;
// use App\Http\Controllers\Api\Web\ExpenseController;
// use App\Http\Controllers\Api\Web\FaqController;
// use App\Http\Controllers\Api\Web\FixedAssetController;
// use App\Http\Controllers\Api\Web\InventoryController as WebInventoryController;
// use App\Http\Controllers\Api\Web\JournalController;
// use App\Http\Controllers\Api\Web\PayrollController;
// use App\Http\Controllers\Api\Web\ProductController as WebProductController;
// use App\Http\Controllers\Api\Web\ProfileController as WebProfileController;
// use App\Http\Controllers\Api\Web\PurchaseController;
// use App\Http\Controllers\Api\Web\ReportController;
// use App\Http\Controllers\Api\Web\SaleController;
// use App\Http\Controllers\Api\Web\SettingController;
// use App\Http\Controllers\Api\Web\WarehouseController;
// use App\Http\Controllers\Api\Mobile\MobileSaleController;
// use App\Http\Controllers\Api\Mobile\MobilePurchaseController;
// use App\Http\Controllers\Api\Web\WorkspaceController;

// // Rute Publik (Otentikasi)
// Route::post('/login', [AuthController::class, 'login']);
// Route::post('/register', [AuthController::class, 'register']);

// // Rute Terlindungi (Wajib Bawa Token Sanctum di Header Authorization: Bearer <token>)
// Route::middleware('auth:sanctum')->group(function () {
//     Route::post('/logout', [AuthController::class, 'logout']);

//     // Modul Inventori
//     Route::get('/inventory', [InventoryController::class, 'index']);
//     Route::get('/inventory/dashboard', [InventoryController::class, 'dashboard']);
//     Route::get('/inventory/current-stock', [InventoryController::class, 'getCurrentStock']);
//     Route::get('/inventory/stock-in', [InventoryController::class, 'stockInIndex']);
//     Route::post('/inventory/stock-in', [InventoryController::class, 'stockIn']);
//     Route::get('/inventory/stock-out', [InventoryController::class, 'stockOutIndex']);
//     Route::post('/inventory/stock-out', [InventoryController::class, 'stockOut']);
//     Route::get('/inventory/report', [InventoryController::class, 'report']);
//     Route::get('/inventory/report/export', [InventoryController::class, 'exportReport']);
//     Route::post('/inventory/adjust', [InventoryController::class, 'adjustStock']);
//     Route::post('/inventory/transfer', [InventoryController::class, 'transferStock']);
//     Route::post('/inventory/{id}/approve', [InventoryController::class, 'approveAdjustment']);

//     Route::get('/inventory/master-data', [InventoryController::class, 'getMasterData']);
//     Route::get('/inventory/history', [InventoryController::class, 'getHistory']);
//     // Route::post('/inventory/adjust', [InventoryController::class, 'adjustStock']);
//     // Route::post('/inventory/transfer', [InventoryController::class, 'transferStock']);

//     // Modul Dashboard Eksekutif
//     Route::get('/dashboard', [DashboardController::class, 'index']);
//     // Modul Pusat Persetujuan Eksekutif
//     Route::get('/approvals', [ApprovalController::class, 'index']);

//     // Aksi Persetujuan (Approve & Reject) Sales & Purchases
//     Route::post('/sales/{id}/approve', [ApprovalController::class, 'approveSale']);
//     Route::post('/sales/{id}/reject', [ApprovalController::class, 'rejectSale']);
//     Route::post('/purchases/{id}/approve', [ApprovalController::class, 'approvePurchase']);
//     Route::post('/purchases/{id}/reject', [ApprovalController::class, 'rejectPurchase']);

//     // Modul Profil
//     Route::get('/profile', [ProfileController::class, 'index']);
//     Route::put('/profile/update', [ProfileController::class, 'update']);

//     // Modul Master Produk & Kartu Stok
//     Route::get('/products', [ProductController::class, 'index']);
//     Route::get('/products/{id}', [ProductController::class, 'show']);
//     Route::post('/products', [ProductController::class, 'store']);
//     Route::put('/products/{id}', [ProductController::class, 'update']);
//     Route::delete('/products/{id}', [ProductController::class, 'destroy']);

//     // Modul Pengaturan Hak Akses (RBAC)
//     Route::get('/settings/roles', [RolePermissionController::class, 'index']);
//     Route::put('/settings/roles', [RolePermissionController::class, 'update']);
// });

// Route::prefix('web')->group(function () {
//     // Public Auth Routes
//     Route::post('/auth/login', [WebAuthController::class, 'login']);
//     Route::post('/auth/register', [WebAuthController::class, 'register']);

//     // Protected Routes (Wajib Bearer Token Sanctum)
//     Route::middleware('auth:sanctum')->group(function () {
//         Route::get('/auth/me', [WebAuthController::class, 'me']);
//         Route::post('/auth/logout', [WebAuthController::class, 'logout']);
//         Route::get('/dashboard', [WebDashboardController::class, 'index']);
//     });
// });

// Route::middleware(['auth:sanctum', 'idempotent'])->prefix('web')->group(function () {
//     Route::get('/approvals', [WebApprovalController::class, 'index']);
//     Route::post('/approvals/{type}/{id}/approve', [WebApprovalController::class, 'approve']);
//     Route::post('/approvals/{type}/{id}/reject', [WebApprovalController::class, 'reject']);

//     // Route::get('/sales', [SaleController::class, 'index']);
//     // Route::post('/sales', [SaleController::class, 'store']);
//     // Route::get('/sales/overview', [SaleController::class, 'overview']);
//     // Route::get('/sales/deliveries', [SaleController::class, 'showDeliveries']);
//     // Route::post('/sales/deliveries', [SaleController::class, 'deliver']); // Buat SJ baru (Partial + Multi-Invoice)
//     // Route::post('/sales/deliveries/{id}/return', [SaleController::class, 'returnDelivery']); // Retur per SJ
//     // Route::get('/sales/invoices', [SaleController::class, 'showInvoices']);
//     // Route::get('/sales/aging', [SaleController::class, 'receivableAging']);
//     // Route::get('/sales/efaktur', [SaleController::class, 'exportEfaktur']);
//     // Route::get('/sales/{id}', [SaleController::class, 'show']);
//     // Route::post('/sales/{id}/deliver', [SaleController::class, 'deliver']);
//     // Route::post('/sales/{id}/invoice', [SaleController::class, 'invoice']);
//     // Route::post('/sales/{id}/approve', [SaleController::class, 'approve']);
//     // Route::post('/sales/{id}/reject', [SaleController::class, 'reject']);
//     // Route::post('/sales/{id}/return', [SaleController::class, 'processReturn']);
//     // Route::post('/sales/{id}/convert', [SaleController::class, 'convertToSo']);

//     Route::get('/sales', [SaleController::class, 'index']);
//     Route::post('/sales', [SaleController::class, 'store']);
//     Route::get('/sales/overview', [SaleController::class, 'overview']);
//     Route::get('/sales/deliveries', [SaleController::class, 'showDeliveries']);
//     Route::post('/sales/deliveries', [SaleController::class, 'deliver']);
//     Route::put('/sales/deliveries/{id}', [SaleController::class, 'updateDelivery']);
//     Route::delete('/sales/deliveries/{id}', [SaleController::class, 'destroyDelivery']);
//     Route::post('/sales/deliveries/{id}/return', [SaleController::class, 'returnDelivery']);
//     Route::get('/sales/invoices', [SaleController::class, 'showInvoices']);
//     Route::put('/sales/payments/{paymentId}', [SaleController::class, 'updatePayment']);
//     Route::delete('/sales/payments/{paymentId}', [SaleController::class, 'destroyPayment']);
//     Route::get('/sales/aging', [SaleController::class, 'receivableAging']);
//     Route::get('/sales/efaktur', [SaleController::class, 'exportEfaktur']);
//     Route::get('/sales/approvals', [SaleController::class, 'pendingApprovals']);
//     Route::get('/sales/{id}', [SaleController::class, 'show']);
//     Route::put('/sales/{id}', [SaleController::class, 'update']);
//     Route::delete('/sales/{id}', [SaleController::class, 'destroy']);
//     Route::post('/sales/{id}/deliver', [SaleController::class, 'deliver']);
//     Route::post('/sales/{id}/invoice', [SaleController::class, 'invoice']);
//     Route::post('/sales/{id}/approve', [SaleController::class, 'approve']);
//     Route::post('/sales/{id}/reject', [SaleController::class, 'reject']);
//     Route::post('/sales/{id}/return', [SaleController::class, 'processReturn']);
//     Route::post('/sales/{id}/convert', [SaleController::class, 'convertToSo']);

//     // Route::get('/purchases', [PurchaseController::class, 'index']);
//     // Route::post('/purchases', [PurchaseController::class, 'store']);
//     // Route::get('/purchases/overview', [PurchaseController::class, 'overview']);
//     // Route::get('/purchases/deliveries', [PurchaseController::class, 'showDeliveries']);
//     // Route::get('/purchases/bills', [PurchaseController::class, 'showBills']);
//     // Route::get('/purchases/aging', [PurchaseController::class, 'payableAging']);
//     // Route::get('/purchases/{id}', [PurchaseController::class, 'show']);
//     // Route::post('/purchases/{id}/receive', [PurchaseController::class, 'receive']);
//     // Route::post('/purchases/{id}/bill', [PurchaseController::class, 'bill']);
//     // Route::post('/purchases/{id}/approve', [PurchaseController::class, 'approve']);
//     // Route::post('/purchases/{id}/reject', [PurchaseController::class, 'reject']);
//     // Route::post('/purchases/{id}/return', [PurchaseController::class, 'processReturn']);
//     // Route::post('/purchases/{id}/convert', [PurchaseController::class, 'convertToPo']);

//     Route::get('/purchases', [PurchaseController::class, 'index']);
//     Route::post('/purchases', [PurchaseController::class, 'store']);
//     Route::get('/purchases/overview', [PurchaseController::class, 'overview']);
//     Route::get('/purchases/deliveries', [PurchaseController::class, 'showDeliveries']);
//     Route::get('/purchases/bills', [PurchaseController::class, 'showBills']);
//     Route::put('/purchases/payments/{paymentId}', [PurchaseController::class, 'updatePayment']);
//     Route::delete('/purchases/payments/{paymentId}', [PurchaseController::class, 'destroyPayment']);
//     Route::get('/purchases/aging', [PurchaseController::class, 'payableAging']);
//     Route::get('/purchases/approvals', [PurchaseController::class, 'pendingApprovals']);
//     Route::get('/purchases/{id}', [PurchaseController::class, 'show']);
//     Route::put('/purchases/{id}', [PurchaseController::class, 'update']);
//     Route::delete('/purchases/{id}', [PurchaseController::class, 'destroy']);
//     Route::post('/purchases/{id}/receive', [PurchaseController::class, 'receive']);
//     Route::put('/purchases/{id}/delivery', [PurchaseController::class, 'updateDelivery']);
//     Route::delete('/purchases/{id}/receive', [PurchaseController::class, 'cancelReceive']);
//     Route::post('/purchases/{id}/bill', [PurchaseController::class, 'bill']);
//     Route::post('/purchases/{id}/approve', [PurchaseController::class, 'approve']);
//     Route::post('/purchases/{id}/reject', [PurchaseController::class, 'reject']);
//     Route::post('/purchases/{id}/return', [PurchaseController::class, 'processReturn']);
//     Route::post('/purchases/{id}/convert', [PurchaseController::class, 'convertToPo']);

//     // Route::get('/expenses', [ExpenseController::class, 'index']);
//     // Route::post('/expenses', [ExpenseController::class, 'store']);
//     // Route::put('/expenses/{id}', [ExpenseController::class, 'update']);
//     // Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy']);
//     // Route::get('/expenses/export-kbd', [ExpenseController::class, 'exportKbd']);

//     // Route::get('/expenses', [ExpenseController::class, 'index']);
//     // Route::post('/expenses', [ExpenseController::class, 'store']);
//     // Route::post('/expenses/{id}/pay', [ExpenseController::class, 'pay']);
//     // Route::put('/expenses/{id}', [ExpenseController::class, 'update']);
//     // Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy']);
//     // Route::get('/expenses/export-kbd', [ExpenseController::class, 'exportKbd']);

//     // Route::get('/expenses', [ExpenseController::class, 'index']);
//     // Route::post('/expenses', [ExpenseController::class, 'store']);
//     // Route::post('/expenses/pay-kbd', [ExpenseController::class, 'payByKbd']);
//     // Route::get('/expenses/export-kbd', [ExpenseController::class, 'exportKbd']);
//     // Route::post('/expenses/{id}/pay', [ExpenseController::class, 'pay']);
//     // Route::put('/expenses/{id}', [ExpenseController::class, 'update']);
//     // Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy']);

//     Route::get('/expenses', [ExpenseController::class, 'index']);
//     Route::post('/expenses', [ExpenseController::class, 'store']);
//     Route::post('/expenses/pay-kbd', [ExpenseController::class, 'payByKbd']);
//     Route::post('/expenses/reimbursement', [ExpenseController::class, 'storeReimbursement']);
//     Route::post('/expenses/upload-proof-kbd', [ExpenseController::class, 'uploadProofByKbd']);
//     Route::get('/expenses/export-kbd', [ExpenseController::class, 'exportKbd']);
//     Route::post('/expenses/{id}/pay', [ExpenseController::class, 'pay']);
//     Route::post('/expenses/{id}/upload-proof', [ExpenseController::class, 'uploadProof']);
//     Route::put('/expenses/{id}', [ExpenseController::class, 'update']);
//     Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy']);

//     Route::get('/products/export', [WebProductController::class, 'export']);
//     Route::get('/products', [WebProductController::class, 'index']);
//     Route::post('/products', [WebProductController::class, 'store']);
//     Route::get('/products/{id}', [WebProductController::class, 'show']);
//     Route::put('/products/{id}', [WebProductController::class, 'update']);
//     Route::delete('/products/{id}', [WebProductController::class, 'destroy']);
//     Route::get('/products/{id}/export-ledger', [WebProductController::class, 'exportLedger']);

//     // Inventori
//     Route::get('/inventory/dashboard', [WebInventoryController::class, 'dashboard']);
//     Route::get('/inventory/current-stock', [WebInventoryController::class, 'getCurrentStock']);
//     Route::get('/inventory/stock-in', [WebInventoryController::class, 'stockInIndex']);
//     Route::post('/inventory/stock-in', [WebInventoryController::class, 'stockIn']);
//     Route::get('/inventory/stock-out', [WebInventoryController::class, 'stockOutIndex']);
//     Route::post('/inventory/stock-out', [WebInventoryController::class, 'stockOut']);
//     Route::get('/inventory/report', [WebInventoryController::class, 'report']);
//     Route::get('/inventory/report/export', [WebInventoryController::class, 'exportReport']);
//     Route::post('/inventory/adjust', [WebInventoryController::class, 'adjustStock']);
//     Route::post('/inventory/transfer', [WebInventoryController::class, 'transferStock']);
//     Route::post('/inventory/{id}/approve', [WebInventoryController::class, 'approveAdjustment']);
//     Route::get('/inventory', [WebInventoryController::class, 'index']);
//     Route::put('/inventory/{id}', [WebInventoryController::class, 'update']);
//     Route::delete('/inventory/{id}', [WebInventoryController::class, 'destroy']);

//     // Gudang (Warehouses)
//     Route::get('/warehouses', [WarehouseController::class, 'index']);
//     Route::post('/warehouses', [WarehouseController::class, 'store']);
//     Route::put('/warehouses/{id}', [WarehouseController::class, 'update']);
//     Route::delete('/warehouses/{id}', [WarehouseController::class, 'destroy']);

//     Route::get('/fixed-assets/export', [FixedAssetController::class, 'export']);
//     Route::get('/fixed-assets', [FixedAssetController::class, 'index']);
//     Route::post('/fixed-assets', [FixedAssetController::class, 'store']);
//     Route::post('/fixed-assets/depreciate-all', [FixedAssetController::class, 'depreciateAll']);
//     Route::post('/fixed-assets/{id}/depreciate', [FixedAssetController::class, 'depreciate']);

//     // Route::get('/journals/export', [JournalController::class, 'export']);
//     // Route::get('/journals/ledger', [JournalController::class, 'ledger']);
//     // Route::get('/journals/reconciliation', [JournalController::class, 'reconciliation']);
//     // Route::post('/journals/reconciliation/save', [JournalController::class, 'saveReconciliation']);
//     // Route::post('/journals/reconciliation/adjust', [JournalController::class, 'reconciliationAdjust']);
//     // Route::get('/journals', [JournalController::class, 'index']);
//     // Route::post('/journals', [JournalController::class, 'store']);
//     // Route::get('/journals/memorial', [JournalController::class, 'memorialIndex']);

//     Route::get('/journals/export', [JournalController::class, 'export']);
//     Route::get('/journals/ledger', [JournalController::class, 'ledger']);
//     Route::get('/journals/reconciliation', [JournalController::class, 'reconciliation']);
//     Route::post('/journals/reconciliation/save', [JournalController::class, 'saveReconciliation']);
//     Route::post('/journals/reconciliation/adjust', [JournalController::class, 'reconciliationAdjust']);
//     Route::get('/journals/memorial', [JournalController::class, 'memorialIndex']);
//     Route::get('/journals', [JournalController::class, 'index']);
//     Route::post('/journals', [JournalController::class, 'store']);
//     Route::put('/journals/{id}', [JournalController::class, 'update'])->whereNumber('id');
//     Route::delete('/journals/{id}', [JournalController::class, 'destroy'])->whereNumber('id');

//     // Route::get('/accounts/export', [AccountController::class, 'export']);
//     // Route::get('/accounts', [AccountController::class, 'index']);
//     // Route::post('/accounts', [AccountController::class, 'store']);
//     // Route::put('/accounts/{code}', [AccountController::class, 'update']);
//     // Route::delete('/accounts/{code}', [AccountController::class, 'destroy']);

//     Route::get('/accounts/export', [AccountController::class, 'export']);
//     Route::get('/accounts', [AccountController::class, 'index']);
//     Route::get('/accounts/{code}/activities', [AccountController::class, 'activities']);
//     Route::post('/accounts', [AccountController::class, 'store']);
//     Route::put('/accounts/{code}', [AccountController::class, 'update']);
//     Route::delete('/accounts/{code}', [AccountController::class, 'destroy']);
//     Route::post('/accounts/{code}/toggle-report-exclude', [AccountController::class, 'toggleReportExclude']);

//     Route::get('/contacts/export', [ContactController::class, 'export']);
//     Route::get('/contacts', [ContactController::class, 'index']);
//     Route::post('/contacts', [ContactController::class, 'store']);
//     Route::put('/contacts/{id}', [ContactController::class, 'update']);
//     Route::delete('/contacts/{id}', [ContactController::class, 'destroy']);

//     Route::get('/payroll', [PayrollController::class, 'index']);
//     Route::post('/payroll/employees', [PayrollController::class, 'storeEmployee']);
//     Route::put('/payroll/employees/{id}', [PayrollController::class, 'updateEmployee']);
//     Route::delete('/payroll/employees/{id}', [PayrollController::class, 'destroyEmployee']);
//     Route::post('/payroll/process', [PayrollController::class, 'processPayroll']);
//     Route::get('/payroll/{id}/slip/{employee_id}', [PayrollController::class, 'printSlip']);

//     Route::get('/reports/export', [ReportController::class, 'export']);
//     Route::get('/reports', [ReportController::class, 'index']);

//     Route::get('/audit-logs', [AuditLogController::class, 'index']);

//     Route::get('/settings', [SettingController::class, 'index']);
//     Route::put('/settings', [SettingController::class, 'update']);
//     Route::get('/settings/roles', [SettingController::class, 'rolePermissions']);
//     Route::put('/settings/roles', [SettingController::class, 'updateRolePermissions']);
//     Route::get('/settings/users', [SettingController::class, 'users']);
//     Route::put('/settings/users/{id}', [SettingController::class, 'updateUser']);
//     Route::delete('/settings/users/{id}', [SettingController::class, 'deleteUser']);

//     Route::get('/faqs', [FaqController::class, 'index']);
//     Route::post('/faqs', [FaqController::class, 'store']);
//     Route::put('/faqs/{id}', [FaqController::class, 'update']);
//     Route::delete('/faqs/{id}', [FaqController::class, 'destroy']);

//     Route::get('/profile', [WebProfileController::class, 'index']);
//     Route::put('/profile', [WebProfileController::class, 'update']);

//     Route::get('/global-notifications', [WebDashboardController::class, 'globalNotifications']);
//     Route::get('/calendar/feed.ics', [WebDashboardController::class, 'calendarFeed']);

//     Route::get('/categories', [CategoryController::class, 'index']);
//     Route::post('/categories', [CategoryController::class, 'store']);
//     Route::put('/categories/{id}', [CategoryController::class, 'update']);
//     Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

//     // Workspace & Arsip Dokumen (Kanban Board ala Trello)
//     Route::get('/workspace/boards', [WorkspaceController::class, 'index']);
//     Route::post('/workspace/boards', [WorkspaceController::class, 'storeBoard']);
//     Route::put('/workspace/boards/{id}', [WorkspaceController::class, 'updateBoard']);
//     Route::delete('/workspace/boards/{id}', [WorkspaceController::class, 'destroyBoard']);

//     Route::post('/workspace/boards/{boardId}/lists', [WorkspaceController::class, 'storeList']);
//     Route::post('/workspace/lists/reorder', [WorkspaceController::class, 'reorderLists']);
//     Route::put('/workspace/lists/{id}', [WorkspaceController::class, 'updateList']);
//     Route::delete('/workspace/lists/{id}', [WorkspaceController::class, 'destroyList']);

//     Route::post('/workspace/lists/{listId}/cards', [WorkspaceController::class, 'storeCard']);
//     Route::put('/workspace/cards/{id}', [WorkspaceController::class, 'updateCard']);
//     Route::post('/workspace/cards/{id}/move', [WorkspaceController::class, 'moveCard']);
//     Route::delete('/workspace/cards/{id}', [WorkspaceController::class, 'destroyCard']);

//     Route::post('/workspace/cards/{cardId}/attachments', [WorkspaceController::class, 'uploadAttachment']);
//     Route::delete('/workspace/attachments/{id}', [WorkspaceController::class, 'destroyAttachment']);

//     Route::post('/workspace/cards/{cardId}/checklists', [WorkspaceController::class, 'storeChecklist']);
//     Route::put('/workspace/checklists/{id}', [WorkspaceController::class, 'updateChecklist']);
//     Route::delete('/workspace/checklists/{id}', [WorkspaceController::class, 'destroyChecklist']);

//     Route::post('/workspace/cards/{cardId}/comments', [WorkspaceController::class, 'storeComment']);
//     Route::delete('/workspace/comments/{id}', [WorkspaceController::class, 'destroyComment']);

//     Route::post('/workspace/boards/{boardId}/presence', [WorkspaceController::class, 'heartbeat']);
//     Route::get('/workspace/boards/{boardId}/activities', [WorkspaceController::class, 'activities']);
//     // Route::post('/workspace/cards/{cardId}/links', [WorkspaceController::class, 'storeLink']);

//     // Workspace Presence (Online Users) & Activity Log
//     // Route::post('/workspace/boards/{boardId}/presence', [WorkspaceController::class, 'heartbeat']);
//     Route::post('/workspace/boards/{boardId}/leave', [WorkspaceController::class, 'leavePresence']);
//     // Route::get('/workspace/boards/{boardId}/activities', [WorkspaceController::class, 'activities']);

//     // Lampiran Link / URL pada Kartu
//     Route::post('/workspace/cards/{cardId}/links', [WorkspaceController::class, 'storeLinkAttachment']);

//     // List Actions (Copy, Move, Move All Cards, Sort, Pin, Watch, Automation, Archive & Restore)
//     Route::post('/workspace/lists/{id}/copy', [WorkspaceController::class, 'copyList']);
//     Route::post('/workspace/lists/{id}/move', [WorkspaceController::class, 'moveList']);
//     Route::post('/workspace/lists/{id}/move-all-cards', [WorkspaceController::class, 'moveAllCards']);
//     Route::post('/workspace/lists/{id}/sort', [WorkspaceController::class, 'sortListCards']);
//     Route::post('/workspace/lists/{id}/pin', [WorkspaceController::class, 'togglePinList']);
//     Route::post('/workspace/lists/{id}/watch', [WorkspaceController::class, 'toggleWatchList']);
//     Route::post('/workspace/lists/{id}/automation', [WorkspaceController::class, 'saveListAutomation']);
//     Route::post('/workspace/lists/{id}/archive', [WorkspaceController::class, 'archiveList']);
//     Route::post('/workspace/lists/{id}/restore', [WorkspaceController::class, 'restoreList']);
//     Route::post('/workspace/lists/{id}/archive-all-cards', [WorkspaceController::class, 'archiveAllCards']);
//     Route::post('/workspace/cards/{id}/restore', [WorkspaceController::class, 'restoreCard']);
// });

// Route::middleware('auth:sanctum')->prefix('mobile')->group(function () {
//     // Route statis WAJIB di atas route parameter {id}
//     Route::get('/sales', [MobileSaleController::class, 'index']);
//     Route::post('/sales', [MobileSaleController::class, 'store']);
//     Route::get('/sales/overview', [MobileSaleController::class, 'overview']);
//     Route::get('/sales/invoices', [MobileSaleController::class, 'showInvoices']);
//     Route::get('/sales/deliveries', [MobileSaleController::class, 'showDeliveries']);
//     Route::post('/sales/deliveries', [MobileSaleController::class, 'deliver']);
//     Route::post('/sales/deliveries/{id}/return', [MobileSaleController::class, 'returnDelivery']);
//     Route::get('/sales/aging', [MobileSaleController::class, 'receivableAging']);

//     // Route berparameter {id}
//     Route::get('/sales/{id}', [MobileSaleController::class, 'show']);
//     Route::post('/sales/{id}/convert', [MobileSaleController::class, 'convertToSo']);
//     Route::post('/sales/{id}/approve', [MobileSaleController::class, 'approve']);
//     Route::post('/sales/{id}/reject', [MobileSaleController::class, 'reject']);
//     Route::post('/sales/{id}/invoice', [MobileSaleController::class, 'invoice']);
//     Route::post('/sales/{id}/return', [MobileSaleController::class, 'processReturn']);
// });

// Route::middleware('auth:sanctum')->prefix('mobile')->group(function () {
//     // Route statis WAJIB ditempatkan di atas route berparameter {id}
//     Route::get('/purchases', [MobilePurchaseController::class, 'index']);
//     Route::post('/purchases', [MobilePurchaseController::class, 'store']);
//     Route::get('/purchases/overview', [MobilePurchaseController::class, 'overview']);
//     Route::get('/purchases/deliveries', [MobilePurchaseController::class, 'showDeliveries']);
//     Route::get('/purchases/bills', [MobilePurchaseController::class, 'showBills']);
//     Route::get('/purchases/aging', [MobilePurchaseController::class, 'payableAging']);

//     // Route berparameter {id}
//     Route::get('/purchases/{id}', [MobilePurchaseController::class, 'show']);
//     Route::post('/purchases/{id}/convert', [MobilePurchaseController::class, 'convertToPo']);
//     Route::post('/purchases/{id}/approve', [MobilePurchaseController::class, 'approve']);
//     Route::post('/purchases/{id}/reject', [MobilePurchaseController::class, 'reject']);
//     Route::post('/purchases/{id}/receive', [MobilePurchaseController::class, 'receive']);
//     Route::post('/purchases/{id}/bill', [MobilePurchaseController::class, 'bill']);
//     Route::post('/purchases/{id}/return', [MobilePurchaseController::class, 'processReturn']);
// });

use App\Http\Controllers\Api\Mobile\ApprovalController;
use App\Http\Controllers\Api\Mobile\AuthController;
use App\Http\Controllers\Api\Mobile\DashboardController;
use App\Http\Controllers\Api\Mobile\InventoryController;
use App\Http\Controllers\Api\Mobile\MobilePurchaseController;
use App\Http\Controllers\Api\Mobile\MobileSaleController;
use App\Http\Controllers\Api\Mobile\ProductController;
use App\Http\Controllers\Api\Mobile\ProfileController;
use App\Http\Controllers\Api\Mobile\RolePermissionController;
use App\Http\Controllers\Api\Web\AccountController;
use App\Http\Controllers\Api\Web\ApprovalController as WebApprovalController;
use App\Http\Controllers\Api\Web\AuditLogController;
use App\Http\Controllers\Api\Web\AuthController as WebAuthController;
use App\Http\Controllers\Api\Web\CategoryController;
use App\Http\Controllers\Api\Web\ContactController;
use App\Http\Controllers\Api\Web\DashboardController as WebDashboardController;
use App\Http\Controllers\Api\Web\ExpenseController;
use App\Http\Controllers\Api\Web\FaqController;
use App\Http\Controllers\Api\Web\FixedAssetController;
use App\Http\Controllers\Api\Web\InventoryController as WebInventoryController;
use App\Http\Controllers\Api\Web\JournalController;
use App\Http\Controllers\Api\Web\PayrollController;
use App\Http\Controllers\Api\Web\ProductController as WebProductController;
use App\Http\Controllers\Api\Web\ProfileController as WebProfileController;
use App\Http\Controllers\Api\Web\PurchaseController;
use App\Http\Controllers\Api\Web\ReportController;
use App\Http\Controllers\Api\Web\SaleController;
use App\Http\Controllers\Api\Web\SettingController;
use App\Http\Controllers\Api\Web\WarehouseController;
use App\Http\Controllers\Api\Web\WorkspaceController;
use Illuminate\Support\Facades\Route;

// ==================== MOBILE ROOT (LEGACY / CORE) ====================

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Modul Inventori
    Route::get('/inventory', [InventoryController::class, 'index']);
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
    Route::get('/inventory/master-data', [InventoryController::class, 'getMasterData']);
    Route::get('/inventory/history', [InventoryController::class, 'getHistory']);

    // Modul Dashboard & Pusat Persetujuan Eksekutif
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/approvals', [ApprovalController::class, 'index']);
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

// ==================== WEB API (PUBLIC & NON-IDEMPOTENT) ====================

Route::prefix('web')->group(function () {
    Route::post('/auth/login', [WebAuthController::class, 'login']);
    Route::post('/auth/register', [WebAuthController::class, 'register']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [WebAuthController::class, 'me']);
        Route::post('/auth/logout', [WebAuthController::class, 'logout']);
        Route::get('/dashboard', [WebDashboardController::class, 'index']);

        // Presence heartbeat / leave dipisah agar tidak memenuhi tabel idempotency_keys
        Route::post('/workspace/boards/{boardId}/presence', [WorkspaceController::class, 'heartbeat']);
        Route::post('/workspace/boards/{boardId}/leave', [WorkspaceController::class, 'leavePresence']);
    });
});

// ==================== WEB API (PROTECTED + IDEMPOTENT) ====================

Route::middleware(['auth:sanctum', 'idempotent'])->prefix('web')->group(function () {
    // Persetujuan
    Route::get('/approvals', [WebApprovalController::class, 'index']);
    Route::post('/approvals/{type}/{id}/approve', [WebApprovalController::class, 'approve']);
    Route::post('/approvals/{type}/{id}/reject', [WebApprovalController::class, 'reject']);

    // Penjualan (Sales)
    Route::get('/sales', [SaleController::class, 'index']);
    Route::post('/sales', [SaleController::class, 'store']);
    Route::get('/sales/overview', [SaleController::class, 'overview']);
    Route::get('/sales/deliveries', [SaleController::class, 'showDeliveries']);
    Route::post('/sales/deliveries', [SaleController::class, 'deliver']);
    Route::put('/sales/deliveries/{id}', [SaleController::class, 'updateDelivery']);
    Route::delete('/sales/deliveries/{id}', [SaleController::class, 'destroyDelivery']);
    Route::post('/sales/deliveries/{id}/return', [SaleController::class, 'returnDelivery']);
    Route::get('/sales/invoices', [SaleController::class, 'showInvoices']);
    Route::put('/sales/payments/{paymentId}', [SaleController::class, 'updatePayment']);
    Route::delete('/sales/payments/{paymentId}', [SaleController::class, 'destroyPayment']);
    Route::get('/sales/aging', [SaleController::class, 'receivableAging']);
    Route::get('/sales/efaktur', [SaleController::class, 'exportEfaktur']);
    Route::get('/sales/approvals', [SaleController::class, 'pendingApprovals']);
    Route::get('/sales/{id}', [SaleController::class, 'show']);
    Route::put('/sales/{id}', [SaleController::class, 'update']);
    Route::delete('/sales/{id}', [SaleController::class, 'destroy']);
    Route::post('/sales/{id}/deliver', [SaleController::class, 'deliverSingleLegacy']);
    Route::post('/sales/{id}/invoice', [SaleController::class, 'invoice']);
    Route::post('/sales/{id}/approve', [SaleController::class, 'approve']);
    Route::post('/sales/{id}/reject', [SaleController::class, 'reject']);
    Route::post('/sales/{id}/return', [SaleController::class, 'processReturn']);
    Route::post('/sales/{id}/convert', [SaleController::class, 'convertToSo']);

    // Pembelian (Purchases)
    Route::get('/purchases', [PurchaseController::class, 'index']);
    Route::post('/purchases', [PurchaseController::class, 'store']);
    Route::get('/purchases/overview', [PurchaseController::class, 'overview']);
    Route::get('/purchases/deliveries', [PurchaseController::class, 'showDeliveries']);
    Route::get('/purchases/bills', [PurchaseController::class, 'showBills']);
    Route::put('/purchases/payments/{paymentId}', [PurchaseController::class, 'updatePayment']);
    Route::delete('/purchases/payments/{paymentId}', [PurchaseController::class, 'destroyPayment']);
    Route::get('/purchases/aging', [PurchaseController::class, 'payableAging']);
    Route::get('/purchases/approvals', [PurchaseController::class, 'pendingApprovals']);
    Route::get('/purchases/{id}', [PurchaseController::class, 'show']);
    Route::put('/purchases/{id}', [PurchaseController::class, 'update']);
    Route::delete('/purchases/{id}', [PurchaseController::class, 'destroy']);
    Route::post('/purchases/{id}/receive', [PurchaseController::class, 'receive']);
    Route::put('/purchases/{id}/delivery', [PurchaseController::class, 'updateDelivery']);
    Route::delete('/purchases/{id}/receive', [PurchaseController::class, 'cancelReceive']);
    Route::post('/purchases/{id}/bill', [PurchaseController::class, 'bill']);
    Route::post('/purchases/{id}/approve', [PurchaseController::class, 'approve']);
    Route::post('/purchases/{id}/reject', [PurchaseController::class, 'reject']);
    Route::post('/purchases/{id}/return', [PurchaseController::class, 'processReturn']);
    Route::post('/purchases/{id}/convert', [PurchaseController::class, 'convertToPo']);

    // Biaya & Pengeluaran (Expenses / KBD)
    Route::get('/expenses', [ExpenseController::class, 'index']);
    Route::post('/expenses', [ExpenseController::class, 'store']);
    Route::post('/expenses/pay-kbd', [ExpenseController::class, 'payByKbd']);
    Route::post('/expenses/reimbursement', [ExpenseController::class, 'storeReimbursement']);
    Route::post('/expenses/upload-proof-kbd', [ExpenseController::class, 'uploadProofByKbd']);
    Route::get('/expenses/export-kbd', [ExpenseController::class, 'exportKbd']);
    Route::post('/expenses/{id}/pay', [ExpenseController::class, 'pay']);
    Route::post('/expenses/{id}/upload-proof', [ExpenseController::class, 'uploadProof']);
    Route::put('/expenses/{id}', [ExpenseController::class, 'update']);
    Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy']);

    // Produk
    Route::get('/products/export', [WebProductController::class, 'export']);
    Route::get('/products', [WebProductController::class, 'index']);
    Route::post('/products', [WebProductController::class, 'store']);
    Route::get('/products/{id}', [WebProductController::class, 'show']);
    Route::put('/products/{id}', [WebProductController::class, 'update']);
    Route::delete('/products/{id}', [WebProductController::class, 'destroy']);
    Route::get('/products/{id}/export-ledger', [WebProductController::class, 'exportLedger']);

    // Inventori
    Route::get('/inventory/dashboard', [WebInventoryController::class, 'dashboard']);
    Route::get('/inventory/current-stock', [WebInventoryController::class, 'getCurrentStock']);
    Route::get('/inventory/stock-in', [WebInventoryController::class, 'stockInIndex']);
    Route::post('/inventory/stock-in', [WebInventoryController::class, 'stockIn']);
    Route::get('/inventory/stock-out', [WebInventoryController::class, 'stockOutIndex']);
    Route::post('/inventory/stock-out', [WebInventoryController::class, 'stockOut']);
    Route::get('/inventory/report', [WebInventoryController::class, 'report']);
    Route::get('/inventory/report/export', [WebInventoryController::class, 'exportReport']);
    Route::post('/inventory/adjust', [WebInventoryController::class, 'adjustStock']);
    Route::post('/inventory/transfer', [WebInventoryController::class, 'transferStock']);
    Route::post('/inventory/{id}/approve', [WebInventoryController::class, 'approveAdjustment']);
    Route::get('/inventory', [WebInventoryController::class, 'index']);
    Route::put('/inventory/{id}', [WebInventoryController::class, 'update']);
    Route::delete('/inventory/{id}', [WebInventoryController::class, 'destroy']);

    // Gudang (Warehouses)
    Route::get('/warehouses', [WarehouseController::class, 'index']);
    Route::post('/warehouses', [WarehouseController::class, 'store']);
    Route::put('/warehouses/{id}', [WarehouseController::class, 'update']);
    Route::delete('/warehouses/{id}', [WarehouseController::class, 'destroy']);

    // Aset Tetap (Fixed Assets)
    Route::get('/fixed-assets/export', [FixedAssetController::class, 'export']);
    Route::get('/fixed-assets', [FixedAssetController::class, 'index']);
    Route::post('/fixed-assets', [FixedAssetController::class, 'store']);
    Route::post('/fixed-assets/depreciate-all', [FixedAssetController::class, 'depreciateAll']);
    Route::post('/fixed-assets/{id}/depreciate', [FixedAssetController::class, 'depreciate']);

    // Kas, Bank & Jurnal
    Route::get('/journals/export', [JournalController::class, 'export']);
    Route::get('/journals/ledger', [JournalController::class, 'ledger']);
    Route::get('/journals/reconciliation', [JournalController::class, 'reconciliation']);
    Route::post('/journals/reconciliation/save', [JournalController::class, 'saveReconciliation']);
    Route::post('/journals/reconciliation/adjust', [JournalController::class, 'reconciliationAdjust']);
    Route::get('/journals/memorial', [JournalController::class, 'memorialIndex']);
    Route::get('/journals', [JournalController::class, 'index']);
    Route::post('/journals', [JournalController::class, 'store']);
    Route::put('/journals/{id}', [JournalController::class, 'update'])->whereNumber('id');
    Route::delete('/journals/{id}', [JournalController::class, 'destroy'])->whereNumber('id');

    // Chart of Accounts (CoA)
    Route::get('/accounts/export', [AccountController::class, 'export']);
    Route::get('/accounts', [AccountController::class, 'index']);
    Route::get('/accounts/{code}/activities', [AccountController::class, 'activities']);
    Route::post('/accounts', [AccountController::class, 'store']);
    Route::put('/accounts/{code}', [AccountController::class, 'update']);
    Route::delete('/accounts/{code}', [AccountController::class, 'destroy']);
    Route::post('/accounts/{code}/toggle-report-exclude', [AccountController::class, 'toggleReportExclude']);

    // Kontak (Customer & Supplier)
    Route::get('/contacts/export', [ContactController::class, 'export']);
    Route::get('/contacts', [ContactController::class, 'index']);
    Route::post('/contacts', [ContactController::class, 'store']);
    Route::put('/contacts/{id}', [ContactController::class, 'update']);
    Route::delete('/contacts/{id}', [ContactController::class, 'destroy']);

    // Penggajian (Payroll)
    Route::get('/payroll', [PayrollController::class, 'index']);
    Route::post('/payroll/employees', [PayrollController::class, 'storeEmployee']);
    Route::put('/payroll/employees/{id}', [PayrollController::class, 'updateEmployee']);
    Route::delete('/payroll/employees/{id}', [PayrollController::class, 'destroyEmployee']);
    Route::post('/payroll/process', [PayrollController::class, 'processPayroll']);
    Route::get('/payroll/{id}/slip/{employee_id}', [PayrollController::class, 'printSlip']);

    // Laporan Keuangan & Audit Log
    Route::get('/reports/export', [ReportController::class, 'export']);
    Route::get('/reports', [ReportController::class, 'index']);
    Route::get('/audit-logs', [AuditLogController::class, 'index']);

    // Pengaturan, FAQ, Profil & Kategori
    Route::get('/settings', [SettingController::class, 'index']);
    Route::put('/settings', [SettingController::class, 'update']);
    Route::get('/settings/roles', [SettingController::class, 'rolePermissions']);
    Route::put('/settings/roles', [SettingController::class, 'updateRolePermissions']);
    Route::get('/settings/users', [SettingController::class, 'users']);
    Route::put('/settings/users/{id}', [SettingController::class, 'updateUser']);
    Route::delete('/settings/users/{id}', [SettingController::class, 'deleteUser']);

    Route::get('/faqs', [FaqController::class, 'index']);
    Route::post('/faqs', [FaqController::class, 'store']);
    Route::put('/faqs/{id}', [FaqController::class, 'update']);
    Route::delete('/faqs/{id}', [FaqController::class, 'destroy']);

    Route::get('/profile', [WebProfileController::class, 'index']);
    Route::put('/profile', [WebProfileController::class, 'update']);

    Route::get('/global-notifications', [WebDashboardController::class, 'globalNotifications']);
    Route::get('/calendar/feed.ics', [WebDashboardController::class, 'calendarFeed']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    // Workspace & Arsip Dokumen (Kanban Board)
    Route::get('/workspace/boards', [WorkspaceController::class, 'index']);
    Route::post('/workspace/boards', [WorkspaceController::class, 'storeBoard']);
    Route::put('/workspace/boards/{id}', [WorkspaceController::class, 'updateBoard']);
    Route::delete('/workspace/boards/{id}', [WorkspaceController::class, 'destroyBoard']);
    Route::get('/workspace/boards/{boardId}/activities', [WorkspaceController::class, 'activities']);

    Route::post('/workspace/boards/{boardId}/lists', [WorkspaceController::class, 'storeList']);
    Route::post('/workspace/lists/reorder', [WorkspaceController::class, 'reorderLists']);
    Route::put('/workspace/lists/{id}', [WorkspaceController::class, 'updateList']);
    Route::delete('/workspace/lists/{id}', [WorkspaceController::class, 'destroyList']);
    Route::post('/workspace/lists/{id}/copy', [WorkspaceController::class, 'copyList']);
    Route::post('/workspace/lists/{id}/move', [WorkspaceController::class, 'moveList']);
    Route::post('/workspace/lists/{id}/move-all-cards', [WorkspaceController::class, 'moveAllCards']);
    Route::post('/workspace/lists/{id}/sort', [WorkspaceController::class, 'sortListCards']);
    Route::post('/workspace/lists/{id}/pin', [WorkspaceController::class, 'togglePinList']);
    Route::post('/workspace/lists/{id}/watch', [WorkspaceController::class, 'toggleWatchList']);
    Route::post('/workspace/lists/{id}/automation', [WorkspaceController::class, 'saveListAutomation']);
    Route::post('/workspace/lists/{id}/archive', [WorkspaceController::class, 'archiveList']);
    Route::post('/workspace/lists/{id}/restore', [WorkspaceController::class, 'restoreList']);
    Route::post('/workspace/lists/{id}/archive-all-cards', [WorkspaceController::class, 'archiveAllCards']);

    Route::post('/workspace/lists/{listId}/cards', [WorkspaceController::class, 'storeCard']);
    Route::put('/workspace/cards/{id}', [WorkspaceController::class, 'updateCard']);
    Route::post('/workspace/cards/{id}/move', [WorkspaceController::class, 'moveCard']);
    Route::post('/workspace/cards/{id}/restore', [WorkspaceController::class, 'restoreCard']);
    Route::delete('/workspace/cards/{id}', [WorkspaceController::class, 'destroyCard']);

    Route::post('/workspace/cards/{cardId}/attachments', [WorkspaceController::class, 'uploadAttachment']);
    Route::post('/workspace/cards/{cardId}/links', [WorkspaceController::class, 'storeLinkAttachment']);
    Route::delete('/workspace/attachments/{id}', [WorkspaceController::class, 'destroyAttachment']);

    Route::post('/workspace/cards/{cardId}/checklists', [WorkspaceController::class, 'storeChecklist']);
    Route::put('/workspace/checklists/{id}', [WorkspaceController::class, 'updateChecklist']);
    Route::delete('/workspace/checklists/{id}', [WorkspaceController::class, 'destroyChecklist']);

    Route::post('/workspace/cards/{cardId}/comments', [WorkspaceController::class, 'storeComment']);
    Route::delete('/workspace/comments/{id}', [WorkspaceController::class, 'destroyComment']);
});

// ==================== MOBILE API (SALES & PURCHASES) ====================

Route::middleware('auth:sanctum')->prefix('mobile')->group(function () {
    // Sales (route statis di atas parameter {id})
    Route::get('/sales', [MobileSaleController::class, 'index']);
    Route::post('/sales', [MobileSaleController::class, 'store']);
    Route::get('/sales/overview', [MobileSaleController::class, 'overview']);
    Route::get('/sales/invoices', [MobileSaleController::class, 'showInvoices']);
    Route::get('/sales/deliveries', [MobileSaleController::class, 'showDeliveries']);
    Route::post('/sales/deliveries', [MobileSaleController::class, 'deliver']);
    Route::post('/sales/deliveries/{id}/return', [MobileSaleController::class, 'returnDelivery']);
    Route::get('/sales/aging', [MobileSaleController::class, 'receivableAging']);
    Route::get('/sales/{id}', [MobileSaleController::class, 'show']);
    Route::post('/sales/{id}/convert', [MobileSaleController::class, 'convertToSo']);
    Route::post('/sales/{id}/approve', [MobileSaleController::class, 'approve']);
    Route::post('/sales/{id}/reject', [MobileSaleController::class, 'reject']);
    Route::post('/sales/{id}/invoice', [MobileSaleController::class, 'invoice']);
    Route::post('/sales/{id}/return', [MobileSaleController::class, 'processReturn']);

    // Purchases (route statis di atas parameter {id})
    Route::get('/purchases', [MobilePurchaseController::class, 'index']);
    Route::post('/purchases', [MobilePurchaseController::class, 'store']);
    Route::get('/purchases/overview', [MobilePurchaseController::class, 'overview']);
    Route::get('/purchases/deliveries', [MobilePurchaseController::class, 'showDeliveries']);
    Route::get('/purchases/bills', [MobilePurchaseController::class, 'showBills']);
    Route::get('/purchases/aging', [MobilePurchaseController::class, 'payableAging']);
    Route::get('/purchases/{id}', [MobilePurchaseController::class, 'show']);
    Route::post('/purchases/{id}/convert', [MobilePurchaseController::class, 'convertToPo']);
    Route::post('/purchases/{id}/approve', [MobilePurchaseController::class, 'approve']);
    Route::post('/purchases/{id}/reject', [MobilePurchaseController::class, 'reject']);
    Route::post('/purchases/{id}/receive', [MobilePurchaseController::class, 'receive']);
    Route::post('/purchases/{id}/bill', [MobilePurchaseController::class, 'bill']);
    Route::post('/purchases/{id}/return', [MobilePurchaseController::class, 'processReturn']);
});