# Catering Menu Manager

WordPress plugin for catering businesses: dishes, menus, prices and allergens, with optional ordering through WPForms. No WooCommerce needed.

By [Relevant AS](https://relevant.no).

## Install

Download `catering-menu-manager.zip` from the [latest release](https://github.com/Andrusi4ka/Catering-Menu-Manager/releases/latest) and upload it under **Plugins → Add New → Upload Plugin**.

Show a menu with the shortcode `[catering_menu id="1"]`.

## Updates

Sites with the plugin get new versions from this repository's releases through the normal WordPress update screen ([Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker), in `vendor/`). A copy that is a git working copy (has a `.git` folder) is never offered updates.

## Releasing

1. Raise the version in `catering-menu-manager.php` (`Version:` and `CMM_VERSION`) and in `readme.txt` (`Stable tag:`), and add a changelog entry.
2. Commit, then push a tag `vX.Y.Z`. The *Release* workflow checks that the versions match, builds `catering-menu-manager.zip` and publishes the release.

## License

GPL-2.0-or-later. Bundled: Pickr 1.9.1 (MIT), Plugin Update Checker 5.7 (MIT).
