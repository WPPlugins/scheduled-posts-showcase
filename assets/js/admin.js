/**
 * Scheduled Posts Showcase - Admin JavaScript
 *
 * Handles:
 * - Conditional field visibility
 * - Color picker initialization
 * - Icon selector interactions
 *
 * @package Scheduled_Posts_Showcase
 */

( function( $ ) {
	'use strict';

	/**
	 * Initialize when document is ready.
	 */
	$( document ).ready( function() {
		initColorPicker();
		initConditionalFields();
		initIconSelector();
		initPickers();
		initTaxonomyFilters();
	} );

	/**
	 * Initialize WordPress color picker.
	 */
	function initColorPicker() {
		if ( $.fn.wpColorPicker ) {
			$( '.sps-color-picker' ).wpColorPicker();
		}
	}

	/**
	 * Initialize conditional field visibility.
	 *
	 * Hides/shows entire table rows based on parent field state.
	 */
	function initConditionalFields() {
		// Show excerpt -> Excerpt length row
		$( '#spscase_show_excerpt' ).on( 'change', function() {
			var $dependentRow = $( this ).closest( 'tr' ).next( 'tr' );
			if ( $dependentRow.find( '.sps-conditional-field' ).length ) {
				toggleRow( $dependentRow, $( this ).is( ':checked' ) );
			}
		} ).trigger( 'change' );

		// Show image -> Image size row
		$( '#spscase_show_image' ).on( 'change', function() {
			var $dependentRow = $( this ).closest( 'tr' ).next( 'tr' );
			if ( $dependentRow.find( '.sps-conditional-field' ).length ) {
				toggleRow( $dependentRow, $( this ).is( ':checked' ) );
			}
		} ).trigger( 'change' );

		// List style -> Icon row
		$( '#spscase_list_style' ).on( 'change', function() {
			var $dependentRow = $( this ).closest( 'tr' ).next( 'tr' );
			if ( $dependentRow.find( '.sps-conditional-field' ).length ) {
				toggleRow( $dependentRow, $( this ).val() === 'dashicon' );
			}
		} ).trigger( 'change' );
	}

	/**
	 * Toggle entire table row visibility.
	 *
	 * @param {jQuery} $row Table row element.
	 * @param {boolean} show Whether to show or hide.
	 */
	function toggleRow( $row, show ) {
		if ( show ) {
			$row.show();
		} else {
			$row.hide();
		}
	}

	/**
	 * Show only the taxonomy selectors that belong to the checked post types.
	 *
	 * Every public taxonomy is printed by PHP with a data-post-types
	 * attribute, so the list reacts to the checkboxes without saving first.
	 * Without JavaScript all of them stay visible, which still works.
	 */
	function initTaxonomyFilters() {
		var $filters = $( '.sps-taxonomy-filter' );
		var $postTypes = $( '.sps-post-type-checkbox' );
		var $mode = $( '.sps-tax-mode' );

		if ( ! $filters.length ) {
			return;
		}

		function refresh() {
			var checked = $postTypes.filter( ':checked' ).map( function() {
				return this.value;
			} ).get();
			var allTypes = $( '.sps-picker-all-checkbox[name$="[post_types_all]"]' ).prop( 'checked' );

			$filters.each( function() {
				var owners = ( $( this ).data( 'post-types' ) || '' ).toString().split( ',' );
				var visible = allTypes || ! $postTypes.length || owners.some( function( postType ) {
					return checked.indexOf( postType ) !== -1;
				} );

				$( this ).toggle( visible );
			} );

			// The include/exclude choice only means something once a term of a
			// visible taxonomy is ticked, and that taxonomy is not on "any".
			var terms = 0;
			$filters.filter( ':visible' ).each( function() {
				if ( ! $( this ).find( '.sps-picker-all-checkbox' ).prop( 'checked' ) ) {
					terms += $( this ).find( '.sps-term-checkbox:checked' ).length;
				}
			} );

			$mode.toggle( terms > 0 );
		}

		$postTypes.on( 'change', refresh );
		$filters.on( 'change', '.sps-term-checkbox, .sps-picker-all-checkbox', refresh );
		$( '.sps-picker-all-checkbox' ).on( 'change', refresh );
		$( document ).on( 'sps-picker-change', refresh );
		refresh();
	}

	/**
	 * Checkbox pickers: select all / none, and the "all of them" box taking
	 * over the list it overrides.
	 *
	 * The bulk links are a shortcut for ticking, and the dimming only makes
	 * visible that while "all of them" is on, the individual boxes decide
	 * nothing. With JavaScript off, the pickers still work as plain checkboxes.
	 */
	function syncPicker( $picker ) {
		// Dimmed through CSS, never `disabled`: a disabled checkbox posts
		// nothing, so ticking "all of them" and saving would wipe the selection
		// underneath, which has to survive for when it is unticked again.
		var on = $picker.find( '.sps-picker-all-checkbox' ).prop( 'checked' );

		$picker.find( '.sps-picker-grid' ).toggleClass( 'sps-picker-disabled', !! on );
		$picker.find( '.sps-picker-bulk button' ).prop( 'disabled', !! on );
	}

	function initPickers() {
		$( '.sps-picker' ).each( function() {
			syncPicker( $( this ) );
		} );
	}

	// Delegated on document so widget forms opened later, which build their own
	// pickers, work without re-initializing anything.
	$( document ).on( 'click', '.sps-picker-select-all, .sps-picker-select-none', function( e ) {
		e.preventDefault();

		var checked = $( this ).hasClass( 'sps-picker-select-all' );

		$( this ).closest( '.sps-picker' )
			.find( '.sps-picker-grid input[type="checkbox"]' )
			.prop( 'checked', checked );

		$( document ).trigger( 'sps-picker-change' );
	} );

	$( document ).on( 'change', '.sps-picker-all-checkbox', function() {
		syncPicker( $( this ).closest( '.sps-picker' ) );
	} );

	// The block-based widgets screen builds each form when it is opened.
	$( document ).on( 'widget-added widget-updated', function( e, widget ) {
		$( widget ).find( '.sps-picker' ).each( function() {
			syncPicker( $( this ) );
		} );
	} );

	/**
	 * Initialize icon selector interactions.
	 */
	function initIconSelector() {
		var $iconOptions = $( '.sps-icon-option' );

		if ( ! $iconOptions.length ) {
			return;
		}

		// Handle clicks on icon labels.
		$iconOptions.on( 'click', function() {
			var $container = $( this ).closest( '.sps-icon-selector' );
			$container.find( '.sps-icon-option' ).removeClass( 'selected' );
			$( this ).addClass( 'selected' );
		} );

		// Set initial state.
		$iconOptions.each( function() {
			var $input = $( this ).find( 'input[type="radio"]' );
			if ( $input.is( ':checked' ) ) {
				$( this ).addClass( 'selected' );
			}
		} );
	}

} )( jQuery );