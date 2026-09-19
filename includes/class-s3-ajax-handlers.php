<?php
/**
 * S3 CloudFront Supplier API AJAX Handlers
 * Handles product fetching from the new S3/CloudFront endpoint
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Fetch products from S3 CloudFront supplier API endpoint
 * New public endpoint: https://items.importify.co.za/{supplier_id}/products.json
 */
add_action('wp_ajax_importify_fetch_s3_products', 'importify_fetch_s3_products_handler');
function importify_fetch_s3_products_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    error_log('[S3_AJAX] ========== FETCH S3 PRODUCTS ==========');

    $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
    $per_page = isset($_POST['per_page']) ? intval($_POST['per_page']) : 20;
    $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';

    error_log('[S3_AJAX] Supplier ID: ' . $supplier_id);
    error_log('[S3_AJAX] Page: ' . $page . ', Per Page: ' . $per_page);
    error_log('[S3_AJAX] Search: ' . $search);

    if (empty($supplier_id)) {
        error_log('[S3_AJAX] ERROR: Empty supplier ID');
        wp_send_json_error('Supplier ID is required');
    }

    try {
        // Fetch products from S3 CloudFront API
        $options = [
            'page' => $page,
            'per_page' => $per_page,
        ];

        if (!empty($search)) {
            $options['search'] = $search;
        }

        $api_response = Importify_S3_Supplier_API_Client::fetch_products($supplier_id, $options);

        if (!$api_response['success']) {
            error_log('[S3_AJAX] API Error: ' . $api_response['error']);
            wp_send_json_error($api_response['error']);
        }

        error_log('[S3_AJAX] API Response received, normalizing products...');

        // Normalize the API response
        $raw_products = $api_response['data'];
        $normalized_products = Importify_S3_Supplier_API_Client::normalize_products($raw_products);

        // Map products for import
        $mapped_products = [];
        foreach ($normalized_products as $product) {
            $mapped_product = Importify_Product_Data_Mapper::map_product_for_import($product);
            if ($mapped_product) {
                $mapped_products[] = $mapped_product;
            }
        }

        error_log('[S3_AJAX] Prepared ' . count($mapped_products) . ' products for display');

        // Extract supplier info if available
        $supplier_info = $raw_products['supplier'] ?? [];

        wp_send_json_success([
            'products' => $mapped_products,
            'page' => $page,
            'per_page' => $per_page,
            'total' => count($normalized_products),
            'supplier_id' => $supplier_id,
            'supplier_info' => $supplier_info,
            'from_s3' => true,
            'api_endpoint' => Importify_S3_Supplier_API_Client::get_endpoint_url($supplier_id),
        ]);

    } catch (Exception $e) {
        error_log('[S3_AJAX] Exception: ' . $e->getMessage());
        wp_send_json_error('Failed to fetch products: ' . $e->getMessage());
    }
}

/**
 * Validate S3 API endpoint and test connection
 */
add_action('wp_ajax_importify_test_s3_endpoint', 'importify_test_s3_endpoint_handler');
function importify_test_s3_endpoint_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';

    if (empty($supplier_id)) {
        wp_send_json_error('Supplier ID is required');
    }

    error_log('[S3_TEST] Testing S3 endpoint for supplier: ' . $supplier_id);

    try {
        // Try to fetch products with limit of 1
        $api_response = Importify_S3_Supplier_API_Client::fetch_products($supplier_id, ['per_page' => 1]);

        if ($api_response['success']) {
            // Connection successful
            $raw_products = $api_response['data'];
            $product_count = !empty($raw_products['products']) ? count($raw_products['products']) : 0;

            wp_send_json_success([
                'success' => true,
                'message' => 'Successfully connected to supplier API',
                'supplier_info' => $raw_products['supplier'] ?? [],
                'sample_product_count' => $product_count,
                'endpoint_url' => Importify_S3_Supplier_API_Client::get_endpoint_url($supplier_id),
            ]);
        } else {
            wp_send_json_error($api_response['error']);
        }

    } catch (Exception $e) {
        error_log('[S3_TEST] Exception: ' . $e->getMessage());
        wp_send_json_error('Test failed: ' . $e->getMessage());
    }
}

/**
 * Clear API cache for a supplier
 */
add_action('wp_ajax_importify_clear_s3_cache', 'importify_clear_s3_cache_handler');
function importify_clear_s3_cache_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';

    if (empty($supplier_id)) {
        wp_send_json_error('Supplier ID is required');
    }

    Importify_S3_Supplier_API_Client::clear_cache($supplier_id);

    wp_send_json_success(['message' => 'Cache cleared for supplier']);
}
