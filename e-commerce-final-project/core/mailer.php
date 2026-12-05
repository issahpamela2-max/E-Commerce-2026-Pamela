<?php

/*
 * Sends email through SMTP with PHPMailer (lib/PHPMailer).
 * Settings are in core/mail_config.php (copy of mail_config_example.php).
 * email_layout.php calls hm_send_mail() to send them.
 */

require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

// Real settings stay out of Git; the example keeps new checkouts from crashing.
$mailConfig = __DIR__ . '/mail_config.php';
if (!is_file($mailConfig)) {
    $mailConfig = __DIR__ . '/mail_config_example.php';
}
require_once $mailConfig;

/** True once a Gmail (SMTP) account and app password are filled in. */
function hm_mail_configured()
{
    return SMTP_USER !== '' && SMTP_PASS !== ''
        && stripos(SMTP_USER, 'your.store.account') === false
        && filter_var(SMTP_USER, FILTER_VALIDATE_EMAIL);
}

/** The shop's own inbox, for contact messages and new custom requests. */
function hm_store_inbox()
{
    if (defined('MAIL_REPLY_TO') && filter_var(MAIL_REPLY_TO, FILTER_VALIDATE_EMAIL) && stripos(MAIL_REPLY_TO, 'your.store.account') === false) {
        return MAIL_REPLY_TO;
    }
    return HM_CONTACT_EMAIL;
}

/** Writes an email to a file instead of sending it (testing, or before SMTP is set up). */
function hm_mail_to_file($file, $toEmail, $toName, $subject, $text)
{
    return file_put_contents(
        $file,
        'Date: ' . date('Y-m-d H:i:s') . "\nTo: $toName <$toEmail>\nSubject: $subject\n\n$text\n\n" . str_repeat('-', 60) . "\n",
        FILE_APPEND
    ) !== false;
}

/**
 * Sends one email with PHPMailer. Returns true when the mail server accepted it.
 * Problems are written to the PHP error log (C:\xampp\php\logs\php_error_log).
 * $debug = true prints the conversation with the mail server (tools/send_test_email.php).
 */
function hm_send_mail($toEmail, $toName, $subject, $html, $text, $debug = false, $replyTo = '')
{
    if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    // Testing: every email goes to this file instead of being sent.
    if (defined('MAIL_DEV_LOG') && MAIL_DEV_LOG !== '') {
        return hm_mail_to_file(MAIL_DEV_LOG, $toEmail, $toName, $subject, $text);
    }

    if (!MAIL_ENABLED) {
        return false;
    }

    // No Gmail account yet: keep the email in error/mail.log so nothing is lost,
    // and carry on rather than break checkout.
    if (!hm_mail_configured()) {
        error_log('Store mail not sent (written to error/mail.log): fill in SMTP_USER and SMTP_PASS in core/mail_config.php.');
        return hm_mail_to_file(__DIR__ . '/../error/mail.log', $toEmail, $toName, $subject, $text);
    }

    $mail = new PHPMailer(true);
    if ($debug) {
        $mail->SMTPDebug = 2;
        $mail->Debugoutput = 'echo';
    }

    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->Port = SMTP_PORT;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        // App passwords often get copied with spaces in them.
        $mail->Password = str_replace(' ', '', SMTP_PASS);
        // Port 465 uses TLS straight away; the others start plain and upgrade.
        $mail->SMTPSecure = SMTP_PORT == 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        // Contact messages reply to the customer; everything else to the shop.
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($replyTo);
        } elseif (defined('MAIL_REPLY_TO') && MAIL_REPLY_TO !== '') {
            $mail->addReplyTo(MAIL_REPLY_TO, MAIL_FROM_NAME);
        }
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $text;

        return $mail->send();
    } catch (MailException $e) {
        error_log('Store mail error: ' . $mail->ErrorInfo);
        return false;
    }
}
