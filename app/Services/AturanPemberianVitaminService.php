<?php

namespace App\Services;

use App\Http\Resources\BalitaResource;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class AturanPemberianVitaminService
{
    public function aturanUntuk(string $jenis): ?array
    {
        $aturan = config("vitamin.aturan.{$jenis}");

        return is_array($aturan) ? $aturan : null;
    }

    public function ringkasanAturan(string $jenis): ?string
    {
        $aturan = $this->aturanUntuk($jenis);
        if ($aturan === null) {
            return null;
        }

        $bulan = collect($aturan['bulan_pemberian'] ?? [])
            ->map(fn (int $angka): string => $this->namaBulan($angka))
            ->join(' dan ');

        $ringkasan = $jenis;
        if ($bulan !== '') {
            $ringkasan .= ": hanya {$bulan}";
        }
        if (isset($aturan['usia_min_bulan'], $aturan['usia_maks_bulan'])) {
            $ringkasan .= ($bulan === '' ? ': ' : ', ')
                .'balita usia '.$aturan['usia_min_bulan'].' sampai '.$aturan['usia_maks_bulan'].' bulan';
        }

        return $ringkasan;
    }

    /**
     * @return array<string, string>
     */
    public function periksa(
        string $jenis,
        CarbonInterface $tanggal,
        CarbonInterface $tanggalLahir,
        ?string $dosis
    ): array {
        $pelanggaran = $this->audit($jenis, $tanggal, $tanggalLahir, $dosis);
        $kesalahan = [];
        if (isset($pelanggaran['bulan'])) {
            $kesalahan['date'] = $pelanggaran['bulan'];
        } elseif (isset($pelanggaran['usia'])) {
            $kesalahan['date'] = $pelanggaran['usia'];
        }

        if (isset($pelanggaran['kapsul'])) {
            $kesalahan['dosis'] = $pelanggaran['kapsul'];
        }

        return $kesalahan;
    }

    /**
     * @return array<string, string>
     */
    public function audit(
        string $jenis,
        CarbonInterface $tanggal,
        CarbonInterface $tanggalLahir,
        ?string $dosis
    ): array {
        $aturan = $this->aturanUntuk($jenis);
        if ($aturan === null) {
            return [];
        }

        $pelanggaran = [];
        $usia = BalitaResource::calculateUsiaBulan($tanggalLahir, $tanggal);
        if ($usia === null) {
            return [];
        }

        $bulanDiizinkan = $aturan['bulan_pemberian'] ?? [];
        if ($bulanDiizinkan !== [] && ! in_array($tanggal->month, $bulanDiizinkan, true)) {
            $namaBulan = collect($bulanDiizinkan)
                ->map(fn (int $angka): string => $this->namaBulan($angka))
                ->join(' atau ');
            $labelProgram = isset($aturan['nama_program']) ? " ({$aturan['nama_program']})" : '';
            $tanggalLabel = CarbonImmutable::instance($tanggal)
                ->locale('id')
                ->isoFormat('MMMM YYYY');

            $pelanggaran['bulan'] = "{$jenis} hanya dapat dicatat pada bulan {$namaBulan}{$labelProgram}. Tanggal yang dipilih jatuh pada {$tanggalLabel}.";
        }

        if (
            isset($aturan['usia_min_bulan'], $aturan['usia_maks_bulan'])
            && ($usia < $aturan['usia_min_bulan'] || $usia > $aturan['usia_maks_bulan'])
        ) {
            $pelanggaran['usia'] = "{$jenis} diberikan pada balita usia {$aturan['usia_min_bulan']} sampai {$aturan['usia_maks_bulan']} bulan. Usia balita pada tanggal pemberian: {$usia} bulan.";
        }

        if ($dosis !== null) {
            $dosisNormal = $this->normalisasiDosis($dosis);
            foreach ($aturan['kapsul'] ?? [] as $nilaiDosis => $kapsul) {
                if ($dosisNormal !== $this->normalisasiDosis($nilaiDosis)) {
                    continue;
                }

                if ($usia < $kapsul['usia_min_bulan'] || $usia > $kapsul['usia_maks_bulan']) {
                    $pelanggaran['kapsul'] = "{$kapsul['label']} untuk {$kapsul['kelompok_usia']} usia {$kapsul['usia_min_bulan']} sampai {$kapsul['usia_maks_bulan']} bulan. Usia balita pada tanggal pemberian: {$usia} bulan.";
                }
                break;
            }
        }

        return $pelanggaran;
    }

    private function normalisasiDosis(string $dosis): string
    {
        $spasiDirapikan = preg_replace('/\s+/', ' ', trim($dosis)) ?? trim($dosis);

        return mb_strtolower($spasiDirapikan, 'UTF-8');
    }

    private function namaBulan(int $bulan): string
    {
        return CarbonImmutable::createFromDate(now()->year, $bulan, 1)
            ->locale('id')
            ->isoFormat('MMMM');
    }
}
