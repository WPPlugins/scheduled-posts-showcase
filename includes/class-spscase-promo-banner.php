<?php
/**
 * Scheduled Posts Showcase Promotional Banner
 *
 * Promotional banner for Scheduled Posts Showcase plugin.
 * Follows AyudaWP promo banner guide.
 *
 * @package Scheduled_Posts_Showcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SPSCASE_Promo_Banner class.
 *
 * Displays three random AyudaWP services in the settings sidebar.
 * Uses vertical (sidebar) layout.
 */
class SPSCASE_Promo_Banner {

	/**
	 * Number of service cards shown.
	 *
	 * @var int
	 */
	const CARDS = 3;

	/**
	 * Get services catalog.
	 *
	 * @return array
	 */
	private static function get_services_catalog() {
		return array(
			'maintenance' => array(
				'icon'        => 'dashicons-admin-tools',
				'title'       => __( 'Need help with your website?', 'scheduled-posts-showcase' ),
				'description' => __( 'Professional WordPress maintenance: security monitoring, regular backups, performance optimization, and priority support.', 'scheduled-posts-showcase' ),
				'button'      => __( 'Learn more', 'scheduled-posts-showcase' ),
				/* translators: Maintenance service URL. Change this URL in translations to use a localized landing page. */
				'url'         => __( 'https://mantenimiento.ayudawp.com/en/', 'scheduled-posts-showcase' ),
			),
			'consultancy' => array(
				'icon'        => 'dashicons-businessman',
				'title'       => __( 'WordPress consultancy', 'scheduled-posts-showcase' ),
				'description' => __( 'One-on-one online sessions to solve your WordPress doubts, get expert advice, and make better decisions for your project.', 'scheduled-posts-showcase' ),
				'button'      => __( 'Book a session', 'scheduled-posts-showcase' ),
				'url'         => 'https://servicios.ayudawp.com/producto/consultoria-online-wordpress/',
			),
			'hacked'      => array(
				'icon'        => 'dashicons-sos',
				'title'       => __( 'Hacked website?', 'scheduled-posts-showcase' ),
				'description' => __( 'Fast recovery service for compromised WordPress sites. We clean malware, fix vulnerabilities, and restore your site security.', 'scheduled-posts-showcase' ),
				'button'      => __( 'Get help now', 'scheduled-posts-showcase' ),
				'url'         => 'https://servicios.ayudawp.com/producto/wordpress-hackeado/',
			),
			'development' => array(
				'icon'        => 'dashicons-editor-code',
				'title'       => __( 'Custom development', 'scheduled-posts-showcase' ),
				'description' => __( 'Need a custom plugin, theme modifications, or specific functionality? We build tailored WordPress solutions for your needs.', 'scheduled-posts-showcase' ),
				'button'      => __( 'Request a quote', 'scheduled-posts-showcase' ),
				'url'         => 'https://servicios.ayudawp.com/producto/desarrollo-wordpress/',
			),
			'hosting'     => array(
				'icon'        => 'dashicons-cloud-saved',
				'title'       => __( 'Hosting built for WordPress', 'scheduled-posts-showcase' ),
				'description' => __( 'Google Cloud servers, automatic geo-located daily backups, and 24/7 expert support. Speed, security, and migration tools included.', 'scheduled-posts-showcase' ),
				'button'      => __( 'Learn more', 'scheduled-posts-showcase' ),
				/* translators: SiteGround affiliate URL. Change this URL in translations to use a localized landing page. */
				'url'         => __( 'https://stgrnd.co/telladowpbox', 'scheduled-posts-showcase' ),
			),
			'plugins'     => array(
				'icon'        => 'dashicons-admin-plugins',
				'title'       => __( 'Premium WordPress plugins', 'scheduled-posts-showcase' ),
				'description' => __( 'Focused plugins for WordPress and WooCommerce, each solving one problem well. No bloated suites, no upsell nags, no telemetry.', 'scheduled-posts-showcase' ),
				'button'      => __( 'Browse plugins', 'scheduled-posts-showcase' ),
				/* translators: Premium plugins store URL. Change this URL in translations to use a localized landing page. */
				'url'         => __( 'https://plugins.ayudawp.com/en/', 'scheduled-posts-showcase' ),
			),
		);
	}

	/**
	 * Get random services from the catalog.
	 *
	 * @param int $count Number of services to return.
	 * @return array
	 */
	private static function get_random_services( $count = self::CARDS ) {
		$services = self::get_services_catalog();

		$random_keys = array_rand( $services, min( $count, count( $services ) ) );

		if ( ! is_array( $random_keys ) ) {
			$random_keys = array( $random_keys );
		}

		$result = array();
		foreach ( $random_keys as $key ) {
			$result[ $key ] = $services[ $key ];
		}

		return $result;
	}

	/**
	 * Render the promotional banner (vertical/sidebar layout).
	 *
	 * @return void
	 */
	public static function render() {
		foreach ( self::get_random_services( self::CARDS ) as $service ) {
			?>
			<div class="sps-sidebar-widget sps-promo-widget">
				<span class="dashicons <?php echo esc_attr( $service['icon'] ); ?>"></span>
				<h3><?php echo esc_html( $service['title'] ); ?></h3>
				<p><?php echo esc_html( $service['description'] ); ?></p>
				<a href="<?php echo esc_url( $service['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
					<?php echo esc_html( $service['button'] ); ?>
				</a>
			</div>
			<?php
		}
	}
}
