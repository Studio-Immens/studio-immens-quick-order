<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$siqo_station_timer_file = plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-station-timer.php';
if ( file_exists( $siqo_station_timer_file ) ) {
	require_once $siqo_station_timer_file;
}
unset( $siqo_station_timer_file );

$siqo_table_ops_file = plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-table-ops.php';
if ( file_exists( $siqo_table_ops_file ) ) {
	require_once $siqo_table_ops_file;
}
unset( $siqo_table_ops_file );

$siqo_table_billing_file = plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-table-billing.php';
if ( file_exists( $siqo_table_billing_file ) ) {
	require_once $siqo_table_billing_file;
}
unset( $siqo_table_billing_file );

$siqo_pay_editor_file = plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-pay-editor.php';
if ( file_exists( $siqo_pay_editor_file ) ) {
	require_once $siqo_pay_editor_file;
}
unset( $siqo_pay_editor_file );

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Station orders read custom order meta tables.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only station filter.

require_once __DIR__ . '/template/station-table-sessions.php';

define( 'SIQO_STATION_VERSION', '1.0.5' );
define( 'SIQO_STATION_TAXONOMY', 'siqo_preparation_points' );
define( 'SIQO_STATION_META_KEY', '_siqo_station_status' );
define( 'SIQO_STATION_PAGE_SLUG', 'ordini-reparti' );

/*
 * Stato dell'ordine per la sala (cucina/bar), indipendente dal pagamento.
 *
 * WooCommerce resta la fonte per pagamento e fatturazione: qui si traccia
 * solo il ciclo operativo del servizio, così chi è in cucina non deve
 * cambiare lo stato del pagamento per dire che un piatto è pronto.
 */
define( 'SIQO_ORDER_STAGE_META', '_siqo_order_stage' );
define( 'SIQO_ORDER_STAGE_AT_META', '_siqo_order_stage_at' );
define( 'SIQO_ORDER_STAGE_BY_META', '_siqo_order_stage_by' );

function siqo_order_stages() {
	return array(
		'new'         => array(
			'label'  => __( 'Nuovo', 'studio-immens-quick-order' ),
			'action' => __( 'Inizia', 'studio-immens-quick-order' ),
			'next'   => 'in_progress',
			'prev'   => '',
		),
		'in_progress' => array(
			'label'  => __( 'In lavorazione', 'studio-immens-quick-order' ),
			'action' => __( 'Pronto', 'studio-immens-quick-order' ),
			'next'   => 'ready',
			'prev'   => 'new',
		),
		'ready'       => array(
			'label'  => __( 'Pronto', 'studio-immens-quick-order' ),
			'action' => __( 'Consegnato', 'studio-immens-quick-order' ),
			'next'   => 'served',
			'prev'   => 'in_progress',
		),
		'served'      => array(
			'label'  => __( 'Consegnato', 'studio-immens-quick-order' ),
			'action' => '',
			'next'   => '',
			'prev'   => 'ready',
		),
	);
}

function siqo_order_stage( $order ) {
	if ( ! $order instanceof WC_Order ) {
		$order = wc_get_order( $order );
	}
	if ( ! $order ) {
		return 'new';
	}

	$stage   = (string) $order->get_meta( SIQO_ORDER_STAGE_META );
	$stages  = siqo_order_stages();

	return isset( $stages[ $stage ] ) ? $stage : 'new';
}

function siqo_order_stage_label( $stage ) {
	$stages = siqo_order_stages();
	return isset( $stages[ $stage ] ) ? $stages[ $stage ]['label'] : $stages['new']['label'];
}


/**
 * Un ordine in attesa di approvazione pagato non deve restare bloccato.
 *
 * Il flusso di pagamento porta l'ordine fuori dagli stati accettati dal
 * gestore di approvazione (409) mentre Pro non stampa gli ordini `pending`:
 * soldi incassati, nulla stampato. Al pagamento lo stato viene quindi
 * promosso ad `approved` e viene emesso `siqo_order_approved`, cosi' le
 * regole di stampa esistenti possono girare. Questo callback non stampa
 * nulla direttamente ed e' idempotente (agisce solo su `pending`).
 *
 * @param int $order_id       Order ID.
 * @param int $table_id       Unused, kept for the hook signature.
 * @param int $table_name_cpt Unused, kept for the hook signature.
 * @return void
 */
function siqo_station_auto_approve_paid_order( $order_id, $table_id = 0, $table_name_cpt = 0 ) {
	$order_id = absint( $order_id );
	if ( ! $order_id || ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}

	$siqo_dead_statuses = array( 'cancelled', 'refunded', 'failed', 'trash' );
	if ( in_array( (string) $order->get_status(), $siqo_dead_statuses, true ) ) {
		return;
	}

	if ( 'pending' !== (string) $order->get_meta( '_siqo_approval' ) ) {
		return;
	}

	$siqo_lock = 'siqo_approval_lock_' . $order_id;
	if ( ! add_option( $siqo_lock, time(), '', false ) ) {
		$siqo_locked_at = (int) get_option( $siqo_lock );
		if ( $siqo_locked_at && ( time() - $siqo_locked_at ) < 120 ) {
			return;
		}
		update_option( $siqo_lock, time(), false );
	}

	$order = wc_get_order( $order_id );
	if ( ! $order || in_array( (string) $order->get_status(), $siqo_dead_statuses, true ) || 'pending' !== (string) $order->get_meta( '_siqo_approval' ) ) {
		delete_option( $siqo_lock );
		return;
	}

	$order->update_meta_data( '_siqo_approval', 'approved' );
	$order->add_order_note( __( 'Approvato automaticamente al pagamento.', 'studio-immens-quick-order' ) );
	$order->save();

	do_action( 'siqo_order_approved', $order_id );

	delete_option( $siqo_lock );
}

/**
 * Recupera la sessione quando un ordine in attesa di approvazione viene
 * annullato, rimborsato o cestinato fuori dalla postazione (wp-admin, plugin
 * o gateway).
 *
 * Senza questo recupero la sessione resterebbe in `awaiting_approval`, il
 * meta `_siqo_approval` resterebbe `pending` (l'endpoint di approvazione
 * risponde 409 e Pro non stampa gli ordini `pending`) e, poiche'
 * register_order() richiede `status = 'open'`, ogni nuovo ordine del tavolo
 * verrebbe rifiutato fino alla scadenza della sessione.
 *
 * Il meta viene scritto per primo: una seconda esecuzione (doppio hook o
 * doppio evento) trova `rejected` e non tocca piu' i contatori.
 *
 * @param int           $order_id Order ID.
 * @param WC_Order|null $order    Order instance when the hook provides it.
 * @return void
 */
function siqo_station_release_cancelled_order( $order_id, $order = null ) {
	$order_id = absint( $order_id );
	if ( ! $order_id || ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	if ( ! $order instanceof WC_Order || $order->get_id() !== $order_id ) {
		$order = wc_get_order( $order_id );
	}
	if ( ! $order ) {
		return;
	}

	if ( 'pending' !== (string) $order->get_meta( '_siqo_approval' ) ) {
		return;
	}

	$session_id = (int) $order->get_meta( '_siqo_session_id' );
	$total      = (float) $order->get_total();

	$order->update_meta_data( '_siqo_approval', 'rejected' );
	$order->save_meta_data();
	$order->add_order_note( __( 'Ordine annullato fuori dalla postazione.', 'studio-immens-quick-order' ) );

	if ( ! $session_id || ! class_exists( 'SIQO_Table_Sessions' ) ) {
		return;
	}

	SIQO_Table_Sessions::release_order( $session_id, $total );

	global $wpdb;
	$wpdb->query(
		$wpdb->prepare(
			"UPDATE %i SET status = 'open' WHERE id = %d AND status = 'awaiting_approval'",
			SIQO_Table_Sessions::table_name(),
			$session_id
		)
	);
}

/**
 * Close the table session behind a paid order.
 *
 * The table payment flow (SIQO_flash_tab_pay_ajax -> SIQO_flash_tab_order_ajax with
 * $clear = true) fires `siqo_table_paid`; gateways that mark an order as paid fire
 * `woocommerce_payment_complete`. Both carry the order's `_siqo_session_id`, so the
 * session is the source of truth and closing it twice is a no-op. When the meta is
 * missing (legacy or admin order) the table post ID passed by `siqo_table_paid` is
 * used as a fallback.
 *
 * `woocommerce_order_status_processing` is intentionally NOT hooked: approving the
 * first order moves it to `processing` while the table must stay open.
 *
 * @param int $order_id       Order ID.
 * @param int $table_id       Table post ID passed by `siqo_table_paid`.
 * @param int $table_name_cpt Unused, kept for the hook signature.
 * @return bool True when a table session was closed by this call.
 */
function siqo_station_close_paid_table_session( $order_id, $table_id = 0, $table_name_cpt = 0 ) {
	$order_id = absint( $order_id );
	if ( ! $order_id || ! class_exists( 'SIQO_Table_Sessions' ) || ! function_exists( 'wc_get_order' ) ) {
		return false;
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return false;
	}

	$session_id = (int) $order->get_meta( '_siqo_session_id' );
	if ( $session_id ) {
		$session = SIQO_Table_Sessions::get( $session_id );
		if ( ! $session || ! in_array( (string) $session->status, array( 'open', 'awaiting_approval' ), true ) ) {
			return false;
		}

		SIQO_Table_Sessions::close( (int) $session->table_id, 'closed' );
		return true;
	}

	$table_id = absint( $table_id );
	if ( $table_id && 'siqo_tables' === get_post_type( $table_id ) && SIQO_Table_Sessions::get_active_for_table( $table_id ) ) {
		SIQO_Table_Sessions::close( $table_id, 'closed' );
		return true;
	}

	return false;
}
add_action( 'siqo_table_paid', 'siqo_station_auto_approve_paid_order', 15, 3 );
add_action( 'woocommerce_payment_complete', 'siqo_station_auto_approve_paid_order', 15, 1 );
add_action( 'siqo_table_paid', 'siqo_station_close_paid_table_session', 20, 3 );
add_action( 'woocommerce_payment_complete', 'siqo_station_close_paid_table_session', 20, 1 );
add_action( 'siqo_table_paid', 'siqo_station_close_source_orders', 30, 3 );
add_action( 'woocommerce_order_status_cancelled', 'siqo_station_release_cancelled_order', 20, 2 );
add_action( 'woocommerce_order_status_refunded', 'siqo_station_release_cancelled_order', 20, 2 );
// `woocommerce_order_status_trashed` non esiste: entrambi i data store (CPT e HPOS) usano `woocommerce_trash_order`.
add_action( 'woocommerce_before_trash_order', 'siqo_station_release_cancelled_order', 20, 2 );
add_action( 'woocommerce_trash_order', 'siqo_station_release_cancelled_order', 20, 1 );

/**
 * Chiude gli ordini sorgente quando il conto del tavolo viene incassato.
 *
 * Il pagamento crea un ordine consolidato; senza questo passaggio gli
 * ordini originali restano `pending` per sempre. Li colleghiamo al conto
 * pagato e li portiamo a `completed`, spegnendo il fiscale: il documento
 * è uno solo, quello del conto.
 *
 * @param int    $paid_order_id Ordine consolidato pagato.
 * @param int    $table_id      Tavolo.
 * @param string $table_name    Nome tavolo.
 * @return void
 */
function siqo_station_close_source_orders( $paid_order_id, $table_id, $table_name ) {
	$paid_order_id = absint( $paid_order_id );
	if ( $paid_order_id <= 0 ) {
		return;
	}

	$paid = wc_get_order( $paid_order_id );
	if ( ! $paid ) {
		return;
	}

	$source_ids = array();
	foreach ( $paid->get_meta_data() as $meta ) {
		$key = (string) $meta->key;
		if ( false === strpos( $key, '}order-' ) || ! is_scalar( $meta->value ) ) {
			continue;
		}

		$source_id = absint( $meta->value );
		if ( $source_id > 0 && $source_id !== $paid_order_id ) {
			$source_ids[ $source_id ] = true;
		}
	}

	foreach ( array_keys( $source_ids ) as $source_id ) {
		$source = wc_get_order( $source_id );
		if ( ! $source ) {
			continue;
		}
		if ( $source->get_meta( '_siqo_paid_by_order' ) ) {
			continue;
		}
		if ( in_array( (string) $source->get_status(), array( 'cancelled', 'refunded', 'failed', 'trash' ), true ) ) {
			continue;
		}

		// Il documento fiscale è quello del conto, non dei singoli giri.
		if ( class_exists( 'SIQO_Fiscal_Router' ) && method_exists( 'SIQO_Fiscal_Router', 'set_emit_flag' ) ) {
			SIQO_Fiscal_Router::set_emit_flag( $source_id, false );
		}

		$source->update_meta_data( '_siqo_paid_by_order', $paid_order_id );
		if ( function_exists( 'siqo_payment_is_external' ) && siqo_payment_is_external() ) {
			$source->update_meta_data( '_siqo_paid_external', 1 );
		}

		$source->add_order_note(
			sprintf(
				/* translators: %d: paid order id. */
				__( 'Chiuso dal conto #%d.', 'studio-immens-quick-order' ),
				$paid_order_id
			)
		);
		$source->save_meta_data();

		if ( 'completed' !== (string) $source->get_status() ) {
			$source->update_status( 'completed', __( 'Chiuso dal conto del tavolo.', 'studio-immens-quick-order' ) );
		}
	}
}

add_action( 'init', 'siqo_station_register_taxonomy', 0 );
function siqo_station_register_taxonomy() {
	$labels = array(
		'name'                       => __( 'Punti di preparazione', 'studio-immens-quick-order' ),
		'singular_name'              => __( 'Punto di preparazione', 'studio-immens-quick-order' ),
		'menu_name'                  => __( 'Punti di preparazione', 'studio-immens-quick-order' ),
		'all_items'                  => __( 'Tutti i punti', 'studio-immens-quick-order' ),
		'edit_item'                  => __( 'Modifica punto', 'studio-immens-quick-order' ),
		'view_item'                  => __( 'Visualizza punto', 'studio-immens-quick-order' ),
		'update_item'                => __( 'Aggiorna punto', 'studio-immens-quick-order' ),
		'add_new_item'               => __( 'Aggiungi punto', 'studio-immens-quick-order' ),
		'new_item_name'              => __( 'Nuovo punto', 'studio-immens-quick-order' ),
		'search_items'               => __( 'Cerca punti', 'studio-immens-quick-order' ),
		'not_found'                  => __( 'Nessun punto trovato', 'studio-immens-quick-order' ),
		'not_found_in_trash'         => __( 'Nessun punto nel cestino', 'studio-immens-quick-order' ),
		'back_to_items'              => __( 'Torna ai punti', 'studio-immens-quick-order' ),
		'separate_items_with_commas' => __( 'Separa i punti con la virgola', 'studio-immens-quick-order' ),
		'add_or_remove_items'        => __( 'Aggiungi o rimuovi punti', 'studio-immens-quick-order' ),
		'choose_from_most_used'      => __( 'Scegli tra i punti più usati', 'studio-immens-quick-order' ),
	);

	register_taxonomy(
		SIQO_STATION_TAXONOMY,
		array( 'product', 'product_variation', 'siqo_flash_product' ),
		array(
			'labels'            => $labels,
			'public'            => false,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_in_nav_menus' => false,
			'show_in_rest'      => true,
			'hierarchical'      => false,
			'rewrite'           => false,
			'query_var'         => false,
			'show_admin_column' => true,
		)
	);
}

add_action( 'init', 'siqo_station_ensure_page', 20 );
function siqo_station_ensure_page() {
	$slug    = SIQO_STATION_PAGE_SLUG;
	$content = '<!-- wp:shortcode -->[SIQO_station_orders_section]<!-- /wp:shortcode -->';
	$page    = get_page_by_path( $slug );

	if ( ! $page ) {
		$page_id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => __( 'Ordini Reparti', 'studio-immens-quick-order' ),
				'post_name'      => $slug,
				'post_content'   => $content,
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			)
		);

		if ( is_wp_error( $page_id ) ) {
			return;
		}

		update_post_meta( $page_id, '_siqo_station_page_version', SIQO_STATION_VERSION );
		if ( function_exists( 'SIQO_update_meta' ) ) {
			SIQO_update_meta( 'page_id_' . $slug, $page_id, 'page_id' );
		}
		return;
	}

	if ( get_post_meta( $page->ID, '_siqo_station_page_version', true ) !== SIQO_STATION_VERSION ) {
		wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => $content,
			)
		);
		update_post_meta( $page->ID, '_siqo_station_page_version', SIQO_STATION_VERSION );
	}

	if ( function_exists( 'SIQO_get_meta' ) && function_exists( 'SIQO_update_meta' ) ) {
		if ( (int) SIQO_get_meta( 'page_id_' . $slug ) !== (int) $page->ID ) {
			SIQO_update_meta( 'page_id_' . $slug, $page->ID, 'page_id' );
		}
	}
}

function siqo_station_user_can_access() {
	if ( function_exists( 'SIQO_access_autorization' ) && SIQO_access_autorization() ) {
		return true;
	}

	return current_user_can( 'manage_woocommerce' );
}

add_shortcode( 'SIQO_station_orders_section', 'siqo_station_orders_shortcode' );
function siqo_station_orders_shortcode() {
	siqo_station_enqueue_assets();
	return siqo_station_orders_render();
}

function siqo_station_enqueue_assets() {
	/*
	 * Versione basata sull'ora di modifica del file.
	 *
	 * Con una costante fissa l'URL resta identico a ogni deploy e Cloudflare
	 * continua a servire il CSS/JS vecchio dalla cache. Usando la mtime l'URL
	 * cambia da solo, senza dover bumpare la versione del plugin.
	 */
	$css_path = plugin_dir_path( __FILE__ ) . 'css/siqo-station-orders.css';
	$js_path  = plugin_dir_path( __FILE__ ) . 'js/siqo-station-orders.js';
	$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : SIQO_STATION_VERSION;
	$js_ver   = file_exists( $js_path ) ? (string) filemtime( $js_path ) : SIQO_STATION_VERSION;

	wp_enqueue_style(
		'siqo-station-orders',
		plugins_url( 'css/siqo-station-orders.css', __FILE__ ),
		array(),
		$css_ver
	);

	wp_enqueue_script(
		'siqo-station-orders',
		plugins_url( 'js/siqo-station-orders.js', __FILE__ ),
		array(),
		$js_ver,
		true
	);
}

function siqo_station_orders_render( $embedded = false ) {
	if ( ! siqo_station_user_can_access() ) {
		return '<div class="siqo-station-denied">' . esc_html__( 'Non hai i permessi per visualizzare gli ordini dei reparti.', 'studio-immens-quick-order' ) . '</div>';
	}

	$station = '__all';
	if ( isset( $_GET['station'] ) ) {
		$requested = sanitize_key( wp_unslash( $_GET['station'] ) );
		if ( siqo_station_is_valid_station( $requested ) ) {
			$station = $requested;
		}
	}

	$data   = siqo_station_get_orders_data();
	$counts = siqo_station_get_counts( $data );

	$sounds = array(
		'siqo-chime-soft.mp3'   => __( 'Campanella soft', 'studio-immens-quick-order' ),
		'siqo-chime-bright.mp3' => __( 'Campanella bright', 'studio-immens-quick-order' ),
		'siqo-double-bell.mp3'  => __( 'Doppia campanella', 'studio-immens-quick-order' ),
		'siqo-low-alert.mp3'    => __( 'Avviso basso', 'studio-immens-quick-order' ),
		'synth-dingdong'        => __( 'Ding-dong (campanello)', 'studio-immens-quick-order' ),
		'synth-tril3'           => __( 'Trillo triplo', 'studio-immens-quick-order' ),
		'synth-alarm'           => __( 'Allarme cucina', 'studio-immens-quick-order' ),
		'synth-bell-deep'       => __( 'Campana profonda', 'studio-immens-quick-order' ),
		'synth-chime-up'        => __( 'Salita arpeggio', 'studio-immens-quick-order' ),
	);
	$synth_sounds  = array( 'synth-dingdong', 'synth-tril3', 'synth-alarm', 'synth-bell-deep', 'synth-chime-up' );
	$audio_base    = plugins_url( 'includes/audio/', SIQO_PLUGIN_FILE );
	$saved_audio  = basename( (string) SIQO_get_meta( 'siqo_notify_audio' ) );
	$default_sound = isset( $sounds[ $saved_audio ] ) ? $saved_audio : 'siqo-chime-soft.mp3';

	if ( function_exists( 'siqo_add_inline_css' ) ) {
		/*
		 * Il tema mostra un pulsante flottante "torna su" in basso a destra:
		 * su questa pagina copre i pulsanti delle card e finisce anche nella
		 * stampa. Qui non serve.
		 */
		siqo_add_inline_css( '#eltdf-back-to-top, .eltdf-back-to-top, #back-to-top, .back-to-top { display:none!important; }' );
	}

	ob_start();
	if ( ! $embedded ) {
		echo '<div id="siqo-app" class="siqo-app siqo-app-staff siqo-station-app" data-theme="dark">';
		SIQO_Management::render_bar( 'staff' );
		echo '<main class="siqo-main">';
	}
	?>
	<div id="siqo-station-orders"
		data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-nonce="<?php echo esc_attr( wp_create_nonce( 'siqo_station_orders' ) ); ?>"
		data-active-station="<?php echo esc_attr( $station ); ?>"
		data-channel-filter="all"
		data-total-orders="<?php echo esc_attr( isset( $counts['__all'] ) ? $counts['__all'] : 0 ); ?>"
		data-server-now="<?php echo esc_attr( time() ); ?>"
		data-timer-minute="<?php echo esc_attr__( 'minuto trascorso', 'studio-immens-quick-order' ); ?>"
		data-timer-minutes="<?php echo esc_attr__( 'minuti trascorsi', 'studio-immens-quick-order' ); ?>"
		data-poll-interval="30000">
		<header class="siqo-station-head">
			<div>
				<p class="siqo-station-eyebrow"><?php esc_html_e( 'Punti di preparazione', 'studio-immens-quick-order' ); ?></p>
				<h1 class="siqo-station-title"><?php esc_html_e( 'Ordini Reparti', 'studio-immens-quick-order' ); ?></h1>
				<p class="siqo-station-subtitle"><?php esc_html_e( 'Ordini delle ultime 8 ore, aggiornati automaticamente.', 'studio-immens-quick-order' ); ?></p>
			</div>
			<div class="siqo-station-head-actions">
				<div class="siqo-station-sound" data-station-sound>
					<button type="button" class="siqo-station-sound-button" data-station-sound-toggle aria-expanded="false" aria-controls="siqo-station-sound-panel">
						<span class="dashicons dashicons-controls-volumeon" aria-hidden="true" data-station-sound-icon></span>
						<span><?php esc_html_e( 'Audio', 'studio-immens-quick-order' ); ?></span>
					</button>
					<div class="siqo-station-sound-panel" id="siqo-station-sound-panel" data-station-sound-panel role="dialog" aria-label="<?php esc_attr_e( 'Impostazioni audio', 'studio-immens-quick-order' ); ?>" hidden>
						<div class="siqo-station-sound-row">
							<span><?php esc_html_e( 'Suono notifiche', 'studio-immens-quick-order' ); ?></span>
							<label class="siqo-station-switch">
								<input type="checkbox" data-station-sound-enabled checked aria-label="<?php esc_attr_e( 'Abilita o disabilita il suono delle notifiche', 'studio-immens-quick-order' ); ?>">
								<span class="siqo-station-switch-track" aria-hidden="true"></span>
							</label>
						</div>
						<fieldset class="siqo-station-sound-list">
							<legend><?php esc_html_e( 'Scegli il suono', 'studio-immens-quick-order' ); ?></legend>
							<?php foreach ( $sounds as $sound_file => $sound_label ) : ?>
								<?php
								$is_synth      = in_array( $sound_file, $synth_sounds, true );
								$sound_preview = $is_synth ? $sound_file : $audio_base . $sound_file;
								?>
								<div class="siqo-station-sound-option">
									<label>
										<input type="radio" name="siqo_station_sound" value="<?php echo esc_attr( $sound_file ); ?>" data-station-sound-choice data-sound-url="<?php echo $is_synth ? '' : esc_url( $audio_base . $sound_file ); ?>" data-sound-synth="<?php echo $is_synth ? esc_attr( $sound_file ) : ''; ?>" <?php checked( $sound_file, $default_sound ); ?>>
										<span><?php echo esc_html( $sound_label ); ?></span>
									</label>
									<button type="button" class="siqo-station-sound-preview" data-station-sound-preview="<?php echo esc_attr( $sound_preview ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: sound name. */ __( 'Prova %s', 'studio-immens-quick-order' ), $sound_label ) ); ?>">
										<span class="dashicons dashicons-controls-play" aria-hidden="true"></span>
									</button>
								</div>
							<?php endforeach; ?>
						</fieldset>
					</div>
					<audio data-station-sound-audio preload="auto"></audio>
				</div>
				<button type="button" class="siqo-station-refresh" data-station-refresh>
					<span class="dashicons dashicons-update" aria-hidden="true"></span>
					<?php esc_html_e( 'Aggiorna', 'studio-immens-quick-order' ); ?>
				</button>
			</div>
		</header>

		<?php echo wp_kses( siqo_table_session_render_bar( true ), siqo_allowed_html() ); ?>

		<nav class="siqo-station-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Filtra per punto di preparazione', 'studio-immens-quick-order' ); ?>">
			<?php echo wp_kses( siqo_station_render_tabs( $station, $counts ), siqo_allowed_html() ); ?>
		</nav>

		<div class="siqo-station-channel-filter" data-station-channel-filter role="group" aria-label="<?php esc_attr_e( 'Filtra per canale', 'studio-immens-quick-order' ); ?>">
			<button type="button" class="is-active" data-channel-filter="all"><?php esc_html_e( 'Tutti', 'studio-immens-quick-order' ); ?></button>
			<button type="button" data-channel-filter="table"><?php esc_html_e( 'Tavoli', 'studio-immens-quick-order' ); ?></button>
			<button type="button" data-channel-filter="delivery"><?php esc_html_e( 'Delivery', 'studio-immens-quick-order' ); ?></button>
		</div>

		<div id="siqo-station-list" class="siqo-station-list" aria-live="polite" aria-busy="false">
			<?php echo wp_kses( siqo_station_render_list( $data, $station ), siqo_allowed_html() ); ?>
		</div>

		<?php do_action( 'siqo_station_orders_after_list', $station ); ?>

		<div class="siqo-order-details-modal" data-order-details-modal hidden>
			<div class="siqo-order-details-backdrop" data-order-details-close></div>
			<div class="siqo-order-details-dialog" role="dialog" aria-modal="true" aria-labelledby="siqo-order-details-title">
				<header class="siqo-order-details-header">
					<h2 id="siqo-order-details-title"><?php esc_html_e( 'Dettagli ordine', 'studio-immens-quick-order' ); ?></h2>
					<button type="button" class="siqo-order-details-close" data-order-details-close aria-label="<?php esc_attr_e( 'Chiudi dettagli', 'studio-immens-quick-order' ); ?>">
						<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
					</button>
				</header>
				<div class="siqo-order-details-body" data-order-details-body>
					<p class="siqo-muted"><?php esc_html_e( 'Caricamento…', 'studio-immens-quick-order' ); ?></p>
				</div>
			</div>
		</div>
	</div>
	<?php
	if ( ! $embedded ) {
		echo '</main>';
		SIQO_Management::render_shell_end();
	}
	return ob_get_clean();
}

/**
 * Dettagli completi di un ordine per il pannello "Dettagli" in Reparti.
 *
 * @param WC_Order $order Ordine.
 * @return string HTML.
 */
function siqo_station_render_order_details( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return '';
	}

	$order_id   = $order->get_id();
	$created    = $order->get_date_created() ? $order->get_date_created()->date_i18n( 'd/m/Y H:i' ) : '—';
	$table      = trim( (string) $order->get_meta( 'Table_cpt' ) . ' ' . (string) $order->get_meta( 'Table' ) );
	$status     = wc_get_order_status_name( $order->get_status() );
	$stations   = function_exists( 'siqo_station_get_order_stations' ) ? siqo_station_get_order_stations( $order ) : array();
	$station_names = array();
	foreach ( $stations as $station_row ) {
		if ( ! empty( $station_row['name'] ) ) {
			$station_names[] = $station_row['name'];
		}
	}

	$operator_id = (int) $order->get_meta( '_siqo_inserted_by' );
	$operator    = $operator_id ? get_userdata( $operator_id ) : null;
	$source      = (string) $order->get_meta( '_siqo_order_source' );
	$source_map  = array(
		'operator'         => __( 'Operatore', 'studio-immens-quick-order' ),
		'customer_session' => __( 'Cliente (QR)', 'studio-immens-quick-order' ),
	);
	$source_label = isset( $source_map[ $source ] ) ? $source_map[ $source ] : ( $source ? $source : '—' );

	$approval = (string) $order->get_meta( '_siqo_approval' );
	$approval_map = array(
		'pending'       => __( 'Da confermare', 'studio-immens-quick-order' ),
		'auto_approved' => __( 'Approvato', 'studio-immens-quick-order' ),
		'rejected'      => __( 'Rifiutato', 'studio-immens-quick-order' ),
	);
	$approval_label = isset( $approval_map[ $approval ] ) ? $approval_map[ $approval ] : '—';

	$subtotal   = (float) $order->get_subtotal();
	$fees_total = (float) $order->get_total_fees();
	$discount   = (float) $order->get_discount_total();
	$shipping   = (float) $order->get_shipping_total();
	$tax        = (float) $order->get_total_tax();
	$total      = (float) $order->get_total();

	$billing_name  = trim( $order->get_formatted_billing_full_name() );
	$billing_email = (string) $order->get_billing_email();
	$billing_phone = (string) $order->get_billing_phone();
	$customer_note = (string) $order->get_customer_note();

	ob_start();
	?>
	<div class="siqo-order-details">
		<section class="siqo-order-details-section">
			<h3><?php esc_html_e( 'Riepilogo', 'studio-immens-quick-order' ); ?></h3>
			<div class="siqo-order-details-grid">
				<div><span><?php esc_html_e( 'Ordine', 'studio-immens-quick-order' ); ?></span><strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong></div>
				<div><span><?php esc_html_e( 'Data e ora', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $created ); ?></strong></div>
				<div><span><?php esc_html_e( 'Tavolo', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $table ? $table : '—' ); ?></strong></div>
				<div><span><?php esc_html_e( 'Stato', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $status ); ?></strong></div>
				<div><span><?php esc_html_e( 'Reparti', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $station_names ? implode( ', ', $station_names ) : '—' ); ?></strong></div>
				<div><span><?php esc_html_e( 'Approvazione', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $approval_label ); ?></strong></div>
				<div><span><?php esc_html_e( 'Operatore', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $operator ? $operator->display_name : '—' ); ?><?php if ( $operator && $operator->user_email ) : ?><small><?php echo esc_html( $operator->user_email ); ?></small><?php endif; ?></strong></div>
				<div><span><?php esc_html_e( 'Fonte', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $source_label ); ?></strong></div>
				<div><span><?php esc_html_e( 'Sessione', 'studio-immens-quick-order' ); ?></span><strong>#<?php echo esc_html( (int) $order->get_meta( '_siqo_session_id' ) ); ?></strong></div>
			</div>
		</section>

		<section class="siqo-order-details-section">
			<h3><?php esc_html_e( 'Articoli', 'studio-immens-quick-order' ); ?></h3>
			<div class="siqo-order-details-table-wrap">
				<table class="siqo-order-details-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Q.tà', 'studio-immens-quick-order' ); ?></th>
							<th><?php esc_html_e( 'Articolo', 'studio-immens-quick-order' ); ?></th>
							<th><?php esc_html_e( 'Unitario', 'studio-immens-quick-order' ); ?></th>
							<th><?php esc_html_e( 'Totale', 'studio-immens-quick-order' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $order->get_items() as $item ) : ?>
							<?php
							$qty   = max( 1, (int) $item->get_quantity() );
							$line  = (float) $item->get_total() + (float) $item->get_total_tax();
							$unit  = $line / $qty;
							$parts = function_exists( 'siqo_get_order_item_details' ) ? siqo_get_order_item_details( $order, $item ) : array();
							?>
							<tr>
								<td><?php echo esc_html( $qty . '×' ); ?></td>
								<td>
									<strong><?php echo esc_html( $item->get_name() ); ?></strong>
									<?php if ( ! empty( $parts ) ) : ?><div class="siqo-order-details-meta"><?php echo esc_html( implode( ' · ', $parts ) ); ?></div><?php endif; ?>
								</td>
								<td><?php echo wp_kses_post( wc_price( $unit ) ); ?></td>
								<td><?php echo wp_kses_post( wc_price( $line ) ); ?></td>
							</tr>
						<?php endforeach; ?>

						<?php foreach ( $order->get_fees() as $fee ) : ?>
							<?php
							$qty   = function_exists( 'siqo_get_fee_qty' ) ? siqo_get_fee_qty( $fee ) : 1;
							$line  = (float) $fee->get_total() + (float) $fee->get_total_tax();
							$unit  = $line / max( 1, $qty );
							$parts = function_exists( 'siqo_get_order_item_details' ) ? siqo_get_order_item_details( $order, null, $fee ) : array();
							?>
							<tr class="is-flash">
								<td><?php echo esc_html( $qty . '×' ); ?></td>
								<td>
									<strong><?php echo esc_html( $fee->get_name() ); ?></strong>
									<?php if ( ! empty( $parts ) ) : ?><div class="siqo-order-details-meta"><?php echo esc_html( implode( ' · ', $parts ) ); ?></div><?php endif; ?>
								</td>
								<td><?php echo wp_kses_post( wc_price( $unit ) ); ?></td>
								<td><?php echo wp_kses_post( wc_price( $line ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>

		<section class="siqo-order-details-section">
			<h3><?php esc_html_e( 'Totali', 'studio-immens-quick-order' ); ?></h3>
			<div class="siqo-order-details-totals">
				<div><span><?php esc_html_e( 'Subtotale', 'studio-immens-quick-order' ); ?></span><strong><?php echo wp_kses_post( wc_price( $subtotal ) ); ?></strong></div>
				<?php if ( 0.0 !== $fees_total ) : ?><div><span><?php esc_html_e( 'Voci extra', 'studio-immens-quick-order' ); ?></span><strong><?php echo wp_kses_post( wc_price( $fees_total ) ); ?></strong></div><?php endif; ?>
				<?php if ( $discount > 0 ) : ?><div><span><?php esc_html_e( 'Sconti', 'studio-immens-quick-order' ); ?></span><strong>-<?php echo wp_kses_post( wc_price( $discount ) ); ?></strong></div><?php endif; ?>
				<?php if ( $shipping > 0 ) : ?><div><span><?php esc_html_e( 'Spedizione', 'studio-immens-quick-order' ); ?></span><strong><?php echo wp_kses_post( wc_price( $shipping ) ); ?></strong></div><?php endif; ?>
				<?php if ( $tax > 0 ) : ?><div><span><?php esc_html_e( 'IVA', 'studio-immens-quick-order' ); ?></span><strong><?php echo wp_kses_post( wc_price( $tax ) ); ?></strong></div><?php endif; ?>
				<div class="is-total"><span><?php esc_html_e( 'Totale', 'studio-immens-quick-order' ); ?></span><strong><?php echo wp_kses_post( wc_price( $total ) ); ?></strong></div>
			</div>
		</section>

		<section class="siqo-order-details-section">
			<h3><?php esc_html_e( 'Cliente e pagamento', 'studio-immens-quick-order' ); ?></h3>
			<div class="siqo-order-details-grid">
				<div><span><?php esc_html_e( 'Cliente', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $billing_name ? $billing_name : '—' ); ?></strong></div>
				<div><span><?php esc_html_e( 'Email', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $billing_email ? $billing_email : '—' ); ?></strong></div>
				<div><span><?php esc_html_e( 'Telefono', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $billing_phone ? $billing_phone : '—' ); ?></strong></div>
				<div><span><?php esc_html_e( 'Pagamento', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $order->get_payment_method_title() ? $order->get_payment_method_title() : '—' ); ?></strong></div>
				<div><span><?php esc_html_e( 'Transazione', 'studio-immens-quick-order' ); ?></span><strong><?php echo esc_html( $order->get_transaction_id() ? $order->get_transaction_id() : '—' ); ?></strong></div>
			</div>
			<?php if ( '' !== $customer_note ) : ?>
				<p class="siqo-order-details-note"><strong><?php esc_html_e( 'Nota cliente:', 'studio-immens-quick-order' ); ?></strong> <?php echo esc_html( $customer_note ); ?></p>
			<?php endif; ?>
		</section>

		<section class="siqo-order-details-section">
			<h3><?php esc_html_e( 'Stampa comande', 'studio-immens-quick-order' ); ?></h3>
			<?php
			global $wpdb;
			$jobs           = array();
			$jobs_table     = $wpdb->prefix . 'siqo_print_jobs';
			$printers_table = $wpdb->prefix . 'siqo_printers';
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $jobs_table ) ) === $jobs_table ) {
				$jobs = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT j.*, p.name AS printer_name FROM {$jobs_table} j LEFT JOIN {$printers_table} p ON p.id = j.printer_id WHERE j.order_id = %d ORDER BY j.id DESC",
						$order_id
					)
				);
			}

			$status_map = array(
				'pending'    => __( 'In coda', 'studio-immens-quick-order' ),
				'processing' => __( 'In stampa', 'studio-immens-quick-order' ),
				'printed'    => __( 'Stampata', 'studio-immens-quick-order' ),
				'failed'     => __( 'Errore', 'studio-immens-quick-order' ),
			);
			?>
			<?php if ( empty( $jobs ) ) : ?>
				<p class="siqo-muted"><?php esc_html_e( 'Nessuna stampa comanda registrata.', 'studio-immens-quick-order' ); ?></p>
			<?php else : ?>
				<ul class="siqo-order-details-prints">
					<?php foreach ( $jobs as $job ) : ?>
						<?php
						$job_status = isset( $status_map[ $job->status ] ) ? $status_map[ $job->status ] : $job->status;
						$job_when   = $job->printed_at ? $job->printed_at : $job->created_at;
						?>
						<li>
							<strong><?php echo esc_html( $job->printer_name ? $job->printer_name : '#' . (int) $job->printer_id ); ?></strong>
							<span><?php echo esc_html( $job_status ); ?></span>
							<?php if ( $job_when ) : ?><small><?php echo esc_html( mysql2date( 'd/m/Y H:i', $job_when ) ); ?></small><?php endif; ?>
							<?php if ( ! empty( $job->error ) ) : ?><small class="is-error"><?php echo esc_html( $job->error ); ?></small><?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	</div>
	<?php
	return ob_get_clean();
}

add_action( 'wp_ajax_siqo_station_order_details', 'siqo_station_ajax_order_details' );
function siqo_station_ajax_order_details() {
	if ( ! check_ajax_referer( 'siqo_station_orders', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}
	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
	$order    = $order_id ? wc_get_order( $order_id ) : false;
	if ( ! $order ) {
		wp_send_json_error( array( 'message' => __( 'Ordine non trovato.', 'studio-immens-quick-order' ) ), 404 );
	}

	wp_send_json_success( array( 'html' => siqo_station_render_order_details( $order ) ) );
}

add_action( 'wp_ajax_siqo_table_move', 'siqo_table_move_ajax' );
function siqo_table_move_ajax() {
	if ( ! check_ajax_referer( 'siqo_table_move', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}

	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$source_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$target_id = isset( $_POST['target_id'] ) ? absint( wp_unslash( $_POST['target_id'] ) ) : 0;

	$result = SIQO_Table_Ops::move( $source_id, $target_id );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success(
		array(
			'message'   => __( 'Tavolo spostato.', 'studio-immens-quick-order' ),
			'source_id' => $source_id,
			'target_id' => $target_id,
		)
	);
}

add_action( 'wp_ajax_siqo_table_merge', 'siqo_table_merge_ajax' );
function siqo_table_merge_ajax() {
	if ( ! check_ajax_referer( 'siqo_table_merge', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}

	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$source_id = isset( $_POST['source_id'] ) ? absint( wp_unslash( $_POST['source_id'] ) ) : 0;
	$target_id = isset( $_POST['target_id'] ) ? absint( wp_unslash( $_POST['target_id'] ) ) : 0;

	$result = SIQO_Table_Ops::merge( $source_id, $target_id );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success(
		array(
			'message'   => __( 'Tavoli uniti.', 'studio-immens-quick-order' ),
			'source_id' => $source_id,
			'target_id' => $target_id,
		)
	);
}

add_action( 'wp_ajax_siqo_table_unmerge', 'siqo_table_unmerge_ajax' );
function siqo_table_unmerge_ajax() {
	if ( ! check_ajax_referer( 'siqo_table_unmerge', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}
	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$result   = SIQO_Table_Ops::unmerge( $table_id );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success(
		array(
			'message' => __( 'Tavoli separati. Gli ordini restano sul tavolo principale.', 'studio-immens-quick-order' ),
			'primary' => (int) $result['primary'],
			'freed'   => array_map( 'absint', (array) $result['freed'] ),
		)
	);
}

add_action( 'wp_ajax_siqo_table_payment_state', 'siqo_table_payment_state_ajax' );
function siqo_table_payment_state_ajax() {
	if ( ! check_ajax_referer( 'siqo_table_payment', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}
	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	if ( ! $table_id ) {
		wp_send_json_error( array( 'message' => __( 'Tavolo non valido.', 'studio-immens-quick-order' ) ), 400 );
	}

	wp_send_json_success( SIQO_Table_Billing::state( $table_id ) );
}

add_action( 'wp_ajax_siqo_table_payment_add', 'siqo_table_payment_add_ajax' );
function siqo_table_payment_add_ajax() {
	if ( ! check_ajax_referer( 'siqo_table_payment', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}
	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$amount   = isset( $_POST['amount'] ) ? sanitize_text_field( wp_unslash( $_POST['amount'] ) ) : '';
	$method   = isset( $_POST['method'] ) ? sanitize_key( wp_unslash( $_POST['method'] ) ) : '';
	$note     = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';
	$check_id = isset( $_POST['check_id'] ) ? absint( wp_unslash( $_POST['check_id'] ) ) : 0;

	$result = SIQO_Table_Billing::add_payment( $table_id, $amount, $method, $note, $check_id );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success(
		array(
			'message' => $result['closed'] ? __( 'Conto chiuso.', 'studio-immens-quick-order' ) : __( 'Pagamento registrato.', 'studio-immens-quick-order' ),
			'state'   => $result,
		)
	);
}

add_action( 'wp_ajax_siqo_table_check_create', 'siqo_table_check_create_ajax' );
function siqo_table_check_create_ajax() {
	if ( ! check_ajax_referer( 'siqo_table_payment', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}
	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$label    = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
	$bulk     = isset( $_POST['bulk_labels'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bulk_labels'] ) ) : '';
	$customer = isset( $_POST['customer'] ) ? json_decode( wp_unslash( $_POST['customer'] ), true ) : array();
	$labels   = array();

	if ( '' !== trim( $bulk ) ) {
		$labels = array_filter( array_map( 'trim', preg_split( '/[\r\n,;]+/', $bulk ) ) );
	} else {
		$labels = array( $label );
	}

	$state = null;
	foreach ( $labels as $item_label ) {
		$state = SIQO_Table_Billing::create_check( $table_id, $item_label, $customer );
		if ( is_wp_error( $state ) ) {
			wp_send_json_error( array( 'message' => $state->get_error_message() ), 400 );
		}
	}

	if ( null === $state ) {
		wp_send_json_error( array( 'message' => __( 'Inserisci un nome per il conto.', 'studio-immens-quick-order' ) ), 400 );
	}

	wp_send_json_success( array( 'message' => __( 'Conto creato.', 'studio-immens-quick-order' ), 'state' => $state ) );
}

add_action( 'wp_ajax_siqo_table_check_customer', 'siqo_table_check_customer_ajax' );
function siqo_table_check_customer_ajax() {
	if ( ! check_ajax_referer( 'siqo_table_payment', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}
	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$check_id = isset( $_POST['check_id'] ) ? absint( wp_unslash( $_POST['check_id'] ) ) : 0;
	$customer = isset( $_POST['customer'] ) ? json_decode( wp_unslash( $_POST['customer'] ), true ) : array();

	$result = SIQO_Table_Billing::set_check_customer( $table_id, $check_id, $customer );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success( array( 'message' => __( 'Cliente del conto aggiornato.', 'studio-immens-quick-order' ), 'state' => $result ) );
}

add_action( 'wp_ajax_siqo_table_check_allocate', 'siqo_table_check_allocate_ajax' );
function siqo_table_check_allocate_ajax() {
	if ( ! check_ajax_referer( 'siqo_table_payment', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}
	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$table_id   = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$from_check = isset( $_POST['from_check'] ) ? absint( wp_unslash( $_POST['from_check'] ) ) : 0;
	$targets    = isset( $_POST['targets'] ) ? json_decode( wp_unslash( $_POST['targets'] ), true ) : array();
	$amounts    = isset( $_POST['amounts'] ) ? json_decode( wp_unslash( $_POST['amounts'] ), true ) : array();

	$result = SIQO_Table_Billing::allocate( $table_id, $from_check, $targets, $amounts );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success( array( 'message' => __( 'Importi divisi.', 'studio-immens-quick-order' ), 'state' => $result ) );
}

add_action( 'wp_ajax_siqo_table_split_items', 'siqo_table_split_items_ajax' );
function siqo_table_split_items_ajax() {
	if ( ! check_ajax_referer( 'siqo_table_payment', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}
	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$label    = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
	$check_id = isset( $_POST['check_id'] ) ? absint( wp_unslash( $_POST['check_id'] ) ) : 0;
	$item_ids = isset( $_POST['item_ids'] ) ? wp_unslash( $_POST['item_ids'] ) : array();

	if ( is_string( $item_ids ) ) {
		$decoded  = json_decode( $item_ids, true );
		$item_ids = is_array( $decoded ) ? $decoded : array();
	}

	$result = SIQO_Table_Billing::assign_items( $table_id, $item_ids, $label, $check_id );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success(
		array(
			'message' => __( 'Conto creato.', 'studio-immens-quick-order' ),
			'state'   => $result,
		)
	);
}

add_action( 'wp_ajax_siqo_table_cover', 'siqo_table_cover_ajax' );
function siqo_table_cover_ajax() {
	siqo_pay_editor_guard();

	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$covers   = isset( $_POST['covers'] ) ? absint( wp_unslash( $_POST['covers'] ) ) : 0;
	$price    = isset( $_POST['price'] ) ? sanitize_text_field( wp_unslash( $_POST['price'] ) ) : '0';

	$result = SIQO_Table_Billing::set_cover( $table_id, $covers, $price );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success(
		array(
			'message' => __( 'Coperto aggiornato.', 'studio-immens-quick-order' ),
			'cover'   => $result,
			'state'   => SIQO_Pay_Editor::state( $table_id ),
		)
	);
}

add_action( 'wp_ajax_siqo_table_seats', 'siqo_table_seats_ajax' );
function siqo_table_seats_ajax() {
	siqo_pay_editor_guard();

	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$seats    = isset( $_POST['seats'] ) ? absint( wp_unslash( $_POST['seats'] ) ) : 0;
	$seats    = min( 30, max( 0, $seats ) );

	if ( $table_id <= 0 || 'siqo_tables' !== get_post_type( $table_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Tavolo non valido.', 'studio-immens-quick-order' ) ), 400 );
	}

	$covered = (int) get_post_meta( $table_id, '_siqo_cover_covers', true );
	if ( $seats < $covered ) {
		wp_send_json_error(
			array(
				'message' => sprintf(
					/* translators: %d: applied covers. */
					__( 'Ci sono %d coperti applicati: imposta almeno lo stesso numero di sedie oppure rimuovi il coperto.', 'studio-immens-quick-order' ),
					$covered
				),
			),
			400
		);
	}

	update_post_meta( $table_id, '_siqo_plan_seats', $seats );

	wp_send_json_success(
		array(
			'table_id' => $table_id,
			'seats'    => $seats,
		)
	);
}

add_action( 'wp_ajax_siqo_pay_state', 'siqo_pay_editor_state_ajax' );
add_action( 'wp_ajax_siqo_pay_price', 'siqo_pay_editor_price_ajax' );
add_action( 'wp_ajax_siqo_pay_remove', 'siqo_pay_editor_remove_ajax' );
add_action( 'wp_ajax_siqo_pay_add', 'siqo_pay_editor_add_ajax' );
add_action( 'wp_ajax_siqo_pay_search', 'siqo_pay_editor_search_ajax' );

/**
 * Verifica nonce e permessi comuni agli endpoint di modifica del conto.
 *
 * @return void
 */
function siqo_pay_editor_guard() {
	if ( ! check_ajax_referer( 'siqo_pay_edit', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}
	if ( ! class_exists( 'SIQO_Management' ) || ! SIQO_Management::can( 'manage_tables' ) ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}
}

function siqo_pay_editor_state_ajax() {
	siqo_pay_editor_guard();
	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	if ( ! $table_id || 'siqo_tables' !== get_post_type( $table_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Tavolo non valido.', 'studio-immens-quick-order' ) ), 400 );
	}

	wp_send_json_success( array( 'state' => SIQO_Pay_Editor::state( $table_id ) ) );
}

function siqo_pay_editor_price_ajax() {
	siqo_pay_editor_guard();
	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
	$item_id    = isset( $_POST['item_id'] ) ? absint( wp_unslash( $_POST['item_id'] ) ) : 0;
	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$occurrence = isset( $_POST['occurrence'] ) ? absint( wp_unslash( $_POST['occurrence'] ) ) : 0;
	$price      = isset( $_POST['price'] ) ? sanitize_text_field( wp_unslash( $_POST['price'] ) ) : '';

	$result = $item_id > 0
		? SIQO_Pay_Editor::set_price( $table_id, $order_id, $item_id, $price )
		: SIQO_Pay_Editor::set_price_row( $table_id, $order_id, $product_id, $occurrence, $price );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success( array( 'message' => __( 'Prezzo aggiornato.', 'studio-immens-quick-order' ), 'state' => $result ) );
}

function siqo_pay_editor_remove_ajax() {
	siqo_pay_editor_guard();
	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
	$item_id    = isset( $_POST['item_id'] ) ? absint( wp_unslash( $_POST['item_id'] ) ) : 0;
	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$occurrence = isset( $_POST['occurrence'] ) ? absint( wp_unslash( $_POST['occurrence'] ) ) : 0;

	$result = $item_id > 0
		? SIQO_Pay_Editor::remove_item( $table_id, $order_id, $item_id )
		: SIQO_Pay_Editor::remove_item_row( $table_id, $order_id, $product_id, $occurrence );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success( array( 'message' => __( 'Articolo rimosso.', 'studio-immens-quick-order' ), 'state' => $result ) );
}

function siqo_pay_editor_add_ajax() {
	siqo_pay_editor_guard();
	$table_id   = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$qty        = isset( $_POST['qty'] ) ? absint( wp_unslash( $_POST['qty'] ) ) : 1;
	$check_id   = isset( $_POST['check_id'] ) ? absint( wp_unslash( $_POST['check_id'] ) ) : 0;

	$result = SIQO_Pay_Editor::add_item( $table_id, $product_id, $qty, $check_id );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	wp_send_json_success( array( 'message' => __( 'Articolo aggiunto.', 'studio-immens-quick-order' ), 'state' => $result ) );
}

function siqo_pay_editor_search_ajax() {
	siqo_pay_editor_guard();
	$term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';

	wp_send_json_success( array( 'products' => SIQO_Pay_Editor::search_products( $term ) ) );
}

add_action( 'wp_ajax_SIQO_station_orders', 'siqo_station_ajax_orders' );
function siqo_station_ajax_orders() {
	if ( ! check_ajax_referer( 'siqo_station_orders', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}

	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$station = isset( $_POST['station'] ) ? sanitize_key( wp_unslash( $_POST['station'] ) ) : '__all';
	if ( ! siqo_station_is_valid_station( $station ) ) {
		wp_send_json_error( array( 'message' => __( 'Punto di preparazione non valido.', 'studio-immens-quick-order' ) ), 400 );
	}

	$data   = siqo_station_get_orders_data();
	$counts = siqo_station_get_counts( $data );

	wp_send_json_success(
		array(
			'html'   => siqo_station_render_list( $data, $station ),
			'counts' => $counts,
			'station' => $station,
		)
	);
}

/**
 * Allinea lo stato complessivo dell'ordine a quello dei reparti.
 */
function siqo_station_sync_order_stage( $order ) {
	$derived = siqo_order_derived_stage( $order );
	$order->update_meta_data( SIQO_ORDER_STAGE_META, $derived );
	$order->save_meta_data();

	return $derived;
}

/**
 * Segna tutti i reparti dell'ordine come serviti.
 *
 * Chi è già servito non viene toccato: "Tutto consegnato" non deve spostare
 * in avanti il timer congelato di un reparto che aveva già finito.
 *
 * @param WC_Order $order Ordine.
 * @return array Stato aggiornato dei reparti.
 */
function siqo_station_serve_all( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return array();
	}

	$status_map = $order->get_meta( SIQO_STATION_META_KEY );
	if ( ! is_array( $status_map ) ) {
		$status_map = array();
	}

	foreach ( siqo_station_get_order_stations( $order ) as $order_station ) {
		$slug = isset( $order_station['slug'] ) ? (string) $order_station['slug'] : '';
		if ( '' === $slug ) {
			continue;
		}

		if ( isset( $status_map[ $slug ] ) && 'served' === $status_map[ $slug ] ) {
			continue;
		}

		$status_map[ $slug ] = 'served';
		if ( class_exists( 'SIQO_Station_Timer' ) ) {
			SIQO_Station_Timer::record_time( $order, $slug, 'served' );
		}
	}

	return $status_map;
}

add_action( 'wp_ajax_SIQO_station_update_status', 'siqo_station_ajax_update_status' );
function siqo_station_ajax_update_status() {
	if ( ! check_ajax_referer( 'siqo_station_orders', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}

	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
	$station  = isset( $_POST['station'] ) ? sanitize_key( wp_unslash( $_POST['station'] ) ) : '';
	$status   = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';

	if ( ! $order_id || ! siqo_station_is_valid_station( $station ) ) {
		wp_send_json_error( array( 'message' => __( 'Richiesta non valida.', 'studio-immens-quick-order' ) ), 400 );
	}

	if ( ! in_array( $status, array( 'pending', 'preparing', 'ready', 'served' ), true ) ) {
		wp_send_json_error( array( 'message' => __( 'Stato non valido.', 'studio-immens-quick-order' ) ), 400 );
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		wp_send_json_error( array( 'message' => __( 'Ordine non trovato.', 'studio-immens-quick-order' ) ), 404 );
	}

	/* "Tutto consegnato": chiude in un colpo tutti i reparti coinvolti. */
	if ( '__all' === $station ) {
		if ( 'served' !== $status ) {
			wp_send_json_error( array( 'message' => __( 'Richiesta non valida.', 'studio-immens-quick-order' ) ), 400 );
		}

		$stations = siqo_station_get_order_stations( $order );
		if ( empty( $stations ) ) {
			wp_send_json_error( array( 'message' => __( 'Nessun reparto coinvolto.', 'studio-immens-quick-order' ) ), 400 );
		}

		$status_map = siqo_station_serve_all( $order );

		$order->update_meta_data( SIQO_STATION_META_KEY, $status_map );
		$order->save_meta_data();
		siqo_station_sync_order_stage( $order );

		wp_send_json_success(
			array(
				'order_id' => $order_id,
				'station'  => '__all',
				'status'   => 'served',
				'label'    => siqo_station_status_label( 'served' ),
			)
		);
	}

	if ( ! siqo_station_order_has_station( $order, $station ) ) {
		wp_send_json_error( array( 'message' => __( 'Questo ordine non contiene prodotti del punto selezionato.', 'studio-immens-quick-order' ) ), 400 );
	}

	$status_map = $order->get_meta( SIQO_STATION_META_KEY );
	if ( ! is_array( $status_map ) ) {
		$status_map = array();
	}
	$status_map[ $station ] = $status;
	if ( class_exists( 'SIQO_Station_Timer' ) ) {
		SIQO_Station_Timer::record_time( $order, $station, $status );
	}

	$order->update_meta_data( SIQO_STATION_META_KEY, $status_map );
	$order->save_meta_data();
	siqo_station_sync_order_stage( $order );

	wp_send_json_success(
		array(
			'order_id' => $order_id,
			'station'  => $station,
			'status'   => $status,
			'label'    => siqo_station_status_label( $status ),
		)
	);
}

/**
 * Cambia lo stato operativo dell'ordine (cucina/bar).
 *
 * Non tocca lo stato WooCommerce: pagamento e incasso restano dove sono.
 */
add_action( 'wp_ajax_siqo_station_order_stage', 'siqo_station_ajax_order_stage' );
function siqo_station_ajax_order_stage() {
	if ( ! check_ajax_referer( 'siqo_station_orders', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sessione scaduta. Ricarica la pagina.', 'studio-immens-quick-order' ) ), 403 );
	}

	if ( ! siqo_station_user_can_access() ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
	$stage    = isset( $_POST['stage'] ) ? sanitize_key( wp_unslash( $_POST['stage'] ) ) : '';
	$stages   = siqo_order_stages();

	if ( ! $order_id || ! isset( $stages[ $stage ] ) ) {
		wp_send_json_error( array( 'message' => __( 'Richiesta non valida.', 'studio-immens-quick-order' ) ), 400 );
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		wp_send_json_error( array( 'message' => __( 'Ordine non trovato.', 'studio-immens-quick-order' ) ), 404 );
	}

	if ( in_array( (string) $order->get_status(), array( 'cancelled', 'refunded', 'failed', 'trash' ), true ) ) {
		wp_send_json_error( array( 'message' => __( 'L\'ordine è annullato: lo stato non può essere cambiato.', 'studio-immens-quick-order' ) ), 409 );
	}

	$order->update_meta_data( SIQO_ORDER_STAGE_META, $stage );
	$order->update_meta_data( SIQO_ORDER_STAGE_AT_META, current_time( 'mysql' ) );
	$order->update_meta_data( SIQO_ORDER_STAGE_BY_META, get_current_user_id() );
	$order->save_meta_data();

	$order->add_order_note(
		sprintf(
			/* translators: %s: order stage label. */
			__( 'Stato servizio: %s', 'studio-immens-quick-order' ),
			siqo_order_stage_label( $stage )
		)
	);

	wp_send_json_success(
		array(
			'order_id' => $order_id,
			'stage'    => $stage,
			'label'    => siqo_order_stage_label( $stage ),
		)
	);
}

add_action( 'wp_ajax_siqo_order_approve', 'siqo_order_approval_ajax' );
add_action( 'wp_ajax_siqo_order_reject', 'siqo_order_approval_ajax' );function siqo_order_approval_ajax() {
	$hook      = preg_replace( '/^wp_ajax_(?:nopriv_)?/', '', (string) current_action() );
	$operation = '';
	if ( 'siqo_order_approve' === $hook ) {
		$operation = 'approve';
	} elseif ( 'siqo_order_reject' === $hook ) {
		$operation = 'reject';
	}

	if ( '' === $operation ) {
		wp_send_json_error( array( 'message' => __( 'Richiesta non valida.', 'studio-immens-quick-order' ) ), 400 );
	}

	if ( ! isset( $_POST['_siqo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_siqo_nonce'] ) ), 'siqo_order_approval' ) ) {
		wp_send_json_error( array( 'message' => __( 'Richiesta non valida.', 'studio-immens-quick-order' ) ), 403 );
	}

	if ( ! class_exists( 'SIQO_Management' ) || ! SIQO_Management::can( 'manage_tables' ) ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
	$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';

	if ( ! in_array( $decision, array( 'approve', 'reject' ), true ) || $decision !== $operation ) {
		wp_send_json_error( array( 'message' => __( 'Richiesta non valida.', 'studio-immens-quick-order' ) ), 400 );
	}

	$order = ( $order_id && function_exists( 'wc_get_order' ) ) ? wc_get_order( $order_id ) : false;
	if ( ! $order ) {
		wp_send_json_error( array( 'message' => __( 'Ordine non trovato.', 'studio-immens-quick-order' ) ), 404 );
	}

	$siqo_sources = array( 'pending', 'on-hold', 'failed' );
	if ( 'pending' !== (string) $order->get_meta( '_siqo_approval' ) || ! in_array( $order->get_status(), $siqo_sources, true ) ) {
		wp_send_json_error( array( 'message' => __( 'Ordine già gestito.', 'studio-immens-quick-order' ) ), 409 );
	}

	global $wpdb;

	$siqo_lock = 'siqo_approval_lock_' . $order_id;
	if ( ! add_option( $siqo_lock, time(), '', false ) ) {
		$siqo_locked_at = (int) get_option( $siqo_lock );
		if ( $siqo_locked_at && ( time() - $siqo_locked_at ) < 120 ) {
			wp_send_json_error( array( 'message' => __( 'Ordine già gestito.', 'studio-immens-quick-order' ) ), 409 );
		}
		update_option( $siqo_lock, time(), false );
	}

	$order = wc_get_order( $order_id );
	if ( ! $order || 'pending' !== (string) $order->get_meta( '_siqo_approval' ) || ! in_array( $order->get_status(), $siqo_sources, true ) ) {
		delete_option( $siqo_lock );
		wp_send_json_error( array( 'message' => __( 'Ordine già gestito.', 'studio-immens-quick-order' ) ), 409 );
	}

	$session_id = (int) $order->get_meta( '_siqo_session_id' );
	$session    = ( $session_id && class_exists( 'SIQO_Table_Sessions' ) ) ? SIQO_Table_Sessions::get( $session_id ) : null;

	if ( 'approve' === $operation ) {
		$order->update_meta_data( '_siqo_approval', 'approved' );
		$order->update_status( 'processing', __( 'Ordine confermato dall\'operatore.', 'studio-immens-quick-order' ) );
		$order->save();

		if ( $session ) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE %i SET status = 'open' WHERE id = %d AND status = 'awaiting_approval'",
					SIQO_Table_Sessions::table_name(),
					$session_id
				)
			);
		}

		do_action( 'siqo_order_approved', $order_id );
		delete_option( $siqo_lock );

		wp_send_json_success(
			array(
				'order_id' => $order_id,
				'approval' => 'approved',
			)
		);
	}

	$order->update_meta_data( '_siqo_approval', 'rejected' );
	$order->update_status( 'cancelled', __( 'Ordine rifiutato dall\'operatore.', 'studio-immens-quick-order' ) );
	$order->save();

	if ( $session ) {
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE %i SET status = 'open', orders_count = IF( orders_count > 0, orders_count - 1, 0 ), session_total = GREATEST( 0, session_total - %f ) WHERE id = %d AND status = 'awaiting_approval'",
				SIQO_Table_Sessions::table_name(),
				(float) $order->get_total(),
				$session_id
			)
		);
	}

	delete_option( $siqo_lock );

	wp_send_json_success(
		array(
			'order_id' => $order_id,
			'approval' => 'rejected',
		)
	);
}

function siqo_station_get_orders_data() {
	$args = array(
		'status'       => array( 'pending', 'processing', 'on-hold' ),
		'limit'        => 50,
		'orderby'      => 'date',
		'order'        => 'DESC',
		'date_created' => '>' . ( time() - 8 * HOUR_IN_SECONDS ),
		'type'         => 'shop_order',
	);

	$args  = apply_filters( 'siqo_station_orders_query_args', $args );
	$query = wc_get_orders( $args );
	$data  = array();

	foreach ( $query as $order ) {
		if ( ! $order instanceof WC_Order ) {
			continue;
		}

		$items = array();
		foreach ( $order->get_items() as $item ) {
			$stations = siqo_station_get_item_terms( $item );
			$details  = siqo_station_get_item_details( $order, $item->get_product_id(), $item );

			$items[] = array(
				'name'     => $item->get_name(),
				'quantity' => (int) $item->get_quantity(),
				'stations' => $stations,
				'details'  => $details,
			);
		}

		/*
		 * Articoli "flash" (Special, Bar, Bevande… del tastierino).
		 *
		 * In WooCommerce sono `WC_Order_Item_Fee`, non `line_item`: finivano
		 * quindi fuori da questa lista e non arrivavano MAI alla comanda del
		 * reparto, nonostante comparissero nel totale. Qui vengono inclusi come
		 * voci normali, con le loro note e modifiche.
		 */
		foreach ( $order->get_fees() as $fee ) {
			$fee_name = trim( (string) $fee->get_name() );
			$fee_total = (float) $fee->get_total();

			/* Gli sconti sono fee negative: non sono articoli da preparare. */
			if ( '' === $fee_name || $fee_total <= 0 ) {
				continue;
			}

			$details = array(
				'variant'      => array(),
				'temperature'  => array(),
				'ingredients'  => array(),
				'options'      => array(),
				'note'         => trim( (string) $fee->get_meta( '_siqo_item_note' ) ),
				'modification' => trim( (string) $fee->get_meta( '_siqo_item_modification' ) ),
			);

			$station_slug = (string) $fee->get_meta( '_siqo_station_slug' );

			/*
			 * Default: bar. Gli articoli del tastierino (Special, Bar, Bevande)
			 * sono voci rapide del bancone; le fee create prima di questo fix
			 * non hanno la meta, e senza un default resterebbero "senza punto"
			 * cioè invisibili a tutti i reparti.
			 */
			if ( '' === $station_slug ) {
				$station_slug = (string) apply_filters( 'siqo_generic_fee_station', 'bar', $fee );
			}

			$stations = array();

			if ( '' !== $station_slug ) {
				$term = get_term_by( 'slug', $station_slug, SIQO_STATION_TAXONOMY );
				if ( $term instanceof WP_Term ) {
					$stations[] = array( 'slug' => $term->slug, 'name' => $term->name );
				}
			}

			$fee_qty = (int) $fee->get_meta( '_siqo_item_qty' );
			if ( $fee_qty < 1 ) {
				$fee_qty = 1;
			}

			$items[] = array(
				'name'     => $fee_name,
				'quantity' => $fee_qty,
				'stations' => $stations,
				'details'  => $details,
			);
		}

		if ( empty( $items ) ) {
			continue;
		}

		$data[] = array(
			'order' => $order,
			'items' => $items,
		);
	}

	return $data;
}

function siqo_station_get_item_terms( $item ) {
	$terms      = array();
	$product_id = (int) $item->get_product_id();

	if ( $item->get_variation_id() ) {
		$terms = wp_get_post_terms( (int) $item->get_variation_id(), SIQO_STATION_TAXONOMY );
	}

	if ( empty( $terms ) && $product_id ) {
		$terms = wp_get_post_terms( $product_id, SIQO_STATION_TAXONOMY );
	}

	if ( is_wp_error( $terms ) ) {
		return array();
	}

	$result = array();
	foreach ( $terms as $term ) {
		$result[] = array(
			'slug' => $term->slug,
			'name' => $term->name,
		);
	}

	return $result;
}

function siqo_station_get_item_details( $order, $product_id, $item = null ) {
	$details = array(
		'variant'      => array(),
		'temperature'  => array(),
		'ingredients'  => array(),
		'options'      => array(),
		'note'         => '',
		'modification' => '',
	);

	if ( $item instanceof WC_Order_Item ) {
		$details['modification'] = trim( (string) $item->get_meta( '_siqo_item_note' ) );
	}

	$needle = 'prod-' . (int) $product_id . '_';

	foreach ( $order->get_meta_data() as $meta ) {
		$key   = (string) $meta->key;
		$value = is_scalar( $meta->value ) ? (string) $meta->value : wp_json_encode( $meta->value );
		$pos   = strpos( $key, $needle );

		if ( false === $pos ) {
			continue;
		}

		$rest = substr( $key, $pos + strlen( $needle ) );

		if ( 0 === strpos( $rest, 'variant-' ) ) {
			$details['variant'][] = str_replace( ' | ', ': ', $value );
		} elseif ( 0 === strpos( $rest, 'temperature-' ) ) {
			$details['temperature'][] = siqo_station_meta_after_pipe( $value );
		} elseif ( 0 === strpos( $rest, 'ingredient-' ) ) {
			$details['ingredients'][] = str_replace( ' | ', ': ', $value );
		} elseif ( 0 === strpos( $rest, 'option-' ) ) {
			/*
			 * Opzioni rapide (ghiaccio, limone…): prima non venivano lette, quindi
			 * non arrivavano MAI in cucina/bar nonostante fossero salvate
			 * sull'ordine. Stessa forma delle varianti: "Nome | slug".
			 */
			$details['options'][] = siqo_station_meta_after_pipe( $value );
		} elseif ( 0 === strpos( $rest, 'note-' ) && '' === $details['note'] ) {
			$details['note'] = trim( $value );
		}
	}

	$details['variant']     = array_values( array_unique( array_filter( $details['variant'] ) ) );
	$details['temperature'] = array_values( array_unique( array_filter( $details['temperature'] ) ) );
	$details['ingredients'] = array_values( array_unique( array_filter( $details['ingredients'] ) ) );
	$details['options']     = array_values( array_unique( array_filter( $details['options'] ) ) );

	return $details;
}

function siqo_station_meta_after_pipe( $value ) {
	$pos = strpos( $value, '| ' );

	if ( false === $pos ) {
		return trim( $value );
	}

	return trim( substr( $value, $pos + 2 ) );
}

function siqo_station_get_counts( $data ) {
	$counts = array( '__all' => 0 );

	foreach ( $data as $entry ) {
		$counts['__all']++;
		$slugs   = array();
		$has_none = false;

		foreach ( $entry['items'] as $item ) {
			if ( empty( $item['stations'] ) ) {
				$has_none = true;
				continue;
			}

			foreach ( $item['stations'] as $station ) {
				$slugs[ $station['slug'] ] = true;
			}
		}

		foreach ( array_keys( $slugs ) as $slug ) {
			$counts[ $slug ] = isset( $counts[ $slug ] ) ? $counts[ $slug ] + 1 : 1;
		}

		if ( $has_none ) {
			$counts['__none'] = isset( $counts['__none'] ) ? $counts['__none'] + 1 : 1;
		}
	}

	return $counts;
}

function siqo_station_get_station_terms() {
	$terms = get_terms(
		array(
			'taxonomy'   => SIQO_STATION_TAXONOMY,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $terms ) ) {
		return array();
	}

	return $terms;
}

function siqo_station_is_valid_station( $station ) {
	if ( in_array( $station, array( '__all', '__none' ), true ) ) {
		return true;
	}

	$term = get_term_by( 'slug', $station, SIQO_STATION_TAXONOMY );
	return $term instanceof WP_Term;
}

function siqo_station_render_tabs( $active, $counts ) {
	$tabs = array(
		array(
			'slug'  => '__all',
			'name'  => __( 'Tutti', 'studio-immens-quick-order' ),
			'count' => isset( $counts['__all'] ) ? $counts['__all'] : 0,
		),
	);

	foreach ( siqo_station_get_station_terms() as $term ) {
		$tabs[] = array(
			'slug'  => $term->slug,
			'name'  => $term->name,
			'count' => isset( $counts[ $term->slug ] ) ? $counts[ $term->slug ] : 0,
		);
	}

	$tabs[] = array(
		'slug'  => '__none',
		'name'  => __( 'Senza punto', 'studio-immens-quick-order' ),
		'count' => isset( $counts['__none'] ) ? $counts['__none'] : 0,
	);

	$html = '';
	foreach ( $tabs as $tab ) {
		$is_active = $active === $tab['slug'];
		$html     .= sprintf(
			'<button type="button" role="tab" class="siqo-station-tab%1$s" data-station-target="%2$s" aria-controls="siqo-station-list" aria-selected="%3$s"><span>%4$s</span><span class="siqo-station-count" data-station-count="%2$s">%5$d</span></button>',
			$is_active ? ' is-active' : '',
			esc_attr( $tab['slug'] ),
			$is_active ? 'true' : 'false',
			esc_html( $tab['name'] ),
			(int) $tab['count']
		);
	}

	return $html;
}

function siqo_station_render_list( $data, $station ) {
	$html = '';

	foreach ( $data as $entry ) {
		$visible_items = siqo_station_filter_items( $entry['items'], $station );

		if ( empty( $visible_items ) ) {
			continue;
		}

		$html .= siqo_station_render_order_card( $entry['order'], $visible_items, $station );
	}

	if ( '' === $html ) {
		$html = '<div class="siqo-station-empty"><strong>' . esc_html__( 'Nessun ordine', 'studio-immens-quick-order' ) . '</strong><span>' . esc_html__( 'Non ci sono ordini da preparare per questo punto.', 'studio-immens-quick-order' ) . '</span></div>';
	}

	return $html;
}

function siqo_station_filter_items( $items, $station ) {
	$visible = array();

	foreach ( $items as $item ) {
		if ( '__all' === $station ) {
			$visible[] = $item;
			continue;
		}

		if ( '__none' === $station ) {
			if ( empty( $item['stations'] ) ) {
				$visible[] = $item;
			}
			continue;
		}

		foreach ( $item['stations'] as $item_station ) {
			if ( $item_station['slug'] === $station ) {
				$visible[] = $item;
				break;
			}
		}
	}

	return $visible;
}

function siqo_station_render_order_card( $order, $items, $station ) {
	$order_id  = $order->get_id();
	$table     = trim( (string) $order->get_meta( 'Table_cpt' ) . ' ' . (string) $order->get_meta( 'Table' ) );
	$created   = $order->get_date_created();
	$time      = $created ? $created->date_i18n( 'H:i' ) : '';
	$is_filter = ! in_array( $station, array( '__all', '__none' ), true );

	$siqo_timer_settings = class_exists( 'SIQO_Station_Timer' )
		? SIQO_Station_Timer::settings()
		: array(
			'enabled' => false,
			'warn'    => 10,
			'late'    => 20,
		);

	$order_stations = siqo_station_get_order_stations( $order );
	/*
	 * Su un reparto specifico mostro solo la riga di QUEL reparto: lo stato
	 * si gestisce dalla sezione dedicata, non da un pulsante globale.
	 */
	if ( $is_filter ) {
		$order_stations = array_values(
			array_filter(
				$order_stations,
				function ( $order_station ) use ( $station ) {
					return isset( $order_station['slug'] ) && $order_station['slug'] === $station;
				}
			)
		);
	}
	$stage_map      = $order->get_meta( SIQO_STATION_META_KEY );
	if ( ! is_array( $stage_map ) ) {
		$stage_map = array();
	}
	$stage_flow    = siqo_station_stage_flow();
	$derived_stage = siqo_order_derived_stage( $order );
	$served_count  = 0;
	$ready_count   = 0;
	foreach ( $order_stations as $order_station ) {
		$station_state = isset( $stage_map[ $order_station['slug'] ] ) ? (string) $stage_map[ $order_station['slug'] ] : 'pending';
		if ( 'served' === $station_state ) {
			$served_count++;
		} elseif ( 'ready' === $station_state ) {
			$ready_count++;
		}
	}
	$station_total = count( $order_stations );

	ob_start();
	$siqo_card_delivery = in_array( (string) $order->get_meta( 'delivery_type' ), array( 'pickup', 'delivery' ), true );
	?>
	<article class="siqo-station-order siqo-station-order--<?php echo esc_attr( $derived_stage ); ?>" data-channel="<?php echo $siqo_card_delivery ? 'delivery' : 'table'; ?>" data-delivery-type="<?php echo esc_attr( (string) $order->get_meta( 'delivery_type' ) ); ?>">
		<header class="siqo-station-order-head">
			<div class="siqo-station-order-id">#<?php echo esc_html( $order_id ); ?></div>
			<div class="siqo-station-order-meta">
				<?php if ( $table ) : ?>
					<strong><?php echo esc_html( $table ); ?></strong>
				<?php endif; ?>
				<?php if ( $time ) : ?>
					<time><?php echo esc_html( $time ); ?></time>
				<?php endif; ?>
				<?php echo wp_kses( siqo_render_author_badge( $order ), siqo_allowed_html() ); ?>
				<?php do_action( 'siqo_station_order_meta', $order ); ?>
			</div>
			<?php if ( $station_total > 0 ) : ?>
				<span class="siqo-station-badge siqo-station-badge--<?php echo esc_attr( $derived_stage ); ?>">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: served stations, 2: total stations. */
							__( '%1$d/%2$d consegnati', 'studio-immens-quick-order' ),
							$served_count,
							$station_total
						)
					);
					?>
				</span>
			<?php endif; ?>
		</header>

		<ul class="siqo-station-items">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$detail_parts = array();
				if ( ! empty( $item['details']['variant'] ) ) {
					$detail_parts[] = implode( ', ', $item['details']['variant'] );
				}
				if ( ! empty( $item['details']['temperature'] ) ) {
					$detail_parts[] = implode( ', ', $item['details']['temperature'] );
				}
				if ( ! empty( $item['details']['options'] ) ) {
					/* translators: %s: quick options chosen for the item. */
					$detail_parts[] = sprintf( __( 'Opzioni: %s', 'studio-immens-quick-order' ), implode( ', ', $item['details']['options'] ) );
				}
				if ( ! empty( $item['details']['ingredients'] ) ) {
					$detail_parts[] = implode( ', ', $item['details']['ingredients'] );
				}
				if ( ! empty( $item['details']['note'] ) ) {
					/* translators: %s: item note. */
					$detail_parts[] = sprintf( __( 'Note: %s', 'studio-immens-quick-order' ), $item['details']['note'] );
				}
				if ( ! empty( $item['details']['modification'] ) ) {
					/* translators: %s: order modification details. */
					$detail_parts[] = sprintf( __( 'Modifiche: %s', 'studio-immens-quick-order' ), $item['details']['modification'] );
				}
				?>
				<li class="siqo-station-item">
					<span class="siqo-station-item-qty"><?php echo esc_html( $item['quantity'] ); ?>×</span>
					<span class="siqo-station-item-body">
						<span class="siqo-station-item-name"><?php echo esc_html( $item['name'] ); ?></span>
						<?php if ( ! empty( $detail_parts ) ) : ?>
							<span class="siqo-station-item-details"><?php echo esc_html( implode( ' · ', $detail_parts ) ); ?></span>
						<?php endif; ?>
						<?php if ( '__all' === $station && ! empty( $item['stations'] ) ) : ?>
							<span class="siqo-station-item-stations">
								<?php foreach ( $item['stations'] as $item_station ) : ?>
									<span class="siqo-station-chip"><?php echo esc_html( $item_station['name'] ); ?></span>
								<?php endforeach; ?>
							</span>
						<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php do_action( 'siqo_station_order_delivery', $order ); ?>

		<?php if ( 'pending' === $order->get_meta( '_siqo_approval' ) ) : ?>
			<div class="siqo-order-approval"
				data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
				data-nonce="<?php echo esc_attr( wp_create_nonce( 'siqo_order_approval' ) ); ?>">
				<div class="siqo-order-approval-head">
					<strong class="siqo-order-approval-title"><?php esc_html_e( 'Da confermare', 'studio-immens-quick-order' ); ?></strong>
					<span class="siqo-order-approval-status" role="status" aria-live="polite"></span>
				</div>
				<div class="siqo-order-approval-actions">
					<button type="button" class="siqo-station-action siqo-approve" data-order-id="<?php echo esc_attr( $order_id ); ?>"><?php esc_html_e( 'Conferma', 'studio-immens-quick-order' ); ?></button>
					<button type="button" class="siqo-station-action siqo-station-action--reset siqo-reject" data-order-id="<?php echo esc_attr( $order_id ); ?>"><?php esc_html_e( 'Rifiuta', 'studio-immens-quick-order' ); ?></button>
				</div>
			</div>
		<?php endif; ?>

		<?php
		/*
		 * Un ordine può toccare più reparti: ognuno ha il suo stato.
		 * I reparti sono una tassonomia, quindi il ciclo vale per quanti
		 * punti di preparazione esistono (non solo Bar e Cucina).
		 */
		?>
		<?php if ( ! empty( $order_stations ) ) : ?>
			<div class="siqo-order-stations">
				<?php foreach ( $order_stations as $order_station ) : ?>
					<?php
					$station_slug  = $order_station['slug'];
					$station_state = isset( $stage_map[ $station_slug ] ) ? (string) $stage_map[ $station_slug ] : 'pending';
					if ( ! isset( $stage_flow[ $station_state ] ) ) {
						$station_state = 'pending';
					}
					$station_def = $stage_flow[ $station_state ];
					?>
					<div class="siqo-order-station" data-station-row="<?php echo esc_attr( $station_slug ); ?>" data-station-state="<?php echo esc_attr( $station_state ); ?>">
						<span class="siqo-order-station-name"><?php echo esc_html( $order_station['name'] ); ?></span>
						<span class="siqo-order-station-pill siqo-order-station-pill--<?php echo esc_attr( $station_state ); ?>"><?php echo esc_html( $station_def['label'] ); ?></span>
						<?php
						if ( $siqo_timer_settings['enabled'] ) {
							$siqo_timer_window = SIQO_Station_Timer::window( $order, $station_slug, $station_state );
							if ( $siqo_timer_window ) {
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup is escaped in SIQO_Station_Timer::markup().
								echo SIQO_Station_Timer::markup(
									(int) $siqo_timer_window['start'],
									(int) $siqo_timer_window['end'],
									(int) $siqo_timer_settings['warn'],
									(int) $siqo_timer_settings['late']
								);
							}
						}
						?>
						<span class="siqo-order-station-actions">
							<?php if ( ! empty( $station_def['next'] ) ) : ?>
								<button type="button" class="siqo-order-station-next" data-station-action="<?php echo esc_attr( $station_def['next'] ); ?>" data-station="<?php echo esc_attr( $station_slug ); ?>" data-order-id="<?php echo esc_attr( $order_id ); ?>"><?php echo esc_html( $station_def['action'] ); ?></button>
							<?php endif; ?>
							<?php if ( ! empty( $station_def['prev'] ) ) : ?>
								<button type="button" class="siqo-order-station-back" data-station-action="<?php echo esc_attr( $station_def['prev'] ); ?>" data-station="<?php echo esc_attr( $station_slug ); ?>" data-order-id="<?php echo esc_attr( $order_id ); ?>" aria-label="<?php esc_attr_e( 'Torna allo stato precedente', 'studio-immens-quick-order' ); ?>" title="<?php esc_attr_e( 'Torna allo stato precedente', 'studio-immens-quick-order' ); ?>">&larr;</button>
							<?php endif; ?>
						</span>
					</div>
				<?php endforeach; ?>

				<?php if ( $station_total > 1 && $served_count < $station_total ) : ?>
					<button type="button" class="siqo-order-serve-all" data-station-action="served" data-station="__all" data-order-id="<?php echo esc_attr( $order_id ); ?>"><?php esc_html_e( 'Tutto consegnato', 'studio-immens-quick-order' ); ?></button>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<footer class="siqo-station-order-foot">
			<button type="button" class="siqo-order-details-button" data-order-details="<?php echo esc_attr( $order_id ); ?>" aria-haspopup="dialog">
				<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
				<?php esc_html_e( 'Dettagli', 'studio-immens-quick-order' ); ?>
			</button>
			<?php
			/*
			 * Punto di aggancio per le azioni sul singolo ordine.
			 * Il Pro aggiunge qui il pulsante "Stampa comanda"; il free non
			 * deve conoscere le stampanti, quindi si limita a offrire lo slot.
			 */
			do_action( 'siqo_station_order_footer_actions', $order, $station );
			?>
		</footer>
	</article>
	<?php
	return ob_get_clean();
}

function siqo_station_order_has_station( $order, $station ) {
	foreach ( $order->get_items() as $item ) {
		foreach ( siqo_station_get_item_terms( $item ) as $item_station ) {
			if ( $item_station['slug'] === $station ) {
				return true;
			}
		}
	}

	return false;
}

function siqo_station_status_label( $status ) {
	switch ( $status ) {
		case 'preparing':
			return __( 'In preparazione', 'studio-immens-quick-order' );
		case 'ready':
			return __( 'Pronto', 'studio-immens-quick-order' );
		case 'served':
			return __( 'Consegnato', 'studio-immens-quick-order' );
		case 'pending':
		default:
			return __( 'In attesa', 'studio-immens-quick-order' );
	}
}

/**
 * Flusso di stato per singolo reparto.
 *
 * I reparti sono una tassonomia: qui non c'è alcun limite a Bar e Cucina,
 * il ciclo vale per qualunque punto di preparazione esista.
 */
function siqo_station_stage_flow() {
	return array(
		'pending'   => array(
			'label'  => __( 'In attesa', 'studio-immens-quick-order' ),
			'action' => __( 'Inizia', 'studio-immens-quick-order' ),
			'next'   => 'preparing',
			'prev'   => '',
		),
		'preparing' => array(
			'label'  => __( 'In preparazione', 'studio-immens-quick-order' ),
			'action' => __( 'Pronto', 'studio-immens-quick-order' ),
			'next'   => 'ready',
			'prev'   => 'pending',
		),
		'ready'     => array(
			'label'  => __( 'Pronto', 'studio-immens-quick-order' ),
			'action' => __( 'Consegnato', 'studio-immens-quick-order' ),
			'next'   => 'served',
			'prev'   => 'preparing',
		),
		'served'    => array(
			'label'  => __( 'Consegnato', 'studio-immens-quick-order' ),
			'action' => '',
			'next'   => '',
			'prev'   => 'ready',
		),
	);
}

/**
 * Reparti coinvolti in un ordine (uno stato per ciascuno).
 *
 * @return array[] [ ['slug' => 'cucina', 'name' => 'Cucina'], ... ]
 */
function siqo_station_get_order_stations( $order ) {
	$stations = array();

	foreach ( $order->get_items() as $item ) {
		foreach ( siqo_station_get_item_terms( $item ) as $station ) {
			$stations[ $station['slug'] ] = $station;
		}
	}

	return array_values( $stations );
}

/**
 * Stato riassuntivo dell'ordine, derivato dai reparti.
 */
function siqo_order_derived_stage( $order ) {
	$stations = siqo_station_get_order_stations( $order );
	if ( empty( $stations ) ) {
		return siqo_order_stage( $order );
	}

	$status_map = $order->get_meta( SIQO_STATION_META_KEY );
	if ( ! is_array( $status_map ) ) {
		$status_map = array();
	}

	$counts = array( 'pending' => 0, 'preparing' => 0, 'ready' => 0, 'served' => 0 );
	foreach ( $stations as $station ) {
		$status = isset( $status_map[ $station['slug'] ] ) ? (string) $status_map[ $station['slug'] ] : 'pending';
		if ( ! isset( $counts[ $status ] ) ) {
			$status = 'pending';
		}
		$counts[ $status ]++;
	}

	$total = count( $stations );

	if ( $counts['served'] === $total ) {
		return 'served';
	}
	if ( ( $counts['ready'] + $counts['served'] ) === $total ) {
		return 'ready';
	}
	if ( $counts['pending'] === $total ) {
		return 'new';
	}

	return 'in_progress';
}
