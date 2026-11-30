<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreComplaintImageRequest;
use App\Http\Resources\Api\V1\ComplaintImageResource;
use App\Models\Complaint;
use App\Models\ComplaintImage;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintImageController extends Controller
{
    /**
     * Add images to one of the authenticated user's complaints and return all of its images.
     */
    public function store(StoreComplaintImageRequest $request, Complaint $complaint): JsonResponse
    {
        $complaint->attachImages($request->validated('images'));

        $complaint->load(['images' => fn (HasMany $images) => $images->chaperone()]);

        return ComplaintImageResource::collection($complaint->images)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Stream an image to whoever holds its temporary signed URL.
     *
     * The route is protected by the "signed" middleware instead of a token, and
     * scopes the image to the complaint named in the URL.
     */
    public function show(Complaint $complaint, ComplaintImage $image): StreamedResponse
    {
        abort_unless(Storage::disk(ComplaintImage::Disk)->exists($image->image_path), 404);

        return Storage::disk(ComplaintImage::Disk)->response($image->image_path, headers: [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age='.(ComplaintImageResource::UrlLifetimeInMinutes * 60),
        ]);
    }

    /**
     * Soft delete an image of one of the authenticated user's complaints. The stored file is kept.
     */
    public function destroy(Complaint $complaint, ComplaintImage $image): Response
    {
        Gate::authorize('update', $complaint);

        $image->delete();

        return response()->noContent();
    }
}
