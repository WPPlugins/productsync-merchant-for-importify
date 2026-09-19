<?php

// Import Products Page

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if (!current_user_can('manage_woocommerce')) {
    wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'productsync-merchant-for-importify'));
}

$settings = Importify_Merchant_Settings::get_instance();
$suppliers = $settings->get_suppliers();
$selected_supplier = isset($_GET['supplier']) ? sanitize_text_field($_GET['supplier']) : '';

?>


<div class="wrap productsync-merchant-for-importify-products bg-gray-50 min-h-screen p-6">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 flex items-center gap-3">
                <i class="fas fa-boxes text-blue-600"></i>
                <?php esc_html_e('Import Products', 'productsync-merchant-for-importify'); ?>
            </h1>
        </div>
        
        <!-- Status Check - Only shown when NO suppliers configured -->
        <div class="status-check">
            <?php
            $all_suppliers = Importify_Merchant_Settings::get_all_suppliers();
            
            if (empty($all_suppliers)) {
                echo '<div class="bg-blue-50 border-l-4 border-blue-500 text-blue-700 p-4 rounded-lg mb-4 shadow-sm">';
                echo '<div class="flex items-start gap-3">';
                echo '<i class="fas fa-info-circle text-blue-500 mt-0.5"></i>';
                echo '<div>';
                echo '<p class="text-sm">';
                esc_html_e('No suppliers configured in your Settings.', 'productsync-merchant-for-importify');
                echo ' <strong>' . esc_html_e('But don\'t worry!', 'productsync-merchant-for-importify') . '</strong> ';
                esc_html_e('You can still browse and import products from our Marketplace below.', 'productsync-merchant-for-importify');
                echo '</p></div></div></div>';
                
                echo '<div class="bg-blue-50 border-l-4 border-blue-500 text-blue-700 p-4 rounded-lg shadow-sm mb-6">';
                echo '<div class="flex items-start gap-3">';
                echo '<i class="fas fa-cog text-blue-500 mt-0.5"></i>';
                echo '<div>';
                echo '<strong>' . esc_html_e('To add your own suppliers:', 'productsync-merchant-for-importify') . '</strong> ';
                echo '<a href="' . esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')) . '" class="text-blue-700 underline hover:text-blue-900 font-medium">';
                esc_html_e('Go to Settings', 'productsync-merchant-for-importify');
                echo '</a></div></div></div>';
            }
            ?>
        </div>
        
        <!-- Mode Selector & Marketplace Panels - Only shown when NO suppliers configured -->
        <?php if (empty($all_suppliers)): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
            <div class="flex items-center gap-3 mb-2">
                <i class="fas fa-store text-green-600 text-xl"></i>
                <h3 class="text-xl font-semibold text-gray-900"><?php esc_html_e('Browse Products From Marketplace', 'productsync-merchant-for-importify'); ?></h3>
            </div>
            <p class="text-gray-600 text-sm">
                <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>
                <?php esc_html_e('💡 Tip: Browse products from all suppliers who have enabled marketplace mode.', 'productsync-merchant-for-importify'); ?>
            </p>
        </div>
        
        <!-- Marketplace Suppliers Preview -->
        <div id="marketplace-suppliers-panel" class="marketplace-suppliers-panel bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
            <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fas fa-users text-blue-600"></i>
                <?php esc_html_e('Available Suppliers', 'productsync-merchant-for-importify'); ?>
            </h3>
            <div id="marketplace-suppliers-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <div class="col-span-full text-center py-8 text-gray-500">
                    <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                    <p><?php esc_html_e('Loading suppliers...', 'productsync-merchant-for-importify'); ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Step Indicator -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
            <div class="flex items-center justify-between max-w-3xl mx-auto">
                <?php
                $steps = [
                    1 => esc_html__('Select Products', 'productsync-merchant-for-importify'),
                    2 => esc_html__('Pricing', 'productsync-merchant-for-importify'),
                    3 => esc_html__('Stock', 'productsync-merchant-for-importify'),
                    4 => esc_html__('SEO', 'productsync-merchant-for-importify'),
                    5 => esc_html__('Finish', 'productsync-merchant-for-importify')
                ];
                
                $step_num = 1;
                foreach ($steps as $num => $label):
                    $is_last = ($num == 5);
                ?>
                    <div class="flex items-center flex-1">
                        <div class="flex flex-col items-center">
                            <div id="step-<?php echo esc_attr($num); ?>-indicator" class="step-indicator w-10 h-10 rounded-full bg-gray-200 text-gray-600 flex items-center justify-center font-semibold text-sm transition-all duration-300">
                                <?php echo esc_html($num); ?>
                            </div>
                            <div class="step-label text-xs text-gray-500 mt-2 whitespace-nowrap"><?php echo esc_html($label); ?></div>
                        </div>
                        <?php if (!$is_last): ?>
                            <div class="step-connector flex-1 h-0.5 bg-gray-200 mx-4"></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- STEP 1: SELECT PRODUCTS -->
        <div class="wizard-step bg-white rounded-xl shadow-sm border border-gray-200" id="wizard-step-1" style="display: block;">
            <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 rounded-t-xl">
                <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-shopping-cart text-blue-600"></i>
                    <?php esc_html_e('Step 1: Select Products to Import', 'productsync-merchant-for-importify'); ?>
                </h2>
                <p class="text-gray-600 text-sm mt-1"><?php esc_html_e('Browse and select the products you want to import from your supplier.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            
            <div class="p-6">
                <!-- Filters & Sorting -->
                <div class="space-y-4 mb-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- Supplier Filter -->
                        <div class="control-group">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-truck mr-1 text-gray-400"></i> <?php esc_html_e('Supplier', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <select id="supplier-filter" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value=""><?php esc_html_e('All Suppliers', 'productsync-merchant-for-importify'); ?></option>
                                <option value="marketplace">🌐 <?php esc_html_e('Marketplace Products', 'productsync-merchant-for-importify'); ?></option>
                                <?php foreach ($all_suppliers as $supplier): ?>
                                    <option value="<?php echo esc_attr($supplier->supplier_id); ?>">
                                        <?php echo esc_html($supplier->supplier_name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Currency Filter -->
                        <div class="control-group">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-dollar-sign mr-1 text-gray-400"></i> <?php esc_html_e('Currency', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <select id="currency-filter" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value=""><?php esc_html_e('All Currencies', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                        </div>
                        
                        <!-- Platform Filter -->
                        <div class="control-group">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fab fa-wordpress mr-1 text-gray-400"></i> <?php esc_html_e('Platform', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <select id="platform-filter" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value=""><?php esc_html_e('All Platforms', 'productsync-merchant-for-importify'); ?></option>
                                <option value="wordpress"><?php esc_html_e('WordPress', 'productsync-merchant-for-importify'); ?></option>
                                <option value="shopify"><?php esc_html_e('Shopify', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                        </div>
                        
                        <!-- Search -->
                        <div class="control-group">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-search mr-1 text-gray-400"></i> <?php esc_html_e('Search Products', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <input type="text" id="product-search" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="<?php esc_html_e('Search by name, SKU...', 'productsync-merchant-for-importify'); ?>">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- Supplier Filter (for Marketplace) -->
                        <div class="control-group" id="supplier-search-group" style="display: none;">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-building mr-1 text-gray-400"></i> <?php esc_html_e('From which supplier?', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <select id="supplier-search" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value=""><?php esc_html_e('All Marketplace Suppliers', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                        </div>
                        
                        <!-- Category Filter -->
                        <div class="control-group">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-folder mr-1 text-gray-400"></i> <?php esc_html_e('Category', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <select id="category-filter" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value=""><?php esc_html_e('All Categories', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                        </div>
                        
                        <!-- Brand Filter -->
                        <div class="control-group">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-tag mr-1 text-gray-400"></i> <?php esc_html_e('Brand', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <select id="brand-filter" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value=""><?php esc_html_e('All Brands', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                        </div>
                        
                        <!-- Sort -->
                        <div class="control-group">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-sort-amount-down mr-1 text-gray-400"></i> <?php esc_html_e('Sort By', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <select id="sort-by" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="newest"><?php esc_html_e('Date Added (Newest)', 'productsync-merchant-for-importify'); ?></option>
                                <option value="oldest"><?php esc_html_e('Date Added (Oldest)', 'productsync-merchant-for-importify'); ?></option>
                                <option value="price-low"><?php esc_html_e('Price (Low to High)', 'productsync-merchant-for-importify'); ?></option>
                                <option value="price-high"><?php esc_html_e('Price (High to Low)', 'productsync-merchant-for-importify'); ?></option>
                                <option value="name-asc"><?php esc_html_e('Name (A-Z)', 'productsync-merchant-for-importify'); ?></option>
                                <option value="name-desc"><?php esc_html_e('Name (Z-A)', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                        <div class="flex items-center gap-3">
                            <!-- Products Per Page -->
                            <div class="control-group">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-list-ul mr-1 text-gray-400"></i> <?php esc_html_e('Per Page', 'productsync-merchant-for-importify'); ?>
                                </label>
                                <select id="products-per-page" class="rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="10">10</option>
                                    <option value="20" selected>20</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-3 mt-6">
                            <button type="button" id="refresh-products" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors shadow-sm">
                                <i class="fas fa-sync-alt"></i> <?php esc_html_e('Refresh', 'productsync-merchant-for-importify'); ?>
                            </button>
                            <button type="button" id="clear-filters" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                                <i class="fas fa-eraser"></i> <?php esc_html_e('Clear Filters', 'productsync-merchant-for-importify'); ?>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Loading Spinner -->
                <div id="loading-spinner" class="spinner hidden text-center py-8">
                    <i class="fas fa-spinner fa-spin text-3xl text-blue-600"></i>
                </div>
                
                <!-- Products Table -->
                <div id="products-container" class="products-table-wrapper overflow-x-auto">
                    <div class="bg-gray-50 rounded-lg p-8 text-center text-gray-500">
                        <i class="fas fa-cloud-upload-alt text-3xl mb-2 block"></i>
                        <p><?php esc_html_e('Click "Refresh" to load products from supplier', 'productsync-merchant-for-importify'); ?></p>
                    </div>
                </div>
                
                <!-- Pagination -->
                <div id="pagination-controls" class="pagination-controls hidden flex items-center justify-center gap-4 mt-6">
                    <button type="button" id="prev-page" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                        <i class="fas fa-chevron-left"></i> <?php esc_html_e('Previous', 'productsync-merchant-for-importify'); ?>
                    </button>
                    <span class="page-info text-gray-600">
                        <span id="current-page">1</span> / <span id="total-pages">1</span>
                    </span>
                    <button type="button" id="next-page" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                        <?php esc_html_e('Next', 'productsync-merchant-for-importify'); ?> <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                
                <div class="step-selected-info mt-6 pt-4 border-t border-gray-200">
                    <span id="selected-count" class="selected-count-badge inline-flex items-center gap-2 px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm font-medium">
                        <i class="fas fa-check-circle"></i> 0 products selected
                    </span>
                </div>
                
                <!-- Step Navigation -->
                <div class="step-navigation flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200">
                    <button type="button" class="button" id="step-1-back" style="display: none;">
                        <i class="fas fa-arrow-left mr-2"></i> <?php esc_html_e('Back', 'productsync-merchant-for-importify'); ?>
                    </button>
                    <button type="button" class="button button-primary inline-flex items-center gap-2 px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed" id="step-1-next" disabled>
                        <?php esc_html_e('Next: Pricing', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- STEP 2: PRICING -->
        <div class="wizard-step bg-white rounded-xl shadow-sm border border-gray-200 hidden" id="wizard-step-2">
            <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 rounded-t-xl">
                <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-dollar-sign text-green-600"></i>
                    <?php esc_html_e('Step 2: Pricing', 'productsync-merchant-for-importify'); ?>
                </h2>
                <p class="text-gray-600 text-sm mt-1"><?php esc_html_e('Choose how to adjust the product prices from your supplier.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            
            <div class="p-6">
                <div class="pricing-step-panel">
                    <div class="pricing-controls space-y-4">
                        <div class="price-adjustment flex items-center gap-3 p-3 bg-gray-50 rounded-lg border border-gray-200">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="markup-type" value="none" checked class="w-4 h-4 text-blue-600">
                                <span class="font-medium text-gray-700"><?php esc_html_e('Keep Original Price', 'productsync-merchant-for-importify'); ?></span>
                            </label>
                        </div>
                        
                        <div class="price-adjustment flex items-center gap-3 p-3 bg-gray-50 rounded-lg border border-gray-200">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="markup-type" value="add" class="w-4 h-4 text-blue-600">
                                <span class="font-medium text-gray-700"><?php esc_html_e('Add Markup', 'productsync-merchant-for-importify'); ?></span>
                            </label>
                            <input type="number" id="markup-percent" class="price-input w-24 px-3 py-1 border border-gray-300 rounded-lg" placeholder="50" min="0" max="9999" value="0">
                            <span class="text-gray-600">%</span>
                        </div>
                        
                        <div class="price-adjustment flex items-center gap-3 p-3 bg-gray-50 rounded-lg border border-gray-200">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="markup-type" value="discount" class="w-4 h-4 text-blue-600">
                                <span class="font-medium text-gray-700"><?php esc_html_e('Apply Discount', 'productsync-merchant-for-importify'); ?></span>
                            </label>
                            <input type="number" id="discount-percent" class="price-input w-24 px-3 py-1 border border-gray-300 rounded-lg" placeholder="20" min="0" max="100" value="0">
                            <span class="text-gray-600">%</span>
                        </div>
                    </div>
                </div>
                
                <!-- Step Navigation -->
                <div class="step-navigation flex justify-between gap-3 mt-6 pt-4 border-t border-gray-200">
                    <button type="button" class="button inline-flex items-center gap-2 px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors" id="step-2-back">
                        <i class="fas fa-arrow-left"></i> <?php esc_html_e('Back: Select Products', 'productsync-merchant-for-importify'); ?>
                    </button>
                    <button type="button" class="button button-primary inline-flex items-center gap-2 px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors" id="step-2-next">
                        <?php esc_html_e('Next: Stock Handling', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- STEP 3: STOCK HANDLING -->
        <div class="wizard-step bg-white rounded-xl shadow-sm border border-gray-200 hidden" id="wizard-step-3">
            <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 rounded-t-xl">
                <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-boxes text-purple-600"></i>
                    <?php esc_html_e('Step 3: Stock Handling', 'productsync-merchant-for-importify'); ?>
                </h2>
                <p class="text-gray-600 text-sm mt-1"><?php esc_html_e('Choose how to manage stock for your imported products.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            
            <div class="p-6">
                <div class="stock-handling-panel">
                    <div class="stock-options space-y-4">
                        <div class="stock-option p-4 bg-gray-50 rounded-lg border border-gray-200">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="radio" name="stock-handling" value="keep-supplier" checked class="w-4 h-4 text-blue-600 mt-0.5">
                                <div>
                                    <span class="option-title font-semibold text-gray-900 block"><?php esc_html_e('Keep Supplier Stock', 'productsync-merchant-for-importify'); ?></span>
                                    <span class="option-description text-sm text-gray-600"><?php esc_html_e('Use the same stock quantity as your supplier', 'productsync-merchant-for-importify'); ?></span>
                                </div>
                            </label>
                        </div>
                        
                        <div class="stock-option p-4 bg-gray-50 rounded-lg border border-gray-200">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="radio" name="stock-handling" value="edit-bulk" class="w-4 h-4 text-blue-600 mt-0.5">
                                <div>
                                    <span class="option-title font-semibold text-gray-900 block"><?php esc_html_e('Edit Bulk Stock', 'productsync-merchant-for-importify'); ?></span>
                                    <span class="option-description text-sm text-gray-600"><?php esc_html_e('Set custom stock quantities for each product', 'productsync-merchant-for-importify'); ?></span>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Bulk Stock Editor -->
                    <div id="bulk-stock-editor" class="bulk-stock-editor hidden mt-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-3 flex items-center gap-2">
                            <i class="fas fa-edit text-gray-600"></i> <?php esc_html_e('Edit Stock Quantities', 'productsync-merchant-for-importify'); ?>
                        </h3>
                        <p class="text-gray-600 text-sm mb-4"><?php esc_html_e('Enter the stock quantity for each product below:', 'productsync-merchant-for-importify'); ?></p>
                        
                        <div class="stock-table-wrapper overflow-x-auto">
                            <table class="stock-edit-table min-w-full bg-white border border-gray-200 rounded-lg">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b"><?php esc_html_e('Product Name', 'productsync-merchant-for-importify'); ?></th>
                                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b"><?php esc_html_e('Product SKU', 'productsync-merchant-for-importify'); ?></th>
                                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b"><?php esc_html_e('Supplier Stock', 'productsync-merchant-for-importify'); ?></th>
                                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b"><?php esc_html_e('Your Stock', 'productsync-merchant-for-importify'); ?></th>
                                    </tr>
                                </thead>
                                <tbody id="stock-editor-tbody">
                                    <!-- Populated by JavaScript -->
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Stock Pagination -->
                        <div id="stock-pagination-controls" class="pagination-controls hidden flex items-center justify-center gap-4 mt-6">
                            <button type="button" id="stock-prev-page" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                                <i class="fas fa-chevron-left"></i> <?php esc_html_e('Previous', 'productsync-merchant-for-importify'); ?>
                            </button>
                            <span class="page-info text-gray-600"><span id="stock-current-page">1</span> / <span id="stock-total-pages">1</span></span>
                            <button type="button" id="stock-next-page" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                                <?php esc_html_e('Next', 'productsync-merchant-for-importify'); ?> <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Step Navigation -->
                <div class="step-navigation flex justify-between gap-3 mt-6 pt-4 border-t border-gray-200">
                    <button type="button" class="button inline-flex items-center gap-2 px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors" id="step-3-back">
                        <i class="fas fa-arrow-left"></i> <?php esc_html_e('Back: Pricing', 'productsync-merchant-for-importify'); ?>
                    </button>
                    <button type="button" class="button button-primary inline-flex items-center gap-2 px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors" id="step-3-next">
                        <?php esc_html_e('Next: SEO', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- STEP 4: SEO -->
        <div class="wizard-step bg-white rounded-xl shadow-sm border border-gray-200 hidden" id="wizard-step-4">
            <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 rounded-t-xl">
                <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-chart-line text-indigo-600"></i>
                    <?php esc_html_e('Step 4: SEO Settings', 'productsync-merchant-for-importify'); ?>
                </h2>
                <p class="text-gray-600 text-sm mt-1"><?php esc_html_e('Choose whether to include SEO data for your imported products. SEO helps your products appear in search engine results.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            
            <div class="p-6">
                <div class="seo-step-panel">
                    <div class="seo-options space-y-4">
                        <div class="seo-option p-4 bg-gray-50 rounded-lg border border-gray-200">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="radio" name="seo-option" value="include" checked class="w-4 h-4 text-blue-600 mt-0.5">
                                <div>
                                    <span class="option-title font-semibold text-gray-900 block">✓ <?php esc_html_e('Include SEO', 'productsync-merchant-for-importify'); ?></span>
                                    <span class="option-description text-sm text-gray-600"><?php esc_html_e('Import SEO data (title, description, image, keywords) from supplier. SEO will be managed by Importify and can be edited in the Products SEO page.', 'productsync-merchant-for-importify'); ?></span>
                                </div>
                            </label>
                        </div>
                        
                        <div class="seo-option p-4 bg-gray-50 rounded-lg border border-gray-200">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="radio" name="seo-option" value="skip" class="w-4 h-4 text-blue-600 mt-0.5">
                                <div>
                                    <span class="option-title font-semibold text-gray-900 block">✗ <?php esc_html_e('Skip SEO', 'productsync-merchant-for-importify'); ?></span>
                                    <span class="option-description text-sm text-gray-600"><?php esc_html_e('Do not import SEO data. You can manage SEO using your own SEO plugin or add it later.', 'productsync-merchant-for-importify'); ?></span>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <!-- SEO Preview -->
                    <div id="seo-preview-section" class="seo-preview-section mt-6 bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                                    <i class="fas fa-eye text-blue-600"></i> <?php esc_html_e('SEO Preview', 'productsync-merchant-for-importify'); ?>
                                </h3>
                                <p class="text-gray-600 text-sm"><?php esc_html_e('Preview of SEO data that will be imported for your products:', 'productsync-merchant-for-importify'); ?></p>
                            </div>
                            <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-4 py-2 text-sm font-medium text-blue-700 border border-blue-100">
                                <i class="fas fa-check-circle"></i> <?php esc_html_e('Live preview', 'productsync-merchant-for-importify'); ?>
                            </span>
                        </div>

                        <div id="seo-preview-list" class="seo-preview-list grid gap-4">
                            <!-- Populated by JavaScript -->
                        </div>
                        
                        <!-- SEO Preview Pagination -->
                        <div id="seo-preview-pagination" class="pagination-controls hidden flex items-center justify-center gap-4 mt-6">
                            <button type="button" id="seo-preview-prev" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                                <i class="fas fa-chevron-left"></i> <?php esc_html_e('Previous', 'productsync-merchant-for-importify'); ?>
                            </button>
                            <span class="page-info text-gray-600"><span id="seo-preview-current">1</span> / <span id="seo-preview-total">1</span></span>
                            <button type="button" id="seo-preview-next" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                                <?php esc_html_e('Next', 'productsync-merchant-for-importify'); ?> <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="seo-info-box mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <p class="text-sm text-blue-800">
                            <strong><i class="fas fa-lightbulb mr-2"></i> <?php esc_html_e('Tip:', 'productsync-merchant-for-importify'); ?></strong> <?php esc_html_e('After importing, you can edit SEO for each product in the', 'productsync-merchant-for-importify'); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-seo')); ?>" class="text-blue-700 underline font-medium"><?php esc_html_e('Products SEO', 'productsync-merchant-for-importify'); ?></a> <?php esc_html_e('page.', 'productsync-merchant-for-importify'); ?>
                        </p>
                    </div>
                </div>
                
                <!-- Step Navigation -->
                <div class="step-navigation flex justify-between gap-3 mt-6 pt-4 border-t border-gray-200">
                    <button type="button" class="button inline-flex items-center gap-2 px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors" id="step-4-back">
                        <i class="fas fa-arrow-left"></i> <?php esc_html_e('Back: Stock', 'productsync-merchant-for-importify'); ?>
                    </button>
                    <button type="button" class="button button-primary inline-flex items-center gap-2 px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors" id="step-4-next">
                        <?php esc_html_e('Next: Finish', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- STEP 5: FINISH / IMPORT OPTIONS -->
        <div class="wizard-step bg-white rounded-xl shadow-sm border border-gray-200 hidden" id="wizard-step-5">
            <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 rounded-t-xl">
                <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-flag-checkered text-green-600"></i>
                    <?php esc_html_e('Step 5: Finish Import', 'productsync-merchant-for-importify'); ?>
                </h2>
                <p class="text-gray-600 text-sm mt-1"><?php esc_html_e('Choose how you want to import these products.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            
            <div class="p-6">
                <div class="import-options-panel">
                    <div class="import-option-box space-y-4">
                        <div class="import-option p-4 bg-gray-50 rounded-lg border border-gray-200">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="radio" name="import-option" value="draft" id="import-draft-option" checked class="w-4 h-4 text-blue-600 mt-0.5">
                                <div>
                                    <span class="option-title font-semibold text-gray-900 block"><?php esc_html_e('Import as Draft', 'productsync-merchant-for-importify'); ?></span>
                                    <span class="option-description text-sm text-gray-600"><?php esc_html_e('Products will be saved as drafts. You can review and edit before publishing.', 'productsync-merchant-for-importify'); ?></span>
                                </div>
                            </label>
                        </div>
                        
                        <div class="import-option p-4 bg-gray-50 rounded-lg border border-gray-200">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="radio" name="import-option" value="publish" id="import-publish-option" class="w-4 h-4 text-blue-600 mt-0.5">
                                <div>
                                    <span class="option-title font-semibold text-gray-900 block"><?php esc_html_e('Import & Publish', 'productsync-merchant-for-importify'); ?></span>
                                    <span class="option-description text-sm text-gray-600"><?php esc_html_e('Products will be imported and immediately published to your store.', 'productsync-merchant-for-importify'); ?></span>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <div id="import-summary" class="import-summary mt-6 grid gap-4">
                        <!-- Summary will be populated by JavaScript -->
                    </div>
                </div>
                
                <!-- Step Navigation -->
                <div class="step-navigation flex justify-between gap-3 mt-6 pt-4 border-t border-gray-200">
                    <button type="button" class="button inline-flex items-center gap-2 px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors" id="step-5-back">
                        <i class="fas fa-arrow-left"></i> <?php esc_html_e('Back: SEO', 'productsync-merchant-for-importify'); ?>
                    </button>
                    <button type="button" class="button button-primary button-large inline-flex items-center gap-2 px-8 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-semibold" id="step-5-import">
                        <i class="fas fa-rocket"></i> <?php esc_html_e('Start Import', 'productsync-merchant-for-importify'); ?>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Import Progress Modal -->
        <div id="import-progress-modal" class="import-progress-modal fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
            <div class="progress-modal-content bg-white rounded-xl shadow-2xl max-w-lg w-full mx-4">
                <div class="p-6">
                    <h2 id="progress-modal-title" class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i class="fas fa-spinner fa-spin text-blue-600"></i>
                        <?php esc_html_e('Importing Products...', 'productsync-merchant-for-importify'); ?>
                    </h2>
                    
                    <div class="progress-bar-container mb-4">
                        <div class="progress-bar bg-gray-200 rounded-full h-4 overflow-hidden">
                            <div class="progress-bar-fill bg-blue-600 h-4 transition-all duration-300" id="progress-bar-fill" style="width: 0%"></div>
                        </div>
                        <div class="progress-text text-center text-sm text-gray-600 mt-2">
                            <span id="progress-current">0</span> / <span id="progress-total">0</span> <?php esc_html_e('products', 'productsync-merchant-for-importify'); ?>
                        </div>
                    </div>
                    
                    <div class="progress-status flex justify-center gap-6 mb-4 p-3 bg-gray-50 rounded-lg">
                        <div class="status-item flex items-center gap-2">
                            <span class="status-icon success text-green-600"><i class="fas fa-check-circle"></i></span>
                            <span class="status-label text-gray-600"><?php esc_html_e('Imported:', 'productsync-merchant-for-importify'); ?></span>
                            <span class="status-count font-semibold text-green-600" id="import-success-count">0</span>
                        </div>
                        <div class="status-item flex items-center gap-2">
                            <span class="status-icon failed text-red-600"><i class="fas fa-times-circle"></i></span>
                            <span class="status-label text-gray-600"><?php esc_html_e('Failed:', 'productsync-merchant-for-importify'); ?></span>
                            <span class="status-count font-semibold text-red-600" id="import-failed-count">0</span>
                        </div>
                    </div>
                    
                    <div class="current-product mb-4 p-3 bg-gray-50 rounded-lg">
                        <span class="current-label text-gray-600"><?php esc_html_e('Processing:', 'productsync-merchant-for-importify'); ?></span>
                        <span class="current-name font-medium text-gray-900" id="current-product-name">-</span>
                    </div>
                    
                    <div class="import-log-container hidden" id="import-log-container">
                        <h4 class="font-semibold text-gray-900 mb-2"><?php esc_html_e('Import Log', 'productsync-merchant-for-importify'); ?></h4>
                        <div class="import-log bg-gray-900 text-green-400 font-mono text-xs p-3 rounded-lg h-40 overflow-y-auto" id="import-log"></div>
                    </div>
                    
                    <div class="progress-actions hidden flex justify-center gap-3 mt-6" id="progress-actions">
                        <button type="button" class="button button-primary inline-flex items-center gap-2 px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors" id="progress-done-btn">
                            <i class="fas fa-check"></i> <?php esc_html_e('Done', 'productsync-merchant-for-importify'); ?>
                        </button>
                        <button type="button" class="button hidden inline-flex items-center gap-2 px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors" id="retry-failed-btn">
                            <i class="fas fa-redo"></i> <?php esc_html_e('Retry Failed', 'productsync-merchant-for-importify'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


