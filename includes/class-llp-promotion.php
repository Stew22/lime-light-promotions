<?php
defined( 'ABSPATH' ) || exit;

class LLP_Promotion {

    private static $instance = null;
    private $table;
    private $products_table;
    private $customers_table;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table           = $wpdb->prefix . 'llp_promotions';
        $this->products_table  = $wpdb->prefix . 'llp_promotion_products';
        $this->customers_table = $wpdb->prefix . 'llp_promotion_customers';

        add_action( 'llp_hourly_cron', [ $this, 'update_statuses' ] );
        add_action( 'llp_daily_cron',  [ $this, 'send_ending_emails' ] );
    }

    // ── CRUD ──────────────────────────────────────────────────────────────────

    public function create( array $data ) {
        global $wpdb;

        $defaults = [
            'name'                    => '',
            'description'             => '',
            'promo_code'              => '',
            'sage_code'               => '',
            'type'                    => 'discount',
            'discount_type'           => 'percentage',
            'discount_value'          => 0,
            'discount_after_amount'   => 0,
            'usage_type'              => 'unlimited',
            'usage_limit'             => null,
            'buy_quantity'            => 0,
            'get_quantity'            => 0,
            'allow_stacking'          => 0,
            'free_shipping'           => 0,
            'shipping_methods'        => '',
            'applies_to_all'          => 1,
            'conjunction'             => 0,
            'visibility'              => 'all',
            'is_unlimited'            => 0,
            'start_date'              => null,
            'end_date'                => null,
            'roles'                   => '',
            'provinces'               => '',
            'price_lists'             => '',
            'status'                  => 'active',
            // Tiered volume
            'tiers_json'              => null,
            // Gift with purchase
            'gift_threshold'          => 0,
            // Loyalty
            'loyalty_nth_order'       => null,
            'loyalty_window'          => 'all_time',
            // Referral
            'referral_referrer_email' => '',
            'referral_reward_type'    => 'discount_code',
            'referral_reward_value'   => 0,
            // Spend & Save
            'spend_save_tiers'        => null,
            // MOQ Reward (reuses buy_quantity as threshold)
            'moq_min_qty'             => 0,
            // Warehouse / Sage location
            'warehouse_code'          => null,
            'created_at'              => current_time( 'mysql' ),
            'updated_at'              => current_time( 'mysql' ),
        ];

        $data = wp_parse_args( $data, $defaults );

        // Encode arrays as JSON
        foreach ( [ 'roles', 'provinces', 'shipping_methods', 'price_lists' ] as $field ) {
            if ( is_array( $data[ $field ] ) ) {
                $data[ $field ] = wp_json_encode( $data[ $field ] );
            }
        }

        $result = $wpdb->insert( $this->table, $data );
        if ( false === $result ) {
            LLP_Logger::error( 'Failed to create promotion', [ 'data' => $data, 'db_error' => $wpdb->last_error ] );
            return false;
        }

        $promo_id = $wpdb->insert_id;

        LLP_Logger::info( 'Promotion created', [ 'id' => $promo_id, 'code' => $data['promo_code'] ] );
        return $promo_id;
    }

    public function update( $id, array $data ) {
        global $wpdb;

        foreach ( [ 'roles', 'provinces', 'shipping_methods', 'price_lists' ] as $field ) {
            if ( isset( $data[ $field ] ) && is_array( $data[ $field ] ) ) {
                $data[ $field ] = wp_json_encode( $data[ $field ] );
            }
        }

        $data['updated_at'] = current_time( 'mysql' );
        $result = $wpdb->update( $this->table, $data, [ 'id' => $id ] );

        LLP_Logger::info( 'Promotion updated', [ 'id' => $id ] );
        return $result;
    }

    public function delete( $id ) {
        global $wpdb;

        $promo = $this->get( $id );
        if ( $promo && $promo->wc_coupon_id ) {
            wp_delete_post( $promo->wc_coupon_id, true );
        }

        $wpdb->delete( $this->products_table,  [ 'promotion_id' => $id ] );
        $wpdb->delete( $this->customers_table, [ 'promotion_id' => $id ] );
        $result = $wpdb->delete( $this->table, [ 'id' => $id ] );

        LLP_Logger::info( 'Promotion deleted', [ 'id' => $id ] );
        return $result;
    }

    public function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE id = %d", $id ) );
    }

    public function get_by_code( $code ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE promo_code = %s", $code ) );
    }

    public function get_all( $args = [] ) {
        global $wpdb;
        $defaults = [
            'status'  => '',
            'search'  => '',
            'limit'   => 50,
            'offset'  => 0,
            'orderby' => 'created_at',
            'order'   => 'DESC',
        ];
        $args = wp_parse_args( $args, $defaults );

        $where = [];
        $params = [];

        if ( $args['status'] ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }
        if ( $args['search'] ) {
            $where[]  = '(name LIKE %s OR promo_code LIKE %s)';
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $where_sql = $where ? 'WHERE ' . implode( ' AND ', $where ) : '';
        $allowed_orderby = [ 'id', 'name', 'promo_code', 'status', 'created_at', 'start_date', 'end_date' ];
        $orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
        $order   = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

        $sql = "SELECT * FROM {$this->table} $where_sql ORDER BY $orderby $order LIMIT %d OFFSET %d";
        $params[] = $args['limit'];
        $params[] = $args['offset'];

        return $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    public function count( $args = [] ) {
        global $wpdb;
        $args['limit'] = 999999;
        $args['offset'] = 0;
        $rows = $this->get_all( $args );
        return count( $rows );
    }

    // ── Products ──────────────────────────────────────────────────────────────

    /**
     * Save qualifying, free, and excluded SKUs for a promotion.
     *
     * $free_groups can be either:
     *   - A flat array of SKU strings (legacy / single-group):  ['SKU1','SKU2']
     *   - An array of group objects: [['skus'=>['SKU1'],'quantity'=>2], ...]
     *
     * Use get_free_groups() to retrieve the structured data back.
     */
    /**
     * @param array $qualifying_groups Either a flat array of SKU strings, or structured groups
     *                                 [['skus'=>[...],'quantity'=>N], ...] for buy_combo_get_y.
     */
    public function set_products( $promotion_id, array $qualifying_skus, array $free_groups = [], array $excluded_skus = [], array $qualifying_groups = [] ) {
        global $wpdb;
        $wpdb->delete( $this->products_table, [ 'promotion_id' => $promotion_id ] );

        // If structured qualifying groups provided (buy_combo_get_y), use those
        if ( ! empty( $qualifying_groups ) && isset( $qualifying_groups[0] ) && is_array( $qualifying_groups[0] ) && array_key_exists( 'skus', $qualifying_groups[0] ) ) {
            foreach ( $qualifying_groups as $gi => $group ) {
                foreach ( (array) ( $group['skus'] ?? [] ) as $sku ) {
                    if ( trim( $sku ) ) {
                        $wpdb->insert( $this->products_table, [
                            'promotion_id' => $promotion_id,
                            'sku'          => sanitize_text_field( trim( $sku ) ),
                            'product_type' => 'qualifying',
                            'group_index'  => (int) $gi,
                        ] );
                    }
                }
            }
        } else {
            foreach ( $qualifying_skus as $sku ) {
                if ( trim( $sku ) ) {
                    $wpdb->insert( $this->products_table, [
                        'promotion_id' => $promotion_id,
                        'sku'          => sanitize_text_field( trim( $sku ) ),
                        'product_type' => 'qualifying',
                        'group_index'  => 0,
                    ] );
                }
            }
        }

        // Normalize free_groups: detect flat vs. structured
        if ( ! empty( $free_groups ) ) {
            if ( isset( $free_groups[0] ) && is_array( $free_groups[0] ) && array_key_exists( 'skus', $free_groups[0] ) ) {
                // Structured: [['skus'=>[...],'quantity'=>N], ...]
                foreach ( $free_groups as $gi => $group ) {
                    foreach ( (array) ( $group['skus'] ?? [] ) as $sku ) {
                        if ( trim( $sku ) ) {
                            $wpdb->insert( $this->products_table, [
                                'promotion_id' => $promotion_id,
                                'sku'          => sanitize_text_field( trim( $sku ) ),
                                'product_type' => 'free',
                                'group_index'  => (int) $gi,
                            ] );
                        }
                    }
                }
            } else {
                // Flat legacy array — all go to group 0
                foreach ( $free_groups as $sku ) {
                    if ( is_string( $sku ) && trim( $sku ) ) {
                        $wpdb->insert( $this->products_table, [
                            'promotion_id' => $promotion_id,
                            'sku'          => sanitize_text_field( trim( $sku ) ),
                            'product_type' => 'free',
                            'group_index'  => 0,
                        ] );
                    }
                }
            }
        }

        foreach ( $excluded_skus as $sku ) {
            if ( trim( $sku ) ) {
                $wpdb->insert( $this->products_table, [
                    'promotion_id' => $promotion_id,
                    'sku'          => sanitize_text_field( trim( $sku ) ),
                    'product_type' => 'excluded',
                    'group_index'  => 0,
                ] );
            }
        }
    }

    /**
     * Returns free-item groups as an array of ['skus'=>[...], 'quantity'=>N].
     * Falls back to a single group using get_quantity when no group data is stored.
     */
    public function get_free_groups( $promotion_id, $fallback_quantity = 1 ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT sku, group_index FROM {$this->products_table}
             WHERE promotion_id = %d AND product_type = 'free'
             ORDER BY group_index ASC, id ASC",
            $promotion_id
        ) );

        // Retrieve stored quantities
        $promo     = $this->get( $promotion_id );
        $quantities = ! empty( $promo->free_group_quantities )
            ? (array) json_decode( $promo->free_group_quantities, true )
            : [];

        $groups = [];
        foreach ( $rows as $row ) {
            $gi = (int) $row->group_index;
            if ( ! isset( $groups[ $gi ] ) ) {
                $stored   = isset( $quantities[ $gi ] ) ? (int) $quantities[ $gi ] : 0;
                $groups[ $gi ] = [ 'quantity' => $stored > 0 ? $stored : (int) $fallback_quantity, 'skus' => [] ];
            }
            $groups[ $gi ]['skus'][] = $row->sku;
        }
        return array_values( $groups );
    }

    /**
     * Returns qualifying groups for Buy Combo Get Y as ['quantity'=>N, 'skus'=>[...]].
     * For standard types all qualifying SKUs are in group 0 with buy_quantity.
     */
    public function get_qualifying_groups( $promotion_id, $fallback_quantity = 1 ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT sku, group_index FROM {$this->products_table}
             WHERE promotion_id = %d AND product_type = 'qualifying'
             ORDER BY group_index ASC, id ASC",
            $promotion_id
        ) );

        $promo      = $this->get( $promotion_id );
        $quantities = ! empty( $promo->qualifying_group_quantities )
            ? (array) json_decode( $promo->qualifying_group_quantities, true )
            : [];

        $groups = [];
        foreach ( $rows as $row ) {
            $gi = (int) $row->group_index;
            if ( ! isset( $groups[ $gi ] ) ) {
                $stored        = isset( $quantities[ $gi ] ) ? (int) $quantities[ $gi ] : 0;
                $groups[ $gi ] = [ 'quantity' => $stored > 0 ? $stored : (int) $fallback_quantity, 'skus' => [] ];
            }
            $groups[ $gi ]['skus'][] = $row->sku;
        }
        return array_values( $groups );
    }

    public function get_products( $promotion_id, $type = '' ) {
        global $wpdb;
        if ( $type ) {
            return $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$this->products_table} WHERE promotion_id = %d AND product_type = %s",
                $promotion_id, $type
            ) );
        }
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$this->products_table} WHERE promotion_id = %d",
            $promotion_id
        ) );
    }

    public function get_product_ids_for_promotion( $promotion_id, $type = 'qualifying' ) {
        global $wpdb;
        $products = $this->get_products( $promotion_id, $type );
        $ids = [];
        foreach ( $products as $p ) {
            // Primary lookup via WC's cached SKU index
            $id = wc_get_product_id_by_sku( $p->sku );

            // Fallback: direct meta query in case WC's index is stale
            if ( ! $id ) {
                $id = (int) $wpdb->get_var( $wpdb->prepare(
                    "SELECT post_id FROM {$wpdb->postmeta}
                     WHERE meta_key = '_sku' AND meta_value = %s
                     LIMIT 1",
                    $p->sku
                ) );
            }

            if ( $id ) {
                $ids[] = $id;
            } else {
                LLP_Logger::warning(
                    'SKU not found in WooCommerce — product tag and grid will not show for this SKU',
                    [ 'promo_id' => $promotion_id, 'sku' => $p->sku ]
                );
            }
        }
        return $ids;
    }

    // ── Customers ─────────────────────────────────────────────────────────────

    public function set_customers( $promotion_id, array $emails ) {
        global $wpdb;
        $wpdb->delete( $this->customers_table, [ 'promotion_id' => $promotion_id ] );
        foreach ( $emails as $email ) {
            $email = sanitize_email( trim( $email ) );
            if ( $email ) {
                $user = get_user_by( 'email', $email );
                $wpdb->insert( $this->customers_table, [
                    'promotion_id' => $promotion_id,
                    'user_id'      => $user ? $user->ID : null,
                    'email'        => $email,
                ] );
            }
        }
    }

    public function get_customers( $promotion_id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$this->customers_table} WHERE promotion_id = %d",
            $promotion_id
        ) );
    }

    // ── Status management ─────────────────────────────────────────────────────

    public function update_statuses() {
        global $wpdb;
        $now = current_time( 'mysql' );

        // Activate scheduled promotions
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$this->table} SET status = 'active' WHERE status = 'scheduled' AND start_date <= %s",
            $now
        ) );

        // Expire ended promotions
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$this->table} SET status = 'expired' WHERE is_unlimited = 0 AND end_date IS NOT NULL AND end_date < %s AND status IN ('active','scheduled')",
            $now
        ) );

        // ── Email send — protected by a transient lock ───────────────────────
        // WP-Cron race conditions and the bg-update AJAX call can both trigger
        // this method within seconds of each other. The lock ensures only ONE
        // process proceeds to query and send; any concurrent call exits early.
        // TTL of 5 minutes is well within "hourly", so a genuine next-hour run
        // is never blocked.
        if ( get_transient( 'llp_sending_live_emails' ) ) {
            LLP_Logger::info( 'update_statuses: skipped email pass — lock held by another process' );
            return;
        }
        set_transient( 'llp_sending_live_emails', 1, 5 * MINUTE_IN_SECONDS );

        // Flag promos as sent BEFORE dispatching — prevents a second process
        // that wins the lock after the transient expires from re-sending.
        $live_promos = $wpdb->get_results(
            "SELECT * FROM {$this->table} WHERE status = 'active' AND email_sent_live = 0"
        );
        if ( $live_promos ) {
            foreach ( $live_promos as $promo ) {
                $wpdb->update( $this->table, [ 'email_sent_live' => 1 ], [ 'id' => $promo->id ] );
            }
            LLP_Email_Manager::get_instance()->send_new_promos_digest( $live_promos );
        }

        delete_transient( 'llp_sending_live_emails' );
    }

    public function send_ending_emails() {
        global $wpdb;

        if ( get_transient( 'llp_sending_ending_emails' ) ) {
            LLP_Logger::info( 'send_ending_emails: skipped — lock held by another process' );
            return;
        }
        set_transient( 'llp_sending_ending_emails', 1, 5 * MINUTE_IN_SECONDS );

        $days_before = (int) get_option( 'llp_promo_ending_days_before', 3 );
        $threshold   = date( 'Y-m-d H:i:s', strtotime( "+{$days_before} days" ) );
        $promos = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$this->table} WHERE status = 'active' AND is_unlimited = 0 AND end_date IS NOT NULL AND end_date <= %s AND email_sent_ending = 0",
            $threshold
        ) );
        if ( $promos ) {
            foreach ( $promos as $promo ) {
                $wpdb->update( $this->table, [ 'email_sent_ending' => 1 ], [ 'id' => $promo->id ] );
            }
            LLP_Email_Manager::get_instance()->send_ending_promos_digest( $promos );
        }

        delete_transient( 'llp_sending_ending_emails' );
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public static function get_south_african_provinces() {
        return [
            'EC'  => 'Eastern Cape',
            'FS'  => 'Free State',
            'GP'  => 'Gauteng',
            'KZN' => 'KwaZulu-Natal',
            'LP'  => 'Limpopo',
            'MP'  => 'Mpumalanga',
            'NC'  => 'Northern Cape',
            'NW'  => 'North West',
            'WC'  => 'Western Cape',
        ];
    }

    public static function get_promo_types() {
        return [
            'discount'          => 'Discount',
            'amount'            => 'Amount (Min Spend)',
            'buy_x_get_y'       => 'Buy X Get Y Free',
            'affiliate'         => 'Affiliate (no discount)',
            'tiered_volume'     => 'Tiered Volume Discount',
            'gift_with_purchase'=> 'Gift with Purchase (GWP)',
            'bundle'            => 'Bundle Discount',
            'free_shipping'     => 'Free Shipping',
            'loyalty'           => 'Loyalty Repeat Order',
            'referral'          => 'Referral',
            'moq_reward'        => 'MOQ Reward',
            'spend_save'        => 'Spend & Save',
            'event_code'        => 'Event / Trade Show Code',
            'buy_x_pay_y'       => 'Buy X Pay Y',
            'buy_x_pay_y_get_z' => 'Buy X Pay Y Get Z Free',
            'buy_combo_get_y'   => 'Buy Combo Get Y Free',
            'brand_gwp'          => 'Brand Spend GWP',
            'crosssell'          => 'Cross-sell Discount',
            'category_discount'  => 'Category Discount',
            'flash_sale'         => 'Flash Sale',
            'exact_qty_deal'     => 'Exact Quantity Deal',
            'cashback'           => 'Store Credit / Cashback',
            'birthday'           => 'Birthday Discount',
            'progressive_loyalty'=> 'Progressive Loyalty',
            'deposit'            => 'Deposit / Pre-order',
            'auto_sample'        => 'Auto Sample',
        ];
    }

    /**
     * Resolve the applicable progressive loyalty tier based on order count.
     * Returns ['discount_value'=>X, 'discount_type'=>'percentage'] or false.
     */
    public function resolve_progressive_tier( $promotion_id, $order_count ) {
        $promo = $this->get( $promotion_id );
        if ( ! $promo || empty( $promo->progressive_tiers ) ) return false;
        $tiers = json_decode( $promo->progressive_tiers, true );
        if ( ! is_array( $tiers ) ) return false;
        $matched = false;
        foreach ( $tiers as $tier ) {
            $min = (int) ( $tier['min_orders'] ?? 0 );
            if ( $order_count >= $min ) {
                $matched = $tier;
            }
        }
        return $matched;
    }

    // ── Tiers ─────────────────────────────────────────────────────────────────

    public function set_tiers( $promotion_id, array $tiers ) {
        global $wpdb;
        $clean = [];
        foreach ( $tiers as $tier ) {
            $clean[] = [
                'min_qty'        => (int)   ( $tier['min_qty']        ?? 0 ),
                'max_qty'        => isset( $tier['max_qty'] ) && $tier['max_qty'] !== '' ? (int) $tier['max_qty'] : null,
                'discount_type'  => in_array( $tier['discount_type'] ?? '', [ 'percentage', 'fixed' ], true ) ? $tier['discount_type'] : 'percentage',
                'discount_value' => (float) ( $tier['discount_value'] ?? 0 ),
            ];
        }
        usort( $clean, fn( $a, $b ) => $a['min_qty'] <=> $b['min_qty'] );
        $wpdb->update( $this->table, [ 'tiers_json' => wp_json_encode( $clean ) ], [ 'id' => $promotion_id ] );
    }

    public function get_tiers( $promotion_id ) {
        $promo = $this->get( $promotion_id );
        if ( ! $promo || ! $promo->tiers_json ) return [];
        $tiers = json_decode( $promo->tiers_json, true );
        return is_array( $tiers ) ? $tiers : [];
    }

    /**
     * Given a quantity, find the matching discount tier and return
     * [ 'discount_type' => ..., 'discount_value' => ... ] or null.
     */
    public function resolve_tier( $promotion_id, $qty ) {
        $tiers = $this->get_tiers( $promotion_id );
        $match = null;
        foreach ( $tiers as $tier ) {
            if ( $qty >= $tier['min_qty'] ) {
                if ( $tier['max_qty'] === null || $qty <= $tier['max_qty'] ) {
                    $match = $tier;
                }
            }
        }
        return $match;
    }

    // ── Referrals ─────────────────────────────────────────────────────────────

    public function record_referral( $promotion_id, $referrer_email, $referred_email, $order_id ) {
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'llp_referrals', [
            'promotion_id'    => $promotion_id,
            'referrer_email'  => sanitize_email( $referrer_email ),
            'referred_email'  => sanitize_email( $referred_email ),
            'referred_order_id' => (int) $order_id,
            'created_at'      => current_time( 'mysql' ),
        ] );
        return $wpdb->insert_id;
    }

    public function mark_referral_rewarded( $referral_id, $reward_code ) {
        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . 'llp_referrals',
            [ 'referrer_rewarded' => 1, 'referrer_reward_code' => $reward_code ],
            [ 'id' => $referral_id ]
        );
    }

    // ── Spend & Save Tiers ────────────────────────────────────────────────────

    public function set_spend_save_tiers( $promotion_id, array $tiers ) {
        global $wpdb;
        $clean = [];
        foreach ( $tiers as $tier ) {
            $clean[] = [
                'min_value'      => (float) ( $tier['min_value']      ?? 0 ),
                'max_value'      => isset( $tier['max_value'] ) && $tier['max_value'] !== '' ? (float) $tier['max_value'] : null,
                'discount_type'  => in_array( $tier['discount_type'] ?? '', [ 'percentage', 'fixed' ], true ) ? $tier['discount_type'] : 'percentage',
                'discount_value' => (float) ( $tier['discount_value'] ?? 0 ),
            ];
        }
        usort( $clean, fn( $a, $b ) => $a['min_value'] <=> $b['min_value'] );
        $wpdb->update( $this->table, [ 'spend_save_tiers' => wp_json_encode( $clean ) ], [ 'id' => $promotion_id ] );
    }

    public function get_spend_save_tiers( $promotion_id ) {
        $promo = $this->get( $promotion_id );
        if ( ! $promo || empty( $promo->spend_save_tiers ) ) return [];
        $tiers = json_decode( $promo->spend_save_tiers, true );
        return is_array( $tiers ) ? $tiers : [];
    }

    /**
     * Given a cart subtotal value, find the matching spend_save tier.
     * Returns [ 'discount_type' => ..., 'discount_value' => ... ] or null.
     */
    public function resolve_spend_save_tier( $promotion_id, $cart_value ) {
        $tiers = $this->get_spend_save_tiers( $promotion_id );
        $match = null;
        foreach ( $tiers as $tier ) {
            if ( $cart_value >= $tier['min_value'] ) {
                if ( $tier['max_value'] === null || $cart_value <= $tier['max_value'] ) {
                    $match = $tier;
                }
            }
        }
        return $match;
    }

    public function get_customer_order_count( $email, $window = 'all_time' ) {
        $args = [
            'billing_email' => $email,
            'status'        => [ 'wc-completed', 'wc-processing' ],
            'limit'         => -1,
            'return'        => 'ids',
        ];
        if ( $window === 'monthly' ) {
            $args['date_created'] = '>' . date( 'Y-m-01 00:00:00' );
        } elseif ( $window === 'yearly' ) {
            $args['date_created'] = '>' . date( 'Y-01-01 00:00:00' );
        }
        return count( wc_get_orders( $args ) );
    }

    public static function get_usage_types() {
        return [
            'unlimited'   => 'Unlimited Usage',
            'limited'     => 'Limited (set number of uses)',
            'first_order' => 'First Order Only',
            'single_use'  => 'Single Use (once per email)',
        ];
    }

    public static function get_discount_types() {
        return [
            'percentage' => 'Percentage (%)',
            'fixed'      => 'Fixed Amount (R)',
        ];
    }

    /**
     * Check whether the current user has one of the allowed roles for a promotion.
     * Returns true when there is no restriction (empty allowed list) or the user holds a matching role.
     */
    public static function user_passes_roles( $promo ) {
        $allowed = self::get_instance()->decode_json_field( isset( $promo->roles ) ? $promo->roles : '' );
        if ( empty( $allowed ) ) return true; // no role restriction — everyone qualifies
        if ( ! is_user_logged_in() ) return false; // restricted to specific roles, but user is a guest
        $user_roles = wp_get_current_user()->roles;
        foreach ( $allowed as $role ) {
            if ( in_array( $role, $user_roles, true ) ) return true;
        }
        return false;
    }

    /**
     * Check whether the current user's Sage price list is allowed by a promotion.
     * Price list is stored in user meta key 'price_list' (synced from Sage 300 via commercebuild).
     * Returns true when there is no restriction (empty allowed list) or the user's price list matches.
     */
    public static function user_passes_price_list( $promo ) {
        $allowed = self::get_instance()->decode_json_field( isset( $promo->price_lists ) ? $promo->price_lists : '' );
        if ( empty( $allowed ) ) return true; // no restriction — everyone qualifies
        if ( ! is_user_logged_in() ) return false; // restricted to specific price lists, but user is a guest
        $user_price_list = (string) get_user_meta( get_current_user_id(), 'price_list', true );
        return in_array( $user_price_list, $allowed, true );
    }

    public function decode_json_field( $value ) {
        if ( ! $value ) return [];
        $decoded = json_decode( $value, true );
        return is_array( $decoded ) ? $decoded : [];
    }

    /**
     * Check if a single-use promo has already been used by this email.
     */
    public function has_single_use_been_used( $promotion_id, $email ) {
        global $wpdb;
        $count = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}llp_single_use_tracking WHERE promotion_id = %d AND user_email = %s",
            $promotion_id, $email
        ) );
        return (int) $count > 0;
    }

    public function record_single_use( $promotion_id, $email ) {
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'llp_single_use_tracking', [
            'promotion_id' => $promotion_id,
            'user_email'   => $email,
            'used_at'      => current_time( 'mysql' ),
        ] );
    }
}
