<?php
$page = 'Dashboard';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$total_kerjasama = (int)$pdo->query('SELECT COUNT(*) FROM kerjasama')->fetchColumn();
$total_aktif     = (int)$pdo->query("SELECT COUNT(*) FROM kerjasama WHERE status='Aktif'")->fetchColumn();
$total_berakhir  = (int)$pdo->query("SELECT COUNT(*) FROM kerjasama WHERE status='Berakhir'")->fetchColumn();
$total_mitra     = (int)$pdo->query('SELECT COUNT(*) FROM mitra')->fetchColumn();

// Akan berakhir dalam 90 hari
$akan_berakhir = $pdo->query("
    SELECT k.*, m.nama AS mitra_nama,
           DATEDIFF(k.tanggal_berakhir, CURDATE()) AS sisa_hari
    FROM kerjasama k
    JOIN mitra m ON m.id = k.mitra_id
    WHERE k.status='Aktif'
      AND k.tanggal_berakhir BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
    ORDER BY k.tanggal_berakhir ASC
    LIMIT 10
")->fetchAll();

$terbaru = $pdo->query("
    SELECT k.*, m.nama AS mitra_nama
    FROM kerjasama k
    JOIN mitra m ON m.id = k.mitra_id
    ORDER BY k.created_at DESC
    LIMIT 5
")->fetchAll();

// Distribusi per jenis
$by_jenis = $pdo->query("SELECT jenis, COUNT(*) AS jml FROM kerjasama GROUP BY jenis")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="stats-grid">
    <div class="stat-card">
        <div class="label">Total Kerjasama</div>
        <div class="value"><?= $total_kerjasama ?></div>
    </div>
    <div class="stat-card green">
        <div class="label">Aktif</div>
        <div class="value"><?= $total_aktif ?></div>
    </div>
    <div class="stat-card red">
        <div class="label">Berakhir</div>
        <div class="value"><?= $total_berakhir ?></div>
    </div>
    <div class="stat-card orange">
        <div class="label">Total Mitra</div>
        <div class="value"><?= $total_mitra ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>Akan Berakhir dalam 90 Hari</h2></div>
    <div class="card-body">
        <?php if (!$akan_berakhir): ?>
            <p class="text-muted mb-0">Tidak ada kerjasama yang akan berakhir dalam 90 hari ke depan.</p>
        <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>No. Dokumen</th><th>Judul</th><th>Mitra</th><th>Berakhir</th><th>Sisa</th></tr></thead>
            <tbody>
                <?php foreach ($akan_berakhir as $k): ?>
                <tr>
                    <td><?= e($k['nomor_dokumen']) ?></td>
                    <td><?= e($k['judul']) ?></td>
                    <td><?= e($k['mitra_nama']) ?></td>
                    <td><?= e($k['tanggal_berakhir']) ?></td>
                    <td><span class="badge badge-warning"><?= (int)$k['sisa_hari'] ?> hari</span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="form-row">
    <div class="card">
        <div class="card-header"><h2>Kerjasama Terbaru</h2></div>
        <div class="card-body">
            <?php if (!$terbaru): ?>
                <p class="text-muted mb-0">Belum ada data kerjasama.</p>
            <?php else: ?>
            <div class="table-wrap">
            <table>
                <thead><tr><th>No. Dokumen</th><th>Judul</th><th>Mitra</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($terbaru as $k): ?>
                    <tr>
                        <td><?= e($k['nomor_dokumen']) ?></td>
                        <td><?= e($k['judul']) ?></td>
                        <td><?= e($k['mitra_nama']) ?></td>
                        <td><span class="badge badge-<?= strtolower($k['status']) ?>"><?= e($k['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2>Distribusi Per Jenis</h2></div>
        <div class="card-body">
            <?php if (!$by_jenis): ?>
                <p class="text-muted mb-0">Belum ada data.</p>
            <?php else: ?>
            <table>
                <thead><tr><th>Jenis</th><th class="text-right">Jumlah</th></tr></thead>
                <tbody>
                    <?php foreach ($by_jenis as $b): ?>
                    <tr><td><span class="badge badge-info"><?= e($b['jenis']) ?></span></td><td class="text-right"><strong><?= (int)$b['jml'] ?></strong></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
