<?php
/**
 * Importify Merchant Supplier Connector Class
 * Manages supplier connections and product fetching
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Merchant_Supplier_Connector {
    
    private static $instance = null;
    private $api_client = null;
    
    const SUPPLIER_CACHE_GROUP = 'importify_supplier_';
    const CACHE_DURATION = 3600; // 1 hour
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->api_client = Importify_Merchant_API_Client::get_instance();
    }
    
    /**
     * Initialize supplier connector
     */
    public static function init() {
        add_action('wp_ajax_importify_merchant_test_supplier', array(__CLASS__, 'test_supplier_ajax'));
        add_action('wp_ajax_importify_merchant_fetch_categories', array(__CLASS__, 'fetch_categories_ajax'));
        add_action('wp_ajax_importify_merchant_fetch_collections', array(__CLASS__, 'fetch_collections_ajax'));
        add_action('wp_ajax_importify_merchant_fetch_brands', array(__CLASS__, 'fetch_brands_ajax'));
    }
    
    /**
     * Test supplier connection via AJAX
     */
    public static function test_supplier_ajax() {
        check_ajax_referer('importify_merchant_nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        $instance = self::get_instance();
        $result = $instance->test_supplier_connection($supplier_id);
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * Test supplier connection
     */
    public function test_supplier_connection($supplier_id) {
        $supplier = Importify_Merchant_Settings::get_supplier($supplier_id);
        
        if (!$supplier) {
            return array(
                'success' => false,
                'error' => 'Supplier not found',
            );
        }
        
        $result = $this->api_client->get_supplier_info(
            $supplier['api_endpoint'],
            $supplier['supplier_token']
        );
        
        if ($result['success']) {
            return array(
                'success' => true,
                'supplier_info' => $result['data'],
                'message' => 'Connection successful',
            );
        }
        
        return array(
            'success' => false,
            'error' => $result['error'] ?? 'Connection failed',
        );
    }
    
    /**
     * Fetch categories from supplier
     */
    public static function fetch_categories_ajax() {
        check_ajax_referer('importify_merchant_nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        $instance = self::get_instance();
        $result = $instance->fetch_categories($supplier_id);
        
        if ($result['success']) {
            wp_send_json_success($result['data']);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * Fetch categories
     */
    public function fetch_categories($supplier_id) {
        $cache_key = self::SUPPLIER_CACHE_GROUP . $supplier_id . '_categories';
        $cached = wp_cache_get($cache_key);
        
        if (false !== $cached) {
            return array(
                'success' => true,
                'data' => $cached,
            );
        }
        
        $supplier = Importify_Merchant_Settings::get_supplier($supplier_id);
        
        if (!$supplier) {
            return array(
                'success' => false,
                'error' => 'Supplier not found',
            );
        }
        
        $result = $this->api_client->get_product_categories(
            $supplier['api_endpoint'],
            $supplier['supplier_token']
        );
        
        if ($result['success']) {
            wp_cache_set($cache_key, $result['data'], '', self::CACHE_DURATION);
            return array(
                'success' => true,
                'data' => $result['data'],
            );
        }
        
        return $result;
    }
    
    /**
     * Fetch collections via AJAX
     */
    public static function fetch_collections_ajax() {
        check_ajax_referer('importify_merchant_nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        $instance = self::get_instance();
        $result = $instance->fetch_collections($supplier_id);
        
        if ($result['success']) {
            wp_send_json_success($result['data']);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * Fetch collections
     */
    public function fetch_collections($supplier_id) {
        $cache_key = self::SUPPLIER_CACHE_GROUP . $supplier_id . '_collections';
        $cached = wp_cache_get($cache_key);
        
        if (false !== $cached) {
            return array(
                'success' => true,
                'data' => $cached,
            );
        }
        
        $supplier = Importify_Merchant_Settings::get_supplier($supplier_id);
        
        if (!$supplier) {
            return array(
                'success' => false,
                'error' => 'Supplier not found',
            );
        }
        
        $result = $this->api_client->get_product_collections(
            $supplier['api_endpoint'],
            $supplier['supplier_token']
        );
        
        if ($result['success']) {
            wp_cache_set($cache_key, $result['data'], '', self::CACHE_DURATION);
            return array(
                'success' => true,
                'data' => $result['data'],
            );
        }
        
        return $result;
    }
    
    /**
     * Fetch brands via AJAX
     */
    public static function fetch_brands_ajax() {
        check_ajax_referer('importify_merchant_nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        $instance = self::get_instance();
        $result = $instance->fetch_brands($supplier_id);
        
        if ($result['success']) {
            wp_send_json_success($result['data']);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * Fetch brands
     */
    public function fetch_brands($supplier_id) {
        $cache_key = self::SUPPLIER_CACHE_GROUP . $supplier_id . '_brands';
        $cached = wp_cache_get($cache_key);
        
        if (false !== $cached) {
            return array(
                'success' => true,
                'data' => $cached,
            );
        }
        
        $supplier = Importify_Merchant_Settings::get_supplier($supplier_id);
        
        if (!$supplier) {
            return array(
                'success' => false,
                'error' => 'Supplier not found',
            );
        }
        
        $result = $this->api_client->get_product_brands(
            $supplier['api_endpoint'],
            $supplier['supplier_token']
        );
        
        if ($result['success']) {
            wp_cache_set($cache_key, $result['data'], '', self::CACHE_DURATION);
            return array(
                'success' => true,
                'data' => $result['data'],
            );
        }
        
        return $result;
    }
}
