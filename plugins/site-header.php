<?php
/**
 * Plugin Name: Site Header
 * Description: Contact bar, logo, and social buttons for the site header. Phone, address, email, social URLs, and the logo are set on the dashboard. The blocks Nagłówek: kontakt, Nagłówek: logo, and Nagłówek: media społecznościowe show these values and sit in the synced patterns used by the header.
 * Version: 1.0.0
 * Author: Marcin
 * Requires at least: 6.5
 * Requires PHP: 7.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require __DIR__ . '/site-header/site-header.php';
