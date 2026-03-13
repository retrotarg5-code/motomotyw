<?php
/**
 * RetroTarg – Sklep w stylu portalu ogłoszeń
 * Nadpisuje: woocommerce/archive-product.php
 */
defined('ABSPATH') || exit;
get_header();

// Kategoria części = wartości atrybutu pa_czesci_motocyklowe (silnik, układ wydechowy itp.)
$attr_slug  = 'pa_czesci_motocyklowe';
$attr_terms = taxonomy_exists($attr_slug)
    ? get_terms(['taxonomy' => $attr_slug, 'hide_empty' => true, 'orderby' => 'name', 'order' => 'ASC'])
    : [];

// Marka = kategorie WooCommerce (Jawa 350, MZ ETS itp.)
$uncategorized_id = get_term_by('slug', 'uncategorized', 'product_cat');
$exclude_id       = $uncategorized_id ? [$uncategorized_id->term_id] : [];
$woo_cats = get_terms([
    'taxonomy'   => 'product_cat',
    'hide_empty' => true,
    'orderby'    => 'name',
    'order'      => 'ASC',
    'exclude'    => $exclude_id,
]);

$current_cat  = is_product_category() ? get_queried_object() : null;
$active_cat   = $current_cat ? $current_cat->term_id : absint($_GET['kategoria'] ?? 0);
$active_attr  = sanitize_text_field($_GET['filter_attr'] ?? '');
$min_price    = absint($_GET['min_price'] ?? 0);
$max_price    = absint($_GET['max_price'] ?? 0);
$active_sort  = sanitize_text_field($_GET['orderby'] ?? 'date');
?>

<div class="rtads-wrap rtads-listing-wrap rt-sklep-archive-wrap">

    <!-- ══ FILTR (identyczne klasy rtads-filter jak portal) ══ -->
    <aside class="rtads-filter" id="rt-shop-filter">
        <div class="rtads-filter__head">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18"><line x1="4" y1="6" x2="20" y2="6"/><line x1="8" y1="12" x2="20" y2="12"/><line x1="12" y1="18" x2="20" y2="18"/></svg>
            Filtruj części
        </div>
        <div class="rtads-filter__body">

            <!-- Szukaj -->
            <div class="rtads-filter__group">
                <input type="text" id="rts-szukaj" class="rtads-input"
                       placeholder="Szukaj części..."
                       value="<?php echo esc_attr( get_search_query() ); ?>"/>
            </div>

            <!-- Kategoria = wartości atrybutu pa_czesci_motocyklowe -->
            <?php if (!empty($attr_terms) && !is_wp_error($attr_terms)): ?>
            <div class="rtads-filter__group">
                <label>Kategoria</label>
                <select id="rts-tag" class="rtads-select">
                    <option value="">Wszystkie kategorie</option>
                    <?php foreach ($attr_terms as $term): ?>
                    <option value="<?php echo esc_attr($term->slug); ?>"
                        <?php selected($active_attr, $term->slug); ?>>
                        <?php echo esc_html($term->name); ?> (<?php echo absint($term->count); ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <!-- Marka = kategorie WooCommerce (Jawa 350, MZ ETS itp.) -->
            <?php if (!empty($woo_cats) && !is_wp_error($woo_cats)): ?>
            <div class="rtads-filter__group">
                <label>Marka</label>
                <select id="rts-kategoria" class="rtads-select">
                    <option value="0">Wszystkie marki</option>
                    <?php foreach ($woo_cats as $cat): ?>
                    <option value="<?php echo esc_attr($cat->term_id); ?>"
                        <?php selected($active_cat, $cat->term_id); ?>>
                        <?php echo esc_html($cat->name); ?> (<?php echo absint($cat->count); ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <!-- Cena -->
            <div class="rtads-filter__group">
                <label>Cena (zł)</label>
                <div class="rtads-filter__range">
                    <input type="number" id="rts-cena-od" class="rtads-input"
                           placeholder="Od" min="0" step="10"
                           value="<?php echo $min_price ?: ''; ?>"/>
                    <span>&ndash;</span>
                    <input type="number" id="rts-cena-do" class="rtads-input"
                           placeholder="Do" min="0" step="10"
                           value="<?php echo $max_price ?: ''; ?>"/>
                </div>
            </div>

            <!-- Dodatkowe -->
            <div class="rtads-filter__group">
                <label>Dodatkowe</label>
                <div class="rtads-checkboxes">
                    <label class="rtads-checkbox">
                        <input type="checkbox" id="rts-instock"
                            <?php checked( ! empty( $_GET['instock'] ) ); ?>>
                        <span>Tylko dostępne</span>
                    </label>
                    <label class="rtads-checkbox">
                        <input type="checkbox" id="rts-onsale"
                            <?php checked( ! empty( $_GET['onsale'] ) ); ?>>
                        <span>Promocja</span>
                    </label>
                </div>
            </div>

            <button class="rtads-btn rtads-btn--primary" id="rts-szukaj-btn" style="width:100%;margin-top:4px">Szukaj</button>
            <button class="rtads-btn rtads-btn--ghost" id="rts-reset-btn" style="width:100%;margin-top:6px">Wyczyść filtry</button>

        </div>
    </aside>

    <!-- ══ WYNIKI ══ -->
    <main class="rtads-results">
        <div class="rtads-results__bar">
            <span class="rtads-results__count" id="rts-count"><?php echo $wp_query->found_posts; ?> części</span>
            <div class="rtads-results__bar-right">
                <select id="rts-sortuj" class="rtads-select rtads-select--sm">
                    <option value="date"       <?php selected( $active_sort, 'date' ); ?>>Najnowsze</option>
                    <option value="price"      <?php selected( $active_sort, 'price' ); ?>>Cena: najniższa</option>
                    <option value="price-desc" <?php selected( $active_sort, 'price-desc' ); ?>>Cena: najwyższa</option>
                    <option value="popularity" <?php selected( $active_sort, 'popularity' ); ?>>Najpopularniejsze</option>
                </select>
            </div>
        </div>

        <div class="rtads-grid rts-archive-grid" id="rts-grid">
            <?php if ( woocommerce_product_loop() ) :
                while ( have_posts() ) : the_post();
                    wc_get_template_part( 'content', 'product' );
                endwhile;
            else : ?>
            <div class="rtads-empty"><span>🔧</span><p>Brak części spełniających kryteria.</p></div>
            <?php endif; ?>
        </div>

        <div class="rtads-pagination rts-wc-pager" id="rts-pagination">
            <?php woocommerce_pagination(); ?>
        </div>
    </main>

</div>

<!-- MODAL -->
<div class="rtads-modal-bg rts-modal-bg" id="rts-modal-bg" style="display:none" aria-hidden="true">
    <div class="rtads-modal rts-modal" id="rts-modal" role="dialog" aria-modal="true">
        <button class="rtads-modal-close" id="rts-modal-close" aria-label="Zamknij">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="20" height="20"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <div id="rts-modal-inner"></div>
    </div>
</div>

<?php get_footer(); ?>
