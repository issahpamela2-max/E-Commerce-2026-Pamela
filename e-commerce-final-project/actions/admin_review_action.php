<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ReviewController.php';

/*
 * Moderates a review from views/admin/reviews.php. Admin only.
 * mode=approved|hidden|pending changes whether it is shown, mode=reply saves
 * the shop's public reply, mode=delete removes it. Returns to the list.
 */

require_admin();

$back = hm_back_url(BASE_URL . 'views/admin/reviews.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($back);
}

$controller = new ReviewController();
$reviewId = (int) ($_POST['review_id'] ?? 0);
$mode = (string) ($_POST['mode'] ?? '');

$messages = [
    'approved' => 'Review approved. It now shows on the product page.',
    'hidden' => 'Review hidden from the shop.',
    'pending' => 'Review moved back to waiting.',
];

if (!$controller->get($reviewId)) {
    $_SESSION['error'] = 'Review not found.';
} elseif ($mode === 'delete') {
    $controller->delete($reviewId);
    $_SESSION['success'] = 'Review deleted.';
} elseif ($mode === 'reply') {
    $result = $controller->reply($reviewId, $_POST['admin_reply'] ?? '');
    if ($result === true) {
        $_SESSION['success'] = 'Reply saved.';
    } else {
        $_SESSION['error'] = $result;
    }
} elseif (isset($messages[$mode]) && $controller->setStatus($reviewId, $mode)) {
    $_SESSION['success'] = $messages[$mode];
} else {
    $_SESSION['error'] = 'Unknown action.';
}

redirect($back);
