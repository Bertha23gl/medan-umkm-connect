

<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = $pdo->prepare(
        "SELECT * FROM users WHERE email = ? AND role = 'admin'"
    );

    $st->execute([$email]);
    $u = $st->fetch();

    // Login menggunakan password teks biasa
    if ($u && $password === $u['password']) {

        unset($u['password']);

        $_SESSION['user'] = $u;

        header('Location: dashboard.php');
        exit;
    }

    set_flash('Login admin gagal. Periksa email dan kata sandi.', 'error');
}

$pageTitle = 'Admin';
require __DIR__.'/../includes/header.php';
?>

<main class="auth-wrap">
    <form class="auth-card" method="post">

        <a href="../index.php">← Beranda</a>

        <h1>Admin</h1>
        <p>Masuk untuk mengelola produk dan verifikasi UMKM.</p>

        <label>Email admin</label>
        <input type="email" name="email" required>

        <label>Kata sandi</label>
        <input type="password" name="password" required>

        <button type="submit" class="btn green full">
            Masuk Admin
        </button>

    </form>
</main>

<?php require __DIR__.'/../includes/footer.php'; ?>

