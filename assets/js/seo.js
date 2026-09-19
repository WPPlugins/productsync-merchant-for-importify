jQuery(document).ready(function($) {
    // State
    let currentPage = 1;
    let totalPages = 1;
    let selectedProductId = null;
    let products = [];
    const siteUrl = '<?php echo esc_js($site_url); ?>';
    const siteName = '<?php echo esc_js($site_name); ?>';
    
    // Load products on page load
    loadProducts();
    
    // Search with debounce
    let searchTimeout;
    $('#seo-search').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            currentPage = 1;
            loadProducts();
        }, 300);
    });
    
    // Filter change
    $('#seo-filter-status').on('change', function() {
        currentPage = 1;
        loadProducts();
    });
    
    // Pagination
    $('#seo-prev-page').on('click', function() {
        if (currentPage > 1) {
            currentPage--;
            loadProducts();
        }
    });
    
    $('#seo-next-page').on('click', function() {
        if (currentPage < totalPages) {
            currentPage++;
            loadProducts();
        }
    });
    
    // Product selection
    $(document).on('click', '.seo-product-item', function() {
        const productId = $(this).data('product-id');
        selectProduct(productId);
    });
    
    // Character counters and live preview
    $('#seo-title').on('input', function() {
        $('#seo-title-count').text($(this).val().length);
        updatePreview();
    });
    
    $('#seo-description').on('input', function() {
        $('#seo-description-count').text($(this).val().length);
        updatePreview();
    });
    
    $('#seo-image').on('input', function() {
        updatePreview();
    });
    
    $('#seo-enabled').on('change', function() {
        updatePreview();
    });
    
    // Save SEO form
    $('#seo-editor-form').on('submit', function(e) {
        e.preventDefault();
        saveSeoSettings();
    });
    
    // Bulk edit toggle (placeholder for future enhancement)
    $('#bulk-seo-toggle').on('click', function() {
        alert('<?php _e('Bulk SEO editing feature coming soon!', 'productsync-merchant-for-importify'); ?>');
    });
    
    // Load products from API
    function loadProducts() {
        const search = $('#seo-search').val();
        const filter = $('#seo-filter-status').val();
        
        $('#seo-products-list').html('<div class="p-12 text-center"><i class="fas fa-spinner fa-pulse text-3xl text-indigo-400 mb-3"></i><p class="text-gray-500"><?php _e('Loading products...', 'productsync-merchant-for-importify'); ?></p></div>');
        
        $.ajax({
            url: importifyMerchant.ajaxUrl,
            type: 'POST',
            data: {
                action: 'importify_get_seo_products',
                nonce: importifyMerchant.nonce,
                page: currentPage,
                search: search,
                filter: filter
            },
            success: function(response) {
                if (response.success) {
                    products = response.data.products;
                    totalPages = response.data.total_pages;
                    currentPage = response.data.current_page;
                    
                    renderProductsList(products);
                    updatePagination();
                    $('#product-count-badge').text(products.length);
                } else {
                    $('#seo-products-list').html('<div class="p-12 text-center"><i class="fas fa-exclamation-triangle text-3xl text-amber-400 mb-3"></i><p class="text-gray-500">' + (response.data || '<?php _e('Error loading products', 'productsync-merchant-for-importify'); ?>') + '</p></div>');
                }
            },
            error: function() {
                $('#seo-products-list').html('<div class="p-12 text-center"><i class="fas fa-plug text-3xl text-red-400 mb-3"></i><p class="text-gray-500"><?php _e('Error loading products. Please try again.', 'productsync-merchant-for-importify'); ?></p></div>');
            }
        });
    }
    
    // Render products list with modern card design
    function renderProductsList(products) {
        if (products.length === 0) {
            $('#seo-products-list').html('<div class="p-12 text-center"><i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i><p class="text-gray-500"><?php _e('No imported products found.', 'productsync-merchant-for-importify'); ?></p></div>');
            return;
        }
        
        let html = '';
        products.forEach(function(product) {
            const seoEnabled = product.seo && product.seo.seo_enabled;
            const selectedClass = product.id === selectedProductId ? 'bg-indigo-50 border-l-4 border-indigo-500' : 'hover:bg-gray-50';
            
            html += '<div class="seo-product-item p-4 flex items-center gap-3 cursor-pointer transition-all ' + selectedClass + '" data-product-id="' + product.id + '">';
            html += '<div class="w-12 h-12 rounded-xl bg-gray-100 flex-shrink-0 overflow-hidden">';
            if (product.thumbnail) {
                html += '<img src="' + product.thumbnail + '" alt="" class="w-full h-full object-cover" />';
            } else {
                html += '<div class="w-full h-full flex items-center justify-center"><i class="fas fa-box text-gray-300"></i></div>';
            }
            html += '</div>';
            html += '<div class="flex-1 min-w-0">';
            html += '<p class="font-medium text-gray-800 truncate">' + escapeHtml(product.name) + '</p>';
            html += '<p class="text-xs text-gray-400 mt-0.5"><i class="far fa-hashtag text-xs mr-1"></i>' + (product.sku || '<?php _e('No SKU', 'productsync-merchant-for-importify'); ?>') + '</p>';
            html += '</div>';
            html += '<div class="flex-shrink-0">';
            if (seoEnabled) {
                html += '<span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700"><i class="fas fa-check-circle text-xs"></i> <?php _e('SEO On', 'productsync-merchant-for-importify'); ?></span>';
            } else {
                html += '<span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500"><i class="fas fa-circle text-xs"></i> <?php _e('SEO Off', 'productsync-merchant-for-importify'); ?></span>';
            }
            html += '</div>';
            html += '</div>';
        });
        
        $('#seo-products-list').html(html);
        
        // Re-select product if it was selected before
        if (selectedProductId) {
            $('.seo-product-item[data-product-id="' + selectedProductId + '"]').addClass('bg-indigo-50 border-l-4 border-indigo-500');
        }
    }
    
    // Update pagination controls
    function updatePagination() {
        $('#seo-current-page').text(currentPage);
        $('#seo-total-pages').text(totalPages);
        $('#seo-prev-page').prop('disabled', currentPage <= 1);
        $('#seo-next-page').prop('disabled', currentPage >= totalPages);
        
        if (totalPages > 1) {
            $('#seo-pagination').show();
        } else {
            $('#seo-pagination').hide();
        }
    }
    
    // Select a product
    function selectProduct(productId) {
        selectedProductId = productId;
        
        // Update UI selection
        $('.seo-product-item').removeClass('bg-indigo-50 border-l-4 border-indigo-500').addClass('hover:bg-gray-50');
        $('.seo-product-item[data-product-id="' + productId + '"]').removeClass('hover:bg-gray-50').addClass('bg-indigo-50 border-l-4 border-indigo-500');
        
        // Find product data
        const product = products.find(p => p.id === productId);
        if (!product) return;
        
        // Show preview content
        $('#seo-preview-empty').hide();
        $('#seo-preview-content').show();
        
        // Update product name in header
        $('#selected-product-name').text(product.name);
        
        // Fill form
        $('#seo-product-id').val(product.id);
        $('#seo-enabled').prop('checked', product.seo && product.seo.seo_enabled);
        $('#seo-title').val(product.seo ? (product.seo.seo_title || '') : '');
        $('#seo-description').val(product.seo ? (product.seo.seo_description || '') : '');
        $('#seo-image').val(product.seo ? (product.seo.seo_image || '') : '');
        $('#seo-keywords').val(product.seo ? (product.seo.seo_keywords || '') : '');
        
        // Update char counts
        $('#seo-title-count').text($('#seo-title').val().length);
        $('#seo-description-count').text($('#seo-description').val().length);
        
        // Update URL in preview
        $('#preview-url').text(product.permalink ? product.permalink.replace(/^https?:\/\/[^\/]+/, siteUrl) : siteUrl + '/product/...');
        
        // Update preview
        updatePreview();
        
        // Clear save status
        $('#seo-save-status').text('').removeClass('text-green-600 text-red-600');
    }
    
    // Update SEO preview in real-time
    function updatePreview() {
        const product = products.find(p => p.id === selectedProductId);
        if (!product) return;
        
        const titleRaw = $('#seo-title').val();
        const description = $('#seo-description').val() || '';
        const image = $('#seo-image').val() || product.thumbnail || '';
        const isEnabled = $('#seo-enabled').is(':checked');
        
        // For preview display, use title or fallback to product name
        const displayTitle = titleRaw && titleRaw.trim() !== '' ? titleRaw : (product.name || '');
        
        // Google preview
        if (displayTitle) {
            $('#preview-title').text(displayTitle + ' | ' + siteName);
        } else {
            $('#preview-title').text(siteName);
        }
        $('#preview-description').text(description || '<?php _e('No description set. Add a meta description to improve your search ranking.', 'productsync-merchant-for-importify'); ?>');
        
        // Social preview
        $('#preview-social-title').text(displayTitle || product.name);
        $('#preview-social-description').text(description || '<?php _e('No description set.', 'productsync-merchant-for-importify'); ?>');
        
        // Breadcrumb
        $('#preview-breadcrumb').text(displayTitle ? '<?php _e('Products', 'productsync-merchant-for-importify'); ?> › ' + displayTitle.substring(0, 30) : '<?php _e('Products', 'productsync-merchant-for-importify'); ?>');
        
        // Image preview
        if (image && image.trim() !== '') {
            $('#preview-image').attr('src', image).show();
            $('#preview-image-placeholder').hide();
        } else {
            $('#preview-image').hide();
            $('#preview-image-placeholder').show();
        }
        
        // Visual indication if SEO is disabled
        if (!isEnabled) {
            $('#preview-title').css('opacity', '0.6');
            $('#preview-description').css('opacity', '0.6');
            $('.google-preview-title').css('opacity', '0.6');
        } else {
            $('#preview-title').css('opacity', '1');
            $('#preview-description').css('opacity', '1');
        }
    }
    
    // Save SEO settings
    function saveSeoSettings() {
        const productId = $('#seo-product-id').val();
        if (!productId) return;
        
        const $btn = $('#seo-save-btn');
        const $status = $('#seo-save-status');
        
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-pulse"></i> <?php _e('Saving...', 'productsync-merchant-for-importify'); ?>');
        $status.text('').removeClass('text-green-600 text-red-600');
        
        $.ajax({
            url: importifyMerchant.ajaxUrl,
            type: 'POST',
            data: {
                action: 'importify_save_product_seo',
                nonce: importifyMerchant.nonce,
                product_id: productId,
                seo_enabled: $('#seo-enabled').is(':checked') ? 1 : 0,
                seo_title: $('#seo-title').val(),
                seo_description: $('#seo-description').val(),
                seo_image: $('#seo-image').val(),
                seo_keywords: $('#seo-keywords').val()
            },
            success: function(response) {
                $btn.prop('disabled', false).html('<i class="fas fa-save"></i> <?php _e('Save SEO Settings', 'productsync-merchant-for-importify'); ?>');
                
                if (response.success) {
                    $status.text('✓ <?php _e('Saved successfully', 'productsync-merchant-for-importify'); ?>').addClass('text-green-600');
                    
                    // Update local data
                    const product = products.find(p => p.id === parseInt(productId));
                    if (product) {
                        product.seo = {
                            seo_enabled: $('#seo-enabled').is(':checked'),
                            seo_title: $('#seo-title').val(),
                            seo_description: $('#seo-description').val(),
                            seo_image: $('#seo-image').val(),
                            seo_keywords: $('#seo-keywords').val()
                        };
                        renderProductsList(products);
                    }
                    
                    // Auto-hide success message after 3 seconds
                    setTimeout(function() {
                        $status.fadeOut(300, function() {
                            $status.text('').show();
                        });
                    }, 3000);
                } else {
                    $status.text('✗ ' + (response.data || '<?php _e('Error saving', 'productsync-merchant-for-importify'); ?>')).addClass('text-red-600');
                }
            },
            error: function() {
                $btn.prop('disabled', false).html('<i class="fas fa-save"></i> <?php _e('Save SEO Settings', 'productsync-merchant-for-importify'); ?>');
                $status.text('✗ <?php _e('Network error. Please try again.', 'productsync-merchant-for-importify'); ?>').addClass('text-red-600');
            }
        });
    }
    
    // Escape HTML helper
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});