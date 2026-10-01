<?php
/**
 * Redesigned Disable out of stock products Page.
 * Uses Tailwind CSS and Font Awesome for a modern UI.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if (!current_user_can('manage_woocommerce')) {
    wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'productsync-merchant-for-importify'));
}



// Logic for handling form submission stays the same
$message = '';
if (isset($_POST['disable_stock_submit'])) {
    check_admin_referer('importify_disable_stock_settings', 'disable_stock_nonce');
    $disable_stock = isset($_POST['disable_stock']) ? 'yes' : 'no';

    if ($disable_stock === 'yes') {
        $disabled_count = importify_disable_out_of_stock_products();
        update_option('importify_disable_out_of_stock', 'yes');
        $message = sprintf(esc_html__('Settings saved. %d products were successfully processed.', 'productsync-merchant-for-importify'), $disabled_count);
    } else {
        update_option('importify_disable_out_of_stock', 'no');
        $message = esc_html__('Settings saved. Automatic disabling is currently inactive.', 'productsync-merchant-for-importify');
    }
}

$current_setting = get_option('importify_disable_out_of_stock', 'no');
$is_enabled = ($current_setting === 'yes');
?>


<div class="importify-container max-w-4xl mx-auto my-10 px-4 font-sans antialiased text-slate-800">
    
    <div class="flex items-center gap-4 mb-8">
        <div class="w-12 h-12 bg-indigo-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-indigo-200">
            <i class="fas fa-boxes-stacked text-xl"></i>
        </div>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900"><?php esc_html_e('Inventory Management', 'productsync-merchant-for-importify'); ?></h1>
            <p class="text-slate-500"><?php esc_html_e('Automate your product visibility based on real-time stock levels.', 'productsync-merchant-for-importify'); ?></p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-lg flex items-center gap-3 text-emerald-700">
            <i class="fas fa-circle-check"></i>
            <span class="text-sm font-medium"><?php echo esc_html($message); ?></span>
        </div>
    <?php endif; ?>

    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-6 md:p-8">
            <form method="post" class="space-y-6">
                <?php wp_nonce_field('importify_disable_stock_settings', 'disable_stock_nonce'); ?>
                <div class="flex flex-col md:flex-row md:items-start justify-between gap-6">
                    <div class="max-w-xl">
                        <h2 class="text-lg font-semibold text-slate-900 mb-2">
                            <?php esc_html_e('Auto-Draft Out of Stock Items', 'productsync-merchant-for-importify'); ?>
                        </h2>
                        <p class="text-slate-600 leading-relaxed">
                            <?php esc_html_e('When enabled, Importify will automatically monitor your inventory. If a product becomes unavailable, it will be moved to "Draft" status and hidden from your storefront to maintain a clean shopping experience.', 'productsync-merchant-for-importify'); ?>
                        </p>
                        
                        <div class="mt-4 flex items-center gap-2 inline-flex bg-slate-50 px-3 py-2 rounded-lg border border-slate-100">
                            <i class="fas fa-info-circle text-indigo-500"></i>
                            <span class="text-xs text-slate-500 italic">
                                <?php esc_html_e('Note: Some merchants prefer keeping items active for backorders. Enable only if you wish to stop all sales for out-of-stock items.', 'productsync-merchant-for-importify'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center">
                        <label for="disable_stock" class="inline-flex relative items-center cursor-pointer">
                            <input type="checkbox" id="disable_stock" name="disable_stock" value="yes" class="sr-only peer" <?php checked('yes', $current_setting); ?>>
                            <div class="w-14 h-7 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-100 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-indigo-600"></div>
                            <span class="ml-3 text-sm font-semibold <?php echo $is_enabled ? 'text-indigo-600' : 'text-slate-400'; ?>">
                                <?php $is_enabled ? esc_html_e('Active', 'productsync-merchant-for-importify') : esc_html_e('Inactive', 'productsync-merchant-for-importify'); ?>
                            </span>
                        </label>
                    </div>
                </div>

                <hr class="border-slate-100">

                <div class="flex items-center justify-between pt-2">
                    <div class="flex items-center gap-2">
                        <div class="w-2 h-2 rounded-full <?php echo $is_enabled ? 'bg-emerald-500 animate-pulse' : 'bg-slate-300'; ?>"></div>
                        <span class="text-xs font-bold uppercase tracking-widest text-slate-400">
                            <?php echo $is_enabled ? esc_html__('System Monitoring', 'productsync-merchant-for-importify') : esc_html__('System Standby', 'productsync-merchant-for-importify'); ?>
                        </span>
                    </div>
                    <button type="submit" name="disable_stock_submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-6 rounded-xl transition-all duration-200 shadow-md shadow-indigo-100 flex items-center gap-2">
                        <i class="fas fa-save"></i>
                        <?php esc_html_e('Update Preferences', 'productsync-merchant-for-importify'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>