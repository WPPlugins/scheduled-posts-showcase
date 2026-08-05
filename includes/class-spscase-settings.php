<?php
/**
 * Settings page class.
 *
 * Handles the plugin settings page in Tools menu.
 *
 * @package Scheduled_Posts_Showcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SPSCASE_Settings class.
 *
 * Manages the plugin settings page using WordPress Settings API.
 */
class SPSCASE_Settings {

	/**
	 * Option name for storing settings.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'spscase_settings';

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'scheduled-posts-showcase';

	/**
	 * Add menu page under Tools.
	 *
	 * Called on admin_menu hook.
	 *
	 * @return void
	 */
	public static function add_menu_page() {
		add_theme_page(
			__( 'Scheduled Posts Showcase', 'scheduled-posts-showcase' ),
			__( 'Scheduled Posts', 'scheduled-posts-showcase' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register settings and fields.
	 *
	 * Called on admin_init hook.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			'spscase_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => spscase_get_default_settings(),
			)
		);

		// Display Options Section.
		add_settings_section(
			'spscase_display_section',
			__( 'Display options', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_display_section' ),
			self::PAGE_SLUG
		);

		// Count field.
		add_settings_field(
			'spscase_count',
			__( 'Number of posts', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_count_field' ),
			self::PAGE_SLUG,
			'spscase_display_section'
		);

		// Post types field.
		add_settings_field(
			'spscase_post_types',
			__( 'Post types', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_post_types_field' ),
			self::PAGE_SLUG,
			'spscase_display_section'
		);

		// Order field.
		add_settings_field(
			'spscase_order',
			__( 'Post order', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_order_field' ),
			self::PAGE_SLUG,
			'spscase_display_section'
		);

		// Show image field.
		add_settings_field(
			'spscase_show_image',
			__( 'Show featured image', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_show_image_field' ),
			self::PAGE_SLUG,
			'spscase_display_section'
		);

		// Image size field.
		add_settings_field(
			'spscase_image_size',
			__( 'Image size', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_image_size_field' ),
			self::PAGE_SLUG,
			'spscase_display_section'
		);

		// Show date field.
		add_settings_field(
			'spscase_show_date',
			__( 'Show date', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_show_date_field' ),
			self::PAGE_SLUG,
			'spscase_display_section'
		);

		// Show excerpt field.
		add_settings_field(
			'spscase_show_excerpt',
			__( 'Show excerpt', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_show_excerpt_field' ),
			self::PAGE_SLUG,
			'spscase_display_section'
		);

		// Excerpt length field.
		add_settings_field(
			'spscase_excerpt_length',
			__( 'Excerpt length', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_excerpt_length_field' ),
			self::PAGE_SLUG,
			'spscase_display_section'
		);

		// Show categories field.
		add_settings_field(
			'spscase_show_categories',
			__( 'Show categories', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_show_categories_field' ),
			self::PAGE_SLUG,
			'spscase_display_section'
		);

		// Content Filters Section.
		add_settings_section(
			'spscase_filters_section',
			__( 'Content filters', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_filters_section' ),
			self::PAGE_SLUG
		);

		// Taxonomy terms field.
		add_settings_field(
			'spscase_taxonomy_terms',
			__( 'Taxonomies', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_taxonomy_terms_field' ),
			self::PAGE_SLUG,
			'spscase_filters_section'
		);

		// Authors field.
		add_settings_field(
			'spscase_authors',
			__( 'Authors', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_authors_field' ),
			self::PAGE_SLUG,
			'spscase_filters_section'
		);

		// Appearance Section.
		add_settings_section(
			'spscase_appearance_section',
			__( 'Appearance', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_appearance_section' ),
			self::PAGE_SLUG
		);

		// Heading text field.
		add_settings_field(
			'spscase_heading',
			__( 'Heading text', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_heading_field' ),
			self::PAGE_SLUG,
			'spscase_appearance_section'
		);

		// Heading tag field.
		add_settings_field(
			'spscase_heading_tag',
			__( 'Heading tag', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_heading_tag_field' ),
			self::PAGE_SLUG,
			'spscase_appearance_section'
		);

		// List style field.
		add_settings_field(
			'spscase_list_style',
			__( 'List style', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_list_style_field' ),
			self::PAGE_SLUG,
			'spscase_appearance_section'
		);

		// Icon field.
		add_settings_field(
			'spscase_icon',
			__( 'Icon', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_icon_field' ),
			self::PAGE_SLUG,
			'spscase_appearance_section'
		);

		// Container style field.
		add_settings_field(
			'spscase_container_style',
			__( 'Container style', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_container_style_field' ),
			self::PAGE_SLUG,
			'spscase_appearance_section'
		);

		// Accent color field.
		add_settings_field(
			'spscase_accent_color',
			__( 'Accent color', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_accent_color_field' ),
			self::PAGE_SLUG,
			'spscase_appearance_section'
		);

		// Custom CSS class field.
		add_settings_field(
			'spscase_custom_class',
			__( 'Custom CSS class', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_custom_class_field' ),
			self::PAGE_SLUG,
			'spscase_appearance_section'
		);

		// Visibility Section.
		add_settings_section(
			'spscase_visibility_section',
			__( 'Visibility', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_visibility_section' ),
			self::PAGE_SLUG
		);

		// Visibility field.
		add_settings_field(
			'spscase_visibility',
			__( 'Who can see scheduled posts', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_visibility_field' ),
			self::PAGE_SLUG,
			'spscase_visibility_section'
		);

		// Additional Content Section.
		add_settings_section(
			'spscase_footer_section',
			__( 'Additional content', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_footer_section' ),
			self::PAGE_SLUG
		);

		// Footer field.
		add_settings_field(
			'spscase_footer',
			__( 'Custom footer HTML', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_footer_field' ),
			self::PAGE_SLUG,
			'spscase_footer_section'
		);

		// Empty State Section.
		add_settings_section(
			'spscase_empty_section',
			__( 'Empty state', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_empty_section' ),
			self::PAGE_SLUG
		);

		// No posts message field.
		add_settings_field(
			'spscase_no_posts_message',
			__( 'No posts message', 'scheduled-posts-showcase' ),
			array( __CLASS__, 'render_no_posts_message_field' ),
			self::PAGE_SLUG,
			'spscase_empty_section'
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $input Raw input data.
	 * @return array Sanitized settings.
	 */
	public static function sanitize_settings( $input ) {
		$sanitized = array();
		$defaults  = spscase_get_default_settings();

		// Count.
		$sanitized['count'] = isset( $input['count'] ) ? absint( $input['count'] ) : $defaults['count'];
		if ( $sanitized['count'] < 1 ) {
			$sanitized['count'] = 1;
		}
		if ( $sanitized['count'] > 20 ) {
			$sanitized['count'] = 20;
		}

		// Post types. The legacy single key is kept in sync with the first one.
		$sanitized['post_types']     = spscase_validate_post_types(
			isset( $input['post_types'] ) ? $input['post_types'] : $defaults['post_types']
		);
		$sanitized['post_type']      = $sanitized['post_types'][0];
		$sanitized['post_types_all'] = ! empty( $input['post_types_all'] );

		// Taxonomy filter, validated against the taxonomies of the saved post
		// types. The ticked terms are kept even when the taxonomy is set to
		// "any", so unticking that box brings the selection back.
		$sanitized['taxonomy_terms'] = isset( $input['taxonomy_terms'] )
			? spscase_sanitize_taxonomy_terms( $input['taxonomy_terms'], $sanitized['post_types'] )
			: array();

		$sanitized['taxonomy_all'] = isset( $input['taxonomy_all'] )
			? spscase_sanitize_taxonomy_all( $input['taxonomy_all'], $sanitized['post_types'] )
			: array();

		// Taxonomy filter mode.
		$sanitized['tax_mode'] = isset( $input['tax_mode'] )
			? spscase_sanitize_tax_mode( $input['tax_mode'] )
			: $defaults['tax_mode'];

		// Authors, validated against the users offered in the selector.
		$sanitized['authors']     = array();
		$sanitized['authors_all'] = ! empty( $input['authors_all'] );
		if ( ! empty( $input['authors'] ) ) {
			$available            = array_keys( spscase_get_author_options() );
			$sanitized['authors'] = array_values(
				array_intersect( spscase_sanitize_id_list( $input['authors'] ), $available )
			);
		}

		// Order.
		$sanitized['order'] = isset( $input['order'] ) && 'DESC' === strtoupper( $input['order'] )
			? 'DESC'
			: 'ASC';

		// Show image.
		$sanitized['show_image'] = ! empty( $input['show_image'] );

		// Image size.
		$image_sizes             = array_keys( spscase_get_image_size_options() );
		$sanitized['image_size'] = isset( $input['image_size'] ) && in_array( $input['image_size'], $image_sizes, true )
			? $input['image_size']
			: $defaults['image_size'];

		// Show date.
		$sanitized['show_date'] = ! empty( $input['show_date'] );

		// Show excerpt.
		$sanitized['show_excerpt'] = ! empty( $input['show_excerpt'] );

		// Excerpt length.
		$sanitized['excerpt_length'] = isset( $input['excerpt_length'] ) ? absint( $input['excerpt_length'] ) : $defaults['excerpt_length'];
		if ( $sanitized['excerpt_length'] < 5 ) {
			$sanitized['excerpt_length'] = 5;
		}
		if ( $sanitized['excerpt_length'] > 100 ) {
			$sanitized['excerpt_length'] = 100;
		}

		// Show categories.
		$sanitized['show_categories'] = ! empty( $input['show_categories'] );

		// Heading.
		$sanitized['heading'] = isset( $input['heading'] ) ? sanitize_text_field( $input['heading'] ) : $defaults['heading'];

		// Heading tag.
		$heading_tags             = array_keys( spscase_get_heading_tags() );
		$sanitized['heading_tag'] = isset( $input['heading_tag'] ) && in_array( $input['heading_tag'], $heading_tags, true )
			? $input['heading_tag']
			: $defaults['heading_tag'];

		// List style.
		$list_styles             = array( 'theme', 'dashicon', 'none' );
		$sanitized['list_style'] = isset( $input['list_style'] ) && in_array( $input['list_style'], $list_styles, true )
			? $input['list_style']
			: $defaults['list_style'];

		// Icon.
		$icons             = spscase_get_available_icons();
		$sanitized['icon'] = isset( $input['icon'] ) && in_array( $input['icon'], $icons, true )
			? $input['icon']
			: $defaults['icon'];

		// Container style.
		$container_styles             = array( 'card', 'minimal' );
		$sanitized['container_style'] = isset( $input['container_style'] ) && in_array( $input['container_style'], $container_styles, true )
			? $input['container_style']
			: $defaults['container_style'];

		// Accent color.
		$sanitized['accent_color'] = isset( $input['accent_color'] ) ? sanitize_hex_color( $input['accent_color'] ) : $defaults['accent_color'];
		if ( empty( $sanitized['accent_color'] ) ) {
			$sanitized['accent_color'] = $defaults['accent_color'];
		}

		// Visibility.
		$visibility_options      = array( 'public', 'logged_in', 'edit_posts' );
		$sanitized['visibility'] = isset( $input['visibility'] ) && in_array( $input['visibility'], $visibility_options, true )
			? $input['visibility']
			: $defaults['visibility'];

		// Footer.
		$sanitized['footer'] = isset( $input['footer'] )
			? wp_kses( $input['footer'], spscase_get_allowed_footer_html() )
			: $defaults['footer'];

		// No posts message.
		$sanitized['no_posts_message'] = isset( $input['no_posts_message'] )
			? sanitize_text_field( $input['no_posts_message'] )
			: $defaults['no_posts_message'];

		// Custom CSS class.
		$sanitized['custom_class'] = isset( $input['custom_class'] )
			? spscase_sanitize_class_string( $input['custom_class'] )
			: $defaults['custom_class'];

		/*
		 * A text identical to the bundled default is not stored at all, so it
		 * keeps being resolved from the language pack on every request and each
		 * visitor of a multilingual site reads it in their own language. An
		 * empty heading is a different thing and is stored: it means no heading.
		 */
		foreach ( spscase_find_stored_defaults( $sanitized ) as $key ) {
			unset( $sanitized[ $key ] );
		}

		return $sanitized;
	}

	/**
	 * Get available public post types.
	 *
	 * Thin wrapper kept for backwards compatibility: the list now lives in
	 * spscase_get_post_type_options() so every surface shares it.
	 *
	 * @return array Post types with slug => label.
	 */
	public static function get_post_types() {
		return spscase_get_post_type_options();
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap sps-settings-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<div class="sps-settings-container">
				<div class="sps-settings-main">
					<form method="post" action="options.php">
						<?php
						settings_fields( 'spscase_settings_group' );
						do_settings_sections( self::PAGE_SLUG );
						submit_button();
						?>
					</form>
				</div>

				<div class="sps-settings-sidebar">
					<?php SPSCASE_Promo_Banner::render(); ?>
				</div>
			</div>
		</div>
		<?php
	}

	// Section callbacks.

	/**
	 * Render display section description.
	 *
	 * @return void
	 */
	public static function render_display_section() {
		echo '<p>' . esc_html__( 'Configure what information to show for each scheduled post.', 'scheduled-posts-showcase' ) . '</p>';
	}

	/**
	 * Render appearance section description.
	 *
	 * @return void
	 */
	public static function render_appearance_section() {
		echo '<p>' . esc_html__( 'Customize the visual appearance of the scheduled posts list.', 'scheduled-posts-showcase' ) . '</p>';
	}

	/**
	 * Render content filters section description.
	 *
	 * @return void
	 */
	public static function render_filters_section() {
		echo '<p>' . esc_html__( 'Narrow down which scheduled posts are listed. Every filter starts on "any", so nothing is filtered until you untick one and pick what you want.', 'scheduled-posts-showcase' ) . '</p>';
	}

	/**
	 * Render visibility section description.
	 *
	 * @return void
	 */
	public static function render_visibility_section() {
		echo '<p>' . esc_html__( 'Control who can see the scheduled posts on your site.', 'scheduled-posts-showcase' ) . '</p>';
	}

	/**
	 * Render footer section description.
	 *
	 * @return void
	 */
	public static function render_footer_section() {
		echo '<p>' . esc_html__( 'Add custom content below the scheduled posts list.', 'scheduled-posts-showcase' ) . '</p>';
	}

	/**
	 * Render empty section description.
	 *
	 * @return void
	 */
	public static function render_empty_section() {
		echo '<p>' . esc_html__( 'Configure what to show when there are no scheduled posts.', 'scheduled-posts-showcase' ) . '</p>';
	}

	// Field callbacks.

	/**
	 * Render count field.
	 *
	 * @return void
	 */
	public static function render_count_field() {
		$settings = spscase_get_settings();
		?>
		<input
			type="number"
			id="spscase_count"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[count]"
			value="<?php echo esc_attr( $settings['count'] ); ?>"
			min="1"
			max="20"
			class="small-text"
		>
		<p class="description">
			<?php esc_html_e( 'Maximum number of scheduled posts to display (1-20).', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}

	/**
	 * Render one checkbox picker.
	 *
	 * Post types, every taxonomy and authors go through here so they cannot
	 * drift apart: same "all of them" box, same select all / none shortcut and
	 * same grid. Echoes its markup rather than returning it, so every value is
	 * escaped where it is printed.
	 *
	 * @param array $args {
	 *     @type string $name        Full input name for the list items.
	 *     @type array  $items       value => label, in display order.
	 *     @type array  $selected    Currently ticked values.
	 *     @type string $item_class  Extra class for each item checkbox.
	 *     @type string $all_name    Input name for the "all of them" box, '' when there is none.
	 *     @type bool   $all_checked Whether that box is ticked.
	 *     @type string $all_label   Its label.
	 *     @type string $all_note    One line under it explaining what it covers.
	 *     @type string $legend      Group label. Visible unless $legend_hidden.
	 *     @type bool   $legend_hidden Whether the legend is only for screen readers.
	 *     @type string $class       Extra class for the wrapper.
	 *     @type string $post_types  Comma-separated post types the group belongs to.
	 * }
	 * @return void
	 */
	private static function render_picker( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'name'          => '',
				'items'         => array(),
				'selected'      => array(),
				'item_class'    => '',
				'all_name'      => '',
				'all_checked'   => false,
				'all_label'     => '',
				'all_note'      => '',
				'legend'        => '',
				'legend_hidden' => false,
				'class'         => '',
				'post_types'    => '',
			)
		);

		if ( '' === $args['name'] || empty( $args['items'] ) ) {
			return;
		}

		$selected = array_map( 'strval', (array) $args['selected'] );
		?>
		<fieldset class="sps-picker <?php echo esc_attr( $args['class'] ); ?>" data-post-types="<?php echo esc_attr( $args['post_types'] ); ?>">
			<legend class="<?php echo $args['legend_hidden'] ? 'screen-reader-text' : ''; ?>">
				<?php echo esc_html( $args['legend'] ); ?>
			</legend>

			<?php if ( '' !== $args['all_name'] ) : ?>
				<label class="sps-picker-all">
					<input
						type="checkbox"
						class="sps-picker-all-checkbox"
						name="<?php echo esc_attr( $args['all_name'] ); ?>"
						value="1"
						<?php checked( $args['all_checked'] ); ?>
					>
					<strong><?php echo esc_html( $args['all_label'] ); ?></strong>
					<?php if ( '' !== $args['all_note'] ) : ?>
						<span class="description"><?php echo esc_html( $args['all_note'] ); ?></span>
					<?php endif; ?>
				</label>
			<?php endif; ?>

			<p class="sps-picker-bulk">
				<button type="button" class="sps-picker-select-all"><?php esc_html_e( 'Select all', 'scheduled-posts-showcase' ); ?></button>
				<span aria-hidden="true">|</span>
				<button type="button" class="sps-picker-select-none"><?php esc_html_e( 'Deselect all', 'scheduled-posts-showcase' ); ?></button>
			</p>

			<div class="sps-picker-grid">
				<?php foreach ( $args['items'] as $value => $label ) : ?>
					<label>
						<input
							type="checkbox"
							class="<?php echo esc_attr( $args['item_class'] ); ?>"
							name="<?php echo esc_attr( $args['name'] ); ?>"
							value="<?php echo esc_attr( $value ); ?>"
							<?php checked( in_array( (string) $value, $selected, true ) ); ?>
						>
						<?php echo esc_html( $label ); ?>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?php
	}

	/**
	 * Render post types field.
	 *
	 * @return void
	 */
	public static function render_post_types_field() {
		$settings = spscase_get_settings();

		self::render_picker(
			array(
				'name'          => self::OPTION_NAME . '[post_types][]',
				'items'         => self::get_post_types(),
				'selected'      => $settings['post_types'],
				'item_class'    => 'sps-post-type-checkbox',
				'all_name'      => self::OPTION_NAME . '[post_types_all]',
				'all_checked'   => ! empty( $settings['post_types_all'] ),
				'all_label'     => __( 'All content types', 'scheduled-posts-showcase' ),
				'all_note'      => __( 'Including any registered later, which means a plugin you install tomorrow starts being listed on its own. Off by default for that reason: tick it only if that is what you want.', 'scheduled-posts-showcase' ),
				'legend'        => __( 'Post types', 'scheduled-posts-showcase' ),
				'legend_hidden' => true,
			)
		);
		?>
		<p class="description">
			<?php esc_html_e( 'Which content to list, mixed in the same list. With nothing ticked, posts are listed.', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}

	/**
	 * Render order field.
	 *
	 * @return void
	 */
	public static function render_order_field() {
		$settings = spscase_get_settings();
		?>
		<select
			id="spscase_order"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[order]"
		>
			<option value="ASC" <?php selected( $settings['order'], 'ASC' ); ?>>
				<?php esc_html_e( 'Ascending (next to publish first)', 'scheduled-posts-showcase' ); ?>
			</option>
			<option value="DESC" <?php selected( $settings['order'], 'DESC' ); ?>>
				<?php esc_html_e( 'Descending (furthest first)', 'scheduled-posts-showcase' ); ?>
			</option>
		</select>
		<?php
	}

	/**
	 * Render show image field.
	 *
	 * @return void
	 */
	public static function render_show_image_field() {
		$settings = spscase_get_settings();
		?>
		<label>
			<input
				type="checkbox"
				id="spscase_show_image"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[show_image]"
				value="1"
				<?php checked( $settings['show_image'] ); ?>
			>
			<?php esc_html_e( 'Display the featured image for each post', 'scheduled-posts-showcase' ); ?>
		</label>
		<?php
	}

	/**
	 * Render image size field.
	 *
	 * @return void
	 */
	public static function render_image_size_field() {
		$settings = spscase_get_settings();
		$sizes    = spscase_get_image_size_options();
		?>
		<div class="sps-conditional-field" data-depends-on="spscase_show_image">
			<select
				id="spscase_image_size"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[image_size]"
			>
				<?php foreach ( $sizes as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $settings['image_size'], $slug ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<p class="description">
				<?php esc_html_e( '"Full width" stretches the image to the container width. The other options are the image sizes registered on your site.', 'scheduled-posts-showcase' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Render show date field.
	 *
	 * @return void
	 */
	public static function render_show_date_field() {
		$settings = spscase_get_settings();
		?>
		<label>
			<input
				type="checkbox"
				id="spscase_show_date"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[show_date]"
				value="1"
				<?php checked( $settings['show_date'] ); ?>
			>
			<?php esc_html_e( 'Display the scheduled publication date', 'scheduled-posts-showcase' ); ?>
		</label>
		<?php
	}

	/**
	 * Render show excerpt field.
	 *
	 * @return void
	 */
	public static function render_show_excerpt_field() {
		$settings = spscase_get_settings();
		?>
		<label>
			<input
				type="checkbox"
				id="spscase_show_excerpt"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[show_excerpt]"
				value="1"
				<?php checked( $settings['show_excerpt'] ); ?>
			>
			<?php esc_html_e( 'Display the post excerpt', 'scheduled-posts-showcase' ); ?>
		</label>
		<?php
	}

	/**
	 * Render excerpt length field.
	 *
	 * @return void
	 */
	public static function render_excerpt_length_field() {
		$settings = spscase_get_settings();
		?>
		<div class="sps-conditional-field" data-depends-on="spscase_show_excerpt">
			<input
				type="number"
				id="spscase_excerpt_length"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[excerpt_length]"
				value="<?php echo esc_attr( $settings['excerpt_length'] ); ?>"
				min="5"
				max="100"
				class="small-text"
			>
			<span><?php esc_html_e( 'words', 'scheduled-posts-showcase' ); ?></span>
		</div>
		<?php
	}

	/**
	 * Render show categories field.
	 *
	 * @return void
	 */
	public static function render_show_categories_field() {
		$settings = spscase_get_settings();
		?>
		<label>
			<input
				type="checkbox"
				id="spscase_show_categories"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[show_categories]"
				value="1"
				<?php checked( $settings['show_categories'] ); ?>
			>
			<?php esc_html_e( 'Display post categories', 'scheduled-posts-showcase' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Only applies to posts with categories.', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}

	/**
	 * Build the taxonomy map for the filter selectors.
	 *
	 * Every public taxonomy of every available post type is rendered, each one
	 * tagged with the post types it belongs to, so the admin script can show
	 * only the relevant ones as the post type checkboxes change without
	 * needing to save first.
	 *
	 * @return array Taxonomies as slug => array( label, post_types ).
	 */
	private static function get_taxonomy_map() {
		$map = array();

		foreach ( array_keys( self::get_post_types() ) as $post_type ) {
			foreach ( spscase_get_taxonomy_options( array( $post_type ) ) as $taxonomy => $label ) {
				if ( ! isset( $map[ $taxonomy ] ) ) {
					$map[ $taxonomy ] = array(
						'label'      => $label,
						'post_types' => array(),
					);
				}
				$map[ $taxonomy ]['post_types'][] = $post_type;
			}
		}

		return $map;
	}

	/**
	 * Render taxonomy terms field.
	 *
	 * @return void
	 */
	public static function render_taxonomy_terms_field() {
		$settings = spscase_get_settings();
		$saved    = $settings['taxonomy_terms'];
		$map      = self::get_taxonomy_map();

		if ( empty( $map ) ) {
			echo '<p class="description">' . esc_html__( 'None of the available post types has public taxonomies.', 'scheduled-posts-showcase' ) . '</p>';
			return;
		}

		foreach ( $map as $taxonomy => $data ) {
			$terms = spscase_get_term_options( $taxonomy );

			if ( empty( $terms ) ) {
				printf(
					'<fieldset class="sps-picker sps-taxonomy-filter" data-post-types="%1$s"><legend>%2$s</legend><p class="description">%3$s</p></fieldset>',
					esc_attr( implode( ',', $data['post_types'] ) ),
					esc_html( $data['label'] ),
					esc_html__( 'No terms created yet.', 'scheduled-posts-showcase' )
				);
				continue;
			}

			self::render_picker(
				array(
					'name'        => self::OPTION_NAME . '[taxonomy_terms][' . $taxonomy . '][]',
					'items'       => $terms,
					'selected'    => isset( $saved[ $taxonomy ] ) ? $saved[ $taxonomy ] : array(),
					'item_class'  => 'sps-term-checkbox',
					'all_name'    => self::OPTION_NAME . '[taxonomy_all][' . $taxonomy . ']',
					'all_checked' => spscase_is_taxonomy_all( $settings, $taxonomy ),
					/* translators: %s: taxonomy name, for example Categories. */
					'all_label'   => sprintf( __( 'Any %s', 'scheduled-posts-showcase' ), spscase_get_taxonomy_singular( $taxonomy, $data['label'] ) ),
					'all_note'    => __( 'This taxonomy does not filter, so terms created later are covered too. Untick it to list only certain terms.', 'scheduled-posts-showcase' ),
					'legend'      => $data['label'],
					'class'       => 'sps-taxonomy-filter',
					'post_types'  => implode( ',', $data['post_types'] ),
				)
			);
		}
		?>

		<fieldset class="sps-tax-mode">
			<legend><?php esc_html_e( 'With the terms checked above:', 'scheduled-posts-showcase' ); ?></legend>
			<label>
				<input
					type="radio"
					name="<?php echo esc_attr( self::OPTION_NAME ); ?>[tax_mode]"
					value="include"
					<?php checked( $settings['tax_mode'], 'include' ); ?>
				>
				<?php esc_html_e( 'Show only the posts in those terms', 'scheduled-posts-showcase' ); ?>
			</label>
			<label>
				<input
					type="radio"
					name="<?php echo esc_attr( self::OPTION_NAME ); ?>[tax_mode]"
					value="exclude"
					<?php checked( $settings['tax_mode'], 'exclude' ); ?>
				>
				<?php esc_html_e( 'Hide the posts in those terms', 'scheduled-posts-showcase' ); ?>
			</label>
		</fieldset>

		<p class="description">
			<?php esc_html_e( 'Within one taxonomy any ticked term matches; when you tick terms of different taxonomies, a post has to match all of them.', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}

	/**
	 * Render authors field.
	 *
	 * @return void
	 */
	public static function render_authors_field() {
		$settings = spscase_get_settings();
		$authors  = spscase_get_author_options();

		if ( empty( $authors ) ) {
			echo '<p class="description">' . esc_html__( 'No authors available.', 'scheduled-posts-showcase' ) . '</p>';
			return;
		}

		self::render_picker(
			array(
				'name'          => self::OPTION_NAME . '[authors][]',
				'items'         => $authors,
				'selected'      => $settings['authors'],
				'all_name'      => self::OPTION_NAME . '[authors_all]',
				'all_checked'   => spscase_is_authors_all( $settings ),
				'all_label'     => __( 'Any author', 'scheduled-posts-showcase' ),
				'all_note'      => __( 'Authors do not filter, so users added later are covered too. Untick it to list only certain authors.', 'scheduled-posts-showcase' ),
				'legend'        => __( 'Authors', 'scheduled-posts-showcase' ),
				'legend_hidden' => true,
				'class'         => 'sps-authors-filter',
			)
		);
		?>
		<p class="description">
			<?php esc_html_e( 'Only the posts written by the authors you tick are listed.', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}

	/**
	 * Render heading field.
	 *
	 * @return void
	 */
	public static function render_heading_field() {
		$settings = spscase_get_settings();
		?>
		<input
			type="text"
			id="spscase_heading"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[heading]"
			value="<?php echo esc_attr( $settings['heading'] ); ?>"
			class="regular-text"
		>
		<p class="description">
			<?php esc_html_e( 'Leave empty to hide the heading.', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}

	/**
	 * Render heading tag field.
	 *
	 * @return void
	 */
	public static function render_heading_tag_field() {
		$settings     = spscase_get_settings();
		$heading_tags = spscase_get_heading_tags();
		?>
		<select
			id="spscase_heading_tag"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[heading_tag]"
		>
			<?php foreach ( $heading_tags as $tag => $label ) : ?>
				<option value="<?php echo esc_attr( $tag ); ?>" <?php selected( $settings['heading_tag'], $tag ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Render list style field.
	 *
	 * @return void
	 */
	public static function render_list_style_field() {
		$settings = spscase_get_settings();
		?>
		<select
			id="spscase_list_style"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[list_style]"
		>
			<option value="theme" <?php selected( $settings['list_style'], 'theme' ); ?>>
				<?php esc_html_e( 'Theme default', 'scheduled-posts-showcase' ); ?>
			</option>
			<option value="dashicon" <?php selected( $settings['list_style'], 'dashicon' ); ?>>
				<?php esc_html_e( 'Dashicon', 'scheduled-posts-showcase' ); ?>
			</option>
			<option value="none" <?php selected( $settings['list_style'], 'none' ); ?>>
				<?php esc_html_e( 'None', 'scheduled-posts-showcase' ); ?>
			</option>
		</select>
		<?php
	}

	/**
	 * Render icon field.
	 *
	 * @return void
	 */
	public static function render_icon_field() {
		$settings = spscase_get_settings();
		$icons    = spscase_get_available_icons();
		?>
		<div class="sps-conditional-field" data-depends-on="spscase_list_style" data-depends-value="dashicon">
			<div class="sps-icon-selector">
				<?php foreach ( $icons as $icon ) : ?>
					<label class="sps-icon-option">
						<input
							type="radio"
							name="<?php echo esc_attr( self::OPTION_NAME ); ?>[icon]"
							value="<?php echo esc_attr( $icon ); ?>"
							<?php checked( $settings['icon'], $icon ); ?>
						>
						<span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
					</label>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render container style field.
	 *
	 * @return void
	 */
	public static function render_container_style_field() {
		$settings = spscase_get_settings();
		?>
		<select
			id="spscase_container_style"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[container_style]"
		>
			<option value="card" <?php selected( $settings['container_style'], 'card' ); ?>>
				<?php esc_html_e( 'Card', 'scheduled-posts-showcase' ); ?>
			</option>
			<option value="minimal" <?php selected( $settings['container_style'], 'minimal' ); ?>>
				<?php esc_html_e( 'Minimal', 'scheduled-posts-showcase' ); ?>
			</option>
		</select>
		<p class="description">
			<?php esc_html_e( 'Card adds a subtle border and background. Minimal blends with the theme.', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}

	/**
	 * Render accent color field.
	 *
	 * @return void
	 */
	public static function render_accent_color_field() {
		$settings = spscase_get_settings();
		?>
		<input
			type="text"
			id="spscase_accent_color"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[accent_color]"
			value="<?php echo esc_attr( $settings['accent_color'] ); ?>"
			class="sps-color-picker"
			data-default-color="#0073aa"
		>
		<p class="description">
			<?php esc_html_e( 'Used for card border, icons, and heading accent.', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}

	/**
	 * Render custom CSS class field.
	 *
	 * @return void
	 */
	public static function render_custom_class_field() {
		$settings = spscase_get_settings();
		?>
		<input
			type="text"
			id="spscase_custom_class"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[custom_class]"
			value="<?php echo esc_attr( $settings['custom_class'] ); ?>"
			class="regular-text"
			placeholder="e.g. highlight my-cta"
		>
		<p class="description">
			<?php esc_html_e( 'Adds these CSS classes to the main container of every instance (widget, block, shortcode), so you can target it from your own stylesheet. This only adds the class names: you still need to write the CSS yourself (Appearance > Customize > Additional CSS, or your theme).', 'scheduled-posts-showcase' ); ?>
		</p>
		<p class="description">
			<?php esc_html_e( 'Space-separated. Each instance can add more classes of its own on top of these.', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}

	/**
	 * Render visibility field.
	 *
	 * @return void
	 */
	public static function render_visibility_field() {
		$settings = spscase_get_settings();
		?>
		<select
			id="spscase_visibility"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[visibility]"
		>
			<option value="public" <?php selected( $settings['visibility'], 'public' ); ?>>
				<?php esc_html_e( 'Everyone', 'scheduled-posts-showcase' ); ?>
			</option>
			<option value="logged_in" <?php selected( $settings['visibility'], 'logged_in' ); ?>>
				<?php esc_html_e( 'Logged-in users only', 'scheduled-posts-showcase' ); ?>
			</option>
			<option value="edit_posts" <?php selected( $settings['visibility'], 'edit_posts' ); ?>>
				<?php esc_html_e( 'Editors and administrators', 'scheduled-posts-showcase' ); ?>
			</option>
		</select>
		<p class="description">
			<?php esc_html_e( 'This also affects the REST API endpoint.', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}

	/**
	 * Render footer field.
	 *
	 * @return void
	 */
	public static function render_footer_field() {
		$settings = spscase_get_settings();
		?>
		<textarea
			id="spscase_footer"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[footer]"
			rows="4"
			class="large-text"
		><?php echo esc_textarea( $settings['footer'] ); ?></textarea>
		<p class="description">
			<?php
			printf(
				/* translators: %s: allowed HTML tags */
				esc_html__( 'Add a call to action below the posts list. Allowed tags: %s', 'scheduled-posts-showcase' ),
				'<code>&lt;a&gt;</code>, <code>&lt;strong&gt;</code>, <code>&lt;em&gt;</code>, <code>&lt;br&gt;</code>, <code>&lt;span&gt;</code>, <code>&lt;p&gt;</code>'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Render no posts message field.
	 *
	 * @return void
	 */
	public static function render_no_posts_message_field() {
		$settings = spscase_get_settings();
		?>
		<input
			type="text"
			id="spscase_no_posts_message"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[no_posts_message]"
			value="<?php echo esc_attr( $settings['no_posts_message'] ); ?>"
			class="regular-text"
		>
		<p class="description">
			<?php esc_html_e( 'Message shown when there are no scheduled posts.', 'scheduled-posts-showcase' ); ?>
		</p>
		<?php
	}
}
