<?php
/**
 * Plugin Name:       Paco Live Search & Directory
 * Plugin URI:        https://querypress.es
 * Description:       Build searchable directories, catalogs and listings with your own fields, live search and filters, and turn your records and posts into short videos.
 * Version:           1.7.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Paco Carbonell
 * Author URI:        https://profiles.wordpress.org/pacocarbonell/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       paco-live-search
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QUERYPRESS_VERSION', '1.7.1' );
define( 'QUERYPRESS_FILE', __FILE__ );
define( 'QUERYPRESS_PATH', plugin_dir_path( __FILE__ ) );
define( 'QUERYPRESS_URL', plugin_dir_url( __FILE__ ) );

require_once QUERYPRESS_PATH . 'includes/class-qp-plugin.php';
require_once QUERYPRESS_PATH . 'includes/class-qp-index.php';
require_once QUERYPRESS_PATH . 'includes/class-qp-search.php';
require_once QUERYPRESS_PATH . 'includes/class-qp-field-types.php';
require_once QUERYPRESS_PATH . 'includes/class-qp-block.php';
require_once QUERYPRESS_PATH . 'includes/class-qp-seo-vars.php';
require_once QUERYPRESS_PATH . 'includes/class-qp-seo-meta.php';
require_once QUERYPRESS_PATH . 'includes/class-qp-seo-samples.php';
require_once QUERYPRESS_PATH . 'public/class-qp-shortcode.php';
require_once QUERYPRESS_PATH . 'public/class-qp-single.php';

if ( is_admin() ) {
	require_once QUERYPRESS_PATH . 'admin/class-qp-admin.php';
	require_once QUERYPRESS_PATH . 'admin/class-qp-metaboxes.php';
	require_once QUERYPRESS_PATH . 'admin/class-qp-index-admin.php';
	require_once QUERYPRESS_PATH . 'admin/class-qp-review.php';
	require_once QUERYPRESS_PATH . 'admin/class-qp-setup.php';
	require_once QUERYPRESS_PATH . 'admin/class-qp-family.php';
	require_once QUERYPRESS_PATH . 'admin/class-qp-video.php';
}

register_activation_hook( QUERYPRESS_FILE, array( 'QueryPress_Plugin', 'activate' ) );
register_deactivation_hook( QUERYPRESS_FILE, array( 'QueryPress_Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'QueryPress_Plugin', 'init' ) );
add_action( 'plugins_loaded', array( 'QueryPress_Index', 'init' ) );
add_action( 'plugins_loaded', array( 'QueryPress_Search', 'init' ) );
add_action( 'plugins_loaded', array( 'QueryPress_Field_Types', 'init' ) );
add_action( 'plugins_loaded', array( 'QueryPress_Block', 'init' ) );
add_action( 'plugins_loaded', array( 'QueryPress_SEO_Vars', 'init' ) );
add_action( 'plugins_loaded', array( 'QueryPress_SEO_Meta', 'init' ), 20 );
add_action( 'plugins_loaded', array( 'QueryPress_SEO_Samples', 'init' ) );
add_action( 'plugins_loaded', array( 'QueryPress_Single', 'init' ) );

if ( is_admin() ) {
	add_action( 'plugins_loaded', array( 'QueryPress_Index_Admin', 'init' ) );
	add_action( 'plugins_loaded', array( 'QueryPress_Review', 'init' ) );
	add_action( 'plugins_loaded', array( 'QueryPress_Setup', 'init' ) );
	add_action( 'plugins_loaded', array( 'QueryPress_Family', 'init' ) );
	add_action( 'plugins_loaded', array( 'QueryPress_Video', 'init' ) );
}
