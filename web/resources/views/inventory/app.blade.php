<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Inventori Kafe</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-page" data-section="{{ $section }}">
    <div class="app-frame">
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="{{ route('app.section', 'dashboard') }}"><span class="brand-mark">IK</span><span>Inventori Kafe</span></a>
            <div class="sidebar-label">RUANG KERJA</div>
            <nav class="side-nav" aria-label="Navigasi utama">
                <a href="{{ route('app.section', 'dashboard') }}" data-nav="dashboard"><span class="nav-icon">◫</span>Dashboard</a>
                <div class="nav-divider"></div>
                <div class="sidebar-label">DATA MASTER</div>
                <a href="{{ route('app.section', 'barang') }}" data-nav="barang"><span class="nav-icon">▦</span>Barang</a>
                <a href="{{ route('app.section', 'kategori') }}" data-nav="kategori"><span class="nav-icon">◉</span>Kategori</a>
                <div class="nav-divider"></div>
                <div class="sidebar-label">OPERASIONAL</div>
                <a href="{{ route('app.section', 'transaksi') }}" data-nav="transaksi"><span class="nav-icon">⇄</span>Transaksi</a>
                <a href="{{ route('app.section', 'stock-opname') }}" data-nav="stock-opname"><span class="nav-icon">☷</span>Stock opname</a>
                <a href="{{ route('app.section', 'rekonsiliasi') }}" data-nav="rekonsiliasi" data-role-nav="ADMIN,MANAJER"><span class="nav-icon">◎</span>Rekonsiliasi</a>
                <div class="nav-divider"></div>
                <div class="sidebar-label">LAINNYA</div>
                <a href="{{ route('app.section', 'laporan') }}" data-nav="laporan"><span class="nav-icon">▤</span>Laporan</a>
                <a href="{{ route('app.section', 'pengguna') }}" data-nav="pengguna"><span class="nav-icon">♙</span>Pengguna</a>
                <a href="{{ route('app.section', 'pengaturan') }}" data-nav="pengaturan"><span class="nav-icon">⚙</span>Pengaturan</a>
            </nav>
            <div class="sidebar-bottom"><div class="sidebar-status"><span class="status-dot"></span><span><b>Sistem inventori</b><small>Terhubung</small></span></div></div>
        </aside>
        <div class="sidebar-scrim" id="sidebar-scrim"></div>
        <div class="main-column">
            <header class="topbar">
                <button class="icon-button mobile-menu" id="menu-toggle" aria-label="Buka menu">☰</button>
                <div class="topbar-crumb"><span>Inventori</span><span class="crumb-slash">/</span><strong id="breadcrumb-current">Dashboard</strong></div>
                <div class="topbar-actions">
                    <span class="topbar-date" id="today-label"></span>
                    <div class="user-menu" id="user-menu"><button class="user-trigger" id="user-trigger" aria-expanded="false"><span class="avatar" id="user-avatar">U</span><span class="user-trigger-text"><b id="user-name">Memuat…</b><small id="user-role"></small></span><span class="chevron">⌄</span></button><div class="user-dropdown hidden" id="user-dropdown"><div class="dropdown-user"><b id="dropdown-name"></b><small id="dropdown-username"></small></div><a href="{{ route('app.section', 'pengguna') }}">Profil saya</a><button id="logout-button" type="button">Keluar dari akun <span>↗</span></button></div></div>
                </div>
            </header>
            <main class="page-content" id="page-content"><div class="page-loading"><span class="spinner"></span><span>Memuat halaman…</span></div></main>
            <footer class="app-footer"><span>Inventori Kafe</span><span>Ruang kerja operasional</span></footer>
        </div>
    </div>
    <div id="modal-root"></div>
    <div class="toast-stack" id="toast-stack" aria-live="polite"></div>
</body>
</html>
