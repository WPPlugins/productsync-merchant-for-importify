<?php
/**
 * Enhanced Sales & Stock Insights Page
 * Modern redesign using Tailwind CSS and Font Awesome
 * Shows stock status, best sellers, unsold products, and order backlogs.
 */

if (!defined('ABSPATH')) {
    exit;
}

// Check user capabilities
if ( ! current_user_can( 'manage_woocommerce' ) ) {
    wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'productsync-merchant-for-importify' ) );
}



if (!class_exists('WooCommerce')) {
    echo '<div class="notice notice-error"><p>WooCommerce is required for this dashboard.</p></div>';
    return;
}

// Pagination helpers
function importify_get_page($key) {
    return max(1, isset($_GET[$key]) ? intval($_GET[$key]) : 1);
}

function importify_pagination_links($base_url, $page, $total_pages, $param) {
    if ($total_pages <= 1) return '';
    
    $html = '<div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-3 sm:px-6 mt-4 rounded-lg">';
    $html .= '<div class="flex flex-1 justify-between sm:hidden">';
    if ($page > 1) {
        $html .= '<a href="' . esc_url(add_query_arg($param, $page-1, $base_url)) . '" class="relative inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Previous</a>';
    }
    if ($page < $total_pages) {
        $html .= '<a href="' . esc_url(add_query_arg($param, $page+1, $base_url)) . '" class="relative ml-3 inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Next</a>';
    }
    $html .= '</div>';
    $html .= '<div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">';
    $html .= '<div><p class="text-sm text-gray-700">Showing <span class="font-medium">' . (($page-1)*10+1) . '</span> to <span class="font-medium">' . min($page*10, $total_pages*10) . '</span> of <span class="font-medium">' . ($total_pages*10) . '</span> results</p></div>';
    $html .= '<div><nav class="isolate inline-flex -space-x-px rounded-md shadow-sm" aria-label="Pagination">';
    if ($page > 1) {
        $html .= '<a href="' . esc_url(add_query_arg($param, $page-1, $base_url)) . '" class="relative inline-flex items-center rounded-l-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium text-gray-500 hover:bg-gray-50"><span class="sr-only">Previous</span><i class="fas fa-chevron-left h-5 w-5"></i></a>';
    }
    for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++) {
        if ($i == $page) {
            $html .= '<span aria-current="page" class="relative z-10 inline-flex items-center border border-blue-500 bg-blue-50 px-4 py-2 text-sm font-medium text-blue-600">' . $i . '</span>';
        } else {
            $html .= '<a href="' . esc_url(add_query_arg($param, $i, $base_url)) . '" class="relative inline-flex items-center border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">' . $i . '</a>';
        }
    }
    if ($page < $total_pages) {
        $html .= '<a href="' . esc_url(add_query_arg($param, $page+1, $base_url)) . '" class="relative inline-flex items-center rounded-r-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium text-gray-500 hover:bg-gray-50"><span class="sr-only">Next</span><i class="fas fa-chevron-right h-5 w-5"></i></a>';
    }
    $html .= '</nav></div></div></div>';
    return $html;
}

function importify_get_stock_insights_data() {
    $data = [];
    $low_stock_threshold = apply_filters('importify_low_stock_threshold', 5);
    $per_page = 10;

    // Get current pages
    $stock_page = importify_get_page('stock_page');
    $best_page = importify_get_page('best_page');
    $order_page = importify_get_page('order_page');
    $never_page = importify_get_page('never_page');

    // Out of stock
    $out_of_stock_args = [
        'limit'   => $per_page,
        'offset'  => ($stock_page-1)*$per_page,
        'status'  => 'publish',
        'stock_status' => 'outofstock',
        'return'  => 'ids',
    ];
    $data['out_of_stock_ids'] = wc_get_products($out_of_stock_args);
    $data['out_of_stock_count'] = count(wc_get_products([
        'limit' => -1,
        'status' => 'publish',
        'stock_status' => 'outofstock',
        'return' => 'ids',
    ]));
    $data['out_of_stock_page'] = $stock_page;
    $data['out_of_stock_total_pages'] = max(1, ceil($data['out_of_stock_count']/$per_page));

    // Low stock
    $low_stock_args = [
        'limit'   => $per_page,
        'offset'  => ($stock_page-1)*$per_page,
        'status'  => 'publish',
        'stock_quantity' => $low_stock_threshold,
        'stock_status' => 'instock',
        'return'  => 'ids',
    ];
    $data['low_stock_ids'] = wc_get_products($low_stock_args);
    $low_stock_count = 0;
    $all_products = wc_get_products([
        'limit' => -1,
        'status' => 'publish',
        'return' => 'objects',
    ]);
    foreach ($all_products as $product) {
        if ($product->managing_stock() && $product->get_stock_quantity() <= $low_stock_threshold && $product->get_stock_quantity() > 0) {
            $low_stock_count++;
        }
    }
    $data['low_stock_count'] = $low_stock_count;
    $data['low_stock_page'] = $stock_page;
    $data['low_stock_total_pages'] = max(1, ceil($low_stock_count/$per_page));

    // Best sellers
    $data['best_sellers'] = wc_get_products([
        'limit'   => $per_page,
        'offset'  => ($best_page-1)*$per_page,
        'status'  => 'publish',
        'orderby' => 'total_sales',
        'order'   => 'DESC',
        'return'  => 'objects',
    ]);
    $best_sellers_count = count(wc_get_products([
        'limit' => -1,
        'status' => 'publish',
        'orderby' => 'total_sales',
        'order' => 'DESC',
        'return' => 'ids',
    ]));
    $data['best_sellers_page'] = $best_page;
    $data['best_sellers_total_pages'] = max(1, ceil($best_sellers_count/$per_page));

    // Never sold
    $data['never_sold'] = wc_get_products([
        'limit'   => $per_page,
        'offset'  => ($never_page-1)*$per_page,
        'status'  => 'publish',
        'total_sales' => 0,
        'orderby' => 'date',
        'order'   => 'DESC',
        'return'  => 'objects',
    ]);
    $never_sold_count = 0;
    foreach ($all_products as $product) {
        if ($product->get_total_sales() === 0) {
            $never_sold_count++;
        }
    }
    $data['never_sold_count'] = $never_sold_count;
    $data['never_sold_page'] = $never_page;
    $data['never_sold_total_pages'] = max(1, ceil($never_sold_count/$per_page));

    // Order backlogs
    $one_day_ago = date('Y-m-d H:i:s', strtotime('-1 day'));
    $backlog_orders = wc_get_orders([
        'limit'    => $per_page,
        'offset'   => ($order_page-1)*$per_page,
        'status'   => ['wc-processing', 'wc-on-hold', 'wc-pending'],
        'date_paid' => '<' . $one_day_ago,
        'return'   => 'objects',
    ]);
    $all_backlog_orders = wc_get_orders([
        'limit'    => -1,
        'status'   => ['wc-processing', 'wc-on-hold', 'wc-pending'],
        'date_paid' => '<' . $one_day_ago,
        'return'   => 'ids',
    ]);
    $data['backlog_orders'] = $backlog_orders;
    $data['backlog_count'] = count($all_backlog_orders);
    $data['backlog_page'] = $order_page;
    $data['backlog_total_pages'] = max(1, ceil($data['backlog_count']/$per_page));

    $data['total_products'] = count($all_products);
    return $data;
}

// Fetch data
$insights_data = importify_get_stock_insights_data();

// Get store currency symbol
$currency_symbol = get_woocommerce_currency_symbol();

// Calculate total sales
$total_sales_amount = 0;
$sales_orders = wc_get_orders([
    'limit' => -1,
    'status' => ['wc-completed', 'wc-processing'],
    'return' => 'objects',
]);
foreach ($sales_orders as $order) {
    $total_sales_amount += floatval($order->get_total());
}

// Get products with returns
$returned_product_ids = [];
$refunded_orders = wc_get_orders([
    'limit' => -1,
    'status' => ['wc-refunded'],
    'return' => 'objects',
]);
foreach ($refunded_orders as $order) {
    foreach ($order->get_items() as $item) {
        $product_id = $item->get_product_id();
        if ($product_id && !in_array($product_id, $returned_product_ids)) {
            $returned_product_ids[] = $product_id;
        }
    }
}
$returned_products = [];
foreach ($returned_product_ids as $pid) {
    $product = wc_get_product($pid);
    if ($product) {
        $returned_products[] = $product;
    }
}
$returned_count = count($returned_products);

// Helper function for Variable Product display prices
function importify_get_product_price_display($product) {
    if ($product->is_type('variable')) {
        $price_min = $product->get_variation_price('min', true);
        $price_max = $product->get_variation_price('max', true);
        
        if ($price_min === '' || $price_max === '') {
            return '<span class="text-gray-500">' . esc_html__('Multiple prices', 'productsync-merchant-for-importify') . '</span>';
        }
        
        if ($price_min != $price_max) {
            return '<span class="text-gray-700" title="' . esc_attr__('Price range across variations', 'productsync-merchant-for-importify') . '">
                        <i class="fas fa-layer-group text-gray-400 mr-1"></i>
                        ' . wc_price($price_min) . ' - ' . wc_price($price_max) . '
                    </span>';
        } else {
            return '<span class="text-gray-700">' . wc_price($price_min) . '</span>';
        }
    } else {
        $price = $product->get_regular_price();
        if ($price) {
            return '<span class="text-gray-700">' . wc_price($price) . '</span>';
        } else {
            return '<span class="text-gray-500">' . esc_html__('Price not set', 'productsync-merchant-for-importify') . '</span>';
        }
    }
}

// Helper functions
function importify_get_stock_badge($product) {
    if (!$product->is_in_stock()) {
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800"><i class="fas fa-times-circle mr-1 text-red-500"></i> Out of Stock</span>';
    }
    if ($product->managing_stock()) {
        $stock = $product->get_stock_quantity();
        $threshold = apply_filters('importify_low_stock_threshold', 5);
        if ($stock <= $threshold && $stock > 0) {
            return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800"><i class="fas fa-exclamation-triangle mr-1 text-yellow-500"></i> Low: ' . $stock . '</span>';
        } elseif ($stock > $threshold) {
            return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800"><i class="fas fa-check-circle mr-1 text-green-500"></i> In Stock: ' . $stock . '</span>';
        }
    }
    return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800"><i class="fas fa-check-circle mr-1 text-green-500"></i> In Stock</span>';
}

function importify_get_product_edit_link($product_id) {
    return admin_url('post.php?post=' . $product_id . '&action=edit');
}

function importify_get_order_edit_link($order_id) {
    return admin_url('post.php?post=' . $order_id . '&action=edit');
}

function importify_get_product_thumbnail($product, $size = 'thumbnail') {
    $image = $product->get_image($size, ['class' => 'h-10 w-10 rounded-lg object-cover']);
    if ($image && strpos($image, 'src="') !== false) {
        return $image;
    }
    return '<div class="h-10 w-10 rounded-lg bg-gray-100 flex items-center justify-center text-gray-400"><i class="fas fa-image"></i></div>';
}

function importify_time_ago($timestamp) {
    $current_time = current_time('timestamp');
    $time_diff = $current_time - $timestamp;
    if ($time_diff < 3600) {
        return sprintf(esc_html(_n('%d minute ago', '%d minutes ago', ceil($time_diff / 60), 'productsync-merchant-for-importify')), esc_html(ceil($time_diff / 60)));
    } elseif ($time_diff < 86400) {
        return sprintf(esc_html(_n('%d hour ago', '%d hours ago', ceil($time_diff / 3600), 'productsync-merchant-for-importify')), esc_html(ceil($time_diff / 3600)));
    } else {
        return sprintf(esc_html(_n('%d day ago', '%d days ago', ceil($time_diff / 86400), 'productsync-merchant-for-importify')), esc_html(ceil($time_diff / 86400)));
    }
}
?>


<div class="wrap productsync-merchant-for-importify-insights" style="font-family: 'Inter', sans-serif; background: #F3F4F6; margin: -20px 0 0 -20px; padding: 20px;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Sales & Stock Insights</h1>
            <p class="text-gray-500 mt-1">Monitor your store performance and inventory health</p>
        </div>

        <!-- Summary Cards Row 1 -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            <!-- Out of Stock Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Out of Stock</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1"><?php echo esc_html($insights_data['out_of_stock_count']); ?></p>
                    </div>
                    <div class="h-12 w-12 bg-red-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-box-open text-red-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="#stock-alerts" class="text-sm text-red-600 hover:text-red-800 font-medium">View details <i class="fas fa-arrow-right ml-1"></i></a>
                </div>
            </div>

            <!-- Low Stock Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Low Stock (≤<?php echo esc_html(absint(apply_filters('importify_low_stock_threshold', 5))); ?>)</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1"><?php echo esc_html($insights_data['low_stock_count']); ?></p>
                    </div>
                    <div class="h-12 w-12 bg-yellow-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-yellow-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="#stock-alerts" class="text-sm text-yellow-600 hover:text-yellow-800 font-medium">View details <i class="fas fa-arrow-right ml-1"></i></a>
                </div>
            </div>

            <!-- Products with Sales Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Products with Sales</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1"><?php echo esc_html($insights_data['total_products'] - $insights_data['never_sold_count']); ?></p>
                    </div>
                    <div class="h-12 w-12 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-chart-line text-green-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <span class="text-sm text-gray-500">of <?php echo esc_html($insights_data['total_products']); ?> total products</span>
                </div>
            </div>

            <!-- Order Backlogs Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Order Backlogs</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1"><?php echo esc_html($insights_data['backlog_count']); ?></p>
                    </div>
                    <div class="h-12 w-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-clock text-purple-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="#order-backlogs" class="text-sm text-purple-600 hover:text-purple-800 font-medium">View details <i class="fas fa-arrow-right ml-1"></i></a>
                </div>
            </div>
        </div>

        <!-- Summary Cards Row 2 -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-8">
            <!-- Total Sales Card -->
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-blue-100">Total Sales</p>
                        <p class="text-4xl font-bold mt-1"><?php echo wp_kses_post(wc_price($total_sales_amount)); ?></p>
                    </div>
                    <div class="h-14 w-14 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                        <i class="fas fa-dollar-sign text-2xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <span class="text-blue-100 text-sm">Lifetime revenue</span>
                </div>
            </div>

            <!-- Returns Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Returns by Customers</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1"><?php echo esc_html($returned_count); ?></p>
                    </div>
                    <div class="h-12 w-12 bg-orange-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-undo-alt text-orange-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <span class="text-sm text-gray-500">Products with refunds</span>
                </div>
            </div>
        </div>

        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Left Column -->
            <div class="space-y-8">
                <!-- Stock Alerts Section -->
                <div id="stock-alerts" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <h2 class="text-lg font-semibold text-gray-900 flex items-center">
                            <i class="fas fa-bell text-yellow-500 mr-2"></i> Stock Alerts
                        </h2>
                        <p class="text-sm text-gray-500 mt-1">Products needing attention</p>
                    </div>
                    <div class="divide-y divide-gray-100">
                        <?php if (!empty($insights_data['out_of_stock_ids']) || !empty($insights_data['low_stock_ids'])): ?>
                            <?php foreach ($insights_data['out_of_stock_ids'] as $product_id): 
                                $product = wc_get_product($product_id);
                                if (!$product) continue;
                            ?>
                            <div class="p-4 hover:bg-gray-50 transition-colors">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <?php echo importify_get_product_thumbnail($product); ?>
                                    </div>
                                    <div class="ml-4 flex-1">
                                        <div class="flex items-center justify-between">
                                            <a href="<?php echo esc_url(importify_get_product_edit_link($product_id)); ?>" target="_blank" class="text-sm font-medium text-gray-900 hover:text-blue-600">
                                                <?php echo esc_html($product->get_name()); ?>
                                            </a>
                                            <?php echo importify_get_stock_badge($product); ?>
                                        </div>
                                        <div class="mt-1 flex items-center text-sm text-gray-500">
                                            <i class="fas fa-tag mr-1 text-gray-400"></i>
                                            <?php echo importify_get_product_price_display($product); ?>
                                            <span class="mx-2">•</span>
                                            <i class="fas fa-hashtag mr-1 text-gray-400"></i>
                                            SKU: <?php echo esc_html($product->get_sku() ?: 'N/A'); ?>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <a href="<?php echo esc_url(importify_get_product_edit_link($product_id)); ?>" target="_blank" class="inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none">
                                            <i class="fas fa-edit mr-1"></i> Manage
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php foreach ($insights_data['low_stock_ids'] as $product_id): 
                                $product = wc_get_product($product_id);
                                if (!$product) continue;
                            ?>
                            <div class="p-4 hover:bg-gray-50 transition-colors">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <?php echo importify_get_product_thumbnail($product); ?>
                                    </div>
                                    <div class="ml-4 flex-1">
                                        <div class="flex items-center justify-between">
                                            <a href="<?php echo esc_url(importify_get_product_edit_link($product_id)); ?>" target="_blank" class="text-sm font-medium text-gray-900 hover:text-blue-600">
                                                <?php echo esc_html($product->get_name()); ?>
                                            </a>
                                            <?php echo importify_get_stock_badge($product); ?>
                                        </div>
                                        <div class="mt-1 flex items-center text-sm text-gray-500">
                                            <i class="fas fa-tag mr-1 text-gray-400"></i>
                                            <?php echo importify_get_product_price_display($product); ?>
                                            <span class="mx-2">•</span>
                                            <i class="fas fa-hashtag mr-1 text-gray-400"></i>
                                            SKU: <?php echo esc_html($product->get_sku() ?: 'N/A'); ?>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <a href="<?php echo esc_url(importify_get_product_edit_link($product_id)); ?>" target="_blank" class="inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                            <i class="fas fa-truck mr-1"></i> Restock
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php
                            $stock_total_pages = max($insights_data['out_of_stock_total_pages'], $insights_data['low_stock_total_pages']);
                            echo importify_pagination_links(admin_url('admin.php?page=productsync-merchant-for-importify-insights'), $insights_data['out_of_stock_page'], $stock_total_pages, 'stock_page');
                            ?>
                        <?php else: ?>
                            <div class="p-8 text-center text-gray-500">
                                <i class="fas fa-check-circle text-green-500 text-4xl mb-3 block"></i>
                                <p>No stock alerts at the moment. All products have healthy inventory levels!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Order Backlogs Section -->
                <div id="order-backlogs" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <h2 class="text-lg font-semibold text-gray-900 flex items-center">
                            <i class="fas fa-hourglass-half text-purple-500 mr-2"></i> Order Backlogs
                        </h2>
                        <p class="text-sm text-gray-500 mt-1">Paid but not completed for over 1 day</p>
                    </div>
                    <div>
                        <?php if (!empty($insights_data['backlog_orders'])): ?>
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paid</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-100">
                                    <?php foreach ($insights_data['backlog_orders'] as $order): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <a href="<?php echo esc_url(importify_get_order_edit_link($order->get_id())); ?>" target="_blank" class="text-sm font-medium text-blue-600 hover:text-blue-800">
                                                #<?php echo esc_html($order->get_order_number()); ?>
                                            </a>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo esc_html($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            <?php echo wc_price($order->get_total()); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $order->get_status() == 'processing' ? 'bg-blue-100 text-blue-800' : ($order->get_status() == 'on-hold' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800'); ?>">
                                                <?php echo esc_html(wc_get_order_status_name($order->get_status())); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo importify_time_ago($order->get_date_paid()->getTimestamp()); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <a href="<?php echo esc_url(importify_get_order_edit_link($order->get_id())); ?>" target="_blank" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-cog"></i> Process
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php
                            if ($insights_data['backlog_total_pages'] > 1) {
                                echo importify_pagination_links(admin_url('admin.php?page=productsync-merchant-for-importify-insights'), $insights_data['backlog_page'], $insights_data['backlog_total_pages'], 'order_page');
                            }
                            ?>
                        <?php else: ?>
                            <div class="p-8 text-center text-gray-500">
                                <i class="fas fa-check-circle text-green-500 text-4xl mb-3 block"></i>
                                <p>No order backlogs! All orders are up to date.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="space-y-8">
                <!-- Best Sellers Section -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <h2 class="text-lg font-semibold text-gray-900 flex items-center">
                            <i class="fas fa-trophy text-yellow-500 mr-2"></i> Best Sellers
                        </h2>
                        <p class="text-sm text-gray-500 mt-1">Top performing products by sales volume</p>
                    </div>
                    <div class="divide-y divide-gray-100">
                        <?php if (!empty($insights_data['best_sellers'])): ?>
                            <?php $rank = 1; foreach ($insights_data['best_sellers'] as $product): ?>
                            <div class="p-4 hover:bg-gray-50 transition-colors">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 w-8 text-center">
                                        <?php if ($rank <= 3): ?>
                                            <div class="h-8 w-8 rounded-full bg-yellow-100 text-yellow-700 flex items-center justify-center font-bold text-sm">
                                                <?php echo $rank; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-gray-400 text-sm">#<?php echo $rank; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ml-3 flex-shrink-0">
                                        <?php echo importify_get_product_thumbnail($product); ?>
                                    </div>
                                    <div class="ml-4 flex-1">
                                        <div class="flex items-center justify-between">
                                            <a href="<?php echo esc_url(importify_get_product_edit_link($product->get_id())); ?>" target="_blank" class="text-sm font-medium text-gray-900 hover:text-blue-600">
                                                <?php echo esc_html($product->get_name()); ?>
                                            </a>
                                            <?php echo importify_get_stock_badge($product); ?>
                                        </div>
                                        <div class="mt-1 flex items-center text-sm text-gray-500">
                                            <i class="fas fa-chart-simple mr-1 text-gray-400"></i>
                                            <?php printf(esc_html(_n('%d sale', '%d sales', $product->get_total_sales(), 'productsync-merchant-for-importify')), esc_html($product->get_total_sales())); ?>
                                            <span class="mx-2">•</span>
                                            <i class="fas fa-tag mr-1 text-gray-400"></i>
                                            <?php echo importify_get_product_price_display($product); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php $rank++; endforeach; ?>
                            <?php
                            if ($insights_data['best_sellers_total_pages'] > 1) {
                                echo importify_pagination_links(admin_url('admin.php?page=productsync-merchant-for-importify-insights'), $insights_data['best_sellers_page'], $insights_data['best_sellers_total_pages'], 'best_page');
                            }
                            ?>
                            <div class="px-4 py-3 bg-gray-50 border-t border-gray-100">
                                <a href="<?php echo esc_url(admin_url('admin.php?page=wc-reports&tab=orders&report=sales_by_product')); ?>" class="text-sm text-blue-600 hover:text-blue-800 font-medium flex items-center">
                                    View detailed sales report <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="p-8 text-center text-gray-500">
                                <i class="fas fa-chart-line text-gray-400 text-4xl mb-3 block"></i>
                                <p>No sales data available yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Never Sold Products Section -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <h2 class="text-lg font-semibold text-gray-900 flex items-center">
                            <i class="fas fa-database text-gray-500 mr-2"></i> Never Sold Products
                        </h2>
                        <p class="text-sm text-gray-500 mt-1"><?php echo sprintf(esc_html__('(%d total products without sales)', 'productsync-merchant-for-importify'), $insights_data['never_sold_count']); ?></p>
                    </div>
                    <div class="divide-y divide-gray-100">
                        <?php if (!empty($insights_data['never_sold'])): ?>
                            <?php foreach ($insights_data['never_sold'] as $product): ?>
                            <div class="p-4 hover:bg-gray-50 transition-colors">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <?php echo importify_get_product_thumbnail($product); ?>
                                    </div>
                                    <div class="ml-4 flex-1">
                                        <div class="flex items-center justify-between">
                                            <a href="<?php echo esc_url(importify_get_product_edit_link($product->get_id())); ?>" target="_blank" class="text-sm font-medium text-gray-900 hover:text-blue-600">
                                                <?php echo esc_html($product->get_name()); ?>
                                            </a>
                                            <?php echo importify_get_stock_badge($product); ?>
                                        </div>
                                        <div class="mt-1 flex items-center text-sm text-gray-500">
                                            <?php if ($product->get_date_created()): ?>
                                                <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>
                                                <?php printf(esc_html__('Added %s', 'productsync-merchant-for-importify'), esc_html(human_time_diff($product->get_date_created()->getTimestamp(), current_time('timestamp')) . ' ' . esc_html__('ago', 'productsync-merchant-for-importify'))); ?>
                                                <span class="mx-2">•</span>
                                            <?php endif; ?>
                                            <i class="fas fa-tag mr-1 text-gray-400"></i>
                                            <?php echo importify_get_product_price_display($product); ?>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <a href="<?php echo esc_url(get_permalink($product->get_id())); ?>" target="_blank" class="inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                            <i class="fas fa-eye mr-1"></i> View
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php
                            if ($insights_data['never_sold_total_pages'] > 1) {
                                echo importify_pagination_links(admin_url('admin.php?page=productsync-merchant-for-importify-insights'), $insights_data['never_sold_page'], $insights_data['never_sold_total_pages'], 'never_page');
                            }
                            ?>
                            <?php if ($insights_data['never_sold_count'] > 10): ?>
                                <div class="px-4 py-3 bg-gray-50 border-t border-gray-100">
                                    <a href="<?php echo esc_url(admin_url('edit.php?post_type=product')); ?>" class="text-sm text-blue-600 hover:text-blue-800 font-medium flex items-center">
                                        View all products <i class="fas fa-arrow-right ml-1"></i>
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="p-8 text-center text-gray-500">
                                <i class="fas fa-check-circle text-green-500 text-4xl mb-3 block"></i>
                                <p>All products have been sold at least once. Excellent!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Stats -->
        <div class="mt-8 bg-white rounded-xl shadow-sm border border-gray-200 px-6 py-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center space-x-4 text-sm text-gray-500">
                    <div class="flex items-center">
                        <i class="fas fa-sync-alt mr-2 text-gray-400"></i>
                        Last updated: <?php echo esc_html(current_time('F j, Y g:i a')); ?>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-boxes mr-2 text-gray-400"></i>
                        Total products: <?php echo esc_html($insights_data['total_products']); ?>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-chart-line mr-2 text-gray-400"></i>
                        Products with sales: <?php echo esc_html($insights_data['total_products'] - $insights_data['never_sold_count']); ?>
                    </div>
                </div>
                <div>
                    <button onclick="location.reload();" class="inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        <i class="fas fa-refresh mr-1"></i> Refresh Data
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>