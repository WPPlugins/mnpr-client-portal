/* MNPR Client Portal */
( function () {
	'use strict';

	var t = window.mnprcpStrings || {};

	function closest( el, sel ) {
		return el && el.closest ? el.closest( sel ) : null;
	}

	/* Mobile menu */
	var toggle = document.querySelector( '.mp-menu-toggle' );
	var shell = document.querySelector( '.mp-shell' );
	if ( toggle && shell ) {
		toggle.addEventListener( 'click', function () {
			var open = shell.classList.toggle( 'is-menu-open' );
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( shell.classList.contains( 'is-menu-open' ) && ! closest( e.target, '.mp-sidebar' ) && ! closest( e.target, '.mp-menu-toggle' ) ) {
				shell.classList.remove( 'is-menu-open' );
				toggle.setAttribute( 'aria-expanded', 'false' );
			}
		} );
	}

	/* Show/hide password */
	document.addEventListener( 'click', function ( e ) {
		var btn = closest( e.target, '.mp-password-toggle' );
		if ( ! btn ) {
			return;
		}
		var input = document.getElementById( btn.getAttribute( 'data-target' ) );
		if ( input ) {
			var show = 'password' === input.type;
			input.type = show ? 'text' : 'password';
			btn.textContent = show ? ( t.hide || 'Hide' ) : ( t.show || 'Show' );
		}
	} );

	/* Rich text */
	function initRich( root ) {
		root.querySelectorAll( '[data-mp-rich]' ).forEach( function ( wrap ) {
			if ( wrap.classList.contains( 'is-ready' ) ) {
				return;
			}
			var bar = wrap.querySelector( '.mp-rich-bar' );
			var area = wrap.querySelector( '.mp-rich-area' );
			var source = wrap.querySelector( '.mp-rich-source' );
			if ( ! bar || ! area || ! source ) {
				return;
			}
			area.innerHTML = source.value;
			bar.hidden = false;
			area.hidden = false;
			wrap.classList.add( 'is-ready' );
			try {
				document.execCommand( 'defaultParagraphSeparator', false, 'p' );
			} catch ( err ) {}

			var sync = function () {
				source.value = area.innerHTML.replace( /^(<br\s*\/?>|\s)+$/i, '' );
			};
			area.addEventListener( 'input', sync );
			area.addEventListener( 'blur', sync );
			area.addEventListener( 'paste', function ( e ) {
				// Paste as plain text so formatting from Word or websites doesn't come along.
				if ( e.clipboardData ) {
					e.preventDefault();
					document.execCommand( 'insertText', false, e.clipboardData.getData( 'text/plain' ) );
				}
			} );
			bar.addEventListener( 'mousedown', function ( e ) {
				e.preventDefault(); // Keep the selection in the editor.
			} );
			bar.addEventListener( 'click', function ( e ) {
				var b = closest( e.target, 'button[data-cmd]' );
				if ( ! b ) {
					return;
				}
				area.focus();
				var cmd = b.getAttribute( 'data-cmd' );
				if ( 'createLink' === cmd ) {
					// Ask for the address in the page (no browser pop-up), remembering the selection.
					var sel = window.getSelection();
					savedRange = sel && sel.rangeCount ? sel.getRangeAt( 0 ).cloneRange() : null;
					linkBar.hidden = false;
					linkInput.value = '';
					linkInput.focus();
					return;
				}
				document.execCommand( cmd, false, null );
				sync();
			} );

			var linkBar = wrap.querySelector( '.mp-rich-link' );
			var linkInput = linkBar ? linkBar.querySelector( 'input' ) : null;
			var savedRange = null;
			var addLink = function () {
				var url = linkInput.value.trim();
				linkBar.hidden = true;
				area.focus();
				if ( savedRange ) {
					var sel = window.getSelection();
					sel.removeAllRanges();
					sel.addRange( savedRange );
				}
				if ( url ) {
					if ( ! /^(https?:|mailto:|tel:|\/|#)/i.test( url ) ) {
						url = 'https://' + url;
					}
					if ( savedRange && savedRange.collapsed ) {
						document.execCommand( 'insertHTML', false, '<a href="' + url.replace( /"/g, '&quot;' ) + '">' + url.replace( /</g, '&lt;' ) + '</a>' );
					} else {
						document.execCommand( 'createLink', false, url );
					}
				}
				sync();
			};
			if ( linkBar ) {
				linkBar.querySelector( '[data-link-add]' ).addEventListener( 'click', addLink );
				linkBar.querySelector( '[data-link-cancel]' ).addEventListener( 'click', function () {
					linkBar.hidden = true;
					area.focus();
				} );
				linkInput.addEventListener( 'keydown', function ( e ) {
					if ( 'Enter' === e.key ) {
						e.preventDefault();
						addLink();
					} else if ( 'Escape' === e.key ) {
						linkBar.hidden = true;
						area.focus();
					}
				} );
			}
		} );
	}

	/* Single image/file pickers */
	document.addEventListener( 'click', function ( e ) {
		var btn = closest( e.target, '[data-mp-media-remove]' );
		if ( ! btn ) {
			return;
		}
		var media = closest( btn, '[data-mp-media]' );
		media.querySelector( '[data-mp-media-id]' ).value = '';
		var current = media.querySelector( '.mp-media-current' );
		current.hidden = true;
		var img = current.querySelector( 'img, a' );
		if ( img ) {
			img.remove();
		}
		markDirty();
	} );

	document.addEventListener( 'change', function ( e ) {
		var input = e.target;
		if ( 'file' !== input.type ) {
			return;
		}
		var media = closest( input, '[data-mp-media]' );
		var gallery = closest( input, '[data-mp-gallery]' );
		var note = ( media || gallery ) ? ( media || gallery ).querySelector( '.mp-media-note' ) : null;
		if ( ! note ) {
			return;
		}
		var n = input.files ? input.files.length : 0;
		note.hidden = 0 === n;
		if ( gallery ) {
			note.textContent = 1 === n ? ( t.newImage || 'New image chosen.' ) : ( t.newImages || '%d new images chosen.' ).replace( '%d', n );
		} else {
			note.textContent = /image/.test( input.accept || '' ) ? ( t.newImage || 'New image chosen.' ) : ( t.newFile || 'New file chosen.' );
		}
		markDirty();
	} );

	/* Move up/down and remove (gallery items and repeater rows) */
	document.addEventListener( 'click', function ( e ) {
		var move = closest( e.target, '[data-mp-move]' );
		var remove = closest( e.target, '[data-mp-remove]' );
		var btn = move || remove;
		if ( ! btn ) {
			return;
		}
		var item = closest( btn, '.mp-row, .mp-gallery-item' );
		if ( ! item ) {
			return;
		}
		if ( remove ) {
			item.remove();
		} else if ( 'up' === btn.getAttribute( 'data-mp-move' ) && item.previousElementSibling ) {
			item.parentNode.insertBefore( item, item.previousElementSibling );
			btn.focus();
		} else if ( 'down' === btn.getAttribute( 'data-mp-move' ) && item.nextElementSibling ) {
			item.parentNode.insertBefore( item.nextElementSibling, item );
			btn.focus();
		}
		markDirty();
	} );

	/* Repeater: add row */
	var rowCounter = Date.now();
	document.addEventListener( 'click', function ( e ) {
		var btn = closest( e.target, '[data-mp-add-row]' );
		if ( ! btn ) {
			return;
		}
		var rep = closest( btn, '[data-mp-repeater]' );
		var tpl = rep.querySelector( ':scope > template' );
		var rows = rep.querySelector( ':scope > .mp-rows' );
		var max = parseInt( rep.getAttribute( 'data-max' ), 10 ) || 0;
		if ( max && rows.children.length >= max ) {
			return;
		}
		// Each level has its own placeholder, so nested repeaters' placeholders are left alone.
		var placeholder = rep.getAttribute( 'data-placeholder' );
		var html = tpl.innerHTML.split( placeholder ).join( String( ++rowCounter ) );
		var holder = document.createElement( 'div' );
		holder.innerHTML = html;
		var row = holder.firstElementChild;
		rows.appendChild( row );
		initRich( row );
		var first = row.querySelector( 'input:not([type=hidden]), select, textarea' );
		if ( first ) {
			first.focus();
		}
		markDirty();
	} );

	/* Form submit: copy editor content and stop double submits */
	function markDirty() {}
	document.querySelectorAll( '[data-mp-form]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function () {
			form.querySelectorAll( '[data-mp-rich]' ).forEach( function ( wrap ) {
				var area = wrap.querySelector( '.mp-rich-area' );
				var source = wrap.querySelector( '.mp-rich-source' );
				if ( area && source && wrap.classList.contains( 'is-ready' ) ) {
					source.value = area.innerHTML;
				}
			} );
			if ( form.getAttribute( 'data-submitting' ) ) {
				return;
			}
			form.setAttribute( 'data-submitting', '1' );
			var submit = form.querySelector( '[type=submit]' );
			if ( submit ) {
				submit.setAttribute( 'aria-disabled', 'true' );
				submit.style.opacity = '.7';
			}
		} );
	} );

	initRich( document );
} )();
