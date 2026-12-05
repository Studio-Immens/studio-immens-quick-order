<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cassa gestionale per tavolo: pagamenti parziali e chiusura del conto.
 *
 * Il plugin non emette documenti fiscali in modalità esterna. Qui registra
 * come il conto è stato coperto (contante, carta, elettronico, ticket) e
 * chiude il tavolo quando il totale dei pagamenti raggiunge il conto.
 */
class SIQO_Table_Billing {

	const DB_VERSION = '1.0.0';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_install' ) );
	}

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'siqo_table_payments';
	}

	public static function maybe_install() {
		if ( get_option( 'siqo_table_payments_db' ) === self::DB_VERSION ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table_name();
		$collate = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			table_id bigint(20) unsigned NOT NULL DEFAULT 0,
			session_id bigint(20) unsigned NOT NULL DEFAULT 0,
			amount decimal(12,2) NOT NULL DEFAULT 0,
			method varchar(20) NOT NULL DEFAULT '',
			note varchar(190) NOT NULL DEFAULT '',
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'paid',
			PRIMARY KEY  (id),
			KEY table_id (table_id),
			KEY created_at (created_at)
		) {$collate};";

		dbDelta( $sql );
		update_option( 'siqo_table_payments_db', self::DB_VERSION, false );
	}

	/**
	 * @param int $table_id ID tavolo.
	 * @return object[]
	 */
	public static function payments( $table_id ) {
		global $wpdb;
		$table = self::table_name();

		return (array) $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE table_id = %d ORDER BY id ASC", absint( $table_id ) )
		);
	}

	/**
	 * @param int $table_id ID tavolo.
	 * @return float
	 */
	public static function paid_total( $table_id ) {
		$total = 0.0;
		foreach ( self::payments( $table_id ) as $payment ) {
			$total += (float) $payment->amount;
		}

		return round( $total, 2 );
	}

	/**
	 * @param int $table_id ID tavolo.
	 * @return int[]
	 */
	public static function table_orders( $table_id ) {
		$title = get_the_title( $table_id );
		$ids   = wc_get_orders(
			array(
				'limit'      => -1,
				'return'     => 'ids',
				'status'     => array( 'pending', 'processing', 'on-hold' ),
				'meta_key'   => 'Table_cpt',
				'meta_value' => $title,
			)
		);
		$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );

		if ( ! empty( $ids ) ) {
			return $ids;
		}

		$row = function_exists( 'SIQOP_get_table_by_table_id_last' ) ? SIQOP_get_table_by_table_id_last( $table_id ) : null;
		if ( $row ) {
			$legacy = json_decode( (string) $row->orders, true );
			if ( is_array( $legacy ) ) {
				return array_values( array_unique( array_filter( array_map( 'absint', $legacy ) ) ) );
			}
		}

		return array();
	}

	/**
	 * @param int $table_id ID tavolo.
	 * @return float
	 */
	public static function table_total( $table_id ) {
		$total = 0.0;
		foreach ( self::table_orders( $table_id ) as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$total += (float) $order->get_total();
			}
		}

		if ( $total <= 0 && function_exists( 'SIQOP_get_table_by_table_id_last' ) ) {
			$row = SIQOP_get_table_by_table_id_last( $table_id );
			if ( $row ) {
				$total = (float) $row->totals;
			}
		}

		// Dopo la chiusura gli ordini sono completed: il totale resta nello storico.
		if ( $total <= 0 ) {
			$title  = get_the_title( $table_id );
			$closed = wc_get_orders(
				array(
					'limit'      => -1,
					'status'     => array( 'completed' ),
					'meta_key'   => 'Table_cpt',
					'meta_value' => $title,
				)
			);
			foreach ( $closed as $order ) {
				if ( $order->get_meta( '_siqo_paid_ledger' ) ) {
					$total += (float) $order->get_total();
				}
			}
		}

		return round( $total, 2 );
	}

	/**
	 * @param int $table_id ID tavolo.
	 * @return array
	 */
	public static function state( $table_id ) {
		$table_id  = absint( $table_id );
		$total     = self::table_total( $table_id );
		$payments  = self::payments( $table_id );
		$paid      = 0.0;
		$list      = array();

		foreach ( $payments as $payment ) {
			$paid += (float) $payment->amount;
			$user  = (int) $payment->created_by ? get_userdata( (int) $payment->created_by ) : null;
			$list[] = array(
				'id'      => (int) $payment->id,
				'amount'  => (float) $payment->amount,
				'method'  => (string) $payment->method,
				'label'   => self::method_label( (string) $payment->method ),
				'note'    => (string) $payment->note,
				'user'    => $user ? $user->display_name : '',
				'created' => $payment->created_at,
			);
		}

		$paid = round( $paid, 2 );

		return array(
			'table_id'  => $table_id,
			'total'     => $total,
			'paid'      => $paid,
			'remaining' => max( 0, round( $total - $paid, 2 ) ),
			'payments'  => $list,
			'closed'    => $total > 0 && $paid + 0.01 >= $total,
		);
	}

	/**
	 * Registra un pagamento parziale e chiude il tavolo quando è coperto.
	 *
	 * @param int    $table_id ID tavolo.
	 * @param mixed  $amount   Importo.
	 * @param string $method   Strumento.
	 * @param string $note     Nota.
	 * @return array|WP_Error
	 */
	public static function add_payment( $table_id, $amount, $method, $note = '' ) {
		$table_id = absint( $table_id );
		$amount   = round( (float) str_replace( ',', '.', (string) $amount ), 2 );
		$method   = sanitize_key( (string) $method );
		$note     = sanitize_text_field( (string) $note );

		if ( $table_id <= 0 || 'siqo_tables' !== get_post_type( $table_id ) ) {
			return new WP_Error( 'siqo_payment_table', __( 'Tavolo non valido.', 'studio-immens-quick-order' ) );
		}
		if ( $amount <= 0 ) {
			return new WP_Error( 'siqo_payment_amount', __( 'Inserisci un importo maggiore di zero.', 'studio-immens-quick-order' ) );
		}

		$types = function_exists( 'siqo_tender_types' ) ? siqo_tender_types() : array();
		if ( ! isset( $types[ $method ] ) ) {
			return new WP_Error( 'siqo_payment_method', __( 'Scegli uno strumento di pagamento valido.', 'studio-immens-quick-order' ) );
		}

		$state = self::state( $table_id );
		if ( $state['total'] <= 0 ) {
			return new WP_Error( 'siqo_payment_empty', __( 'Il tavolo non ha un conto da incassare.', 'studio-immens-quick-order' ) );
		}
		if ( $state['closed'] ) {
			return new WP_Error( 'siqo_payment_closed', __( 'Il conto è già completamente pagato.', 'studio-immens-quick-order' ) );
		}
		if ( $amount > $state['remaining'] + 0.01 ) {
			return new WP_Error(
				'siqo_payment_over',
				sprintf(
					/* translators: %s: remaining amount. */
					__( 'L’importo supera il saldo residuo di %s.', 'studio-immens-quick-order' ),
					function_exists( 'wc_price' ) ? wp_strip_all_tags( wc_price( $state['remaining'] ) ) : number_format( $state['remaining'], 2, ',', '.' )
				)
			);
		}

		global $wpdb;
		$session = SIQO_Table_Sessions::get_active_for_table( $table_id );

		$inserted = $wpdb->insert(
			self::table_name(),
			array(
				'table_id'   => $table_id,
				'session_id' => $session ? (int) $session->id : 0,
				'amount'     => $amount,
				'method'     => $method,
				'note'       => $note,
				'created_by' => get_current_user_id(),
				'created_at' => current_time( 'mysql', true ),
				'order_id'   => 0,
				'status'     => 'paid',
			),
			array( '%d', '%d', '%f', '%s', '%s', '%d', '%s', '%d', '%s' )
		);

		if ( ! $inserted ) {
			return new WP_Error( 'siqo_payment_db', __( 'Non è stato possibile registrare il pagamento.', 'studio-immens-quick-order' ) );
		}

		$state = self::state( $table_id );

		if ( $state['closed'] ) {
			self::close_table( $table_id );
			$state['closed'] = true;
		} else {
			if ( function_exists( 'SIQO_update_meta' ) ) {
				SIQO_update_meta( 'status_table_' . $table_id, 2, 'table_status' );
			}
		}

		return $state;
	}

	/**
	 * Chiude il tavolo: ordini pagati, sessione chiusa, stato libero.
	 *
	 * @param int $table_id ID tavolo.
	 * @return bool
	 */
	public static function close_table( $table_id ) {
		$table_id = absint( $table_id );
		$orders   = self::table_orders( $table_id );

		foreach ( $orders as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}

			if ( class_exists( 'SIQO_Fiscal_Router' ) && method_exists( 'SIQO_Fiscal_Router', 'set_emit_flag' ) ) {
				SIQO_Fiscal_Router::set_emit_flag( $order_id, false );
			}

			$order->update_meta_data( '_siqo_paid_ledger', 1 );
			if ( function_exists( 'siqo_payment_is_external' ) && siqo_payment_is_external() ) {
				$order->update_meta_data( '_siqo_paid_external', 1 );
			}
			$order->add_order_note( __( 'Conto chiuso con pagamenti parziali.', 'studio-immens-quick-order' ) );
			$order->save_meta_data();

			if ( 'completed' !== (string) $order->get_status() ) {
				$order->update_status( 'completed', __( 'Conto chiuso con pagamenti parziali.', 'studio-immens-quick-order' ) );
			}
		}

		if ( function_exists( 'SIQO_update_meta' ) ) {
			SIQO_update_meta( 'status_table_' . $table_id, 0, 'table_status' );
		}
		if ( class_exists( 'SIQO_Table_Sessions' ) ) {
			SIQO_Table_Sessions::close( $table_id, 'closed' );
		}
		if ( function_exists( 'SIQOP_update_table_from_table_id' ) ) {
			SIQOP_update_table_from_table_id(
				$table_id,
				array(
					'end_time'          => wp_date( 'Y-m-d H:i:s' ),
					'siqo_table_status' => 10,
				)
			);
		}

		do_action( 'siqo_table_paid_ledger', $table_id, $orders );

		return true;
	}

	/**
	 * Sposta i pagamenti da un tavolo a un altro.
	 *
	 * @param int $source_id Tavolo di partenza.
	 * @param int $target_id Tavolo di destinazione.
	 * @return void
	 */
	public static function move_payments( $source_id, $target_id ) {
		global $wpdb;
		$wpdb->update(
			self::table_name(),
			array( 'table_id' => absint( $target_id ) ),
			array( 'table_id' => absint( $source_id ) ),
			array( '%d' ),
			array( '%d' )
		);
	}

	/**
	 * @param string $method Codice strumento.
	 * @return string
	 */
	public static function method_label( $method ) {
		$types = function_exists( 'siqo_tender_types' ) ? siqo_tender_types() : array();

		return isset( $types[ $method ] ) ? $types[ $method ] : $method;
	}
}

SIQO_Table_Billing::init();
