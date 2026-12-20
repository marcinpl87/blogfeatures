/**
 * The header blocks are rendered on the server from the dashboard settings.
 * The editor shows that same output; there is nothing to edit inside the block.
 */
( function ( blocks, element, blockEditor, ServerSideRender ) {
	var el = element.createElement;

	[ 'header-contact', 'header-logo', 'header-social' ].forEach( function ( slug ) {
		var name = 'blogfeatures/' + slug;
		blocks.registerBlockType( name, {
			edit: function ( props ) {
				return el(
					'div',
					blockEditor.useBlockProps(),
					el( ServerSideRender, { block: name, attributes: props.attributes } )
				);
			},
			save: function () {
				return null;
			},
		} );
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.serverSideRender );
