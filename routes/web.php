<?php
// namespace App\Http\Controllers\API\AdpController;
use Illuminate\Support\Facades\Route; // ✅ CORRECT

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;   // ✅ CORRECT
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;



// Route::middleware('auth:sanctum')->get('/', function (Request $request) {
//     return $request->user();
// });

Route::get('/', function () {
    return view('welcome');
});


// Route::post('login' , [UserController::class , 'loginSubmit']);