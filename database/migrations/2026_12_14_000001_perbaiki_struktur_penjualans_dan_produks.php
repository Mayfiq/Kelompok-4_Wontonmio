<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SQLite tidak bisa mengubah foreign key lewat ALTER TABLE, sehingga
     * tabel produks perlu dibangun ulang. Migrasi ini tidak dibungkus
     * transaksi agar PRAGMA foreign_keys bisa dimatikan saat rebuild.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        // Dashboard dan rekap menyaring penjualan lewat tanggal, sementara
        // relasi ke produk dipakai pada setiap halaman riwayat. Keduanya
        // belum punya index sehingga query selalu memindai seluruh tabel.
        Schema::table('penjualans', function (Blueprint $table) {
            $table->index('tanggal_terjual');
            $table->index('produk_id');
        });

        // Satu nomor nota hanya boleh dipakai oleh satu transaksi.
        Schema::table('penjualans', function (Blueprint $table) {
            $table->unique('no_nota');
        });

        // Menghapus kategori tidak boleh ikut menghapus produk dan riwayat
        // penjualannya. Perilaku lama memakai cascade sehingga data penjualan
        // bisa hilang permanen.
        $this->ubahRelasiKategori('restrict');
    }

    public function down(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->dropUnique(['no_nota']);
            $table->dropIndex(['tanggal_terjual']);
            $table->dropIndex(['produk_id']);
        });

        $this->ubahRelasiKategori('cascade');
    }

    private function ubahRelasiKategori(string $aksi): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->bangunUlangProduks($aksi);

            return;
        }

        Schema::table('produks', function (Blueprint $table) {
            $table->dropForeign(['kategori_id']);
        });

        Schema::table('produks', function (Blueprint $table) use ($aksi) {
            $foreign = $table->foreign('kategori_id')->references('id')->on('kategoris');

            if ($aksi === 'restrict') {
                $foreign->restrictOnDelete();
            } else {
                $foreign->cascadeOnDelete();
            }
        });
    }

    private function bangunUlangProduks(string $aksi): void
    {
        $aturan = $aksi === 'restrict' ? 'restrict' : 'cascade';

        DB::statement('PRAGMA foreign_keys = OFF');

        DB::statement("
            CREATE TABLE produks_baru (
                id integer primary key autoincrement not null,
                kategori_id integer not null,
                kode_menu varchar not null,
                nama_produk varchar not null,
                harga_jual integer not null,
                stok_tersedia integer not null default '0',
                batas_minimum_stok integer not null default '5',
                created_at datetime,
                updated_at datetime,
                deleted_at datetime,
                foreign key (kategori_id) references kategoris (id) on delete {$aturan}
            )
        ");

        DB::statement('
            INSERT INTO produks_baru (
                id, kategori_id, kode_menu, nama_produk, harga_jual,
                stok_tersedia, batas_minimum_stok, created_at, updated_at, deleted_at
            )
            SELECT
                id, kategori_id, kode_menu, nama_produk, harga_jual,
                stok_tersedia, batas_minimum_stok, created_at, updated_at, deleted_at
            FROM produks
        ');

        DB::statement('DROP TABLE produks');
        DB::statement('ALTER TABLE produks_baru RENAME TO produks');
        DB::statement('CREATE UNIQUE INDEX produks_kode_menu_unique ON produks (kode_menu)');

        DB::statement('PRAGMA foreign_keys = ON');
    }
};
