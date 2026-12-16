<?php

namespace App\Services;

use App\Enums\StatusGizi;
use App\Models\Balita;
use App\Models\DistribusiPmt;
use App\Models\JadwalPosyandu;
use App\Models\PaketPmt;
use App\Models\PengukuranKms;
use App\Models\Presensi;
use App\Models\StokGudang;
use App\Models\SuratRujukan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class DashboardService
{
    private const MONTH_NAMES_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private const MONTH_SHORT_ID = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public function __construct(
        private readonly PmtStockService $pmtStockService
    ) {}

    /**
     * Daftar opsi filter periode (YYYY-MM => Label Indonesia) dari data aktual dan bulan berjalan.
     */
    public function getPeriodOptions(): array
    {
        $now = Carbon::today();
        $periods = collect([$now->format('Y-m')]);

        $kmsDates = PengukuranKms::query()
            ->whereNotNull('date')
            ->pluck('date')
            ->map(fn ($date) => Carbon::parse($date)->format('Y-m'));

        $jadwalDates = JadwalPosyandu::query()
            ->whereNotNull('date')
            ->pluck('date')
            ->map(fn ($date) => Carbon::parse($date)->format('Y-m'));

        $periods = $periods->merge($kmsDates)->merge($jadwalDates)
            ->unique()
            ->sortDesc()
            ->values();

        $options = [];
        foreach ($periods as $ym) {
            $parsed = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
            $monthLabel = $this->formatMonthYear($parsed);
            $options[$ym] = $ym === $now->format('Y-m')
                ? 'Bulan Ini (' . self::MONTH_SHORT_ID[$parsed->month] . ' ' . $parsed->year . ')'
                : $monthLabel;
        }

        return $options;
    }

    /**
     * Susun seluruh payload KPI, grafik Chart.js, dan kasus tindak lanjut untuk Dashboard.
     */
    public function buildSummary(?string $requestedPeriod = null, int $caseLimit = 10): array
    {
        $periodOptions = $this->getPeriodOptions();
        $defaultPeriod = array_key_first($periodOptions) ?? Carbon::today()->format('Y-m');
        $selectedPeriod = ($requestedPeriod && array_key_exists($requestedPeriod, $periodOptions))
            ? $requestedPeriod
            : $defaultPeriod;

        $periodStart = Carbon::createFromFormat('Y-m', $selectedPeriod)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $latestMeasurements = $this->latestMeasurementsUpTo($periodEnd);
        $distributionCounts = $this->countByBucket($latestMeasurements);
        $measuredTotal = $distributionCounts['total'];
        $perhatianKhusus = $distributionCounts['berisiko'] + $distributionCounts['kritis'];
        $perhatianPersen = $measuredTotal > 0
            ? round(($perhatianKhusus / $measuredTotal) * 100, 1)
            : 0.0;

        $totalBalita = Balita::where('created_at', '<=', $periodEnd)->count();
        $balitaBaruBulanIni = Balita::whereBetween('created_at', [$periodStart, $periodEnd])->count();

        $attendance = $this->calculateAttendance($periodStart, $periodEnd);
        $pmtStock = $this->calculatePmtAvailability($periodEnd);

        $kpi = [
            'total_balita' => $totalBalita,
            'balita_baru_bulan_ini' => $balitaBaruBulanIni,
            'perhatian_khusus' => $perhatianKhusus,
            'perhatian_persen' => $perhatianPersen,
            'kehadiran_persen' => $attendance['rate'],
            'target_spm_persen' => 85.0,
            'posyandu_aktif' => $attendance['active_locations'],
            'presensi_catatan' => $attendance['note'],
            'stok_pmt_paket' => $pmtStock['paket_tersedia'],
            'stok_pmt_badge' => $pmtStock['badge'],
            'stok_pmt_keterangan' => $pmtStock['keterangan'],
        ];

        $trendChart = $this->buildTrendChart($periodStart);
        $distribution = $this->buildDistributionSummary($distributionCounts);
        $followUpCases = $this->buildFollowUpCases($latestMeasurements, $caseLimit);

        return [
            'periodOptions' => $periodOptions,
            'selectedPeriod' => $selectedPeriod,
            'activePeriodLabel' => $this->formatMonthYear($periodStart),
            'kpi' => $kpi,
            'trendChart' => $trendChart,
            'distribution' => $distribution,
            'followUpCases' => $followUpCases,
        ];
    }

    /**
     * Ambil pengukuran KMS terbaru per balita sampai akhir periode yang dipilih.
     */
    private function latestMeasurementsUpTo(Carbon $periodEnd): Collection
    {
        return PengukuranKms::query()
            ->with(['balita.orangTua'])
            ->whereDate('date', '<=', $periodEnd->toDateString())
            ->whereNotNull('status_gizi')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            ->unique('balita_id')
            ->values();
    }

    private function classifyBucket(?StatusGizi $status): ?string
    {
        if (! $status) {
            return null;
        }

        return match ($status) {
            StatusGizi::NORMAL,
            StatusGizi::TINGGI => 'normal',

            StatusGizi::GIZI_KURANG,
            StatusGizi::BERAT_BADAN_KURANG,
            StatusGizi::RISIKO_GIZI_LEBIH,
            StatusGizi::GIZI_LEBIH => 'berisiko',

            StatusGizi::STUNTING,
            StatusGizi::SANGAT_PENDEK,
            StatusGizi::GIZI_BURUK,
            StatusGizi::BERAT_BADAN_SANGAT_KURANG,
            StatusGizi::OBESITAS => 'kritis',
        };
    }

    private function countByBucket(Collection $measurements): array
    {
        $counts = ['normal' => 0, 'berisiko' => 0, 'kritis' => 0];

        foreach ($measurements as $kms) {
            $bucket = $this->classifyBucket($kms->status_gizi);
            if ($bucket !== null) {
                $counts[$bucket]++;
            }
        }

        $counts['total'] = $counts['normal'] + $counts['berisiko'] + $counts['kritis'];

        return $counts;
    }

    private function calculateAttendance(Carbon $periodStart, Carbon $periodEnd): array
    {
        $hasStatus = Schema::hasColumn('jadwal_posyandu', 'status');

        $locationsQuery = JadwalPosyandu::query();
        if ($hasStatus) {
            $locationsQuery->where('status', 'aktif');
        }
        $activeLocations = (int) $locationsQuery->distinct('location')->count('location');

        $periodPresensi = Presensi::query()->whereHas('jadwal', function ($q) use ($periodStart, $periodEnd, $hasStatus) {
            $q->whereBetween('date', [$periodStart->toDateString(), $periodEnd->toDateString()]);
            if ($hasStatus) {
                $q->where('status', 'aktif');
            }
        });

        $totalInPeriod = (clone $periodPresensi)->count();
        $scopeNote = $activeLocations . ' Posyandu aktif';

        if ($totalInPeriod > 0) {
            $hadirInPeriod = (clone $periodPresensi)->where('presence_status', 'hadir')->count();
            $rate = round(($hadirInPeriod / $totalInPeriod) * 100, 1);

            return [
                'rate' => $rate,
                'active_locations' => $activeLocations,
                'note' => $scopeNote,
            ];
        }

        $cumulativePresensi = Presensi::query()->whereHas('jadwal', function ($q) use ($periodEnd, $hasStatus) {
            $q->whereDate('date', '<=', $periodEnd->toDateString());
            if ($hasStatus) {
                $q->where('status', 'aktif');
            }
        });

        $totalCumulative = (clone $cumulativePresensi)->count();
        $hadirCumulative = $totalCumulative > 0
            ? (clone $cumulativePresensi)->where('presence_status', 'hadir')->count()
            : 0;

        return [
            'rate' => $totalCumulative > 0 ? round(($hadirCumulative / $totalCumulative) * 100, 1) : 0.0,
            'active_locations' => $activeLocations,
            'note' => $totalCumulative > 0 ? $scopeNote . ' (kumulatif)' : $scopeNote,
        ];
    }

    private function calculatePmtAvailability(Carbon $periodEnd): array
    {
        $warehouse = $this->pmtStockService->getWarehouseSummaryStats();

        $stockByBarang = StokGudang::query()
            ->where('stock_qty', '>', 0)
            ->whereDate('exp_date', '>=', Carbon::today())
            ->selectRaw('barang_id, SUM(stock_qty) as total_qty')
            ->groupBy('barang_id')
            ->pluck('total_qty', 'barang_id');

        $paketAktif = PaketPmt::with('komposisiPaketPmt')
            ->where('status', true)
            ->get();

        $estimasiPaket = 0;
        foreach ($paketAktif as $paket) {
            if ($paket->komposisiPaketPmt->isEmpty()) {
                continue;
            }

            $capacities = [];
            foreach ($paket->komposisiPaketPmt as $komposisi) {
                $needed = (float) $komposisi->jumlah;
                if ($needed <= 0) {
                    continue;
                }
                $available = (float) ($stockByBarang[$komposisi->barang_id] ?? 0);
                $capacities[] = (int) floor($available / $needed);
            }

            if ($capacities !== []) {
                $estimasiPaket += max(0, min($capacities));
            }
        }

        $windowStart = $periodEnd->copy()->subDays(29)->startOfDay();
        $distributedLast30Days = (float) DistribusiPmt::query()
            ->whereBetween('handover_date', [$windowStart->toDateString(), $periodEnd->toDateString()])
            ->sum('jumlah');

        if ($distributedLast30Days > 0 && $estimasiPaket > 0) {
            $avgDaily = $distributedLast30Days / 30;
            $sisaHari = (int) max(1, floor($estimasiPaket / $avgDaily));
            $badge = 'Sisa ' . $sisaHari . ' hari';
        } else {
            $badge = $warehouse['total_batch_aktif'] . ' batch aktif';
        }

        $kritNote = $warehouse['stok_kritis_batches'] > 0
            ? $warehouse['stok_kritis_batches'] . ' batch stok kritis'
            : $paketAktif->count() . ' paket PMT aktif siap salur';

        return [
            'paket_tersedia' => $estimasiPaket,
            'badge' => $badge,
            'keterangan' => $kritNote,
        ];
    }

    private function buildTrendChart(Carbon $periodStart): array
    {
        $labels = [];
        $normalSeries = [];
        $riskSeries = [];
        $severeSeries = [];
        $validSeverePoints = [];

        for ($i = 5; $i >= 0; $i--) {
            $cursor = $periodStart->copy()->subMonths($i);
            $monthEnd = $cursor->copy()->endOfMonth();

            $labels[] = $i === 0
                ? self::MONTH_SHORT_ID[$cursor->month] . ' ' . $cursor->year
                : self::MONTH_SHORT_ID[$cursor->month];

            $snapshot = $this->countByBucket($this->latestMeasurementsUpTo($monthEnd));
            $total = $snapshot['total'];

            if ($total > 0) {
                $normalPct = round(($snapshot['normal'] / $total) * 100, 1);
                $riskPct = round(($snapshot['berisiko'] / $total) * 100, 1);
                $severePct = round(($snapshot['kritis'] / $total) * 100, 1);
                $validSeverePoints[] = $severePct;
            } else {
                $normalPct = 0.0;
                $riskPct = 0.0;
                $severePct = 0.0;
            }

            $normalSeries[] = $normalPct;
            $riskSeries[] = $riskPct;
            $severeSeries[] = $severePct;
        }

        $summaryText = 'Belum ada cukup riwayat pengukuran untuk menghitung tren 6 bulan';
        if (count($validSeverePoints) >= 2) {
            $delta = round($validSeverePoints[0] - end($validSeverePoints), 1);
            if ($delta > 0) {
                $summaryText = 'Tren Positif: Penurunan kasus stunting/kritis ' . number_format($delta, 1) . '% dalam 6 bulan';
            } elseif ($delta < 0) {
                $summaryText = 'Perhatian: Kenaikan kasus stunting/kritis ' . number_format(abs($delta), 1) . '% dalam 6 bulan';
            } else {
                $summaryText = 'Kasus stunting/kritis stabil di angka ' . number_format((float) end($validSeverePoints), 1) . '% dalam 6 bulan';
            }
        } elseif (count($validSeverePoints) === 1) {
            $summaryText = 'Data pengukuran tercatat pada 1 bulan terakhir (' . number_format($validSeverePoints[0], 1) . '% kasus stunting/kritis)';
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Gizi Baik',
                    'color' => '#0f766e',
                    'data' => $normalSeries,
                ],
                [
                    'label' => 'Berisiko',
                    'color' => '#64748b',
                    'data' => $riskSeries,
                ],
                [
                    'label' => 'Stunting / Kritis',
                    'color' => '#9a3412',
                    'data' => $severeSeries,
                ],
            ],
            'summary_text' => $summaryText,
        ];
    }

    private function buildDistributionSummary(array $counts): array
    {
        $total = $counts['total'];
        $pct = fn (int $n): float => $total > 0 ? round(($n / $total) * 100, 1) : 0.0;

        $normalPct = $pct($counts['normal']);
        $riskPct = $pct($counts['berisiko']);
        $severePct = $pct($counts['kritis']);

        if ($total === 0) {
            $whoStatus = 'Belum Ada Data';
        } elseif ($severePct < 20.0) {
            $whoStatus = 'Kategori Aman';
        } else {
            $whoStatus = 'Perlu Intervensi';
        }

        return [
            'total' => $total,
            'who_target' => '< 20%',
            'who_status' => $whoStatus,
            'chart' => [
                'labels' => ['Gizi Baik / Normal', 'Berisiko / Pemantauan', 'Stunting / Gizi Buruk'],
                'values' => $total > 0 ? [$counts['normal'], $counts['berisiko'], $counts['kritis']] : [1, 0, 0],
                'colors' => $total > 0 ? ['#0d9488', '#64748b', '#ea580c'] : ['#e2e8f0', '#e2e8f0', '#e2e8f0'],
            ],
            'items' => [
                ['label' => 'Gizi Baik / Normal', 'count' => $counts['normal'], 'percent' => $normalPct, 'dot' => 'bg-teal-600', 'text' => 'text-slate-900'],
                ['label' => 'Berisiko / Pemantauan', 'count' => $counts['berisiko'], 'percent' => $riskPct, 'dot' => 'bg-slate-500', 'text' => 'text-slate-900'],
                ['label' => 'Stunting / Gizi Buruk', 'count' => $counts['kritis'], 'percent' => $severePct, 'dot' => 'bg-orange-600', 'text' => 'text-orange-600'],
            ],
        ];
    }

    private function buildFollowUpCases(Collection $latestMeasurements, int $limit): array
    {
        $atRisk = $latestMeasurements
            ->filter(fn (PengukuranKms $kms) => in_array($this->classifyBucket($kms->status_gizi), ['kritis', 'berisiko'], true))
            ->sortBy([
                fn (PengukuranKms $a, PengukuranKms $b) => ($this->classifyBucket($a->status_gizi) === 'kritis' ? 0 : 1)
                    <=> ($this->classifyBucket($b->status_gizi) === 'kritis' ? 0 : 1),
                fn (PengukuranKms $a, PengukuranKms $b) => $b->date?->timestamp <=> $a->date?->timestamp,
            ])
            ->take($limit)
            ->values();

        if ($atRisk->isEmpty()) {
            return [];
        }

        $balitaIds = $atRisk->pluck('balita_id')->filter()->all();
        $latestReferrals = SuratRujukan::query()
            ->whereIn('balita_id', $balitaIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->unique('balita_id')
            ->keyBy('balita_id');

        return $atRisk->map(function (PengukuranKms $kms) use ($latestReferrals): array {
            $balita = $kms->balita;
            $status = $kms->status_gizi;
            $bucket = $this->classifyBucket($status);
            $referral = $balita ? $latestReferrals->get($balita->id) : null;

            $usiaBulan = $balita?->birth_date
                ? (int) floor(max(0, $balita->birth_date->floatDiffInMonths(Carbon::now())))
                : $kms->usia_bulan;

            return [
                'balita_id' => $balita?->id,
                'kms_id' => $kms->id,
                'rujukan_id' => $referral?->id,
                'nama' => $balita?->name ?? 'Balita #' . $kms->balita_id,
                'nik' => $balita?->orangTua?->nik ?? '-',
                'usia' => $usiaBulan . ' Bulan',
                'status' => $status?->label() ?? 'Perlu Perhatian',
                'status_tone' => $bucket === 'kritis' ? 'danger' : 'warning',
                'posyandu' => $balita?->orangTua?->alamat ?? 'Wilayah Kerja Puskesmas',
                'tindak_lanjut' => $this->recommendFollowUp($status, $referral),
            ];
        })->all();
    }

    private function recommendFollowUp(?StatusGizi $status, ?SuratRujukan $referral): string
    {
        if ($referral) {
            return 'Surat Rujukan #' . $referral->nomor_surat . ' (' . ucfirst((string) $referral->status_follow_up) . ')';
        }

        return match ($status) {
            StatusGizi::GIZI_BURUK,
            StatusGizi::SANGAT_PENDEK,
            StatusGizi::BERAT_BADAN_SANGAT_KURANG => 'Rujuk segera ke Faskes lanjutan & intervensi PMT Pemulihan',

            StatusGizi::STUNTING,
            StatusGizi::GIZI_KURANG,
            StatusGizi::BERAT_BADAN_KURANG => 'Pemberian PMT Pemulihan, konseling gizi & evaluasi KMS',

            StatusGizi::OBESITAS,
            StatusGizi::GIZI_LEBIH,
            StatusGizi::RISIKO_GIZI_LEBIH => 'Konseling pola makan & pemantauan diet keluarga',

            default => 'Pemantauan rutin penimbangan bulan berikutnya',
        };
    }

    private function formatMonthYear(Carbon $date): string
    {
        return self::MONTH_NAMES_ID[$date->month] . ' ' . $date->year;
    }
}
