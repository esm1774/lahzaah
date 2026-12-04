/**
 * لحظة — سجل الضيوف: رسالة نصية أو تسجيل صوتي من المتصفح.
 *
 * - النص: حتى الحدّ المعرّف في الإعدادات (افتراضي 500 حرف).
 * - الصوت: MediaRecorder حتى المدة المحددة (افتراضي 60 ثانية)،
 *   أو اختيار ملف صوتي جاهز (WebM/OGG/MP3/M4A).
 * - الإرسال عبر AJAX مع CSRF، ويُحفظ بحالة pending حتى يعتمده المضيف.
 */
(function () {
    'use strict';

    var configEl = document.getElementById('lahdha-guestbook-config');
    if (!configEl) {
        return;
    }

    var cfg = {
        url: configEl.getAttribute('data-message-url') || '',
        csrf: configEl.getAttribute('data-csrf') || '',
        maxChars: parseInt(configEl.getAttribute('data-max-chars') || '500', 10),
        maxSeconds: parseInt(configEl.getAttribute('data-max-seconds') || '60', 10),
        maxBytes: parseInt(configEl.getAttribute('data-max-bytes') || String(10 * 1024 * 1024), 10)
    };

    var tabs = Array.prototype.slice.call(document.querySelectorAll('.gb-tab'));
    var textPanel = document.getElementById('gb-text');
    var audioPanel = document.getElementById('gb-audio');
    var textarea = document.getElementById('gb-message');
    var counter = document.getElementById('gb-count');
    var sendText = document.getElementById('gb-send-text');
    var recordBtn = document.getElementById('gb-record');
    var timerEl = document.getElementById('gb-timer');
    var preview = document.getElementById('gb-preview');
    var fileInput = document.getElementById('gb-file');
    var pickFile = document.getElementById('gb-pick-file');
    var sendAudio = document.getElementById('gb-send-audio');
    var alertEl = document.getElementById('gb-alert');

    if (!textPanel || !audioPanel || !alertEl) {
        return;
    }

    var recorder = null;
    var stream = null;
    var chunks = [];
    var blob = null;
    var timer = null;
    var startedAt = 0;
    var sending = false;

    // ─────────────────────────── أدوات ───────────────────────────

    function showAlert(message, type) {
        var palettes = {
            ok: ['bg-green-50', 'border-green-200', 'text-green-800'],
            warn: ['bg-amber-50', 'border-amber-200', 'text-amber-800'],
            error: ['bg-red-50', 'border-red-200', 'text-red-700']
        };
        var p = palettes[type] || palettes.error;

        alertEl.textContent = message;
        alertEl.className = 'mt-4 rounded-xl border text-xs font-bold px-4 py-3 ' + p.join(' ');
    }

    function hideAlert() {
        alertEl.className = 'hidden';
        alertEl.textContent = '';
    }

    function selectTab(name) {
        tabs.forEach(function (tab) {
            var active = tab.getAttribute('data-gb-tab') === name;
            tab.classList.toggle('bg-brand-50', active);
            tab.classList.toggle('text-brand-700', active);
            tab.classList.toggle('bg-gray-50', !active);
            tab.classList.toggle('text-gray-600', !active);
        });

        textPanel.classList.toggle('hidden', name !== 'text');
        audioPanel.classList.toggle('hidden', name !== 'audio');
    }

    function formatSeconds(seconds) {
        var m = Math.floor(seconds / 60);
        var s = seconds % 60;
        return m + ':' + (s < 10 ? '0' : '') + s;
    }

    function updateTimer() {
        var elapsed = Math.floor((Date.now() - startedAt) / 1000);
        if (elapsed > cfg.maxSeconds) {
            elapsed = cfg.maxSeconds;
        }
        timerEl.textContent = formatSeconds(elapsed) + ' / ' + cfg.maxSeconds + 's';

        if (elapsed >= cfg.maxSeconds) {
            stopRecording();
        }
    }

    function send(payload, onDone) {
        if (sending) {
            return;
        }

        sending = true;
        sendText.disabled = true;
        sendAudio.disabled = true;

        fetch(cfg.url, {
            method: 'POST',
            body: payload,
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
            .then(function (res) {
                return res.json().then(function (json) {
                    return { status: res.status, json: json };
                }).catch(function () {
                    return { status: res.status, json: null };
                });
            })
            .then(function (result) {
                if (result.status >= 200 && result.status < 300 && result.json && result.json.ok) {
                    showAlert(result.json.message || 'تم الإرسال — بانتظار موافقة المضيف.', 'ok');
                    onDone(true);
                    return;
                }

                var message = (result.json && result.json.message) || 'تعذّر إرسال الرسالة — حاول مجددًا.';
                showAlert(message, 'warn');

                if (result.json && (result.json.code === 'identity_required' || result.json.code === 'password_required')) {
                    setTimeout(function () { window.location.reload(); }, 1200);
                }

                onDone(false);
            })
            .catch(function () {
                showAlert('انقطع الاتصال — تحقّق من الإنترنت وحاول مجددًا.', 'error');
                onDone(false);
            })
            .then(function () {
                sending = false;
                sendText.disabled = false;
                sendAudio.disabled = blob === null;
            });
    }

    // ─────────────────────────── النص ───────────────────────────

    if (textarea && counter) {
        textarea.addEventListener('input', function () {
            counter.textContent = String(textarea.value.length);
        });
    }

    if (sendText) {
        sendText.addEventListener('click', function () {
            var text = textarea ? textarea.value.trim() : '';

            if (text === '') {
                showAlert('اكتب رسالة أولًا.', 'warn');
                return;
            }
            if (text.length > cfg.maxChars) {
                showAlert('الرسالة أطول من الحد المسموح.', 'warn');
                return;
            }

            hideAlert();

            var data = new FormData();
            data.append('_token', cfg.csrf);
            data.append('message_text', text);

            send(data, function (ok) {
                if (ok && textarea) {
                    textarea.value = '';
                    if (counter) {
                        counter.textContent = '0';
                    }
                }
            });
        });
    }

    // ─────────────────────────── الصوت ───────────────────────────

    function supportedMime() {
        var candidates = [
            'audio/webm;codecs=opus',
            'audio/webm',
            'audio/ogg;codecs=opus',
            'audio/mp4'
        ];

        if (!window.MediaRecorder || !MediaRecorder.isTypeSupported) {
            return '';
        }

        for (var i = 0; i < candidates.length; i++) {
            if (MediaRecorder.isTypeSupported(candidates[i])) {
                return candidates[i];
            }
        }

        return '';
    }

    function setBlob(next, name) {
        blob = next;

        if (preview) {
            if (preview.src) {
                URL.revokeObjectURL(preview.src);
            }
            preview.src = URL.createObjectURL(next);
            preview.classList.remove('hidden');
        }

        if (sendAudio) {
            sendAudio.disabled = false;
        }

        showAlert('التسجيل جاهز للإرسال.', 'ok');
    }

    function stopTracks() {
        if (stream) {
            stream.getTracks().forEach(function (track) { track.stop(); });
            stream = null;
        }
    }

    function stopRecording() {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
        if (recorder && recorder.state !== 'inactive') {
            recorder.stop();
        }
        stopTracks();

        if (recordBtn) {
            recordBtn.innerHTML = '<i class="fa-solid fa-microphone ml-1"></i> ابدأ التسجيل';
            recordBtn.classList.remove('bg-red-600', 'hover:bg-red-700');
            recordBtn.classList.add('bg-brand-600', 'hover:bg-brand-700');
        }
    }

    if (recordBtn) {
        recordBtn.addEventListener('click', function () {
            if (recorder && recorder.state === 'recording') {
                stopRecording();
                return;
            }

            if (!navigator.mediaDevices || !window.MediaRecorder) {
                showAlert('متصفحك لا يدعم التسجيل — استخدم زر «اختيار ملف صوتي».', 'warn');
                return;
            }

            hideAlert();
            chunks = [];

            navigator.mediaDevices.getUserMedia({ audio: true })
                .then(function (mediaStream) {
                    stream = mediaStream;

                    var mime = supportedMime();
                    recorder = mime ? new MediaRecorder(mediaStream, { mimeType: mime }) : new MediaRecorder(mediaStream);

                    recorder.addEventListener('dataavailable', function (event) {
                        if (event.data && event.data.size > 0) {
                            chunks.push(event.data);
                        }
                    });

                    recorder.addEventListener('stop', function () {
                        var type = (recorder && recorder.mimeType) || 'audio/webm';
                        var recorded = new Blob(chunks, { type: type });

                        if (recorded.size === 0) {
                            showAlert('لم يُسجَّل أي صوت — حاول مجددًا.', 'warn');
                            return;
                        }
                        if (recorded.size > cfg.maxBytes) {
                            showAlert('التسجيل أكبر من الحد المسموح.', 'warn');
                            return;
                        }

                        setBlob(recorded, 'message.webm');
                    });

                    recorder.start();
                    startedAt = Date.now();
                    timer = setInterval(updateTimer, 250);

                    recordBtn.innerHTML = '<i class="fa-solid fa-stop ml-1"></i> إيقاف التسجيل';
                    recordBtn.classList.remove('bg-brand-600', 'hover:bg-brand-700');
                    recordBtn.classList.add('bg-red-600', 'hover:bg-red-700');
                })
                .catch(function () {
                    showAlert('تعذّر الوصول للميكروفون — اسمح بالوصول أو استخدم اختيار ملف صوتي.', 'warn');
                });
        });
    }

    if (pickFile && fileInput) {
        pickFile.addEventListener('click', function () {
            fileInput.click();
        });

        fileInput.addEventListener('change', function () {
            var file = fileInput.files && fileInput.files[0];
            if (!file) {
                return;
            }

            if (file.size > cfg.maxBytes) {
                showAlert('الملف أكبر من الحد المسموح (' + Math.round(cfg.maxBytes / 1048576) + 'MB).', 'warn');
                fileInput.value = '';
                return;
            }

            setBlob(file, file.name);
            fileInput.value = '';
        });
    }

    if (sendAudio) {
        sendAudio.addEventListener('click', function () {
            if (!blob) {
                return;
            }

            hideAlert();

            var data = new FormData();
            data.append('_token', cfg.csrf);

            var ext = 'webm';
            if (blob.type.indexOf('ogg') !== -1) {
                ext = 'ogg';
            } else if (blob.type.indexOf('mp4') !== -1 || blob.type.indexOf('m4a') !== -1) {
                ext = 'm4a';
            } else if (blob.type.indexOf('mpeg') !== -1 || blob.type.indexOf('mp3') !== -1) {
                ext = 'mp3';
            }

            data.append('audio', blob, 'message.' + ext);

            send(data, function (ok) {
                if (ok) {
                    blob = null;
                    if (preview) {
                        if (preview.src) {
                            URL.revokeObjectURL(preview.src);
                        }
                        preview.removeAttribute('src');
                        preview.classList.add('hidden');
                    }
                    sendAudio.disabled = true;
                    if (timerEl) {
                        timerEl.textContent = '0:00 / ' + cfg.maxSeconds + 's';
                    }
                }
            });
        });
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            selectTab(tab.getAttribute('data-gb-tab'));
        });
    });
})();
