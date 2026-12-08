<?php
/**
 * "Libera tavolo": archivia gli ordini aperti senza cancellarli.
 */
$_SERVER['HTTP_HOST'] = 'localhost:10004';
require dirname( __DIR__, 4 ) . '/wp-load.php';

function a( $c, $m ) {
	echo ( $c ? 'ok - ' : 'FAIL - ' ) . $m . "\n";
	if ( ! $c ) {
		exit( 1 );
	}
}

global $wpdb;

$title = 'ZZREL' . wp_generate_password( 5, false );
$t     = wp_insert_post(
	array(
		'post_type'   => 'siqo_tables',
		'post_status' => 'publish',
		'post_title'  => $title,
	)
);

$p = new WC_Product_Simple();
$p->set_name( 'ZZREL Product' );
$p->set_regular_price( '10' );
$p->set_status( 'publish' );
$p_id = $p->save();

$o = wc_create_order();
$o->add_product( wc_get_product( $p_id ), 1 );
$o->update_meta_data( 'Table_cpt', $title );
$o->calculate_totals();
$o->save();
$o = wc_get_order( $o->get_id() );

a( 1 === count( SIQO_Table_Billing::table_orders( $t ) ), 'ordine attivo sul tavolo' );
a( 10.0 === SIQO_Table_Billing::table_total( $t ), 'totale tavolo 10' );

$released = SIQO_Table_Billing::release_table_orders( $t );
a( 1 === count( $released ), 'un ordine archiviato' );

$o = wc_get_order( $o->get_id() );
a( (string) $t === (string) $o->get_meta( '_siqo_released_from_table' ), 'meta tavolo di origine' );
a( '' !== (string) $o->get_meta( '_siqo_released_at' ), 'meta data archiviazione' );
a( 'pending' === $o->get_status(), 'stato ordine non cancellato' );
a( 0 === count( SIQO_Table_Billing::table_orders( $t ) ), 'nessun ordine attivo dopo il rilascio' );
a( 0.0 === SIQO_Table_Billing::table_total( $t ), 'totale tavolo azzerato' );
a( 0 === count( SIQO_Table_Billing::release_table_orders( $t ) ), 'secondo rilascio non duplica' );

if ( class_exists( 'SIQO_Audit' ) ) {
	$row = $wpdb->get_row(
		$wpdb->prepare(
			'SELECT * FROM ' . SIQO_Audit::table() . ' WHERE action = %s AND object_id = %d ORDER BY id DESC LIMIT 1',
			'table_orders_archived',
			$t
		)
	);
	a( $row && false !== strpos( (string) $row->details, (string) $o->get_id() ), 'audit log scritto' );
}

$o->delete( true );
wp_delete_post( $p_id, true );
$wpdb->delete( $wpdb->prefix . 'siqo_table_payments', array( 'table_id' => $t ), array( '%d' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_table_sessions', array( 'table_id' => $t ), array( '%d' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $t ), array( '%s' ) );
wp_delete_post( $t, true );

echo "done\n";
