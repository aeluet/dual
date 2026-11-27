<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTwoFactorForAdmins;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * TOTP set-up page (SEC-09). Forms post to Fortify's endpoints
 * (two-factor.enable / two-factor.confirm / two-factor.recovery-codes / two-factor.disable).
 */
class TwoFactorSetupController extends Controller
{
    public function __invoke(Request $request): View|Response
    {
        /** @var User $user */
        $user = $request->user();

        // A2: once 2FA is confirmed, managing it needs a session that passed the challenge.
        if (EnsureTwoFactorForAdmins::mustPassChallenge($request, $user)) {
            return EnsureTwoFactorForAdmins::sendToChallenge($request, $user);
        }

        $enabled = $user->two_factor_secret !== null;
        $confirmed = $user->hasConfirmedTwoFactor();
        $justConfirmed = in_array($request->session()->get('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true);

        return view('auth.two-factor-setup', [
            'enabled' => $enabled,
            'confirmed' => $confirmed,
            'required' => EnsureTwoFactorForAdmins::required() && $user->isAdmin(),
            'qrCode' => $enabled && ! $confirmed ? base64_encode($user->twoFactorQrCodeSvg()) : null,
            'setupKey' => $enabled && ! $confirmed ? decrypt((string) $user->two_factor_secret) : null,
            'recoveryCodes' => $confirmed && $justConfirmed ? $user->recoveryCodes() : [],
        ]);
    }
}
