/**
 * Smart Product Grid Admin JavaScript
 */
(function($) {
    'use strict';
    
    // Initialize when document is ready
    $(document).ready(function() {
        // Initialize color pickers
        $('.spg-color-picker').wpColorPicker();
        
        // Tab switching
        $('.spg-settings-tabs li').on('click', function() {
            var tabId = $(this).data('tab');
            
            // Update active tab
            $('.spg-settings-tabs li').removeClass('active');
            $(this).addClass('active');
            
            // Show selected tab content
            $('.spg-settings-tab').removeClass('active');
            $('#spg-tab-' + tabId).addClass('active');
        });
        
        // Reset settings button
        $('#spg_reset_settings').on('click', function(e) {
            e.preventDefault();
            
            if (confirm(spgAdminSettings.resetConfirm)) {
                // Default values
                var defaults = {
                    default_columns: 3,
                    default_per_page: 12,
                    enable_wishlist: 'yes',
                    enable_filters: 'yes',
                    enable_ajax_load: 'yes',
                    default_orderby: 'date-DESC',
                    product_image_size: 'woocommerce_thumbnail',
                    primary_color: '#2271b1',
                    secondary_color: '#135e96',
                    grid_gap: '30'
                };
                
                // Set form fields to default values
                $('#spg_default_columns').val(defaults.default_columns);
                $('#spg_default_per_page').val(defaults.default_per_page);
                $('#spg_enable_wishlist').val(defaults.enable_wishlist);
                $('#spg_enable_filters').val(defaults.enable_filters);
                $('#spg_enable_ajax_load').val(defaults.enable_ajax_load);
                $('#spg_default_orderby').val(defaults.default_orderby);
                $('#spg_product_image_size').val(defaults.product_image_size);
                $('#spg_grid_gap').val(defaults.grid_gap);
                
                // Reset color pickers
                $('#spg_primary_color').wpColorPicker('color', defaults.primary_color);
                $('#spg_secondary_color').wpColorPicker('color', defaults.secondary_color);
            }
        });
        
        // Save settings via AJAX (optional enhancement)
        /*
        $('.spg-settings-page form').on('submit', function(e) {
            e.preventDefault();
            
            var formData = $(this).serialize();
            
            $.ajax({
                url: spgAdminSettings.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'spg_save_settings',
                    nonce: spgAdminSettings.nonce,
                    form_data: formData
                },
                beforeSend: function() {
                    // Show loading indicator
                },
                success: function(response) {
                    if (response.success) {
                        // Show success message
                    } else {
                        // Show error message
                    }
                },
                complete: function() {
                    // Hide loading indicator
                }
            });
        });
        */
    });
    
})(jQuery);