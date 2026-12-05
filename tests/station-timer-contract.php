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

$siqo_option_snapshot = array();
foreach ( array( 'siqo_station_timer_enabled', 'siqo_station_timer_warn', 'siqo_station_timer_late' ) as $siqo_option_key ) {
	$siqo_option_snapshot[ $siqo_option_key ] = get_option( $siqo_option_key, null );
}

$siqo_fixtures = array(
	'orders'   => array(),
	'products' => array(),
	'terms'    => array(),
);

register_shutdown_function(
	function () use ( $siqo_option_snapshot, &$siqo_fixtures ) {
		foreach ( $siqo_fixtures['orders'] as $siqo_order_id ) {
			$siqo_order = wc_get_order( $siqo_order_id );
			if ( $siqo_order ) {
				$siqo_order->delete( true );
			}
		}
		foreach ( $siqo_fixtures['products'] as $siqo_product_id ) {
			wp_delete_post( $siqo_product_id, true );
		}
		foreach ( $siqo_fixtures['terms'] as $siqo_term ) {
			wp_delete_term( $siqo_term[0], $siqo_term[1] );
		}
		foreach ( $siqo_option_snapshot as $siqo_option_key => $siqo_option_value ) {
			if ( null === $siqo_option_value ) {
				delete_option( $siqo_option_key );
			} else {
				update_option( $siqo_option_key, $siqo_option_value );
			}
		}
	}
);

function siqo_test_term_id( $slug, $name, &$fixtures ) {
	$taxonomy = 'siqo_preparation_points';
	$term     = term_exists( $slug, $taxonomy );

	if ( $term ) {
		return (int) ( is_array( $term ) ? $term['term_id'] : $term );
	}

	$created = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
	if ( is_wp_error( $created ) ) {
		return 0;
	}

	$fixtures['terms'][] = array( (int) $created['term_id'], $taxonomy );

	return (int) $created['term_id'];
}

function siqo_test_product_id( $name, $term_id, &$fixtures ) {
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_regular_price( '1.00' );
	$product->set_status( 'publish' );
	$product_id = $product->save();

	wp_set_object_terms( $product_id, array( $term_id ), 'siqo_preparation_points' );
	$fixtures['products'][] = $product_id;

	return $product_id;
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
siqo_assert( false !== strpos( $html, 'is-warn' ), 'frozen timer keeps the warn band' );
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

/* ---------- fixture con due reparti ---------- */

$bar_term     = siqo_test_term_id( 'siqo-timer-test-bar', 'Timer Bar', $siqo_fixtures );
$kitchen_term = siqo_test_term_id( 'siqo-timer-test-kitchen', 'Timer Cucina', $siqo_fixtures );
$bar_product  = siqo_test_product_id( 'Timer Test Bar', $bar_term, $siqo_fixtures );
$kitchen_prod = siqo_test_product_id( 'Timer Test Cucina', $kitchen_term, $siqo_fixtures );

$fixture = wc_create_order();
$fixture->add_product( wc_get_product( $bar_product ), 1 );
$fixture->add_product( wc_get_product( $kitchen_prod ), 1 );
$fixture->set_date_created( wp_date( 'Y-m-d H:i:s', time() - 12 * 60 ) );
$fixture->update_meta_data(
	'_siqo_station_status',
	array(
		'siqo-timer-test-bar'     => 'pending',
		'siqo-timer-test-kitchen' => 'preparing',
	)
);
$fixture->save();
$siqo_fixtures['orders'][] = $fixture->get_id();

$fixture_items = array(
	array(
		'name'     => 'Timer Test Bar',
		'quantity' => 1,
		'stations' => array( array( 'slug' => 'siqo-timer-test-bar', 'name' => 'Timer Bar' ) ),
		'details'  => array( 'variant' => array(), 'temperature' => array(), 'ingredients' => array(), 'options' => array(), 'note' => '', 'modification' => '' ),
	),
	array(
		'name'     => 'Timer Test Cucina',
		'quantity' => 1,
		'stations' => array( array( 'slug' => 'siqo-timer-test-kitchen', 'name' => 'Timer Cucina' ) ),
		'details'  => array( 'variant' => array(), 'temperature' => array(), 'ingredients' => array(), 'options' => array(), 'note' => '', 'modification' => '' ),
	),
);

update_option( 'siqo_station_timer_enabled', 'yes' );
update_option( 'siqo_station_timer_warn', 1 );
update_option( 'siqo_station_timer_late', 2 );

$fixture = wc_get_order( $fixture->get_id() );
$card    = siqo_station_render_order_card( $fixture, $fixture_items, '__all' );
siqo_assert( 2 === substr_count( $card, 'data-station-timer' ), 'two stations render two timers' );

update_option( 'siqo_station_timer_enabled', 'no' );
$fixture = wc_get_order( $fixture->get_id() );
$card    = siqo_station_render_order_card( $fixture, $fixture_items, '__all' );
siqo_assert( 0 === substr_count( $card, 'data-station-timer' ), 'disabled timer renders no markup' );

/* ---------- served fallback, reopen, serve-all ---------- */

$ready_at = time() - 120;
$fixture->update_meta_data(
	'_siqo_station_status',
	array(
		'siqo-timer-test-bar'     => 'served',
		'siqo-timer-test-kitchen' => 'served',
	)
);
$fixture->update_meta_data(
	SIQO_Station_Timer::META_KEY,
	array( 'siqo-timer-test-bar' => array( 'ready' => $ready_at ) )
);
$fixture->save_meta_data();

$window = SIQO_Station_Timer::window( $fixture, 'siqo-timer-test-bar', 'served' );
siqo_assert( is_array( $window ) && $ready_at === $window['end'], 'served falls back to the ready timestamp' );

SIQO_Station_Timer::record_time( $fixture, 'siqo-timer-test-bar', 'ready' );
$fixture->save_meta_data();
$window = SIQO_Station_Timer::window( $fixture, 'siqo-timer-test-bar', 'ready' );
siqo_assert( is_array( $window ) && $window['end'] > 0, 'ready freezes the timer' );

SIQO_Station_Timer::record_time( $fixture, 'siqo-timer-test-bar', 'preparing' );
$fixture->save_meta_data();
$window = SIQO_Station_Timer::window( $fixture, 'siqo-timer-test-bar', 'preparing' );
siqo_assert( is_array( $window ) && 0 === $window['end'], 'reopen resumes the timer' );

$old_served = time() - 300;
$fixture->update_meta_data(
	'_siqo_station_status',
	array(
		'siqo-timer-test-bar'     => 'served',
		'siqo-timer-test-kitchen' => 'preparing',
	)
);
$fixture->update_meta_data(
	SIQO_Station_Timer::META_KEY,
	array( 'siqo-timer-test-bar' => array( 'served' => $old_served ) )
);
$fixture->save_meta_data();

$map = siqo_station_serve_all( $fixture );
siqo_assert( 'served' === $map['siqo-timer-test-bar'] && 'served' === $map['siqo-timer-test-kitchen'], 'serve all marks every station served' );

$times = $fixture->get_meta( SIQO_Station_Timer::META_KEY );
siqo_assert( $old_served === (int) $times['siqo-timer-test-bar']['served'], 'already served keeps its timestamp' );
siqo_assert( ! empty( $times['siqo-timer-test-kitchen']['served'] ), 'pending station gets a served timestamp' );

$fixture->update_meta_data(
	'_siqo_station_status',
	array(
		'siqo-timer-test-bar'     => 'ready',
		'siqo-timer-test-kitchen' => 'served',
	)
);
$fixture->save_meta_data();
siqo_station_serve_all( $fixture );
$times = $fixture->get_meta( SIQO_Station_Timer::META_KEY );
siqo_assert( (int) $times['siqo-timer-test-bar']['served'] > $old_served, 're-serve updates the timestamp' );

/* ---------- salvataggio impostazioni ---------- */

wp_set_current_user( 1 );
$settings_nonce = wp_create_nonce( 'siqo_management_settings' );

$_POST = array(
	'_siqo_management_nonce'     => $settings_nonce,
	'siqo_management_action'     => 'save',
	'siqo_management_section'    => 'catalog',
	'siqo_station_timer_enabled' => 'yes',
	'siqo_station_timer_warn'    => '5',
	'siqo_station_timer_late'    => '3',
);
SIQO_Station_Timer::handle_save();
siqo_assert( 'yes' === get_option( 'siqo_station_timer_enabled' ), 'save enables the timer' );
siqo_assert( 5 === (int) get_option( 'siqo_station_timer_warn' ), 'save stores warn 5' );
siqo_assert( 5 === (int) get_option( 'siqo_station_timer_late' ), 'save raises late to warn' );

$_POST = array(
	'_siqo_management_nonce'  => $settings_nonce,
	'siqo_management_section' => 'catalog',
	'siqo_station_timer_warn' => '7',
);
SIQO_Station_Timer::handle_save();
siqo_assert( 'yes' === get_option( 'siqo_station_timer_enabled' ) && 5 === (int) get_option( 'siqo_station_timer_warn' ), 'no action leaves the settings unchanged' );

$_POST = array(
	'_siqo_management_nonce'     => $settings_nonce,
	'siqo_management_action'     => 'save',
	'siqo_management_section'    => 'brand',
	'siqo_station_timer_enabled' => 'yes',
	'siqo_station_timer_warn'    => '9',
);
SIQO_Station_Timer::handle_save();
siqo_assert( 5 === (int) get_option( 'siqo_station_timer_warn' ), 'wrong section leaves the settings unchanged' );

$_POST = array(
	'_siqo_management_nonce'  => 'bad',
	'siqo_management_action'  => 'save',
	'siqo_management_section' => 'catalog',
	'siqo_station_timer_warn' => '9',
);
SIQO_Station_Timer::handle_save();
siqo_assert( 5 === (int) get_option( 'siqo_station_timer_warn' ), 'bad nonce leaves the settings unchanged' );

$_POST = array(
	'_siqo_management_nonce'     => $settings_nonce,
	'siqo_management_action'     => 'save',
	'siqo_management_section'    => 'catalog',
	'siqo_station_timer_enabled' => 'yes',
	'siqo_station_timer_warn'    => '',
	'siqo_station_timer_late'    => '',
);
SIQO_Station_Timer::handle_save();
siqo_assert( 10 === (int) get_option( 'siqo_station_timer_warn' ), 'empty warn falls back to 10' );
siqo_assert( 20 === (int) get_option( 'siqo_station_timer_late' ), 'empty late falls back to 20' );
