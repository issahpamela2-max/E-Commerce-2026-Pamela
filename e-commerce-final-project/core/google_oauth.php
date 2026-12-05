<?php

/*
 * "Sign in with Google" (OAuth 2.0 / OpenID Connect, authorisation code flow with PKCE).
 *
 *   1. actions/google_login.php sends the visitor to Google with a random "state"
 *      and a PKCE code challenge, both remembered in the session.
 *   2. Google sends them back to actions/google_callback.php with a code.
 *   3. The code is exchanged server-to-server (over verified HTTPS) for a token,
 *      and Google's userinfo endpoint gives the verified email, name and Google ID.
 *
 * Keys live in core/google_config.php (not in Git); see google_config_example.php.
 */

$googleConfig = __DIR__ . '/google_config.php';
require_once is_file($googleConfig) ? $googleConfig : __DIR__ . '/google_config_example.php';

const GOOGLE_AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
const GOOGLE_TOKEN_URL = 'https://oauth2.googleapis.com/token';
const GOOGLE_USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

/** True when the Client ID and secret are filled in (the Google button only shows then). */
function hm_google_configured()
{
    return defined('GOOGLE_CLIENT_ID') && GOOGLE_CLIENT_ID !== '' && defined('GOOGLE_CLIENT_SECRET') && GOOGLE_CLIENT_SECRET !== '';
}

function hm_google_redirect_uri()
{
    return absolute_url(BASE_URL . 'actions/google_callback.php');
}

/** Google's sign-in address for a new attempt; state and verifier are kept in the session. */
function hm_google_auth_url()
{
    $state = bin2hex(random_bytes(16));
    $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    $_SESSION['google_oauth'] = ['state' => $state, 'verifier' => $verifier, 'at' => time()];

    return GOOGLE_AUTH_URL . '?' . http_build_query([
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => hm_google_redirect_uri(),
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ]);
}

/**
 * Finishes the sign-in Google sent back. Returns the Google profile
 * ['sub', 'email', 'name'] (email verified by Google), or an error message.
 */
function hm_google_finish($state, $code)
{
    $saved = $_SESSION['google_oauth'] ?? null;
    unset($_SESSION['google_oauth']);

    // The state must be the one we made, and recent: stops forged or replayed replies.
    if (!$saved || !is_string($state) || !hash_equals($saved['state'], $state) || time() - $saved['at'] > 600) {
        return 'The Google sign-in expired or did not start here. Please try again.';
    }
    if (!is_string($code) || $code === '' || strlen($code) > 512) {
        return 'Google did not complete the sign-in. Please try again.';
    }

    $token = hm_google_request(GOOGLE_TOKEN_URL, [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => hm_google_redirect_uri(),
        'grant_type' => 'authorization_code',
        'code_verifier' => $saved['verifier'],
    ]);
    if (empty($token['access_token'])) {
        return 'We could not confirm your Google account. Please try again.';
    }

    $profile = hm_google_request(GOOGLE_USERINFO_URL, null, $token['access_token']);
    $email = strtolower(trim((string) ($profile['email'] ?? '')));
    if (empty($profile['sub']) || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Google did not share an email address for this account.';
    }
    if (empty($profile['email_verified']) || $profile['email_verified'] === 'false') {
        return 'This Google account\'s email address is not verified yet. Verify it with Google, or sign up with your email.';
    }

    return [
        'sub' => substr((string) $profile['sub'], 0, 64),
        'email' => $email,
        'name' => trim((string) ($profile['name'] ?? '')),
    ];
}

/** One HTTPS call to Google (certificate always verified). Returns the decoded JSON or []. */
function hm_google_request($url, ?array $form = null, $bearer = null)
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($bearer !== null) {
        $headers[] = 'Authorization: Bearer ' . $bearer;
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    if ($form !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
    }
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($body === false) {
        error_log('Google sign-in: ' . curl_error($ch));
    }
    curl_close($ch);

    $data = is_string($body) ? json_decode($body, true) : null;
    if ($status !== 200 || !is_array($data)) {
        error_log('Google sign-in: HTTP ' . $status . ' from ' . parse_url($url, PHP_URL_HOST));
        return [];
    }
    return $data;
}
