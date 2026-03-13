<?php
/**
 * RetroTarg – Pojedynczy produkt
 * Nadpisuje: woocommerce/single-product.php
 * Układ: galeria lewo + info prawo, zakładki, powiązane
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
    the_post();
    global $product;
?>

<!-- BREADCRUMBS -->
<div class="rt-breadcrumb">
    <div class="rt-breadcrumb__inner">
        <?php woocommerce_breadcrumb(); ?>
    </div>
</div>

<!-- SINGLE PRODUCT LAYOUT -->
<div class="rt-single-wrap">
<div class="rt-single-layout">

    <!-- ── GALERIA ──────────────────────────────────────── -->
    <div class="rt-single-gallery" id="rt-product-gallery">
        <?php
        // Główne zdjęcie
        $post_thumbnail_id = $product->get_image_id();
        $attachment_ids    = $product->get_gallery_image_ids();
        $all_images        = array_merge(
            $post_thumbnail_id ? array( $post_thumbnail_id ) : array(),
            $attachment_ids
        );

        if ( ! empty( $all_images ) ) :
            $main_id = $all_images[0];
        ?>
        <div class="rt-gal-main" id="rt-gal-main">
            <a href="<?php echo esc_url( wp_get_attachment_url( $main_id ) ); ?>"
               class="rt-gal-main__link" data-lightbox="product">
                <?php echo wp_get_attachment_image( $main_id, 'woocommerce_single', false, array( 'id' => 'rt-main-img', 'class' => 'rt-gal-main__img' ) ); ?>
            </a>
            <!-- Sale badge -->
            <?php if ( $product->is_on_sale() ) : ?>
            <span class="rt-sale-badge">PROMOCJA</span>
            <?php endif; ?>
            <!-- Stock badge -->
            <?php if ( ! $product->is_in_stock() ) : ?>
            <span class="rt-outofstock-badge">Brak w magazynie</span>
            <?php endif; ?>
        </div>

        <!-- Miniatury -->
        <?php if ( count( $all_images ) > 1 ) : ?>
        <div class="rt-gal-thumbs" id="rt-gal-thumbs">
            <?php foreach ( $all_images as $i => $img_id ) :
                $thumb_url = wp_get_attachment_image_url( $img_id, 'thumbnail' );
                $full_url  = wp_get_attachment_url( $img_id );
                $full_src  = wp_get_attachment_image_url( $img_id, 'woocommerce_single' );
            ?>
            <div class="rt-gth <?php echo $i === 0 ? 'rt-gth--on' : ''; ?>"
                 onclick="rtSwitchImage('<?php echo esc_url( $full_src ); ?>','<?php echo esc_url( $full_url ); ?>',this)"
                 tabindex="0" role="button" aria-label="Miniatura <?php echo $i + 1; ?>">
                <img src="<?php echo esc_url( $thumb_url ); ?>"
                     alt="Miniatura <?php echo $i + 1; ?>" loading="lazy">
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php else : ?>
        <!-- Placeholder jeśli brak zdjęcia -->
        <div class="rt-gal-main rt-gal-main--placeholder">
            <span class="rt-gal-placeholder-icon">🔧</span>
        </div>
        <?php endif; ?>
    </div><!-- /gallery -->

    <!-- ── INFO PRODUKTU ─────────────────────────────────── -->
    <div class="rt-single-info">

        <!-- Marka / kategoria -->
        <?php
        $brand_html = '';
        $cats = wc_get_product_category_list( $product->get_id(), ', ' );
        if ( $cats ) $brand_html = strip_tags( $cats );
        // Sprawdź atrybut "marka"
        $brand_attr = $product->get_attribute( 'marka' );
        if ( $brand_attr ) $brand_html = $brand_attr;
        ?>
        <div class="rt-single-brand">
            <span class="rt-single-brand__name"><?php echo esc_html( $brand_html ); ?></span>
            <!-- Oceny -->
            <?php if ( $product->get_review_count() > 0 ) : ?>
            <div class="rt-stars">
                <?php echo wc_get_rating_html( $product->get_average_rating() ); ?>
                <span class="rt-stars__count">(<?php echo absint( $product->get_review_count() ); ?> opinii)</span>
            </div>
            <?php endif; ?>
        </div>

        <h1 class="rt-single-title"><?php the_title(); ?></h1>

        <!-- Stan magazynowy pod tytułem -->
        <div class="rt-single-stock">
            <?php echo wc_get_stock_html( $product ); ?>
        </div>

        <!-- Cena -->
        <div class="rt-single-price-box">
            <div class="rt-single-price-main">
                <?php echo $product->get_price_html(); ?>
            </div>
            <div class="rt-single-price-tax"><?php echo esc_html__( 'Cena brutto z VAT', 'retrotarg' ); ?></div>
        </div>

        <!-- "X osób przegląda" – dekoracyjny, dynamiczny -->
        <div class="rt-watching" id="rt-watching" style="display:none">
            <span class="rt-watching__dot"></span>
            <span id="rt-watching-num"></span> osób przegląda teraz
        </div>

        <!-- Formularz dodania do koszyka (ilość + przycisk) -->
        <div class="rt-single-add-to-cart">
            <?php do_action( 'woocommerce_single_product_summary' ); ?>
        </div>


        <!-- Info boxy: mapa serwisów / wysyłka / zwrot -->
        <div class="rt-info-boxes">
            <div class="rt-ibox">
                <span class="rt-ibox__icon">📍</span>
                <div class="rt-ibox__body">
                    <a href="https://www.google.com/maps/search/serwis+motocyklowy" target="_blank" rel="noopener" class="rt-ibox__map-link">
                        <div class="rt-ibox__title">Mapa serwisów</div>
                        <div class="rt-ibox__sub">Znajdź serwis w pobliżu</div>
                    </a>
                </div>
            </div>
            <div class="rt-ibox">
                <span class="rt-ibox__icon">📦</span>
                <div class="rt-ibox__body">
                    <div class="rt-ibox__title">Wysyłka 24h</div>
                    <div class="rt-ibox__sub">Kurier / Paczkomat</div>
                </div>
            </div>
            <div class="rt-ibox">
                <span class="rt-ibox__icon">↩️</span>
                <div class="rt-ibox__body">
                    <div class="rt-ibox__title">14 dni zwrotu</div>
                    <div class="rt-ibox__sub">Bez pytań</div>
                </div>
            </div>
        </div>

        <!-- Kafelki: Kategoria + SKU -->
        <div class="rt-meta-tiles">
            <?php
            $prod_cats = get_the_terms( $product->get_id(), 'product_cat' );
            $cat_tiles = [];
            if ( $prod_cats && ! is_wp_error( $prod_cats ) ) {
                foreach ( $prod_cats as $pc ) {
                    if ( $pc->slug !== 'uncategorized' ) {
                        $cat_tiles[] = '<a href="' . esc_url( get_term_link( $pc ) ) . '" class="rt-meta-tile__link">' . esc_html( $pc->name ) . '</a>';
                    }
                }
            }
            if ( $cat_tiles ) : ?>
            <div class="rt-meta-tile">
                <div class="rt-meta-tile__label">Kategoria</div>
                <div class="rt-meta-tile__value"><?php echo implode( ', ', $cat_tiles ); ?></div>
            </div>
            <?php endif; ?>
            <?php if ( $product->get_sku() ) : ?>
            <div class="rt-meta-tile">
                <div class="rt-meta-tile__label">SKU</div>
                <div class="rt-meta-tile__value"><?php echo esc_html( $product->get_sku() ); ?></div>
            </div>
            <?php endif; ?>
        </div>

    </div><!-- /single-info -->

</div><!-- /rt-single-layout -->

<!-- ── ZAKŁADKI: OPIS / DANE / KOMPATYBILNOŚĆ ────────── -->
<div class="rt-product-tabs">
    <nav class="rt-tabs-nav" role="tablist">
        <button class="rt-tnav rt-tnav--on" role="tab" aria-selected="true"
                aria-controls="rt-tab-desc" onclick="rtSwitchTab(this,'rt-tab-desc')">
            Opis produktu
        </button>
        <?php if ( $product->has_attributes() ) : ?>
        <button class="rt-tnav" role="tab" aria-selected="false"
                aria-controls="rt-tab-specs" onclick="rtSwitchTab(this,'rt-tab-specs')">
            Dane techniczne
        </button>
        <?php endif; ?>
        <?php if ( comments_open() ) : ?>
        <button class="rt-tnav" role="tab" aria-selected="false"
                aria-controls="rt-tab-reviews" onclick="rtSwitchTab(this,'rt-tab-reviews')">
            Opinie (<?php echo absint( $product->get_review_count() ); ?>)
        </button>
        <?php endif; ?>
        <?php
        // Kompatybilność z modeli – jeśli jest atrybut "kompatybilnosc"
        $compat = $product->get_attribute( 'kompatybilnosc' );
        if ( $compat ) :
        ?>
        <button class="rt-tnav" role="tab" aria-selected="false"
                aria-controls="rt-tab-compat" onclick="rtSwitchTab(this,'rt-tab-compat')">
            Kompatybilność
        </button>
        <?php endif; ?>
    </nav>

    <!-- Opis -->
    <div class="rt-tpanel rt-tpanel--on" id="rt-tab-desc" role="tabpanel">
        <div class="rt-product-desc">
            <?php the_content(); ?>
        </div>
    </div>

    <!-- Dane techniczne (atrybuty WooCommerce) -->
    <?php if ( $product->has_attributes() ) : ?>
    <div class="rt-tpanel" id="rt-tab-specs" role="tabpanel">
        <table class="rt-specs-table">
            <?php foreach ( $product->get_attributes() as $attribute ) :
                if ( ! $attribute->get_visible() ) continue;
                $name = wc_attribute_label( $attribute->get_name(), $product );
                $value = implode( ', ', wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) );
                if ( ! $value ) $value = $attribute->get_options() ? implode( ', ', $attribute->get_options() ) : '';
            ?>
            <tr>
                <td class="rt-specs-table__key"><?php echo esc_html( $name ); ?></td>
                <td class="rt-specs-table__val"><?php echo wp_kses_post( $value ); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endif; ?>

    <!-- Kompatybilność -->
    <?php if ( $compat ) : ?>
    <div class="rt-tpanel" id="rt-tab-compat" role="tabpanel">
        <div class="rt-compat-chips">
            <?php foreach ( array_map( 'trim', explode( ',', $compat ) ) as $model ) : ?>
            <span class="rt-compat-chip"><?php echo esc_html( $model ); ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Opinie -->
    <?php if ( comments_open() ) : ?>
    <div class="rt-tpanel" id="rt-tab-reviews" role="tabpanel">
        <?php comments_template(); ?>
    </div>
    <?php endif; ?>

</div><!-- /rt-product-tabs -->

<!-- ── POWIĄZANE PRODUKTY ────────────────────────────── -->
<?php
$related_ids = wc_get_related_products( $product->get_id(), 4 );
if ( ! empty( $related_ids ) ) :
    $related_products = array_map( 'wc_get_product', $related_ids );
    $related_products = array_filter( $related_products );
?>
<div class="rt-related-wrap">
    <div class="rt-related-head">
        <span class="rt-label">Polecamy</span>
        <h2>Podobne produkty</h2>
    </div>
    <ul class="products rt-related-grid">
        <?php foreach ( $related_products as $related ) :
            $GLOBALS['post'] = get_post( $related->get_id() );
            setup_postdata( $GLOBALS['post'] );
        ?>
            <?php wc_get_template_part( 'content', 'product' ); ?>
        <?php endforeach; wp_reset_postdata(); ?>
    </ul>
</div>
<?php endif; ?>

</div><!-- /rt-single-wrap -->

<script>
// Zmiana głównego zdjęcia galerii
function rtSwitchImage(src, fullSrc, thumbEl) {
    const mainImg = document.getElementById('rt-main-img');
    const mainLink = document.querySelector('.rt-gal-main__link');
    if (mainImg) {
        mainImg.style.opacity = '0';
        setTimeout(() => {
            mainImg.src = src;
            mainImg.style.opacity = '1';
        }, 150);
    }
    if (mainLink) mainLink.href = fullSrc;
    document.querySelectorAll('.rt-gth').forEach(t => t.classList.remove('rt-gth--on'));
    if (thumbEl) thumbEl.classList.add('rt-gth--on');
}

// Zakładki
function rtSwitchTab(btn, panelId) {
    const container = btn.closest('.rt-product-tabs');
    container.querySelectorAll('.rt-tnav').forEach(t => {
        t.classList.remove('rt-tnav--on');
        t.setAttribute('aria-selected', 'false');
    });
    container.querySelectorAll('.rt-tpanel').forEach(p => p.classList.remove('rt-tpanel--on'));
    btn.classList.add('rt-tnav--on');
    btn.setAttribute('aria-selected', 'true');
    const panel = document.getElementById(panelId);
    if (panel) panel.classList.add('rt-tpanel--on');
}

// "X osób przegląda" – dekoracyjny timer
(function() {
    const el = document.getElementById('rt-watching');
    const num = document.getElementById('rt-watching-num');
    if (!el || !num) return;
    function update() {
        const n = 3 + Math.floor(Math.random() * 8);
        num.textContent = n;
        el.style.display = 'inline-flex';
    }
    update();
    setInterval(update, 10000);
})();
</script>

<?php endwhile; ?>
<?php get_footer(); ?>
