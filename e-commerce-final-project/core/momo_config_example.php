<?php

/**
 * "Pay with MoMo directly" settings.
 *
 * Copy this file to momo_config.php and put in the shop's MoMo number.
 * momo_config.php is ignored by Git, so the number is not committed.
 *
 * How it works: the customer sends the order total to this number from their
 * own phone (their PIN never touches the website), types in the transaction
 * ID from their MoMo SMS, and the admin confirms the money arrived in
 * Admin > Orders. Only then is the order marked paid.
 *
 * Turn it off (MOMO_ENABLED false) once live Paystack payments are set up.
 */

define('MOMO_ENABLED', false);

// The number customers send money to, and the name MoMo shows them when they do.
define('MOMO_NUMBER', '');
define('MOMO_ACCOUNT_NAME', '');

// The network the number is on: 'MTN', 'Telecel' or 'AirtelTigo'.
define('MOMO_NETWORK', 'MTN');

// Unpaid MoMo orders hold their stock this long, then close.
define('MOMO_HOLD_HOURS', 48);
