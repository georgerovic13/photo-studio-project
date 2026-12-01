<?php

namespace App\Http\Controllers\Client;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        $overview = $dashboard->clientOverview($request->user());

        return view('client.dashboard', compact('overview'));
    }
}
