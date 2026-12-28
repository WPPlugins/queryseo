/**
 * "Live Search" block: the [querypress] search with its options in the sidebar.
 * Plain JavaScript (no build step), using the packages WordPress already loads.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var Disabled = wp.components.Disabled;
	var ServerSideRender = wp.serverSideRender;
	var useSelect = wp.data.useSelect;
	var blockData = window.querypressBlock || { types: [] };

	/**
	 * Choices for "Search in": records, each content type from "Search also in",
	 * those types together, and everything.
	 */
	function sourceOptions( current ) {
		var types = blockData.types || [];
		var options = [ { label: blockData.records || __( 'Records', 'paco-live-search' ), value: '' } ];
		var values = [];

		types.forEach( function ( type ) {
			options.push( { label: type.label, value: type.value } );
			values.push( type.value );
		} );

		if ( types.length > 1 ) {
			options.push( {
				label: types.map( function ( type ) { return type.label; } ).join( ' + ' ),
				value: values.join( ',' )
			} );
		}

		if ( types.length ) {
			options.push( { label: __( 'Everything (records and content)', 'paco-live-search' ), value: 'all' } );
		}

		// Keep a value saved before the settings changed, so it is not lost silently.
		var known = options.some( function ( option ) { return option.value === current; } );
		if ( current && ! known ) {
			options.push( { label: current, value: current } );
		}

		return options;
	}

	wp.blocks.registerBlockType( 'querypress/search', {
		title: __( 'Live Search', 'paco-live-search' ),
		description: __( 'Your directory with live search and filters.', 'paco-live-search' ),

		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			var terms = useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'taxonomy', 'querypress_category', { per_page: -1, hide_empty: false } );
			}, [] );

			var categoryOptions = [ { label: __( 'All categories', 'paco-live-search' ), value: '' } ];
			( terms || [] ).forEach( function ( term ) {
				categoryOptions.push( { label: term.name, value: term.slug } );
			} );

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Search options', 'paco-live-search' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Search in', 'paco-live-search' ),
							help: ( blockData.types || [] ).length
								? __( 'Records, or the content types chosen in Live Search > Settings > Search also in.', 'paco-live-search' )
								: __( 'To search posts or pages too, turn them on in Live Search > Settings > Search also in.', 'paco-live-search' ),
							value: attributes.source,
							options: sourceOptions( attributes.source ),
							onChange: function ( value ) {
								setAttributes( { source: value, category: '' } );
							}
						} ),
						'' === attributes.source && el( SelectControl, {
							label: __( 'Category', 'paco-live-search' ),
							help: __( 'Show only the records of one category.', 'paco-live-search' ),
							value: attributes.category,
							options: categoryOptions,
							onChange: function ( value ) {
								setAttributes( { category: value } );
							}
						} ),
						el( SelectControl, {
							label: __( 'Search box width', 'paco-live-search' ),
							value: attributes.form,
							options: [
								{ label: __( 'As in the settings', 'paco-live-search' ), value: '' },
								{ label: __( 'Full width', 'paco-live-search' ), value: 'wide' },
								{ label: __( 'Compact', 'paco-live-search' ), value: 'compact' }
							],
							onChange: function ( value ) {
								setAttributes( { form: value } );
							}
						} ),
						el( RangeControl, {
							label: __( 'Results per page', 'paco-live-search' ),
							help: __( 'At 0, the number chosen in the settings is used.', 'paco-live-search' ),
							value: attributes.perPage,
							min: 0,
							max: 60,
							onChange: function ( value ) {
								setAttributes( { perPage: value || 0 } );
							}
						} ),
						el( ToggleControl, {
							label: __( 'Show the filters', 'paco-live-search' ),
							checked: attributes.showFilters,
							onChange: function ( value ) {
								setAttributes( { showFilters: value } );
							}
						} ),
						el( ToggleControl, {
							label: __( 'Show the category filter', 'paco-live-search' ),
							checked: attributes.showCategoryFilter,
							onChange: function ( value ) {
								setAttributes( { showCategoryFilter: value } );
							}
						} )
					)
				),
				el(
					Disabled,
					null,
					el( ServerSideRender, {
						block: 'querypress/search',
						attributes: attributes
					} )
				)
			);
		},

		// Rendered on the server, so the saved content stays the same when the plugin changes.
		save: function () {
			return null;
		}
	} );
} )( window.wp );
