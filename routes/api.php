<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\AdpController;
use App\Http\Controllers\API\DbaController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/



Route::middleware('auth:sanctum')->get('/', function (Request $request) {
    return $request->user();
});


Route::get('/' , function () {
    echo 'sdkljcflskdj';
});

Route::get('unauthenticate', function () {
    return response()->json([
        'status' => false,
        'msg' => 'Unauthenticated',
        'data' => ''
    ]);
})->name('unauthenticate');


 // this routes work also for a dba login okay the points..
 
Route::post('add_self_visit', [DbaController::class, 'addSelfVisit']);
Route::get('dba_get_self_visit', [DbaController::class, 'getSelfVisit']);



Route::post('login' , [UserController::class , 'loginSubmit']);





