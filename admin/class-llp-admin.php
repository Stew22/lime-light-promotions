<?php
defined( 'ABSPATH' ) || exit;

class LLP_Admin {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu',             [ $this, 'register_menu' ] );
        add_action( 'admin_enqueue_scripts',  [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_llp_save_promo',            [ $this, 'ajax_save_promo' ] );
        add_action( 'wp_ajax_llp_bg_update_statuses',   [ $this, 'ajax_bg_update_statuses' ] );
        add_action( 'wp_ajax_nopriv_llp_bg_update_statuses', [ $this, 'ajax_bg_update_statuses' ] );
        add_action( 'wp_ajax_llp_delete_promo',        [ $this, 'ajax_delete_promo' ] );
        add_action( 'wp_ajax_llp_get_promo',           [ $this, 'ajax_get_promo' ] );
        add_action( 'wp_ajax_llp_save_tag_label',      [ $this, 'ajax_save_tag_label' ] );
        add_action( 'wp_ajax_llp_import_skus',         [ $this, 'ajax_import_skus' ] );
        add_action( 'wp_ajax_llp_save_settings',       [ $this, 'ajax_save_settings' ] );
        add_action( 'wp_ajax_llp_clear_logs',           [ $this, 'ajax_clear_logs' ] );
        add_action( 'wp_ajax_llp_get_customers_search', [ $this, 'ajax_customers_search' ] );
        add_action( 'wp_ajax_llp_test_ai_connection',   [ $this, 'ajax_test_ai' ] );
        add_action( 'wp_ajax_llp_get_template',       [ $this, 'ajax_get_template' ] );
        add_action( 'wp_ajax_llp_save_template',      [ $this, 'ajax_save_template' ] );
        add_action( 'wp_ajax_llp_reset_template',     [ $this, 'ajax_reset_template' ] );
        add_action( 'wp_ajax_llp_preview_template',   [ $this, 'ajax_preview_template' ] );
        add_action( 'wp_ajax_llp_send_test_email',    [ $this, 'ajax_send_test_email' ] );
        add_action( 'wp_ajax_llp_email_analytics',    [ $this, 'ajax_email_analytics' ] );
        add_action( 'wp_ajax_llp_export_email_analytics', [ $this, 'ajax_export_email_analytics' ] );
    }

    // ── Menu ──────────────────────────────────────────────────────────────────

    public function register_menu() {
        add_menu_page(
            __( 'Lime Light Promotions', 'lime-light-promotions' ),
            __( 'LLP Promotions', 'lime-light-promotions' ),
            'manage_woocommerce',
            'llp-dashboard',
            [ $this, 'page_dashboard' ],
            'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="#a7aaad" d="M12 2L2 7v10l10 5 10-5V7L12 2zm0 2.18L20 8.5v7.32L12 19.82 4 15.82V8.5L12 4.18z"/><circle fill="#a7aaad" cx="12" cy="12" r="3"/></svg>' ),
            56
        );

        add_submenu_page( 'llp-dashboard', __( 'Dashboard', 'lime-light-promotions' ),    __( 'Dashboard', 'lime-light-promotions' ),    'manage_woocommerce', 'llp-dashboard',       [ $this, 'page_dashboard' ] );
        add_submenu_page( 'llp-dashboard', __( 'Promotions', 'lime-light-promotions' ),   __( 'Promotions', 'lime-light-promotions' ),   'manage_woocommerce', 'llp-promotions',      [ $this, 'page_promotions' ] );
        add_submenu_page( 'llp-dashboard', __( 'Analytics', 'lime-light-promotions' ),    __( 'Analytics', 'lime-light-promotions' ),    'manage_woocommerce', 'llp-analytics',       [ $this, 'page_analytics' ] );
        add_submenu_page( 'llp-dashboard', __( 'Email Analytics', 'lime-light-promotions' ), __( '✉ Email Analytics', 'lime-light-promotions' ), 'manage_woocommerce', 'llp-email-analytics', [ $this, 'page_email_analytics' ] );
        add_submenu_page( 'llp-dashboard', __( 'Abandoned Carts', 'lime-light-promotions' ), __( 'Abandoned Carts', 'lime-light-promotions' ), 'manage_woocommerce', 'llp-abandoned', [ $this, 'page_abandoned' ] );
        add_submenu_page( 'llp-dashboard', __( 'Error Log', 'lime-light-promotions' ),    __( 'Error Log', 'lime-light-promotions' ),    'manage_woocommerce', 'llp-error-log',       [ $this, 'page_error_log' ] );
        add_submenu_page( 'llp-dashboard', __( 'Settings', 'lime-light-promotions' ),     __( 'Settings', 'lime-light-promotions' ),     'manage_woocommerce', 'llp-settings',        [ $this, 'page_settings' ] );
        add_submenu_page( 'llp-dashboard', __( 'Help & Tutorial', 'lime-light-promotions' ), __( '❓ Help', 'lime-light-promotions' ),      'manage_woocommerce', 'llp-help',            [ $this, 'page_help' ] );
        add_submenu_page( 'llp-dashboard', __( 'Email Templates', 'lime-light-promotions' ), __( '✉ Templates', 'lime-light-promotions' ), 'manage_woocommerce', 'llp-email-templates', [ $this, 'page_email_templates' ] );
    }

    // ── Assets ────────────────────────────────────────────────────────────────

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'llp-' ) === false && strpos( $hook, 'lime-light' ) === false ) return;

        // Chart.js
        wp_enqueue_script( 'chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', [], '4.4.1', true );
        // Select2
        wp_enqueue_style(  'select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', [], '4.1.0' );
        wp_enqueue_script( 'select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', [ 'jquery' ], '4.1.0', true );
        wp_enqueue_script( 'sheetjs', 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js', [], '0.18.5', true );
        // Flatpickr (date pickers)
        wp_enqueue_style(  'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css', [], '4.6.13' );
        wp_enqueue_script( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr', [], '4.6.13', true );

        // Plugin assets
        wp_enqueue_style(  'llp-admin', LLP_PLUGIN_URL . 'admin/css/llp-admin.css', [], LLP_VERSION );
        wp_enqueue_script( 'llp-admin', LLP_PLUGIN_URL . 'admin/js/llp-admin.js', [ 'jquery', 'select2', 'flatpickr', 'chartjs' ], LLP_VERSION, true );

        // Template editor assets — only on that page
        if ( isset( $_GET['page'] ) && $_GET['page'] === 'llp-email-templates' ) {
            wp_enqueue_style(  'codemirror',          'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css', [], '5.65.16' );
            wp_enqueue_style(  'codemirror-theme',    'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/dracula.min.css', [], '5.65.16' );
            wp_enqueue_script( 'codemirror',          'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js', [], '5.65.16', true );
            wp_enqueue_script( 'codemirror-xml',      'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/xml/xml.min.js', [ 'codemirror' ], '5.65.16', true );
            wp_enqueue_script( 'codemirror-css',      'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/css/css.min.js', [ 'codemirror' ], '5.65.16', true );
            wp_enqueue_script( 'codemirror-htmlmixed','https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/htmlmixed/htmlmixed.min.js', [ 'codemirror-xml', 'codemirror-css' ], '5.65.16', true );
            wp_enqueue_style(  'llp-template-editor', LLP_PLUGIN_URL . 'admin/css/llp-template-editor.css', [], LLP_VERSION );
            wp_enqueue_script( 'llp-template-editor', LLP_PLUGIN_URL . 'admin/js/llp-template-editor.js', [ 'jquery', 'codemirror-htmlmixed' ], LLP_VERSION, true );
            wp_localize_script( 'llp-template-editor', 'LLPTE', [
                'nonce'     => wp_create_nonce( 'llp_nonce' ),
                'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
                'adminEmail'=> get_option( 'admin_email' ),
                'templates' => LLP_Admin::get_template_labels(),
            ] );
        }

        wp_localize_script( 'llp-admin', 'LLP', [
            'nonce'         => wp_create_nonce( 'llp_nonce' ),
            'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
            'currency'      => get_woocommerce_currency_symbol(),
            'i18n'          => [
                'confirm_delete'  => __( 'Are you sure you want to delete this promotion?', 'lime-light-promotions' ),
                'saved'           => __( 'Saved successfully!', 'lime-light-promotions' ),
                'error'           => __( 'An error occurred. Please try again.', 'lime-light-promotions' ),
                'copied'          => __( 'Copied!', 'lime-light-promotions' ),
                'loading'         => __( 'Loading…', 'lime-light-promotions' ),
            ],
            'roles'         => $this->get_roles_for_js(),
            'provinces'     => LLP_Promotion::get_south_african_provinces(),
            'shippingMethods'=> $this->get_shipping_methods_for_js(),
            'warehouses'    => json_decode( get_option( 'llp_warehouses',   '[]' ), true ) ?: [],
            'sageCodes'     => json_decode( get_option( 'llp_sage_codes',   '[]' ), true ) ?: [],
            'wizardHints'   => (int) get_option( 'llp_wizard_hints', 1 ),
        ] );
    }

    // ── Pages ─────────────────────────────────────────────────────────────────

    public function page_dashboard()   { $this->render_view( 'dashboard' ); }
    public function page_promotions()  { $this->render_view( 'promotions' ); }
    public function page_analytics()        { $this->render_view( 'analytics' ); }
    public function page_email_analytics() { $this->render_view( 'email-analytics' ); }
    public function page_abandoned()   { $this->render_view( 'abandoned-cart' ); }
    public function page_error_log()   { $this->render_view( 'error-log' ); }
    public function page_settings()    { $this->render_view( 'settings' ); }
    public function page_help()        { $this->render_view( 'help' ); }

    public function page_email_templates() {
        include LLP_PLUGIN_DIR . 'admin/views/email-templates.php';
    }

    private function render_view( $view ) {
        $path = LLP_PLUGIN_DIR . "admin/views/{$view}.php";
        if ( file_exists( $path ) ) {
            include $path;
        }
    }

    // ── AJAX: Save promotion ──────────────────────────────────────────────────

    public function ajax_save_promo() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error( [ 'message' => 'Forbidden' ] );

        $id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
        $data = $this->sanitize_promo_post( $_POST );

        // Auto-set status to 'scheduled' when start_date is in the future.
        // This prevents a promotion from going live before its intended start date.
        if ( ! empty( $data['start_date'] ) && strtotime( $data['start_date'] ) > current_time( 'timestamp' ) ) {
            $data['status'] = 'scheduled';
        } elseif ( $data['status'] === 'scheduled' && ( empty( $data['start_date'] ) || strtotime( $data['start_date'] ) <= current_time( 'timestamp' ) ) ) {
            // Start date has now passed — promote to active immediately on save.
            $data['status'] = 'active';
        }

        // Sage code is compulsory
        if ( empty( $data['sage_code'] ) ) {
            wp_send_json_error( [ 'message' => __( 'Sage Code is required. Please enter a Sage code before saving.', 'lime-light-promotions' ) ] );
        }

        $pm = LLP_Promotion::get_instance();

        // Handle qualifying / excluded SKUs
        $qualifying_skus = $this->parse_skus( $_POST['qualifying_skus'] ?? '' );
        $excluded_skus   = $this->parse_skus( $_POST['excluded_skus'] ?? '' );
        $customer_emails = $this->parse_emails( $_POST['customer_emails'] ?? '' );

        // Handle qualifying groups (buy_combo_get_y) — JSON from the dynamic UI
        $qualifying_groups = [];
        if ( ! empty( $_POST['qualifying_groups_json'] ) ) {
            $raw = json_decode( wp_unslash( $_POST['qualifying_groups_json'] ), true );
            if ( is_array( $raw ) ) {
                foreach ( $raw as $rg ) {
                    $skus = $this->parse_skus( $rg['skus'] ?? '' );
                    $qty  = max( 1, absint( $rg['quantity'] ?? 1 ) );
                    if ( ! empty( $skus ) ) {
                        $qualifying_groups[] = [ 'skus' => $skus, 'quantity' => $qty ];
                    }
                }
            }
        }

        // Handle free item groups (JSON from the dynamic UI) or legacy flat SKU field
        $free_groups = [];
        if ( ! empty( $_POST['free_groups_json'] ) ) {
            $raw = json_decode( wp_unslash( $_POST['free_groups_json'] ), true );
            if ( is_array( $raw ) ) {
                foreach ( $raw as $rg ) {
                    $skus = $this->parse_skus( $rg['skus'] ?? '' );
                    $qty  = max( 1, absint( $rg['quantity'] ?? 1 ) );
                    if ( ! empty( $skus ) ) {
                        $free_groups[] = [ 'skus' => $skus, 'quantity' => $qty ];
                    }
                }
            }
        }
        // Legacy fallback: single free_skus field
        if ( empty( $free_groups ) && ! empty( $_POST['free_skus'] ) ) {
            $legacy_skus = $this->parse_skus( $_POST['free_skus'] );
            if ( ! empty( $legacy_skus ) ) {
                $free_groups[] = [
                    'skus'     => $legacy_skus,
                    'quantity' => max( 1, absint( $data['get_quantity'] ?? 1 ) ),
                ];
            }
        }

        if ( $id ) {
            $result = $pm->update( $id, $data );
            if ( false === $result ) {
                wp_send_json_error( [ 'message' => __( 'Update failed.', 'lime-light-promotions' ) ] );
            }
            $promo_id = $id;
        } else {
            // Pre-check: duplicate code in LLP table
            $existing = $pm->get_by_code( $data['promo_code'] );
            if ( $existing ) {
                wp_send_json_error( [ 'message' => sprintf(
                    __( 'The promo code "%s" already exists (Promotion: "%s", ID: %d). Please choose a different code, or edit the existing promotion.', 'lime-light-promotions' ),
                    $data['promo_code'],
                    $existing->name,
                    $existing->id
                ) ] );
            }
            $promo_id = $pm->create( $data );
            if ( ! $promo_id ) {
                wp_send_json_error( [ 'message' => __( 'Creation failed — database error.', 'lime-light-promotions' ) . ( $GLOBALS['wpdb']->last_error ? ' (' . $GLOBALS['wpdb']->last_error . ')' : '' ) ] );
            }
        }

        $pm->set_products( $promo_id, $qualifying_skus, $free_groups, $excluded_skus, $qualifying_groups );
        $pm->set_customers( $promo_id, $customer_emails );

        // Crosssell target SKUs
        $target_skus = $this->parse_skus( $_POST['target_skus'] ?? '' );
        // Save crosssell target SKUs (product_type='target')
        if ( ! empty( $target_skus ) ) {
            global $wpdb;
            // Remove existing target SKUs first
            $wpdb->delete( $wpdb->prefix . 'llp_promotion_products', [ 'promotion_id' => $promo_id, 'product_type' => 'target' ] );
            foreach ( $target_skus as $sku ) {
                $wpdb->insert( $wpdb->prefix . 'llp_promotion_products', [
                    'promotion_id' => $promo_id,
                    'sku'          => sanitize_text_field( $sku ),
                    'product_type' => 'target',
                    'group_index'  => 0,
                ] );
            }
        }

        // Persist free and qualifying group quantities in the promotions row
        global $wpdb;
        $updates = [];
        if ( ! empty( $free_groups ) ) {
            $updates['free_group_quantities'] = wp_json_encode( array_column( $free_groups, 'quantity' ) );
        }
        if ( ! empty( $qualifying_groups ) ) {
            $updates['qualifying_group_quantities'] = wp_json_encode( array_column( $qualifying_groups, 'quantity' ) );
        }
        if ( $updates ) {
            $wpdb->update( $wpdb->prefix . 'llp_promotions', $updates, [ 'id' => $promo_id ] );
        }

        // Save tiers (tiered volume type)
        if ( ! empty( $_POST['tiers'] ) && is_array( $_POST['tiers'] ) ) {
            $raw_tiers = array_map( function( $t ) {
                return [
                    'min_qty'        => absint( $t['min_qty'] ?? 0 ),
                    'max_qty'        => isset( $t['max_qty'] ) && $t['max_qty'] !== '' ? absint( $t['max_qty'] ) : null,
                    'discount_type'  => sanitize_text_field( $t['discount_type'] ?? 'percentage' ),
                    'discount_value' => floatval( $t['discount_value'] ?? 0 ),
                ];
            }, $_POST['tiers'] );
            $pm->set_tiers( $promo_id, $raw_tiers );
        } elseif ( sanitize_text_field( $_POST['type'] ?? '' ) === 'tiered_volume' ) {
            $pm->set_tiers( $promo_id, [] );
        }

        // Save spend_save tiers
        if ( ! empty( $_POST['spend_save_tiers'] ) && is_array( $_POST['spend_save_tiers'] ) ) {
            $raw_ss = array_map( function( $t ) {
                return [
                    'min_value'      => floatval( $t['min_value'] ?? 0 ),
                    'max_value'      => isset( $t['max_value'] ) && $t['max_value'] !== '' ? floatval( $t['max_value'] ) : null,
                    'discount_type'  => sanitize_text_field( $t['discount_type'] ?? 'percentage' ),
                    'discount_value' => floatval( $t['discount_value'] ?? 0 ),
                ];
            }, $_POST['spend_save_tiers'] );
            $pm->set_spend_save_tiers( $promo_id, $raw_ss );
        } elseif ( sanitize_text_field( $_POST['type'] ?? '' ) === 'spend_save' ) {
            $pm->set_spend_save_tiers( $promo_id, [] );
        }

        // Create / sync the WooCommerce coupon post only after all LLP data is saved
        global $wpdb;
        $cm    = LLP_Coupon_Manager::get_instance();
        $promo = $pm->get( $promo_id );
        if ( $promo ) {
            if ( $promo->wc_coupon_id ) {
                // Existing WC coupon — update with latest data
                $cm->update_wc_coupon( $promo->wc_coupon_id, $promo );
            } else {
                // New promotion (or previously failed WC coupon creation) — create it now
                $wc_coupon_id = $cm->create_wc_coupon( $promo_id );
                if ( $wc_coupon_id ) {
                    $wpdb->update( $wpdb->prefix . 'llp_promotions', [ 'wc_coupon_id' => $wc_coupon_id ], [ 'id' => $promo_id ] );
                }
            }
        }

        // Trigger status/email update in the background so this request returns immediately.
        // Calling update_statuses() inline can block for seconds if SMTP is slow.
        // Fire on both create and edit so scheduled→active transitions happen immediately on save.
        wp_remote_post( admin_url( 'admin-ajax.php' ), [
            'blocking' => false,
            'timeout'  => 0.01,
            'body'     => [
                'action' => 'llp_bg_update_statuses',
                'nonce'  => wp_create_nonce( 'llp_bg_nonce' ),
            ],
        ] );

        wp_send_json_success( [ 'message' => __( 'Promotion saved!', 'lime-light-promotions' ), 'id' => $promo_id ] );
    }

    // ── AJAX: Background status/email update (non-blocking, fire-and-forget) ──

    public function ajax_bg_update_statuses() {
        check_ajax_referer( 'llp_bg_nonce', 'nonce' );
        LLP_Promotion::get_instance()->update_statuses();
        wp_die(); // no output needed
    }

    // ── AJAX: Delete promotion ────────────────────────────────────────────────

    public function ajax_delete_promo() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();
        $id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
        if ( ! $id ) wp_send_json_error();
        LLP_Promotion::get_instance()->delete( $id );
        wp_send_json_success();
    }

    // ── AJAX: Get single promotion (for edit modal) ───────────────────────────

    public function ajax_get_promo() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();
        $id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
        if ( ! $id ) wp_send_json_error();

        $pm    = LLP_Promotion::get_instance();
        $promo = $pm->get( $id );
        if ( ! $promo ) wp_send_json_error( [ 'message' => 'Not found' ] );

        $promo->roles            = $pm->decode_json_field( $promo->roles );
        $promo->provinces        = $pm->decode_json_field( $promo->provinces );
        $promo->shipping_methods = $pm->decode_json_field( $promo->shipping_methods );
        $promo->price_lists      = $pm->decode_json_field( isset( $promo->price_lists ) ? $promo->price_lists : '' );
        $promo->excluded_skus    = wp_list_pluck( $pm->get_products( $id, 'excluded' ), 'sku' );

        // Qualifying groups (buy_combo_get_y uses multiple; all others get flat list in group 0)
        $promo->qualifying_groups = $pm->get_qualifying_groups( $id, (int) $promo->buy_quantity ?: 1 );
        $promo->qualifying_skus   = array_merge( ...array_map( fn( $g ) => $g['skus'], $promo->qualifying_groups ) ?: [[]] );

        // Free groups (structured, with per-group quantity)
        $promo->free_groups = $pm->get_free_groups( $id, (int) $promo->get_quantity ?: 1 );
        // Legacy flat list (for backward-compat with older JS)
        $promo->free_skus = array_merge( ...array_map( fn( $g ) => $g['skus'], $promo->free_groups ) ?: [[]] );
        $promo->target_skus          = wp_list_pluck( $pm->get_products( $id, 'target' ), 'sku' );
        $promo->flash_sale_days      = ! empty( $promo->flash_sale_days ) ? json_decode( $promo->flash_sale_days, true ) : [];
        $promo->qualifying_categories = ! empty( $promo->qualifying_categories ) ? json_decode( $promo->qualifying_categories, true ) : [];
        $promo->progressive_tiers    = ! empty( $promo->progressive_tiers ) ? json_decode( $promo->progressive_tiers, true ) : [];
        $promo->customers        = wp_list_pluck( $pm->get_customers( $id ), 'email' );
        $promo->tiers            = $pm->get_tiers( $id );
        $promo->spend_save_tiers = $pm->get_spend_save_tiers( $id );

        $promo->warehouse_codes = ! empty( $promo->warehouse_code ) ? json_decode( $promo->warehouse_code, true ) : [];
        if ( ! is_array( $promo->warehouse_codes ) ) {
            // backward compat: single code stored as plain string
            $promo->warehouse_codes = $promo->warehouse_code ? [ $promo->warehouse_code ] : [];
        }

        wp_send_json_success( $promo );
    }

    // ── AJAX: Quick-save tag label from promotions list ───────────────────────

    public function ajax_save_tag_label() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        global $wpdb;
        $id    = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
        $label = sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) );
        if ( ! $id ) wp_send_json_error( [ 'message' => 'Invalid ID' ] );

        $wpdb->update(
            $wpdb->prefix . 'llp_promotions',
            [ 'loop_tag_label' => $label !== '' ? $label : null ],
            [ 'id' => $id ],
            [ '%s' ],
            [ '%d' ]
        );

        wp_send_json_success( [ 'label' => $label ] );
    }

    // ── AJAX: Import SKUs from CSV ────────────────────────────────────────────

    public function ajax_import_skus() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        if ( empty( $_FILES['sku_file']['tmp_name'] ) ) {
            wp_send_json_error( [ 'message' => 'No file uploaded.' ] );
        }

        $tmp  = $_FILES['sku_file']['tmp_name'];
        $skus = [];
        if ( ( $handle = fopen( $tmp, 'r' ) ) !== false ) {
            while ( ( $row = fgetcsv( $handle ) ) !== false ) {
                foreach ( $row as $cell ) {
                    $sku = sanitize_text_field( trim( $cell ) );
                    if ( $sku ) $skus[] = $sku;
                }
            }
            fclose( $handle );
        }

        wp_send_json_success( [ 'skus' => array_unique( $skus ) ] );
    }

    // ── AJAX: Save settings ───────────────────────────────────────────────────

    public function ajax_save_settings() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        // Warehouses JSON
        $raw_wh = json_decode( stripslashes( $_POST['warehouses_json'] ?? '[]' ), true );
        $warehouses = [];
        if ( is_array( $raw_wh ) ) {
            foreach ( $raw_wh as $wh ) {
                $code = sanitize_text_field( $wh['code'] ?? '' );
                $name = sanitize_text_field( $wh['name'] ?? '' );
                if ( $code ) {
                    $warehouses[] = [ 'code' => $code, 'name' => $name ];
                }
            }
        }
        update_option( 'llp_warehouses', wp_json_encode( $warehouses ) );

        // Sage Codes JSON
        $raw_sc = json_decode( stripslashes( $_POST['sage_codes_json'] ?? '[]' ), true );
        $sage_codes = [];
        if ( is_array( $raw_sc ) ) {
            foreach ( $raw_sc as $sc ) {
                $code        = sanitize_text_field( $sc['code'] ?? '' );
                $description = sanitize_text_field( $sc['description'] ?? '' );
                if ( $code ) {
                    $sage_codes[] = [ 'code' => $code, 'description' => $description ];
                }
            }
        }
        update_option( 'llp_sage_codes', wp_json_encode( $sage_codes ) );

        $settings = [
            'llp_abandoned_cart_days'          => absint( $_POST['abandoned_cart_days'] ?? 3 ),
            'llp_abandoned_cart_followup_days' => absint( $_POST['abandoned_cart_followup_days'] ?? 7 ),
            'llp_abandoned_cart_promo_min'     => floatval( $_POST['abandoned_cart_promo_min'] ?? 1000 ),
            'llp_abandoned_cart_promo_pct'     => floatval( $_POST['abandoned_cart_promo_pct'] ?? 5 ),
            'llp_abandoned_cart_cooldown_days' => absint( $_POST['abandoned_cart_cooldown_days'] ?? 180 ),
            'llp_email_from_name'              => sanitize_text_field( $_POST['email_from_name'] ?? '' ),
            'llp_email_from_address'           => sanitize_email( $_POST['email_from_address'] ?? '' ),
            'llp_ai_provider'                  => sanitize_text_field( $_POST['ai_provider'] ?? '' ),
            'llp_ai_model'                     => sanitize_text_field( $_POST['ai_model'] ?? '' ),
            'llp_ai_api_key'                   => sanitize_text_field( $_POST['ai_api_key'] ?? '' ),
            'llp_log_retention_days'           => absint( $_POST['log_retention_days'] ?? 30 ),
            'llp_promo_ending_days_before'     => absint( $_POST['promo_ending_days_before'] ?? 3 ),
            'llp_loop_promo_tag_enabled'       => ! empty( $_POST['loop_promo_tag_enabled'] ) ? 1 : 0,
            'llp_loop_promo_tag_position'      => in_array( $_POST['loop_promo_tag_position'] ?? '', [ 'below_title', 'on_image' ], true )
                                                    ? $_POST['loop_promo_tag_position']
                                                    : 'below_title',
            'llp_loop_promo_tag_corner'        => in_array( $_POST['loop_promo_tag_corner'] ?? '', [ 'top-left', 'top-right', 'bottom-left', 'bottom-right' ], true )
                                                    ? $_POST['loop_promo_tag_corner']
                                                    : 'top-left',
            'llp_loop_promo_tag_color'         => ( ! empty( $_POST['loop_promo_tag_color_enabled'] ) && $_POST['loop_promo_tag_color_enabled'] === '1' )
                                                    ? sanitize_hex_color( $_POST['loop_promo_tag_color'] ?? '' ) ?? ''
                                                    : '',
            'llp_wizard_hints'                 => ! empty( $_POST['wizard_hints'] ) ? 1 : 0,
            'llp_disable_promo_emails'         => ! empty( $_POST['disable_promo_emails'] ) ? 1 : 0,
        ];

        foreach ( $settings as $key => $value ) {
            update_option( $key, $value );
        }

        // ── Per-role email frequency schedule ─────────────────────────────────
        $raw_schedule  = isset( $_POST['role_schedule'] ) && is_array( $_POST['role_schedule'] )
            ? $_POST['role_schedule']
            : [];
        $clean_schedule = [];
        $valid_new  = [ 'immediate', 'weekly_digest', 'biweekly_digest', 'monthly_digest', 'disabled' ];
        $valid_end  = [ 'immediate', 'disabled' ];
        foreach ( $raw_schedule as $role_slug => $cfg ) {
            $role_slug = sanitize_key( $role_slug );
            if ( ! $role_slug ) continue;
            $new_mode = in_array( $cfg['new_promo'] ?? '', $valid_new, true ) ? $cfg['new_promo'] : 'immediate';
            $end_mode = in_array( $cfg['ending_soon'] ?? '', $valid_end, true ) ? $cfg['ending_soon'] : 'immediate';
            $wk_day   = max( 0, min( 6, (int) ( $cfg['weekly_day'] ?? 1 ) ) );
            $clean_schedule[ $role_slug ] = [
                'new_promo'   => $new_mode,
                'ending_soon' => $end_mode,
                'weekly_day'  => $wk_day,
            ];
        }
        update_option( 'llp_email_role_schedule', wp_json_encode( $clean_schedule ) );

        wp_send_json_success( [ 'message' => __( 'Settings saved!', 'lime-light-promotions' ) ] );
    }

    // ── AJAX: Test AI connection ──────────────────────────────────────────────

    public function ajax_test_ai() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        $provider = sanitize_text_field( $_POST['provider'] ?? '' );
        $model    = sanitize_text_field( $_POST['model'] ?? '' );
        $api_key  = sanitize_text_field( $_POST['api_key'] ?? '' );

        if ( ! $provider || ! $model || ! $api_key ) {
            wp_send_json_error( [ 'message' => 'Provider, model, and API key are all required.' ] );
        }

        // Temporarily save so the recommendations class can use them
        update_option( 'llp_ai_provider', $provider );
        update_option( 'llp_ai_model', $model );
        update_option( 'llp_ai_api_key', $api_key );

        // Send a minimal test prompt
        $test_prompt  = 'Respond with exactly: "Connection successful." and nothing else.';
        $system       = 'You are a connection test. Follow instructions exactly.';

        try {
            $rec     = LLP_Recommendations::get_instance();
            $method  = 'call_' . $provider;

            // Use reflection to call the private method for testing
            $ref  = new ReflectionMethod( $rec, $method );
            $ref->setAccessible( true );
            $result = $ref->invoke( $rec, $api_key, $model, $system, $test_prompt );

            $text = '';
            if ( ! empty( $result[0]['message'] ) ) {
                $text = wp_strip_all_tags( $result[0]['message'] );
            }
            wp_send_json_success( [ 'message' => $text ?: 'Connected successfully.' ] );
        } catch ( Exception $e ) {
            // Restore old key on failure
            LLP_Logger::error( 'AI connection test failed', [ 'provider' => $provider, 'error' => $e->getMessage() ] );
            wp_send_json_error( [ 'message' => $e->getMessage() ] );
        }
    }

    // ── AJAX: Clear logs ──────────────────────────────────────────────────────

    public function ajax_clear_logs() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();
        LLP_Logger::clear_logs();
        wp_send_json_success();
    }

    // ── AJAX: Customer search (Select2 remote) ────────────────────────────────

    public function ajax_customers_search() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        global $wpdb;
        $q    = sanitize_text_field( $_GET['q'] ?? '' );
        $like = '%' . $wpdb->esc_like( $q ) . '%';

        // Search users table columns AND customer_code / billing_* meta
        // Note: GROUP BY primary key (u.ID) is functional-dependency safe in MySQL 5.7+
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT u.ID, u.display_name, u.user_email,
                    MAX( CASE WHEN m.meta_key = 'customer_code'   THEN m.meta_value END ) AS customer_code,
                    MAX( CASE WHEN m.meta_key = 'billing_company' THEN m.meta_value END ) AS company
             FROM {$wpdb->users} u
             LEFT JOIN {$wpdb->usermeta} m ON m.user_id = u.ID
                   AND m.meta_key IN ('customer_code','billing_company')
             WHERE ( u.user_email   LIKE %s
                OR   u.display_name LIKE %s
                OR   u.user_login   LIKE %s
                OR   EXISTS (
                         SELECT 1 FROM {$wpdb->usermeta} mx
                         WHERE mx.user_id = u.ID
                           AND mx.meta_key = 'customer_code'
                           AND mx.meta_value LIKE %s
                     )
             )
             GROUP BY u.ID, u.display_name, u.user_email
             ORDER BY u.display_name
             LIMIT 25",
            $like, $like, $like, $like
        ) );

        $results = array_map( function( $r ) {
            return [
                'email'         => $r->user_email,
                'name'          => $r->display_name,
                'customer_code' => $r->customer_code ?: '',
                'company'       => $r->company ?: '',
            ];
        }, $rows ?: [] );

        wp_send_json_success( [ 'customers' => $results ] );
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function sanitize_promo_post( $post ) {
        return [
            'name'                    => sanitize_text_field( $post['name'] ?? '' ),
            'description'             => wp_kses_post( $post['description'] ?? '' ),
            'promo_code'              => sanitize_text_field( strtoupper( $post['promo_code'] ?? '' ) ),
            'sage_code'               => sanitize_text_field( $post['sage_code'] ?? '' ),
            'type'                    => sanitize_text_field( $post['type'] ?? 'discount' ),
            'discount_type'           => sanitize_text_field( $post['discount_type'] ?? 'percentage' ),
            // buy_x_pay_y / buy_x_pay_y_get_z store the fixed rand pay-price in discount_value
            'discount_value'          => in_array( sanitize_text_field( $post['type'] ?? '' ), [ 'buy_x_pay_y', 'buy_x_pay_y_get_z' ], true )
                                         ? floatval( $post['pay_price'] ?? 0 )
                                         : floatval( $post['discount_value'] ?? 0 ),
            'discount_after_amount'   => floatval( $post['discount_after_amount'] ?? 0 ),
            'usage_type'              => sanitize_text_field( $post['usage_type'] ?? 'unlimited' ),
            'usage_limit'             => ! empty( $post['usage_limit'] ) ? absint( $post['usage_limit'] ) : null,
            'buy_quantity'            => absint( $post['buy_quantity'] ?? 0 ),
            'get_quantity'            => absint( $post['get_quantity'] ?? 0 ),
            'allow_stacking'          => isset( $post['allow_stacking'] ) ? 1 : 0,
            'free_shipping'           => isset( $post['free_shipping'] ) ? 1 : 0,
            'shipping_methods'        => isset( $post['shipping_methods'] ) ? wp_json_encode( (array) $post['shipping_methods'] ) : '',
            'applies_to_all'          => isset( $post['applies_to_all'] ) ? 1 : 0,
            'conjunction'             => isset( $post['conjunction'] ) ? 1 : 0,
            'visibility'              => sanitize_text_field( $post['visibility'] ?? 'all' ),
            'is_unlimited'            => isset( $post['is_unlimited'] ) ? 1 : 0,
            'start_date'              => ! empty( $post['start_date'] ) ? sanitize_text_field( $post['start_date'] ) : null,
            'end_date'                => ! empty( $post['end_date'] ) && ! isset( $post['is_unlimited'] ) ? sanitize_text_field( $post['end_date'] ) : null,
            'roles'                   => isset( $post['roles'] ) ? wp_json_encode( (array) $post['roles'] ) : '',
            'provinces'               => isset( $post['provinces'] ) ? wp_json_encode( (array) $post['provinces'] ) : '',
            'price_lists'             => isset( $post['price_lists'] ) ? wp_json_encode( array_values( array_unique( array_map( 'sanitize_text_field', (array) $post['price_lists'] ) ) ) ) : '',
            'status'                  => sanitize_text_field( $post['status'] ?? 'active' ),
            // New fields
            'gift_threshold'          => floatval( $post['gift_threshold'] ?? 0 ),
            'loyalty_nth_order'       => ! empty( $post['loyalty_nth_order'] ) ? absint( $post['loyalty_nth_order'] ) : null,
            'loyalty_window'          => sanitize_text_field( $post['loyalty_window'] ?? 'all_time' ),
            'referral_referrer_email' => sanitize_email( $post['referral_referrer_email'] ?? '' ),
            'referral_reward_type'    => sanitize_text_field( $post['referral_reward_type'] ?? 'discount_code' ),
            'referral_reward_value'   => floatval( $post['referral_reward_value'] ?? 0 ),
            // MOQ Reward
            'moq_min_qty'             => absint( $post['moq_min_qty'] ?? 0 ),
            // Warehouse (multi — stored as JSON array)
            'warehouse_code'          => isset( $post['warehouse_codes'] ) && is_array( $post['warehouse_codes'] )
                                         ? wp_json_encode( array_map( 'sanitize_text_field', $post['warehouse_codes'] ) )
                                         : null,
            // Flash Sale
            'flash_sale_days'          => ! empty( $post['flash_sale_days'] ) && is_array( $post['flash_sale_days'] )
                                          ? wp_json_encode( array_map( 'sanitize_text_field', $post['flash_sale_days'] ) ) : null,
            'flash_sale_start_time'    => ! empty( $post['flash_sale_start_time'] ) ? sanitize_text_field( $post['flash_sale_start_time'] ) : null,
            'flash_sale_end_time'      => ! empty( $post['flash_sale_end_time'] ) ? sanitize_text_field( $post['flash_sale_end_time'] ) : null,
            // Exact Qty Deal
            'exact_qty'                => absint( $post['exact_qty'] ?? 0 ),
            // Category Discount
            'qualifying_categories'    => ! empty( $post['qualifying_categories'] ) && is_array( $post['qualifying_categories'] )
                                          ? wp_json_encode( array_map( 'absint', $post['qualifying_categories'] ) ) : null,
            // Birthday
            'birthday_field'           => sanitize_key( $post['birthday_field'] ?? 'llp_birthday' ) ?: 'llp_birthday',
            // Progressive Loyalty — tiers JSON built from arrays
            'progressive_tiers'        => ! empty( $post['prog_tiers'] ) ? wp_json_encode( $post['prog_tiers'] ) : null,
            // Deposit
            'deposit_percentage'       => min( 99, max( 1, floatval( $post['deposit_percentage'] ?? 50 ) ) ),
            // Auto Sample
            'sample_trigger'           => sanitize_text_field( $post['sample_trigger'] ?? 'always' ),
            'sample_once_per_customer' => isset( $post['sample_once_per_customer'] ) ? 1 : 0,
            'sample_min_spend'         => floatval( $post['sample_min_spend'] ?? 0 ),
            // Custom product grid tag label + display options
            'loop_tag_label'           => sanitize_text_field( $post['loop_tag_label'] ?? '' ) ?: null,
            'loop_tag_disabled'        => isset( $post['loop_tag_disabled'] ) ? 1 : 0,
            'loop_tag_side'            => in_array( $post['loop_tag_side'] ?? 'left', [ 'left', 'right' ], true ) ? $post['loop_tag_side'] : 'left',
        ];
    }

    private function parse_skus( $raw ) {
        $skus = preg_split( '/[\r\n,;]+/', $raw );
        return array_filter( array_map( 'trim', $skus ) );
    }

    private function parse_emails( $raw ) {
        $emails = preg_split( '/[\r\n,;]+/', $raw );
        return array_filter( array_map( 'sanitize_email', array_map( 'trim', $emails ) ) );
    }

    private function get_roles_for_js() {
        global $wp_roles;
        $roles = [];
        foreach ( $wp_roles->roles as $slug => $role ) {
            $roles[ $slug ] = $role['name'];
        }
        return $roles;
    }

    private function get_shipping_methods_for_js() {
        $methods = [];
        $zones   = WC_Shipping_Zones::get_zones();
        foreach ( $zones as $zone ) {
            foreach ( $zone['shipping_methods'] as $method ) {
                $methods[ $method->get_rate_id() ] = $zone['zone_name'] . ' – ' . $method->get_title();
            }
        }
        return $methods;
    }

    // ── AJAX: Get template HTML ───────────────────────────────────────────────
    public function ajax_get_template() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        $slug = sanitize_key( $_POST['slug'] ?? '' );
        if ( ! $slug ) wp_send_json_error( [ 'message' => 'Invalid slug.' ] );

        $custom = get_option( 'llp_template_' . $slug, '' );
        if ( $custom ) {
            wp_send_json_success( [ 'html' => $custom, 'is_custom' => true ] );
        }

        // Load default file
        $file = LLP_PLUGIN_DIR . "templates/emails/{$slug}.php";
        if ( ! file_exists( $file ) ) {
            wp_send_json_error( [ 'message' => 'Template file not found.' ] );
        }
        wp_send_json_success( [ 'html' => file_get_contents( $file ), 'is_custom' => false ] );
    }

    // ── AJAX: Save template HTML ──────────────────────────────────────────────
    public function ajax_save_template() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        $slug = sanitize_key( $_POST['slug'] ?? '' );
        $html = wp_unslash( $_POST['html'] ?? '' );

        if ( ! $slug || ! $html ) wp_send_json_error( [ 'message' => 'Missing data.' ] );

        update_option( 'llp_template_' . $slug, $html );
        wp_send_json_success( [ 'message' => 'Template saved.' ] );
    }

    // ── AJAX: Reset template to default ──────────────────────────────────────
    public function ajax_reset_template() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        $slug = sanitize_key( $_POST['slug'] ?? '' );
        if ( ! $slug ) wp_send_json_error();

        delete_option( 'llp_template_' . $slug );

        $file = LLP_PLUGIN_DIR . "templates/emails/{$slug}.php";
        $html = file_exists( $file ) ? file_get_contents( $file ) : '';
        wp_send_json_success( [ 'html' => $html, 'message' => 'Reset to default.' ] );
    }

    // ── AJAX: Preview template with dummy data ────────────────────────────────
    public function ajax_preview_template() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        $slug = sanitize_key( $_POST['slug'] ?? '' );
        $html = wp_unslash( $_POST['html'] ?? '' );

        // If no custom HTML provided, load saved/default
        if ( ! $html ) {
            $html = get_option( 'llp_template_' . $slug, '' );
            if ( ! $html ) {
                $file = LLP_PLUGIN_DIR . "templates/emails/{$slug}.php";
                $html = file_exists( $file ) ? file_get_contents( $file ) : '';
            }
        }

        // Replace PHP-style template vars with dummy preview values
        $dummy = [
            '$site_name'                => get_bloginfo( 'name' ),
            '$logo_url'                 => get_site_icon_url( 64 ),
            '$count'                    => '2',
            '$unsubscribe_url'          => '#',
            '$cart_url'                 => '#',
        ];

        // Strip PHP tags and replace variables with dummy HTML for browser preview
        $preview = preg_replace( '/<\?php.*?\?>/s', '', $html );
        // Inject a sample promo card block to show layout
        $preview = str_replace( '<?php foreach', '<!-- foreach -->', $preview );

        wp_send_json_success( [ 'preview' => $preview ] );
    }

    // ── AJAX: Send test email ─────────────────────────────────────────────────
    public function ajax_send_test_email() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        $slug  = sanitize_key( $_POST['slug'] ?? '' );
        $to    = sanitize_email( $_POST['email'] ?? get_option( 'admin_email' ) );

        if ( ! $to ) wp_send_json_error( [ 'message' => 'Invalid email address.' ] );

        // Load template HTML for sending
        $html = get_option( 'llp_template_' . $slug, '' );
        if ( ! $html ) {
            $file = LLP_PLUGIN_DIR . "templates/emails/{$slug}.php";
            if ( ! file_exists( $file ) ) {
                wp_send_json_error( [ 'message' => 'Template not found.' ] );
            }
            // Render with dummy data
            ob_start();
            $site_name   = get_bloginfo( 'name' );
            $logo_url    = get_site_icon_url( 64 );
            $promo_items = [ [ 'promo' => (object)[ 'name' => 'Buy 6 Get 1 Free', 'description' => 'Buy any 6 Wella colours and get a peroxide free.', 'promo_code' => 'HAIR6FREE', 'type' => 'buy_x_get_y', 'buy_quantity' => 6, 'get_quantity' => 1, 'discount_value' => 0, 'discount_type' => 'percentage', 'is_unlimited' => 1, 'end_date' => null ], 'shop_url' => home_url('/shop/'), 'end_date' => '' ] ];
            $cart        = (object)[ 'user_email' => $to, 'cart_contents' => json_encode([ ['name'=>'Wella Colour','quantity'=>3,'price'=>89] ]), 'cart_total' => 267 ];
            $is_followup = false;
            $promo       = (object)[ 'promo_code' => 'SAVE10', 'discount_value' => 10, 'discount_type' => 'percentage' ];
            $cart_url    = wc_get_cart_url();
            $recommendations = [ [ 'type'=>'info','title'=>'Top Performer','message'=>'Buy 6 Get 1 Free has the highest redemption rate this month.' ] ];
            $unsubscribe_url = '#';
            include $file;
            $html = ob_get_clean();
        }

        $from_name    = get_option( 'llp_email_from_name', get_bloginfo( 'name' ) );
        $from_address = get_option( 'llp_email_from_address', get_option( 'admin_email' ) );
        $headers      = [ 'Content-Type: text/html; charset=UTF-8', "From: {$from_name} <{$from_address}>" ];
        $labels       = LLP_Admin::get_template_labels();
        $label        = $labels[$slug]['label'] ?? $slug;

        $sent = wp_mail( $to, '[Test] ' . $label . ' — ' . get_bloginfo('name'), $html, $headers );
        if ( $sent ) {
            wp_send_json_success( [ 'message' => "Test email sent to {$to}." ] );
        } else {
            wp_send_json_error( [ 'message' => 'Email send failed. Check your SMTP settings.' ] );
        }
    }

    // ── Template metadata ─────────────────────────────────────────────────────
    public static function get_template_labels() {
        return [
            'promo-digest-new'     => [ 'label' => 'New Promotion Live',        'icon' => '🎉', 'desc' => 'Sent to customers when a promotion goes live.',           'vars' => [ '$promo_items[promo]', '$promo_items[shop_url]', '$unsubscribe_url' ] ],
            'promo-digest-ending'  => [ 'label' => 'Promotion Ending Soon',     'icon' => '⏰', 'desc' => 'Sent when a promotion is close to its end date.',         'vars' => [ '$promo_items[promo]', '$promo_items[end_date]', '$unsubscribe_url' ] ],
            'abandoned-cart'       => [ 'label' => 'Abandoned Cart Recovery',   'icon' => '🛒', 'desc' => 'Sent to customers who left items in their cart.',         'vars' => [ '$cart', '$is_followup', '$promo', '$cart_url', '$unsubscribe_url' ] ],
            'admin-recommendations'=> [ 'label' => 'Admin Recommendations',     'icon' => '📊', 'desc' => 'Sent to the store admin with promotion AI insights.',     'vars' => [ '$recommendations', '$site_name' ] ],
            'promotion-live'       => [ 'label' => 'Individual Promotion Live',  'icon' => '📣', 'desc' => 'Per-customer email when a specific promotion launches.',  'vars' => [ '$promo', '$shop_url', '$unsubscribe_url' ] ],
            'promotion-ending'     => [ 'label' => 'Individual Promotion Ending','icon' => '🚨', 'desc' => 'Per-customer email as a specific promotion nears its end.','vars' => [ '$promo', '$end_date', '$unsubscribe_url' ] ],
        ];
    }

    // ── Email analytics AJAX ─────────────────────────────────────────────────

    public function ajax_email_analytics() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        global $wpdb;
        $table      = $wpdb->prefix . 'llp_email_analytics';
        $date_from  = sanitize_text_field( $_POST['date_from'] ?? date( 'Y-m-d', strtotime( '-30 days' ) ) );
        $date_to    = sanitize_text_field( $_POST['date_to']   ?? date( 'Y-m-d' ) );
        $role_filter = sanitize_key( $_POST['role'] ?? '' );

        $where = "WHERE created_at BETWEEN %s AND %s";
        $args  = [ $date_from . ' 00:00:00', $date_to . ' 23:59:59' ];

        if ( $role_filter ) {
            $where .= ' AND role = %s';
            $args[] = $role_filter;
        }

        // Overall totals
        $totals = $wpdb->get_results( $wpdb->prepare(
            "SELECT event, COUNT(*) AS cnt FROM {$table} {$where} GROUP BY event",
            ...$args
        ) );

        // By role
        $by_role = $wpdb->get_results( $wpdb->prepare(
            "SELECT role, event, COUNT(*) AS cnt FROM {$table} {$where} GROUP BY role, event ORDER BY role, event",
            ...$args
        ) );

        // By email type
        $by_type = $wpdb->get_results( $wpdb->prepare(
            "SELECT email_type, event, COUNT(*) AS cnt FROM {$table} {$where} GROUP BY email_type, event ORDER BY email_type",
            ...$args
        ) );

        // Opted-out users (per role)
        $optouts = $wpdb->get_results( $wpdb->prepare(
            "SELECT role, COUNT(DISTINCT email) AS cnt FROM {$table} WHERE event = 'optout' AND created_at BETWEEN %s AND %s " . ( $role_filter ? "AND role = %s" : "" ) . " GROUP BY role",
            ...( $role_filter ? [ $date_from . ' 00:00:00', $date_to . ' 23:59:59', $role_filter ] : [ $date_from . ' 00:00:00', $date_to . ' 23:59:59' ] )
        ) );

        // Timeline (daily sent count)
        $timeline = $wpdb->get_results( $wpdb->prepare(
            "SELECT DATE(created_at) AS day, COUNT(*) AS cnt FROM {$table} {$where} AND event = 'sent' GROUP BY day ORDER BY day",
            ...$args
        ) );

        wp_send_json_success( compact( 'totals', 'by_role', 'by_type', 'optouts', 'timeline' ) );
    }

    public function ajax_export_email_analytics() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'Forbidden', 403 );

        global $wpdb;
        $table     = $wpdb->prefix . 'llp_email_analytics';
        $date_from = sanitize_text_field( $_GET['date_from'] ?? date( 'Y-m-d', strtotime( '-30 days' ) ) );
        $date_to   = sanitize_text_field( $_GET['date_to']   ?? date( 'Y-m-d' ) );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT email, role, email_type, event, promo_id, created_at FROM {$table} WHERE created_at BETWEEN %s AND %s ORDER BY created_at DESC",
            $date_from . ' 00:00:00', $date_to . ' 23:59:59'
        ), ARRAY_A );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="llp-email-analytics-' . $date_from . '-to-' . $date_to . '.csv"' );
        $out = fopen( 'php://output', 'w' );
        fputcsv( $out, [ 'Email', 'Role', 'Type', 'Event', 'Promo ID', 'Date' ] );
        foreach ( $rows as $row ) {
            fputcsv( $out, array_values( $row ) );
        }
        fclose( $out );
        exit;
    }

    // ── Static helper for views ───────────────────────────────────────────────

    public static function get_header( $page_title ) {
        ?>
        <div class="llp-page-header">
            <div class="llp-page-header__logo">
                <span class="llp-logo-text">Lime Light <em>Promotions</em></span>
            </div>
            <h1 class="llp-page-header__title"><?php echo esc_html( $page_title ); ?></h1>
        </div>
        <?php
    }
}
