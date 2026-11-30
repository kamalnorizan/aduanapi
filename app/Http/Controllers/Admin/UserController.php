<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * The number of users listed on each page.
     */
    private const int UsersPerPage = 10;

    /**
     * The number of latest complaints listed on a user's page.
     */
    private const int LatestComplaintsLimit = 5;

    /**
     * The account status filters accepted by the user list.
     *
     * @var list<string>
     */
    private const array StatusFilters = ['active', 'deleted', 'all'];

    /**
     * List the users, optionally filtered by name or email, role and account status.
     */
    public function index(Request $request): View
    {
        $search = $this->queryString($request, 'search');
        $role = UserRole::tryFrom($this->queryString($request, 'role'));
        $status = in_array($this->queryString($request, 'status'), self::StatusFilters, true)
            ? $this->queryString($request, 'status')
            : 'active';

        $users = User::query()
            ->when($status === 'deleted', fn (Builder $query) => $query->onlyTrashed())
            ->when($status === 'all', fn (Builder $query) => $query->withTrashed())
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $nameOrEmail) => $nameOrEmail
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
            ))
            ->when($role !== null, fn (Builder $query) => $query->where('role', $role))
            ->latest()
            ->latest('id')
            ->paginate(self::UsersPerPage)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'search' => $search,
            'selectedRole' => $role,
            'selectedStatus' => $status,
        ]);
    }

    /**
     * Show the form for creating a user.
     */
    public function create(): View
    {
        return view('admin.users.create', ['roles' => UserRole::cases()]);
    }

    /**
     * Store a new user. The password is hashed by the model's "hashed" cast.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create([
            ...$request->safe()->only(['name', 'email', 'password']),
            'role' => $request->validated('role') ?? UserRole::User->value,
        ]);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Pengguna berjaya ditambah.');
    }

    /**
     * Show a user, including a soft deleted one, with their complaint count and latest complaints.
     */
    public function show(string $user): View
    {
        $user = User::withTrashed()
            ->withCount('complaints')
            ->with(['complaints' => fn (HasMany $complaints) => $complaints
                ->with(['category' => fn (BelongsTo $category) => $category->withTrashed()])
                ->latest()
                ->latest('id')
                ->limit(self::LatestComplaintsLimit),
            ])
            ->where('uuid', $user)
            ->firstOrFail();

        return view('admin.users.show', [
            'user' => $user,
            'latestComplaints' => $user->complaints,
        ]);
    }

    /**
     * Show the forms for editing a user and resetting their password.
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Update a user's name, email and role.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $user->update($request->validated());

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Pengguna berjaya dikemaskini.');
    }

    /**
     * Reset a user's password and sign them out of their other sessions.
     */
    public function updatePassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $user->update(['password' => $request->validated('password')]);

        $this->endSessions($user, $user->is($request->user()) ? $request->session()->getId() : null);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Kata laluan berjaya ditetapkan semula.');
    }

    /**
     * Soft delete a user, unless they are the current admin or the last active admin.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->isLastActiveAdmin()) {
            return back()->with('error', 'Admin aktif terakhir tidak boleh dinyahaktifkan.');
        }

        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak boleh memadam akaun sendiri.');
        }

        $this->endSessions($user);
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berjaya dinyahaktifkan.');
    }

    /**
     * Restore a soft deleted user.
     */
    public function restore(string $user): RedirectResponse
    {
        $user = User::onlyTrashed()->where('uuid', $user)->firstOrFail();

        $user->restore();

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Pengguna berjaya dipulihkan.');
    }

    /**
     * Invalidate a user's "remember me" cookie, API tokens and stored sessions.
     *
     * A soft deleted user is already refused on their next request because the
     * session guard cannot retrieve them. Removing the sessions as well stops an
     * old session from becoming valid again once the user is restored.
     */
    private function endSessions(User $user, ?string $exceptSessionId = null): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();

        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))
            ->table(config('session.table'))
            ->where('user_id', $user->getKey())
            ->when($exceptSessionId !== null, fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();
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
