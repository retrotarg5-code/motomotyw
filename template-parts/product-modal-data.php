<?php
/**
 * Helper: buduje tablicę danych modala dla produktu WooCommerce
 * Użycie: include z $product ustawionym
 * Zwraca: $modal_data (string JSON) + $modal_fav_active (bool)
 */
if (!defined('ABSPATH')) exit;

$pid        = $product->get_id();
$name       = $product->get_name();
$price_html = $product->get_price_html();
$regular    = (float) $product->get_regular_price();
$sale       = (float) $product->get_sale_price();
$on_sale    = $product->is_on_sale() && $sale;
$in_stock   = $product->is_in_stock();
$sku        = $product->get_sku();
$permalink  = get_permalink($pid);
$discount   = ($on_sale && $regular > 0) ? '-' . round((1 - $sale / $regular) * 100) . '%' : '';

// Zdjęcia
$main_id  = $product->get_image_id();
$gal_ids  = $product->get_gallery_image_ids();
$all_imgs = $main_id ? [$main_id] : [];
foreach ($gal_ids as $g) $all_imgs[] = $g;

$imgs_data = [];
foreach ($all_imgs as $iid) {
    $imgs_data[] = [
        'thumb' => wp_get_attachment_image_url($iid, 'thumbnail') ?: get_the_post_thumbnail_url($pid, 'thumbnail'),
        'large' => wp_get_attachment_image_url($iid, 'woocommerce_single') ?: wp_get_attachment_image_url($iid, 'large') ?: get_the_post_thumbnail_url($pid, 'large'),
    ];
}
if (empty($imgs_data)) {
    $fallback = get_the_post_thumbnail_url($pid, 'medium');
    if ($fallback) $imgs_data[] = ['thumb' => $fallback, 'large' => $fallback];
}

// Marka (atrybut pa_marka jeśli istnieje)
$marka = $product->get_attribute('marka') ?: '';

// Kategoria główna + URL
$cats     = get_the_terms($pid, 'product_cat');
$cat_name = '';
$cat_url  = '';
if ($cats && !is_wp_error($cats)) {
    foreach ($cats as $c) {
        if ($c->parent == 0 && $c->slug !== 'uncategorized') {
            $cat_name = $c->name;
            $cat_url  = get_term_link($c);
            break;
        }
    }
    if (!$cat_name) foreach ($cats as $c) {
        if ($c->slug !== 'uncategorized') {
            $cat_name = $c->name;
            $cat_url  = get_term_link($c);
            break;
        }
    }
}

// Atrybuty widoczne
$attrs = [];
foreach ($product->get_attributes() as $attr) {
    if (!$attr->get_visible()) continue;
    $label = wc_attribute_label($attr->get_name(), $product);
    $vals  = wc_get_product_terms($pid, $attr->get_name(), ['fields' => 'names']);
    if (!$vals) $vals = $attr->get_options() ?: [];
    if ($vals) $attrs[$label] = implode(', ', $vals);
}

// Kompatybilność
$compat_raw = $product->get_attribute('kompatybilnosc');
$compat     = $compat_raw ? array_map('trim', explode(',', $compat_raw)) : [];

// Opis – pełny HTML (identyczny jak single-product the_content)
$desc = $product->get_description();
if (!$desc) $desc = $product->get_short_description();

// X osób przegląda (30% szans, 2-5 osób)
$watching = (rand(1, 10) <= 3) ? rand(2, 5) : 0;

// Czy ulubione (zalogowany użytkownik)
$user_id        = get_current_user_id();
$modal_fav_active = false;
if ($user_id) {
    if (class_exists('RTADS_DB')) {
        $modal_fav_active = RTADS_DB::is_favorite($pid, $user_id);
    } else {
        $favs = get_user_meta($user_id, '_rts_product_favs', true) ?: [];
        $modal_fav_active = in_array($pid, (array)$favs);
    }
}

$modal_data = wp_json_encode([
    'pid'        => $pid,
    'name'       => $name,
    'price_html' => $price_html,
    'sku'        => $sku,
    'cat'        => $cat_name,
    'cat_url'    => is_string($cat_url) ? $cat_url : '',
    'in_stock'   => $in_stock,
    'on_sale'    => $on_sale,
    'discount'   => $discount,
    'marka'      => $marka,
    'imgs'       => $imgs_data,
    'attrs'      => $attrs,
    'compat'     => $compat,
    'desc'       => $desc,
    'add_url'    => $product->add_to_cart_url(),
    'add_text'   => $product->add_to_cart_text(),
    'permalink'  => $permalink,
    'watching'   => $watching,
    'is_fav'     => $modal_fav_active,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
