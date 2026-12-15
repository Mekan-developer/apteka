<?php

namespace App\Http\Resources\Analytics;

use App\Models\DrugMatchDecision;
use App\Services\Analytics\PriceCatalogueService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A decision in the journal, its positions named as the sheets name them when they are in the compared prices.
 *
 * @mixin DrugMatchDecision
 */
class DrugMatchDecisionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $catalogue = app(PriceCatalogueService::class)->catalogue();

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'position_a' => $this->position_a,
            'position_b' => $this->position_b,
            'name_a' => $catalogue->groupOf($this->position_a)?->name,
            'name_b' => $catalogue->groupOf($this->position_b)?->name,
            'user' => $this->whenLoaded('user', fn (): ?string => $this->user?->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
