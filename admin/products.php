<?php
/**
 * Supplier Products Page - Redesigned UI
 */

if (!defined('ABSPATH')) {
    exit;
}

$supplier_id = Importify_Supplier_Settings::get('supplier_id');
$supplier_api_token = Importify_Supplier_Settings::get('supplier_api_token', '');
$merchant_api_token = Importify_Supplier_Settings::get('merchant_api_token', '');
?>



<div class="importify-wrapper pr-5">
    <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">
                <i class="fa-solid fa-rotate text-blue-600 mr-2"></i>
                <?php esc_html_e('Sync your Products', 'importify-b2b-supplier-sync'); ?>
            </h1>
            <p class="text-slate-500 mt-1"><?php esc_html_e('Sync and export your products to merchants.', 'importify-b2b-supplier-sync'); ?></p>
        </div>
        
        <div class="flex items-center gap-3">
            <button id="help-btn" onclick="document.getElementById('help-modal').style.display='flex'" class="flex items-center px-4 py-2 bg-amber-500 text-white rounded-lg font-medium hover:bg-amber-600 transition-all shadow-sm">
                <i class="fa-solid fa-circle-question mr-2"></i> <?php esc_html_e('Help', 'importify-b2b-supplier-sync'); ?>
            </button>
            <button id="refresh-btn" class="flex items-center px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-lg font-medium hover:bg-slate-50 transition-all shadow-sm">
                <i class="fa-solid fa-arrows-rotate mr-2 text-slate-400"></i> <?php esc_html_e('Refresh', 'importify-b2b-supplier-sync'); ?>
            </button>
            <button id="sync-selected-btn" class="flex items-center px-5 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-all shadow-md shadow-blue-200">
                <i class="fa-solid fa-cloud-arrow-up mr-2"></i> <?php esc_html_e('Sync Selected', 'importify-b2b-supplier-sync'); ?>
            </button>
        </div>
    </div>

    <?php if (!$supplier_id): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-6 rounded-lg shadow-sm">
            <div class="flex items-center">
                <i class="fa-solid fa-circle-exclamation text-red-500 text-xl mr-4"></i>
                <p class="text-red-800 font-medium"><?php esc_html_e('Action Required: Please complete setup in Settings first.', 'importify-b2b-supplier-sync'); ?></p>
            </div>
        </div>
    <?php else: ?>

        <div class="importify-card overflow-hidden mb-8 border border-slate-100">
            <div class="flex flex-col lg:flex-row items-center">
                <div class="p-8 lg:w-3/5">
                    <div class="inline-flex items-center px-3 py-1 rounded-full bg-blue-100 text-blue-700 text-xs font-bold uppercase tracking-wider mb-4">
                        <i class="fa-solid fa-bolt mr-1"></i> <?php esc_html_e('Optimization', 'importify-b2b-supplier-sync'); ?>
                    </div>
                    <h2 class="text-2xl font-bold text-slate-800 mb-3"><?php esc_html_e('Expand your Distribution Network', 'importify-b2b-supplier-sync'); ?></h2>
                    <p class="text-slate-600 mb-6 leading-relaxed">
                        <?php esc_html_e('Select your preferred categories, brands, and tags to initiate a one-time sync. Our system automates the rest, eliminating the need for manual updates for every product.', 'importify-b2b-supplier-sync'); ?>
                    </p>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=importify-taxonomy-selection')); ?>" class="inline-flex items-center text-blue-600 font-semibold hover:text-blue-800 transition-colors">
                        <?php esc_html_e('Configure Taxonomy Settings', 'importify-b2b-supplier-sync'); ?> <i class="fa-solid fa-chevron-right ml-2 text-sm"></i>
                    </a>
                </div>
                <div class="lg:w-2/5 p-4 bg-slate-50 flex justify-center">
                    <img src="<?php echo esc_url(IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/images/Importify-Product-Distribution-WP-AllBlue.png'); ?>"
                         class="max-w-full h-auto rounded-lg shadow-lg hover:scale-105 transition-transform duration-300" 
                         alt="Enable Product Distribution">
                </div>
            </div>
        </div>

        <div class="flex border-b border-slate-200 mb-6 gap-8">
            <button class="tab-btn active pb-4 px-2 font-bold text-slate-500 transition-all outline-none" data-tab="woocommerce">
                <i class="fa-solid fa-box-open mr-2"></i><?php esc_html_e('Products', 'importify-b2b-supplier-sync'); ?>
            </button>
            <button class="tab-btn pb-4 px-2 font-bold text-slate-500 transition-all outline-none" data-tab="categories">
                <i class="fa-solid fa-folder-tree mr-2"></i><?php esc_html_e('Categories & Brands', 'importify-b2b-supplier-sync'); ?>
            </button>
            <button class="tab-btn pb-4 px-2 font-bold text-slate-500 transition-all outline-none" data-tab="synced">
                <i class="fa-solid fa-circle-check mr-2"></i><?php esc_html_e('Synced History', 'importify-b2b-supplier-sync'); ?>
            </button>
        </div>

        <div class="importify-card p-4 mb-6 border border-slate-100 flex flex-wrap items-center gap-4">
            <div class="relative flex-grow max-w-md">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" id="product-search" placeholder="<?php esc_attr_e('Search products...', 'importify-b2b-supplier-sync'); ?>" 
                       class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all outline-none">
            </div>
            
            <div class="flex items-center gap-4 ml-auto text-sm text-slate-600">
                <div class="flex items-center gap-2 bg-slate-50 px-3 py-2 rounded-lg border border-slate-100">
                    <input type="checkbox" id="filter-unsynced-only" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" checked>
                    <label for="filter-unsynced-only" class="font-medium cursor-pointer uppercase text-[10px] tracking-widest text-slate-500"><?php esc_html_e('Unsynced Only', 'importify-b2b-supplier-sync'); ?></label>
                </div>
                
                <select id="filter-by-category" class="bg-white border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500">
                    <option value=""><?php esc_html_e('All Categories', 'importify-b2b-supplier-sync'); ?></option>
                </select>
            </div>
        </div>

        <div id="tab-woocommerce" class="tab-content active space-y-4">
            <div id="wc-products-container" class="importify-card border border-slate-100 overflow-hidden" style="display:none;">
<table class="w-full text-left border-collapse">
    <thead class="bg-slate-50 border-b border-slate-200">
        <tr>
            <th class="p-4 w-10 text-center">
                <input type="checkbox" id="select-all-wc" class="rounded border-slate-300">
            </th>
            
            <th class="p-4 font-semibold text-slate-700 text-sm uppercase tracking-wider">
                <?php esc_html_e('SKU', 'importify-b2b-supplier-sync'); ?>
            </th>

            <th class="p-4 font-semibold text-slate-700 text-sm uppercase tracking-wider">
                <?php esc_html_e('Product Name', 'importify-b2b-supplier-sync'); ?>
            </th>

            <th class="p-4 font-semibold text-slate-700 text-sm uppercase tracking-wider">
                <?php esc_html_e('Category', 'importify-b2b-supplier-sync'); ?>
            </th>

            <th class="p-4 font-semibold text-slate-700 text-sm uppercase tracking-wider text-right">
                <?php esc_html_e('Price', 'importify-b2b-supplier-sync'); ?>
            </th>

            <th class="p-4 font-semibold text-slate-700 text-sm uppercase tracking-wider text-center">
                <?php esc_html_e('Status', 'importify-b2b-supplier-sync'); ?>
            </th>
        </tr>
    </thead>
    <tbody id="wc-products-tbody" class="divide-y divide-slate-100 bg-white">
        </tbody>
</table>
                
                <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-between items-center">
                    <div id="wc-products-info" class="text-sm text-slate-500 italic font-medium"></div>
                    <div class="flex gap-2">
                        <button id="wc-prev-page" class="px-4 py-2 bg-white border border-slate-200 rounded text-sm font-medium hover:bg-slate-100 disabled:opacity-50"><?php esc_html_e('Previous', 'importify-b2b-supplier-sync'); ?></button>
                        <div id="wc-page-numbers" class="flex gap-1"></div>
                        <button id="wc-next-page" class="px-4 py-2 bg-white border border-slate-200 rounded text-sm font-medium hover:bg-slate-100 disabled:opacity-50"><?php esc_html_e('Next', 'importify-b2b-supplier-sync'); ?></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Categories & Brands -->
         <div id="tab-categories" class="tab-content hidden space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <div class="importify-card border border-slate-100 flex flex-col h-[450px]">
            <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-bold text-slate-800 flex items-center">
                        <i class="fa-solid fa-tags text-blue-500 mr-2"></i><?php esc_html_e('Categories', 'importify-b2b-supplier-sync'); ?>
                    </h3>
                    <button class="select-all-categories text-[10px] font-black uppercase tracking-widest text-blue-600 hover:text-blue-800 transition-colors">
                        <?php esc_html_e('Select All', 'importify-b2b-supplier-sync'); ?>
                    </button>
                </div>
                <div class="relative">
                    <i class="fa-solid fa-filter absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" placeholder="Filter categories..." class="w-full pl-8 pr-3 py-1.5 text-sm border border-slate-200 rounded-md focus:ring-1 focus:ring-blue-500 outline-none">
                </div>
            </div>
            <div id="categories-checkboxes" class="flex-grow overflow-y-auto custom-scrollbar p-4 space-y-1 bg-white">
                </div>
        </div>

        <div class="importify-card border border-slate-100 flex flex-col h-[450px]">
            <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-bold text-slate-800 flex items-center">
                        <i class="fa-solid fa-copyright text-purple-500 mr-2"></i><?php esc_html_e('Brands', 'importify-b2b-supplier-sync'); ?>
                    </h3>
                    <button class="select-all-brands text-[10px] font-black uppercase tracking-widest text-purple-600 hover:text-purple-800 transition-colors">
                        <?php esc_html_e('Select All', 'importify-b2b-supplier-sync'); ?>
                    </button>
                </div>
                <div class="relative">
                    <i class="fa-solid fa-filter absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" placeholder="Filter brands..." class="w-full pl-8 pr-3 py-1.5 text-sm border border-slate-200 rounded-md focus:ring-1 focus:ring-purple-500 outline-none">
                </div>
            </div>
            <div id="brands-checkboxes" class="flex-grow overflow-y-auto custom-scrollbar p-4 space-y-1 bg-white">
                </div>
        </div>

        <div class="importify-card border border-slate-100 flex flex-col h-[450px]">
            <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-bold text-slate-800 flex items-center">
                        <i class="fa-solid fa-hashtag text-emerald-500 mr-2"></i><?php esc_html_e('Tags', 'importify-b2b-supplier-sync'); ?>
                    </h3>
                    <button class="select-all-tags text-[10px] font-black uppercase tracking-widest text-emerald-600 hover:text-emerald-800 transition-colors">
                        <?php esc_html_e('Select All', 'importify-b2b-supplier-sync'); ?>
                    </button>
                </div>
                <div class="relative">
                    <i class="fa-solid fa-filter absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" placeholder="Filter tags..." class="w-full pl-8 pr-3 py-1.5 text-sm border border-slate-200 rounded-md focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
            </div>
            <div id="tags-checkboxes" class="flex-grow overflow-y-auto custom-scrollbar p-4 space-y-1 bg-white">
                </div>
        </div>
    </div>

    <div class="flex items-center justify-between bg-slate-800 p-4 rounded-xl shadow-lg mt-6">
        <div class="flex items-center text-white/80 text-sm">
            <i class="fa-solid fa-circle-info mr-2 text-blue-400"></i>
            <span class="category-status italic"><?php esc_html_e('Select items to begin synchronization...', 'importify-b2b-supplier-sync'); ?></span>
        </div>
        <div class="flex gap-3">
            <button id="update-products-btn" class="px-4 py-2 bg-white/10 text-black border border-white/20 rounded-lg text-sm font-bold hover:bg-white/20 transition-all">
                <?php esc_html_e('Update Existing Products', 'importify-b2b-supplier-sync'); ?>
            </button>
            <button id="sync-by-category-btn" class="px-6 py-2 bg-blue-500 text-white rounded-lg text-sm font-black uppercase tracking-wider hover:bg-blue-400 transition-all shadow-md">
                <i class="fa-solid fa-sync-alt mr-2"></i><?php esc_html_e('Sync Selected Groups', 'importify-b2b-supplier-sync'); ?>
            </button>
        </div>
    </div>
</div>

<div id="tab-synced" class="tab-content hidden animate-fadeIn">
    <div class="importify-card border border-slate-100 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="p-4 font-semibold text-slate-600 text-xs uppercase tracking-widest"><?php esc_html_e('Product Name', 'importify-b2b-supplier-sync'); ?></th>
                    <th class="p-4 font-semibold text-slate-600 text-xs uppercase tracking-widest"><?php esc_html_e('Sync Date', 'importify-b2b-supplier-sync'); ?></th>
                    <th class="p-4 font-semibold text-slate-600 text-xs uppercase tracking-widest text-center"><?php esc_html_e('Last Status', 'importify-b2b-supplier-sync'); ?></th>
                    <th class="p-4 font-semibold text-slate-600 text-xs uppercase tracking-widest text-right"><?php esc_html_e('Actions', 'importify-b2b-supplier-sync'); ?></th>
                </tr>
            </thead>
            <tbody id="synced-products-tbody" class="divide-y divide-slate-100 bg-white">
                <tr>
                    <td colspan="4" class="p-12 text-center">
                        <div class="flex flex-col items-center">
                            <i class="fa-solid fa-clock-rotate-left text-slate-200 text-5xl mb-4"></i>
                            <p class="text-slate-400 font-medium"><?php esc_html_e('No sync history found.', 'importify-b2b-supplier-sync'); ?></p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        <div id="synced-products-info" class="p-4 bg-slate-50 text-xs text-slate-500 font-medium italic border-t border-slate-200">
            </div>
    </div>
</div>


        <!-- Categories & Brands ends above -->

        <!-- Sync Progress Modal -->
        <div id="sync-progress-modal" class="fixed inset-0 z-[99999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 overflow-hidden" style="display:none;">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-8 transform transition-all">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center mx-auto mb-4 animate-pulse">
                        <i class="fa-solid fa-cloud-arrow-up text-2xl"></i>
                    </div>
                    <h2 id="sync-progress-title" class="text-2xl font-bold text-slate-800"><?php esc_html_e('Syncing Products', 'importify-b2b-supplier-sync'); ?></h2>
                    <p id="sync-progress-subtitle" class="text-slate-500"><?php esc_html_e('Adding products to your supplier API...', 'importify-b2b-supplier-sync'); ?></p>
                </div>
                
                <div class="mb-6">
                    <div class="flex justify-between text-sm font-bold text-slate-700 mb-2">
                        <span><?php esc_html_e('Progress', 'importify-b2b-supplier-sync'); ?></span>
                        <span><span id="sync-progress-current">0</span> / <span id="sync-progress-total">0</span></span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-3">
                        <div class="bg-blue-600 h-3 rounded-full transition-all duration-300" id="sync-progress-fill" style="width: 0%"></div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-8">
                    <div class="bg-emerald-50 p-3 rounded-xl border border-emerald-100 text-center">
                        <span class="block text-xs font-bold text-emerald-600 uppercase tracking-widest"><?php esc_html_e('Success', 'importify-b2b-supplier-sync'); ?></span>
                        <span class="text-2xl font-black text-emerald-700" id="sync-success-count">0</span>
                    </div>
                    <div class="bg-red-50 p-3 rounded-xl border border-red-100 text-center">
                        <span class="block text-xs font-bold text-red-600 uppercase tracking-widest"><?php esc_html_e('Failed', 'importify-b2b-supplier-sync'); ?></span>
                        <span class="text-2xl font-black text-red-700" id="sync-failed-count">0</span>
                    </div>
                </div>

                <div id="sync-complete-section" class="hidden text-center" style="display:none;">
                    <div class="py-4 px-6 bg-slate-50 rounded-lg mb-6 flex items-center justify-center">
                        <span class="text-2xl mr-2">🎉</span>
                        <span id="sync-complete-text" class="font-bold text-slate-700 uppercase tracking-wide"></span>
                    </div>
                    <div class="flex flex-col gap-2">
                        <button id="sync-retry-failed-btn" class="w-full py-3 bg-red-100 text-red-700 rounded-xl font-bold hover:bg-red-200 transition-all hidden"><?php esc_html_e('Retry Failed Items', 'importify-b2b-supplier-sync'); ?></button>
                        <button id="sync-done-btn" class="w-full py-3 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 shadow-lg transition-all"><?php esc_html_e('Close & Continue', 'importify-b2b-supplier-sync'); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Sync Progress Modal Ends -->

        <!-- Help Modal -->
        <div id="help-modal" class="fixed inset-0 z-[99999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto" style="display:none;">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl p-6 md:p-8 relative my-8">
                <button onclick="document.getElementById('help-modal').style.display='none'" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 transition-colors p-2">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>

                <div class="flex items-center gap-3 mb-6 border-b border-slate-100 pb-4">
                    <div class="w-10 h-10 bg-amber-100 text-amber-600 rounded-xl flex items-center justify-center font-bold">
                        <i class="fa-solid fa-circle-question text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-slate-800"><?php esc_html_e('Product Sync Guide & Documentation', 'importify-b2b-supplier-sync'); ?></h2>
                        <p class="text-xs text-slate-500"><?php esc_html_e('Learn how to effectively manage and synchronize your catalog.', 'importify-b2b-supplier-sync'); ?></p>
                    </div>
                </div>

                <!-- API Update Notice Banner -->
                <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-xs text-blue-900 shadow-sm flex items-start gap-3">
                    <i class="fa-solid fa-lightbulb text-blue-600 text-base mt-0.5"></i>
                    <div>
                        <strong class="block font-semibold mb-1"><?php esc_html_e('Notice: Updating the Supplier API Endpoint', 'importify-b2b-supplier-sync'); ?></strong>
                        <?php esc_html_e('You can use the Categories & Brands tab to push bulk updates to your Supplier API Endpoint. Re-syncing your categories or clicking "Update Existing Products" will capture newly added catalog items as well as any recent price, stock, or description modifications made to previously synced products. You will soon be able to automate this with the Product Distribution.', 'importify-b2b-supplier-sync'); ?>
                    </div>
                </div>

                <div class="space-y-4 text-sm text-slate-600">
                    <div class="p-4 border border-slate-100 rounded-xl bg-slate-50/50">
                        <div class="flex items-center gap-2 font-bold text-slate-800 mb-1">
                            <i class="fa-solid fa-box-open text-blue-500"></i>
                            <span><?php esc_html_e('1. Products Tab', 'importify-b2b-supplier-sync'); ?></span>
                        </div>
                        <p class="text-xs leading-relaxed text-slate-600">
                            <?php esc_html_e('View and select individual products from your WooCommerce store. Choose specific items and click "Sync Selected" at the top right to publish individual products to the distribution API.', 'importify-b2b-supplier-sync'); ?>
                        </p>
                    </div>

                    <div class="p-4 border border-slate-100 rounded-xl bg-slate-50/50">
                        <div class="flex items-center gap-2 font-bold text-slate-800 mb-1">
                            <i class="fa-solid fa-folder-tree text-purple-500"></i>
                            <span><?php esc_html_e('2. Categories & Brands Tab', 'importify-b2b-supplier-sync'); ?></span>
                        </div>
                        <p class="text-xs leading-relaxed text-slate-600">
                            <?php esc_html_e('Sync whole product groupings at once. Selecting categories, brands, or tags allows you to perform bulk initial syncs or update all existing products within those taxonomy groups simultaneously.', 'importify-b2b-supplier-sync'); ?>
                        </p>
                    </div>

                    <div class="p-4 border border-slate-100 rounded-xl bg-slate-50/50">
                        <div class="flex items-center gap-2 font-bold text-slate-800 mb-1">
                            <i class="fa-solid fa-circle-check text-emerald-500"></i>
                            <span><?php esc_html_e('3. Synced History Tab', 'importify-b2b-supplier-sync'); ?></span>
                        </div>
                        <p class="text-xs leading-relaxed text-slate-600">
                            <?php esc_html_e('Track all previously synchronized products. Review timestamps, check export statuses, and ensure your merchant network has access to the latest catalog payload.', 'importify-b2b-supplier-sync'); ?>
                        </p>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end">
                    <button onclick="document.getElementById('help-modal').style.display='none'" class="px-5 py-2 bg-slate-800 text-white rounded-lg text-xs font-bold hover:bg-slate-700 transition-all">
                        <?php esc_html_e('Got It', 'importify-b2b-supplier-sync'); ?>
                    </button>
                </div>
            </div>
        </div>
        <!-- Help Modal Ends -->

    <?php endif; ?>
</div>




<!-- Accordion style -->
