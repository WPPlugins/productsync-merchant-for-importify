<?php
/**
 * Importify Merchant - Products SEO Management Page
 * Manage SEO for products imported via Importify
 * Redesigned with Tailwind CSS and Font Awesome
 */

if (!defined('ABSPATH')) {
    exit;
}



// Get site info for preview
$site_name = get_bloginfo('name');
$site_url = get_site_url();
$site_icon_url = get_site_icon_url(32);
if (!$site_icon_url) {
    $site_icon_url = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"%3E%3Ccircle cx="12" cy="12" r="10" fill="%234285f4"/%3E%3C/svg%3E';
}
?>


<div class="wrap productsync-merchant-for-importify-seo bg-gray-50 min-h-screen" style="margin: 0; padding: 20px;">
    <!-- Header Section -->
    <div class="max-w-7xl mx-auto">
        <div class="mb-8">
            <div class="flex items-center gap-3 mb-2">
                <div class="w-10 h-10 bg-gradient-to-br from-blue-600 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-chart-line text-white text-xl"></i>
                </div>
                <h1 class="text-3xl font-bold bg-gradient-to-r from-gray-800 to-gray-600 bg-clip-text text-transparent">
                    <?php esc_html_e('Products SEO', 'productsync-merchant-for-importify'); ?>
                </h1>
            </div>
            <p class="text-gray-600 ml-14">
                <i class="fas fa-magic text-indigo-400 mr-2"></i>
                <?php esc_html_e('Optimize your imported products for search engines. Manage meta titles, descriptions, and social sharing settings.', 'productsync-merchant-for-importify'); ?>
            </p>
        </div>

        <!-- Main Grid Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left Panel: Products List -->
            <div class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-boxes text-indigo-500"></i>
                            <?php esc_html_e('Imported Products', 'productsync-merchant-for-importify'); ?>
                            <span id="product-count-badge" class="bg-gray-100 text-gray-600 text-xs px-2 py-0.5 rounded-full">0</span>
                        </h2>
                        <!-- 
                        <button type="button" id="bulk-seo-toggle" class="text-xs text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
                            <i class="fas fa-layer-group"></i> <?php esc_html_e('Bulk Edit with AI', 'productsync-merchant-for-importify'); ?>
                        </button>
                        -->
                    </div>
                    
                    <!-- Search and Filter -->
                    <div class="flex flex-col sm:flex-row gap-3">
                        <div class="relative flex-1">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-sm"></i>
                            <input type="text" id="seo-search" placeholder="<?php esc_attr_e('Search products by name or SKU...', 'productsync-merchant-for-importify'); ?>" 
                                   class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:border-indigo-300 focus:ring-2 focus:ring-indigo-200 transition-all" />
                        </div>
                        <div class="relative w-full sm:w-48">
                            <i class="fas fa-filter absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-sm"></i>
                            <select id="seo-filter-status" class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:border-indigo-300 focus:ring-2 focus:ring-indigo-200 appearance-none cursor-pointer">
                                <option value=""><?php esc_html_e('All Statuses', 'productsync-merchant-for-importify'); ?></option>
                                <option value="seo-enabled"><?php esc_html_e('SEO Enabled', 'productsync-merchant-for-importify'); ?></option>
                                <option value="seo-disabled"><?php esc_html_e('SEO Disabled', 'productsync-merchant-for-importify'); ?></option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Products List Container -->
                <div id="seo-products-list" class="divide-y divide-gray-100 max-h-[600px] overflow-y-auto">
                    <div class="p-12 text-center">
                        <i class="fas fa-spinner fa-pulse text-3xl text-indigo-400 mb-3"></i>
                        <p class="text-gray-500"><?php esc_html_e('Loading products...', 'productsync-merchant-for-importify'); ?></p>
                    </div>
                </div>
                
                <!-- Pagination -->
                <div id="seo-pagination" class="p-4 border-t border-gray-100 bg-gray-50 flex items-center justify-between" style="display: none;">
                    <button type="button" id="seo-prev-page" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center gap-2">
                        <i class="fas fa-arrow-left text-xs"></i> <?php esc_html_e('Previous', 'productsync-merchant-for-importify'); ?>
                    </button>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-gray-600">
                            <?php esc_html_e('Page', 'productsync-merchant-for-importify'); ?> <span id="seo-current-page" class="font-semibold">1</span>
                            <?php esc_html_e('of', 'productsync-merchant-for-importify'); ?> <span id="seo-total-pages" class="font-semibold">1</span>
                        </span>
                    </div>
                    <button type="button" id="seo-next-page" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center gap-2">
                        <?php esc_html_e('Next', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right text-xs"></i>
                    </button>
                </div>
            </div>
            
            <!-- Right Panel: SEO Preview & Editor -->
            <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <!-- No Product Selected State -->
                <div id="seo-preview-empty" class="p-12 text-center">
                    <div class="w-24 h-24 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-magnifying-glass-chart text-4xl text-gray-400"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-700 mb-2"><?php esc_html_e('No Product Selected', 'productsync-merchant-for-importify'); ?></h3>
                    <p class="text-gray-500 max-w-md mx-auto">
                        <?php esc_html_e('Select a product from the list to view and edit its SEO settings. Optimize your product for better search visibility.', 'productsync-merchant-for-importify'); ?>
                    </p>
                </div>
                
                <!-- SEO Preview & Editor Content -->
                <div id="seo-preview-content" class="divide-y divide-gray-100" style="display: none;">
                    <!-- Header with product info -->
                    <div class="p-5 bg-gradient-to-r from-indigo-50 to-white">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-edit text-indigo-600 text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-800" id="preview-product-name"><?php esc_html_e('Editing SEO for', 'productsync-merchant-for-importify'); ?> <span id="selected-product-name" class="text-indigo-600"></span></h3>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    <i class="fas fa-link mr-1"></i>
                                    <span id="preview-url"><?php echo esc_url($site_url); ?>/product/...</span>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Google Search Preview -->
                    <div class="p-5">
                        <div class="flex items-center gap-2 mb-4">
                            <i class="fab fa-google text-blue-500"></i>
                            <h4 class="font-semibold text-gray-800"><?php esc_html_e('Google Search Preview', 'productsync-merchant-for-importify'); ?></h4>
                            <span class="text-xs text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full"><?php esc_html_e('Live Preview', 'productsync-merchant-for-importify'); ?></span>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                            <div class="flex items-center gap-2 mb-2">
                                <img src="<?php echo esc_url($site_icon_url); ?>" alt="" class="w-5 h-5 rounded-full" id="preview-favicon" />
                                <div class="text-xs text-gray-600">
                                    <span class="font-medium" id="preview-site-name"><?php echo esc_html($site_name); ?></span>
                                    <span class="mx-1">›</span>
                                    <span class="text-gray-500" id="preview-breadcrumb"><?php esc_html_e('Products', 'productsync-merchant-for-importify'); ?></span>
                                </div>
                            </div>
                            <h3 class="text-xl text-blue-800 hover:underline cursor-pointer font-normal mb-1" id="preview-title">
                                <?php esc_html_e('Product Title | Site Name', 'productsync-merchant-for-importify'); ?>
                            </h3>
                            <p class="text-sm text-gray-600 line-clamp-2" id="preview-description">
                                <?php esc_html_e('Product description will appear here. It should be compelling and under 160 characters for best results in search engines.', 'productsync-merchant-for-importify'); ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Social Media Preview -->
                    <div class="p-5">
                        <div class="flex items-center gap-2 mb-4">
                            <i class="fas fa-share-alt text-green-500"></i>
                            <h4 class="font-semibold text-gray-800"><?php esc_html_e('Social Media Preview', 'productsync-merchant-for-importify'); ?></h4>
                            <span class="text-xs text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full"><?php esc_html_e('Facebook | Twitter | LinkedIn', 'productsync-merchant-for-importify'); ?></span>
                        </div>
                        <div class="bg-gray-50 rounded-xl overflow-hidden border border-gray-100 max-w-md">
                            <div id="preview-image-container" class="w-full h-48 bg-gray-200 relative overflow-hidden">
                                <img src="" alt="" id="preview-image" class="w-full h-full object-cover" style="display: none;" />
                                <div id="preview-image-placeholder" class="absolute inset-0 flex flex-col items-center justify-center">
                                    <i class="fas fa-image text-5xl text-gray-300"></i>
                                    <span class="text-sm text-gray-400 mt-2"><?php esc_html_e('No image selected', 'productsync-merchant-for-importify'); ?></span>
                                </div>
                            </div>
                            <div class="p-3 bg-white">
                                <div class="text-xs text-gray-500 uppercase tracking-wide mb-1" id="preview-social-site"><?php echo esc_html($site_name); ?></div>
                                <h5 class="font-semibold text-gray-800 text-base mb-1 line-clamp-2" id="preview-social-title"><?php esc_html_e('Product Title', 'productsync-merchant-for-importify'); ?></h5>
                                <p class="text-sm text-gray-600 line-clamp-2" id="preview-social-description"><?php esc_html_e('Product description...', 'productsync-merchant-for-importify'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- SEO Editor Form -->
                    <div class="p-5">
                        <div class="flex items-center gap-2 mb-4">
                            <i class="fas fa-sliders-h text-purple-500"></i>
                            <h4 class="font-semibold text-gray-800"><?php esc_html_e('SEO Settings', 'productsync-merchant-for-importify'); ?></h4>
                        </div>
                        
                        <form id="seo-editor-form">
                            <input type="hidden" id="seo-product-id" value="" />
                            
                            <!-- SEO Enable Toggle -->
                            <div class="mb-5 flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-toggle-on text-indigo-600"></i>
                                    </div>
                                    <div>
                                        <label for="seo-enabled" class="font-medium text-gray-700 cursor-pointer">
                                            <?php esc_html_e('Enable SEO for this product', 'productsync-merchant-for-importify'); ?>
                                        </label>
                                        <p class="text-xs text-gray-500"><?php esc_html_e('Importify will manage meta tags when enabled', 'productsync-merchant-for-importify'); ?></p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" id="seo-enabled" name="seo_enabled" value="1" class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                </label>
                            </div>
                            
                            <!-- Page Title -->
                            <div class="mb-5">
                                <label for="seo-title" class="block text-sm font-medium text-gray-700 mb-1">
                                    <?php esc_html_e('Page Title', 'productsync-merchant-for-importify'); ?>
                                    <span class="text-gray-400 text-xs font-normal ml-1"><?php esc_html_e('(Recommended: 50-60 characters)', 'productsync-merchant-for-importify'); ?></span>
                                </label>
                                <div class="relative">
                                    <input type="text" id="seo-title" name="seo_title" class="w-full pl-10 pr-20 py-2.5 border border-gray-200 rounded-xl focus:border-indigo-300 focus:ring-2 focus:ring-indigo-200 transition" maxlength="70" />
                                    <div class="absolute right-3 top-1/2 transform -translate-y-1/2 text-xs font-mono">
                                        <span id="seo-title-count" class="text-gray-400">0</span><span class="text-gray-300">/70</span>
                                    </div>
                                </div>
                                <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                                    <i class="fas fa-info-circle text-gray-400"></i>
                                    <?php esc_html_e('Appears in search results and browser tabs.', 'productsync-merchant-for-importify'); ?>
                                </p>
                            </div>
                            
                            <!-- Meta Description -->
                            <div class="mb-5">
                                <label for="seo-description" class="block text-sm font-medium text-gray-700 mb-1">
                                    <?php esc_html_e('Meta Description', 'productsync-merchant-for-importify'); ?>
                                    <span class="text-gray-400 text-xs font-normal ml-1"><?php esc_html_e('(Recommended: 150-160 characters)', 'productsync-merchant-for-importify'); ?></span>
                                </label>
                                <div class="relative">
                                    <i class="fas fa-align-left absolute left-3 top-3 text-gray-400 text-sm"></i>
                                    <textarea id="seo-description" name="seo_description" class="w-full pl-10 pr-20 py-2.5 border border-gray-200 rounded-xl focus:border-indigo-300 focus:ring-2 focus:ring-indigo-200 transition" rows="3" maxlength="160"></textarea>
                                    <div class="absolute right-3 bottom-3 text-xs font-mono">
                                        <span id="seo-description-count" class="text-gray-400">0</span><span class="text-gray-300">/160</span>
                                    </div>
                                </div>
                                <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                                    <i class="fas fa-chart-line text-gray-400"></i>
                                    <?php esc_html_e('A compelling summary that appears below your title in search results.', 'productsync-merchant-for-importify'); ?>
                                </p>
                            </div>
                            
                            <!-- Social Share Image -->
                            <div class="mb-5">
                                <label for="seo-image" class="block text-sm font-medium text-gray-700 mb-1">
                                    <?php esc_html_e('Social Share Image URL', 'productsync-merchant-for-importify'); ?>
                                </label>
                                <div class="relative">
                                    <input type="url" id="seo-image" name="seo_image" class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl focus:border-indigo-300 focus:ring-2 focus:ring-indigo-200 transition" placeholder="https://example.com/image.jpg" />
                                </div>
                                <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                                    <i class="fab fa-facebook text-blue-500"></i>
                                    <i class="fab fa-twitter text-sky-500 mx-0.5"></i>
                                    <i class="fab fa-linkedin text-blue-700"></i>
                                    <?php esc_html_e('Recommended size: 1200x630 pixels for optimal social sharing.', 'productsync-merchant-for-importify'); ?>
                                </p>
                            </div>
                            
                            <!-- Focus Keywords -->
                            <div class="mb-6">
                                <label for="seo-keywords" class="block text-sm font-medium text-gray-700 mb-1">
                                    <?php esc_html_e('Focus Keywords', 'productsync-merchant-for-importify'); ?>
                                </label>
                                <div class="relative">
                                    <input type="text" id="seo-keywords" name="seo_keywords" class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl focus:border-indigo-300 focus:ring-2 focus:ring-indigo-200 transition" placeholder="<?php esc_attr_e('e.g., organic coffee, fair trade, arabica beans', 'productsync-merchant-for-importify'); ?>" />
                                </div>
                                <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                                    <i class="fas fa-key text-gray-400"></i>
                                    <?php esc_html_e('Comma-separated keywords that describe this product.', 'productsync-merchant-for-importify'); ?>
                                </p>
                            </div>
                            
                            <!-- Form Actions -->
                            <div class="flex items-center gap-3 pt-2">
                                <button type="submit" id="seo-save-btn" class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white font-medium rounded-xl shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2">
                                    <i class="fas fa-save"></i> <?php esc_html_e('Save SEO Settings', 'productsync-merchant-for-importify'); ?>
                                </button>
                                <span id="seo-save-status" class="text-sm"></span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>



