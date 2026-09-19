<?php
/**
 * API Client for Supplier Communication
 * Handles all requests to the Django API
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Merchant_API_Client {
    
    /**
     * Make a request to supplier API
     * $supplier_data can be either an ID string or an object with supplier credentials
     */
    public static function request($endpoint, $method = 'GET', $body = null, $supplier_data = null) {
        // Get credentials
        if ($supplier_data === null) {
            // In multi-supplier mode, supplier_data is required
            return [
                'success' => false,
                'error' => 'Supplier data required for API request. Multi-supplier mode requires specifying which supplier to use.',
            ];
        } elseif (is_string($supplier_data)) {
            // supplier_data is a supplier_id
            $supplier = Importify_Merchant_Settings::get_supplier_by_id($supplier_data);
            if (!$supplier) {
                return [
                    'success' => false,
                    'error' => 'Supplier not found',
                ];
            }
            $token = $supplier->merchant_api_token;
            $base_url = $supplier->api_endpoint;
        } else {
            // supplier_data is an object
            $token = $supplier_data->merchant_api_token ?? null;
            $base_url = $supplier_data->api_endpoint ?? null;
            
            if (!$token || !$base_url) {
                return [
                    'success' => false,
                    'error' => 'Invalid supplier credentials',
                ];
            }
        }
        
        // Build URL
        $url = rtrim($base_url, '/') . '/' . ltrim($endpoint, '/');
        
        // Prepare arguments
        $args = [
            'method' => $method,
            'headers' => [
                'Authorization' => 'Token ' . $token,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'timeout' => 30,
        ];
        
        if ($body && in_array($method, ['POST', 'PUT', 'PATCH'])) {
            $args['body'] = is_array($body) ? json_encode($body) : $body;
        }
        
        // Make request
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            return [
                'success' => false,
                'error' => $response->get_error_message(),
            ];
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($status_code >= 200 && $status_code < 300) {
            return [
                'success' => true,
                'status' => $status_code,
                'data' => $data,
            ];
        } else {
            return [
                'success' => false,
                'status' => $status_code,
                'error' => $data['error'] ?? $body ?? 'API Error',
            ];
        }
    }
    
    /**
     * Get all products from a single supplier
     */
    public static function get_products($page = 1, $per_page = 50, $filters = [], $supplier_data = null) {
        $endpoint = '/api/supplier/products/';
        
        $params = [
            'page' => $page,
            'per_page' => $per_page,
        ];
        
        // Add filter parameters
        if (!empty($filters['search'])) {
            $params['search'] = $filters['search'];
        }
        if (!empty($filters['category'])) {
            $params['category'] = $filters['category'];
        }
        if (!empty($filters['brand'])) {
            $params['brand'] = $filters['brand'];
        }
        if (!empty($filters['collection'])) {
            $params['collection'] = $filters['collection'];
        }
        
        // Build query string
        if (!empty($params)) {
            $endpoint .= '?' . http_build_query($params);
        }
        
        return self::request($endpoint, 'GET', null, $supplier_data);
    }
    
    /**
     * Get products from all suppliers
     * Returns array with supplier info and their products
     */
    public static function get_all_suppliers_products($page = 1, $per_page = 50, $filters = []) {
        $suppliers = Importify_Merchant_Settings::get_all_suppliers();
        $all_products = [];
        
        foreach ($suppliers as $supplier) {
            $response = self::get_products($page, $per_page, $filters, $supplier);
            
            if ($response['success'] && isset($response['data']['results'])) {
                // Add supplier info to each product
                $products_with_supplier = array_map(function($product) use ($supplier) {
                    $product['_supplier_id'] = $supplier->supplier_id;
                    $product['_supplier_name'] = $supplier->supplier_name;
                    return $product;
                }, $response['data']['results']);
                
                $all_products = array_merge($all_products, $products_with_supplier);
            }
        }
        
        return [
            'success' => true,
            'results' => $all_products,
            'count' => count($all_products),
        ];
    }
    
    /**
     * Get single product details
     */
    public static function get_product($product_id) {
        $endpoint = '/api/supplier/products/' . urlencode($product_id) . '/';
        return self::request($endpoint);
    }
    
    /**
     * Test connection to API
     */
    public static function test_connection() {
        $endpoint = '/api/supplier/test/';
        return self::request($endpoint);
    }
    
    /**
     * Sync product with latest data from supplier
     */
    public static function sync_product($product_id) {
        $endpoint = '/api/supplier/products/' . urlencode($product_id) . '/sync/';
        return self::request($endpoint, 'POST');
    }
    
    /**
     * Get categories for filtering
     */
    public static function get_categories() {
        $endpoint = '/api/supplier/categories/';
        return self::request($endpoint);
    }
    
    /**
     * Get brands for filtering
     */
    public static function get_brands() {
        $endpoint = '/api/supplier/brands/';
        return self::request($endpoint);
    }
    
    /**
     * Get collections for filtering
     */
    public static function get_collections() {
        $endpoint = '/api/supplier/collections/';
        return self::request($endpoint);
    }
    
    /**
     * Validate Account API Token with Importify Server
     */
    public static function validate_account_token($token, $api_url = '') {
        if (empty($api_url)) {
            $api_url = Importify_Merchant_Settings::get('api_url') ?: IMPORTIFY_MERCHANT_API_URL;
        }
        
        $response = wp_remote_post(
            trailingslashit($api_url) . 'auth/validate-account-token/',
            array(
                'method' => 'POST',
                'headers' => array(
                    'Content-Type' => 'application/json',
                ),
                'body' => json_encode(array(
                    'token' => $token,
                )),
                'timeout' => 10,
            )
        );
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'error' => 'Failed to validate token: ' . $response->get_error_message(),
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($status_code === 200 && isset($data['valid']) && $data['valid']) {
            return array(
                'success' => true,
                'data' => $data,
            );
        } else {
            return array(
                'success' => false,
                'error' => $data['error'] ?? 'Invalid Account API Token',
            );
        }
    }
    
    /**
     * Validate Supplier Credentials with Importify Server
     */
    public static function validate_supplier_credentials($account_token, $supplier_id, $merchant_token, $api_url = '') {
        if (empty($api_url)) {
            $api_url = Importify_Merchant_Settings::get('api_url') ?: IMPORTIFY_MERCHANT_API_URL;
        }
        
        $response = wp_remote_post(
            trailingslashit($api_url) . 'auth/validate-supplier-credentials/',
            array(
                'method' => 'POST',
                'headers' => array(
                    'Content-Type' => 'application/json',
                ),
                'body' => json_encode(array(
                    'account_api_token' => $account_token,
                    'supplier_id' => $supplier_id,
                    'merchant_api_token' => $merchant_token,
                )),
                'timeout' => 10,
            )
        );
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'error' => 'Failed to validate supplier credentials: ' . $response->get_error_message(),
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($status_code === 200 && isset($data['valid']) && $data['valid']) {
            return array(
                'success' => true,
                'data' => $data,
            );
        } else {
            return array(
                'success' => false,
                'error' => $data['error'] ?? 'Invalid supplier credentials',
            );
        }
    }

    // Add functions below here

    // Add functions above this comment ends above.

    } // Closing Importify Merchant API Client, DO NOT DELETE/ REMOVE this closing bracket.