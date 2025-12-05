<?php
// Simple URL shortener that stores mappings in data/shortlinks.json
header('Content-Type: application/json');

$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']);
$baseUrl = rtrim($baseUrl, '/\\');

$storageDir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
$storageFile = $storageDir . DIRECTORY_SEPARATOR . 'shortlinks.json';
if (!file_exists($storageDir)) mkdir($storageDir, 0755, true);
if (!file_exists($storageFile)) file_put_contents($storageFile, json_encode(new stdClass()));

function genCode($length = 6) {
    $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $max = strlen($chars) - 1;
    $out = '';
    for ($i = 0; $i < $length; $i++) $out .= $chars[random_int(0, $max)];
    return $out;
}

$url = isset($_REQUEST['url']) ? trim($_REQUEST['url']) : '';
if (!$url) {
    echo json_encode(['success' => false, 'error' => 'Missing url parameter']);
    exit;
}

$map = json_decode(file_get_contents($storageFile), true) ?: [];
// If URL already exists, return existing code
foreach ($map as $code => $u) {
    if ($u === $url) {
        echo json_encode(['success' => true, 'short_url' => $baseUrl . '/s.php?c=' . $code]);
        exit;
    }
}

// Generate unique code
$tries = 0;
do {
    $code = genCode(6);
    $tries++;
    if ($tries > 10) break;
} while (isset($map[$code]));

$map[$code] = $url;
file_put_contents($storageFile, json_encode($map, JSON_PRETTY_PRINT));

$shortUrl = $baseUrl . '/s.php?c=' . $code;
echo json_encode(['success' => true, 'short_url' => $shortUrl]);

?>