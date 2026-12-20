/**
 * Logo picker in the Nagłówek strony dashboard widget.
 */
jQuery( function ( $ ) {
	var frame;
	var $id = $( '#site_header_logo_id' );
	var $preview = $( '#site-header-logo-preview' );
	var $remove = $( '#site-header-logo-remove' );

	$( '#site-header-logo-choose' ).on( 'click', function ( e ) {
		e.preventDefault();
		if ( ! frame ) {
			frame = wp.media( {
				title: 'Wybierz logo',
				button: { text: 'Użyj jako logo' },
				library: { type: 'image' },
				multiple: false,
			} );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				var url = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
				$id.val( a.id );
				$preview.empty().append( $( '<img>' ).attr( { src: url, alt: '' } ).css( { maxHeight: '64px', width: 'auto' } ) );
				$remove.prop( 'hidden', false );
			} );
		}
		frame.open();
	} );

	$remove.on( 'click', function ( e ) {
		e.preventDefault();
		$id.val( '' );
		$preview.empty();
		$remove.prop( 'hidden', true );
	} );
} );
