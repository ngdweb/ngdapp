<?php

namespace App\Http\Controllers;

use App\Models\Ngd001Frame;
use App\Models\Ngd001FrameCategory;
use App\Models\Ngd002Frame;
use App\Models\Ngd002FrameCategory;
use App\Support\AppContext;

class DashboardController extends Controller
{
    public function index()
    {
        // Read the current app's own tables so each login only sees its data.
        [$catModel, $frameModel] = AppContext::code() === 'ngd002'
            ? [Ngd002FrameCategory::class, Ngd002Frame::class]
            : [Ngd001FrameCategory::class, Ngd001Frame::class];

        // Lightweight aggregate queries — safe even with very large tables.
        $totalCategories    = $catModel::count();
        $activeCategories   = $catModel::where('status', 1)->count();
        $inactiveCategories = $totalCategories - $activeCategories;
        $totalRecords       = $frameModel::count();

        $recentCategories = $catModel::latest()->limit(5)->get(['id', 'category_name', 'status', 'created_at']);

        return view('dashboard', compact(
            'totalCategories',
            'activeCategories',
            'inactiveCategories',
            'totalRecords',
            'recentCategories'
        ));
    }
}
