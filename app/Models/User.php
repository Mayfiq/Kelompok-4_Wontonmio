<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Dua faktor hanya dianggap aktif setelah pemilik memasukkan kode
     * pertama dari aplikasi autentikator.
     */
    public function duaFaktorAktif(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    /**
     * @return array<int, string>
     */
    public function kodePemulihan(): array
    {
        return $this->two_factor_recovery_codes ?? [];
    }

    /**
     * Pakai satu kode pemulihan. Kode yang sudah terpakai langsung dihapus
     * sehingga tidak bisa dipakai dua kali.
     */
    public function pakaiKodePemulihan(string $kode): bool
    {
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $kode));
        $sisa = $this->kodePemulihan();
        $cocok = false;

        foreach ($sisa as $indeks => $tersimpan) {
            if ($cocok === false && hash_equals($tersimpan, $kode)) {
                $cocok = true;
                unset($sisa[$indeks]);
            }
        }

        if ($cocok) {
            $this->forceFill(['two_factor_recovery_codes' => array_values($sisa)])->save();
        }

        return $cocok;
    }
}
