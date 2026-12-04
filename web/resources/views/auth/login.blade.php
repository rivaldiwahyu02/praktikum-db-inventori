<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ request()->routeIs('activate') ? 'Aktivasi akun' : 'Masuk' }} · Inventori Kafe</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-brand-panel">
            <a class="brand brand-light" href="{{ route('login') }}"><span class="brand-mark">IK</span><span>Inventori Kafe</span></a>
            <div class="auth-brand-copy">
                <span class="eyebrow">SISTEM OPERASIONAL</span>
                <h1>Kontrol inventori cafe.</h1>
                <p>Kelola barang, kategori, transaksi, dan stock opname dari satu ruang kerja.</p>
            </div>
            <div class="auth-brand-foot"><span class="status-dot"></span> Data operasional terhubung ke sistem</div>
        </section>
        <section class="auth-form-panel">
            <div class="auth-mobile-brand"><span class="brand-mark">IK</span><span>Inventori Kafe</span></div>
            <div class="auth-card">
                <div class="auth-heading">
                    <span class="eyebrow" id="auth-eyebrow">SELAMAT DATANG</span>
                    <h2 id="auth-title">Masuk ke akun</h2>
                    <p id="auth-subtitle">Gunakan username dan kata sandi akun Anda.</p>
                </div>
                <div id="auth-feedback" class="notice hidden" role="status"></div>
                <form id="login-form" class="form-stack">
                    <label class="field"><span>Username</span><input name="username" autocomplete="username" required minlength="3" maxlength="50" placeholder="Masukkan username"></label>
                    <label class="field"><span>Kata sandi</span><span class="password-wrap"><input id="login-password" name="password" type="password" autocomplete="current-password" required minlength="3" maxlength="200" placeholder="Masukkan kata sandi"><button type="button" class="password-toggle" data-toggle-password="login-password" aria-label="Tampilkan kata sandi">Lihat</button></span></label>
                    <button class="button button-primary button-block" type="submit"><span>Masuk</span><span class="button-arrow">→</span></button>
                </form>
                <form id="activate-form" class="form-stack hidden">
                    <label class="field"><span>Username</span><input name="username" autocomplete="off" required minlength="3" maxlength="50" placeholder="Masukkan username"></label>
                    <label class="field"><span>Password baru</span><span class="password-wrap"><input id="activation-password" name="password" type="password" autocomplete="new-password" required minlength="3" maxlength="200" placeholder="Minimal 3 karakter"><button type="button" class="password-toggle" data-toggle-password="activation-password">Lihat</button></span></label>
                    <label class="field"><span>Ulangi password</span><input id="activation-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="3" maxlength="200" placeholder="Ulangi password"></label>
                    <button class="button button-primary button-block" type="submit">Aktifkan akun <span class="button-arrow">→</span></button>
                </form>
                <div class="auth-switch" id="auth-switch"><span>Sudah menerima tautan akun?</span> <a href="{{ route('activate') }}">Aktifkan akun</a></div>
                <div class="auth-switch hidden" id="login-switch"><span>Kembali ke halaman masuk?</span> <a href="{{ route('login') }}">Masuk</a></div>
                <p class="auth-security"><span aria-hidden="true">◈</span> Sesi aman · akses mengikuti peran akun</p>
            </div>
            <footer class="auth-footer">© {{ date('Y') }} Inventori Kafe <span>·</span> Sistem internal</footer>
        </section>
    </main>
</body>
</html>
