<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreComplaintImageRequest;
use App\Models\Complaint;
use App\Models\ComplaintImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintImageController extends Controller
{
    /**
     * Store the uploaded images for a complaint.
     */
    public function store(StoreComplaintImageRequest $request, Complaint $complaint): RedirectResponse
    {
        $complaint->attachImages($request->validated('images'));

        return redirect()
            ->route('admin.complaints.show', $complaint)
            ->with('success', 'Gambar berjaya dimuat naik.');
    }

    /**
     * Stream an image of a complaint to an authorized admin.
     *
     * The route scopes the image to the complaint, so an image of another complaint is not found.
     */
    public function show(Complaint $complaint, ComplaintImage $image): StreamedResponse
    {
        abort_unless(Storage::disk(ComplaintImage::Disk)->exists($image->image_path), 404);

        return Storage::disk(ComplaintImage::Disk)->response($image->image_path, headers: [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Soft delete an image of a complaint. The stored file is kept so the record stays restorable.
     */
    public function destroy(Complaint $complaint, ComplaintImage $image): RedirectResponse
    {
        $image->delete();

        return redirect()
            ->route('admin.complaints.show', $complaint)
            ->with('success', 'Gambar berjaya dipadam.');
    }
}
