<?php
/**
 * Block class.
 *
 * Registers and handles the Gutenberg block.
 *
 * @package Scheduled_Posts_Showcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SPSCASE_Block class.
 *
 * Manages the Gutenberg block registration and rendering.
 */
class SPSCASE_Block {

	/**
	 * Block name.
	 */
	const BLOCK_NAME = 'scheduled-posts-showcase/scheduled-posts';

	/**
	 * Initialize block.
	 *
	 * Called on init hook from main plugin file.
	 *
	 * @return void
	 */
	public static function init() {
		// Register the block from block.json metadata.
		self::register_block();

		// Localize editor script with runtime data once block.json has registered it.
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'localize_editor_script' ) );

		// Skip block rendering entirely when user cannot view (prevents empty wrapper).
		add_filter( 'pre_render_block', array( __CLASS__, 'maybe_skip_block_render' ), 10, 2 );
	}

	/**
	 * Skip block rendering when visibility restrictions apply.
	 *
	 * Uses pre_render_block to completely prevent the block wrapper
	 * from being rendered when the user cannot view the content.
	 *
	 * @param string|null $pre_render The pre-rendered content. Default null.
	 * @param array       $block      The block being rendered.
	 * @return string|null Empty string to skip rendering, or null to continue.
	 */
	public static function maybe_skip_block_render( $pre_render, $block ) {
		// Only process our block.
		if ( self::BLOCK_NAME !== $block['blockName'] ) {
			return $pre_render;
		}

		// Skip in editor/REST context - let normal rendering handle it.
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return $pre_render;
		}

		// If user cannot view, return empty string to skip rendering entirely.
		if ( ! spscase_user_can_view() ) {
			return '';
		}

		// Continue with normal rendering.
		return $pre_render;
	}

	/**
	 * Register the block from block.json metadata.
	 *
	 * Only render_callback travels in the second argument. The runtime
	 * defaults are applied through block_type_metadata_settings instead,
	 * because an 'attributes' key in the second argument replaces the whole
	 * array parsed from block.json rather than merging into it.
	 *
	 * @return void
	 */
	public static function register_block() {
		add_filter( 'block_type_metadata_settings', array( __CLASS__, 'apply_dynamic_attribute_defaults' ), 10, 2 );

		register_block_type(
			SPSCASE_PLUGIN_DIR . 'includes/block/',
			array(
				'render_callback' => array( __CLASS__, 'render_callback' ),
			)
		);

		remove_filter( 'block_type_metadata_settings', array( __CLASS__, 'apply_dynamic_attribute_defaults' ), 10 );
	}

	/**
	 * Apply the runtime defaults on top of the attributes from block.json.
	 *
	 * Filtering the parsed settings keeps block.json authoritative for the
	 * schema: every attribute keeps its 'type', and the four content filter
	 * attributes that carry no runtime default (postTypes, taxonomyTerms,
	 * taxonomyAll and authors) stay registered. Passing the defaults as an
	 * 'attributes' argument to register_block_type() dropped both, which
	 * left the block validating its attributes against a schema with no
	 * type and emitting a PHP warning per attribute on every render.
	 *
	 * @param array $settings Block settings parsed from block.json.
	 * @param array $metadata Raw block.json metadata.
	 * @return array Settings with the runtime defaults applied.
	 */
	public static function apply_dynamic_attribute_defaults( $settings, $metadata ) {
		if ( ! isset( $metadata['name'] ) || self::BLOCK_NAME !== $metadata['name'] ) {
			return $settings;
		}

		foreach ( self::get_dynamic_attribute_defaults() as $name => $override ) {
			if ( isset( $settings['attributes'][ $name ] ) ) {
				$settings['attributes'][ $name ]['default'] = $override['default'];
			}
		}

		return $settings;
	}

	/**
	 * Build attribute overrides with defaults from global settings.
	 *
	 * Only the default value is provided per attribute; types live in
	 * block.json and remain authoritative. The values are applied one by one
	 * in apply_dynamic_attribute_defaults() so the rest of each attribute
	 * definition survives.
	 *
	 * @return array Attribute overrides keyed by attribute name.
	 */
	private static function get_dynamic_attribute_defaults() {
		$settings = spscase_get_settings();

		return array(
			'count'          => array( 'default' => (int) $settings['count'] ),
			'postType'       => array( 'default' => (string) $settings['post_type'] ),
			// Content filters keep their empty block.json defaults on purpose:
			// an empty value means "inherit the global setting", which is also
			// what blocks inserted before 1.3.0 carry in their markup.
			'taxMode'        => array( 'default' => (string) $settings['tax_mode'] ),
			'postTypesAll'   => array( 'default' => (bool) $settings['post_types_all'] ),
			'authorsAll'     => array( 'default' => spscase_is_authors_all( $settings ) ),
			'order'          => array( 'default' => (string) $settings['order'] ),
			'showImage'      => array( 'default' => (bool) $settings['show_image'] ),
			'imageSize'      => array( 'default' => (string) $settings['image_size'] ),
			'showDate'       => array( 'default' => (bool) $settings['show_date'] ),
			'showExcerpt'    => array( 'default' => (bool) $settings['show_excerpt'] ),
			'showCategories' => array( 'default' => (bool) $settings['show_categories'] ),
			'heading'        => array( 'default' => (string) $settings['heading'] ),
			'headingTag'     => array( 'default' => (string) $settings['heading_tag'] ),
			'listStyle'      => array( 'default' => (string) $settings['list_style'] ),
			'icon'           => array( 'default' => (string) $settings['icon'] ),
			'containerStyle' => array( 'default' => (string) $settings['container_style'] ),
			'footer'         => array( 'default' => (string) $settings['footer'] ),
			'noPostsMessage' => array( 'default' => (string) $settings['no_posts_message'] ),
			// Default empty: this attribute is added on top of the global custom_class at render time.
			'customClass'    => array( 'default' => '' ),
		);
	}

	/**
	 * Localize the editor script with runtime data.
	 *
	 * Runs on enqueue_block_editor_assets so the script handle generated
	 * by block.json is already registered. Uses generate_block_asset_handle()
	 * to derive the handle without hardcoding the WP naming convention.
	 *
	 * @return void
	 */
	public static function localize_editor_script() {
		$handle = generate_block_asset_handle( self::BLOCK_NAME, 'editorScript' );

		// Bail if the editor script is not registered (block.json failed to load).
		if ( ! wp_script_is( $handle, 'registered' ) ) {
			return;
		}

		// Get post types for dropdown.
		$post_types        = get_post_types( array( 'public' => true ), 'objects' );
		$post_type_options = array();
		foreach ( $post_types as $post_type ) {
			if ( 'attachment' === $post_type->name ) {
				continue;
			}
			$post_type_options[] = array(
				'value' => $post_type->name,
				'label' => $post_type->labels->singular_name,
			);
		}

		// Build image size options for the SelectControl.
		$image_size_options = array();
		foreach ( spscase_get_image_size_options() as $slug => $label ) {
			$image_size_options[] = array(
				'value' => $slug,
				'label' => $label,
			);
		}

		// Taxonomies of every available post type, each one tagged with the
		// post types it belongs to so the inspector can show only the relevant
		// ones as the post type selection changes.
		$taxonomy_options = array();
		foreach ( $post_type_options as $post_type_option ) {
			$post_type = $post_type_option['value'];

			foreach ( spscase_get_taxonomy_options( array( $post_type ) ) as $taxonomy => $label ) {
				if ( ! isset( $taxonomy_options[ $taxonomy ] ) ) {
					$terms = array();
					foreach ( spscase_get_term_options( $taxonomy ) as $term_id => $term_name ) {
						$terms[] = array(
							'value' => (string) $term_id,
							'label' => $term_name,
						);
					}

					$taxonomy_options[ $taxonomy ] = array(
						'slug'      => $taxonomy,
						'label'     => $label,
						'singular'  => spscase_get_taxonomy_singular( $taxonomy, $label ),
						'postTypes' => array(),
						'terms'     => $terms,
					);
				}

				$taxonomy_options[ $taxonomy ]['postTypes'][] = $post_type;
			}
		}

		// Authors for the SelectControl.
		$author_options = array();
		foreach ( spscase_get_author_options() as $author_id => $author_name ) {
			$author_options[] = array(
				'value' => (string) $author_id,
				'label' => $author_name,
			);
		}

		wp_localize_script(
			$handle,
			'spscaseBlock',
			array(
				'postTypes'   => $post_type_options,
				'taxonomies'  => array_values( $taxonomy_options ),
				'authors'     => $author_options,
				'icons'       => spscase_get_available_icons(),
				'headingTags' => spscase_get_heading_tags(),
				'imageSizes'  => $image_size_options,
				'settingsUrl' => admin_url( 'themes.php?page=scheduled-posts-showcase' ),
				'i18n'        => array(
					'title'              => __( 'Scheduled Posts Showcase', 'scheduled-posts-showcase' ),
					'description'        => __( 'Display scheduled posts on your site.', 'scheduled-posts-showcase' ),
					'displayOptions'     => __( 'Display options', 'scheduled-posts-showcase' ),
					'appearance'         => __( 'Appearance', 'scheduled-posts-showcase' ),
					'additionalContent'  => __( 'Additional content', 'scheduled-posts-showcase' ),
					'count'              => __( 'Number of posts', 'scheduled-posts-showcase' ),
					'postType'           => __( 'Post type', 'scheduled-posts-showcase' ),
					'postTypes'          => __( 'Post types', 'scheduled-posts-showcase' ),
					'allPostTypes'       => __( 'All content types', 'scheduled-posts-showcase' ),
					'allPostTypesHelp'   => __( 'Including any registered later, which means a plugin you install tomorrow starts being listed on its own.', 'scheduled-posts-showcase' ),
					/* translators: %s: taxonomy name, for example Categories. */
					'anyTerm'            => __( 'Any %s', 'scheduled-posts-showcase' ),
					'anyTermHelp'        => __( 'Does not filter, terms created later included.', 'scheduled-posts-showcase' ),
					'anyAuthor'          => __( 'Any author', 'scheduled-posts-showcase' ),
					'anyAuthorHelp'      => __( 'Does not filter, users added later included.', 'scheduled-posts-showcase' ),
					'selectAll'          => __( 'Select all', 'scheduled-posts-showcase' ),
					'deselectAll'        => __( 'Deselect all', 'scheduled-posts-showcase' ),
					'contentFilters'     => __( 'Content filters', 'scheduled-posts-showcase' ),
					'contentFiltersHelp' => __( 'Nothing checked here means this block uses the filters from the global settings.', 'scheduled-posts-showcase' ),
					'taxMode'            => __( 'With the terms checked above:', 'scheduled-posts-showcase' ),
					'taxModeInclude'     => __( 'Show only the posts in those terms', 'scheduled-posts-showcase' ),
					'taxModeExclude'     => __( 'Hide the posts in those terms', 'scheduled-posts-showcase' ),
					'authors'            => __( 'Authors', 'scheduled-posts-showcase' ),
					'authorsHelp'        => __( 'Nothing checked means every author.', 'scheduled-posts-showcase' ),
					'order'              => __( 'Order', 'scheduled-posts-showcase' ),
					'orderAsc'           => __( 'Ascending (next first)', 'scheduled-posts-showcase' ),
					'orderDesc'          => __( 'Descending (furthest first)', 'scheduled-posts-showcase' ),
					'showImage'          => __( 'Show featured image', 'scheduled-posts-showcase' ),
					'imageSize'          => __( 'Image size', 'scheduled-posts-showcase' ),
					'thumbnail'          => __( 'Thumbnail', 'scheduled-posts-showcase' ),
					'medium'             => __( 'Medium', 'scheduled-posts-showcase' ),
					'showDate'           => __( 'Show date', 'scheduled-posts-showcase' ),
					'showExcerpt'        => __( 'Show excerpt', 'scheduled-posts-showcase' ),
					'showCategories'     => __( 'Show categories', 'scheduled-posts-showcase' ),
					'heading'            => __( 'Heading text', 'scheduled-posts-showcase' ),
					'headingTag'         => __( 'Heading tag', 'scheduled-posts-showcase' ),
					'listStyle'          => __( 'List style', 'scheduled-posts-showcase' ),
					'listStyleTheme'     => __( 'Theme default', 'scheduled-posts-showcase' ),
					'listStyleDashicon'  => __( 'Dashicon', 'scheduled-posts-showcase' ),
					'listStyleNone'      => __( 'None', 'scheduled-posts-showcase' ),
					'icon'               => __( 'Icon', 'scheduled-posts-showcase' ),
					'containerStyle'     => __( 'Container style', 'scheduled-posts-showcase' ),
					'containerCard'      => __( 'Card', 'scheduled-posts-showcase' ),
					'containerMinimal'   => __( 'Minimal', 'scheduled-posts-showcase' ),
					'customClass'        => __( 'Extra CSS class', 'scheduled-posts-showcase' ),
					'customClassHelp'    => __( 'Adds the class to this block container. Space-separated. The CSS itself must be written in your theme or in Customize > Additional CSS. Added on top of the global class set in Appearance > Scheduled Posts.', 'scheduled-posts-showcase' ),
					'footer'             => __( 'Footer HTML', 'scheduled-posts-showcase' ),
					'footerPlaceholder'  => __( "Add a call to action or additional text (optional).\nAllowed HTML: <a>, <strong>, <em>, <br>, <span>, <p>", 'scheduled-posts-showcase' ),
					'noPostsMessage'     => __( 'No posts message', 'scheduled-posts-showcase' ),
					'configureDefaults'  => __( 'Configure global defaults', 'scheduled-posts-showcase' ),
				),
			)
		);
	}

	/**
	 * Block render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Rendered block HTML.
	 */
	public static function render_callback( $attributes ) {
		// Check visibility.
		if ( ! spscase_user_can_view() ) {
			return '';
		}

		$settings = spscase_get_settings();

		// Post types: the multi value wins, and the single legacy attribute is
		// the fallback for blocks inserted before 1.3.0.
		$post_types = ! empty( $attributes['postTypes'] )
			? spscase_validate_post_types( $attributes['postTypes'] )
			: spscase_validate_post_types( isset( $attributes['postType'] ) ? $attributes['postType'] : $settings['post_types'] );

		// Empty content filters mean "inherit the global setting".
		$taxonomy_terms = ! empty( $attributes['taxonomyTerms'] )
			? $attributes['taxonomyTerms']
			: $settings['taxonomy_terms'];

		$taxonomy_all = ! empty( $attributes['taxonomyAll'] )
			? $attributes['taxonomyAll']
			: $settings['taxonomy_all'];

		$authors = ! empty( $attributes['authors'] )
			? $attributes['authors']
			: $settings['authors'];

		// Convert camelCase attributes to snake_case settings.
		$display_settings = array(
			'count'            => isset( $attributes['count'] ) ? absint( $attributes['count'] ) : $settings['count'],
			'post_types'       => $post_types,
			'post_types_all'   => ! empty( $attributes['postTypesAll'] ),
			'taxonomy_terms'   => spscase_sanitize_taxonomy_terms( $taxonomy_terms, $post_types ),
			'taxonomy_all'     => spscase_sanitize_taxonomy_all( $taxonomy_all, $post_types ),
			'tax_mode'         => isset( $attributes['taxMode'] ) ? spscase_sanitize_tax_mode( $attributes['taxMode'] ) : $settings['tax_mode'],
			'authors'          => spscase_sanitize_id_list( $authors ),
			// The raw flag as fallback, not the derived one: a block that carries
			// its own authors and no flag has to keep filtering by them.
			'authors_all'      => isset( $attributes['authorsAll'] )
				? ! empty( $attributes['authorsAll'] )
				: ! empty( $settings['authors_all'] ),
			'order'            => isset( $attributes['order'] ) ? strtoupper( $attributes['order'] ) : $settings['order'],
			'show_image'       => isset( $attributes['showImage'] ) ? (bool) $attributes['showImage'] : $settings['show_image'],
			'image_size'       => isset( $attributes['imageSize'] ) ? sanitize_key( $attributes['imageSize'] ) : $settings['image_size'],
			'show_date'        => isset( $attributes['showDate'] ) ? (bool) $attributes['showDate'] : $settings['show_date'],
			'show_excerpt'     => isset( $attributes['showExcerpt'] ) ? (bool) $attributes['showExcerpt'] : $settings['show_excerpt'],
			'show_categories'  => isset( $attributes['showCategories'] ) ? (bool) $attributes['showCategories'] : $settings['show_categories'],
			'heading'          => isset( $attributes['heading'] ) ? sanitize_text_field( $attributes['heading'] ) : $settings['heading'],
			'heading_tag'      => isset( $attributes['headingTag'] ) ? sanitize_key( $attributes['headingTag'] ) : $settings['heading_tag'],
			'list_style'       => isset( $attributes['listStyle'] ) ? sanitize_key( $attributes['listStyle'] ) : $settings['list_style'],
			'icon'             => isset( $attributes['icon'] ) ? sanitize_text_field( $attributes['icon'] ) : $settings['icon'],
			'container_style'  => isset( $attributes['containerStyle'] ) ? sanitize_key( $attributes['containerStyle'] ) : $settings['container_style'],
			'footer'           => isset( $attributes['footer'] ) ? wp_kses( $attributes['footer'], spscase_get_allowed_footer_html() ) : $settings['footer'],
			'no_posts_message' => isset( $attributes['noPostsMessage'] ) ? sanitize_text_field( $attributes['noPostsMessage'] ) : $settings['no_posts_message'],
			'excerpt_length'   => $settings['excerpt_length'],
			'accent_color'     => $settings['accent_color'],
			'custom_class'     => isset( $attributes['customClass'] ) ? spscase_sanitize_class_string( $attributes['customClass'] ) : '',
		);

		// Get posts.
		$posts = SPSCASE_Query::get_posts( $display_settings );

		// In editor context, show placeholder if no posts.
		if ( empty( $posts ) && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return SPSCASE_Render::admin_placeholder( $display_settings );
		}

		// On frontend, return empty if no posts.
		if ( empty( $posts ) ) {
			return '';
		}

		// Render output.
		return SPSCASE_Render::output( $posts, $display_settings );
	}
}
