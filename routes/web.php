<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');

    Route::get('/customers', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('customers.index');
    Route::get('/leads', [LeadController::class, 'index'])->middleware('permission:leads.view')->name('leads.index');
    Route::post('/leads', [LeadController::class, 'store'])->middleware('permission:leads.manage_assigned')->name('leads.store');
    Route::put('/leads/{lead}', [LeadController::class, 'update'])->middleware('permission:leads.manage_assigned')->name('leads.update');
    Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])->middleware('permission:leads.manage_assigned')->name('leads.convert');

    Route::get('/products', [ProductController::class, 'index'])->middleware('permission:products.view')->name('products.index');
    Route::middleware('permission:products.manage')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    });

    Route::get('/orders', [OrderController::class, 'index'])->middleware('permission:orders.view')->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->middleware('permission:orders.submit')->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->middleware('permission:orders.submit')->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->middleware('permission:orders.view')->name('orders.show');

    Route::get('/approvals', [ApprovalController::class, 'index'])->middleware('permission:orders.approve')->name('approvals.index');
    Route::post('/approvals/{order}', [ApprovalController::class, 'decide'])->middleware('permission:orders.approve')->name('approvals.decide');
    Route::get('/accounting', [AccountingController::class, 'index'])->middleware('permission:accounting.review')->name('accounting.index');
    Route::put('/accounting/{order}', [AccountingController::class, 'update'])->middleware('permission:accounting.review')->name('accounting.update');

    Route::get('/documents', [DocumentController::class, 'index'])->middleware('permission:documents.view')->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])->middleware('permission:documents.upload')->name('documents.store');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->middleware('permission:documents.view')->name('documents.download');
    Route::put('/documents/{document}/review', [DocumentController::class, 'review'])->middleware('permission:documents.approve')->name('documents.review');

    Route::get('/reports', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('/reports/sales.xlsx', [ReportController::class, 'excel'])->middleware('permission:reports.view')->name('reports.excel');
    Route::get('/reports/sales.pdf', [ReportController::class, 'pdf'])->middleware('permission:reports.view')->name('reports.pdf');
    Route::get('/reports/daily.xlsx', [ReportController::class, 'dailyDownload'])->middleware('permission:reports.view')->name('reports.daily');

    Route::middleware('permission:employees.manage')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::put('/employees/{user}', [EmployeeController::class, 'update'])->name('employees.update');
    });

    Route::middleware('permission:imports.manage')->group(function () {
        Route::get('/imports', [CustomerImportController::class, 'index'])->name('imports.index');
        Route::get('/imports/template.xlsx', [CustomerImportController::class, 'template'])->name('imports.template');
        Route::post('/imports/preview', [CustomerImportController::class, 'preview'])->name('imports.preview');
        Route::post('/imports/confirm', [CustomerImportController::class, 'confirm'])->name('imports.confirm');
        Route::get('/imports/{batch}/rejections.csv', [CustomerImportController::class, 'rejectedRows'])->name('imports.rejections');
    });

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');
    Route::get('/settings', [SettingsController::class, 'index'])->middleware('permission:settings.manage')->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});
