<?php
/**
 * Shared layout helpers: HTML head, purposeful inline SVG icons, and admin navigation.
 */

function iconSvg(string $name, int $size = 20): string {
    $paths = [
        'ballot'     => '<path d="M9 12l2 2 4-4"/><path d="M5 7c0-1.1.9-2 2-2h10a2 2 0 0 1 2 2v12H5V7z"/><path d="M3 19h18"/>',
        'user'       => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users'      => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'key'        => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="M21 2l-9.6 9.6"/><path d="M15.5 7.5l3 3L22 7l-3-3"/>',
        'rfid'       => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M7 10h2"/><path d="M14.5 9.5a3.5 3.5 0 0 1 0 5"/><path d="M17 8a6 6 0 0 1 0 8"/>',
        'sliders'    => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'chart'      => '<path d="M3 3v18h18"/><rect x="7" y="10" width="3" height="7" rx="1"/><rect x="12" y="6" width="3" height="11" rx="1"/><rect x="17" y="13" width="3" height="4" rx="1"/>',
        'check'      => '<circle cx="12" cy="12" r="9"/><path d="M9 12l2 2 4-4"/>',
        'lock'       => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'alert'      => '<circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        'logout'     => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'arrow-left' => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'plus'       => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit'       => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
        'trash'      => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'copy'       => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'download'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'menu'       => '<line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/>',
        'close'      => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'sun'        => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
        'moon'       => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79"/>',
        'dashboard'  => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
    ];

    $inner = $paths[$name] ?? $paths['ballot'];
    return '<svg class="icon-svg" width="' . (int)$size . '" height="' . (int)$size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}

function renderHead(string $title, bool $withChart = false): void {
    $base = e(baseUrl());
    ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
    <script src="<?= $base ?>assets/js/app.js" defer></script>
    <?php if ($withChart): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>
    <?php endif;
}

function renderFooter(): void {
    ?>
    <footer class="site-footer" aria-label="Footer">
        <div class="footer-inner">
            <div class="footer-branding">
                <span class="footer-brand" aria-hidden="true"><?= iconSvg('ballot', 18) ?></span>
                <span class="footer-text">
                    <strong>E-Voting Sekolah</strong>
                    <span class="footer-divider" aria-hidden="true">•</span>
                    <span>M. RANGGA DWI PRAMUDYA * 2026</span>
                </span>
            </div>
            <button type="button" class="theme-toggle" data-theme-toggle aria-label="Aktifkan mode gelap" title="Ganti tema tampilan">
                <span class="theme-icon" aria-hidden="true"><?= iconSvg('moon', 17) ?></span>
                <span class="theme-label">Mode gelap</span>
            </button>
        </div>
    </footer>
    <?php
}

function renderAdminHeader(string $activeSlug): void {
    $navItems = [
        'dashboard'  => ['href' => 'dashboard.php',  'label' => 'Ringkasan',          'icon' => 'dashboard'],
        'kandidat'   => ['href' => 'kandidat.php',   'label' => 'Pasangan Calon',     'icon' => 'users'],
        'pemilih'    => ['href' => 'pemilih.php',    'label' => 'Daftar Pemilih',     'icon' => 'user'],
        'buat_token' => ['href' => 'buat_token.php', 'label' => 'Token Pemilih',      'icon' => 'key'],
        'daftar_rfid'=> ['href' => 'daftar_rfid.php','label' => 'Pendaftaran RFID',   'icon' => 'rfid'],
        'pengaturan' => ['href' => 'pengaturan.php', 'label' => 'Status Pemilihan',   'icon' => 'sliders'],
        'hasil'      => ['href' => 'hasil.php',      'label' => 'Hasil Pemilihan',    'icon' => 'chart'],
    ];
    $navigationGroups = [
        'PEMANTAUAN' => ['dashboard'],
        'DATA PEMILIHAN' => ['kandidat', 'pemilih'],
        'AKSES PEMILIH' => ['buat_token', 'daftar_rfid'],
        'PELAKSANAAN' => ['pengaturan', 'hasil'],
    ];
    $activeLabel = $navItems[$activeSlug]['label'] ?? 'Panel Panitia';
    ?>
    <aside class="admin-sidebar" id="adminSidebar" aria-label="Navigasi panitia" aria-hidden="false">
        <a href="dashboard.php" class="brand admin-sidebar__brand">
            <span class="brand-mark" aria-hidden="true"><?= iconSvg('ballot', 20) ?></span>
            <span class="brand-text">
                <span class="brand-title">E-Voting Sekolah</span>
                <span class="brand-sub">Panel Panitia</span>
            </span>
        </a>

        <div class="admin-sidebar__context">
            <span>SISTEM PEMILIHAN</span>
            <strong>Ketua Organisasi</strong>
        </div>

        <nav class="admin-sidebar-nav" id="adminNav" aria-label="Navigasi admin">
            <?php foreach ($navigationGroups as $groupLabel => $slugs): ?>
                <div class="admin-sidebar-group">
                    <p class="admin-sidebar-group__label"><?= e($groupLabel) ?></p>
                    <?php foreach ($slugs as $slug):
                        $item = $navItems[$slug];
                        $isActive = $slug === $activeSlug;
                    ?>
                        <a href="<?= e($item['href']) ?>"
                           class="nav-link <?= $isActive ? 'is-active' : '' ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <?= iconSvg($item['icon'], 18) ?>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="admin-sidebar__footer">
            <a href="../logout.php" class="nav-link nav-logout">
                <?= iconSvg('logout', 18) ?>
                <span>Keluar dari panel</span>
            </a>
        </div>
    </aside>

    <div class="admin-sidebar-backdrop" data-nav-backdrop aria-hidden="true"></div>
    <header class="admin-mobile-bar">
        <button type="button"
                class="nav-toggle"
                data-nav-toggle
                aria-expanded="false"
                aria-controls="adminNav"
                aria-label="Buka navigasi panitia">
            <span class="nav-toggle__menu"><?= iconSvg('menu', 22) ?></span>
            <span class="nav-toggle__close"><?= iconSvg('close', 22) ?></span>
        </button>
        <span class="admin-mobile-bar__brand">E-Voting Sekolah</span>
        <span class="admin-mobile-bar__section"><?= e($activeLabel) ?></span>
    </header>
    <?php
}
