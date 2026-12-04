<?php
header('Content-Type: application/json; charset=utf-8');
$status = function_exists('opcache_get_status') ? opcache_get_status(false) : null;
$out = [
    'opcache' => function_exists('opcache_reset'),
    'enabled' => is_array($status) ? ($status['opcache_enabled'] ?? null) : null,
    'validate_timestamps' => $status['opcache_statistics']['validate_timestamps'] ?? null,
];
if (isset($_GET['reset']) && function_exists('opcache_reset')) {
    $out['reset'] = opcache_reset();
}
echo json_encode($out);
