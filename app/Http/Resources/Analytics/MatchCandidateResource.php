<?php

namespace App\Http\Resources\Analytics;

use App\Services\Analytics\CatalogueGroup;
use App\Services\Analytics\MatchCandidate;
use App\Services\Analytics\PriceCatalogueService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A pair of drugs that may be one, with what the admin needs to judge: names and who sells them now.
 *
 * @mixin MatchCandidate
 */
class MatchCandidateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'position_a' => $this->positionA,
            'position_b' => $this->positionB,
            'score' => $this->score,
            'a' => $this->side($this->groupA, $request),
            'b' => $this->side($this->groupB, $request),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function side(CatalogueGroup $group, Request $request): array
    {
        $catalogue = app(PriceCatalogueService::class)->catalogue();
        $now = $catalogue->currentUploadId();
        $pharmacies = $now === null ? [] : array_keys($group->pharmaciesIn($now));

        return [
            'drug' => (new CatalogueGroupResource($group))->resolve($request),
            'spellings' => array_slice(array_map('strval', array_keys($group->spellings)), 0, 5),
            'sources' => array_slice(array_map(fn (int $id): string => $catalogue->pharmacyName($id), $pharmacies), 0, 8),
            'sources_count' => count($pharmacies),
        ];
    }
}
