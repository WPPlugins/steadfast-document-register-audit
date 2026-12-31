<?php
/**
 * Plugin Name:       Steadfast Document Register Audit
 * Plugin URI:        https://plugins.getpermitpack.com/document-register-audit
 * Description:       Audits the documents in your media library: finds likely duplicates and old versions, documents not linked from any page, and exports a CSV report. Read-only — nothing is deleted.
 * Version:           1.0.0
 * Author:            Steadfast Plugins
 * Author URI:        https://plugins.getpermitpack.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       steadfast-document-register-audit
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package SteadfastDocumentRegisterAudit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STDRA_VERSION', '1.0.0' );
define( 'STDRA_PLUGIN_FILE', __FILE__ );
define( 'STDRA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once STDRA_PLUGIN_DIR . 'includes/class-stdra-scanner.php';
require_once STDRA_PLUGIN_DIR . 'includes/class-stdra-changelog.php';
require_once STDRA_PLUGIN_DIR . 'includes/class-stdra-admin.php';

/**
 * Boot the plugin once all plugins are loaded.
 */
function stdra_init() {
	STDRA_Admin::instance();
}
add_action( 'plugins_loaded', 'stdra_init' );
