<?php
/**
 * Main plugin class
 */
class Smart_Product_Grid {
    /**
     * Constructor
     */
    public function __construct() {
        // Register scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'register_scripts_styles'));
        
        // Register admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'register_admin_scripts_styles'));
        
        // Add admin menu
        // add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Register AJAX handlers
        add_action('wp_ajax_spg_load_products', array($this, 'ajax_load_products'));
        add_action('wp_ajax_nopriv_spg_load_products', array($this, 'ajax_load_products'));
        
        // Initialize shortcode
        new Smart_Product_Grid_Shortcode();
        
        // Initialize wishlist
        new Smart_Product_Grid_Wishlist();
    }
    
    /**
     * Register scripts and styles
     */
    public function register_scripts_styles() {
        // Register styles
        wp_register_style(
            'smart-product-grid',
            SPG_PLUGIN_URL . 'assets/css/smart-product-grid.css',
            array(),
            SPG_VERSION
        );
        
        // Register scripts
        wp_register_script(
            'smart-product-grid',
            SPG_PLUGIN_URL . 'assets/js/smart-product-grid.js',
            array('jquery'),
            SPG_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script(
            'smart-product-grid',
            'spg_params',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('spg_nonce'),
                'i18n' => array(
                    'loading' => __('Loading...', 'smart-product-grid'),
                    'no_products' => __('No products found', 'smart-product-grid'),
                    'add_to_wishlist' => __('Add to wishlist', 'smart-product-grid'),
                    'remove_from_wishlist' => __('Remove from wishlist', 'smart-product-grid'),
                )
            )
        );
    }
    
    /**
     * Register admin scripts and styles
     */
    public function register_admin_scripts_styles($hook) {
        if ('settings_page_smart-product-grid' !== $hook) {
            return;
        }
        
        wp_enqueue_style(
            'smart-product-grid-admin',
            SPG_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            SPG_VERSION
        );
        
        wp_enqueue_script(
            'smart-product-grid-admin',
            SPG_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            SPG_VERSION,
            true
        );
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // add_options_page(
        //     __('Smart Product Grid Settings', 'smart-product-grid'),
        //     __('Smart Product Grid', 'smart-product-grid'),
        //     'manage_options',
        //     'smart-product-grid',
        //     array($this, 'render_settings_page')
        // );
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        include SPG_PLUGIN_DIR . 'admin/settings-page.php';
    }
    
    /**
     * AJAX handler for loading products
     */
    public function ajax_load_products() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'spg_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'smart-product-grid')));
        }
        
        $page = isset($_POST['page']) ? absint($_POST['page']) : 1;
        $per_page = isset($_POST['per_page']) ? absint($_POST['per_page']) : 12;
        $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
        $tag = isset($_POST['tag']) ? sanitize_text_field($_POST['tag']) : '';
        $price_min = isset($_POST['price_min']) ? floatval($_POST['price_min']) : 0;
        $price_max = isset($_POST['price_max']) ? floatval($_POST['price_max']) : '';
        $orderby = isset($_POST['orderby']) ? sanitize_text_field($_POST['orderby']) : 'date';
        $order = isset($_POST['order']) ? sanitize_text_field($_POST['order']) : 'DESC';
        
        // Build query args
        $args = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => $per_page,
            'paged' => $page,
            'orderby' => $orderby,
            'order' => $order,
            'meta_query' => array(),
            'tax_query' => array(
                'relation' => 'AND',
            ),
        );
        
        // Add category filter
        if (!empty($category)) {
            $args['tax_query'][] = array(
                'taxonomy' => 'product_cat',
                'field' => 'slug',
                'terms' => explode(',', $category),
                'operator' => 'IN',
            );
        }
        
        // Add tag filter
        if (!empty($tag)) {
            $args['tax_query'][] = array(
                'taxonomy' => 'product_tag',
                'field' => 'slug',
                'terms' => explode(',', $tag),
                'operator' => 'IN',
            );
        }
        
        // Add price filter
        if ($price_min > 0 || $price_max !== '') {
            $price_query = array(
                'key' => '_price',
                'type' => 'NUMERIC',
            );
            
            if ($price_min > 0) {
                $price_query['value'] = $price_min;
                $price_query['compare'] = '>=';
            }
            
            if ($price_max !== '') {
                if (isset($price_query['value'])) {
                    $price_query['value'] = array($price_min, $price_max);
                    $price_query['compare'] = 'BETWEEN';
                } else {
                    $price_query['value'] = $price_max;
                    $price_query['compare'] = '<=';
                }
            }
            
            $args['meta_query'][] = $price_query;
        }
        
        // Get products
        $query = new WP_Query($args);
        
        $products = array();
        
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                
                $product_id = get_the_ID();
                $product = wc_get_product($product_id);
                
                if (!$product) {
                    continue;
                }
                
                $products[] = array(
                    'id' => $product_id,
                    'title' => get_the_title(),
                    'permalink' => get_permalink(),
                    'price_html' => $product->get_price_html(),
                    'thumbnail' => get_the_post_thumbnail_url($product_id, 'woocommerce_thumbnail'),
                    'rating' => $product->get_average_rating(),
                    'in_wishlist' => Smart_Product_Grid_Wishlist::is_product_in_wishlist($product_id),
                );
            }
            
            wp_reset_postdata();
        }
        
        $response = array(
            'products' => $products,
            'max_pages' => $query->max_num_pages,
            'found_posts' => $query->found_posts,
        );
        
        wp_send_json_success($response);
    }
}