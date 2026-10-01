<?php
/**
 * Supplier Taxonomy Selection Page - Modernized UI 
 */

if (!defined('ABSPATH')) {
    exit;
}

$supplier_id = Importify_Supplier_Settings::get('supplier_id');
$taxonomy_manager = Importify_Supplier_Taxonomy_Manager::init();
$taxonomies = $taxonomy_manager->get_taxonomies();
$selection = $taxonomy_manager->get_taxonomy_selection();
$stats = $taxonomy_manager->get_selected_products_stats();
?>

<div class="wrap importify-taxonomy-selection bg-gray-50 min-h-screen p-4 md:p-8 font-sans">
    <div class="max-w-6xl mx-auto">
        
        <div class="mb-8 border-b border-gray-200 pb-6">
            <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight">
                <i class="fa-solid fa-layer-group text-blue-600 mr-2"></i>
                <?php esc_html_e('Product Distribution', 'importify-b2b-supplier-sync'); ?>
            </h1>
            <p class="mt-2 text-lg text-gray-600">
                <?php esc_html_e('Curate your catalog by selecting specific categories, tags, and brands to distribute with your merchants in real time..', 'importify-b2b-supplier-sync'); ?>
            </p>
        </div>

        <?php if (!$supplier_id): ?>
            <div class="bg-red-50 border-l-4 border-red-400 p-4 rounded-md shadow-sm">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fa-solid fa-circle-exclamation text-red-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-red-700 font-medium">
                            <?php esc_html_e('Action Required: Please complete setup in Settings first.', 'importify-b2b-supplier-sync'); ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                <?php 
                $stat_items = [
                    ['val' => $stats['total_products'], 'label' => __('Products Selected', 'importify-b2b-supplier-sync'), 'icon' => 'fa-box-open', 'color' => 'text-blue-600'],
                    ['val' => $stats['categories'], 'label' => __('Categories', 'importify-b2b-supplier-sync'), 'icon' => 'fa-folder-tree', 'color' => 'text-purple-600'],
                    ['val' => $stats['tags'], 'label' => __('Tags', 'importify-b2b-supplier-sync'), 'icon' => 'fa-tags', 'color' => 'text-emerald-600'],
                    ['val' => $stats['brands'], 'label' => __('Brands', 'importify-b2b-supplier-sync'), 'icon' => 'fa-copyright', 'color' => 'text-orange-600'],
                ];
                foreach ($stat_items as $item): ?>
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-3xl font-bold text-gray-900"><?php echo esc_html($item['val']); ?></div>
                                <div class="text-sm font-medium text-gray-500 uppercase tracking-wider"><?php echo esc_html($item['label']); ?></div>
                            </div>
                            <div class="p-3 rounded-lg bg-gray-50 <?php echo esc_attr($item['color']); ?>">
                                <i class="fa-solid <?php echo esc_attr($item['icon']); ?> fa-xl"></i>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="bg-gradient-to-br from-blue-700 to-indigo-900 rounded-2xl p-8 mb-10 text-white shadow-xl relative overflow-hidden">
                <div class="absolute top-0 right-0 -mt-10 -mr-10 opacity-10">
                    <i class="fa-solid fa-diagram-project fa-10x"></i>
                </div>
                
                <h2 class="text-2xl text-white font-bold mb-8 text-center"><?php esc_html_e('Automated Distribution Workflow', 'importify-b2b-supplier-sync'); ?></h2>
                
                <div class="flex flex-col lg:flex-row items-stretch justify-center gap-4 relative z-10">
                    <div class="flex-1 bg-white/10 backdrop-blur-md rounded-xl p-6 border border-white/20 flex flex-col items-center text-center">
                        <div class="w-10 h-10 bg-white text-blue-700 rounded-full flex items-center justify-center font-bold mb-4 shadow-lg">1</div>
                        <i class="fa-solid fa-list-check mb-4 text-3xl"></i>
                        <h3 class="font-bold text-white text-lg mb-2"><?php esc_html_e('Select Products', 'importify-b2b-supplier-sync'); ?></h3>
                        <p class="text-sm text-blue-100 leading-relaxed"><?php esc_html_e('Choose specific attributes to define your export catalog.', 'importify-b2b-supplier-sync'); ?></p>
                    </div>
                    
                    <div class="hidden lg:flex items-center text-white/40">
                        <i class="fa-solid fa-chevron-right fa-2xl"></i>
                    </div>

                    <div class="flex-1 bg-white rounded-xl p-6 shadow-2xl flex flex-col items-center text-center transform lg:scale-105 border-t-4 border-blue-500">
                        <div class="w-10 h-10 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold mb-4">2</div>
                        <i class="fa-solid fa-bolt-lightning mb-4 text-3xl text-blue-600"></i>
                        <h3 class="font-bold text-lg mb-2 text-gray-900"><?php esc_html_e('Real-Time Sync', 'importify-b2b-supplier-sync'); ?></h3>
                        <p class="text-sm text-gray-600 leading-relaxed"><?php esc_html_e('Data is instantly distributed to all connected merchant stores.', 'importify-b2b-supplier-sync'); ?></p>
                    </div>

                    <div class="hidden lg:flex items-center text-white/40">
                        <i class="fa-solid fa-chevron-right fa-2xl"></i>
                    </div>

                    <div class="flex-1 bg-white/10 backdrop-blur-md rounded-xl p-6 border border-white/20 flex flex-col items-center text-center">
                        <div class="w-10 h-10 bg-white text-blue-700 rounded-full flex items-center justify-center font-bold mb-4 shadow-lg">3</div>
                        <i class="fa-solid fa-cart-shopping mb-4 text-3xl"></i>
                        <h3 class="font-bold text-white text-lg mb-2"><?php esc_html_e('Merchant Sales', 'importify-b2b-supplier-sync'); ?></h3>
                        <p class="text-sm text-blue-100 leading-relaxed"><?php esc_html_e('Merchants sell your latest stock with zero manual effort.', 'importify-b2b-supplier-sync'); ?></p>
                    </div>
                </div>

                <div class="mt-10 flex flex-wrap justify-center gap-4">
                    <span class="bg-white/20 px-4 py-2 rounded-full text-xs font-semibold backdrop-blur-sm border border-white/10"><i class="fa-solid fa-check mr-2"></i><?php esc_html_e('No manual syncs', 'importify-b2b-supplier-sync'); ?></span>
                    <span class="bg-white/20 px-4 py-2 rounded-full text-xs font-semibold backdrop-blur-sm border border-white/10"><i class="fa-solid fa-check mr-2"></i><?php esc_html_e('Real-time updates', 'importify-b2b-supplier-sync'); ?></span>
                    <span class="bg-white/20 px-4 py-2 rounded-full text-xs font-semibold backdrop-blur-sm border border-white/10"><i class="fa-solid fa-check mr-2"></i><?php esc_html_e('Live stock levels', 'importify-b2b-supplier-sync'); ?></span>
                </div>
            </div>

            <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 shadow-sm flex items-start gap-3">
                <i class="fa-solid fa-triangle-exclamation text-amber-600 text-lg mt-0.5"></i>
                <div>
                <strong><?php esc_html_e('Automated Distribution Notice:', 'importify-b2b-supplier-sync'); ?></strong>
                <?php esc_html_e('Automated real-time sync is temporarily paused as we perform infrastructure and capacity upgrades to support high-volume catalog processing. You can still save and adjust your product selections now—all catalog updates will automatically queue and sync once capacity scaling is complete.', 'importify-b2b-supplier-sync'); ?>
                </div>
            </div>
            
            <form id="taxonomy-selection-form" class="space-y-8">
                <?php wp_nonce_field('importify_supplier_nonce', 'nonce'); ?>
                
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="p-8 border-b border-gray-100">
                        <div class="flex items-center mb-6">
                            <i class="fa-solid fa-folder-open text-blue-600 mr-3 text-xl"></i>
                            <h2 class="text-xl font-bold text-gray-800"><?php esc_html_e('Categories', 'importify-b2b-supplier-sync'); ?></h2>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <?php if (!empty($taxonomies['categories']['terms'])): ?>
                                <?php $selected_categories = $selection['categories'] ?? array(); ?>
                                <?php foreach ($taxonomies['categories']['terms'] as $term_id => $term_name): ?>
                                    <label class="group relative flex items-center p-3 rounded-lg border border-gray-200 hover:bg-blue-50 hover:border-blue-200 transition-all cursor-pointer">
                                        <input type="checkbox" name="categories[]" value="<?php echo esc_attr($term_id); ?>" <?php checked(in_array($term_id, $selected_categories, true)); ?> 
                                               class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                        <span class="ml-3 text-sm font-medium text-gray-700 group-hover:text-blue-700"><?php echo esc_html($term_name); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-gray-400 text-sm italic"><?php esc_html_e('No categories available', 'importify-b2b-supplier-sync'); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="p-8 border-b border-gray-100 bg-gray-50/50">
                        <div class="flex items-center mb-6">
                            <i class="fa-solid fa-tag text-emerald-600 mr-3 text-xl"></i>
                            <h2 class="text-xl font-bold text-gray-800"><?php esc_html_e('Tags', 'importify-b2b-supplier-sync'); ?></h2>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                            <?php if (!empty($taxonomies['tags']['terms'])): ?>
                                <?php $selected_tags = $selection['tags'] ?? array(); ?>
                                <?php foreach ($taxonomies['tags']['terms'] as $term_id => $term_name): ?>
                                    <label class="flex items-center space-x-2 text-xs font-semibold bg-white border border-gray-200 px-3 py-2 rounded-full cursor-pointer hover:border-emerald-300 hover:shadow-sm transition-all">
                                        <input type="checkbox" name="tags[]" value="<?php echo esc_attr($term_id); ?>" <?php checked(in_array($term_id, $selected_tags, true)); ?>
                                               class="h-3 w-3 text-emerald-600 border-gray-300 rounded">
                                        <span class="text-gray-600"><?php echo esc_html($term_name); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-gray-400 text-sm italic"><?php esc_html_e('No tags available', 'importify-b2b-supplier-sync'); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($taxonomies['brands']['terms'])): ?>
                    <div class="p-8">
                        <div class="flex items-center mb-6">
                            <i class="fa-solid fa-certificate text-orange-500 mr-3 text-xl"></i>
                            <h2 class="text-xl font-bold text-gray-800"><?php esc_html_e('Brands', 'importify-b2b-supplier-sync'); ?></h2>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <?php $selected_brands = $selection['brands'] ?? array(); ?>
                            <?php foreach ($taxonomies['brands']['terms'] as $term_id => $term_name): ?>
                                <label class="flex items-center p-4 rounded-xl border-2 border-gray-100 hover:border-orange-200 hover:bg-orange-50/30 transition-all cursor-pointer shadow-sm">
                                    <input type="checkbox" name="brands[]" value="<?php echo esc_attr($term_id); ?>" <?php checked(in_array($term_id, $selected_brands, true)); ?>
                                           class="h-5 w-5 text-orange-500 border-gray-300 rounded focus:ring-orange-500">
                                    <span class="ml-4 font-bold text-gray-800 tracking-tight uppercase text-sm"><?php echo esc_html($term_name); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-200 shadow-sm sticky bottom-4 z-20">
                    <div class="flex gap-2">
                        <button type="button" id="select-all-btn" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                            <i class="fa-solid fa-check-double mr-2"></i><?php esc_html_e('Select All', 'importify-b2b-supplier-sync'); ?>
                        </button>
                        <button type="button" id="deselect-all-btn" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                            <i class="fa-solid fa-xmark mr-2"></i><?php esc_html_e('Deselect All', 'importify-b2b-supplier-sync'); ?>
                        </button>
                    </div>
                    
                    <div class="flex items-center gap-4">
                        <span class="spinner hidden"></span>
                        <button type="submit" id="save-selection-btn" disabled class="inline-flex items-center px-8 py-3 bg-gray-400 text-white font-bold rounded-xl shadow-lg cursor-not-allowed opacity-70" aria-disabled="true" title="<?php esc_attr_e('Product Distribution is temporarily disabled until the Lightsail plan is upgraded.', 'importify-b2b-supplier-sync'); ?>">
                            <i class="fa-solid fa-floppy-disk mr-2"></i>
                            <?php esc_html_e('Sync Disabled Until Upgrade', 'importify-b2b-supplier-sync'); ?>
                        </button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

