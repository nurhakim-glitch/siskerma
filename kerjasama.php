<?php
$page = 'Manajemen Kerjasama';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$user = currentUser();

function handleUpload($existing = null) {
    if (empty($_FILES['file_dokumen']['name'])) return $existing;
    $f = $_FILES['file_dokumen'];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'Gagal upload file (kode: ' . $f['error'] . ').');
        return $existing;
    }
    if ($f['size'] > 10 * 1024 * 1024) { flash('error', 'Ukuran file maksimal 10MB.'); return $existing; }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf', 'doc', 'docx'];
    if (!in_array($ext, $allowed, true)) { flash('error', 'Format file harus PDF/DOC/DOCX.'); return $existing; }
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = 'doc_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        flash('error', 'Gagal menyimpan file.');
        return $existing;
    }
    if ($existing && file_exists($dir . '/' . $existing)) @unlink($dir . '/' . $existing);
    return $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $existing_file = null;
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare('SELECT file_dokumen FROM kerjasama WHERE id = ?');
        $stmt->execute([$id]);
        $existing_file = $stmt->fetchColumn();
    }

    $data = [
        'nomor_dokumen'    => trim($_POST['nomor_dokumen'] ?? ''),
        'judul'            => trim($_POST['judul'] ?? ''),
        'jenis'            => $_POST['jenis'] ?? 'MoU',
        'mitra_id'         => (int)($_POST['mitra_id'] ?? 0),
        'kategori_id'      => $_POST['kategori_id'] ? (int)$_POST['kategori_id'] : null,
        'unit_pelaksana'   => trim($_POST['unit_pelaksana'] ?? ''),
        'ruang_lingkup'    => trim($_POST['ruang_lingkup'] ?? ''),
        'tanggal_mulai'    => $_POST['tanggal_mulai'] ?? '',
        'tanggal_berakhir' => $_POST['tanggal_berakhir'] ?? '',
        'status'           => $_POST['status'] ?? 'Aktif',
        'keterangan'       => trim($_POST['keterangan'] ?? ''),
    ];

    if ($data['nomor_dokumen'] === '' || $data['judul'] === '' || !$data['mitra_id'] || !$data['tanggal_mulai'] || !$data['tanggal_berakhir']) {
        flash('error', 'Field bertanda * wajib diisi.');
        header('Location: kerjasama.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
        exit;
    }

    $file = handleUpload($existing_file);

    if ($action === 'edit' && $id) {
        $sql = 'UPDATE kerjasama SET nomor_dokumen=?, judul=?, jenis=?, mitra_id=?, kategori_id=?, unit_pelaksana=?, ruang_lingkup=?, tanggal_mulai=?, tanggal_berakhir=?, status=?, file_dokumen=?, keterangan=? WHERE id=?';
        $pdo->prepare($sql)->execute([
            $data['nomor_dokumen'], $data['judul'], $data['jenis'], $data['mitra_id'], $data['kategori_id'],
            $data['unit_pelaksana'], $data['ruang_lingkup'], $data['tanggal_mulai'], $data['tanggal_berakhir'],
            $data['status'], $file, $data['keterangan'], $id
        ]);
        flash('success', 'Kerjasama berhasil diperbarui.');
    } else {
        $sql = 'INSERT INTO kerjasama (nomor_dokumen, judul, jenis, mitra_id, kategori_id, unit_pelaksana, ruang_lingkup, tanggal_mulai, tanggal_berakhir, status, file_dokumen, keterangan, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)';
        $pdo->prepare($sql)->execute([
            $data['nomor_dokumen'], $data['judul'], $data['jenis'], $data['mitra_id'], $data['kategori_id'],
            $data['unit_pelaksana'], $data['ruang_lingkup'], $data['tanggal_mulai'], $data['tanggal_berakhir'],
            $data['status'], $file, $data['keterangan'], $user['id']
        ]);
        flash('success', 'Kerjasama berhasil ditambahkan.');
    }
    header('Location: kerjasama.php');
    exit;
}

if ($action === 'delete' && $id) {
    $stmt = $pdo->prepare('SELECT file_dokumen FROM kerjasama WHERE id = ?');
    $stmt->execute([$id]);
    $f = $stmt->fetchColumn();
    if ($f && file_exists(__DIR__ . '/uploads/' . $f)) @unlink(__DIR__ . '/uploads/' . $f);
    $pdo->prepare('DELETE FROM kerjasama WHERE id = ?')->execute([$id]);
    flash('success', 'Kerjasama berhasil dihapus.');
    header('Location: kerjasama.php');
    exit;
}

$row = null;
if (in_array($action, ['edit', 'view'], true) && $id) {
    $stmt = $pdo->prepare('SELECT k.*, m.nama AS mitra_nama, kt.nama AS kategori_nama FROM kerjasama k JOIN mitra m ON m.id=k.mitra_id LEFT JOIN kategori kt ON kt.id=k.kategori_id WHERE k.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { flash('error', 'Data tidak ditemukan.'); header('Location: kerjasama.php'); exit; }
}

$mitra_list = $pdo->query('SELECT id, nama FROM mitra ORDER BY nama')->fetchAll();
$kategori_list = $pdo->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();
$jenis_opts = ['MoU','MoA','IA','PKS'];
$status_opts = ['Aktif','Berakhir','Dibatalkan'];

include __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'view'): ?>
    <div class="card">
        <div class="card-header"><h2>Detail Kerjasama</h2><a href="kerjasama.php" class="btn btn-sm btn-secondary">Kembali</a></div>
        <div class="card-body">
            <table>
                <tr><th width="180">Nomor Dokumen</th><td><?= e($row['nomor_dokumen']) ?></td></tr>
                <tr><th>Judul</th><td><?= e($row['judul']) ?></td></tr>
                <tr><th>Jenis</th><td><span class="badge badge-info"><?= e($row['jenis']) ?></span></td></tr>
                <tr><th>Mitra</th><td><?= e($row['mitra_nama']) ?></td></tr>
                <tr><th>Kategori</th><td><?= e($row['kategori_nama'] ?: '-') ?></td></tr>
                <tr><th>Unit Pelaksana</th><td><?= e($row['unit_pelaksana'] ?: '-') ?></td></tr>
                <tr><th>Ruang Lingkup</th><td><?= nl2br(e($row['ruang_lingkup'] ?: '-')) ?></td></tr>
                <tr><th>Periode</th><td><?= e($row['tanggal_mulai']) ?> s/d <?= e($row['tanggal_berakhir']) ?></td></tr>
                <tr><th>Status</th><td><span class="badge badge-<?= strtolower($row['status']) ?>"><?= e($row['status']) ?></span></td></tr>
                <tr><th>Dokumen</th><td><?= $row['file_dokumen'] ? '<a href="uploads/'.e($row['file_dokumen']).'" target="_blank" class="btn btn-sm btn-primary">Unduh Dokumen</a>' : '<span class="text-muted">Tidak ada</span>' ?></td></tr>
                <tr><th>Keterangan</th><td><?= nl2br(e($row['keterangan'] ?: '-')) ?></td></tr>
            </table>
        </div>
    </div>
<?php elseif ($action === 'create' || $action === 'edit'): ?>
    <div class="card">
        <div class="card-header"><h2><?= $action === 'edit' ? 'Edit' : 'Tambah' ?> Kerjasama</h2><a href="kerjasama.php" class="btn btn-sm btn-secondary">Kembali</a></div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <div class="form-row">
                    <div class="form-group"><label>Nomor Dokumen *</label><input type="text" name="nomor_dokumen" required value="<?= e($row['nomor_dokumen'] ?? '') ?>"></div>
                    <div class="form-group"><label>Jenis *</label><select name="jenis"><?php foreach ($jenis_opts as $j): ?><option value="<?= e($j) ?>" <?= ($row['jenis'] ?? '') === $j ? 'selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-group"><label>Judul Kerjasama *</label><input type="text" name="judul" required value="<?= e($row['judul'] ?? '') ?>"></div>
                <div class="form-row">
                    <div class="form-group"><label>Mitra *</label><select name="mitra_id" required><option value="">-- pilih mitra --</option><?php foreach ($mitra_list as $m): ?><option value="<?= (int)$m['id'] ?>" <?= ($row['mitra_id'] ?? 0) == $m['id'] ? 'selected' : '' ?>><?= e($m['nama']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Kategori</label><select name="kategori_id"><option value="">-- pilih kategori --</option><?php foreach ($kategori_list as $k): ?><option value="<?= (int)$k['id'] ?>" <?= ($row['kategori_id'] ?? 0) == $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-group"><label>Unit Pelaksana</label><input type="text" name="unit_pelaksana" value="<?= e($row['unit_pelaksana'] ?? '') ?>" placeholder="Contoh: Fakultas Teknik, LPPM"></div>
                <div class="form-group"><label>Ruang Lingkup</label><textarea name="ruang_lingkup" rows="3"><?= e($row['ruang_lingkup'] ?? '') ?></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label>Tanggal Mulai *</label><input type="date" name="tanggal_mulai" required value="<?= e($row['tanggal_mulai'] ?? '') ?>"></div>
                    <div class="form-group"><label>Tanggal Berakhir *</label><input type="date" name="tanggal_berakhir" required value="<?= e($row['tanggal_berakhir'] ?? '') ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Status</label><select name="status"><?php foreach ($status_opts as $s): ?><option value="<?= e($s) ?>" <?= ($row['status'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Dokumen (PDF/DOC, max 10MB)</label><input type="file" name="file_dokumen" accept=".pdf,.doc,.docx"><?php if (!empty($row['file_dokumen'])): ?><small class="text-muted">File saat ini: <?= e($row['file_dokumen']) ?></small><?php endif; ?></div>
                </div>
                <div class="form-group"><label>Keterangan</label><textarea name="keterangan" rows="2"><?= e($row['keterangan'] ?? '') ?></textarea></div>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </form>
        </div>
    </div>
<?php else:
    $q = trim($_GET['q'] ?? '');
    $f_status = $_GET['status'] ?? '';
    $f_jenis = $_GET['jenis'] ?? '';
    $where = [];
    $params = [];
    if ($q !== '')        { $where[] = '(k.judul LIKE ? OR k.nomor_dokumen LIKE ? OR m.nama LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; }
    if ($f_status !== '') { $where[] = 'k.status = ?'; $params[] = $f_status; }
    if ($f_jenis !== '')  { $where[] = 'k.jenis = ?';  $params[] = $f_jenis; }
    $sql = 'SELECT k.*, m.nama AS mitra_nama, kt.nama AS kategori_nama FROM kerjasama k JOIN mitra m ON m.id=k.mitra_id LEFT JOIN kategori kt ON kt.id=k.kategori_id';
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY k.tanggal_mulai DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $list = $stmt->fetchAll();
?>
    <div class="card">
        <div class="card-header"><h2>Daftar Kerjasama (<?= count($list) ?>)</h2><a href="kerjasama.php?action=create" class="btn btn-primary btn-sm">+ Tambah Kerjasama</a></div>
        <div class="card-body">
            <form method="GET" class="search-bar">
                <input type="text" name="q" placeholder="Cari nomor / judul / mitra..." value="<?= e($q) ?>">
                <select name="jenis"><option value="">Semua Jenis</option><?php foreach ($jenis_opts as $j): ?><option value="<?= e($j) ?>" <?= $f_jenis === $j ? 'selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?></select>
                <select name="status"><option value="">Semua Status</option><?php foreach ($status_opts as $s): ?><option value="<?= e($s) ?>" <?= $f_status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
                <button class="btn btn-secondary btn-sm">Filter</button>
            </form>
            <div class="table-wrap">
            <table>
                <thead><tr><th>No. Dokumen</th><th>Judul</th><th>Jenis</th><th>Mitra</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php if (!$list): ?><tr><td colspan="7" class="text-muted">Tidak ada data.</td></tr><?php endif; ?>
                    <?php foreach ($list as $k): ?>
                    <tr>
                        <td><?= e($k['nomor_dokumen']) ?></td>
                        <td><strong><?= e($k['judul']) ?></strong><?php if ($k['kategori_nama']): ?><br><small class="text-muted"><?= e($k['kategori_nama']) ?></small><?php endif; ?></td>
                        <td><span class="badge badge-info"><?= e($k['jenis']) ?></span></td>
                        <td><?= e($k['mitra_nama']) ?></td>
                        <td><small><?= e($k['tanggal_mulai']) ?><br>s/d <?= e($k['tanggal_berakhir']) ?></small></td>
                        <td><span class="badge badge-<?= strtolower($k['status']) ?>"><?= e($k['status']) ?></span></td>
                        <td class="actions">
                            <a href="kerjasama.php?action=view&id=<?= (int)$k['id'] ?>" class="btn btn-sm btn-secondary">Lihat</a>
                            <a href="kerjasama.php?action=edit&id=<?= (int)$k['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                            <a href="kerjasama.php?action=delete&id=<?= (int)$k['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kerjasama ini?')">Hapus</a>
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
