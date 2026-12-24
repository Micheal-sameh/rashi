<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppleWalletRegistration extends Model
{
    protected $fillable = [
        'user_id',
        'device_library_identifier',
        'push_token',
    ];
}
