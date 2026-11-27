<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Http\Responses\SuccessfulPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * M1 (ADR-0017): whatever the broker answers (unknown user, throttled, sent), the user sees
 * the same "if the address exists, we have sent a link" message with the same HTTP status,
 * so the form cannot be used to find out which e-mails have an account.
 */
class UniformPasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status = Password::RESET_LINK_SENT) {}

    public function toResponse($request): Response
    {
        return (new SuccessfulPasswordResetLinkRequestResponse(Password::RESET_LINK_SENT))->toResponse($request);
    }
}
