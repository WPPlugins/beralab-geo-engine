<?php
/**
 * Plugin Name:       BeraLab GEO Engine - Generative Engine Optimization & Structured Data
 * Plugin URI:        https://beralabs.it/beralab-geo-engine/
 * Description:       Optimize your WordPress site for AI search engines (ChatGPT Search, Perplexity AI, Claude, Google Gemini) with semantic JSON-LD Knowledge Graphs and dynamic llms.txt endpoints.
 * Version:           1.0.5
 * Author:            BeraLab
 * Author URI:        https://beralabs.it
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       beralab-geo-engine
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package           BeraLabGeoEngine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define Plugin Constants.
define( 'BERALAB_GEO_ENGINE_VERSION', '1.0.5' );
define( 'BERALAB_GEO_ENGINE_FILE', __FILE__ );
define( 'BERALAB_GEO_ENGINE_PATH', plugin_dir_path( __FILE__ ) );
define( 'BERALAB_GEO_ENGINE_URL', plugin_dir_url( __FILE__ ) );

// Load PSR-4 Autoloader.
require_once BERALAB_GEO_ENGINE_PATH . 'includes/class-autoloader.php';
\BeraLabGeoEngine\Autoloader::register();

// Register Activation & Deactivation Hooks.
register_activation_hook( __FILE__, array( '\BeraLabGeoEngine\Core', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\BeraLabGeoEngine\Core', 'deactivate' ) );

/**
 * Bootstrap the plugin core.
 *
 * @return \BeraLabGeoEngine\Core
 */
function beralab_geo_engine_init() {
	return \BeraLabGeoEngine\Core::get_instance();
}

add_action( 'plugins_loaded', 'beralab_geo_engine_init' );
