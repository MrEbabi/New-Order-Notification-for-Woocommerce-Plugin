<?php
if (!defined('ABSPATH')) exit;

class NONW_Settings_Page
{
    private static $hook_suffix = '';

    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'scripts']);
    }

    public static function menu()
    {
        self::$hook_suffix = add_submenu_page(
            'new_order_notification',
            'Settings',
            'Settings',
            'manage_options',
            'new_order_notification_settings',
            [__CLASS__, 'render']
        );
    }

    public static function scripts($hook_suffix)
    {
        if (!$hook_suffix || self::$hook_suffix !== $hook_suffix) {
            return;
        }

        wp_enqueue_script('jquery');
        wp_add_inline_script('jquery', "
            jQuery(function($){
                $('.nonw-tab-link').on('click', function(e){
                    e.preventDefault();
                    let tab = $(this).data('tab');
                    $('.nonw-tab-content').hide();
                    $('#'+tab).show();
                    $('.nonw-tab-link').removeClass('nav-tab-active');
                    $(this).addClass('nav-tab-active');
                });
                $('.nonw-tab-link:first').click();
            });
        ");
    }

    public static function render()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to change settings.', 'new-order-notification-for-woocommerce'));
        }
        ?>
        <div class="wrap">
            <h1>New Order Notification – Settings</h1>

            <h2 class="nav-tab-wrapper">
                <a href="#" class="nav-tab nonw-tab-link" data-tab="tab-general">General</a>
                <a href="#" class="nav-tab nonw-tab-link" data-tab="tab-notifications">Notifications</a>
                <a href="#" class="nav-tab nonw-tab-link" data-tab="tab-filters">Filters</a>
                <a href="#" class="nav-tab nonw-tab-link" data-tab="tab-preview">Preview</a>
            </h2>

            <form action="options.php" method="post">
                <?php settings_fields('nonw_settings_group'); ?>

                <div id="tab-general" class="nonw-tab-content">
                    <?php do_settings_sections('nonw_settings_general'); ?>
                </div>
                <div id="tab-notifications" class="nonw-tab-content">
                    <?php do_settings_sections('nonw_settings_notifications'); ?>
                </div>
                <div id="tab-filters" class="nonw-tab-content">
                    <?php do_settings_sections('nonw_settings_filters'); ?>
                </div>

                <div id="tab-preview" class="nonw-tab-content">
                    <h2>Popup Preview</h2>
                    <button id="nonw-preview-settings" type="button" class="button button-primary">Show Preview</button>
                </div>

                <?php submit_button('Save Settings'); ?>
                <button type="button" id="nonw-defaults" class="button">Apply Default Settings</button>

            </form>
        </div>

        <script>
            jQuery(function ($) {
                $('#nonw-defaults').on('click', function () {
                    if (!confirm("Apply default settings?")) return;

                    $.post(ajaxurl, {
                        action: 'nonw_apply_defaults',
                        nonce: '<?php echo esc_js(wp_create_nonce("nonw_defaults_nonce")); ?>'
                    }, function (response) {
                        if (response && response.success) location.reload();
                        else window.alert('Could not reset settings. Please reload and try again.');
                    }).fail(function () { window.alert('Could not reset settings. Please reload and try again.'); });
                });
                $('#nonw-preview-settings').on('click', function () {
                    var trigger = this;
                    $('#nonw-settings-preview').remove();
                    var modal = $('<div id="nonw-settings-preview" class="nonw-alert" role="dialog" aria-modal="true" aria-labelledby="nonw-settings-preview-title"></div>');
                    var card = $('<div class="nonw-alert-card"></div>').appendTo(modal);
                    $('<h2 id="nonw-settings-preview-title"></h2>').text($('[name="nonw_settings[order_header]"]').val()).appendTo(card);
                    $('<p></p>').text($('[name="nonw_settings[order_text]"]').val() + ' #123').appendTo(card);
                    var close = $('<button type="button" class="button button-primary"></button>').text($('[name="nonw_settings[confirm]"]').val() || 'OK').appendTo(card);
                    close.on('click', function () { modal.remove(); trigger.focus(); });
                    modal.on('keydown', function (event) {
                        if (event.key === 'Escape') close.click();
                        if (event.key === 'Tab') { event.preventDefault(); close.trigger('focus'); }
                    });
                    $(document.body).append(modal);
                    close.trigger('focus');
                });
            });
        </script>

        <?php
    }
}
