<?php
require_once '../koneksi.php';
require_once '../session_helper.php';
require_once '../includes/layout.php';
requireAdmin();

$username = $_SESSION['admin_username'] ?? 'Admin';

$totalPemilih  = (int)$pdo->query("SELECT COUNT(*) FROM voters")->fetchColumn();
$sudahMemilih  = (int)$pdo->query("SELECT COUNT(*) FROM voters WHERE status_memilih = 1")->fetchColumn();
$belumMemilih  = $totalPemilih - $sudahMemilih;
$totalKandidat = (int)$pdo->query("SELECT COUNT(*) FROM candidates")->fetchColumn();

$persentase = ($totalPemilih > 0) ? round(($sudahMemilih / $totalPemilih) * 100, 1) : 0;

$setting = $pdo->query("SELECT status_pemilihan FROM settings LIMIT 1")->fetch();
$statusPemilihan = $setting['status_pemilihan'] ?? 'ditutup';

$suaraPerKandidat = [];
$maxSuara = 0;
if ($statusPemilihan === 'ditutup') {
    $suaraPerKandidat = $pdo->query("
        SELECT c.id, c.nomor_urut, c.nama, c.nama_wakil_ketua, COUNT(v.id) AS jumlah
        FROM candidates c
        LEFT JOIN votes v ON v.candidate_id = c.id
        GROUP BY c.id, c.nomor_urut, c.nama, c.nama_wakil_ketua
        ORDER BY c.nomor_urut ASC
    ")->fetchAll();

    foreach ($suaraPerKandidat as $s) {
        if ((int)$s['jumlah'] > $maxSuara) {
            $maxSuara = (int)$s['jumlah'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead('Dashboard Admin - E-Voting'); ?>
</head>
<body>
    <?php renderAdminHeader('dashboard'); ?>

    <main class="page-shell">
        <div class="page-head">
            <div>
                <p class="page-eyebrow">PANEL PANITIA · <?= e($username) ?></p>
                <h1 class="page-title">Ringkasan Pemilihan</h1>
                <p class="page-subtitle">Pantau partisipasi dan status pelaksanaan pemilihan.</p>
            </div>
            <span class="status-pill <?= $statusPemilihan === 'dibuka' ? 'status-pill--open' : 'status-pill--closed' ?>">
                <?= iconSvg($statusPemilihan === 'dibuka' ? 'check' : 'lock', 16) ?>
                <span><?= $statusPemilihan === 'dibuka' ? 'Pemilihan Dibuka' : 'Pemilihan Ditutup' ?></span>
            </span>
        </div>

        <section class="election-metrics" aria-label="Ringkasan data pemilihan">
            <div class="election-metric">
                <span class="election-metric__label">Pasangan calon</span>
                <strong class="election-metric__value"><?= $totalKandidat ?></strong>
            </div>
            <div class="election-metric">
                <span class="election-metric__label">Pemilih terdaftar</span>
                <strong class="election-metric__value"><?= $totalPemilih ?></strong>
            </div>
            <div class="election-metric">
                <span class="election-metric__label">Sudah memilih</span>
                <strong class="election-metric__value"><?= $sudahMemilih ?></strong>
            </div>
            <div class="election-metric">
                <span class="election-metric__label">Belum memilih</span>
                <strong class="election-metric__value"><?= $belumMemilih ?></strong>
            </div>
        </section>

        <section class="dashboard-split" aria-label="Partisipasi dan hasil pemilihan">
            <div class="surface-card" style="margin-bottom:0;">
                <h2 class="surface-card__title">Partisipasi Pemilih</h2>
                <p class="surface-card__sub">Persentase pemilih yang telah menyalurkan suara.</p>

                <div class="progress-track" role="progressbar" aria-valuenow="<?= $persentase ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase partisipasi pemilih">
                    <div class="progress-fill" style="width: <?= $persentase ?>%;"></div>
                </div>
                <div class="progress-meta">
                    <span><?= $sudahMemilih ?> dari <?= $totalPemilih ?> pemilih</span>
                    <span class="tabular"><?= $persentase ?>%</span>
                </div>

                <?php if ($statusPemilihan === 'dibuka'): ?>
                    <div class="election-note" style="margin-top:18px;">
                        <?= iconSvg('lock', 18) ?>
                        <span>Perolehan suara disembunyikan selama pemilihan berlangsung demi menjaga kerahasiaan dan netralitas. Hasil tersedia setelah pemilihan ditutup.</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="surface-card" style="margin-bottom:0;">
                <h2 class="surface-card__title">Perolehan Suara</h2>
                <p class="surface-card__sub">
                    <?= $statusPemilihan === 'ditutup'
                        ? 'Rekapitulasi perolehan suara setelah pemilihan ditutup.'
                        : 'Rekapitulasi ditampilkan setelah pemilihan ditutup.' ?>
                </p>

                <?php if ($statusPemilihan !== 'ditutup'): ?>
                    <div class="election-note">
                        <?= iconSvg('lock', 18) ?>
                        <span>Data suara per pasangan belum ditampilkan.</span>
                    </div>
                <?php elseif (count($suaraPerKandidat) === 0): ?>
                    <div class="empty-state">
                        <?= iconSvg('users', 28) ?>
                        <h3>Belum Ada Kandidat</h3>
                        <p>Tambahkan pasangan calon melalui menu Pasangan Calon.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($suaraPerKandidat as $s):
                        $pct = ($maxSuara > 0) ? round(((int)$s['jumlah'] / $maxSuara) * 100) : 0;
                    ?>
                        <div class="bar-row">
                            <div class="bar-label">
                                No. <?= (int)$s['nomor_urut'] ?> - <?= e($s['nama']) ?>
                                · Wakil: <?= e($s['nama_wakil_ketua'] ?: 'Belum ditentukan') ?>
                            </div>
                            <div class="progress-track" style="height:14px;">
                                <div class="progress-fill" style="width: <?= $pct ?>%;"></div>
                            </div>
                            <div class="bar-count"><?= (int)$s['jumlah'] ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <?= renderFooter() ?>
</body>
</html>
