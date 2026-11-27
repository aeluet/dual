<?php

namespace App\Domain\Identity\Support;

use App\Domain\Placements\Enums\InvitationStatus;
use App\Support\Ui\Chippable;
use App\Support\Ui\ChipVariant;
use Carbon\CarbonImmutable;

/**
 * Student access status of a placement (RF-AUT-05): Sin enviar · Enviado (fecha) · Caducado · Cuenta activa.
 * Rendered with <x-status-chip :status="$state"/>; "Enviado" carries the date.
 */
final readonly class StudentAccessState implements Chippable
{
    public function __construct(
        public InvitationStatus $status,
        public ?CarbonImmutable $sentAt = null,
        public ?CarbonImmutable $expiresAt = null,
    ) {}

    public function chipLabel(): string
    {
        if ($this->status === InvitationStatus::Sent && $this->sentAt !== null) {
            return (string) __('invitations.state.sent_on', ['date' => format_date($this->sentAt)]);
        }

        return $this->status->chipLabel();
    }

    public function chipVariant(): ChipVariant
    {
        return $this->status->chipVariant();
    }

    public function chipIcon(): string
    {
        return $this->status->chipIcon();
    }

    public function isActive(): bool
    {
        return $this->status === InvitationStatus::Active;
    }

    /** A link already exists (pending or expired): the button reads "Resend". */
    public function wasSent(): bool
    {
        return in_array($this->status, [InvitationStatus::Sent, InvitationStatus::Expired], true);
    }
}
