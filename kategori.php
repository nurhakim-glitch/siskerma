<?php
$page = 'Kategori Kerjasama';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $nama = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    if ($nama === '') { flash('error', 'Nama kategori wajib diisi.'); header('Location: kategori.php'); exit; }
    if ($action === 'edit' && $id) {
        $pdo->prepare('UPDATE kategori SET nama=?, deskripsi=? WHERE id=?')->execute([$nama, $deskripsi, $id]);
        flash('success', 'Kategori diperbarui.');
    } else {
        $pdo->prepare('INSERT INTO kategori (nama, deskripsi) VALUES (?,?)')->execute([$nama, $deskripsi]);
        flash('success', 'Kategori ditambahkan.');
    }
    header('Location: kategori.php');
    exit;
}

if ($action === 'delete' && $id) {
    $pdo->prepare('DELETE FROM kategori WHERE id = ?')->execute([$id]);
    flash('success', 'Kategori dihapus.');
    header('Location: kategori.php');
    exit;
}

$edit = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM kategori WHERE id = ?');
    $stmt->execute([$id]);
    $edit = $stmt->fetch();
}

$list = $pdo->query('SELECT k.*, (SELECT COUNT(*) FROM kerjasama WHERE kategori_id=k.id) AS jml FROM kategori k ORDER BY k.nama')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="form-row">
    <div class="card">
        <div class="card-header"><h2><?= $edit ? 'Edit' : 'Tambah' ?> Kategori</h2></div>
        <div class="card-body">
            <form method="POST" action="kategori.php<?= $edit ? '?action=edit&id=' . (int)$edit['id'] : '' ?>">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <div class="form-group"><label>Nama *</label><input type="text" name="nama" required value="<?= e($edit['nama'] ?? '') ?>"></div>
                <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" rows="3"><?= e($edit['deskripsi'] ?? '') ?></textarea></div>
                <button type="submit" class="btn btn-primary">Simpan</button>
                <?php if ($edit): ?><a href="kategori.php" class="btn btn-secondary">Batal</a><?php endif; ?>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2>Daftar Kategori (<?= count($list) ?>)</h2></div>
        <div class="card-body">
            <div class="table-wrap">
            <table>
                <thead><tr><th>Nama</th><th>Deskripsi</th><th class="text-right">Dipakai</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php if (!$list): ?><tr><td colspan="4" class="text-muted">Belum ada kategori.</td></tr><?php endif; ?>
                    <?php foreach ($list as $k): ?>
                    <tr>
                        <td><strong><?= e($k['nama']) ?></strong></td>
                        <td><small><?= e($k['deskripsi']) ?></small></td>
                        <td class="text-right"><?= (int)$k['jml'] ?></td>
                        <td class="actions">
                            <a href="kategori.php?action=edit&id=<?= (int)$k['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                            <a href="kategori.php?action=delete&id=<?= (int)$k['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
