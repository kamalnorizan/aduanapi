<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    /**
     * Display every complaint with its category and responses, one row per response.
     */
    public function index(): View
    {
        $categoriesEloquent = Category::withCount('complaints')

            ->get();

        $categoriesQB = DB::table('categories')
            ->limit(5)
            ->get();

        dd($categoriesEloquent);
        dump(json_encode($categoriesQB));

        $categories = Category::with('complaints.responses')
            ->get();

        $complaintRows = DB::table('categories')
            ->join('complaints', function (JoinClause $join): void {
                $join->on('complaints.category_id', '=', 'categories.id')
                    ->whereNull('complaints.deleted_at');
            })
            ->leftJoin('complaint_responses', function (JoinClause $join): void {
                $join->on('complaint_responses.complaint_id', '=', 'complaints.id')
                    ->whereNull('complaint_responses.deleted_at');
            })
            ->whereNull('categories.deleted_at')
            ->orderBy('categories.id')
            ->orderBy('complaints.id')
            ->orderBy('complaint_responses.id')
            ->get([
                'categories.name as category_name',
                'complaints.title as complaint_title',
                'complaint_responses.message as response_message',
            ]);

        dump($categories);
        dd($complaintRows);

        return view('test.index', compact('complaintRows'));
    }
}
