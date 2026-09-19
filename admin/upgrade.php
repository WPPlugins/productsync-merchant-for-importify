<?php
/**
 * Upgrade Page.
 * Show upgrade plans for the Importify plugin.
 * It is intended to be used as part of a WordPress plugin.
 * Free Plan, Premium Plan and yearly premium plan details with features and benefits.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

if (!current_user_can('manage_woocommerce')) {
    wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'productsync-merchant-for-importify'));
}

// Check if user is already premium - redirect to dashboard
if (Importify_Merchant_Settings::is_premium()) {
    echo '<div class="wrap">';
    echo '<h1>' . esc_html__('You\'re Already Premium!', 'productsync-merchant-for-importify') . '</h1>';
    echo '<div style="margin: 30px 0; padding: 30px; background: linear-gradient(135deg, #fff8e1 0%, #ffe082 100%); border-radius: 8px; border: 2px solid #ffc107;">';
    echo '<div style="font-size: 48px; margin-bottom: 15px;"><i class="fa-solid fa-crown"></i></div>';
    echo '<h2 style="color: #333; margin: 0 0 15px 0;">' . esc_html__('Premium Member', 'productsync-merchant-for-importify') . '</h2>';
    echo '<p style="color: #666; font-size: 16px; margin-bottom: 20px;">' . esc_html__('Thank you for being a Premium member! You have full access to all Importify features.', 'productsync-merchant-for-importify') . '</p>';
    echo '<a href="' . esc_url(admin_url('admin.php?page=productsync-merchant-for-importify')) . '" class="button button-primary button-large">' . esc_html__('Go to Dashboard', 'productsync-merchant-for-importify') . '</a>';
    echo '</div>';
    echo '</div>';
    return;
}

echo '<div class="wrap importify-upgrade-page bg-gradient-to-br from-gray-50 to-gray-100 py-12 px-4">';
echo '<div class="max-w-7xl mx-auto">';

// Header Section with improved visual appeal
echo '<div class="text-center mb-16">';
echo '<div class="inline-flex items-center justify-center w-20 h-20 bg-blue-100 rounded-full mb-6">';
echo '<i class="fas fa-gem text-3xl text-blue-600"></i>';
echo '</div>';
echo '<h1 class="text-5xl font-extrabold text-gray-900 mb-4 tracking-tight">' . esc_html__('Elevate Your E-Commerce with', 'productsync-merchant-for-importify') . ' <span class="text-blue-600">Importify Premium</span></h1>';
echo '<p class="text-xl text-gray-600 max-w-3xl mx-auto leading-relaxed">' . esc_html__('Unlock unlimited potential and grow your business with no limits.', 'productsync-merchant-for-importify') . '</p>';
echo '<div class="mt-6 flex justify-center gap-2">';
echo '<span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800"><i class="fas fa-check-circle mr-1 text-green-600"></i> 15-Day Money-Back</span>';
echo '<span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800"><i class="fas fa-headset mr-1 text-blue-600"></i> 24/7 Priority Support</span>';
echo '<span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-800"><i class="fas fa-rocket mr-1 text-purple-600"></i> Instant Access</span>';
echo '</div>';
echo '</div>';

// Pricing Cards Grid - Modern, clean, engaging design
echo '<div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-24 items-stretch">';
    
    // Free Plan Card
    echo '<div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200 flex flex-col transition-all duration-300 hover:shadow-xl hover:-translate-y-1">';
    echo '<div class="p-8 text-center bg-white">';
    echo '<div class="w-16 h-16 bg-gradient-to-br from-gray-100 to-gray-200 rounded-2xl flex items-center justify-center mx-auto mb-4">';
    echo '<i class="fas fa-box-open text-2xl text-gray-600"></i>';
    echo '</div>';
    echo '<h3 class="text-2xl font-bold text-gray-800">' . esc_html__('Free Trial', 'productsync-merchant-for-importify') . '</h3>';
    echo '<div class="mt-5 flex items-baseline justify-center">';
    echo '<span class="text-5xl font-extrabold text-gray-900">$0</span>';
    echo '</div>';
    echo '<p class="text-sm text-gray-500 mt-2">' . esc_html__('No credit card required', 'productsync-merchant-for-importify') . '</p>';
    echo '<div class="mt-4 inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-amber-100 text-amber-700">';
    echo '<i class="fas fa-hourglass-half mr-1 text-amber-600"></i>' . esc_html__('Expires in 7 days', 'productsync-merchant-for-importify');
    echo '</div>';
    echo '</div>';
    echo '<div class="p-8 pt-0 flex-grow">';
    echo '<ul class="space-y-4">';
    $free_features = [
        'Access to all core features',
        'Ideal for testing and evaluation',
        'Standard support response',
        'Limited to 50 product imports',
        'Basic analytics'
    ];
foreach ($free_features as $feature) {
        echo '<li class="flex items-start"><i class="fas fa-check-circle text-green-500 w-5 mr-3 mt-0.5 flex-shrink-0"></i><span class="text-gray-700">' . esc_html($feature) . '</span></li>';
    }
    echo '</ul>';
    echo '</div>';
    echo '<div class="p-8 pt-0 border-t border-gray-100 mt-auto">';
    echo '<div class="bg-gray-100 rounded-xl py-3 text-center">';
    echo '<span class="text-gray-600 font-semibold">' . esc_html__('Current Plan', 'productsync-merchant-for-importify') . '</span>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    // Premium Monthly Plan (Recommended / Most Popular)
    $premium_features = [
        'Unlimited product imports',
        'Unlimited syncs & updates',
        'Detailed sales & insights',
        'Add automated markups',
        'SEO-ready imports',
        'Free image CDN',
        'Unlimited suppliers',
        'Shopify & Marketplace imports',
        'Bulk stock editing',
        'Duplicate product finder',
        'Full automation',
        'No CSV handling needed',
        'Auto-draft out-of-stock items',
        'Priority customer support',
    ];
    
    echo '<div class="bg-white rounded-2xl shadow-xl overflow-visible border-2 border-blue-500 transform md:scale-105 relative flex flex-col transition-all duration-300 hover:shadow-2xl">';
    echo '<div class="absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-5 py-1.5 rounded-full text-sm font-semibold shadow-lg whitespace-nowrap z-20">';
    echo '<i class="fas fa-star mr-1"></i>' . esc_html__('Most Popular', 'productsync-merchant-for-importify');
    echo '</div>';
    echo '<div class="pt-10 p-8 text-center bg-gradient-to-br from-blue-50 to-indigo-50">';
    echo '<div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-md">';
    echo '<i class="fas fa-crown text-2xl text-white"></i>';
    echo '</div>';
    echo '<h3 class="text-2xl font-bold text-gray-800">' . esc_html__('Premium Monthly', 'productsync-merchant-for-importify') . '</h3>';
    echo '<div class="mt-5 flex items-baseline justify-center">';
    echo '<span class="text-5xl font-extrabold text-gray-900">$12.99</span>';
    echo '<span class="text-gray-500 ml-1">/' . esc_html__('month', 'productsync-merchant-for-importify') . '</span>';
    echo '</div>';
    echo '<p class="text-sm text-gray-500 mt-2">' . esc_html__('Billed monthly • Cancel anytime', 'productsync-merchant-for-importify') . '</p>';
    echo '<div class="mt-4 inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-700">';
    echo '<i class="fas fa-bolt mr-1 text-green-600"></i>' . esc_html__('Full access unlocked', 'productsync-merchant-for-importify');
    echo '</div>';
    echo '</div>';
    echo '<div class="p-8 pt-0 flex-grow">';
    echo '<br>';
    echo '<ul class="space-y-3">';
foreach ($premium_features as $feature) {
        echo '<li class="flex items-start"><i class="fas fa-check-circle text-green-500 w-5 mr-3 mt-0.5 flex-shrink-0"></i><span class="text-gray-700">' . esc_html($feature) . '</span></li>';
    }
    echo '</ul>';
    echo '</div>';
    echo '<div class="p-8 pt-0 border-t border-gray-100">';
    echo '<a href="https://importify.co.za/pricing" target="_blank" class="group flex items-center justify-center w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white hover:text-white font-semibold py-3.5 px-4 rounded-xl transition duration-200 shadow-md hover:shadow-lg">';
    echo '<span class="text-white group-hover:text-white">' . esc_html__('Start Premium Monthly', 'productsync-merchant-for-importify') . '</span>';
    echo '<i class="fas fa-arrow-right ml-2 text-white group-hover:text-white group-hover:translate-x-1 transition-all duration-200"></i>';
    echo '</a>';
    echo '<p class="text-xs text-center text-gray-500 mt-3">' . esc_html__('No long-term commitment', 'productsync-merchant-for-importify') . '</p>';
    echo '</div>';
    echo '</div>';
    
    // Premium Yearly Plan (Best Value)
    echo '<div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200 flex flex-col transition-all duration-300 hover:shadow-xl hover:-translate-y-1">';
    echo '<div class="p-8 text-center bg-gradient-to-br from-green-50 to-emerald-50">';
    echo '<div class="w-16 h-16 bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-md">';
    echo '<i class="fas fa-calendar-check text-2xl text-white"></i>';
    echo '</div>';
    echo '<h3 class="text-2xl font-bold text-gray-800">' . esc_html__('Premium Yearly', 'productsync-merchant-for-importify') . '</h3>';
    echo '<div class="mt-5 flex items-baseline justify-center">';
    echo '<span class="text-5xl font-extrabold text-gray-900">$135</span>';
    echo '<span class="text-gray-500 ml-1">/' . esc_html__('year', 'productsync-merchant-for-importify') . '</span>';
    echo '</div>';
    echo '<div class="mt-2 inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-green-100 text-green-700">';
    echo '<i class="fas fa-tag mr-1 text-green-600"></i>' . esc_html__('Save 13%', 'productsync-merchant-for-importify') . ' <span class="mx-1">•</span> ' . esc_html__('Get 1.5+ months free', 'productsync-merchant-for-importify');
    echo '</div>';
    echo '<p class="text-sm text-gray-500 mt-2">' . sprintf(esc_html__('Just %s per month', 'productsync-merchant-for-importify'), '<span class="font-semibold">$11.25</span>') . '</p>';
    echo '</div>';
    echo '<div class="p-8 pt-0 flex-grow">';
    echo '<br>';
    echo '<ul class="space-y-3">';
foreach ($premium_features as $feature) {
        echo '<li class="flex items-start"><i class="fas fa-check-circle text-green-500 w-5 mr-3 mt-0.5 flex-shrink-0"></i><span class="text-gray-700">' . esc_html($feature) . '</span></li>';
    }
    echo '<li class="flex items-start bg-green-50 -mx-2 px-2 py-1.5 rounded-lg"><i class="fas fa-gift text-green-600 w-5 mr-3 mt-0.5 flex-shrink-0"></i><span class="text-green-800 font-semibold">' . esc_html__('Bonus: 15% savings + exclusive yearly perks', 'productsync-merchant-for-importify') . '</span></li>';
    echo '</ul>';
    echo '</div>';
    echo '<div class="p-8 pt-0 border-t border-gray-100">';
    echo '<a href="https://importify.co.za/pricing" target="_blank" class="group flex items-center justify-center w-full bg-gray-800 hover:bg-gray-900 text-white hover:text-white font-semibold py-3.5 px-4 rounded-xl transition duration-200 shadow-md hover:shadow-lg">';
    echo '<span class="text-white group-hover:text-white">' . esc_html__('Get Premium Yearly', 'productsync-merchant-for-importify') . '</span>';
    echo '<i class="fas fa-arrow-right ml-2 text-white group-hover:text-white group-hover:translate-x-1 transition-all duration-200"></i>';
    echo '</a>';
    echo '<p class="text-xs text-center text-gray-500 mt-3">' . esc_html__('Best value • Save $20.88/year', 'productsync-merchant-for-importify') . '</p>';
    echo '</div>';
    echo '</div>';

echo '</div>'; // End pricing cards grid

// Feature Comparison Table (Enhanced with better styling)
echo '<div class="bg-white rounded-2xl shadow-xl p-8 mb-24 overflow-x-auto">';
echo '<div class="text-center mb-8">';
echo '<div class="inline-flex items-center justify-center w-14 h-14 bg-indigo-100 rounded-xl mb-4">';
echo '<i class="fas fa-table-list text-2xl text-indigo-600"></i>';
echo '</div>';
echo '<h2 class="text-3xl font-bold text-gray-800">' . esc_html__('Feature Comparison', 'productsync-merchant-for-importify') . '</h2>';
echo '<p class="text-gray-500 mt-2">' . esc_html__('See what you get with each plan', 'productsync-merchant-for-importify') . '</p>';
echo '</div>';
echo '<table class="min-w-full border-collapse">';
echo '<thead>';
echo '<tr class="border-b-2 border-gray-200 bg-gray-50">';
echo '<th class="text-left py-4 px-6 font-semibold text-gray-700 text-base">' . esc_html__('Feature', 'productsync-merchant-for-importify') . '</th>';
echo '<th class="text-center py-4 px-6 font-semibold text-gray-700">' . esc_html__('Free Trial', 'productsync-merchant-for-importify') . '</th>';
echo '<th class="text-center py-4 px-6 font-semibold text-blue-700 bg-blue-50/30">' . esc_html__('Premium Monthly', 'productsync-merchant-for-importify') . '</th>';
echo '<th class="text-center py-4 px-6 font-semibold text-green-700 bg-green-50/30">' . esc_html__('Premium Yearly', 'productsync-merchant-for-importify') . '</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

$comparison_features = [
    'Free Trial Period' => '7 days',
    'Unlimited product imports' => false,
    'Unlimited products per import' => false,
    'Unlimited syncs' => false,
    'Automated product updates' => false,
    'Add a markup' => false,
    'Import SEO-ready products' => false,
    'Unlimited suppliers' => false,
    'Import products from Shopify' => false,
    'Import products from Marketplace' => false,
    'Edit bulk stock' => false,
    'Find duplicate products' => false,
    'Detailed Sales & Insights' => false,
    'Free image CDN for imported products' => false,
    'Full automation' => false,
    "No CSV's - reduced work" => false,
    'Auto set to draft out-of-stock items' => false,
    'Priority customer support' => false,
];

foreach ($comparison_features as $feature => $is_pro_only) {
    echo '<tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">';
    echo '<td class="py-3.5 px-6 font-medium text-gray-800">' . esc_html($feature) . '</td>';
    
    // Free tier column
    if ($feature === 'Free Trial Period') {
        echo '<td class="text-center py-3.5 px-6 text-amber-600 font-medium"><i class="fas fa-hourglass-half mr-1"></i> ' . esc_html__('7 days', 'productsync-merchant-for-importify') . '</td>';
    } else {
        echo '<td class="text-center py-3.5 px-6 text-gray-400"><i class="fas fa-times-circle text-gray-300 text-lg"></i></td>';
    }
    
    // Premium Monthly column
    echo '<td class="text-center py-3.5 px-6 text-green-500 bg-blue-50/10"><i class="fas fa-check-circle text-green-500 text-xl"></i></td>';
    
    // Premium Yearly column
    echo '<td class="text-center py-3.5 px-6 text-green-500 bg-green-50/10"><i class="fas fa-check-circle text-green-500 text-xl"></i></td>';
    echo '</tr>';
}

// Special row for yearly savings
echo '<tr class="bg-gradient-to-r from-green-50 to-emerald-50 border-t-2 border-green-200">';
echo '<td class="py-3.5 px-6 font-bold text-gray-800">' . esc_html__('Annual Savings', 'productsync-merchant-for-importify') . '</td>';
echo '<td class="text-center py-3.5 px-6 text-gray-400">—</td>';
echo '<td class="text-center py-3.5 px-6 text-gray-400">—</td>';
echo '<td class="text-center py-3.5 px-6 font-bold text-green-700"><i class="fas fa-tag mr-1"></i> ' . esc_html__('Save 15%', 'productsync-merchant-for-importify') . '</td>';
echo '</tr>';

echo '</tbody>';
echo '</table>'; // Ensure the table tag itself is closed
echo '</div>';  // This closes the white rounded-2xl shadow-xl container

// Trust Badges / Social Proof Section
echo '<div class="mb-24">';
echo '<div class="text-center mb-10">';
echo '<div class="inline-flex items-center justify-center w-14 h-14 bg-yellow-100 rounded-xl mb-4">';
echo '<i class="fas fa-users text-2xl text-yellow-600"></i>';
echo '</div>';
echo '<h2 class="text-3xl font-bold text-gray-800">' . esc_html__('Trusted by WooCommerce Store Owners Worldwide', 'productsync-merchant-for-importify') . '</h2>';
echo '<p class="text-gray-500 mt-2">' . esc_html__('Join thousands of successful merchants who transformed their business', 'productsync-merchant-for-importify') . '</p>';
echo '</div>';

// Statistics badges
echo '<div class="flex flex-wrap justify-center gap-8 mb-12">';
echo '<div class="text-center"><div class="text-3xl font-bold text-blue-600">3,500+</div><div class="text-sm text-gray-500">' . esc_html__('Active Stores', 'productsync-merchant-for-importify') . '</div></div>';
echo '<div class="text-center"><div class="text-3xl font-bold text-blue-600">4.9</div><div class="text-sm text-gray-500"><i class="fas fa-star text-yellow-400"></i><i class="fas fa-star text-yellow-400"></i><i class="fas fa-star text-yellow-400"></i><i class="fas fa-star text-yellow-400"></i><i class="fas fa-star text-yellow-400"></i> ' . esc_html__('Customer Satisfaction', 'productsync-merchant-for-importify') . '</div></div>';
echo '<div class="text-center"><div class="text-3xl font-bold text-blue-600">200k+</div><div class="text-sm text-gray-500">' . esc_html__('Products Imported Daily', 'productsync-merchant-for-importify') . '</div></div>';
echo '</div>';

echo '<div class="grid grid-cols-1 md:grid-cols-3 gap-6">';

// Testimonial 1
echo '<div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-blue-500 hover:shadow-lg transition duration-200">';
echo '<div class="flex text-yellow-400 mb-4"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>';
echo '<p class="text-gray-700 italic mb-5">"' . esc_html__('Bulk stock editing and full automation cut our inventory workload by over 70%. The duplicate finder was a game-changer for us.', 'productsync-merchant-for-importify') . '"</p>';
echo '<div class="flex items-center"><div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-bold mr-3">J</div><div><p class="font-semibold text-gray-800">Johan van der Merwe</p><p class="text-sm text-gray-500">' . esc_html__('Operations Director, Outdoor & Lifestyle Store', 'productsync-merchant-for-importify') . '</p></div></div>';
echo '</div>';

// Testimonial 2
echo '<div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-blue-500 hover:shadow-lg transition duration-200">';
echo '<div class="flex text-yellow-400 mb-4"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>';
echo '<p class="text-gray-700 italic mb-5">"' . esc_html__('Unlimited suppliers and automated syncs keep our multi-brand store running flawlessly. Worth every penny.', 'productsync-merchant-for-importify') . '"</p>';
echo '<div class="flex items-center"><div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-bold mr-3">E</div><div><p class="font-semibold text-gray-800">Emily Rodriguez</p><p class="text-sm text-gray-500">' . esc_html__('CEO, Multi-Brand Store', 'productsync-merchant-for-importify') . '</p></div></div>';
echo '</div>';

// Testimonial 3
echo '<div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-blue-500 hover:shadow-lg transition duration-200">';
echo '<div class="flex text-yellow-400 mb-4"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>';
echo '<p class="text-gray-700 italic mb-5">"' . esc_html__('The SEO-ready imports and automated markup feature transformed our product pages. Organic traffic increased 40% within three months.', 'productsync-merchant-for-importify') . '"</p>';
echo '<div class="flex items-center"><div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-bold mr-3">D</div><div><p class="font-semibold text-gray-800">Daniel Harrington</p><p class="text-sm text-gray-500">' . esc_html__('Founder, Urban Living Collection', 'productsync-merchant-for-importify') . '</p></div></div>';
echo '</div>';

echo '</div>';
echo '</div>';

// FAQ Section with improved styling
echo '<div class="bg-white rounded-2xl shadow-xl p-8 mb-24">';
echo '<div class="text-center mb-10">';
echo '<div class="inline-flex items-center justify-center w-14 h-14 bg-purple-100 rounded-xl mb-4">';
echo '<i class="fas fa-question-circle text-2xl text-purple-600"></i>';
echo '</div>';
echo '<h2 class="text-3xl font-bold text-gray-800">' . esc_html__('Frequently Asked Questions', 'productsync-merchant-for-importify') . '</h2>';
echo '<p class="text-gray-500 mt-2">' . esc_html__('Everything you need to know about our plans', 'productsync-merchant-for-importify') . '</p>';
echo '</div>';
echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-8">';
$faqs = [
    ['style' => 'fas', 'icon' => 'exchange-alt', 'title' => 'Can I switch plans later?', 'text' => 'Yes! You can upgrade, downgrade, or cancel your plan at any time. If you upgrade mid-cycle, we\'ll prorate the difference.'],
    ['style' => 'fas', 'icon' => 'shield-alt', 'title' => 'Is there a money-back guarantee?', 'text' => 'We offer a 30-day money-back guarantee on all premium plans. Your satisfaction is our priority.'],
    ['style' => 'fab', 'icon' => 'paypal', 'title' => 'What payment methods does Importify accept?', 'text' => 'We support payments via PayPal and all major credit cards through secure checkout.'],
    ['style' => 'fas', 'icon' => 'ban', 'title' => 'Can I cancel my subscription?', 'text' => 'Yes, you can cancel your subscription at any time from your account settings with no hidden fees.'],
];
foreach ($faqs as $faq) {
    echo '<div class="group">';
    echo '<div class="flex items-start space-x-3 p-4 rounded-xl bg-gray-50 group-hover:bg-gray-100 transition-colors duration-200">';
    echo '<div class="flex-shrink-0 w-10 h-10 bg-white rounded-lg flex items-center justify-center shadow-sm">';
    echo '<i class="' . esc_attr($faq['style']) . ' fa-' . esc_attr($faq['icon']) . ' text-blue-500 text-lg"></i>';
    echo '</div>';
echo '<div>';
    echo '<h3 class="text-lg font-semibold text-gray-800 mb-1">' . esc_html($faq['title']) . '</h3>';
    echo '<p class="text-gray-600 leading-relaxed">' . esc_html($faq['text']) . '</p>';
    echo '</div></div></div>';
}
echo '</div></div>';

// Call to Action - Compelling and action-oriented
echo '<a target="_blank" href="https://importify.co.za/pricing/" class="block overflow-hidden rounded-lg border-0 p-0 shadow-none">';
echo '<img src="https://content.importify.co.za/importifycustomfiles/images/dcb8057b7df8360c03429bd8fa/20260525_075022_premium-page-merchants-withfooter.png" alt="' . esc_attr__('Upgrade to Premium', 'productsync-merchant-for-importify') . '" title="' . esc_attr__('Upgrade to Premium', 'productsync-merchant-for-importify') . '" class="w-full h-auto block m-0 p-0 border-none border-0 shadow-none" style="border: none !important; box-shadow: none !important;">';
echo '</a>';
// CTA Ends here

echo '</div>'; // Close max-w-7xl
echo '</div>'; // Close wrap
?>