<?php

namespace App\Models;

use App\Support\LikeEscaper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengaduan extends Model
{
    use HasFactory;

    protected $table = 'pengaduan';

    protected $fillable = [
        'user_id',
        'orang_tua_id',
        'kategori',
        'judul',
        'isi',
        'is_anonymous',
        'foto_bukti_path',
        'status',
        'catatan',
        'nomor_tiket',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($pengaduan) {
            if (empty($pengaduan->nomor_tiket)) {
                $pengaduan->nomor_tiket = static::generateNomorTiket();
            }
            if (empty($pengaduan->status)) {
                $pengaduan->status = 'baru';
            }
        });
    }

    public static function generateNomorTiket(): string
    {
        $last = static::latest('id')->first();
        $nextNumber = $last ? ($last->id + 1040) : 1001;
        $ticket = 'PGD-' . $nextNumber;
        while (static::where('nomor_tiket', $ticket)->exists()) {
            $nextNumber++;
            $ticket = 'PGD-' . $nextNumber;
        }
        return $ticket;
    }

    public function scopeSearch($query, ?string $keyword)
    {
        if (empty($keyword)) {
            return $query;
        }

        $keyword = LikeEscaper::escape($keyword);

        return $query->where(function ($q) use ($keyword) {
            $q->where('nomor_tiket', 'like', "%{$keyword}%")
              ->orWhere('judul', 'like', "%{$keyword}%")
              ->orWhere('isi', 'like', "%{$keyword}%")
              // Nama pengirim hanya dicari pada aduan non-anonim agar identitas tidak dapat ditebak (KF-52).
              ->orWhere(function ($named) use ($keyword) {
                  $named->where('is_anonymous', false)
                      ->whereHas('orangTua', function ($sub) use ($keyword) {
                          $sub->where('name', 'like', "%{$keyword}%");
                      });
              });
        });
    }

    public function scopeKategori($query, ?string $kategori)
    {
        if (empty($kategori)) {
            return $query;
        }
        return $query->where('kategori', $kategori);
    }

    public function scopeStatus($query, ?string $status)
    {
        if (empty($status)) {
            return $query;
        }
        return $query->where('status', strtolower($status));
    }

    /**
     * Membatasi visibilitas daftar pengaduan bagi role warga (hanya aduan milik sendiri, termasuk yang anonim).
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->role?->name_role === Role::RESIDENT) {
            return $query->whereNotNull('orang_tua_id')
                ->where('orang_tua_id', $user->orangTua?->id);
        }

        return $query;
    }

    public function adminPenanggap()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orangTua()
    {
        return $this->belongsTo(OrangTua::class, 'orang_tua_id');
    }
}
