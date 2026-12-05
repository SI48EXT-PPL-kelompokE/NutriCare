<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePemberianVitaminRequest;
use App\Http\Requests\UpdatePemberianVitaminRequest;
use App\Http\Resources\BalitaResource;
use App\Models\Balita;
use App\Models\PemberianVitamin;
use App\Services\AturanPemberianVitaminService;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PemberianVitaminController extends Controller
{
    public function __construct(private readonly AturanPemberianVitaminService $aturanVitaminService)
    {
    }

    public function index(Request $request): View
    {
        $query = PemberianVitamin::with(['balita.orangTua', 'petugas'])
            ->orderByDesc('date')
            ->orderByDesc('id');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->whereHas('balita', function ($balitaQuery) use ($search): void {
                    $balitaQuery->where('name', 'like', "%{$search}%")
                        ->orWhereHas('orangTua', fn ($orangTuaQuery) => $orangTuaQuery
                            ->where('name', 'like', "%{$search}%"));
                })->orWhere('jenis_vit', 'like', "%{$search}%")
                    ->orWhere('dosis', 'like', "%{$search}%");
            });
        }

        if ($jenis = $request->input('jenis_vit')) {
            $query->where('jenis_vit', $jenis);
        }

        if ($tanggalDari = $request->input('tanggal_dari')) {
            $query->whereDate('date', '>=', $tanggalDari);
        }

        if ($tanggalSampai = $request->input('tanggal_sampai')) {
            $query->whereDate('date', '<=', $tanggalSampai);
        }

        if ($balitaId = $request->input('balita_id')) {
            $query->where('balita_id', $balitaId);
        }

        return view('vitamin.index', [
            'pemberianVitamin' => $query->paginate(10)->withQueryString(),
            'jenisVitamin' => collect(config('vitamin.jenis', []))->pluck('nama')->all(),
        ]);
    }

    public function create(Request $request): View
    {
        $balita = $this->daftarBalita();

        return view('vitamin.create', [
            'balita' => $balita,
            'balitaIdTerpilih' => $request->query('balita_id'),
            'tanggalDefault' => now()->format('Y-m-d'),
            'jenisVitamin' => config('vitamin.jenis', []),
            'vitamin' => null,
        ] + $this->dataAturanForm($balita));
    }

    public function store(StorePemberianVitaminRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $pemberian = PemberianVitamin::create([
                'balita_id' => $data['balita_id'],
                'user_id' => $request->user()->id,
                'jenis_vit' => $data['jenis_vit'],
                'dosis' => $data['dosis'],
                'date' => $data['date'],
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->duplikat($data);
        }

        return redirect()
            ->route('vitamin.show', $pemberian)
            ->with('success', 'Catatan vitamin berhasil disimpan.');
    }

    public function show(PemberianVitamin $vitamin): View
    {
        $vitamin->load(['balita.orangTua', 'petugas']);
        $balita = $vitamin->balita;
        $riwayat = $balita->pemberianVitamin()
            ->with('petugas')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        return view('vitamin.show', [
            'vitamin' => $vitamin,
            'usiaBulan' => BalitaResource::calculateUsiaBulan($balita->birth_date),
            'riwayat' => $riwayat,
        ]);
    }

    public function edit(PemberianVitamin $vitamin): View
    {
        $vitamin->load('petugas');
        $balita = $this->daftarBalita();

        return view('vitamin.edit', [
            'vitamin' => $vitamin,
            'balita' => $balita,
            'jenisVitamin' => config('vitamin.jenis', []),
        ] + $this->dataAturanForm($balita));
    }

    public function update(
        UpdatePemberianVitaminRequest $request,
        PemberianVitamin $vitamin
    ): RedirectResponse {
        $data = $request->validated();

        try {
            $vitamin->update([
                'balita_id' => $data['balita_id'],
                'jenis_vit' => $data['jenis_vit'],
                'dosis' => $data['dosis'],
                'date' => $data['date'],
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->duplikat($data);
        }

        return redirect()
            ->route('vitamin.show', $vitamin)
            ->with('success', 'Catatan vitamin berhasil disimpan.');
    }

    public function destroy(PemberianVitamin $vitamin): RedirectResponse
    {
        $vitamin->delete();

        return redirect()
            ->route('vitamin.index')
            ->with('success', 'Catatan vitamin berhasil dihapus.');
    }

    private function daftarBalita()
    {
        return Balita::with('orangTua')
            ->orderBy('name')
            ->get()
            ->map(function (Balita $balita): Balita {
                $balita->usia_bulan = BalitaResource::calculateUsiaBulan($balita->birth_date);

                return $balita;
            });
    }

    private function dataAturanForm(Collection $balita): array
    {
        return [
            'aturanVitamin' => config('vitamin.aturan', []),
            'ringkasanAturan' => collect(config('vitamin.jenis', []))
                ->mapWithKeys(fn (array $jenis): array => [
                    $jenis['nama'] => $this->aturanVitaminService->ringkasanAturan($jenis['nama']),
                ])
                ->all(),
            'tanggalLahirBalita' => $balita
                ->mapWithKeys(fn (Balita $anak): array => [
                    (string) $anak->id => $anak->birth_date->format('Y-m-d'),
                ])
                ->all(),
        ];
    }

    private function duplikat(array $data): RedirectResponse
    {
        $labelPeriode = CarbonImmutable::parse($data['date'])
            ->locale('id')
            ->isoFormat('MMMM YYYY');
        $pesan = "Balita ini sudah memiliki catatan {$data['jenis_vit']} pada {$labelPeriode}.";

        return back()
            ->withInput()
            ->withErrors(['jenis_vit' => $pesan]);
    }
}
