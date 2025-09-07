<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\AgreementController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\PermissionController;
use Illuminate\Http\Request;

// Route::post('/login', [AuthController::class, 'login']);
Route::post('/login', [AuthController::class, 'login'])->name('login');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/current-user', [AuthController::class, 'getCurrentUser'])->middleware('auth:sanctum');
Route::middleware('auth:sanctum')->get('/test-token', function (Request $request) {
    return $request->user();
});

Route::get('/test-health', fn() => response()->json(['ok' => true]));

Route::middleware(['auth:sanctum', 'throttle:300,1'])->group(function () {
    
    Route::get('/user', [UserManagementController::class, 'show']);
    Route::get('/users', [UserManagementController::class, 'index']);
    Route::post('/users', [UserManagementController::class, 'store']);
    Route::put('/users/{id}', [UserManagementController::class, 'update']);
    Route::delete('/users/{id}', [UserManagementController::class, 'destroy']);

    Route::get('/properties', [PropertyController::class, 'index']);
    Route::post('/properties', [PropertyController::class, 'store']);
    Route::get('/properties/{id}', [PropertyController::class, 'show']);
    Route::put('/properties/{id}', [PropertyController::class, 'update']);
    Route::delete('/properties/{id}', [PropertyController::class, 'destroy']);


     // Units
    Route::get('/units', [UnitController::class, 'index']);
    Route::post('/units', [UnitController::class, 'store']);
    Route::put('/units/{id}', [UnitController::class, 'update']);
    Route::delete('/units/{id}', [UnitController::class, 'destroy']);
    Route::get('/properties/{propertyId}/units', [UnitController::class, 'getByProperty']);

//Tenats
    Route::get('/tenants', [TenantController::class, 'index']);
    Route::post('/tenants', [TenantController::class, 'store']);
    Route::get('/tenants/{id}', [TenantController::class, 'show']);
    Route::put('/tenants/{id}', [TenantController::class, 'update']);
    Route::delete('/tenants/{id}', [TenantController::class, 'destroy']);

    Route::get('/collections', [CollectionController::class, 'index']);
    Route::post('/collections', [CollectionController::class, 'store']);
    Route::put('/collections/{id}', [CollectionController::class, 'update']);
    Route::delete('/collections/{id}', [CollectionController::class, 'destroy']);

      // Taxes
    Route::get('/taxes', [TaxController::class, 'index']);
    Route::post('/taxes', [TaxController::class, 'store']);
    Route::get('/taxes/{id}', [TaxController::class, 'show']);
    Route::put('/taxes/{id}', [TaxController::class, 'update']);
    Route::delete('/taxes/{id}', [TaxController::class, 'destroy']);

     // Agreement Routes
    Route::get('/agreement-templates', [AgreementController::class, 'indexTemplates']);
    Route::post('/agreement-templates', [AgreementController::class, 'storeTemplate']);
    Route::put('/agreement-templates/{id}', [AgreementController::class, 'updateTemplate']);
    Route::delete('/agreement-templates/{id}', [AgreementController::class, 'destroyTemplate']);

    Route::get('/agreements', [AgreementController::class, 'indexAgreements']);
    Route::post('/agreements', [AgreementController::class, 'storeAgreement']);
    Route::get('/agreements/{id}', [AgreementController::class, 'showAgreement']);
    Route::put('/agreements/{id}', [AgreementController::class, 'updateAgreement']);
    Route::delete('/agreements/{id}', [AgreementController::class, 'destroyAgreement']);
    Route::get('/properties/tenant/{tenantId}', [PropertyController::class, 'getPropertiesByTenant']);

    Route::get('/reminders', [ReminderController::class, 'index']);
    Route::post('/reminders/collections/{collectionId}/send', [ReminderController::class, 'sendReminder']);

    Route::get('/permissions', [PermissionController::class, 'getPermissions']);
    Route::post('/permissions/menu', [PermissionController::class, 'updateMenuPermissions']);
    Route::post('/permissions/action', [PermissionController::class, 'updateActionPermissions']);
    Route::post('/permissions/menu/add', [PermissionController::class, 'addMenuPermission']);
    Route::post('/permissions/action/add', [PermissionController::class, 'addActionPermission']);


});
