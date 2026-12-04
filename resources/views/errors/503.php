<?php
/**
 * صفحة انشغال مؤقت (503) — تُعرض عند الصيانة أو ضغط قاعدة البيانات.
 * مكتوبة بأنماط داخلية حتى تعمل دون أي أصول خارجية.
 */
$retry = isset($retryAfter) ? (int) $retryAfter : 60;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>لحظة — انشغال مؤقت</title>
    <style>
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;
            font-family:system-ui,"Segoe UI",Tahoma,sans-serif;background:#fdf5f7;color:#3f0e1e;padding:24px}
        .card{max-width:520px;background:#fff;border:1px solid #f7d0dc;border-radius:20px;
              padding:36px 28px;text-align:center;box-shadow:0 20px 50px rgba(159,38,75,.08)}
        .icon{font-size:44px;line-height:1}
        h1{font-size:22px;margin:16px 0 10px}
        p{color:#6b7280;line-height:1.9;font-size:14px;margin:0 0 10px}
        .retry{display:inline-block;margin-top:16px;background:#bf3560;color:#fff;
               text-decoration:none;padding:12px 28px;border-radius:12px;font-weight:700;font-size:14px}
        .hint{font-size:12px;color:#9ca3af;margin-top:18px}
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">⏳</div>
        <h1>الموقع مشغول قليلًا</h1>
        <p>هناك عدد كبير من الزوار الآن. أعد المحاولة بعد لحظات — بياناتك وصورك لم تتأثر.</p>
        <p>يمكنك تحديث الصفحة تلقائيًا بالمحاولة مرة أخرى.</p>
        <a class="retry" href="<?= htmlspecialchars((string) ($_SERVER['REQUEST_URI'] ?? '/'), ENT_QUOTES, 'UTF-8') ?>">إعادة المحاولة</a>
        <p class="hint">يُرجى المحاولة بعد <?= $retry ?> ثانية.</p>
    </div>
</body>
</html>
