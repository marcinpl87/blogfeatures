<?php
/**
 * Plugin Name: Books Carousel
 * Description: Per-page book carousel. In the block editor add the Karuzela książek block and add one tile per book. Several carousels can sit on one page.
 * Version: 1.0.0
 * Author: Marcin
 * Requires at least: 6.1
 * Requires PHP: 7.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require __DIR__ . '/books-carousel/books-carousel.php';
