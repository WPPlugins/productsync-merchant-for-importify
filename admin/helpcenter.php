<?php
/**
 * Help Center page for the Importify WordPress plugin.
 * Displays FAQ articles and links to knowledge base.
 * Modern redesign with Tailwind CSS & Font Awesome.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Check user capabilities
if ( ! current_user_can( 'manage_woocommerce' ) ) {
    wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'productsync-merchant-for-importify' ) );
}



// Sample articles data (enriched with Font Awesome icons mapping)
$articles = [
    [
        'title' => 'Getting Started with Importify',
        'excerpt' => 'Master the basics: Learn how to set up your first import and navigate your dashboard effectively.',
        'category' => 'merchant-woocommerce-getting-started',
        'category_name' => 'Merchant (Woo): Getting Started',
        'icon' => 'fa-rocket',
        'link' => 'https://importify.co.za/helpcenter/?category=merchant-woocommerce-getting-started'
    ],
    [
        'title' => 'Connecting Your WooCommerce Store',
        'excerpt' => 'A step-by-step guide to linking your WooCommerce store with Importify for seamless product syncing.',
        'category' => 'merchant-woocommerce-setup',
        'category_name' => 'Merchant (Woo): Setup & Install',
        'icon' => 'fa-plug',
        'link' => 'https://importify.co.za/helpcenter/?category=merchant-woocommerce-setup'
    ],
    [
        'title' => 'Product Importing: Best Practices',
        'excerpt' => 'Maximize efficiency with expert tips and tricks for high-quality product importing and optimization.',
        'category' => 'merchant-woocommerce-importing',
        'category_name' => 'Merchant (Woo): Product Importing',
        'icon' => 'fa-download',
        'link' => 'https://importify.co.za/helpcenter/?category=merchant-woocommerce-importing'
    ],
    [
        'title' => 'WooCommerce Legacy REST API',
        'excerpt' => 'Importify requires the WooCommerce Legacy REST API plugin to securely import products to your store.',
        'category' => 'merchant-woocommerce-legacy-rest-api',
        'category_name' => 'Merchant (Woo): API Requirements',
        'icon' => 'fa-cogs',
        'link' => 'https://importify.co.za/helpcenter/?category=merchant-woocommerce-legacy-rest-api'
    ],
    [
        'title' => 'B2B: Importing from Your Suppliers',
        'excerpt' => 'Streamline your B2B workflow by importing products directly from your established supplier network.',
        'category' => 'merchant-woocommerce-b2b',
        'category_name' => 'Merchant (Woo): B2B',
        'icon' => 'fa-handshake',
        'link' => 'https://importify.co.za/helpcenter/?category=merchant-woocommerce-b2b'
    ],
    [
        'title' => 'Marketplace: Built for Dropshipping',
        'excerpt' => 'Scale without inventory. Discover how to import products from trusted global suppliers via the Marketplace.',
        'category' => 'merchant-woocommerce-marketplace',
        'category_name' => 'Merchant (Woo): Marketplace',
        'icon' => 'fa-globe',
        'link' => 'https://importify.co.za/helpcenter/?category=merchant-woocommerce-marketplace'
    ],
    [
        'title' => 'Optimizing Product SEO',
        'excerpt' => 'Boost your store\'s visibility by learning how to import and configure SEO-ready products.',
        'category' => 'merchant-woocommerce-product-seo',
        'category_name' => 'Merchant (Woo): Product SEO',
        'icon' => 'fa-chart-line',
        'link' => 'https://importify.co.za/helpcenter/?category=merchant-woocommerce-product-seo'
    ],
    [
        'title' => 'Bulk Product Editing',
        'excerpt' => 'Save time by using bulk editing tools to manage pricing, descriptions, and stock across multiple products.',
        'category' => 'merchant-woocommerce-features',
        'category_name' => 'Merchant (Woo): Core Features',
        'icon' => 'fa-tools',
        'link' => 'https://importify.co.za/helpcenter/?category=merchant-woocommerce-features'
    ]
];

// Categories with nice labels
$categories = [
    'all' => 'All Articles',
    'merchant-woocommerce-getting-started' => 'Getting Started',
    'merchant-woocommerce-setup' => 'Setup & Install',
    'merchant-woocommerce-importing' => 'Product Importing',
    'merchant-woocommerce-legacy-rest-api' => 'API Requirements',
    'merchant-woocommerce-product-seo' => 'SEO Optimization',
    'merchant-woocommerce-features' => 'Core Features',
    'merchant-woocommerce-b2b' => 'B2B',
    'merchant-woocommerce-marketplace' => 'Marketplace'
];

// Helper to render Font Awesome icon
function get_fa_icon($icon_name) {
    return '<i class="fas ' . esc_attr($icon_name) . ' text-2xl"></i>';
}
?>

<div class="importify-help-container max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    <!-- Hero Section with gradient background -->
    <div class="bg-gradient-to-br from-blue-50 via-white to-indigo-50 rounded-2xl shadow-sm border border-gray-100 p-6 md:p-10 mb-12 text-center">
        <div class="max-w-3xl mx-auto">
            <div class="inline-flex items-center justify-center bg-primary-100 text-primary-700 px-4 py-1 rounded-full text-sm font-medium mb-4">
                <i class="fas fa-life-ring mr-2"></i> Help Center
            </div>
            <h1 class="text-3xl md:text-5xl font-bold text-gray-900 tracking-tight mb-4">Welcome to Importify Help Center</h1>
            <p class="text-lg text-gray-600 mb-8">Find answers, master product importing, and scale your WooCommerce store with expert guides.</p>
            
            <!-- Enhanced Search Bar -->
            <div class="relative max-w-2xl mx-auto">
                <i class="fas fa-search absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input type="text" 
                       id="importify-search" 
                       class="w-full pl-11 pr-12 py-3 border border-gray-200 rounded-xl shadow-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all bg-white text-gray-800" 
                       placeholder="Search for articles, guides, and tutorials..." 
                       autocomplete="off">
                <button id="importify-search-clear" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 hidden transition">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Categories Filter - Scrollable on mobile but clean -->
    <div class="mb-10 overflow-x-auto pb-2">
        <div class="flex flex-wrap gap-2 justify-center">
            <?php foreach ($categories as $key => $name): ?>
                <button class="importify-category-btn px-5 py-2 rounded-full text-sm font-medium transition-all <?php echo $key === 'all' ? 'active bg-primary-600 text-white shadow-md' : 'bg-white text-gray-700 hover:bg-gray-50 border border-gray-200'; ?>" 
                        data-category="<?php echo esc_attr($key); ?>">
                    <?php echo esc_html($name); ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Top Articles Grid -->
    <div class="mb-12">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2"><i class="fas fa-star text-yellow-500"></i> Featured Guides</h2>
            <span class="text-sm text-gray-400 bg-gray-100 px-3 py-1 rounded-full"><i class="far fa-file-alt mr-1"></i> <?php echo count($articles); ?> articles</span>
        </div>
        <div class="importify-articles-grid grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($articles as $article): ?>
                <div class="importify-article-card bg-white rounded-xl border border-gray-100 shadow-sm hover:shadow-lg transition-all duration-200 overflow-hidden group" data-category="<?php echo esc_attr($article['category']); ?>">
                    <div class="p-6">
                        <div class="w-12 h-12 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center mb-4 group-hover:bg-primary-100 transition">
                            <?php echo get_fa_icon($article['icon']); ?>
                        </div>
                        <h3 class="importify-article-title text-xl font-semibold text-gray-800 mb-2 line-clamp-2"><?php echo esc_html($article['title']); ?></h3>
                        <p class="importify-article-excerpt text-gray-500 text-sm mb-4 line-clamp-2"><?php echo esc_html($article['excerpt']); ?></p>
                        <div class="flex items-center justify-between mt-2">
                            <span class="text-xs text-primary-600 bg-primary-50 px-2 py-1 rounded-full"><i class="far fa-folder-open mr-1"></i> <?php echo esc_html($article['category_name']); ?></span>
                            <div class="flex gap-1">
                                <button class="importify-feedback-btn text-gray-400 hover:text-green-500 transition text-sm" data-feedback="helpful" title="Helpful"><i class="far fa-thumbs-up"></i></button>
                                <button class="importify-feedback-btn text-gray-400 hover:text-red-500 transition text-sm ml-1" data-feedback="not helpful" title="Not helpful"><i class="far fa-thumbs-down"></i></button>
                            </div>
                        </div>
                        <a href="<?php echo esc_url($article['link']); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-between w-full mt-5 pt-3 border-t border-gray-100 text-primary-600 font-medium text-sm group-hover:text-primary-700 transition">
                            <span>Read full guide</span>
                            <i class="fas fa-arrow-right transform group-hover:translate-x-1 transition"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Knowledge Base CTA - modern card with illustration feel -->
    <div class="relative bg-gradient-to-r from-primary-700 to-indigo-800 rounded-2xl shadow-xl overflow-hidden mb-16">
        <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%23ffffff" fill-opacity="0.2"%3E%3Cpath d="M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')]"></div>
        <div class="relative px-6 py-12 md:py-16 text-center text-white">
            <i class="fas fa-book-open text-4xl mb-4 opacity-90"></i>
            <h2 class="text-3xl md:text-4xl font-bold mb-3 text-white">Explore Our Complete Knowledge Base</h2>
            <p class="text-indigo-100 max-w-2xl mx-auto mb-8 text-lg">Get the most out of Importify with comprehensive documentation, video tutorials, and expert insights.</p>
            <div class="flex flex-wrap gap-4 justify-center">
                <a href="https://importify.co.za/helpcenter" target="_blank" class="inline-flex items-center gap-2 bg-white text-primary-700 px-6 py-3 rounded-xl font-semibold shadow-lg hover:shadow-xl transition hover:bg-gray-50"><i class="fas fa-graduation-cap"></i> Browse Knowledge Base</a>
                <a href="https://importify.co.za/support" target="_blank" class="inline-flex items-center gap-2 bg-transparent border-2 border-white text-white hover:text-white px-6 py-3 rounded-xl font-semibold transition"><i class="fas fa-ticket-alt"></i> Submit a Ticket</a>
            </div>
        </div>
    </div>
    
    <!-- Additional Resources - Modern 3 Column Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8">
        <div class="bg-white rounded-2xl border border-gray-100 p-6 text-center hover:shadow-md transition group">
            <div class="w-16 h-16 bg-gradient-to-br from-blue-400 to-blue-600 rounded-2xl flex items-center justify-center text-white mx-auto mb-4 shadow-md group-hover:scale-105 transition"><i class="fas fa-comment-dots text-2xl"></i></div>
            <h4 class="text-xl font-semibold text-gray-800 mb-2">Live Chat Support</h4>
            <p class="text-gray-500 text-sm mb-4">Chat with our support team in real-time</p>
            <a href="https://importify.co.za/support" class="inline-flex items-center text-primary-600 font-medium gap-1 group-hover:gap-2 transition-all">Start Chat <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-6 text-center hover:shadow-md transition group">
            <div class="w-16 h-16 bg-gradient-to-br from-green-400 to-emerald-600 rounded-2xl flex items-center justify-center text-white mx-auto mb-4 shadow-md group-hover:scale-105 transition"><i class="fas fa-envelope text-2xl"></i></div>
            <h4 class="text-xl font-semibold text-gray-800 mb-2">Email Support</h4>
            <p class="text-gray-500 text-sm mb-4">Get help via email within 24 hours</p>
            <a href="mailto:help@importify.co.za" class="inline-flex items-center text-primary-600 font-medium gap-1 group-hover:gap-2 transition-all">Send Message <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-6 text-center hover:shadow-md transition group">
            <div class="w-16 h-16 bg-gradient-to-br from-purple-400 to-purple-600 rounded-2xl flex items-center justify-center text-white mx-auto mb-4 shadow-md group-hover:scale-105 transition"><i class="fas fa-book text-2xl"></i></div>
            <h4 class="text-xl font-semibold text-gray-800 mb-2">Documentation</h4>
            <p class="text-gray-500 text-sm mb-4">Browse our documentation</p>
            <a href="https://importify.co.za/helpcenter" class="inline-flex items-center text-primary-600 font-medium gap-1 group-hover:gap-2 transition-all">Read Docs <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</div>