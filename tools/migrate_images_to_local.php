<?php
// Migration script: download external product images into local uploads/ and update DB
// Usage: run from project root: php tools/migrate_images_to_local.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

$servername = 'localhost';
$username = 'root';
$password = '';
$dbname = 'oyewole_farms2';

$uploadDir = __DIR__ . '/../uploads';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$placeholderSrc = __DIR__ . '/../assets/no-image.svg';
$placeholderDest = $uploadDir . '/no-image.svg';
if (!file_exists($placeholderDest) && file_exists($placeholderSrc)) {
    copy($placeholderSrc, $placeholderDest);
    @chmod($placeholderDest, 0644);
}

$allowedTypes = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml'];
$maxFileSize = 5 * 1024 * 1024; // 5MB

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo "DB connection failed: " . $conn->connect_error . "\n";
    exit(1);
}

// Find products with external URLs or missing images
$sql = "SELECT id, name, image FROM products WHERE image IS NULL OR image = '' OR image LIKE 'http%';";
$res = $conn->query($sql);
if (!$res) {
    echo "Query failed: " . $conn->error . "\n";
    exit(1);
}

$updated = 0;
$skipped = 0;
$failed = 0;

function sanitizeFilename($name) {
    $base = pathinfo($name, PATHINFO_FILENAME);
    $base = preg_replace('/[^A-Za-z0-9_\-]/', '_', $base);
    return $base;
}

while ($row = $res->fetch_assoc()) {
    $id = $row['id'];
    $name = $row['name'] ?: 'product';
    $image = $row['image'];

    if (!$image || trim($image) === '') {
        // Set placeholder
        $localPath = 'uploads/no-image.svg';
        $stmt = $conn->prepare("UPDATE products SET image = ? WHERE id = ?");
        $stmt->bind_param('si', $localPath, $id);
        if ($stmt->execute()) { $updated++; }
        $stmt->close();
        continue;
    }

    // Download external image
    echo "Processing id=$id image=$image ... ";
    $ch = curl_init($image);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    $data = curl_exec($ch);
    $info = curl_getinfo($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($data === false || empty($data) || $info['http_code'] != 200) {
        echo "failed to download (http_code=" . ($info['http_code'] ?? 'n/a') . ") - setting placeholder\n";
        $localPath = 'uploads/no-image.svg';
        $stmt = $conn->prepare("UPDATE products SET image = ? WHERE id = ?");
        $stmt->bind_param('si', $localPath, $id);
        if ($stmt->execute()) { $updated++; }
        $stmt->close();
        $failed++;
        continue;
    }

    $contentType = $info['content_type'] ?? '';
    if (!in_array($contentType, $allowedTypes)) {
        echo "invalid content-type ($contentType) - setting placeholder\n";
        $localPath = 'uploads/no-image.svg';
        $stmt = $conn->prepare("UPDATE products SET image = ? WHERE id = ?");
        $stmt->bind_param('si', $localPath, $id);
        if ($stmt->execute()) { $updated++; }
        $stmt->close();
        $failed++;
        continue;
    }

    if (strlen($data) > $maxFileSize) {
        echo "file too large - setting placeholder\n";
        $localPath = 'uploads/no-image.svg';
        $stmt = $conn->prepare("UPDATE products SET image = ? WHERE id = ?");
        $stmt->bind_param('si', $localPath, $id);
        if ($stmt->execute()) { $updated++; }
        $stmt->close();
        $failed++;
        continue;
    }

    // Determine extension from content-type or URL
    $ext = null;
    switch ($contentType) {
        case 'image/jpeg': $ext = 'jpg'; break;
        case 'image/png': $ext = 'png'; break;
        case 'image/gif': $ext = 'gif'; break;
        case 'image/webp': $ext = 'webp'; break;
        case 'image/svg+xml': $ext = 'svg'; break;
    }
    if (!$ext) {
        $ext = pathinfo(parse_url($image, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
    }

    $safeName = sanitizeFilename($name);
    $fileName = $safeName . '_' . uniqid() . '.' . $ext;
    $filePath = $uploadDir . '/' . $fileName;

    if (file_put_contents($filePath, $data) === false) {
        echo "failed to save file - setting placeholder\n";
        $localPath = 'uploads/no-image.svg';
        $stmt = $conn->prepare("UPDATE products SET image = ? WHERE id = ?");
        $stmt->bind_param('si', $localPath, $id);
        if ($stmt->execute()) { $updated++; }
        $stmt->close();
        $failed++;
        continue;
    }
    @chmod($filePath, 0644);

    $localPath = 'uploads/' . $fileName;
    $stmt = $conn->prepare("UPDATE products SET image = ? WHERE id = ?");
    $stmt->bind_param('si', $localPath, $id);
    if ($stmt->execute()) {
        echo "saved -> $localPath\n";
        $updated++;
    } else {
        echo "db update failed: " . $stmt->error . "\n";
        $failed++;
    }
    $stmt->close();
}

echo "\nMigration complete. Updated: $updated, Failed: $failed\n";
$conn->close();

?>
