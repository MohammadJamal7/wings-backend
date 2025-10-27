<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PigeonResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'ring_number' => $this->ring_number,
            'gender' => $this->gender,
            'status' => $this->status,
            'breed' => $this->breed,
            'color' => $this->color,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'image' => $this->image ? asset('storage/' . $this->image) : null,
            'notes' => $this->notes,
            'metadata' => $this->metadata,
            
            // Computed attributes
            'age_in_years' => $this->age_in_years,
            'age_in_months' => $this->age_in_months,
            'is_active' => $this->is_active,
            'can_race' => $this->can_race,
            'full_name' => $this->full_name,
            
            // Relationships
            'owner' => $this->whenLoaded('owner', function () {
                return [
                    'id' => $this->owner->id,
                    'first_name' => $this->owner->first_name,
                    'last_name' => $this->owner->last_name,
                    'email' => $this->owner->email,
                ];
            }),
            
            'club' => $this->whenLoaded('club', function () {
                return [
                    'id' => $this->club->id,
                    'name' => $this->club->name,
                ];
            }),
            
            'father' => $this->whenLoaded('father', function () {
                return [
                    'id' => $this->father->id,
                    'name' => $this->father->name,
                    'ring_number' => $this->father->ring_number,
                ];
            }),
            
            'mother' => $this->whenLoaded('mother', function () {
                return [
                    'id' => $this->mother->id,
                    'name' => $this->mother->name,
                    'ring_number' => $this->mother->ring_number,
                ];
            }),
            
            'children' => $this->whenLoaded('children', function () {
                return $this->children->map(function ($child) {
                    return [
                        'id' => $child->id,
                        'name' => $child->name,
                        'ring_number' => $child->ring_number,
                        'gender' => $child->gender,
                    ];
                });
            }),
            
            // Performance data (commented until RaceResult/TrainingResult models exist)
            // 'race_results_count' => $this->whenLoaded('raceResults', function () {
            //     return $this->raceResults->count();
            // }),
            
            // 'training_results_count' => $this->whenLoaded('trainingResults', function () {
            //     return $this->trainingResults->count();
            // }),
            
            // Timestamps
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
