<?php
require dirname( __DIR__ ) . '/bootstrap.php';
$tables = get_posts( array( 'post_type' => 'siqo_tables', 'numberposts' => 1, 'title' => 'E2E Tavolo' ) );
if ( ! $tables ) { echo "no table\n"; exit( 1 ); }
$t = $tables[0];
$p = get_posts( array( 'post_type' => 'product', 'numberposts' => 1, 'title' => 'E2E Prodotto' ) );
$product = $p ? wc_get_product( $p[0]->ID ) : null;
$o = wc_create_order();
if ( $product ) { $o->add_product( $product, 1 ); }
$o->update_meta_data( 'Table_cpt', 'E2E Tavolo' );
$o->calculate_totals();
$o->save();
if ( function_exists( 'SIQO_update_meta' ) ) { SIQO_update_meta( 'status_table_' . $t->ID, 1, 'table_status' ); }
echo "order=" . $o->get_id() . " table=" . $t->ID . "\n";
