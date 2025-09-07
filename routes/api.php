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
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Mail;

Route::get('/test-mail', function () {
    try {
        Mail::raw('This is a test email.', function ($message) {
            $message->to('jishachacko@gmail.com')
                    ->subject('Test Mail');
        });
        return 'Mail sent successfully';
    } catch (\Exception $e) {
        return 'Failed: ' . $e->getMessage();
    }
});

Route::post('/login', [AuthController::class, 'login']);
  Route::post('/register', [UserManagementController::class, 'register']);
Route::post('/password/email', [UserManagementController::class, 'sendPasswordResetLink']);
Route::post('/password/reset', [UserManagementController::class, 'resetPassword'])->name('password.reset');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');


Route::middleware('auth:sanctum')->group(function () {
    // Existing routes
    Route::get('/user', [UserManagementController::class, 'show']);
    Route::get('/users', [UserManagementController::class, 'index']);
    Route::post('/users', [UserManagementController::class, 'store']);
    Route::put('/users/{id}', [UserManagementController::class, 'update']);
    Route::delete('/users/{id}', [UserManagementController::class, 'destroy']);
    Route::post('/change-password', [UserManagementController::class, 'changePassword']);
   

    Route::get('/properties', [PropertyController::class, 'index']);
    Route::post('/properties', [PropertyController::class, 'store']);
    Route::get('/properties/{id}', [PropertyController::class, 'show']);
    Route::put('/properties/{id}', [PropertyController::class, 'update']);
    Route::delete('/properties/{id}', [PropertyController::class, 'destroy']);

    Route::get('/units', [UnitController::class, 'index']);
    Route::get('/properties/{propertyId}/units', [UnitController::class, 'getByProperty']);
    Route::post('/units', [UnitController::class, 'store']);
    Route::put('/units/{id}', [UnitController::class, 'update']);
    Route::delete('/units/{id}', [UnitController::class, 'destroy']);

    Route::get('/tenants', [TenantController::class, 'index']);
    Route::post('/tenants', [TenantController::class, 'store']);
    Route::get('/tenants/{id}', [TenantController::class, 'show']);
    Route::put('/tenants/{id}', [TenantController::class, 'update']);
    Route::delete('/tenants/{id}', [TenantController::class, 'destroy']);

    Route::get('/collections', [CollectionController::class, 'index']);
    Route::post('/collections', [CollectionController::class, 'store']);
    Route::put('/collections/{id}', [CollectionController::class, 'update']);
    Route::delete('/collections/{id}', [CollectionController::class, 'destroy']);

    Route::get('/taxes', [TaxController::class, 'index']);
    Route::post('/taxes', [TaxController::class, 'store']);
    Route::get('/taxes/{id}', [TaxController::class, 'show']);
    Route::put('/taxes/{id}', [TaxController::class, 'update']);
    Route::delete('/taxes/{id}', [TaxController::class, 'destroy']);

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

    // Reports routes
    Route::get('/reports/{reportType}', [ReportsController::class, 'generateReport']);
    Route::get('/reports/export/{reportType}', [ReportsController::class, 'exportReport']);

    //Reminder
    Route::get('/reminders', [ReminderController::class, 'index']);
    Route::post('/reminders/collections/{collectionId}/send', [ReminderController::class, 'sendReminder']);

    Route::get('/permissions', [PermissionController::class, 'getPermissions']);
    Route::post('/permissions/menu', [PermissionController::class, 'updateMenuPermissions']);
    Route::post('/permissions/action', [PermissionController::class, 'updateActionPermissions']);
    Route::post('/permissions/menu/add', [PermissionController::class, 'addMenuPermission']);
    Route::post('/permissions/action/add', [PermissionController::class, 'addActionPermission']);


    Route::post('/send-reminder/{tenantId}', [ReminderController::class, 'sendReminder']);

    Route::get('/settings', [SettingsController::class, 'getSettings']);
    Route::post('/settings', [SettingsController::class, 'updateSettings']);
    // Route::get('/settings/download', [SettingsController::class, 'downloadData']);
    Route::get('/download-data', [SettingsController::class, 'downloadData']);
    Route::delete('/settings/delete-account', [SettingsController::class, 'deleteAccount']);
    Route::get('/notifications', [SettingsController::class, 'getNotifications']);
    
  

 
});