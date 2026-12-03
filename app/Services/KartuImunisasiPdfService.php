<?php

namespace App\Services;

use App\Http\Resources\BalitaResource;
use App\Models\Balita;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Throwable;

class KartuImunisasiPdfService
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly ImunisasiScheduleService $jadwalImunisasi
    ) {}

    public function data(
        Balita $balita,
        User $pencetak,
        ?CarbonInterface $waktu = null
    ): array {
        $balita->loadMissing('orangTua');
        $waktuCetak = $waktu === null
            ? CarbonImmutable::now(self::TIMEZONE)
            : CarbonImmutable::instance($waktu)->setTimezone(self::TIMEZONE);
        $tanggalAcuan = CarbonImmutable::parse($waktuCetak->format('Y-m-d'), self::TIMEZONE);
        $riwayatModel = $balita->imunisasi()
            ->with('petugas')
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();
        $jadwal = $this->jadwalImunisasi->susunDenganRiwayat($balita, $riwayatModel, $tanggalAcuan);
        $usiaBulan = BalitaResource::calculateUsiaBulan($balita->birth_date, $tanggalAcuan) ?? 0;

        $riwayat = $riwayatModel->map(function ($catatan): array {
            $kode = ImunisasiScheduleService::kodeUntukLabel($catatan->jenis_vaksin);

            return [
                'tanggal' => $catatan->tanggal->format('Y-m-d'),
                'tanggal_label' => $catatan->tanggal->locale('id')->isoFormat('D MMM YYYY'),
                'vaksin' => $kode === null
                    ? $catatan->jenis_vaksin
                    : ImunisasiScheduleService::labelUntukKode($kode),
                'no_batch' => $catatan->no_batch ?: '-',
                'petugas' => $catatan->petugas?->name ?? '-',
            ];
        })->values();

        $kelompokJadwal = collect($jadwal['item'])
            ->groupBy('usia_bulan')
            ->map(function (Collection $items, int|string $usia): array {
                $tanggalTarget = CarbonImmutable::parse($items->first()['tanggal_target'])
                    ->locale('id')
                    ->isoFormat('D MMM YYYY');

                return [
                    'usia_bulan' => (int) $usia,
                    'tanggal_target' => $tanggalTarget,
                    'item' => $items->values()->all(),
                ];
            })
            ->values()
            ->all();

        $tanggalLahir = CarbonImmutable::parse($balita->birth_date->format('Y-m-d'), self::TIMEZONE);

        return [
            'identitas' => [
                'nama' => $balita->name,
                'jenis_kelamin' => $balita->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
                'tanggal_lahir' => $tanggalLahir->locale('id')->isoFormat('D MMM YYYY'),
                'usia_bulan' => $usiaBulan,
                'usia_label' => $this->formatUsia($usiaBulan),
                'nama_orang_tua' => $balita->orangTua?->name ?? '-',
                'kode_qr' => $balita->qr_code,
            ],
            'qr_data_uri' => $this->qrDataUri($balita),
            'riwayat' => $riwayat->all(),
            'riwayat_kosong' => $riwayatModel->isEmpty(),
            'kelompok_jadwal' => $kelompokJadwal,
            'ringkasan' => $jadwal['ringkasan'],
            'pencetak' => $pencetak->name,
            'waktu_cetak' => $waktuCetak->locale('id')->isoFormat('D MMM YYYY, HH:mm'),
        ];
    }

    public function html(array $data): string
    {
        return view('imunisasi.kartu-pdf', ['kartu' => $data])->render();
    }

    public function buat(Balita $balita, User $pencetak): DomPdfDocument
    {
        $data = $this->data($balita, $pencetak);
        $pdf = Pdf::loadView('imunisasi.kartu-pdf', ['kartu' => $data])
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('enable_remote', false)
            ->setOption('enable_php', false)
            ->setOption('enable_javascript', false)
            ->setOption('dpi', 96);

        $pdf->render();
        $font = $pdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $pdf->getCanvas()->page_text(
            40,
            815,
            "Dicetak {$data['waktu_cetak']} WIB - Petugas: {$data['pencetak']}",
            $font,
            7,
            [70, 85, 78]
        );
        $pdf->getCanvas()->page_text(
            475,
            815,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font,
            7,
            [70, 85, 78]
        );

        return $pdf;
    }

    public function namaBerkas(Balita $balita, ?CarbonInterface $tanggal = null): string
    {
        $slug = Str::substr(Str::slug((string) $balita->name), 0, 80);
        $slug = rtrim($slug, '-') ?: 'balita';
        $tanggalBerkas = $tanggal === null
            ? CarbonImmutable::now(self::TIMEZONE)
            : CarbonImmutable::instance($tanggal)->setTimezone(self::TIMEZONE);

        return sprintf('kartu-imunisasi-%s-%s.pdf', $slug, $tanggalBerkas->format('Ymd'));
    }

    private function formatUsia(int $usiaBulan): string
    {
        if ($usiaBulan < 12) {
            return "{$usiaBulan} bulan";
        }

        return sprintf(
            '%d bulan (%d th %d bln)',
            $usiaBulan,
            intdiv($usiaBulan, 12),
            $usiaBulan % 12
        );
    }

    private function qrDataUri(Balita $balita): ?string
    {
        $kode = trim((string) $balita->qr_code);
        if ($kode === '') {
            return null;
        }

        try {
            $svg = QrCode::format('svg')->size(120)->margin(0)->generate($kode);

            return 'data:image/svg+xml;base64,'.base64_encode((string) $svg);
        } catch (Throwable $exception) {
            Log::warning('QR kartu imunisasi tidak dapat dibuat.', [
                'balita_id' => $balita->getKey(),
                'exception_class' => $exception::class,
            ]);

            return null;
        }
    }
}
