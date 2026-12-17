<?php

namespace Inovector\Mixpost\Models;

use Illuminate\Database\Eloquent\Model;
use Inovector\Mixpost\Casts\EncryptArrayObject;

class UserTwoFactorAuth extends Model
{
    public $table = 'mixpost_user_two_factor_auth';

    protected $fillable = [
        'secret_key',
        'recovery_codes',
        'confirmed_at',
    ];

    protected $casts = [
        'secret_key' => 'encrypted',
        'recovery_codes' => EncryptArrayObject::class,
        'confirmed_at' => 'datetime',
    ];

    protected $hidden = [
        'secret_key',
        'recovery_codes',
    ];
}
