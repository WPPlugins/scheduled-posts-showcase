<?php
/**
 * Shortcode class.
 *
 * Registers and handles the [scheduled-posts-showcase] shortcode.
 *
 * @package Scheduled_Posts_Showcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SPSCASE_Shortcode class.
 *
 * Handles shortcode registration and output.
 */
class SPSCASE_Shortcode {

	/**
	 * Initialize shortcode.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'scheduled-posts-showcase', array( __CLASS__, 'render' ) );
	}

	/**
	 * Render shortcode output.
	 *
	 * Every attribute defaults to the global setting, so a bare
	 * [scheduled-posts-showcase] honours what is configured in
	 * Appearance > Scheduled Posts, like the widget and the block do.
	 *
	 * @param array  $atts    Shortcode attributes.
	 * @param string $content Shortcode content (unused).
	 * @return string Shortcode output.
	 */
	public static function render( $atts, $content = null ) {
		// Check visibility.
		if ( ! spscase_user_can_view() ) {
			return '';
		}

		// Raw attributes, needed for the dynamic tax_<taxonomy> keys that
		// shortcode_atts() would drop.
		$raw_atts = is_array( $atts ) ? $atts : array();
		$defaults = spscase_get_settings();

		// Parse attributes.
		$atts = shortcode_atts(
			array(
				'count'            => $defaults['count'],
				'post_type'        => implode( ',', $defaults['post_types'] ),
				'order'            => $defaults['order'],
				'show_image'       => $defaults['show_image'] ? '1' : '0',
				'image_size'       => $defaults['image_size'],
				'show_date'        => $defaults['show_date'] ? '1' : '0',
				'show_excerpt'     => $defaults['show_excerpt'] ? '1' : '0',
				'show_categories'  => $defaults['show_categories'] ? '1' : '0',
				'heading'          => $defaults['heading'],
				'heading_tag'      => $defaults['heading_tag'],
				'list_style'       => $defaults['list_style'],
				'icon'             => $defaults['icon'],
				'container_style'  => $defaults['container_style'],
				'footer'           => $defaults['footer'],
				'no_posts_message' => $defaults['no_posts_message'],
				// Content filters. Empty by default: the global setting applies
				// unless the shortcode says otherwise.
				'authors'          => '',
				'tax_mode'         => $defaults['tax_mode'],
				// Empty by default: added on top of the global custom_class at render time.
				'custom_class'     => '',
			),
			$atts,
			'scheduled-posts-showcase'
		);

		// post_type="all" lists every public post type, including the ones
		// registered later. Without the attribute, the global setting rules.
		$post_types_all = isset( $raw_atts['post_type'] )
			? ( 'all' === strtolower( trim( (string) $atts['post_type'] ) ) )
			: ! empty( $defaults['post_types_all'] );

		$post_types = $post_types_all
			? spscase_validate_post_types( array_keys( spscase_get_post_type_options() ) )
			: spscase_validate_post_types( $atts['post_type'] );

		// Taxonomy filter from categories="", tags="" and tax_<taxonomy>="".
		// Each of them also accepts "all", meaning that taxonomy does not filter.
		$taxonomy       = spscase_parse_taxonomy_atts( $raw_atts, $post_types );
		$taxonomy_terms = $taxonomy['terms'];
		$taxonomy_all   = $taxonomy['all'];

		if ( empty( $taxonomy_terms ) && empty( $taxonomy_all ) ) {
			$taxonomy_terms = $defaults['taxonomy_terms'];
			$taxonomy_all   = $defaults['taxonomy_all'];
		}

		// authors="all" lists every author, users created later included.
		$authors_all = 'all' === strtolower( trim( (string) $atts['authors'] ) );

		if ( $authors_all ) {
			$authors = array();
		} elseif ( '' !== $atts['authors'] ) {
			$authors = spscase_resolve_authors( $atts['authors'] );
		} else {
			$authors     = $defaults['authors'];
			$authors_all = spscase_is_authors_all( $defaults );
		}

		// Convert string booleans.
		$settings = array(
			'count'            => absint( $atts['count'] ),
			'post_types'       => $post_types,
			'order'            => strtoupper( $atts['order'] ) === 'DESC' ? 'DESC' : 'ASC',
			'show_image'       => self::parse_bool( $atts['show_image'] ),
			'image_size'       => sanitize_key( $atts['image_size'] ),
			'show_date'        => self::parse_bool( $atts['show_date'] ),
			'show_excerpt'     => self::parse_bool( $atts['show_excerpt'] ),
			'show_categories'  => self::parse_bool( $atts['show_categories'] ),
			'heading'          => sanitize_text_field( $atts['heading'] ),
			'heading_tag'      => sanitize_key( $atts['heading_tag'] ),
			'list_style'       => sanitize_key( $atts['list_style'] ),
			'icon'             => sanitize_text_field( $atts['icon'] ),
			'container_style'  => sanitize_key( $atts['container_style'] ),
			'footer'           => wp_kses( $atts['footer'], spscase_get_allowed_footer_html() ),
			'no_posts_message' => sanitize_text_field( $atts['no_posts_message'] ),
			'post_types_all'   => $post_types_all,
			'taxonomy_terms'   => spscase_sanitize_taxonomy_terms( $taxonomy_terms, $post_types ),
			'taxonomy_all'     => spscase_sanitize_taxonomy_all( $taxonomy_all, $post_types ),
			'tax_mode'         => spscase_sanitize_tax_mode( $atts['tax_mode'] ),
			'authors'          => spscase_sanitize_id_list( $authors ),
			'authors_all'      => $authors_all,
			'excerpt_length'   => $defaults['excerpt_length'],
			'accent_color'     => $defaults['accent_color'],
			'custom_class'     => spscase_sanitize_class_string( $atts['custom_class'] ),
		);

		// Get posts.
		$posts = SPSCASE_Query::get_posts( $settings );

		// Return empty if no posts (no wrapper).
		if ( empty( $posts ) ) {
			return '';
		}

		// Render output.
		return SPSCASE_Render::output( $posts, $settings );
	}

	/**
	 * Parse boolean value from string.
	 *
	 * @param mixed $value Value to parse.
	 * @return bool Parsed boolean.
	 */
	private static function parse_bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_string( $value ) ) {
			$value = strtolower( trim( $value ) );
			return in_array( $value, array( '1', 'true', 'yes', 'on' ), true );
		}

		return (bool) $value;
	}
}
