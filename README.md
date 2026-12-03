# New Order Notification for WooCommerce

New Order Notification for WooCommerce displays a popup and plays a sound when a new order arrives. Keep the **New Order** page open in the WordPress admin to receive alerts and manage recent orders.

[WordPress.org plugin page](https://wordpress.org/plugins/new-order-notification-for-woocommerce/)

## Installation

1. Install the plugin from **Plugins → Add New** in WordPress, or copy the `new-order-notification-for-woocommerce` folder from this repository into `wp-content/plugins/`.
2. Activate the plugin in the WordPress admin.
3. Open **New Order** and activate notifications. Use the plugin settings to choose the order statuses, product or variation IDs, polling interval, popup text, and alert sound.

## What changed in 2.1.4

- Notifications work when the product filter is empty. You can also filter by a comma-separated list of product or variation IDs.
- Order checks retry after connection errors and timeouts. The page explains when checks stop because the session expired or access was denied.
- The popup stays open until you acknowledge the alert, and a failed refresh leaves the existing order table visible.
- Order edit links support WooCommerce High-Performance Order Storage (HPOS). This release also improves popup keyboard focus, the mobile layout, and audio fallback.

[Full changelog](new-order-notification-for-woocommerce/README.txt)

## License

GPL-2.0
