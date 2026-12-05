/* MNPR Client Portal – blocks (no build step: plain wp.* globals) */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var C = wp.components;
	var SSR = wp.serverSideRender;
	var data = window.mnprcpBlocks || { sections: [], site: [] };

	function sectionByKey( key ) {
		for ( var i = 0; i < data.sections.length; i++ ) {
			if ( data.sections[ i ].key === key ) {
				return data.sections[ i ];
			}
		}
		return null;
	}

	function placeholder( text ) {
		return el( C.Placeholder, { icon: 'groups', label: __( 'Client Portal', 'mnpr-client-portal' ), instructions: text } );
	}

	/* ---------------- List ---------------- */

	wp.blocks.registerBlockType( 'mnprcp/list', {
		apiVersion: 3,
		title: __( 'Client Portal list', 'mnpr-client-portal' ),
		description: __( 'Show entries from a portal section, such as upcoming events or services.', 'mnpr-client-portal' ),
		category: 'widgets',
		icon: 'list-view',
		keywords: [ 'portal', 'events', 'list' ],
		// Preview in the block inserter: the first section's newest three items.
		example: data.sections.length ? { attributes: { section: data.sections[ 0 ].key, limit: 3 } } : undefined,
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var section = sectionByKey( a.section );
			var hasDate = section && section.fields.some( function ( f ) {
				return 'date' === f.type || 'datetime' === f.type;
			} );

			var controls = el( InspectorControls, {},
				el( C.PanelBody, { title: __( 'List settings', 'mnpr-client-portal' ) },
					el( C.SelectControl, {
						label: __( 'Section', 'mnpr-client-portal' ),
						value: a.section,
						options: [ { value: '', label: __( 'Choose a section…', 'mnpr-client-portal' ) } ].concat( data.sections.map( function ( s ) {
							return { value: s.key, label: s.label };
						} ) ),
						onChange: function ( v ) {
							set( { section: v, fields: [] } );
						}
					} ),
					hasDate && el( C.SelectControl, {
						label: __( 'Show', 'mnpr-client-portal' ),
						value: a.show,
						options: [
							{ value: 'all', label: __( 'All', 'mnpr-client-portal' ) },
							{ value: 'upcoming', label: __( 'Upcoming (today onwards)', 'mnpr-client-portal' ) },
							{ value: 'past', label: __( 'Past', 'mnpr-client-portal' ) }
						],
						onChange: function ( v ) {
							set( { show: v } );
						}
					} ),
					el( C.RangeControl, {
						label: __( 'How many', 'mnpr-client-portal' ),
						value: a.limit,
						min: 1,
						max: 50,
						onChange: function ( v ) {
							set( { limit: v || 1 } );
						}
					} ),
					el( C.SelectControl, {
						label: __( 'Layout', 'mnpr-client-portal' ),
						value: a.layout,
						options: [
							{ value: 'list', label: __( 'List', 'mnpr-client-portal' ) },
							{ value: 'cards', label: __( 'Cards', 'mnpr-client-portal' ) }
						],
						onChange: function ( v ) {
							set( { layout: v } );
						}
					} ),
					el( C.ToggleControl, {
						label: __( 'Show main image', 'mnpr-client-portal' ),
						checked: !! a.image,
						onChange: function ( v ) {
							set( { image: v } );
						}
					} ),
					el( C.TextControl, {
						label: __( 'Message when there\'s nothing to show', 'mnpr-client-portal' ),
						value: a.empty,
						onChange: function ( v ) {
							set( { empty: v } );
						}
					} )
				),
				section && el( C.PanelBody, { title: __( 'Fields to show', 'mnpr-client-portal' ), initialOpen: false },
					el( 'p', { className: 'components-base-control__help' }, __( 'Leave all unticked to show the first few fields.', 'mnpr-client-portal' ) ),
					section.fields.map( function ( f ) {
						return el( C.CheckboxControl, {
							key: f.name,
							label: f.label,
							checked: a.fields.indexOf( f.name ) !== -1,
							onChange: function ( on ) {
								var next = a.fields.filter( function ( n ) {
									return n !== f.name;
								} );
								if ( on ) {
									next.push( f.name );
								}
								// Keep the section's field order.
								next = section.fields.map( function ( x ) {
									return x.name;
								} ).filter( function ( n ) {
									return next.indexOf( n ) !== -1;
								} );
								set( { fields: next } );
							}
						} );
					} )
				)
			);

			var body = a.section ?
				el( SSR, { block: 'mnprcp/list', attributes: a } ) :
				placeholder( data.sections.length ? __( 'Choose a section in the block settings.', 'mnpr-client-portal' ) : __( 'Set up a section under Client Portal → Sections & fields first.', 'mnpr-client-portal' ) );

			return el( 'div', useBlockProps(), controls, body );
		},
		save: function () {
			return null;
		}
	} );

	/* ---------------- Field ---------------- */

	wp.blocks.registerBlockType( 'mnprcp/field', {
		apiVersion: 3,
		title: __( 'Client Portal field', 'mnpr-client-portal' ),
		description: __( 'Show one value: a field of this entry, a field from one of your pages, or a Business detail such as the phone number.', 'mnpr-client-portal' ),
		category: 'widgets',
		icon: 'editor-textcolor',
		usesContext: [ 'postId', 'postType' ],
		keywords: [ 'portal', 'field', 'business details', 'site details', 'page' ],
		// Preview in the block inserter: the first Site detail (e.g. the phone number).
		example: data.site.length ? { attributes: { source: 'site', name: data.site[ 0 ].name, label: true } } : undefined,
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var ctxType = props.context.postType;
			var ctxId = props.context.postId;

			var options = [ { value: '', label: __( 'Choose a field…', 'mnpr-client-portal' ) } ];
			var pages = data.pages || [];
			var page = null;
			pages.forEach( function ( p ) {
				if ( p.key === a.page ) {
					page = p;
				}
			} );
			if ( 'site' === a.source ) {
				data.site.forEach( function ( f ) {
					options.push( { value: f.name, label: f.label } );
				} );
			} else if ( 'page' === a.source ) {
				( page ? page.fields : [] ).forEach( function ( f ) {
					options.push( { value: f.name, label: f.label } );
				} );
			} else {
				data.sections.forEach( function ( s ) {
					if ( ctxType && s.postType !== ctxType && data.sections.some( function ( x ) {
						return x.postType === ctxType;
					} ) ) {
						return; // Inside an entry: only that section's fields.
					}
					s.fields.forEach( function ( f ) {
						options.push( { value: f.name, label: s.label + ': ' + f.label } );
					} );
				} );
			}

			var controls = el( InspectorControls, {},
				el( C.PanelBody, { title: __( 'Field settings', 'mnpr-client-portal' ) },
					el( C.SelectControl, {
						label: __( 'Show a value from', 'mnpr-client-portal' ),
						value: a.source,
						options: [
							{ value: 'post', label: __( 'This entry', 'mnpr-client-portal' ) },
							{ value: 'page', label: __( 'One of your pages', 'mnpr-client-portal' ) },
							{ value: 'site', label: __( 'Business details', 'mnpr-client-portal' ) }
						],
						onChange: function ( v ) {
							set( { source: v, name: '' } );
						}
					} ),
					'page' === a.source && el( C.SelectControl, {
						label: __( 'Page', 'mnpr-client-portal' ),
						value: a.page,
						options: [ { value: '', label: __( 'Choose a page…', 'mnpr-client-portal' ) } ].concat( pages.map( function ( p ) {
							return { value: p.key, label: p.label };
						} ) ),
						onChange: function ( v ) {
							set( { page: v, name: '' } );
						}
					} ),
					el( C.SelectControl, {
						label: __( 'Field', 'mnpr-client-portal' ),
						value: a.name,
						options: options,
						onChange: function ( v ) {
							set( { name: v } );
						}
					} ),
					el( C.ToggleControl, {
						label: __( 'Show the field label', 'mnpr-client-portal' ),
						checked: !! a.label,
						onChange: function ( v ) {
							set( { label: v } );
						}
					} ),
					el( C.ToggleControl, {
						label: __( 'Just the value', 'mnpr-client-portal' ),
						help: __( 'Leave out the field\'s display format and "If empty, show" text here.', 'mnpr-client-portal' ),
						checked: !! a.plain,
						onChange: function ( v ) {
							set( { plain: v } );
						}
					} ),
					el( C.SelectControl, {
						label: __( 'Image size', 'mnpr-client-portal' ),
						value: a.size,
						options: [
							{ value: 'thumbnail', label: __( 'Thumbnail', 'mnpr-client-portal' ) },
							{ value: 'medium', label: __( 'Medium', 'mnpr-client-portal' ) },
							{ value: 'large', label: __( 'Large', 'mnpr-client-portal' ) },
							{ value: 'full', label: __( 'Full size', 'mnpr-client-portal' ) }
						],
						onChange: function ( v ) {
							set( { size: v } );
						}
					} )
				)
			);

			var attrs = Object.assign( {}, a, { postId: ctxId || 0 } );
			var body = a.name ?
				el( SSR, { block: 'mnprcp/field', attributes: attrs } ) :
				placeholder( __( 'Choose a field in the block settings.', 'mnpr-client-portal' ) );

			return el( 'div', useBlockProps(), controls, body );
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
