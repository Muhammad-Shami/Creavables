<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model {
    protected $table = 'Contact Messages';
    protected $primaryKey = 'message_id';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'subject',
        'message',
        'is_read',
        'created_at'
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'created_at' => 'datetime'
    ];

    public function scopeUnread($query) {
        return $query->where('is_read', false);
    }

    public function scopeRead($query) {
        return $query->where('is_read', true);
    }
}
