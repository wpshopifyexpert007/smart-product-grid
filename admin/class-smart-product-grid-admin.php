<?php
/**
 * Smart Product Grid Admin Class
 * 
 * Handles all admin functionality including settings registration and validation
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Smart_Product_Grid_Admin {
    
    /**
     * Constructor
     */
    public function __construct() {
        // Register settings
        add_action('admin_init', array($this, 'register_settings'));
        
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Enqueue admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }
    
    /**
     * Register plugin settings
     */
    public function register_settings() {
        register_setting(
            'smart_product_grid_settings_group',
            'smart_product_grid_settings',
            array($this, 'validate_settings')
        );
    }
    
    /**
     * Validate settings before saving
     * 
     * @param array $input The settings input array
     * @return array Validated settings
     */
    public function validate_settings($input) {
        $output = array();
        
        // Default columns (1-5)
        $output['default_columns'] = isset($input['default_columns']) ? 
            intval($input['default_columns']) : 3;
        
        if ($output['default_columns'] < 1 || $output['default_columns'] > 5) {
            $output['default_columns'] = 3;
        }
        
        // Products per page (1-100)
        $output['default_per_page'] = isset($input['default_per_page']) ? 
            intval($input['default_per_page']) : 12;
        
        if ($output['default_per_page'] < 1 || $output['default_per_page'] > 100) {
            $output['default_per_page'] = 12;
        }
        
        // Default sorting
        $valid_sorting = array(
            'date-DESC', 'date-ASC', 'price-ASC', 'price-DESC', 
            'title-ASC', 'title-DESC', 'popularity-DESC', 'rating-DESC'
        );
        
        $output['default_orderby'] = isset($input['default_orderby']) && in_array($input['default_orderby'], $valid_sorting) ? 
            $input['default_orderby'] : 'date-DESC';
        
        // Enable/disable options
        $output['enable_filters'] = isset($input['enable_filters']) && $input['enable_filters'] === 'yes' ? 
            'yes' : 'no';
        
        $output['enable_ajax_load'] = isset($input['enable_ajax_load']) && $input['enable_ajax_load'] === 'yes' ? 
            'yes' : 'no';
        
        $output['enable_wishlist'] = isset($input['enable_wishlist']) && $input['enable_wishlist'] === 'yes' ? 
            'yes' : 'no';
        
        // Product image size
        $image_sizes = get_intermediate_image_sizes();
        $output['product_image_size'] = isset($input['product_image_size']) && in_array($input['product_image_size'], $image_sizes) ? 
            $input['product_image_size'] : 'woocommerce_thumbnail';
        
        // Grid gap (0-100px)
        $output['grid_gap'] = isset($input['grid_gap']) ? 
            intval($input['grid_gap']) : 30;
        
        if ($output['grid_gap'] < 0 || $output['grid_gap'] > 100) {
            $output['grid_gap'] = 30;
        }
        
        // Colors
        $output['primary_color'] = isset($input['primary_color']) && $this->validate_color($input['primary_color']) ? 
            $input['primary_color'] : '#2271b1';
        
        $output['secondary_color'] = isset($input['secondary_color']) && $this->validate_color($input['secondary_color']) ? 
            $input['secondary_color'] : '#135e96';
        
        return $output;
    }
    
    /**
     * Validate color hex code
     * 
     * @param string $color Color hex code
     * @return bool Whether the color is valid
     */
    private function validate_color($color) {
        if (empty($color)) {
            return false;
        }
        
        // Check if it's a hex color
        if (preg_match('/^#([a-f0-9]{3}){1,2}$/i', $color)) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Smart Product Grid', 'smart-product-grid'),
            __('Smart Product Grid', 'smart-product-grid'),
            'manage_options',
            'smart-product-grid',
            array($this, 'render_settings_page'),
            'dashicons-grid-view',
            30
        );
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        require_once SPG_PLUGIN_DIR . 'admin/settings-page.php';
    }
    
    /**
     * Enqueue admin scripts and styles
     * 
     * @param string $hook Current admin page
     */
    public function enqueue_admin_assets($hook) {
        // Only load on plugin settings page
        if ($hook !== 'toplevel_page_smart-product-grid') {
            return;
        }
        
        // Enqueue WordPress color picker
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        
        // Enqueue admin CSS
        wp_enqueue_style(
            'smart-product-grid-admin',
            SPG_PLUGIN_URL . 'admin/css/admin-style.css',
            array(),
            SPG_VERSION
        );
        
        // Enqueue admin JS
        wp_enqueue_script(
            'smart-product-grid-admin',
            SPG_PLUGIN_URL . 'admin/js/admin-script.js',
            array('jquery', 'wp-color-picker'),
            SPG_VERSION,
            true
        );
        
        // Add settings to JS
        wp_localize_script(
            'smart-product-grid-admin',
            'spgAdminSettings',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('spg_admin_nonce'),
                'resetConfirm' => __('Are you sure you want to reset all settings to default values?', 'smart-product-grid')
            )
        );
    }
}

// Initialize admin class
new Smart_Product_Grid_Admin();