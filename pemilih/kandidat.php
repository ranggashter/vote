<?php
require_once '_guard.php';
require_once '../includes/layout.php';
require_once '../includes/candidate_photos.php';

$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$stmt = $pdo->query("SELECT status_pemilihan FROM settings LIMIT 1");
$setting = $stmt->fetch();
$pemilihanDibuka = ($setting && $setting['status_pemilihan'] === 'dibuka');

$kandidatList = $pdo->query("SELECT * FROM candidates ORDER BY nomor_urut ASC")->fetchAll();
$candidatePhotosById = loadCandidatePhotos($pdo, array_column($kandidatList, 'id'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead('Bilik Suara - E-Voting'); ?>
</head>
<body class="voter-ballot-page">
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <span class="brand-mark" aria-hidden="true"><?= iconSvg('ballot', 20) ?></span>
                <span class="brand-text">
                    <span class="brand-title">Bilik Suara</span>
                    <span class="brand-sub">E-Voting Sekolah</span>
                </span>
            </div>
             <button type="button" class="theme-toggle" data-theme-toggle aria-label="Aktifkan mode gelap" title="Ganti tema tampilan">
                <span class="theme-icon" aria-hidden="true"><?= iconSvg('moon', 17) ?></span>
                <span class="theme-label">Mode gelap</span>
            </button>

            <div class="voter-meta">
                <span class="voter-chip">
                    <?= iconSvg('user', 16) ?>
                    <span><?= e($pemilih['nama']) ?> (<?= e($pemilih['kelas']) ?>)</span>
                </span>
                <a href="../logout.php" class="nav-link nav-logout" aria-label="Keluar dari bilik suara">
                    <?= iconSvg('logout', 17) ?>
                    <span>Keluar</span>
                </a>
            </div>
        </div>
    </header>

    <main class="page-shell">
        <div class="page-head">
            <div>
                <h1 class="page-title">Pilih Pasangan Ketua</h1>
                <p class="page-subtitle">Satu suara memilih ketua dan wakil jika tersedia. Baca visi dan misi sebelum memilih.</p>
            </div>
            <span class="status-pill <?= $pemilihanDibuka ? 'status-pill--open' : 'status-pill--closed' ?>">
                <?= iconSvg($pemilihanDibuka ? 'check' : 'lock', 16) ?>
                <span><?= $pemilihanDibuka ? 'Pemilihan Sedang Dibuka' : 'Pemilihan Ditutup' ?></span>
            </span>
        </div>

        <?php if ($flashError): ?>
            <div class="alert alert-error" role="alert">
                <?= iconSvg('alert', 18) ?>
                <span><?= e($flashError) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$pemilihanDibuka): ?>
            <div class="alert alert-warning" role="status">
                <?= iconSvg('lock', 18) ?>
                <span>Pemilihan saat ini sedang ditutup oleh panitia. Tombol pemilihan dinonaktifkan sementara.</span>
            </div>
        <?php endif; ?>

        <?php if (count($kandidatList) === 0): ?>
            <div class="empty-state">
                <?= iconSvg('users', 36) ?>
                <h3>Belum Ada Kandidat Terdaftar</h3>
                <p>Hubungi panitia atau admin untuk menambahkan data kandidat terlebih dahulu.</p>
            </div>
        <?php else: ?>
            <div class="candidate-grid candidate-grid--ballot">
                <?php foreach ($kandidatList as $k): ?>
                    <?php
                    $candidatePhotos = $candidatePhotosById[(int)$k['id']] ?? [];
                    $candidatePhotos = array_values(array_filter($candidatePhotos, static function ($photo) {
                        return is_file('../uploads/kandidat/' . basename($photo['file_name']));
                    }));
                    ?>
                    <article class="candidate-card">
                        <?php if ($candidatePhotos): ?>
                            <div class="candidate-stack" data-photo-stack role="group" aria-label="Foto kandidat <?= e($k['nama']) ?>">
                                <div class="candidate-stack__cards"
                                     data-stack-cards
                                     tabindex="0"
                                     role="group"
                                     aria-label="Tumpukan foto. Gunakan tombol panah kiri atau kanan untuk berpindah."
                                     aria-keyshortcuts="ArrowLeft ArrowRight">
                                <?php foreach ($candidatePhotos as $index => $photo):
                                    $fileName = basename($photo['file_name']);
                                    $depth = $index === 0 ? '0' : ($index === 1 ? '1' : ($index === 2 ? '2' : 'hidden'));
                                ?>
                                    <img src="../uploads/kandidat/<?= e($fileName) ?>"
                                         class="candidate-stack__card"
                                         data-stack-card
                                         data-depth="<?= $depth ?>"
                                         <?= $index > 2 ? 'hidden' : '' ?>
                                         width="400"
                                         height="300"
                                         alt="Foto <?= e($k['nama']) ?> <?= $index + 1 ?> dari <?= count($candidatePhotos) ?>"
                                         draggable="false">
                                <?php endforeach; ?>
                                </div>
                                <?php if (count($candidatePhotos) > 1): ?>
                                    <div class="candidate-stack__controls" data-stack-controls hidden>
                                        <button type="button" class="btn btn-secondary btn-sm" data-stack-prev aria-label="Foto sebelumnya">
                                            <?= iconSvg('arrow-left', 16) ?>
                                            <span>Sebelumnya</span>
                                        </button>
                                        <span class="candidate-stack__count" data-stack-count aria-live="polite">1 / <?= count($candidatePhotos) ?></span>
                                        <button type="button" class="btn btn-secondary btn-sm" data-stack-next aria-label="Foto berikutnya">
                                            <span class="candidate-stack__next-icon"><?= iconSvg('arrow-left', 16) ?></span>
                                            <span>Berikutnya</span>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="candidate-media candidate-media--gallery">
                                <div class="candidate-photo--placeholder">
                                    <?= iconSvg('user', 42) ?>
                                    <span>Foto tidak tersedia</span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="candidate-body">
                            <div class="candidate-head">
                                <span class="ballot-badge">No. <?= (int)$k['nomor_urut'] ?></span>
                                <div>
                                    <h2 class="candidate-name"><?= e($k['nama']) ?></h2>
                                    <div class="candidate-class">Kelas Ketua: <?= e($k['kelas']) ?></div>
                                    <div class="candidate-vice">
                                        Wakil Ketua:
                                        <?= !empty($k['nama_wakil_ketua'])
                                            ? e($k['nama_wakil_ketua']) . ' · Kelas ' . e($k['kelas_wakil_ketua'])
                                            : 'Belum ditentukan' ?>
                                    </div>
                                </div>
                            </div>

                            <div class="candidate-manifesto">
                                <span class="candidate-manifesto-label">Visi</span>
                                <p class="candidate-manifesto-text"><?= nl2br(e($k['visi'])) ?></p>
                            </div>

                            <div class="candidate-manifesto">
                                <span class="candidate-manifesto-label">Misi</span>
                                <p class="candidate-manifesto-text"><?= nl2br(e($k['misi'])) ?></p>
                            </div>

                            <div class="candidate-actions">
                                <button type="button"
                                        class="btn btn-clay btn-block btn-pilih"
                                        data-id="<?= (int)$k['id'] ?>"
                                        data-nama="<?= e($k['nama']) ?>"
                                        data-wakil="<?= e($k['nama_wakil_ketua'] ?? '') ?>"
                                        data-nomor="<?= (int)$k['nomor_urut'] ?>"
                                        <?= $pemilihanDibuka ? '' : 'disabled' ?>>
                                    <?= $pemilihanDibuka ? 'Pilih Pasangan No. ' . (int)$k['nomor_urut'] : 'Pemilihan Ditutup' ?>
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <div class="modal-overlay" id="modalOverlay" role="dialog" aria-modal="true" aria-labelledby="modalTitle" aria-hidden="true">
        <div class="modal-dialog">
            <h2 id="modalTitle" class="modal-title">Konfirmasi Pilihan Anda</h2>
            <p class="page-subtitle">Satu suara Anda akan diberikan untuk pasangan berikut:</p>
            <div class="modal-candidate" id="modalNama">-</div>

            <div class="alert alert-warning" style="text-align:left;">
                <?= iconSvg('alert', 18) ?>
                <span>Pilihan bersifat final dan tidak dapat diubah setelah dikonfirmasi. Setiap pemilih hanya memiliki satu hak suara.</span>
            </div>

            <form method="post" action="simpan_suara.php" id="formPilih" data-loading-form>
                <input type="hidden" name="candidate_id" id="inputCandidateId" value="">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" id="btnBatalModal">Batal</button>
                    <button type="submit" class="btn btn-clay" data-loading-text="Menyimpan suara...">Ya, Konfirmasi Suara</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const overlay = document.getElementById('modalOverlay');
            const modalNama = document.getElementById('modalNama');
            const inputId = document.getElementById('inputCandidateId');
            const btnBatal = document.getElementById('btnBatalModal');
            let lastTrigger = null;

            function openModal(btn) {
                lastTrigger = btn;
                inputId.value = btn.dataset.id;
                modalNama.textContent = 'No. ' + btn.dataset.nomor + ' - Ketua: ' + btn.dataset.nama
                    + (btn.dataset.wakil ? ' · Wakil: ' + btn.dataset.wakil : ' · Wakil belum ditentukan');
                overlay.classList.add('show');
                overlay.setAttribute('aria-hidden', 'false');
                btnBatal.focus();
            }

            function closeModal() {
                overlay.classList.remove('show');
                overlay.setAttribute('aria-hidden', 'true');
                inputId.value = '';
                if (lastTrigger) {
                    lastTrigger.focus();
                    lastTrigger = null;
                }
            }

            document.querySelectorAll('.btn-pilih').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!btn.disabled) openModal(btn);
                });
            });

            btnBatal.addEventListener('click', closeModal);
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) closeModal();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && overlay.classList.contains('show')) {
                    closeModal();
                }
            });
        });
    </script>
    <?= renderFooter() ?>
</body>
</html>
