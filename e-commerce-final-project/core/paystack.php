<?php

/**
 * Minimal Paystack API client for the store checkout flow.
 *
 * Uses the server-side secret key only. Card details are collected by
 * Paystack's hosted checkout page and are never stored by the store.
 * The checkout and payment callback actions in actions/ call these helpers.
 */

define('PAYSTACK_API_BASE', 'https://api.paystack.co');


/* ---------- Key check ---------- */

/**
 * Check whether usable Paystack keys have been configured.
 * Called before every API request so checkout gets a clear message instead
 * of a cryptic cURL failure on a fresh checkout of the project.
 */
function paystack_is_configured()
{
    if (!defined('PAYSTACK_SECRET_KEY') || PAYSTACK_SECRET_KEY === '') {
        return false;
    }

    // The example config ships this placeholder; it isn't a real key.
    if (strpos(PAYSTACK_SECRET_KEY, 'your_secret_key') !== false) {
        return false;
    }

    if (
        strpos(PAYSTACK_SECRET_KEY, 'sk_test_') !== 0 &&
        strpos(PAYSTACK_SECRET_KEY, 'sk_live_') !== 0
    ) {
        return false;
    }

    // In test mode a live key would charge people's real cards.
    if (
        defined('PAYSTACK_MODE') &&
        PAYSTACK_MODE === 'test' &&
        strpos(PAYSTACK_SECRET_KEY, 'sk_test_') !== 0
    ) {
        return false;
    }

    return true;
}


/* ---------- API calls ---------- */

/**
 * Send a request to the Paystack API.
 *
 * @return array Decoded response, or an array with status=false on failure.
 */
function paystack_request($method, $path, $payload = null)
{
    if (!paystack_is_configured()) {
        return [
            'status' => false,
            'message' => 'Paystack test keys are not configured. Add them to core/paystack_config.php.'
        ];
    }

    $ch = curl_init(PAYSTACK_API_BASE . $path);

    $headers = [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json',
        'Accept: application/json'
    ];

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        // Don't hold a checkout open forever if Paystack is slow or down.
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30
    ]);

    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? []));
    }

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($response === false) {
        error_log('Paystack cURL error: ' . $curlError);

        return [
            'status' => false,
            'message' => 'Could not reach Paystack. Please try again.'
        ];
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        error_log('Paystack returned an invalid response: ' . $response);

        return [
            'status' => false,
            'message' => 'Invalid response from Paystack.'
        ];
    }

    // Still return the decoded body: Paystack puts the useful message in it.
    if ($httpCode >= 400) {
        error_log(
            'Paystack HTTP ' . $httpCode . ': '
            . ($data['message'] ?? 'Unknown error')
        );
    }

    return $data;
}


/* ---------- Small helpers for checkout ---------- */

/**
 * Initialise a Paystack transaction.
 *
 * @param string $email       Customer email address.
 * @param int    $amount      Amount in the smallest currency unit (pesewas).
 * @param string $reference   Unique transaction reference.
 * @param string $callbackUrl URL Paystack redirects to after payment.
 * @param array  $metadata    Optional metadata.
 * @param array  $channels    Optional: only offer these methods, e.g. ['card', 'mobile_money'].
 */
function paystack_initialize(
    $email,
    $amount,
    $reference,
    $callbackUrl,
    $metadata = [],
    $channels = null
) {
    $payload = [
        'email' => $email,
        'amount' => $amount,
        'currency' => PAYSTACK_CURRENCY,
        'reference' => $reference,
        'callback_url' => $callbackUrl,
        'metadata' => $metadata
    ];

    if ($channels) {
        $payload['channels'] = array_values($channels);
    }

    return paystack_request('POST', '/transaction/initialize', $payload);
}


/**
 * Verify a Paystack transaction by reference.
 */
function paystack_verify($reference)
{
    return paystack_request(
        'GET',
        '/transaction/verify/' . rawurlencode($reference)
    );
}


/**
 * Convert a Ghana cedi amount to pesewas for Paystack.
 * round() first so amounts like 9.99 don't end up as 998.
 */
function paystack_amount($amount)
{
    return (int) round((float) $amount * 100);
}


/**
 * Build a unique payment reference for an order.
 * Order ID plus time plus random bytes, so a retry never reuses one.
 */
function paystack_reference($orderId)
{
    return 'HM_' . (int) $orderId . '_' . time() . '_'
        . bin2hex(random_bytes(4));
}
