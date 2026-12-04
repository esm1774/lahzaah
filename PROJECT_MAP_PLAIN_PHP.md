# Share Events - PROJECT_MAP (Plain PHP Stack)

> This is an alternative architecture map for building **Share Events** using
> **plain PHP + CSS + JS + MySQL + Tailwind + Bootstrap + Font Awesome**
> (no Laravel, no framework). The original Laravel map lives in `PROJECT_MAP.md`.

## [TECH_STACK]

| Layer | Technology | Version | Status |
|-------|-----------|---------|--------|
| **Runtime** | PHP | 8.4.x | ✅ Current |
| **Framework** | None (Plain PHP) | — | ✅ Vanilla |
| **Database** | MySQL / MariaDB | 8.x / 10.x | ✅ Current |
| **DB Access** | PDO (prepared statements) | bundled | ✅ Secure |
| **UI Base** | TailwindCSS | 4.x (CLI build) | ✅ Latest |
| **UI Components** | Bootstrap | 5.3.x | ✅ Latest |
| **Icons** | Font Awesome | 6.x (Free) | ✅ Latest |
| **Interactivity** | Vanilla JS (ES6) | — | ✅ No framework |
| **QR Code** | phpqrcode / endroid/qr-code (standalone) | — | ✅ Configurable |
| **Server** | Apache (XAMPP) | — | ✅ Dev |
| **Build** | Tailwind CLI (standalone binary or npm) | — | ✅ |

---

## [DIRECTORY_STRUCTURE]

```
Share_Events/
├── public/                      # Web root (DocumentRoot)
│   ├── index.php                # Front controller (router)
│   ├── assets/
│   │   ├── css/
│   │   │   ├── tailwind.css     # Tailwind source
│   │   │   ├── bootstrap.min.css
│   │   │   └── app.css          # Custom overrides (RTL, theme)
│   │   ├── js/
│   │   │   ├── app.js           # Shared helpers
│   │   │   ├── guest.js         # Guest upload page logic
│   │   │   └── host.js          # Host dashboard logic
│   │   ├── vendor/
│   │   │   ├── bootstrap.bundle.min.js
│   │   │   └── fontawesome/     # Font Awesome CSS + webfonts
│   │   └── img/
│   ├── uploads/                 # Uploaded media (or outside webroot)
│   │   └── gallery/{event_id}/
│   └── .htaccess                # URL rewriting → index.php
├── app/                         # Application code (NOT web-accessible)
│   ├── config/
│   │   └── config.php           # DB creds, APP_URL, upload limits
│   ├── core/
│   │   ├── Database.php         # PDO singleton
│   │   ├── Router.php           # Simple route dispatcher
│   │   ├── Request.php          # Input / file helpers
│   │   ├── Response.php         # JSON / redirect helpers
│   │   ├── Auth.php             # Session-based auth
│   │   ├── Csrf.php             # CSRF token generate/verify
│   │   ├── Validator.php        # Input validation
│   │   └── View.php             # Template renderer
│   ├── models/
│   │   ├── User.php
│   │   ├── Event.php
│   │   └── Media.php
│   ├── controllers/
│   │   ├── AuthController.php
│   │   ├── EventController.php
│   │   ├── HostController.php
│   │   └── GuestController.php
│   └── helpers/
│       ├── slug.php
│       ├── upload.php
│       └── qr.php               # QR generation
├── views/                       # PHP templates
│   ├── layouts/
│   │   ├── app.php              # RTL layout (host)
│   │   └── guest.php            # RTL layout (guest)
│   ├── partials/
│   │   ├── nav.php
│   │   └── footer.php
│   ├── auth/
│   │   ├── login.php
│   │   └── register.php
│   ├── events/
│   │   ├── index.php
│   │   ├── create.php
│   │   ├── edit.php
│   │   └── show.php
│   ├── host/
│   │   ├── dashboard.php
│   │   └── media.php
│   └── guest/
│       └── welcome.php          # Guest upload + gallery
├── database/
│   ├── schema.sql               # Full DDL
│   └── seed.sql                 # Sample data
├── storage/
│   └── logs/
│       └── app.log
├── tailwind.config.js
├── postcss.config.js
└── .env                         # DB + app config (parsed manually)
```

---

## [ENVIRONMENT / CONFIG]

`.env` (parsed in `app/config/config.php`):

```
APP_NAME="Share Events"
APP_URL="https://your-domain.trycloudflare.com"
APP_ENV=local
APP_DEBUG=true

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=share_events
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4

SESSION_NAME=share_events_sess
UPLOAD_MAX_MB=100
UPLOAD_DIR=uploads/gallery
```

PHP upload limits (`php.ini` / `php.dev.ini`):

```ini
upload_max_filesize = 100M
post_max_size = 110M
max_file_uploads = 50
max_execution_time = 300
memory_limit = 256M
; "C" (Cookies) is REQUIRED for sessions to persist
variables_order = "EGPCS"
```

---

## [ARCHITECTURE]

```
┌───────────────────────────────────────────────────────────┐
│  Browser (RTL Arabic)                                     │
│  Tailwind + Bootstrap + Font Awesome + Vanilla JS         │
└──────────────────────────┬────────────────────────────────┘
                           │ HTTP
┌──────────────────────────▼────────────────────────────────┐
│  public/index.php  (front controller)                     │
│      → Router::dispatch()                                 │
├───────────────────────────────────────────────────────────┤
│  Middleware (inline, per-route)                           │
│   • session_start()        • Csrf::verify()               │
│   • Auth::check()          • Request::input()             │
├───────────────────────────────────────────────────────────┤
│  Controllers                                              │
│   AuthController   → login / register / logout            │
│   EventController  → CRUD events                          │
│   HostController   → dashboard, QR, media mgmt            │
│   GuestController  → welcome, upload, media JSON          │
├───────────────────────────────────────────────────────────┤
│  Models (PDO)                                             │
│   User  → hasMany Event                                   │
│   Event → belongsTo User, hasMany Media                   │
│   Media → belongsTo Event                                 │
├───────────────────────────────────────────────────────────┤
│  View::render('guest/welcome', $data)                     │
│   → views/…/*.php  (PHP templates, htmlspecialchars)      │
└───────────────────────────────────────────────────────────┘
```

---

## [DATABASE_SCHEMA]  (MySQL, utf8mb4)

```sql
CREATE DATABASE share_events CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE share_events;

CREATE TABLE users (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE events (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         BIGINT UNSIGNED NOT NULL,
  title           VARCHAR(190) NOT NULL,
  slug            VARCHAR(32) NOT NULL UNIQUE,
  event_date      DATE NULL,
  location        VARCHAR(190) NULL,
  welcome_message TEXT NULL,
  accent_color    CHAR(7) DEFAULT '#4f46e5',
  created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE media (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id   BIGINT UNSIGNED NOT NULL,
  guest_name VARCHAR(100) NOT NULL,
  type       ENUM('photo','video') NOT NULL,
  file_path  VARCHAR(255) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  INDEX idx_event (event_id)
) ENGINE=InnoDB;

CREATE TABLE sessions (
  id            VARCHAR(64) PRIMARY KEY,
  user_id       BIGINT UNSIGNED NULL,
  payload       LONGTEXT NOT NULL,
  last_activity INT UNSIGNED NOT NULL,
  INDEX idx_activity (last_activity)
) ENGINE=InnoDB;
```

---

## [ROUTING]  (maps Laravel routes → plain PHP)

`.htaccess` (in `public/`):

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```

`app/core/Router.php` — minimal:

```php
$router->get('/',            [EventController::class, 'index']);
$router->get('/events',      [EventController::class, 'index']);
$router->get('/events/{id}', [EventController::class, 'show']);

// auth-protected
$router->get('/dashboard',           [HostController::class, 'dashboard'], ['auth']);
$router->get('/events/create',       [EventController::class, 'create'],  ['auth']);
$router->post('/events',             [EventController::class, 'store'],   ['auth','csrf']);
$router->get('/events/{id}/edit',    [EventController::class, 'edit'],    ['auth']);
$router->put('/events/{id}',         [EventController::class, 'update'],  ['auth','csrf']);
$router->delete('/events/{id}',      [EventController::class, 'destroy'], ['auth','csrf']);

$router->get('/host',                [HostController::class, 'dashboard'],['auth']);
$router->get('/host/events/{id}/qr', [HostController::class, 'qrCode'],   ['auth']);
$router->get('/host/events/{id}/media',[HostController::class,'media'],   ['auth']);
$router->delete('/host/media/{id}',  [HostController::class, 'destroyMedia'], ['auth','csrf']);

// guest (public)
$router->get('/g/{slug}',             [GuestController::class, 'welcome']);
$router->post('/g/{slug}/upload',     [GuestController::class, 'upload'], ['csrf']);
$router->get('/g/{slug}/media',       [GuestController::class, 'media']);
```

---

## [SYSTEM_FLOW]

### Flow 1: Host creates event
```
[Register/Login] → [Dashboard] → [Create Event: title, date, location, welcome, color]
        ↓
  INSERT into events (slug auto-generated)  →  QR code generated
        ↓
  Share link /g/{slug} or print QR
```

### Flow 2: Guest uploads media (via QR)
```
[Scan QR] → /g/{slug} → GET /g/{slug}/media  (CSRF meta + XSRF cookie)
        ↓
[Enter name] → stored in sessionStorage (guest_name)
        ↓
[Upload modes]  ├── Gallery (multiple files, drag&drop)
                ├── Camera  (getUserMedia + canvas → JPEG)
                └── Video   (getUserMedia + MediaRecorder → webm/mp4)
        ↓
POST /g/{slug}/upload  (multipart, X-CSRF-TOKEN header, Accept: application/json)
        ↓
  Validate mime + size → move_uploaded_file → INSERT media
        ↓
  Return JSON {success, media:{…}} → JS reload gallery
        ↓
  All guests see live items (poll /g/{slug}/media every 5s)
```

### Flow 3: Host manages media
```
[Host Dashboard] → [Event detail] → media grid → view / delete
```

---

## [SECURITY]

| Concern | Approach |
|---------|----------|
| **SQL Injection** | PDO prepared statements everywhere (never string-concat) |
| **XSS** | `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')` on all output |
| **CSRF** | Random token in session; hidden `_token` + `X-CSRF-TOKEN` header; `hash_equals()` |
| **Passwords** | `password_hash()` / `password_verify()` (bcrypt/argon2) |
| **Sessions** | `session.cookie_httponly=1`, `cookie_samesite=Lax`, regenerate id on login |
| **File uploads** | Whitelist mime (finfo) + extension; store outside executable path; random filename |
| **Auth gate** | `Auth::check()` middleware → redirect to /login |
| **Owner check** | Compare `event.user_id === Auth::id()` → 403 otherwise |
| **RTL/Headers** | `Content-Type: text/html; charset=utf-8`; UTF-8 everywhere |

---

## [UI / STYLING]

- **Direction:** `lang="ar" dir="rtl"` on `<html>`.
- **Tailwind:** utility classes for layout, spacing, custom indigo accent per event.
- **Bootstrap:** modals (lightbox, delete confirm), grid fallback, RTL bundle.
- **Font Awesome:** icons — upload, camera, video, qr, trash, copy, play.
- **Fonts:** Arabic webfont (e.g. Cairo / Tajawal) via `@font-face` or CDN.
- **Responsive:** mobile-first; guest page optimized for phone + camera.
- **Theme color:** `events.accent_color` injected as CSS variable `--accent`.

Build:
```bash
npx tailwindcss -i public/assets/css/tailwind.css \
                -o public/assets/css/app.css --minify
```

---

## [ORPHANS & PENDING]

| Item | Status | Note |
|------|--------|------|
| Guestbook | ⏳ Later | Not in v1 |
| Slideshow mode | ⏳ Later | Fullscreen auto-advance |
| Face recognition | ❌ No | Not needed |
| Payments/Billing | ❌ No | Not needed |
| S3/remote storage | ⏳ Optional | Swap upload helper |
| Email verification | ⏳ Later | Not in v1 |

---

## [LOGGING STRATEGY]

- **Destination:** `storage/logs/app.log` (append) + PHP `error_log`.
- **Levels:** DEBUG, INFO, WARNING, ERROR.
- **Context:** log `user_id`, `event_id`, `media_id`, action, IP.
- **Exclude:** never log passwords, tokens, or PII.

```php
function log_event(string $level, string $msg, array $ctx = []): void;
```

---

## [MILESTONES]

### M1: Core Foundation
- [ ] PDO `Database` singleton + config loader
- [ ] Router with `{param}` support + middleware flags
- [ ] `Request` / `Response` / `View` helpers
- [ ] Session + CSRF bootstrap

### M2: Auth
- [ ] `users` table + register/login/logout
- [ ] Password hashing + session guard
- [ ] Auth-protected routes

### M3: Event Management
- [ ] Events CRUD (create/edit/delete/list)
- [ ] Slug auto-generation (unique)
- [ ] Owner-only guard (403)
- [ ] accent_color / welcome_message

### M4: QR Code
- [ ] `GET /host/events/{id}/qr` → PNG linking `/g/{slug}`

### M5: Guest Upload Page
- [ ] Arabic RTL responsive layout
- [ ] Name entry (sessionStorage)
- [ ] Gallery (multiple + drag&drop), Camera, Video recording
- [ ] XHR progress bar + toast

### M6: Gallery + Host Dashboard
- [ ] Media grid (photos + videos) + lightbox
- [ ] Polling every 5s
- [ ] Host media management (view/delete)
- [ ] QR + copy-link

### M7: Hardening
- [ ] CSRF on all POST/PUT/DELETE
- [ ] Mime whitelist + size limits
- [ ] Error logging + clean JSON errors
- [ ] `variables_order="EGPCS"` for session persistence

---

## Design Decisions

| Decision | Why |
|----------|-----|
| **Plain PHP front controller** | No framework overhead; full control; easy XAMPP deploy |
| **PDO prepared statements** | Portable, safe, no ORM needed |
| **Vanilla JS + Alpine-free** | Guest page is one interactive page; keep it dependency-light |
| **Tailwind + Bootstrap together** | Tailwind for utility layout, Bootstrap for ready components (modals/RTL) |
| **Font Awesome icons** | Rich icon set for upload/camera/video/qr/trash |
| **Session-based auth** | Simple, built into PHP; MySQL session store optional |
| **Polling over WebSockets** | Simpler infra; 5s refresh is sufficient |
| **Media outside webroot (or guarded)** | Prevent direct script execution in upload dir |
| **Slug-based guest URLs** | `/g/{slug}` — short, QR-friendly, no auth |
| **sessionStorage for guest name** | No backend session needed; persists per device |
```
