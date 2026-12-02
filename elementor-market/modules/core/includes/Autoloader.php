<?php
namespace EM\Core;

defined( 'ABSPATH' ) || exit;

class Autoloader {
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	public static function autoload( $class ) {
		if ( 0 !== strpos( $class, 'EM\\Core\\' ) ) {
			return;
		}

		$relative = str_replace( array( 'EM\\Core\\', '\\' ), array( '', '/' ), $class );
		$file     = EM_CORE_PATH . 'includes/' . $relative . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
}
