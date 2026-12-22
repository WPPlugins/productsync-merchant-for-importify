<?php
/**
 * Plugin Name: ProductSync Merchant for Importify
 * Description: Import unlimited products on demand from any B2B supplier or marketplace. Review supplier stock and price updates from your WooCommerce dashboard.
 * Version: 2.0.11
 * Author: Importify
 * Author URI: https://importify.co.za
 * License: GPL v2 or later
 * Text Domain: productsync-merchant-for-importify
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Define plugin constants
define('IMPORTIFY_MERCHANT_VERSION', '2.0.9');
define('IMPORTIFY_MERCHANT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('IMPORTIFY_MERCHANT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('IMPORTIFY_MERCHANT_API_URL', 'https://importify.co.za/api');

register_activation_hook(__FILE__, 'importify_merchant_activate');

// Woocommerce Compatibility for HPOS
add_action( 'before_woocommerce_init', function() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

// Check if WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    add_action('admin_notices', 'importify_merchant_woocommerce_missing_notice');
    return;
}

function importify_merchant_woocommerce_missing_notice() {
    ?>
    <div class="error">
        <p><?php esc_html_e('ProductSync Merchant for Importify requires WooCommerce to be installed and active.', 'productsync-merchant-for-importify'); ?></p>
    </div>
    <?php
}



// Include required files
require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-api-client.php';
require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-product-importer.php';
require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-settings.php';
require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-taxonomy-manager.php';
require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-ajax-handlers.php';
require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-wc-rest-api.php';
require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-seo-manager.php';
require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-s3-image-handler.php';
require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/dynamic_helper.php';

// Initialize the plugin
class Importify_Merchant {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));

        // Enqueue admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // Add settings link on plugins page
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'add_settings_link'));

        // Initialize components
        add_action('init', array($this, 'init_components'));

        // Ensure database tables exist
        add_action('admin_init', array($this, 'ensure_database_tables'));

        // Auto-draft published products when their stock becomes unavailable.
        add_action('woocommerce_product_set_stock_status', 'importify_auto_draft_out_of_stock_product', 10, 3);
        add_action('woocommerce_variation_set_stock_status', 'importify_auto_draft_out_of_stock_product', 10, 3);

        // Add Sales & Stock Insights submenu
        //add_action('admin_menu', array($this, 'add_insights_menu'));
        // Add duplicate product finder submenu
        //add_action('admin_menu', array($this, 'add_product_duplicate_finder_menu'));
        // Add upgrade submenu
        //add_action('admin_menu', array($this, 'add_upgrade_menu'));
    }

    public function ensure_database_tables() {
        $installed_version = get_option('importify_merchant_version', '0.0.0');
        if (version_compare($installed_version, IMPORTIFY_MERCHANT_VERSION, '>=')) {
            return;
        }

        Importify_Merchant_Settings::create_suppliers_table();
        Importify_Merchant_Settings::create_ai_providers_table();
        require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/dynamic_helper.php';
        importify_merchant_create_dynamic_pricing_tables();

        global $wpdb;
        $required_tables = array(
            $wpdb->prefix . 'importify_suppliers',
            $wpdb->prefix . 'importify_ai_providers',
            $wpdb->prefix . 'dynamic_pricing_rules',
            $wpdb->prefix . 'dynamic_pricing_rule_variations',
            $wpdb->prefix . 'dynamic_price_history',
        );
        $tables_ready = true;
        foreach ($required_tables as $table_name) {
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) !== $table_name) {
                $tables_ready = false;
                break;
            }
        }

        if ($tables_ready) {
            update_option('importify_merchant_version', IMPORTIFY_MERCHANT_VERSION);
        }
    }

    public function init_components() {
        Importify_Merchant_Settings::init();
        Importify_Merchant_Taxonomy_Manager::init();
        remove_action('wp_ajax_importify_merchant_fetch_products', 'importify_merchant_fetch_products_handler');
        Importify_Merchant_AJAX_Handlers::init();
        Importify_SEO_Manager::init();
    }

    public function add_admin_menu() {
        // Main menu
        add_menu_page(
            esc_html__('Importify Merchant', 'productsync-merchant-for-importify'),
            esc_html__('Importify', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify',
            array($this, 'render_dashboard_page'),
            'dashicons-download',
            56
        );

        // Settings submenu
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Settings', 'productsync-merchant-for-importify'),
            esc_html__('Settings', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-settings',
            array($this, 'render_settings_page')
        );

        // Browse & Import Products submenu
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Browse & Import Products', 'productsync-merchant-for-importify'),
            esc_html__('Browse Products', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-products',
            array($this, 'render_products_page')
        );

        // Imported Products submenu
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Manage Imported Products', 'productsync-merchant-for-importify'),
            esc_html__('Imported Products', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-imported',
            array($this, 'render_imported_page')
        );

        // Products SEO submenu
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Products SEO', 'productsync-merchant-for-importify'),
            esc_html__('Products SEO', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-seo',
            array($this, 'render_seo_page')
        );

        //  Duplicate Product Finder submenu
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Duplicate Product Finder', 'productsync-merchant-for-importify'),
            esc_html__('Duplicate Finder', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-duplicate-finder',
            array($this, 'render_duplicate_finder_page')
        );

        // Temporarily hidden while Dynamic Pricing is being fixed.
        // add_submenu_page(
        //     'productsync-merchant-for-importify',
        //     esc_html__('Dynamic Pricing Rules', 'productsync-merchant-for-importify'),
        //     esc_html__('Dynamic Pricing', 'productsync-merchant-for-importify'),
        //     'manage_woocommerce',
        //     'productsync-merchant-for-importify-dynamic-pricing',
        //     array($this, 'render_dynamic_pricing_page')
        // );

        // Bulk Editing submenu
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Bulk Editing', 'productsync-merchant-for-importify'),
            esc_html__('Bulk Editing', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-bulk-editing',
            array($this, 'render_bulk_editing_page')
        );

        // Disable out of stock products submenu
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Disable Out of Stock Products', 'productsync-merchant-for-importify'),
            esc_html__('Products Out of Stock', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-disable-stock',
            array($this, 'render_disable_stock_page')
        );

        // Add Sales & Stock Insights submenu
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Sales & Stock Insights', 'productsync-merchant-for-importify'),
            esc_html__('Sales & Stock Insights', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-insights',
            array($this, 'render_insights_page')
        );

        // Help Center submenu WordPress Menu Removed
        //add_submenu_page(
        //    'productsync-merchant-for-importify',
        //    esc_html__('Help Center', 'productsync-merchant-for-importify'),
        //    esc_html__('Help Center', 'productsync-merchant-for-importify'),
        //    'manage_woocommerce',
        //   'productsync-merchant-for-importify-help-center',
        //   array($this, 'render_help_center_page')
        //);

        // Upgrade submenu - only show for non-premium users
        if (!Importify_Merchant_Settings::is_premium()) {
            add_submenu_page(
                'productsync-merchant-for-importify',
                esc_html__('Upgrade Importify Merchant', 'productsync-merchant-for-importify'),
                '<span style="color: #f59e0b; font-weight: bold;">⭐ ' . esc_html__('Upgrade', 'productsync-merchant-for-importify') . '</span>',
                'manage_woocommerce',
                'productsync-merchant-for-importify-upgrade',
                array($this, 'render_upgrade_page')
            );
        }

        // Closing bracket below. Do don't remove. Add menus above this.
    }

    public function enqueue_admin_assets($hook) {
    // Only load on our plugin pages
    if (strpos($hook, 'productsync-merchant-for-importify') === false && strpos($hook, 'importify-test-import') === false) {
        return;
    }

    // Enqueue bundled Tailwind CSS and Font Awesome locally
    wp_enqueue_style('tailwind-css', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/vendor/tailwind.min.css', array(), '2.2.19');
    wp_enqueue_style('font-awesome', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/vendor/font-awesome.min.css', array(), '6.4.0');
    if (strpos($hook, 'suppliers') !== false || strpos($hook, 'dynamic-pricing') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-admin-pages', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/admin-pages.css', array(), IMPORTIFY_MERCHANT_VERSION);
    }
    if (strpos($hook, 'suppliers') !== false) {
        wp_enqueue_script('productsync-merchant-for-importify-suppliers', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/suppliers.js', array('jquery', 'productsync-merchant-for-importify-admin'), IMPORTIFY_MERCHANT_VERSION, true);
    }
    if (strpos($hook, 'dynamic-pricing') !== false) {
        wp_enqueue_script('productsync-merchant-for-importify-dynamic-pricing', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/dynamic-pricing.js', array(), IMPORTIFY_MERCHANT_VERSION, true);
    }
    // Settings page JS
    if (strpos($hook, 'settings') !== false) {
        wp_enqueue_script('productsync-merchant-for-importify-settings', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/settings.js', array('productsync-merchant-for-importify-admin'), IMPORTIFY_MERCHANT_VERSION, true);
    }
    // Settings page style
    if (strpos($hook,'settings') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-settings', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/settings.css', array(), IMPORTIFY_MERCHANT_VERSION);
    }
    // Browse & Import Products page JS
    if (strpos($hook, 'page_productsync-merchant-for-importify-products') !== false) {
        wp_enqueue_script('productsync-merchant-for-importify-products', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/products.js', array('jquery'), IMPORTIFY_MERCHANT_VERSION, true);
    }
    // Browse Page JS
    if (strpos($hook, 'page_productsync-merchant-for-importify-products') !== false) {
        wp_enqueue_script('productsync-merchant-for-importify-browse', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/browse.js', array('jquery'), IMPORTIFY_MERCHANT_VERSION, true);
    }
    // Browse Page style
    if (strpos($hook, 'page_productsync-merchant-for-importify-products') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-browse', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/browse.css', array(), IMPORTIFY_MERCHANT_VERSION);
    }
    // Imported page JS
    if (strpos($hook, 'imported') !== false) {
        wp_enqueue_script('productsync-merchant-for-importify-imported', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/imported.js', array('jquery', 'productsync-merchant-for-importify-admin'), IMPORTIFY_MERCHANT_VERSION, true);
        wp_localize_script('productsync-merchant-for-importify-imported', 'importifyImported', array(
            'currencySymbol' => get_woocommerce_currency_symbol(),
            'editProductUrl' => admin_url('post.php?action=edit&post=')
        ));
    }
    // Imported Page Style
    if (strpos($hook, 'imported') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-imported', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/imported.css', array(), IMPORTIFY_MERCHANT_VERSION);
    }
    // Dashboard Style
    if (strpos($hook, 'toplevel_page_productsync-merchant-for-importify') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-dashboard', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/dashboard.css', array(), IMPORTIFY_MERCHANT_VERSION);
    }
    // SEO Page style
    if (strpos($hook, 'seo') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-seo', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/seo.css', array(), IMPORTIFY_MERCHANT_VERSION);
    }
    // SEO page JS
    if (strpos($hook, 'seo') !== false) {
        wp_enqueue_script('productsync-merchant-for-importify-seo', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/seo.js', array('jquery', 'productsync-merchant-for-importify-admin'), IMPORTIFY_MERCHANT_VERSION, true);
        wp_localize_script('productsync-merchant-for-importify-seo', 'importifySeo', array(
            'siteUrl' => get_site_url(),
            'siteName' => get_bloginfo('name')
        ));
    }
    // Helpcenter page Style
    if (strpos($hook, 'helpcenter') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-helpcenter', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/helpcenter.css', array(), IMPORTIFY_MERCHANT_VERSION);
    }
    // Helpcenter page JS
    if (strpos($hook, 'helpcenter') !== false) {
        wp_enqueue_script('productsync-merchant-for-importify-helpcenter', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/helpcenter.js', array('jquery'), IMPORTIFY_MERCHANT_VERSION, true);
    }
    // Bulk Editing Page Style
    if (strpos($hook, 'bulk-editing') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-bulk-editing', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/bulk_editing.css', array(), IMPORTIFY_MERCHANT_VERSION);
    }
    // Bulk Editing Page JS
    if (strpos($hook, 'bulk-editing') !== false) {
        wp_enqueue_script('productsync-merchant-for-importify-bulk-editing', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/bulk_editing.js', array('jquery'), IMPORTIFY_MERCHANT_VERSION, true);
    }
    // Duplicate Product Finder Page Style
    if (strpos($hook, 'productsync-merchant-for-importify-duplicate-finder') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-duplicate_product_finder', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/duplicate_product_finder.css', array(), IMPORTIFY_MERCHANT_VERSION);
        wp_enqueue_script('productsync-merchant-for-importify-duplicate_product_finder', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/duplicate_product_finder.js', array(), IMPORTIFY_MERCHANT_VERSION, true);
    }
    if (strpos($hook, 'productsync-merchant-for-importify-insights') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-google-fonts', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/vendor/google-fonts-inter.css', array(), IMPORTIFY_MERCHANT_VERSION);
    }
    if (strpos($hook, 'productsync-merchant-for-importify-upgrade') !== false) {
        wp_enqueue_style('productsync-merchant-for-importify-upgrade-tailwind', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/vendor/tailwind.min.css', array(), '2.2.19');
    }
    if (strpos($hook, 'importify-test-import') !== false) {
        wp_enqueue_script('productsync-merchant-for-importify-test-import', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/test-import.js', array('productsync-merchant-for-importify-admin'), IMPORTIFY_MERCHANT_VERSION, true);
    }

    // Existing plugin assets
    wp_enqueue_style('productsync-merchant-for-importify-admin', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/css/admin.css', array(), IMPORTIFY_MERCHANT_VERSION);
    wp_enqueue_script('productsync-merchant-for-importify-admin', IMPORTIFY_MERCHANT_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), IMPORTIFY_MERCHANT_VERSION, true);

        // Localize script with data
        wp_localize_script('productsync-merchant-for-importify-admin', 'importifyMerchant', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('importify_merchant_nonce'),
            'apiUrl' => IMPORTIFY_MERCHANT_API_URL,
            'hasSuppliers' => !empty(Importify_Merchant_Settings::get_all_suppliers())
        ));
    }

    public function add_settings_link($links) {
        $settings_link = '<a href="' . admin_url('admin.php?page=productsync-merchant-for-importify-settings') . '">' . esc_html__('Settings', 'productsync-merchant-for-importify') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }

    public function render_dashboard_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/dashboard.php';
    }

    public function render_products_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/products.php';
    }

    public function render_imported_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/imported.php';
    }

    public function render_dynamic_pricing_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/dynamic_pricing.php';
    }

    public function render_bulk_editing_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/bulk_editing.php';
    }

    public function render_seo_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/seo.php';
    }

    // Help Center WordPress Menu Removed
    //public function render_help_center_page() {
    //    include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/helpcenter.php';
    //}

    public function render_settings_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/settings.php';
    }

    // Render Sales & Stock Insights page
    public function render_insights_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/insights.php';
    }

    // Add Duplicate Product Finder submenu
    public function add_product_duplicate_finder_menu() {
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Duplicate Product Finder', 'productsync-merchant-for-importify'),
            esc_html__('Duplicate Finder', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-duplicate-finder',
            array($this, 'render_duplicate_finder_page')
        );
    }

    // Render Duplicate Product Finder page
    public function render_duplicate_finder_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/duplicate-product-finder.php';
    }

    // Add Disable Out of Stock Products submenu
    public function add_disable_stock_menu() {
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Disable Out of Stock Products', 'productsync-merchant-for-importify'),
            esc_html__('Products Out of Stock', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-disable-stock',
            array($this, 'render_disable_stock_page')
        );
    }

    // Render Disable Out of Stock Products page
    public function render_disable_stock_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/disable_stock.php';
    }

    // Add Upgrade submenu
    public function add_upgrade_menu() {
        add_submenu_page(
            'productsync-merchant-for-importify',
            esc_html__('Upgrade Importify Merchant', 'productsync-merchant-for-importify'),
            esc_html__('Upgrade', 'productsync-merchant-for-importify'),
            'manage_woocommerce',
            'productsync-merchant-for-importify-upgrade',
            array($this, 'render_upgrade_page')
        );
    }

    // Render Upgrade page
    public function render_upgrade_page() {
        include IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/upgrade.php';
    }

}

function importify_disable_out_of_stock_products() {
    $product_ids = get_posts(array(
        'post_type' => 'product',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'meta_query' => array(
            array(
                'key' => '_stock_status',
                'value' => 'outofstock',
                'compare' => '=',
            ),
        ),
    ));

    $drafted_count = 0;
    foreach ($product_ids as $product_id) {
        $product = wc_get_product($product_id);
        if (!$product || $product->get_status() !== 'publish' || $product->get_stock_status() !== 'outofstock') {
            continue;
        }

        $product->set_status('draft');
        $product->save();
        $drafted_count++;
    }

    return $drafted_count;
}

function importify_auto_draft_out_of_stock_product($product_id, $stock_status, $product = null) {
    if (get_option('importify_disable_out_of_stock', 'no') !== 'yes' || $stock_status !== 'outofstock') {
        return;
    }

    if (!$product || !is_a($product, 'WC_Product')) {
        $product = wc_get_product($product_id);
    }

    if (!$product || $product->get_status() !== 'publish') {
        return;
    }

    if ($product->is_type('variation')) {
        $parent = wc_get_product($product->get_parent_id());
        if (!$parent || $parent->get_stock_status() !== 'outofstock') {
            return;
        }
        $product = $parent;
    }

    if ($product->get_status() !== 'publish') {
        return;
    }

    $product->set_status('draft');
    $product->save();
}

// Initialize the plugin
function importify_merchant() {
    return Importify_Merchant::get_instance();
}

// Start the plugin
importify_merchant();

function importify_merchant_activate() {
    require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-settings.php';

    // Create suppliers table for multi-supplier functionality
    Importify_Merchant_Settings::create_suppliers_table();

    // Create dynamic pricing tables
    require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/dynamic_helper.php';
    importify_merchant_create_dynamic_pricing_tables();
    Importify_Merchant_Settings::create_ai_providers_table();

    global $wpdb;
    $required_tables = array(
        $wpdb->prefix . 'importify_suppliers',
        $wpdb->prefix . 'importify_ai_providers',
        $wpdb->prefix . 'dynamic_pricing_rules',
        $wpdb->prefix . 'dynamic_pricing_rule_variations',
        $wpdb->prefix . 'dynamic_price_history',
    );
    $tables_ready = true;
    foreach ($required_tables as $table_name) {
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) !== $table_name) {
            $tables_ready = false;
            break;
        }
    }

    if ($tables_ready) {
        update_option('importify_merchant_version', IMPORTIFY_MERCHANT_VERSION);
    }

}

// Deactivation hook
register_deactivation_hook(__FILE__, 'importify_merchant_deactivate');
function importify_merchant_deactivate() {
}

// ============== HELPER FUNCTIONS ==============

/**
 * Recursively sanitize arrays and nested values
 */
function importify_merchant_sanitize_recursive($data) {
    if (is_array($data)) {
        return array_map('importify_merchant_sanitize_recursive', $data);
    } else {
        return sanitize_text_field($data);
    }
}

/**
 * Recursively sanitize decoded product data (e.g. from json_decode of POST input).
 * Array keys are sanitized with sanitize_key(); string values are sanitized
 * with wp_kses_post() so that safe HTML in product descriptions is preserved
 * while scripts, event handlers and other unsafe content are stripped.
 *
 * @param mixed $data Decoded product data.
 * @return mixed Sanitized data.
 */
function importify_sanitize_product_data($data) {
    if (is_array($data)) {
        $sanitized = array();
        foreach ($data as $key => $value) {
            $sanitized_key = is_string($key) ? sanitize_key($key) : $key;
            $sanitized[$sanitized_key] = importify_sanitize_product_data($value);
        }
        return $sanitized;
    }
    if (is_string($data)) {
        return wp_kses_post($data);
    }
    return $data;
}

// ============== AJAX HANDLERS ==============

/**
 * Import product from supplier
 */
add_action('wp_ajax_importify_import_product', 'importify_import_product_handler');
function importify_import_product_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $product_json = isset($_POST['product']) && is_string($_POST['product']) ? wp_unslash($_POST['product']) : '';
    $product_data = $product_json !== '' ? json_decode($product_json, true) : null;
    $product_data = is_array($product_data) ? importify_sanitize_product_data($product_data) : null;
    $final_price = isset($_POST['final_price']) ? floatval($_POST['final_price']) : 0;
    $markup_percentage = isset($_POST['markup_percentage']) ? floatval($_POST['markup_percentage']) : null;
    $discount_percentage = isset($_POST['discount_percentage']) ? floatval($_POST['discount_percentage']) : null;
    $enable_stock_sync = isset($_POST['enable_stock_sync']) && $_POST['enable_stock_sync'] === '1';
    $published = isset($_POST['published']) && $_POST['published'] === '1';

    if (!$product_data) {
        wp_send_json_error('Invalid product data');
    }

    $result = Importify_Merchant_Product_Importer::import_product(
        $product_data,
        $final_price,
        $markup_percentage,
        $discount_percentage,
        $enable_stock_sync,
        $published
    );

    if ($result['success']) {
        wp_send_json_success($result);
    } else {
        wp_send_json_error($result['error']);
    }
}

/**
 * Import multiple products from supplier (bulk import)
 */
add_action('wp_ajax_importify_merchant_import_products', 'importify_merchant_import_products_handler');
function importify_merchant_import_products_handler() {
    try {
        error_log('[IMPORT] ========== HANDLER START ==========');

        // Verify nonce without dying
        $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
        error_log('[IMPORT] Nonce received: ' . ($nonce ? 'yes (' . substr($nonce, 0, 10) . '...)' : 'no'));

        if (!$nonce || !wp_verify_nonce($nonce, 'importify_merchant_nonce')) {
            error_log('[IMPORT] Nonce verification failed');
            wp_send_json_error('Nonce verification failed');
            return;
        }

        error_log('[IMPORT] Nonce verified successfully');

        if (!is_user_logged_in()) {
            error_log('[IMPORT] User not logged in');
            wp_send_json_error('Not logged in');
            return;
        }

        if (!current_user_can('manage_woocommerce')) {
            error_log('[IMPORT] User lacks manage_woocommerce capability');
            wp_send_json_error('Insufficient permissions');
            return;
        }

        error_log('[IMPORT] Received POST fields: ' . implode(' | ', array_map('sanitize_key', array_keys($_POST))));

        // Get parameters from POST
        $markup_type = isset($_POST['markup_type']) ? sanitize_text_field($_POST['markup_type']) : 'none';
        $markup_value = isset($_POST['markup_value']) ? floatval($_POST['markup_value']) : 0;
        $publish = isset($_POST['publish']) && $_POST['publish'] === '1';
        $include_seo = isset($_POST['include_seo']) && $_POST['include_seo'] === '1';

        error_log('[IMPORT] Parameters: type=' . $markup_type . ' value=' . $markup_value . ' publish=' . ($publish ? 'yes' : 'no') . ' seo=' . ($include_seo ? 'yes' : 'no'));

        // Extract products from POST data
        $products_data = [];

        // Check if products were sent as array (bracket notation: products[0], products[1], etc)
        // This happens when form data is sent as application/x-www-form-urlencoded
        $raw_post_data = wp_unslash((string) file_get_contents('php://input'));
        error_log('[IMPORT] Raw POST data length: ' . strlen($raw_post_data));

        // Parse the raw data to extract products
        if (!empty($raw_post_data) && strpos($raw_post_data, 'products[') !== false) {
            error_log('[IMPORT] Found products in raw POST data');

            // Parse URL-encoded form data manually
            parse_str($raw_post_data, $parsed_data);
            error_log('[IMPORT] Parsed data keys: ' . implode(' | ', array_map('sanitize_key', array_keys($parsed_data))));

            if (isset($parsed_data['products']) && is_array($parsed_data['products'])) {
                error_log('[IMPORT] Found products array with ' . count($parsed_data['products']) . ' items');

                foreach ($parsed_data['products'] as $index => $product_json) {
                    $product_json = is_string($product_json) ? wp_unslash($product_json) : '';
                    $product = $product_json !== '' ? json_decode($product_json, true) : null;
                    if ($product !== null && is_array($product)) {
                        error_log('[IMPORT] Product ' . absint($index) . ' decoded successfully');
                        $products_data[] = importify_sanitize_product_data($product);
                    } else {
                        error_log('[IMPORT] Product ' . absint($index) . ' decode failed: ' . json_last_error_msg());
                    }
                }
            }
        }

        // Fallback: check $_POST['products'] directly
        if (empty($products_data) && isset($_POST['products'])) {
            error_log('[IMPORT] Fallback: checking $_POST[products], type: ' . gettype($_POST['products']));

            if (is_array($_POST['products'])) {
                error_log('[IMPORT] Found products array with ' . count($_POST['products']) . ' items');

                foreach ($_POST['products'] as $index => $product_json) {
                    $product_json = is_string($product_json) ? wp_unslash($product_json) : '';
                    $product = $product_json !== '' ? json_decode($product_json, true) : null;
                    if ($product !== null && is_array($product)) {
                        error_log('[IMPORT] Product ' . absint($index) . ' decoded successfully');
                        $products_data[] = importify_sanitize_product_data($product);
                    } else {
                        error_log('[IMPORT] Product ' . absint($index) . ' decode failed: ' . json_last_error_msg());
                    }
                }
            } else {
                error_log('[IMPORT] products field was not an array');
            }
        }

        error_log('[IMPORT] Total products extracted: ' . count($products_data));

        if (empty($products_data)) {
            wp_send_json_error('No products selected');
            return;
        }

        $imported = 0;
        $failed = 0;
        $errors = [];

        foreach ($products_data as $index => $product_data) {
            try {
                error_log('[IMPORT] Processing product ' . $index);

                // Check required structure
                if (!is_array($product_data) || !isset($product_data['woocommerce']) || !isset($product_data['importify_meta'])) {
                    $failed++;
                    $errors[] = 'Product ' . $index . ' missing required data';
                    error_log('[IMPORT] Product ' . $index . ' missing required data structure');
                    error_log('[IMPORT] Product ' . $index . ' type: ' . gettype($product_data));
                    error_log('[IMPORT] Product ' . $index . ' keys: ' . (is_array($product_data) ? implode(', ', array_keys($product_data)) : 'N/A'));
                    continue;
                }

                $wc_data = $product_data['woocommerce'];
                $sku = $wc_data['sku'] ?? 'UNKNOWN';

                error_log('[IMPORT] Product ' . $index . ' - SKU: ' . $sku);
                error_log('[IMPORT] WC data keys: ' . implode(', ', array_keys($wc_data)));

                // Validate required fields
                // API response uses 'title', but fallback to 'name' for compatibility
                $product_name = $wc_data['title'] ?? $wc_data['name'] ?? '';
                if (empty($product_name) || empty($wc_data['sku'])) {
                    $failed++;
                    $errors[] = 'Product ' . $index . ' missing name or SKU';
                    error_log('[IMPORT] Product ' . $index . ' validation failed - Name: ' . ($product_name ?: 'EMPTY') . ', SKU: ' . ($sku ?: 'EMPTY'));
                    continue;
                }

                // Check if product with same SKU already exists (if publishing)
                if ($publish) {
                    $existing = wc_get_product_id_by_sku($sku);
                    if ($existing) {
                        $failed++;
                        $errors[] = 'SKU ' . $sku . ' already exists';
                        continue;
                    }
                }

                // Calculate final price
                // Try multiple locations for the base price
                $original_price = 0;
                $price_sources = [
                    $wc_data['regular_price'] ?? null,
                    $wc_data['price'] ?? null,
                    $wc_data['pricing']['original_price'] ?? null,
                    $product_data['importify_meta']['pricing_info']['base_price'] ?? null,
                ];

                foreach ($price_sources as $price) {
                    if ($price && is_numeric($price)) {
                        $original_price = floatval($price);
                        break;
                    }
                }

                $final_price = $original_price;

                error_log('[IMPORT] Price extraction for SKU ' . $sku . ': original=' . $original_price);

                if ($markup_type === 'add' && $markup_value > 0) {
                    $final_price = $original_price * (1 + ($markup_value / 100));
                    error_log('[IMPORT] Applied markup: ' . $markup_value . '%, final price: ' . $final_price);
                } elseif ($markup_type === 'discount' && $markup_value > 0) {
                    $final_price = $original_price * (1 - ($markup_value / 100));
                    error_log('[IMPORT] Applied discount: ' . $markup_value . '%, final price: ' . $final_price);
                }

                error_log('[IMPORT] Importing product ' . $index . ' - SKU: ' . $sku . ', Original: ' . $original_price . ', Final: ' . $final_price);

                // Import the product using static method
                $result = Importify_Merchant_Product_Importer::import_product(
                    $product_data,
                    $final_price,
                    ($markup_type === 'add' ? $markup_value : null),
                    ($markup_type === 'discount' ? $markup_value : null),
                    true,
                    $publish
                );

                if ($result && isset($result['success']) && $result['success']) {
                    $imported++;
                    error_log('[IMPORT] Product ' . $index . ' imported successfully');

                    // Save SEO data if enabled
                    if ($include_seo && isset($result['product_id'])) {
                        $product_id = $result['product_id'];

                        // Extract SEO data from supplier's woocommerce data
                        // The supplier plugin provides: seo_product_title, seo_description, seo_image_url, seo_keyword
                        $seo_product_title = $wc_data['seo_product_title'] ?? '';
                        $seo_description = $wc_data['seo_description'] ?? '';
                        $seo_image_url = $wc_data['seo_image_url'] ?? '';
                        $seo_keyword = $wc_data['seo_keyword'] ?? '';

                        // If description is empty, generate from product description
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

                        // If image URL is empty, use first product image
                        if (empty($seo_image_url)) {
                            $images = $wc_data['images'] ?? [];
                            if (!empty($images)) {
                                $seo_image_url = is_array($images[0]) ? ($images[0]['src'] ?? $images[0]['url'] ?? '') : $images[0];
                            }
                        }

                        // If keyword is empty, use product name
                        if (empty($seo_keyword)) {
                            $seo_keyword = $product_name;
                        }

                        // If title is empty, use product name
                        if (empty($seo_product_title)) {
                            $seo_product_title = $product_name;
                        }

                        $seo_data = array(
                            'seo_product_title' => $seo_product_title,
                            'seo_description' => $seo_description,
                            'seo_image_url' => $seo_image_url,
                            'seo_keyword' => $seo_keyword,
                        );

                        error_log('[IMPORT] SEO enabled for product ' . $product_id . ':');
                        error_log('[IMPORT]   - Title: ' . $seo_product_title);
                        error_log('[IMPORT]   - Description: ' . substr($seo_description, 0, 50) . '...');
                        error_log('[IMPORT]   - Image: ' . $seo_image_url);
                        error_log('[IMPORT]   - Keyword: ' . $seo_keyword);

                        Importify_SEO_Manager::save_product_seo($product_id, $seo_data, true);
                        error_log('[IMPORT] SEO data saved for product ' . $product_id);
                    } elseif (isset($result['product_id'])) {
                        // Mark as imported by Importify but SEO not enabled
                        update_post_meta($result['product_id'], '_importify_imported', '1');
                        update_post_meta($result['product_id'], '_importify_seo_enabled', '0');
                        error_log('[IMPORT] Product ' . $result['product_id'] . ' imported without SEO (SEO disabled by user)');
                    }
                } else {
                    $failed++;
                    $error_msg = isset($result['error']) ? $result['error'] : 'Unknown error';
                    $errors[] = $product_name . ': ' . $error_msg;
                    error_log('[IMPORT] Product ' . $index . ' import failed: ' . $error_msg);
                }
            } catch (Exception $e) {
                $failed++;
                $errors[] = 'Exception: ' . $e->getMessage();
                error_log('[IMPORT] Product ' . $index . ' exception: ' . $e->getMessage());
            }
        }

        error_log('[IMPORT] Import complete - Imported: ' . $imported . ', Failed: ' . $failed);
        wp_send_json_success([
            'imported' => $imported,
            'failed' => $failed,
            'errors' => $errors
        ]);

    } catch (Exception $e) {
        error_log('[IMPORT] Handler exception: ' . $e->getMessage());
        wp_send_json_error('Handler error: ' . $e->getMessage());
    }
}

/**
 * Legacy fetch-products handler kept for backwards compatibility.
 * The active AJAX registration is handled by Importify_Merchant_AJAX_Handlers.
 */
function importify_merchant_fetch_products_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $supplier_id = isset($_POST['supplier_id']) ? trim(sanitize_text_field($_POST['supplier_id'])) : '';
    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
    $currency = isset($_POST['currency']) ? sanitize_text_field($_POST['currency']) : '';

    // Debug logging
    error_log('Importify Merchant: Raw supplier_id = "' . $supplier_id . '" (length: ' . strlen($supplier_id) . ')');

    // Handle marketplace products (no supplier connection required)
    // Use case-insensitive comparison for robustness
    if (strtolower($supplier_id) === 'marketplace') {
        error_log('Importify Merchant: Entering marketplace handler');
        try {
            // Fetch from marketplace API endpoint
            $result = importify_fetch_marketplace_products($page, 20, $currency);

            error_log('Importify Merchant: Marketplace API URL = ' . Importify_Merchant_Settings::get_backend_api_url());
            error_log('Importify Merchant: Marketplace result success = ' . ($result['success'] ? 'true' : 'false'));

            if (!$result['success']) {
                error_log('Importify Merchant: Marketplace error = ' . ($result['error'] ?? 'Unknown'));
                wp_send_json_error($result['error'] ?? 'Failed to fetch marketplace products');
            }

            $products = $result['products'] ?? [];
            error_log('Importify Merchant: Got ' . count($products) . ' marketplace products');

            wp_send_json_success([
                'products' => $products,
                'page' => $page,
                'total' => $result['total_products'] ?? count($products),
                'is_marketplace' => true,
                'available_currencies' => $result['filters']['available_currencies'] ?? []
            ]);

        } catch (Exception $e) {
            error_log('Importify Merchant: Exception: ' . $e->getMessage());
            wp_send_json_error('Failed to fetch marketplace products: ' . $e->getMessage());
        }
        return;
    }

    // Empty supplier_id means "All Suppliers" selected - require a specific selection
    if (empty($supplier_id)) {
        wp_send_json_error('Please select a supplier or "Marketplace Products" to browse');
    }

    // Get supplier settings
    $settings = Importify_Merchant_Settings::get_instance();
    $supplier = $settings->get_supplier($supplier_id);

    error_log('Importify Merchant: Looking for supplier with ID: ' . $supplier_id);
    error_log('Importify Merchant: Supplier found: ' . ($supplier ? 'yes' : 'no'));

    if (!$supplier) {
        wp_send_json_error('Supplier not found: ' . $supplier_id);
    }

    // Fetch products from supplier API
    try {
        $result = Importify_Merchant_API_Client::get_products($page, 20);

        if (!$result['success']) {
            wp_send_json_error($result['error'] ?? 'Failed to fetch products');
        }

        $products = $result['data'] ?? [];

        // Format products for the frontend
        $formatted_products = [];
        if (is_array($products)) {
            foreach ($products as $product) {
                $formatted_products[] = [
                    'id' => $product['id'] ?? '',
                    'name' => $product['woocommerce']['name'] ?? '',
                    'sku' => $product['woocommerce']['sku'] ?? '',
                    'price' => $product['woocommerce']['pricing']['regular_price'] ?? 0,
                    'stock' => $product['woocommerce']['stock_quantity'] ?? 0,
                    'category' => isset($product['woocommerce']['categories'][0]) ? $product['woocommerce']['categories'][0] : '',
                    'full_data' => $product
                ];
            }
        }

        wp_send_json_success([
            'products' => $formatted_products,
            'page' => $page,
            'total' => count($formatted_products)
        ]);

    } catch (Exception $e) {
        wp_send_json_error('Failed to fetch products: ' . $e->getMessage());
    }
}

/**
 * Check if the merchant's own account is deactivated
 * Uses any connected supplier's API to validate the merchant's token
 * Returns array with 'deactivated' => bool and 'message' => string
 */
function importify_check_merchant_account_status() {
    // Get all connected suppliers
    $suppliers = Importify_Merchant_Settings::get_all_suppliers();

    if (empty($suppliers)) {
        // No suppliers connected, can't check status
        return array('deactivated' => false, 'message' => '');
    }

    // Try to validate using the first supplier's API
    $supplier = $suppliers[0];

    if (empty($supplier->api_endpoint) || empty($supplier->merchant_api_token)) {
        return array('deactivated' => false, 'message' => '');
    }

    // Make a request to the supplier's products endpoint
    // The Importify Server will return 401/403 if the account is deactivated
    $response = wp_remote_get(
        trailingslashit($supplier->api_endpoint),
        [
            'headers' => [
                'Authorization' => 'Token ' . $supplier->merchant_api_token,
                'Content-Type' => 'application/json'
            ],
            'timeout' => 10
        ]
    );

    if (is_wp_error($response)) {
        return array('deactivated' => false, 'message' => '');
    }

    $status_code = wp_remote_retrieve_response_code($response);

    if ($status_code === 401 || $status_code === 403) {
        $body = json_decode(wp_remote_retrieve_body($response), true);
        $error_message = isset($body['error']) ? $body['error'] : (isset($body['detail']) ? $body['detail'] : '');

        // Check if this is a deactivation-related error
        if (stripos($error_message, 'deactivated') !== false ||
            stripos($error_message, 'expired') !== false ||
            stripos($error_message, 'cancelled') !== false ||
            stripos($error_message, 'canceled') !== false ||
            stripos($error_message, 'subscription') !== false) {
            return array('deactivated' => true, 'message' => $error_message);
        }
    }

    return array('deactivated' => false, 'message' => '');
}

/**
 * Fetch products from public marketplace API
 */
function importify_fetch_marketplace_products($page = 1, $per_page = 20, $currency = '') {
    $api_url = Importify_Merchant_Settings::get_backend_api_url();

    if (empty($api_url)) {
        return array('success' => false, 'error' => 'Backend API URL not configured');
    }

    // Build marketplace endpoint URL
    $endpoint = rtrim($api_url, '/') . '/v2/marketplace/products/';

    $query_params = array(
        'page' => $page,
        'per_page' => $per_page
    );

    if (!empty($currency)) {
        $query_params['currency'] = $currency;
    }

    $url = add_query_arg($query_params, $endpoint);

    $response = wp_remote_get($url, array(
        'timeout' => 30,
        'headers' => array(
            'Content-Type' => 'application/json',
        )
    ));

    if (is_wp_error($response)) {
        return array('success' => false, 'error' => $response->get_error_message());
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (!$data || !isset($data['success'])) {
        return array('success' => false, 'error' => 'Invalid response from marketplace API');
    }

    return $data;
}

/**
 * Get merchant's WooCommerce products (to filter out already imported items)
 */
add_action('wp_ajax_importify_get_merchant_wc_products', 'importify_get_merchant_wc_products_handler');
function importify_get_merchant_wc_products_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    try {
        // Get all published WooCommerce products with their SKUs
        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids'
        );

        $product_ids = get_posts($args);
        $products = array();

        foreach ($product_ids as $product_id) {
            $product = wc_get_product($product_id);
            if ($product) {
                $products[] = array(
                    'id'   => $product_id,
                    'sku'  => $product->get_sku(),
                    'name' => $product->get_name()
                );
            }
        }

        wp_send_json_success(array(
            'products' => $products,
            'total'    => count($products)
        ));

    } catch (Exception $e) {
        wp_send_json_error('Failed to fetch WooCommerce products: ' . $e->getMessage());
    }
}

/**
 * Fetch categories from supplier API
 */
add_action('wp_ajax_importify_merchant_fetch_categories', 'importify_merchant_fetch_categories_handler');
function importify_merchant_fetch_categories_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    try {
        $result = Importify_Merchant_API_Client::get_categories();

        if (!$result['success']) {
            wp_send_json_success(['categories' => []]);
        }

        $categories = $result['data'] ?? [];
        wp_send_json_success(['categories' => $categories]);

    } catch (Exception $e) {
        wp_send_json_success(['categories' => []]);
    }
}

/**
 * Fetch collections from supplier API
 */
add_action('wp_ajax_importify_merchant_fetch_collections', 'importify_merchant_fetch_collections_handler');
function importify_merchant_fetch_collections_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    try {
        $result = Importify_Merchant_API_Client::get_collections();

        if (!$result['success']) {
            wp_send_json_success(['collections' => []]);
        }

        $collections = $result['data'] ?? [];
        wp_send_json_success(['collections' => $collections]);

    } catch (Exception $e) {
        wp_send_json_success(['collections' => []]);
    }
}

/**
 * Fetch brands from supplier API
 */
add_action('wp_ajax_importify_merchant_fetch_brands', 'importify_merchant_fetch_brands_handler');
function importify_merchant_fetch_brands_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    try {
        $result = Importify_Merchant_API_Client::get_brands();

        if (!$result['success']) {
            wp_send_json_success(['brands' => []]);
        }

        $brands = $result['data'] ?? [];
        wp_send_json_success(['brands' => $brands]);

    } catch (Exception $e) {
        wp_send_json_success(['brands' => []]);
    }
}

add_action('wp_ajax_importify_get_imported_products', 'importify_get_imported_products_handler');
function importify_get_imported_products_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;

    $result = Importify_Merchant_Product_Importer::get_imported_products($page);
    wp_send_json_success($result);
}

/**
 * Sync single product
 */
add_action('wp_ajax_importify_sync_product', 'importify_sync_product_handler');
function importify_sync_product_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;

    if (!$product_id) {
        wp_send_json_error('Invalid product ID');
    }

    $result = Importify_Merchant_Product_Importer::sync_product($product_id);

    if ($result['success']) {
        wp_send_json_success($result);
    } else {
        wp_send_json_error($result['error']);
    }
}

/**
 * Delete imported product
 */
add_action('wp_ajax_importify_delete_product', 'importify_delete_product_handler');
function importify_delete_product_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;

    if (!$product_id) {
        wp_send_json_error('Invalid product ID');
    }

    wp_delete_post($product_id, true);
    wp_send_json_success(['message' => 'Product deleted']);
}

/**
 * Sync all products
 */
add_action('wp_ajax_importify_sync_all_products', 'importify_sync_all_products_handler');
function importify_sync_all_products_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $args = [
        'post_type' => 'product',
        'meta_query' => [
            [
                'key' => '_importify_supplier_id',
                'compare' => 'EXISTS',
            ]
        ],
        'posts_per_page' => -1,
    ];

    $query = new WP_Query($args);
    $synced = 0;
    $updated = 0;

    foreach ($query->posts as $post) {
        $result = Importify_Merchant_Product_Importer::sync_product($post->ID);
        if ($result['success']) {
            $synced++;
            if (!empty($result['changes'])) {
                $updated += count($result['changes']);
            }
        }
    }

    wp_send_json_success([
        'synced' => $synced,
        'updated' => $updated,
    ]);
}

/**
 * Bulk sync products
 */
add_action('wp_ajax_importify_bulk_sync_products', 'importify_bulk_sync_products_handler');
function importify_bulk_sync_products_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $product_ids = isset($_POST['product_ids']) ? array_map('intval', (array) $_POST['product_ids']) : [];

    if (empty($product_ids)) {
        wp_send_json_error('No products selected');
    }

    $synced = 0;
    foreach ($product_ids as $product_id) {
        $result = Importify_Merchant_Product_Importer::sync_product($product_id);
        if ($result['success']) {
            $synced++;
        }
    }

    wp_send_json_success(['synced' => $synced]);
}

/**
 * Bulk delete products
 */
add_action('wp_ajax_importify_bulk_delete_products', 'importify_bulk_delete_products_handler');
function importify_bulk_delete_products_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $product_ids = isset($_POST['product_ids']) ? array_map('intval', (array) $_POST['product_ids']) : [];

    if (empty($product_ids)) {
        wp_send_json_error('No products selected');
    }

    $deleted = 0;
    foreach ($product_ids as $product_id) {
        wp_delete_post($product_id, true);
        $deleted++;
    }

    wp_send_json_success(['deleted' => $deleted]);
}

/**
 * Get discontinued products
 */
add_action('wp_ajax_importify_get_discontinued_products', 'importify_get_discontinued_products_handler');
function importify_get_discontinued_products_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    try {
        // Get all imported products
        $args = [
            'post_type' => 'product',
            'meta_query' => [
                [
                    'key' => '_importify_supplier_id',
                    'compare' => 'EXISTS',
                ]
            ],
            'posts_per_page' => -1,
        ];

        $query = new WP_Query($args);
        $discontinued_products = [];

        foreach ($query->posts as $post) {
            $supplier_data = get_post_meta($post->ID, '_importify_supplier_data', true);

            // Check if product is marked as discontinued
            if ($supplier_data && is_array($supplier_data)) {
                $importify_meta = isset($supplier_data['importify_meta']) ? $supplier_data['importify_meta'] : [];

                if (isset($importify_meta['discontinued']) && $importify_meta['discontinued']) {
                    $product = wc_get_product($post->ID);

                    $discontinued_products[] = [
                        'id' => $post->ID,
                        'name' => $product->get_name(),
                        'sku' => $product->get_sku(),
                        'price' => wc_price($product->get_price()),
                        'discontinued_date' => isset($importify_meta['updated_at']) ? $importify_meta['updated_at'] : '—',
                    ];
                }
            }
        }

        wp_send_json_success(['products' => $discontinued_products]);

    } catch (Exception $e) {
        wp_send_json_error('Error loading discontinued products: ' . $e->getMessage());
    }
}

/**
 * Save bulk changes to product prices and stock
 */
add_action('wp_ajax_importify_save_bulk_changes', 'importify_save_bulk_changes_handler');
function importify_save_bulk_changes_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    try {
        $changes = isset($_POST['changes']) ? importify_merchant_sanitize_recursive($_POST['changes']) : [];

        if (empty($changes)) {
            wp_send_json_error('No changes provided');
        }

        $updated = 0;

        foreach ($changes as $product_id => $product_changes) {
            $product_id = intval($product_id);
            $product = wc_get_product($product_id);

            if (!$product) {
                continue;
            }

            // Update price
            if (isset($product_changes['price']) && !empty($product_changes['price'])) {
                $new_price = floatval($product_changes['price']);
                $product->set_regular_price($new_price);
            }

            // Update stock
            if (isset($product_changes['stock'])) {
                $new_stock = intval($product_changes['stock']);
                $product->set_stock_quantity($new_stock);

                // Update stock status
                if ($new_stock <= 0) {
                    $product->set_stock_status('outofstock');
                } else {
                    $product->set_stock_status('instock');
                }
            }

            // Save product
            $product->save();
            $updated++;
        }

        wp_send_json_success([
            'message' => sprintf(esc_html__('Updated %d product(s)', 'productsync-merchant-for-importify'), $updated),
            'updated' => $updated
        ]);

    } catch (Exception $e) {
        wp_send_json_error('Error saving changes: ' . $e->getMessage());
    }
}

/**
 * Get supplier taxonomies (categories, brands, collections)
 */
add_action('wp_ajax_importify_get_supplier_taxonomies', 'importify_get_supplier_taxonomies_handler');
function importify_get_supplier_taxonomies_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    // Get supplier ID if provided, otherwise we'll get taxonomies from all products
    $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';

    try {
        // In multi-supplier mode, taxonomies are populated from loaded products
        // This AJAX is kept for backward compatibility but returns empty/minimal data
        // The actual taxonomies come from the fetch_products AJAX response

        wp_send_json_success([
            'taxonomies' => [
                'categories' => [],
                'brands' => [],
                'collections' => [],
            ],
            'message' => 'Taxonomies populated from product data'
        ]);
    } catch (Exception $e) {
        wp_send_json_error('Failed to load taxonomies: ' . $e->getMessage());
    }
}

/**
 * Get supplier products with optional filtering
 */
add_action('wp_ajax_importify_get_supplier_products', 'importify_get_supplier_products_handler');
function importify_get_supplier_products_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $api_endpoint = isset($_POST['api_endpoint']) ? sanitize_text_field($_POST['api_endpoint']) : '';
    $merchant_token = isset($_POST['merchant_token']) ? sanitize_text_field($_POST['merchant_token']) : '';

    if (empty($api_endpoint) || empty($merchant_token)) {
        wp_send_json_error('Missing supplier credentials');
    }

    try {
        // Make direct API call with the provided credentials
        // The endpoint already includes the full path, don't append anything
        $response = wp_remote_get(
            rtrim($api_endpoint, '/') . '/',
            array(
                'headers' => array(
                    'Authorization' => 'Token ' . $merchant_token,
                    'Content-Type' => 'application/json',
                ),
                'timeout' => 30,
            )
        );

        if (is_wp_error($response)) {
            wp_send_json_error('API Error: ' . $response->get_error_message());
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($status_code !== 200) {
            wp_send_json_error('API returned status ' . $status_code);
        }

        if (!$data) {
            wp_send_json_error('No products found or invalid response');
        }

        // Handle array or object response
        $products = [];
        if (is_array($data)) {
            if (isset($data['results'])) {
                $products = $data['results'];
            } elseif (isset($data['products'])) {
                $products = $data['products'];
            } else {
                $products = $data;
            }
        }

        wp_send_json_success([
            'products' => is_array($products) ? $products : [],
            'total' => count($products)
        ]);

    } catch (Exception $e) {
        wp_send_json_error('Error: ' . $e->getMessage());
    }
}

// ============== SEO AJAX HANDLERS ==============

/**
 * Get imported products with SEO data for SEO management page
 */
add_action('wp_ajax_importify_get_seo_products', 'importify_get_seo_products_handler');
function importify_get_seo_products_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
    $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
    $filter = isset($_POST['filter']) ? sanitize_text_field($_POST['filter']) : '';

    $args = array(
        'paged' => $page,
        'posts_per_page' => 20,
    );

    // Add search if provided
    if (!empty($search)) {
        $args['s'] = $search;
    }

    // Add SEO filter
    if ($filter === 'seo-enabled') {
        $args['meta_query'][] = array(
            'key' => Importify_SEO_Manager::META_SEO_ENABLED,
            'value' => '1',
            'compare' => '=',
        );
    } elseif ($filter === 'seo-disabled') {
        $args['meta_query'][] = array(
            'relation' => 'OR',
            array(
                'key' => Importify_SEO_Manager::META_SEO_ENABLED,
                'value' => '0',
                'compare' => '=',
            ),
            array(
                'key' => Importify_SEO_Manager::META_SEO_ENABLED,
                'compare' => 'NOT EXISTS',
            ),
        );
    }

    $result = Importify_SEO_Manager::get_imported_products_with_seo($args);

    wp_send_json_success($result);
}

/**
 * Save SEO settings for a product
 */
add_action('wp_ajax_importify_save_product_seo', 'importify_save_product_seo_handler');
function importify_save_product_seo_handler() {
    check_ajax_referer('importify_merchant_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;

    if (!$product_id) {
        wp_send_json_error('Invalid product ID');
    }

    // Check if product exists and is an Importify product
    if (!Importify_SEO_Manager::is_importify_product($product_id)) {
        wp_send_json_error('Product is not imported via Importify');
    }

    $seo_data = array(
        'seo_enabled' => isset($_POST['seo_enabled']) && $_POST['seo_enabled'] == '1',
        'seo_title' => isset($_POST['seo_title']) ? sanitize_text_field($_POST['seo_title']) : '',
        'seo_description' => isset($_POST['seo_description']) ? sanitize_textarea_field($_POST['seo_description']) : '',
        'seo_image' => isset($_POST['seo_image']) ? esc_url_raw($_POST['seo_image']) : '',
        'seo_keywords' => isset($_POST['seo_keywords']) ? sanitize_text_field($_POST['seo_keywords']) : '',
    );

    $result = Importify_SEO_Manager::update_product_seo($product_id, $seo_data);

    if ($result) {
        wp_send_json_success(array('message' => 'SEO settings saved successfully'));
    } else {
        wp_send_json_error('Failed to save SEO settings');
    }
}

/**
 * Dynamic Pricing AJAX Handlers
 */

// Search products by SKU for dynamic pricing
add_action('wp_ajax_importify_merchant_search_products_by_sku', 'importify_merchant_search_products_by_sku_handler');
function importify_merchant_search_products_by_sku_handler() {
    check_ajax_referer('importify_merchant_search_products', 'security');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $term = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';

    if (empty($term) || strlen($term) < 2) {
        wp_send_json_error('Term too short');
    }

    $products = [];

    // Search by SKU
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => 20,
        's' => $term,
    );

    $query = new WP_Query($args);

    foreach ($query->posts as $post) {
        $product = wc_get_product($post->ID);
        if ($product) {
            $products[] = array(
                'id' => $product->get_id(),
                'name' => $product->get_name(),
                'sku' => $product->get_sku(),
                'type' => $product->get_type(),
                'price' => $product->get_regular_price(),
            );
        }
    }

    // Also search by SKU directly
    foreach ($query->posts as $post) {
        $product = wc_get_product($post->ID);
        if ($product && stripos($product->get_sku(), $term) !== false) {
            // Already in results, skip
            continue;
        }
    }

    wp_send_json_success($products);
}

// Load variations for a variable product
add_action('wp_ajax_importify_merchant_load_variations', 'importify_merchant_load_variations_handler');
function importify_merchant_load_variations_handler() {
    check_ajax_referer('importify_merchant_search_products', 'security');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }

    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;

    if (!$product_id) {
        wp_send_json_error('Invalid product ID');
    }

    $product = wc_get_product($product_id);

    if (!$product || !$product->is_type('variable')) {
        wp_send_json_error('Not a variable product');
    }

    // Load the helper file if not already loaded
    require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'admin/dynamic_helper.php';

    $variations = get_product_variations($product_id);

    wp_send_json_success(array('variations' => $variations));
}