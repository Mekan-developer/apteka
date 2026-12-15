<?php

namespace App\Services\Analytics;

use App\Enums\DrugMatchDecisionType;
use App\Models\DrugMatchDecision;
use App\Models\User;
use App\Repositories\DrugMatchDecisionRepository;
use App\Repositories\PriceItemRepository;
use App\Services\Prices\Parsing\LatinTransliterator;
use App\Services\Prices\PriceSearchService;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The review of doubtful matches: pairs of positions that may be one drug. Nothing is merged on a guess:
 * an admin confirms (merge) or rejects every pair, and a merge never joins positions whose known form,
 * dose or pack size differ.
 */
class DrugMatchService
{
    public function __construct(
        private readonly PriceCatalogueService $catalogues,
        private readonly PriceItemRepository $items,
        private readonly PriceSearchService $search,
        private readonly DrugMatchDecisionRepository $decisions,
        private readonly LatinTransliterator $transliterator,
        private readonly CacheRepository $cache,
    ) {}

    /**
     * Pairs still waiting for a decision, the most similar first.
     *
     * @return list<MatchCandidate>
     */
    public function queue(string $query = '', ?int $minScore = null): array
    {
        $catalogue = $this->catalogues->catalogue();
        $upload = $this->search->dates()->uploads->last();

        if ($upload === null) {
            return [];
        }

        $minScore ??= (int) config('prices.analytics.review_min_score');
        $pairs = $this->cache->remember(
            "analytics.match-pairs:{$upload->id}@{$upload->updated_at?->getTimestamp()}:{$minScore}",
            now()->addHours((int) config('prices.analytics.cache_hours')),
            fn (): array => array_map(fn (object $pair): array => [
                PositionKey::of($pair->base_a, $pair->form_a, $pair->dose_a, $pair->pack_count),
                PositionKey::of($pair->base_b, $pair->form_b, $pair->dose_b, $pair->pack_count),
                (int) $pair->score,
            ], $this->items->similarPositionPairs($upload, $minScore)),
        );

        $rejected = $this->rejectedPairs();
        $matches = PriceCatalogue::matcher($query, $this->transliterator);
        $queue = [];

        /** @var list<array{0: string, 1: string, 2: int}> $pairs */
        foreach ($pairs as [$a, $b, $score]) {
            $groupA = $catalogue->groupOf($a);
            $groupB = $catalogue->groupOf($b);

            if ($groupA === null || $groupB === null || $groupA->id === $groupB->id
                || ! $this->canMerge($groupA, $groupB, $rejected)
                || (! $matches($groupA) && ! $matches($groupB))) {
                continue;
            }

            $queue[] = new MatchCandidate($a, $b, $groupA, $groupB, $score);
        }

        return $queue;
    }

    /**
     * Confirm that two positions are one drug. Refused (false) when their form, dose or pack size contradict,
     * when an admin already said they differ, or when a position is not in the compared prices.
     */
    public function merge(string $positionA, string $positionB, User $admin): bool
    {
        $catalogue = $this->catalogues->catalogue();
        $groupA = $catalogue->groupOf($positionA);
        $groupB = $catalogue->groupOf($positionB);

        if ($groupA === null || $groupB === null || ! $this->canMerge($groupA, $groupB, $this->rejectedPairs())) {
            return false;
        }

        $this->decide(DrugMatchDecisionType::Merge, $positionA, $positionB, $admin);

        return true;
    }

    /**
     * Say that two positions are different drugs: the pair is not offered again and never merged.
     */
    public function reject(string $positionA, string $positionB, User $admin): bool
    {
        $catalogue = $this->catalogues->catalogue();

        if ($catalogue->groupOf($positionA) === null || $catalogue->groupOf($positionB) === null) {
            return false;
        }

        $this->decide(DrugMatchDecisionType::Reject, $positionA, $positionB, $admin);

        return true;
    }

    /**
     * Withdraw the latest decision; false when there is none.
     */
    public function undo(): bool
    {
        $latest = $this->decisions->latest();

        if ($latest === null) {
            return false;
        }

        $this->decisions->delete($latest);

        return true;
    }

    public function withdraw(DrugMatchDecision $decision): void
    {
        $this->decisions->delete($decision);
    }

    /**
     * Replace every decision with the imported ones, in their order. Pairs naming positions that are not in the
     * current prices are kept: they apply once the positions appear.
     *
     * @param  list<array{type: string, a: string, b: string}>  $decisions
     */
    public function replaceAll(array $decisions, User $admin): int
    {
        return DB::transaction(function () use ($decisions, $admin): int {
            $this->decisions->deleteAll();

            foreach ($decisions as $decision) {
                $this->decisions->decide(DrugMatchDecisionType::from($decision['type']), $decision['a'], $decision['b'], $admin->id);
            }

            return count($decisions);
        });
    }

    /**
     * @return Collection<int, DrugMatchDecision> Newest first.
     */
    public function journal(): Collection
    {
        return $this->decisions->latestWithUsers();
    }

    private function decide(DrugMatchDecisionType $type, string $positionA, string $positionB, User $admin): void
    {
        DB::transaction(fn (): DrugMatchDecision => $this->decisions->decide($type, $positionA, $positionB, $admin->id));
    }

    /**
     * Whether every position of one group may be the same drug as every position of the other.
     *
     * @param  array<string, true>  $rejected
     */
    private function canMerge(CatalogueGroup $a, CatalogueGroup $b, array $rejected): bool
    {
        foreach ($a->positions as $first) {
            foreach ($b->positions as $second) {
                $keyA = PositionKey::parse($first);
                $keyB = PositionKey::parse($second);

                if ($keyA === null || $keyB === null || ! $keyA->isCompatibleWith($keyB) || isset($rejected[self::pair($first, $second)])) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return array<string, true>
     */
    private function rejectedPairs(): array
    {
        $pairs = [];

        foreach ($this->decisions->allInOrder() as $decision) {
            if ($decision->type === DrugMatchDecisionType::Reject) {
                $pairs[self::pair($decision->position_a, $decision->position_b)] = true;
            }
        }

        return $pairs;
    }

    private static function pair(string $a, string $b): string
    {
        return $a <= $b ? "{$a}\n{$b}" : "{$b}\n{$a}";
    }
}
