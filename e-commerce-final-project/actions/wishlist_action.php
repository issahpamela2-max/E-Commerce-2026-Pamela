<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/WishlistController.php';

/*
 * Saves or unsaves a piece (the heart on product cards and pages), or removes
 * one from views/account/wishlist.php (mode=remove). Customers only.
 * The heart button sends it without reloading and gets JSON back:
 * { ok, saved, count, message }. Without JavaScript the page reloads.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'views/account/wishlist.php');
}

$productId = (int) ($_POST['product_id'] ?? 0);
$back = hm_back_url(BASE_URL . 'views/shop.php');

if (!is_logged_in()) {
    $message = 'Sign in to save pieces to your wishlist.';
    // Come back to the same page after signing in.
    $_SESSION['redirect_after_login'] = $back;
    if (hm_is_ajax()) {
        hm_json(['ok' => false, 'message' => $message, 'redirect' => BASE_URL . 'views/login.php'], 401);
    }
    $_SESSION['info'] = $message;
    redirect(BASE_URL . 'views/login.php');
}

if (is_admin()) {
    if (hm_is_ajax()) {
        hm_json(['ok' => false, 'message' => 'Staff accounts do not have a wishlist.'], 403);
    }
    redirect(hm_home_for_role());
}

$controller = new WishlistController();
$customerId = get_customer_id();

if ($productId <= 0) {
    hm_form_error('That piece could not be found.', [], $back);
}

if (($_POST['mode'] ?? '') === 'remove') {
    $controller->remove($customerId, $productId);
    $saved = false;
} else {
    $saved = $controller->toggle($customerId, $productId);
}

$message = $saved ? 'Saved to your wishlist.' : 'Removed from your wishlist.';

if (hm_is_ajax()) {
    hm_json(['ok' => true, 'saved' => $saved, 'count' => $controller->count($customerId), 'message' => $message]);
}

$_SESSION['success'] = $message;
redirect($back);
