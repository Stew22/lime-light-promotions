<?php
defined( 'ABSPATH' ) || exit;

class LLP_Deactivator {
    public static function deactivate() {
        wp_clear_scheduled_hook( 'llp_daily_cron' );
        wp_clear_scheduled_hook( 'llp_hourly_cron' );
        flush_rewrite_rules();
    }
}
