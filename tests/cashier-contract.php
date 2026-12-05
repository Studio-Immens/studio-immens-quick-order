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
$date = '2030-01-05';

$wpdb->delete( SIQO_Table_Billing::table_name(), array( 'table_id' => 0 ), array( '%d' ) );
$wpdb->query( "DELETE FROM " . SIQO_Cashier::table_name() . " WHERE closing_date = '{$date}'" );

foreach ( array( array( '10', 'contante' ), array( '20', 'carta' ) ) as $row ) {
	$wpdb->insert(
		SIQO_Table_Billing::table_name(),
		array(
			'table_id'   => 0,
			'session_id' => 0,
			'amount'     => $row[0],
			'method'     => $row[1],
			'note'       => '',
			'created_by' => 1,
			'created_at' => $date . ' 12:00:00',
			'order_id'   => 0,
			'check_id'   => 0,
			'status'     => 'paid',
		),
		array( '%d', '%d', '%f', '%s', '%s', '%d', '%s', '%d', '%d', '%s' )
	);
}

$totals = SIQO_Cashier::totals_for_date( $date );
siqo_assert( 30.0 === (float) $totals['expected'], 'expected total is 30' );
siqo_assert( 10.0 === (float) $totals['cash_expected'], 'cash expected is 10' );
siqo_assert( 2 === count( $totals['payments'] ), 'two payments in the day' );
siqo_assert( 'contante' === $totals['payments'][0]->method, 'cash payment is first' );

$result = SIQO_Cashier::close_day( $date, '8', 'Test chiusura' );
siqo_assert( ! is_wp_error( $result ), 'closing saved' );
siqo_assert( -2.0 === (float) $result['difference'], 'cash difference is -2' );

$closings = SIQO_Cashier::closings_for_date( $date );
siqo_assert( 1 === count( $closings ), 'closing is stored' );
siqo_assert( 30.0 === (float) $closings[0]->expected_total, 'closing stores expected total' );

$wpdb->delete( SIQO_Table_Billing::table_name(), array( 'table_id' => 0 ), array( '%d' ) );
$wpdb->query( "DELETE FROM " . SIQO_Cashier::table_name() . " WHERE closing_date = '{$date}'" );
