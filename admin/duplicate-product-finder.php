<?php
/**
 * Duplicate product finder page - Modern UI with Tailwind CSS & Font Awesome.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!current_user_can('manage_woocommerce')) {
    wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'productsync-merchant-for-importify'));
}



global $wpdb;

// Pagination setup
$per_page = 10;
$current_page = isset($_GET['dup_page']) ? max(1, intval($_GET['dup_page'])) : 1;
$offset = ($current_page - 1) * $per_page;

// Get total duplicate SKUs count for pagination
$query_duplicates_count = "
    SELECT COUNT(*) as total
    FROM (
        SELECT pm.meta_value
        FROM {$wpdb->prefix}posts p
        INNER JOIN {$wpdb->prefix}postmeta pm 
            ON p.ID = pm.post_id 
            AND pm.meta_key = '_sku'
        WHERE p.post_type = 'product'
            AND p.post_status = 'publish'
            AND pm.meta_value IS NOT NULL
            AND pm.meta_value != ''
        GROUP BY pm.meta_value
        HAVING COUNT(*) > 1
    ) as subquery
";
$total_duplicates_row = $wpdb->get_row($query_duplicates_count);
$total_duplicates = $total_duplicates_row ? intval($total_duplicates_row->total) : 0;
$total_pages = $total_duplicates > 0 ? ceil($total_duplicates / $per_page) : 1;

// Query 1: Find duplicates with non-empty SKUs (paginated)
$query_duplicates = $wpdb->prepare("
    SELECT 
        pm.meta_value as sku, 
        GROUP_CONCAT(p.ID ORDER BY p.ID) as product_ids, 
        COUNT(*) as count
    FROM {$wpdb->prefix}posts p
    INNER JOIN {$wpdb->prefix}postmeta pm 
        ON p.ID = pm.post_id 
        AND pm.meta_key = '_sku'
    WHERE p.post_type = 'product'
        AND p.post_status = 'publish'
        AND pm.meta_value IS NOT NULL
        AND pm.meta_value != ''
    GROUP BY pm.meta_value
    HAVING count > 1
    ORDER BY count DESC, pm.meta_value
    LIMIT %d OFFSET %d
", $per_page, $offset);

$duplicates = $wpdb->get_results($query_duplicates);

// Query 2: Find products with blank/empty SKUs (potential issues)
$query_empty_skus = "
    SELECT 
        p.ID,
        p.post_title,
        pm.meta_value as sku
    FROM {$wpdb->prefix}posts p
    LEFT JOIN {$wpdb->prefix}postmeta pm 
        ON p.ID = pm.post_id 
        AND pm.meta_key = '_sku'
    WHERE p.post_type = 'product'
      AND p.post_status = 'publish'
      AND (pm.meta_value IS NULL OR pm.meta_value = '')
    ORDER BY p.post_date DESC
";
$empty_skus = $wpdb->get_results($query_empty_skus);

// Pagination for all products SKU report
$all_per_page = 15;
$all_current_page = isset($_GET['all_page']) ? max(1, intval($_GET['all_page'])) : 1;
$all_offset = ($all_current_page - 1) * $all_per_page;

// Get total count for all published products
$query_all_products_count = "
    SELECT COUNT(*) as total
    FROM {$wpdb->prefix}posts p
    WHERE p.post_type = 'product'
        AND p.post_status = 'publish'
";
$all_products_count_row = $wpdb->get_row($query_all_products_count);
$all_products_total = $all_products_count_row ? intval($all_products_count_row->total) : 0;
$all_products_total_pages = $all_products_total > 0 ? ceil($all_products_total / $all_per_page) : 1;

// Query 3: Find all published products and their SKUs for comprehensive view (paginated)
$query_all_products = $wpdb->prepare("
    SELECT 
        p.ID,
        p.post_title,
        MAX(CASE WHEN pm.meta_key = '_sku' THEN pm.meta_value END) as sku,
        p.post_date
    FROM {$wpdb->prefix}posts p
    LEFT JOIN {$wpdb->prefix}postmeta pm ON p.ID = pm.post_id
    WHERE p.post_type = 'product'
        AND p.post_status = 'publish'
    GROUP BY p.ID
    ORDER BY sku, p.post_date DESC
    LIMIT %d OFFSET %d
", $all_per_page, $all_offset);

$all_products = $wpdb->get_results($query_all_products);

// Helper function to get status badge
function get_duplicate_badge($count) {
    if ($count > 2) {
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800"><i class="fas fa-exclamation-triangle mr-1"></i> High Duplicate</span>';
    } else {
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800"><i class="fas fa-copy mr-1"></i> Duplicate</span>';
    }
}
?>

<div class="wrap">
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 -mt-2 -mx-2 px-8 py-6 border-b border-blue-100 shadow-sm">
        <div class="max-w-7xl mx-auto">
            <div class="flex items-center space-x-3">
                <div class="bg-blue-600 p-3 rounded-xl shadow-md">
                    <i class="fas fa-clone text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-800 tracking-tight">Duplicate Product Finder</h1>
                    <p class="text-gray-600 mt-1">Identify and resolve SKU conflicts across your WooCommerce store</p>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
        
        <?php
        $has_issues = false;
        
        // Section 1: Duplicate SKUs (with modern card layout)
        if ($duplicates && count($duplicates) > 0) {
            $has_issues = true;
            $page_products = 0;
            foreach ($duplicates as $row) {
                $page_products += intval($row->count);
            }
            ?>
            
            <div class="mb-8 bg-white rounded-xl shadow-md overflow-hidden border-l-8 border-red-500 transition-smooth hover:shadow-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between flex-wrap gap-4">
                        <div class="flex items-center space-x-3">
                            <div class="bg-red-100 p-3 rounded-full">
                                <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                            </div>
                            <div>
                                <h2 class="text-xl font-bold text-gray-800">Duplicate SKUs Detected</h2>
                                <p class="text-gray-600 text-sm mt-1">
                                    <span class="font-semibold text-red-600"><?php echo esc_html($total_duplicates); ?> SKU(s)</span> with duplicates 
                                    (<?php echo esc_html(count($duplicates)); ?> on this page) affecting <span class="font-semibold"><?php echo esc_html($page_products); ?> products</span>
                                </p>
                            </div>
                        </div>
                        <div class="bg-red-50 px-3 py-1 rounded-full text-xs font-medium text-red-700">
                            <i class="fas fa-flag-checkered mr-1"></i> Requires immediate action
                        </div>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">SKU</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Products (ID & Title)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            <?php foreach ($duplicates as $row) : 
                                $sku = esc_html($row->sku);
                                $ids = esc_html($row->product_ids);
                                $count = intval($row->count);
                                $product_ids = explode(',', $ids);
                                ?>
                                <tr class="hover-table-row transition-smooth">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <code class="px-2 py-1 bg-gray-100 rounded text-sm font-mono text-blue-700"><?php echo esc_html($sku); ?></code>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="space-y-2">
                                            <?php foreach ($product_ids as $product_id) : 
                                                $edit_link = get_edit_post_link($product_id);
                                                $title = get_the_title($product_id);
                                                $product_url = get_permalink($product_id);
                                                ?>
                                                <div class="flex items-center justify-between text-sm group">
                                                    <div class="flex items-center space-x-2">
                                                        <span class="text-gray-500">#<?php echo esc_html($product_id); ?></span>
                                                        <span class="text-gray-800 font-medium"><?php echo esc_html($title); ?></span>
                                                    </div>
                                                    <div class="flex space-x-2 opacity-0 group-hover:opacity-100 transition-smooth">
                                                        <a href="<?php echo esc_url($edit_link); ?>" class="text-blue-600 hover:text-blue-800 text-xs" title="Edit Product">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </a>
                                                        <a href="<?php echo esc_url($product_url); ?>" target="_blank" class="text-gray-500 hover:text-gray-700 text-xs" title="View Product">
                                                            <i class="fas fa-external-link-alt"></i> View
                                                        </a>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php echo get_duplicate_badge($count); ?>
                                        <div class="text-xs text-gray-500 mt-1">Appears <?php echo esc_html($count); ?> times</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <a href="<?php echo esc_url(admin_url('edit.php?post_type=product&sku=' . rawurlencode($sku))); ?>" class="inline-flex items-center px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-sm font-medium rounded-lg transition-smooth">
                                            <i class="fas fa-search mr-1"></i> View All
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($total_pages > 1) : ?>
                    <div class="bg-gray-50 px-6 py-3 border-t border-gray-200">
                        <div class="flex justify-center space-x-1">
                            <?php 
                            $base_url = remove_query_arg('dup_page');
                            for ($i = 1; $i <= $total_pages; $i++) : 
                                $url = add_query_arg('dup_page', $i, $base_url);
                                if ($i == $current_page) : ?>
                                    <span class="px-3 py-1 bg-indigo-600 text-white rounded-md text-sm font-medium"><?php echo $i; ?></span>
                                <?php else : ?>
                                    <a href="<?php echo esc_url($url); ?>" class="px-3 py-1 bg-white border border-gray-300 text-gray-700 rounded-md text-sm font-medium hover:bg-gray-50 transition-smooth"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php } ?>
        
        <!-- Section 2: Products with empty SKUs (card layout) -->
        <?php if ($empty_skus && count($empty_skus) > 0) : 
            $has_issues = true;
            ?>
            <div class="mb-8 bg-white rounded-xl shadow-md overflow-hidden border-l-8 border-yellow-400 transition-smooth hover:shadow-lg">
                <div class="p-6">
                    <div class="flex items-center space-x-3">
                        <div class="bg-yellow-100 p-3 rounded-full">
                            <i class="fas fa-shopping-cart text-yellow-600 text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">Products with Missing SKUs</h2>
                            <p class="text-gray-600 text-sm mt-1">
                                <span class="font-semibold text-yellow-600"><?php echo count($empty_skus); ?> products</span> have empty or missing SKUs
                            </p>
                        </div>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">SKU Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            <?php foreach ($empty_skus as $product) : 
                                $edit_link = get_edit_post_link($product->ID);
                                $title = get_the_title($product->ID);
                                $product_url = get_permalink($product->ID);
                                ?>
                                <tr class="hover-table-row transition-smooth">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">#<?php echo $product->ID; ?></td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?php echo esc_html($title); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                            <i class="fas fa-ban mr-1"></i> No SKU Set
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <a href="<?php echo esc_url($edit_link); ?>" class="inline-flex items-center px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-sm font-medium rounded-lg transition-smooth">
                                            <i class="fas fa-pen-alt mr-1"></i> Edit Product
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Section 3: Success state if no issues -->
        <?php if (!$has_issues) : ?>
            <div class="mb-8 bg-gradient-to-r from-green-50 to-emerald-50 rounded-xl shadow-md p-6 border border-green-200">
                <div class="flex items-center space-x-4">
                    <div class="bg-green-100 p-3 rounded-full">
                        <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-green-800">All Clear!</h2>
                        <p class="text-green-700">No duplicate SKUs found among published products. Your inventory is well-organized.</p>
                        <?php if (count($empty_skus) > 0) : ?>
                            <p class="text-green-600 text-sm mt-1">Note: <?php echo count($empty_skus); ?> product(s) have empty SKUs – consider assigning SKUs for better tracking.</p>
                        <?php else : ?>
                            <p class="text-green-600 text-sm mt-1">All published products have unique, non-empty SKUs.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Section 4: Comprehensive SKU Report (Collapsible) -->
        <details class="bg-white rounded-xl shadow-md overflow-hidden mt-6 group transition-smooth" <?php echo isset($_GET['all_page']) ? 'open' : ''; ?>>
            <summary class="px-6 py-4 bg-gray-50 cursor-pointer hover:bg-gray-100 transition-smooth flex items-center justify-between list-none">
                <div class="flex items-center space-x-2 font-semibold text-gray-700">
                    <i class="fas fa-table-list text-indigo-500"></i>
                    <span>Complete SKU Report</span>
                    <span class="text-xs text-gray-500 bg-gray-200 px-2 py-0.5 rounded-full"><?php echo $all_products_total; ?> products</span>
                </div>
                <i class="fas fa-chevron-down text-gray-400 group-open:rotate-180 transition-transform duration-200"></i>
            </summary>
            <div class="p-0">
                <?php if ($all_products && count($all_products) > 0) : ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">SKU</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-100">
                                <?php foreach ($all_products as $product) : 
                                    $sku_display = !empty($product->sku) ? 
                                        '<code class="px-2 py-1 bg-gray-100 rounded text-xs font-mono text-gray-700">' . esc_html($product->sku) . '</code>' : 
                                        '<span class="text-gray-400 italic text-sm">(empty)</span>';
                                    $edit_link = get_edit_post_link($product->ID);
                                    ?>
                                    <tr class="hover:bg-gray-50 transition-smooth">
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo esc_html($sku_display); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm"><a href="<?php echo esc_url($edit_link); ?>" class="text-blue-600 hover:underline">#<?php echo $product->ID; ?></a></td>
                                        <td class="px-6 py-4 text-sm text-gray-900"><?php echo esc_html($product->post_title); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($product->post_date))); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($all_products_total_pages > 1) : ?>
                        <div class="bg-gray-50 px-6 py-3 border-t border-gray-200">
                            <div class="flex justify-center space-x-1">
                                <?php 
                                $all_base_url = remove_query_arg('all_page');
                                for ($i = 1; $i <= $all_products_total_pages; $i++) : 
                                    $url = add_query_arg('all_page', $i, $all_base_url) . '#sku-report';
                                    if ($i == $all_current_page) : ?>
                                        <span class="px-3 py-1 bg-indigo-600 text-white rounded-md text-sm font-medium"><?php echo $i; ?></span>
                                    <?php else : ?>
                                        <a href="<?php echo esc_url($url); ?>" class="px-3 py-1 bg-white border border-gray-300 text-gray-700 rounded-md text-sm font-medium hover:bg-gray-50 transition-smooth"><?php echo $i; ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </details>
        
        <!-- Helpful Information Card -->
        <div class="mt-8 bg-blue-50 rounded-xl shadow-sm p-6 border border-blue-100">
            <div class="flex items-start space-x-3">
                <div class="text-blue-500 text-xl">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <div>
                    <h3 class="font-bold text-blue-800">How Duplicate SKUs Can Occur:</h3>
                    <ul class="mt-2 space-y-1 text-sm text-blue-700">
                        <li><i class="fas fa-database mr-2"></i> Database imports/migrations that bypass WooCommerce validation</li>
                        <li><i class="fas fa-file-csv mr-2"></i> CSV imports with conflicting SKUs</li>
                        <li><i class="fas fa-code mr-2"></i> REST API imports without proper duplicate checking</li>
                        <li><i class="fas fa-database mr-2"></i> Direct SQL queries that modify product data</li>
                        <li><i class="fas fa-plug mr-2"></i> Plugin/theme conflicts that interfere with SKU validation</li>
                    </ul>
                    <p class="mt-3 text-xs text-blue-600">WooCommerce normally prevents duplicate SKUs during manual product creation/editing in the admin.</p>
                </div>
            </div>
        </div>
    </div>
</div>