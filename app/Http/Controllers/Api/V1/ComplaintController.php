<?php

namespace App\Http\Controllers\Api\V1;

use App\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreComplaintRequest;
use App\Http\Requests\Api\V1\UpdateComplaintRequest;
use App\Http\Resources\Api\V1\ComplaintResource;
use App\Models\Complaint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ComplaintController extends Controller
{
    /**
     * The default and the largest number of complaints returned on one page.
     */
    private const int DefaultPerPage = 10;

    private const int MaxPerPage = 50;

    /**
     * List the authenticated user's own complaints, optionally filtered by category, status and title.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = $this->queryString($request, 'search');
        $categoryUuid = Str::isUuid($this->queryString($request, 'category')) ? $this->queryString($request, 'category') : null;
        $status = ComplaintStatus::tryFrom($this->queryString($request, 'status'));
        $perPage = min(max((int) $this->queryString($request, 'per_page') ?: self::DefaultPerPage, 1), self::MaxPerPage);

        $complaints = $request->user()->complaints()
            ->with(['category' => fn (BelongsTo $category) => $category->withTrashed()])
            ->withCount('images')
            ->when($categoryUuid !== null, fn (Builder $query) => $query->whereHas(
                'category',
                fn (Builder $category) => $category->where('uuid', $categoryUuid),
            ))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', fn (Builder $query) => $query->where('title', 'like', "%{$search}%"))
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return ComplaintResource::collection($complaints);
    }

    /**
     * Store a new complaint for the authenticated user, together with any uploaded images.
     */
    public function store(StoreComplaintRequest $request): JsonResponse
    {
        $complaint = DB::transaction(function () use ($request): Complaint {
            $complaint = $request->user()->complaints()->create($request->complaintAttributes());

            $complaint->attachImages($request->validated('images') ?? []);

            return $complaint->refresh();
        });

        return ComplaintResource::make($this->loadDetails($complaint))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show one of the authenticated user's complaints with its category, images and responses.
     */
    public function show(Complaint $complaint): ComplaintResource
    {
        Gate::authorize('view', $complaint);

        return ComplaintResource::make($this->loadDetails($complaint));
    }

    /**
     * Update one of the authenticated user's complaints while it still has the new status.
     */
    public function update(UpdateComplaintRequest $request, Complaint $complaint): ComplaintResource
    {
        $complaint->update($request->complaintAttributes());

        return ComplaintResource::make($this->loadDetails($complaint));
    }

    /**
     * Soft delete one of the authenticated user's complaints while it still has the new status.
     */
    public function destroy(Complaint $complaint): Response
    {
        Gate::authorize('delete', $complaint);

        $complaint->delete();

        return response()->noContent();
    }

    /**
     * Load the relations shown in a complaint's details without lazy loading inside the resources.
     */
    private function loadDetails(Complaint $complaint): Complaint
    {
        return $complaint->load([
            'category' => fn (BelongsTo $category) => $category->withTrashed(),
            'images' => fn (HasMany $images) => $images->chaperone(),
            'responses' => fn (HasMany $responses) => $responses->oldest()->oldest('id'),
            'responses.user' => fn (BelongsTo $responder) => $responder->withTrashed(),
        ]);
    }

    /**
     * Get a trimmed query string value, or an empty string when it is missing or not a string.
     */
    private function queryString(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }
}
