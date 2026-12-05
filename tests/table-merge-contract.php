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

$source_id = wp_insert_post( array( 'post_type' => 'siqo_tables', 'post_status' => 'publish', 'post_title' => 'Test Merge A' ) );
$target_id = wp_insert_post( array( 'post_type' => 'siqo_tables', 'post_status' => 'publish', 'post_title' => 'Test Merge B' ) );

$source_order = wc_create_order();
$source_order->set_total( 20 );
$source_order->update_meta_data( 'Table_cpt', 'Test Merge A' );
$source_order->save();

$target_order = wc_create_order();
$target_order->set_total( 10 );
$target_order->update_meta_data( 'Table_cpt', 'Test Merge B' );
$target_order->save();

SIQOP_insert_table( array( 'table_id' => $source_id, 'table_number' => 'Test Merge A', 'orders' => array( $source_order->get_id() ), 'siqo_table_status' => 1, 'totals' => '20' ) );
SIQOP_insert_table( array( 'table_id' => $target_id, 'table_number' => 'Test Merge B', 'orders' => array( $target_order->get_id() ), 'siqo_table_status' => 1, 'totals' => '10' ) );

$source_session = SIQO_Table_Sessions::open( $source_id );
$target_session = SIQO_Table_Sessions::open( $target_id );
$source_session_id = (int) $source_session['session']->id;
$target_session_id = (int) $target_session['session']->id;

$wpdb->update( SIQO_Table_Sessions::table_name(), array( 'orders_count' => 1, 'session_total' => 20 ), array( 'id' => $source_session_id ), array( '%d', '%f' ), array( '%d' ) );
$wpdb->update( SIQO_Table_Sessions::table_name(), array( 'orders_count' => 1, 'session_total' => 10 ), array( 'id' => $target_session_id ), array( '%d', '%f' ), array( '%d' ) );

SIQO_update_meta( 'status_table_' . $source_id, 1, 'table_status' );
SIQO_update_meta( 'status_table_' . $target_id, 1, 'table_status' );
wp_cache_flush();

$result = SIQO_Table_Ops::merge( $source_id, $target_id );
siqo_assert( true === $result, 'merge returns true' );

$source_order = wc_get_order( $source_order->get_id() );
siqo_assert( 'Test Merge B' === (string) $source_order->get_meta( 'Table_cpt' ), 'source order follows the primary table' );

$target_row = SIQOP_get_table_by_table_id_last( $target_id );
$target_orders = json_decode( (string) $target_row->orders, true );
siqo_assert( in_array( $source_order->get_id(), $target_orders, true ) && in_array( $target_order->get_id(), $target_orders, true ), 'primary legacy row contains both orders' );

$source_row = null;
foreach ( $wpdb->get_results( 'SELECT * FROM ' . $wpdb->prefix . 'siqo_tables WHERE table_id = ' . (int) $source_id ) as $row ) {
	$source_row = $row;
}
siqo_assert( $source_row && '10' === (string) $source_row->status, 'source legacy row is closed' );

$target_session = SIQO_Table_Sessions::get( $target_session_id );
siqo_assert( 2 === (int) $target_session->orders_count && 30.0 === (float) $target_session->session_total, 'target session sums orders and total' );

$source_session = SIQO_Table_Sessions::get( $source_session_id );
siqo_assert( 'closed' === (string) $source_session->status, 'source session is closed' );

siqo_assert( (int) $target_id === (int) get_post_meta( $source_id, '_siqo_merged_into', true ), 'source table points to primary' );

wp_cache_flush();
siqo_assert( '1' === (string) SIQO_get_meta( 'status_table_' . $target_id ), 'primary table is occupied' );
siqo_assert( '1' === (string) SIQO_get_meta( 'status_table_' . $source_id ), 'secondary table stays occupied' );

$wpdb->delete( $wpdb->prefix . 'siqo_tables', array( 'table_id' => (string) $source_id ), array( '%s' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_tables', array( 'table_id' => (string) $target_id ), array( '%s' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_table_sessions', array( 'id' => $source_session_id ), array( '%d' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_table_sessions', array( 'id' => $target_session_id ), array( '%d' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $source_id ), array( '%s' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $target_id ), array( '%s' ) );
$source_order->delete( true );
$target_order->delete( true );
wp_delete_post( $source_id, true );
wp_delete_post( $target_id, true );
