<?php
/**
 * Registro attività del plugin.
 *
 * Tabella dedicata invece dei post meta: le azioni importanti (tavolo
 * liberato, ordini archiviati, rettifiche) devono restare consultabili
 * senza gonfiare gli ordini e senza dipendere da WooCommerce.
 *
 * @package Studio_Immens_Quick_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SIQO_Audit
 */
class SIQO_Audit {

	const DB_VERSION = '1.0.0';
	const OPTION     = 'siqo_audit_db_version';

	/**
	 * Nome tabella.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'siqo_audit_log';
	}

	/**
	 * Crea la tabella se serve.
	 *
	 * @return void
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION === (string) get_option( self::OPTION, '' ) ) {
			return;
		}
		self::install();
	}

	/**
	 * Installazione idempotente.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			action varchar(64) NOT NULL DEFAULT '',
			object_type varchar(32) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			details longtext NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY action (action),
			KEY object_ref (object_type, object_id)
		) {$charset};";

		dbDelta( $sql );
		update_option( self::OPTION, self::DB_VERSION, false );
	}

	/**
	 * Scrive una riga di audit.
	 *
	 * @param string $action      Azione (es. table_released).
	 * @param string $object_type Tipo oggetto (table, order, ...).
	 * @param int    $object_id   ID oggetto.
	 * @param array  $details     Dettagli aggiuntivi.
	 * @return int
	 */
	public static function log( $action, $object_type = '', $object_id = 0, $details = array() ) {
		global $wpdb;

		self::maybe_install();

		$wpdb->insert(
			self::table(),
			array(
				'created_at'  => current_time( 'mysql' ),
				'user_id'     => get_current_user_id(),
				'action'      => sanitize_key( $action ),
				'object_type' => sanitize_key( $object_type ),
				'object_id'   => absint( $object_id ),
				'details'     => wp_json_encode( $details ),
			),
			array( '%s', '%d', '%s', '%s', '%d', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Ultime righe di audit.
	 *
	 * @param int    $limit Numero righe.
	 * @param string $action Filtro azione opzionale.
	 * @return array
	 */
	public static function recent( $limit = 50, $action = '' ) {
		global $wpdb;

		$limit = max( 1, min( 500, absint( $limit ) ) );
		if ( '' !== $action ) {
			return $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM ' . self::table() . ' WHERE action = %s ORDER BY id DESC LIMIT %d',
					sanitize_key( $action ),
					$limit
				)
			);
		}

		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' ORDER BY id DESC LIMIT %d', $limit )
		);
	}
}
