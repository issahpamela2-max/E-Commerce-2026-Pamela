<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ReviewController.php';

/*
 * Saves a customer's review from the form on views/single_product.php:
 * product_id, rating (1 to 5), title, body. Only customers who have paid for
 * the piece can review it. The review is shown once an admin approves it.
 */

require_customer();

$productId = (int) ($_POST['product_id'] ?? 0);
$productUrl = BASE_URL . 'views/single_product.php?pro_id=' . $productId;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $productId <= 0) {
    redirect(BASE_URL . 'views/shop.php');
}

$result = (new ReviewController())->submit(get_customer_id(), $productId, [
    'rating' => $_POST['rating'] ?? 0,
    'title' => $_POST['title'] ?? '',
    'body' => $_POST['body'] ?? '',
]);

if ($result === true) {
    hm_form_success($productUrl . '#reviews', 'Thank you! Your review will appear once our team has checked it.');
}

hm_form_error($result['message'], $result['errors'], $productUrl . '#write-review');
