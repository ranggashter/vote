<?php
require_once 'koneksi.php';
require_once 'session_helper.php';
require_once 'includes/layout.php';

if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: admin/dashboard.php');
    exit;
}

if (($_SESSION['role'] ?? '') === 'pemilih') {
    header('Location: pemilih/kandidat.php');
    exit;
}

$error = '';
$activeMode = ($_GET['mode'] ?? '') === 'admin' ? 'admin' : 'voter';
$credentialValue = '';
$usernameValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedMode = $_POST['mode'] ?? '';
    $mode = is_string($submittedMode) ? $submittedMode : '';
    $activeMode = in_array($mode, ['admin', 'voter'], true) ? $mode : 'voter';
    $submittedCsrf = $_POST['csrf_token'] ?? null;

    if (!verifyCsrf(is_string($submittedCsrf) ? $submittedCsrf : null)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($mode === 'admin') {
        $submittedUsername = $_POST['username'] ?? '';
        $submittedPassword = $_POST['password'] ?? '';
        $usernameValue = is_string($submittedUsername) ? trim($submittedUsername) : '';
        $password = is_string($submittedPassword) ? $submittedPassword : '';

        if ($usernameValue === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $stmt = $pdo->prepare('SELECT id, username, password FROM admins WHERE username = ? LIMIT 1');
            $stmt->execute([$usernameValue]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['role'] = 'admin';
                header('Location: admin/dashboard.php');
                exit;
            }

            $error = 'Username atau password admin salah.';
        }
    } elseif ($mode === 'voter') {
        $submittedCredential = $_POST['credential'] ?? '';
        $credentialValue = is_string($submittedCredential)
            ? strtoupper(trim($submittedCredential))
            : '';

        if ($credentialValue === '') {
            $error = 'Masukkan token atau UID kartu RFID.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, nama, status_memilih FROM voters WHERE token = ? OR rfid_uid = ? LIMIT 2'
            );
            $stmt->execute([$credentialValue, $credentialValue]);
            $matches = $stmt->fetchAll();

            if (count($matches) === 0) {
                $error = 'Token atau kartu RFID tidak terdaftar.';
            } elseif (count($matches) > 1) {
                $error = 'Data akses terdeteksi ganda. Hubungi panitia untuk pemeriksaan.';
            } else {
                $voter = $matches[0];

                if ((int) $voter['status_memilih'] === 1) {
                    $error = 'Anda sudah menggunakan hak pilih. Tidak dapat login kembali.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['voter_id'] = $voter['id'];
                    $_SESSION['voter_nama'] = $voter['nama'];
                    $_SESSION['role'] = 'pemilih';
                    header('Location: pemilih/kandidat.php');
                    exit;
                }
            }
        }
    } else {
        $error = 'Permintaan login tidak dikenal.';
    }
}

$tokenCsrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead($activeMode === 'admin' ? 'Login Admin - E-Voting Sekolah' : 'Login - E-Voting Sekolah'); ?>
</head>
<body>
    <main class="center-stage">
        <section class="auth-card" aria-labelledby="loginTitle">
            <div class="auth-header">
                <div class="auth-logo" aria-hidden="true"><?= iconSvg('ballot', 26) ?></div>
                <h1 id="loginTitle" class="auth-title">
                    <?= $activeMode === 'admin' ? 'Login Admin' : 'Masuk E-Voting' ?>
                </h1>
                <p class="auth-sub">
                    <?= $activeMode === 'admin'
                        ? 'Masuk untuk mengelola pemilihan.'
                        : 'Gunakan kartu RFID atau token pemilih yang terdaftar.' ?>
                </p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert">
                    <?= iconSvg('alert', 18) ?>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($activeMode === 'voter'): ?>
                <div class="auth-instructions" role="note" aria-label="Cara masuk sebagai pemilih">
                    <div class="auth-instruction">
                        <?= iconSvg('rfid', 17) ?>
                        <span><strong>Kartu RFID:</strong> tempelkan kartu pada reader.</span>
                    </div>
                    <div class="auth-instruction">
                        <?= iconSvg('key', 17) ?>
                        <span><strong>Token:</strong> masukkan kode pada kolom yang sama.</span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($activeMode === 'admin'): ?>
                <form method="post" autocomplete="on" data-loading-form>
                    <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                    <input type="hidden" name="mode" value="admin">
                    <div class="field">
                        <label class="field-label" for="admin_username">Username Admin</label>
                        <input class="input" type="text" id="admin_username" name="username"
                               autocomplete="username" required value="<?= e($usernameValue) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="admin_password">Password</label>
                        <input class="input" type="password" id="admin_password" name="password"
                               autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn btn-clay btn-block" data-loading-text="Memeriksa akun...">
                        Masuk sebagai Admin
                    </button>
                </form>
                <a href="login.php" class="auth-admin-link">Kembali ke login pemilih</a>
            <?php else: ?>
                <form method="post" autocomplete="off" data-loading-form>
                    <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                    <input type="hidden" name="mode" value="voter">
                    <div class="field">
                        <label class="field-label" for="credential">Token Pemilih / UID RFID</label>
                        <input class="input mono" type="text" id="credential" name="credential"
                               placeholder="Tempelkan kartu atau ketik token"
                               autocomplete="off" autocapitalize="characters" spellcheck="false"
                               required autofocus value="<?= e($credentialValue) ?>">
                        <p class="field-hint" id="credential-hint">
                            UID kartu terbaca di kolom ini. Jika reader tidak mengirim Enter, tekan tombol Masuk.
                        </p>
                    </div>
                    <button type="submit" class="btn btn-clay btn-block" data-loading-text="Memverifikasi akses...">
                        Masuk ke E-Voting
                    </button>
                </form>
                <a href="login.php?mode=admin" class="auth-admin-link">Login khusus admin / panitia</a>
            <?php endif; ?>

            <a href="index.php" class="auth-footer-link">
                <?= iconSvg('arrow-left', 16) ?>
                <span>Kembali ke Beranda</span>
            </a>
        </section>
    </main>
    <?= renderFooter() ?>
</body>
</html>
