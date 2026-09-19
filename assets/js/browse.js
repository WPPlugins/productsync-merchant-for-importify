(function($) {
    'use strict';
    
    var currentPage = 1;
    var selectedProducts = [];
    
    // Supplier selection change
    $('#supplier-select').on('change', function() {
        var supplierId = $(this).val();
        if (supplierId) {
            loadFilters(supplierId);
            loadProducts(supplierId);
            $('.filters-section, .markup-section, .products-section').show();
        } else {
            $('.filters-section, .markup-section, .products-section').hide();
        }
    });
    
    // Filter application
    $('#apply-filters').on('click', function() {
        loadProducts();
    });
    
    $('#reset-filters').on('click', function() {
        $('#filter-category, #filter-collection, #filter-brand').val('');
        $('#filter-sort').val('newest');
        loadProducts();
    });
    
    // Select all products
    $('#select-all').on('change', function() {
        $('.product-card input[type="checkbox"]').prop('checked', this.checked);
        updateSelectedCount();
    });
    
    // Individual product selection
    $(document).on('change', '.product-card input[type="checkbox"]', function() {
        updateSelectedCount();
    });
    
    // Import to draft
    $('#import-to-draft').on('click', function() {
        importProducts(false);
    });
    
    // Import and publish
    $('#import-and-publish').on('click', function() {
        importProducts(true);
    });
    
    // Pagination
    $('#prev-page').on('click', function() {
        if (currentPage > 1) {
            currentPage--;
            loadProducts();
        }
    });
    
    $('#next-page').on('click', function() {
        currentPage++;
        loadProducts();
    });
    
    // Markup type change
    $('input[name="markup-type"]').on('change', function() {
        $('#markup-add, #markup-subtract').hide();
        if ($(this).val() === 'add') {
            $('#markup-add').show();
        } else if ($(this).val() === 'subtract') {
            $('#markup-subtract').show();
        }
    });
    
    function loadFilters(supplierId) {
        // Load categories
        $.ajax({
            url: importifyMerchant.ajaxUrl,
            type: 'POST',
            data: {
                action: 'importify_merchant_fetch_categories',
                nonce: importifyMerchant.nonce,
                supplier_id: supplierId
            },
            success: function(response) {
                if (response.success) {
                    var options = '<option value=""><?php _e('All Categories', 'productsync-merchant-for-importify'); ?></option>';
                    if (response.data.categories) {
                        $.each(response.data.categories, function(i, cat) {
                            options += '<option value="' + escapeHtml(cat) + '">' + escapeHtml(cat) + '</option>';
                        });
                    }
                    $('#filter-category').html(options);
                }
            }
        });
        
        // Load collections
        $.ajax({
            url: importifyMerchant.ajaxUrl,
            type: 'POST',
            data: {
                action: 'importify_merchant_fetch_collections',
                nonce: importifyMerchant.nonce,
                supplier_id: supplierId
            },
            success: function(response) {
                if (response.success) {
                    var options = '<option value=""><?php _e('All Collections', 'productsync-merchant-for-importify'); ?></option>';
                    if (response.data.collections) {
                        $.each(response.data.collections, function(i, coll) {
                            options += '<option value="' + escapeHtml(coll) + '">' + escapeHtml(coll) + '</option>';
                        });
                    }
                    $('#filter-collection').html(options);
                }
            }
        });
        
        // Load brands
        $.ajax({
            url: importifyMerchant.ajaxUrl,
            type: 'POST',
            data: {
                action: 'importify_merchant_fetch_brands',
                nonce: importifyMerchant.nonce,
                supplier_id: supplierId
            },
            success: function(response) {
                if (response.success) {
                    var options = '<option value=""><?php _e('All Brands', 'productsync-merchant-for-importify'); ?></option>';
                    if (response.data.brands) {
                        $.each(response.data.brands, function(i, brand) {
                            options += '<option value="' + escapeHtml(brand) + '">' + escapeHtml(brand) + '</option>';
                        });
                    }
                    $('#filter-brand').html(options);
                }
            }
        });
    }
    
    function loadProducts(supplierId) {
        supplierId = supplierId || $('#supplier-select').val();
        if (!supplierId) return;
        
        var filters = {
            category: $('#filter-category').val(),
            collection: $('#filter-collection').val(),
            brand: $('#filter-brand').val(),
            sort: $('#filter-sort').val(),
            page: currentPage,
            limit: 20
        };
        
        $('#products-list').html('<p class="loading"><?php _e('Loading products...', 'productsync-merchant-for-importify'); ?></p>');
        
        $.ajax({
            url: importifyMerchant.ajaxUrl,
            type: 'POST',
            data: {
                action: 'importify_merchant_fetch_products',
                nonce: importifyMerchant.nonce,
                supplier_id: supplierId,
                filters: filters
            },
            success: function(response) {
                if (response.success) {
                    renderProducts(response.data.products);
                    $('#page-info').text('Page ' + response.data.page);
                } else {
                    $('#products-list').html('<p class="error">' + (response.data.error || '<?php _e('Failed to load products', 'productsync-merchant-for-importify'); ?>') + '</p>');
                }
            },
            error: function() {
                $('#products-list').html('<p class="error"><?php _e('An error occurred', 'productsync-merchant-for-importify'); ?></p>');
            }
        });
    }
    
    function renderProducts(products) {
        var html = '';
        
        if (!products || products.length === 0) {
            html = '<p><?php _e('No products found', 'productsync-merchant-for-importify'); ?></p>';
        } else {
            $.each(products, function(i, product) {
                var price = parseFloat(product.price).toFixed(2);
                html += '<div class="product-card">';
                html += '<label><input type="checkbox" class="product-checkbox" data-product=\'' + JSON.stringify(product).replace(/'/g, '&#39;') + '\' /> Select</label>';
                html += '<h4>' + escapeHtml(product.name) + '</h4>';
                html += '<div class="product-price">$' + price + '</div>';
                if (product.sku) html += '<div class="product-meta"><strong>SKU:</strong> ' + escapeHtml(product.sku) + '</div>';
                if (product.category) html += '<div class="product-meta"><strong>Category:</strong> ' + escapeHtml(product.category) + '</div>';
                if (product.stock !== undefined) html += '<div class="product-meta"><strong>Stock:</strong> ' + product.stock + '</div>';
                html += '</div>';
            });
        }
        
        $('#products-list').html(html);
    }
    
    function updateSelectedCount() {
        var count = $('.product-card input[type="checkbox"]:checked').length;
        $('#import-to-draft, #import-and-publish').prop('disabled', count === 0);
        $('#import-to-draft').text('<?php _e('Import to Draft', 'productsync-merchant-for-importify'); ?>' + ' (' + count + ')');
        $('#import-and-publish').text('<?php _e('Import & Publish', 'productsync-merchant-for-importify'); ?>' + ' (' + count + ')');
    }
    
    function importProducts(publish) {
        var products = [];
        var supplierId = $('#supplier-select').val();
        var markupType = $('input[name="markup-type"]:checked').val();
        var markupValue = 0;
        
        if (markupType === 'add') {
            markupValue = parseFloat($('#markup-add').val()) || 0;
        } else if (markupType === 'subtract') {
            markupValue = parseFloat($('#markup-subtract').val()) || 0;
        }
        
        $('.product-card input[type="checkbox"]:checked').each(function() {
            products.push(JSON.parse($(this).data('product')));
        });
        
        if (products.length === 0) {
            alert('<?php _e('Please select products to import', 'productsync-merchant-for-importify'); ?>');
            return;
        }
        
        $('#import-to-draft, #import-and-publish').prop('disabled', true);
        if (publish) {
            $('#import-and-publish').text('<?php _e('Importing...', 'productsync-merchant-for-importify'); ?>');
        } else {
            $('#import-to-draft').text('<?php _e('Importing...', 'productsync-merchant-for-importify'); ?>');
        }
        
        $.ajax({
            url: importifyMerchant.ajaxUrl,
            type: 'POST',
            data: {
                action: 'importify_merchant_import_products',
                nonce: importifyMerchant.nonce,
                supplier_id: supplierId,
                products: products,
                markup_type: markupType,
                markup_value: markupValue,
                publish: publish ? '1' : '0'
            },
            success: function(response) {
                if (response.success) {
                    showMessage('import', response.data.imported + ' products imported successfully!', 'success');
                    $('.product-card input[type="checkbox"]').prop('checked', false);
                    updateSelectedCount();
                    setTimeout(function() {
                        window.location.href = '<?php echo admin_url('admin.php?page=productsync-merchant-for-importify-products'); ?>';
                    }, 2000);
                } else {
                    showMessage('import', response.data || '<?php _e('Import failed', 'productsync-merchant-for-importify'); ?>', 'error');
                }
            },
            error: function() {
                showMessage('import', '<?php _e('An error occurred', 'productsync-merchant-for-importify'); ?>', 'error');
            },
            complete: function() {
                $('#import-to-draft, #import-and-publish').prop('disabled', false);
                $('#import-to-draft').text('<?php _e('Import to Draft', 'productsync-merchant-for-importify'); ?>');
                $('#import-and-publish').text('<?php _e('Import & Publish', 'productsync-merchant-for-importify'); ?>');
            }
        });
    }
    
    function showMessage(type, message, status) {
        var $msg = $('#import-message');
        $msg.removeClass('success error').addClass(status).text(message).show();
        setTimeout(function() {
            $msg.fadeOut();
        }, 5000);
    }
    
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    // Load supplier on initial page load
    if ($('#supplier-select').val()) {
        $('#supplier-select').trigger('change');
    }
})(jQuery);