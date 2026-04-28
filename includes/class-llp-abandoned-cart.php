<?php
defined( 'ABSPATH' ) || exit;

class LLP_Abandoned_Cart {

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
        $this->table = $wpdb->prefix . 'llp_abandoned_carts';

        // Track cart updates
        add_action( 'woocommerce_cart_updated',           [ $this, 'track_cart' ] );
        add_action( 'woocommerce_add_to_cart',            [ $this, 'track_cart' ] );
        // Mark cart as recovered on order
        add_action( 'woocommerce_checkout_order_processed', [ $this, 'mark_recovered' ] );
        // Cron
        add_action( 'llp_daily_cron', [ $this, 'process_abandoned_carts' ] );
        // AJAX export
        add_action( 'wp_ajax_llp_export_abandoned', [ $this, 'ajax_export' ] );
        // AJAX admin actions
        add_action( 'wp_ajax_llp_delete_abandoned',       [ $this, 'ajax_delete' ] );
        add_action( 'wp_ajax_llp_send_abandoned_email',   [ $this, 'ajax_send_email' ] );
    }

    // ── Cart tracking ──────────────────────────────────────────────────────────

    public function track_cart() {
        if ( ! WC()->cart || WC()->cart->is_empty() ) return;

        $cart_contents = WC()->cart->get_cart();
        $cart_total    = WC()->cart->get_cart_contents_total();
        $session_id    = WC()->session ? WC()->session->get_customer_id() : '';
        $user_id       = get_current_user_id() ?: null;
        $user_email    = '';

        if ( $user_id ) {
            $user_email = wp_get_current_user()->user_email;
        } elseif ( WC()->session ) {
            $user_email = WC()->session->get( 'billing_email', '' );
        }

        if ( ! $session_id && ! $user_email ) return;

        global $wpdb;

        // Sanitise cart data for storage
        $storable_cart = [];
        foreach ( $cart_contents as $key => $item ) {
            $product = $item['data'];
            $storable_cart[] = [
                'product_id'   => $item['product_id'],
                'variation_id' => $item['variation_id'] ?? 0,
                'quantity'     => $item['quantity'],
                'name'         => $product ? $product->get_name() : '',
                'sku'          => $product ? $product->get_sku() : '',
                'price'        => $product ? $product->get_price() : 0,
            ];
        }

        // Upsert
        $existing = $session_id
            ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE session_id = %s AND recovered = 0", $session_id ) )
            : ( $user_email ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE user_email = %s AND recovered = 0 ORDER BY created_at DESC LIMIT 1", $user_email ) ) : null );

        $data = [
            'user_id'       => $user_id,
            'user_email'    => $user_email,
            'cart_contents' => wp_json_encode( $storable_cart ),
            'cart_total'    => $cart_total,
            'session_id'    => $session_id,
            'updated_at'    => current_time( 'mysql' ),
        ];

        if ( $existing ) {
            $wpdb->update( $this->table, $data, [ 'id' => $existing->id ] );
        } else {
            $data['created_at'] = current_time( 'mysql' );
            $wpdb->insert( $this->table, $data );
        }
    }

    public function mark_recovered( $order_id ) {
        $order      = wc_get_order( $order_id );
        $user_email = $order ? $order->get_billing_email() : '';
        $session_id = WC()->session ? WC()->session->get_customer_id() : '';

        global $wpdb;
        if ( $session_id ) {
            $wpdb->update( $this->table, [ 'recovered' => 1 ], [ 'session_id' => $session_id ] );
        }
        if ( $user_email ) {
            $wpdb->update( $this->table, [ 'recovered' => 1 ], [ 'user_email' => $user_email ] );
        }
    }

    // ── Cron processor ────────────────────────────────────────────────────────

    public function process_abandoned_carts() {
        global $wpdb;

        $abandon_days        = (int) get_option( 'llp_abandoned_cart_days', 3 );
        $followup_days       = (int) get_option( 'llp_abandoned_cart_followup_days', 7 );
        $promo_min_cart      = (float) get_option( 'llp_abandoned_cart_promo_min', 1000 );
        $promo_pct           = (float) get_option( 'llp_abandoned_cart_promo_pct', 5 );
        $cooldown_days       = (int) get_option( 'llp_abandoned_cart_cooldown_days', 180 );

        $threshold = date( 'Y-m-d H:i:s', strtotime( "-{$abandon_days} days" ) );
        $followup  = date( 'Y-m-d H:i:s', strtotime( "-{$followup_days} days" ) );

        // 1st email: not yet notified, cart older than abandon_days
        $first_wave = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$this->table}
             WHERE recovered = 0
               AND user_email != ''
               AND notified_count = 0
               AND updated_at <= %s",
            $threshold
        ) );

        foreach ( $first_wave as $cart ) {
            if ( $this->is_on_cooldown( $cart->user_email, $cooldown_days ) ) continue;
            LLP_Email_Manager::get_instance()->send_abandoned_cart( $cart );
            $wpdb->update( $this->table, [
                'notified_count' => 1,
                'last_notified'  => current_time( 'mysql' ),
            ], [ 'id' => $cart->id ] );
        }

        // Follow-up: notified once, still not recovered, cart older than followup_days
        $second_wave = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$this->table}
             WHERE recovered = 0
               AND user_email != ''
               AND notified_count = 1
               AND promo_extended = 0
               AND last_notified <= %s",
            $followup
        ) );

        foreach ( $second_wave as $cart ) {
            if ( $this->is_on_cooldown( $cart->user_email, $cooldown_days ) ) continue;

            $promo_id = null;
            if ( (float) $cart->cart_total >= $promo_min_cart ) {
                $promo_id = $this->create_recovery_promo( $cart, $promo_pct );
            }

            LLP_Email_Manager::get_instance()->send_abandoned_cart( $cart, true, $promo_id );
            $wpdb->update( $this->table, [
                'notified_count' => 2,
                'last_notified'  => current_time( 'mysql' ),
                'promo_extended' => $promo_id ? 1 : 0,
                'promo_id'       => $promo_id,
            ], [ 'id' => $cart->id ] );
        }
    }

    private function is_on_cooldown( $email, $days ) {
        global $wpdb;
        $threshold = date( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
        $count = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table}
             WHERE user_email = %s AND last_notified >= %s AND last_notified IS NOT NULL",
            $email, $threshold
        ) );
        return (int) $count > 0;
    }

    private function create_recovery_promo( $cart, $pct ) {
        $code = 'RECOVER-' . strtoupper( substr( md5( $cart->user_email . time() ), 0, 8 ) );
        $data = [
            'name'            => 'Cart Recovery – ' . $cart->user_email,
            'description'     => "You left something in your cart! Here's {$pct}% off to bring you back.",
            'promo_code'      => $code,
            'type'            => 'discount',
            'discount_type'   => 'percentage',
            'discount_value'  => $pct,
            'usage_type'      => 'single_use',
            'usage_limit'     => 1,
            'visibility'      => 'all',
            'is_unlimited'    => 0,
            'status'          => 'active',
            'start_date'      => current_time( 'mysql' ),
            'end_date'        => date( 'Y-m-d H:i:s', strtotime( '+30 days' ) ),
            'applies_to_all'  => 1,
        ];
        $promo_id = LLP_Promotion::get_instance()->create( $data );

        // Restrict to this customer's email
        if ( $promo_id && $cart->user_email ) {
            LLP_Promotion::get_instance()->set_customers( $promo_id, [ $cart->user_email ] );
        }

        return $promo_id ?: null;
    }

    // ── Read methods ──────────────────────────────────────────────────────────

    public function get_all( $args = [] ) {
        global $wpdb;
        $recovered = isset( $args['recovered'] ) ? (int) $args['recovered'] : null;
        $limit  = isset( $args['limit'] )  ? (int) $args['limit']  : 50;
        $offset = isset( $args['offset'] ) ? (int) $args['offset'] : 0;

        $where = '';
        if ( null !== $recovered ) {
            $where = $wpdb->prepare( 'WHERE recovered = %d', $recovered );
        }

        return $wpdb->get_results( "SELECT * FROM {$this->table} $where ORDER BY updated_at DESC LIMIT $limit OFFSET $offset" );
    }

    public function get_summary() {
        global $wpdb;
        return $wpdb->get_row(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN recovered = 0 THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN recovered = 1 THEN 1 ELSE 0 END) AS recovered,
                    SUM(cart_total) AS total_cart_value,
                    SUM(CASE WHEN recovered = 1 THEN cart_total ELSE 0 END) AS recovered_value
             FROM {$this->table}"
        );
    }

    // ── AJAX handlers ─────────────────────────────────────────────────────────

    public function ajax_export() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'Forbidden' );
        check_ajax_referer( 'llp_nonce', 'nonce' );

        global $wpdb;
        $rows = $wpdb->get_results( "SELECT * FROM {$this->table} ORDER BY updated_at DESC", ARRAY_A );

        $filename = 'llp-abandoned-carts-' . date( 'Y-m-d-His' ) . '.csv';
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( "Content-Disposition: attachment; filename=\"$filename\"" );
        $out = fopen( 'php://output', 'w' );
        if ( ! empty( $rows ) ) {
            fputcsv( $out, array_keys( $rows[0] ) );
            foreach ( $rows as $row ) fputcsv( $out, $row );
        }
        fclose( $out );
        exit;
    }

    public function ajax_delete() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'Forbidden' );
        check_ajax_referer( 'llp_nonce', 'nonce' );
        $id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
        if ( ! $id ) wp_send_json_error();
        global $wpdb;
        $wpdb->delete( $this->table, [ 'id' => $id ] );
        wp_send_json_success();
    }

    public function ajax_send_email() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'Forbidden' );
        check_ajax_referer( 'llp_nonce', 'nonce' );
        $id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
        global $wpdb;
        $cart = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE id = %d", $id ) );
        if ( ! $cart ) wp_send_json_error( [ 'message' => 'Not found' ] );
        LLP_Email_Manager::get_instance()->send_abandoned_cart( $cart );
        wp_send_json_success( [ 'message' => 'Email sent.' ] );
    }
}
