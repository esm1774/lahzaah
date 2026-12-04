/**
 * لحظة — رفع صور الضيوف (AJAX + شريط تقدم لكل ملف)
 */
(function () {
    'use strict';

    var configEl = document.getElementById('lahdha-upload-config');
    if (!configEl) {
        return;
    }

    var cfg = {
        uploadUrl: configEl.getAttribute('data-upload-url') || '',
        verifyUrl: configEl.getAttribute('data-verify-url') || '',
        csrf: configEl.getAttribute('data-csrf') || '',
        maxSize: parseInt(configEl.getAttribute('data-max-size') || '20971520', 10),
        maxSizeMb: parseInt(configEl.getAttribute('data-max-size-mb') || '20', 10),
        remaining: configEl.getAttribute('data-remaining'),
        limit: configEl.getAttribute('data-limit'),
        mediaBase: configEl.getAttribute('data-media-base') || ''
    };

    var ALLOWED = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    var ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    function fileExtension(name) {
        var match = /\.([a-z0-9]+)$/i.exec(name || '');
        return match ? match[1].toLowerCase() : '';
    }

    // بعض المتصفحات لا تُبلّغ عن نوع الملف — نقبله إن كان الامتداد مسموحًا
    // (التحقق الحقيقي يتم في الخادم عبر MIME + Magic Bytes)
    function isAllowedImage(file) {
        if (ALLOWED.indexOf(file.type) !== -1) {
            return true;
        }
        return ALLOWED_EXT.indexOf(fileExtension(file.name)) !== -1;
    }

    var dropZone = document.getElementById('drop-zone');
    var fileInput = document.getElementById('file-input');
    var listEl = document.getElementById('upload-list');
    var alertEl = document.getElementById('upload-alert');
    var nameInput = document.getElementById('guest-name');
    var passwordPanel = document.getElementById('password-panel');
    var uploadPanel = document.getElementById('upload-panel');
    var passwordForm = document.getElementById('password-form');
    var passwordError = document.getElementById('password-error');
    var passwordSubmit = document.getElementById('password-submit');

    if (!dropZone || !fileInput || !listEl) {
        return;
    }

    var counter = 0;

    // ─────────────────────────── أدوات مساعدة ───────────────────────────

    function albumValue() {
        var checked = document.querySelector('#album-list input[name="album_id"]:checked');
        return checked ? checked.value : '';
    }

    function fmtSize(bytes) {
        if (bytes < 1024) {
            return bytes + ' ب';
        }
        if (bytes < 1048576) {
            return (bytes / 1024).toFixed(0) + ' ك.ب';
        }
        return (bytes / 1048576).toFixed(1) + ' م.ب';
    }

    function showAlert(message, type) {
        if (!alertEl) {
            return;
        }
        var palettes = {
            ok: ['bg-green-50', 'border-green-200', 'text-green-800'],
            warn: ['bg-amber-50', 'border-amber-200', 'text-amber-800'],
            error: ['bg-red-50', 'border-red-200', 'text-red-700']
        };
        var palette = palettes[type] || palettes.error;

        alertEl.textContent = message;
        alertEl.classList.remove(
            'hidden',
            'bg-green-50', 'border-green-200', 'text-green-800',
            'bg-amber-50', 'border-amber-200', 'text-amber-800',
            'bg-red-50', 'border-red-200', 'text-red-700'
        );
        alertEl.classList.add(palette[0], palette[1], palette[2], 'border');
    }

    function hideAlert() {
        if (alertEl) {
            alertEl.classList.add('hidden');
        }
    }

    function updateCounter(used, remaining) {
        var counter = document.getElementById('media-used');
        if (counter && used !== undefined && used !== null) {
            counter.textContent = used;
        }
        if (remaining !== null && remaining !== undefined && remaining !== '') {
            cfg.remaining = String(remaining);
        }
    }

    // ─────────────────────────── قائمة الملفات ───────────────────────────

    /** تحديث عدّاد «صوري» وإظهار المصغّرات فورًا بعد كل رفع ناجح. */
    function bumpMyUploads() {
        var label = document.getElementById('my-uploads-label');
        var grid = document.getElementById('my-uploads-grid');
        var empty = document.getElementById('my-uploads-empty');
        var all = document.getElementById('my-uploads-all');
        var allCount = document.getElementById('my-uploads-all-count');
        if (!label) { return; }

        var match = /(\d+)/.exec(label.textContent || '');
        var count = (match ? parseInt(match[1], 10) : 0) + 1;

        label.textContent = 'صوري (' + count + ') — صورك التي رفعتها';

        if (grid) { grid.classList.remove('hidden'); }
        if (empty) { empty.classList.add('hidden'); }
        if (allCount) { allCount.textContent = String(count); }
        if (all && count > (grid ? grid.children.length : 0)) { all.classList.remove('hidden'); }
    }

    /** إضافة مصغّرة الصورة الجديدة إلى قسم «صوري» دون إعادة تحميل. */
    function addMyThumb(mediaId, status) {
        var grid = document.getElementById('my-uploads-grid');
        if (!grid || !cfg.mediaBase || !mediaId) { return; }

        var colors = {
            pending: 'bg-amber-50 text-amber-700',
            approved: 'bg-green-50 text-green-700',
            rejected: 'bg-red-50 text-red-700'
        };
        var icons = { pending: 'fa-clock', approved: 'fa-circle-check', rejected: 'fa-circle-xmark' };
        var state = colors[status] ? status : 'pending';

        var a = document.createElement('a');
        a.href = cfg.uploadUrl.replace(/\/upload\/?$/, '/my-uploads');
        a.className = 'group relative block aspect-square rounded-xl overflow-hidden bg-gray-100 border border-gray-100';

        var img = document.createElement('img');
        img.src = cfg.mediaBase + '/' + mediaId + '/file';
        img.alt = 'صورة رفعتها';
        img.loading = 'lazy';
        img.className = 'w-full h-full object-cover group-hover:scale-105 transition';
        a.appendChild(img);

        var badge = document.createElement('span');
        badge.className = 'absolute bottom-1 right-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9px] font-bold ' + colors[state];
        badge.innerHTML = '<i class="fa-solid ' + icons[state] + '"></i>';
        a.appendChild(badge);

        grid.insertBefore(a, grid.firstChild);

        // نعرض أحدث ٦ مصغّرات فقط في صفحة الرفع (الباقي في «صوري»)
        while (grid.children.length > 6) {
            grid.removeChild(grid.lastElementChild);
        }
    }

    function addItem(file) {
        counter += 1;

        var li = document.createElement('li');
        li.className = 'flex items-center gap-3 bg-gray-50 border border-gray-100 rounded-xl p-3';
        li.setAttribute('data-id', 'file-' + counter);

        var thumb = document.createElement('div');
        thumb.className = 'w-12 h-12 rounded-lg overflow-hidden bg-white border border-gray-100 flex items-center justify-center text-brand-300 shrink-0';

        var img = document.createElement('img');
        img.className = 'w-full h-full object-cover';
        img.alt = '';
        img.src = URL.createObjectURL(file);
        thumb.appendChild(img);

        var body = document.createElement('div');
        body.className = 'flex-1 min-w-0';

        var title = document.createElement('p');
        title.className = 'text-xs font-bold text-gray-800 truncate';
        title.textContent = file.name;
        title.title = file.name;

        var bar = document.createElement('div');
        bar.className = 'h-1.5 bg-gray-200 rounded-full overflow-hidden mt-2';
        var fill = document.createElement('span');
        fill.className = 'block h-full w-0 bg-brand-500 transition-all duration-200';
        bar.appendChild(fill);

        var status = document.createElement('p');
        status.className = 'text-[11px] text-gray-400 mt-1.5';
        status.textContent = fmtSize(file.size) + ' — بانتظار الرفع';

        body.appendChild(title);
        body.appendChild(bar);
        body.appendChild(status);

        li.appendChild(thumb);
        li.appendChild(body);
        listEl.appendChild(li);
        listEl.classList.remove('hidden');

        return { li: li, fill: fill, status: status, thumb: thumb, img: img };
    }

    // ─────────────────────────── الرفع ───────────────────────────

    function uploadFile(file, item) {
        return new Promise(function (resolve) {
            var data = new FormData();
            data.append('_token', cfg.csrf);
            data.append('file', file, file.name);
            data.append('guest_name', nameInput ? nameInput.value : '');
            data.append('album_id', albumValue());

            // رمز الجهاز الدائم — يتيح للضيف استرجاع صوره لاحقًا
            if (window.lahdhaGuestToken) {
                data.append('guest_token', window.lahdhaGuestToken);
            }

            // بصمة الجهاز — لاسترجاع الرمز إن فُقد التخزين/الكوكيز لاحقًا
            if (window.lahdhaGuestFingerprint) {
                data.append('guest_fingerprint', window.lahdhaGuestFingerprint);
            }

            var xhr = new XMLHttpRequest();
            xhr.open('POST', cfg.uploadUrl, true);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('Accept', 'application/json');

            xhr.upload.addEventListener('progress', function (e) {
                if (!e.lengthComputable) {
                    return;
                }
                var pct = Math.round((e.loaded / e.total) * 100);
                item.fill.style.width = pct + '%';
                item.status.textContent = pct + '٪ — جارٍ الرفع…';
            });

            xhr.addEventListener('load', function () {
                var payload = null;
                try {
                    payload = JSON.parse(xhr.responseText);
                } catch (err) {
                    payload = null;
                }

                if (xhr.status >= 200 && xhr.status < 300 && payload && payload.ok && payload.duplicate) {
                    item.fill.style.width = '100%';
                    item.fill.className = 'block h-full w-full bg-amber-400 transition-all duration-200';
                    item.status.className = 'text-[11px] font-bold text-amber-600 mt-1.5';
                    item.status.textContent = 'مرفوعة مسبقًا — لم تُضف مرة أخرى';
                    showAlert('هذه الصورة موجودة في الفعالية بالفعل — لم نرفعها مرة ثانية.', 'warn');
                    resolve(true);
                    return;
                }

                if (xhr.status >= 200 && xhr.status < 300 && payload && payload.ok) {
                    item.fill.style.width = '100%';
                    item.fill.className = 'block h-full w-full bg-green-500 transition-all duration-200';
                    item.status.className = 'text-[11px] font-bold text-green-600 mt-1.5';
                    item.status.textContent = 'تم الرفع ✓ بانتظار موافقة المضيف';
                    updateCounter(payload.used, payload.remaining);
                    if (payload.media && payload.media.id) {
                        addMyThumb(payload.media.id, 'pending');
                    }
                    bumpMyUploads();
                    resolve(true);
                    return;
                }

                var message = (payload && payload.message)
                    ? payload.message
                    : 'تعذّر رفع الصورة — حاول مجددًا.';

                item.fill.style.width = '100%';
                item.fill.className = 'block h-full w-full bg-red-400 transition-all duration-200';
                item.status.className = 'text-[11px] font-bold text-red-600 mt-1.5';
                item.status.textContent = message;

                showAlert(message, 'error');

                if (payload && (payload.code === 'password_required' || payload.code === 'identity_required')) {
                    window.location.reload();
                }

                resolve(false);
            });

            xhr.addEventListener('error', function () {
                item.fill.style.width = '100%';
                item.fill.className = 'block h-full w-full bg-red-400 transition-all duration-200';
                item.status.className = 'text-[11px] font-bold text-red-600 mt-1.5';
                item.status.textContent = 'انقطع الاتصال — حاول مجددًا.';
                showAlert('انقطع الاتصال أثناء الرفع — تحقّق من الإنترنت وحاول مجددًا.', 'error');
                resolve(false);
            });

            xhr.send(data);
        });
    }

    function queueFiles(files) {
        var list = Array.prototype.slice.call(files || []);

        if (list.length === 0) {
            return;
        }

        var accepted = [];
        var rejected = 0;

        list.forEach(function (file) {
            if (!isAllowedImage(file)) {
                rejected += 1;
                return;
            }
            if (file.size > cfg.maxSize) {
                rejected += 1;
                return;
            }
            accepted.push(file);
        });

        if (rejected > 0) {
            showAlert(
                'تم تجاهل ' + rejected + ' ملف — الأنواع المسموحة: JPG, JPEG, PNG, GIF, WebP وبحد أقصى ' + cfg.maxSizeMb + ' ميجابايت.',
                'error'
            );
        } else {
            hideAlert();
        }

        if (accepted.length === 0) {
            return;
        }

        var chain = Promise.resolve();

        accepted.forEach(function (file) {
            chain = chain.then(function () {
                var item = addItem(file);
                return uploadFile(file, item);
            });
        });

        chain.then(function () {
            fileInput.value = '';
        });
    }

    // ─────────────────────────── الأحداث ───────────────────────────

    dropZone.addEventListener('click', function () {
        fileInput.click();
    });

    fileInput.addEventListener('change', function () {
        queueFiles(fileInput.files);
    });

    ['dragenter', 'dragover'].forEach(function (evt) {
        dropZone.addEventListener(evt, function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.add('border-brand-500', 'bg-brand-50');
        });
    });

    ['dragleave', 'drop'].forEach(function (evt) {
        dropZone.addEventListener(evt, function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.remove('border-brand-500', 'bg-brand-50');
        });
    });

    dropZone.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files) {
            queueFiles(e.dataTransfer.files);
        }
    });

    // منع رفع الصفحة عند السحب خارج منطقة الرفع
    ['dragover', 'drop'].forEach(function (evt) {
        window.addEventListener(evt, function (e) {
            if (e.target !== dropZone && !dropZone.contains(e.target)) {
                e.preventDefault();
            }
        });
    });

    // ─────────────────────────── بوابة كلمة المرور ───────────────────────────

    if (passwordForm) {
        passwordForm.addEventListener('submit', function (e) {
            e.preventDefault();

            var input = document.getElementById('event-password');
            var password = input ? input.value : '';
            var data = new FormData();
            data.append('_token', cfg.csrf);
            data.append('password', password);

            if (passwordSubmit) {
                passwordSubmit.disabled = true;
                passwordSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin ml-1"></i> جارٍ التحقق…';
            }
            if (passwordError) {
                passwordError.classList.add('hidden');
            }

            fetch(cfg.verifyUrl, {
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
                        // إعادة التحميل لتظهر بوابة الاسم/الرمز بعد اجتياز كلمة المرور
                        window.location.reload();
                        return;
                    }

                    var message = (result.json && result.json.message)
                        ? result.json.message
                        : 'تعذّر التحقق — حاول مجددًا.';

                    if (passwordError) {
                        passwordError.textContent = message;
                        passwordError.classList.remove('hidden');
                    }
                })
                .catch(function () {
                    if (passwordError) {
                        passwordError.textContent = 'تعذّر الاتصال بالخادم — حاول مجددًا.';
                        passwordError.classList.remove('hidden');
                    }
                })
                .then(function () {
                    if (passwordSubmit) {
                        passwordSubmit.disabled = false;
                        passwordSubmit.innerHTML = '<i class="fa-solid fa-arrow-left ml-1"></i> فتح الرفع';
                    }
                });
        });
    }

    // إبراز الألبوم المختار
    var albumList = document.getElementById('album-list');
    if (albumList) {
        albumList.addEventListener('change', function () {
            var chips = albumList.querySelectorAll('.album-chip');
            Array.prototype.forEach.call(chips, function (chip) {
                var radio = chip.querySelector('input');
                var span = chip.querySelector('span');
                if (!radio || !span) {
                    return;
                }
                if (radio.checked) {
                    span.classList.remove('bg-gray-50', 'border-gray-100', 'text-gray-600');
                    span.classList.add('bg-brand-600', 'border-brand-600', 'text-white');
                } else {
                    span.classList.remove('bg-brand-600', 'border-brand-600', 'text-white');
                    span.classList.add('bg-gray-50', 'border-gray-100', 'text-gray-600');
                }
            });
        });

        var initial = albumList.querySelector('input:checked');
        if (initial) {
            initial.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }
})();
