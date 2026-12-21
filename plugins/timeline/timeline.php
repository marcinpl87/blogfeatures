<?php
/**
 * Loaded by the Timeline must-use plugin, ../timeline.php.
 * WordPress only runs PHP files that sit directly in mu-plugins, not files in a subfolder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'm_shortcode', 'timeline_render' );
add_action( 'init', 'timeline_register_blocks' );
add_action( 'enqueue_block_editor_assets', 'timeline_enqueue_editor_outer_styles' );
add_filter( 'wp_theme_json_data_theme', 'timeline_add_fonts' );

/**
 * Two blocks: the calendar (this folder) and "Najbliższe wydarzenie" (next/), which reads
 * the calendar's events from the same page. Both use timeline.css and view.js.
 * WordPress loads the stylesheet and the script only on pages that contain one of them.
 */
function timeline_register_blocks() {
	wp_register_script(
		'blogfeatures-timeline-view',
		timeline_url( 'view.js' ),
		array(),
		(string) filemtime( __DIR__ . '/view.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	// The calendar block registers the blogfeatures-timeline-style handle that next/ reuses, so it goes first.
	register_block_type( __DIR__, array( 'render_callback' => 'timeline_block_render' ) );
	register_block_type( __DIR__ . '/next', array( 'render_callback' => 'timeline_next_block_render' ) );
}

/**
 * @param string $path Path inside the timeline folder.
 * @return string
 */
function timeline_url( $path ) {
	return WPMU_PLUGIN_URL . '/timeline/' . $path;
}

/**
 * The date-range popover is rendered outside the editor iframe, where block.json's
 * editorStyle is not loaded, so editor.css is also added to the outer editor page.
 */
function timeline_enqueue_editor_outer_styles() {
	wp_enqueue_style( 'blogfeatures-timeline-editor-style' );
}

/**
 * Montserrat and Libertinus Sans, self-hosted in fonts/, are added to the theme's font list.
 * The calendar uses them, and they can be picked in the editor's typography settings,
 * e.g. for the page heading. Browsers download a font only on pages that use it.
 *
 * @param WP_Theme_JSON_Data $theme_json
 * @return WP_Theme_JSON_Data
 */
function timeline_add_fonts( $theme_json ) {
	$data     = $theme_json->get_data();
	$families = isset( $data['settings']['typography']['fontFamilies'] ) && is_array( $data['settings']['typography']['fontFamilies'] )
		? $data['settings']['typography']['fontFamilies']
		: array();
	// get_data() keys presets by origin; update_with() below takes a plain list and replaces the theme's.
	if ( isset( $families['theme'] ) && is_array( $families['theme'] ) ) {
		$families = $families['theme'];
	}
	$families = array_values( array_filter( $families, 'is_array' ) );
	$slugs    = array_column( $families, 'slug' );

	$latin     = 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD';
	$latin_ext = 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C4, U+2113, U+2C60-2C7F, U+A720-A7FF';
	$face      = function ( $family, $weight, $file, $range ) {
		return array(
			'fontFamily'   => $family,
			'fontStyle'    => 'normal',
			'fontWeight'   => $weight,
			'fontDisplay'  => 'swap',
			'src'          => array( timeline_url( 'fonts/' . $file ) ),
			'unicodeRange' => $range,
		);
	};

	$add = array(
		array(
			'name'       => 'Montserrat',
			'slug'       => 'montserrat',
			'fontFamily' => 'Montserrat, sans-serif',
			'fontFace'   => array(
				$face( 'Montserrat', '400 700', 'montserrat-latin.woff2', $latin ),
				$face( 'Montserrat', '400 700', 'montserrat-latin-ext.woff2', $latin_ext ),
			),
		),
		array(
			'name'       => 'Libertinus Sans',
			'slug'       => 'libertinus-sans',
			'fontFamily' => '"Libertinus Sans", serif',
			'fontFace'   => array(
				$face( 'Libertinus Sans', '400', 'libertinus-sans-400-latin.woff2', $latin ),
				$face( 'Libertinus Sans', '400', 'libertinus-sans-400-latin-ext.woff2', $latin_ext ),
				$face( 'Libertinus Sans', '700', 'libertinus-sans-700-latin.woff2', $latin ),
				$face( 'Libertinus Sans', '700', 'libertinus-sans-700-latin-ext.woff2', $latin_ext ),
			),
		),
	);
	foreach ( $add as $family ) {
		if ( ! in_array( $family['slug'], $slugs, true ) ) {
			$families[] = $family;
		}
	}

	return $theme_json->update_with(
		array(
			'version'  => isset( $data['version'] ) ? $data['version'] : 3,
			'settings' => array( 'typography' => array( 'fontFamilies' => $families ) ),
		)
	);
}

/* ---------------------------------------------------------------------------------------
 * Event data
 * ------------------------------------------------------------------------------------- */

/**
 * Event categories: stored key => label on the card badge.
 *
 * @return string[]
 */
function timeline_categories() {
	return array(
		'szkolenie'   => 'Szkolenie',
		'konferencja' => 'Konferencja',
		'mlodziez'    => 'Młodzież i studenci',
	);
}

/**
 * Filter buttons: key => label. A card matches a filter when the key is in its data-tags.
 *
 * @return string[]
 */
function timeline_filters() {
	return array(
		'szkolenie'   => 'Szkolenia',
		'konferencja' => 'Konferencje',
		'mlodziez'    => 'Młodzież i studenci',
		'pl'          => 'W Polsce',
		'online'      => 'Online',
	);
}

function timeline_month_names() {
	return array( 'Styczeń', 'Luty', 'Marzec', 'Kwiecień', 'Maj', 'Czerwiec', 'Lipiec', 'Sierpień', 'Wrzesień', 'Październik', 'Listopad', 'Grudzień' );
}

function timeline_month_short_names() {
	return array( 'Sty', 'Lut', 'Mar', 'Kwi', 'Maj', 'Cze', 'Lip', 'Sie', 'Wrz', 'Paź', 'Lis', 'Gru' );
}

/** Month names as used after a day number: "21 grudnia". */
function timeline_month_genitive_names() {
	return array( 'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia' );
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
 * @param int[] $day
 * @return string YYYY-MM-DD.
 */
function timeline_day_string( $day ) {
	return sprintf( '%04d-%02d-%02d', $day[0], $day[1], $day[2] );
}

/**
 * Adds parsed dates to each event and sorts them by start date, earliest first.
 * Events on the same start date keep their editor order. Events without a picked date
 * (shortcode events, older blocks with a text date) go last, since their place is unknown.
 * An event is done once its last day is before today (site timezone), so it still counts
 * as upcoming on its last day.
 *
 * @param array  $events Raw events.
 * @param string $today  YYYY-MM-DD.
 * @return array[] Each: event, start (int[]|null), end (int[]|null), done (bool).
 */
function timeline_prepare_events( $events, $today ) {
	$items = array();
	foreach ( array_values( (array) $events ) as $index => $event ) {
		if ( ! is_array( $event ) ) {
			continue;
		}
		$start = timeline_parse_day( timeline_field( $event, 'startDate' ) );
		$end   = $start ? timeline_parse_day( timeline_field( $event, 'endDate' ) ) : null;
		if ( $start && ( ! $end || $end < $start ) ) {
			$end = $start;
		}
		$items[] = array(
			'event' => $event,
			'start' => $start,
			'end'   => $end,
			'done'  => $end && timeline_day_string( $end ) < $today,
			'key'   => $start ? timeline_day_string( $start ) : '9999-99-99',
			'index' => $index,
		);
	}
	usort(
		$items,
		function ( $a, $b ) {
			return array( $a['key'], $a['index'] ) <=> array( $b['key'], $b['index'] );
		}
	);
	return $items;
}

/**
 * Card date, in two lines: "21–26" + "grudnia", or across months "30.09–" + "do 2 października".
 *
 * @param array $item Prepared event.
 * @return string[] Big line, small line.
 */
function timeline_card_date( $item ) {
	$gen = timeline_month_genitive_names();
	if ( ! $item['start'] ) {
		return array( '', timeline_field( $item['event'], 'date' ) );
	}
	list( $ay, $am, $ad ) = $item['start'];
	list( $by, $bm, $bd ) = $item['end'];
	if ( $ay === $by && $am === $bm ) {
		return array( $ad === $bd ? (string) $ad : $ad . '–' . $bd, $gen[ $am - 1 ] );
	}
	$small = 'do ' . $bd . ' ' . $gen[ $bm - 1 ] . ( $ay !== $by ? ' ' . $by : '' );
	return array( $ad . '.' . sprintf( '%02d', $am ) . '–', $small );
}

/**
 * Full date with the year: "21–26 grudnia 2026", "30 września – 2 października 2027",
 * "30 grudnia 2026 – 2 stycznia 2027".
 *
 * @param array $item Prepared event with a start date.
 * @return string
 */
function timeline_full_date( $item ) {
	$gen = timeline_month_genitive_names();
	list( $ay, $am, $ad ) = $item['start'];
	list( $by, $bm, $bd ) = $item['end'];
	if ( $item['start'] === $item['end'] ) {
		return $ad . ' ' . $gen[ $am - 1 ] . ' ' . $ay;
	}
	if ( $ay === $by && $am === $bm ) {
		return $ad . '–' . $bd . ' ' . $gen[ $am - 1 ] . ' ' . $ay;
	}
	if ( $ay === $by ) {
		return $ad . ' ' . $gen[ $am - 1 ] . ' – ' . $bd . ' ' . $gen[ $bm - 1 ] . ' ' . $by;
	}
	return $ad . ' ' . $gen[ $am - 1 ] . ' ' . $ay . ' – ' . $bd . ' ' . $gen[ $bm - 1 ] . ' ' . $by;
}

/* ---------------------------------------------------------------------------------------
 * Calendar block
 * ------------------------------------------------------------------------------------- */

/**
 * The block: one calendar per block, events stored in the block's own attributes.
 * Events that have already ended are left out unless "showPast" is on; then they are greyed
 * and tagged "Zakończone". The page lists events by start date, grouped by year and month.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function timeline_block_render( $attributes ) {
	$events = isset( $attributes['events'] ) && is_array( $attributes['events'] ) ? $attributes['events'] : array();
	$items  = timeline_prepare_events( $events, current_datetime()->format( 'Y-m-d' ) );
	if ( empty( $attributes['showPast'] ) ) {
		$items = array_values(
			array_filter(
				$items,
				function ( $item ) {
					return ! $item['done'];
				}
			)
		);
	}
	$legend = isset( $attributes['legend'] ) && is_string( $attributes['legend'] ) ? $attributes['legend'] : '';
	$html   = timeline_render_calendar( $items, $legend );
	if ( $html === '' ) {
		return '';
	}
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bf-kal' ) ) . '>' . $html . '</div>';
}

/**
 * Filter bars, legend and the event list. The bars are hidden until view.js runs,
 * so without JavaScript the page is a plain list of every event.
 *
 * @param array[] $items  Prepared events.
 * @param string  $legend Text next to the light-blue swatch; shown when an event is highlighted.
 * @return string
 */
function timeline_render_calendar( $items, $legend ) {
	$cards = array();
	foreach ( $items as $item ) {
		$card = timeline_render_card( $item );
		if ( $card !== '' ) {
			$cards[] = array( $item, $card );
		}
	}
	if ( ! $cards ) {
		return '';
	}

	$html        = timeline_render_nav( array_column( $cards, 0 ) );
	$highlighted = array_filter(
		array_column( $cards, 0 ),
		function ( $item ) {
			return ! empty( $item['event']['highlighted'] );
		}
	);
	if ( $highlighted && trim( $legend ) !== '' ) {
		$html .= '<p class="bf-kal-legend">' . esc_html( trim( $legend ) ) . '</p>';
	}

	$months = timeline_month_names();
	$html  .= '<div class="bf-kal-list">';
	$year   = null;
	$month  = null;
	foreach ( $cards as $pair ) {
		list( $item, $card ) = $pair;
		$y = $item['start'] ? $item['start'][0] : 0;
		$m = $item['start'] ? $item['start'][1] - 1 : -1;
		if ( $y !== $year ) {
			if ( $year !== null ) {
				$html .= '</div></div></section>';
			}
			$html .= $y
				? '<section class="bf-kal-year" data-year="' . $y . '"><h2 class="bf-kal-year-title">Rok ' . $y . '</h2>'
				: '<section class="bf-kal-year is-undated">';
			$year  = $y;
			$month = null;
		}
		if ( $m !== $month ) {
			if ( $month !== null ) {
				$html .= '</div></div>';
			}
			$html .= '<div class="bf-kal-month"' . ( $m >= 0 ? ' data-month="' . $m . '"' : '' ) . '>'
				. ( $m >= 0 ? '<h3 class="bf-kal-month-title">' . esc_html( $months[ $m ] ) . '</h3>' : '' )
				. '<div class="bf-kal-cards">';
			$month = $m;
		}
		$html .= $card;
	}
	$html .= '</div></div></section>';
	$html .= '<p class="bf-kal-empty" hidden>Brak wydarzeń dla wybranych filtrów.</p>';
	return $html . '</div>';
}

/**
 * Year, month and category buttons. A row with only one choice is left out.
 * The month row shows when a year is picked, or always when every event is in one year.
 *
 * @param array[] $items Prepared events that have a card.
 * @return string
 */
function timeline_render_nav( $items ) {
	$years = array();
	foreach ( $items as $item ) {
		if ( $item['start'] ) {
			$years[ $item['start'][0] ] = true;
		}
	}
	if ( ! $years ) {
		return '';
	}
	ksort( $years );
	$button = function ( $attr, $value, $label, $pressed ) {
		return '<button type="button" class="bf-kal-pill" ' . $attr . '="' . esc_attr( $value ) . '" aria-pressed="' . ( $pressed ? 'true' : 'false' ) . '">' . esc_html( $label ) . '</button>';
	};

	$html = '<div class="bf-kal-nav" hidden>';
	if ( count( $years ) > 1 ) {
		$html .= '<div class="bf-kal-row" role="group" aria-label="Rok">' . $button( 'data-kal-year', '0', 'Wszystkie', true );
		foreach ( array_keys( $years ) as $y ) {
			$html .= $button( 'data-kal-year', (string) $y, (string) $y, false );
		}
		$html .= '</div>';
	}

	$html .= '<div class="bf-kal-row bf-kal-months" role="group" aria-label="Miesiąc"' . ( count( $years ) > 1 ? ' data-needs-year' : '' ) . '>';
	foreach ( timeline_month_short_names() as $i => $short ) {
		$html .= '<button type="button" class="bf-kal-month-btn" data-kal-month="' . $i . '" aria-pressed="false" aria-label="' . esc_attr( timeline_month_names()[ $i ] ) . '">'
			. '<span class="bf-kal-month-name" aria-hidden="true">' . esc_html( $short ) . '</span>'
			. '<span class="bf-kal-month-count"></span></button>';
	}
	$html .= '</div>';

	$filters = array();
	foreach ( timeline_filters() as $key => $label ) {
		foreach ( $items as $item ) {
			if ( in_array( $key, timeline_event_tags( $item['event'] ), true ) ) {
				$filters[ $key ] = $label;
				break;
			}
		}
	}
	if ( $filters ) {
		$html .= '<div class="bf-kal-row" role="group" aria-label="Rodzaj wydarzenia">' . $button( 'data-kal-filter', 'all', 'Wszystkie', true );
		foreach ( $filters as $key => $label ) {
			$html .= $button( 'data-kal-filter', $key, $label, false );
		}
		$html .= '</div>';
	}
	return $html . '</div>';
}

/**
 * Filter keys an event matches: its category, "pl" and "online".
 *
 * @param array $event
 * @return string[]
 */
function timeline_event_tags( $event ) {
	$tags     = array();
	$category = timeline_field( $event, 'category' );
	if ( isset( timeline_categories()[ $category ] ) ) {
		$tags[] = $category;
	}
	if ( ! empty( $event['inPoland'] ) ) {
		$tags[] = 'pl';
	}
	if ( ! empty( $event['online'] ) ) {
		$tags[] = 'online';
	}
	return $tags;
}

/**
 * One event card. Highlighted events (Living Stream Ministry) get a light-blue background.
 *
 * @param array $item Prepared event.
 * @return string Empty when the event has neither a title nor a date.
 */
function timeline_render_card( $item ) {
	$event = $item['event'];
	$title = timeline_field( $event, 'title' );
	list( $days, $small ) = timeline_card_date( $item );
	if ( $title === '' && $days === '' && $small === '' ) {
		return '';
	}

	$url        = esc_url( timeline_field( $event, 'url' ) );
	$title_html = esc_html( $title );
	if ( $url !== '' ) {
		$target     = ! empty( $event['newTab'] ) ? ' target="_blank" rel="noopener"' : '';
		$title_html = '<a href="' . $url . '"' . $target . '>' . $title_html . '</a>';
	}

	$category = timeline_field( $event, 'category' );
	$tag      = $item['done'] ? 'Zakończone' : ( isset( timeline_categories()[ $category ] ) ? timeline_categories()[ $category ] : '' );
	$place    = timeline_field( $event, 'place' );
	$desc     = timeline_field( $event, 'description' );
	$class    = 'bf-kal-card' . ( ! empty( $event['highlighted'] ) ? ' is-highlighted' : '' ) . ( $item['done'] ? ' is-done' : '' );
	$data     = $item['start']
		? ' data-year="' . $item['start'][0] . '" data-month="' . ( $item['start'][1] - 1 ) . '"'
		: '';
	$data    .= ' data-tags="' . esc_attr( implode( ' ', timeline_event_tags( $event ) ) ) . '"';

	$date = $item['start']
		? '<time class="bf-kal-date" datetime="' . timeline_day_string( $item['start'] ) . '"><span class="bf-kal-days">' . esc_html( $days ) . '</span><span class="bf-kal-mon">' . esc_html( $small ) . '</span></time>'
		: '<div class="bf-kal-date"><span class="bf-kal-mon">' . timeline_kses( $small ) . '</span></div>';

	$main = '<h4 class="bf-kal-title">' . $title_html . '</h4>';
	if ( $place !== '' ) {
		$main .= '<p class="bf-kal-place">' . esc_html( $place ) . '</p>';
	}
	if ( $desc !== '' ) {
		$main .= '<p class="bf-kal-extra">' . implode( '<br />', array_map( 'timeline_kses', array_map( 'trim', explode( "\n", $desc ) ) ) ) . '</p>';
	}

	return '<article class="' . $class . '"' . $data . '>'
		. $date
		. '<div class="bf-kal-main">' . $main . '</div>'
		. ( $tag !== '' ? '<span class="bf-kal-tag">' . esc_html( $tag ) . '</span>' : '' )
		. '</article>';
}

/* ---------------------------------------------------------------------------------------
 * "Najbliższe wydarzenie" block
 * ------------------------------------------------------------------------------------- */

/**
 * The earliest event that has not ended yet, from every calendar block on the same page,
 * with a countdown. view.js recounts the days in the visitor's browser, so a cached page
 * still shows the right number.
 *
 * @param array    $attributes
 * @param string   $content
 * @param WP_Block $block
 * @return string
 */
function timeline_next_block_render( $attributes, $content, $block ) {
	$post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
	$post    = $post_id ? get_post( $post_id ) : null;
	if ( ! $post ) {
		return '';
	}
	$today = current_datetime()->format( 'Y-m-d' );
	$next  = null;
	foreach ( timeline_prepare_events( timeline_collect_events( parse_blocks( $post->post_content ) ), $today ) as $item ) {
		if ( $item['start'] && ! $item['done'] ) {
			$next = $item;
			break;
		}
	}
	if ( ! $next ) {
		return '';
	}

	$event = $next['event'];
	$title = esc_html( timeline_field( $event, 'title' ) );
	$url   = esc_url( timeline_field( $event, 'url' ) );
	$title = $url !== ''
		? '<a class="bf-kal-next-title" href="' . $url . '"' . ( ! empty( $event['newTab'] ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . $title . '</a>'
		: '<span class="bf-kal-next-title">' . $title . '</span>';
	$meta  = timeline_full_date( $next );
	$place = timeline_field( $event, 'place' );
	if ( $place !== '' ) {
		$meta .= ' · ' . $place;
	}

	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bf-kal-next' ) )
		. ' data-start="' . timeline_day_string( $next['start'] ) . '" data-end="' . timeline_day_string( $next['end'] ) . '">'
		. '<p class="bf-kal-next-label">Najbliższe wydarzenie · <span class="bf-kal-next-when">' . esc_html( timeline_countdown( $next, $today ) ) . '</span></p>'
		. $title
		. '<p class="bf-kal-next-meta">' . esc_html( $meta ) . '</p>'
		. '</div>';
}

/**
 * Events of every calendar block in a list of parsed blocks, nested ones included.
 *
 * @param array[] $blocks
 * @return array[]
 */
function timeline_collect_events( $blocks ) {
	$events = array();
	foreach ( $blocks as $block ) {
		if ( $block['blockName'] === 'blogfeatures/timeline' && isset( $block['attrs']['events'] ) && is_array( $block['attrs']['events'] ) ) {
			$events = array_merge( $events, $block['attrs']['events'] );
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$events = array_merge( $events, timeline_collect_events( $block['innerBlocks'] ) );
		}
	}
	return $events;
}

/**
 * "za 8 dni", "jutro", or "trwa" once the event has started. Same rule as view.js.
 *
 * @param array  $item  Prepared event with a start date.
 * @param string $today YYYY-MM-DD.
 * @return string
 */
function timeline_countdown( $item, $today ) {
	$from = new DateTimeImmutable( $today );
	$to   = new DateTimeImmutable( timeline_day_string( $item['start'] ) );
	$days = (int) $from->diff( $to )->format( '%r%a' );
	if ( $days > 1 ) {
		return 'za ' . $days . ' dni';
	}
	return $days === 1 ? 'jutro' : 'trwa';
}

/* ---------------------------------------------------------------------------------------
 * Legacy shortcode
 * ------------------------------------------------------------------------------------- */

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
 * shortcode keep working until they are switched to the block. These events have a text date
 * only, so they are listed in saved order without year and month headings or filters.
 */
function timeline_render() {
	// Same stylesheet the block uses; registered from block.json on init.
	wp_enqueue_style( 'blogfeatures-timeline-style' );

	$events = array();
	foreach ( timeline_get_events() as $event ) {
		if ( is_scalar( $event ) ) {
			$event = timeline_parse_text_event( $event );
			if ( $event ) {
				$events[] = $event;
			}
		}
	}
	$html = timeline_render_calendar( timeline_prepare_events( $events, current_datetime()->format( 'Y-m-d' ) ), '' );
	return $html === '' ? '' : '<div class="bf-kal">' . $html . '</div>';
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
