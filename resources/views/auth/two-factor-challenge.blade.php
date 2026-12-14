<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Dua Faktor - Warung Wontonmio</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍜</text></svg>">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .cartoon-pattern {
            background-color: #78350f;
            background-image: radial-gradient(#d97706 1.5px, transparent 1.5px), radial-gradient(#d97706 1.5px, #78350f 1.5px);
            background-size: 60px 60px;
            background-position: 0 0, 30px 30px;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 font-sans text-slate-800 relative overflow-hidden cartoon-pattern">

    <div class="absolute inset-0 bg-amber-950/40 backdrop-blur-[1px] z-0"></div>

    <div class="relative z-10 bg-white/95 backdrop-blur-md max-w-md w-full rounded-2xl shadow-2xl border border-white/30 p-8 space-y-5">
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-amber-100 text-amber-700 text-3xl mb-3 shadow-inner">
                🔐
            </div>
            <h1 class="text-2xl font-bold text-slate-800">Verifikasi Dua Faktor</h1>

            <div class="mt-1.5 min-h-[36px] flex items-center justify-center">
                @if ($errors->any())
                    <div class="w-full bg-rose-50 border border-rose-200 text-rose-700 px-3 py-1.5 rounded-xl text-xs font-medium text-left flex items-center gap-2">
                        <span>⚠️</span>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @else
                    <p class="text-sm text-slate-500">Masukkan kode 6 digit dari aplikasi autentikator</p>
                @endif
            </div>
        </div>

        <form action="{{ route('dua-faktor.verifikasi') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Kode Autentikator</label>
                <input type="text" name="kode" value="" inputmode="numeric" autocomplete="one-time-code"
                       placeholder="000000" maxlength="20" required autofocus
                       class="w-full px-4 py-3 rounded-xl border border-stone-300 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none text-center text-2xl tracking-[0.4em] font-semibold bg-stone-50/50 placeholder:text-slate-300">
            </div>

            <button type="submit"
                    class="w-full bg-amber-600 hover:bg-amber-700 text-white font-semibold py-3.5 rounded-xl shadow-md transition text-base">
                Verifikasi & Masuk
            </button>
        </form>

        <div class="pt-3 border-t border-stone-100 space-y-2 text-center">
            <p class="text-xs text-slate-500">
                Kehilangan akses ke aplikasi autentikator? Gunakan salah satu kode pemulihan
                yang kamu simpan saat mengaktifkan dua faktor.
            </p>
            <a href="{{ route('login') }}" class="inline-block text-xs font-semibold text-amber-700 hover:text-amber-800 hover:underline">
                Kembali ke halaman masuk
            </a>
        </div>
    </div>
</body>
</html>
