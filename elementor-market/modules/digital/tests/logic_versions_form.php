<?php
/**
 * Source checks: product version UI must not nest a <form> inside the metabox,
 * and must associate controls with a standalone form id.
 *
 * Run: php elementor-market/modules/digital/tests/logic_versions_form.php
 */

$path = dirname( __DIR__ ) . '/includes/Admin/Versions.php';
$src  = file_get_contents( $path );
if ( false === $src ) {
	fwrite( STDERR, "FAIL: cannot read Versions.php\n" );
	exit( 1 );
}

function em_assert( $label, $cond ) {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$label}\n" );
		exit( 1 );
	}
	echo "OK: {$label}\n";
}

em_assert( 'FORM_ID constant present', false !== strpos( $src, "FORM_ID = 'em-add-product-version-form'" ) );
em_assert( 'admin_footer hooks register standalone form', false !== strpos( $src, 'admin_footer-post.php' ) && false !== strpos( $src, 'render_standalone_form' ) );
em_assert( 'standalone form uses admin-post + em_add_product_version', false !== strpos( $src, 'em_add_product_version' ) && false !== strpos( $src, 'admin-post.php' ) );
em_assert( 'nonce stays on em_add_product_version', false !== strpos( $src, "wp_nonce_field( 'em_add_product_version' )" ) );

// Extract render() method body roughly and ensure no opening <form> tag inside it.
if ( ! preg_match( '/public static function render\s*\([^)]*\)\s*\{([\s\S]*?)\n\t\}/', $src, $m ) ) {
	fwrite( STDERR, "FAIL: could not isolate render()\n" );
	exit( 1 );
}
$render = $m[1];
em_assert( 'metabox render has no nested <form>', ! preg_match( '/<form[\s>]/i', $render ) );
em_assert( 'metabox fields use form attribute', false !== strpos( $render, 'form="<?php echo esc_attr( $form_id ); ?>"' ) || false !== strpos( $render, "form=\"<?php echo esc_attr( \$form_id ); ?>\"" ) );
em_assert( 'submit button associates with standalone form', false !== strpos( $render, 'type="submit"' ) && false !== strpos( $render, 'form="<?php echo esc_attr( $form_id ); ?>"' ) );
em_assert( 'required version field remains', false !== strpos( $render, 'name="version"' ) && false !== strpos( $render, 'required' ) );
em_assert( 'add_version handler still redirects to edit link', false !== strpos( $src, 'get_edit_post_link( $product_id, \'raw\' )' ) );

echo "All Versions.php form structure checks passed.\n";
exit( 0 );
