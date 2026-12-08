<?php

/*
 * Shop details used on pages and in emails. They are edited by the admin in
 * Admin > Settings > Site content > Store details (saved in hm_settings);
 * the starting values are in core/site_content.php. core/core.php loads this
 * so the storefront, admin and emails always show the same values.
 */
require_once __DIR__ . '/site_content.php';

define('HM_SITE_NAME', hm_setting('store_name') !== '' ? hm_setting('store_name') : 'Manuel Furniture Works');
define('HM_SITE_TAGLINE', hm_t('store_tagline'));
define('HM_CONTACT_EMAIL', hm_setting('contact_email'));
define('HM_CONTACT_PHONE', hm_setting('contact_phone'));
define('HM_CONTACT_HOURS', hm_setting('contact_hours'));
define('HM_STUDIO_LOCATION', hm_setting('store_location'));

/* WhatsApp number in international form, digits only; empty hides the WhatsApp buttons. */
define('HM_WHATSAPP_NUMBER', preg_replace('/\D+/', '', (string) hm_setting('whatsapp_number')));

/* Payment methods shown in the footer. */
define('HM_PAYMENT_METHODS', hm_t('payment_methods'));

/* Products with this many or fewer left are shown as low stock. */
define('HM_LOW_STOCK', max(0, (int) hm_setting('low_stock')));

/** A link that opens a WhatsApp chat with the shop, with an optional first message. */
function hm_whatsapp_url($message = '')
{
    return 'https://wa.me/' . HM_WHATSAPP_NUMBER . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

/** True when a WhatsApp number is set (the buttons are hidden otherwise). */
function hm_has_whatsapp()
{
    return strlen(HM_WHATSAPP_NUMBER) >= 8;
}

/** "tel:" form of the shop's phone number. */
function hm_phone_href()
{
    return 'tel:' . preg_replace('/[^\d+]/', '', HM_CONTACT_PHONE);
}

/** The shop's email for display, allowed to break onto a new line only before the @ in narrow columns. */
function hm_email_html()
{
    return str_replace('@', '<wbr>@', e(HM_CONTACT_EMAIL));
}
