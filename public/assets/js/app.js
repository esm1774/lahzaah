/**
 * لحظة — سكربتات الواجهة العامة
 */
(function () {
    'use strict';

    // قائمة الجوال
    var menuBtn = document.getElementById('mobile-menu-btn');
    var menu = document.getElementById('mobile-menu');
    if (menuBtn && menu) {
        menuBtn.addEventListener('click', function () {
            menu.classList.toggle('hidden');
        });
    }
})();
