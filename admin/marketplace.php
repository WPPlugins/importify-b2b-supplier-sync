<?php
/**
 * Supplier Marketplace Settings Page
 * Allows suppliers to publish selected products to the public marketplace
 * 
 * Styled with Tailwind CSS + Font Awesome
 */

if (!defined('ABSPATH')) {
    exit;
}

$supplier_id = Importify_Supplier_Settings::get('supplier_id');
$taxonomy_manager = Importify_Supplier_Taxonomy_Manager::init();
$taxonomies = $taxonomy_manager->get_taxonomies();
$selection = $taxonomy_manager->get_taxonomy_selection();
$marketplace_settings = $taxonomy_manager->get_marketplace_settings();
?>

<div class="wrap importify-marketplace-settings">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 font-sans">
        
        <!-- Page Header -->
        <div class="mb-8 border-b border-gray-200 pb-4">
            <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
                <i class="fas fa-store text-blue-600 text-3xl"></i> 
                <?php esc_html_e('Marketplace Settings', 'importify-b2b-supplier-sync'); ?>
            </h1>
            <p class="text-gray-500 mt-1"><?php esc_html_e('Control your product visibility on the Importify public marketplace', 'importify-b2b-supplier-sync'); ?></p>
        </div>

        <?php if (!$supplier_id): ?>
            <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-md shadow-sm">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-red-500 mr-3"></i>
                    <p class="text-red-700"><?php esc_html_e('Please complete setup in Settings first.', 'importify-b2b-supplier-sync'); ?></p>
                </div>
            </div>
        <?php else: ?>

            <!-- Marketplace Overview Card (gradient border + modern glass) -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden mb-8 border border-gray-100">
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-6 flex flex-col md:flex-row items-start md:items-center gap-5">
                    <div class="bg-blue-100 p-4 rounded-full text-blue-600 shadow-inner">
                        <i class="fas fa-globe-americas text-3xl"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-semibold text-gray-800"><?php esc_html_e('Public Marketplace', 'importify-b2b-supplier-sync'); ?></h2>
                        <p class="text-gray-600 mt-1"><?php esc_html_e('Make your products visible to all merchants on the Importify Marketplace. Merchants can discover and import your products without needing your API credentials.', 'importify-b2b-supplier-sync'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Marketplace Enable/Disable Toggle Section -->
            <div class="bg-white rounded-xl shadow-md p-6 mb-8 border border-gray-100">
                <div class="flex items-start gap-4 flex-wrap md:flex-nowrap">
                    <div class="flex-shrink-0">
                        <div class="relative inline-block w-12 align-middle select-none">
                            <input type="checkbox" id="publish-to-marketplace" class="toggle-switch hidden" 
                                   <?php checked($marketplace_settings['enabled'], true); ?>>
                            <label for="publish-to-marketplace" class="toggle-label block overflow-hidden h-6 rounded-full bg-gray-300 cursor-pointer transition-colors duration-200 ease-in-out" :class="{'bg-blue-600': enabled, 'bg-gray-300': !enabled}">
                                <span class="block h-6 w-6 rounded-full bg-white shadow transform transition-transform duration-200 ease-in-out" :class="{'translate-x-6': enabled, 'translate-x-0': !enabled}"></span>
                            </label>
                        </div>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-medium text-gray-800 flex items-center gap-2">
                            <i class="fas fa-cloud-upload-alt text-blue-500"></i> 
                            <?php esc_html_e('Publish to Marketplace', 'importify-b2b-supplier-sync'); ?>
                        </h3>
                        <p class="text-gray-500 text-sm"><?php esc_html_e('When enabled, products in selected categories, tags, and brands below will be visible on the public marketplace.', 'importify-b2b-supplier-sync'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Benefits Info Box (hidden when enabled) -->
            <div id="benefits-info-box" class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl shadow-sm p-6 mb-8 border border-green-100" style="display: <?php echo esc_attr($marketplace_settings['enabled'] ? 'none' : 'block'); ?>;">
                <div class="flex items-center gap-2 mb-4">
                    <i class="fas fa-chart-line text-green-600 text-xl"></i>
                    <h3 class="text-xl font-semibold text-gray-800"><?php esc_html_e('Why Publish to the Marketplace?', 'importify-b2b-supplier-sync'); ?></h3>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="flex items-center gap-3 bg-white p-3 rounded-lg shadow-sm">
                        <i class="fas fa-search text-blue-500 text-2xl"></i>
                        <span class="text-gray-700 text-sm font-medium"><?php esc_html_e('Increased visibility for your products', 'importify-b2b-supplier-sync'); ?></span>
                    </div>
                    <div class="flex items-center gap-3 bg-white p-3 rounded-lg shadow-sm">
                        <i class="fas fa-handshake text-indigo-500 text-2xl"></i>
                        <span class="text-gray-700 text-sm font-medium"><?php esc_html_e('Connect with more merchants automatically', 'importify-b2b-supplier-sync'); ?></span>
                    </div>
                    <div class="flex items-center gap-3 bg-white p-3 rounded-lg shadow-sm">
                        <i class="fas fa-chart-simple text-purple-500 text-2xl"></i>
                        <span class="text-gray-700 text-sm font-medium"><?php esc_html_e('Grow your distribution network', 'importify-b2b-supplier-sync'); ?></span>
                    </div>
                    <div class="flex items-center gap-3 bg-white p-3 rounded-lg shadow-sm">
                        <i class="fas fa-sync-alt text-teal-500 text-2xl"></i>
                        <span class="text-gray-700 text-sm font-medium"><?php esc_html_e('Zero effort - products sync automatically', 'importify-b2b-supplier-sync'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Marketplace Selection Form (visible when enabled) -->
            <div id="marketplace-selection" class="bg-white rounded-xl shadow-md p-6 mb-8 border border-gray-100" style="display: <?php echo esc_attr($marketplace_settings['enabled'] ? 'block' : 'none'); ?>;">
                <form id="marketplace-settings-form">
                    <?php wp_nonce_field('importify_supplier_nonce', 'nonce'); ?>
                    
                    <div class="mb-6">
                        <h2 class="text-2xl font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-filter text-gray-700"></i> 
                            <?php esc_html_e('Select Products for Marketplace', 'importify-b2b-supplier-sync'); ?>
                        </h2>
                        <p class="text-gray-500 text-sm mt-1"><?php esc_html_e('Choose which categories, tags, and brands of products you want to publish on the marketplace. Products matching ANY of your selections will be visible to merchants.', 'importify-b2b-supplier-sync'); ?></p>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        <!-- Categories -->
                        <div class="border rounded-lg p-4 bg-gray-50">
                            <div class="flex items-center gap-2 border-b pb-2 mb-3">
                                <i class="fas fa-folder-open text-yellow-600"></i>
                                <h3 class="text-lg font-medium text-gray-800"><?php esc_html_e('Categories', 'importify-b2b-supplier-sync'); ?></h3>
                            </div>
                            <p class="text-xs text-gray-400 mb-3"><?php esc_html_e('Select categories to publish on marketplace', 'importify-b2b-supplier-sync'); ?></p>
                            <div class="max-h-60 overflow-y-auto space-y-2">
                                <?php if (!empty($taxonomies['categories']['terms'])): ?>
                                    <?php $marketplace_categories = $marketplace_settings['categories'] ?? array(); ?>
                                    <?php foreach ($taxonomies['categories']['terms'] as $term_id => $term_name): ?>
                                        <?php $is_selected = in_array($term_id, $marketplace_categories) || in_array($term_name, $marketplace_categories); ?>
                                        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer hover:bg-gray-100 p-1 rounded">
                                            <input type="checkbox" name="marketplace_categories[]" value="<?php echo esc_attr($term_name); ?>" <?php checked($is_selected); ?> class="rounded border-gray-300">
                                            <span><?php echo esc_html($term_name); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-gray-400 text-sm italic"><?php esc_html_e('No categories available', 'importify-b2b-supplier-sync'); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Tags -->
                        <div class="border rounded-lg p-4 bg-gray-50">
                            <div class="flex items-center gap-2 border-b pb-2 mb-3">
                                <i class="fas fa-tags text-blue-500"></i>
                                <h3 class="text-lg font-medium text-gray-800"><?php esc_html_e('Tags', 'importify-b2b-supplier-sync'); ?></h3>
                            </div>
                            <p class="text-xs text-gray-400 mb-3"><?php esc_html_e('Select tags to publish on marketplace', 'importify-b2b-supplier-sync'); ?></p>
                            <div class="max-h-60 overflow-y-auto space-y-2">
                                <?php if (!empty($taxonomies['tags']['terms'])): ?>
                                    <?php $marketplace_tags = $marketplace_settings['tags'] ?? array(); ?>
                                    <?php foreach ($taxonomies['tags']['terms'] as $term_id => $term_name): ?>
                                        <?php $is_selected = in_array($term_id, $marketplace_tags) || in_array($term_name, $marketplace_tags); ?>
                                        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer hover:bg-gray-100 p-1 rounded">
                                            <input type="checkbox" name="marketplace_tags[]" value="<?php echo esc_attr($term_name); ?>" <?php checked($is_selected); ?> class="rounded border-gray-300">
                                            <span><?php echo esc_html($term_name); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-gray-400 text-sm italic"><?php esc_html_e('No tags available', 'importify-b2b-supplier-sync'); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Brands (if exist) -->
                        <?php if (!empty($taxonomies['brands']['terms'])): ?>
                        <div class="border rounded-lg p-4 bg-gray-50">
                            <div class="flex items-center gap-2 border-b pb-2 mb-3">
                                <i class="fas fa-copyright text-purple-500"></i>
                                <h3 class="text-lg font-medium text-gray-800"><?php esc_html_e('Brands', 'importify-b2b-supplier-sync'); ?></h3>
                            </div>
                            <p class="text-xs text-gray-400 mb-3"><?php esc_html_e('Select brands to publish on marketplace', 'importify-b2b-supplier-sync'); ?></p>
                            <div class="max-h-60 overflow-y-auto space-y-2">
                                <?php $marketplace_brands = $marketplace_settings['brands'] ?? array(); ?>
                                <?php foreach ($taxonomies['brands']['terms'] as $term_id => $term_name): ?>
                                    <?php $is_selected = in_array($term_id, $marketplace_brands) || in_array($term_name, $marketplace_brands); ?>
                                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer hover:bg-gray-100 p-1 rounded">
                                        <input type="checkbox" name="marketplace_brands[]" value="<?php echo esc_attr($term_name); ?>" <?php checked($is_selected); ?> class="rounded border-gray-300">
                                        <span><?php echo esc_html($term_name); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Form Actions -->
                    <div class="mt-8 flex flex-wrap items-center gap-3 pt-4 border-t border-gray-200">
                        <button type="submit" id="save-marketplace-btn" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg shadow-sm transition-all flex items-center gap-2">
                            <i class="fas fa-save"></i> <?php esc_html_e('Save Marketplace Settings', 'importify-b2b-supplier-sync'); ?>
                        </button>
                        <button type="button" id="select-all-marketplace-btn" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-2 px-4 rounded-lg transition-all flex items-center gap-2">
                            <i class="fas fa-check-double"></i> <?php esc_html_e('Select All', 'importify-b2b-supplier-sync'); ?>
                        </button>
                        <button type="button" id="deselect-all-marketplace-btn" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-2 px-4 rounded-lg transition-all flex items-center gap-2">
                            <i class="fas fa-eraser"></i> <?php esc_html_e('Deselect All', 'importify-b2b-supplier-sync'); ?>
                        </button>
                        <span class="spinner-custom" style="display: none;"></span>
                    </div>
                </form>
            </div>

            <!-- Marketplace Preview (visible when enabled) -->
            <div id="marketplace-preview" class="bg-white rounded-xl shadow-md p-6 border border-gray-100" style="display: <?php echo esc_attr($marketplace_settings['enabled'] ? 'block' : 'none'); ?>;">
                <h2 class="text-2xl font-semibold text-gray-800 flex items-center gap-2 mb-2">
                    <i class="fas fa-eye text-green-600"></i> 
                    <?php esc_html_e('Marketplace Preview', 'importify-b2b-supplier-sync'); ?>
                </h2>
                <p class="text-gray-500 text-sm mb-6"><?php esc_html_e('Products matching your selections will appear like this on the marketplace:', 'importify-b2b-supplier-sync'); ?></p>

                <!-- API Endpoint Info Card -->
                <div class="bg-indigo-50 rounded-lg p-5 mb-8 border border-indigo-100">
                    <div class="flex items-center gap-2 mb-3">
                        <i class="fas fa-link text-indigo-600 text-xl"></i>
                        <h3 class="text-lg font-medium text-gray-800"><?php esc_html_e('Your Marketplace API Endpoint', 'importify-b2b-supplier-sync'); ?></h3>
                    </div>
                    <p class="text-gray-600 text-sm mb-2"><?php esc_html_e('Merchants can access your marketplace products using this endpoint:', 'importify-b2b-supplier-sync'); ?></p>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3 bg-gray-900 rounded-lg p-3 text-white font-mono text-sm overflow-x-auto">
                        <code id="marketplace-api-endpoint" class="flex-1 break-all">https://items.importify.co.za/<?php echo esc_html($supplier_id); ?>/products.json</code>
                        <button type="button" id="copy-endpoint-btn" class="bg-gray-700 hover:bg-gray-600 text-white px-4 py-1 rounded-md text-sm transition flex items-center gap-2 whitespace-nowrap">
                            <i class="fas fa-copy"></i> <?php esc_html_e('Copy URL', 'importify-b2b-supplier-sync'); ?>
                        </button>
                    </div>
                    <p class="text-xs text-indigo-700 mt-2 flex items-center gap-1">
                        <i class="fas fa-share-alt"></i> <?php esc_html_e('Share this URL with merchants to allow them to import your marketplace products.', 'importify-b2b-supplier-sync'); ?>
                    </p>
                </div>

                <!-- Stats Card -->
                <div class="bg-gray-50 rounded-lg p-4 mb-6 flex items-center gap-4 border">
                    <i class="fas fa-boxes text-3xl text-blue-500"></i>
                    <div>
                        <span id="marketplace-product-count" class="text-3xl font-bold text-gray-800">0</span>
                        <span class="text-gray-500 ml-2"><?php esc_html_e('Products on Marketplace', 'importify-b2b-supplier-sync'); ?></span>
                    </div>
                </div>

                <!-- Preview Products Container -->
                <div id="preview-products-container" class="mt-4">
                    <div class="flex justify-center items-center py-10">
                        <div class="spinner-custom w-8 h-8 border-4 border-gray-200 border-t-blue-600 rounded-full animate-spin"></div>
                        <span class="ml-3 text-gray-500"><?php esc_html_e('Loading preview...', 'importify-b2b-supplier-sync'); ?></span>
                    </div>
                </div>
            </div>

        <?php endif; ?>
    </div>
</div>
