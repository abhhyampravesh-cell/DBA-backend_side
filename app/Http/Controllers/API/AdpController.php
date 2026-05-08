<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
// use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdpController extends Controller
{
    // ================== DELIVERY PARTNER LIST ==================
    public function getDeliveryPartnerList()
    {
        $partner = User::select(
                'users.id',
                'users.joining_date',
                'users.name',
                'users.serial_no as usercode',
                'users.refrel_code as guide_id',
                'users.mobile',
                'users.state',
                'districts.dist_name as district',
                'users.pincode',
                'users.payment_status',
                DB::raw("
                    CASE 
                        WHEN users.verify IS NULL OR users.verify = 0 THEN 'Pending'
                        WHEN users.verify = 1 THEN 'Requested'
                        WHEN users.verify = 2 THEN 'Approved'
                        ELSE 'Pending'
                    END as kyc_status
                ")
            )
            ->join('payments', 'users.id', '=', 'payments.user_id')
            ->join('districts', 'users.assign_dma', '=', 'districts.id')
            ->where('users.status', '!=', 'inactive')
            ->where('users.reg_type', 'ADP')
            ->where('users.terminate', '!=', 1)
            ->get();

        return response()->json([
            "status" => true,
            "message" => "Delivery Partner List",
            "data" => $partner,
        ]);
    }

    // ================== SIGNUP ==================
    public function signup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ]);
        }

        try {
            $user = ddo_users::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Signup successful',
                'data' => $user
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ]);
        }
    }

    // // ================== LOGIN ==================
    // public function login(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'email' => 'required|email',
    //         'password' => 'required',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => $validator->errors()->first()
    //         ]);
    //     }

    //     $user = User::where('email', $request->email)->first();

    //     if (!$user || !Hash::check($request->password, $user->password)) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid credentials'
    //         ]);
    //     }

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'Login successful',
    //         'data' => $user
    //     ]);
    // }
}