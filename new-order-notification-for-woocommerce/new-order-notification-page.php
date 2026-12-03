<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('woocommerce_new_order', 'detect_new_order_on_checkout_v2', 10, 2);
add_action('woocommerce_checkout_order_created', 'detect_new_order_on_checkout_v2');
add_action('woocommerce_store_api_checkout_order_created', 'detect_new_order_on_checkout_v2');

function detect_new_order_on_checkout_v2($orderOrId, $maybeOrder = null)
{
    $order = $orderOrId instanceof WC_Order ? $orderOrId : ($maybeOrder instanceof WC_Order ? $maybeOrder : wc_get_order($orderOrId));
    if ($order instanceof WC_Order && $order->get_type() === 'shop_order') {
        update_option('_order_id_for_new_order_notification', $order->get_id(), false);
    }
}

function getNewOrderNotificationSettings()
{
    $stored = get_option(NONW_Settings::OPTION, []);
    $stored = is_array($stored) ? $stored : [];
    if (!$stored) {
        $stored = get_option('_non_v2_alert_options', []);
        $stored = is_array($stored) ? $stored : [];
    }
    if (isset($stored['user_roles']) && !isset($stored['roles'])) {
        $stored['roles'] = $stored['user_roles'];
    }
    // Merge only while reading; form saves must preserve explicitly empty lists.
    $settings = NONW_Settings::sanitize(wp_parse_args($stored, NONW_Settings::defaults()));
    $settings['user_roles'] = $settings['roles'];
    if (!isset($settings['show_order_statuses'])) {
        $settings['show_order_statuses'] = $settings['statuses'];
    }
    if (!$settings['mp3_url']) {
        $settings['mp3_url'] = plugins_url('assets/order-music.mp3', __FILE__);
    }
    return $settings;
}

function nonw_user_can_access()
{
    if (!function_exists('wc_get_orders') || !current_user_can('edit_shop_orders')) {
        return false;
    }
    // Administrators must retain access when a role selection is cleared.
    if (current_user_can('manage_options')) {
        return true;
    }
    $settings = getNewOrderNotificationSettings();
    return (bool) array_intersect($settings['roles'], (array) wp_get_current_user()->roles);
}

function nonw_check_ajax_access()
{
    check_ajax_referer('noneni_action', 'security');
    if (!nonw_user_can_access()) {
        wp_send_json_error(['message' => __('You are not allowed to access orders.', 'new-order-notification-for-woocommerce')], 403);
    }
}

function nonw_order_from_request()
{
    $id = isset($_POST['orderId']) && is_scalar($_POST['orderId']) ? absint($_POST['orderId']) : 0;
    $order = $id ? wc_get_order($id) : false;
    if (!$order instanceof WC_Order || $order->get_type() !== 'shop_order' || $order->get_status() === 'trash') {
        wp_send_json_error(['message' => __('Order not found.', 'new-order-notification-for-woocommerce')], 404);
    }
    if (!current_user_can('edit_shop_order', $id)) {
        wp_send_json_error(['message' => __('You are not allowed to access this order.', 'new-order-notification-for-woocommerce')], 403);
    }
    return $order;
}

function getRecentOrderTable($settings)
{
    if (!nonw_user_can_access()) {
        return '';
    }
    $orders = empty($settings['show_order_statuses']) ? [] : wc_get_orders([
        'limit' => $settings['show_order_num'], 'orderby' => 'date', 'order' => 'DESC',
        'status' => $settings['show_order_statuses'], 'type' => 'shop_order',
    ]);
    $content = "<table id='customers-new-order-notification'><thead><tr>";
    foreach ([__('Order ID', 'new-order-notification-for-woocommerce'), __('Date', 'new-order-notification-for-woocommerce'),
        __('Status', 'new-order-notification-for-woocommerce'), __('Preview/Edit', 'new-order-notification-for-woocommerce')] as $heading) {
        $content .= '<th scope="col">' . esc_html($heading) . '</th>';
    }
    $content .= '</tr></thead><tbody>';
    $statuses = wc_get_order_statuses();
    $dateFormat = get_option('date_format') . ' - ' . get_option('time_format');
    foreach ($orders as $order) {
        $id = $order->get_id();
        if (!current_user_can('edit_shop_order', $id)) {
            continue;
        }
        $date = $order->get_date_created();
        $content .= '<tr><td>' . esc_html($order->get_order_number()) . '</td><td>' . esc_html($date ? $date->date($dateFormat) : '') . '</td>';
        $content .= '<td id="non-status-' . esc_attr($id) . '">' . esc_html($statuses['wc-' . $order->get_status()] ?? $order->get_status()) . '</td>';
        $content .= '<td><button class="button nonw-preview" type="button" data-order-id="' . esc_attr($id) . '"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__('Preview order', 'new-order-notification-for-woocommerce') . '</span></button> ';
        $content .= '<a href="' . esc_url($order->get_edit_order_url()) . '" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__('Open order in a new tab', 'new-order-notification-for-woocommerce') . '</span></a></td></tr>';
    }
    return $content . '</tbody></table>';
}

function showOrderEditPopup($orderId)
{
    $order = wc_get_order($orderId);
    if (!$order instanceof WC_Order) {
        return;
    }
    echo '<div id="popupEditModal" class="popupEditModal" role="dialog" aria-modal="true" aria-labelledby="nonw-preview-title"><div class="popupEditContent">';
    echo '<button type="button" class="button nonw-preview-close">' . esc_html__('Close order preview', 'new-order-notification-for-woocommerce') . '</button>';
    echo '<h2 id="nonw-preview-title">' . esc_html__('Order', 'new-order-notification-for-woocommerce') . ' #' . esc_html($order->get_order_number()) . '</h2>';
    foreach ([
        __('Billing Details', 'new-order-notification-for-woocommerce') => $order->get_formatted_billing_address(),
        __('Shipping Details', 'new-order-notification-for-woocommerce') => $order->get_formatted_shipping_address(),
        __('Email', 'new-order-notification-for-woocommerce') => esc_html($order->get_billing_email()),
        __('Phone', 'new-order-notification-for-woocommerce') => esc_html($order->get_billing_phone()),
        __('Customer Note', 'new-order-notification-for-woocommerce') => esc_html($order->get_customer_note()),
        __('Payment Details', 'new-order-notification-for-woocommerce') => esc_html($order->get_payment_method_title()) . ' ' . wp_kses_post($order->get_formatted_order_total()),
    ] as $heading => $value) {
        echo '<h3>' . esc_html($heading) . '</h3><div>' . wp_kses_post($value) . '</div>';
    }
    echo '<table id="popup-new-order-notification"><thead><tr><th scope="col">' . esc_html__('Product', 'new-order-notification-for-woocommerce') . '</th><th scope="col">' . esc_html__('Quantity', 'new-order-notification-for-woocommerce') . '</th><th scope="col">' . esc_html__('Total', 'new-order-notification-for-woocommerce') . '</th></tr></thead><tbody>';
    foreach ($order->get_items() as $item) {
        echo '<tr><td>' . esc_html($item->get_name()) . '</td><td>' . esc_html($item->get_quantity()) . '</td><td>' . wp_kses_post(wc_price($item->get_total(), ['currency' => $order->get_currency()])) . '</td></tr>';
    }
    echo '</tbody></table><input id="popupOrderId" type="hidden" value="' . esc_attr($orderId) . '">';
    echo '<p><label for="popupStatus">' . esc_html__('Change Order Status', 'new-order-notification-for-woocommerce') . '</label> <select id="popupStatus">';
    foreach (wc_get_order_statuses() as $key => $label) {
        echo '<option value="' . esc_attr($key) . '"' . selected($key, 'wc-' . $order->get_status(), false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select> <button type="button" class="button nonw-update-status">' . esc_html__('Update', 'new-order-notification-for-woocommerce') . '</button></p><p class="nonw-preview-error" role="alert"></p></div></div>';
}

add_action('wp_ajax_show_order_edit_popup_action', 'show_order_edit_popup_action');
function show_order_edit_popup_action()
{
    nonw_check_ajax_access();
    $order = nonw_order_from_request();
    ob_start();
    showOrderEditPopup($order->get_id());
    wp_send_json_success(['html' => ob_get_clean()]);
}

add_action('wp_ajax_order_edit_status_action', 'order_edit_status_action');
function order_edit_status_action()
{
    nonw_check_ajax_access();
    $order = nonw_order_from_request();
    $status = isset($_POST['status']) && is_string($_POST['status']) ? sanitize_key(wp_unslash($_POST['status'])) : '';
    $statuses = wc_get_order_statuses();
    if (!isset($statuses[$status])) {
        wp_send_json_error(['message' => __('Invalid order status.', 'new-order-notification-for-woocommerce')], 400);
    }
    try {
        if (!$order->update_status(substr($status, 3), '', true)) {
            wp_send_json_error(['message' => __('Could not update the order.', 'new-order-notification-for-woocommerce')], 500);
        }
    } catch (Exception $error) {
        wp_send_json_error(['message' => __('Could not update the order.', 'new-order-notification-for-woocommerce')], 500);
    }
    wp_send_json_success(['status' => $statuses['wc-' . $order->get_status()] ?? $order->get_status()]);
}

add_action('wp_ajax_re_render_recent_order_table', 're_render_recent_order_table');
function re_render_recent_order_table()
{
    nonw_check_ajax_access();
    wp_send_json_success(['html' => getRecentOrderTable(getNewOrderNotificationSettings())]);
}

function checkNewOrder($settings)
{
    $id = absint(get_option('_order_id_for_new_order_notification'));
    if (!$id || $id === absint(get_option('_nonw_acknowledged_order_id'))) {
        return false;
    }
    $order = wc_get_order($id);
    if (!$order instanceof WC_Order || $order->get_type() !== 'shop_order' || $order->get_status() === 'trash'
        || !current_user_can('edit_shop_order', $id)
        || !in_array('wc-' . $order->get_status(), $settings['statuses'], true)) {
        return false;
    }
    $matches = empty($settings['product_ids']);
    if (!$matches) {
        foreach ($order->get_items() as $item) {
            if (in_array($item->get_product_id(), $settings['product_ids'], true)
                || in_array($item->get_variation_id(), $settings['product_ids'], true)) {
                $matches = true;
                break;
            }
        }
    }
    if (!$matches) {
        return false;
    }
    // Polling is read-only: a dropped response must not consume the notification.
    return [
        'id' => $id, 'number' => (string) $order->get_order_number(),
        'url' => $order->get_edit_order_url(), 'sound' => $settings['mp3_url'],
        'header' => $settings['order_header'], 'text' => $settings['order_text'], 'confirm' => $settings['confirm'],
        'ack_nonce' => wp_create_nonce('nonw_ack_' . $id),
    ];
}

add_action('wp_ajax_detect_new_order', 'detect_new_order');
function detect_new_order()
{
    nonw_check_ajax_access();
    wp_send_json_success(['order' => checkNewOrder(getNewOrderNotificationSettings())]);
}

add_action('wp_ajax_nonw_acknowledge', 'nonw_acknowledge');
function nonw_acknowledge()
{
    nonw_check_ajax_access();
    $id = isset($_POST['orderId']) && is_scalar($_POST['orderId']) ? absint($_POST['orderId']) : 0;
    check_ajax_referer('nonw_ack_' . $id, 'ack_nonce');
    if (!$id || !current_user_can('edit_shop_order', $id)) {
        wp_send_json_error(['message' => __('Invalid notification.', 'new-order-notification-for-woocommerce')], 403);
    }
    // Acknowledging an older popup must not consume a newer order.
    if ($id === absint(get_option('_order_id_for_new_order_notification'))) {
        if (!update_option('_nonw_acknowledged_order_id', $id, false)
            && absint(get_option('_nonw_acknowledged_order_id')) !== $id) {
            wp_send_json_error(['message' => __('Could not acknowledge the alert.', 'new-order-notification-for-woocommerce')], 500);
        }
    }
    wp_send_json_success();
}

function new_order_notification_V2()
{
    if (!nonw_user_can_access()) {
        wp_die(esc_html__('You are not allowed to access orders.', 'new-order-notification-for-woocommerce'));
    }
    echo '<div class="wrap nonw-screen"><h1>' . esc_html__('New Order Notification for WooCommerce', 'new-order-notification-for-woocommerce') . '</h1>';
    echo '<div id="newOrderDetectDiv"><p id="activateNewOrderDetectText" role="status">' . esc_html__('Activate new order alerts to begin.', 'new-order-notification-for-woocommerce') . '</p>';
    echo '<button id="activateNewOrderDetect" type="button" class="button button-primary">' . esc_html__('Activate new order alerts', 'new-order-notification-for-woocommerce') . '</button></div>';
    echo getRecentOrderTable(getNewOrderNotificationSettings());
    echo '</div>';
}
