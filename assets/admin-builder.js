/* MNPR Client Portal – setup builder */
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

	var types = {};
	data.types.forEach( function ( t ) {
		types[ t.name ] = t;
	} );

	var selected = cfg.sections.length ? 0 : 'site';
	if ( '__site' === data.focus ) {
		selected = 'site';
	} else if ( data.focus ) {
		cfg.sections.forEach( function ( s, i ) {
			if ( s.label === data.focus ) {
				selected = i;
			}
		} );
	}
	var reg = {}; // runtime id -> object (sections, fields) or array (field lists)
	var uid = 0;
	var confirmingRemove = false;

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

	/* ---------------- Dirty state ---------------- */

	var dirtyEl = document.querySelector( '.mnprcp-dirty' );
	function dirty() {
		if ( dirtyEl ) {
			dirtyEl.hidden = false;
		}
	}

	/* ---------------- Rendering ---------------- */

	function render() {
		reg = {};
		var html = '<div class="mnprcp-cols">';
		html += '<nav class="mnprcp-nav" aria-label="' + esc( S.sections ) + '">';
		html += '<h2>' + esc( S.sections ) + '</h2>';
		html += '<ul class="mnprcp-nav-list" data-sortable="sections">';
		cfg.sections.forEach( function ( s, i ) {
			html += '<li data-obj="' + id( s ) + '" class="' + ( selected === i ? 'is-current' : '' ) + '">' +
				'<span class="mnprcp-handle dashicons dashicons-menu" title="' + esc( S.dragToReorder ) + '" aria-hidden="true"></span>' +
				'<button type="button" data-act="select" data-i="' + i + '">' + esc( s.label || S.newSection ) +
				( false === s.enabled ? ' <span class="mnprcp-badge">' + esc( S.off ) + '</span>' : '' ) + '</button></li>';
		} );
		html += '</ul>';
		html += '<button type="button" class="button mnprcp-add-section" data-act="add-section"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' + esc( S.addSection ) + '</button>';
		html += '<ul class="mnprcp-nav-list mnprcp-nav-site"><li class="' + ( 'site' === selected ? 'is-current' : '' ) + '"><button type="button" data-act="select" data-i="site"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span> ' + esc( cfg.site_details.label || S.siteDetails ) + '</button></li></ul>';
		html += '</nav>';

		html += '<div class="mnprcp-panel">';
		if ( 'site' === selected ) {
			html += '<div class="mnprcp-card"><h2>' + esc( S.siteDetails ) + '</h2><p class="description">' + esc( S.siteDetailsHelp ) + '</p></div>';
			html += fieldsCard( cfg.site_details.fields, S.fields, null );
		} else if ( cfg.sections[ selected ] ) {
			html += sectionCard( cfg.sections[ selected ] );
			html += fieldsCard( cfg.sections[ selected ].fields, S.fields, cfg.sections[ selected ] );
		}
		html += '</div></div>';

		root.innerHTML = html;
		initSortables();
	}

	function sectionCard( s ) {
		var sid = id( s );
		var saved = data.savedKeys.postTypes.indexOf( s.post_type ) !== -1 && ! s.__isNew;
		var h = '<div class="mnprcp-card">';
		h += '<h2>' + esc( S.sectionSettings ) + '</h2>';
		h += '<div class="mnprcp-row">';
		h += input( sid, 'label', S.name, s.label, S.nameHelp );
		h += input( sid, 'singular', S.singular, s.singular, S.singularHelp );
		h += '</div><div class="mnprcp-row">';
		h += '<div class="mnprcp-ctl"><label for="' + sid + '-icon">' + esc( S.icon ) + '</label><select id="' + sid + '-icon" data-obj="' + sid + '" data-prop="icon">';
		data.icons.forEach( function ( ic ) {
			h += '<option value="' + esc( ic ) + '"' + ( ic === s.icon ? ' selected' : '' ) + '>' + esc( ic ) + '</option>';
		} );
		h += '</select></div>';
		h += input( sid, 'key', S.key, s.key, S.keyHelp, 'code' );
		h += '</div>';

		h += '<fieldset class="mnprcp-fs"><legend>' + esc( S.contentType ) + '</legend>';
		h += '<label class="mnprcp-inline"><input type="radio" name="' + sid + '-src" value="new" data-obj="' + sid + '" data-prop="source"' + ( 'existing' !== s.source ? ' checked' : '' ) + '> ' + esc( S.newType ) + '</label>';
		h += '<label class="mnprcp-inline"><input type="radio" name="' + sid + '-src" value="existing" data-obj="' + sid + '" data-prop="source"' + ( 'existing' === s.source ? ' checked' : '' ) + '> ' + esc( S.existingType ) + '</label>';
		if ( 'existing' === s.source ) {
			var usedByOthers = cfg.sections.filter( function ( o ) {
				return o !== s;
			} ).map( function ( o ) {
				return o.post_type;
			} );
			h += '<div class="mnprcp-ctl"><label for="' + sid + '-pt">' + esc( S.existingPick ) + '</label><select id="' + sid + '-pt" data-obj="' + sid + '" data-prop="post_type">';
			h += '<option value="">—</option>';
			data.postTypes.forEach( function ( pt ) {
				if ( usedByOthers.indexOf( pt.name ) !== -1 ) {
					return;
				}
				h += '<option value="' + esc( pt.name ) + '"' + ( pt.name === s.post_type ? ' selected' : '' ) + '>' + esc( pt.label ) + ' (' + esc( pt.name ) + ')</option>';
			} );
			h += '</select></div>';
		} else {
			h += input( sid, 'post_type', S.postTypeName, s.post_type, saved ? S.postTypeLocked : S.postTypeHelp, 'code' + ( saved ? ' mnprcp-warn' : '' ) );
		}
		h += '</fieldset>';

		var sup = s.supports || { title: true, editor: false, thumbnail: false };
		h += '<fieldset class="mnprcp-fs"><legend>' + esc( S.builtIn ) + '</legend>';
		h += check( sid, 'supports.title', S.supTitle, false !== sup.title );
		h += check( sid, 'supports.editor', S.supEditor, !! sup.editor );
		h += check( sid, 'supports.thumbnail', S.supThumb, !! sup.thumbnail );
		h += '</fieldset>';

		if ( 'existing' !== s.source ) {
			h += '<fieldset class="mnprcp-fs"><legend>' + esc( S.onWebsite ) + '</legend>';
			h += check( sid, 'public', S.public, false !== s.public );
			h += check( sid, 'has_archive', S.archive, false !== s.has_archive );
			h += input( sid, 'slug', S.slug, s.slug, S.slugHelp, 'code' );
			h += '</fieldset>';
		}

		h += '<fieldset class="mnprcp-fs">';
		h += check( sid, 'auto_display', S.autoDisplay, !! s.auto_display, S.autoDisplayHelp );
		h += '</fieldset>';

		h += '<fieldset class="mnprcp-fs"><legend>' + esc( S.schema ) + '</legend>';
		h += '<div class="mnprcp-ctl"><select id="' + sid + '-schema" data-obj="' + sid + '" data-prop="schema" aria-label="' + esc( S.schema ) + '">' +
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
				h += '<div class="mnprcp-ctl"><label for="' + sid + '-map-' + p[ 0 ] + '">' + esc( p[ 1 ] ) + '</label><select id="' + sid + '-map-' + p[ 0 ] + '" data-obj="' + sid + '" data-prop="schema_map.' + p[ 0 ] + '"><option value="">—</option>';
				( s.fields || [] ).forEach( function ( f ) {
					if ( p[ 2 ].indexOf( f.type ) !== -1 ) {
						h += '<option value="' + esc( f.name ) + '"' + ( s.schema_map[ p[ 0 ] ] === f.name ? ' selected' : '' ) + '>' + esc( f.label || f.name ) + '</option>';
					}
				} );
				h += '</select></div>';
			} );
			h += '</div>';
		}
		h += '</fieldset>';

		h += sectionPanel( s, sid );

		h += '<fieldset class="mnprcp-fs">';
		h += check( sid, 'enabled', S.enabled, false !== s.enabled, S.enabledHelp );
		h += check( sid, 'own_only', S.ownOnly, !! s.own_only );
		h += '</fieldset>';

		if ( confirmingRemove ) {
			h += '<div class="mnprcp-confirm-box" role="alert"><p>' + esc( S.confirmDelete ) + '</p>' +
				'<button type="button" class="button mnprcp-danger" data-act="remove-section-yes">' + esc( S.yesRemove ) + '</button> ' +
				'<button type="button" class="button" data-act="remove-section-no">' + esc( S.cancel ) + '</button></div>';
		} else {
			h += '<p><button type="button" class="button-link mnprcp-link-danger" data-act="remove-section">' + esc( S.deleteSection ) + '</button></p>';
		}
		h += '</div>';
		return h;
	}

	function fieldsCard( list, title, section ) {
		return '<div class="mnprcp-card"><h2>' + esc( title ) + '</h2>' + fieldList( list, 1, section ) + '</div>';
	}

	function fieldList( list, depth, section ) {
		var lid = id( list );
		var h = '<div class="mnprcp-flist" data-list="' + lid + '" data-depth="' + depth + '">';
		if ( ! list.length ) {
			h += '<p class="mnprcp-empty">' + esc( S.noFields ) + '</p>';
		}
		list.forEach( function ( f ) {
			h += fieldCard( f, list, depth, section );
		} );
		h += '</div>';
		h += '<button type="button" class="button mnprcp-add-field" data-act="add-field" data-list="' + lid + '"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' + esc( S.addField ) + '</button>';
		return h;
	}

	function fieldCard( f, list, depth, section ) {
		var fid = id( f );
		var t = types[ f.type ] || types.text;
		var open = !! f.__open;
		var h = '<div class="mnprcp-fcard' + ( open ? ' is-open' : '' ) + '" data-obj="' + fid + '">';
		h += '<div class="mnprcp-fhead">';
		h += '<span class="mnprcp-handle dashicons dashicons-menu" title="' + esc( S.dragToReorder ) + '" aria-hidden="true"></span>';
		h += '<button type="button" class="mnprcp-ftitle" data-act="toggle" data-obj="' + fid + '" aria-expanded="' + open + '">' +
			'<strong data-label-of="' + fid + '">' + esc( f.label || S.newField ) + '</strong>' +
			( f.required ? '<span class="mnprcp-req">*</span>' : '' ) +
			' <code data-name-of="' + fid + '">' + esc( f.name || '' ) + '</code>' +
			' <span class="mnprcp-type">' + esc( t.label ) + '</span></button>';
		h += '<span class="mnprcp-factions">' +
			'<button type="button" class="button-link" data-act="duplicate" data-obj="' + fid + '" data-list="' + id( list ) + '">' + esc( S.duplicate ) + '</button>' +
			'<button type="button" class="button-link mnprcp-link-danger" data-act="remove-field" data-obj="' + fid + '" data-list="' + id( list ) + '">' + esc( S.remove ) + '</button>' +
			'</span></div>';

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
			h += settingsFor( f, fid );
			h += defaultFor( f, fid );

			if ( 1 === depth && section ) {
				h += '<fieldset class="mnprcp-fs"><legend>' + esc( S.fieldOnWebsite ) + '</legend>';
				h += check( fid, 'show_page', S.showPage, false !== f.show_page, false === section.auto_display ? S.showPageOff : '' );
				h += check( fid, 'show_list', S.showList, showInLists( f ), S.showListHelp );
				h += '</fieldset>';
			}
			if ( 1 === depth ) {
				h += usePanel( f, fid, section );
			} else {
				h += '<p class="description mnprcp-use-sub">' + esc( S.useSubField ) + '</p>';
			}

			if ( 'group' === f.type || 'repeater' === f.type ) {
				f.sub_fields = f.sub_fields || [];
				h += '<div class="mnprcp-sub"><h3>' + esc( S.subFields ) + '</h3>' + fieldList( f.sub_fields, depth + 1, null ) + '</div>';
			}
			h += '<p><button type="button" class="button-link" data-act="toggle" data-obj="' + fid + '">' + esc( S.close ) + '</button></p>';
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

	/* ---------------- "Use on your site" panels ---------------- */

	var openPanels = {};

	// A snippet row: label, code (kept in step with the item's name or key) and a Copy button.
	function snip( oid, label, tpl, obj, note ) {
		return '<div class="mnprcp-snip"><span class="mnprcp-snip-label">' + esc( label ) + '</span>' +
			'<span class="mnprcp-snip-code"><code data-snip="' + oid + '" data-tpl="' + esc( tpl ) + '">' + esc( fill( tpl, obj ) ) + '</code>' +
			'<button type="button" class="button button-small mnprcp-copy" data-mnprcp-copy data-done="' + esc( S.copied ) + '">' + esc( S.copy ) + '</button></span>' +
			( note ? '<span class="mnprcp-snip-note">' + esc( note ) + '</span>' : '' ) + '</div>';
	}

	function fill( tpl, obj ) {
		return tpl.replace( /\{name\}/g, obj.name || 'field_name' ).replace( /\{key\}/g, obj.key || 'section' );
	}

	function refreshSnips( oid ) {
		var obj = reg[ oid ];
		root.querySelectorAll( '[data-snip="' + oid + '"]' ).forEach( function ( el ) {
			el.textContent = fill( el.getAttribute( 'data-tpl' ), obj );
		} );
	}

	function panel( oid, inner ) {
		return '<details class="mnprcp-use" data-panel="' + oid + '"' + ( openPanels[ oid ] ? ' open' : '' ) + '>' +
			'<summary>' + esc( S.useTitle ) + '</summary><div class="mnprcp-use-body">' + inner +
			'<p class="mnprcp-use-more"><a href="' + esc( data.displayUrl ) + '">' + esc( S.useMore ) + '</a></p></div></details>';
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

	function usePanel( f, fid, section ) {
		var h;
		if ( section ) {
			h = snip( fid, S.useShortcode, '[mnprcp_field name="{name}"]', f, S.useShortcodeNote );
			h += snip( fid, S.useBuilder, '{name}', f, builderNote( f ) || S.useBuilderNote );
			h += snip( fid, S.usePhp, "<?php mnprcp_the_field( '{name}' ); ?>", f, S.usePhpNote );
			h += '<p class="description">' + esc( S.useFieldBlock ) + '</p>';
		} else {
			h = snip( fid, S.useShortcode, '[mnprcp_site name="{name}"]', f, S.useSiteShortcodeNote );
			h += snip( fid, S.useBuilder, 'mnprcp_site_{name}', f, S.useSiteOption );
			h += snip( fid, S.usePhp, "<?php mnprcp_the_site_detail( '{name}' ); ?>", f, '' );
		}
		return panel( fid, h );
	}

	function sectionPanel( s, sid ) {
		var hasDate = ( s.fields || [] ).some( function ( f ) {
			return [ 'date', 'datetime' ].indexOf( f.type ) !== -1;
		} );
		var h = snip( sid, S.useList, '[mnprcp_list section="{key}"]', s, S.useListNote );
		if ( hasDate ) {
			h += snip( sid, S.useUpcoming, '[mnprcp_list section="{key}" show="upcoming"]', s, S.useUpcomingNote );
		}
		h += snip( sid, S.useCards, '[mnprcp_list section="{key}" layout="cards" limit="6"]', s, S.useListOptions );
		h += '<p class="description">' + esc( S.useListBlock ) + '</p>';
		if ( 'existing' !== s.source && false !== s.public && false !== s.has_archive && s.slug ) {
			h += '<p class="description">' + esc( S.useArchive ) + ' <code>' + esc( data.homeUrl + s.slug + '/' ) + '</code></p>';
		}
		return panel( sid, h );
	}

	root.addEventListener( 'toggle', function ( e ) {
		var d = e.target;
		if ( d.matches && d.matches( 'details[data-panel]' ) ) {
			openPanels[ d.getAttribute( 'data-panel' ) ] = d.open;
		}
	}, true );

	function settingsFor( f, fid ) {
		var t = types[ f.type ];
		if ( ! t ) {
			return '';
		}
		var L = S.settingLabels;
		var h = '';
		Object.keys( t.settings ).forEach( function ( key ) {
			if ( 'mobile_version' === key || 'crop_position' === key ) {
				return; // Not available yet.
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
				h += check( fid, key, label, !! val );
			} else if ( 'number' === typeof def ) {
				h += input( fid, key, label, val, '', 'small', 'number', 'int' );
			} else {
				h += input( fid, key, label, val, '', 'small' );
			}
		} );
		return h ? '<div class="mnprcp-settings">' + h + '</div>' : '';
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
		$( root ).find( '[data-sortable="sections"]' ).sortable( {
			handle: '.mnprcp-handle',
			axis: 'y',
			update: function () {
				var current = 'site' === selected ? null : cfg.sections[ selected ];
				var order = $( this ).children( 'li' ).map( function () {
					return reg[ this.getAttribute( 'data-obj' ) ];
				} ).get();
				cfg.sections = order;
				selected = current ? cfg.sections.indexOf( current ) : 'site';
				dirty();
				render();
			}
		} );
		$( root ).find( '.mnprcp-flist' ).each( function () {
			var list = reg[ this.getAttribute( 'data-list' ) ];
			$( this ).sortable( {
				handle: '> .mnprcp-fhead > .mnprcp-handle',
				items: '> .mnprcp-fcard',
				axis: 'y',
				update: function () {
					var order = $( this ).children( '.mnprcp-fcard' ).map( function () {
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

	function newSection() {
		var s = {
			label: '',
			singular: '',
			key: '',
			icon: 'list',
			source: 'new',
			post_type: '',
			supports: { title: true, editor: false, thumbnail: false },
			'public': true,
			has_archive: true,
			slug: '',
			enabled: true,
			own_only: false,
			auto_display: true,
			schema: '',
			schema_map: {},
			fields: []
		};
		Object.defineProperty( s, '__isNew', { value: true, writable: true } );
		cfg.sections.push( s );
		selected = cfg.sections.length - 1;
		return s;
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

		// New items: fill in names from the label until the person edits them.
		if ( 'label' === prop && obj.__isNew ) {
			if ( isSection ) {
				if ( ! obj.__keyEdited ) {
					obj.key = slug( value, 32 );
					setVal( oid, 'key', obj.key );
				}
				if ( 'new' === obj.source && ! obj.__post_typeEdited ) {
					obj.post_type = ( 'mnprcp_' + obj.key ).slice( 0, 20 ).replace( /_+$/, '' );
					setVal( oid, 'post_type', obj.post_type );
				}
				if ( ! obj.slug || obj.__autoSlug ) {
					obj.slug = obj.key.replace( /_/g, '-' );
					Object.defineProperty( obj, '__autoSlug', { value: true, writable: true, configurable: true } );
					setVal( oid, 'slug', obj.slug );
				}
			} else if ( ! obj.__nameEdited ) {
				obj.name = unique( slug( value, 64 ), listContaining( obj ) || [], obj );
				setVal( oid, 'name', obj.name );
			}
		}
		if ( 'slug' === prop ) {
			Object.defineProperty( obj, '__autoSlug', { value: false, writable: true, configurable: true } );
		}

		// Keep headers in step without redrawing (so typing isn't interrupted).
		if ( 'label' === prop ) {
			var lab = root.querySelector( '[data-label-of="' + oid + '"]' );
			if ( lab ) {
				lab.textContent = value || S.newField;
			}
			if ( isSection ) {
				var navBtn = root.querySelector( '.mnprcp-nav-list li[data-obj="' + oid + '"] button' );
				if ( navBtn ) {
					navBtn.textContent = value || S.newSection;
				}
			}
		}
		if ( 'name' === prop || 'label' === prop ) {
			var nm = root.querySelector( '[data-name-of="' + oid + '"]' );
			if ( nm ) {
				nm.textContent = obj.name || '';
			}
		}
		if ( 'name' === prop || 'key' === prop || 'label' === prop ) {
			refreshSnips( oid );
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

	root.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-act]' );
		if ( ! btn ) {
			return;
		}
		var act = btn.getAttribute( 'data-act' );
		var obj = reg[ btn.getAttribute( 'data-obj' ) ];
		var list = reg[ btn.getAttribute( 'data-list' ) ];

		switch ( act ) {
			case 'select':
				selected = 'site' === btn.getAttribute( 'data-i' ) ? 'site' : parseInt( btn.getAttribute( 'data-i' ), 10 );
				confirmingRemove = false;
				render();
				break;
			case 'add-section':
				newSection();
				confirmingRemove = false;
				dirty();
				render();
				focusFirst( '.mnprcp-panel input[type=text]' );
				break;
			case 'remove-section':
				confirmingRemove = true;
				render();
				break;
			case 'remove-section-no':
				confirmingRemove = false;
				render();
				break;
			case 'remove-section-yes':
				cfg.sections.splice( selected, 1 );
				selected = cfg.sections.length ? Math.min( selected, cfg.sections.length - 1 ) : 'site';
				confirmingRemove = false;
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
	} );
	// The Save button stays disabled until the builder is ready, so an empty setup can't be sent.
	var saveBtn = form.querySelector( '[data-mnprcp-save]' );
	if ( saveBtn ) {
		saveBtn.disabled = false;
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
			newSection();
			dirty();
			render();
			focusFirst( '.mnprcp-panel input[type=text]' );
		} );
	}

	render();
}( jQuery ) );
