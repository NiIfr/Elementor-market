<?php
namespace EM\Vendor;

defined( 'ABSPATH' ) || exit;

class Autoloader {
	public static function register() {
		spl_autoload_register( static function ( $class ) {
			if ( 0 !== strpos( $class, 'EM\\Vendor\\' ) ) {
				return;
			}
			$relative = str_replace( array( 'EM\\Vendor\\', '\\' ), array( '', '/' ), $class );
			$file     = EM_VENDOR_PATH . 'includes/' . $relative . '.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		} );
	}
}
