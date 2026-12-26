<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PermissionMatrixController extends Controller
{
    private const MODULES = [
        'dashboard' => 'Dashboard',
        'balita' => 'Data Balita',
        'orang_tua' => 'Data Orang Tua',
        'kms' => 'KMS Digital',
        'imunisasi' => 'Imunisasi',
        'vitamin' => 'Vitamin & Suplemen',
        'paket_pmt' => 'Paket PMT',
        'stok_gudang' => 'Stok Gudang PMT',
        'distribusi_pmt' => 'Distribusi PMT',
        'jadwal' => 'Jadwal Posyandu',
        'presensi' => 'Presensi QR',
        'reservasi' => 'Reservasi Kunjungan',
        'rujukan' => 'Surat Rujukan',
        'artikel' => 'Artikel Edukasi',
        'konseling' => 'Konseling Gizi',
        'pengaduan' => 'Pengaduan Warga',
        'laporan' => 'Laporan & Ekspor',
    ];

    private const ACTIONS = [
        'can_view' => 'Lihat',
        'can_create' => 'Tambah',
        'can_edit' => 'Ubah',
        'can_delete' => 'Hapus',
    ];

    private const RESIDENT_ACTIONS = ['artikel' => 'can_view', 'konseling' => 'can_create', 'pengaduan' => 'can_create'];

    public function index(): View
    {
        return view('settings.permissions.index', [
            'roles' => Role::with('permissions')->orderBy('id')->get(),
            'modules' => self::MODULES,
            'actions' => self::ACTIONS,
            'residentActions' => self::RESIDENT_ACTIONS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'changes' => ['sometimes', 'array'],
            'changes.*' => ['required', 'array:role_id,module,action,enabled'],
            'changes.*.role_id' => ['required', 'integer'],
            'changes.*.module' => ['required', Rule::in(array_keys(self::MODULES))],
            'changes.*.action' => ['required', Rule::in(array_keys(self::ACTIONS))],
            'changes.*.enabled' => ['required', 'boolean'],
        ], [
            'changes.array' => 'Format daftar perubahan hak akses tidak valid.',
            'changes.*.role_id.required' => 'Role pada perubahan hak akses wajib ditentukan.',
            'changes.*.role_id.integer' => 'ID role pada perubahan hak akses tidak valid.',
            'changes.*.module.required' => 'Modul hak akses wajib ditentukan.',
            'changes.*.module.in' => 'Modul hak akses yang dipilih tidak valid.',
            'changes.*.action.required' => 'Jenis aksi hak akses wajib ditentukan.',
            'changes.*.action.in' => 'Jenis aksi hak akses tidak valid.',
            'changes.*.enabled.required' => 'Status aktif hak akses wajib ditentukan.',
            'changes.*.enabled.boolean' => 'Status aktif hak akses harus bernilai ya atau tidak.',
        ]);

        DB::transaction(function () use ($data) {
            $changes = collect($data['changes'] ?? []);
            $roles = Role::whereKey($changes->pluck('role_id')->unique()->all())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($changes as $change) {
                $role = $roles->get($change['role_id']);
                abort_unless($role, 409, 'Role sudah berubah. Muat ulang matriks hak akses.');
                abort_if($role->name_role === Role::RESIDENT
                    && (self::RESIDENT_ACTIONS[$change['module']] ?? null) !== $change['action'], 403);

                Permission::upsert(
                    [[
                        'role_id' => $role->id,
                        'module_name' => $change['module'],
                        'name' => self::MODULES[$change['module']],
                        $change['action'] => (bool) $change['enabled'],
                    ]],
                    ['role_id', 'module_name'],
                    [$change['action']],
                );
            }
        });

        return to_route('settings.permissions.index')->with('success', 'Matriks hak akses disimpan.');
    }
}
