/**
 * رمز الضيف الدائم — يُثبَّت مرة واحدة على الجهاز ويبقى عبر الزيارات.
 *
 * التسلسل:
 *  1) localStorage — رمز عشوائي قوي (UUID) إن توفّر التخزين المحلي.
 *  2) بصمة الجهاز — بديل ثابت حين يُمنع التخزين المحلي (تصفّح خاص).
 *  3) يُنشر الرمز في كوكي دائم سنة كاملة، فينجو من انتهاء جلسة PHP.
 */
(function () {
    'use strict';

    var configEl = document.getElementById('lahdha-guest-config');
    if (!configEl) {
        return;
    }

    var KEY = 'lahdha_guest_token';
    var COOKIE = configEl.getAttribute('data-cookie') || 'lahdha_guest';
    var MAX_AGE = parseInt(configEl.getAttribute('data-max-age') || '31536000', 10);
    var FINGERPRINT = configEl.getAttribute('data-fingerprint') === '1';
    var SALT = configEl.getAttribute('data-salt') || 'lahdha-guest-v1';

    function randomToken() {
        var bytes = new Uint8Array(16);
        if (window.crypto && window.crypto.getRandomValues) {
            window.crypto.getRandomValues(bytes);
        } else {
            for (var i = 0; i < bytes.length; i++) {
                bytes[i] = Math.floor(Math.random() * 256);
            }
        }
        var out = '';
        for (var j = 0; j < bytes.length; j++) {
            out += ('0' + bytes[j].toString(16)).slice(-2);
        }
        return out;
    }

    /**
     * بصمة ثابتة للمتصفح — خصائص لا تتغيّر بتدوير الشاشة أو تغيير المنطقة الزمنية.
     * تُستخدم hash بـ SHA-256 عبر Web Crypto إن توفّر.
     */
    function fingerprint() {
        var nav = window.navigator || {};
        var parts = [
            nav.platform || '',
            nav.language || '',
            (nav.languages || []).join(','),
            nav.hardwareConcurrency || 0,
            nav.deviceMemory || 0,
            nav.maxTouchPoints || 0,
            window.devicePixelRatio || 0
        ];

        var raw = parts.join('|');

        // بصمة اللوحة القماشية — أقوى مميّز وأقلّها استقرارًا
        try {
            var canvas = document.createElement('canvas');
            canvas.width = 220;
            canvas.height = 40;
            var ctx = canvas.getContext('2d');
            if (ctx) {
                ctx.textBaseline = 'top';
                ctx.font = '14px "Cairo", Arial';
                ctx.fillStyle = '#f60';
                ctx.fillRect(10, 5, 60, 14);
                ctx.fillStyle = '#069';
                ctx.fillText('لحظة ✦', 12, 5);
                ctx.strokeStyle = 'rgba(120,40,200,0.7)';
                ctx.beginPath();
                ctx.arc(90, 18, 12, 0, Math.PI * 2);
                ctx.stroke();
                raw += '|' + canvas.toDataURL();
            }
        } catch (e) {
            // canvas غير متاح — نكمل بالخصائص النصية
        }

        // تجزئة FNV-1a مزدوجة البذرة ≈ 64 بت — متزامنة ولا تحتاج Web Crypto
        function fnv(seed, text) {
            var h = seed;
            for (var i = 0; i < text.length; i++) {
                h ^= text.charCodeAt(i);
                h = (h + ((h << 1) + (h << 4) + (h << 7) + (h << 8) + (h << 24))) >>> 0;
            }
            return ('0000000' + h.toString(16)).slice(-8);
        }

        var digest = fnv(0x811c9dc5, SALT + raw) + fnv(0x01000193, raw + SALT);

        return ('fp' + digest).slice(0, 64);
    }

    /** هل التخزين المحلي متاح؟ يميّز بين "فارغ" و"محجوب". */
    function localStorageWorks() {
        try {
            var probe = '__lahdha_probe__';
            window.localStorage.setItem(probe, '1');
            window.localStorage.removeItem(probe);
            return true;
        } catch (e) {
            return false;
        }
    }

    function storedToken() {
        try {
            return window.localStorage.getItem(KEY);
        } catch (e) {
            return null;
        }
    }

    function storeToken(token) {
        try {
            window.localStorage.setItem(KEY, token);
        } catch (e) {
            // التخزين المحلي مرفوض — يبقى الكوكي هو الحفظ
        }
    }

    function cookieToken() {
        var match = new RegExp('(?:^|;\\s*)' + COOKIE + '=([^;]*)').exec(document.cookie);
        return match ? decodeURIComponent(match[1]) : null;
    }

    function publishCookie(token) {
        var secure = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = COOKIE + '=' + encodeURIComponent(token) +
            '; path=/; max-age=' + MAX_AGE + '; SameSite=Lax' + secure;
    }

    /*
     * ترتيب الأولوية:
     *  1) الرمز المخزَّن محليًا — عشوائي قوي ولا يُ-guess.
     *  2) الكوكي — استرجاعه بعد مسح التخزين المحلي.
     *  3) رمز عشوائي جديد حين يكون التخزين المحلي متاحًا.
     *  4) استرجاع الرمز من بصمة الجهاز (خادميًا) إن كان الجهاز معروفًا.
     *  5) بصمة الجهاز — بديل أخير حين يُمنع التخزين المحلي (تصفّح خاص).
     */
    var canStore = localStorageWorks();
    var stored = storedToken();
    var fromCookie = cookieToken();
    var token = stored || fromCookie;

    if (!token) {
        token = canStore ? randomToken() : (FINGERPRINT ? fingerprint() : randomToken());
    }

    // التوثيق مرّة واحدة، والكوكي يُعاد نشره دائمًا (قد يكون محذوفًا)
    if (canStore && !stored) {
        storeToken(token);
    }
    publishCookie(token);

    window.lahdhaGuestToken = token;

    // ── بصمة الجهاز: تُرسل مع الرفع، وتُستخدم لاسترجاع الرمز لاحقًا ──
    var deviceFingerprint = FINGERPRINT ? fingerprint() : null;
    window.lahdhaGuestFingerprint = deviceFingerprint;

})();
