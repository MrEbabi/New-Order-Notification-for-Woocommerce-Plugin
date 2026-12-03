<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', 'new_order_notification');
function new_order_notification()
{
    if (!nonw_user_can_access()) {
        return;
    }
    add_menu_page('New Order Notification', 'New Order Notification', 'edit_shop_orders',
        'new_order_notification', 'new_order_notification_V2', 'dashicons-warning', 54);
    add_submenu_page('new_order_notification', 'Support', 'Support', 'edit_shop_orders',
        'new_order_notification_support', 'new_order_notification_support');
}
