<?php

namespace App\Services\Analytics;

/**
 * The market signals between two dates the market tab lists, as the design names them.
 */
enum MarketMode: string
{
    case Gone = 'gone';
    case Reduced = 'reduced';
    case Shortage = 'shortage';
    case PriceUp = 'priceup';
    case PriceDown = 'pricedown';
    case New = 'new';
    case Expanded = 'expanded';
    case Returned = 'returned';
    case Import = 'import';
    case All = 'all';

    /**
     * Whether fewer sources is the news: such modes put the largest drop first.
     */
    public function isDecline(): bool
    {
        return in_array($this, [self::Gone, self::Reduced, self::Import], true);
    }
}
