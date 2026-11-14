/* MNPR Client Portal – Appearance and Coming soon screens */
( function ( $ ) {
	'use strict';

	$( '.mnprcp-color' ).wpColorPicker();

	if ( ! window.wp || ! wp.media ) {
		return;
	}
	document.querySelectorAll( '[data-mnprcp-logo]' ).forEach( function ( box ) {
		var input = box.querySelector( 'input[type=hidden]' );
		var preview = box.querySelector( '.mnprcp-logo-preview' );
		var removeBtn = box.querySelector( '[data-logo-remove]' );
		var frame;

		box.querySelector( '[data-logo-choose]' ).addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = wp.media( { library: { type: 'image' }, multiple: false } );
				frame.on( 'select', function () {
					var att = frame.state().get( 'selection' ).first().toJSON();
					var url = att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url;
					input.value = att.id;
					preview.innerHTML = '';
					var img = document.createElement( 'img' );
					img.src = url;
					img.alt = '';
					preview.appendChild( img );
					preview.hidden = false;
					removeBtn.hidden = false;
				} );
			}
			frame.open();
		} );

		removeBtn.addEventListener( 'click', function () {
			input.value = '';
			preview.innerHTML = '';
			preview.hidden = true;
			removeBtn.hidden = true;
		} );
	} );
}( jQuery ) );
