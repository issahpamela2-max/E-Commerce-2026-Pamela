<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SubscriberController.php';

/*
 * Newsletter sign-up from the footer form (email). Sent without reloading
 * when JavaScript is on; otherwise returns to the page with a message.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'index.php');
}

$back = hm_back_url();

// A filled-in hidden "website" field means a bot filled the form.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    if (hm_is_ajax()) {
        hm_json(['ok' => true, 'message' => 'Thank you for subscribing.']);
    }
    hm_form_success($back, 'Thank you for subscribing.');
}

$result = (new SubscriberController())->subscribe($_POST['email'] ?? '');

if ($result === 'new' || $result === 'already') {
    $message = $result === 'new'
        ? "Thank you for subscribing. We'll send new pieces and offers to your inbox."
        : 'You are already on our list. Thank you!';
    if (hm_is_ajax()) {
        hm_json(['ok' => true, 'message' => $message]);
    }
    hm_form_success($back, $message);
}

hm_form_error($result, ['email' => $result], $back);
