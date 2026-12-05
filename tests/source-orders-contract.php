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

$snapshot = get_option( 'siqo_payment_mode', null );

$paid = wc_create_order();
$paid->save();

$source = wc_create_order();
$source->save();

$paid->update_meta_data( '{1}order-' . $source->get_id(), (string) $source->get_id() );
$paid->save_meta_data();

siqo_station_close_source_orders( $paid->get_id(), 0, '' );

$source = wc_get_order( $source->get_id() );
siqo_assert( 'completed' === $source->get_status(), 'source order is closed' );
siqo_assert( (int) $paid->get_id() === (int) $source->get_meta( '_siqo_paid_by_order' ), 'source order links the paid order' );

if ( class_exists( 'SIQO_Fiscal_Router' ) ) {
	siqo_assert( 'no' === (string) $source->get_meta( '_siqo_fiscal_emit' ), 'source order never emits a fiscal document' );
}

$cancelled = wc_create_order();
$cancelled->set_status( 'cancelled' );
$cancelled->save();
$paid->update_meta_data( '{1}order-' . $cancelled->get_id(), (string) $cancelled->get_id() );
$paid->save_meta_data();

siqo_station_close_source_orders( $paid->get_id(), 0, '' );
$cancelled = wc_get_order( $cancelled->get_id() );
siqo_assert( 'cancelled' === $cancelled->get_status(), 'cancelled source order is left alone' );

$paid->delete( true );
$source->delete( true );
$cancelled->delete( true );

if ( null === $snapshot ) {
	delete_option( 'siqo_payment_mode' );
} else {
	update_option( 'siqo_payment_mode', $snapshot );
}
