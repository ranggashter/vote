<?php
require_once 'koneksi.php';
require_once 'session_helper.php';
require_once 'includes/layout.php';

$setting = $pdo->query("SELECT status_pemilihan FROM settings LIMIT 1")->fetch();
$pemilihanDibuka = ($setting && $setting['status_pemilihan'] === 'dibuka');
$kandidatPreview = $pdo->query("SELECT nomor_urut, nama, kelas, nama_wakil_ketua, kelas_wakil_ketua FROM candidates ORDER BY nomor_urut ASC LIMIT 4")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead('E-Voting Sekolah - Beranda'); ?>
</head>
<body>
    <main class="center-stage">
        <section class="hero-stage" aria-labelledby="heroHeading">
            <div class="hero-panel">
                <div class="hero-kicker">
                    <?= iconSvg('ballot', 16) ?>
                    <span>Sistem Pemilihan Ketua Organisasi</span>
                </div>

                <h1 id="heroHeading" class="hero-title">E-Voting Sekolah Berbasis Web dan RFID</h1>
                <p class="hero-desc">
                    Gunakan hak pilih Anda secara langsung, jujur, dan rahasia melalui token pemilih atau kartu RFID yang terdaftar.
                </p>

                <div class="hero-actions">
                    <a href="login.php" class="btn btn-clay btn-lg">
                        <?= iconSvg('key', 18) ?>
                        <span>Masuk ke Bilik Suara</span>
                    </a>
                    <span class="status-pill <?= $pemilihanDibuka ? 'status-pill--open' : 'status-pill--closed' ?>">
                        <?= iconSvg($pemilihanDibuka ? 'check' : 'lock', 16) ?>
                        <span><?= $pemilihanDibuka ? 'Pemilihan Dibuka' : 'Pemilihan Ditutup' ?></span>
                    </span>
                </div>
            </div>

            <aside class="hero-visual-card" aria-label="Ringkasan Kandidat Terdaftar">
                <div class="surface-card__title">Daftar Pasangan Calon</div>
                <p class="surface-card__sub">Kandidat resmi yang tercatat di sistem saat ini.</p>

                <?php if (count($kandidatPreview) === 0): ?>
                    <div class="empty-state">
                        <?= iconSvg('users', 28) ?>
                        <h3>Belum Ada Kandidat</h3>
                        <p>Kandidat akan tampil di sini setelah ditambahkan oleh admin.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($kandidatPreview as $k): ?>
                        <div class="ballot-preview-row">
                            <span class="ballot-badge ballot-badge--round"><?= (int)$k['nomor_urut'] ?></span>
                            <div>
                                <div class="ballot-preview-title"><?= e($k['nama']) ?></div>
                                <div class="ballot-preview-sub">Kelas Ketua: <?= e($k['kelas']) ?></div>
                                <div class="ballot-preview-sub">
                                    Wakil Ketua:
                                    <?= !empty($k['nama_wakil_ketua'])
                                        ? e($k['nama_wakil_ketua']) . ' · Kelas ' . e($k['kelas_wakil_ketua'])
                                        : 'Belum ditentukan' ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </aside>
        </section>
    </main>
    <?= renderFooter() ?>
</body>
</html>
