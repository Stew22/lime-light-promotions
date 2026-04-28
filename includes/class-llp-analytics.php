<?php
defined( 'ABSPATH' ) || exit;

class LLP_Analytics {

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
        $this->table = $wpdb->prefix . 'llp_analytics';
        add_action( 'wp_ajax_llp_export_analytics', [ $this, 'ajax_export' ] );
    }

    public function record( array $data ) {
        global $wpdb;
        $data['used_at'] = $data['used_at'] ?? current_time( 'mysql' );
        $result = $wpdb->insert( $this->table, $data );
        if ( false === $result ) {
            LLP_Logger::error( 'Failed to record analytics', [ 'data' => $data, 'error' => $wpdb->last_error ] );
        }
    }

    // ── Summary stats ─────────────────────────────────────────────────────────

    public function get_summary( $promo_id = null, $date_from = null, $date_to = null ) {
        global $wpdb;
        [ $where, $params ] = $this->build_where( $promo_id, $date_from, $date_to );

        $sql = "SELECT
            COUNT(*)                    AS total_uses,
            COUNT(DISTINCT user_email)  AS unique_users,
            COUNT(DISTINCT order_id)    AS total_orders,
            SUM(discount_amount)        AS total_discount,
            SUM(order_total)            AS total_revenue,
            AVG(order_total)            AS avg_order_value
        FROM {$this->table} $where";

        return $wpdb->get_row( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    public function get_uses_over_time( $promo_id = null, $date_from = null, $date_to = null, $period = 'day' ) {
        global $wpdb;
        [ $where, $params ] = $this->build_where( $promo_id, $date_from, $date_to );
        $format = $period === 'month' ? '%Y-%m' : '%Y-%m-%d';
        $sql = "SELECT DATE_FORMAT(used_at, '$format') AS period, COUNT(*) AS uses, SUM(discount_amount) AS discount, SUM(order_total) AS revenue
                FROM {$this->table} $where GROUP BY period ORDER BY period ASC";
        return $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    public function get_by_role( $promo_id = null, $date_from = null, $date_to = null ) {
        global $wpdb;
        [ $where, $params ] = $this->build_where( $promo_id, $date_from, $date_to );
        $sql = "SELECT user_role, COUNT(*) AS uses, SUM(discount_amount) AS discount, SUM(order_total) AS revenue
                FROM {$this->table} $where GROUP BY user_role ORDER BY uses DESC";
        return $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    public function get_by_province( $promo_id = null, $date_from = null, $date_to = null ) {
        global $wpdb;
        [ $where, $params ] = $this->build_where( $promo_id, $date_from, $date_to );
        $sql = "SELECT province, COUNT(*) AS uses, SUM(discount_amount) AS discount, SUM(order_total) AS revenue
                FROM {$this->table} $where GROUP BY province ORDER BY uses DESC";
        return $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    public function get_top_customers( $promo_id = null, $date_from = null, $date_to = null, $limit = 10 ) {
        global $wpdb;
        [ $where, $params ] = $this->build_where( $promo_id, $date_from, $date_to );
        $sql = "SELECT user_email, user_role, COUNT(*) AS uses, SUM(discount_amount) AS discount, SUM(order_total) AS revenue
                FROM {$this->table} $where GROUP BY user_email ORDER BY uses DESC LIMIT $limit";
        return $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    public function get_top_promotions( $date_from = null, $date_to = null, $limit = 10 ) {
        global $wpdb;
        [ $where, $params ] = $this->build_where( null, $date_from, $date_to );
        $sql = "SELECT a.promotion_id, p.name, p.promo_code, COUNT(*) AS uses, SUM(a.discount_amount) AS discount, SUM(a.order_total) AS revenue
                FROM {$this->table} a
                LEFT JOIN {$wpdb->prefix}llp_promotions p ON p.id = a.promotion_id
                $where GROUP BY a.promotion_id ORDER BY uses DESC LIMIT $limit";
        return $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    public function get_product_analytics( $promo_id = null, $date_from = null, $date_to = null ) {
        global $wpdb;
        [ $where, $params ] = $this->build_where( $promo_id, $date_from, $date_to );
        $rows = $wpdb->get_results( $params ? $wpdb->prepare( "SELECT products FROM {$this->table} $where", $params ) : "SELECT products FROM {$this->table} $where" );

        $product_counts = [];
        foreach ( $rows as $row ) {
            if ( ! $row->products ) continue;
            $products = json_decode( $row->products, true );
            if ( ! is_array( $products ) ) continue;
            foreach ( $products as $p ) {
                $key = $p['sku'] ?: $p['name'];
                if ( ! isset( $product_counts[ $key ] ) ) {
                    $product_counts[ $key ] = [ 'name' => $p['name'], 'sku' => $p['sku'], 'qty' => 0 ];
                }
                $product_counts[ $key ]['qty'] += (int) $p['qty'];
            }
        }
        usort( $product_counts, fn( $a, $b ) => $b['qty'] - $a['qty'] );
        return array_values( $product_counts );
    }

    public function get_hourly_distribution( $promo_id = null ) {
        global $wpdb;
        [ $where, $params ] = $this->build_where( $promo_id );
        $sql = "SELECT HOUR(used_at) AS hour, COUNT(*) AS uses FROM {$this->table} $where GROUP BY hour ORDER BY hour ASC";
        return $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    // ── Export ─────────────────────────────────────────────────────────────────

    public function ajax_export() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'Forbidden' );
        check_ajax_referer( 'llp_nonce', 'nonce' );

        global $wpdb;
        $promo_id  = isset( $_GET['promo_id'] ) ? (int) $_GET['promo_id'] : null;
        $date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( $_GET['date_from'] ) : null;
        $date_to   = isset( $_GET['date_to'] )   ? sanitize_text_field( $_GET['date_to'] )   : null;

        [ $where, $params ] = $this->build_where( $promo_id, $date_from, $date_to );
        $sql = "SELECT a.*, p.name AS promo_name, p.promo_code FROM {$this->table} a LEFT JOIN {$wpdb->prefix}llp_promotions p ON p.id = a.promotion_id $where ORDER BY a.used_at DESC";
        $rows = $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql, ARRAY_A );

        $filename = 'llp-analytics-' . date( 'Y-m-d-His' ) . '.csv';
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( "Content-Disposition: attachment; filename=\"$filename\"" );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        $out = fopen( 'php://output', 'w' );
        if ( ! empty( $rows ) ) {
            fputcsv( $out, array_keys( $rows[0] ) );
            foreach ( $rows as $row ) {
                fputcsv( $out, $row );
            }
        }
        fclose( $out );
        exit;
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    private function build_where( $promo_id = null, $date_from = null, $date_to = null ) {
        $conditions = [];
        $params     = [];
        if ( $promo_id ) {
            $conditions[] = 'promotion_id = %d';
            $params[]     = $promo_id;
        }
        if ( $date_from ) {
            $conditions[] = 'used_at >= %s';
            $params[]     = $date_from . ' 00:00:00';
        }
        if ( $date_to ) {
            $conditions[] = 'used_at <= %s';
            $params[]     = $date_to . ' 23:59:59';
        }
        $where = $conditions ? 'WHERE ' . implode( ' AND ', $conditions ) : '';
        return [ $where, $params ];
    }
}
