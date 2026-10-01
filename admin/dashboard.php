<?php
/**
 * Supplier Dashboard Page
 * Redesigned with Tailwind CSS + Font Awesome
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('importify_format_compact_number')) {
    function importify_format_compact_number(int $number): string {
        if ($number < 10000) {
            return number_format_i18n($number);
        }

        if ($number < 1000000) {
            $formatted = number_format($number / 1000, 1);
            $formatted = rtrim(rtrim($formatted, '0'), '.');
            return $formatted . 'K';
        }

        $formatted = number_format($number / 1000000, 1);
        $formatted = rtrim(rtrim($formatted, '0'), '.');
        return $formatted . 'M';
    }
}

$api_client = new Importify_Supplier_API_Client();
$supplier_id = Importify_Supplier_Settings::get('supplier_id');
$stats = array();
$product_count = 0;

if ($supplier_id) {
    // Try to fetch product count from the public JSON endpoint first
    // This endpoint is public and returns product_count
    $json_url = 'https://items.importify.co.za/' . urlencode($supplier_id) . '/products.json';
    $response = wp_remote_get($json_url, array('timeout' => 5));
    
    if (!is_wp_error($response)) {
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['product_count'])) {
            $product_count = intval($data['product_count']);
        }
    }
    
    // Fallback to stats API if JSON endpoint fails
    if ($product_count === 0) {
        $result = $api_client->get_stats($supplier_id);
        if ($result['success']) {
            $stats = $result['data'];
            $product_count = intval($stats['total_products'] ?? 0);
        }
    }
}

// Get stored tokens
$account_api_token = Importify_Supplier_Settings::get('api_token', ''); // DRF user token
$supplier_api_token = Importify_Supplier_Settings::get('supplier_api_token', ''); // Supplier's own api_token
$supplier_api_endpoint = Importify_Supplier_Settings::get('supplier_api_endpoint', ''); // S3-based endpoint

// Debug logging
error_log("Dashboard: account_api_token = " . (!empty($account_api_token) ? substr($account_api_token, 0, 20) . '...' : 'EMPTY'));
error_log("Dashboard: supplier_api_token = " . (!empty($supplier_api_token) ? substr($supplier_api_token, 0, 20) . '...' : 'EMPTY'));
error_log("Dashboard: supplier_api_endpoint = " . (!empty($supplier_api_endpoint) ? $supplier_api_endpoint : 'EMPTY'));

// Fetch account info from API and get supplier tokens
$account_info = null;
$account_error = null;
$tokens_synced = false;
if (!empty($account_api_token)) {
    $validation_result = Importify_Supplier_API_Client::validate_account_token($account_api_token);
    error_log("Dashboard: validate_account_token response = " . json_encode($validation_result));
    
    if ($validation_result['success']) {
        $account_info = $validation_result['data'];
        // Cache premium status for menu visibility
        Importify_Supplier_Settings::set_premium_status($account_info['is_premium'] ?? false);
        
        // Update supplier tokens from validation response
        if (isset($validation_result['data']['supplier_id']) && !empty($validation_result['data']['supplier_id'])) {
            $supplier_id = $validation_result['data']['supplier_id'];
            Importify_Supplier_Settings::set('supplier_id', $supplier_id);
            $tokens_synced = true;
        }
        if (isset($validation_result['data']['api_token']) && !empty($validation_result['data']['api_token'])) {
            $supplier_api_token = $validation_result['data']['api_token'];
            Importify_Supplier_Settings::set('supplier_api_token', $supplier_api_token);
            error_log("Dashboard: Synced supplier_api_token = " . substr($supplier_api_token, 0, 20) . '...');
            $tokens_synced = true;
        }
        if (isset($validation_result['data']['supplier_api_endpoint']) && !empty($validation_result['data']['supplier_api_endpoint'])) {
            $supplier_api_endpoint = $validation_result['data']['supplier_api_endpoint'];
            Importify_Supplier_Settings::set('supplier_api_endpoint', $supplier_api_endpoint);
            error_log("Dashboard: Synced supplier_api_endpoint = " . $supplier_api_endpoint);
            $tokens_synced = true;
        }
    } else {
        $account_error = $validation_result['error'];
    }
}
?>

<div class="wrap importify-dashboard font-sans antialiased">
    
    <!-- Header Section with Gradient Background -->
    <div class="bg-gradient-to-r from-indigo-700 to-purple-700 rounded-2xl shadow-xl p-8 mb-8 text-white">
        <div class="flex flex-col md:flex-row justify-between items-center">
            <div>
                <h1 class="text-white text-3xl font-bold mb-2 flex items-center gap-3">
                    <i class="fas fa-chalkboard-user text-white text-3xl"></i> 
                    <?php esc_html_e('Supplier Dashboard', 'importify-b2b-supplier-sync'); ?>
                </h1>
                <p class="text-indigo-100 text-lg max-w-2xl">
                    <?php esc_html_e('Export unlimited products directly to your merchants or the marketplace.', 'importify-b2b-supplier-sync'); ?>
                </p>
            </div>
        </div>
    </div>

    <?php if (!$supplier_id): ?>
        <!-- Setup Warning -->
        <div class="bg-yellow-50 border-l-4 border-yellow-400 rounded-lg p-5 mb-8 shadow-sm">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-triangle text-yellow-400 text-xl"></i>
                </div>
                <div class="ml-3">
                    <p class="text-yellow-800 font-medium"><?php esc_html_e('Please complete the setup in Settings to start using Importify.', 'importify-b2b-supplier-sync'); ?></p>
                </div>
                <div class="ml-auto">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=importify-settings')); ?>" class="inline-flex items-center px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-lg transition shadow-sm">
                        <i class="fas fa-cog mr-2"></i> <?php esc_html_e('Go to Settings', 'importify-b2b-supplier-sync'); ?>
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        
        <?php if ($tokens_synced): ?>
        <div class="bg-green-50 border-l-4 border-green-400 rounded-lg p-5 mb-8 shadow-sm">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-green-400 text-xl mr-3"></i>
                <p class="text-green-800 font-medium"><?php esc_html_e('✓ Your WooCommerce store is connected to Importify', 'importify-b2b-supplier-sync'); ?></p>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (empty($supplier_api_endpoint) || empty($supplier_api_token)): ?>
        <div class="bg-orange-50 border-l-4 border-orange-400 rounded-lg p-5 mb-8 shadow-sm">
            <div class="flex items-start md:items-center flex-col md:flex-row gap-3">
                <i class="fas fa-link text-orange-400 text-xl"></i>
                <div class="flex-1">
                    <p class="font-semibold text-orange-800"><?php esc_html_e('API Configuration Not Complete', 'importify-b2b-supplier-sync'); ?></p>
                    <p class="text-orange-700 text-sm">
                        <?php if (empty($supplier_api_token)) : ?>
                            <?php esc_html_e('The supplier API token is separate from your account API key and is missing.', 'importify-b2b-supplier-sync'); ?>
                        <?php else : ?>
                            <?php esc_html_e('The supplier API endpoint is missing.', 'importify-b2b-supplier-sync'); ?>
                        <?php endif; ?>
                        <?php if (!empty($account_error)) : ?>
                            <?php echo ' ' . esc_html($account_error); ?>
                        <?php else : ?>
                            <?php esc_html_e('Use Sync API Token in Settings to refresh supplier credentials.', 'importify-b2b-supplier-sync'); ?>
                        <?php endif; ?>
                    </p>
                </div>
                <a href="<?php echo esc_url(admin_url('admin.php?page=importify-settings')); ?>" class="inline-flex items-center px-3 py-1.5 bg-orange-600 hover:bg-orange-700 text-white rounded-lg text-sm transition">
                    <i class="fas fa-arrow-right mr-1"></i> <?php esc_html_e('Fix Settings', 'importify-b2b-supplier-sync'); ?>
                </a>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Plan / Account Info Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Main Plan Card -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-md overflow-hidden border border-gray-100">
                <?php if ($account_info && !($account_info['is_premium'] ?? false)) : ?>
                    <!-- Free Plan -->
                    <div class="bg-gradient-to-r from-indigo-50 to-purple-50 p-6 border-b border-indigo-100">
                        <div class="flex justify-between items-start">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <i class="fas fa-rocket text-indigo-500"></i>
                                    <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wide">Current Plan</span>
                                </div>
                                <h2 class="text-2xl font-bold text-gray-800">Free Trial</h2>
                                <?php if (isset($account_info['trial_days_remaining'])) : ?>
                                <p class="text-gray-600 mt-1">
                                    <span class="font-mono text-lg font-bold <?php echo esc_attr($account_info['trial_days_remaining'] <= 3 ? 'text-red-600' : 'text-indigo-600'); ?>">
                                        <?php echo esc_html($account_info['trial_days_remaining']); ?> <?php esc_html_e('days', 'importify-b2b-supplier-sync'); ?>
                                    </span> <?php esc_html_e('remaining', 'importify-b2b-supplier-sync'); ?>
                                </p>
                                <?php endif; ?>
                            </div>
                            <a href="https://importify.co.za/pricing/?utm_source=wordpress_plugin&utm_medium=dashboard&utm_campaign=upgrade" target="_blank" class="bg-gradient-to-r from-indigo-600 to-purple-600 hover:text-white text-white px-5 py-2.5 rounded-lg font-semibold transition shadow-md flex items-center gap-2">
                                <i class="fas fa-gem"></i> <?php esc_html_e('Upgrade to Premium', 'importify-b2b-supplier-sync'); ?>
                            </a>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php if (!empty($account_info['business_name'])) : ?>
                            <div class="flex items-center gap-3 text-gray-700">
                                <i class="fas fa-building w-5 text-indigo-400"></i>
                                <span><?php echo esc_html($account_info['business_name']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($account_info['email'])) : ?>
                            <div class="flex items-center gap-3 text-gray-700">
                                <i class="fas fa-envelope w-5 text-indigo-400"></i>
                                <span><?php echo esc_html($account_info['email']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php if (($account_info['trial_days_remaining'] ?? 99) <= 3) : ?>
                        <div class="mt-5 bg-red-50 rounded-lg p-3 border border-red-200 flex items-center gap-3 text-red-700">
                            <i class="fas fa-hourglass-half text-xl"></i>
                            <span class="text-sm font-medium"><?php esc_html_e('Your free trial is ending soon! Upgrade to Premium to continue using all features.', 'importify-b2b-supplier-sync'); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php elseif ($account_info && ($account_info['is_premium'] ?? false)) : ?>
                    <!-- Premium Plan -->
                    <div class="bg-gradient-to-r from-amber-50 to-yellow-50 p-6 border-b border-amber-200">
                        <div class="flex justify-between items-start">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <i class="fas fa-crown text-yellow-500"></i>
                                    <span class="text-xs font-semibold text-yellow-700 uppercase tracking-wide">Premium Account</span>
                                </div>
                                <h2 class="text-2xl font-bold text-gray-800">Premium Plan</h2>
                                <p class="text-gray-600 mt-1"><?php esc_html_e('Full access to all Importify features', 'importify-b2b-supplier-sync'); ?></p>
                            </div>
                            <div class="bg-amber-200 text-amber-800 px-3 py-1 rounded-full text-sm font-bold flex items-center gap-1">
                                <i class="fas fa-check-circle"></i> Active
                            </div>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="flex flex-wrap gap-5">
                            <?php if (!empty($account_info['business_name'])) : ?>
                            <div class="flex items-center gap-3 text-gray-700">
                                <i class="fas fa-building w-5 text-amber-500"></i>
                                <span><?php echo esc_html($account_info['business_name']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($account_info['email'])) : ?>
                            <div class="flex items-center gap-3 text-gray-700">
                                <i class="fas fa-envelope w-5 text-amber-500"></i>
                                <span><?php echo esc_html($account_info['email']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($account_error) : ?>
                    <!-- Error State -->
                    <div class="bg-red-50 p-6 border-b border-red-200">
                        <div class="flex items-center gap-3 text-red-600">
                            <i class="fas fa-exclamation-circle text-2xl"></i>
                            <h2 class="text-xl font-bold"><?php esc_html_e('Account Error', 'importify-b2b-supplier-sync'); ?></h2>
                        </div>
                        <p class="text-red-700 mt-2"><?php echo esc_html($account_error); ?></p>
                    </div>
                    <div class="p-6 flex gap-3">
                        <a href="<?php echo esc_url(admin_url('admin.php?page=importify-settings')); ?>" class="inline-flex items-center px-4 py-2 bg-gray-800 hover:text-white text-white rounded-lg transition">
                            <i class="fas fa-cog mr-2"></i> <?php esc_html_e('Check Settings', 'importify-b2b-supplier-sync'); ?>
                        </a>
                        <a href="https://importify.co.za/pricing/?utm_source=wordpress_plugin&utm_medium=dashboard&utm_campaign=upgrade" target="_blank" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-indigo-600 to-purple-600 hover:text-white text-white text-white rounded-lg transition shadow-md">
                            <i class="fas fa-gem mr-2"></i> <?php esc_html_e('Upgrade to Premium', 'importify-b2b-supplier-sync'); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Stats Card: Product Count -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden border border-gray-100 hover:shadow-lg transition">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="p-3 bg-indigo-100 rounded-xl text-indigo-600">
                            <i class="fas fa-boxes text-2xl"></i>
                        </div>
                        <span class="text-xs text-gray-400 bg-gray-100 px-2 py-1 rounded-full">30 min cache</span>
                    </div>
                    <div class="text-4xl font-extrabold text-gray-800 mb-1" title="<?php echo esc_attr(number_format_i18n((int) $product_count)); ?>">
                        <?php echo esc_html(importify_format_compact_number((int) $product_count)); ?>
                    </div>
                    <div class="text-gray-500 font-medium"><?php esc_html_e('Active Products', 'importify-b2b-supplier-sync'); ?></div>
                    <div class="mt-4 pt-3 border-t border-gray-100 text-sm text-gray-400 flex items-center gap-1">
                        <i class="fas fa-sync-alt"></i> <?php esc_html_e('Auto-synced from catalog', 'importify-b2b-supplier-sync'); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions Section -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-8 border border-gray-100">
            <h2 class="text-xl font-bold text-gray-800 mb-5 flex items-center gap-2">
                <i class="fas fa-bolt text-indigo-500"></i> <?php esc_html_e('Quick Actions', 'importify-b2b-supplier-sync'); ?>
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="<?php echo esc_url(admin_url('admin.php?page=importify-products')); ?>" class="group flex items-center justify-center gap-3 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold py-3 px-4 rounded-xl transition border border-indigo-100">
                    <i class="fas fa-archive text-xl group-hover:scale-110 transition"></i>
                    <?php esc_html_e('Manage Products', 'importify-b2b-supplier-sync'); ?>
                    <i class="fas fa-arrow-right text-sm opacity-0 group-hover:opacity-100 transition"></i>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=importify-taxonomy-selection')); ?>" class="group flex items-center justify-center gap-3 bg-purple-50 hover:bg-purple-100 text-purple-700 font-semibold py-3 px-4 rounded-xl transition border border-purple-100">
                    <i class="fas fa-share-alt text-xl group-hover:scale-110 transition"></i>
                    <?php esc_html_e('Product Distribution', 'importify-b2b-supplier-sync'); ?>
                    <i class="fas fa-arrow-right text-sm opacity-0 group-hover:opacity-100 transition"></i>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=importify-supplier-connections')); ?>" class="group flex items-center justify-center gap-3 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold py-3 px-4 rounded-xl transition border border-emerald-100">
                    <i class="fas fa-cloud-upload-alt text-xl group-hover:scale-110 transition"></i>
                    <?php esc_html_e('Export Products', 'importify-b2b-supplier-sync'); ?>
                    <i class="fas fa-arrow-right text-sm opacity-0 group-hover:opacity-100 transition"></i>
                </a>
            </div>
        </div>

        <!-- API Credentials & Endpoint Section -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden mb-8 border border-gray-100">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-key text-indigo-500"></i> <?php esc_html_e('API Credentials & Product Endpoint', 'importify-b2b-supplier-sync'); ?>
                </h2>
                <p class="text-gray-500 text-sm mt-1"><?php esc_html_e('Share the Supplier ID and Supplier API Endpoint URL below with merchants to allow them to access your products automatically.', 'importify-b2b-supplier-sync'); ?></p>
            </div>
            <div class="p-6 space-y-5">
                <!-- Supplier ID -->
                <div class="flex flex-col md:flex-row md:items-center gap-3 p-3 bg-gray-50 rounded-lg">
                    <div class="md:w-1/4 flex items-center gap-2 text-gray-700 font-semibold">
                        <i class="fas fa-id-card text-indigo-400 w-5"></i>
                        <span><?php esc_html_e('Supplier ID:', 'importify-b2b-supplier-sync'); ?></span>
                    </div>
                    <div class="flex-1 flex flex-col sm:flex-row gap-2">
                        <input type="text" readonly value="<?php echo esc_attr($supplier_id); ?>" id="supplier-id-field" class="flex-1 font-mono text-sm bg-white border border-gray-300 rounded-lg px-3 py-2 focus:ring-1 focus:ring-indigo-300">
                        <button class="copy-btn inline-flex items-center justify-center gap-2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition font-medium text-sm" data-target="supplier-id-field">
                            <i class="far fa-copy"></i> <?php esc_html_e('Copy', 'importify-b2b-supplier-sync'); ?>
                        </button>
                    </div>
                </div>
                <!-- Account API Token (Secret) -->
                <div class="flex flex-col md:flex-row md:items-center gap-3 p-3 bg-red-50 rounded-lg border border-red-100">
                    <div class="md:w-1/4 flex items-center gap-2 text-red-700 font-semibold">
                        <i class="fas fa-lock text-red-500 w-5"></i>
                        <span><?php esc_html_e('Account API Token:', 'importify-b2b-supplier-sync'); ?></span>
                    </div>
                    <div class="flex-1 flex flex-col sm:flex-row gap-2">
                        <input type="text" readonly value="<?php echo esc_attr($account_api_token); ?>" id="account-api-token-field" class="flex-1 font-mono text-sm bg-white border border-gray-300 rounded-lg px-3 py-2">
                        <button class="copy-btn inline-flex items-center justify-center gap-2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition font-medium text-sm" data-target="account-api-token-field">
                            <i class="far fa-copy"></i> <?php esc_html_e('Copy', 'importify-b2b-supplier-sync'); ?>
                        </button>
                    </div>
                    <span class="text-xs text-red-500 flex items-center gap-1"><i class="fas fa-shield-alt"></i> Keep Secret</span>
                </div>
                <!-- Supplier API Endpoint -->
                <div class="flex flex-col md:flex-row md:items-center gap-3 p-3 bg-green-50 rounded-lg border border-green-100">
                    <div class="md:w-1/4 flex items-center gap-2 text-green-700 font-semibold">
                        <i class="fas fa-link text-green-500 w-5"></i>
                        <span><?php esc_html_e('Supplier API Endpoint:', 'importify-b2b-supplier-sync'); ?></span>
                    </div>
                    <div class="flex-1 flex flex-col sm:flex-row gap-2">
                        <input type="text" readonly value="<?php echo esc_attr(!empty($supplier_api_endpoint) ? $supplier_api_endpoint : ''); ?>" id="api-endpoint-field" class="flex-1 font-mono text-sm bg-white border border-gray-300 rounded-lg px-3 py-2">
                        <button class="copy-btn inline-flex items-center justify-center gap-2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition font-medium text-sm" data-target="api-endpoint-field">
                            <i class="far fa-copy"></i> <?php esc_html_e('Copy', 'importify-b2b-supplier-sync'); ?>
                        </button>
                    </div>
                    <span class="text-xs text-green-600 flex items-center gap-1"><i class="fas fa-share-alt"></i> Share with Merchants</span>
                </div>
            </div>
            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-5">
                <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                    <div>
                        <p class="font-bold text-white text-lg flex items-center gap-2"><i class="fas fa-database"></i> <?php esc_html_e('Manage Your API Keys', 'importify-b2b-supplier-sync'); ?></p>
                        <p class="text-indigo-100 text-sm"><?php esc_html_e('Visit the API Keys section on your account dashboard to view all your API keys.', 'importify-b2b-supplier-sync'); ?></p>
                    </div>
                    <a href="https://importify.co.za/account/?utm_source=wordpress_plugin&utm_medium=dashboard&utm_campaign=api_keys" target="_blank" class="inline-flex items-center gap-2 bg-white text-indigo-700 hover:bg-gray-100 font-semibold px-5 py-2.5 rounded-lg shadow transition">
                        <i class="fas fa-external-link-alt"></i> <?php esc_html_e('Go to API Keys Dashboard', 'importify-b2b-supplier-sync'); ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Upgrade to Premium Image CTA, shown to non premium users -->
        <?php if ($account_info && !($account_info['is_premium'] ?? false)) : ?>
        <div class="bg-gradient-to-br from-indigo-600 via-indigo-700 to-purple-700 rounded-2xl shadow-xl overflow-hidden mb-8">
            <div class="flex flex-col lg:flex-row items-stretch">
                <!-- Left side: Premium features -->
                <div class="flex-1 p-8 lg:p-10 text-white flex flex-col justify-center">
                    <h2 class="text-3xl lg:text-4xl font-bold mb-3 tracking-tight text-white">
                        <?php esc_html_e('Unlock', 'importify-b2b-supplier-sync'); ?>
                        <span class="inline-block bg-gradient-to-r from-amber-200 via-yellow-300 to-amber-400 bg-clip-text text-transparent drop-shadow-sm">
                            <?php esc_html_e('Premium Features', 'importify-b2b-supplier-sync'); ?>
                        </span>
                    </h2>
                    <p class="text-indigo-100 text-lg mb-6 max-w-lg">
                        <?php esc_html_e('Upgrade to Importify Premium today and scale beyond limits.', 'importify-b2b-supplier-sync'); ?>
                    </p>
                    <!-- Feature bullet points -->
                    <ul class="space-y-3 mb-8">
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Export unlimited products', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Seamless export to Shopify and WooCommerce stores', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Real-time product updates synced with merchants', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Automated stock inventory & price synchronization', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Export directly to B2B merchants and the Marketplace', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center mt-0.5">
                                <i class="fas fa-check text-xs text-white"></i>
                            </span>
                            <span class="text-indigo-50"><?php esc_html_e('Flat-rate pricing with no hidden fees or volume limits', 'importify-b2b-supplier-sync'); ?></span>
                        </li>
                    </ul>
                    <!-- Premium Feature List ends above -->
                    <!-- Left side bottom button -->
                    <div>
                        <a href="https://importify.co.za/pricing/?utm_source=wordpress_plugin_for_suppliers&utm_medium=dashboard&utm_campaign=upgrade" 
                        target="_blank" 
                        class="inline-flex items-center gap-2 bg-white text-indigo-700 hover:bg-gray-100 font-semibold px-6 py-3 rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 transform hover:-translate-y-0.5">
                        <i class="fas fa-gem"></i> 
                        <?php esc_html_e('Upgrade to Premium', 'importify-b2b-supplier-sync'); ?>
                        </a>
                        <p class="text-xs text-indigo-200 mt-3"><?php esc_html_e('No hidden fees. Cancel anytime.', 'importify-b2b-supplier-sync'); ?></p>
                    </div>
                    <!-- Left side bottom button ends above -->
                </div>
                <!-- Premium Features Left Side ends above -->

                <!-- Right side: Full-width image -->
                <div class="w-full lg:w-1/2 relative min-h-[300px]">
                    <img src="<?php echo esc_url(IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/images/ImportifyPremiumCTA.jpg'); ?>"
                    alt="<?php esc_attr_e('Upgrade to Premium', 'importify-b2b-supplier-sync'); ?>" 
                    class="w-full h-full object-cover rounded-b-2xl lg:rounded-b-none lg:rounded-r-2xl"
                    >
                    <!-- Subtle overlay for better text readability if image has light areas -->
                    <div class="absolute inset-0 bg-gradient-to-r from-indigo-950/40 via-transparent to-transparent pointer-events-none"></div>
                </div>
                <!-- Right side: Full-width image ends above -->
            </div>
        </div>
        <?php endif; ?>
        <!-- Upgrade to Premium Image CTA, shown to non premium users ends above. -->

        <!-- Two Column Help & Distribution -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Getting Started -->
            <div class="bg-white rounded-xl shadow-md p-6 border border-gray-100">
                <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-compass text-indigo-500"></i> <?php esc_html_e('Getting Started', 'importify-b2b-supplier-sync'); ?>
                </h2>
                <ul class="space-y-3">
                    <li class="flex items-start gap-3">
                        <span class="flex-shrink-0 w-6 h-6 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-sm font-bold">1</span>
                        <span><?php esc_html_e('Select products you want to export from the Products page', 'importify-b2b-supplier-sync'); ?></span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="flex-shrink-0 w-6 h-6 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-sm font-bold">2</span>
                        <span><?php esc_html_e('Share your Supplier ID and Supplier API Endpoint URL with merchants', 'importify-b2b-supplier-sync'); ?></span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="flex-shrink-0 w-6 h-6 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-sm font-bold">3</span>
                        <span><?php esc_html_e('Merchants can import your products directly from your Supplier API Endpoint - products update automatically', 'importify-b2b-supplier-sync'); ?></span>
                    </li>
                </ul>
            </div>
            <!-- Product Distribution -->
            <div class="bg-white rounded-xl shadow-md p-6 border border-gray-100">
                <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-chart-line text-purple-500"></i> <?php esc_html_e('Product Distribution', 'importify-b2b-supplier-sync'); ?>
                </h2>
                <p class="text-gray-600 mb-3"><?php esc_html_e('Distributing your products to multiple merchants has never been easier.', 'importify-b2b-supplier-sync'); ?></p>
                <ul class="space-y-2 text-gray-700">
                    <li class="flex gap-2"><i class="fas fa-check-circle text-green-500 mt-1"></i> <?php esc_html_e('Select categories, tags, and brands for distribution.', 'importify-b2b-supplier-sync'); ?></li>
                    <li class="flex gap-2"><i class="fas fa-check-circle text-green-500 mt-1"></i> <?php esc_html_e('Share Supplier ID and API Endpoint with merchants.', 'importify-b2b-supplier-sync'); ?></li>
                    <li class="flex gap-2"><i class="fas fa-check-circle text-green-500 mt-1"></i> <?php esc_html_e('New stock and product changes updated automatically with merchants.', 'importify-b2b-supplier-sync'); ?></li>
                    <li class="flex gap-2"><i class="fas fa-check-circle text-green-500 mt-1"></i> <?php esc_html_e('No manual resync needed — everything updates automatically.', 'importify-b2b-supplier-sync'); ?></li>
                </ul>
            </div>
        </div>

        <!-- Help & Support Card -->
        <div class="bg-white rounded-xl shadow-md p-6 border border-gray-100 mb-8">
            <h2 class="text-xl font-bold text-gray-800 mb-3 flex items-center gap-2">
                <i class="fas fa-life-ring text-indigo-500"></i> <?php esc_html_e('Help & Support', 'importify-b2b-supplier-sync'); ?>
            </h2>
            <p class="text-gray-600">
                <?php esc_html_e('Unable to view the Supplier ID or API Endpoint? You can view them in the', 'importify-b2b-supplier-sync'); ?> 
                <a href="https://importify.co.za/account/?utm_source=wordpress_plugin&utm_medium=dashboard&utm_campaign=help_support" target="_blank" class="text-indigo-600 hover:underline font-medium"><?php esc_html_e('account page', 'importify-b2b-supplier-sync'); ?></a>.
            </p>
        </div>

    <!-- Full Width Image -->
    <div class="mt-8">
        <a href="https://importify.co.za/helpcenter" target="_blank" rel="noopener noreferrer" class="block">
        <img src="https://content.importify.co.za/importifycustomfiles/images/227e54cb0134c6ead70a0997fd/20261001_152323_Contact_Importify-100kb.jpeg" 
        alt="<?php esc_attr_e('Importify Help Center', 'importify-b2b-supplier-sync'); ?>" 
        class="w-full h-auto rounded-xl shadow-md hover:opacity-95 transition-opacity"
        >
        </a>
    </div>
    <!-- Full Width Image -->
        
    <?php endif; ?>
</div>