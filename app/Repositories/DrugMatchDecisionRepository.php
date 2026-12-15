<?php

namespace App\Repositories;

use App\Enums\DrugMatchDecisionType;
use App\Models\DrugMatchDecision;
use Illuminate\Database\Eloquent\Collection;

class DrugMatchDecisionRepository
{
    /**
     * Every decision in the order they were taken, which is the order they apply in.
     *
     * @return Collection<int, DrugMatchDecision>
     */
    public function allInOrder(): Collection
    {
        return DrugMatchDecision::query()->orderBy('id')->get();
    }

    /**
     * The decisions for the journal, newest first, with who took them.
     *
     * @return Collection<int, DrugMatchDecision>
     */
    public function latestWithUsers(): Collection
    {
        return DrugMatchDecision::query()->with('user:id,name')->latest('id')->get();
    }

    /**
     * Changes whenever a decision is taken or withdrawn, so the analytics built on the decisions are rebuilt.
     */
    public function version(): string
    {
        $row = DrugMatchDecision::query()->toBase()->selectRaw('count(*) as total, max(id) as last_id, max(updated_at) as changed_at')->first();

        return $row === null ? '0' : implode('-', [$row->total, $row->last_id ?? 0, $row->changed_at ?? '']);
    }

    /**
     * Take a decision about a pair, replacing an earlier one about the same pair.
     */
    public function decide(DrugMatchDecisionType $type, string $positionA, string $positionB, ?int $userId): DrugMatchDecision
    {
        [$first, $second] = $positionA <= $positionB ? [$positionA, $positionB] : [$positionB, $positionA];

        DrugMatchDecision::query()->where('position_a', $first)->where('position_b', $second)->delete();

        return DrugMatchDecision::query()->create([
            'type' => $type,
            'position_a' => $first,
            'position_b' => $second,
            'user_id' => $userId,
        ]);
    }

    public function delete(DrugMatchDecision $decision): void
    {
        $decision->delete();
    }

    public function latest(): ?DrugMatchDecision
    {
        return DrugMatchDecision::query()->latest('id')->first();
    }

    public function deleteAll(): void
    {
        DrugMatchDecision::query()->delete();
    }
}
