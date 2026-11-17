<?php

namespace App\Http\Controllers\Admin;

use App\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The number of latest complaints listed on the dashboard.
     */
    private const int LatestComplaintsLimit = 10;

    /**
     * Show the admin dashboard with its statistics and the latest complaints.
     */
    public function __invoke(): View
    {
        $statistics = [
            'users' => User::count(),
            'categories' => Category::count(),
            'complaints' => Complaint::count(),
            'newComplaints' => Complaint::where('status', ComplaintStatus::New)->count(),
            'inProgressComplaints' => Complaint::where('status', ComplaintStatus::InProgress)->count(),
            'resolvedComplaints' => Complaint::where('status', ComplaintStatus::Resolved)->count(),
        ];

        $latestComplaints = Complaint::with([
            'user' => fn (BelongsTo $relation) => $relation->withTrashed(),
            'category' => fn (BelongsTo $relation) => $relation->withTrashed(),
        ])
            ->latest()
            ->latest('id')
            ->limit(self::LatestComplaintsLimit)
            ->get();

        return view('admin.dashboard', [
            'statistics' => $statistics,
            'latestComplaints' => $latestComplaints,
        ]);
    }
}
