<?php

namespace App\Support;

/**
 * Implementasi TOTP (RFC 6238) tanpa dependency tambahan.
 *
 * Kode dihitung dari secret base32 dan waktu saat ini dalam langkah 30 detik,
 * sehingga aplikasi autentikator seperti Google Authenticator bisa dipakai.
 */
class TotpService
{
    private const ALFABET_BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PANJANG_LANGKAH = 30;

    /**
     * Buat secret acak 160 bit yang sudah berbentuk base32.
     */
    public static function buatSecret(int $panjangByte = 20): string
    {
        return self::base32Encode(random_bytes($panjangByte));
    }

    /**
     * Hitung kode untuk satu titik waktu tertentu (default: sekarang).
     */
    public static function kode(string $secret, ?int $waktu = null, int $digit = 6): string
    {
        $waktu ??= time();

        return self::kodePadaLangkah($secret, intdiv($waktu, self::PANJANG_LANGKAH), $digit);
    }

    /**
     * Cocokkan kode dari pengguna. Toleransi 1 langkah ke belakang dan ke depan
     * dipakai agar kode tetap diterima saat jam perangkat sedikit bergeser.
     */
    public static function cocok(string $secret, string $kode, int $toleransi = 1, int $digit = 6): bool
    {
        $kode = preg_replace('/\D/', '', $kode);

        if ($secret === '' || strlen($kode) !== $digit) {
            return false;
        }

        $langkahSekarang = intdiv(time(), self::PANJANG_LANGKAH);

        for ($geser = -$toleransi; $geser <= $toleransi; $geser++) {
            $kodeSah = self::kodePadaLangkah($secret, $langkahSekarang + $geser, $digit);

            if (hash_equals($kodeSah, $kode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Alamat otpauth:// yang bisa dimasukkan manual ke aplikasi autentikator.
     */
    public static function alamatOtpauth(string $secret, string $akun, string $penerbit): string
    {
        $label = rawurlencode($penerbit . ':' . $akun);
        $parameter = http_build_query([
            'secret' => $secret,
            'issuer' => $penerbit,
            'algorithm' => 'SHA1',
            'digits' => 6,
            'period' => self::PANJANG_LANGKAH,
        ]);

        return "otpauth://totp/{$label}?{$parameter}";
    }

    private static function kodePadaLangkah(string $secret, int $langkah, int $digit): string
    {
        $kunci = self::base32Decode($secret);

        if ($kunci === '') {
            return str_repeat('0', $digit);
        }

        // Counter 8 byte big-endian sesuai RFC 4226.
        $penghitung = pack('N*', 0) . pack('N*', $langkah);
        $hash = hash_hmac('sha1', $penghitung, $kunci, true);

        $offset = ord($hash[19]) & 0x0F;
        $biner = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;
        $kode = (string) ($biner % (10 ** $digit));

        return str_pad($kode, $digit, '0', STR_PAD_LEFT);
    }

    private static function base32Encode(string $biner): string
    {
        $hasil = '';
        $buffer = 0;
        $bit = 0;

        foreach (str_split($biner) as $byte) {
            $buffer = ($buffer << 8) | ord($byte);
            $bit += 8;

            while ($bit >= 5) {
                $bit -= 5;
                $hasil .= self::ALFABET_BASE32[($buffer >> $bit) & 31];
            }
        }

        if ($bit > 0) {
            $hasil .= self::ALFABET_BASE32[($buffer << (5 - $bit)) & 31];
        }

        return $hasil;
    }

    private static function base32Decode(string $teks): string
    {
        $teks = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $teks));
        $hasil = '';
        $buffer = 0;
        $bit = 0;

        foreach (str_split($teks) as $karakter) {
            $nilai = strpos(self::ALFABET_BASE32, $karakter);

            if ($nilai === false) {
                continue;
            }

            $buffer = ($buffer << 5) | $nilai;
            $bit += 5;

            if ($bit >= 8) {
                $bit -= 8;
                $hasil .= chr(($buffer >> $bit) & 0xFF);
            }
        }

        return $hasil;
    }
}
