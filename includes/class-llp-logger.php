<?php
defined( 'ABSPATH' ) || exit;

class LLP_Logger {

    private static $instance = null;
    private $table;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table = $wpdb->prefix . 'llp_error_log';
        add_action( 'llp_daily_cron', [ $this, 'prune_logs' ] );
    }

    public static function log( $message, $level = 'info', $context = [] ) {
        global $wpdb;
        $table = $wpdb->prefix . 'llp_error_log';
        $wpdb->insert( $table, [
            'level'      => $level,
            'message'    => $message,
            'context'    => wp_json_encode( $context ),
            'created_at' => current_time( 'mysql' ),
        ], [ '%s', '%s', '%s', '%s' ] );
    }

    public static function info( $message, $context = [] )     { self::log( $message, 'info',     $context ); }
    public static function warning( $message, $context = [] )  { self::log( $message, 'warning',  $context ); }
    public static function error( $message, $context = [] )    { self::log( $message, 'error',    $context ); }
    public static function critical( $message, $context = [] ) { self::log( $message, 'critical', $context ); }

    public function prune_logs() {
        global $wpdb;
        $days = (int) get_option( 'llp_log_retention_days', 30 );
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$this->table} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ) );
    }

    public static function get_logs( $args = [] ) {
        global $wpdb;
        $table  = $wpdb->prefix . 'llp_error_log';
        $limit  = isset( $args['limit'] )  ? (int) $args['limit']  : 50;
        $offset = isset( $args['offset'] ) ? (int) $args['offset'] : 0;

        [ $where, $params ] = self::build_where( $args );

        $sql = "SELECT * FROM $table $where ORDER BY created_at DESC LIMIT %d OFFSET %d";
        return $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $params, [ $limit, $offset ] ) ) );
    }

    public static function count_logs( $args_or_level = '' ) {
        global $wpdb;
        $table = $wpdb->prefix . 'llp_error_log';

        // Back-compat: allow passing a plain level string
        if ( is_string( $args_or_level ) ) {
            $args_or_level = $args_or_level ? [ 'level' => $args_or_level ] : [];
        }

        [ $where, $params ] = self::build_where( $args_or_level );
        $sql = "SELECT COUNT(*) FROM $table $where";
        return (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_var( $sql ) );
    }

    /**
     * Build a reusable WHERE clause + params array from filter args.
     * Supported keys: level, date_from, date_to, search.
     */
    private static function build_where( $args ) {
        global $wpdb;
        $conds  = [];
        $params = [];

        if ( ! empty( $args['level'] ) ) {
            $conds[]  = 'level = %s';
            $params[] = $args['level'];
        }
        if ( ! empty( $args['date_from'] ) ) {
            $conds[]  = 'created_at >= %s';
            $params[] = $args['date_from'] . ' 00:00:00';
        }
        if ( ! empty( $args['date_to'] ) ) {
            $conds[]  = 'created_at <= %s';
            $params[] = $args['date_to'] . ' 23:59:59';
        }
        if ( ! empty( $args['search'] ) ) {
            $conds[]  = '(message LIKE %s OR context LIKE %s)';
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $where = $conds ? 'WHERE ' . implode( ' AND ', $conds ) : '';
        return [ $where, $params ];
    }

    public static function clear_logs() {
        global $wpdb;
        $wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}llp_error_log" );
    }
}
