<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class PersonResource extends JsonResource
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
            'family_id' => $this->family_id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'gender' => $this->gender,
            'status' => $this->status,
            'born_date' => filled($this->born_date) ? Carbon::parse($this->born_date)->toDateString() : null,
            'died_date' => filled($this->died_date) ? Carbon::parse($this->died_date)->toDateString() : null,
            'spouse_name' => $this->spouse_name,
            'notes' => $this->notes,
            'created_by' => $this->created_by,
            'parent' => $this->whenLoaded('parent', fn (): PersonResource => new PersonResource($this->parent)),
            'children' => $this->whenLoaded('children', fn () => PersonResource::collection($this->children)),
            'creator' => $this->whenLoaded('creator', fn (): UserResource => new UserResource($this->creator)),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
