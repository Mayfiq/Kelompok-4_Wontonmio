<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keamanan Akun - Warung Wontonmio</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍜</text></svg>">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-stone-100 font-sans text-slate-800">

    <header class="bg-white border-b border-stone-200 shadow-xs">
        <div class="max-w-3xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-2xl">🍜</span>
                <div>
                    <p class="text-sm font-bold text-slate-800">Keamanan Akun</p>
                    <p class="text-xs text-slate-500">{{ $pengguna->email }}</p>
                </div>
            </div>
            <a href="{{ route('beranda') }}" class="px-3.5 py-2 rounded-xl border border-stone-200 text-xs font-semibold text-slate-600 hover:bg-stone-50 transition">
                &larr; Kembali ke Beranda
            </a>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-6 space-y-5">

        @if (session('sukses'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2">
                <span>✅</span>
                <span>{{ session('sukses') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm font-medium space-y-1">
                @foreach ($errors->all() as $pesan)
                    <p>⚠️ {{ $pesan }}</p>
                @endforeach
            </div>
        @endif

        {{-- STATUS DUA FAKTOR --}}
        <section class="bg-white rounded-2xl shadow-sm border border-stone-200 p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Autentikasi Dua Faktor (2FA)</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Selain kata sandi, akun meminta kode 6 digit dari aplikasi autentikator
                        seperti Google Authenticator setiap kali masuk.
                    </p>
                </div>
                @if ($pengguna->duaFaktorAktif())
                    <span class="shrink-0 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Aktif</span>
                @else
                    <span class="shrink-0 px-3 py-1 rounded-full text-xs font-semibold bg-stone-100 text-slate-500">Belum aktif</span>
                @endif
            </div>

            @if ($pengguna->duaFaktorAktif())
                <div class="bg-stone-50 border border-stone-200 rounded-xl p-4 text-sm text-slate-600 space-y-1">
                    <p>Kode pemulihan tersisa: <span class="font-semibold text-slate-800">{{ count($pengguna->kodePemulihan()) }}</span> dari 8.</p>
                    <p class="text-xs text-slate-500">Setiap kode pemulihan hanya bisa dipakai satu kali.</p>
                </div>

                <form action="{{ route('keamanan.dua-faktor.nonaktifkan') }}" method="POST" class="flex flex-col sm:flex-row gap-2 sm:items-end"
                      onsubmit="return confirm('Nonaktifkan dua faktor? Akun akan kembali dilindungi kata sandi saja.')">
                    @csrf
                    @method('DELETE')
                    <div class="flex-1">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi dengan kata sandi</label>
                        <input type="password" name="password" required placeholder="Kata sandi akun"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none text-sm bg-stone-50/50">
                    </div>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold transition">
                        Nonaktifkan 2FA
                    </button>
                </form>
            @else
                <form action="{{ route('keamanan.dua-faktor.mulai') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold transition">
                        Aktifkan Dua Faktor
                    </button>
                </form>
            @endif
        </section>

        {{-- LANGKAH AKTIVASI --}}
        @if ($rahasiaBaru && ! $pengguna->duaFaktorAktif())
            <section class="bg-white rounded-2xl shadow-sm border border-amber-200 p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Selesaikan Aktivasi</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Buka aplikasi autentikator, pilih "Tambah akun" lalu masukkan kunci di bawah ini
                        (pilih tipe "Berdasarkan waktu / TOTP").
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold text-slate-600 mb-1">Kunci rahasia</p>
                    <div class="font-mono text-sm sm:text-base bg-stone-900 text-amber-200 rounded-xl px-4 py-3 tracking-[0.25em] break-all select-all">
                        {{ $rahasiaBaru }}
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold text-slate-600 mb-1">Alamat otpauth (opsional)</p>
                    <p class="text-[11px] font-mono bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 break-all text-slate-500 select-all">
                        {{ $alamatOtpauth }}
                    </p>
                </div>

                <form action="{{ route('keamanan.dua-faktor.konfirmasi') }}" method="POST" class="flex flex-col sm:flex-row gap-2 sm:items-end">
                    @csrf
                    <div class="flex-1">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode 6 digit dari aplikasi</label>
                        <input type="text" name="kode" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required
                               placeholder="000000"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none text-sm tracking-[0.3em] text-center font-semibold bg-stone-50/50">
                    </div>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition">
                        Konfirmasi & Aktifkan
                    </button>
                </form>
            </section>
        @endif

        {{-- KODE PEMULIHAN --}}
        @if ($kodePemulihanBaru)
            <section class="bg-white rounded-2xl shadow-sm border border-emerald-200 p-6 space-y-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Kode Pemulihan</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Simpan kode berikut di tempat aman. Setiap kode hanya bisa dipakai satu kali
                        jika kamu kehilangan akses ke aplikasi autentikator.
                    </p>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach ($kodePemulihanBaru as $kode)
                        <span class="font-mono text-xs text-center bg-stone-900 text-amber-200 rounded-lg px-2 py-2 select-all">{{ $kode }}</span>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- KETERANGAN KATA SANDI --}}
        <section class="bg-white rounded-2xl shadow-sm border border-stone-200 p-6 space-y-2">
            <h2 class="text-base font-bold text-slate-800">Kata Sandi</h2>
            <p class="text-xs text-slate-500">
                Kata sandi disimpan dalam bentuk hash bcrypt. Saat kamu mengganti kata sandi,
                minimal 8 karakter dan wajib mengandung huruf besar serta angka.
            </p>
        </section>
    </main>
</body>
</html>
