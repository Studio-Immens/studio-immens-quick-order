=== Studio Immens Quick Order ===
Contributors: innovazioneweb
Tags: restaurant, food ordering, woocommerce, table management, qr code
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.45
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Requires Plugins: woocommerce

Restaurant ordering for WooCommerce: product menus, table management, QR codes, and real-time order monitoring.

== Description ==

Studio Immens Quick Order transforms your WooCommerce store into a complete restaurant ordering system. Customers browse a visual menu, customize products (ingredients, variants, temperatures), and place orders directly to your kitchen.

= Key Features =

* **Interactive Product Menu** - Display WooCommerce products grouped by category in a card-based grid with images, prices, stock status, and filters
* **Table Management** - Visual grid of restaurant tables with color-coded status (free, occupied, paying). Assign orders to tables, manage running tabs, process payments
* **QR Code Generation** - Generate QR codes for menus or tables via shortcodes `[siqo_qr_code]` and `[siqo_qr_code_content]`
* **Custom Product Taxonomies** - Enable ingredients, allergens, temperatures, stickers, and macro categories for fine-grained product customization
* **Product Variations** - Full support for variable products with attribute selection, ingredient checkboxes, temperature choices
* **Real-Time Order Polling** - New orders appear automatically with configurable audio notifications
* **User Roles** - Worker, Supervisor, Manager role-based access for staff
* **Advanced Product Popup** - Gallery images, descriptions, ingredients, allergens, and variants in a modal
* **Order Filtering** - Filter orders by type (table, pickup, delivery) and status
* **Checkout Integration** - Pickup/delivery date and time selection at checkout
* **Customizable CSS** - 38 CSS variables for colors, borders, shadows, and animations via admin style page
* **Multiple Ordering Modes** - Card-based grid or compact list view
* **Translation Ready** - Includes a .pot template; translations are managed through translate.wordpress.org

= How It Works =

1. Create your WooCommerce products and assign them to categories
2. Use the `[SIQO_front_order_ajax_section]` shortcode to display the customer menu
3. Use the `[SIQO_manage_tables_section]` shortcode for staff table management
4. Configure settings, styles, and taxonomies in Quick Order > Settings
5. Staff monitor incoming orders in real-time with audio alerts

== Installation ==

1. Upload `studio-immens-quick-order` directory to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to `Quick Order > Settings` and click "CREATE or UPDATE pages"
4. The plugin will create the necessary pages automatically
5. Alternatively, use the shortcodes on any page:

`[SIQO_front_order_ajax_section]` - Customer menu ordering
`[SIQO_manage_tables_section]` - Staff table management

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =

Yes. Studio Immens Quick Order requires WooCommerce to be installed and active.

= Can I manage tables with the free version? =

Yes. The free version includes full table management with visual grid, color-coded status, order assignment, and payment processing.

= Is it mobile-friendly? =

Yes. The interface is fully responsive and works on smartphones, tablets, and desktops.

= Can customers customize products? =

Yes. You can enable custom taxonomies for ingredients, allergens, temperatures, and stickers. Customers can select/deselect ingredients and choose preparation options.

= Does it support variable products? =

Yes. Full support for WooCommerce variable products with attribute selection and price adjustments.

= How do I print receipts? =

The free version integrates with SI Print Receipts plugin for receipt printing. The PRO version adds automatic printing to kitchen thermal printers.

= Can I customize the appearance? =

Yes. Use the Quick Order > Style page to customize 38 CSS variables including colors, borders, shadows, and animations.

= Is the plugin translated? =

Yes. The plugin is translation-ready with a .pot file. Community translations are managed through translate.wordpress.org.

== External services ==

This plugin does not connect to external services. QR codes are generated locally, audio files are bundled with the plugin, and no user data is sent to Studio Immens or third parties.

== Credits ==

* PHP QR Code by Dominik Dzienia, LGPL-3.0-or-later, https://sourceforge.net/projects/phpqrcode/
* Notification sounds generated internally with FFmpeg; no third-party audio assets are bundled.

== Screenshots ==

1. Customer menu ordering interface with categories and product cards.
2. Product catalog with WooCommerce images, prices and quick add-to-order controls.

== Changelog ==
= 1.2.45 =
* FIX: la colonna "Storico" in Gestione Tavoli spariva anche quando conteneva ordini. La colonna si nascondeva da sola quando risultava vuota, ma per contare le righe usava una misura che dipende dalla colonna stessa: una volta nascosta, tutte le righe risultavano invisibili e non tornava piu' visibile. Ora il conteggio non dipende dall'essere gia' visibile.

= 1.2.44 =
* FIX: le Opzioni rapide scelte sul conto del tavolo non arrivavano in comanda e non comparivano in Ordini Reparti. Il percorso operatore costruisce le righe in un formato diverso da quello del menu cliente e non chiamava mai il salvataggio: le opzioni si vedevano a schermo ma non venivano registrate.

= 1.2.43 =
* NEW: timer per reparto in Ordini Reparti. Ogni reparto mostra da quanto tempo l'ordine aspetta, con aggiornamento live e soglie di avviso/ritardo configurabili nelle impostazioni.
* FIX: "Tutto consegnato" non riscrive piu' il tempo di un reparto gia' servito.

= 1.2.42 =
* FIX: la pubblicazione su WordPress.org ora parte insieme alla release. Prima il tag veniva creato da GitHub e non svegliava il workflow di deploy: le versioni dalla 1.2.38 alla 1.2.41 erano su GitHub ma non qui.

= 1.2.41 =
* FIX: l'attributo `aria-invalid` veniva rimosso dal filtro HTML dei pannelli gestionali: il campo segnalato non era annunciato dagli screen reader. Ora sopravvive al filtro.

= 1.2.40 =
* NEW: strumenti di pagamento nel pannello di pagamento (contante, carta, elettronico, ticket) con totale residuo, e spunta "Emetti documento fiscale" visibile solo quando un canale fiscale e' configurato.
* FIX: gli strumenti del tavolo precedente restavano nel pannello. Se il nuovo conto aveva lo stesso totale, la riga diceva "Quadra" e si registravano gli strumenti sbagliati. Ora il blocco si azzera a ogni tavolo e la spunta fiscale torna spuntata.
* FIX: se il totale a schermo non quadra con quello dell'ordine (sconti applicati in sala), il pagamento passa ma compare un avviso: la ripartizione non viene registrata e il documento dichiarera' un solo strumento.
* FIX: un browser con il JavaScript vecchio in cache non riceve piu' un errore nel pagamento: senza ripartizione il tavolo si chiude come prima.


= 1.2.32 =
* NEW: the standalone /manage-tables/ page is retired. Table management lives only in Gestione → Sala; the old URL now redirects there (302), so bookmarks and old links keep working and there is no second page to maintain.
* FIX: the table toolbar (Griglia/Disposizione/Modifica/zoom/…) no longer sticks to the top. It scrolls with the page: on mobile it was covering almost the whole screen and hiding the map.

= 1.2.38 =
* FIX: nel pannello ordine le modifiche (note, temperatura, opzioni rapide, varianti) ora compaiono SUBITO nel riepilogo. Prima solo "Modifiche" lo aggiornava: gli altri dettagli si vedevano solo aggiungendo un altro prodotto.
* FIX: il riepilogo mostra tutte le personalizzazioni su righe separate (Modifiche, Note, Temperatura, Opzioni, Variante) con padding leggibile; prima solo le modifiche, troncate su una riga.
* FIX: la barra "TUTTO" del riepilogo non copre più il carrello e il riepilogo scorre su tablet/desktop.
* FIX: gli articoli flash del tastierino (Special, Bar, Bevande) arrivavano in cucina con un nome sbagliato ("Bar4") e totale non coerente.
* FIX: in Ordini Reparti le opzioni rapide non venivano lette: ora compaiono su comanda insieme a note e modifiche.

= 1.2.37 =
* FIX: in Gestione -> Stampanti il pannello "Ponti di stampa" veniva tagliato e il resto del contenuto finiva fuori dalla card. La causa era il tema: `table { height: 100% }` e `overflow: auto !important` su OGNI tabella. Su una tabella con solo l'intestazione il `height: 100%` la gonfiava a 273px e il corpo vuoto si prendeva 244px di spazio fantasma. Le tabelle dell'area gestionale sono ora alte quanto il loro contenuto. Verificato su Stampanti, Utenti, Ricevute, Magazzino e Prodotti: nessun pannello taglia piu' il contenuto.
* NEW: "Stampa comanda" su ogni ordine in Ordini Reparti (Pro). Stampa solo cio' che quel reparto prepara, con tavolo, orario, note e totale. Se il reparto non ha una stampante associata chiede quale usare e puo' ricordarla per le volte successive.

= 1.2.36 =
* NEW: the table QR window has a "Scarica PNG" button (the file lands in Download as QR-Tavolo-1.png) and a "Stampa" button that prints only the QR with the table name, in a clean sheet.
* FIX: the table bar in Ordini Reparti (Apri/Chiudi, QR, Chiudi tutti) did nothing. The bar was rendered there, but the script that drives it was only loaded in Gestione -> Sala. It is loaded in both views now.
* FIX: the resize handles now match the table shape. Square, round, hexagon and triangle tables keep a single corner handle: a side handle on a shape that must stay square did nothing visible, because the width was immediately realigned to the shorter side. Rectangle and oval keep all three handles.
* FIX: on regular shapes the corner handle now follows the stronger direction of the drag, so pulling right without pulling down still resizes the table.
* CHANGE: the Back Office is a frontend page (/back-office/, theme header, WordPress login) and is now reachable from Gestione -> Sistema -> Back Office. The wp-admin menu entry has been removed, so it no longer looks like a backend screen.

= 1.2.35 =
* FIX: chairs on the floor plan were collapsing into a single dot. A generic rule (`#SIQO_Front_Content .siqo-plan-canvas .fo_table_cell > *`) set `position: relative` on every child, including the chairs layer, which therefore measured 0×0 and every chair stacked at its origin. The layer is absolute again, so chairs sit around each table (all shapes: rect, square, round, oval, hexagon, triangle).
* FIX: the table resize handles were broken by the same rule: they were laid out in the flex flow instead of on the table edges, so dragging them did nothing. They are absolutely positioned and clickable again, only in edit mode.
* FIX: zone resize handles were always visible on the map. They now appear only in edit mode and only on the zone you select.

= 1.2.34 =
* FIX: staff with a plugin role (worker/supervisor/manager) but a WordPress "customer" account could not create orders, clear or pay a table, or update the stations: a security guard on the AJAX endpoints only accepted the WordPress `manage_woocommerce` capability, which only administrators and shop managers have. The guard now falls back to the plugin's own capabilities (`manage_tables`, `view_stations`), so the plugin roles actually work.
* FIX: tapping "Avvia ordine" with an empty cart was silently ignored; now a short message explains that a product must be added first.

= 1.2.33 =
* FIX: the table toolbar scrolls with the page (it was sticky and on mobile covered almost the whole screen).
* NEW: the standalone /manage-tables/ page redirects to Gestione → Sala; there is only one place to manage tables.

= 1.2.31 =
* NEW: order status is now per preparation point. An order that touches Bar and Cucina has two independent states: the bar can be "Pronto" while the kitchen is still "In preparazione". Each station row has its own badge, its own next-step button and a back arrow; the header summarises "2/3 consegnati". A "Tutto consegnato" button closes every station in one tap.
* NEW: stations are a taxonomy, so the cycle works for any number of preparation points — nothing is hardcoded to Bar and Cucina.
* NEW: five extra notification sounds, generated in the browser (Web Audio) so they are unmistakable and need no files: Ding-dong, Trillo triplo, Allarme cucina, Campana profonda, Salita arpeggio. They appear next to the existing four and can be previewed.
* CHANGE: the single order-level stage button is replaced by the per-station controls; the overall stage is derived automatically (served when every station is served).

= 1.2.30 =
* NEW: order stage for the service team (bar/kitchen), independent of payment. Every order card in Ordini Reparti shows its state — Nuovo → In lavorazione → Pronto → Consegnato — with a one-tap button to advance and an arrow to step back. The change is saved as order meta (`_siqo_order_stage`, with time and user) and as an order note, so it never touches the WooCommerce payment status.

= 1.2.29 =
* NEW: every table in the session bar has a "QR" button that opens a large, scannable QR code with the table name and link, ready to show to the guest.
* NEW: the table selector in the customer menu is now live. It refreshes the open/closed state from the server on page load and every time the guest opens it, so a table opened by an operator after the QR scan becomes selectable immediately (the page itself may come from cache).
* FIX: content no longer overflows to the right on Gestione → Sala. The tables view was a CSS grid whose implicit column sized itself on the 1200px map canvas, pushing everything off-screen with no way to scroll. The column can now shrink and the map scrolls inside its own stage.
* FIX: the session bar wraps its chips instead of scrolling horizontally, and the operator page shows it above the map.
* FIX: iframes (used by the receipt preview in Pro) are allowed by the management sanitizer.

= 1.2.27 =
* FIX: payment panel — the "Nuovo cliente" block stayed visible when "Cliente esistente" was checked. The CSS forced `display: grid !important`, which beat jQuery's `slideUp()`. The switch now uses a class, so the block really hides and the customer search takes its place.
* FIX: payment panel — product names were unreadable because they inherited the 8-direction black text-shadow (and absolute positioning) of `.fo_text_fix`. Names are now static, with no shadow, and read cleanly on the cream row.
* FIX: payment panel — the delete (trash) button was auto-placed by the grid and landed in the wrong cell. It is now pinned to the last column, vertically centred.

= 1.2.26 =
* NEW: the lifecycle commands in the table panel footer are always visible and shorter: LIBERA, PAGA and APRI/CHIUDI. APRI opens the table for customer orders coming from the QR menu; CHIUDI ends the session. LIBERA and PAGA dim (but stay in place) when the table is free.
* NEW: table cards show whether the table is open or closed ("Aperto"/"Chiuso") next to the free/occupied state, both in grid and in map view.
* NEW: the session bar listing every table with its Apri/Chiudi toggle is now rendered on the /manage-tables/ operator page too, not only inside Gestione → Sala. Opening or closing from the bar updates the matching card and the panel button instantly.

= 1.2.25 =
* FIX: the dashboard hero title ("Natilla Bistrot") was black on the dark gradient. The theme forces `#1C1714` on every `h1`, which won over the white inherited from `.siqo-hero`. The hero title is now explicitly white.

= 1.2.24 =
* CHANGE: `siqo_allowed_html()` now allows `accept` and `multiple` on `<input>`. Without them the product form could not declare a multi-file image picker, because `wp_kses` stripped the attribute and the gallery upload only ever took one file.

= 1.2.23 =
* NEW: the management shell now routes `?view=products` to the `SIQO_Products` panel and lists "Prodotti" first in the Catalogo menu group. The panel itself ships with Quick Order Pro 1.3.5.

= 1.2.22 =
* FIX: the table edit panel (shape, seats, zone) opened off-screen. It was `position: absolute` with no top/left, so it landed at the bottom of the page (top ~715px): the "Modifica" button appeared to do nothing. It is now anchored next to the selected table, inside the viewport.
* FIX: the status label was hidden on round, square, triangle and hexagon tables — only 2 of 6 tables showed "Libero"/"Occupato", as if it were random. It is now shown on every shape.
* FIX: the chairs were painted above the table name and status, so the status pill was unreadable. Text is now above the chairs.
* FIX: "Gestisci" opened at the bottom of the page, below the map, because the panel was `position: static`. It is now a popover anchored under the button, with a height clamped to the viewport.
* NEW: table management inside "Gestisci". A "Tavoli del piano" section lists the tables of the current floor with their status and a delete button, plus "Nuovo tavolo". Creation and deletion reuse the existing endpoints (`SIQO_insert_post_ajax`, `SIQO_delete_post_ajax`), so no new server surface was added.
* CHANGE: in the map view the status is no longer a vertical bar on the left of the card. The border now follows the table shape: the card background is the status colour (green free, terracotta occupied, amber other) and an inner layer with the same shape (border-radius or clip-path) leaves only the outline visible. Works on all six shapes, including the ones drawn with clip-path where a normal border cannot follow the profile.
* CHANGE: the selection outline in edit mode is now dark instead of terracotta, so it cannot be confused with the "occupied" colour.

= 1.2.21 =
* FIX: the customer menu showed the category SLUG instead of its name ("pizze-bianche-e-speciali", "caffetteria"). The template looked the term up with `get_term_by( 'name', $slug )`, which always fails for a slug, and then printed the raw key. It now resolves by slug and prints the real term name ("Pizze Bianche e Speciali", "Caffetteria").
* FIX: the same wrong lookup meant category thumbnails never loaded, so every entry in the sidebar showed an empty grey square. With the lookup fixed the thumbnail appears when one is set; when a category has no image the tile now shows its initial letter instead of an empty placeholder.
* FIX: 14 user-visible strings in the customer menu were double-encoded mojibake ("menÃ¹", "lâ€™ordine", "giÃ ", "ModalitÃ ", "Aperturaâ€¦"). Repaired at byte level; the file is valid UTF-8 again.
* FIX: same mojibake removed from the operator JavaScript, the public PHP and two Pro admin screens ("piÃÂ¹" -> "più", "â€”" -> "—").
* FIX: the section header ("GESTIONE TAVOLI") had `z-index: 2147483647`, the maximum possible. Because `.siqo-bar` creates a stacking context at 100, the status-bar dropdowns (z-index 110) could never paint above it: opening Sala/Catalogo/Squadra/Sistema put the menu behind the section header. The section header is now 90, below the status bar but still above the page content.

= 1.2.20 =
* FIX: paid tables produced orders stuck on `pending`, so the money never showed up. The reports (`SIQO_Reports::get_report()`) only count `processing`, `completed` and `on-hold`: every table paid from the POS was invisible in the takings. A paid table now closes its order as `processing` (the same status used when an operator confirms an order).
* FIX: the same root cause also broke stock. Inventory is deducted on `woocommerce_order_status_processing|completed`, so no POS order ever consumed ingredients. Now that the paid order reaches `processing`, recipes are deducted correctly.
* NOTE: when a table is paid, the partial orders of that table are merged into one order and the originals are marked `cancelled` with the note "Unito all'ordine #N". This is intended behaviour (it is not caused by the WooCommerce payment gateway configuration): the items are moved to the new order, and the cancelled ones had never been deducted from stock, so nothing is double-restocked.

= 1.2.19 =
* FIX: after creating an order the table stayed "Libero" on screen even though it was occupied in the database. The success callback updated `.FO_table_grid [fo_tableid]`, but in map view the cards live in `.siqo-plan-canvas`. The operator had to reload the page to see the table as busy.
* FIX: a table's order history disappeared as soon as the table was paid or freed. `SIQOP_get_table_by_table_id_last()` filtered `status < 10` (open sessions only); the history now also reads the last closed session.
* FIX: coupons were shown as applied (total updated on screen) but the paid order was created at full price. `SIQO_order_tab_ajax()` called `SIQO_pay_tab_Card_hide()`, which resets the applied-coupon list, BEFORE reading `siqo_pay_coupon_codes()`: the request always sent an empty array. The codes are now read before the panels are closed.
* FIX: every coupon quote created a real order in WooCommerce. `calculate_totals()` saves the order, so each "apply discount" left an abandoned pending order behind. The temporary quote order is now deleted before responding.
* FIX: nested arrays posted to `siqo_json_post()` were flattened by `array_map()` into empty strings, so `items` never reached the server ("Nessun articolo valido da calcolare."). Now uses `map_deep()`.
* FIX: the numeric keypad lost its last rows. Fixed-height keys (46px/52px) inside an auto-height column overflowed the panel. Keys now fill the available height (`flex: 1 1 0` + fluid grid rows) and the column stretches to the row.
* FIX: on mobile the keypad panel reserved 140px for the footer on a ~325px panel, hiding the last key row. The reserved space now matches the real footer height (~72px) and the panel has a proper minimum height.

= 1.2.18 =
* FIX: the numeric keypad lost its numbers. The keyboard had `height:100%` + `overflow:hidden`, so 5 rows of 42px were drawn into a shorter box and clipped: on a phone in landscape only 6 of 15 keys were visible and `0`, `.`, backspace and confirm disappeared entirely. The keyboard now sets its own height and the column scrolls instead of the keys being cut.
* FIX: the price display overlapped the keyboard by 48px (both started at the same coordinate), so `7 8 9` were covered and not clickable. The column was also `flex-wrap: wrap`, which created a second internal column whenever the content was taller than the panel. Both are now pinned: single column, no overlap.
* FIX: on a landscape phone the panel reserved 140px for the footer on a ~300px panel, leaving no room for the keys. Under 480px of height the keyboard switches to a compact mode (30px keys, no sheet header) and all 15 keys are shown.
* FIX: the order history turned blue on hover. The Pro script painted rows with `var(--fo-tab-5)`, which is `#1a63f4` on this site. Removed.
* FIX: history rows also had `border-color: var(--fo-tab-5)` via the `fo_story_menu_ajax` class and a violet gradient via `FO_story_background` (`--fo-tab-3`, `#9300f5`). Both neutralised.
* CHANGE: the history list no longer changes colour on hover at all. It used to jump to a different background (and, through the theme, to a dark one) whenever the mouse passed over a row. A list of orders should not light up; it just has to be readable.
* CHANGE: the legacy `--fo-*` colour tokens (`--fo-tab-3` violet, `--fo-tab-5` blue, `--fo-invert-color` cyan) are realigned to the bistrot palette inside the plugin container, so no box (history, tables, legacy components) can ever paint itself electric blue or violet again.
* FIX: text selection inside the operator used the theme selection colour; it now uses the palette.

= 1.2.17 =
* FIX: the tables toolbar disappeared when switching to grid view. It lived inside `.siqo-plan-area`, which is hidden in grid mode. The toolbar is now an independent bar, visible in both views and in fullscreen (the script moves it inside the stage only while fullscreen is active).
* FIX: "Paga tavolo" could not be used. The panel was rendered inside the order footer, which is `display:none`, so it measured 0x0: buttons invisible and text doubled. It now lives outside the order panel. Its "Paga tavolo" button was also hidden by a theme rule meant for the footer, and is forced visible inside the panel.
* FIX: paying a table left it "Occupato". The success callback targeted `.FO_table_grid [fo_tableid]`, but in map view the cards live in `.siqo-plan-canvas`. Paying now frees the table.
* FIX: order lines in the pay panel were 19px tall with 48px thumbnails clipped in half, and had no remove button. Lines are 66px with full thumbnails, and every line has one. The quantity separator used a corrupted character (`�-`) and is now a proper ×.
* FIX: the numeric keypad could not fit on short screens. Rows were fixed at 46px; they are now fluid with a touchable minimum, and the column scrolls.
* FIX: theme hover on history rows painted them dark grey, unreadable. History now uses a light hover that matches the palette.
* FIX: 20 strings were double-encoded (`ÃƒÆ'Ã‚Â ` instead of `à`), including menu labels.

= 1.2.16 =
* FIX: the map toolbar floated over the tables. Moving it inside the stage gave it `position:sticky; top:76px`, so it covered 4 of 6 tables and swallowed clicks. It is now a static row at the top of the stage: measured 0 tables covered.
* FIX: zoom was fake. `transform: scale()` does not occupy layout space, so the canvas stayed 864px wide and "zoom" resized the window instead of enlarging the tables. The canvas now sits in a shell that declares the scaled size: going 90% -> 100% makes a table grow from 99 to 110px.
* FIX: the order history was painted `--fo-tab-3`, which on this site is `#9300f5` (electric purple): every history row was a solid violet block. Rows are now cream on white with a coloured left border.
* The toolbar was reduced from 166px to under 100px by shortening two labels and moving the floor tabs to their own compact row.

= 1.2.15 =
* FIX: the order history was global instead of per table. The style rule `#SIQO_Front_Content .fo_order_table_story { display:flex !important }` beat the inline `display:none` that the per-table filter writes on the rows of the other tables, so opening table 2 showed the orders of 1, 3 and 4. The flex layout now applies only to rows that are not hidden.
* FIX: chairs were visible in the grid view. The chair layer lives inside the card and the card is moved between the map and the grid, so 25 absolutely positioned circles ended up on the compact cards. The layer is now hidden inside `.FO_table_grid`.
* FIX: fullscreen lost every control and forced the zoom to 40%. The map toolbar sat outside the element that goes fullscreen, so the browser did not render it. The toolbar now lives inside the stage, the zoom calculation measures the stage (minus the toolbar) and refuses to shrink below 85%.
* FIX: the map wasted vertical space. The canvas was a fixed 1200x960 box while the tables occupied 830x400, leaving 520px of dead space below. The canvas is now sized on the real content, and the background grid is much lighter.
* The table name is dark and bold so it reads at any zoom; resize handles only appear in edit mode.

= 1.2.14 =
* FIX: the keypad showed the decimal separator twice in the bottom row (.' 0 .'). The first key is a spacer now, so the row reads [space] 0 .

= 1.2.13 =
* FIX: the numeric keypad was unusable. Opening a table copied the card's inline style onto the table name in the footer; that style carries the map geometry (position, top, left, width, height 110px), so the name block became 110x110 inside the footer, the footer grew from 74px to 135px and pushed the keypad out of the screen. Only the status is kept now, not the geometry.
* FIX: the keypad toggle needed two clicks. It read only the fo_show attribute, so when the column was hidden by CSS the first click hid it again. The state is now read from the computed visibility.
* FIX: the keypad column scrolls, and keys shrink slightly on screens lower than 720px, so it stays reachable on small laptops.
* FIX: the order summary card overflowed its column (205px inside 180px) and the product name collapsed to width 0 when the keypad was open and the column shrank to 220px. Max-width, a minimum name width and tighter padding keep the text readable.

= 1.2.12 =
* FIX: "LIBERA TAVOLO" (and every other AJAX action listed below) did nothing. `SIQO_register_ajax_action_aliases()` used `has_action()` to decide whether to register a handler, but the capability guard `siqo_ajax_capability_guard` is already attached to those hooks at priority 0. `has_action()` reported it as "already registered", so the real handler was never added, the guard passed, and admin-ajax.php answered "0". Affected: clear table, clear all tables, pay tab, insert/delete post, insert product, trash post. The check now inspects the hook and looks for a callback other than the guard.
* FIX: the order panel is rendered outside `.FO_table_grid`. In map view the grid is hidden, so the panel ended up inside a `display:none` container: it was 0x0 and its buttons could not be clicked.
* FIX: the confirmation dialog (SIQO_confirm) was unusable. Its backdrop `.Advanced_Card_background` is position:fixed with inset:0 and a huge z-index, and it rendered above the buttons: every click hit the backdrop and the confirmation never ran. The dialog is now a centred flex layer above the order panel, with the message above the backdrop.
* FIX: after a successful clear, the table stayed "Occupato" on screen. The callback targeted `.FO_table_grid [fo_tableid]`, but in map view the cards live inside `.siqo-plan-canvas`.
* FIX: opening a table from the map forced the grid view, so closing the panel left the wrong view on screen (the "mash up" between grid and map). The panel is a modal and no longer changes the view.
* FIX: several confirmation and alert texts read elements with the old `SIQO_*` ids (renamed to `fo_*`), so the dialogs showed an empty message.

= 1.2.11 =
* NEW: the table map is now the default view, so the room opens where it belongs instead of on the grid.
* NEW: tables are drawn as real shapes — rectangle, square, round, oval, hexagon and triangle — selectable per table from the editor.
* NEW: chairs are drawn around each table along the outline (evenly spaced on polygons, on the ellipse for round and oval), coloured by table status.
* NEW: fullscreen button for the map, with an exit control available inside the fullscreen view.
* FIX: the section header is compact again (76px to 53px). It duplicated the brand already shown in the status bar, which stays independent for login, logout and section switching.
* FIX: the map uses the available height instead of leaving a large empty area below the grid, and the scrollbar no longer overlaps the plan.

= 1.2.10 =
* Release of the 1.2.9 fixes (the 1.2.9 tag was created from the previous commit, so the release package did not include them): non-blocking loading bar, per-table spinner, and the management nav that no longer opens by itself.

= 1.2.9 =
* FIX: the table management screen could stay stuck on the loading overlay. The overlay was a full-screen element rendered inside the page and only dismissed by a jQuery handler on `window.load`; if any script failed, it covered the whole section and blocked every action. It is now a thin, non-blocking progress bar at the top, and a plain-JavaScript safety net removes it even when jQuery is not ready.
* FIX: table updates while an order is being sent now show the spinner on the affected table only (`.FOloadingTable`), instead of dimming the entire grid.
* FIX: the management navigation menu no longer opens by itself on page load. It appears on hover or click, as intended, so the dropdown does not hide the working area.

= 1.2.8 =
* FIX: "Uncaught ReferenceError: _ is not defined" on the order pages. The front-end scripts declared `wp-api` as a dependency, but they only use jQuery. `wp-api` pulled `wp-api-request` (which needs Underscore) into the header, and with page optimizers such as WP-Optimize that file loaded before Underscore, breaking the automatic order refresh. The dependency is now just `jquery`.

= 1.2.7 =
* FIX: activation regression in 1.2.6. The capability guard added to SIQO_create_all_necessary_pages() also ran during plugin activation, so the plugin could not be activated (it returned "Accesso negato"). The guard now applies only to AJAX requests and activation runs again.
= 1.2.6 =
* SECURITY: fixed a broken sanitizer on the public order form. SIQO_recursive_sanitize_text_field() recursed into a function name without the SIQO_ prefix and never reassigned the sanitized value, so nested input triggered a fatal error and every public order failed with HTTP 500.
* SECURITY: the order discount is now clamped to the order subtotal. The sconto field is part of the public customer form and was previously accepted as an arbitrary amount, allowing a negative order total.
* SECURITY: SIQO_create_all_necessary_pages now requires manage_options and a valid nonce regardless of the "from" parameter. Previously an authenticated user could rewrite the plugin pages by omitting from=ajax.

= 1.2.5 =
* WordPress.org review fixes: removed comparative marketing language, fixed invalid links, scoped admin assets, replaced inline scripts/styles with WordPress APIs, added AJAX capability guards, hardened QR/audio paths, removed bundled translations from the directory package, and removed external image/avatar dependencies.
* Fixed activation when WooCommerce is not active and improved database table creation.
* Fixed a fatal error in the printed receipts and admin panels: replaced the undefined `wp_print_inline_style_tag()` with the plugin's own `siqo_print_inline_style()` helper, which escapes the closing `</style>` sequence.

= 1.2.4 =
* WordPress.org review readiness: PHP 7.4 compatibility, SIQO global prefixes, safer QR storage, translation loading, access guards and packaging cleanup.
* Added self-generated notification sounds with an audio control and per-device preference in Ordini Reparti.

= 1.2.3 =
* Added the compact table opening bar to Gestione tavoli
* Fixed the plan editor not initializing on Gestione tavoli
* Added a Back Office shortcut to the dashboard and admin menu

= 1.2.2 =
* Fixed table resizing when theme/plugin CSS sets min-width or min-height
* Fixed the map toolbar being hidden under the sticky header and the Gestisci panel focus/scroll
* Escape now closes the table manager even when a table is selected

= 1.2.1 =
* Fixed plan editor saving through the correct admin-ajax endpoint

= 1.2.0 =
* Added a plan editor with multiple floors, free table dragging and per floor layouts
* Added zones with background image, tint color and drag or resize on the map
* Added table shape (rect, square, round) and seat count in the table inspector
* Added zoom, fit and canvas growth so tables and zones always stay reachable
* Added a manage panel to create, rename and delete floors and zones, moving tables when needed
* Added keyboard support for moving tables and switching floors

= 1.1.8 =
* Added per-table keys so each QR code opens the menu with its own table preselected
* Added table sessions with expiry, order limits and automatic closing on payment
* Added first-order approval: the first order of a session waits for an operator before printing
* Deferred printing until approval, then printed through the configured print rules
* Added the order author badge on station cards and documents
* Added "Chiudi tutti" to close every active table session at once, with the closed count

= 1.1.7 =
* Open the active staff navigation group by default so "Tavoli" is visible on /gestione/ without hovering "Sala"

= 1.1.6 =
* Added the internal non-fiscal receipt and pre-bill engine with archive and reprint
* Added 80/58 mm receipt layouts, receipt settings and optional auto-print after payment
* Fixed receipt totals to include line taxes, fees and shipping
* Linked merged-table receipts to every order included in the document
* Fixed table opening and closing persistence in the custom tables schema
* Fixed an authentication bypass in the table order AJAX handler
* Restricted table payment and reset endpoints to authenticated staff
* Prevented empty table records for takeaway orders
* Improved the default receipt printer selector

= 1.1.5 =
* Redesigned the customer Quick Menu with search, categories, favorites and a responsive order drawer
* Renamed the customer page to /quick-menu/ and redirected legacy /flash-orders-ajax/ links

= 1.1.4 =
* Added coupon and customer discount selection to the table payment modal
* Added live discount quote before completing the payment
* Fixed pay modal line totals to include product quantity
* Fixed customer search colors inside the payment modal
* Fixed staff navigation dropdown hover gap
* Raised the table history sheet above the payment footer

= 1.1.3 =
* Added table management and station orders as native views inside /gestione/
* Made the management status bar static with corrected stacking for menus and table modals
* Updated dashboard table links to open the embedded table view
* Fixed table history order chips not opening order details and hid the broken story total

= 1.1.2 =
* Added frontend users and Quick Order role management to /gestione/
* Added WooCommerce coupon management to /gestione/
* Made catering events fully manageable from the frontend
* Updated the admin dashboard catering link to the frontend module
* Renamed the catering module and post type labels to "Eventi e Catering"
* Redesigned the table payment modal with customer details, item totals and a mobile layout
* Fixed the table card opening the payment modal on page load and restored the order creation panel

= 1.1.1 =
* Fixed the table management page fatal caused by the missing FOcheck() helper in Pro
* Added the catering management module and panel
* Cleaned the management bar and WordPress admin menu, removed legacy links and duplicate entries
* Normalized catering, table and taxonomy labels and admin placement

= 1.1.0 =
* Added the Quick Order management shell at /gestione/ with worker, supervisor and manager access levels
* Added the customer brand bar, account actions, fullscreen mode and validated table selection
* Reorganized settings by restaurant, brand, pages, catalog, inventory, printers, receipts, reservations, staff, advanced and license
* Added legacy settings redirects and license-aware module visibility
* Added the management dashboard with live orders, revenue, tables, low stock, reservations and staff-on-shift cards
* Preserved existing options, pages and custom tables during the upgrade

= 1.0.10 =
* Fixed the last inline handlers that still used the old FO_/fo_ names: the page settings close button, the macro-category history column controls, and the double-click status change on order story rows
* Added the missing public page open/close/toggle helpers so the settings page no longer depends on admin-only JavaScript

= 1.0.9 =
* Fixed 50 inline handlers that still called the pre-rename function names, so the admin settings navigation, the grid-view slider, the header/footer toggle, the order story buttons, the tab keyboard and quantity parsing, favourites, variants, customer search and the "AVVIA ORDINE" button work again
* Restored the handlers that had been renamed on the JavaScript side only (SIQO_ / siqo_ namespace) while the templates kept calling the old FO_ / fo_ names

= 1.0.8 =
* Fixed the operator roles: manager now implies supervisor and worker, multi-role accounts are handled, and the form on the user profile finally saves the role checkboxes it shows
* Fixed the table management page throwing a fatal error on screen because it called a renamed settings helper, and removed a leftover diagnostic dump
* Added an FO_price() shim so the Pro statistics panel can render prices again
* QR codes are generated in a folder created on demand and named after a hash of the content instead of the raw URL

= 1.0.7 =
* Fixed the QR list on the main page throwing errors: the QRgenerate directory is empty in the package (git cannot track empty folders), so the scan failed. The folder is now created on demand and shipped with the plugin.


= 1.0.6 =
* Fixed the custom style colours being reset: the helper meant to remove empty rows deleted every saved CSS value, so opening the Style page wiped the customisations
* Fixed the style activator deleting the default rows it had just written


= 1.0.5 =
* Restored the admin styling: the markup was renamed to the SIQO_ classes while the stylesheet still targeted the old FO_ ones, so the settings, style and main pages rendered unstyled.
* Registered the SIQO_ variant of the QR cloud, link and section styles.


= 1.0.4 =
* Fixed nonce hidden fields rendered with the legacy _fononce_ prefix, which broke order submission, table actions and post management
* Registered the SIQO_ AJAX action names actually used by the JavaScript (ordering, tables, posts and admin actions)
* Aligned admin AJAX action names and nonce selectors
* Removed an unnecessary remote request to ipinfo.io on every page load


= 1.0.3 =
* Fixed fatal error on the customer ordering page (undefined function SIQO_get_connection_info)
* Hardened AJAX nonce verification (reject request when nonce is missing or invalid)
* Aligned front-end AJAX action names with their registered handlers
* Fixed plugin activation and login issues caused by a UTF-8 BOM in PHP files


= 1.0.0 =
* Initial release
* Product menu with card and list views
* Table management with visual grid
* QR code generation via shortcodes
* Custom product taxonomies (ingredients, allergens, temperatures, stickers, macro categories)
* Real-time order polling with audio notifications
* User roles (Worker, Supervisor, Manager)
* CSS variable customization (38 properties)
* Pickup/delivery checkout integration
* Translation-ready with Italian and English

== Upgrade Notice ==


= 1.0.7 =
Removes PHP warnings on the Quick Order main page. Recommended update.


= 1.0.6 =
Keeps the custom style colours saved instead of resetting them. Recommended update.


= 1.0.5 =
Restores the missing admin styling on the settings, style and main pages. Recommended update.


= 1.0.4 =
Fixes AJAX nonce/action mismatches that blocked ordering and table actions, and removes a slow remote request on page load. Recommended update.


= 1.0.3 =
Fixes a fatal error on the customer ordering page and hardens AJAX security. Recommended update.


= 1.0.0 =
Initial release.

