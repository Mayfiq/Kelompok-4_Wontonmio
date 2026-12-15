<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\User;
use App\Support\DashboardCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CacheDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(): User
    {
        return User::create([
            'name' => 'Owner',
            'email' => 'owner@contoh.test',
            'password' => 'Rahasia123',
        ]);
    }

    private function kategori(string $nama = 'Makanan'): Kategori
    {
        return Kategori::create([
            'nama_kategori' => $nama,
            'deskripsi' => 'Kategori uji',
        ]);
    }

    private function produk(int $stok = 10, int $harga = 15000, string $kode = 'MNU-001'): Produk
    {
        return Produk::create([
            'kategori_id' => $this->kategori()->id,
            'kode_menu' => $kode,
            'nama_produk' => 'Mi Ayam Spesial',
            'harga_jual' => $harga,
            'stok_tersedia' => $stok,
            'batas_minimum_stok' => 5,
        ]);
    }

    public function test_ringkasan_disimpan_di_cache_sampai_dihapus(): void
    {
        $produk = $this->produk();

        $awal = DashboardCache::ringkasan();
        $this->assertSame(0, $awal['uangMasukHariIni']);

        // Penulisan langsung ke database tidak menghapus cache.
        Penjualan::create([
            'no_nota' => 'NOTA-UJI-1',
            'produk_id' => $produk->id,
            'tanggal_terjual' => today(),
            'jumlah_terjual' => 2,
            'harga_satuan' => $produk->harga_jual,
            'total_harga' => $produk->harga_jual * 2,
            'catatan' => 'Uji cache',
        ]);

        $this->assertSame(0, DashboardCache::ringkasan()['uangMasukHariIni']);

        DashboardCache::lupakan();

        $this->assertSame($produk->harga_jual * 2, DashboardCache::ringkasan()['uangMasukHariIni']);
    }

    public function test_cache_kedaluwarsa_setelah_ttl_habis(): void
    {
        config(['warung.cache_ttl' => 60]);

        $produk = $this->produk();
        DashboardCache::ringkasan();

        Penjualan::create([
            'no_nota' => 'NOTA-UJI-2',
            'produk_id' => $produk->id,
            'tanggal_terjual' => today(),
            'jumlah_terjual' => 3,
            'harga_satuan' => $produk->harga_jual,
            'total_harga' => $produk->harga_jual * 3,
            'catatan' => 'Uji TTL',
        ]);

        $this->travel(59)->seconds();
        $this->assertSame(0, DashboardCache::ringkasan()['uangMasukHariIni']);

        $this->travel(2)->seconds();
        $this->assertSame($produk->harga_jual * 3, DashboardCache::ringkasan()['uangMasukHariIni']);
    }

    public function test_penjualan_baru_langsung_memperbarui_ringkasan(): void
    {
        $pengguna = $this->pengguna();
        $produk = $this->produk();

        $this->assertSame(0, DashboardCache::ringkasan()['uangMasukHariIni']);

        $this->actingAs($pengguna)->post(route('penjualan.simpan'), [
            'items' => [
                ['produk_id' => $produk->id, 'jumlah_terjual' => 2],
            ],
        ])->assertRedirect();

        $ringkasan = DashboardCache::ringkasan();

        $this->assertSame($produk->harga_jual * 2, $ringkasan['uangMasukHariIni']);
        $this->assertSame(2, $ringkasan['porsiTerjualHariIni']);
    }

    public function test_daftar_produk_di_cache_diperbarui_setelah_menu_baru(): void
    {
        $pengguna = $this->pengguna();
        $this->produk();

        $this->assertCount(1, DashboardCache::semuaProduk());

        $this->actingAs($pengguna)->post(route('produk.simpan'), [
            'kategori_id' => Kategori::first()->id,
            'nama_produk' => 'Es Teh Manis',
            'harga_jual' => 5000,
            'stok_tersedia' => 20,
            'batas_minimum_stok' => 5,
        ])->assertRedirect();

        $this->assertCount(2, DashboardCache::semuaProduk());
    }

    public function test_halaman_beranda_menampilkan_angka_dari_cache(): void
    {
        $pengguna = $this->pengguna();
        $produk = $this->produk(stok: 10);

        Penjualan::create([
            'no_nota' => 'NOTA-UJI-3',
            'produk_id' => $produk->id,
            'tanggal_terjual' => today(),
            'jumlah_terjual' => 4,
            'harga_satuan' => $produk->harga_jual,
            'total_harga' => $produk->harga_jual * 4,
            'catatan' => 'Uji halaman',
        ]);

        $this->actingAs($pengguna)->get(route('beranda'))
            ->assertOk()
            ->assertViewHas('uangMasukHariIni', $produk->harga_jual * 4)
            ->assertViewHas('porsiTerjualHariIni', 4);
    }
}
