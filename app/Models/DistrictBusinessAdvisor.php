<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class DistrictBusinessAdvisor extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'district_business_advisors';

    protected $fillable = [
        'sr_no',
        'code',
        'name',
        'email',
        'phone',
        'state',
        'district',
        'pincode',
        'password',
        'aadhar_no',
        'aadhar_img',
        'aadhar_back_img',
        'pan_no',
        'pan_img',
        'bank_name',
        'branch_name',
        'account_number',
        'account_type',
        'ifsc_code',
        'verify',
        'new',
        'profile_photo',
        'joining_date',
        'status',
    ];

    protected $hidden = [
        'password',
    ];


    public function getProfilePhotoAttribute($value)
    {
        if (!$value) return null;
        $path = str_replace('public/', '', $value);
        return url($path);
    }

    public function getAadharImgAttribute($value)
    {
        if (!$value) return null;
        $path = str_replace('public/', '', $value);
        return url($path);
    }

    public function getAadharBackImgAttribute($value)
    {
        if (!$value) return null;
        $path = str_replace('public/', '', $value);
        return url($path);
    }

    public function getPanImgAttribute($value)
    {
        if (!$value) return null;
        $path = str_replace('public/', '', $value);
        return url($path);
    }
}
