
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();
if ((current_user()['role'] ?? '') !== 'admin') { http_response_code(403); exit('Akses ditolak.'); }
if (empty($_SESSION['admin_csrf'])) $_SESSION['admin_csrf'] = bin2hex(random_bytes(24));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['admin_csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403); exit('Token keamanan tidak valid. Muat ulang halaman.');
    }
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? '');
    if ($id && $action === 'verify_seller') {
        $ownerStmt = $pdo->prepare('SELECT user_id, business_name FROM sellers WHERE id = ?');
        $ownerStmt->execute([$id]);
        $sellerOwner = $ownerStmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("UPDATE sellers SET status='verified' WHERE id=? AND status='pending'");
        $stmt->execute([$id]);
        if ($stmt->rowCount() > 0 && $sellerOwner && !empty($sellerOwner['user_id'])) {
            create_notification(
                $pdo,
                (int)$sellerOwner['user_id'],
                'Usaha berhasil diverifikasi',
                'Usaha ' . $sellerOwner['business_name'] . ' telah berhasil diverifikasi.',
                '/medan_umkm_connect/seller/dashboard.php'
            );
        }
        set_flash('Status pelaku UMKM berhasil diperbarui.');
    } elseif ($id && $action === 'approve_product') {
        $ownerStmt = $pdo->prepare(
            'SELECT s.user_id, p.name FROM products p JOIN sellers s ON s.id = p.seller_id WHERE p.id = ?'
        );
        $ownerStmt->execute([$id]);
        $productOwner = $ownerStmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("UPDATE products SET status='active' WHERE id=? AND status='pending'");
        $stmt->execute([$id]);
        if ($stmt->rowCount() > 0 && $productOwner && !empty($productOwner['user_id'])) {
            create_notification(
                $pdo,
                (int)$productOwner['user_id'],
                'Produk disetujui',
                'Produk "' . $productOwner['name'] . '" sudah aktif di katalog.',
                '/medan_umkm_connect/seller/dashboard.php'
            );
        }
        set_flash('Produk berhasil diaktifkan.');
    }
    header('Location: dashboard.php'); exit;
}

$totalSellers = (int)$pdo->query('SELECT COUNT(*) FROM sellers')->fetchColumn();
$verifiedSellers = (int)$pdo->query("SELECT COUNT(*) FROM sellers WHERE status='verified'")->fetchColumn();
$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn();
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='buyer'")->fetchColumn();
$pendingSellers = $pdo->query("SELECT id,business_name,city FROM sellers WHERE status='pending' ORDER BY created_at DESC LIMIT 8")->fetchAll();
$pendingProducts = $pdo->query("SELECT p.id,p.name,p.price,s.business_name FROM products p JOIN sellers s ON s.id=p.seller_id WHERE p.status='pending' ORDER BY p.created_at DESC LIMIT 8")->fetchAll();
$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM sellers WHERE status='pending'")->fetchColumn();
$pendingProductCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='pending'")->fetchColumn();
$regions = $pdo->query("SELECT COALESCE(NULLIF(TRIM(city),''),'Belum diisi') AS city, COUNT(*) AS total FROM sellers GROUP BY city ORDER BY total DESC LIMIT 5")->fetchAll();
$maxRegion = max(1, ...array_map(static fn($r) => (int)$r['total'], $regions));
$pageTitle = 'Admin Pusat';
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="/medan_umkm_connect/assets/admin-dashboard.css">
<main class="admin-page">
  <div class="admin-kicker"><span>♧ PORTAL PENGAWAS</span><span class="admin-live"><i></i> Database terhubung</span></div>
  <div class="admin-intro"><h1>Admin Pusat</h1><p>⌂ Pengelolaan Platform Medan UMKM Connect</p></div>

  <section class="admin-status">
    <div><small>STATUS LAYANAN DIGITAL</small><h2>Sistem Database Aktif</h2><p>Ringkasan langsung dari database lokal XAMPP</p></div>
    <span class="admin-status-pill"><i></i> Online Lokal</span>
  </section>

  <div class="admin-section-title"><div><h2>Metrik Utama Sistem</h2></div><span>Data saat halaman dimuat</span></div>
  <section class="admin-metrics">
    <div class="admin-metric"><div class="admin-metric-top"><span class="metric-icon mint">▣</span><small><?= $pendingCount ?> menunggu</small></div><strong><?= number_format($totalSellers,0,',','.') ?></strong><p>Total UMKM Terdaftar</p></div>
    <div class="admin-metric"><div class="admin-metric-top"><span class="metric-icon peach">▤</span><small><?= $pendingProductCount ?> antre</small></div><strong><?= number_format($totalProducts,0,',','.') ?></strong><p>Produk Aktif</p></div>
    <div class="admin-metric"><div class="admin-metric-top"><span class="metric-icon pale">✓</span><small>Terdaftar</small></div><strong><?= number_format($verifiedSellers,0,',','.') ?></strong><p>UMKM Terverifikasi</p></div>
    <div class="admin-metric"><div class="admin-metric-top"><span class="metric-icon lilac">♙</span><small>Akun pembeli</small></div><strong><?= number_format($totalUsers,0,',','.') ?></strong><p>Total Pengguna Pembeli</p></div>
  </section>

  <div class="admin-section-title"><h2>Pengelolaan Data Terpadu</h2><span>Aksi Utama</span></div>
  <section class="admin-actions">
    <a href="#verifikasi" class="admin-action"><span class="action-symbol orange">✿</span><span class="action-copy"><b>Verifikasi Pelaku UMKM</b><small>Kurasi kelayakan & data usaha</small></span><span class="count-tag"><?= $pendingCount ?> Perlu Ditinjau</span><span class="chevron">›</span></a>
    <a href="#pengguna" class="admin-action"><span class="action-symbol green">♙</span><span class="action-copy"><b>Kelola Pengguna & Pembeli</b><small><?= number_format($totalUsers,0,',','.') ?> akun pembeli terdaftar</small></span><span class="chevron">›</span></a>
    <a href="products.php" class="admin-action"><span class="action-symbol blue">▦</span><span class="action-copy"><b>Seluruh Katalog Produk UMKM</b><small>Kurasi produk dan status penayangan</small></span><span class="count-tag muted"><?= $pendingProductCount ?> Pending</span><span class="chevron">›</span></a>
    <a href="categories.php" class="admin-action"><span class="action-symbol green">◈</span><span class="action-copy"><b>Manajemen Kategori & Promosi</b><small>Kelola etalase dan kampanye kota</small></span><span class="chevron">›</span></a>
    <a href="payments.php" class="admin-action"><span class="action-symbol orange">Rp</span><span class="action-copy"><b>Konfirmasi Pembayaran</b><small>Periksa dan verifikasi transaksi pesanan</small></span><span class="chevron">›</span></a>
  </section>

  <div class="admin-section-title"><div><h2>Pantau Data & Laporan</h2><p>Distribusi berdasarkan data lokasi usaha yang terdaftar</p></div><span>▥</span></div>
  <section class="admin-region-card"><div class="region-header"><b>▥ Distribusi Geografis</b><small><?= $totalSellers ?> UMKM</small></div>
    <?php if (!$regions): ?><p class="admin-empty">Belum ada data wilayah.</p><?php endif; ?>
    <?php foreach ($regions as $i => $r): ?>
      <div class="region-row"><div class="region-label"><span><?= e($r['city']) ?></span><b><?= (int)$r['total'] ?> Usaha</b></div><div class="region-track"><div class="region-fill region-color-<?= $i % 4 ?>" style="width:<?= round((int)$r['total'] / $maxRegion * 100) ?>%"></div></div></div>
    <?php endforeach; ?>
    <p class="region-note">Data mengikuti kolom <code>city</code> pada tabel <code>sellers</code>, bukan koordinat GPS.</p>
  </section>

  <section class="admin-export"><div class="export-title"><span>▤</span><div><h2>Ekspor Data & Audit Wilayah</h2><p>Unduh ringkasan data UMKM untuk pemeriksaan internal.</p></div></div><a class="admin-primary" href="export.php">⇩ Unduh Laporan UMKM (CSV)</a></section>

  <div class="admin-section-title" id="verifikasi"><h2>Verifikasi Pelaku UMKM</h2><span><?= $pendingCount ?> pending</span></div>
  <section class="admin-review-list">
    <?php if (!$pendingSellers): ?><div class="admin-empty">Tidak ada pelaku UMKM yang menunggu verifikasi.</div><?php endif; ?>
    <?php foreach ($pendingSellers as $s): ?><div class="admin-review"><span class="action-symbol orange">♙</span><div class="action-copy"><b><?= e($s['business_name']) ?></b><small><?= e($s['city']) ?> · Menunggu verifikasi</small></div><form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['admin_csrf']) ?>"><input type="hidden" name="action" value="verify_seller"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="admin-small-button" type="submit">Verifikasi</button></form></div><?php endforeach; ?>
  </section>
  <div class="admin-section-title" id="produk"><h2>Verifikasi Produk</h2><span><?= $pendingProductCount ?> pending</span></div>
  <section class="admin-review-list">
    <?php if (!$pendingProducts): ?><div class="admin-empty">Tidak ada produk yang menunggu persetujuan.</div><?php endif; ?>
    <?php foreach ($pendingProducts as $p): ?><div class="admin-review"><span class="action-symbol blue">▦</span><div class="action-copy"><b><?= e($p['name']) ?></b><small><?= e($p['business_name']) ?> · <?= rupiah($p['price']) ?></small></div><form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['admin_csrf']) ?>"><input type="hidden" name="action" value="approve_product"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="admin-small-button" type="submit">Aktifkan</button></form></div><?php endforeach; ?>
  </section>
  <section class="admin-help" id="pengguna"><div class="admin-section-title"><h2>Pusat Bantuan & Kebijakan</h2><span>Admin</span></div><div class="admin-action"><span class="action-symbol blue">?</span><span class="action-copy"><b>Helpdesk Teknis Administrator</b><small>Untuk dukungan teknis, hubungi pengelola sistem.</small></span></div></section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>


