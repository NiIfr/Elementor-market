<?php
namespace EM\Wallet;

defined( 'ABSPATH' ) || exit;

class Autoloader {
	public static function register() {
		spl_autoload_register( static function ( $class ) {
			if ( 0 !== strpos( $class, 'EM\\Wallet\\' ) ) {
				return;
			}
			$relative = str_replace( array( 'EM\\Wallet\\', '\\' ), array( '', '/' ), $class );
			$file     = EM_WALLET_PATH . 'includes/' . $relative . '.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		} );
	}
}
