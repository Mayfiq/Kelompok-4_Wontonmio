<?php

namespace App\Support;

use App\Models\Kategori;
use App\Models\Penjualan;
use App\Models\Produk;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Kumpulan data dashboard yang boleh diambil dari cache.
 *
 * Halaman beranda menghitung omzet harian, omzet bulanan, dan status stok
 * pada setiap kunjungan. Angka-angka itu disimpan sementara sesuai
 * `warung.cache_ttl`, lalu dihapus setiap kali ada data yang berubah.
 */
class DashboardCache
{
    private const AWALAN = 'warung:dashboard:';

    /**
     * @return array<string, int>
     */
    public static function ringkasan(): array
    {
        return Cache::remember(self::kunciRingkasan(), self::ttl(), function (): array {
            return [
                'uangMasukHariIni' => (int) Penjualan::whereDate('tanggal_terjual', today())->sum('total_harga'),
                'porsiTerjualHariIni' => (int) Penjualan::whereDate('tanggal_terjual', today())->sum('jumlah_terjual'),
                'uangMasukBulanIni' => (int) Penjualan::whereMonth('tanggal_terjual', now()->month)
                    ->whereYear('tanggal_terjual', now()->year)
                    ->sum('total_harga'),
                'jumlahTersedia' => Produk::whereColumn('stok_tersedia', '>', 'batas_minimum_stok')->count(),
                'jumlahPerluRestock' => Produk::whereColumn('stok_tersedia', '<=', 'batas_minimum_stok')->count(),
            ];
        });
    }

    public static function kategori(): Collection
    {
        return Cache::remember(
            self::AWALAN . 'kategori',
            self::ttl(),
            fn (): Collection => Kategori::orderBy('nama_kategori')->get()
        );
    }

    public static function semuaProduk(): Collection
    {
        return Cache::remember(
            self::AWALAN . 'produk',
            self::ttl(),
            fn (): Collection => Produk::orderBy('nama_produk')->get()
        );
    }

    /**
     * Dipanggil setelah penjualan, produk, atau kategori berubah.
     * Kunci ringkasan memuat tanggal dan bulan berjalan, sehingga cukup
     * menghapus kunci hari ini untuk membuat perhitungan dihitung ulang.
     */
    public static function lupakan(): void
    {
        Cache::forget(self::kunciRingkasan());
        Cache::forget(self::AWALAN . 'produk');
        Cache::forget(self::AWALAN . 'kategori');
    }

    private static function kunciRingkasan(): string
    {
        return self::AWALAN . 'ringkasan:' . today()->toDateString() . ':' . now()->format('Y-m');
    }

    private static function ttl(): int
    {
        return max(1, (int) config('warung.cache_ttl', 300));
    }
}
