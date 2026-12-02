<?php
namespace EM\Digital;

defined( 'ABSPATH' ) || exit;

class Autoloader {
	public static function register() {
		spl_autoload_register( static function ( $class ) {
			if ( 0 !== strpos( $class, 'EM\\Digital\\' ) ) {
				return;
			}
			$relative = str_replace( array( 'EM\\Digital\\', '\\' ), array( '', '/' ), $class );
			$file     = EM_DIGITAL_PATH . 'includes/' . $relative . '.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		} );
	}
}
