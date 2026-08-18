<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseInvoiceController;
use App\Http\Controllers\Api\SalesInvoiceController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\UnitController;
use Illuminate\Support\Facades\Route;

Route::post('/v1/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('units', UnitController::class);
    Route::apiResource('products', ProductController::class);
    Route::apiResource('customers', CustomerController::class);
    Route::apiResource('suppliers', SupplierController::class);
    Route::apiResource('settings', SettingController::class);

    // Sales Invoices
    Route::apiResource('sales-invoices', SalesInvoiceController::class);
    Route::post('sales-invoices/{sales_invoice}/confirm', [SalesInvoiceController::class, 'confirm']);
    Route::post('sales-invoices/{sales_invoice}/cancel', [SalesInvoiceController::class, 'cancel']);
    Route::post('sales-invoices/{sales_invoice}/returns', [SalesInvoiceController::class, 'returns']);

    // Purchase Invoices
    Route::apiResource('purchase-invoices', PurchaseInvoiceController::class);
    Route::post('purchase-invoices/{purchase_invoice}/confirm', [PurchaseInvoiceController::class, 'confirm']);
    Route::post('purchase-invoices/{purchase_invoice}/cancel', [PurchaseInvoiceController::class, 'cancel']);
    Route::post('purchase-invoices/{purchase_invoice}/returns', [PurchaseInvoiceController::class, 'returns']);

    // Stock
    Route::get('stock/summary', [StockController::class, 'summary']);
    Route::get('stock/movements', [StockController::class, 'movements']);
    Route::get('products/{product}/stock', [StockController::class, 'productStock']);
});
