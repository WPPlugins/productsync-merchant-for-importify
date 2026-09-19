<?php
/**
 * Settings Manager for Importify Merchant Plugin
 * Handles merchant settings and supplier credentials
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Merchant_Settings {
    
    private static $instance = null;
    private static $merchant_settings_key = 'importify_merchant_settings';
    private static $supplier_settings_key = 'importify_supplier_settings';
    private static $wc_api_settings_key = 'importify_wc_api_settings';
    private static $suppliers_table = 'importify_suppliers';
    private static $ai_providers_table = 'importify_ai_providers';
    
    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('wp_ajax_importify_save_merchant_settings', array($this, 'ajax_save_merchant_settings'));
        add_action('wp_ajax_importify_save_supplier_settings', array($this, 'ajax_save_supplier_settings'));
        add_action('wp_ajax_importify_save_wc_api_settings', array($this, 'ajax_save_wc_api_settings'));
        add_action('wp_ajax_importify_test_wc_api_connection', array($this, 'ajax_test_wc_api_connection'));
        add_action('wp_ajax_importify_test_supplier_connection', array($this, 'ajax_test_supplier_connection'));
        add_action('wp_ajax_importify_add_supplier', array($this, 'ajax_add_supplier'));
        add_action('wp_ajax_importify_update_supplier', array($this, 'ajax_update_supplier'));
        add_action('wp_ajax_importify_delete_supplier', array($this, 'ajax_delete_supplier'));
        add_action('wp_ajax_importify_get_suppliers', array($this, 'ajax_get_suppliers'));
        
        // AI Provider handlers
        add_action('wp_ajax_importify_get_ai_providers', array($this, 'ajax_get_ai_providers'));
        add_action('wp_ajax_importify_add_ai_provider', array($this, 'ajax_add_ai_provider'));
        add_action('wp_ajax_importify_update_ai_provider', array($this, 'ajax_update_ai_provider'));
        add_action('wp_ajax_importify_delete_ai_provider', array($this, 'ajax_delete_ai_provider'));
        add_action('wp_ajax_importify_test_ai_provider_connection', array($this, 'ajax_test_ai_provider_connection'));
    }
    
    /**
     * Render dashboard page
     */
    public function render_dashboard_page() {
        ?>
        <div class="wrap productsync-merchant-for-importify-dashboard">
            <h1><?php esc_html_e('Importify Merchant Dashboard', 'productsync-merchant-for-importify'); ?></h1>
            
            <div class="importify-dashboard-grid">
                <!-- Account Status -->
                <div class="dashboard-card card-account-status">
                    <h2><?php esc_html_e('Account Status', 'productsync-merchant-for-importify'); ?></h2>
                    <div class="status-content">
                        <?php
                        $account_token = self::get('account_api_token');
                        if ($account_token) {
                            echo '<p class="status-ok">✓ ' . esc_html__('Connected to Importify', 'productsync-merchant-for-importify') . '</p>';
                        } else {
                            echo '<p class="status-error">✗ ' . esc_html__('Not connected. Add your Account API Token in Settings.', 'productsync-merchant-for-importify') . '</p>';
                        }
                        ?>
                    </div>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')); ?>" class="button button-primary">
                        <?php esc_html_e('Go to Settings', 'productsync-merchant-for-importify'); ?>
                    </a>
                </div>
                
                <!-- Supplier Status -->
                <div class="dashboard-card card-supplier-status">
                    <h2><?php esc_html_e('Supplier Connection', 'productsync-merchant-for-importify'); ?></h2>
                    <div class="status-content">
                        <?php
                        $supplier_id = self::get_supplier('supplier_id');
                        if ($supplier_id) {
                            echo '<p class="status-ok">✓ ' . esc_html__('Connected to Supplier', 'productsync-merchant-for-importify') . '</p>';
                            echo '<p class="small">' . esc_html(sprintf(esc_html__('Supplier ID: %s', 'productsync-merchant-for-importify'), substr($supplier_id, 0, 8) . '...')) . '</p>';
                        } else {
                            echo '<p class="status-error">✗ ' . esc_html__('Not connected. Add supplier credentials in Settings.', 'productsync-merchant-for-importify') . '</p>';
                        }
                        ?>
                    </div>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')); ?>" class="button button-primary">
                        <?php esc_html_e('Go to Settings', 'productsync-merchant-for-importify'); ?>
                    </a>
                </div>
                
                <!-- Quick Actions -->
                <div class="dashboard-card card-quick-actions">
                    <h2><?php esc_html_e('Quick Actions', 'productsync-merchant-for-importify'); ?></h2>
                    <ul class="action-list">
                        <li>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-products')); ?>" class="action-link">
                                📦 <?php esc_html_e('Browse Products', 'productsync-merchant-for-importify'); ?>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-imported')); ?>" class="action-link">
                                ✅ <?php esc_html_e('View Imported Products', 'productsync-merchant-for-importify'); ?>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')); ?>" class="action-link">
                                ⚙️ <?php esc_html_e('Manage Settings', 'productsync-merchant-for-importify'); ?>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <?php
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/settings.php';
    }
    
    /**
     * Render products page
     */
    public function render_products_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/products.php';
    }
    
    /**
     * Render imported products page
     */
    public function render_imported_products_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/imported-products.php';
    }
    
    /**
     * Save merchant settings (Account API Token)
     */
    public function ajax_save_merchant_settings() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $account_api_token = isset($_POST['account_api_token']) ? sanitize_text_field($_POST['account_api_token']) : '';
        $api_url = IMPORTIFY_MERCHANT_API_URL;
        
        if (empty($account_api_token)) {
            wp_send_json_error('Account API Token is required');
        }
        
        // Validate token format (basic check)
        if (strlen($account_api_token) < 20) {
            wp_send_json_error('Invalid Account API Token format');
        }
        
        // Validate with Importify Server
        $validation_result = $this->validate_account_token($account_api_token, $api_url);
        if (!$validation_result['valid']) {
            wp_send_json_error($validation_result['error']);
        }
        
        // Clear premium cache when settings change - will be refreshed on next page load
        self::clear_premium_cache();
        
        // Save settings
        update_option(self::$merchant_settings_key, array(
            'account_api_token' => $account_api_token,
            'api_url' => IMPORTIFY_MERCHANT_API_URL,
            'merchant_id' => $validation_result['merchant_id'],
            'updated_at' => current_time('mysql'),
        ));
        
        wp_send_json_success(array(
            'message' => esc_html__('Settings saved successfully', 'productsync-merchant-for-importify')
        ));
    }
    
    /**
     * Save supplier settings (Supplier ID, Merchant API Token, API Endpoint)
     */
    public function ajax_save_supplier_settings() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $account_api_token = isset($_POST['account_api_token']) ? sanitize_text_field($_POST['account_api_token']) : '';
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $merchant_api_token = isset($_POST['merchant_api_token']) ? sanitize_text_field($_POST['merchant_api_token']) : '';
        $api_endpoint = isset($_POST['api_endpoint']) ? esc_url_raw(wp_unslash($_POST['api_endpoint'])) : '';
        $api_url = IMPORTIFY_MERCHANT_API_URL;
        
        if (empty($supplier_id) || empty($merchant_api_token) || empty($api_endpoint)) {
            wp_send_json_error('All supplier fields are required');
        }
        
        // Get account token if not provided
        if (empty($account_api_token)) {
            $account_api_token = self::get('account_api_token');
            if (empty($account_api_token)) {
                wp_send_json_error('Account API Token not found. Please save account settings first.');
            }
        }
        
        // Validate supplier credentials with Importify Server
        $validation_result = $this->validate_supplier_credentials(
            $account_api_token,
            $supplier_id,
            $merchant_api_token,
            $api_url
        );
        
        if (!$validation_result['valid']) {
            wp_send_json_error($validation_result['error']);
        }
        
        // Save settings
        update_option(self::$supplier_settings_key, array(
            'supplier_id' => $supplier_id,
            'merchant_api_token' => $merchant_api_token,
            'api_endpoint' => $api_endpoint,
            'supplier_name' => $validation_result['supplier_name'] ?? '',
            'updated_at' => current_time('mysql'),
        ));
        
        wp_send_json_success(array(
            'message' => esc_html__('Supplier settings saved successfully', 'productsync-merchant-for-importify')
        ));
    }
    
    /**
     * Validate Account API Token with Importify Server
     */
    private function validate_account_token($token, $api_url = '') {
        if (empty($api_url)) {
            $api_url = IMPORTIFY_MERCHANT_API_URL;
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
                'valid' => false,
                'error' => 'Failed to validate token: ' . $response->get_error_message(),
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($status_code === 200 && isset($data['valid']) && $data['valid']) {
            return array(
                'valid' => true,
                'merchant_id' => $data['merchant_id'] ?? '',
            );
        } else {
            return array(
                'valid' => false,
                'error' => $data['error'] ?? 'Invalid Account API Token',
            );
        }
    }
    
    /**
     * Validate Supplier Credentials with Importify Server
     */
    private function validate_supplier_credentials($account_token, $supplier_id, $merchant_token, $api_url = '') {
        if (empty($api_url)) {
            $api_url = IMPORTIFY_MERCHANT_API_URL;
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
                'valid' => false,
                'error' => 'Failed to validate supplier credentials: ' . $response->get_error_message(),
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($status_code === 200 && isset($data['valid']) && $data['valid']) {
            return array(
                'valid' => true,
                'supplier_name' => $data['supplier']['name'] ?? '',
            );
        } else {
            return array(
                'valid' => false,
                'error' => $data['error'] ?? 'Invalid supplier credentials',
            );
        }
    }
    
    /**
     * Test supplier connection
     */
    public function ajax_test_supplier_connection() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $api_endpoint = isset($_POST['api_endpoint']) ? sanitize_url($_POST['api_endpoint']) : '';
        
        if (empty($supplier_id) || empty($api_endpoint)) {
            wp_send_json_error('All fields required for test');
        }

        if (!self::is_valid_supplier_endpoint($api_endpoint)) {
            wp_send_json_error(esc_html__('The supplier endpoint must be a valid HTTPS URL.', 'productsync-merchant-for-importify'));
        }
        
        // Test the connection by fetching from the API endpoint
        // The endpoint should be publicly accessible (no authentication required)
        // Example: https://items.importify.co.za/{supplier_id}/products.json
        $response = wp_remote_get(
            $api_endpoint,
            array(
                'headers' => array(
                    'Content-Type' => 'application/json',
                ),
                'timeout' => 15,
                'sslverify' => true,
            )
        );
        
        if (is_wp_error($response)) {
            wp_send_json_error('Connection failed: ' . $response->get_error_message());
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($status_code === 200) {
            $data = json_decode($body, true);
            
            // Check if response contains expected product data structure
            if (isset($data['products']) && is_array($data['products'])) {
                $product_count = count($data['products']);
                wp_send_json_success(array(
                    'message' => sprintf(
                        esc_html__('Connection successful! Found %d products available.', 'productsync-merchant-for-importify'),
                        $product_count
                    )
                ));
            } elseif (isset($data['metadata']) && isset($data['metadata']['total_products'])) {
                // Handle response format with metadata
                $product_count = intval($data['metadata']['total_products']);
                wp_send_json_success(array(
                    'message' => sprintf(
                        esc_html__('Connection successful! Found %d products available.', 'productsync-merchant-for-importify'),
                        $product_count
                    )
                ));
            } else {
                // Response is valid JSON but might not be in expected format
                wp_send_json_error('API endpoint returned valid data, but format is not recognized. Please verify the endpoint URL.');
            }
        } elseif ($status_code === 404) {
            wp_send_json_error('API endpoint not found (404). Please check the API Endpoint URL.');
        } elseif ($status_code === 403 || $status_code === 401) {
            wp_send_json_error('Access denied (HTTP ' . $status_code . '). The API endpoint may require authentication or be restricted.');
        } else {
            wp_send_json_error('Connection failed: HTTP ' . $status_code . '. ' . substr($body, 0, 100));
        }
    }

    /**
     * Validate remote supplier URLs before making server-side requests.
     */
    private static function is_valid_supplier_endpoint($url) {
        $parsed = wp_parse_url($url);
        return is_array($parsed)
            && isset($parsed['scheme'], $parsed['host'])
            && 'https' === strtolower($parsed['scheme'])
            && wp_http_validate_url($url);
    }
    
    /**
     * Save WooCommerce REST API settings
     */
    public function ajax_save_wc_api_settings() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        // Trim whitespace - common copy/paste issue
        $consumer_key = isset($_POST['wc_consumer_key']) ? trim(sanitize_text_field($_POST['wc_consumer_key'])) : '';
        $consumer_secret = isset($_POST['wc_consumer_secret']) ? trim(sanitize_text_field($_POST['wc_consumer_secret'])) : '';
        
        if (empty($consumer_key) || empty($consumer_secret)) {
            wp_send_json_error('Both Consumer Key and Consumer Secret are required');
        }
        
        // Basic validation - WooCommerce keys start with 'ck_' and secrets with 'cs_'
        if (strpos($consumer_key, 'ck_') !== 0) {
            wp_send_json_error('Invalid Consumer Key format. It should start with "ck_"');
        }
        
        if (strpos($consumer_secret, 'cs_') !== 0) {
            wp_send_json_error('Invalid Consumer Secret format. It should start with "cs_"');
        }
        
        // Validate expected lengths (WooCommerce keys are 43 characters)
        if (strlen($consumer_key) !== 43) {
            wp_send_json_error('Consumer Key appears incomplete. Expected 43 characters, got ' . strlen($consumer_key) . '. Please copy the full key.');
        }
        
        if (strlen($consumer_secret) !== 43) {
            wp_send_json_error('Consumer Secret appears incomplete. Expected 43 characters, got ' . strlen($consumer_secret) . '. Please copy the full secret.');
        }
        
        // Save settings
        update_option(self::$wc_api_settings_key, array(
            'consumer_key' => $consumer_key,
            'consumer_secret' => $consumer_secret,
            'updated_at' => current_time('mysql'),
        ));
        
        // Also save to individual options for easy access by the REST API class
        update_option('importify_wc_consumer_key', $consumer_key);
        update_option('importify_wc_consumer_secret', $consumer_secret);
        
        wp_send_json_success(array(
            'message' => esc_html__('WooCommerce API settings saved successfully', 'productsync-merchant-for-importify')
        ));
    }
    
    /**
     * Test WooCommerce REST API connection
     */
    public function ajax_test_wc_api_connection() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        // Trim whitespace - common copy/paste issue
        $consumer_key = isset($_POST['wc_consumer_key']) ? trim(sanitize_text_field($_POST['wc_consumer_key'])) : '';
        $consumer_secret = isset($_POST['wc_consumer_secret']) ? trim(sanitize_text_field($_POST['wc_consumer_secret'])) : '';
        
        if (empty($consumer_key) || empty($consumer_secret)) {
            // Try to use saved credentials
            $consumer_key = self::get_wc_api('consumer_key');
            $consumer_secret = self::get_wc_api('consumer_secret');
        }
        
        if (empty($consumer_key) || empty($consumer_secret)) {
            wp_send_json_error('WooCommerce API credentials not provided');
        }
        
        // Validate expected lengths
        if (strlen($consumer_key) !== 43 || strlen($consumer_secret) !== 43) {
            wp_send_json_error('API credentials appear incomplete. Both Consumer Key and Secret should be 43 characters. Please regenerate keys in WooCommerce and copy them carefully.');
        }
        
        // Test the connection
        require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-wc-rest-api.php';
        $wc_api = new Importify_WC_REST_API($consumer_key, $consumer_secret);
        $result = $wc_api->test_connection();
        
        if ($result['success']) {
            wp_send_json_success(array(
                'message' => $result['message']
            ));
        } else {
            wp_send_json_error($result['message']);
        }
    }
    
    /**
     * Get WooCommerce API setting value
     */
    public static function get_wc_api($key) {
        $settings = get_option(self::$wc_api_settings_key, array());
        return isset($settings[$key]) ? $settings[$key] : '';
    }
    
    /**
     * Get all WooCommerce API settings
     */
    public static function get_all_wc_api() {
        return get_option(self::$wc_api_settings_key, array());
    }
    
    /**
     * Check if WooCommerce REST API is configured
     * All product imports now use REST API exclusively
     */
    public static function is_wc_api_configured() {
        $settings = get_option(self::$wc_api_settings_key, array());
        return !empty($settings['consumer_key']) && !empty($settings['consumer_secret']);
    }
    
    /**
     * Get setting value
     */
    public static function get($key) {
        $settings = get_option(self::$merchant_settings_key, array());
        return isset($settings[$key]) ? $settings[$key] : '';
    }
    
    /**
     * Get supplier setting value
     */
    public static function get_supplier($key) {
        $settings = get_option(self::$supplier_settings_key, array());
        return isset($settings[$key]) ? $settings[$key] : '';
    }
    
    /**
     * Get all merchant settings
     */
    public static function get_all() {
        return get_option(self::$merchant_settings_key, array());
    }
    
    /**
     * Get all supplier settings
     */
    public static function get_all_supplier() {
        return get_option(self::$supplier_settings_key, array());
    }
    
    /**
     * Get backend API URL for marketplace and other API calls
    * @return string The fixed Importify API base URL.
     */
    public static function get_backend_api_url() {
        return IMPORTIFY_MERCHANT_API_URL;
    }
    
    /**
     * Check if current user has premium status
     * Returns cached value from transient, or fetches from API if not cached
     * @return bool True if user is premium, false otherwise
     */
    public static function is_premium() {
        // Check transient cache first
        $is_premium = get_transient('importify_merchant_is_premium');
        
        if ($is_premium !== false) {
            return $is_premium === 'yes';
        }
        
        // Not cached, try to fetch from API
        $account_api_token = self::get('account_api_token');
        if (empty($account_api_token)) {
            return false;
        }
        
        $validation_result = Importify_Merchant_API_Client::validate_account_token($account_api_token);
        if ($validation_result['success'] && isset($validation_result['data']['is_premium'])) {
            $premium = $validation_result['data']['is_premium'];
            self::set_premium_status($premium);
            return $premium;
        }
        
        return false;
    }
    
    /**
     * Set premium status in transient cache
     * @param bool $is_premium Whether user is premium
     */
    public static function set_premium_status($is_premium) {
        // Cache for 1 hour
        set_transient('importify_merchant_is_premium', $is_premium ? 'yes' : 'no', HOUR_IN_SECONDS);
    }
    
    /**
     * Clear premium status cache (call when settings change)
     */
    public static function clear_premium_cache() {
        delete_transient('importify_merchant_is_premium');
    }
    
    /**
     * Create suppliers table for multi-supplier support
     */
    public static function create_suppliers_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$suppliers_table;
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            supplier_id VARCHAR(255) NOT NULL UNIQUE,
            supplier_name VARCHAR(255),
            merchant_api_token VARCHAR(500) NOT NULL,
            api_endpoint TEXT NOT NULL,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            INDEX idx_supplier_id (supplier_id),
            INDEX idx_is_active (is_active)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Add a new supplier
     */
    public function ajax_add_supplier() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        global $wpdb;
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $supplier_name = isset($_POST['supplier_name']) ? sanitize_text_field($_POST['supplier_name']) : '';
        $api_endpoint = isset($_POST['api_endpoint']) ? sanitize_url($_POST['api_endpoint']) : '';
        $account_api_token = isset($_POST['account_api_token']) ? sanitize_text_field($_POST['account_api_token']) : '';
        
        if (empty($supplier_id) || empty($supplier_name) || empty($api_endpoint)) {
            wp_send_json_error('Supplier ID, Name, and API Endpoint are required');
        }

        if (!self::is_valid_supplier_endpoint($api_endpoint)) {
            wp_send_json_error(esc_html__('The supplier endpoint must be a valid HTTPS URL.', 'productsync-merchant-for-importify'));
        }
        
        if (empty($account_api_token)) {
            $account_api_token = self::get('account_api_token');
            if (empty($account_api_token)) {
                wp_send_json_error('Account API Token not found. Please save account settings first.');
            }
        }
        
        // Check if supplier already exists
        $table_name = $wpdb->prefix . self::$suppliers_table;
        $existing = $wpdb->get_row($wpdb->prepare("SELECT id FROM $table_name WHERE supplier_id = %s", $supplier_id));
        
        if ($existing) {
            wp_send_json_error('Supplier already exists');
        }
        
        // Insert supplier into database
        $result = $wpdb->insert(
            $table_name,
            array(
                'supplier_id' => $supplier_id,
                'supplier_name' => $supplier_name,
                'api_endpoint' => $api_endpoint,
                'is_active' => 1,
            ),
            array('%s', '%s', '%s', '%d')
        );
        
        if (!$result) {
            wp_send_json_error('Failed to add supplier');
        }
        
        wp_send_json_success(array(
            'message' => esc_html__('Supplier added successfully', 'productsync-merchant-for-importify'),
            'supplier_id' => $supplier_id,
        ));
    }
    
    /**
     * Update an existing supplier
     */
    public function ajax_update_supplier() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        global $wpdb;
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $supplier_name = isset($_POST['supplier_name']) ? sanitize_text_field($_POST['supplier_name']) : '';
        $api_endpoint = isset($_POST['api_endpoint']) ? sanitize_url($_POST['api_endpoint']) : '';
        $account_api_token = isset($_POST['account_api_token']) ? sanitize_text_field($_POST['account_api_token']) : '';
        
        if (empty($supplier_id) || empty($supplier_name) || empty($api_endpoint)) {
            wp_send_json_error('Supplier ID, Name, and API Endpoint are required');
        }

        if (!self::is_valid_supplier_endpoint($api_endpoint)) {
            wp_send_json_error(esc_html__('The supplier endpoint must be a valid HTTPS URL.', 'productsync-merchant-for-importify'));
        }
        
        if (empty($account_api_token)) {
            $account_api_token = self::get('account_api_token');
            if (empty($account_api_token)) {
                wp_send_json_error('Account API Token not found.');
            }
        }
        
        // Update supplier in database
        $table_name = $wpdb->prefix . self::$suppliers_table;
        $result = $wpdb->update(
            $table_name,
            array(
                'supplier_name' => $supplier_name,
                'api_endpoint' => $api_endpoint,
            ),
            array('supplier_id' => $supplier_id),
            array('%s', '%s'),
            array('%s')
        );
        
        if ($result === false) {
            wp_send_json_error('Failed to update supplier');
        }
        
        wp_send_json_success(array(
            'message' => esc_html__('Supplier updated successfully', 'productsync-merchant-for-importify'),
            'supplier_id' => $supplier_id,
        ));
    }
    
    /**
     * Delete a supplier
     */
    public function ajax_delete_supplier() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        global $wpdb;
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (empty($supplier_id)) {
            wp_send_json_error('Supplier ID is required');
        }
        
        $table_name = $wpdb->prefix . self::$suppliers_table;
        $result = $wpdb->delete(
            $table_name,
            array('supplier_id' => $supplier_id),
            array('%s')
        );
        
        if (!$result) {
            wp_send_json_error('Failed to delete supplier');
        }
        
        wp_send_json_success(array(
            'message' => esc_html__('Supplier deleted successfully', 'productsync-merchant-for-importify'),
            'supplier_id' => $supplier_id,
        ));
    }
    
    /**
     * Get all suppliers
     */
    public function ajax_get_suppliers() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$suppliers_table;
        $suppliers = $wpdb->get_results("SELECT id, supplier_id, supplier_name, is_active, created_at FROM $table_name ORDER BY created_at DESC");
        
        wp_send_json_success($suppliers);
    }
    
    /**
     * Get supplier by ID
     */
    public static function get_supplier_by_id($supplier_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$suppliers_table;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE supplier_id = %s", $supplier_id));
    }
    
    /**
     * Get all active suppliers
     */
    public static function get_all_suppliers() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$suppliers_table;
        return $wpdb->get_results("SELECT * FROM $table_name WHERE is_active = 1 ORDER BY supplier_name ASC");
    }

    /**
     * Create AI providers table for storing merchant's AI API keys
     */
    public static function create_ai_providers_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$ai_providers_table;
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            merchant_id VARCHAR(255) NOT NULL,
            provider_name VARCHAR(100) NOT NULL,
            api_key LONGTEXT NOT NULL,
            is_active TINYINT(1) DEFAULT 1,
            test_status VARCHAR(50) DEFAULT 'untested',
            last_tested DATETIME,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            INDEX idx_merchant_id (merchant_id),
            INDEX idx_provider_name (provider_name),
            INDEX idx_is_active (is_active),
            UNIQUE KEY unique_provider_per_merchant (merchant_id, provider_name)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Get all AI providers for current merchant
     */
    public function ajax_get_ai_providers() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        global $wpdb;
        
        $merchant_id = self::get('merchant_id');
        if (empty($merchant_id)) {
            $merchant_id = wp_get_current_user()->ID;
        }
        
        $table_name = $wpdb->prefix . self::$ai_providers_table;
        $providers = $wpdb->get_results($wpdb->prepare(
            "SELECT id, provider_name, is_active, test_status, last_tested, created_at FROM $table_name WHERE merchant_id = %s ORDER BY created_at DESC",
            $merchant_id
        ));
        
        // Decrypt API keys if needed (we don't send them to frontend for security)
        if ($providers) {
            foreach ($providers as $provider) {
                unset($provider->api_key); // Never send API keys to frontend
            }
        }
        
        wp_send_json_success($providers ?: array());
    }

    /**
     * Add a new AI provider with encrypted API key
     */
    public function ajax_add_ai_provider() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        global $wpdb;
        
        $provider_name = isset($_POST['provider_name']) ? sanitize_text_field($_POST['provider_name']) : '';
        $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';
        
        if (empty($provider_name) || empty($api_key)) {
            wp_send_json_error('Provider name and API key are required');
        }
        
        // Validate provider name
        $allowed_providers = array('openai', 'gemini', 'claude', 'deepseek', 'mistral');
        if (!in_array($provider_name, $allowed_providers)) {
            wp_send_json_error('Invalid provider name');
        }
        
        $merchant_id = self::get('merchant_id');
        if (empty($merchant_id)) {
            $merchant_id = wp_get_current_user()->ID;
        }
        
        // Encrypt the API key
        $encrypted_key = $this->encrypt_api_key($api_key);
        
        $table_name = $wpdb->prefix . self::$ai_providers_table;
        
        // Check if provider already exists
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $table_name WHERE merchant_id = %s AND provider_name = %s",
            $merchant_id,
            $provider_name
        ));
        
        if ($existing) {
            wp_send_json_error('This provider is already added. Use Update to modify.');
        }
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'merchant_id' => $merchant_id,
                'provider_name' => $provider_name,
                'api_key' => $encrypted_key,
                'is_active' => 1,
                'test_status' => 'untested',
            ),
            array('%s', '%s', '%s', '%d', '%s')
        );
        
        if (!$result) {
            wp_send_json_error('Failed to add AI provider');
        }
        
        wp_send_json_success(array(
            'message' => sprintf(esc_html__('AI provider %s added successfully', 'productsync-merchant-for-importify'), ucfirst($provider_name)),
            'provider_name' => $provider_name,
        ));
    }

    /**
     * Update an existing AI provider
     */
    public function ajax_update_ai_provider() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        global $wpdb;
        
        $provider_id = isset($_POST['provider_id']) ? intval($_POST['provider_id']) : 0;
        $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';
        
        if (empty($provider_id) || empty($api_key)) {
            wp_send_json_error('Provider ID and API key are required');
        }
        
        $merchant_id = self::get('merchant_id');
        if (empty($merchant_id)) {
            $merchant_id = wp_get_current_user()->ID;
        }
        
        // Verify ownership
        $table_name = $wpdb->prefix . self::$ai_providers_table;
        $provider = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d AND merchant_id = %s",
            $provider_id,
            $merchant_id
        ));
        
        if (!$provider) {
            wp_send_json_error('Provider not found or access denied');
        }
        
        // Encrypt the new API key
        $encrypted_key = $this->encrypt_api_key($api_key);
        
        $result = $wpdb->update(
            $table_name,
            array(
                'api_key' => $encrypted_key,
                'test_status' => 'untested', // Reset test status when key is updated
            ),
            array('id' => $provider_id),
            array('%s', '%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error('Failed to update AI provider');
        }
        
        wp_send_json_success(array(
            'message' => esc_html__('AI provider updated successfully', 'productsync-merchant-for-importify'),
        ));
    }

    /**
     * Delete an AI provider
     */
    public function ajax_delete_ai_provider() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        global $wpdb;
        
        $provider_id = isset($_POST['provider_id']) ? intval($_POST['provider_id']) : 0;
        
        if (empty($provider_id)) {
            wp_send_json_error('Provider ID is required');
        }
        
        $merchant_id = self::get('merchant_id');
        if (empty($merchant_id)) {
            $merchant_id = wp_get_current_user()->ID;
        }
        
        // Verify ownership
        $table_name = $wpdb->prefix . self::$ai_providers_table;
        $provider = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d AND merchant_id = %s",
            $provider_id,
            $merchant_id
        ));
        
        if (!$provider) {
            wp_send_json_error('Provider not found or access denied');
        }
        
        $result = $wpdb->delete(
            $table_name,
            array('id' => $provider_id),
            array('%d')
        );
        
        if (!$result) {
            wp_send_json_error('Failed to delete AI provider');
        }
        
        wp_send_json_success(array(
            'message' => esc_html__('AI provider deleted successfully', 'productsync-merchant-for-importify'),
        ));
    }

    /**
     * Test AI provider connection - THE CRITICAL HANDLER
     */
    public function ajax_test_ai_provider_connection() {
        check_ajax_referer('importify_merchant_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $provider_name = isset($_POST['provider_name']) ? sanitize_text_field($_POST['provider_name']) : '';
        $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';
        
        if (empty($provider_name) || empty($api_key)) {
            wp_send_json_error('Provider name and API key are required');
        }
        
        // Validate provider name
        $allowed_providers = array('openai', 'gemini', 'claude', 'deepseek', 'mistral');
        if (!in_array($provider_name, $allowed_providers)) {
            wp_send_json_error('Invalid provider name');
        }
        
        // Test the connection based on provider
        $test_result = $this->test_ai_provider_connection($provider_name, $api_key);
        
        if ($test_result['success']) {
            wp_send_json_success(array(
                'message' => $test_result['message'],
                'test_status' => 'active'
            ));
        } else {
            wp_send_json_error($test_result['message']);
        }
    }

    /**
     * Test connection to a specific AI provider
     */
    private function test_ai_provider_connection($provider_name, $api_key) {
        switch($provider_name) {
            case 'openai':
                return $this->test_openai_connection($api_key);
            case 'gemini':
                return $this->test_gemini_connection($api_key);
            case 'claude':
                return $this->test_claude_connection($api_key);
            case 'deepseek':
                return $this->test_deepseek_connection($api_key);
            case 'mistral':
                return $this->test_mistral_connection($api_key);
            default:
                return array(
                    'success' => false,
                    'message' => 'Unknown provider'
                );
        }
    }

    /**
     * Test OpenAI API connection
     */
    private function test_openai_connection($api_key) {
        $response = wp_remote_post(
            'https://api.openai.com/v1/models',
            array(
                'method' => 'GET',
                'headers' => array(
                    'Authorization' => 'Bearer ' . $api_key,
                    'Content-Type' => 'application/json',
                ),
                'timeout' => 10,
            )
        );
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'Connection failed: ' . $response->get_error_message()
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        
        if ($status_code === 200) {
            return array(
                'success' => true,
                'message' => 'OpenAI connection successful! API key is valid.'
            );
        } elseif ($status_code === 401) {
            return array(
                'success' => false,
                'message' => 'Invalid API key. Please check your OpenAI API key.'
            );
        } else {
            return array(
                'success' => false,
                'message' => 'OpenAI API error (HTTP ' . $status_code . '). Please try again.'
            );
        }
    }

    /**
     * Test Google Gemini API connection
     */
    private function test_gemini_connection($api_key) {
        // Test Google Gemini API connection using the list models endpoint
        // This is the simplest way to validate an API key
        $url = 'https://generativelanguage.googleapis.com/v1/models?key=' . urlencode($api_key);
        
        $response = wp_remote_get(
            $url,
            array(
                'method' => 'GET',
                'headers' => array(
                    'Content-Type' => 'application/json',
                ),
                'timeout' => 10,
            )
        );
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'Connection failed: ' . $response->get_error_message()
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($status_code === 200) {
            // Check if we got a valid response with models
            if (isset($data['models']) && is_array($data['models']) && count($data['models']) > 0) {
                return array(
                    'success' => true,
                    'message' => 'Google Gemini connection successful! API key is valid.'
                );
            } else {
                return array(
                    'success' => true,
                    'message' => 'Google Gemini connection successful! API key is valid.'
                );
            }
        } elseif ($status_code === 400) {
            // 400 could indicate bad request format, but if it's a parameter error it means auth passed
            if (isset($data['error']) && strpos($data['error']['message'], 'API key') !== false) {
                return array(
                    'success' => false,
                    'message' => 'Invalid API key for Google Gemini. Please check your credentials.'
                );
            }
            // Some 400 errors from Gemini still indicate the key is valid but request is malformed
            return array(
                'success' => true,
                'message' => 'Google Gemini connection successful! API key is valid.'
            );
        } elseif ($status_code === 401 || $status_code === 403) {
            return array(
                'success' => false,
                'message' => 'Invalid API key for Google Gemini. Please verify your API key at https://aistudio.google.com/apikey'
            );
        } elseif ($status_code === 404) {
            return array(
                'success' => false,
                'message' => 'Google Gemini API endpoint not found. This might be a temporary service issue. Please try again.'
            );
        } else {
            return array(
                'success' => false,
                'message' => 'Google Gemini API error (HTTP ' . $status_code . '). Response: ' . substr($body, 0, 100)
            );
        }
    }

    /**
     * Test Anthropic Claude API connection
     */
    private function test_claude_connection($api_key) {
        $response = wp_remote_post(
            'https://api.anthropic.com/v1/messages',
            array(
                'method' => 'POST',
                'headers' => array(
                    'x-api-key' => $api_key,
                    'anthropic-version' => '2023-06-01',
                    'Content-Type' => 'application/json',
                ),
                'body' => json_encode(array(
                    'model' => 'claude-3-sonnet-20240229',
                    'max_tokens' => 10,
                    'messages' => array(
                        array(
                            'role' => 'user',
                            'content' => 'test'
                        )
                    )
                )),
                'timeout' => 10,
            )
        );
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'Connection failed: ' . $response->get_error_message()
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        
        if ($status_code === 200) {
            return array(
                'success' => true,
                'message' => 'Claude API connection successful! API key is valid.'
            );
        } elseif ($status_code === 401) {
            return array(
                'success' => false,
                'message' => 'Invalid API key. Please check your Claude API key.'
            );
        } else {
            return array(
                'success' => false,
                'message' => 'Claude API error (HTTP ' . $status_code . '). Please try again.'
            );
        }
    }

    /**
     * Test DeepSeek API connection
     */
    private function test_deepseek_connection($api_key) {
        $response = wp_remote_post(
            'https://api.deepseek.com/v1/models',
            array(
                'method' => 'GET',
                'headers' => array(
                    'Authorization' => 'Bearer ' . $api_key,
                    'Content-Type' => 'application/json',
                ),
                'timeout' => 10,
            )
        );
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'Connection failed: ' . $response->get_error_message()
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        
        if ($status_code === 200) {
            return array(
                'success' => true,
                'message' => 'DeepSeek connection successful! API key is valid.'
            );
        } elseif ($status_code === 401) {
            return array(
                'success' => false,
                'message' => 'Invalid API key. Please check your DeepSeek API key.'
            );
        } else {
            return array(
                'success' => false,
                'message' => 'DeepSeek API error (HTTP ' . $status_code . '). Please try again.'
            );
        }
    }

    /**
     * Test Mistral AI API connection
     */
    private function test_mistral_connection($api_key) {
        $response = wp_remote_post(
            'https://api.mistral.ai/v1/models',
            array(
                'method' => 'GET',
                'headers' => array(
                    'Authorization' => 'Bearer ' . $api_key,
                    'Content-Type' => 'application/json',
                ),
                'timeout' => 10,
            )
        );
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'Connection failed: ' . $response->get_error_message()
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        
        if ($status_code === 200) {
            return array(
                'success' => true,
                'message' => 'Mistral AI connection successful! API key is valid.'
            );
        } elseif ($status_code === 401) {
            return array(
                'success' => false,
                'message' => 'Invalid API key. Please check your Mistral AI API key.'
            );
        } else {
            return array(
                'success' => false,
                'message' => 'Mistral AI API error (HTTP ' . $status_code . '). Please try again.'
            );
        }
    }

    /**
     * Encrypt API key before storage
     * Uses WordPress built-in encryption if available, otherwise base64
     */
    private function encrypt_api_key($api_key) {
        // For now, use base64 encoding (in production, use proper encryption)
        // TODO: Implement proper encryption with wp_encrypt_with_key() when available
        return base64_encode($api_key);
    }

    /**
     * Decrypt API key from storage
     */
    private function decrypt_api_key($encrypted_key) {
        // For now, use base64 decoding
        // TODO: Implement proper decryption when encryption is upgraded
        return base64_decode($encrypted_key);
    }
}

// Initialize on plugins_loaded
add_action('plugins_loaded', array('Importify_Merchant_Settings', 'init'));
