(function($) {
    'use strict';

    // Smart Product Grid class
    var SmartProductGrid = function(element) {
        this.$element = $(element);
        this.$products = this.$element.find('.spg-products');
        this.$loading = this.$element.find('.spg-loading');
        this.$pagination = this.$element.find('.spg-pagination');
        this.$loadMore = this.$element.find('.spg-load-more');
        this.$filters = this.$element.find('.spg-filters');
        this.$sorting = this.$element.find('.spg-sorting');
        
        this.perPage = parseInt(this.$element.data('per-page')) || 12;
        this.columns = parseInt(this.$element.data('columns')) || 3;
        this.orderby = this.$element.data('orderby') || 'date';
        this.order = this.$element.data('order') || 'DESC';
        this.category = this.$element.data('category') || '';
        this.tag = this.$element.data('tag') || '';
        this.ajaxLoad = this.$element.data('ajax-load') === 'yes';
        
        this.currentPage = 1;
        this.maxPages = 1;
        this.isLoading = false;
        this.activeFilters = {
            category: this.category ? this.category.split(',') : [],
            tag: this.tag ? this.tag.split(',') : [],
            price_min: 0,
            price_max: ''
        };
        
        this.init();
    };
    
    SmartProductGrid.prototype = {
        init: function() {
            var self = this;
            
            // Set columns class
            this.$products.addClass('spg-columns-' + this.columns);
            
            // Load initial products
            this.loadProducts();
            
            // Load more button click
            this.$loadMore.on('click', function(e) {
                e.preventDefault();
                self.loadMore();
            });
            
            // Apply filters button click
            this.$element.find('.spg-apply-filters').on('click', function(e) {
                e.preventDefault();
                self.applyFilters();
            });
            
            // Reset filters button click
            this.$element.find('.spg-reset-filters').on('click', function(e) {
                e.preventDefault();
                self.resetFilters();
            });
            
            // Sorting change
            this.$element.find('.spg-orderby').on('change', function() {
                var value = $(this).val().split('-');
                self.orderby = value[0];
                self.order = value[1];
                self.currentPage = 1;
                self.loadProducts();
            });
            
            // Initialize price slider if jQuery UI is available
            if ($.fn.slider && this.$element.find('.spg-slider').length) {
                var $slider = this.$element.find('.spg-slider');
                var min = parseFloat($slider.data('min'));
                var max = parseFloat($slider.data('max'));
                
                $slider.slider({
                    range: true,
                    min: min,
                    max: max,
                    values: [min, max],
                    slide: function(event, ui) {
                        self.$element.find('.spg-price-min').val(ui.values[0]);
                        self.$element.find('.spg-price-max').val(ui.values[1]);
                    }
                });
                
                // Sync input fields with slider
                this.$element.find('.spg-price-min, .spg-price-max').on('change', function() {
                    var minVal = parseFloat(self.$element.find('.spg-price-min').val());
                    var maxVal = parseFloat(self.$element.find('.spg-price-max').val());
                    
                    $slider.slider('values', 0, minVal);
                    $slider.slider('values', 1, maxVal);
                });
            }
            
            // Wishlist button click
            $(document).on('click', '.spg-add-to-wishlist', function(e) {
                e.preventDefault();
                var $button = $(this);
                var productId = $button.data('product-id');
                
                self.toggleWishlist(productId, $button);
            });
            
            // Remove from wishlist button click (on wishlist page)
            $(document).on('click', '.spg-remove-from-wishlist', function(e) {
                e.preventDefault();
                var $button = $(this);
                var productId = $button.data('product-id');
                
                self.removeFromWishlist(productId, $button);
            });
        },
        
        loadProducts: function() {
            var self = this;
            
            if (this.isLoading) {
                return;
            }
            
            this.isLoading = true;
            this.$loading.show();
            
            // Clear products if first page
            if (this.currentPage === 1) {
                this.$products.find('.spg-product').remove();
            }
            
            // Get filter values
            var categoryFilters = this.activeFilters.category;
            var tagFilters = this.activeFilters.tag;
            var priceMin = this.activeFilters.price_min;
            var priceMax = this.activeFilters.price_max;
            
            $.ajax({
                url: spg_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'spg_load_products',
                    nonce: spg_params.nonce,
                    page: this.currentPage,
                    per_page: this.perPage,
                    orderby: this.orderby,
                    order: this.order,
                    category: categoryFilters.join(','),
                    tag: tagFilters.join(','),
                    price_min: priceMin,
                    price_max: priceMax
                },
                success: function(response) {
                    self.isLoading = false;
                    self.$loading.hide();
                    
                    if (response.success) {
                        self.maxPages = response.data.max_pages;
                        
                        // Hide load more button if on last page
                        if (self.currentPage >= self.maxPages) {
                            self.$loadMore.hide();
                        } else {
                            self.$loadMore.show();
                        }
                        
                        // Render products
                        if (response.data.products.length) {
                            self.renderProducts(response.data.products);
                        } else if (self.currentPage === 1) {
                            self.$products.append('<div class="spg-no-products">' + spg_params.i18n.no_products + '</div>');
                        }
                    }
                },
                error: function() {
                    self.isLoading = false;
                    self.$loading.hide();
                    self.$products.append('<div class="spg-error">Error loading products</div>');
                }
            });
        },
        
        renderProducts: function(products) {
            var self = this;
            
            $.each(products, function(index, product) {
                var $product = $('<div class="spg-product" data-product-id="' + product.id + '">' +
                    '<div class="spg-product-inner">' +
                        '<div class="spg-product-image">' +
                            '<a href="' + product.permalink + '">' +
                                '<img src="' + product.thumbnail + '" alt="' + product.title + '">' +
                            '</a>' +
                            '<button class="spg-add-to-wishlist' + (product.in_wishlist ? ' spg-in-wishlist' : '') + '" data-product-id="' + product.id + '">' +
                                '<span class="spg-wishlist-icon"></span>' +
                            '</button>' +
                        '</div>' +
                        '<div class="spg-product-content">' +
                            '<h3 class="spg-product-title">' +
                                '<a href="' + product.permalink + '">' + product.title + '</a>' +
                            '</h3>' +
                            '<div class="spg-product-price">' + product.price_html + '</div>' +
                            '<div class="spg-product-rating">' +
                                self.getRatingHtml(product.rating) +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>');
                
                self.$products.append($product);
            });
        },
        
        getRatingHtml: function(rating) {
            var html = '<div class="spg-star-rating">';
            var roundedRating = Math.round(rating * 2) / 2;
            
            for (var i = 1; i <= 5; i++) {
                if (i <= roundedRating) {
                    html += '<span class="spg-star spg-star-full"></span>';
                } else if (i - 0.5 === roundedRating) {
                    html += '<span class="spg-star spg-star-half"></span>';
                } else {
                    html += '<span class="spg-star spg-star-empty"></span>';
                }
            }
            
            html += '</div>';
            
            return html;
        },
        
        loadMore: function() {
            this.currentPage++;
            this.loadProducts();
        },
        
        applyFilters: function() {
            var self = this;
            
            // Get category filters
            var categoryFilters = [];
            this.$element.find('.spg-filter-category:checked').each(function() {
                categoryFilters.push($(this).val());
            });
            
            // Get tag filters
            var tagFilters = [];
            this.$element.find('.spg-filter-tag:checked').each(function() {
                tagFilters.push($(this).val());
            });
            
            // Get price range
            var priceMin = parseFloat(this.$element.find('.spg-price-min').val()) || 0;
            var priceMax = parseFloat(this.$element.find('.spg-price-max').val()) || '';
            
            // Update active filters
            this.activeFilters = {
                category: categoryFilters,
                tag: tagFilters,
                price_min: priceMin,
                price_max: priceMax
            };
            
            // Reset to first page and load products
            this.currentPage = 1;
            this.loadProducts();
        },
        
        resetFilters: function() {
            // Uncheck all checkboxes
            this.$element.find('.spg-filter-category, .spg-filter-tag').prop('checked', false);
            
            // Reset price range
            var $slider = this.$element.find('.spg-slider');
            if ($slider.length) {
                var min = parseFloat($slider.data('min'));
                var max = parseFloat($slider.data('max'));
                
                this.$element.find('.spg-price-min').val(min);
                this.$element.find('.spg-price-max').val(max);
                
                if ($.fn.slider) {
                    $slider.slider('values', 0, min);
                    $slider.slider('values', 1, max);
                }
            }
            
            // Reset active filters
            this.activeFilters = {
                category: this.category ? this.category.split(',') : [],
                tag: this.tag ? this.tag.split(',') : [],
                price_min: 0,
                price_max: ''
            };
            
            // Reset to first page and load products
            this.currentPage = 1;
            this.loadProducts();
        },
        
        toggleWishlist: function(productId, $button) {
            var self = this;
            var action = $button.hasClass('spg-in-wishlist') ? 'spg_remove_from_wishlist' : 'spg_add_to_wishlist';
            
            $.ajax({
                url: spg_params.ajax_url,
                type: 'POST',
                data: {
                    action: action,
                    nonce: spg_params.nonce,
                    product_id: productId
                },
                beforeSend: function() {
                    $button.addClass('spg-loading');
                },
                success: function(response) {
                    $button.removeClass('spg-loading');
                    
                    if (response.success) {
                        if (action === 'spg_add_to_wishlist') {
                            $button.addClass('spg-in-wishlist');
                        } else {
                            $button.removeClass('spg-in-wishlist');
                        }
                    }
                }
            });
        },
        
        removeFromWishlist: function(productId, $button) {
            var self = this;
            var $product = $button.closest('.spg-product');
            
            $.ajax({
                url: spg_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'spg_remove_from_wishlist',
                    nonce: spg_params.nonce,
                    product_id: productId
                },
                beforeSend: function() {
                    $button.addClass('spg-loading');
                },
                success: function(response) {
                    $button.removeClass('spg-loading');
                    
                    if (response.success) {
                        $product.fadeOut(300, function() {
                            $product.remove();
                            
                            // Check if wishlist is empty
                            if ($('.spg-product').length === 0) {
                                $('.spg-wishlist-container').append('<p class="spg-empty-wishlist">' + spg_params.i18n.wishlist_empty + '</p>');
                            }
                        });
                    }
                }
            });
        }
    };
    
    // Initialize all product grids on page
    $(document).ready(function() {
        $('.smart-product-grid').each(function() {
            new SmartProductGrid(this);
        });
    });

})(jQuery);