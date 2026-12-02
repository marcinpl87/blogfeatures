<?php
/**
 * Loaded by the Books Carousel must-use plugin, ../books-carousel.php.
 * WordPress only runs PHP files that sit directly in mu-plugins, not files in a subfolder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'bf_books_register' );

function bf_books_register() {
	register_block_type(
		__DIR__,
		array(
			'render_callback' => 'bf_books_render',
		)
	);
}

/**
 * One block, one carousel. Each render gets its own id, so view.js and the
 * arrow buttons only ever touch their own track when a page holds several carousels.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function bf_books_render( $attributes ) {
	$cards = array();
	if ( isset( $attributes['items'] ) && is_array( $attributes['items'] ) ) {
		foreach ( $attributes['items'] as $item ) {
			$card = bf_books_card( $item );
			if ( $card !== '' ) {
				$cards[] = $card;
			}
		}
	}
	if ( ! $cards ) {
		return '';
	}

	$id       = wp_unique_id( 'bf-books-' );
	$track_id = $id . '-track';
	$heading  = isset( $attributes['heading'] ) && is_scalar( $attributes['heading'] ) ? trim( (string) $attributes['heading'] ) : '';

	$html = '<section ' . get_block_wrapper_attributes(
		array(
			'class'      => 'bf-books',
			'id'         => $id,
			'aria-label' => $heading !== '' ? $heading : 'Karuzela książek',
		)
	) . '>';
	if ( $heading !== '' ) {
		$html .= '<h2 class="bf-books-heading">' . esc_html( $heading ) . '</h2>';
	}
	$html .= '<div class="bf-books-frame">';
	$html .= bf_books_nav( 'prev', $track_id );
	$html .= bf_books_nav( 'next', $track_id );
	$html .= '<div class="bf-books-track" id="' . esc_attr( $track_id ) . '">' . implode( '', $cards ) . '</div>';
	$html .= '</div></section>';
	return $html;
}

/**
 * @param string $dir      prev or next.
 * @param string $track_id
 * @return string
 */
function bf_books_nav( $dir, $track_id ) {
	$label = $dir === 'prev' ? 'Poprzednie książki' : 'Następne książki';
	$path  = $dir === 'prev' ? 'M15 19l-7-7 7-7' : 'M9 5l7 7-7 7';
	// Prev starts disabled because the track starts at the left edge. view.js keeps both in sync.
	$disabled = $dir === 'prev' ? ' disabled' : '';
	return '<button type="button" class="bf-books-nav bf-books-nav--' . $dir . '" data-dir="' . $dir . '" aria-controls="' . esc_attr( $track_id ) . '" aria-label="' . esc_attr( $label ) . '"' . $disabled . '>'
		. '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="' . $path . '" stroke-linecap="round" stroke-linejoin="round"/></svg>'
		. '</button>';
}

/**
 * @param mixed $item
 * @return string Empty when the tile has neither a title nor an image.
 */
function bf_books_card( $item ) {
	if ( ! is_array( $item ) ) {
		return '';
	}

	$tag          = bf_books_text( $item, 'tag' );
	$price        = bf_books_text( $item, 'price' );
	$image        = esc_url( bf_books_text( $item, 'image' ) );
	$title        = bf_books_text( $item, 'title' );
	$desc         = bf_books_text( $item, 'description' );
	$author       = bf_books_text( $item, 'author' );
	$button_label = bf_books_text( $item, 'buttonLabel' );
	$button_url   = esc_url( bf_books_text( $item, 'buttonUrl' ) );

	if ( $title === '' && $image === '' ) {
		return '';
	}

	$html  = '<article class="bf-books-card"><div class="bf-books-body">';
	$html .= '<div class="bf-books-media">';
	if ( $tag !== '' ) {
		$html .= '<span class="bf-books-tag">'
			. '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" stroke-linecap="round" stroke-linejoin="round"/></svg>'
			. esc_html( $tag ) . '</span>';
	}
	if ( $price !== '' ) {
		$html .= '<span class="bf-books-price">' . esc_html( $price ) . '</span>';
	}
	if ( $image !== '' ) {
		$html .= '<img class="bf-books-img" src="' . $image . '" alt="' . esc_attr( $title ) . '" loading="lazy" decoding="async">';
	}
	$html .= '</div><div class="bf-books-text">';
	if ( $author !== '' ) {
		$html .= '<p class="bf-books-author">' . esc_html( $author ) . '</p>';
	}
	if ( $title !== '' ) {
		$html .= '<h3 class="bf-books-title" title="' . esc_attr( $title ) . '">' . esc_html( $title ) . '</h3>';
	}
	if ( $desc !== '' ) {
		$html .= '<p class="bf-books-desc">' . esc_html( $desc ) . '</p>';
	}
	$html .= '</div></div>';

	if ( $button_url !== '' ) {
		if ( $button_label === '' ) {
			$button_label = 'Poznaj książkę';
		}
		$html .= '<div class="bf-books-footer"><a class="bf-books-button" href="' . $button_url . '">'
			. '<span>' . esc_html( $button_label ) . '</span><span aria-hidden="true">→</span></a></div>';
	}
	$html .= '</article>';
	return $html;
}

/**
 * @param array  $item
 * @param string $key
 * @return string
 */
function bf_books_text( $item, $key ) {
	if ( ! isset( $item[ $key ] ) || ! is_scalar( $item[ $key ] ) ) {
		return '';
	}
	return trim( str_replace( array( "\r\n", "\r" ), "\n", (string) $item[ $key ] ) );
}
