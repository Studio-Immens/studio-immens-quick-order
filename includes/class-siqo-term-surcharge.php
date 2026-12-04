<?php
/**
 * Supplemento di prezzo per termine di tassonomia.
 *
 * Molti prodotti hanno attributi che costano di più: il latte di soia sul
 * caffè, un formato grande, un extra. Prima l'unico modo per esprimerlo era
 * scrivere `[0.10]` nella descrizione del termine: poco visibile e facile da
 * sbagliare. Qui il supplemento diventa un campo vero, salvato come term meta,
 * modificabile da Catalogo → Prodotti → Attributi (o → Tassonomie per le
 * opzioni rapide).
 *
 * Il valore viene letto dal pannello ordine e sommato al prezzo del prodotto
 * quando l'operatore sceglie quel termine.
 *
 * @package Studio_Immens_Quick_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SIQO_Term_Surcharge {

	/**
	 * Chiave del term meta che contiene il supplemento.
	 */
	const META_KEY = 'siqo_price_surcharge';

	/**
	 * Nonce per il salvataggio dei campi.
	 */
	const NONCE_ACTION = 'siqo_term_surcharge';
	const NONCE_FIELD  = 'siqo_term_surcharge_nonce';

	/**
	 * Registra gli hook sulle tassonomie interessate.
	 *
	 * Le tassonomie degli attributi WooCommerce (`pa_*`) esistono solo dopo
	 * l'inizializzazione di WooCommerce, quindi si aggancia a `init` in ritardo.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_hooks' ), 20 );
	}

	/**
	 * Aggiunge i campi a tutte le tassonomie supportate.
	 */
	public static function register_hooks() {
		foreach ( self::get_taxonomies() as $taxonomy ) {
			add_action( "{$taxonomy}_add_form_fields", array( __CLASS__, 'render_add_field' ) );
			add_action( "{$taxonomy}_edit_form_fields", array( __CLASS__, 'render_edit_field' ), 10, 2 );
			add_action( "created_{$taxonomy}", array( __CLASS__, 'save' ) );
			add_action( "edited_{$taxonomy}", array( __CLASS__, 'save' ) );
		}
	}

	/**
	 * Tassonomie che possono avere un supplemento.
	 *
	 * @return string[]
	 */
	public static function get_taxonomies() {
		$taxonomies = array( 'siqo_quick_options' );

		if ( function_exists( 'wc_get_attribute_taxonomies' ) && function_exists( 'wc_attribute_taxonomy_name' ) ) {
			foreach ( wc_get_attribute_taxonomies() as $attribute ) {
				$name = isset( $attribute->attribute_name ) ? $attribute->attribute_name : '';
				if ( '' !== $name ) {
					$taxonomies[] = wc_attribute_taxonomy_name( $name );
				}
			}
		}

		$taxonomies = array_unique( array_filter( $taxonomies ) );

		/**
		 * Permette di aggiungere altre tassonomie con supplemento.
		 *
		 * @param string[] $taxonomies Nomi delle tassonomie.
		 */
		return apply_filters( 'siqo_term_surcharge_taxonomies', $taxonomies );
	}

	/**
	 * Legge il supplemento di un termine.
	 *
	 * @param int $term_id ID del termine.
	 * @return float
	 */
	public static function get( $term_id ) {
		$value = get_term_meta( (int) $term_id, self::META_KEY, true );

		if ( '' === $value || null === $value || false === $value ) {
			return 0.0;
		}

		return round( (float) $value, 2 );
	}

	/**
	 * Normalizza il valore inviato dal form.
	 *
	 * @param mixed $raw Valore grezzo.
	 * @return string Valore pronto per il database (stringa vuota se assente).
	 */
	private static function sanitize_value( $raw ) {
		$raw = str_replace( ',', '.', (string) $raw );
		$raw = trim( $raw );

		if ( '' === $raw ) {
			return '';
		}

		if ( ! is_numeric( $raw ) ) {
			return '';
		}

		return (string) round( (float) $raw, 2 );
	}

	/**
	 * Campo nel form "aggiungi termine".
	 */
	public static function render_add_field() {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD, false );
		?>
		<div class="form-field siqo-term-surcharge">
			<label for="siqo_price_surcharge"><?php esc_html_e( 'Supplemento (€)', 'studio-immens-quick-order' ); ?></label>
			<input type="number" step="0.01" min="-9999" max="9999" name="siqo_price_surcharge" id="siqo_price_surcharge" value="">
			<p><?php esc_html_e( 'Importo aggiunto al prezzo del prodotto quando il cliente sceglie questa opzione. Es. 0,10 per il latte di soia.', 'studio-immens-quick-order' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Campo nel form "modifica termine".
	 *
	 * @param WP_Term $term Termine in modifica.
	 */
	public static function render_edit_field( $term ) {
		if ( ! $term instanceof WP_Term ) {
			return;
		}

		$value = self::get( $term->term_id );
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD, false );
		?>
		<tr class="form-field siqo-term-surcharge">
			<th scope="row">
				<label for="siqo_price_surcharge"><?php esc_html_e( 'Supplemento (€)', 'studio-immens-quick-order' ); ?></label>
			</th>
			<td>
				<input type="number" step="0.01" min="-9999" max="9999" name="siqo_price_surcharge" id="siqo_price_surcharge" value="<?php echo esc_attr( '' === $value ? '' : number_format( $value, 2, '.', '' ) ); ?>">
				<p class="description"><?php esc_html_e( 'Importo aggiunto al prezzo del prodotto quando il cliente sceglie questa opzione. Es. 0,10 per il latte di soia.', 'studio-immens-quick-order' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Salva il supplemento.
	 *
	 * @param int $term_id ID del termine.
	 */
	public static function save( $term_id ) {
		$term_id = (int) $term_id;
		if ( ! $term_id || ( ! current_user_can( 'manage_product_terms' ) && ! current_user_can( 'manage_categories' ) ) ) {
			return;
		}

		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! isset( $_POST['siqo_price_surcharge'] ) ) {
			return;
		}

		$value = self::sanitize_value( wp_unslash( $_POST['siqo_price_surcharge'] ) );

		if ( '' === $value ) {
			delete_term_meta( $term_id, self::META_KEY );
		} else {
			update_term_meta( $term_id, self::META_KEY, $value );
		}
	}

	/**
	 * Supplemento di un termine, con fallback sul vecchio formato `[0.10]`
	 * nella descrizione (per non perdere i dati già inseriti).
	 *
	 * @param WP_Term|null $term Termine.
	 * @return float
	 */
	public static function get_for_term( $term ) {
		if ( ! $term instanceof WP_Term ) {
			return 0.0;
		}

		$value = self::get( $term->term_id );
		if ( 0.0 !== $value ) {
			return $value;
		}

		if ( '' !== $term->description && preg_match( '/\[([0-9.,-]+)\]/', $term->description, $matches ) ) {
			return round( (float) str_replace( ',', '.', $matches[1] ), 2 );
		}

		return 0.0;
	}
}
