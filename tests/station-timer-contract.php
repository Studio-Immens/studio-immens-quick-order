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

delete_option( 'siqo_station_timer_enabled' );
delete_option( 'siqo_station_timer_warn' );
delete_option( 'siqo_station_timer_late' );

$defaults = SIQO_Station_Timer::settings();
siqo_assert( false === $defaults['enabled'], 'timer is off by default' );
siqo_assert( 10 === $defaults['warn'], 'warn defaults to 10' );
siqo_assert( 20 === $defaults['late'], 'late defaults to 20' );

$clamped = SIQO_Station_Timer::normalize( 'yes', 0, 0 );
siqo_assert( true === $clamped['enabled'], 'yes enables the timer' );
siqo_assert( 1 === $clamped['warn'], 'warn clamps to 1' );
siqo_assert( 1 === $clamped['late'], 'late never goes below warn' );

$clamped = SIQO_Station_Timer::normalize( 'no', 30, 10 );
siqo_assert( false === $clamped['enabled'], 'no disables the timer' );
siqo_assert( 30 === $clamped['late'], 'late is raised to warn when lower' );

$clamped = SIQO_Station_Timer::normalize( 'yes', 999, 9999 );
siqo_assert( 240 === $clamped['warn'], 'warn clamps to 240' );
siqo_assert( 480 === $clamped['late'], 'late clamps to 480' );

$now  = time();
$html = SIQO_Station_Timer::markup( $now - 12 * 60, 0, 10, 20 );
siqo_assert( false !== strpos( $html, 'data-station-timer' ), 'markup has the timer hook' );
siqo_assert( false !== strpos( $html, '12′' ), 'markup shows minutes' );
siqo_assert( false !== strpos( $html, 'is-warn' ), 'markup marks the warn band' );
siqo_assert( false !== strpos( $html, 'aria-live="off"' ), 'markup keeps the live region quiet' );

$html = SIQO_Station_Timer::markup( $now - 25 * 60, 0, 10, 20 );
siqo_assert( false !== strpos( $html, 'is-late' ), 'markup marks the late band' );

$html = SIQO_Station_Timer::markup( $now - 65 * 60, 0, 10, 20 );
siqo_assert( false !== strpos( $html, '1h 05′' ), 'markup formats hours' );

$html = SIQO_Station_Timer::markup( $now - 12 * 60, $now - 2 * 60, 10, 20 );
siqo_assert( false !== strpos( $html, '10′' ), 'markup freezes on end' );
siqo_assert( false === strpos( $html, 'is-late' ), 'frozen timer keeps its threshold band' );

siqo_assert( '' === SIQO_Station_Timer::markup( 0, 0, 10, 20 ), 'no start, no timer' );

$order = wc_create_order();
$order->set_date_created( wp_date( 'Y-m-d H:i:s', $now - 12 * 60 ) );
$order->save();

SIQO_Station_Timer::record_time( $order, 'bar', 'ready' );
$order->save_meta_data();
$order = wc_get_order( $order->get_id() );
$times = $order->get_meta( SIQO_Station_Timer::META_KEY );
siqo_assert( isset( $times['bar']['ready'] ), 'ready timestamp is stored' );

$window = SIQO_Station_Timer::window( $order, 'bar', 'ready' );
siqo_assert( is_array( $window ) && $window['end'] > 0, 'ready window has an end' );

$window = SIQO_Station_Timer::window( $order, 'bar', 'pending' );
siqo_assert( is_array( $window ) && 0 === $window['end'], 'pending window has no end' );

$legacy = wc_create_order();
$legacy->save();
siqo_assert( null === SIQO_Station_Timer::window( $legacy, 'bar', 'ready' ), 'ready without timestamp has no timer' );
$legacy->delete( true );

$order->delete( true );
