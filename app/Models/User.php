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
        'phone_verified_at' => 'datetime',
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

    // Customers must prove their phone number before using their account or ordering.
    public function needsPhoneVerification(): bool
    {
        // The column is missing until the database update has been run.
        return \App\Services\PhoneVerificationService::enabled()
            && $this->isCustomer()
            && array_key_exists('phone_verified_at', $this->getAttributes())
            && $this->phone_verified_at === null;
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
