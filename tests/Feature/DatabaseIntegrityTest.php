<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseIntegrityTest extends TestCase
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

    private function kategori(): Kategori
    {
        return Kategori::create([
            'nama_kategori' => 'Makanan',
            'deskripsi' => 'Kategori uji',
        ]);
    }

    private function produk(Kategori $kategori, int $stok = 10): Produk
    {
        return Produk::create([
            'kategori_id' => $kategori->id,
            'kode_menu' => 'MNU-001',
            'nama_produk' => 'Mi Ayam Spesial',
            'harga_jual' => 15000,
            'stok_tersedia' => $stok,
            'batas_minimum_stok' => 5,
        ]);
    }

    private function penjualan(Produk $produk, string $noNota): Penjualan
    {
        return Penjualan::create([
            'no_nota' => $noNota,
            'produk_id' => $produk->id,
            'tanggal_terjual' => today(),
            'jumlah_terjual' => 1,
            'harga_satuan' => $produk->harga_jual,
            'total_harga' => $produk->harga_jual,
            'catatan' => 'Uji integritas',
        ]);
    }

    public function test_index_tanggal_dan_produk_ada_pada_tabel_penjualans(): void
    {
        $index = collect(DB::select("pragma index_list('penjualans')"))->pluck('name');

        $this->assertTrue($index->contains('penjualans_tanggal_terjual_index'));
        $this->assertTrue($index->contains('penjualans_produk_id_index'));
        $this->assertTrue($index->contains('penjualans_no_nota_unique'));
    }

    public function test_nomor_nota_tidak_boleh_ganda(): void
    {
        $produk = $this->produk($this->kategori());
        $this->penjualan($produk, 'NOTA-GANDA');

        $this->expectException(QueryException::class);

        $this->penjualan($produk, 'NOTA-GANDA');
    }

    public function test_relasi_kategori_memakai_restrict_bukan_cascade(): void
    {
        $relasi = collect(DB::select("pragma foreign_key_list('produks')"))
            ->firstWhere('table', 'kategoris');

        $this->assertNotNull($relasi);
        $this->assertSame('RESTRICT', strtoupper($relasi->on_delete));
    }

    public function test_kategori_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $pengguna = $this->pengguna();
        $kategori = $this->kategori();
        $this->produk($kategori);

        $this->actingAs($pengguna)
            ->delete(route('kategori.hapus', $kategori->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kategoris', ['id' => $kategori->id]);
    }

    public function test_kategori_dengan_menu_terarsip_juga_tidak_bisa_dihapus(): void
    {
        $pengguna = $this->pengguna();
        $kategori = $this->kategori();
        $produk = $this->produk($kategori);

        $produk->delete();

        $this->actingAs($pengguna)
            ->delete(route('kategori.hapus', $kategori->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kategoris', ['id' => $kategori->id]);
    }

    public function test_riwayat_penjualan_tetap_ada_setelah_produk_diarsipkan(): void
    {
        $kategori = $this->kategori();
        $produk = $this->produk($kategori);
        $this->penjualan($produk, 'NOTA-ARSIP');

        $produk->delete();

        $this->assertDatabaseHas('penjualans', ['no_nota' => 'NOTA-ARSIP']);
    }

    public function test_dua_penjualan_pada_waktu_yang_sama_mendapat_nomor_nota_berbeda(): void
    {
        $pengguna = $this->pengguna();
        $kategori = $this->kategori();
        $produk = $this->produk($kategori, 50);

        $this->freezeTime();

        foreach ([1, 1] as $jumlah) {
            $this->actingAs($pengguna)->post(route('penjualan.simpan'), [
                'items' => [
                    ['produk_id' => $produk->id, 'jumlah_terjual' => $jumlah],
                ],
            ])->assertRedirect();
        }

        $nomorNota = DB::table('penjualans')->pluck('no_nota');

        $this->assertCount(2, $nomorNota);
        $this->assertCount(2, $nomorNota->unique());
    }
}
