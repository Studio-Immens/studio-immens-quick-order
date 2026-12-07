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
$title = 'ZZ Children ' . wp_generate_password( 6, false );
$created = array( 'table' => 0, 'order' => 0, 'products' => array() );

register_shutdown_function(
	function () use ( &$created, $title ) {
		global $wpdb;
		if ( $created['table'] ) {
			$children = get_posts( array( 'post_type' => 'shop_order', 'numberposts' => -1, 'post_status' => 'any', 'meta_key' => '_siqo_table_id', 'meta_value' => $created['table'] ) );
			foreach ( $children as $child ) { wp_delete_post( $child->ID, true ); }
		}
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
			delete_post_meta( $tid, '_siqo_child_orders' );
			wp_delete_post( $tid, true );
		}
	}
);

$table_id = wp_insert_post( array( 'post_type' => 'siqo_tables', 'post_status' => 'publish', 'post_title' => $title ) );
$created['table'] = $table_id;

$p1 = new WC_Product_Simple(); $p1->set_name( 'ZZ Child A' ); $p1->set_regular_price( '10' ); $p1->set_status( 'publish' ); $p1_id = $p1->save();
$p2 = new WC_Product_Simple(); $p2->set_name( 'ZZ Child B' ); $p2->set_regular_price( '20' ); $p2->set_status( 'publish' ); $p2_id = $p2->save();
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
siqo_assert( ! is_wp_error( $state ), 'second check created' );
$state = SIQO_Table_Billing::assign_items( $table_id, array( $item2 ), '', 2 );
siqo_assert( ! is_wp_error( $state ), 'item assigned to Marco' );

$state = SIQO_Table_Billing::add_payment( $table_id, '10', 'contante', '', 1 );
siqo_assert( ! is_wp_error( $state ) && ! $state['closed'], 'first check paid' );
$state = SIQO_Table_Billing::add_payment( $table_id, '20', 'carta', '', 2 );
siqo_assert( ! is_wp_error( $state ) && $state['closed'], 'second check closes the table' );

$children = wc_get_orders(
	array(
		'limit'      => -1,
		'status'     => array( 'completed' ),
		'meta_key'   => '_siqo_table_id',
		'meta_value' => $table_id,
		'return'     => 'objects',
	)
);
siqo_assert( 2 === count( $children ), 'two child orders created' );
$totals = array();
$names = array();
foreach ( $children as $child ) {
	$totals[] = (float) $child->get_total();
	$names[] = $child->get_billing_first_name();
}
sort( $totals );
siqo_assert( 10.0 === $totals[0] && 20.0 === $totals[1], 'child totals are 10 and 20' );
$user = get_userdata( 1 );
siqo_assert( $user && in_array( $user->display_name, $names, true ), 'child order has the check customer' );

$source = wc_get_order( $created['order'] );
siqo_assert( 1 === (int) $source->get_meta( '_siqo_paid_by_order' ), 'source order is excluded from reports' );
