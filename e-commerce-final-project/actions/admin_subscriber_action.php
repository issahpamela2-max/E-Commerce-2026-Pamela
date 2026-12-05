<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SubscriberController.php';

/*
 * Newsletter list in the admin: GET downloads current subscribers as a CSV
 * file (for importing into a mailing service); POST mode=delete removes one.
 * Admin only.
 */

require_admin();

$controller = new SubscriberController();
$pageUrl = BASE_URL . 'views/admin/subscribers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['mode'] ?? '') === 'delete' && $controller->delete((int) ($_POST['subscriber_id'] ?? 0))) {
        $_SESSION['success'] = 'Subscriber removed.';
    } else {
        $_SESSION['error'] = 'Subscriber not found.';
    }
    redirect($pageUrl);
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . hm_slug(HM_SITE_NAME) . '-subscribers-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
// The byte-order mark makes Excel read the file as UTF-8.
fwrite($out, "\xEF\xBB\xBF");
// Each row carries the subscriber's own unsubscribe link, to put in every newsletter sent.
fputcsv($out, ['Email', 'Subscribed on', 'Has an account', 'Unsubscribe link']);
foreach ($controller->getAll() as $row) {
    if ($row['unsubscribed_at'] !== null) {
        continue;
    }
    // A cell starting with = + - @ could run as a formula in Excel.
    $email = preg_match('/^[=+\-@]/', $row['email']) ? "'" . $row['email'] : $row['email'];
    fputcsv($out, [$email, date('Y-m-d', strtotime($row['subscribed_at'])), $row['has_account'] ? 'Yes' : 'No', SubscriberController::unsubscribeUrl($row['unsubscribe_token'])]);
}
fclose($out);
