<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class TwoFactorController extends Controller
{
    private const KUNCI_SESI_PENGGUNA = 'dua_faktor.id_pengguna';

    private const KUNCI_SESI_RAHASIA = 'dua_faktor.rahasia';

    private const KUNCI_SESI_KODE_PEMULIHAN = 'dua_faktor.kode_pemulihan';

    private const BATAS_PERCOBAAN = 5;

    private const JEDA_PERCOBAAN_DETIK = 60;

    // ------------------------------------------------------------------
    // TANTANGAN SAAT LOGIN
    // ------------------------------------------------------------------

    public function formTantangan(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        if (! $request->session()->has(self::KUNCI_SESI_PENGGUNA)) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function verifikasiTantangan(Request $request)
    {
        $idPengguna = $request->session()->get(self::KUNCI_SESI_PENGGUNA);

        if (! $idPengguna) {
            return redirect()->route('login');
        }

        $kunciPercobaan = 'dua-faktor|' . $idPengguna . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($kunciPercobaan, self::BATAS_PERCOBAAN)) {
            $tunggu = RateLimiter::availableIn($kunciPercobaan);

            return back()->withErrors([
                'kode' => "Terlalu banyak percobaan kode. Silakan coba lagi dalam {$tunggu} detik.",
            ]);
        }

        $request->validate([
            'kode' => ['required', 'string', 'max:20'],
        ]);

        $pengguna = User::find($idPengguna);

        if (! $pengguna || ! $pengguna->duaFaktorAktif()) {
            $request->session()->forget(self::KUNCI_SESI_PENGGUNA);

            return redirect()->route('login');
        }

        if (! $this->kodeSah($pengguna, $request->kode)) {
            RateLimiter::hit($kunciPercobaan, self::JEDA_PERCOBAAN_DETIK);

            return back()->withErrors([
                'kode' => 'Kode dua faktor tidak sesuai atau sudah kedaluwarsa.',
            ]);
        }

        RateLimiter::clear($kunciPercobaan);
        $request->session()->forget(self::KUNCI_SESI_PENGGUNA);

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->intended('/beranda');
    }

    // ------------------------------------------------------------------
    // PENGATURAN DUA FAKTOR
    // ------------------------------------------------------------------

    public function pengaturan(Request $request)
    {
        $pengguna = $request->user();
        $rahasiaBaru = $request->session()->get(self::KUNCI_SESI_RAHASIA);

        return view('keamanan', [
            'pengguna' => $pengguna,
            'rahasiaBaru' => $rahasiaBaru,
            'alamatOtpauth' => $rahasiaBaru
                ? TotpService::alamatOtpauth($rahasiaBaru, $pengguna->email, config('warung.nama_usaha'))
                : null,
            'kodePemulihanBaru' => $request->session()->get(self::KUNCI_SESI_KODE_PEMULIHAN),
        ]);
    }

    public function mulaiAktivasi(Request $request)
    {
        if ($request->user()->duaFaktorAktif()) {
            return back()->withErrors([
                'dua_faktor' => 'Dua faktor sudah aktif pada akun ini.',
            ]);
        }

        $request->session()->put(self::KUNCI_SESI_RAHASIA, TotpService::buatSecret());

        return redirect()->route('keamanan');
    }

    public function konfirmasiAktivasi(Request $request)
    {
        $pengguna = $request->user();
        $rahasia = $request->session()->get(self::KUNCI_SESI_RAHASIA);

        if (! $rahasia) {
            return back()->withErrors([
                'kode' => 'Sesi aktivasi sudah berakhir. Silakan mulai lagi.',
            ]);
        }

        $request->validate([
            'kode' => ['required', 'string', 'max:20'],
        ]);

        if (! TotpService::cocok($rahasia, $request->kode)) {
            return back()->withErrors([
                'kode' => 'Kode tidak cocok. Pastikan aplikasi autentikator memakai waktu yang benar.',
            ]);
        }

        $kodePemulihan = [];

        for ($i = 0; $i < 8; $i++) {
            $kodePemulihan[] = strtoupper(Str::random(10));
        }

        $pengguna->forceFill([
            'two_factor_secret' => $rahasia,
            'two_factor_recovery_codes' => $kodePemulihan,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget(self::KUNCI_SESI_RAHASIA);
        $request->session()->put(self::KUNCI_SESI_KODE_PEMULIHAN, $kodePemulihan);

        return redirect()->route('keamanan')->with('sukses', 'Autentikasi dua faktor berhasil diaktifkan.');
    }

    public function nonaktifkan(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'Kata sandi yang dimasukkan tidak sesuai.',
        ]);

        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $request->session()->forget(self::KUNCI_SESI_KODE_PEMULIHAN);

        return redirect()->route('keamanan')->with('sukses', 'Autentikasi dua faktor dinonaktifkan.');
    }

    /**
     * Kode 6 digit diperiksa sebagai TOTP, sedangkan kode 8 karakter atau
     * lebih diperlakukan sebagai kode pemulihan.
     */
    private function kodeSah(User $pengguna, string $kode): bool
    {
        $kode = preg_replace('/\s+/', '', $kode);

        if (strlen($kode) === 6 && TotpService::cocok((string) $pengguna->two_factor_secret, $kode)) {
            return true;
        }

        if (strlen(preg_replace('/[^A-Za-z0-9]/', '', $kode)) >= 8) {
            return $pengguna->pakaiKodePemulihan($kode);
        }

        return false;
    }
}
