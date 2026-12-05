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

	/*
	 * Clean pasted HTML down to what the toolbar can create: paragraphs, line
	 * breaks, bold, italic, lists and links. Everything else (headings, fonts,
	 * colours, sizes, images, tables, Word code) is removed, keeping the text.
	 */
	var BLOCKS = /^(P|DIV|H[1-6]|BLOCKQUOTE|PRE|TR|SECTION|ARTICLE|HEADER|FOOTER|ASIDE|FIGURE|FIGCAPTION|DT|DD|ADDRESS)$/;
	var DROP = /^(SCRIPT|STYLE|META|LINK|TITLE|HEAD|IMG|PICTURE|VIDEO|AUDIO|IFRAME|OBJECT|EMBED|SVG|CANVAS|INPUT|BUTTON|SELECT|TEXTAREA|NOSCRIPT|TEMPLATE)$/;

	function safeHref( href ) {
		href = ( href || '' ).trim();
		return /^(https?:|mailto:|tel:|\/|#)/i.test( href ) ? href : '';
	}

	function cleanNodes( from, to ) {
		Array.prototype.forEach.call( from.childNodes, function ( node ) {
			if ( 3 === node.nodeType ) {
				to.appendChild( document.createTextNode( node.nodeValue.replace( /\s+/g, ' ' ) ) );
				return;
			}
			if ( 1 !== node.nodeType ) {
				return; // Comments, including Word's conditional code.
			}
			var tag = node.tagName.toUpperCase();
			var style = ( node.getAttribute( 'style' ) || '' ).toLowerCase();
			if ( DROP.test( tag ) || /mso-list:\s*ignore|display:\s*none/.test( style ) ) {
				return; // Hidden bits and Word's own list bullets.
			}
			if ( node.tagName.indexOf( ':' ) > -1 ) {
				cleanNodes( node, to ); // Word's o:p and similar tags: keep any text.
				return;
			}
			var el = null;
			var weight = ( style.match( /font-weight:\s*(\w+)/ ) || [] )[1];
			var notBold = weight && ( 'normal' === weight || parseInt( weight, 10 ) < 600 );
			if ( 'BR' === tag ) {
				to.appendChild( document.createElement( 'br' ) );
				return;
			} else if ( 'UL' === tag || 'OL' === tag || 'LI' === tag ) {
				el = document.createElement( tag.toLowerCase() );
			} else if ( BLOCKS.test( tag ) ) {
				el = document.createElement( 'p' );
			} else if ( 'A' === tag && safeHref( node.getAttribute( 'href' ) ) ) {
				el = document.createElement( 'a' );
				el.setAttribute( 'href', safeHref( node.getAttribute( 'href' ) ) );
			} else if ( ( 'B' === tag || 'STRONG' === tag ) && ! notBold ) {
				el = document.createElement( 'strong' );
			} else if ( 'I' === tag || 'EM' === tag ) {
				el = document.createElement( 'em' );
			} else if ( 'SPAN' === tag || 'FONT' === tag ) {
				// Google Docs marks bold and italic with styles on spans.
				if ( weight && ! notBold ) {
					el = document.createElement( 'strong' );
				} else if ( /font-style:\s*italic/.test( style ) ) {
					el = document.createElement( 'em' );
				}
			}
			if ( ! el ) {
				cleanNodes( node, to ); // Keep the text, lose the tag.
				return;
			}
			cleanNodes( node, el );
			to.appendChild( el );
		} );
	}

	function cleanPaste( html ) {
		var doc = new DOMParser().parseFromString( html, 'text/html' );
		var out = document.createElement( 'div' );
		cleanNodes( doc.body, out );
		// No paragraphs inside paragraphs or list items.
		out.querySelectorAll( 'p p, li p' ).forEach( function ( p ) {
			while ( p.firstChild ) {
				p.parentNode.insertBefore( p.firstChild, p );
			}
			p.parentNode.removeChild( p );
		} );
		// Drop paragraphs and formatting left empty.
		out.querySelectorAll( 'p, strong, em, a, li' ).forEach( function ( el ) {
			if ( ! el.textContent.trim() && ! el.querySelector( 'br' ) ) {
				el.parentNode.removeChild( el );
			}
		} );
		return out.innerHTML.trim();
	}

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
				// Keep only what the toolbar can create, so pasted text matches the site.
				if ( ! e.clipboardData ) {
					return;
				}
				e.preventDefault();
				var html = e.clipboardData.getData( 'text/html' );
				var clean = html ? cleanPaste( html ) : '';
				if ( clean ) {
					document.execCommand( 'insertHTML', false, clean );
				} else {
					document.execCommand( 'insertText', false, e.clipboardData.getData( 'text/plain' ) );
				}
				sync();
			} );

			// Show which formatting is applied where the cursor is.
			var inLink = function () {
				var sel = window.getSelection();
				var node = sel && sel.rangeCount ? sel.getRangeAt( 0 ).commonAncestorContainer : null;
				var a = closest( node && 1 !== node.nodeType ? node.parentNode : node, 'a' );
				return a && area.contains( a ) ? a : null;
			};
			var refresh = function () {
				var sel = window.getSelection();
				var inside = sel && sel.rangeCount && area.contains( sel.getRangeAt( 0 ).commonAncestorContainer );
				bar.querySelectorAll( 'button[data-cmd]' ).forEach( function ( b ) {
					var cmd = b.getAttribute( 'data-cmd' );
					var on = false;
					if ( inside ) {
						if ( 'createLink' === cmd ) {
							on = !! inLink();
						} else if ( 'unlink' !== cmd ) {
							try {
								on = document.queryCommandState( cmd );
							} catch ( err ) {}
						}
					}
					if ( 'unlink' === cmd ) {
						b.disabled = ! ( inside && inLink() );
					} else {
						b.classList.toggle( 'is-active', on );
						b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
					}
				} );
			};
			document.addEventListener( 'selectionchange', refresh );
			area.addEventListener( 'input', refresh );
			refresh();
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
				if ( 'unlink' === cmd ) {
					// Remove the whole link the cursor is in, even with nothing selected.
					var a = inLink();
					if ( a ) {
						var range = document.createRange();
						range.selectNodeContents( a );
						var s = window.getSelection();
						s.removeAllRanges();
						s.addRange( range );
					}
				}
				document.execCommand( cmd, false, null );
				sync();
				refresh();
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
		var focus = media.querySelector( '[data-mp-focus]' );
		if ( focus ) {
			setFocus( focus, '' );
			focus.hidden = true;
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
		// A new photo: show it in the focus picker, starting from the middle.
		var focusBox = media ? media.querySelector( '[data-mp-focus]' ) : null;
		if ( focusBox && n && window.URL && URL.createObjectURL ) {
			focusBox.querySelector( '.mp-focus-frame img' ).src = URL.createObjectURL( input.files[0] );
			setFocus( focusBox, '' );
			focusBox.hidden = false;
		}
		if ( gallery ) {
			note.textContent = 1 === n ? ( t.newImage || 'New image chosen.' ) : ( t.newImages || '%d new images chosen.' ).replace( '%d', n );
		} else {
			note.textContent = /image/.test( input.accept || '' ) ? ( t.newImage || 'New image chosen.' ) : ( t.newFile || 'New file chosen.' );
		}
		markDirty();
	} );

	/* Focus point: tap the most important part of a photo */
	function setFocus( box, value ) {
		var input = box.querySelector( '[data-mp-focus-value]' );
		var dot = box.querySelector( '.mp-focus-dot' );
		var reset = box.querySelector( '[data-mp-focus-reset]' );
		input.value = value;
		if ( value ) {
			var p = value.split( ' ' );
			dot.style.left = p[0];
			dot.style.top = p[1];
		}
		dot.hidden = ! value;
		if ( reset ) {
			reset.hidden = ! value;
		}
		markDirty();
	}
	function focusAt( box, x, y ) {
		x = Math.max( 0, Math.min( 100, Math.round( x ) ) );
		y = Math.max( 0, Math.min( 100, Math.round( y ) ) );
		setFocus( box, x + '% ' + y + '%' );
	}
	document.addEventListener( 'click', function ( e ) {
		var reset = closest( e.target, '[data-mp-focus-reset]' );
		if ( reset ) {
			setFocus( closest( reset, '[data-mp-focus]' ), '' );
			return;
		}
		var frame = closest( e.target, '[data-mp-focus-frame]' );
		if ( ! frame ) {
			return;
		}
		var img = frame.querySelector( 'img' );
		var r = img.getBoundingClientRect();
		if ( ! r.width || ! r.height ) {
			return;
		}
		focusAt( closest( frame, '[data-mp-focus]' ), ( e.clientX - r.left ) / r.width * 100, ( e.clientY - r.top ) / r.height * 100 );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var frame = closest( e.target, '[data-mp-focus-frame]' );
		var keys = { ArrowLeft: [ -5, 0 ], ArrowRight: [ 5, 0 ], ArrowUp: [ 0, -5 ], ArrowDown: [ 0, 5 ] };
		if ( ! frame || ! keys[ e.key ] ) {
			return;
		}
		e.preventDefault();
		var box = closest( frame, '[data-mp-focus]' );
		var p = ( box.querySelector( '[data-mp-focus-value]' ).value || '50% 50%' ).split( ' ' );
		focusAt( box, parseFloat( p[0] ) + keys[ e.key ][0], parseFloat( p[1] ) + keys[ e.key ][1] );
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
		form.addEventListener( 'submit', function ( e ) {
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
			var submit = ( e && e.submitter ) || form.querySelector( '[type=submit]' );
			if ( submit ) {
				submit.setAttribute( 'aria-disabled', 'true' );
				submit.style.opacity = '.7';
			}
		} );
	} );

	// Forms that ask first, such as Discard draft.
	document.querySelectorAll( 'form[data-mp-confirm]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			if ( ! window.confirm( form.getAttribute( 'data-mp-confirm' ) ) ) {
				e.preventDefault();
			}
		} );
	} );

	// "…" menus: one open at a time; close on an outside click or Escape.
	document.addEventListener( 'click', function ( e ) {
		document.querySelectorAll( 'details.mp-more[open]' ).forEach( function ( d ) {
			if ( ! d.contains( e.target ) ) {
				d.removeAttribute( 'open' );
			}
		} );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		document.querySelectorAll( 'details.mp-more[open]' ).forEach( function ( d ) {
			d.removeAttribute( 'open' );
			d.querySelector( 'summary' ).focus();
		} );
	} );

	// After "Saved", tidy the address so a refresh doesn't show the message again.
	if ( window.history.replaceState && /[?&](saved|deleted)=/.test( window.location.search ) ) {
		var url = new URL( window.location.href );
		url.searchParams.delete( 'saved' );
		url.searchParams.delete( 'deleted' );
		window.history.replaceState( null, '', url.toString() );
	}

	initRich( document );
} )();
