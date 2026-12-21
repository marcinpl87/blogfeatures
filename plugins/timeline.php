<?php
/**
 * Plugin Name: Timeline
 * Description: Event calendar. In the block editor add the Kalendarium (oś czasu) block and add one entry per event; the page groups them by year and month with year, month and category filters. The Najbliższe wydarzenie block shows the next event from the same page with a countdown. Ended events are hidden unless the block's "Pokazuj zakończone" setting is on. The old [m_shortcode] still renders the events saved by the removed dashboard widget (m_shortcode_widget option).
 * Version: 2.0.0
 * Author: Marcin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require __DIR__ . '/timeline/timeline.php';
