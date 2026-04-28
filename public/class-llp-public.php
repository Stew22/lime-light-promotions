<?php
defined( 'ABSPATH' ) || exit;

class LLP_Public {

    private static $instance = null;

    /** Populated by force_bundle_discount_prices(); used by override_cart_item_name(). */
    private $bundle_sku_discount_map = [];

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init',                       [ $this, 'handle_email_optout' ] );
        // AJAX add-to-cart handler — bypasses all theme JS interception
        add_action( 'wp_ajax_llp_quick_add_product',        [ $this, 'handle_llp_atc' ] );
        add_action( 'wp_ajax_nopriv_llp_quick_add_product', [ $this, 'handle_llp_atc' ] );
        // Inline capture script output before ANY external script (highest priority)
        // so our window capture listener is registered before WoodMart's
        add_action( 'wp_head',                    [ $this, 'output_quick_add_capture_script' ], -9999 );
        add_action( 'wp_enqueue_scripts',         [ $this, 'enqueue_assets' ] );
        // Auto-apply cart fees and show notices
        add_action( 'woocommerce_before_cart',    [ $this, 'show_cart_promo_notice' ] );
        // Register BXgY selector as a WC cart fragment (auto-updates on cart change, no page refresh)
        add_filter( 'woocommerce_add_to_cart_fragments', [ $this, 'bxgy_cart_fragment' ] );
        // AJAX: return BXgY notice HTML (used by JS added_to_cart listener on product pages)
        add_action( 'wp_ajax_llp_get_bxgy_notice',        [ $this, 'ajax_get_bxgy_notice' ] );
        add_action( 'wp_ajax_nopriv_llp_get_bxgy_notice', [ $this, 'ajax_get_bxgy_notice' ] );
        // Bundle completer — shows incomplete bundle groups when qualifying item is added to cart
        add_filter( 'woocommerce_add_to_cart_fragments', [ $this, 'bundle_cart_fragment' ] );
        add_action( 'wp_ajax_llp_get_bundle_completer',        [ $this, 'ajax_get_bundle_completer' ] );
        add_action( 'wp_ajax_nopriv_llp_get_bundle_completer', [ $this, 'ajax_get_bundle_completer' ] );
        // Free item price + subtotal override in cart table AND mini-cart / flyout widget
        add_filter( 'woocommerce_cart_item_price',           [ $this, 'override_free_item_price' ],         10, 3 );
        add_filter( 'woocommerce_cart_item_subtotal',        [ $this, 'override_free_item_subtotal' ],      10, 3 );
        add_filter( 'woocommerce_widget_cart_item_quantity', [ $this, 'override_mini_cart_free_item_price' ], 10, 3 );
        // Bundle percentage discount: modify item prices directly so mini-cart, cart, and checkout
        // all show the same discounted price (priority 8, before free-item zero-price at 10/12).
        add_action( 'woocommerce_before_calculate_totals',   [ $this, 'force_bundle_discount_prices' ],  8 );
        add_action( 'woocommerce_cart_loaded_from_session',  [ $this, 'force_bundle_discount_prices' ] );
        add_action( 'woocommerce_before_calculate_totals',   [ $this, 'force_free_item_zero_price' ],  10 );
        add_action( 'woocommerce_cart_loaded_from_session',  [ $this, 'force_free_item_zero_price' ] );
        add_action( 'woocommerce_before_calculate_totals',   [ $this, 'force_sample_zero_price' ], 12 );
        add_action( 'woocommerce_cart_loaded_from_session',  [ $this, 'force_sample_zero_price' ] );
        // Cart item name: show promo badge on qualifying bundle items in the cart table
        add_filter( 'woocommerce_cart_item_name',            [ $this, 'override_cart_item_name' ], 10, 3 );
        // Remove free cart items when the Buy X Get Y coupon is removed
        add_action( 'woocommerce_removed_coupon',            [ $this, 'remove_free_items_on_coupon_removal' ] );
        // Restore llp_free_item flag from session after page refresh
        add_filter( 'woocommerce_get_cart_item_from_session', [ $this, 'restore_free_item_from_session' ], 10, 3 );
        // Product page promo badge — priority 21 sits between excerpt (20) and price (25),
        // well before any theme's add-to-cart wrapper so it never interferes with the button.
        add_action( 'woocommerce_single_product_summary', [ $this, 'show_product_promo_badge' ], 21 );
        // Deal Completer — horizontal product scroller on single product pages
        // Priority 35: renders AFTER the native Add to Cart button (priority 30) so the
        // deal completer buttons are never confused with the main "Add to Cart" button.
        add_action( 'woocommerce_single_product_summary',   [ $this, 'show_product_deal_completer' ], 35 );
        // Bundle Completer on product pages — priority 36, right after deal completer
        add_action( 'woocommerce_single_product_summary',   [ $this, 'show_product_bundle_completer' ], 36 );
        add_action( 'wp_ajax_llp_get_deal_completer',        [ $this, 'ajax_get_deal_completer' ] );
        add_action( 'wp_ajax_nopriv_llp_get_deal_completer', [ $this, 'ajax_get_deal_completer' ] );
        // Product loop promo tag
        if ( get_option( 'llp_loop_promo_tag_enabled', 1 ) ) {
            $tag_position = get_option( 'llp_loop_promo_tag_position', 'below_title' );
            if ( $tag_position === 'on_image' ) {
                // Output before any card content so the span is the first child of
                // li.product (which has position:relative). CSS then applies
                // position:absolute to overlay it on the product image.
                add_action( 'woocommerce_before_shop_loop_item', [ $this, 'show_loop_promo_tag' ], 5 );
                // Add a body class so the CSS knows which mode is active
                add_filter( 'body_class', [ $this, 'add_promo_tag_body_class' ] );
            } else {
                // "below_title": inline between product title and price — no clipping issues
                add_action( 'woocommerce_after_shop_loop_item_title', [ $this, 'show_loop_promo_tag' ], 5 );
            }
        }
    }

    /**
     * AJAX add-to-cart handler for bundle deals / promo product cards.
     * Triggered via wp_ajax_llp_quick_add_product — WoodMart has no interceptor for this.
     */
    public function handle_llp_atc() {
        $nonce      = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
        $product_id = isset( $_POST['product_id'] ) ? (int) $_POST['product_id'] : 0;

        if ( ! $product_id || ! wp_verify_nonce( $nonce, 'llp_atc' ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid request.', 'lime-light-promotions' ) ] );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
            wp_send_json_error( [ 'message' => __( 'Product unavailable.', 'lime-light-promotions' ) ] );
        }

        $cart_item_key = WC()->cart->add_to_cart( $product_id );

        if ( ! $cart_item_key ) {
            wp_send_json_error( [ 'message' => __( 'Could not add to cart.', 'lime-light-promotions' ) ] );
        }

        wp_send_json_success( [
            'cart_url'  => wc_get_cart_url(),
            'cart_hash' => WC()->cart->get_cart_hash(),
        ] );
    }

    public function handle_email_optout() {
        if ( ! isset( $_GET['llp_optout'], $_GET['llp_email'] ) ) return;

        $token = sanitize_text_field( wp_unslash( $_GET['llp_optout'] ) );
        $email = sanitize_email( urldecode( wp_unslash( $_GET['llp_email'] ) ) );

        if ( LLP_Email_Manager::process_optout( $token, $email ) ) {
            wp_die(
                '<div style="font-family:sans-serif;max-width:500px;margin:60px auto;text-align:center;">'
                . '<h2>✅ Unsubscribed</h2>'
                . '<p>You have been removed from our promotional emails. You will no longer receive promotion notifications from ' . esc_html( get_bloginfo( 'name' ) ) . '.</p>'
                . '<p><a href="' . esc_url( home_url( '/' ) ) . '">Return to shop</a></p>'
                . '</div>',
                __( 'Unsubscribed', 'lime-light-promotions' ),
                [ 'response' => 200 ]
            );
        } else {
            wp_die(
                __( 'Invalid or expired unsubscribe link.', 'lime-light-promotions' ),
                __( 'Error', 'lime-light-promotions' ),
                [ 'response' => 403 ]
            );
        }
    }

    /**
     * Output a capture-phase click handler in wp_head at priority -9999.
     * This runs before ANY external <script> tag — including WoodMart's — so our
     * window capture listener is always registered first and fires before WoodMart's.
     */
    public function output_quick_add_capture_script() {
        $ajax_url   = esc_url( admin_url( 'admin-ajax.php' ) );
        $add_to_cart = esc_js( __( 'Add to Cart',            'lime-light-promotions' ) );
        $adding      = esc_js( __( "Adding\u{2026}",             'lime-light-promotions' ) );
        $added       = esc_js( __( 'Added!',                 'lime-light-promotions' ) );
        $view_cart   = esc_js( __( 'View Cart',              'lime-light-promotions' ) );
        $error       = esc_js( __( 'Error adding to cart.',  'lime-light-promotions' ) );
        ?>
        <script id="llp-quick-add-capture">
        /* LLP: registered before all external scripts — fires before WoodMart's capture */
        (function() {
            var processing = false;

            function llpStopAndHandle(e) {
                var t = e.target;
                var btn = t && typeof t.closest === 'function' ? t.closest('.llp-quick-add') : null;

                /* Log every mousedown/click so we can see if our handler fires at all */
                if (e.type === 'mousedown') {
                    console.log('[LLP capture] mousedown — target:', t, '| matched .llp-quick-add:', !!btn);
                }

                if (!btn) return;

                /* Stop WoodMart (and everything else) from ever seeing this event */
                e.stopImmediatePropagation();
                e.preventDefault();

                /* mousedown pass: only block propagation; let click handle the work */
                if (e.type !== 'click') return;

                console.log('[LLP capture] click fired on .llp-quick-add');
                console.log('[LLP capture] btn element:', btn);
                console.log('[LLP capture] btn.dataset:', JSON.stringify(btn.dataset));

                if (btn.classList.contains('llp-busy') || btn.classList.contains('llp-done')) {
                    console.log('[LLP capture] skipped — already busy/done');
                    return;
                }

                var productId = btn.dataset.productId;
                var nonce     = btn.dataset.nonce;

                console.log('[LLP capture] productId:', productId, '| nonce:', nonce);

                if (!productId) {
                    console.error('[LLP capture] ERROR — productId is empty! Check data-product-id on the span.');
                    return;
                }

                processing = true;
                btn.classList.add('llp-busy');
                btn.textContent = '<?php echo $adding; ?>';

                console.log('[LLP capture] sending XHR — action=llp_quick_add_product, product_id=' + productId);

                var xhr = new XMLHttpRequest();
                xhr.open('POST', '<?php echo $ajax_url; ?>', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
                xhr.onload = function() {
                    processing = false;
                    var resp;
                    try { resp = JSON.parse(xhr.responseText); } catch(err) { resp = null; }
                    console.log('[LLP capture] XHR response (status ' + xhr.status + '):', resp);
                    if (resp && resp.success) {
                        btn.classList.remove('llp-busy');
                        btn.classList.add('llp-done');
                        btn.innerHTML = '\u2713 <?php echo $added; ?>' +
                            ' \u2014 <a href="' + resp.data.cart_url + '"><?php echo $view_cart; ?></a>';
                        /* Trigger WC fragment refresh to update cart count/mini-cart */
                        if (window.jQuery) window.jQuery(document.body).trigger('wc_fragment_refresh');
                    } else {
                        btn.classList.remove('llp-busy');
                        btn.textContent = '<?php echo $add_to_cart; ?>';
                        var msg = resp && resp.data && resp.data.message ? resp.data.message : '<?php echo $error; ?>';
                        console.error('[LLP capture] AJAX error:', msg);
                        alert(msg);
                    }
                };
                xhr.onerror = function() {
                    processing = false;
                    btn.classList.remove('llp-busy');
                    btn.textContent = '<?php echo $add_to_cart; ?>';
                    console.error('[LLP capture] XHR network error');
                };
                xhr.send(
                    'action=llp_quick_add_product' +
                    '&product_id=' + encodeURIComponent(productId) +
                    '&nonce='      + encodeURIComponent(nonce)
                );
            }

            /* Block form.cart from submitting while we process */
            document.addEventListener('submit', function(e) {
                if (processing && e.target && typeof e.target.matches === 'function' &&
                    e.target.matches('form.cart')) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                }
            }, true);

            window.addEventListener('mousedown', llpStopAndHandle, true);
            window.addEventListener('click',     llpStopAndHandle, true);
        }());
        </script>
        <?php
    }

    public function enqueue_assets() {
        if ( ! function_exists( 'is_woocommerce' ) ) return;

        // CSS loads on every frontend page — WoodMart homepage & custom product grids
        // are not detected by is_woocommerce() but still render product cards with our tags.
        if ( ! is_admin() ) {
            wp_enqueue_style( 'llp-public', LLP_PLUGIN_URL . 'public/css/llp-public.css', [], LLP_VERSION );
        }

        wp_enqueue_script( 'llp-public', LLP_PLUGIN_URL . 'public/js/llp-public.js', [ 'jquery' ], LLP_VERSION, true );
        wp_localize_script( 'llp-public', 'LLPPublic', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'llp_nonce' ),
            'i18n'    => [
                'adding'          => __( 'Adding…', 'lime-light-promotions' ),
                'added'           => __( 'Added!', 'lime-light-promotions' ),
                'add_to_cart'     => __( 'Add to Cart', 'lime-light-promotions' ),
                'error'           => __( 'Error adding to cart.', 'lime-light-promotions' ),
                'free_added'      => __( 'Free item added to your cart!', 'lime-light-promotions' ),
                'copied'          => __( 'Code copied!', 'lime-light-promotions' ),
                'add_free'        => __( 'Add Free Item', 'lime-light-promotions' ),
                'view_cart'       => __( 'View Cart', 'lime-light-promotions' ),
                // Multi-free-item messages (%d is replaced by the remaining count)
                'choose_one'      => __( 'Choose 1 more free item from this selection:', 'lime-light-promotions' ),
                'choose_more'     => __( 'Choose %d more free item(s) from this selection:', 'lime-light-promotions' ),
                'one_more'        => __( 'choose your next free item below.', 'lime-light-promotions' ),
                'more_remaining'  => __( '%d more free item(s) still to choose below.', 'lime-light-promotions' ),
            ],
        ] );
    }

    // ── Cart notice ────────────────────────────────────────────────────────────

    public function show_cart_promo_notice() {
        if ( ! WC()->cart ) return;
        $applied = WC()->cart->get_applied_coupons();
        foreach ( $applied as $code ) {
            $promo = LLP_Promotion::get_instance()->get_by_code( $code );
            if ( ! $promo ) continue;

            // Warehouse notice (supports multiple warehouses stored as JSON)
            if ( ! empty( $promo->warehouse_code ) ) {
                $wh_codes_raw = json_decode( $promo->warehouse_code, true );
                $wh_codes     = is_array( $wh_codes_raw ) ? $wh_codes_raw : [ $promo->warehouse_code ];
                $wh_codes     = array_filter( $wh_codes );
                if ( ! empty( $wh_codes ) ) {
                    $warehouses = json_decode( get_option( 'llp_warehouses', '[]' ), true ) ?: [];
                    $wh_labels  = [];
                    foreach ( $wh_codes as $code ) {
                        $label = $code;
                        foreach ( $warehouses as $wh ) {
                            if ( $wh['code'] === $code ) { $label = $code . ' — ' . $wh['name']; break; }
                        }
                        $wh_labels[] = $label;
                    }
                    wc_print_notice(
                        sprintf(
                            __( '🏭 This promotion is fulfilled from <strong>%s</strong>. Your order will be routed to this warehouse.', 'lime-light-promotions' ),
                            esc_html( implode( ', ', $wh_labels ) )
                        ),
                        'notice'
                    );
                }
            }

            // Sage code notice
            if ( ! empty( $promo->sage_code ) ) {
                wc_print_notice(
                    sprintf(
                        __( '📋 Sage Code <strong>%s</strong> has been applied to this order.', 'lime-light-promotions' ),
                        esc_html( $promo->sage_code )
                    ),
                    'notice'
                );
            }
        }

        // BXgY notices live in their own fragment wrapper so WC can refresh them without a page reload
        echo '<div class="llp-bxgy-cart-notices">';
        $this->render_bxgy_notices();
        echo '</div>';

        // Bundle completer — shows incomplete bundle groups
        echo '<div class="llp-bundle-completer">';
        echo $this->render_bundle_completer();
        echo '</div>';
    }

    /**
     * Render BXgY free-item notices for all applied BXgY coupons.
     * Extracted so it can be called by both show_cart_promo_notice(),
     * the WC cart fragment, and the AJAX endpoint.
     */
    private function render_bxgy_notices() {
        if ( ! WC()->cart ) return;
        $applied = WC()->cart->get_applied_coupons();
        foreach ( $applied as $code ) {
            $promo = LLP_Promotion::get_instance()->get_by_code( $code );
            if ( ! $promo || ! in_array( $promo->type, [ 'buy_x_get_y', 'buy_combo_get_y', 'buy_x_get_same' ], true ) ) continue;

            // buy_x_get_same: auto-added free items — show a simple "X of Y added free" notice
            if ( $promo->type === 'buy_x_get_same' ) {
                $qualifying_skus = wp_list_pluck( LLP_Promotion::get_instance()->get_products( $promo->id, 'qualifying' ), 'sku' );
                $buy             = max( 1, (int) $promo->buy_quantity );
                $get             = max( 1, (int) $promo->get_quantity );
                $total_free      = 0;
                $missing         = 0;
                $best_gap        = $buy; // smallest gap among qualifying SKUs

                foreach ( $qualifying_skus as $q_sku ) {
                    $q_paid = 0;
                    $q_free = 0;
                    foreach ( WC()->cart->get_cart() as $item ) {
                        if ( $item['data']->get_sku() !== $q_sku ) continue;
                        if ( ! empty( $item['llp_free_item'] ) && (int) $item['llp_promo_id'] === (int) $promo->id ) {
                            $q_free += (int) $item['quantity'];
                        } else {
                            $q_paid += (int) $item['quantity'];
                        }
                    }
                    $total_free += $q_free;
                    $gap = max( 0, $buy - $q_paid );
                    if ( $q_paid > 0 && $gap < $best_gap ) $best_gap = $gap;
                }

                if ( $total_free > 0 ) {
                    echo '<div class="llp-bxgy-nudge llp-bxgy-nudge--success">';
                    echo sprintf(
                        esc_html( _n( '🎁 %d free item added to your cart via %s!', '🎁 %d free items added to your cart via %s!', $total_free, 'lime-light-promotions' ) ),
                        $total_free, esc_html( $promo->name )
                    );
                    echo '</div>';
                } elseif ( $best_gap < $buy ) {
                    echo '<div class="llp-bxgy-nudge">';
                    echo sprintf(
                        esc_html__( 'Add %d more of the same item to get %d free (%s)!', 'lime-light-promotions' ),
                        $best_gap, $get, esc_html( $promo->name )
                    );
                    echo '</div>';
                }
                continue;
            }

            $qualifying_skus = wp_list_pluck( LLP_Promotion::get_instance()->get_products( $promo->id, 'qualifying' ), 'sku' );
            $qty_in_cart     = 0;
            $current_free    = 0;

            foreach ( WC()->cart->get_cart() as $item ) {
                $sku = $item['data']->get_sku();
                if ( in_array( $sku, $qualifying_skus, true ) ) $qty_in_cart += (int) $item['quantity'];
                if ( isset( $item['llp_free_item'], $item['llp_promo_id'] )
                    && $item['llp_free_item']
                    && (int) $item['llp_promo_id'] === (int) $promo->id ) {
                    $current_free += (int) $item['quantity'];
                }
            }

            $buy       = max( 1, (int) $promo->buy_quantity );
            $get       = max( 1, (int) $promo->get_quantity );
            $max_free  = ! empty( $promo->allow_stacking )
                ? (int) floor( $qty_in_cart / $buy ) * $get
                : ( $qty_in_cart >= $buy ? $get : 0 );
            $remaining = $max_free - $current_free;
            $needed    = max( 0, $buy - $qty_in_cart );

            if ( $needed > 0 ) {
                echo '<div class="llp-bxgy-nudge">';
                echo sprintf(
                    esc_html__( 'Add %d more qualifying item(s) to unlock your free %s!', 'lime-light-promotions' ),
                    $needed,
                    esc_html( $promo->name )
                );
                echo '</div>';
            } elseif ( $remaining > 0 ) {
                // Compute sets_earned the same way free_item_selector does so we can pass
                // it directly and avoid a second (potentially failing) eligibility re-check.
                $sets_earned_val = ! empty( $promo->allow_stacking )
                    ? (int) floor( $qty_in_cart / $buy )
                    : ( $qty_in_cart >= $buy ? 1 : 0 );

                echo '<div class="llp-free-item-cart-notice" data-promo-id="' . esc_attr( $promo->id ) . '" data-promo-code="' . esc_attr( $promo->promo_code ) . '">';
                echo '<p class="llp-free-item-cart-notice__heading">';
                echo '<span class="llp-free-item-cart-notice__icon">🎁</span> ';
                echo '<strong>' . esc_html__( 'You\'ve unlocked free items!', 'lime-light-promotions' ) . '</strong> ';
                if ( $remaining > 1 ) {
                    echo sprintf( esc_html__( 'Choose %d free item(s) below:', 'lime-light-promotions' ), $remaining );
                } else {
                    echo esc_html__( 'Choose your free item below:', 'lime-light-promotions' );
                }
                echo '</p>';
                echo do_shortcode( '[llp_free_item_selector code="' . esc_attr( $promo->promo_code ) . '" sets="' . $sets_earned_val . '"]' );
                echo '</div>';
            }
        }
    }

    /** WC cart fragment — keeps the BXgY notice in sync whenever the cart changes. */
    public function bxgy_cart_fragment( $fragments ) {
        ob_start();
        echo '<div class="llp-bxgy-cart-notices">';
        $this->render_bxgy_notices();
        echo '</div>';
        $fragments['.llp-bxgy-cart-notices'] = ob_get_clean();
        return $fragments;
    }

    /** AJAX — returns BXgY notice HTML for JS injection on non-cart pages (e.g. product page). */
    public function ajax_get_bxgy_notice() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        ob_start();
        $this->render_bxgy_notices();
        $html = ob_get_clean();
        wp_send_json_success( [ 'html' => $html, 'has_content' => '' !== trim( $html ) ] );
    }

    // ── Bundle Completer ───────────────────────────────────────────────────────

    /** WC cart fragment — keeps the bundle completer in sync on cart pages. */
    public function bundle_cart_fragment( $fragments ) {
        ob_start();
        echo '<div class="llp-bundle-completer">';
        echo $this->render_bundle_completer();
        echo '</div>';
        $fragments['.llp-bundle-completer'] = ob_get_clean();
        return $fragments;
    }

    /** AJAX — returns bundle completer HTML for JS injection on product/shop pages. */
    public function ajax_get_bundle_completer() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        $html = $this->render_bundle_completer();
        wp_send_json_success( [ 'html' => $html, 'has_content' => '' !== trim( $html ) ] );
    }

    /** Output the bundle completer on single product pages (initial page load). */
    public function show_product_bundle_completer() {
        echo '<div class="llp-bundle-completer">';
        echo $this->render_bundle_completer();
        echo '</div>';
    }

    /**
     * Scan all active bundle promotions. For each one where at least one qualifying
     * item is in cart but the bundle is not yet fully complete, render a grouped
     * horizontal carousel prompting the customer to finish the bundle.
     */
    public function render_bundle_completer() {
        if ( ! WC()->cart ) return '';

        // Build SKU → qty map from current cart
        $cart_sku_qty = [];
        foreach ( WC()->cart->get_cart() as $item ) {
            if ( ! isset( $item['data'] ) ) continue;
            $sku = $item['data']->get_sku();
            if ( $sku ) {
                $cart_sku_qty[ $sku ] = ( $cart_sku_qty[ $sku ] ?? 0 ) + (int) $item['quantity'];
            }
        }
        if ( empty( $cart_sku_qty ) ) return '';

        global $wpdb;
        $now    = current_time( 'mysql' );
        $now_ts = current_time( 'timestamp' );

        $promos = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}llp_promotions
             WHERE type = 'bundle' AND status = 'active'
             AND (is_unlimited = 1 OR end_date IS NULL OR end_date >= %s)
             ORDER BY id DESC",
            $now
        ) );

        if ( empty( $promos ) ) return '';

        $pm     = LLP_Promotion::get_instance();
        $output = '';

        foreach ( $promos as $promo ) {
            if ( ! empty( $promo->start_date ) && strtotime( $promo->start_date ) > $now_ts ) continue;

            // Visibility gate
            if ( $promo->visibility === 'logged_in' && ! is_user_logged_in() ) continue;
            if ( $promo->visibility === 'guest'     && is_user_logged_in() )   continue;
            if ( str_starts_with( $promo->visibility, 'role_' ) ) {
                $required_role = substr( $promo->visibility, 5 );
                if ( ! is_user_logged_in() || ! in_array( $required_role, wp_get_current_user()->roles, true ) ) continue;
            }
            if ( ! LLP_Promotion::user_passes_roles( $promo ) )      continue;
            if ( ! LLP_Promotion::user_passes_price_list( $promo ) ) continue;

            // Build groups
            if ( ! empty( $promo->qualifying_group_quantities ) ) {
                $groups = $pm->get_qualifying_groups( $promo->id, 1 );
            } else {
                $skus   = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                $groups = $skus ? [ [ 'quantity' => 1, 'skus' => $skus ] ] : [];
            }
            if ( empty( $groups ) ) continue;

            // Show only if at least one item in cart but bundle not yet complete
            $groups_done = 0;
            $any_in_cart = false;
            foreach ( $groups as $group ) {
                $qty = 0;
                foreach ( $group['skus'] as $sku ) $qty += $cart_sku_qty[ $sku ] ?? 0;
                if ( $qty > 0 )                    $any_in_cart = true;
                if ( $qty >= $group['quantity'] )   $groups_done++;
            }

            if ( ! $any_in_cart )                        continue; // nothing from this bundle in cart
            if ( $groups_done >= count( $groups ) )       continue; // already complete — coupon handles the discount

            $output .= $this->render_bundle_promo_block( $promo, $groups, $cart_sku_qty );
        }

        return $output;
    }

    /** Renders one bundle promotion's completer block (header + progress + groups carousel). */
    private function render_bundle_promo_block( $promo, array $groups, array $cart_sku_qty ) {
        $nonce        = wp_create_nonce( 'llp_atc' );
        $total_groups = count( $groups );
        $groups_done  = 0;
        foreach ( $groups as $group ) {
            $qty = 0;
            foreach ( $group['skus'] as $sku ) $qty += $cart_sku_qty[ $sku ] ?? 0;
            if ( $qty >= $group['quantity'] ) $groups_done++;
        }
        $pct = $total_groups > 0 ? (int) round( $groups_done / $total_groups * 100 ) : 0;

        $discount_text = '';
        if ( (float) $promo->discount_value > 0 ) {
            $discount_text = $promo->discount_type === 'percentage'
                ? (int) $promo->discount_value . '% ' . __( 'OFF', 'lime-light-promotions' )
                : strip_tags( wc_price( $promo->discount_value ) ) . ' ' . __( 'OFF', 'lime-light-promotions' );
        }

        ob_start();
        ?>
        <div class="llp-bc__promo">

            <div class="llp-bc__header">
                <div class="llp-bc__header-text">
                    <span class="llp-bc__title"><?php esc_html_e( 'Complete the Bundle', 'lime-light-promotions' ); ?></span>
                    <span class="llp-bc__promo-name"><?php echo esc_html( $promo->name ); ?></span>
                </div>
                <?php if ( $discount_text ) : ?>
                    <span class="llp-bc__discount-badge"><?php echo esc_html( $discount_text ); ?></span>
                <?php endif; ?>
            </div>

            <div class="llp-bc__progress-wrap">
                <div class="llp-bc__bar-track">
                    <div class="llp-bc__bar-fill" style="width:<?php echo esc_attr( $pct ); ?>%"></div>
                </div>
                <span class="llp-bc__progress-text">
                    <?php printf(
                        esc_html__( '%1$d of %2$d groups complete', 'lime-light-promotions' ),
                        $groups_done, $total_groups
                    ); ?>
                </span>
            </div>

            <div class="llp-bc__groups-scroll-wrap" style="overflow-x:auto !important;overflow-y:visible !important;width:100% !important;-webkit-overflow-scrolling:touch;">
            <div class="llp-bc__groups-track" style="display:flex !important;flex-direction:row !important;flex-wrap:nowrap !important;align-items:flex-start !important;gap:16px !important;width:max-content !important;min-width:100% !important;padding-bottom:4px !important;">

            <?php foreach ( $groups as $gi => $group ) :
                $qty_in_cart = 0;
                foreach ( $group['skus'] as $sku ) $qty_in_cart += $cart_sku_qty[ $sku ] ?? 0;
                $group_done = $qty_in_cart >= $group['quantity'];
                $still_need = max( 0, $group['quantity'] - $qty_in_cart );

                // Resolve SKUs → WC products
                $group_products = [];
                foreach ( $group['skus'] as $sku ) {
                    $pid = wc_get_product_id_by_sku( $sku );
                    if ( ! $pid ) {
                        $pid = (int) $wpdb->get_var( $wpdb->prepare(
                            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_sku' AND meta_value=%s LIMIT 1",
                            $sku
                        ) );
                    }
                    if ( $pid ) {
                        $p = wc_get_product( $pid );
                        if ( $p ) $group_products[] = [
                            'product'  => $p,
                            'qty_cart' => $cart_sku_qty[ $sku ] ?? 0,
                        ];
                    }
                }
                if ( empty( $group_products ) ) continue;
            ?>
                <div class="llp-bc__group<?php echo $group_done ? ' llp-bc__group--done' : ' llp-bc__group--needed'; ?>"
                     style="flex:0 0 auto;min-width:260px;max-width:520px;box-sizing:border-box;">

                    <div class="llp-bc__group-header">
                        <span class="llp-bc__group-badge<?php echo $group_done ? ' llp-bc__group-badge--done' : ''; ?>">
                            <?php echo $group_done ? '&#10003;' : esc_html( $gi + 1 ); ?>
                        </span>
                        <span class="llp-bc__group-label">
                            <?php if ( $group_done ) :
                                esc_html_e( 'Group complete', 'lime-light-promotions' );
                            else :
                                printf(
                                    esc_html( _n( 'Add %d of these:', 'Add %d of these:', $still_need, 'lime-light-promotions' ) ),
                                    $still_need
                                );
                            endif; ?>
                        </span>
                        <span class="llp-bc__group-counter"><?php echo esc_html( $qty_in_cart ); ?>/<?php echo esc_html( $group['quantity'] ); ?></span>
                    </div>

                    <div class="llp-bc__group-scroll-wrap" style="overflow-x:auto !important;overflow-y:visible !important;width:100% !important;-webkit-overflow-scrolling:touch;">
                    <div class="llp-bc__group-grid" style="display:flex !important;flex-direction:row !important;flex-wrap:nowrap !important;align-items:stretch !important;gap:10px !important;">

                    <?php foreach ( $group_products as $gp ) :
                        $fp       = $gp['product'];
                        $pid      = $fp->get_id();
                        $qty_cart = $gp['qty_cart'];
                        $is_var   = $fp->is_type( 'variable' );
                        $in_stock = $fp->is_in_stock();
                        $thumb    = get_the_post_thumbnail_url( $pid, 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();
                    ?>
                        <div class="llp-bc__card<?php echo $qty_cart ? ' llp-bc__card--in-cart' : ''; ?>"
                             style="flex:0 0 150px !important;width:150px !important;min-width:150px !important;max-width:150px !important;box-sizing:border-box !important;">
                            <?php if ( $qty_cart ) : ?>
                                <span class="llp-bc__card-badge">&#10003; <?php echo esc_html( $qty_cart ); ?></span>
                            <?php endif; ?>
                            <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" class="llp-bc__card-img-link" tabindex="-1">
                                <img src="<?php echo esc_url( $thumb ); ?>"
                                     alt="<?php echo esc_attr( $fp->get_name() ); ?>"
                                     class="llp-bc__card-img" loading="lazy" />
                            </a>
                            <div class="llp-bc__card-body">
                                <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" class="llp-bc__card-name"><?php echo esc_html( $fp->get_name() ); ?></a>
                                <span class="llp-bc__card-price"><?php echo wp_kses_post( $fp->get_price_html() ); ?></span>
                            </div>
                            <div class="llp-bc__card-footer">
                                <?php if ( $is_var ) : ?>
                                    <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" class="llp-bc__card-btn llp-bc__card-btn--select">
                                        <?php esc_html_e( 'Select Options', 'lime-light-promotions' ); ?>
                                    </a>
                                <?php elseif ( $in_stock ) : ?>
                                    <button type="button" class="llp-bc__card-btn llp-bc-add"
                                        data-product-id="<?php echo esc_attr( $pid ); ?>"
                                        data-nonce="<?php echo esc_attr( $nonce ); ?>">
                                        + <?php esc_html_e( 'Add', 'lime-light-promotions' ); ?>
                                    </button>
                                <?php else : ?>
                                    <span class="llp-bc__card-btn llp-bc__card-btn--oos"><?php esc_html_e( 'Out of Stock', 'lime-light-promotions' ); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    </div><!-- /.llp-bc__group-grid -->
                    </div><!-- /.llp-bc__group-scroll-wrap -->
                </div><!-- /.llp-bc__group -->
            <?php endforeach; ?>

            </div><!-- /.llp-bc__groups-track -->
            </div><!-- /.llp-bc__groups-scroll-wrap -->

        </div><!-- /.llp-bc__promo -->
        <?php
        return ob_get_clean();
    }

    // ── Free item price override ───────────────────────────────────────────────

    public function override_free_item_price( $price, $cart_item, $cart_item_key ) {
        if ( isset( $cart_item['llp_free_item'] ) && $cart_item['llp_free_item'] ) {
            $regular = $cart_item['data']->get_regular_price();
            $original_html = $regular > 0
                ? '<del>' . wc_price( (float) $regular ) . '</del> '
                : '';
            return $original_html . '<span class="llp-free-price">' . __( 'FREE', 'lime-light-promotions' ) . '</span>';
        }
        return $price;
    }

    public function override_free_item_subtotal( $subtotal, $cart_item, $cart_item_key ) {
        if ( isset( $cart_item['llp_free_item'] ) && $cart_item['llp_free_item'] ) {
            return wc_price( 0 );
        }
        if ( ! empty( $cart_item['llp_sample_promo_id'] ) ) {
            return wc_price( 0 );
        }
        return $subtotal;
    }

    /**
     * Override price HTML in the WC mini-cart widget (and WoodMart flyout AJAX cart).
     * `woocommerce_cart_item_price` only fires in the cart TABLE template; the mini-cart
     * widget template uses `woocommerce_widget_cart_item_quantity` instead.
     *
     * @param string $quantity_html  Full "<span class="quantity">…</span>" block produced by template.
     * @param array  $cart_item
     * @param string $cart_item_key
     * @return string
     */
    public function override_mini_cart_free_item_price( $quantity_html, $cart_item, $cart_item_key ) {
        $is_free   = ! empty( $cart_item['llp_free_item'] );
        $is_sample = ! empty( $cart_item['llp_sample_promo_id'] );

        if ( ! $is_free && ! $is_sample ) {
            return $quantity_html;
        }

        $regular   = isset( $cart_item['data'] ) ? $cart_item['data']->get_regular_price() : 0;
        $price_html = $regular > 0
            ? '<del>' . wc_price( (float) $regular ) . '</del>&nbsp;'
            : '';
        $price_html .= '<span class="llp-free-price">' . __( 'FREE', 'lime-light-promotions' ) . '</span>';

        $qty = isset( $cart_item['quantity'] ) ? $cart_item['quantity'] : 1;

        return '<span class="quantity">' . sprintf( '%s &times; %s', $qty, $price_html ) . '</span>';
    }

    public function remove_free_items_on_coupon_removal( $coupon_code ) {
        $promo = LLP_Promotion::get_instance()->get_by_code( $coupon_code );
        if ( ! $promo || ! in_array( $promo->type, [ 'buy_x_get_y', 'buy_combo_get_y', 'buy_x_get_same' ], true ) ) return;

        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( isset( $cart_item['llp_free_item'] ) && $cart_item['llp_free_item']
                && isset( $cart_item['llp_promo_id'] ) && (int) $cart_item['llp_promo_id'] === (int) $promo->id ) {
                WC()->cart->remove_cart_item( $cart_item_key );
            }
        }
    }

    public function restore_free_item_from_session( $cart_item, $values, $key ) {
        if ( isset( $values['llp_free_item'] ) ) {
            $cart_item['llp_free_item'] = $values['llp_free_item'];
        }
        if ( isset( $values['llp_promo_id'] ) ) {
            $cart_item['llp_promo_id'] = $values['llp_promo_id'];
        }
        if ( isset( $values['llp_gwp_promo_id'] ) ) {
            $cart_item['llp_gwp_promo_id'] = $values['llp_gwp_promo_id'];
        }
        if ( isset( $values['llp_free_group'] ) ) {
            $cart_item['llp_free_group'] = (int) $values['llp_free_group'];
        }
        if ( isset( $values['llp_sample_promo_id'] ) ) {
            $cart_item['llp_sample_promo_id'] = $values['llp_sample_promo_id'];
        }
        if ( isset( $values['llp_bxgs_sku'] ) ) {
            $cart_item['llp_bxgs_sku'] = $values['llp_bxgs_sku'];
        }
        // Set price to R0 immediately so mini-cart fragments and any code that reads
        // the price before calculate_totals() runs already sees the correct value.
        if ( ! empty( $cart_item['llp_free_item'] ) && isset( $cart_item['data'] ) ) {
            $cart_item['data']->set_price( 0 );
        }
        if ( ! empty( $cart_item['llp_sample_promo_id'] ) && isset( $cart_item['data'] ) ) {
            $cart_item['data']->set_price( 0 );
        }
        return $cart_item;
    }

    /**
     * For applied bundle promos with a percentage discount, multiply qualifying item
     * prices by (1 - pct/100) so the discounted price shows everywhere — cart table,
     * mini-cart, flyout, checkout, and order line items.
     * Fixed-amount bundle discounts are still handled as cart fees by the coupon manager.
     */
    public function force_bundle_discount_prices( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        if ( ! $cart instanceof WC_Cart ) {
            $cart = WC()->cart;
        }
        if ( ! $cart ) return;

        $applied_coupons = array_map( 'strtolower', $cart->get_applied_coupons() );
        if ( empty( $applied_coupons ) ) return;

        $pm  = LLP_Promotion::get_instance();
        $map = [];

        foreach ( $applied_coupons as $code ) {
            $promo = $pm->get_by_code( $code );
            if ( ! $promo || $promo->type !== 'bundle' ) continue;
            if ( $promo->discount_type !== 'percentage' || (float) $promo->discount_value <= 0 ) continue;

            $multiplier = 1 - ( (float) $promo->discount_value / 100 );

            if ( ! empty( $promo->qualifying_group_quantities ) ) {
                $qual_groups = $pm->get_qualifying_groups( $promo->id, 1 );
                foreach ( $qual_groups as $group ) {
                    foreach ( $group['skus'] as $sku ) {
                        $map[ $sku ] = [ 'name' => $promo->name, 'pct' => (float) $promo->discount_value, 'multiplier' => $multiplier ];
                    }
                }
            } else {
                $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                foreach ( $qualifying_skus as $sku ) {
                    $map[ $sku ] = [ 'name' => $promo->name, 'pct' => (float) $promo->discount_value, 'multiplier' => $multiplier ];
                }
            }
        }

        $this->bundle_sku_discount_map = $map;

        if ( empty( $map ) ) return;

        foreach ( $cart->get_cart() as $cart_item ) {
            if ( ! isset( $cart_item['data'] ) ) continue;
            if ( ! empty( $cart_item['llp_free_item'] ) ) continue;
            $sku = $cart_item['data']->get_sku();
            if ( ! isset( $map[ $sku ] ) ) continue;

            $original = (float) $cart_item['data']->get_regular_price();
            if ( $original <= 0 ) $original = (float) $cart_item['data']->get_price();
            $cart_item['data']->set_price( $original * $map[ $sku ]['multiplier'] );
        }
    }

    /**
     * Append a small inline badge to qualifying bundle items in the cart TABLE.
     * e.g. "Summer Bundle — 30% OFF"
     */
    public function override_cart_item_name( $product_name, $cart_item, $cart_item_key ) {
        if ( empty( $this->bundle_sku_discount_map ) ) return $product_name;
        $sku = isset( $cart_item['data'] ) ? $cart_item['data']->get_sku() : '';
        if ( ! isset( $this->bundle_sku_discount_map[ $sku ] ) ) return $product_name;
        $info  = $this->bundle_sku_discount_map[ $sku ];
        $badge = sprintf(
            ' <span class="llp-bundle-item-badge">%s &mdash; %d%% %s</span>',
            esc_html( $info['name'] ),
            (int) $info['pct'],
            esc_html__( 'OFF', 'lime-light-promotions' )
        );
        return $product_name . $badge;
    }

    public function force_sample_zero_price( WC_Cart $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        foreach ( $cart->get_cart() as $item ) {
            if ( ! empty( $item['llp_sample_promo_id'] ) ) {
                $item['data']->set_price( 0 );
            }
        }
    }

    public function force_free_item_zero_price( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        $applied_coupons = array_map( 'strtolower', $cart->get_applied_coupons() );
        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( ! isset( $cart_item['llp_free_item'] ) || ! $cart_item['llp_free_item'] ) continue;

            // GWP (auto-gift) items are never coupon-gated — auto_apply_gwp() removes them
            // when the spend threshold drops, so we always keep them at R0.
            if ( isset( $cart_item['llp_gwp_promo_id'] ) ) {
                $cart_item['data']->set_price( 0 );
                continue;
            }

            // BXgY items: only stay R0 while the originating promo coupon is in the cart.
            // If the coupon was removed, let WC restore the normal price.
            $promo_id = isset( $cart_item['llp_promo_id'] ) ? (int) $cart_item['llp_promo_id'] : 0;
            if ( $promo_id ) {
                $promo = LLP_Promotion::get_instance()->get( $promo_id );
                if ( $promo && ! in_array( strtolower( $promo->promo_code ), $applied_coupons, true ) ) {
                    continue;
                }
            }
            $cart_item['data']->set_price( 0 );
        }
    }

    // ── Product promo badge ────────────────────────────────────────────────────

    public function show_product_promo_badge() {
        global $product;
        if ( ! $product instanceof WC_Product ) {
            $product = wc_get_product( get_the_ID() );
        }
        if ( ! $product instanceof WC_Product ) return;

        $promo = LLP_Coupon_Manager::get_instance()->get_active_promo_for_product( $product, false );
        if ( ! $promo ) return;

        $pm = LLP_Promotion::get_instance();

        // Visibility check
        if ( $promo->visibility === 'logged_in' && ! is_user_logged_in() ) return;
        if ( $promo->visibility === 'guest'     && is_user_logged_in() )   return;
        if ( str_starts_with( $promo->visibility, 'role_' ) ) {
            $required_role = substr( $promo->visibility, 5 );
            if ( ! is_user_logged_in() || ! in_array( $required_role, wp_get_current_user()->roles, true ) ) return;
        }
        if ( ! LLP_Promotion::user_passes_roles( $promo ) )      return;
        if ( ! LLP_Promotion::user_passes_price_list( $promo ) ) return;

        // Usage eligibility: hide badge if the current user has exhausted their allowance
        if ( is_user_logged_in() ) {
            $email = wp_get_current_user()->user_email;
            if ( $promo->usage_type === 'single_use' && $pm->has_single_use_been_used( $promo->id, $email ) ) return;
            if ( $promo->usage_type === 'first_order' ) {
                $orders = wc_get_orders( [ 'customer' => get_current_user_id(), 'limit' => 1, 'status' => [ 'completed', 'processing' ] ] );
                if ( ! empty( $orders ) ) return;
            }
        }

        echo '<div class="llp-product-promo-badge">';
        echo '<span class="llp-product-promo-badge__label">' . esc_html__( 'Promotion Active', 'lime-light-promotions' ) . '</span>';
        echo '<p class="llp-product-promo-badge__desc">' . wp_kses_post( $promo->description ?: $promo->name ) . '</p>';
        if ( $promo->promo_code ) {
            echo '<span class="llp-product-promo-badge__code">' . esc_html__( 'Code:', 'lime-light-promotions' ) . ' <strong>' . esc_html( strtoupper( $promo->promo_code ) ) . '</strong></span>';
        }
        echo '</div>';
    }

    // ── Product loop promo tag ─────────────────────────────────────────────────

    /** Adds a body class when the promo tag is in on-image mode, used by CSS. */
    public function add_promo_tag_body_class( $classes ) {
        $classes[] = 'llp-promo-tag-on-image';
        return $classes;
    }

    /**
     * Render the promotion badge in the product loop.
     *
     * "below_title" mode: hooked to woocommerce_after_shop_loop_item_title — inline
     *   between title and price. Inline styles guarantee visibility regardless of caching.
     *
     * "on_image" mode: hooked to woocommerce_before_shop_loop_item — the span is the
     *   first child of li.product (position:relative). CSS positions it absolutely over
     *   the product image. This bypasses the image-link's overflow:hidden entirely.
     */
    public function show_loop_promo_tag() {
        global $product;
        if ( ! $product instanceof WC_Product ) {
            $product = wc_get_product( get_the_ID() );
        }
        if ( ! $product instanceof WC_Product ) return;

        $promos = LLP_Coupon_Manager::get_instance()->get_active_promos_for_product( $product, false );
        if ( empty( $promos ) ) return;

        $on_image = get_option( 'llp_loop_promo_tag_position', 'below_title' ) === 'on_image';
        $corner   = get_option( 'llp_loop_promo_tag_corner', 'top-left' );
        $v_edge   = str_starts_with( $corner, 'bottom' ) ? 'bottom' : 'top';

        // Filter visibility and group by side
        $by_side = [];
        foreach ( $promos as $promo ) {
            if ( $promo->visibility === 'logged_in' && ! is_user_logged_in() ) continue;
            if ( $promo->visibility === 'guest'     && is_user_logged_in() )   continue;
            if ( str_starts_with( $promo->visibility, 'role_' ) ) {
                $required_role = substr( $promo->visibility, 5 );
                if ( ! is_user_logged_in() || ! in_array( $required_role, wp_get_current_user()->roles, true ) ) continue;
            }
            if ( ! LLP_Promotion::user_passes_roles( $promo ) )      continue;
            if ( ! LLP_Promotion::user_passes_price_list( $promo ) ) continue;
            $side              = ! empty( $promo->loop_tag_side ) ? $promo->loop_tag_side : 'left';
            $by_side[ $side ][] = $promo;
        }

        if ( empty( $by_side ) ) return;

        // For below_title mode treat all promos as one group (no spatial left/right)
        if ( ! $on_image ) {
            $all = array_merge( ...array_values( $by_side ) );
            $this->render_promo_tag_group( $all, false, '', '' );
            return;
        }

        // on_image: one tag per side, each cycling through its promos
        foreach ( $by_side as $side => $side_promos ) {
            $h_edge  = $side === 'right' ? 'right' : 'left';
            $pos_css = $v_edge . ':10px;' . $h_edge . ':10px;'
                     . ( $h_edge === 'left' ? 'right:auto;' : 'left:auto;' )
                     . ( $v_edge === 'top'  ? 'bottom:auto;' : 'top:auto;' );
            $this->render_promo_tag_group( $side_promos, true, $pos_css, $side );
        }
    }

    /** Renders a single tag element (static or rotating) for a group of promos. */
    private function render_promo_tag_group( array $promos, bool $on_image, string $pos_css, string $side ) {
        $first       = $promos[0];
        $first_label = $this->get_loop_promo_label( $first );
        $first_bg    = $this->get_loop_promo_color( $first->type );
        $rotating    = count( $promos ) > 1;

        // Build data attributes for JS cycling when there are multiple promos
        $data_attrs = '';
        if ( $rotating ) {
            $labels = [];
            $colors = [];
            foreach ( $promos as $p ) {
                $labels[] = $this->get_loop_promo_label( $p );
                $colors[] = $this->get_loop_promo_color( $p->type );
            }
            $data_attrs = ' data-labels="' . esc_attr( wp_json_encode( $labels ) ) . '"'
                        . ' data-colors="' . esc_attr( wp_json_encode( $colors ) ) . '"';
        }

        $classes   = 'llp-loop-promo-tag llp-loop-promo-' . esc_attr( $first->type )
                   . ' llp-loop-promo-side-' . esc_attr( $side ?: 'left' )
                   . ( $rotating ? ' llp-rotating-tag' : '' );

        if ( $on_image ) {
            printf(
                '<span class="%s" style="position:absolute;%sz-index:9;display:inline-block;background:%s;color:#fff;font-size:11px;font-weight:700;line-height:1.4;padding:4px 10px;border-radius:4px;letter-spacing:.4px;text-transform:uppercase;pointer-events:none;max-width:calc(50%% - 20px);white-space:normal;word-break:break-word;"%s>%s</span>',
                $classes,
                $pos_css,
                esc_attr( $first_bg ),
                $data_attrs,
                esc_html( $first_label )
            );
        } else {
            printf(
                '<span class="%s" style="display:inline-block;background:%s;color:#fff;font-size:11px;font-weight:700;line-height:1.4;padding:3px 10px;border-radius:4px;letter-spacing:.4px;text-transform:uppercase;margin:4px 2px 6px 0;max-width:100%%;white-space:normal;word-break:break-word;"%s>%s</span>',
                $classes,
                esc_attr( $first_bg ),
                $data_attrs,
                esc_html( $first_label )
            );
        }
    }

    private function get_loop_promo_label( $promo ) {
        // Admin-defined custom label takes priority over the auto-generated one.
        if ( ! empty( $promo->loop_tag_label ) ) {
            return $promo->loop_tag_label;
        }
        switch ( $promo->type ) {
            case 'buy_x_get_y':
                return sprintf( __( 'Buy %d Get %d Free', 'lime-light-promotions' ), (int) $promo->buy_quantity, (int) $promo->get_quantity );
            case 'buy_x_pay_y':
                return sprintf( __( 'Buy %d for R%s', 'lime-light-promotions' ), (int) $promo->buy_quantity, number_format( (float) $promo->discount_value, 2 ) );
            case 'buy_combo_get_y':
                return sprintf( __( 'Combo Deal – Get %d Free', 'lime-light-promotions' ), (int) $promo->get_quantity );
            case 'discount':
                if ( $promo->discount_type === 'percentage' ) {
                    return $promo->discount_value . '% ' . __( 'Off', 'lime-light-promotions' );
                }
                return __( 'Promotion', 'lime-light-promotions' );
            case 'amount':
                return __( 'Amount Off', 'lime-light-promotions' );
            case 'free_shipping':
                return __( 'Free Shipping', 'lime-light-promotions' );
            case 'brand_gwp':
                return __( 'Free Gift with Brand Spend', 'lime-light-promotions' );
            case 'crosssell':
                return $promo->discount_value . ( $promo->discount_type === 'percentage' ? '%' : 'R' ) . ' ' . __( 'Off', 'lime-light-promotions' );
            case 'category_discount':
                return $promo->discount_value . ( $promo->discount_type === 'percentage' ? '%' : 'R' ) . ' ' . __( 'Off', 'lime-light-promotions' );
            case 'flash_sale':
                return '⚡ ' . $promo->discount_value . ( $promo->discount_type === 'percentage' ? '%' : 'R' ) . ' ' . __( 'Flash Sale', 'lime-light-promotions' );
            case 'exact_qty_deal':
                return sprintf( __( 'Buy %d – Special Price', 'lime-light-promotions' ), (int) $promo->exact_qty );
            case 'cashback':
                return $promo->discount_value . ( $promo->discount_type === 'percentage' ? '%' : 'R' ) . ' ' . __( 'Cashback', 'lime-light-promotions' );
            case 'birthday':
                return __( 'Birthday Discount', 'lime-light-promotions' );
            case 'progressive_loyalty':
                return __( 'Loyalty Reward', 'lime-light-promotions' );
            case 'deposit':
                return sprintf( __( '%d%% Deposit Available', 'lime-light-promotions' ), (int) $promo->deposit_percentage );
            case 'auto_sample':
                return __( 'Free Sample', 'lime-light-promotions' );
            default:
                return __( 'Promotion', 'lime-light-promotions' );
        }
    }

    private function get_loop_promo_color( $type ) {
        // Admin custom colour overrides per-type defaults when set.
        $custom = get_option( 'llp_loop_promo_tag_color', '' );
        if ( $custom !== '' ) {
            return $custom;
        }
        $map = [
            'buy_x_get_y'        => '#10b981',
            'buy_x_get_same'     => '#10b981',
            'buy_x_pay_y'        => '#0ea5e9',
            'buy_combo_get_y'    => '#8b5cf6',
            'discount'           => '#6366f1',
            'amount'             => '#f59e0b',
            'free_shipping'      => '#3b82f6',
            'brand_gwp'          => '#10b981',
            'crosssell'          => '#f59e0b',
            'category_discount'  => '#6366f1',
            'flash_sale'         => '#ef4444',
            'exact_qty_deal'     => '#f97316',
            'cashback'           => '#10b981',
            'birthday'           => '#ec4899',
            'progressive_loyalty'=> '#8b5cf6',
            'deposit'            => '#64748b',
            'auto_sample'        => '#06b6d4',
        ];
        return $map[ $type ] ?? '#6366f1';
    }

    // ── Deal Completer ──────────────────────────────────────────────────────────

    /** Render the Deal Completer section on a single product page. */
    public function show_product_deal_completer() {
        global $product;
        if ( ! $product ) return;
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_deal_completer escapes internally
        echo $this->render_deal_completer( $product->get_id() );
    }

    /** AJAX: refresh the Deal Completer HTML after an add-to-cart. */
    public function ajax_get_deal_completer() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        $product_id = isset( $_POST['product_id'] ) ? (int) $_POST['product_id'] : 0;
        if ( ! $product_id ) wp_send_json_error();
        $html = $this->render_deal_completer( $product_id );
        wp_send_json_success( [ 'html' => $html, 'has_content' => '' !== trim( $html ) ] );
    }

    /**
     * Build the Deal Completer block HTML.
     *
     * Shows all qualifying products for the active promo on this product in a
     * horizontal scroller with a progress bar and quick-add buttons.
     *
     * Supported promotion types:
     *   buy_x_get_y, buy_x_pay_y  — needs buy_quantity qualifying items (counted by total qty)
     *   bundle                     — needs all qualifying SKUs present (counted by distinct SKUs)
     *   discount, amount           — needs buy_quantity items when buy_quantity > 0
     *   exact_qty_deal             — needs exactly exact_qty items (shown as target)
     *   moq_reward                 — needs moq_min_qty items
     *
     * @param int $product_id WooCommerce product ID of the page being viewed.
     * @return string HTML, or empty string when the block should not appear.
     */
    private function render_deal_completer( $product_id ) {
        $product = wc_get_product( $product_id );
        if ( ! $product ) return '';

        $promo = LLP_Coupon_Manager::get_instance()->get_active_promo_for_product( $product, true );
        if ( ! $promo ) return '';

        $pm          = LLP_Promotion::get_instance();
        $product_ids = $pm->get_product_ids_for_promotion( $promo->id, 'qualifying' );
        if ( empty( $product_ids ) ) return '';

        $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );

        // ── Determine target quantity and cart-count method per promotion type ──
        // $count_distinct = true  → progress counts how many distinct qualifying SKUs are in cart
        //                         (bundle: need 1 of each product, not N of one product)
        // $count_distinct = false → progress counts total qualifying item quantity in cart
        $target_qty     = 0;
        $count_distinct = false;

        switch ( $promo->type ) {
            case 'buy_x_get_y':
            case 'buy_x_pay_y':
                $target_qty = (int) ( $promo->buy_quantity ?? 0 );
                break;

            case 'discount':
            case 'amount':
                $target_qty = (int) ( $promo->buy_quantity ?? 0 );
                break;

            case 'moq_reward':
                $target_qty = (int) ( $promo->moq_min_qty ?: $promo->buy_quantity ?? 0 );
                break;

            case 'exact_qty_deal':
                $target_qty = (int) ( $promo->exact_qty ?? 0 );
                break;

            case 'bundle':
                // Flat bundle: every listed SKU must be in cart at least once.
                // Target = number of distinct qualifying products. Count distinct too.
                $target_qty     = count( $qualifying_skus );
                $count_distinct = true;
                break;

            default:
                // All other types (free_shipping, tiered_volume, category_discount, etc.)
                // do not have a "add N items to complete the deal" concept.
                return '';
        }

        if ( $target_qty < 1 ) return '';

        // ── Count cart progress ─────────────────────────────────────────────────
        $cart_count = 0;
        if ( WC()->cart ) {
            if ( $count_distinct ) {
                // Count how many of the qualifying SKUs are present (at least 1 of each).
                foreach ( $qualifying_skus as $s ) {
                    foreach ( WC()->cart->get_cart() as $item ) {
                        if ( isset( $item['data'] ) && $item['data']->get_sku() === $s && (int) $item['quantity'] > 0 ) {
                            $cart_count++;
                            break; // only count this SKU once
                        }
                    }
                }
            } else {
                // Count total quantity of qualifying items in cart.
                foreach ( WC()->cart->get_cart() as $item ) {
                    if ( isset( $item['data'] ) && in_array( $item['data']->get_sku(), $qualifying_skus, true ) ) {
                        $cart_count += (int) $item['quantity'];
                    }
                }
            }
        }

        $remaining = max( 0, $target_qty - $cart_count );
        $pct       = min( 100, (int) round( ( $cart_count / $target_qty ) * 100 ) );

        if ( $cart_count >= $target_qty ) {
            $status_text  = __( '✓ Deal unlocked!', 'lime-light-promotions' );
            $status_class = 'llp-dc__status--unlocked';
        } elseif ( $cart_count > 0 ) {
            $status_text  = sprintf(
                _n( 'Add %d more to unlock the deal', 'Add %d more to unlock the deal', $remaining, 'lime-light-promotions' ),
                $remaining
            );
            $status_class = 'llp-dc__status--progress';
        } else {
            $status_text  = sprintf(
                _n( 'Add %d item to unlock the deal', 'Add %d items to unlock the deal', $target_qty, 'lime-light-promotions' ),
                $target_qty
            );
            $status_class = 'llp-dc__status--start';
        }

        $atc_nonce = wp_create_nonce( 'llp_atc' );

        ob_start();
        ?>
        <div class="llp-deal-completer" data-product-id="<?php echo esc_attr( $product_id ); ?>">

            <div class="llp-dc__header">
                <span class="llp-dc__title"><?php esc_html_e( 'Complete the Deal', 'lime-light-promotions' ); ?></span>
                <span class="llp-dc__promo-name"><?php echo esc_html( $promo->name ); ?></span>
            </div>

            <div class="llp-dc__progress-wrap">
                <div class="llp-dc__status <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_text ); ?></div>
                <div class="llp-dc__bar-track">
                    <div class="llp-dc__bar-fill" style="width:<?php echo esc_attr( $pct ); ?>%"></div>
                </div>
                <div class="llp-dc__counter"><?php echo esc_html( $cart_count ); ?>&thinsp;/&thinsp;<?php echo esc_html( $target_qty ); ?></div>
            </div>

            <div class="llp-dc__scroller-wrap">
                <div class="llp-dc__scroller">
                    <?php foreach ( $product_ids as $pid ) :
                        // Skip the product the user is already viewing — they have the
                        // native Add to Cart button above; showing it again here caused
                        // confusion and "wrong product added" reports.
                        if ( (int) $pid === (int) $product_id ) continue;
                        $p = wc_get_product( $pid );
                        if ( ! $p || ! $p->is_purchasable() ) continue;

                        $thumb    = get_the_post_thumbnail_url( $pid, 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src( 'woocommerce_thumbnail' );
                        $is_var   = $p->is_type( 'variable' );
                        $in_stock = $p->is_in_stock();
                        $sku      = $p->get_sku();
                        $qty_cart = 0;
                        if ( WC()->cart && in_array( $sku, $qualifying_skus, true ) ) {
                            foreach ( WC()->cart->get_cart() as $ci ) {
                                if ( isset( $ci['data'] ) && $ci['data']->get_sku() === $sku ) {
                                    $qty_cart += (int) $ci['quantity'];
                                }
                            }
                        }
                    ?>
                        <div class="llp-dc__card<?php echo $qty_cart ? ' llp-dc__card--in-cart' : ''; ?>">
                            <?php if ( $qty_cart ) : ?>
                                <span class="llp-dc__card-badge">&#10003; <?php echo esc_html( $qty_cart ); ?></span>
                            <?php endif; ?>
                            <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" class="llp-dc__card-img-link" tabindex="-1">
                                <img src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( $p->get_name() ); ?>" class="llp-dc__card-img" loading="lazy" />
                            </a>
                            <div class="llp-dc__card-body">
                                <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" class="llp-dc__card-name"><?php echo esc_html( $p->get_name() ); ?></a>
                                <span class="llp-dc__card-price"><?php echo wp_kses_post( $p->get_price_html() ); ?></span>
                            </div>
                            <div class="llp-dc__card-footer">
                                <?php if ( $is_var ) : ?>
                                    <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" class="llp-dc__atc-btn llp-dc__atc-btn--select">
                                        <?php esc_html_e( 'Select Options', 'lime-light-promotions' ); ?>
                                    </a>
                                <?php elseif ( $in_stock ) : ?>
                                    <button type="button" class="llp-dc__atc-btn llp-dc-add"
                                        data-product-id="<?php echo esc_attr( $pid ); ?>"
                                        data-nonce="<?php echo esc_attr( $atc_nonce ); ?>">
                                        + <?php esc_html_e( 'Add', 'lime-light-promotions' ); ?>
                                    </button>
                                <?php else : ?>
                                    <span class="llp-dc__atc-btn llp-dc__atc-btn--oos"><?php esc_html_e( 'Out of Stock', 'lime-light-promotions' ); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
        <?php
        return ob_get_clean();
    }

    // ── AJAX: Quick add to cart ────────────────────────────────────────────────

    public function ajax_quick_add() {
        check_ajax_referer( 'llp_add_to_cart', 'nonce' );
        $product_id = isset( $_POST['product_id'] ) ? (int) $_POST['product_id'] : 0;
        if ( ! $product_id ) wp_send_json_error();

        $result = WC()->cart->add_to_cart( $product_id );
        if ( $result ) {
            WC()->cart->calculate_totals();
            wp_send_json_success( [
                'message'    => __( 'Added to cart!', 'lime-light-promotions' ),
                'cart_count' => WC()->cart->get_cart_contents_count(),
                'cart_url'   => wc_get_cart_url(),
            ] );
        } else {
            wp_send_json_error( [ 'message' => __( 'Could not add to cart.', 'lime-light-promotions' ) ] );
        }
    }
}
