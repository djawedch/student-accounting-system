<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardMetricsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DashboardMetricsService $metricsService): View
    {
        return view('admin.dashboard', $metricsService->forAdmin(Auth::user()));
    }
}
