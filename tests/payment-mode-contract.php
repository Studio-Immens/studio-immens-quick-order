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

delete_option( 'siqo_payment_mode' );
siqo_assert( 'external' === siqo_payment_mode(), 'payment mode defaults to external' );
siqo_assert( true === siqo_payment_is_external(), 'external is the default behavior' );

update_option( 'siqo_payment_mode', 'internal' );
siqo_assert( 'internal' === siqo_payment_mode(), 'internal mode is read' );
siqo_assert( false === siqo_payment_is_external(), 'internal is not external' );

update_option( 'siqo_payment_mode', 'bogus' );
siqo_assert( 'external' === siqo_payment_mode(), 'unknown mode falls back to external' );

$order = wc_create_order();
$order->save();
siqo_payment_mark_external( $order );
$order = wc_get_order( $order->get_id() );
siqo_assert( 1 === (int) $order->get_meta( '_siqo_paid_external' ), 'external payment flag is stored' );
$order->delete( true );

if ( null === $snapshot ) {
	delete_option( 'siqo_payment_mode' );
} else {
	update_option( 'siqo_payment_mode', $snapshot );
}
