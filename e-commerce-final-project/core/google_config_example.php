<?php

/*
 * "Sign in with Google". Copy this file to core/google_config.php (ignored by Git)
 * and fill in the two values below. Until both are filled in, the Google button
 * is simply not shown and customers sign in with their email and password.
 *
 * Getting the values (free, about 10 minutes):
 *  1. Go to https://console.cloud.google.com/ and create a project (e.g. "Manuel Furniture Works website").
 *  2. APIs & Services > OAuth consent screen: choose "External", enter the store
 *     name, support email and logo, and add the scopes "email", "profile" and "openid".
 *  3. APIs & Services > Credentials > Create credentials > OAuth client ID:
 *     type "Web application". Under "Authorised redirect URIs" add the store's
 *     address followed by actions/google_callback.php, for example
 *        http://localhost/E-Commerce-2026-Pamela/e-commerce-final-project/actions/google_callback.php
 *        https://<your-domain>/<folder>/actions/google_callback.php
 *  4. Copy the Client ID and Client secret here.
 */
define('GOOGLE_CLIENT_ID', '');
define('GOOGLE_CLIENT_SECRET', '');
