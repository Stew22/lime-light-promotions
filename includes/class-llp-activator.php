<?php
defined( 'ABSPATH' ) || exit;

class LLP_Activator {

    public static function activate() {
        self::create_tables();
        self::set_default_options();
        flush_rewrite_rules();
    }

    /**
     * Run table upgrades without the full activation sequence (no flush_rewrite_rules).
     * Called automatically when LLP_VERSION changes so new columns are added on the fly.
     */
    public static function maybe_upgrade() {
        if ( get_option( 'llp_db_version' ) !== LLP_VERSION ) {
            self::create_tables();
            update_option( 'llp_db_version', LLP_VERSION );
        }
    }

    private static function create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // ── Promotions ─────────────────────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}llp_promotions (
            id                   bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name                 varchar(255)        NOT NULL DEFAULT '',
            description          longtext,
            promo_code           varchar(100)        NOT NULL,
            sage_code            varchar(100)                DEFAULT NULL,
            type                 varchar(30)         NOT NULL DEFAULT 'discount',
            discount_type        varchar(20)         NOT NULL DEFAULT 'percentage',
            discount_value       decimal(10,2)       NOT NULL DEFAULT 0.00,
            discount_after_amount decimal(10,2)      NOT NULL DEFAULT 0.00,
            usage_type           varchar(30)         NOT NULL DEFAULT 'unlimited',
            usage_limit          int(11)                     DEFAULT NULL,
            usage_count          int(11)             NOT NULL DEFAULT 0,
            buy_quantity         int(11)             NOT NULL DEFAULT 0,
            get_quantity         int(11)             NOT NULL DEFAULT 0,
            allow_stacking       tinyint(1)          NOT NULL DEFAULT 0,
            free_shipping        tinyint(1)          NOT NULL DEFAULT 0,
            shipping_methods     longtext,
            applies_to_all       tinyint(1)          NOT NULL DEFAULT 1,
            conjunction          tinyint(1)          NOT NULL DEFAULT 0,
            visibility           varchar(50)         NOT NULL DEFAULT 'all',
            is_unlimited         tinyint(1)          NOT NULL DEFAULT 0,
            start_date           datetime                    DEFAULT NULL,
            end_date             datetime                    DEFAULT NULL,
            roles                longtext,
            provinces            longtext,
            price_lists          longtext                    DEFAULT NULL,
            status               varchar(20)         NOT NULL DEFAULT 'active',
            email_sent_live      tinyint(1)          NOT NULL DEFAULT 0,
            email_sent_ending    tinyint(1)          NOT NULL DEFAULT 0,
            wc_coupon_id         bigint(20)                  DEFAULT NULL,
            tiers_json           longtext                    DEFAULT NULL,
            gift_threshold       decimal(10,2)       NOT NULL DEFAULT 0.00,
            loyalty_nth_order    int(11)                     DEFAULT NULL,
            loyalty_window       varchar(20)         NOT NULL DEFAULT 'all_time',
            referral_referrer_email varchar(255)             DEFAULT NULL,
            referral_reward_type varchar(20)         NOT NULL DEFAULT 'discount_code',
            referral_reward_value decimal(10,2)      NOT NULL DEFAULT 0.00,
            spend_save_tiers     longtext                    DEFAULT NULL,
            moq_min_qty          int(11)             NOT NULL DEFAULT 0,
            warehouse_code       text                        DEFAULT NULL,
            free_group_quantities        text                DEFAULT NULL,
            qualifying_group_quantities  text                DEFAULT NULL,
            flash_sale_days          text DEFAULT NULL,
            flash_sale_start_time    varchar(5) DEFAULT NULL,
            flash_sale_end_time      varchar(5) DEFAULT NULL,
            exact_qty                int(11) NOT NULL DEFAULT 0,
            qualifying_categories    text DEFAULT NULL,
            birthday_field           varchar(100) NOT NULL DEFAULT 'llp_birthday',
            progressive_tiers        text DEFAULT NULL,
            deposit_percentage       decimal(5,2) NOT NULL DEFAULT 0.00,
            sample_trigger           varchar(30) NOT NULL DEFAULT 'always',
            sample_once_per_customer tinyint(1) NOT NULL DEFAULT 1,
            sample_min_spend         decimal(10,2) NOT NULL DEFAULT 0.00,
            loop_tag_label           varchar(255)            DEFAULT NULL,
            loop_tag_disabled        tinyint(1)          NOT NULL DEFAULT 0,
            loop_tag_side            varchar(10)         NOT NULL DEFAULT 'left',
            created_at           datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at           datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY promo_code (promo_code),
            KEY status (status)
        ) $charset;" );

        // ── Referral tracking ──────────────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}llp_referrals (
            id                   bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            promotion_id         bigint(20) unsigned NOT NULL,
            referrer_email       varchar(255)        NOT NULL,
            referred_email       varchar(255)                DEFAULT NULL,
            referred_order_id    bigint(20)                  DEFAULT NULL,
            referrer_rewarded    tinyint(1)          NOT NULL DEFAULT 0,
            referrer_reward_code varchar(100)                DEFAULT NULL,
            created_at           datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY promotion_id (promotion_id),
            KEY referrer_email (referrer_email)
        ) $charset;" );

        // ── Promotion Products (qualifying / free / excluded) ───────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}llp_promotion_products (
            id           bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            promotion_id bigint(20) unsigned NOT NULL,
            sku          varchar(100)        NOT NULL,
            product_type varchar(20)         NOT NULL DEFAULT 'qualifying',
            group_index  tinyint(3) unsigned NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY promotion_id (promotion_id),
            KEY product_type (product_type)
        ) $charset;" );

        // ── Promotion Customers (specific allowed customers) ────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}llp_promotion_customers (
            id           bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            promotion_id bigint(20) unsigned NOT NULL,
            user_id      bigint(20)                  DEFAULT NULL,
            email        varchar(255)                DEFAULT NULL,
            PRIMARY KEY (id),
            KEY promotion_id (promotion_id)
        ) $charset;" );

        // ── Analytics ──────────────────────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}llp_analytics (
            id              bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            promotion_id    bigint(20) unsigned NOT NULL,
            order_id        bigint(20) unsigned NOT NULL,
            user_id         bigint(20)                  DEFAULT NULL,
            user_email      varchar(255)                DEFAULT NULL,
            user_role       varchar(100)                DEFAULT NULL,
            discount_amount decimal(10,2)       NOT NULL DEFAULT 0.00,
            order_total     decimal(10,2)       NOT NULL DEFAULT 0.00,
            products        longtext,
            province        varchar(100)                DEFAULT NULL,
            used_at         datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY promotion_id (promotion_id),
            KEY user_id (user_id),
            KEY used_at (used_at)
        ) $charset;" );

        // ── Abandoned Carts ────────────────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}llp_abandoned_carts (
            id              bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id         bigint(20)                  DEFAULT NULL,
            user_email      varchar(255)                DEFAULT NULL,
            cart_contents   longtext,
            cart_total      decimal(10,2)       NOT NULL DEFAULT 0.00,
            session_id      varchar(255)                DEFAULT NULL,
            notified_count  int(11)             NOT NULL DEFAULT 0,
            last_notified   datetime                    DEFAULT NULL,
            promo_extended  tinyint(1)          NOT NULL DEFAULT 0,
            promo_id        bigint(20)                  DEFAULT NULL,
            recovered       tinyint(1)          NOT NULL DEFAULT 0,
            created_at      datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at      datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_email (user_email),
            KEY session_id (session_id),
            KEY recovered (recovered)
        ) $charset;" );

        // ── Single-use email tracking ──────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}llp_single_use_tracking (
            id           bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            promotion_id bigint(20) unsigned NOT NULL,
            user_email   varchar(255)        NOT NULL,
            used_at      datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY promotion_id (promotion_id),
            KEY user_email (user_email)
        ) $charset;" );

        // ── Email analytics (sent / clicked / optout events) ───────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}llp_email_analytics (
            id          bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            email       varchar(255)        NOT NULL DEFAULT '',
            role        varchar(100)        NOT NULL DEFAULT '',
            email_type  varchar(30)         NOT NULL DEFAULT '',
            promo_id    bigint(20)                  DEFAULT NULL,
            event       varchar(20)         NOT NULL DEFAULT 'sent',
            track_token varchar(64)                 DEFAULT NULL,
            redirect_url text                       DEFAULT NULL,
            created_at  datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY email (email),
            KEY role (role),
            KEY email_type (email_type),
            KEY event (event),
            KEY track_token (track_token),
            KEY created_at (created_at)
        ) $charset;" );

        // ── Error log ──────────────────────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}llp_error_log (
            id         bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            level      varchar(20)         NOT NULL DEFAULT 'info',
            message    text                NOT NULL,
            context    longtext,
            created_at datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY level (level),
            KEY created_at (created_at)
        ) $charset;" );

        update_option( 'llp_db_version', LLP_VERSION );
    }

    private static function set_default_options() {
        $defaults = [
            'llp_abandoned_cart_days'          => 3,
            'llp_abandoned_cart_followup_days' => 7,
            'llp_abandoned_cart_promo_min'     => 1000,
            'llp_abandoned_cart_promo_pct'     => 5,
            'llp_abandoned_cart_cooldown_days' => 180,
            'llp_email_from_name'              => get_bloginfo( 'name' ),
            'llp_email_from_address'           => get_option( 'admin_email' ),
            'llp_openai_api_key'               => '',
            'llp_log_retention_days'           => 30,
            'llp_promo_ending_days_before'     => 3,
            'llp_wizard_hints'                 => 1,
        ];
        foreach ( $defaults as $key => $value ) {
            if ( false === get_option( $key ) ) {
                update_option( $key, $value );
            }
        }
    }
}
