=== Catering Menu Manager ===
Contributors: andrusi4ka
Tags: catering, menu, restaurant, food, wpforms
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Catering menus with dishes, prices, allergens and online ordering through WPForms. No WooCommerce needed.

== Description ==

Catering Menu Manager adds a "Cateringmeny" menu to the admin where a catering business keeps its dishes and menus and shows them anywhere with `[catering_menu id="1"]`.

* Spreadsheet-like editing of dishes: name, description (rich text editor), price, unit, allergens, labels; drag & drop order; search across the whole menu; paste rows from Excel.
* Categories and subcategories; a dish can be used in several menus.
* Prices per person, piece, portion or kilo, fixed price, "from" price, price on request, child prices, shared price groups and menu-specific prices.
* Bulk price changes in kroner or percent, scheduled price changes and a price history showing who changed what.
* Seasonal menus and dishes, hidden dishes, preview before publishing, print / PDF.
* Front end: search, category and diet filters, allergen filter, direct links to dishes and categories, three layouts, colours and fonts from the settings, schema.org Menu data.
* Optional ordering per menu: the guest picks dishes, number of persons, add-ons, date, time and delivery or pickup and sees an estimated total. The order is sent with a WPForms form; the shop receives it by e-mail.
* Order rules: minimum persons and order amount, lead time, closed weekdays, holidays, delivery and pickup times, delivery fee, volume discounts. Prices and rules are checked again on the server.
* A "Menyansvarlig" role for staff who should only manage the menu.
* Ready for translation (text domain `catering-menu-manager`) and WPML String Translation.

== Installation ==

1. Download `catering-menu-manager.zip` from the latest release on GitHub.
2. Plugins → Add New → Upload Plugin, choose the zip and activate.
3. Go to Cateringmeny → Innstillinger, then add categories, dishes and a menu.

== Updates ==

New versions are published as GitHub releases and show up under Plugins like any other update.

== Uninstall ==

Deleting the plugin (Plugins → Delete) removes all its data: dishes, categories, menus, prices, price history, settings and the "Menyansvarlig" role. Orders already sent stay in WPForms → Entries.

== Changelog ==

= 1.0.0 =
* First release.
