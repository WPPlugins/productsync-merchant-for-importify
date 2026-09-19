<?php
/**
 * Importify Merchant Browse & Import Products Page
 */

if (!defined('ABSPATH')) {
    exit;
}

$settings = Importify_Merchant_Settings::get_instance();
$suppliers = $settings->get_suppliers();
$selected_supplier = isset($_GET['supplier']) ? sanitize_text_field($_GET['supplier']) : '';
?>

<div class="wrap productsync-merchant-for-importify">
    <h1><?php esc_html_e('Browse & Import Products', 'productsync-merchant-for-importify'); ?></h1>
    
    <?php if (empty($suppliers)): ?>
        <div class="notice notice-warning">
            <p>
                <?php esc_html_e('No suppliers configured. Please add a supplier first.', 'productsync-merchant-for-importify'); ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')); ?>" class="button button-primary">
                    <?php esc_html_e('Configure Suppliers', 'productsync-merchant-for-importify'); ?>
                </a>
            </p>
        </div>
    <?php else: ?>
        <div class="browse-container">
            <!-- Supplier Selection -->
            <div class="supplier-selector">
                <label for="supplier-select"><?php esc_html_e('Select Supplier:', 'productsync-merchant-for-importify'); ?></label>
                <select id="supplier-select">
                    <option value=""><?php esc_html_e('-- Choose a Supplier --', 'productsync-merchant-for-importify'); ?></option>
                    <?php foreach ($suppliers as $key => $supplier): ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($selected_supplier, $key); ?>>
                            <?php echo esc_html($supplier['supplier_id']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Filters -->
            <div class="filters-section" style="display:none;">
                <h3><?php esc_html_e('Filter Products', 'productsync-merchant-for-importify'); ?></h3>
                
                <div class="filter-group">
                    <label for="filter-category"><?php esc_html_e('Category:', 'productsync-merchant-for-importify'); ?></label>
                    <select id="filter-category">
                        <option value=""><?php esc_html_e('All Categories', 'productsync-merchant-for-importify'); ?></option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="filter-collection"><?php esc_html_e('Collection:', 'productsync-merchant-for-importify'); ?></label>
                    <select id="filter-collection">
                        <option value=""><?php esc_html_e('All Collections', 'productsync-merchant-for-importify'); ?></option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="filter-brand"><?php esc_html_e('Brand:', 'productsync-merchant-for-importify'); ?></label>
                    <select id="filter-brand">
                        <option value=""><?php esc_html_e('All Brands', 'productsync-merchant-for-importify'); ?></option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="filter-sort"><?php esc_html_e('Sort By:', 'productsync-merchant-for-importify'); ?></label>
                    <select id="filter-sort">
                        <option value="newest"><?php esc_html_e('Newest', 'productsync-merchant-for-importify'); ?></option>
                        <option value="price-asc"><?php esc_html_e('Price: Low to High', 'productsync-merchant-for-importify'); ?></option>
                        <option value="price-desc"><?php esc_html_e('Price: High to Low', 'productsync-merchant-for-importify'); ?></option>
                        <option value="popular"><?php esc_html_e('Most Popular', 'productsync-merchant-for-importify'); ?></option>
                    </select>
                </div>
                
                <button id="apply-filters" class="button button-primary"><?php esc_html_e('Apply Filters', 'productsync-merchant-for-importify'); ?></button>
                <button id="reset-filters" class="button"><?php esc_html_e('Reset', 'productsync-merchant-for-importify'); ?></button>
            </div>
            
            <!-- Markup/Discount Section -->
            <div class="markup-section" style="display:none;">
                <h3><?php esc_html_e('Add Pricing', 'productsync-merchant-for-importify'); ?></h3>
                
                <div class="markup-options">
                    <label>
                        <input type="radio" name="markup-type" value="none" checked/>
                        <?php esc_html_e('Keep Original Price', 'productsync-merchant-for-importify'); ?>
                    </label>
                    
                    <label>
                        <input type="radio" name="markup-type" value="add"/>
                        <?php esc_html_e('Add Markup', 'productsync-merchant-for-importify'); ?>
                    </label>
                    <input type="number" id="markup-add" min="0" max="100" step="0.01" placeholder="%" style="display:none;"/>
                    
                    <label>
                        <input type="radio" name="markup-type" value="subtract"/>
                        <?php esc_html_e('Subtract Discount', 'productsync-merchant-for-importify'); ?>
                    </label>
                    <input type="number" id="markup-subtract" min="0" max="100" step="0.01" placeholder="%" style="display:none;"/>
                </div>
            </div>
            
            <!-- Products List -->
            <div class="products-section" style="display:none;">
                <h3><?php esc_html_e('Available Products', 'productsync-merchant-for-importify'); ?></h3>
                
                <div class="products-toolbar">
                    <label>
                        <input type="checkbox" id="select-all" />
                        <?php esc_html_e('Select All', 'productsync-merchant-for-importify'); ?>
                    </label>
                    <button id="import-to-draft" class="button button-secondary" disabled>
                        <?php esc_html_e('Import to Draft', 'productsync-merchant-for-importify'); ?>
                    </button>
                    <button id="import-and-publish" class="button button-primary" disabled>
                        <?php esc_html_e('Import & Publish', 'productsync-merchant-for-importify'); ?>
                    </button>
                </div>
                
                <div id="products-list" class="products-list">
                    <p class="loading"><?php esc_html_e('Loading products...', 'productsync-merchant-for-importify'); ?></p>
                </div>
                
                <div class="pagination">
                    <button id="prev-page" class="button"><?php esc_html_e('« Previous', 'productsync-merchant-for-importify'); ?></button>
                    <span id="page-info"></span>
                    <button id="next-page" class="button"><?php esc_html_e('Next »', 'productsync-merchant-for-importify'); ?></button>
                </div>
            </div>
            
            <div id="import-message" style="display:none; margin:20px 0; padding:15px; border-radius:5px;"></div>
        </div>
    <?php endif; ?>
</div>




