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
	 * The second argument merges into block.json: render_callback is added
	 * server-side, and attribute defaults are overridden at runtime so the
	 * editor inspector reflects the user's global settings instead of the
	 * static placeholders declared in block.json.
	 *
	 * @return void
	 */
	public static function register_block() {
		register_block_type(
			SPSCASE_PLUGIN_DIR . 'includes/block/',
			array(
				'render_callback' => array( __CLASS__, 'render_callback' ),
				'attributes'      => self::get_dynamic_attribute_defaults(),
			)
		);
	}

	/**
	 * Build attribute overrides with defaults from global settings.
	 *
	 * Only the default value is provided per attribute; types live in
	 * block.json and remain authoritative. WordPress merges these on top
	 * of the metadata defaults at registration time.
	 *
	 * @return array Attribute overrides keyed by attribute name.
	 */
	private static function get_dynamic_attribute_defaults() {
		$settings = spscase_get_settings();

		return array(
			'count'          => array( 'default' => (int) $settings['count'] ),
			'postType'       => array( 'default' => (string) $settings['post_type'] ),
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

		wp_localize_script(
			$handle,
			'spscaseBlock',
			array(
				'postTypes'   => $post_type_options,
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
					'customClassHelp'    => __( 'Adds the class to this block container. Space-separated. The CSS itself must be written in your theme or in Customize > Additional CSS. Added on top of the global class set in Appearance > Future Posts.', 'scheduled-posts-showcase' ),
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

		// Convert camelCase attributes to snake_case settings.
		$display_settings = array(
			'count'            => isset( $attributes['count'] ) ? absint( $attributes['count'] ) : $settings['count'],
			'post_type'        => isset( $attributes['postType'] ) ? sanitize_key( $attributes['postType'] ) : $settings['post_type'],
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
