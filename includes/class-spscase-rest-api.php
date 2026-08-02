<?php
/**
 * REST API class.
 *
 * Registers and handles the REST API endpoint.
 *
 * @package Scheduled_Posts_Showcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SPSCASE_Rest_API class.
 *
 * Manages the REST API endpoint for scheduled posts.
 */
class SPSCASE_Rest_API {

	/**
	 * API namespace.
	 *
	 * @var string
	 */
	const NAMESPACE = 'scheduled-posts-showcase/v1';

	/**
	 * Initialize REST API.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/scheduled-posts',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_posts' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
				'args'                => array(
					'per_page'  => array(
						'description'       => __( 'Number of posts to return.', 'scheduled-posts-showcase' ),
						'type'              => 'integer',
						'default'           => 5,
						'minimum'           => 1,
						'maximum'           => 20,
						'sanitize_callback' => 'absint',
					),
					'fields'    => array(
						'description'       => __( 'Comma-separated list of fields to return.', 'scheduled-posts-showcase' ),
						'type'              => 'string',
						'default'           => 'title,date,excerpt,categories,image',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'post_type' => array(
						'description'       => __( 'Post type, comma-separated list of post types, or "all". Defaults to the plugin settings.', 'scheduled-posts-showcase' ),
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => array( __CLASS__, 'validate_post_type' ),
					),
					'categories' => array(
						'description'       => __( 'Comma-separated list of category IDs or slugs, or "all" to not filter by category.', 'scheduled-posts-showcase' ),
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'tags'      => array(
						'description'       => __( 'Comma-separated list of tag IDs or slugs, or "all" to not filter by tag.', 'scheduled-posts-showcase' ),
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'taxonomy'  => array(
						'description'       => __( 'Taxonomy slug for the terms parameter.', 'scheduled-posts-showcase' ),
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_key',
						'validate_callback' => array( __CLASS__, 'validate_taxonomy' ),
					),
					'terms'     => array(
						'description'       => __( 'Comma-separated list of term IDs or slugs of the given taxonomy.', 'scheduled-posts-showcase' ),
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'tax_mode'  => array(
						'description'       => __( 'Whether the selected terms are included or excluded.', 'scheduled-posts-showcase' ),
						'type'              => 'string',
						'default'           => 'include',
						'enum'              => array( 'include', 'exclude' ),
						'sanitize_callback' => 'spscase_sanitize_tax_mode',
					),
					'authors'   => array(
						'description'       => __( 'Comma-separated list of author IDs or nicenames, or "all" to not filter by author.', 'scheduled-posts-showcase' ),
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'order'     => array(
						'description'       => __( 'Order of results (ASC or DESC).', 'scheduled-posts-showcase' ),
						'type'              => 'string',
						'default'           => 'ASC',
						'enum'              => array( 'ASC', 'DESC' ),
						'sanitize_callback' => function ( $value ) {
							return strtoupper( $value ) === 'DESC' ? 'DESC' : 'ASC';
						},
					),
				),
			)
		);
	}

	/**
	 * Check permission for API access.
	 *
	 * @return bool|WP_Error True if permitted, WP_Error otherwise.
	 */
	public static function check_permission() {
		$settings   = spscase_get_settings();
		$visibility = $settings['visibility'];

		switch ( $visibility ) {
			case 'logged_in':
				if ( ! is_user_logged_in() ) {
					return new WP_Error(
						'rest_forbidden',
						__( 'You must be logged in to access scheduled posts.', 'scheduled-posts-showcase' ),
						array( 'status' => 403 )
					);
				}
				break;

			case 'edit_posts':
				if ( ! current_user_can( 'edit_posts' ) ) {
					return new WP_Error(
						'rest_forbidden',
						__( 'You do not have permission to access scheduled posts.', 'scheduled-posts-showcase' ),
						array( 'status' => 403 )
					);
				}
				break;

			case 'public':
			default:
				// Public access allowed.
				break;
		}

		return true;
	}

	/**
	 * Validate post type parameter.
	 *
	 * Accepts a single slug, a comma-separated list or "all". An empty value
	 * is valid and means "use the plugin settings".
	 *
	 * @param string $value Post type value.
	 * @return bool True if valid.
	 */
	public static function validate_post_type( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value || 'all' === strtolower( $value ) ) {
			return true;
		}

		foreach ( explode( ',', $value ) as $slug ) {
			$post_type = get_post_type_object( sanitize_key( trim( $slug ) ) );

			if ( ! $post_type || ! $post_type->public || 'attachment' === $post_type->name ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Validate taxonomy parameter.
	 *
	 * An empty value is valid and means "no taxonomy filter".
	 *
	 * @param string $value Taxonomy slug.
	 * @return bool True if valid.
	 */
	public static function validate_taxonomy( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return true;
		}

		$taxonomy = get_taxonomy( $value );

		return $taxonomy && $taxonomy->public && 'post_format' !== $taxonomy->name;
	}

	/**
	 * Build the taxonomy filter from the request parameters.
	 *
	 * Categories and tags have their own shortcuts; any other taxonomy goes
	 * through the taxonomy + terms pair. Values can be term IDs or slugs, or
	 * the literal "all" for a taxonomy that does not filter.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return array {
	 *     @type array $terms Taxonomy => list of term IDs.
	 *     @type array $all   Taxonomies that do not filter.
	 * }
	 */
	private static function parse_taxonomy_params( $request ) {
		$filter = array(
			'terms' => array(),
			'all'   => array(),
		);

		$pairs = array(
			'category' => trim( (string) $request->get_param( 'categories' ) ),
			'post_tag' => trim( (string) $request->get_param( 'tags' ) ),
		);

		$taxonomy = trim( (string) $request->get_param( 'taxonomy' ) );
		$terms    = trim( (string) $request->get_param( 'terms' ) );
		if ( '' !== $taxonomy && '' !== $terms ) {
			$pairs[ $taxonomy ] = $terms;
		}

		foreach ( $pairs as $slug => $value ) {
			if ( '' === $value ) {
				continue;
			}

			// "all" means that taxonomy does not filter.
			if ( 'all' === strtolower( $value ) ) {
				$filter['all'][] = $slug;
				continue;
			}

			$term_ids = spscase_resolve_terms( $value, $slug );
			if ( ! empty( $term_ids ) ) {
				$filter['terms'][ $slug ] = $term_ids;
			}
		}

		return $filter;
	}

	/**
	 * Get scheduled posts.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public static function get_posts( $request ) {
		$per_page  = $request->get_param( 'per_page' );
		$fields    = $request->get_param( 'fields' );
		$post_type = $request->get_param( 'post_type' );
		$order     = $request->get_param( 'order' );

		// Parse requested fields.
		$requested_fields = array_map( 'trim', explode( ',', $fields ) );
		$valid_fields     = array( 'title', 'date', 'excerpt', 'categories', 'image' );
		$requested_fields = array_intersect( $requested_fields, $valid_fields );

		if ( empty( $requested_fields ) ) {
			$requested_fields = $valid_fields;
		}

		$settings = spscase_get_settings();

		// Post types: the parameter wins, the settings are the fallback.
		// post_type=all covers every public type, later ones included.
		$post_type      = trim( (string) $post_type );
		$post_types_all = ( 'all' === strtolower( $post_type ) );
		$post_types     = ( '' !== $post_type && ! $post_types_all )
			? spscase_validate_post_types( $post_type )
			: $settings['post_types'];

		// Content filters. An empty request means "use the plugin settings".
		$taxonomy       = self::parse_taxonomy_params( $request );
		$taxonomy_terms = $taxonomy['terms'];
		$taxonomy_all   = $taxonomy['all'];

		if ( empty( $taxonomy_terms ) && empty( $taxonomy_all ) ) {
			$taxonomy_terms = $settings['taxonomy_terms'];
			$taxonomy_all   = $settings['taxonomy_all'];
		}

		$authors     = trim( (string) $request->get_param( 'authors' ) );
		$authors_all = ( 'all' === strtolower( $authors ) );

		if ( $authors_all ) {
			$authors = array();
		} elseif ( '' !== $authors ) {
			$authors = spscase_resolve_authors( $authors );
		} else {
			$authors     = $settings['authors'];
			$authors_all = spscase_is_authors_all( $settings );
		}

		// Get posts.
		$posts = SPSCASE_Query::get_posts(
			array(
				'count'          => $per_page,
				'post_types'     => $post_types,
				'post_types_all' => $post_types_all,
				'order'          => $order,
				'show_image'     => in_array( 'image', $requested_fields, true ),
				'image_size'     => $settings['image_size'],
				'excerpt_length' => $settings['excerpt_length'],
				'taxonomy_terms' => spscase_sanitize_taxonomy_terms( $taxonomy_terms, $post_types ),
				'taxonomy_all'   => spscase_sanitize_taxonomy_all( $taxonomy_all, $post_types ),
				'tax_mode'       => spscase_sanitize_tax_mode( $request->get_param( 'tax_mode' ) ),
				'authors'        => spscase_sanitize_id_list( $authors ),
				'authors_all'    => $authors_all,
			)
		);

		// Filter and format response.
		$response_posts = array();

		foreach ( $posts as $post_data ) {
			$item = array();

			if ( in_array( 'title', $requested_fields, true ) ) {
				$item['title'] = $post_data['title'];
			}

			if ( in_array( 'date', $requested_fields, true ) ) {
				$item['date']           = $post_data['date'];
				$item['date_formatted'] = $post_data['date_formatted'];
			}

			if ( in_array( 'excerpt', $requested_fields, true ) ) {
				$item['excerpt'] = $post_data['excerpt'];
			}

			if ( in_array( 'categories', $requested_fields, true ) ) {
				$item['categories'] = $post_data['categories'];
			}

			if ( in_array( 'image', $requested_fields, true ) && ! empty( $post_data['image'] ) ) {
				$item['image'] = $post_data['image'];
			}

			/**
			 * Filter REST API post data.
			 *
			 * @param array $item      Filtered post data.
			 * @param array $post_data Full post data.
			 */
			$response_posts[] = apply_filters( 'spscase_rest_post_data', $item, $post_data );
		}

		return rest_ensure_response(
			array(
				'found' => count( $response_posts ),
				'posts' => $response_posts,
			)
		);
	}
}
