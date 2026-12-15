<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(string $email = 'owner@contoh.test'): User
    {
        return User::create([
            'name' => 'Owner',
            'email' => $email,
            'password' => 'Rahasia123',
        ]);
    }

    public function test_pemilik_bisa_masuk_dan_keluar(): void
    {
        $pengguna = $this->pengguna();

        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123'])
            ->assertRedirect('/beranda');
        $this->assertAuthenticatedAs($pengguna);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        $pengguna = $this->pengguna();

        $this->post('/login', ['email' => $pengguna->email, 'password' => 'salah-sekali'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_percobaan_masuk_dibatasi_setelah_lima_kali_gagal(): void
    {
        $pengguna = $this->pengguna();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $pengguna->email, 'password' => 'salah']);
        }

        // Kata sandi benar pun ditolak selama batas waktu percobaan masih aktif.
        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_percobaan_masuk_kembali_dibuka_setelah_jeda(): void
    {
        $pengguna = $this->pengguna();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $pengguna->email, 'password' => 'salah']);
        }

        $this->travel(61)->seconds();

        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123'])
            ->assertRedirect('/beranda');

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_kata_sandi_disimpan_sebagai_hash(): void
    {
        $pengguna = $this->pengguna();

        $tersimpan = DB::table('users')->where('id', $pengguna->id)->value('password');

        $this->assertNotSame('Rahasia123', $tersimpan);
        $this->assertTrue(Hash::check('Rahasia123', $tersimpan));
        $this->assertStringStartsWith('$2y$', $tersimpan);
    }

    public function test_hash_lama_diperbarui_otomatis_saat_masuk(): void
    {
        $hashLama = Hash::make('Rahasia123', ['rounds' => 4]);
        $pengguna = $this->pengguna();

        DB::table('users')->where('id', $pengguna->id)->update(['password' => $hashLama]);

        config(['hashing.bcrypt.rounds' => 12]);
        app('hash')->forgetDrivers();

        $this->post('/login', ['email' => $pengguna->email, 'password' => 'Rahasia123'])
            ->assertRedirect('/beranda');

        $hashBaru = $pengguna->fresh()->password;

        $this->assertNotSame($hashLama, $hashBaru);
        $this->assertTrue(Hash::check('Rahasia123', $hashBaru));
    }

    public function test_kata_sandi_baru_wajib_kuat(): void
    {
        $this->pengguna();

        $this->post(route('password.update'), [
            'token' => 'token-palsu',
            'email' => 'owner@contoh.test',
            'password' => 'rahasiaku',
            'password_confirmation' => 'rahasiaku',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.update'), [
            'token' => 'token-palsu',
            'email' => 'owner@contoh.test',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertSessionDoesntHaveErrors('password');
    }
}
