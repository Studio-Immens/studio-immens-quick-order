<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Modifica delle righe del conto dal pannello Paga.
 *
 * Il pagamento parziale non identifica "quali" prodotti sono stati pagati:
 * registra un importo sul conto virtuale. Per questo ogni modifica è
 * consentita solo se, dopo la modifica, il conto (e il conto virtuale)
 * resta coperto da quanto già incassato. Un conto interamente pagato è
 * bloccato.
 *
 * Il prezzo personalizzato vive sulla riga dell'ordine e non tocca il
 * catalogo.
 */
class SIQO_Pay_Editor {

	const META_PRICE_OVERRIDE = '_siqo_price_override';
	const META_PRICE_ORIGINAL = '_siqo_price_original';
	const META_INDEX          = '_siqo_meta_index';
	const META_CHECK          = '_siqo_check';

	/**
	 * Stato del conto per il pannello Paga.
	 *
	 * @param int $table_id ID tavolo.
	 * @return array
	 */
	public static function state( $table_id ) {
		$table_id = absint( $table_id );
		$billing  = SIQO_Table_Billing::state( $table_id );
		$checks   = array();

		foreach ( $billing['checks'] as $check ) {
			$checks[ (int) $check['id'] ] = $check;
		}

		$items      = array();
		$occurrence = array();
		foreach ( SIQO_Table_Billing::table_orders( $table_id ) as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}

			foreach ( $order->get_items() as $item_id => $item ) {
				$product = $item->get_product();
				if ( ! $product ) {
					continue;
				}

				$check_id = (int) $item->get_meta( self::META_CHECK );
				if ( $check_id <= 0 ) {
					$check_id = 1;
				}

				$qty   = max( 1, (float) $item->get_quantity() );
				$total = (float) $item->get_total();
				$unit  = round( $total / $qty, 2 );
				$check = isset( $checks[ $check_id ] ) ? $checks[ $check_id ] : null;
				$pid   = (int) $item->get_product_id();
				$occ_key = $order_id . ':' . $pid;
				$occ   = isset( $occurrence[ $occ_key ] ) ? $occurrence[ $occ_key ] : 0;
				$occurrence[ $occ_key ] = $occ + 1;

				$items[] = array(
					'item_id'      => (int) $item_id,
					'order_id'     => (int) $order_id,
					'product_id'   => $pid,
					'variation_id' => (int) $item->get_variation_id(),
					'occurrence'   => $occ,
					'name'         => $item->get_name(),
					'qty'          => $qty,
					'unit_price'   => $unit,
					'total'        => round( $total, 2 ),
					'check_id'     => $check_id,
					'check_label'  => $check ? (string) $check['label'] : '',
					'check_paid'   => $check ? (float) $check['paid'] : 0.0,
					'check_total'  => $check ? (float) $check['total'] : 0.0,
					'check_locked' => $check ? ( (float) $check['remaining'] <= 0.001 ) : false,
					'kind'         => 'product',
					'image'        => self::product_image( $product ),
					'details'      => self::item_details( $item ),
					'price_edited' => (bool) $item->get_meta( self::META_PRICE_OVERRIDE ),
					'editable'     => ! $billing['closed'] && ( ! $check || (float) $check['remaining'] > 0.001 ),
				);
			}

			foreach ( $order->get_fees() as $fee_id => $fee ) {
				$check_id = (int) $fee->get_meta( self::META_CHECK );
				if ( $check_id <= 0 ) {
					$check_id = 1;
				}
				$check    = isset( $checks[ $check_id ] ) ? $checks[ $check_id ] : null;
				$total    = (float) $fee->get_total();
				$occ_key  = $order_id . ':0';
				$occ      = isset( $occurrence[ $occ_key ] ) ? $occurrence[ $occ_key ] : 0;
				$occurrence[ $occ_key ] = $occ + 1;

				$items[] = array(
					'item_id'      => (int) $fee_id,
					'order_id'     => (int) $order_id,
					'product_id'   => 0,
					'occurrence'   => $occ,
					'name'         => $fee->get_name(),
					'qty'          => 1,
					'unit_price'   => $total,
					'total'        => round( $total, 2 ),
					'check_id'     => $check_id,
					'check_label'  => $check ? (string) $check['label'] : '',
					'check_paid'   => $check ? (float) $check['paid'] : 0.0,
					'check_total'  => $check ? (float) $check['total'] : 0.0,
					'check_locked' => $check ? ( (float) $check['remaining'] <= 0.001 ) : false,
					'kind'         => 'fee',
					'image'        => '',
					'details'      => self::item_details( $fee ),
					'price_edited' => false,
					'editable'     => ! $billing['closed'] && ( ! $check || (float) $check['remaining'] > 0.001 ),
				);
			}
		}

		return array(
			'table_id'  => $table_id,
			'items'     => $items,
			'checks'    => array_values( $billing['checks'] ),
			'total'     => (float) $billing['total'],
			'paid'      => (float) $billing['paid'],
			'remaining' => (float) $billing['remaining'],
			'cover'     => SIQO_Table_Billing::cover_info( $table_id ),
			'seats'     => (int) get_post_meta( $table_id, '_siqo_plan_seats', true ),
			'closed'    => (bool) $billing['closed'],
			'can_edit'  => ! $billing['closed'] && ! empty( $items ),
		);
	}

	/**
	 * Cambia il prezzo unitario di una riga.
	 *
	 * @param int    $table_id ID tavolo.
	 * @param int    $order_id ID ordine.
	 * @param int    $item_id  ID riga.
	 * @param string $price    Nuovo prezzo unitario.
	 * @return array|WP_Error
	 */
	public static function set_price( $table_id, $order_id, $item_id, $price ) {
		$table_id = absint( $table_id );
		$order_id = absint( $order_id );
		$item_id  = absint( $item_id );
		$price    = round( (float) str_replace( ',', '.', (string) $price ), 2 );

		if ( $price < 0 ) {
			return new WP_Error( 'siqo_pay_price_negative', __( 'Il prezzo non può essere negativo.', 'studio-immens-quick-order' ) );
		}

		$context = self::item_context( $table_id, $order_id, $item_id );
		if ( is_wp_error( $context ) ) {
			return $context;
		}

		$qty        = $context['qty'];
		$old_total  = $context['line_total'];
		$new_total  = round( $price * $qty, 2 );
		$check_id   = $context['check_id'];
		$validation = self::validate_totals( $table_id, $check_id, $old_total, $new_total );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$item = $context['item'];
		$unit = $context['unit'];

		if ( ! $item->get_meta( self::META_PRICE_ORIGINAL ) ) {
			$item->update_meta_data( self::META_PRICE_ORIGINAL, $unit );
		}
		$item->update_meta_data( self::META_PRICE_OVERRIDE, 1 );
		$item->update_meta_data( self::META_CHECK, $check_id );
		$item->set_total( $new_total );
		if ( method_exists( $item, 'set_subtotal' ) ) {
			$item->set_subtotal( $new_total );
		}
		$item->save();

		$meta_index = self::claim_meta_index( $context['order'], $item, $context['product_id'], $unit );
		if ( $meta_index ) {
			$context['order']->update_meta_data( '{' . $meta_index . '}price-' . $context['product_id'], wc_format_decimal( $price, 2 ) );
		}

		self::recalculate( $context['order'] );
		$context['order']->add_order_note(
			sprintf(
				/* translators: 1: item name, 2: old price, 3: new price. */
				__( 'Prezzo riga "%1$s" modificato da %2$s a %3$s.', 'studio-immens-quick-order' ),
				$item->get_name(),
				wp_strip_all_tags( wc_price( $unit ) ),
				wp_strip_all_tags( wc_price( $price ) )
			)
		);
		$context['order']->save();

		return self::state( $table_id );
	}

	/**
	 * Rimuove una riga dal conto.
	 *
	 * @param int $table_id ID tavolo.
	 * @param int $order_id ID ordine.
	 * @param int $item_id  ID riga.
	 * @return array|WP_Error
	 */
	public static function remove_item( $table_id, $order_id, $item_id ) {
		$context = self::item_context( absint( $table_id ), absint( $order_id ), absint( $item_id ) );
		if ( is_wp_error( $context ) ) {
			return $context;
		}

		$validation = self::validate_totals( $context['table_id'], $context['check_id'], $context['line_total'], 0 );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$order      = $context['order'];
		$item       = $context['item'];
		$name       = $item->get_name();
		$meta_index = self::claim_meta_index( $order, $item, $context['product_id'], $context['unit'] );

		if ( $meta_index && $context['product_id'] ) {
			$order->delete_meta_data( '{' . $meta_index . '}index-' . $context['product_id'] );
			$order->delete_meta_data( '{' . $meta_index . '}price-' . $context['product_id'] );
		}

		$order->remove_item( $context['item_id'] );
		self::recalculate( $order );
		$order->add_order_note(
			sprintf(
				/* translators: %s: item name. */
				__( 'Riga "%s" rimossa dal conto.', 'studio-immens-quick-order' ),
				$name
			)
		);
		$order->save();

		return self::state( $context['table_id'] );
	}

	/**
	 * Aggiunge un prodotto al conto.
	 *
	 * @param int $table_id   ID tavolo.
	 * @param int $product_id ID prodotto.
	 * @param int $qty        Quantità.
	 * @param int $check_id   Conto virtuale di destinazione.
	 * @return array|WP_Error
	 */
	public static function add_item( $table_id, $product_id, $qty = 1, $check_id = 0 ) {
		$table_id   = absint( $table_id );
		$product_id = absint( $product_id );
		$qty        = max( 1, min( 999, absint( $qty ) ) );
		$check_id   = max( 0, absint( $check_id ) );

		if ( $table_id <= 0 || 'siqo_tables' !== get_post_type( $table_id ) ) {
			return new WP_Error( 'siqo_pay_table', __( 'Tavolo non valido.', 'studio-immens-quick-order' ) );
		}

		$billing = SIQO_Table_Billing::state( $table_id );
		if ( $billing['closed'] ) {
			return new WP_Error( 'siqo_pay_closed', __( 'Il conto è già completamente pagato: non puoi aggiungere articoli.', 'studio-immens-quick-order' ) );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || 'publish' !== $product->get_status() || '' === (string) $product->get_price() ) {
			return new WP_Error( 'siqo_pay_product', __( 'Prodotto non acquistabile.', 'studio-immens-quick-order' ) );
		}
		if ( ! $product->is_in_stock() ) {
			return new WP_Error( 'siqo_pay_stock', __( 'Prodotto esaurito.', 'studio-immens-quick-order' ) );
		}
		if ( $product->managing_stock() ) {
			$stock = $product->get_stock_quantity();
			if ( null !== $stock ) {
				$qty = min( $qty, max( 0, (int) $stock ) );
			}
			if ( $qty < 1 ) {
				return new WP_Error( 'siqo_pay_stock', __( 'Prodotto esaurito.', 'studio-immens-quick-order' ) );
			}
		}

		$order = self::latest_active_order( $table_id );
		if ( ! $order ) {
			$order = new WC_Order();
			$order->update_meta_data( 'Table_cpt', get_the_title( $table_id ) );
			$order->update_meta_data( 'delivery_type', 'table' );
			$order->set_created_via( 'tab_ajax' );
			$order->set_status( 'pending' );
		}

		$new_item_id = $order->add_product( $product, $qty );
		$item        = $new_item_id ? $order->get_item( $new_item_id ) : null;
		if ( ! $item || ! $item instanceof WC_Order_Item_Product ) {
			return new WP_Error( 'siqo_pay_add', __( 'Non è stato possibile aggiungere il prodotto.', 'studio-immens-quick-order' ) );
		}

		$item->update_meta_data( self::META_CHECK, $check_id > 0 ? $check_id : 1 );
		$item->save();

		$unit       = (float) $product->get_price();
		$meta_index = self::next_meta_index( $order );
		$order->update_meta_data( '{' . $meta_index . '}index-' . $product_id, $qty );
		$order->update_meta_data( '{' . $meta_index . '}price-' . $product_id, wc_format_decimal( $unit, 2 ) );
		$item->update_meta_data( self::META_INDEX, $meta_index );
		$item->save();

		self::recalculate( $order );
		$order->add_order_note(
			sprintf(
				/* translators: 1: quantity, 2: product name. */
				__( 'Aggiunto al conto: %1$s× %2$s (dal pannello pagamento).', 'studio-immens-quick-order' ),
				$qty,
				$product->get_name()
			)
		);
		$order->save();

		if ( function_exists( 'SIQO_update_meta' ) ) {
			SIQO_update_meta( 'status_table_' . $table_id, 1, 'table_status' );
		}

		return self::state( $table_id );
	}

	/**
	 * Ricerca prodotti per l'aggiunta rapida.
	 *
	 * @param string $term  Termine.
	 * @param int    $limit Limite.
	 * @return array
	 */
	public static function search_products( $term, $limit = 20 ) {
		$term  = trim( sanitize_text_field( (string) $term ) );
		$limit = max( 1, min( 30, absint( $limit ) ) );

		$args = array(
			'status'  => 'publish',
			'limit'   => $limit,
			'orderby' => 'title',
			'order'   => 'ASC',
			'return'  => 'objects',
		);
		if ( '' !== $term ) {
			$args['s'] = $term;
		}

		$products = wc_get_products( $args );
		$out      = array();

		foreach ( $products as $product ) {
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$out[] = array(
				'id'         => (int) $product->get_id(),
				'name'       => $product->get_name(),
				'price'      => (float) $product->get_price(),
				'price_html' => wp_strip_all_tags( wc_price( (float) $product->get_price() ) ),
				'sku'        => (string) $product->get_sku(),
				'image'      => self::product_image( $product ),
			);
		}

		return $out;
	}

	/**
	 * Individua una riga prodotto tramite ordine, prodotto e occorrenza.
	 *
	 * @param int $table_id   ID tavolo.
	 * @param int $order_id   ID ordine.
	 * @param int $product_id ID prodotto.
	 * @param int $occurrence Indice 0-based tra le righe dello stesso prodotto.
	 * @return int
	 */
	public static function resolve_item_id( $table_id, $order_id, $product_id, $occurrence = 0 ) {
		$order_id   = absint( $order_id );
		$product_id = absint( $product_id );
		$occurrence = max( 0, absint( $occurrence ) );
		$order      = wc_get_order( $order_id );

		if ( ! $order || (string) $order->get_meta( 'Table_cpt' ) !== (string) get_the_title( absint( $table_id ) ) ) {
			return 0;
		}

		$seen = 0;
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( (int) $item->get_product_id() !== $product_id ) {
				continue;
			}
			if ( $seen === $occurrence ) {
				return (int) $item_id;
			}
			$seen++;
		}

		return 0;
	}

	/**
	 * Cambia prezzo risolvendo la riga per prodotto/occorrenza.
	 *
	 * @param int    $table_id   ID tavolo.
	 * @param int    $order_id   ID ordine.
	 * @param int    $product_id ID prodotto.
	 * @param int    $occurrence Occorrenza.
	 * @param string $price      Prezzo unitario.
	 * @return array|WP_Error
	 */
	public static function set_price_row( $table_id, $order_id, $product_id, $occurrence, $price ) {
		$item_id = self::resolve_item_id( $table_id, $order_id, $product_id, $occurrence );
		if ( ! $item_id ) {
			return new WP_Error( 'siqo_pay_item', __( 'Riga non trovata: ricarica il pannello.', 'studio-immens-quick-order' ) );
		}

		return self::set_price( $table_id, $order_id, $item_id, $price );
	}

	/**
	 * Rimuove una riga risolvendo per prodotto/occorrenza.
	 *
	 * @param int $table_id   ID tavolo.
	 * @param int $order_id   ID ordine.
	 * @param int $product_id ID prodotto.
	 * @param int $occurrence Occorrenza.
	 * @return array|WP_Error
	 */
	public static function remove_item_row( $table_id, $order_id, $product_id, $occurrence ) {
		$item_id = self::resolve_item_id( $table_id, $order_id, $product_id, $occurrence );
		if ( ! $item_id ) {
			return new WP_Error( 'siqo_pay_item', __( 'Riga non trovata: ricarica il pannello.', 'studio-immens-quick-order' ) );
		}

		return self::remove_item( $table_id, $order_id, $item_id );
	}

	/**
	 * Contesto di una riga, con validazione tavolo/ordine.
	 *
	 * @param int $table_id ID tavolo.
	 * @param int $order_id ID ordine.
	 * @param int $item_id  ID riga.
	 * @return array|WP_Error
	 */
	private static function item_context( $table_id, $order_id, $item_id ) {
		if ( $table_id <= 0 || 'siqo_tables' !== get_post_type( $table_id ) ) {
			return new WP_Error( 'siqo_pay_table', __( 'Tavolo non valido.', 'studio-immens-quick-order' ) );
		}

		$billing = SIQO_Table_Billing::state( $table_id );
		if ( $billing['closed'] ) {
			return new WP_Error( 'siqo_pay_closed', __( 'Il conto è già completamente pagato.', 'studio-immens-quick-order' ) );
		}

		$order = wc_get_order( $order_id );
		if ( ! $order || (string) $order->get_meta( 'Table_cpt' ) !== (string) get_the_title( $table_id ) ) {
			return new WP_Error( 'siqo_pay_order', __( 'L\'ordine non appartiene a questo tavolo.', 'studio-immens-quick-order' ) );
		}
		if ( ! in_array( (string) $order->get_status(), array( 'pending', 'processing', 'on-hold' ), true ) ) {
			return new WP_Error( 'siqo_pay_order_status', __( 'L\'ordine non è più modificabile.', 'studio-immens-quick-order' ) );
		}

		$item = $order->get_item( $item_id );
		if ( ! $item ) {
			return new WP_Error( 'siqo_pay_item', __( 'Riga non trovata.', 'studio-immens-quick-order' ) );
		}

		if ( $item instanceof WC_Order_Item_Product ) {
			$qty        = max( 1, (float) $item->get_quantity() );
			$product_id = (int) $item->get_product_id();
			$line_total = (float) $item->get_total();
			$kind       = 'product';
		} elseif ( $item instanceof WC_Order_Item_Fee ) {
			$qty        = 1;
			$product_id = 0;
			$line_total = (float) $item->get_total();
			$kind       = 'fee';
		} else {
			return new WP_Error( 'siqo_pay_item_kind', __( 'Questa riga non è modificabile.', 'studio-immens-quick-order' ) );
		}

		$check_id = 0;
		if ( method_exists( $item, 'get_meta' ) ) {
			$check_id = (int) $item->get_meta( self::META_CHECK );
		}
		if ( $check_id <= 0 ) {
			$check_id = 1;
		}

		return array(
			'table_id'   => $table_id,
			'order'      => $order,
			'order_id'   => $order_id,
			'item'       => $item,
			'item_id'    => $item_id,
			'kind'       => $kind,
			'qty'        => $qty,
			'product_id' => $product_id,
			'line_total' => $line_total,
			'unit'       => round( $line_total / max( 1, $qty ), 2 ),
			'check_id'   => $check_id,
		);
	}

	/**
	 * Verifica che il conto resti coperto dopo la modifica.
	 *
	 * @param int   $table_id  ID tavolo.
	 * @param int   $check_id  Conto virtuale.
	 * @param float $old_total Totale riga precedente.
	 * @param float $new_total Totale riga nuovo.
	 * @return true|WP_Error
	 */
	private static function validate_totals( $table_id, $check_id, $old_total, $new_total ) {
		$billing = SIQO_Table_Billing::state( $table_id );
		$delta   = (float) $new_total - (float) $old_total;

		$new_table_total = (float) $billing['total'] + $delta;
		if ( $new_table_total + 0.001 < (float) $billing['paid'] ) {
			return new WP_Error(
				'siqo_pay_below_paid',
				sprintf(
					/* translators: %s: paid amount. */
					__( 'La modifica lascerebbe il conto sotto l\'importo già incassato (%s).', 'studio-immens-quick-order' ),
					wp_strip_all_tags( wc_price( (float) $billing['paid'] ) )
				)
			);
		}

		foreach ( $billing['checks'] as $check ) {
			if ( (int) $check['id'] !== (int) $check_id ) {
				continue;
			}
			$new_check_total = (float) $check['total'] + $delta;
			if ( $new_check_total + 0.001 < (float) $check['paid'] ) {
				return new WP_Error(
					'siqo_pay_check_below_paid',
					sprintf(
						/* translators: 1: check label, 2: paid amount. */
						__( 'Il conto "%1$s" resterebbe sotto l\'importo già incassato (%2$s).', 'studio-immens-quick-order' ),
						$check['label'],
						wp_strip_all_tags( wc_price( (float) $check['paid'] ) )
					)
				);
			}
			break;
		}

		return true;
	}

	/**
	 * Ordine attivo più recente del tavolo.
	 *
	 * @param int $table_id ID tavolo.
	 * @return WC_Order|null
	 */
	private static function latest_active_order( $table_id ) {
		$orders = SIQO_Table_Billing::table_orders( $table_id );
		foreach ( $orders as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				return $order;
			}
		}

		return null;
	}

	/**
	 * Ricalcola e salva l'ordine.
	 *
	 * @param WC_Order $order Ordine.
	 * @return void
	 */
	private static function recalculate( $order ) {
		$order->calculate_totals();
		$order->save();
	}

	/**
	 * Trova e memorizza l'indice meta della riga per il riepilogo tavolo.
	 *
	 * @param WC_Order      $order      Ordine.
	 * @param WC_Order_Item $item       Riga.
	 * @param int           $product_id Prodotto.
	 * @param float         $unit       Prezzo unitario precedente.
	 * @return int
	 */
	private static function claim_meta_index( $order, $item, $product_id, $unit ) {
		$known = (int) $item->get_meta( self::META_INDEX );
		if ( $known > 0 ) {
			return $known;
		}
		if ( ! $product_id ) {
			return 0;
		}

		$pattern = '}price-' . $product_id;
		$claimed = array();
		foreach ( $order->get_items() as $other_id => $other_item ) {
			if ( (int) $other_id === (int) $item->get_id() ) {
				continue;
			}
			$other_index = (int) $other_item->get_meta( self::META_INDEX );
			if ( $other_index > 0 ) {
				$claimed[ $other_index ] = true;
			}
		}

		foreach ( $order->get_meta_data() as $meta ) {
			$key = (string) $meta->key;
			if ( substr( $key, -strlen( $pattern ) ) !== $pattern ) {
				continue;
			}
			if ( abs( (float) $meta->value - (float) $unit ) > 0.009 ) {
				continue;
			}
			if ( ! preg_match( '/^\{(\d+)\}/', $key, $m ) ) {
				continue;
			}
			$index = (int) $m[1];
			if ( isset( $claimed[ $index ] ) ) {
				continue;
			}
			$item->update_meta_data( self::META_INDEX, $index );
			$item->save();
			return $index;
		}

		return 0;
	}

	/**
	 * Prossimo indice meta libero per l'ordine.
	 *
	 * @param WC_Order $order Ordine.
	 * @return int
	 */
	private static function next_meta_index( $order ) {
		$max = 0;
		foreach ( $order->get_meta_data() as $meta ) {
			if ( preg_match( '/^\{(\d+)\}/', (string) $meta->key, $m ) ) {
				$max = max( $max, (int) $m[1] );
			}
		}

		return $max + 1;
	}

	/**
	 * Dettagli leggibili della riga.
	 *
	 * @param WC_Order_Item $item Riga.
	 * @return array
	 */
	private static function item_details( $item ) {
		$details = array();
		$note    = trim( (string) $item->get_meta( '_siqo_item_note' ) );
		$mod     = trim( (string) $item->get_meta( '_siqo_item_modification' ) );
		$temp    = trim( (string) $item->get_meta( '_siqo_item_temperature' ) );

		if ( '' !== $mod ) {
			$details[] = __( 'Modifiche', 'studio-immens-quick-order' ) . ': ' . $mod;
		}
		if ( '' !== $note ) {
			$details[] = __( 'Note', 'studio-immens-quick-order' ) . ': ' . $note;
		}
		if ( '' !== $temp ) {
			$details[] = __( 'Temperatura', 'studio-immens-quick-order' ) . ': ' . $temp;
		}

		foreach ( $item->get_meta_data() as $meta ) {
			$key = (string) $meta->key;
			if ( 0 !== strpos( $key, '_siqo_option_' ) || ! is_scalar( $meta->value ) ) {
				continue;
			}
			$value = trim( (string) $meta->value );
			if ( '' !== $value ) {
				$details[] = __( 'Opzioni', 'studio-immens-quick-order' ) . ': ' . $value;
			}
		}

		return array_values( array_unique( $details ) );
	}

	/**
	 * URL immagine prodotto.
	 *
	 * @param WC_Product $product Prodotto.
	 * @return string
	 */
	private static function product_image( $product ) {
		$image_id = (int) $product->get_image_id();
		$url      = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
		if ( ! $url && function_exists( 'wc_placeholder_img_src' ) ) {
			$url = wc_placeholder_img_src( 'thumbnail' );
		}

		return (string) $url;
	}
}
