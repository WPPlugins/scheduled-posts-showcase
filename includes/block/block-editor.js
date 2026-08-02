/**
 * Scheduled Posts Showcase - Gutenberg Block
 *
 * Registers the block using vanilla JavaScript (no JSX, no build step).
 * Block metadata (title, description, icon, category, keywords, supports,
 * apiVersion, attributes) lives in block.json. This file only provides the
 * runtime edit/save behavior.
 *
 * @package Scheduled_Posts_Showcase
 */

( function() {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var ServerSideRender = wp.serverSideRender;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var ToggleControl = wp.components.ToggleControl;
	var SelectControl = wp.components.SelectControl;
	var CheckboxControl = wp.components.CheckboxControl;
	var RadioControl = wp.components.RadioControl;
	var RangeControl = wp.components.RangeControl;
	var Button = wp.components.Button;

	// Get localized data.
	var config = window.spscaseBlock || {};
	var postTypes = config.postTypes || [];
	var taxonomies = config.taxonomies || [];
	var authors = config.authors || [];
	var icons = config.icons || [];
	var headingTags = config.headingTags || {};
	var imageSizes = config.imageSizes || [
		{ value: 'thumbnail', label: 'Thumbnail' },
		{ value: 'medium', label: 'Medium' }
	];
	var settingsUrl = config.settingsUrl || '';
	var i18n = config.i18n || {};

	// Build heading tag options.
	var headingTagOptions = Object.keys( headingTags ).map( function( key ) {
		return { value: key, label: headingTags[ key ] };
	} );

	/**
	 * Icon selector component.
	 */
	function IconSelector( props ) {
		var value = props.value;
		var onChange = props.onChange;

		var buttons = icons.map( function( icon ) {
			var isSelected = icon === value;
			return el(
				'button',
				{
					key: icon,
					type: 'button',
					onClick: function() { onChange( icon ); },
					title: icon.replace( 'dashicons-', '' ),
					style: {
						display: 'inline-flex',
						alignItems: 'center',
						justifyContent: 'center',
						width: '32px',
						height: '32px',
						margin: '2px',
						border: isSelected ? '2px solid #0073aa' : '1px solid #ddd',
						borderRadius: '4px',
						background: isSelected ? '#f0f6fc' : '#fff',
						cursor: 'pointer',
						padding: 0
					}
				},
				el( 'span', {
					className: 'dashicons ' + icon,
					style: {
						color: isSelected ? '#0073aa' : '#50575e',
						fontSize: '16px',
						width: '16px',
						height: '16px'
					}
				} )
			);
		} );

		return el( 'div', { style: { display: 'flex', flexWrap: 'wrap' } }, buttons );
	}

	/**
	 * Resolve the post types in play for a block.
	 *
	 * An empty postTypes array means the block was inserted before 1.3.0, or
	 * the editor has not touched the selection yet, so the legacy single
	 * attribute is used.
	 *
	 * @param {Object} attributes Block attributes.
	 * @return {Array} Post type slugs.
	 */
	function getSelectedPostTypes( attributes ) {
		if ( attributes.postTypes && attributes.postTypes.length ) {
			return attributes.postTypes;
		}

		return attributes.postType ? [ attributes.postType ] : [];
	}

	/**
	 * One checkbox picker: an "all of them" box, select all / none, and the
	 * list itself, dimmed while the "all" box decides for it.
	 *
	 * Mirrors the settings page, so both screens read the same way.
	 *
	 * @param {Object} props Picker props.
	 * @return {Object} Element.
	 */
	function Picker( props ) {
		var values = props.values || [];
		var allOn = !! props.allChecked;

		function setValues( next ) {
			props.onChange( next );
		}

		var children = [];

		children.push( el( CheckboxControl, {
			key: 'all',
			className: 'sps-picker-all',
			label: props.allLabel,
			help: props.allHelp,
			checked: allOn,
			__nextHasNoMarginBottom: true,
			onChange: props.onAllChange
		} ) );

		children.push( el( 'p', { key: 'bulk', className: 'sps-picker-bulk' },
			el( Button, {
				variant: 'link',
				disabled: allOn,
				onClick: function() {
					setValues( props.options.map( function( option ) { return option.value; } ) );
				}
			}, i18n.selectAll || 'Select all' ),
			el( 'span', { 'aria-hidden': true, style: { margin: '0 6px', color: '#8c8f94' } }, '|' ),
			el( Button, {
				variant: 'link',
				disabled: allOn,
				onClick: function() { setValues( [] ); }
			}, i18n.deselectAll || 'Deselect all' )
		) );

		children.push( el( 'div', {
			key: 'grid',
			style: allOn ? { opacity: 0.5, pointerEvents: 'none' } : null
		}, props.options.map( function( option ) {
			return el( CheckboxControl, {
				key: option.value,
				label: option.label,
				checked: values.indexOf( option.value ) !== -1,
				__nextHasNoMarginBottom: true,
				onChange: function( checked ) {
					var next = values.filter( function( value ) {
						return value !== option.value;
					} );

					if ( checked ) {
						next.push( option.value );
					}

					setValues( next );
				}
			} );
		} ) ) );

		return el( 'div', { style: { marginBottom: '20px' } },
			el( 'p', { className: 'components-base-control__label', style: { marginBottom: '8px' } }, props.label ),
			children
		);
	}

	/**
	 * Register the block.
	 *
	 * Metadata comes from block.json; only edit/save are defined here.
	 */
	registerBlockType( 'scheduled-posts-showcase/scheduled-posts', {
		/**
		 * Edit function - renders block in editor.
		 */
		edit: function( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var selectedPostTypes = getSelectedPostTypes( attributes );

			// Build inspector controls.
			var inspectorPanels = [];

			// Display Options Panel.
			inspectorPanels.push(
				el( PanelBody, { title: i18n.displayOptions || 'Display options', initialOpen: true, key: 'display' },
					el( RangeControl, {
						label: i18n.count || 'Number of posts',
						value: attributes.count,
						onChange: function( value ) { setAttributes( { count: value } ); },
						min: 1,
						max: 20
					} ),
					el( Picker, {
						label: i18n.postTypes || 'Post types',
						options: postTypes,
						values: selectedPostTypes,
						allChecked: !! attributes.postTypesAll,
						allLabel: i18n.allPostTypes || 'All content types',
						allHelp: i18n.allPostTypesHelp || 'Including any registered later.',
						onAllChange: function( checked ) { setAttributes( { postTypesAll: checked } ); },
						onChange: function( next ) {
							setAttributes( {
								postTypes: next,
								// Keep the legacy attribute meaningful for
								// anything still reading it.
								postType: next.length ? next[ 0 ] : attributes.postType
							} );
						}
					} ),
					el( SelectControl, {
						label: i18n.order || 'Order',
						value: attributes.order,
						options: [
							{ value: 'ASC', label: i18n.orderAsc || 'Ascending (next first)' },
							{ value: 'DESC', label: i18n.orderDesc || 'Descending (furthest first)' }
						],
						onChange: function( value ) { setAttributes( { order: value } ); }
					} ),
					el( ToggleControl, {
						label: i18n.showImage || 'Show featured image',
						checked: attributes.showImage,
						onChange: function( value ) { setAttributes( { showImage: value } ); }
					} ),
					attributes.showImage && el( SelectControl, {
						label: i18n.imageSize || 'Image size',
						value: attributes.imageSize,
						options: imageSizes,
						onChange: function( value ) { setAttributes( { imageSize: value } ); }
					} ),
					el( ToggleControl, {
						label: i18n.showDate || 'Show date',
						checked: attributes.showDate,
						onChange: function( value ) { setAttributes( { showDate: value } ); }
					} ),
					el( ToggleControl, {
						label: i18n.showExcerpt || 'Show excerpt',
						checked: attributes.showExcerpt,
						onChange: function( value ) { setAttributes( { showExcerpt: value } ); }
					} ),
					el( ToggleControl, {
						label: i18n.showCategories || 'Show categories',
						checked: attributes.showCategories,
						onChange: function( value ) { setAttributes( { showCategories: value } ); }
					} )
				)
			);

			// Content Filters Panel. Only the taxonomies of the selected post
			// types are offered, and only if they have terms to pick from.
			var filterControls = [];
			var hasCheckedTerms = false;

			taxonomies.forEach( function( taxonomy ) {
				var belongs = taxonomy.postTypes.some( function( postType ) {
					return selectedPostTypes.indexOf( postType ) !== -1;
				} );

				if ( ! belongs || ! taxonomy.terms.length ) {
					return;
				}

				var current = ( ( attributes.taxonomyTerms && attributes.taxonomyTerms[ taxonomy.slug ] ) || [] ).map( String );
				var taxonomyAll = attributes.taxonomyAll || [];
				var isAll = taxonomyAll.indexOf( taxonomy.slug ) !== -1;

				hasCheckedTerms = hasCheckedTerms || ( ! isAll && current.length > 0 );

				filterControls.push(
					el( Picker, {
						key: 'taxonomy-' + taxonomy.slug,
						label: taxonomy.label,
						options: taxonomy.terms,
						values: current,
						allChecked: isAll,
						allLabel: ( i18n.anyTerm || 'Any %s' ).replace( '%s', taxonomy.singular || taxonomy.label ),
						allHelp: i18n.anyTermHelp || 'Does not filter, terms created later included.',
						onAllChange: function( checked ) {
							var next = taxonomyAll.filter( function( slug ) {
								return slug !== taxonomy.slug;
							} );

							if ( checked ) {
								next.push( taxonomy.slug );
							}

							setAttributes( { taxonomyAll: next } );
						},
						onChange: function( values ) {
							var next = Object.assign( {}, attributes.taxonomyTerms || {} );

							if ( values.length ) {
								next[ taxonomy.slug ] = values.map( Number );
							} else {
								delete next[ taxonomy.slug ];
							}

							setAttributes( { taxonomyTerms: next } );
						}
					} )
				);
			} );

			// The include/exclude choice only means something once a term is checked.
			if ( hasCheckedTerms ) {
				filterControls.push( el( RadioControl, {
					key: 'tax-mode',
					label: i18n.taxMode || 'With the terms checked above:',
					selected: attributes.taxMode,
					options: [
						{ value: 'include', label: i18n.taxModeInclude || 'Show only the posts in those terms' },
						{ value: 'exclude', label: i18n.taxModeExclude || 'Hide the posts in those terms' }
					],
					onChange: function( value ) { setAttributes( { taxMode: value } ); }
				} ) );
			}

			if ( authors.length ) {
				filterControls.push(
					el( Picker, {
						key: 'authors',
						label: i18n.authors || 'Authors',
						options: authors,
						values: ( attributes.authors || [] ).map( String ),
						allChecked: !! attributes.authorsAll,
						allLabel: i18n.anyAuthor || 'Any author',
						allHelp: i18n.anyAuthorHelp || 'Does not filter, users added later included.',
						onAllChange: function( checked ) { setAttributes( { authorsAll: checked } ); },
						onChange: function( values ) {
							setAttributes( { authors: values.map( Number ) } );
						}
					} )
				);
			}

			if ( filterControls.length ) {
				inspectorPanels.push(
					el( PanelBody, { title: i18n.contentFilters || 'Content filters', initialOpen: false, key: 'filters' },
						el( 'p', { style: { marginTop: 0 } }, i18n.contentFiltersHelp || 'Leave everything unselected to use the filters from the global settings.' ),
						filterControls
					)
				);
			}

			// Appearance Panel.
			inspectorPanels.push(
				el( PanelBody, { title: i18n.appearance || 'Appearance', initialOpen: true, key: 'appearance' },
					el( TextControl, {
						label: i18n.heading || 'Heading text',
						value: attributes.heading,
						onChange: function( value ) { setAttributes( { heading: value } ); }
					} ),
					el( SelectControl, {
						label: i18n.headingTag || 'Heading tag',
						value: attributes.headingTag,
						options: headingTagOptions,
						onChange: function( value ) { setAttributes( { headingTag: value } ); }
					} ),
					el( SelectControl, {
						label: i18n.listStyle || 'List style',
						value: attributes.listStyle,
						options: [
							{ value: 'theme', label: i18n.listStyleTheme || 'Theme default' },
							{ value: 'dashicon', label: i18n.listStyleDashicon || 'Dashicon' },
							{ value: 'none', label: i18n.listStyleNone || 'None' }
						],
						onChange: function( value ) { setAttributes( { listStyle: value } ); }
					} ),
					attributes.listStyle === 'dashicon' && el( Fragment, null,
						el( 'p', { style: { marginBottom: '8px', marginTop: '16px' } }, i18n.icon || 'Icon' ),
						el( IconSelector, {
							value: attributes.icon,
							onChange: function( value ) { setAttributes( { icon: value } ); }
						} )
					),
					el( SelectControl, {
						label: i18n.containerStyle || 'Container style',
						value: attributes.containerStyle,
						options: [
							{ value: 'card', label: i18n.containerCard || 'Card' },
							{ value: 'minimal', label: i18n.containerMinimal || 'Minimal' }
						],
						onChange: function( value ) { setAttributes( { containerStyle: value } ); }
					} ),
					el( TextControl, {
						label: i18n.customClass || 'Extra CSS class',
						value: attributes.customClass,
						onChange: function( value ) { setAttributes( { customClass: value } ); },
						help: i18n.customClassHelp || 'Adds the class to this block container. You still need to write the CSS yourself.'
					} )
				)
			);

			// Additional Content Panel.
			inspectorPanels.push(
				el( PanelBody, { title: i18n.additionalContent || 'Additional content', initialOpen: true, key: 'content' },
					el( TextareaControl, {
						label: i18n.footer || 'Footer HTML',
						value: attributes.footer,
						onChange: function( value ) { setAttributes( { footer: value } ); },
						rows: 3,
						placeholder: i18n.footerPlaceholder || 'Add a call to action or additional text (optional).\nAllowed HTML: <a>, <strong>, <em>, <br>, <span>, <p>'
					} ),
					el( TextControl, {
						label: i18n.noPostsMessage || 'No posts message',
						value: attributes.noPostsMessage,
						onChange: function( value ) { setAttributes( { noPostsMessage: value } ); }
					} )
				)
			);

			// Settings button.
			if ( settingsUrl ) {
				inspectorPanels.push(
					el( 'div', { style: { padding: '0 16px 16px' }, key: 'settings-link' },
						el( Button, {
							variant: 'secondary',
							href: settingsUrl,
							target: '_blank',
							style: { width: '100%', justifyContent: 'center' }
						}, i18n.configureDefaults || 'Configure global defaults' )
					)
				);
			}

			// Build complete edit output with useBlockProps wrapper.
			return el( Fragment, null,
				el( InspectorControls, null, inspectorPanels ),
				el( 'div', blockProps,
					el( ServerSideRender, {
						block: 'scheduled-posts-showcase/scheduled-posts',
						attributes: attributes
					} )
				)
			);
		},

		/**
		 * Save function - returns null for dynamic block.
		 */
		save: function() {
			return null;
		}
	} );

} )();
