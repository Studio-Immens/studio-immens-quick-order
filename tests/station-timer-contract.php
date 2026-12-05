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
