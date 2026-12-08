
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_login();
$user = current_user();
if (($user['role'] ?? '') !== 'seller') {
    http_response_code(403);
    exit('Halaman khusus pelaku UMKM.');
}

$sellerStmt = $pdo->prepare('SELECT id, business_name FROM sellers WHERE user_id = ? LIMIT 1');
$sellerStmt->execute([(int)$user['id']]);
$seller = $sellerStmt->fetch(PDO::FETCH_ASSOC);
if (!$seller) exit('Profil UMKM tidak ditemukan.');
$sellerId = (int)$seller['id'];

if (empty($_SESSION['seller_orders_csrf'])) {
    $_SESSION['seller_orders_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['seller_orders_csrf'];
$allowedTransitions = [
    'pending' => ['confirmed'],
    'confirmed' => ['processing'],
    'processing' => ['shipped'],
    'shipped' => ['delivered'],
    'delivered' => [],
    'completed' => [],
    'cancelled' => []
];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Token keamanan tidak valid. Muat ulang halaman.');
    }
    $sellerOrderId = filter_var($_POST['seller_order_id'] ?? null, FILTER_VALIDATE_INT);
    $newStatus = (string)($_POST['status'] ?? '');
    $trackingNumber = trim((string)($_POST['tracking_number'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));

    if (!$sellerOrderId || !in_array($newStatus, ['confirmed','processing','shipped','delivered'], true)) {
        $error = 'Data pembaruan pesanan tidak valid.';
    } else {
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare(
                'SELECT so.id, so.status, so.order_id, o.user_id, o.order_number
                 FROM seller_orders so
                 INNER JOIN orders o ON o.id = so.order_id
                 WHERE so.id = ? AND so.seller_id = ? FOR UPDATE'
            );
            $lock->execute([$sellerOrderId, $sellerId]);
            $current = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$current) throw new RuntimeException('Pesanan tidak ditemukan atau bukan milik toko kamu.');
            $validNext = $allowedTransitions[$current['status']] ?? [];
            if (!in_array($newStatus, $validNext, true)) {
                throw new RuntimeException('Perubahan status tidak sesuai urutan proses pesanan.');
            }
            if ($newStatus === 'shipped' && $trackingNumber === '') {
                throw new RuntimeException('Nomor resi wajib diisi sebelum pesanan ditandai dikirim.');
            }
            if (mb_strlen($trackingNumber) > 100) throw new RuntimeException('Nomor resi maksimal 100 karakter.');
            if (mb_strlen($notes) > 2000) throw new RuntimeException('Catatan maksimal 2.000 karakter.');

            $update = $pdo->prepare(
                'UPDATE seller_orders SET status = ?, tracking_number = ?, notes = ? WHERE id = ? AND seller_id = ?'
            );
            $update->execute([
                $newStatus,
                $trackingNumber !== '' ? $trackingNumber : null,
                $notes !== '' ? $notes : null,
                $sellerOrderId,
                $sellerId
            ]);

            // Status pesanan utama diringkas dari seluruh sub-pesanan UMKM.
            $summary = $pdo->prepare(
                "SELECT
                    SUM(status = 'cancelled') AS cancelled_count,
                    SUM(status = 'completed') AS completed_count,
                    SUM(status = 'delivered') AS delivered_count,
                    SUM(status = 'shipped') AS shipped_count,
                    SUM(status = 'processing') AS processing_count,
                    SUM(status = 'confirmed') AS confirmed_count,
                    COUNT(*) AS total_count
                 FROM seller_orders WHERE order_id = ?"
            );
            $summary->execute([(int)$current['order_id']]);
            $counts = $summary->fetch(PDO::FETCH_ASSOC);
            $parentStatus = 'pending';
            if ((int)$counts['total_count'] > 0 && (int)$counts['cancelled_count'] === (int)$counts['total_count']) {
                $parentStatus = 'cancelled';
            } elseif ((int)$counts['completed_count'] === (int)$counts['total_count']) {
                $parentStatus = 'completed';
            } elseif ((int)$counts['shipped_count'] > 0 || (int)$counts['delivered_count'] > 0) {
                $parentStatus = 'shipped';
            } elseif ((int)$counts['processing_count'] > 0) {
                $parentStatus = 'processing';
            } elseif ((int)$counts['confirmed_count'] > 0) {
                $parentStatus = 'confirmed';
            }
            $parent = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $parent->execute([$parentStatus, (int)$current['order_id']]);
            $pdo->commit();
            $message = 'Status pesanan berhasil diperbarui.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e instanceof RuntimeException ? $e->getMessage() : 'Terjadi kesalahan saat memperbarui pesanan.';
        }
    }
}

$list = $pdo->prepare(
    'SELECT so.id AS seller_order_id, so.order_id, so.seller_name, so.subtotal, so.shipping_cost,
            so.status, so.tracking_number, so.notes, so.created_at,
            o.order_number, o.recipient_name, o.recipient_phone, o.shipping_address, o.payment_status,
            (SELECT GROUP_CONCAT(CONCAT(oi.product_name, " × ", oi.quantity) SEPARATOR ", ")
             FROM order_items oi WHERE oi.seller_order_id = so.id) AS item_summary
     FROM seller_orders so
     INNER JOIN orders o ON o.id = so.order_id
     WHERE so.seller_id = ?
     ORDER BY so.created_at DESC'
);
$list->execute([$sellerId]);
$orders = $list->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Pesanan Masuk UMKM';
require __DIR__ . '/../includes/header.php';
function seller_order_status_label(string $status): string {
    $labels = ['pending'=>'Menunggu konfirmasi','confirmed'=>'Dikonfirmasi','processing'=>'Sedang diproses','shipped'=>'Dalam pengiriman','delivered'=>'Sudah diterima','completed'=>'Selesai','cancelled'=>'Dibatalkan'];
    return $labels[$status] ?? ucfirst($status);
}
?>
<main class="container" style="padding:28px 0;min-height:70vh">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <div><h1>Pesanan Masuk</h1><p><?= e($seller['business_name']) ?> · Kelola pesanan khusus toko kamu</p></div>
        <a class="btn" href="dashboard.php">Kembali ke Dashboard</a>
    </div>
    <?php if ($message): ?><div class="alert success" role="status"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if (!$orders): ?>
        <div class="auth-card" style="margin-top:20px"><p>Belum ada pesanan untuk toko kamu.</p></div>
    <?php else: ?>
        <div style="display:grid;gap:18px;margin-top:20px">
        <?php foreach ($orders as $order): ?>
            <section class="auth-card" style="max-width:none;padding:20px">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                    <div><h2 style="margin:0 0 6px">Pesanan <?= e($order['order_number']) ?></h2><small>Dibuat: <?= e($order['created_at']) ?></small></div>
                    <strong><?= e(seller_order_status_label($order['status'])) ?></strong>
                </div>
                <hr>
                <p><b>Produk:</b> <?= e($order['item_summary'] ?: '-') ?></p>
                <p><b>Penerima:</b> <?= e($order['recipient_name']) ?> · <?= e($order['recipient_phone']) ?></p>
                <p><b>Alamat:</b> <?= nl2br(e($order['shipping_address'])) ?></p>
                <p><b>Pembayaran:</b> <?= e($order['payment_status']) ?></p>
                <p><b>Subtotal toko:</b> <?= function_exists('rupiah') ? rupiah($order['subtotal']) : 'Rp '.number_format((float)$order['subtotal'],0,',','.') ?></p>
                <?php if ($order['tracking_number']): ?><p><b>Nomor resi:</b> <?= e($order['tracking_number']) ?></p><?php endif; ?>
                <?php if ($order['notes']): ?><p><b>Catatan pengiriman:</b> <?= nl2br(e($order['notes'])) ?></p><?php endif; ?>
                <?php $nextStatuses = $allowedTransitions[$order['status']] ?? []; ?>
                <?php if ($nextStatuses): ?>
                    <form method="post" style="display:grid;gap:10px;margin-top:16px">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="seller_order_id" value="<?= (int)$order['seller_order_id'] ?>">
                        <label for="status-<?= (int)$order['seller_order_id'] ?>">Perbarui status</label>
                        <select id="status-<?= (int)$order['seller_order_id'] ?>" name="status" required>
                            <option value="">Pilih status berikutnya</option>
                            <?php foreach ($nextStatuses as $status): ?><option value="<?= e($status) ?>"><?= e(seller_order_status_label($status)) ?></option><?php endforeach; ?>
                        </select>
                        <label for="resi-<?= (int)$order['seller_order_id'] ?>">Nomor resi (wajib saat status Dalam pengiriman)</label>
                        <input id="resi-<?= (int)$order['seller_order_id'] ?>" name="tracking_number" maxlength="100" value="<?= e($order['tracking_number'] ?? '') ?>" placeholder="Masukkan nomor resi">
                        <label for="notes-<?= (int)$order['seller_order_id'] ?>">Catatan untuk pembeli</label>
                        <textarea id="notes-<?= (int)$order['seller_order_id'] ?>" name="notes" rows="2" maxlength="2000" placeholder="Contoh: Pesanan diserahkan ke kurir"><?= e($order['notes'] ?? '') ?></textarea>
                        <button class="btn green" type="submit">Simpan Perubahan</button>
                    </form>
                <?php else: ?><p><b>Status akhir:</b> Tidak ada pembaruan lanjutan yang dapat dilakukan oleh toko.</p><?php endif; ?>
            </section>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

