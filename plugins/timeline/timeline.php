<?php
/**
 * Loaded by the Timeline must-use plugin, ../timeline.php.
 * WordPress only runs PHP files that sit directly in mu-plugins, not files in a subfolder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'm_shortcode', 'timeline_render' );
add_action( 'init', 'timeline_register_block' );
add_action( 'enqueue_block_editor_assets', 'timeline_enqueue_editor_outer_styles' );

/**
 * The block, its editor and timeline.css come from block.json.
 * WordPress loads the stylesheet only on pages that contain the block.
 */
function timeline_register_block() {
	register_block_type(
		__DIR__,
		array(
			'render_callback' => 'timeline_block_render',
		)
	);
}

/**
 * The date-range popover is rendered outside the editor iframe, where block.json's
 * editorStyle is not loaded, so editor.css is also added to the outer editor page.
 */
function timeline_enqueue_editor_outer_styles() {
	wp_enqueue_style( 'blogfeatures-timeline-editor-style' );
}

function timeline_get_events() {
	$events = get_option( 'm_shortcode_widget', array() );
	if ( ! is_array( $events ) ) {
		return array();
	}
	return $events;
}

/**
 * Legacy [m_shortcode]: events typed into the old dashboard widget (now removed), stored as
 * plain text in the m_shortcode_widget option. Read-only; kept so pages that still use the
 * shortcode keep working until they are switched to the block.
 */
function timeline_render() {
	// Same stylesheet the block uses; registered from block.json on init.
	wp_enqueue_style( 'blogfeatures-timeline-style' );

	$html = '';
	foreach ( timeline_get_events() as $event ) {
		if ( ! is_scalar( $event ) ) {
			continue;
		}
		$event = timeline_parse_text_event( $event );
		if ( $event ) {
			$html .= timeline_render_event( $event );
		}
	}
	return '<div class="sh-timeline-2 sh-timeline-style2 m-custom-timeline">' . $html . '</div>';
}

/**
 * The block: one timeline per block, events stored in the block's own attributes.
 * Events that have already ended are left out of the page; the editor still lists them.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function timeline_block_render( $attributes ) {
	$today = current_datetime()->format( 'Y-m-d' );
	$html  = '';
	if ( isset( $attributes['events'] ) && is_array( $attributes['events'] ) ) {
		foreach ( $attributes['events'] as $event ) {
			if ( is_array( $event ) && ! timeline_event_is_past( $event, $today ) ) {
				$html .= timeline_render_event( $event );
			}
		}
	}
	if ( $html === '' ) {
		return '';
	}
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'sh-timeline-2 sh-timeline-style2 m-custom-timeline' ) ) . '>' . $html . '</div>';
}

/**
 * Turns one old dashboard-widget event (shortcode data) into the block's event shape.
 * First line is the title. A leading ! highlights it. A title may be wrapped in <a href>.
 * Lines between the first and the last are the description. The last line is the date.
 *
 * @param string $event
 * @return array|null Null for an empty event.
 */
function timeline_parse_text_event( $event ) {
	$event = str_replace( array( '\"', "\r\n", "\r" ), array( '"', "\n", "\n" ), (string) $event );
	$event = trim( $event );
	if ( $event === '' ) {
		return null;
	}

	$lines       = explode( "\n", $event );
	$title       = $lines[0];
	$highlighted = isset( $title[0] ) && $title[0] === '!';
	$title       = trim( str_replace( '!', '', $title ) );
	$url         = '';
	$new_tab     = false;
	if ( preg_match( '#^<a\s[^>]*href=(["\'])(.*?)\1[^>]*>(.*)</a>$#is', $title, $m ) ) {
		$url     = html_entity_decode( $m[2], ENT_QUOTES );
		$new_tab = (bool) preg_match( '#target=(["\'])_blank\1#i', $m[0] );
		$title   = $m[3];
	}

	return array(
		'title'       => html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES ),
		'url'         => $url,
		'newTab'      => $new_tab,
		'highlighted' => $highlighted,
		'description' => implode( "\n", array_slice( $lines, 1, -1 ) ),
		'date'        => count( $lines ) > 1 ? (string) end( $lines ) : '',
	);
}

/**
 * @param array  $event
 * @param string $key
 * @return string
 */
function timeline_field( $event, $key ) {
	if ( ! isset( $event[ $key ] ) || ! is_scalar( $event[ $key ] ) ) {
		return '';
	}
	return trim( str_replace( array( "\r\n", "\r" ), "\n", (string) $event[ $key ] ) );
}

/**
 * Formats a date range the way the old text dates were written:
 * one day "27 listopada", same month "27 - 30 listopada",
 * two months "30 listopada - 2 grudnia". The year is shown only when the range spans two years.
 * WordPress turns " - " into an en dash on display.
 *
 * @param string $start YYYY-MM-DD.
 * @param string $end   YYYY-MM-DD. Empty or earlier than $start means a one-day event.
 * @return string Empty when $start is not a valid date.
 */
function timeline_format_date_range( $start, $end ) {
	$months = array( 'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia' );
	$a      = timeline_parse_day( $start );
	if ( ! $a ) {
		return '';
	}
	$b = timeline_parse_day( $end );
	if ( ! $b || $b < $a ) {
		$b = $a;
	}
	list( $ay, $am, $ad ) = $a;
	list( $by, $bm, $bd ) = $b;

	if ( $a === $b ) {
		return $ad . ' ' . $months[ $am - 1 ];
	}
	if ( $ay === $by && $am === $bm ) {
		return $ad . ' - ' . $bd . ' ' . $months[ $bm - 1 ];
	}
	if ( $ay === $by ) {
		return $ad . ' ' . $months[ $am - 1 ] . ' - ' . $bd . ' ' . $months[ $bm - 1 ];
	}
	return $ad . ' ' . $months[ $am - 1 ] . ' ' . $ay . ' - ' . $bd . ' ' . $months[ $bm - 1 ] . ' ' . $by;
}

/**
 * @param string $value YYYY-MM-DD.
 * @return int[]|null Year, month, day; comparable with < because each part is an int in order.
 */
function timeline_parse_day( $value ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $value, $m ) ) {
		return null;
	}
	$day = array( (int) $m[1], (int) $m[2], (int) $m[3] );
	return checkdate( $day[1], $day[2], $day[0] ) ? $day : null;
}

/**
 * An event is past once its last day is before today (site timezone), so it still shows
 * on its last day. Events without a picked date cannot be judged and stay visible.
 *
 * @param array  $event
 * @param string $today YYYY-MM-DD.
 * @return bool
 */
function timeline_event_is_past( $event, $today ) {
	$start = timeline_parse_day( timeline_field( $event, 'startDate' ) );
	if ( ! $start ) {
		return false;
	}
	$end = timeline_parse_day( timeline_field( $event, 'endDate' ) );
	if ( ! $end || $end < $start ) {
		$end = $start;
	}
	return sprintf( '%04d-%02d-%02d', $end[0], $end[1], $end[2] ) < $today;
}

/**
 * One event card. The markup is the same for the block and the shortcode.
 *
 * @param array $event title, url, newTab, highlighted, description, startDate, endDate (or a text date).
 * @return string Empty when the event has neither a title nor a date.
 */
function timeline_render_event( $event ) {
	$title = timeline_field( $event, 'title' );
	$url   = esc_url( timeline_field( $event, 'url' ) );
	$date  = timeline_format_date_range( timeline_field( $event, 'startDate' ), timeline_field( $event, 'endDate' ) );
	if ( $date === '' ) {
		// Shortcode events, or blocks saved before the date picker, keep a text date.
		$date = timeline_field( $event, 'date' );
	}
	$desc  = timeline_field( $event, 'description' );
	if ( $title === '' && $date === '' ) {
		return '';
	}

	$title_html = esc_html( $title );
	if ( $url !== '' ) {
		$target     = ! empty( $event['newTab'] ) ? ' target="_blank" rel="noopener"' : '';
		$title_html = '<a href="' . $url . '"' . $target . '>' . $title_html . '</a>';
	}
	$highlight = ! empty( $event['highlighted'] ) ? ' highlight' : '';
	$body      = $desc === '' ? array() : array_map( 'trim', explode( "\n", $desc ) );

	$content = '<div class="sh-timeline-content-container sh-table-cell sh-timeline-content-full">'
		. '<h3>' . $title_html . '</h3>'
		. '<div class="sh-timeline-content"><div class="fw-page-builder-content"><p>'
		. implode( '<br />', array_map( 'timeline_kses', $body ) )
		. '</p></div></div></div>';
	$meta = '<div class="sh-timeline-box-circle"></div>'
		. '<div class="sh-timeline-box-tale"></div>'
		. '<div class="sh-timeline-date">' . timeline_kses( $date ) . '</div>';

	$left = '<div class="sh-timeline-box sh-timeline-box-left' . $highlight . '">'
		. '<div class="sh-table">' . $content . '</div>'
		. $meta
		. '</div>';
	$right = '<div class="sh-timeline-box sh-timeline-box-right' . $highlight . '">'
		. '<div class="sh-table">' . $content
		. '<div class="sh-table-cell sh-timeline-image">'
		. '<a href="" rel="lightbox" class="sh-timeline-image-container" style="background-image: url();"></a>'
		. '</div></div>'
		. $meta
		. '</div>';

	return '<div class="sh-timeline-item"><div class="sh-timeline-item-container">' . $left . $right . '</div></div>';
}

function timeline_kses( $text ) {
	return wp_kses(
		(string) $text,
		array(
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
				'title'  => true,
			),
			'br'     => array(),
			'strong' => array(),
			'em'     => array(),
		)
	);
}
