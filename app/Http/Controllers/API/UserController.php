<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Visitor;
use App\Models\Attendance;
use App\Models\Payment;
use App\Models\District;
use App\Models\Zones;
use App\Models\States;
use App\Models\Circles;
use App\Models\MvsDetail;
use App\Models\Income;
use App\Models\CompanyFund;
use App\Models\Incentive;
use App\Models\NewVisit;
use App\Models\NewMvs;
use App\Models\RefAmount;
use App\Models\SellerOrder;
use App\Models\MonthIncome;
use App\Models\AdvisorTds;
use App\Models\DdcSubscription;
use App\Models\LetterIntent;
use App\Models\PartnerRegistration;
use App\Models\Pension;
use App\Models\AuthorizeStore;
use App\Models\AdvisorAuthorizeStore;
use App\Models\Batch;
use App\Models\BatchBooking;
use App\Models\AllotedDDB;
use App\Models\DistrictBusinessAdvisor;
use App\Models\Message;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Ramsey\Uuid\Uuid;
use DB;
use Carbon\Carbon;
class UserController extends Controller
{
    //

    /**
     * @param Request $request
     * @return false|\Illuminate\Http\JsonResponse|string
     * @process use for submit login details by @loveleshSingh at 10-11-2023
     */
//     public function loginSubmit(Request $request)
//     {
//     $rules = [
//         "ama_code" => "required",
//         "password" => "required|min:6",
//     ];

//     $messages = [
//         "ama_code.required" => "AMA Code field is required",
//         "password.required" => "Password field is required",
//         "password.min" => "Password must be at least 6 characters",
//     ];

//     $validator = Validator::make($request->all(), $rules, $messages);

//     if ($validator->fails()) {
//         return $this->sendResponse(false, $validator->errors()->first());
//     }

//     if (Auth::guard("user")->attempt([
//         "serial_no" => $request->ama_code,
//         "password" => $request->password,
//     ])) {
//         $user = Auth::guard("user")->user();
//         $token = $user->createToken("auth-token")->plainTextToken;

//         return response()->json([
//             "status" => true,
//             "msg" => "Login successful",
//             "token" => $token,
//             "data" => $user,
//         ]);
//     } else {
//         return $this->sendResponse(false, "Invalid Credentials !!");
//     }
// }

// public function loginSubmit(Request $request)
// {
//     $request->validate([
//         "ama_code" => "required",
//         "password" => "required|min:6",
//     ]);

//     // 👉 find user manually
//     $user = User::where('serial_no', $request->ama_code)->first();

//     if (!$user) {
//         return response()->json([
//             "status" => false,
//             "msg" => "User not found"
//         ]);
//     }

//     // 👉 check password manually
//     if (!Hash::check($request->password, $user->password)) {
//         return response()->json([
//             "status" => false,
//             "msg" => "Wrong password"
//         ]);
//     }

//     // 👉 success
//     $token = $user->createToken("auth-token")->plainTextToken;

//     return response()->json([
//         "status" => true,
//         "msg" => "Login successful",
//         "token" => $token,
//         "data" => $user,
//     ]);
// }


    public function loginSubmit(Request $request)
    {
        // ✅ Validate input
        $request->validate([
            'ama_code' => 'required',
            'password' => 'required|min:6',
        ]);

        \Log::info("Login attempt started", [
            "ama_code" => $request->ama_code,
            "ip" => $request->ip()
        ]);

        // 👉 check DistrictBusinessAdvisor first
        $user = \App\Models\DistrictBusinessAdvisor::where('code', $request->ama_code)->first();

        // 👉 fallback to User table
        if (!$user) {
            \Log::info("Code not found in DistrictBusinessAdvisor, checking User table", ["ama_code" => $request->ama_code]);
            $user = User::where('serial_no', $request->ama_code)->first();
        }

        // ❌ Invalid user
        if (!$user) {
            \Log::warning("Login failed: User not found", ["ama_code" => $request->ama_code]);
            return response()->json([
                'status' => false,
                'msg' => 'Invalid credentials or user not registered.'
            ], 404);
        }

        // ❌ Wrong password
        if (!Hash::check($request->password, $user->password)) {
            \Log::warning("Login failed: Invalid password", ["ama_code" => $request->ama_code, "user_id" => $user->id]);
            return response()->json([
                'status' => false,
                'msg' => 'The password you entered is incorrect.'
            ], 401);
        }

        // ✅ Generate token
        try {
            $token = $user->createToken('auth_token')->plainTextToken;
        } catch (\Exception $e) {
            \Log::error("Token creation failed", ["error" => $e->getMessage(), "user_id" => $user->id]);
            return response()->json([
                'status' => false,
                'msg' => 'System error during authentication. Please try again later.'
            ], 500);
        }

        \Log::info("Login successful", ["user_id" => $user->id, "model" => get_class($user)]);

        // ✅ Success response
        return response()->json([
            'status' => true,
            'msg' => 'Login successful',
            'token' => $token,
            'data' => $user
        ]);
    }

//     /**
//      * @param Request $request
//      * @return \Illuminate\Http\JsonResponse
//      * @process use for get user profile data
//      */
//     public function getProfile(Request $request)
//     {
//         \Log::info("Get Profile Request", ["user" => Auth::user()]);
//         $user = Auth::user();

//         $location = 'N/A';
//         if (isset($user->reg_type)) {
//             if ($user->reg_type === "Dma") {
//                 $dd = District::where("id", "=", $user->assign_dma)->first();
//                 $location = $dd->dist_name;
//             } elseif ($user->reg_type === "Zma") {
//                 $dd = Zones::where("id", "=", $user->assign_zma)->first();
//                 $location = $dd->zone_name;
//             } elseif ($user->reg_type === "Sma") {
//                 $dd = States::where("id", "=", $user->assign_sma)->first();
//                 $location = $dd->state_name;
//             } elseif ($user->reg_type === "Cma") {
//                 $dd = Circles::where("id", "=", $user->assign_cma)->first();
//                 $location = $dd->circle_name;
//             }
//         } elseif (isset($user->district)) {
//             $location = $user->district;
//         }

//         $pay = Payment::where("user_id", $user->id)
//             ->orderBy("id", "desc")
//             ->first();

//         $user->attendanceId = Attendance::select("id")
//             ->where("userId", Auth::user()->id)
//             ->whereDate("created_at", date("Y-m-d"))
//             ->first();
//         $user->punchIn =
//             Attendance::where("userId", Auth::user()->id)
//                 ->whereDate("created_at", date("Y-m-d"))
//                 ->count() > 0
//                 ? true
//                 : false;
//         $user->punchOut =
//             Attendance::where("userId", Auth::user()->id)
//                 ->whereDate("created_at", date("Y-m-d"))
//                 ->whereNotNull("out_time")
//                 ->whereNotNull("out_longitude")
//                 ->count() > 0
//                 ? true
//                 : false;
//         $user->payment = $pay;

//         $user->profile_photo = $user->profile_photo ? $this->validateUrl($user->profile_photo) : null;
//         $user->aadhar_img = $user->aadhar_img ? $this->validateUrl($user->aadhar_img) : null;
//         $user->pan_img = $user->pan_img ? $this->validateUrl($user->pan_img) : null;
//         $user->agreement = $user->agreement ? $this->validateUrl($user->agreement) : null;
//         $user->location = $location;

//         return $this->sendResponse(true, "Success  !!", $user);
//         exit();
//     }

//     /**
//      * @param Request $request
//      * @return \Illuminate\Http\JsonResponse
//      * @process use for update user profile
//      */
//     /**
//      * @param Request $request
//      * @return \Illuminate\Http\JsonResponse
//      * @process Update profile details - Created by Prawesh
//      */
//     public function updateProfile(Request $request)
//     {
//         // Created by Prawesh
//         $user = Auth::user();

//         if (!$user) {
//             return $this->sendResponse(false, "User not authenticated");
//         }

//         $rules = [
//             'name' => 'required|string|max:255',
//             'email' => 'required|email|unique:district_business_advisors,email,' . $user->id,
//             // 'mobile' => 'required|unique:district_business_advisors,phone,' . $user->id,
//         ];

//         $validator = Validator::make($request->all(), $rules);

//         if ($validator->fails()) {
//             return $this->sendResponse(false, $validator->errors()->first());
//         }

//         try {
//             $user->name = $request->name ?? $user->name;
//             $user->email = $request->email ?? $user->email;
//             $user->state = $request->state ?? $user->state;
//             $user->district = $request->district ?? $user->district;
//             $user->phone = $request->phone ?? $user->phone;
//             $user->address = $request->address ?? $user->address;
//             $user->pincode = $request->pincode ?? $user->pincode;
            
//             $user->save();

//             return $this->sendResponse(true, "Profile updated successfully!", $user);
//         } catch (\Exception $e) {
//             return $this->sendResponse(false, "Failed to update profile: " . $e->getMessage());
//         }
//     }

    
//     public function updateGuideId(Request $request)
//     {
//         $new = User::where("id", Auth::user()->id)->first();

//         $rules = [
//             'avi_id' => 'required',
//             ];

//         $validator = Validator::make($request->all(), $rules);

//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
//             $new->avi_id = $request->avi_id;
//             $result = $new->update();

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow ! AVI ID Update Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }
    
    
    
    
//     // public function addVisitor(Request $request)
//     // {
//     //     $rules = [
//     //         "store_code" => "required",
//     //         "store_type" => "required",
//     //     ];

//     //     $validator = Validator::make($request->all(), $rules);

//     //     if ($validator->fails()) {
//     //         return response()->json([
//     //             "status" => false,
//     //             "msg" => $validator->errors()->first(),
//     //         ]);
//     //         exit();
//     //     } else {
//     //         $Month = date("Y-m");
//     //         $existingVisit = Visitor::where("store_code", $request->store_code)
//     //             ->whereYear("created_at", date("Y"))
//     //             ->whereMonth("created_at", date("m"))
//     //             ->first();

//     //         if ($existingVisit) {
//     //             return response()->json([
//     //                 "status" => false,
//     //                 "msg" => "This store has been visited this month",
//     //             ]);
//     //         }

//     //         if ($request->hasFile("image")) {
//     //             $multiImage = [];

//     //             foreach ($request->file("image") as $image) {
//     //                 $favicon = uniqid(time()) . "." . "jpg";
//     //                 $image->move(public_path("img/visitor_img/"), $favicon);

//     //                 $multiImage[] = "public/img/visitor_img/" . $favicon;
//     //             }
//     //         } else {
//     //             $multiImage = [];
//     //         }

//     //         $user = User::where("id", Auth::user()->id)->first();

//     //         if ($user->reg_type === "Sma") {
//     //             $assign_name = $user->assign_sma;
//     //         } elseif ($user->reg_type === "Dma") {
//     //             $assign_name = $user->assign_dma;
//     //         } elseif ($user->reg_type === "Cma") {
//     //             $assign_name = $user->assign_cma;
//     //         } else {
//     //             $assign_name = $user->assign_zma;
//     //         }
            
//     //         if (!$user) {
//     //         return response()->json([
//     //         "status" => false,
//     //         "msg" => "User not authenticated.",
//     //          ]);
//     //         }

//     //         $referralCode = $user->refrel_code;
            
//     //         if (!$referralCode) {
//     //       return response()->json([
//     //         "status" => false,
//     //         "msg" => "Referral code not found for the logged-in user.",
//     //         ]);
//     //       }

//     //       $parentUser = User::where('serial_no', $referralCode)->first();

//     //       if (!$parentUser) {
//     //       return response()->json([
//     //         "status" => false,
//     //         "msg" => "No user found with the provided referral code.",
//     //       ]);
//     //       }

//     //         $new = new Visitor();
//     //         $new->store_type = $request->store_type;
//     //         $new->store_code = $request->store_code;
//     //         $new->latitude = $request->latitude;
//     //         $new->longitude = $request->longitude;
//     //         $new->remarks = $request->remarks;
//     //         $new->visit_date = Carbon::now();
//     //         $new->image = json_encode($multiImage);
//     //         $new->user_id = Auth::user()->id;
//     //         $new->type = Auth::user()->reg_type;
//     //         $new->assign_id = $assign_name;
//     //         $new->status = "active";
//     //         $new->parent = $parentUser->id;
//     //         $result = $new->save();

//     //         if ($result) {
//     //             return response()->json([
//     //                 "status" => true,
//     //                 "msg" => "Wow ! Store Register Successfully!",
//     //             ]);
//     //         } else {
//     //             return response()->json([
//     //                 "status" => false,
//     //                 "msg" => "Something Went Wrong!!",
//     //             ]);
//     //         }
//     //     }
//     // }
    
    
//     public function addVisitor(Request $request)
//     {
//     $validator = Validator::make($request->all(), [
//         "store_code" => "required",
//         "store_type" => "required",
//     ]);

//     if ($validator->fails()) {
//         return response()->json([
//             "status" => false,
//             "msg" => $validator->errors()->first(),
//         ]);
//     }

//     $user = Auth::user();
//     if (!$user) {
//         return response()->json([
//             "status" => false,
//             "msg" => "User not authenticated.",
//         ]);
//     }

//     if ($user->team_type === "Parent") {
//         $advisor_id = $user->id;
//         $child_id   = 0;
//     } elseif ($user->team_type === "Child") {
//         $advisor_id = $user->parent_id;
//         $child_id   = $user->id;
//     } else {
//         $advisor_id = $user->id;
//         $child_id   = 0;
//     }

//     if (!$user->refrel_code) {
//         return response()->json([
//             "status" => false,
//             "msg" => "Referral code not found.",
//         ]);
//     }

//     $parentUser = User::where('serial_no', $user->refrel_code)->first();

//     if (!$parentUser) {
//         return response()->json([
//             "status" => false,
//             "msg" => "No user found with referral code.",
//         ]);
//     }

//     $existingVisit = Visitor::where("store_code", $request->store_code)
//         ->whereYear("created_at", now()->year)
//         ->whereMonth("created_at", now()->month)
//         ->first();

//     if ($existingVisit) {
//         return response()->json([
//             "status" => false,
//             "msg" => "This store has already been visited this month.",
//         ]);
//     }

//     $multiImage = [];
//     if ($request->hasFile("image")) {
//         foreach ($request->file("image") as $image) {
//             $filename = uniqid(time()) . ".jpg";
//             $image->move(public_path("img/visitor_img/"), $filename);
//             $multiImage[] = "public/img/visitor_img/" . $filename;
//         }
//     }

//     $store = AuthorizeStore::updateOrCreate(
//         ['store_code' => $request->store_code],
//         [
//             'store_type' => $request->store_type,
//             'name'       => $request->name ?? null,
//             'mobile'     => $request->phone ?? null,
//             'state'      => $request->state ?? null,
//             'district'   => $request->district ?? null,
//             'pin_code'   => $request->pin_code ?? null,
//             'address'    => $request->address ?? null,
//         ]
//     );

//     $visitor = new Visitor();
//     $visitor->store_type = $request->store_type;
//     $visitor->store_code = $request->store_code;
//     $visitor->canteenid  = $request->canteenid ?? null;
//     $visitor->latitude   = $request->latitude ?? null;
//     $visitor->longitude  = $request->longitude ?? null;
//     $visitor->remarks    = $request->remarks ?? null;
//     $visitor->image      = json_encode($multiImage);
//     $visitor->user_id    = $advisor_id;
//     $visitor->child_id   = $child_id;
//     $visitor->type       = $request->type ?? $user->reg_type;
//     $visitor->visit_date = now();
//     $visitor->assign_id  = $request->assign_id ?? null;
//     $visitor->status     = "active";
//     $visitor->parent     = $parentUser->id;
//     $visitor->save();

//     $existingAuthorization = AdvisorAuthorizeStore::where('store_id', $store->id)->first();

//     if ($existingAuthorization) {
//         $lastVisitDate = Carbon::parse($existingAuthorization->visit_date);
//         $expiryDate = $lastVisitDate->copy()->addMonth()->endOfMonth();

//         if (now()->gt($expiryDate)) {
//             // Expired, assign new advisor
//             $existingAuthorization->advisor_id = $advisor_id;
//             $existingAuthorization->visit_date = now();
//             $existingAuthorization->save();
//         } else {
//             // Still valid
//             if ($existingAuthorization->advisor_id != $advisor_id) {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Store already authorized to another advisor till " 
//                              . $expiryDate->format('d M Y'),
//                 ]);
//             }
//             $existingAuthorization->visit_date = now();
//             $existingAuthorization->save();
//         }
//     } else {
//         // First time authorization
//         AdvisorAuthorizeStore::create([
//             'advisor_id' => $advisor_id,
//             'store_id'   => $store->id,
//             'visit_date' => now(),
//         ]);
//     }

//     return response()->json([
//         "status" => true,
//         "msg" => "Visit saved & Store Authorized Successfully!",
//     ]);
// }

    
    
//     public function addNewMvs(Request $request)
//     {
//         $rules = [
//             "name" => "required",
//         ];

//         $validator = Validator::make($request->all(), $rules);

//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
            
//             $user = User::where("id", Auth::user()->id)->first();

//             $new = new NewMvs();
//             $new->userid = Auth::user()->id;
//             $new->username = Auth::user()->name;
//             $new->code = Auth::user()->serial_no;
//             $new->name = $request->name;
//             $new->mobile = $request->mobile;
//             $new->state = $request->state;
//             $new->store_type = $request->store_type;
//             $new->package_type = $request->package_type;
//             $result = $new->save();

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow ! Mvs Added Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }
    
//     public function getMvsList()
//     {
//     $new_mvs = NewMvs::select('id', 'userid', 'username', 'code', 'name', 'mobile', 'state', 'store_type', 'package_type', 'status')
//         ->where("userid", Auth::user()->id)
//         ->get()
//         ->map(function ($item) {
//             $item->package_type = $item->package_type == 1 ? 'Mvs Free Package' : ($item->package_type == 2 ? 'Mvs Silver Package' : $item->package_type);
//             return $item;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "Fetched List!",
//         "data" => $new_mvs,
//     ]);
// }

//     public function getMessageList()
//     {
//     $message = Message::select('id','eng', 'hin')->where('status', 'active')->latest()->first();

//     return response()->json([
//         "status" => true,
//         "msg" => "Latest Message!",
//         "data" => $message ?? "",
//     ]);
// }

//     public function getTdsList()
//     {
//     $tdsList = AdvisorTds::select('id', 'amount','month','year')
//         ->where("userid", Auth::user()->id)
//         ->where('status', 'active')
//         ->orderBy('id', 'desc')
//         ->get();

//     $totalAmount = $tdsList->sum('amount');

//     return response()->json([
//         "status" => true,
//         "msg" => "TDS List",
//         "total_tds_amount" => $totalAmount,
//         "data" => $tdsList,
//     ]);
// }

//     public function getPfList()
//     {
//     $pfList = Pension::select('id', 'pf_amount','month','year')
//         ->where("userid", Auth::user()->id)
//         ->where('status', 'active')
//         ->orderBy('id', 'desc')
//         ->get();

//     $totalAmount = $pfList->sum('pf_amount');

//     return response()->json([
//         "status" => true,
//         "msg" => "PF List",
//         "total_pf_amount" => $totalAmount,
//         "data" => $pfList,
//     ]);
// }

//     public function getAuthorizeDDCList()
//     {
//     $ddc = AllotedDDB::select('id', 'owner','district','store_code')
//         ->where("userid", Auth::user()->id)
//         ->where('status', 'active')
//         ->orderBy('id', 'desc')
//         ->get();
        
//     return response()->json([
//         "status" => true,
//         "msg" => "Authorize DDC List",
//         "data" => $ddc,
//     ]);
// }



    
//     public function addNewVisit(Request $request)
//     {
//         $rules = [
//             "name" => "required",
//             "mobile" => "required",
//         ];

//         $validator = Validator::make($request->all(), $rules);

//         $user = User::where("id", Auth::user()->id)->first();
        
//         if (!$user) {
//         return response()->json([
//             "status" => false,
//             "msg" => "User not authenticated.",
//         ]);
//         }

//         $referralCode = $user->refrel_code;
        
//         if (!$referralCode) {
//         return response()->json([
//             "status" => false,
//             "msg" => "Referral code not found for the logged-in user.",
//         ]);
//         }
        
//         $parentUser = User::where('serial_no', $referralCode)->first();
        
//         if (!$parentUser) {
//         return response()->json([
//             "status" => false,
//             "msg" => "No user found with the provided referral code.",
//         ]);
//         }
        
//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
            
//             if ($request->hasFile("image")) {
//                 $multiImage = [];

//                 foreach ($request->file("image") as $image) {
//                     $favicon = uniqid(time()) . "." . "jpg";
//                     $image->move(public_path("img/visitor_img/"), $favicon);

//                     $multiImage[] = "public/img/visitor_img/" . $favicon;
//                 }
//             } else {
//                 $multiImage = [];
//             }


//             $new = new NewVisit();
//             $new->userid = Auth::user()->id;
//             $new->username = Auth::user()->name;
//             $new->name = $request->name;
//             $new->store_name = $request->store_name;
//             $new->store_type = $request->store_type;
//             $new->shop_type = $request->shop_type;
//             $new->mobile = $request->mobile;
//             $new->state = $request->state;
//             $new->district = $request->district;
//             $new->pincode = $request->pincode;
//             $new->address = $request->address;
//             $new->latitude = $request->latitude;
//             $new->longitude = $request->longitude;
//             $new->remarks = $request->remarks;
//             $new->image = json_encode($multiImage);
//             $new->visit_date = Carbon::now();
//             $new->parent = $parentUser->id;
//             $result = $new->save();

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow ! New Visit Added Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }

//     // public function changesPassword(Request $request)
//     // {
//     //     $rules = [
//     //         "currentPassword" => "required",
//     //         "newPassword" => "required|min:8", // Ensure the new password meets minimum length requirements
//     //     ];

//     //     $validator = Validator::make($request->all(), $rules);

//     //     if ($validator->fails()) {
//     //         return response()->json([
//     //             "status" => false,
//     //             "msg" => $validator->errors()->first(),
//     //         ]);
//     //     }

//     //     $user = Auth::user();

//     //     if ($user) {
//     //         // Check if the entered current password matches the user's actual password
//     //         if (Hash::check($request->currentPassword, $user->password)) {
//     //             // Update the user's password
//     //             $user->password = Hash::make($request->newPassword);
//     //             $user->save();

//     //             return response()->json([
//     //                 "status" => true,
//     //                 "msg" => "Password changed successfully",
//     //             ]);
//     //         } else {
//     //             return response()->json([
//     //                 "status" => false,
//     //                 "msg" => "Current password is incorrect",
//     //             ]);
//     //         }
//     //     } else {
//     //         return response()->json([
//     //             "status" => false,
//     //             "msg" => "Invalid User",
//     //         ]);
//     //     }
//     // }

//     public function getVisitorList()
//     {
//         $visit = Visitor::where("user_id", Auth::user()->id)
//         ->orderBy('created_at', 'desc')
//         ->get();

//         foreach ($visit as $val) {
//             $gallery = [];
//             $image = json_decode($val->image);
//             foreach ($image as $getImage) {
//                 array_push($gallery, $this->validateUrl($getImage));
//             }
//             $val->gallery = $gallery;
//         }

//         return response()->json([
//             "status" => true,
//             "msg" => "Fetched List!",
//             "data" => $visit,
//         ]);
//     }
    
//     public function getNewVisitList()
//     {
//         $new_visit = NewVisit::select('id','userid','username','name','mobile','state','district','pincode','address','latitude','longitude','remarks','visit_date','status','image','store_name','store_type','shop_type')->where("userid", Auth::user()->id)->get();

//         foreach ($new_visit as $val) {
//             $gallery = [];
//             $image = json_decode($val->image);
//             foreach ($image as $getImage) {
//                 array_push($gallery, $this->validateUrl($getImage));
//             }
//             $val->gallery = $gallery;
//         }

//         return response()->json([
//             "status" => true,
//             "msg" => "Fetched List!",
//             "data" => $new_visit,
//         ]);
//     }
    
    
//     public function getPackageType(Request $request)
//     {
//         $packageArray = [
//             "Mvs Free Package [Fee : â‚¹ 00]",
//             "Mvs Silver Package [Fee : â‚¹ 5000]",
//         ];

//         $package = array_map(function ($package) {
//             $value = 0;
//             if (strpos($package, "â‚¹ 00") !== false) {
//                 $value = 1;
//             } elseif (strpos($package, "â‚¹ 5000") !== false) {
//                 $value = 2;
//             }

//             return [
//                 "label" => $package,
//                 "value" => $value,
//             ];
//         }, $packageArray);

//         return $this->sendResponse(true, "Success  !!", $package);
//     }
    
//     public function getStatusType(Request $request)
//     {
//     $statusArray = [
//         ["label" => "Pending", "value" => 0],
//         ["label" => "Active", "value" => 1],
//         ["label" => "Cancel", "value" => 2],
//     ];

//     return $this->sendResponse(true, "Success !!", $statusArray);
// }
    
//     public function getShopType(Request $request)
//     {
//     $shopArray = [
//         ["label" => "Shop", "value" => 1],
//         ["label" => "Service", "value" => 2],
//     ];

//     return $this->sendResponse(true, "Success !!", $shopArray);
// }
    
//     public function getStoreType(Request $request)
//     {
//         $storeArray = [
//             "Accessories store",
//             "Bakery",
//             "Book Store",
//             "Boutique",
//             "Butcher shop",
//             "Clothing store",
//             "Coffee shop",
//             "Convenience store",
//             "Department store",
//             "Electronics store",
//             "Fashion boutique",
//             "Fish market",
//             "Footwear store",
//             "Grocery store",
//             "Outlet store",
//             "Pet store",
//             "Pharmacy/Drugstore",
//             "Restaurant",
//             "Second hand store",
//             "Sports store",
//             "Supermarket",
//             "Other",
//         ];

//         $store = array_map(function ($store) {
//             return [
//                 "label" => $store,
//                 "value" => $store,
//             ];
//         }, $storeArray);

//         return $this->sendResponse(true, "Success  !!", $store);
//     }
    
//     public function getStateList(Request $request)
//     {
//         $statesArray = [
//             "Andhra Pradesh",
//             "Arunachal Pradesh",
//             "Assam",
//             "Bihar",
//             "Chhattisgarh",
//             "Delhi",
//             "Goa",
//             "Gujarat",
//             "Haryana",
//             "Himachal Pradesh",
//             "Jharkhand",
//             "Karnataka",
//             "Kerala",
//             "Madhya Pradesh",
//             "Maharashtra",
//             "Manipur",
//             "Meghalaya",
//             "Mizoram",
//             "Nagaland",
//             "Odisha",
//             "Punjab",
//             "Rajasthan",
//             "Sikkim",
//             "Tamil Nadu",
//             "Telangana",
//             "Tripura",
//             "Uttar Pradesh",
//             "Uttarakhand",
//             "West Bengal",
//         ];

//         $states = array_map(function ($states) {
//             return [
//                 "label" => $states,
//                 "value" => $states,
//             ];
//         }, $statesArray);

//         return $this->sendResponse(true, "Success  !!", $states);
//     }
    
// //     public function getVisitorData(Request $request)
// //     {
// //         $user_id = Auth::user()->id;
// //         $store_type = $request->input("store_type");
// //         $canteenType = $request->input("canteen_type");

// //         $query = Visitor::where("user_id", $user_id);

// //         if ($store_type) {
// //             $query->where("store_type", $store_type);
// //         }

// //         $mnth = date("m");
// //         $year = date("Y");
// //         $odate = \Carbon\Carbon::parse($year . "-" . $mnth . "-01");
// //         $currentMonth = $odate->startOfMonth()->format("Y-m-01 H:i:s");
// //         $endMonth = $odate->endOfMonth()->format("Y-m-d H:i:s");

// //         $type = Auth::user()->reg_type;
// //         $locationName = $this->getLocationNameByRegType($type, Auth::user());

// //         $visits = $query
// //             ->select(
// //                 "store_code",
// //                 DB::raw("MIN(created_at) as first_visit_date")
// //             )
// //             ->whereBetween("created_at", [$currentMonth, $endMonth])
// //             ->groupBy("store_code")
// //             ->get();

// //         $encode = base64_encode(json_encode($visits));
// //         $data = $this->getData($encode, $type, $store_type, $canteenType);
        
        
// //         DB::beginTransaction();

// //         $sum = 0;

// //         try {
// //             if(!empty($data) && is_array($data)){
// //                 foreach ($data as $item) {

// //     // item ka store_code match karna hai visit ke store_code se
// //     $matchedVisit = $visits->firstWhere('store_code', $item->canteenid);

// //     if (!$matchedVisit) {
// //         continue; // agar match nhi mile to skip
// //     }

// //     $canteenId = $item->canteenid;
// //     $amount = $item->amount;
// //     $type = Auth::user()->reg_type;

// //     switch ($type) {
// //         case "Dma":
// //             if ($canteenType === "canteen") {
// //                 $percentageAmount = ($amount * 0.01) / 100; // 0.01%
// //             } else {
// //                 $percentageAmount = ($amount * 0.5) / 100; // 0.5%
// //             }
// //             break;

// //         default:
// //             $percentageAmount = 0;
// //             break;
// //     }

// //     $sum += $percentageAmount;

// //     $currentMonth = date("m");
// //     $currentYear = date("Y");

// //     // Now using matchedVisit
// //     $incomeHistory = Income::where("userid", $user_id)
// //         ->where("canteenid", $matchedVisit->store_code)
// //         ->where("income_type", "AMAI")
// //         ->whereMonth("date", $currentMonth)
// //         ->whereYear("date", $currentYear)
// //         ->first();

// //     if ($incomeHistory) {
// //         $incomeHistory->amount = $percentageAmount;
// //         $incomeHistory->inc_amount = 0;
// //         $incomeHistory->date = $matchedVisit->first_visit_date;
// //         $incomeHistory->store_type = $store_type;
// //         $incomeHistory->usr_type = $type;
// //         $incomeHistory->location = $locationName;
// //         $incomeHistory->income_type = 'AMAI';
// //         $incomeHistory->income_status = 'HOLD';
// //         $incomeHistory->update();
// //     } else {
// //         $income = new Income();
// //         $income->userid = $user_id;
// //         $income->usr_type = $type;
// //         $income->location = $locationName;
// //         $income->income_from = "Income From " . $matchedVisit->store_code;
// //         $income->canteenid = $matchedVisit->store_code;
// //         $income->amount = $percentageAmount;
// //         $income->inc_amount = 0;
// //         $income->date = $matchedVisit->first_visit_date;
// //         $income->store_type = $store_type;
// //         $income->income_type = 'AMAI';
// //         $income->income_status = 'HOLD';
// //         $income->save();
// //     }
// // }

// //             }else{
// //                 $sum = 0;
// //             }

// //             DB::commit();
// //             return response()->json([
// //                 "status" => true,
// //                 "msg" => "Fetched List!",
// //                 "data" => $sum,
// //             ]);
// //         } catch (\Exception $e) {
// //             DB::rollBack();
// //             return response()->json([
// //                 "status" => false,
// //                 "msg" => "Error: " . $e->getMessage(),
// //             ]);
// //         }
// //     }

//     public function getVisitorData(Request $request)
//     {
//     $user_id = Auth::user()->id;
//     $store_type = $request->store_type;
//     $canteenType = $request->canteen_type;

//     // Fetch visits of current month
//     $mnth = date("m");
//     $year = date("Y");
//     $startDate = "$year-$mnth-01 00:00:00";
//     $endDate = date("Y-m-t 23:59:59");

//     $type = Auth::user()->reg_type;
//     $locationName = $this->getLocationNameByRegType($type, Auth::user());

//     // ðŸ‘‰ get visits (first visit of each store)
//     $visits = Visitor::where("user_id", $user_id)
//         ->when($store_type, function ($q) use ($store_type) {
//             $q->where("store_type", $store_type);
//         })
//         ->whereBetween("created_at", [$startDate, $endDate])
//         ->select("store_code", DB::raw("MIN(created_at) as first_visit_date"))
//         ->groupBy("store_code")
//         ->get();

//     // If no visits â†’ no income
//     if ($visits->isEmpty()) {
//         return response()->json([
//             "status" => true,
//             "msg" => "No Visits Found!",
//             "data" => 0,
//         ]);
//     }

//     // API input encode
//     $encode = base64_encode(json_encode($visits));

//     // ðŸ‘‰ call external sale API
//     $data = $this->getData($encode, $type, $store_type, $canteenType);

//     DB::beginTransaction();
//     $sum = 0;

//     try {
//         if (!empty($data) && is_array($data)) {

//            foreach ($data as $item) {
               
               

//     // Clean API canteenid
//    $apiStore = strtolower(trim($item->canteenid));

//     // Clean VISIT store codes
//     $matchedVisit = $visits->first(function ($v) use ($apiStore) {
//         return strtolower(trim($v->store_code)) === $apiStore;
//     });

//     if (!$matchedVisit) {
//         continue;
//     }

//     $amount = floatval($item->amount);

//     if ($type == "Dma") {
//         if ($canteenType === "canteen") {
//             $percentageAmount = $amount * 0.0001;
//         } else {
//             $percentageAmount = $amount * 0.005;
//         }
//     } else {
//         $percentageAmount = 0;
//     }

//     $sum += $percentageAmount;

//     // Save income
//     $incomeHistory = Income::where("userid", $user_id)
//         ->where("canteenid", $matchedVisit->store_code)
//         ->where("income_type", "AMAI")
//         ->whereMonth("date", $mnth)
//         ->whereYear("date", $year)
//         ->first();

//     if ($incomeHistory) {

//         $incomeHistory->amount = $percentageAmount;
//         $incomeHistory->inc_amount = 0;
//         $incomeHistory->date = $matchedVisit->first_visit_date;
//         $incomeHistory->store_type = $store_type;
//         $incomeHistory->usr_type = $type;
//         $incomeHistory->location = $locationName;
//         $incomeHistory->income_status = "HOLD";
//         $incomeHistory->update();

//     } else {

//         $income = new Income();
//         $income->userid = $user_id;
//         $income->usr_type = $type;
//         $income->location = $locationName;
//         $income->income_from = "Income From " . $matchedVisit->store_code;
//         $income->canteenid = $matchedVisit->store_code;
//         $income->amount = $percentageAmount;
//         $income->inc_amount = 0;
//         $income->date = $matchedVisit->first_visit_date;
//         $income->store_type = $store_type;
//         $income->income_type = "AMAI";
//         $income->income_status = "HOLD";
//         $income->save();
//     }
// }

//         }

//         DB::commit();

//         return response()->json([
//             "status" => true,
//             "msg" => "Fetched List!",
//             "data" => round($sum, 4),
//         ]);

//     } catch (\Exception $e) {

//         DB::rollBack();

//         return response()->json([
//             "status" => false,
//             "msg" => "Error: " . $e->getMessage(),
//         ]);
//     }
// }



//     // public function getData($array, $type, $store_type, $canteenType = "")
//     // {
//     //     if ($store_type === "ADC") {
//     //         if ($canteenType === "canteen") {
//     //             $url =
//     //                 "https://ardhsainikmall.com/api/get-adc-sale-api/" .
//     //                 $array .
//     //                 "/" .
//     //                 $type;
//     //         } else {
//     //             $url =
//     //                 "https://api.abhhyam.com/api/v1/marketing/get-asc-sale-api/" .
//     //                 $array .
//     //                 "/" .
//     //                 $type;
                  
//     //         }
//     //     } elseif ($store_type === "DDC") {
//     //         $url =
//     //             "https://ardhsainikcanteen.in/api/get-ddc-sale-api/" .
//     //             $array .
//     //             "/" .
//     //             $type;
//     //     } elseif ($store_type === "ACS") {
//     //         if ($canteenType === "canteen") {
//     //             $url =
//     //                 "https://ardhsainikcanteen.in/api/get-acs-sale-api/" .
//     //                 $array .
//     //                 "/" .
//     //                 $type;
//     //         } else {
//     //             $url =
//     //                 "https://api.abhhyam.com/api/v1/marketing/get-acs-sale-api/" .
//     //                 $array .
//     //                 "/" .
//     //                 $type;
//     //         }
//     //     } elseif ($store_type === "AAC") {
//     //         $url =
//     //             "https://abhiaya.com/api/get-aac-sale-api/" .
//     //             $array .
//     //             "/" .
//     //             $type;
//     //     } elseif ($store_type === "MVS") {
//     //         $url =
//     //             "https://api.abhhyam.com/api/v1/marketing/get-mvs-sale-api/" . $array . "/" . $type;
//     //     } else {
//     //         $url = "";
//     //     }
        
//     //     $curl = curl_init();

//     //     curl_setopt_array($curl, [
//     //         CURLOPT_URL => $url,
//     //         CURLOPT_RETURNTRANSFER => true,
//     //         CURLOPT_ENCODING => "",
//     //         CURLOPT_MAXREDIRS => 10,
//     //         CURLOPT_TIMEOUT => 0,
//     //         CURLOPT_FOLLOWLOCATION => true,
//     //         CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
//     //         CURLOPT_CUSTOMREQUEST => "GET",
//     //     ]);

//     //     $response = curl_exec($curl);
//     //     curl_close($curl);

//     //     return json_decode($response);
//     // }
    
//     public function getData($array, $type, $store_type, $canteenType = "")
//     {
//     switch ($store_type) {

//         case "ADC":
//             if ($canteenType === "canteen") {
//                 $url = "https://ardhsainikmall.com/api/get-adc-sale-api/$array/$type";
//             } else {
//                 $url = "https://api.abhhyam.com/api/v1/marketing/get-asc-sale-api/$array/$type";
//             }
//             break;

//         case "DDC":
//             $url = "https://ardhsainikcanteen.in/api/get-ddc-sale-api/$array/$type";
//             break;

//         case "ACS":
//             if ($canteenType === "canteen") {
//                 $url = "https://ardhsainikcanteen.in/api/get-acs-sale-api/$array/$type";
//             } else {
//                 $url = "https://api.abhhyam.com/api/v1/marketing/get-acs-sale-api/$array/$type";
//             }
//             break;

//         case "AAC":
//             $url = "https://abhiaya.com/api/get-aac-sale-api/$array/$type";
//             break;

//         case "MVS":
//             $url = "https://api.abhhyam.com/api/v1/marketing/get-mvs-sale-api/$array/$type";
//             break;

//         default:
//             return [];
//     }

//     $curl = curl_init();

//     curl_setopt_array($curl, [
//         CURLOPT_URL => $url,
//         CURLOPT_RETURNTRANSFER => true,
//         CURLOPT_TIMEOUT => 20,
//         CURLOPT_FOLLOWLOCATION => true,
//     ]);

//     $response = curl_exec($curl);
//     curl_close($curl);

//     return json_decode($response);
// }

    
    
    
    
//     public function getLocationNameByRegType($type, $user)
//     {
//     $location = 'Unknown Location';

//     if ($type === 'Dma' && $user->assign_dma) {
//         $dd = District::where('id', $user->assign_dma)->first();
//         if ($dd) {
//             $location = $dd->dist_name;
//         }
//     } elseif ($type === 'Zma' && $user->assign_zma) {
//         $dd = Zones::where('id', $user->assign_zma)->first();
//         if ($dd) {
//             $location = $dd->zone_name;
//         }
//     } elseif ($type === 'Sma' && $user->assign_sma) {
//         $dd = States::where('id', $user->assign_sma)->first();
//         if ($dd) {
//             $location = $dd->state_name;
//         }
//     }

//     return $location;
// }


//     /**
//      * @param Request $request
//      * @return \Illuminate\Http\JsonResponse
//      * @process use for mark attendance of users
//      */
//     public function markAttendance(Request $request)
//     {
//         try {
//             $rules = [];
//             $rules["in_time"] = "required";
//             $rules["longitude"] = "required";
//             $rules["latitude"] = "required";

//             $validator = Validator::make($request->all(), $rules);

//             if ($validator->fails()) {
//                 return $this->sendResponse(false, $validator->errors()->first());
//                 exit();
//             } else {
//                 if (
//                     Attendance::where("userId", Auth::user()->id)
//                         ->whereDate("created_at", date("Y-m-d"))
//                         ->count() > 0
//                 ) {
//                     $user = Attendance::where("userId", Auth::user()->id)
//                         ->whereDate("created_at", date("Y-m-d"))
//                         ->first();
//                     return $this->sendResponse(true, "Success  !!", [$user]);
//                     exit();
//                 } else {
//                     $attData = new Attendance();
//                     $attData->in_longitude = $request->longitude;
//                     $attData->in_latitude = $request->latitude;
//                     $attData->in_time = $request->in_time;
//                     $attData->userId = Auth::user()->id;
//                     $attData->save();

//                     $userData = User::find(Auth::user()->id);
//                     $userData->live_status = 1;
//                     $userData->save();

//                     return $this->sendResponse(true, "Success  !!", [$attData]);
//                     exit();
//                 }
//             }
//         } catch (\Illuminate\Database\QueryException $e) {
//             return $this->sendResponse(false, "Something went wrong  !!", []);
//             exit();
//         }
//     }

//     /**
//      * @param Request $request
//      * @return \Illuminate\Http\JsonResponse
//      * @process use for update attendance
//      */
//     public function updateAttendance(Request $request)
//     {
//         try {
//             $rules = [];
//             $rules["out_time"] = "required";
//             $rules["id"] = "required|exists:attendances,id";
//             $rules["longitude"] = "required";
//             $rules["latitude"] = "required";

//             $validator = Validator::make($request->all(), $rules);

//             if ($validator->fails()) {
//                 return $this->sendResponse(false, $validator->errors()->first());
//                 exit();
//             } else {
//                 $attData = Attendance::find($request->id);
//                 $attData->out_longitude = $request->longitude;
//                 $attData->out_latitude = $request->latitude;
//                 $attData->out_time = $request->out_time;
//                 $attData->save();

//                 $user = User::find(Auth::user()->id);
//                 $user->live_status = 0;
//                 $user->save();

//                 return $this->sendResponse(true, "Success  !!", [$attData]);
//                 exit();
//             }
//         } catch (\Illuminate\Database\QueryException $e) {
//             return $this->sendResponse(false, "Something went wrong  !!", []);
//             exit();
//         }
//     }

//     /**
//      * @return \Illuminate\Http\JsonResponse
//      * @process use for get attendance data
//      */
//     public function getAttendance()
//     {
//         $result = Attendance::select("attendances.*", "users.name")
//             ->leftJoin("users", "users.id", "=", "attendances.approved_by")
//             ->where("userId", Auth::user()->id)
//             ->orderBy("id", "desc")
//             ->get();
//         return $this->sendResponse(true, "Success  !!", $result);
//         exit();
//     }

//     public function updateKyc(Request $request)
//     {
//         $user = Auth::user();

//         if (!$user) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => "User not found",
//             ]);
//         }

//         $validator = Validator::make($request->all(), [
//             'name' => 'nullable|string|max:255',
//             'aadhar_no' => 'nullable|string|max:12',
//             'aadhar_img' => 'nullable|image|mimes:jpeg,png,jpg|max:10240', // 10MB
//             'aadhar_back_img' => 'nullable|image|mimes:jpeg,png,jpg|max:10240', // 10MB
//         ]);

//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//         }

//         // Update Personal Info
//         if ($request->name) {
//             $user->name = $request->name;
//         }
//         if ($request->aadhar_no) {
//             $user->aadhar_no = $request->aadhar_no;
//         }

//         // Handle Images
//         if ($request->hasFile("aadhar_img")) {
//             $extension = $request->file('aadhar_img')->getClientOriginalExtension() ?: 'jpg';
//             $filename = uniqid(time()) . "_front." . $extension;
//             $path = "public/img/aadhar/" . $filename;
//             $request->file('aadhar_img')->move(public_path("img/aadhar"), $filename);
//             $user->aadhar_img = $path;
//         }

//         if ($request->hasFile("aadhar_back_img")) {
//             $extension = $request->file('aadhar_back_img')->getClientOriginalExtension() ?: 'jpg';
//             $filename = uniqid(time()) . "_back." . $extension;
//             $path = "public/img/aadhar/" . $filename;
//             $request->file('aadhar_back_img')->move(public_path("img/aadhar"), $filename);
//             $user->aadhar_back_img = $path;
//         }

//         // Handle other possible KYC fields
//         if ($request->hasFile("pan_img")) {
//             $extension = $request->file('pan_img')->getClientOriginalExtension() ?: 'jpg';
//             $filename = uniqid(time()) . "_pan." . $extension;
//             $path = "public/img/pan/" . $filename;
//             $request->file('pan_img')->move(public_path("img/pan"), $filename);
//             $user->pan_img = $path;
//         }

//         if ($request->has("pan_no")) $user->pan_no = $request->pan_no;
//         if ($request->has("bank_name")) $user->bank_name = $request->bank_name;
//         if ($request->has("branch_name")) $user->branch_name = $request->branch_name;
//         if ($request->has("account_number")) $user->account_number = $request->account_number;
//         if ($request->has("ifsc_code")) $user->ifsc_code = $request->ifsc_code;

//         $user->verify = 1; // Set to 1 (Requested)
//         $user->new = "App";
//         $result = $user->update();

//         if ($result) {
//             return response()->json([
//                 "status" => true,
//                 "msg" => "KYC Details Submitted Successfully! Waiting for approval.",
//             ]);
//         } else {
//             return response()->json([
//                 "status" => false,
//                 "msg" => "Something Went Wrong while saving!!",
//             ]);
//         }
//     }

//     public function updateReferby(Request $request)
//     {
//         $new = Auth::user();

//         $rules = [];

//         $validator = Validator::make($request->all(), $rules);

//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
//             $new->ref_name = $request->ref_name;
//             $new->ref_number = $request->ref_number;
//             $result = $new->update();

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow ! Data Update Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }

//     public function updateProfileimage(Request $request)
//     {
//         $new = Auth::user();

//         $rules = [];

//         $validator = Validator::make($request->all(), $rules);

//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
//             if ($request->file("profile_photo") != "") {
//                 $favicon =
//                     uniqid(time()) . "." . $request->profile_photo->extension();
//                 $image = "public/img/profile-photo/" . $favicon;
//                 $request->profile_photo->move(
//                     public_path("img/profile-photo"),
//                     $favicon
//                 );
//             } else {
//                 $image = "";
//             }

//             $new->profile_photo = $image;
//             $result = $new->update();

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow ! Profile Image Update Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }

//     //    Created By Hitesh

//     public function getStoreCount()
//     {
//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;
//             $ascCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "asc",
//                 "count"
//             );
//             $ddcCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "ddc",
//                 "count"
//             );
//             $acsCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "acs",
//                 "count"
//             );
//             $aacCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "aac",
//                 "count"
//             );
//             $mvsCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "mvs",
//                 "count"
//             );
//             $canteenAscCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "asc",
//                 "count",
//                 "store_search",
//                 "canteen"
//             );
//             $canteenAcsCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "acs",
//                 "count",
//                 "store_search",
//                 "canteen"
//             );
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $ascCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "asc",
//                 "count"
//             );
//             $ddcCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "ddc",
//                 "count"
//             );
//             $acsCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "acs",
//                 "count"
//             );
//             $aacCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "aac",
//                 "count"
//             );
//             $mvsCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "mvs",
//                 "count"
//             );
//             $canteenAscCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "asc",
//                 "count",
//                 "store_search",
//                 "canteen"
//             );
//             $canteenAcsCount = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "acs",
//                 "count",
//                 "store_search",
//                 "canteen"
//             );
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $ascCount = 0;
//                 $ddcCount = 0;
//                 $acsCount = 0;
//                 $aacCount = 0;
//                 $mvsCount = 0;
//                 $canteenAscCount = 0;
//                 $canteenAcsCount = 0;

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;
//                     $asc = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "asc",
//                         "count"
//                     );
//                     $ascCount += (int) $asc;
//                     $ddc = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "ddc",
//                         "count"
//                     );
//                     $ddcCount += (int) $ddc;
//                     $acs = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "acs",
//                         "count"
//                     );
//                     $acsCount += (int) $acs;
//                     $aac = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "aac",
//                         "count"
//                     );
//                     $aacCount += (int) $aac;
//                     $mvs = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "mvs",
//                         "count"
//                     );
//                     $mvsCount += (int) $mvs;
//                     $canteenAsc = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "asc",
//                         "count",
//                         "store_search",
//                         "canteen"
//                     );
//                     $canteenAscCount += (int) $canteenAsc;
//                     $canteenAcs = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "acs",
//                         "count",
//                         "store_search",
//                         "canteen"
//                     );
//                     $canteenAcsCount += (int) $canteenAcs;
//                     $canteenAscCount = 0;
//                     $canteenAcsCount = 0;
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Dma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();
//                     $ascCount = 0;
//                     $ddcCount = 0;
//                     $acsCount = 0;
//                     $aacCount = 0;
//                     $mvsCount = 0;
//                     $canteenAscCount = 0;
//                     $canteenAcsCount = 0;

//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }
//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();

//                         foreach ($district as $value) {
//                             $location = $value->dist_name;

//                             $asc = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "asc",
//                                 "count"
//                             );
//                             $ascCount += (int) $asc;
//                             $ddc = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "ddc",
//                                 "count"
//                             );
//                             $ddcCount += (int) $ddc;
//                             $acs = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "acs",
//                                 "count"
//                             );
//                             $acsCount += (int) $acs;
//                             $mvs = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "mvs",
//                                 "count"
//                             );
//                             $mvsCount += (int) $mvs;
//                             $canteenAsc = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "asc",
//                                 "count",
//                                 "store_search",
//                                 "canteen"
//                             );
//                             $canteenAscCount += (int) $canteenAsc;
//                             $canteenAcs = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "acs",
//                                 "count",
//                                 "store_search",
//                                 "canteen"
//                             );
//                             $canteenAcsCount += (int) $canteenAcs;
//                             $canteenAscCount = 0;
//                             $canteenAcsCount = 0;
//                         }
//                     }
//                 }
//             }
//         }

//         $output["ascCount"] = $ascCount;
//         $output["ddcCount"] = $ddcCount;
//         $output["acsCount"] = $acsCount;
//         $output["aacCount"] = $aacCount;
//         $output["mvsCount"] = $mvsCount;
//         $output["canteenAscCount"] = $canteenAscCount;
//         $output["canteenAcsCount"] = $canteenAcsCount;

//         return $this->sendResponse(true, "Success  !!", $output);
//     }

//     //    Created By Hitesh

//     //    Abhhyam Store data :
//     public function getAscStoreList(
//         Request $request,
//         $filter = "",
//         $dateMonth = "",
//         $dateYear = ""
//     ) {
//         if (!empty($request->search)) {
//             $search = $request->search;
//         } else {
//             $search = "store_search";
//         }

//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;

//             $ascData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "asc",
//                 "data",
//                 "store_search",
//                 "abhhyam",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($ascData, $data);
//             }
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $ascData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "asc",
//                 "data",
//                 "store_search",
//                 "abhhyam",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($ascData, $data);
//             }
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $ascData = [];

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;

//                     $listing = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "asc",
//                         "data",
//                         "store_search",
//                         "abhhyam",
//                         $filter,
//                         $dateMonth,
//                         $dateYear
//                     );
//                     foreach ($listing as $data) {
//                         array_push($ascData, $data);
//                     }
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Dma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();
//                     $ascData = [];
//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }

//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();

//                         foreach ($district as $value) {
//                             $location = $value->dist_name;

//                             $listing = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "asc",
//                                 "data",
//                                 "store_search",
//                                 "abhhyam",
//                                 $filter,
//                                 $dateMonth,
//                                 $dateYear
//                             );
//                             foreach ($listing as $data) {
//                                 array_push($ascData, $data);
//                             }
//                         }
//                     }
//                 }
//             }
//         }

//         return $this->sendResponse(true, "Success  !!", $ascData);
//     }

//     //  Ardhsainik canteen store data :

//     public function getAscCanteenStoreList(
//         Request $request,
//         $filter = "",
//         $dateMonth = "",
//         $dateYear = ""
//     ) {
//         if (!empty($request->search)) {
//             $search = $request->search;
//         } else {
//             $search = "store_search";
//         }

//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;

//             $ascData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "asc",
//                 "data",
//                 "store_search",
//                 "canteen",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($ascData, $data);
//             }
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $ascData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "asc",
//                 "data",
//                 "store_search",
//                 "canteen",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($ascData, $data);
//             }
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $ascData = [];

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;

//                     $listing = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "asc",
//                         "data",
//                         "store_search",
//                         "canteen",
//                         $filter,
//                         $dateMonth,
//                         $dateYear
//                     );
//                     foreach ($listing as $data) {
//                         array_push($ascData, $data);
//                     }
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Dma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();
//                     $ascData = [];
//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }

//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();

//                         foreach ($district as $value) {
//                             $location = $value->dist_name;

//                             $listing = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "asc",
//                                 "data",
//                                 "store_search",
//                                 "canteen",
//                                 $filter,
//                                 $dateMonth,
//                                 $dateYear
//                             );
//                             foreach ($listing as $data) {
//                                 array_push($ascData, $data);
//                             }
//                         }
//                     }
//                 }
//             }
//         }

//         return $this->sendResponse(true, "Success  !!", $ascData);
//     }

//     //    Created By Hitesh

//     //    DDC
//     public function getDdcStoreList(
//         Request $request,
//         $filter = "",
//         $dateMonth = "",
//         $dateYear = ""
//     ) {
//         if (!empty($request->search)) {
//             $search = $request->search;
//         } else {
//             $search = "store_search";
//         }

//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;

//             $ddcData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "ddc",
//                 "data",
//                 "store_search",
//                 "abhhyam",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($ddcData, $data);
//             }
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $ddcData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "ddc",
//                 "data",
//                 "store_search",
//                 "abhhyam",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($ddcData, $data);
//             }
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $ddcData = [];

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;

//                     $listing = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "ddc",
//                         "data",
//                         "store_search",
//                         "abhhyam",
//                         $filter,
//                         $dateMonth,
//                         $dateYear
//                     );
//                     foreach ($listing as $data) {
//                         array_push($ddcData, $data);
//                     }
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Dma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();

//                     $ddcData = [];

//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }

//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();

//                         foreach ($district as $value) {
//                             $location = $value->dist_name;

//                             $listing = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "ddc",
//                                 "data",
//                                 "store_search",
//                                 "abhhyam",
//                                 $filter,
//                                 $dateMonth,
//                                 $dateYear
//                             );
//                             foreach ($listing as $data) {
//                                 array_push($ddcData, $data);
//                             }
//                         }
//                     }
//                 }
//             }
//         }

//         return $this->sendResponse(true, "Success  !!", $ddcData);
//     }

//     //    Created By Hitesh

//     //    Abhhyam Canteen Store

//     public function getAcsStoreList(
//         Request $request,
//         $filter = "",
//         $dateMonth = "",
//         $dateYear = ""
//     ) {
//         if (!empty($request->search)) {
//             $search = $request->search;
//         } else {
//             $search = "store_search";
//         }

//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;

//             $acsData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "acs",
//                 "data",
//                 "store_search",
//                 "abhhyam",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($acsData, $data);
//             }
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $acsData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "acs",
//                 "data",
//                 "store_search",
//                 "abhhyam",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             if (!empty($listing) && is_array($listing)) {
//     foreach ($listing as $data) {
//         array_push($acsData, $data);
//     }
// } else {
   
// }
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $acsData = [];

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;

//                     $listing = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "acs",
//                         "data",
//                         "store_search",
//                         "abhhyam",
//                         $filter,
//                         $dateMonth,
//                         $dateYear
//                     );
//                     foreach ($listing as $data) {
//                         array_push($acsData, $data);
//                     }
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Dma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();
//                     $acsData = [];
//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }

//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();

//                         foreach ($district as $value) {
//                             $location = $value->dist_name;

//                             $listing = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "acs",
//                                 "data",
//                                 "store_search",
//                                 "abhhyam",
//                                 $filter,
//                                 $dateMonth,
//                                 $dateYear
//                             );
//                             foreach ($listing as $data) {
//                                 array_push($acsData, $data);
//                             }
//                         }
//                     }
//                 }
//             }
//         }

//         return $this->sendResponse(true, "Success  !!", $acsData);
//     }

//     // Ardhsainik Acs Canteen Data :

//     public function getAcsCanteenStoreList(
//         Request $request,
//         $filter = "",
//         $dateMonth = "",
//         $dateYear = ""
//     ) {
//         if (!empty($request->search)) {
//             $search = $request->search;
//         } else {
//             $search = "store_search";
//         }

//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;

//             $acsData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "acs",
//                 "data",
//                 "store_search",
//                 "canteen",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($acsData, $data);
//             }
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $acsData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "acs",
//                 "data",
//                 "store_search",
//                 "canteen",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($acsData, $data);
//             }
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $acsData = [];

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;

//                     $listing = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "acs",
//                         "data",
//                         "store_search",
//                         "canteen",
//                         $filter,
//                         $dateMonth,
//                         $dateYear
//                     );
//                     foreach ($listing as $data) {
//                         array_push($acsData, $data);
//                     }
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Dma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();
//                     $acsData = [];
//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }

//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();

//                         foreach ($district as $value) {
//                             $location = $value->dist_name;

//                             $listing = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "acs",
//                                 "data",
//                                 "store_search",
//                                 "canteen",
//                                 $filter,
//                                 $dateMonth,
//                                 $dateYear
//                             );
//                             foreach ($listing as $data) {
//                                 array_push($acsData, $data);
//                             }
//                         }
//                     }
//                 }
//             }
//         }

//         return $this->sendResponse(true, "Success  !!", $acsData);
//     }

//     // Created By Raghu Abhiaya:

//     public function getAacStoreList(Request $request)
//     {
//         if (!empty($request->search)) {
//             $search = $request->search;
//         } else {
//             $search = "store_search";
//         }

//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;

//             $aacData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "aac",
//                 "data",
//                 $search
//             );
//             foreach ($listing as $data) {
//                 array_push($ascData, $data);
//             }
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $ascData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "aac",
//                 "data",
//                 $search
//             );
//             foreach ($listing as $data) {
//                 array_push($ascData, $data);
//             }
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $ascData = [];

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;

//                     $listing = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "aac",
//                         "data",
//                         $search
//                     );
//                     foreach ($listing as $data) {
//                         array_push($ascData, $data);
//                     }
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Dma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();
//                     $ascData = [];
//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }

//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();

//                         foreach ($district as $value) {
//                             $location = $value->dist_name;

//                             $listing = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "aac",
//                                 "data",
//                                 $search
//                             );
//                             foreach ($listing as $data) {
//                                 array_push($ascData, $data);
//                             }
//                         }
//                     }
//                 }
//             }
//         }

//         return $this->sendResponse(true, "Success  !!", $aacData);
//     }

//     public function getMvsStoreList(
//         Request $request,
//         $filter = "",
//         $dateMonth = "",
//         $dateYear = ""
//     ) {
//         if (!empty($request->search)) {
//             $search = $request->search;
//         } else {
//             $search = "store_search";
//         }

//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;

//             $mvsData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "mvs",
//                 "data",
//                 "store_search",
//                 "",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($mvsData, $data);
//             }
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $mvsData = [];

//             $listing = $this->getStoreDataUsingCurl(
//                 $type,
//                 $location,
//                 "mvs",
//                 "data",
//                 "store_search",
//                 "",
//                 $filter,
//                 $dateMonth,
//                 $dateYear
//             );
//             foreach ($listing as $data) {
//                 array_push($mvsData, $data);
//             }
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $mvsData = [];

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;

//                     $listing = $this->getStoreDataUsingCurl(
//                         $type,
//                         $location,
//                         "mvs",
//                         "data",
//                         "store_search",
//                         "",
//                         $filter,
//                         $dateMonth,
//                         $dateYear
//                     );
//                     foreach ($listing as $data) {
//                         array_push($mvsData, $data);
//                     }
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Dma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();
//                     $mvsData = [];
//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }

//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();

//                         foreach ($district as $value) {
//                             $location = $value->dist_name;

//                             $listing = $this->getStoreDataUsingCurl(
//                                 $type,
//                                 $location,
//                                 "mvs",
//                                 "data",
//                                 "store_search",
//                                 "",
//                                 $filter,
//                                 $dateMonth,
//                                 $dateYear
//                             );
//                             foreach ($listing as $data) {
//                                 array_push($mvsData, $data);
//                             }
//                         }
//                     }
//                 }
//             }
//         }

//         return $this->sendResponse(true, "Success  !!", $mvsData);
//     }

//     public function getStoreSaleCount()
//     {
//         $data = User::where("id", Auth::user()->id)->first();

//         // if ($data->reg_type === "Sma") {
//         //     $type = $data->reg_type;
//         //     $key = States::where("id", $data->assign_sma)->first();
//         //     $location = $key->state_name;
//         //     $ascCount = $this->getSaleDataUsingCurl(
//         //         $type,
//         //         $location,
//         //         "asc",
//         //         "count"
//         //     );
//         //     $acsCount = $this->getSaleDataUsingCurl(
//         //         $type,
//         //         $location,
//         //         "acs",
//         //         "count"
//         //     );
//         //     $ddcCount = $this->getSaleDataUsingCurl(
//         //         $type,
//         //         $location,
//         //         "ddc",
//         //         "count"
//         //     );
//         //     $aacCount = $this->getSaleDataUsingCurl(
//         //         $type,
//         //         $location,
//         //         "aac",
//         //         "count"
//         //     );
//         //     $mvsCount = $this->getSaleDataUsingCurl(
//         //         $type,
//         //         $location,
//         //         "mvs",
//         //         "count"
//         //     );
//         //     $canteenAscCount = $this->getSaleDataUsingCurl(
//         //         $type,
//         //         $location,
//         //         "asc",
//         //         "count",
//         //         "canteen"
//         //     );
//         //     $canteenAcsCount = $this->getSaleDataUsingCurl(
//         //         $type,
//         //         $location,
//         //         "acs",
//         //         "count",
//         //         "canteen"
//         //     );
//         // } else
        
//         if ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $ascCount = $this->getSaleDataUsingCurl(
//                 $type,
//                 $location,
//                 "asc",
//                 "count"
//             );
//             $acsCount = $this->getSaleDataUsingCurl(
//                 $type,
//                 $location,
//                 "acs",
//                 "count"
//             );
//             $ddcCount = $this->getSaleDataUsingCurl(
//                 $type,
//                 $location,
//                 "ddc",
//                 "count"
//             );
//             $aacCount = $this->getSaleDataUsingCurl(
//                 $type,
//                 $location,
//                 "aac",
//                 "count"
//             );
//             $mvsCount = $this->getSaleDataUsingCurl(
//                 $type,
//                 $location,
//                 "mvs",
//                 "count"
//             );
//             $canteenAscCount = $this->getSaleDataUsingCurl(
//                 $type,
//                 $location,
//                 "asc",
//                 "count",
//                 "canteen"
//             );
//             $canteenAcsCount = $this->getSaleDataUsingCurl(
//                 $type,
//                 $location,
//                 "acs",
//                 "count",
//                 "canteen"
//             );
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $ascCount = 0;
//                 $acsCount = 0;
//                 $ddcCount = 0;
//                 $aacCount = 0;
//                 $mvsCount = 0;
//                 $canteenAscCount = 0;
//                 $canteenAcsCount = 0;

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;
//                     $asc = $this->getSaleDataUsingCurl(
//                         $type,
//                         $location,
//                         "asc",
//                         "count"
//                     );
//                     $ascCount += (int) $asc;
//                     $acs = $this->getSaleDataUsingCurl(
//                         $type,
//                         $location,
//                         "acs",
//                         "count"
//                     );
//                     $acsCount += (int) $acs;
//                     $ddc = $this->getSaleDataUsingCurl(
//                         $type,
//                         $location,
//                         "ddc",
//                         "count"
//                     );
//                     $ddcCount += (int) $ddc;
//                     $aac = $this->getSaleDataUsingCurl(
//                         $type,
//                         $location,
//                         "aac",
//                         "count"
//                     );
//                     $aacCount += (int) $aac;
//                     $mvs = $this->getSaleDataUsingCurl(
//                         $type,
//                         $location,
//                         "mvs",
//                         "count"
//                     );
//                     $mvsCount += (int) $mvs;
//                     $canteenAsc = $this->getSaleDataUsingCurl(
//                         $type,
//                         $location,
//                         "asc",
//                         "count",
//                         "canteen"
//                     );
//                     $canteenAscCount += (int) $canteenAsc;
//                     $canteenAcs = $this->getSaleDataUsingCurl(
//                         $type,
//                         $location,
//                         "acs",
//                         "count",
//                         "canteen"
//                     );
//                     $canteenAcsCount += (int) $canteenAcs;
//                     $canteenAscCount = 0;
//                     $canteenAcsCount = 0;
//                 }
//             }
//         }
//         // elseif ($data->reg_type === "Cma") {
//         //     $type = "Dma";
//         //     $circles = Circles::where("id", "=", $data->assign_cma)->first();
//         //     if (!empty($circles)) {
//         //         $circleZone = $circles->zone;
//         //         $zoneExplode = explode(",", $circleZone);
//         //         if (!empty($zoneExplode)) {
//         //             $zones = Zones::select("district")
//         //                 ->whereIn("zone_name", $zoneExplode)
//         //                 ->get();
//         //             $ascCount = 0;
//         //             $acsCount = 0;
//         //             $ddcCount = 0;
//         //             $aacCount = 0;
//         //             $mvsCount = 0;
//         //             $canteenAscCount = 0;
//         //             $canteenAcsCount = 0;

//         //             $districtArray = [];
//         //             foreach ($zones as $val) {
//         //                 $districtExplode = explode(",", $val->district);
//         //                 foreach ($districtExplode as $value) {
//         //                     array_push($districtArray, $value);
//         //                 }
//         //             }
//         //             if (count($districtArray) > 0) {
//         //                 $district = District::select("dist_name")
//         //                     ->whereIn("dist_name", $districtArray)
//         //                     ->get();

//         //                 foreach ($district as $value) {
//         //                     $location = $value->dist_name;

//         //                     $asc = $this->getSaleDataUsingCurl(
//         //                         $type,
//         //                         $location,
//         //                         "asc",
//         //                         "count"
//         //                     );
//         //                     $ascCount += (int) $asc;
//         //                     $acs = $this->getSaleDataUsingCurl(
//         //                         $type,
//         //                         $location,
//         //                         "acs",
//         //                         "count"
//         //                     );
//         //                     $acsCount += (int) $acs;
//         //                     $ddc = $this->getSaleDataUsingCurl(
//         //                         $type,
//         //                         $location,
//         //                         "ddc",
//         //                         "count"
//         //                     );
//         //                     $ddcCount += (int) $ddc;
//         //                     $aac = $this->getSaleDataUsingCurl(
//         //                         $type,
//         //                         $location,
//         //                         "aac",
//         //                         "count"
//         //                     );
//         //                     $aacCount += (int) $aac;
//         //                     $mvs = $this->getSaleDataUsingCurl(
//         //                         $type,
//         //                         $location,
//         //                         "mvs",
//         //                         "count"
//         //                     );
//         //                     $mvsCount += (int) $mvs;
//         //                     $canteenAsc = $this->getSaleDataUsingCurl(
//         //                         $type,
//         //                         $location,
//         //                         "asc",
//         //                         "count",
//         //                         "canteen"
//         //                     );
//         //                     $canteenAscCount += (int) $canteenAsc;
//         //                     $canteenAcs = $this->getSaleDataUsingCurl(
//         //                         $type,
//         //                         $location,
//         //                         "acs",
//         //                         "count",
//         //                         "canteen"
//         //                     );
//         //                     $canteenAcsCount += (int) $canteenAcs;
//         //                     $canteenAscCount = 0;
//         //                     $canteenAcsCount = 0;
//         //                 }
//         //             }
//         //         }
//         //     }
//         // }

//         $output["ascSaleCount"] = $ascCount;
//         $output["acsSaleCount"] = $acsCount;
//         $output["ddcSaleCount"] = $ddcCount;
//         $output["aacSaleCount"] = $aacCount;
//         $output["mvsSaleCount"] = $mvsCount;
//         $output["canteenAscCount"] = $canteenAscCount;
//         $output["canteenAcsCount"] = $canteenAcsCount;

//         return $this->sendResponse(true, "Success  !!", $output);
//     }

//     public function getMonthlyJoiningCount()
//     {
//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;
//             $ascJoiningCount = $this->getMonthlyJoining(
//                 $type,
//                 $location,
//                 "asc",
//                 "count"
//             );
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $ascJoiningCount = $this->getMonthlyJoining(
//                 $type,
//                 $location,
//                 "asc",
//                 "count"
//             );
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $ascJoiningCount = 0;

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;
//                     $asc = $this->getMonthlyJoining(
//                         $type,
//                         $location,
//                         "asc",
//                         "count"
//                     );
//                     $ascJoiningCount += (int) $asc;
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Dma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();
//                     $ascJoiningCount = 0;

//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }
//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();

//                         foreach ($district as $value) {
//                             $location = $value->dist_name;

//                             $asc = $this->getMonthlyJoining(
//                                 $type,
//                                 $location,
//                                 "asc",
//                                 "count"
//                             );
//                             $ascJoiningCount += (int) $asc;
//                         }
//                     }
//                 }
//             }
//         }

//         return $this->sendResponse(true, "Success  !!", $ascJoiningCount);
//     }

//     public function getMemMonthlyJoining()
//     {
//         $data = User::where("id", Auth::user()->id)->first();
//         $ascJoiningList = [];

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;
//             $ascJoiningList = $this->getMemberMonthlyJoining(
//                 $type,
//                 $location,
//                 "asc",
//                 "data"
//             );
//             $acsJoiningList = $this->getMemberMonthlyJoining(
//                 $type,
//                 $location,
//                 "acs",
//                 "data"
//             );
//             $mvsJoiningList = $this->getMemberMonthlyJoining(
//                 $type,
//                 $location,
//                 "mvs",
//                 "data"
//             );
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;
//             $ascJoiningList = $this->getMemberMonthlyJoining(
//                 $type,
//                 $location,
//                 "asc",
//                 "data"
//             );
//             $acsJoiningList = $this->getMemberMonthlyJoining(
//                 $type,
//                 $location,
//                 "acs",
//                 "data"
//             );
//             $mvsJoiningList = $this->getMemberMonthlyJoining(
//                 $type,
//                 $location,
//                 "mvs",
//                 "data"
//             );
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Dma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $ascJoiningList = 0;
//                 $acsJoiningList = 0;
//                 $mvsJoiningList = 0;

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;
//                     $asc = $this->getMemberMonthlyJoining(
//                         $type,
//                         $location,
//                         "asc",
//                         "data"
//                     );
//                     $ascJoiningList += (int) $asc;
//                     $acs = $this->getMemberMonthlyJoining(
//                         $type,
//                         $location,
//                         "acs",
//                         "data"
//                     );
//                     $acsJoiningList += (int) $acs;
//                     $mvs = $this->getMemberMonthlyJoining(
//                         $type,
//                         $location,
//                         "mvs",
//                         "data"
//                     );
//                     $mvsJoiningList += (int) $mvs;
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Dma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();
//                     $ascJoiningList = 0;
//                     $acsJoiningList = 0;
//                     $mvsJoiningList = 0;

//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }
//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();
//                         foreach ($district as $value) {
//                             $location = $value->dist_name;
//                             $asc = $this->getMemberMonthlyJoining(
//                                 $type,
//                                 $location,
//                                 "asc",
//                                 "data"
//                             );
//                             $ascJoiningList += (int) $asc;
//                             $acs = $this->getMemberMonthlyJoining(
//                                 $type,
//                                 $location,
//                                 "acs",
//                                 "data"
//                             );
//                             $acsJoiningList += (int) $acs;
//                             $mvs = $this->getMemberMonthlyJoining(
//                                 $type,
//                                 $location,
//                                 "mvs",
//                                 "data"
//                             );
//                             $mvsJoiningList += (int) $mvs;
//                         }
//                     }
//                 }
//             }
//         }

//         $decodedData = json_decode($ascJoiningList, true);
//         $decodedData = json_decode($acsJoiningList, true);
//         $decodedData = json_decode($mvsJoiningList, true);

//         return response()->json([
//             "status" => true,
//             "msg" => "Joining List!",
//             "data" => $decodedData,
//         ]);
//     }

//     public function getMonthlyJoiningList()
//     {
//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Sma") {
//             $type = $data->reg_type;
//             $key = States::where("id", $data->assign_sma)->first();
//             $location = $key->state_name;
//             $ascJoinList = $this->getMontlyJoiningList(
//                 $type,
//                 $location,
//                 "asc",
//                 "count"
//             );
//             $acsJoinList = $this->getMontlyJoiningList(
//                 $type,
//                 $location,
//                 "acs",
//                 "count"
//             );
//             $mvsJoinList = $this->getMontlyJoiningList(
//                 $type,
//                 $location,
//                 "mvs",
//                 "count"
//             );
//         } elseif ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;
//             $ascJoinList = $this->getMontlyJoiningList(
//                 $type,
//                 $location,
//                 "asc",
//                 "count"
//             );
//             $acsJoinList = $this->getMontlyJoiningList(
//                 $type,
//                 $location,
//                 "acs",
//                 "count"
//             );
//             $mvsJoinList = $this->getMontlyJoiningList(
//                 $type,
//                 $location,
//                 "mvs",
//                 "count"
//             );
//         } elseif ($data->reg_type === "Zma") {
//             $type = "Zma";
//             $zones = Zones::where("id", $data->assign_zma)->first();
//             if (!empty($zones)) {
//                 $zoneDistrict = $zones->district;
//                 $districtExplode = explode(",", $zoneDistrict);
//                 $district = District::whereIn(
//                     "dist_name",
//                     $districtExplode
//                 )->get();

//                 $ascJoinList = 0;
//                 $acsJoinList = 0;
//                 $mvsJoinList = 0;

//                 foreach ($district as $value) {
//                     $location = $value->dist_name;
//                     $asc = $this->getMontlyJoiningList(
//                         $type,
//                         $location,
//                         "asc",
//                         "count"
//                     );
//                     $ascJoinList += (int) $asc;
//                     $acs = $this->getMontlyJoiningList(
//                         $type,
//                         $location,
//                         "acs",
//                         "count"
//                     );
//                     $acsJoinList += (int) $acs;
//                     $mvs = $this->getMontlyJoiningList(
//                         $type,
//                         $location,
//                         "mvs",
//                         "count"
//                     );
//                     $mvsJoinList += (int) $mvs;
//                 }
//             }
//         } elseif ($data->reg_type === "Cma") {
//             $type = "Cma";
//             $circles = Circles::where("id", "=", $data->assign_cma)->first();
//             if (!empty($circles)) {
//                 $circleZone = $circles->zone;
//                 $zoneExplode = explode(",", $circleZone);
//                 if (!empty($zoneExplode)) {
//                     $zones = Zones::select("district")
//                         ->whereIn("zone_name", $zoneExplode)
//                         ->get();

//                     $ascJoinList = 0;
//                     $acsJoinList = 0;
//                     $mvsJoinList = 0;

//                     $districtArray = [];
//                     foreach ($zones as $val) {
//                         $districtExplode = explode(",", $val->district);
//                         foreach ($districtExplode as $value) {
//                             array_push($districtArray, $value);
//                         }
//                     }
//                     if (count($districtArray) > 0) {
//                         $district = District::select("dist_name")
//                             ->whereIn("dist_name", $districtArray)
//                             ->get();

//                         foreach ($district as $value) {
//                             $location = $value->dist_name;

//                             $asc = $this->getMontlyJoiningList(
//                                 $type,
//                                 $location,
//                                 "asc",
//                                 "count"
//                             );
//                             $ascJoinList += (int) $asc;
//                             $acs = $this->getMontlyJoiningList(
//                                 $type,
//                                 $location,
//                                 "acs",
//                                 "count"
//                             );
//                             $acsJoinList += (int) $acs;
//                             $mvs = $this->getMontlyJoiningList(
//                                 $type,
//                                 $location,
//                                 "mvs",
//                                 "count"
//                             );
//                             $mvsJoinList += (int) $mvs;
//                         }
//                     }
//                 }
//             }
//         }

//         $output["ascJoinList"] = $ascJoinList;
//         $output["acsJoinList"] = $acsJoinList;
//         $output["mvsJoinList"] = $mvsJoinList;

//         return $this->sendResponse(true, "Success  !!", $output);
//     }

//     public function addSubUser(Request $request)
//     {
//         $rules = [
//             "name" => "required",
//             "mobile" => "required|unique:users,mobile",
//         ];

//         $validator = Validator::make($request->all(), $rules);

//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
//             $new = new User();
//             $new->name = $request->name;
//             $new->email = $request->email;
//             $new->mobile = $request->mobile;
//             $new->address = $request->address;
//             $new->password = bcrypt($request->mobile);
//             $new->parent_id = Auth::user()->id;
//             $new->team_type = "Child";
//             $result = $new->save();

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow ! Sub User Register Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }

//     public function getSubUserList()
//     {
//         $visit = User::where("parent_id", Auth::user()->id)->get();

//         return response()->json([
//             "status" => true,
//             "msg" => "Sub User List!",
//             "data" => $visit,
//         ]);
//     }
    
//     public function getPpsTeamVisit()
//     {
//         $visit = NewVisit::select('id','username','store_name','store_type','shop_type','name','mobile','state','district','pincode','visit_date')->where("parent", Auth::user()->id)->get();

//         return response()->json([
//             "status" => true,
//             "msg" => "PPS NEW VISIT LIST!",
//             "data" => $visit,
//         ]);
//     }
    
//     public function getRefrellistTeam()
//     {
//     $visit = User::select('id', 'serial_no', 'name', 'mobile', 'state', 'pincode', 'created_at')
//         ->where("serial_no", '!=', null)
//         ->where('refrel_code', Auth::user()->serial_no)
//         ->orderBy('created_at', 'desc')
//         ->get()
//         ->map(function ($user) {
//             $referralCount = User::where('refrel_code', $user->serial_no)->count();
//             $user->referral_count = $referralCount;
//             return $user;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "REFERRAL TEAM LIST!",
//         "data" => $visit,
//     ]);
// }

    
//     public function getRegularTeamVisit()
//     {
//         $visit = Visitor::select('id','user_id','store_code','store_type','visit_date')->where("parent", Auth::user()->id)
//         ->orderBy('created_at', 'desc')->get();

//         return response()->json([
//             "status" => true,
//             "msg" => "REGULAR VISIT LIST!",
//             "data" => $visit,
//         ]);
//     }
    
//     public function getTeamPayStatus()
//     {
//     $payment = User::select(
//         'users.id', 'users.serial_no', 'users.refrel_code', 'users.name', 'users.state', 
//         'users.city', 'users.pincode', 'users.created_at', 'users.payment_status', 
//         'payments.amount'
//     )
//     ->join('payments', 'users.id', '=', 'payments.user_id')
//     ->where('users.type', 'Registration')
//     ->where('users.refrel_code', Auth::user()->serial_no)
//     ->where('users.id', '!=', Auth::user()->id)
//     ->orderBy('created_at', 'desc')
//     ->get()
//     ->map(function($user) {

//     if ($user->payment_status === 'Pending') {
    
//     $user->payment_status = 'Pending';
    
//     } elseif ($user->amount == 1000 && $user->payment_status === 'Complete') {
    
//     $user->payment_status = 'Basic Payment Complete';
    
//     } elseif (in_array($user->amount, [5100, 3000, 31000]) && $user->payment_status === 'Complete') {
    
//     $user->payment_status = 'Agreement Complete';
    
//     }

// // No more "Unknown"

// return $user;

//     });


//     return response()->json([
//         "status" => true,
//         "msg" => "Team Payment List",
//         "data" => $payment,
//     ]);
// }

//     public function getUserRefrelIncome()
//     {
//     $currentMonth = date('m'); 
//     $currentYear = date('Y');

//     $payments = RefAmount::select('ref_amount', 'extra_bonus')
//         ->where('refrel_code', Auth::user()->serial_no)
//         ->whereMonth('date', $currentMonth) 
//         ->whereYear('date', $currentYear) 
//         ->get();

//     $total_income = $payments->sum(function ($payment) {
//         return $payment->ref_amount + $payment->extra_bonus;
//     });

//     if ($total_income == null) {
//         $total_income = 0;
//     }

//     $response_data = [
//         "total_income" => $total_income,
//     ];

//     return response()->json([
//         "status" => true,
//         "msg" => "Referral Income List",
//         "data" => $response_data,
//     ]);
// }

 

//     public function getUserRefrelIncomeList()
//     {
//     $payments = User::select(
//         'users.id',
//         'users.name',
//         'users.serial_no',
//         'users.refrel_code',
//         'payments.amount',
//         'payments.refrel_code'
//     )
//     ->join('payments', 'users.id', '=', 'payments.user_id')
//     ->where('payments.amount', '>=', 10000)
//     ->where('users.payment_status', 'Complete')
//     ->where('users.type', 'Registration')
//     ->where('payments.refrel_code', Auth::user()->serial_no)
//     ->where('users.refrel_code', Auth::user()->serial_no)
//     ->where('users.id', '!=', Auth::user()->id)
//     ->get();

//     $total_income = 0;
    
//     foreach ($payments as $payment) {
//         if ($payment->serial_no === "AMA001") {
//             $total_income += 30000; 
//         } else {
//             $payment->amount = 6000;
//             $total_income += 6000;
//         }
//     }

//     return response()->json([
//         "status" => true,
//         "msg" => "Referral Income List",
//         "data" => $payments,
//     ]);
// }



//     public function getOpenmvsListbyAdvisor()
//     {
//         $visit = MvsDetail::select(
//             "id",
//             "to_name",
//             "to_mobile",
//             "to_city",
//             "to_vencode",
//             "sel_package",
//             "pack_amount",
//             "dma_amount",
//             "zma_amount",
//             "cma_amount",
//             "sma_amount",
//             "nma_amount"
//         )
//             ->where("userid", Auth::user()->id)
//             ->get();

//         return response()->json([
//             "status" => true,
//             "msg" => "Open Mvs List!",
//             "data" => $visit,
//         ]);
//     }

//     public function getOpenmvsListbyAdvisorCount()
//     {
//         $visit = MvsDetail::where("userid", Auth::user()->id)->count();

//         return response()->json([
//             "status" => true,
//             "msg" => "Open Mvs List Count!",
//             "data" => $visit,
//         ]);
//     }

//     public function getStoreCodeList(Request $request)
//     {
//         if ($request->type === "ASC") {
//             $url =
//                 "https://ardhsainikcanteen.in/api/running-asc-store-code/ASC";
//         } elseif ($request->type === "ACS") {
//             $url =
//                 "https://ardhsainikcanteen.in/api/running-acs-store-code/ACS";
//         } elseif ($request->type === "DDC") {
//             $url =
//                 "https://ardhsainikcanteen.in/api/running-ddc-store-code/DDC";
//         } elseif ($request->type === "MVS") {
//             $url = "https://api.abhhyam.com/api/v1/marketing/get-vendor-code/MVS";
//         } elseif ($request->type === "ADC") {
//             $url = "https://ardhsainikmall.com/api/running-adc-store-code/ADC";
//         } else {
//             $url = "";
//         }

//         $curl = curl_init();

//         curl_setopt_array($curl, [
//             CURLOPT_URL => $url,
//             CURLOPT_RETURNTRANSFER => true,
//             CURLOPT_ENCODING => "",
//             CURLOPT_MAXREDIRS => 10,
//             CURLOPT_TIMEOUT => 0,
//             CURLOPT_FOLLOWLOCATION => true,
//             CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
//             CURLOPT_CUSTOMREQUEST => "GET",
//         ]);

//         $response = curl_exec($curl);
//         curl_close($curl);

//         $json_decode = json_decode($response);

//         if (empty($json_decode)) {
//             $result = [];
//         } else {
//             $result = $json_decode;
//         }

//         return response()->json([
//             "status" => true,
//             "msg" => "Store Code List!",
//             "data" => $result,
//         ]);
//     }

//     // Abhhyam STore list api (ASC):

//     public function getAbhhyamStoreList(Request $request,$filter = "",$dateMonth = "",$dateYear = "")
//     {
//         if (!empty($request->search)) {
//             $search = $request->search;
//         } else {
//             $search = "store_search";
//         }

//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $ascData = $this->getAbhhyamJoiningList("asc", $type, $location,$filter = "",$dateMonth = "",$dateYear = "");
//         } 

//         return $this->sendResponse(true, "Success  !!", $ascData);
//     }

//     // Abhhyam Store list api (Acs) :

//     public function getAbhhyamAcsList(Request $request,$filter = "",$dateMonth = "",$dateYear = "")
//     {
//         if (!empty($request->search)) {
//             $search = $request->search;
//         } else {
//             $search = "store_search";
//         }

//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $ascData = $this->getAbhhyamJoiningList("acs", $type, $location,$filter = "",$dateMonth = "",$dateYear = "");
//         } 

//         return $this->sendResponse(true, "Success  !!", $ascData);
//     }

//     // Abhhyam Store list api (Ven) :

//     public function getAbhhyamVenList(Request $request,$filter = "",$dateMonth = "",$dateYear = "")
//     {
//         if (!empty($request->search)) {
//             $search = $request->search;
//         } else {
//             $search = "store_search";
//         }

//         $data = User::where("id", Auth::user()->id)->first();

//         if ($data->reg_type === "Dma") {
//             $type = $data->reg_type;
//             $key = District::where("id", $data->assign_dma)->first();
//             $location = $key->dist_name;

//             $ascData = $this->getAbhhyamJoiningList("ven", $type, $location,$filter = "",$dateMonth = "",$dateYear = "");
//         } 

//         return $this->sendResponse(true, "Success  !!", $ascData);
//     }

//     public function teamVisitListData(Request $request)
//     {
//         $user = User::where("id", Auth::user()->id)->first();

//         if ($user->reg_type === "Dma") {
//             $dd = District::where("id", "=", $user->assign_dma)->first();
//             $location = $dd->dist_name;
//         } elseif ($user->reg_type === "Zma") {
//             $dd = Zones::where("id", "=", $user->assign_zma)->first();
//             $location = $dd->zone_name;
//         } elseif ($user->reg_type === "Sma") {
//             $dd = States::where("id", "=", $user->assign_sma)->first();
//             $location = $dd->state_name;
//         } elseif ($user->reg_type === "Cma") {
//             $dd = Circles::where("id", "=", $user->assign_cma)->first();
//             $location = $dd->circle_name;
//         }

//         return $this->sendResponse(true, "Success  !!", $location);
//         exit();
//     }

//     public function getIncomeList(Request $request)
//     {
//     $month = $request->month ?? date("m");
//     $year  = $request->year ?? date("Y");

//     $userId = Auth::user()->id;
//     $loggedUserSerial = Auth::user()->serial_no;

//     $income = Income::where("userid", $userId)
//         ->whereMonth("date", $month)
//         ->whereYear("date", $year)
//         ->get()
//         ->map(function ($bat) use ($loggedUserSerial) {

//             /* 1) Full Income Type Name */
//             switch ($bat->income_type) {
//                 case 'DDBR': $fullName = "DDB Registration"; break;
//                 case 'SR':   $fullName = "Seller Registration"; break;
//                 case 'SSI':  $fullName = "Smart Sales Incentive"; break;
//                 case 'CSR':  $fullName = "Canteen Store Registration"; break;
//                 case 'SCR':  $fullName = "State Canteen Registration"; break;
//                 case 'PPS':  $fullName = "PPS"; break;
//                 case 'AMAI': $fullName = "Fixed Incentive"; break;
//                 case 'AMAR': $fullName = "AMA Referral"; break;
//                 case 'SI':   $fullName = "Rank Bonus"; break;
//                 default:     $fullName = "Unknown";
//             }
//             $bat->income_type = $fullName;

//             /* 2) Income Through Calculation */
//             $sellerId = SellerOrder::where('id', $bat->so_id)->value('seller_id');
//             $amaSerial = User::where('id', $bat->so_id)->value('refrel_code') ?? "NA";
//             $levelText = "NA";

//             if ($amaSerial != "NA") {
//                 $current = User::where('serial_no', $amaSerial)->first();
//                 $level = 0;

//                 while ($current && $level < 10) {
//                     $level++;

//                     if ($current->refrel_code == $loggedUserSerial) {
//                         if ($level <= 5) {
//                             $levelText = "lev-$level";
//                         }
//                         break;
//                     }

//                     $current = User::where('serial_no', $current->refrel_code)->first();
//                 }
//             }

//             if ($sellerId) {
//                 $sellerName = User::where("id", $sellerId)->value("name") ?? "Seller";
//                 $incomeThrough = $sellerName . " (Seller-$sellerId)";
//             } elseif ($amaSerial != "NA") {
//                 $amaUser = User::where("serial_no", $amaSerial)->first();
//                 $incomeThrough = $amaUser ? 
//                     ($amaUser->name . " (" . $amaUser->serial_no . ") " . ($levelText != "NA" ? "($levelText)" : "")) 
//                     : "NA";
//             } else {
//                 $incomeThrough = "NA";
//             }

//             /* 3) RETURN ONLY REQUIRED COLUMNS */
//             return [
//                 "id"            => $bat->id,
//                 "userid"        => $bat->userid,
//                 "amount"        => $bat->amount,
//                 "date"          => $bat->date,
//                 "income_type"   => $bat->income_type,
//                 "income_through"=> $incomeThrough,
//             ];
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "Fetched Income List!",
//         "data" => $income,
//     ]);
// }

//     public function getIncomeHistory(Request $request)
//     {
//         $month = $request->filled("month") ? $request->month : date("m");
//         $year = $request->filled("year") ? $request->year : date("Y");

//         $userId = Auth::id();

//         $incomes = Incentive::select(
//             "id",
//             "name",
//             "total_incentive",
//             "created_at",
//             "utr",
//             "remarks"
//         )
//             ->where("userid", $userId)
//             ->whereMonth("created_at", $month)
//             ->whereYear("created_at", $year)
//             ->get();

//         $history = $incomes->map(function ($item) {
//             return [
//                 "id" => $item->id,
//                 "name" => $item->name,
//                 "created_at" => $item->created_at->format("Y-m-d H:i:s"),
//                 "total_incentive" => $item->total_incentive,
//                 "utr" => $item->utr,
//                 "remarks" => $item->remarks ?? 'NA',
//             ];
//         });

//         return response()->json([
//             "status" => true,
//             "msg" => "Fetched Income History!",
//             "data" => $history,
//         ]);
//     }


//    public function getIncentiveList()
//    {
//     $active_users = User::select('id', 'name')
//         ->where('type', 'Registration')
//         ->where('reg_type', 'Dma')
//         ->where('position', 'Permanent')
//         ->where('payment_status', 'Complete')
//         ->orWhere('verify', '!=', 3)
//         ->get();

//     $users_with_incentives = $active_users->map(function ($user) {

//         $totalIncentive = DB::table('incentive')
//             ->where('userid', $user->id)
//             ->select(DB::raw('SUM(COALESCE(total_incentive, 0) + COALESCE(adjust_amt, 0)) as total'))
//             ->value('total') ?? 0;

//         $totalIncentive = number_format($totalIncentive, 2, '.', '');
        
//         $isPaid = DB::table('incentive')
//             ->where('userid', $user->id)
//             ->where('action', 1)
//             ->exists();

//         $paidMonths = DB::table('incentive')
//             ->select('created_at', 'total_incentive', 'adjust_amt')
//             ->where('userid', $user->id)
//             ->where('action', 1)
//             ->get()
//             ->groupBy(function ($item) {
//                 return Carbon::parse($item->created_at)->format('M-Y');
//             })
//             ->map(function ($group, $month) {

//                 $total = $group->sum(function ($item) {
//                     return floatval($item->total_incentive ?? 0) + floatval($item->adjust_amt ?? 0);
//                 });

//                 $total = number_format($total, 2, '.', '');

//                 return [
//                     'month' => $month,
//                     'amount' => $total, // 12345.12 format
//                 ];
//             })
//             ->values()
//             ->toArray();


//         return [
//             'id' => $user->id,
//             'name' => $user->name,
//             'total_incentive' => $totalIncentive,
//             'status' => $isPaid ? 'Paid' : 'Pending',
//             'paid_months' => $paidMonths,
//         ];
//     });

//     return response()->json([
//         "status" => true,
//         "msg" => "Fetched List!",
//         "data" => $users_with_incentives,
//     ]);
// }




//     public function get_ama_count(){
//         return User::where("status", "=", "active")->count();
//     }
    
    
//     public function getUserList()
//     {
//     $active_users = User::select('users.id', 'users.name','users.serial_no as code','users.mobile','users.state','users.assign_dma','districts.dist_name as district','users.pincode')
//     ->join('districts', 'users.assign_dma', '=', 'districts.id')
//         ->where('type', 'Registration')
//         ->where('reg_type', 'Dma')
//         ->where('position', 'Permanent')
//         ->where('payment_status', 'Complete')
//         ->orWhere('verify', '!=', 3)
//         ->get();

//     return response()->json([
//         "status" => true,
//         "msg" => "Advisor List!",
//         "data" => $active_users,
//     ]);
//    }
   
//    public function getAmaCode()
//     {
//     $active_ama = User::select('users.id','users.serial_no as name')
//         ->where('type', 'Registration')
//         ->where('reg_type', 'Dma')
//         ->where('position', 'Permanent')
//         ->where('payment_status', 'Complete')
//         ->orWhere('verify', '!=', 3)
//         ->get();

//     return response()->json([
//         "status" => true,
//         "msg" => "Advisor Code!",
//         "data" => $active_ama,
//     ]);
// }
   
// public function getStateWieseAma()
// {
//     $states = States::select('id', 'state_name')
//         ->where('status', 'active')
//         ->get();
//     $data = $states->map(function ($state) {
//         $advisorCount = User::where('state', $state->state_name)
//             ->count();

//         return [
//             'id' => $state->id,
//             'state_name' => $state->state_name,
//             'advisor_count' => $advisorCount,
//         ];
//     });

//     return response()->json([
//         "status" => true,
//         "msg" => "State List!",
//         "data" => $data,
//     ]);
// }


   
   
//     public function getAdvisor()
//     {
//     return $active_advisor = User::where('type', '=', 'Registration')->where('payment_status', '!=', 'Pending')->count();
//    }
   
//    public function getPartner()
//     {
//     return $active_partner = PartnerRegistration::where('type', '=', 'DP')->where('payment_status', '!=', 'Pending')->count();
//    }
    
    
//     public function saveSellerOrder(Request $request)
// {
//     date_default_timezone_set('Asia/Kolkata');

//     // -------- VALIDATION --------
//     $validator = Validator::make($request->all(), [
//         'seller_id' => 'required',
//         'ama_id' => 'required',
//         'order_id' => 'required',
//         'order_number' => 'required',
//         'order_date' => 'required|date',
//         'registration_amount' => 'required|numeric',
//         'percentage' => 'required|numeric'
//     ]);

//     if ($validator->fails()) {
//         return response()->json([
//             "status" => false,
//             "msg" => $validator->errors()->first(),
//         ]);
//     }

//     // -------- FIND AMA USER --------
//     $amaUser = User::where('serial_no', $request->ama_id)->first();

//     if (!$amaUser) {
//         return response()->json([
//             "status" => false,
//             "msg" => "Invalid AMA Code! User not found.",
//         ]);
//     }

//     // -------- CREATE SELLER ORDER --------
//     $order = new SellerOrder();
//     $order->seller_id = $request->seller_id;
//     $order->ama_id = $amaUser->id;
//     $order->order_id = $request->order_id;
//     $order->order_number = $request->order_number;
//     $order->order_date = $request->order_date;
//     $order->total_amount = $request->registration_amount;
//     $order->percentage = $request->percentage;
//     $order->work_type = 'SSI';
//     $order->status = 'Approved';
//     $order->action = 1;
//     $order->save();

//     // -------- CALCULATIONS --------
//     $selfAmt = $lev1 = $lev2 = $lev3 = $lev4 = $lev5 = 0;
//     $admin_charge = 0;

//     $dAmt = (($request->registration_amount * $request->percentage) / 100);

//     if ($dAmt > 0) {

//         $relAmt = (($dAmt * 60) / 100);
//         $admin_charge = (($dAmt * 40) / 100);

//         if ($relAmt > 0) {
//             $selfAmt = (($relAmt * 50) / 100);
//             $lev1 = (($relAmt * 20) / 100);
//             $lev2 = (($relAmt * 12) / 100);
//             $lev3 = (($relAmt * 8) / 100);
//             $lev4 = (($relAmt * 6) / 100);
//             $lev5 = (($relAmt * 4) / 100);
//         }
//     }

//     // -------- CREATE COMPANY FUND --------
//     $fund = new CompanyFund();
//     $fund->seller_id = $request->seller_id;
//     $fund->ama_id = $amaUser->id;
//     $fund->order_id = $request->order_id;
//     $fund->order_number = $request->order_number;
//     $fund->order_date = $request->order_date;
//     $fund->total_amount = $request->registration_amount;
//     $fund->per_rate = $request->percentage;
//     $fund->admin_charge = $admin_charge;
//     $fund->work_type = 'SSI';
//     $fund->status = 'Approved';
//     $fund->save();

//     // -------- PRIMARY INCOME --------
//     Income::create([
//         'userid' => $amaUser->id,
//         'usr_type' => 'Dma',
//         'amount' => $selfAmt,
//         'date' => now(),
//         'so_id' => $order->id,
//         'level' => 0,
//         'income_type' => 'SSI',
//         'income_status' => 'Hold',
//     ]);

//     // -------- REFERRAL LEVEL INCOME --------
//     $refSerial = $amaUser->refrel_code ?? null;

//     $levelAmounts = [
//         1 => $lev1,
//         2 => $lev2,
//         3 => $lev3,
//         4 => $lev4,
//         5 => $lev5
//     ];

//     for ($level = 1; $level <= 5; $level++) {

//         if (empty($refSerial)) break;

//         $refUser = User::where('serial_no', $refSerial)->first();

//         if (!$refUser) break;

//         Income::create([
//             'userid' => $refUser->id,
//             'so_id' => $order->id,
//             'level' => $level,
//             'usr_type' => 'Dma',
//             'amount' => $levelAmounts[$level],
//             'date' => now(),
//             'income_type' => 'SSI',
//             'income_status' => 'Hold',
//         ]);

//         $refSerial = $refUser->refrel_code ?? null;
//     }

//     return response()->json([
//         "status" => true,
//         "msg" => "Wow! Order Submit Successfully!",
//     ]);
// }

    
    
//     public function ddcSubscription(Request $request)
//     {
//         date_default_timezone_set('Asia/Kolkata');
        
//         $rules = [
//         ];

//         $validator = Validator::make($request->all(), $rules);

//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
        
//         $amaUser = User::where('serial_no', $request->ama_id)->first();

//         if (!$amaUser) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => "Invalid AMA Code! User not found.",
//             ]);
//         }
            
//             $new = new SellerOrder();
//             $new->seller_id = $request->seller_id;
//             $new->ama_id = $amaUser->id;
//             $new->total_amount = $request->amount;
//             $new->order_date = now();
//             $new->work_type = 'SR';
//             $new->action = 0;
//             $new->status = 'Approved';
//             $result = $new->save();
            
            
            
            
//             // --- Add Primary Income ---
//         Income::create([
//             'userid' => $amaUser->id,
//             'usr_type' => 'Dma',
//             'amount' => 2500,
//             'date' => now(),
//             'so_id' => $new->id,
//             'level' => 0,
//             'income_type' => 'SR',
//             'income_status' => 'Hold',
//         ]);

//         // --- Referral Chain Income (Up to 5 levels) ---
//         $refSerial = $amaUser->refrel_code; // assuming this stores serial_no of referrer
//         $levelAmounts = [1 => 1000, 2 => 600, 3 => 400, 4 => 300, 5 => 200];

//         for ($level = 1; $level <= 5; $level++) {
//             if (!$refSerial) break; // stop if no more referrer

//             $refUser = User::where('serial_no', $refSerial)->first();

//             if (!$refUser) break;

//             Income::create([
//                 'userid' => $refUser->id,
//                 'so_id' => $new->id,
//                 'level' => $level,
//                 'usr_type' => 'Dma',
//                 'amount' => $levelAmounts[$level],
//                 'date' => now(),
//                 'income_type' => 'SR',
//                 'income_status' => 'Hold',
//             ]);

//             // move up to next level
//             $refSerial = $refUser->refrel_code;
//         }
            
            

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow !  Subscription Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }
    
    
    
//     public function ddcFranchiseRegistrationFee(Request $request)
//     {
//         $rules = [
//         ];

//         $validator = Validator::make($request->all(), $rules);

//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
            
//         $amaUser = User::where('serial_no', $request->ama_id)->first();

//         if (!$amaUser) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => "Invalid AMA Code! User not found.",
//             ]);
//         }
            
//             $new = new SellerOrder();
//             $new->order_id = $request->id;
//             $new->ama_id = $amaUser->id;
//             $new->seller_id = $request->seller_id;
//             $new->total_amount = $request->registration_amount;
//             $new->action = 0;
//             $new->status = 'Approved';
//             $new->work_type = "DDBR";
//             $new->order_date = $request->date;
//             $result = $new->save();
            
            
            
//             // --- Add Primary Income ---
//         Income::create([
//             'userid' => $amaUser->id,
//             'usr_type' => 'Dma',
//             'amount' => 50000,
//             'date' => now(),
//             'so_id' => $new->id,
//             'level' => 0,
//             'income_type' => 'DDBR',
//             'income_status' => 'Hold',
//         ]);

//         // --- Referral Chain Income (Up to 5 levels) ---
//         $refSerial = $amaUser->refrel_code; // assuming this stores serial_no of referrer
//         $levelAmounts = [1 => 1000, 2 => 1000, 3 => 1000, 4 => 1000, 5 => 1000];

//         for ($level = 1; $level <= 5; $level++) {
//             if (!$refSerial) break; // stop if no more referrer

//             $refUser = User::where('serial_no', $refSerial)->first();

//             if (!$refUser) break;

//             Income::create([
//                 'userid' => $refUser->id,
//                 'so_id' => $new->id,
//                 'level' => $level,
//                 'usr_type' => 'Dma',
//                 'amount' => $levelAmounts[$level],
//                 'date' => now(),
//                 'income_type' => 'DDBR',
//                 'income_status' => 'Hold',
//             ]);

//             // move up to next level
//             $refSerial = $refUser->refrel_code;
//         }

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow !  Subscription Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }
    
    
    
    
//     public function stateFranchiseAgreementFee(Request $request)
//     {
//         $rules = [
//         ];

//         $validator = Validator::make($request->all(), $rules);

//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
            
//         $amaUser = User::where('serial_no', $request->ama_id)->first();

//         if (!$amaUser) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => "Invalid AMA Code! User not found.",
//             ]);
//         }
            
//             $new = new SellerOrder();
//             $new->order_id = $request->id;
//             $new->ama_id = $amaUser->id;
//             $new->seller_id = $request->seller_id;
//             $new->total_amount = $request->registration_amount;
//             $new->action = 0;
//             $new->work_type = "SCR";
//             $new->status = 'Approved';
//             $new->order_date = $request->date;
//             $result = $new->save();
            
            
//             // --- Add Primary Income ---
//         Income::create([
//             'userid' => $amaUser->id,
//             'usr_type' => 'Dma',
//             'amount' => 5000,
//             'date' => now(),
//             'so_id' => $new->id,
//             'level' => 0,
//             'income_type' => 'SCR',
//             'income_status' => 'Hold',
//         ]);

//         // --- Referral Chain Income (Up to 5 levels) ---
//         $refSerial = $amaUser->refrel_code; // assuming this stores serial_no of referrer
//         $levelAmounts = [1 => 400, 2 => 400, 3 => 400, 4 => 400, 5 => 400];

//         for ($level = 1; $level <= 5; $level++) {
//             if (!$refSerial) break; // stop if no more referrer

//             $refUser = User::where('serial_no', $refSerial)->first();

//             if (!$refUser) break;

//             Income::create([
//                 'userid' => $refUser->id,
//                 'so_id' => $new->id,
//                 'level' => $level,
//                 'usr_type' => 'Dma',
//                 'amount' => $levelAmounts[$level],
//                 'date' => now(),
//                 'income_type' => 'SCR',
//                 'income_status' => 'Hold',
//             ]);

//             // move up to next level
//             $refSerial = $refUser->refrel_code;
//         }

        

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow !  Subscription Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }

    
    
    
    
//     public function ascFranchiseAgreementFee(Request $request)
//   {
    
//     date_default_timezone_set('Asia/Kolkata');

//     // --- Validation ---
//     $validator = Validator::make($request->all(), [
//         'ama_id' => 'required|string|exists:users,serial_no',
//         'id' => 'required|string',
//         'registration_amount' => 'required|numeric|min:1',
//         'date' => 'required|date',
//     ]);

//     if ($validator->fails()) {
//         return response()->json([
//             'status' => false,
//             'msg' => $validator->errors()->first(),
//         ]);
//     }

//     try {
//         DB::beginTransaction();

//         $amaUser = User::where('serial_no', $request->ama_id)->first();

//         // --- Create Seller Order ---
//         $order = new SellerOrder();
//         $order->order_id = $request->id;
//         $order->ama_id = $amaUser->id;
//         $order->seller_id = $request->seller_id;
//         $order->total_amount = $request->registration_amount;
//         $order->action = 0;
//         $order->work_type = 'CSR';
//         $order->status = 'Approved';
//         $order->order_date = $request->date;
//         $order->save();

//         // --- Add Primary Income ---
//         Income::create([
//             'userid' => $amaUser->id,
//             'usr_type' => 'Dma',
//             'amount' => 5000,
//             'date' => now(),
//             'so_id' => $order->id,
//             'level' => 0,
//             'income_type' => 'CSR',
//             'income_status' => 'Hold',
//         ]);

//         // --- Referral Chain Income (Up to 5 levels) ---
//         $refSerial = $amaUser->refrel_code; // assuming this stores serial_no of referrer
//         $levelAmounts = [1 => 400, 2 => 400, 3 => 400, 4 => 400, 5 => 400];

//         for ($level = 1; $level <= 5; $level++) {
//             if (!$refSerial) break; // stop if no more referrer

//             $refUser = User::where('serial_no', $refSerial)->first();

//             if (!$refUser) break;

//             Income::create([
//                 'userid' => $refUser->id,
//                 'so_id' => $order->id,
//                 'level' => $level,
//                 'usr_type' => 'Dma',
//                 'amount' => $levelAmounts[$level],
//                 'date' => now(),
//                 'income_type' => 'CSR',
//                 'income_status' => 'Hold',
//             ]);

//             // move up to next level
//             $refSerial = $refUser->refrel_code;
//         }

//         DB::commit();

//         return response()->json([
//             'status' => true,
//             'msg' => 'Wow! Subscription Successfully!',
//         ]);

//     } catch (\Exception $e) {
//         DB::rollBack();
//         return response()->json([
//             'status' => false,
//             'msg' => 'Something went wrong: ' . $e->getMessage(),
//         ]);
//     }
// }

    
    
//     public function getIntrestType(Request $request)
//     {
//     $intrestArray = [
//         ["label" => "Abhhyam Marketing Advisor (AMA)", "value" => "AMA"],
//         ["label" => "Abhi Aya Sava Mitra (Delivery Partner)", "value" => "DP"],
//         ["label" => "Indian MSME Vendor (IMV)", "value" => "IMV"],
//         ["label" => "Ardh Sainik Mall DDC (ASM DDC)", "value" => "DDC"],
//         ["label" => "Ardh Sainik Canteen (ASC)", "value" => "ASC"],
//         ["label" => "State Canteen Store (SCS)", "value" => "SCS"],
//         ["label" => "Market Variety Store (MVS)", "value" => "MVS"],
//         ["label" => "Master Franchise (SBM)", "value" => "SBM"],
//         ["label" => "Investor", "value" => "Investor"],
//         ["label" => "KYK", "value" => "Kyk"],
//     ];

//     return $this->sendResponse(true, "Success !!", $intrestArray);
// }
    
//     public function getAdvisorType(Request $request)
//     {
//     $advisorArray = [
//         ["label" => "Abhhyam Marketing Advisor", "value" => "Dma"],
//         ["label" => "Abhi Aya Delivery Partner", "value" => "ADP"],
//     ];

//     return $this->sendResponse(true, "Success !!", $advisorArray);
// }

//     public function getAmaStateList()
//     {
//     $statesList = States::select('id', 'state_name')
//         ->where("status", "active")
//         ->get()
//         ->map(function ($item) {
//             return [
//                 "label" => $item->state_name,
//                 "value" => $item->id,
//             ];
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "State List!",
//         "data" => $statesList,
//     ]);
// }

//     public function saveLoi(Request $request)
//     {
//         $rules = [
//             "intrest" => "required",
//             "name" => "required",
//             "mobile" => "required",
//         ];

//         $validator = Validator::make($request->all(), $rules);
        
//         $exists = LetterIntent::where('mobile', $request->mobile)->exists();

//         if ($exists) {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "This mobile number already exists!",
//                 ]);
//         }

//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
            
//             $user = User::where("id", Auth::user()->id)->first();

//             $new = new LetterIntent();
//             $new->userid = Auth::user()->id;
//             $new->name = $request->name;
//             $new->email = $request->email;
//             $new->mobile = $request->mobile;
//             $new->state = $request->state;
//             $new->district = $request->district;
//             $new->pincode = $request->pincode;
//             $new->intrest = $request->intrest;
//             $result = $new->save();

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow ! Loi Submited Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }
    
//     public function getLoiList()
// {
//     $loi_list = LetterIntent::select(
//             "letter_intent.id",
//             "letter_intent.name",
//             "letter_intent.email",
//             "letter_intent.mobile",
//             "letter_intent.state",
//             "letter_intent.district",
//             "letter_intent.pincode",
//             "letter_intent.intrest",
//             "letter_intent.action",
//             "letter_intent.created_at", // <-- KEEP IT (for calc)
//             "states.state_name"
//         )
//         ->leftJoin('states', 'states.id', '=', 'letter_intent.state')
//         ->where("userid", Auth::user()->id)
//         ->orderBy('created_at','desc')
//         ->get()
//         ->map(function ($item) {

//             $item->state = $item->state_name;
//             unset($item->state_name);

//             switch ($item->intrest) {
//                 case "SBM": $item->intrest = 'Master Franchise (SBM)'; $validDays = 90; break;
//                 case "DDC": $item->intrest = 'Distribution Center (DDC)'; $validDays = 60; break;
//                 case "ASC": $item->intrest = 'Ardh Sainik Canteen (ASC)'; $validDays = 60; break;
//                 case "SCS": $item->intrest = 'State Canteen Store (SCS)'; $validDays = 60; break;
//                 case "MVS": $item->intrest = 'Market Variety Store (MVS)'; $validDays = 15; break;
//                 case "AMA": $item->intrest = 'Abhhyam Marketing Advisor (AMA)'; $validDays = 30; break;
//                 case "DP":  $item->intrest = 'Abhi Aya Seva Mitra (DP)'; $validDays = 30; break;
//                 case "IMV": $item->intrest = 'Indian MSME Vendor (IMV)'; $validDays = 15; break;
//                 case "Investor": $item->intrest = 'Investor'; $validDays = 30; break;
//                 case "Kyk": $item->intrest = 'Kyk'; $validDays = 30; break;
//                 default:    $item->intrest = 'Unknown'; $validDays = 0;
//             }

//             $createdDate = \Carbon\Carbon::parse($item->created_at);
//             $expiryDate = $createdDate->copy()->addDays($validDays);
//             $today = \Carbon\Carbon::now();
//             $daysLeft = $today->diffInDays($expiryDate, false);

//             if ($daysLeft > 0) {
//                 $item->validity_days = $validDays . ' Days (' . $daysLeft . ' Days Left)';
//             } elseif ($daysLeft == 0) {
//                 $item->validity_days = $validDays . ' Days (Expires Today)';
//             } else {
//                 $item->validity_days = $validDays . ' Days (Expired)';
//             }

//             if ($item->action == 0) {
//                 $item->action = "Pending";
//             } elseif ($item->action == 1) {
//                 $item->action = "Approved";
//             } else {
//                 $item->action = "Cancelled";
//             }

//             unset($item->created_at);

//             return $item;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "LOI List!",
//         "data" => $loi_list,
//     ]);
// }


    
//     public function getAmaDistrictList(Request $request)
//     {
//     $state_id = $request->state_id;

//     if (!$state_id) {
//         return response()->json([
//             "status" => false,
//             "msg" => "State ID is required",
//             "data" => []
//         ]);
//     }

//     $districts = District::select('id', 'dist_name')
//         ->where("state_id", $state_id)
//         ->where("status", "active")
//         ->get()
//         ->map(function ($item) {
//             return [
//                 "label" => $item->dist_name,
//                 "value" => $item->dist_name,
//             ];
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "District List!",
//         "data" => $districts,
//     ]);
// }

//     public function saveNewMember(Request $request)
//     {
//     $rules = [
//         "name" => "required",
//         "mobile" => "required",
//     ];

//     $validator = Validator::make($request->all(), $rules);

//     if (User::where('mobile', $request->mobile)->exists()) {
//         return response()->json([
//             "status" => false,
//             "msg" => "This mobile number already exists!",
//         ]);
//     }

//     if ($validator->fails()) {
//         return response()->json([
//             "status" => false,
//             "msg" => $validator->errors()->first(),
//         ]);
//     }

//     $serialNumber = User::count() + 1;
//     $serialCode = 'AMA' . str_pad($serialNumber, 3, '0', STR_PAD_LEFT);
//     $referralCode = 'AMA' . str_pad($serialNumber, 2, '0', STR_PAD_LEFT);

//     $favicon = $request->file('payment_img') 
//                 ? uniqid(time()) . '.' . $request->payment_img->extension()
//                 : '';

//     if ($favicon) {
//         $request->payment_img->move(public_path('assets/img/payment'), $favicon);
//     }

//     $u_id = User::max("sn_no") + 1 ?? 100;

//     $srNo = Auth::user()->serial_no;
//     $Name = Auth::user()->name;
//     $state = States::find($request->state);

//     $new = new User();
//     $new->name = $request->name;
//     $new->email = $request->email;
//     $new->mobile = $request->mobile;
//     $new->pincode = $request->pincode;
//     $new->state = $state->state_name;
//     $new->password = Hash::make($request->mobile);
//     $new->reg_type = $request->type;
//     $new->payment_status = "Pending";
//     $new->joining_date = now();
//     $new->st_date = now();
//     $new->refrel_code = $srNo;
//     $new->refrel_name = $Name;
//     $new->position = "Permanent";
//     $new->sn_no = $u_id;
//     $new->type = 'Registration';

//     $dist = District::where('dist_name', $request->district)->first();
//     if ($dist) {
//         $new->assign_dma = $dist->id;
//     }

//     $new->save();

//     $payment = new Payment();
//     $payment->user_id = $new->id;                        
//     $payment->user_code = null;               
//     $payment->refrel_code = $new->refrel_code;           
//     $payment->amount = $request->amount;
//     $payment->payment_id = mt_rand(11111, 99999);
//     $payment->payment_img = $favicon;
//     $payment->temp_payment = 0;
//     $payment->type = 'Registration';
//     $payment->save();

//     return response()->json([
//         "status" => true,
//         "msg" => "New Member Registered Successfully!",
//     ]);
// }

//     public function getJoinMemberList()
//     {
//     $join_member = User::select(
//             "users.id",
//             "users.name",
//             "users.serial_no",
//             "users.joining_date",
//             "users.state",
//             "users.pincode",
//             "districts.dist_name",
//             "users.verify"
//         )
//         ->leftJoin('districts', 'districts.id', '=', 'users.assign_dma')
//         ->where("refrel_code", Auth::user()->serial_no)
//         ->orderBy('joining_date','desc')
//         ->get()
//         ->map(function ($user) {

//             $user->verify = ($user->verify == 2) ? "Approved" : "Pending";

//             return $user;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "Join Member List!",
//         "data" => $join_member,
//     ]);
// }

//    public function getBatchBookingList()
//    {
//    $userId = Auth::user()->id;
 
//     $batch_booking = Batch::select(
//             "batchs.id",
//             "batchs.batch_name",
//             "batchs.location",
//             "batchs.st_date",
//             "batchs.end_date",
//             "batchs.seat"
//         )
//         ->where("status", "active")
//         ->orderBy('created_at','desc')
//         ->get()
//         ->map(function ($bat) use ($userId) {

//             $bookedCount = DB::table('batch_booking')
//                 ->where('batch', $bat->id)
//                 ->where('userid', $userId)
//                 ->count();

//             if ($bookedCount > 0) {

//                 $newSeat = max(0, $bat->seat - $bookedCount);

//                 if ($newSeat != $bat->seat) {
//                     Batch::where('id', $bat->id)->update(['seat' => $newSeat]);

//                     $bat->seat = Batch::find($bat->id)->seat;
//                 }

//                 $bat->booking_status = "Booked";
//                 $bat->button_status  = "Booked";

//             } else {

//                 $bat->booking_status = "Pending";
//                 $bat->button_status  = "Book Now";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "Booking Batch List!",
//         "data" => $batch_booking,
//     ]);
// }




//     public function saveBooking(Request $request)
//     {
//     if (!$request->batch_id) {
//         return response()->json([
//             "status" => false,
//             "msg" => "Batch ID is required!"
//         ]);
//     }

//     $batch = Batch::where('id', $request->batch_id)->first();

//     if (!$batch) {
//         return response()->json([
//             "status" => false,
//             "msg" => "Invalid batch selected!"
//         ]);
//     }

//     $userId = Auth::user()->id;

//     $alreadyBooked = BatchBooking::where('userid', $userId)->exists();

//     if ($alreadyBooked) {
//         return response()->json([
//             "status" => false,
//             "msg" => "You are verified for Authorize Abhhyam Advisor(AAA)"
//         ]);
//     }

//     $lastSeat = BatchBooking::where('batch', $batch->id)->max('seat');
//     $nextSeat = $lastSeat ? $lastSeat + 1 : 1;

//     $booking = new BatchBooking();
//     $booking->batch       = $batch->id;
//     $booking->userid      = $userId;
//     $booking->location    = $batch->location;
//     $booking->start_date  = $batch->st_date;
//     $booking->end_date    = $batch->end_date;
//     $booking->seat        = $nextSeat;
//     $booking->booking_no  = $nextSeat;
//     $booking->book_status = 1;
//     $booking->book_date   = now();

//     $booking->save();

//     return response()->json([
//         "status" => true,
//         "msg" => "Batch booked successfully! Seat no: {$nextSeat}",
//     ]);
// }

//     public function getDashboardData(Request $request)
//     {
//         $date_from = date('Y-m-01 00:00:01');
//         $date_to = date('Y-m-d 23:59:59');

//         $user = Auth::user();

//         $userDistrict = $user->distname ?? $user->district ?? null;
//         $district = $userDistrict ? User::where('distname', $userDistrict)->first() : null;
//         $districtName = $userDistrict ? urlencode($userDistrict) : '';

//         // ✅ RUN EXTERNAL API CALLS CONCURRENTLY (POOLING)
//         // This reduces loading time from ~10 seconds to ~2 seconds
//         $responses = Http::pool(function ($pool) use ($districtName) {
//             $pool->as('sale')->get('https://api.abhhyam.com/api/v1/marketing/get-monthly-state-wise-sale');
//             if ($districtName) {
//                 $pool->as('yellow')->get("http://api.abhhyam.com/api/v1/marketing/get-yellow-card-count/{$districtName}");
//                 $pool->as('green')->get("http://api.abhhyam.com/api/v1/marketing/get-green-card-count/{$districtName}");
//                 $pool->as('adc')->get("https://ardhsainikmall.com/api/get-district-wise-adc-count/{$districtName}");
//             }
//             $pool->as('ssi')->get("http://msmestores.com/api/v1/seller/get-district-wise-ssi-list");
//         });

//         // 1. Process Sale Data
//         $zma = User::where('promoted', 'ZMA')->get();
//         $sale = $responses['sale']->json() ?? 0;
//         $percentage_value = $sale * 0.001;
//         $amount_per_user = $zma->count() > 0 ? $percentage_value / $zma->count() : 0;

//         // 2. Process Yellow Card
//         $yellow_card = isset($responses['yellow']) ? $responses['yellow']->json() : null;

//         // 3. Process Green Card
//         $green_card = isset($responses['green']) ? $responses['green']->json() : null;

//         // 4. Process SSI List
//         $ssiData = $responses['ssi']->json();
//         $activeSsi = isset($ssiData['data']) ? count($ssiData['data']) : 0;

//         // 5. Process ADC Count
//         $Adc_count = isset($responses['adc']) ? $responses['adc']->json() : 0;

//         // 6. DB Queries (Keep these after pool to maximize concurrency)
//         $self_visit = Visitor::where('user_id', $user->id)->whereBetween('visit_date', [$date_from, $date_to])->count();
//         $team_member_ids = User::where('refrel_code', $user->serial_no)->pluck('id');
//         $team_visits = Visitor::whereIn('user_id', $team_member_ids)->whereBetween('visit_date', [$date_from, $date_to])->count();
//         $total_tds = Incentive::where('userid', $user->id)->where('status', 'active')->where('action', 1)->sum('tds');
//         $abhhyam_sale = $sale; // Use cached sale from pool

//     $ama_refferal = Income::where('userid', $user->id)->where('income_type', 'AMAR')->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');

//     $seller_refferal = Income::where('userid', $user->id)->where('income_type', 'SR')->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');

//     $csr_reg_inc = Income::where('userid', $user->id)->where('income_type', 'CSR')->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');

//     $scr_reg_inc = Income::where('userid', $user->id)->where('income_type', 'SCR')->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');

//     $canteenRegIncome = $csr_reg_inc + $scr_reg_inc;

//     $ddb_refferal = Income::where('userid', $user->id)->where('income_type', 'DDBR')->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');

//     $pps_conversion = Income::where('userid', $user->id)->where('income_type', 'PPS')->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');

//     $fsiIncome = Income::where('userid', $user->id)->where('income_type', 'AMAI')->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');

//     $ssiIncome = Income::where('userid', $user->id)->where('income_type', 'SSI')->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
    
//     $currentMonthIncome = Income::where('userid', $user->id)->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
    
//     $pf = Pension::where('userid', $user->id)->sum('pf_amount');
    
//     $total_tds = AdvisorTds::where('userid', $user->id)->sum('amount');
    
//     $allotedDDB = AllotedDDB::where('userid', $user->id)->count();
    
//     $myStoreQuery = \DB::table('advisor_authorize_stores as aas')
//         ->join('authorize_stores as s', 's.id', '=', 'aas.store_id')
//         ->where('aas.advisor_id', $user->id)
//         ->where('s.status', 'active')
//         ->whereRaw("
//             PERIOD_DIFF(
//                 DATE_FORMAT(DATE_ADD(aas.visit_date, INTERVAL 1 MONTH), '%Y%m'),
//                 DATE_FORMAT(CURDATE(), '%Y%m')
//             ) >= 0
//         ");

//     $my_store = $myStoreQuery->count();
    
//     $totalGreenCard = Http::get("https://api.abhhyam.com/api/v1/marketing/get-total-green-card-count")->json();
//     $totalYellowCard = Http::get("https://api.abhhyam.com/api/v1/marketing/get-total-yellow-card-count")->json();

//     $data = [
//         "adc_count" => $Adc_count,
//         "yellow_card" => $yellow_card,
//         "green_card" => $green_card,
//         "self_visit" => $self_visit,
//         "team_visit" => $team_visits,
//         "total_tds" => $total_tds,
//         "ama_refferal" => $ama_refferal,
//         "imv_refferal" => $seller_refferal,
//         "new_store_reg" => $canteenRegIncome,
//         "ddb_refferal" => $ddb_refferal,
//         "pps_conversion" => $pps_conversion,
//         "fsi_income" => number_format($fsiIncome, 2),
//         "ssi_income" => $ssiIncome,
//         "monthly_income" => number_format($currentMonthIncome,2),
//         "total_green_card" => $totalGreenCard,
//         "total_yellow_card" => $totalYellowCard,
//         "pf"  =>$pf,
//         "total_tds" => $total_tds,
//         "alloted_ddc" => $allotedDDB,
//         "my_store"  => $my_store,
//         "active_ssi" => $activeSsi,
//     ];

//     if ($user->promoted === 'ZMA') {
//         $data["abhhyam_sale"] = number_format($abhhyam_sale, 2);
//         $data["rank_income"] = number_format($amount_per_user, 2);
//     }

//     return response()->json([
//         'status' => true,
//         'msg' => 'Dashboard Data Fetch Successfully',
//         'data' => $data
//     ]);
// }

//     public function getIncomeSummary(Request $request)
//     {
    
//     $date_from = date('Y-m-01 00:00:01');
//     $date_to = date('Y-m-d 23:59:59');
    
//     $userId = Auth::user();
    
//     $ama_refferal = Income::where('userid', Auth::user()->id)->where('income_type', 'AMAR')
//     ->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
    
//     $seller_refferal = Income::where('userid', Auth::user()->id)->where('income_type', 'SR')
//     ->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
    
//     $csr_reg_inc = Income::where('userid', Auth::user()->id)->where('income_type', 'CSR')
//     ->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
    
//     $scr_reg_inc = Income::where('userid', Auth::user()->id)->where('income_type', 'SCR')
//     ->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');

//     $canteenRegIncome = $csr_reg_inc + $scr_reg_inc;
    
//     $ddb_refferal = Income::where('userid', Auth::user()->id)->where('income_type', 'DDBR')
//     ->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
    
//     $pps_conversion = Income::where('userid', Auth::user()->id)->where('income_type', 'PPS')
//     ->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
    
//     $fsiIncome = Income::where('userid', Auth::user()->id)->where('income_type', 'AMAI')
//     ->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
    
//     $ssiIncome = Income::where('userid', Auth::user()->id)->where('income_type', 'SSI')
//     ->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
    
//     return response()->json([
//         'status' => true,
//         'msg' => 'Income Summary Fetch Successfully',
//         'data' => array(
//             "ama_refferal" => $ama_refferal,
//             "imv_refferal" => $seller_refferal,
//             "new_store_reg" => $canteenRegIncome,
//             "ddb_refferal" => $ddb_refferal,
//             "pps_conversion" => $pps_conversion,
//             "fsi_income" => number_format($fsiIncome,2),
//             "ssi_income" => $ssiIncome,
//         )
//     ]);
// }
    
    
//     public function getAdcStoreList(Request $request)
//     {
//     $search = $request->search ?? "store_search";

//     $user = User::find(Auth::user()->id);

//     $district = District::where("id", $user->assign_dma)->first();

//     $location = $district->dist_name;

//     $listing = $this->getAdcStoreDataUsingCurl($location, "asc", "data");

//     return $this->sendResponse(true, "Success !!", $listing);
//     }
    
//     public function getYellowCardList(Request $request)
//     {
//     $search = $request->search ?? "store_search";

//     $user = User::find(Auth::user()->id);

//     $district = District::where("id", $user->assign_dma)->first();

//     $location = $district->dist_name;

//     $listing = $this->getyellowCardDataUsingCurl($location, "asc", "data");

//     return $this->sendResponse(true, "Success !!", $listing);
// }
    
//     public function getGreenCardList(Request $request)
//     {
//     $search = $request->search ?? "store_search";

//     $user = User::find(Auth::user()->id);

//     $district = District::where("id", $user->assign_dma)->first();

//     $location = $district->dist_name;

//     $listing = $this->getgreenCardDataUsingCurl($location, "asc", "data");

//     return $this->sendResponse(true, "Success !!", $listing);
// }


    
//     public function myEarning(Request $request)
//     {
//     $month = $request->input('month') ?: date('m');
//     $year = $request->input('year') ?: date('Y');

//     $myEarning = Income::select('id','amount','income_type')
//         ->where("status","active")
//         ->whereMonth('date', $month)
//         ->whereYear('date', $year)
//         ->where("userid", Auth::user()->id)
//         ->orderBy('id', 'desc')
//         ->get()
//         ->map(function($bat){

//             switch ($bat->income_type) {
//                 case 'DDBR':
//                     $bat->income_type = "DDB Registration";
//                     break;
//                 case 'SR':
//                     $bat->income_type = "Seller Registration";
//                     break;
//                 case 'SSI':
//                     $bat->income_type = "Smart Sales Incentive";
//                     break;
//                 case 'CSR':
//                     $bat->income_type = "Canteen Store Registration";
//                     break;
//                 case 'SCR':
//                     $bat->income_type = "State Canteen Registration";
//                     break;
//                 case 'PPS':
//                     $bat->income_type = "PPS";
//                     break;
//                 case 'AMAI':
//                     $bat->income_type = "Fixed Incentive";
//                     break;
//                 case 'AMAR':
//                     $bat->income_type = "AMA Referral";
//                     break;
//                 default:
//                     $bat->income_type = "Unknown";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "My Earning List!",
//         "data" => $myEarning,
//     ]);
// }
    
//     public function amaRefferalList(Request $request)
//     {
//     $month = $request->input('month') ?: date('m');
//     $year = $request->input('year') ?: date('Y');

//     $amaRefferal = Income::select('id','amount','income_type')
//         ->where("status","active")
//         ->where("income_type","AMAR")
//         ->whereMonth('date', $month)
//         ->whereYear('date', $year)
//         ->where("userid", Auth::user()->id)
//         ->orderBy('id', 'desc')
//         ->get()
//         ->map(function($bat){

//             switch ($bat->income_type) {
//                 case 'AMAR':
//                     $bat->income_type = "AMA Referral";
//                     break;
//                 default:
//                     $bat->income_type = "Unknown";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "AMA Refferal List!",
//         "data" => $amaRefferal,
//     ]);
// }
    
//     public function fsiIncomeList(Request $request)
//     {
//     $month = $request->input('month') ?: date('m');
//     $year = $request->input('year') ?: date('Y');

//     $fsiIncentive = Income::select('id','amount','income_type')
//         ->where("status","active")
//         ->where("income_type","AMAI")
//         ->whereMonth('date', $month)
//         ->whereYear('date', $year)
//         ->where("userid", Auth::user()->id)
//         ->orderBy('id', 'desc')
//         ->get()
//         ->map(function($bat){

//             switch ($bat->income_type) {
//                 case 'AMAI':
//                     $bat->income_type = "Fixed Incentive(Regular)";
//                     break;
//                 default:
//                     $bat->income_type = "Unknown";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "Fixed Incentive List!",
//         "data" => $fsiIncentive,
//     ]);
// }

//     public function imvRefferalList(Request $request)
//     {
//     $month = $request->input('month') ?: date('m');
//     $year = $request->input('year') ?: date('Y');

//     $sellerReg = Income::select('id','amount','income_type')
//         ->where("status","active")
//         ->where("income_type","SR")
//         ->whereMonth('date', $month)
//         ->whereYear('date', $year)
//         ->where("userid", Auth::user()->id)
//         ->orderBy('id', 'desc')
//         ->get()
//         ->map(function($bat){

//             switch ($bat->income_type) {
//                 case 'SR':
//                     $bat->income_type = "Seller Registration";
//                     break;
//                 default:
//                     $bat->income_type = "Unknown";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "Seller Registration List!",
//         "data" => $sellerReg,
//     ]);
// }

//     public function ddbRegList(Request $request)
//     {
//     $month = $request->input('month') ?: date('m');
//     $year = $request->input('year') ?: date('Y');

//     $ddbReg = Income::select('id','amount','income_type')
//         ->where("status","active")
//         ->where("income_type","DDBR")
//         ->whereMonth('date', $month)
//         ->whereYear('date', $year)
//         ->where("userid", Auth::user()->id)
//         ->orderBy('id', 'desc')
//         ->get()
//         ->map(function($bat){

//             switch ($bat->income_type) {
//                 case 'DDBR':
//                     $bat->income_type = "DDB Registration";
//                     break;
//                 default:
//                     $bat->income_type = "Unknown";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "DDB Registration List!",
//         "data" => $ddbReg,
//     ]);
// }
    
//     public function ssiIncomeList(Request $request)
//     {
//     $month = $request->input('month') ?: date('m');
//     $year = $request->input('year') ?: date('Y');

//     $smartSales = Income::select('id','amount','income_type')
//         ->where("status","active")
//         ->where("income_type","SSI")
//         ->whereMonth('date', $month)
//         ->whereYear('date', $year)
//         ->where("userid", Auth::user()->id)
//         ->orderBy('id', 'desc')
//         ->get()
//         ->map(function($bat){

//             switch ($bat->income_type) {
//                 case 'SSI':
//                     $bat->income_type = "Smart Sales Incentive";
//                     break;
//                 default:
//                     $bat->income_type = "Unknown";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "Smart Sales Incentive List!",
//         "data" => $smartSales,
//     ]);
// }
    
//     public function ascRegList(Request $request)
//     {
//     $month = $request->input('month') ?: date('m');
//     $year = $request->input('year') ?: date('Y');

//     $csrIncome = Income::select('id','amount','income_type')
//         ->where("status","active")
//         ->where("income_type","CSR")
//         ->whereMonth('date', $month)
//         ->whereYear('date', $year)
//         ->where("userid", Auth::user()->id)
//         ->orderBy('id', 'desc')
//         ->get()
//         ->map(function($bat){

//             switch ($bat->income_type) {
//                 case 'CSR':
//                     $bat->income_type = "Canteen Store Registration";
//                     break;
//                 default:
//                     $bat->income_type = "Unknown";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "Canteen Store Registration List!",
//         "data" => $csrIncome,
//     ]);
// }

//     public function csrRegList(Request $request)
//     {
//     $month = $request->input('month') ?: date('m');
//     $year = $request->input('year') ?: date('Y');

//     $scrIncome = Income::select('id','amount','income_type')
//         ->where("status","active")
//         ->where("income_type","SCR")
//         ->whereMonth('date', $month)
//         ->whereYear('date', $year)
//         ->where("userid", Auth::user()->id)
//         ->orderBy('id', 'desc')
//         ->get()
//         ->map(function($bat){

//             switch ($bat->income_type) {
//                 case 'SCR':
//                     $bat->income_type = "State Canteen Registration";
//                     break;
//                 default:
//                     $bat->income_type = "Unknown";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "State Canteen Registration List!",
//         "data" => $scrIncome,
//     ]);
// }

//     public function specialIncomeList(Request $request)
//     {
//     $month = $request->input('month') ?: date('m');
//     $year = $request->input('year') ?: date('Y');

//     $specialbonus = Income::select('id','amount','income_type')
//         ->where("status","active")
//         ->where("income_type","SI")
//         ->whereMonth('date', $month)
//         ->whereYear('date', $year)
//         ->where("userid", Auth::user()->id)
//         ->orderBy('id', 'desc')
//         ->get()
//         ->map(function($bat){

//             switch ($bat->income_type) {
//                 case 'SI':
//                     $bat->income_type = "Rank Wise Bonus";
//                     break;
//                 default:
//                     $bat->income_type = "Unknown";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "Rank Wise Bonus !",
//         "data" => $specialbonus,
//     ]);
// }



// //   public function myTree(Request $request)
// //   {
// //     $user = User::find(Auth::id());

// //     if (!$user) {
// //         return $this->sendResponse(false, "User not found !!", []);
// //     }

// //     $getChildren = function ($parentCode, $level = 0) use (&$getChildren) {
// //         $children = User::where('refrel_code', $parentCode)->get();
// //         $data = [];

// //         foreach ($children as $child) {
// //             $data[] = [
// //                 'name'     => $child->name,
// //                 'code'     => $child->serial_no,
// //                 'mobile'   => $child->mobile,
// //                 'level'    => $level + 1,
// //                 'children' => $getChildren($child->serial_no, $level + 1)
// //             ];
// //         }

// //         return $data;
// //     };

// //     $tree = [
// //         'name'     => $user->name,
// //         'code'     => $user->serial_no,
// //         'mobile'   => $user->mobile,
// //         'level'    => 0,
// //         'children' => $getChildren($user->serial_no, 0)
// //     ];

// //     return $this->sendResponse(true, "Success !!", $tree);
// // }

// public function myTree(Request $request)
// {
//     try {

//         $authId = Auth::id();

//         if (!$authId) {
//             return response()->json([
//                 'status' => false,
//                 'message' => 'Unauthenticated'
//             ], 401);
//         }

//         $user = User::find($authId);

//         if (!$user) {
//             return response()->json([
//                 'status' => false,
//                 'message' => 'User not found'
//             ]);
//         }

//         $getChildren = function ($parentCode, $level = 0, $visited = []) use (&$getChildren) {

//             // 🔒 Circular reference protection
//             if (in_array($parentCode, $visited)) {
//                 return [];
//             }

//             $visited[] = $parentCode;

//             $children = User::where('refrel_code', $parentCode)->get();
//             $data = [];

//             foreach ($children as $child) {

//                 $data[] = [
//                     'name'     => $child->name,
//                     'code'     => $child->serial_no,
//                     'mobile'   => $child->mobile,
//                     'level'    => $level + 1,
//                     'children' => $getChildren(
//                         $child->serial_no,
//                         $level + 1,
//                         $visited
//                     )
//                 ];
//             }

//             return $data;
//         };

//         $tree = [
//             'name'     => $user->name,
//             'code'     => $user->serial_no,
//             'mobile'   => $user->mobile,
//             'level'    => 0,
//             'children' => $getChildren($user->serial_no)
//         ];

//         return response()->json([
//             'status' => true,
//             'message' => 'Success',
//             'data' => $tree
//         ]);

//     } catch (\Throwable $e) {

//         return response()->json([
//             'status' => false,
//             'error'  => $e->getMessage(),
//             'line'   => $e->getLine()
//         ], 500);
//     }
// }


//   public function getSellfVisit()
//   {
//     $SelfVisit = Visitor::select('id','store_type','store_code','remarks','visit_date','image')
//         ->where("user_id", Auth::user()->id)
//         ->orderBy('id', 'DESC')
//         ->get();

//     return response()->json([
//         "status" => true,
//         "msg" => "Self Visit List!",
//         "data" => $SelfVisit,
//     ]);
// }
  
//   public function getTeamVisit()
//   {
//     $team_member_ids = User::where('refrel_code', Auth::user()->serial_no)
//         ->pluck('id');

//     $TeamVisit = Visitor::select(
//             'visitor.store_code',
//             'visitor.store_type',
//             'visitor.remarks',
//             'visitor.visit_date'
//         )
//         ->whereIn('visitor.user_id', $team_member_ids)
//         ->orderBy('visitor.id', 'DESC')
//         ->get();

//     return response()->json([
//         "status" => true,
//         "msg" => "Team Visit List!",
//         "data" => $TeamVisit,
//     ]);
// }


//     public function newStoreRegList(Request $request)
//     {
//     $month = $request->input('month') ?: date('m');
//     $year = $request->input('year') ?: date('Y');

//     $NewRegIncome = Income::select('id','amount','income_type')
//         ->where("status","active")
//         ->whereIn("income_type",['SCR','CSR'])
//         ->whereMonth('date', $month)
//         ->whereYear('date', $year)
//         ->where("userid", Auth::user()->id)
//         ->orderBy('id', 'desc')
//         ->get()
//         ->map(function($bat){

//             switch ($bat->income_type) {
//                 case 'SCR':
//                     $bat->income_type = "State Canteen Registration";
//                     break;
//                 case 'CSR':
//                     $bat->income_type = "Canteen Store Registration";
//                     break;
//                 default:
//                     $bat->income_type = "Unknown";
//             }

//             return $bat;
//         });

//     return response()->json([
//         "status" => true,
//         "msg" => "New Store Registration List!",
//         "data" => $NewRegIncome,
//     ]);
// }


//     public function getPensionType(Request $request)
//     {
//     $pensionArray = [
//         ["label" => "30%", "value" => "30"],
//         ["label" => "50%", "value" => "50"],
//         ["label" => "100%", "value" => "100"],
//     ];

//     return $this->sendResponse(true, "Success !!", $pensionArray);
// }
    
//     public function savePension(Request $request)
//     {
//         $rules = [
//             "pension_type" => "required",
//         ];

//         $validator = Validator::make($request->all(), $rules);
       
//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
            
//             $new = User::where("id", Auth::user()->id)->first();
//             $new->pension_type = $request->pension_type;
//             $new->request = 1;
//             $result = $new->save();

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow ! Pension Subscribe Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }
    
//     public function savePensionLater(Request $request)
//     {
//         $rules = [
//         ];

//         $validator = Validator::make($request->all(), $rules);
       
//         if ($validator->fails()) {
//             return response()->json([
//                 "status" => false,
//                 "msg" => $validator->errors()->first(),
//             ]);
//             exit();
//         } else {
            
//             $new = User::where("id", Auth::user()->id)->first();
//             $new->pension_popup = 1;
//             $result = $new->save();

//             if ($result) {
//                 return response()->json([
//                     "status" => true,
//                     "msg" => "Wow ! Pension Update Later Successfully!",
//                 ]);
//             } else {
//                 return response()->json([
//                     "status" => false,
//                     "msg" => "Something Went Wrong!!",
//                 ]);
//             }
//         }
//     }
    
//     public function getCompanyWiseSSI(Request $request)
//     {
//     $user = Auth::user();
//     $districtName = $user->distname ?? null;

//     if (!$districtName) {
//         return response()->json([
//             'recordsTotal' => 0,
//             'recordsFiltered' => 0,
//             'data' => [],
//             'error' => 'User district not found'
//         ]);
//     }

//     $apiUrl = "http://msmestores.com/api/v1/seller/get-district-wise-ssi-list";

//     $apiResponse = Http::withHeaders([
//         'Authorization' => 'Bearer 13490|xFLClxk9fqV0fd2Qkppk64kUVXSfOaVvt5slRSWx'
//     ])->get($apiUrl);

//     if (!$apiResponse->successful()) {
//         return response()->json([
//             'recordsTotal' => 0,
//             'recordsFiltered' => 0,
//             'data' => [],
//             'error' => 'API Not Working. Status: ' . $apiResponse->status()
//         ]);
//     }

//     $apiData = $apiResponse->json();
//     $ssiList = $apiData['data'] ?? [];

//     $search = $request->input('search.value', '');
//     $limit = $request->input('length', 10);
//     $offset = $request->input('start', 0);

//     if (!empty($search)) {
//         $ssiList = array_filter($ssiList, function ($item) use ($search) {
//             return str_contains(strtolower($item['company_name'] ?? ''), strtolower($search)) ||
//                    str_contains(strtolower($item['username'] ?? ''), strtolower($search));
//         });
//     }

//     $total = count($ssiList);
//     $paginatedData = array_slice($ssiList, $offset, $limit);

//     $data = [];
//     foreach ($paginatedData as $row) {
//         $netSsi = isset($row['ama_incentive']) && is_numeric($row['ama_incentive']) ? $row['ama_incentive'] . '%' : 'NA';
//         $amaIncentive = isset($row['ama_incentive']) && is_numeric($row['ama_incentive']) ? round(($row['ama_incentive'] * 60)/100,2) . '%' : 'NA';

//         $data[] = [
//             'name' => $row['company_name'] ?? 'NA',
//             'code' => $row['username'] ?? 'NA',
//             'seller_ssi' => $netSsi,
//             'ama_ssi' => $amaIncentive,
//             'total_product' => $row['total_products'] ?? 'NA'
//         ];
//     }

//     return response()->json([
//         'status' => true,
//         'msg' => 'Company Wise SSI List Fetched Successfully',
//         'recordsTotal' => $total,
//         'recordsFiltered' => $total,
//         'data' => $data
//     ]);
// }
    
//     public function getAuthorizedStoreList(Request $request)
//     {
//     $userId = Auth::user()->id;

//     $search = $request->input('search.value', '');
//     $limit  = $request->input('length', 10);
//     $offset = $request->input('start', 0);

//     $baseQuery = \DB::table('advisor_authorize_stores as aas')
//         ->join('authorize_stores as s', 's.id', '=', 'aas.store_id')
//         ->where('aas.advisor_id', $userId)
//         ->where('s.status', 'active')
//         ->whereRaw("
//             PERIOD_DIFF(
//                 DATE_FORMAT(DATE_ADD(aas.visit_date, INTERVAL 1 MONTH), '%Y%m'),
//                 DATE_FORMAT(CURDATE(), '%Y%m')
//             ) >= 0
//         ");

//     $total = (clone $baseQuery)->count();

//     if (!empty($search)) {
//         $baseQuery->where(function ($q) use ($search) {
//             $q->where('s.store_code', 'like', "%{$search}%")
//               ->orWhere('s.name', 'like', "%{$search}%")
//               ->orWhere('s.mobile', 'like', "%{$search}%");
//         });
//     }

//     $stores = (clone $baseQuery)
//         ->select(
//             's.store_code',
//             's.name',
//             's.mobile'
//         )
//         ->offset($offset)
//         ->limit($limit)
//         ->get();

//     $data = [];
//     foreach ($stores as $store) {
//         $data[] = [
//             'code' => $store->store_code,
//         ];
//     }

//     return response()->json([
//         'status' => true,
//         'msg' => 'fetch list',
//         'recordsTotal' => $total,
//         'recordsFiltered' => $total,
//         'data' => $data
//     ]);
// }




    
//     public function sendResponse($status, $msg, $data = null)
//     {
//         return response()->json([
//             'status' => $status,
//             'msg' => $msg,
//             'data' => $data
//         ]);
//     }

//     public function validateUrl($url)
//     {
//         if (filter_var($url, FILTER_VALIDATE_URL)) {
//             return $url;
//         }
//         return url($url);
//     }
}
