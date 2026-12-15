<?php

namespace App\Services\Analytics;

/**
 * What happened to a drug in one supplier's price list between the last two dates.
 */
enum AssortmentChange: string
{
    case New = 'new';
    case Gone = 'gone';
    case Price = 'price';
    case Same = 'same';
    case Unknown = 'unknown';
    /** The supplier has prices on one of the two dates only: nothing to compare. */
    case Single = 'single';

    public function isChange(): bool
    {
        return in_array($this, [self::New, self::Gone, self::Price], true);
    }
}
