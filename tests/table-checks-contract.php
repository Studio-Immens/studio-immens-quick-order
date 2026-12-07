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
$title = 'ZZ Checks ' . wp_generate_password( 6, false );
$created = array( 'table' => 0, 'order' => 0, 'products' => array() );

register_shutdown_function(
	function () use ( &$created, $title ) {
		global $wpdb;
		if ( $created['order'] ) {
			$order = wc_get_order( $created['order'] );
			if ( $order ) { $order->delete( true ); }
		}
		foreach ( $created['products'] as $pid ) { wp_delete_post( $pid, true ); }
		if ( $created['table'] ) {
			$tid = $created['table'];
			$wpdb->delete( $wpdb->prefix . 'siqo_table_payments', array( 'table_id' => $tid ), array( '%d' ) );
			$wpdb->delete( $wpdb->prefix . 'siqo_table_sessions', array( 'table_id' => $tid ), array( '%d' ) );
			$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $tid ), array( '%s' ) );
			delete_post_meta( $tid, '_siqo_checks' );
			delete_post_meta( $tid, '_siqo_check_customers' );
			delete_post_meta( $tid, '_siqo_check_allocations' );
			wp_delete_post( $tid, true );
		}
	}
);

$table_id = wp_insert_post( array( 'post_type' => 'siqo_tables', 'post_status' => 'publish', 'post_title' => $title ) );
$created['table'] = $table_id;

$p1 = new WC_Product_Simple(); $p1->set_name( 'ZZ Checks A' ); $p1->set_regular_price( '10' ); $p1->set_status( 'publish' ); $p1_id = $p1->save();
$p2 = new WC_Product_Simple(); $p2->set_name( 'ZZ Checks B' ); $p2->set_regular_price( '20' ); $p2->set_status( 'publish' ); $p2_id = $p2->save();
$created['products'] = array( $p1_id, $p2_id );

$order = wc_create_order();
$order->add_product( wc_get_product( $p1_id ), 1 );
$order->add_product( wc_get_product( $p2_id ), 1 );
$order->update_meta_data( 'Table_cpt', $title );
$order->calculate_totals();
$order->save();
$created['order'] = $order->get_id();

$order = wc_get_order( $order->get_id() );
$item2 = 0;
foreach ( $order->get_items() as $item_id => $item ) {
	if ( (int) $item->get_product_id() === $p2_id ) { $item2 = (int) $item_id; }
}

$state = SIQO_Table_Billing::create_check( $table_id, 'Marco', array( 'user_id' => 1 ) );
siqo_assert( ! is_wp_error( $state ), 'check Marco created' );
siqo_assert( 2 === count( $state['checks'] ), 'two checks exist' );
$marco = end( $state['checks'] );
siqo_assert( 'Marco' === $marco['label'] && 1 === (int) $marco['customer']['user_id'], 'Marco has the real customer' );

$state = SIQO_Table_Billing::create_check( $table_id, 'Giulia', array( 'name' => 'Giulia' ) );
siqo_assert( 3 === count( $state['checks'] ), 'third check created' );
$giulia = end( $state['checks'] );
siqo_assert( ! empty( $giulia['customer']['guest'] ), 'Giulia is a guest customer' );

$state = SIQO_Table_Billing::assign_items( $table_id, array( $item2 ), '', 2 );
siqo_assert( ! is_wp_error( $state ), 'item assigned to Marco' );
$totals = array();
foreach ( $state['checks'] as $check ) { $totals[ (int) $check['id'] ] = (float) $check['total']; }
siqo_assert( 10.0 === $totals[1] && 20.0 === $totals[2], 'checks have 10 and 20' );

$state = SIQO_Table_Billing::allocate( $table_id, 1, array( 3 ), array( 5 ) );
siqo_assert( ! is_wp_error( $state ), 'allocation from table check to Giulia' );
$totals = array();
foreach ( $state['checks'] as $check ) { $totals[ (int) $check['id'] ] = (float) $check['total']; }
siqo_assert( 5.0 === $totals[1] && 5.0 === $totals[3], 'allocation moves 5 to Giulia' );
siqo_assert( 30.0 === (float) array_sum( $totals ), 'checks still sum to table total' );

$state = SIQO_Table_Billing::set_check_customer( $table_id, 3, array( 'name' => 'Giulia Rossi' ) );
siqo_assert( ! is_wp_error( $state ), 'customer updated' );
$giulia = null;
foreach ( $state['checks'] as $check ) {
	if ( 3 === (int) $check['id'] ) { $giulia = $check; }
}
siqo_assert( $giulia && 'Giulia Rossi' === $giulia['customer']['name'], 'guest name updated' );

$over = SIQO_Table_Billing::allocate( $table_id, 1, array( 3 ), array( 99 ) );
siqo_assert( is_wp_error( $over ), 'allocation over the source total is rejected' );
