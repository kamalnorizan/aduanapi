<?php

namespace App\Http\Resources\Api\V1;

use App\ComplaintStatus;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Complaint
 */
class ComplaintResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->location,
            'status' => $this->status,
            'status_label' => ComplaintStatus::tryFrom($this->status)?->label() ?? $this->status,
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'images_count' => $this->whenCounted('images'),
            'images' => ComplaintImageResource::collection($this->whenLoaded('images')),
            'responses' => ComplaintResponseResource::collection($this->whenLoaded('responses')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
