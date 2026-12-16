<?php

namespace App\Models;

use App\Services\WhatsAppService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class WhatsAppSubscriber extends Model
{
    protected $table = 'whatsapp_subscribers';
    protected $primaryKey = 'subscriber_id';
    public $timestamps = false;

    protected $fillable = ['name', 'phone', 'birthday', 'anniversary', 'birthday_sent_year', 'anniversary_sent_year'];

    protected $casts = ['birthday' => 'date', 'anniversary' => 'date'];

    // Rules for the "send me offers" fields on the checkout and custom cake forms.
    public static function rules(): array
    {
        return [
            'marketing_opt_in' => 'nullable|boolean',
            'birthday' => 'nullable|date|before:today',
            'anniversary' => 'nullable|date|before_or_equal:today',
        ];
    }

    // Saves the customer only if they ticked the offers box. Never blocks an order.
    public static function subscribeFrom(Request $request): void
    {
        if (!$request->boolean('marketing_opt_in')) {
            return;
        }

        rescue(function () use ($request) {
            static::updateOrCreate(
                ['phone' => app(WhatsAppService::class)->formatPhone((string) $request->input('phone'))],
                array_filter([
                    'name' => $request->input('customer_name'),
                    'birthday' => $request->input('birthday'),
                    'anniversary' => $request->input('anniversary'),
                ])
            );
        });
    }
}
