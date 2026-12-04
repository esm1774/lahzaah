/**
 * لحظة — بانر الكوكيز (أساسي فقط).
 * يظهر لمرة واحدة ويُخزّن الموافقة في localStorage + كوكي لمدة سنة.
 */
(function () {
    'use strict';

    var KEY = 'lahdha_cookie_consent';
    var banner = document.getElementById('cookie-banner');

    if (!banner) {
        return;
    }

    function hasConsent() {
        try {
            if (localStorage.getItem(KEY) === '1') {
                return true;
            }
        } catch (e) { /* تجاهل */ }

        return document.cookie.indexOf(KEY + '=1') !== -1;
    }

    if (hasConsent()) {
        banner.remove();
        return;
    }

    banner.classList.remove('hidden');

    banner.addEventListener('click', function (event) {
        var target = event.target;

        if (target.closest('[data-cookie-accept]')) {
            try {
                localStorage.setItem(KEY, '1');
            } catch (e) { /* تجاهل */ }

            document.cookie = KEY + '=1; Max-Age=31536000; Path=/; SameSite=Lax';
            banner.remove();
        }
    });
})();
