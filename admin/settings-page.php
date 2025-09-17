<?php
/**
 * Admin settings page for Smart Product Grid
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get saved settings
$settings = get_option('smart_product_grid_settings', array(
    'default_columns' => 3,
    'default_per_page' => 12,
    'enable_wishlist' => 'yes',
    'enable_filters' => 'yes',
    'enable_ajax_load' => 'yes',
    'default_orderby' => 'date-DESC',
    'product_image_size' => 'woocommerce_thumbnail',
    'primary_color' => '#2271b1',
    'secondary_color' => '#135e96',
    'grid_gap' => '30',
));
?>

<div class="wrap spg-settings-page">
    <h1><?php _e('Smart Product Grid Settings', 'smart-product-grid'); ?></h1>
    
    <?php if (isset($_GET['settings-updated']) && $_GET['settings-updated'] == 'true') : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php _e('Settings saved successfully.', 'smart-product-grid'); ?></p>
        </div>
    <?php endif; ?>
    
    <form method="post" action="options.php">
        <?php settings_fields('smart_product_grid_settings_group'); ?>
        
        <div class="spg-settings-container">
            <div class="spg-settings-sidebar">
                <ul class="spg-settings-tabs">
                    <li class="active" data-tab="general">
                        <span class="dashicons dashicons-admin-generic"></span>
                        <?php _e('General', 'smart-product-grid'); ?>
                    </li>
                    <li data-tab="display">
                        <span class="dashicons dashicons-visibility"></span>
                        <?php _e('Display', 'smart-product-grid'); ?>
                    </li>
                    <li data-tab="colors">
                        <span class="dashicons dashicons-art"></span>
                        <?php _e('Colors', 'smart-product-grid'); ?>
                    </li>
                    <li data-tab="advanced">
                        <span class="dashicons dashicons-admin-tools"></span>
                        <?php _e('Advanced', 'smart-product-grid'); ?>
                    </li>
                    <li data-tab="shortcode">
                        <span class="dashicons dashicons-shortcode"></span>
                        <?php _e('Shortcode', 'smart-product-grid'); ?>
                    </li>
                </ul>
            </div>
            
            <div class="spg-settings-content">
                <!-- General Settings -->
                <div class="spg-settings-tab active" id="spg-tab-general">
                    <h2><?php _e('General Settings', 'smart-product-grid'); ?></h2>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="spg_default_columns"><?php _e('Default Columns', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <select name="smart_product_grid_settings[default_columns]" id="spg_default_columns">
                                    <?php for ($i = 1; $i <= 5; $i++) : ?>
                                        <option value="<?php echo $i; ?>" <?php selected($settings['default_columns'], $i); ?>><?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                                <p class="description"><?php _e('Default number of columns in product grid.', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="spg_default_per_page"><?php _e('Products Per Page', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <input type="number" name="smart_product_grid_settings[default_per_page]" id="spg_default_per_page" value="<?php echo esc_attr($settings['default_per_page']); ?>" min="1" max="100">
                                <p class="description"><?php _e('Default number of products to show per page.', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="spg_default_orderby"><?php _e('Default Sorting', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <select name="smart_product_grid_settings[default_orderby]" id="spg_default_orderby">
                                    <option value="date-DESC" <?php selected($settings['default_orderby'], 'date-DESC'); ?>><?php _e('Newest first', 'smart-product-grid'); ?></option>
                                    <option value="date-ASC" <?php selected($settings['default_orderby'], 'date-ASC'); ?>><?php _e('Oldest first', 'smart-product-grid'); ?></option>
                                    <option value="price-ASC" <?php selected($settings['default_orderby'], 'price-ASC'); ?>><?php _e('Price: low to high', 'smart-product-grid'); ?></option>
                                    <option value="price-DESC" <?php selected($settings['default_orderby'], 'price-DESC'); ?>><?php _e('Price: high to low', 'smart-product-grid'); ?></option>
                                    <option value="title-ASC" <?php selected($settings['default_orderby'], 'title-ASC'); ?>><?php _e('Name: A to Z', 'smart-product-grid'); ?></option>
                                    <option value="title-DESC" <?php selected($settings['default_orderby'], 'title-DESC'); ?>><?php _e('Name: Z to A', 'smart-product-grid'); ?></option>
                                    <option value="popularity-DESC" <?php selected($settings['default_orderby'], 'popularity-DESC'); ?>><?php _e('Popularity', 'smart-product-grid'); ?></option>
                                    <option value="rating-DESC" <?php selected($settings['default_orderby'], 'rating-DESC'); ?>><?php _e('Rating', 'smart-product-grid'); ?></option>
                                </select>
                                <p class="description"><?php _e('Default sorting order for products.', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <!-- Display Settings -->
                <div class="spg-settings-tab" id="spg-tab-display">
                    <h2><?php _e('Display Settings', 'smart-product-grid'); ?></h2>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="spg_enable_filters"><?php _e('Enable Filters', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <select name="smart_product_grid_settings[enable_filters]" id="spg_enable_filters">
                                    <option value="yes" <?php selected($settings['enable_filters'], 'yes'); ?>><?php _e('Yes', 'smart-product-grid'); ?></option>
                                    <option value="no" <?php selected($settings['enable_filters'], 'no'); ?>><?php _e('No', 'smart-product-grid'); ?></option>
                                </select>
                                <p class="description"><?php _e('Enable product filtering by default.', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="spg_enable_ajax_load"><?php _e('Enable AJAX Loading', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <select name="smart_product_grid_settings[enable_ajax_load]" id="spg_enable_ajax_load">
                                    <option value="yes" <?php selected($settings['enable_ajax_load'], 'yes'); ?>><?php _e('Yes', 'smart-product-grid'); ?></option>
                                    <option value="no" <?php selected($settings['enable_ajax_load'], 'no'); ?>><?php _e('No', 'smart-product-grid'); ?></option>
                                </select>
                                <p class="description"><?php _e('Enable AJAX loading of products by default.', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="spg_enable_wishlist"><?php _e('Enable Wishlist', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <select name="smart_product_grid_settings[enable_wishlist]" id="spg_enable_wishlist">
                                    <option value="yes" <?php selected($settings['enable_wishlist'], 'yes'); ?>><?php _e('Yes', 'smart-product-grid'); ?></option>
                                    <option value="no" <?php selected($settings['enable_wishlist'], 'no'); ?>><?php _e('No', 'smart-product-grid'); ?></option>
                                </select>
                                <p class="description"><?php _e('Enable wishlist functionality by default.', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="spg_product_image_size"><?php _e('Product Image Size', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <select name="smart_product_grid_settings[product_image_size]" id="spg_product_image_size">
                                    <?php
                                    $image_sizes = get_intermediate_image_sizes();
                                    foreach ($image_sizes as $size) :
                                    ?>
                                        <option value="<?php echo esc_attr($size); ?>" <?php selected($settings['product_image_size'], $size); ?>><?php echo esc_html($size); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description"><?php _e('Image size to use for product thumbnails.', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="spg_grid_gap"><?php _e('Grid Gap (px)', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <input type="number" name="smart_product_grid_settings[grid_gap]" id="spg_grid_gap" value="<?php echo esc_attr($settings['grid_gap']); ?>" min="0" max="100">
                                <p class="description"><?php _e('Space between products in the grid (in pixels).', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <!-- Colors Settings -->
                <div class="spg-settings-tab" id="spg-tab-colors">
                    <h2><?php _e('Color Settings', 'smart-product-grid'); ?></h2>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="spg_primary_color"><?php _e('Primary Color', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <input type="text" name="smart_product_grid_settings[primary_color]" id="spg_primary_color" value="<?php echo esc_attr($settings['primary_color']); ?>" class="spg-color-picker">
                                <p class="description"><?php _e('Primary color for buttons and accents.', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="spg_secondary_color"><?php _e('Secondary Color', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <input type="text" name="smart_product_grid_settings[secondary_color]" id="spg_secondary_color" value="<?php echo esc_attr($settings['secondary_color']); ?>" class="spg-color-picker">
                                <p class="description"><?php _e('Secondary color for hover states.', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <!-- Advanced Settings -->
                <div class="spg-settings-tab" id="spg-tab-advanced">
                    <h2><?php _e('Advanced Settings', 'smart-product-grid'); ?></h2>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label><?php _e('Reset Settings', 'smart-product-grid'); ?></label>
                            </th>
                            <td>
                                <button type="button" id="spg_reset_settings" class="button button-secondary">
                                    <?php _e('Reset to Default', 'smart-product-grid'); ?>
                                </button>
                                <p class="description"><?php _e('Reset all settings to default values.', 'smart-product-grid'); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <!-- Shortcode Reference -->
                <div class="spg-settings-tab" id="spg-tab-shortcode">
                    <h2><?php _e('Shortcode Reference', 'smart-product-grid'); ?></h2>
                    
                    <div class="spg-shortcode-reference">
                        <h3><?php _e('Basic Usage', 'smart-product-grid'); ?></h3>
                        <code>[smart_product_grid]</code>
                        
                        <h3><?php _e('Available Parameters', 'smart-product-grid'); ?></h3>
                        <table class="widefat">
                            <thead>
                                <tr>
                                    <th><?php _e('Parameter', 'smart-product-grid'); ?></th>
                                    <th><?php _e('Default', 'smart-product-grid'); ?></th>
                                    <th><?php _e('Description', 'smart-product-grid'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>per_page</code></td>
                                    <td><?php echo esc_html($settings['default_per_page']); ?></td>
                                    <td><?php _e('Number of products per page', 'smart-product-grid'); ?></td>
                                </tr>
                                <tr>
                                    <td><code>columns</code></td>
                                    <td><?php echo esc_html($settings['default_columns']); ?></td>
                                    <td><?php _e('Number of columns in the grid', 'smart-product-grid'); ?></td>
                                </tr>
                                <tr>
                                    <td><code>orderby</code></td>
                                    <td>date</td>
                                    <td><?php _e('Sort products by: date, price, title, popularity, rating', 'smart-product-grid'); ?></td>
                                </tr>
                                <tr>
                                    <td><code>order</code></td>
                                    <td>DESC</td>
                                    <td><?php _e('Sort order: DESC or ASC', 'smart-product-grid'); ?></td>
                                </tr>
                                <tr>
                                    <td><code>category</code></td>
                                    <td></td>
                                    <td><?php _e('Filter by category slug (comma-separated for multiple)', 'smart-product-grid'); ?></td>
                                </tr>
                                <tr>
                                    <td><code>tag</code></td>
                                    <td></td>
                                    <td><?php _e('Filter by tag slug (comma-separated for multiple)', 'smart-product-grid'); ?></td>
                                </tr>
                                <tr>
                                    <td><code>show_filters</code></td>
                                    <td>yes</td>
                                    <td><?php _e('Show filtering options: yes or no', 'smart-product-grid'); ?></td>
                                </tr>
                                <tr>
                                    <td><code>show_sorting</code></td>
                                    <td>yes</td>
                                    <td><?php _e('Show sorting options: yes or no', 'smart-product-grid'); ?></td>
                                </tr>
                                <tr>
                                    <td><code>show_pagination</code></td>
                                    <td>yes</td>
                                    <td><?php _e('Show pagination: yes or no', 'smart-product-grid'); ?></td>
                                </tr>
                                <tr>
                                    <td><code>show_wishlist</code></td>
                                    <td>yes</td>
                                    <td><?php _e('Show wishlist buttons: yes or no', 'smart-product-grid'); ?></td>
                                </tr>
                                <tr>
                                    <td><code>ajax_load</code></td>
                                    <td>yes</td>
                                    <td><?php _e('Use AJAX for loading products: yes or no', 'smart-product-grid'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <h3><?php _e('Examples', 'smart-product-grid'); ?></h3>
                        <p><strong><?php _e('Display 8 products in 4 columns from "clothing" category:', 'smart-product-grid'); ?></strong></p>
                        <code>[smart_product_grid per_page="8" columns="4" category="clothing"]</code>
                        
                        <p><strong><?php _e('Display products sorted by price (low to high) without filters:', 'smart-product-grid'); ?></strong></p>
                        <code>[smart_product_grid orderby="price" order="ASC" show_filters="no"]</code>
                        
                        <p><strong><?php _e('Display wishlist:', 'smart-product-grid'); ?></strong></p>
                        <code>[smart_product_grid_wishlist]</code>
                    </div>
                </div>
            </div>
        </div>
        
        <?php submit_button(); ?>
    </form>
</div>