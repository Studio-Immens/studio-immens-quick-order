<?php
defined( 'ABSPATH' ) || exit;

function siqo_table_session_ajax() {
	if ( ! isset( $_POST['_siqo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_siqo_nonce'] ) ), 'siqo_table_session' ) ) {
		wp_send_json_error( array( 'message' => __( 'Richiesta non valida.', 'studio-immens-quick-order' ) ), 403 );
	}

	if ( ! class_exists( 'SIQO_Management' ) || ! SIQO_Management::can( 'manage_tables' ) ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	if ( ! class_exists( 'SIQO_Table_Sessions' ) ) {
		wp_send_json_error( array( 'message' => __( 'Gestione tavoli non disponibile.', 'studio-immens-quick-order' ) ), 500 );
	}

	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;

	$hook   = preg_replace( '/^wp_ajax_(?:nopriv_)?/', '', (string) current_action() );
	$action = '';
	if ( 'siqo_table_open' === $hook ) {
		$action = 'open';
	} elseif ( 'siqo_table_close' === $hook ) {
		$action = 'close';
	} elseif ( 'siqo_tables_close_all' === $hook ) {
		$action = 'close_all';
	}

	if ( '' === $action ) {
		wp_send_json_error( array( 'message' => __( 'Richiesta non valida.', 'studio-immens-quick-order' ) ), 400 );
	}

	if ( isset( $_POST['do'] ) ) {
		$posted_action = sanitize_key( wp_unslash( $_POST['do'] ) );
		$allowed_do    = 'close_all' === $action ? array( 'close_all' ) : array( 'open', 'close' );
		if ( ! in_array( $posted_action, $allowed_do, true ) || $posted_action !== $action ) {
			wp_send_json_error( array( 'message' => __( 'Richiesta non valida.', 'studio-immens-quick-order' ) ), 400 );
		}
	}

	if ( 'close_all' === $action ) {
		$closed = SIQO_Table_Sessions::close_all();
		if ( $closed > 0 ) {
			$message = sprintf(
				/* translators: %d: number of closed tables. */
				_n( '%d tavolo chiuso.', '%d tavoli chiusi.', $closed, 'studio-immens-quick-order' ),
				$closed
			);
		} else {
			$message = __( 'Nessun tavolo attivo da chiudere.', 'studio-immens-quick-order' );
		}
		wp_send_json_success(
			array(
				'closed'  => (int) $closed,
				'message' => $message,
			)
		);
	}

	if ( ! $table_id || 'siqo_tables' !== get_post_type( $table_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Tavolo non valido.', 'studio-immens-quick-order' ) ), 400 );
	}

	if ( 'close' === $action ) {
		SIQO_Table_Sessions::close( $table_id, 'closed' );
		wp_send_json_success(
			array(
				'table_id' => $table_id,
				'active'   => false,
				'label'    => __( 'Non attivo', 'studio-immens-quick-order' ),
			)
		);
	}

	$result = SIQO_Table_Sessions::open( $table_id, get_current_user_id(), 'list' );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	$session = $result['session'];
	wp_send_json_success(
		array(
			'table_id'   => $table_id,
			'active'     => true,
			'expires_at' => $session->expires_at,
			/* translators: %s: session expiry time. */
			'label'      => sprintf( __( 'Attivo fino alle %s', 'studio-immens-quick-order' ), wp_date( 'H:i', strtotime( $session->expires_at . ' UTC' ) ) ),
		)
	);
}
add_action( 'wp_ajax_siqo_table_open', 'siqo_table_session_ajax' );
add_action( 'wp_ajax_siqo_table_close', 'siqo_table_session_ajax' );
add_action( 'wp_ajax_siqo_tables_close_all', 'siqo_table_session_ajax' );

/**
 * Restituisce (generandolo se serve) il QR del tavolo, da mostrare a schermo.
 */
function siqo_table_qr_ajax() {
	if ( ! isset( $_POST['_siqo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_siqo_nonce'] ) ), 'siqo_table_session' ) ) {
		wp_send_json_error( array( 'message' => __( 'Richiesta non valida.', 'studio-immens-quick-order' ) ), 403 );
	}

	if ( ! class_exists( 'SIQO_Management' ) || ! SIQO_Management::can( 'manage_tables' ) ) {
		wp_send_json_error( array( 'message' => __( 'Accesso negato.', 'studio-immens-quick-order' ) ), 403 );
	}

	if ( ! function_exists( 'SIQO_get_qr_dir' ) || ! class_exists( 'SIQO_Table_Sessions' ) ) {
		wp_send_json_error( array( 'message' => __( 'Generatore QR non disponibile.', 'studio-immens-quick-order' ) ), 500 );
	}

	$table_id = isset( $_POST['table_id'] ) ? absint( wp_unslash( $_POST['table_id'] ) ) : 0;
	if ( ! $table_id || 'siqo_tables' !== get_post_type( $table_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Tavolo non valido.', 'studio-immens-quick-order' ) ), 400 );
	}

	require_once dirname( dirname( dirname( __FILE__ ) ) ) . '/includes/phpqrcode/qrlib.php';

	$url      = SIQO_Table_Sessions::table_url( $table_id );
	$size     = 480;
	$hash     = substr( md5( $url ), 0, 8 );
	$filename = SIQO_get_qr_dir() . 'table_' . $table_id . '_' . $size . '_' . $hash . '.png';

	if ( ! file_exists( $filename ) ) {
		\SIQO\QuickOrder\PhpQrCode\QRcode::png( $url, $filename, 'L', 10, 2 );
	}

	if ( ! file_exists( $filename ) ) {
		wp_send_json_error( array( 'message' => __( 'Impossibile generare il QR.', 'studio-immens-quick-order' ) ), 500 );
	}

	wp_send_json_success(
		array(
			'url'   => SIQO_get_qr_url() . basename( $filename ),
			'table' => get_the_title( $table_id ),
			'link'  => $url,
		)
	);
}
add_action( 'wp_ajax_siqo_table_qr', 'siqo_table_qr_ajax' );

/**
 * Elenco tavoli con lo stato di apertura, per aggiornare in tempo reale il
 * selettore del menu cliente (nessun dato sensibile: solo nome e apertura).
 */
function siqo_tables_active_ajax() {
	if ( ! class_exists( 'SIQO_Table_Sessions' ) ) {
		wp_send_json_error( array( 'message' => __( 'Gestione tavoli non disponibile.', 'studio-immens-quick-order' ) ), 500 );
	}

	$tables = get_posts(
		array(
			'post_type'   => 'siqo_tables',
			'numberposts' => 200,
			'post_status' => 'publish',
			'orderby'     => 'title',
			'order'       => 'ASC',
		)
	);
	if ( function_exists( 'siqo_sort_tables_natural' ) ) {
		$tables = siqo_sort_tables_natural( $tables );
	}

	$active = SIQO_Table_Sessions::active_table_ids();
	$out    = array();

	foreach ( $tables as $table ) {
		$out[] = array(
			'id'     => (int) $table->ID,
			'name'   => $table->post_title,
			'active' => in_array( (int) $table->ID, $active, true ),
		);
	}

	wp_send_json_success( array( 'tables' => $out ) );
}
add_action( 'wp_ajax_siqo_tables_active', 'siqo_tables_active_ajax' );
add_action( 'wp_ajax_nopriv_siqo_tables_active', 'siqo_tables_active_ajax' );

function siqo_table_session_render_bar( $compact = false ) {
	if ( ! class_exists( 'SIQO_Management' ) || ! SIQO_Management::can( 'manage_tables' ) ) {
		return '';
	}

	$tables = get_posts(
		array(
			'post_type'   => 'siqo_tables',
			'numberposts' => 100,
			'orderby'     => 'title',
			'order'       => 'ASC',
			'post_status' => 'publish',
		)
	);
	if ( function_exists( 'siqo_sort_tables_natural' ) ) {
		$tables = siqo_sort_tables_natural( $tables );
	}
	$active_ids = class_exists( 'SIQO_Table_Sessions' ) ? SIQO_Table_Sessions::active_table_ids() : array();
	$expiries   = array();
	foreach ( $active_ids as $active_id ) {
		$active_session = SIQO_Table_Sessions::get_active_for_table( $active_id );
		if ( $active_session ) {
			$expiries[ (int) $active_id ] = $active_session->expires_at;
		}
	}

	ob_start();
	?>
	<div class="siqo-table-session-bar<?php echo $compact ? ' is-compact' : ''; ?>" data-collapsed="1"
		data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-nonce="<?php echo esc_attr( wp_create_nonce( 'siqo_table_session' ) ); ?>"
		data-label-open="<?php esc_attr_e( 'Apri', 'studio-immens-quick-order' ); ?>"
		data-label-close="<?php esc_attr_e( 'Chiudi', 'studio-immens-quick-order' ); ?>"
		data-confirm-close-all="<?php esc_attr_e( 'Chiudere tutti i tavoli attivi?', 'studio-immens-quick-order' ); ?>">
		<?php
		/*
		 * Intestazione collassabile: con 30 tavoli questa barra restava sempre
		 * aperta e occupava metà pagina. Ora parte chiusa e si apre all'occorrenza
		 * (tasto Apri/Chiudi con lo stato letto dal DOM), mostrando sempre quante
		 * sessioni sono attive. In modalità compatta resta com'era.
		 */
		?>
		<div class="siqo-table-session-head">
			<button type="button" class="siqo-table-session-toggle" data-session-toggle aria-expanded="false">
				<span class="siqo-table-session-toggle-caret" aria-hidden="true"></span>
				<span class="siqo-table-session-head-text">
					<span class="siqo-table-session-title"><?php esc_html_e( 'Tavoli', 'studio-immens-quick-order' ); ?><?php if ( ! empty( $active_ids ) ) : ?> <span class="siqo-table-session-active-count"><?php echo esc_html( count( $active_ids ) ); ?></span><?php endif; ?></span>
					<span class="siqo-table-session-help"><?php esc_html_e( 'Apri un tavolo o mostra il QR per far ordinare gli ospiti.', 'studio-immens-quick-order' ); ?></span>
				</span>
			</button>
			<?php if ( ! empty( $tables ) ) : ?>
				<button type="button" class="siqo-table-close-all" data-table-close-all<?php disabled( empty( $active_ids ) ); ?>>
					<?php esc_html_e( 'Chiudi tutti', 'studio-immens-quick-order' ); ?>
				</button>
			<?php endif; ?>
		</div>

		<div class="siqo-table-session-body" data-session-body hidden>
		<?php if ( empty( $tables ) ) : ?>
			<p class="siqo-table-session-empty"><?php esc_html_e( 'Nessun tavolo configurato.', 'studio-immens-quick-order' ); ?></p>
		<?php else : ?>
			<ul class="siqo-table-grid">
				<?php foreach ( $tables as $siqo_table ) : ?>
					<?php
					$siqo_table_id = (int) $siqo_table->ID;
					$siqo_active   = in_array( $siqo_table_id, $active_ids, true );
					$siqo_expires  = $siqo_active && isset( $expiries[ $siqo_table_id ] ) ? (string) $expiries[ $siqo_table_id ] : '';
					$siqo_label    = $siqo_active
						? ( $siqo_expires
							/* translators: %s: session expiry time. */
							? sprintf( __( 'Attivo fino alle %s', 'studio-immens-quick-order' ), wp_date( 'H:i', strtotime( $siqo_expires . ' UTC' ) ) )
							: __( 'Attivo', 'studio-immens-quick-order' ) )
						: __( 'Non attivo', 'studio-immens-quick-order' );
					?>
					<li class="siqo-table-chip<?php echo $siqo_active ? ' is-active' : ''; ?>" data-table-id="<?php echo esc_attr( $siqo_table_id ); ?>" data-expires="<?php echo esc_attr( $siqo_expires ); ?>">
						<span class="siqo-table-chip-body">
							<span class="siqo-table-chip-name"><?php echo esc_html( $siqo_table->post_title ); ?></span>
							<span class="siqo-table-chip-status"><?php echo esc_html( $siqo_label ); ?></span>
						</span>
						<span class="siqo-table-chip-actions">
							<button type="button" class="siqo-table-qr" data-table-qr="<?php echo esc_attr( $siqo_table_id ); ?>" aria-label="<?php esc_attr_e( 'Mostra il QR del tavolo', 'studio-immens-quick-order' ); ?>" title="<?php esc_attr_e( 'Mostra il QR da far scansionare al cliente', 'studio-immens-quick-order' ); ?>">QR</button>
							<button type="button" class="siqo-table-toggle<?php echo $siqo_active ? ' is-close' : ' is-open'; ?>" data-do="<?php echo $siqo_active ? 'close' : 'open'; ?>" aria-pressed="<?php echo $siqo_active ? 'true' : 'false'; ?>">
								<?php echo $siqo_active ? esc_html__( 'Chiudi', 'studio-immens-quick-order' ) : esc_html__( 'Apri', 'studio-immens-quick-order' ); ?>
							</button>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		</div>

		<p class="siqo-table-session-status" role="status" aria-live="polite"></p>

		<div class="siqo-qr-modal" data-qr-modal hidden>
			<div class="siqo-qr-modal-backdrop" data-qr-close></div>
			<div class="siqo-qr-modal-box" role="dialog" aria-modal="true" aria-labelledby="siqo-qr-modal-title">
				<p class="siqo-qr-modal-kicker"><?php esc_html_e( 'Inquadra con la fotocamera', 'studio-immens-quick-order' ); ?></p>
				<h3 class="siqo-qr-modal-title" id="siqo-qr-modal-title"><?php esc_html_e( 'Tavolo', 'studio-immens-quick-order' ); ?></h3>
				<img class="siqo-qr-modal-img" src="" alt="" />
				<p class="siqo-qr-modal-url"></p>
				<div class="siqo-qr-modal-actions">
					<a class="siqo-qr-modal-download" data-qr-download download href="#">
						<span class="dashicons dashicons-download" aria-hidden="true"></span>
						<?php esc_html_e( 'Scarica PNG', 'studio-immens-quick-order' ); ?>
					</a>
					<button type="button" class="siqo-qr-modal-print" data-qr-print>
						<span class="dashicons dashicons-printer" aria-hidden="true"></span>
						<?php esc_html_e( 'Stampa', 'studio-immens-quick-order' ); ?>
					</button>
					<button type="button" class="siqo-qr-modal-close" data-qr-close><?php esc_html_e( 'Chiudi', 'studio-immens-quick-order' ); ?></button>
				</div>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
