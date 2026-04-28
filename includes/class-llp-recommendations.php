<?php
defined( 'ABSPATH' ) || exit;

/**
 * Recommendations Agent
 *
 * Two-layer engine:
 *  1. Built-in statistical analyses (no API needed)
 *  2. AI enrichment via configurable provider + model (OpenAI / Anthropic / Google Gemini)
 *
 * Each running promotion gets its own focused analysis, plus site-wide trend insights.
 */
class LLP_Recommendations {

    private static $instance = null;

    // Supported providers and their available models
    const PROVIDERS = [
        'openai'    => [
            'label'  => 'OpenAI',
            'models' => [
                'gpt-4o'            => 'GPT-4o (Most capable)',
                'gpt-4o-mini'       => 'GPT-4o Mini (Fast & cheap)',
                'gpt-4-turbo'       => 'GPT-4 Turbo',
                'gpt-3.5-turbo'     => 'GPT-3.5 Turbo (Budget)',
            ],
        ],
        'anthropic' => [
            'label'  => 'Anthropic (Claude)',
            'models' => [
                'claude-opus-4-6'        => 'Claude Opus 4.6 (Most capable)',
                'claude-sonnet-4-6'      => 'Claude Sonnet 4.6 (Balanced)',
                'claude-haiku-4-5-20251001' => 'Claude Haiku 4.5 (Fast)',
            ],
        ],
        'gemini'    => [
            'label'  => 'Google Gemini',
            'models' => [
                'gemini-1.5-pro'        => 'Gemini 1.5 Pro',
                'gemini-1.5-flash'      => 'Gemini 1.5 Flash (Fast)',
                'gemini-2.0-flash-exp'  => 'Gemini 2.0 Flash',
            ],
        ],
    ];

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'llp_daily_cron',                      [ $this, 'generate' ] );
        add_action( 'wp_ajax_llp_get_recommendations',     [ $this, 'ajax_get' ] );
        add_action( 'wp_ajax_llp_refresh_recommendations', [ $this, 'ajax_refresh' ] );
        add_action( 'wp_ajax_llp_get_promo_insight',       [ $this, 'ajax_promo_insight' ] );
    }

    // ── Main generator ────────────────────────────────────────────────────────

    public function generate() {
        $insights = [];

        // Site-wide statistical analyses
        $insights = array_merge( $insights, $this->analyse_peak_hours() );
        $insights = array_merge( $insights, $this->analyse_top_roles() );
        $insights = array_merge( $insights, $this->analyse_province_opportunity() );
        $insights = array_merge( $insights, $this->analyse_underperforming_promos() );
        $insights = array_merge( $insights, $this->analyse_abandoned_cart_trends() );
        $insights = array_merge( $insights, $this->analyse_first_time_buyers() );

        // Per-promotion deep analysis
        $promo_insights = $this->analyse_each_running_promotion();
        $insights = array_merge( $insights, $promo_insights );

        // AI enrichment
        $ai_insights = $this->enrich_with_ai( $insights );
        if ( $ai_insights ) {
            $insights = array_merge( $insights, $ai_insights );
        }

        $result = [
            'generated_at' => current_time( 'mysql' ),
            'insights'     => $insights,
        ];
        update_option( 'llp_recommendations', $result );

        if ( ! empty( $insights ) ) {
            LLP_Email_Manager::get_instance()->send_admin_recommendation( $insights );
        }

        LLP_Logger::info( 'Recommendations generated', [ 'count' => count( $insights ) ] );
        return $result;
    }

    // ── Per-promotion analysis ────────────────────────────────────────────────

    private function analyse_each_running_promotion() {
        global $wpdb;
        $insights = [];
        $pm       = LLP_Promotion::get_instance();
        $now      = current_time( 'mysql' );

        $active_promos = $pm->get_all( [ 'status' => 'active', 'limit' => 50 ] );
        foreach ( $active_promos as $promo ) {

            $stats = $wpdb->get_row( $wpdb->prepare(
                "SELECT COUNT(*) AS uses,
                        COUNT(DISTINCT user_email) AS unique_users,
                        SUM(discount_amount) AS total_discount,
                        SUM(order_total) AS total_revenue,
                        AVG(order_total) AS avg_order,
                        MIN(used_at) AS first_use,
                        MAX(used_at) AS last_use
                 FROM {$wpdb->prefix}llp_analytics
                 WHERE promotion_id = %d",
                $promo->id
            ) );

            $uses = (int) ( $stats->uses ?? 0 );

            // Days since last use
            $days_since_last = null;
            if ( $stats->last_use ) {
                $days_since_last = (int) floor( ( time() - strtotime( $stats->last_use ) ) / 86400 );
            }

            // Days until expiry
            $days_until_expiry = null;
            if ( ! $promo->is_unlimited && $promo->end_date ) {
                $days_until_expiry = (int) ceil( ( strtotime( $promo->end_date ) - time() ) / 86400 );
            }

            // Build context for this promo
            $context = [
                'promo_id'          => $promo->id,
                'promo_name'        => $promo->name,
                'promo_code'        => $promo->promo_code,
                'type'              => $promo->type,
                'discount_type'     => $promo->discount_type,
                'discount_value'    => $promo->discount_value,
                'uses'              => $uses,
                'unique_users'      => (int) ( $stats->unique_users ?? 0 ),
                'total_revenue'     => (float) ( $stats->total_revenue ?? 0 ),
                'avg_order'         => (float) ( $stats->avg_order ?? 0 ),
                'total_discount'    => (float) ( $stats->total_discount ?? 0 ),
                'days_since_last'   => $days_since_last,
                'days_until_expiry' => $days_until_expiry,
            ];

            // Flag: high-performing
            if ( $uses >= 20 ) {
                $insights[] = [
                    'type'     => 'promo_high_performer',
                    'title'    => sprintf( __( '🔥 "%s" is performing well', 'lime-light-promotions' ), $promo->name ),
                    'message'  => sprintf(
                        __( 'This promotion has been used %d times with R%.2f revenue. Consider extending it or creating a similar one for another product category.', 'lime-light-promotions' ),
                        $uses, $stats->total_revenue ?? 0
                    ),
                    'priority' => 'medium',
                    'promo_id' => $promo->id,
                    'data'     => $context,
                ];
            }

            // Flag: stale (active but no use in 5+ days)
            if ( $uses > 0 && $days_since_last !== null && $days_since_last >= 5 ) {
                $insights[] = [
                    'type'     => 'promo_stale',
                    'title'    => sprintf( __( '⚠️ "%s" hasn\'t been used in %d days', 'lime-light-promotions' ), $promo->name, $days_since_last ),
                    'message'  => sprintf(
                        __( 'Last used on %s. Consider sending a reminder email or increasing the discount value to reignite interest.', 'lime-light-promotions' ),
                        date_i18n( get_option( 'date_format' ), strtotime( $stats->last_use ) )
                    ),
                    'priority' => 'high',
                    'promo_id' => $promo->id,
                    'data'     => $context,
                ];
            }

            // Flag: zero uses (never used)
            if ( $uses === 0 ) {
                $insights[] = [
                    'type'     => 'promo_zero_uses',
                    'title'    => sprintf( __( '🚨 "%s" has never been used', 'lime-light-promotions' ), $promo->name ),
                    'message'  => sprintf(
                        __( 'Promotion code "%s" is active but has had zero redemptions. Check that it\'s visible on your site, the code is correct, and customers know about it via email or your homepage.', 'lime-light-promotions' ),
                        strtoupper( $promo->promo_code )
                    ),
                    'priority' => 'high',
                    'promo_id' => $promo->id,
                    'data'     => $context,
                ];
            }

            // Flag: expiring soon (within 3 days) but still active
            if ( $days_until_expiry !== null && $days_until_expiry <= 3 && $days_until_expiry >= 0 ) {
                $insights[] = [
                    'type'     => 'promo_expiring_soon',
                    'title'    => sprintf( __( '⏰ "%s" expires in %d day(s)', 'lime-light-promotions' ), $promo->name, $days_until_expiry ),
                    'message'  => sprintf(
                        __( 'This promotion ends on %s. It has been used %d times. Consider sending a final reminder email to maximise conversions before it expires.', 'lime-light-promotions' ),
                        date_i18n( get_option( 'date_format' ), strtotime( $promo->end_date ) ),
                        $uses
                    ),
                    'priority' => 'high',
                    'promo_id' => $promo->id,
                    'data'     => $context,
                ];
            }

            // Flag: nearing usage limit (within 10% of cap)
            if ( $promo->usage_type === 'limited' && $promo->usage_limit && $uses > 0 ) {
                $pct_used = ( $uses / $promo->usage_limit ) * 100;
                if ( $pct_used >= 80 ) {
                    $insights[] = [
                        'type'     => 'promo_near_limit',
                        'title'    => sprintf( __( '📊 "%s" is %.0f%% used up', 'lime-light-promotions' ), $promo->name, $pct_used ),
                        'message'  => sprintf(
                            __( '%d of %d uses remaining. Consider increasing the usage limit or preparing a follow-up promotion.', 'lime-light-promotions' ),
                            $promo->usage_limit - $uses, $promo->usage_limit
                        ),
                        'priority' => 'medium',
                        'promo_id' => $promo->id,
                        'data'     => $context,
                    ];
                }
            }
        }

        return $insights;
    }

    // ── Site-wide statistical analyses ────────────────────────────────────────

    private function analyse_peak_hours() {
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT HOUR(used_at) AS hour, COUNT(*) AS uses
             FROM {$wpdb->prefix}llp_analytics
             WHERE used_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY hour ORDER BY uses DESC LIMIT 3"
        ) ?: [];
        if ( empty( $rows ) ) return [];

        $peak = $rows[0];
        return [ [
            'type'     => 'peak_hours',
            'title'    => __( '🕐 Peak Promotion Hours', 'lime-light-promotions' ),
            'message'  => sprintf(
                __( 'Most promotions are redeemed around %02d:00. Schedule new promotions to go live at this time for maximum impact.', 'lime-light-promotions' ),
                $peak->hour
            ),
            'data'     => $rows,
            'priority' => 'medium',
        ] ];
    }

    private function analyse_top_roles() {
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT user_role, COUNT(*) AS uses, AVG(order_total) AS avg_order, SUM(discount_amount) AS total_discount
             FROM {$wpdb->prefix}llp_analytics
             WHERE used_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND user_role != ''
             GROUP BY user_role ORDER BY uses DESC LIMIT 5"
        ) ?: [];
        if ( empty( $rows ) ) return [];

        $top      = $rows[0];
        $insights = [ [
            'type'     => 'top_role',
            'title'    => __( '👥 Top Customer Role', 'lime-light-promotions' ),
            'message'  => sprintf(
                __( 'The "%s" role accounts for the most promotion usage (%d uses, avg order R%.2f). Create exclusive promotions for this segment to boost loyalty.', 'lime-light-promotions' ),
                $top->user_role, $top->uses, $top->avg_order
            ),
            'data'     => $rows,
            'priority' => 'high',
        ] ];

        foreach ( $rows as $row ) {
            if ( (float) $row->avg_order > 1500 && (int) $row->uses < 5 ) {
                $insights[] = [
                    'type'     => 'role_opportunity',
                    'title'    => sprintf( __( '💎 High-Value Role Opportunity: %s', 'lime-light-promotions' ), $row->user_role ),
                    'message'  => sprintf(
                        __( 'The "%s" role has a high average order (R%.2f) but only %d promotion uses. A targeted promo could unlock significant revenue from this group.', 'lime-light-promotions' ),
                        $row->user_role, $row->avg_order, $row->uses
                    ),
                    'data'     => $row,
                    'priority' => 'high',
                ];
            }
        }
        return $insights;
    }

    private function analyse_province_opportunity() {
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT province, COUNT(*) AS uses, SUM(order_total) AS revenue
             FROM {$wpdb->prefix}llp_analytics
             WHERE used_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND province != ''
             GROUP BY province ORDER BY uses ASC LIMIT 3"
        ) ?: [];
        if ( empty( $rows ) ) return [];

        $insights  = [];
        $provinces = LLP_Promotion::get_south_african_provinces();
        foreach ( $rows as $row ) {
            $name = $provinces[ $row->province ] ?? $row->province;
            $insights[] = [
                'type'     => 'province_opportunity',
                'title'    => sprintf( __( '📍 Low Engagement: %s', 'lime-light-promotions' ), $name ),
                'message'  => sprintf(
                    __( '%s has only %d promotion redemptions. A province-specific promotion could help grow sales in this region.', 'lime-light-promotions' ),
                    $name, $row->uses
                ),
                'data'     => $row,
                'priority' => 'medium',
            ];
        }
        return $insights;
    }

    private function analyse_underperforming_promos() {
        global $wpdb;
        $promos = $wpdb->get_results(
            "SELECT p.id, p.name, p.promo_code, COALESCE(a.uses, 0) AS actual_uses
             FROM {$wpdb->prefix}llp_promotions p
             LEFT JOIN (
                 SELECT promotion_id, COUNT(*) AS uses FROM {$wpdb->prefix}llp_analytics
                 WHERE used_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY promotion_id
             ) a ON a.promotion_id = p.id
             WHERE p.status = 'active' ORDER BY actual_uses ASC LIMIT 5"
        ) ?: [];

        $insights = [];
        foreach ( $promos as $p ) {
            if ( (int) $p->actual_uses === 0 ) {
                $insights[] = [
                    'type'     => 'underperforming',
                    'title'    => sprintf( __( '📉 Zero Uses: "%s"', 'lime-light-promotions' ), $p->name ),
                    'message'  => sprintf(
                        __( 'Promotion "%s" (%s) has had zero uses in the last 7 days. Send an email blast or add a homepage banner to drive awareness.', 'lime-light-promotions' ),
                        $p->name, strtoupper( $p->promo_code )
                    ),
                    'data'     => $p,
                    'priority' => 'high',
                ];
            }
        }
        return $insights;
    }

    private function analyse_abandoned_cart_trends() {
        global $wpdb;
        $summary = $wpdb->get_row(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN recovered = 1 THEN 1 ELSE 0 END) AS recovered,
                    AVG(cart_total) AS avg_cart
             FROM {$wpdb->prefix}llp_abandoned_carts
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
        );
        if ( ! $summary || ! $summary->total ) return [];

        $recovery_rate = (int) $summary->total > 0
            ? round( ( (int) $summary->recovered / (int) $summary->total ) * 100, 1 )
            : 0;

        $insights = [ [
            'type'     => 'abandoned_carts',
            'title'    => sprintf( __( '🛒 Cart Recovery Rate: %s%%', 'lime-light-promotions' ), $recovery_rate ),
            'message'  => sprintf(
                __( '%d/%d carts recovered (%.1f%%) in the last 30 days. Average abandoned cart value: R%.2f.', 'lime-light-promotions' ),
                $summary->recovered, $summary->total, $recovery_rate, $summary->avg_cart
            ),
            'data'     => $summary,
            'priority' => $recovery_rate < 20 ? 'high' : 'medium',
        ] ];

        if ( $recovery_rate < 20 ) {
            $insights[] = [
                'type'     => 'abandoned_cart_suggestion',
                'title'    => __( '💡 Improve Cart Recovery', 'lime-light-promotions' ),
                'message'  => __( 'Recovery rate below 20%. Try reducing the follow-up email delay (Settings) or increasing the recovery discount percentage.', 'lime-light-promotions' ),
                'priority' => 'high',
            ];
        }
        return $insights;
    }

    private function analyse_first_time_buyers() {
        global $wpdb;
        $count = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT user_email) FROM {$wpdb->prefix}llp_analytics
             WHERE used_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND user_id IS NULL"
        );
        if ( $count < 5 ) return [];
        return [ [
            'type'     => 'guest_buyers',
            'title'    => sprintf( __( '👤 %d Guest Promo Users', 'lime-light-promotions' ), $count ),
            'message'  => sprintf(
                __( '%d unregistered customers used promotions in the last 30 days. A "register to unlock" promotion could convert them into account holders.', 'lime-light-promotions' ),
                $count
            ),
            'priority' => 'medium',
        ] ];
    }

    // ── AI enrichment ─────────────────────────────────────────────────────────

    private function enrich_with_ai( array $insights ) {
        $provider = get_option( 'llp_ai_provider', '' );
        $api_key  = get_option( 'llp_ai_api_key', '' );
        $model    = get_option( 'llp_ai_model', '' );

        if ( ! $provider || ! $api_key || ! $model || empty( $insights ) ) {
            return [];
        }

        // Build a concise summary for the AI
        $summary_lines = [];
        foreach ( $insights as $i ) {
            $summary_lines[] = '• ' . wp_strip_all_tags( $i['title'] ) . ': ' . wp_strip_all_tags( $i['message'] );
        }
        $summary = implode( "\n", $summary_lines );

        $system_prompt = 'You are a senior retail marketing strategist for a South African WooCommerce health and beauty store. You speak plainly, focus on revenue impact, and give specific, immediately actionable advice. Respond in 3 concise bullet points maximum. Use South African context (ZAR currency, SA provinces, local retail habits).';
        $user_prompt   = "Based on these live promotion analytics insights:\n\n{$summary}\n\nGive 2-3 specific, actionable marketing recommendations the store admin can act on today.";

        try {
            switch ( $provider ) {
                case 'openai':
                    return $this->call_openai( $api_key, $model, $system_prompt, $user_prompt );
                case 'anthropic':
                    return $this->call_anthropic( $api_key, $model, $system_prompt, $user_prompt );
                case 'gemini':
                    return $this->call_gemini( $api_key, $model, $system_prompt, $user_prompt );
                default:
                    LLP_Logger::warning( 'Unknown AI provider', [ 'provider' => $provider ] );
                    return [];
            }
        } catch ( Exception $e ) {
            LLP_Logger::error( 'AI enrichment failed', [ 'error' => $e->getMessage(), 'provider' => $provider ] );
            return [];
        }
    }

    private function call_openai( $api_key, $model, $system_prompt, $user_prompt ) {
        $response = wp_remote_post( 'https://api.openai.com/v1/chat/completions', [
            'timeout' => 30,
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ],
            'body' => wp_json_encode( [
                'model'      => $model,
                'messages'   => [
                    [ 'role' => 'system', 'content' => $system_prompt ],
                    [ 'role' => 'user',   'content' => $user_prompt ],
                ],
                'max_tokens' => 500,
                'temperature'=> 0.7,
            ] ),
        ] );

        if ( is_wp_error( $response ) ) {
            throw new Exception( $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( isset( $body['error'] ) ) {
            throw new Exception( $body['error']['message'] ?? 'OpenAI error' );
        }

        $text = $body['choices'][0]['message']['content'] ?? '';
        return $text ? $this->wrap_ai_insight( $text, 'OpenAI ' . $model ) : [];
    }

    private function call_anthropic( $api_key, $model, $system_prompt, $user_prompt ) {
        $response = wp_remote_post( 'https://api.anthropic.com/v1/messages', [
            'timeout' => 30,
            'headers' => [
                'x-api-key'         => $api_key,
                'anthropic-version' => '2023-06-01',
                'Content-Type'      => 'application/json',
            ],
            'body' => wp_json_encode( [
                'model'      => $model,
                'max_tokens' => 500,
                'system'     => $system_prompt,
                'messages'   => [ [ 'role' => 'user', 'content' => $user_prompt ] ],
            ] ),
        ] );

        if ( is_wp_error( $response ) ) {
            throw new Exception( $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( isset( $body['error'] ) ) {
            throw new Exception( $body['error']['message'] ?? 'Anthropic error' );
        }

        $text = $body['content'][0]['text'] ?? '';
        return $text ? $this->wrap_ai_insight( $text, 'Claude ' . $model ) : [];
    }

    private function call_gemini( $api_key, $model, $system_prompt, $user_prompt ) {
        $url      = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$api_key}";
        $response = wp_remote_post( $url, [
            'timeout' => 30,
            'headers' => [ 'Content-Type' => 'application/json' ],
            'body'    => wp_json_encode( [
                'contents' => [
                    [
                        'parts' => [ [ 'text' => $system_prompt . "\n\n" . $user_prompt ] ],
                        'role'  => 'user',
                    ],
                ],
                'generationConfig' => [ 'maxOutputTokens' => 500, 'temperature' => 0.7 ],
            ] ),
        ] );

        if ( is_wp_error( $response ) ) {
            throw new Exception( $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( isset( $body['error'] ) ) {
            throw new Exception( $body['error']['message'] ?? 'Gemini error' );
        }

        $text = $body['candidates'][0]['content']['parts'][0]['text'] ?? '';
        return $text ? $this->wrap_ai_insight( $text, 'Gemini ' . $model ) : [];
    }

    private function wrap_ai_insight( $text, $model_label ) {
        return [ [
            'type'     => 'ai_recommendation',
            'title'    => '🤖 AI Recommendations (' . esc_html( $model_label ) . ')',
            'message'  => nl2br( esc_html( trim( $text ) ) ),
            'priority' => 'high',
        ] ];
    }

    // ── Single-promo on-demand insight (AJAX) ─────────────────────────────────

    public function ajax_promo_insight() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error( [ 'message' => 'Forbidden' ] );

        $promo_id = isset( $_POST['promo_id'] ) ? (int) $_POST['promo_id'] : 0;
        if ( ! $promo_id ) wp_send_json_error( [ 'message' => 'Missing promo_id' ] );

        $provider = get_option( 'llp_ai_provider', '' );
        $api_key  = get_option( 'llp_ai_api_key', '' );
        $model    = get_option( 'llp_ai_model', '' );

        if ( ! $provider || ! $api_key || ! $model ) {
            wp_send_json_error( [ 'message' => 'AI provider not configured. Go to Settings → AI Recommendations.' ] );
        }

        global $wpdb;
        $pm    = LLP_Promotion::get_instance();
        $promo = $pm->get( $promo_id );
        if ( ! $promo ) wp_send_json_error( [ 'message' => 'Promotion not found.' ] );

        $stats = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) AS uses,
                    COUNT(DISTINCT user_email) AS unique_users,
                    SUM(discount_amount) AS total_discount,
                    SUM(order_total) AS total_revenue,
                    AVG(order_total) AS avg_order,
                    MAX(used_at) AS last_use
             FROM {$wpdb->prefix}llp_analytics WHERE promotion_id = %d",
            $promo_id
        ) );

        $roles_used = $wpdb->get_results( $wpdb->prepare(
            "SELECT user_role, COUNT(*) AS uses FROM {$wpdb->prefix}llp_analytics
             WHERE promotion_id = %d GROUP BY user_role ORDER BY uses DESC LIMIT 5",
            $promo_id
        ) ) ?: [];

        $provinces_used = $wpdb->get_results( $wpdb->prepare(
            "SELECT province, COUNT(*) AS uses FROM {$wpdb->prefix}llp_analytics
             WHERE promotion_id = %d GROUP BY province ORDER BY uses DESC LIMIT 5",
            $promo_id
        ) ) ?: [];

        $provinces_map = LLP_Promotion::get_south_african_provinces();
        $prov_str = implode( ', ', array_map(
            fn($r) => ( $provinces_map[ $r->province ] ?? $r->province ) . " ({$r->uses})",
            $provinces_used
        ) );
        $roles_str = implode( ', ', array_map( fn($r) => "{$r->user_role} ({$r->uses})", $roles_used ) );

        $context = sprintf(
            'Promotion: "%s" | Code: %s | Type: %s | Discount: %s%s | Uses: %d | Unique users: %d | Revenue: R%.2f | Avg order: R%.2f | Top roles: %s | Top provinces: %s',
            $promo->name,
            strtoupper( $promo->promo_code ),
            $promo->type,
            $promo->discount_type === 'percentage' ? $promo->discount_value . '%%' : 'R' . $promo->discount_value,
            $promo->discount_after_amount > 0 ? ' (after R' . $promo->discount_after_amount . ')' : '',
            (int) ( $stats->uses ?? 0 ),
            (int) ( $stats->unique_users ?? 0 ),
            (float) ( $stats->total_revenue ?? 0 ),
            (float) ( $stats->avg_order ?? 0 ),
            $roles_str ?: 'no data',
            $prov_str ?: 'no data'
        );

        $system_prompt = 'You are a senior retail marketing strategist for a South African WooCommerce health and beauty store. Give specific, immediately actionable advice. Be concise and direct. Use South African context.';
        $user_prompt   = "Analyse this specific promotion and give 3 actionable recommendations to improve its performance:\n\n{$context}";

        try {
            $insights = [];
            switch ( $provider ) {
                case 'openai':    $insights = $this->call_openai( $api_key, $model, $system_prompt, $user_prompt );    break;
                case 'anthropic': $insights = $this->call_anthropic( $api_key, $model, $system_prompt, $user_prompt ); break;
                case 'gemini':    $insights = $this->call_gemini( $api_key, $model, $system_prompt, $user_prompt );    break;
            }
            wp_send_json_success( [ 'insight' => $insights[0] ?? null ] );
        } catch ( Exception $e ) {
            LLP_Logger::error( 'Per-promo AI insight failed', [ 'error' => $e->getMessage() ] );
            wp_send_json_error( [ 'message' => 'AI request failed: ' . $e->getMessage() ] );
        }
    }

    // ── AJAX ──────────────────────────────────────────────────────────────────

    public function ajax_get() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'Forbidden' );
        wp_send_json_success( get_option( 'llp_recommendations', [] ) );
    }

    public function ajax_refresh() {
        check_ajax_referer( 'llp_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'Forbidden' );
        $result = $this->generate();
        wp_send_json_success( $result );
    }

    public static function get_stored() {
        return get_option( 'llp_recommendations', [] );
    }

    public static function get_providers() {
        return self::PROVIDERS;
    }
}
