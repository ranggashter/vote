<?php
require_once '../koneksi.php';
require_once '../session_helper.php';
require_once '../includes/layout.php';
require_once '../includes/candidate_photos.php';
requireAdmin();

$aksi = $_GET['aksi'] ?? 'list';
$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif (($_POST['action_type'] ?? '') === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("SELECT foto FROM candidates WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if ($row) {
                $photoStmt = $pdo->prepare("SELECT file_name FROM candidate_photos WHERE candidate_id = ?");
                $photoStmt->execute([$id]);
                $filesToRemove = array_column($photoStmt->fetchAll(), 'file_name');
                if (!empty($row['foto'])) {
                    $filesToRemove[] = $row['foto'];
                }

                $pdo->prepare("DELETE FROM candidates WHERE id = ?")->execute([$id]);
                $failedFiles = removeCandidatePhotoFiles($filesToRemove);
                if ($failedFiles) {
                    $error = 'Kandidat terhapus, tetapi beberapa file foto gagal dibersihkan dari server.';
                } else {
                    $pesan = 'Kandidat berhasil dihapus.';
                }
            } else {
                $error = 'Kandidat tidak ditemukan.';
            }
        } catch (PDOException $e) {
            $error = 'Kandidat tidak dapat dihapus karena sudah memiliki suara tercatat.';
        }
        $aksi = 'list';
    } else {
        $nomor_urut = (int)($_POST['nomor_urut'] ?? 0);
        $nama       = trim($_POST['nama'] ?? '');
        $nama_wakil_ketua = trim($_POST['nama_wakil_ketua'] ?? '');
        $kelas      = trim($_POST['kelas'] ?? '');
        $kelas_wakil_ketua = trim($_POST['kelas_wakil_ketua'] ?? '');
        $visi       = trim($_POST['visi'] ?? '');
        $misi       = trim($_POST['misi'] ?? '');
        $id_edit    = (int)($_POST['id'] ?? 0);
        $aksi       = $id_edit > 0 ? 'edit' : 'tambah';
        $wakilTidakLengkap = ($nama_wakil_ketua === '') !== ($kelas_wakil_ketua === '');

        if ($wakilTidakLengkap) {
            $error = 'Isi nama dan kelas wakil ketua, atau kosongkan keduanya.';
        } elseif ($nomor_urut <= 0 || $nama === '' || $kelas === '' || $visi === '' || $misi === '') {
            $error = 'Semua field wajib diisi dan nomor urut harus lebih dari 0.';
        }

        $newPhotoFiles = [];
        if ($error === '') {
            try {
                $newPhotoFiles = storeCandidatePhotoUploads($_FILES['fotos'] ?? []);
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
            }
        }

        if ($error === '') {
            $filesToRemove = [];
            try {
                $pdo->beginTransaction();
                if ($id_edit > 0) {
                    $stmt = $pdo->prepare("SELECT id FROM candidates WHERE id = ? FOR UPDATE");
                    $stmt->execute([$id_edit]);
                    if (!$stmt->fetch()) {
                        throw new RuntimeException('Kandidat tidak ditemukan.');
                    }

                    $stmt = $pdo->prepare("UPDATE candidates SET nomor_urut=?, nama=?, nama_wakil_ketua=?, kelas=?, kelas_wakil_ketua=?, foto=NULL, visi=?, misi=? WHERE id=?");
                    $stmt->execute([$nomor_urut, $nama, $nama_wakil_ketua ?: null, $kelas, $kelas_wakil_ketua ?: null, $visi, $misi, $id_edit]);
                    $candidateId = $id_edit;

                    $photoIds = array_values(array_unique(array_map('intval', (array)($_POST['hapus_foto'] ?? []))));
                    $photoIds = array_values(array_filter($photoIds, static function ($photoId) {
                        return $photoId > 0;
                    }));
                    if ($photoIds) {
                        $placeholders = implode(',', array_fill(0, count($photoIds), '?'));
                        $params = array_merge([$candidateId], $photoIds);
                        $stmt = $pdo->prepare(
                            "SELECT file_name FROM candidate_photos
                             WHERE candidate_id = ? AND id IN ($placeholders)"
                        );
                        $stmt->execute($params);
                        $filesToRemove = array_column($stmt->fetchAll(), 'file_name');

                        $stmt = $pdo->prepare(
                            "DELETE FROM candidate_photos
                             WHERE candidate_id = ? AND id IN ($placeholders)"
                        );
                        $stmt->execute($params);
                    }
                } else {
                    $stmt = $pdo->prepare("INSERT INTO candidates (nomor_urut, nama, nama_wakil_ketua, kelas, kelas_wakil_ketua, foto, visi, misi) VALUES (?,?,?,?,?,NULL,?,?)");
                    $stmt->execute([$nomor_urut, $nama, $nama_wakil_ketua ?: null, $kelas, $kelas_wakil_ketua ?: null, $visi, $misi]);
                    $candidateId = (int)$pdo->lastInsertId();
                }

                if ($newPhotoFiles) {
                    $photoStmt = $pdo->prepare("INSERT INTO candidate_photos (candidate_id, file_name) VALUES (?, ?)");
                    foreach ($newPhotoFiles as $fileName) {
                        $photoStmt->execute([$candidateId, $fileName]);
                    }
                }

                $pdo->commit();
                $pesan = $id_edit > 0 ? 'Data kandidat berhasil diperbarui.' : 'Kandidat berhasil ditambahkan.';
                $aksi = 'list';

                if (removeCandidatePhotoFiles($filesToRemove)) {
                    $error = 'Perubahan tersimpan, tetapi beberapa file foto lama gagal dibersihkan dari server.';
                }
            } catch (RuntimeException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $failedUploads = removeCandidatePhotoFiles($newPhotoFiles);
                $error = $e->getMessage();
                if ($failedUploads) {
                    $error .= ' Beberapa file unggahan sementara gagal dibersihkan.';
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $failedUploads = removeCandidatePhotoFiles($newPhotoFiles);
                $error = $e->getCode() === '23000'
                    ? 'Nomor urut sudah dipakai kandidat lain.'
                    : 'Gagal menyimpan data kandidat: ' . $e->getMessage();
                if ($failedUploads) {
                    $error .= ' Beberapa file unggahan sementara gagal dibersihkan.';
                }
            }
        }
    }
}

$editData = null;
if ($aksi === 'edit') {
    $editId = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
    if ($editId > 0) {
        $stmt = $pdo->prepare("SELECT * FROM candidates WHERE id = ?");
        $stmt->execute([$editId]);
        $editData = $stmt->fetch();
    }
    if (!$editData) {
        $error = $error ?: 'Kandidat tidak ditemukan.';
        $aksi = 'list';
    }
}

$editPhotos = [];
if ($editData) {
    $photosById = loadCandidatePhotos($pdo, [(int)$editData['id']]);
    $editPhotos = $photosById[(int)$editData['id']] ?? [];
}
$kandidatList = $pdo->query("SELECT * FROM candidates ORDER BY nomor_urut ASC")->fetchAll();
$candidatePhotosById = loadCandidatePhotos($pdo, array_column($kandidatList, 'id'));
$tokenCsrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead('Manajemen Kandidat - E-Voting'); ?>
</head>
<body>
    <?php renderAdminHeader('kandidat'); ?>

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
                    <h1 class="page-title"><?= $aksi === 'edit' ? 'Edit Kandidat' : 'Tambah Kandidat' ?></h1>
                    <p class="page-subtitle">Lengkapi profil, galeri foto, dan visi-misi. Wakil ketua bersifat opsional.</p>
                </div>
                <a href="kandidat.php" class="btn btn-secondary">
                    <?= iconSvg('arrow-left', 16) ?>
                    <span>Kembali ke Daftar</span>
                </a>
            </div>

            <div class="surface-card form-box">
                <form method="post" enctype="multipart/form-data" data-loading-form>
                    <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                    <input type="hidden" name="id" value="<?= (int)($editData['id'] ?? ($_POST['id'] ?? 0)) ?>">

                    <div class="field-row">
                        <div class="field">
                            <label class="field-label" for="nomor_urut">Nomor Urut</label>
                            <input class="input tabular" type="number" id="nomor_urut" name="nomor_urut" min="1" required
                                   value="<?= e($_POST['nomor_urut'] ?? ($editData['nomor_urut'] ?? '')) ?>">
                        </div>
                        <div class="field">
                            <label class="field-label" for="kelas">Kelas</label>
                            <input class="input" type="text" id="kelas" name="kelas" required
                                   value="<?= e($_POST['kelas'] ?? ($editData['kelas'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="field">
                        <label class="field-label" for="nama">Nama Ketua</label>
                        <input class="input" type="text" id="nama" name="nama" required
                               value="<?= e($_POST['nama'] ?? ($editData['nama'] ?? '')) ?>">
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label class="field-label" for="nama_wakil_ketua">Nama Wakil Ketua (opsional)</label>
                            <input class="input" type="text" id="nama_wakil_ketua" name="nama_wakil_ketua"
                                   value="<?= e($_POST['nama_wakil_ketua'] ?? ($editData['nama_wakil_ketua'] ?? '')) ?>">
                        </div>
                        <div class="field">
                            <label class="field-label" for="kelas_wakil_ketua">Kelas Wakil Ketua (opsional)</label>
                            <input class="input" type="text" id="kelas_wakil_ketua" name="kelas_wakil_ketua"
                                   value="<?= e($_POST['kelas_wakil_ketua'] ?? ($editData['kelas_wakil_ketua'] ?? '')) ?>">
                        </div>
                    </div>
                    <p class="field-hint">Isi nama dan kelas wakil bersama-sama, atau biarkan keduanya kosong.</p>

                    <div class="field">
                        <label class="field-label" for="visi">Visi</label>
                        <textarea class="textarea" id="visi" name="visi" required><?= e($_POST['visi'] ?? ($editData['visi'] ?? '')) ?></textarea>
                    </div>

                    <div class="field">
                        <label class="field-label" for="misi">Misi</label>
                        <textarea class="textarea" id="misi" name="misi" required><?= e($_POST['misi'] ?? ($editData['misi'] ?? '')) ?></textarea>
                    </div>

                    <div class="field">
                        <span class="field-label">Foto Kandidat (opsional)</span>
                        <div class="photo-upload" data-photo-uploader>
                            <label class="photo-upload-zone" for="fotos" data-photo-dropzone>
                                <?= iconSvg('plus', 22) ?>
                                <strong>Pilih atau seret foto ke sini</strong>
                                <span>JPG, PNG, atau WEBP · Maksimal 2 MB per foto</span>
                            </label>
                            <input class="photo-upload-input"
                                   type="file"
                                   id="fotos"
                                   name="fotos[]"
                                   accept="image/jpeg,image/png,image/webp"
                                   multiple>
                            <p class="photo-upload-status" data-photo-status role="status" aria-live="polite">
                                Belum ada foto baru dipilih.
                            </p>
                            <div class="photo-upload-preview" data-photo-preview></div>
                        </div>
                        <p class="field-hint">Foto baru akan ditambahkan ke galeri yang tersimpan.</p>
                        <?php if ($editPhotos): ?>
                            <div class="candidate-photo-management" aria-label="Foto kandidat yang tersimpan">
                                <?php foreach ($editPhotos as $photo):
                                    $fileName = basename($photo['file_name']);
                                    if (!is_file('../uploads/kandidat/' . $fileName)) {
                                        continue;
                                    }
                                    $markedForRemoval = array_map('intval', (array)($_POST['hapus_foto'] ?? []));
                                ?>
                                    <label class="candidate-photo-removal">
                                        <img src="../uploads/kandidat/<?= e($fileName) ?>"
                                             width="160"
                                             height="120"
                                             alt="Foto kandidat <?= e($editData['nama']) ?>">
                                        <span>
                                            <input type="checkbox"
                                                   name="hapus_foto[]"
                                                   value="<?= (int)$photo['id'] ?>"
                                                   <?= in_array((int)$photo['id'], $markedForRemoval, true) ? 'checked' : '' ?>>
                                            Hapus foto
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-clay" data-loading-text="Menyimpan...">Simpan Kandidat</button>
                        <a href="kandidat.php" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <div class="page-head">
                <div>
                    <h1 class="page-title">Daftar Kandidat (<?= count($kandidatList) ?>)</h1>
                    <p class="page-subtitle">Kelola profil kandidat yang tampil pada bilik suara pemilih.</p>
                </div>
                <a href="kandidat.php?aksi=tambah" class="btn btn-clay">
                    <?= iconSvg('plus', 17) ?>
                    <span>Tambah Kandidat</span>
                </a>
            </div>

            <?php if (count($kandidatList) === 0): ?>
                <div class="empty-state">
                    <?= iconSvg('users', 36) ?>
                    <h3>Belum Ada Kandidat</h3>
                    <p>Tambahkan kandidat terlebih dahulu sebelum membuka pemilihan.</p>
                    <a href="kandidat.php?aksi=tambah" class="btn btn-clay">Tambah Kandidat Pertama</a>
                </div>
            <?php else: ?>
                <div class="candidate-grid">
                    <?php foreach ($kandidatList as $k): ?>
                        <?php
                        $candidatePhotos = $candidatePhotosById[(int)$k['id']] ?? [];
                        $candidatePhotos = array_values(array_filter($candidatePhotos, static function ($photo) {
                            return is_file('../uploads/kandidat/' . basename($photo['file_name']));
                        }));
                        ?>
                        <article class="candidate-card">
                            <div class="candidate-media candidate-media--gallery" role="region" tabindex="0" aria-label="Galeri foto <?= e($k['nama']) ?>">
                                <?php if ($candidatePhotos): ?>
                                    <?php foreach ($candidatePhotos as $index => $photo):
                                        $fileName = basename($photo['file_name']);
                                    ?>
                                        <img src="../uploads/kandidat/<?= e($fileName) ?>"
                                             class="candidate-photo"
                                             width="400"
                                             height="300"
                                             alt="Foto <?= e($k['nama']) ?> <?= $index + 1 ?>">
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="candidate-photo--placeholder">
                                        <?= iconSvg('user', 40) ?>
                                        <span>Foto tidak tersedia</span>
                                    </div>
                                <?php endif; ?>
                            </div>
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
                                    <p class="candidate-manifesto-text candidate-manifesto-text--clamp"><?= e($k['visi']) ?></p>
                                </div>

                                <div class="candidate-actions">
                                    <a href="kandidat.php?aksi=edit&id=<?= (int)$k['id'] ?>" class="btn btn-secondary btn-sm">
                                        <?= iconSvg('edit', 15) ?>
                                        <span>Edit</span>
                                    </a>
                                    <form method="post" class="inline-form" onsubmit="return confirm('Hapus kandidat <?= e($k['nama']) ?>?')">
                                        <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                                        <input type="hidden" name="action_type" value="hapus">
                                        <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <?= iconSvg('trash', 15) ?>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
    <?= renderFooter() ?>
</body>
</html>
