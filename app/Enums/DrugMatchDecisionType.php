<?php

namespace App\Enums;

/**
 * What an admin decided about two positions the analytics could not match on their own.
 * Merge: one drug, counted together everywhere. Reject: different drugs, never offered as a pair again.
 */
enum DrugMatchDecisionType: string
{
    case Merge = 'merge';
    case Reject = 'reject';

    public function label(): string
    {
        return __("prices.match_decisions.{$this->value}");
    }
}
