<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PhoneVerificationService as Phones;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Customers verify their mobile number with an SMS code before their account is fully active.
 * Visitors (guest checkout, custom cake advance) verify a number for their browser session only.
 */
class PhoneVerificationController extends Controller
{
    public function __construct(private Phones $phones)
    {
    }

    public function notice(): View|RedirectResponse
    {
        if (!Phones::enabled()) {
            return redirect()->route('my-account');
        }

        $user = Auth::user();
        $target = $this->targetPhone($user);
        $owner = Phones::accountOwner($user);

        return view('pages.verify-phone', [
            'pageTitle' => 'Verify Your Phone',
            'user' => $user,
            'target' => $target,
            'codeSent' => $this->phones->hasActiveCode($owner, $target),
            'wait' => $this->phones->cooldownSeconds($owner, $target),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($request->filled('phone')) {
            $request->validate(['phone' => ['required', 'string', 'max:30', Phones::rule()]]);
            $phone = Phones::normalize($request->input('phone'));

            if (Phones::usedByAnotherAccount($phone, $user->user_id)) {
                return back()->withInput()->withErrors(['phone' => 'This phone number is already verified on another account.']);
            }

            if ($user->phone_verified_at && Phones::normalize($user->phone) === $phone) {
                $user->forceFill(['pending_phone' => null])->save();
                return redirect()->route('phone.verify.notice')->with('success', 'This number is already verified on your account.');
            }

            // A verified customer keeps their current number until the new one is proven.
            $user->forceFill($user->phone_verified_at
                ? ['pending_phone' => $phone]
                : ['phone' => $phone, 'pending_phone' => null])->save();
        }

        $target = $this->targetPhone($user->fresh());
        if (!$target) {
            return back()->withErrors(['phone' => Phones::FORMAT_MESSAGE]);
        }

        if (Phones::usedByAnotherAccount($target, $user->user_id)) {
            return back()->withErrors(['phone' => 'This phone number is already verified on another account. Please use a different number.']);
        }

        $result = $this->phones->send(Phones::accountOwner($user), $target);

        return redirect()->route('phone.verify.notice')->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function confirm(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $request->validate(['code' => ['required', 'string']], ['code.required' => 'Enter the code we sent you by SMS.']);

        $target = $this->targetPhone($user);
        if (!$target) {
            return redirect()->route('phone.verify.notice')->withErrors(['phone' => Phones::FORMAT_MESSAGE]);
        }

        $result = $this->phones->verify(Phones::accountOwner($user), $target, trim((string) $request->input('code')));
        if (!$result['ok']) {
            return back()->withErrors(['code' => $result['message']]);
        }

        $saved = DB::transaction(function () use ($user, $target) {
            if (User::where('phone', $target)->whereNotNull('phone_verified_at')->where('user_id', '!=', $user->user_id)->lockForUpdate()->exists()) {
                return false;
            }

            $user->forceFill([
                'phone' => $target,
                'phone_verified_at' => now(),
                'pending_phone' => null,
            ])->save();

            return true;
        });

        if (!$saved) {
            return back()->withErrors(['code' => 'This phone number is already verified on another account.']);
        }

        $this->phones->rememberForSession($request, $target);

        return redirect()->intended(route('my-account'))->with('success', $result['message']);
    }

    public function cancelChange(): RedirectResponse
    {
        Auth::user()->forceFill(['pending_phone' => null])->save();

        return redirect()->route('my-account')->with('success', 'Phone number change cancelled. Your verified number is unchanged.');
    }

    // Guest checkout and custom cake advance: prove a number for this browser session.
    public function sendForVisitor(Request $request): RedirectResponse
    {
        $request->validate(['phone' => ['required', 'string', 'max:30', Phones::rule()]]);
        $phone = Phones::normalize($request->input('phone'));

        $result = $this->phones->send(Phones::sessionOwner($request), $phone);
        if ($result['ok']) {
            $request->session()->put('visitor_phone_pending', $phone);
        }

        return back()->withInput()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function verifyForVisitor(Request $request): RedirectResponse
    {
        $request->validate([
            'phone' => ['required', 'string', 'max:30', Phones::rule()],
            'code' => ['required', 'string'],
        ], ['code.required' => 'Enter the code we sent you by SMS.']);

        $phone = Phones::normalize($request->input('phone'));
        $result = $this->phones->verify(Phones::sessionOwner($request), $phone, trim((string) $request->input('code')));

        if (!$result['ok']) {
            return back()->withInput()->withErrors(['code' => $result['message']]);
        }

        $this->phones->rememberForSession($request, $phone);
        $request->session()->forget('visitor_phone_pending');

        return back()->withInput()->with('success', $result['message']);
    }

    // The number being verified: a pending new number, otherwise the account's number.
    private function targetPhone(User $user): ?string
    {
        return Phones::normalize($user->pending_phone) ?? Phones::normalize($user->phone);
    }
}
