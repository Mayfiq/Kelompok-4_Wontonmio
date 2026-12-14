<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(bool $duaFaktorAktif = false): User
    {
        $pengguna = User::create([
            'name' => 'Owner',
            'email' => 'owner@contoh.test',
            'password' => 'Rahasia123',
        ]);

        if ($duaFaktorAktif) {
            $pengguna->forceFill([
                'two_factor_secret' => TotpService::buatSecret(),
                'two_factor_recovery_codes' => ['KODEPEMULIHAN1', 'KODEPEMULIHAN2'],
                'two_factor_confirmed_at' => now(),
            ])->save();
        }

        return $pengguna->fresh();
    }

    public function test_akun_tanpa_dua_faktor_langsung_masuk_beranda(): void
    {
        $pengguna = $this->buatPengguna();

        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123'])
            ->assertRedirect('/beranda');

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_akun_dua_faktor_diminta_kode_dan_belum_login(): void
    {
        $pengguna = $this->buatPengguna(true);

        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123'])
            ->assertRedirect(route('dua-faktor.tantangan'));

        $this->assertGuest();
        $this->get(route('dua-faktor.tantangan'))->assertOk();
    }

    public function test_halaman_tantangan_tanpa_sesi_diarahkan_ke_login(): void
    {
        $this->get(route('dua-faktor.tantangan'))->assertRedirect(route('login'));
    }

    public function test_kode_salah_menolak_login(): void
    {
        $pengguna = $this->buatPengguna(true);

        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123']);

        $this->post(route('dua-faktor.verifikasi'), ['kode' => '000000'])
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    public function test_kode_benar_memberi_sesi_penuh(): void
    {
        $pengguna = $this->buatPengguna(true);

        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123']);

        $kode = TotpService::kode($pengguna->two_factor_secret);

        $this->post(route('dua-faktor.verifikasi'), ['kode' => $kode])
            ->assertRedirect('/beranda');

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_kode_pemulihan_hanya_bisa_dipakai_sekali(): void
    {
        $pengguna = $this->buatPengguna(true);

        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123']);
        $this->post(route('dua-faktor.verifikasi'), ['kode' => 'KODEPEMULIHAN1'])
            ->assertRedirect('/beranda');

        $this->assertAuthenticatedAs($pengguna);
        $this->assertSame(['KODEPEMULIHAN2'], $pengguna->fresh()->kodePemulihan());

        $this->post('/logout');
        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123']);

        $this->post(route('dua-faktor.verifikasi'), ['kode' => 'KODEPEMULIHAN1'])
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    public function test_percobaan_kode_dibatasi(): void
    {
        $pengguna = $this->buatPengguna(true);

        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('dua-faktor.verifikasi'), ['kode' => '000000']);
        }

        $kode = TotpService::kode($pengguna->two_factor_secret);

        $this->post(route('dua-faktor.verifikasi'), ['kode' => $kode])
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    public function test_aktivasi_dua_faktor_menyimpan_secret_dan_kode_pemulihan(): void
    {
        $pengguna = $this->buatPengguna();

        $this->actingAs($pengguna)
            ->post(route('keamanan.dua-faktor.mulai'))
            ->assertRedirect(route('keamanan'));

        $rahasia = session('dua_faktor.rahasia');

        $this->assertNotEmpty($rahasia);

        $this->post(route('keamanan.dua-faktor.konfirmasi'), [
            'kode' => TotpService::kode($rahasia),
        ])->assertRedirect(route('keamanan'));

        $pengguna = $pengguna->fresh();

        $this->assertTrue($pengguna->duaFaktorAktif());
        $this->assertSame($rahasia, $pengguna->two_factor_secret);
        $this->assertCount(8, $pengguna->kodePemulihan());
    }

    public function test_aktivasi_ditolak_jika_kode_tidak_cocok(): void
    {
        $pengguna = $this->buatPengguna();

        $this->actingAs($pengguna)->post(route('keamanan.dua-faktor.mulai'));
        $this->post(route('keamanan.dua-faktor.konfirmasi'), ['kode' => '000000'])
            ->assertSessionHasErrors('kode');

        $this->assertFalse($pengguna->fresh()->duaFaktorAktif());
    }

    public function test_menonaktifkan_dua_faktor_wajib_kata_sandi_benar(): void
    {
        $pengguna = $this->buatPengguna(true);

        $this->actingAs($pengguna)
            ->delete(route('keamanan.dua-faktor.nonaktifkan'), ['password' => 'salah'])
            ->assertSessionHasErrors('password');

        $this->assertTrue($pengguna->fresh()->duaFaktorAktif());

        $this->delete(route('keamanan.dua-faktor.nonaktifkan'), ['password' => 'Rahasia123'])
            ->assertRedirect(route('keamanan'));

        $this->assertFalse($pengguna->fresh()->duaFaktorAktif());
    }

    public function test_halaman_keamanan_butuh_login(): void
    {
        $this->get(route('keamanan'))->assertRedirect(route('login'));
    }

    public function test_halaman_keamanan_dan_kunci_aktivasi_tampil(): void
    {
        $pengguna = $this->buatPengguna();

        $this->actingAs($pengguna)->get(route('keamanan'))
            ->assertOk()
            ->assertSee('Autentikasi Dua Faktor');

        $this->post(route('keamanan.dua-faktor.mulai'));
        $rahasia = session('dua_faktor.rahasia');

        $this->get(route('keamanan'))
            ->assertOk()
            ->assertSee($rahasia)
            ->assertSee('Selesaikan Aktivasi');
    }
}
