<?php
require_once '../koneksi.php';
require_once '../session_helper.php';
require_once '../includes/layout.php';
require_once '../includes/candidate_photos.php';
requireAdmin();

$setting = $pdo->query("SELECT status_pemilihan FROM settings LIMIT 1")->fetch();
$statusPemilihan = $setting['status_pemilihan'] ?? 'ditutup';

if ($statusPemilihan !== 'ditutup') {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <?php renderHead('Hasil Belum Tersedia - E-Voting'); ?>
    </head>
    <body>
        <?php renderAdminHeader('hasil'); ?>
        <main class="center-stage">
            <section class="auth-card auth-card--wide" aria-labelledby="lockedTitle">
                <div class="auth-logo auth-logo--warning" aria-hidden="true"><?= iconSvg('lock', 26) ?></div>
                <h1 id="lockedTitle" class="auth-title">Hasil Belum Tersedia</h1>
                <p class="auth-sub" style="margin:12px 0 24px;line-height:1.6;">
                    Quick count resmi hanya dapat diakses setelah pemilihan ditutup. Tutup pemilihan terlebih dahulu melalui halaman Pengaturan.
                </p>
                <div class="form-actions" style="justify-content:center;margin-top:0;">
                    <a href="pengaturan.php" class="btn btn-clay">Buka Pengaturan</a>
                    <a href="dashboard.php" class="btn btn-secondary">Kembali ke Dashboard</a>
                </div>
            </section>
        </main>
        <?= renderFooter() ?>
    </body>
    </html>
    <?php
    exit;
}

$hasil = $pdo->query("
    SELECT c.id, c.nomor_urut, c.nama, c.kelas, c.nama_wakil_ketua, c.kelas_wakil_ketua, c.visi, c.misi,
           COUNT(v.id) AS jumlah_suara
    FROM candidates c
    LEFT JOIN votes v ON v.candidate_id = c.id
    GROUP BY c.id, c.nomor_urut, c.nama, c.kelas, c.nama_wakil_ketua, c.kelas_wakil_ketua, c.visi, c.misi
    ORDER BY c.nomor_urut ASC
")->fetchAll();
$candidatePhotosById = loadCandidatePhotos($pdo, array_column($hasil, 'id'));

$totalSuara = 0;
$maxSuara = 0;
foreach ($hasil as $h) {
    $jml = (int)$h['jumlah_suara'];
    $totalSuara += $jml;
    if ($jml > $maxSuara) {
        $maxSuara = $jml;
    }
}

$adaPemenang = ($maxSuara > 0);
$jumlahPemenang = 0;
foreach ($hasil as $h) {
    if ((int)$h['jumlah_suara'] === $maxSuara && $maxSuara > 0) {
        $jumlahPemenang++;
    }
}

$chartLabels = [];
$chartData = [];
foreach ($hasil as $h) {
    $chartLabels[] = 'No. ' . $h['nomor_urut'] . ' ' . $h['nama']
        . ($h['nama_wakil_ketua'] ? ' / Wakil: ' . $h['nama_wakil_ketua'] : '');
    $chartData[] = (int)$h['jumlah_suara'];
}

$totalPemilih = (int)$pdo->query("SELECT COUNT(*) FROM voters")->fetchColumn();
$sudahMemilih = (int)$pdo->query("SELECT COUNT(*) FROM voters WHERE status_memilih = 1")->fetchColumn();
$persentasePartisipasi = ($totalPemilih > 0) ? round(($sudahMemilih / $totalPemilih) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php renderHead('Quick Count - E-Voting', true); ?>
</head>
<body>
    <?php renderAdminHeader('hasil'); ?>

    <main class="page-shell">
        <div class="page-head">
            <div>
                <h1 class="page-title">Quick Count Hasil Pemilihan</h1>
                <p class="page-subtitle">Pemilihan telah ditutup. Berikut rekapitulasi resmi suara yang masuk.</p>
            </div>
            <span class="status-pill status-pill--open">
                <?= iconSvg('check', 16) ?>
                <span>Total <?= $totalSuara ?> Suara</span>
            </span>
        </div>

        <section class="stats-grid" aria-label="Statistik Partisipasi">
            <div class="stat-card">
                <div class="stat-value"><?= $totalPemilih ?></div>
                <div class="stat-label">Total Pemilih</div>
            </div>
            <div class="stat-card">
                <div class="stat-value stat-value--emerald"><?= $sudahMemilih ?></div>
                <div class="stat-label">Sudah Memilih</div>
            </div>
            <div class="stat-card">
                <div class="stat-value stat-value--danger"><?= $totalPemilih - $sudahMemilih ?></div>
                <div class="stat-label">Belum Memilih</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $persentasePartisipasi ?>%</div>
                <div class="stat-label">Partisipasi</div>
            </div>
        </section>

        <?php if ($jumlahPemenang > 1): ?>
            <div class="alert alert-warning" role="status">
                <?= iconSvg('alert', 18) ?>
                <span>Terdapat <strong><?= $jumlahPemenang ?> pasangan</strong> dengan suara terbanyak yang sama (seri). Diperlukan keputusan lanjutan panitia.</span>
            </div>
        <?php elseif ($adaPemenang): ?>
            <div class="alert alert-success" role="status">
                <?= iconSvg('check', 18) ?>
                <span>
                    Pasangan dengan suara terbanyak:
                    <strong>
                        <?php
                        foreach ($hasil as $h) {
                            if ((int)$h['jumlah_suara'] === $maxSuara) {
                                echo 'No. ' . (int)$h['nomor_urut'] . ' - Ketua: ' . e($h['nama']);
                                echo !empty($h['nama_wakil_ketua'])
                                    ? ' · Wakil Ketua: ' . e($h['nama_wakil_ketua'])
                                    : ' · Wakil Ketua belum ditentukan';
                                break;
                            }
                        }
                        ?>
                    </strong>
                </span>
            </div>
        <?php else: ?>
            <div class="alert alert-warning" role="status">
                <?= iconSvg('alert', 18) ?>
                <span>Belum ada suara masuk sehingga pemenang belum dapat ditentukan.</span>
            </div>
        <?php endif; ?>

        <section class="surface-card" aria-labelledby="chartTitle">
            <h2 id="chartTitle" class="surface-card__title">Grafik Perolehan Suara</h2>
            <p class="surface-card__sub">Visualisasi perbandingan suara antar pasangan calon.</p>
            <div class="chart-container" id="chartBox">
                <canvas id="chartHasil"></canvas>
            </div>
            <p class="field-hint" id="chartFallback" style="display:none;">
                Grafik interaktif tidak dapat dimuat (periksa koneksi internet untuk CDN Chart.js). Rincian suara lengkap tetap tersedia di bawah.
            </p>
        </section>

        <section aria-labelledby="detailTitle">
            <h2 id="detailTitle" class="section-heading">Rincian Perolehan Suara</h2>
            <?php if (count($hasil) === 0): ?>
                <div class="empty-state">
                    <?= iconSvg('users', 36) ?>
                    <h3>Belum Ada Kandidat</h3>
                    <p>Tidak ada kandidat yang tercatat dalam pemilihan ini.</p>
                </div>
            <?php else: ?>
                <div class="result-list">
                    <?php foreach ($hasil as $h):
                        $jml = (int)$h['jumlah_suara'];
                        $pct = ($totalSuara > 0) ? round(($jml / $totalSuara) * 100, 1) : 0;
                        $isWinner = ($adaPemenang && $jml === $maxSuara);
                        $isTie = ($isWinner && $jumlahPemenang > 1);
                        $candidatePhotos = $candidatePhotosById[(int)$h['id']] ?? [];
                        $photoPath = null;
                        foreach ($candidatePhotos as $photo) {
                            $fileName = basename($photo['file_name']);
                            if (is_file('../uploads/kandidat/' . $fileName)) {
                                $photoPath = $fileName;
                                break;
                            }
                        }
                    ?>
                        <article class="result-card <?= $isWinner ? 'is-winner' : '' ?>">
                            <span class="ballot-badge"><?= (int)$h['nomor_urut'] ?></span>

                            <?php if ($photoPath): ?>
                                <img src="../uploads/kandidat/<?= e($photoPath) ?>"
                                     class="result-photo"
                                     width="68"
                                     height="68"
                                     alt="Foto <?= e($h['nama']) ?>">
                            <?php else: ?>
                                <div class="result-photo" aria-hidden="true"><?= iconSvg('user', 26) ?></div>
                            <?php endif; ?>

                            <div class="result-info">
                                <h3 class="result-title">
                                    <span><?= e($h['nama']) ?></span>
                                    <?php if ($isTie): ?>
                                        <span class="status-pill status-pill--warn">Seri</span>
                                    <?php elseif ($isWinner): ?>
                                        <span class="status-pill status-pill--open">Suara Terbanyak</span>
                                    <?php endif; ?>
                                </h3>
                                <div class="result-class">Kelas Ketua: <?= e($h['kelas']) ?></div>
                                <div class="result-vice">
                                    Wakil Ketua:
                                    <?= !empty($h['nama_wakil_ketua'])
                                        ? e($h['nama_wakil_ketua']) . ' · Kelas ' . e($h['kelas_wakil_ketua'])
                                        : 'Belum ditentukan' ?>
                                </div>
                                <div class="progress-track" style="height:12px;">
                                    <div class="progress-fill <?= $isWinner ? 'progress-fill--emerald' : '' ?>"
                                         style="width: <?= ($totalSuara > 0) ? round(($jml / $totalSuara) * 100) : 0 ?>%;"></div>
                                </div>
                            </div>

                            <div class="result-score">
                                <div class="result-score__num"><?= $jml ?></div>
                                <div class="result-score__pct"><?= $pct ?>%</div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvas = document.getElementById('chartHasil');
            const fallback = document.getElementById('chartFallback');
            const chartBox = document.getElementById('chartBox');
            if (!canvas) return;

            if (typeof Chart === 'undefined') {
                if (chartBox) chartBox.style.display = 'none';
                if (fallback) fallback.style.display = 'block';
                return;
            }

            const total = <?= (int)$totalSuara ?>;
            const dark = document.documentElement.dataset.theme === 'dark';
            const textColor = dark ? '#D1D5DB' : '#334155';
            const gridColor = dark
                ? 'rgba(203, 213, 225, 0.18)'
                : 'rgba(30, 58, 95, 0.12)';
            const chart = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode($chartLabels) ?>,
                    datasets: [{
                        label: 'Jumlah Suara',
                        data: <?= json_encode($chartData) ?>,
                        backgroundColor: dark ? '#93C5FD' : '#1E3A5F',
                        borderRadius: 10,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const val = context.parsed.y;
                                    const pct = total > 0 ? ((val / total) * 100).toFixed(1) : 0;
                                    return val + ' suara (' + pct + '%)';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, stepSize: 1, color: textColor },
                            grid: { color: gridColor },
                            title: { display: true, text: 'Jumlah Suara', color: textColor }
                        },
                        x: {
                            ticks: { color: textColor },
                            grid: { display: false },
                            title: { display: true, text: 'Kandidat', color: textColor }
                        }
                    }
                }
            });

            document.addEventListener('evoting:themechange', (event) => {
                const dark = event.detail === 'dark';
                const textColor = dark ? '#D1D5DB' : '#334155';
                chart.data.datasets[0].backgroundColor = dark ? '#93C5FD' : '#1E3A5F';
                chart.options.scales.x.ticks.color = textColor;
                chart.options.scales.x.title.color = textColor;
                chart.options.scales.y.ticks.color = textColor;
                chart.options.scales.y.title.color = textColor;
                chart.options.scales.y.grid.color = dark
                    ? 'rgba(203, 213, 225, 0.18)'
                    : 'rgba(30, 58, 95, 0.12)';
                chart.update();
            });
        });
    </script>
    <?= renderFooter() ?>
</body>
</html>
