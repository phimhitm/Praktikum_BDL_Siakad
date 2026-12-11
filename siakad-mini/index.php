<?php
ob_start();
session_start();
require_once 'config/koneksi.php';

$page = $_GET['page'] ?? 'dashboard';
$allowed_pages = ['dashboard', 'master', 'krs', 'statistik', 'akademik'];
if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard';
}

function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiAkad - Sistem Informasi Akademik</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>" defer></script>
</head>
<body>

<header class="navbar">
    <div class="navbar-left">
        <button type="button" class="icon-btn menu-toggle" data-menu-toggle aria-label="Buka Menu">&#9776;</button>
        <a class="navbar-brand" href="index.php">SiAkad</a>
    </div>
    <div class="navbar-meta">
        <span>Admin</span>
        <button type="button" class="icon-btn" data-theme-toggle title="Ganti Tema Tampilan">&#127769; Gelap</button>
    </div>
</header>

<div class="app-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <nav class="sidebar-nav">
            <a class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>" href="?page=dashboard">
                <span class="nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="9" rx="1.5"></rect>
                        <rect x="14" y="3" width="7" height="5" rx="1.5"></rect>
                        <rect x="14" y="12" width="7" height="9" rx="1.5"></rect>
                        <rect x="3" y="16" width="7" height="5" rx="1.5"></rect>
                    </svg>
                </span>
                <span>Dashboard</span>
            </a>
            <a class="nav-link <?= $page === 'master' ? 'active' : '' ?>" href="?page=master">
                <span class="nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </span>
                <span>Master Data</span>
            </a>
            <a class="nav-link <?= $page === 'krs' ? 'active' : '' ?>" href="?page=krs">
                <span class="nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                        <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                        <path d="m9 14 2 2 4-4"></path>
                    </svg>
                </span>
                <span>KRS &amp; Nilai</span>
            </a>
            <a class="nav-link <?= $page === 'statistik' ? 'active' : '' ?>" href="?page=statistik">
                <span class="nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 3v18h18"></path>
                        <path d="M7 16v-4"></path>
                        <path d="M12 16V8"></path>
                        <path d="M17 16v-6"></path>
                        <path d="m7 10 5-4 5 2"></path>
                    </svg>
                </span>
                <span>Statistik MK</span>
            </a>
            <a class="nav-link <?= $page === 'akademik' ? 'active' : '' ?>" href="?page=akademik">
                <span class="nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                </span>
                <span>Akademik Mhs</span>
            </a>
        </nav>
    </aside>

    <!-- Konten Utama -->
    <main class="main-content">
        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-<?= htmlspecialchars($_SESSION['flash']['type']) ?>" role="alert">
                <span><?= htmlspecialchars($_SESSION['flash']['msg']) ?></span>
                <button type="button" class="alert-close" data-alert-close aria-label="Tutup">&times;</button>
                <div class="alert-progress"></div>
            </div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <?php include "pages/{$page}.php"; ?>
    </main>
</div>

<!-- Modal Konfirmasi Global -->
<div class="modal" id="modalConfirm" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-header">
            <h5 class="modal-title">Konfirmasi</h5>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <p id="modalConfirmMessage" style="margin: 0;">Lanjutkan aksi ini?</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-modal-close>Batal</button>
            <button type="button" class="btn btn-danger btn-sm" id="modalConfirmAccept">Ya, Hapus</button>
        </div>
    </div>
</div>

</body>
</html>
