# Restaurant Menu Manager

WordPress plugin for restaurants, cafés and catering: dishes, menus, prices and allergens, with optional ordering through WPForms. No WooCommerce needed.

By [Relevant AS](https://relevant.no).

## Install

Download `restaurant-menu-manager.zip` from the [latest release](https://github.com/Andrusi4ka/Restaurant-Menu-Manager/releases/latest) and upload it under **Plugins → Add New → Upload Plugin**.

Show a menu with the shortcode `[catalog_commerce id="1"]` (also `[cmm_menu menu="1"]`; the old `[catering_menu]` still works).

Its parts can also be put on a page one by one, e.g. the search in the header and the categories in a sidebar: `[cmm_dishes]`, `[cmm_dish]`, `[cmm_search]`, `[cmm_categories]`, `[cmm_filters]`, `[cmm_menus]`, `[cmm_menu_price]`. The parts on one page work together (another set on the same page: `group="name"`). Their options are listed under **Settings → Shortcodes** (`cmm_shortcodes()` in `includes/helpers/features.php`).

## Updates

Sites with the plugin get new versions from this repository's releases through the normal WordPress update screen ([Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker), in `vendor/`). A copy that is a git working copy (has a `.git` folder) is never offered updates.

## Designs

The look of the menu on the website is chosen under **Settings → Appearance**. A design is a stylesheet in `assets/designs/{key}.css` for the same HTML; the menu's wrapper gets the class `cmm-design-{key}`. The colours, fonts and layouts (list, cards, compact) from the settings apply to every design. To add one, create the stylesheet and add it to `cmm_designs()` in `includes/helpers/core.php` (or from elsewhere with the `cmm_designs` filter).

## Languages

The texts in the code are English. Translations are in `languages/`: Norwegian Bokmål (`nb_NO`) and Ukrainian (`uk`). Under **Settings → Language** the admin and the website each get "As in the system" (the user's profile language in the admin, the site language on the website) or a fixed language.

After changing or adding texts in the code, update the translation files:

```
php tools/make-languages.php <path to a WordPress install>
```

It rewrites the `.pot`, adds new texts to each `.po` (and lists the untranslated ones), and compiles the `.mo` files. For a new language, copy the `.pot` to `restaurant-menu-manager-{locale}.po`, set the `Language` and `Plural-Forms` headers, translate and run the script: the language then appears in the settings.

## Code structure

- `restaurant-menu-manager.php` loads the classes in `includes/`.
- A large class keeps only its hooks and shared helpers; its parts are traits in a folder of the same name, one topic per file:
  - `includes/admin/`: the admin pages, the Settings tabs, the fields, saving the settings;
  - `includes/frontend/`: the shortcodes, the menu, the dish cards, the looks;
  - `includes/db/`: categories, dishes, menus, price history;
  - `includes/cart/`: the panel, the icon, the order.
  The methods are called as before (`CMM_Admin::…`, `self::…`).
- `includes/helpers.php` loads the helper functions in `includes/helpers/` (one topic per file). The default settings are in `includes/helpers/defaults/`, one part per file.
- The big scripts and stylesheets are built from their parts in `src/`, one topic per part:
  - `src/js/admin/` builds `assets/admin.js`;
  - `src/js/admin-cart/` builds `assets/admin-cart.js`;
  - `src/js/front/` builds `assets/front.js`;
  - `src/js/cart/` builds `assets/cart.js`;
  - `src/css/admin/` builds `assets/admin.css`;
  - `src/css/classic/` builds `assets/designs/classic.css`.

  The parts are joined in the order of their names (`01-…`, `02-…`), as they are; nothing is added. A part is a piece of its file, so the first part of a script opens its function and the last part closes it.
- Edit the parts, never the built files. Then run `php tools/build-assets.php` (or `composer build`) and commit both.
- `php tools/build-assets.php --check` and the tests (`AssetsTest`) fail when a built file is not up to date. The release does the same check.
- `src/` is not in the plugin's zip.

## Tests and code checks

The tests run the plugin inside WordPress (the WordPress test suite) on a database of their own, `rmm_tests` by default – the suite empties it on every run, so never give it a site's database. Settings: `tests/wp-tests-config.php` (each value can come from the environment: `WP_CORE_DIR`, `RMM_TESTS_DB_NAME`, `RMM_TESTS_DB_USER`, `RMM_TESTS_DB_PASSWORD`, `RMM_TESTS_DB_HOST`).

Once:

```
composer install                                    # PHPUnit, PHPCS, PHPStan → tools/vendor
php tools/get-wp-tests.php <path to a WordPress install>   # the WordPress test library → tools/wp-tests-lib
```

Then:

```
tools/vendor/bin/phpunit                            # the tests
php -d extension=pcov -d pcov.enabled=1 tools/vendor/bin/phpunit --coverage-text   # with coverage (PCOV or Xdebug)
tools/vendor/bin/phpcs                              # security rules of WordPress (phpcs.xml.dist)
tools/vendor/bin/phpstan analyse --memory-limit=2G  # static analysis (phpstan.neon.dist)
```

None of this is in the installable zip.

## Releasing

1. Raise the version in `restaurant-menu-manager.php` (`Version:` and `CMM_VERSION`) and in `readme.txt` (`Stable tag:`), and add a changelog entry.
2. Commit, then push a tag `vX.Y.Z`. The *Release* workflow checks that the versions match, builds `restaurant-menu-manager.zip` and publishes the release.

## Ideas (not built yet)

- [Update safety check](docs/ideas/update-safety-check.md): a snapshot of a site's settings and shortcodes, checked by a new version before updating (report + the owner's snapshots in the tests).

## License

GPL-2.0-or-later. Bundled: Pickr 1.9.1 (MIT), Plugin Update Checker 5.7 (MIT).
