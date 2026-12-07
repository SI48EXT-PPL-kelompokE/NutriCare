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

    public static function tanggalTarget(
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

        return CarbonImmutable::parse($tanggalMulai->format('Y-m-d'), config('app.timezone'))->startOfDay();
    }

    public static function tanggalTenggat(
        CarbonInterface $tanggalLahir,
        CarbonInterface $tanggalMulai,
        array $item
    ): CarbonImmutable {
        return self::tanggalTarget($tanggalLahir, $tanggalMulai, $item)
            ->addDays((int) config('imunisasi.toleransi_hari', 0));
    }

    public static function statusDosis(
        CarbonInterface $tanggalTarget,
        CarbonInterface $hariIni,
        int $toleransiHari,
        bool $tandaiTerlambat,
        ?CarbonInterface $tanggalDiberikan = null
    ): array {
        if ($tanggalDiberikan !== null) {
            return [
                'status' => 'sudah',
                'terlambat' => false,
                'hari_terlambat' => null,
                'label_terlambat' => null,
            ];
        }

        $timezone = config('app.timezone');
        $target = CarbonImmutable::parse($tanggalTarget->format('Y-m-d'), $timezone)->startOfDay();
        $hari = CarbonImmutable::parse($hariIni->format('Y-m-d'), $timezone)->startOfDay();

        if ($hari->lt($target)) {
            return [
                'status' => 'belum_waktunya',
                'terlambat' => false,
                'hari_terlambat' => null,
                'label_terlambat' => null,
            ];
        }

        $batasToleransi = $target->addDays($toleransiHari);
        if ($hari->lte($batasToleransi) || ! $tandaiTerlambat) {
            return [
                'status' => 'waktunya',
                'terlambat' => false,
                'hari_terlambat' => null,
                'label_terlambat' => null,
            ];
        }

        $hariTerlambat = (int) $batasToleransi->diffInDays($hari);

        return [
            'status' => 'terlambat',
            'terlambat' => true,
            'hari_terlambat' => $hariTerlambat,
            'label_terlambat' => self::labelTerlambat($hariTerlambat),
        ];
    }

    public static function labelTerlambat(int $hari): string
    {
        return $hari < 30
            ? "Terlambat {$hari} hari"
            : 'Terlambat '.(int) floor($hari / 30).' bulan';
    }

    public function susun(Balita $balita, ?CarbonInterface $tanggal = null): array
    {
        $timezone = config('app.timezone');
        $hariIni = CarbonImmutable::parse(
            ($tanggal ?? CarbonImmutable::now($timezone))->format('Y-m-d'),
            $timezone
        )->startOfDay();
        $catatan = Imunisasi::query()
            ->with('petugas')
            ->where('balita_id', $balita->getKey())
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        return $this->susunDenganCatatan($balita, $catatan, $hariIni);
    }

    public function susunDenganRiwayat(
        Balita $balita,
        Collection $catatan,
        ?CarbonInterface $tanggal = null
    ): array {
        $timezone = config('app.timezone');
        $hariIni = CarbonImmutable::parse(
            ($tanggal ?? CarbonImmutable::now($timezone))->format('Y-m-d'),
            $timezone
        )->startOfDay();

        return $this->susunDenganCatatan($balita, $catatan, $hariIni);
    }

    public function untukBalita(Balita $balita, ?CarbonInterface $today = null): array
    {
        return $this->susun($balita, $today);
    }

    public function jumlahTerlambat(Collection $balita, ?CarbonInterface $tanggal = null): array
    {
        $balita = $balita->filter(fn ($anak): bool => $anak instanceof Balita)->keyBy(
            fn (Balita $anak): int => (int) $anak->getKey()
        );
        $jumlahPerBalita = array_fill_keys($balita->keys()->all(), 0);

        if ($balita->isEmpty()) {
            return $jumlahPerBalita;
        }

        $timezone = config('app.timezone');
        $hariIni = CarbonImmutable::parse(
            ($tanggal ?? CarbonImmutable::now($timezone))->format('Y-m-d'),
            $timezone
        )->startOfDay();
        $catatanPerBalita = Imunisasi::query()
            ->whereIn('balita_id', $balita->keys())
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->groupBy('balita_id');

        foreach ($balita as $id => $anak) {
            $hasil = $this->susunDenganCatatan(
                $anak,
                $catatanPerBalita->get($id, collect()),
                $hariIni,
                false
            );
            $jumlahPerBalita[$id] = $hasil['ringkasan']['terlambat'];
        }

        return $jumlahPerBalita;
    }

    private function susunDenganCatatan(
        Balita $balita,
        Collection $catatan,
        CarbonInterface $hariIni,
        bool $muatPetugas = true
    ): array {
        $jadwal = self::jadwal();
        $labelKeKode = [];
        foreach ($jadwal as $item) {
            $labelKeKode[$item['label']] = $item['kode'];
        }

        $catatanPerKode = [];
        $diLuarJadwal = [];
        foreach ($catatan as $record) {
            $kode = $labelKeKode[$record->jenis_vaksin] ?? self::kodeUntukLabel($record->jenis_vaksin);

            if ($kode === null || self::labelUntukKode($kode) === null) {
                $diLuarJadwal[] = $this->formatCatatan($record, $muatPetugas);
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
            $tanggalTarget = self::tanggalTarget($balita->birth_date, $tanggalMulai, $aturan);
            $tanggalTenggat = self::tanggalTenggat($balita->birth_date, $tanggalMulai, $aturan);
            $hasilStatus = self::statusDosis(
                $tanggalTarget,
                $hariIni,
                (int) config('imunisasi.toleransi_hari', 0),
                (bool) ($aturan['tandai_terlambat'] ?? true),
                $diberikan?->tanggal
            );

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
                'tanggal_target' => $tanggalTarget->format('Y-m-d'),
                'tanggal_tenggat' => $tanggalTenggat->format('Y-m-d'),
                'status' => $hasilStatus['status'],
                'terlambat' => $hasilStatus['terlambat'],
                'hari_terlambat' => $hasilStatus['hari_terlambat'],
                'label_terlambat' => $hasilStatus['label_terlambat'],
                'diberikan' => $diberikan ? $this->formatCatatan($diberikan, $muatPetugas) : null,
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
        $jumlahSudah = collect($items)->where('status', 'sudah')->count();
        $jumlahSesuaiUsia = collect($items)->where('status', '!=', 'belum_waktunya')->count();
        $ringkasan = [
            'selesai' => $jumlahSudah,
            'waktunya' => collect($items)->where('status', 'waktunya')->count(),
            'belum_waktunya' => collect($items)->where('status', 'belum_waktunya')->count(),
            'belum_diberikan' => collect($items)->where('status', 'terlambat')->count(),
            'terlambat' => collect($items)->where('status', 'terlambat')->count(),
            'daftar_terlambat' => collect($items)
                ->where('status', 'terlambat')
                ->pluck('label')
                ->values()
                ->all(),
            'total' => count($items),
            'total_sesuai_usia' => $jumlahSesuaiUsia,
            'persen_kelengkapan' => $jumlahSesuaiUsia === 0
                ? 0
                : (int) round($jumlahSudah / $jumlahSesuaiUsia * 100),
        ];
        $berikutnya = collect($items)
            ->whereIn('status', ['waktunya', 'terlambat', 'belum_waktunya'])
            ->sortBy(fn (array $item): string => sprintf(
                '%d|%s|%03d',
                match ($item['status']) {
                    'waktunya' => 0,
                    'terlambat' => 1,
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

    private function formatCatatan(Imunisasi $record, bool $muatPetugas = true): array
    {
        return [
            'id' => $record->getKey(),
            'jenis_vaksin' => $record->jenis_vaksin,
            'tanggal' => $record->tanggal?->format('Y-m-d'),
            'petugas' => $muatPetugas ? $record->petugas?->name : null,
            'no_batch' => $record->no_batch,
        ];
    }
}
