<?php
/**
 * Pure-PHP checks for support renewal payment_event_id stability.
 *
 * Run: php elementor-market/modules/ticket/tests/logic_renewal_event_id.php
 */

function em_renewal_event_id( $order_id, $item_id ) {
	return 'order_' . absint_poly( $order_id ) . '_item_' . absint_poly( $item_id );
}

function absint_poly( $n ) {
	return abs( (int) $n );
}

function assert_true( $label, $cond ) {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$label}\n" );
		exit( 1 );
	}
	echo "OK: {$label}\n";
}

$id_processing = em_renewal_event_id( 42, 7 );
$id_completed  = em_renewal_event_id( 42, 7 );
assert_true( 'status-independent key is stable', $id_processing === $id_completed );
assert_true( 'key format', 'order_42_item_7' === $id_processing );
assert_true( 'different item differs', em_renewal_event_id( 42, 8 ) !== $id_processing );
assert_true( 'different order differs', em_renewal_event_id( 43, 7 ) !== $id_processing );

echo "All renewal event-id checks passed.\n";
exit( 0 );
