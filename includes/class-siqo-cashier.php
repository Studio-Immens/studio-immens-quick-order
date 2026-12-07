<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chiusura giornaliera della cassa gestionale.
 *
 * Legge i pagamenti registrati in modalità esterna, li raggruppa per
 * strumento e confronta il contante atteso con quello contato. Non è una
 * chiusura fiscale: la Z resta sul registratore telematico del ristorante.
 */
class SIQO_Cashier {

	const DB_VERSION = '1.0.0';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'admin_post_siqo_cashier_export', array( __CLASS__, 'export_csv' ) );
	}

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'siqo_cash_closings';
	}

	public static function maybe_install() {
		if ( get_option( 'siqo_cash_closings_db' ) === self::DB_VERSION ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table_name();
		$collate = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			closing_date date NOT NULL,
			expected_total decimal(12,2) NOT NULL DEFAULT 0,
			cash_expected decimal(12,2) NOT NULL DEFAULT 0,
			cash_counted decimal(12,2) NOT NULL DEFAULT 0,
			difference decimal(12,2) NOT NULL DEFAULT 0,
			totals longtext DEFAULT NULL,
			notes text DEFAULT NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY closing_date (closing_date)
		) {$collate};";

		dbDelta( $sql );
		update_option( 'siqo_cash_closings_db', self::DB_VERSION, false );
	}

	/**
	 * @param string $date Y-m-d.
	 * @return object[]
	 */
	public static function payments_for_date( $date ) {
		global $wpdb;
		$table = SIQO_Table_Billing::table_name();

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE DATE(created_at) = %s ORDER BY id ASC",
				self::sanitize_date( $date )
			)
		);
	}

	/**
	 * @param string $date Y-m-d.
	 * @return array
	 */
	public static function totals_for_date( $date ) {
		$date   = self::sanitize_date( $date );
		$rows   = self::payments_for_date( $date );
		$totals = array();
		$sum    = 0.0;
		$tables = array();

		foreach ( $rows as $row ) {
			$method = (string) $row->method;
			if ( ! isset( $totals[ $method ] ) ) {
				$totals[ $method ] = array(
					'method' => $method,
					'label'  => SIQO_Table_Billing::method_label( $method ),
					'count'  => 0,
					'amount' => 0.0,
				);
			}
			$totals[ $method ]['count']++;
			$totals[ $method ]['amount'] += (float) $row->amount;
			$sum += (float) $row->amount;
			$tables[ (int) $row->table_id ] = true;
		}

		foreach ( $totals as &$total ) {
			$total['amount'] = round( (float) $total['amount'], 2 );
		}
		unset( $total );

		return array(
			'date'          => $date,
			'payments'      => $rows,
			'totals'        => $totals,
			'expected'      => round( $sum, 2 ),
			'cash_expected' => isset( $totals['contante'] ) ? (float) $totals['contante']['amount'] : 0.0,
			'tables'        => count( $tables ),
		);
	}

	/**
	 * @param string $date Y-m-d.
	 * @return object[]
	 */
	public static function closings_for_date( $date ) {
		global $wpdb;
		$table = self::table_name();

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE closing_date = %s ORDER BY id DESC",
				self::sanitize_date( $date )
			)
		);
	}

	/**
	 * Registra la chiusura gestionale della giornata.
	 *
	 * @param string $date         Y-m-d.
	 * @param mixed  $cash_counted Contante contato.
	 * @param string $notes        Note.
	 * @return array|WP_Error
	 */
	public static function close_day( $date, $cash_counted, $notes = '' ) {
		$date         = self::sanitize_date( $date );
		$cash_counted = round( (float) str_replace( ',', '.', (string) $cash_counted ), 2 );
		$totals       = self::totals_for_date( $date );

		if ( $cash_counted < 0 ) {
			return new WP_Error( 'siqo_cash_negative', __( 'Il contante contato non può essere negativo.', 'studio-immens-quick-order' ) );
		}

		global $wpdb;
		$inserted = $wpdb->insert(
			self::table_name(),
			array(
				'closing_date'   => $date,
				'expected_total' => $totals['expected'],
				'cash_expected'  => $totals['cash_expected'],
				'cash_counted'   => $cash_counted,
				'difference'     => round( $cash_counted - $totals['cash_expected'], 2 ),
				'totals'         => wp_json_encode( $totals['totals'] ),
				'notes'          => sanitize_textarea_field( (string) $notes ),
				'created_by'     => get_current_user_id(),
				'created_at'     => current_time( 'mysql', true ),
			),
			array( '%s', '%f', '%f', '%f', '%f', '%s', '%s', '%d', '%s' )
		);

		if ( ! $inserted ) {
			return new WP_Error( 'siqo_cash_db', __( 'Non è stato possibile salvare la chiusura.', 'studio-immens-quick-order' ) );
		}

		return array(
			'id'        => (int) $wpdb->insert_id,
			'totals'    => $totals,
			'counted'   => $cash_counted,
			'difference' => round( $cash_counted - $totals['cash_expected'], 2 ),
		);
	}

	/**
	 * Render della vista Cassa.
	 *
	 * @return string
	 */
	public static function render_panel() {
		if ( ! class_exists( 'SIQO_Management' ) || ! SIQO_Management::can( 'view_reports' ) ) {
			return '<div class="siqo-denied">' . esc_html__( 'Modulo non disponibile.', 'studio-immens-quick-order' ) . '</div>';
		}

		$date = isset( $_GET['date'] ) ? self::sanitize_date( wp_unslash( $_GET['date'] ) ) : current_time( 'Y-m-d' );

		if ( isset( $_POST['siqo_cashier_action'] ) && 'close' === $_POST['siqo_cashier_action'] ) {
			check_admin_referer( 'siqo_cashier_close', 'siqo_cashier_nonce' );
			$result = self::close_day(
				$date,
				isset( $_POST['cash_counted'] ) ? wp_unslash( $_POST['cash_counted'] ) : '',
				isset( $_POST['cash_notes'] ) ? wp_unslash( $_POST['cash_notes'] ) : ''
			);
			$saved = is_wp_error( $result ) ? 'error' : '1';
			wp_safe_redirect(
				add_query_arg(
					array(
						'view' => 'cashier',
						'date' => $date,
						'saved' => $saved,
					),
					SIQO_Management::page_url()
				)
			);
			exit;
		}

		$totals    = self::totals_for_date( $date );
		$closings  = self::closings_for_date( $date );
		$export    = wp_nonce_url(
			admin_url( 'admin-post.php?action=siqo_cashier_export&date=' . rawurlencode( $date ) ),
			'siqo_cashier_export'
		);
		$last      = $closings ? $closings[0] : null;

		ob_start();
		?>
		<div class="siqo-module siqo-cashier">
			<header class="siqo-module-head">
				<div>
					<p class="siqo-eyebrow"><?php esc_html_e( 'Cassa', 'studio-immens-quick-order' ); ?></p>
					<h1><?php esc_html_e( 'Chiusura giornaliera', 'studio-immens-quick-order' ); ?></h1>
					<p><?php esc_html_e( 'Incassi gestionali per strumento, contante atteso e differenza. La chiusura fiscale resta sull’RT del ristorante.', 'studio-immens-quick-order' ); ?></p>
				</div>
			</header>

			<?php if ( isset( $_GET['saved'] ) ) : ?>
				<div class="siqo-notice <?php echo 'error' === $_GET['saved'] ? 'is-error' : 'is-ok'; ?>">
					<?php echo 'error' === $_GET['saved'] ? esc_html__( 'Chiusura non salvata.', 'studio-immens-quick-order' ) : esc_html__( 'Chiusura salvata.', 'studio-immens-quick-order' ); ?>
				</div>
			<?php endif; ?>

			<div class="siqo-cashier-tools">
				<form class="siqo-form siqo-cashier-date" method="get" action="<?php echo esc_url( SIQO_Management::page_url() ); ?>">
					<input type="hidden" name="view" value="cashier">
					<label><?php esc_html_e( 'Giorno', 'studio-immens-quick-order' ); ?>
						<input type="date" name="date" value="<?php echo esc_attr( $date ); ?>">
					</label>
					<button type="submit" class="siqo-btn"><?php esc_html_e( 'Mostra', 'studio-immens-quick-order' ); ?></button>
					<a class="siqo-btn" href="<?php echo esc_url( add_query_arg( array( 'view' => 'cashier', 'date' => current_time( 'Y-m-d' ) ), SIQO_Management::page_url() ) ); ?>"><?php esc_html_e( 'Oggi', 'studio-immens-quick-order' ); ?></a>
				</form>
				<a class="siqo-btn" href="<?php echo esc_url( $export ); ?>"><?php esc_html_e( 'Esporta CSV', 'studio-immens-quick-order' ); ?></a>
			</div>

			<div class="siqo-stat-grid siqo-stat-grid-four">
				<article class="siqo-stat siqo-tone-brand"><span class="dashicons dashicons-money-alt"></span><p><?php esc_html_e( 'Incasso', 'studio-immens-quick-order' ); ?></p><strong><?php echo wp_kses_post( wc_price( $totals['expected'] ) ); ?></strong></article>
				<article class="siqo-stat siqo-tone-neutral"><span class="dashicons dashicons-bank"></span><p><?php esc_html_e( 'Contante atteso', 'studio-immens-quick-order' ); ?></p><strong><?php echo wp_kses_post( wc_price( $totals['cash_expected'] ) ); ?></strong></article>
				<article class="siqo-stat siqo-tone-warn"><span class="dashicons dashicons-list-view"></span><p><?php esc_html_e( 'Pagamenti', 'studio-immens-quick-order' ); ?></p><strong><?php echo esc_html( count( $totals['payments'] ) ); ?></strong></article>
				<article class="siqo-stat siqo-tone-neutral"><span class="dashicons dashicons-store"></span><p><?php esc_html_e( 'Tavoli', 'studio-immens-quick-order' ); ?></p><strong><?php echo esc_html( $totals['tables'] ); ?></strong></article>
			</div>

			<div class="siqo-two-col">
				<div class="siqo-panel">
					<div class="siqo-panel-head"><h2><?php esc_html_e( 'Totali per strumento', 'studio-immens-quick-order' ); ?></h2></div>
					<table class="siqo-table">
						<thead><tr><th><?php esc_html_e( 'Strumento', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Pagamenti', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Totale', 'studio-immens-quick-order' ); ?></th></tr></thead>
						<tbody>
							<?php if ( empty( $totals['totals'] ) ) : ?>
								<tr><td colspan="3" class="siqo-empty"><?php esc_html_e( 'Nessun pagamento in questa giornata.', 'studio-immens-quick-order' ); ?></td></tr>
							<?php endif; ?>
							<?php foreach ( $totals['totals'] as $row ) : ?>
								<tr><td><?php echo esc_html( $row['label'] ); ?></td><td><?php echo esc_html( $row['count'] ); ?></td><td><?php echo wp_kses_post( wc_price( $row['amount'] ) ); ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<div class="siqo-panel">
					<div class="siqo-panel-head"><h2><?php esc_html_e( 'Chiudi la giornata', 'studio-immens-quick-order' ); ?></h2></div>
					<form class="siqo-form" method="post" action="<?php echo esc_url( add_query_arg( array( 'view' => 'cashier', 'date' => $date ), SIQO_Management::page_url() ) ); ?>">
						<?php wp_nonce_field( 'siqo_cashier_close', 'siqo_cashier_nonce' ); ?>
						<input type="hidden" name="siqo_cashier_action" value="close">
						<label><?php esc_html_e( 'Contante contato', 'studio-immens-quick-order' ); ?>
							<input type="text" name="cash_counted" inputmode="decimal" value="<?php echo esc_attr( $last ? number_format( (float) $last->cash_counted, 2, ',', '' ) : '' ); ?>" placeholder="0,00">
						</label>
						<label><?php esc_html_e( 'Note', 'studio-immens-quick-order' ); ?>
							<textarea name="cash_notes" rows="2" placeholder="<?php esc_attr_e( 'Annotazioni sulla chiusura', 'studio-immens-quick-order' ); ?>"></textarea>
						</label>
						<button type="submit" class="siqo-btn siqo-btn-primary"><?php esc_html_e( 'Registra chiusura', 'studio-immens-quick-order' ); ?></button>
					</form>
				</div>
			</div>

			<div class="siqo-panel">
				<div class="siqo-panel-head"><h2><?php esc_html_e( 'Movimenti del giorno', 'studio-immens-quick-order' ); ?></h2></div>
				<table class="siqo-table">
					<thead><tr><th><?php esc_html_e( 'Ora', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Tavolo', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Conto', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Strumento', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Operatore', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Importo', 'studio-immens-quick-order' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $totals['payments'] ) ) : ?>
							<tr><td colspan="6" class="siqo-empty"><?php esc_html_e( 'Nessun movimento.', 'studio-immens-quick-order' ); ?></td></tr>
						<?php endif; ?>
						<?php foreach ( $totals['payments'] as $payment ) : ?>
							<?php
							$user = (int) $payment->created_by ? get_userdata( (int) $payment->created_by ) : null;
							$time = mysql2date( 'H:i', $payment->created_at );
							$table_name = get_the_title( (int) $payment->table_id );
							$check_label = (int) $payment->check_id ? 'Conto ' . (int) $payment->check_id : '—';
							?>
							<tr>
								<td data-label="<?php esc_attr_e( 'Ora', 'studio-immens-quick-order' ); ?>"><?php echo esc_html( $time ); ?></td>
								<td data-label="<?php esc_attr_e( 'Tavolo', 'studio-immens-quick-order' ); ?>"><?php echo esc_html( $table_name ? $table_name : '—' ); ?></td>
								<td data-label="<?php esc_attr_e( 'Conto', 'studio-immens-quick-order' ); ?>"><?php echo esc_html( $check_label ); ?></td>
								<td data-label="<?php esc_attr_e( 'Strumento', 'studio-immens-quick-order' ); ?>"><?php echo esc_html( SIQO_Table_Billing::method_label( (string) $payment->method ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'Operatore', 'studio-immens-quick-order' ); ?>"><?php echo esc_html( $user ? $user->display_name : '—' ); ?></td>
								<td data-label="<?php esc_attr_e( 'Importo', 'studio-immens-quick-order' ); ?>"><?php echo wp_kses_post( wc_price( (float) $payment->amount ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="siqo-panel">
				<div class="siqo-panel-head"><h2><?php esc_html_e( 'Chiusure registrate', 'studio-immens-quick-order' ); ?></h2></div>
				<table class="siqo-table">
					<thead><tr><th><?php esc_html_e( 'Ora', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Atteso', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Contante atteso', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Contante contato', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Differenza', 'studio-immens-quick-order' ); ?></th><th><?php esc_html_e( 'Note', 'studio-immens-quick-order' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $closings ) ) : ?>
							<tr><td colspan="6" class="siqo-empty"><?php esc_html_e( 'Nessuna chiusura registrata.', 'studio-immens-quick-order' ); ?></td></tr>
						<?php endif; ?>
						<?php foreach ( $closings as $closing ) : ?>
							<?php $user = (int) $closing->created_by ? get_userdata( (int) $closing->created_by ) : null; ?>
							<tr>
								<td><?php echo esc_html( mysql2date( 'H:i', $closing->created_at ) ); ?></td>
								<td><?php echo wp_kses_post( wc_price( (float) $closing->expected_total ) ); ?></td>
								<td><?php echo wp_kses_post( wc_price( (float) $closing->cash_expected ) ); ?></td>
								<td><?php echo wp_kses_post( wc_price( (float) $closing->cash_counted ) ); ?></td>
								<td><?php echo wp_kses_post( wc_price( (float) $closing->difference ) ); ?></td>
								<td><?php echo esc_html( trim( (string) $closing->notes ) ); ?><?php echo $user ? ' · ' . esc_html( $user->display_name ) : ''; ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * CSV della giornata.
	 *
	 * @return void
	 */
	public static function export_csv() {
		if ( ! class_exists( 'SIQO_Management' ) || ! SIQO_Management::can( 'view_reports' ) ) {
			wp_die( esc_html__( 'Accesso negato.', 'studio-immens-quick-order' ) );
		}
		check_admin_referer( 'siqo_cashier_export' );

		$date   = isset( $_GET['date'] ) ? self::sanitize_date( wp_unslash( $_GET['date'] ) ) : current_time( 'Y-m-d' );
		$totals = self::totals_for_date( $date );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="cassa-' . $date . '.csv"' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Data', 'Ora', 'Tavolo', 'Conto', 'Strumento', 'Operatore', 'Importo' ) );
		foreach ( $totals['payments'] as $payment ) {
			$user = (int) $payment->created_by ? get_userdata( (int) $payment->created_by ) : null;
			fputcsv(
				$out,
				array(
					$date,
					mysql2date( 'H:i', $payment->created_at ),
					get_the_title( (int) $payment->table_id ),
					(int) $payment->check_id ? 'Conto ' . (int) $payment->check_id : '',
					SIQO_Table_Billing::method_label( (string) $payment->method ),
					$user ? $user->display_name : '',
					number_format( (float) $payment->amount, 2, ',', '' ),
				)
			);
		}
		fclose( $out );
		exit;
	}

	/**
	 * @param string $date Data.
	 * @return string
	 */
	private static function sanitize_date( $date ) {
		$date = (string) $date;
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : current_time( 'Y-m-d' );
	}
}

SIQO_Cashier::init();
