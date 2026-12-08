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

	const DB_VERSION = '1.1.0';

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
			check_id bigint(20) unsigned NOT NULL DEFAULT 0,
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
				'meta_query' => array(
					'relation' => 'AND',
					array(
						'key'   => 'Table_cpt',
						'value' => $title,
					),
					array(
						'key'     => '_siqo_released_from_table',
						'compare' => 'NOT EXISTS',
					),
				),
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
				$legacy = array_values( array_unique( array_filter( array_map( 'absint', $legacy ) ) ) );
				$out    = array();
				foreach ( $legacy as $order_id ) {
					$order = wc_get_order( $order_id );
					if ( ! $order || $order->get_meta( '_siqo_released_from_table' ) ) {
						continue;
					}
					$out[] = $order_id;
				}
				return $out;
			}
		}

		return array();
	}

	/**
	 * L'ordine è stato staccato dal tavolo con "Libera"?
	 *
	 * @param int $order_id ID ordine.
	 * @return bool
	 */
	public static function order_is_released( $order_id ) {
		$order = wc_get_order( absint( $order_id ) );
		return $order ? (bool) $order->get_meta( '_siqo_released_from_table' ) : false;
	}

	/**
	 * Archivia gli ordini aperti di un tavolo senza cancellarli.
	 *
	 * "Libera tavolo" non deve cancellare vendite o storico: toglie gli
	 * ordini dal conto attivo, li marca come archiviati e scrive una nota.
	 *
	 * @param int $table_id ID tavolo.
	 * @return int[] ID ordini archiviati.
	 */
	public static function release_table_orders( $table_id ) {
		$table_id = absint( $table_id );
		if ( $table_id <= 0 ) {
			return array();
		}

		$orders     = self::table_orders( $table_id );
		$released   = array();
		$table_name = get_the_title( $table_id );

		foreach ( $orders as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order || $order->get_meta( '_siqo_released_from_table' ) ) {
				continue;
			}

			$order->update_meta_data( '_siqo_released_from_table', $table_id );
			$order->update_meta_data( '_siqo_released_at', current_time( 'mysql' ) );
			$order->update_meta_data( '_siqo_released_by', get_current_user_id() );
			$order->add_order_note(
				sprintf(
					/* translators: %s: table name. */
					__( 'Tavolo %s liberato manualmente: ordine archiviato, non è più attivo sul conto.', 'studio-immens-quick-order' ),
					$table_name
				)
			);
			$order->save();
			$released[] = (int) $order_id;
		}

		if ( ! empty( $released ) && class_exists( 'SIQO_Audit' ) ) {
			SIQO_Audit::log(
				'table_orders_archived',
				'table',
				$table_id,
				array(
					'orders' => $released,
					'count'  => count( $released ),
				)
			);
		}

		return $released;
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
	 * Ordini da usare per i conti: attivi, o chiusi dal ledger per lo storico.
	 *
	 * @param int $table_id ID tavolo.
	 * @return int[]
	 */
	public static function checks_orders( $table_id ) {
		$orders = self::table_orders( $table_id );
		if ( ! empty( $orders ) ) {
			return $orders;
		}

		$title  = get_the_title( $table_id );
		$closed = wc_get_orders(
			array(
				'limit'      => -1,
				'return'     => 'ids',
				'status'     => array( 'completed' ),
				'meta_key'   => 'Table_cpt',
				'meta_value' => $title,
			)
		);

		$ids = array();
		foreach ( $closed as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order && $order->get_meta( '_siqo_paid_ledger' ) ) {
				$ids[] = (int) $order_id;
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Coperto applicato al tavolo (numero persone, prezzo, totale).
	 *
	 * @param int $table_id ID tavolo.
	 * @return array
	 */
	public static function cover_info( $table_id ) {
		$info = array( 'covers' => 0, 'price' => 0.0, 'total' => 0.0, 'fee_id' => 0 );
		foreach ( self::table_orders( $table_id ) as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}
			foreach ( $order->get_fees() as $fee ) {
				if ( ! $fee->get_meta( '_siqo_cover_charge' ) ) {
					continue;
				}
				$info['covers'] += (int) $fee->get_meta( '_siqo_cover_covers' );
				$info['price']   = (float) $fee->get_meta( '_siqo_cover_price' );
				$info['total']  += (float) $fee->get_total();
				$info['fee_id']  = (int) $fee->get_id();
			}
		}
		$info['total'] = round( $info['total'], 2 );
		if ( $info['covers'] <= 0 ) {
			$info['price'] = (float) get_post_meta( $table_id, '_siqo_cover_price', true );
		}
		return $info;
	}

	/**
	 * Applica o rimuove il coperto. Covers = 0 rimuove.
	 *
	 * @param int   $table_id ID tavolo.
	 * @param int   $covers   Numero persone.
	 * @param float $price    Prezzo a persona.
	 * @return array|WP_Error
	 */
	public static function set_cover( $table_id, $covers, $price ) {
		$table_id = absint( $table_id );
		$covers   = max( 0, absint( $covers ) );
		$price    = round( (float) str_replace( ',', '.', (string) $price ), 2 );

		if ( $table_id <= 0 || 'siqo_tables' !== get_post_type( $table_id ) ) {
			return new WP_Error( 'siqo_cover_table', __( 'Tavolo non valido.', 'studio-immens-quick-order' ) );
		}
		if ( $price < 0 ) {
			return new WP_Error( 'siqo_cover_price', __( 'Il prezzo del coperto non può essere negativo.', 'studio-immens-quick-order' ) );
		}
		$state = self::state( $table_id );
		if ( $state['closed'] ) {
			return new WP_Error( 'siqo_cover_closed', __( 'Il conto è già completamente pagato.', 'studio-immens-quick-order' ) );
		}
		$orders = self::table_orders( $table_id );
		if ( empty( $orders ) ) {
			return new WP_Error( 'siqo_cover_order', __( 'Nessun ordine attivo per questo tavolo.', 'studio-immens-quick-order' ) );
		}

		$current = self::cover_info( $table_id );
		$new_total = round( $covers * $price, 2 );
		$max_total = round( (float) $state['total'] - (float) $current['total'] + $new_total, 2 );
		if ( $max_total + 0.001 < (float) $state['paid'] ) {
			return new WP_Error( 'siqo_cover_paid', __( 'Il coperto non può scendere sotto l’importo già incassato.', 'studio-immens-quick-order' ) );
		}

		$primary = wc_get_order( $orders[0] );
		if ( ! $primary ) {
			return new WP_Error( 'siqo_cover_order', __( 'Ordine del tavolo non trovato.', 'studio-immens-quick-order' ) );
		}

		foreach ( $primary->get_fees() as $fee ) {
			if ( $fee->get_meta( '_siqo_cover_charge' ) ) {
				$primary->remove_item( $fee->get_id() );
			}
		}

		if ( $covers > 0 && $new_total > 0 ) {
			$fee = new WC_Order_Item_Fee();
			$fee->set_name( sprintf( /* translators: %d: number of covers. */ __( 'Coperto (%d persone)', 'studio-immens-quick-order' ), $covers ) );
			$fee->set_amount( $new_total );
			$fee->set_total( $new_total );
			$fee->set_tax_status( 'none' );
			$fee->add_meta_data( '_siqo_cover_charge', 1, true );
			$fee->add_meta_data( '_siqo_cover_covers', $covers, true );
			$fee->add_meta_data( '_siqo_cover_price', $price, true );
			$primary->add_item( $fee );
		}

		$primary->calculate_totals();
		$primary->save();

		update_post_meta( $table_id, '_siqo_cover_covers', $covers );
		if ( $covers > 0 ) {
			update_post_meta( $table_id, '_siqo_cover_price', $price );
		}

		return self::cover_info( $table_id );
	}

	/**
	 * Conti virtuali del tavolo, derivati dalle righe assegnate.
	 *
	 * Ogni riga ha `_siqo_check`; le righe senza conto finiscono nel conto 1.
	 *
	 * @param int $table_id ID tavolo.
	 * @return array
	 */
	public static function checks( $table_id ) {
		$table_id = absint( $table_id );
		$labels   = get_post_meta( $table_id, '_siqo_checks', true );
		$labels   = is_array( $labels ) ? $labels : array();
		$customers = get_post_meta( $table_id, '_siqo_check_customers', true );
		$customers = is_array( $customers ) ? $customers : array();
		$allocations = get_post_meta( $table_id, '_siqo_check_allocations', true );
		$allocations = is_array( $allocations ) ? $allocations : array();
		$checks   = array();
		$sum      = 0.0;

		foreach ( $labels as $label_check_id => $label_check_name ) {
			$label_check_id = absint( $label_check_id );
			if ( $label_check_id <= 0 ) {
				continue;
			}
			$checks[ $label_check_id ] = array(
				'id'        => $label_check_id,
				'label'     => (string) $label_check_name,
				'total'     => 0.0,
				'paid'      => 0.0,
				'remaining' => 0.0,
				'items'     => array(),
			);
		}

		foreach ( self::checks_orders( $table_id ) as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}

			foreach ( $order->get_items() as $item_id => $item ) {
				$check_id = (int) $item->get_meta( '_siqo_check' );
				if ( $check_id <= 0 ) {
					$check_id = 1;
				}
				$total = (float) $item->get_total();
				$sum  += $total;

				if ( ! isset( $checks[ $check_id ] ) ) {
					$checks[ $check_id ] = array(
						'id'        => $check_id,
						'label'     => isset( $labels[ $check_id ] ) ? (string) $labels[ $check_id ] : sprintf( /* translators: %d: check number. */ __( 'Conto %d', 'studio-immens-quick-order' ), $check_id ),
						'total'     => 0.0,
						'paid'      => 0.0,
						'remaining' => 0.0,
						'items'     => array(),
					);
				}

				$checks[ $check_id ]['total'] += $total;
				$checks[ $check_id ]['items'][] = array(
					'item_id'  => (int) $item_id,
					'order_id' => (int) $order_id,
					'name'     => $item->get_name(),
					'qty'      => (float) $item->get_quantity(),
					'total'    => $total,
					'check_id' => $check_id,
					'kind'     => 'product',
				);
			}

			foreach ( $order->get_fees() as $fee_id => $fee ) {
				$check_id = (int) $fee->get_meta( '_siqo_check' );
				if ( $check_id <= 0 ) {
					$check_id = 1;
				}
				$total    = (float) $fee->get_total();
				$sum     += $total;

				if ( ! isset( $checks[ $check_id ] ) ) {
					$checks[ $check_id ] = array(
						'id'        => $check_id,
						'label'     => isset( $labels[ $check_id ] ) ? (string) $labels[ $check_id ] : __( 'Conto 1', 'studio-immens-quick-order' ),
						'total'     => 0.0,
						'paid'      => 0.0,
						'remaining' => 0.0,
						'items'     => array(),
					);
				}

				$checks[ $check_id ]['total'] += $total;
				$checks[ $check_id ]['items'][] = array(
					'item_id'  => (int) $fee_id,
					'order_id' => (int) $order_id,
					'name'     => $fee->get_name(),
					'qty'      => 1,
					'total'    => $total,
					'check_id' => $check_id,
					'kind'     => 'fee',
				);
			}
		}

		$table_total = self::table_total( $table_id );
		if ( $sum < $table_total - 0.01 ) {
			$diff     = round( $table_total - $sum, 2 );
			$check_id = 1;
			if ( ! isset( $checks[ $check_id ] ) ) {
				$checks[ $check_id ] = array(
					'id'        => $check_id,
					'label'     => isset( $labels[ $check_id ] ) ? (string) $labels[ $check_id ] : __( 'Conto 1', 'studio-immens-quick-order' ),
					'total'     => 0.0,
					'paid'      => 0.0,
					'remaining' => 0.0,
					'items'     => array(),
				);
			}
			$checks[ $check_id ]['total'] += $diff;
			$checks[ $check_id ]['items'][] = array(
				'item_id'  => 0,
				'order_id' => 0,
				'name'     => __( 'Altro (sconti/spese)', 'studio-immens-quick-order' ),
				'qty'      => 1,
				'total'    => $diff,
				'check_id' => $check_id,
				'kind'     => 'adjustment',
			);
		}

		/*
		 * Quote/importi assegnati ai conti: sono trasferimenti dal conto
		 * sorgente (di solito il conto tavolo) e non cambiano il totale.
		 */
		foreach ( $allocations as $alloc_check_id => $alloc_amount ) {
			$alloc_check_id = absint( $alloc_check_id );
			$alloc_amount   = round( (float) $alloc_amount, 2 );
			if ( $alloc_check_id <= 0 || 0.0 === $alloc_amount ) {
				continue;
			}
			if ( ! isset( $checks[ $alloc_check_id ] ) ) {
				$checks[ $alloc_check_id ] = array(
					'id'        => $alloc_check_id,
					'label'     => isset( $labels[ $alloc_check_id ] ) ? (string) $labels[ $alloc_check_id ] : sprintf( __( 'Conto %d', 'studio-immens-quick-order' ), $alloc_check_id ),
					'total'     => 0.0,
					'paid'      => 0.0,
					'remaining' => 0.0,
					'items'     => array(),
				);
			}
			$checks[ $alloc_check_id ]['total'] += $alloc_amount;
			$checks[ $alloc_check_id ]['items'][] = array(
				'item_id'  => 0,
				'order_id' => 0,
				'name'     => __( 'Quota conto', 'studio-immens-quick-order' ),
				'qty'      => 1,
				'total'    => $alloc_amount,
				'check_id' => $alloc_check_id,
				'kind'     => 'allocation',
			);
		}

		foreach ( self::payments( $table_id ) as $payment ) {
			$check_id = (int) $payment->check_id;
			if ( $check_id <= 0 ) {
				$check_id = 1;
			}
			if ( isset( $checks[ $check_id ] ) ) {
				$checks[ $check_id ]['paid'] += (float) $payment->amount;
			}
		}

		if ( empty( $checks ) && $table_total > 0 ) {
			$checks[1] = array(
				'id'        => 1,
				'label'     => isset( $labels[1] ) ? (string) $labels[1] : __( 'Conto 1', 'studio-immens-quick-order' ),
				'total'     => $table_total,
				'paid'      => 0.0,
				'remaining' => 0.0,
				'items'     => array(),
			);
		}

		foreach ( $checks as &$check ) {
			$check['total']     = round( (float) $check['total'], 2 );
			$check['paid']      = round( (float) $check['paid'], 2 );
			$check['remaining'] = max( 0, round( $check['total'] - $check['paid'], 2 ) );
			$check['customer']  = isset( $customers[ (int) $check['id'] ] ) && is_array( $customers[ (int) $check['id'] ] ) ? $customers[ (int) $check['id'] ] : array();
		}
		unset( $check );

		ksort( $checks );

		return array_values( $checks );
	}

	/**
	 * Clienti associati ai conti virtuali.
	 *
	 * @param int $table_id ID tavolo.
	 * @return array
	 */
	public static function check_customers( $table_id ) {
		$customers = get_post_meta( absint( $table_id ), '_siqo_check_customers', true );
		return is_array( $customers ) ? $customers : array();
	}

	/**
	 * Quote/importi assegnati ai conti.
	 *
	 * @param int $table_id ID tavolo.
	 * @return array
	 */
	public static function check_allocations( $table_id ) {
		$allocations = get_post_meta( absint( $table_id ), '_siqo_check_allocations', true );
		return is_array( $allocations ) ? $allocations : array();
	}

	/**
	 * Normalizza i dati cliente di un conto.
	 *
	 * @param array $customer Dati.
	 * @return array
	 */
	private static function normalize_customer( $customer ) {
		$customer = is_array( $customer ) ? $customer : array();
		$user_id  = isset( $customer['user_id'] ) ? absint( $customer['user_id'] ) : 0;
		$name     = isset( $customer['name'] ) ? sanitize_text_field( $customer['name'] ) : '';
		$email    = isset( $customer['email'] ) ? sanitize_email( $customer['email'] ) : '';
		$phone    = isset( $customer['phone'] ) ? sanitize_text_field( $customer['phone'] ) : '';

		if ( $user_id ) {
			$user = get_userdata( $user_id );
			if ( $user ) {
				$name  = $user->display_name;
				$email = $email ? $email : $user->user_email;
				$phone = $phone ? $phone : (string) get_user_meta( $user_id, 'billing_phone', true );
			}
		}

		return array(
			'user_id' => $user_id,
			'name'    => $name,
			'email'   => $email,
			'phone'   => $phone,
			'guest'   => ! $user_id,
		);
	}

	/**
	 * Crea un conto virtuale vuoto.
	 *
	 * @param int    $table_id ID tavolo.
	 * @param string $label    Nome conto.
	 * @param array  $customer Cliente.
	 * @return array|WP_Error
	 */
	public static function create_check( $table_id, $label = '', $customer = array() ) {
		$table_id = absint( $table_id );
		if ( $table_id <= 0 || 'siqo_tables' !== get_post_type( $table_id ) ) {
			return new WP_Error( 'siqo_check_table', __( 'Tavolo non valido.', 'studio-immens-quick-order' ) );
		}
		$state = self::state( $table_id );
		if ( $state['closed'] ) {
			return new WP_Error( 'siqo_check_closed', __( 'Il conto è già completamente pagato.', 'studio-immens-quick-order' ) );
		}

		$labels  = get_post_meta( $table_id, '_siqo_checks', true );
		$labels  = is_array( $labels ) ? $labels : array();
		$checks  = $state['checks'];
		$max     = 1;
		foreach ( $checks as $check ) {
			$max = max( $max, (int) $check['id'] );
		}
		$check_id = $max + 1;
		$label    = trim( sanitize_text_field( (string) $label ) );
		if ( '' === $label ) {
			$label = sprintf( __( 'Cliente %d', 'studio-immens-quick-order' ), $check_id );
		}
		$labels[ $check_id ] = $label;
		update_post_meta( $table_id, '_siqo_checks', $labels );

		$customers = self::check_customers( $table_id );
		$customer  = self::normalize_customer( $customer );
		if ( empty( $customer['name'] ) ) {
			$customer['name'] = $label;
		}
		$customers[ $check_id ] = $customer;
		update_post_meta( $table_id, '_siqo_check_customers', $customers );

		return self::state( $table_id );
	}

	/**
	 * Aggiorna il cliente di un conto.
	 *
	 * @param int   $table_id ID tavolo.
	 * @param int   $check_id Conto.
	 * @param array $customer Cliente.
	 * @return array|WP_Error
	 */
	public static function set_check_customer( $table_id, $check_id, $customer ) {
		$table_id = absint( $table_id );
		$check_id = absint( $check_id );
		if ( $table_id <= 0 || $check_id <= 0 ) {
			return new WP_Error( 'siqo_check_invalid', __( 'Conto non valido.', 'studio-immens-quick-order' ) );
		}
		$state = self::state( $table_id );
		if ( $state['closed'] ) {
			return new WP_Error( 'siqo_check_closed', __( 'Il conto è già completamente pagato.', 'studio-immens-quick-order' ) );
		}

		$customers = self::check_customers( $table_id );
		$customers[ $check_id ] = self::normalize_customer( $customer );
		update_post_meta( $table_id, '_siqo_check_customers', $customers );

		return self::state( $table_id );
	}

	/**
	 * Sposta un importo da un conto sorgente verso altri conti.
	 *
	 * @param int   $table_id    ID tavolo.
	 * @param int   $from_check  Conto sorgente.
	 * @param array $targets     Conti destinazione.
	 * @param array $amounts     Importi, stesso ordine di targets.
	 * @return array|WP_Error
	 */
	public static function allocate( $table_id, $from_check, $targets, $amounts ) {
		$table_id   = absint( $table_id );
		$from_check = absint( $from_check );
		$targets    = array_values( array_filter( array_map( 'absint', (array) $targets ) ) );
		$amounts    = array_values( array_map( 'floatval', (array) $amounts ) );

		if ( $table_id <= 0 || $from_check <= 0 || empty( $targets ) || count( $targets ) !== count( $amounts ) ) {
			return new WP_Error( 'siqo_allocate_invalid', __( 'Dati di divisione non validi.', 'studio-immens-quick-order' ) );
		}
		if ( in_array( $from_check, $targets, true ) ) {
			return new WP_Error( 'siqo_allocate_source', __( 'Il conto sorgente non può essere anche destinazione.', 'studio-immens-quick-order' ) );
		}

		$state  = self::state( $table_id );
		$source = null;
		foreach ( $state['checks'] as $check ) {
			if ( (int) $check['id'] === $from_check ) {
				$source = $check;
				break;
			}
		}
		if ( ! $source ) {
			return new WP_Error( 'siqo_allocate_source_missing', __( 'Conto sorgente non trovato.', 'studio-immens-quick-order' ) );
		}

		$total = 0.0;
		foreach ( $amounts as $amount ) {
			if ( $amount < 0 ) {
				return new WP_Error( 'siqo_allocate_negative', __( 'Gli importi non possono essere negativi.', 'studio-immens-quick-order' ) );
			}
			$total += $amount;
		}
		if ( $total <= 0 ) {
			return new WP_Error( 'siqo_allocate_empty', __( 'Inserisci almeno un importo.', 'studio-immens-quick-order' ) );
		}
		if ( $total > (float) $source['total'] + 0.01 ) {
			return new WP_Error( 'siqo_allocate_over', __( 'L’importo supera il totale del conto sorgente.', 'studio-immens-quick-order' ) );
		}
		if ( (float) $source['total'] - $total + 0.001 < (float) $source['paid'] ) {
			return new WP_Error( 'siqo_allocate_paid', __( 'La divisione lascerebbe il conto sotto l’importo già incassato.', 'studio-immens-quick-order' ) );
		}

		$by_id = array();
		foreach ( $state['checks'] as $state_check ) {
			$by_id[ (int) $state_check['id'] ] = $state_check;
		}
		foreach ( $targets as $target ) {
			if ( ! isset( $by_id[ $target ] ) ) {
				return new WP_Error( 'siqo_allocate_target', __( 'Uno dei conti di destinazione non esiste.', 'studio-immens-quick-order' ) );
			}
			$target_check = $by_id[ $target ];
			if ( (float) $target_check['total'] > 0 && (float) $target_check['paid'] + 0.001 >= (float) $target_check['total'] ) {
				return new WP_Error( 'siqo_allocate_target_paid', __( 'Non puoi aggiungere importi a un conto già pagato.', 'studio-immens-quick-order' ) );
			}
		}

		$allocations = self::check_allocations( $table_id );
		$allocations[ $from_check ] = round( ( isset( $allocations[ $from_check ] ) ? (float) $allocations[ $from_check ] : 0 ) - $total, 2 );
		foreach ( $targets as $index => $target ) {
			$allocations[ $target ] = round( ( isset( $allocations[ $target ] ) ? (float) $allocations[ $target ] : 0 ) + (float) $amounts[ $index ], 2 );
		}
		update_post_meta( $table_id, '_siqo_check_allocations', $allocations );

		return self::state( $table_id );
	}

	/**
	 * Assegna righe a un conto virtuale.
	 *
	 * @param int          $table_id ID tavolo.
	 * @param array|string $item_ids ID righe d'ordine.
	 * @param string       $label    Etichetta conto.
	 * @param int          $check_id Conto esistente, 0 per crearne uno nuovo.
	 * @return array|WP_Error
	 */
	public static function assign_items( $table_id, $item_ids, $label = '', $check_id = 0, $customer = array() ) {
		$table_id = absint( $table_id );
		$item_ids = array_values( array_filter( array_map( 'absint', (array) $item_ids ) ) );
		$check_id = absint( $check_id );

		if ( $table_id <= 0 || 'siqo_tables' !== get_post_type( $table_id ) ) {
			return new WP_Error( 'siqo_split_table', __( 'Tavolo non valido.', 'studio-immens-quick-order' ) );
		}
		if ( empty( $item_ids ) ) {
			return new WP_Error( 'siqo_split_empty', __( 'Seleziona almeno una riga da spostare.', 'studio-immens-quick-order' ) );
		}

		$state = self::state( $table_id );
		$max   = 1;
		foreach ( $state['checks'] as $check ) {
			$max = max( $max, (int) $check['id'] );
		}
		if ( $check_id <= 0 ) {
			$check_id = $max + 1;
		}

		$found = array();
		foreach ( self::table_orders( $table_id ) as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}
			foreach ( $order->get_items() as $item_id => $item ) {
				if ( in_array( (int) $item_id, $item_ids, true ) ) {
					$found[] = $item;
				}
			}
			foreach ( $order->get_fees() as $fee_id => $fee ) {
				if ( in_array( (int) $fee_id, $item_ids, true ) ) {
					$found[] = $fee;
				}
			}
		}

		if ( empty( $found ) ) {
			return new WP_Error( 'siqo_split_missing', __( 'Le righe selezionate non appartengono a questo tavolo.', 'studio-immens-quick-order' ) );
		}

		$checks_by_id = array();
		foreach ( $state['checks'] as $state_check ) {
			$checks_by_id[ (int) $state_check['id'] ] = $state_check;
		}

		if ( $check_id > 0 && isset( $checks_by_id[ $check_id ] ) ) {
			$target_check = $checks_by_id[ $check_id ];
			if ( (float) $target_check['total'] > 0 && (float) $target_check['paid'] + 0.001 >= (float) $target_check['total'] ) {
				return new WP_Error( 'siqo_split_target_paid', __( 'Non puoi spostare righe su un conto già pagato.', 'studio-immens-quick-order' ) );
			}
		}

		$moved = array();
		foreach ( $found as $item ) {
			$source_check = (int) $item->get_meta( '_siqo_check' );
			if ( $source_check <= 0 ) {
				$source_check = 1;
			}
			if ( ! isset( $moved[ $source_check ] ) ) {
				$moved[ $source_check ] = 0.0;
			}
			$moved[ $source_check ] += (float) $item->get_total();
		}
		foreach ( $moved as $source_check => $amount ) {
			if ( ! isset( $checks_by_id[ $source_check ] ) ) {
				continue;
			}
			$check = $checks_by_id[ $source_check ];
			if ( (float) $check['total'] - $amount + 0.001 < (float) $check['paid'] ) {
				return new WP_Error( 'siqo_split_paid', __( 'La modifica lascerebbe un conto sotto l’importo già incassato.', 'studio-immens-quick-order' ) );
			}
		}

		foreach ( $found as $item ) {
			$item->update_meta_data( '_siqo_check', $check_id );
			$item->save();
		}

		$labels = get_post_meta( $table_id, '_siqo_checks', true );
		$labels = is_array( $labels ) ? $labels : array();
		if ( '' !== trim( (string) $label ) ) {
			$labels[ $check_id ] = sanitize_text_field( $label );
		} elseif ( ! isset( $labels[ $check_id ] ) ) {
			$labels[ $check_id ] = sprintf( /* translators: %d: check number. */ __( 'Conto %d', 'studio-immens-quick-order' ), $check_id );
		}
		update_post_meta( $table_id, '_siqo_checks', $labels );

		if ( ! empty( $customer ) ) {
			$customers = self::check_customers( $table_id );
			$customers[ $check_id ] = self::normalize_customer( $customer );
			update_post_meta( $table_id, '_siqo_check_customers', $customers );
		}

		return self::state( $table_id );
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
				'id'       => (int) $payment->id,
				'amount'   => (float) $payment->amount,
				'method'   => (string) $payment->method,
				'label'    => self::method_label( (string) $payment->method ),
				'note'     => (string) $payment->note,
				'user'     => $user ? $user->display_name : '',
				'created'  => $payment->created_at,
				'check_id' => (int) $payment->check_id,
			);
		}

		$paid   = round( $paid, 2 );
		$checks = self::checks( $table_id );

		return array(
			'table_id'  => $table_id,
			'total'     => $total,
			'paid'      => $paid,
			'remaining' => max( 0, round( $total - $paid, 2 ) ),
			'payments'  => $list,
			'checks'    => $checks,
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
	public static function add_payment( $table_id, $amount, $method, $note = '', $check_id = 0 ) {
		$table_id = absint( $table_id );
		$amount   = round( (float) str_replace( ',', '.', (string) $amount ), 2 );
		$method   = sanitize_key( (string) $method );
		$note     = sanitize_text_field( (string) $note );
		$check_id = absint( $check_id );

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

		if ( $check_id > 0 ) {
			$check = null;
			foreach ( $state['checks'] as $state_check ) {
				if ( (int) $state_check['id'] === $check_id ) {
					$check = $state_check;
					break;
				}
			}
			if ( ! $check ) {
				return new WP_Error( 'siqo_payment_check', __( 'Il conto selezionato non esiste più: ricarica il pannello.', 'studio-immens-quick-order' ) );
			}
			if ( $check['remaining'] <= 0 ) {
				return new WP_Error( 'siqo_payment_check_paid', __( 'Questo conto è già completamente pagato.', 'studio-immens-quick-order' ) );
			}
			if ( $amount > $check['remaining'] + 0.01 ) {
				return new WP_Error(
					'siqo_payment_check_over',
					sprintf(
						/* translators: 1: check label, 2: remaining amount. */
						__( 'L’importo supera il residuo di %1$s (%2$s).', 'studio-immens-quick-order' ),
						$check['label'],
						function_exists( 'wc_price' ) ? wp_strip_all_tags( wc_price( $check['remaining'] ) ) : number_format( $check['remaining'], 2, ',', '.' )
					)
				);
			}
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
				'check_id'   => $check_id,
				'status'     => 'paid',
			),
			array( '%d', '%d', '%f', '%s', '%s', '%d', '%s', '%d', '%d', '%s' )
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
	 * Crea gli ordini WooCommerce per singolo conto.
	 *
	 * @param int   $table_id ID tavolo.
	 * @param array $state    Stato del conto.
	 * @return int[]
	 */
	private static function create_child_orders( $table_id, $state ) {
		$child_ids = array();

		foreach ( $state['checks'] as $check ) {
			$total = (float) $check['total'];
			if ( $total <= 0 ) {
				continue;
			}

			$customer = isset( $check['customer'] ) && is_array( $check['customer'] ) ? $check['customer'] : array();
			$name     = isset( $customer['name'] ) ? (string) $customer['name'] : (string) $check['label'];
			$email    = isset( $customer['email'] ) ? (string) $customer['email'] : '';
			$phone    = isset( $customer['phone'] ) ? (string) $customer['phone'] : '';
			$user_id  = isset( $customer['user_id'] ) ? absint( $customer['user_id'] ) : 0;

			$child = wc_create_order();
			if ( $user_id ) {
				$child->set_customer_id( $user_id );
			}
			$child->set_address(
				array(
					'first_name' => $name,
					'last_name'  => '',
					'email'      => $email,
					'phone'      => $phone,
				),
				'billing'
			);

			foreach ( (array) $check['items'] as $line ) {
				$kind = isset( $line['kind'] ) ? $line['kind'] : 'product';
				$line_total = isset( $line['total'] ) ? (float) $line['total'] : 0.0;

				if ( 'product' === $kind ) {
					$source_order = ! empty( $line['order_id'] ) ? wc_get_order( (int) $line['order_id'] ) : null;
					$source_item  = $source_order ? $source_order->get_item( (int) $line['item_id'] ) : null;
					$product      = $source_item ? $source_item->get_product() : null;
					if ( $product ) {
						$child->add_product(
							$product,
							max( 1, (float) $line['qty'] ),
							array( 'total' => $line_total )
						);
					}
					continue;
				}

				if ( 'fee' === $kind || 'allocation' === $kind || 'adjustment' === $kind ) {
					$fee = new WC_Order_Item_Fee();
					$fee->set_name( 'allocation' === $kind ? __( 'Quota conto', 'studio-immens-quick-order' ) : (string) $line['name'] );
					$fee->set_total( $line_total );
					$child->add_item( $fee );
				}
			}

			if ( 0 === count( $child->get_items() ) ) {
				$fee = new WC_Order_Item_Fee();
				$fee->set_name( __( 'Quota conto', 'studio-immens-quick-order' ) );
				$fee->set_total( $total );
				$child->add_item( $fee );
			}

			$child->set_payment_method( 'cod' );
			$child->set_payment_method_title( __( 'Conto chiuso', 'studio-immens-quick-order' ) );
			$child->update_meta_data( '_siqo_check_id', (int) $check['id'] );
			$child->update_meta_data( '_siqo_table_id', $table_id );
			$child->update_meta_data( '_siqo_check_customer', $customer );
			$child->update_meta_data( '_siqo_paid_ledger', 1 );
			if ( function_exists( 'siqo_payment_is_external' ) && siqo_payment_is_external() ) {
				$child->update_meta_data( '_siqo_paid_external', 1 );
			}
			$child->calculate_totals();

			$diff = round( $total - (float) $child->get_total(), 2 );
			if ( abs( $diff ) > 0.01 ) {
				$fee = new WC_Order_Item_Fee();
				$fee->set_name( __( 'Arrotondamento conto', 'studio-immens-quick-order' ) );
				$fee->set_total( $diff );
				$child->add_item( $fee );
				$child->calculate_totals();
			}

			$child->save();
			$child_id = $child->get_id();
			if ( class_exists( 'SIQO_Fiscal_Router' ) && method_exists( 'SIQO_Fiscal_Router', 'set_emit_flag' ) ) {
				SIQO_Fiscal_Router::set_emit_flag( $child_id, false );
			}
			$child->add_order_note(
				sprintf(
					/* translators: 1: check label, 2: table name. */
					__( 'Conto “%1$s” del tavolo %2$s.', 'studio-immens-quick-order' ),
					$check['label'],
					get_the_title( $table_id )
				)
			);
			$child->update_status( 'completed', __( 'Conto chiuso con pagamenti parziali.', 'studio-immens-quick-order' ) );
			$child_ids[] = $child_id;
		}

		return $child_ids;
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

		$state       = self::state( $table_id );
		$allocations = self::check_allocations( $table_id );
		$is_split    = count( $state['checks'] ) > 1 || ! empty( $allocations );
		$child_ids   = get_post_meta( $table_id, '_siqo_child_orders', true );
		$child_ids   = is_array( $child_ids ) ? array_map( 'absint', $child_ids ) : array();
		if ( $is_split && empty( $child_ids ) ) {
			$child_ids = self::create_child_orders( $table_id, $state );
			if ( ! empty( $child_ids ) ) {
				update_post_meta( $table_id, '_siqo_child_orders', $child_ids );
			}
		}

		foreach ( $orders as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}

			if ( class_exists( 'SIQO_Fiscal_Router' ) && method_exists( 'SIQO_Fiscal_Router', 'set_emit_flag' ) ) {
				SIQO_Fiscal_Router::set_emit_flag( $order_id, false );
			}

			$order->update_meta_data( '_siqo_paid_ledger', 1 );
			if ( $is_split ) {
				$order->update_meta_data( '_siqo_paid_by_order', 1 );
			}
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

		delete_post_meta( $table_id, '_siqo_cover_covers' );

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
