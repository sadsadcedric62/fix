<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\IssuedLogController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\PredictiveAnalyticsController;
use App\Http\Controllers\InventorySettingsController;
use App\Http\Controllers\IssuedReturnController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// --------------------
// ROOT REDIRECT
// --------------------
Route::get('/', fn() => redirect()->route('login'));

// --------------------
// AUTH ROUTES
// --------------------
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

Route::post('/check-email', [AuthController::class, 'checkEmail']);

Route::get('/create-account', [AuthController::class, 'showCreateAccount'])->name('create.account');
Route::post('/create-account', [AuthController::class, 'register'])->name('register');

Route::get('/verify', [AuthController::class, 'showVerifyCodeForm'])->name('verify.form');
Route::post('/verify', [AuthController::class, 'verifyCode'])->name('verify.code');

Route::get('/waiting', [AuthController::class, 'waitingPage'])->name('waiting.page');

// --------------------
// PROTECTED ROUTES
// --------------------
Route::middleware(['auth'])->group(function () {

    // FORM RECORDS – available for all authenticated users
    Route::get('/issued/search-students', [IssuedLogController::class, 'searchStudents']);
    Route::get('/issued/available-serials', [IssuedLogController::class, 'availableSerials']);
    Route::get('/issued/check-ref/{reference}', [IssuedLogController::class, 'checkReference']);

    // --------------------
    // ISSUED ITEMS
    // Only Admin or Property Custodian can return items
    // --------------------
    Route::middleware(['role:Admin|Property Custodian'])->group(function () {
        Route::post('/issued/return/{id}', [IssuedReturnController::class, 'returnItem'])
            ->name('issued.return');
        Route::get('/dashboard/issued', [IssuedLogController::class, 'issuedList'])->name('dashboard.issued');
    });

    // --------------------
    // ADMIN ROUTES (FULL ACCESS)
    // --------------------
    Route::middleware(['role:Admin'])->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Dashboard subpages
        Route::get('/dashboard/inventory', [DashboardController::class, 'inventory'])->name('dashboard.inventory');
        Route::get('/dashboard/reports', [DashboardController::class, 'reports'])->name('dashboard.reports');
        Route::get('/dashboard/settings', [DashboardController::class, 'settings'])->name('dashboard.settings');
        Route::get('/dashboard/forms', [IssuedLogController::class, 'indexForms'])->name('dashboard.forms');

        // Inventory management
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/settings', [InventorySettingsController::class, 'index'])
                    ->name('inventory.settings');
        Route::post('/inventory/store', [InventoryController::class, 'store'])->name('inventory.store');
        Route::get('/inventory/get-tool/{tool_name}', [InventoryController::class, 'getTool']);
        Route::get('/check-property-no/{property_no}', [InventoryController::class, 'checkPropertyNo']);
        Route::get('/check-serial-no/{serial_no}', function ($serial_no) {
            $exists = DB::table('tools')->where('serial_no', $serial_no)->exists();
            return response()->json(['exists' => $exists]);
        });
        

        // Analytics
        Route::get('/analytics/generate', [PredictiveAnalyticsController::class, 'generate'])->name('analytics.generate');

        // Chatbot
        Route::get('/chatbot/templates', [ChatbotController::class, 'templates']);
        Route::post('/chatbot/execute/{id}', [ChatbotController::class, 'execute']);
    });

    // --------------------
    // NON-ADMIN ROUTES
    // Only Property Custodian, User, Regular Employee
    // --------------------
    Route::middleware(['role:Property Custodian,User,Regular Employee'])->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Forms / Issued records
        Route::get('/dashboard/forms', [IssuedLogController::class, 'indexForms'])->name('dashboard.forms');
        Route::get('/form-records', [IssuedLogController::class, 'indexForms'])->name('form.records');
        Route::get('/issued/view/{reference_no}', [IssuedLogController::class, 'view']);

        // Example: maintenance routes (if you implement them)
        // Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
        // Route::post('/maintenance/store', [MaintenanceController::class, 'store'])->name('maintenance.store');
    });

    // --------------------
    // COMMON ROUTES (All authenticated users)
    // --------------------
    Route::post('/issued/store', [IssuedLogController::class, 'store'])->name('issued.store');
    Route::patch('/forms/{id}/update-status', [DashboardController::class, 'updateStatus'])->name('forms.updateStatus');
});

// --------------------
// PASSWORD RESET FLOW
// --------------------
Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetCode'])->name('password.email');

Route::get('/forgot-verify', [AuthController::class, 'showForgotVerifyForm'])->name('password.verify.form');
Route::post('/forgot-verify', [AuthController::class, 'verifyResetCode'])->name('password.verify');

Route::get('/reset-password', [AuthController::class, 'showResetPasswordForm'])->name('password.reset.form');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.reset');
Route::get('/reset-success', [AuthController::class, 'showResetSuccess'])->name('password.success');

// --------------------
// LOGOUT
// --------------------
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// --------------------
// DEBUG ROLE
// --------------------
Route::get('/debug-role', function () {
    return auth()->user()->role;
});

//---------------------------------
// APPROVE AND REJECT USER REQUEST
//---------------------------------
Route::post('/user/approve/{id}', [InventorySettingsController::class, 'approve'])->name('user.approve');
Route::post('/user/reject/{id}', [InventorySettingsController::class, 'reject'])->name('user.reject');
