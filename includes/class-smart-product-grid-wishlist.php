<?php
/**
 * Wishlist functionality for Smart Product Grid
 */
class Smart_Product_Grid_Wishlist {
    /**
     * Constructor
     */
    public function __construct() {
        // Register AJAX handlers
        add_action('wp_ajax_spg_add_to_wishlist', array($this, 'ajax_add_to_wishlist'));
        add_action('wp_ajax_spg_remove_from_wishlist', array($this, 'ajax_remove_from_wishlist'));
        
        // For non-logged in users, we'll store wishlist in cookies
        add_action('wp_ajax_nopriv_spg_add_to_wishlist', array($this, 'ajax_add_to_wishlist_cookie'));
        add_action('wp_ajax_nopriv_spg_remove_from_wishlist', array($this, 'ajax_remove_from_wishlist_cookie'));
        
        // Add shortcode for wishlist display
        add_shortcode('smart_product_grid_wishlist', array($this, 'render_wishlist_shortcode'));
    }
    
    /**
     * AJAX handler for adding product to wishlist
     */
    public function ajax_add_to_wishlist() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'spg_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'smart-product-grid')));
        }
        
        // Check if product ID is set
        if (!isset($_POST['product_id'])) {
            wp_send_json_error(array('message' => __('Product ID is required', 'smart-product-grid')));
        }
        
        $product_id = absint($_POST['product_id']);
        $user_id = get_current_user_id();
        
        // Check if product exists
        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(array('message' => __('Product not found', 'smart-product-grid')));
        }
        
        // Check if product is already in wishlist
        if (self::is_product_in_wishlist($product_id)) {
            wp_send_json_error(array('message' => __('Product is already in wishlist', 'smart-product-grid')));
        }
        
        // Add product to wishlist
        global $wpdb;
        $table_name = $wpdb->prefix . 'spg_wishlist';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'user_id' => $user_id,
                'product_id' => $product_id,
                'date_added' => current_time('mysql'),
            ),
            array('%d', '%d', '%s')
        );
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Failed to add product to wishlist', 'smart-product-grid')));
        }
        
        wp_send_json_success(array(
            'message' => __('Product added to wishlist', 'smart-product-grid'),
            'product_id' => $product_id,
        ));
    }
    
    /**
     * AJAX handler for removing product from wishlist
     */
    public function ajax_remove_from_wishlist() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'spg_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'smart-product-grid')));
        }
        
        // Check if product ID is set
        if (!isset($_POST['product_id'])) {
            wp_send_json_error(array('message' => __('Product ID is required', 'smart-product-grid')));
        }
        
        $product_id = absint($_POST['product_id']);
        $user_id = get_current_user_id();
        
        // Remove product from wishlist
        global $wpdb;
        $table_name = $wpdb->prefix . 'spg_wishlist';
        
        $result = $wpdb->delete(
            $table_name,
            array(
                'user_id' => $user_id,
                'product_id' => $product_id,
            ),
            array('%d', '%d')
        );
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Failed to remove product from wishlist', 'smart-product-grid')));
        }
        
        wp_send_json_success(array(
            'message' => __('Product removed from wishlist', 'smart-product-grid'),
            'product_id' => $product_id,
        ));
    }
    
    /**
     * AJAX handler for adding product to wishlist cookie (for non-logged in users)
     */
    public function ajax_add_to_wishlist_cookie() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'spg_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'smart-product-grid')));
        }
        
        // Check if product ID is set
        if (!isset($_POST['product_id'])) {
            wp_send_json_error(array('message' => __('Product ID is required', 'smart-product-grid')));
        }
        
        $product_id = absint($_POST['product_id']);
        
        // Check if product exists
        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(array('message' => __('Product not found', 'smart-product-grid')));
        }
        
        // Get current wishlist from cookie
        $wishlist = array();
        if (isset($_COOKIE['spg_wishlist'])) {
            $wishlist = json_decode(stripslashes($_COOKIE['spg_wishlist']), true);
        }
        
        // Check if product is already in wishlist
        if (in_array($product_id, $wishlist)) {
            wp_send_json_error(array('message' => __('Product is already in wishlist', 'smart-product-grid')));
        }
        
        // Add product to wishlist
        $wishlist[] = $product_id;
        
        // Save wishlist to cookie (30 days expiration)
        setcookie('spg_wishlist', json_encode($wishlist), time() + (30 * DAY_IN_SECONDS), '/');
        
        wp_send_json_success(array(
            'message' => __('Product added to wishlist', 'smart-product-grid'),
            'product_id' => $product_id,
        ));
    }
    
    /**
     * AJAX handler for removing product from wishlist cookie (for non-logged in users)
     */
    public function ajax_remove_from_wishlist_cookie() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'spg_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'smart-product-grid')));
        }
        
        // Check if product ID is set
        if (!isset($_POST['product_id'])) {
            wp_send_json_error(array('message' => __('Product ID is required', 'smart-product-grid')));
        }
        
        $product_id = absint($_POST['product_id']);
        
        // Get current wishlist from cookie
        $wishlist = array();
        if (isset($_COOKIE['spg_wishlist'])) {
            $wishlist = json_decode(stripslashes($_COOKIE['spg_wishlist']), true);
        }
        
        // Check if product is in wishlist
        $key = array_search($product_id, $wishlist);
        if ($key === false) {
            wp_send_json_error(array('message' => __('Product is not in wishlist', 'smart-product-grid')));
        }
        
        // Remove product from wishlist
        unset($wishlist[$key]);
        $wishlist = array_values($wishlist); // Reindex array
        
        // Save wishlist to cookie (30 days expiration)
        setcookie('spg_wishlist', json_encode($wishlist), time() + (30 * DAY_IN_SECONDS), '/');
        
        wp_send_json_success(array(
            'message' => __('Product removed from wishlist', 'smart-product-grid'),
            'product_id' => $product_id,
        ));
    }
    
    /**
     * Check if product is in wishlist
     *
     * @param int $product_id Product ID
     * @return bool True if product is in wishlist, false otherwise
     */
    public static function is_product_in_wishlist($product_id) {
        $user_id = get_current_user_id();
        
        // For logged in users, check database
        if ($user_id > 0) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'spg_wishlist';
            
            $result = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND product_id = %d",
                $user_id,
                $product_id
            ));
            
            return $result > 0;
        }
        
        // For non-logged in users, check cookie
        $wishlist = array();
        if (isset($_COOKIE['spg_wishlist'])) {
            $wishlist = json_decode(stripslashes($_COOKIE['spg_wishlist']), true);
        }
        
        return in_array($product_id, $wishlist);
    }
    
    /**
     * Get wishlist products
     *
     * @return array Array of product IDs in wishlist
     */
    public static function get_wishlist_products() {
        $user_id = get_current_user_id();
        $product_ids = array();
        
        // For logged in users, get from database
        if ($user_id > 0) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'spg_wishlist';
            
            $results = $wpdb->get_results($wpdb->prepare(
                "SELECT product_id FROM $table_name WHERE user_id = %d ORDER BY date_added DESC",
                $user_id
            ));
            
            foreach ($results as $result) {
                $product_ids[] = $result->product_id;
            }
        } else {
            // For non-logged in users, get from cookie
            if (isset($_COOKIE['spg_wishlist'])) {
                $product_ids = json_decode(stripslashes($_COOKIE['spg_wishlist']), true);
            }
        }
        
        return $product_ids;
    }
    
    /**
     * Render wishlist shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string Shortcode output
     */
    public function render_wishlist_shortcode($atts) {
        // Enqueue required scripts and styles
        wp_enqueue_style('smart-product-grid');
        wp_enqueue_script('smart-product-grid');
        
        // Parse shortcode attributes
        $atts = shortcode_atts(array(
            'columns' => 3,
            'empty_text' => __('Your wishlist is empty.', 'smart-product-grid'),
        ), $atts, 'smart_product_grid_wishlist');
        
        // Get wishlist products
        $product_ids = self::get_wishlist_products();
        
        // Start output buffering
        ob_start();
        
        ?>
        <div class="spg-wishlist-container">
            <h2><?php _e('My Wishlist', 'smart-product-grid'); ?></h2>
            
            <?php if (empty($product_ids)) : ?>
                <p class="spg-empty-wishlist"><?php echo esc_html($atts['empty_text']); ?></p>
            <?php else : ?>
                <div class="spg-products" data-columns="<?php echo esc_attr($atts['columns']); ?>">
                    <?php foreach ($product_ids as $product_id) : ?>
                        <?php
                        $product = wc_get_product($product_id);
                        if (!$product) {
                            continue;
                        }
                        ?>
                        <div class="spg-product" data-product-id="<?php echo esc_attr($product_id); ?>">
                            <div class="spg-product-inner">
                                <div class="spg-product-image">
                                    <a href="<?php echo esc_url(get_permalink($product_id)); ?>">
                                        <?php echo $product->get_image('woocommerce_thumbnail'); ?>
                                    </a>
                                    <button class="spg-remove-from-wishlist" data-product-id="<?php echo esc_attr($product_id); ?>">
                                        <span class="dashicons dashicons-no-alt"></span>
                                    </button>
                                </div>
                                <div class="spg-product-content">
                                    <h3 class="spg-product-title">
                                        <a href="<?php echo esc_url(get_permalink($product_id)); ?>">
                                            <?php echo esc_html($product->get_name()); ?>
                                        </a>
                                    </h3>
                                    <div class="spg-product-price">
                                        <?php echo $product->get_price_html(); ?>
                                    </div>
                                    <div class="spg-product-actions">
                                        <?php if ($product->is_in_stock()) : ?>
                                            <a href="<?php echo esc_url($product->add_to_cart_url()); ?>" class="button add_to_cart_button">
                                                <?php echo esc_html($product->add_to_cart_text()); ?>
                                            </a>
                                        <?php else : ?>
                                            <span class="spg-out-of-stock"><?php _e('Out of stock', 'smart-product-grid'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        
        return ob_get_clean();
    }
}