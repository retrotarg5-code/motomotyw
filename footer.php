<?php
/**
 * RetroTarg – stopka nadpisująca Astrę
 */
defined('ABSPATH') || exit;

// Pobierz URL logo z ustawień WP
$logo_id  = get_theme_mod('custom_logo');
$logo_url = $logo_id ? wp_get_attachment_image_url($logo_id, 'full') : '';
?>
</div><!-- #content (Astra) -->

<footer id="rth-footer" role="contentinfo">

    <div class="rth-footer-main">

        <!-- Kolumna 1: Logo + motto + social -->
        <div class="rth-footer-brand">
            <?php if ( $logo_url ) : ?>
            <a href="<?php echo esc_url( home_url('/') ); ?>">
                <img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php bloginfo('name'); ?>" class="rth-footer-logo">
            </a>
            <?php else : ?>
            <a href="<?php echo esc_url( home_url('/') ); ?>" class="rth-footer-logo-text">
                <?php bloginfo('name'); ?>
            </a>
            <?php endif; ?>

            <p class="rth-footer-motto">Pamięć zaklęta w metalu.</p>

            <div class="rth-footer-social">
                <a href="https://www.instagram.com/retrotarg/" target="_blank" rel="noopener" aria-label="Instagram">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="2" width="20" height="20" rx="5" ry="5"/>
                        <circle cx="12" cy="12" r="4"/>
                        <circle cx="17.5" cy="6.5" r=".8" fill="currentColor" stroke="none"/>
                    </svg>
                </a>
                <a href="https://www.facebook.com/retrotarg/" target="_blank" rel="noopener" aria-label="Facebook">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor">
                        <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                    </svg>
                </a>
            </div>
        </div>

        <!-- Kolumna 2: Sklep -->
        <div class="rth-footer-col">
            <h4>Sklep</h4>
            <ul>
                <li><a href="<?php echo esc_url( home_url('/sklep/') ); ?>">Wszystkie części</a></li>
                <li><a href="<?php echo esc_url( home_url('/ogloszenia/') ); ?>">Ogłoszenia</a></li>
                <li><a href="<?php echo esc_url( home_url('/blog/') ); ?>">Blog</a></li>
                <li><a href="<?php echo esc_url( home_url('/koszyk/') ); ?>">Koszyk</a></li>
            </ul>
        </div>

        <!-- Kolumna 3: Informacje -->
        <div class="rth-footer-col">
            <h4>Informacje</h4>
            <ul>
                <li><a href="<?php echo esc_url( home_url('/o-nas/') ); ?>">O nas</a></li>
                <li><a href="<?php echo esc_url( home_url('/kontakt/') ); ?>">Kontakt</a></li>
                <li><a href="<?php echo esc_url( home_url('/polityka-prywatnosci/') ); ?>">Polityka prywatności</a></li>
                <li><a href="<?php echo esc_url( home_url('/regulamin/') ); ?>">Regulamin</a></li>
                <li><a href="<?php echo esc_url( home_url('/polityka-cookies/') ); ?>">Polityka cookies</a></li>
            </ul>
        </div>

        <!-- Kolumna 4: Newsletter -->
        <div class="rth-footer-newsletter">
            <h4>Newsletter</h4>
            <p>Bądź pierwszy — nowe części, oferty i ciekawostki prosto na email.</p>
            <?php echo do_shortcode('[newsletter]'); ?>
        </div>

    </div>

    <hr class="rth-footer-divider">

    <div class="rth-footer-bottom">
        <span>&copy; <?php echo date('Y'); ?> RetroTarg. Wszelkie prawa zastrzeżone.</span>
        <span>
            <a href="<?php echo esc_url( home_url('/polityka-prywatnosci/') ); ?>">Polityka prywatności</a>
            &nbsp;·&nbsp;
            <a href="<?php echo esc_url( home_url('/regulamin/') ); ?>">Regulamin</a>
        </span>
    </div>

</footer>

<?php wp_footer(); ?>
</body>
</html>
