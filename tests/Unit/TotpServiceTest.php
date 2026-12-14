<?php

namespace Tests\Unit;

use App\Support\TotpService;
use PHPUnit\Framework\TestCase;

class TotpServiceTest extends TestCase
{
    /**
     * Secret contoh dari RFC 6238 (ASCII "12345678901234567890").
     */
    private const SECRET_RFC = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function test_kode_sesuai_vektor_uji_rfc_6238(): void
    {
        $vektor = [
            59 => '94287082',
            1111111109 => '07081804',
            1111111111 => '14050471',
            1234567890 => '89005924',
            2000000000 => '69279037',
            20000000000 => '65353130',
        ];

        foreach ($vektor as $waktu => $kodeDiharapkan) {
            $this->assertSame(
                $kodeDiharapkan,
                TotpService::kode(self::SECRET_RFC, $waktu, 8),
                "Kode untuk waktu {$waktu} tidak sesuai RFC 6238."
            );
        }
    }

    public function test_secret_yang_dibuat_bisa_dipakai_bolak_balik(): void
    {
        $secret = TotpService::buatSecret();

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);
        $this->assertTrue(TotpService::cocok($secret, TotpService::kode($secret)));
    }

    public function test_kode_salah_atau_tidak_lengkap_ditolak(): void
    {
        $secret = TotpService::buatSecret();

        $this->assertFalse(TotpService::cocok($secret, '000000'));
        $this->assertFalse(TotpService::cocok($secret, '12345'));
        $this->assertFalse(TotpService::cocok($secret, 'abcdef'));
    }

    public function test_kode_satu_langkah_sebelum_dan_sesudah_masih_diterima(): void
    {
        $secret = TotpService::buatSecret();
        $langkahSekarang = intdiv(time(), 30);

        $sebelum = TotpService::kode($secret, ($langkahSekarang - 1) * 30);
        $sesudah = TotpService::kode($secret, ($langkahSekarang + 1) * 30);
        $terlaluLama = TotpService::kode($secret, ($langkahSekarang - 3) * 30);

        $this->assertTrue(TotpService::cocok($secret, $sebelum));
        $this->assertTrue(TotpService::cocok($secret, $sesudah));
        $this->assertFalse(TotpService::cocok($secret, $terlaluLama));
    }

    public function test_alamat_otpauth_berisi_secret_dan_penerbit(): void
    {
        $alamat = TotpService::alamatOtpauth('ABCDEFGH23456789', 'owner@contoh.test', 'Warung Wontonmio');

        $this->assertStringStartsWith('otpauth://totp/', $alamat);
        $this->assertStringContainsString('secret=ABCDEFGH23456789', $alamat);
        $this->assertStringContainsString('issuer=Warung+Wontonmio', $alamat);
    }
}
