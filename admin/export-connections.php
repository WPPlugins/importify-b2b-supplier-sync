<?php
/**
 * Export & Connections Page
 * Manage JSON exports and view merchant connections
 */

if (!defined('ABSPATH')) {
    exit;
}

$supplier_id = Importify_Supplier_Settings::get('supplier_id');
$api_url = Importify_Supplier_Settings::get('api_url', 'https://importify.co.za/api');
?>

<div class="wrap importify-export-connections-page">
<div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8 py-6">
        <!-- Header with icon -->
        <div class="flex items-center space-x-3 mb-6">
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-xl p-2 shadow-md">
                <i class="fas fa-exchange-alt text-white text-xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800"><?php esc_html_e('Export & Connections', 'importify-b2b-supplier-sync'); ?></h1>
            <span class="bg-gray-100 text-gray-600 text-xs font-medium px-2.5 py-1 rounded-full">v2.0</span>
        </div>
        
        <?php if (!$supplier_id): ?>
            <div class="bg-red-50 border-l-4 border-red-500 rounded-lg p-4 shadow-sm">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-red-500 mr-3"></i>
                    <p class="text-red-700"><?php esc_html_e('Please complete setup in Settings first.', 'importify-b2b-supplier-sync'); ?></p>
                </div>
            </div>
        <?php else: ?>
            
            <!-- Modern Tab Navigation -->
            <div class="importify-tabs border-b border-gray-200 mb-6 flex space-x-1">
                <button class="tab-btn active px-6 py-3 text-sm font-medium rounded-t-lg transition-all duration-200 bg-white text-blue-600 border-b-2 border-blue-600 shadow-sm" data-tab="export">
                    <i class="fas fa-code-branch mr-2"></i><?php esc_html_e('JSON Export', 'importify-b2b-supplier-sync'); ?>
                </button>
                <button class="tab-btn px-6 py-3 text-sm font-medium rounded-t-lg transition-all duration-200 text-gray-600 hover:text-gray-800 hover:bg-gray-50" data-tab="connections">
                    <i class="fas fa-life-ring mr-2"></i><?php esc_html_e('Help', 'importify-b2b-supplier-sync'); ?>
                </button>
            </div>
            
            <!-- Export Tab -->
            <div id="tab-export" class="tab-content active">
                <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100">
                    <div class="bg-gradient-to-r from-gray-50 to-white px-6 py-5 border-b border-gray-200">
                        <div class="flex items-center space-x-3">
                            <div class="p-2 bg-blue-100 rounded-lg">
                                <i class="fas fa-cloud-upload-alt text-blue-600 text-xl"></i>
                            </div>
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800"><?php esc_html_e('API Product Export', 'importify-b2b-supplier-sync'); ?></h2>
                                <p class="text-gray-500 text-sm mt-0.5"><?php esc_html_e('Your products are automatically synced via API as JSON. Merchants can import your products in real-time using the API endpoint below.', 'importify-b2b-supplier-sync'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6 space-y-6">
                        <!-- API Endpoint URL Card -->
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-5 border border-blue-100">
                            <div class="flex items-start justify-between flex-wrap gap-3">
                                <div>
                                    <h3 class="text-md font-semibold text-gray-800 flex items-center">
                                        <i class="fas fa-link text-blue-600 mr-2"></i><?php esc_html_e('API Endpoint URL', 'importify-b2b-supplier-sync'); ?>
                                    </h3>
                                    <p class="text-sm text-gray-500 mt-1">Share this URL with merchants to access your product feed</p>
                                </div>
                                <button id="copy-api-url-btn" class="copy-btn bg-white hover:bg-gray-100 text-gray-700 font-medium py-2 px-4 rounded-lg shadow-sm border border-gray-300 transition-all duration-200 text-sm">
                                    <i class="fas fa-copy mr-1"></i> <?php esc_html_e('Copy URL', 'importify-b2b-supplier-sync'); ?>
                                </button>
                            </div>
                            <div class="mt-3 bg-white rounded-lg p-3 border border-gray-200">
                                <code class="text-sm break-all text-gray-700" id="public-api-url">
                                    https://items.importify.co.za/<?php echo esc_html($supplier_id); ?>/products.json
                                </code>
                            </div>
                        </div>

                        <!-- Supplier ID & Merchant API Token Card -->
                        <div class="bg-gradient-to-r from-indigo-50 to-purple-50 rounded-xl p-5 border border-indigo-100">
                            <div class="flex items-center mb-3">
                                <i class="fas fa-key text-indigo-600 text-lg mr-2"></i>
                                <h3 class="text-md font-semibold text-gray-800"><?php esc_html_e('Supplier ID & Merchant API Token', 'importify-b2b-supplier-sync'); ?></h3>
                            </div>
                            <div class="bg-white rounded-lg p-4 border border-indigo-100 space-y-3">
                                <div>
                                    <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold"><?php esc_html_e('Important Note', 'importify-b2b-supplier-sync'); ?></p>
                                    <p class="text-sm text-gray-700 flex items-start mt-1">
                                        <i class="fas fa-info-circle text-indigo-500 mr-2 mt-0.5"></i>
                                        <?php esc_html_e('Please head over to your account page to find your Supplier ID and Merchant API Token.', 'importify-b2b-supplier-sync'); ?>
                                        <a href="https://importify.co.za/account/" target="_blank" class="ml-1 text-indigo-600 hover:underline inline-flex items-center">
                                            https://importify.co.za/account/ <i class="fas fa-external-link-alt ml-1 text-xs"></i>
                                        </a>
                                    </p>
                                </div>
                                <div class="bg-amber-50 border-l-4 border-amber-500 p-3 rounded">
                                    <p class="text-sm text-amber-800 flex items-start">
                                        <i class="fas fa-shield-alt text-amber-600 mr-2 mt-0.5"></i>
                                        <span><strong class="font-semibold"><?php esc_html_e('Important:', 'importify-b2b-supplier-sync'); ?></strong> <?php esc_html_e('Share both the API Endpoint URL and the Merchant API Token with merchants. They need both to authenticate and import your products along with the Supplier ID.', 'importify-b2b-supplier-sync'); ?></span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- How It Works Card -->
<!-- How It Works Card -->
<div class="bg-gradient-to-r from-emerald-50 to-teal-50 rounded-xl p-6 border border-emerald-100">
    <div class="flex items-center mb-5">
        <div class="p-2 bg-emerald-100 rounded-xl mr-3">
            <i class="fas fa-rocket text-emerald-600 text-xl"></i>
        </div>
        <div>
            <h3 class="text-lg font-semibold text-gray-800"><?php esc_html_e('How It Works', 'importify-b2b-supplier-sync'); ?></h3>
            <p class="text-sm text-gray-500"><?php esc_html_e('A simple 3-step process to start distributing your products', 'importify-b2b-supplier-sync'); ?></p>
        </div>
    </div>
    
    <!-- 3-Step Process -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <!-- Step 1 -->
        <div class="bg-white rounded-xl p-4 shadow-sm border border-emerald-100 hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center mb-3">
                <div class="w-8 h-8 bg-emerald-500 rounded-full flex items-center justify-center text-white font-bold text-sm shadow-sm">1</div>
                <div class="ml-3 text-xs font-semibold text-emerald-600 uppercase tracking-wide"><?php esc_html_e('Step One', 'importify-b2b-supplier-sync'); ?></div>
            </div>
            <h4 class="font-semibold text-gray-800 mb-2"><?php esc_html_e('Sync Products to Importify', 'importify-b2b-supplier-sync'); ?></h4>
            <p class="text-sm text-gray-500"><?php esc_html_e('Choose your preferred method to sync products from WooCommerce to Importify.', 'importify-b2b-supplier-sync'); ?></p>
        </div>
        
        <!-- Step 2 -->
        <div class="bg-white rounded-xl p-4 shadow-sm border border-emerald-100 hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center mb-3">
                <div class="w-8 h-8 bg-emerald-500 rounded-full flex items-center justify-center text-white font-bold text-sm shadow-sm">2</div>
                <div class="ml-3 text-xs font-semibold text-emerald-600 uppercase tracking-wide"><?php esc_html_e('Step Two', 'importify-b2b-supplier-sync'); ?></div>
            </div>
            <h4 class="font-semibold text-gray-800 mb-2"><?php esc_html_e('Share Credentials with Merchants', 'importify-b2b-supplier-sync'); ?></h4>
            <p class="text-sm text-gray-500"><?php esc_html_e('Provide merchants with your Supplier API Endpoint URL and Supplier ID.', 'importify-b2b-supplier-sync'); ?></p>
        </div>
        
        <!-- Step 3 -->
        <div class="bg-white rounded-xl p-4 shadow-sm border border-emerald-100 hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center mb-3">
                <div class="w-8 h-8 bg-emerald-500 rounded-full flex items-center justify-center text-white font-bold text-sm shadow-sm">3</div>
                <div class="ml-3 text-xs font-semibold text-emerald-600 uppercase tracking-wide"><?php esc_html_e('Step Three', 'importify-b2b-supplier-sync'); ?></div>
            </div>
            <h4 class="font-semibold text-gray-800 mb-2"><?php esc_html_e('Merchants Import & Automate', 'importify-b2b-supplier-sync'); ?></h4>
            <p class="text-sm text-gray-500"><?php esc_html_e('Merchants can easily import products, get real-time stock updates, product changes, and more.', 'importify-b2b-supplier-sync'); ?></p>
        </div>
    </div>
    
    <!-- Comparison Section: Products Page vs Product Distribution -->
    <div class="mt-4">
        <div class="flex items-center mb-3">
            <i class="fas fa-code-branch text-emerald-600 text-sm mr-2"></i>
            <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wide"><?php esc_html_e('Two Ways to Sync', 'importify-b2b-supplier-sync'); ?></h4>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Products Page Method -->
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <div class="flex items-center mb-3">
                    <div class="p-1.5 bg-amber-100 rounded-lg mr-2">
                        <i class="fas fa-boxes text-amber-600 text-sm"></i>
                    </div>
                    <h5 class="font-medium text-gray-800"><?php esc_html_e('Products Page Method', 'importify-b2b-supplier-sync'); ?></h5>
                </div>
                <p class="text-xs text-gray-500 mb-2"><?php esc_html_e('Manual selection required', 'importify-b2b-supplier-sync'); ?></p>
                <div class="flex items-start text-sm text-gray-600 mb-2">
                    <i class="fas fa-times-circle text-red-400 mr-2 mt-0.5 text-xs"></i>
                    <span><?php esc_html_e('Select every product individually and click sync', 'importify-b2b-supplier-sync'); ?></span>
                </div>
                <div class="flex items-start text-sm text-gray-600">
                    <i class="fas fa-clock text-amber-400 mr-2 mt-0.5 text-xs"></i>
                    <span><?php esc_html_e('Time-consuming for large catalogs', 'importify-b2b-supplier-sync'); ?></span>
                </div>
            </div>
            
            <!-- Product Distribution Benefits -->
            <div class="bg-gradient-to-r from-emerald-50 to-white rounded-lg p-4 border border-emerald-200 shadow-sm">
                <div class="flex items-center mb-3">
                    <div class="p-1.5 bg-emerald-100 rounded-lg mr-2">
                        <i class="fas fa-magic text-emerald-600 text-sm"></i>
                    </div>
                    <h5 class="font-medium text-gray-800"><?php esc_html_e('Product Distribution (Recommended)', 'importify-b2b-supplier-sync'); ?></h5>
                    <span class="ml-2 bg-emerald-100 text-emerald-700 text-xs px-2 py-0.5 rounded-full"><?php esc_html_e('Smart', 'importify-b2b-supplier-sync'); ?></span>
                </div>
                <p class="text-xs text-gray-500 mb-2"><?php esc_html_e('Set once, automate everything', 'importify-b2b-supplier-sync'); ?></p>
                <div class="flex items-start text-sm text-gray-700 mb-2">
                    <i class="fas fa-check-circle text-emerald-500 mr-2 mt-0.5 text-xs"></i>
                    <span><?php esc_html_e('Select categories, brands, and tags once', 'importify-b2b-supplier-sync'); ?></span>
                </div>
                <div class="flex items-start text-sm text-gray-700">
                    <i class="fas fa-check-circle text-emerald-500 mr-2 mt-0.5 text-xs"></i>
                    <span><?php esc_html_e('Sync once and we handle the rest automatically', 'importify-b2b-supplier-sync'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Key Benefits Summary -->
        <div class="mt-4 pt-3 border-t border-emerald-200">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center space-x-4 text-xs">
                    <span class="flex items-center text-gray-600"><i class="fas fa-bolt text-emerald-500 mr-1"></i> <?php esc_html_e('Real-time updates', 'importify-b2b-supplier-sync'); ?></span>
                    <span class="flex items-center text-gray-600"><i class="fas fa-sync-alt text-emerald-500 mr-1"></i> <?php esc_html_e('Automatic stock sync', 'importify-b2b-supplier-sync'); ?></span>
                    <span class="flex items-center text-gray-600"><i class="fas fa-chart-line text-emerald-500 mr-1"></i> <?php esc_html_e('Reduced workload', 'importify-b2b-supplier-sync'); ?></span>
                </div>
                <div class="text-emerald-700 text-xs font-medium">
                    <i class="fas fa-gem mr-1"></i> <?php esc_html_e('No CSV files needed', 'importify-b2b-supplier-sync'); ?>
                </div>
            </div>
        </div>
    </div>
</div>
                        <!-- How it works section ends above. -->

                        <!-- Enable Marketplace Image CTA -->
<a href="<?php echo esc_url(admin_url('admin.php?page=importify-marketplace')); ?>">
    <img src="<?php echo esc_url(IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/images/20260526_092428_export-page-supplier-marketplace-cta.png'); ?>"
         alt="Enable Marketplace" 
         title="Enable Marketplace" 
         class="w-full rounded-lg border border-gray-200 mt-4">
</a>
                        <!-- Enable Marketplace Image CTA ends above -->
                        
                        <!-- Stats Cards -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl p-5 border border-green-100 text-center">
                                <div class="flex justify-center mb-2">
                                    <div class="p-2 bg-green-100 rounded-full">
                                        <i class="fas fa-database text-green-600 text-xl"></i>
                                    </div>
                                </div>
                                <div class="text-3xl font-bold text-green-700" id="synced-count">-</div>
                                <div class="text-sm text-gray-600 mt-1"><?php esc_html_e('Synced Products', 'importify-b2b-supplier-sync'); ?></div>
                            </div>
                            <div class="bg-gradient-to-br from-blue-50 to-cyan-50 rounded-xl p-5 border border-blue-100 text-center">
                                <div class="flex justify-center mb-2">
                                    <div class="p-2 bg-blue-100 rounded-full">
                                        <i class="fas fa-check-circle text-blue-600 text-xl"></i>
                                    </div>
                                </div>
                                <div class="text-3xl font-bold text-blue-700" id="active-count">-</div>
                                <div class="text-sm text-gray-600 mt-1"><?php esc_html_e('Active Products', 'importify-b2b-supplier-sync'); ?></div>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="flex flex-wrap gap-3">
                            <button id="test-export-btn" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 px-5 rounded-lg shadow-sm transition-all duration-200 flex items-center">
                                <i class="fas fa-flask mr-2"></i> <?php esc_html_e('Test JSON Export', 'importify-b2b-supplier-sync'); ?>
                            </button>
                            <button id="refresh-stats-btn" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2.5 px-5 rounded-lg shadow-sm transition-all duration-200 flex items-center">
                                <i class="fas fa-sync-alt mr-2"></i> <?php esc_html_e('Refresh Stats', 'importify-b2b-supplier-sync'); ?>
                            </button>
                        </div>
                        
                        <!-- Export Preview Area -->
                        <div id="export-test-result" style="display: none;" class="mt-2">
                            <div class="border-t border-gray-200 pt-4">
                                <h3 class="text-md font-semibold text-gray-800 flex items-center mb-3">
                                    <i class="fas fa-eye text-gray-500 mr-2"></i><?php esc_html_e('Export Preview', 'importify-b2b-supplier-sync'); ?>
                                </h3>
                                <textarea readonly id="export-json-preview" class="w-full h-80 font-mono text-xs bg-gray-50 border border-gray-300 rounded-lg p-3 focus:ring-0 focus:outline-none"></textarea>
                            </div>
                        </div>
                        
                        <!-- Troubleshooting Card -->
                        <div class="bg-gray-50 rounded-xl p-5 border border-gray-200 mt-2">
                            <div class="flex items-center mb-3">
                                <i class="fas fa-wrench text-gray-500 text-lg mr-2"></i>
                                <h3 class="text-md font-semibold text-gray-800"><?php esc_html_e('Troubleshooting "Test JSON Export"', 'importify-b2b-supplier-sync'); ?></h3>
                            </div>
                            <p class="text-sm text-gray-600 mb-3"><?php esc_html_e('If test fails, check these common issues:', 'importify-b2b-supplier-sync'); ?></p>
                            <ul class="space-y-2 text-sm text-gray-600">
                                <li class="flex items-start"><i class="fas fa-circle text-xs text-gray-400 mr-2 mt-1.5"></i><span><strong class="font-semibold"><?php esc_html_e('No products synced:', 'importify-b2b-supplier-sync'); ?></strong> <?php esc_html_e('Go to Products page and click "Sync Selected to Importify"', 'importify-b2b-supplier-sync'); ?></span></li>
                                <li class="flex items-start"><i class="fas fa-circle text-xs text-gray-400 mr-2 mt-1.5"></i><span><strong class="font-semibold"><?php esc_html_e('Server Overload:', 'importify-b2b-supplier-sync'); ?></strong> <?php esc_html_e('The server might be busy or unresponsive. Please try again later.', 'importify-b2b-supplier-sync'); ?></span></li>
                                <li class="flex items-start"><i class="fas fa-circle text-xs text-gray-400 mr-2 mt-1.5"></i><span><strong class="font-semibold"><?php esc_html_e('API Token not synced:', 'importify-b2b-supplier-sync'); ?></strong> <?php esc_html_e('You can sync your API token in the settings page.', 'importify-b2b-supplier-sync'); ?></span></li>
                                <li class="flex items-start"><i class="fas fa-circle text-xs text-gray-400 mr-2 mt-1.5"></i><span><strong class="font-semibold"><?php esc_html_e('Account not connected:', 'importify-b2b-supplier-sync'); ?></strong> <?php esc_html_e('Ensure your account is connected with the plugin.', 'importify-b2b-supplier-sync'); ?></span></li>
                            </ul>
                            <p class="text-xs text-gray-400 mt-3 italic flex items-center">
                                <i class="fas fa-info-circle mr-1"></i>
                                <?php esc_html_e('Note: This JSON preview shows you how merchants receive your products. It only tests if YOUR products can be exported.', 'importify-b2b-supplier-sync'); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Help Tab -->
            <div id="tab-connections" class="tab-content">
                <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100">
                    <div class="bg-gradient-to-r from-gray-50 to-white px-6 py-5 border-b border-gray-200">
                        <div class="flex items-center space-x-3">
                            <div class="p-2 bg-indigo-100 rounded-lg">
                                <i class="fas fa-question-circle text-indigo-600 text-xl"></i>
                            </div>
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800"><?php esc_html_e('Help & Connection Information', 'importify-b2b-supplier-sync'); ?></h2>
                                <p class="text-gray-500 text-sm mt-0.5"><?php esc_html_e('Use the details below to understand your connection credentials and how merchants connect to your store.', 'importify-b2b-supplier-sync'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6 space-y-6">
                        <!-- Credentials Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="bg-gray-50 rounded-xl p-5 border border-gray-100">
                                <div class="flex items-center mb-3">
                                    <div class="p-1.5 bg-blue-100 rounded-lg mr-2">
                                        <i class="fas fa-user-shield text-blue-600 text-sm"></i>
                                    </div>
                                    <h3 class="font-semibold text-gray-800"><?php esc_html_e('Account API Token', 'importify-b2b-supplier-sync'); ?></h3>
                                </div>
                                <p class="text-sm text-gray-500"><?php esc_html_e('This is the API token you used to connect your WordPress store with Importify. Do not share your Account API Token with merchants.', 'importify-b2b-supplier-sync'); ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-xl p-5 border border-gray-100">
                                <div class="flex items-center mb-3">
                                    <div class="p-1.5 bg-purple-100 rounded-lg mr-2">
                                        <i class="fas fa-id-card text-purple-600 text-sm"></i>
                                    </div>
                                    <h3 class="font-semibold text-gray-800"><?php esc_html_e('Supplier ID', 'importify-b2b-supplier-sync'); ?></h3>
                                </div>
                                <p class="text-sm text-gray-500"><?php esc_html_e('This is your unique Supplier ID that identifies your store within Importify.', 'importify-b2b-supplier-sync'); ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-xl p-5 border border-gray-100">
                                <div class="flex items-center mb-3">
                                    <div class="p-1.5 bg-green-100 rounded-lg mr-2">
                                        <i class="fas fa-globe text-green-600 text-sm"></i>
                                    </div>
                                    <h3 class="font-semibold text-gray-800"><?php esc_html_e('API Endpoint URL', 'importify-b2b-supplier-sync'); ?></h3>
                                </div>
                                <p class="text-sm text-gray-500"><?php esc_html_e('This is your API Endpoint URL. Your products are uploaded to this endpoint whenever you run a sync and occasional syncs we perform to keep data up to date.', 'importify-b2b-supplier-sync'); ?></p>
                            </div>
                        </div>
                        
                        <!-- What Merchants Need Card -->
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-5 border border-blue-200">
                            <div class="flex items-center mb-3">
                                <i class="fas fa-users text-blue-600 text-xl mr-2"></i>
                                <h3 class="text-md font-semibold text-gray-800"><?php esc_html_e('What merchants need from you', 'importify-b2b-supplier-sync'); ?></h3>
                            </div>
                            <div class="bg-white rounded-lg p-4">
                                <p class="text-sm text-gray-700 flex items-start">
                                    <i class="fas fa-check-circle text-green-500 mr-2 mt-0.5"></i>
                                    <?php esc_html_e('To connect and automatically import your products, merchants require your Supplier ID, and API Endpoint URL.', 'importify-b2b-supplier-sync'); ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Additional Help Links -->
                        <div class="text-center pt-2">
                            <a href="https://importify.co.za/account/" target="_blank" class="inline-flex items-center text-indigo-600 hover:text-indigo-800 text-sm font-medium">
                                <i class="fas fa-external-link-alt mr-1"></i> <?php esc_html_e('Visit your Importify Account Dashboard', 'importify-b2b-supplier-sync'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
        <?php endif; ?>
    </div>
</div>


