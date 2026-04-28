<?php
defined( 'ABSPATH' ) || exit;

class LLP_Email_Manager {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Check daily whether any role's digest (weekly / bi-weekly / monthly) is due.
        add_action( 'llp_daily_cron', [ $this, 'maybe_send_weekly_digests' ] );
        // Click-tracking redirect handler.
        add_action( 'init',           [ $this, 'handle_tracking_redirect' ] );
    }

    // ── Schedule helpers ──────────────────────────────────────────────────────

    /**
     * Return the saved per-role email schedule (decoded JSON array).
     * Cached in a static local so it is only decoded once per request.
     */
    private function get_role_schedule() {
        static $schedule = null;
        if ( $schedule === null ) {
            $schedule = json_decode( get_option( 'llp_email_role_schedule', '{}' ), true ) ?: [];
        }
        return $schedule;
    }

    /**
     * Return the primary WP role slug for a given email address.
     * Falls back to 'customer' when the user cannot be found.
     */
    private function get_user_primary_role( $email ) {
        $user = get_user_by( 'email', $email );
        if ( $user && ! empty( $user->roles ) ) {
            return reset( $user->roles );
        }
        return 'customer';
    }

    /**
     * Read a single key from the schedule for a role, with a fallback default.
     */
    private function get_role_setting( $role, $key, $default ) {
        $schedule = $this->get_role_schedule();
        return $schedule[ $role ][ $key ] ?? $default;
    }

    // ── Email analytics helpers ───────────────────────────────────────────────

    /**
     * Insert one event row into llp_email_analytics.
     * @param string      $email
     * @param string      $role
     * @param string      $email_type  'new_promo' | 'ending_soon' | 'abandoned_cart' | 'digest'
     * @param int|null    $promo_id
     * @param string      $event       'sent' | 'clicked' | 'optout'
     * @param string      $track_token Optional token linking sent→clicked rows
     * @param string      $redirect_url Full URL the user will be redirected to on click
     */
    public function log_email_event( $email, $role, $email_type, $promo_id, $event, $track_token = '', $redirect_url = '' ) {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'llp_email_analytics',
            [
                'email'        => sanitize_email( $email ),
                'role'         => sanitize_key( $role ),
                'email_type'   => sanitize_key( $email_type ),
                'promo_id'     => $promo_id ? (int) $promo_id : null,
                'event'        => sanitize_key( $event ),
                'track_token'  => $track_token ?: null,
                'redirect_url' => $redirect_url ?: null,
                'created_at'   => current_time( 'mysql' ),
            ],
            [ '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' ]
        );
    }

    /**
     * Build a click-tracking URL that will be swapped in for the real shop/product URL.
     * Logs the 'sent' event immediately and returns the proxy URL.
     */
    public function make_track_url( $email, $role, $email_type, $promo_id, $dest_url ) {
        $token = wp_generate_password( 32, false );
        $this->log_email_event( $email, $role, $email_type, $promo_id, 'sent', $token, $dest_url );
        return add_query_arg(
            [ 'llp_et' => $token, 'llp_r' => base64_encode( $dest_url ) ],  // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
            home_url( '/' )
        );
    }

    /**
     * Hooked to 'init'. Handles the click-tracking redirect:
     * logs the 'clicked' event then forwards to the real destination.
     */
    public function handle_tracking_redirect() {
        if ( ! isset( $_GET['llp_et'] ) ) return;
        $token    = sanitize_text_field( wp_unslash( $_GET['llp_et'] ) );
        $fallback = isset( $_GET['llp_r'] ) ? esc_url_raw( base64_decode( sanitize_text_field( wp_unslash( $_GET['llp_r'] ) ) ) ) : home_url( '/' );  // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}llp_email_analytics WHERE track_token = %s AND event = 'sent' LIMIT 1",
            $token
        ) );

        if ( $row ) {
            // Only count the first click per token
            $already_clicked = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}llp_email_analytics WHERE track_token = %s AND event = 'clicked'",
                $token
            ) );
            if ( ! $already_clicked ) {
                $this->log_email_event( $row->email, $row->role, $row->email_type, $row->promo_id, 'clicked', $token, $row->redirect_url );
            }
            $dest = $row->redirect_url ?: $fallback;
        } else {
            $dest = $fallback;
        }

        wp_redirect( esc_url_raw( $dest ) );
        exit;
    }

    // ── Digest: New Promotions ────────────────────────────────────────────────

    /**
     * Send one digest email per eligible recipient covering all newly-live promos.
     * Recipients whose role is set to "weekly_digest" are queued instead of sent now.
     * Recipients whose role is set to "disabled" are skipped entirely.
     *
     * @param array $promos Array of promotion DB rows.
     */
    public function send_new_promos_digest( array $promos ) {
        if ( empty( $promos ) ) return;

        $pm            = LLP_Promotion::get_instance();
        $immediate_map = []; // email => [ promo_items ] — send right now

        foreach ( $promos as $promo ) {
            $recipients = $this->get_promo_recipients( $promo );
            $products   = $pm->get_products( $promo->id, 'qualifying' );
            $shop_url   = $this->build_promo_shop_url( $promo, $products );

            foreach ( $recipients as $email ) {
                $role    = $this->get_user_primary_role( $email );
                $setting = $this->get_role_setting( $role, 'new_promo', 'immediate' );

                if ( $setting === 'disabled' ) continue;

                if ( in_array( $setting, [ 'weekly_digest', 'biweekly_digest', 'monthly_digest' ], true ) ) {
                    $this->queue_for_weekly_digest( (int) $promo->id, $role );
                    continue;
                }

                // immediate — build per-email tracking URL
                $tracked_url = $this->make_track_url( $email, $role, 'new_promo', (int) $promo->id, $shop_url );
                $immediate_map[ $email ][] = [ 'promo' => $promo, 'products' => $products, 'shop_url' => $tracked_url ];
            }
        }

        $site_name = get_bloginfo( 'name' );
        $subject   = count( $promos ) === 1
            ? sprintf( __( '🎉 %s is now LIVE!', 'lime-light-promotions' ), $promos[0]->name )
            : sprintf( __( '🎉 %d New Promotions Are Live at %s!', 'lime-light-promotions' ), count( $promos ), $site_name );

        $sent = 0;
        foreach ( $immediate_map as $email => $promo_items ) {
            $body = $this->load_template( 'promo-digest-new.php', [
                'promo_items'     => $promo_items,
                'email'           => $email,
                'unsubscribe_url' => $this->get_optout_link( $email ),
            ] );
            if ( $this->send( $email, $subject, $body ) ) {
                $sent++;
            }
        }

        LLP_Logger::info( 'New promos digest sent', [ 'promos' => count( $promos ), 'recipients' => $sent ] );
    }

    // ── Digest: Ending Promotions ─────────────────────────────────────────────

    /**
     * Send one digest email per eligible recipient covering all soon-to-expire promos.
     * Recipients whose role has ending_soon = "disabled" are skipped.
     *
     * @param array $promos Array of promotion DB rows.
     */
    public function send_ending_promos_digest( array $promos ) {
        if ( empty( $promos ) ) return;

        $pm            = LLP_Promotion::get_instance();
        $recipient_map = [];

        foreach ( $promos as $promo ) {
            $recipients = $this->get_promo_recipients( $promo );
            $products   = $pm->get_products( $promo->id, 'qualifying' );
            $shop_url   = $this->build_promo_shop_url( $promo, $products );
            $end_date   = $promo->end_date
                ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $promo->end_date ) )
                : '';

            foreach ( $recipients as $email ) {
                $role    = $this->get_user_primary_role( $email );
                $setting = $this->get_role_setting( $role, 'ending_soon', 'immediate' );
                if ( $setting === 'disabled' ) continue;
                $tracked_url = $this->make_track_url( $email, $role, 'ending_soon', (int) $promo->id, $shop_url );
                $recipient_map[ $email ][] = [ 'promo' => $promo, 'products' => $products, 'shop_url' => $tracked_url, 'end_date' => $end_date ];
            }
        }

        $site_name = get_bloginfo( 'name' );
        $subject   = count( $promos ) === 1
            ? sprintf( __( '⏰ Hurry! %s is ending soon!', 'lime-light-promotions' ), $promos[0]->name )
            : sprintf( __( '⏰ %d Promotions are ending soon at %s – don\'t miss out!', 'lime-light-promotions' ), count( $promos ), $site_name );

        $sent = 0;
        foreach ( $recipient_map as $email => $promo_items ) {
            $body = $this->load_template( 'promo-digest-ending.php', [
                'promo_items'     => $promo_items,
                'email'           => $email,
                'unsubscribe_url' => $this->get_optout_link( $email ),
            ] );
            if ( $this->send( $email, $subject, $body ) ) {
                $sent++;
            }
        }

        LLP_Logger::info( 'Ending promos digest sent', [ 'promos' => count( $promos ), 'recipients' => $sent ] );
    }

    // ── Weekly digest queue ───────────────────────────────────────────────────

    /**
     * Add a promo ID to the pending weekly digest queue for the given role.
     * Queue is stored as an option: role_slug => [promo_id, …]
     */
    private function queue_for_weekly_digest( $promo_id, $role ) {
        $queue = get_option( 'llp_weekly_digest_queue', [] );
        if ( ! isset( $queue[ $role ] ) ) $queue[ $role ] = [];
        if ( ! in_array( $promo_id, $queue[ $role ], true ) ) {
            $queue[ $role ][] = $promo_id;
        }
        update_option( 'llp_weekly_digest_queue', $queue );
    }

    /**
     * Called by llp_daily_cron. For each role whose digest day matches today
     * (weekly, bi-weekly, or monthly), flush its queue and send one digest.
     *
     * Frequency modes and when they fire:
     *   weekly_digest   — fires on the configured weekly_day every week
     *   biweekly_digest — fires on the configured weekly_day every other week
     *                     (tracks last-sent date to skip alternate weeks)
     *   monthly_digest  — fires on the 1st of each month
     */
    public function maybe_send_weekly_digests() {
        $schedule = $this->get_role_schedule();
        if ( empty( $schedule ) ) return;

        $today     = (int) gmdate( 'w' );            // 0=Sun … 6=Sat
        $today_mday = (int) gmdate( 'j' );           // day-of-month 1–31
        $queue     = get_option( 'llp_weekly_digest_queue', [] );
        $last_sent = get_option( 'llp_digest_last_sent', [] ); // role => Y-m-d

        if ( empty( $queue ) ) return;

        global $wpdb;
        $pm    = LLP_Promotion::get_instance();
        $table = $wpdb->prefix . 'llp_promotions';

        foreach ( $schedule as $role => $cfg ) {
            $mode = $cfg['new_promo'] ?? 'immediate';
            if ( ! in_array( $mode, [ 'weekly_digest', 'biweekly_digest', 'monthly_digest' ], true ) ) continue;
            if ( empty( $queue[ $role ] ) ) continue;

            $digest_day = (int) ( $cfg['weekly_day'] ?? 1 );
            $due        = false;

            if ( $mode === 'monthly_digest' ) {
                // Send on the 1st of every month
                $due = ( $today_mday === 1 );
            } elseif ( $mode === 'biweekly_digest' ) {
                // Send on the configured day-of-week, but only every other week.
                // Track the last-sent date per role; skip if fewer than 13 days ago.
                if ( $today === $digest_day ) {
                    $last = isset( $last_sent[ $role ] ) ? strtotime( $last_sent[ $role ] ) : 0;
                    $due  = ( ( time() - $last ) >= 13 * DAY_IN_SECONDS );
                }
            } else {
                // weekly_digest: send on the configured day every week
                $due = ( $today === $digest_day );
            }

            if ( ! $due ) continue;

            $promo_ids = array_map( 'intval', $queue[ $role ] );
            unset( $queue[ $role ] );
            update_option( 'llp_weekly_digest_queue', $queue );
            $last_sent[ $role ] = gmdate( 'Y-m-d' );
            update_option( 'llp_digest_last_sent', $last_sent );

            // Load promo rows
            $placeholders = implode( ',', array_fill( 0, count( $promo_ids ), '%d' ) );
            // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
            $promos = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$table} WHERE id IN ({$placeholders})",
                ...$promo_ids
            ) );
            if ( empty( $promos ) ) continue;

            // Build per-recipient map with tracking URLs
            $recipient_map = [];
            foreach ( $promos as $promo ) {
                $all_recipients = $this->get_promo_recipients( $promo );
                $products       = $pm->get_products( $promo->id, 'qualifying' );
                $raw_url        = $this->build_promo_shop_url( $promo, $products );
                foreach ( $all_recipients as $email ) {
                    if ( $this->get_user_primary_role( $email ) !== $role ) continue;
                    $tracked_url = $this->make_track_url( $email, $role, 'digest', (int) $promo->id, $raw_url );
                    $recipient_map[ $email ][] = [ 'promo' => $promo, 'products' => $products, 'shop_url' => $tracked_url ];
                }
            }

            if ( empty( $recipient_map ) ) continue;

            $mode_label = [
                'weekly_digest'   => __( 'Weekly', 'lime-light-promotions' ),
                'biweekly_digest' => __( 'Bi-Weekly', 'lime-light-promotions' ),
                'monthly_digest'  => __( 'Monthly', 'lime-light-promotions' ),
            ][ $mode ] ?? __( 'Digest', 'lime-light-promotions' );

            $site_name = get_bloginfo( 'name' );
            $subject   = count( $promos ) === 1
                ? sprintf( __( '🎉 %s %s Update — %s is Live!', 'lime-light-promotions' ), get_bloginfo( 'name' ), $mode_label, $promos[0]->name )
                : sprintf( __( '🎉 %s %s Update — %d Active Promotions at %s!', 'lime-light-promotions' ), $mode_label, $site_name, count( $promos ), $site_name );

            $sent = 0;
            foreach ( $recipient_map as $email => $promo_items ) {
                $body = $this->load_template( 'promo-digest-new.php', [
                    'promo_items'     => $promo_items,
                    'email'           => $email,
                    'unsubscribe_url' => $this->get_optout_link( $email ),
                ] );
                if ( $this->send( $email, $subject, $body ) ) $sent++;
            }

            LLP_Logger::info( ucfirst( $mode ) . ' digest sent', [ 'role' => $role, 'promos' => count( $promos ), 'recipients' => $sent ] );
        }
    }

    // ── Abandoned Cart ────────────────────────────────────────────────────────

    public function send_abandoned_cart( $cart, $is_followup = false, $promo_id = null ) {
        if ( empty( $cart->user_email ) ) return;
        if ( $this->is_opted_out( $cart->user_email ) ) return;

        $subject = $is_followup
            ? __( 'We miss you! A special offer just for you 🛒', 'lime-light-promotions' )
            : __( 'You left something behind! 🛒', 'lime-light-promotions' );

        $promo    = $promo_id ? LLP_Promotion::get_instance()->get( $promo_id ) : null;
        $cart_url = wc_get_cart_url();

        $body = $this->load_template( 'abandoned-cart.php', [
            'cart'            => $cart,
            'is_followup'     => $is_followup,
            'promo'           => $promo,
            'cart_url'        => $cart_url,
            'unsubscribe_url' => $this->get_optout_link( $cart->user_email ),
        ] );

        $role = $this->get_user_primary_role( $cart->user_email );
        if ( $this->send( $cart->user_email, $subject, $body ) ) {
            $this->log_email_event( $cart->user_email, $role, 'abandoned_cart', $promo_id, 'sent' );
        }
        LLP_Logger::info( 'Abandoned cart email sent', [ 'email' => $cart->user_email, 'followup' => $is_followup ] );
    }

    // ── Admin Recommendation Notification ────────────────────────────────────

    public function send_admin_recommendation( array $recommendations ) {
        if ( empty( $recommendations ) ) return;

        $admin_email = get_option( 'admin_email' );
        $subject     = __( '[Lime Light] Promotion Insights & Recommendations', 'lime-light-promotions' );

        $body = $this->load_template( 'admin-recommendations.php', [
            'recommendations' => $recommendations,
            'site_name'       => get_bloginfo( 'name' ),
        ] );

        $this->send( $admin_email, $subject, $body );
    }

    // ── Opt-out ───────────────────────────────────────────────────────────────

    /**
     * Generate (or retrieve) a stable HMAC token for the given email address.
     * Stored as user meta so it can be invalidated by changing the salt.
     */
    public function get_optout_token( $email ) {
        $user = get_user_by( 'email', $email );
        if ( $user ) {
            $token = get_user_meta( $user->ID, 'llp_optout_token', true );
            if ( ! $token ) {
                $token = wp_generate_password( 40, false );
                update_user_meta( $user->ID, 'llp_optout_token', $token );
            }
            return $token;
        }
        // Guest — derive from email + site salt so we don't need to store anything
        return hash_hmac( 'sha256', $email, wp_salt( 'auth' ) );
    }

    /**
     * Build a one-click unsubscribe URL for this email address.
     */
    public function get_optout_link( $email ) {
        return add_query_arg( [
            'llp_optout' => $this->get_optout_token( $email ),
            'llp_email'  => rawurlencode( $email ),
        ], home_url( '/' ) );
    }

    /**
     * Process an opt-out request. Returns true on success, false if token invalid.
     */
    public static function process_optout( $token, $email ) {
        $email    = sanitize_email( $email );
        $expected = self::get_instance()->get_optout_token( $email );
        if ( ! hash_equals( $expected, $token ) ) {
            return false;
        }

        $user = get_user_by( 'email', $email );
        if ( $user ) {
            update_user_meta( $user->ID, 'llp_promo_optout', 1 );
        } else {
            // Guest — store in a site-wide option list
            $optouts   = get_option( 'llp_email_optouts', [] );
            $optouts[] = $email;
            update_option( 'llp_email_optouts', array_unique( $optouts ) );
        }

        LLP_Logger::info( 'Customer unsubscribed from promo emails', [ 'email' => $email ] );
        // Log opt-out event for analytics
        $role = self::get_instance()->get_user_primary_role( $email );
        self::get_instance()->log_email_event( $email, $role, 'any', null, 'optout' );
        return true;
    }

    /**
     * Check whether an email address has opted out.
     */
    public function is_opted_out( $email ) {
        $user = get_user_by( 'email', $email );
        if ( $user ) {
            return (bool) get_user_meta( $user->ID, 'llp_promo_optout', true );
        }
        $optouts = get_option( 'llp_email_optouts', [] );
        return in_array( sanitize_email( $email ), (array) $optouts, true );
    }

    // ── Core sender ───────────────────────────────────────────────────────────

    private function send( $to, $subject, $body ) {
        // Global kill-switch — admin can pause all customer emails from Settings.
        if ( get_option( 'llp_disable_promo_emails', 0 ) ) {
            LLP_Logger::info( 'Promo emails disabled — skipped send', [ 'to' => $to, 'subject' => $subject ] );
            return false;
        }

        $from_name    = get_option( 'llp_email_from_name', get_bloginfo( 'name' ) );
        $from_address = get_option( 'llp_email_from_address', get_option( 'admin_email' ) );

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            "From: {$from_name} <{$from_address}>",
        ];

        $result = wp_mail( $to, $subject, $body, $headers );
        if ( ! $result ) {
            LLP_Logger::warning( 'Email send failed', [ 'to' => $to, 'subject' => $subject ] );
        }
        return $result;
    }

    // ── Template loader ───────────────────────────────────────────────────────

    private function load_template( $template, $vars = [] ) {
        // Check for a custom template saved in the database
        $slug        = str_replace( '.php', '', $template );
        $custom_html = get_option( 'llp_template_' . $slug, '' );

        if ( $custom_html ) {
            // Custom template: extract vars, execute as PHP string
            extract( $vars ); // phpcs:ignore WordPress.PHP.DontExtract
            ob_start();
            // phpcs:ignore Squiz.PHP.Eval.Discouraged
            eval( '?>' . $custom_html );
            return ob_get_clean();
        }

        $template_path = LLP_PLUGIN_DIR . "templates/emails/{$template}";
        if ( ! file_exists( $template_path ) ) {
            LLP_Logger::error( 'Email template not found', [ 'template' => $template ] );
            return '';
        }
        extract( $vars ); // phpcs:ignore WordPress.PHP.DontExtract
        ob_start();
        include $template_path;
        return ob_get_clean();
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Return the list of email addresses that should receive a notification for $promo,
     * excluding anyone who has opted out.
     */
    public function get_promo_recipients( $promo ) {
        $pm = LLP_Promotion::get_instance();

        // Specific customers only
        $specific = $pm->get_customers( $promo->id );
        if ( ! empty( $specific ) ) {
            $emails = array_filter( wp_list_pluck( $specific, 'email' ) );
            return array_values( array_filter( $emails, fn( $e ) => ! $this->is_opted_out( $e ) ) );
        }

        // Visibility: guests have no email list
        if ( $promo->visibility === 'guest' ) return [];

        // Role restriction
        $allowed_roles = $pm->decode_json_field( $promo->roles );

        global $wpdb;
        $sql = "SELECT u.user_email
                FROM {$wpdb->users} u
                INNER JOIN {$wpdb->usermeta} um ON um.user_id = u.ID AND um.meta_key = '{$wpdb->prefix}capabilities'
                LEFT  JOIN {$wpdb->usermeta} op ON op.user_id = u.ID AND op.meta_key = 'llp_promo_optout'
                WHERE ( op.meta_value IS NULL OR op.meta_value != '1' )";

        if ( $allowed_roles ) {
            $role_conds = [];
            foreach ( $allowed_roles as $role ) {
                $role_conds[] = $wpdb->prepare( 'um.meta_value LIKE %s', '%' . $wpdb->esc_like( '"' . $role . '"' ) . '%' );
            }
            $sql .= ' AND (' . implode( ' OR ', $role_conds ) . ')';
        }

        return $wpdb->get_col( $sql ) ?: [];
    }

    private function build_promo_shop_url( $promo, $products ) {
        if ( $products ) {
            $ids = [];
            foreach ( $products as $p ) {
                $id = wc_get_product_id_by_sku( $p->sku );
                if ( $id ) $ids[] = $id;
            }
            if ( $ids ) {
                return add_query_arg( [ 'llp_promo' => $promo->promo_code ], home_url( '/' ) );
            }
        }
        return wc_get_page_permalink( 'shop' );
    }
}
