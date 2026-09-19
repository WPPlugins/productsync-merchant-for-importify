<?php
/**
 * SEO Manager Class for Importify Merchant
 * Handles SEO for imported products
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_SEO_Manager {
    
    private static $instance = null;
    
    /**
     * SEO meta keys
     */
    const META_SEO_ENABLED = '_importify_seo_enabled';
    const META_SEO_TITLE = '_importify_seo_title';
    const META_SEO_DESCRIPTION = '_importify_seo_description';
    const META_SEO_IMAGE = '_importify_seo_image';
    const META_SEO_KEYWORDS = '_importify_seo_keywords';
    const META_IMPORTED_BY_IMPORTIFY = '_importify_imported';
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Initialize SEO Manager
     */
    public static function init() {
        $instance = self::get_instance();
        
        // Add SEO meta tags to product pages
        add_action('wp_head', array($instance, 'output_seo_meta_tags'), 1);
        
        // Filter the document title for product pages
        add_filter('pre_get_document_title', array($instance, 'filter_document_title'), 10);
        add_filter('document_title_parts', array($instance, 'filter_document_title_parts'), 10);
        
        // Add SEO meta box to product edit page (low priority to appear near Yoast/Rank Math)
        add_action('add_meta_boxes', array($instance, 'add_seo_meta_box'), 99);
        
        // Enqueue admin styles for product edit page
        add_action('admin_enqueue_scripts', array($instance, 'enqueue_product_edit_styles'));
    }
    
    /**
     * Filter the document title for Importify products
     * Returns the exact SEO title as set by merchant - full customization
     * 
     * @param string $title The document title
     * @return string Modified title or original
     */
    public function filter_document_title($title) {
        if (!is_product() || is_admin()) {
            return $title;
        }
        
        global $post;
        if (!$post) {
            return $title;
        }
        
        $seo_data = self::get_product_seo($post->ID);
        
        if (!$seo_data || !$seo_data['seo_enabled'] || empty($seo_data['seo_title'])) {
            return $title;
        }
        
        // Return the SEO title exactly as the merchant entered it
        return $seo_data['seo_title'];
    }
    
    /**
     * Filter document title parts - remove other parts when custom SEO title is set
     * This ensures only the merchant's custom title appears in <title>
     * 
     * @param array $title_parts The document title parts
     * @return array Modified title parts
     */
    public function filter_document_title_parts($title_parts) {
        if (!is_product() || is_admin()) {
            return $title_parts;
        }
        
        global $post;
        if (!$post) {
            return $title_parts;
        }
        
        $seo_data = self::get_product_seo($post->ID);
        
        if (!$seo_data || !$seo_data['seo_enabled'] || empty($seo_data['seo_title'])) {
            return $title_parts;
        }
        
        // Return only the custom SEO title - remove site name and other parts
        return array('title' => $seo_data['seo_title']);
        
        return $title_parts;
    }
    
    /**
     * Save SEO data for a product
     * 
     * @param int $product_id WooCommerce product ID
     * @param array $seo_data SEO data from import or manual edit
     * @param bool $seo_enabled Whether SEO is enabled for this product
     */
    public static function save_product_seo($product_id, $seo_data, $seo_enabled = true) {
        // Mark product as imported by Importify
        update_post_meta($product_id, self::META_IMPORTED_BY_IMPORTIFY, '1');
        
        // Save SEO enabled status
        update_post_meta($product_id, self::META_SEO_ENABLED, $seo_enabled ? '1' : '0');
        
        if ($seo_enabled && !empty($seo_data)) {
            // Save SEO title
            if (isset($seo_data['seo_product_title']) || isset($seo_data['title'])) {
                $title = $seo_data['seo_product_title'] ?? $seo_data['title'] ?? '';
                update_post_meta($product_id, self::META_SEO_TITLE, sanitize_text_field($title));
            }
            
            // Save SEO description - strip HTML and clean whitespace
            if (isset($seo_data['seo_description']) || isset($seo_data['description'])) {
                $description = $seo_data['seo_description'] ?? $seo_data['description'] ?? '';
                $description = wp_strip_all_tags($description);
                $description = preg_replace('/\s+/', ' ', $description);
                update_post_meta($product_id, self::META_SEO_DESCRIPTION, trim($description));
            }
            
            // Save SEO image URL
            if (isset($seo_data['seo_image_url']) || isset($seo_data['image'])) {
                $image = $seo_data['seo_image_url'] ?? $seo_data['image'] ?? '';
                update_post_meta($product_id, self::META_SEO_IMAGE, esc_url_raw($image));
            }
            
            // Save SEO keywords
            if (isset($seo_data['seo_keyword']) || isset($seo_data['keywords'])) {
                $keywords = $seo_data['seo_keyword'] ?? $seo_data['keywords'] ?? '';
                update_post_meta($product_id, self::META_SEO_KEYWORDS, sanitize_text_field($keywords));
            }
        }
        
        return true;
    }
    
    /**
     * Get SEO data for a product
     * 
     * @param int $product_id WooCommerce product ID
     * @return array SEO data (empty values if not set)
     */
    public static function get_product_seo($product_id) {
        // Always return SEO data array - even if values are empty
        // This allows the SEO page to work with any product that has _importify_supplier_id
        return array(
            'seo_enabled' => get_post_meta($product_id, self::META_SEO_ENABLED, true) === '1',
            'seo_title' => get_post_meta($product_id, self::META_SEO_TITLE, true) ?: '',
            'seo_description' => get_post_meta($product_id, self::META_SEO_DESCRIPTION, true) ?: '',
            'seo_image' => get_post_meta($product_id, self::META_SEO_IMAGE, true) ?: '',
            'seo_keywords' => get_post_meta($product_id, self::META_SEO_KEYWORDS, true) ?: '',
        );
    }
    
    /**
     * Update SEO for a product
     * 
     * @param int $product_id WooCommerce product ID
     * @param array $seo_data New SEO data
     * @return bool Success status
     */
    public static function update_product_seo($product_id, $seo_data) {
        // Verify product exists
        $product = wc_get_product($product_id);
        if (!$product) {
            return false;
        }
        
        // Ensure the product is marked as Importify product when saving SEO
        update_post_meta($product_id, self::META_IMPORTED_BY_IMPORTIFY, '1');
        
        if (isset($seo_data['seo_enabled'])) {
            update_post_meta($product_id, self::META_SEO_ENABLED, $seo_data['seo_enabled'] ? '1' : '0');
        }
        
        if (isset($seo_data['seo_title'])) {
            update_post_meta($product_id, self::META_SEO_TITLE, sanitize_text_field($seo_data['seo_title']));
        }
        
        if (isset($seo_data['seo_description'])) {
            // Strip HTML and clean up the description
            $description = wp_strip_all_tags($seo_data['seo_description']);
            $description = preg_replace('/\s+/', ' ', $description);
            update_post_meta($product_id, self::META_SEO_DESCRIPTION, trim($description));
        }
        
        if (isset($seo_data['seo_image'])) {
            update_post_meta($product_id, self::META_SEO_IMAGE, esc_url_raw($seo_data['seo_image']));
        }
        
        if (isset($seo_data['seo_keywords'])) {
            update_post_meta($product_id, self::META_SEO_KEYWORDS, sanitize_text_field($seo_data['seo_keywords']));
        }
        
        return true;
    }
    
    /**
     * Output SEO meta tags on product pages
     * Only outputs clean meta tags in the <head> section
     */
    public function output_seo_meta_tags() {
        // Only output on single product pages on the frontend
        if (!is_product() || is_admin()) {
            return;
        }
        
        global $post;
        if (!$post) {
            return;
        }
        
        $product_id = $post->ID;
        
        $seo_data = self::get_product_seo($product_id);
        
        // Only output if SEO is enabled for this product
        if (!$seo_data || !$seo_data['seo_enabled']) {
            return;
        }
        
        $site_name = get_bloginfo('name');
        $seo_title = !empty($seo_data['seo_title']) ? wp_strip_all_tags($seo_data['seo_title']) : get_the_title($product_id);
        $seo_title = trim($seo_title);
        if (!empty($site_name) && strpos($seo_title, ' | ' . $site_name) === false) {
            $seo_title .= ' | ' . $site_name;
        }
        
        // Clean and prepare description - strip HTML, limit length, remove newlines
        $seo_description = '';
        if (!empty($seo_data['seo_description'])) {
            $seo_description = wp_strip_all_tags($seo_data['seo_description']);
            $seo_description = preg_replace('/\s+/', ' ', $seo_description); // Replace multiple spaces/newlines with single space
            $seo_description = trim($seo_description);
            $seo_description = mb_substr($seo_description, 0, 160); // Limit to 160 chars
        }
        
        $seo_image = !empty($seo_data['seo_image']) ? esc_url($seo_data['seo_image']) : '';
        
        // Clean keywords
        $seo_keywords = '';
        if (!empty($seo_data['seo_keywords'])) {
            $seo_keywords = wp_strip_all_tags($seo_data['seo_keywords']);
            $seo_keywords = trim($seo_keywords);
        }
        
        $product_url = get_permalink($product_id);
        
        // Output only meta tags - nothing else
        echo "\n<!-- Importify SEO -->\n";
        
        // Basic meta tags
        if (!empty($seo_description)) {
            echo '<meta name="description" content="' . esc_attr($seo_description) . '">' . "\n";
        }
        
        if (!empty($seo_keywords)) {
            echo '<meta name="keywords" content="' . esc_attr($seo_keywords) . '">' . "\n";
        }
        
        // Open Graph tags
        echo '<meta property="og:type" content="product">' . "\n";
        echo '<meta property="og:title" content="' . esc_attr($seo_title) . '">' . "\n";
        echo '<meta property="og:url" content="' . esc_url($product_url) . '">' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr($site_name) . '">' . "\n";
        
        if (!empty($seo_description)) {
            echo '<meta property="og:description" content="' . esc_attr($seo_description) . '">' . "\n";
        }
        
        if (!empty($seo_image)) {
            echo '<meta property="og:image" content="' . esc_url($seo_image) . '">' . "\n";
        }
        
        // Twitter Card tags
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($seo_title) . '">' . "\n";
        
        if (!empty($seo_description)) {
            echo '<meta name="twitter:description" content="' . esc_attr($seo_description) . '">' . "\n";
        }
        
        if (!empty($seo_image)) {
            echo '<meta name="twitter:image" content="' . esc_url($seo_image) . '">' . "\n";
        }
        
        echo "<!-- /Importify SEO -->\n";
    }
    
    /**
     * Add SEO meta box to product edit page
     * Placed at low priority (99) so it appears near/after Yoast/Rank Math
     */
    public function add_seo_meta_box() {
        global $post;
        
        if (!$post) {
            return;
        }
        
        // Only show for Importify products
        if (!self::is_importify_product($post->ID)) {
            return;
        }
        
        add_meta_box(
            'importify_seo_metabox',
            '📦 ' . esc_html__('Importify SEO Management', 'productsync-merchant-for-importify'),
            array($this, 'render_seo_meta_box'),
            'product',
            'normal', // normal position (below editor, where Yoast/Rank Math appear)
            'low'     // low priority to appear after other meta boxes
        );
    }
    
    /**
     * Render the SEO meta box content
     */
    public function render_seo_meta_box($post) {
        $seo_data = self::get_product_seo($post->ID);
        $seo_enabled = $seo_data && isset($seo_data['seo_enabled']) && $seo_data['seo_enabled'];
        $supplier_id = get_post_meta($post->ID, '_importify_supplier_id', true);
        $seo_page_url = admin_url('admin.php?page=productsync-merchant-for-importify-seo');
        
        ?>
        <div class="importify-seo-metabox">
            <!-- Status Banner -->
            <div class="importify-seo-banner <?php echo $seo_enabled ? 'seo-active' : 'seo-inactive'; ?>">
                <div class="banner-icon">
                    <?php if ($seo_enabled): ?>
                        <span class="dashicons dashicons-yes-alt"></span>
                    <?php else: ?>
                        <span class="dashicons dashicons-warning"></span>
                    <?php endif; ?>
                </div>
                <div class="banner-content">
                    <?php if ($seo_enabled): ?>
                        <h4><?php esc_html_e('SEO is Managed by Importify', 'productsync-merchant-for-importify'); ?></h4>
                        <p><?php esc_html_e('This product\'s SEO meta tags (title, description, Open Graph, Twitter Cards) are being managed by Importify. Your SEO settings from other plugins like Yoast or Rank Math may be overridden.', 'productsync-merchant-for-importify'); ?></p>
                    <?php else: ?>
                        <h4><?php esc_html_e('Importify SEO is Disabled', 'productsync-merchant-for-importify'); ?></h4>
                        <p><?php esc_html_e('This product was imported via Importify, but SEO management is currently disabled. You can enable it to use supplier-provided SEO data or customize the SEO settings manually.', 'productsync-merchant-for-importify'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Current SEO Data Preview -->
            <?php if ($seo_enabled && $seo_data): ?>
            <div class="importify-seo-preview">
                <h4><?php esc_html_e('Current SEO Settings', 'productsync-merchant-for-importify'); ?></h4>
                <table class="seo-data-table">
                    <tr>
                        <th><?php esc_html_e('SEO Title:', 'productsync-merchant-for-importify'); ?></th>
                        <td><?php echo esc_html($seo_data['seo_title'] ?: '—'); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('Meta Description:', 'productsync-merchant-for-importify'); ?></th>
                        <td><?php echo esc_html($seo_data['seo_description'] ? wp_trim_words($seo_data['seo_description'], 20) : '—'); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('Keywords:', 'productsync-merchant-for-importify'); ?></th>
                        <td><?php echo esc_html($seo_data['seo_keywords'] ?: '—'); ?></td>
                    </tr>
                    <?php if (!empty($seo_data['seo_image'])): ?>
                    <tr>
                        <th><?php esc_html_e('Social Image:', 'productsync-merchant-for-importify'); ?></th>
                        <td><img src="<?php echo esc_url($seo_data['seo_image']); ?>" alt="" class="seo-preview-thumbnail" /></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            <?php endif; ?>
            
            <!-- Call to Action -->
            <div class="importify-seo-cta">
                <a href="<?php echo esc_url($seo_page_url); ?>" class="button button-primary button-large">
                    <span class="dashicons dashicons-admin-generic"></span>
                    <?php esc_html_e('Manage SEO Settings', 'productsync-merchant-for-importify'); ?>
                </a>
                <p class="cta-description">
                    <?php esc_html_e('Edit SEO title, description, keywords, and social images for this and other imported products.', 'productsync-merchant-for-importify'); ?>
                </p>
            </div>
            
            <!-- Info Footer -->
            <div class="importify-seo-info">
                <span class="dashicons dashicons-info"></span>
                <span>
                    <?php 
                    printf(
                        esc_html__('Imported via Importify %s', 'productsync-merchant-for-importify'),
                        $supplier_id ? sprintf(esc_html__('from supplier %s', 'productsync-merchant-for-importify'), '<code>' . esc_html(substr($supplier_id, 0, 8)) . '...</code>') : ''
                    );
                    ?>
                </span>
            </div>
        </div>
        <?php
    }
    
    /**
     * Enqueue styles for product edit page
     */
    public function enqueue_product_edit_styles($hook) {
        global $typenow, $post;
        
        // Only load on product edit page
        if ($hook !== 'post.php' || $typenow !== 'product') {
            return;
        }
        
        // Only for Importify products
        if (!$post || !self::is_importify_product($post->ID)) {
            return;
        }
        
    }
    
    /**
     * Get inline CSS for SEO meta box
     */
    
    /**
     * Get all imported products with SEO data
     * 
     * @param array $args Query arguments
     * @return array Products with SEO data
     */
    public static function get_imported_products_with_seo($args = array()) {
        // Base query to find imported products
        $importify_meta_query = array(
            'relation' => 'OR',
            // Check for _importify_imported flag
            array(
                'key' => self::META_IMPORTED_BY_IMPORTIFY,
                'value' => '1',
                'compare' => '=',
            ),
            // Also check for _importify_supplier_id (legacy/alternate detection)
            array(
                'key' => '_importify_supplier_id',
                'compare' => 'EXISTS',
            ),
        );
        
        // Build final meta query
        $meta_query = array('relation' => 'AND');
        $meta_query[] = $importify_meta_query;
        
        // Add any additional meta queries from args (e.g., SEO filter)
        if (!empty($args['meta_query'])) {
            foreach ($args['meta_query'] as $query) {
                if (is_array($query)) {
                    $meta_query[] = $query;
                }
            }
        }
        
        $defaults = array(
            'post_type' => 'product',
            'post_status' => array('publish', 'draft', 'pending'),
            'posts_per_page' => 20,
            'paged' => 1,
        );
        
        // Remove meta_query from args so we use our built one
        unset($args['meta_query']);
        
        $args = wp_parse_args($args, $defaults);
        $args['meta_query'] = $meta_query;
        
        $query = new WP_Query($args);
        
        $products = array();
        
        foreach ($query->posts as $post) {
            $product = wc_get_product($post->ID);
            if (!$product) {
                continue;
            }
            
            $seo_data = self::get_product_seo($post->ID);
            $thumbnail_id = $product->get_image_id();
            $thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'thumbnail') : wc_placeholder_img_src('thumbnail');
            
            $products[] = array(
                'id' => $post->ID,
                'name' => $product->get_name(),
                'sku' => $product->get_sku(),
                'thumbnail' => $thumbnail_url,
                'status' => $product->get_status(),
                'permalink' => get_permalink($post->ID),
                'edit_url' => get_edit_post_link($post->ID, 'raw'),
                'supplier_id' => get_post_meta($post->ID, '_importify_supplier_id', true),
                'seo' => $seo_data,
            );
        }
        
        return array(
            'products' => $products,
            'total' => $query->found_posts,
            'total_pages' => $query->max_num_pages,
            'current_page' => $args['paged'],
        );
    }
    
    /**
     * Check if a product is imported by Importify
     * 
     * @param int $product_id Product ID
     * @return bool
     */
    public static function is_importify_product($product_id) {
        // Check both meta keys - _importify_imported and _importify_supplier_id
        $is_imported = get_post_meta($product_id, self::META_IMPORTED_BY_IMPORTIFY, true) === '1';
        $has_supplier = !empty(get_post_meta($product_id, '_importify_supplier_id', true));
        return $is_imported || $has_supplier;
    }
    
    /**
     * Check if SEO is enabled for a product
     * 
     * @param int $product_id Product ID
     * @return bool
     */
    public static function is_seo_enabled($product_id) {
        return get_post_meta($product_id, self::META_SEO_ENABLED, true) === '1';
    }
}
