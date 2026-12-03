<?php
if (!defined('ABSPATH')) exit;

class NONW_Render_Fields
{

    public static function text($args)
    {
        $opt = getNewOrderNotificationSettings();
        $value = $opt[$args['label_for']] ?? '';
        echo "<input id='" . esc_attr($args['label_for']) . "' type='text' name='nonw_settings[" . esc_attr($args['label_for']) . "]' value='" . esc_attr($value) . "' class='regular-text'>";
    }

    public static function number($args)
    {
        $opt = getNewOrderNotificationSettings();
        $value = $opt[$args['label_for']] ?? '';

        $min = $args['min'] ?? 1;
        $max = $args['max'] ?? '';

        echo "<input id='" . esc_attr($args['label_for']) . "' type='number' min='" . esc_attr($min) . "' max='" . esc_attr($max) . "'
               name='nonw_settings[" . esc_attr($args['label_for']) . "]'
               value='" . esc_attr($value) . "' 
               class='small-text'>";
    }

    public static function multi_checkbox_statuses()
    {
        $opt = getNewOrderNotificationSettings();
        $selected = $opt['statuses'] ?? [];

        foreach (wc_get_order_statuses() as $key => $label) {
            $checked = in_array($key, $selected) ? 'checked' : '';
            echo "<label><input type='checkbox' name='nonw_settings[statuses][]' value='" . esc_attr($key) . "' {$checked}> " . esc_html($label) . "</label><br>";
        }
    }

    public static function multi_select_roles()
    {
        $opt = getNewOrderNotificationSettings();
        $selected = $opt['roles'] ?? [];
        $roles = wp_roles()->roles;

        echo "<select aria-label='" . esc_attr__('Allowed User Roles', 'new-order-notification-for-woocommerce') . "' multiple name='nonw_settings[roles][]' style='height:140px;width:280px;'>";
        foreach ($roles as $key => $role) {
            $sel = in_array($key, $selected) ? 'selected' : '';
            echo "<option value='" . esc_attr($key) . "' {$sel}>" . esc_html($role['name']) . "</option>";
        }
        echo "</select>";
    }

    public static function multi_select_products()
    {
        $opt = getNewOrderNotificationSettings();
        $selected = $opt['product_ids'] ?? [];

        echo "<input id='nonw-product-ids' aria-label='" . esc_attr__('Product or variation IDs', 'new-order-notification-for-woocommerce') . "' type='text' name='nonw_settings[product_ids]' value='" . esc_attr(implode(', ', $selected)) . "' class='regular-text' aria-describedby='nonw-product-help'>";
        echo '<p id="nonw-product-help" class="description">' . esc_html__('Product or variation IDs, separated by commas. Leave empty to include all products.', 'new-order-notification-for-woocommerce') . '</p>';
    }
}
