<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Operazioni di sala sui tavoli.
 *
 * Sposta una sessione intera da un tavolo a un altro. Funziona sia con la
 * tabella storica `wp_siqo_tables` sia con le sole sessioni/ordini (install
 * nuove o database in cui la tabella storica non esiste).
 */
class SIQO_Table_Ops {

	/**
	 * Sposta la sessione aperta di un tavolo su un tavolo libero.
	 *
	 * @param int $source_id Tavolo di partenza.
	 * @param int $target_id Tavolo di destinazione.
	 * @return true|WP_Error
	 */
	public static function move( $source_id, $target_id ) {
		$source_id = absint( $source_id );
		$target_id = absint( $target_id );

		if ( ! self::is_table( $source_id ) || ! self::is_table( $target_id ) ) {
			return new WP_Error( 'siqo_table_invalid', __( 'Tavolo non valido.', 'studio-immens-quick-order' ) );
		}
		if ( $source_id === $target_id ) {
			return new WP_Error( 'siqo_table_same', __( 'Scegli un tavolo diverso da quello di partenza.', 'studio-immens-quick-order' ) );
		}

		$source_row = self::legacy_row( $source_id );
		$orders     = self::orders_for_table( $source_id, $source_row );

		if ( empty( $orders ) && ! self::has_session( $source_id ) ) {
			return new WP_Error( 'siqo_table_free', __( 'Il tavolo di partenza non è occupato.', 'studio-immens-quick-order' ) );
		}

		if ( self::table_is_busy( $target_id ) ) {
			return new WP_Error( 'siqo_table_busy', __( 'Il tavolo di destinazione è occupato. Usa “Unisci” per unire i conti.', 'studio-immens-quick-order' ) );
		}

		$source_title = get_the_title( $source_id );
		$target_title = get_the_title( $target_id );

		foreach ( $orders as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}

			$order->update_meta_data( 'Table_cpt', $target_title );
			$order->update_meta_data( 'Table', $target_title );
			$order->add_order_note(
				sprintf(
					/* translators: 1: source table, 2: target table. */
					__( 'Tavolo spostato da %1$s a %2$s.', 'studio-immens-quick-order' ),
					$source_title,
					$target_title
				)
			);
			$order->save();
		}

		if ( $source_row ) {
			SIQOP_update_table(
				(int) $source_row->id,
				array(
					'table_id'     => $target_id,
					'table_number' => $target_title,
				)
			);
		}

		$session = SIQO_Table_Sessions::get_active_for_table( $source_id );
		if ( $session ) {
			global $wpdb;
			$wpdb->update(
				SIQO_Table_Sessions::table_name(),
				array( 'table_id' => $target_id ),
				array( 'id' => (int) $session->id ),
				array( '%d' ),
				array( '%d' )
			);
		}

		if ( function_exists( 'SIQO_update_meta' ) ) {
			SIQO_update_meta( 'status_table_' . $source_id, 0, 'table_status' );
			SIQO_update_meta( 'status_table_' . $target_id, 1, 'table_status' );
		}

		if ( class_exists( 'SIQO_Table_Billing' ) ) {
			SIQO_Table_Billing::move_payments( $source_id, $target_id );
			$siqo_cover = SIQO_Table_Billing::cover_info( $target_id );
			update_post_meta( $target_id, '_siqo_cover_covers', (int) $siqo_cover['covers'] );
		}
		delete_post_meta( $source_id, '_siqo_cover_covers' );

		delete_post_meta( $target_id, '_siqo_merged_into' );

		/**
		 * Tavolo spostato.
		 *
		 * @param int $source_id  Tavolo di partenza.
		 * @param int $target_id  Tavolo di destinazione.
		 * @param int $session_id Sessione spostata, 0 se assente.
		 */
		do_action( 'siqo_table_moved', $source_id, $target_id, $session ? (int) $session->id : 0 );

		return true;
	}

	/**
	 * Unisce il tavolo secondario al tavolo primario.
	 *
	 * Il primario tiene il conto; il secondario resta occupato ma marcato
	 * `_siqo_merged_into`, così non si può incassare due volte.
	 *
	 * @param int $source_id Tavolo da unire (secondario).
	 * @param int $target_id Tavolo che tiene il conto (primario).
	 * @return true|WP_Error
	 */
	public static function merge( $source_id, $target_id ) {
		$source_id = absint( $source_id );
		$target_id = absint( $target_id );

		if ( ! self::is_table( $source_id ) || ! self::is_table( $target_id ) ) {
			return new WP_Error( 'siqo_table_invalid', __( 'Tavolo non valido.', 'studio-immens-quick-order' ) );
		}
		if ( $source_id === $target_id ) {
			return new WP_Error( 'siqo_table_same', __( 'Scegli un tavolo diverso da quello principale.', 'studio-immens-quick-order' ) );
		}
		if ( get_post_meta( $target_id, '_siqo_merged_into', true ) ) {
			return new WP_Error( 'siqo_table_target_merged', __( 'Il tavolo principale è già unito a un altro tavolo.', 'studio-immens-quick-order' ) );
		}

		$source_row = self::legacy_row( $source_id );
		$target_row = self::legacy_row( $target_id );

		$source_orders = self::orders_for_table( $source_id, $source_row );
		$target_orders = self::orders_for_table( $target_id, $target_row );

		if ( empty( $source_orders ) && ! self::has_session( $source_id ) ) {
			return new WP_Error( 'siqo_table_source_free', __( 'Il tavolo da unire non è occupato.', 'studio-immens-quick-order' ) );
		}
		if ( empty( $target_orders ) && ! self::has_session( $target_id ) ) {
			return new WP_Error( 'siqo_table_target_free', __( 'Il tavolo principale non è occupato.', 'studio-immens-quick-order' ) );
		}

		$source_title = get_the_title( $source_id );
		$target_title = get_the_title( $target_id );
		$all_orders   = array_values( array_unique( array_merge( $target_orders, $source_orders ) ) );

		foreach ( $source_orders as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}
			$order->update_meta_data( 'Table_cpt', $target_title );
			$order->update_meta_data( 'Table', $target_title );
			$order->add_order_note(
				sprintf(
					/* translators: 1: source table, 2: target table. */
					__( 'Tavolo %1$s unito al tavolo %2$s.', 'studio-immens-quick-order' ),
					$source_title,
					$target_title
				)
			);
			$order->save();
		}

		if ( $target_row ) {
			SIQOP_update_table( (int) $target_row->id, array( 'orders' => wp_json_encode( $all_orders ) ), true );
		} else {
			SIQOP_insert_table(
				array(
					'table_id'          => $target_id,
					'table_number'      => $target_title,
					'orders'            => $all_orders,
					'siqo_table_status' => 1,
				)
			);
		}

		if ( $source_row ) {
			SIQOP_update_table( (int) $source_row->id, array( 'siqo_table_status' => 10 ), false );
		}

		$source_session = SIQO_Table_Sessions::get_active_for_table( $source_id );
		$target_session = SIQO_Table_Sessions::get_active_for_table( $target_id );

		if ( $source_session && $target_session ) {
			global $wpdb;
			$wpdb->update(
				SIQO_Table_Sessions::table_name(),
				array(
					'orders_count' => (int) $target_session->orders_count + (int) $source_session->orders_count,
					'session_total' => (float) $target_session->session_total + (float) $source_session->session_total,
					'last_order_at' => current_time( 'mysql', true ),
				),
				array( 'id' => (int) $target_session->id ),
				array( '%d', '%f', '%s' ),
				array( '%d' )
			);
			$wpdb->update(
				SIQO_Table_Sessions::table_name(),
				array(
					'status'    => 'closed',
					'closed_at' => current_time( 'mysql', true ),
					'meta'      => wp_json_encode( array( 'merged_into' => (int) $target_session->id ) ),
				),
				array( 'id' => (int) $source_session->id ),
				array( '%s', '%s', '%s' ),
				array( '%d' )
			);
		} elseif ( $source_session ) {
			global $wpdb;
			$wpdb->update(
				SIQO_Table_Sessions::table_name(),
				array( 'table_id' => $target_id ),
				array( 'id' => (int) $source_session->id ),
				array( '%d' ),
				array( '%d' )
			);
		}

		if ( function_exists( 'SIQO_update_meta' ) ) {
			SIQO_update_meta( 'status_table_' . $source_id, 1, 'table_status' );
			SIQO_update_meta( 'status_table_' . $target_id, 1, 'table_status' );
		}

		update_post_meta( $source_id, '_siqo_merged_into', $target_id );
		update_post_meta( $source_id, '_siqo_merged_at', current_time( 'mysql' ) );
		delete_post_meta( $target_id, '_siqo_merged_into' );

		if ( class_exists( 'SIQO_Table_Billing' ) ) {
			SIQO_Table_Billing::move_payments( $source_id, $target_id );
			$siqo_cover = SIQO_Table_Billing::cover_info( $target_id );
			update_post_meta( $target_id, '_siqo_cover_covers', (int) $siqo_cover['covers'] );
		}
		delete_post_meta( $source_id, '_siqo_cover_covers' );

		/**
		 * Tavoli uniti.
		 *
		 * @param int $source_id Tavolo secondario.
		 * @param int $target_id Tavolo principale.
		 */
		do_action( 'siqo_tables_merged', $source_id, $target_id );

		return true;
	}

	/**
	 * Separa un tavolo unito.
	 *
	 * Funziona sia dal tavolo secondario sia dal principale. Gli ordini
	 * restano sul tavolo principale: l'unione non conserva la provenienza
	 * delle singole righe, quindi separare non puo' dividerle.
	 *
	 * @param int $table_id Tavolo da separare.
	 * @return array|WP_Error
	 */
	public static function unmerge( $table_id ) {
		$table_id = absint( $table_id );

		if ( ! self::is_table( $table_id ) ) {
			return new WP_Error( 'siqo_table_invalid', __( 'Tavolo non valido.', 'studio-immens-quick-order' ) );
		}

		$primary = (int) get_post_meta( $table_id, '_siqo_merged_into', true );
		$freed   = array();

		if ( $primary ) {
			$freed[] = $table_id;
		} else {
			$children = get_posts(
				array(
					'post_type'      => 'siqo_tables',
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_key'       => '_siqo_merged_into',
					'meta_value'     => $table_id,
				)
			);
			if ( empty( $children ) ) {
				return new WP_Error( 'siqo_table_not_merged', __( 'Questo tavolo non è unito a nessun altro tavolo.', 'studio-immens-quick-order' ) );
			}
			$primary = $table_id;
			$freed   = array_map( 'absint', $children );
		}

		foreach ( $freed as $freed_id ) {
			delete_post_meta( $freed_id, '_siqo_merged_into' );
			delete_post_meta( $freed_id, '_siqo_merged_at' );
			delete_post_meta( $freed_id, '_siqo_cover_covers' );

			if ( function_exists( 'SIQO_update_meta' ) ) {
				SIQO_update_meta( 'status_table_' . $freed_id, 0, 'table_status' );
			}
			if ( class_exists( 'SIQO_Table_Sessions' ) ) {
				SIQO_Table_Sessions::close( $freed_id, 'closed' );
			}
			$row = self::legacy_row( $freed_id );
			if ( $row ) {
				SIQOP_update_table( (int) $row->id, array( 'siqo_table_status' => 10 ) );
			}

			do_action( 'siqo_table_unmerged', $freed_id, $primary );
		}

		$primary_orders = self::orders_for_table( $primary, self::legacy_row( $primary ) );
		foreach ( $primary_orders as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$order->add_order_note( __( 'Tavoli separati: gli ordini restano sul tavolo principale.', 'studio-immens-quick-order' ) );
				$order->save();
			}
		}

		return array( 'primary' => $primary, 'freed' => $freed );
	}

	/**
	 * @param int $table_id ID del tavolo.
	 * @return bool
	 */
	private static function is_table( $table_id ) {
		return $table_id > 0 && 'siqo_tables' === get_post_type( $table_id );
	}

	/**
	 * La tabella storica esiste su questo database?
	 *
	 * @return bool
	 */
	private static function legacy_table_exists() {
		static $exists = null;

		if ( null === $exists ) {
			global $wpdb;
			$exists = (bool) $wpdb->get_var(
				$wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'siqo_tables' )
			);
		}

		return $exists;
	}

	/**
	 * Riga storica attiva, se la tabella esiste.
	 *
	 * @param int $table_id ID del tavolo.
	 * @return object|null
	 */
	private static function legacy_row( $table_id ) {
		return self::legacy_table_exists() ? SIQOP_get_table_by_table_id_last( $table_id ) : null;
	}

	/**
	 * @param int $table_id ID del tavolo.
	 * @return bool
	 */
	private static function has_session( $table_id ) {
		return (bool) SIQO_Table_Sessions::get_active_for_table( $table_id );
	}

	/**
	 * Il tavolo ha qualcosa da incassare?
	 *
	 * @param int $table_id ID del tavolo.
	 * @return bool
	 */
	private static function table_is_busy( $table_id ) {
		if ( self::legacy_row( $table_id ) || self::has_session( $table_id ) ) {
			return true;
		}

		$title  = get_the_title( $table_id );
		$orders = wc_get_orders(
			array(
				'limit'      => 1,
				'return'     => 'ids',
				'status'     => array( 'pending', 'processing', 'on-hold' ),
				'meta_key'   => 'Table_cpt',
				'meta_value' => $title,
			)
		);

		return ! empty( $orders );
	}

	/**
	 * Ordini del tavolo: prima la riga storica, poi il meta dell'ordine.
	 *
	 * @param int         $table_id ID del tavolo.
	 * @param object|null $row      Riga storica.
	 * @return int[]
	 */
	private static function orders_for_table( $table_id, $row ) {
		if ( $row ) {
			$orders = json_decode( (string) $row->orders, true );
			if ( is_array( $orders ) ) {
				$orders = array_values( array_unique( array_filter( array_map( 'absint', $orders ) ) ) );
				if ( ! empty( $orders ) ) {
					return $orders;
				}
			}
		}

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

		return array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
	}
}
