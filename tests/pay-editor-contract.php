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

$created = array( 'products' => array(), 'orders' => array(), 'table' => 0 );
register_shutdown_function(
	function () use ( &$created ) {
		global $wpdb;
		foreach ( $created['orders'] as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$order->delete( true );
			}
		}
		foreach ( $created['products'] as $product_id ) {
			wp_delete_post( $product_id, true );
		}
		if ( $created['table'] ) {
			$wpdb->delete( $wpdb->prefix . 'siqo_table_payments', array( 'table_id' => $created['table'] ), array( '%d' ) );
			$wpdb->delete( $wpdb->prefix . 'siqo_table_sessions', array( 'table_id' => $created['table'] ), array( '%d' ) );
			$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $created['table'] ), array( '%s' ) );
			wp_delete_post( $created['table'], true );
		}
		if ( ! empty( $created['table2'] ) ) {
			$wpdb->delete( $wpdb->prefix . 'siqo_table_payments', array( 'table_id' => $created['table2'] ), array( '%d' ) );
			$wpdb->delete( $wpdb->prefix . 'siqo_table_sessions', array( 'table_id' => $created['table2'] ), array( '%d' ) );
			$wpdb->delete( $wpdb->prefix . 'siqo_meta', array( 'meta_key' => 'status_table_' . $created['table2'] ), array( '%s' ) );
			wp_delete_post( $created['table2'], true );
		}
	}
);

function siqo_make_product( $name, $price ) {
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_regular_price( (string) $price );
	$product->set_status( 'publish' );
	return (int) $product->save();
}

$p_a = siqo_make_product( 'ZZ Pay A', 10 );
$p_b = siqo_make_product( 'ZZ Pay B', 20 );
$p_c = siqo_make_product( 'ZZ Pay C', 5 );
$created['products'] = array( $p_a, $p_b, $p_c );

$table_id = wp_insert_post(
	array(
		'post_type'   => 'siqo_tables',
		'post_status' => 'publish',
		'post_title'  => 'ZZ Test Pay Editor',
	)
);
$created['table'] = $table_id;

$order_a = wc_create_order();
$order_a->add_product( wc_get_product( $p_a ), 1 );
$order_a->update_meta_data( 'Table_cpt', 'ZZ Test Pay Editor' );
$order_a->calculate_totals();
$order_a->save();
$created['orders'][] = $order_a->get_id();

$order_b = wc_create_order();
$order_b->add_product( wc_get_product( $p_b ), 1 );
$order_b->update_meta_data( 'Table_cpt', 'ZZ Test Pay Editor' );
$order_b->calculate_totals();
$order_b->save();
$created['orders'][] = $order_b->get_id();

$order_a = wc_get_order( $order_a->get_id() );
$order_b = wc_get_order( $order_b->get_id() );

$item_a = 0;
foreach ( $order_a->get_items() as $item_id => $item ) {
	$item_a = (int) $item_id;
}
$item_b = 0;
foreach ( $order_b->get_items() as $item_id => $item ) {
	$item_b = (int) $item_id;
}

$state = SIQO_Table_Billing::assign_items( $table_id, array( $item_b ), 'Marco' );
siqo_assert( ! is_wp_error( $state ), 'split creates the second check' );

$wpdb->insert(
	SIQO_Table_Billing::table_name(),
	array(
		'table_id'   => $table_id,
		'session_id' => 0,
		'amount'     => 4,
		'method'     => 'contante',
		'note'       => '',
		'created_by' => 1,
		'created_at' => current_time( 'mysql', true ),
		'order_id'   => 0,
		'check_id'   => 1,
		'status'     => 'paid',
	),
	array( '%d', '%d', '%f', '%s', '%s', '%d', '%s', '%d', '%d', '%s' )
);

$state = SIQO_Pay_Editor::state( $table_id );
siqo_assert( 2 === count( $state['items'] ), 'state returns two lines' );
siqo_assert( 30.0 === (float) $state['total'], 'state total is 30' );
siqo_assert( 4.0 === (float) $state['paid'], 'state paid is 4' );
siqo_assert( ! $state['closed'], 'table is still open' );
$first = $state['items'][0];
siqo_assert( $first['editable'], 'line in a partially paid check is editable' );

$state = SIQO_Pay_Editor::set_price( $table_id, $order_a->get_id(), $item_a, '6' );
siqo_assert( ! is_wp_error( $state ), 'price can drop to 6 while 4 is paid' );
siqo_assert( 26.0 === (float) $state['total'], 'total is 26 after the price change' );
$changed = null;
foreach ( $state['items'] as $line ) {
	if ( (int) $line['item_id'] === $item_a ) {
		$changed = $line;
	}
}
siqo_assert( $changed && 6.0 === (float) $changed['unit_price'], 'line unit price is 6' );

$blocked = SIQO_Pay_Editor::set_price( $table_id, $order_a->get_id(), $item_a, '2' );
siqo_assert( is_wp_error( $blocked ), 'price cannot drop below the paid amount' );

$blocked = SIQO_Pay_Editor::remove_item( $table_id, $order_a->get_id(), $item_a );
siqo_assert( is_wp_error( $blocked ), 'line cannot be removed below the paid amount' );

$state = SIQO_Pay_Editor::add_item( $table_id, $p_c, 1, 1 );
siqo_assert( ! is_wp_error( $state ), 'item can be added after a partial payment' );
siqo_assert( 31.0 === (float) $state['total'], 'total is 31 after adding 5' );

$state = SIQO_Pay_Editor::remove_item( $table_id, $order_b->get_id(), $item_b );
siqo_assert( ! is_wp_error( $state ), 'unpaid line can be removed' );
siqo_assert( 11.0 === (float) $state['total'], 'total is 11 after removing 20' );

$wpdb->insert(
	SIQO_Table_Billing::table_name(),
	array(
		'table_id'   => $table_id,
		'session_id' => 0,
		'amount'     => 7,
		'method'     => 'carta',
		'note'       => '',
		'created_by' => 1,
		'created_at' => current_time( 'mysql', true ),
		'order_id'   => 0,
		'check_id'   => 1,
		'status'     => 'paid',
	),
	array( '%d', '%d', '%f', '%s', '%s', '%d', '%s', '%d', '%d', '%s' )
);

$state = SIQO_Pay_Editor::state( $table_id );
siqo_assert( $state['closed'], 'table is closed when paid matches total' );
$blocked = SIQO_Pay_Editor::add_item( $table_id, $p_b, 1, 1 );
siqo_assert( is_wp_error( $blocked ), 'cannot add items to a fully paid table' );

$found = SIQO_Pay_Editor::search_products( 'ZZ Pay A' );
siqo_assert( ! empty( $found ) && (int) $found[0]['id'] === $p_a, 'search finds the product' );

/* -------------------------------------------------------------------------
 * Secondo scenario: due righe identiche, conto virtuale interamente pagato
 * mentre il tavolo resta aperto.
 * ---------------------------------------------------------------------- */

$table2 = wp_insert_post(
	array(
		'post_type'   => 'siqo_tables',
		'post_status' => 'publish',
		'post_title'  => 'ZZ Test Pay Editor 2',
	)
);
$created['table2'] = $table2;

$dup_order = wc_create_order();
$dup_order->add_product( wc_get_product( $p_a ), 1 );
$dup_order->add_product( wc_get_product( $p_a ), 1 );
$dup_order->update_meta_data( 'Table_cpt', 'ZZ Test Pay Editor 2' );
$dup_order->calculate_totals();
$dup_order->save();
$created['orders'][] = $dup_order->get_id();

$dup_order = wc_get_order( $dup_order->get_id() );
$dup_items = array();
foreach ( $dup_order->get_items() as $item_id => $item ) {
	$dup_items[] = (int) $item_id;
}
siqo_assert( 2 === count( $dup_items ), 'duplicate order has two lines' );
siqo_assert( $dup_items[0] !== $dup_items[1], 'duplicate lines have distinct ids' );

$first_id  = SIQO_Pay_Editor::resolve_item_id( $table2, $dup_order->get_id(), $p_a, 0 );
$second_id = SIQO_Pay_Editor::resolve_item_id( $table2, $dup_order->get_id(), $p_a, 1 );
siqo_assert( $first_id === $dup_items[0] && $second_id === $dup_items[1], 'occurrence resolves the right duplicate line' );

$state = SIQO_Pay_Editor::set_price_row( $table2, $dup_order->get_id(), $p_a, 1, '7' );
siqo_assert( ! is_wp_error( $state ), 'second duplicate line can change price' );
$state = SIQO_Pay_Editor::state( $table2 );
$prices = array();
foreach ( $state['items'] as $line ) {
	$prices[] = (float) $line['unit_price'];
}
siqo_assert( 10.0 === $prices[0] && 7.0 === $prices[1], 'only the second line changed' );

$dup_order = wc_get_order( $dup_order->get_id() );
$other_order = wc_create_order();
$other_order->add_product( wc_get_product( $p_b ), 1 );
$other_order->update_meta_data( 'Table_cpt', 'ZZ Test Pay Editor 2' );
$other_order->calculate_totals();
$other_order->save();
$created['orders'][] = $other_order->get_id();
$other_order = wc_get_order( $other_order->get_id() );
$other_item = 0;
foreach ( $other_order->get_items() as $item_id => $item ) {
	$other_item = (int) $item_id;
}
SIQO_Table_Billing::assign_items( $table2, array( $other_item ), 'Marco' );

$wpdb->insert(
	SIQO_Table_Billing::table_name(),
	array(
		'table_id'   => $table2,
		'session_id' => 0,
		'amount'     => 17,
		'method'     => 'contante',
		'note'       => '',
		'created_by' => 1,
		'created_at' => current_time( 'mysql', true ),
		'order_id'   => 0,
		'check_id'   => 1,
		'status'     => 'paid',
	),
	array( '%d', '%d', '%f', '%s', '%s', '%d', '%s', '%d', '%d', '%s' )
);

$state = SIQO_Pay_Editor::state( $table2 );
siqo_assert( ! $state['closed'], 'table stays open while the second check is unpaid' );
$first_line  = null;
$second_line = null;
foreach ( $state['items'] as $line ) {
	if ( (int) $line['item_id'] === $dup_items[0] ) {
		$first_line = $line;
	}
	if ( (int) $line['item_id'] === $other_item ) {
		$second_line = $line;
	}
}
siqo_assert( $first_line && ! $first_line['editable'], 'line in the fully paid check is locked' );
siqo_assert( $second_line && $second_line['editable'], 'line in the unpaid check stays editable' );

$blocked = SIQO_Pay_Editor::set_price( $table2, $dup_order->get_id(), $dup_items[0], '5' );
siqo_assert( is_wp_error( $blocked ), 'locked check rejects a price change' );

$state = SIQO_Pay_Editor::add_item( $table2, $p_c, 1, 2 );
siqo_assert( ! is_wp_error( $state ), 'item can be added to the unpaid check' );

