<?php
/**
 * Plugin Name:       QuerySEO – Pillar Pages, Clusters & Internal Links
 * Description:       Maps your site into pillar pages, clusters and listings, and warns you when two pages compete for the same search. It only shows links to administrators until you publish them.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Paco Carbonell
 * Author URI:        https://querypress.es/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       queryseo
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QUERYSEO_VERSION', '1.0.0' );
define( 'QUERYSEO_FILE', __FILE__ );
define( 'QUERYSEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'QUERYSEO_URL', plugin_dir_url( __FILE__ ) );

require_once QUERYSEO_DIR . 'includes/class-queryseo-settings.php';
require_once QUERYSEO_DIR . 'includes/class-queryseo-text.php';
require_once QUERYSEO_DIR . 'includes/class-queryseo-analyzer.php';
require_once QUERYSEO_DIR . 'includes/class-queryseo-frontend.php';
require_once QUERYSEO_DIR . 'includes/class-queryseo-hubs.php';
require_once QUERYSEO_DIR . 'includes/class-queryseo-schema.php';

QuerySEO_Frontend::init();
QuerySEO_Hubs::init();
QuerySEO_Schema::init();

if ( is_admin() ) {
	require_once QUERYSEO_DIR . 'includes/class-queryseo-admin.php';
	require_once QUERYSEO_DIR . 'includes/class-queryseo-review.php';
	require_once QUERYSEO_DIR . 'includes/class-queryseo-family.php';
	QuerySEO_Admin::init();
	QuerySEO_Review::init();
	QuerySEO_Family::init();
}

/**
 * Fires when QuerySEO is loaded (add-ons start here).
 */
do_action( 'queryseo_loaded' );

/**
 * Activation: store the version. Version 0.1 creates nothing else.
 */
function queryseo_activate() {
	update_option( 'queryseo_version', QUERYSEO_VERSION, false );
	update_option( 'queryseo_flush', 1, false );
}
register_activation_hook( __FILE__, 'queryseo_activate' );

add_action( 'queryseo_daily', array( 'QuerySEO_Analyzer', 'run_all' ) );
add_action( 'queryseo_daily_continue', array( 'QuerySEO_Analyzer', 'continue_scan' ) );

/**
 * Deactivation: stop the daily update and forget the directory addresses. Nothing else is touched.
 */
function queryseo_deactivate() {
	wp_clear_scheduled_hook( 'queryseo_daily' );
	wp_clear_scheduled_hook( 'queryseo_daily_continue' );
	flush_rewrite_rules( false );
}
register_deactivation_hook( __FILE__, 'queryseo_deactivate' );
