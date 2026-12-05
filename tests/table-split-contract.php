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

$p1 = new WC_Product_Simple();
$p1->set_name( 'Split Product 1' );
$p1->set_regular_price( '10' );
$p1->set_status( 'publish' );
$p1_id = $p1->save();

$p2 = new WC_Product_Simple();
$p2->set_name( 'Split Product 2' );
$p2->set_regular_price( '20' );
$p2->set_status( 'publish' );
$p2_id = $p2->save();

$table_id = wp_insert_post( array( 'post_type' => 'siqo_tables', 'post_status' => 'publish', 'post_title' => 'Test Split A' ) );

$o1 = wc_create_order();
$o1->add_product( wc_get_product( $p1_id ), 1 );
$o1->update_meta_data( 'Table_cpt', 'Test Split A' );
$o1->calculate_totals();
$o1->save();

$o2 = wc_create_order();
$o2->add_product( wc_get_product( $p2_id ), 1 );
$o2->update_meta_data( 'Table_cpt', 'Test Split A' );
$o2->calculate_totals();
$o2->save();

$o1 = wc_get_order( $o1->get_id() );
$o2 = wc_get_order( $o2->get_id() );
$item1_id = 0;
$item2_id = 0;
foreach ( $o1->get_items() as $item_id => $item ) { $item1_id = (int) $item_id; }
foreach ( $o2->get_items() as $item_id => $item ) { $item2_id = (int) $item_id; }

SIQO_Table_Sessions::open( $table_id );
SIQO_update_meta( 'status_table_' . $table_id, 1, 'table_status' );
wp_cache_flush();

$state = SIQO_Table_Billing::state( $table_id );
siqo_assert( 30.0 === (float) $state['total'], 'table total is 30' );
siqo_assert( 1 === count( $state['checks'] ), 'all items start in one check' );

$state = SIQO_Table_Billing::assign_items( $table_id, array( $item2_id ), 'Marco' );
siqo_assert( ! is_wp_error( $state ), 'assign items creates a check' );
siqo_assert( 2 === count( $state['checks'] ), 'two checks exist' );

$check1 = $state['checks'][0];
$check2 = $state['checks'][1];
siqo_assert( 'Marco' === $check2['label'], 'new check label is stored' );
siqo_assert( 10.0 === (float) $check1['total'] && 20.0 === (float) $check2['total'], 'checks totals are 10 and 20' );

$state = SIQO_Table_Billing::add_payment( $table_id, '10', 'contante', '', 1 );
siqo_assert( ! is_wp_error( $state ), 'check 1 payment accepted' );
siqo_assert( false === $state['closed'], 'table stays open while check 2 is unpaid' );
siqo_assert( 0.0 === (float) $state['checks'][0]['remaining'], 'check 1 is covered' );
siqo_assert( 20.0 === (float) $state['checks'][1]['remaining'], 'check 2 still has 20' );

$blocked = SIQO_Table_Billing::assign_items( $table_id, array( $item1_id ), 'Dopo' );
siqo_assert( is_wp_error( $blocked ), 'cannot split after a payment exists' );

$state = SIQO_Table_Billing::add_payment( $table_id, '20', 'carta', '', 2 );
siqo_assert( ! is_wp_error( $state ), 'check 2 payment accepted' );
siqo_assert( true === $state['closed'], 'table closes when all checks are paid' );
siqo_assert( 30.0 === (float) $state['paid'], 'ledger totals 30' );

$o1 = wc_get_order( $o1->get_id() );
$o2 = wc_get_order( $o2->get_id() );
siqo_assert( 'completed' === $o1->get_status() && 'completed' === $o2->get_status(), 'orders are completed' );
siqo_assert( 1 === (int) $o1->get_meta( '_siqo_paid_ledger' ), 'orders are marked as paid by ledger' );

wp_cache_flush();
siqo_assert( '0' === (string) SIQO_get_meta( 'status_table_' . $table_id ), 'table is free after payment' );

$wpdb->delete( SIQO_Table_Billing::table_name(), array( 'table_id' => $table_id ), array( '%d' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_table_sessions', array( 'table_id' => $table_id ), array( '%d' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $table_id ), array( '%s' ) );
$o1->delete( true );
$o2->delete( true );
wp_delete_post( $table_id, true );
wp_delete_post( $p1_id, true );
wp_delete_post( $p2_id, true );
