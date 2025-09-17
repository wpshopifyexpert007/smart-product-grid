<?php
/**
 * Shortcode class for Smart Product Grid
 */
class Smart_Product_Grid_Shortcode {
    /**
     * Constructor
     */
    public function __construct() {
        add_shortcode('smart_product_grid', array($this, 'render_shortcode'));
    }
    
    /**
     * Render shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string Shortcode output
     */
    public function render_shortcode($atts) {
        // Enqueue required scripts and styles
        wp_enqueue_style('smart-product-grid');
        wp_enqueue_script('smart-product-grid');
        
        // Parse shortcode attributes
        $atts = shortcode_atts(array(
            'per_page' => 12,
            'columns' => 3,
            'orderby' => 'date',
            'order' => 'DESC',
            'category' => '',
            'tag' => '',
            'show_filters' => 'yes',
            'show_sorting' => 'yes',
            'show_pagination' => 'yes',
            'show_wishlist' => 'yes',
            'ajax_load' => 'yes',
        ), $atts, 'smart_product_grid');
        
        // Generate unique ID for this grid
        $grid_id = 'spg-' . uniqid();
        
        // Start output buffering
        ob_start();
        
        // Get product categories for filter
        $product_categories = array();
        if ($atts['show_filters'] === 'yes') {
            $product_categories = get_terms(array(
                'taxonomy' => 'product_cat',
                'hide_empty' => true,
            ));
        }
        
        // Get product tags for filter
        $product_tags = array();
        if ($atts['show_filters'] === 'yes') {
            $product_tags = get_terms(array(
                'taxonomy' => 'product_tag',
                'hide_empty' => true,
            ));
        }
        
        // Get price range
        $price_range = array(
            'min' => 0,
            'max' => 0,
        );
        
        if ($atts['show_filters'] === 'yes') {
            global $wpdb;
            $price_range['min'] = $wpdb->get_var("
                SELECT MIN(meta_value+0) 
                FROM $wpdb->postmeta 
                WHERE meta_key = '_price'
            ");
            
            $price_range['max'] = $wpdb->get_var("
                SELECT MAX(meta_value+0) 
                FROM $wpdb->postmeta 
                WHERE meta_key = '_price'
            ");
        }
        
        // Container attributes
        $container_attrs = array(
            'id' => $grid_id,
            'class' => 'smart-product-grid',
            'data-per-page' => $atts['per_page'],
            'data-columns' => $atts['columns'],
            'data-orderby' => $atts['orderby'],
            'data-order' => $atts['order'],
            'data-category' => $atts['category'],
            'data-tag' => $atts['tag'],
            'data-ajax-load' => $atts['ajax_load'],
        );
        
        $container_attr_string = '';
        foreach ($container_attrs as $key => $value) {
            $container_attr_string .= ' ' . $key . '="' . esc_attr($value) . '"';
        }
        ?>
        
        <div<?php echo $container_attr_string; ?>>
            <?php if ($atts['show_filters'] === 'yes' || $atts['show_sorting'] === 'yes') : ?>
                <div class="spg-controls">
                    <?php if ($atts['show_filters'] === 'yes') : ?>
                        <div class="spg-filters">
                            <h4><?php _e('Filter Products', 'smart-product-grid'); ?></h4>
                            
                            <?php if (!empty($product_categories)) : ?>
                                <div class="spg-filter-group">
                                    <h5><?php _e('Categories', 'smart-product-grid'); ?></h5>
                                    <div class="spg-filter-options">
                                        <?php foreach ($product_categories as $category) : ?>
                                            <label>
                                                <input type="checkbox" name="category" value="<?php echo esc_attr($category->slug); ?>" class="spg-filter-category">
                                                <?php echo esc_html($category->name); ?>
                                                <span class="spg-count">(<?php echo esc_html($category->count); ?>)</span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($product_tags)) : ?>
                                <div class="spg-filter-group">
                                    <h5><?php _e('Tags', 'smart-product-grid'); ?></h5>
                                    <div class="spg-filter-options">
                                        <?php foreach ($product_tags as $tag) : ?>
                                            <label>
                                                <input type="checkbox" name="tag" value="<?php echo esc_attr($tag->slug); ?>" class="spg-filter-tag">
                                                <?php echo esc_html($tag->name); ?>
                                                <span class="spg-count">(<?php echo esc_html($tag->count); ?>)</span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="spg-filter-group">
                                <h5><?php _e('Price Range', 'smart-product-grid'); ?></h5>
                                <div class="spg-price-slider">
                                    <div class="spg-price-inputs">
                                        <input type="number" class="spg-price-min" value="<?php echo esc_attr($price_range['min']); ?>" min="<?php echo esc_attr($price_range['min']); ?>" max="<?php echo esc_attr($price_range['max']); ?>">
                                        <span>-</span>
                                        <input type="number" class="spg-price-max" value="<?php echo esc_attr($price_range['max']); ?>" min="<?php echo esc_attr($price_range['min']); ?>" max="<?php echo esc_attr($price_range['max']); ?>">
                                    </div>
                                    <div class="spg-slider-container">
                                        <div class="spg-slider" data-min="<?php echo esc_attr($price_range['min']); ?>" data-max="<?php echo esc_attr($price_range['max']); ?>"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <button class="spg-apply-filters"><?php _e('Apply Filters', 'smart-product-grid'); ?></button>
                            <button class="spg-reset-filters"><?php _e('Reset Filters', 'smart-product-grid'); ?></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($atts['show_sorting'] === 'yes') : ?>
                        <div class="spg-sorting">
                            <label for="spg-orderby"><?php _e('Sort by:', 'smart-product-grid'); ?></label>
                            <select id="spg-orderby" class="spg-orderby">
                                <option value="date-DESC"><?php _e('Newest first', 'smart-product-grid'); ?></option>
                                <option value="date-ASC"><?php _e('Oldest first', 'smart-product-grid'); ?></option>
                                <option value="price-ASC"><?php _e('Price: low to high', 'smart-product-grid'); ?></option>
                                <option value="price-DESC"><?php _e('Price: high to low', 'smart-product-grid'); ?></option>
                                <option value="title-ASC"><?php _e('Name: A to Z', 'smart-product-grid'); ?></option>
                                <option value="title-DESC"><?php _e('Name: Z to A', 'smart-product-grid'); ?></option>
                                <option value="popularity-DESC"><?php _e('Popularity', 'smart-product-grid'); ?></option>
                                <option value="rating-DESC"><?php _e('Rating', 'smart-product-grid'); ?></option>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <div class="spg-products-container">
                <div class="spg-products" data-columns="<?php echo esc_attr($atts['columns']); ?>">
                    <div class="spg-loading">
                        <div class="spg-spinner"></div>
                        <p><?php _e('Loading products...', 'smart-product-grid'); ?></p>
                    </div>
                </div>
                
                <?php if ($atts['show_pagination'] === 'yes') : ?>
                    <div class="spg-pagination">
                        <button class="spg-load-more"><?php _e('Load More', 'smart-product-grid'); ?></button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php
        return ob_get_clean();
    }
}