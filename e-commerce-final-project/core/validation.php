<?php

/*
 * Checks shared by sign up, account settings, checkout and the custom request form.
 * Each function returns an error message, or '' when the value is fine.
 * The actions in actions/ load this file directly before saving anything.
 */

/* Common misspellings of big email providers, caught before an account is made
   with an address that can never receive the order emails. */
const HM_EMAIL_TYPOS = [
    'gmial.com' => 'gmail.com', 'gamil.com' => 'gmail.com', 'gmai.com' => 'gmail.com', 'gmail.co' => 'gmail.com',
    'gmail.con' => 'gmail.com', 'gnail.com' => 'gmail.com', 'yahoo.con' => 'yahoo.com', 'yaho.com' => 'yahoo.com',
    'hotmial.com' => 'hotmail.com', 'outlook.con' => 'outlook.com', 'icloud.con' => 'icloud.com',
];

/* Ghana's 16 regions, chosen on the sign-up and account forms. */
const HM_GHANA_REGIONS = [
    'Ahafo', 'Ashanti', 'Bono', 'Bono East', 'Central', 'Eastern', 'Greater Accra', 'North East',
    'Northern', 'Oti', 'Savannah', 'Upper East', 'Upper West', 'Volta', 'Western', 'Western North',
];

/* ---------- Name and email ---------- */

function hm_check_name($name)
{
    $name = trim((string) $name);

    if ($name === '') {
        return 'Enter your full name.';
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        return 'Your name must be between 2 and 100 characters.';
    }
    // \p{L} covers accented letters, unlike a plain [a-zA-Z] check.
    if (!preg_match("/^[\\p{L}][\\p{L} .'\\-]*$/u", $name)) {
        return 'Use letters, spaces, hyphens and apostrophes only.';
    }
    return '';
}

function hm_check_email($email)
{
    $email = trim((string) $email);

    if ($email === '') {
        return 'Enter your email address.';
    }
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Enter a valid email address.';
    }

    // Any real address is welcome (personal, work or school); only obvious typos are stopped.
    $domain = strtolower(substr(strrchr($email, '@'), 1));
    if (strpos($domain, '.') === false) {
        return 'Enter a valid email address.';
    }
    if (isset(HM_EMAIL_TYPOS[$domain])) {
        return 'Did you mean ' . substr($email, 0, strrpos($email, '@') + 1) . HM_EMAIL_TYPOS[$domain] . '? Please check your email address.';
    }
    return '';
}

/* ---------- Region and town ---------- */

function hm_check_region($region)
{
    return in_array((string) $region, HM_GHANA_REGIONS, true) ? '' : 'Choose your region.';
}

/** Town or area is optional; when given it must be a short place name. */
function hm_check_town($town)
{
    $town = trim((string) $town);
    if ($town === '') {
        return '';
    }
    if (mb_strlen($town) > 80) {
        return 'Use 80 characters or fewer for your town or area.';
    }
    return preg_match("/^[\p{L}\p{N}][\p{L}\p{N} ,.'\-\/]*$/u", $town) ? '' : 'Use letters, numbers, spaces and commas only.';
}

/* ---------- Passwords ---------- */

/** Password rules, also listed on the sign up and change password forms. */
function hm_check_password($password)
{
    $password = (string) $password;

    if (strlen($password) < 8
        || !preg_match('/[a-z]/', $password)
        || !preg_match('/[A-Z]/', $password)
        || !preg_match('/[0-9]/', $password)
        || !preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Use at least 8 characters with an uppercase letter, a lowercase letter, a number and a symbol.';
    }
    // bcrypt only uses the first 72 characters, so longer ones would mislead.
    if (strlen($password) > 72) {
        return 'Use 72 characters or fewer.';
    }
    return '';
}

/* ---------- Ghana phone numbers ---------- */

/**
 * Ghana phone numbers: 10 digits starting with 0 (for example 024 123 4567),
 * or +233 followed by 9 digits. Returns the number as 0XXXXXXXXX, or false.
 *
 * Everything is stored in that one format so accounts, orders and reminders
 * all hold the same number.
 */
function hm_normalise_phone($phone)
{
    $digits = preg_replace('/[\s\-().]/', '', (string) $phone);

    // After 233, Ghana mobile numbers start with a digit from 2 to 5.
    if (preg_match('/^\+?233([2-5]\d{8})$/', $digits, $m)) {
        return '0' . $m[1];
    }
    if (preg_match('/^0[2-5]\d{8}$/', $digits)) {
        return $digits;
    }
    return false;
}

function hm_check_phone($phone)
{
    if (trim((string) $phone) === '') {
        return 'Enter your phone number.';
    }
    if (hm_normalise_phone($phone) === false) {
        return 'Enter a Ghana number: 10 digits starting with 0 (for example 024 123 4567), or +233 and 9 digits.';
    }
    return '';
}
