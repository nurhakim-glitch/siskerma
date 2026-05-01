<?php
$page = 'Manajemen User';
require_once __DIR__ . '/includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim($_POST['username'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $role     = $_POST['role'] ?? 'operator';
    $password = $_POST['password'] ?? '';

    if ($username === '' || $nama === '') { flash('error', 'Username & nama wajib diisi.'); header('Location: users.php'); exit; }
    if (!in_array($role, ['admin', 'operator'], true)) $role = 'operator';

    if ($action === 'edit' && $id) {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare('UPDATE users SET username=?, nama=?, email=?, role=?, password=? WHERE id=?')
                ->execute([$username, $nama, $email, $role, $hash, $id]);
        } else {
            $pdo->prepare('UPDATE users SET username=?, nama=?, email=?, role=? WHERE id=?')
                ->execute([$username, $nama, $email, $role, $id]);
        }
        flash('success', 'User diperbarui.');
    } else {
        if ($password === '') { flash('error', 'Password wajib diisi.'); header('Location: users.php?action=create'); exit; }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        try {
            $pdo->prepare('INSERT INTO users (username, nama, email, role, password) VALUES (?,?,?,?,?)')
                ->execute([$username, $nama, $email, $role, $hash]);
            flash('success', 'User ditambahkan.');
        } catch (PDOException $e) {
            flash('error', 'Username sudah dipakai.');
            header('Location: users.php?action=create');
            exit;
        }
    }
    header('Location: users.php');
    exit;
}

if ($action === 'delete' && $id) {
    if ($id == ($_SESSION['user_id'] ?? 0)) {
        flash('error', 'Tidak bisa menghapus akun sendiri.');
    } else {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        flash('success', 'User dihapus.');
    }
    header('Location: users.php');
    exit;
}

$edit = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $edit = $stmt->fetch();
}

$list = $pdo->query('SELECT * FROM users ORDER BY username')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<?php if ($action === 'create' || $action === 'edit'): ?>
    <div class="card">
        <div class="card-header"><h2><?= $edit ? 'Edit' : 'Tambah' ?> User</h2><a href="users.php" class="btn btn-sm btn-secondary">Kembali</a></div>
        <div class="card-body">
            <form method="POST" action="users.php<?= $edit ? '?action=edit&id=' . (int)$edit['id'] : '?action=create' ?>">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <div class="form-row">
                    <div class="form-group"><label>Username *</label><input type="text" name="username" required value="<?= e($edit['username'] ?? '') ?>"></div>
                    <div class="form-group"><label>Nama Lengkap *</label><input type="text" name="nama" required value="<?= e($edit['nama'] ?? '') ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></div>
                    <div class="form-group"><label>Role</label><select name="role"><option value="operator" <?= ($edit['role'] ?? '') === 'operator' ? 'selected' : '' ?>>Operator</option><option value="admin" <?= ($edit['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option></select></div>
                </div>
                <div class="form-group"><label>Password <?= $edit ? '(kosongkan jika tidak diubah)' : '*' ?></label><input type="password" name="password" <?= $edit ? '' : 'required' ?>></div>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-header"><h2>Daftar User (<?= count($list) ?>)</h2><a href="users.php?action=create" class="btn btn-primary btn-sm">+ Tambah User</a></div>
        <div class="card-body">
            <div class="table-wrap">
            <table>
                <thead><tr><th>Username</th><th>Nama</th><th>Email</th><th>Role</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($list as $u): ?>
                    <tr>
                        <td><strong><?= e($u['username']) ?></strong></td>
                        <td><?= e($u['nama']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-warning' : 'badge-info' ?>"><?= e($u['role']) ?></span></td>
                        <td class="actions">
                            <a href="users.php?action=edit&id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                            <?php if ($u['id'] != ($_SESSION['user_id'] ?? 0)): ?>
                                <a href="users.php?action=delete&id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus user ini?')">Hapus</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
