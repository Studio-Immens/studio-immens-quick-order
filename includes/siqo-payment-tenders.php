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

if ( ! function_exists( 'siqo_payment_mode' ) ) {
	/**
	 * Modalità di incasso del locale.
	 *
	 * `external`: lo scontrino lo emette l'RT del ristorante; Quick Order
	 * registra solo l'incasso per la gestione.
	 * `internal`: Quick Order usa il proprio modulo fiscale (XML o driver).
	 *
	 * Il default e' esterno: il prodotto non si presenta come sostituto
	 * fiscale dell'RT.
	 *
	 * @return string external|internal
	 */
	function siqo_payment_mode() {
		$mode = sanitize_key( (string) get_option( 'siqo_payment_mode', 'external' ) );

		return in_array( $mode, array( 'external', 'internal' ), true ) ? $mode : 'external';
	}
}

if ( ! function_exists( 'siqo_payment_is_external' ) ) {
	/**
	 * @return bool
	 */
	function siqo_payment_is_external() {
		return 'external' === siqo_payment_mode();
	}
}

if ( ! function_exists( 'siqo_payment_mark_external' ) ) {
	/**
	 * Segna il pagamento come incassato fuori da Quick Order.
	 *
	 * Non emette nulla: spegne esplicitamente l'interruttore fiscale, così
	 * anche un router già agganciato allo stato dell'ordine non accoda un
	 * documento, e registra il riferimento per la gestione.
	 *
	 * @param WC_Order $order Ordine.
	 * @return void
	 */
	function siqo_payment_mark_external( $order ) {
		if ( ! $order instanceof WC_Order || (int) $order->get_id() <= 0 ) {
			return;
		}

		if ( class_exists( 'SIQO_Fiscal_Router' ) && method_exists( 'SIQO_Fiscal_Router', 'set_emit_flag' ) ) {
			SIQO_Fiscal_Router::set_emit_flag( (int) $order->get_id(), false );
		}

		$order->update_meta_data( '_siqo_paid_external', 1 );
		$order->save_meta_data();
	}
}

if ( ! function_exists( 'siqo_parse_decimal' ) ) {
	/**
	 * Legge un numero con la semantica decimale di WooCommerce.
	 *
	 * Il separatore decimale e quello delle migliaia sono impostazioni del
	 * negozio: `str_replace( ',', '.', ... )` andava bene finche' arrivavano
	 * float interni, ma su un totale grezzo "1.234,50" produceva 1,23.
	 *
	 * @param mixed $value Valore da leggere.
	 * @return float
	 */
	function siqo_parse_decimal( $value ) {
		if ( is_float( $value ) || is_int( $value ) ) {
			return (float) $value;
		}

		if ( function_exists( 'wc_format_decimal' ) ) {
			return (float) wc_format_decimal( (string) $value );
		}

		return (float) str_replace( ',', '.', (string) $value );
	}
}

if ( ! function_exists( 'siqo_pay_tenders_default_state' ) ) {
	/**
	 * Stato iniziale del blocco "Strumenti di pagamento" per un tavolo.
	 *
	 * Il pannello e' uno solo per tutta la pagina: senza questo stato, la
	 * ripartizione del tavolo precedente resterebbe nelle righe. Lo stato e'
	 * deciso qui, una volta, e il JavaScript lo applica quando apre il
	 * pannello (unica sorgente, niente due reset che divergono).
	 *
	 * Sempre una sola riga `elettronico` con importo vuoto (lo riempie il
	 * totale del tavolo) e casella fiscale spuntata, il default documentato.
	 *
	 * @param int|string $table_id Tavolo che si sta pagando.
	 * @return array ['table_id' => string, 'tenders' => array, 'emit_fiscal' => bool]
	 */
	function siqo_pay_tenders_default_state( $table_id = 0 ) {
		return array(
			'table_id'    => (string) $table_id,
			'tenders'     => array(
				array(
					'type'   => 'elettronico',
					'amount' => '',
					'note'   => '',
				),
			),
			'emit_fiscal' => true,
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
	 * La somma deve sempre quadrare con il conto entro un centesimo: non
	 * esiste un "salta il controllo". Senza un totale atteso la ripartizione
	 * non e' verificabile e viene rifiutata, perche' accettarla vorrebbe dire
	 * dichiarare strumenti che nessuno ha confrontato col conto. Un conto a
	 * zero senza strumenti e' valido: e' un ordine di cortesia.
	 *
	 * @param array|string|null $raw   Righe o JSON.
	 * @param float|string      $total Totale mostrato all'operatore (obbligatorio).
	 * @return array ['ok' => bool, 'tenders' => array, 'message' => string]
	 */
	function siqo_normalize_tenders( $raw, $total ) {
		if ( null === $total || '' === $total ) {
			return array(
				'ok'      => false,
				'tenders' => array(),
				'message' => __( 'Ricarica il pannello di pagamento: manca il totale del conto e non posso verificare la ripartizione.', 'studio-immens-quick-order' ),
			);
		}

		$expected = round( siqo_parse_decimal( $total ), 2 );
		$rows     = $raw;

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

		if ( empty( $tenders ) ) {
			if ( abs( $expected ) < 0.01 ) {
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

if ( ! function_exists( 'siqo_payment_boot' ) ) {
	/**
	 * Decide cosa fare con la ripartizione prima di creare l'ordine.
	 *
	 * Un client con il vecchio JavaScript non manda affatto `tenders`: per
	 * lui non c'e' nessuna ripartizione da verificare e il pagamento deve
	 * proseguire come prima di questa funzione. Se invece il campo c'e' ma e'
	 * vuoto, l'operatore ha provato a compilarlo e non ha messo nulla: e' un
	 * errore, non un'assenza.
	 *
	 * Non scrive nulla: restituisce la decisione, e il chiamante la applica.
	 *
	 * @param array $post Dati della richiesta (tipicamente `$_POST`).
	 * @return array ['ok' => bool, 'error' => string, 'context' => array|null]
	 */
	function siqo_payment_boot( $post ) {
		$result = array(
			'ok'      => true,
			'error'   => '',
			'context' => null,
		);

		if ( ! is_array( $post ) || ! array_key_exists( 'tenders', $post ) ) {
			// Client precedente: nessuna ripartizione dichiarata, nessun contesto.
			return $result;
		}

		$total = null;
		foreach ( array( 'siqo_pay_total', 'table_total' ) as $field ) {
			if ( ! isset( $post[ $field ] ) ) {
				continue;
			}
			$raw = trim( (string) wp_unslash( $post[ $field ] ) );
			if ( '' === $raw ) {
				continue;
			}
			$total = siqo_parse_decimal( $raw );
			break;
		}

		$check = siqo_normalize_tenders( wp_unslash( $post['tenders'] ), $total );
		if ( empty( $check['ok'] ) ) {
			$result['ok']    = false;
			$result['error'] = (string) $check['message'];

			return $result;
		}

		$context = array( 'tenders' => $check['tenders'] );
		if ( array_key_exists( 'emit_fiscal', $post ) ) {
			$context['emit_fiscal'] = '1' === (string) sanitize_text_field( (string) wp_unslash( $post['emit_fiscal'] ) );
		}

		$result['context'] = $context;

		return $result;
	}
}

if ( ! function_exists( 'siqo_payment_warning' ) ) {
	/**
	 * Avviso di pagamento da mostrare, registrato nel contesto della richiesta.
	 *
	 * La risposta AJAX legge qui: cosi' il testo mostrato e quello salvato
	 * nella nota dell'ordine sono per costruzione lo stesso.
	 *
	 * @return string Vuoto quando non c'e' nulla da segnalare.
	 */
	function siqo_payment_warning() {
		$context = siqo_payment_context();

		if ( is_array( $context ) && ! empty( $context['warning'] ) ) {
			return (string) $context['warning'];
		}

		return '';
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
	 * documento assente. In caso di divergenza la si lascia fuori, si scrive
	 * l'avviso nel contesto della richiesta (cosi' il pannello lo mostra) e
	 * lo stesso testo resta come nota dell'ordine.
	 *
	 * @param WC_Order|null $order   Ordine.
	 * @param array|null    $context Contesto; se null si usa quello della richiesta.
	 * @return array ['tenders_saved' => bool, 'emit_written' => bool, 'warning' => string, 'message' => string]
	 */
	function siqo_apply_payment_intent( $order, $context = null ) {
		$result = array(
			'tenders_saved' => false,
			'emit_written'  => false,
			'warning'       => '',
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
			$rows  = $context['tenders'];
			$check = siqo_normalize_tenders( $rows, (float) $order->get_total() );

			if ( $check['ok'] ) {
				if ( ! empty( $check['tenders'] ) ) {
					$order->update_meta_data( '_siqo_tenders', $check['tenders'] );
					$order->save_meta_data();
					$result['tenders_saved'] = true;
				}
			} else {
				if ( is_string( $rows ) ) {
					$decoded = json_decode( $rows, true );
					$rows    = is_array( $decoded ) ? $decoded : array();
				}

				$sum = 0.0;
				foreach ( (array) $rows as $tender ) {
					if ( is_array( $tender ) && isset( $tender['amount'] ) ) {
						$sum += (float) str_replace( ',', '.', (string) $tender['amount'] );
					}
				}

				$warning = sprintf(
					/* translators: 1: sum of the instruments, 2: order total. */
					__( 'Gli strumenti di pagamento sommano %1$s ma l\'ordine vale %2$s: la ripartizione non è stata salvata e il documento fiscale dichiarerà un unico strumento elettronico.', 'studio-immens-quick-order' ),
					siqo_format_tender_amount( round( $sum, 2 ) ),
					siqo_format_tender_amount( (float) $order->get_total() )
				);

				$result['warning'] = $warning;
				$result['message'] = $check['message'];

				// Seconda traccia, la stessa: chi apre l'ordine legge il perche'.
				$order->add_order_note( $warning );

				/*
				 * Il pannello legge la risposta HTTP, non l'oggetto ordine: la
				 * divergenza va scritta nel contesto della richiesta, oppure
				 * l'operatore non la vede mai.
				 */
				$stored = siqo_payment_context();
				if ( ! is_array( $stored ) ) {
					$stored = $context;
				}
				$stored['warning'] = $warning;
				siqo_payment_context( $stored );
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
