# RetroTarg Child Theme

## Instalacja

1. Spakuj folder `retrotarg-child` do pliku ZIP
2. W WordPress: **Wygląd → Motywy → Dodaj nowy → Wyślij motyw**
3. Aktywuj **RetroTarg Child**
4. Gotowe!

## Strona główna

Ustaw stronę główną w **Ustawienia → Czytanie → Strona statyczna** i wybierz dowolną stronę — motyw automatycznie użyje `front-page.php`.

Alternatywnie możesz dodać shortcodes w edytorze:
```
[rt_rotated_new limit="8" title="Nowe Części"]
[rt_rotated_used limit="8" title="Używane Części"]
```

## Rotacja produktów

Produkty zmieniają się automatycznie **co 2 dni** bez żadnej konfiguracji.
- Bazuje na numerze dnia roku
- Zmiana o północy
- Cofnie się do początku jeśli produktów zabraknie

## Kolory (zmiana w Customizer)

**Wygląd → Dostosuj → RetroTarg – Ustawienia**
- Kolor akcentu (domyślnie złoty #8B6914)
- Tytuł Hero
- Podtytuł Hero

## Struktura plików

```
retrotarg-child/
├── style.css              ← rejestracja child theme
├── functions.php          ← logika, enqueue, shortcodes
├── front-page.php         ← strona główna
├── assets/
│   ├── css/retrotarg.css  ← wszystkie style
│   └── js/retrotarg.js    ← interakcje JS
└── woocommerce/
    └── content-product.php ← karta produktu
```

## Integracja z portalem ogłoszeniowym

W `functions.php` są przygotowane hooki dla przyszłej integracji.
Portal ogłoszeń może używać shortcode `[rt_rotated_used]` lub dodawać własne sekcje przez:
```php
add_action('retrotarg_after_products', 'portal_listings_section');
```
