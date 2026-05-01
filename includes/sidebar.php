<?php
$current = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'operator';
?>
<aside class="sidebar">
    <div class="brand">
        <h2>SISKERMA</h2>
        <small>Sistem Informasi Kerjasama</small>
    </div>
    <nav>
        <a href="dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
        <a href="kerjasama.php" class="<?= $current === 'kerjasama.php' ? 'active' : '' ?>">Kerjasama</a>
        <a href="mitra.php" class="<?= $current === 'mitra.php' ? 'active' : '' ?>">Mitra</a>
        <a href="kategori.php" class="<?= $current === 'kategori.php' ? 'active' : '' ?>">Kategori</a>
        <?php if ($role === 'admin'): ?>
            <a href="users.php" class="<?= $current === 'users.php' ? 'active' : '' ?>">Manajemen User</a>
        <?php endif; ?>
    </nav>
</aside>
