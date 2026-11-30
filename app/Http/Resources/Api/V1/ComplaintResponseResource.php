<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ComplaintResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ComplaintResponse
 */
class ComplaintResponseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Only the responder's name is exposed, never their email or other account details.
     *
     * @return array{uuid: string, message: string, responder_name: ?string, created_at: ?string}
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'message' => $this->message,
            'responder_name' => $this->user?->name,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
