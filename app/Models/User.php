<?php

namespace App\Models;

use App\Services\EmailNotifications;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';
    protected $primaryKey = 'user_id';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id', 'user_id');
    }

    public function cart(): HasMany
    {
        return $this->hasMany(Cart::class, 'user_id', 'user_id');
    }

    /**
     * Password reset links are sent through Brevo instead of Laravel's mailer.
     */
    public function sendPasswordResetNotification($token): void
    {
        app(EmailNotifications::class)->forgotPassword($this, $token);
    }
}
