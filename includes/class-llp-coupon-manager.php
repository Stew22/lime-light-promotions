<?php
defined( 'ABSPATH' ) || exit;

/**
 * Bridges LLP promotions to WooCommerce coupons and handles cart logic.
 */
class LLP_Coupon_Manager {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Coupon validation
        add_filter( 'woocommerce_coupon_is_valid',        [ $this, 'validate_coupon' ], 10, 3 );
        // Cart calculations (tiered volume + GWP auto-gift)
        add_action( 'woocommerce_cart_calculate_fees',    [ $this, 'apply_cart_fees' ], 20 );
        // GWP auto-gift on cart update
        add_action( 'woocommerce_before_calculate_totals', [ $this, 'zero_gwp_prices' ], 10 );
        add_action( 'wp',                                  [ $this, 'sync_gwp_items' ], 20 );
        // After coupon applied
        add_action( 'woocommerce_applied_coupon',         [ $this, 'on_coupon_applied' ] );
        // Stamp warehouse + sage code on order at checkout
        add_action( 'woocommerce_checkout_create_order',  [ $this, 'stamp_order_meta' ], 10, 2 );
        // Stamp free-item R0 price + promo code meta on each order line item for Sage
        add_action( 'woocommerce_checkout_create_order_line_item', [ $this, 'stamp_order_line_item_for_sage' ], 10, 4 );
        // Apply percentage discounts directly to item prices (before zero-pricing at priority 10)
        add_action( 'woocommerce_before_calculate_totals', [ $this, 'force_llp_pct_discount_prices' ], 8 );
        add_action( 'woocommerce_cart_loaded_from_session', [ $this, 'force_llp_pct_discount_prices' ] );
        // Free item AJAX (Buy X Get Y + GWP choosable)
        add_action( 'wp_ajax_llp_add_free_item',          [ $this, 'ajax_add_free_item' ] );
        add_action( 'wp_ajax_nopriv_llp_add_free_item',   [ $this, 'ajax_add_free_item' ] );
        // Auto-apply / auto-remove promo coupon codes based on cart contents
        add_action( 'woocommerce_cart_updated',           [ $this, 'auto_apply_remove_promos' ] );
        add_action( 'wp',                                 [ $this, 'auto_apply_remove_promos' ], 20 );
        // Order completed – analytics + referral rewards
        add_action( 'woocommerce_order_status_completed',  [ $this, 'on_order_completed' ] );
        add_action( 'woocommerce_order_status_processing', [ $this, 'on_order_completed' ] );
        // Buy X Get Same sync — auto-add/remove free items for buy_x_get_same promos
        add_action( 'wp',                                  [ $this, 'sync_buy_x_get_same' ], 22 );
        add_action( 'woocommerce_cart_updated',            [ $this, 'sync_buy_x_get_same' ] );
        // Auto Sample sync
        add_action( 'wp',                                  [ $this, 'sync_auto_samples' ], 21 );
        // Zero sample prices during calculation
        add_action( 'woocommerce_before_calculate_totals', [ $this, 'zero_sample_prices' ], 11 );
        // Inject sage_code as a Miscellaneous charge in the ERP order payload
        add_filter( 'cfw_modify_erp_so_payload', [ $this, 'inject_sage_promo_code_line_item' ], 10, 2 );
    }

    // ── WooCommerce coupon creation / update ──────────────────────────────────

    public function create_wc_coupon( $promo_id ) {
        $promo = LLP_Promotion::get_instance()->get( $promo_id );
        if ( ! $promo ) return false;

        $coupon = new WC_Coupon();
        $this->populate_coupon( $coupon, $promo );
        $coupon->save();

        return $coupon->get_id();
    }

    public function update_wc_coupon( $coupon_id, $promo ) {
        $coupon = new WC_Coupon( $coupon_id );
        if ( ! $coupon->get_id() ) return false;
        $this->populate_coupon( $coupon, $promo );
        $coupon->save();
        return true;
    }

    private function populate_coupon( WC_Coupon $coupon, $promo ) {
        $pm = LLP_Promotion::get_instance();

        // Map type → WC discount type
        $wc_type = 'percent';
        if ( in_array( $promo->type, [ 'free_shipping', 'affiliate', 'tiered_volume', 'gift_with_purchase', 'bundle', 'loyalty', 'referral', 'moq_reward', 'spend_save', 'event_code', 'buy_x_pay_y', 'buy_x_pay_y_get_z', 'buy_combo_get_y', 'brand_gwp', 'crosssell', 'category_discount', 'flash_sale', 'exact_qty_deal', 'cashback', 'birthday', 'progressive_loyalty', 'deposit', 'auto_sample', 'buy_x_get_same' ], true ) ) {
            $wc_type = 'fixed_cart'; // amount=0, logic applied via hooks
        } elseif ( $promo->type === 'buy_x_get_y' ) {
            $wc_type = 'percent';
        } elseif ( $promo->discount_type === 'fixed' ) {
            $wc_type = 'fixed_cart';
        }

        $coupon->set_code( strtolower( $promo->promo_code ) );
        $coupon->set_description( $promo->description ?: $promo->name );
        $coupon->set_discount_type( $wc_type );
        $coupon->set_amount( in_array( $promo->type, [ 'free_shipping', 'affiliate', 'tiered_volume', 'gift_with_purchase', 'bundle', 'loyalty', 'referral', 'moq_reward', 'spend_save', 'event_code', 'buy_x_pay_y', 'buy_x_pay_y_get_z', 'buy_combo_get_y', 'brand_gwp', 'crosssell', 'category_discount', 'flash_sale', 'exact_qty_deal', 'cashback', 'birthday', 'progressive_loyalty', 'deposit', 'auto_sample', 'buy_x_get_same' ], true ) ? 0 : $promo->discount_value );
        $coupon->set_free_shipping( (bool) $promo->free_shipping || $promo->type === 'free_shipping' );

        // Date limits
        if ( ! $promo->is_unlimited && $promo->end_date ) {
            $coupon->set_date_expires( strtotime( $promo->end_date ) );
        } else {
            $coupon->set_date_expires( 0 );
        }

        // Usage limits
        if ( $promo->usage_type === 'limited' && $promo->usage_limit ) {
            $coupon->set_usage_limit( $promo->usage_limit );
        }
        if ( in_array( $promo->usage_type, [ 'first_order', 'single_use' ], true ) ) {
            $coupon->set_usage_limit_per_user( 1 );
        }

        // Minimum spend
        if ( $promo->discount_after_amount > 0 ) {
            $coupon->set_minimum_amount( $promo->discount_after_amount );
        }

        // Conjunction
        $coupon->set_individual_use( ! (bool) $promo->conjunction );

        // Included products
        if ( ! $promo->applies_to_all && in_array( $promo->type, [ 'discount', 'amount', 'tiered_volume', 'bundle' ], true ) ) {
            $product_ids = $pm->get_product_ids_for_promotion( $promo->id, 'qualifying' );
            if ( $product_ids ) {
                $coupon->set_product_ids( $product_ids );
            }
        }

        // Excluded products
        $excluded_ids = $pm->get_product_ids_for_promotion( $promo->id, 'excluded' );
        if ( $excluded_ids ) {
            $coupon->set_excluded_product_ids( $excluded_ids );
        }

        // Specific customer restriction — always set (empty array clears any previously saved restrictions)
        $customers = $pm->get_customers( $promo->id );
        if ( $customers ) {
            $emails = array_filter( wp_list_pluck( $customers, 'email' ) );
            $coupon->set_email_restrictions( $emails );
        } else {
            $coupon->set_email_restrictions( [] );
        }
    }

    // ── Coupon validation ─────────────────────────────────────────────────────

    public function validate_coupon( $valid, WC_Coupon $coupon, WC_Discounts $discounts ) {
        if ( ! $valid ) return $valid;
        // On single product pages, skip LLP's custom validation entirely.
        // WooCommerce can still run its own built-in checks; our extra checks
        // (qty gates, bundle groups, etc.) re-run properly on cart/checkout.
        // Throwing exceptions here on product pages causes WC to remove the
        // coupon and add error notices that can displace WoodMart's add-to-cart.
        if ( is_product() ) return $valid;

        $promo = LLP_Promotion::get_instance()->get_by_code( $coupon->get_code() );
        if ( ! $promo ) return $valid;

        $pm = LLP_Promotion::get_instance();

        // Ensure WC coupon email restrictions reflect current promo state.
        // Stale post-meta from a previous save (when customers were set, then removed)
        // would cause WooCommerce to reject valid customers with a "valid email" error.
        $current_customers = $pm->get_customers( $promo->id );
        if ( ! $current_customers ) {
            $coupon->set_email_restrictions( [] );
        }

        // Status
        if ( 'active' !== $promo->status ) {
            throw new Exception( __( 'This promotion is not currently active.', 'lime-light-promotions' ) );
        }

        // Start date — block promos whose start date hasn't arrived yet
        if ( ! empty( $promo->start_date ) && strtotime( $promo->start_date ) > current_time( 'timestamp' ) ) {
            throw new Exception( __( 'This promotion is not available yet.', 'lime-light-promotions' ) );
        }

        // Visibility
        if ( $promo->visibility === 'logged_in' && ! is_user_logged_in() ) {
            throw new Exception( __( 'This promotion is only available to logged-in customers.', 'lime-light-promotions' ) );
        }
        if ( $promo->visibility === 'guest' && is_user_logged_in() ) {
            throw new Exception( __( 'This promotion is only available to guest customers.', 'lime-light-promotions' ) );
        }
        if ( str_starts_with( $promo->visibility, 'role_' ) ) {
            $required_role = substr( $promo->visibility, 5 );
            if ( ! is_user_logged_in() || ! in_array( $required_role, wp_get_current_user()->roles, true ) ) {
                throw new Exception( __( 'This promotion is not available for your account type.', 'lime-light-promotions' ) );
            }
        }

        // Role restriction
        $allowed_roles = $pm->decode_json_field( $promo->roles );
        if ( $allowed_roles && is_user_logged_in() ) {
            $user = wp_get_current_user();
            if ( empty( array_intersect( $user->roles, $allowed_roles ) ) ) {
                throw new Exception( __( 'This promotion is not available for your account type.', 'lime-light-promotions' ) );
            }
        }

        // Province restriction
        $allowed_provinces = $pm->decode_json_field( $promo->provinces );
        if ( $allowed_provinces ) {
            $customer_state = WC()->customer ? WC()->customer->get_billing_state() : '';
            if ( $customer_state && ! in_array( $customer_state, $allowed_provinces, true ) ) {
                throw new Exception( __( 'This promotion is not available in your province.', 'lime-light-promotions' ) );
            }
        }

        // Price list restriction (Sage price list synced via commercebuild)
        if ( ! LLP_Promotion::user_passes_price_list( $promo ) ) {
            throw new Exception( __( 'This promotion is not available for your account.', 'lime-light-promotions' ) );
        }

        // Single-use
        if ( $promo->usage_type === 'single_use' ) {
            $email = $this->get_current_email();
            if ( $email && $pm->has_single_use_been_used( $promo->id, $email ) ) {
                throw new Exception( __( 'You have already used this promotion.', 'lime-light-promotions' ) );
            }
        }

        // First order
        if ( $promo->usage_type === 'first_order' && is_user_logged_in() ) {
            $orders = wc_get_orders( [ 'customer' => get_current_user_id(), 'limit' => 1, 'status' => [ 'completed', 'processing' ] ] );
            if ( ! empty( $orders ) ) {
                throw new Exception( __( 'This promotion is only valid on your first order.', 'lime-light-promotions' ) );
            }
        }

        // ── Type-specific validation ──────────────────────────────────────────

        switch ( $promo->type ) {

            case 'buy_x_get_y':
                $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                $qty = $this->count_cart_items_matching_skus( $qualifying_skus );
                if ( $qty < (int) $promo->buy_quantity ) {
                    throw new Exception( sprintf(
                        __( 'You need at least %d qualifying items to use this promotion. You currently have %d.', 'lime-light-promotions' ),
                        $promo->buy_quantity, $qty
                    ) );
                }
                break;

            case 'buy_combo_get_y':
                // Every qualifying group must have its required quantity in the cart
                $qual_groups = $pm->get_qualifying_groups( $promo->id, 1 );
                foreach ( $qual_groups as $gi => $group ) {
                    $qty = $this->count_cart_items_matching_skus( $group['skus'] );
                    if ( $qty < $group['quantity'] ) {
                        throw new Exception( sprintf(
                            __( 'You need at least %d items from qualifying group %d to use this promotion.', 'lime-light-promotions' ),
                            $group['quantity'], $gi + 1
                        ) );
                    }
                }
                break;

            case 'buy_x_pay_y':
                $buy_qty = max( 1, (int) $promo->buy_quantity );
                if ( ! $promo->applies_to_all ) {
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qty = $this->count_cart_items_matching_skus( $qualifying_skus );
                } else {
                    $qty = $this->get_total_cart_qty( WC()->cart );
                }
                if ( $qty < $buy_qty ) {
                    throw new Exception( sprintf(
                        __( 'Add at least %d qualifying items to your cart to use this promotion. You currently have %d.', 'lime-light-promotions' ),
                        $buy_qty, $qty
                    ) );
                }
                break;

            case 'tiered_volume':
                // At least 1 qualifying item needed to apply the code
                if ( ! $promo->applies_to_all ) {
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qty = $this->count_cart_items_matching_skus( $qualifying_skus );
                    if ( $qty < 1 ) {
                        throw new Exception( __( 'Add qualifying products to your cart before applying this code.', 'lime-light-promotions' ) );
                    }
                }
                break;

            case 'bundle':
                // Multi-group bundle: each group must meet its required quantity
                if ( ! empty( $promo->qualifying_group_quantities ) ) {
                    $qual_groups = $pm->get_qualifying_groups( $promo->id, 1 );
                    foreach ( $qual_groups as $gi => $group ) {
                        $qty = $this->count_cart_items_matching_skus( $group['skus'] );
                        if ( $qty < $group['quantity'] ) {
                            throw new Exception( sprintf(
                                __( 'You need at least %d item(s) from bundle group %d to use this promotion. You currently have %d.', 'lime-light-promotions' ),
                                $group['quantity'], $gi + 1, $qty
                            ) );
                        }
                    }
                } else {
                    // Flat bundle: all specified SKUs must be present (any quantity)
                    $bundle_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    if ( $bundle_skus ) {
                        $cart_skus = $this->get_cart_skus();
                        $missing   = array_diff( $bundle_skus, $cart_skus );
                        if ( $missing ) {
                            throw new Exception( sprintf(
                                __( 'Your cart is missing bundle items: %s', 'lime-light-promotions' ),
                                implode( ', ', $missing )
                            ) );
                        }
                    }
                }
                break;

            case 'gift_with_purchase':
                $threshold = (float) $promo->gift_threshold;
                if ( $threshold > 0 ) {
                    $cart_subtotal = WC()->cart ? (float) WC()->cart->get_subtotal() : 0;
                    if ( $cart_subtotal < $threshold ) {
                        throw new Exception( sprintf(
                            __( 'Spend R%.2f to qualify for a free gift. Your cart is currently R%.2f.', 'lime-light-promotions' ),
                            $threshold, $cart_subtotal
                        ) );
                    }
                }
                break;

            case 'loyalty':
                $email = $this->get_current_email();
                if ( ! $email ) {
                    throw new Exception( __( 'Please log in or enter your email at checkout to use this loyalty code.', 'lime-light-promotions' ) );
                }
                $nth    = (int) $promo->loyalty_nth_order;
                $window = $promo->loyalty_window ?: 'all_time';
                $count  = $pm->get_customer_order_count( $email, $window );
                // The code is valid on the Nth order (count is completed orders BEFORE this one)
                // So if loyalty_nth_order = 5, they need exactly 4 prior completed orders
                if ( $nth > 0 && ( $count + 1 ) !== $nth ) {
                    throw new Exception( sprintf(
                        __( 'This loyalty code is valid on your %d%s order. You have placed %d order(s).', 'lime-light-promotions' ),
                        $nth, $this->ordinal_suffix( $nth ), $count
                    ) );
                }
                break;

            case 'referral':
                // The referrer must not use their own code
                $referrer_email = $promo->referral_referrer_email;
                $current_email  = $this->get_current_email();
                if ( $referrer_email && $current_email && strtolower( $current_email ) === strtolower( $referrer_email ) ) {
                    throw new Exception( __( 'You cannot use your own referral code.', 'lime-light-promotions' ) );
                }
                // Must be a first order (new customer)
                if ( is_user_logged_in() ) {
                    $orders = wc_get_orders( [ 'customer' => get_current_user_id(), 'limit' => 1, 'status' => [ 'completed', 'processing' ] ] );
                    if ( ! empty( $orders ) ) {
                        throw new Exception( __( 'This referral code is only valid for new customers placing their first order.', 'lime-light-promotions' ) );
                    }
                }
                break;

            case 'moq_reward':
                // Must meet minimum order quantity
                $min_qty = (int) ( $promo->moq_min_qty ?: $promo->buy_quantity );
                if ( $min_qty > 0 ) {
                    if ( $promo->applies_to_all ) {
                        $qty = $this->get_total_cart_qty( WC()->cart );
                    } else {
                        $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                        $qty = $this->count_cart_items_matching_skus( $qualifying_skus );
                    }
                    if ( $qty < $min_qty ) {
                        throw new Exception( sprintf(
                            __( 'Add at least %d qualifying items to your cart to unlock this reward. You currently have %d.', 'lime-light-promotions' ),
                            $min_qty, $qty
                        ) );
                    }
                }
                break;

            case 'spend_save':
                // At least one tier must match the current cart value
                $cart_value = WC()->cart ? (float) WC()->cart->get_subtotal() : 0;
                $tier = $pm->resolve_spend_save_tier( $promo->id, $cart_value );
                if ( ! $tier ) {
                    $tiers = $pm->get_spend_save_tiers( $promo->id );
                    $min   = ! empty( $tiers ) ? $tiers[0]['min_value'] : 0;
                    throw new Exception( sprintf(
                        __( 'Spend at least R%.2f to unlock this Spend & Save promotion. Your cart is currently R%.2f.', 'lime-light-promotions' ),
                        $min, $cart_value
                    ) );
                }
                break;

            case 'event_code':
                // Event codes enforce single-use per email — validated by the single_use block above.
                // Additional role/date restrictions are handled by the standard role + date expiry checks.
                break;

            case 'flash_sale':
                // Check day of week and time window
                $days = ! empty( $promo->flash_sale_days ) ? (array) json_decode( $promo->flash_sale_days, true ) : [];
                if ( $days ) {
                    $current_day = strtolower( date( 'D' ) ); // mon, tue, wed...
                    if ( ! in_array( $current_day, $days, true ) ) {
                        throw new Exception( __( 'This flash sale is not active today.', 'lime-light-promotions' ) );
                    }
                }
                $start = $promo->flash_sale_start_time;
                $end   = $promo->flash_sale_end_time;
                if ( $start && $end ) {
                    $now_time = date( 'H:i' );
                    if ( $now_time < $start || $now_time > $end ) {
                        throw new Exception( sprintf(
                            __( 'This flash sale is only active between %s and %s.', 'lime-light-promotions' ),
                            $start, $end
                        ) );
                    }
                }
                break;

            case 'exact_qty_deal':
                $exact = (int) $promo->exact_qty;
                if ( $exact > 0 ) {
                    if ( $promo->applies_to_all ) {
                        $qty = $this->get_total_cart_qty( WC()->cart );
                    } else {
                        $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                        $qty = $this->count_cart_items_matching_skus( $qualifying_skus );
                    }
                    if ( $qty !== $exact ) {
                        throw new Exception( sprintf(
                            __( 'This promotion requires exactly %d qualifying items. You have %d.', 'lime-light-promotions' ),
                            $exact, $qty
                        ) );
                    }
                }
                break;

            case 'birthday':
                if ( ! is_user_logged_in() ) {
                    throw new Exception( __( 'Please log in to use your birthday discount.', 'lime-light-promotions' ) );
                }
                $field    = sanitize_key( $promo->birthday_field ?: 'llp_birthday' );
                $birthday = get_user_meta( get_current_user_id(), $field, true );
                if ( ! $birthday ) {
                    throw new Exception( __( 'No birthday on file. Please add your birthday in your account to use this promotion.', 'lime-light-promotions' ) );
                }
                $birth_month   = (int) date( 'm', strtotime( $birthday ) );
                $current_month = (int) date( 'm' );
                if ( $birth_month !== $current_month ) {
                    throw new Exception( __( 'This discount is only valid during your birthday month.', 'lime-light-promotions' ) );
                }
                break;

            case 'progressive_loyalty':
                if ( ! is_user_logged_in() ) {
                    throw new Exception( __( 'Please log in to use your loyalty discount.', 'lime-light-promotions' ) );
                }
                $email      = wp_get_current_user()->user_email;
                $order_count = $pm->get_customer_order_count( $email, 'all_time' );
                $tier = $pm->resolve_progressive_tier( $promo->id, $order_count );
                if ( ! $tier ) {
                    throw new Exception( __( 'You have not yet reached the required order count for this loyalty discount.', 'lime-light-promotions' ) );
                }
                break;

            case 'deposit':
                $pct = (float) $promo->deposit_percentage;
                if ( $pct <= 0 || $pct >= 100 ) {
                    throw new Exception( __( 'Invalid deposit configuration.', 'lime-light-promotions' ) );
                }
                break;

            case 'crosssell':
                // Trigger: at least one qualifying SKU in cart
                $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                if ( $qualifying_skus ) {
                    $cart_skus = $this->get_cart_skus();
                    if ( empty( array_intersect( $qualifying_skus, $cart_skus ) ) ) {
                        throw new Exception( __( 'Add a qualifying trigger product to your cart to use this promotion.', 'lime-light-promotions' ) );
                    }
                }
                break;

            case 'category_discount':
                // At least one product from a qualifying category must be in cart
                $qualifying_categories = ! empty( $promo->qualifying_categories )
                    ? (array) json_decode( $promo->qualifying_categories, true ) : [];
                if ( $qualifying_categories && WC()->cart ) {
                    $found = false;
                    foreach ( WC()->cart->get_cart() as $item ) {
                        $product_id = $item['data']->get_id();
                        $cats = wp_get_post_terms( $product_id, 'product_cat', [ 'fields' => 'ids' ] );
                        if ( ! empty( array_intersect( $qualifying_categories, $cats ) ) ) {
                            $found = true;
                            break;
                        }
                    }
                    if ( ! $found ) {
                        throw new Exception( __( 'No qualifying category products found in your cart.', 'lime-light-promotions' ) );
                    }
                }
                break;

            case 'brand_gwp':
                $threshold = (float) $promo->gift_threshold;
                if ( $threshold > 0 && WC()->cart ) {
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $brand_subtotal  = $this->get_qualifying_subtotal( WC()->cart, $qualifying_skus );
                    if ( $brand_subtotal < $threshold ) {
                        throw new Exception( sprintf(
                            __( 'Spend R%.2f on qualifying brand products to unlock this gift. Your qualifying spend is R%.2f.', 'lime-light-promotions' ),
                            $threshold, $brand_subtotal
                        ) );
                    }
                }
                break;

            case 'cashback':
            case 'auto_sample':
                // No special cart validation needed
                break;

            case 'buy_x_get_same':
                // At least one qualifying SKU in any group must have qty >= that group's buy_quantity
                $qual_groups   = $pm->get_qualifying_groups( $promo->id, max( 1, (int) $promo->buy_quantity ) );
                $sku_qualifies = false;
                foreach ( $qual_groups as $group ) {
                    $group_buy_qty = max( 1, (int) $group['quantity'] );
                    foreach ( $group['skus'] as $q_sku ) {
                        if ( $this->count_cart_items_matching_skus( [ $q_sku ] ) >= $group_buy_qty ) {
                            $sku_qualifies = true;
                            break 2;
                        }
                    }
                }
                if ( ! $sku_qualifies ) {
                    $min_qty = ! empty( $qual_groups ) ? $qual_groups[0]['quantity'] : max( 1, (int) $promo->buy_quantity );
                    throw new Exception( sprintf(
                        __( 'Add at least %d of the same qualifying item to your cart to use this promotion.', 'lime-light-promotions' ),
                        $min_qty
                    ) );
                }
                break;
        }

        return $valid;
    }

    // ── Cart fee application (tiered discount as a fee) ───────────────────────

    public function apply_cart_fees( WC_Cart $cart ) {
        $applied_codes = $cart->get_applied_coupons();

        foreach ( $applied_codes as $code ) {
            $promo = LLP_Promotion::get_instance()->get_by_code( $code );
            if ( ! $promo ) continue;

            // ── Tiered Volume ─────────────────────────────────────────────────
            if ( $promo->type === 'tiered_volume' ) {
                $pm = LLP_Promotion::get_instance();

                // Count qualifying items
                if ( $promo->applies_to_all ) {
                    $qty = $this->get_total_cart_qty( $cart );
                } else {
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qty = $this->count_cart_items_matching_skus( $qualifying_skus );
                }

                $tier = $pm->resolve_tier( $promo->id, $qty );
                if ( ! $tier ) continue;

                // Percentage tiers: prices are modified directly by force_llp_pct_discount_prices — no fee needed.
                // Fixed-amount tiers still use a cart fee.
                if ( $tier['discount_type'] !== 'percentage' ) {
                    $discount = (float) $tier['discount_value'];
                    if ( $discount > 0 ) {
                        $cart->add_fee(
                            sprintf( __( '%s – Tier Discount (R%s off)', 'lime-light-promotions' ),
                                $promo->name,
                                number_format( $discount, 2 )
                            ),
                            -$discount,
                            false
                        );
                    }
                }
            }

            // ── MOQ Reward – flat reward once min qty is met ──────────────────
            if ( $promo->type === 'moq_reward' ) {
                $pm = LLP_Promotion::get_instance();
                $min_qty = (int) ( $promo->moq_min_qty ?: $promo->buy_quantity );

                if ( $promo->applies_to_all ) {
                    $qty = $this->get_total_cart_qty( $cart );
                } else {
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qty = $this->count_cart_items_matching_skus( $qualifying_skus );
                }

                if ( $min_qty > 0 && $qty >= $min_qty ) {
                    // Percentage: prices modified directly by force_llp_pct_discount_prices — no fee.
                    if ( $promo->discount_type !== 'percentage' ) {
                        $discount = (float) $promo->discount_value;
                        if ( $discount > 0 ) {
                            $cart->add_fee(
                                sprintf( __( '%s – MOQ Reward (R%s off)', 'lime-light-promotions' ),
                                    $promo->name,
                                    number_format( $discount, 2 )
                                ),
                                -$discount,
                                false
                            );
                        }
                    }
                }
            }

            // ── Spend & Save – tiered by cart value ───────────────────────────
            if ( $promo->type === 'spend_save' ) {
                $pm         = LLP_Promotion::get_instance();
                $cart_value = (float) $cart->get_subtotal();
                $tier       = $pm->resolve_spend_save_tier( $promo->id, $cart_value );
                if ( $tier ) {
                    // Percentage: prices modified directly by force_llp_pct_discount_prices — no fee.
                    if ( $tier['discount_type'] !== 'percentage' ) {
                        $discount = (float) $tier['discount_value'];
                        if ( $discount > 0 ) {
                            $cart->add_fee(
                                sprintf( __( '%s – Spend & Save (R%s off)', 'lime-light-promotions' ),
                                    $promo->name,
                                    number_format( $discount, 2 )
                                ),
                                -$discount,
                                false
                            );
                        }
                    }
                }
            }

            // ── Bundle Discount ────────────────────────────────────────────────
            // Percentage bundles: item prices are modified directly by LLP_Public::force_bundle_discount_prices()
            // so no fee is needed — it would cause a double discount.
            // Fixed-amount bundles: still handled as a cart fee here.
            if ( $promo->type === 'bundle' && (float) $promo->discount_value > 0
                && $promo->discount_type !== 'percentage' ) {
                $discount = (float) $promo->discount_value;
                if ( $discount > 0 ) {
                    $cart->add_fee(
                        sprintf(
                            /* translators: 1: promo name  2: fixed discount amount */
                            __( '%1$s – R%2$s Bundle Discount', 'lime-light-promotions' ),
                            $promo->name,
                            number_format( $discount, 2 )
                        ),
                        -$discount,
                        false
                    );
                }
            }

            // ── Buy X Pay Y – customer pays a fixed rand amount for the set ──
            if ( $promo->type === 'buy_x_pay_y' ) {
                $pm        = LLP_Promotion::get_instance();
                $buy_qty   = max( 1, (int) $promo->buy_quantity );
                $pay_price = (float) $promo->discount_value; // fixed rand amount per set
                if ( $pay_price > 0 ) {
                    $qualifying_skus = $promo->applies_to_all ? null
                        : wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );

                    // Build [cart_item_key, unit_price] pairs so we can tag items after sorting.
                    // Each unit in a multi-qty cart item gets its own entry.
                    $unit_entries = []; // [ [key, price], ... ]
                    foreach ( $cart->get_cart() as $key => $item ) {
                        if ( ! empty( $item['llp_free_item'] ) ) continue;
                        if ( $qualifying_skus !== null ) {
                            $sku = $item['data']->get_sku();
                            if ( ! in_array( $sku, $qualifying_skus, true ) ) continue;
                        }
                        $price = (float) $item['data']->get_price();
                        for ( $i = 0; $i < (int) $item['quantity']; $i++ ) {
                            $unit_entries[] = [ 'key' => $key, 'price' => $price ];
                        }
                    }

                    $total_qty = count( $unit_entries );
                    $sets      = (int) floor( $total_qty / $buy_qty );
                    if ( $sets < 1 ) continue;

                    $apply_sets = ! empty( $promo->allow_stacking ) ? $sets : 1;

                    // Sort descending by price so we discount the most expensive items first
                    usort( $unit_entries, fn( $a, $b ) => $b['price'] <=> $a['price'] );
                    $included    = array_slice( $unit_entries, 0, $apply_sets * $buy_qty );
                    $items_total = array_sum( array_column( $included, 'price' ) );
                    $total_due   = $apply_sets * $pay_price;
                    $discount    = $items_total - $total_due;

                    // Tag each cart item with: how many of its units are in the promo set
                    // and the effective promo unit price. Units NOT in the set stay at normal
                    // price. stamp_order_line_item_for_sage() uses both values to compute a
                    // blended order-item total so Sage receives the correct per-line amount.
                    $effective_unit_price = round( $pay_price / $buy_qty, 4 );
                    $included_counts = []; // key => number of units in promo set
                    foreach ( $included as $entry ) {
                        $included_counts[ $entry['key'] ] = ( $included_counts[ $entry['key'] ] ?? 0 ) + 1;
                    }
                    foreach ( $included_counts as $k => $inc_qty ) {
                        $cart->cart_contents[ $k ]['_llp_bxpy_unit_price']   = $effective_unit_price;
                        $cart->cart_contents[ $k ]['_llp_bxpy_included_qty'] = $inc_qty;
                        $cart->cart_contents[ $k ]['_llp_bxpy_normal_price'] = $cart->cart_contents[ $k ]['data']->get_price();
                    }

                    if ( $discount > 0 ) {
                        $cart->add_fee(
                            sprintf(
                                /* translators: 1: promo name  2: buy quantity  3: pay price  4: sets applied */
                                _n(
                                    '%1$s – Buy %2$d for R%3$s',
                                    '%1$s – Buy %2$d for R%3$s (×%4$d)',
                                    $apply_sets,
                                    'lime-light-promotions'
                                ),
                                $promo->name,
                                $buy_qty,
                                number_format( $pay_price, 2 ),
                                $apply_sets
                            ),
                            -$discount,
                            false
                        );
                    }
                }
            }

            // ── Buy X Pay Y Get Z Free – price discount + free item deduction ────────────
            if ( $promo->type === 'buy_x_pay_y_get_z' ) {
                $pm        = LLP_Promotion::get_instance();
                $buy_qty   = max( 1, (int) $promo->buy_quantity );
                $pay_price = (float) $promo->discount_value;
                if ( $pay_price > 0 ) {
                    $qualifying_skus = $promo->applies_to_all ? null
                        : wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );

                    $unit_entries = [];
                    foreach ( $cart->get_cart() as $key => $item ) {
                        if ( ! empty( $item['llp_free_item'] ) ) continue;
                        if ( $qualifying_skus !== null ) {
                            $sku = $item['data']->get_sku();
                            if ( ! in_array( $sku, $qualifying_skus, true ) ) continue;
                        }
                        $price = (float) $item['data']->get_price();
                        for ( $i = 0; $i < (int) $item['quantity']; $i++ ) {
                            $unit_entries[] = [ 'key' => $key, 'price' => $price ];
                        }
                    }

                    $total_qty = count( $unit_entries );
                    $sets      = (int) floor( $total_qty / $buy_qty );
                    if ( $sets >= 1 ) {
                        $apply_sets = ! empty( $promo->allow_stacking ) ? $sets : 1;
                        usort( $unit_entries, fn( $a, $b ) => $b['price'] <=> $a['price'] );
                        $included    = array_slice( $unit_entries, 0, $apply_sets * $buy_qty );
                        $items_total = array_sum( array_column( $included, 'price' ) );
                        $total_due   = $apply_sets * $pay_price;
                        $discount    = $items_total - $total_due;

                        // Tag included cart items with promo price and included unit count.
                        $effective_unit_price = round( $pay_price / $buy_qty, 4 );
                        $included_counts = [];
                        foreach ( $included as $entry ) {
                            $included_counts[ $entry['key'] ] = ( $included_counts[ $entry['key'] ] ?? 0 ) + 1;
                        }
                        foreach ( $included_counts as $k => $inc_qty ) {
                            $cart->cart_contents[ $k ]['_llp_bxpy_unit_price']   = $effective_unit_price;
                            $cart->cart_contents[ $k ]['_llp_bxpy_included_qty'] = $inc_qty;
                            $cart->cart_contents[ $k ]['_llp_bxpy_normal_price'] = $cart->cart_contents[ $k ]['data']->get_price();
                        }

                        if ( $discount > 0 ) {
                            $cart->add_fee(
                                sprintf(
                                    _n( '%1$s – Buy %2$d for R%3$s', '%1$s – Buy %2$d for R%3$s (×%4$d)', $apply_sets, 'lime-light-promotions' ),
                                    $promo->name, $buy_qty, number_format( $pay_price, 2 ), $apply_sets
                                ),
                                -$discount, false
                            );
                        }
                    }
                }
                // Deduct free item cost (same as buy_x_get_y)
                $free_discount = 0.0;
                foreach ( $cart->get_cart() as $item ) {
                    if ( isset( $item['llp_free_item'], $item['llp_promo_id'] )
                        && $item['llp_free_item']
                        && (int) $item['llp_promo_id'] === (int) $promo->id ) {
                        $price = (float) $item['data']->get_price();
                        if ( $price > 0 ) {
                            $free_discount += $price * (int) $item['quantity'];
                        }
                    }
                }
                if ( $free_discount > 0 ) {
                    $cart->add_fee(
                        sprintf( __( '%s – Free Item', 'lime-light-promotions' ), $promo->name ),
                        -$free_discount, false
                    );
                }
            }

            // ── Buy X Get Y / Buy Combo Get Y / Buy X Get Same – deduct free item cost ────
            // Reading get_price() here (after woocommerce_before_calculate_totals ran):
            // • If force_free_item_zero_price() zeroed it → get_price()=0 → no fee (no double-discount)
            // • If a theme/plugin filter overrode the zero → get_price()=regular price → fee compensates
            if ( $promo->type === 'buy_x_get_y' || $promo->type === 'buy_combo_get_y' || $promo->type === 'buy_x_get_same' ) {
                $free_discount = 0.0;
                foreach ( $cart->get_cart() as $item ) {
                    if ( isset( $item['llp_free_item'], $item['llp_promo_id'] )
                        && $item['llp_free_item']
                        && (int) $item['llp_promo_id'] === (int) $promo->id ) {
                        $price = (float) $item['data']->get_price();
                        if ( $price > 0 ) {
                            $free_discount += $price * (int) $item['quantity'];
                        }
                    }
                }
                if ( $free_discount > 0 ) {
                    $cart->add_fee(
                        sprintf( __( '%s – Free Item', 'lime-light-promotions' ), $promo->name ),
                        -$free_discount,
                        false
                    );
                }
            }

            // ── Cross-sell Discount ────────────────────────────────────────────
            if ( $promo->type === 'crosssell' ) {
                $pm              = LLP_Promotion::get_instance();
                $trigger_skus    = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                $target_skus     = wp_list_pluck( $pm->get_products( $promo->id, 'target' ), 'sku' );
                $cart_skus       = $this->get_cart_skus();
                if ( ! empty( array_intersect( $trigger_skus, $cart_skus ) ) && $target_skus
                    && $promo->discount_type !== 'percentage' ) {
                    // Percentage: handled by force_llp_pct_discount_prices (unit price). Fixed: fee.
                    $discount = (float) $promo->discount_value;
                    if ( $discount > 0 ) {
                        $cart->add_fee(
                            sprintf( __( '%s – Cross-sell Discount', 'lime-light-promotions' ), $promo->name ),
                            -$discount, false
                        );
                    }
                }
            }

            // ── Category Discount ──────────────────────────────────────────────
            if ( $promo->type === 'category_discount' && $promo->discount_type !== 'percentage' ) {
                // Percentage: handled by force_llp_pct_discount_prices. Fixed: fee.
                $qualifying_categories = ! empty( $promo->qualifying_categories )
                    ? (array) json_decode( $promo->qualifying_categories, true ) : [];
                $cat_subtotal = 0.0;
                foreach ( $cart->get_cart() as $item ) {
                    if ( ! empty( $item['llp_free_item'] ) ) continue;
                    $product_id = $item['data']->get_id();
                    $cats = wp_get_post_terms( $product_id, 'product_cat', [ 'fields' => 'ids' ] );
                    if ( ! empty( array_intersect( $qualifying_categories, $cats ) ) ) {
                        $cat_subtotal += (float) $item['data']->get_price() * (int) $item['quantity'];
                    }
                }
                if ( $cat_subtotal > 0 ) {
                    $discount = (float) $promo->discount_value;
                    if ( $discount > 0 ) {
                        $cart->add_fee(
                            sprintf( __( '%s – Category Discount', 'lime-light-promotions' ), $promo->name ),
                            -$discount, false
                        );
                    }
                }
            }

            // ── Flash Sale ─────────────────────────────────────────────────────
            if ( $promo->type === 'flash_sale' && $promo->discount_type !== 'percentage' ) {
                // Percentage: handled by force_llp_pct_discount_prices. Fixed: fee.
                $pm = LLP_Promotion::get_instance();
                $qualifying_skus = $promo->applies_to_all ? [] : wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                $subtotal        = $promo->applies_to_all ? $cart->get_subtotal() : $this->get_qualifying_subtotal( $cart, $qualifying_skus );
                $discount        = (float) $promo->discount_value;
                if ( $discount > 0 ) {
                    $cart->add_fee(
                        sprintf( __( '%s – Flash Sale', 'lime-light-promotions' ), $promo->name ),
                        -min( $discount, $subtotal ), false
                    );
                }
            }

            // ── Exact Quantity Deal ────────────────────────────────────────────
            if ( $promo->type === 'exact_qty_deal' && $promo->discount_type !== 'percentage' ) {
                // Percentage: handled by force_llp_pct_discount_prices. Fixed: fee.
                $pm = LLP_Promotion::get_instance();
                $qualifying_skus = $promo->applies_to_all ? [] : wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                $subtotal        = $promo->applies_to_all ? $cart->get_subtotal() : $this->get_qualifying_subtotal( $cart, $qualifying_skus );
                $discount        = (float) $promo->discount_value;
                if ( $discount > 0 ) {
                    $cart->add_fee(
                        sprintf( __( '%s – Exact Qty Deal', 'lime-light-promotions' ), $promo->name ),
                        -min( $discount, $subtotal ), false
                    );
                }
            }

            // ── Birthday Discount ──────────────────────────────────────────────
            if ( $promo->type === 'birthday' && $promo->discount_type !== 'percentage' ) {
                // Percentage: handled by force_llp_pct_discount_prices. Fixed: fee.
                $pm = LLP_Promotion::get_instance();
                $qualifying_skus = $promo->applies_to_all ? [] : wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                $subtotal        = $promo->applies_to_all ? $cart->get_subtotal() : $this->get_qualifying_subtotal( $cart, $qualifying_skus );
                $discount        = (float) $promo->discount_value;
                if ( $discount > 0 ) {
                    $cart->add_fee(
                        sprintf( __( '%s – Birthday Discount', 'lime-light-promotions' ), $promo->name ),
                        -min( $discount, $subtotal ), false
                    );
                }
            }

            // ── Progressive Loyalty ────────────────────────────────────────────
            if ( $promo->type === 'progressive_loyalty' && is_user_logged_in() ) {
                $pm          = LLP_Promotion::get_instance();
                $email       = wp_get_current_user()->user_email;
                $order_count = $pm->get_customer_order_count( $email, 'all_time' );
                $tier        = $pm->resolve_progressive_tier( $promo->id, $order_count );
                // Percentage tiers: handled by force_llp_pct_discount_prices. Fixed: fee.
                if ( $tier && $tier['discount_type'] !== 'percentage' ) {
                    $discount = (float) $tier['discount_value'];
                    if ( $discount > 0 ) {
                        $cart->add_fee(
                            sprintf( __( '%s – Loyalty Discount (Tier %d)', 'lime-light-promotions' ), $promo->name, $order_count ),
                            -$discount, false
                        );
                    }
                }
            }

            // ── Deposit / Pre-order ────────────────────────────────────────────
            if ( $promo->type === 'deposit' ) {
                $pct = (float) $promo->deposit_percentage;
                if ( $pct > 0 && $pct < 100 ) {
                    $subtotal = $cart->get_subtotal();
                    $remainder = $subtotal * ( ( 100 - $pct ) / 100 );
                    if ( $remainder > 0 ) {
                        $cart->add_fee(
                            sprintf( __( '%s – Deposit (%.0f%% now, balance due before dispatch)', 'lime-light-promotions' ), $promo->name, $pct ),
                            -$remainder, false
                        );
                    }
                }
            }

            // ── Cashback – cart notice only, no cart discount ──────────────────
            // Actual cashback coupon is generated post-order in on_order_completed()
        }
    }

    // ── GWP: zero prices during cart calculation (no cart mutations) ──────────

    public function zero_gwp_prices( WC_Cart $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        foreach ( $cart->get_cart() as $item ) {
            if ( ! empty( $item['llp_gwp_promo_id'] ) ) {
                $item['data']->set_price( 0 );
            }
        }
    }

    // ── GWP: add/remove gift items when threshold is crossed ─────────────────
    // Hooked on woocommerce_cart_updated and wp so cart mutations happen
    // outside of calculate_totals, preventing session corruption.

    public function sync_gwp_items() {
        static $running = false;
        if ( $running ) return;
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        // Skip during any AJAX request — GWP sync runs only on full page loads
        // (the 'wp' hook below). Running during wc-ajax=add_to_cart would add the
        // GWP product to the mini-cart response, making it appear as if the wrong
        // product was added to cart in themes like WoodMart.
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) return;
        // Skip on single product pages — adding items to cart here can trigger
        // WooCommerce/WoodMart hooks that interfere with the product page rendering.
        if ( is_product() ) return;
        if ( ! WC()->cart ) return;

        $running = true;

        $cart = WC()->cart;
        global $wpdb;
        $now = current_time( 'mysql' );

        $gwp_promos = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}llp_promotions
             WHERE type IN ('gift_with_purchase','brand_gwp') AND status = 'active'
               AND (is_unlimited = 1 OR end_date IS NULL OR end_date >= %s)",
            $now
        ) );

        if ( ! $gwp_promos ) {
            $running = false;
            return;
        }

        // Compute subtotal excluding any GWP items already in cart
        $subtotal = 0;
        foreach ( $cart->get_cart() as $item ) {
            if ( ! empty( $item['llp_gwp_promo_id'] ) ) continue;
            $subtotal += (float) $item['data']->get_price() * (int) $item['quantity'];
        }

        foreach ( $gwp_promos as $promo ) {
            $threshold = (float) $promo->gift_threshold;
            if ( $promo->type === 'brand_gwp' ) {
                $brand_skus     = wp_list_pluck( LLP_Promotion::get_instance()->get_products( $promo->id, 'qualifying' ), 'sku' );
                $brand_subtotal = 0;
                foreach ( $cart->get_cart() as $_item ) {
                    if ( ! empty( $_item['llp_gwp_promo_id'] ) ) continue;
                    if ( in_array( $_item['data']->get_sku(), $brand_skus, true ) ) {
                        $brand_subtotal += (float) $_item['data']->get_price() * (int) $_item['quantity'];
                    }
                }
                $meets_threshold = ( $threshold <= 0 || $brand_subtotal >= $threshold );
            } else {
                $meets_threshold = ( $threshold <= 0 || $subtotal >= $threshold );
            }

            // Find if this promo's gift is already in cart
            $gift_key     = null;
            $gift_in_cart = false;
            foreach ( $cart->get_cart() as $key => $item ) {
                if ( isset( $item['llp_gwp_promo_id'] ) && (int) $item['llp_gwp_promo_id'] === (int) $promo->id ) {
                    $gift_key     = $key;
                    $gift_in_cart = true;
                    break;
                }
            }

            if ( $gift_in_cart && ( ! $meets_threshold || $promo->status !== 'active' ) ) {
                // Threshold no longer met or promo deactivated — remove gift
                $cart->remove_cart_item( $gift_key );
            } elseif ( $meets_threshold && ! $gift_in_cart ) {
                // Threshold met and gift not yet in cart — auto-add
                $free_skus = wp_list_pluck( LLP_Promotion::get_instance()->get_products( $promo->id, 'free' ), 'sku' );
                if ( ! $free_skus ) continue;

                $gift_product_id = wc_get_product_id_by_sku( $free_skus[0] );
                if ( $gift_product_id ) {
                    $cart->add_to_cart( $gift_product_id, 1, 0, [], [
                        'llp_free_item'    => true,
                        'llp_gwp_promo_id' => $promo->id,
                        'llp_promo_id'     => $promo->id,
                    ] );
                }
            }
        }

        $running = false;
    }

    // ── Auto Sample: zero prices during cart calculation ──────────────────────

    public function zero_sample_prices( WC_Cart $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        foreach ( $cart->get_cart() as $item ) {
            if ( ! empty( $item['llp_sample_promo_id'] ) ) {
                $item['data']->set_price( 0 );
            }
        }
    }

    // ── Auto Sample: add/remove sample items ─────────────────────────────────

    public function sync_auto_samples() {
        static $running = false;
        if ( $running ) return;
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) return;
        if ( is_product() ) return;
        if ( ! WC()->cart ) return;

        $running = true;
        $cart    = WC()->cart;
        global $wpdb;
        $now = current_time( 'mysql' );

        $sample_promos = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}llp_promotions
             WHERE type = 'auto_sample' AND status = 'active'
               AND (is_unlimited = 1 OR end_date IS NULL OR end_date >= %s)",
            $now
        ) );

        if ( ! $sample_promos ) { $running = false; return; }

        $pm       = LLP_Promotion::get_instance();
        $subtotal = 0;
        foreach ( $cart->get_cart() as $item ) {
            if ( ! empty( $item['llp_sample_promo_id'] ) ) continue;
            $subtotal += (float) $item['data']->get_price() * (int) $item['quantity'];
        }
        $cart_skus = $this->get_cart_skus();

        foreach ( $sample_promos as $promo ) {
            $trigger = $promo->sample_trigger ?: 'always';

            // Determine if cart qualifies
            $qualifies = false;
            switch ( $trigger ) {
                case 'always':
                    $qualifies = true;
                    break;
                case 'new_customer':
                    if ( is_user_logged_in() ) {
                        $orders = wc_get_orders( [ 'customer' => get_current_user_id(), 'limit' => 1, 'status' => [ 'completed', 'processing' ] ] );
                        $qualifies = empty( $orders );
                    } else {
                        $qualifies = true; // guests treated as new
                    }
                    break;
                case 'product_affinity':
                    $trigger_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qualifies    = ! empty( array_intersect( $trigger_skus, $cart_skus ) );
                    break;
                case 'min_spend':
                    $qualifies = ( $subtotal >= (float) $promo->sample_min_spend );
                    break;
            }

            // Check once-per-customer
            if ( $qualifies && $promo->sample_once_per_customer ) {
                if ( is_user_logged_in() ) {
                    $received = get_user_meta( get_current_user_id(), 'llp_sample_received_' . $promo->id, true );
                    if ( $received ) $qualifies = false;
                }
            }

            // Find if sample already in cart
            $sample_key     = null;
            $sample_in_cart = false;
            foreach ( $cart->get_cart() as $key => $item ) {
                if ( isset( $item['llp_sample_promo_id'] ) && (int) $item['llp_sample_promo_id'] === (int) $promo->id ) {
                    $sample_key     = $key;
                    $sample_in_cart = true;
                    break;
                }
            }

            if ( $sample_in_cart && ! $qualifies ) {
                $cart->remove_cart_item( $sample_key );
            } elseif ( $qualifies && ! $sample_in_cart ) {
                $free_skus = wp_list_pluck( $pm->get_products( $promo->id, 'free' ), 'sku' );
                if ( ! $free_skus ) continue;
                $sample_product_id = wc_get_product_id_by_sku( $free_skus[0] );
                if ( $sample_product_id ) {
                    $cart->add_to_cart( $sample_product_id, 1, 0, [], [
                        'llp_free_item'      => true,
                        'llp_sample_promo_id'=> $promo->id,
                        'llp_promo_id'       => $promo->id,
                    ] );
                }
            }
        }

        $running = false;
    }

    // ── Buy X Get Same – auto-add / remove the same qualifying SKU as free ────

    /**
     * For every active buy_x_get_same promo whose coupon is applied:
     * for each qualifying SKU with qty >= buy_quantity, auto-add get_quantity
     * of that same SKU as a free item. Remove excesses when qty drops.
     */
    public function sync_buy_x_get_same() {
        static $running = false;
        if ( $running ) return;
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) return;
        if ( is_product() ) return;
        if ( ! WC()->cart ) return;

        $running = true;
        $cart    = WC()->cart;
        global $wpdb;
        $now = current_time( 'mysql' );

        $promos = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}llp_promotions
             WHERE type = 'buy_x_get_same' AND status = 'active'
               AND (is_unlimited = 1 OR end_date IS NULL OR end_date >= %s)",
            $now
        ) );

        if ( ! $promos ) { $running = false; return; }

        $pm              = LLP_Promotion::get_instance();
        $applied_coupons = array_map( 'strtolower', $cart->get_applied_coupons() );

        foreach ( $promos as $promo ) {
            $code = strtolower( $promo->promo_code );
            if ( ! in_array( $code, $applied_coupons, true ) ) continue;

            // Qualifying groups: each group has its own buy_quantity and a set of SKUs
            $qual_groups = $pm->get_qualifying_groups( $promo->id, max( 1, (int) $promo->buy_quantity ) );
            if ( empty( $qual_groups ) ) continue;

            $get_qty  = max( 1, (int) $promo->get_quantity );
            $stacking = ! empty( $promo->allow_stacking );

            // Build per-SKU paid qty and existing free qty maps across all groups
            $all_qualifying_skus = [];
            foreach ( $qual_groups as $group ) {
                foreach ( $group['skus'] as $s ) {
                    $all_qualifying_skus[] = $s;
                }
            }

            $sku_paid_qty = [];
            $sku_free_qty = [];

            foreach ( $cart->get_cart() as $item ) {
                $sku = $item['data']->get_sku();
                if ( ! in_array( $sku, $all_qualifying_skus, true ) ) continue;

                if ( ! empty( $item['llp_free_item'] ) && (int) ( $item['llp_promo_id'] ?? 0 ) === (int) $promo->id ) {
                    $sku_free_qty[ $sku ] = ( $sku_free_qty[ $sku ] ?? 0 ) + (int) $item['quantity'];
                } else {
                    $sku_paid_qty[ $sku ] = ( $sku_paid_qty[ $sku ] ?? 0 ) + (int) $item['quantity'];
                }
            }

            // Process each group independently — per-SKU within each group
            foreach ( $qual_groups as $group ) {
                $buy_qty = max( 1, (int) $group['quantity'] );
                foreach ( $group['skus'] as $sku ) {
                    $paid_qty     = $sku_paid_qty[ $sku ] ?? 0;
                    $sets         = $stacking ? (int) floor( $paid_qty / $buy_qty ) : ( $paid_qty >= $buy_qty ? 1 : 0 );
                    $target_free  = $sets * $get_qty;
                    $current_free = $sku_free_qty[ $sku ] ?? 0;

                    if ( $current_free === $target_free ) continue;

                    if ( $current_free > $target_free ) {
                        // Remove excess free items for this SKU
                        $to_remove = $current_free - $target_free;
                        foreach ( $cart->get_cart() as $key => $item ) {
                            if ( $to_remove <= 0 ) break;
                            if ( $item['data']->get_sku() !== $sku ) continue;
                            if ( empty( $item['llp_free_item'] ) || (int) ( $item['llp_promo_id'] ?? 0 ) !== (int) $promo->id ) continue;
                            $cart->remove_cart_item( $key );
                            $to_remove--;
                        }
                    } else {
                        // Add missing free items
                        $to_add     = $target_free - $current_free;
                        $product_id = wc_get_product_id_by_sku( $sku );
                        if ( ! $product_id ) continue;
                        $added_key = $cart->add_to_cart( $product_id, $to_add, 0, [], [
                            'llp_free_item'  => true,
                            'llp_promo_id'   => $promo->id,
                            'llp_bxgs_sku'   => $sku,
                        ] );
                        if ( $added_key ) {
                            $cart->cart_contents[ $added_key ]['data']->set_price( 0 );
                        }
                    }
                }
            }
        }

        $running = false;
    }

    // ── Percentage discount prices: modify item prices directly (Sage unit pricing) ─

    /**
     * For all applied LLP promos with a percentage discount type (except 'bundle'
     * which is handled by LLP_Public::force_bundle_discount_prices), modify the
     * qualifying item prices directly so that order line items show the discounted
     * unit price rather than a separate fee.
     *
     * Runs at woocommerce_before_calculate_totals priority 8 — before free-item
     * zero-pricing (priority 10) so free items are not inadvertently discounted.
     */
    public function force_llp_pct_discount_prices( $cart = null ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        if ( ! $cart instanceof WC_Cart ) $cart = WC()->cart;
        if ( ! $cart ) return;

        $applied_coupons = array_map( 'strtolower', $cart->get_applied_coupons() );
        if ( empty( $applied_coupons ) ) return;

        $pm = LLP_Promotion::get_instance();

        foreach ( $applied_coupons as $code ) {
            $promo = $pm->get_by_code( $code );
            if ( ! $promo ) continue;

            $multiplier   = null;
            $target_scope = 'all';   // 'all', 'qualifying', 'target', 'category'
            $target_skus  = [];
            $target_cats  = [];

            switch ( $promo->type ) {

                case 'tiered_volume':
                    $q_skus = $promo->applies_to_all ? [] : wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qty    = $promo->applies_to_all
                        ? $this->get_total_cart_qty( $cart )
                        : $this->count_cart_items_matching_skus( $q_skus );
                    $tier   = $pm->resolve_tier( $promo->id, $qty );
                    if ( $tier && $tier['discount_type'] === 'percentage' && (float) $tier['discount_value'] > 0 ) {
                        $multiplier   = 1 - ( (float) $tier['discount_value'] / 100 );
                        $target_scope = $promo->applies_to_all ? 'all' : 'qualifying';
                        $target_skus  = $q_skus;
                    }
                    break;

                case 'moq_reward':
                    if ( $promo->discount_type !== 'percentage' || (float) $promo->discount_value <= 0 ) break;
                    $q_skus  = $promo->applies_to_all ? [] : wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $min_qty = (int) ( $promo->moq_min_qty ?: $promo->buy_quantity );
                    $qty     = $promo->applies_to_all ? $this->get_total_cart_qty( $cart ) : $this->count_cart_items_matching_skus( $q_skus );
                    if ( $min_qty > 0 && $qty >= $min_qty ) {
                        $multiplier   = 1 - ( (float) $promo->discount_value / 100 );
                        $target_scope = $promo->applies_to_all ? 'all' : 'qualifying';
                        $target_skus  = $q_skus;
                    }
                    break;

                case 'spend_save':
                    $tier = $pm->resolve_spend_save_tier( $promo->id, (float) $cart->get_subtotal() );
                    if ( $tier && $tier['discount_type'] === 'percentage' && (float) $tier['discount_value'] > 0 ) {
                        $multiplier   = 1 - ( (float) $tier['discount_value'] / 100 );
                        $target_scope = 'all';
                    }
                    break;

                case 'category_discount':
                    if ( $promo->discount_type !== 'percentage' || (float) $promo->discount_value <= 0 ) break;
                    $cats = ! empty( $promo->qualifying_categories ) ? (array) json_decode( $promo->qualifying_categories, true ) : [];
                    if ( $cats ) {
                        $multiplier   = 1 - ( (float) $promo->discount_value / 100 );
                        $target_scope = 'category';
                        $target_cats  = $cats;
                    }
                    break;

                case 'crosssell':
                    if ( $promo->discount_type !== 'percentage' || (float) $promo->discount_value <= 0 ) break;
                    $trigger_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    if ( ! empty( array_intersect( $trigger_skus, $this->get_cart_skus() ) ) ) {
                        $multiplier   = 1 - ( (float) $promo->discount_value / 100 );
                        $target_scope = 'qualifying';
                        $target_skus  = wp_list_pluck( $pm->get_products( $promo->id, 'target' ), 'sku' );
                    }
                    break;

                case 'flash_sale':
                case 'exact_qty_deal':
                case 'birthday':
                    if ( $promo->discount_type !== 'percentage' || (float) $promo->discount_value <= 0 ) break;
                    $q_skus       = $promo->applies_to_all ? [] : wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $multiplier   = 1 - ( (float) $promo->discount_value / 100 );
                    $target_scope = $promo->applies_to_all ? 'all' : 'qualifying';
                    $target_skus  = $q_skus;
                    break;

                case 'progressive_loyalty':
                    if ( ! is_user_logged_in() ) break;
                    $email       = wp_get_current_user()->user_email;
                    $order_count = $pm->get_customer_order_count( $email, 'all_time' );
                    $tier        = $pm->resolve_progressive_tier( $promo->id, $order_count );
                    if ( $tier && $tier['discount_type'] === 'percentage' && (float) $tier['discount_value'] > 0 ) {
                        $multiplier   = 1 - ( (float) $tier['discount_value'] / 100 );
                        $target_scope = 'all';
                    }
                    break;
            }

            if ( null === $multiplier ) continue;

            foreach ( $cart->get_cart() as $item ) {
                if ( ! isset( $item['data'] ) ) continue;
                if ( ! empty( $item['llp_free_item'] ) ) continue;

                $applies = false;
                if ( $target_scope === 'all' ) {
                    $applies = true;
                } elseif ( $target_scope === 'qualifying' ) {
                    $applies = ! empty( $target_skus ) && in_array( $item['data']->get_sku(), $target_skus, true );
                } elseif ( $target_scope === 'category' ) {
                    $item_cats = wp_get_post_terms( $item['data']->get_id(), 'product_cat', [ 'fields' => 'ids' ] );
                    $applies   = ! empty( array_intersect( $target_cats, $item_cats ) );
                }

                if ( ! $applies ) continue;
                $original = (float) $item['data']->get_regular_price();
                if ( $original <= 0 ) $original = (float) $item['data']->get_price();
                $item['data']->set_price( round( $original * $multiplier, 4 ) );
            }
        }
    }

    // ── Stamp Sage-specific meta on each order line item ──────────────────────

    /**
     * Fired on woocommerce_checkout_create_order_line_item.
     * • Free items (BXgY, GWP, buy_x_get_same, samples) → force line total to R0.00.
     * • All line items → stamp the applied LLP promo code(s) and Sage code(s) as meta.
     */
    public function stamp_order_line_item_for_sage( $item, $cart_item_key, $values, $order ) {
        // Free items must always be R0.00 for Sage
        $is_free   = ! empty( $values['llp_free_item'] );
        $is_gwp    = ! empty( $values['llp_gwp_promo_id'] );
        $is_sample = ! empty( $values['llp_sample_promo_id'] );

        if ( $is_free || $is_gwp || $is_sample ) {
            // Set subtotal = full catalog price × qty, total = 0.
            // The payload filter then reads get_total() / get_quantity() = 0 and sets all three
            // Sage pricing fields to R0.00. get_regular_price() is used instead of get_price()
            // because force_free_item_zero_price() calls set_price(0) on the cart product object.
            $product    = wc_get_product( $item->get_product_id() );
            $unit_price = 0;
            if ( $product ) {
                $unit_price = (float) $product->get_regular_price();
                if ( $unit_price <= 0 ) {
                    $unit_price = (float) $product->get_meta( '_price' ) ?: 0;
                }
            }
            $full_sub = $unit_price * $item->get_quantity();
            $item->set_subtotal( $full_sub > 0 ? $full_sub : 0 );
            $item->set_total( 0 );
            if ( method_exists( $item, 'set_subtotal_tax' ) ) $item->set_subtotal_tax( 0 );
            if ( method_exists( $item, 'set_total_tax' ) )    $item->set_total_tax( 0 );
            $item->update_meta_data( '_llp_free_item',       1 );
            $item->update_meta_data( '_llp_sage_unit_price', '0.00' );
            return;
        }

        // Buy X Pay Y / Buy X Pay Y Get Z — the discount is a cart fee so WC does NOT
        // adjust individual item totals. We tagged the cart item during fee calculation with:
        //   _llp_bxpy_unit_price   — promo price per unit (pay_price / buy_qty)
        //   _llp_bxpy_included_qty — how many units of THIS item are in the promo set
        //   _llp_bxpy_normal_price — the regular unit price for units outside the set
        //
        // If qty > included_qty (customer bought more than the promo covers), the extra
        // units stay at normal price. We compute a blended total so get_total() / get_quantity()
        // in the payload filter gives Sage the correct weighted average unit price.
        if ( isset( $values['_llp_bxpy_unit_price'] ) ) {
            $effective_unit  = (float) $values['_llp_bxpy_unit_price'];
            $included_qty    = (int) ( $values['_llp_bxpy_included_qty'] ?? $item->get_quantity() );
            $normal_price    = (float) ( $values['_llp_bxpy_normal_price'] ?? $effective_unit );
            $total_qty       = (int) $item->get_quantity();
            $remainder_qty   = max( 0, $total_qty - $included_qty );
            $blended_total   = round( ( $effective_unit * $included_qty ) + ( $normal_price * $remainder_qty ), 2 );
            $item->set_total( $blended_total );
            if ( method_exists( $item, 'set_total_tax' ) ) $item->set_total_tax( 0 );
            // Store the effective average unit price for reference in order meta
            $avg = $total_qty > 0 ? round( $blended_total / $total_qty, 4 ) : $effective_unit;
            $item->update_meta_data( '_llp_sage_unit_price', number_format( $avg, 4 ) );
        }

        // Stamp applied promo code(s) and Sage code(s) on every product line item
        $applied_coupons = WC()->cart ? WC()->cart->get_applied_coupons() : [];
        $pm              = LLP_Promotion::get_instance();
        $promo_codes     = [];
        $sage_codes      = [];

        foreach ( $applied_coupons as $coupon_code ) {
            $promo = $pm->get_by_code( $coupon_code );
            if ( ! $promo ) continue;
            $promo_codes[] = strtoupper( $promo->promo_code );
            if ( ! empty( $promo->sage_code ) ) $sage_codes[] = $promo->sage_code;
        }

        if ( $promo_codes ) $item->update_meta_data( '_llp_promo_codes', implode( ', ', array_unique( $promo_codes ) ) );
        if ( $sage_codes )  $item->update_meta_data( '_llp_sage_codes',  implode( ', ', array_unique( $sage_codes ) ) );
    }

    // ── AJAX: Add free item (Buy X Get Y + GWP multi-choice) ─────────────────

    public function ajax_add_free_item() {
        check_ajax_referer( 'llp_nonce', 'nonce' );

        $promo_id   = isset( $_POST['promo_id'] )   ? (int) $_POST['promo_id']   : 0;
        $product_id = isset( $_POST['product_id'] ) ? (int) $_POST['product_id'] : 0;

        if ( ! $promo_id || ! $product_id ) {
            wp_send_json_error( [ 'message' => __( 'Invalid request.', 'lime-light-promotions' ) ] );
        }

        $promo   = LLP_Promotion::get_instance()->get( $promo_id );
        $product = wc_get_product( $product_id );

        if ( ! $promo || ! $product ) {
            wp_send_json_error( [ 'message' => __( 'Invalid promotion or product.', 'lime-light-promotions' ) ] );
        }

        if ( ! in_array( $promo->type, [ 'buy_x_get_y', 'buy_x_pay_y_get_z', 'buy_combo_get_y', 'gift_with_purchase', 'brand_gwp', 'auto_sample' ], true ) ) {
            wp_send_json_error( [ 'message' => __( 'This promotion does not support free items.', 'lime-light-promotions' ) ] );
        }

        // Verify SKU is a free item
        $free_skus = wp_list_pluck( LLP_Promotion::get_instance()->get_products( $promo_id, 'free' ), 'sku' );
        if ( ! in_array( $product->get_sku(), $free_skus, true ) ) {
            wp_send_json_error( [ 'message' => __( 'This product is not a free item for this promotion.', 'lime-light-promotions' ) ] );
        }

        // For BXgY, verify the customer has not exceeded their free item allowance.
        // Use group-based total (same logic as shortcode) so multi-group promos
        // (e.g. "choose 3 free items" across 3 groups) are not capped at get_quantity=1.
        if ( $promo->type === 'buy_x_get_y' ) {
            $pm_check        = LLP_Promotion::get_instance();
            $buy_check       = max( 1, (int) $promo->buy_quantity );
            $qual_skus_check = wp_list_pluck( $pm_check->get_products( $promo_id, 'qualifying' ), 'sku' );
            $qual_qty_check  = $this->count_cart_items_matching_skus( $qual_skus_check );
            $sets_check      = ! empty( $promo->allow_stacking )
                ? (int) floor( $qual_qty_check / $buy_check )
                : ( $qual_qty_check >= $buy_check ? 1 : 0 );
            $fg_check        = $pm_check->get_free_groups( $promo_id, (int) $promo->get_quantity ?: 1 );
            $max_free_check  = 0;
            foreach ( $fg_check as $fg ) {
                $max_free_check += (int) $fg['quantity'] * $sets_check;
            }
            $current_free_check = $this->count_free_items_in_cart( $promo_id );

            if ( $current_free_check >= $max_free_check ) {
                wp_send_json_error( [ 'message' => sprintf(
                    _n(
                        'You have already selected your free item for this promotion.',
                        'You have already selected all %d free items for this promotion.',
                        $max_free_check,
                        'lime-light-promotions'
                    ),
                    $max_free_check
                ) ] );
            }
        }

        $group_index    = isset( $_POST['group'] ) ? (int) $_POST['group'] : 0;
        $cart_item_data = [ 'llp_free_item' => true, 'llp_promo_id' => $promo_id, 'llp_free_group' => $group_index ];
        if ( $promo->type === 'gift_with_purchase' ) {
            $cart_item_data['llp_gwp_promo_id'] = $promo_id;
        }

        // Use the per-group quantity configured in the promotion settings.
        $all_free_groups = LLP_Promotion::get_instance()->get_free_groups( $promo_id, (int) $promo->get_quantity ?: 1 );
        $group_qty       = isset( $all_free_groups[ $group_index ]['quantity'] ) ? max( 1, (int) $all_free_groups[ $group_index ]['quantity'] ) : 1;

        $cart_item_key = WC()->cart->add_to_cart( $product_id, $group_qty, 0, [], $cart_item_data );

        if ( $cart_item_key ) {
            WC()->cart->cart_contents[ $cart_item_key ]['data']->set_price( 0 );
            WC()->cart->calculate_totals();

            // Work out how many free-item slots are still available so the JS
            // can keep the selector visible until ALL slots are filled.
            // Use the same group-based calculation as the shortcode so that
            // multi-group promos (e.g. 3 separate group choices) are counted correctly.
            $pm              = LLP_Promotion::get_instance();
            $buy             = max( 1, (int) $promo->buy_quantity );
            $qual_skus       = wp_list_pluck( $pm->get_products( $promo_id, 'qualifying' ), 'sku' );
            $qual_qty        = $this->count_cart_items_matching_skus( $qual_skus );
            $sets_earned     = ! empty( $promo->allow_stacking )
                ? (int) floor( $qual_qty / $buy )
                : ( $qual_qty >= $buy ? 1 : 0 );
            $free_groups     = $pm->get_free_groups( $promo_id, (int) $promo->get_quantity ?: 1 );
            $max_free        = 0;
            foreach ( $free_groups as $fg ) {
                $max_free += (int) $fg['quantity'] * $sets_earned;
            }
            $current_free    = $this->count_free_items_in_cart( $promo_id );
            $remaining_free  = max( 0, $max_free - $current_free );

            wp_send_json_success( [
                'message'        => __( 'Free item added to cart!', 'lime-light-promotions' ),
                'cart_url'       => wc_get_cart_url(),
                'cart_count'     => WC()->cart->get_cart_contents_count(),
                'remaining_free' => $remaining_free,
            ] );
        } else {
            wp_send_json_error( [ 'message' => __( 'Could not add item to cart.', 'lime-light-promotions' ) ] );
        }
    }

    // ── Order completed ────────────────────────────────────────────────────────

    public function on_order_completed( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        $coupons = $order->get_coupon_codes();
        foreach ( $coupons as $code ) {
            $promo = LLP_Promotion::get_instance()->get_by_code( $code );
            if ( ! $promo ) continue;

            // Build product list for analytics
            $products = [];
            foreach ( $order->get_items() as $item ) {
                $product = $item->get_product();
                $products[] = [
                    'id'   => $product ? $product->get_id() : 0,
                    'sku'  => $product ? $product->get_sku() : '',
                    'name' => $item->get_name(),
                    'qty'  => $item->get_quantity(),
                ];
            }

            $user_id   = $order->get_customer_id();
            $user_role = '';
            if ( $user_id ) {
                $user = get_userdata( $user_id );
                $user_role = $user ? implode( ',', $user->roles ) : '';
            }

            LLP_Analytics::get_instance()->record( [
                'promotion_id'    => $promo->id,
                'order_id'        => $order_id,
                'user_id'         => $user_id ?: null,
                'user_email'      => $order->get_billing_email(),
                'user_role'       => $user_role,
                'discount_amount' => $order->get_discount_total(),
                'order_total'     => $order->get_total(),
                'products'        => wp_json_encode( $products ),
                'province'        => $order->get_billing_state(),
            ] );

            // Record single-use
            if ( $promo->usage_type === 'single_use' ) {
                LLP_Promotion::get_instance()->record_single_use( $promo->id, $order->get_billing_email() );
            }

            // Increment usage count
            global $wpdb;
            $wpdb->query( $wpdb->prepare(
                "UPDATE {$wpdb->prefix}llp_promotions SET usage_count = usage_count + 1 WHERE id = %d",
                $promo->id
            ) );

            // ── Referral: record + auto-reward the referrer ───────────────────
            if ( $promo->type === 'referral' && $promo->referral_referrer_email ) {
                $referral_id = LLP_Promotion::get_instance()->record_referral(
                    $promo->id,
                    $promo->referral_referrer_email,
                    $order->get_billing_email(),
                    $order_id
                );

                if ( $referral_id && (float) $promo->referral_reward_value > 0 ) {
                    $this->send_referral_reward( $promo, $referral_id );
                }
            }

            // ── Cashback: generate reward coupon ──────────────────────────────
            if ( $promo->type === 'cashback' && (float) $promo->discount_value > 0 ) {
                $cashback_amount = $promo->discount_type === 'percentage'
                    ? round( $order->get_total() * ( (float) $promo->discount_value / 100 ), 2 )
                    : (float) $promo->discount_value;

                if ( $cashback_amount > 0 ) {
                    $reward_code = 'CASHBACK-' . strtoupper( substr( md5( $order_id . $promo->id . time() ), 0, 8 ) );
                    $reward_coupon = new WC_Coupon();
                    $reward_coupon->set_code( strtolower( $reward_code ) );
                    $reward_coupon->set_description( sprintf( __( 'Cashback reward from %s (Order #%d)', 'lime-light-promotions' ), $promo->name, $order_id ) );
                    $reward_coupon->set_discount_type( 'fixed_cart' );
                    $reward_coupon->set_amount( $cashback_amount );
                    $reward_coupon->set_usage_limit( 1 );
                    $reward_coupon->set_usage_limit_per_user( 1 );
                    $reward_coupon->set_date_expires( strtotime( '+90 days' ) );
                    $reward_coupon->save();

                    $order->add_order_note( sprintf(
                        __( 'Cashback reward R%.2f issued. Coupon code: %s (valid 90 days)', 'lime-light-promotions' ),
                        $cashback_amount, $reward_code
                    ) );

                    // Email the reward code to the customer
                    $customer_email = $order->get_billing_email();
                    if ( $customer_email ) {
                        $subject = sprintf( __( 'Your cashback reward from %s', 'lime-light-promotions' ), get_bloginfo( 'name' ) );
                        $message = sprintf(
                            __( "Hi %s,\n\nThank you for your order #%d!\n\nYou've earned a cashback reward of R%.2f.\n\nUse code: %s\n\nThis code expires in 90 days.\n\nThanks,\n%s", 'lime-light-promotions' ),
                            $order->get_billing_first_name(),
                            $order_id,
                            $cashback_amount,
                            $reward_code,
                            get_bloginfo( 'name' )
                        );
                        wp_mail( $customer_email, $subject, $message );
                    }
                }
            }

            // ── Deposit: record balance due in order meta ─────────────────────
            if ( $promo->type === 'deposit' ) {
                $balance = $order->get_meta( '_llp_deposit_balance' );
                if ( $balance ) {
                    $order->add_order_note( sprintf(
                        __( 'Deposit order — outstanding balance: R%.2f due before dispatch.', 'lime-light-promotions' ),
                        (float) $balance
                    ) );
                }
            }

            // ── Auto Sample: mark as received for once-per-customer ───────────
            if ( $promo->type === 'auto_sample' && $promo->sample_once_per_customer ) {
                if ( $order->get_customer_id() ) {
                    update_user_meta( $order->get_customer_id(), 'llp_sample_received_' . $promo->id, 1 );
                }
            }
        }
    }

    // ── Referral reward ────────────────────────────────────────────────────────

    private function send_referral_reward( $promo, $referral_id ) {
        $pm = LLP_Promotion::get_instance();

        // Create a unique reward coupon for the referrer
        $reward_code = 'REF-REWARD-' . strtoupper( substr( md5( $referral_id . time() ), 0, 8 ) );

        $reward_data = [
            'name'           => sprintf( __( 'Referral Reward for %s', 'lime-light-promotions' ), $promo->referral_referrer_email ),
            'promo_code'     => $reward_code,
            'type'           => 'discount',
            'discount_type'  => $promo->referral_reward_type === 'percentage' ? 'percentage' : 'fixed',
            'discount_value' => (float) $promo->referral_reward_value,
            'usage_type'     => 'single_use',
            'is_unlimited'   => 0,
            'end_date'       => date( 'Y-m-d H:i:s', strtotime( '+90 days' ) ),
            'status'         => 'active',
            'description'    => sprintf( __( 'Thank you for referring a friend! Use code %s for your reward.', 'lime-light-promotions' ), $reward_code ),
        ];

        $reward_promo_id = $pm->create( $reward_data );

        if ( $reward_promo_id ) {
            // Restrict to referrer email
            $pm->set_customers( $reward_promo_id, [ $promo->referral_referrer_email ] );

            // Mark referral as rewarded
            $pm->mark_referral_rewarded( $referral_id, $reward_code );

            // Email the referrer
            LLP_Email_Manager::get_instance()->send_referral_reward_email( $promo->referral_referrer_email, $reward_code, $promo->referral_reward_value );

            LLP_Logger::info( 'Referral reward sent', [
                'referral_id' => $referral_id,
                'code'        => $reward_code,
                'to'          => $promo->referral_referrer_email,
            ] );
        }
    }

    // ── Stamp warehouse + sage code on order at checkout ──────────────────────

    public function stamp_order_meta( $order, $data ) {
        $applied = WC()->cart ? WC()->cart->get_applied_coupons() : [];
        foreach ( $applied as $code ) {
            $promo = LLP_Promotion::get_instance()->get_by_code( $code );
            if ( ! $promo ) continue;

            // Sage code — always stamp if set
            if ( ! empty( $promo->sage_code ) ) {
                $order->update_meta_data( '_llp_sage_code',  $promo->sage_code );
                $order->update_meta_data( '_llp_promo_code', $promo->promo_code );
                $order->update_meta_data( '_llp_promo_id',   $promo->id );
            }

            // Warehouse / Sage location
            if ( ! empty( $promo->warehouse_code ) ) {
                $wh_decoded = json_decode( $promo->warehouse_code, true );
                $wh_value   = is_array( $wh_decoded ) ? implode( ', ', array_filter( $wh_decoded ) ) : $promo->warehouse_code;
                $order->update_meta_data( '_llp_warehouse_code', $wh_value );
                // Alias key that Sage integrations commonly read
                $order->update_meta_data( '_sage_location',      $wh_value );
            }

            // Record deposit balance for deposit-type promos
            if ( $promo->type === 'deposit' ) {
                $pct     = (float) $promo->deposit_percentage;
                $total   = (float) $order->get_subtotal();
                $balance = round( $total * ( ( 100 - $pct ) / 100 ), 2 );
                $order->update_meta_data( '_llp_deposit_balance', $balance );
                $order->update_meta_data( '_llp_deposit_percentage', $pct );
            }

            // Add the Sage item number as a zero-value product line item so Sage's
            // WooCommerce integration reads it as a standard order line item.
            // The item name is the sage_code (the Sage item number) so Sage can
            // match it directly from the order line items.
            if ( ! empty( $promo->sage_code ) ) {
                $sage_item = new WC_Order_Item_Product();
                $sage_item->set_product_id( 0 );
                $sage_item->set_name( $promo->sage_code );
                $sage_item->set_quantity( 1 );
                $sage_item->set_subtotal( 0 );
                $sage_item->set_total( 0 );
                $sage_item->update_meta_data( '_llp_sage_code',  $promo->sage_code );
                $sage_item->update_meta_data( '_llp_promo_code', strtoupper( $promo->promo_code ) );
                $order->add_item( $sage_item );
            }
        }
    }

    // ── Inject sage_code into ERP order payload ───────────────────────────────

    /**
     * Hooked on cfw_modify_erp_so_payload (commercebuild connector).
     * Appends the promotion's sage_code as a Miscellaneous charge (R0.00) at the
     * end of the order's OrderDetails array before the payload is sent to Sage.
     *
     * The connector's get_products_to_process_from_item() skips WC_Order_Item_Product
     * items with product_id = 0, so we can't rely on the product line item added in
     * stamp_order_meta(). Modifying the payload here is the only reliable path.
     *
     * @param array|string $data  ERP payload — array (Horizon format) or JSON string (gateway API).
     * @param \WC_Order    $order The WooCommerce order being pushed.
     * @return array|string Modified payload.
     */
    public function inject_sage_promo_code_line_item( $data, $order ) {
        if ( ! $order instanceof WC_Order ) return $data;

        // ── 1. Resolve the promo code line description from plugin settings ───
        $sage_code   = $order->get_meta( '_llp_sage_code' );
        $description = $sage_code; // fallback
        if ( ! empty( $sage_code ) ) {
            $sage_codes_setting = json_decode( get_option( 'llp_sage_codes', '[]' ), true ) ?: [];
            foreach ( $sage_codes_setting as $sc ) {
                if ( isset( $sc['code'] ) && $sc['code'] === $sage_code && ! empty( $sc['description'] ) ) {
                    $description = $sc['description'];
                    break;
                }
            }
        }

        // ── 2. Apply to payload ───────────────────────────────────────────────
        if ( is_array( $data ) ) {
            $data = $this->_apply_llp_sage_overrides( $data, $sage_code, $description, $order );
        } elseif ( is_string( $data ) ) {
            $decoded = json_decode( $data, true );
            if ( is_array( $decoded ) ) {
                $decoded = $this->_apply_llp_sage_overrides( $decoded, $sage_code, $description, $order );
                $data    = wp_json_encode( $decoded, JSON_PRETTY_PRINT );
            }
        }

        return $data;
    }

    /**
     * Internal helper: mutates $payload array in-place and returns it.
     * • Sets all three Sage 300 pricing fields (OrderUnitPrice, PricingUnitPrice,
     *   PricingBaseUnitPrice) for every OrderDetails line, derived from the WC order
     *   item's effective unit price (get_total / get_quantity). This covers:
     *     – Free items (total = 0)
     *     – Standard WC coupon discounts (WC distributes the discount into item totals)
     *     – Buy X Pay Y / Get Z (stamp_order_line_item_for_sage pre-adjusts item totals)
     * • Appends the sage_code promo line as the last OrderDetails entry at R0.00.
     */
    private function _apply_llp_sage_overrides( array $payload, $sage_code, $description, WC_Order $order ): array {
        if ( ! isset( $payload['OrderDetails'] ) ) {
            $payload['OrderDetails'] = [];
        }

        // ── Build effective unit price map: original_sku → price ─────────────
        // For standard WC coupon discounts, WC distributes the discount into each
        // order item's get_total(). For Buy X Pay Y, stamp_order_line_item_for_sage()
        // already adjusted get_total() to the effective price. Either way,
        // get_total() / get_quantity() gives the correct per-unit price to send to Sage.
        // Sage 300 requires all three pricing fields set together — OrderUnitPrice alone
        // (or DiscountPercent alone) is ignored for stock items.
        $price_map = []; // original_sku => effective unit price
        foreach ( $order->get_items() as $order_item ) {
            /** @var WC_Order_Item_Product $order_item */
            $product = $order_item->get_product();
            if ( ! $product ) continue;

            $original_sku = $product->get_meta( 'original_sku' );
            if ( empty( $original_sku ) && $order_item->get_variation_id() ) {
                $parent = wc_get_product( $order_item->get_product_id() );
                if ( $parent ) $original_sku = $parent->get_meta( 'original_sku' );
            }
            if ( empty( $original_sku ) ) continue;

            $qty = (int) $order_item->get_quantity();
            if ( $qty < 1 ) continue;

            $effective_unit = $qty > 0 ? round( (float) $order_item->get_total() / $qty, 4 ) : 0;
            $price_map[ $original_sku ] = $effective_unit;
        }

        // Apply all three Sage 300 pricing fields for every line we have a price for.
        // This covers free items (price = 0), percentage/fixed discounts (WC-distributed),
        // and Buy X Pay Y / Buy X Pay Y Get Z (pre-adjusted item totals).
        foreach ( $payload['OrderDetails'] as &$detail ) {
            if ( ! isset( $detail['Item'] ) ) continue;
            $sku = $detail['Item'];
            if ( ! array_key_exists( $sku, $price_map ) ) continue;
            $price = $price_map[ $sku ];
            $detail['OrderUnitPrice']       = $price;
            $detail['PricingUnitPrice']     = $price;
            $detail['PricingBaseUnitPrice'] = $price;
            $detail['DiscountPercent']      = 0; // explicit price — no further Sage discount
        }
        unset( $detail );

        // Append sage_code as a proper Item line at the end
        if ( ! empty( $sage_code ) ) {
            global $wpdb;
            $wc_product_id = $wpdb->get_var( $wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = 'original_sku' AND meta_value = %s LIMIT 1",
                $sage_code
            ) );
            $uom = 'EA';
            if ( $wc_product_id ) {
                $wc_product = wc_get_product( (int) $wc_product_id );
                if ( $wc_product ) {
                    $uom = $wc_product->get_meta( 'uom' ) ?: $wc_product->get_meta( 'sales_uom' ) ?: 'EA';
                }
            }

            $warehouse_codes = $order->get_meta( 'warehouse_codes' );
            $location        = is_array( $warehouse_codes ) && ! empty( $warehouse_codes ) ? (string) $warehouse_codes[0] : '';

            $next_line = 1;
            foreach ( $payload['OrderDetails'] as $detail ) {
                if ( isset( $detail['LineNumber'] ) && (int) $detail['LineNumber'] >= $next_line ) {
                    $next_line = (int) $detail['LineNumber'] + 1;
                }
            }

            $payload['OrderDetails'][] = [
                'Item'                    => $sage_code,
                'LineNumber'              => $next_line,
                'LineType'                => 'Item',
                'Description'             => $description,
                'OrderUnitPrice'          => 0,
                'PricingUnitPrice'        => 0,
                'PricingBaseUnitPrice'    => 0,
                'DiscountPercent'         => 0,
                'QuantityOrdered'         => 1,
                'OrderUnitOfMeasure'      => $uom,
                'ManufacturersItemNumber' => $sage_code,
                'OriginalQuantityOrdered' => 1,
                'Location'                => $location,
            ];
        }

        return $payload;
    }

    // ── On coupon applied (hook) ──────────────────────────────────────────────

    public function on_coupon_applied( $code ) {
        // GWP: when code is manually applied, also trigger auto_apply_gwp
        $promo = LLP_Promotion::get_instance()->get_by_code( $code );
        if ( $promo && $promo->type === 'gift_with_purchase' && WC()->cart ) {
            $this->auto_apply_gwp( WC()->cart );
        }
    }

    // ── Auto-apply / remove promo coupons based on cart contents ─────────────

    /**
     * Automatically apply promo coupon codes when the cart qualifies, and
     * remove them when it no longer qualifies.
     *
     * Covers: buy_x_get_y, discount, amount, tiered_volume, free_shipping,
     *         moq_reward, bundle, spend_save.
     *
     * Promos with applies_to_all = 1 are intentionally skipped — they have no
     * specific trigger products, so auto-applying them to every cart regardless
     * of contents would be unexpected. They remain code-entry only.
     *
     * Hooked on `wp` (page-load) and `woocommerce_cart_updated` (AJAX changes).
     * A static flag prevents the coupon application from re-triggering itself.
     */
    public function auto_apply_remove_promos() {
        static $running = false;
        if ( $running ) return;
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        // Skip on single product pages — applying/removing coupons here can trigger
        // WooCommerce cart hooks that WoodMart intercepts, causing the add-to-cart
        // button to not render. Auto-apply still fires via woocommerce_cart_updated
        // when the cart changes, and via this hook on cart/checkout pages.
        if ( is_product() ) return;
        if ( ! WC()->cart ) return;

        $cart    = WC()->cart;
        $running = true;

        global $wpdb;
        $now = current_time( 'mysql' );

        // Types that can be auto-applied based on cart content
        $auto_types = [ 'buy_x_get_y', 'buy_x_pay_y', 'buy_x_pay_y_get_z', 'buy_combo_get_y', 'buy_x_get_same', 'flash_sale', 'exact_qty_deal', 'category_discount', 'crosssell', 'discount', 'amount', 'tiered_volume', 'free_shipping', 'moq_reward', 'bundle', 'spend_save' ];
        $placeholders = implode( ',', array_fill( 0, count( $auto_types ), '%s' ) );

        $promos = $wpdb->get_results( $wpdb->prepare(
            // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
            "SELECT * FROM {$wpdb->prefix}llp_promotions
             WHERE type IN ($placeholders)
               AND applies_to_all = 0
               AND status = 'active'
               AND (is_unlimited = 1 OR end_date IS NULL OR end_date >= %s)",
            array_merge( $auto_types, [ $now ] )
        ) );

        if ( ! $promos ) { $running = false; return; }

        $pm              = LLP_Promotion::get_instance();
        $applied_coupons = array_map( 'strtolower', $cart->get_applied_coupons() );
        $cart_skus       = $this->get_cart_skus();
        $cart_subtotal   = (float) $cart->get_subtotal();

        $now_ts = current_time( 'timestamp' );

        foreach ( $promos as $promo ) {
            // Start-date guard: skip promos whose start_date hasn't arrived yet even if
            // their status was incorrectly saved as 'active' (pre-scheduled-status-fix data).
            if ( ! empty( $promo->start_date ) && strtotime( $promo->start_date ) > $now_ts ) continue;

            // Visibility gate
            if ( $promo->visibility === 'logged_in' && ! is_user_logged_in() ) continue;
            if ( $promo->visibility === 'guest'     && is_user_logged_in() )   continue;
            if ( str_starts_with( $promo->visibility, 'role_' ) ) {
                $required_role = substr( $promo->visibility, 5 );
                if ( ! is_user_logged_in() || ! in_array( $required_role, wp_get_current_user()->roles, true ) ) continue;
            }

            // Role and price list restrictions
            if ( ! LLP_Promotion::user_passes_roles( $promo ) )      continue;
            if ( ! LLP_Promotion::user_passes_price_list( $promo ) ) continue;

            // Single-use: skip if already redeemed
            if ( $promo->usage_type === 'single_use' && is_user_logged_in() ) {
                if ( $pm->has_single_use_been_used( $promo->id, wp_get_current_user()->user_email ) ) continue;
            }

            // First-order: skip if customer has prior orders
            if ( $promo->usage_type === 'first_order' && is_user_logged_in() ) {
                $orders = wc_get_orders( [ 'customer' => get_current_user_id(), 'limit' => 1, 'status' => [ 'completed', 'processing' ] ] );
                if ( ! empty( $orders ) ) continue;
            }

            $code            = strtolower( $promo->promo_code );
            $already_applied = in_array( $code, $applied_coupons, true );

            // ── Determine whether the cart qualifies ──────────────────────────
            $qualifies = false;

            switch ( $promo->type ) {

                case 'buy_x_get_y':
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $buy_qty         = (int) $promo->buy_quantity;
                    // Require explicit qualifying SKUs and a positive buy_quantity — otherwise
                    // an empty SKU list (0 matches) would satisfy the threshold of 0 and
                    // auto-apply the coupon for every cart regardless of contents.
                    $qualifies = ! empty( $qualifying_skus ) && $buy_qty > 0 &&
                                 $this->count_cart_items_matching_skus( $qualifying_skus ) >= $buy_qty;
                    break;

                case 'buy_x_pay_y':
                case 'buy_x_pay_y_get_z':
                    $buy_qty         = max( 1, (int) $promo->buy_quantity );
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qualifies = $this->count_cart_items_matching_skus( $qualifying_skus ) >= $buy_qty;
                    break;

                case 'buy_combo_get_y':
                    // All qualifying groups must be satisfied
                    $qual_groups = $pm->get_qualifying_groups( $promo->id, 1 );
                    $qualifies   = true;
                    foreach ( $qual_groups as $group ) {
                        if ( $this->count_cart_items_matching_skus( $group['skus'] ) < $group['quantity'] ) {
                            $qualifies = false;
                            break;
                        }
                    }
                    break;

                case 'discount':
                case 'amount':
                case 'tiered_volume':
                case 'free_shipping':
                    // Qualifies when at least one qualifying SKU is in the cart
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qualifies = ! empty( array_intersect( $qualifying_skus, $cart_skus ) );
                    break;

                case 'moq_reward':
                    $min_qty         = (int) ( $promo->moq_min_qty ?: $promo->buy_quantity );
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qualifies = $min_qty > 0 && $this->count_cart_items_matching_skus( $qualifying_skus ) >= $min_qty;
                    break;

                case 'bundle':
                    if ( ! empty( $promo->qualifying_group_quantities ) ) {
                        // Multi-group bundle: every group must meet its quantity requirement
                        $qual_groups = $pm->get_qualifying_groups( $promo->id, 1 );
                        $qualifies   = ! empty( $qual_groups );
                        foreach ( $qual_groups as $group ) {
                            if ( $this->count_cart_items_matching_skus( $group['skus'] ) < $group['quantity'] ) {
                                $qualifies = false;
                                break;
                            }
                        }
                    } else {
                        // Flat bundle: all specified SKUs must be present (any quantity)
                        $bundle_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                        $qualifies   = $bundle_skus && empty( array_diff( $bundle_skus, $cart_skus ) );
                    }
                    break;

                case 'spend_save':
                    $tier      = $pm->resolve_spend_save_tier( $promo->id, $cart_subtotal );
                    $qualifies = (bool) $tier;
                    break;

                case 'flash_sale':
                    // Check day + time window
                    $flash_days = ! empty( $promo->flash_sale_days ) ? (array) json_decode( $promo->flash_sale_days, true ) : [];
                    $current_day = strtolower( date( 'D' ) );
                    $day_ok = empty( $flash_days ) || in_array( $current_day, $flash_days, true );
                    $time_ok = true;
                    if ( $promo->flash_sale_start_time && $promo->flash_sale_end_time ) {
                        $now_time = date( 'H:i' );
                        $time_ok  = ( $now_time >= $promo->flash_sale_start_time && $now_time <= $promo->flash_sale_end_time );
                    }
                    if ( ! $day_ok || ! $time_ok ) { $qualifies = false; break; }
                    // Then check products like discount
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qualifies = $promo->applies_to_all || ! empty( array_intersect( $qualifying_skus, $cart_skus ) );
                    break;

                case 'exact_qty_deal':
                    $exact           = (int) $promo->exact_qty;
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qty             = $promo->applies_to_all
                        ? $this->get_total_cart_qty( $cart )
                        : $this->count_cart_items_matching_skus( $qualifying_skus );
                    $qualifies = ( $exact > 0 && $qty === $exact );
                    break;

                case 'category_discount':
                    $qualifying_categories = ! empty( $promo->qualifying_categories )
                        ? (array) json_decode( $promo->qualifying_categories, true ) : [];
                    $qualifies = false;
                    foreach ( $cart->get_cart() as $item ) {
                        $cats = wp_get_post_terms( $item['data']->get_id(), 'product_cat', [ 'fields' => 'ids' ] );
                        if ( ! empty( array_intersect( $qualifying_categories, $cats ) ) ) {
                            $qualifies = true;
                            break;
                        }
                    }
                    break;

                case 'crosssell':
                    $trigger_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qualifies    = ! empty( array_intersect( $trigger_skus, $cart_skus ) );
                    break;

                case 'buy_x_get_same':
                    // Qualifies if any SKU in any qualifying group has qty >= that group's buy_quantity
                    $bxgs_groups = $pm->get_qualifying_groups( $promo->id, max( 1, (int) $promo->buy_quantity ) );
                    $qualifies   = false;
                    foreach ( $bxgs_groups as $bxgs_group ) {
                        $bxgs_buy = max( 1, (int) $bxgs_group['quantity'] );
                        foreach ( $bxgs_group['skus'] as $bxgs_sku ) {
                            if ( $this->count_cart_items_matching_skus( [ $bxgs_sku ] ) >= $bxgs_buy ) {
                                $qualifies = true;
                                break 2;
                            }
                        }
                    }
                    break;
            }

            // ── Apply or remove ───────────────────────────────────────────────
            if ( $qualifies && ! $already_applied ) {
                add_filter( 'woocommerce_coupon_message', '__return_empty_string', 99 );
                $cart->apply_coupon( $code );
                remove_filter( 'woocommerce_coupon_message', '__return_empty_string', 99 );

            } elseif ( ! $qualifies && $already_applied ) {
                $cart->remove_coupon( $code );
                // For BXgY / Combo / BXgSame: also remove any free items tied to this promo
                if ( in_array( $promo->type, [ 'buy_x_get_y', 'buy_x_pay_y_get_z', 'buy_combo_get_y', 'buy_x_get_same' ], true ) ) {
                    foreach ( $cart->get_cart() as $key => $item ) {
                        if ( isset( $item['llp_free_item'], $item['llp_promo_id'] )
                            && $item['llp_free_item']
                            && (int) $item['llp_promo_id'] === (int) $promo->id ) {
                            $cart->remove_cart_item( $key );
                        }
                    }
                }
            }
        }

        $running = false;
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    /**
     * Count free items currently in the cart that belong to a specific promo.
     */
    private function count_free_items_in_cart( $promo_id ) {
        $count = 0;
        if ( ! WC()->cart ) return 0;
        foreach ( WC()->cart->get_cart() as $item ) {
            if ( isset( $item['llp_free_item'], $item['llp_promo_id'] )
                && $item['llp_free_item']
                && (int) $item['llp_promo_id'] === (int) $promo_id ) {
                $count += (int) $item['quantity'];
            }
        }
        return $count;
    }

    /**
     * Return how many free items a customer is entitled to for a promo,
     * based on qualifying items in the cart and whether stacking is enabled.
     */
    private function get_max_free_items( $promo, $qualifying_qty ) {
        $buy = max( 1, (int) $promo->buy_quantity );
        $get = max( 1, (int) $promo->get_quantity );
        if ( ! empty( $promo->allow_stacking ) ) {
            return (int) floor( $qualifying_qty / $buy ) * $get;
        }
        return $qualifying_qty >= $buy ? $get : 0;
    }

    private function get_current_email() {
        if ( is_user_logged_in() ) return wp_get_current_user()->user_email;
        if ( WC()->customer ) return WC()->customer->get_billing_email();
        return '';
    }

    private function count_cart_items_matching_skus( array $skus ) {
        $count = 0;
        if ( ! WC()->cart ) return 0;
        foreach ( WC()->cart->get_cart() as $item ) {
            if ( in_array( $item['data']->get_sku(), $skus, true ) ) {
                $count += (int) $item['quantity'];
            }
        }
        return $count;
    }

    private function get_cart_skus() {
        $skus = [];
        if ( ! WC()->cart ) return $skus;
        foreach ( WC()->cart->get_cart() as $item ) {
            $sku = $item['data']->get_sku();
            if ( $sku ) $skus[] = $sku;
        }
        return array_unique( $skus );
    }

    private function get_total_cart_qty( WC_Cart $cart ) {
        $qty = 0;
        foreach ( $cart->get_cart() as $item ) {
            $qty += (int) $item['quantity'];
        }
        return $qty;
    }

    private function get_qualifying_subtotal( WC_Cart $cart, array $skus ) {
        $total = 0;
        foreach ( $cart->get_cart() as $item ) {
            if ( in_array( $item['data']->get_sku(), $skus, true ) ) {
                $total += (float) $item['data']->get_price() * (int) $item['quantity'];
            }
        }
        return $total;
    }

    private function ordinal_suffix( $n ) {
        if ( $n % 100 >= 11 && $n % 100 <= 13 ) return 'th';
        switch ( $n % 10 ) {
            case 1: return 'st';
            case 2: return 'nd';
            case 3: return 'rd';
            default: return 'th';
        }
    }

    /**
     * Find an active promotion for a given product.
     *
     * @param WC_Product $product
     * @param bool       $require_explicit  When true, skip the applies_to_all fallback.
     *                                      Use true for product-page badges so they only
     *                                      show on products that are explicitly in the promo.
     */
    public function get_active_promo_for_product( $product, $require_explicit = false ) {
        $promos = $this->get_active_promos_for_product( $product, $require_explicit );
        return ! empty( $promos ) ? $promos[0] : null;
    }

    /**
     * Returns up to two active, non-tag-disabled promos for a product (one per side).
     * Used by show_loop_promo_tag() to support dual left+right tags on product cards.
     *
     * @param WC_Product $product
     * @param bool       $require_explicit  Skip the applies_to_all fallback.
     * @return array  Array of promo objects (0, 1, or 2 items).
     */
    public function get_active_promos_for_product( $product, $require_explicit = false ) {
        $sku = $product->get_sku();
        if ( ! $sku ) return [];

        global $wpdb;
        $now = current_time( 'mysql' );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT p.* FROM {$wpdb->prefix}llp_promotions p
             INNER JOIN {$wpdb->prefix}llp_promotion_products pp ON pp.promotion_id = p.id
             WHERE p.status = 'active'
               AND p.loop_tag_disabled = 0
               AND pp.sku = %s
               AND pp.product_type = 'qualifying'
               AND (p.is_unlimited = 1 OR p.end_date IS NULL OR p.end_date >= %s)
             ORDER BY p.loop_tag_side ASC, p.id ASC
             LIMIT 6",
            $sku, $now
        ) );

        // Filter out future start dates; group by side (multiple promos per side supported for rotating tag)
        $by_side = [];
        foreach ( $rows as $promo ) {
            if ( ! empty( $promo->start_date ) && strtotime( $promo->start_date ) > current_time( 'timestamp' ) ) {
                continue;
            }
            if ( ! LLP_Promotion::user_passes_roles( $promo ) )      continue;
            if ( ! LLP_Promotion::user_passes_price_list( $promo ) ) continue;
            $side              = ! empty( $promo->loop_tag_side ) ? $promo->loop_tag_side : 'left';
            $by_side[ $side ][] = $promo;
        }

        // Flatten to a list ordered by side so the renderer can group them
        $result = [];
        foreach ( $by_side as $promos_for_side ) {
            foreach ( $promos_for_side as $p ) {
                $result[] = $p;
            }
        }

        // Fallback: show a tag for genuinely "applies to all" promos that have NO qualifying
        // products listed. If a promo has applies_to_all=1 AND explicit qualifying SKUs, the
        // INNER JOIN above already handles it — the fallback must not pick it up for unrelated
        // products, otherwise the tag leaks onto every product on the site.
        if ( empty( $result ) && ! $require_explicit ) {
            $all_promo = $wpdb->get_row( $wpdb->prepare(
                "SELECT p.* FROM {$wpdb->prefix}llp_promotions p
                 WHERE p.status = 'active'
                   AND p.applies_to_all = 1
                   AND p.loop_tag_disabled = 0
                   AND (p.is_unlimited = 1 OR p.end_date IS NULL OR p.end_date >= %s)
                   AND NOT EXISTS (
                       SELECT 1 FROM {$wpdb->prefix}llp_promotion_products pp2
                       WHERE pp2.promotion_id = p.id AND pp2.product_type = 'qualifying'
                   )
                 LIMIT 1",
                $now
            ) );
            if ( $all_promo
                 && ( empty( $all_promo->start_date )
                      || strtotime( $all_promo->start_date ) <= current_time( 'timestamp' ) ) ) {
                $result[] = $all_promo;
            }
        }

        return $result;
    }
}
