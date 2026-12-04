/**
 * لحظة — بطاقة QR: معاينة حية + تصدير PNG بدقة 2480×3508.
 */
(function () {
    'use strict';

    var card = document.getElementById('qr-card');
    var viewport = document.getElementById('card-viewport');
    var configEl = document.getElementById('qr-card-config');

    if (!card || !viewport || typeof html2canvas === 'undefined') {
        return;
    }

    var cfg = {
        slug: configEl ? (configEl.getAttribute('data-slug') || 'event') : 'event'
    };

    var titleEl = document.getElementById('card-title');
    var subtitleEl = document.getElementById('card-subtitle');
    var dateEl = document.getElementById('card-date');
    var dateRow = document.getElementById('card-date-row');
    var venueEl = document.getElementById('card-venue');
    var venueRow = document.getElementById('card-venue-row');
    var coverEl = document.getElementById('card-cover');
    var statusEl = document.getElementById('export-status');
    var exportBtn = document.getElementById('export-card');

    function scalePreview() {
        var scale = Math.min(viewport.clientWidth / 620, viewport.clientHeight / 877);
        card.style.transformOrigin = 'top center';
        card.style.transform = 'scale(' + scale + ')';
        card.style.margin = '0 auto';
    }

    scalePreview();
    window.addEventListener('resize', scalePreview);

    // ── البيانات ──
    function bind(id, handler) {
        var el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', handler);
            el.addEventListener('change', handler);
        }
    }

    bind('in-title', function () {
        titleEl.textContent = this.value.trim() || 'اسم الفعالية';
    });

    bind('in-subtitle', function () {
        subtitleEl.textContent = this.value.trim() || 'امسح الرمز وشارك صورك معنا';
    });

    bind('in-date', function () {
        var value = this.value.trim();
        dateEl.textContent = value;
        dateRow.style.display = value === '' ? 'none' : 'flex';
    });

    bind('in-venue', function () {
        var value = this.value.trim();
        venueEl.textContent = value;
        venueRow.style.display = value === '' ? 'none' : 'flex';
    });

    function syncCover() {
        var visible = coverEl && coverEl.style.display !== 'none' && coverEl.getAttribute('src');
        card.classList.toggle('has-cover', !!visible);
    }

    bind('in-cover', function () {
        if (coverEl) {
            coverEl.style.display = this.checked ? 'block' : 'none';
        }
        syncCover();
    });

    syncCover();

    // ── القالب ──
    Array.prototype.forEach.call(document.querySelectorAll('input[name="tpl"]'), function (radio) {
        radio.addEventListener('change', function () {
            card.className = 'tpl-' + this.value;
        });
    });

    // ── التصدير ──
    function setStatus(text, tone) {
        if (!statusEl) return;
        statusEl.textContent = text;
        statusEl.style.color = tone === 'error' ? '#dc2626' : (tone === 'ok' ? '#059669' : '#9ca3af');
    }

    function waitForImages(root) {
        var images = Array.prototype.slice.call(root.querySelectorAll('img'));
        return Promise.all(images.map(function (img) {
            if (img.complete && img.naturalWidth > 0) return Promise.resolve();
            return new Promise(function (resolve) {
                img.addEventListener('load', resolve, { once: true });
                img.addEventListener('error', resolve, { once: true });
            });
        }));
    }

    exportBtn.addEventListener('click', function () {
        exportBtn.disabled = true;
        setStatus('جارٍ تجهيز الصورة…');

        var clone = card.cloneNode(true);
        clone.style.transform = 'none';
        clone.style.margin = '0';
        clone.style.position = 'fixed';
        clone.style.left = '-99999px';
        clone.style.top = '0';
        clone.style.width = '620px';
        clone.style.height = '877px';
        clone.style.zIndex = '-1';
        document.body.appendChild(clone);

        var fontsReady = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();

        fontsReady
            .then(function () { return waitForImages(clone); })
            .then(function () {
                return html2canvas(clone, {
                    scale: 4,
                    width: 620,
                    height: 877,
                    windowWidth: 620,
                    windowHeight: 877,
                    backgroundColor: '#ffffff',
                    useCORS: true,
                    logging: false
                });
            })
            .then(function (canvas) {
                var link = document.createElement('a');
                link.download = 'lahdha-card-' + (cfg.slug || 'event') + '.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
                setStatus('تم التحميل — 2480×3508 بكسل', 'ok');
            })
            .catch(function () {
                setStatus('تعذّر توليد الصورة — حاول مجددًا.', 'error');
            })
            .then(function () {
                document.body.removeChild(clone);
                exportBtn.disabled = false;
            });
    });
})();
