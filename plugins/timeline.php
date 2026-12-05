<?php
/**
 * Plugin Name: Timeline
 * Description: Event timeline. In the block editor add the Kalendarium (oś czasu) block and add one entry per event. Several timelines can sit on several pages. Past events are hidden on the page. The old [m_shortcode] still renders the events saved by the removed dashboard widget (m_shortcode_widget option).
 * Version: 1.4.0
 * Author: Marcin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require __DIR__ . '/timeline/timeline.php';
