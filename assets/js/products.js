jQuery(document).ready(function($) {
    const nonceValue = importifyMerchant && importifyMerchant.nonce ? importifyMerchant.nonce : '';
    
    // ===== API CONFIGURATION =====
    // Configure the Django API endpoint for marketplace
    // This should be set from WordPress settings (options/admin)
    const API_CONFIG = {
        baseUrl: importifyMerchant?.api_base_url || 'https://importify.co.za',
        marketplaceEndpoint: '/api/v2/marketplace/suppliers-with-products/'
    };
    
    function getMarketplaceApiUrl(params = {}) {
        const url = new URL(API_CONFIG.baseUrl + API_CONFIG.marketplaceEndpoint);
        Object.keys(params).forEach(key => url.searchParams.append(key, params[key]));
        return url.toString();
    }
    
    // Helper function to escape HTML
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function getProductSupplierName(product) {
        return product._supplier_name || product.importify_meta?.supplier_name || product.importify_meta?.supplier_info?.supplier_name || '';
    }

    function getProductTitle(product) {
        return product.woocommerce?.title || product.woocommerce?.name || product.title || '';
    }

    function getProductPrice(product) {
        const wc = product.woocommerce || {};
        const meta = product.importify_meta || {};

        const toNumber = (value) => {
            const n = parseFloat(value);
            return Number.isFinite(n) ? n : 0;
        };

        // Prefer WooCommerce regular prices only (ignore sale prices).
        let price = 0;
        const regular = toNumber(wc.regular_price);
        if (regular > 0) {
            price = regular;
        }

        // Variable product fallback: use the lowest valid variant regular price.
        if (price <= 0 && Array.isArray(wc.variants) && wc.variants.length > 0) {
            const variantPrices = wc.variants
                .map(v => {
                    const variantRegular = toNumber(v.regular_price);
                    const variantBase = toNumber(v.price);
                    return variantRegular > 0 ? variantRegular : variantBase;
                })
                .filter(v => v > 0)
                .sort((a, b) => a - b);

            if (variantPrices.length > 0) {
                price = variantPrices[0];
            }
        }

        // Fallbacks from metadata/legacy pricing payloads.
        if (price <= 0) {
            const metaPrice = toNumber(meta.pricing_info?.base_price);
            if (metaPrice > 0) {
                price = metaPrice;
            }
        }

        if (price <= 0 && wc.pricing) {
            const legacyPrice = toNumber(wc.pricing.original_price || wc.pricing.regular_price);
            if (legacyPrice > 0) {
                price = legacyPrice;
            }
        }

        return price;
    }

    function getProductCreatedAt(product) {
        return product.importify_meta?.created_at || product.created_at || product.woocommerce?.date_created || '';
    }

    function getProductPlatform(product) {
        return product._platform || product.importify_meta?.platform || 'unknown';
    }

    function getProductCategory(product) {
        const wc = product.woocommerce || {};
        const meta = product.importify_meta || {};

        const categoryMeta = meta.filtering_metadata?.category;

        // Handle category when it's a non-empty string.
        if (typeof categoryMeta === 'string' && categoryMeta.trim() !== '') {
            return categoryMeta.trim();
        }

        // Handle category when it's an array.
        if (Array.isArray(categoryMeta) && categoryMeta.length > 0) {
            const categoryNames = categoryMeta
                .map(c => (typeof c === 'string' ? c : (c?.name || '')))
                .filter(Boolean);
            if (categoryNames.length > 0) {
                return categoryNames.join(', ');
            }
        }

        // Fall back to categories_detailed from woocommerce block.
        if (Array.isArray(wc.categories_detailed) && wc.categories_detailed.length > 0) {
            const categoryNames = wc.categories_detailed
                .map(c => c?.name || '')
                .filter(Boolean);
            if (categoryNames.length > 0) {
                return categoryNames.join(', ');
            }
        }

        // Final fallback
        return 'N/A';
    }

    function getProductBrand(product) {
        const wc = product.woocommerce || {};
        const meta = product.importify_meta || {};
        
        // Try filtering_metadata first
        if (meta.filtering_metadata?.brand) {
            return meta.filtering_metadata.brand;
        }
        
        // Fall back to woocommerce.brand
        if (wc.brand) {
            return wc.brand;
        }
        
        return 'N/A';
    }

    function getProductTags(product) {
        const wc = product.woocommerce || {};
        const meta = product.importify_meta || {};

        // Try filtering_metadata.tags first (must be non-empty array).
        if (Array.isArray(meta.filtering_metadata?.tags) && meta.filtering_metadata.tags.length > 0) {
            const tags = meta.filtering_metadata.tags
                .map(t => (typeof t === 'string' ? t : (t?.name || '')))
                .filter(Boolean);
            if (tags.length > 0) {
                return tags.join(', ');
            }
        }

        // Fall back to tags_detailed (must be non-empty array).
        if (Array.isArray(wc.tags_detailed) && wc.tags_detailed.length > 0) {
            const tags = wc.tags_detailed
                .map(t => t?.name || t)
                .filter(Boolean);
            if (tags.length > 0) {
                return tags.join(', ');
            }
        }

        // Single tag fallback
        if (typeof meta.filtering_metadata?.tag === 'string' && meta.filtering_metadata.tag.trim() !== '') {
            return meta.filtering_metadata.tag.trim();
        }

        return 'N/A';
    }

    function getImageUrlFromEntry(entry) {
        if (!entry) {
            return '';
        }

        if (typeof entry === 'string') {
            return entry;
        }

        if (typeof entry === 'object') {
            return entry.full || entry.medium || entry.thumb || entry.src || entry.url || '';
        }

        return '';
    }

    function getProductImage(product) {
        const wc = product.woocommerce || {};

        // Primary image list
        if (Array.isArray(wc.images) && wc.images.length > 0) {
            const url = getImageUrlFromEntry(wc.images[0]);
            if (url) {
                return url;
            }
        }

        // Detailed image list fallback
        if (Array.isArray(wc.images_detailed) && wc.images_detailed.length > 0) {
            const url = getImageUrlFromEntry(wc.images_detailed[0]);
            if (url) {
                return url;
            }
        }

        // Supplier fallback image list
        if (Array.isArray(wc.fallback_images) && wc.fallback_images.length > 0) {
            const url = getImageUrlFromEntry(wc.fallback_images[0]);
            if (url) {
                return url;
            }
        }

        // SEO image fallback
        if (wc.seo_image_url) {
            return wc.seo_image_url;
        }

        // Final fallback from top-level product fields
        if (product.shopify?.images && Array.isArray(product.shopify.images) && product.shopify.images.length > 0) {
            return getImageUrlFromEntry(product.shopify.images[0]);
        }

        return '';
    }

    function getProductStock(product) {
        const wc = product.woocommerce || {};
        const meta = product.importify_meta || {};

        const stockQuantity = parseInt(wc.stock_quantity, 10);
        if (Number.isFinite(stockQuantity) && stockQuantity > 0) {
            return stockQuantity;
        }

        // Variable product fallback: sum variant stock quantities.
        if (Array.isArray(wc.variants) && wc.variants.length > 0) {
            let total = 0;
            wc.variants.forEach(variant => {
                const variantStock = parseInt(variant?.stock?.quantity ?? variant?.stock_quantity ?? 0, 10);
                if (Number.isFinite(variantStock) && variantStock > 0) {
                    total += variantStock;
                }
            });

            if (total > 0) {
                return total;
            }
        }

        const metaStock = parseInt(meta.stock_info?.stock_quantity, 10);
        if (Number.isFinite(metaStock) && metaStock >= 0) {
            return metaStock;
        }

        return 0;
    }

    function resetMarketplaceSupplierFilter() {
        $('#supplier-search').empty().append('<option value="">All Marketplace Suppliers</option>');
    }

    function populateMarketplaceSupplierFilter(productsList) {
        const currentValue = $('#supplier-search').val();
        const suppliers = new Map();

        (productsList || []).forEach(product => {
            const supplierId = product._supplier_id || product.importify_meta?.supplier_id || '';
            const supplierName = getProductSupplierName(product);

            if (supplierId && supplierName && !suppliers.has(supplierId)) {
                suppliers.set(supplierId, supplierName);
            }
        });

        resetMarketplaceSupplierFilter();

        Array.from(suppliers.entries())
            .sort((a, b) => a[1].localeCompare(b[1]))
            .forEach(([supplierId, supplierName]) => {
                const selected = supplierId === currentValue ? 'selected' : '';
                $('#supplier-search').append(`<option value="${escapeHtml(supplierId)}" ${selected}>${escapeHtml(supplierName)}</option>`);
            });
    }
    
    let products = [];
    let filteredProducts = [];
    let productsMap = {}; // Map of unique product key to product object
    let selectedProducts = []; // Store selected products
    let currentPage = 1;
    let productsPerPage = 20; // Changed to let so it can be updated
    let supplierTaxonomies = {};
    let currentStep = 1;
    let stockData = {}; // Store custom stock quantities (by unique product key)
    let stockCurrentPage = 1;
    let stockPerPage = 10; // Show 10 products per page in stock editor
    let seoPreviewPage = 1;
    let seoPreviewPerPage = 5; // Show 5 products per page in SEO preview
    let lastLoadErrors = {};
    let lastLoadStats = null;

    function getProductUniqueKey(product) {
        const wc = product.woocommerce || {};
        const supplierId = product._supplier_id || product.importify_meta?.supplier_id || 'unknown-supplier';
        const externalId = product.importify_meta?.external_product_id || product.importify_meta?.supplier_product_db_id || wc.id || '';
        const sku = wc.sku || '';
        return `${supplierId}::${sku || externalId || 'unknown-product'}`;
    }

    function removeDuplicateProducts(productsList) {
        const seen = new Set();
        const deduped = [];

        (productsList || []).forEach(product => {
            const wc = product.woocommerce || {};
            const supplierId = product._supplier_id || product.importify_meta?.supplier_id || 'unknown-supplier';
            const sku = (wc.sku || '').toLowerCase();
            const fallbackId = (product.importify_meta?.external_product_id || wc.id || '').toString().toLowerCase();
            const dedupeToken = `${supplierId}::${sku || fallbackId}`;

            if (!dedupeToken.endsWith('::')) {
                if (!seen.has(dedupeToken)) {
                    seen.add(dedupeToken);
                    deduped.push(product);
                }
            }
        });

        return deduped;
    }
    
    // ===== MARKETPLACE MODE INTEGRATION =====
    let marketplaceMode = false;  // Track current mode
    let marketplaceSuppliers = [];  // Cache marketplace suppliers
    
    // Load marketplace suppliers for preview panel
    function loadMarketplaceSuppliers() {
        $.ajax({
            url: getMarketplaceApiUrl({ suppliers_only: true }),
            method: 'GET',
            success: function(response) {
                if (response.success && response.suppliers) {
                    marketplaceSuppliers = response.suppliers;
                    displayMarketplaceSuppliers(response.suppliers);
                }
            },
            error: function(error) {
                console.error('Failed to load marketplace suppliers:', error);
                $('#marketplace-suppliers-container').html(
                    '<div style="grid-column: 1/-1; padding: 20px; background: #ffebee; border-radius: 6px; color: #d32f2f;">' +
                    'Failed to load marketplace suppliers. Please check your connection.' +
                    '</div>'
                );
            }
        });
    }
    
    // Display marketplace suppliers as cards
    function displayMarketplaceSuppliers(suppliers) {
        const container = $('#marketplace-suppliers-container');
        container.empty();
        
        if (!suppliers || suppliers.length === 0) {
            container.html(
                '<div style="grid-column: 1/-1; padding: 20px; background: #e3f2fd; border-radius: 6px; color: #0073aa;">' +
                'No marketplace suppliers available at this time.' +
                '</div>'
            );
            return;
        }
        
        suppliers.forEach(supplier => {
            const logoImg = supplier.logo_url ? 
                `<img src="${escapeHtml(supplier.logo_url)}" alt="${escapeHtml(supplier.business_name)}" class="supplier-card-logo">` : 
                '<div class="supplier-card-logo" style="display: flex; align-items: center; justify-content: center; font-size: 20px;">📦</div>';
            
            const products = supplier.products_sample || [];
            let productsHtml = '';
            
            products.slice(0, 4).forEach(product => {
                const imgUrl = product.woocommerce?.images?.[0] || 'about:blank';
                productsHtml += `
                    <div class="supplier-product-sample">
                        <img src="${escapeHtml(imgUrl)}" alt="${escapeHtml(product.title)}" class="supplier-product-image">
                        <p class="supplier-product-title">${escapeHtml(product.title)}</p>
                    </div>
                `;
            });
            
            const card = `
                <div class="supplier-card">
                    <div class="supplier-card-header">
                        ${logoImg}
                        <div style="flex: 1;">
                            <div class="supplier-card-name">${escapeHtml(supplier.business_name)}</div>
                            <div style="font-size: 12px; color: #666;">
                                ${supplier.is_verified ? '<span style="color: #2e7d32; font-weight: 600;">✓ Verified</span>' : ''}
                            </div>
                        </div>
                        <div class="supplier-card-badge">${escapeHtml(supplier.platform)}</div>
                    </div>
                    <div class="supplier-card-info">
                        <span>Products: <strong>${supplier.product_count || 0}</strong></span>
                        <span>${supplier.currency || 'USD'}</span>
                    </div>
                    ${productsHtml ? `<div class="supplier-card-products">${productsHtml}</div>` : ''}
                </div>
            `;
            
            container.append(card);
        });
    }
    
    // Switch between modes
    function switchMode(mode) {
        marketplaceMode = (mode === 'marketplace');
        
        // Update button states
        $('.mode-button').removeClass('active');
        $(`.mode-button[data-mode="${mode}"]`).addClass('active');
        
        // Update panel visibility
        if (marketplaceMode) {
            $('#marketplace-suppliers-panel').show();
            $('#supplier-filter').hide();
            $('#supplier-search-group').removeClass('show');
            
            // Load marketplace suppliers preview
            if (marketplaceSuppliers.length === 0) {
                loadMarketplaceSuppliers();
            }
        } else {
            $('#marketplace-suppliers-panel').hide();
            $('#supplier-filter').show();
        }
        
        // Reset filters and load products
        currentPage = 1;
        $('#product-search').val('');
        $('#category-filter').val('');
        $('#brand-filter').val('');
        $('#currency-filter').val('');
        $('#platform-filter').val('');
        $('#sort-by').val('newest');
        
        // Clear products and reset filter options
        products = [];
        filteredProducts = [];
        selectedProducts = [];
        updateSelectedCount();
        
        if (marketplaceMode) {
            loadMarketplaceProducts();
        } else {
            loadProducts();
        }
    }
    
    // Load marketplace products from API
    function loadMarketplaceProducts() {
        $('#loading-spinner').show();
        $('#products-container').html('');
        
        const page = 1;
        const perPage = 20;
        
        $.ajax({
            url: getMarketplaceApiUrl({ page: page, per_page: perPage }),
            method: 'GET',
            success: function(response) {
                if (response.success && response.products) {
                    products = response.products || [];
                    
                    // Store metadata for filtering
                    lastLoadStats = {
                        suppliers_checked: response.supplier_count,
                        suppliers_with_products: response.supplier_count,
                        products_found: response.total_products
                    };
                    
                    // Populate filters from available currencies
                    if (response.filters && response.filters.available_currencies) {
                        populateCurrencyFilter(response.filters.available_currencies);
                    }
                    
                    // Populate filters from products
                    populateFiltersFromProducts();
                    
                    // Display products
                    displayProducts();
                    
                    $('#loading-spinner').hide();
                } else {
                    $('#products-container').html(
                        '<div class="info-message" style="background: #ffebee; color: #d32f2f; border-radius: 4px;">' +
                        'Failed to load marketplace products' +
                        '</div>'
                    );
                    $('#loading-spinner').hide();
                }
            },
            error: function(error) {
                console.error('Failed to load marketplace products:', error);
                $('#products-container').html(
                    '<div class="info-message" style="background: #ffebee; color: #d32f2f; border-radius: 4px;">' +
                    'Error loading marketplace products. Please check your connection.' +
                    '</div>'
                );
                $('#loading-spinner').hide();
            }
        });
    }
    
    // ===== STEP MANAGEMENT =====
    function goToStep(stepNumber) {
        if (stepNumber < 1 || stepNumber > 5) return;
        
        // Validate current step before moving
        if (!validateStep(currentStep)) return;
        
        // Hide all steps
        $('.wizard-step').hide();
        
        // Show target step
        $('#wizard-step-' + stepNumber).show();
        
        // Update step indicator
        updateStepIndicator(stepNumber);
        
        // Handle step-specific logic
        if (stepNumber === 3) {
            populateStockTable();
        } else if (stepNumber === 4) {
            populateSeoPreview();
        } else if (stepNumber === 5) {
            populateImportSummary();
        }
        
        currentStep = stepNumber;
        window.scrollTo(0, 0);
    }
    
    function validateStep(stepNumber) {
        switch(stepNumber) {
            case 1:
                if (selectedProducts.length === 0) {
                    alert('Please select at least one product to continue');
                    return false;
                }
                return true;
            case 3:
                if ($('input[name="stock-handling"]:checked').val() === 'edit-bulk') {
                    // Validate stock fields are not empty
                    let validStocks = true;
                    $('.stock-input-field').each(function() {
                        if ($(this).val() === '') {
                            $(this).addClass('error');
                            validStocks = false;
                        } else {
                            $(this).removeClass('error');
                        }
                    });
                    if (!validStocks) {
                        alert('Please fill in all stock quantities');
                        return false;
                    }
                }
                return true;
            default:
                return true;
        }
    }
    
    function updateStepIndicator(stepNumber) {
        const totalSteps = 5;
        const stepNames = {
            1: 'Select Products',
            2: 'Pricing',
            3: 'Stock',
            4: 'SEO',
            5: 'Finish'
        };

        $('.step').removeClass('active completed');
        $('.step-indicator').removeClass('active completed bg-blue-600 text-white shadow-lg scale-105 bg-gray-200 text-gray-600');
        $('.step-label').removeClass('text-blue-700 font-semibold text-gray-500');
        $('.step-connector').removeClass('active bg-blue-300 bg-gray-200');

        for (let i = 1; i <= totalSteps; i++) {
            const $indicator = $('#step-' + i + '-indicator');
            const $step = $indicator.closest('.step');
            const $label = $step.find('.step-label');

            if (i < stepNumber) {
                $indicator.addClass('completed bg-blue-600 text-white');
                $label.addClass('text-blue-700 font-semibold');
                $('.step-connector').eq(i - 1).addClass('active bg-blue-300');
            } else if (i === stepNumber) {
                $indicator.addClass('active bg-blue-600 text-white shadow-lg scale-105');
                $label.addClass('text-blue-700 font-semibold');
            } else {
                $indicator.addClass('bg-gray-200 text-gray-600');
                $label.addClass('text-gray-500');
            }
        }

        $('#wizard-current-step-status').text('Step ' + stepNumber + ' of ' + totalSteps + ': ' + (stepNames[stepNumber] || ''));
    }
    
    function populateStockTable() {
        const tbody = $('#stock-editor-tbody');
        
        // Save any current input values before clearing
        $('.stock-input-field').each(function() {
            const productKey = $(this).data('product-key');
            const val = $(this).val();
            if (productKey && val !== '') {
                stockData[productKey] = val;
            }
        });
        
        tbody.empty();
        
        // Calculate pagination
        const start = (stockCurrentPage - 1) * stockPerPage;
        const end = start + stockPerPage;
        const paginatedProducts = selectedProducts.slice(start, end);
        
        paginatedProducts.forEach(product => {
            const wc = product.woocommerce || {};
            const supplierStock = getProductStock(product);
            const sku = wc.sku || '';
            const title = wc.title || '';
            const productKey = getProductUniqueKey(product);
            // Use saved stock value if exists, otherwise use supplier stock
            const currentStock = stockData[productKey] !== undefined ? stockData[productKey] : supplierStock;
            
            const row = `<tr>
                <td>${escapeHtml(title)}</td>
                <td><code>${escapeHtml(sku)}</code></td>
                <td class="text-center">${supplierStock}</td>
                <td>
                    <input type="number" class="stock-input-field" data-product-key="${escapeHtml(productKey)}" data-sku="${escapeHtml(sku)}" value="${currentStock}" min="0">
                </td>
            </tr>`;
            
            tbody.append(row);
        });
        
        // Update pagination
        const totalPages = Math.ceil(selectedProducts.length / stockPerPage);
        $('#stock-current-page').text(stockCurrentPage);
        $('#stock-total-pages').text(totalPages);
        $('#stock-pagination-controls').toggle(totalPages > 1);
        
        // Attach change handlers to save stock values as user types
        $('.stock-input-field').on('input change', function() {
            const productKey = $(this).data('product-key');
            stockData[productKey] = $(this).val();
        });
    }
    
    // Populate SEO preview for selected products
    function populateSeoPreview() {
        const container = $('#seo-preview-list');
        container.empty();
        
        // Calculate pagination
        const start = (seoPreviewPage - 1) * seoPreviewPerPage;
        const end = start + seoPreviewPerPage;
        const paginatedProducts = selectedProducts.slice(start, end);
        
        if (paginatedProducts.length === 0) {
            container.html('<p class="info-message">No products selected</p>');
            return;
        }
        
        paginatedProducts.forEach(product => {
            const wc = product.woocommerce || {};
            const title = wc.title || wc.name || '';
            const seoTitle = wc.seo_product_title || title;
            const seoDesc = wc.seo_description || '';
            const seoImage = wc.seo_image_url || getProductImage(product) || '';
            const seoKeywords = wc.seo_keyword || '';
            
            const html = `<div class="seo-preview-item rounded-xl border border-gray-200 bg-white p-3 shadow-sm">
                <div class="flex items-start gap-3">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                            <i class="fas fa-search"></i>
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div>
                                <p class="text-xs font-semibold uppercase text-blue-700 mb-0">Product</p>
                                <h4 class="text-sm font-semibold text-gray-900 truncate">${escapeHtml(title)}</h4>
                            </div>
                            <span class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 border border-gray-200">
                                <i class="fas fa-lightbulb"></i>
                            </span>
                        </div>
                        <div class="grid gap-2 grid-cols-2">
                            <div class="text-xs text-gray-500">${escapeHtml(seoTitle || 'Not set')}</div>
                            <div class="text-xs text-gray-500">${escapeHtml(seoKeywords || 'Not set')}</div>
                            <div class="col-span-2 text-xs text-gray-600 truncate">${escapeHtml(seoDesc ? (seoDesc.length > 100 ? seoDesc.substring(0, 100) + '...' : seoDesc) : 'Not set')}</div>
                        </div>
                    </div>
                </div>
                <div class="mt-3 rounded-lg border border-gray-200 bg-gray-50 p-2 flex items-center justify-center">
                    ${seoImage ? `<img src="${escapeHtml(seoImage)}" alt="${escapeHtml(title)}" class="max-h-28 object-contain rounded-lg" />` : '<div class="text-sm text-gray-500">No image</div>'}
                </div>
            </div>`;
            
            container.append(html);
        });
        
        // Update pagination
        const totalPages = Math.ceil(selectedProducts.length / seoPreviewPerPage);
        $('#seo-preview-current').text(seoPreviewPage);
        $('#seo-preview-total').text(totalPages);
        $('#seo-preview-pagination').toggle(totalPages > 1);
        
        // Show/hide preview based on SEO option
        toggleSeoPreview();
    }
    
    // Toggle SEO preview visibility based on option
    function toggleSeoPreview() {
        const seoOption = $('input[name="seo-option"]:checked').val();
        if (seoOption === 'include') {
            $('#seo-preview-section').show();
        } else {
            $('#seo-preview-section').hide();
        }
    }
    
    function populateImportSummary() {
        let html = '';
        const markupType = $('input[name="markup-type"]:checked').val();
        const markupValue = markupType === 'add' ? parseFloat($('#markup-percent').val()) || 0 : 0;
        const discountValue = markupType === 'discount' ? parseFloat($('#discount-percent').val()) || 0 : 0;
        const stockHandling = $('input[name="stock-handling"]:checked').val();
        const seoOption = $('input[name="seo-option"]:checked').val();
        const importOption = $('input[name="import-option"]:checked').val();
        
        html += `<div class="summary-item rounded-3xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-gray-600 uppercase tracking-[0.12em]">Products to Import</p>
                            <p class="mt-1 text-2xl font-semibold text-gray-900">${selectedProducts.length}</p>
                        </div>
                        <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-sm font-semibold text-blue-700 border border-blue-100">
                            <i class="fas fa-boxes"></i>
                            Selected
                        </span>
                    </div>
                </div>`;
        
        if (markupType === 'add') {
            html += `<div class="summary-item rounded-3xl border border-gray-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-semibold text-gray-600 uppercase tracking-[0.12em]">Markup</p>
                        <p class="mt-2 text-lg font-semibold text-gray-900">+${markupValue}%</p>
                    </div>`;
        } else if (markupType === 'discount') {
            html += `<div class="summary-item rounded-3xl border border-gray-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-semibold text-gray-600 uppercase tracking-[0.12em]">Discount</p>
                        <p class="mt-2 text-lg font-semibold text-gray-900">-${discountValue}%</p>
                    </div>`;
        } else {
            html += `<div class="summary-item rounded-3xl border border-gray-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-semibold text-gray-600 uppercase tracking-[0.12em]">Price</p>
                        <p class="mt-2 text-lg font-semibold text-gray-900">Original Price</p>
                    </div>`;
        }

        html += `<div class="summary-item rounded-3xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-semibold text-gray-600 uppercase tracking-[0.12em]">Stock Handling</p>
                    <p class="mt-2 text-lg font-semibold text-gray-900">${stockHandling === 'keep-supplier' ? 'Keep Supplier Stock' : 'Custom Stock'}</p>
                </div>`;
        
        html += `<div class="summary-item rounded-3xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-semibold text-gray-600 uppercase tracking-[0.12em]">SEO</p>
                    <p class="mt-2 text-lg font-semibold text-gray-900">${seoOption === 'include' ? '✓ Include SEO' : '✗ Skip SEO'}</p>
                </div>`;
        
        html += `<div class="summary-item rounded-3xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-semibold text-gray-600 uppercase tracking-[0.12em]">Import Mode</p>
                    <p class="mt-2 text-lg font-semibold text-gray-900">${importOption === 'draft' ? 'Draft' : 'Published'}</p>
                </div>`;
        
        // Show tip for large imports
        if (selectedProducts.length > 25) {
            html += `<div class="summary-tip warning" style="margin-top: 15px; padding: 12px; background: #fff8e1; border-left: 4px solid #ffc107; border-radius: 4px;">
                        <strong>💡 Tip:</strong> 
                        You have selected ${selectedProducts.length} products. For best results, we recommend importing 20-25 products at a time. The import will still work, but smaller batches are more reliable.
                    </div>`;
        }
        
        $('#import-summary').html(html);
    }
    
    // Load supplier taxonomies first
    function loadSupplierTaxonomies() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_get_supplier_taxonomies',
                nonce: nonceValue
            },
            success: function(response) {
                if (response.success) {
                    supplierTaxonomies = response.data.taxonomies;
                    loadProducts();
                } else {
                    console.error('Error loading taxonomies:', response.data);
                    loadProducts();
                }
            },
            error: function(error) {
                console.error('Error loading taxonomies:', error);
                loadProducts();
            }
        });
    }
    
    // Populate filter dropdowns from actual supplier products
    function populateFiltersFromProducts() {
        const categories = new Set();
        const brands = new Set();
        
        products.forEach(product => {
            const category = getProductCategory(product);
            const brand = getProductBrand(product);

            if (category && category !== 'N/A') {
                categories.add(category);
            }

            if (brand && brand !== 'N/A') {
                brands.add(brand);
            }
        });
        
        // Clear existing options (except "All")
        $('#category-filter').empty().append('<option value="">All Categories</option>');
        $('#brand-filter').empty().append('<option value="">All Brands</option>');
        
        // Add category options
        categories.forEach(cat => {
            $('#category-filter').append(`<option value="${cat}">${cat}</option>`);
        });
        
        // Add brand options
        brands.forEach(brand => {
            $('#brand-filter').append(`<option value="${brand}">${brand}</option>`);
        });
    }
    
    // Populate currency filter (for marketplace)
    function populateCurrencyFilter(currencies) {
        const currentValue = $('#currency-filter').val();
        $('#currency-filter').empty().append('<option value="">All Currencies</option>');
        
        if (currencies && currencies.length > 0) {
            currencies.forEach(currency => {
                const selected = currency === currentValue ? 'selected' : '';
                $('#currency-filter').append(`<option value="${currency}" ${selected}>${currency}</option>`);
            });
        }
    }

    function buildLoadDiagnosticsHtml() {
        const errorEntries = Object.entries(lastLoadErrors || {});

        if (errorEntries.length === 0 && !lastLoadStats) {
            return '';
        }

        let html = '<div class="info-message" style="margin-top: 12px; background: #f8f9fa; border-left: 4px solid #0073aa; padding: 12px; border-radius: 4px;">';

        if (lastLoadStats) {
            const productsFound = lastLoadStats.products_found || 0;
            const suppliersChecked = lastLoadStats.suppliers_checked || 0;
            const suppliersWithProducts = lastLoadStats.suppliers_with_products || 0;
            
            html += `<p style="margin: 0 0 8px; font-weight: 600;"><strong>Supplier Fetch Summary:</strong></p>`;
            html += `<ul style="margin: 0 0 12px 18px; padding-left: 0;">`;
            html += `<li>Suppliers checked: <strong>${suppliersChecked}</strong></li>`;
            html += `<li>Suppliers ready: <strong>${suppliersWithProducts}</strong></li>`;
            html += `<li>Products found: <strong>${productsFound}</strong></li>`;
            
            if (products.length > 0) {
                html += `<li>Products available to import: <strong>${products.length}</strong> (after filtering already-imported items)</li>`;
            } else if (productsFound > 0) {
                html += `<li style="color: #d32f2f;"><strong>⚠️ All products have already been imported</strong> (no new products to show)</li>`;
            }
            
            html += `</ul>`;
        }

        if (errorEntries.length > 0) {
            html += '<p style="margin: 8px 0; font-weight: 600;"><strong>Supplier Errors:</strong></p>';
            html += '<ul style="margin: 0 0 12px 18px; padding-left: 0; color: #d32f2f;">';
            errorEntries.forEach(([supplierId, message]) => {
                html += `<li><strong>${escapeHtml(supplierId)}:</strong> ${escapeHtml(String(message || 'Unknown error'))}</li>`;
            });
            html += '</ul>';
        }

        html += '<p style="margin: 8px 0 0; font-size: 13px; color: #666;"><strong>Troubleshooting Tips:</strong></p>';
        html += '<ul style="margin: 4px 0; padding-left: 18px; font-size: 13px; color: #666;">';
        html += '<li>Check supplier connection in Settings → Suppliers</li>';
        html += '<li>Verify API endpoint URL and authentication token are correct</li>';
        html += '<li>If using a JSON file URL, keep it exactly as .../products.json (no trailing slash)</li>';
        html += '<li>Check browser console (F12) for detailed error messages</li>';
        html += '<li>If all products show as "already imported", use Products → Resync to update inventory</li>';
        html += '</ul>';
        html += '</div>';

        return html;
    }
    
    // Load products from supplier
    function loadProducts() {
        // Check if we should load marketplace products instead
        if (marketplaceMode) {
            loadMarketplaceProducts();
            return;
        }
        
        $('#loading-spinner').show();
        $('#products-container').html('');
        
        const selectedSupplier = $('#supplier-filter').val();
        
        // First, load merchant's existing WooCommerce products
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_get_merchant_wc_products',
                nonce: nonceValue
            },
            success: function(wcResponse) {
                // Get existing WooCommerce SKUs
                let existingSkus = new Set();
                if (wcResponse.success && wcResponse.data && wcResponse.data.products) {
                    wcResponse.data.products.forEach(wcProduct => {
                        if (wcProduct.sku) {
                            existingSkus.add(wcProduct.sku.toLowerCase());
                        }
                    });
                }
                
                console.log('Existing WooCommerce SKUs:', existingSkus.size);
                
                // Now load supplier products
                const selectedCurrency = $('#currency-filter').val();
                
                console.log('Loading products - supplier_id:', selectedSupplier, 'currency:', selectedCurrency);
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'importify_merchant_fetch_products',
                        nonce: nonceValue,
                        supplier_id: selectedSupplier,
                        currency: selectedCurrency,
                        page: currentPage
                    },
                    success: function(response) {
                        console.log('Products response:', response);
                        if (response.success) {
                            lastLoadErrors = response.data.supplier_errors || {};
                            lastLoadStats = {
                                suppliers_checked: response.data.suppliers_checked || 0,
                                suppliers_with_products: response.data.suppliers_with_products || 0,
                                products_found: response.data.products_found || response.data.count || 0
                            };

                            // Check if all accounts are deactivated - show message and hide products
                            if (response.data.account_deactivated) {
                                let deactivationMsg = 'Your account or connected supplier account has been deactivated.';
                                if (response.data.deactivation_messages) {
                                    const messages = Object.values(response.data.deactivation_messages);
                                    if (messages.length > 0) {
                                        deactivationMsg = messages[0];
                                    }
                                }
                                $('#products-container').html(
                                    '<div class="account-deactivated-notice" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 20px; margin: 20px 0; border-radius: 4px;">' +
                                    '<h3 style="margin-top: 0; color: #856404;">⚠️ Account Deactivated</h3>' +
                                    '<p style="color: #856404; margin-bottom: 0;">' + deactivationMsg + '</p>' +
                                    '</div>'
                                );
                                $('#loading-spinner').hide();
                                return;
                            }
                            
                            // Check if some suppliers are deactivated
                            if (response.data.some_deactivated && response.data.deactivated_suppliers) {
                                console.log('Some suppliers have deactivated accounts:', response.data.deactivated_suppliers);
                            }
                            
                            // Update currency filter options if marketplace
                            if (response.data.is_marketplace && response.data.available_currencies) {
                                populateCurrencyFilter(response.data.available_currencies);
                            }
                            
                            // Filter out duplicate supplier products and already imported SKUs
                            let allProducts = response.data.products || response.data || [];
                            console.log('Raw products from supplier:', allProducts.length);
                            allProducts = removeDuplicateProducts(allProducts);
                            console.log('After deduplication:', allProducts.length);
                            
                            let filteredOutCount = 0;
                            products = allProducts.filter(product => {
                                const sku = (product.woocommerce?.sku || '').toLowerCase();
                                const isAlreadyImported = existingSkus.has(sku);
                                if (isAlreadyImported) {
                                    console.log('Filtering out already imported product:', sku);
                                    filteredOutCount++;
                                }
                                return !isAlreadyImported;
                            });
                            
                            console.log('Filtering summary:', {
                                'Total from API': allProducts.length,
                                'Already imported (filtered out)': filteredOutCount,
                                'Available to import': products.length
                            });
                            
                            filteredProducts = products;

                            if (selectedSupplier === 'marketplace') {
                                populateMarketplaceSupplierFilter(products);
                            } else {
                                resetMarketplaceSupplierFilter();
                            }
                            
                            // Build unique product key map for quick lookup
                            productsMap = {};
                            products.forEach(product => {
                                const productKey = getProductUniqueKey(product);
                                if (productKey) {
                                    productsMap[productKey] = product;
                                }
                            });
                            
                            // Always populate filters from actual supplier products
                            populateFiltersFromProducts();
                            
                            displayProducts();
                            $('#loading-spinner').hide();
                        } else {
                            lastLoadErrors = { general: response.data || 'Unknown supplier fetch error.' };
                            lastLoadStats = null;
                            $('#products-container').html(
                                '<p class="info-message" style="color: red;">Error: ' + response.data + '</p>'
                            );
                            $('#loading-spinner').hide();
                        }
                    },
                    error: function(error) {
                        console.error('Error loading products:', error);
                        lastLoadErrors = { general: 'AJAX request failed while loading products.' };
                        lastLoadStats = null;
                        $('#products-container').html(
                            '<p class="info-message" style="color: red;">Error loading products. Please check your supplier credentials.</p>'
                        );
                        $('#loading-spinner').hide();
                    }
                });
            },
            error: function(error) {
                console.error('Error loading WooCommerce products:', error);
                // Continue loading supplier products anyway
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'importify_merchant_fetch_products',
                        nonce: nonceValue,
                        supplier_id: selectedSupplier,
                        page: currentPage
                    },
                    success: function(response) {
                        if (response.success) {
                            lastLoadErrors = response.data.supplier_errors || {};
                            lastLoadStats = {
                                suppliers_checked: response.data.suppliers_checked || 0,
                                suppliers_with_products: response.data.suppliers_with_products || 0,
                                products_found: response.data.products_found || response.data.count || 0
                            };

                            // Check if all accounts are deactivated
                            if (response.data.account_deactivated) {
                                let deactivationMsg = 'Your account or connected supplier account has been deactivated.';
                                if (response.data.deactivation_messages) {
                                    const messages = Object.values(response.data.deactivation_messages);
                                    if (messages.length > 0) {
                                        deactivationMsg = messages[0];
                                    }
                                }
                                $('#products-container').html(
                                    '<div class="account-deactivated-notice" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 20px; margin: 20px 0; border-radius: 4px;">' +
                                    '<h3 style="margin-top: 0; color: #856404;">⚠️ Account Deactivated</h3>' +
                                    '<p style="color: #856404; margin-bottom: 0;">' + deactivationMsg + '</p>' +
                                    '</div>'
                                );
                                $('#loading-spinner').hide();
                                return;
                            }
                            
                            products = removeDuplicateProducts(response.data.products || response.data || []);
                            filteredProducts = products;

                            if (selectedSupplier === 'marketplace') {
                                populateMarketplaceSupplierFilter(products);
                            } else {
                                resetMarketplaceSupplierFilter();
                            }
                            
                            productsMap = {};
                            products.forEach(product => {
                                const productKey = getProductUniqueKey(product);
                                if (productKey) {
                                    productsMap[productKey] = product;
                                }
                            });
                            
                            populateFiltersFromProducts();
                            displayProducts();
                            $('#loading-spinner').hide();
                        } else {
                            lastLoadErrors = { general: response.data || 'Unknown supplier fetch error.' };
                            lastLoadStats = null;
                            $('#products-container').html(
                                '<p class="info-message" style="color: red;">Error: ' + response.data + '</p>'
                            );
                            $('#loading-spinner').hide();
                        }
                    },
                    error: function(error) {
                        console.error('Error loading products:', error);
                        lastLoadErrors = { general: 'AJAX request failed while loading products.' };
                        lastLoadStats = null;
                        $('#products-container').html(
                            '<p class="info-message" style="color: red;">Error loading products. Please check your supplier credentials.</p>'
                        );
                        $('#loading-spinner').hide();
                    }
                });
            }
        });
    }
    
    // Display products as table
    function displayProducts() {
        applyFiltersAndSort();
        
        const start = (currentPage - 1) * productsPerPage;
        const end = start + productsPerPage;
        const paginatedProducts = filteredProducts.slice(start, end);
        
        if (paginatedProducts.length === 0) {
            const diagnosticsHtml = buildLoadDiagnosticsHtml();
            $('#products-container').html(
                '<p class="info-message">No products found. Only products you have not imported are shown.</p>' + diagnosticsHtml
            );
            $('#pagination-controls').hide();
            return;
        }
        
        let html = '<table class="products-table"><thead><tr>' +
            '<th style="width: 40px;"><input type="checkbox" id="select-all-products" class="product-checkbox"></th>' +
            '<th style="width: 60px;">Image</th>' +
            '<th>Title</th>' +
            '<th style="width: 100px;">Price</th>' +
            '<th style="width: 100px;">Platform</th>' +
            '<th style="width: 120px;">Supplier</th>' +
            '<th style="width: 120px;">Category</th>' +
            '<th style="width: 80px;">Brand</th>' +
            '<th style="width: 80px;">Tags</th>' +
            '<th style="width: 80px;">Variants</th>' +
            '<th style="width: 80px;">Stock</th>' +
            '</tr></thead><tbody>';
        
        paginatedProducts.forEach(product => {
            const wc = product.woocommerce || {};
            const meta = product.importify_meta || {};
            
            const image = getProductImage(product);
            const price = getProductPrice(product);
            
            // Get currency from supplier data (importify_meta > pricing_info > currency or woocommerce > currency)
            const currency = meta.pricing_info?.currency || wc.currency || 'USD';
            const currencySymbol = meta.pricing_info?.currency_symbol || wc.currency_symbol || currency;
            // Decode HTML entities for currency symbol (e.g., &#82; -> R)
            const decodedCurrencySymbol = $('<div/>').html(currencySymbol).text() || currency;
            
            const stock = getProductStock(product);
            const category = getProductCategory(product);
            const brand = getProductBrand(product);
            const tags = getProductTags(product);
            const sku = wc.sku || '';
            const title = getProductTitle(product);
            const supplierName = getProductSupplierName(product) || 'Unknown';
            const platform = (getProductPlatform(product) || 'unknown').toUpperCase();
            const variants = wc.variants && Array.isArray(wc.variants) ? wc.variants.length : 0;
            const hasVariants = variants > 0;
            
            console.log('Product:', { title, sku, price, currency, stock, supplier: supplierName, platform: getProductPlatform(product), image: image ? 'loaded' : 'no image', category, brand, tags, variants });
            
            html += `<tr>
                <td><input type="checkbox" class="product-checkbox product-item" data-product-key="${escapeHtml(getProductUniqueKey(product))}" data-sku="${escapeHtml(sku)}"></td>
                <td><img src="${image}" alt="${title}" class="product-image"></td>
                <td><span class="product-name">${escapeHtml(title)}</span><br><span class="product-sku"><code>${sku}</code></span></td>
                <td><span class="product-price">${decodedCurrencySymbol}${price.toFixed(2)}</span></td>
                <td><span class="product-platform" style="font-weight: 600; color: #0073aa;">${escapeHtml(platform)}</span></td>
                <td><span class="product-supplier">${escapeHtml(supplierName)}</span></td>
                <td>${escapeHtml(category)}</td>
                <td>${escapeHtml(brand)}</td>
                <td>${escapeHtml(tags)}</td>
                <td>${hasVariants ? `<span class="badge badge-variants">${variants} variant${variants !== 1 ? 's' : ''}</span>` : '<span class="badge badge-simple">Simple</span>'}</td>
                <td class="product-stock">${stock}</td>
            </tr>`;
        });
        
        html += '</tbody></table>';
        $('#products-container').html(html);
        
        // Update pagination
        const totalPages = Math.ceil(filteredProducts.length / productsPerPage);
        $('#current-page').text(currentPage);
        $('#total-pages').text(totalPages);
        $('#pagination-controls').toggle(totalPages > 1);
        
        // Attach handlers
        attachTableHandlers();
    }
    
    // Apply filters and sort (does NOT reset page - that's done by filter handlers)
    function applyFiltersAndSort() {
        let filtered = products;
        
        const search = $('#product-search').val().toLowerCase();
        if (search) {
            filtered = filtered.filter(p => {
                const wc = p.woocommerce || {};
                const text = `${getProductTitle(p)} ${wc.sku || ''} ${getProductSupplierName(p)}`.toLowerCase();
                return text.includes(search);
            });
        }
        
        // Filter by supplier name (for marketplace)
        const supplierSearch = $('#supplier-search').val();
        if (supplierSearch) {
            filtered = filtered.filter(p => {
                const supplierId = p._supplier_id || p.importify_meta?.supplier_id || '';
                return supplierId === supplierSearch;
            });
        }
        
        const supplier = $('#supplier-filter').val();
        // Skip supplier filter if 'marketplace' is selected - we already fetched marketplace-only products
        if (supplier && supplier !== 'marketplace') {
            filtered = filtered.filter(p => {
                return p._supplier_id === supplier;
            });
        }
        
        const category = $('#category-filter').val();
        if (category) {
            filtered = filtered.filter(p => {
                return getProductCategory(p) === category;
            });
        }
        
        const brand = $('#brand-filter').val();
        if (brand) {
            filtered = filtered.filter(p => {
                const b = p.importify_meta?.filtering_metadata?.brand;
                return b === brand;
            });
        }
        
        const platform = $('#platform-filter').val();
        if (platform) {
            filtered = filtered.filter(p => {
                const p_platform = (p._platform || '').toLowerCase();
                return p_platform === platform.toLowerCase();
            });
        }
        
        const sortBy = $('#sort-by').val();
        switch(sortBy) {
            case 'price-low':
                filtered.sort((a, b) => getProductPrice(a) - getProductPrice(b));
                break;
            case 'price-high':
                filtered.sort((a, b) => getProductPrice(b) - getProductPrice(a));
                break;
            case 'name-asc':
                filtered.sort((a, b) => getProductTitle(a).localeCompare(getProductTitle(b)));
                break;
            case 'name-desc':
                filtered.sort((a, b) => getProductTitle(b).localeCompare(getProductTitle(a)));
                break;
            case 'oldest':
                filtered.sort((a, b) => new Date(getProductCreatedAt(a)) - new Date(getProductCreatedAt(b)));
                break;
            case 'newest':
            default:
                filtered.sort((a, b) => new Date(getProductCreatedAt(b)) - new Date(getProductCreatedAt(a)));
        }
        
        filteredProducts = filtered;
        // NOTE: Do NOT reset currentPage here - pagination handlers manage it
    }
    
    // Attach table event handlers
    function attachTableHandlers() {
        $('#select-all-products').on('change', function() {
            $('.product-item').prop('checked', this.checked);
            updateSelectedProducts();
        });
        
        $('.product-item').on('change', function() {
            const total = $('.product-item').length;
            const checked = $('.product-item:checked').length;
            $('#select-all-products').prop('checked', total === checked && total > 0);
            updateSelectedProducts();
        });
    }
    
    // Update selected products array
    function updateSelectedProducts() {
        selectedProducts = [];
        
        $('.product-item:checked').each(function() {
            const productKey = $(this).attr('data-product-key');
            if (productKey && productsMap[productKey]) {
                selectedProducts.push(productsMap[productKey]);
            }
        });
        
        updateSelectedCount();
    }
    
    // Update selected count
    function updateSelectedCount() {
        const count = selectedProducts.length;
        $('#selected-count').text(count + ' product' + (count !== 1 ? 's' : '') + ' selected');
        $('#step-1-next').prop('disabled', count === 0);
    }
    
    // Build form data with proper array serialization
    function buildFormData(data) {
        const params = [];
        
        params.push('action=' + encodeURIComponent(data.action));
        params.push('nonce=' + encodeURIComponent(data.nonce));
        params.push('markup_type=' + encodeURIComponent(data.markup_type));
        params.push('markup_value=' + encodeURIComponent(data.markup_value));
        params.push('stock_handling=' + encodeURIComponent(data.stock_handling));
        params.push('publish=' + encodeURIComponent(data.publish));
        params.push('include_seo=' + encodeURIComponent(data.include_seo));
        
        if (data.batch_index !== undefined) {
            params.push('batch_index=' + encodeURIComponent(data.batch_index));
        }
        
        data.products.forEach((product, index) => {
            params.push('products[' + index + ']=' + encodeURIComponent(product));
        });
        
        // Add stock data if custom stock handling
        if (data.stock_handling === 'edit-bulk' && data.stock_data && Object.keys(data.stock_data).length > 0) {
            for (const [sku, quantity] of Object.entries(data.stock_data)) {
                params.push('stock_data[' + encodeURIComponent(sku) + ']=' + encodeURIComponent(quantity));
            }
        }
        
        return params.join('&');
    }
    
    // ===== BATCH IMPORT SYSTEM =====
    const BATCH_SIZE = 2; // Process 2 products at a time to avoid timeout
    let importState = {
        products: [],
        currentBatch: 0,
        totalBatches: 0,
        successCount: 0,
        failedCount: 0,
        failedProducts: [],
        results: [],
        settings: {}
    };
    
    // Show progress modal
    function showProgressModal() {
        // Ensure modal is visible (remove Tailwind 'hidden') and mark shown
        $('#import-progress-modal').removeClass('hidden').addClass('show');
        $('#progress-modal-title').text('Importing Products...');
        $('#progress-current').text('0');
        $('#progress-total').text(importState.products.length);
        $('#progress-bar-fill').css('width', '0%');
        $('#import-success-count').text('0');
        $('#import-failed-count').text('0');
        $('#current-product-name').text('-');
        $('#import-log').empty();
        $('#import-log-container').hide();
        $('#progress-actions').hide();
        $('#retry-failed-btn').hide();
    }
    
    // Hide progress modal
    function hideProgressModal() {
        // Hide modal again by adding Tailwind 'hidden' and removing shown marker
        $('#import-progress-modal').addClass('hidden').removeClass('show');
    }
    
    // Update progress UI
    function updateProgressUI() {
        const processed = importState.successCount + importState.failedCount;
        const total = importState.products.length;
        const percent = total > 0 ? Math.round((processed / total) * 100) : 0;
        
        $('#progress-current').text(processed);
        $('#progress-total').text(total);
        $('#progress-bar-fill').css('width', percent + '%');
        $('#import-success-count').text(importState.successCount);
        $('#import-failed-count').text(importState.failedCount);
    }
    
    // Add log entry
    function addLogEntry(message, isError = false) {
        const logClass = isError ? 'error' : 'success';
        const icon = isError ? '✗' : '✓';
        $('#import-log').append(`<div class="log-entry ${logClass}">${icon} ${escapeHtml(message)}</div>`);
        
        // Auto-scroll to bottom
        const log = document.getElementById('import-log');
        if (log) log.scrollTop = log.scrollHeight;
    }
    
    // Process next batch
    function processNextBatch() {
        if (importState.currentBatch >= importState.totalBatches) {
            // All batches complete
            finishImport();
            return;
        }
        
        const startIdx = importState.currentBatch * BATCH_SIZE;
        const endIdx = Math.min(startIdx + BATCH_SIZE, importState.products.length);
        const batchProducts = importState.products.slice(startIdx, endIdx);
        
        // Update current product display
        const firstProduct = batchProducts[0];
        if (firstProduct) {
            const name = firstProduct.woocommerce?.title || firstProduct.woocommerce?.name || 'Product';
            $('#current-product-name').text(name + (batchProducts.length > 1 ? ` (+${batchProducts.length - 1} more)` : ''));
        }
        
        // Prepare batch data
        const batchData = {
            action: 'importify_merchant_import_batch',
            nonce: nonceValue,
            markup_type: importState.settings.markupType,
            markup_value: importState.settings.markupValue,
            stock_handling: importState.settings.stockHandling,
            publish: importState.settings.publish,
            include_seo: importState.settings.includeSeo,
            batch_index: startIdx,
            products: batchProducts.map(p => JSON.stringify(p)),
            stock_data: importState.settings.stockData
        };
        
        console.log('Processing batch', importState.currentBatch + 1, 'of', importState.totalBatches, '- products:', batchProducts.length);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            contentType: 'application/x-www-form-urlencoded',
            data: buildFormData(batchData),
            dataType: 'json',
            timeout: 120000, // 2 minute timeout per batch
            success: function(response) {
                console.log('Batch response:', response);
                
                if (response.success && response.data.results) {
                    response.data.results.forEach(result => {
                        if (result.success) {
                            importState.successCount++;
                            addLogEntry(result.product_name + ' - Imported (ID: ' + result.product_id + ')');
                        } else {
                            importState.failedCount++;
                            importState.failedProducts.push({
                                product: importState.products[result.index],
                                error: result.error
                            });
                            addLogEntry(result.product_name + ' - ' + (result.error || 'Failed'), true);
                        }
                        importState.results.push(result);
                    });
                } else {
                    // Batch failed entirely
                    batchProducts.forEach((product, idx) => {
                        importState.failedCount++;
                        const name = product.woocommerce?.title || product.woocommerce?.name || 'Product';
                        importState.failedProducts.push({
                            product: product,
                            error: response.data || 'Batch failed'
                        });
                        addLogEntry(name + ' - Batch error', true);
                    });
                }
                
                updateProgressUI();
                
                // Process next batch with small delay to avoid overwhelming server
                importState.currentBatch++;
                setTimeout(processNextBatch, 500);
            },
            error: function(xhr, status, error) {
                console.error('Batch error:', {status, error, response: xhr.responseText});
                
                // Mark all products in batch as failed
                batchProducts.forEach((product, idx) => {
                    importState.failedCount++;
                    const name = product.woocommerce?.title || product.woocommerce?.name || 'Product';
                    importState.failedProducts.push({
                        product: product,
                        error: error || 'Connection error'
                    });
                    addLogEntry(name + ' - ' + (error || 'Connection error'), true);
                });
                
                updateProgressUI();
                
                // Continue with next batch despite error
                importState.currentBatch++;
                setTimeout(processNextBatch, 1000);
            }
        });
    }
    
    // Finish import process
    function finishImport() {
        $('#progress-modal-title').text('Import Complete');
        $('#current-product-status').hide();
        $('#import-log-container').show();
        $('#progress-actions').show();
        
        if (importState.failedProducts.length > 0) {
            $('#retry-failed-btn').show();
        }
        
        // Re-enable import button
        $('#step-5-import').prop('disabled', false).text('🚀 Start Import');
    }
    
    // Import selected products using batch processing
    function importSelected() {
        if (selectedProducts.length === 0) {
            alert('Please select products to import');
            return;
        }
        
        // Soft limit warning for large imports (recommend smaller batches)
        const RECOMMENDED_BATCH_LIMIT = 25;
        if (selectedProducts.length > RECOMMENDED_BATCH_LIMIT) {
            const confirmLargeImport = confirm(
                'You have selected ' + selectedProducts.length + ' products.\n\n' +
                'For best results, we recommend importing 20-25 products at a time.\n\n' +
                'Larger imports may take longer and have a higher chance of partial failures.\n\n' +
                'Click OK to continue anyway, or Cancel to go back and select fewer products.'
            );
            
            if (!confirmLargeImport) {
                return; // User chose to go back and select fewer products
            }
        }
        
        const markupType = $('input[name="markup-type"]:checked').val();
        const markupValue = markupType === 'add' ? parseFloat($('#markup-percent').val()) || 0 : 
                          (markupType === 'discount' ? parseFloat($('#discount-percent').val()) || 0 : 0);
        const stockHandling = $('input[name="stock-handling"]:checked').val();
        const seoOption = $('input[name="seo-option"]:checked').val();
        const importOption = $('input[name="import-option"]:checked').val();
        
        // Clean products and normalize image fields so backend will import images
        const cleanedProducts = selectedProducts.map(product => {
            const copy = JSON.parse(JSON.stringify(product));

            // Ensure woocommerce object exists
            copy.woocommerce = copy.woocommerce || {};

            // If primary images array is empty, populate from detailed/fallback/seo/shopify using helper
            try {
                const primary = (copy.woocommerce.images && Array.isArray(copy.woocommerce.images)) ? copy.woocommerce.images : [];
                if (!primary || primary.length === 0) {
                    const resolved = getProductImage(copy);
                    if (resolved) {
                        copy.woocommerce.images = [resolved];
                    }
                }

                // Normalize variants images if present
                if (Array.isArray(copy.woocommerce.variants) && copy.woocommerce.variants.length > 0) {
                    copy.woocommerce.variants = copy.woocommerce.variants.map(variant => {
                        const v = Object.assign({}, variant);
                        if (!v.image || (typeof v.image === 'object' && !v.image.src)) {
                            // try variant.s3_image, fallback_image, or use parent image
                            v.image = v.image || v.s3_image || v.fallback_image || (copy.woocommerce.images && copy.woocommerce.images[0]) || '';
                        }
                        return v;
                    });
                }

                // Ensure shopify images are normalized (array of src)
                if (copy.shopify && Array.isArray(copy.shopify.images) && copy.shopify.images.length > 0) {
                    copy.shopify.images = copy.shopify.images.map(img => (typeof img === 'string' ? img : img.src || img.full || img.thumb || ''));
                }
            } catch (e) {
                console.warn('Error normalizing images for product', e);
            }

            return copy;
        });

        // Convert stock data (unique-keyed) back to SKU-keyed payload for backend compatibility.
        const stockDataBySku = {};
        cleanedProducts.forEach(product => {
            const productKey = getProductUniqueKey(product);
            const sku = product.woocommerce?.sku || '';
            if (productKey && sku && stockData[productKey] !== undefined && stockData[productKey] !== '') {
                stockDataBySku[sku] = stockData[productKey];
            }
        });
        
        // Initialize import state
        importState = {
            products: cleanedProducts,
            currentBatch: 0,
            totalBatches: Math.ceil(cleanedProducts.length / BATCH_SIZE),
            successCount: 0,
            failedCount: 0,
            failedProducts: [],
            results: [],
            settings: {
                markupType: markupType,
                markupValue: markupValue,
                stockHandling: stockHandling,
                publish: importOption === 'publish' ? '1' : '0',
                includeSeo: seoOption === 'include' ? '1' : '0',
                stockData: stockDataBySku
            }
        };
        
        console.log('Starting batch import:', importState.totalBatches, 'batches for', cleanedProducts.length, 'products');
        
        // Disable import button and show progress
        $('#step-5-import').prop('disabled', true).text('Importing...');
        showProgressModal();
        
        // Start processing
        processNextBatch();
    }
    
    // Retry failed products
    function retryFailed() {
        if (importState.failedProducts.length === 0) {
            alert('No failed products to retry');
            return;
        }
        
        // Reset state for retry
        const failedToRetry = importState.failedProducts.map(f => f.product);
        
        importState.products = failedToRetry;
        importState.currentBatch = 0;
        importState.totalBatches = Math.ceil(failedToRetry.length / BATCH_SIZE);
        importState.successCount = 0;
        importState.failedCount = 0;
        importState.failedProducts = [];
        importState.results = [];
        
        $('#progress-modal-title').text('Retrying Failed Products...');
        $('#current-product-status').show();
        $('#import-log').empty();
        $('#progress-actions').hide();
        updateProgressUI();
        
        processNextBatch();
    }
    
    // Progress modal event handlers
    $('#progress-done-btn').on('click', function() {
        hideProgressModal();
        
        // Reset wizard if any products were imported
        if (importState.successCount > 0) {
            selectedProducts = [];
            stockData = {};
            $('.product-checkbox').prop('checked', false);
            updateSelectedCount();
            currentStep = 1;
            goToStep(1);
            loadProducts();
        }
    });
    
    $('#retry-failed-btn').on('click', function() {
        retryFailed();
    });
    
    // Stock handling toggle
    $('input[name="stock-handling"]').on('change', function() {
        if ($(this).val() === 'edit-bulk') {
            $('#bulk-stock-editor').show();
            stockCurrentPage = 1; // Reset to first page
            populateStockTable();
        } else {
            $('#bulk-stock-editor').hide();
            stockData = {}; // Clear stock data
        }
    });
    
    // SEO option toggle
    $('input[name="seo-option"]').on('change', function() {
        toggleSeoPreview();
    });
    
    // ===== EVENT HANDLERS - MODE SELECTION =====
    $('.mode-button').on('click', function() {
        const mode = $(this).data('mode');
        switchMode(mode);
    });
    
    // Event Handlers - Step Navigation
    $('#step-1-next').on('click', function() {
        goToStep(2);
    });
    
    $('#step-2-back').on('click', function() {
        goToStep(1);
    });
    
    $('#step-2-next').on('click', function() {
        goToStep(3);
    });
    
    $('#step-3-back').on('click', function() {
        goToStep(2);
    });
    
    $('#step-3-next').on('click', function() {
        goToStep(4);
    });
    
    $('#step-4-back').on('click', function() {
        goToStep(3);
    });
    
    $('#step-4-next').on('click', function() {
        goToStep(5);
    });
    
    $('#step-5-back').on('click', function() {
        goToStep(4);
    });
    
    $('#step-5-import').on('click', function() {
        importSelected();
    });
    
    // SEO Preview Pagination
    $('#seo-preview-prev').on('click', function(e) {
        e.preventDefault();
        if (seoPreviewPage > 1) {
            seoPreviewPage--;
            populateSeoPreview();
        }
    });
    
    $('#seo-preview-next').on('click', function(e) {
        e.preventDefault();
        const totalPages = Math.ceil(selectedProducts.length / seoPreviewPerPage);
        if (seoPreviewPage < totalPages) {
            seoPreviewPage++;
            populateSeoPreview();
        }
    });
    
    // Event Handlers - Products Table
    $('#refresh-products').on('click', loadProducts);
    
    $('#supplier-filter').on('change', function() {
        currentPage = 1;
        $('#category-filter').empty().append('<option value="">All Categories</option>');
        $('#brand-filter').empty().append('<option value="">All Brands</option>');
        $('#currency-filter').empty().append('<option value="">All Currencies</option>');
        resetMarketplaceSupplierFilter();
        
        // Show/hide supplier search field based on selection
        if ($(this).val() === 'marketplace') {
            $('#supplier-search-group').show();
        } else {
            $('#supplier-search-group').hide();
        }
        
        loadProducts();
    });
    
    // Currency filter triggers new load (server-side filtering)
    $('#currency-filter').on('change', function() {
        currentPage = 1;
        loadProducts();
    });
    
    $('#clear-filters').on('click', function() {
        $('#product-search').val('');
        resetMarketplaceSupplierFilter();
        $('#category-filter, #brand-filter, #supplier-filter, #currency-filter, #platform-filter').val('');
        $('#sort-by').val('newest');
        $('#supplier-search-group').hide(); // Hide supplier search when clearing
        currentPage = 1; // Reset to page 1 when clearing filters
        displayProducts();
    });
    
    // Filter/sort change handlers - reset to page 1 when filters change
    $('#category-filter, #brand-filter, #platform-filter, #sort-by').on('change', function() {
        currentPage = 1; // Reset to page 1 when filter changes
        displayProducts();
    });
    
    // Search with debounce to avoid too many calls
    let searchTimeout;
    $('#product-search').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            currentPage = 1; // Reset to page 1 when search changes
            displayProducts();
        }, 300); // Wait 300ms after typing stops
    });
    
    // Marketplace supplier dropdown
    $('#supplier-search').on('change', function() {
        currentPage = 1;
        displayProducts();
    });
    
    $('#products-per-page').on('change', function() {
        productsPerPage = parseInt($(this).val());
        currentPage = 1; // Reset to first page when changing per page count
        displayProducts();
    });
    
    // Products pagination handlers - no page reload
    $('#prev-page').on('click', function(e) {
        e.preventDefault();
        if (currentPage > 1) {
            currentPage--;
            displayProducts();
            // Scroll to top of products container
            $('html, body').animate({
                scrollTop: $('#products-container').offset().top - 100
            }, 200);
        }
    });
    
    $('#next-page').on('click', function(e) {
        e.preventDefault();
        const totalPages = Math.ceil(filteredProducts.length / productsPerPage);
        if (currentPage < totalPages) {
            currentPage++;
            displayProducts();
            // Scroll to top of products container
            $('html, body').animate({
                scrollTop: $('#products-container').offset().top - 100
            }, 200);
        }
    });
    
    // Stock pagination handlers - no page reload
    $('#stock-prev-page').on('click', function(e) {
        e.preventDefault();
        if (stockCurrentPage > 1) {
            stockCurrentPage--;
            populateStockTable();
            // Scroll to top of stock editor
            $('html, body').animate({
                scrollTop: $('#bulk-stock-editor').offset().top - 100
            }, 200);
        }
    });
    
    $('#stock-next-page').on('click', function(e) {
        e.preventDefault();
        const totalPages = Math.ceil(selectedProducts.length / stockPerPage);
        if (stockCurrentPage < totalPages) {
            stockCurrentPage++;
            populateStockTable();
            // Scroll to top of stock editor
            $('html, body').animate({
                scrollTop: $('#bulk-stock-editor').offset().top - 100
            }, 200);
        }
    });
    
    // Load on page load
    loadSupplierTaxonomies();
    updateStepIndicator(1);
    
    // ===== INITIALIZE MODE =====
    // Check if suppliers are configured
    const hasSuppliersConfigured = importifyMerchant && importifyMerchant.hasSuppliers;
    
    if (hasSuppliersConfigured) {
        // Load my suppliers products by default
        loadProducts();
    } else {
        // Load marketplace products
        switchMode('marketplace');
    }
});