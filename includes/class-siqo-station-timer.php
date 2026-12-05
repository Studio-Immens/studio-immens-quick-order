<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Timer opzionale per le righe dei reparti.
 *
 * Le impostazioni sono globali (on/off e due soglie). I tempi sono salvati
 * per ordine e per reparto in `_siqo_station_times`, così ogni reparto ha il
 * proprio conteggio e il timer si ferma quando quel reparto è pronto.
 */
class SIQO_Station_Timer {

	const META_KEY    = '_siqo_station_times';
	const OPT_ENABLED = 'siqo_station_timer_enabled';
	const OPT_WARN    = 'siqo_station_timer_warn';
	const OPT_LATE    = 'siqo_station_timer_late';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'handle_save' ), 5 );
	}

	/**
	 * Impostazioni normalizzate.
	 *
	 * @return array{enabled:bool,warn:int,late:int}
	 */
	public static function settings() {
		return self::normalize(
			get_option( self::OPT_ENABLED, 'no' ),
			get_option( self::OPT_WARN, 10 ),
			get_option( self::OPT_LATE, 20 )
		);
	}

	/**
	 * Normalizza i valori in ingresso.
	 *
	 * @param mixed $enabled yes/no o equivalente.
	 * @param mixed $warn    Minuti di attenzione.
	 * @param mixed $late    Minuti di ritardo.
	 * @return array{enabled:bool,warn:int,late:int}
	 */
	public static function normalize( $enabled, $warn, $late ) {
		$enabled = in_array( $enabled, array( 'yes', '1', 1, true ), true );
		$warn    = ( is_scalar( $warn ) && '' !== (string) $warn ) ? absint( $warn ) : 10;
		$late    = ( is_scalar( $late ) && '' !== (string) $late ) ? absint( $late ) : 20;
		$warn    = max( 1, min( 240, $warn ) );
		$late    = max( $warn, min( 480, $late ) );

		return array(
			'enabled' => $enabled,
			'warn'    => $warn,
			'late'    => $late,
		);
	}

	/**
	 * Salva le impostazioni dal form della sezione Catalogo.
	 *
	 * Gira prima del handler generale, che si occupa del redirect.
	 */
	public static function handle_save() {
		if ( empty( $_POST['_siqo_management_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['_siqo_management_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'siqo_management_settings' ) ) {
			return;
		}

		$action = isset( $_POST['siqo_management_action'] ) ? sanitize_key( wp_unslash( $_POST['siqo_management_action'] ) ) : '';
		if ( 'save' !== $action ) {
			return;
		}

		$section = isset( $_POST['siqo_management_section'] ) ? sanitize_key( wp_unslash( $_POST['siqo_management_section'] ) ) : '';
		if ( 'catalog' !== $section ) {
			return;
		}

		if ( ! class_exists( 'SIQO_Management' ) || ! SIQO_Management::can( 'manage_settings' ) ) {
			return;
		}

		$settings = self::normalize(
			isset( $_POST['siqo_station_timer_enabled'] ) ? 'yes' : 'no',
			isset( $_POST['siqo_station_timer_warn'] ) ? wp_unslash( $_POST['siqo_station_timer_warn'] ) : 10,
			isset( $_POST['siqo_station_timer_late'] ) ? wp_unslash( $_POST['siqo_station_timer_late'] ) : 20
		);

		update_option( self::OPT_ENABLED, $settings['enabled'] ? 'yes' : 'no' );
		update_option( self::OPT_WARN, $settings['warn'] );
		update_option( self::OPT_LATE, $settings['late'] );
	}

	/**
	 * Registra il momento in cui un reparto entra in uno stato.
	 *
	 * Non salva: il chiamante ha già una save_meta_data() nel flusso.
	 *
	 * @param WC_Order $order   Ordine.
	 * @param string   $station Slug del reparto.
	 * @param string   $status  Stato raggiunto.
	 * @return void
	 */
	public static function record_time( $order, $station, $status ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$station = sanitize_key( $station );
		$status  = sanitize_key( $status );

		if ( '' === $station || '' === $status ) {
			return;
		}

		$times = $order->get_meta( self::META_KEY );
		if ( ! is_array( $times ) ) {
			$times = array();
		}
		if ( ! isset( $times[ $station ] ) || ! is_array( $times[ $station ] ) ) {
			$times[ $station ] = array();
		}

		$times[ $station ][ $status ] = time();

		$order->update_meta_data( self::META_KEY, $times );
	}

	/**
	 * Finestra temporale del timer per un reparto.
	 *
	 * @param WC_Order $order   Ordine.
	 * @param string   $station Slug del reparto.
	 * @param string   $state   Stato del reparto.
	 * @return array{start:int,end:int}|null
	 */
	public static function window( $order, $station, $state ) {
		if ( ! $order instanceof WC_Order ) {
			return null;
		}

		$created = $order->get_date_created();
		$start   = $created ? (int) $created->getTimestamp() : 0;

		if ( $start <= 0 ) {
			return null;
		}

		$station = sanitize_key( $station );
		$state   = sanitize_key( $state );
		$end     = 0;

		if ( in_array( $state, array( 'ready', 'served' ), true ) ) {
			$times         = $order->get_meta( self::META_KEY );
			$station_times = ( is_array( $times ) && isset( $times[ $station ] ) && is_array( $times[ $station ] ) ) ? $times[ $station ] : array();

			if ( 'ready' === $state ) {
				$end = isset( $station_times['ready'] ) ? (int) $station_times['ready'] : 0;
			} else {
				$end = isset( $station_times['served'] ) ? (int) $station_times['served'] : ( isset( $station_times['ready'] ) ? (int) $station_times['ready'] : 0 );
			}

			if ( $end <= 0 ) {
				return null;
			}
		}

		return array(
			'start' => $start,
			'end'   => $end,
		);
	}

	/**
	 * Markup del timer.
	 *
	 * @param int $start Timestamp di inizio.
	 * @param int $end   Timestamp di fine, 0 se ancora attivo.
	 * @param int $warn  Minuti di attenzione.
	 * @param int $late  Minuti di ritardo.
	 * @return string
	 */
	public static function markup( $start, $end, $warn, $late ) {
		$start = (int) $start;
		$end   = max( 0, (int) $end );
		$warn  = max( 1, (int) $warn );
		$late  = max( $warn, (int) $late );

		if ( $start <= 0 ) {
			return '';
		}

		$elapsed = max( 0, ( $end > 0 ? $end : time() ) - $start );
		$minutes = (int) floor( $elapsed / 60 );

		if ( $minutes < 60 ) {
			$label = $minutes . '′';
		} else {
			$hours = (int) floor( $minutes / 60 );
			$rest  = $minutes % 60;
			$label = $hours . 'h ' . str_pad( (string) $rest, 2, '0', STR_PAD_LEFT ) . '′';
		}

		$classes = 'siqo-order-station-timer';
		if ( $minutes >= $late ) {
			$classes .= ' is-late';
		} elseif ( $minutes >= $warn ) {
			$classes .= ' is-warn';
		}

		$aria = sprintf(
			/* translators: %d: elapsed minutes. */
			_n( '%d minuto trascorso', '%d minuti trascorsi', $minutes, 'studio-immens-quick-order' ),
			$minutes
		);

		return '<span class="' . esc_attr( $classes ) . '"'
			. ' data-station-timer'
			. ' data-timer-start="' . esc_attr( $start ) . '"'
			. ' data-timer-end="' . esc_attr( $end ) . '"'
			. ' data-timer-warn="' . esc_attr( $warn ) . '"'
			. ' data-timer-late="' . esc_attr( $late ) . '"'
			. ' aria-live="off"'
			. ' aria-label="' . esc_attr( $aria ) . '"'
			. ' title="' . esc_attr( $aria ) . '">'
			. esc_html( $label )
			. '</span>';
	}
}

SIQO_Station_Timer::init();
