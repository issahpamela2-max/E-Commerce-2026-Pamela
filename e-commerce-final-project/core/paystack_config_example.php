<?php

/**
 * Paystack configuration.
 *
 * Copy this file to paystack_config.php and replace the placeholder values
 * with your own Paystack test keys.
 *
 * Dashboard: https://dashboard.paystack.com/#/settings/developers
 *
 * paystack_config.php is ignored by Git so keys are not committed.
 */

define('PAYSTACK_MODE', 'test');

define('PAYSTACK_PUBLIC_KEY', 'pk_test_your_public_key');
define('PAYSTACK_SECRET_KEY', '');

define('PAYSTACK_CURRENCY', 'GHS');

/* Delivery fees are set per area in Admin > Sales > Delivery areas. */
