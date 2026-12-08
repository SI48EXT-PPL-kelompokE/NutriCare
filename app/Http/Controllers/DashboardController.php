<?php

namespace App\Http\Controllers;

use App\Exports\DashboardReportExport;
use App\Services\DashboardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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

    /**
     * Ekspor ringkasan KPI, tren status gizi, dan kasus tindak lanjut ke PDF (KF-54).
     */
    public function exportPdf(Request $request): Response
    {
        $summary = $this->prepareExportSummary($request);

        $pdf = Pdf::loadView('dashboard.pdf', $summary)
            ->setPaper('a4', 'portrait');

        return $pdf->download('laporan-monitoring-gizi-' . $summary['selectedPeriod'] . '.pdf');
    }

    /**
     * Ekspor ringkasan KPI, tren status gizi, dan kasus tindak lanjut ke Excel (KF-55).
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $summary = $this->prepareExportSummary($request);

        return Excel::download(
            new DashboardReportExport($summary),
            'laporan-monitoring-gizi-' . $summary['selectedPeriod'] . '.xlsx'
        );
    }

    /**
     * Siapkan payload ringkasan lengkap beserta metadata cetak untuk ekspor laporan.
     *
     * @return array<string, mixed>
     */
    private function prepareExportSummary(Request $request): array
    {
        $summary = $this->dashboardService->buildSummary($request->query('periode'), 100);
        $summary['generatedAt'] = now();
        $summary['generatedBy'] = $request->user()?->name ?? 'Admin Puskesmas';

        return $summary;
    }
}
