<?php

namespace Tests\Unit;

use App\Http\Resources\BalitaResource;
use Carbon\Carbon;
use DateTimeImmutable;
use Tests\TestCase;

class BalitaUsiaCalculationTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Skenario 1 (KF-11): Input null atau kosong mengembalikan null / '-'.
     */
    public function test_null_or_empty_birth_date_returns_null_and_dash(): void
    {
        $this->assertNull(BalitaResource::calculateUsiaBulan(null));
        $this->assertNull(BalitaResource::calculateUsiaBulan(''));
        $this->assertSame('-', BalitaResource::formatUsia(null));
        $this->assertSame('-', BalitaResource::formatUsia(''));
    }

    /**
     * Skenario 2 (KF-11): Input string Y-m-d, Carbon, dan DateTimeImmutable memberikan hasil konsisten.
     */
    public function test_accepts_string_carbon_and_datetime_immutable_consistently(): void
    {
        $reference = Carbon::create(2026, 6, 15, 12, 0, 0, 'Asia/Jakarta');

        $fromString = BalitaResource::calculateUsiaBulan('2024-04-15', $reference);
        $fromCarbon = BalitaResource::calculateUsiaBulan(Carbon::create(2024, 4, 15, 0, 0, 0, 'Asia/Jakarta'), $reference);
        $fromImmutable = BalitaResource::calculateUsiaBulan(new DateTimeImmutable('2024-04-15'), $reference);

        $this->assertSame(26, $fromString);
        $this->assertSame(26, $fromCarbon);
        $this->assertSame(26, $fromImmutable);
        $this->assertSame('26 Bulan', BalitaResource::formatUsia('2024-04-15', $reference));
    }

    /**
     * Skenario 3 (KF-11): Tanggal lahir di masa depan tidak menghasilkan usia negatif.
     */
    public function test_future_birth_date_never_returns_negative_age(): void
    {
        $reference = Carbon::create(2026, 6, 15, 9, 0, 0, 'Asia/Jakarta');

        $this->assertSame(0, BalitaResource::calculateUsiaBulan('2026-06-16', $reference));
        $this->assertSame(0, BalitaResource::calculateUsiaBulan('2028-01-01', $reference));
        $this->assertSame('0 Bulan', BalitaResource::formatUsia('2026-12-31', $reference));
    }

    /**
     * Skenario 4 (KF-11): End-of-month clamping lintas bulan 28/29/30/31 hari.
     */
    public function test_end_of_month_clamping_across_short_and_long_months(): void
    {
        // Lahir 31 Januari 2024 (tahun kabisat)
        $this->assertSame(0, BalitaResource::calculateUsiaBulan('2024-01-31', Carbon::create(2024, 2, 28, 0, 0, 0, 'Asia/Jakarta')));
        $this->assertSame(1, BalitaResource::calculateUsiaBulan('2024-01-31', Carbon::create(2024, 2, 29, 0, 0, 0, 'Asia/Jakarta')));
        $this->assertSame(3, BalitaResource::calculateUsiaBulan('2024-01-31', Carbon::create(2024, 4, 30, 0, 0, 0, 'Asia/Jakarta')));
        $this->assertSame(13, BalitaResource::calculateUsiaBulan('2024-01-31', Carbon::create(2025, 2, 28, 0, 0, 0, 'Asia/Jakarta')));
    }

    /**
     * Skenario 5 (KF-11): Kasus tahun kabisat (29 Februari) lintas siklus 4 tahun.
     */
    public function test_leap_year_birth_date_across_non_leap_and_leap_years(): void
    {
        $this->assertSame(11, BalitaResource::calculateUsiaBulan('2024-02-29', Carbon::create(2025, 2, 27, 0, 0, 0, 'Asia/Jakarta')));
        $this->assertSame(12, BalitaResource::calculateUsiaBulan('2024-02-29', Carbon::create(2025, 2, 28, 0, 0, 0, 'Asia/Jakarta')));
        $this->assertSame(47, BalitaResource::calculateUsiaBulan('2024-02-29', Carbon::create(2028, 2, 28, 0, 0, 0, 'Asia/Jakarta')));
        $this->assertSame(48, BalitaResource::calculateUsiaBulan('2024-02-29', Carbon::create(2028, 2, 29, 0, 0, 0, 'Asia/Jakarta')));
    }

    /**
     * Skenario 6 (KF-11): Konsistensi timezone aplikasi Asia/Jakarta saat pergantian tengah malam.
     */
    public function test_uses_application_timezone_consistently_around_midnight(): void
    {
        config(['app.timezone' => 'Asia/Jakarta']);

        // 2026-05-19 18:00:00 UTC == 2026-05-20 01:00:00 WIB (sudah genap tanggal 20 di Jakarta)
        Carbon::setTestNow(Carbon::create(2026, 5, 19, 18, 0, 0, 'UTC'));

        $this->assertSame(12, BalitaResource::calculateUsiaBulan('2025-05-20'));
        $this->assertSame('12 Bulan', BalitaResource::formatUsia('2025-05-20'));
    }
}
