<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ddoUser extends Model
{
    // 🔥 Table name (IMPORTANT)
    protected $table = 'ddo_users';

    // 🔥 Mass assignment (VERY IMPORTANT)
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    // 🔒 Hide sensitive data
    protected $hidden = [
        'password',
    ];
}