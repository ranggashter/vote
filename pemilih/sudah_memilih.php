<?php
require_once '../koneksi.php';
require_once '../session_helper.php';
require_once '../includes/layout.php';

if (empty($_SESSION['voter_id']) || ($_SESSION['role'] ?? '') !== 'pemilih') {
    header('Location: ' . baseUrl() . 'login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT nama FROM voters WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION['voter_id']]);
$voter = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead('Sudah Memilih - E-Voting'); ?>
</head>
<body>
    <main class="center-stage">
        <section class="auth-card auth-card--wide" aria-labelledby="alreadyTitle">
            <div class="auth-logo auth-logo--danger" aria-hidden="true"><?= iconSvg('lock', 26) ?></div>
            <h1 id="alreadyTitle" class="auth-title">Anda Sudah Memilih</h1>
            <p class="auth-sub" style="margin: 12px 0 24px; line-height: 1.6;">
                Halo <strong><?= e($voter['nama'] ?? 'Pemilih') ?></strong>,<br>
                Hak pilih Anda sudah tercatat di sistem. Setiap pemilih hanya dapat memberikan suara satu kali.
            </p>
            <a href="../logout.php" class="btn btn-clay btn-block">Keluar dari Sesi</a>
        </section>
    </main>
    <?= renderFooter() ?>
</body>
</html>
