<?php
$_SERVER['HTTP_HOST'] = 'localhost:10004';
require 'C:/Users/mauro/Local Sites/sviluppo-locale/app/public/wp-load.php';

function u_assert( $c, $m ) { echo ( $c ? 'ok - ' : 'FAIL - ' ) . $m . "\n"; if ( ! $c ) { exit( 1 ); } }

global $wpdb;
foreach ( array( 'ZZ Unmerge A', 'ZZ Unmerge B' ) as $title ) {
	$old = get_posts( array( 'post_type' => 'siqo_tables', 'title' => $title, 'numberposts' => 1, 'post_status' => 'any' ) );
	foreach ( $old as $p ) { wp_delete_post( $p->ID, true ); }
}

$product = new WC_Product_Simple(); $product->set_name( 'ZZ Unmerge Pizza' ); $product->set_regular_price( '10' ); $product->set_status( 'publish' ); $pid = $product->save();
$a = wp_insert_post( array( 'post_type' => 'siqo_tables', 'post_status' => 'publish', 'post_title' => 'ZZ Unmerge A' ) );
$b = wp_insert_post( array( 'post_type' => 'siqo_tables', 'post_status' => 'publish', 'post_title' => 'ZZ Unmerge B' ) );

$order = wc_create_order();
$order->add_product( wc_get_product( $pid ), 1 );
$order->update_meta_data( 'Table_cpt', 'ZZ Unmerge A' );
$order->calculate_totals();
$order->save();

SIQO_Table_Sessions::open( $a );
SIQO_Table_Sessions::open( $b );
SIQO_update_meta( 'status_table_' . $a, 1, 'table_status' );
SIQO_update_meta( 'status_table_' . $b, 1, 'table_status' );
SIQOP_update_table_from_table_id( $a, array( 'table_number' => $a, 'table_id' => $a, 'orders' => wp_json_encode( array( $order->get_id() ) ), 'siqo_table_status' => 1, 'totals' => (string) $order->get_total() ), true );
SIQOP_update_table_from_table_id( $b, array( 'table_number' => $b, 'table_id' => $b, 'orders' => '[]', 'siqo_table_status' => 1, 'totals' => '0' ), true );

$merged = SIQO_Table_Ops::merge( $b, $a );
u_assert( ! is_wp_error( $merged ), 'tables merge for the test' );
u_assert( (int) get_post_meta( $b, '_siqo_merged_into', true ) === $a, 'secondary points to primary' );

$result = SIQO_Table_Ops::unmerge( $b );
u_assert( ! is_wp_error( $result ), 'secondary unmerge succeeds' );
u_assert( '' === (string) get_post_meta( $b, '_siqo_merged_into', true ), 'secondary merge flag removed' );
u_assert( (int) SIQO_get_meta( 'status_table_' . $b ) === 0, 'secondary is free after unmerge' );
u_assert( (int) SIQO_get_meta( 'status_table_' . $a ) === 1, 'primary stays occupied' );
$order = wc_get_order( $order->get_id() );
u_assert( 'ZZ Unmerge A' === (string) $order->get_meta( 'Table_cpt' ), 'orders stay on primary' );

SIQO_Table_Sessions::open( $b );
SIQO_update_meta( 'status_table_' . $b, 1, 'table_status' );
SIQO_Table_Ops::merge( $b, $a );
$result = SIQO_Table_Ops::unmerge( $a );
u_assert( ! is_wp_error( $result ), 'primary unmerge succeeds' );
u_assert( '' === (string) get_post_meta( $b, '_siqo_merged_into', true ), 'child flag removed from primary' );

$order->delete( true );
wp_delete_post( $pid, true );
foreach ( array( $a, $b ) as $tid ) {
	$wpdb->delete( $wpdb->prefix . 'siqo_table_payments', array( 'table_id' => $tid ), array( '%d' ) );
	$wpdb->delete( $wpdb->prefix . 'siqo_table_sessions', array( 'table_id' => $tid ), array( '%d' ) );
	$wpdb->delete( $wpdb->prefix . 'siqo_tables', array( 'table_id' => (string) $tid ), array( '%s' ) );
	$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $tid ), array( '%s' ) );
	delete_post_meta( $tid, '_siqo_merged_into' );
	wp_delete_post( $tid, true );
}
