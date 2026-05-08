<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     * 
     * 
     */
     
     protected $guard = 'users';
    protected $fillable = [
        'name',
        'email',
        'password',
        'mobile',
        'state',
        'city',
        'pincode',
        'type',
        'aadhar_no',
        'pan_no',
        'aadhar_img',
        'pan_img',
        'bank_name',
        'branch_name',
        'account_number',
        'agreement',
        'application_form',
        'ifsc_code',
        'assign_dma',
        'assign_zma',
        'assign_sma',
        'assign_cma',
        'new',
        'pension_type',
        'request'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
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

    public function getPanImgAttribute($value)
    {
        if (!$value) return null;
        $path = str_replace('public/', '', $value);
        return url($path);
    }
}
