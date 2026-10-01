<?php
/**
 * AJAX Handlers for Browse & Import Operations
 * Handles all AJAX requests from the browse page
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Merchant_AJAX_Handlers {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function init() {
        self::get_instance();
    }

    private function __construct() {
        $this->register_handlers();
    }

    private function register_handlers() {
        // Fetch products
        add_action('wp_ajax_importify_merchant_fetch_products', array($this, 'fetch_products'));

        // Fetch filter options
        add_action('wp_ajax_importify_merchant_fetch_categories', array($this, 'fetch_categories'));
        add_action('wp_ajax_importify_merchant_fetch_collections', array($this, 'fetch_collections'));
        add_action('wp_ajax_importify_merchant_fetch_brands', array($this, 'fetch_brands'));

        // Filter products
        add_action('wp_ajax_importify_merchant_filter_products', array($this, 'filter_products'));

        // Sort products
        add_action('wp_ajax_importify_merchant_sort_products', array($this, 'sort_products'));

        // Import products
        add_action('wp_ajax_importify_merchant_import_products', array($this, 'import_products'));
        // Batch import - processes products in small chunks to avoid timeout
        add_action('wp_ajax_importify_merchant_import_batch', array($this, 'import_batch'));
        // Run a test import from admin (accepts JSON payload)
        add_action('wp_ajax_importify_merchant_run_test_import', array($this, 'run_test_import'));

        // Detect changes
        add_action('wp_ajax_importify_merchant_detect_changes', array($this, 'detect_changes'));

        // Sync products
        add_action('wp_ajax_importify_merchant_sync_products', array($this, 'sync_products'));

        // Add admin test import page
        add_action('admin_menu', array($this, 'add_test_import_page'));
    }

    /**
     * Resolve a product's base import price from regular prices only.
     */
    private function get_base_regular_price($product) {
        $wc_data = is_array($product) ? ($product['woocommerce'] ?? array()) : array();
        $meta_data = is_array($product) ? ($product['importify_meta'] ?? array()) : array();

        $regular = floatval($wc_data['regular_price'] ?? 0);
        if ($regular > 0) {
            return $regular;
        }

        if (!empty($wc_data['variants']) && is_array($wc_data['variants'])) {
            $variant_regular_prices = array();
            foreach ($wc_data['variants'] as $variant) {
                $variant_regular = floatval($variant['regular_price'] ?? 0);
                $variant_price = floatval($variant['price'] ?? 0);
                $candidate = $variant_regular > 0 ? $variant_regular : $variant_price;
                if ($candidate > 0) {
                    $variant_regular_prices[] = $candidate;
                }
            }

            if (!empty($variant_regular_prices)) {
                sort($variant_regular_prices);
                return floatval($variant_regular_prices[0]);
            }
        }

        $meta_base = floatval($meta_data['pricing_info']['base_price'] ?? 0);
        if ($meta_base > 0) {
            return $meta_base;
        }

        return 0;
    }

    private function apply_custom_stock_override($product, $stock_data) {
        if (!is_array($product) || !is_array($stock_data)) {
            return $product;
        }

        $wc_data = $product['woocommerce'] ?? array();
        $sku = $wc_data['sku'] ?? '';
        if ($sku === '' || !array_key_exists($sku, $stock_data)) {
            return $product;
        }

        $quantity = max(0, intval($stock_data[$sku]));
        $product['woocommerce']['stock_quantity'] = $quantity;
        $product['woocommerce']['manage_stock'] = true;
        $product['woocommerce']['stock_status'] = $quantity > 0 ? 'instock' : 'outofstock';

        $stock = $product['woocommerce']['stock'] ?? array();
        if (!is_array($stock)) {
            $stock = array();
        }
        $product['woocommerce']['stock'] = array_merge($stock, array(
            'quantity' => $quantity,
            'manage_stock' => true,
            'stock_status' => $quantity > 0 ? 'instock' : 'outofstock',
        ));

        $variants = $product['woocommerce']['variants'] ?? array();
        if (is_array($variants) && !empty($variants)) {
            $variant_count = count($variants);
            $base_quantity = intdiv($quantity, $variant_count);
            $remainder = $quantity % $variant_count;

            foreach ($variants as $index => $variant) {
                $variant_quantity = $base_quantity + ($index < $remainder ? 1 : 0);
                $variants[$index]['stock_quantity'] = $variant_quantity;
                $variants[$index]['inventory_quantity'] = $variant_quantity;
                $variants[$index]['manage_stock'] = true;

                $variant_stock = $variant['stock'] ?? array();
                if (!is_array($variant_stock)) {
                    $variant_stock = array();
                }
                $variants[$index]['stock'] = array_merge($variant_stock, array(
                    'quantity' => $variant_quantity,
                    'manage_stock' => true,
                    'stock_status' => $variant_quantity > 0 ? 'instock' : 'outofstock',
                ));
            }

            $product['woocommerce']['variants'] = $variants;
        }

        return $product;
    }

    /**
     * Add a small admin page to run test imports
     */
    public function add_test_import_page() {
        add_management_page(
            esc_html__('Importify Test Import', 'productsync-merchant-for-importify'),
            esc_html__('Importify Test Import', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'importify-test-import',
            array($this, 'render_test_import_page')
        );
    }

    /**
     * Render admin test import page
     */
    public function render_test_import_page() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }
        $nonce = wp_create_nonce('importify_merchant_nonce');
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('Importify - Run Test Import', 'productsync-merchant-for-importify'); ?></h1>
            <p><?php echo esc_html__('Paste a supplier product JSON (single product) and click Run to import it for testing.', 'productsync-merchant-for-importify'); ?></p>
            <textarea id="importify_test_json" rows="15" cols="100" style="width:100%;"></textarea>
            <p><button id="importify_run_test" class="button button-primary"><?php echo esc_html__('Run Import', 'productsync-merchant-for-importify'); ?></button></p>
            <pre id="importify_test_output" style="background:#fff; border:1px solid #ccc; padding:10px; white-space:pre-wrap;"></pre>
        </div>
        <?php
    }

    /**
     * Fetch products from supplier API with enhanced JSON
     */
    public function fetch_products() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        // Support both old single supplier and new multi-supplier modes
        $supplier_id = isset($_POST['supplier_id']) ? trim(sanitize_text_field($_POST['supplier_id'])) : '';
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = isset($_POST['per_page']) ? intval($_POST['per_page']) : 20;
        $currency = isset($_POST['currency']) ? sanitize_text_field($_POST['currency']) : '';

        // Handle marketplace products - delegate to marketplace handler
        if (strtolower($supplier_id) === 'marketplace') {
            // First check if merchant's own account is deactivated
            $merchant_status = importify_check_merchant_account_status();
            if ($merchant_status && isset($merchant_status['deactivated']) && $merchant_status['deactivated']) {
                wp_send_json_success([
                    'products' => [],
                    'page' => $page,
                    'total' => 0,
                    'is_marketplace' => true,
                    'account_deactivated' => true,
                    'deactivation_messages' => ['merchant' => $merchant_status['message'] ?? 'Your account has been deactivated.'],
                    'available_currencies' => []
                ]);
                return;
            }

            $result = importify_fetch_marketplace_products($page, $per_page, $currency);

            if (!$result['success']) {
                // Check if the error is account-related
                $error_message = $result['error'] ?? 'Failed to fetch marketplace products';
                if (stripos($error_message, 'deactivated') !== false ||
                    stripos($error_message, 'expired') !== false ||
                    stripos($error_message, 'cancelled') !== false) {
                    wp_send_json_success([
                        'products' => [],
                        'page' => $page,
                        'total' => 0,
                        'is_marketplace' => true,
                        'account_deactivated' => true,
                        'deactivation_messages' => ['marketplace' => $error_message],
                        'available_currencies' => []
                    ]);
                    return;
                }
                wp_send_json_error($error_message);
            }

            $products = $result['products'] ?? [];

            // Add _supplier_id and _supplier_name to top level for JS compatibility
            // Django stores these directly in importify_meta, not in a nested supplier_info object
            foreach ($products as &$product) {
                $importify_meta = $product['importify_meta'] ?? [];
                $product['_supplier_id'] = $importify_meta['supplier_id'] ?? 'marketplace';
                $product['_supplier_name'] = $importify_meta['supplier_name'] ?? 'Unknown Supplier';
                // Extract platform from supplier data in the product
                $supplier_info = $importify_meta['supplier_info'] ?? [];
                $product['_platform'] = $supplier_info['platform'] ?? 'unknown';
            }
            unset($product); // Break reference

            wp_send_json_success([
                'products' => $products,
                'page' => $page,
                'total' => $result['total_products'] ?? count($products),
                'products_found' => count($products),
                'is_marketplace' => true,
                'available_currencies' => $result['filters']['available_currencies'] ?? [],
                'suppliers_checked' => 1,
                'suppliers_with_products' => count($products) > 0 ? 1 : 0
            ]);
            return;
        }

        // Ensure table exists
        Importify_Merchant_Settings::create_suppliers_table();

        $all_products = [];
        $filters = [
            'categories' => [],
            'brands' => [],
            'collections' => []
        ];

        // If specific supplier requested, fetch from that one
        if (!empty($supplier_id)) {
            $supplier = Importify_Merchant_Settings::get_supplier_by_id($supplier_id);
            if (!$supplier) {
                wp_send_json_error(esc_html__('Supplier not found', 'productsync-merchant-for-importify'));
            }
            $suppliers = [$supplier];
        } else {
            // Fetch from all suppliers
            $suppliers = Importify_Merchant_Settings::get_all_suppliers();
        }

        if (empty($suppliers)) {
            wp_send_json_success([
                'products' => [],
                'filters' => $filters,
                'count' => 0,
                'message' => esc_html__('No suppliers configured. Please add a supplier in settings.', 'productsync-merchant-for-importify')
            ]);
        }

        error_log('Importify: Starting product fetch from ' . count($suppliers) . ' supplier(s)');

        $deactivated_suppliers = array();
        $deactivation_messages = array();
        $supplier_errors = array();

        // Fetch products from each supplier
        foreach ($suppliers as $supplier) {
            $raw_endpoint = trim((string) $supplier->api_endpoint);
            $request_endpoint = $raw_endpoint;

            // Keep explicit .json endpoints intact; otherwise normalize API base URLs.
            if (!preg_match('/\.json($|\?)/i', $request_endpoint)) {
                $request_endpoint = trailingslashit($request_endpoint);
            }

            error_log('Importify: Fetching from supplier: ' . $supplier->supplier_id . ' at ' . $request_endpoint);

            $response = wp_remote_get(
                $request_endpoint,
                [
                    'headers' => [
                        'Authorization' => 'Token ' . $supplier->merchant_api_token,
                        'Content-Type' => 'application/json'
                    ],
                    'timeout' => 30
                ]
            );

            if (is_wp_error($response)) {
                $error_message = $response->get_error_message();
                error_log('Importify: API error for supplier ' . $supplier->supplier_id . ': ' . $error_message);
                $supplier_errors[$supplier->supplier_id] = 'Request failed: ' . $error_message;
                continue;
            }

            $status_code = wp_remote_retrieve_response_code($response);

            // Check for account deactivation (401 or 403 errors)
            if ($status_code === 401 || $status_code === 403) {
                $body = json_decode(wp_remote_retrieve_body($response), true);
                $error_message = isset($body['error']) ? $body['error'] : (isset($body['detail']) ? $body['detail'] : '');

                // Check if this is a deactivation-related error
                if (stripos($error_message, 'deactivated') !== false ||
                    stripos($error_message, 'expired') !== false ||
                    stripos($error_message, 'cancelled') !== false ||
                    stripos($error_message, 'canceled') !== false ||
                    stripos($error_message, 'subscription') !== false) {

                    error_log('Importify: Account deactivated for supplier ' . $supplier->supplier_id . ': ' . $error_message);
                    $deactivated_suppliers[] = $supplier->supplier_id;
                    $deactivation_messages[$supplier->supplier_id] = $error_message;
                    continue;
                }

                error_log('Importify: HTTP ' . $status_code . ' from supplier ' . $supplier->supplier_id . ' at ' . $request_endpoint);
                $supplier_errors[$supplier->supplier_id] = 'HTTP ' . $status_code . ' response from supplier endpoint.';
                continue;
            }

            if ($status_code !== 200) {
                error_log('Importify: HTTP ' . $status_code . ' from supplier ' . $supplier->supplier_id . ' at ' . $request_endpoint);
                $supplier_errors[$supplier->supplier_id] = 'HTTP ' . $status_code . ' response from supplier endpoint.';
                continue;
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);

            if (!is_array($body)) {
                error_log('Importify: Invalid JSON response from supplier ' . $supplier->supplier_id);
                $supplier_errors[$supplier->supplier_id] = 'Invalid JSON response received from supplier endpoint.';
                continue;
            }

            // Handle both "results" and "products" keys from API
            $products_list = isset($body['results']) ? $body['results'] : (isset($body['products']) ? $body['products'] : array());

            if (!is_array($products_list) || empty($products_list)) {
                error_log('Importify: No products in response from supplier ' . $supplier->supplier_id);
                $supplier_errors[$supplier->supplier_id] = 'Supplier responded successfully but returned no products.';
                continue;
            }

            error_log('Importify: Processing ' . count($products_list) . ' products from supplier ' . $supplier->supplier_id);

            // Extract platform from supplier object in API response
            $platform = 'unknown';
            if (isset($body['supplier']['platform'])) {
                $platform = strtolower($body['supplier']['platform']);
            }

            $seen_supplier_products = array();

            // Process products and add supplier info
            foreach ($products_list as $product_data) {
                $wc_data = isset($product_data['woocommerce']) && is_array($product_data['woocommerce'])
                    ? $product_data['woocommerce']
                    : array();

                // Some variable products may have empty parent SKU. Fallback to stable IDs instead of dropping them.
                $sku = isset($wc_data['sku']) ? trim((string) $wc_data['sku']) : '';
                if ($sku === '') {
                    $fallback_sku = '';
                    if (isset($product_data['importify_meta']['external_product_id'])) {
                        $fallback_sku = trim((string) $product_data['importify_meta']['external_product_id']);
                    }
                    if ($fallback_sku === '' && isset($wc_data['id'])) {
                        $fallback_sku = 'wc-' . trim((string) $wc_data['id']);
                    }
                    if ($fallback_sku !== '') {
                        $sku = $fallback_sku;
                        $product_data['woocommerce']['sku'] = $sku;
                    }
                }

                if ($sku === '') {
                    error_log('Importify: Skipping product without SKU/fallback ID from supplier ' . $supplier->supplier_id);
                }

                if ($sku === '') {
                    continue;
                }

                $dedupe_key = strtolower($supplier->supplier_id . '::' . $sku);
                if (isset($seen_supplier_products[$dedupe_key])) {
                    error_log('Importify: Skipping duplicate SKU from supplier ' . $supplier->supplier_id . ': ' . $sku);
                    continue;
                }
                $seen_supplier_products[$dedupe_key] = true;

                // Add supplier information from the merchant's database
                $product_data['_supplier_id'] = $supplier->supplier_id;
                $product_data['_supplier_name'] = $supplier->supplier_name;
                $product_data['_platform'] = $platform;

                $all_products[] = $product_data;

                // Collect filter values
                if (isset($product_data['importify_meta']['filtering_metadata']['category'])) {
                    $cat = $product_data['importify_meta']['filtering_metadata']['category'];
                    if (!in_array($cat, $filters['categories'])) {
                        $filters['categories'][] = $cat;
                    }
                }

                if (isset($product_data['importify_meta']['filtering_metadata']['brand'])) {
                    $brand = $product_data['importify_meta']['filtering_metadata']['brand'];
                    if ($brand && !in_array($brand, $filters['brands'])) {
                        $filters['brands'][] = $brand;
                    }
                }

                if (isset($product_data['importify_meta']['filtering_metadata']['collection'])) {
                    $collection = $product_data['importify_meta']['filtering_metadata']['collection'];
                    if ($collection && !in_array($collection, $filters['collections'])) {
                        $filters['collections'][] = $collection;
                    }
                }
            }
        }

        error_log('Importify: Fetch complete - returning ' . count($all_products) . ' products');

        // Check if all suppliers had deactivated accounts
        $all_deactivated = (count($deactivated_suppliers) === count($suppliers) && count($suppliers) > 0);
        $some_deactivated = count($deactivated_suppliers) > 0;

        // Count suppliers that actually returned products (not just suppliers without errors)
        $suppliers_with_products = 0;
        foreach ($suppliers as $supplier) {
            $supplier_had_error = isset($supplier_errors[$supplier->supplier_id]);
            $supplier_was_deactivated = in_array($supplier->supplier_id, $deactivated_suppliers);

            // Count as "with products" only if no errors and not deactivated
            // (actual product count is validated by checking if products were added to $all_products)
            if (!$supplier_had_error && !$supplier_was_deactivated) {
                $suppliers_with_products++;
            }
        }

        wp_send_json_success([
            'products' => $all_products,
            'filters' => $filters,
            'count' => count($all_products),
            'suppliers_checked' => count($suppliers),
            'suppliers_with_products' => $suppliers_with_products,
            'products_found' => count($all_products),
            'supplier_errors' => $supplier_errors,
            'account_deactivated' => $all_deactivated,
            'some_deactivated' => $some_deactivated,
            'deactivated_suppliers' => $deactivated_suppliers,
            'deactivation_messages' => $deactivation_messages
        ]);
    }

    /**
     * Process enhanced JSON structure from supplier API
     */
    private function process_enhanced_json($data) {
        $product = array();

        // Extract from woocommerce section
        if (isset($data['woocommerce'])) {
            $wc = $data['woocommerce'];
            $product['id'] = $wc['id'] ?? '';
            $product['sku'] = $wc['sku'] ?? '';
            $product['name'] = $wc['name'] ?? '';
            $product['description'] = $wc['description'] ?? '';

            // Get price from pricing section or regular_price
            if (isset($wc['pricing']['original_price'])) {
                $product['original_price'] = $wc['pricing']['original_price'];
            } else {
                $product['original_price'] = $wc['regular_price'] ?? 0;
            }

            // Get currency from meta or pricing
            $product['currency'] = 'USD';
            if (isset($wc['pricing']['currency'])) {
                $product['currency'] = $wc['pricing']['currency'];
            } elseif ($wc['meta_data'] && $currency = $this->get_meta_value($wc['meta_data'], '_supplier_currency')) {
                $product['currency'] = $currency;
            }

            $product['stock_quantity'] = $wc['stock_quantity'] ?? 0;
            $product['images'] = $wc['images'] ?? array();
            $product['categories'] = $wc['categories'] ?? array();
        }

        // Extract from importify_meta section
        if (isset($data['importify_meta'])) {
            $meta = $data['importify_meta'];
            // Direct access - no nested 'supplier' object
            $product['supplier_id'] = $meta['supplier_id'] ?? '';
            $product['supplier_name'] = $meta['supplier_name'] ?? '';
            $product['supplier_product_id'] = $meta['supplier_product_id'] ?? '';


            // Filtering metadata
            if (isset($meta['filtering_metadata'])) {
                $filter_meta = $meta['filtering_metadata'];
                $product['category'] = $filter_meta['category'] ?? '';
                $product['brand'] = $filter_meta['brand'] ?? '';
                $product['collection'] = $filter_meta['collection'] ?? '';
                $product['searchable_text'] = $filter_meta['searchable_text'] ?? '';
            }

            // Sync tracking for change detection
            if (isset($meta['sync_tracking'])) {
                $tracking = $meta['sync_tracking'];
                $product['product_hash'] = $tracking['product_hash'] ?? '';
                $product['price_hash'] = $tracking['price_hash'] ?? '';
                $product['stock_hash'] = $tracking['stock_hash'] ?? '';
            }
        }

        return !empty($product['sku']) ? $product : null;
    }

    /**
     * Helper: Get meta value by key
     */
    private function get_meta_value($meta_data, $key) {
        if (!is_array($meta_data)) {
            return null;
        }

        foreach ($meta_data as $meta) {
            if (isset($meta['key']) && $meta['key'] === $key && isset($meta['value'])) {
                return $meta['value'];
            }
        }

        return null;
    }

    /**
     * Fetch categories for filter dropdown
     */
    public function fetch_categories() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        // For now, return empty - populated during fetch_products
        wp_send_json_success(array('categories' => array()));
    }

    /**
     * Fetch collections for filter dropdown
     */
    public function fetch_collections() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        // For now, return empty - populated during fetch_products
        wp_send_json_success(array('collections' => array()));
    }

    /**
     * Fetch brands for filter dropdown
     */
    public function fetch_brands() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        // For now, return empty - populated during fetch_products
        wp_send_json_success(array('brands' => array()));
    }

    /**
     * Filter products by category, brand, collection, search
     */
    public function filter_products() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        $products_json = isset($_POST['products']) && is_string($_POST['products']) ? wp_unslash($_POST['products']) : '';
        $products = $products_json !== '' ? json_decode($products_json, true) : array();
        $products = is_array($products) ? importify_sanitize_product_data($products) : array();
        $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
        $brand = isset($_POST['brand']) ? sanitize_text_field($_POST['brand']) : '';
        $collection = isset($_POST['collection']) ? sanitize_text_field($_POST['collection']) : '';
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';

        $filtered = $products;

        if ($category) {
            $filtered = array_filter($filtered, function($p) use ($category) {
                return isset($p['category']) && stripos($p['category'], $category) !== false;
            });
        }

        if ($brand) {
            $filtered = array_filter($filtered, function($p) use ($brand) {
                return isset($p['brand']) && stripos($p['brand'], $brand) !== false;
            });
        }

        if ($collection) {
            $filtered = array_filter($filtered, function($p) use ($collection) {
                return isset($p['collection']) && stripos($p['collection'], $collection) !== false;
            });
        }

        if ($search) {
            $filtered = array_filter($filtered, function($p) use ($search) {
                return isset($p['name']) && stripos($p['name'], $search) !== false ||
                       isset($p['sku']) && stripos($p['sku'], $search) !== false ||
                       isset($p['searchable_text']) && stripos($p['searchable_text'], $search) !== false;
            });
        }

        wp_send_json_success(array('products' => array_values($filtered)));
    }

    /**
     * Sort products
     */
    public function sort_products() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        $products_json = isset($_POST['products']) && is_string($_POST['products']) ? wp_unslash($_POST['products']) : '';
        $products = $products_json !== '' ? json_decode($products_json, true) : array();
        $sort_by = isset($_POST['sort_by']) ? sanitize_text_field($_POST['sort_by']) : 'name';
        $order = isset($_POST['order']) ? sanitize_text_field($_POST['order']) : 'asc';

        usort($products, function($a, $b) use ($sort_by, $order) {
            $val_a = isset($a[$sort_by]) ? $a[$sort_by] : '';
            $val_b = isset($b[$sort_by]) ? $b[$sort_by] : '';

            if (is_numeric($val_a) && is_numeric($val_b)) {
                $cmp = floatval($val_a) - floatval($val_b);
            } else {
                $cmp = strcmp(strval($val_a), strval($val_b));
            }

            return $order === 'asc' ? $cmp : -$cmp;
        });

        wp_send_json_success(array('products' => $products));
    }

    /**
     * Import multiple products
     */
    public function import_products() {
        error_log('Importify: import_products() AJAX handler called');

        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $products = isset($_POST['products']) ? $_POST['products'] : array();
        $products = is_array($products) ? array_map('wp_unslash', $products) : array();
        $products = array_map(function ($product_json) {
            $product = is_string($product_json) && $product_json !== '' ? json_decode($product_json, true) : null;
            return is_array($product) ? importify_sanitize_product_data($product) : null;
        }, $products);
        $products = array_filter($products, 'is_array');
        $markup_type = isset($_POST['markup_type']) ? sanitize_text_field($_POST['markup_type']) : 'none';
        $markup_value = isset($_POST['markup_value']) ? floatval($_POST['markup_value']) : 0;
        $publish = isset($_POST['publish']) ? intval($_POST['publish']) : 0;
        $stock_handling = isset($_POST['stock_handling']) ? sanitize_text_field($_POST['stock_handling']) : 'keep-supplier';
        $stock_data = isset($_POST['stock_data']) ? $_POST['stock_data'] : array();
        $include_seo = isset($_POST['include_seo']) && $_POST['include_seo'] === '1';

        error_log('Importify: Import params - products: ' . count($products) . ', markup: ' . $markup_type . ' ' . $markup_value . ', SEO: ' . ($include_seo ? 'yes' : 'no'));

        if (!is_array($products) || empty($products)) {
            wp_send_json_error(esc_html__('No products to import', 'productsync-merchant-for-importify'));
        }

        // Include the product importer class
        if (!class_exists('Importify_Merchant_Product_Importer')) {
            require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-product-importer.php';
        }

        $imported = 0;
        $failed = 0;
        $errors = array();

        error_log('Importify: Starting product import loop for ' . count($products) . ' products');

        foreach ($products as $idx => $product_json) {
            error_log('Importify: Processing product ' . ($idx + 1) . ' of ' . count($products));

            try {
                // Remove WordPress slashes from the JSON string
                $product_json = wp_unslash($product_json);

                // Decode product JSON
                $product = is_string($product_json) ? json_decode($product_json, true) : $product_json;
                $product = is_array($product) ? importify_sanitize_product_data($product) : $product;

                error_log('Importify: Product type: ' . gettype($product_json) . ', decoded type: ' . gettype($product));

                if (is_string($product_json) && json_last_error() !== JSON_ERROR_NONE) {
                    error_log('Importify: JSON decode error: ' . json_last_error_msg());
                    $failed++;
                    $errors[] = 'JSON decode error for product ' . ($idx + 1);
                    continue;
                }

                if (!is_array($product)) {
                    error_log('Importify: Product ' . ($idx + 1) . ' is not an array');
                    $failed++;
                    continue;
                }

                // Extract product data
                $wc_data = $product['woocommerce'] ?? array();
                $meta_data = $product['importify_meta'] ?? array();
                $product_name = $wc_data['title'] ?? $wc_data['name'] ?? 'Unknown';

                // Get base price
                $base_price = $this->get_base_regular_price($product);
                $final_price = $base_price;

                // Calculate markup/discount
                $markup_percentage = 0;
                $discount_percentage = 0;

                if ($markup_type === 'add' && $markup_value > 0) {
                    $final_price = $base_price * (1 + ($markup_value / 100));
                    $markup_percentage = $markup_value;
                } elseif ($markup_type === 'discount' && $markup_value > 0) {
                    $final_price = $base_price * (1 - ($markup_value / 100));
                    $discount_percentage = $markup_value;
                }

                // Apply custom stock to every stock field consumed by the WooCommerce REST mapper.
                if ($stock_handling === 'edit-bulk') {
                    $product = $this->apply_custom_stock_override($product, $stock_data);
                }

                // Add supplier_id to meta if not present
                if (empty($product['importify_meta']['supplier_id'])) {
                    $product['importify_meta']['supplier_id'] = $supplier_id;
                }

                // Import using the REST API-based importer
                $result = Importify_Merchant_Product_Importer::import_product(
                    $product,
                    $final_price,
                    $markup_percentage,
                    $discount_percentage,
                    true, // enable_stock_sync
                    (bool)$publish
                );

                if ($result['success']) {
                    $imported++;
                    $product_id = $result['product_id'];
                    error_log('Importify: Successfully imported product ' . $product_name . ' (ID: ' . $product_id . ')');

                    // Save SEO data if enabled
                    if ($include_seo && $product_id) {
                        // Include SEO manager if not loaded
                        if (!class_exists('Importify_SEO_Manager')) {
                            require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-seo-manager.php';
                        }

                        // Extract SEO data from supplier's woocommerce data
                        $seo_product_title = $wc_data['seo_product_title'] ?? '';
                        $seo_description = $wc_data['seo_description'] ?? '';
                        $seo_image_url = $wc_data['seo_image_url'] ?? '';
                        $seo_keyword = $wc_data['seo_keyword'] ?? '';

                        // Generate fallback SEO data if empty
                        if (empty($seo_description)) {
                            $product_desc = $wc_data['description'] ?? $wc_data['short_description'] ?? '';
                            if (!empty($product_desc)) {
                                $seo_description = wp_strip_all_tags($product_desc);
                                $seo_description = preg_replace('/\s+/', ' ', $seo_description);
                                $seo_description = trim($seo_description);
                                if (strlen($seo_description) > 160) {
                                    $seo_description = substr($seo_description, 0, strrpos(substr($seo_description, 0, 160), ' ')) ?: substr($seo_description, 0, 160);
                                }
                            }
                        }

                        if (empty($seo_image_url)) {
                            $images = $wc_data['images'] ?? [];
                            if (!empty($images)) {
                                $seo_image_url = is_array($images[0]) ? ($images[0]['src'] ?? $images[0]['url'] ?? '') : $images[0];
                            }
                        }

                        if (empty($seo_keyword)) {
                            $seo_keyword = $product_name;
                        }

                        if (empty($seo_product_title)) {
                            $seo_product_title = $product_name;
                        }

                        $seo_data = array(
                            'seo_product_title' => $seo_product_title,
                            'seo_description' => $seo_description,
                            'seo_image_url' => $seo_image_url,
                            'seo_keyword' => $seo_keyword,
                        );

                        error_log('Importify: Saving SEO for product ' . $product_id . ': title=' . $seo_product_title . ', desc=' . substr($seo_description, 0, 50) . '...');

                        Importify_SEO_Manager::save_product_seo($product_id, $seo_data, true);
                        error_log('Importify: SEO data saved for product ' . $product_id);
                    } elseif ($product_id) {
                        // Mark as imported but SEO disabled
                        update_post_meta($product_id, '_importify_imported', '1');
                        update_post_meta($product_id, '_importify_seo_enabled', '0');
                    }
                } else {
                    $failed++;
                    $errors[] = $product_name . ': ' . ($result['error'] ?? 'Unknown error');
                    error_log('Importify: Failed to import product ' . $product_name . ': ' . ($result['error'] ?? 'Unknown error'));
                }

            } catch (Exception $e) {
                $failed++;
                $errors[] = 'Exception: ' . $e->getMessage();
                error_log('Importify: Exception importing product: ' . $e->getMessage());
            }
        }

        wp_send_json_success(array(
            'imported' => $imported,
            'failed' => $failed,
            'total' => count($products),
            'errors' => $errors
        ));
    }

    /**
     * Import a small batch of products (1-3 at a time)
     * Called multiple times by frontend to avoid PHP timeout
     */
    public function import_batch() {
        // Increase limits for this request
        @set_time_limit(120);
        @ini_set('memory_limit', '512M');

        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        $products = isset($_POST['products']) ? $_POST['products'] : array();
        $markup_type = isset($_POST['markup_type']) ? sanitize_text_field($_POST['markup_type']) : 'none';
        $markup_value = isset($_POST['markup_value']) ? floatval($_POST['markup_value']) : 0;
        $publish = isset($_POST['publish']) ? intval($_POST['publish']) : 0;
        $stock_handling = isset($_POST['stock_handling']) ? sanitize_text_field($_POST['stock_handling']) : 'keep-supplier';
        $stock_data = isset($_POST['stock_data']) ? $_POST['stock_data'] : array();
        $include_seo = isset($_POST['include_seo']) && $_POST['include_seo'] === '1';
        $batch_index = isset($_POST['batch_index']) ? intval($_POST['batch_index']) : 0;

        if (!is_array($products) || empty($products)) {
            wp_send_json_error(esc_html__('No products in batch', 'productsync-merchant-for-importify'));
        }

        // Include the product importer class
        if (!class_exists('Importify_Merchant_Product_Importer')) {
            require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-product-importer.php';
        }

        $results = array();

        foreach ($products as $idx => $product_json) {
            $result_item = array(
                'index' => $batch_index + $idx,
                'success' => false,
                'product_id' => null,
                'product_name' => 'Unknown',
                'error' => null
            );

            try {
                // Remove WordPress slashes from the JSON string
                $product_json = wp_unslash($product_json);

                // Decode product JSON
                $product = is_string($product_json) ? json_decode($product_json, true) : $product_json;

                if (is_string($product_json) && json_last_error() !== JSON_ERROR_NONE) {
                    $result_item['error'] = 'JSON decode error: ' . json_last_error_msg();
                    $results[] = $result_item;
                    continue;
                }

                if (!is_array($product)) {
                    $result_item['error'] = 'Invalid product data';
                    $results[] = $result_item;
                    continue;
                }

                $product = importify_sanitize_product_data($product);

                // Extract product data
                $wc_data = $product['woocommerce'] ?? array();
                $meta_data = $product['importify_meta'] ?? array();
                $product_name = $wc_data['title'] ?? $wc_data['name'] ?? 'Unknown';
                $result_item['product_name'] = $product_name;
                $result_item['sku'] = $wc_data['sku'] ?? '';

                // Get base price
                $base_price = $this->get_base_regular_price($product);
                $final_price = $base_price;

                // Calculate markup/discount
                $markup_percentage = 0;
                $discount_percentage = 0;

                if ($markup_type === 'add' && $markup_value > 0) {
                    $final_price = $base_price * (1 + ($markup_value / 100));
                    $markup_percentage = $markup_value;
                } elseif ($markup_type === 'discount' && $markup_value > 0) {
                    $final_price = $base_price * (1 - ($markup_value / 100));
                    $discount_percentage = $markup_value;
                }

                // Apply custom stock to every stock field consumed by the WooCommerce REST mapper.
                if ($stock_handling === 'edit-bulk') {
                    $product = $this->apply_custom_stock_override($product, $stock_data);
                }

                // Import using the REST API-based importer
                $import_result = Importify_Merchant_Product_Importer::import_product(
                    $product,
                    $final_price,
                    $markup_percentage,
                    $discount_percentage,
                    true, // enable_stock_sync
                    (bool)$publish
                );

                if ($import_result['success']) {
                    $result_item['success'] = true;
                    $result_item['product_id'] = $import_result['product_id'];

                    // Save SEO data if enabled
                    if ($include_seo && $import_result['product_id']) {
                        if (!class_exists('Importify_SEO_Manager')) {
                            require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-seo-manager.php';
                        }

                        $seo_product_title = $wc_data['seo_product_title'] ?? '';
                        $seo_description = $wc_data['seo_description'] ?? '';
                        $seo_image_url = $wc_data['seo_image_url'] ?? '';
                        $seo_keyword = $wc_data['seo_keyword'] ?? '';

                        // Generate fallback SEO data if empty
                        if (empty($seo_description)) {
                            $product_desc = $wc_data['description'] ?? $wc_data['short_description'] ?? '';
                            if (!empty($product_desc)) {
                                $seo_description = wp_strip_all_tags($product_desc);
                                $seo_description = preg_replace('/\s+/', ' ', $seo_description);
                                $seo_description = trim($seo_description);
                                if (strlen($seo_description) > 160) {
                                    $seo_description = substr($seo_description, 0, strrpos(substr($seo_description, 0, 160), ' ')) ?: substr($seo_description, 0, 160);
                                }
                            }
                        }

                        if (empty($seo_image_url)) {
                            $images = $wc_data['images'] ?? [];
                            if (!empty($images)) {
                                $seo_image_url = is_array($images[0]) ? ($images[0]['src'] ?? $images[0]['url'] ?? '') : $images[0];
                            }
                        }

                        if (empty($seo_keyword)) {
                            $seo_keyword = $product_name;
                        }

                        if (empty($seo_product_title)) {
                            $seo_product_title = $product_name;
                        }

                        $seo_data = array(
                            'seo_product_title' => $seo_product_title,
                            'seo_description' => $seo_description,
                            'seo_image_url' => $seo_image_url,
                            'seo_keyword' => $seo_keyword,
                        );

                        Importify_SEO_Manager::save_product_seo($import_result['product_id'], $seo_data, true);
                    } elseif ($import_result['product_id']) {
                        update_post_meta($import_result['product_id'], '_importify_imported', '1');
                        update_post_meta($import_result['product_id'], '_importify_seo_enabled', '0');
                    }
                } else {
                    $result_item['error'] = $import_result['error'] ?? 'Unknown error';
                }

            } catch (Exception $e) {
                $result_item['error'] = 'Exception: ' . $e->getMessage();
                error_log('Importify Batch: Exception importing product: ' . $e->getMessage());
            } catch (Error $e) {
                $result_item['error'] = 'Fatal Error: ' . $e->getMessage();
                error_log('Importify Batch: Fatal error importing product: ' . $e->getMessage());
            }

            $results[] = $result_item;

            // Free memory after each product
            if (function_exists('wp_cache_flush')) {
                wp_cache_flush();
            }
            gc_collect_cycles();
        }

        wp_send_json_success(array(
            'results' => $results,
            'batch_index' => $batch_index
        ));
    }

    /**
     * Download and attach image to product
     */
    private function download_and_attach_image($image_url, $product_name) {
        // Don't download if image looks like a placeholder or empty
        if (empty($image_url) || strpos($image_url, 'placeholder') !== false) {
            return false;
        }

        // Check if image already exists
        $existing = get_posts(array(
            'post_type' => 'attachment',
            'meta_query' => array(
                array(
                    'key' => '_importify_source_url',
                    'value' => $image_url
                )
            ),
            'posts_per_page' => 1
        ));

        if (!empty($existing)) {
            return $existing[0]->ID;
        }

        // Download image
        $temp_file = download_url($image_url);
        if (is_wp_error($temp_file)) {
            error_log('Importify: Failed to download image ' . $image_url . ': ' . $temp_file->get_error_message());
            return false;
        }

        // Get file extension
        $file_array = array(
            'name' => basename($image_url),
            'tmp_name' => $temp_file
        );

        // Upload to media library
        $attachment_id = media_handle_sideload($file_array, 0);

        if (is_wp_error($attachment_id)) {
            @unlink($temp_file);
            error_log('Importify: Failed to attach image: ' . $attachment_id->get_error_message());
            return false;
        }

        // Mark image as imported
        update_post_meta($attachment_id, '_importify_source_url', $image_url);

        return $attachment_id;
    }

    /**
     * Detect changes on resync
     */
    public function detect_changes() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;

        if (!$product_id) {
            wp_send_json_error(esc_html__('Invalid product ID', 'productsync-merchant-for-importify'));
        }

        $old_hashes = array(
            'product' => get_post_meta($product_id, '_importify_product_hash', true),
            'price' => get_post_meta($product_id, '_importify_price_hash', true),
            'stock' => get_post_meta($product_id, '_importify_stock_hash', true)
        );

        // Fetch new data from supplier
        $supplier_id = get_post_meta($product_id, '_importify_supplier_id', true);
        $supplier_product_id = get_post_meta($product_id, '_importify_supplier_product_id', true);

        // TODO: Fetch fresh data from API and compare hashes

        wp_send_json_success(array(
            'product_changed' => false,
            'price_changed' => false,
            'stock_changed' => false
        ));
    }

    /**
     * Sync products
     */
    public function sync_products() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        // Trigger sync manager
        do_action('importify_merchant_sync');

        wp_send_json_success(array('message' => esc_html__('Sync completed', 'productsync-merchant-for-importify')));
    }

    /**
     * Run a test import from admin. Accepts a single product JSON string via POST 'product_json'.
     */
    public function run_test_import() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(esc_html__('Permission denied', 'productsync-merchant-for-importify'));
        }

        $product_json = isset($_POST['product_json']) && is_string($_POST['product_json']) ? wp_unslash($_POST['product_json']) : '';
        if (empty($product_json)) {
            wp_send_json_error(esc_html__('No product JSON provided', 'productsync-merchant-for-importify'));
        }

        $decoded = json_decode($product_json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            wp_send_json_error(esc_html__('Invalid JSON: ', 'productsync-merchant-for-importify') . json_last_error_msg());
        }

        if (!is_array($decoded)) {
            wp_send_json_error(esc_html__('Invalid product data.', 'productsync-merchant-for-importify'));
        }

        $decoded = importify_sanitize_product_data($decoded);

        // Compute a final price if available
        $wc = $decoded['woocommerce'] ?? [];
        $meta = $decoded['importify_meta'] ?? [];
        $base_price = $this->get_base_regular_price($decoded);

        // Call importer
        $result = Importify_Merchant_Product_Importer::import_product($decoded, $base_price, null, null, true, false);

        if (is_array($result) && isset($result['success']) && $result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
}

// Initialize
Importify_Merchant_AJAX_Handlers::init();
