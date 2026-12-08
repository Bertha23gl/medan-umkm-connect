

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Proteksi halaman khusus administrator
$user = current_user();

if (!$user || ($user['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$pageTitle = 'Beranda Admin';
require __DIR__ . '/../includes/header.php';
?>

<style>
/* =========================================
   BERANDA ADMIN - MEDAN UMKM CONNECT
   Mengikuti tema utama website
========================================= */

.admin-home {
    width: min(1180px, calc(100% - 40px));
    margin: 28px auto 45px;
    min-height: 58vh;
}

.admin-heading {
    margin-bottom: 22px;
}

.admin-heading .admin-label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: #e5f5ed;
    color: #087653;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .04em;
}

.admin-heading h1 {
    font: 800 28px 'Plus Jakarta Sans', sans-serif;
    margin: 12px 0 5px;
    color: var(--ink);
}

.admin-heading p {
    color: var(--muted);
    margin: 0;
    font-size: 13px;
}

.admin-welcome {
    padding: 23px;
    border-radius: 17px;
    background: linear-gradient(115deg, #087653, #07966b);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 27px;
    box-shadow: 0 7px 18px #08765318;
}

.admin-welcome small {
    color: #c9ebdc;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .08em;
}

.admin-welcome h2 {
    font: 800 22px 'Plus Jakarta Sans', sans-serif;
    margin: 7px 0;
}

.admin-welcome p {
    color: #e0f2e9;
    margin: 0;
    font-size: 12px;
}

.admin-welcome-icon {
    width: 58px;
    height: 58px;
    border-radius: 16px;
    background: #ffffff20;
    display: grid;
    place-items: center;
    font-size: 29px;
    flex: none;
}

.admin-section-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}

.admin-section-title h2 {
    font: 800 19px 'Plus Jakarta Sans', sans-serif;
    margin: 0;
}

.admin-section-title span {
    color: var(--green);
    font-size: 11px;
    font-weight: 700;
}

.admin-menu-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.admin-menu-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: white;
    border: 1px solid var(--line);
    border-radius: 16px;
    text-decoration: none;
    color: var(--ink);
    box-shadow: 0 4px 15px #17251f06;
    transition: .2s ease;
}

.admin-menu-card:hover {
    transform: translateY(-3px);
    border-color: #b8ddca;
    box-shadow: 0 8px 20px #08765312;
}

.admin-menu-icon {
    width: 49px;
    height: 49px;
    flex: none;
    border-radius: 14px;
    display: grid;
    place-items: center;
    font-size: 23px;
}

.admin-menu-icon.green {
    background: #e3f6ec;
    color: #087653;
}

.admin-menu-icon.orange {
    background: #fff0df;
    color: #b45a20;
}

.admin-menu-icon.purple {
    background: #eeedff;
    color: #6655a4;
}

.admin-menu-icon.blue {
    background: #e7f0ff;
    color: #426caa;
}

.admin-menu-content {
    flex: 1;
    min-width: 0;
}

.admin-menu-content h3 {
    font: 800 14px 'Plus Jakarta Sans', sans-serif;
    margin: 0 0 5px;
}

.admin-menu-content p {
    color: var(--muted);
    font-size: 11px;
    margin: 0;
    line-height: 1.5;
}

.admin-menu-arrow {
    color: #98a69e;
    font-size: 23px;
}

.admin-help {
    margin-top: 25px;
    padding: 17px 20px;
    background: #edf0ff;
    border: 1px solid #e7e9fa;
    border-radius: 15px;
    display: flex;
    align-items: center;
    gap: 13px;
}

.admin-help-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: #fff;
    color: #6655a4;
    display: grid;
    place-items: center;
    font-size: 20px;
    flex: none;
}

.admin-help b {
    display: block;
    font-size: 12px;
    margin-bottom: 4px;
}

.admin-help p {
    font-size: 10px;
    color: var(--muted);
    margin: 0;
}

@media(max-width:760px) {
    .admin-home {
        width: calc(100% - 28px);
        margin: 17px auto 30px;
    }

    .admin-heading h1 {
        font-size: 23px;
    }

    .admin-welcome {
        padding: 17px;
        border-radius: 14px;
    }

    .admin-welcome h2 {
        font-size: 18px;
    }

    .admin-welcome-icon {
        width: 45px;
        height: 45px;
        font-size: 23px;
    }

    .admin-menu-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }

    .admin-menu-card {
        padding: 15px;
        gap: 12px;
    }

    .admin-menu-icon {
        width: 43px;
        height: 43px;
        font-size: 20px;
    }

    .admin-menu-content h3 {
        font-size: 12px;
    }

    .admin-section-title h2 {
        font-size: 16px;
    }

    .admin-help {
        margin-bottom: 15px;
    }
}
</style>

<main class="admin-home">

    <!-- Judul halaman -->
    <div class="admin-heading">
        <span class="admin-label">▣ PORTAL ADMINISTRATOR</span>
        <h1>Beranda Admin</h1>
        <p>Selamat datang di pusat pengelolaan Medan UMKM Connect.</p>
    </div>

    <!-- Sambutan admin -->
    <section class="admin-welcome">
        <div>
            <small>PENGELOLAAN PLATFORM</small>
            <h2>Halo, <?= e($user['name'] ?? 'Administrator') ?>!</h2>
            <p>Kelola layanan, produk, kategori, dan pengaduan UMKM Kota Medan.</p>
        </div>
        <div class="admin-welcome-icon">♙</div>
    </section>

    <!-- Menu administrasi -->
    <div class="admin-section-title">
        <h2>Menu Pengelolaan</h2>
        <span>4 Fitur Utama</span>
    </div>

    <section class="admin-menu-grid">

        <!-- Dashboard -->
        <a href="dashboard.php" class="admin-menu-card">
            <div class="admin-menu-icon green">▦</div>
            <div class="admin-menu-content">
                <h3>Dashboard Admin</h3>
                <p>Statistik, pemantauan, dan pengelolaan sistem.</p>
            </div>
            <span class="admin-menu-arrow">›</span>
        </a>

        <!-- Kategori dan promosi -->
        <a href="categories.php" class="admin-menu-card">
            <div class="admin-menu-icon orange">▤</div>
            <div class="admin-menu-content">
                <h3>Kategori dan Promosi</h3>
                <p>Kelola kategori produk dan promosi UMKM.</p>
            </div>
            <span class="admin-menu-arrow">›</span>
        </a>

        <!-- Pengaduan -->
        <a href="complaints.php" class="admin-menu-card">
            <div class="admin-menu-icon purple">✉</div>
            <div class="admin-menu-content">
                <h3>Pusat Pengaduan</h3>
                <p>Pantau laporan dan keluhan dari UMKM maupun pelanggan.</p>
            </div>
            <span class="admin-menu-arrow">›</span>
        </a>

        <!-- Katalog -->
        <a href="../catalog.php" class="admin-menu-card">
            <div class="admin-menu-icon blue">▦</div>
            <div class="admin-menu-content">
                <h3>Katalog Produk</h3>
                <p>Lihat produk yang tersedia di platform.</p>
            </div>
            <span class="admin-menu-arrow">›</span>
        </a>

    </section>

    <!-- Bantuan -->
    <section class="admin-help">
        <div class="admin-help-icon">?</div>
        <div>
            <b>Pusat Bantuan Administrator</b>
            <p>Pastikan pengelolaan dan pengawasan platform berjalan dengan baik.</p>
        </div>
    </section>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

