<?php

namespace App\Services;

use App\Http\Resources\BalitaResource;
use App\Models\Balita;
use App\Models\Imunisasi;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ImunisasiScheduleService
{
    public static function jadwal(): array
    {
        return collect(config('imunisasi.jadwal', []))
            ->filter(fn (array $item): bool => $item['kode'] !== 'je' || config('imunisasi.include_je', false))
            ->sortBy('urutan')
            ->values()
            ->all();
    }

    public static function jenisVaksin(): array
    {
        return array_column(self::jadwal(), 'label');
    }

    public static function jenisVaksinDikelompokkan(): array
    {
        return collect(self::jadwal())
            ->groupBy(fn (array $item): string => $item['usia_bulan'] === 0
                ? 'Saat lahir'
                : "{$item['usia_bulan']} bulan")
            ->map(fn (Collection $items): array => $items->pluck('label')->all())
            ->all();
    }

    public static function labelUntukKode(string $kode): ?string
    {
        foreach (self::jadwal() as $item) {
            if ($item['kode'] === $kode) {
                return $item['label'];
            }
        }

        return null;
    }

    public static function kodeUntukLabel(string $label): ?string
    {
        foreach (self::jadwal() as $item) {
            if ($item['label'] === $label) {
                return $item['kode'];
            }
        }

        $kode = config('imunisasi.alias_legacy')[$label] ?? null;

        return $kode !== null && self::labelUntukKode($kode) !== null ? $kode : null;
    }

    public static function tanggalMulai(
        CarbonInterface $tanggalLahir,
        int $usiaBulan,
        ?CarbonInterface $tanggalDosisSebelumnya = null
    ): CarbonImmutable {
        $tanggal = CarbonImmutable::parse($tanggalLahir->format('Y-m-d'), config('app.timezone'))
            ->startOfDay()
            ->addMonthsNoOverflow($usiaBulan);

        if ($tanggalDosisSebelumnya !== null) {
            $batasJarak = CarbonImmutable::parse($tanggalDosisSebelumnya->format('Y-m-d'), config('app.timezone'))
                ->startOfDay()
                ->addDays((int) config('imunisasi.jarak_min_hari', 28));
            $tanggal = $tanggal->max($batasJarak);
        }

        return $tanggal;
    }

    public static function tanggalTenggat(
        CarbonInterface $tanggalLahir,
        CarbonInterface $tanggalMulai,
        array $item
    ): CarbonImmutable {
        $tenggat = $item['tenggat'] ?? null;

        if (isset($tenggat['hari'])) {
            return CarbonImmutable::parse($tanggalLahir->format('Y-m-d'), config('app.timezone'))
                ->startOfDay()
                ->addDays((int) $tenggat['hari']);
        }

        if (isset($tenggat['bulan'])) {
            return CarbonImmutable::parse($tanggalLahir->format('Y-m-d'), config('app.timezone'))
                ->startOfDay()
                ->addMonthsNoOverflow((int) $tenggat['bulan']);
        }

        return CarbonImmutable::parse($tanggalMulai->format('Y-m-d'), config('app.timezone'))
            ->startOfDay()
            ->addDays((int) config('imunisasi.toleransi_hari', 30));
    }

    public function untukBalita(Balita $balita, ?CarbonInterface $today = null): array
    {
        $timezone = config('app.timezone');
        $hariIni = CarbonImmutable::parse(
            ($today ?? CarbonImmutable::now($timezone))->format('Y-m-d'),
            $timezone
        )->startOfDay();
        $catatan = Imunisasi::query()
            ->with('petugas')
            ->where('balita_id', $balita->getKey())
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $jadwal = self::jadwal();
        $labelKeKode = [];
        foreach ($jadwal as $item) {
            $labelKeKode[$item['label']] = $item['kode'];
        }

        $catatanPerKode = [];
        $diLuarJadwal = [];
        foreach ($catatan as $record) {
            $kode = $labelKeKode[$record->jenis_vaksin]
                ?? config('imunisasi.alias_legacy')[$record->jenis_vaksin]
                ?? null;

            if ($kode === null || self::labelUntukKode($kode) === null) {
                $diLuarJadwal[] = $this->formatCatatan($record);
                continue;
            }

            $catatanPerKode[$kode][] = $record;
        }

        $items = [];
        $peringatan = [];

        foreach ($jadwal as $aturan) {
            $kode = $aturan['kode'];
            $riwayat = $catatanPerKode[$kode] ?? [];
            $diberikan = $riwayat[0] ?? null;
            $dosisSebelumnya = null;
            $dosisKeSebelumnya = (int) $aturan['dosis_ke'] - 1;

            if ($dosisKeSebelumnya > 0) {
                $aturanSebelumnya = collect($jadwal)->first(
                    fn (array $item): bool => $item['antigen'] === $aturan['antigen']
                        && $item['dosis_ke'] === $dosisKeSebelumnya
                );
                $dosisSebelumnya = $aturanSebelumnya['kode'] ?? null;
            }

            $catatanDosisSebelumnya = $dosisSebelumnya !== null
                ? ($catatanPerKode[$dosisSebelumnya][0] ?? null)
                : null;
            $tanggalMulai = self::tanggalMulai(
                $balita->birth_date,
                (int) $aturan['usia_bulan'],
                $catatanDosisSebelumnya?->tanggal
            );
            $tanggalTenggat = self::tanggalTenggat($balita->birth_date, $tanggalMulai, $aturan);

            if ($diberikan !== null) {
                $status = 'selesai';
            } elseif ($hariIni->lt($tanggalMulai)) {
                $status = 'belum_waktunya';
            } elseif ($hariIni->lte($tanggalTenggat)) {
                $status = 'waktunya';
            } else {
                $status = 'lewat_batas';
            }

            $catatanItem = null;
            if ($catatanDosisSebelumnya === null && $dosisSebelumnya !== null) {
                $jadwalSebelumnya = $items[$dosisSebelumnya] ?? null;
                if ($jadwalSebelumnya && $hariIni->gte($jadwalSebelumnya['tanggal_mulai_obj'])) {
                    $catatanItem = 'Menunggu dosis sebelumnya';
                }
            }

            $item = [
                'kode' => $kode,
                'label' => $aturan['label'],
                'antigen' => $aturan['antigen'],
                'dosis_ke' => $aturan['dosis_ke'],
                'usia_bulan' => $aturan['usia_bulan'],
                'urutan' => $aturan['urutan'],
                'tanggal_mulai' => $tanggalMulai->format('Y-m-d'),
                'tanggal_tenggat' => $tanggalTenggat->format('Y-m-d'),
                'status' => $status,
                'diberikan' => $diberikan ? $this->formatCatatan($diberikan) : null,
                'catatan' => $catatanItem,
                'tanggal_mulai_obj' => $tanggalMulai,
            ];
            $items[$kode] = $item;

            if (count($riwayat) > 1) {
                $jumlahDuplikat = count($riwayat);
                $peringatan[] = [
                    'kode' => $kode,
                    'label' => $aturan['label'],
                    'jumlah' => $jumlahDuplikat,
                    'pesan' => "{$aturan['label']} tercatat ganda ({$jumlahDuplikat} catatan); tanggal paling awal digunakan.",
                ];
            }
        }

        $items = array_values($items);
        $ringkasan = [
            'selesai' => collect($items)->where('status', 'selesai')->count(),
            'waktunya' => collect($items)->where('status', 'waktunya')->count(),
            'belum_waktunya' => collect($items)->where('status', 'belum_waktunya')->count(),
            'belum_diberikan' => collect($items)->where('status', 'lewat_batas')->count(),
            'total' => count($items),
        ];
        $berikutnya = collect($items)
            ->whereIn('status', ['waktunya', 'lewat_batas', 'belum_waktunya'])
            ->sortBy(fn (array $item): string => sprintf(
                '%d|%s|%03d',
                match ($item['status']) {
                    'waktunya' => 0,
                    'lewat_batas' => 1,
                    default => 2,
                },
                $item['tanggal_mulai'],
                $item['urutan']
            ))
            ->first();

        if ($berikutnya !== null) {
            unset($berikutnya['tanggal_mulai_obj']);
        }

        foreach ($items as &$item) {
            unset($item['tanggal_mulai_obj']);
        }
        unset($item);

        return [
            'item' => $items,
            'ringkasan' => $ringkasan,
            'berikutnya' => $berikutnya,
            'di_luar_jadwal' => $diLuarJadwal,
            'peringatan' => $peringatan,
            'usia_bulan' => BalitaResource::calculateUsiaBulan($balita->birth_date, $hariIni),
        ];
    }

    private function formatCatatan(Imunisasi $record): array
    {
        return [
            'id' => $record->getKey(),
            'jenis_vaksin' => $record->jenis_vaksin,
            'tanggal' => $record->tanggal?->format('Y-m-d'),
            'petugas' => $record->petugas?->name,
            'no_batch' => $record->no_batch,
        ];
    }
}
