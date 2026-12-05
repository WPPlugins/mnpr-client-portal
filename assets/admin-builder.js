/* MNPR Client Portal – Content screen (setup builder) */
( function ( $ ) {
	'use strict';

	var data = window.mnprcpBuilder;
	var root = document.getElementById( 'mnprcp-builder' );
	if ( ! data || ! root ) {
		return;
	}
	var S = data.strings;
	var cfg = JSON.parse( JSON.stringify( data.config ) );
	cfg.sections = cfg.sections || [];
	cfg.pages = cfg.pages || [];
	cfg.site_details = cfg.site_details || { label: S.siteDetails, fields: [] };
	cfg.site_details.fields = cfg.site_details.fields || [];
	// Empty settings come from PHP as [] rather than {}: make keyed settings objects
	// again, or values set on them would be lost when saved.
	cfg.sections.forEach( function ( s ) {
		if ( ! s.schema_map || Array.isArray( s.schema_map ) ) {
			s.schema_map = {};
		}
		if ( ! s.supports || Array.isArray( s.supports ) ) {
			s.supports = { title: true, editor: false, thumbnail: false };
		}
	} );
	cfg.pages.forEach( function ( p ) {
		p.fields = p.fields || [];
	} );

	var types = {};
	data.types.forEach( function ( t ) {
		types[ t.name ] = t;
	} );

	// What's selected: a page, a list (section) or Business details, and which tab.
	var sel = cfg.pages.length ? { kind: 'page', i: 0 } : ( cfg.sections.length ? { kind: 'list', i: 0 } : { kind: 'site', i: 0 } );
	var tab = 'fields';
	if ( '__site' === data.focus ) {
		sel = { kind: 'site', i: 0 };
	} else if ( data.focus ) {
		cfg.sections.forEach( function ( s, i ) {
			if ( s.label === data.focus ) {
				sel = { kind: 'list', i: i };
			}
		} );
		cfg.pages.forEach( function ( p, i ) {
			if ( p.label === data.focus ) {
				sel = { kind: 'page', i: i };
			}
		} );
	}
	if ( data.tab && [ 'fields', 'content', 'web', 'settings' ].indexOf( data.tab ) !== -1 ) {
		tab = data.tab;
	}
	if ( data.select ) {
		var parts = String( data.select ).split( ':' );
		if ( 'site' === parts[ 0 ] ) {
			sel = { kind: 'site', i: 0 };
		} else if ( 'page' === parts[ 0 ] ) {
			cfg.pages.forEach( function ( p, i ) {
				if ( p.key === parts[ 1 ] ) {
					sel = { kind: 'page', i: i };
				}
			} );
		} else if ( 'list' === parts[ 0 ] ) {
			cfg.sections.forEach( function ( s, i ) {
				if ( s.key === parts[ 1 ] ) {
					sel = { kind: 'list', i: i };
				}
			} );
		}
	}

	var reg = {}; // runtime id -> object (sections, pages, fields) or array (field lists)
	var uid = 0;
	var confirmingRemove = false;
	var addKind = 'page';

	function id( obj ) {
		if ( ! obj.__id ) {
			Object.defineProperty( obj, '__id', { value: 'o' + ( ++uid ), enumerable: false } );
		}
		reg[ obj.__id ] = obj;
		return obj.__id;
	}

	function esc( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function slug( label, max ) {
		var k = String( label || '' ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' );
		k = k.replace( /[^a-z0-9]+/g, '_' ).replace( /^_+|_+$/g, '' );
		if ( k && ! /^[a-z]/.test( k ) ) {
			k = 'f_' + k;
		}
		return k.slice( 0, max || 64 );
	}

	function unique( name, list, self ) {
		var base = name || 'field';
		var n = base;
		var i = 2;
		var taken = function ( v ) {
			return list.some( function ( f ) {
				return f !== self && f.name === v;
			} );
		};
		while ( taken( n ) ) {
			n = base + '_' + i++;
		}
		return n;
	}

	function uniqueKey( key, self ) {
		var base = key || 'page';
		var n = base;
		var i = 2;
		var taken = function ( v ) {
			return cfg.sections.concat( cfg.pages ).some( function ( o ) {
				return o !== self && o.key === v;
			} ) || ( data.reserved.sections || [] ).indexOf( v ) !== -1;
		};
		while ( taken( n ) ) {
			n = ( base + '_' + i++ ).slice( 0, 32 );
		}
		return n;
	}

	// A page's key from its name: "About page" gives "about", not "about_page".
	function pageKey( label ) {
		var k = slug( label, 32 );
		return k.replace( /_page$/, '' ) || k;
	}

	function current() {
		if ( 'page' === sel.kind ) {
			return cfg.pages[ sel.i ] || null;
		}
		if ( 'list' === sel.kind ) {
			return cfg.sections[ sel.i ] || null;
		}
		return cfg.site_details;
	}

	/* ---------------- Icons ---------------- */

	var ICON = {
		page: '<path d="M6 3h9l4 4v14H6z"/><path d="M15 3v4h4"/>',
		list: '<path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
		home: '<path d="M4 21V9l8-6 8 6v12"/><path d="M9 21v-6h6v6"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		copy: '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a1 1 0 0 1 1-1h10"/>',
		dots: '<circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/>',
		grip: '<circle cx="9" cy="6" r="1.3"/><circle cx="15" cy="6" r="1.3"/><circle cx="9" cy="12" r="1.3"/><circle cx="15" cy="12" r="1.3"/><circle cx="9" cy="18" r="1.3"/><circle cx="15" cy="18" r="1.3"/>',
		close: '<path d="M6 6l12 12M18 6L6 18"/>',
		chevron: '<path d="M9 6l6 6-6 6"/>',
		external: '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>'
	};

	function icon( name, size ) {
		var filled = 'grip' === name || 'dots' === name;
		return '<svg width="' + ( size || 16 ) + '" height="' + ( size || 16 ) + '" viewBox="0 0 24 24" fill="' + ( filled ? 'currentColor' : 'none' ) + '" stroke="' + ( filled ? 'none' : 'currentColor' ) + '" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ( ICON[ name ] || ICON.page ) + '</svg>';
	}

	/* ---------------- Dirty state ---------------- */

	var dirtyEl = document.querySelector( '[data-mnprcp-dirty]' );
	var saveBtn = document.querySelector( '[data-mnprcp-save]' );
	var isDirty = false;
	function dirty() {
		isDirty = true;
		if ( dirtyEl ) {
			dirtyEl.hidden = false;
		}
		if ( saveBtn ) {
			saveBtn.disabled = false;
		}
	}
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( isDirty ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );

	/* ---------------- Shortcodes for a field ---------------- */

	function shortcodeFor( f, owner ) {
		var name = f.name || 'field_name';
		if ( 'page' === owner.kind ) {
			return '[mnprcp_page page="' + ( owner.obj.key || 'page' ) + '" name="' + name + '"]';
		}
		if ( 'site' === owner.kind ) {
			return '[mnprcp_site name="' + name + '"]';
		}
		return '[mnprcp_field name="' + name + '"]';
	}

	function owner() {
		return { kind: sel.kind, obj: current() };
	}

	/* ---------------- Rendering ---------------- */

	function render() {
		reg = {};
		var obj = current();
		var html = '<div class="mnprcp-cols">';

		// Left: everything in the portal.
		html += '<nav class="mn-card mnprcp-nav" aria-label="' + esc( S.contentNav ) + '">';
		html += navGroup( S.pagesHeading, cfg.pages, 'page', 'pages', S.noPages );
		html += navGroup( S.listsHeading, cfg.sections, 'list', 'sections', S.noLists );
		html += '<p class="mn-section-label">' + esc( S.everywhereHeading ) + '</p>';
		html += '<ul class="mn-menu"><li><button type="button" class="mn-menu-item' + ( 'site' === sel.kind ? ' is-current' : '' ) + '" data-act="select" data-kind="site" data-i="0">' + icon( 'home' ) + '<span>' + esc( cfg.site_details.label || S.siteDetails ) + '</span></button></li></ul>';
		html += '<button type="button" class="mnprcp-add" data-act="add-open">' + icon( 'plus' ) + esc( S.add ) + '</button>';
		html += '</nav>';

		// Right: the selected page, list or Business details.
		html += '<section class="mn-card mn-card-flush mnprcp-panel">';
		if ( obj ) {
			html += panelHead( obj );
			html += '<div class="mnprcp-panel-body">';
			if ( 'fields' === tab ) {
				html += fieldsTab( obj );
			} else if ( 'content' === tab ) {
				html += contentTab( obj );
			} else if ( 'web' === tab ) {
				html += webTab( obj );
			} else {
				html += settingsTab( obj );
			}
			html += '</div>';
		}
		html += '</section></div>';
		html += addDialog();

		root.innerHTML = html;
		initSortables();
	}

	function navGroup( title, items, kind, sortable, empty ) {
		var h = '<p class="mn-section-label">' + esc( title ) + '</p>';
		h += '<ul class="mn-menu" data-sortable="' + sortable + '">';
		items.forEach( function ( o, i ) {
			var on = sel.kind === kind && sel.i === i;
			h += '<li class="mnprcp-nav-li" data-obj="' + id( o ) + '">' +
				'<span class="mnprcp-nav-handle" title="' + esc( S.dragToReorder ) + '" aria-hidden="true">' + icon( 'grip', 14 ) + '</span>' +
				'<button type="button" class="mn-menu-item' + ( on ? ' is-current' : '' ) + '" data-act="select" data-kind="' + kind + '" data-i="' + i + '">' +
				icon( 'page' === kind ? 'page' : 'list' ) + '<span data-label-of="' + id( o ) + '">' + esc( o.label || ( 'page' === kind ? S.newPage : S.newSection ) ) + '</span>' +
				( false === o.enabled ? '<span class="mn-tag">' + esc( S.off ) + '</span>' : '' ) + '</button></li>';
		} );
		h += '</ul>';
		if ( ! items.length ) {
			h += '<p class="mnprcp-nav-empty">' + esc( empty ) + '</p>';
		}
		return h;
	}

	function kindLine() {
		if ( 'page' === sel.kind ) {
			return S.kindPage;
		}
		if ( 'list' === sel.kind ) {
			return S.kindList;
		}
		return S.kindSite;
	}

	function panelHead( obj ) {
		var fields = 'site' === sel.kind ? cfg.site_details.fields : ( obj.fields || [] );
		var name = obj.label || ( 'page' === sel.kind ? S.newPage : S.newSection );
		var ic = 'page' === sel.kind ? 'page' : ( 'list' === sel.kind ? 'list' : 'home' );
		var h = '<div class="mnprcp-panel-head"><div class="mnprcp-panel-title">';
		h += '<span class="mnprcp-panel-icon">' + icon( ic, 20 ) + '</span>';
		h += '<div><h2 data-label-of="' + id( obj ) + '">' + esc( name ) + '</h2><p>' + esc( kindLine() ) + '</p></div></div>';
		/* translators-free: count is formatted in JS from two strings. */
		h += '<span class="mnprcp-panel-count">' + esc( ( 1 === fields.length ? S.oneField : S.nFields ).replace( '%d', fields.length ) ) + '</span></div>';
		h += '<div class="mn-tabs" role="tablist">';
		[ [ 'fields', S.tabFields ], [ 'content', S.tabContent ], [ 'web', S.tabWeb ], [ 'settings', S.tabSettings ] ].forEach( function ( t ) {
			h += '<button type="button" role="tab" class="mn-tab' + ( tab === t[ 0 ] ? ' is-current' : '' ) + '" aria-selected="' + ( tab === t[ 0 ] ) + '" data-act="tab" data-tab="' + t[ 0 ] + '">' + esc( t[ 1 ] ) + '</button>';
		} );
		h += '</div>';
		return h;
	}

	/* ---------------- Fields tab ---------------- */

	function fieldsTab( obj ) {
		var list = 'site' === sel.kind ? cfg.site_details.fields : obj.fields;
		var h = fieldList( list, 1, 'list' === sel.kind ? obj : null );
		// Only while there is something to save: a new or unsaved item, or unsaved changes.
		var saved = 'page' === sel.kind ? data.savedKeys.pages.indexOf( obj.key ) !== -1 : ( 'list' === sel.kind ? data.savedKeys.postTypes.indexOf( obj.post_type ) !== -1 : true );
		if ( list.length && ( ! saved || obj.__isNew || isDirty ) ) {
			h += '<p class="mn-notice mnprcp-next">' + esc( 'list' === sel.kind ? S.nextList : S.nextPage ) + ' <button type="button" class="button-link" data-act="tab" data-tab="content">' + esc( S.tabContent ) + '</button></p>';
		}
		return h;
	}

	function fieldList( list, depth, section ) {
		var lid = id( list );
		var h = '<div class="mnprcp-flist" data-list="' + lid + '" data-depth="' + depth + '">';
		if ( ! list.length ) {
			h += '<p class="mnprcp-empty">' + esc( 1 === depth ? S.noFieldsYet : S.noFields ) + '</p>';
		}
		list.forEach( function ( f ) {
			h += fieldRow( f, list, depth, section );
		} );
		h += '</div>';
		h += '<button type="button" class="mn-btn mnprcp-add-field" data-act="add-field" data-list="' + lid + '">' + icon( 'plus' ) + esc( S.addField ) + '</button>';
		return h;
	}

	function fieldRow( f, list, depth, section ) {
		var fid = id( f );
		var t = types[ f.type ] || types.text;
		var open = !! f.__open;
		var h = '<div class="mnprcp-frow' + ( open ? ' is-open' : '' ) + '" data-obj="' + fid + '">';
		h += '<div class="mnprcp-fhead">';
		h += '<span class="mnprcp-handle" title="' + esc( S.dragToReorder ) + '" aria-hidden="true">' + icon( 'grip' ) + '</span>';
		h += '<button type="button" class="mnprcp-ftitle" data-act="toggle" data-obj="' + fid + '" aria-expanded="' + open + '">' +
			'<span class="mn-row-title" data-label-of="' + fid + '">' + esc( f.label || S.newField ) + '</span>' +
			( f.required ? '<span class="mnprcp-req" title="' + esc( S.required ) + '">*</span>' : '' ) +
			'<span class="mn-tag">' + esc( t.label ) + '</span>' +
			'<code class="mn-code" data-name-of="' + fid + '">' + esc( f.name || '' ) + '</code></button>';
		if ( 1 === depth ) {
			h += '<button type="button" class="mn-btn mn-btn-outline mn-btn-sm mnprcp-copy-sc" data-mnprcp-copy="' + esc( shortcodeFor( f, owner() ) ) + '" data-copy-of="' + fid + '" data-done="' + esc( S.copied ) + '">' + icon( 'copy', 14 ) + '<span data-copy-label>' + esc( S.copyShortcode ) + '</span></button>';
		}
		h += '<details class="mnprcp-more"><summary class="mn-icon-btn" aria-label="' + esc( S.moreFor.replace( '%s', f.label || S.newField ) ) + '">' + icon( 'dots', 18 ) + '</summary>' +
			'<div class="mn-popover"><button type="button" class="mn-popover-item" data-act="toggle" data-obj="' + fid + '">' + esc( open ? S.close : S.edit ) + '</button>' +
			'<button type="button" class="mn-popover-item" data-act="duplicate" data-obj="' + fid + '" data-list="' + id( list ) + '">' + esc( S.duplicate ) + '</button>' +
			'<button type="button" class="mn-popover-item is-danger" data-act="remove-field" data-obj="' + fid + '" data-list="' + id( list ) + '">' + esc( S.remove ) + '</button></div></details>';
		h += '</div>';

		if ( open ) {
			h += '<div class="mnprcp-fbody">';
			h += '<div class="mnprcp-row">';
			h += input( fid, 'label', S.label, f.label );
			var savedNames = section && data.savedKeys.fields[ section.post_type ] ? data.savedKeys.fields[ section.post_type ] : [];
			var nameSaved = ! f.__isNew && depth === 1 && savedNames.indexOf( f.__origName || f.name ) !== -1;
			h += input( fid, 'name', S.fieldName, f.name, nameSaved ? S.fieldNameSaved : S.fieldNameHelp, 'code' );
			h += '</div><div class="mnprcp-row">';

			h += '<div class="mnprcp-ctl"><label for="' + fid + '-type">' + esc( S.type ) + '</label><select id="' + fid + '-type" data-obj="' + fid + '" data-prop="type">';
			var groups = {};
			data.types.forEach( function ( ty ) {
				( groups[ ty.group ] = groups[ ty.group ] || [] ).push( ty );
			} );
			Object.keys( groups ).forEach( function ( g ) {
				h += '<optgroup label="' + esc( S.groups[ g ] || g ) + '">';
				groups[ g ].forEach( function ( ty ) {
					var nested = ( 'group' === ty.name || 'repeater' === ty.name ) && depth >= 3;
					h += '<option value="' + esc( ty.name ) + '"' + ( ty.name === f.type ? ' selected' : '' ) + ( nested ? ' disabled' : '' ) + '>' + esc( ty.label ) + '</option>';
				} );
				h += '</optgroup>';
			} );
			h += '</select></div>';

			h += '<div class="mnprcp-ctl"><label for="' + fid + '-width">' + esc( S.width ) + '</label><select id="' + fid + '-width" data-obj="' + fid + '" data-prop="width" data-kind="int">';
			[ [ 100, '100%' ], [ 75, '75%' ], [ 66, '66%' ], [ 50, '50%' ], [ 33, '33%' ], [ 25, '25%' ] ].forEach( function ( w ) {
				h += '<option value="' + w[ 0 ] + '"' + ( ( f.width || 100 ) === w[ 0 ] ? ' selected' : '' ) + '>' + w[ 1 ] + '</option>';
			} );
			h += '</select></div>';
			h += '</div>';

			h += check( fid, 'required', 'toggle' === f.type ? S.required + ' (must be switched on)' : S.required, !! f.required );
			h += textarea( fid, 'instructions', S.help, f.instructions, 2 );
			h += settingsFor( f, fid, depth );
			h += defaultFor( f, fid );
			h += displayFor( f, fid );

			if ( 1 === depth && section ) {
				h += '<fieldset class="mnprcp-fs"><legend>' + esc( S.fieldOnWebsite ) + '</legend>';
				h += check( fid, 'show_page', S.showPage, false !== f.show_page, false === section.auto_display ? S.showPageOff : '' );
				h += check( fid, 'show_list', S.showList, showInLists( f ), S.showListHelp );
				h += '</fieldset>';
			}

			if ( 'group' === f.type || 'repeater' === f.type ) {
				f.sub_fields = f.sub_fields || [];
				h += '<div class="mnprcp-sub"><h3>' + esc( S.subFields ) + '</h3>' + fieldList( f.sub_fields, depth + 1, null ) + '</div>';
			}
			h += '<p class="mnprcp-fbody-foot"><button type="button" class="mn-btn mn-btn-ghost mn-btn-sm" data-act="toggle" data-obj="' + fid + '">' + esc( S.done ) + '</button></p>';
			h += '</div>';
		}
		h += '</div>';
		return h;
	}

	function showInLists( f ) {
		if ( undefined !== f.show_list ) {
			return !! f.show_list;
		}
		return ( data.longTypes || [] ).indexOf( f.type ) === -1;
	}

	/* ---------------- Content tab ---------------- */

	function contentTab( obj ) {
		var url;
		if ( 'page' === sel.kind ) {
			url = data.portalUrl + obj.key + '/';
		} else if ( 'list' === sel.kind ) {
			url = data.portalUrl + obj.key + '/';
		} else {
			url = data.portalUrl + 'site-details/';
		}
		var saved = 'page' === sel.kind ? data.savedKeys.pages.indexOf( obj.key ) !== -1 : ( 'list' === sel.kind ? data.savedKeys.postTypes.indexOf( obj.post_type ) !== -1 : true );
		var h = '<div class="mnprcp-content-tab">';
		if ( ! saved || obj.__isNew ) {
			h += '<p class="mn-notice mn-notice-warning">' + esc( S.contentSaveFirst ) + '</p>';
		} else if ( 'list' === sel.kind ) {
			h += '<p>' + esc( S.contentList ) + '</p>';
			h += '<p><a class="mn-btn mn-btn-primary" href="' + esc( url ) + '" target="_blank" rel="noopener">' + esc( S.openList.replace( '%s', obj.label ) ) + icon( 'external', 14 ) + '</a></p>';
		} else {
			h += '<p>' + esc( S.contentPage ) + '</p>';
			h += '<p>' + ( data.contentEditing ? '<a class="mn-btn mn-btn-primary" href="' + esc( data.contentUrl + ( 'page' === sel.kind ? 'page:' + obj.key : 'site' ) ) + '">' + esc( S.fillIn ) + '</a> ' : '' ) +
				'<a class="mn-btn ' + ( data.contentEditing ? 'mn-btn-ghost' : 'mn-btn-primary' ) + '" href="' + esc( url ) + '" target="_blank" rel="noopener">' + esc( S.openInPortal ) + icon( 'external', 14 ) + '</a></p>';
		}
		h += '</div>';
		return h;
	}

	/* ---------------- On your website tab ---------------- */

	function snipRow( label, code, note ) {
		return '<div class="mnprcp-snip"><span class="mnprcp-snip-label">' + esc( label ) + '</span>' +
			'<span class="mnprcp-snip-code"><code>' + esc( code ) + '</code>' +
			'<button type="button" class="mn-btn mn-btn-outline mn-btn-sm" data-mnprcp-copy="' + esc( code ) + '" data-done="' + esc( S.copied ) + '"><span data-copy-label>' + esc( S.copy ) + '</span></button></span>' +
			( note ? '<span class="mnprcp-snip-note">' + esc( note ) + '</span>' : '' ) + '</div>';
	}

	function builderNote( f ) {
		if ( [ 'gallery', 'group', 'repeater', 'checkbox' ].indexOf( f.type ) !== -1 || ( 'select' === f.type && f.multiple ) ) {
			return S.noteMany;
		}
		if ( 'image' === f.type || 'file' === f.type ) {
			return S.noteMedia;
		}
		if ( [ 'date', 'time', 'datetime' ].indexOf( f.type ) !== -1 ) {
			return S.noteDate;
		}
		if ( 'toggle' === f.type ) {
			return S.noteToggle;
		}
		return '';
	}

	function webTab( obj ) {
		var h = '';
		var list = 'site' === sel.kind ? cfg.site_details.fields : obj.fields;
		if ( 'list' === sel.kind ) {
			var hasDate = ( obj.fields || [] ).some( function ( f ) {
				return [ 'date', 'datetime' ].indexOf( f.type ) !== -1;
			} );
			var k = obj.key || 'section';
			h += '<h3 class="mnprcp-h3">' + esc( S.webLists ) + '</h3>';
			h += snipRow( S.useList, '[mnprcp_list section="' + k + '"]', S.useListNote );
			if ( hasDate ) {
				h += snipRow( S.useUpcoming, '[mnprcp_list section="' + k + '" show="upcoming"]', S.useUpcomingNote );
			}
			// The example uses this list's own field names (up to two), so it can be copied as it is.
			var exNames = ( obj.fields || [] ).map( function ( f ) {
				return f.name;
			} ).filter( Boolean ).slice( 0, 2 );
			h += snipRow( S.useCards, '[mnprcp_list section="' + k + '" layout="cards" limit="6"]', S.useListOptions.replace( '%s', exNames.length ? exNames.join( ',' ) : 'field_name' ) );
			h += '<p class="description">' + esc( S.useListBlock ) + '</p>';
			if ( 'existing' !== obj.source && false !== obj.public && false !== obj.has_archive && obj.slug ) {
				h += '<p class="description">' + esc( S.useArchive ) + ' <code>' + esc( data.homeUrl + obj.slug + '/' ) + '</code></p>';
			}
		}
		h += '<h3 class="mnprcp-h3">' + esc( S.webFields ) + '</h3>';
		if ( ! list.length ) {
			h += '<p class="mnprcp-empty">' + esc( S.noFieldsYet ) + '</p>';
		}
		list.forEach( function ( f ) {
			var name = f.name || 'field_name';
			h += '<div class="mnprcp-webfield"><p class="mnprcp-webfield-name"><strong>' + esc( f.label || S.newField ) + '</strong> <span class="mn-tag">' + esc( ( types[ f.type ] || types.text ).label ) + '</span></p>';
			if ( 'page' === sel.kind ) {
				h += snipRow( S.useShortcode, '[mnprcp_page page="' + ( obj.key || 'page' ) + '" name="' + name + '"]', S.usePageShortcodeNote );
				h += snipRow( S.useBuilder, data.pagePrefix + ( obj.key || 'page' ) + '__' + name, builderNote( f ) || S.usePageOption );
				h += snipRow( S.usePhp, "<?php mnprcp_the_page_field( '" + ( obj.key || 'page' ) + "', '" + name + "' ); ?>", '' );
			} else if ( 'site' === sel.kind ) {
				h += snipRow( S.useShortcode, '[mnprcp_site name="' + name + '"]', S.useSiteShortcodeNote );
				h += snipRow( S.useBuilder, 'mnprcp_site_' + name, builderNote( f ) || S.useSiteOption );
				h += snipRow( S.usePhp, "<?php mnprcp_the_site_detail( '" + name + "' ); ?>", '' );
			} else {
				h += snipRow( S.useShortcode, '[mnprcp_field name="' + name + '"]', S.useShortcodeNote );
				h += snipRow( S.useBuilder, name, builderNote( f ) || S.useBuilderNote );
				h += snipRow( S.usePhp, "<?php mnprcp_the_field( '" + name + "' ); ?>", S.usePhpNote );
			}
			h += '</div>';
		} );
		if ( 'site' === sel.kind ) {
			var emails = list.filter( function ( f ) {
				return 'email' === f.type && f.name;
			} );
			if ( emails.length ) {
				h += '<h3 class="mnprcp-h3 mnprcp-web-emails">' + esc( S.webEmails ) + '</h3>';
				h += '<p class="description">' + esc( S.webEmailsHelp ) + '</p>';
				emails.forEach( function ( f ) {
					h += '<div class="mnprcp-webfield"><p class="mnprcp-webfield-name"><strong>' + esc( f.label || f.name ) + '</strong></p>';
					h += snipRow( S.webRecipient, 'portal-' + f.name + '@' + data.mailDomain, '' );
					h += '</div>';
				} );
			}
		}
		h += '<p class="description mnprcp-web-more">' + esc( S.webMore ) + ' <a href="' + esc( data.toolsUrl ) + '">' + esc( S.webMoreLink ) + '</a></p>';
		return h;
	}

	/* ---------------- Settings tab ---------------- */

	function iconSelect( oid, value ) {
		var h = '<div class="mnprcp-ctl"><label for="' + oid + '-icon">' + esc( S.icon ) + '</label><select id="' + oid + '-icon" data-obj="' + oid + '" data-prop="icon">';
		data.icons.forEach( function ( ic ) {
			h += '<option value="' + esc( ic ) + '"' + ( ic === value ? ' selected' : '' ) + '>' + esc( S.iconNames[ ic ] || ic ) + '</option>';
		} );
		return h + '</select></div>';
	}

	function removeBlock( act, label, confirmText ) {
		if ( confirmingRemove ) {
			return '<div class="mn-notice mn-notice-error mnprcp-confirm-box" role="alert"><div><p>' + esc( confirmText ) + '</p>' +
				'<button type="button" class="mn-btn mn-btn-sm mnprcp-danger" data-act="' + act + '-yes">' + esc( S.yesRemove ) + '</button> ' +
				'<button type="button" class="mn-btn mn-btn-ghost mn-btn-sm" data-act="remove-no">' + esc( S.cancel ) + '</button></div></div>';
		}
		return '<p class="mnprcp-remove"><button type="button" class="mn-btn mn-btn-danger mn-btn-sm" data-act="' + act + '">' + esc( label ) + '</button></p>';
	}

	// Which website page preview opens on (the content itself can appear on any page).
	function previewPageSelect( oid, value ) {
		var elId = oid + '-previewpage';
		var h = '<div class="mnprcp-ctl"><label for="' + elId + '">' + esc( S.previewPage ) + '</label>' +
			'<select id="' + elId + '" data-obj="' + oid + '" data-prop="preview_page" data-kind="int">' +
			'<option value="0">' + esc( S.previewPageHome ) + '</option>';
		( data.wpPages || [] ).forEach( function ( p ) {
			h += '<option value="' + p.id + '"' + ( p.id === parseInt( value, 10 ) ? ' selected' : '' ) + '>' + esc( p.title ) + '</option>';
		} );
		return h + '</select><p class="description">' + esc( S.previewPageHelp ) + '</p></div>';
	}

	// Tick boxes added by add-ons (for example Pro's "Changes need approval").
	function extraSettings( oid, obj, kind ) {
		var h = '';
		( data.extraSettings || [] ).forEach( function ( x ) {
			if ( x && x.prop && ( x.kinds || [] ).indexOf( kind ) !== -1 ) {
				h += check( oid, x.prop, x.label || x.prop, !! obj[ x.prop ], x.help || '' );
			}
		} );
		return h;
	}

	function settingsTab( obj ) {
		var oid = id( obj );
		var h = '';
		if ( 'site' === sel.kind ) {
			h += input( oid, 'label', S.siteName, obj.label, S.siteNameHelp );
			h += '<p class="description">' + esc( S.siteDetailsHelp ) + '</p>';
			h += previewPageSelect( oid, obj.preview_page );
			h += extraSettings( oid, obj, 'site' );
			return h;
		}
		if ( 'page' === sel.kind ) {
			h += '<div class="mnprcp-row">' + input( oid, 'label', S.pageName, obj.label, S.pageNameHelp ) + iconSelect( oid, obj.icon || 'file' ) + '</div>';
			h += check( oid, 'enabled', S.pageEnabled, false !== obj.enabled, S.pageEnabledHelp );
			h += previewPageSelect( oid, obj.preview_page );
			h += extraSettings( oid, obj, 'page' );
			h += '<details class="mnprcp-adv"><summary>' + esc( S.advanced ) + '</summary><div class="mnprcp-adv-body">';
			h += input( oid, 'key', S.key, obj.key, S.pageKeyHelp, 'code' );
			h += '</div></details>';
			h += removeBlock( 'remove-page', S.removePage, S.confirmDeletePage );
			return h;
		}

		var s = obj;
		var saved = data.savedKeys.postTypes.indexOf( s.post_type ) !== -1 && ! s.__isNew;
		h += '<div class="mnprcp-row">' + input( oid, 'label', S.name, s.label, S.nameHelp ) + input( oid, 'singular', S.singular, s.singular, S.singularHelp ) + '</div>';
		h += '<div class="mnprcp-row">' + iconSelect( oid, s.icon ) + '<div></div></div>';

		var sup = s.supports || { title: true, editor: false, thumbnail: false };
		h += '<fieldset class="mnprcp-fs"><legend>' + esc( S.builtIn ) + '</legend>';
		h += check( oid, 'supports.title', S.supTitle, false !== sup.title );
		h += check( oid, 'supports.editor', S.supEditor, !! sup.editor );
		h += check( oid, 'supports.thumbnail', S.supThumb, !! sup.thumbnail );
		h += '</fieldset>';

		h += '<fieldset class="mnprcp-fs">';
		h += check( oid, 'enabled', S.enabled, false !== s.enabled, S.enabledHelp );
		h += check( oid, 'own_only', S.ownOnly, !! s.own_only );
		h += extraSettings( oid, s, 'list' );
		h += '</fieldset>';

		h += '<details class="mnprcp-adv"' + ( s.__isNew ? '' : '' ) + '><summary>' + esc( S.advanced ) + '</summary><div class="mnprcp-adv-body">';
		h += input( oid, 'key', S.key, s.key, S.keyHelp, 'code' );
		h += '<fieldset class="mnprcp-fs"><legend>' + esc( S.contentType ) + '</legend>';
		h += '<label class="mnprcp-inline"><input type="radio" name="' + oid + '-src" value="new" data-obj="' + oid + '" data-prop="source"' + ( 'existing' !== s.source ? ' checked' : '' ) + '> ' + esc( S.newType ) + '</label>';
		h += '<label class="mnprcp-inline"><input type="radio" name="' + oid + '-src" value="existing" data-obj="' + oid + '" data-prop="source"' + ( 'existing' === s.source ? ' checked' : '' ) + '> ' + esc( S.existingType ) + '</label>';
		if ( 'existing' === s.source ) {
			var usedByOthers = cfg.sections.filter( function ( o ) {
				return o !== s;
			} ).map( function ( o ) {
				return o.post_type;
			} );
			h += '<div class="mnprcp-ctl"><label for="' + oid + '-pt">' + esc( S.existingPick ) + '</label><select id="' + oid + '-pt" data-obj="' + oid + '" data-prop="post_type">';
			h += '<option value="">—</option>';
			data.postTypes.forEach( function ( pt ) {
				if ( usedByOthers.indexOf( pt.name ) !== -1 ) {
					return;
				}
				h += '<option value="' + esc( pt.name ) + '"' + ( pt.name === s.post_type ? ' selected' : '' ) + '>' + esc( pt.label ) + ' (' + esc( pt.name ) + ')</option>';
			} );
			h += '</select></div>';
		} else {
			h += input( oid, 'post_type', S.postTypeName, s.post_type, saved ? S.postTypeLocked : S.postTypeHelp, 'code' + ( saved ? ' mnprcp-warn' : '' ) );
		}
		h += '</fieldset>';

		if ( 'existing' !== s.source ) {
			h += '<fieldset class="mnprcp-fs"><legend>' + esc( S.onWebsite ) + '</legend>';
			h += check( oid, 'public', S.public, false !== s.public );
			h += check( oid, 'has_archive', S.archive, false !== s.has_archive );
			h += input( oid, 'slug', S.slug, s.slug, S.slugHelp, 'code' );
			h += '</fieldset>';
		}
		h += '<fieldset class="mnprcp-fs">';
		h += check( oid, 'auto_display', S.autoDisplay, !! s.auto_display, S.autoDisplayHelp );
		h += '</fieldset>';

		h += '<fieldset class="mnprcp-fs"><legend>' + esc( S.schema ) + '</legend>';
		h += '<div class="mnprcp-ctl"><select id="' + oid + '-schema" data-obj="' + oid + '" data-prop="schema" aria-label="' + esc( S.schema ) + '">' +
			'<option value=""' + ( 'event' !== s.schema ? ' selected' : '' ) + '>' + esc( S.schemaNone ) + '</option>' +
			'<option value="event"' + ( 'event' === s.schema ? ' selected' : '' ) + '>' + esc( S.schemaEvent ) + '</option></select>' +
			'<p class="description">' + esc( S.schemaHelp ) + '</p></div>';
		if ( 'event' === s.schema ) {
			if ( ! s.schema_map || Array.isArray( s.schema_map ) ) {
				s.schema_map = {};
			}
			var props = [
				[ 'start_date', S.mapStartDate, [ 'date', 'datetime' ] ],
				[ 'start_time', S.mapStartTime, [ 'time' ] ],
				[ 'end_date', S.mapEndDate, [ 'date', 'datetime' ] ],
				[ 'end_time', S.mapEndTime, [ 'time' ] ],
				[ 'location', S.mapLocation, [ 'text', 'textarea' ] ],
				[ 'address', S.mapAddress, [ 'text', 'textarea' ] ],
				[ 'url', S.mapUrl, [ 'url' ] ],
				[ 'price', S.mapPrice, [ 'number', 'text' ] ],
				[ 'sold_out', S.mapSoldOut, [ 'toggle' ] ]
			];
			h += '<div class="mnprcp-row">';
			props.forEach( function ( p ) {
				h += '<div class="mnprcp-ctl"><label for="' + oid + '-map-' + p[ 0 ] + '">' + esc( p[ 1 ] ) + '</label><select id="' + oid + '-map-' + p[ 0 ] + '" data-obj="' + oid + '" data-prop="schema_map.' + p[ 0 ] + '"><option value="">—</option>';
				( s.fields || [] ).forEach( function ( f ) {
					if ( p[ 2 ].indexOf( f.type ) !== -1 ) {
						h += '<option value="' + esc( f.name ) + '"' + ( s.schema_map[ p[ 0 ] ] === f.name ? ' selected' : '' ) + '>' + esc( f.label || f.name ) + '</option>';
					}
				} );
				h += '</select></div>';
			} );
			h += '</div>';
		}
		h += '</fieldset></div></details>';
		h += removeBlock( 'remove-section', S.deleteSection, S.confirmDelete );
		return h;
	}

	/* ---------------- Add dialog ---------------- */

	function addDialog() {
		var h = '<dialog class="mn-dialog mnprcp-add-dialog" id="mnprcp-add-dialog" aria-labelledby="mnprcp-add-title">';
		h += '<div class="mnprcp-dialog-head"><div><h2 id="mnprcp-add-title">' + esc( S.addTitle ) + '</h2><p>' + esc( S.addIntro ) + '</p></div>' +
			'<button type="button" class="mn-icon-btn" data-act="add-close" aria-label="' + esc( S.close ) + '">' + icon( 'close', 18 ) + '</button></div>';
		h += '<div class="mnprcp-choices" role="radiogroup" aria-label="' + esc( S.addTitle ) + '">';
		h += '<button type="button" role="radio" aria-checked="' + ( 'page' === addKind ) + '" class="mnprcp-choice' + ( 'page' === addKind ? ' is-on' : '' ) + '" data-act="add-kind" data-kind="page"><span class="mnprcp-choice-icon">' + icon( 'page', 20 ) + '</span><strong>' + esc( S.aPage ) + '</strong><span>' + esc( S.aPageDesc ) + '</span></button>';
		h += '<button type="button" role="radio" aria-checked="' + ( 'list' === addKind ) + '" class="mnprcp-choice' + ( 'list' === addKind ? ' is-on' : '' ) + '" data-act="add-kind" data-kind="list"><span class="mnprcp-choice-icon">' + icon( 'list', 20 ) + '</span><strong>' + esc( S.aList ) + '</strong><span>' + esc( S.aListDesc ) + '</span></button>';
		h += '</div>';
		h += '<div class="mnprcp-ctl"><label for="mnprcp-add-name">' + esc( 'page' === addKind ? S.pageName : S.name ) + '</label>' +
			'<input type="text" id="mnprcp-add-name" class="mn-input" placeholder="' + esc( 'page' === addKind ? S.pagePlaceholder : S.listPlaceholder ) + '">' +
			'<p class="description">' + esc( S.addNameHelp ) + '</p></div>';
		h += '<div class="mnprcp-dialog-foot">';
		h += data.presetsUrl ? '<a href="' + esc( data.presetsUrl ) + '" data-act="add-preset">' + esc( S.presetInstead ) + '</a>' : '<span></span>';
		h += '<div><button type="button" class="mn-btn mn-btn-ghost" data-act="add-close">' + esc( S.cancel ) + '</button> ' +
			'<button type="button" class="mn-btn mn-btn-primary" data-act="add-confirm">' + esc( 'page' === addKind ? S.addPage : S.addList ) + '</button></div></div>';
		h += '</dialog>';
		return h;
	}

	function settingsFor( f, fid, depth ) {
		var t = types[ f.type ];
		if ( ! t ) {
			return '';
		}
		var L = S.settingLabels;
		var h = '';
		Object.keys( t.settings ).forEach( function ( key ) {
			if ( ( 'mobile_version' === key || 'crop_position' === key ) && depth > 1 ) {
				return; // Only for images that aren't inside a group or repeater.
			}
			var def = t.settings[ key ];
			var val = undefined !== f[ key ] ? f[ key ] : def;
			var label = L[ key ] || key;
			if ( 'gallery' === f.type && ( 'min' === key || 'max' === key ) ) {
				label = 'min' === key ? L.galleryMin : L.galleryMax;
			}
			if ( 'repeater' === f.type && ( 'min' === key || 'max' === key ) ) {
				label = 'min' === key ? L.rowsMin : L.rowsMax;
			}
			if ( 'choices' === key ) {
				var lines = ( val || [] ).map( function ( c ) {
					if ( 'string' === typeof c ) {
						return c;
					}
					return c.value === c.label ? c.label : c.value + ' : ' + c.label;
				} ).join( '\n' );
				h += '<div class="mnprcp-ctl"><label for="' + fid + '-choices">' + esc( S.choices ) + '</label>' +
					'<textarea id="' + fid + '-choices" rows="4" data-obj="' + fid + '" data-prop="choices" data-kind="choices">' + esc( lines ) + '</textarea>' +
					'<p class="description">' + esc( S.choicesHelp ) + '</p></div>';
			} else if ( 'boolean' === typeof def ) {
				h += check( fid, key, label, !! val, ( S.settingHelp || {} )[ key ] || '' );
			} else if ( 'number' === typeof def ) {
				h += input( fid, key, label, val, '', 'small', 'number', 'int' );
			} else {
				h += input( fid, key, label, val, '', 'small' );
			}
		} );
		return h ? '<div class="mnprcp-settings">' + h + '</div>' : '';
	}

	// How the value shows on the website: text when it's empty, and wording around it.
	function displayFor( f, fid ) {
		var h = '<fieldset class="mnprcp-fs mnprcp-display-fs"><legend>' + esc( S.displayLegend ) + '</legend><div class="mnprcp-row">';
		h += input( fid, 'empty_text', S.emptyText, f.empty_text || '', S.emptyTextHelp );
		if ( ( data.formatTypes || [] ).indexOf( f.type ) !== -1 ) {
			h += input( fid, 'format', S.displayFormat, f.format || '', S.displayFormatHelp );
		}
		return h + '</div></fieldset>';
	}

	function defaultFor( f, fid ) {
		if ( 'toggle' === f.type ) {
			return check( fid, 'default', S.defaultOn, '1' === String( f['default'] ), '', 'toggle-default' );
		}
		if ( [ 'text', 'textarea', 'number', 'email', 'url', 'phone', 'select', 'radio', 'date', 'time' ].indexOf( f.type ) === -1 || ( 'select' === f.type && f.multiple ) ) {
			return '';
		}
		return input( fid, 'default', S['default'], f['default'], '', 'small' );
	}

	function input( oid, prop, label, value, help, cls, type, kind ) {
		var elId = oid + '-' + prop.replace( /\W/g, '' );
		return '<div class="mnprcp-ctl"><label for="' + elId + '">' + esc( label ) + '</label>' +
			'<input type="' + ( type || 'text' ) + '" id="' + elId + '" class="' + esc( cls || '' ) + '" value="' + esc( value ) + '" data-obj="' + oid + '" data-prop="' + prop + '"' + ( kind ? ' data-kind="' + kind + '"' : '' ) + '>' +
			( help ? '<p class="description">' + esc( help ) + '</p>' : '' ) + '</div>';
	}

	function textarea( oid, prop, label, value, rows ) {
		var elId = oid + '-' + prop;
		return '<div class="mnprcp-ctl"><label for="' + elId + '">' + esc( label ) + '</label>' +
			'<textarea id="' + elId + '" rows="' + ( rows || 3 ) + '" data-obj="' + oid + '" data-prop="' + prop + '">' + esc( value ) + '</textarea></div>';
	}

	function check( oid, prop, label, on, help, kind ) {
		return '<div class="mnprcp-ctl mnprcp-check"><label><input type="checkbox" data-obj="' + oid + '" data-prop="' + prop + '" data-kind="' + ( kind || 'bool' ) + '"' + ( on ? ' checked' : '' ) + '> ' + esc( label ) + '</label>' +
			( help ? '<p class="description">' + esc( help ) + '</p>' : '' ) + '</div>';
	}

	/* ---------------- Sorting ---------------- */

	function initSortables() {
		$( root ).find( '[data-sortable]' ).each( function () {
			var which = this.getAttribute( 'data-sortable' );
			$( this ).sortable( {
				handle: '.mnprcp-nav-handle',
				axis: 'y',
				update: function () {
					var keep = current();
					var order = $( this ).children( 'li' ).map( function () {
						return reg[ this.getAttribute( 'data-obj' ) ];
					} ).get();
					if ( 'pages' === which ) {
						cfg.pages = order;
						if ( 'page' === sel.kind ) {
							sel.i = cfg.pages.indexOf( keep );
						}
					} else {
						cfg.sections = order;
						if ( 'list' === sel.kind ) {
							sel.i = cfg.sections.indexOf( keep );
						}
					}
					dirty();
					render();
				}
			} );
		} );
		$( root ).find( '.mnprcp-flist' ).each( function () {
			var list = reg[ this.getAttribute( 'data-list' ) ];
			$( this ).sortable( {
				handle: '> .mnprcp-fhead > .mnprcp-handle',
				items: '> .mnprcp-frow',
				axis: 'y',
				update: function () {
					var order = $( this ).children( '.mnprcp-frow' ).map( function () {
						return reg[ this.getAttribute( 'data-obj' ) ];
					} ).get();
					list.length = 0;
					Array.prototype.push.apply( list, order );
					dirty();
				}
			} );
		} );
	}

	/* ---------------- Editing ---------------- */

	function newField( list ) {
		var f = { label: '', name: '', type: 'text', required: false, instructions: '', 'default': '', width: 100 };
		Object.defineProperty( f, '__isNew', { value: true, writable: true } );
		f.__open = true;
		list.push( f );
		return f;
	}

	function newSection( label ) {
		var key = uniqueKey( slug( label, 32 ) || 'list' );
		var s = {
			label: label || '',
			singular: label || '',
			key: key,
			icon: 'list',
			source: 'new',
			post_type: ( 'mnprcp_' + key ).slice( 0, 20 ).replace( /_+$/, '' ),
			supports: { title: true, editor: false, thumbnail: false },
			'public': true,
			has_archive: true,
			slug: key.replace( /_/g, '-' ),
			enabled: true,
			own_only: false,
			auto_display: true,
			schema: '',
			schema_map: {},
			fields: []
		};
		Object.defineProperty( s, '__isNew', { value: true, writable: true } );
		Object.defineProperty( s, '__autoSlug', { value: true, writable: true, configurable: true } );
		cfg.sections.push( s );
		sel = { kind: 'list', i: cfg.sections.length - 1 };
		return s;
	}

	function newPage( label ) {
		var p = { label: label || '', key: uniqueKey( pageKey( label ) || 'page' ), icon: 'file', enabled: true, fields: [] };
		Object.defineProperty( p, '__isNew', { value: true, writable: true } );
		cfg.pages.push( p );
		sel = { kind: 'page', i: cfg.pages.length - 1 };
		return p;
	}

	function applyTypeDefaults( f, type ) {
		var old = types[ f.type ];
		if ( old ) {
			Object.keys( old.settings ).forEach( function ( k ) {
				delete f[ k ];
			} );
		}
		f.type = type;
		var t = types[ type ];
		Object.keys( t.settings ).forEach( function ( k ) {
			f[ k ] = JSON.parse( JSON.stringify( t.settings[ k ] ) );
		} );
		if ( 'group' === type || 'repeater' === type ) {
			f.sub_fields = f.sub_fields || [];
		} else {
			delete f.sub_fields;
		}
		f['default'] = '';
	}

	function parseChoices( text ) {
		return text.split( /\r?\n/ ).map( function ( line ) {
			return line.trim();
		} ).filter( Boolean ).map( function ( line ) {
			var i = line.indexOf( ' : ' );
			return i > 0 ? { value: line.slice( 0, i ).trim(), label: line.slice( i + 3 ).trim() } : { value: line, label: line };
		} );
	}

	function listContaining( obj ) {
		var found = null;
		Object.keys( reg ).forEach( function ( k ) {
			if ( Array.isArray( reg[ k ] ) && reg[ k ].indexOf( obj ) !== -1 ) {
				found = reg[ k ];
			}
		} );
		return found;
	}

	root.addEventListener( 'input', onEdit );
	root.addEventListener( 'change', onEdit );

	function onEdit( e ) {
		var el = e.target;
		var oid = el.getAttribute( 'data-obj' );
		var prop = el.getAttribute( 'data-prop' );
		if ( ! oid || ! prop ) {
			return;
		}
		var obj = reg[ oid ];
		var kind = el.getAttribute( 'data-kind' );
		var isSection = cfg.sections.indexOf( obj ) !== -1;
		var isPage = cfg.pages.indexOf( obj ) !== -1;

		// Text boxes update on every keystroke; selects, radios and ticks on change.
		if ( 'input' === e.type && ( 'SELECT' === el.tagName || 'checkbox' === el.type || 'radio' === el.type ) ) {
			return;
		}

		var value;
		if ( 'bool' === kind ) {
			value = el.checked;
		} else if ( 'toggle-default' === kind ) {
			value = el.checked ? '1' : '';
		} else if ( 'int' === kind ) {
			value = parseInt( el.value, 10 ) || 0;
		} else if ( 'choices' === kind ) {
			value = parseChoices( el.value );
		} else {
			value = el.value;
		}

		if ( 0 === prop.indexOf( 'schema_map.' ) ) {
			if ( ! obj.schema_map || Array.isArray( obj.schema_map ) ) {
				obj.schema_map = {};
			}
			obj.schema_map[ prop.split( '.' )[ 1 ] ] = value;
			dirty();
			return;
		}

		if ( 0 === prop.indexOf( 'supports.' ) ) {
			obj.supports = obj.supports || {};
			obj.supports[ prop.split( '.' )[ 1 ] ] = value;
			dirty();
			return;
		}

		if ( 'type' === prop ) {
			applyTypeDefaults( obj, value );
			dirty();
			render();
			return;
		}

		if ( 'name' === prop || 'key' === prop || 'post_type' === prop ) {
			Object.defineProperty( obj, '__' + prop + 'Edited', { value: true, writable: true, configurable: true } );
			if ( 'name' === prop && undefined === obj.__origName ) {
				Object.defineProperty( obj, '__origName', { value: obj.name, writable: true } );
			}
		}

		obj[ prop ] = value;

		// New items: fill in keys and names from the label until the person edits them.
		if ( 'label' === prop && obj.__isNew ) {
			if ( isSection || isPage ) {
				if ( ! obj.__keyEdited ) {
					obj.key = uniqueKey( ( isPage ? pageKey( value ) : slug( value, 32 ) ) || ( isPage ? 'page' : 'list' ), obj );
					setVal( oid, 'key', obj.key );
				}
				if ( isSection && 'new' === obj.source && ! obj.__post_typeEdited ) {
					obj.post_type = ( 'mnprcp_' + obj.key ).slice( 0, 20 ).replace( /_+$/, '' );
					setVal( oid, 'post_type', obj.post_type );
				}
				if ( isSection && ( ! obj.slug || obj.__autoSlug ) ) {
					obj.slug = obj.key.replace( /_/g, '-' );
					Object.defineProperty( obj, '__autoSlug', { value: true, writable: true, configurable: true } );
					setVal( oid, 'slug', obj.slug );
				}
			} else if ( obj !== cfg.site_details && ! obj.__nameEdited ) {
				obj.name = unique( slug( value, 64 ), listContaining( obj ) || [], obj );
				setVal( oid, 'name', obj.name );
			}
		}
		if ( 'slug' === prop ) {
			Object.defineProperty( obj, '__autoSlug', { value: false, writable: true, configurable: true } );
		}

		// Keep names on screen in step without redrawing (so typing isn't interrupted).
		if ( 'label' === prop ) {
			root.querySelectorAll( '[data-label-of="' + oid + '"]' ).forEach( function ( lab ) {
				lab.textContent = value || ( isPage ? S.newPage : ( isSection ? S.newSection : S.newField ) );
			} );
		}
		if ( 'name' === prop || 'label' === prop ) {
			var nm = root.querySelector( '[data-name-of="' + oid + '"]' );
			if ( nm ) {
				nm.textContent = obj.name || '';
			}
			var cp = root.querySelector( '[data-copy-of="' + oid + '"]' );
			if ( cp ) {
				cp.setAttribute( 'data-mnprcp-copy', shortcodeFor( obj, owner() ) );
			}
		}
		if ( 'key' === prop && isPage ) {
			root.querySelectorAll( '[data-copy-of]' ).forEach( function ( b ) {
				var f = reg[ b.getAttribute( 'data-copy-of' ) ];
				if ( f ) {
					b.setAttribute( 'data-mnprcp-copy', shortcodeFor( f, owner() ) );
				}
			} );
		}

		dirty();

		// Changes that alter what's shown need a redraw.
		if ( 'change' === e.type && ( 'source' === prop || 'enabled' === prop || 'required' === prop || 'multiple' === prop || 'schema' === prop || 'public' === prop || 'has_archive' === prop || 'auto_display' === prop ) ) {
			if ( 'source' === prop && 'existing' === value ) {
				obj.post_type = '';
			}
			if ( 'source' === prop && 'new' === value && obj.key ) {
				obj.post_type = ( 'mnprcp_' + obj.key ).slice( 0, 20 ).replace( /_+$/, '' );
			}
			render();
		}
	}

	function setVal( oid, prop, value ) {
		var el = root.querySelector( '[data-obj="' + oid + '"][data-prop="' + prop + '"]' );
		if ( el ) {
			el.value = value;
		}
	}

	/* ---------------- Clicks ---------------- */

	var dialogOpen = false;

	function openDialog() {
		var dlg = document.getElementById( 'mnprcp-add-dialog' );
		if ( dlg && dlg.showModal && ! dlg.open ) {
			dlg.showModal();
		}
		dialogOpen = true;
		var name = document.getElementById( 'mnprcp-add-name' );
		if ( name ) {
			name.focus();
		}
	}

	function closeDialog() {
		var dlg = document.getElementById( 'mnprcp-add-dialog' );
		if ( dlg && dlg.open ) {
			dlg.close();
		}
		dialogOpen = false;
	}

	root.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key && e.target && 'mnprcp-add-name' === e.target.id ) {
			e.preventDefault();
			var btn = root.querySelector( '[data-act="add-confirm"]' );
			if ( btn ) {
				btn.click();
			}
		}
	} );

	root.addEventListener( 'close', function ( e ) {
		if ( e.target && 'mnprcp-add-dialog' === e.target.id ) {
			dialogOpen = false;
		}
	}, true );

	root.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-act]' );
		// Clicking outside an open "…" menu closes it.
		root.querySelectorAll( 'details.mnprcp-more[open]' ).forEach( function ( d ) {
			if ( ! d.contains( e.target ) ) {
				d.open = false;
			}
		} );
		if ( ! btn ) {
			return;
		}
		var act = btn.getAttribute( 'data-act' );
		var obj = reg[ btn.getAttribute( 'data-obj' ) ];
		var list = reg[ btn.getAttribute( 'data-list' ) ];

		switch ( act ) {
			case 'select':
				sel = { kind: btn.getAttribute( 'data-kind' ), i: parseInt( btn.getAttribute( 'data-i' ), 10 ) || 0 };
				confirmingRemove = false;
				if ( 'content' === tab || 'settings' === tab ) {
					tab = 'fields';
				}
				render();
				break;
			case 'tab':
				tab = btn.getAttribute( 'data-tab' );
				confirmingRemove = false;
				render();
				break;
			case 'add-open':
				addKind = 'page';
				render();
				openDialog();
				break;
			case 'add-kind':
				var typed = ( document.getElementById( 'mnprcp-add-name' ) || {} ).value || '';
				addKind = btn.getAttribute( 'data-kind' );
				render();
				openDialog();
				document.getElementById( 'mnprcp-add-name' ).value = typed;
				break;
			case 'add-close':
				closeDialog();
				break;
			case 'add-confirm':
				var label = ( ( document.getElementById( 'mnprcp-add-name' ) || {} ).value || '' ).trim();
				if ( ! label ) {
					document.getElementById( 'mnprcp-add-name' ).focus();
					return;
				}
				closeDialog();
				if ( 'page' === addKind ) {
					newPage( label );
				} else {
					newSection( label );
				}
				tab = 'fields';
				confirmingRemove = false;
				dirty();
				render();
				var add = root.querySelector( '.mnprcp-panel [data-act="add-field"]' );
				if ( add ) {
					add.focus();
				}
				break;
			case 'remove-section':
			case 'remove-page':
				confirmingRemove = true;
				render();
				break;
			case 'remove-no':
				confirmingRemove = false;
				render();
				break;
			case 'remove-section-yes':
				cfg.sections.splice( sel.i, 1 );
				sel = cfg.sections.length ? { kind: 'list', i: Math.min( sel.i, cfg.sections.length - 1 ) } : ( cfg.pages.length ? { kind: 'page', i: 0 } : { kind: 'site', i: 0 } );
				confirmingRemove = false;
				tab = 'fields';
				dirty();
				render();
				break;
			case 'remove-page-yes':
				cfg.pages.splice( sel.i, 1 );
				sel = cfg.pages.length ? { kind: 'page', i: Math.min( sel.i, cfg.pages.length - 1 ) } : ( cfg.sections.length ? { kind: 'list', i: 0 } : { kind: 'site', i: 0 } );
				confirmingRemove = false;
				tab = 'fields';
				dirty();
				render();
				break;
			case 'add-field':
				var f = newField( list );
				dirty();
				render();
				focusFirst( '[data-obj="' + id( f ) + '"][data-prop="label"]' );
				break;
			case 'remove-field':
				list.splice( list.indexOf( obj ), 1 );
				dirty();
				render();
				break;
			case 'duplicate':
				var copy = JSON.parse( JSON.stringify( obj ) );
				copy.label = ( obj.label || '' ) + ' (copy)';
				copy.name = unique( obj.name + '_copy', list );
				Object.defineProperty( copy, '__isNew', { value: true, writable: true } );
				copy.__open = true;
				list.splice( list.indexOf( obj ) + 1, 0, copy );
				dirty();
				render();
				break;
			case 'toggle':
				obj.__open = ! obj.__open;
				render();
				break;
		}
	} );

	function focusFirst( selector ) {
		var el = root.querySelector( selector );
		if ( el ) {
			el.focus();
		}
	}

	/* ---------------- Save ---------------- */

	function clean( value ) {
		if ( Array.isArray( value ) ) {
			return value.map( clean );
		}
		if ( value && 'object' === typeof value ) {
			var out = {};
			Object.keys( value ).forEach( function ( k ) {
				if ( 0 !== k.indexOf( '__' ) ) {
					out[ k ] = clean( value[ k ] );
				}
			} );
			return out;
		}
		return value;
	}

	var form = document.getElementById( 'mnprcp-setup-form' );
	form.addEventListener( 'submit', function () {
		document.getElementById( 'mnprcp-setup-json' ).value = JSON.stringify( clean( cfg ) );
		document.getElementById( 'mnprcp-setup-select' ).value = ( 'site' === sel.kind ? 'site' : sel.kind + ':' + ( current() || {} ).key ) + '|' + tab;
		isDirty = false;
	} );
	// Saving is possible once the builder has loaded and something has changed
	// (or straight away when there are unsaved changes from a failed save).
	if ( saveBtn && data.hasDraft ) {
		saveBtn.disabled = false;
		dirty();
	}

	// "Start from scratch" on the welcome panel.
	var blank = document.querySelector( '[data-mnprcp-blank]' );
	if ( blank ) {
		blank.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			var welcome = document.querySelector( '.mnprcp-welcome' );
			if ( welcome ) {
				welcome.hidden = true;
			}
			addKind = 'page';
			render();
			openDialog();
		} );
	}

	render();
}( jQuery ) );
