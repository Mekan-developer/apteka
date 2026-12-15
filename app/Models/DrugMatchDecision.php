<?php

namespace App\Models;

use App\Enums\DrugMatchDecisionType;
use Database\Factories\DrugMatchDecisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An admin's decision about two positions (see PositionKey): one drug or two different ones.
 * position_a is always the smaller key, so a pair has one decision at most.
 *
 * @property int $id
 * @property DrugMatchDecisionType $type
 * @property string $position_a
 * @property string $position_b
 * @property int|null $user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type', 'position_a', 'position_b', 'user_id'])]
class DrugMatchDecision extends Model
{
    /** @use HasFactory<DrugMatchDecisionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DrugMatchDecisionType::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
