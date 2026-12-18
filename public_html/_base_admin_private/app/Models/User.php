<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $connection = 'registry';

    protected $attributes = ['role' => 'admin'];

    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token', 'mosque_id'];

    protected $casts = ['email_verified_at' => 'datetime', 'disabled_at' => 'datetime'];
}
