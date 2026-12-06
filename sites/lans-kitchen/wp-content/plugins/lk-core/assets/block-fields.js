/**
 * Lan's Kitchen – inline format "Restaurant detail" for the block editor (lk-core, includes/block-fields.php).
 * Toolbar button (store icon) in paragraphs, headings and list items: inserts the phone, email, address, opening
 * hours… of Settings › Lan's Kitchen as a token. The front always shows the current value from Settings.
 * No build step: plain wp.* globals.
 */
( function ( wp ) {
	if ( ! wp || ! wp.richText || ! wp.blockEditor || ! wp.components || ! wp.element ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var fields = window.lkBusinessFields || [];
	var name = 'lk/business-field';

	function insertField( props, field ) {
		var text = field.text || field.label;
		var piece = wp.richText.applyFormat(
			wp.richText.create( { text: text } ),
			{ type: name, attributes: { field: field.key, link: field.link ? 'yes' : 'no' } },
			0,
			text.length
		);
		props.onChange( wp.richText.insert( props.value, piece ) );
	}

	function Edit( props ) {
		return el(
			wp.blockEditor.BlockControls,
			{ group: 'other' },
			el(
				wp.components.ToolbarGroup,
				null,
				el( wp.components.ToolbarDropdownMenu, {
					icon: 'store',
					label: __( 'Insert restaurant detail (from Settings › Lan’s Kitchen)', 'lk' ),
					controls: fields.map( function ( field ) {
						return {
							title: field.label + ': ' + field.text,
							onClick: function () {
								insertField( props, field );
							},
						};
					} ),
				} )
			)
		);
	}

	wp.richText.registerFormatType( name, {
		title: __( 'Restaurant detail', 'lk' ),
		tagName: 'span',
		className: 'lk-field',
		attributes: { field: 'data-lk-field', link: 'data-lk-link' },
		edit: Edit,
	} );
} )( window.wp );
