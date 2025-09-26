<?php
/**
 * Main plugin class.
 *
 * This class serves as the entry point for the WFPFrontendPosting plugin. It initializes
 * and manages all plugin functionalities.
 *
 * @package WFPFrontendPosting
 * @subpackage WFPFrontendPosting\Includes
 * @since 1.0
 */

namespace WFPFrontendPosting\Includes;

if ( ! class_exists( 'Plugin' ) ) {
	/**
	 * Class Plugin
	 * Hold the entire plugin function.
	 *
	 * @since 1.0
	 */
	final class Plugin {

		/**
		 * Minimum PHP version required
		 *
		 * @var string
		 */
		private $min_php = '7.4';

		/**
		 * Self Instance
		 *
		 * @var Plugin
		 */
		private static $instance = null;

		/**
		 * Hold Various instance
		 *
		 * @var array
		 */
		private $container = array();

		/**
		 * Constructor Magic Method.
		 *
		 * Sets up all appropriate hooks and actions
		 * within this plugin.
		 *
		 * @uses register_activation_hook()
		 * @uses register_deactivation_hook()
		 */
		private function __construct() {
			$this->load_files();

			register_activation_hook( __FILE__, array( $this, 'activate' ) );
			register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );
		}

		/**
		 * Activation
		 *
		 * After aftive plugin redirect here.
		 */
		public function activate() {
			if ( ! $this->is_supported_php() ) {
				deactivate_plugins( basename( __FILE__ ) );

				wp_die(
					'<p>' .
						sprintf(
							// translators: %1$s will replace with the PHP version.
							esc_attr__(
								'This plugin can not be activated because it requires at least PHP version %1$s. ',
								'wfp-frontend-posting'
							),
							esc_html( $this->min_php )
						)
						. '</p> <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">'
						. esc_attr__( 'Back', 'wfp-frontend-posting' ) . '</a>'
				);
			}
		}

		/**
		 * Placeholder for deactivation
		 *
		 * Nothing called for now.
		 */
		public function deactivate() {
		}

		/**
		 * Initializes the Plugin() class.
		 *
		 * Checks for an existing Plugin() instance
		 * and if it doesn't find one, creates it.
		 *
		 * @since 1.0
		 *
		 * @return Plugin|bool
		 */
		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new Plugin();

				add_action( 'plugins_loaded', array( self::$instance, 'init_plugin' ) );
			}

			return self::$instance;
		}

		/**
		 * Check PHP version is supported or not.
		 *
		 * @return bool
		 */
		public function is_supported_php() {
			if ( version_compare( PHP_VERSION, $this->min_php, '<=' ) ) {
				return false;
			}

			return true;
		}

		/**
		 * Magic getter to bypass referencing plugin.
		 *
		 * Retrieves a property from the container if it exists, otherwise falls back to the object's own properties.
		 *
		 * @param string $prop The name of the property to retrieve.
		 *
		 * @since 1.0
		 *
		 * @return mixed The value of the property, or null if not found.
		 */
		public function __get( $prop ) {
			if ( array_key_exists( $prop, $this->container ) ) {
				return $this->container[ $prop ];
			}

			return $this->{$prop};
		}

		/**
		 * Magic isset to bypass referencing plugin.
		 *
		 * Checks if a property exists in the object or the container.
		 *
		 * @param string $prop The name of the property to check.
		 *
		 * @since 1.0
		 *
		 * @return bool True if the property exists in the object or container, false otherwise.
		 */
		public function __isset( $prop ) {
			return isset( $this->{$prop} ) || isset( $this->container[ $prop ] );
		}


		/**
		 * Load the plugin after all plugis are loaded.
		 *
		 * @since 1.0
		 *
		 * @return void
		 */
		public function init_plugin() {

			// init classes.
			add_action( 'init', array( $this, 'init_hooks' ) );

			// Localize our plugin.
			add_action( 'init', array( $this, 'localization_setup' ) );
		}

		/**
		 * Initialize plugin for localization.
		 *
		 * @uses load_plugin_textdomain()
		 */
		public function localization_setup() {
			load_plugin_textdomain( 'wfp-frontend-posting', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
		}

		/**
		 * Load required files.
		 *
		 * @return void
		 */
		public function load_files() {
			require WFP_PATH . '/includes/class-assets.php';
			require WFP_PATH . '/includes/class-shortcode.php';
			require WFP_PATH . '/includes/class-ajax.php';
		}

		/**
		 * Initialize required classes.
		 *
		 * @return void
		 */
		public function init_hooks() {

			// Conditionally load classes based on the request type.
			if ( $this->is_request( 'frontend' ) ) {
				// Load plugin assets.
				$this->container['assets'] = new Assets();

				// Load shortcode class for frontend requests.
				$this->container['shortcode'] = new Shortcode();
			}

			// Load ajax handler class for AJAX requests.
			if ( $this->is_request( 'ajax' ) ) {
				$this->container['ajax'] = new Ajax();
			}
		}

		/**
		 * Request Type.
		 *
		 * Determines the type of the current request.
		 *
		 * @param string $type The type of request ('admin', 'ajax', 'cron', 'frontend').
		 * @return boolean True if the current request matches the given type, false otherwise.
		 */
		private function is_request( $type ) {
			switch ( $type ) {
				case 'admin':
					return is_admin();

				case 'ajax':
					return defined( 'DOING_AJAX' );

				case 'cron':
					return defined( 'DOING_CRON' );

				case 'frontend':
					return ( ! is_admin() || defined( 'DOING_AJAX' ) ) && ! defined( 'DOING_CRON' );

				default:
					return false;
			}
		}
	}
}
