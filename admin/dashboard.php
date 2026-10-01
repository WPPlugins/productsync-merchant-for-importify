<?php
/**
 * Dashboard Page - Overview of Importify Merchant
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get settings
$account_api_token = Importify_Merchant_Settings::get('account_api_token');

// Check for suppliers in the database table (new system)
$suppliers = Importify_Merchant_Settings::get_all_suppliers();
$has_suppliers = !empty($suppliers);
$first_supplier = $has_suppliers ? $suppliers[0] : null;

// Fallback to old option-based system for backward compatibility
if (!$has_suppliers) {
    $supplier_id = Importify_Merchant_Settings::get_supplier('supplier_id');
    $merchant_api_token = Importify_Merchant_Settings::get_supplier('merchant_api_token');
    $has_suppliers = !empty($supplier_id) && !empty($merchant_api_token);
}

// Fetch account info from API if token is configured
$account_info = null;
$account_error = null;
if (!empty($account_api_token)) {
    $validation_result = Importify_Merchant_API_Client::validate_account_token($account_api_token);
    if ($validation_result['success']) {
        $account_info = $validation_result['data'];
        // Cache premium status for menu visibility
        Importify_Merchant_Settings::set_premium_status($account_info['is_premium'] ?? false);
    } else {
        $account_error = $validation_result['error'];
    }
}
?>


<div class="productsync-merchant-for-importify-dashboard">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 flex items-center gap-3">
            <!--
            <i class="fas fa-charging-station text-indigo-600"></i>
            -->
            <?php esc_html_e('Merchant Dashboard', 'productsync-merchant-for-importify'); ?>
        </h1>
        <p class="text-gray-600 mt-2"><?php esc_html_e('Manage your dropshipping operations, products, and supplier connections from one central hub.', 'productsync-merchant-for-importify'); ?></p>
    </div>

    <!-- Stats Grid - Key Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 font-medium"><?php esc_html_e('Connected Suppliers', 'productsync-merchant-for-importify'); ?></p>
                    <p class="text-2xl font-bold text-gray-900 mt-1"><?php echo $has_suppliers ? count($suppliers) : '0'; ?></p>
                </div>
                <div class="w-10 h-10 bg-indigo-50 rounded-lg flex items-center justify-center">
                    <i class="fas fa-industry text-indigo-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 font-medium"><?php esc_html_e('Account Status', 'productsync-merchant-for-importify'); ?></p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">
                        <?php if (!empty($account_api_token)) : ?>
                            <?php if ($account_info && ($account_info['is_premium'] ?? false)) : ?>
                                <span class="text-amber-500">★</span> <?php esc_html_e('Premium', 'productsync-merchant-for-importify'); ?>
                            <?php else : ?>
                                <?php esc_html_e('Active', 'productsync-merchant-for-importify'); ?>
                            <?php endif; ?>
                        <?php else : ?>
                            <?php esc_html_e('Pending', 'productsync-merchant-for-importify'); ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="w-10 h-10 bg-emerald-50 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user-shield text-emerald-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 font-medium"><?php esc_html_e('Quick Actions', 'productsync-merchant-for-importify'); ?></p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">5</p>
                </div>
                <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center">
                    <i class="fas fa-bolt text-blue-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 font-medium"><?php esc_html_e('Support', 'productsync-merchant-for-importify'); ?></p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">24/7</p>
                </div>
                <div class="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center">
                    <i class="fas fa-headset text-purple-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Dashboard Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6 mb-8">
        
        <!-- Account Status Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-all">
            <div class="p-5 border-b border-gray-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user-shield text-indigo-600 text-lg"></i>
                </div>
                <h2 class="text-lg font-semibold text-gray-900"><?php esc_html_e('Account Status', 'productsync-merchant-for-importify'); ?></h2>
            </div>
            <div class="p-5">
                <?php if (!empty($account_api_token)) : ?>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <i class="fas fa-check-circle text-xs"></i> <?php esc_html_e('Connected', 'productsync-merchant-for-importify'); ?>
                        </span>
                    </div>
                    <p class="text-gray-600 text-sm"><?php esc_html_e('Your Importify account is configured and ready to use.', 'productsync-merchant-for-importify'); ?></p>
                <?php else : ?>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                            <i class="fas fa-exclamation-circle text-xs"></i> <?php esc_html_e('Not Configured', 'productsync-merchant-for-importify'); ?>
                        </span>
                    </div>
                    <p class="text-gray-600 text-sm mb-4"><?php esc_html_e('Please add your Account API Token to get started.', 'productsync-merchant-for-importify'); ?></p>
                <?php endif; ?>
            </div>
            <div class="bg-gray-50 px-5 py-3 border-t border-gray-100">
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')); ?>" class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    <?php esc_html_e('Configure Account', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>

        <!-- Account Plan Card (Non-Premium) -->
        <?php if ($account_info && !($account_info['is_premium'] ?? false)) : ?>
        <div class="bg-gradient-to-br from-amber-50 to-orange-50 rounded-xl shadow-sm border border-amber-200 overflow-hidden hover:shadow-md transition-all <?php echo ($account_info['trial_days_remaining'] ?? 99) <= 3 ? 'ring-2 ring-red-300' : ''; ?>">
            <div class="p-5 border-b border-amber-200 flex items-center gap-3">
                <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clipboard-list text-amber-600 text-lg"></i>
                </div>
                <h2 class="text-lg font-semibold text-gray-900"><?php esc_html_e('Account Plan', 'productsync-merchant-for-importify'); ?></h2>
            </div>
            <div class="p-5">
                <?php if ($account_info['is_free_plan'] ?? false) : ?>
                    <div class="mb-4">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-sm text-gray-600"><?php esc_html_e('Plan:', 'productsync-merchant-for-importify'); ?></span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                <i class="fas fa-gem text-xs"></i> <?php esc_html_e('Free Trial', 'productsync-merchant-for-importify'); ?>
                            </span>
                        </div>
                        <?php if (isset($account_info['trial_days_remaining'])) : ?>
                        <div class="flex justify-between items-center mb-3">
                            <span class="text-sm text-gray-600"><?php esc_html_e('Days Remaining:', 'productsync-merchant-for-importify'); ?></span>
                            <span class="text-sm font-semibold <?php echo $account_info['trial_days_remaining'] <= 3 ? 'text-red-600' : 'text-gray-900'; ?>">
                                <?php echo esc_html($account_info['trial_days_remaining']); ?> <?php esc_html_e('days', 'productsync-merchant-for-importify'); ?>
                            </span>
                        </div>
                        <?php endif; ?>
                        <?php if (($account_info['trial_days_remaining'] ?? 99) <= 3) : ?>
                        <div class="mt-3 p-3 bg-red-50 rounded-lg flex items-start gap-2 border border-red-200">
                            <i class="fas fa-exclamation-triangle text-red-500 mt-0.5"></i>
                            <p class="text-sm text-red-700"><?php esc_html_e('Your free trial is ending soon! Upgrade to Premium to continue using all features.', 'productsync-merchant-for-importify'); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <div class="mb-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600"><?php esc_html_e('Plan:', 'productsync-merchant-for-importify'); ?></span>
                            <span class="text-sm font-semibold text-gray-900"><?php echo esc_html(implode(', ', $account_info['user_groups'] ?? array())); ?></span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($account_info['business_name'])) : ?>
                <div class="flex justify-between items-center mb-2 text-sm">
                    <span class="text-gray-600"><?php esc_html_e('Business:', 'productsync-merchant-for-importify'); ?></span>
                    <span class="font-medium text-gray-900"><?php echo esc_html($account_info['business_name']); ?></span>
                </div>
                <?php endif; ?>
                
                <div class="flex justify-between items-center text-sm">
                    <span class="text-gray-600"><?php esc_html_e('Account:', 'productsync-merchant-for-importify'); ?></span>
                    <span class="font-medium text-gray-900"><?php echo esc_html($account_info['email'] ?? ''); ?></span>
                </div>
            </div>
            <div class="bg-amber-100/50 px-5 py-3 border-t border-amber-200">
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-upgrade')); ?>" class="inline-flex items-center gap-2 text-sm font-medium text-amber-700 hover:text-amber-800">
                    <i class="fas fa-crown"></i> <?php esc_html_e('Upgrade to Premium', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>
        
        <!-- Account Plan Card (Premium) -->
        <?php elseif ($account_info && ($account_info['is_premium'] ?? false)) : ?>
        <div class="bg-gradient-to-br from-indigo-50 to-purple-50 rounded-xl shadow-sm border border-indigo-200 overflow-hidden hover:shadow-md transition-all">
            <div class="p-5 border-b border-indigo-200 flex items-center gap-3">
                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-crown text-indigo-600 text-lg"></i>
                </div>
                <h2 class="text-lg font-semibold text-gray-900"><?php esc_html_e('Account Plan', 'productsync-merchant-for-importify'); ?></h2>
            </div>
            <div class="p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                        <i class="fas fa-star text-xs"></i> <?php esc_html_e('Premium', 'productsync-merchant-for-importify'); ?>
                    </span>
                </div>
                <p class="text-gray-600 text-sm mb-3"><?php esc_html_e('You have full access to all Importify features.', 'productsync-merchant-for-importify'); ?></p>
                <?php if (!empty($account_info['business_name'])) : ?>
                <div class="flex justify-between items-center text-sm">
                    <span class="text-gray-600"><?php esc_html_e('Business:', 'productsync-merchant-for-importify'); ?></span>
                    <span class="font-medium text-gray-900"><?php echo esc_html($account_info['business_name']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Account Error Card -->
        <?php elseif ($account_error) : ?>
        <div class="bg-white rounded-xl shadow-sm border border-red-200 overflow-hidden hover:shadow-md transition-all">
            <div class="p-5 border-b border-red-100 flex items-center gap-3 bg-red-50">
                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-lg"></i>
                </div>
                <h2 class="text-lg font-semibold text-gray-900"><?php esc_html_e('Account Status', 'productsync-merchant-for-importify'); ?></h2>
            </div>
            <div class="p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                        <i class="fas fa-times-circle text-xs"></i> <?php esc_html_e('Error', 'productsync-merchant-for-importify'); ?>
                    </span>
                </div>
                <p class="text-red-600 text-sm"><?php echo esc_html($account_error); ?></p>
            </div>
            <div class="bg-gray-50 px-5 py-3 border-t border-gray-100">
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')); ?>" class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    <?php esc_html_e('Check Settings', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Supplier Connection Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-all">
            <div class="p-5 border-b border-gray-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-teal-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-industry text-teal-600 text-lg"></i>
                </div>
                <h2 class="text-lg font-semibold text-gray-900"><?php esc_html_e('Supplier Connection', 'productsync-merchant-for-importify'); ?></h2>
            </div>
            <div class="p-5">
                <?php if ($has_suppliers) : ?>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <i class="fas fa-plug text-xs"></i> <?php esc_html_e('Connected', 'productsync-merchant-for-importify'); ?>
                        </span>
                    </div>
                    <p class="text-gray-600 text-sm mb-3"><?php esc_html_e('Your Online Store is now connected with your supplier. You can add more suppliers below.', 'productsync-merchant-for-importify'); ?></p>
                    <div class="bg-gray-50 rounded-lg p-3 text-sm">
                        <?php if ($first_supplier) : ?>
                            <div class="flex items-center gap-2">
                                <i class="fas fa-building text-gray-400"></i>
                                <code class="text-xs bg-transparent"><?php echo esc_html($first_supplier->supplier_name); ?></code>
                            </div>
                            <?php if (count($suppliers) > 1) : ?>
                                <div class="flex items-center gap-2 mt-1 text-gray-500">
                                    <i class="fas fa-plus-circle text-xs"></i>
                                    <span><?php printf(esc_html__('%d more supplier(s)', 'productsync-merchant-for-importify'), count($suppliers) - 1); ?></span>
                                </div>
                            <?php endif; ?>
                        <?php else : ?>
                            <code class="text-xs"><?php printf(esc_html__('ID: %s...', 'productsync-merchant-for-importify'), esc_html(substr((string) Importify_Merchant_Settings::get_supplier('supplier_id'), 0, 12))); ?></code>
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                            <i class="fas fa-unlink text-xs"></i> <?php esc_html_e('Not Connected', 'productsync-merchant-for-importify'); ?>
                        </span>
                    </div>
                    <p class="text-gray-600 text-sm"><?php esc_html_e('Connect to a supplier to browse and import products.', 'productsync-merchant-for-importify'); ?></p>
                <?php endif; ?>
            </div>
            <div class="bg-gray-50 px-5 py-3 border-t border-gray-100">
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')); ?>" class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    <?php esc_html_e('Connect Supplier', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>

        <!-- Quick Actions Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-all">
            <div class="p-5 border-b border-gray-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-bolt text-blue-600 text-lg"></i>
                </div>
                <h2 class="text-lg font-semibold text-gray-900"><?php esc_html_e('Quick Actions', 'productsync-merchant-for-importify'); ?></h2>
            </div>
            <div class="divide-y divide-gray-100">
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-products')); ?>" class="flex items-center justify-between p-4 hover:bg-gray-50 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-indigo-50 rounded-lg flex items-center justify-center group-hover:bg-indigo-100 transition-colors">
                            <i class="fas fa-box-open text-indigo-500 text-sm"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700"><?php esc_html_e('Browse Products', 'productsync-merchant-for-importify'); ?></span>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 text-xs group-hover:text-indigo-500 transition-colors"></i>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-imported')); ?>" class="flex items-center justify-between p-4 hover:bg-gray-50 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-green-50 rounded-lg flex items-center justify-center group-hover:bg-green-100 transition-colors">
                            <i class="fas fa-check-circle text-green-500 text-sm"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700"><?php esc_html_e('Imported Products', 'productsync-merchant-for-importify'); ?></span>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 text-xs group-hover:text-indigo-500 transition-colors"></i>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')); ?>" class="flex items-center justify-between p-4 hover:bg-gray-50 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center group-hover:bg-gray-200 transition-colors">
                            <i class="fas fa-cog text-gray-500 text-sm"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700"><?php esc_html_e('Settings', 'productsync-merchant-for-importify'); ?></span>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 text-xs group-hover:text-indigo-500 transition-colors"></i>
                </a>
            </div>
        </div>

        <!-- Product SEO Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-all">
            <div class="p-5 border-b border-gray-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-search-dollar text-emerald-600 text-lg"></i>
                </div>
                <h2 class="text-lg font-semibold text-gray-900"><?php esc_html_e('Product SEO', 'productsync-merchant-for-importify'); ?></h2>
            </div>
            <div class="p-5">
                <p class="text-gray-600 text-sm"><?php esc_html_e('Optimize the SEO for imported products to improve their search engine visibility.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            <div class="bg-gray-50 px-5 py-3 border-t border-gray-100">
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-seo')); ?>" class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    <?php esc_html_e('Manage SEO', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>

        <!-- Sales & Stock Insights Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-all">
            <div class="p-5 border-b border-gray-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-chart-line text-purple-600 text-lg"></i>
                </div>
                <h2 class="text-lg font-semibold text-gray-900"><?php esc_html_e('Sales & Stock Insights', 'productsync-merchant-for-importify'); ?></h2>
            </div>
            <div class="p-5">
                <p class="text-gray-600 text-sm"><?php esc_html_e('View detailed insights into the sales performance and inventory levels of your imported products.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            <div class="bg-gray-50 px-5 py-3 border-t border-gray-100">
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-insights')); ?>" class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    <?php esc_html_e('View Insights', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>

        <!-- Duplicate Product Finder Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-all">
            <div class="p-5 border-b border-gray-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-rose-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clone text-rose-600 text-lg"></i>
                </div>
                <h2 class="text-lg font-semibold text-gray-900"><?php esc_html_e('Duplicate Product Finder', 'productsync-merchant-for-importify'); ?></h2>
            </div>
            <div class="p-5">
                <p class="text-gray-600 text-sm"><?php esc_html_e('Identify and manage duplicate products in your store to maintain a clean and efficient inventory.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            <div class="bg-gray-50 px-5 py-3 border-t border-gray-100">
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-duplicate-finder')); ?>" class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    <?php esc_html_e('Find Duplicates', 'productsync-merchant-for-importify'); ?> <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Getting Started Guide -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
        <div class="px-6 py-5 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-rocket text-indigo-600 text-lg"></i>
                </div>
                <h2 class="text-xl font-semibold text-gray-900"><?php esc_html_e('Getting Started', 'productsync-merchant-for-importify'); ?></h2>
            </div>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
                <div class="text-center">
                    <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <span class="text-indigo-700 font-bold text-lg">1</span>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-1"><?php esc_html_e('Configure Account', 'productsync-merchant-for-importify'); ?></h3>
                    <p class="text-sm text-gray-500"><?php esc_html_e('Add your Importify Account API Token in Settings.', 'productsync-merchant-for-importify'); ?></p>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <span class="text-indigo-700 font-bold text-lg">2</span>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-1"><?php esc_html_e('Connect Supplier', 'productsync-merchant-for-importify'); ?></h3>
                    <p class="text-sm text-gray-500"><?php esc_html_e('Enter your supplier credentials (ID, token, and endpoint).', 'productsync-merchant-for-importify'); ?></p>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <span class="text-indigo-700 font-bold text-lg">3</span>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-1"><?php esc_html_e('Browse Products', 'productsync-merchant-for-importify'); ?></h3>
                    <p class="text-sm text-gray-500"><?php esc_html_e('Search and filter products from your supplier.', 'productsync-merchant-for-importify'); ?></p>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <span class="text-indigo-700 font-bold text-lg">4</span>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-1"><?php esc_html_e('Customize Products', 'productsync-merchant-for-importify'); ?></h3>
                    <p class="text-sm text-gray-500"><?php esc_html_e('Apply markup, edit stock, enable SEO.', 'productsync-merchant-for-importify'); ?></p>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <span class="text-indigo-700 font-bold text-lg">5</span>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-1"><?php esc_html_e('Import Products', 'productsync-merchant-for-importify'); ?></h3>
                    <p class="text-sm text-gray-500"><?php esc_html_e('Import as draft or publish directly.', 'productsync-merchant-for-importify'); ?></p>
                </div>
            </div>
        </div>
    </div>




<!-- CTA: Upgrade to Premium (Non-Premium Users) -->
<?php if ($account_info && !($account_info['is_premium'] ?? false)) : ?>
        <div class="bg-gradient-to-br from-indigo-600 via-indigo-700 to-purple-700 rounded-2xl shadow-xl overflow-hidden mb-8">
            <div class="flex flex-col lg:flex-row items-stretch">
                <!-- Left side: Premium features -->
                <div class="flex-1 p-8 lg:p-10 text-white flex flex-col justify-center">
                    <h2 class="text-3xl lg:text-4xl font-bold mb-3 tracking-tight text-white">
                        <?php esc_html_e('Unlock', 'importify-b2b-supplier-sync'); ?>
                        <span class="inline-block bg-gradient-to-r from-amber-200 via-yellow-300 to-amber-400 bg-clip-text text-transparent drop-shadow-sm">
                            <?php esc_html_e('Premium Features', 'importify-b2b-supplier-sync'); ?>
                        </span>
                    </h2>
                    <p class="text-indigo-100 text-lg mb-6 max-w-lg">
                        <?php esc_html_e('Upgrade to Importify Premium today and scale beyond limits.', 'importify-b2b-supplier-sync'); ?>
                    </p>
                    <!-- Feature bullet points -->
                    <ul class="space-y-3 mb-8">
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Unlimited product imports & syncing', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Bulk Editing & smart price markup rules', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Advanced SEO & automated descriptions', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Automated stock inventory & price synchronization', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Free Image CDN Hosting for your Product Images', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Flat-Rate Pricing — Scale from 100 to 1,000+ imports with zero extra fees.', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                    </ul>
                    <!-- Premium Feature List ends above -->
                    <!-- Left side bottom button -->
                    <div>
                        <a href="https://importify.co.za/pricing/?utm_source=wordpress_plugin_for_merchants&utm_medium=dashboard&utm_campaign=upgrade" 
                        target="_blank" 
                        class="inline-flex items-center gap-2 bg-white text-indigo-700 hover:bg-gray-100 font-semibold px-6 py-3 rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 transform hover:-translate-y-0.5">
                        <i class="fas fa-gem"></i> 
                        <?php esc_html_e('Upgrade to Premium', 'importify-b2b-supplier-sync'); ?>
                        </a>
                        <p class="text-xs text-indigo-200 mt-3"><?php esc_html_e('No hidden fees. Cancel anytime.', 'importify-b2b-supplier-sync'); ?></p>
                    </div>
                    <!-- Left side bottom button ends above -->
                </div>
                <!-- Premium Features Left Side ends above -->

                <!-- Right side: Full-width image -->
                <div class="w-full lg:w-1/2 relative min-h-[300px]">
                    <img src="https://content.importify.co.za/importifycustomfiles/images/1c3a3946a8554ba58418b3afb3/20260523_075025_premium-cta-workplace.jpg"
                    alt="<?php esc_attr_e('Upgrade to Premium', 'importify-b2b-supplier-sync'); ?>" 
                    class="w-full h-full object-cover rounded-b-2xl lg:rounded-b-none lg:rounded-r-2xl"
                    >
                    <!-- Subtle overlay for better text readability if image has light areas -->
                    <div class="absolute inset-0 bg-gradient-to-r from-indigo-950/40 via-transparent to-transparent pointer-events-none"></div>
                </div>
                <!-- Right side: Full-width image ends above -->
            </div>
        </div>
<?php endif; ?>
<!-- Premium CTA ends above -->

    <!-- Important Notice: WooCommerce Legacy REST API -->
    <?php if (!is_plugin_active('woocommerce-legacy-rest-api/woocommerce-legacy-rest-api.php')) : ?>
    <div class="bg-yellow-50 border-l-4 border-yellow-400 rounded-r-xl p-5">
        <div class="flex items-start gap-3">
            <i class="fas fa-exclamation-triangle text-yellow-600 text-xl"></i>
            <div class="flex-1">
                <h3 class="font-semibold text-yellow-800 mb-1"><?php esc_html_e('Important Notice', 'productsync-merchant-for-importify'); ?></h3>
                <p class="text-yellow-700 text-sm"><?php esc_html_e('Importify requires the WooCommerce Legacy REST API plugin to be installed and activated for product import. Please ensure you have it set up to use all features of Importify.', 'productsync-merchant-for-importify'); ?></p>
                <div class="flex gap-3 mt-4">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')); ?>" class="inline-flex items-center gap-2 text-sm font-medium text-yellow-800 bg-yellow-100 px-3 py-1.5 rounded-lg hover:bg-yellow-200 transition-colors">
                        <i class="fas fa-cog"></i> <?php esc_html_e('Check Settings', 'productsync-merchant-for-importify'); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('plugin-install.php?s=woocommerce+legacy+rest+api&tab=search&type=term')); ?>" class="inline-flex items-center gap-2 text-sm font-medium text-yellow-800 bg-yellow-100 px-3 py-1.5 rounded-lg hover:bg-yellow-200 transition-colors" target="_blank">
                        <i class="fas fa-download"></i> <?php esc_html_e('Install WooCommerce Legacy REST API', 'productsync-merchant-for-importify'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Full Width Image -->
    <div class="mt-8">
        <a href="https://importify.co.za/helpcenter" target="_blank" rel="noopener noreferrer" class="block">
        <img src="https://content.importify.co.za/importifycustomfiles/images/227e54cb0134c6ead70a0997fd/20261001_152323_Contact_Importify-100kb.jpeg" 
        alt="<?php esc_attr_e('Importify Help Center', 'importify-b2b-supplier-sync'); ?>" 
        class="w-full h-auto rounded-xl shadow-md hover:opacity-95 transition-opacity"
        >
        </a>
    </div>
    <!-- Full Width Image -->
</div>
