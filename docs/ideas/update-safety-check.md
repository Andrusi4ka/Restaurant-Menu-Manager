# Idea: update safety check (site snapshot + compatibility report)

Status: **idea only, not started.** Agreed with the owner on 2026-12-03 after v1.8.0.
Nothing in this file is implemented yet. Ask the owner before building any part of it
(the owner's rule: ideas are discussion; code only after an explicit go-ahead).

## The problem

The owner runs the plugin on several sites (a local copy, a live client site) and
updates it from GitHub releases, sometimes weeks later or from another computer.
Before updating, they want to know: **will this version break anything on my site?**
For example:

- a setting was renamed, removed or merged, so its saved value is silently dropped;
- a value that used to be allowed is now rejected by the sanitizer and falls back to
  the default (a list option removed, a limit lowered, a unit no longer accepted);
- a shortcode or a shortcode attribute used on a page no longer exists;
- something the settings point to is gone (the WPForms order form, its order field,
  the cart page, an image id).

## The key point

A file alone cannot answer "will it break". The answer comes from **running the new
version of the plugin against a snapshot of the site**. So the idea has two halves:

1. a **snapshot file** made on the site (what is configured and how it is used);
2. a **check** run by the new version against that snapshot, producing a report.

## Part 1: the site snapshot (JSON)

An extended export, made in Settings → Maintenance (next to the existing backup).
Suggested shape:

```json
{
  "format": "restaurant-menu-manager-snapshot",
  "format_version": 1,
  "plugin_version": "1.8.0",
  "made_at": "2026-12-03T12:00:00+01:00",
  "wp_version": "6.x", "php_version": "8.3", "theme": "woodmart-child",
  "options": {
    "cmm_settings": { "...": "the saved option, raw (get_option), not merged with defaults" },
    "cmm_texts":    { "...": "..." },
    "cmm_db_version": "..."
  },
  "shortcodes_in_use": [
    { "post_id": 1986, "post_type": "page", "tag": "cmm_menu", "atts": { "id": "12", "layout": "grid" } }
  ],
  "references": {
    "order_form_id": 2046, "order_form_exists": true, "order_field_exists": true,
    "cart_page_id": 0, "image_ids": [123, 456], "image_ids_missing": []
  },
  "content_counts": { "menus": 5, "categories": 20, "dishes": 80 }
}
```

Notes for whoever builds it:

- Store the **raw** saved option (`get_option( 'cmm_settings' )`), not `cmm_settings()`.
  `cmm_settings()` merges with `cmm_default_settings()`, which hides what was really saved.
- Shortcodes: scan published posts/pages (and WPBakery content, see
  `class-cmm-wpbakery.php`) for every tag in `cmm_shortcodes()` plus the old names
  (`catalog_commerce`, `catering_menu`, see `CMM_Frontend::register_assets()`),
  with `get_shortcode_regex()` + `shortcode_parse_atts()`.
- Do not put personal data in it (order requests, emails, client names). It is meant
  to be shared with a developer or an AI agent. The database tables (dishes, menus)
  are already covered by the existing backup ZIP (`CMM_Backup`, Maintenance → Backup);
  the snapshot only needs counts, not the content.
- The existing pieces to reuse: `CMM_Backup` (export/import, format + version
  constants, Maintenance tab), `CMM_Install::maybe_upgrade()` / `cmm_db_version`.

## Part 2: the check (report)

Run by the **new** version (in the admin, or in tests, or by a CLI script in `tools/`).
For each part of the snapshot:

1. **Settings round trip.** Feed the saved `cmm_settings` through the new version's
   saving (`CMM_Admin::handle_save_settings()` logic: it sanitizes every key from the
   POST array `s[...]`) and compare the result with the input, key by key:
   - same value: fine;
   - key missing from the result: **removed / renamed** (unless a migration maps it);
   - different value: **changed by the sanitizer** (show old → new);
   - new keys: new settings, they take their defaults (informational).

   Practical detail: `handle_save_settings()` reads `$_POST['s']`, checks a nonce and
   redirects. Best to first extract its body into a pure function, e.g.
   `CMM_Admin::sanitize_settings( array $in, array $old ): array`, and make the handler
   call it. Then the check (and the tests) call the pure function directly.
   Watch out: some keys are only saved by their own tab or only when present in the
   form (checkboxes save `0` when missing). The round trip must build the input the
   way the settings form would post it (checkbox keys present = on).

2. **Shortcodes.** Every `shortcodes_in_use` tag must exist in the new
   `cmm_shortcodes()` (or be a kept alias), and every attribute must still be read
   by its handler. Simplest: render each one once (`do_shortcode`) and fail on PHP
   notices / empty output; plus a list of known attributes per shortcode if one is
   added to `cmm_shortcodes()`.

3. **References.** The WPForms form and its order field still exist
   (`CMM_WPForms::order_form()`), the cart page exists, image ids still exist.

Report: three groups, in the owner's language (Ukrainian in the admin):
"stays the same" / "will change (old → new)" / "will break (why)".

## Part 3 (the most valuable): the owner's snapshot in the automated tests

Put the owner's real snapshot (anonymised) in `tests/fixtures/snapshots/` and add a
PHPUnit test that, for every snapshot file:

- runs the settings round trip and asserts **no key is lost or changed**
  (an intended change must be listed in the test as an expected migration);
- renders each shortcode in use with those settings and asserts no PHP warnings and
  non-empty output;
- loads the snapshot's `cmm_texts`.

Then every release checks the owner's sites before it is published: the CI is red and
the tag does not produce a release if an update would break them. The owner learns
about it before updating, not after. Good first fixtures: the local Creativity.local
settings (the "sheet" design, see `_backups/cmm-settings_2026-12-03_before-sheet-design.json`
on the owner's machine) and the live site's settings once the owner exports them.

## Migrations (needed together with the check)

When a setting is renamed or merged on purpose, the check must not call it "broken".
Add a settings schema version (e.g. `cmm_settings_version` option) and a list of
migrations run once in `CMM_Install::maybe_upgrade()`: old key → new key / value map.
The report then says "moved" instead of "lost", and the snapshot test applies the
same migrations before comparing.

## Not covered (be honest in the report)

- Pixel-level look: CSS changes can move things by a few pixels without any setting
  changing. Possible later: Playwright screenshots before/after on a local copy
  (the owner already has Playwright set up for wp-swiper, see `tests/browser` there).
- Other plugins and the theme (WoodMart, WPForms) changing on their own.

## Suggested order

1. Extract `sanitize_settings()` from `handle_save_settings()` (no behaviour change, tests stay green).
2. Snapshot export in Maintenance.
3. Snapshot fixtures + the round-trip/render test in PHPUnit (CI).
4. The admin report (upload a snapshot → see the three groups).
5. Settings schema version + migrations, when the first rename happens.
