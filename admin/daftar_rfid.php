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
    } elseif (($_POST['action_type'] ?? '') === 'hapus_uid') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("UPDATE voters SET rfid_uid = NULL WHERE id = ?")->execute([$id]);
            $pesan = 'UID RFID berhasil dihapus dari pemilih.';
        } catch (PDOException $e) {
            $error = 'Gagal menghapus UID RFID.';
        }
    } else {
        $voter_id = (int)($_POST['voter_id'] ?? 0);
        $uid      = strtoupper(trim($_POST['rfid_uid'] ?? ''));

        if ($voter_id <= 0) {
            $error = 'Pilih pemilih terlebih dahulu.';
        } elseif ($uid === '' || !preg_match('/^[A-Z0-9]{4,100}$/', $uid)) {
            $error = 'UID RFID harus 4 sampai 100 karakter huruf atau angka.';
        } else {
            $stmt = $pdo->prepare("SELECT id, nama FROM voters WHERE rfid_uid = ? AND id <> ?");
            $stmt->execute([$uid, $voter_id]);
            if ($dup = $stmt->fetch()) {
                $error = 'UID RFID sudah dipakai oleh ' . $dup['nama'] . '.';
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE voters SET rfid_uid = ? WHERE id = ?");
                    $stmt->execute([$uid, $voter_id]);
                    $pesan = "UID {$uid} berhasil didaftarkan.";
                } catch (PDOException $e) {
                    $error = 'Gagal menyimpan: ' . $e->getMessage();
                }
            }
        }
    }
}

$pemilihList = $pdo->query("SELECT * FROM voters ORDER BY nama ASC")->fetchAll();
$sudahRfid = 0;
foreach ($pemilihList as $p) {
    if (!empty($p['rfid_uid'])) $sudahRfid++;
}
$tokenCsrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead('Daftarkan RFID - E-Voting'); ?>
</head>
<body>
    <?php renderAdminHeader('daftar_rfid'); ?>

    <main class="page-shell page-shell--narrow">
        <div class="page-head">
            <div>
                <h1 class="page-title">Pendaftaran Kartu RFID</h1>
                <p class="page-subtitle">Tautkan UID kartu RFID ke data pemilih untuk login cepat di bilik suara.</p>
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

        <section class="surface-card" aria-labelledby="rfidFormTitle">
            <h2 id="rfidFormTitle" class="surface-card__title">Tempelkan Kartu RFID</h2>
            <p class="surface-card__sub">Pilih siswa, fokuskan kursor di kolom UID, lalu tempelkan kartu ke reader.</p>

            <form method="post" autocomplete="off" id="form-rfid" data-loading-form>
                <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">

                <div class="field">
                    <label class="field-label" for="select-voter">Pilih Pemilih</label>
                    <select class="select" name="voter_id" required id="select-voter">
                        <option value="">Pilih Siswa</option>
                        <?php foreach ($pemilihList as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= ((int)($_POST['voter_id'] ?? 0) === (int)$p['id']) ? 'selected' : '' ?>>
                                <?= e($p['nama']) ?> (<?= e($p['kelas']) ?>)<?= $p['rfid_uid'] ? ' - RFID: ' . e($p['rfid_uid']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label class="field-label" for="rfid_input">UID RFID</label>
                    <input class="input mono" type="text" name="rfid_uid" id="rfid_input" required
                           placeholder="Tempelkan kartu atau ketik UID (contoh: A1B2C3D4)">
                    <p class="field-hint">Hanya huruf/angka 4-100 karakter. Reader keyboard-wedge otomatis mengirim saat Enter.</p>
                </div>

                <button type="submit" class="btn btn-clay" data-loading-text="Menyimpan UID...">
                    <?= iconSvg('rfid', 17) ?>
                    <span>Simpan UID RFID</span>
                </button>
            </form>
        </section>

        <section class="surface-card" aria-labelledby="rfidListTitle">
            <h2 id="rfidListTitle" class="surface-card__title">Status Pendaftaran RFID (<?= $sudahRfid ?>/<?= count($pemilihList) ?>)</h2>
            <p class="surface-card__sub">Daftar siswa beserta status kartu RFID yang terhubung.</p>

            <div class="table-wrap" style="box-shadow:none;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Token</th>
                            <th>UID RFID</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($pemilihList) === 0): ?>
                        <tr>
                            <td colspan="5" style="text-align:center;padding:24px;color:var(--text-muted);">
                                Belum ada pemilih terdaftar.
                            </td>
                        </tr>
                    <?php else: foreach ($pemilihList as $p): ?>
                        <tr>
                            <td><?= e($p['nama']) ?></td>
                            <td><?= e($p['kelas']) ?></td>
                            <td class="mono"><?= e($p['token']) ?></td>
                            <td>
                                <?php if ($p['rfid_uid']): ?>
                                    <span class="mono"><?= e($p['rfid_uid']) ?></span>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);font-style:italic;">Belum terdaftar</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['rfid_uid']): ?>
                                    <form method="post" class="inline-form" onsubmit="return confirm('Hapus UID RFID dari <?= e($p['nama']) ?>?')">
                                        <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                                        <input type="hidden" name="action_type" value="hapus_uid">
                                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <?= iconSvg('trash', 15) ?>
                                            <span>Hapus UID</span>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);">Belum ada</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const voterSelect = document.getElementById('select-voter');
            const rfidInput = document.getElementById('rfid_input');
            const rfidForm = document.getElementById('form-rfid');

            if (voterSelect && rfidInput) {
                voterSelect.addEventListener('change', () => {
                    if (voterSelect.value) rfidInput.focus();
                });
            }

            if (rfidInput && rfidForm) {
                rfidInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        rfidForm.requestSubmit();
                    }
                });
            }
        });
    </script>
    <?= renderFooter() ?>
</body>
</html>
