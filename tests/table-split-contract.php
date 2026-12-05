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

$table_id = wp_insert_post( array( 'post_type' => 'siqo_tables', 'post_status' => 'publish', 'post_title' => 'Test Split A' ) );

$o1 = wc_create_order();
$o1->set_total( 10 );
$o1->update_meta_data( 'Table_cpt', 'Test Split A' );
$o1->save();

$o2 = wc_create_order();
$o2->set_total( 20 );
$o2->update_meta_data( 'Table_cpt', 'Test Split A' );
$o2->save();

SIQO_Table_Sessions::open( $table_id );
SIQO_update_meta( 'status_table_' . $table_id, 1, 'table_status' );
wp_cache_flush();

$state = SIQO_Table_Billing::state( $table_id );
siqo_assert( 30.0 === (float) $state['total'], 'table total is 30' );
siqo_assert( 0.0 === (float) $state['paid'], 'nothing paid yet' );
siqo_assert( 30.0 === (float) $state['remaining'], 'remaining is 30' );

$result = SIQO_Table_Billing::add_payment( $table_id, '10', 'contante' );
siqo_assert( ! is_wp_error( $result ), 'partial payment accepted' );
siqo_assert( 10.0 === (float) $result['paid'] && 20.0 === (float) $result['remaining'], 'partial payment updates the balance' );
siqo_assert( false === $result['closed'], 'partial payment leaves the table open' );

wp_cache_flush();
siqo_assert( '2' === (string) SIQO_get_meta( 'status_table_' . $table_id ), 'partially paid table is da incassare' );

$over = SIQO_Table_Billing::add_payment( $table_id, '25', 'carta' );
siqo_assert( is_wp_error( $over ), 'payment above remaining is rejected' );

$bad = SIQO_Table_Billing::add_payment( $table_id, '0', 'carta' );
siqo_assert( is_wp_error( $bad ), 'zero payment is rejected' );

$result = SIQO_Table_Billing::add_payment( $table_id, '20', 'carta' );
siqo_assert( ! is_wp_error( $result ), 'final payment accepted' );
siqo_assert( true === $result['closed'], 'final payment closes the table' );
siqo_assert( 30.0 === (float) $result['paid'], 'ledger totals 30' );

$o1 = wc_get_order( $o1->get_id() );
$o2 = wc_get_order( $o2->get_id() );
siqo_assert( 'completed' === $o1->get_status() && 'completed' === $o2->get_status(), 'table orders are completed' );
siqo_assert( 1 === (int) $o1->get_meta( '_siqo_paid_ledger' ), 'orders are marked as paid by ledger' );

wp_cache_flush();
siqo_assert( '0' === (string) SIQO_get_meta( 'status_table_' . $table_id ), 'table is free after payment' );

$wpdb->delete( SIQO_Table_Billing::table_name(), array( 'table_id' => $table_id ), array( '%d' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_table_sessions', array( 'table_id' => $table_id ), array( '%d' ) );
$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $table_id ), array( '%s' ) );
$o1->delete( true );
$o2->delete( true );
wp_delete_post( $table_id, true );
