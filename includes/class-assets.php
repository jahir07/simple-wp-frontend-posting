<?php
/**
 * Handles plugin assets.
 *
 * This class is responsible for managing the assets (e.g., stylesheets, JavaScript files)
 * used by the WFPFrontendPosting plugin.
 *
 * @package WFPFrontendPosting
 * @subpackage WFPFrontendPosting\Includes
 * @since 1.0
 */

namespace WFPFrontendPosting\Includes;

/**
 * The assets handler for WFPFrontendPosting. All styles and scripts should be registered here first
 * and then enqueued from the related pages.
 *
 * @since 1.0
 */
class Assets {


	/**
	 * Constructor.
	 *
	 * Initialize the Assets functionality by registering the enqueue's actions
	 * and hooks required for the plugin.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'scripts_register' ), 5 );
	}

	/**
	 * Register all the css and js files here.
	 *
	 * @since 1.0
	 *
	 * @return void
	 */
	public function scripts_register() {
		$this->register_styles( $this->get_styles() );
		$this->register_scripts( $this->get_scripts() );

		// localize script.
		wp_localize_script(
			'wfp-frontend-posting',
			'wfp',
			array(
				'ajax_url'    => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'wfp_nonce' ),
				'form_valid'  => esc_html__( 'This field is required', 'wfp-frontend-posting' ),
				'media_title' => esc_html__( 'Select or Upload Featured Image', 'wfp-frontend-posting' ),
				'media_btn'   => esc_html__( 'Select', 'wfp-frontend-posting' ),
			)
		);
	}

	/**
	 * Register styles.
	 *
	 * @param  array $styles style deps.
	 *
	 * @return void
	 */
	public function register_styles( $styles ) {
		foreach ( $styles as $handle => $style ) {
			$deps = isset( $style['deps'] ) ? $style['deps'] : false;

			wp_register_style( $handle, $style['src'], $deps, WFP_VERSION );
		}
	}

	/**
	 * Register scripts.
	 *
	 * @param  array $scripts style deps.
	 *
	 * @return void
	 */
	private function register_scripts( $scripts ) {
		foreach ( $scripts as $handle => $script ) {
			$deps      = isset( $script['deps'] ) ? $script['deps'] : false;
			$in_footer = isset( $script['in_footer'] ) ? $script['in_footer'] : false;
			$version   = isset( $script['version'] ) ? $script['version'] : WFP_VERSION;

			wp_register_script( $handle, $script['src'], $deps, $version, $in_footer );
		}
	}

	/**
	 * Get frontend registered styles.
	 *
	 * @return array
	 */
	public function get_styles() {
		$styles = array(
			'wfp-frontend-posting' => array(
				'src' => WFP_ASSETS . '/css/style.css',
			),
		);

		return $styles;
	}

	/**
	 * Get all frontend registered scripts.
	 *
	 * @return array
	 */
	public function get_scripts() {
		$scripts = array(
			'wfp-frontend-posting' => array(
				'src'       => WFP_ASSETS . '/js/main.js',
				'deps'      => array( 'jquery' ), // dependency.
				'version'   => WFP_VERSION,
				'in_footer' => true,
			),
		);

		return $scripts;
	}
}
