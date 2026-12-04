<?php
/**
 * Render class.
 *
 * Centralized HTML rendering for all output methods.
 *
 * @package Scheduled_Posts_Showcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SPSCASE_Render class.
 *
 * Generates HTML output for scheduled posts.
 */
class SPSCASE_Render {

	/**
	 * Render scheduled posts output.
	 *
	 * @param array $posts    Array of prepared post data.
	 * @param array $settings Display settings.
	 * @return string HTML output.
	 */
	public static function output( $posts, $settings ) {
		// Enqueue frontend styles.
		wp_enqueue_style( 'spscase-frontend' );

		$defaults = spscase_get_default_settings();
		$settings = wp_parse_args( $settings, $defaults );

		/**
		 * Fires before the scheduled posts list renders.
		 *
		 * @param array $posts    Array of post data.
		 * @param array $settings Display settings.
		 */
		do_action( 'spscase_before_output', $posts, $settings );

		// Build output.
		$html = self::build_output( $posts, $settings );

		/**
		 * Fires after the scheduled posts list renders.
		 *
		 * @param array $posts    Array of post data.
		 * @param array $settings Display settings.
		 */
		do_action( 'spscase_after_output', $posts, $settings );

		/**
		 * Filter complete rendered HTML output.
		 *
		 * @param string $html     Complete HTML output.
		 * @param array  $posts    Array of post data.
		 * @param array  $settings Display settings.
		 */
		return apply_filters( 'spscase_output_html', $html, $posts, $settings );
	}

	/**
	 * Build the HTML output.
	 *
	 * @param array $posts    Array of prepared post data.
	 * @param array $settings Display settings.
	 * @return string HTML output.
	 */
	private static function build_output( $posts, $settings ) {
		$container_class = self::build_container_class( $settings );

		$accent_color = ! empty( $settings['accent_color'] ) ? $settings['accent_color'] : '#0073aa';

		ob_start();
		?>
		<div class="<?php echo esc_attr( $container_class ); ?>" style="--sps-accent-color: <?php echo esc_attr( $accent_color ); ?>;">
			<?php
			// Heading.
			if ( ! empty( $settings['heading'] ) ) {
				$allowed_tags = array_keys( spscase_get_heading_tags() );
				$tag          = in_array( $settings['heading_tag'], $allowed_tags, true )
					? $settings['heading_tag']
					: 'h3';
				printf(
					'<%1$s class="sps-scheduled-heading">%2$s</%1$s>',
					esc_attr( $tag ),
					esc_html( $settings['heading'] )
				);
			}

			// Posts list or empty message.
			if ( empty( $posts ) ) {
				self::render_empty_message( $settings );
			} else {
				self::render_posts_list( $posts, $settings );
			}

			// Footer.
			if ( ! empty( $settings['footer'] ) ) {
				echo '<div class="sps-scheduled-footer">';
				echo wp_kses( $settings['footer'], spscase_get_allowed_footer_html() );
				echo '</div>';
			}
			?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render the posts list.
	 *
	 * @param array $posts    Array of prepared post data.
	 * @param array $settings Display settings.
	 * @return void
	 */
	private static function render_posts_list( $posts, $settings ) {
		$list_class = 'sps-scheduled-list';
		$list_class .= ' sps-list-' . esc_attr( $settings['list_style'] );
		?>
		<ul class="<?php echo esc_attr( $list_class ); ?>">
			<?php
			foreach ( $posts as $post_data ) {
				// Already escaped in render_post_item(). The kses pass is for whatever
				// the spscase_post_html filter may have injected, and it has to stay
				// the outermost call: see spscase_inert_shortcodes().
				echo wp_kses_post( self::render_post_item( $post_data, $settings ) );
			}
			?>
		</ul>
		<?php
	}

	/**
	 * Render a single post item.
	 *
	 * @param array $post_data Post data.
	 * @param array $settings  Display settings.
	 * @return string HTML for the post item.
	 */
	private static function render_post_item( $post_data, $settings ) {
		ob_start();
		?>
		<li class="sps-scheduled-item">
			<?php
			// Featured image.
			if ( ! empty( $settings['show_image'] ) && ! empty( $post_data['image'] ) ) {
				$image       = $post_data['image'];
				$thumb_class = 'sps-scheduled-thumbnail';
				if ( ! empty( $settings['image_size'] ) && 'full_width' === $settings['image_size'] ) {
					$thumb_class .= ' sps-scheduled-thumbnail--full-width';
				}
				?>
				<div class="<?php echo esc_attr( $thumb_class ); ?>">
					<img
						src="<?php echo esc_url( $image['url'] ); ?>"
						alt="<?php echo esc_attr( spscase_inert_shortcodes( $image['alt'] ) ); ?>"
						width="<?php echo esc_attr( $image['width'] ); ?>"
						height="<?php echo esc_attr( $image['height'] ); ?>"
						loading="lazy"
						decoding="async"
					>
				</div>
				<?php
			}

			// Dashicon bullet.
			if ( 'dashicon' === $settings['list_style'] && ! empty( $settings['icon'] ) ) {
				printf(
					'<span class="sps-scheduled-icon dashicons %s" aria-hidden="true"></span>',
					esc_attr( $settings['icon'] )
				);
			}


			// Title.
			?>
			<span class="sps-scheduled-title"><?php echo esc_html( spscase_inert_shortcodes( $post_data['title'] ) ); ?></span>
			<?php

			// Date. When the format is relative ("in 3 days"), the absolute date
			// goes in the title attribute so it is still one hover away.
			if ( ! empty( $settings['show_date'] ) ) {
				if ( ! empty( $post_data['date_is_relative'] ) && ! empty( $post_data['date_absolute'] ) ) {
					printf(
						'<time class="sps-scheduled-date" datetime="%1$s" title="%2$s">%3$s</time>',
						esc_attr( $post_data['date_iso'] ),
						esc_attr( $post_data['date_absolute'] ),
						esc_html( $post_data['date_formatted'] )
					);
				} else {
					printf(
						'<time class="sps-scheduled-date" datetime="%1$s">%2$s</time>',
						esc_attr( $post_data['date_iso'] ),
						esc_html( $post_data['date_formatted'] )
					);
				}
			}

			// Excerpt.
			if ( ! empty( $settings['show_excerpt'] ) && ! empty( $post_data['excerpt'] ) ) {
				printf(
					'<p class="sps-scheduled-excerpt">%s</p>',
					esc_html( spscase_inert_shortcodes( $post_data['excerpt'] ) )
				);
			}

			// Categories.
			if ( ! empty( $settings['show_categories'] ) && ! empty( $post_data['categories'] ) ) {
				printf(
					'<span class="sps-scheduled-categories">%s</span>',
					esc_html( spscase_inert_shortcodes( implode( ', ', $post_data['categories'] ) ) )
				);
			}
			?>
		</li>
		<?php
		$html = ob_get_clean();

		/**
		 * Filter HTML for a single post item.
		 *
		 * @param string $html      Post item HTML.
		 * @param array  $post_data Post data.
		 */
		return apply_filters( 'spscase_post_html', $html, $post_data );
	}

	/**
	 * Render empty message.
	 *
	 * @param array $settings Display settings.
	 * @return void
	 */
	private static function render_empty_message( $settings ) {
		$message = ! empty( $settings['no_posts_message'] )
			? $settings['no_posts_message']
			: __( 'No scheduled posts at this time.', 'scheduled-posts-showcase' );
		?>
		<p class="sps-no-scheduled"><?php echo esc_html( $message ); ?></p>
		<?php
	}

	/**
	 * Build the main container class string.
	 *
	 * Combines the base classes (sps-scheduled-posts + style modifier) with
	 * the global custom_class (from plugin settings, applied everywhere) and
	 * the per-instance custom_class (passed in by the caller). Both class
	 * strings are sanitized again here as defense in depth.
	 *
	 * @param array  $settings    Display settings for the current instance.
	 * @param string $extra_class Optional extra class appended to the base.
	 * @return string Space-separated, ready-to-escape class string.
	 */
	private static function build_container_class( $settings, $extra_class = '' ) {
		$classes = array( 'sps-scheduled-posts' );

		if ( '' !== $extra_class ) {
			$classes[] = $extra_class;
		}

		if ( ! empty( $settings['container_style'] ) ) {
			$classes[] = 'sps-style-' . sanitize_html_class( $settings['container_style'] );
		}

		$global_settings = spscase_get_settings();
		$global_class    = spscase_sanitize_class_string( $global_settings['custom_class'] );
		if ( '' !== $global_class ) {
			$classes[] = $global_class;
		}

		$instance_class = isset( $settings['custom_class'] )
			? spscase_sanitize_class_string( $settings['custom_class'] )
			: '';
		if ( '' !== $instance_class ) {
			$classes[] = $instance_class;
		}

		return implode( ' ', $classes );
	}

	/**
	 * Render admin placeholder for Customizer/editor.
	 *
	 * @param array $settings Display settings.
	 * @return string HTML output.
	 */
	public static function admin_placeholder( $settings ) {
		$defaults = spscase_get_default_settings();
		$settings = wp_parse_args( $settings, $defaults );

		$container_class = self::build_container_class( $settings, 'sps-admin-placeholder' );

		ob_start();
		?>
		<div class="<?php echo esc_attr( $container_class ); ?>">
			<?php
			if ( ! empty( $settings['heading'] ) ) {
				$allowed_tags = array_keys( spscase_get_heading_tags() );
				$tag          = in_array( $settings['heading_tag'], $allowed_tags, true )
					? $settings['heading_tag']
					: 'h3';
				printf(
					'<%1$s class="sps-scheduled-heading">%2$s</%1$s>',
					esc_attr( $tag ),
					esc_html( $settings['heading'] )
				);
			}
			?>
			<p class="sps-no-scheduled">
				<?php esc_html_e( 'No scheduled posts. This widget will be hidden on the frontend.', 'scheduled-posts-showcase' ); ?>
			</p>
		</div>
		<?php
		return ob_get_clean();
	}
}
