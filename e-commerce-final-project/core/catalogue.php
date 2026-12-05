<?php

/*
 * Catalogue settings and display helpers for the furniture store:
 * product origin, availability, option types (size, colour, material,
 * finish) and dimensions. Loaded by core/core.php.
 */

/* Where a product comes from. Home décor is sourced and must never be shown as made by us.
   The labels are set in Admin > Site content > Store details. */
define('HM_ORIGINS', [
    'manufactured' => hm_t('made_label'),
    'sourced' => hm_t('sourced_label'),
]);

const HM_AVAILABILITY = [
    'in_stock' => 'In stock',
    'made_to_order' => 'Made to order',
    'in_store_only' => 'Showroom only',
];

/* Option types, with the label shown on the product page ("Choose a colour"). */
const HM_OPTION_TYPES = [
    'size' => 'Size',
    'colour' => 'Colour',
    'material' => 'Material',
    'finish' => 'Finish',
];

/* Extra gallery photos allowed per product, besides the main photo. */
const HM_MAX_GALLERY_PHOTOS = 8;

function hm_origin_label($origin)
{
    return HM_ORIGINS[$origin] ?? HM_ORIGINS['manufactured'];
}

function hm_availability_label($availability)
{
    return HM_AVAILABILITY[$availability] ?? HM_AVAILABILITY['in_stock'];
}

function hm_option_type_label($type)
{
    return HM_OPTION_TYPES[$type] ?? 'Option';
}

/**
 * How a chosen option is shown in the cart, checkout, orders and emails,
 * e.g. "Colour: Walnut". $item needs size_name and, when known, option_type.
 */
function hm_option_label(array $item)
{
    $name = trim((string) ($item['size_name'] ?? ''));
    if ($name === '') {
        return '';
    }

    return hm_option_type_label($item['option_type'] ?? 'size') . ': ' . $name;
}

/** "W 220 × D 90 × H 85 cm", using only the measurements that are filled in. */
function hm_dimensions(array $product)
{
    $parts = [];
    foreach (['width_cm' => 'W', 'depth_cm' => 'D', 'height_cm' => 'H'] as $key => $letter) {
        if (isset($product[$key]) && $product[$key] !== null && (float) $product[$key] > 0) {
            $value = (float) $product[$key];
            $parts[] = $letter . ' ' . (fmod($value, 1.0) === 0.0 ? number_format($value, 0) : number_format($value, 1));
        }
    }

    return $parts ? implode(' × ', $parts) . ' cm' : '';
}

/** True when the category (or its parent) is the Home Décor division. */
function hm_is_decor_category($categoryName, $parentName = null)
{
    foreach ([$categoryName, $parentName] as $name) {
        if ($name !== null && stripos((string) $name, 'décor') !== false) {
            return true;
        }
    }

    return false;
}

/**
 * Star rating, filled to the nearest tenth (e.g. 4.3 of 5), read out by
 * screen readers as "Rated 4.3 out of 5". Styles: css/storefront.css (.hm-stars).
 */
function hm_stars($rating, $class = '')
{
    $rating = max(0, min(5, (float) $rating));
    $shown = rtrim(rtrim(number_format($rating, 1, '.', ''), '0'), '.');
    return '<span class="hm-stars ' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" role="img" aria-label="Rated '
        . $shown . ' out of 5"><span class="hm-stars-on" style="width:' . round($rating / 5 * 100, 1) . '%"></span></span>';
}

/** "4.6 (12 reviews)" style summary for product cards; empty when there are no reviews. */
function hm_rating_line(?array $summary = null)
{
    if (!$summary || empty($summary['count'])) {
        return '';
    }
    $count = (int) $summary['count'];
    return '<p class="hm-rating-line">' . hm_stars($summary['avg']) . '<span>'
        . number_format((float) $summary['avg'], 1) . ' <small>(' . $count . ' review' . ($count === 1 ? '' : 's') . ')</small></span></p>';
}
