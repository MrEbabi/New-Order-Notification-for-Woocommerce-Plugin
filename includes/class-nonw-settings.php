<?php
if (!defined('ABSPATH')) exit;

class NONW_Settings
{

    const OPTION = 'nonw_settings';

    public static function init()
    {
        add_action('admin_init', [__CLASS__, 'register']);
    }

    public static function register()
    {
        if (!function_exists('wc_get_order_statuses')) {
            return;
        }

        register_setting(
            'nonw_settings_group',
            self::OPTION,
            [
                'default' => self::defaults(),
                'sanitize_callback' => [__CLASS__, 'sanitize']
            ]
        );

        add_settings_section('nonw_general', 'General Settings', null, 'nonw_settings_general');

        add_settings_field(
            'refresh_time',
            'Refresh Time',
            ['NONW_Render_Fields', 'number'],
            'nonw_settings_general',
            'nonw_general',
            ['label_for' => 'refresh_time']
        );

        add_settings_field(
            'mp3_url',
            'Alert Sound (MP3 URL)',
            ['NONW_Render_Fields', 'text'],
            'nonw_settings_general',
            'nonw_general',
            ['label_for' => 'mp3_url']
        );

        add_settings_field(
            'order_header',
            'Popup Header',
            ['NONW_Render_Fields', 'text'],
            'nonw_settings_general',
            'nonw_general',
            ['label_for' => 'order_header']
        );

        add_settings_field(
            'order_text',
            'Popup Text Before Order ID',
            ['NONW_Render_Fields', 'text'],
            'nonw_settings_general',
            'nonw_general',
            ['label_for' => 'order_text']
        );

        add_settings_field(
            'confirm',
            'Confirmation Button Text',
            ['NONW_Render_Fields', 'text'],
            'nonw_settings_general',
            'nonw_general',
            ['label_for' => 'confirm']
        );

        add_settings_section('nonw_notifications', 'Notification Rules', null, 'nonw_settings_notifications');

        add_settings_field(
            'statuses',
            'Order Statuses',
            ['NONW_Render_Fields', 'multi_checkbox_statuses'],
            'nonw_settings_notifications',
            'nonw_notifications'
        );

        add_settings_field(
            'roles',
            'Allowed User Roles',
            ['NONW_Render_Fields', 'multi_select_roles'],
            'nonw_settings_notifications',
            'nonw_notifications'
        );

        add_settings_field(
            'show_order_num',
            'Orders to Display',
            ['NONW_Render_Fields', 'number'],
            'nonw_settings_notifications',
            'nonw_notifications',
            ['label_for' => 'show_order_num', 'min' => 1, 'max' => 200]
        );

        add_settings_section('nonw_filters', 'Product Filters', null, 'nonw_settings_filters');

        add_settings_field(
            'product_ids',
            'Filter by Product IDs',
            ['NONW_Render_Fields', 'multi_select_products'],
            'nonw_settings_filters',
            'nonw_filters'
        );

    }

    public static function defaults()
    {
        return [
            'refresh_time' => 30,
            'mp3_url' => '',
            'order_header' => 'Order Notification - New Order',
            'order_text' => 'Check Order Details:',
            'confirm' => 'ACKNOWLEDGE THIS NOTIFICATION',
            'statuses' => function_exists('wc_get_order_statuses') ? array_keys(wc_get_order_statuses()) : [],
            'roles' => ['administrator', 'shop_manager'],
            // An empty filter means all products, including products added later.
            'product_ids' => [],
            'show_order_num' => 20
        ];
    }

    public static function sanitize($input)
    {
        $input = is_array($input) ? $input : [];
        $defaults = self::defaults();
        $output = $defaults;
        foreach (['order_header', 'order_text', 'confirm'] as $key) {
            $output[$key] = isset($input[$key]) && is_scalar($input[$key])
                ? sanitize_text_field($input[$key]) : $defaults[$key];
        }
        $output['mp3_url'] = isset($input['mp3_url']) && is_string($input['mp3_url'])
            ? esc_url_raw($input['mp3_url'], ['http', 'https']) : '';
        $output['refresh_time'] = max(1, min(3600, (int) ($input['refresh_time'] ?? 30)));
        $output['show_order_num'] = max(1, min(200, (int) ($input['show_order_num'] ?? 20)));
        $output['statuses'] = array_values(array_intersect(
            array_filter((array) ($input['statuses'] ?? []), 'is_string'), $defaults['statuses']
        ));
        $output['roles'] = array_values(array_intersect(
            array_filter((array) ($input['roles'] ?? []), 'is_string'), array_keys(wp_roles()->roles)
        ));
        $ids = $input['product_ids'] ?? [];
        $ids = is_string($ids) ? preg_split('/[\s,]+/', $ids, -1, PREG_SPLIT_NO_EMPTY) : (array) $ids;
        $output['product_ids'] = array_values(array_unique(array_filter(array_map(
            'absint', array_filter($ids, 'is_scalar')
        ))));
        // Retain the old independent table filter when it exists.
        if (isset($input['show_order_statuses'])) {
            $output['show_order_statuses'] = array_values(array_intersect(
                array_filter((array) $input['show_order_statuses'], 'is_string'), $defaults['statuses']
            ));
        }
        return $output;
    }
}
