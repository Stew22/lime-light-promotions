<?php
/**
 * Plugin Name: Lime Light Promotions
 * Description: Advanced WooCommerce promotions and coupon management with analytics, abandoned cart recovery, AI-powered recommendations, and a modern admin dashboard.
 * Version:     1.2.4
 * Author:      Domonique Dantu
 * Text Domain: lime-light-promotions
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * WC tested up to: 8.5
 */

defined( 'ABSPATH' ) || exit;

// Plugin constants
define( 'LLP_VERSION',     '1.2.4' );
define( 'LLP_PLUGIN_FILE', __FILE__ );
define( 'LLP_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'LLP_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'LLP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Autoload all includes
$includes = [
    'includes/class-llp-logger.php',
    'includes/class-llp-activator.php',
    'includes/class-llp-deactivator.php',
    'includes/class-llp-promotion.php',
    'includes/class-llp-coupon-manager.php',
    'includes/class-llp-analytics.php',
    'includes/class-llp-abandoned-cart.php',
    'includes/class-llp-email-manager.php',
    'includes/class-llp-recommendations.php',
    'includes/class-llp-shortcodes.php',
    'admin/class-llp-admin.php',
    'public/class-llp-public.php',
];

foreach ( $includes as $file ) {
    $path = LLP_PLUGIN_DIR . $file;
    if ( file_exists( $path ) ) {
        require_once $path;
    }
}

// Activation / deactivation hooks
register_activation_hook( __FILE__, [ 'LLP_Activator', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'LLP_Deactivator', 'deactivate' ] );

/**
 * Bootstrap the plugin after all plugins are loaded.
 */
function llp_init() {
    // Abort if WooCommerce is not active
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-error"><p><strong>Lime Light Promotions</strong> requires WooCommerce to be installed and active.</p></div>';
        });
        return;
    }

    // Run DB migrations if schema version changed
    LLP_Activator::maybe_upgrade();

    // Core services
    LLP_Logger::get_instance();
    LLP_Promotion::get_instance();
    LLP_Coupon_Manager::get_instance();
    LLP_Analytics::get_instance();
    LLP_Abandoned_Cart::get_instance();
    LLP_Email_Manager::get_instance();
    LLP_Recommendations::get_instance();
    LLP_Shortcodes::get_instance();

    // Admin panel
    if ( is_admin() ) {
        LLP_Admin::get_instance();
    }

    // Public-facing
    LLP_Public::get_instance();

    // Schedule cron jobs if not already scheduled
    if ( ! wp_next_scheduled( 'llp_daily_cron' ) ) {
        wp_schedule_event( time(), 'daily', 'llp_daily_cron' );
    }
    if ( ! wp_next_scheduled( 'llp_hourly_cron' ) ) {
        wp_schedule_event( time(), 'hourly', 'llp_hourly_cron' );
    }
}
add_action( 'plugins_loaded', 'llp_init' );

// Declare WooCommerce HPOS compatibility
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
});
