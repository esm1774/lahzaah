<?php

declare(strict_types=1);

/**
 * استعادة بيانات الإنتاج بعد مسحها بواسطة أداة الترحيل /migrate.
 *
 * ما ضاع: صفوف قاعدة البيانات (events + media) للفعالية 136 وللفعالية 3.
 * ما بقي: ملفات الصور على القرص داخل storage/media/.
 *
 * الاستخدام:
 *   php database/restore_production.php            → تقرير فقط (dry-run)
 *   php database/restore_production.php --apply    → تنفيذ الاستعادة
 */

define('BASE_PATH', '/Applications/XAMPP/xamppfiles/htdocs/lahdha');
require BASE_PATH . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

$apply = in_array('--apply', $argv ?? [], true);
$pdo = Lahdha\Core\Database::remote();

$events = [
    [
        'id'              => 3,
        'owner_id'        => 7,
        'slug'            => 'restored-event-3',
        'title'           => 'استعادة — فعالية سابقة',
        'status'          => 'active',
        'upload_enabled'  => 1,
        'guestbook_enabled' => 1,
        'live_wall_enabled'  => 0,
        'folder'          => 'media/3',
        'files'           => [
            '2935f8f3-51f1-4c71-990d-dc4ef4b8c124.jpg',
            '51cae095-c5de-471e-87a8-b76a2650da75.jpg',
            '3dff0a41-d54e-483d-be0c-e320ca04e92e.jpg',
            'aa57c74b-82e0-4bc9-8040-08ab2094a79e.jpg',
            'ed33227c-590c-4eab-8f6e-a47c0fff44d6.jpg',
            'db629e87-f730-4820-a909-5e8564cb2101.jpg',
            '511dce53-ee3f-43b3-a041-2f581b7df3c4.jpg',
            'e580bfb3-4e2f-4c9d-ae01-69d24900c328.jpg',
        ],
        'names' => [
            'IMG_0234.jpeg', 'IMG_0229.jpeg', 'IMG_0232.jpeg', 'IMG_0225.jpeg',
            'IMG_0222.jpeg', 'IMG_0223.jpeg', 'IMG_0224.jpeg', 'image.jpg',
        ],
    ],
    [
        'id'              => 136,
        'owner_id'        => 7,
        'slug'            => '5sf5339zn72n6gs8kknm5nn9',
        'title'           => 'تجرب',
        'status'          => 'active',
        'upload_enabled'  => 1,
        'guestbook_enabled' => 1,
        'live_wall_enabled'  => 0,
        'expires_at'      => '2026-10-22 13:20:00',
        'folder'          => 'media/136',
        'files'           => [
            '5b237727-de30-4e8d-b80d-428ab83f8606.jpg',
            'f716c5f5-bcf2-4310-abd5-a226d0e75304.jpg',
            '2e5a1048-8d1a-4d86-9889-6266a2a096c4.jpg',
            '19134fc1-0ad0-4467-8945-4045183a6232.jpg',
            'bacf5476-4f0e-4605-b8e7-0e037700c615.jpg',
            '38733b1d-0365-490c-ac2a-6cf810c87755.jpg',
            '47dcbaed-f027-44d4-a555-08547ab4a2f9.jpg',
            '6142efec-8f4a-4666-b43e-8f9b7923f5b5.jpg',
            '7f2daf43-3364-46f1-ac04-fdba55ab1edc.jpg',
        ],
        'names' => [
            'IMG_0234.jpeg', 'IMG_0229.jpeg', 'IMG_0232.jpeg', 'IMG_0225.jpeg',
            'IMG_0222.jpeg', 'IMG_0223.jpeg', 'IMG_0224.jpeg', 'IMG_0234.jpeg',
            'IMG_0209.jpeg',
        ],
        'tokens' => ['2e5a1048-8d1a-4d86-9889-6266a2a096c4.jpg' => '2e6a1fe848a843e7e50f6b8ce52f98ba'],
    ],
    // أُضيفت لاحقًا: فعالية «حفل١» التي أنشأها المالك في 2026-10-24 ومُسحت
    // بياناتها بنفس أداة الترحيل. الملفان موجودان على القرص في media/404.
    [
        'id'              => 404,
        'owner_id'        => 7,
        'slug'            => 'wtddtk89ue8yctnudqcoiarf',
        'title'           => 'حفل١',
        'status'          => 'active',
        'upload_enabled'  => 1,
        'guestbook_enabled' => 1,
        'live_wall_enabled' => 0,
        'created_at'      => '2026-10-24 20:40:00',
        'folder'          => 'media/404',
        'files'           => [
            'e0852060-5cae-41dd-8f62-f54d9bf49f6d.jpg',
            'e03a042c-62b5-42df-8697-2f577e7aaa40.jpg',
        ],
        'names' => ['photo-1.jpg', 'photo-2.jpg'],
        'sizes' => [7610571, 3633226],
        'media_created_at' => '2026-10-24 20:44:00',
    ],
];

echo $apply ? "⚙  وضع التنفيذ\n\n" : "🔍 تقرير (dry-run) — لم يُنفَّذ شيء\n\n";

foreach ($events as $e) {
    $exists = $pdo->query('SELECT COUNT(*) FROM events WHERE id = ' . (int) $e['id'])->fetchColumn();
    echo "الفعالية #{$e['id']} ({$e['slug']}) — " . ($exists ? "موجودة أصلًا، ستُتخطّى" : "غير موجودة") . "\n";

    if ($exists) {
        continue;
    }

    $cols = [
        'id'                 => (int) $e['id'],
        'owner_id'           => (int) $e['owner_id'],
        'slug'               => $e['slug'],
        'title'              => $e['title'],
        'description'        => null,
        'event_date'         => null,
        'status'             => $e['status'],
        'upload_enabled'     => (int) $e['upload_enabled'],
        'guestbook_enabled'  => (int) $e['guestbook_enabled'],
        'live_wall_enabled'  => (int) $e['live_wall_enabled'],
        'expires_at'         => $e['expires_at'] ?? null,
        'created_at'         => $e['created_at'] ?? '2026-10-21 09:45:00',
        'updated_at'         => $e['created_at'] ?? '2026-10-21 09:45:00',
    ];

    $sql = 'INSERT INTO events (' . implode(', ', array_keys($cols)) . ') VALUES ('
        . implode(', ', array_fill(0, count($cols), '?')) . ')';

    if ($apply) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($cols));
        echo "  ✔ أُنشئت الفعالية #{$e['id']}\n";
    } else {
        echo "  → ستُنشأ: {$e['title']} (المالك #{$e['owner_id']})\n";
    }

    foreach ($e['files'] as $i => $file) {
        $name = $e['names'][$i] ?? ('file' . ($i + 1) . '.jpg');
        $path = $e['folder'] . '/' . $file;

        $row = [
            'event_id'          => (int) $e['id'],
            'album_id'          => null,
            'storage_path'      => $path,
            'original_filename' => $name,
            'mime_type'         => 'image/jpeg',
            'media_type'        => 'image',
            'size_bytes'        => (int) ($e['sizes'][$i] ?? 0),
            'width'             => null,
            'height'            => null,
            'guest_name'        => null,
            'ip_address'        => null,
            'guest_token'       => $e['tokens'][$file] ?? null,
            'status'            => 'approved',
            'created_at'        => $e['media_created_at'] ?? '2026-10-21 09:48:00',
        ];

        if ($apply) {
            $ins = 'INSERT INTO media (' . implode(', ', array_keys($row)) . ') VALUES ('
                . implode(', ', array_fill(0, count($row), '?')) . ')';
            $pdo->prepare($ins)->execute(array_values($row));
        }
    }

    echo '  → ' . count($e['files']) . " صورة ستُربط بالفعالية\n\n";
}

if (!$apply) {
    echo "للتنفيذ: php database/restore_production.php --apply\n";
}
