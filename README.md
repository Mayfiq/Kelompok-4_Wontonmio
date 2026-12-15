# Wontonmio

**Sistem Informasi Pengelolaan Usaha Kuliner**  
Proyek Kelompok 4

Wontonmio merupakan aplikasi berbasis web yang membantu pemilik usaha kuliner mengelola data menu, persediaan, transaksi penjualan, dan rekap pendapatan dalam satu tempat. Aplikasi menyediakan halaman dashboard sebagai pusat pemantauan usaha, fitur kasir untuk mencatat penjualan satu atau beberapa menu, serta asisten berbasis AI untuk membantu membaca informasi usaha dan memberikan saran sederhana.

Aplikasi saat ini berfokus pada kebutuhan pengelolaan dari sisi **pemilik usaha (owner)**. Data contoh yang disediakan pada proses seeding menggambarkan usaha makanan dan minuman, seperti mi ayam, camilan, topping, dan minuman.

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Alur Sistem](#alur-sistem)
- [Struktur Data](#struktur-data)
- [Teknologi yang Digunakan](#teknologi-yang-digunakan)
- [Persyaratan](#persyaratan)
- [Instalasi dan Menjalankan Aplikasi](#instalasi-dan-menjalankan-aplikasi)
- [Akun dan Data Demo](#akun-dan-data-demo)
- [Konfigurasi Lingkungan](#konfigurasi-lingkungan)
- [Struktur Direktori](#struktur-direktori)
- [Menjalankan Pengujian](#menjalankan-pengujian)
- [Catatan Pengembangan](#catatan-pengembangan)

## Fitur Utama

### 1. Autentikasi dan Pengamanan Akun

- Login dan logout untuk pemilik usaha.
- Pembatasan percobaan login yang gagal.
- Fitur permintaan tautan pemulihan dan penggantian kata sandi.
- Autentikasi dua faktor (2FA) berbasis TOTP melalui aplikasi autentikator.
- Kode pemulihan untuk membantu pemilik masuk ketika tidak dapat menggunakan aplikasi autentikator. Setiap kode pemulihan hanya dapat digunakan satu kali.
- Data rahasia 2FA disimpan dengan mekanisme enkripsi Laravel.

### 2. Dashboard Pemantauan Usaha

Dashboard menampilkan ringkasan kondisi usaha, antara lain:

- Pendapatan atau omzet hari ini.
- Jumlah porsi/item yang terjual hari ini.
- Total omzet pada bulan berjalan.
- Jumlah menu dengan stok aman.
- Jumlah menu yang perlu diperhatikan karena stok menipis atau habis.
- Riwayat transaksi penjualan yang dapat difilter berdasarkan periode.

Sebagian ringkasan dan daftar data dashboard disimpan sementara menggunakan cache. Cache terkait diperbarui ketika data produk, kategori, atau penjualan mengalami perubahan melalui fitur aplikasi.

### 3. Kasir dan Pencatatan Penjualan

- Mencatat penjualan satu jenis menu atau beberapa jenis menu dalam satu proses input.
- Menentukan jumlah item yang terjual.
- Menampilkan estimasi total pembayaran pada formulir kasir.
- Memeriksa ketersediaan stok sebelum transaksi disimpan.
- Membuat nomor nota secara otomatis.
- Menyimpan tanggal transaksi, menu, jumlah terjual, harga satuan, total harga, dan catatan.
- Menampilkan transaksi yang sudah tercatat pada riwayat penjualan.

### 4. Pengelolaan Produk dan Kategori

- Menambahkan kategori menu.
- Menambahkan menu beserta kategori, harga jual, dan stok awal.
- Membuat kode menu secara otomatis ketika produk ditambahkan.
- Mengubah informasi produk.
- Mengarsipkan atau menghapus produk dari daftar aktif menggunakan *soft delete*, sehingga data produk yang pernah digunakan dalam transaksi masih dapat dirujuk pada riwayat.
- Mencegah kategori dihapus ketika masih digunakan oleh produk, termasuk produk yang telah diarsipkan.

### 5. Pengelolaan Stok

- Melihat daftar stok seluruh menu.
- Mencari menu berdasarkan nama atau kode.
- Memfilter menu berdasarkan status stok.
- Menambahkan stok melalui fitur *restock*.
- Menentukan status stok berdasarkan batas minimum yang tersimpan pada produk:
  - **Tersedia:** stok berada di atas batas minimum.
  - **Menipis:** stok lebih dari nol, tetapi sama dengan atau di bawah batas minimum.
  - **Habis:** stok bernilai nol atau kurang.

### 6. Rekap dan Laporan Penjualan

- Memfilter riwayat penjualan berdasarkan hari ini, minggu berjalan, atau bulan berjalan.
- Mengunduh rekap transaksi dalam format CSV yang dapat dibuka menggunakan aplikasi spreadsheet.
- Menampilkan halaman laporan yang memanggil dialog cetak browser. Pengguna dapat memilih printer atau menyimpan halaman tersebut sebagai PDF melalui browser.
- Menampilkan jumlah transaksi, total item terjual, dan total omzet pada laporan cetak.

> **Catatan:** Fitur PDF pada implementasi saat ini menggunakan halaman HTML dan dialog `window.print()` di browser, bukan pembuat berkas PDF di sisi server.

### 7. Asisten Pintar Berbasis AI

Asisten dapat menerima pertanyaan seputar kondisi usaha. Sistem menyiapkan konteks dari data aplikasi, seperti omzet hari ini, jumlah item terjual, menu terlaris, dan stok yang perlu diperhatikan.

Mekanisme jawabannya memiliki dua jalur:

1. **Gemini API (opsional):** digunakan ketika `GEMINI_API_KEY` diisi dan layanan eksternal dapat memberikan respons.
2. **Respons lokal sebagai cadangan:** digunakan ketika API key tidak tersedia, permintaan gagal, atau layanan eksternal tidak memberikan respons yang dapat digunakan. Respons lokal saat ini menggunakan pencocokan kata kunci dan aturan sederhana untuk topik seperti stok, menu terlaris, rekap penjualan, dan ide promosi. Jadi, jalur cadangan ini bukan model AI lokal yang dilatih sendiri.

## Alur Sistem

Gambaran alur utama penggunaan aplikasi:

```mermaid
flowchart TD
    A[Owner membuka aplikasi] --> B[Login]
    B --> C{2FA aktif?}
    C -- Ya --> D[Masukkan kode TOTP atau kode pemulihan]
    C -- Tidak --> E[Dashboard]
    D --> E
    E --> F[Kelola menu dan kategori]
    E --> G[Kelola stok]
    E --> H[Catat transaksi melalui kasir]
    E --> I[Lihat rekap dan laporan]
    E --> J[Tanya asisten AI]
    F --> K[(Database)]
    G --> K
    H --> K
    I --> K
    J --> L{Gemini API tersedia?}
    L -- Ya --> M[Gemini API]
    L -- Tidak / gagal --> N[Respons lokal berbasis aturan]
    M --> O[Jawaban ditampilkan]
    N --> O
    K --> P[Dashboard dan riwayat diperbarui]
```

### Gambaran Arsitektur Aplikasi

```mermaid
flowchart LR
    A[Browser / Owner] --> B[Route Laravel]
    B --> C[Controller]
    C --> D[Model Eloquent]
    D --> E[(Database)]
    C --> F[Blade View]
    F --> A
    C --> G[Cache Dashboard]
    C -. Opsional .-> H[Gemini API]
    C -. Cadangan .-> I[Logika respons lokal]
```

Secara umum, browser mengirimkan permintaan melalui route Laravel. Controller memvalidasi input dan menjalankan proses aplikasi. Model Eloquent digunakan untuk membaca atau mengubah data pada database, sedangkan Blade menampilkan halaman kepada pengguna. Fitur asisten dapat menghubungi Gemini API jika dikonfigurasi.

## Struktur Data

Tabel utama aplikasi dan hubungannya adalah sebagai berikut:

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email
        string password
        text two_factor_secret
        text two_factor_recovery_codes
        timestamp two_factor_confirmed_at
    }
    KATEGORIS {
        bigint id PK
        string nama_kategori
        string deskripsi
    }
    PRODUKS {
        bigint id PK
        bigint kategori_id FK
        string kode_menu
        string nama_produk
        int harga_jual
        int stok_tersedia
        int batas_minimum_stok
        timestamp deleted_at
    }
    PENJUALANS {
        bigint id PK
        string no_nota
        bigint produk_id FK
        date tanggal_terjual
        int jumlah_terjual
        int harga_satuan
        int total_harga
        string catatan
    }
    KATEGORIS ||--o{ PRODUKS : memiliki
    PRODUKS ||--o{ PENJUALANS : tercatat_dalam
```

Keterangan:

- Satu kategori dapat memiliki banyak produk.
- Satu produk dapat tercatat pada banyak transaksi penjualan.
- Produk menggunakan *soft delete* agar riwayat transaksi tetap dapat menampilkan produk yang sudah diarsipkan.
- Nomor nota pada tabel penjualan dibuat unik.
- Akun pengguna menyimpan informasi autentikasi dan pengaturan 2FA.

## Teknologi yang Digunakan

| Bagian | Teknologi |
|---|---|
| Bahasa pemrograman sisi server | PHP `^8.3` |
| Framework | Laravel `^13.17` |
| Antarmuka | Laravel Blade, HTML, JavaScript |
| Styling | Tailwind CSS (halaman utama menggunakan CDN) |
| Build tool frontend | Vite dan Tailwind CSS plugin |
| ORM | Laravel Eloquent |
| Database bawaan konfigurasi | SQLite |
| Integrasi AI opsional | Google Gemini API |
| Pengujian | PHPUnit melalui Laravel Test Runner |

## Persyaratan

Pastikan perangkat pengembangan telah memiliki:

- PHP 8.3 atau versi yang sesuai dengan persyaratan proyek.
- Composer.
- Ekstensi PHP untuk SQLite, terutama `pdo_sqlite` dan `sqlite3`.
- Node.js dan npm untuk memasang atau membangun aset frontend yang menggunakan Vite.
- Browser modern.

## Instalasi dan Menjalankan Aplikasi

### 1. Unduh repositori

```bash
git clone <URL_REPOSITORI>
cd Kelompok-4_Wontonmio-main
```

Ganti `<URL_REPOSITORI>` dengan alamat repositori Git yang digunakan kelompok.

### 2. Pasang dependensi PHP

```bash
composer install
```

### 3. Siapkan file environment

Salin `.env.example` menjadi `.env`:

```bash
cp .env.example .env
```

Pada Windows PowerShell, gunakan:

```powershell
Copy-Item .env.example .env
```

### 4. Siapkan database SQLite

Konfigurasi bawaan proyek menggunakan SQLite. Buat file database kosong di direktori `database`.

Linux/macOS/Git Bash:

```bash
touch database/database.sqlite
```

Windows PowerShell:

```powershell
New-Item -ItemType File -Path database/database.sqlite -Force
```

Pastikan konfigurasi berikut tersedia di `.env`:

```env
DB_CONNECTION=sqlite
```

Jika menggunakan database selain SQLite, sesuaikan `DB_CONNECTION` beserta konfigurasi koneksi database lainnya.

### 5. Buat application key

```bash
php artisan key:generate
```

### 6. Jalankan migrasi dan data awal

```bash
php artisan migrate --seed
```

Perintah tersebut membuat tabel yang dibutuhkan dan mengisi data awal untuk keperluan demonstrasi.

### 7. (Opsional) Pasang dan bangun aset frontend

```bash
npm install
npm run build
```

### 8. Jalankan server lokal

```bash
php artisan serve
```

Buka alamat berikut pada browser:

```text
http://127.0.0.1:8000
```

Aplikasi akan mengarahkan pengguna ke halaman login.

## Akun dan Data Demo

Seeder yang tersedia membuat satu akun owner beserta kategori, produk, dan transaksi contoh.

| Informasi | Nilai demo |
|---|---|
| Email | `owner@miayam.com` |
| Kata sandi | `password123` |

Seeder juga membuat 4 kategori, 10 produk, dan 32 data transaksi penjualan contoh.

> **Peringatan keamanan:** akun dan kata sandi di atas hanya untuk pengujian lokal. Segera ganti atau hapus kredensial demo sebelum aplikasi dipasang pada server yang dapat diakses orang lain. Jangan gunakan kata sandi tersebut untuk akun pribadi atau lingkungan produksi.

## Konfigurasi Lingkungan

Beberapa konfigurasi yang relevan:

| Variabel | Kegunaan | Nilai bawaan / catatan |
|---|---|---|
| `APP_NAME` | Nama aplikasi Laravel | `Laravel` pada `.env.example`; dapat diganti menjadi `Wontonmio` |
| `APP_ENV` | Lingkungan aplikasi | `local` |
| `APP_DEBUG` | Menampilkan detail debug | `true` pada konfigurasi contoh; ubah menjadi `false` di produksi |
| `APP_URL` | Alamat aplikasi | `http://localhost:8000` |
| `DB_CONNECTION` | Driver database | `sqlite` |
| `MAIL_MAILER` | Pengiriman email pemulihan kata sandi | `log` pada contoh; atur SMTP agar email benar-benar dikirim |
| `GEMINI_API_KEY` | Kunci Gemini API untuk asisten AI | Opsional; tambahkan sendiri ke `.env` jika ingin mengaktifkan integrasi Gemini |
| `WARUNG_NAMA_USAHA` | Nama penerbit pada aplikasi autentikator 2FA | `Warung Wontonmio` jika tidak diatur |
| `WARUNG_CACHE_TTL` | Lama penyimpanan cache dashboard dalam detik | `300` detik jika tidak diatur |

Contoh konfigurasi tambahan di `.env`:

```env
APP_NAME=Wontonmio
GEMINI_API_KEY=isi_api_key_di_sini
WARUNG_NAMA_USAHA="Warung Wontonmio"
WARUNG_CACHE_TTL=300
```

`GEMINI_API_KEY` tidak terdapat pada `.env.example` saat ini, sehingga baris tersebut perlu ditambahkan secara manual apabila integrasi Gemini akan digunakan. Jangan pernah menaruh API key asli di README, source code, atau repositori publik.

Pada konfigurasi email bawaan, `MAIL_MAILER=log`. Artinya, tautan pemulihan kata sandi dicatat ke log aplikasi dan belum otomatis dikirim ke alamat email. Atur layanan SMTP atau mail provider sebelum menguji pengiriman email sungguhan.

## Struktur Direktori

```text
app/
├── Http/Controllers/       # Proses autentikasi, dashboard, produk, AI, laporan, 2FA
├── Models/                 # User, Kategori, Produk, Penjualan
├── Providers/              # Service provider aplikasi
└── Support/                # Cache dashboard dan layanan TOTP

config/                    # Konfigurasi aplikasi, database, dan usaha
database/
├── migrations/             # Struktur dan perubahan tabel
└── seeders/                # Data awal/demo
resources/views/
├── auth/                   # Halaman login dan pemulihan akun
├── beranda.blade.php       # Dashboard, kasir, stok, dan asisten AI
├── keamanan.blade.php      # Pengaturan keamanan dan 2FA
└── cetak.blade.php         # Tampilan laporan untuk dicetak
routes/web.php              # Definisi URL dan pengarah controller
tests/                     # Pengujian unit dan fitur
```

## Menjalankan Pengujian

Jalankan seluruh pengujian otomatis dengan perintah:

```bash
php artisan test
```

Pengujian yang tersedia mencakup autentikasi, autentikasi dua faktor, layanan TOTP, integritas database, dan cache dashboard.

## Catatan Pengembangan

Bagian ini mencatat hal-hal yang perlu diperhatikan berdasarkan implementasi kode pada repositori saat ini.

1. **Perhitungan pengurangan stok perlu diperbaiki sebelum transaksi digunakan untuk stok riil.** Pada alur kasir, stok dikurangi oleh event `creating` di model `Penjualan`, kemudian dikurangi kembali oleh controller `OwnerPortalController`. Akibatnya, satu transaksi berpotensi mengurangi stok dua kali. Tentukan satu tempat saja untuk melakukan pengurangan stok, lalu uji kembali transaksi satu menu dan beberapa menu.
2. **Verifikasi sertifikat HTTPS pada pemanggilan Gemini perlu diaktifkan.** Pemanggilan HTTP pada `AiAssistantController` saat ini menggunakan `withoutVerifying()`. Untuk penggunaan yang aman, jangan menonaktifkan verifikasi sertifikat TLS.
3. **Email pemulihan kata sandi membutuhkan konfigurasi mail.** Konfigurasi `log` hanya mencatat pesan ke log aplikasi, bukan mengirimkannya melalui email.
4. **Jalur respons lokal asisten merupakan aturan berbasis kata kunci.** Jawaban cadangan dibuat dari kondisi dan kata kunci yang ditentukan di controller, bukan dari model bahasa yang berjalan sepenuhnya secara lokal.
5. **Aplikasi saat ini berorientasi pada satu jenis pengguna, yaitu owner.** Repositori belum menunjukkan pembagian hak akses berdasarkan peran seperti admin, kasir, atau pelanggan.

README ini menjelaskan fitur dan alur yang ditemukan pada source code repositori. Perubahan fitur atau konfigurasi pada implementasi sebaiknya diikuti dengan pembaruan dokumentasi ini.
