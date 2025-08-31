<?php
/**
 * Plugin Name: AI Site RAG
 * Description: Scrape your WordPress site's content and answer user questions using only that content via Retrieval-Augmented Generation.
 * Version: 1.0.0
 * Author: Your Company
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-site-rag
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AISITERAG_VERSION', '1.0.0' );
define( 'AISITERAG_PLUGIN_FILE', __FILE__ );
define( 'AISITERAG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AISITERAG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Includes
require_once AISITERAG_PLUGIN_DIR . 'includes/class-activator.php';
require_once AISITERAG_PLUGIN_DIR . 'includes/class-deactivator.php';
require_once AISITERAG_PLUGIN_DIR . 'includes/class-uninstaller.php';
require_once AISITERAG_PLUGIN_DIR . 'includes/class-plugin.php';

// Hooks
register_activation_hook( __FILE__, [ 'AISiteRAG_Activator', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'AISiteRAG_Deactivator', 'deactivate' ] );
register_uninstall_hook( __FILE__, [ 'AISiteRAG_Uninstaller', 'uninstall' ] );

// Bootstrap
add_action( 'plugins_loaded', static function () {
	// Load text domain for i18n
	load_plugin_textdomain( 'ai-site-rag', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	// Initialize the plugin core
	AISiteRAG_Plugin::instance()->init();
} );

