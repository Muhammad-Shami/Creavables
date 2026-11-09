<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContactMessage extends Model {
    protected $table='Contact Messages'; protected $primaryKey='message_id'; public $timestamps=false;
    protected $fillable=['name','email','subject','message','created_at'];
}