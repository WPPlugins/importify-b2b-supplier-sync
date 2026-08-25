<?php
/**
 * Utility: Fix Supplier ID Option (convert numeric to UUID)
 *
 * Usage: Visit /wp-admin/tools.php?page=importify-fix-supplier-id after uploading this file.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', function() {
    add_management_page(
        'Fix Importify B2B Supplier Sync ID',
        'Fix Importify B2B Supplier Sync ID',
        'manage_options',
        'importify-fix-supplier-id',
        function() {
            $fixed = false;
            $error = '';
            if (isset($_POST['fix_supplier_id'])) {
                $supplier_id = get_option('importify_supplier_id');
                $api_url = get_option('importify_supplier_api_url', 'http://importify.co.za/api');
                $api_token = get_option('importify_supplier_api_token', '');
                if ($supplier_id && $api_token) {
                    // Only fix if supplier_id is numeric
                    if (is_numeric($supplier_id)) {
                        // Call backend to get correct UUID for this account
                        $verify_url = trailingslashit($api_url) . 'auth/verify-token/';
                        $response = wp_remote_post($verify_url, array(
                            'headers' => array('Content-Type' => 'application/json'),
                            'body' => json_encode(array('token' => $api_token)),
                            'timeout' => 15
                        ));
                        if (!is_wp_error($response)) {
                            $body = json_decode(wp_remote_retrieve_body($response), true);
                            if (!empty($body['supplier']['id'])) {
                                update_option('importify_supplier_id', $body['supplier']['id']);
                                $fixed = true;
                            } else {
                                $error = 'Could not find supplier UUID in backend response.';
                            }
                        } else {
                            $error = 'Failed to contact backend: ' . $response->get_error_message();
                        }
                    } else {
                        $error = 'Supplier ID is already a UUID.';
                    }
                } else {
                    $error = 'Supplier ID or API token not set.';
                }
            }
            ?>
            <div class="wrap">
                <h1>Fix Importify B2B Supplier Sync ID</h1>
                <?php if ($fixed): ?>
                    <div class="notice notice-success"><p>Supplier ID updated to UUID successfully!</p></div>
                <?php elseif ($error): ?>
                    <div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div>
                <?php endif; ?>
                <form method="post">
                    <?php wp_nonce_field('importify_fix_supplier_id'); ?>
                    <p>This tool will check if your Importify B2B Supplier Sync ID is numeric and, if so, update it to the correct UUID from your Importify Server.</p>
                    <p><input type="submit" class="button button-primary" name="fix_supplier_id" value="Fix Supplier ID"></p>
                </form>
            </div>
            <?php
        }
    );
});
