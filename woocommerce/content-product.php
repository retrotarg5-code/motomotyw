<?php
/**
 * RetroTarg – Karta produktu w stylu portalu ogłoszeń
 * data-id (nie data-pid) żeby portal JS obsługiwał serduszka identycznie jak ogłoszenia
 */
defined('ABSPATH') || exit;
global $product;
if (empty($product) || !$product->is_visible()) return;

include get_stylesheet_directory() . '/template-parts/product-modal-data.php';

$img_url  = get_the_post_thumbnail_url($pid, 'medium') ?: wc_placeholder_img_src('medium');

$tags     = wp_get_post_terms($pid, 'product_tag', ['fields' => 'slugs']);
$stan_map = ['nowy' => 'Nowy', 'regenerowany' => 'Regenerowany', 'uzywany' => 'Używany'];
$stan_val = '';
$stan_key = '';
foreach ($stan_map as $k => $v) {
    if (in_array($k, (array)$tags)) { $stan_val = $v; $stan_key = $k; break; }
}
?>
<article class="rtads-card rts-prod-card"
         data-id="<?php echo esc_attr($pid); ?>"
         data-modal='<?php echo esc_attr($modal_data); ?>'
         role="button" tabindex="0"
         aria-label="<?php echo esc_attr($name); ?>">

    <div class="rtads-card__img-wrap">
        <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" loading="lazy"/>
        <?php if ($discount): ?>
        <span class="rtads-card__badge rts-badge-sale"><?php echo esc_html($discount); ?></span>
        <?php endif; ?>
        <?php if ($stan_val): ?>
        <span class="rtads-card__badge rts-badge-stan rts-stan--<?php echo esc_attr($stan_key); ?>" style="top:auto;bottom:10px;right:10px;left:auto">
            <?php echo esc_html($stan_val); ?>
        </span>
        <?php endif; ?>
        <?php if (!$in_stock): ?>
        <span class="rtads-card__badge" style="background:#dc2626;top:auto;bottom:10px;left:10px;right:auto">Brak</span>
        <?php endif; ?>
    </div>

    <div class="rtads-card__body">
        <?php if ($marka): ?>
        <div class="rts-card__brand"><?php echo esc_html($marka); ?></div>
        <?php endif; ?>
        <div class="rtads-card__name"><?php echo esc_html($name); ?></div>
        <?php if ($cat_name || $stan_val): ?>
        <div class="rtads-card__chips">
            <?php if ($cat_name): ?><span class="rtads-chip"><?php echo esc_html($cat_name); ?></span><?php endif; ?>
            <?php if ($stan_val): ?><span class="rtads-chip rtads-chip--gold"><?php echo esc_html($stan_val); ?></span><?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="rtads-card__price-row">
            <strong class="rtads-card__price rts-woo-price"><?php echo $price_html; ?></strong>
        </div>
    </div>

    <!-- data-id zamiast data-pid – portal JS obsługuje automatycznie przez delegację -->
    <button type="button"
            class="rtads-fav-btn<?php echo $modal_fav_active ? ' is-active' : ''; ?>"
            data-id="<?php echo esc_attr($pid); ?>"
            aria-label="<?php echo $modal_fav_active ? 'Usuń z ulubionych' : 'Dodaj do ulubionych'; ?>">
        <svg viewBox="0 0 24 24" width="20" height="20"
             fill="<?php echo $modal_fav_active ? '#f97316' : 'none'; ?>"
             stroke="<?php echo $modal_fav_active ? '#f97316' : 'currentColor'; ?>"
             stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
        </svg>
    </button>

</article>
