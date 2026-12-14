<?php

declare(strict_types=1);

namespace App\Home\Publications;

/**
 * How much a publication matters: an important one stands out on the home
 * page, an urgent one is also announced when a user logs in. The values are
 * the ones the help API sends and the `publicaciones` table stores.
 */
enum Importance: string
{
    case Normal = 'normal';
    case Important = 'important';
    case Urgent = 'urgent';

    /** Unknown values (an API newer than this code) count as normal. */
    public static function fromValue(string $value): self
    {
        return self::tryFrom($value) ?? self::Normal;
    }

    /** The label financiero's staff read. */
    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Important => 'Importante',
            self::Urgent => 'Urgente',
        };
    }

    public function standsOut(): bool
    {
        return $this !== self::Normal;
    }
}
