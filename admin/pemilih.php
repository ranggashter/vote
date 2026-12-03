<?php
require_once '../koneksi.php';
require_once '../session_helper.php';
require_once '../includes/layout.php';
require_once '../includes/token.php';
requireAdmin();

$aksi  = $_GET['aksi'] ?? 'list';
$pesan = '';
$error = '';
$tokenOtomatis = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif (($_POST['action_type'] ?? '') === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM voters WHERE id = ?")->execute([$id]);
            $pesan = 'Pemilih berhasil dihapus.';
        } catch (PDOException $e) {
            $error = 'Gagal menghapus pemilih (kemungkinan sudah memiliki suara tercatat).';
        }
        $aksi = 'list';
    } else {
        $nama     = trim($_POST['nama'] ?? '');
        $kelas    = trim($_POST['kelas'] ?? '');
        $token    = strtoupper(trim($_POST['token'] ?? ''));
        $rfid_uid = strtoupper(trim($_POST['rfid_uid'] ?? ''));
        $id_edit  = (int)($_POST['id'] ?? 0);
        $aksi     = $id_edit > 0 ? 'edit' : 'tambah';

        if ($nama === '' || $kelas === '') {
            $error = 'Nama dan kelas wajib diisi.';
        } elseif ($id_edit > 0 && $token === '') {
            $error = 'Token wajib diisi saat mengubah data pemilih.';
        } elseif ($token !== '' && !preg_match('/^[A-Z0-9]{4,50}$/', $token)) {
            $error = 'Token hanya boleh huruf atau angka, 4 sampai 50 karakter.';
        } elseif ($rfid_uid !== '' && !preg_match('/^[A-Z0-9]{4,100}$/', $rfid_uid)) {
            $error = 'UID RFID hanya boleh huruf atau angka, 4 sampai 100 karakter.';
        } else {
            if ($token === '') {
                try {
                    $token = generateToken($pdo);
                    $tokenOtomatis = $token;
                } catch (RuntimeException $e) {
                    $error = $e->getMessage();
                }
            }

            if ($error === '') {
                $stmt = $pdo->prepare("SELECT id FROM voters WHERE token = ? AND id <> ?");
                $stmt->execute([$token, $id_edit]);
                if ($stmt->fetch()) {
                    $error = 'Token sudah dipakai pemilih lain.';
                }
            }

            if ($error === '' && $rfid_uid !== '') {
                $stmt = $pdo->prepare("SELECT id FROM voters WHERE rfid_uid = ? AND id <> ?");
                $stmt->execute([$rfid_uid, $id_edit]);
                if ($stmt->fetch()) {
                    $error = 'UID RFID sudah dipakai pemilih lain.';
                }
            }
        }

        if ($error === '') {
            try {
                $rfidVal = ($rfid_uid === '') ? null : $rfid_uid;

                if ($id_edit > 0) {
                    $stmt = $pdo->prepare("UPDATE voters SET nama=?, kelas=?, token=?, rfid_uid=? WHERE id=?");
                    $stmt->execute([$nama, $kelas, $token, $rfidVal, $id_edit]);
                    $pesan = 'Data pemilih berhasil diperbarui.';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO voters (nama, kelas, token, rfid_uid, status_memilih) VALUES (?,?,?,?,0)");
                    $stmt->execute([$nama, $kelas, $token, $rfidVal]);
                    $pesan = $tokenOtomatis !== ''
                        ? 'Pemilih berhasil ditambahkan. Token otomatis yang perlu dibagikan: ' . $tokenOtomatis
                        : 'Pemilih berhasil ditambahkan.';
                }
                $aksi = 'list';
            } catch (PDOException $e) {
                $error = ($e->getCode() === '23000')
                    ? 'Token atau UID RFID sudah dipakai (duplikat).'
                    : 'Gagal menyimpan: ' . $e->getMessage();
            }
        }
    }
}

$editData = null;
if ($aksi === 'edit') {
    $editId = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
    if ($editId > 0) {
        $stmt = $pdo->prepare("SELECT * FROM voters WHERE id = ?");
        $stmt->execute([$editId]);
        $editData = $stmt->fetch();
    }
    if (!$editData) {
        $error = $error ?: 'Pemilih tidak ditemukan.';
        $aksi = 'list';
    }
}

$pemilihList = $pdo->query("SELECT * FROM voters ORDER BY id ASC")->fetchAll();
$total = count($pemilihList);
$sudah = 0;
$rfidTerdaftar = 0;
foreach ($pemilihList as $p) {
    if ((int)$p['status_memilih'] === 1) $sudah++;
    if (!empty($p['rfid_uid'])) $rfidTerdaftar++;
}
$belum = $total - $sudah;

$prefillToken = $_POST['token'] ?? ($editData['token'] ?? strtoupper(trim($_GET['token'] ?? '')));
$tokenCsrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead('Manajemen Pemilih - E-Voting'); ?>
</head>
<body>
    <?php renderAdminHeader('pemilih'); ?>

    <main class="page-shell">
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

        <?php if ($aksi === 'tambah' || $aksi === 'edit'): ?>
            <div class="page-head">
                <div>
                    <h1 class="page-title"><?= $aksi === 'edit' ? 'Edit Pemilih' : 'Tambah Pemilih' ?></h1>
                    <p class="page-subtitle">Isi data siswa beserta token unik dan UID RFID bila tersedia.</p>
                </div>
                <a href="pemilih.php" class="btn btn-secondary">
                    <?= iconSvg('arrow-left', 16) ?>
                    <span>Kembali ke Daftar</span>
                </a>
            </div>

            <div class="surface-card form-box">
                <form method="post" autocomplete="off" data-loading-form>
                    <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                    <input type="hidden" name="id" value="<?= (int)($editData['id'] ?? ($_POST['id'] ?? 0)) ?>">

                    <div class="field-row">
                        <div class="field">
                            <label class="field-label" for="nama_pemilih">Nama Lengkap</label>
                            <input class="input" type="text" id="nama_pemilih" name="nama" required
                                   value="<?= e($_POST['nama'] ?? ($editData['nama'] ?? '')) ?>">
                        </div>
                        <div class="field">
                            <label class="field-label" for="kelas_pemilih">Kelas</label>
                            <input class="input" type="text" id="kelas_pemilih" name="kelas" required
                                   value="<?= e($_POST['kelas'] ?? ($editData['kelas'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="field">
                        <label class="field-label" for="token_pemilih">
                            Token Pemilih<?= $aksi === 'tambah' ? ' (opsional)' : '' ?>
                        </label>
                        <input class="input mono" type="text" id="token_pemilih" name="token"
                               <?= $aksi === 'edit' ? 'required' : '' ?>
                               placeholder="Contoh: EV006F"
                               value="<?= e($prefillToken) ?>">
                        <p class="field-hint">
                            <?= $aksi === 'tambah'
                                ? 'Kosongkan untuk membuat token unik secara otomatis.'
                                : 'Gunakan huruf atau angka (4-50 karakter) dan pastikan unik.' ?>
                        </p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="rfid_pemilih">UID RFID (opsional)</label>
                        <input class="input mono" type="text" id="rfid_pemilih" name="rfid_uid"
                               placeholder="Contoh: A1B2C3D4"
                               value="<?= e($_POST['rfid_uid'] ?? ($editData['rfid_uid'] ?? '')) ?>">
                        <p class="field-hint">Kosongkan bila pemilih hanya login menggunakan token.</p>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-clay" data-loading-text="Menyimpan...">Simpan Pemilih</button>
                        <a href="pemilih.php" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <div class="page-head">
                <div>
                    <h1 class="page-title">Daftar Pemilih</h1>
                    <p class="page-subtitle">Kelola data pemilih, token akses, dan status hak suara.</p>
                </div>
                <div class="toolbar-actions">
                    <a href="pemilih.php?aksi=tambah" class="btn btn-clay">
                        <?= iconSvg('plus', 17) ?>
                        <span>Tambah Pemilih</span>
                    </a>
                    <a href="buat_token.php" class="btn btn-secondary">
                        <?= iconSvg('key', 16) ?>
                        <span>Generate Token</span>
                    </a>
                    <a href="daftar_rfid.php" class="btn btn-secondary">
                        <?= iconSvg('rfid', 16) ?>
                        <span>Daftarkan RFID</span>
                    </a>
                    <a href="export_pemilih.php"
                       class="btn btn-secondary"
                       title="CSV siap dibuka di Excel; token dan UID RFID tidak disertakan."
                       aria-label="Ekspor daftar pemilih sebagai CSV tanpa token dan UID RFID">
                        <?= iconSvg('download', 16) ?>
                        <span>Ekspor CSV</span>
                    </a>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?= $total ?></div>
                    <div class="stat-label">Total Pemilih</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value stat-value--emerald"><?= $sudah ?></div>
                    <div class="stat-label">Sudah Memilih</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value stat-value--danger"><?= $belum ?></div>
                    <div class="stat-label">Belum Memilih</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $rfidTerdaftar ?></div>
                    <div class="stat-label">RFID Terdaftar</div>
                </div>
            </div>

            <div class="toolbar">
                <div style="min-width:260px;flex:1;max-width:360px;">
                    <label class="sr-only" for="searchPemilih">Cari pemilih</label>
                    <input class="input" type="search" id="searchPemilih" placeholder="Cari nama, kelas, token, atau RFID...">
                </div>
            </div>

            <div class="table-wrap">
                <table class="data-table" id="tabelPemilih">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Token</th>
                            <th>UID RFID</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($pemilihList) === 0): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;padding:32px;color:var(--text-muted);">
                                Belum ada pemilih. Klik "Tambah Pemilih" untuk memulai.
                            </td>
                        </tr>
                    <?php else: $no = 1; foreach ($pemilihList as $p): ?>
                        <tr>
                            <td class="tabular"><?= $no++ ?></td>
                            <td><?= e($p['nama']) ?></td>
                            <td><?= e($p['kelas']) ?></td>
                            <td class="mono"><?= e($p['token']) ?></td>
                            <td class="mono"><?= $p['rfid_uid'] ? e($p['rfid_uid']) : '<span style="color:var(--text-muted)">Belum ada</span>' ?></td>
                            <td>
                                <?php if ((int)$p['status_memilih'] === 1): ?>
                                    <span class="status-pill status-pill--open">Sudah Memilih</span>
                                <?php else: ?>
                                    <span class="status-pill status-pill--warn">Belum Memilih</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="pemilih.php?aksi=edit&id=<?= (int)$p['id'] ?>"
                                       class="btn btn-secondary btn-sm"
                                       aria-label="Edit <?= e($p['nama']) ?>">
                                        <?= iconSvg('edit', 15) ?>
                                        <span>Edit</span>
                                    </a>
                                    <form method="post" class="inline-form" onsubmit="return confirm('Hapus pemilih <?= e($p['nama']) ?>?')">
                                        <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                                        <input type="hidden" name="action_type" value="hapus">
                                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                        <button type="submit"
                                                class="btn btn-danger btn-sm"
                                                aria-label="Hapus <?= e($p['nama']) ?>">
                                            <?= iconSvg('trash', 15) ?>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const searchInput = document.getElementById('searchPemilih');
                    const rows = document.querySelectorAll('#tabelPemilih tbody tr');
                    if (!searchInput) return;

                    searchInput.addEventListener('input', () => {
                        const q = searchInput.value.trim().toLowerCase();
                        rows.forEach((row) => {
                            if (row.children.length < 2) return;
                            const text = row.textContent.toLowerCase();
                            row.style.display = text.includes(q) ? '' : 'none';
                        });
                    });
                });
            </script>
        <?php endif; ?>
    </main>
    <?= renderFooter() ?>
</body>
</html>
