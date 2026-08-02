<?php
/**
 * Cache class.
 *
 * Handles transient caching for scheduled posts queries.
 *
 * @package Scheduled_Posts_Showcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SPSCASE_Cache class.
 *
 * Manages transient-based caching with automatic invalidation.
 *
 * Invalidation works by versioning the cache key instead of deleting the
 * stored entries: bumping the version makes every previous key unreachable
 * at once, which is the only approach that works on sites with a persistent
 * object cache (Redis, Memcached), where transients never touch wp_options
 * and a DELETE query would leave stale data in memory.
 */
class SPSCASE_Cache {

	/**
	 * Cache prefix for transients.
	 *
	 * @var string
	 */
	const PREFIX = 'spscase_posts_';

	/**
	 * Option holding the current cache version.
	 *
	 * @var string
	 */
	const VERSION_OPTION = 'spscase_cache_version';

	/**
	 * Default cache expiration in seconds (1 hour).
	 *
	 * @var int
	 */
	const DEFAULT_EXPIRATION = 3600;

	/**
	 * Initialize cache hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Invalidate cache when post status changes. wp_insert_post() fires this
		// on every update, so plain edits of a scheduled post are covered too.
		add_action( 'transition_post_status', array( __CLASS__, 'maybe_flush_cache' ), 10, 3 );

		// Terms changed outside a post save (bulk edit, WP-CLI, REST).
		add_action( 'set_object_terms', array( __CLASS__, 'maybe_flush_cache_on_terms' ), 10, 6 );

		// Permanently deleted posts never go through a status transition.
		add_action( 'deleted_post', array( __CLASS__, 'maybe_flush_cache_on_delete' ), 10, 2 );
	}

	/**
	 * Get the current cache version.
	 *
	 * @return int Cache version, always 1 or higher.
	 */
	public static function get_version() {
		$version = (int) get_option( self::VERSION_OPTION, 1 );

		return $version > 0 ? $version : 1;
	}

	/**
	 * Generate cache key from query arguments.
	 *
	 * @param array $args Query arguments.
	 * @return string Cache key.
	 */
	public static function get_key( $args ) {
		$hash = md5( wp_json_encode( $args ) );

		return self::PREFIX . self::get_version() . '_' . $hash;
	}

	/**
	 * Get cached value.
	 *
	 * @param string $key Cache key.
	 * @return mixed|false Cached value or false if not found.
	 */
	public static function get( $key ) {
		return get_transient( $key );
	}

	/**
	 * Set cached value.
	 *
	 * @param string $key   Cache key.
	 * @param mixed  $value Value to cache.
	 * @return bool True on success, false on failure.
	 */
	public static function set( $key, $value ) {
		/**
		 * Filter cache expiration time in seconds.
		 *
		 * @param int $expiration Expiration time in seconds.
		 */
		$expiration = apply_filters( 'spscase_cache_expiration', self::DEFAULT_EXPIRATION );

		return set_transient( $key, $value, $expiration );
	}

	/**
	 * Delete cached value.
	 *
	 * @param string $key Cache key.
	 * @return bool True on success, false on failure.
	 */
	public static function delete( $key ) {
		return delete_transient( $key );
	}

	/**
	 * Get or set cached value using callback.
	 *
	 * @param array    $args     Query arguments for cache key.
	 * @param callable $callback Callback to generate value if not cached.
	 * @return mixed Cached or generated value.
	 */
	public static function remember( $args, $callback ) {
		$key   = self::get_key( $args );
		$value = self::get( $key );

		if ( false === $value ) {
			$value = call_user_func( $callback );
			self::set( $key, $value );
		}

		return $value;
	}

	/**
	 * Flush all plugin caches.
	 *
	 * Bumps the cache version, which invalidates every existing entry
	 * regardless of the backend in use. Stored transients are then deleted
	 * only when there is no external object cache, since in that case they
	 * would sit in wp_options until they expire.
	 *
	 * @return void
	 */
	public static function flush_all() {
		update_option( self::VERSION_OPTION, self::get_version() + 1, true );

		if ( ! wp_using_ext_object_cache() ) {
			self::delete_stored_transients();
		}
	}

	/**
	 * Delete the plugin transients stored in the options table.
	 *
	 * Only runs when transients live in wp_options. With a persistent object
	 * cache there is nothing to clean up here: the orphaned entries are
	 * already unreachable and expire on their own.
	 *
	 * @return void
	 */
	private static function delete_stored_transients() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk transient cleanup, no API available.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . self::PREFIX ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . self::PREFIX ) . '%'
			)
		);
	}

	/**
	 * Maybe flush cache when post status changes.
	 *
	 * Only flushes when 'future' status is involved.
	 *
	 * @param string  $new_status New post status.
	 * @param string  $old_status Old post status.
	 * @param WP_Post $post       Post object.
	 * @return void
	 */
	public static function maybe_flush_cache( $new_status, $old_status, $post ) {
		unset( $post );

		// Only flush if future status is involved.
		if ( 'future' === $new_status || 'future' === $old_status ) {
			self::flush_all();
		}
	}

	/**
	 * Maybe flush cache when the terms of a scheduled post change.
	 *
	 * Covers term changes that do not go through a post save, such as bulk
	 * edits, WP-CLI or REST term assignments.
	 *
	 * @param int    $object_id  Object ID.
	 * @param array  $terms      Term slugs or IDs.
	 * @param array  $tt_ids     Term taxonomy IDs.
	 * @param string $taxonomy   Taxonomy slug.
	 * @param bool   $append     Whether terms were appended.
	 * @param array  $old_tt_ids Old term taxonomy IDs.
	 * @return void
	 */
	public static function maybe_flush_cache_on_terms( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
		unset( $terms, $append );

		// Nothing changed, nothing to invalidate.
		if ( $tt_ids === $old_tt_ids ) {
			return;
		}

		if ( ! is_taxonomy_viewable( $taxonomy ) ) {
			return;
		}

		if ( 'future' === get_post_status( $object_id ) ) {
			self::flush_all();
		}
	}

	/**
	 * Maybe flush cache when a scheduled post is permanently deleted.
	 *
	 * @param int          $post_id Deleted post ID.
	 * @param WP_Post|null $post    Deleted post object.
	 * @return void
	 */
	public static function maybe_flush_cache_on_delete( $post_id, $post = null ) {
		unset( $post_id );

		if ( $post instanceof WP_Post && 'future' === $post->post_status ) {
			self::flush_all();
		}
	}
}
