<?php

/*
 * "Pay with MoMo directly": the customer sends the order total to the shop's
 * own MoMo number and the admin confirms it arrived. Settings are in
 * core/momo_config.php (see momo_config_example.php). Paystack is unchanged.
 */

/** True when MoMo payments are switched on and a real number is set. */
function momo_is_enabled()
{
    return defined('MOMO_ENABLED') && MOMO_ENABLED
        && defined('MOMO_NUMBER') && hm_normalise_phone(MOMO_NUMBER) !== false
        && defined('MOMO_ACCOUNT_NAME') && trim(MOMO_ACCOUNT_NAME) !== '';
}

/** The shop's number written the way people read it: 024 123 4567. */
function momo_number_display()
{
    $n = (string) hm_normalise_phone(MOMO_NUMBER);
    return substr($n, 0, 3) . ' ' . substr($n, 3, 3) . ' ' . substr($n, 6);
}

/** Hours an unpaid MoMo order keeps its stock before it closes. */
function momo_hold_hours()
{
    return defined('MOMO_HOLD_HOURS') ? max(1, (int) MOMO_HOLD_HOURS) : 48;
}

/** Saved as the order's payment reference, so it never clashes with a Paystack one. */
function momo_reference($orderId)
{
    return 'MOMO-' . (int) $orderId;
}

/**
 * The transaction ID from the customer's MoMo SMS, tidied, or '' if it
 * doesn't look like one (6 to 30 letters and digits; dots and dashes are allowed).
 */
function momo_clean_txn_id($value)
{
    $value = strtoupper(preg_replace('/\s+/', '', (string) $value));
    return preg_match('/^[A-Z0-9][A-Z0-9.\-]{5,29}$/', $value) ? $value : '';
}

/**
 * How to send money on each network, shop's network first.
 * Each entry: [network, short code, steps].
 */
function momo_networks()
{
    $networks = [
        'MTN' => ['MTN MoMo', '*170#', 'Dial *170#, choose Transfer Money, then MoMo User.'],
        'Telecel' => ['Telecel Cash', '*110#', 'Dial *110#, choose Send Money, then the network of the number below.'],
        'AirtelTigo' => ['AirtelTigo Money', '*110#', 'Dial *110#, choose Send Money, then the network of the number below.'],
    ];
    $own = defined('MOMO_NETWORK') && isset($networks[MOMO_NETWORK]) ? MOMO_NETWORK : 'MTN';
    return [$own => $networks[$own]] + $networks;
}

/** True for orders paid (or to be paid) by MoMo directly. */
function momo_is_order($order)
{
    return is_array($order) && ($order['payment_method'] ?? 'paystack') === 'momo';
}
