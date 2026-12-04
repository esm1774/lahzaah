/**
 * لحظة — معرض الصور العام + Lightbox
 */
(function () {
    'use strict';

    var grid = document.getElementById('gallery-grid');
    var box = document.getElementById('lightbox');

    if (!grid || !box) {
        return;
    }

    var imageEl = document.getElementById('lightbox-image');
    var captionEl = document.getElementById('lightbox-caption');
    var captionName = document.getElementById('lightbox-caption-name');
    var captionDims = document.getElementById('lightbox-caption-dims');
    var counterEl = document.getElementById('lightbox-counter');
    var closeBtn = document.getElementById('lightbox-close');
    var prevBtn = document.getElementById('lightbox-prev');
    var nextBtn = document.getElementById('lightbox-next');
    var backdrop = document.getElementById('lightbox-backdrop');

    var items = Array.prototype.slice.call(grid.querySelectorAll('.gallery-item'));
    var current = -1;
    var lastFocused = null;

    function total() {
        return items.length;
    }

    function show(index) {
        if (total() === 0) {
            return;
        }

        current = (index + total()) % total();

        var item = items[current];
        var src = item.getAttribute('data-src') || '';
        var guest = item.getAttribute('data-guest') || '';

        imageEl.setAttribute('src', src);
        imageEl.setAttribute('alt', guest !== '' ? 'صورة من ' + guest : 'صورة');

        var dims = '';
        var w = item.getAttribute('data-width');
        var h = item.getAttribute('data-height');
        if (w && h) {
            dims = w + '×' + h;
        }

        if (captionName) {
            captionName.textContent = guest !== '' ? '📷 ' + guest : '';
        }
        if (captionDims) {
            captionDims.textContent = dims;
        }
        if (captionEl) {
            captionEl.classList.toggle('hidden', guest === '' && dims === '');
        }

        if (counterEl) {
            counterEl.textContent = (current + 1) + ' / ' + total();
        }

        var single = total() === 1;
        if (prevBtn) { prevBtn.classList.toggle('hidden', single); }
        if (nextBtn) { nextBtn.classList.toggle('hidden', single); }

        if (history.pushState) {
            history.replaceState({ lahdhaGallery: current + 1 }, '', '#' + (current + 1));
        }
    }

    function open(index) {
        lastFocused = document.activeElement;
        box.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        show(index);
        if (closeBtn) { closeBtn.focus(); }
    }

    function close() {
        box.classList.add('hidden');
        document.body.style.overflow = '';
        imageEl.setAttribute('src', '');
        if (lastFocused && typeof lastFocused.focus === 'function') {
            lastFocused.focus();
        }
        if (history.pushState) {
            history.replaceState(null, '', location.pathname + location.search);
        }
    }

    function step(delta) {
        if (current < 0) {
            return;
        }
        show(current + delta);
    }

    // ─────────────────────────── الأحداث ───────────────────────────

    grid.addEventListener('click', function (e) {
        var item = e.target.closest ? e.target.closest('.gallery-item') : null;
        if (!item) {
            return;
        }

        open(parseInt(item.getAttribute('data-index') || '0', 10));
    });

    if (closeBtn) { closeBtn.addEventListener('click', close); }
    if (backdrop) { backdrop.addEventListener('click', close); }
    if (prevBtn) { prevBtn.addEventListener('click', function () { step(-1); }); }
    if (nextBtn) { nextBtn.addEventListener('click', function () { step(1); }); }

    document.addEventListener('keydown', function (e) {
        if (box.classList.contains('hidden')) {
            return;
        }

        if (e.key === 'Escape') {
            e.preventDefault();
            close();
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            step(1);
        } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            step(-1);
        }
    });

    // السحب باللمس على الجوال
    var touchStartX = 0;
    var touchStartY = 0;

    box.addEventListener('touchstart', function (e) {
        if (!e.touches || e.touches.length !== 1) {
            return;
        }
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
    }, { passive: true });

    box.addEventListener('touchend', function (e) {
        if (!e.changedTouches || e.changedTouches.length !== 1) {
            return;
        }

        var dx = e.changedTouches[0].clientX - touchStartX;
        var dy = e.changedTouches[0].clientY - touchStartY;

        if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy)) {
            // في RTL: السحب لليمين = الصورة التالية
            step(dx > 0 ? 1 : -1);
        }
    }, { passive: true });

    // فتح صورة مباشرة عبر الرابط #5
    if (location.hash) {
        var hashIndex = parseInt(location.hash.replace('#', ''), 10);
        if (!isNaN(hashIndex) && hashIndex >= 1 && hashIndex <= total()) {
            open(hashIndex - 1);
        }
    }
})();
