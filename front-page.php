<?php
/**
 * RetroTarg – Strona Główna
 * Kolejność: hero → portal → używane → nowe → artykuły → features
 */
defined('ABSPATH') || exit;

add_filter('astra_page_layout',   function() { return 'no-sidebar'; });
add_filter('astra_content_layout',function() { return 'full-width'; });

get_header();

// Helper: pobierz produkty z kategorii
if (!function_exists('rt_get_products')) {
    function rt_get_products($cat_slug, $limit = 8, $offset = 0) {
        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => $limit,
            'offset'         => $offset,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'tax_query'      => array(array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => array($cat_slug),
            )),
        );
        $q = new WP_Query($args);
        if (!$q->have_posts()) { $args['offset'] = 0; $q = new WP_Query($args); }
        return $q;
    }
}

// Rotacja co 2 dni
$day   = (int) date('z');
$group = floor($day / 2) % 2;
$off   = $group * 8;

// Hero bg – losowe zdjęcie z używanych
$hero_q = new WP_Query(array(
    'post_type'      => 'product',
    'posts_per_page' => 1,
    'orderby'        => 'rand',
    'tax_query'      => array(array('taxonomy'=>'product_cat','field'=>'slug','terms'=>array('uzywane'))),
));
$hero_img = '';
if ($hero_q->have_posts()) {
    $hero_q->the_post();
    $hero_img = get_the_post_thumbnail_url(get_the_ID(), 'full');
    wp_reset_postdata();
}
?>

<div id="rt-home">

<!-- =====================================================
     1. HERO
     ===================================================== -->
<section class="rth-hero">
    <div class="rth-hero__bg"<?php if($hero_img): ?> style="background-image:url('<?php echo esc_url($hero_img); ?>')"<?php endif; ?>></div>
    <div class="rth-hero__overlay"></div>
    <div class="rth-hero__inner">
        <div class="rth-hero__content">
            <p class="rth-eyebrow">🏍️ Motoryzacja z duszą</p>
            <h1 class="rth-hero__title">RetroTarg –<br>Skarby Motoryzacji</h1>
            <p class="rth-hero__sub">Twoja podróż w czasie zaczyna się tutaj.<br>Części, ogłoszenia i pasja w jednym miejscu.</p>
            <div class="rth-hero__btns">
                <a href="<?php echo esc_url(home_url('/ogloszenia/')); ?>" class="rth-btn">Przeglądaj ogłoszenia</a>
                <a href="<?php echo esc_url(home_url('/kategoria-produktu/uzywane/')); ?>" class="rth-btn rth-btn--outline">Sklep części</a>
            </div>
        </div>
    </div>
</section>

<!-- =====================================================
     2. PORTAL OGŁOSZENIOWY
     ===================================================== -->
<?php
$portal_active = defined('RTADS_VERSION') || class_exists('RetroTarg_Ads');

// Pobierz wyróżnione ogłoszenia
$q_duze = $portal_active ? get_posts([
    'post_type'   => 'rt_ogloszenie',
    'numberposts' => 1,
    'post_status' => 'publish',
    'meta_key'    => '_rtads_wyroznione_duze',
    'meta_value'  => '1',
]) : [];

$q_male = $portal_active ? get_posts([
    'post_type'   => 'rt_ogloszenie',
    'numberposts' => 4,
    'post_status' => 'publish',
    'meta_key'    => '_rtads_wyroznione_male',
    'meta_value'  => '1',
]) : [];

// Ostatnie 8 ogłoszeń jako fallback
$q_portal = $portal_active ? new WP_Query([
    'post_type'      => 'rt_ogloszenie',
    'posts_per_page' => 8,
    'post_status'    => 'publish',
    'orderby'        => 'date',
    'order'          => 'DESC',
]) : null;

$has_featured = !empty($q_duze) || !empty($q_male);

if ($portal_active && $q_portal && $q_portal->have_posts()):
?>
<section class="rth-section rth-section--portal">
    <div class="rth-container">
        <div class="rth-section-head">
            <div>
                <span class="rth-label">Portal ogłoszeniowy</span>
                <h2>Najnowsze Ogłoszenia</h2>
            </div>
            <div style="display:flex;gap:12px;align-items:center;">
                <a href="<?php echo esc_url(home_url('/dodaj-ogloszenie/')); ?>" class="rth-btn rth-btn--sm">+ Dodaj ogłoszenie</a>
                <a href="<?php echo esc_url(home_url('/ogloszenia/')); ?>" class="rth-more">Wszystkie →</a>
            </div>
        </div>

        <?php if ($has_featured): ?>
        <!-- Układ wyróżniony: duży + 4 małe -->
        <div class="rth-featured-layout">

            <!-- Duży kafelek -->
            <div class="rth-featured-big">
                <?php if (!empty($q_duze)):
                    $big_post = $q_duze[0];
                    setup_postdata($GLOBALS['post'] = $big_post);
                    if (defined('RTADS_DIR') && file_exists(RTADS_DIR . 'templates/parts/card.php')) {
                        include RTADS_DIR . 'templates/parts/card.php';
                    }
                    wp_reset_postdata();
                else: ?>
                <div class="rth-featured-empty">Brak wyróżnionego ogłoszenia</div>
                <?php endif; ?>
            </div>

            <!-- 4 małe kafelki -->
            <div class="rth-featured-small-grid">
                <?php if (!empty($q_male)):
                    foreach ($q_male as $small_post):
                        setup_postdata($GLOBALS['post'] = $small_post);
                        if (defined('RTADS_DIR') && file_exists(RTADS_DIR . 'templates/parts/card.php')) {
                            include RTADS_DIR . 'templates/parts/card.php';
                        }
                    endforeach;
                    wp_reset_postdata();
                else: ?>
                <div class="rth-featured-empty" style="grid-column:1/-1">Brak wyróżnionych ogłoszeń</div>
                <?php endif; ?>
            </div>

        </div>
        <?php else: ?>
        <!-- Brak wyróżnionych – normalny grid 8 kafelków -->
        <div class="rtads-grid rtads-grid--home">
            <?php while ($q_portal->have_posts()): $q_portal->the_post();
                if (defined('RTADS_DIR') && file_exists(RTADS_DIR . 'templates/parts/card.php')) {
                    include RTADS_DIR . 'templates/parts/card.php';
                }
            endwhile; wp_reset_postdata(); ?>
        </div>
        <?php endif; ?>

    </div>
</section>
<?php endif; ?>

<!-- =====================================================
     3. NAJNOWSZE UŻYWANE CZĘŚCI
     ===================================================== -->
<?php $qu = rt_get_products('uzywane', 8, $off);
if ($qu->have_posts()): ?>
<section class="rth-section rth-section--gray">
    <div class="rth-container">
        <div class="rth-section-head">
            <div>
                <span class="rth-label">Polecane dzisiaj</span>
                <h2>Najnowsze – Używane Części</h2>
            </div>
            <a href="<?php echo esc_url(home_url('/kategoria-produktu/uzywane/')); ?>" class="rth-more">Zobacz wszystko →</a>
        </div>
        <div class="rth-grid4 rts-home-grid">
            <?php while ($qu->have_posts()): $qu->the_post();
                $product = wc_get_product(get_the_ID());
                if (!$product) continue;
                include get_stylesheet_directory() . '/template-parts/product-modal-data.php';
                $img_url = get_the_post_thumbnail_url($pid, 'medium') ?: wc_placeholder_img_src('medium');
            ?>
            <article class="rtads-card rts-prod-card"
                     data-id="<?php echo esc_attr($pid); ?>"
                     data-modal='<?php echo esc_attr($modal_data); ?>'
                     role="button" tabindex="0"
                     aria-label="<?php echo esc_attr($name); ?>">
                <div class="rtads-card__img-wrap">
                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" loading="lazy"/>
                    <?php if ($discount): ?><span class="rtads-card__badge rts-badge-sale"><?php echo esc_html($discount); ?></span><?php endif; ?>
                </div>
                <div class="rtads-card__body">
                    <?php if ($marka): ?><div class="rts-card__brand"><?php echo esc_html($marka); ?></div><?php endif; ?>
                    <div class="rtads-card__name"><?php echo esc_html($name); ?></div>
                    <?php if ($cat_name): ?>
                    <div class="rtads-card__chips"><span class="rtads-chip"><?php echo esc_html($cat_name); ?></span></div>
                    <?php endif; ?>
                    <div class="rtads-card__price-row">
                        <strong class="rtads-card__price rts-woo-price"><?php echo $price_html; ?></strong>
                    </div>
                </div>
                <button type="button"
                        class="rtads-fav-btn<?php echo $modal_fav_active ? ' is-active' : ''; ?>"
                        data-id="<?php echo esc_attr($pid); ?>"
                        aria-label="Ulubione">
                    <svg viewBox="0 0 24 24" width="20" height="20"
                         fill="<?php echo $modal_fav_active ? '#f97316' : 'none'; ?>"
                         stroke="<?php echo $modal_fav_active ? '#f97316' : 'currentColor'; ?>"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                </button>
            </article>
            <?php endwhile; wp_reset_postdata(); ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- =====================================================
     4. NAJNOWSZE NOWE CZĘŚCI
     ===================================================== -->
<?php $qn = rt_get_products('nowe', 8, $off);
if ($qn->have_posts()): ?>
<section class="rth-section rth-section--white">
    <div class="rth-container">
        <div class="rth-section-head">
            <div>
                <span class="rth-label">Prosto z magazynu</span>
                <h2>Najnowsze – Nowe Części</h2>
            </div>
            <a href="<?php echo esc_url(home_url('/kategoria-produktu/nowe/')); ?>" class="rth-more">Zobacz wszystko →</a>
        </div>
        <div class="rth-grid4 rts-home-grid">
            <?php while ($qn->have_posts()): $qn->the_post();
                $product = wc_get_product(get_the_ID());
                if (!$product) continue;
                include get_stylesheet_directory() . '/template-parts/product-modal-data.php';
                $img_url = get_the_post_thumbnail_url($pid, 'medium') ?: wc_placeholder_img_src('medium');
            ?>
            <article class="rtads-card rts-prod-card"
                     data-id="<?php echo esc_attr($pid); ?>"
                     data-modal='<?php echo esc_attr($modal_data); ?>'
                     role="button" tabindex="0"
                     aria-label="<?php echo esc_attr($name); ?>">
                <div class="rtads-card__img-wrap">
                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" loading="lazy"/>
                    <?php if ($discount): ?><span class="rtads-card__badge rts-badge-sale"><?php echo esc_html($discount); ?></span><?php endif; ?>
                </div>
                <div class="rtads-card__body">
                    <?php if ($marka): ?><div class="rts-card__brand"><?php echo esc_html($marka); ?></div><?php endif; ?>
                    <div class="rtads-card__name"><?php echo esc_html($name); ?></div>
                    <?php if ($cat_name): ?>
                    <div class="rtads-card__chips"><span class="rtads-chip"><?php echo esc_html($cat_name); ?></span></div>
                    <?php endif; ?>
                    <div class="rtads-card__price-row">
                        <strong class="rtads-card__price rts-woo-price"><?php echo $price_html; ?></strong>
                    </div>
                </div>
                <button type="button"
                        class="rtads-fav-btn<?php echo $modal_fav_active ? ' is-active' : ''; ?>"
                        data-id="<?php echo esc_attr($pid); ?>"
                        aria-label="Ulubione">
                    <svg viewBox="0 0 24 24" width="20" height="20"
                         fill="<?php echo $modal_fav_active ? '#f97316' : 'none'; ?>"
                         stroke="<?php echo $modal_fav_active ? '#f97316' : 'currentColor'; ?>"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                </button>
            </article>
            <?php endwhile; wp_reset_postdata(); ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- =====================================================
     5. NAJNOWSZE ARTYKUŁY
     ===================================================== -->
<?php $qa = new WP_Query(array('post_type'=>'post','posts_per_page'=>3,'post_status'=>'publish'));
if ($qa->have_posts()): ?>
<section class="rth-section rth-section--gray">
    <div class="rth-container">
        <div class="rth-section-head">
            <div>
                <span class="rth-label">Wiedza i pasja</span>
                <h2>Najnowsze Artykuły</h2>
            </div>
            <a href="<?php echo esc_url(home_url('/blog/')); ?>" class="rth-more">Wszystkie artykuły →</a>
        </div>
        <div class="rth-grid3">
            <?php while ($qa->have_posts()): $qa->the_post(); ?>
            <div class="rth-article-card">
                <?php if (has_post_thumbnail()): ?>
                <a href="<?php the_permalink(); ?>" class="rth-article-card__img-wrap">
                    <?php the_post_thumbnail('medium', array('loading'=>'lazy')); ?>
                </a>
                <?php endif; ?>
                <div class="rth-article-card__body">
                    <span class="rth-article-card__date"><?php echo get_the_date('d.m.Y'); ?></span>
                    <a href="<?php the_permalink(); ?>" class="rth-article-card__title"><?php the_title(); ?></a>
                    <p class="rth-article-card__excerpt"><?php echo wp_trim_words(get_the_excerpt(), 18); ?></p>
                    <a href="<?php the_permalink(); ?>" class="rth-more rth-more--sm">Czytaj więcej →</a>
                </div>
            </div>
            <?php endwhile; wp_reset_postdata(); ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- =====================================================
     6. FEATURES BAR
     ===================================================== -->
<section class="rth-features">
    <div class="rth-container">
        <div class="rth-features__grid">
            <div class="rth-feature">
                <span class="rth-feature__icon">🔄</span>
                <div><strong>14-dniowy zwrot</strong><p>Masz 14 dni na zwrot towaru</p></div>
            </div>
            <div class="rth-feature">
                <span class="rth-feature__icon">🚚</span>
                <div><strong>Darmowa dostawa</strong><p>Zamówienia powyżej 350 zł</p></div>
            </div>
            <div class="rth-feature">
                <span class="rth-feature__icon">🔧</span>
                <div><strong>Warsztaty w Polsce</strong><p>Warsztaty w całej Polsce</p></div>
            </div>
            <div class="rth-feature">
                <span class="rth-feature__icon">🔒</span>
                <div><strong>Bezpieczne płatności</strong><p>Szyfrowane transakcje SSL</p></div>
            </div>
        </div>
    </div>
</section>

</div><!-- /rt-home -->

<!-- MODAL – karty produktów na stronie głównej -->
<div class="rtads-modal-bg rts-modal-bg" id="rts-modal-bg" style="display:none" aria-hidden="true">
    <div class="rtads-modal rts-modal" id="rts-modal" role="dialog" aria-modal="true">
        <button class="rtads-modal-close" id="rts-modal-close" aria-label="Zamknij">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="20" height="20">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>
        <div id="rts-modal-inner"></div>
    </div>
</div>

<?php get_footer(); ?>
