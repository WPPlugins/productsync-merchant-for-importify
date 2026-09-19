jQuery(document).ready(function($) {
    let currentPage = 1;
    let changedProducts = {};
    
    // Tab switching
    $('.tab-btn').on('click', function() {
        const tab = $(this).data('tab');
        
        $('.tab-btn').removeClass('active');
        $(this).addClass('active');
        
        $('.tab-content').removeClass('active');
        $('#tab-' + tab).addClass('active');
        
        if (tab === 'discontinued') {
            loadDiscontinuedProducts();
        } else if (tab === 'active') {
            loadProducts();
        }
    });
    
    // Load discontinued products
    function loadDiscontinuedProducts() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_get_discontinued_products',
                nonce: importifyMerchant.nonce,
            },
            success: function(response) {
                if (response.success) {
                    displayDiscontinuedProducts(response.data.products);
                } else {
                    $('#discontinued-products-tbody').html('<tr><td colspan="7" style="text-align: center;"><p style="color: red;">' + response.data + '</p></td></tr>');
                }
            }
        });
    }
    
    // Display discontinued products
    function displayDiscontinuedProducts(products) {
        if (products.length === 0) {
            $('#discontinued-products-tbody').html('<tr><td colspan="7" style="text-align: center;"><p class="description">No discontinued products</p></td></tr>');
            return;
        }
        
        let html = '';
        products.forEach(product => {
            html += `
                <tr>
                    <td class="check-column"><input type="checkbox" class="discontinued-checkbox" value="${product.id}"></td>
                    <td>
                        <strong><a href="<?php echo admin_url('post.php?action=edit&post='); ?>${product.id}" target="_blank">${product.name}</a></strong>
                    </td>
                    <td>${product.sku}</td>
                    <td>${product.price}</td>
                    <td>${product.discontinued_date || '—'}</td>
                    <td><span class="status-badge discontinued"><?php _e('Discontinued', 'productsync-merchant-for-importify'); ?></span></td>
                    <td>
                        <button class="action-button delete" data-product-id="${product.id}">Delete</button>
                    </td>
                </tr>
            `;
        });
        
        $('#discontinued-products-tbody').html(html);
        
        // Attach delete handlers for discontinued products
        $('#discontinued-products-tbody').find('.action-button.delete').on('click', function() {
            const productId = $(this).data('product-id');
            if (confirm('<?php _e('Are you sure you want to delete this product?', 'productsync-merchant-for-importify'); ?>')) {
                deleteProduct(productId);
            }
        });
    }
    
    // Load imported products
    function loadProducts(page = 1) {
        currentPage = page;
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_get_imported_products',
                nonce: importifyMerchant.nonce,
                page: page,
            },
            success: function(response) {
                if (response.success) {
                    displayProducts(response.data.products, response.data.total, response.data.pages);
                } else {
                    $('#products-tbody').html('<tr><td colspan="8" style="text-align: center;"><p style="color: red;">' + response.data + '</p></td></tr>');
                }
            }
        });
    }
    
    // Display products in table with editable fields
    function displayProducts(products, total, pages) {
        if (products.length === 0) {
            $('#products-tbody').html('<tr><td colspan="7" style="text-align: center;"><p class="description">No imported products found</p></td></tr>');
            $('#pagination').hide();
            return;
        }

        const currencySymbol = '<?php echo $currency_symbol; ?>';
        
        // Sort products based on selected option
        const sortBy = $('#imported-sort-by').val();
        products.sort((a, b) => {
            const aStock = parseInt(a.stock) || 0;
            const bStock = parseInt(b.stock) || 0;
            const aPrice = parseFloat(a.price) || 0;
            const bPrice = parseFloat(b.price) || 0;
            const aName = (a.name || '').toLowerCase();
            const bName = (b.name || '').toLowerCase();
            
            switch(sortBy) {
                case 'high-stock':
                    // Products with stock first (highest to lowest)
                    return bStock - aStock;
                case 'name-asc':
                    return aName.localeCompare(bName);
                case 'name-desc':
                    return bName.localeCompare(aName);
                case 'price-low':
                    return aPrice - bPrice;
                case 'price-high':
                    return bPrice - aPrice;
                case 'low-stock':
                default:
                    // Low stock first (lowest to highest)
                    return aStock - bStock;
            }
        });
        
        let html = '';
        products.forEach(product => {
            const status = product.status === 'publish' ? 'publish' : 'draft';
            const statusLabel = status === 'publish' ? '<?php _e('Published', 'productsync-merchant-for-importify'); ?>' : '<?php _e('Draft', 'productsync-merchant-for-importify'); ?>';
            const stock = parseInt(product.stock);
            const isUnmanaged = stock === 999; // Special value for unmanaged stock
            const displayStock = isUnmanaged ? '∞' : (isNaN(stock) ? '0' : stock);
            const rowClass = (!isUnmanaged && stock === 0) ? 'out-of-stock' : '';
            const stockClass = isUnmanaged ? 'unmanaged-stock' : (stock === 0 ? 'zero-stock' : '');
            const productType = product.type || 'simple';
            const typeLabel = productType === 'variable' ? ' <small>(Variable)</small>' : '';
            
            html += `
                <tr class="${rowClass}">
                    <td>
                        <strong><a href="<?php echo admin_url('post.php?action=edit&post='); ?>${product.id}" target="_blank">${product.name}</a></strong>${typeLabel}
                    </td>
                    <td>${product.sku}</td>
                    <td><strong>${currencySymbol}${parseFloat(product.price || 0).toFixed(2).replace('.', ',')}</strong></td>
                    <td>
                        <div style="display: flex; flex-direction: column; gap: 5px;">
                            <input type="number" step="0.01" class="price-input" data-product-id="${product.id}" data-original-price="${product.price}" placeholder="<?php _e('New price', 'productsync-merchant-for-importify'); ?>" ${productType === 'variable' ? 'disabled' : ''}>
                            ${productType === 'variable' ? `<small style="color: #d32f2f; font-weight: 600;">⚠️ Variable product - will override all variant prices</small>` : ''}
                        </div>
                    </td>
                    <td><strong class="${stockClass}">${displayStock}</strong></td>
                    <td>
                        <input type="number" step="1" class="stock-input" data-product-id="${product.id}" data-original-stock="${stock}" placeholder="<?php _e('New stock', 'productsync-merchant-for-importify'); ?>" ${isUnmanaged ? 'title="Stock management disabled"' : ''}>
                    </td>
                    <td><span class="status-badge ${status}">${statusLabel}</span></td>
                </tr>
            `;
        });
        
        $('#products-tbody').html(html);
        
        // Update pagination
        $('#current-page').text(currentPage);
        $('#total-pages').text(pages);
        $('#pagination').toggle(pages > 1);
        
        // Attach event handlers for input changes
        attachInputHandlers();
    }
    
    // Track changes in input fields
    function attachInputHandlers() {
        $('.price-input, .stock-input').on('change', function() {
            const productId = $(this).data('product-id');
            const inputType = $(this).hasClass('price-input') ? 'price' : 'stock';
            const newValue = $(this).val();
            
            if (newValue) {
                if (!changedProducts[productId]) {
                    changedProducts[productId] = {};
                }
                changedProducts[productId][inputType] = newValue;
                showSaveButton();
            }
        });
    }
    
    // Show save button when there are changes
    function showSaveButton() {
        if (Object.keys(changedProducts).length > 0) {
            $('#save-all-changes').show();
        }
    }
    
    // Save all changes
    $('#save-all-changes').on('click', function() {
        const button = $(this);
        button.prop('disabled', true).text('<?php _e('Saving...', 'productsync-merchant-for-importify'); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_save_bulk_changes',
                nonce: importifyMerchant.nonce,
                changes: changedProducts,
            },
            success: function(response) {
                button.prop('disabled', false).text('<?php _e('Save All Changes', 'productsync-merchant-for-importify'); ?>');
                
                if (response.success) {
                    alert('<?php _e('Changes saved successfully!', 'productsync-merchant-for-importify'); ?>');
                    changedProducts = {};
                    button.hide();
                    loadProducts(currentPage);
                } else {
                    alert('<?php _e('Error saving changes:', 'productsync-merchant-for-importify'); ?> ' + response.data);
                }
            },
            error: function() {
                button.prop('disabled', false).text('<?php _e('Save All Changes', 'productsync-merchant-for-importify'); ?>');
                alert('<?php _e('Connection error', 'productsync-merchant-for-importify'); ?>');
            }
        });
    });
    
    // Delete product
    function deleteProduct(productId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_delete_product',
                nonce: importifyMerchant.nonce,
                product_id: productId,
            },
            success: function(response) {
                if (response.success) {
                    loadProducts(currentPage);
                } else {
                    alert('Error: ' + response.data);
                }
            }
        });
    }
    
    // Modal close
    $('#close-modal, .modal-close').on('click', function() {
        $('#product-sync-modal').hide();
    });
    
    // Pagination
    $('#prev-page').on('click', function() {
        if (currentPage > 1) loadProducts(currentPage - 1);
    });
    
    $('#next-page').on('click', function() {
        const totalPages = parseInt($('#total-pages').text());
        if (currentPage < totalPages) loadProducts(currentPage + 1);
    });
    
    // Sort change handler for imported products
    $('#imported-sort-by').on('change', function() {
        loadProducts(currentPage);
    });
    
    // Load products on page load
    loadProducts();
    
    // ===== REFERENCE TABLE FUNCTIONALITY =====
    let refProducts = [];
    let refFilteredProducts = [];
    let refCurrentPage = 1;
    let refProductsPerPage = 20;
    
    // Load reference products from supplier
    function loadRefProducts() {
        $('#ref-loading-spinner').show();
        $('#ref-products-container').html('');
        
        const selectedSupplier = $('#ref-supplier-filter').val();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_merchant_fetch_products',
                nonce: importifyMerchant.nonce,
                supplier_id: selectedSupplier || '',
                page: refCurrentPage
            },
            success: function(response) {
                $('#ref-loading-spinner').hide();
                if (response.success) {
                    // Check if account is deactivated - hide the entire reference section
                    if (response.data.account_deactivated) {
                        $('.reference-supplier-catalog').hide();
                        return;
                    }
                    
                    // Check if some suppliers are deactivated but not all
                    if (response.data.some_deactivated && response.data.deactivated_suppliers) {
                        const deactivatedList = response.data.deactivated_suppliers.join(', ');
                        console.log('Some suppliers have deactivated accounts:', deactivatedList);
                    }
                    
                    refProducts = response.data.products || response.data || [];
                    populateRefFiltersFromProducts();
                    displayRefProducts();
                } else {
                    $('#ref-products-container').html('<p class="info-message">No supplier products found</p>');
                }
            },
            error: function() {
                $('#ref-loading-spinner').hide();
                $('#ref-products-container').html('<p class="info-message">Error loading products</p>');
            }
        });
    }
    
    // Populate filters from loaded products
    function populateRefFiltersFromProducts() {
        const categories = new Set();
        const brands = new Set();
        
        refProducts.forEach(product => {
            const filtering = product.importify_meta?.filtering_metadata || {};
            if (filtering.category) categories.add(filtering.category);
            if (filtering.brand) brands.add(filtering.brand);
        });
        
        $('#ref-category-filter').empty().append('<option value="">All Categories</option>');
        $('#ref-brand-filter').empty().append('<option value="">All Brands</option>');
        
        categories.forEach(cat => {
            $('#ref-category-filter').append(`<option value="${cat}">${cat}</option>`);
        });
        
        brands.forEach(brand => {
            $('#ref-brand-filter').append(`<option value="${brand}">${brand}</option>`);
        });
    }
    
    // Display reference products table
    function displayRefProducts() {
        applyRefFiltersAndSort();
        
        const start = (refCurrentPage - 1) * refProductsPerPage;
        const end = start + refProductsPerPage;
        const paginatedProducts = refFilteredProducts.slice(start, end);
        
        if (paginatedProducts.length === 0) {
            $('#ref-products-container').html(
                '<p class="info-message">No products found</p>'
            );
            $('#ref-pagination-controls').hide();
            return;
        }
        
        let html = '<table class="ref-products-table"><thead><tr>' +
            '<th>Title</th>' +
            '<th style="width: 100px;">Price</th>' +
            '<th style="width: 80px;">SKU</th>' +
            '<th style="width: 120px;">Supplier</th>' +
            '<th style="width: 120px;">Category</th>' +
            '<th style="width: 80px;">Brand</th>' +
            '<th style="width: 80px;">Tags</th>' +
            '<th style="width: 80px;">Variants</th>' +
            '<th style="width: 80px;">Stock</th>' +
            '</tr></thead><tbody>';
        
        paginatedProducts.forEach(product => {
            const wc = product.woocommerce || {};
            const shopify = product.shopify || {};
            const meta = product.importify_meta || {};
            const filtering = meta.filtering_metadata || {};
            
            // Get price and currency symbol from WooCommerce section or Shopify section
            let price = '0';
            let priceRange = null; // For variable products
            let currencySymbol = '$';
            
            // Try WooCommerce first - use regular price
            if (wc.regular_price && parseFloat(wc.regular_price) > 0) {
                price = wc.regular_price;
            } else if (wc.sale_price && parseFloat(wc.sale_price) > 0) {
                price = wc.sale_price;
            } else if (shopify.pricing?.original_price && parseFloat(shopify.pricing.original_price) > 0) {
                price = shopify.pricing.original_price;
            } else if (shopify.pricing?.supplier_regular_price && parseFloat(shopify.pricing.supplier_regular_price) > 0) {
                price = shopify.pricing.supplier_regular_price;
            } else if (meta.pricing_info?.base_price && parseFloat(meta.pricing_info.base_price) > 0) {
                price = meta.pricing_info.base_price;
            } else if (wc.variants && Array.isArray(wc.variants) && wc.variants.length > 0) {
                // For variable products, get the price range from variants
                const variantPrices = wc.variants
                    .map(v => parseFloat(v.regular_price || v.price || 0))
                    .filter(p => p > 0)
                    .sort((a, b) => a - b);
                if (variantPrices.length > 0) {
                    const minPrice = variantPrices[0];
                    const maxPrice = variantPrices[variantPrices.length - 1];
                    price = minPrice;
                    if (minPrice !== maxPrice) {
                        priceRange = { min: minPrice, max: maxPrice };
                    }
                }
            } else if (shopify.variants && Array.isArray(shopify.variants) && shopify.variants.length > 0) {
                // Fallback to Shopify variants
                const shopifyPrices = shopify.variants
                    .map(v => parseFloat(v.regular_price || v.price || 0))
                    .filter(p => p > 0)
                    .sort((a, b) => a - b);
                if (shopifyPrices.length > 0) {
                    const minPrice = shopifyPrices[0];
                    const maxPrice = shopifyPrices[shopifyPrices.length - 1];
                    price = minPrice;
                    if (minPrice !== maxPrice) {
                        priceRange = { min: minPrice, max: maxPrice };
                    }
                }
            }
            
            // Get currency symbol
            if (wc.currency_symbol) {
                currencySymbol = wc.currency_symbol;
            } else if (shopify.currency_symbol) {
                currencySymbol = shopify.currency_symbol;
            } else if (meta.pricing_info?.currency_symbol) {
                currencySymbol = meta.pricing_info.currency_symbol;
            }
            
            // Decode HTML entities if present (like &#36; for $)
            const textarea = document.createElement('textarea');
            textarea.innerHTML = currencySymbol;
            currencySymbol = textarea.value || currencySymbol;
            
            const stock = wc.stock_quantity !== undefined && wc.stock_quantity !== null ? wc.stock_quantity : (meta.stock_info?.stock_quantity || '0');
            
            // Get categories from categories_detailed array
            let categoryText = 'N/A';
            if (wc.categories_detailed && Array.isArray(wc.categories_detailed) && wc.categories_detailed.length > 0) {
                categoryText = wc.categories_detailed.map(cat => cat.name).join(', ');
            } else if (filtering.category) {
                categoryText = filtering.category;
            } else if (filtering.categories_detailed && Array.isArray(filtering.categories_detailed) && filtering.categories_detailed.length > 0) {
                categoryText = filtering.categories_detailed.map(cat => cat.name).join(', ');
            }
            
            const brand = filtering.brand || wc.brand || 'N/A';
            
            // Get tags from tags_detailed array
            let tagsText = 'N/A';
            if (wc.tags_detailed && Array.isArray(wc.tags_detailed) && wc.tags_detailed.length > 0) {
                tagsText = wc.tags_detailed.map(tag => tag.name).join(', ');
            } else if (filtering.tags_detailed && Array.isArray(filtering.tags_detailed) && filtering.tags_detailed.length > 0) {
                tagsText = filtering.tags_detailed.map(tag => tag.name).join(', ');
            } else if (filtering.tags && Array.isArray(filtering.tags)) {
                tagsText = filtering.tags.join(', ');
            } else if (filtering.tag) {
                tagsText = filtering.tag;
            }
            
            const sku = wc.sku || '';
            const title = wc.title || wc.name || '';
            const supplierName = product._supplier_name || 'Unknown';
            const variants = wc.variants && Array.isArray(wc.variants) ? wc.variants.length : 0;
            const hasVariants = variants > 0;
            
            // Display price or price range for variable products
            let priceDisplay = `${currencySymbol}${parseFloat(price).toFixed(2)}`;
            if (priceRange) {
                priceDisplay = `${currencySymbol}${parseFloat(priceRange.min).toFixed(2)} - ${currencySymbol}${parseFloat(priceRange.max).toFixed(2)}`;
            }
            
            html += `<tr>
                <td><span class="ref-product-name">${escapeHtml(title)}</span><br><span class="ref-product-sku"><code>${sku}</code></span></td>
                <td><span class="ref-product-price">${priceDisplay}</span></td>
                <td>${sku}</td>
                <td><span>${escapeHtml(supplierName)}</span></td>
                <td>${escapeHtml(categoryText)}</td>
                <td>${escapeHtml(brand)}</td>
                <td>${escapeHtml(tagsText)}</td>
                <td>${hasVariants ? `<span class="ref-badge ref-badge-variants">${variants} variant${variants !== 1 ? 's' : ''}</span>` : '<span class="ref-badge ref-badge-simple">Simple</span>'}</td>
                <td class="ref-product-stock">${stock}</td>
            </tr>`;
        });
        
        html += '</tbody></table>';
        $('#ref-products-container').html(html);
        
        // Update pagination
        const totalPages = Math.ceil(refFilteredProducts.length / refProductsPerPage);
        $('#ref-current-page').text(refCurrentPage);
        $('#ref-total-pages').text(totalPages);
        $('#ref-pagination-controls').toggle(totalPages > 1);
    }
    
    // Apply filters and sort to reference table
    function applyRefFiltersAndSort() {
        let filtered = refProducts;
        
        const search = $('#ref-product-search').val().toLowerCase();
        if (search) {
            filtered = filtered.filter(p => {
                const wc = p.woocommerce || {};
                const text = `${wc.name} ${wc.sku}`.toLowerCase();
                return text.includes(search);
            });
        }
        
        const supplier = $('#ref-supplier-filter').val();
        if (supplier) {
            filtered = filtered.filter(p => {
                return p._supplier_id === supplier;
            });
        }
        
        const category = $('#ref-category-filter').val();
        if (category) {
            filtered = filtered.filter(p => {
                const cat = p.importify_meta?.filtering_metadata?.category;
                return cat === category;
            });
        }
        
        const brand = $('#ref-brand-filter').val();
        if (brand) {
            filtered = filtered.filter(p => {
                const b = p.importify_meta?.filtering_metadata?.brand;
                return b === brand;
            });
        }
        
        const sortBy = $('#ref-sort-by').val();
        switch(sortBy) {
            case 'price-low':
                filtered.sort((a, b) => parseFloat(a.woocommerce?.pricing?.original_price || 0) - parseFloat(b.woocommerce?.pricing?.original_price || 0));
                break;
            case 'price-high':
                filtered.sort((a, b) => parseFloat(b.woocommerce?.pricing?.original_price || 0) - parseFloat(a.woocommerce?.pricing?.original_price || 0));
                break;
            case 'name-asc':
                filtered.sort((a, b) => (a.woocommerce?.name || '').localeCompare(b.woocommerce?.name || ''));
                break;
            case 'name-desc':
                filtered.sort((a, b) => (b.woocommerce?.name || '').localeCompare(a.woocommerce?.name || ''));
                break;
            case 'oldest':
                filtered.sort((a, b) => new Date(a.importify_meta?.created_at) - new Date(b.importify_meta?.created_at));
                break;
            case 'newest':
            default:
                filtered.sort((a, b) => new Date(b.importify_meta?.created_at) - new Date(a.importify_meta?.created_at));
        }
        
        refFilteredProducts = filtered;
        refCurrentPage = 1;
    }
    
    // Reference table event handlers
    $('#ref-refresh-products').on('click', loadRefProducts);
    
    $('#ref-supplier-filter').on('change', function() {
        refCurrentPage = 1;
        $('#ref-category-filter').empty().append('<option value="">All Categories</option>');
        $('#ref-brand-filter').empty().append('<option value="">All Brands</option>');
        loadRefProducts();
    });
    
    $('#ref-clear-filters').on('click', function() {
        $('#ref-product-search').val('');
        $('#ref-category-filter, #ref-brand-filter, #ref-supplier-filter').val('');
        $('#ref-sort-by').val('newest');
        displayRefProducts();
    });
    
    $('#ref-product-search, #ref-category-filter, #ref-brand-filter, #ref-sort-by').on('change keyup', displayRefProducts);
    
    $('#ref-products-per-page').on('change', function() {
        refProductsPerPage = parseInt($(this).val());
        refCurrentPage = 1;
        displayRefProducts();
    });
    
    $('#ref-prev-page').on('click', function() {
        if (refCurrentPage > 1) {
            refCurrentPage--;
            displayRefProducts();
            window.scrollTo(0, 0);
        }
    });
    
    $('#ref-next-page').on('click', function() {
        const totalPages = Math.ceil(refFilteredProducts.length / refProductsPerPage);
        if (refCurrentPage < totalPages) {
            refCurrentPage++;
            displayRefProducts();
            window.scrollTo(0, 0);
        }
    });
    
    // Helper function to escape HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Load reference products on page load
    loadRefProducts();
});


//

document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".accordion-header").forEach(button => {
        button.addEventListener("click", () => {
            const content = document.getElementById(
                button.getAttribute("aria-controls")
            );

            const isOpen = button.getAttribute("aria-expanded") === "true";

            // Close all others (optional — remove if you want multiple open)
            document.querySelectorAll(".accordion-header").forEach(btn => {
                btn.setAttribute("aria-expanded", "false");
            });
            document.querySelectorAll(".accordion-content").forEach(panel => {
                panel.hidden = true;
            });

            // Toggle current
            button.setAttribute("aria-expanded", !isOpen);
            content.hidden = isOpen;
        });
    });
});