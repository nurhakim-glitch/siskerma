<?php
$page = 'Manajemen Mitra';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $data = [
        'nama'        => trim($_POST['nama'] ?? ''),
        'jenis'       => $_POST['jenis'] ?? 'Lainnya',
        'alamat'      => trim($_POST['alamat'] ?? ''),
        'kota'        => trim($_POST['kota'] ?? ''),
        'provinsi'    => trim($_POST['provinsi'] ?? ''),
        'negara'      => trim($_POST['negara'] ?? 'Indonesia'),
        'telepon'     => trim($_POST['telepon'] ?? ''),
        'email'       => trim($_POST['email'] ?? ''),
        'website'     => trim($_POST['website'] ?? ''),
        'pic_nama'    => trim($_POST['pic_nama'] ?? ''),
        'pic_jabatan' => trim($_POST['pic_jabatan'] ?? ''),
    ];

    if ($data['nama'] === '') {
        flash('error', 'Nama mitra wajib diisi.');
        header('Location: mitra.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
        exit;
    }

    if ($action === 'edit' && $id) {
        $sql = 'UPDATE mitra SET nama=?, jenis=?, alamat=?, kota=?, provinsi=?, negara=?, telepon=?, email=?, website=?, pic_nama=?, pic_jabatan=? WHERE id=?';
        $pdo->prepare($sql)->execute([...array_values($data), $id]);
        flash('success', 'Mitra berhasil diperbarui.');
    } else {
        $sql = 'INSERT INTO mitra (nama, jenis, alamat, kota, provinsi, negara, telepon, email, website, pic_nama, pic_jabatan) VALUES (?,?,?,?,?,?,?,?,?,?,?)';
        $pdo->prepare($sql)->execute(array_values($data));
        flash('success', 'Mitra berhasil ditambahkan.');
    }
    header('Location: mitra.php');
    exit;
}

if ($action === 'delete' && $id) {
    try {
        $pdo->prepare('DELETE FROM mitra WHERE id = ?')->execute([$id]);
        flash('success', 'Mitra berhasil dihapus.');
    } catch (PDOException $e) {
        flash('error', 'Mitra tidak dapat dihapus karena masih memiliki data kerjasama.');
    }
    header('Location: mitra.php');
    exit;
}

$mitra = null;
if (in_array($action, ['edit', 'view'], true) && $id) {
    $stmt = $pdo->prepare('SELECT * FROM mitra WHERE id = ?');
    $stmt->execute([$id]);
    $mitra = $stmt->fetch();
    if (!$mitra) { flash('error', 'Mitra tidak ditemukan.'); header('Location: mitra.php'); exit; }
}

$jenis_opts = ['Perguruan Tinggi','Pemerintah','Swasta','BUMN','LSM','Internasional','Lainnya'];
include __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <div class="card">
        <div class="card-header"><h2><?= $action === 'edit' ? 'Edit' : 'Tambah' ?> Mitra</h2><a href="mitra.php" class="btn btn-sm btn-secondary">Kembali</a></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Mitra *</label>
                        <input type="text" name="nama" required value="<?= e($mitra['nama'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Jenis Lembaga</label>
                        <select name="jenis">
                            <?php foreach ($jenis_opts as $j): ?>
                                <option value="<?= e($j) ?>" <?= ($mitra['jenis'] ?? '') === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" rows="2"><?= e($mitra['alamat'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Kota</label><input type="text" name="kota" value="<?= e($mitra['kota'] ?? '') ?>"></div>
                    <div class="form-group"><label>Provinsi</label><input type="text" name="provinsi" value="<?= e($mitra['provinsi'] ?? '') ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Negara</label><input type="text" name="negara" value="<?= e($mitra['negara'] ?? 'Indonesia') ?>"></div>
                    <div class="form-group"><label>Telepon</label><input type="text" name="telepon" value="<?= e($mitra['telepon'] ?? '') ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= e($mitra['email'] ?? '') ?>"></div>
                    <div class="form-group"><label>Website</label><input type="text" name="website" value="<?= e($mitra['website'] ?? '') ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>PIC (Nama)</label><input type="text" name="pic_nama" value="<?= e($mitra['pic_nama'] ?? '') ?>"></div>
                    <div class="form-group"><label>PIC (Jabatan)</label><input type="text" name="pic_jabatan" value="<?= e($mitra['pic_jabatan'] ?? '') ?>"></div>
                </div>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </form>
        </div>
    </div>
<?php else:
    $q = trim($_GET['q'] ?? '');
    if ($q !== '') {
        $stmt = $pdo->prepare('SELECT * FROM mitra WHERE nama LIKE ? OR kota LIKE ? ORDER BY nama');
        $stmt->execute(["%$q%", "%$q%"]);
    } else {
        $stmt = $pdo->query('SELECT * FROM mitra ORDER BY nama');
    }
    $list = $stmt->fetchAll();
?>
    <div class="card">
        <div class="card-header"><h2>Daftar Mitra (<?= count($list) ?>)</h2><a href="mitra.php?action=create" class="btn btn-primary btn-sm">+ Tambah Mitra</a></div>
        <div class="card-body">
            <form method="GET" class="search-bar"><input type="text" name="q" placeholder="Cari nama / kota..." value="<?= e($q) ?>"><button class="btn btn-secondary btn-sm">Cari</button></form>
            <div class="table-wrap">
            <table>
                <thead><tr><th>Nama</th><th>Jenis</th><th>Kota</th><th>PIC</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php if (!$list): ?>
                        <tr><td colspan="5" class="text-muted">Belum ada data mitra.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($list as $m): ?>
                    <tr>
                        <td><strong><?= e($m['nama']) ?></strong><br><small class="text-muted"><?= e($m['email']) ?></small></td>
                        <td><span class="badge badge-info"><?= e($m['jenis']) ?></span></td>
                        <td><?= e($m['kota']) ?></td>
                        <td><?= e($m['pic_nama']) ?><br><small class="text-muted"><?= e($m['pic_jabatan']) ?></small></td>
                        <td class="actions">
                            <a href="mitra.php?action=edit&id=<?= (int)$m['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                            <a href="mitra.php?action=delete&id=<?= (int)$m['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus mitra ini?')">Hapus</a>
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
