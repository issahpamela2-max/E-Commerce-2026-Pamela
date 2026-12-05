<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomRequestController.php';

/*
 * Saves a custom furniture request from views/custom_request.php (sent with
 * js/app.js, so it answers in JSON; without JavaScript it redirects).
 * Signed-in customers only. Success goes to the new request in their account.
 */

if (!is_customer()) {
    hm_form_error('Please sign in with a customer account to send a request.', [], BASE_URL . 'views/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'views/custom_request.php');
}

// A form bigger than post_max_size arrives empty; say so instead of "fill in the fields".
if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    hm_form_error('Your photos are too large to send together. Please choose fewer or smaller photos.', [], BASE_URL . 'views/custom_request.php');
}

$result = (new CustomRequestController())->submit(get_customer_id(), $_POST, $_FILES);

if (!$result['ok']) {
    hm_form_error($result['message'], $result['errors'], BASE_URL . 'views/custom_request.php');
}

hm_form_success(
    BASE_URL . 'views/account/custom_request.php?id=' . (int) $result['id'],
    'Thank you! Your request has been sent. We will email you when your quote is ready.'
);
