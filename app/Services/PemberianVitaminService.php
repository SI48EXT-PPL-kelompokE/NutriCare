<?php

namespace App\Services;

use App\Exceptions\DuplikatPemberianException;
use App\Models\PemberianVitamin;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;

class PemberianVitaminService
{
    public function cariDuplikat(
        int $balitaId,
        string $jenis,
        CarbonInterface|string $tanggal,
        ?int $ignoreId = null
    ): ?PemberianVitamin {
        $periode = PemberianVitamin::periodeDariTanggal($tanggal);
        $awalBulan = CarbonImmutable::parse($periode.'-01', config('app.timezone'));
        $rentangTanggal = [
            $awalBulan->startOfMonth()->toDateString(),
            $awalBulan->endOfMonth()->toDateString(),
        ];
        $query = PemberianVitamin::query()
            ->where('balita_id', $balitaId)
            ->where('jenis_vit', $jenis)
            ->where(function ($subQuery) use ($periode, $rentangTanggal): void {
                $subQuery->where('periode', $periode)
                    ->orWhereBetween('date', $rentangTanggal);
            })
            ->with('petugas:id,name');

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->first();
    }

    public function pesanDuplikat(PemberianVitamin $catatan): string
    {
        $tanggal = $this->tanggalLabel($catatan);
        $periode = PemberianVitamin::labelPeriode($catatan->date);
        $petugas = $catatan->petugas?->name ?? '-';

        return "Balita ini sudah memiliki catatan {$catatan->jenis_vit} pada {$periode} (tanggal {$tanggal}, dicatat oleh {$petugas}). Satu jenis hanya dapat dicatat satu kali dalam satu periode.";
    }

    public function infoDuplikat(PemberianVitamin $catatan): array
    {
        return [
            'id' => $catatan->getKey(),
            'jenis_vit' => $catatan->jenis_vit,
            'dosis' => $catatan->dosis,
            'tanggal' => $this->tanggalLabel($catatan),
            'periode' => PemberianVitamin::labelPeriode($catatan->date),
            'petugas' => $catatan->petugas?->name ?? '-',
        ];
    }

    public function simpan(array $data, int $userId, bool $duplikatSudahDiperiksa = false): PemberianVitamin
    {
        if (! $duplikatSudahDiperiksa) {
            $this->tolakJikaDuplikat(
                (int) $data['balita_id'],
                $data['jenis_vit'],
                $data['date']
            );
        }

        try {
            return PemberianVitamin::create([
                'balita_id' => $data['balita_id'],
                'user_id' => $userId,
                'jenis_vit' => $data['jenis_vit'],
                'dosis' => $data['dosis'],
                'date' => $data['date'],
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $this->lemparDuplikatDatabase(
                (int) $data['balita_id'],
                $data['jenis_vit'],
                $data['date'],
                null,
                $exception
            );
        }
    }

    public function perbarui(
        PemberianVitamin $pemberian,
        array $data,
        bool $duplikatSudahDiperiksa = false
    ): PemberianVitamin {
        if (! $duplikatSudahDiperiksa) {
            $this->tolakJikaDuplikat(
                (int) $data['balita_id'],
                $data['jenis_vit'],
                $data['date'],
                (int) $pemberian->getKey()
            );
        }

        try {
            $pemberian->update([
                'balita_id' => $data['balita_id'],
                'jenis_vit' => $data['jenis_vit'],
                'dosis' => $data['dosis'],
                'date' => $data['date'],
            ]);

            return $pemberian;
        } catch (UniqueConstraintViolationException $exception) {
            $this->lemparDuplikatDatabase(
                (int) $data['balita_id'],
                $data['jenis_vit'],
                $data['date'],
                (int) $pemberian->getKey(),
                $exception
            );
        }
    }

    public function lemparDuplikat(PemberianVitamin $catatan): never
    {
        throw new DuplikatPemberianException($catatan, $this->pesanDuplikat($catatan));
    }

    private function tolakJikaDuplikat(
        int $balitaId,
        string $jenis,
        CarbonInterface|string $tanggal,
        ?int $ignoreId = null
    ): void {
        $duplikat = $this->cariDuplikat($balitaId, $jenis, $tanggal, $ignoreId);
        if ($duplikat !== null) {
            $this->lemparDuplikat($duplikat);
        }
    }

    private function lemparDuplikatDatabase(
        int $balitaId,
        string $jenis,
        CarbonInterface|string $tanggal,
        ?int $ignoreId,
        UniqueConstraintViolationException $exception
    ): never {
        $duplikat = $this->cariDuplikat($balitaId, $jenis, $tanggal, $ignoreId);
        if ($duplikat === null) {
            throw $exception;
        }

        throw new DuplikatPemberianException(
            $duplikat,
            $this->pesanDuplikat($duplikat),
            $exception
        );
    }

    private function tanggalLabel(PemberianVitamin $catatan): string
    {
        return str_replace(
            'Agt',
            'Agu',
            $catatan->date->locale('id')->isoFormat('D MMM YYYY')
        );
    }
}
