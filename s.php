<?php
// Redirector for short codes stored in data/shortlinks.json
$storageFile = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'shortlinks.json';
if (!file_exists($storageFile)) {
    header('HTTP/1.1 404 Not Found');
    echo 'Not found';
    exit;
}
$map = json_decode(file_get_contents($storageFile), true) ?: [];
$code = isset($_GET['c']) ? $_GET['c'] : '';
if (!$code || !isset($map[$code])) {
    header('HTTP/1.1 404 Not Found');
    echo 'Not found';
    exit;
}
$target = $map[$code];
// Basic safety: ensure URL is absolute
if (!preg_match('#^https?://#', $target)) {
    header('HTTP/1.1 400 Bad Request');
    echo 'Invalid target';
    exit;
}
header('Location: ' . $target, true, 302);
exit;
?>