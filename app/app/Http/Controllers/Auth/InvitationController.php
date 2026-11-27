<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\Actions\AcceptInvitation;
use App\Domain\Identity\Exceptions\InvalidInvitation;
use App\Domain\Identity\Models\Invitation;
use App\Http\Controllers\Controller;
use App\Support\Logging\MaskPersonalData;
use App\Support\Logging\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rules\Password;

/**
 * Invitation landing page (RF-AUT-04, SEC-08). Both routes carry the `signed` middleware:
 * the form posts back to the same signed URL. The token is checked against its hash.
 */
class InvitationController extends Controller
{
    public function show(Request $request, Invitation $invitation, AcceptInvitation $accept): Response
    {
        $error = null;

        try {
            $accept->ensureUsable($invitation, (string) $request->query('token'));
        } catch (InvalidInvitation $e) {
            $error = $e->messageKey();
            SecurityLog::event('invitation_rejected', ['invitation_id' => $invitation->id, 'reason' => $e->reason]);
        }

        return response()->view('invitations.accept', [
            'error' => $error,
            'action' => $request->fullUrl(),
            'maskedEmail' => MaskPersonalData::email($invitation->email),
            // E7: student links carry the placement; they get the notice adapted to minors (SEC-27, C-9).
            'audience' => $invitation->placement_id !== null ? 'student' : 'staff',
        ], $error ? 410 : 200);
    }

    public function store(Request $request, Invitation $invitation, AcceptInvitation $accept): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        try {
            $accept($invitation, (string) $request->query('token'), $validated['password']);
        } catch (InvalidInvitation $e) {
            SecurityLog::event('invitation_rejected', ['invitation_id' => $invitation->id, 'reason' => $e->reason]);

            return redirect()->route('login')->with('error', __($e->messageKey()));
        }

        return redirect()->route('login')->with('status', 'identity.invitation.accept.done');
    }
}
