<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Support\LikeEscaper;
use Illuminate\Http\Request;

class OrangTuaViewController extends Controller
{
    /**
     * Menampilkan halaman Data Orang Tua / Ibu Hamil (Web UI sesuai referensi).
     */
    public function index(Request $request)
    {
        $query = OrangTua::with(['user', 'balita']);

        // Pencarian Nama atau NIK
        if ($request->filled('search')) {
            $search = LikeEscaper::escape(trim($request->get('search')));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        // Filter Status (Semua Status, Hamil, Tidak Hamil / Kepala Keluarga)
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('pregnancy_status', $request->status);
        }

        // Filter Wilayah / Alamat Domisili (mendukung param 'wilayah' atau legacy 'posyandu')
        $wilayah = trim((string) ($request->get('wilayah') ?? $request->get('posyandu') ?? ''));
        if ($wilayah !== '' && $wilayah !== 'all') {
            $query->where('alamat', 'like', "%{$wilayah}%");
        }

        // Ekstrak daftar wilayah unik secara dinamis dari alamat terdaftar
        $wilayahOptions = OrangTua::query()
            ->whereNotNull('alamat')
            ->pluck('alamat')
            ->map(function (string $alamat): string {
                $segments = array_values(array_filter(
                    array_map('trim', explode(',', $alamat)),
                    static fn (string $part): bool => $part !== ''
                ));

                $candidate = $segments !== [] ? end($segments) : trim($alamat);
                $cleaned = trim((string) preg_replace('/\b\d{5}\b/', '', $candidate));

                return $cleaned !== '' ? $cleaned : trim($alamat);
            })
            ->filter(static fn (string $item): bool => $item !== '')
            ->unique()
            ->sort()
            ->values();

        // Perhitungan Statistik Metrik
        $totalIbuHamil = OrangTua::where('pregnancy_status', 'hamil')->count();
        $totalKepalaKeluarga = OrangTua::where('pregnancy_status', 'tidak_hamil')->count();
        $totalOrangTua = OrangTua::count();
        $totalBalita = Balita::count();

        // Paginasi
        $orangTuas = $query->latest()->paginate(7)->withQueryString();

        return view('kependudukan.orang-tua.index', [
            'orangTuas' => $orangTuas,
            'wilayahOptions' => $wilayahOptions,
            'totalIbuHamil' => $totalIbuHamil,
            'totalKepalaKeluarga' => $totalKepalaKeluarga,
            'totalOrangTua' => $totalOrangTua,
            'totalBalita' => $totalBalita,
        ]);
    }
}

