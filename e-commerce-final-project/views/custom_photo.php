<?php
/*
 * Shows one photo from a custom request (?id=image_id). The photos sit in
 * uploads/custom/, which the web server won't serve directly, so only the
 * customer who sent the request and admins can see them.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomRequestController.php';

if (!is_logged_in()) {
    http_response_code(403);
    exit;
}

$image = (new CustomRequestController())->getImage((int) ($_GET['id'] ?? 0));

if (!$image || (!is_admin() && (int) $image['customer_id'] !== get_customer_id())) {
    http_response_code(404);
    exit;
}

// basename() keeps the path inside the photo folder whatever is in the database.
$path = HM_CUSTOM_PHOTO_DIR . basename($image['file_name']);
if (!is_file($path)) {
    http_response_code(404);
    exit;
}

$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($path);
