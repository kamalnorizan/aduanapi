<?php

namespace App\Http\Controllers\Admin;

use App\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreComplaintRequest;
use App\Http\Requests\Admin\UpdateComplaintRequest;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    /**
     * The number of complaints listed on each page.
     */
    private const int ComplaintsPerPage = 10;

    /**
     * List the complaints, optionally filtered by category, status and title.
     */
    public function index(Request $request): View
    {
        $search = $this->queryString($request, 'search');
        $categoryUuid = Str::isUuid($this->queryString($request, 'category'))
            ? $this->queryString($request, 'category')
            : null;
        $status = ComplaintStatus::tryFrom($this->queryString($request, 'status'));

        $complaints = Complaint::query()
            ->with($this->complainantAndCategory())
            ->when($categoryUuid !== null, fn (Builder $query) => $query->whereHas(
                'category',
                fn (Builder $category) => $category->where('uuid', $categoryUuid),
            ))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', fn (Builder $query) => $query->where('title', 'like', "%{$search}%"))
            ->latest()
            ->latest('id')
            ->paginate(self::ComplaintsPerPage)
            ->withQueryString();

        return view('admin.complaints.index', [
            'complaints' => $complaints,
            'categories' => Category::query()->orderBy('name')->get(['uuid', 'name']),
            'statuses' => ComplaintStatus::cases(),
            'search' => $search,
            'selectedCategoryUuid' => $categoryUuid,
            'selectedStatus' => $status,
        ]);
    }

    /**
     * Show the form for creating a complaint.
     */
    public function create(): View
    {
        return view('admin.complaints.create', $this->formOptions());
    }

    /**
     * Store a new complaint with the default status, together with any uploaded images.
     */
    public function store(StoreComplaintRequest $request): RedirectResponse
    {
        $complaint = DB::transaction(function () use ($request): Complaint {
            $complaint = Complaint::create($request->safe()->except('images'));

            foreach ($request->validated('images') ?? [] as $image) {
                $complaint->images()->create([
                    'image_path' => $image->store("complaints/{$complaint->id}", ComplaintImageController::Disk),
                ]);
            }

            return $complaint;
        });

        return redirect()
            ->route('admin.complaints.show', $complaint)
            ->with('success', 'Aduan berjaya ditambah.');
    }

    /**
     * Show the details of a complaint.
     */
    public function show(Complaint $complaint): View
    {
        return view('admin.complaints.show', [
            'complaint' => $complaint->load([...$this->complainantAndCategory(), 'images']),
        ]);
    }

    /**
     * Show the form for editing a complaint.
     */
    public function edit(Complaint $complaint): View
    {
        return view('admin.complaints.edit', [
            'complaint' => $complaint,
            'statuses' => ComplaintStatus::cases(),
            ...$this->formOptions($complaint),
        ]);
    }

    /**
     * Update a complaint.
     */
    public function update(UpdateComplaintRequest $request, Complaint $complaint): RedirectResponse
    {
        $complaint->update($request->validated());

        return redirect()
            ->route('admin.complaints.show', $complaint)
            ->with('success', 'Aduan berjaya dikemaskini.');
    }

    /**
     * Soft delete a complaint.
     */
    public function destroy(Complaint $complaint): RedirectResponse
    {
        $complaint->delete();

        return redirect()
            ->route('admin.complaints.index')
            ->with('success', 'Aduan berjaya dipadam.');
    }

    /**
     * Get the eager loads for a complaint's complainant and category, including soft deleted ones.
     *
     * @return array<string, callable(BelongsTo): mixed>
     */
    private function complainantAndCategory(): array
    {
        return [
            'user' => fn (BelongsTo $relation) => $relation->withTrashed(),
            'category' => fn (BelongsTo $relation) => $relation->withTrashed(),
        ];
    }

    /**
     * Get the complainants and categories selectable in the complaint form.
     *
     * A soft deleted complainant or category stays selectable for the complaint that already uses it.
     *
     * @return array{users: Collection<int, User>, categories: Collection<int, Category>}
     */
    private function formOptions(?Complaint $complaint = null): array
    {
        return [
            'users' => User::withTrashed()
                ->where(fn (Builder $query) => $query->whereNull('deleted_at')->orWhere('id', $complaint?->user_id))
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'categories' => Category::withTrashed()
                ->where(fn (Builder $query) => $query->whereNull('deleted_at')->orWhere('id', $complaint?->category_id))
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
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
