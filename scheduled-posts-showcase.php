<?php
/**
 * Plugin Name:       Scheduled Posts Showcase
 * Plugin URI:        https://servicios.ayudawp.com
 * Description:       Display your scheduled posts on the frontend without generating 404 links. Show visitors what's coming next with a beautiful, customizable widget, block, or shortcode.
 * Version:           1.3.3
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Fernando Tellado
 * Author URI:        https://ayudawp.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       scheduled-posts-showcase
 *
 * @package Scheduled_Posts_Showcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin constants.
 */
define( 'SPSCASE_VERSION', '1.3.3' );
define( 'SPSCASE_PLUGIN_FILE', __FILE__ );
define( 'SPSCASE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPSCASE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SPSCASE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * The settings whose default is a translatable string.
 *
 * Both are printed to the visitor, so their default has to stay a regular
 * translatable string and be resolved on every request, in the language of
 * whoever is reading. They are only stored when the site writes its own
 * wording, which is what SPSCASE_Settings::sanitize_settings(),
 * SPSCASE_Widget::update() and spscase_maybe_upgrade() take care of.
 *
 * @return array Setting key => bundled default text.
 */
function spscase_get_translatable_defaults() {
	return array(
		'heading'          => __( 'Upcoming posts', 'scheduled-posts-showcase' ),
		'no_posts_message' => __( 'No scheduled posts at this time.', 'scheduled-posts-showcase' ),
	);
}

/**
 * Get default plugin settings.
 *
 * The heading and the empty-state message come from
 * spscase_get_translatable_defaults() and are resolved here, at read time,
 * which is what keeps them following the language of each visitor.
 *
 * @return array Default settings array.
 */
function spscase_get_default_settings() {
	return array_merge( spscase_get_translatable_defaults(), array(
		// Display options.
		'count'           => 5,
		// Kept for backwards compatibility: it mirrors the first entry of post_types.
		'post_type'       => 'post',
		'post_types'      => array( 'post' ),
		'order'           => 'ASC',
		'show_image'      => true,
		'image_size'      => 'thumbnail',
		'show_date'       => true,
		'show_excerpt'    => false,
		'excerpt_length'  => 25,
		'show_categories' => false,
		// Post type picker: "all of them" covers the ones registered later, so
		// it is off by default and the explicit list rules.
		'post_types_all'  => false,
		// Content filters.
		'taxonomy_terms'  => array(),
		// Taxonomies whose "all terms" box is ticked, meaning they do not filter.
		'taxonomy_all'    => array(),
		'tax_mode'        => 'include',
		'authors'         => array(),
		// No authors picked already means "any author", so this only has to be
		// on when the box is ticked with a selection kept underneath.
		'authors_all'     => false,
		// Appearance. The heading text itself lives in the translatable map.
		'heading_tag'     => 'h3',
		'list_style'      => 'theme',
		'icon'            => 'dashicons-calendar-alt',
		'container_style' => 'card',
		'accent_color'    => '#0073aa',
		// Visibility.
		'visibility'      => 'public',
		// Footer content.
		'footer'          => '',
		// The empty-state message lives in the translatable map.
		// Custom CSS classes (space-separated) applied to the main container.
		'custom_class'    => '',
	) );
}

/**
 * Get plugin settings with defaults.
 *
 * Sites saved before 1.3.0 only have the single 'post_type' key, so the
 * 'post_types' array is rebuilt from it on read. The legacy key is kept in
 * sync with the first selected post type for third parties reading it.
 *
 * @return array Plugin settings merged with defaults.
 */
function spscase_get_settings() {
	$defaults = spscase_get_default_settings();
	$stored   = get_option( 'spscase_settings', array() );
	$stored   = is_array( $stored ) ? $stored : array();
	$settings = wp_parse_args( $stored, $defaults );

	if ( empty( $stored['post_types'] ) || ! is_array( $stored['post_types'] ) ) {
		$legacy                  = isset( $stored['post_type'] ) ? $stored['post_type'] : $defaults['post_type'];
		$settings['post_types'] = array( $legacy );
	}

	$settings['post_types'] = spscase_normalize_post_types( $settings['post_types'] );
	$settings['post_type']  = $settings['post_types'][0];

	return $settings;
}

/**
 * Plugin activation hook.
 *
 * Sets up default options.
 *
 * @return void
 */
function spscase_activate() {
	// Create default options if they don't exist.
	if ( false === get_option( 'spscase_settings' ) ) {
		$defaults = spscase_get_default_settings();

		// The heading and the empty-state message are left out on purpose: they
		// are resolved at read time from the language pack, so storing them here
		// would freeze them in one language. Translations are not even loaded
		// during activation, so what got stored used to be plain English.
		foreach ( array_keys( spscase_get_translatable_defaults() ) as $key ) {
			unset( $defaults[ $key ] );
		}

		update_option( 'spscase_settings', $defaults );
	}

	// Set flag to show activation notice.
	set_transient( 'spscase_activation_notice', true, 30 );
}
register_activation_hook( __FILE__, 'spscase_activate' );

/**
 * Find the keys of an array that only hold a copy of a bundled default.
 *
 * Until 1.3.1 the heading and the empty-state message were stored verbatim:
 * activation wrote them, and both the settings page and the widget form came
 * pre-filled, so the first save stored whatever the admin was seeing. From then
 * on the site printed the stored value as is, so the text stopped going through
 * translation and stayed in that one language for every visitor.
 *
 * Removing the key restores the fallback, since the default is merged back in
 * at read time and resolved in the language of each reader. Text the site
 * actually wrote never matches any of the defaults and is left untouched, and
 * so is an empty heading, which is the way to ask for no heading at all.
 *
 * Every locale installed on the site is checked, plus the original English,
 * which covers the language the admin could have been using when saving.
 *
 * @param array $stored Stored settings or widget instance.
 * @return array List of keys that only hold a bundled default.
 */
function spscase_find_stored_defaults( $stored ) {
	$found   = array();
	$locales = array_unique( array_merge( array( 'en_US', get_locale() ), get_available_languages() ) );

	foreach ( $locales as $locale ) {

		$switched = switch_to_locale( $locale );
		$defaults = spscase_get_translatable_defaults();

		if ( $switched ) {
			restore_previous_locale();
		}

		foreach ( $defaults as $key => $default ) {
			if ( isset( $stored[ $key ] ) && $stored[ $key ] === $default ) {
				$found[ $key ] = $key;
			}
		}
	}

	return $found;
}

/**
 * One-time cleanup, run once after the plugin version changes.
 *
 * Drops the heading and the empty-state message from the settings and from
 * every stored widget instance when they are just a copy of a bundled default,
 * so both texts go back to following the language of each visitor. Widget
 * instances need their own pass because SPSCASE_Widget::get_defaults() copied
 * the settings into each one when it was saved.
 *
 * Blocks and shortcodes need no cleanup: they read the attribute only when it
 * is present and fall back to the settings otherwise.
 *
 * @return void
 */
function spscase_maybe_upgrade() {
	if ( get_option( 'spscase_version' ) === SPSCASE_VERSION ) {
		return;
	}

	$settings = get_option( 'spscase_settings', array() );

	if ( is_array( $settings ) ) {
		$stale = spscase_find_stored_defaults( $settings );

		if ( ! empty( $stale ) ) {
			foreach ( $stale as $key ) {
				unset( $settings[ $key ] );
			}

			update_option( 'spscase_settings', $settings );
		}
	}

	$instances = get_option( 'widget_spscase_scheduled_posts', array() );

	if ( is_array( $instances ) ) {
		$modified = false;

		foreach ( $instances as $index => $instance ) {

			// The option also carries the _multiwidget flag, which is not an instance.
			if ( ! is_array( $instance ) ) {
				continue;
			}

			foreach ( spscase_find_stored_defaults( $instance ) as $key ) {
				unset( $instances[ $index ][ $key ] );
				$modified = true;
			}
		}

		if ( $modified ) {
			update_option( 'widget_spscase_scheduled_posts', $instances );
		}
	}

	if ( class_exists( 'SPSCASE_Cache' ) ) {
		SPSCASE_Cache::flush_all();
	}

	update_option( 'spscase_version', SPSCASE_VERSION );
}
add_action( 'init', 'spscase_maybe_upgrade', 20 );

/**
 * Include required files.
 *
 * @return void
 */
function spscase_includes() {
	// Core classes.
	require_once SPSCASE_PLUGIN_DIR . 'includes/class-spscase-cache.php';
	require_once SPSCASE_PLUGIN_DIR . 'includes/class-spscase-query.php';
	require_once SPSCASE_PLUGIN_DIR . 'includes/class-spscase-render.php';

	// Output methods.
	require_once SPSCASE_PLUGIN_DIR . 'includes/class-spscase-shortcode.php';
	require_once SPSCASE_PLUGIN_DIR . 'includes/class-spscase-widget.php';
	require_once SPSCASE_PLUGIN_DIR . 'includes/class-spscase-block.php';
	require_once SPSCASE_PLUGIN_DIR . 'includes/class-spscase-rest-api.php';

	// Admin.
	if ( is_admin() ) {
		require_once SPSCASE_PLUGIN_DIR . 'includes/class-spscase-settings.php';
		require_once SPSCASE_PLUGIN_DIR . 'includes/class-spscase-promo-banner.php';
	}
}
add_action( 'plugins_loaded', 'spscase_includes' );

/**
 * Initialize plugin components.
 *
 * @return void
 */
function spscase_init() {
	// Initialize cache (hooks for invalidation).
	SPSCASE_Cache::init();

	// Initialize shortcode.
	SPSCASE_Shortcode::init();

	// Initialize REST API.
	SPSCASE_Rest_API::init();

	// Initialize block.
	SPSCASE_Block::init();
}
add_action( 'init', 'spscase_init' );

/**
 * Register the widget.
 *
 * @return void
 */
function spscase_register_widget() {
	register_widget( 'SPSCASE_Widget' );
}
add_action( 'widgets_init', 'spscase_register_widget' );

/**
 * Initialize admin components.
 *
 * Runs on admin_menu to ensure menu pages are registered properly.
 *
 * @return void
 */
function spscase_admin_menu() {
	if ( ! is_admin() ) {
		return;
	}

	// Initialize settings page (adds menu).
	SPSCASE_Settings::add_menu_page();
}
add_action( 'admin_menu', 'spscase_admin_menu' );

/**
 * Initialize admin settings registration.
 *
 * @return void
 */
function spscase_admin_init() {
	if ( ! is_admin() ) {
		return;
	}

	// Register settings.
	SPSCASE_Settings::register_settings();

	// Add settings link to plugins page.
	add_filter( 'plugin_action_links_' . SPSCASE_PLUGIN_BASENAME, 'spscase_add_settings_link' );
}
add_action( 'admin_init', 'spscase_admin_init' );

/**
 * Add settings link to plugin actions.
 *
 * @param array $links Existing plugin action links.
 * @return array Modified plugin action links.
 */
function spscase_add_settings_link( $links ) {
	$settings_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'themes.php?page=scheduled-posts-showcase' ) ),
		esc_html__( 'Settings', 'scheduled-posts-showcase' )
	);

	array_unshift( $links, $settings_link );

	return $links;
}

/**
 * Display activation notice.
 *
 * @return void
 */
function spscase_activation_notice() {
	/*
	 * The capability goes first on purpose. This runs on "admin_notices", so on
	 * every admin screen, and the transient is gone 30 seconds after activation:
	 * from then on reading it costs one query on every admin page load of every
	 * site without a persistent object cache, because WordPress only remembers
	 * that an option is missing for the request that finds out. Measured on
	 * WordPress 7.1.5: one query for the missing transient, none for
	 * current_user_can( 'manage_options' ). Checking the capability first means
	 * only administrators pay it, and the outcome is the same, since nobody else
	 * was ever shown the notice.
	 */
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( ! get_transient( 'spscase_activation_notice' ) ) {
		return;
	}

	// Delete the transient so notice only shows once.
	delete_transient( 'spscase_activation_notice' );

	$settings_url = admin_url( 'themes.php?page=scheduled-posts-showcase' );
	?>
	<div class="notice notice-success is-dismissible">
		<p>
			<strong><?php esc_html_e( 'Scheduled Posts Showcase is ready!', 'scheduled-posts-showcase' ); ?></strong>
			<?php esc_html_e( 'Configure the display settings, then add the Gutenberg block or classic widget to your sidebars, or use the', 'scheduled-posts-showcase' ); ?>
			<code>[scheduled-posts-showcase]</code>
			<?php esc_html_e( 'shortcode anywhere.', 'scheduled-posts-showcase' ); ?>
		</p>
		<p>
			<a href="<?php echo esc_url( $settings_url ); ?>" class="button button-primary">
				<?php esc_html_e( 'Go to settings', 'scheduled-posts-showcase' ); ?>
			</a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'spscase_activation_notice' );

/**
 * Register frontend assets.
 *
 * Runs on init so the 'spscase-frontend' handle is available in every
 * context, including the iframed block editor where block.json declares
 * it as both 'style' and 'editorStyle'. Also seeds the inline accent
 * color CSS variable so the editor preview reflects the user's setting.
 *
 * @return void
 */
function spscase_register_assets() {
	$settings = spscase_get_settings();

	// Build dependencies array - only include dashicons if needed.
	$dependencies = array();
	if ( 'dashicon' === $settings['list_style'] ) {
		$dependencies[] = 'dashicons';
	}

	wp_register_style(
		'spscase-frontend',
		SPSCASE_PLUGIN_URL . 'assets/css/frontend.css',
		$dependencies,
		SPSCASE_VERSION
	);

	// Add inline CSS for accent color.
	$accent_color = sanitize_hex_color( $settings['accent_color'] );

	if ( $accent_color ) {
		$inline_css = sprintf(
			':root { --sps-accent-color: %s; }',
			$accent_color
		);
		wp_add_inline_style( 'spscase-frontend', $inline_css );
	}
}
add_action( 'init', 'spscase_register_assets' );

/**
 * Enqueue frontend assets.
 *
 * The 'spscase-frontend' handle itself is enqueued on demand by the
 * shortcode/widget render path and by block.json on the block render.
 * This hook only handles the dashicons dependency for non-block render
 * paths (shortcode/widget) so behavior matches the pre-1.1.0 release.
 *
 * @return void
 */
function spscase_enqueue_frontend_assets() {
	$settings = spscase_get_settings();

	if ( 'dashicon' === $settings['list_style'] ) {
		wp_enqueue_style( 'dashicons' );
	}
}
add_action( 'wp_enqueue_scripts', 'spscase_enqueue_frontend_assets' );

/**
 * Enqueue admin assets.
 *
 * @param string $hook_suffix Current admin page hook suffix.
 * @return void
 */
function spscase_enqueue_admin_assets( $hook_suffix ) {
	// Load widget styles on widgets page and customizer. The admin script goes
	// with them: the widget form builds the same checkbox pickers as the
	// settings page, and they need the select all / none shortcuts.
	if ( 'widgets.php' === $hook_suffix || 'customize.php' === $hook_suffix ) {
		wp_enqueue_style(
			'spscase-admin-widgets',
			SPSCASE_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			SPSCASE_VERSION
		);

		wp_enqueue_script(
			'spscase-admin-widgets',
			SPSCASE_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			SPSCASE_VERSION,
			true
		);
		return;
	}

	// Only load full admin assets on plugin settings page.
	if ( 'appearance_page_scheduled-posts-showcase' !== $hook_suffix ) {
		return;
	}

	// Color picker.
	wp_enqueue_style( 'wp-color-picker' );

	// Admin styles.
	wp_enqueue_style(
		'spscase-admin',
		SPSCASE_PLUGIN_URL . 'assets/css/admin.css',
		array( 'wp-color-picker' ),
		SPSCASE_VERSION
	);

	// Admin scripts.
	wp_enqueue_script(
		'spscase-admin',
		SPSCASE_PLUGIN_URL . 'assets/js/admin.js',
		array( 'jquery', 'wp-color-picker' ),
		SPSCASE_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'spscase_enqueue_admin_assets' );

/**
 * Check if current user can view scheduled posts based on visibility setting.
 *
 * @return bool True if user can view, false otherwise.
 */
function spscase_user_can_view() {
	$settings   = spscase_get_settings();
	$visibility = $settings['visibility'];

	switch ( $visibility ) {
		case 'logged_in':
			return is_user_logged_in();

		case 'edit_posts':
			return current_user_can( 'edit_posts' );

		case 'public':
		default:
			return true;
	}
}

/**
 * Text written by someone else, ready to be escaped on a front-end screen.
 *
 * WHY THIS IS NEEDED AT ALL
 *
 * The list is rendered by a dynamic block, and the output of a dynamic block placed in post content or
 * in a block widget still goes through do_shortcode(): on "the_content" and on
 * "widget_block_content", do_blocks() runs at priority 9 and do_shortcode() at 11. Measured on
 * 2026-12-04 by reading $wp_filter on a running site, on both WordPress 7.1.5 and 7.2-RC4. No page
 * builder is needed. Neither esc_html() nor esc_attr() encodes "[", so the title, the excerpt, the term
 * names and the image alt text of a scheduled post, which are written by whoever scheduled it and not by
 * whoever publishes the page where the block sits, used to run any shortcode written in them for every
 * visitor of that page. Reproduced end to end on 7.2-RC4 with a real scheduled post and a real block.
 *
 * WHY THE ENTITY IS NOT ENOUGH ON ITS OWN, AND strip_shortcodes() GOES FIRST
 *
 * render_posts_list() prints each item through wp_kses_post(), which has to stay the outermost call: it
 * is what sanitizes whatever the spscase_post_html filter injected, and Plugin Check rejects anything
 * else as unescaped output (measured: WordPress.Security.EscapeOutput.OutputNotEscaped, and that sniff
 * is never silenced). And kses undoes the entity:
 *
 * - On 7.1.5, wp_kses_post() keeps "&#091;" in text but decodes it inside an attribute, so the image alt
 *   text was never protected by the entity alone.
 * - On 7.2 kses was rebuilt on the HTML API, which re-serialises text and attributes and only keeps the
 *   references HTML actually requires. Measured on 7.2-RC4: "&#091;" comes out as "[" in text as well,
 *   and the same pass turns "&quot;" into a quote and "&#160;" into a literal no-break space. "&lt;" and
 *   "&amp;" are still kept, so this is not an escaping hole, but no character reference for "[" can
 *   survive a kses pass any more.
 *
 * So the bracket that matters is removed before it is ever encoded: strip_shortcodes() deletes the
 * registered shortcodes, which are exactly what do_shortcode() would run, and it costs nothing on a
 * value without a bracket because core returns early. It reads the same registry that do_shortcode()
 * will read later in the same request, so the two cannot disagree. A bracket that is not a registered
 * shortcode, such as "Release notes [2027]", is left alone by strip_shortcodes() and shown as typed.
 *
 * The entity then stays as the second layer, for the contexts where it does survive and in case the kses
 * pass is ever dropped. "&#091;" and not "&#91;": raw in what a shortcode callback returns,
 * unescape_invalid_shortcodes() turns "&#91;" back into "[" in that same pass
 * (wp-includes/shortcodes.php:574-577) and the next pass would run it.
 *
 * WHY strip_shortcodes() RUNS IN A LOOP
 *
 * Because one pass can create the very thing it removes. "[[gallery]]" is how core writes an escaped
 * shortcode, and strip_shortcodes() unwraps it instead of deleting it: it hands back a live "[gallery]".
 * Measured on 2026-12-04 on both cores: with a single pass, "[[shortcode]]" in a scheduled post title
 * still ran for every visitor, in the image alt text on 7.1.5 and 7.2 alike, and in plain text on 7.2,
 * where kses decodes the entity. The loop ends when the value stops changing, which takes two passes for
 * "[[x]]" and three for "[[[x]]]"; the cap is there so that no future core behaviour can spin it. A
 * value with no registered shortcode in it, "[[2027]]" included, is returned by the first pass unchanged
 * and the loop stops at once.
 *
 * The loop does end on its own, because a pass that changes the value can only make it shorter:
 * strip_shortcodes() deletes, it never adds. The cap is there anyway, in case a future core version
 * stops behaving that way, and running out of passes must not be a way through: eleven nested brackets
 * are enough to exhaust ten passes and hand back a live "[shortcode]", measured on 2026-12-04 on both
 * cores, where it ran in the alt text on 7.1.5 and in both positions on 7.2. So when the passes run out
 * the brackets are simply deleted. Nobody writes an eleven-deep title by accident, and losing a bracket
 * there is better than running somebody else's shortcode.
 *
 * WHAT IS DELIBERATELY NOT PASSED THROUGH HERE, EACH WITH ITS REASON
 *
 * - The heading, the footer and the empty-list message. Whoever writes them is the site itself: the
 *   plugin settings (manage_options), the widget (edit_theme_options), or the attributes of the very
 *   block or shortcode being rendered, which belong to the author of that same post. In none of those
 *   cases does the text cross from one person to a page somebody else publishes, and neutralising them
 *   would silently break a footer that legitimately holds a shortcode.
 * - The image URL, which core builds from the file name, and sanitize_file_name() strips "[" and "]".
 * - The formatted date, which comes from the site's own date_format option.
 * - The REST API, which returns data and not HTML, and must keep the values exactly as stored.
 *
 * The two steps live in one function on purpose: either half on its own leaves a hole, so there is no
 * way to call only one of them.
 *
 * @since 1.3.3
 *
 * @param mixed $value Value as written, not escaped.
 * @return string Value to pass to esc_html() or esc_attr().
 */
function spscase_inert_shortcodes( $value ) {
	$value = (string) $value;

	/*
	 * Every way of writing "[" and "]" as a character reference becomes the character itself, so that
	 * strip_shortcodes() can see it. A value can arrive already encoded: "&#91;shortcode&#93;" goes
	 * through the loop untouched, esc_html() and esc_attr() keep a reference as it is, and then kses
	 * hands "[" back. Measured on 2026-12-04: it ran in the alt text on 7.1.5 and in both positions on
	 * 7.2, with the decimal and the hexadecimal forms and with one bracket of each kind.
	 *
	 * Only the two brackets are decoded, not the whole string. html_entity_decode() on everything would
	 * also work for one level, but it turns "&amp;#91;" into "&#91;", which is a reference again, and
	 * that one IS undone by kses: a single decoding pass moves the hole one level up instead of closing
	 * it. Decoding in a loop would close it, at the cost of collapsing text that somebody wrote
	 * double-encoded on purpose. Replacing only the brackets has neither problem, because "&amp;#91;" is
	 * a reference to the text "&#91;" and not to a bracket, and kses leaves it as visible text.
	 */
	$value = (string) preg_replace( '/&(?:#0*91|#x0*5b|lsqb|lbrack);/i', '[', $value );
	$value = (string) preg_replace( '/&(?:#0*93|#x0*5d|rsqb|rbrack);/i', ']', $value );

	$passes = 0;
	do {
		$before = $value;
		$value  = strip_shortcodes( $value );
		++$passes;
	} while ( $value !== $before && $passes < 10 );

	if ( $value !== $before ) {
		// Out of passes with the value still changing: no bracket gets to leave this function.
		return str_replace( array( '[', ']' ), '', $value );
	}

	return str_replace( '[', '&#091;', $value );
}

/**
 * Get allowed HTML tags for footer content.
 *
 * @return array Allowed HTML tags for wp_kses().
 */
function spscase_get_allowed_footer_html() {
	$allowed = array(
		'a'      => array(
			'href'   => array(),
			'title'  => array(),
			'target' => array(),
			'rel'    => array(),
			'class'  => array(),
		),
		'strong' => array(
			'class' => array(),
		),
		'em'     => array(
			'class' => array(),
		),
		'br'     => array(),
		'span'   => array(
			'class' => array(),
			'style' => array(),
		),
		'p'      => array(
			'class' => array(),
		),
	);

	/**
	 * Filter allowed HTML tags for footer content.
	 *
	 * @param array $allowed Allowed HTML tags array for wp_kses().
	 */
	return apply_filters( 'spscase_allowed_footer_html', $allowed );
}

/**
 * Get curated list of dashicons for icon selector.
 *
 * @return array Array of dashicon class names.
 */
function spscase_get_available_icons() {
	return array(
		'dashicons-calendar-alt',
		'dashicons-calendar',
		'dashicons-clock',
		'dashicons-star-filled',
		'dashicons-star-empty',
		'dashicons-arrow-right-alt',
		'dashicons-arrow-right-alt2',
		'dashicons-marker',
		'dashicons-yes',
		'dashicons-megaphone',
		'dashicons-edit',
		'dashicons-admin-post',
		'dashicons-media-text',
		'dashicons-format-aside',
		'dashicons-visibility',
	);
}

/**
 * Get available heading tags.
 *
 * @return array Array of heading tag options keyed by HTML tag.
 */
function spscase_get_heading_tags() {
	$tags = array(
		'h2'   => 'H2',
		'h3'   => 'H3',
		'h4'   => 'H4',
		'h5'   => 'H5',
		'h6'   => 'H6',
		'p'    => 'P',
		'span' => 'SPAN',
		'div'  => 'DIV',
	);

	/**
	 * Filter the list of allowed heading tags.
	 *
	 * Keys must be valid HTML tag names (will be used as the element tag).
	 * Values are the human-readable labels shown in select controls.
	 *
	 * @param array $tags Heading tag options (tag => label).
	 */
	return apply_filters( 'spscase_heading_tags', $tags );
}

/**
 * Get available image size options for the thumbnail.
 *
 * Includes every size registered in the site (themes and plugins included)
 * via get_intermediate_image_sizes(), plus 'full' (the original upload)
 * and the pseudo-size 'full_width' that maps to 'large' at render time
 * and applies a CSS rule to stretch the image to the container width.
 *
 * @return array Image size options keyed by slug.
 */
function spscase_get_image_size_options() {
	$registered = get_intermediate_image_sizes();
	if ( ! in_array( 'full', $registered, true ) ) {
		$registered[] = 'full';
	}

	$options = array(
		// Pseudo-size: at render time it maps to 'large' (or 'full' as fallback)
		// and the thumbnail gets an extra class that forces width: 100%.
		'full_width' => __( 'Full width (responsive)', 'scheduled-posts-showcase' ),
	);

	foreach ( $registered as $size ) {
		$label             = ucfirst( str_replace( array( '_', '-' ), ' ', $size ) );
		$options[ $size ] = $label;
	}

	/**
	 * Filter the image size options.
	 *
	 * Keys must be valid image size slugs (will be passed to wp_get_attachment_image_src)
	 * or the special 'full_width' pseudo-slug. Values are human-readable labels.
	 *
	 * @param array $options Image size options (slug => label).
	 */
	return apply_filters( 'spscase_image_sizes', $options );
}

/**
 * Get available public post types.
 *
 * Single source of truth for the settings page, the widget, the block and
 * the shortcode, so the spscase_post_types filter applies everywhere.
 *
 * @return array Post types as slug => label.
 */
function spscase_get_post_type_options() {
	$post_types = get_post_types( array( 'public' => true ), 'objects' );
	$options    = array();

	foreach ( $post_types as $post_type ) {
		// Skip attachments.
		if ( 'attachment' === $post_type->name ) {
			continue;
		}
		$options[ $post_type->name ] = $post_type->labels->singular_name;
	}

	/**
	 * Filter available post types.
	 *
	 * @param array $options Post types array (slug => label).
	 */
	return apply_filters( 'spscase_post_types', $options );
}

/**
 * Normalize a post type value into an array of slugs.
 *
 * Accepts an array, a single slug or a comma-separated list. Only the format
 * is normalized here, never the allowlist: this runs on every settings read,
 * including calls that happen before every custom post type is registered,
 * so a stored slug must survive even if its post type is not there yet.
 * Use spscase_validate_post_types() at every point where user input enters.
 *
 * @param mixed $value Raw post type value.
 * @return array Non-empty list of post type slugs.
 */
function spscase_normalize_post_types( $value ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}

	if ( ! is_array( $value ) ) {
		$value = array();
	}

	$post_types = array();

	foreach ( $value as $post_type ) {
		$post_type = sanitize_key( trim( (string) $post_type ) );
		if ( '' !== $post_type && ! in_array( $post_type, $post_types, true ) ) {
			$post_types[] = $post_type;
		}
	}

	if ( empty( $post_types ) ) {
		$defaults   = spscase_get_default_settings();
		$post_types = array( $defaults['post_type'] );
	}

	return $post_types;
}

/**
 * Validate post types against the public, non-attachment allowlist.
 *
 * Must be used wherever user input reaches the query (shortcode attributes,
 * block attributes, widget instance, REST parameters, settings save).
 *
 * @param mixed $value Raw post type value.
 * @return array Non-empty list of allowed post type slugs.
 */
function spscase_validate_post_types( $value ) {
	$allowed    = array_keys( spscase_get_post_type_options() );
	$post_types = array_values( array_intersect( spscase_normalize_post_types( $value ), $allowed ) );

	if ( empty( $post_types ) ) {
		$defaults   = spscase_get_default_settings();
		$post_types = in_array( $defaults['post_type'], $allowed, true )
			? array( $defaults['post_type'] )
			: array( (string) reset( $allowed ) );
	}

	return $post_types;
}

/**
 * Get the public taxonomies available for a set of post types.
 *
 * Post formats are excluded: they are a presentation detail, not a content
 * filter.
 *
 * @param array $post_types Post type slugs.
 * @return array Taxonomies as slug => label.
 */
function spscase_get_taxonomy_options( $post_types = array() ) {
	$post_types = spscase_normalize_post_types( $post_types );
	$options    = array();

	foreach ( $post_types as $post_type ) {
		$taxonomies = get_object_taxonomies( $post_type, 'objects' );

		foreach ( $taxonomies as $taxonomy ) {
			if ( ! $taxonomy->public || 'post_format' === $taxonomy->name ) {
				continue;
			}
			$options[ $taxonomy->name ] = $taxonomy->labels->name;
		}
	}

	ksort( $options );

	/**
	 * Filter the taxonomies offered as content filters.
	 *
	 * @param array $options    Taxonomies (slug => label).
	 * @param array $post_types Post type slugs the taxonomies belong to.
	 */
	return apply_filters( 'spscase_filter_taxonomies', $options, $post_types );
}

/**
 * Get the singular label of a taxonomy, for the "Any <taxonomy>" boxes.
 *
 * @param string $taxonomy Taxonomy slug.
 * @param string $fallback Label used when the taxonomy is gone.
 * @return string Singular label.
 */
function spscase_get_taxonomy_singular( $taxonomy, $fallback = '' ) {
	$object = get_taxonomy( $taxonomy );

	if ( $object && ! empty( $object->labels->singular_name ) ) {
		return $object->labels->singular_name;
	}

	return $fallback;
}

/**
 * Get the terms of a taxonomy for the filter selectors.
 *
 * Uses hide_empty => false on purpose: scheduled posts do not count towards
 * the term count, so an "empty" term can still hold future posts.
 *
 * @param string $taxonomy Taxonomy slug.
 * @return array Terms as term_id => name.
 */
function spscase_get_term_options( $taxonomy ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}

	/**
	 * Filter the maximum number of terms listed per taxonomy in the selectors.
	 *
	 * Only affects the admin selectors, never the query itself.
	 *
	 * @param int    $limit    Maximum number of terms.
	 * @param string $taxonomy Taxonomy slug.
	 */
	$limit = (int) apply_filters( 'spscase_terms_limit', 200, $taxonomy );

	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
			'number'     => $limit,
		)
	);

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}

	$options = array();
	foreach ( $terms as $term ) {
		$options[ (int) $term->term_id ] = $term->name;
	}

	return $options;
}

/**
 * Get the authors available for the author filter.
 *
 * Limited to users who can write content, so subscriber-heavy sites do not
 * end up with an unusable selector.
 *
 * @return array Authors as user_id => display name.
 */
function spscase_get_author_options() {
	/**
	 * Filter the maximum number of authors listed in the selectors.
	 *
	 * @param int $limit Maximum number of authors.
	 */
	$limit = (int) apply_filters( 'spscase_authors_limit', 200 );

	$users = get_users(
		array(
			'capability' => 'edit_posts',
			'orderby'    => 'display_name',
			'order'      => 'ASC',
			'number'     => $limit,
			'fields'     => array( 'ID', 'display_name' ),
		)
	);

	$options = array();
	foreach ( $users as $user ) {
		$options[ (int) $user->ID ] = $user->display_name;
	}

	/**
	 * Filter the authors offered as a content filter.
	 *
	 * @param array $options Authors (user_id => display name).
	 */
	return apply_filters( 'spscase_author_options', $options );
}

/**
 * Sanitize a list of positive integer IDs.
 *
 * Accepts an array or a comma-separated string.
 *
 * @param mixed $value Raw list of IDs.
 * @return array Unique list of positive integers.
 */
function spscase_sanitize_id_list( $value ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}

	if ( ! is_array( $value ) ) {
		return array();
	}

	$ids = array();
	foreach ( $value as $id ) {
		// Cast instead of absint(): a negative value is dropped, not turned
		// into a different, valid ID.
		$id = (int) trim( (string) $id );
		if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}

	return $ids;
}

/**
 * Sanitize the taxonomy filter structure.
 *
 * Keeps only taxonomies available for the given post types, and only
 * positive integer term IDs.
 *
 * @param mixed $value      Raw structure (taxonomy => list of term IDs).
 * @param array $post_types Post type slugs in play.
 * @return array Clean structure (taxonomy => array of term IDs).
 */
function spscase_sanitize_taxonomy_terms( $value, $post_types = array() ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	$allowed = array_keys( spscase_get_taxonomy_options( $post_types ) );
	$clean   = array();

	foreach ( $value as $taxonomy => $terms ) {
		$taxonomy = sanitize_key( (string) $taxonomy );

		if ( ! in_array( $taxonomy, $allowed, true ) ) {
			continue;
		}

		$term_ids = spscase_sanitize_id_list( $terms );
		if ( ! empty( $term_ids ) ) {
			$clean[ $taxonomy ] = $term_ids;
		}
	}

	return $clean;
}

/**
 * Resolve a list of terms into term IDs.
 *
 * Accepts term IDs and term slugs, as an array or a comma-separated string,
 * so shortcode and REST callers can write the readable form
 * (categories="news,tutorials") instead of hunting for numeric IDs.
 *
 * @param mixed  $value    Raw list of terms.
 * @param string $taxonomy Taxonomy the terms belong to.
 * @return array List of term IDs.
 */
function spscase_resolve_terms( $value, $taxonomy ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}

	if ( ! is_array( $value ) || ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}

	$term_ids = array();

	foreach ( $value as $term ) {
		$term = trim( (string) $term );

		if ( '' === $term ) {
			continue;
		}

		if ( ctype_digit( $term ) ) {
			$term_id = absint( $term );
		} else {
			$found   = get_term_by( 'slug', sanitize_title( $term ), $taxonomy );
			$term_id = ( $found instanceof WP_Term ) ? (int) $found->term_id : 0;
		}

		if ( $term_id > 0 && ! in_array( $term_id, $term_ids, true ) ) {
			$term_ids[] = $term_id;
		}
	}

	return $term_ids;
}

/**
 * Resolve a list of authors into user IDs.
 *
 * Accepts user IDs, user logins and nicenames, as an array or a
 * comma-separated string.
 *
 * @param mixed $value Raw list of authors.
 * @return array List of user IDs.
 */
function spscase_resolve_authors( $value ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}

	if ( ! is_array( $value ) ) {
		return array();
	}

	$user_ids = array();

	foreach ( $value as $author ) {
		$author = trim( (string) $author );

		if ( '' === $author ) {
			continue;
		}

		if ( ctype_digit( $author ) ) {
			$user_id = absint( $author );
		} else {
			$user    = get_user_by( 'slug', sanitize_title( $author ) );
			$user    = $user ? $user : get_user_by( 'login', sanitize_user( $author ) );
			$user_id = $user ? (int) $user->ID : 0;
		}

		if ( $user_id > 0 && ! in_array( $user_id, $user_ids, true ) ) {
			$user_ids[] = $user_id;
		}
	}

	return $user_ids;
}

/**
 * Build the taxonomy filter from a set of raw attributes.
 *
 * Reads the fixed 'categories' and 'tags' keys plus any dynamic 'tax_<slug>'
 * key, so any taxonomy can be filtered from a shortcode. Values can be term
 * IDs or slugs. Returns an empty array when nothing was requested, which
 * lets the caller fall back to the global setting.
 *
 * The literal value "all" means that taxonomy does not filter, the same as
 * ticking its "Any <taxonomy>" box in the settings.
 *
 * @param array $atts       Raw attributes as received.
 * @param array $post_types Post types in play, used to validate taxonomies.
 * @return array {
 *     @type array $terms Taxonomy => list of term IDs.
 *     @type array $all   Taxonomies set to "all", which do not filter.
 * }
 */
function spscase_parse_taxonomy_atts( $atts, $post_types ) {
	$filter = array(
		'terms' => array(),
		'all'   => array(),
	);

	if ( ! is_array( $atts ) || empty( $atts ) ) {
		return $filter;
	}

	$allowed = array_keys( spscase_get_taxonomy_options( $post_types ) );

	foreach ( $atts as $key => $value ) {
		$key = strtolower( trim( (string) $key ) );

		if ( 'categories' === $key ) {
			$taxonomy = 'category';
		} elseif ( 'tags' === $key ) {
			$taxonomy = 'post_tag';
		} elseif ( 0 === strpos( $key, 'tax_' ) ) {
			$taxonomy = sanitize_key( substr( $key, 4 ) );
		} else {
			continue;
		}

		if ( ! in_array( $taxonomy, $allowed, true ) ) {
			continue;
		}

		if ( is_string( $value ) && 'all' === strtolower( trim( $value ) ) ) {
			$filter['all'][] = $taxonomy;
			continue;
		}

		$term_ids = spscase_resolve_terms( $value, $taxonomy );

		if ( ! empty( $term_ids ) ) {
			$filter['terms'][ $taxonomy ] = isset( $filter['terms'][ $taxonomy ] )
				? array_values( array_unique( array_merge( $filter['terms'][ $taxonomy ], $term_ids ) ) )
				: $term_ids;
		}
	}

	return $filter;
}

/**
 * Sanitize the taxonomy filter mode.
 *
 * @param mixed $value Raw mode.
 * @return string Either 'include' or 'exclude'.
 */
function spscase_sanitize_tax_mode( $value ) {
	return ( 'exclude' === $value ) ? 'exclude' : 'include';
}

/**
 * Sanitize the list of taxonomies whose "all terms" box is ticked.
 *
 * Accepts either a list of slugs or the taxonomy => 1 map the settings form
 * posts, and keeps only taxonomies available for the given post types.
 *
 * @param mixed $value      Raw value.
 * @param array $post_types Post type slugs in play.
 * @return array List of taxonomy slugs.
 */
function spscase_sanitize_taxonomy_all( $value, $post_types = array() ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	$allowed = array_keys( spscase_get_taxonomy_options( $post_types ) );
	$clean   = array();

	foreach ( $value as $key => $item ) {
		// A checkbox list posts taxonomy => 1; a plain list posts the slugs.
		$taxonomy = is_string( $key ) ? $key : $item;
		$enabled  = is_string( $key ) ? ! empty( $item ) : true;
		$taxonomy = sanitize_key( (string) $taxonomy );

		if ( $enabled && in_array( $taxonomy, $allowed, true ) && ! in_array( $taxonomy, $clean, true ) ) {
			$clean[] = $taxonomy;
		}
	}

	return $clean;
}

/**
 * Whether a taxonomy is set to "any term", so it does not filter anything.
 *
 * True when its box is ticked, and also when no term is picked at all: with
 * nothing picked the taxonomy filters nothing anyway, so both the query and
 * the box agree instead of leaving a third state that means the same thing.
 * That also covers settings saved before the box existed.
 *
 * @param array  $settings Settings or instance array.
 * @param string $taxonomy Taxonomy slug.
 * @return bool True when the taxonomy does not filter.
 */
function spscase_is_taxonomy_all( $settings, $taxonomy ) {
	if ( isset( $settings['taxonomy_all'] ) && is_array( $settings['taxonomy_all'] ) ) {
		foreach ( $settings['taxonomy_all'] as $key => $item ) {
			$stored  = is_string( $key ) ? $key : $item;
			$enabled = is_string( $key ) ? ! empty( $item ) : true;

			if ( $enabled && sanitize_key( (string) $stored ) === $taxonomy ) {
				return true;
			}
		}
	}

	return empty( $settings['taxonomy_terms'][ $taxonomy ] );
}

/**
 * Whether the author filter is set to "any author".
 *
 * Same rule as taxonomies: ticked, or no author picked at all.
 *
 * @param array $settings Settings or instance array.
 * @return bool True when authors do not filter.
 */
function spscase_is_authors_all( $settings ) {
	if ( ! empty( $settings['authors_all'] ) ) {
		return true;
	}

	return empty( $settings['authors'] );
}

/**
 * Sanitize a space-separated list of CSS class names.
 *
 * Splits the input on whitespace, runs each token through
 * sanitize_html_class() and rebuilds a clean, space-separated string.
 * Invalid tokens are silently dropped.
 *
 * @param string $value Raw class string from user input.
 * @return string Sanitized class string (may be empty).
 */
function spscase_sanitize_class_string( $value ) {
	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		return '';
	}

	$tokens    = preg_split( '/\s+/', trim( $value ) );
	$sanitized = array();

	foreach ( $tokens as $token ) {
		$clean = sanitize_html_class( $token );
		if ( '' !== $clean ) {
			$sanitized[] = $clean;
		}
	}

	return implode( ' ', array_unique( $sanitized ) );
}