<?php

namespace App\Enums;

enum MenuStatus: string
{
    case Available = 'available';
    case SoldOut = 'sold_out';
    case PreOrder = 'pre_order';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::SoldOut => 'Habis',
            self::PreOrder => 'Pre-Order',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Available => 'green',
            self::SoldOut => 'red',
            self::PreOrder => 'amber',
        };
    }

    /**
     * Resolve status automatically from stock and manual pre-order flag.
     */
    public static function resolve(int $stock, bool $isPreOrder): self
    {
        if ($isPreOrder) {
            return self::PreOrder;
        }

        return $stock > 0 ? self::Available : self::SoldOut;
    }
}
