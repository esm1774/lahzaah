# Share Events - PROJECT_MAP

## [TECH_STACK]

| Layer | Technology | Version | Status |
|-------|-----------|---------|--------|
| **Runtime** | PHP | 8.4.12 | ✅ Current |
| **Framework** | Laravel | 13.8.0 skeleton (13.14.0 core) | ✅ Latest |
| **Database** | MySQL / SQLite (test) | 9.4.0 | ✅ Current |
| **Template** | Blade + TailwindCSS | 4.3.0 | ✅ Latest |
| **Interactivity** | Alpine.js | 3.15.12 | ✅ Latest |
| **Build** | Vite | 8.0.16 | ✅ Latest |
| **Auth** | Laravel Breeze (Blade) | bundled | ✅ Current |
| **QR Code** | endroid/qr-code | 6.x | ✅ Latest |
| **Storage** | Laravel Filesystem (local dev / S3 prod) | — | ✅ Configurable |

---

## [ARCHITECTURE]

```
┌───────────────────────────────────────────────────────────┐
│                         HTTP Layer                        │
│  web.php: events CRUD / host dashboard / guest pages      │
│  auth.php: login, register, password reset                │
├───────────────────────────────────────────────────────────┤
│                     Controllers                            │
│  EventController  → CRUD events                           │
│  HostController   → dashboard, QR code, media management  │
│  GuestController  → public welcome, upload, media JSON    │
├───────────────────────────────────────────────────────────┤
│                    Eloquent Models                         │
│  User → hasMany Event                                     │
│  Event → belongsTo User, hasMany Media                    │
│  Media → belongsTo Event                                  │
├───────────────────────────────────────────────────────────┤
│                     View Layer                             │
│  events/ → index, create, show, edit                      │
│  guest/welcome → PWA-style upload + camera + gallery      │
│  host/dashboard → events list + QR + media management     │
├───────────────────────────────────────────────────────────┤
│  Logging: Laravel Monolog (daily)                         │
└───────────────────────────────────────────────────────────┘
```

---

## [SYSTEM_FLOW]

### Flow 1: Host creates event
```
[Register] → [Host Dashboard] → [Create Event (title, date, location, welcome msg, color)]
                                  ↓
                          Event created with unique slug + QR code
                                  ↓
                    Share link or print QR for guests
```

### Flow 2: Guest uploads media (via QR code)
```
[Scan QR] → [/g/{slug}] → [Enter name] → [Upload screen]
                                           ├── Choose from Gallery (file picker)
                                           ├── Capture Photo (Camera API)
                                           └── Record Video (MediaRecorder API)
                                                  ↓
                                        Media saved to event gallery
                                                  ↓
                                        All guests see it live (auto-refresh)
```

### Flow 3: Host manages media
```
[Host Dashboard] → [Event detail] → [Media grid view]
                                      ↓
                              View / Delete any media
```

---

## [ORPHANS & PENDING]

| Item | Status | Note |
|------|--------|------|
| Guestbook | ⏳ Later | Not in v1 |
| Slideshow mode | ⏳ Later | Fullscreen auto-advance |
| Face recognition | ❌ No | As per user, not needed |
| Payments/Billing | ❌ No | Not needed |
| S3 deployment config | ⏳ Optional | `.env` ready, configure when deploying |

---

## [LOGGING STRATEGY]

- **Channel:** `daily` (Laravel default)
- **Levels:** debug, info, notice, warning, error
- **Context:** log `user_id`, `event_id`, `media_id` with actions
- **Exclude:** Never log passwords, tokens, or PII

---

## [MILESTONES] — Completed

### M1: Event Management ✅
- CRUD for events with slug, welcome_message, accent_color
- Owner-only edit/delete (403 otherwise)
- Slug auto-generated on create

### M2: Guest Upload Page ✅ (`/g/{slug}`)
- PWA-style responsive page (mobile-first)
- Guest enters name (stored in sessionStorage)
- 3 upload modes: Gallery picker, Camera capture, Video recording
- Drag & drop support
- Upload progress bar (XHR)
- Toast notifications

### M3: Media Gallery ✅
- Grid display (photos + videos)
- Auto-refresh every 5 seconds (polling)
- Lightbox viewer for full-size media
- Guest name overlay on each media item

### M4: Host Dashboard ✅
- Events list with stats (media count, guest count)
- QR code generation (endroid/qr-code, PNG)
- Guest link copy button
- Media management (view + delete)

### M5: QR Code ✅
- `GET /host/events/{id}/qr` → returns PNG image
- Links to `/g/{slug}` guest page
- Built with endroid/qr-code v6

### M6: Tests ✅ (30 tests, 59 assertions)
- Guest access for events index
- Auth gates for create/edit/delete
- Guest upload endpoint
- Host dashboard access
- Media JSON endpoint

---

## Design Decisions

| Decision | Why |
|----------|-----|
| **Alpine.js single-page guest page** | No full SPA framework needed. One interactive page with Alpine state. |
| **Polling over WebSockets** | Simpler infrastructure. 5-second polling is sufficient for this use case. |
| **No JS framework for admin** | Host dashboard is standard Blade. Only guest page needs interactivity. |
| **Camera + Video in browser** | MediaDevices API + MediaRecorder — no app download needed for guests. |
| **endroid/qr-code** | Pure PHP, no external API calls, simple builder pattern. |
| **SessionStorage for guest name** | No backend session needed. Name persists across page reload on same device. |
| **Local storage dev, S3 ready** | Laravel Filesystem abstraction — same code works with `public` or `s3` disk. |
