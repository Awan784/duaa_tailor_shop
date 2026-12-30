<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockCategoryController;
use App\Http\Controllers\StockUnitController;
use App\Http\Controllers\StockSubCategoryController;
use App\Http\Controllers\AssetsController;
use App\Http\Controllers\BusinessExpenseController;
use App\Http\Controllers\CashController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\AirwayController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Controllers\UserLedgerReportController;
use App\Http\Controllers\ProfitLossReportController;

Route::get('/', function () {
    return redirect('/login');
});
Auth::routes();

Route::group(['middleware' => 'auth'], function () {
    Route::get('logout', [LoginController::class, 'logout']);

    // Mobile work app for Cutter / Stitcher / Checker
    Route::middleware('worker')->prefix('work')->name('work.')->group(function () {
        Route::get('/', [WorkOrderController::class, 'index'])->name('index');
        Route::get('/history', [WorkOrderController::class, 'history'])->name('history');
        Route::get('/{id}', [WorkOrderController::class, 'show'])->name('show');
        Route::post('/{id}/sizes', [WorkOrderController::class, 'saveSizes'])->name('saveSizes');
        Route::post('/{id}/complete', [WorkOrderController::class, 'complete'])->name('complete');
        Route::post('/{id}/return-to-cutter', [WorkOrderController::class, 'returnToCutter'])->name('returnToCutter');
        Route::post('/{id}/return-to-admin', [WorkOrderController::class, 'returnToAdmin'])->name('returnToAdmin');
    });

    // Admin / staff panels (workers redirected)
    Route::middleware('not.worker')->group(function () {
        Route::get('/dashboard', [HomeController::class, 'dashboard'])->name('dashboard');
        Route::get('/edit-profile', [HomeController::class, 'changePassword'])->name('password.change');
        Route::post('/edit-profile', [HomeController::class, 'changePasswordPost'])->name('password.change.post');
        Route::resource('stocks', StockController::class);
        Route::post('stocks/{id}/refill', [StockController::class, 'refill'])->name('stocks.refill');
        Route::get('stocks/{id}/refill-history', [StockController::class, 'refillHistory'])->name('stocks.refillHistory');
        Route::get('/expense', [StockController::class, 'expense'])->name('expense');
        Route::get('/expense/create', [StockController::class, 'expenseCreate'])->name('expense.create');
        Route::resource('customers', CustomerController::class);
        Route::post('/customers/save', [CustomerController::class, 'save'])->name('customer.add');
        Route::get('customer/ledger/{id}', [CustomerController::class, 'GetLedger'])->name('customer.ledger');
        Route::post('customer/ledger/store/{id}', [CustomerController::class, 'LedgerAdd'])->name('customer.ledger.store');
        Route::resource('sales', SaleController::class);
        Route::get('sales/get/{id}', [SaleController::class, 'Get'])->name('sale.get');
        Route::get('sales/print/{id}', [SaleController::class, 'print'])->name('sales.print');
        Route::get('sales/agreement/{id}', [SaleController::class, 'agreement'])->name('sales.agreement');
        Route::get('sales/sizes/{id}', [SaleController::class, 'sizes'])->name('sales.sizes');
        Route::post('sales/status/change', [SaleController::class, 'SaleStatusChange'])->name('sale.status.change');
        Route::post('sales/{id}/convert-price', [SaleController::class, 'convertPrice'])->name('sales.convertPrice');
        Route::get('/sales/upload-images/{id}', [SaleController::class, 'uploadImages'])->name('sales.uploadImages');
        Route::post('/sales/upload-images/store', [SaleController::class, 'storeUploadedImages'])->name('sales.storeUploadedImages');
        Route::get('/sales/preview-stock-images/{id}', [SaleController::class, 'previewStockImages'])->name('sales.previewStockImages');
        Route::post('/sales/{id}/assign-cutter', [SaleController::class, 'assignCutter'])->name('sales.assignCutter');
        Route::post('/sales/{id}/assign-worker', [SaleController::class, 'assignWorker'])->name('sales.assignWorker');
        Route::post('/sales/{id}/return-work', [SaleController::class, 'returnWork'])->name('sales.returnWork');
        Route::get('/sales/{id}/work-timeline', [SaleController::class, 'workTimeline'])->name('sales.workTimeline');

        Route::resource('stock_category', StockCategoryController::class);
        Route::resource('stock_sub_category', StockSubCategoryController::class);
        Route::resource('stock_unit', StockUnitController::class);
        Route::resource('warehouses', WarehouseController::class)->except(['show']);
        Route::get('/get-subcategories/{categoryId}', [StockController::class, 'getSubCategories']);
        Route::get('/get-products/{categoryId}/{subCategoryId}', [StockController::class, 'getProducts']);
        Route::get('report/stock', [StockController::class, 'Report'])->name('report.stock');
        Route::get('report/stock/print', [StockController::class, 'ReportPrint'])->name('report.stock.print');
        Route::get('report/user-ledger', [UserLedgerReportController::class, 'index'])->name('report.user-ledger');
        Route::get('report/user-ledger/print', [UserLedgerReportController::class, 'print'])->name('report.user-ledger.print');
        Route::post('report/user-ledger/{id}/pay', [UserLedgerReportController::class, 'pay'])->name('report.user-ledger.pay');
        Route::get('report/profit-loss', [ProfitLossReportController::class, 'index'])->name('report.profit-loss');
        Route::get('report/profit-loss/print', [ProfitLossReportController::class, 'print'])->name('report.profit-loss.print');

        Route::get('assets', [AssetsController::class, 'index'])->name('assets.index');
        Route::get('assets/create', [AssetsController::class, 'create'])->name('assets.create');
        Route::post('assets/store', [AssetsController::class, 'store'])->name('assets.store');
        Route::delete('assets/{id}', [AssetsController::class, 'destroy'])->name('assets.destroy');
        Route::get('assets/used/create', [AssetsController::class, 'createUsedAssets'])->name('assets.used.create');
        Route::post('assets/used/store', [AssetsController::class, 'storeUsedAssets'])->name('assets.used.store');
        Route::get('report/assets', [AssetsController::class, 'reportUsedAssets'])->name('report.assets');
        Route::get('report/assets/print', [AssetsController::class, 'ReportPrint'])->name('report.assets.print');

        Route::resource('business-expenses', BusinessExpenseController::class)->except(['show']);
        Route::get('report/business-expense', [BusinessExpenseController::class, 'report'])->name('report.business.expense');
        Route::get('report/business-expense/print', [BusinessExpenseController::class, 'reportPrint'])->name('report.business.expense.print');
        Route::get('report/shipment', [ShipmentController::class, 'report'])->name('report.shipment');
        Route::get('report/shipment/print', [ShipmentController::class, 'reportPrint'])->name('report.shipment.print');

        Route::get('cash', [CashController::class, 'index'])->name('cash.index');
        Route::get('cash/create', [CashController::class, 'create'])->name('cash.create');
        Route::post('cash', [CashController::class, 'store'])->name('cash.store');
        Route::get('cash/{id}/edit', [CashController::class, 'edit'])->name('cash.edit');
        Route::put('cash/{id}', [CashController::class, 'update'])->name('cash.update');
        Route::delete('cash/{id}', [CashController::class, 'destroy'])->name('cash.destroy');

        Route::get('shipments/customer-invoices/{customer}', [ShipmentController::class, 'customerInvoices'])->name('shipments.customerInvoices');
        Route::resource('shipments', ShipmentController::class)->except(['show']);
        Route::resource('airways', AirwayController::class)->except(['show']);

        Route::resource('user', UserController::class);
    });
});
