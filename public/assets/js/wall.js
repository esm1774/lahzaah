/**
 * لحظة — الجدار الحي (بثّ لحظي + عرض تلقائي) + بوابة رمز الدخول
 */
(function () {
    'use strict';

    // ─────────────────────────────────────────────────────────────
    // 1) بوابة رمز الدخول
    // ─────────────────────────────────────────────────────────────
    var lockConfig = document.getElementById('lahdha-wall-lock-config');

    if (lockConfig) {
        var verifyUrl = lockConfig.getAttribute('data-verify-url') || '';
        var form = document.getElementById('wall-passcode-form');
        var errorEl = document.getElementById('wall-passcode-error');
        var submitBtn = document.getElementById('wall-passcode-submit');

        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();

                var input = document.getElementById('wall-passcode');
                var passcode = input ? input.value : '';
                var data = new FormData();
                data.append('_token', form.querySelector('input[name="_token"]') ? form.querySelector('input[name="_token"]').value : '');
                data.append('passcode', passcode);

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin ml-1"></i> جارٍ التحقق…';
                }
                if (errorEl) {
                    errorEl.classList.add('hidden');
                }

                fetch(verifyUrl, {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                    .then(function (res) {
                        return res.json().then(function (json) {
                            return { status: res.status, json: json };
                        });
                    })
                    .then(function (result) {
                        if (result.status === 200 && result.json.ok) {
                            window.location.href = result.json.redirect || window.location.href;
                            return;
                        }

                        var message = (result.json && result.json.message)
                            ? result.json.message
                            : 'تعذّر التحقق — حاول مجددًا.';

                        if (errorEl) {
                            errorEl.textContent = message;
                            errorEl.classList.remove('hidden');
                        }
                    })
                    .catch(function () {
                        if (errorEl) {
                            errorEl.textContent = 'تعذّر الاتصال بالخادم — حاول مجددًا.';
                            errorEl.classList.remove('hidden');
                        }
                    })
                    .then(function () {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fa-solid fa-arrow-left ml-1"></i> فتح الجدار الحي';
                        }
                    });
            });
        }

        return;
    }

    // ─────────────────────────────────────────────────────────────
    // 2) الجدار الحي
    // ─────────────────────────────────────────────────────────────
    var config = document.getElementById('lahdha-wall-config');

    if (!config) {
        return;
    }

    var cfg = {
        streamUrl: config.getAttribute('data-stream-url') || '',
        feedUrl: config.getAttribute('data-feed-url') || '',
        hideNames: config.getAttribute('data-hide-names') === '1',
        guestbook: config.getAttribute('data-guestbook') === '1',
        lastMediaId: parseInt(config.getAttribute('data-last-media-id') || '0', 10),
        lastMessageId: parseInt(config.getAttribute('data-last-message-id') || '0', 10)
    };

    var stage = document.getElementById('wall-stage');
    var frameEl = document.getElementById('wall-frame');
    var layers = [
        document.getElementById('wall-layer-a'),
        document.getElementById('wall-layer-b')
    ];
    var activeLayer = 0;
    var currentUrl = layers[0] ? (layers[0].getAttribute('src') || '') : '';
    var fxIndex = 0;
    var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    // انتقالات الدخول/الخروج — تتبدّل لتجنّب التكرار
    var EFFECTS = [
        { in: 'zoom',        out: 'out-fade' },
        { in: 'slide-right', out: 'out-slide-left' },
        { in: 'slide-left',  out: 'out-slide-right' },
        { in: 'blur',        out: 'out-zoom' },
        { in: 'fade',        out: 'out-blur' }
    ];
    var captionEl = document.getElementById('wall-caption');
    var captionName = document.getElementById('wall-caption-name');
    var captionDims = document.getElementById('wall-caption-dims');
    var countEl = document.getElementById('wall-count');
    var statusEl = document.getElementById('wall-status');
    var dotsEl = document.getElementById('wall-dots');
    var messagesEl = document.getElementById('wall-messages');
    var playBtn = document.getElementById('wall-toggle-play');
    var namesBtn = document.getElementById('wall-toggle-names');
    var fullscreenBtn = document.getElementById('wall-fullscreen');
    var prevBtn = document.getElementById('wall-prev');
    var nextBtn = document.getElementById('wall-next');

    var SLIDE_MS = 6000;
    var FEED_MS = 5000;

    var queue = [];
    var index = -1;
    var playing = true;
    var timer = null;
    var source = null;
    var pollTimer = null;
    var sseFailures = 0;
    var usePolling = false;

    // ─────────────────────────── العرض ───────────────────────────

    function buildQueue() {
        var raw = document.getElementById('lahdha-wall-initial');
        var items = [];

        if (raw) {
            try {
                items = JSON.parse(raw.textContent || '[]');
            } catch (err) {
                items = [];
            }
        }

        queue = [];
        Array.prototype.forEach.call(items, function (item) {
            queue.push({
                id: parseInt(item.id || '0', 10),
                url: item.url || '',
                guest: item.guest || '',
                width: item.width === null || item.width === undefined ? '' : item.width,
                height: item.height === null || item.height === undefined ? '' : item.height
            });
        });

        if (queue.length > 0) {
            index = 0;
            render();
        }
    }

    /** يجهّز طبقتَي العرض إن لم تكن الصفحة تحتويهما (فعالية بلا صور بعد). */
    function ensureFrame() {
        if (frameEl && layers[0] && layers[1] || !stage) {
            return;
        }

        stage.innerHTML = '';
        frameEl = document.createElement('div');
        frameEl.id = 'wall-frame';

        var a = document.createElement('img');
        a.id = 'wall-layer-a';
        a.className = 'wall-layer';
        a.alt = '';

        var b = document.createElement('img');
        b.id = 'wall-layer-b';
        b.className = 'wall-layer';
        b.alt = '';
        b.setAttribute('aria-hidden', 'true');

        frameEl.appendChild(a);
        frameEl.appendChild(b);
        stage.appendChild(frameEl);

        layers = [a, b];
        activeLayer = 0;
        currentUrl = '';
    }

    /** انتقال الصورة الحالية بتأثير مختلف كل مرة. */
    function showSlide(item) {
        if (!item.url || item.url === currentUrl) {
            return;
        }

        var effect = EFFECTS[fxIndex % EFFECTS.length];
        fxIndex += 1;

        if (reduceMotion) {
            effect = { in: 'fade', out: 'out-fade' };
        }

        var incoming = layers[1 - activeLayer];
        var outgoing = layers[activeLayer];
        var alt = (item.guest !== '' && !cfg.hideNames) ? 'صورة من ' + item.guest : 'صورة';

        var preload = new Image();
        preload.onload = function () {
            var outgoingIndex = activeLayer;

            // تجهيز الطبقة الداخلة (شفافة + تأثير البداية)
            incoming.className = 'wall-layer wall-fx-' + effect.in;
            incoming.setAttribute('src', item.url);
            incoming.setAttribute('alt', alt);

            // إجبار المتصفح على حساب الحالة الابتدائية قبل التشغيل
            void incoming.offsetWidth;

            incoming.classList.add('is-visible');

            // خروج الطبقة السابقة بتأثير مختلف
            outgoing.className = 'wall-layer wall-fx-' + effect.out;
            outgoing.setAttribute('aria-hidden', 'true');

            activeLayer = 1 - activeLayer;
            currentUrl = item.url;

            // تنظيف الطبقة الخارجة بعد انتهاء الانتقال
            setTimeout(function () {
                if (outgoingIndex !== activeLayer && outgoing.parentNode) {
                    outgoing.className = 'wall-layer';
                    outgoing.removeAttribute('src');
                }
            }, 1100);
        };
        preload.src = item.url;
    }

    function render() {
        if (!stage) {
            return;
        }

        if (queue.length === 0) {
            return;
        }

        var item = queue[index];
        if (!item) {
            return;
        }

        ensureFrame();
        showSlide(item);

        // الاسم والأبعاد
        if (captionEl && captionName) {
            var showName = item.guest !== '' && !cfg.hideNames;
            captionName.textContent = showName ? item.guest : '';
            if (captionDims) {
                captionDims.textContent = (showName && item.width && item.height)
                    ? (item.width + '×' + item.height)
                    : '';
            }
            captionEl.classList.toggle('hidden', !showName);
        }

        if (countEl) {
            countEl.textContent = String(queue.length);
        }

        renderDots();
        schedule();
    }

    function renderDots() {
        if (!dotsEl) {
            return;
        }

        dotsEl.innerHTML = '';

        var max = Math.min(queue.length, 12);
        var start = Math.max(0, Math.min(index - Math.floor(max / 2), queue.length - max));

        for (var i = start; i < start + max; i++) {
            var dot = document.createElement('span');
            dot.className = 'h-1.5 rounded-full transition-all duration-300 ' + (i === index ? 'w-6 bg-white' : 'w-1.5 bg-white/30');
            dotsEl.appendChild(dot);
        }
    }

    function schedule() {
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }

        if (!playing || queue.length < 2) {
            return;
        }

        timer = setTimeout(function () {
            index = (index + 1) % queue.length;
            render();
        }, SLIDE_MS);
    }

    function go(delta) {
        if (queue.length === 0) {
            return;
        }

        index = (index + delta + queue.length) % queue.length;
        render();
    }

    function addMedia(items) {
        if (!items || items.length === 0) {
            return;
        }

        var added = false;

        items.forEach(function (item) {
            if (item.id <= cfg.lastMediaId) {
                return;
            }
            cfg.lastMediaId = Math.max(cfg.lastMediaId, item.id);
            queue.push({
                id: item.id,
                url: item.url,
                guest: item.guest || '',
                width: item.width === null ? '' : item.width,
                height: item.height === null ? '' : item.height
            });
            added = true;
        });

        if (!added) {
            return;
        }

        if (countEl) {
            countEl.textContent = String(queue.length);
        }

        // القفز إلى الصورة الجديدة فورًا إن كانت هذه أول دفعة
        if (index < 0) {
            index = queue.length - 1;
            render();
            return;
        }

        renderDots();
    }

    function addMessages(items) {
        if (!items || items.length === 0 || !messagesEl) {
            return;
        }

        var empty = messagesEl.querySelector('#wall-messages-empty');
        if (empty) {
            empty.parentNode.removeChild(empty);
        }

        items.forEach(function (msg) {
            cfg.lastMessageId = Math.max(cfg.lastMessageId, msg.id);

            var box = document.createElement('div');
            box.className = 'rounded-xl bg-white/5 border border-white/5 px-3.5 py-3 wall-slide';

            var head = document.createElement('div');
            head.className = 'flex items-center gap-2 mb-1.5';

            var dot = document.createElement('span');
            dot.className = 'w-5 h-5 rounded-full bg-brand-500/30 text-brand-200 flex items-center justify-center text-[9px] shrink-0';
            dot.textContent = '★';

            var name = document.createElement('span');
            name.className = 'text-[11px] font-bold text-white/80 truncate';
            name.textContent = msg.guest && msg.guest !== '' ? msg.guest : 'ضيف';

            head.appendChild(dot);
            head.appendChild(name);

            var text = document.createElement('p');
            text.className = 'text-xs text-white/60 leading-6 break-words whitespace-pre-line';
            text.textContent = msg.text || '';

            box.appendChild(head);
            box.appendChild(text);
            messagesEl.insertBefore(box, messagesEl.firstChild);
        });
    }

    // ─────────────────────────── الاتصال اللحظي ───────────────────────────

    function setStatus(state) {
        if (!statusEl) {
            return;
        }

        var map = {
            live: ['fa-circle', 'text-green-400', ' مباشر'],
            polling: ['fa-rotate', 'text-amber-400', ' تحديث'],
            offline: ['fa-circle', 'text-red-400', ' انقطع']
        };

        var item = map[state] || map.live;
        statusEl.innerHTML = '<i class="fa-solid ' + item[0] + ' text-[6px] ' + item[1] + '"></i>' + item[2];
    }

    function streamUrl() {
        return cfg.streamUrl
            + (cfg.streamUrl.indexOf('?') === -1 ? '?' : '&')
            + 'since=' + encodeURIComponent(cfg.lastMediaId)
            + '&msince=' + encodeURIComponent(cfg.lastMessageId);
    }

    function startStream() {
        if (usePolling || typeof EventSource === 'undefined') {
            startPolling();
            return;
        }

        try {
            source = new EventSource(streamUrl());
        } catch (err) {
            startPolling();
            return;
        }

        source.addEventListener('media', function (e) {
            sseFailures = 0;
            setStatus('live');
            var data = parse(e.data);
            if (data) {
                addMedia(data.media || []);
            }
        });

        source.addEventListener('messages', function (e) {
            var data = parse(e.data);
            if (data) {
                addMessages(data.messages || []);
            }
        });

        source.addEventListener('ping', function () {
            sseFailures = 0;
            setStatus('live');
        });

        source.addEventListener('bye', function () {
            // إغلاق مقصود من الخادم — نعيد الاتصال بالمعرّفات الجديدة
            if (source) {
                source.close();
                source = null;
            }
            window.setTimeout(startStream, 800);
        });

        source.onerror = function () {
            sseFailures += 1;

            if (source) {
                source.close();
                source = null;
            }

            if (sseFailures >= 3) {
                usePolling = true;
                setStatus('polling');
                startPolling();
                return;
            }

            window.setTimeout(startStream, 2000);
        };
    }

    function startPolling() {
        if (pollTimer) {
            return;
        }

        setStatus('polling');

        var tick = function () {
            var url = cfg.feedUrl
                + (cfg.feedUrl.indexOf('?') === -1 ? '?' : '&')
                + 'since=' + encodeURIComponent(cfg.lastMediaId)
                + '&msince=' + encodeURIComponent(cfg.lastMessageId);

            fetch(url, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data && data.ok) {
                        addMedia(data.media || []);
                        addMessages(data.messages || []);
                    }
                })
                .catch(function () {
                    setStatus('offline');
                })
                .then(function () {
                    pollTimer = window.setTimeout(tick, FEED_MS);
                });
        };

        tick();
    }

    function parse(raw) {
        try {
            return JSON.parse(raw);
        } catch (err) {
            return null;
        }
    }

    // ─────────────────────────── أزرار التحكم ───────────────────────────

    if (playBtn) {
        playBtn.addEventListener('click', function () {
            playing = !playing;
            playBtn.innerHTML = playing
                ? '<i class="fa-solid fa-pause"></i>'
                : '<i class="fa-solid fa-play"></i>';
            schedule();
        });
    }

    if (namesBtn) {
        namesBtn.addEventListener('click', function () {
            cfg.hideNames = !cfg.hideNames;
            render();
        });
    }

    if (fullscreenBtn) {
        fullscreenBtn.addEventListener('click', function () {
            if (!document.fullscreenElement) {
                if (document.documentElement.requestFullscreen) {
                    document.documentElement.requestFullscreen();
                }
            } else if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () { go(-1); });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () { go(1); });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowRight') {
            go(1);
        } else if (e.key === 'ArrowLeft') {
            go(-1);
        } else if (e.key === ' ') {
            e.preventDefault();
            if (playBtn) { playBtn.click(); }
        }
    });

    // ─────────────────────────── الإقلاع ───────────────────────────

    buildQueue();
    setStatus('live');
    startStream();

    // إيقاف العرض التلقائي عند إخفاء التبويب (توفير الموارد)
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            if (timer) { clearTimeout(timer); timer = null; }
        } else {
            schedule();
        }
    });
})();
