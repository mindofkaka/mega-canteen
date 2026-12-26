<?php

namespace App\Enums;

enum OrderStatus: string
{
    case WaitingForPayment = 'waiting for payment';
    case WaitingForConfirmation = 'waiting for confirmation';
    case ReadyToPickUp = 'ready to pick-up';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::WaitingForPayment => 'Waiting for payment',
            self::WaitingForConfirmation => 'Waiting for confirmation',
            self::ReadyToPickUp => 'Ready to pick-up',
            self::Finished => 'Finished',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::WaitingForPayment => 'amber',
            self::WaitingForConfirmation => 'blue',
            self::ReadyToPickUp => 'green',
            self::Finished => 'zinc',
        };
    }
}
