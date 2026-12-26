<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDistribusiPmtRequest;
use App\Http\Requests\UpdateDistribusiPmtRequest;
use App\Models\Balita;
use App\Models\DistribusiPmt;
use App\Models\PaketPmt;
use App\Services\PmtDistributionService;
use App\Support\LikeEscaper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;

class DistribusiPmtController extends Controller
{
    public function __construct(
        protected PmtDistributionService $distributionService
    ) {}

    /**
     * [KF-32] Tampilkan daftar riwayat distribusi PMT beserta filter dan ringkasan KPI.
     */
    public function index(Request $request): View
    {
        $query = DistribusiPmt::with([
            'balita.orangTua',
            'paket',
            'petugas',
            'detailDistribusiStok.stok.barang',
        ]);

        if ($search = trim((string) $request->input('search'))) {
            $search = LikeEscaper::escape($search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('balita', function ($bq) use ($search) {
                    $bq->where('name', 'like', "%{$search}%")
                        ->orWhere('qr_code', 'like', "%{$search}%")
                        ->orWhereHas('orangTua', function ($oq) use ($search) {
                            $oq->where('name', 'like', "%{$search}%")
                                ->orWhere('nik', 'like', "%{$search}%");
                        });
                })->orWhereHas('paket', function ($pq) use ($search) {
                    $pq->where('nama_paket_pmt', 'like', "%{$search}%");
                });
            });
        }

        if ($status = $request->input('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($paketId = $request->input('paket_id')) {
            if ($paketId !== 'all') {
                $query->where('paket_id', (int) $paketId);
            }
        }

        $distribusis = $query->orderByDesc('handover_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $balitas = Balita::with('orangTua')
            ->orderBy('name')
            ->get()
            ->map(function (Balita $balita) {
                $balita->age_months = $this->distributionService->getBalitaAgeInMonths($balita);

                return $balita;
            });

        $pakets = PaketPmt::with('komposisiPaketPmt.barang')
            ->where('status', true)
            ->orderBy('nama_paket_pmt')
            ->get();

        $allPakets = PaketPmt::orderBy('nama_paket_pmt')->get();
        $stats = $this->distributionService->getSummaryStats();

        return view('pmt.distribusi.index', [
            'distribusis' => $distribusis,
            'balitas' => $balitas,
            'pakets' => $pakets,
            'allPakets' => $allPakets,
            'stats' => $stats,
            'distributionService' => $this->distributionService,
        ]);
    }

    /**
     * [KF-32 & KF-33] Simpan distribusi PMT baru dengan pengurangan stok otomatis berbasis FEFO.
     */
    public function store(StoreDistribusiPmtRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $distribusi = $this->distributionService->createDistribution(
                $validated,
                (int) $request->user()->id
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('pmt.distribusi.index')
                ->withInput()
                ->withErrors(['jumlah' => $e->getMessage()])
                ->with('warning', $e->getMessage());
        }

        $ageCheck = $this->distributionService->checkAgeCompatibility(
            $distribusi->balita,
            $distribusi->paket
        );

        $batchCount = $distribusi->detailDistribusiStok->count();
        $redirect = redirect()
            ->route('pmt.distribusi.index')
            ->with(
                'success',
                "Distribusi {$distribusi->jumlah} {$distribusi->paket->unit_type} '{$distribusi->paket->nama_paket_pmt}' untuk {$distribusi->balita->name} berhasil dicatat. Stok gudang otomatis terpotong dari {$batchCount} batch FEFO."
            );

        if (! $ageCheck['compatible'] && $ageCheck['warning']) {
            $redirect->with('warning', "Catatan Kesesuaian Usia (KF-26): {$ageCheck['warning']}");
        }

        return $redirect;
    }

    /**
     * [KF-32 & KF-34] Tampilkan detail distribusi PMT, rincian batch FEFO, dan pratinjau BAST.
     */
    public function show(DistribusiPmt $distribusi): View
    {
        $distribusi->load([
            'balita.orangTua',
            'paket.komposisiPaketPmt.barang',
            'petugas.role',
            'detailDistribusiStok.stok.barang',
        ]);

        $ageCheck = $this->distributionService->checkAgeCompatibility(
            $distribusi->balita,
            $distribusi->paket
        );
        $bastNumber = $this->distributionService->generateBastNumber($distribusi);

        return view('pmt.distribusi.show', compact('distribusi', 'ageCheck', 'bastNumber'));
    }

    /**
     * [KF-32 & KF-33] Perbarui data distribusi dan sesuaikan stok gudang otomatis.
     */
    public function update(UpdateDistribusiPmtRequest $request, DistribusiPmt $distribusi): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $updated = $this->distributionService->updateDistribution($distribusi, $validated);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('pmt.distribusi.index')
                ->withInput()
                ->withErrors(['jumlah' => $e->getMessage()])
                ->with('warning', $e->getMessage());
        }

        return redirect()
            ->route('pmt.distribusi.index')
            ->with(
                'success',
                "Catatan distribusi PMT untuk {$updated->balita->name} berhasil diperbarui dan saldo stok gudang disesuaikan otomatis."
            );
    }

    /**
     * [KF-32 & KF-33] Hapus catatan distribusi PMT dan kembalikan stok ke gudang.
     */
    public function destroy(DistribusiPmt $distribusi): RedirectResponse
    {
        $balitaNama = $distribusi->balita?->name ?? 'Balita';
        $paketNama = $distribusi->paket?->nama_paket_pmt ?? 'Paket PMT';

        $this->distributionService->deleteDistribution($distribusi);

        return redirect()
            ->route('pmt.distribusi.index')
            ->with(
                'success',
                "Catatan distribusi '{$paketNama}' untuk {$balitaNama} berhasil dihapus dan stok gudang dikembalikan otomatis."
            );
    }

    /**
     * [KF-32] Endpoint JSON lookup balita dari hasil pemindaian QR Code kartu identitas balita.
     */
    public function scanBalita(Request $request): JsonResponse
    {
        $code = trim((string) $request->input('code'));

        if ($code === '') {
            return response()->json([
                'found' => false,
                'message' => 'Kode QR balita tidak boleh kosong.',
            ], 422);
        }

        $balita = $this->distributionService->lookupBalitaByQr($code);

        if (! $balita) {
            return response()->json([
                'found' => false,
                'message' => "QR Code '{$code}' tidak valid atau data balita tidak ditemukan.",
            ], 404);
        }

        $ageMonths = $this->distributionService->getBalitaAgeInMonths($balita);
        $recommendedPakets = PaketPmt::where('status', true)
            ->where('min_age_target', '<=', $ageMonths)
            ->where('max_age_target', '>=', $ageMonths)
            ->orderBy('nama_paket_pmt')
            ->get(['id', 'nama_paket_pmt', 'min_age_target', 'max_age_target', 'unit_type']);

        return response()->json([
            'found' => true,
            'balita' => [
                'id' => $balita->id,
                'name' => $balita->name,
                'qr_code' => $balita->qr_code,
                'birth_date' => $balita->birth_date?->format('Y-m-d'),
                'jenis_kelamin' => $balita->jenis_kelamin,
                'age_months' => $ageMonths,
                'orang_tua_nama' => $balita->orangTua?->name ?? '-',
                'orang_tua_nik' => $balita->orangTua?->nik ?? '-',
                'orang_tua_alamat' => $balita->orangTua?->alamat ?? '-',
            ],
            'recommended_pakets' => $recommendedPakets,
        ]);
    }

    /**
     * [KF-33] Endpoint JSON pratinjau kecukupan stok & alokasi FEFO sebelum distribusi disimpan.
     */
    public function previewStock(Request $request): JsonResponse
    {
        $paketId = (int) $request->input('paket_id');
        $jumlah = (float) $request->input('jumlah');
        $balitaId = (int) $request->input('balita_id');

        if ($paketId <= 0 || $jumlah <= 0) {
            return response()->json([
                'valid' => false,
                'message' => 'Pilih paket PMT dan masukkan jumlah lebih dari 0.',
                'plan' => [],
                'shortages' => [],
            ]);
        }

        $paket = PaketPmt::with('komposisiPaketPmt.barang')->find($paketId);
        if (! $paket) {
            return response()->json([
                'valid' => false,
                'message' => 'Paket PMT tidak ditemukan.',
                'plan' => [],
                'shortages' => [],
            ], 404);
        }

        $preview = $this->distributionService->previewStockAllocation($paket, $jumlah);
        $ageCheck = null;

        if ($balitaId > 0) {
            $balita = Balita::find($balitaId);
            if ($balita) {
                $ageCheck = $this->distributionService->checkAgeCompatibility($balita, $paket);
            }
        }

        return response()->json([
            'valid' => $preview['sufficient'],
            'sufficient' => $preview['sufficient'],
            'shortages' => $preview['shortages'],
            'plan' => $preview['plan'],
            'age_check' => $ageCheck,
            'message' => $preview['sufficient']
                ? 'Stok aktif mencukupi untuk seluruh komposisi paket (FEFO siap dipotong).'
                : 'Stok gudang tidak mencukupi untuk salah satu atau lebih bahan penyusun paket.',
        ], $preview['sufficient'] ? 200 : 422);
    }

    /**
     * [KF-34] Simpan atau perbarui tanda tangan digital (Canvas) pada catatan distribusi.
     */
    public function saveSignature(Request $request, DistribusiPmt $distribusi): RedirectResponse
    {
        $validated = $request->validate([
            'signature_data' => ['required', 'string', 'regex:/^data:image\/(png|jpeg|jpg);base64,[A-Za-z0-9+\/=]+$/'],
        ], [
            'signature_data.required' => 'Tanda tangan digital pada canvas wajib diisi sebelum menyimpan.',
            'signature_data.regex' => 'Format gambar tanda tangan digital tidak valid.',
        ]);

        $distribusi->update([
            'signature_data' => $validated['signature_data'],
        ]);

        return redirect()
            ->route('pmt.distribusi.show', $distribusi)
            ->with('success', 'Tanda tangan digital penerima berhasil disimpan dan siap dicetak pada BAST PDF.');
    }

    /**
     * [KF-34] Generate Berita Acara Serah Terima (BAST) PMT dalam format PDF.
     */
    public function bastPdf(Request $request, DistribusiPmt $distribusi): Response
    {
        $distribusi->load([
            'balita.orangTua',
            'paket.komposisiPaketPmt.barang',
            'petugas.role',
            'detailDistribusiStok.stok.barang',
        ]);

        $bastNumber = $this->distributionService->generateBastNumber($distribusi);
        $ageMonths = $this->distributionService->getBalitaAgeInMonths($distribusi->balita);

        $pdf = Pdf::loadView('pmt.distribusi.bast-pdf', [
            'distribusi' => $distribusi,
            'bastNumber' => $bastNumber,
            'ageMonths' => $ageMonths,
        ])->setPaper('a4', 'portrait');

        $filename = 'BAST-PMT-' . str_pad((string) $distribusi->id, 4, '0', STR_PAD_LEFT) . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
