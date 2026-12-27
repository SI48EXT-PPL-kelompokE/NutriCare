<?php

namespace App\Services;

use App\Models\Balita;
use App\Models\DetailDistribusiStok;
use App\Models\DistribusiPmt;
use App\Models\PaketPmt;
use App\Models\StokGudang;
use App\Support\LikeEscaper;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PmtDistributionService
{
    public function __construct(
        protected PmtStockService $stockService
    ) {}

    /**
     * [KF-32] Cari balita berdasarkan kode QR kartu identitas balita.
     */
    public function lookupBalitaByQr(string $qrCode): ?Balita
    {
        $code = trim($qrCode);
        if ($code === '') {
            return null;
        }

        return Balita::with('orangTua')
            ->where('qr_code', $code)
            ->orWhere('qr_code', 'like', LikeEscaper::contains($code))
            ->first();
    }

    /**
     * Hitung usia balita dalam bulan bulat.
     */
    public function getBalitaAgeInMonths(Balita $balita, ?Carbon $referenceDate = null): int
    {
        $ref = $referenceDate ?? Carbon::today();
        $birthDate = Carbon::parse($balita->birth_date)->startOfDay();

        if ($birthDate->greaterThan($ref)) {
            return 0;
        }

        return (int) $birthDate->diffInMonths($ref);
    }

    /**
     * [KF-26 & KF-32] Periksa kesesuaian rentang usia balita terhadap sasaran paket PMT.
     */
    public function checkAgeCompatibility(Balita $balita, PaketPmt $paket): array
    {
        $ageMonths = $this->getBalitaAgeInMonths($balita);
        $compatible = $ageMonths >= (int) $paket->min_age_target
            && $ageMonths <= (int) $paket->max_age_target;

        $warning = null;
        if (! $compatible) {
            $warning = "Usia balita ({$ageMonths} bulan) berada di luar sasaran paket '{$paket->nama_paket_pmt}' ({$paket->min_age_target}–{$paket->max_age_target} bulan).";
        }

        return [
            'compatible' => $compatible,
            'age_months' => $ageMonths,
            'min_age_target' => (int) $paket->min_age_target,
            'max_age_target' => (int) $paket->max_age_target,
            'warning' => $warning,
        ];
    }

    /**
     * [KF-33] Hitung kebutuhan bahan per barang_id berdasarkan komposisi paket x jumlah paket.
     */
    public function calculateRequiredIngredients(PaketPmt $paket, float $jumlahPaket): array
    {
        if ($jumlahPaket <= 0) {
            throw new InvalidArgumentException('Jumlah paket distribusi harus lebih dari 0.');
        }

        $paket->loadMissing('komposisiPaketPmt.barang');

        $requirements = [];
        foreach ($paket->komposisiPaketPmt as $komposisi) {
            $barangId = (int) $komposisi->barang_id;
            $neededQty = round((float) $komposisi->jumlah * $jumlahPaket, 2);

            if (! isset($requirements[$barangId])) {
                $requirements[$barangId] = [
                    'barang_id' => $barangId,
                    'barang_nama' => $komposisi->barang?->nama ?? "Barang #{$barangId}",
                    'unit_type' => $komposisi->barang?->unit_type ?? $komposisi->unit_type,
                    'needed_qty' => 0.0,
                ];
            }

            $requirements[$barangId]['needed_qty'] = round(
                $requirements[$barangId]['needed_qty'] + $neededQty,
                2
            );
        }

        return array_values($requirements);
    }

    /**
     * [KF-33] Simulasi/validasi kecukupan stok aktif & rencana alokasi batch FEFO untuk suatu distribusi.
     */
    public function previewStockAllocation(PaketPmt $paket, float $jumlahPaket): array
    {
        $requirements = $this->calculateRequiredIngredients($paket, $jumlahPaket);
        $plan = [];
        $shortages = [];

        foreach ($requirements as $req) {
            $available = $this->stockService->getTotalSaldoBarang($req['barang_id'], true);

            if ($available < $req['needed_qty']) {
                $shortageQty = round($req['needed_qty'] - $available, 2);
                $shortages[] = [
                    'barang_id' => $req['barang_id'],
                    'barang_nama' => $req['barang_nama'],
                    'unit_type' => $req['unit_type'],
                    'needed_qty' => $req['needed_qty'],
                    'available_qty' => $available,
                    'shortage_qty' => $shortageQty,
                ];

                $plan[] = [
                    'barang_id' => $req['barang_id'],
                    'barang_nama' => $req['barang_nama'],
                    'unit_type' => $req['unit_type'],
                    'needed_qty' => $req['needed_qty'],
                    'available_qty' => $available,
                    'sufficient' => false,
                    'allocations' => [],
                ];

                continue;
            }

            $allocations = $this->stockService->allocateFefo($req['barang_id'], $req['needed_qty']);

            $plan[] = [
                'barang_id' => $req['barang_id'],
                'barang_nama' => $req['barang_nama'],
                'unit_type' => $req['unit_type'],
                'needed_qty' => $req['needed_qty'],
                'available_qty' => $available,
                'sufficient' => true,
                'allocations' => $allocations,
            ];
        }

        return [
            'sufficient' => empty($shortages),
            'shortages' => $shortages,
            'plan' => $plan,
        ];
    }

    /**
     * [KF-32 & KF-33] Simpan catatan distribusi PMT dan kurangi stok gudang otomatis secara atomik (FEFO).
     *
     * @throws InvalidArgumentException Jika stok salah satu bahan tidak mencukupi.
     */
    public function createDistribution(array $data, int $userId): DistribusiPmt
    {
        return DB::transaction(function () use ($data, $userId) {
            $paket = PaketPmt::with('komposisiPaketPmt.barang')->findOrFail($data['paket_id']);
            $jumlah = round((float) $data['jumlah'], 2);
            $status = $data['status'] ?? 'selesai';

            $distribusi = DistribusiPmt::create([
                'balita_id' => $data['balita_id'],
                'paket_id' => $paket->id,
                'user_id' => $userId,
                'jumlah' => $jumlah,
                'status' => $status,
                'handover_date' => $data['handover_date'],
                'signature_data' => $data['signature_data'] ?? null,
                'catatan' => $data['catatan'] ?? null,
            ]);

            if ($status !== 'dibatalkan') {
                $this->deductAndRecordBatchDetails($distribusi, $paket, $jumlah);
            }

            return $distribusi->load(['balita.orangTua', 'paket.komposisiPaketPmt.barang', 'petugas', 'detailDistribusiStok.stok.barang']);
        });
    }

    /**
     * [KF-32 & KF-33] Perbarui catatan distribusi dan sesuaikan kembali stok gudang secara atomik.
     *
     * @throws InvalidArgumentException Jika stok tidak mencukupi untuk pembaruan jumlah/paket.
     */
    public function updateDistribution(DistribusiPmt $distribusi, array $data): DistribusiPmt
    {
        return DB::transaction(function () use ($distribusi, $data) {
            // Kembalikan stok dari alokasi lama terlebih dahulu
            $this->restoreAllocatedStock($distribusi);

            $paket = PaketPmt::with('komposisiPaketPmt.barang')->findOrFail($data['paket_id']);
            $jumlah = round((float) $data['jumlah'], 2);
            $status = $data['status'] ?? $distribusi->status;

            $updatePayload = [
                'balita_id' => $data['balita_id'],
                'paket_id' => $paket->id,
                'jumlah' => $jumlah,
                'status' => $status,
                'handover_date' => $data['handover_date'],
                'catatan' => $data['catatan'] ?? $distribusi->catatan,
            ];

            if (array_key_exists('signature_data', $data) && $data['signature_data'] !== null && $data['signature_data'] !== '') {
                $updatePayload['signature_data'] = $data['signature_data'];
            }

            $distribusi->update($updatePayload);

            if ($status !== 'dibatalkan') {
                $this->deductAndRecordBatchDetails($distribusi, $paket, $jumlah);
            }

            return $distribusi->fresh(['balita.orangTua', 'paket.komposisiPaketPmt.barang', 'petugas', 'detailDistribusiStok.stok.barang']);
        });
    }

    /**
     * [KF-32 & KF-33] Hapus catatan distribusi dan kembalikan stok yang sempat terpotong.
     */
    public function deleteDistribution(DistribusiPmt $distribusi): void
    {
        DB::transaction(function () use ($distribusi) {
            $this->restoreAllocatedStock($distribusi);
            $distribusi->delete();
        });
    }

    /**
     * Validasi stok aktif & potong stok berdasarkan urutan FEFO, lalu catat di detail_distribusi_stok.
     */
    protected function deductAndRecordBatchDetails(DistribusiPmt $distribusi, PaketPmt $paket, float $jumlahPaket): void
    {
        $requirements = $this->calculateRequiredIngredients($paket, $jumlahPaket);
        $shortageMessages = [];
        $lockedAllocations = [];

        foreach ($requirements as $req) {
            $batches = StokGudang::where('barang_id', $req['barang_id'])
                ->where('stock_qty', '>', 0)
                ->whereDate('exp_date', '>=', Carbon::today())
                ->orderBy('exp_date', 'asc')
                ->orderBy('date_in', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            $available = round((float) $batches->sum('stock_qty'), 2);

            if ($available < $req['needed_qty']) {
                $shortageMessages[] = "{$req['barang_nama']} (butuh {$req['needed_qty']} {$req['unit_type']}, tersedia {$available} {$req['unit_type']})";
                continue;
            }

            $remaining = $req['needed_qty'];
            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $batchQty = (float) $batch->stock_qty;
                $taken = round(min($batchQty, $remaining), 2);

                $lockedAllocations[] = [
                    'batch' => $batch,
                    'taken' => $taken,
                ];

                $remaining = round($remaining - $taken, 2);
            }
        }

        if (! empty($shortageMessages)) {
            throw new InvalidArgumentException(
                'Distribusi ditolak karena stok gudang tidak mencukupi untuk bahan: ' . implode('; ', $shortageMessages) . '.'
            );
        }

        foreach ($lockedAllocations as $item) {
            /** @var StokGudang $batch */
            $batch = $item['batch'];
            $taken = $item['taken'];

            $batch->update([
                'stock_qty' => max(0, round((float) $batch->stock_qty - $taken, 2)),
            ]);

            DetailDistribusiStok::create([
                'distribusi_id' => $distribusi->id,
                'stok_id' => $batch->id,
                'jumlah_diambil' => $taken,
            ]);
        }
    }

    /**
     * Kembalikan kuantitas stok yang sebelumnya terpotong oleh catatan distribusi ini.
     */
    protected function restoreAllocatedStock(DistribusiPmt $distribusi): void
    {
        $details = DetailDistribusiStok::where('distribusi_id', $distribusi->id)->get();

        foreach ($details as $detail) {
            $stok = StokGudang::lockForUpdate()->find($detail->stok_id);
            if ($stok) {
                $stok->update([
                    'stock_qty' => round((float) $stok->stock_qty + (float) $detail->jumlah_diambil, 2),
                ]);
            }
            $detail->delete();
        }
    }

    /**
     * Ringkasan KPI untuk halaman Riwayat Distribusi PMT.
     */
    public function getSummaryStats(): array
    {
        $today = Carbon::today();
        $activeQuery = DistribusiPmt::where('status', '!=', 'dibatalkan');

        return [
            'total_transaksi' => (clone $activeQuery)->count(),
            'total_paket_tersalurkan' => round((float) (clone $activeQuery)->sum('jumlah'), 2),
            'balita_penerima_unik' => (clone $activeQuery)->distinct('balita_id')->count('balita_id'),
            'tersalurkan_bulan_ini' => round(
                (float) (clone $activeQuery)
                    ->whereYear('handover_date', $today->year)
                    ->whereMonth('handover_date', $today->month)
                    ->sum('jumlah'),
                2
            ),
        ];
    }

    /**
     * [KF-34] Format nomor resmi Berita Acara Serah Terima (BAST).
     */
    public function generateBastNumber(DistribusiPmt $distribusi): string
    {
        $date = $distribusi->handover_date ? Carbon::parse($distribusi->handover_date) : now();
        $seq = str_pad((string) $distribusi->id, 4, '0', STR_PAD_LEFT);

        return "BAST-PMT/{$date->format('Y')}/{$date->format('m')}/{$seq}";
    }
}
