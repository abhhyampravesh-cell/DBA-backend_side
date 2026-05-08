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

class DbaController extends Controller
{


    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProfile(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->sendResponse(false, "User not authenticated");
        }

        $location = 'N/A';
        if (isset($user->reg_type)) {
            if ($user->reg_type === "Dma") {
                $dd = District::where("id", "=", $user->assign_dma)->first();
                $location = $dd ? $dd->dist_name : 'N/A';
            } elseif ($user->reg_type === "Zma") {
                $dd = Zones::where("id", "=", $user->assign_zma)->first();
                $location = $dd ? $dd->zone_name : 'N/A';
            } elseif ($user->reg_type === "Sma") {
                $dd = States::where("id", "=", $user->assign_sma)->first();
                $location = $dd ? $dd->state_name : 'N/A';
            } elseif ($user->reg_type === "Cma") {
                $dd = Circles::where("id", "=", $user->assign_cma)->first();
                $location = $dd ? $dd->circle_name : 'N/A';
            }
        } elseif (isset($user->district)) {
            $location = $user->district;
        }

        $pay = Payment::where("user_id", $user->id)
            ->orderBy("id", "desc")
            ->first();

        $user->attendanceId = Attendance::select("id")
            ->where("userId", $user->id)
            ->whereDate("created_at", date("Y-m-d"))
            ->first();
            
        $user->punchIn = Attendance::where("userId", $user->id)
                ->whereDate("created_at", date("Y-m-d"))
                ->exists();

        $user->punchOut = Attendance::where("userId", $user->id)
                ->whereDate("created_at", date("Y-m-d"))
                ->whereNotNull("out_time")
                ->exists();
                
        $user->payment = $pay;

        $user->profile_photo = $user->profile_photo ? $this->validateUrl($user->profile_photo) : null;
        $user->aadhar_img = $user->aadhar_img ? $this->validateUrl($user->aadhar_img) : null;
        $user->pan_img = $user->pan_img ? $this->validateUrl($user->pan_img) : null;
        $user->agreement = $user->agreement ? $this->validateUrl($user->agreement) : null;
        $user->location = $location;

        return $this->sendResponse(true, "Success !!", $user);
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->sendResponse(false, "User not authenticated");
        }

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:district_business_advisors,email,' . $user->id,
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return $this->sendResponse(false, $validator->errors()->first());
        }

        try {
            $user->name = $request->name ?? $user->name;
            $user->email = $request->email ?? $user->email;
            $user->state = $request->state ?? $user->state;
            $user->district = $request->district ?? $user->district;
            $user->phone = $request->phone ?? $user->phone;
            $user->address = $request->address ?? $user->address;
            $user->pincode = $request->pincode ?? $user->pincode;
            
            $user->save();

            return $this->sendResponse(true, "Profile updated successfully!", $user);
        } catch (\Exception $e) {
            return $this->sendResponse(false, "Failed to update profile: " . $e->getMessage());
        }
    }

    public function updateKyc(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->sendResponse(false, "User not found");
        }

        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'aadhar_no' => 'nullable|string|max:12',
            'aadhar_img' => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
            'aadhar_back_img' => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
            'pan_img' => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
            'pan_no' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->sendResponse(false, $validator->errors()->first());
        }

        try {
            if ($request->name) $user->name = $request->name;
            if ($request->aadhar_no) $user->aadhar_no = $request->aadhar_no;
            if ($request->pan_no) $user->pan_no = $request->pan_no;

            if ($request->hasFile("aadhar_img")) {
                $filename = uniqid(time()) . "_front." . $request->file('aadhar_img')->extension();
                $request->file('aadhar_img')->move(public_path("img/aadhar"), $filename);
                $user->aadhar_img = "public/img/aadhar/" . $filename;
            }

            if ($request->hasFile("aadhar_back_img")) {
                $filename = uniqid(time()) . "_back." . $request->file('aadhar_back_img')->extension();
                $request->file('aadhar_back_img')->move(public_path("img/aadhar"), $filename);
                $user->aadhar_back_img = "public/img/aadhar/" . $filename;
            }

            if ($request->hasFile("pan_img")) {
                $filename = uniqid(time()) . "_pan." . $request->file('pan_img')->extension();
                $request->file('pan_img')->move(public_path("img/pan"), $filename);
                $user->pan_img = "public/img/pan/" . $filename;
            }

            if ($request->has("bank_name")) $user->bank_name = $request->bank_name;
            if ($request->has("branch_name")) $user->branch_name = $request->branch_name;
            if ($request->has("account_number")) $user->account_number = $request->account_number;
            if ($request->has("account_type")) $user->account_type = $request->account_type;
            if ($request->has("ifsc_code")) $user->ifsc_code = $request->ifsc_code;

            $user->verify = 1; 
            $user->new = "App";
            $user->save();

            return $this->sendResponse(true, "KYC Details Submitted Successfully! Waiting for approval.", $user);
        } catch (\Exception $e) {
            return $this->sendResponse(false, "Failed to update KYC: " . $e->getMessage());
        }
    }

    public function changePassword(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return $this->sendResponse(false, "User not authenticated");
        }

        $validator = Validator::make($request->all(), [
            "currentPassword" => "required",
            "newPassword" => "required|min:6",
        ]);

        if ($validator->fails()) {
            return $this->sendResponse(false, $validator->errors()->first());
        }

        if (Hash::check($request->currentPassword, $user->password)) {
            $user->password = Hash::make($request->newPassword);
            $user->save();
            return $this->sendResponse(true, "Password changed successfully");
        } else {
            return $this->sendResponse(false, "Current password is incorrect");
        }
    }

    public function getDashboardData()
    {
        $date_from = date('Y-m-01 00:00:01');
        $date_to = date('Y-m-d 23:59:59');

        $user = Auth::user();
        if (!$user) {
            return $this->sendResponse(false, "User not authenticated");
        }

        $userDistrict = $user->district ?? null;
        $districtName = $userDistrict ? urlencode($userDistrict) : '';

        // ✅ RUN EXTERNAL API CALLS CONCURRENTLY (POOLING)
        $responses = Http::pool(function ($pool) use ($districtName) {
            $pool->as('sale')->get('https://api.abhhyam.com/api/v1/marketing/get-monthly-state-wise-sale');
            if ($districtName) {
                $pool->as('yellow')->get("http://api.abhhyam.com/api/v1/marketing/get-yellow-card-count/{$districtName}");
                $pool->as('green')->get("http://api.abhhyam.com/api/v1/marketing/get-green-card-count/{$districtName}");
                $pool->as('adc')->get("https://ardhsainikmall.com/api/get-district-wise-adc-count/{$districtName}");
            }
            $pool->as('ssi')->get("http://msmestores.com/api/v1/seller/get-district-wise-ssi-list");
        });

        // Process Sale Data
        $sale = isset($responses['sale']) ? ($responses['sale']->json() ?? 0) : 0;

        // Process Yellow Card
        $yellow_card = isset($responses['yellow']) ? $responses['yellow']->json() : 0;

        // Process Green Card
        $green_card = isset($responses['green']) ? $responses['green']->json() : 0;

        // Process SSI List
        $ssiData = isset($responses['ssi']) ? $responses['ssi']->json() : null;
        $activeSsi = isset($ssiData['data']) ? count($ssiData['data']) : 0;

        // Process ADC Count
        $Adc_count = isset($responses['adc']) ? $responses['adc']->json() : 0;

        // DB Queries
        $self_visit = Visitor::where('user_id', $user->id)->whereBetween('visit_date', [$date_from, $date_to])->count();
        
        $team_member_ids = User::where('refrel_code', $user->code)->pluck('id');
        $team_visits = Visitor::whereIn('user_id', $team_member_ids)->whereBetween('visit_date', [$date_from, $date_to])->count();
        
        $total_tds = Incentive::where('userid', $user->id)->where('status', 'active')->sum('tds');

        $fsiIncome = Income::where('userid', $user->id)->where('income_type', 'AMAI')->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
        $ssiIncome = Income::where('userid', $user->id)->where('income_type', 'SSI')->whereMonth('date', date('m'))->whereYear('date', date('Y'))->sum('amount');
        
        $data = [
            'fsiIncome' => $fsiIncome,
            'activeSsi' => $activeSsi,
            'yellow_card' => $yellow_card,
            'green_card' => $green_card,
            'Adc_count' => $Adc_count,
            'self_visit' => $self_visit,
            'team_visits' => $team_visits,
            'ssiIncome' => $ssiIncome,
            'total_tds' => $total_tds,
            'abhhyam_sale' => $sale
        ];

        return $this->sendResponse(true, "Dashboard Data", $data);
    }

    public function updateProfileimage(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->sendResponse(false, "User not authenticated");
        }

        $validator = Validator::make($request->all(), [
            'profile_photo' => 'required|image|mimes:jpeg,png,jpg|max:10240',
        ]);

        if ($validator->fails()) {
            return $this->sendResponse(false, $validator->errors()->first());
        }

        if ($request->hasFile("profile_photo")) {
            try {
                $file = $request->file('profile_photo');
                $filename = uniqid(time()) . "." . $file->extension();
                $file->move(public_path("img/profile-photo"), $filename);
                
                $user->profile_photo = "public/img/profile-photo/" . $filename;
                $user->save();

                return $this->sendResponse(true, "Profile Image Updated Successfully!", $user);
            } catch (\Exception $e) {
                return $this->sendResponse(false, "Upload Error: " . $e->getMessage());
            }
        }

        return $this->sendResponse(false, "No image uploaded");
    }


    // // get visit list
    // public function getSelfVisit()
    // {
    //     if (!Auth::check()) {
    //         return $this->sendResponse(false, "User not authenticated");
    //     }

    //     $SelfVisit = visitors::select('id', 'store_type', 'store_code', 'remarks', 'visit_date', 'image')
    //         ->where("user_id", Auth::id())
    //         ->orderBy('id', 'DESC')
    //         ->get();

    //     return response()->json([
    //         "status" => true,
    //         "msg" => "Self Visit List!",
    //         "data" => $SelfVisit,
    //     ]);
    // }


// ==============================
    // GET SELF VISIT LIST
    // ==============================
    public function getSelfVisit(Request $request)
    {
        try {
            if (!Auth::check()) {
                return response()->json([
                    'status' => false,
                    'msg' => 'User not authenticated',
                ], 401);
            }

            // Fetch Visits from the main visitors table using the model
            $visits = Visitor::select(
                    'id',
                    'store_type',
                    'store_code',
                    'remarks',
                    'image',
                    'latitude',
                    'longitude',
                    'visit_date',
                    'created_at'
                )
                ->where('user_id', Auth::id())
                ->orderBy('id', 'DESC')
                ->get();

            return response()->json([
                'status' => true,
                'msg' => 'Self Visit List!',
                'data' => $visits,
            ], 200);


    //         return response()->json([
    //     'auth_user_id' => Auth::id(),
    //     'total_records' => Visitor::count(),
    //     'user_records' => Visitor::where('user_id', Auth::id())->count(),
    //     'data' => Visitor::where('user_id', Auth::id())->get()
    // ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Something went wrong',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    private function validateUrl($url)
    {
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        return url($url);
    }

    // Created by prawesh and it is fromed for images compresed size and scroll hporizontally okay...

    /**
     * Compress and Resize Image using GD
     */
    private function compressAndResizeImage($sourcePath, $destinationPath, $quality = 60)
    {
        // Check if GD extension is loaded
        if (!extension_loaded('gd') || !function_exists('imagecreatefromjpeg')) {
            copy($sourcePath, $destinationPath);
            return;
        }

        // Get image info
        $imgInfo = @getimagesize($sourcePath);
        if (!$imgInfo) {
            copy($sourcePath, $destinationPath);
            return;
        }
        
        $mime = $imgInfo['mime'];

        // Create a new image from file
        switch ($mime) {
            case 'image/jpeg':
            case 'image/jpg':
                $image = imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $image = imagecreatefrompng($sourcePath);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($sourcePath);
                break;
            default:
                $image = imagecreatefromjpeg($sourcePath);
        }

        // Get dimensions
        $width = imagesx($image);
        $height = imagesy($image);

        // Maximum width/height
        $maxDim = 1000;
        if ($width > $maxDim || $height > $maxDim) {
            $ratio = $width / $height;
            if ($ratio > 1) {
                $newWidth = $maxDim;
                $newHeight = $maxDim / $ratio;
            } else {
                $newWidth = $maxDim * $ratio;
                $newHeight = $maxDim;
            }
            
            $newImage = imagecreatetruecolor($newWidth, $newHeight);
            
            // Handle transparency for PNG/GIF
            if ($mime == 'image/png' || $mime == 'image/gif') {
                imagealphablending($newImage, false);
                imagesavealpha($newImage, true);
            }
            
            imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $newImage;
        }

        // Save image
        imagejpeg($image, $destinationPath, $quality);

        // Free memory
        imagedestroy($image);
    }

    private function sendResponse($status, $msg, $data = null)
    {
        return response()->json([
            'status' => $status,
            'msg' => $msg,
            'data' => $data
        ]);
    }


    // creating by prawesh 



    // ==============================
    // GET INCOME LIST
    // ==============================
    public function getIncomeList()
    {
        try {
            if (!Auth::check()) {
                return response()->json(['status' => false, 'msg' => 'Unauthorized'], 401);
            }

            $user = Auth::user();
            
            $incomeList = DB::table('income')
                ->select(
                    'id',
                    'amount',
                    'income_from',
                    'income_type',
                    'income_status',
                    'date',
                    'created_at'
                )
                ->where('userid', $user->id)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get();

            return response()->json([
                'status' => true,
                'msg' => 'Income List Fetched!',
                'data' => $incomeList,
                'total_income' => $incomeList->sum('amount')
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Error fetching income',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // create by prawesh 30 april 2026
    // ==============================
    // GET INCOME HISTORY (Monthly)
    // ==============================
    public function getIncomeHistory()
    {
        try {
            if (!Auth::check()) {
                return response()->json(['status' => false, 'msg' => 'Unauthorized'], 401);
            }

            $user = Auth::user();
            
            $history = DB::table('month_income')
                ->where('userid', $user->id)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get();

            return response()->json([
                'status' => true,
                'msg' => 'Income History Fetched!',
                'data' => $history
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Error fetching income history',
                'error' => $e->getMessage()
            ], 500);
        }
    }

 // create by prawesh 30 april 2026
public function addSelfVisit(Request $request)
{
    $validator = Validator::make($request->all(), [
        'store_code' => 'required|string',
        'store_type' => 'nullable|string',
        'remarks'    => 'nullable|string',
        'type'       => 'nullable|string',
        'visit_date' => 'required|date',
        'latitude'   => 'nullable|string',
        'longitude'  => 'nullable|string',
        'image'      => 'sometimes|array|max:5',
        'image.*'    => 'nullable|image|mimes:jpg,jpeg,png|max:10240',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'msg' => $validator->errors()->first()
        ], 422);
    }

    $images = [];
    if ($request->hasFile('image')) {
        $destPath = public_path('img/visits');
        if (!file_exists($destPath)) {
            mkdir($destPath, 0755, true);
        }
        
        $files = $request->file('image');
        if (!is_array($files)) {
            $files = [$files];
        }

        $files = array_slice($files, 0, 5);

        foreach ($files as $file) {
            if ($file) {
                $filename = uniqid(time()) . '_' . str_replace(' ', '_', $file->getClientOriginalName());
                try {
                    $this->compressAndResizeImage($file->getRealPath(), $destPath . '/' . $filename, 50);
                    $images[] = 'public/img/visits/' . $filename;
                } catch (\Exception $e) {
                    return response()->json([
                        'status' => false,
                        'msg' => 'Image upload/processing failed: ' . $e->getMessage(),
                    ], 500);
                }
            }
        }
    }
    
    // Capture the current time in IST to ensure the correct "added" time is shown
    $visitDateWithTime = Carbon::now('Asia/Kolkata')->toDateTimeString();

    try {
        $visit = Visitor::create([
            'user_id'    => Auth::id(),
            'store_code' => $request->store_code,
            'store_type' => $request->store_type,
            'remarks'    => $request->remarks,
            'type'       => $request->type ?? 'Self',
            'latitude'   => $request->latitude ?? '',
            'longitude'  => $request->longitude ?? '',
            'visit_date' => $visitDateWithTime,
            'image'      => !empty($images) ? json_encode($images) : null,
        ]);

        return response()->json([
            'status' => true,
            'msg' => 'Visit Added Successfully!',
            'data' => $visit
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'msg' => 'Failed to save visit record: ' . $e->getMessage()
        ], 500);
    }
}

    // ==============================
    // GET COMPANY WISE SSI LIST
    // ==============================
    public function getCompanyWiseSSI(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['status' => false, 'msg' => 'Unauthorized'], 401);
        }

        $districtName = $user->district ?? null;

        if (!$districtName) {
            return response()->json([
                'status' => false,
                'msg' => 'User district not found',
                'data' => []
            ]);
        }

        $apiUrl = "http://msmestores.com/api/v1/seller/get-district-wise-ssi-list";

        try {
            $apiResponse = Http::withHeaders([
                'Authorization' => 'Bearer 13490|xFLClxk9fqV0fd2Qkppk64kUVXSfOaVvt5slRSWx'
            ])->get($apiUrl);

            if (!$apiResponse->successful()) {
                return response()->json([
                    'status' => false,
                    'msg' => 'API Not Working. Status: ' . $apiResponse->status(),
                    'data' => []
                ]);
            }

            $apiData = $apiResponse->json();
            $ssiList = $apiData['data'] ?? [];

            // Filter by district if possible? The user logic didn't filter by district in the array_filter but fetched district name.
            // Wait, the API URL doesn't seem to take district name as a parameter in the user's provided code.
            // If the API returns all, maybe we should filter by district?
            // However, the user's provided logic didn't actually use $districtName to filter the $ssiList.
            // I'll stick to the user's logic but keep it safe.

            $search = $request->input('search', '');

            if (!empty($search)) {
                $ssiList = array_filter($ssiList, function ($item) use ($search) {
                    return str_contains(strtolower($item['company_name'] ?? ''), strtolower($search)) ||
                           str_contains(strtolower($item['username'] ?? ''), strtolower($search));
                });
                $ssiList = array_values($ssiList);
            }

            $data = [];
            foreach ($ssiList as $row) {
                $netSsi = isset($row['ama_incentive']) && is_numeric($row['ama_incentive']) ? $row['ama_incentive'] . '%' : 'NA';
                $amaIncentive = isset($row['ama_incentive']) && is_numeric($row['ama_incentive']) ? round(($row['ama_incentive'] * 60)/100,2) . '%' : 'NA';

                $data[] = [
                    'name' => $row['company_name'] ?? 'NA',
                    'code' => $row['username'] ?? 'NA',
                    'seller_ssi' => $netSsi,
                    'ama_ssi' => $amaIncentive,
                    'total_product' => $row['total_products'] ?? 'NA'
                ];
            }

            return response()->json([
                'status' => true,
                'msg' => 'Company Wise SSI List Fetched Successfully',
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Error fetching SSI list: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
        
    }





}
