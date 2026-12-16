<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppSubscriber;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppOfferController extends Controller
{
    private const TYPES = [
        'offer' => 'Special discount or offer',
        'product' => 'New product announcement',
        'season' => 'Seasonal or festival offer',
    ];

    public function index(): View
    {
        return view('admin.whatsapp-offers', [
            'adminTitle' => 'WhatsApp Offers',
            'types' => self::TYPES,
            'subscribers' => WhatsAppSubscriber::orderBy('name')->paginate(20),
        ]);
    }

    public function send(Request $request, WhatsAppService $whatsApp): RedirectResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:' . implode(',', array_keys(self::TYPES)),
            'message' => 'required|string|max:500',
        ]);

        set_time_limit(0);
        $sent = 0;
        foreach (WhatsAppSubscriber::orderBy('subscriber_id')->cursor() as $subscriber) {
            $sent += $whatsApp->sendOffer($subscriber, $validated['message']) ? 1 : 0;
        }

        return back()->with($sent ? 'success' : 'error', $sent
            ? "Message sent to {$sent} subscriber(s)."
            : 'Nothing was sent. Check that you have subscribers and the Brevo offer template is set up.');
    }

    public function destroy(int $id): RedirectResponse
    {
        WhatsAppSubscriber::findOrFail($id)->delete();

        return back()->with('success', 'Subscriber removed.');
    }
}
