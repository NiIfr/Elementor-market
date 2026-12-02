<?php
/**
 * Pure-PHP checks for remaining-reversible math (no WordPress bootstrap).
 *
 * Run: php elementor-market/modules/wallet/tests/logic_remaining_reversible.php
 *
 * Exit 0 = pass. These assert source invariants only — not live Woo execution.
 */

function em_wallet_test_remaining( $original_net, $reversals, $credit_amount, $status ) {
	$reversed  = array_sum( array_map( 'abs', $reversals ) );
	$remaining = max( 0, round( $original_net - $reversed, 2 ) );
	if ( 'pending' === $status ) {
		$remaining = min( $remaining, round( $credit_amount, 2 ) );
	}
	return $remaining;
}

function em_wallet_assert( $label, $cond ) {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$label}\n" );
		exit( 1 );
	}
	echo "OK: {$label}\n";
}

function em_wallet_eq( $a, $b ) {
	return abs( (float) $a - (float) $b ) < 0.001;
}

// Partial pending: original 80000, reverse 20000, amount shrinks to 60000, still pending.
$r = em_wallet_test_remaining( 80000, array( -20000 ), 60000, 'pending' );
em_wallet_assert( 'partial pending leftover = 60000', em_wallet_eq( 60000, $r ) );

// Second partial capped by remaining.
$r2 = em_wallet_test_remaining( 80000, array( -20000, -30000 ), 30000, 'pending' );
em_wallet_assert( 'two partials leftover = 30000', em_wallet_eq( 30000, $r2 ) );

// Cannot exceed original.
$r3 = em_wallet_test_remaining( 80000, array( -50000, -40000 ), 0, 'reversed' );
em_wallet_assert( 'over-reverse clamp to 0', em_wallet_eq( 0, $r3 ) );

// Cancel after partial only remaining.
$cancel = em_wallet_test_remaining( 80000, array( -20000 ), 60000, 'pending' );
em_wallet_assert( 'cancel-after-partial amount = 60000', em_wallet_eq( 60000, $cancel ) );

// Invariant: |reversals| + remaining = original when remaining tracked correctly.
$original = 80000.0;
$revs     = array( -20000.0 );
$left     = em_wallet_test_remaining( $original, $revs, 60000, 'pending' );
em_wallet_assert(
	'invariant original = |rev| + leftover',
	abs( $original - ( abs( array_sum( $revs ) ) + $left ) ) < 0.001
);

echo "All logic checks passed.\n";
exit( 0 );
