<?php
/**
 * S3 CloudFront Supplier API Client
 * Handles requests to the new public supplier API endpoint on S3/CloudFront
 * Endpoint: https://items.importify.co.za/{supplier_id}/products.json
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_S3_Supplier_API_Client {
    
    const SUPPLIER_API_BASE_URL = 'https://items.importify.co.za';
    const DEFAULT_CACHE_TTL = 3600; // 1 hour cache for API responses
    
    /**
     * Fetch products from the S3 CloudFront supplier API endpoint
     * 
     * @param string $supplier_id The supplier's unique ID
     * @param array $options Optional parameters (page, per_page, search, etc.)
     * @return array Response array with 'success', 'data', and optional 'error'
     */
    public static function fetch_products($supplier_id, $options = []) {
        
        if (empty($supplier_id)) {
            return [
                'success' => false,
                'error' => 'Supplier ID is required',
            ];
        }
        
        error_log('[S3_API] Fetching products for supplier: ' . $supplier_id);
        
        // Build the API URL
        $url = self::build_product_url($supplier_id, $options);
        error_log('[S3_API] URL: ' . $url);
        
        // Check cache first
        $cache_key = 'importify_s3_products_' . md5($url);
        $cached_data = get_transient($cache_key);
        
        if ($cached_data !== false) {
            error_log('[S3_API] Returning cached response');
            return [
                'success' => true,
                'data' => $cached_data,
                'from_cache' => true,
            ];
        }
        
        // Make the API request
        $response = wp_remote_get($url, [
            'timeout' => 30,
            'sslverify' => true,
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => 'Importify-WordPress-Plugin/1.0',
            ],
        ]);
        
        // Handle errors
        if (is_wp_error($response)) {
            error_log('[S3_API] Request error: ' . $response->get_error_message());
            return [
                'success' => false,
                'error' => 'Failed to fetch products: ' . $response->get_error_message(),
            ];
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        // Parse JSON response
        $data = json_decode($body, true);
        
        if ($status_code >= 200 && $status_code < 300) {
            error_log('[S3_API] Response status: ' . $status_code . ' - OK');
            
            // Validate response structure
            if (!is_array($data)) {
                error_log('[S3_API] ERROR: Invalid JSON response structure');
                return [
                    'success' => false,
                    'error' => 'Invalid JSON response from supplier API',
                ];
            }
            
            // Cache the successful response
            set_transient($cache_key, $data, self::DEFAULT_CACHE_TTL);
            
            return [
                'success' => true,
                'data' => $data,
                'status_code' => $status_code,
            ];
        } else {
            error_log('[S3_API] Response status: ' . $status_code . ' - ERROR');
            error_log('[S3_API] Response body: ' . substr($body, 0, 200));
            
            return [
                'success' => false,
                'status_code' => $status_code,
                'error' => 'API returned status ' . $status_code . ': ' . (isset($data['error']) ? $data['error'] : 'Unknown error'),
            ];
        }
    }
    
    /**
     * Build the complete API URL with query parameters
     * 
     * @param string $supplier_id The supplier's unique ID
     * @param array $options Optional parameters
     * @return string The complete API URL
     */
    private static function build_product_url($supplier_id, $options = []) {
        $supplier_id = trim($supplier_id);
        $url = self::SUPPLIER_API_BASE_URL . '/' . urlencode($supplier_id) . '/products.json';
        
        // Add query parameters if provided
        $query_params = [];
        
        if (!empty($options['page'])) {
            $query_params['page'] = intval($options['page']);
        }
        
        if (!empty($options['per_page']) || !empty($options['limit'])) {
            $limit = $options['per_page'] ?? $options['limit'];
            $query_params['limit'] = intval($limit);
        }
        
        if (!empty($options['search'])) {
            $query_params['search'] = sanitize_text_field($options['search']);
        }
        
        if (!empty($options['format'])) {
            $query_params['format'] = sanitize_text_field($options['format']);
        }
        
        // Add query string if there are parameters
        if (!empty($query_params)) {
            $url .= '?' . http_build_query($query_params);
        }
        
        return $url;
    }
    
    /**
     * Clear cached products for a supplier
     * 
     * @param string $supplier_id The supplier's unique ID
     */
    public static function clear_cache($supplier_id) {
        if (empty($supplier_id)) {
            return;
        }
        
        $url = self::build_product_url($supplier_id);
        $cache_key = 'importify_s3_products_' . md5($url);
        delete_transient($cache_key);
        
        error_log('[S3_API] Cache cleared for supplier: ' . $supplier_id);
    }
    
    /**
     * Extract and normalize product data from S3 API response
     * Maps the S3 API response to a standardized product format
     * 
     * @param array $api_response The complete API response
     * @return array Array of normalized products
     */
    public static function normalize_products($api_response) {
        
        if (!is_array($api_response)) {
            error_log('[S3_API] Error: API response is not an array');
            return [];
        }
        
        // The API response should have a 'products' key based on products.json structure
        $products_list = $api_response['products'] ?? $api_response;
        
        if (!is_array($products_list)) {
            error_log('[S3_API] Error: No products found in API response');
            return [];
        }
        
        $normalized = [];
        
        foreach ($products_list as $product) {
            // Extract the woocommerce section which contains all the product data
            $wc_data = $product['woocommerce'] ?? $product;
            
            if (empty($wc_data)) {
                continue;
            }
            
            // Structure matches the expected format from products.json
            $normalized_product = [
                'woocommerce' => $wc_data,
                'supplier' => $api_response['supplier'] ?? $product['supplier'] ?? [],
            ];
            
            $normalized[] = $normalized_product;
        }
        
        error_log('[S3_API] Normalized ' . count($normalized) . ' products');
        
        return $normalized;
    }
    
    /**
     * Get API endpoint URL for a supplier (for display/verification purposes)
     * 
     * @param string $supplier_id The supplier's unique ID
     * @return string The complete API endpoint URL
     */
    public static function get_endpoint_url($supplier_id) {
        return self::SUPPLIER_API_BASE_URL . '/' . urlencode($supplier_id) . '/products.json';
    }
    
    /**
     * Get supplier info from cached API response
     * 
     * @param string $supplier_id The supplier's unique ID
     * @return array Supplier information
     */
    public static function get_supplier_info($supplier_id) {
        $url = self::build_product_url($supplier_id);
        $cache_key = 'importify_s3_products_' . md5($url);
        $cached_data = get_transient($cache_key);
        
        if ($cached_data && !empty($cached_data['supplier'])) {
            return $cached_data['supplier'];
        }
        
        // Fetch fresh if not in cache
        $response = self::fetch_products($supplier_id, ['per_page' => 1]);
        if ($response['success'] && !empty($response['data']['supplier'])) {
            return $response['data']['supplier'];
        }
        
        return [];
    }
}
