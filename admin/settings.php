<?php
/**
 * Supplier Settings Page
 * Modern UI with Tailwind CSS & Font Awesome Icons
 */

if (!defined('ABSPATH')) {
    exit;
}

$api_client = new Importify_Supplier_API_Client();
$is_configured = Importify_Supplier_Settings::get('api_token') !== '';
?>

<div class="wrap importify-settings-page bg-gray-50 min-h-screen py-8 px-4 sm:px-6 lg:px-8 -mx-6">
    <div class="max-w-5xl mx-auto">
        
        <!-- Header -->
        <div class="mb-8 text-center sm:text-left">
            <div class="flex items-center justify-center sm:justify-start space-x-3">
                <i class="fas fa-boxes text-3xl text-indigo-600"></i>
                <h1 class="text-3xl font-bold text-gray-900"><?php esc_html_e('Importify B2B Supplier Sync Settings', 'importify-b2b-supplier-sync'); ?></h1>
            </div>
            <p class="mt-2 text-gray-600"><?php esc_html_e('Manage your supplier connection, API token, and store currency preferences.', 'importify-b2b-supplier-sync'); ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-200">
            
            <?php if (!$is_configured): ?>
            
            <!-- Connection Section -->
            <div class="p-6 sm:p-8">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="bg-indigo-100 rounded-full p-2">
                        <i class="fas fa-plug text-indigo-600 text-xl"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-gray-800"><?php esc_html_e('Connect Your Account', 'importify-b2b-supplier-sync'); ?></h2>
                </div>
                
                <p class="text-gray-600 mb-6"><?php esc_html_e('Enter your API token from Importify to connect this store.', 'importify-b2b-supplier-sync'); ?></p>
                
                <!-- Info Notice -->
                <div class="bg-blue-50 border-l-4 border-blue-500 rounded-md p-4 mb-8">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-blue-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-blue-700">
                                <strong><?php esc_html_e("Don't have an account yet?", 'importify-b2b-supplier-sync'); ?></strong><br>
                                <?php esc_html_e('Visit', 'importify-b2b-supplier-sync'); ?> 
                                <a href="http://importify.co.za/register/" target="_blank" class="underline font-medium">http://importify.co.za/register/</a> 
                                <?php esc_html_e('to create a supplier account and get your API token.', 'importify-b2b-supplier-sync'); ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Form Fields -->
                <div class="space-y-6">
                    <div>
                        <label for="api_url" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-link text-gray-400 mr-1"></i> <?php esc_html_e('API URL', 'importify-b2b-supplier-sync'); ?>
                        </label>
                        <input type="url" id="api_url" name="api_url" 
                               value="<?php echo esc_attr(Importify_Supplier_Settings::get('api_url', 'http://importify.co.za/api')); ?>" 
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border">
                        <p class="mt-1 text-xs text-gray-500"><?php esc_html_e('https://importify.co.za/api', 'importify-b2b-supplier-sync'); ?></p>
                    </div>
                    
                    <div>
                        <label for="api_token" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-key text-gray-400 mr-1"></i> <?php esc_html_e('API Token', 'importify-b2b-supplier-sync'); ?> <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="api_token" name="api_token" 
                               value="" 
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border"
                               placeholder="Enter your API token">
                        <p class="mt-1 text-xs text-gray-500"><?php esc_html_e('Paste the Account API Token - Which can be found on the account page: https://importify.co.za/account/', 'importify-b2b-supplier-sync'); ?></p>
                    </div>
                </div>
                
                <div class="mt-8">
                    <button class="inline-flex items-center px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition duration-150 ease-in-out shadow-sm" id="connect-btn">
                        <i class="fas fa-link mr-2"></i> <?php esc_html_e('Connect Account', 'importify-b2b-supplier-sync'); ?>
                    </button>
                </div>
            </div>
            
            <?php else: ?>
            
            <!-- Account Connected Section -->
            <div class="p-6 sm:p-8 border-b border-gray-200">
                <div class="flex items-center justify-between flex-wrap gap-4">
                    <div class="flex items-center space-x-3">
                        <div class="bg-green-100 rounded-full p-2">
                            <i class="fas fa-check-circle text-green-600 text-xl"></i>
                        </div>
                        <h2 class="text-xl font-semibold text-gray-800"><?php esc_html_e('Account Connected', 'importify-b2b-supplier-sync'); ?></h2>
                    </div>
                    <div class="flex space-x-3">
                        <button class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition text-sm" id="sync-token-btn">
                            <i class="fas fa-sync-alt mr-2"></i> <?php esc_html_e('Sync API Token', 'importify-b2b-supplier-sync'); ?>
                        </button>
                        <button class="inline-flex items-center px-4 py-2 bg-red-50 hover:bg-red-100 text-red-600 font-medium rounded-lg transition text-sm" id="disconnect-btn">
                            <i class="fas fa-unlink mr-2"></i> <?php esc_html_e('Disconnect Account', 'importify-b2b-supplier-sync'); ?>
                        </button>
                    </div>
                </div>
                
                <!-- Success Notice -->
                <div class="bg-green-50 border-l-4 border-green-500 rounded-md p-4 mt-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-green-700"><?php esc_html_e('Your importify account is connected and configured!', 'importify-b2b-supplier-sync'); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Account Details Grid -->
                <div class="mt-8 bg-gray-50 rounded-lg p-6">
                    <h3 class="text-md font-medium text-gray-700 mb-4 flex items-center">
                        <i class="fas fa-user-circle mr-2 text-gray-500"></i> <?php esc_html_e('Account Details', 'importify-b2b-supplier-sync'); ?>
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex items-center py-2 border-b border-gray-200">
                            <div class="w-32 text-sm font-medium text-gray-500"><?php esc_html_e('Username:', 'importify-b2b-supplier-sync'); ?></div>
                            <div class="text-sm text-gray-800"><?php echo esc_html(Importify_Supplier_Settings::get('username', 'N/A')); ?></div>
                        </div>
                        <div class="flex items-center py-2 border-b border-gray-200">
                            <div class="w-32 text-sm font-medium text-gray-500"><?php esc_html_e('Email:', 'importify-b2b-supplier-sync'); ?></div>
                            <div class="text-sm text-gray-800"><?php echo esc_html(Importify_Supplier_Settings::get('email', 'N/A')); ?></div>
                        </div>
                        <div class="flex items-center py-2 border-b border-gray-200">
                            <div class="w-32 text-sm font-medium text-gray-500"><?php esc_html_e('Business Name:', 'importify-b2b-supplier-sync'); ?></div>
                            <div class="text-sm text-gray-800"><?php echo esc_html(Importify_Supplier_Settings::get('business_name', 'N/A')); ?></div>
                        </div>
                        <div class="flex items-center py-2 border-b border-gray-200">
                            <div class="w-32 text-sm font-medium text-gray-500"><?php esc_html_e('Supplier ID:', 'importify-b2b-supplier-sync'); ?></div>
                            <div class="text-sm font-mono bg-gray-100 px-2 py-0.5 rounded"><?php echo esc_html(Importify_Supplier_Settings::get('supplier_id', 'N/A')); ?></div>
                        </div>
                        <div class="flex items-center py-2 border-b border-gray-200">
                            <div class="w-32 text-sm font-medium text-gray-500"><?php esc_html_e('Account Type:', 'importify-b2b-supplier-sync'); ?></div>
                            <div class="text-sm text-gray-800"><?php echo esc_html(Importify_Supplier_Settings::get('account_type', 'supplier')); ?></div>
                        </div>
                        <div class="flex items-center py-2 border-b border-gray-200">
                            <div class="w-32 text-sm font-medium text-gray-500"><?php esc_html_e('Premium Status:', 'importify-b2b-supplier-sync'); ?></div>
                            <div>
                                <?php if (Importify_Supplier_Settings::get('is_premium', false)) : ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-crown mr-1 text-xs"></i> Premium
                                    </span>
                                <?php else : ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                        <i class="fas fa-gem mr-1 text-xs"></i> Free
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Currency Settings Section -->
            <div class="p-6 sm:p-8 bg-gradient-to-r from-blue-50 to-indigo-50">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="bg-blue-100 rounded-full p-2">
                        <i class="fas fa-exchange-alt text-blue-600 text-xl"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-gray-800"><?php esc_html_e('Currency Settings', 'importify-b2b-supplier-sync'); ?></h2>
                </div>
                
                <p class="text-gray-700 mb-4"><?php esc_html_e('Select your store\'s currency for product pricing. This setting will be used when displaying products.', 'importify-b2b-supplier-sync'); ?></p>
                
                <!-- Info Box -->
                <div class="bg-blue-100 border-l-4 border-blue-600 rounded-md p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-lightbulb text-blue-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-blue-800">
                                <strong><?php esc_html_e('How it works:', 'importify-b2b-supplier-sync'); ?></strong> 
                                <?php esc_html_e('If you set a currency below, it will be used for all your products. If not set, the system will read the currency directly from your store. Always set this during setup for best results.', 'importify-b2b-supplier-sync'); ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Currency Selector -->
                <div class="mb-6">
                    <label for="supplier_currency" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-coins text-gray-400 mr-1"></i> <?php esc_html_e('What currency are you using?', 'importify-b2b-supplier-sync'); ?> <span class="text-red-500">*</span>
                    </label>
                    <select id="supplier_currency" name="supplier_currency" 
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border bg-white">
                        <option value="USD">USD - <?php esc_html_e('US Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="AFN">AFN - <?php esc_html_e('Afghan Afghani', 'importify-b2b-supplier-sync'); ?> (؋)</option>
                        <option value="ALL">ALL - <?php esc_html_e('Albanian Lek', 'importify-b2b-supplier-sync'); ?> (L)</option>
                        <option value="DZD">DZD - <?php esc_html_e('Algerian Dinar', 'importify-b2b-supplier-sync'); ?> (دج)</option>
                        <option value="EUR">EUR - <?php esc_html_e('Euro', 'importify-b2b-supplier-sync'); ?> (€)</option>
                        <option value="AOA">AOA - <?php esc_html_e('Angolan Kwanza', 'importify-b2b-supplier-sync'); ?> (Kz)</option>
                        <option value="XCD">XCD - <?php esc_html_e('East Caribbean Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="ARS">ARS - <?php esc_html_e('Argentine Peso', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="AMD">AMD - <?php esc_html_e('Armenian Dram', 'importify-b2b-supplier-sync'); ?> (֏)</option>
                        <option value="AWG">AWG - <?php esc_html_e('Aruban Florin', 'importify-b2b-supplier-sync'); ?> (ƒ)</option>
                        <option value="AUD">AUD - <?php esc_html_e('Australian Dollar', 'importify-b2b-supplier-sync'); ?> (A$)</option>
                        <option value="AZN">AZN - <?php esc_html_e('Azerbaijani Manat', 'importify-b2b-supplier-sync'); ?> (₼)</option>
                        <option value="BSD">BSD - <?php esc_html_e('Bahamian Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="BHD">BHD - <?php esc_html_e('Bahraini Dinar', 'importify-b2b-supplier-sync'); ?> (.د.ب)</option>
                        <option value="BDT">BDT - <?php esc_html_e('Bangladeshi Taka', 'importify-b2b-supplier-sync'); ?> (৳)</option>
                        <option value="BBD">BBD - <?php esc_html_e('Barbadian Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="BYN">BYN - <?php esc_html_e('Belarusian Ruble', 'importify-b2b-supplier-sync'); ?> (Br)</option>
                        <option value="BZD">BZD - <?php esc_html_e('Belize Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="XOF">XOF - <?php esc_html_e('West African CFA Franc', 'importify-b2b-supplier-sync'); ?> (CFA)</option>
                        <option value="BTN">BTN - <?php esc_html_e('Bhutanese Ngultrum', 'importify-b2b-supplier-sync'); ?> (Nu.)</option>
                        <option value="BOB">BOB - <?php esc_html_e('Bolivian Boliviano', 'importify-b2b-supplier-sync'); ?> (Bs.)</option>
                        <option value="BAM">BAM - <?php esc_html_e('Bosnia-Herzegovina Convertible Mark', 'importify-b2b-supplier-sync'); ?> (KM)</option>
                        <option value="BWP">BWP - <?php esc_html_e('Botswana Pula', 'importify-b2b-supplier-sync'); ?> (P)</option>
                        <option value="BRL">BRL - <?php esc_html_e('Brazilian Real', 'importify-b2b-supplier-sync'); ?> (R$)</option>
                        <option value="BND">BND - <?php esc_html_e('Brunei Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="BGN">BGN - <?php esc_html_e('Bulgarian Lev', 'importify-b2b-supplier-sync'); ?> (лв)</option>
                        <option value="BIF">BIF - <?php esc_html_e('Burundian Franc', 'importify-b2b-supplier-sync'); ?> (FBu)</option>
                        <option value="KHR">KHR - <?php esc_html_e('Cambodian Riel', 'importify-b2b-supplier-sync'); ?> (៛)</option>
                        <option value="XAF">XAF - <?php esc_html_e('Central African CFA Franc', 'importify-b2b-supplier-sync'); ?> (FCFA)</option>
                        <option value="CAD">CAD - <?php esc_html_e('Canadian Dollar', 'importify-b2b-supplier-sync'); ?> (C$)</option>
                        <option value="CVE">CVE - <?php esc_html_e('Cape Verdean Escudo', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="CLP">CLP - <?php esc_html_e('Chilean Peso', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="CNY">CNY - <?php esc_html_e('Chinese Yuan', 'importify-b2b-supplier-sync'); ?> (¥)</option>
                        <option value="COP">COP - <?php esc_html_e('Colombian Peso', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="KMF">KMF - <?php esc_html_e('Comorian Franc', 'importify-b2b-supplier-sync'); ?> (CF)</option>
                        <option value="CDF">CDF - <?php esc_html_e('Congolese Franc', 'importify-b2b-supplier-sync'); ?> (FC)</option>
                        <option value="CRC">CRC - <?php esc_html_e('Costa Rican Colón', 'importify-b2b-supplier-sync'); ?> (₡)</option>
                        <option value="HRK">HRK - <?php esc_html_e('Croatian Kuna', 'importify-b2b-supplier-sync'); ?> (kn)</option>
                        <option value="CUP">CUP - <?php esc_html_e('Cuban Peso', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="CZK">CZK - <?php esc_html_e('Czech Koruna', 'importify-b2b-supplier-sync'); ?> (Kč)</option>
                        <option value="DKK">DKK - <?php esc_html_e('Danish Krone', 'importify-b2b-supplier-sync'); ?> (kr)</option>
                        <option value="DJF">DJF - <?php esc_html_e('Djiboutian Franc', 'importify-b2b-supplier-sync'); ?> (Fdj)</option>
                        <option value="DOP">DOP - <?php esc_html_e('Dominican Peso', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="EGP">EGP - <?php esc_html_e('Egyptian Pound', 'importify-b2b-supplier-sync'); ?> (E£)</option>
                        <option value="SVC">SVC - <?php esc_html_e('Salvadoran Colón', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="ERN">ERN - <?php esc_html_e('Eritrean Nakfa', 'importify-b2b-supplier-sync'); ?> (Nfk)</option>
                        <option value="SZL">SZL - <?php esc_html_e('Swazi Lilangeni', 'importify-b2b-supplier-sync'); ?> (L)</option>
                        <option value="ETB">ETB - <?php esc_html_e('Ethiopian Birr', 'importify-b2b-supplier-sync'); ?> (Br)</option>
                        <option value="FJD">FJD - <?php esc_html_e('Fijian Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="GMD">GMD - <?php esc_html_e('Gambian Dalasi', 'importify-b2b-supplier-sync'); ?> (D)</option>
                        <option value="GEL">GEL - <?php esc_html_e('Georgian Lari', 'importify-b2b-supplier-sync'); ?> (₾)</option>
                        <option value="GHS">GHS - <?php esc_html_e('Ghanaian Cedi', 'importify-b2b-supplier-sync'); ?> (₵)</option>
                        <option value="GTQ">GTQ - <?php esc_html_e('Guatemalan Quetzal', 'importify-b2b-supplier-sync'); ?> (Q)</option>
                        <option value="GNF">GNF - <?php esc_html_e('Guinean Franc', 'importify-b2b-supplier-sync'); ?> (FG)</option>
                        <option value="GYD">GYD - <?php esc_html_e('Guyanese Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="HTG">HTG - <?php esc_html_e('Haitian Gourde', 'importify-b2b-supplier-sync'); ?> (G)</option>
                        <option value="HNL">HNL - <?php esc_html_e('Honduran Lempira', 'importify-b2b-supplier-sync'); ?> (L)</option>
                        <option value="HKD">HKD - <?php esc_html_e('Hong Kong Dollar', 'importify-b2b-supplier-sync'); ?> (HK$)</option>
                        <option value="HUF">HUF - <?php esc_html_e('Hungarian Forint', 'importify-b2b-supplier-sync'); ?> (Ft)</option>
                        <option value="ISK">ISK - <?php esc_html_e('Icelandic Króna', 'importify-b2b-supplier-sync'); ?> (kr)</option>
                        <option value="INR">INR - <?php esc_html_e('Indian Rupee', 'importify-b2b-supplier-sync'); ?> (₹)</option>
                        <option value="IDR">IDR - <?php esc_html_e('Indonesian Rupiah', 'importify-b2b-supplier-sync'); ?> (Rp)</option>
                        <option value="IRR">IRR - <?php esc_html_e('Iranian Rial', 'importify-b2b-supplier-sync'); ?> (﷼)</option>
                        <option value="IQD">IQD - <?php esc_html_e('Iraqi Dinar', 'importify-b2b-supplier-sync'); ?> (ع.د)</option>
                        <option value="ILS">ILS - <?php esc_html_e('Israeli New Shekel', 'importify-b2b-supplier-sync'); ?> (₪)</option>
                        <option value="JMD">JMD - <?php esc_html_e('Jamaican Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="JPY">JPY - <?php esc_html_e('Japanese Yen', 'importify-b2b-supplier-sync'); ?> (¥)</option>
                        <option value="JOD">JOD - <?php esc_html_e('Jordanian Dinar', 'importify-b2b-supplier-sync'); ?> (د.ا)</option>
                        <option value="KZT">KZT - <?php esc_html_e('Kazakhstani Tenge', 'importify-b2b-supplier-sync'); ?> (₸)</option>
                        <option value="KES">KES - <?php esc_html_e('Kenyan Shilling', 'importify-b2b-supplier-sync'); ?> (KSh)</option>
                        <option value="KPW">KPW - <?php esc_html_e('North Korean Won', 'importify-b2b-supplier-sync'); ?> (₩)</option>
                        <option value="KRW">KRW - <?php esc_html_e('South Korean Won', 'importify-b2b-supplier-sync'); ?> (₩)</option>
                        <option value="KWD">KWD - <?php esc_html_e('Kuwaiti Dinar', 'importify-b2b-supplier-sync'); ?> (د.ك)</option>
                        <option value="KGS">KGS - <?php esc_html_e('Kyrgyzstani Som', 'importify-b2b-supplier-sync'); ?> (с)</option>
                        <option value="LAK">LAK - <?php esc_html_e('Lao Kip', 'importify-b2b-supplier-sync'); ?> (₭)</option>
                        <option value="LBP">LBP - <?php esc_html_e('Lebanese Pound', 'importify-b2b-supplier-sync'); ?> (ل.ل)</option>
                        <option value="LSL">LSL - <?php esc_html_e('Lesotho Loti', 'importify-b2b-supplier-sync'); ?> (L)</option>
                        <option value="LRD">LRD - <?php esc_html_e('Liberian Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="LYD">LYD - <?php esc_html_e('Libyan Dinar', 'importify-b2b-supplier-sync'); ?> (ل.د)</option>
                        <option value="CHF">CHF - <?php esc_html_e('Swiss Franc', 'importify-b2b-supplier-sync'); ?> (Fr)</option>
                        <option value="MGA">MGA - <?php esc_html_e('Malagasy Ariary', 'importify-b2b-supplier-sync'); ?> (Ar)</option>
                        <option value="MWK">MWK - <?php esc_html_e('Malawian Kwacha', 'importify-b2b-supplier-sync'); ?> (MK)</option>
                        <option value="MYR">MYR - <?php esc_html_e('Malaysian Ringgit', 'importify-b2b-supplier-sync'); ?> (RM)</option>
                        <option value="MVR">MVR - <?php esc_html_e('Maldivian Rufiyaa', 'importify-b2b-supplier-sync'); ?> (Rf)</option>
                        <option value="MRU">MRU - <?php esc_html_e('Mauritanian Ouguiya', 'importify-b2b-supplier-sync'); ?> (UM)</option>
                        <option value="MUR">MUR - <?php esc_html_e('Mauritian Rupee', 'importify-b2b-supplier-sync'); ?> (₨)</option>
                        <option value="MXN">MXN - <?php esc_html_e('Mexican Peso', 'importify-b2b-supplier-sync'); ?> (Mex$)</option>
                        <option value="MDL">MDL - <?php esc_html_e('Moldovan Leu', 'importify-b2b-supplier-sync'); ?> (L)</option>
                        <option value="MNT">MNT - <?php esc_html_e('Mongolian Tögrög', 'importify-b2b-supplier-sync'); ?> (₮)</option>
                        <option value="MAD">MAD - <?php esc_html_e('Moroccan Dirham', 'importify-b2b-supplier-sync'); ?> (د.م.)</option>
                        <option value="MZN">MZN - <?php esc_html_e('Mozambican Metical', 'importify-b2b-supplier-sync'); ?> (MT)</option>
                        <option value="MMK">MMK - <?php esc_html_e('Myanmar Kyat', 'importify-b2b-supplier-sync'); ?> (K)</option>
                        <option value="NAD">NAD - <?php esc_html_e('Namibian Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="NPR">NPR - <?php esc_html_e('Nepalese Rupee', 'importify-b2b-supplier-sync'); ?> (रु)</option>
                        <option value="NZD">NZD - <?php esc_html_e('New Zealand Dollar', 'importify-b2b-supplier-sync'); ?> (NZ$)</option>
                        <option value="NIO">NIO - <?php esc_html_e('Nicaraguan Córdoba', 'importify-b2b-supplier-sync'); ?> (C$)</option>
                        <option value="NGN">NGN - <?php esc_html_e('Nigerian Naira', 'importify-b2b-supplier-sync'); ?> (₦)</option>
                        <option value="MKD">MKD - <?php esc_html_e('Macedonian Denar', 'importify-b2b-supplier-sync'); ?> (ден)</option>
                        <option value="NOK">NOK - <?php esc_html_e('Norwegian Krone', 'importify-b2b-supplier-sync'); ?> (kr)</option>
                        <option value="OMR">OMR - <?php esc_html_e('Omani Rial', 'importify-b2b-supplier-sync'); ?> (ر.ع.)</option>
                        <option value="PKR">PKR - <?php esc_html_e('Pakistani Rupee', 'importify-b2b-supplier-sync'); ?> (₨)</option>
                        <option value="PAB">PAB - <?php esc_html_e('Panamanian Balboa', 'importify-b2b-supplier-sync'); ?> (B/.)</option>
                        <option value="PGK">PGK - <?php esc_html_e('Papua New Guinean Kina', 'importify-b2b-supplier-sync'); ?> (K)</option>
                        <option value="PYG">PYG - <?php esc_html_e('Paraguayan Guaraní', 'importify-b2b-supplier-sync'); ?> (₲)</option>
                        <option value="PEN">PEN - <?php esc_html_e('Peruvian Sol', 'importify-b2b-supplier-sync'); ?> (S/)</option>
                        <option value="PHP">PHP - <?php esc_html_e('Philippine Peso', 'importify-b2b-supplier-sync'); ?> (₱)</option>
                        <option value="PLN">PLN - <?php esc_html_e('Polish Złoty', 'importify-b2b-supplier-sync'); ?> (zł)</option>
                        <option value="QAR">QAR - <?php esc_html_e('Qatari Riyal', 'importify-b2b-supplier-sync'); ?> (ر.ق)</option>
                        <option value="RON">RON - <?php esc_html_e('Romanian Leu', 'importify-b2b-supplier-sync'); ?> (lei)</option>
                        <option value="RUB">RUB - <?php esc_html_e('Russian Ruble', 'importify-b2b-supplier-sync'); ?> (₽)</option>
                        <option value="RWF">RWF - <?php esc_html_e('Rwandan Franc', 'importify-b2b-supplier-sync'); ?> (FRw)</option>
                        <option value="WST">WST - <?php esc_html_e('Samoan Tālā', 'importify-b2b-supplier-sync'); ?> (T)</option>
                        <option value="STN">STN - <?php esc_html_e('São Tomé and Príncipe Dobra', 'importify-b2b-supplier-sync'); ?> (Db)</option>
                        <option value="SAR">SAR - <?php esc_html_e('Saudi Riyal', 'importify-b2b-supplier-sync'); ?> (﷼)</option>
                        <option value="RSD">RSD - <?php esc_html_e('Serbian Dinar', 'importify-b2b-supplier-sync'); ?> (дин.)</option>
                        <option value="SCR">SCR - <?php esc_html_e('Seychellois Rupee', 'importify-b2b-supplier-sync'); ?> (₨)</option>
                        <option value="SLL">SLL - <?php esc_html_e('Sierra Leonean Leone', 'importify-b2b-supplier-sync'); ?> (Le)</option>
                        <option value="SGD">SGD - <?php esc_html_e('Singapore Dollar', 'importify-b2b-supplier-sync'); ?> (S$)</option>
                        <option value="SBD">SBD - <?php esc_html_e('Solomon Islands Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="SOS">SOS - <?php esc_html_e('Somali Shilling', 'importify-b2b-supplier-sync'); ?> (Sh)</option>
                        <option value="ZAR">ZAR - <?php esc_html_e('South African Rand', 'importify-b2b-supplier-sync'); ?> (R)</option>
                        <option value="SSP">SSP - <?php esc_html_e('South Sudanese Pound', 'importify-b2b-supplier-sync'); ?> (£)</option>
                        <option value="LKR">LKR - <?php esc_html_e('Sri Lankan Rupee', 'importify-b2b-supplier-sync'); ?> (Rs)</option>
                        <option value="SDG">SDG - <?php esc_html_e('Sudanese Pound', 'importify-b2b-supplier-sync'); ?> (ج.س.)</option>
                        <option value="SRD">SRD - <?php esc_html_e('Surinamese Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="SEK">SEK - <?php esc_html_e('Swedish Krona', 'importify-b2b-supplier-sync'); ?> (kr)</option>
                        <option value="SYP">SYP - <?php esc_html_e('Syrian Pound', 'importify-b2b-supplier-sync'); ?> (£S)</option>
                        <option value="TWD">TWD - <?php esc_html_e('New Taiwan Dollar', 'importify-b2b-supplier-sync'); ?> (NT$)</option>
                        <option value="TJS">TJS - <?php esc_html_e('Tajikistani Somoni', 'importify-b2b-supplier-sync'); ?> (ЅМ)</option>
                        <option value="TZS">TZS - <?php esc_html_e('Tanzanian Shilling', 'importify-b2b-supplier-sync'); ?> (TSh)</option>
                        <option value="THB">THB - <?php esc_html_e('Thai Baht', 'importify-b2b-supplier-sync'); ?> (฿)</option>
                        <option value="TOP">TOP - <?php esc_html_e('Tongan Paʻanga', 'importify-b2b-supplier-sync'); ?> (T$)</option>
                        <option value="TTD">TTD - <?php esc_html_e('Trinidad and Tobago Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="TND">TND - <?php esc_html_e('Tunisian Dinar', 'importify-b2b-supplier-sync'); ?> (د.ت)</option>
                        <option value="TRY">TRY - <?php esc_html_e('Turkish Lira', 'importify-b2b-supplier-sync'); ?> (₺)</option>
                        <option value="TMT">TMT - <?php esc_html_e('Turkmenistani Manat', 'importify-b2b-supplier-sync'); ?> (m)</option>
                        <option value="UGX">UGX - <?php esc_html_e('Ugandan Shilling', 'importify-b2b-supplier-sync'); ?> (USh)</option>
                        <option value="UAH">UAH - <?php esc_html_e('Ukrainian Hryvnia', 'importify-b2b-supplier-sync'); ?> (₴)</option>
                        <option value="AED">AED - <?php esc_html_e('United Arab Emirates Dirham', 'importify-b2b-supplier-sync'); ?> (د.إ)</option>
                        <option value="GBP">GBP - <?php esc_html_e('British Pound', 'importify-b2b-supplier-sync'); ?> (£)</option>
                        <option value="UYU">UYU - <?php esc_html_e('Uruguayan Peso', 'importify-b2b-supplier-sync'); ?> ($)</option>
                        <option value="UZS">UZS - <?php esc_html_e('Uzbekistani Som', 'importify-b2b-supplier-sync'); ?> (сўм)</option>
                        <option value="VUV">VUV - <?php esc_html_e('Vanuatu Vatu', 'importify-b2b-supplier-sync'); ?> (VT)</option>
                        <option value="VES">VES - <?php esc_html_e('Venezuelan Bolívar', 'importify-b2b-supplier-sync'); ?> (Bs.)</option>
                        <option value="VND">VND - <?php esc_html_e('Vietnamese Đồng', 'importify-b2b-supplier-sync'); ?> (₫)</option>
                        <option value="YER">YER - <?php esc_html_e('Yemeni Rial', 'importify-b2b-supplier-sync'); ?> (﷼)</option>
                        <option value="ZMW">ZMW - <?php esc_html_e('Zambian Kwacha', 'importify-b2b-supplier-sync'); ?> (ZK)</option>
                        <option value="ZWL">ZWL - <?php esc_html_e('Zimbabwean Dollar', 'importify-b2b-supplier-sync'); ?> ($)</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500"><?php esc_html_e('Select the currency your WooCommerce store uses for pricing', 'importify-b2b-supplier-sync'); ?></p>
                    
                    <?php if (Importify_Supplier_Settings::get('currency')) : ?>
                        <div class="mt-2 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <i class="fas fa-check-circle mr-1"></i> 
                            <?php esc_html_e('Current setting:', 'importify-b2b-supplier-sync'); ?> <?php echo esc_html(Importify_Supplier_Settings::get('currency')); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center space-x-3">
                    <button class="inline-flex items-center px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition duration-150 ease-in-out shadow-sm" id="save-currency-btn">
                        <i class="fas fa-save mr-2"></i> <?php esc_html_e('Save Currency', 'importify-b2b-supplier-sync'); ?>
                    </button>
                    <span id="currency-message" class="text-sm text-gray-500 hidden"></span>
                </div>
            </div>
            
            <?php endif; ?>
            
        </div>
        
    </div>
</div>
