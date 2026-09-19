<?php
/**
 * Importify Merchant Suppliers Management Page
 */

if (!defined('ABSPATH')) {
    exit;
}

$settings = Importify_Merchant_Settings::get_instance();
$suppliers = $settings->get_suppliers();
?>


<div class="wrap productsync-merchant-for-importify">
    <h1><?php esc_html_e('Manage Suppliers', 'productsync-merchant-for-importify'); ?></h1>
    
    <?php if (empty($suppliers)): ?>
        <div class="notice notice-info">
            <p>
                <?php esc_html_e('No suppliers configured yet.', 'productsync-merchant-for-importify'); ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=productsync-merchant-for-importify-settings')); ?>">
                    <?php esc_html_e('Add a supplier', 'productsync-merchant-for-importify'); ?>
                </a>
            </p>
        </div>
    <?php else: ?>
        <div class="suppliers-grid">
            <?php foreach ($suppliers as $supplier_key => $supplier): ?>
                <div class="supplier-card">
                    <div class="supplier-header">
                        <h3><?php echo esc_html($supplier['supplier_id']); ?></h3>
                        <span class="supplier-status active"><?php esc_html_e('Active', 'productsync-merchant-for-importify'); ?></span>
                    </div>
                    
                    <div class="supplier-details">
                        <p>
                            <strong><?php esc_html_e('Endpoint:', 'productsync-merchant-for-importify'); ?></strong><br/>
                            <code><?php echo esc_html($supplier['api_endpoint']); ?></code>
                        </p>
                        <p>
                            <strong><?php esc_html_e('Added:', 'productsync-merchant-for-importify'); ?></strong><br/>
                            <?php echo esc_html($supplier['created']); ?>
                        </p>
                        <p>
                            <strong><?php esc_html_e('Last Updated:', 'productsync-merchant-for-importify'); ?></strong><br/>
                            <?php echo esc_html($supplier['updated']); ?>
                        </p>
                    </div>
                    
                    <div class="supplier-actions">
                        <a href="<?php echo esc_url(add_query_arg(array('page' => 'productsync-merchant-for-importify-browse', 'supplier' => $supplier_key), admin_url('admin.php'))); ?>" class="button button-primary">
                            <?php esc_html_e('Browse Products', 'productsync-merchant-for-importify'); ?>
                        </a>
                        <button class="button test-connection" data-supplier-id="<?php echo esc_attr($supplier_key); ?>">
                            <?php esc_html_e('Test Connection', 'productsync-merchant-for-importify'); ?>
                        </button>
                    </div>
                    
                    <div class="supplier-message" style="display:none; margin-top:10px;"></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

