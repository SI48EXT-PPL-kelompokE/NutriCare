<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use App\Models\User;
use App\Services\KartuImunisasiPdfService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Throwable;

class KartuImunisasiController extends Controller
{
    public function show(
        Request $request,
        Balita $balita,
        KartuImunisasiPdfService $service
    ): Response|RedirectResponse {
        Gate::authorize('lihatJadwal', $balita);

        $pencetak = $request->user();
        if (! $pencetak instanceof User) {
            abort(401);
        }

        try {
            $pdf = $service->buat($balita, $pencetak);
            $isi = $pdf->output();
            $namaBerkas = $service->namaBerkas($balita, CarbonImmutable::now('Asia/Jakarta'));
        } catch (Throwable $exception) {
            Log::error('Kartu imunisasi PDF gagal dibuat.', [
                'balita_id' => $balita->getKey(),
                'exception_class' => $exception::class,
            ]);

            return redirect()
                ->route('balita.jadwal-imunisasi', $balita)
                ->with('warning', 'Kartu imunisasi gagal dibuat. Silakan coba lagi.');
        }

        $disposition = $request->boolean('unduh') ? 'attachment' : 'inline';

        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$namaBerkas}\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
