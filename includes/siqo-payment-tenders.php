<?php
/**
 * Strumenti di pagamento del conto e interruttore fiscale.
 *
 * Il pannello "Paga tavolo" raccoglie come l'incasso e' stato ripartito
 * (contante, carta, elettronico, ticket). Qui vivono le funzioni pure che
 * leggono e validano quella ripartizione, il contesto di richiesta che la
 * porta dal gestore del pagamento alla creazione dell'ordine, e l'unico punto
 * che la salva sull'ordine insieme all'interruttore `_siqo_fiscal_emit`.
 *
 * Il plugin free non conosce le classi fiscali del Pro: ogni chiamata e'
 * protetta da `class_exists`/`method_exists`, cosi' senza Pro il pannello
 * continua a funzionare e non emette nulla.
 *
 * @package    SIQO_Plugin
 * @subpackage SIQO_Plugin/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'siqo_tender_types' ) ) {
	/**
	 * Strumenti di pagamento ammessi, codice => etichetta italiana.
	 *
	 * Il codice e' quello che finisce in `_siqo_tenders` e nel documento
	 * fiscale: non si traducono, le etichette si'.
	 *
	 * @return string[]
	 */
	function siqo_tender_types() {
		return array(
			'contante'    => __( 'Contante', 'studio-immens-quick-order' ),
			'carta'       => __( 'Carta', 'studio-immens-quick-order' ),
			'elettronico' => __( 'Elettronico', 'studio-immens-quick-order' ),
			'ticket'      => __( 'Ticket', 'studio-immens-quick-order' ),
		);
	}
}

if ( ! function_exists( 'siqo_format_tender_amount' ) ) {
	/**
	 * Importo formattato con la valuta e le impostazioni del negozio.
	 *
	 * Il messaggio di errore e' testo semplice: si tolgono i tag che
	 * `wc_price()` aggiunge, ma il formato (decimali, separatori, simbolo)
	 * resta quello di WooCommerce, non un formato inventato qui.
	 *
	 * @param float $amount Importo.
	 * @return string
	 */
	function siqo_format_tender_amount( $amount ) {
		$amount = (float) $amount;

		if ( function_exists( 'wc_price' ) ) {
			$text = wp_strip_all_tags( wc_price( $amount ) );
			$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
			$text = str_replace( array( "\xC2\xA0", "\xE2\x82\xAC\xC2\xA0" ), array( ' ', ' ' ), $text );

			return trim( $text );
		}

		return number_format( $amount, 2, ',', '.' ) . ' €';
	}
}

if ( ! function_exists( 'siqo_normalize_tenders' ) ) {
	/**
	 * Legge e valida la ripartizione dell'incasso.
	 *
	 * Accetta l'array di righe (`type`, `amount`, `note`) oppure la stringa
	 * JSON che manda il pannello. Le righe vuote si scartano; un importo su
	 * uno strumento sconosciuto e' un errore, non una riga da buttare: un
	 * dato che l'operatore ha scritto non deve sparire in silenzio.
	 *
	 * La somma deve quadrare con il conto entro un centesimo. Con `$total`
	 * `null` la quadratura non si controlla (serve solo a validare le righe);
	 * un conto a zero senza strumenti e' valido: e' un ordine di cortesia.
	 *
	 * @param array|string|null $raw   Righe o JSON.
	 * @param float|string|null $total Totale mostrato all'operatore.
	 * @return array ['ok' => bool, 'tenders' => array, 'message' => string]
	 */
	function siqo_normalize_tenders( $raw, $total = null ) {
		$rows = $raw;

		if ( is_string( $raw ) ) {
			$raw = trim( $raw );
			if ( '' === $raw ) {
				$rows = array();
			} else {
				$decoded = json_decode( $raw, true );
				if ( ! is_array( $decoded ) ) {
					return array(
						'ok'      => false,
						'tenders' => array(),
						'message' => __( 'Gli strumenti di pagamento non sono leggibili: ricontrolla gli importi.', 'studio-immens-quick-order' ),
					);
				}
				$rows = $decoded;
			}
		}

		if ( ! is_array( $rows ) ) {
			$rows = array();
		}

		$types    = siqo_tender_types();
		$tenders  = array();
		$messages = array();

		foreach ( array_values( $rows ) as $index => $row ) {
			$row_number = $index + 1;

			if ( ! is_array( $row ) ) {
				/* translators: %d: row number. */
				$messages[] = sprintf( __( 'Riga %d: strumento di pagamento non valido.', 'studio-immens-quick-order' ), $row_number );
				continue;
			}

			$type = isset( $row['type'] ) ? sanitize_text_field( trim( (string) $row['type'] ) ) : '';
			$note = isset( $row['note'] ) ? sanitize_text_field( (string) $row['note'] ) : '';

			$amount_raw  = array_key_exists( 'amount', $row ) ? $row['amount'] : '';
			$amount_text = ( is_string( $amount_raw ) || is_numeric( $amount_raw ) ) ? trim( (string) $amount_raw ) : '';

			// Riga vuota: non e' un errore, e' una riga che l'operatore non ha usato.
			if ( '' === $type && '' === $amount_text ) {
				continue;
			}

			if ( '' === $type ) {
				/* translators: %d: row number. */
				$messages[] = sprintf( __( 'Riga %d: scegli uno strumento di pagamento.', 'studio-immens-quick-order' ), $row_number );
				continue;
			}

			if ( ! isset( $types[ $type ] ) ) {
				/* translators: 1: row number, 2: unknown type. */
				$messages[] = sprintf( __( 'Riga %1$d: «%2$s» non è uno strumento di pagamento.', 'studio-immens-quick-order' ), $row_number, $type );
				continue;
			}

			if ( '' === $amount_text ) {
				$amount = 0.0;
			} else {
				$normalized = str_replace( ',', '.', $amount_text );
				if ( ! is_numeric( $normalized ) ) {
					/* translators: 1: row number, 2: entered value. */
					$messages[] = sprintf( __( 'Riga %1$d: importo non valido («%2$s»).', 'studio-immens-quick-order' ), $row_number, sanitize_text_field( $amount_text ) );
					continue;
				}

				$amount = round( (float) $normalized, 2 );
				if ( $amount < 0 ) {
					/* translators: %d: row number. */
					$messages[] = sprintf( __( 'Riga %d: l\'importo non può essere negativo.', 'studio-immens-quick-order' ), $row_number );
					continue;
				}
			}

			$tenders[] = array(
				'type'   => $type,
				'amount' => $amount,
				'note'   => $note,
			);
		}

		if ( ! empty( $messages ) ) {
			return array(
				'ok'      => false,
				'tenders' => array(),
				'message' => implode( ' ', $messages ),
			);
		}

		$expected = null;
		if ( null !== $total && '' !== $total ) {
			$expected = round( (float) str_replace( ',', '.', (string) $total ), 2 );
		}

		if ( empty( $tenders ) ) {
			if ( null === $expected || abs( $expected ) < 0.01 ) {
				return array(
					'ok'      => true,
					'tenders' => array(),
					'message' => '',
				);
			}

			return array(
				'ok'      => false,
				'tenders' => array(),
				'message' => __( 'Aggiungi almeno uno strumento di pagamento: il conto non è ancora coperto.', 'studio-immens-quick-order' ),
			);
		}

		if ( null !== $expected ) {
			$sum = 0.0;
			foreach ( $tenders as $tender ) {
				$sum += (float) $tender['amount'];
			}
			$sum = round( $sum, 2 );

			if ( abs( $sum - $expected ) > 0.01 ) {
				return array(
					'ok'      => false,
					'tenders' => array(),
					'message' => sprintf(
						/* translators: 1: sum of the instruments, 2: bill total. */
						__( 'Gli strumenti di pagamento sommano %1$s ma il conto è %2$s.', 'studio-immens-quick-order' ),
						siqo_format_tender_amount( $sum ),
						siqo_format_tender_amount( $expected )
					),
				);
			}
		}

		return array(
			'ok'      => true,
			'tenders' => $tenders,
			'message' => '',
		);
	}
}

if ( ! function_exists( 'siqo_payment_context' ) ) {
	/**
	 * Contesto di pagamento della richiesta in corso.
	 *
	 * Il pannello valida la ripartizione prima che l'ordine esista; la
	 * creazione dell'ordine la ritrova qui invece di rileggere il POST in un
	 * secondo punto. Chiamata senza argomenti restituisce il contesto,
	 * chiamata con un array lo imposta. Un array vuoto lo azzera.
	 *
	 * @param array|null $context Contesto da impostare, oppure null per leggerlo.
	 * @return array|null
	 */
	function siqo_payment_context( $context = null ) {
		static $stored = null;

		if ( null !== $context ) {
			$stored = is_array( $context ) ? $context : null;
		}

		return $stored;
	}
}

if ( ! function_exists( 'siqo_apply_payment_intent' ) ) {
	/**
	 * Salva la ripartizione e l'interruttore fiscale sull'ordine pagato.
	 *
	 * Va chiamata **prima** del cambio di stato che chiude l'ordine: il router
	 * fiscale aggancia `processing`/`completed`, e un interruttore scritto
	 * dopo non fermerebbe piu' il documento gia' accodato.
	 *
	 * La ripartizione si salva solo se quadra col totale dell'ordine: un
	 * documento fiscale con strumenti che non tornano sarebbe peggio di un
	 * documento assente, quindi in caso di divergenza si scrive una nota e
	 * non si tocca `_siqo_tenders`.
	 *
	 * @param WC_Order|null $order   Ordine.
	 * @param array|null    $context Contesto; se null si usa quello della richiesta.
	 * @return array ['tenders_saved' => bool, 'emit_written' => bool, 'message' => string]
	 */
	function siqo_apply_payment_intent( $order, $context = null ) {
		$result = array(
			'tenders_saved' => false,
			'emit_written'  => false,
			'message'       => '',
		);

		if ( ! $order instanceof WC_Order || (int) $order->get_id() <= 0 ) {
			return $result;
		}

		if ( null === $context ) {
			$context = siqo_payment_context();
		}
		if ( ! is_array( $context ) ) {
			return $result;
		}

		if ( array_key_exists( 'tenders', $context ) ) {
			$check = siqo_normalize_tenders( $context['tenders'], (float) $order->get_total() );

			if ( $check['ok'] ) {
				if ( ! empty( $check['tenders'] ) ) {
					$order->update_meta_data( '_siqo_tenders', $check['tenders'] );
					$order->save_meta_data();
					$result['tenders_saved'] = true;
				}
			} else {
				$result['message'] = $check['message'];
				$order->add_order_note(
					sprintf(
						/* translators: %s: explanation of the mismatch. */
						__( 'Ripartizione di pagamento non salvata: %s', 'studio-immens-quick-order' ),
						$check['message']
					)
				);
			}
		}

		if (
			array_key_exists( 'emit_fiscal', $context )
			&& class_exists( 'SIQO_Fiscal_Router' )
			&& method_exists( 'SIQO_Fiscal_Router', 'set_emit_flag' )
		) {
			SIQO_Fiscal_Router::set_emit_flag( (int) $order->get_id(), (bool) $context['emit_fiscal'] );
			$result['emit_written'] = true;
		}

		return $result;
	}
}
