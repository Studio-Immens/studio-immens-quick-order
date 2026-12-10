<?php
/**
 * Router per il server PHP integrato usato dagli E2E.
 *
 * Serve i file statici di WordPress e manda tutto il resto a index.php,
 * così i permalink funzionano senza Apache/nginx.
 */
$root = dirname( __DIR__, 2 ) . '/wp';
$path = parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
$file = realpath( $root . $path );

if ( '/' !== $path && $file && 0 === strpos( $file, realpath( $root ) ) && is_file( $file ) ) {
	return false;
}

$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
require $root . '/index.php';
