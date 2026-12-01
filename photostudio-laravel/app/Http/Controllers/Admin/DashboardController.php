<?php

namespace App\Http\Controllers\Admin;

use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(DashboardService $dashboard): View
    {
        return view('admin.dashboard', $dashboard->adminOverview());
    }
}
