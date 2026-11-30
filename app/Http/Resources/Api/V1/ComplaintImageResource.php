<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ComplaintImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * @mixin ComplaintImage
 */
class ComplaintImageResource extends JsonResource
{
    /**
     * The number of minutes a signed image URL stays valid.
     */
    public const int UrlLifetimeInMinutes = 30;

    /**
     * Transform the resource into an array.
     *
     * The image is stored privately, so the URL is a temporary signed link that needs no token.
     *
     * @return array{uuid: string, url: string, url_expires_at: string, created_at: ?string}
     */
    public function toArray(Request $request): array
    {
        $expiresAt = now()->addMinutes(self::UrlLifetimeInMinutes);

        return [
            'uuid' => $this->uuid,
            'url' => URL::temporarySignedRoute('api.v1.complaints.images.show', $expiresAt, [
                'complaint' => $this->complaint->uuid,
                'image' => $this->uuid,
            ]),
            'url_expires_at' => $expiresAt->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
