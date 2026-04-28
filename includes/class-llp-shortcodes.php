<?php
defined( 'ABSPATH' ) || exit;

class LLP_Shortcodes {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // [llp_promo_banner code="HAIRCOLOR6"]        — specific code
        add_shortcode( 'llp_promo_banner',        [ $this, 'promo_banner' ] );
        // [llp_promo_products code="HAIRCOLOR6"]     — specific code product grid
        add_shortcode( 'llp_promo_products',      [ $this, 'promo_products' ] );
        // [llp_free_item_selector code="HAIRCOLOR6"] — specific code free item picker
        add_shortcode( 'llp_free_item_selector',  [ $this, 'free_item_selector' ] );
        // [llp_product_promo]  — auto-detects the current product; outputs nothing if not on promo
        add_shortcode( 'llp_product_promo',       [ $this, 'product_promo_auto' ] );
        // [llp_promo_debug]  — admin-only diagnostic: shows why a promo isn't rendering
        add_shortcode( 'llp_promo_debug',         [ $this, 'promo_debug' ] );
    }

    // ── Promo Banner ──────────────────────────────────────────────────────────

    public function promo_banner( $atts ) {
        $atts = shortcode_atts( [ 'code' => '' ], $atts, 'llp_promo_banner' );
        $code = sanitize_text_field( $atts['code'] );

        $promo = $code ? LLP_Promotion::get_instance()->get_by_code( $code ) : null;
        if ( ! $promo || $promo->status !== 'active' ) return '';

        if ( $promo->visibility === 'logged_in' && ! is_user_logged_in() ) return '';
        if ( $promo->visibility === 'guest'     && is_user_logged_in() )   return '';
        if ( str_starts_with( $promo->visibility, 'role_' ) ) {
            $required_role = substr( $promo->visibility, 5 );
            if ( ! is_user_logged_in() || ! in_array( $required_role, wp_get_current_user()->roles, true ) ) return '';
        }
        if ( ! LLP_Promotion::user_passes_roles( $promo ) )      return '';
        if ( ! LLP_Promotion::user_passes_price_list( $promo ) ) return '';

        return $this->render_promo_banner( $promo );
    }

    // ── Promo Products ────────────────────────────────────────────────────────

    public function promo_products( $atts ) {
        $atts = shortcode_atts( [ 'code' => '', 'limit' => 12, 'columns' => 4 ], $atts, 'llp_promo_products' );
        $code = sanitize_text_field( $atts['code'] );

        $promo = $code ? LLP_Promotion::get_instance()->get_by_code( $code ) : null;
        if ( ! $promo || $promo->status !== 'active' ) return '';

        // Visibility check
        if ( $promo->visibility === 'logged_in' && ! is_user_logged_in() ) return '';
        if ( $promo->visibility === 'guest'     && is_user_logged_in() )   return '';
        if ( str_starts_with( $promo->visibility, 'role_' ) ) {
            $required_role = substr( $promo->visibility, 5 );
            if ( ! is_user_logged_in() || ! in_array( $required_role, wp_get_current_user()->roles, true ) ) return '';
        }
        if ( ! LLP_Promotion::user_passes_roles( $promo ) )      return '';
        if ( ! LLP_Promotion::user_passes_price_list( $promo ) ) return '';

        // Get qualifying product IDs
        if ( $promo->applies_to_all ) {
            $query_args = [
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => (int) $atts['limit'],
            ];
        } else {
            $product_ids = LLP_Promotion::get_instance()->get_product_ids_for_promotion( $promo->id, 'qualifying' );
            if ( empty( $product_ids ) ) return '';
            $query_args = [
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'post__in'       => $product_ids,
                'posts_per_page' => (int) $atts['limit'],
            ];
        }

        $products_query = new WP_Query( $query_args );
        if ( ! $products_query->have_posts() ) return '';

        $columns = (int) $atts['columns'];
        ob_start();
        ?>
        <div class="llp-promo-products" data-promo-id="<?php echo esc_attr( $promo->id ); ?>">
            <h4 class="llp-promo-products__title">
                <?php printf( esc_html__( 'Products in "%s"', 'lime-light-promotions' ), esc_html( $promo->name ) ); ?>
            </h4>
            <div class="llp-promo-products__scroll-wrap" style="overflow-x:auto !important;overflow-y:visible !important;width:100% !important;-webkit-overflow-scrolling:touch;padding-bottom:12px !important;">
            <div class="llp-promo-products__grid llp-cols-<?php echo esc_attr( $columns ); ?>" style="display:flex !important;flex-direction:row !important;flex-wrap:nowrap !important;width:max-content !important;min-width:100% !important;gap:16px !important;align-items:stretch !important;">
                <?php while ( $products_query->have_posts() ) :
                    $products_query->the_post();
                    $product = wc_get_product( get_the_ID() );
                    if ( ! $product ) continue;
                    ?>
                    <div class="llp-promo-product-card" style="width:190px !important;min-width:190px !important;max-width:190px !important;flex-shrink:0 !important;flex-grow:0 !important;box-sizing:border-box !important;">
                        <a href="<?php echo esc_url( get_permalink() ); ?>" class="llp-promo-product-card__img-wrap">
                            <?php if ( has_post_thumbnail() ) : ?>
                                <?php the_post_thumbnail( 'woocommerce_thumbnail', [ 'class' => 'llp-promo-product-card__img' ] ); ?>
                            <?php else : ?>
                                <img src="<?php echo esc_url( wc_placeholder_img_src() ); ?>" alt="" class="llp-promo-product-card__img">
                            <?php endif; ?>
                        </a>
                        <div class="llp-promo-product-card__body">
                            <h5 class="llp-promo-product-card__name">
                                <a href="<?php echo esc_url( get_permalink() ); ?>"><?php the_title(); ?></a>
                            </h5>
                            <span class="llp-promo-product-card__price"><?php echo $product->get_price_html(); ?></span>
                            <?php if ( $product->is_in_stock() ) : ?>
                                <?php if ( $product->is_type( 'variable' ) ) : ?>
                                    <a href="<?php echo esc_url( get_permalink() ); ?>" class="llp-btn llp-btn--secondary">
                                        <?php esc_html_e( 'Select Options', 'lime-light-promotions' ); ?>
                                    </a>
                                <?php else : ?>
                                    <span class="llp-quick-add"
                                        role="button"
                                        tabindex="0"
                                        data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
                                        data-nonce="<?php echo esc_attr( wp_create_nonce( 'llp_atc' ) ); ?>">
                                        <?php esc_html_e( 'Add to Cart', 'lime-light-promotions' ); ?>
                                    </span>
                                <?php endif; ?>
                            <?php else : ?>
                                <span class="llp-out-of-stock"><?php esc_html_e( 'Out of Stock', 'lime-light-promotions' ); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; wp_reset_postdata(); ?>
            </div><!-- /.llp-promo-products__grid -->
            </div><!-- /.llp-promo-products__scroll-wrap -->
        </div>
        <?php
        return ob_get_clean();
    }

    // ── Free Item Selector ────────────────────────────────────────────────────

    public function free_item_selector( $atts ) {
        $atts = shortcode_atts( [ 'code' => '', 'sets' => '' ], $atts, 'llp_free_item_selector' );
        $code = sanitize_text_field( $atts['code'] );

        $promo = $code ? LLP_Promotion::get_instance()->get_by_code( $code ) : null;
        if ( ! $promo || ! in_array( $promo->type, [ 'buy_x_get_y', 'buy_combo_get_y' ], true ) || $promo->status !== 'active' ) return '';

        $pm  = LLP_Promotion::get_instance();
        $buy = max( 1, (int) $promo->buy_quantity );

        // Allow the caller (e.g. render_bxgy_notices) to pass a pre-computed sets_earned
        // so we don't redundantly re-check eligibility and risk returning '' due to
        // any data discrepancy in the second check.
        if ( $atts['sets'] !== '' ) {
            $sets_earned = max( 0, (int) $atts['sets'] );
        } else {
            // How many times the qualifying set appears in cart (0 if cart not ready)
            $sets_earned = 0;
            if ( WC()->cart ) {
                if ( $promo->type === 'buy_combo_get_y' ) {
                    // Combo: sets_earned = 1 if all groups satisfied; stacking not supported for combo
                    $qual_groups = $pm->get_qualifying_groups( $promo->id, 1 );
                    $combo_met   = true;
                    foreach ( $qual_groups as $group ) {
                        $qty = 0;
                        foreach ( WC()->cart->get_cart() as $cart_item ) {
                            if ( in_array( $cart_item['data']->get_sku(), $group['skus'], true ) ) {
                                $qty += (int) $cart_item['quantity'];
                            }
                        }
                        if ( $qty < $group['quantity'] ) { $combo_met = false; break; }
                    }
                    $sets_earned = $combo_met ? 1 : 0;
                } else {
                    $qualifying_skus = wp_list_pluck( $pm->get_products( $promo->id, 'qualifying' ), 'sku' );
                    $qualifying_qty  = 0;
                    foreach ( WC()->cart->get_cart() as $cart_item ) {
                        if ( in_array( $cart_item['data']->get_sku(), $qualifying_skus, true ) ) {
                            $qualifying_qty += (int) $cart_item['quantity'];
                        }
                    }
                    $sets_earned = ! empty( $promo->allow_stacking )
                        ? (int) floor( $qualifying_qty / $buy )
                        : ( $qualifying_qty >= $buy ? 1 : 0 );
                }
            }
        }
        if ( $sets_earned <= 0 ) return '';

        // Load free groups (structured, with per-group quantity)
        $free_groups = $pm->get_free_groups( $promo->id, (int) $promo->get_quantity ?: 1 );
        if ( empty( $free_groups ) ) return '';

        // Count how many of each group's free items are already in cart
        $chosen_per_group = array_fill( 0, count( $free_groups ), 0 );
        if ( WC()->cart ) {
            foreach ( WC()->cart->get_cart() as $cart_item ) {
                if ( ! isset( $cart_item['llp_free_item'], $cart_item['llp_promo_id'] ) ) continue;
                if ( ! $cart_item['llp_free_item'] || (int) $cart_item['llp_promo_id'] !== (int) $promo->id ) continue;
                $gi = isset( $cart_item['llp_free_group'] ) ? (int) $cart_item['llp_free_group'] : 0;
                if ( isset( $chosen_per_group[ $gi ] ) ) {
                    $chosen_per_group[ $gi ] += (int) $cart_item['quantity'];
                }
            }
        }

        ob_start();
        ?>
        <div class="llp-free-item-selector" data-promo-id="<?php echo esc_attr( $promo->id ); ?>">
            <h4 class="llp-free-item-selector__title">
                <?php esc_html_e( 'Choose your free item(s) below:', 'lime-light-promotions' ); ?>
            </h4>

            <div class="llp-free-item-groups-scroll-wrap">
            <div class="llp-free-item-groups-track">

            <?php foreach ( $free_groups as $gi => $group ) :
                $group_qty_needed  = (int) $group['quantity'] * $sets_earned;
                $group_qty_chosen  = $chosen_per_group[ $gi ] ?? 0;
                $group_remaining   = max( 0, $group_qty_needed - $group_qty_chosen );

                // Build WC_Product list for this group
                $group_products = [];
                foreach ( $group['skus'] as $sku ) {
                    $pid = wc_get_product_id_by_sku( $sku );
                    if ( ! $pid ) {
                        // Direct DB fallback — wc_get_product_id_by_sku can miss
                        // in AJAX contexts when the WC object cache is cold.
                        global $wpdb;
                        $pid = (int) $wpdb->get_var( $wpdb->prepare(
                            "SELECT post_id FROM {$wpdb->postmeta}
                             WHERE meta_key = '_sku' AND meta_value = %s LIMIT 1",
                            $sku
                        ) );
                    }
                    if ( $pid ) {
                        $p = wc_get_product( $pid );
                        if ( $p ) $group_products[] = $p;
                    }
                }
                if ( empty( $group_products ) ) continue;
                ?>
                <div class="llp-free-item-group" data-group="<?php echo esc_attr( $gi ); ?>">
                    <h5 class="llp-free-item-group__heading">
                        <?php if ( count( $free_groups ) > 1 ) : ?>
                            <span class="llp-free-item-group__number"><?php echo esc_html( $gi + 1 ); ?></span>
                        <?php endif; ?>
                        <?php
                        if ( $group_remaining > 0 ) {
                            printf(
                                esc_html__( 'Choose %d free item(s):', 'lime-light-promotions' ),
                                $group_remaining
                            );
                        } else {
                            esc_html_e( '✓ Selection complete', 'lime-light-promotions' );
                        }
                        ?>
                    </h5>

                    <?php if ( $group_remaining > 0 ) : ?>
                        <div class="llp-free-item-selector__scroll-wrap" style="overflow-x:auto !important;overflow-y:visible !important;width:100% !important;-webkit-overflow-scrolling:touch;">
                        <div class="llp-free-item-selector__grid" style="display:flex !important;flex-direction:row !important;flex-wrap:nowrap !important;align-items:stretch !important;gap:12px !important;">
                            <?php foreach ( $group_products as $fp ) : ?>
                                <div class="llp-free-item-card" style="flex:0 0 180px !important;width:180px !important;min-width:180px !important;max-width:180px !important;box-sizing:border-box !important;">
                                    <div class="llp-free-item-card__img">
                                        <?php echo $fp->get_image( 'woocommerce_thumbnail' ); ?>
                                    </div>
                                    <div class="llp-free-item-card__body">
                                        <h5><?php echo esc_html( $fp->get_name() ); ?></h5>
                                        <span class="llp-free-badge"><?php esc_html_e( 'FREE', 'lime-light-promotions' ); ?></span>
                                        <?php $regular = (float) $fp->get_regular_price(); ?>
                                        <?php if ( $regular > 0 ) : ?>
                                            <span class="llp-free-item-original-price"><del><?php echo wc_price( $regular ); ?></del></span>
                                        <?php endif; ?>
                                        <a href="#" class="llp-add-free-item button"
                                            data-product-id="<?php echo esc_attr( $fp->get_id() ); ?>"
                                            data-promo-id="<?php echo esc_attr( $promo->id ); ?>"
                                            data-group="<?php echo esc_attr( $gi ); ?>"
                                            data-nonce="<?php echo esc_attr( wp_create_nonce( 'llp_nonce' ) ); ?>">
                                            <?php esc_html_e( 'Add Free Item', 'lime-light-promotions' ); ?>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div><!-- /.llp-free-item-selector__grid -->
                        </div><!-- /.llp-free-item-selector__scroll-wrap -->
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            </div><!-- /.llp-free-item-groups-track -->
            </div><!-- /.llp-free-item-groups-scroll-wrap -->

            <div class="llp-free-item-selector__notice" id="llp-free-item-notice"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    // ── Auto product promo (no code needed) ───────────────────────────────────

    /**
     * [llp_product_promo]
     *
     * Place this once in your WoodMart product page template (via a Custom HTML widget
     * or the theme's "Custom Shortcode" element). It automatically detects the current
     * product and outputs the promotion banner + optional free-item selector.
     * Returns a completely empty string (no wrapper, no whitespace) when the product
     * is not on any active promotion, so no gap or text ever appears.
     *
     * Optional attributes:
     *   show_products="1"  — also render a mini grid of other products in the same promo
     *   columns="4"        — columns for the mini grid (default 4)
     *   limit="6"          — max products in the mini grid (default 6)
     */
    public function product_promo_auto( $atts ) {
        $atts = shortcode_atts( [
            'show_products' => '0',
            'columns'       => 4,
            'limit'         => 6,
        ], $atts, 'llp_product_promo' );

        // Resolve the current product
        $product = $this->get_current_product();
        if ( ! $product ) return '';

        // Find an active promotion for this product (explicit match only — no applies_to_all fallback)
        $promo = LLP_Coupon_Manager::get_instance()->get_active_promo_for_product( $product, false );
        if ( ! $promo ) return '';

        // Visibility gate
        if ( $promo->visibility === 'logged_in' && ! is_user_logged_in() ) return '';
        if ( $promo->visibility === 'guest'     && is_user_logged_in() )   return '';
        if ( str_starts_with( $promo->visibility, 'role_' ) ) {
            $required_role = substr( $promo->visibility, 5 );
            if ( ! is_user_logged_in() || ! in_array( $required_role, wp_get_current_user()->roles, true ) ) return '';
        }
        if ( ! LLP_Promotion::user_passes_roles( $promo ) )      return '';
        if ( ! LLP_Promotion::user_passes_price_list( $promo ) ) return '';

        // Usage eligibility: hide if the logged-in user has already used their allowance
        if ( is_user_logged_in() ) {
            $pm_inst = LLP_Promotion::get_instance();
            $email   = wp_get_current_user()->user_email;
            if ( $promo->usage_type === 'single_use' && $pm_inst->has_single_use_been_used( $promo->id, $email ) ) return '';
            if ( $promo->usage_type === 'first_order' ) {
                $orders = wc_get_orders( [ 'customer' => get_current_user_id(), 'limit' => 1, 'status' => [ 'completed', 'processing' ] ] );
                if ( ! empty( $orders ) ) return '';
            }
        }

        // Build output — banner first
        $output = $this->render_promo_banner( $promo );

        // Buy X Get Y: show the free-item selector
        if ( $promo->type === 'buy_x_get_y' ) {
            $output .= $this->free_item_selector( [ 'code' => $promo->promo_code ] );
        }

        // Bundle: show the bundle completer (groups carousel) directly under the banner
        if ( $promo->type === 'bundle' ) {
            $bc_html = LLP_Public::get_instance()->render_bundle_completer();
            $output .= '<div class="llp-bundle-completer">' . $bc_html . '</div>';
        }

        // Optional mini product grid
        if ( ! empty( $atts['show_products'] ) && $atts['show_products'] !== '0' ) {
            $output .= $this->promo_products( [
                'code'    => $promo->promo_code,
                'limit'   => (int) $atts['limit'],
                'columns' => (int) $atts['columns'],
            ] );
        }

        return $output;
    }

    // ── Promo Debug (admin-only diagnostic) ───────────────────────────────────

    /**
     * [llp_promo_debug] — outputs a diagnostic table explaining why a promo
     * tag / banner is or is not rendering on this page. Admin-only.
     */
    public function promo_debug( $atts ) {
        if ( ! current_user_can( 'manage_options' ) ) return '';

        $atts = shortcode_atts( [ 'code' => '' ], $atts, 'llp_promo_debug' );

        ob_start();
        echo '<div style="background:#fff;border:2px solid #f60;padding:16px;font-family:monospace;font-size:13px;line-height:1.6;max-width:800px;">';
        echo '<strong style="font-size:15px;">&#128270; LLP Promo Debug</strong><br><br>';

        // ── 1. Product resolution ─────────────────────────────────────────────
        $product = $this->get_current_product();
        $pid     = $product ? $product->get_id()  : null;
        $sku     = $product ? $product->get_sku() : null;
        $ptype   = $product ? $product->get_type() : 'n/a';

        echo '<strong>1. Product resolution</strong><br>';
        if ( $product ) {
            echo '&nbsp;&nbsp;&#10003; Found: ID=' . esc_html( $pid ) . ', SKU=<em>' . ( $sku ?: '<none>' ) . '</em>, type=' . esc_html( $ptype ) . '<br>';
        } else {
            echo '&nbsp;&nbsp;&#10007; No product found for this page context. Is this a single product page or inside a WC loop?<br>';
        }

        // ── 2. Loop tag enabled setting ───────────────────────────────────────
        $loop_tag_enabled = get_option( 'llp_loop_promo_tag_enabled', '1' );
        echo '<br><strong>2. Loop promo tag setting</strong><br>';
        echo '&nbsp;&nbsp;llp_loop_promo_tag_enabled = <em>' . esc_html( $loop_tag_enabled ) . '</em> ';
        echo $loop_tag_enabled ? '&#10003; enabled' : '&#10007; DISABLED — tags will never show in loops';
        echo '<br>';

        // ── 3. Active promo lookup ────────────────────────────────────────────
        echo '<br><strong>3. Active promo lookup (require_explicit=false)</strong><br>';
        if ( ! $product ) {
            echo '&nbsp;&nbsp;&#8211; Skipped (no product)<br>';
        } else {
            $promo = LLP_Coupon_Manager::get_instance()->get_active_promo_for_product( $product, false );
            if ( $promo ) {
                echo '&nbsp;&nbsp;&#10003; Promo found: ID=' . esc_html( $promo->id )
                   . ', code=<em>' . esc_html( $promo->promo_code ) . '</em>'
                   . ', type=' . esc_html( $promo->type )
                   . ', status=' . esc_html( $promo->status )
                   . '<br>';
            } else {
                echo '&nbsp;&nbsp;&#10007; No active promo found. Possible reasons:<br>';
                echo '&nbsp;&nbsp;&nbsp;&nbsp;- Product has no SKU (SKU=' . ( $sku ? esc_html( $sku ) : '<strong>EMPTY</strong>' ) . ')<br>';
                echo '&nbsp;&nbsp;&nbsp;&nbsp;- No promotion with status=active exists for this product/SKU<br>';
                echo '&nbsp;&nbsp;&nbsp;&nbsp;- Promotion start_date is in the future<br>';
                echo '&nbsp;&nbsp;&nbsp;&nbsp;- No promotion has applies_to_all=1<br>';
            }
        }

        // ── 4. Explicit code lookup (if provided) ─────────────────────────────
        $code = sanitize_text_field( $atts['code'] );
        if ( $code ) {
            echo '<br><strong>4. Explicit code lookup: <em>' . esc_html( $code ) . '</em></strong><br>';
            $promo_by_code = LLP_Promotion::get_instance()->get_by_code( $code );
            if ( ! $promo_by_code ) {
                echo '&nbsp;&nbsp;&#10007; No promotion found with that code.<br>';
            } else {
                echo '&nbsp;&nbsp;ID=' . esc_html( $promo_by_code->id )
                   . ', status=<em>' . esc_html( $promo_by_code->status ) . '</em>'
                   . ', applies_to_all=' . esc_html( $promo_by_code->applies_to_all )
                   . ', start=' . esc_html( $promo_by_code->start_date ?: 'none' )
                   . ', end=' . esc_html( $promo_by_code->end_date ?: 'none' )
                   . '<br>';
                echo '&nbsp;&nbsp;visibility=' . esc_html( $promo_by_code->visibility )
                   . ', is_unlimited=' . esc_html( $promo_by_code->is_unlimited )
                   . '<br>';

                // Visibility gate check
                $vis_ok = true;
                if ( $promo_by_code->visibility === 'logged_in' && ! is_user_logged_in() ) {
                    echo '&nbsp;&nbsp;&#10007; Visibility=logged_in but user is NOT logged in<br>';
                    $vis_ok = false;
                }
                if ( $promo_by_code->visibility === 'guest' && is_user_logged_in() ) {
                    echo '&nbsp;&nbsp;&#10007; Visibility=guest but user IS logged in<br>';
                    $vis_ok = false;
                }
                if ( $vis_ok ) {
                    echo '&nbsp;&nbsp;&#10003; Visibility check passes<br>';
                }
            }
        }

        // ── 5. All active promotions + their free item SKUs ──────────────────
        global $wpdb;
        $table      = $wpdb->prefix . 'llp_promotions';
        $prod_table = $wpdb->prefix . 'llp_promotion_products';
        $active = $wpdb->get_results( "SELECT id, promo_code, type, status, applies_to_all, start_date, end_date FROM {$table} WHERE status = 'active' ORDER BY id DESC LIMIT 10" );
        echo '<br><strong>5. All active promotions (latest 10) + free item SKU resolution</strong><br>';
        if ( empty( $active ) ) {
            echo '&nbsp;&nbsp;&#10007; No promotions with status=active found in DB. Run the cron or check dates.<br>';
        } else {
            foreach ( $active as $row ) {
                echo '&nbsp;&nbsp;<strong>ID=' . esc_html( $row->id ) . '</strong>'
                   . ' code=<em>' . esc_html( $row->promo_code ) . '</em>'
                   . ' type=' . esc_html( $row->type )
                   . ' applies_to_all=' . esc_html( $row->applies_to_all )
                   . '<br>';

                // Show qualifying SKUs
                $qual_skus = $wpdb->get_col( $wpdb->prepare(
                    "SELECT sku FROM {$prod_table} WHERE promotion_id = %d AND product_type = 'qualifying'",
                    $row->id
                ) );
                echo '&nbsp;&nbsp;&nbsp;&nbsp;Qualifying SKUs: ';
                echo $qual_skus ? '<em>' . esc_html( implode( ', ', $qual_skus ) ) . '</em>' : '<strong style="color:#ef4444;">NONE</strong>';
                echo '<br>';

                // Show free item SKUs and whether they resolve
                $free_rows = $wpdb->get_results( $wpdb->prepare(
                    "SELECT sku, group_index FROM {$prod_table} WHERE promotion_id = %d AND product_type = 'free' ORDER BY group_index, id",
                    $row->id
                ) );
                if ( empty( $free_rows ) ) {
                    echo '&nbsp;&nbsp;&nbsp;&nbsp;Free SKUs: <strong style="color:#ef4444;">NONE — no free items configured for this promotion!</strong><br>';
                } else {
                    echo '&nbsp;&nbsp;&nbsp;&nbsp;Free SKUs (group → sku → resolves?):<br>';
                    foreach ( $free_rows as $fr ) {
                        $pid = wc_get_product_id_by_sku( $fr->sku );
                        if ( ! $pid ) {
                            // Try direct DB fallback in case object cache is stale
                            $pid = (int) $wpdb->get_var( $wpdb->prepare(
                                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value = %s LIMIT 1",
                                $fr->sku
                            ) );
                        }
                        $p       = $pid ? wc_get_product( $pid ) : null;
                        $status  = $p ? '&#10003; ' . esc_html( $p->get_name() ) . ' (ID=' . $pid . ')' : '<strong style="color:#ef4444;">&#10007; NOT FOUND — SKU does not match any WC product</strong>';
                        echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Group ' . esc_html( $fr->group_index ) . ' | SKU=<em>' . esc_html( $fr->sku ) . '</em> → ' . $status . '<br>';
                    }
                }
            }
        }

        // ── 6. Scheduled promotions (may need cron to fire) ───────────────────
        $scheduled = $wpdb->get_results( "SELECT id, promo_code, status, start_date FROM {$table} WHERE status = 'scheduled' ORDER BY start_date ASC LIMIT 5" );
        if ( ! empty( $scheduled ) ) {
            echo '<br><strong>6. Scheduled promotions (pending cron)</strong><br>';
            foreach ( $scheduled as $row ) {
                echo '&nbsp;&nbsp;ID=' . esc_html( $row->id )
                   . ' code=<em>' . esc_html( $row->promo_code ) . '</em>'
                   . ' start=' . esc_html( $row->start_date )
                   . ' — cron will activate when start_date passes<br>';
            }
        }

        echo '</div>';
        return ob_get_clean();
    }

    // ── Internal helpers ──────────────────────────────────────────────────────

    /**
     * Resolve the WC product for the current context (single product page,
     * loop, or explicitly via a product_id in the query string).
     */
    private function get_current_product() {
        // Standard single product page
        if ( is_singular( 'product' ) ) {
            return wc_get_product( get_the_ID() );
        }

        // Inside a WC loop (get_the_ID() is set)
        if ( get_the_ID() ) {
            $p = wc_get_product( get_the_ID() );
            if ( $p ) return $p;
        }

        // WoodMart / page builders sometimes pass product_id in URL
        if ( ! empty( $_GET['product_id'] ) ) {
            $p = wc_get_product( absint( $_GET['product_id'] ) );
            if ( $p ) return $p;
        }

        return null;
    }

    /**
     * Render a promo banner from a promo object (shared logic so both
     * [llp_promo_banner] and [llp_product_promo] produce identical markup).
     */
    private function render_promo_banner( $promo ) {
        $end_text = '';
        if ( ! $promo->is_unlimited && $promo->end_date ) {
            $end_text = sprintf(
                '<span class="llp-promo-banner__ends">%s <strong>%s</strong></span>',
                esc_html__( 'Ends:', 'lime-light-promotions' ),
                esc_html( date_i18n( get_option( 'date_format' ), strtotime( $promo->end_date ) ) )
            );
        }

        $discount_text = $this->get_discount_label( $promo );

        ob_start();
        ?>
        <div class="llp-promo-banner llp-promo-<?php echo esc_attr( $promo->type ); ?>">
            <div class="llp-promo-banner__inner">
                <div class="llp-promo-banner__content">
                    <h3 class="llp-promo-banner__title"><?php echo esc_html( $promo->name ); ?></h3>
                    <?php if ( $promo->description ) : ?>
                        <p class="llp-promo-banner__desc"><?php echo wp_kses_post( $promo->description ); ?></p>
                    <?php endif; ?>
                    <?php if ( $discount_text ) : ?>
                        <span class="llp-promo-banner__discount"><?php echo esc_html( $discount_text ); ?></span>
                    <?php endif; ?>
                    <?php echo $end_text; ?>
                </div>
                <?php if ( $promo->type !== 'affiliate' ) : ?>
                <div class="llp-promo-banner__code">
                    <span class="llp-promo-banner__label"><?php esc_html_e( 'Use code:', 'lime-light-promotions' ); ?></span>
                    <span class="llp-promo-banner__coupon"><?php echo esc_html( strtoupper( $promo->promo_code ) ); ?></span>
                    <button type="button" class="llp-copy-code" data-code="<?php echo esc_attr( $promo->promo_code ); ?>">
                        <?php esc_html_e( 'Copy', 'lime-light-promotions' ); ?>
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    // ── Helper ────────────────────────────────────────────────────────────────

    private function get_discount_label( $promo ) {
        if ( $promo->type === 'affiliate' )     return __( 'Affiliate Promotion', 'lime-light-promotions' );
        if ( $promo->type === 'buy_x_get_y' )  return sprintf( __( 'Buy %d, Get %d FREE', 'lime-light-promotions' ), $promo->buy_quantity, $promo->get_quantity );
        if ( $promo->type === 'buy_x_pay_y' )  return sprintf( __( 'Buy %d for R%s', 'lime-light-promotions' ), $promo->buy_quantity, number_format( (float) $promo->discount_value, 2 ) );
        if ( $promo->type === 'buy_combo_get_y' ) return sprintf( __( 'Combo Deal – Get %d FREE', 'lime-light-promotions' ), $promo->get_quantity );
        if ( $promo->type === 'brand_gwp' )         return __( 'Free Gift with Brand Spend', 'lime-light-promotions' );
        if ( $promo->type === 'flash_sale' )        return '⚡ ' . $promo->discount_value . ( $promo->discount_type === 'percentage' ? '%' : 'R' ) . ' Flash Sale';
        if ( $promo->type === 'exact_qty_deal' )    return sprintf( __( 'Buy %d – Special Price', 'lime-light-promotions' ), $promo->exact_qty );
        if ( $promo->type === 'cashback' )          return $promo->discount_value . ( $promo->discount_type === 'percentage' ? '%' : 'R' ) . ' ' . __( 'Cashback on Next Order', 'lime-light-promotions' );
        if ( $promo->type === 'birthday' )          return __( 'Birthday Discount', 'lime-light-promotions' );
        if ( $promo->type === 'progressive_loyalty' ) return __( 'Progressive Loyalty Discount', 'lime-light-promotions' );
        if ( $promo->type === 'deposit' )           return sprintf( __( 'Pay %d%% Deposit', 'lime-light-promotions' ), $promo->deposit_percentage );
        if ( $promo->type === 'crosssell' )         return $promo->discount_value . ( $promo->discount_type === 'percentage' ? '%' : 'R' ) . ' ' . __( 'Off', 'lime-light-promotions' );
        if ( $promo->type === 'category_discount' ) return $promo->discount_value . ( $promo->discount_type === 'percentage' ? '%' : 'R' ) . ' ' . __( 'Off', 'lime-light-promotions' );
        if ( $promo->type === 'auto_sample' )       return __( 'Free Sample Included', 'lime-light-promotions' );
        if ( $promo->discount_type === 'percentage' ) return $promo->discount_value . '% ' . __( 'Off', 'lime-light-promotions' );
        return 'R' . number_format( $promo->discount_value, 2 ) . ' ' . __( 'Off', 'lime-light-promotions' );
    }
}
