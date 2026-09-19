<?php
/**
 * Bulk Editing Page - Modern Redesign with Tailwind CSS & Font Awesome
 * 
 * Allow Bulk editing of stock and price for all WooCommerce products.
 * 
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Check user capabilities
if (!current_user_can('manage_woocommerce')) {
    wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'productsync-merchant-for-importify'));
}




// Process bulk updates
$bulk_message = '';
$bulk_error = '';

if (isset($_POST['bulk_edit_products']) && isset($_POST['bulk_edit_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bulk_edit_nonce'])), 'bulk_edit_products_action')) {
    
    $updated_count = 0;
    $variation_count = 0;
    
    foreach ($_POST['products'] as $product_id => $product_data) {
        $product = wc_get_product($product_id);
        
        if (!$product) {
            continue;
        }
        
        try {
            // Handle price updates
            if (!empty($product_data['new_price'])) {
                $new_price = wc_format_decimal($product_data['new_price']);
                
                if ($product->is_type('variable')) {
                    // For variable products, we need to update variations
                    $variations = $product->get_children();
                    foreach ($variations as $variation_id) {
                        $variation = wc_get_product($variation_id);
                        $variation->set_regular_price($new_price);
                        $variation->save();
                        $variation_count++;
                    }
                } else {
                    // For simple products
                    $product->set_regular_price($new_price);
                }
            }
            
            // Handle stock updates
            if (isset($product_data['new_stock']) && $product_data['new_stock'] !== '') {
                $new_stock = intval($product_data['new_stock']);
                
                if ($product->is_type('variable')) {
                    // For variable products, update variations
                    $variations = $product->get_children();
                    foreach ($variations as $variation_id) {
                        $variation = wc_get_product($variation_id);
                        $variation->set_manage_stock(true);
                        $variation->set_stock_quantity($new_stock);
                        $variation->set_stock_status($new_stock > 0 ? 'instock' : 'outofstock');
                        $variation->save();
                        $variation_count++;
                    }
                } else {
                    // For simple products
                    $product->set_manage_stock(true);
                    $product->set_stock_quantity($new_stock);
                    $product->set_stock_status($new_stock > 0 ? 'instock' : 'outofstock');
                }
            }
            
            // Save the product
            if (!$product->is_type('variable')) {
                $product->save();
            }
            
            $updated_count++;
            
        } catch (Exception $e) {
            $bulk_error = sprintf(esc_html__('Error updating product ID %d: %s', 'productsync-merchant-for-importify'), $product_id, $e->getMessage());
        }
    }
    
    if (empty($bulk_error)) {
        $bulk_message = sprintf(
            esc_html__('Successfully updated %d products and %d variations.', 'productsync-merchant-for-importify'),
            $updated_count,
            $variation_count
        );
    }
}

// Get filter and sort parameters
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 20;
$search_sku = isset($_GET['search_sku']) ? sanitize_text_field($_GET['search_sku']) : '';
$search_title = isset($_GET['search_title']) ? sanitize_text_field($_GET['search_title']) : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$tag_filter = isset($_GET['tag']) ? intval($_GET['tag']) : 0;
$brand_filter = isset($_GET['brand']) ? intval($_GET['brand']) : 0;
$stock_filter = isset($_GET['stock_filter']) ? sanitize_text_field($_GET['stock_filter']) : '';
$sort_by = isset($_GET['sort_by']) ? sanitize_text_field($_GET['sort_by']) : 'date_desc';

// Build the query
$args = array(
    'post_type' => array('product', 'product_variation'),
    'post_status' => 'publish',
    'posts_per_page' => $per_page,
    'paged' => $current_page,
    'meta_query' => array(),
    'tax_query' => array(),
);

// SKU search
if (!empty($search_sku)) {
    $args['meta_query'][] = array(
        'key' => '_sku',
        'value' => $search_sku,
        'compare' => 'LIKE'
    );
}

// Title search
if (!empty($search_title)) {
    $args['s'] = $search_title;
}

// Stock status filter
if ($stock_filter === 'instock') {
    $args['meta_query'][] = array(
        'key' => '_stock_status',
        'value' => 'instock'
    );
} elseif ($stock_filter === 'outofstock') {
    $args['meta_query'][] = array(
        'key' => '_stock_status',
        'value' => 'outofstock'
    );
} elseif ($stock_filter === 'lowstock') {
    $args['meta_query'][] = array(
        'key' => '_stock',
        'value' => 5,
        'compare' => '<',
        'type' => 'NUMERIC'
    );
    $args['meta_query'][] = array(
        'key' => '_stock',
        'value' => 0,
        'compare' => '>'
    );
}

// Category filter
if ($category_filter > 0) {
    $args['tax_query'][] = array(
        'taxonomy' => 'product_cat',
        'field' => 'term_id',
        'terms' => $category_filter
    );
}

// Tag filter
if ($tag_filter > 0) {
    $args['tax_query'][] = array(
        'taxonomy' => 'product_tag',
        'field' => 'term_id',
        'terms' => $tag_filter
    );
}

// Brand filter (assuming you have product brand taxonomy)
if ($brand_filter > 0) {
    $args['tax_query'][] = array(
        'taxonomy' => 'product_brand',
        'field' => 'term_id',
        'terms' => $brand_filter
    );
}

// Sorting
switch ($sort_by) {
    case 'low_stock':
        $args['meta_key'] = '_stock';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'ASC';
        $args['meta_query'][] = array(
            'key' => '_stock',
            'value' => 0,
            'compare' => '>',
            'type' => 'NUMERIC'
        );
        break;
    case 'price_asc':
        $args['meta_key'] = '_price';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'ASC';
        break;
    case 'price_desc':
        $args['meta_key'] = '_price';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'DESC';
        break;
    case 'date_asc':
        $args['orderby'] = 'date';
        $args['order'] = 'ASC';
        break;
    case 'date_desc':
        $args['orderby'] = 'date';
        $args['order'] = 'DESC';
        break;
    case 'title_asc':
        $args['orderby'] = 'title';
        $args['order'] = 'ASC';
        break;
    case 'title_desc':
        $args['orderby'] = 'title';
        $args['order'] = 'DESC';
        break;
}

$products_query = new WP_Query($args);
$total_products = $products_query->found_posts;
$total_pages = ceil($total_products / $per_page);
?>

<!-- Enqueue Tailwind CSS and Font Awesome -->

<div class="wrap bulk-editing-page bg-gray-50 min-h-screen p-6 font-sans">
    <div class="max-w-full mx-auto">
        
        <!-- Header Section -->
        <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold bg-gradient-to-r from-gray-800 to-gray-600 bg-clip-text text-transparent">
                    <i class="fas fa-layer-group text-indigo-500 mr-3"></i>
                    <?php esc_html_e('Bulk Product Editor', 'productsync-merchant-for-importify'); ?>
                </h1>
                <p class="text-gray-500 mt-2 flex items-center gap-2">
                    <i class="fas fa-info-circle text-blue-400"></i>
                    <?php esc_html_e('Effortlessly update prices & stock across multiple products in one go.', 'productsync-merchant-for-importify'); ?>
                </p>
            </div>
            <div class="flex gap-3">
                <div class="bg-white rounded-lg px-4 py-2 shadow-sm border border-gray-200">
                    <i class="fas fa-chart-line text-emerald-500 mr-2"></i>
                    <span class="text-sm font-medium text-gray-600"><?php esc_html_e('Total Products:', 'productsync-merchant-for-importify'); ?></span>
                    <span class="font-bold text-gray-800 ml-1"><?php echo esc_html(number_format_i18n($total_products)); ?></span>
                </div>
            </div>
        </div>

        <!-- Alert Notifications -->
        <?php if ($bulk_message): ?>
            <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 rounded-lg shadow-sm p-4 animate-pulse">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-emerald-500 text-xl mr-3"></i>
                    <p class="text-emerald-700 font-medium"><?php echo esc_html($bulk_message); ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($bulk_error): ?>
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 rounded-lg shadow-sm p-4">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-red-500 text-xl mr-3"></i>
                    <p class="text-red-700"><?php echo esc_html($bulk_error); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Search & Filter Card -->
        <div class="bg-white rounded-2xl shadow-md border border-gray-100 mb-8 overflow-hidden transition-smooth card-hover">
            <div class="bg-gradient-to-r from-indigo-50 to-blue-50 px-6 py-4 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-700"><i class="fas fa-sliders-h text-indigo-500 mr-2"></i> <?php esc_html_e('Smart Filters', 'productsync-merchant-for-importify'); ?></h2>
            </div>
            <div class="p-6">
                <form method="get" action="" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <input type="hidden" name="page" value="bulk-product-editing">
                    
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-barcode text-gray-400 mr-1"></i> <?php esc_html_e('SKU', 'productsync-merchant-for-importify'); ?></label>
                        <input type="text" name="search_sku" placeholder="<?php esc_html_e('Search by SKU...', 'productsync-merchant-for-importify'); ?>" value="<?php echo esc_attr($search_sku); ?>" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 px-4 py-2">
                    </div>
                    
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-tag text-gray-400 mr-1"></i> <?php esc_html_e('Product Name', 'productsync-merchant-for-importify'); ?></label>
                        <input type="text" name="search_title" placeholder="<?php esc_html_e('Search by title...', 'productsync-merchant-for-importify'); ?>" value="<?php echo esc_attr($search_title); ?>" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 px-4 py-2">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-folder-open text-gray-400 mr-1"></i> <?php esc_html_e('Category', 'productsync-merchant-for-importify'); ?></label>
                        <select name="category" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-300 px-4 py-2">
                            <option value="0"><?php esc_html_e('All Categories', 'productsync-merchant-for-importify'); ?></option>
                            <?php
                            $categories = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false));
                            foreach ($categories as $category) {
                                echo '<option value="' . $category->term_id . '" ' . selected($category_filter, $category->term_id, false) . '>' . esc_html($category->name) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-chart-simple text-gray-400 mr-1"></i> <?php esc_html_e('Stock Status', 'productsync-merchant-for-importify'); ?></label>
                        <select name="stock_filter" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-300 px-4 py-2">
                            <option value=""><?php esc_html_e('All Stock', 'productsync-merchant-for-importify'); ?></option>
                            <option value="instock" <?php selected($stock_filter, 'instock'); ?>><?php esc_html_e('In Stock', 'productsync-merchant-for-importify'); ?></option>
                            <option value="outofstock" <?php selected($stock_filter, 'outofstock'); ?>><?php esc_html_e('Out of Stock', 'productsync-merchant-for-importify'); ?></option>
                            <option value="lowstock" <?php selected($stock_filter, 'lowstock'); ?>><?php esc_html_e('Low Stock (&lt;5)', 'productsync-merchant-for-importify'); ?></option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-tags text-gray-400 mr-1"></i> <?php esc_html_e('Tag', 'productsync-merchant-for-importify'); ?></label>
                        <select name="tag" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-300 px-4 py-2">
                            <option value="0"><?php esc_html_e('All Tags', 'productsync-merchant-for-importify'); ?></option>
                            <?php
                            $tags = get_terms(array('taxonomy' => 'product_tag', 'hide_empty' => false));
                            foreach ($tags as $tag) {
                                echo '<option value="' . $tag->term_id . '" ' . selected($tag_filter, $tag->term_id, false) . '>' . esc_html($tag->name) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-building text-gray-400 mr-1"></i> <?php esc_html_e('Brand', 'productsync-merchant-for-importify'); ?></label>
                        <select name="brand" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-300 px-4 py-2">
                            <option value="0"><?php esc_html_e('All Brands', 'productsync-merchant-for-importify'); ?></option>
                            <?php
                            $brands = get_terms(array('taxonomy' => 'product_brand', 'hide_empty' => false));
                            foreach ($brands as $brand) {
                                echo '<option value="' . $brand->term_id . '" ' . selected($brand_filter, $brand->term_id, false) . '>' . esc_html($brand->name) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-arrow-down-wide-short text-gray-400 mr-1"></i> <?php esc_html_e('Sort By', 'productsync-merchant-for-importify'); ?></label>
                        <select name="sort_by" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-300 px-4 py-2">
                            <option value="date_desc" <?php selected($sort_by, 'date_desc'); ?>><?php esc_html_e('Newest First', 'productsync-merchant-for-importify'); ?></option>
                            <option value="date_asc" <?php selected($sort_by, 'date_asc'); ?>><?php esc_html_e('Oldest First', 'productsync-merchant-for-importify'); ?></option>
                            <option value="title_asc" <?php selected($sort_by, 'title_asc'); ?>><?php esc_html_e('Title A-Z', 'productsync-merchant-for-importify'); ?></option>
                            <option value="title_desc" <?php selected($sort_by, 'title_desc'); ?>><?php esc_html_e('Title Z-A', 'productsync-merchant-for-importify'); ?></option>
                            <option value="price_asc" <?php selected($sort_by, 'price_asc'); ?>><?php esc_html_e('Price Low to High', 'productsync-merchant-for-importify'); ?></option>
                            <option value="price_desc" <?php selected($sort_by, 'price_desc'); ?>><?php esc_html_e('Price High to Low', 'productsync-merchant-for-importify'); ?></option>
                            <option value="low_stock" <?php selected($sort_by, 'low_stock'); ?>><?php esc_html_e('Low Stock First', 'productsync-merchant-for-importify'); ?></option>
                        </select>
                    </div>
                    
                    <div class="flex items-end gap-2">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-5 rounded-lg shadow-md transition-all flex items-center gap-2"><i class="fas fa-search"></i> <?php esc_html_e('Filter', 'productsync-merchant-for-importify'); ?></button>
                        <a href="?page=bulk-product-editing" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-medium py-2 px-5 rounded-lg transition-all flex items-center gap-2"><i class="fas fa-undo-alt"></i> <?php esc_html_e('Reset', 'productsync-merchant-for-importify'); ?></a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Important Notice Card -->
        <div class="bg-amber-50 rounded-xl border border-amber-200 p-4 mb-6 flex items-start gap-3">
            <i class="fas fa-exclamation-circle text-amber-600 text-xl mt-0.5"></i>
            <div class="text-sm text-amber-800">
                <?php esc_html_e('<strong>Note:</strong> For variable products, updating price/stock applies to ALL variations. Changes will override any dynamic pricing rules.', 'productsync-merchant-for-importify'); ?>
            </div>
        </div>

        <!-- Bulk Edit Form -->
        <form method="post" action="" class="bulk-edit-form">
            <?php wp_nonce_field('bulk_edit_products_action', 'bulk_edit_nonce'); ?>
            
            <!-- Products Table -->
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden mb-6">
                <div class="scrollable-table">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600"><i class="fas fa-hashtag mr-1"></i> ID</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600"><i class="fas fa-box mr-1"></i> Product</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600"><i class="fas fa-barcode mr-1"></i> SKU</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600"><i class="fas fa-cube mr-1"></i> Type</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600"><i class="fas fa-dollar-sign mr-1"></i> Base Price</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600"><i class="fas fa-pen mr-1"></i> New Price</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600"><i class="fas fa-warehouse mr-1"></i> Stock</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600"><i class="fas fa-pen mr-1"></i> New Stock</th>
                                <th class="px-4 py-3 text-center font-semibold text-gray-600"><i class="fas fa-eraser mr-1"></i> Clear</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if ($products_query->have_posts()) : ?>
                                <?php while ($products_query->have_posts()) : $products_query->the_post(); ?>
                                    <?php 
                                    $product = wc_get_product(get_the_ID());
                                    if (!$product) continue;
                                    
                                    $product_id = $product->get_id();
                                    $product_type = $product->get_type();
                                    $base_price = $product->get_regular_price();
                                    $current_stock = $product->get_stock_quantity();
                                    $stock_status = $product->get_stock_status();
                                    $sku = $product->get_sku();
                                    $product_title = get_the_title();
                                    
                                    // Variation parent context
                                    if ($product_type == 'variation') {
                                        $parent_id = $product->get_parent_id();
                                        $parent = wc_get_product($parent_id);
                                        $product_title = '↳ ' . $parent->get_name() . ' - ' . implode(', ', $product->get_variation_attributes());
                                    }
                                    
                                    // Stock badge color
                                    $stock_badge_class = 'bg-emerald-100 text-emerald-700';
                                    if ($stock_status == 'outofstock') $stock_badge_class = 'bg-red-100 text-red-700';
                                    elseif ($current_stock !== null && $current_stock <= 5 && $current_stock > 0) $stock_badge_class = 'bg-orange-100 text-orange-700';
                                    
                                    $product_type_badge = [
                                        'simple' => 'bg-blue-100 text-blue-700',
                                        'variable' => 'bg-purple-100 text-purple-700',
                                        'variation' => 'bg-gray-100 text-gray-700'
                                    ];
                                    $badge_class = $product_type_badge[$product_type] ?? 'bg-gray-100';
                                    ?>
                                    <tr class="product-row hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3 font-mono text-xs text-gray-500">#<?php echo esc_html($product_id); ?></td>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-gray-800"><?php echo esc_html($product_title); ?></div>
                                            <span class="inline-block text-xs px-2 py-0.5 rounded-full mt-1 <?php echo $badge_class; ?>"><?php echo esc_html(ucfirst($product_type)); ?></span>
                                        </td>
                                        <td class="px-4 py-3 text-gray-500 text-xs font-mono"><?php echo esc_html($sku ?: '—'); ?></td>
                                        <td class="px-4 py-3"><span class="capitalize text-xs"><?php echo esc_html($product_type); ?></span></td>
                                        <td class="px-4 py-3 font-semibold text-gray-700"><?php echo wc_price($base_price ?: 0); ?></td>
                                        <td class="px-4 py-3">
                                            <input type="number" step="0.01" min="0" name="products[<?php echo esc_attr($product_id); ?>][new_price]" placeholder="0.00" class="new-price-input w-28 px-2 py-1.5 border border-gray-300 rounded-lg focus:ring-1 focus:ring-indigo-400">
                                            <?php if ($product_type == 'variable'): ?>
                                                <span class="text-[10px] text-gray-400 block mt-0.5"><i class="fas fa-code-branch"></i> all vars</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3">
                                            <?php if ($current_stock !== null): ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium <?php echo $stock_badge_class; ?>">
                                                    <i class="fas fa-cube"></i> <?php echo esc_html($current_stock); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-xs"><i class="fas fa-minus-circle"></i> N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="number" min="0" name="products[<?php echo esc_attr($product_id); ?>][new_stock]" placeholder="qty" class="new-stock-input w-24 px-2 py-1.5 border border-gray-300 rounded-lg focus:ring-1 focus:ring-indigo-400">
                                            <?php if ($product_type == 'variable'): ?>
                                                <span class="text-[10px] text-gray-400 block mt-0.5"><i class="fas fa-code-branch"></i> all vars</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <button type="button" class="clear-product text-red-500 hover:text-red-700 transition-colors" data-product-id="<?php echo esc_attr($product_id); ?>">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center py-12 text-gray-400">
                                        <i class="fas fa-inbox text-4xl mb-3 block"></i>
                                        <?php esc_html_e('No products found with current filters.', 'productsync-merchant-for-importify'); ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php wp_reset_postdata(); ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Bulk Actions Toolbar -->
            <div class="bg-white rounded-xl shadow-md border border-gray-200 p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sticky bottom-4 z-10">
                <div class="flex flex-wrap gap-6 items-center">
                    <div class="flex items-center gap-3 bg-gray-50 px-4 py-2 rounded-lg">
                        <i class="fas fa-tag text-indigo-500"></i>
                        <span class="text-sm font-medium text-gray-600"><?php esc_html_e('Bulk Price:', 'productsync-merchant-for-importify'); ?></span>
                        <input type="number" step="0.01" min="0" id="bulk_price" class="bulk-price-input w-28 px-3 py-1 border border-gray-300 rounded-lg" placeholder="0.00">
                        <button type="button" class="apply-bulk-price bg-indigo-50 hover:bg-indigo-100 text-indigo-700 px-3 py-1 rounded-lg text-sm font-medium transition"><i class="fas fa-fill-drip mr-1"></i> <?php esc_html_e('Apply', 'productsync-merchant-for-importify'); ?></button>
                    </div>
                    <div class="flex items-center gap-3 bg-gray-50 px-4 py-2 rounded-lg">
                        <i class="fas fa-boxes text-emerald-500"></i>
                        <span class="text-sm font-medium text-gray-600"><?php esc_html_e('Bulk Stock:', 'productsync-merchant-for-importify'); ?></span>
                        <input type="number" min="0" id="bulk_stock" class="bulk-stock-input w-28 px-3 py-1 border border-gray-300 rounded-lg" placeholder="qty">
                        <button type="button" class="apply-bulk-stock bg-emerald-50 hover:bg-emerald-100 text-emerald-700 px-3 py-1 rounded-lg text-sm font-medium transition"><i class="fas fa-fill-drip mr-1"></i> <?php esc_html_e('Apply', 'productsync-merchant-for-importify'); ?></button>
                    </div>
                </div>
                <div>
                    <button type="submit" name="bulk_edit_products" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-8 rounded-xl shadow-md transition-all flex items-center gap-2">
                        <i class="fas fa-save"></i> <?php esc_html_e('Save All Changes', 'productsync-merchant-for-importify'); ?>
                    </button>
                </div>
            </div>
        </form>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="mt-8 flex justify-between items-center bg-white p-4 rounded-xl shadow-sm border border-gray-100">
                <div class="text-sm text-gray-500"><i class="fas fa-chart-line mr-1"></i> <?php printf(esc_html(_n('%s item', '%s items', $total_products, 'productsync-merchant-for-importify')), esc_html(number_format_i18n($total_products))); ?></div>
                <div class="flex gap-2">
                    <?php
                    echo paginate_links(array(
                        'base' => add_query_arg('paged', '%#%'),
                        'format' => '',
                        'prev_text' => '<i class="fas fa-chevron-left"></i>',
                        'next_text' => '<i class="fas fa-chevron-right"></i>',
                        'total' => $total_pages,
                        'current' => $current_page,
                        'add_args' => array_filter(array(
                            'search_sku' => $search_sku,
                            'search_title' => $search_title,
                            'category' => $category_filter,
                            'tag' => $tag_filter,
                            'brand' => $brand_filter,
                            'stock_filter' => $stock_filter,
                            'sort_by' => $sort_by,
                        )),
                        'prev_next' => true,
                        'type' => 'plain',
                        'before_page_number' => '<span class="px-3 py-1 rounded-md hover:bg-gray-100">',
                        'after_page_number' => '</span>',
                    ));
                    ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- JavaScript for enhanced interactions -->
