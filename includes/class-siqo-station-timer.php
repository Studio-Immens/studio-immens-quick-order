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
		$warn    = max( 1, min( 240, absint( $warn ) ) );
		$late    = max( $warn, min( 480, absint( $late ) ) );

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
}

SIQO_Station_Timer::init();
