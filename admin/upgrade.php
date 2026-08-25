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
    wp_die(__('You do not have sufficient permissions to access this page.', 'importify-b2b-supplier-sync'));
}

// Check if user is already premium - show thank you message
if (Importify_Supplier_Settings::is_premium()) {
    echo '<div class="wrap">';
    echo '<h1>' . esc_html__('You\'re Already Premium!', 'importify-b2b-supplier-sync') . '</h1>';
    echo '<div style="margin: 30px 0; padding: 30px; background: linear-gradient(135deg, #fff8e1 0%, #ffe082 100%); border-radius: 8px; border: 2px solid #ffc107;">';
    echo '<div style="font-size: 48px; margin-bottom: 15px;">👑</div>';
    echo '<h2 style="color: #333; margin: 0 0 15px 0;">' . esc_html__('Premium Member', 'importify-b2b-supplier-sync') . '</h2>';
    echo '<p style="color: #666; font-size: 16px; margin-bottom: 20px;">' . esc_html__('Thank you for being a Premium member! You have full access to all Importify features.', 'importify-b2b-supplier-sync') . '</p>';
    echo '<a href="' . esc_url(admin_url('admin.php?page=importify-supplier')) . '" class="button button-primary button-large">' . esc_html__('Go to Dashboard', 'importify-b2b-supplier-sync') . '</a>';
    echo '</div>';
    echo '</div>';
    return;
}

// Main container with Tailwind classes
echo '<div class="importify-upgrade-tailwind bg-gray-50 min-h-screen py-8 px-4 sm:px-6 lg:px-8">';
echo '<div class="max-w-7xl mx-auto">';

// Header Section
echo '<div class="text-center mb-12">';
echo '<h1 class="text-4xl font-extrabold text-gray-900 sm:text-5xl sm:tracking-tight lg:text-6xl">';
echo '<span class="text-indigo-600">' . esc_html__('Get Importify', 'importify-b2b-supplier-sync') . '</span> ';
echo '<span class="text-gray-800">' . esc_html__('Premium', 'importify-b2b-supplier-sync') . '</span>';
echo '</h1>';
echo '<p class="mt-4 text-xl text-gray-600 max-w-3xl mx-auto">' . esc_html__('Unlock the full potential of your business and scale beyond limits.', 'importify-b2b-supplier-sync') . '</p>';
echo '</div>';

// Pricing Cards Grid
echo '<div class="grid grid-cols-1 md:grid-cols-3 gap-8 lg:gap-10 items-stretch mb-16">';
    
    // Free Plan (Free Trial)
    echo '<div class="plan-card bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200 flex flex-col">';
    echo '<div class="p-6 bg-white border-b border-gray-100">';
    echo '<div class="flex justify-between items-start">';
    echo '<div>';
    echo '<h3 class="text-2xl font-bold text-gray-800">' . esc_html__('Free Trial', 'importify-b2b-supplier-sync') . '</h3>';
    echo '<p class="text-gray-500 text-sm mt-1">' . esc_html__('No credit card required', 'importify-b2b-supplier-sync') . '</p>';
    echo '</div>';
    echo '<i class="fas fa-gem text-3xl text-gray-400"></i>';
    echo '</div>';
    echo '<div class="mt-4">';
    echo '<span class="text-4xl font-extrabold text-gray-900">$0</span>';
    echo '</div>';
    echo '</div>';
    echo '<div class="p-6 flex-grow">';
    echo '<ul class="space-y-3">';
    echo '<li class="flex items-start"><i class="fas fa-check-circle text-green-500 mt-0.5 mr-3"></i><span>' . esc_html__('All features', 'importify-b2b-supplier-sync') . '</span></li>';
    echo '<li class="flex items-start"><i class="fas fa-check-circle text-green-500 mt-0.5 mr-3"></i><span>' . esc_html__('Good for testing', 'importify-b2b-supplier-sync') . '</span></li>';
    echo '<li class="flex items-start"><i class="fas fa-check-circle text-green-500 mt-0.5 mr-3"></i><span>' . esc_html__('Basic support', 'importify-b2b-supplier-sync') . '</span></li>';
    echo '<li class="flex items-start"><i class="fas fa-clock text-orange-400 mt-0.5 mr-3"></i><span>' . esc_html__('Free trial expires in 7 days', 'importify-b2b-supplier-sync') . '</span></li>';
    echo '</ul>';
    echo '</div>';
    echo '<div class="p-6 bg-gray-50">';
    echo '<span class="block w-full text-center py-2 px-4 rounded-lg border border-gray-300 text-gray-500 bg-gray-100 font-semibold cursor-default">' . esc_html__('Current Plan', 'importify-b2b-supplier-sync') . '</span>';
    echo '</div>';
    echo '</div>';
    
    // Premium Monthly Plan (Recommended - Most Popular)
    echo '<div class="plan-card bg-white rounded-2xl shadow-xl overflow-hidden border-2 border-indigo-500 relative flex flex-col transform scale-105 md:scale-100 z-10">';
    echo '<div class="absolute top-0 right-0 bg-indigo-500 text-white px-4 py-1 rounded-bl-xl text-sm font-bold"><i class="fas fa-star mr-1"></i>' . esc_html__('Most Popular', 'importify-b2b-supplier-sync') . '</div>';
    echo '<div class="p-6 bg-gradient-to-r from-indigo-50 to-white border-b border-indigo-100">';
    echo '<div class="flex justify-between items-start">';
    echo '<div>';
    echo '<h3 class="text-2xl font-bold text-indigo-800">' . esc_html__('Premium', 'importify-b2b-supplier-sync') . '</h3>';
    echo '<p class="text-indigo-600 text-sm mt-1 font-medium">' . esc_html__('Monthly Plan', 'importify-b2b-supplier-sync') . '</p>';
    echo '</div>';
    echo '<i class="fas fa-crown text-3xl text-indigo-500"></i>';
    echo '</div>';
    echo '<div class="mt-4 flex items-baseline">';
    echo '<span class="text-5xl font-extrabold text-indigo-700">$12.99</span>';
    echo '<span class="text-gray-600 ml-2">/' . esc_html__('month', 'importify-b2b-supplier-sync') . '</span>';
    echo '</div>';
    echo '<p class="text-gray-500 text-sm mt-1">' . esc_html__('Billed monthly', 'importify-b2b-supplier-sync') . '</p>';
    echo '</div>';
    echo '<div class="p-6 flex-grow">';
    echo '<ul class="space-y-3">';
    $monthly_features = [
        'Automated product distribution with merchants',
        'Export unlimited products',
        'Unlimited syncs',
        'Unlimited products per export',
        'Automated product updates with merchants',
        'Export products to Shopify Stores',
        'Export directly to your Merchant (B2B)',
        'Unlimited merchants',
        'No Export limits',
        'Automated inventory and price synchronization',
        'Publish products to the marketplace',
        'Full Automation - No CSV\'s',
        'Priority customer support'
    ];
    foreach ($monthly_features as $feature) {
        echo '<li class="flex items-start"><i class="fas fa-check-circle text-indigo-500 mt-0.5 mr-3"></i><span class="text-gray-700">' . esc_html($feature) . '</span></li>';
    }
    echo '</ul>';
    echo '</div>';
    echo '<div class="p-6 bg-gray-50">';
    echo '<a href="https://importify.co.za/pricing" target="_blank" class="block w-full text-center bg-indigo-600 text-white font-bold py-3 px-4 rounded-xl transition duration-200 shadow-md hover:text-white"><i class="fas fa-rocket mr-2"></i>' . esc_html__('Get Premium Monthly', 'importify-b2b-supplier-sync') . '</a>';
    echo '</div>';
    echo '</div>';
    
    // Premium Yearly Plan
    echo '<div class="plan-card bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200 flex flex-col">';
    echo '<div class="p-6 bg-white border-b border-gray-100">';
    echo '<div class="flex justify-between items-start">';
    echo '<div>';
    echo '<h3 class="text-2xl font-bold text-gray-800">' . esc_html__('Premium', 'importify-b2b-supplier-sync') . '</h3>';
    echo '<p class="text-gray-500 text-sm mt-1">' . esc_html__('Yearly Plan', 'importify-b2b-supplier-sync') . '</p>';
    echo '</div>';
    echo '<i class="fas fa-calendar-alt text-3xl text-green-600"></i>';
    echo '</div>';
    echo '<div class="mt-4 flex items-baseline">';
    echo '<span class="text-5xl font-extrabold text-gray-900">$135</span>';
    echo '<span class="text-gray-600 ml-2">/' . esc_html__('year', 'importify-b2b-supplier-sync') . '</span>';
    echo '</div>';
    echo '<div class="inline-block bg-green-100 text-green-800 text-xs font-semibold px-2 py-0.5 rounded-full mt-2">' . esc_html__('Save 15%', 'importify-b2b-supplier-sync') . '</div>';
    echo '<p class="text-gray-500 text-sm mt-2">' . esc_html__('Billed annually', 'importify-b2b-supplier-sync') . '</p>';
    echo '</div>';
    echo '<div class="p-6 flex-grow">';
    echo '<ul class="space-y-3">';
    $yearly_features = [
        'Everything in Premium Monthly plus 15% OFF',
        'Automated product distribution with merchants',
        'Export unlimited products',
        'Unlimited syncs',
        'Unlimited products per export',
        'Automated product updates with merchants',
        'Export products to Shopify Stores',
        'Export directly to your Merchant (B2B)',
        'Unlimited merchants',
        'No Export limits',
        'Automated inventory and price synchronization',
        'Publish products to the marketplace',
        'Full Automation - No CSV\'s',
        'Priority customer support'
    ];
    foreach ($yearly_features as $feature) {
        echo '<li class="flex items-start"><i class="fas fa-check-circle text-green-500 mt-0.5 mr-3"></i><span class="text-gray-700">' . esc_html($feature) . '</span></li>';
    }
    echo '</ul>';
    echo '</div>';
    echo '<div class="p-6 bg-gray-50">';
    echo '<a href="https://importify.co.za/pricing" target="_blank" class="block w-full text-center bg-gray-800 hover:text-white text-white font-bold py-3 px-4 rounded-xl transition duration-200 shadow-md"><i class="fas fa-gem mr-2"></i>' . esc_html__('Get Premium Yearly', 'importify-b2b-supplier-sync') . '</a>';
    echo '</div>';
    echo '</div>';

echo '</div>'; // end pricing grid

// Feature Comparison Table
echo '<div class="bg-white rounded-2xl shadow-md overflow-hidden mb-16 border border-gray-200">';
echo '<div class="p-6 border-b border-gray-200 bg-gray-50">';
echo '<h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-table-list text-indigo-500 mr-2"></i>' . esc_html__('Feature Comparison', 'importify-b2b-supplier-sync') . '</h2>';
echo '</div>';
echo '<div class="overflow-x-auto">';
echo '<table class="min-w-full divide-y divide-gray-200">';
echo '<thead class="bg-gray-50">';
echo '<tr>';
echo '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . esc_html__('Feature', 'importify-b2b-supplier-sync') . '</th>';
echo '<th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">' . esc_html__('Free', 'importify-b2b-supplier-sync') . '</th>';
echo '<th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">' . esc_html__('Premium Monthly', 'importify-b2b-supplier-sync') . '</th>';
echo '<th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">' . esc_html__('Premium Yearly', 'importify-b2b-supplier-sync') . '</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody class="bg-white divide-y divide-gray-200">';

// Free trial row
echo '<tr class="hover:bg-gray-50 transition">';
echo '<td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">' . esc_html__('Free Trial', 'importify-b2b-supplier-sync') . '</td>';
echo '<td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-600">' . esc_html__('Expires in 7 days', 'importify-b2b-supplier-sync') . '</td>';
echo '<td class="px-6 py-4 whitespace-nowrap text-center text-sm"><i class="fas fa-check-circle text-green-500 text-lg"></i></td>';
echo '<td class="px-6 py-4 whitespace-nowrap text-center text-sm"><i class="fas fa-check-circle text-green-500 text-lg"></i></td>';
echo '</tr>';

$comparison_features = [
    'Automated product distribution with merchants',
    'Export unlimited products',
    'Unlimited syncs',
    'Unlimited products per export',
    'Automated product updates with merchants',
    'Export products to Shopify Stores',
    'Export directly to your Merchant (B2B)',
    'No Export limits',
    'Automated inventory and price synchronization',
    'Publish products to the marketplace',
    'Full Automation - No CSV\'s',
    'Priority customer support',
];

foreach ($comparison_features as $feature) {
    echo '<tr class="hover:bg-gray-50 transition">';
    echo '<td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">' . esc_html($feature) . '</td>';
    echo '<td class="px-6 py-4 whitespace-nowrap text-center text-sm"><i class="fas fa-times-circle text-gray-400 text-lg"></i></td>';
    echo '<td class="px-6 py-4 whitespace-nowrap text-center text-sm"><i class="fas fa-check-circle text-green-500 text-lg"></i></td>';
    echo '<td class="px-6 py-4 whitespace-nowrap text-center text-sm"><i class="fas fa-check-circle text-green-500 text-lg"></i></td>';
    echo '</tr>';
}

// Yearly bonus row
echo '<tr class="hover:bg-gray-50 transition bg-green-50">';
echo '<td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">' . esc_html__('Plus 15% OFF', 'importify-b2b-supplier-sync') . '</td>';
echo '<td class="px-6 py-4 whitespace-nowrap text-center text-sm"><i class="fas fa-times-circle text-gray-400 text-lg"></i></td>';
echo '<td class="px-6 py-4 whitespace-nowrap text-center text-sm"><i class="fas fa-times-circle text-gray-400 text-lg"></i></td>';
echo '<td class="px-6 py-4 whitespace-nowrap text-center text-sm"><i class="fas fa-check-circle text-green-500 text-lg"></i><span class="ml-1 text-xs font-semibold text-green-600">' . esc_html__('Included', 'importify-b2b-supplier-sync') . '</span></td>';
echo '</tr>';

echo '</tbody>';
echo '</table>';
echo '</div>';
echo '</div>';

// Testimonials Section
// Testimonials Section
echo '<div class="bg-indigo-50 rounded-2xl p-8 mb-16 border border-indigo-100">';
echo '<div class="text-center mb-8">';
echo '<h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-quote-left text-indigo-400 mr-2"></i>' . esc_html__('Trusted by WooCommerce Suppliers Worldwide', 'importify-b2b-supplier-sync') . '</h2>';
echo '</div>';
echo '<div class="grid grid-cols-1 md:grid-cols-3 gap-6">';

// Testimonial 1 - Short & Punchy: Automated Inventory & Price Sync
echo '<div class="bg-white p-6 rounded-xl shadow-sm hover:shadow-md transition duration-200 border border-gray-100">';
echo '<div class="flex text-yellow-400 mb-3"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>';
echo '<p class="text-gray-600 italic mb-4">"' . esc_html__(
    'The price and inventory sync alone saved us 20+ hours weekly. No more manual stock updates across 50+ merchant stores — Importify just handles it automatically.', 'importify-b2b-supplier-sync') . '"</p>';
echo '<div class="flex items-center"><i class="fas fa-user-circle text-3xl text-indigo-300 mr-3"></i><div><p class="font-bold text-gray-800">David Chen</p><p class="text-sm text-gray-500"><i class="fas fa-map-marker-alt mr-1 text-xs"></i>' . esc_html__('Operations Lead, BulkGoods Supply (Singapore)', 'importify-b2b-supplier-sync') . '</p></div></div>';
echo '<div class="mt-3 inline-block bg-indigo-100 text-indigo-700 text-xs font-semibold px-2 py-1 rounded"><i class="fas fa-sync-alt mr-1"></i>' . esc_html__('Loves: Auto Sync', 'importify-b2b-supplier-sync') . '</div>';
echo '</div>';

// Testimonial 2 - Medium Length: Multi-Platform Export (Shopify + WooCommerce)
echo '<div class="bg-white p-6 rounded-xl shadow-sm hover:shadow-md transition duration-200 border border-gray-100">';
echo '<div class="flex text-yellow-400 mb-3"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>';
echo '<p class="text-gray-600 italic mb-4">"' . esc_html__(
    'We run a hybrid B2B model — half our merchants use WooCommerce, the other half Shopify. Before Importify, that meant double the work. Now we publish once, and products go everywhere instantly. No CSV exports, no formatting nightmares. It just works.', 'importify-b2b-supplier-sync') . '"</p>';
echo '<div class="flex items-center"><i class="fas fa-user-circle text-3xl text-indigo-300 mr-3"></i><div><p class="font-bold text-gray-800">Sarah van der Merwe</p><p class="text-sm text-gray-500"><i class="fas fa-map-marker-alt mr-1 text-xs"></i>' . esc_html__('E-commerce Director, TrendWholesale (South Africa)', 'importify-b2b-supplier-sync') . '</p></div></div>';
echo '<div class="mt-3 inline-block bg-indigo-100 text-indigo-700 text-xs font-semibold px-2 py-1 rounded"><i class="fab fa-shopify mr-1"></i><i class="fab fa-woocommerce mr-1"></i>' . esc_html__('Loves: Multi-Platform Export', 'importify-b2b-supplier-sync') . '</div>';
echo '</div>';

// Testimonial 3 - Longer & Detailed: Unlimited Merchants + No Export Limits
echo '<div class="bg-white p-6 rounded-xl shadow-sm hover:shadow-md transition duration-200 border border-gray-100">';
echo '<div class="flex text-yellow-400 mb-3"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>';
echo '<p class="text-gray-600 italic mb-4">"' . esc_html__(
    'As a fast-growing distributor, we onboard 5-10 new merchants every month. Most tools charge per merchant or limit exports — not Importify. Unlimited merchants and zero export caps mean we scale without worrying about hidden costs or hitting arbitrary limits. We\'ve synced over 15,000 SKUs across 120+ merchant stores, and the system hasn\'t blinked. Full automation from product publish to real-time inventory updates. This is what enterprise-grade should look like.', 'importify-b2b-supplier-sync') . '"</p>';
echo '<div class="flex items-center"><i class="fas fa-user-circle text-3xl text-indigo-300 mr-3"></i><div><p class="font-bold text-gray-800">Marcus Thompson</p><p class="text-sm text-gray-500"><i class="fas fa-map-marker-alt mr-1 text-xs"></i>' . esc_html__('CEO, GlobalSupply Network (USA)', 'importify-b2b-supplier-sync') . '</p></div></div>';
echo '<div class="mt-3 inline-block bg-indigo-100 text-indigo-700 text-xs font-semibold px-2 py-1 rounded"><i class="fas fa-infinity mr-1"></i>' . esc_html__('Loves: Unlimited Merchants & Exports', 'importify-b2b-supplier-sync') . '</div>';
echo '</div>';

echo '</div>';
echo '</div>';

// FAQ Section
// FAQ Section
echo '<div class="bg-white rounded-2xl shadow-xl p-8 mb-24">';
echo '<div class="text-center mb-10">';
echo '<div class="inline-flex items-center justify-center w-14 h-14 bg-purple-100 rounded-xl mb-4">';
echo '<i class="fas fa-question-circle text-2xl text-purple-600"></i>';
echo '</div>';
echo '<h2 class="text-3xl font-bold text-gray-800">' . esc_html__('Frequently Asked Questions', 'importify-b2b-supplier-sync') . '</h2>';
echo '<p class="text-gray-500 mt-2">' . esc_html__('Everything you need to know about our plans', 'importify-b2b-supplier-sync') . '</p>';
echo '</div>';

echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-8">';

$faqs = [
    [
        'style' => 'fas', 
        'icon'  => 'exchange-alt', 
        'title' => 'Can I switch plans later?', 
        'text'  => 'Yes! You can upgrade, downgrade, or cancel your plan at any time. If you upgrade mid-cycle, we\'ll prorate the difference.'
    ],
    [
        'style' => 'fas', 
        'icon'  => 'shield-alt', 
        'title' => 'Is there a money-back guarantee?', 
        'text'  => 'We offer a 30-day money-back guarantee on all premium plans. Your satisfaction is our priority.'
    ],
    [
        'style' => 'fab', 
        'icon'  => 'paypal', 
        'title' => 'What payment methods does Importify accept?', 
        'text'  => 'We support payments via PayPal and all major credit cards through secure checkout.'
    ],
    [
        'style' => 'fas', 
        'icon'  => 'tags', 
        'title' => 'Can I export variable products?', 
        'text'  => 'Yes! You can export both simple and variable products with attributes, variations, and pricing tiers.'
    ],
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

// Call to Action
echo '<a target="_blank" href="https://importify.co.za/pricing/" class="block overflow-hidden rounded-lg border-0 p-0 shadow-none">';
echo '<img src="' . esc_url(IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/images/20260526_152837_premium-page-supplier-withfooter.png') . '" alt="' . esc_attr__('Upgrade to Premium', 'importify-b2b-supplier-sync') . '" title="' . esc_attr__('Upgrade to Premium', 'importify-b2b-supplier-sync') . '" class="w-full h-auto block m-0 p-0 border-none border-0 shadow-none" style="border: none !important; box-shadow: none !important;">';
echo '</a>';
// CTA Ends here

echo '</div>'; // end max-w-7xl
echo '</div>'; // end main container