<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PemberianVitamin extends Model
{
    use HasFactory;

    protected $table = 'pemberian_vitamin';

    protected $fillable = [
        'balita_id',
        'user_id',
        'jenis_vit',
        'dosis',
        'date',
        'periode',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $pemberian): void {
            if ($pemberian->date !== null) {
                $pemberian->periode = self::periodeDariTanggal($pemberian->date);
            }

            if ($pemberian->dosis !== null) {
                $pemberian->dosis = trim($pemberian->dosis);
            }
        });
    }

    public static function periodeDariTanggal(CarbonInterface|string $tanggal): string
    {
        return CarbonImmutable::parse($tanggal, config('app.timezone'))->format('Y-m');
    }

    public static function labelPeriode(CarbonInterface|string $tanggal): string
    {
        return CarbonImmutable::parse($tanggal, config('app.timezone'))
            ->locale('id')
            ->isoFormat('MMM YYYY');
    }

    public function balita()
    {
        return $this->belongsTo(Balita::class, 'balita_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
