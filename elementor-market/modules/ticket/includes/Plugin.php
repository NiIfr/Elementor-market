<?php
namespace EM\Ticket;

defined( 'ABSPATH' ) || exit;

class Plugin {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		Departments\Repository::class;
		TicketService::init();
		Support::init();
		Admin\Tickets::init();
		Frontend\Shortcodes::init();
	}
}
