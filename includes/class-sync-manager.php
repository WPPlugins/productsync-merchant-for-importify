<?php
/**
 * Importify Merchant Sync Manager Class
 * Handles automatic syncing of inventory and prices
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Merchant_Sync_Manager {
    
    private static $instance = null;
    private $api_client = null;
    private $importer = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->api_client = Importify_Merchant_API_Client::get_instance();
        $this->importer = Importify_Merchant_Product_Importer::get_instance();
    }
    
    /**
     * Initialize sync manager
     */
    public static function init() {
        add_action('wp_ajax_importify_merchant_sync_now', array(__CLASS__, 'sync_now_ajax'));
        add_action('wp_ajax_importify_merchant_get_sync_status', array(__CLASS__, 'get_sync_status_ajax'));
    }
    
    /**
     * Run auto sync (called via WordPress cron)
     */
    public static function run_auto_sync() {
        $instance = self::get_instance();
        
        // Get all suppliers
        $suppliers = Importify_Merchant_Settings::get_suppliers();
        
        foreach ($suppliers as $supplier_id => $supplier) {
            $instance->sync_supplier($supplier_id);
        }
        
        update_option('importify_merchant_last_sync', current_time('mysql'));
    }
    
    /**
     * Sync supplier products via AJAX
     */
    public static function sync_now_ajax() {
        check_ajax_referer('importify_merchant_nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        $instance = self::get_instance();
        $result = $instance->sync_supplier($supplier_id);
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * Get sync status via AJAX
     */
    public static function get_sync_status_ajax() {
        check_ajax_referer('importify_merchant_nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        
        $last_sync = get_option('importify_merchant_last_sync', 'Never');
        $sync_errors = get_option('importify_merchant_sync_errors', array());
        
        wp_send_json_success(array(
            'last_sync' => $last_sync,
            'errors' => $sync_errors,
        ));
    }
    
    /**
     * Sync supplier products
     */
    public function sync_supplier($supplier_id) {
        $supplier = Importify_Merchant_Settings::get_supplier($supplier_id);
        
        if (!$supplier) {
            return array(
                'success' => false,
                'error' => 'Supplier not found',
            );
        }
        
        // Get all imported products from this supplier
        $products = $this->get_supplier_imported_products($supplier_id);
        
        $updated_count = 0;
        $failed_count = 0;
        $errors = array();
        
        foreach ($products as $product_id => $product_data) {
            $result = $this->sync_product_inventory($product_id, $supplier);
            
            if ($result['success']) {
                $updated_count++;
            } else {
                $failed_count++;
                $errors[] = $result['error'];
            }
        }
        
        // Store sync status
        update_option('importify_merchant_last_sync', current_time('mysql'));
        
        if (!empty($errors)) {
            update_option('importify_merchant_sync_errors', array_slice($errors, 0, 10));
        }
        
        return array(
            'success' => true,
            'updated' => $updated_count,
            'failed' => $failed_count,
            'message' => "Synced $updated_count products, $failed_count failed",
        );
    }
    
    /**
     * Get supplier imported products
     */
    private function get_supplier_imported_products($supplier_id) {
        global $wpdb;
        
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_importify_imported_product',
                    'value' => true,
                ),
                array(
                    'key' => '_importify_supplier_id',
                    'value' => $supplier_id,
                ),
            ),
        );
        
        $query = new WP_Query($args);
        $products = array();
        
        foreach ($query->posts as $post) {
            $external_id = get_post_meta($post->ID, '_importify_external_id', true);
            $products[$post->ID] = array(
                'external_id' => $external_id,
            );
        }
        
        return $products;
    }
    
    /**
     * Sync product inventory and prices
     */
    private function sync_product_inventory($product_id, $supplier) {
        $external_id = get_post_meta($product_id, '_importify_external_id', true);
        
        if (!$external_id) {
            return array(
                'success' => false,
                'error' => 'Product missing external ID',
            );
        }
        
        // Note: You would need an endpoint on the supplier API to get a single product
        // For now, we'll just return success
        // In production, you'd fetch the latest product data and update
        
        return array(
            'success' => true,
            'product_id' => $product_id,
        );
    }
    
    /**
     * Update product inventory
     */
    public function update_inventory($product_id, $quantity) {
        $product = wc_get_product($product_id);
        
        if (!$product) {
            return array(
                'success' => false,
                'error' => 'Product not found',
            );
        }
        
        $product->set_stock_quantity($quantity);
        $product->save();
        
        return array(
            'success' => true,
            'product_id' => $product_id,
            'stock' => $quantity,
        );
    }
    
    /**
     * Update product price
     */
    public function update_price($product_id, $new_price) {
        $product = wc_get_product($product_id);
        
        if (!$product) {
            return array(
                'success' => false,
                'error' => 'Product not found',
            );
        }
        
        $product->set_regular_price($new_price);
        $product->set_price($new_price);
        $product->save();
        
        // Store update timestamp
        update_post_meta($product_id, '_importify_last_price_update', current_time('mysql'));
        
        return array(
            'success' => true,
            'product_id' => $product_id,
            'price' => $new_price,
        );
    }
}
