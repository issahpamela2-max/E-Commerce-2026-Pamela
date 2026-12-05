<?php

/*
 * Security headers sent with every page, and a log of security events.
 * Loaded by core/core.php before anything is printed.
 *
 *   Content-Security-Policy   scripts only from this site, or inline scripts carrying
 *                             this request's nonce (hm_csp_nonce()); fonts from Google
 *                             Fonts; forms only post here or to Paystack; no framing.
 *   X-Frame-Options           no framing (older browsers), stops click-jacking
 *   X-Content-Type-Options    files are never guessed as another type
 *   Referrer-Policy           other sites only see our domain, never a full address
 *   Permissions-Policy        camera, microphone, location and payment APIs switched off
 *   Strict-Transport-Security on HTTPS, browsers keep using HTTPS for a year
 */

/** A random value for this request; inline <script> tags carry it so the policy allows them. */
function hm_csp_nonce()
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
    }
    return $nonce;
}

/** nonce="..." attribute for inline scripts. */
function hm_nonce_attr()
{
    return 'nonce="' . hm_csp_nonce() . '"';
}

function hm_send_security_headers()
{
    if (headers_sent() || PHP_SAPI === 'cli') {
        return;
    }

    $policy = [
        "default-src 'self'",
        "script-src 'self' 'nonce-" . hm_csp_nonce() . "'",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com",
        "img-src 'self' data:",
        "connect-src 'self'",
        // The Google Map of the workshop on the Contact and About pages.
        "frame-src https://www.google.com https://maps.google.com",
        "form-action 'self' https://checkout.paystack.com https://*.paystack.com https://*.paystack.co",
        "frame-ancestors 'none'",
        "base-uri 'self'",
        "object-src 'none'",
    ];

    header('Content-Security-Policy: ' . implode('; ', $policy));
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
    if (HM_IS_HTTPS) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    header_remove('X-Powered-By');
}

/**
 * Records a security event (failed sign-in lockouts, refused form tokens,
 * blocked admin access, bad webhook signatures, payment mismatches) in
 * error/security.log, which is closed to the web. No passwords are ever logged.
 */
function hm_security_log($event, array $details = [])
{
    $line = sprintf(
        "[%s] %s ip=%s user=%s %s\n",
        date('Y-m-d H:i:s'),
        preg_replace('/[^a-z0-9_.-]/i', '', (string) $event),
        $_SERVER['REMOTE_ADDR'] ?? 'cli',
        isset($_SESSION['customer_id']) ? (int) $_SESSION['customer_id'] : '-',
        str_replace(["\r", "\n"], ' ', json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))
    );
    @file_put_contents(__DIR__ . '/../error/security.log', $line, FILE_APPEND | LOCK_EX);
}
