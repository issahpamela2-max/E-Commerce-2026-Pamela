<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/google_oauth.php';

/*
 * "Continue with Google" on the sign-in and sign-up pages: sends the visitor to
 * Google to choose their account. Google returns them to actions/google_callback.php.
 */

if (is_logged_in()) {
    redirect(hm_home_for_role());
}

if (!hm_google_configured()) {
    $_SESSION['error'] = 'Signing in with Google is not available yet. Please use your email and password.';
    redirect(BASE_URL . 'views/login.php');
}

redirect(hm_google_auth_url());
