<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {}

    /**
     * Tampilkan halaman Dashboard KPI & Grafik (KF-53) dengan data agregasi database.
     */
    public function index(Request $request): View
    {
        $summary = $this->dashboardService->buildSummary($request->query('periode'));

        return view('dashboard.index', $summary);
    }
}
