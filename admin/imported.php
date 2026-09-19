<?php
/**
 * Imported Products Management Page
 * View and manage imported products with sync capabilities
 */

if (!defined('ABSPATH')) {
    exit;
}

// Check user capabilities
if ( ! current_user_can( 'manage_woocommerce' ) ) {
    wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'productsync-merchant-for-importify' ) );
}



// Fetch the WooCommerce currency symbol
$currency_symbol = get_woocommerce_currency_symbol();

?>


<div class="wrap productsync-merchant-for-importify-imported">
    <div class="max-w-full mx-auto px-4 py-6">
        
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 flex items-center gap-3">
                <i class="fas fa-boxes text-indigo-600"></i>
                <?php esc_html_e('Imported Products', 'productsync-merchant-for-importify'); ?>
            </h1>
            <p class="text-gray-600 mt-2"><?php esc_html_e('Manage your imported products, update prices and stock levels', 'productsync-merchant-for-importify'); ?></p>
        </div>

        <!-- Tabs -->
        <div class="border-b border-gray-200 mb-6">
            <div class="flex gap-2">
                <button class="tab-btn active px-6 py-3 text-sm font-medium rounded-t-lg transition-all duration-200" data-tab="active">
                    <i class="fas fa-check-circle mr-2 text-green-500"></i>
                    <?php esc_html_e('Active Products', 'productsync-merchant-for-importify'); ?>
                </button>
                <button class="tab-btn px-6 py-3 text-sm font-medium rounded-t-lg transition-all duration-200" data-tab="discontinued">
                    <i class="fas fa-ban mr-2 text-red-500"></i>
                    <?php esc_html_e('Discontinued', 'productsync-merchant-for-importify'); ?>
                </button>
            </div>
        </div>

        <!-- Controls Bar -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <i class="fas fa-sliders-h text-gray-400"></i>
                    <label for="imported-sort-by" class="text-sm font-medium text-gray-700"><?php esc_html_e('Sort by:', 'productsync-merchant-for-importify'); ?></label>
                    <select id="imported-sort-by" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <option value="low-stock" selected><?php esc_html_e('Low Stock First', 'productsync-merchant-for-importify'); ?></option>
                        <option value="high-stock"><?php esc_html_e('Products with Stock First', 'productsync-merchant-for-importify'); ?></option>
                        <option value="name-asc"><?php esc_html_e('Name (A-Z)', 'productsync-merchant-for-importify'); ?></option>
                        <option value="name-desc"><?php esc_html_e('Name (Z-A)', 'productsync-merchant-for-importify'); ?></option>
                        <option value="price-low"><?php esc_html_e('Price (Low to High)', 'productsync-merchant-for-importify'); ?></option>
                        <option value="price-high"><?php esc_html_e('Price (High to Low)', 'productsync-merchant-for-importify'); ?></option>
                    </select>
                </div>
                <button type="button" id="save-all-changes" class="hidden bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-medium transition-colors duration-200 shadow-sm flex items-center gap-2">
                    <i class="fas fa-save"></i>
                    <?php esc_html_e('Save All Changes', 'productsync-merchant-for-importify'); ?>
                </button>
            </div>
        </div>

        <!-- Sync Status Messages -->
        <div id="sync-status" class="hidden mb-4"></div>

        <!-- Active Products Tab -->
        <div id="tab-active" class="tab-content active">
            <!-- Products Table -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('Product Name', 'productsync-merchant-for-importify'); ?></th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('SKU', 'productsync-merchant-for-importify'); ?></th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('WC Price', 'productsync-merchant-for-importify'); ?></th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('New Price', 'productsync-merchant-for-importify'); ?></th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('WC Stock', 'productsync-merchant-for-importify'); ?></th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('New Stock', 'productsync-merchant-for-importify'); ?></th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('Status', 'productsync-merchant-for-importify'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="products-tbody" class="bg-white divide-y divide-gray-200">
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <i class="fas fa-spinner fa-spin text-indigo-500 text-3xl"></i>
                                    <p class="text-gray-500"><?php esc_html_e('Loading products...', 'productsync-merchant-for-importify'); ?></p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div id="pagination" class="hidden flex items-center justify-between mt-6">
                <div class="flex gap-2">
                    <button type="button" id="prev-page" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors duration-200">
                        <i class="fas fa-chevron-left mr-1"></i>
                        <?php esc_html_e('Previous', 'productsync-merchant-for-importify'); ?>
                    </button>
                    <button type="button" id="next-page" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors duration-200">
                        <?php esc_html_e('Next', 'productsync-merchant-for-importify'); ?>
                        <i class="fas fa-chevron-right ml-1"></i>
                    </button>
                </div>
                <span class="text-sm text-gray-600">
                    <?php esc_html_e('Page', 'productsync-merchant-for-importify'); ?> <span id="current-page" class="font-medium">1</span> 
                    <?php esc_html_e('of', 'productsync-merchant-for-importify'); ?> <span id="total-pages" class="font-medium">1</span>
                </span>
            </div>

            <!-- Supplier Catalog Reference -->
            <div class="mt-12 bg-gray-50 rounded-xl border border-gray-200 overflow-hidden">
                <div class="bg-gradient-to-r from-indigo-50 to-blue-50 px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-book text-indigo-600"></i>
                        <?php esc_html_e('Supplier Catalog Reference', 'productsync-merchant-for-importify'); ?>
                    </h3>
                    <p class="text-sm text-gray-600 mt-1"><?php esc_html_e('Use this reference table to compare supplier prices and stock when updating your imported products above.', 'productsync-merchant-for-importify'); ?></p>
                </div>

                <!-- Filters -->
                <div class="p-6 bg-white border-b border-gray-200">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-truck mr-1 text-gray-400"></i>
                                <?php esc_html_e('Supplier', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <select id="ref-supplier-filter" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value=""><?php esc_html_e('All Suppliers', 'productsync-merchant-for-importify'); ?></option>
                                <?php 
                                if (class_exists('Importify_Merchant_Settings')) {
                                    $all_suppliers = Importify_Merchant_Settings::get_all_suppliers();
                                    if ($all_suppliers) {
                                        foreach ($all_suppliers as $supplier) {
                                            echo '<option value="' . esc_attr($supplier->supplier_id) . '">' . esc_html($supplier->supplier_name) . '</option>';
                                        }
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-search mr-1 text-gray-400"></i>
                                <?php esc_html_e('Search Products', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <input type="text" id="ref-product-search" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="<?php esc_html_e('Search by name, SKU...', 'productsync-merchant-for-importify'); ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-tag mr-1 text-gray-400"></i>
                                <?php esc_html_e('Category', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <select id="ref-category-filter" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value=""><?php esc_html_e('All Categories', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-building mr-1 text-gray-400"></i>
                                <?php esc_html_e('Brand', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <select id="ref-brand-filter" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value=""><?php esc_html_e('All Brands', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-sort-amount-down text-gray-400"></i>
                            <select id="ref-sort-by" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                <option value="newest"><?php esc_html_e('Date Added (Newest)', 'productsync-merchant-for-importify'); ?></option>
                                <option value="oldest"><?php esc_html_e('Date Added (Oldest)', 'productsync-merchant-for-importify'); ?></option>
                                <option value="price-low"><?php esc_html_e('Price (Low to High)', 'productsync-merchant-for-importify'); ?></option>
                                <option value="price-high"><?php esc_html_e('Price (High to Low)', 'productsync-merchant-for-importify'); ?></option>
                                <option value="name-asc"><?php esc_html_e('Name (A-Z)', 'productsync-merchant-for-importify'); ?></option>
                                <option value="name-desc"><?php esc_html_e('Name (Z-A)', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-list-ol text-gray-400"></i>
                            <select id="ref-products-per-page" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                <option value="10">10 <?php esc_html_e('products', 'productsync-merchant-for-importify'); ?></option>
                                <option value="20" selected>20 <?php esc_html_e('products', 'productsync-merchant-for-importify'); ?></option>
                                <option value="50">50 <?php esc_html_e('products', 'productsync-merchant-for-importify'); ?></option>
                                <option value="100">100 <?php esc_html_e('products', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                        </div>
                        <div class="flex gap-2 ml-auto">
                            <button type="button" id="ref-refresh-products" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors duration-200 shadow-sm flex items-center gap-2">
                                <i class="fas fa-sync-alt"></i>
                                <?php esc_html_e('Refresh', 'productsync-merchant-for-importify'); ?>
                            </button>
                            <button type="button" id="ref-clear-filters" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors duration-200 flex items-center gap-2">
                                <i class="fas fa-eraser"></i>
                                <?php esc_html_e('Clear Filters', 'productsync-merchant-for-importify'); ?>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Loading Spinner -->
                <div id="ref-loading-spinner" class="spinner hidden" style="display: none;"></div>

                <!-- Reference Table Container -->
                <div id="ref-products-container" class="p-6 bg-white">
                    <div class="text-center py-12">
                        <i class="fas fa-table text-gray-300 text-5xl mb-3"></i>
                        <p class="text-gray-500"><?php esc_html_e('Click "Refresh" to load supplier products', 'productsync-merchant-for-importify'); ?></p>
                    </div>
                </div>

                <!-- Reference Pagination -->
                <div id="ref-pagination-controls" class="hidden px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between">
                    <div class="flex gap-2">
                        <button type="button" id="ref-prev-page" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-100 transition-colors duration-200">
                            <i class="fas fa-chevron-left mr-1"></i>
                            <?php esc_html_e('Previous', 'productsync-merchant-for-importify'); ?>
                        </button>
                        <button type="button" id="ref-next-page" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-100 transition-colors duration-200">
                            <?php esc_html_e('Next', 'productsync-merchant-for-importify'); ?>
                            <i class="fas fa-chevron-right ml-1"></i>
                        </button>
                    </div>
                    <span class="text-sm text-gray-600">
                        <?php esc_html_e('Page', 'productsync-merchant-for-importify'); ?> <span id="ref-current-page" class="font-medium">1</span> 
                        <?php esc_html_e('of', 'productsync-merchant-for-importify'); ?> <span id="ref-total-pages" class="font-medium">1</span>
                    </span>
                </div>
            </div>
        </div>

        <!-- Discontinued Products Tab -->
        <div id="tab-discontinued" class="tab-content hidden">
            <div class="bg-yellow-50 border-l-4 border-yellow-400 rounded-md p-4 mb-6">
                <div class="flex">
                    <i class="fas fa-exclamation-triangle text-yellow-500 mr-3"></i>
                    <div>
                        <strong class="text-yellow-800"><?php esc_html_e('Note:', 'productsync-merchant-for-importify'); ?></strong>
                        <p class="text-yellow-700"><?php esc_html_e('These products have been discontinued by the supplier. They cannot be imported until the supplier reactivates them.', 'productsync-merchant-for-importify'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Accordion List -->
            <?php
            $accordion_items = [
                [
                    'title' => 'Discontinued Products',
                    'content' => 'Please check with your supplier for the most accurate information. We also encourage suppliers to notify you about any product changes.',
                    'icon' => 'fa-box-open'
                ],
                [
                    'title' => 'How can I find a discontinued product?',
                    'content' => 'Search for the product by its SKU in the <strong>Active Products</strong> tab under the Supplier Catalog Reference section. If the product does not appear, it has likely been discontinued by the supplier.',
                    'icon' => 'fa-search'
                ],
                [
                    'title' => 'How to use the Supplier Catalog Reference',
                    'content' => '
                        <p>You can use this as a reference when updating the stock or price of imported products.</p>
                        <ul class="list-disc list-inside mt-2 space-y-1">
                            <li><strong>Running out of stock?</strong> Search for a specific product using its SKU and available filters to retrieve the latest stock and price from the supplier.</li>
                            <li><strong>Note:</strong> You can also use our Bulk Editing to easily update the stock and price of multiple products at once. It allows you to seamlessly update the stock and price of your variable products more easily.</li>
                            <li>You can easily update the stock and price of imported products — all in one place.</li>
                        </ul>
                    ',
                    'icon' => 'fa-book-open'
                ],
            ];
            ?>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 divide-y divide-gray-200">
                <?php foreach ($accordion_items as $index => $item): ?>
                    <div class="accordion-item">
                        <button 
                            class="accordion-header w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50 transition-colors duration-200"
                            aria-expanded="false"
                            aria-controls="panel-<?php echo esc_attr($index); ?>"
                        >
                            <div class="flex items-center gap-3">
                                <i class="fas <?php echo esc_attr($item['icon']); ?> text-indigo-500 w-5"></i>
                                <span class="font-medium text-gray-900"><?php echo esc_html($item['title']); ?></span>
                            </div>
                            <i class="fas fa-chevron-down text-gray-400 transition-transform duration-200"></i>
                        </button>

                        <div 
                            id="panel-<?php echo esc_attr($index); ?>" 
                            class="accordion-content hidden px-6 pb-4 text-gray-600"
                            hidden
                        >
                            <?php echo wp_kses_post($item['content']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
    </div>
</div>
