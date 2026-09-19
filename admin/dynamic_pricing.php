<?php
/**
 * Dynamic Pricing Page - Redesigned with Tailwind CSS & Font Awesome
 * 
 * @package Dynamic_Pricing_Module
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Check user capabilities
if (!current_user_can('manage_woocommerce')) {
    wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'productsync-merchant-for-importify'));
}



// Ensure dynamic pricing tables exist
importify_merchant_create_dynamic_pricing_tables();

global $wpdb;

// Database table names
$table_rules = $wpdb->prefix . 'dynamic_pricing_rules';
$table_history = $wpdb->prefix . 'dynamic_price_history';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? sanitize_text_field($_POST['action']) : '';
    
    if ($action === 'add_rule') {
        importify_merchant_handle_add_rule($wpdb, $table_rules);
    } elseif ($action === 'delete_rule') {
        handle_delete_rule($wpdb, $table_rules);
    } elseif ($action === 'toggle_rule') {
        importify_merchant_handle_toggle_rule($wpdb, $table_rules);
    } elseif ($action === 'sync_products') {
        handle_sync_products($wpdb, $table_rules);
    } elseif ($action === 'restore_prices') {
        handle_restore_prices($wpdb, $table_rules, $table_history);
    } elseif ($action === 'reverse_rule') {
        handle_reverse_rule($wpdb, $table_rules, $table_history);
    }
}

// Automatically check and restore any expired rules on page load
$auto_restore_result = check_and_restore_expired_rules();
if ($auto_restore_result['expired_rules_count'] > 0) {
    add_settings_error('dynamic_pricing', 'auto_restored', 
        'Auto-restored ' . $auto_restore_result['restored_products_count'] . ' product price(s) from ' . 
        $auto_restore_result['expired_rules_count'] . ' expired rule(s).', 'info');
}

// Get all active rules
$rules = $wpdb->get_results("SELECT * FROM {$table_rules} ORDER BY created_at DESC");

// Get statistics
$active_rules = $wpdb->get_var("SELECT COUNT(*) FROM {$table_rules} WHERE active = 1");
$total_rules = $wpdb->get_var("SELECT COUNT(*) FROM {$table_rules}");
$expired_rules = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$table_rules} WHERE active = 1 AND end_datetime < %s",
    current_time('mysql')
));
?>

<!-- Tailwind CSS & Font Awesome CDN -->

<div class="wrap font-sans antialiased bg-gray-50 min-h-screen p-6 -mx-6">
    
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
                <i class="fas fa-chart-line text-blue-600"></i>
                Dynamic Pricing
            </h1>
            <p class="text-gray-500 mt-1">Manage smart pricing rules and real-time discounts</p>
        </div>
        <div class="mt-4 md:mt-0">
            <button onclick="document.getElementById('addRuleModal').classList.remove('hidden')" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition duration-200 flex items-center gap-2">
                <i class="fas fa-plus-circle"></i> Create New Rule
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-blue-500 transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Active Rules</p>
                    <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo esc_html($active_rules); ?></p>
                </div>
                <div class="bg-blue-100 p-3 rounded-full">
                    <i class="fas fa-play-circle text-blue-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-3 text-xs text-gray-400">Currently influencing prices</div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-green-500 transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Total Rules</p>
                    <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo esc_html($total_rules); ?></p>
                </div>
                <div class="bg-green-100 p-3 rounded-full">
                    <i class="fas fa-database text-green-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-3 text-xs text-gray-400">All historical & current rules</div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-red-500 transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Expired Rules</p>
                    <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo esc_html($expired_rules); ?></p>
                </div>
                <div class="bg-red-100 p-3 rounded-full">
                    <i class="fas fa-calendar-times text-red-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-3 text-xs text-gray-400">Require attention or renewal</div>
        </div>
    </div>

    <!-- Action Buttons Group -->
    <div class="bg-white rounded-xl shadow-sm p-4 mb-8 flex flex-wrap gap-3">
        <form method="post" class="inline">
            <?php wp_nonce_field('dynamic_pricing_action', 'dp_nonce'); ?>
            <input type="hidden" name="action" value="sync_products">
            <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2">
                <i class="fas fa-sync-alt"></i> Sync Products
            </button>
        </form>
        
        <form method="post" class="inline">
            <?php wp_nonce_field('dynamic_pricing_action', 'dp_nonce'); ?>
            <input type="hidden" name="action" value="restore_prices">
            <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2">
                <i class="fas fa-undo-alt"></i> Restore Expired Prices
            </button>
        </form>
    </div>

    <!-- Rules Table -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-8">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-tags text-blue-600"></i> Dynamic Pricing Rules
            </h2>
        </div>
        
        <div class="overflow-x-auto">
            <?php if (empty($rules)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
                    <p class="text-gray-500 text-lg">No pricing rules found.</p>
                    <button onclick="document.getElementById('addRuleModal').classList.remove('hidden')" class="mt-4 text-blue-600 hover:text-blue-700 font-medium inline-flex items-center gap-1">
                        <i class="fas fa-plus-circle"></i> Create your first rule
                    </button>
                </div>
            <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rule Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Target</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Original Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dynamic Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Schedule</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($rules as $rule): 
                            $product_info = '';
                            $variations_count = 0;
                            
                            if ($rule->sku) {
                                $product_info = '<i class="fas fa-barcode text-gray-400 mr-1"></i> SKU: ' . esc_html($rule->sku);
                                
                                if ($rule->product_type === 'variable') {
                                    $table_variations = $wpdb->prefix . 'dynamic_pricing_rule_variations';
                                    $variations_count = $wpdb->get_var($wpdb->prepare(
                                        "SELECT COUNT(*) FROM {$table_variations} WHERE rule_id = %d",
                                        $rule->id
                                    ));
                                    $product_info .= ' <span class="text-xs bg-purple-100 text-purple-700 px-2 py-0.5 rounded-full ml-1">Var: ' . $variations_count . '</span>';
                                }
                            } elseif ($rule->category_id) {
                                $category = get_term($rule->category_id, 'product_cat');
                                $product_info = '<i class="fas fa-folder text-gray-400 mr-1"></i> ' . ($category ? esc_html($category->name) : 'Category: ' . $rule->category_id);
                            } else {
                                $product_info = '<i class="fas fa-globe text-gray-400 mr-1"></i> All Products';
                            }
                            
                            $price_display = '';
                            if ($rule->pricing_type === 'fixed') {
                                $price_display = wc_price($rule->dynamic_price);
                            } elseif ($rule->pricing_type === 'percentage') {
                                $price_display = '<span class="text-red-600 font-medium">-' . $rule->adjustment_value . '%</span>';
                            } elseif ($rule->pricing_type === 'increase_percentage') {
                                $price_display = '<span class="text-green-600 font-medium">+' . $rule->adjustment_value . '%</span>';
                            }
                            
                            $original_display = 'N/A';
                            if (!empty($rule->sku) && $rule->original_price) {
                                $original_display = wc_price($rule->original_price);
                            } elseif ($rule->category_id || empty($rule->sku)) {
                                $original_display = '<span class="text-gray-400">Multiple</span>';
                            }
                            
                            $status_class = $rule->active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600';
                            $status_text = $rule->active ? 'Active' : 'Inactive';
                            
                            if ($rule->active && $rule->end_datetime && strtotime($rule->end_datetime) < current_time('timestamp')) {
                                $status_class = 'bg-yellow-100 text-yellow-800';
                                $status_text = 'Expired';
                            }
                        ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo esc_html($rule->rule_name); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?php echo $product_info; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?php echo $original_display; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900"><?php echo $price_display; ?></td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                <div class="flex flex-col">
                                    <span class="font-medium"><?php echo esc_html(ucfirst($rule->schedule_type)); ?></span>
                                    <?php if ($rule->start_datetime): ?>
                                        <small class="text-gray-400"><i class="far fa-calendar-alt mr-1"></i> <?php echo esc_html(date_i18n('Y-m-d H:i', strtotime($rule->start_datetime))); ?></small>
                                    <?php endif; ?>
                                    <?php if ($rule->end_datetime): ?>
                                        <small class="text-gray-400"><i class="far fa-clock mr-1"></i> <?php echo esc_html(date_i18n('Y-m-d H:i', strtotime($rule->end_datetime))); ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo esc_attr($status_class); ?>">
                                    <?php echo esc_html($status_text); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo esc_html(date_i18n('Y-m-d', strtotime($rule->created_at))); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <form method="post" class="inline">
                                        <?php wp_nonce_field('dynamic_pricing_action', 'dp_nonce'); ?>
                                        <input type="hidden" name="action" value="toggle_rule">
                                        <input type="hidden" name="rule_id" value="<?php echo esc_attr($rule->id); ?>">
                                        <button type="submit" class="text-blue-600 hover:text-blue-900 transition" title="<?php echo esc_attr($rule->active ? 'Deactivate' : 'Activate'); ?>">
                                            <i class="fas <?php echo esc_attr($rule->active ? 'fa-stop-circle' : 'fa-play-circle'); ?>"></i>
                                        </button>
                                    </form>
                                    
                                    <form method="post" class="inline" onsubmit="return confirm('Are you sure you want to reverse this pricing rule and restore original prices?');">
                                        <?php wp_nonce_field('dynamic_pricing_action', 'dp_nonce'); ?>
                                        <input type="hidden" name="action" value="reverse_rule">
                                        <input type="hidden" name="rule_id" value="<?php echo $rule->id; ?>">
                                        <button type="submit" class="text-orange-600 hover:text-orange-800 transition" title="Reverse Rule">
                                            <i class="fas fa-undo-alt"></i>
                                        </button>
                                    </form>
                                    
                                    <form method="post" class="inline" onsubmit="return confirm('Are you sure you want to delete this rule? This action cannot be undone.');">
                                        <?php wp_nonce_field('dynamic_pricing_action', 'dp_nonce'); ?>
                                        <input type="hidden" name="action" value="delete_rule">
                                        <input type="hidden" name="rule_id" value="<?php echo $rule->id; ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-800 transition" title="Delete Rule">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Log Section -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-history text-blue-600"></i> Recent Price Changes
            </h2>
        </div>
        
        <?php
        $per_page = 20;
        $current_page = isset($_GET['dp_page']) ? intval($_GET['dp_page']) : 1;
        $offset = ($current_page - 1) * $per_page;
        
        $total_changes = $wpdb->get_var("SELECT COUNT(*) FROM {$table_history}");
        $total_pages = ceil($total_changes / $per_page);
        
        $recent_changes = $wpdb->get_results($wpdb->prepare("
            SELECT h.*, r.rule_name, r.sku
            FROM {$table_history} h 
            LEFT JOIN {$table_rules} r ON h.rule_id = r.id 
            ORDER BY h.applied_at DESC 
            LIMIT %d OFFSET %d
        ", $per_page, $offset));
        
        if (empty($recent_changes)): ?>
            <div class="text-center py-12">
                <i class="fas fa-chart-line text-gray-300 text-5xl mb-4"></i>
                <p class="text-gray-500">No price changes recorded yet. Start by creating a pricing rule.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rule</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Original</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applied</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applied At</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Restored</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($recent_changes as $change): 
                            $product_display = esc_html($change->sku);
                            
                            if (empty($product_display) && !empty($change->product_id)) {
                                $product = wc_get_product($change->product_id);
                                if ($product) {
                                    $product_display = esc_html($product->get_name());
                                }
                            }
                            
                            if ($change->variation_id) {
                                $variation = wc_get_product($change->variation_id);
                                if ($variation) {
                                    require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/dynamic_helper.php';
                                    $attributes = get_variation_attributes_display($change->variation_id);
                                    if ($attributes) {
                                        $product_display = ($product_display ? $product_display : esc_html($change->sku)) . ' <span class="text-xs text-gray-400">(' . esc_html($attributes) . ')</span>';
                                    }
                                }
                            }
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html($change->rule_name); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-600"><?php echo $product_display; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?php echo $change->original_price ? wc_price($change->original_price) : 'N/A'; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900"><?php echo wc_price($change->applied_price); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('Y-m-d H:i', strtotime($change->applied_at)); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php if ($change->restored_at): ?>
                                    <span class="text-green-600"><i class="fas fa-check-circle"></i> <?php echo date('Y-m-d H:i', strtotime($change->restored_at)); ?></span>
                                <?php else: ?>
                                    <span class="text-gray-400">Pending</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between">
                <div class="text-sm text-gray-500">
                    Page <?php echo esc_html($current_page); ?> of <?php echo esc_html($total_pages); ?> (<?php echo esc_html($total_changes); ?> changes)
                </div>
                <div class="flex space-x-1">
                    <?php if ($current_page > 1): ?>
                        <a href="?page=productsync-merchant-for-importify-dynamic-pricing&dp_page=1" class="px-3 py-1 bg-white border rounded-md text-gray-600 hover:bg-gray-50"><i class="fas fa-angle-double-left"></i></a>
                        <a href="?page=productsync-merchant-for-importify-dynamic-pricing&dp_page=<?php echo $current_page - 1; ?>" class="px-3 py-1 bg-white border rounded-md text-gray-600 hover:bg-gray-50"><i class="fas fa-angle-left"></i></a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                        <?php if ($i == $current_page): ?>
                            <span class="px-3 py-1 bg-blue-600 text-white border border-blue-600 rounded-md"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=productsync-merchant-for-importify-dynamic-pricing&dp_page=<?php echo $i; ?>" class="px-3 py-1 bg-white border rounded-md text-gray-600 hover:bg-gray-50"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($current_page < $total_pages): ?>
                        <a href="?page=productsync-merchant-for-importify-dynamic-pricing&dp_page=<?php echo $current_page + 1; ?>" class="px-3 py-1 bg-white border rounded-md text-gray-600 hover:bg-gray-50"><i class="fas fa-angle-right"></i></a>
                        <a href="?page=productsync-merchant-for-importify-dynamic-pricing&dp_page=<?php echo $total_pages; ?>" class="px-3 py-1 bg-white border rounded-md text-gray-600 hover:bg-gray-50"><i class="fas fa-angle-double-right"></i></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<!-- Add Rule Modal -->
<div id="addRuleModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-xl bg-white">
        <div class="flex justify-between items-center pb-3 border-b">
            <h3 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-plus-circle text-blue-600"></i> Create New Pricing Rule
            </h3>
            <button onclick="document.getElementById('addRuleModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form method="post" action="" class="mt-4">
            <?php wp_nonce_field('dynamic_pricing_action', 'dp_nonce'); ?>
            <input type="hidden" name="action" value="add_rule">
            
            <div class="grid grid-cols-1 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Rule Name</label>
                    <input type="text" name="rule_name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Give your rule a descriptive name</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Apply To</label>
                    <select name="apply_to" id="modal_apply_to" onchange="toggleModalApplyOptions(this.value)" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="sku">Specific Product / SKU</option>
                        <option value="category">Product Category</option>
                        <option value="all">All Products</option>
                    </select>
                </div>
                
                <div id="modal_sku_row">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Product SKU</label>
                    <input type="text" name="sku" id="modal_sku" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" autocomplete="off">
                    <p class="text-xs text-gray-500 mt-1">Enter product SKU (works with simple and variable products)</p>
                </div>
                
                <div id="modal_category_row" style="display: none;">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                    <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Category</option>
                        <?php
                        $categories = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
                        foreach ($categories as $category) {
                            echo '<option value="' . esc_attr($category->term_id) . '">' . esc_html($category->name) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pricing Type</label>
                    <select name="pricing_type" id="modal_pricing_type" onchange="toggleModalPriceFields(this.value)" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="fixed">Fixed Price</option>
                        <option value="percentage">Percentage Discount</option>
                        <option value="increase_percentage">Percentage Increase</option>
                    </select>
                </div>
                
                <div id="modal_fixed_price_row">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Dynamic Price</label>
                    <input type="number" name="dynamic_price" step="0.01" min="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Set the new fixed price</p>
                </div>
                
                <div id="modal_percentage_row" style="display: none;">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Percentage Value</label>
                    <input type="number" name="percentage_value" step="0.01" min="0.01" max="100" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Enter percentage (1-100)</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Schedule Type</label>
                    <select name="schedule_type" id="modal_schedule_type" onchange="toggleModalCustomDates(this.value)" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="hourly">Hourly</option>
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="custom">Custom Date Range</option>
                    </select>
                </div>
                
                <div id="modal_custom_date_row" style="display: none;">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date/Time</label>
                    <input type="datetime-local" name="start_datetime" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div id="modal_custom_end_date_row" style="display: none;">
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date/Time</label>
                    <input type="datetime-local" name="end_datetime" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="flex justify-end gap-3 mt-6 pt-3 border-t">
                <button type="button" onclick="document.getElementById('addRuleModal').classList.add('hidden')" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center gap-2">
                    <i class="fas fa-save"></i> Create Rule
                </button>
            </div>
        </form>
    </div>
</div>

