<?php
/**
 * Bootstrap comune dei contract test.
 *
 * In locale i test stanno in wp-content/plugins/<plugin>/tests e risalgono
 * da soli a wp-load.php. In CI il plugin è un symlink fuori da WP, quindi
 * si usa la variabile WP_ROOT impostata dal workflow.
 */
$siqo_wp_root = getenv( 'WP_ROOT' );

if ( ! $siqo_wp_root ) {
	$dir = __DIR__;
	for ( $i = 0; $i < 8; $i++ ) {
		$dir = dirname( $dir );
		if ( file_exists( $dir . '/wp-load.php' ) ) {
			$siqo_wp_root = $dir;
			break;
		}
	}
}

if ( ! $siqo_wp_root || ! file_exists( $siqo_wp_root . '/wp-load.php' ) ) {
	fwrite( STDERR, "wp-load.php non trovato. Imposta WP_ROOT.\n" );
	exit( 1 );
}

require $siqo_wp_root . '/wp-load.php';
