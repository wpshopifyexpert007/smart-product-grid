<?php
/**
 * Plugin Name: Smart Product Grid
 * Plugin URI: https://example.com/smart-product-grid
 * Description: Advanced product grid with filters, AJAX loading, and wishlist functionality.
 * Version: 1.0.0
 * Author: WP Developer
 * Author URI: https://example.com
 * Text Domain: smart-product-grid
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SPG_VERSION', '1.0.0');
define('SPG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SPG_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SPG_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Include required files
require_once SPG_PLUGIN_DIR . 'includes/class-smart-product-grid.php';
require_once SPG_PLUGIN_DIR . 'includes/class-smart-product-grid-shortcode.php';
require_once SPG_PLUGIN_DIR . 'includes/class-smart-product-grid-wishlist.php';
require_once SPG_PLUGIN_DIR . 'admin/class-smart-product-grid-admin.php';

// Initialize the plugin
function smart_product_grid_init() {
    // Load text domain for translations
    load_plugin_textdomain('smart-product-grid', false, dirname(SPG_PLUGIN_BASENAME) . '/languages');
    
    // Initialize main plugin class
    $smart_product_grid = new Smart_Product_Grid();
}
add_action('plugins_loaded', 'smart_product_grid_init');

// Register activation hook
register_activation_hook(__FILE__, 'smart_product_grid_activate');
function smart_product_grid_activate() {
    // Create wishlist table in database
    global $wpdb;
    $table_name = $wpdb->prefix . 'spg_wishlist';
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        product_id bigint(20) NOT NULL,
        date_added datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id),
        KEY user_id (user_id),
        KEY product_id (product_id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Register deactivation hook
register_deactivation_hook(__FILE__, 'smart_product_grid_deactivate');
function smart_product_grid_deactivate() {
    // Cleanup if needed
}

// Register uninstall hook
register_uninstall_hook(__FILE__, 'smart_product_grid_uninstall');
function smart_product_grid_uninstall() {
    // Remove wishlist table from database
    global $wpdb;
    $table_name = $wpdb->prefix . 'spg_wishlist';
    $wpdb->query("DROP TABLE IF EXISTS $table_name");
    
    // Remove plugin options
    delete_option('smart_product_grid_settings');
}