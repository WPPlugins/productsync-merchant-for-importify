<?php
/**
 * Settings Page Template for Importify Merchant Plugin
 * Modern UI with Tailwind CSS & Font Awesome
 */

if (!defined('ABSPATH')) {
    exit;
}

$merchant_settings = Importify_Merchant_Settings::get_all();
$all_suppliers = Importify_Merchant_Settings::get_all_suppliers();
$wc_api_settings = Importify_Merchant_Settings::get_all_wc_api();
?>

<div class="productsync-merchant-for-importify-settings">
    <div class="settings-container mx-auto">
        
        <!-- Header Section -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
                <i class="fas fa-store text-indigo-600"></i>
                <?php esc_html_e('Importify Merchant Settings', 'productsync-merchant-for-importify'); ?>
            </h1>
            <p class="text-gray-500 mt-2"><?php esc_html_e('Manage your account, suppliers, and WooCommerce integration', 'productsync-merchant-for-importify'); ?></p>
        </div>

        <!-- 1. Account Settings Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6 overflow-hidden">
            <div class="border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white px-6 py-4">
                <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-user-cog text-indigo-500"></i>
                    <?php esc_html_e('1. Account Settings', 'productsync-merchant-for-importify'); ?>
                </h2>
                <p class="text-sm text-gray-500 mt-1"><?php esc_html_e('Enter your Account API Token that you received when registering on Importify.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            <div class="p-6">
                <form id="merchant-settings-form" class="settings-form" method="post">
                    <?php wp_nonce_field('importify_merchant_nonce', 'nonce'); ?>
                    
                    <div class="space-y-5">
                        <div>
                            <label for="account_api_token" class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-key text-gray-400 mr-1"></i> <?php esc_html_e('Account API Token', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <input type="password" 
                                   id="account_api_token" 
                                   name="account_api_token" 
                                   class="w-full max-w-lg rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition duration-150"
                                   value="<?php echo esc_attr($merchant_settings['account_api_token'] ?? ''); ?>"
                                   placeholder="<?php esc_html_e('Enter your Account API Token', 'productsync-merchant-for-importify'); ?>">
                            <p class="text-xs text-gray-500 mt-1">
                                <i class="fas fa-shield-alt mr-1"></i>
                                <?php esc_html_e('This token authenticates your store with Importify. Keep it secret!', 'productsync-merchant-for-importify'); ?>
                            </p>
                        </div>
                        
                        <div>
                            <label for="api_url" class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-globe text-gray-400 mr-1"></i> <?php esc_html_e('API URL', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <input type="url" 
                                   id="api_url" 
                                   name="api_url" 
                                   class="w-full max-w-lg rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                value="<?php echo esc_attr(IMPORTIFY_MERCHANT_API_URL); ?>"
                                readonly
                                aria-readonly="true">
                            <p class="text-xs text-gray-500 mt-1"><?php esc_html_e('This endpoint is fixed to the official Importify API.', 'productsync-merchant-for-importify'); ?></p>
                        </div>
                    </div>
                    
                    <div class="mt-6">
                        <button type="submit" id="save-merchant-btn" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg shadow-sm transition duration-150">
                            <i class="fas fa-save mr-2"></i> <?php esc_html_e('Save Account Settings', 'productsync-merchant-for-importify'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- 2. Manage Suppliers Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6 overflow-hidden">
            <div class="border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white px-6 py-4">
                <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-truck text-indigo-500"></i>
                    <?php esc_html_e('2. Manage Suppliers', 'productsync-merchant-for-importify'); ?>
                </h2>
                <p class="text-sm text-gray-500 mt-1"><?php esc_html_e('Add and manage multiple suppliers. Products from all suppliers will be displayed in the Products page.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            <div class="p-6">
                <div id="suppliers-list" class="suppliers-list">
                    <?php if (empty($all_suppliers)): ?>
                        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-4 rounded-md">
                            <div class="flex items-center">
                                <i class="fas fa-info-circle text-yellow-400 mr-2"></i>
                                <p class="text-sm text-yellow-700"><?php esc_html_e('No suppliers added yet. Click "Add New Supplier" to get started.', 'productsync-merchant-for-importify'); ?></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('Supplier Name', 'productsync-merchant-for-importify'); ?></th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('Supplier ID', 'productsync-merchant-for-importify'); ?></th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('Status', 'productsync-merchant-for-importify'); ?></th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('Added', 'productsync-merchant-for-importify'); ?></th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php esc_html_e('Actions', 'productsync-merchant-for-importify'); ?></th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-100">
                                    <?php foreach ($all_suppliers as $supplier): ?>
                                        <tr class="supplier-row hover:bg-gray-50 transition duration-150" data-supplier-id="<?php echo esc_attr($supplier->supplier_id); ?>">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo esc_html($supplier->supplier_name); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><code class="bg-gray-100 px-2 py-1 rounded text-xs"><?php echo esc_html(substr($supplier->supplier_id, 0, 20) . '...'); ?></code></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if ($supplier->is_active): ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        <i class="fas fa-check-circle mr-1 text-green-500"></i> <?php esc_html_e('Active', 'productsync-merchant-for-importify'); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                        <i class="fas fa-times-circle mr-1 text-red-500"></i> <?php esc_html_e('Inactive', 'productsync-merchant-for-importify'); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo esc_html(date_i18n('Y-m-d H:i', strtotime($supplier->created_at))); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                                <button type="button" class="edit-supplier-btn inline-flex items-center px-2 py-1 border border-gray-300 rounded-md text-xs font-medium text-gray-700 bg-white hover:bg-gray-50 transition" data-supplier-id="<?php echo esc_attr($supplier->supplier_id); ?>">
                                                    <i class="fas fa-edit mr-1"></i> <?php esc_html_e('Edit', 'productsync-merchant-for-importify'); ?>
                                                </button>
                                                <button type="button" class="delete-supplier-btn inline-flex items-center px-2 py-1 border border-red-300 rounded-md text-xs font-medium text-red-700 bg-white hover:bg-red-50 transition" data-supplier-id="<?php echo esc_attr($supplier->supplier_id); ?>">
                                                    <i class="fas fa-trash-alt mr-1"></i> <?php esc_html_e('Delete', 'productsync-merchant-for-importify'); ?>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="mt-6">
                    <button type="button" id="add-supplier-btn" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 transition duration-150">
                        <i class="fas fa-plus mr-2"></i> <?php esc_html_e('Add New Supplier', 'productsync-merchant-for-importify'); ?>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- 3. WooCommerce REST API Settings Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6 overflow-hidden">
            <div class="border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white px-6 py-4">
                <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fab fa-woocommerce text-indigo-500"></i>
                    <?php esc_html_e('3. WooCommerce REST API Settings', 'productsync-merchant-for-importify'); ?>
                </h2>
                <p class="text-sm text-gray-500 mt-1"><?php esc_html_e('Now, let\'s Configure WooCommerce REST API. Generate API keys in WooCommerce → Settings → Advanced → REST API.', 'productsync-merchant-for-importify'); ?></p>
            </div>
            <div class="p-6">
                <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-md mb-6">
                    <div class="flex items-start">
                        <i class="fas fa-exclamation-triangle text-blue-400 mr-2 mt-0.5"></i>
                        <div>
                            <p class="text-sm font-medium text-blue-800"><?php esc_html_e('Important:', 'productsync-merchant-for-importify'); ?></p>
                            <p class="text-sm text-blue-700"><?php esc_html_e('Ensure you generate your WooCommerce REST API keys with the correct permissions to allow product creation and management. Set Read and Write Permission', 'productsync-merchant-for-importify'); ?></p>
                        </div>
                    </div>
                </div>
                
                <form id="wc-api-settings-form" class="settings-form">
                    <?php wp_nonce_field('importify_merchant_nonce', 'nonce'); ?>
                    
                    <div class="space-y-5">
                        <div>
                            <label for="wc_consumer_key" class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-key text-gray-400 mr-1"></i> <?php esc_html_e('Consumer Key', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <input type="text" 
                                   id="wc_consumer_key" 
                                   name="wc_consumer_key" 
                                   class="w-full max-w-lg rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
                                   value="<?php echo esc_attr($wc_api_settings['consumer_key'] ?? ''); ?>"
                                   placeholder="ck_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx">
                            <p class="text-xs text-gray-500 mt-1"><?php esc_html_e('Starts with "ck_". Find this in WooCommerce → Settings → Advanced → REST API', 'productsync-merchant-for-importify'); ?></p>
                        </div>
                        
                        <div>
                            <label for="wc_consumer_secret" class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-lock text-gray-400 mr-1"></i> <?php esc_html_e('Consumer Secret', 'productsync-merchant-for-importify'); ?>
                            </label>
                            <input type="password" 
                                   id="wc_consumer_secret" 
                                   name="wc_consumer_secret" 
                                   class="w-full max-w-lg rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
                                   value="<?php echo esc_attr($wc_api_settings['consumer_secret'] ?? ''); ?>"
                                   placeholder="cs_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx">
                            <p class="text-xs text-gray-500 mt-1"><?php esc_html_e('Starts with "cs_". Keep this secret!', 'productsync-merchant-for-importify'); ?></p>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200 my-6">
                        <div class="flex items-start">
                            <i class="fas fa-plug text-indigo-400 mr-2 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-800"><?php esc_html_e('REST API Required', 'productsync-merchant-for-importify'); ?></p>
                                <p class="text-sm text-gray-600"><?php esc_html_e('We need this to import your products and create them in your store, show you detailed sales performance and stock insights. Once connected, you can automate your product imports.', 'productsync-merchant-for-importify'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap gap-3 mt-4">
                        <button type="button" id="test-wc-api-btn" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition shadow-sm">
                            <i class="fas fa-vial mr-2"></i> <?php esc_html_e('Test Connection', 'productsync-merchant-for-importify'); ?>
                        </button>
                        <button type="submit" id="save-wc-api-btn" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg shadow-sm transition duration-150">
                            <i class="fas fa-save mr-2"></i> <?php esc_html_e('Save API Settings', 'productsync-merchant-for-importify'); ?>
                        </button>
                    </div>
                    
                    <div id="wc-api-test-result" class="test-result mt-4"></div>
                </form>
                
                <div class="mt-8 bg-gray-50 rounded-lg p-5 border border-gray-200">
                    <h4 class="text-sm font-semibold text-gray-800 flex items-center gap-2 mb-3">
                        <i class="fas fa-question-circle text-indigo-500"></i> 
                        <?php esc_html_e('How to generate WooCommerce REST API keys:', 'productsync-merchant-for-importify'); ?>
                    </h4>
                    <ol class="list-decimal list-inside space-y-1 text-sm text-gray-600">
                        <li><?php esc_html_e('Go to WooCommerce → Settings → Advanced → REST API', 'productsync-merchant-for-importify'); ?></li>
                        <li><?php esc_html_e('Click "Add key"', 'productsync-merchant-for-importify'); ?></li>
                        <li><?php esc_html_e('Enter a description (e.g., "Importify")', 'productsync-merchant-for-importify'); ?></li>
                        <li><?php esc_html_e('Set User to your admin account', 'productsync-merchant-for-importify'); ?></li>
                        <li><?php esc_html_e('Set Permissions to "Read/Write"', 'productsync-merchant-for-importify'); ?></li>
                        <li><?php esc_html_e('Click "Generate API key"', 'productsync-merchant-for-importify'); ?></li>
                        <li><?php esc_html_e('Copy the Consumer Key and Consumer Secret', 'productsync-merchant-for-importify'); ?></li>
                    </ol>
                </div>
            </div>
        </div>
        
        <!-- Help Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white px-6 py-4">
                <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-life-ring text-indigo-500"></i>
                    <?php esc_html_e('Help & Information', 'productsync-merchant-for-importify'); ?>
                </h2>
            </div>
            <div class="p-6 grid md:grid-cols-2 gap-8">
                <div>
                    <h3 class="text-md font-semibold text-gray-800 mb-3 flex items-center gap-2">
                        <i class="fas fa-map-marker-alt text-indigo-400"></i>
                        <?php esc_html_e('Where to Find Your Credentials?', 'productsync-merchant-for-importify'); ?>
                    </h3>
                    <ul class="space-y-3">
                        <li class="flex items-start">
                            <i class="fas fa-envelope text-gray-400 mr-2 mt-0.5"></i>
                            <div>
                                <strong class="text-gray-800"><?php esc_html_e('Account API Token:', 'productsync-merchant-for-importify'); ?></strong>
                                <span class="text-gray-600">
                                    <?php 
                                    echo wp_kses_post(
                                    __('Sent to you by Email when you register. You can also find it in your <a href="https://importify.co.za/account" target="_blank" class="text-indigo-600 hover:underline">Importify Account Dashboard</a>.', 'productsync-merchant-for-importify')
                                    ); 
                                    ?>
                                </span>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-handshake text-gray-400 mr-2 mt-0.5"></i>
                            <div>
                                <strong class="text-gray-800"><?php esc_html_e('Supplier Info:', 'productsync-merchant-for-importify'); ?></strong>
                                <span class="text-gray-600"><?php esc_html_e('Request the Supplier ID and API Endpoint URL from the supplier or find them in the Importify Dashboard', 'productsync-merchant-for-importify'); ?></span>
                            </div>
                        </li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-md font-semibold text-gray-800 mb-3 flex items-center gap-2">
                        <i class="fas fa-info-circle text-indigo-400"></i>
                        <?php esc_html_e('What Each Field Does?', 'productsync-merchant-for-importify'); ?>
                    </h3>
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-800"><?php esc_html_e('Account API Token', 'productsync-merchant-for-importify'); ?></dt>
                            <dd class="text-sm text-gray-600 ml-4"><?php esc_html_e('Authenticates your WordPress store with Importify', 'productsync-merchant-for-importify'); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-800"><?php esc_html_e('Supplier ID', 'productsync-merchant-for-importify'); ?></dt>
                            <dd class="text-sm text-gray-600 ml-4"><?php esc_html_e('Uniquely identifies the supplier you\'re importing from', 'productsync-merchant-for-importify'); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-800"><?php esc_html_e('Supplier Name', 'productsync-merchant-for-importify'); ?></dt>
                            <dd class="text-sm text-gray-600 ml-4"><?php esc_html_e('A friendly name for the supplier (e.g., "ABC Wholesale", "XYZ Distributor")', 'productsync-merchant-for-importify'); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-800"><?php esc_html_e('API Endpoint URL', 'productsync-merchant-for-importify'); ?></dt>
                            <dd class="text-sm text-gray-600 ml-4"><?php esc_html_e('The public URL to the supplier\'s product export endpoint', 'productsync-merchant-for-importify'); ?></dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
        
        <!-- Supplier Modal (Add/Edit) - Enhanced Design -->
        <div id="supplier-modal" class="supplier-modal fixed inset-0 bg-black bg-opacity-50 z-50 items-center justify-center p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-lg w-full max-h-screen overflow-y-auto">
                <div class="flex justify-between items-center p-6 border-b border-gray-200 sticky top-0 bg-white">
                    <h2 id="modal-title" class="text-2xl font-semibold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-truck text-indigo-500"></i>
                        <?php esc_html_e('Add New Supplier', 'productsync-merchant-for-importify'); ?>
                    </h2>
                    <button class="modal-close text-gray-400 hover:text-gray-600 transition">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form id="supplier-form" class="settings-form p-6 space-y-5">
                    <?php wp_nonce_field('importify_merchant_nonce', 'nonce'); ?>
                    <input type="hidden" id="modal-action" value="add">
                    <input type="hidden" id="modal-supplier-id" value="">
                    
                    <div>
                        <label for="modal_supplier_name" class="block text-sm font-medium text-gray-700 mb-1"><?php esc_html_e('Supplier Name', 'productsync-merchant-for-importify'); ?></label>
                        <input type="text" 
                               id="modal_supplier_name" 
                               name="supplier_name" 
                               class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="<?php esc_html_e('e.g., ABC Wholesale', 'productsync-merchant-for-importify'); ?>"
                               required>
                        <p class="text-xs text-gray-500 mt-1"><?php esc_html_e('A friendly name for this supplier', 'productsync-merchant-for-importify'); ?></p>
                    </div>
                    
                    <div>
                        <label for="modal_supplier_id" class="block text-sm font-medium text-gray-700 mb-1"><?php esc_html_e('Supplier ID', 'productsync-merchant-for-importify'); ?></label>
                        <input type="text" 
                               id="modal_supplier_id" 
                               name="supplier_id" 
                               class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
                               placeholder="<?php esc_html_e('e.g., fe49a61e-369a-461f-8aeb-0784ab98e5b1', 'productsync-merchant-for-importify'); ?>"
                               required>
                        <p class="text-xs text-gray-500 mt-1"><?php esc_html_e('The UUID of the supplier (read-only when editing)', 'productsync-merchant-for-importify'); ?></p>
                    </div>
                    
                    <div>
                        <label for="modal_api_endpoint" class="block text-sm font-medium text-gray-700 mb-1"><?php esc_html_e('API Endpoint URL', 'productsync-merchant-for-importify'); ?></label>
                        <input type="url" 
                               id="modal_api_endpoint" 
                               name="api_endpoint" 
                               class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="<?php esc_html_e('e.g., https://items.importify.co.za/{supplier_id}/products.json', 'productsync-merchant-for-importify'); ?>"
                               required>
                        <p class="text-xs text-gray-500 mt-1"><?php esc_html_e('The full API endpoint URL for this supplier\'s products', 'productsync-merchant-for-importify'); ?></p>
                    </div>
                    
                    <div class="flex flex-wrap gap-3 pt-4">
                        <button type="button" id="test-supplier-btn" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition">
                            <i class="fas fa-vial mr-2"></i> <?php esc_html_e('Test Connection', 'productsync-merchant-for-importify'); ?>
                        </button>
                        <button type="submit" id="save-supplier-btn" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                            <i class="fas fa-save mr-2"></i> <?php esc_html_e('Add Supplier', 'productsync-merchant-for-importify'); ?>
                        </button>
                        <button type="button" id="cancel-supplier-btn" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition">
                            <i class="fas fa-times mr-2"></i> <?php esc_html_e('Cancel', 'productsync-merchant-for-importify'); ?>
                        </button>
                    </div>
                    
                    <div id="modal-test-result" class="test-result mt-4"></div>
                </form>
            </div>
        </div>
        
    </div>
</div>