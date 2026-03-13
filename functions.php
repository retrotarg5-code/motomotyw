<?php
/**
 * RetroTarg Child Theme - functions.php
 * Ładuje style, skrypty, customizacje WooCommerce i rotację produktów
 */

// Bezpieczeństwo
if ( ! defined( 'ABSPATH' ) ) exit;

// =====================================================
// PEŁNA SZEROKOŚĆ – wyłącz sidebar na stronie głównej
// =====================================================

add_filter( 'astra_page_layout', function( $layout ) {
    if ( is_front_page() || is_home() ) return 'no-sidebar';
    return $layout;
});

add_filter( 'astra_content_layout', function( $layout ) {
    if ( is_front_page() || is_home() ) return 'full-width';
    return $layout;
});

add_filter( 'astra_get_sidebar', function( $show ) {
    if ( is_front_page() || is_home() ) return false;
    return $show;
});

add_filter( 'astra_the_title_enabled', function( $enabled ) {
    if ( is_front_page() ) return false;
    return $enabled;
});

add_filter( 'body_class', function( $classes ) {
    if ( is_front_page() ) {
        $classes[] = 'ast-no-sidebar';
        $classes[] = 'ast-full-width-layout';
        $classes[] = 'rt-frontpage';
    }
    return $classes;
});

// =====================================================
// 1. ENQUEUE STYLES & SCRIPTS
// =====================================================

function retrotarg_enqueue_assets() {
    // Styl rodzica (Astra)
    wp_enqueue_style(
        'astra-parent-style',
        get_template_directory_uri() . '/style.css',
        array(),
        wp_get_theme( 'astra' )->get( 'Version' )
    );

    // Styl child theme
    wp_enqueue_style(
        'retrotarg-child-style',
        get_stylesheet_directory_uri() . '/style.css',
        array( 'astra-parent-style' ),
        wp_get_theme()->get( 'Version' )
    );

    // Główny CSS RetroTarg
    wp_enqueue_style(
        'retrotarg-main',
        get_stylesheet_directory_uri() . '/assets/css/retrotarg.css',
        array( 'retrotarg-child-style' ),
        '1.0.1'
    );

    // Integracja portalu ogłoszeń
    if ( class_exists( 'RetroTarg_Ads' ) || defined( 'RTADS_VERSION' ) ) {
        wp_enqueue_style(
            'retrotarg-portal-integration',
            get_stylesheet_directory_uri() . '/assets/css/rtads-integration.css',
            array( 'retrotarg-main' ),
            '1.0.1'
        );
    }

    // Google Fonts – Roboto + Playfair Display (dla nagłówków)
    wp_enqueue_style(
        'retrotarg-fonts',
        'https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,300;0,400;0,500;0,700;1,400&family=Playfair+Display:wght@600;700&display=swap',
        array(),
        null
    );

    // Główny JS
    wp_enqueue_script(
        'retrotarg-main-js',
        get_stylesheet_directory_uri() . '/assets/js/retrotarg.js',
        array( 'jquery' ),
        '1.0.0',
        true
    );

    // Przekazanie danych do JS (AJAX, rotacja)
    wp_localize_script( 'retrotarg-main-js', 'retrotarg_vars', array(
        'ajax_url'   => admin_url( 'admin-ajax.php' ),
        'nonce'      => wp_create_nonce( 'retrotarg_nonce' ),
        'is_home'    => is_front_page() ? 'yes' : 'no',
    ) );
}
add_action( 'wp_enqueue_scripts', 'retrotarg_enqueue_assets' );


// =====================================================
// 2. PRECONNECT DLA GOOGLE FONTS (wydajność)
// =====================================================

function retrotarg_preconnect_fonts( $urls, $relation_type ) {
    if ( wp_style_is( 'retrotarg-fonts', 'queue' ) && 'preconnect' === $relation_type ) {
        $urls[] = array(
            'href' => 'https://fonts.googleapis.com',
        );
        $urls[] = array(
            'href' => 'https://fonts.gstatic.com',
            'crossorigin',
        );
    }
    return $urls;
}
add_filter( 'wp_resource_hints', 'retrotarg_preconnect_fonts', 10, 2 );


// =====================================================
// 3. ROTACJA PRODUKTÓW CO 2 DNI
// Ukrywa/pokazuje produkty rotacyjnie dla złudzenia
// ciągłej zmiany asortymentu
// =====================================================

/**
 * Zwraca "grupę rotacyjną" na podstawie numeru dnia roku.
 * Grupy 0 i 1 zmieniają się co 2 dni.
 */
function retrotarg_get_rotation_group() {
    $day_of_year = (int) date( 'z' ); // 0-365
    return floor( $day_of_year / 2 ) % 2; // 0 lub 1
}

/**
 * Shortcode wyświetlający rotowane produkty używane
 * Użycie: [rt_rotated_used limit="8" columns="4"]
 */
function retrotarg_rotated_used_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'limit'   => 8,
        'columns' => 4,
        'title'   => 'Najnowsze Ogłoszenia – Używane',
        'link'    => '/kategoria-produktu/uzywane/',
    ), $atts );

    $group = retrotarg_get_rotation_group();

    // Offset zmienia się co 2 dni — inne produkty wyświetlają się
    $offset = $group * (int) $atts['limit'];

    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => (int) $atts['limit'],
        'offset'         => $offset,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'tax_query'      => array(
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => array( 'uzywane' ),
            ),
        ),
    );

    $query = new WP_Query( $args );

    // Jeśli offset za duży — wróć do początku
    if ( ! $query->have_posts() ) {
        $args['offset'] = 0;
        $query = new WP_Query( $args );
    }

    if ( ! $query->have_posts() ) return '';

    ob_start();
    echo '<section class="rt-section rt-rotated-section">';
    echo '<div class="rt-container">';
    echo '<div class="rt-section-header">';
    echo '<h2 class="rt-section-title">' . esc_html( $atts['title'] ) . '</h2>';
    echo '<a href="' . esc_url( $atts['link'] ) . '" class="rt-section-link">Zobacz wszystko</a>';
    echo '</div>';

    woocommerce_product_loop_start();

    while ( $query->have_posts() ) {
        $query->the_post();
        wc_get_template_part( 'content', 'product' );
    }

    woocommerce_product_loop_end();
    wp_reset_postdata();

    echo '</div></section>';
    return ob_get_clean();
}
add_shortcode( 'rt_rotated_used', 'retrotarg_rotated_used_shortcode' );


/**
 * Shortcode dla nowych produktów
 * Użycie: [rt_rotated_new limit="8" columns="4"]
 */
function retrotarg_rotated_new_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'limit'   => 8,
        'columns' => 4,
        'title'   => 'Najnowsze Produkty – Nowe',
        'link'    => '/kategoria-produktu/nowe/',
    ), $atts );

    $group  = retrotarg_get_rotation_group();
    $offset = $group * (int) $atts['limit'];

    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => (int) $atts['limit'],
        'offset'         => $offset,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'tax_query'      => array(
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => array( 'nowe' ),
            ),
        ),
    );

    $query = new WP_Query( $args );

    if ( ! $query->have_posts() ) {
        $args['offset'] = 0;
        $query = new WP_Query( $args );
    }

    if ( ! $query->have_posts() ) return '';

    ob_start();
    echo '<section class="rt-section rt-rotated-section">';
    echo '<div class="rt-container">';
    echo '<div class="rt-section-header">';
    echo '<h2 class="rt-section-title">' . esc_html( $atts['title'] ) . '</h2>';
    echo '<a href="' . esc_url( $atts['link'] ) . '" class="rt-section-link">Zobacz wszystko</a>';
    echo '</div>';

    woocommerce_product_loop_start();

    while ( $query->have_posts() ) {
        $query->the_post();
        wc_get_template_part( 'content', 'product' );
    }

    woocommerce_product_loop_end();
    wp_reset_postdata();

    echo '</div></section>';
    return ob_get_clean();
}
add_shortcode( 'rt_rotated_new', 'retrotarg_rotated_new_shortcode' );


// =====================================================
// 4. CUSTOM FRONT PAGE SECTIONS
// =====================================================

/**
 * Dodaje sekcje RetroTarg do strony głównej przez hook
 * (alternatywnie można użyć shortcode w edytorze)
 */
function retrotarg_homepage_sections() {
    if ( ! is_front_page() ) return;
    ?>
    <!-- Sekcja nowych produktów (rotowana) -->
    <?php echo do_shortcode( '[rt_rotated_new limit="8" columns="4" title="Najnowsze – Nowe Części" link="/kategoria-produktu/nowe/"]' ); ?>
    <!-- Sekcja używanych produktów (rotowana) -->
    <?php echo do_shortcode( '[rt_rotated_used limit="8" columns="4" title="Najnowsze – Używane Części" link="/kategoria-produktu/uzywane/"]' ); ?>
    <?php
}
// Dodaj po głównej pętli strony głównej
add_action( 'astra_entry_content_after', 'retrotarg_homepage_sections' );


// =====================================================
// 5. WOOCOMMERCE - MODYFIKACJE
// =====================================================

// Usuń zbędne breadcrumby Astry na stronach produktu (zostawiamy WC)
add_filter( 'astra_breadcrumb_enabled', function( $enabled ) {
    if ( is_product() || is_product_category() ) {
        return false;
    }
    return $enabled;
} );

// Zmień liczbę produktów na stronę
add_filter( 'loop_shop_per_page', function() { return 16; }, 20 );

// Zmień liczbę kolumn na 4
add_filter( 'loop_shop_columns', function() { return 4; } );

// Dodaj badge "Świeże" do produktów dodanych w ciągu ostatnich 7 dni
function retrotarg_add_fresh_badge() {
    global $product;
    $date_created = $product->get_date_created();
    if ( ! $date_created ) return;
    $days_old = ( time() - $date_created->getTimestamp() ) / DAY_IN_SECONDS;
    if ( $days_old <= 7 ) {
        echo '<span class="rt-fresh-badge">Nowe</span>';
    }
}
add_action( 'woocommerce_before_shop_loop_item_title', 'retrotarg_add_fresh_badge', 5 );


// =====================================================
// 6. CUSTOMIZER - opcje RetroTarg
// =====================================================

function retrotarg_customizer( $wp_customize ) {

    $wp_customize->add_section( 'retrotarg_options', array(
        'title'    => 'RetroTarg – Ustawienia',
        'priority' => 30,
    ) );

    // Kolor akcentu
    $wp_customize->add_setting( 'rt_accent_color', array(
        'default'           => '#8B6914',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'postMessage',
    ) );
    $wp_customize->add_control( new WP_Customize_Color_Control(
        $wp_customize,
        'rt_accent_color',
        array(
            'label'   => 'Kolor akcentu (złoty)',
            'section' => 'retrotarg_options',
        )
    ) );

    // Tekst hero
    $wp_customize->add_setting( 'rt_hero_title', array(
        'default'           => 'RetroTarg – Skarby Motoryzacji',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'rt_hero_title', array(
        'label'   => 'Tytuł sekcji Hero',
        'section' => 'retrotarg_options',
        'type'    => 'text',
    ) );

    $wp_customize->add_setting( 'rt_hero_subtitle', array(
        'default'           => 'Twoja podróż w czasie zaczyna się tutaj.',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'rt_hero_subtitle', array(
        'label'   => 'Podtytuł sekcji Hero',
        'section' => 'retrotarg_options',
        'type'    => 'textarea',
    ) );

    // Dynamiczny CSS z Customizera
    $wp_customize->add_setting( 'rt_accent_color', array(
        'default'   => '#8B6914',
        'transport' => 'postMessage',
    ) );
}
add_action( 'customize_register', 'retrotarg_customizer' );

// Wstrzyknij dynamiczny CSS z Customizera
function retrotarg_customizer_css() {
    $accent = get_theme_mod( 'rt_accent_color', '#8B6914' );
    ?>
    <style type="text/css">
        :root { --rt-gold: <?php echo esc_attr( $accent ); ?>; }
    </style>
    <?php
}
add_action( 'wp_head', 'retrotarg_customizer_css' );


// =====================================================
// 7. TITLE TAG
// =====================================================
add_theme_support( 'title-tag' );
add_theme_support( 'post-thumbnails' );
add_theme_support( 'woocommerce' );
add_theme_support( 'wc-product-gallery-zoom' );
add_theme_support( 'wc-product-gallery-lightbox' );
add_theme_support( 'wc-product-gallery-slider' );


// =====================================================
// 8. FOOTER COPYRIGHT – zmień "Fashion Designer" na "RetroTarg"
// =====================================================
function retrotarg_footer_credits( $content ) {
    $year = date('Y');
    $content = preg_replace(
        '/©?\s*\d{4}\s+Fashion Designer.*$/i',
        '© ' . $year . ' RetroTarg. Powered by RetroTarg',
        $content
    );
    return $content;
}
add_filter( 'astra_footer_copyright_text', 'retrotarg_footer_credits' );

// Nadpisz przez wp_footer jeśli Astra nie łapie filtra
function retrotarg_replace_footer_text() {
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.ast-footer-copyright, .site-info').forEach(function(el) {
            el.innerHTML = el.innerHTML.replace(
                /©?\s*\d{4}\s+Fashion Designer[^<]*/gi,
                '© <?php echo date("Y"); ?> RetroTarg. Powered by RetroTarg'
            );
        });
    });
    </script>
    <?php
}
add_action( 'wp_footer', 'retrotarg_replace_footer_text' );

// =====================================================
// 9. MENUS
// =====================================================
function retrotarg_register_menus() {
    register_nav_menus( array(
        'primary'        => 'Menu Główne',
        'footer-col-1'   => 'Footer – Informacje',
        'footer-col-2'   => 'Footer – Sklep',
        'footer-col-3'   => 'Footer – Pomoc',
    ) );
}
add_action( 'init', 'retrotarg_register_menus' );

// =====================================================
// 10. WOOCOMMERCE – NOWOCZESNY SKLEP
// =====================================================

// Pełna szerokość na stronach sklepu (bez sidebara Astry)
add_filter( 'astra_page_layout', function( $layout ) {
    if ( is_woocommerce() || is_cart() || is_checkout() ) return 'no-sidebar';
    return $layout;
});
add_filter( 'astra_content_layout', function( $layout ) {
    if ( is_woocommerce() || is_cart() || is_checkout() ) return 'full-width';
    return $layout;
});
add_filter( 'astra_get_sidebar', function( $show ) {
    if ( is_woocommerce() || is_cart() || is_checkout() ) return false;
    return $show;
});

// Usuń domyślny tytuł strony WooCommerce (mamy własny w szablonie)
add_filter( 'woocommerce_show_page_title', '__return_false' );

// Usuń zbędne hooki z archiwum WooCommerce
remove_action( 'woocommerce_before_shop_loop',       'woocommerce_result_count',   20 );
remove_action( 'woocommerce_before_shop_loop',       'woocommerce_catalog_ordering', 30 );
remove_action( 'woocommerce_after_shop_loop',        'woocommerce_pagination',      10 );
remove_action( 'woocommerce_before_main_content',    'woocommerce_breadcrumb',       20 );
remove_action( 'woocommerce_before_main_content',    'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content',     'woocommerce_output_content_wrapper_end', 10 );

// Wyłącz domyślny wrapper Astry WooCommerce – używamy własnego
add_filter( 'astra_woocommerce_page_layout', '__return_false' );

// Ilość produktów na stronie sklepu
add_filter( 'loop_shop_per_page', function() { return 12; }, 20 );

// Liczba kolumn WooCommerce (fallback dla nienadpisanych szablonów)
add_filter( 'loop_shop_columns', function() { return 3; } );

// Usuń pole breadcrumb na stronie pojedynczego produktu (mamy w szablonie)
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images',       20 );
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_template_single_rating',   10 );

// Rejestracja sidebar sklepu (używany przez archive-product.php jeśli aktywny)
add_action( 'widgets_init', function() {
    register_sidebar( array(
        'name'          => 'Sidebar Sklepu',
        'id'            => 'shop-sidebar',
        'description'   => 'Widgety wyświetlane w sidebarze sklepu RetroTarg (filtry, kategorie).',
        'before_widget' => '<div class="rt-sblock widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<div class="rt-stitle">',
        'after_title'   => '</div>',
    ) );
});

// WooCommerce wyłącz domyślne tabs na single product (mamy własne w szablonie)
add_filter( 'woocommerce_product_tabs', '__return_empty_array', 98 );

// Dodaj klasę rt-label do sekcji wyników
add_filter( 'woocommerce_result_count_html', function( $html ) {
    return '<span class="rt-results-count">' . wp_kses_post( $html ) . '</span>';
});

// Wyłącz domyślne powiązane produkty WooCommerce (mamy własne w szablonie)
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display',          15 );

// Dodaj klasę do body na stronach sklepu
add_filter( 'body_class', function( $classes ) {
    if ( is_shop() || is_product_category() || is_product_tag() ) {
        $classes[] = 'rt-shop-page';
        $classes[] = 'ast-no-sidebar';
        $classes[] = 'ast-full-width-layout';
    }
    if ( is_product() ) {
        $classes[] = 'rt-product-page';
        $classes[] = 'ast-no-sidebar';
        $classes[] = 'ast-full-width-layout';
    }
    return $classes;
});

// =====================================================
// 11. SKLEP W STYLU PORTALU – AJAX FILTR + ULUBIONE
// =====================================================

add_action( 'wp_ajax_rts_ajax_filter',        'retrotarg_sklep_ajax_filter' );
add_action( 'wp_ajax_nopriv_rts_ajax_filter', 'retrotarg_sklep_ajax_filter' );

function retrotarg_sklep_ajax_filter() {
    check_ajax_referer( 'retrotarg_nonce', 'nonce' );

    $szukaj   = sanitize_text_field( $_POST['szukaj']      ?? '' );
    $kat_id   = absint(              $_POST['kategoria']   ?? 0 );   // kategoria WooCommerce = Marka
    $attr_val = sanitize_text_field( $_POST['filter_attr'] ?? '' );  // atrybut pa_czesci_motocyklowe = Kategoria
    $cena_od  = floatval(            $_POST['cena_od']     ?? 0 );
    $cena_do  = floatval(            $_POST['cena_do']     ?? 0 );
    $instock  = ! empty( $_POST['instock'] );
    $onsale   = ! empty( $_POST['onsale'] );
    $sortuj   = sanitize_text_field( $_POST['sortuj']      ?? 'date' );
    $page     = max( 1, absint(      $_POST['page']        ?? 1 ) );

    $args = [
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 12,
        'paged'          => $page,
    ];

    if ( $szukaj ) $args['s'] = $szukaj;

    $tax_query = [];
    if ( $kat_id ) {
        $tax_query[] = [ 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $kat_id ];
    }
    if ( $attr_val && taxonomy_exists( 'pa_czesci_motocyklowe' ) ) {
        $tax_query[] = [ 'taxonomy' => 'pa_czesci_motocyklowe', 'field' => 'slug', 'terms' => $attr_val ];
    }
    if ( ! empty( $tax_query ) ) {
        $tax_query['relation'] = 'AND';
        $args['tax_query'] = $tax_query;
    }

    $meta_query = [];
    if ( $cena_od > 0 ) $meta_query[] = [ 'key' => '_price', 'value' => $cena_od, 'compare' => '>=', 'type' => 'NUMERIC' ];
    if ( $cena_do > 0 ) $meta_query[] = [ 'key' => '_price', 'value' => $cena_do, 'compare' => '<=', 'type' => 'NUMERIC' ];
    if ( $instock )     $meta_query[] = [ 'key' => '_stock_status', 'value' => 'instock' ];
    if ( ! empty( $meta_query ) ) {
        $meta_query['relation'] = 'AND';
        $args['meta_query'] = $meta_query;
    }

    if ( $onsale ) {
        $sale_ids = wc_get_product_ids_on_sale();
        $args['post__in'] = ! empty( $sale_ids ) ? $sale_ids : [ 0 ];
    }

    switch ( $sortuj ) {
        case 'price':      $args['orderby'] = 'meta_value_num'; $args['meta_key'] = '_price';      $args['order'] = 'ASC';  break;
        case 'price-desc': $args['orderby'] = 'meta_value_num'; $args['meta_key'] = '_price';      $args['order'] = 'DESC'; break;
        case 'popularity': $args['orderby'] = 'meta_value_num'; $args['meta_key'] = 'total_sales'; $args['order'] = 'DESC'; break;
        default:           $args['orderby'] = 'date'; $args['order'] = 'DESC';
    }

    $q = new WP_Query( $args );

    ob_start();
    if ( $q->have_posts() ) {
        while ( $q->have_posts() ) {
            $q->the_post();
            global $product;
            $product = wc_get_product( get_the_ID() );
            if ( $product ) wc_get_template_part( 'content', 'product' );
        }
        wp_reset_postdata();
    } else {
        echo '<div class="rtads-empty"><span>🔧</span><p>Brak części spełniających kryteria.</p></div>';
    }
    $html = ob_get_clean();

    $pag_html = '';
    if ( $q->max_num_pages > 1 ) {
        $pag_html = paginate_links( [
            'base' => '%_%', 'format' => '/page/%#%',
            'current' => $page, 'total' => $q->max_num_pages,
            'type' => 'list', 'prev_text' => '&lsaquo;', 'next_text' => '&rsaquo;',
        ] );
    }

    wp_send_json_success( [ 'html' => $html, 'pag' => $pag_html, 'count' => $q->found_posts, 'pages' => $q->max_num_pages ] );
}

// ── Ulubione produkty – zapisuje do tej samej tabeli co portal (rtads_favorites) ──
add_action( 'wp_ajax_rts_toggle_product_fav', 'retrotarg_toggle_product_fav' );

function retrotarg_toggle_product_fav() {
    check_ajax_referer( 'retrotarg_nonce', 'nonce' );

    $user_id    = get_current_user_id();
    $product_id = absint( $_POST['pid'] ?? 0 );

    if ( ! $user_id || ! $product_id ) {
        wp_send_json_error( [ 'message' => 'Zaloguj się, aby dodawać do ulubionych.' ] );
    }

    // Użyj tabeli portalu ogłoszeń jeśli istnieje, wpp user_meta
    if ( class_exists( 'RTADS_DB' ) ) {
        $is_fav = RTADS_DB::is_favorite( $product_id, $user_id );
        if ( $is_fav ) {
            RTADS_DB::remove_favorite( $product_id, $user_id );
            wp_send_json_success( [ 'action' => 'removed' ] );
        } else {
            RTADS_DB::add_favorite( $product_id, $user_id );
            wp_send_json_success( [ 'action' => 'added' ] );
        }
    } else {
        // Fallback: user_meta
        $favs = get_user_meta( $user_id, '_rts_product_favs', true ) ?: [];
        $idx  = array_search( $product_id, $favs );
        if ( $idx !== false ) {
            array_splice( $favs, $idx, 1 );
            update_user_meta( $user_id, '_rts_product_favs', $favs );
            wp_send_json_success( [ 'action' => 'removed' ] );
        } else {
            $favs[] = $product_id;
            update_user_meta( $user_id, '_rts_product_favs', $favs );
            wp_send_json_success( [ 'action' => 'added' ] );
        }
    }
}
