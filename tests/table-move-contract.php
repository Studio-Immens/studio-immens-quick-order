<?php
$_SERVER['HTTP_HOST'] = 'localhost:10004';
require dirname( __DIR__, 4 ) . '/wp-load.php';

function siqo_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "ok - {$message}\n";
}

global $wpdb;

$source_id = wp_insert_post(
	array(
		'post_type'   => 'siqo_tables',
		'post_status' => 'publish',
		'post_title'  => 'Test Move A',
	)
);
$target_id = wp_insert_post(
	array(
		'post_type'   => 'siqo_tables',
		'post_status' => 'publish',
		'post_title'  => 'Test Move B',
	)
);

$order = wc_create_order();
$order->set_total( 10 );
$order->update_meta_data( 'Table_cpt', 'Test Move A' );
$order->save();

$has_legacy = (bool) $wpdb->get_var(
	$wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'siqo_tables' )
);

if ( $has_legacy ) {
	SIQOP_insert_table(
		array(
			'table_id'          => $source_id,
			'table_number'      => 'Test Move A',
			'orders'            => array( $order->get_id() ),
			'siqo_table_status' => 1,
		)
	);
}

$opened = SIQO_Table_Sessions::open( $source_id );
siqo_assert( ! is_wp_error( $opened ), 'source session opens' );
$session_id = (int) $opened['session']->id;

SIQO_update_meta( 'status_table_' . $source_id, 1, 'table_status' );
SIQO_update_meta( 'status_table_' . $target_id, 0, 'table_status' );
wp_cache_flush();

$result = SIQO_Table_Ops::move( $source_id, $target_id );
siqo_assert( true === $result, 'move returns true' );

$target_row = null;
if ( $has_legacy ) {
	$target_row = SIQOP_get_table_by_table_id_last( $target_id );
	siqo_assert( null !== $target_row, 'target table has an active row' );
	siqo_assert( null === SIQOP_get_table_by_table_id_last( $source_id ), 'source table has no active row' );
}

$order = wc_get_order( $order->get_id() );
siqo_assert( 'Test Move B' === (string) $order->get_meta( 'Table_cpt' ), 'order follows the target table' );

$session = SIQO_Table_Sessions::get( $session_id );
siqo_assert( $target_id === (int) $session->table_id, 'session follows the target table' );

wp_cache_flush();
siqo_assert( '0' === (string) SIQO_get_meta( 'status_table_' . $source_id ), 'source table is free' );
siqo_assert( '1' === (string) SIQO_get_meta( 'status_table_' . $target_id ), 'target table is occupied' );

if ( $target_row ) {
	SIQOP_delete_table_by_id( (int) $target_row->id );
}
$wpdb->delete( SIQO_Table_Sessions::table_name(), array( 'id' => $session_id ), array( '%d' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $source_id ), array( '%s' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $target_id ), array( '%s' ) );
$order->delete( true );
wp_delete_post( $source_id, true );
wp_delete_post( $target_id, true );
