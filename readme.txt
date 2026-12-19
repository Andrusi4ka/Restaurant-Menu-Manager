=== Restaurant Menu Manager ===
Contributors: andrusi4ka
Tags: catering, menu, restaurant, food, wpforms
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Catering menus with dishes, prices, allergens and online ordering through WPForms. No WooCommerce needed.

== Description ==

Restaurant Menu Manager adds a "Menu Manager" menu to the admin where a catering business or café keeps its dishes and menus and shows them anywhere with `[catalog_commerce id="1"]` (the old `[catering_menu]` still works).

* Dishes in a clear table (drag & drop order, search across the whole menu); each dish is created and edited in one window: name, category, price, photo, description (rich text editor), ingredients, diet, the 14 EU allergens and the menus it is in.
* Categories and subcategories with an image; a dish can be used in several menus.
* Prices per person, piece, portion or kilo, price on request and menu-specific prices; complex menus with a fixed price per person, or one the customer puts together (the price of the number of dishes chosen).
* Bulk price changes in kroner or percent, with “Undo the last change”.
* Hidden dishes, preview before publishing, print / PDF.
* Front end: search, category and diet filters, allergen filter, direct links to dishes and categories, cards in a grid or a list, a dish window, colours, fonts and the look of every part from Settings → Appearance (with a live preview), schema.org Menu data.
* Optional ordering per menu: the guest picks dishes and the number of persons and sees an estimated total. "Continue to order" opens the page with the shop's own WPForms form, where the list of dishes is filled in; date, delivery and contact details are fields of that form. The shop receives the order by the form's e-mail. Set-up, once: in WPForms give a field (e.g. Paragraph Text "Order") the smart tag {cmm_order_summary} ("Menu: order summary") as its default value and put the form on a page – the plugin finds the form and the page itself.
* Prices are checked again on the server when the form is sent.
* A "Menu manager" role for staff who should only manage the menu (uploads limited to real images).
* English, Norwegian (Bokmål) and Ukrainian; the language of the admin and of the website can each be chosen under Settings. Ready for more translations (text domain `restaurant-menu-manager`) and WPML String Translation.

Reports to Relevant: once a day, and when one of Relevant's plugins is installed, updated, switched on or off or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also what the plugin says of itself: its description, author, requirements, latest changes and the pictures of its README. This is how Relevant knows where a fix is needed. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.

== Installation ==

1. Download `restaurant-menu-manager.zip` from the latest release on GitHub.
2. Plugins → Add New → Upload Plugin, choose the zip and activate.
3. Go to Menu Manager → Settings, then add categories, dishes and a menu.

== Updates ==

New versions are published as GitHub releases and show up under Plugins like any other update.

== Uninstall ==

Deleting the plugin (Plugins → Delete) removes all its data: dishes, categories, menus, prices, settings and the "Menu manager" role. Orders already sent stay in WPForms → Entries.

== Credits ==

The icons for the menu tabs (Settings → Appearance → Choosing a menu → Style of the menu choice tabs → Image → Icon) are Font Awesome Free icons by Fonticons, Inc. (https://fontawesome.com), licensed under CC BY 4.0 (https://creativecommons.org/licenses/by/4.0/). They are kept in assets/icons/fa-icons.json, made with tools/build-fa-icons.php.

== Changelog ==

= 2.1.0 =
* Reports to Relevant: the site tells Relevant AS which version of Restaurant Menu Manager it has and when it is installed, updated, switched on or off or deleted, so Relevant knows where an update is needed, and can update it from afar. No names, dishes or orders are sent; what is sent is listed in the plugin's description. The menus work as before.
* Updates: the site reads one small file of the latest release instead of asking GitHub's API, which allows few requests from one server. No more "Could not determine if updates are available" (HTTP status code: 403) where many sites or plugins share a server. This update itself may still meet it once: try again an hour later.

= 2.0.0 =
* Appearance, reworked: every part (Choosing a menu, Choosing a category, the category pictures, Category, Filters, Search, Dish cards, Dish window, Complex menu) has one Style card with the tab Block first, as the menu choice – no more style switches. What was set is kept.
* The tabs row of the settings and the preview bar with the device buttons stay at the top while scrolling.
* Buttons (Basics → Buttons): an icon or your own picture before the text, in its own tab next to Style of the button.
* Complex menu: the presets and the side of the menu and the category, its own Style cards and a Block for its dish cards.
* Dish window: Behaviour (a click on a dish opens it in the window) moved here, the close button is a checkbox in the tab Button.
* Cart: the settings of the order button are always shown, also without a connected form; its width on each screen.
* WPBakery: the tab Restaurant menu with the elements Choosing a menu, Menu (all or the parts chosen), Search, Choosing a category, Categories (the parts or the dishes of a category), Filters and Complex menu, each with its CSS class. The old element Catalog stays for the pages that use it. New shortcode [cmm_complex].
* Faster pages: the settings are read once and the plugin's tables once per request.
* Fixed: after an update from an old version (1.12), saving the settings unchanged added a number ornament over the name of a complex menu; WPBakery 9.2 no longer reports the elements' defaults as deprecated.

= 1.17.1 =
* The focus point of the pictures (1.17.0) is removed: the pictures of the categories and menus are always cut round their centre, as before. The sharper pictures and the names in WPBakery stay.

= 1.17.0 =
* Focus point of the picture of a category or a menu (its window, under the picture): click or drag to the part that should stay in view when the picture is cut to its proportions. The frame shows what is seen on a computer; each screen gets its own place. It is used on the picture buttons too. Not set: the centre, as before.
* Sharper pictures of categories and menus: a wide picture in an upright frame was loaded too small and looked blurred; the browser now gets a file large enough for the part that is seen.
* WPBakery (backend editor): under each element with a shortcode of the plugin, what it shows – the names of its menus, categories and dishes, and a note when a number does not exist or is not shown on the website. Nothing is added to the page itself.

= 1.16.0 =
* Appearance → Choosing a menu → Style of the menu choice tabs → Block: two states – normal (in its place on the page) and fixed (while it stays at the top as the page scrolls) – each with its margin, border, padding and corners on each screen, background, border and shadow. What is empty in fixed is as in normal, shown greyed; nothing set there: as before.

= 1.15.0 =
* Appearance → Choosing a menu → Style of the menu choice tabs: the tab Block is now the block round all the tabs – margin, border, padding and corners on each screen, background, border and shadow. With a background it is also the bar that stays at the top while scrolling. Empty: as before.
* What was in Block (the frame, colours and shadow of each tab in each state) is in the new tab One tab; what was set is kept.

= 1.14.0 =
* The menu choice stays at the top while scrolling also with [cmm_menus menus="…"], and as tabs in a block of its own (WPBakery, Elementor): a copy of the tabs stays there while the dishes are on the screen.
* Choosing a menu and Choosing a category → Behaviour: Space after scrolling – where the page stops after a click that scrolls, on each screen; the buttons do not move. The page stops at the name of the menu or category when it stands over the dishes with its own shortcode ([cmm_menu_info show="name"], [cmm_category show="name"]), so the name is seen.
* Shortcodes that do not fit together on a page (menu buttons without dishes, buttons that filter while each menu has a block of its own, a menu that does not exist): an administrator gets a note with the shortcode to use and the ids of the menus. Visitors see nothing of it.
* Settings → Shortcodes: “Several menus on one page” – buttons that filter or buttons that scroll, also in the Reference; the categories that are in no menu are listed too, with what is missing.
* The names of the menus, the categories and the complex menu can be up to 200 px (80 before).

= 1.13.0 =
* Appearance → Menu: presets with small pictures – Classic, Photo at the side (the menu's photo in a column of its own, at the left or the right of the dishes) and Name above the photo (the name and the description over the two columns); on a phone one under the other. They work for one menu and for all the menus together.
* Appearance → Menu: Style of the menu in tabs – Block, Photo, Name, Description; the block and the photo without a switch (what is set is used, empty: as now). The photo can stand over the top edge of the block, as a category's.
* Appearance → Choosing a menu: Style of the menu choice tabs and Style of the menu choice pictures in tabs, their style in the tab Block without a switch.
* Menu tabs: Image – the picture of each menu or one icon on every tab (Font Awesome Free icons, chosen in a window with a search), at the left or the right of the name, its size, corners and padding on each screen, its background (the icon its colour too) in each state.

= 1.12.0 =
* Settings → Appearance reworked: a live preview, one design for every part (Basics, buttons, search, choosing a menu or a category, categories, dish cards with presets for the grid and the list, the dish window, the complex menu, the cart and its icon), and each setting on the computer, the tablet and the phone.
* Menu cards with the menu's picture; the card of the menu shown below is marked.
* Settings: Shortcodes, Connecting to the website and Maintenance (backup, restore, reset) in sections of their own; Save settings is greyed out until something changes; the theme colours of Woodmart can be chosen.
* Removed, as they were not used: dish markers (labels), “from” prices, children's prices, minimum quantities, price groups, scheduled prices, price history, add-ons, recommendations, the season of menus and dishes, and the minimum order amount and volume discounts. What was saved for them is left out; everything else carries over.
* After an update the page caches are emptied (WP Fastest Cache, WP Rocket, W3 Total Cache, WP Super Cache, LiteSpeed Cache), so the pages get the new styles and scripts at once.
* Code split into small files, duplicates and dead code removed, more tests.
= 1.11.1 =
* Phones: the cart (window or side panel) and its order form with less space around them, so the dishes and the fields get the width.

= 1.11.0 =
* A complex menu the customer puts together: Menus → the menu → Complex → “Choice of dishes” (one line per number of dishes and its price per person, e.g. “7 = 440”). Each dish gets “Choose”, the number chosen and its price show by “Add the menu”, the cart and the order list the dishes chosen; the server checks them.
* [cmm_menus menus="1,2"]: the cards of these menus only (sub-menus too), without “All”; a click goes down to the menu on the same page.
* The buttons that copied one look into another (category pictures, category and filter buttons, complex menu as a category) are removed: each keeps its own settings.
* Phones: the name and description of a block keep the space of the dishes from its sides, long names break, a block without a picture keeps no room for one, the picture buttons have a space at the sides.
* Appearance → Fonts: the base size on each screen.

= 1.10.0 =
* Appearance → Complex menu → “As a category”: the menu in one block like a category – its picture, name and description over the dishes, the price and “Add the menu” inside the block – with its own settings (picture, name, description, block, fonts) and “Copy from the categories”.
* The dish window of a complex menu: no “Cart” button (its dishes are not ordered one by one).
* Maintenance: “Download only the dishes” – a backup without the settings and texts, so restoring it does not change the look; “Keep the settings and texts of this website” when restoring any backup; the block explains what each button saves and replaces.
* The notes only an administrator sees on the website (preview, ordering without a form, a wrong shortcode): pop-ups in the top left corner instead of inside the menu.
* Ordering → Cart buttons: the short message after “Add” can be turned off.

= 1.9.0 =
* Full backup: the texts (Settings → Texts) are in it too and are restored with it.
* Restoring a backup: the order form and the cart page are taken over only when the same ones are on this website (same id and title, or the same title); otherwise the ones chosen here stay and a note says so.

= 1.8.0 =
* Dish cards → the line between the name and the price: at the bottom, in the middle or at the top of the name.
* Settings: leaving the page with changes not saved asks first.
* The headings font “as on the website”: prices, labels on the pictures and the other texts set to the headings font take the theme’s headings font.
* The order form in the cart keeps its own WPForms style (button colour, fields).
* The close buttons of the dish window and the cart: the plugin’s own focus ring for the keyboard instead of the theme’s dotted one.

= 1.7.0 =
* Ordering on the website → Look of the cart: the panel or window (side, width on each screen, background, the page under it, margin, border, padding, corners, shadow), the title and the close button, the lines of the dishes (line between them, photo size and corners, price colour, the − + buttons), the total and the bottom, and fonts for the title, dish names, prices and the total.
* Typography → Price: its own colour; a menu’s fixed price now takes the price font too.
* The label on the category pictures takes the font of the category name, with Font-style.
* Fix: one column (list) and Auto (grid) can be chosen on a tablet and a phone when the computer has another number.

= 1.6.1 =
* Dish cards → the dots between the name and the price (Restaurant menu): their kind (dotted, dashed, solid), width and colour; on a phone the price stays in the row of the name.
* Fix: a margin under the dish cards no longer moves “Add” away from the text.

= 1.6.0 =
* Appearance → Categories → Block: the block of each category – margin (the space between the categories), border, padding, corners on each screen, background, border colour, shadow and a thin inner line (a sheet with a double frame).
* The picture of a category can go over the top edge of its block (a round plate cut into the sheet), on each screen; it no longer depends on the dishes' photos.
* Over the name of a category: its number between two diamonds and lines (◆ N° 01 ◆) or a diamond between lines.
* Font-style (italic) in every typography.
* A line between the columns of the dish list.
* “Add” on the dish cards as a text link with an arrow (ORDER →, “✓ Added” in green), with its own texts.
* The label on the menu and category pictures: the name's font on each screen, the background of the pill or block in each state, the number of dishes' size and colour.
* Margin, border and padding up to 999 px in all the boxes of Appearance.
* Fix: the search field and its placeholder take the menu's font size (a theme gave them 14 px).
= 1.5.1 =
* Fix: a search field of the whole width no longer runs out of its row when the theme gives its fields another box model (WoodMart); the same for the other fields of the menu and the cart.

= 1.5.0 =
* Settings → Backup is now “Maintenance”, with “Reset the settings”: all the settings and texts back to the defaults in one click (the dishes, categories, menus, prices and photos stay), and “Put the settings back as before the reset” to undo it.
* Ordering on the website → Icon: what the cart icon shows, its size and what is next to it on each screen (computer, tablet, phone), and its own font for the text (family, size, weight, transform, line height).
* Ordering on the website: the cart's shortcodes in the look of the shortcode tables – click a shortcode to copy it.
= 1.4.0 =
* Settings → Appearance starts with “Basics”: colours and shape, fonts, and the new buttons – the main button (Add, Add the menu, To the order …) and the other buttons, each with its colours for normal, hover and active, text, height, padding, border, corners on each screen, and a shadow. Empty: as before.
* Settings → Appearance → Categories in four tabs, top to bottom as on the page: the buttons, the photo, the name, the description – each with its visibility on each screen. The photo and the description get a width (px or %) and a place; the name its alignment, space, colour, “#” link and font; the description its text alignment, colour and font. Off everywhere: their other settings fold away.
* Filters have their own tab and their own look: as the category buttons (as before), as the design, or their own (copy from the menu tabs or the category buttons).
* A new view of the category buttons: buttons with a small picture before the name (its size and shape).
* New shortcodes: [cmm_menu_info] (the picture, name or description of a menu) and [cmm_dish_info] (the photo, name, description, price, “Add”, ingredients, allergens or markers of a dish, as on its card). cat_desc="no" / "yes" for the description of the categories.
* Settings → General → Shortcodes: Menus, Categories, Dishes and Reference as tabs; each table with its search, what each shortcode shows next to it (click to copy), the whole category or only its dishes, and 10 rows a page (25 or 50).
* Corners up to 999 px (a “pill” shape) in all the boxes of Appearance.
* Tabs inside a tab in the settings look different from the main tabs.
= 1.3.0 =
* Ukrainian translation (Українська): choose it under Settings → General → Language.
* Long categories (Settings → Appearance → Dish cards): a category shows its first 4, 6, 8, 12, 16 or 20 dishes (on each screen) and a button “Show all dishes” for the rest. A search or filter shows every match; a link to a dish opens its category; print shows everything; complex menus stay whole. One page: more="6" or more="no".
* Settings → General → Shortcodes, rebuilt: the menus as one table (whole menu, dishes, category buttons, price) with a row for all menus, then the categories, the dishes and a reference of every shortcode with its options; links to each part at the top. Long tables of categories and dishes are split into pages (25, 50 or 100 rows), the search goes through all.
* [cmm_category id="…"]: the picture of a category on its own (show="name" or show="description": its name or description), and the look of the picture of a category: proportions, margin, border, padding, corners, border colour and shadow on each screen.
* Category buttons: filter, filter and scroll to the dishes, or scroll to the category (all stay, the lit button follows the page); they can stay at the top while scrolling, with a space for a sticky header. Categories as pictures with their own settings, in a grid or one row.
* Menus inside a menu get their own button after the categories. Several dish blocks of one group work as one menu. Shortcodes: heading="no" and cat_image="no".
* Settings → Backup: “Delete everything”, only with your password.
* Fixes: the menu's buttons no longer take the look a theme gives every button (WoodMart); the band above the dish window and its close button.

= 1.2.3 =
* Settings → Appearance → Fonts: the line under the headings of the categories and menus – as the design, none, thin or thick, and its colour.

= 1.2.2 =
* Security: cells of the Excel file can no longer run as formulas; the order field of the order form can only hold a real order; a visitor can start at most 30 orders in 10 minutes; a restored backup is cleaned like typed data.
* Fixes: “-5” in a list of ids is no longer read as 5; a backup keeps all settings and the pictures of the menus; categories keep two levels when dragged; prices above 99 999 999,99 are capped instead of not saved; uninstalling also removes the texts and the last price change.
* Faster: the settings are read once per page.
* Old code that was no longer used is removed. Automated tests (PHPUnit) for developers.

= 1.2.1 =
* Languages: English and Norwegian (Bokmål); the Ukrainian translation is removed.

= 1.2.0 =
* New name: Restaurant Menu Manager (made for restaurants, cafés and catering).
* Shortcodes for each part: `[cmm_menu]`, `[cmm_dishes]`, `[cmm_dish]`, `[cmm_search]`, `[cmm_categories]`, `[cmm_filters]`, `[cmm_menus]`, `[cmm_menu_price]`; parts work together through `group`.
* Settings: General and Appearance in tabs; colours and fonts under Appearance; Google Fonts picker; typography of dish name, description, price and category.
* Categories and filters, each in its own settings tab: diet and allergen buttons, icons for each diet and allergen, allergen buttons; an own look for the category buttons and for the filter buttons (or the filters as the category buttons).
* Dish fields / Menu fields: turn off what you don't use (the windows get shorter, nothing is deleted) and choose which fields are required; dishes with empty required fields are marked in the table.
* Prices page rebuilt: change many prices with a live preview, leave dishes out or type own prices, undo the last change (7 days); all prices in one list.
* Cart: floating cart button, "Cart" button in the dish window, "Open the cart" after adding.
* Order form: step-by-step how-to for WPForms.

= 1.1.0 =
* Languages: the texts of the code are English; Ukrainian and Norwegian translations; Settings → General: language of the admin and of the website ("as in the system" or a fixed one).
* Settings in sections with a menu on the left; import / export moved into Settings (administrators only); business type (food and drink for now); Appearance: choice of design ("Classic").
* Dishes: one large window to create and edit a dish (nothing is saved before "Create"); the table only shows values, a click on a row opens the window; image tile, currency in price fields, diet and allergens with a link to the regulation; saving shows a spinner and can't be sent twice.
* Categories: created and edited in a window in the middle, with an image (shown above the category on the website); a start screen before the first category.
* Images: only real images in allowed formats are saved; menu managers can upload images only.
* Editor: "Insert image" in the toolbar, three toolbar rows.

= 1.0.0 =
* First release.
