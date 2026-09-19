<?php
/**
 * Product Selector Class
 * Handles product selection, filtering, sorting, and pricing for import
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Merchant_Product_Selector {

    private static $instance = null;
    private $api_client;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function init() {
        return self::get_instance();
    }

    private function __construct() {
        $this->api_client = Importify_Merchant_API_Client::get_instance();
        $this->register_ajax_handlers();
    }

    /**
     * Register AJAX handlers for product selection
     */
    private function register_ajax_handlers() {
        add_action('wp_ajax_importify_fetch_products', array($this, 'ajax_fetch_products'));
        add_action('wp_ajax_importify_filter_products', array($this, 'ajax_filter_products'));
        add_action('wp_ajax_importify_sort_products', array($this, 'ajax_sort_products'));
        add_action('wp_ajax_importify_calculate_price', array($this, 'ajax_calculate_price'));
        add_action('wp_ajax_importify_import_product', array($this, 'ajax_import_product'));
        add_action('wp_ajax_importify_detect_changes', array($this, 'ajax_detect_changes'));
    }

    /**
     * AJAX: Fetch products from supplier
     */
    public function ajax_fetch_products() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }

        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $merchant_token = isset($_POST['merchant_token']) ? sanitize_text_field($_POST['merchant_token']) : '';
        $api_endpoint = isset($_POST['api_endpoint']) ? esc_url_raw($_POST['api_endpoint']) : '';

        if (!$supplier_id || !$merchant_token || !$api_endpoint) {
            wp_send_json_error('Missing supplier credentials');
        }

        // Fetch products from supplier API
        $response = wp_remote_get(
            trailingslashit($api_endpoint) . 'products/',
            array(
                'headers' => array(
                    'Authorization' => 'Token ' . $merchant_token,
                ),
                'timeout' => 30,
                'sslverify' => true,
            )
        );

        if (is_wp_error($response)) {
            wp_send_json_error('Failed to connect to supplier: ' . $response->get_error_message());
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            wp_send_json_error('Invalid JSON from supplier');
        }

        // Store products temporarily and extract metadata for filtering
        $products = $this->process_supplier_json($data);

        wp_send_json_success($products);
    }

    /**
     * Process supplier JSON and extract metadata
     */
    private function process_supplier_json($data) {
        if (!isset($data['products']) || !is_array($data['products'])) {
            return array('products' => array(), 'filters' => array());
        }

        $products = array();
        $categories = array();
        $brands = array();
        $collections = array();

        foreach ($data['products'] as $product) {
            // Extract enhanced JSON structure
            $wc_data = $product['woocommerce'] ?? array();
            $meta_data = $product['importify_meta'] ?? array();
            $guide = $product['merchant_import_guide'] ?? array();

            // Build product for display
            $processed = array(
                'id' => $meta_data['supplier_product_id'] ?? '',
                'external_id' => $meta_data['external_product_id'] ?? '',
                'sku' => $wc_data['sku'] ?? '',
                'name' => $wc_data['name'] ?? '',
                'description' => $wc_data['description'] ?? '',
                'original_price' => $wc_data['pricing']['original_price'] ?? '0',
                'currency' => $wc_data['pricing']['currency'] ?? 'USD',
                'stock_quantity' => $wc_data['stock_quantity'] ?? 0,
                'manage_stock' => $wc_data['manage_stock'] ?? false,
                'images' => $wc_data['images'] ?? array(),
                'categories' => $wc_data['categories'] ?? array(),
                'tags' => $wc_data['tags'] ?? array(),

                // Metadata for filtering
                'category' => $meta_data['filtering_metadata']['category'] ?? '',
                'brand' => $meta_data['filtering_metadata']['brand'] ?? '',
                'collection' => $meta_data['filtering_metadata']['collection'] ?? '',
                'searchable_text' => $meta_data['filtering_metadata']['searchable_text'] ?? '',

                // Sync tracking
                'supplier_id' => $meta_data['supplier_id'] ?? '',
                'product_hash' => $meta_data['sync_tracking']['product_hash'] ?? '',
                'price_hash' => $meta_data['sync_tracking']['price_hash'] ?? '',
                'stock_hash' => $meta_data['sync_tracking']['stock_hash'] ?? '',

                // Full data for import
                'full_data' => $product,
            );

            $products[] = $processed;

            // Collect filter options
            if ($processed['category']) {
                $categories[$processed['category']] = $processed['category'];
            }
            if ($processed['brand']) {
                $brands[$processed['brand']] = $processed['brand'];
            }
            if ($processed['collection']) {
                $collections[$processed['collection']] = $processed['collection'];
            }
        }

        return array(
            'products' => $products,
            'filters' => array(
                'categories' => array_values($categories),
                'brands' => array_values($brands),
                'collections' => array_values($collections),
            ),
            'total' => count($products),
        );
    }

    /**
     * AJAX: Filter products
     */
    public function ajax_filter_products() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }

        $products_json = isset($_POST['products']) && is_string($_POST['products']) ? wp_unslash($_POST['products']) : '';
        $products = $products_json !== '' ? json_decode($products_json, true) : array();
        $products = is_array($products) ? importify_sanitize_product_data($products) : array();
        $products = is_array($products) ? importify_sanitize_product_data($products) : array();
        $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
        $brand = isset($_POST['brand']) ? sanitize_text_field($_POST['brand']) : '';
        $collection = isset($_POST['collection']) ? sanitize_text_field($_POST['collection']) : '';
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';

        $filtered = array_filter($products, function($product) use ($category, $brand, $collection, $search) {
            // Category filter
            if ($category && $product['category'] !== $category) {
                return false;
            }

            // Brand filter
            if ($brand && $product['brand'] !== $brand) {
                return false;
            }

            // Collection filter
            if ($collection && $product['collection'] !== $collection) {
                return false;
            }

            // Search filter
            if ($search) {
                $search_lower = strtolower($search);
                if (stripos($product['searchable_text'], $search_lower) === false) {
                    return false;
                }
            }

            return true;
        });

        wp_send_json_success(array(
            'products' => array_values($filtered),
            'total' => count($filtered),
        ));
    }

    /**
     * AJAX: Sort products
     */
    public function ajax_sort_products() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }

        $products_json = isset($_POST['products']) && is_string($_POST['products']) ? wp_unslash($_POST['products']) : '';
        $products = $products_json !== '' ? json_decode($products_json, true) : array();
        $sort_by = isset($_POST['sort_by']) ? sanitize_text_field($_POST['sort_by']) : 'name';
        $order = isset($_POST['order']) ? sanitize_text_field($_POST['order']) : 'asc';

        usort($products, function($a, $b) use ($sort_by, $order) {
            $aval = 0;
            $bval = 0;

            switch ($sort_by) {
                case 'price':
                    $aval = floatval($a['original_price']);
                    $bval = floatval($b['original_price']);
                    break;
                case 'stock':
                    $aval = intval($a['stock_quantity']);
                    $bval = intval($b['stock_quantity']);
                    break;
                case 'name':
                default:
                    $aval = $a['name'];
                    $bval = $b['name'];
                    break;
            }

            $result = ($aval < $bval) ? -1 : (($aval > $bval) ? 1 : 0);
            return ($order === 'desc') ? -$result : $result;
        });

        wp_send_json_success(array('products' => $products));
    }

    /**
     * AJAX: Calculate price with markup/discount
     */
    public function ajax_calculate_price() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }

        $original_price = isset($_POST['original_price']) ? floatval($_POST['original_price']) : 0;
        $markup_percent = isset($_POST['markup_percent']) ? floatval($_POST['markup_percent']) : 0;
        $discount_percent = isset($_POST['discount_percent']) ? floatval($_POST['discount_percent']) : 0;

        $final_price = $original_price;

        if ($markup_percent > 0) {
            // Markup: new_price = original × (1 + markup% / 100)
            $final_price = $original_price * (1 + ($markup_percent / 100));
        } elseif ($discount_percent > 0) {
            // Discount: new_price = original × (1 - discount% / 100)
            $final_price = $original_price * (1 - ($discount_percent / 100));
        }

        wp_send_json_success(array(
            'original_price' => $original_price,
            'final_price' => round($final_price, 2),
            'markup_percent' => $markup_percent,
            'discount_percent' => $discount_percent,
        ));
    }

    /**
     * AJAX: Import product to WooCommerce
     */
    public function ajax_import_product() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }

        $product_data_json = isset($_POST['product_data']) && is_string($_POST['product_data']) ? wp_unslash($_POST['product_data']) : '';
        $product_data = $product_data_json !== '' ? json_decode($product_data_json, true) : array();
        $product_data = is_array($product_data) ? importify_sanitize_product_data($product_data) : array();
        $final_price = isset($_POST['final_price']) ? floatval($_POST['final_price']) : 0;
        $markup_percent = isset($_POST['markup_percent']) ? floatval($_POST['markup_percent']) : 0;
        $discount_percent = isset($_POST['discount_percent']) ? floatval($_POST['discount_percent']) : 0;

        if (empty($product_data)) {
            wp_send_json_error('Product data missing');
        }

        // Extract WooCommerce data from product
        $wc_data = $product_data['woocommerce'] ?? array();
        $meta_data = $product_data['importify_meta'] ?? array();

        // Prepare WooCommerce product
        $product_args = array(
            'name' => $wc_data['name'] ?? '',
            'type' => $wc_data['type'] ?? 'simple',
            'status' => 'draft', // Always draft for review
            'sku' => $wc_data['sku'] ?? '',
            'description' => $wc_data['description'] ?? '',
            'short_description' => $wc_data['short_description'] ?? '',
            'regular_price' => (string) $final_price,
            'manage_stock' => $wc_data['manage_stock'] ?? false,
            'stock_quantity' => $wc_data['stock_quantity'] ?? 0,
            'meta_data' => $this->prepare_meta_data($wc_data, $meta_data),
        );

        // Add categories
        if (!empty($wc_data['categories'])) {
            $category_names = array_map(function($cat) {
                return is_array($cat) ? ($cat['name'] ?? '') : $cat;
            }, $wc_data['categories']);
            $product_args['categories'] = array_filter($category_names);
        }

        // Add images
        if (!empty($wc_data['images'])) {
            $images = array();
            foreach ($wc_data['images'] as $idx => $image) {
                $images[] = array(
                    'src' => is_array($image) ? ($image['src'] ?? '') : $image,
                    'alt' => is_array($image) ? ($image['alt'] ?? '') : '',
                    'position' => $idx,
                );
            }
            $product_args['images'] = $images;
        }

        // Create the product
        $product = wc_rest_prepare_product_object($product_args);

        if (is_wp_error($product)) {
            wp_send_json_error('Failed to create product: ' . $product->get_error_message());
        }

        // Save the product
        $product_id = $product->save();

        if (is_wp_error($product_id)) {
            wp_send_json_error('Failed to save product: ' . $product_id->get_error_message());
        }

        // Save tracking metadata
        $this->save_product_tracking($product_id, $meta_data, $final_price, $markup_percent, $discount_percent);

        wp_send_json_success(array(
            'product_id' => $product_id,
            'message' => 'Product imported successfully. Review in Draft status before publishing.',
        ));
    }

    /**
     * Prepare meta data for WooCommerce product
     */
    private function prepare_meta_data($wc_data, $meta_data) {
        $meta = array();

        // Add supplier metadata
        $meta[] = array(
            'key' => '_importify_supplier_id',
            'value' => $meta_data['supplier_id'] ?? '',
        );

        $meta[] = array(
            'key' => '_importify_supplier_product_id',
            'value' => $meta_data['supplier_product_id'] ?? '',
        );

        $meta[] = array(
            'key' => '_importify_external_product_id',
            'value' => $meta_data['external_product_id'] ?? '',
        );

        // Add currency info
        $meta[] = array(
            'key' => '_supplier_currency',
            'value' => $wc_data['pricing']['currency'] ?? 'USD',
        );

        $meta[] = array(
            'key' => '_supplier_base_price',
            'value' => $wc_data['pricing']['original_price'] ?? '',
        );

        // Add existing meta from woocommerce section
        if (!empty($wc_data['meta_data']) && is_array($wc_data['meta_data'])) {
            $meta = array_merge($meta, $wc_data['meta_data']);
        }

        return $meta;
    }

    /**
     * Save product tracking for future syncs
     */
    private function save_product_tracking($product_id, $meta_data, $final_price, $markup_percent, $discount_percent) {
        $tracking = array(
            'supplier_id' => $meta_data['supplier_id'] ?? '',
            'supplier_product_id' => $meta_data['supplier_product_id'] ?? '',
            'external_product_id' => $meta_data['external_product_id'] ?? '',
            'product_hash' => $meta_data['sync_tracking']['product_hash'] ?? '',
            'price_hash' => $meta_data['sync_tracking']['price_hash'] ?? '',
            'stock_hash' => $meta_data['sync_tracking']['stock_hash'] ?? '',
            'version' => $meta_data['sync_tracking']['version'] ?? '2.0',
            'supplier_base_price' => $meta_data['pricing_info']['base_price'] ?? '',
            'merchant_price' => $final_price,
            'markup_percentage' => $markup_percent,
            'discount_percentage' => $discount_percent,
            'enable_stock_sync' => $meta_data['enable_stock_sync'] ?? false,
            'imported_at' => current_time('mysql'),
            'last_synced_at' => current_time('mysql'),
        );

        update_post_meta($product_id, '_importify_tracking', $tracking);
    }

    /**
     * AJAX: Detect changes on resync
     */
    public function ajax_detect_changes() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }

        $new_products_json = isset($_POST['products']) && is_string($_POST['products']) ? wp_unslash($_POST['products']) : '';
        $new_products = $new_products_json !== '' ? json_decode($new_products_json, true) : array();
        $new_products = is_array($new_products) ? importify_sanitize_product_data($new_products) : array();

        $changes = array();

        // Get all imported products from WooCommerce
        $imported = $this->get_all_imported_products();

        foreach ($imported as $wc_product) {
            $tracking = get_post_meta($wc_product->get_id(), '_importify_tracking', true);
            if (!$tracking) continue;

            // Find matching product in new data
            $matching = null;
            foreach ($new_products as $new_prod) {
                if ($new_prod['id'] == $tracking['supplier_product_id']) {
                    $matching = $new_prod;
                    break;
                }
            }

            if (!$matching) {
                // Product no longer exists in supplier
                $changes[] = array(
                    'product_id' => $wc_product->get_id(),
                    'type' => 'removed',
                    'message' => sprintf('Product "%s" is no longer available from supplier', $wc_product->get_name()),
                );
                continue;
            }

            // Compare hashes
            if ($matching['product_hash'] !== $tracking['product_hash']) {
                $changes[] = array(
                    'product_id' => $wc_product->get_id(),
                    'type' => 'product_changed',
                    'message' => sprintf('Product "%s" information has changed', $wc_product->get_name()),
                );
            }

            if ($matching['price_hash'] !== $tracking['price_hash']) {
                $changes[] = array(
                    'product_id' => $wc_product->get_id(),
                    'type' => 'price_changed',
                    'old_price' => $tracking['supplier_base_price'],
                    'new_price' => $matching['original_price'],
                    'message' => sprintf('Price changed: %s → %s', $tracking['supplier_base_price'], $matching['original_price']),
                );
            }

            if ($matching['stock_hash'] !== $tracking['stock_hash']) {
                $changes[] = array(
                    'product_id' => $wc_product->get_id(),
                    'type' => 'stock_changed',
                    'old_stock' => intval($tracking['old_stock'] ?? 0),
                    'new_stock' => intval($matching['stock_quantity']),
                    'message' => sprintf('Stock changed: %d → %d', intval($tracking['old_stock'] ?? 0), intval($matching['stock_quantity'])),
                );
            }
        }

        wp_send_json_success(array(
            'changes' => $changes,
            'total_changes' => count($changes),
        ));
    }

    /**
     * Get all imported products
     */
    private function get_all_imported_products() {
        $args = array(
            'post_type' => 'product',
            'meta_key' => '_importify_tracking',
            'posts_per_page' => -1,
        );

        return wc_get_products($args);
    }
}

// Initialize
Importify_Merchant_Product_Selector::get_instance();
