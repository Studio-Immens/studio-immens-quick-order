<?php
/**
 * Dati minimi per gli smoke test E2E.
 *
 * Eseguibile sia con `wp eval-file tests/e2e/seed.php` sia con PHP CLI:
 * in locale il bootstrap trova wp-load da solo.
 */
if ( ! defined( 'ABSPATH' ) ) {
	require dirname( __DIR__ ) . '/bootstrap.php';
}

$table_title   = 'E2E Tavolo';
$product_name  = 'E2E Prodotto';
$category_name = 'E2E Categoria';

/* Pulizia idempotente. */
foreach ( get_posts( array( 'post_type' => 'siqo_tables', 'numberposts' => -1, 'post_status' => 'any', 'title' => $table_title ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}
$old_orders = wc_get_orders(
	array(
		'limit'      => -1,
		'status'     => array( 'pending', 'processing', 'on-hold', 'cancelled', 'completed' ),
		'meta_query' => array(
			array(
				'key'   => 'Table_cpt',
				'value' => $table_title,
			),
		),
	)
);
foreach ( $old_orders as $old_order ) {
	$old_order->delete( true );
}
foreach ( get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'post_status' => 'any', 'title' => $product_name ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}

$table_id = wp_insert_post(
	array(
		'post_type'   => 'siqo_tables',
		'post_status' => 'publish',
		'post_title'  => $table_title,
	)
);
update_post_meta( $table_id, '_siqo_plan_seats', 4 );
update_post_meta( $table_id, '_siqo_cover_covers', 0 );
if ( function_exists( 'SIQO_update_meta' ) ) {
	SIQO_update_meta( 'status_table_' . $table_id, 0, 'table_status' );
}

$term = term_exists( $category_name, 'product_cat' );
if ( ! $term ) {
	$term = wp_insert_term( $category_name, 'product_cat' );
}
$term_id = is_array( $term ) ? (int) $term['term_id'] : (int) $term;

$product = new WC_Product_Simple();
$product->set_name( $product_name );
$product->set_regular_price( '1.00' );
$product->set_price( '1.00' );
$product->set_status( 'publish' );
$product->set_catalog_visibility( 'visible' );
$product_id = $product->save();
if ( $term_id ) {
	wp_set_object_terms( $product_id, array( $term_id ), 'product_cat' );
}

echo "table_id={$table_id} product_id={$product_id} term_id={$term_id}\n";
