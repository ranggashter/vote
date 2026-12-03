document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Admin Nav Toggle
    const navToggle = document.querySelector('[data-nav-toggle]');
    const adminNav = document.getElementById('adminNav');
    const adminSidebar = document.getElementById('adminSidebar');
    const navBackdrop = document.querySelector('[data-nav-backdrop]');
    if (navToggle && adminNav && adminSidebar && navBackdrop) {
        function setAdminNavOpen(open, restoreFocus = false) {
            const isMobile = window.matchMedia('(max-width: 960px)').matches;
            const isOpen = isMobile && open;
            navToggle.setAttribute('aria-expanded', String(isOpen));
            adminSidebar.classList.toggle('is-open', isOpen);
            navBackdrop.classList.toggle('is-open', isOpen);
            adminSidebar.setAttribute('aria-hidden', String(isMobile && !isOpen));
            navBackdrop.setAttribute('aria-hidden', String(!isOpen));
            adminSidebar.toggleAttribute('inert', isMobile && !isOpen);
            document.body.classList.toggle('admin-nav-open', isOpen);

            if (isOpen) {
                const firstLink = adminNav.querySelector('a[href]');
                if (firstLink) firstLink.focus();
            } else if (restoreFocus) {
                navToggle.focus();
            }
        }

        navToggle.addEventListener('click', () => {
            const isOpen = navToggle.getAttribute('aria-expanded') === 'true';
            setAdminNavOpen(!isOpen, isOpen);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && adminSidebar.classList.contains('is-open')) {
                setAdminNavOpen(false, true);
            }
        });

        navBackdrop.addEventListener('click', () => setAdminNavOpen(false, true));
        adminNav.querySelectorAll('a[href]').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.matchMedia('(max-width: 960px)').matches) setAdminNavOpen(false);
            });
        });
        window.addEventListener('resize', () => setAdminNavOpen(false));
        setAdminNavOpen(false);
    }

    // 2. Copy Token button with inline feedback (no blocking alert)
    document.querySelectorAll('[data-copy-target]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const target = document.getElementById(btn.dataset.copyTarget);
            const feedback = document.getElementById(btn.dataset.copyFeedback || '');
            if (!target) return;

            const text = target.textContent.trim();
            let copied = false;

            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(text);
                    copied = true;
                } catch (_) {
                    copied = false;
                }
            }

            if (!copied) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'absolute';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                copied = document.execCommand('copy');
                document.body.removeChild(ta);
            }

            if (feedback) {
                feedback.textContent = copied
                    ? 'Token ' + text + ' disalin ke clipboard.'
                    : 'Salin manual token: ' + text;
            }
        });
    });

    // 3. Loading feedback on forms with [data-loading-text]
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && submitBtn.dataset.loadingText) {
                submitBtn.disabled = true;
                submitBtn.textContent = submitBtn.dataset.loadingText;
            }
        });
    });

    document.querySelectorAll('[data-photo-uploader]').forEach((uploader) => {
        const input = uploader.querySelector('input[type="file"]');
        const dropzone = uploader.querySelector('[data-photo-dropzone]');
        const preview = uploader.querySelector('[data-photo-preview]');
        const status = uploader.querySelector('[data-photo-status]');
        if (!input || !dropzone || !preview || !status) return;

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const maxFileSize = 2 * 1024 * 1024;
        let selectedFiles = [];
        let previewUrls = [];

        function renderPreview() {
            previewUrls.forEach((url) => URL.revokeObjectURL(url));
            previewUrls = [];
            preview.replaceChildren();

            selectedFiles.forEach((file, index) => {
                const item = document.createElement('div');
                item.className = 'photo-upload-item';

                const image = document.createElement('img');
                image.src = URL.createObjectURL(file);
                image.alt = 'Pratinjau ' + file.name;
                previewUrls.push(image.src);

                const fileName = document.createElement('span');
                fileName.className = 'photo-upload-item__name';
                fileName.textContent = file.name;

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'photo-upload-item__remove';
                removeButton.textContent = 'Hapus pilihan';
                removeButton.setAttribute('aria-label', 'Hapus ' + file.name);
                removeButton.addEventListener('click', () => {
                    selectedFiles.splice(index, 1);
                    syncInputFiles();
                });

                item.append(image, fileName, removeButton);
                preview.appendChild(item);
            });

            status.textContent = selectedFiles.length
                ? selectedFiles.length + ' foto baru siap diunggah.'
                : 'Belum ada foto baru dipilih.';
        }

        function syncInputFiles() {
            const transfer = new DataTransfer();
            selectedFiles.forEach((file) => transfer.items.add(file));
            input.files = transfer.files;
            renderPreview();
        }

        function addFiles(fileList) {
            const incomingFiles = Array.from(fileList);
            if (!incomingFiles.length) return;

            const knownFiles = new Set(selectedFiles.map((file) =>
                [file.name, file.size, file.lastModified].join(':')
            ));
            let added = 0;
            let rejected = 0;
            let duplicates = 0;

            incomingFiles.forEach((file) => {
                if (!allowedTypes.includes(file.type) || file.size > maxFileSize) {
                    rejected++;
                    return;
                }

                const key = [file.name, file.size, file.lastModified].join(':');
                if (knownFiles.has(key)) {
                    duplicates++;
                    return;
                }

                knownFiles.add(key);
                selectedFiles.push(file);
                added++;
            });

            syncInputFiles();
            const messages = [];
            if (added) messages.push(added + ' foto ditambahkan.');
            if (duplicates) messages.push(duplicates + ' foto duplikat dilewati.');
            if (rejected) messages.push(rejected + ' file dilewati; gunakan JPG, PNG, atau WEBP maksimal 2 MB per foto.');
            status.textContent = messages.join(' ') || 'Tidak ada foto baru ditambahkan.';
        }

        input.addEventListener('change', () => {
            const files = Array.from(input.files || []);
            input.value = '';
            addFiles(files);
        });

        input.addEventListener('focus', () => dropzone.classList.add('is-focused'));
        input.addEventListener('blur', () => dropzone.classList.remove('is-focused'));

        ['dragenter', 'dragover'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', (event) => {
            if (event.dataTransfer) addFiles(event.dataTransfer.files);
        });
    });

    document.querySelectorAll('[data-photo-stack]').forEach((stack) => {
        const cards = Array.from(stack.querySelectorAll('[data-stack-card]'));
        const cardsRegion = stack.querySelector('[data-stack-cards]');
        const controls = stack.querySelector('[data-stack-controls]');
        const counter = stack.querySelector('[data-stack-count]');
        const previousButton = stack.querySelector('[data-stack-prev]');
        const nextButton = stack.querySelector('[data-stack-next]');
        if (!cards.length || !cardsRegion) return;

        let currentIndex = 0;
        let pointerStart = null;
        let activePointerId = null;
        let suppressClick = false;

        function renderStack() {
            cards.forEach((card, index) => {
                const depth = (index - currentIndex + cards.length) % cards.length;
                card.dataset.depth = depth < 3 ? String(depth) : 'hidden';
                card.hidden = depth > 2;
                card.setAttribute('aria-hidden', depth === 0 ? 'false' : 'true');
                card.style.setProperty('--stack-drag-x', '0');
            });

            if (counter) counter.textContent = (currentIndex + 1) + ' / ' + cards.length;
        }

        function moveStack(direction) {
            currentIndex = (currentIndex + direction + cards.length) % cards.length;
            renderStack();
        }

        function finishStackGesture(distance) {
            pointerStart = null;
            activePointerId = null;
            cardsRegion.classList.remove('is-dragging');

            if (Math.abs(distance) > 48) {
                suppressClick = true;
                moveStack(distance < 0 ? 1 : -1);
                window.setTimeout(() => {
                    suppressClick = false;
                }, 250);
                return;
            }

            const activeCard = cards.find((card) => card.dataset.depth === '0');
            if (activeCard) activeCard.style.setProperty('--stack-drag-x', '0');
        }

        if (cards.length > 1 && controls) controls.hidden = false;
        if (previousButton) previousButton.addEventListener('click', () => moveStack(-1));
        if (nextButton) nextButton.addEventListener('click', () => moveStack(1));

        cardsRegion.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                moveStack(-1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                moveStack(1);
            }
        });

        cardsRegion.addEventListener('pointerdown', (event) => {
            if (cards.length < 2) return;
            pointerStart = event.clientX;
            activePointerId = event.pointerId;
            cardsRegion.classList.add('is-dragging');
        });

        window.addEventListener('pointermove', (event) => {
            if (pointerStart === null || event.pointerId !== activePointerId) return;
            const distance = event.clientX - pointerStart;
            const activeCard = cards.find((card) => card.dataset.depth === '0');
            if (activeCard) activeCard.style.setProperty('--stack-drag-x', distance + 'px');
        });

        window.addEventListener('pointerup', (event) => {
            if (pointerStart === null || event.pointerId !== activePointerId) return;
            finishStackGesture(event.clientX - pointerStart);
        });

        window.addEventListener('pointercancel', (event) => {
            if (event.pointerId !== activePointerId) return;
            finishStackGesture(event.clientX - pointerStart);
        });

        cardsRegion.addEventListener('click', () => {
            if (cards.length > 1 && !suppressClick) moveStack(1);
        });

        renderStack();
    });
});

// Theme toggle (light/dark) with localStorage persistence (R-21, R-34)
(function () {
    const html = document.documentElement;
    const KEY = 'evoting-theme';
    const ICON_SUN = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" class="icon-svg" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>';
    const ICON_MOON = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" class="icon-svg" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79"/></svg>';

    function applyTheme(theme) {
        html.dataset.theme = theme;
        localStorage.setItem(KEY, theme);
        const btn = document.querySelector('[data-theme-toggle]');
        if (!btn) return;
        const icon = btn.querySelector('.theme-icon');
        const label = btn.querySelector('.theme-label');
        const isDark = theme === 'dark';
        if (icon) icon.innerHTML = isDark ? ICON_SUN : ICON_MOON;
        if (label) {
            label.textContent = isDark ? 'Mode terang' : 'Mode gelap';
            btn.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
        }
        document.dispatchEvent(new CustomEvent('evoting:themechange', { detail: theme }));
    }

    document.addEventListener('DOMContentLoaded', () => {
        const saved = localStorage.getItem(KEY);
        const theme = saved === 'dark' ? 'dark' : 'light';
        applyTheme(theme);

        const btn = document.querySelector('[data-theme-toggle]');
        if (btn) {
            btn.addEventListener('click', () => {
                const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
                applyTheme(next);
            });
        }
    });
})();
