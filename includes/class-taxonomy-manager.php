<?php
/**
 * Taxonomy Manager for Importify Merchant Plugin
 * Fetches and manages taxonomy filters from supplier
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Merchant_Taxonomy_Manager {
    
    private static $instance = null;
    private $api_client;
    
    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->api_client = new Importify_Merchant_API_Client();
        
        // AJAX handlers
        add_action('wp_ajax_importify_get_supplier_taxonomies', array($this, 'ajax_get_supplier_taxonomies'));
        add_action('wp_ajax_importify_search_products_by_taxonomy', array($this, 'ajax_search_products_by_taxonomy'));
    }
    
    /**
     * Get all taxonomies from supplier
     */
    public function get_supplier_taxonomies() {
        $categories = $this->api_client->get_categories();
        $brands = $this->api_client->get_brands();
        $collections = $this->api_client->get_collections();
        
        return array(
            'categories' => $categories['success'] ? $categories['data'] : array(),
            'brands' => $brands['success'] ? $brands['data'] : array(),
            'collections' => $collections['success'] ? $collections['data'] : array(),
        );
    }
    
    /**
     * Get products filtered by taxonomy
     */
    public function get_products_by_taxonomy($taxonomy_type, $taxonomy_value, $page = 1, $per_page = 50) {
        $filters = array();
        
        switch ($taxonomy_type) {
            case 'category':
                $filters['category'] = $taxonomy_value;
                break;
            case 'brand':
                $filters['brand'] = $taxonomy_value;
                break;
            case 'collection':
                $filters['collection'] = $taxonomy_value;
                break;
        }
        
        return $this->api_client->get_products($page, $per_page, $filters);
    }
    
    /**
     * Get available sort options
     */
    public function get_sort_options() {
        return array(
            'newest' => esc_html__('Date Added (Newest)', 'productsync-merchant-for-importify'),
            'oldest' => esc_html__('Date Added (Oldest)', 'productsync-merchant-for-importify'),
            'price-low' => esc_html__('Price (Low to High)', 'productsync-merchant-for-importify'),
            'price-high' => esc_html__('Price (High to Low)', 'productsync-merchant-for-importify'),
            'name-asc' => esc_html__('Name (A-Z)', 'productsync-merchant-for-importify'),
            'name-desc' => esc_html__('Name (Z-A)', 'productsync-merchant-for-importify'),
        );
    }
    
    /**
     * AJAX: Get supplier taxonomies
     */
    public function ajax_get_supplier_taxonomies() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $taxonomies = $this->get_supplier_taxonomies();
        $sort_options = $this->get_sort_options();
        
        wp_send_json_success(array(
            'taxonomies' => $taxonomies,
            'sort_options' => $sort_options,
        ));
    }
    
    /**
     * AJAX: Search products by taxonomy
     */
    public function ajax_search_products_by_taxonomy() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $taxonomy_type = isset($_POST['taxonomy_type']) ? sanitize_text_field($_POST['taxonomy_type']) : '';
        $taxonomy_value = isset($_POST['taxonomy_value']) ? sanitize_text_field($_POST['taxonomy_value']) : '';
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = isset($_POST['per_page']) ? intval($_POST['per_page']) : 50;
        
        if (!$taxonomy_type || !$taxonomy_value) {
            wp_send_json_error('Taxonomy type and value required');
        }
        
        $result = $this->get_products_by_taxonomy($taxonomy_type, $taxonomy_value, $page, $per_page);
        
        if ($result['success']) {
            wp_send_json_success($result['data']);
        } else {
            wp_send_json_error($result['error']);
        }
    }
}
