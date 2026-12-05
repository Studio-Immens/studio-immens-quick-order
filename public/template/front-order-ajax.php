<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

if ( ! function_exists( 'siqo_menu_lang' ) ) {
	/**
	 * Lingua del menu cliente: it oppure en.
	 *
	 * @return string
	 */
	function siqo_menu_lang() {
		static $lang = null;
		if ( null !== $lang ) {
			return $lang;
		}
		$candidate = '';
		if ( isset( $_GET['lang'] ) ) {
			$candidate = strtolower( sanitize_key( wp_unslash( $_GET['lang'] ) ) );
		} elseif ( isset( $_COOKIE['siqo_menu_lang'] ) ) {
			$candidate = strtolower( sanitize_key( wp_unslash( $_COOKIE['siqo_menu_lang'] ) ) );
		}
		$lang = in_array( $candidate, array( 'it', 'en' ), true ) ? $candidate : 'it';
		return $lang;
	}
}

if ( ! function_exists( 'siqo_menu_t' ) ) {
	/**
	 * Testo del menu nella lingua corrente.
	 *
	 * @param string $it Testo italiano.
	 * @param string $en Testo inglese.
	 * @return string
	 */
	function siqo_menu_t( $it, $en = '' ) {
		$translated = __( $it, 'studio-immens-quick-order' );
		if ( 'en' === siqo_menu_lang() ) {
			if ( $translated !== $it ) {
				return $translated;
			}
			return '' !== $en ? $en : $it;
		}
		return $it;
	}
}

if ( 'en' === siqo_menu_lang() && function_exists( 'switch_to_locale' ) ) {
	switch_to_locale( 'en_US' );
}
// FO_access_denied();
// FO_loading_message();


function SIQO_front_order_ajax(){

SIQO_soft_access_denied();
// $role = FO_access_autorization();
$user_id = get_current_user();

$net_info = SIQO_get_connection_info();

$settings = SIQO_get_meta( 'setting_page_id'.get_the_ID() );
if ( isset($settings) && $settings != null ) {
	$settings = json_decode($settings);
}

$options = array(
	'menu' 		=> '',
	'closebtn' 	=> '',
	'sidebtn' 	=> '',
	// 'menu' 		=> '',
);

$tavoli = get_posts( array(
    'numberposts'      => 100,
    'orderby'          => 'title',
    'order'            => 'ASC',
    'post_type'        => 'siqo_tables',
) );
if ( function_exists( 'siqo_sort_tables_natural' ) ) {
    $tavoli = siqo_sort_tables_natural( $tavoli );
}

$products = SIQO_get_products_for_loop();

$allergen_filter_terms = get_terms(
	array(
		'taxonomy'   => 'siqo_allergens',
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);
if ( is_wp_error( $allergen_filter_terms ) ) {
	$allergen_filter_terms = array();
}

$table_id_valid = 0;
$table_name     = '';
$table_notice   = '';
$table_link_id  = '0';
$table_key_id   = 0;
$product_count  = 0;
$table_session_active = false;

foreach ( $products as $category_products ) {
	$product_count += count( $category_products );
}


// Risoluzione del tavolo dalla chiave pubblica ?t=.
$table_link_key = isset( $_GET['t'] ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : '';
if ( $table_link_key && class_exists( 'SIQO_Table_Sessions' ) ) {
	$key_table_id = SIQO_Table_Sessions::find_table_by_key( $table_link_key );
	if ( $key_table_id ) {
		$table_key_id   = (int) $key_table_id;
		$table_id_valid = (int) $key_table_id;
		$table_name     = get_the_title( $key_table_id );
	}
}

if ( isset($_GET['_siqononce_tab_check']) && wp_verify_nonce( sanitize_text_field(wp_unslash( $_GET['_siqononce_tab_check'])), 'SIQO_check_table_nonce' ) ) {
// get table_id from link
	if ( isset($_GET['tab_hs']) && sanitize_text_field(wp_unslash($_GET['tab_hs'])) != '' ) {
		$table_link_hs = sanitize_text_field(wp_unslash($_GET['tab_hs']));
	} else{ $table_link_hs = ''; }
// get table_id from link
	if ( isset($_GET['tab_id']) && sanitize_text_field(wp_unslash($_GET['tab_id'])) != '' ) {
		$table_link_id = sanitize_text_field(wp_unslash($_GET['tab_id']));
	} else{ $table_link_id = '0'; }
} else{
	$net_info['is_local'] = false;
}

if ( $table_link_id ) {
	foreach ( $tavoli as $tavolo ) {
		if ( (string) $tavolo->ID === (string) $table_link_id ) {
			$table_id_valid = (int) $tavolo->ID;
			$table_name     = $tavolo->post_title;
			break;
		}
	}
	if ( ! $table_id_valid && '0' !== (string) $table_link_id ) {
		$table_notice = siqo_menu_t( 'Il tavolo richiesto non è disponibile. Selezionalo qui sotto.', 'The requested table is not available. Select it below.' );
	}
}

$table_session_active = ( $table_id_valid && class_exists( 'SIQO_Table_Sessions' ) ) ? SIQO_Table_Sessions::is_active( $table_id_valid ) : false;
if ( $table_id_valid && ! $table_session_active ) {
	$table_notice = siqo_menu_t( 'Questo tavolo non è ancora attivo. Chiama un operatore per farti aprire il tavolo.', 'This table is not active yet. Ask a member of staff to open it.' );
}

// La chiave va inviata col form solo quando ha risolto proprio il tavolo selezionato.
$table_key_field = ( $table_link_key && $table_key_id && (int) $table_key_id === (int) $table_id_valid ) ? $table_link_key : '';

$table_arm_mode  = isset( $_GET['arm'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['arm'] ) );
$table_arm_panel = $table_arm_mode && $table_id_valid && class_exists( 'SIQO_Management' ) && SIQO_Management::can( 'manage_tables' );

if ( $table_arm_mode ) {
	nocache_headers();
}

	if (isset($settings->showHead) && $settings->showHead == 'no' ) {
		siqo_add_inline_js( <<<'JS'
			jQuery(window).on('load', function() {
	        	jQuery('#header, .ct-header, .site-header').css('display','none');
	        });
JS
		);
	}

	if (isset($settings->showFoot) && $settings->showFoot == 'no' ) {
		siqo_add_inline_js( <<<'JS'
			jQuery(window).on('load', function() {
	        	jQuery('#footer, .ct-footer, .site-footer').css('display','none');
	        });
JS
		);
	}

    if (isset($settings->OverColor) && $settings->OverColor == 'yes' && isset($settings->EXTCss) && $settings->EXTCss != '' ) {
        siqo_add_inline_css( esc_attr( $settings->EXTCss ) . '{background-color:' . esc_attr( $settings->BGColor ) . '!important;color:' . esc_attr( $settings->TextColor ) . '!important;}' );
    }

?>
<div class="FOmniContent">
	<?php
	$account_page = get_option( 'woocommerce_myaccount_page_id' ) ? get_permalink( get_option( 'woocommerce_myaccount_page_id' ) ) : wp_login_url( get_permalink() );
	$account_url  = is_user_logged_in() ? wp_logout_url( get_permalink() ) : wp_login_url( get_permalink() );
	$account_text = is_user_logged_in() ? __( 'Esci', 'studio-immens-quick-order' ) : __( 'Accedi', 'studio-immens-quick-order' );
	if ( is_user_logged_in() && $account_page ) {
		$account_url = $account_page;
		$account_text = __( 'Account', 'studio-immens-quick-order' );
	}
	SIQO_Management::render_bar(
		'customer',
		array(
			'table_name'    => $table_name,
			'account_url'   => $account_url,
			'account_label' => $account_text,
		)
	);
	?>

	<?php if ( $table_arm_panel ) : ?>
		<?php siqo_add_inline_css( <<<'CSS'
			.siqo-arm-panel {
				max-width: 520px;
				margin: 16px auto;
				padding: 16px;
				border: 1px solid #a6462f;
				border-radius: 16px;
				background: #fffdf9;
				color: #241d19;
				box-shadow: 0 6px 20px rgba(36, 29, 25, 0.08);
				font-family: inherit;
				box-sizing: border-box;
			}
			.siqo-arm-panel .siqo-arm-eyebrow {
				margin: 0 0 4px;
				color: #a6462f;
				font-size: 10px;
				font-weight: 800;
				letter-spacing: 0.16em;
				text-transform: uppercase;
			}
			.siqo-arm-panel .siqo-arm-title {
				margin: 0;
				font-size: 22px;
				font-weight: 800;
				line-height: 1.1;
			}
			.siqo-arm-panel .siqo-arm-note {
				margin: 8px 0 12px;
				color: #826f61;
				font-size: 13px;
				line-height: 1.4;
			}
			.siqo-arm-panel .siqo-arm-open {
				display: block;
				width: 100%;
				min-height: 50px;
				padding: 0 20px;
				border: 0;
				border-radius: 999px;
				background: #a6462f;
				color: #fff;
				font: inherit;
				font-size: 16px;
				font-weight: 800;
				cursor: pointer;
			}
			.siqo-arm-panel .siqo-arm-open:disabled {
				opacity: 0.6;
				cursor: default;
			}
			.siqo-arm-panel .siqo-arm-status {
				min-height: 16px;
				margin: 10px 0 0;
				color: #3f7d5a;
				font-size: 12px;
				font-weight: 700;
			}
			.siqo-arm-panel .siqo-arm-status:empty {
				display: none;
			}
			.siqo-arm-panel .siqo-arm-status.is-error {
				color: #a6462f;
			}
CSS
		); ?>
		<div class="siqo-arm-panel" id="siqo-arm-panel"
			data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'siqo_table_session' ) ); ?>"
			data-table-id="<?php echo esc_attr( $table_id_valid ); ?>"
			data-table-name="<?php echo esc_attr( $table_name ); ?>">
			<p class="siqo-arm-eyebrow"><?php esc_html_e( 'Modalità operatore', 'studio-immens-quick-order' ); ?></p>
			<h2 class="siqo-arm-title"><?php echo esc_html( $table_name ); ?></h2>
			<?php if ( $table_session_active ) : ?>
				<p class="siqo-arm-note"><?php esc_html_e( 'Questo tavolo è già attivo.', 'studio-immens-quick-order' ); ?></p>
			<?php else : ?>
				<p class="siqo-arm-note"><?php esc_html_e( 'Questo tavolo non è attivo: aprilo per consentire gli ordini.', 'studio-immens-quick-order' ); ?></p>
				<button type="button" class="siqo-arm-open"><?php esc_html_e( 'Apri questo tavolo', 'studio-immens-quick-order' ); ?></button>
			<?php endif; ?>
			<p class="siqo-arm-status" role="status" aria-live="polite"></p>
		</div>
		<?php siqo_add_inline_js( <<<'JS'
			(function () {
				var panel = document.getElementById('siqo-arm-panel');
				if (!panel) {
					return;
				}
				var button = panel.querySelector('.siqo-arm-open');
				if (!button) {
					return;
				}
				button.addEventListener('click', function () {
					var status = panel.querySelector('.siqo-arm-status');
					var tableId = panel.getAttribute('data-table-id');
					var body = new FormData();

					body.append('action', 'siqo_table_open');
					body.append('_siqo_nonce', panel.getAttribute('data-nonce') || '');
					body.append('table_id', tableId);
					body.append('do', 'open');

					button.disabled = true;
					status.classList.remove('is-error');
					status.textContent = 'Apertura…';

					fetch(panel.getAttribute('data-ajax-url'), {
						method: 'POST',
						credentials: 'same-origin',
						body: body
					})
						.then(function (response) {
							return response.json();
						})
						.then(function (json) {
							if (!json || !json.success) {
								throw new Error(json && json.data && json.data.message ? json.data.message : 'Errore di comunicazione.');
							}

							panel.hidden = true;

							var notice = document.querySelector('#table_input .siqo-table-notice');
							if (notice) {
								notice.textContent = 'Tavolo attivo.';
							}

							var select = document.querySelector('#table_input select');
							if (select) {
								var option = select.querySelector('option[value="' + tableId + '"]');
								if (option) {
									option.disabled = false;
									option.textContent = panel.getAttribute('data-table-name') || option.textContent;
								}
								select.value = tableId;
							}
						})
						.catch(function (error) {
							status.textContent = error.message || 'Errore di comunicazione.';
							status.classList.add('is-error');
							button.disabled = false;
						});
				});
			})();
JS
		); ?>
	<?php endif; ?>

	<div style="display:none!important;">
		<div id="FO_select_variant_alert"><?php esc_html_e( 'Seleziona prima la variante', 'studio-immens-quick-order' );?></div>
		<div id="FO_warehouse_alert"><?php esc_html_e( 'Siamo spiacenti ma il prodotto non é al momento disponibile', 'studio-immens-quick-order' );?></div>
		<div id="FO_access_alert"><?php esc_html_e( 'Per poter effettuare ordini su questa pagina, é necessario Effettuare l\'accesso!', 'studio-immens-quick-order' );?></div>

		<div id="FO_favourite_alert"><?php esc_html_e( 'Il prodotto é già tra i favoriti', 'studio-immens-quick-order' );?></div>

		<div id="FO_home_url"><?php echo esc_attr(get_home_url());?></div>

		<div id="FO_woo_currency_sym"><?php echo esc_attr(get_woocommerce_currency_symbol());?></div>

		<?php siqo_add_inline_css( '#eltdf-back-to-top{margin-bottom:120px!important;}' ); ?>
	</div>

	<div class="siqo-customer-shell">
		<div class="siqo-customer-topline">
			<div class="siqo-lang-switch" role="group" aria-label="<?php esc_attr_e( 'Lingua', 'studio-immens-quick-order' ); ?>">
				<a class="siqo-lang-link<?php echo 'it' === siqo_menu_lang() ? ' is-active' : ''; ?>" data-siqo-lang="it" href="<?php echo esc_url( add_query_arg( 'lang', 'it' ) ); ?>">IT</a>
				<a class="siqo-lang-link<?php echo 'en' === siqo_menu_lang() ? ' is-active' : ''; ?>" data-siqo-lang="en" href="<?php echo esc_url( add_query_arg( 'lang', 'en' ) ); ?>">EN</a>
			</div>
		</div>
		<script>window.SIQO_MENU_LANG = <?php echo wp_json_encode( siqo_menu_lang() ); ?>;</script>
		<section class="siqo-customer-hero">
			<div class="siqo-customer-hero-copy">
				<p class="siqo-eyebrow"><?php echo $table_name ? esc_html( $table_name ) : esc_html( siqo_menu_t( 'Menù digitale', 'Digital menu' ) ); ?></p>
				<h1><?php echo esc_html( siqo_menu_t( 'Cosa desideri?', 'What would you like?' ) ); ?></h1>
				<p class="siqo-customer-sub"><?php echo esc_html( siqo_menu_t( 'Sfoglia il menù, aggiungi i piatti e invia l’ordine dal tuo tavolo.', 'Browse the menu, add dishes and send your order from your table.' ) ); ?></p>
			</div>
			<?php if ( $table_name ) { ?>
				<span class="siqo-hero-table">
					<span class="dashicons dashicons-location" aria-hidden="true"></span>
					<?php echo esc_html( $table_name ); ?>
				</span>
			<?php } ?>
		</section>

		<section class="siqo-order-tracker" id="siqo-order-tracker" hidden aria-live="polite">
			<div class="siqo-order-tracker-head">
				<span class="siqo-order-tracker-kicker"><?php echo esc_html( siqo_menu_t( 'Il tuo ordine', 'Your order' ) ); ?></span>
				<strong data-siqo-tracker-id></strong>
			</div>
			<div class="siqo-order-tracker-main">
				<span class="siqo-tracker-stage" data-siqo-tracker-stage><?php echo esc_html( siqo_menu_t( 'In attesa', 'Waiting' ) ); ?></span>
				<span class="siqo-tracker-meta" data-siqo-tracker-meta></span>
			</div>
			<div class="siqo-tracker-steps" aria-hidden="true">
				<span data-siqo-tracker-step="new"></span>
				<span data-siqo-tracker-step="in_progress"></span>
				<span data-siqo-tracker-step="ready"></span>
				<span data-siqo-tracker-step="served"></span>
			</div>
			<p class="siqo-tracker-hint"><?php echo esc_html( siqo_menu_t( 'Lo stato si aggiorna automaticamente.', 'Status updates automatically.' ) ); ?></p>
		</section>

		<div class="siqo-customer-toolbar">
			<label class="siqo-search-field">
				<span class="dashicons dashicons-search" aria-hidden="true"></span>
				<input id="siqo-menu-search" type="search" oninput="SIQO_search_for_all(this)" placeholder="<?php echo esc_attr( siqo_menu_t( 'Cerca nel menù…', 'Search the menu…' ) ); ?>" autocomplete="off">
			</label>
			<span class="siqo-toolbar-note"><?php echo esc_html( $product_count ); ?> <?php echo esc_html( siqo_menu_t( 'prodotti', 'products' ) ); ?></span>
		</div>

		<?php if ( ! empty( $allergen_filter_terms ) ) : ?>
			<div class="siqo-allergen-filter siqo-allergen-filter-top" data-siqo-allergen-filter>
				<p class="siqo-allergen-title"><?php echo esc_html( siqo_menu_t( 'Allergeni', 'Allergens' ) ); ?> <span><?php echo esc_html( siqo_menu_t( 'Seleziona gli allergeni da escludere', 'Select allergens to exclude' ) ); ?></span></p>
				<div class="siqo-allergen-chips">
					<?php foreach ( $allergen_filter_terms as $allergen_term ) : ?>
						<button type="button" class="siqo-allergen-chip" data-siqo-allergen="<?php echo esc_attr( $allergen_term->term_id ); ?>" aria-pressed="false">
							<?php echo esc_html( $allergen_term->name ); ?>
						</button>
					<?php endforeach; ?>
					<button type="button" class="siqo-allergen-clear" data-siqo-allergen-clear hidden>
						<?php echo esc_html( siqo_menu_t( 'Mostra tutti', 'Show all' ) ); ?>
					</button>
				</div>
			</div>
		<?php endif; ?>

		<div class="siqo-customer-layout">
			<aside class="siqo-customer-sidebar">
				<p class="siqo-sidebar-label"><?php echo esc_html( siqo_menu_t( 'Categorie', 'Categories' ) ); ?></p>
				<nav class="siqo-category-nav" aria-label="<?php esc_attr_e( 'Categorie del menù', 'studio-immens-quick-order' ); ?>">
					<a class="siqo-cat-link" data-category-link="FO_favourite" data-fav-link href="#FO_favourite" hidden>
						<span class="siqo-cat-icon dashicons dashicons-heart" aria-hidden="true"></span>
						<span class="siqo-cat-name"><?php echo esc_html( siqo_menu_t( 'Preferiti', 'Favourites' ) ); ?></span>
					</a>
					<?php foreach ( $products as $key => $value ) {
						/*
						 * `$key` e' lo SLUG della categoria, non il nome.
						 * Cercarlo con `get_term_by( 'name', ... )` falliva sempre:
						 * nessuna thumbnail e il menu mostrava lo slug grezzo
						 * ("pizze-bianche-e-speciali" invece di "Pizze Bianche e Speciali").
						 */
						$term = get_term_by( 'slug', $key, 'product_cat' );
						if ( ! $term ) {
							$term = get_term_by( 'name', $key, 'product_cat' );
						}
						$term_meta = ( SIQOcheck( $term ) ) ? get_term_meta( $term->term_id ) : false;
						$image = ( isset( $term_meta['thumbnail_id'] ) ) ? wp_get_attachment_image_src( $term_meta['thumbnail_id'][0] ) : array( '0' );
						$thumb_url = ( ! empty( $image[0] ) && '0' !== (string) $image[0] ) ? $image[0] : '';
						$cat_label = ( $term && ! is_wp_error( $term ) && '' !== $term->name ) ? $term->name : $key;
						$cat_id = 'cat-' . sanitize_title( $key );
						?>
						<a class="siqo-cat-link" data-category-link="<?php echo esc_attr( $cat_id ); ?>" href="#<?php echo esc_attr( $cat_id ); ?>">
							<?php if ( $thumb_url ) { ?>
								<img class="siqo-cat-thumb" src="<?php echo esc_url( $thumb_url ); ?>" alt="" loading="lazy">
							<?php } else { ?>
								<span class="siqo-cat-dot" aria-hidden="true"><?php echo esc_html( mb_substr( $cat_label, 0, 1 ) ); ?></span>
							<?php } ?>
							<span class="siqo-cat-name"><?php echo esc_html( $cat_label ); ?></span>
							<small><?php echo esc_html( count( $value ) ); ?></small>
						</a>
					<?php } ?>
				</nav>
				<div class="siqo-sidebar-foot">
					<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
					<p><?php echo esc_html( siqo_menu_t( 'Tocca un piatto per ingredienti e varianti.', 'Tap a dish for ingredients and options.' ) ); ?></p>
				</div>
			</aside>

			<main class="siqo-customer-menu">
				<div id="products_container" class="siqo-menu-sections">
					<section class="siqo-menu-section siqo-favourites-section" id="FO_favourite" data-category="FO_favourite" hidden>
						<header class="siqo-menu-section-head">
							<span class="siqo-menu-section-icon dashicons dashicons-heart" aria-hidden="true"></span>
							<div class="siqo-menu-section-title">
								<p class="siqo-eyebrow"><?php echo esc_html( siqo_menu_t( 'La tua selezione', 'Your selection' ) ); ?></p>
								<h2><?php echo esc_html( siqo_menu_t( 'Preferiti', 'Favourites' ) ); ?></h2>
							</div>
						</header>
						<div class="FO_favourites_container SIQO_favourites_container siqo-menu-grid"></div>
					</section>

					<?php SIQO_products_for_div_loop( $products ); ?>
				</div>
				<p class="siqo-search-empty" id="siqo-search-empty" hidden>
					<?php echo esc_html( siqo_menu_t( 'Nessun piatto trovato. Prova con un altro termine.', 'No dishes found. Try another search.' ) ); ?>
				</p>
			</main>
		</div>
	</div>



		<div class="FO_show_order_summary" onclick="Show_SIQO_Front_Float()">
			<strong class="text_white" style="z-index:99;"> 
				<?php echo esc_html( siqo_menu_t( 'ORDINE', 'ORDER' ) ); ?> 
			</strong>
			<strong id="FO_order_live_count" class="text_white" style="z-index:99;">0</strong>
			<img class="FO_img_summary" src="" style="display:none;"><?php  ?>
		</div>
		
		<?php SIQO_Advanced_prod_card(); ?>
		
		<div id="FO_Front_Float">
			<button type="button" class="Hide_FO_Front_Float" onclick="Hide_SIQO_Front_Float()" aria-label="<?php esc_attr_e( 'Chiudi', 'studio-immens-quick-order' ); ?>">
				<?php echo esc_html( siqo_menu_t( 'CHIUDI', 'CLOSE' ) ); ?>
			</button>
	<!-- .unbind("hover"); -->
	<!-- onclick="jQuery(this).animate({left:'0%'});" -->
	
			<header class="siqo-drawer-head">
				<p class="siqo-eyebrow"><?php echo esc_html( siqo_menu_t( 'Ordine', 'Order' ) ); ?></p>
				<h2><?php echo esc_html( siqo_menu_t( 'Il tuo ordine', 'Your order' ) ); ?></h2>
			</header>

			<div id="FO_sum_order">
			</div>

<?php 
	if ( !SIQO_get_meta('fo_allow_menu_order') ) {
		$net_info['is_local'] = false;
	}
	$net_info['is_local'] = true;
?>
			<div id="order_actions">
				<input type="hidden" id="FO_order_index" name="FO_order_index" value="10000">
				<?php
				$nonce = wp_create_nonce( 'SIQO_front_order_ajax' );
				?>
				<input type="hidden" id="_siqononce_front_order_ajax" name="_siqononce_front_order_ajax" value="<?php echo esc_attr( $nonce ); ?>" />
				<input type="hidden" name="t" value="<?php echo esc_attr( $table_key_field ); ?>" />

				<p><?php echo esc_html( siqo_menu_t( 'Varianti Prodotti', 'Product options' ) );?>
					<div id="FOProdNumber" style="margin-left:15px">0</div>
				</p>

				<div id="table_input">
					<?php if ( $table_notice ) { ?>
						<p class="siqo-table-notice"><?php echo esc_html( $table_notice ); ?></p>
					<?php } ?>
					<select class="fo-select" name="table_name_cpt">
					<option value=""> <?php echo esc_html( siqo_menu_t( 'Seleziona il Tavolo', 'Select table' ) );?> </option>
					<?php
					$active_ids = class_exists( 'SIQO_Table_Sessions' ) ? SIQO_Table_Sessions::active_table_ids() : array();
					foreach ( $tavoli as $tavolo ) {
						$is_table_active = in_array( (int) $tavolo->ID, $active_ids, true );
						?>
						<option value="<?php echo esc_attr( $tavolo->ID ); ?>"<?php selected( $table_id_valid, $tavolo->ID ); ?><?php disabled( ! $is_table_active ); ?>><?php echo esc_html( $tavolo->post_title ); ?><?php echo $is_table_active ? '' : ' — ' . esc_html( siqo_menu_t( 'non attivo', 'not active' ) ); ?></option>
					<?php } ?>
					</select>
					<?php
					/*
					 * Il selettore deve riflettere i tavoli aperti ADESSO.
					 * La pagina può essere servita da cache e l'operatore può
					 * aprire il tavolo dopo: a ogni apertura del menu e al
					 * caricamento si rileggono gli stati dal server.
					 */
					$siqo_active_suffix = ' — ' . siqo_menu_t( 'non attivo', 'not active' );
					siqo_add_inline_js(
						'(function(){
							var select = document.querySelector("#table_input select[name=\\"table_name_cpt\\"]");
							if (!select || !window.fetch) { return; }
							var ajaxUrl = ' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';
							var suffix = ' . wp_json_encode( $siqo_active_suffix ) . ';
							var busy = false;
							function refresh(){
								if (busy) { return; }
								busy = true;
								var body = new URLSearchParams();
								body.append("action", "siqo_tables_active");
								fetch(ajaxUrl, { method: "POST", credentials: "same-origin", body: body })
									.then(function(response){ return response.json(); })
									.then(function(json){
										if (!json || !json.success || !json.data || !json.data.tables) { return; }
										var map = {};
										json.data.tables.forEach(function(table){ map[String(table.id)] = table; });
										Array.prototype.forEach.call(select.options, function(option){
											if (!option.value) { return; }
											var table = map[option.value];
											if (!table) { return; }
											option.textContent = table.name + (table.active ? "" : suffix);
											option.disabled = !table.active;
										});
									})
									.catch(function(){})
									.then(function(){ busy = false; });
							}
							["focus", "mousedown", "touchstart"].forEach(function(eventName){
								select.addEventListener(eventName, refresh, { passive: true });
							});
							refresh();
						})();'
					);
					?>
				</div>

				<div class="FO_order_sub" id="submit_order" onclick="SIQO_validate_order_form_ajax(this);">
					<?php echo esc_html( siqo_menu_t( 'AVVIA ORDINE', 'START ORDER' ) ); ?>
				</div>

			</div>
		</div>
	
		<?php siqo_add_inline_js( <<<'JS'
			function SIQO_ajax_form_height(){
				var formVal = window.innerHeight - jQuery("#order_actions").height() - 70;
				jQuery("#FO_sum_order").css("height", formVal );
			}
			window.addEventListener('scroll', SIQO_ajax_form_height);
			window.addEventListener('resize', SIQO_ajax_form_height);
			SIQO_ajax_form_height();

			jQuery(window).on('load', function() {
				jQuery(".FOloadingCardPublicMain").fadeOut(200);
			});

			(function(){
				var cartLink = document.querySelector('[data-siqo-cart]');
				if (cartLink) {
					cartLink.addEventListener('click', function(event){
						event.preventDefault();
						if (typeof Show_SIQO_Front_Float === 'function') {
							Show_SIQO_Front_Float();
						}
					});
				}

				var liveCount = document.getElementById('FO_order_live_count');
				var cartBadge = document.querySelector('[data-siqo-cart-count]');
				if (liveCount && cartBadge) {
					var syncCart = function(){
						cartBadge.textContent = (liveCount.textContent || '0').trim() || '0';
					};
					new MutationObserver(syncCart).observe(liveCount, { childList: true, subtree: true, characterData: true });
					syncCart();
				}

				var favourites = document.querySelector('.FO_favourites_container');
				var favouritesSection = document.querySelector('.siqo-favourites-section');
				var favouritesLink = document.querySelector('[data-fav-link]');
				var refreshFavourites = function(){
					var hasFavourites = !!(favourites && favourites.querySelector('.foProdCard'));
					if (favouritesSection) {
						favouritesSection.hidden = !hasFavourites;
					}
					if (favouritesLink) {
						favouritesLink.hidden = !hasFavourites;
					}
				};
				if (favourites) {
					new MutationObserver(refreshFavourites).observe(favourites, { childList: true });
					refreshFavourites();
				}

				var categoryLinks = Array.prototype.slice.call(document.querySelectorAll('.siqo-cat-link[data-category-link]'));
				var categorySections = Array.prototype.slice.call(document.querySelectorAll('.siqo-menu-section[data-category]'));
				var setActiveCategory = function(id){
					categoryLinks.forEach(function(link){
						link.classList.toggle('is-active', link.getAttribute('data-category-link') === id);
					});
				};
				var updateActiveCategory = function(){
					var threshold = window.scrollY + 180;
					var current = '';
					categorySections.forEach(function(section){
						if (!section.hidden && section.getBoundingClientRect().top + window.scrollY <= threshold) {
							current = section.id;
						}
					});
					setActiveCategory(current);
				};
				window.addEventListener('scroll', updateActiveCategory, { passive: true });
				window.addEventListener('resize', updateActiveCategory);
				categoryLinks.forEach(function(link){
					link.addEventListener('click', function(){
						var searchInput = document.getElementById('siqo-menu-search');
						if (searchInput && searchInput.value !== '' && typeof SIQO_search_for_all === 'function') {
							searchInput.value = '';
							SIQO_search_for_all(searchInput);
						}
						setActiveCategory(link.getAttribute('data-category-link'));
					});
				});
				updateActiveCategory();
			})();
JS
		); ?>
	</div>
</div>
<?php
// if ( isset($_POST['submit']) && $_POST['submit'] == 'submit' ) {
// 	flash_orders_ordination();
// }
}






