<?php
/*
 * Image helpers for the store.
 *
 * Product photos live in images/products/. The main photo is
 * hm_products.product_image; extra gallery photos are listed in
 * hm_product_images (uploaded on the admin product form).
 *
 * Category banners live in images/categories/<category-slug>.jpg.
 * The shop, product page, cart and category pages use these helpers.
 */

/* ---------- Slugs ---------- */

function hm_slug($text)
{
    $slug = strtolower(trim((string) $text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

/* ---------- Product photos ---------- */

/**
 * Returns every photo for a product as a list of
 * ['src' => url, 'label' => text], with the main photo first.
 */
function hm_product_gallery($product)
{
    $dir = __DIR__ . '/../images/products/';
    $photos = [];
    $seen = [];

    $add = function ($file, $label) use (&$photos, &$seen, $dir) {
        // basename() stops a stray value in the database pointing elsewhere.
        $file = basename($file);
        // The main photo can also match the glob, so don't list it twice.
        if ($file === '' || isset($seen[$file]) || !is_file($dir . $file)) {
            return;
        }
        $seen[$file] = true;
        $photos[] = [
            'src' => BASE_URL . 'images/products/' . rawurlencode($file),
            'label' => $label,
        ];
    };

    $title = $product['product_title'] ?? '';
    $add($product['product_image'] ?? '', $title);

    if (!empty($product['product_id'])) {
        require_once __DIR__ . '/../controllers/ProductController.php';
        foreach ((new ProductController())->getProductImages((int) $product['product_id']) as $image) {
            $add($image['image_file'], $title);
        }
    }

    return $photos;
}

/* ---------- Category banners ---------- */

/**
 * Returns the banner URL for a category, or null when there is none.
 * Subcategories fall back to their parent's banner.
 */
function hm_category_banner($categoryName, $parentName = null)
{
    $dir = __DIR__ . '/../images/categories/';

    foreach ([$categoryName, $parentName] as $name) {
        if ($name === null || $name === '') {
            continue;
        }
        foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $ext) {
            $file = hm_slug($name) . '.' . $ext;
            if (is_file($dir . $file)) {
                return BASE_URL . 'images/categories/' . $file;
            }
        }
    }

    return null;
}

/* ---------- Size names ---------- */

/** Adds a space between a number and its unit, e.g. "120cm" becomes "120 cm". */
function hm_size_label($sizeName)
{
    $label = trim((string) $sizeName);
    return preg_replace('/^(\d+(?:\.\d+)?)\s*(ml|g|kg|l)$/i', '$1 $2', $label);
}

/**
 * "250 ml" or "250ml" becomes "250ml", the suffix used in photo file names.
 * Both the grid and the cart need the same key to find a size's photo.
 */
function hm_size_key($sizeName)
{
    return strtolower(preg_replace('/\s+/', '', (string) $sizeName));
}

/* ---------- Media for the product page and cart ---------- */

/**
 * Photos for the product page:
 *  - 'all'     every photo, shown before an option is chosen;
 *  - 'options' for each option (by size_id) that has its own photo: that photo
 *              first, then the product's extra photos.
 * Options without their own photo are left out, so the page keeps the full gallery.
 * $options is the list from ProductController::getProductSizes().
 */
function hm_product_media($product, array $options = [])
{
    $all = hm_product_gallery($product);
    $extras = array_slice($all, 1);
    $byOption = [];

    foreach ($options as $option) {
        $file = basename((string) ($option['option_image'] ?? ''));
        if ($file === '' || !is_file(__DIR__ . '/../images/products/' . $file)) {
            continue;
        }
        $src = BASE_URL . 'images/products/' . rawurlencode($file);
        $label = ($product['product_title'] ?? '') . ' in ' . $option['size_name'];
        $rest = array_values(array_filter($extras, function ($photo) use ($src) { return $photo['src'] !== $src; }));
        $byOption[(int) $option['size_id']] = array_merge([['src' => $src, 'label' => $label]], $rest);
    }

    return ['all' => $all, 'options' => $byOption];
}

/**
 * The photo for a cart, checkout or order line: the chosen option's own photo
 * when it has one, else the product's main photo. $item needs the product id
 * (p_id or product_id) and, for an option, size_id.
 */
function hm_cart_image($item, $sizeName = '')
{
    $dir = __DIR__ . '/../images/products/';
    $productId = (int) ($item['p_id'] ?? $item['product_id'] ?? 0);
    $sizeId = (int) ($item['size_id'] ?? 0);

    if ($productId > 0 && $sizeId > 0) {
        require_once __DIR__ . '/../controllers/ProductController.php';
        $option = (new ProductController())->getProductSize($productId, $sizeId);
        $file = $option ? basename((string) ($option['option_image'] ?? '')) : '';
        if ($file !== '' && is_file($dir . $file)) {
            return BASE_URL . 'images/products/' . rawurlencode($file);
        }
    }

    $main = basename(trim($item['product_image'] ?? ''));
    if ($main !== '' && is_file($dir . $main)) {
        return BASE_URL . 'images/products/' . rawurlencode($main);
    }

    return null;
}

/* ---------- Display helpers ---------- */

/** Price in Ghana cedis, e.g. GH₵4,200.00 */
function hm_money($amount)
{
    return 'GH₵' . number_format((float) $amount, 2);
}

/** Escapes text for HTML. */
function hm_e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}
