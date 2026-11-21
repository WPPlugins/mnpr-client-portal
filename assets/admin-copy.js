/* MNPR Client Portal – Copy buttons for shortcodes and code snippets */
( function () {
	'use strict';

	function fallbackCopy( text ) {
		var ta = document.createElement( 'textarea' );
		ta.value = text;
		ta.setAttribute( 'readonly', '' );
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild( ta );
		ta.select();
		var ok = false;
		try {
			ok = document.execCommand( 'copy' );
		} catch ( err ) {
			ok = false;
		}
		document.body.removeChild( ta );
		return ok;
	}

	function done( btn, ok ) {
		// Buttons with an icon keep it: only their [data-copy-label] text changes.
		var target = btn.querySelector( '[data-copy-label]' ) || btn;
		var label = btn.getAttribute( 'data-label' ) || target.textContent;
		btn.setAttribute( 'data-label', label );
		target.textContent = ok ? ( btn.getAttribute( 'data-done' ) || 'Copied' ) : ( btn.getAttribute( 'data-failed' ) || 'Select and copy' );
		btn.classList.toggle( 'is-copied', ok );
		btn.classList.toggle( 'is-done', ok );
		var live = document.getElementById( 'mnprcp-copy-live' );
		if ( live ) {
			live.textContent = target.textContent;
		}
		clearTimeout( btn._mnprcpTimer );
		btn._mnprcpTimer = setTimeout( function () {
			target.textContent = label;
			btn.classList.remove( 'is-copied' );
			btn.classList.remove( 'is-done' );
		}, 2000 );
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '[data-mnprcp-copy]' ) : null;
		if ( ! btn ) {
			return;
		}
		e.preventDefault();
		var row = btn.closest( '.mnprcp-snip' );
		var code = row ? row.querySelector( 'code' ) : null;
		var text = btn.getAttribute( 'data-mnprcp-copy' ) || ( code ? code.textContent : '' );
		if ( ! text ) {
			return;
		}
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( function () {
				done( btn, true );
			}, function () {
				done( btn, fallbackCopy( text ) );
			} );
		} else {
			done( btn, fallbackCopy( text ) );
		}
	} );

	document.addEventListener( 'DOMContentLoaded', function () {
		if ( ! document.getElementById( 'mnprcp-copy-live' ) ) {
			var live = document.createElement( 'div' );
			live.id = 'mnprcp-copy-live';
			live.className = 'screen-reader-text';
			live.setAttribute( 'aria-live', 'polite' );
			document.body.appendChild( live );
		}
	} );
}() );
