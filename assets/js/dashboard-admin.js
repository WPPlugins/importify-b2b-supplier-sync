/* Dashboard page scripts extracted from admin/dashboard.php */
jQuery(document).ready(function($) {
    $('.copy-btn').on('click', function() {
        var targetId = $(this).data('target');
        var input = document.getElementById(targetId);
        if (!input) {
            return;
        }
        input.select();
        document.execCommand('copy');

        var originalHtml = $(this).html();
        $(this).html('<i class="fas fa-check"></i> Copied!');
        setTimeout(() => {
            $(this).html(originalHtml);
        }, 2000);
    });
});
