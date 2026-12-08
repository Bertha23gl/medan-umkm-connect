
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

if ((current_user()['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini khusus administrator.');
}

if (empty($_SESSION['admin_products_csrf'])) {
    $_SESSION['admin_products_csrf'] = bin2hex(random_bytes(32));
}

/* Proses tindakan admin: aktifkan, tolak, atau hapus produk. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($_SESSION['admin_products_csrf'], $token)) {
        http_response_code(403);
        exit('Token keamanan tidak valid. Muat ulang halaman.');
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? '');

    if (!$id) {
        set_flash('Produk tidak ditemukan.', 'error');
    } elseif ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE products SET status='active' WHERE id=? AND status IN ('pending','rejected')");
        $stmt->execute([$id]);
        set_flash($stmt->rowCount() ? 'Produk berhasil disetujui dan diaktifkan.' : 'Status produk tidak berubah.', $stmt->rowCount() ? 'success' : 'error');
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE products SET status='rejected' WHERE id=? AND status <> 'rejected'");
        $stmt->execute([$id]);
        set_flash($stmt->rowCount() ? 'Produk telah ditolak.' : 'Produk sudah berstatus ditolak.', $stmt->rowCount() ? 'success' : 'error');
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
        $stmt->execute([$id]);
        set_flash($stmt->rowCount() ? 'Produk berhasil dihapus.' : 'Produk tidak ditemukan.', $stmt->rowCount() ? 'success' : 'error');
    } else {
        set_flash('Tindakan tidak dikenali.', 'error');
    }

    $query = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: products.php' . ($query !== '' ? '?' . $query : ''));
    exit;
}

$q = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? 'all'));
$category = trim((string)($_GET['category'] ?? ''));

$allowedStatuses = ['all', 'pending', 'active', 'rejected'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}

$conditions = [];
$params = [];

if ($q !== '') {
    $conditions[] = '(p.name LIKE ? OR s.business_name LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($status !== 'all') {
    $conditions[] = 'p.status = ?';
    $params[] = $status;
}
if ($category !== '') {
    $conditions[] = 'p.category = ?';
    $params[] = $category;
}

$sql = "
    SELECT p.id, p.name, p.category, p.description, p.price, p.image,
           p.status, p.created_at, s.business_name, s.city
    FROM products p
    INNER JOIN sellers s ON s.id = p.seller_id
";
if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= "
    ORDER BY
      CASE p.status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 ELSE 2 END,
      p.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$counts = [
    'all' => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='pending'")->fetchColumn(),
    'active' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn(),
    'rejected' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='rejected'")->fetchColumn(),
];

$categories = $pdo->query('SELECT DISTINCT category FROM products ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Pengelolaan Katalog Produk';
require __DIR__ . '/../includes/header.php';
?>

<style>
.admin-catalog { max-width: 1240px; margin: 0 auto; padding: 28px 22px 40px; }
.admin-catalog .ac-heading { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; margin-bottom:22px; }
.admin-catalog h1 { margin:0 0 6px; font-size:clamp(25px,3vw,34px); }
.admin-catalog .ac-muted { color:#718078; margin:0; }
.admin-catalog .ac-counts { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; margin:20px 0; }
.admin-catalog .ac-stat { background:#fff; border:1px solid #e8eee9; border-radius:16px; padding:17px; box-shadow:0 4px 16px #173b2810; }
.admin-catalog .ac-stat strong { display:block; font-size:27px; margin-top:8px; color:#173b2d; }
.admin-catalog .ac-stat span { color:#718078; font-size:13px; }
.admin-catalog .ac-panel { background:#fff; border:1px solid #e8eee9; border-radius:18px; padding:18px; box-shadow:0 4px 16px #173b2810; }
.admin-catalog .ac-filters { display:grid; grid-template-columns:minmax(180px,1fr) 190px 220px auto; gap:10px; margin-bottom:16px; }
.admin-catalog .ac-filters input,.admin-catalog .ac-filters select { width:100%; min-height:42px; border:1px solid #dce5df; border-radius:10px; padding:9px 12px; background:#fff; color:#20342a; }
.admin-catalog .ac-button { border:0; border-radius:10px; padding:10px 14px; background:#087653; color:#fff; font-weight:700; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; }
.admin-catalog .ac-button.secondary { background:#edf4f0; color:#176448; }
.admin-catalog .ac-button.danger { background:#fff0ed; color:#a43b2d; }
.admin-catalog .ac-table-wrap { overflow-x:auto; }
.admin-catalog table { width:100%; border-collapse:collapse; min-width:790px; }
.admin-catalog th,.admin-catalog td { padding:13px 11px; border-bottom:1px solid #edf1ee; text-align:left; vertical-align:middle; font-size:13px; }
.admin-catalog th { color:#65746b; font-weight:700; background:#f8faf8; }
.admin-catalog .ac-product { display:flex; align-items:center; gap:11px; min-width:230px; }
.admin-catalog .ac-product img,.admin-catalog .ac-placeholder { width:58px; height:58px; border-radius:11px; object-fit:cover; background:#edf4ef; flex:0 0 58px; }
.admin-catalog .ac-placeholder { display:grid; place-items:center; color:#087653; font-size:23px; font-weight:800; }
.admin-catalog .ac-product b { display:block; color:#20342a; margin-bottom:4px; }
.admin-catalog .ac-product small { color:#718078; }
.admin-catalog .ac-status { display:inline-block; padding:5px 9px; border-radius:20px; font-size:11px; font-weight:700; white-space:nowrap; }
.admin-catalog .st-pending { color:#94600b; background:#fff3d8; }
.admin-catalog .st-active { color:#08734f; background:#e2f6ed; }
.admin-catalog .st-rejected { color:#a43b2d; background:#ffebe8; }
.admin-catalog .ac-actions { display:flex; flex-wrap:wrap; gap:6px; }
.admin-catalog .ac-actions form { margin:0; }
.admin-catalog .ac-actions button { font-size:11px; padding:8px 9px; }
.admin-catalog .ac-empty { padding:30px 12px; text-align:center; color:#718078; }
.admin-catalog .ac-result { color:#718078; font-size:13px; margin:0 0 12px; }
@media(max-width:760px) {
 .admin-catalog { padding:20px 13px 30px; }
 .admin-catalog .ac-heading { align-items:flex-start; flex-direction:column; }
 .admin-catalog .ac-counts { grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px; }
 .admin-catalog .ac-stat { padding:13px; }
 .admin-catalog .ac-stat strong { font-size:23px; }
 .admin-catalog .ac-filters { grid-template-columns:1fr 1fr; }
 .admin-catalog .ac-filters input { grid-column:1/-1; }
 .admin-catalog .ac-filters .ac-button { min-height:42px; }
}
</style>

<main class="admin-catalog">
    <div class="ac-heading">
        <div>
            <p class="ac-muted">PORTAL ADMINISTRATOR · MANAJEMEN PRODUK</p>
            <h1>Pengelolaan Katalog Produk</h1>
            <p class="ac-muted">Tinjau, setujui, dan kelola seluruh produk yang didaftarkan pelaku UMKM.</p>
        </div>
        <a class="ac-button secondary" href="dashboard.php">← Dashboard Admin</a>
    </div>

    <section class="ac-counts" aria-label="Ringkasan produk">
        <div class="ac-stat"><span>Seluruh Produk</span><strong><?= number_format($counts['all'], 0, ',', '.') ?></strong></div>
        <div class="ac-stat"><span>Menunggu Verifikasi</span><strong><?= number_format($counts['pending'], 0, ',', '.') ?></strong></div>
        <div class="ac-stat"><span>Produk Aktif</span><strong><?= number_format($counts['active'], 0, ',', '.') ?></strong></div>
        <div class="ac-stat"><span>Produk Ditolak</span><strong><?= number_format($counts['rejected'], 0, ',', '.') ?></strong></div>
    </section>

    <section class="ac-panel">
        <form class="ac-filters" method="get">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama produk atau nama UMKM...">
            <select name="status" aria-label="Filter status">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Semua status</option>
                <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Menunggu</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
            </select>
            <select name="category" aria-label="Filter kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $itemCategory): ?>
                    <option value="<?= e($itemCategory) ?>" <?= $category === $itemCategory ? 'selected' : '' ?>>
                        <?= e($itemCategory) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="ac-button" type="submit">Terapkan</button>
        </form>

        <p class="ac-result">Menampilkan <?= count($products) ?> produk sesuai filter.</p>

        <div class="ac-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Pelaku UMKM</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Tindakan Admin</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$products): ?>
                    <tr><td colspan="6" class="ac-empty">Belum ada produk yang cocok dengan pencarian atau filter ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <?php
                        $statusClass = 'st-' . $product['status'];
                        $statusLabel = [
                            'pending' => 'Menunggu',
                            'active' => 'Aktif',
                            'rejected' => 'Ditolak',
                        ][$product['status']] ?? $product['status'];
                        ?>
                        <tr>
                            <td>
                                <div class="ac-product">
                                    <?php if (!empty($product['image'])): ?>
                                        <img src="/medan_umkm_connect/uploads/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
                                    <?php else: ?>
                                        <div class="ac-placeholder"><?= e(mb_substr($product['name'], 0, 1, 'UTF-8')) ?></div>
                                    <?php endif; ?>
                                    <div>
                                        <b><?= e($product['name']) ?></b>
                                        <small><?= e($product['city'] ?? 'Medan') ?> · #<?= (int)$product['id'] ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($product['business_name']) ?></td>
                            <td><?= e($product['category']) ?></td>
                            <td><?= rupiah($product['price']) ?></td>
                            <td><span class="ac-status <?= e($statusClass) ?>"><?= e($statusLabel) ?></span></td>
                            <td>
                                <div class="ac-actions">
                                    <?php if ($product['status'] !== 'active'): ?>
                                        <form method="post" onsubmit="return confirm('Setujui dan aktifkan produk ini?')">
                                            <input type="hidden" name="csrf" value="<?= e($_SESSION['admin_products_csrf']) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button class="ac-button" type="submit">Setujui</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($product['status'] !== 'rejected'): ?>
                                        <form method="post" onsubmit="return confirm('Tolak produk ini?')">
                                            <input type="hidden" name="csrf" value="<?= e($_SESSION['admin_products_csrf']) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button class="ac-button secondary" type="submit">Tolak</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" onsubmit="return confirm('Hapus produk ini secara permanen? Tindakan ini tidak dapat dibatalkan.')">
                                        <input type="hidden" name="csrf" value="<?= e($_SESSION['admin_products_csrf']) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button class="ac-button danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

