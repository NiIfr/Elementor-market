<?php
namespace EM\Ticket;

defined( 'ABSPATH' ) || exit;

class Autoloader {
	public static function register() {
		spl_autoload_register( static function ( $class ) {
			if ( 0 !== strpos( $class, 'EM\\Ticket\\' ) ) {
				return;
			}
			$relative = str_replace( array( 'EM\\Ticket\\', '\\' ), array( '', '/' ), $class );
			$file     = EM_TICKET_PATH . 'includes/' . $relative . '.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		} );
	}
}
