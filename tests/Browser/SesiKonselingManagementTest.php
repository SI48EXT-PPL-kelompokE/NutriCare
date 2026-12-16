<?php

namespace Tests\Browser;

use App\Models\OrangTua;
use App\Models\SesiKonseling;
use App\Notifications\StatusKonselingNotification;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class SesiKonselingManagementTest extends DuskTestCase
{
    /**
     * SCRUM-176 [KF-47]: Menguji navigasi ke halaman indeks sesi konseling gizi dan filter pencarian.
     */
    public function test_user_can_view_konseling_index_and_use_search_and_filter(): void
    {
        $user = $this->activeUserForRole('Nakes / Bidan');
        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)->visit('/konseling')
                ->assertSee('Sesi Konseling Gizi Balita')
                ->assertPresent('#searchKonselingInput')
                ->assertPresent('#filterStatus')
                ->assertPresent('#filterTopik')
                ->type('#searchKonselingInput', 'MPASI')
                ->select('#filterStatus', 'diajukan')
                ->press('#btnFilterKonseling')
                ->waitUntil('window.location.search.includes("q=MPASI") && window.location.search.includes("status=diajukan")', 5)
                ->assertQueryStringHas('q', 'MPASI')
                ->assertQueryStringHas('status', 'diajukan');
        });
    }

    /**
     * SCRUM-176 [KF-47]: Menguji halaman formulir pengajuan konseling gizi dan elemen dropdown.
     */
    public function test_parent_can_open_create_counseling_form_and_interact(): void
    {
        $user = $this->activeUserForRole('Warga / Orang Tua');
        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)->visit('/konseling/create')
                ->assertSee('Formulir Pengajuan Konseling')
                ->assertPresent('#orang_tua_id')
                ->assertPresent('#topik')
                ->assertPresent('#jadwal_harapan')
                ->assertPresent('#keluhan')
                ->assertPresent('#btnSubmitKonseling');
        });
    }

    /**
     * SCRUM-179 [KF-48]: Menguji halaman detail sesi konseling dan antarmuka pengecekan bentrok nakes.
     */
    public function test_nakes_can_view_detail_and_check_availability_interface(): void
    {
        $orangTua = OrangTua::first() ?? OrangTua::create([
            'nik' => '3201017707770001',
            'name' => 'Ibu Dusk Test',
            'alamat' => 'Jl. Pengujian No. 5',
            'kontak' => '081234567800',
            'pregnancy_status' => 'tidak_hamil',
        ]);

        $sesi = SesiKonseling::create([
            'orang_tua_id' => $orangTua->id,
            'topik' => 'Stimulasi Tumbuh Kembang',
            'status' => 'diajukan',
            'user_id' => null,
            'jadwal' => null,
        ]);

        $nakes = $this->activeUserForRole('Nakes / Bidan');
        $this->browse(function (Browser $browser) use ($sesi, $nakes) {
            $browser->loginAs($nakes)->visit('/konseling/'.$sesi->id)
                ->assertSee('Detail Sesi #'.$sesi->id)
                ->assertSee('Stimulasi Tumbuh Kembang')
                ->assertSee('ALUR PERKEMBANGAN SESI & NOTIFIKASI')
                ->assertPresent('#user_id')
                ->assertPresent('#jadwal')
                ->assertPresent('#availabilityNotice')
                ->assertPresent('#btnJadwalkanKonseling');
        });
    }

    /**
     * SCRUM-182 [KF-49]: Menguji tampilan linimasa perkembangan status dan riwayat notifikasi pada UI peramban.
     */
    public function test_notification_and_status_progression_card_displayed(): void
    {
        $orangTua = OrangTua::first() ?? OrangTua::create([
            'nik' => '3201017707770002',
            'name' => 'Ibu Notifikasi Dusk',
            'alamat' => 'Jl. Pengujian No. 6',
            'kontak' => '081234567801',
            'pregnancy_status' => 'tidak_hamil',
        ]);

        $nakes = $this->activeUserForRole('Nakes / Bidan');

        $sesiSelesai = SesiKonseling::create([
            'orang_tua_id' => $orangTua->id,
            'user_id' => $nakes->id,
            'topik' => 'Konseling Gizi Balita Stunting',
            'status' => 'selesai',
            'jadwal' => now()->subDay(),
            'hasil' => 'Pola makan balita dievaluasi dan diberikan rekomendasi suplemen zat besi serta telur per hari.',
        ]);

        $this->browse(function (Browser $browser) use ($sesiSelesai, $nakes) {
            $browser->loginAs($nakes)->visit('/konseling/'.$sesiSelesai->id)
                ->assertSee('Status: Selesai')
                ->assertSee('Riwayat & Status Notifikasi (KF-49)')
                ->assertSee('Catatan & Hasil Konseling Klinis')
                ->assertSee('Tercatat Permanen');
        });
    }

    /**
     * Memastikan akun Warga / Orang Tua dapat membuka daftar sesi konseling miliknya dan melihat lonceng notifikasi di header.
     */
    public function test_resident_can_view_own_counseling_list_and_notification_bell(): void
    {
        $user = $this->activeUserForRole('Warga / Orang Tua');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/edukasi/artikel')
                ->assertSee('Konseling Gizi')
                ->clickLink('Konseling Gizi')
                ->assertPathIs('/konseling')
                ->assertSee('Sesi Konseling Gizi Balita')
                ->assertPresent('#btnHeaderNotifications')
                ->click('#btnHeaderNotifications')
                ->waitFor('#headerNotifDropdown', 5)
                ->assertVisible('#headerNotifDropdown');
        });
    }

    /**
     * KF-49: Menguji alur klik notifikasi pada lonceng header hingga tertandai terbaca dan diarahkan ke detail sesi.
     */
    public function test_resident_can_click_header_notification_and_mark_as_read(): void
    {
        $user = $this->activeUserForRole('Warga / Orang Tua');
        $nakes = $this->activeUserForRole('Nakes / Bidan');
        $orangTua = $user->orangTua;

        $this->assertNotNull($orangTua);

        $sesi = SesiKonseling::create([
            'orang_tua_id' => $orangTua->id,
            'user_id' => $nakes->id,
            'topik' => 'Uji Notifikasi Dusk Konseling',
            'status' => 'dijadwalkan',
            'jadwal' => now()->addDays(2)->setHour(10)->setMinute(0)->setSecond(0),
        ]);

        $user->notify(new StatusKonselingNotification(
            $sesi->fresh(['orangTua.user', 'orangTua.balita', 'nakes']),
            'dijadwalkan'
        ));

        $notif = $user->unreadNotifications()->latest()->first();
        $this->assertNotNull($notif);
        $notifId = $notif->id;
        $hasOtherUnread = $user->unreadNotifications()->where('id', '!=', $notifId)->exists();

        try {
            $this->browse(function (Browser $browser) use ($user, $sesi, $notifId, $hasOtherUnread) {
                $browser->loginAs($user)
                    ->visit('/konseling')
                    ->assertPresent('#headerNotifBadge')
                    ->click('#btnHeaderNotifications')
                    ->waitFor('#headerNotifDropdown', 5)
                    ->assertVisible('#headerNotifDropdown')
                    ->assertSeeIn('#headerNotifDropdown', 'Uji Notifikasi Dusk Konseling')
                    ->click("form[action*=\"/notifikasi/{$notifId}/baca\"] button[type=\"submit\"]")
                    ->waitForLocation("/konseling/{$sesi->id}", 5)
                    ->assertPathIs("/konseling/{$sesi->id}")
                    ->assertSee('Uji Notifikasi Dusk Konseling')
                    ->assertSee('Aktif Otomatis')
                    ->assertMissing('#btnRequestBrowserNotif');

                if (! $hasOtherUnread) {
                    $browser->assertMissing('#headerNotifBadge');
                }
            });

            $this->assertNotNull($user->notifications()->where('id', $notifId)->first()?->read_at);
        } finally {
            $user->notifications()->where('id', $notifId)->delete();
            $sesi->delete();
        }
    }
}
