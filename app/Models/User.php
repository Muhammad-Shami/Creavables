<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable {
    protected $table = 'Users';
    protected $primaryKey = 'user_id';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role'
    ];

    protected $hidden = [
        'password'
    ];

    protected $casts = [
        'created_at' => 'datetime'
    ];

    public function orders() {
        return $this->hasMany(Order::class, 'user_id', 'user_id');
    }

    public function isAdmin(): bool {
        return $this->role === 'admin';
    }
}
