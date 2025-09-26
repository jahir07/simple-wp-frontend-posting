<?php
/**
 * Plugin Name: WFP Frontend Posting
 * Plugin URI: https://xstheme.com
 * Description: WFP Frontend Posting is a plugin for user who wants to publish posts from frontend.
 * Version: 1.0
 * Author: Jahirul Islam Mamun
 * Author URI: https://xstheme.com
 * License: GPLv2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wfp-frontend-posting
 * Domain Path: /languages
 *
 * @package WFPFrontendPosting
 */

// don't call the file directly.
defined( 'ABSPATH' ) || die( 'No direct access!' );

define( 'WFP_VERSION', '1.0' );
define( 'WFP_FILE', __FILE__ );
define( 'WFP_PATH', dirname( WFP_FILE ) );
define( 'WFP_URL', plugins_url( '', WFP_FILE ) );
define( 'WFP_ASSETS', WFP_URL . '/assets' );

require WFP_PATH . '/includes/class-plugin.php';

use WFPFrontendPosting\Includes\Plugin;

if ( ! function_exists( 'wfp_frontend_posting' ) ) {
	/**
	 * Returns instanse of the plugin class.
	 *
	 * @since  1.0
	 * @return object
	 */
	function wfp_frontend_posting() {
		return Plugin::instance();
	}
}
// lets kickout.
wfp_frontend_posting();
