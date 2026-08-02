<?php
/**
 * Query class.
 *
 * Centralized database queries for scheduled posts.
 *
 * @package Scheduled_Posts_Showcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SPSCASE_Query class.
 *
 * Handles all database queries for scheduled posts.
 */
class SPSCASE_Query {

	/**
	 * Get scheduled posts with caching.
	 *
	 * @param array $args Query arguments.
	 * @return array Array of prepared post data.
	 */
	public static function get_posts( $args = array() ) {
		$settings = spscase_get_settings();

		// Back-compat: callers passing the pre-1.3.0 single 'post_type' key
		// (third-party code, stored widget instances) keep working.
		if ( isset( $args['post_type'] ) && ! isset( $args['post_types'] ) ) {
			$args['post_types'] = $args['post_type'];
		}
		unset( $args['post_type'] );

		$defaults = array(
			'count'          => $settings['count'],
			'post_types'     => $settings['post_types'],
			'post_types_all' => ! empty( $settings['post_types_all'] ),
			'order'          => $settings['order'],
			'show_image'     => $settings['show_image'],
			'image_size'     => $settings['image_size'],
			'excerpt_length' => $settings['excerpt_length'],
			'taxonomy_terms' => $settings['taxonomy_terms'],
			'taxonomy_all'   => $settings['taxonomy_all'],
			'tax_mode'       => $settings['tax_mode'],
			'authors'        => $settings['authors'],
			'authors_all'    => spscase_is_authors_all( $settings ),
		);

		$args = wp_parse_args( $args, $defaults );

		// "All of them" wins over the explicit list, and is resolved here, at
		// query time, so post types or terms registered after the settings were
		// saved are covered too.
		if ( ! empty( $args['post_types_all'] ) ) {
			$args['post_types'] = array_keys( spscase_get_post_type_options() );
		}

		// Normalize the filter arguments so equivalent instances share the
		// same cache entry, and so no unvalidated value ever reaches WP_Query.
		$args['post_types']     = spscase_validate_post_types( $args['post_types'] );
		$args['tax_mode']       = spscase_sanitize_tax_mode( $args['tax_mode'] );
		$args['taxonomy_terms'] = spscase_sanitize_taxonomy_terms( $args['taxonomy_terms'], $args['post_types'] );
		$args['authors']        = empty( $args['authors_all'] ) ? spscase_sanitize_id_list( $args['authors'] ) : array();

		// Taxonomies set to "all terms" do not filter.
		foreach ( array_keys( $args['taxonomy_terms'] ) as $taxonomy ) {
			if ( spscase_is_taxonomy_all( $args, $taxonomy ) ) {
				unset( $args['taxonomy_terms'][ $taxonomy ] );
			}
		}

		// Flags are resolved above: keeping them in the args would only split
		// the cache into entries that produce the same list.
		unset( $args['post_types_all'], $args['taxonomy_all'], $args['authors_all'] );

		sort( $args['post_types'] );
		sort( $args['authors'] );
		ksort( $args['taxonomy_terms'] );
		foreach ( $args['taxonomy_terms'] as $taxonomy => $term_ids ) {
			sort( $term_ids );
			$args['taxonomy_terms'][ $taxonomy ] = $term_ids;
		}

		// Use cache.
		return SPSCASE_Cache::remember(
			$args,
			function () use ( $args ) {
				return self::fetch_posts( $args );
			}
		);
	}

	/**
	 * Fetch posts from database.
	 *
	 * @param array $args Query arguments.
	 * @return array Array of prepared post data.
	 */
	private static function fetch_posts( $args ) {
		$query_args = array(
			'post_type'           => $args['post_types'],
			'post_status'         => 'future',
			'posts_per_page'      => $args['count'],
			'orderby'             => 'date',
			'order'               => $args['order'],
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			// Password-protected scheduled posts are not teased: WordPress does
			// not apply its password filtering to the 'future' status.
			'has_password'        => false,
		);

		$tax_query = self::build_tax_query( $args['taxonomy_terms'], $args['tax_mode'] );
		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- User-configured taxonomy filter, the whole result set is cached.
		}

		if ( ! empty( $args['authors'] ) ) {
			$query_args['author__in'] = $args['authors'];
		}

		/**
		 * Filter WP_Query arguments.
		 *
		 * @param array $query_args WP_Query arguments.
		 */
		$query_args = apply_filters( 'spscase_query_args', $query_args );

		$query = new WP_Query( $query_args );
		$posts = array();

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$posts[] = self::prepare_post_data( get_post(), $args );
			}
			wp_reset_postdata();
		}

		return $posts;
	}

	/**
	 * Build the tax_query clauses for the taxonomy filter.
	 *
	 * Terms of the same taxonomy are OR'ed (a post matching any of them is
	 * included), different taxonomies are AND'ed, which is what WP_Query does
	 * by default and the most predictable behaviour for the editor.
	 *
	 * @param array  $taxonomy_terms Terms keyed by taxonomy slug.
	 * @param string $mode           Either 'include' or 'exclude'.
	 * @return array tax_query clauses, empty when there is nothing to filter.
	 */
	private static function build_tax_query( $taxonomy_terms, $mode ) {
		if ( empty( $taxonomy_terms ) || ! is_array( $taxonomy_terms ) ) {
			return array();
		}

		$operator = ( 'exclude' === $mode ) ? 'NOT IN' : 'IN';
		$clauses  = array();

		foreach ( $taxonomy_terms as $taxonomy => $term_ids ) {
			if ( empty( $term_ids ) || ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			$clauses[] = array(
				'taxonomy'         => $taxonomy,
				'field'            => 'term_id',
				'terms'            => $term_ids,
				'operator'         => $operator,
				'include_children' => true,
			);
		}

		if ( empty( $clauses ) ) {
			return array();
		}

		if ( count( $clauses ) > 1 ) {
			$clauses['relation'] = 'AND';
		}

		return $clauses;
	}

	/**
	 * Get the term names shown under each post.
	 *
	 * Uses the hierarchical public taxonomies of the post type (category and
	 * its custom post type equivalents) and falls back to the flat ones only
	 * when the post type has no hierarchical taxonomy at all, so a custom post
	 * type with just a flat taxonomy is not left without terms.
	 *
	 * @param WP_Post $post Post object.
	 * @return array List of term names.
	 */
	private static function get_post_terms( $post ) {
		$taxonomies   = get_object_taxonomies( $post->post_type, 'objects' );
		$hierarchical = array();
		$flat         = array();

		foreach ( $taxonomies as $taxonomy ) {
			if ( ! $taxonomy->public || 'post_format' === $taxonomy->name ) {
				continue;
			}

			if ( $taxonomy->hierarchical ) {
				$hierarchical[] = $taxonomy->name;
			} else {
				$flat[] = $taxonomy->name;
			}
		}

		$taxonomy_names = ! empty( $hierarchical ) ? $hierarchical : $flat;

		/**
		 * Filter the taxonomies whose terms are displayed under each post.
		 *
		 * @param array   $taxonomy_names Taxonomy slugs.
		 * @param WP_Post $post           Post object.
		 */
		$taxonomy_names = apply_filters( 'spscase_term_taxonomies', $taxonomy_names, $post );

		$names = array();

		foreach ( (array) $taxonomy_names as $taxonomy_name ) {
			$terms = get_the_terms( $post, $taxonomy_name );

			if ( empty( $terms ) || is_wp_error( $terms ) ) {
				continue;
			}

			foreach ( $terms as $term ) {
				$names[] = $term->name;
			}
		}

		return array_values( array_unique( $names ) );
	}

	/**
	 * Prepare post data for output.
	 *
	 * Never includes post ID or permalink.
	 *
	 * @param WP_Post $post Post object.
	 * @param array   $args Query arguments.
	 * @return array Prepared post data.
	 */
	private static function prepare_post_data( $post, $args ) {
		/**
		 * Filter date format.
		 *
		 * Accepts any PHP date format, plus the special value 'relative',
		 * which renders the distance to the publication date instead.
		 *
		 * @param string $format Date format string.
		 */
		$date_format = apply_filters( 'spscase_date_format', get_option( 'date_format' ) );

		/**
		 * Filter excerpt length.
		 *
		 * @param int $length Excerpt length in words.
		 */
		$excerpt_length = apply_filters( 'spscase_excerpt_length', $args['excerpt_length'] );

		// Get excerpt.
		$excerpt = $post->post_excerpt;
		if ( empty( $excerpt ) ) {
			$excerpt = wp_trim_words( wp_strip_all_tags( $post->post_content ), $excerpt_length, '...' );
		} else {
			$excerpt = wp_trim_words( $excerpt, $excerpt_length, '...' );
		}

		// Get terms of the post type taxonomies.
		$categories = self::get_post_terms( $post );

		// Get featured image.
		$image = null;
		if ( ! empty( $args['show_image'] ) && has_post_thumbnail( $post ) ) {
			$image_size = isset( $args['image_size'] ) ? $args['image_size'] : 'thumbnail';

			// 'full_width' is a pseudo-size: pick a real WP size for the file URL
			// and let the render layer apply the stretching CSS.
			if ( 'full_width' === $image_size ) {
				$registered = get_intermediate_image_sizes();
				$image_size = in_array( 'large', $registered, true ) ? 'large' : 'full';
			}

			$image_id   = get_post_thumbnail_id( $post );
			$image_data = wp_get_attachment_image_src( $image_id, $image_size );
			$image_alt  = get_post_meta( $image_id, '_wp_attachment_image_alt', true );

			if ( $image_data ) {
				$image = array(
					'url'    => $image_data[0],
					'width'  => $image_data[1],
					'height' => $image_data[2],
					'alt'    => $image_alt ? $image_alt : get_the_title( $post ),
				);
			}
		}

		// Dates. get_post_timestamp() returns a real UTC timestamp, so wp_date()
		// can render it in the site timezone without the offset drift of
		// date_i18n( $format, strtotime( $post->post_date ) ).
		$timestamp = get_post_timestamp( $post );
		if ( ! $timestamp ) {
			$timestamp = time();
		}

		$absolute    = wp_date( get_option( 'date_format' ), $timestamp );
		$is_relative = ( 'relative' === $date_format );

		if ( $is_relative ) {
			$formatted = sprintf(
				/* translators: %s: human readable time difference, for example "3 days". */
				__( 'in %s', 'scheduled-posts-showcase' ),
				human_time_diff( $timestamp )
			);
		} else {
			$formatted = wp_date( $date_format, $timestamp );
		}

		$post_data = array(
			'title'            => get_the_title( $post ),
			'date'             => get_the_date( 'Y-m-d H:i:s', $post ),
			'date_formatted'   => $formatted,
			'date_absolute'    => $absolute,
			'date_is_relative' => $is_relative,
			'date_iso'         => get_the_date( 'c', $post ),
			'excerpt'          => $excerpt,
			'categories'       => $categories,
			'image'            => $image,
		);

		/**
		 * Filter prepared post data.
		 *
		 * @param array   $post_data Prepared post data.
		 * @param WP_Post $post      Original post object.
		 */
		return apply_filters( 'spscase_post_data', $post_data, $post );
	}

	/**
	 * Get count of scheduled posts.
	 *
	 * @param string|array $post_type Post type, or list of post types, to count.
	 * @return int Number of scheduled posts.
	 */
	public static function get_count( $post_type = 'post' ) {
		$total = 0;

		foreach ( spscase_normalize_post_types( $post_type ) as $slug ) {
			$counts = wp_count_posts( $slug );
			$total += isset( $counts->future ) ? (int) $counts->future : 0;
		}

		return $total;
	}

	/**
	 * Check if there are any scheduled posts.
	 *
	 * @param string|array $post_type Post type, or list of post types, to check.
	 * @return bool True if scheduled posts exist.
	 */
	public static function has_scheduled_posts( $post_type = 'post' ) {
		return self::get_count( $post_type ) > 0;
	}
}
