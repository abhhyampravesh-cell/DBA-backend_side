<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\DbaController;
use App\Http\Controllers\API\UserController;

// --- AUTHENTICATED ROUTES ---
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('dba_profile_details', [DbaController::class, 'getProfile']);
    Route::get('dba_get_dashboard_data', [DbaController::class, 'getDashboardData']);
    Route::post('dba_update_profile', [DbaController::class, 'updateProfile']);
    Route::post('dba_update_kyc', [DbaController::class, 'updateKyc']);
    Route::post('dba_update_profile_image', [DbaController::class, 'updateProfileimage']);
    Route::post('dba_change_password', [DbaController::class, 'changePassword']);
    Route::get('dba_get_self_visit', [DbaController::class, 'getSelfVisit']);
     Route::post('dba_add_self_visit', [DbaController::class, 'addSelfVisit']);
    Route::get('get_income_list', [DbaController::class, 'getIncomeList']);
    Route::get('get_income_history', [DbaController::class, 'getIncomeHistory']);
    Route::get('dba_get_company_wise_ssi', [DbaController::class, 'getCompanyWiseSSI']);
  

}); 