<?php

/**
 * Email settings for the store's emails (order receipts, status updates,
 * custom-order quotes and payments, password resets, contact messages).
 * They are all sent by PHPMailer (core/mailer.php) through this account.
 *
 * Copy this file to mail_config.php (in this same core folder) and fill in the
 * two lines marked FILL IN. mail_config.php is ignored by Git, so the password
 * is never committed.
 *  1. SMTP_USER: the Gmail address the store sends from.
 *  2. SMTP_PASS: a Gmail *app password* (not the normal password). Turn on
 *     2-Step Verification for that Google account, then create one at
 *     https://myaccount.google.com/apppasswords
 * Check it with:  C:\xampp\php\php.exe tools/send_test_email.php you@example.com
 *
 * Until both are filled in, emails are written to error/mail.log instead.
 */

/* Set to a file path to write every email to that file instead of sending it (testing only). */
define('MAIL_DEV_LOG', '');

/* Set to false to stop sending emails altogether (orders still save). */
define('MAIL_ENABLED', true);

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your.store.account@gmail.com');   // FILL IN
define('SMTP_PASS', '');                               // FILL IN (app password)

/* With Gmail the sender must be the same account. */
define('MAIL_FROM', SMTP_USER);
// The sender name follows the store name set in Admin > Site content.
define('MAIL_FROM_NAME', defined('HM_SITE_NAME') ? HM_SITE_NAME : 'Manuel Furniture Works');

/* Customer replies, contact-form messages and new custom requests go here. */
define('MAIL_REPLY_TO', SMTP_USER);
