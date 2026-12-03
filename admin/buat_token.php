<?php
require_once '../koneksi.php';
require_once '../session_helper.php';
require_once '../includes/layout.php';
require_once '../includes/token.php';
requireAdmin();

$pesan = '';
$error = '';
$tokenBaru = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        try {
            $tokenBaru = generateToken($pdo);
            $pesan = 'Token baru berhasil dibuat. Salin token atau langsung gunakan pada form pemilih.';
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}

$tokenList = $pdo->query("SELECT id, nama, kelas, token, status_memilih FROM voters ORDER BY id ASC")->fetchAll();
$tokenCsrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead('Generate Token - E-Voting'); ?>
</head>
<body>
    <?php renderAdminHeader('buat_token'); ?>

    <main class="page-shell page-shell--narrow">
        <div class="page-head">
            <div>
                <h1 class="page-title">Generate Token Pemilih</h1>
                <p class="page-subtitle">Buat kode akses unik berformat EV###X untuk dibagikan kepada pemilih.</p>
            </div>
            <a href="pemilih.php" class="btn btn-secondary">
                <?= iconSvg('arrow-left', 16) ?>
                <span>Data Pemilih</span>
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

        <section class="surface-card" aria-labelledby="genTitle">
            <h2 id="genTitle" class="surface-card__title">Token Unik Baru</h2>
            <p class="surface-card__sub">Klik tombol di bawah untuk membuat token yang belum terpakai oleh pemilih mana pun.</p>

            <?php if ($tokenBaru): ?>
                <div class="token-box" id="tokenBaru"><?= e($tokenBaru) ?></div>
                <div class="toolbar-actions">
                    <button type="button"
                            class="btn btn-secondary"
                            data-copy-target="tokenBaru"
                            data-copy-feedback="copyFeedback">
                        <?= iconSvg('copy', 16) ?>
                        <span>Salin Token</span>
                    </button>
                    <a href="pemilih.php?aksi=tambah&token=<?= urlencode($tokenBaru) ?>" class="btn btn-clay">
                        <?= iconSvg('plus', 16) ?>
                        <span>Gunakan di Tambah Pemilih</span>
                    </a>
                </div>
                <p class="field-hint" id="copyFeedback" role="status" aria-live="polite">
                    Token ini belum disimpan ke pemilih sampai Anda menautkannya pada form pemilih.
                </p>
            <?php endif; ?>

            <form method="post" class="form-actions" data-loading-form>
                <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                <button type="submit" class="btn btn-clay" data-loading-text="Membuat token...">
                    <?= iconSvg('key', 17) ?>
                    <span>Generate Token Baru</span>
                </button>
                <a href="pemilih.php?aksi=tambah" class="btn btn-secondary">Tambah Pemilih Manual</a>
            </form>
        </section>

        <section class="surface-card" aria-labelledby="usedTitle">
            <h2 id="usedTitle" class="surface-card__title">Token yang Sudah Terdaftar (<?= count($tokenList) ?>)</h2>
            <p class="surface-card__sub">Daftar token aktif di database beserta status penggunaannya.</p>

            <div class="table-wrap" style="box-shadow:none;">
                <table class="data-table" style="min-width:480px;">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Token</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($tokenList) === 0): ?>
                        <tr>
                            <td colspan="4" style="text-align:center;padding:24px;color:var(--text-muted);">
                                Belum ada token terdaftar.
                            </td>
                        </tr>
                    <?php else: foreach ($tokenList as $t): ?>
                        <tr>
                            <td><?= e($t['nama']) ?></td>
                            <td><?= e($t['kelas']) ?></td>
                            <td class="mono"><?= e($t['token']) ?></td>
                            <td>
                                <?php if ((int)$t['status_memilih'] === 1): ?>
                                    <span class="status-pill status-pill--open">Sudah Memilih</span>
                                <?php else: ?>
                                    <span class="status-pill status-pill--warn">Belum Memilih</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    <?= renderFooter() ?>
</body>
</html>
