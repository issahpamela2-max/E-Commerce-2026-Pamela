<?php

/*
 * Paystack webhook. Paystack calls this address when a payment succeeds, so an
 * order is confirmed even if the customer closes the browser before returning
 * to the store.
 *
 * Set it up once in the Paystack dashboard: Settings > API Keys & Webhooks >
 * Test Webhook URL, for example
 * https://<your-server>/<project-folder>/actions/paystack_webhook.php
 *
 * Every call is checked with the secret key (X-Paystack-Signature), so other
 * sites can't fake a payment. No form or sign-in here, and nobody is redirected:
 * it only updates the order.
 */

// Paystack doesn't send our form token; the signature check replaces it.
define('HM_SKIP_CSRF', true);

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

if (!paystack_is_configured()
    || $signature === ''
    || !hash_equals(hash_hmac('sha512', $payload, PAYSTACK_SECRET_KEY), $signature)) {
    hm_security_log('webhook_bad_signature');
    http_response_code(401);
    exit;
}

$event = json_decode($payload, true);

// Reply straight away; Paystack only needs to know the call arrived.
http_response_code(200);

if (($event['event'] ?? '') !== 'charge.success') {
    exit;
}

$data = $event['data'] ?? [];
$reference = (string) ($data['reference'] ?? '');

// Custom-order deposits and balances (references start with HC_) have their own
// records; the controller checks the amount and only records the payment once.
if (strpos($reference, 'HC_') === 0) {
    require_once __DIR__ . '/../controllers/CustomRequestController.php';
    $result = (new CustomRequestController())->completeOnlinePayment($reference, $data);
    if (!$result['ok']) {
        error_log('Paystack webhook (custom): ' . $result['message'] . ' Reference ' . $reference);
    }
    exit;
}

// The controller finds the order, checks status, amount and currency, and records
// the payment only once (the customer's browser may have confirmed it already).
$outcome = (new OrderController())->confirmPayment($reference, $data);
if ($outcome['result'] !== 'paid') {
    error_log('Paystack webhook: ' . $outcome['result'] . ' for reference ' . $reference);
}
