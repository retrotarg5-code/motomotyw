/**
 * RetroTarg - Główny JavaScript
 */

(function($) {
    'use strict';

    // =====================================================
    // INIT
    // =====================================================
    $(document).ready(function() {
        RT.init();
    });

    var RT = {

        init: function() {
            this.smoothScroll();
            this.productCardHover();
            this.searchBarEnhance();
            this.rotationCountdown();
            this.lazyLoadImages();
            this.headerScrollEffect();
            this.fixFilterSticky();
        },

        // =====================================================
        // STICKY FILTRA – usuń overflow:hidden z wszystkich przodków
        // position:sticky nie działa jeśli JAKIKOLWIEK przodek ma overflow != visible
        // =====================================================
        fixFilterSticky: function() {
            var filter = document.querySelector('.rt-sklep-archive-wrap .rtads-filter');
            if (!filter) return;

            // Przejdź w górę drzewa DOM i usuń overflow:hidden ze wszystkich przodków
            var el = filter.parentElement;
            while (el && el !== document.body) {
                var style = window.getComputedStyle(el);
                var ov = style.overflow + ' ' + style.overflowX + ' ' + style.overflowY;
                if (ov.indexOf('hidden') > -1 || ov.indexOf('auto') > -1 || ov.indexOf('scroll') > -1) {
                    el.style.overflow = 'visible';
                    el.style.overflowX = 'visible';
                    el.style.overflowY = 'visible';
                }
                el = el.parentElement;
            }
        },

        // =====================================================
        // HEADER - efekt przy scrollowaniu
        // =====================================================
        headerScrollEffect: function() {
            var $header = $('#masthead, .site-header');
            $(window).on('scroll', function() {
                if ($(this).scrollTop() > 60) {
                    $header.addClass('rt-header-scrolled');
                } else {
                    $header.removeClass('rt-header-scrolled');
                }
            });
        },

        // =====================================================
        // SMOOTH SCROLL dla anchorów
        // =====================================================
        smoothScroll: function() {
            $('a[href*="#"]:not([href="#"])').on('click', function(e) {
                var target = $(this.getAttribute('href'));
                if (target.length) {
                    e.preventDefault();
                    $('html, body').animate({
                        scrollTop: target.offset().top - 80
                    }, 600, 'swing');
                }
            });
        },

        // =====================================================
        // KARTY PRODUKTÓW - hover overlay
        // =====================================================
        productCardHover: function() {
            $(document).on('mouseenter', '.woocommerce ul.products li.product', function() {
                $(this).find('.button').addClass('rt-btn-visible');
            }).on('mouseleave', '.woocommerce ul.products li.product', function() {
                $(this).find('.button').removeClass('rt-btn-visible');
            });
        },

        // =====================================================
        // WYSZUKIWARKA - enhance
        // =====================================================
        searchBarEnhance: function() {
            var $searchForm = $('.rt-search-bar form, .woocommerce-product-search');
            $searchForm.find('input[type="search"]').attr('placeholder', 'Szukaj części, modelu...');
        },

        // =====================================================
        // COUNTDOWN DO ROTACJI PRODUKTÓW
        // Pokazuje kiedy zmieni się asortyment
        // =====================================================
        rotationCountdown: function() {
            var $counter = $('.rt-rotation-countdown');
            if (!$counter.length) return;

            function updateCountdown() {
                var now = new Date();
                // Następna rotacja o północy co 2 dni
                var dayOfYear = Math.floor((now - new Date(now.getFullYear(), 0, 0)) / 86400000);
                var daysUntilRotation = 2 - (dayOfYear % 2);
                var nextRotation = new Date(now);
                nextRotation.setDate(now.getDate() + daysUntilRotation);
                nextRotation.setHours(0, 0, 0, 0);

                var diff = nextRotation - now;
                var hours   = Math.floor(diff / 3600000);
                var minutes = Math.floor((diff % 3600000) / 60000);

                $counter.find('.rt-countdown-hours').text(String(hours).padStart(2, '0'));
                $counter.find('.rt-countdown-minutes').text(String(minutes).padStart(2, '0'));
            }

            updateCountdown();
            setInterval(updateCountdown, 60000);
        },

        // =====================================================
        // LAZY LOAD - observer dla kart
        // =====================================================
        lazyLoadImages: function() {
            if (!('IntersectionObserver' in window)) return;

            var observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('rt-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('.woocommerce ul.products li.product, .rt-article-card').forEach(function(el) {
                observer.observe(el);
            });
        }
    };

})(jQuery);

/* ═══════════════════════════════════════════════════════════
   RetroTarg Sklep – Modal + AJAX filtr + Ulubione
   Sklep WooCommerce w stylu portalu ogłoszeń
   ═══════════════════════════════════════════════════════════ */
(function($) {
    'use strict';

    window.rtsSklep = {

        favKey: 'rts_fav_ids',
        busy:   false,

        init: function() {
            // Działa na stronie sklepu I na stronie głównej (sekcje nowe/używane)
            var hasShop = document.querySelector('.rt-sklep-archive-wrap');
            var hasCards = document.querySelector('.rts-prod-card');
            if (!hasCards) return;
            this.bindCards();
            this.bindModal();
            this.applyFavs();
            if (hasShop) {
                this.bindFilter();
            }
        },

        /* ── ULUBIONE – tylko baza danych (przez AJAX) ───────── */
        toggleFav: function(pid, btn) {
            pid = parseInt(pid);
            if (!btn) return;
            var ajaxUrl = (typeof retrotarg_vars !== 'undefined') ? retrotarg_vars.ajax_url : '/wp-admin/admin-ajax.php';
            var nonce   = (typeof retrotarg_vars !== 'undefined') ? retrotarg_vars.nonce : '';
            var isActive = btn.classList.contains('is-active');

            // Optymistyczny UI – odwróć stan od razu
            this.setFavState(btn, !isActive);
            var mBtn = document.querySelector('.rts-modal-fav-btn[data-pid="'+pid+'"]');
            if (mBtn) this.setFavState(mBtn, !isActive);

            jQuery.post(ajaxUrl, {
                action: 'rts_toggle_product_fav',
                nonce:  nonce,
                pid:    pid,
            }, function(res) {
                if (!res || !res.success) {
                    // Cofnij jeśli błąd (np. niezalogowany)
                    window.rtsSklep.setFavState(btn, isActive);
                    if (mBtn) window.rtsSklep.setFavState(mBtn, isActive);
                }
            });
        },

        applyFavs: function() {
            // Stan serduszek ustawiany jest po stronie PHP (klasa is-active).
            // Ta metoda tylko synchronizuje po odświeżeniu AJAX siatki.
            // Nic do roboty – PHP już renderuje poprawny stan.
        },

        /* ── KARTY → MODAL ────────────────────────────────── */
        bindCards: function() {
            var self = this;
            document.querySelectorAll('.rts-prod-card').forEach(function(card) {
                card.onclick = function(e) {
                    // Jeśli kliknięto serduszko – nie otwieraj modala (portal sam obsłuży)
                    if (e.target.closest('.rtads-fav-btn')) return;
                    try { self.openModal(JSON.parse(card.dataset.modal)); }
                    catch(err) { console.error(err); }
                };
                card.onkeydown = function(e) {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); card.click(); }
                };
            });
        },

        /* ── MODAL ────────────────────────────────────────── */
        bindModal: function() {
            var self = this;
            var bg   = document.getElementById('rts-modal-bg');
            var cls  = document.getElementById('rts-modal-close');
            if (bg)  bg.addEventListener('click',  function(e) { if (e.target === bg) self.closeModal(); });
            if (cls) cls.addEventListener('click',  function() { self.closeModal(); });
            document.addEventListener('keydown', function(e) { if (e.key === 'Escape') self.closeModal(); });

            // Serduszko w modalu → symuluj kliknięcie serduszka na karcie
            // Portal JS wtedy sam obsługuje AJAX (rtads_toggle_fav) i synchronizuje oba
            document.addEventListener('click', function(e) {
                var modalFav = e.target.closest('#rts-modal-inner .rtads-fav-btn');
                if (!modalFav) return;
                e.stopPropagation();
                var pid = self.currentModalPid;
                if (!pid) return;
                // Znajdź serduszko karty i zasymuluj kliknięcie – portal obsłuży resztę
                var cardFav = document.querySelector('article.rtads-card[data-id="'+pid+'"] .rtads-fav-btn');
                if (cardFav) {
                    // Synchronizuj stan wizualny modalu z kartą natychmiast
                    var willBeActive = !cardFav.classList.contains('is-active');
                    var svg = modalFav.querySelector('svg');
                    if (svg) {
                        svg.setAttribute('fill',   willBeActive ? '#f97316' : 'none');
                        svg.setAttribute('stroke', willBeActive ? '#f97316' : '#9ca3af');
                    }
                    modalFav.classList.toggle('is-active', willBeActive);
                    jQuery(cardFav).trigger('click');
                }
            });
        },

        currentModalPid: null,

        openModal: function(d) {
            var bg    = document.getElementById('rts-modal-bg');
            var inner = document.getElementById('rts-modal-inner');
            if (!bg || !inner) return;
            this.currentModalPid = d.pid;
            inner.innerHTML = this.buildModal(d);
            bg.style.display   = 'flex';
            bg.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            this.bindModalThumbs();
            // "X osób przegląda"
            if (d.watching > 0) {
                var wEl = inner.querySelector('.rts-watching');
                if (wEl) {
                    wEl.style.display = 'inline-flex';
                    var intv = setInterval(function() {
                        var n = inner.querySelector('.rts-watching-num');
                        if (n) n.textContent = Math.floor(2 + Math.random() * 4);
                        else clearInterval(intv);
                    }, 12000);
                }
            }
        },

        closeModal: function() {
            var bg = document.getElementById('rts-modal-bg');
            if (bg) { bg.style.display = 'none'; bg.setAttribute('aria-hidden', 'true'); }
            document.body.style.overflow = '';
        },

        buildModal: function(d) {
            var self = this;

            /* Galeria */
            var gal = '';
            if (d.imgs && d.imgs.length > 0) {
                gal += '<div class="rtads-modal-gallery rts-modal-gallery">';
                gal += '<img class="rtads-modal-main-img" id="rts-main-img" src="'+this.esc(d.imgs[0].large || d.imgs[0].thumb)+'" alt="'+this.esc(d.name)+'" style="transition:opacity .15s">';
                if (d.imgs.length > 1) {
                    gal += '<div class="rtads-modal-thumbs">';
                    d.imgs.forEach(function(img, i) {
                        gal += '<img src="'+self.esc(img.thumb)+'" data-large="'+self.esc(img.large)+'" class="rtads-modal-thumb rts-modal-thumb'+(i===0?' is-active':'')+'" loading="lazy">';
                    });
                    gal += '</div>';
                }
                gal += '</div>';
            } else {
                gal = '<div class="rtads-modal-gallery rts-modal-gallery rts-gal-empty"><span>🔧</span></div>';
            }

            /* Specs – tylko atrybuty które NIE są już w kafelkach (kat/SKU) ani w dedykowanych polach */
            var skipKeys = ['kategoria', 'sku', 'marka', 'czesci_motocyklowe', 'czesc', 'czesci'];
            var specs = '';
            if (d.attrs) Object.keys(d.attrs).forEach(function(k) {
                var kLow = k.toLowerCase();
                var skip = skipKeys.some(function(s) { return kLow.indexOf(s) > -1; });
                if (!skip) specs += self.sRow(k, d.attrs[k]);
            });
            var specsHtml = specs ? '<div class="rtads-modal-specs rts-specs-block">'+specs+'</div>' : '';

            /* Kompatybilność */
            var compat = '';
            if (d.compat && d.compat.length) {
                compat = '<div class="rts-modal-compat"><p class="rts-modal-section-lbl">🏍 Kompatybilność</p><div class="rts-compat-chips">';
                d.compat.forEach(function(m) { compat += '<span class="rt-compat-chip">'+self.esc(m)+'</span>'; });
                compat += '</div></div>';
            }

            /* Opis */
            var descHtml = d.desc ? '<div class="rts-modal-desc"><p class="rts-modal-section-lbl">Opis</p><div class="rts-modal-desc-txt">'+d.desc+'</div></div>' : '';

            /* X osób przegląda */
            var watchHtml = d.watching > 0
                ? '<div class="rts-watching" style="display:none"><span class="rts-watching__dot"></span><span class="rts-watching-num">'+d.watching+'</span> osób przegląda teraz</div>'
                : '';

            /* Info boxy – identyczne jak single-product (mapa/wysyłka/14 dni) */
            var infoBoxes = '<div class="rt-info-boxes rts-info-boxes">'
                + '<div class="rt-ibox"><span class="rt-ibox__icon">📍</span><div class="rt-ibox__body"><a href="https://www.google.com/maps/search/serwis+motocyklowy" target="_blank" rel="noopener" class="rt-ibox__map-link"><div class="rt-ibox__title">Mapa serwisów</div><div class="rt-ibox__sub">Znajdź serwis w pobliżu</div></a></div></div>'
                + '<div class="rt-ibox"><span class="rt-ibox__icon">📦</span><div class="rt-ibox__body"><div class="rt-ibox__title">Wysyłka 24h</div><div class="rt-ibox__sub">Kurier / Paczkomat</div></div></div>'
                + '<div class="rt-ibox"><span class="rt-ibox__icon">↩️</span><div class="rt-ibox__body"><div class="rt-ibox__title">14 dni zwrotu</div><div class="rt-ibox__sub">Bez pytań</div></div></div>'
                + '</div>';

            /* Przyciski – tylko Dodaj do koszyka, bez "Zobacz stronę" */
            var cartBtn = d.in_stock
                ? '<a href="'+this.esc(d.add_url)+'" class="rtads-btn rtads-btn--primary rts-cart-btn" style="background:#16a34a;border-color:#16a34a;width:100%">🛒 '+this.esc(d.add_text || 'Dodaj do koszyka')+'</a>'
                : '<span class="rtads-btn rts-cart-btn" style="background:#6b7280;cursor:not-allowed;opacity:.7;width:100%">Brak w magazynie</span>';

            /* Stock badge */
            var stockBadge = d.in_stock
                ? '<span class="rts-stock rts-stock--in">✓ Dostępny</span>'
                : '<span class="rts-stock rts-stock--out">✗ Brak w magazynie</span>';

            /* Serduszko modalu – data-id jak portal, bez data-pid */
            var favFill   = d.is_fav ? '#f97316' : 'none';
            var favStroke = d.is_fav ? '#f97316' : 'currentColor';
            var favBtn = '<button type="button" class="rtads-fav-btn'+(d.is_fav?' is-active':'')+'" data-id="'+d.pid+'" aria-label="Ulubione">'
                + '<svg viewBox="0 0 24 24" width="22" height="22" fill="'+favFill+'" stroke="'+favStroke+'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
                + '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg></button>';

            /* Kafelki SKU + Kategoria */
            var metaTiles = '';
            if (d.cat || d.sku) {
                metaTiles = '<div class="rt-meta-tiles rts-modal-tiles">';
                if (d.cat) {
                    var catVal = d.cat_url
                        ? '<a href="'+this.esc(d.cat_url)+'" class="rt-meta-tile__link">'+this.esc(d.cat)+'</a>'
                        : this.esc(d.cat);
                    metaTiles += '<div class="rt-meta-tile"><div class="rt-meta-tile__label">Kategoria</div><div class="rt-meta-tile__value">'+catVal+'</div></div>';
                }
                if (d.sku) metaTiles += '<div class="rt-meta-tile"><div class="rt-meta-tile__label">SKU</div><div class="rt-meta-tile__value">'+this.esc(d.sku)+'</div></div>';
                metaTiles += '</div>';
            }

            return '<div class="rts-modal-inner-wrap">'
                + gal
                + '<div class="rtads-modal-info rts-modal-info">'
                    + '<div class="rtads-modal-header">'
                        + '<h2 class="rtads-modal-title">'+this.esc(d.name)+'</h2>'
                        + favBtn
                    + '</div>'
                    + '<div class="rts-price-row">'
                        + '<div class="rts-modal-price-val">'+d.price_html+'</div>'
                        + stockBadge
                    + '</div>'
                    + watchHtml
                    + '<div class="rts-modal-btns">'+cartBtn+'</div>'
                    + infoBoxes
                    + metaTiles
                    + specsHtml
                    + compat
                    + descHtml
                + '</div>'
            + '</div>';
        },

        sRow: function(l, v) {
            return '<div class="rtads-modal-spec"><span class="rtads-modal-spec__lbl">'+this.esc(l)+'</span><span class="rtads-modal-spec__val">'+this.esc(v)+'</span></div>';
        },

        esc: function(s) {
            var d = document.createElement('div');
            d.appendChild(document.createTextNode(s || ''));
            return d.innerHTML;
        },

        bindModalThumbs: function() {
            document.querySelectorAll('.rts-modal-thumb').forEach(function(t) {
                t.addEventListener('click', function() {
                    var large = t.dataset.large;
                    if (!large) return;
                    var main = document.getElementById('rts-main-img');
                    if (main) { main.style.opacity='0'; setTimeout(function(){ main.src=large; main.style.opacity='1'; }, 150); }
                    document.querySelectorAll('.rts-modal-thumb').forEach(function(x){ x.classList.remove('is-active'); });
                    t.classList.add('is-active');
                });
            });
        },

        /* ── FILTR AJAX ───────────────────────────────────── */
        bindFilter: function() {
            var self = this;
            var btn  = document.getElementById('rts-szukaj-btn');
            var rst  = document.getElementById('rts-reset-btn');
            var sort = document.getElementById('rts-sortuj');
            var srch = document.getElementById('rts-szukaj');

            if (btn)  btn.addEventListener('click',  function() { self.doFilter(1); });
            if (rst)  rst.addEventListener('click',  function() { self.resetFilter(); });
            if (sort) sort.addEventListener('change', function() { self.doFilter(1); });
            if (srch) srch.addEventListener('keydown', function(e) { if (e.key === 'Enter') self.doFilter(1); });

            // Kliknięcia paginacji (delegacja)
            document.addEventListener('click', function(e) {
                var pgBtn = e.target.closest('#rts-pagination .page-numbers');
                if (pgBtn && !pgBtn.classList.contains('current')) {
                    e.preventDefault();
                    var href = pgBtn.href || '';
                    var match = href.match(/\/page\/(\d+)/);
                    var p = match ? parseInt(match[1]) : 1;
                    if (pgBtn.classList.contains('prev')) p = Math.max(1, self.currentPage - 1);
                    if (pgBtn.classList.contains('next')) p = self.currentPage + 1;
                    self.doFilter(p);
                }
            });
        },

        currentPage: 1,

        getFilterData: function(page) {
            var g = function(id) { var e = document.getElementById(id); return e ? e.value : ''; };
            var c = function(id) { var e = document.getElementById(id); return e && e.checked ? 1 : 0; };
            return {
                action:      'rts_ajax_filter',
                nonce:       (typeof retrotarg_vars !== 'undefined') ? retrotarg_vars.nonce : '',
                szukaj:      g('rts-szukaj'),
                filter_attr: g('rts-tag'),        // atrybut pa_czesci_motocyklowe = Kategoria
                kategoria:   g('rts-kategoria'),  // kategoria WooCommerce = Marka
                cena_od:     g('rts-cena-od'),
                cena_do:     g('rts-cena-do'),
                instock:     c('rts-instock'),
                onsale:      c('rts-onsale'),
                sortuj:      g('rts-sortuj'),
                page:        page || 1,
            };
        },

        doFilter: function(page) {
            if (this.busy) return;
            this.busy = true;
            this.currentPage = page || 1;
            var self  = this;
            var grid  = document.getElementById('rts-grid');
            var pag   = document.getElementById('rts-pagination');
            var count = document.getElementById('rts-count');
            var ajaxUrl = (typeof retrotarg_vars !== 'undefined') ? retrotarg_vars.ajax_url : '/wp-admin/admin-ajax.php';
            if (grid) { grid.style.opacity = '0.4'; grid.style.pointerEvents = 'none'; }

            jQuery.post(ajaxUrl, this.getFilterData(page), function(res) {
                self.busy = false;
                if (grid) { grid.style.opacity = '1'; grid.style.pointerEvents = ''; }
                if (!res.success) return;
                if (grid)  grid.innerHTML  = res.data.html;
                if (pag)   pag.innerHTML   = res.data.pag;
                if (count) count.textContent = res.data.count + ' części';
                self.applyFavs();
                self.bindCards();
                var wrap = document.querySelector('.rt-sklep-archive-wrap');
                if (wrap) wrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        },

        resetFilter: function() {
            ['rts-szukaj','rts-tag','rts-kategoria','rts-cena-od','rts-cena-do'].forEach(function(id) {
                var e = document.getElementById(id); if (e) e.value = '';
            });
            ['rts-instock','rts-onsale'].forEach(function(id) {
                var e = document.getElementById(id); if (e) e.checked = false;
            });
            var s = document.getElementById('rts-sortuj'); if (s) s.value = 'date';
            this.doFilter(1);
        },
    };

    $(document).ready(function() { window.rtsSklep.init(); });

})(jQuery);
