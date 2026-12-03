<?php
require_once '../koneksi.php';
require_once '../session_helper.php';
require_once '../includes/layout.php';
requireAdmin();

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $status = $_POST['status_pemilihan'] ?? '';

        if (!in_array($status, ['dibuka', 'ditutup'], true)) {
            $error = 'Status tidak valid.';
        } else {
            try {
                $cek = $pdo->query("SELECT id FROM settings LIMIT 1")->fetch();
                if ($cek) {
                    $stmt = $pdo->prepare("UPDATE settings SET status_pemilihan = ? WHERE id = ?");
                    $stmt->execute([$status, $cek['id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO settings (status_pemilihan) VALUES (?)");
                    $stmt->execute([$status]);
                }
                $pesan = 'Status pemilihan berhasil diubah menjadi: ' . strtoupper($status) . '.';
            } catch (PDOException $e) {
                $error = 'Gagal mengubah status: ' . $e->getMessage();
            }
        }
    }
}

$setting = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
$statusSekarang = $setting['status_pemilihan'] ?? 'ditutup';

$totalPemilih  = (int)$pdo->query("SELECT COUNT(*) FROM voters")->fetchColumn();
$sudahMemilih  = (int)$pdo->query("SELECT COUNT(*) FROM voters WHERE status_memilih = 1")->fetchColumn();
$totalSuara    = (int)$pdo->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$totalKandidat = (int)$pdo->query("SELECT COUNT(*) FROM candidates")->fetchColumn();
$tokenCsrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead('Pengaturan Pemilihan - E-Voting'); ?>
</head>
<body>
    <?php renderAdminHeader('pengaturan'); ?>

    <main class="page-shell page-shell--narrow">
        <div class="page-head">
            <div>
                <h1 class="page-title">Pengaturan Pemilihan</h1>
                <p class="page-subtitle">Kontrol pembukaan dan penutupan bilik suara pemilih.</p>
            </div>
            <a href="dashboard.php" class="btn btn-secondary">
                <?= iconSvg('arrow-left', 16) ?>
                <span>Dashboard</span>
            </a>
        </div>

        <?php if ($pesan): ?>
            <div class="alert alert-success" role="status">
                <?= iconSvg('check', 18) ?>
                <span><?= e($pesan) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <?= iconSvg('alert', 18) ?>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <section class="surface-card" aria-labelledby="statusTitle">
            <h2 id="statusTitle" class="surface-card__title">Status Pemungutan Suara</h2>
            <p class="surface-card__sub">Status saat ini menentukan apakah pemilih dapat mengirimkan suara di bilik suara.</p>

            <div style="margin-bottom:18px;">
                <span class="status-pill <?= $statusSekarang === 'dibuka' ? 'status-pill--open' : 'status-pill--closed' ?>">
                    <?= iconSvg($statusSekarang === 'dibuka' ? 'check' : 'lock', 17) ?>
                    <span><?= $statusSekarang === 'dibuka' ? 'PEMILIHAN DIBUKA' : 'PEMILIHAN DITUTUP' ?></span>
                </span>
            </div>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                <div class="form-actions" style="margin-top:0;">
                    <button type="submit"
                            name="status_pemilihan"
                            value="dibuka"
                            class="btn btn-emerald"
                            <?= $statusSekarang === 'dibuka' ? 'disabled' : '' ?>
                            onclick="return confirm('Buka pemilihan? Pemilih akan dapat memberikan suara.')">
                        <?= iconSvg('check', 17) ?>
                        <span>Buka Pemilihan</span>
                    </button>
                    <button type="submit"
                            name="status_pemilihan"
                            value="ditutup"
                            class="btn btn-danger"
                            <?= $statusSekarang === 'ditutup' ? 'disabled' : '' ?>
                            onclick="return confirm('Tutup pemilihan? Pemilih tidak akan dapat memberikan suara.')">
                        <?= iconSvg('lock', 17) ?>
                        <span>Tutup Pemilihan</span>
                    </button>
                </div>
            </form>

            <div class="alert alert-warning" style="margin-top:20px;margin-bottom:0;">
                <?= iconSvg('alert', 18) ?>
                <div>
                    <strong>Catatan penting:</strong>
                    <ul style="margin:6px 0 0;padding-left:18px;">
                        <li>Menutup pemilihan langsung memblokir pemilih yang belum memilih.</li>
                        <li>Buka kembali pemilihan hanya bila benar-benar diperlukan panitia.</li>
                        <li>Halaman Quick Count resmi hanya dapat diakses setelah pemilihan ditutup.</li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="surface-card" aria-labelledby="ringkasanTitle">
            <h2 id="ringkasanTitle" class="surface-card__title">Ringkasan Data Saat Ini</h2>
            <p class="surface-card__sub">Kondisi jumlah kandidat, pemilih, dan suara yang sudah masuk.</p>
            <div class="stats-grid" style="margin-bottom:0;">
                <div class="stat-card" style="background:var(--bg-canvas);box-shadow:none;">
                    <div class="stat-value"><?= $totalKandidat ?></div>
                    <div class="stat-label">Kandidat</div>
                </div>
                <div class="stat-card" style="background:var(--bg-canvas);box-shadow:none;">
                    <div class="stat-value"><?= $totalPemilih ?></div>
                    <div class="stat-label">Total Pemilih</div>
                </div>
                <div class="stat-card" style="background:var(--bg-canvas);box-shadow:none;">
                    <div class="stat-value stat-value--emerald"><?= $sudahMemilih ?></div>
                    <div class="stat-label">Sudah Memilih</div>
                </div>
                <div class="stat-card" style="background:var(--bg-canvas);box-shadow:none;">
                    <div class="stat-value"><?= $totalSuara ?></div>
                    <div class="stat-label">Suara Masuk</div>
                </div>
            </div>
        </section>
    </main>
    <?= renderFooter() ?>
</body>
</html>
