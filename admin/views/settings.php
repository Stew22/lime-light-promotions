<?php defined( 'ABSPATH' ) || exit;
$providers      = LLP_Recommendations::get_providers();
$saved_provider = get_option( 'llp_ai_provider', '' );
$saved_model    = get_option( 'llp_ai_model', '' );
$saved_key      = get_option( 'llp_ai_api_key', '' );
?>
<div class="llp-wrap">
    <?php LLP_Admin::get_header( __( 'Settings', 'lime-light-promotions' ) ); ?>

    <form id="llp-settings-form" class="llp-settings-form">
        <?php wp_nonce_field( 'llp_nonce', '_llp_nonce' ); ?>

        <div class="llp-row">
            <!-- Abandoned Cart Settings -->
            <div class="llp-card llp-col-6">
                <div class="llp-card__header"><h3>🛒 <?php esc_html_e('Abandoned Cart Settings', 'lime-light-promotions'); ?></h3></div>
                <div class="llp-card__body">
                    <div class="llp-form-group">
                        <label for="s-ac-days"><?php esc_html_e('Days before 1st abandoned cart email', 'lime-light-promotions'); ?></label>
                        <input type="number" id="s-ac-days" name="abandoned_cart_days" class="llp-input" min="1" value="<?php echo esc_attr(get_option('llp_abandoned_cart_days', 3)); ?>">
                    </div>
                    <div class="llp-form-group">
                        <label for="s-ac-followup"><?php esc_html_e('Days before follow-up email (with promo offer)', 'lime-light-promotions'); ?></label>
                        <input type="number" id="s-ac-followup" name="abandoned_cart_followup_days" class="llp-input" min="1" value="<?php echo esc_attr(get_option('llp_abandoned_cart_followup_days', 7)); ?>">
                    </div>
                    <div class="llp-form-group">
                        <label for="s-ac-min"><?php esc_html_e('Minimum cart value to offer recovery promo (R)', 'lime-light-promotions'); ?></label>
                        <input type="number" id="s-ac-min" name="abandoned_cart_promo_min" class="llp-input" min="0" step="0.01" value="<?php echo esc_attr(get_option('llp_abandoned_cart_promo_min', 1000)); ?>">
                    </div>
                    <div class="llp-form-group">
                        <label for="s-ac-pct"><?php esc_html_e('Recovery promo discount percentage (%)', 'lime-light-promotions'); ?></label>
                        <input type="number" id="s-ac-pct" name="abandoned_cart_promo_pct" class="llp-input" min="1" max="100" value="<?php echo esc_attr(get_option('llp_abandoned_cart_promo_pct', 5)); ?>">
                    </div>
                    <div class="llp-form-group">
                        <label for="s-ac-cooldown"><?php esc_html_e('Customer notification cooldown (days)', 'lime-light-promotions'); ?></label>
                        <input type="number" id="s-ac-cooldown" name="abandoned_cart_cooldown_days" class="llp-input" min="1" value="<?php echo esc_attr(get_option('llp_abandoned_cart_cooldown_days', 180)); ?>">
                        <p class="llp-field-help"><?php esc_html_e('A customer will not be emailed more than once within this many days.', 'lime-light-promotions'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Email Settings -->
            <div class="llp-card llp-col-6">
                <div class="llp-card__header"><h3>✉ <?php esc_html_e('Email Settings', 'lime-light-promotions'); ?></h3></div>
                <div class="llp-card__body">
                    <?php $emails_disabled = (bool) get_option('llp_disable_promo_emails', 0); ?>
                    <div class="llp-form-group" style="background:<?php echo $emails_disabled ? '#fef2f2' : '#f0fdf4'; ?>;border:1px solid <?php echo $emails_disabled ? '#fca5a5' : '#86efac'; ?>;border-radius:8px;padding:14px;">
                        <label class="llp-checkbox-label" style="font-weight:600;gap:10px;">
                            <input type="checkbox" name="disable_promo_emails" value="1" <?php checked($emails_disabled, true); ?> id="s-disable-emails"
                                onchange="this.closest('.llp-form-group').style.background=this.checked?'#fef2f2':'#f0fdf4';this.closest('.llp-form-group').style.borderColor=this.checked?'#fca5a5':'#86efac';">
                            <?php esc_html_e('Disable all promotion emails to customers', 'lime-light-promotions'); ?>
                        </label>
                        <p class="llp-field-help" style="margin:6px 0 0;">
                            <?php esc_html_e('When enabled, no promotion-related emails (new promotion, ending soon, abandoned cart) will be sent to any customer. Uncheck to resume sending.', 'lime-light-promotions'); ?>
                        </p>
                    </div>
                    <div class="llp-form-group">
                        <label for="s-email-name"><?php esc_html_e('From Name', 'lime-light-promotions'); ?></label>
                        <input type="text" id="s-email-name" name="email_from_name" class="llp-input" value="<?php echo esc_attr(get_option('llp_email_from_name', get_bloginfo('name'))); ?>">
                    </div>
                    <div class="llp-form-group">
                        <label for="s-email-addr"><?php esc_html_e('From Email Address', 'lime-light-promotions'); ?></label>
                        <input type="email" id="s-email-addr" name="email_from_address" class="llp-input" value="<?php echo esc_attr(get_option('llp_email_from_address', get_option('admin_email'))); ?>">
                    </div>
                    <div class="llp-form-group">
                        <label for="s-ending-days"><?php esc_html_e('Days before end to send "Ending Soon" email', 'lime-light-promotions'); ?></label>
                        <input type="number" id="s-ending-days" name="promo_ending_days_before" class="llp-input" min="1" value="<?php echo esc_attr(get_option('llp_promo_ending_days_before', 3)); ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- Email Frequency & Schedule — full width -->
        <div class="llp-card">
            <div class="llp-card__header">
                <h3>📅 <?php esc_html_e('Email Frequency & Schedule (per Role)', 'lime-light-promotions'); ?></h3>
            </div>
            <div class="llp-card__body">
                <p style="color:#4b5563;margin:0 0 16px;font-size:13px;">
                    <?php esc_html_e('Control how often each customer role receives promotion emails. "Immediate" sends as soon as a promo goes live. "Weekly Digest" batches all unsent promos into one email on the chosen day. "Disabled" suppresses that email type entirely for the role.', 'lime-light-promotions'); ?>
                </p>

                <?php
                $role_schedule = json_decode( get_option( 'llp_email_role_schedule', '{}' ), true ) ?: [];
                $all_roles = $GLOBALS['wp_roles']->roles;
                $days = [
                    0 => __('Sunday',    'lime-light-promotions'),
                    1 => __('Monday',    'lime-light-promotions'),
                    2 => __('Tuesday',   'lime-light-promotions'),
                    3 => __('Wednesday', 'lime-light-promotions'),
                    4 => __('Thursday',  'lime-light-promotions'),
                    5 => __('Friday',    'lime-light-promotions'),
                    6 => __('Saturday',  'lime-light-promotions'),
                ];
                ?>

                <!-- Table header -->
                <div style="display:grid;grid-template-columns:180px 1fr 220px 160px;gap:0;font-weight:600;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:#6b7280;padding:0 12px 8px;border-bottom:2px solid #e5e7eb;margin-bottom:4px;">
                    <span><?php esc_html_e('Role', 'lime-light-promotions'); ?></span>
                    <span><?php esc_html_e('New Promotion Email', 'lime-light-promotions'); ?></span>
                    <span><?php esc_html_e('Digest Day (weekly / bi-weekly)', 'lime-light-promotions'); ?></span>
                    <span><?php esc_html_e('Ending Soon Email', 'lime-light-promotions'); ?></span>
                </div>

                <?php foreach ( $all_roles as $slug => $role_data ) :
                    if ( $slug === 'administrator' ) continue; // admins handled separately
                    $rs       = $role_schedule[ $slug ] ?? [];
                    $new_mode = $rs['new_promo']    ?? 'immediate';
                    $end_mode = $rs['ending_soon']  ?? 'immediate';
                    $wk_day   = (int) ( $rs['weekly_day'] ?? 1 );
                    $row_id   = 'role-' . esc_attr( $slug );
                ?>
                <div class="llp-email-schedule-row" style="display:grid;grid-template-columns:180px 1fr 220px 160px;gap:0;align-items:center;padding:10px 12px;border-bottom:1px solid #f3f4f6;">
                    <span style="font-weight:600;font-size:13px;">
                        <?php echo esc_html( $role_data['name'] ); ?>
                    </span>

                    <!-- New Promo mode -->
                    <div>
                        <select name="role_schedule[<?php echo esc_attr($slug); ?>][new_promo]"
                                class="llp-select llp-schedule-new-promo"
                                data-role="<?php echo esc_attr($slug); ?>"
                                style="max-width:200px;">
                            <option value="immediate"       <?php selected($new_mode, 'immediate'); ?>><?php esc_html_e('Immediate',       'lime-light-promotions'); ?></option>
                            <option value="weekly_digest"   <?php selected($new_mode, 'weekly_digest'); ?>><?php esc_html_e('Weekly Digest',   'lime-light-promotions'); ?></option>
                            <option value="biweekly_digest" <?php selected($new_mode, 'biweekly_digest'); ?>><?php esc_html_e('Bi-Weekly Digest', 'lime-light-promotions'); ?></option>
                            <option value="monthly_digest"  <?php selected($new_mode, 'monthly_digest'); ?>><?php esc_html_e('Monthly (1st)',    'lime-light-promotions'); ?></option>
                            <option value="disabled"        <?php selected($new_mode, 'disabled'); ?>><?php esc_html_e('Disabled',        'lime-light-promotions'); ?></option>
                        </select>
                    </div>

                    <!-- Weekly day picker (visible only when weekly_digest) -->
                    <div class="llp-weekly-day-wrap-<?php echo esc_attr($slug); ?>"
                         style="<?php echo $new_mode === 'weekly_digest' ? '' : 'opacity:.35;pointer-events:none;'; ?>">
                        <select name="role_schedule[<?php echo esc_attr($slug); ?>][weekly_day]"
                                class="llp-select"
                                style="max-width:160px;">
                            <?php foreach ( $days as $num => $label ) : ?>
                            <option value="<?php echo $num; ?>" <?php selected($wk_day, $num); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Ending soon mode -->
                    <div>
                        <select name="role_schedule[<?php echo esc_attr($slug); ?>][ending_soon]"
                                class="llp-select"
                                style="max-width:160px;">
                            <option value="immediate" <?php selected($end_mode, 'immediate'); ?>><?php esc_html_e('Immediate', 'lime-light-promotions'); ?></option>
                            <option value="disabled"  <?php selected($end_mode, 'disabled'); ?>><?php esc_html_e('Disabled',  'lime-light-promotions'); ?></option>
                        </select>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Weekly digest queue status -->
                <?php
                $queue = get_option( 'llp_weekly_digest_queue', [] );
                $total_queued = array_sum( array_map( 'count', $queue ) );
                if ( $total_queued > 0 ) : ?>
                <div style="margin-top:14px;padding:10px 14px;background:#fffbeb;border:1px solid #fcd34d;border-radius:6px;font-size:13px;">
                    ⏳ <?php printf(
                        esc_html( _n(
                            '%d promotion is queued for weekly digest delivery.',
                            '%d promotions are queued for weekly digest delivery.',
                            $total_queued,
                            'lime-light-promotions'
                        ) ),
                        $total_queued
                    ); ?>
                    <?php foreach ( $queue as $qrole => $ids ) : ?>
                        <span style="margin-left:8px;background:#fef3c7;padding:2px 8px;border-radius:4px;font-weight:600;">
                            <?php echo esc_html( $GLOBALS['wp_roles']->roles[ $qrole ]['name'] ?? $qrole ); ?>: <?php echo count( $ids ); ?>
                        </span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- AI Recommendations - full width -->
        <div class="llp-card">
            <div class="llp-card__header">
                <h3>🤖 <?php esc_html_e('AI Recommendations Agent', 'lime-light-promotions'); ?></h3>
                <span class="llp-badge llp-badge--purple"><?php esc_html_e('Optional', 'lime-light-promotions'); ?></span>
            </div>
            <div class="llp-card__body">
                <p style="color:#4b5563;margin:0 0 20px;">
                    <?php esc_html_e('Connect an AI provider to enrich your recommendations with intelligent, context-aware insights based on your live promotions. Leave blank to use only the built-in statistical engine.', 'lime-light-promotions'); ?>
                </p>

                <div class="llp-form-row">
                    <!-- Provider -->
                    <div class="llp-form-group llp-col-4">
                        <label for="s-ai-provider"><?php esc_html_e('AI Provider', 'lime-light-promotions'); ?></label>
                        <select id="s-ai-provider" name="ai_provider" class="llp-select llp-select--full">
                            <option value=""><?php esc_html_e('— None (disable AI) —', 'lime-light-promotions'); ?></option>
                            <?php foreach ($providers as $key => $info) : ?>
                                <option value="<?php echo esc_attr($key); ?>" <?php selected($saved_provider, $key); ?>>
                                    <?php echo esc_html($info['label']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Model (dynamically updated via JS) -->
                    <div class="llp-form-group llp-col-4">
                        <label for="s-ai-model"><?php esc_html_e('Model', 'lime-light-promotions'); ?></label>
                        <select id="s-ai-model" name="ai_model" class="llp-select llp-select--full">
                            <option value=""><?php esc_html_e('— Select a provider first —', 'lime-light-promotions'); ?></option>
                            <?php
                            // Pre-populate for the saved provider
                            if ($saved_provider && isset($providers[$saved_provider])) :
                                foreach ($providers[$saved_provider]['models'] as $mkey => $mlabel) :
                            ?>
                                <option value="<?php echo esc_attr($mkey); ?>" <?php selected($saved_model, $mkey); ?>>
                                    <?php echo esc_html($mlabel); ?>
                                </option>
                            <?php endforeach; endif; ?>
                        </select>
                    </div>

                    <!-- API Key -->
                    <div class="llp-form-group llp-col-4">
                        <label for="s-ai-key"><?php esc_html_e('API Key', 'lime-light-promotions'); ?></label>
                        <div class="llp-input-group">
                            <input type="password" id="s-ai-key" name="ai_api_key" class="llp-input" value="<?php echo esc_attr($saved_key); ?>" placeholder="sk-… / sk-ant-… / AIzaSy…">
                            <button type="button" class="llp-btn llp-btn--secondary" id="llp-test-ai">
                                🔌 <?php esc_html_e('Test', 'lime-light-promotions'); ?>
                            </button>
                        </div>
                        <p class="llp-field-help" id="llp-ai-key-help">
                            <?php if ($saved_provider === 'openai') : ?>
                                Get your key at <a href="https://platform.openai.com/api-keys" target="_blank">platform.openai.com</a>
                            <?php elseif ($saved_provider === 'anthropic') : ?>
                                Get your key at <a href="https://console.anthropic.com" target="_blank">console.anthropic.com</a>
                            <?php elseif ($saved_provider === 'gemini') : ?>
                                Get your key at <a href="https://aistudio.google.com/app/apikey" target="_blank">aistudio.google.com</a>
                            <?php else : ?>
                                Select a provider to see where to get your API key.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <div id="llp-ai-test-result" style="display:none;margin-top:10px;"></div>

                <!-- Provider key links (hidden, used by JS) -->
                <div id="llp-provider-meta" style="display:none;"
                     data-providers='<?php echo esc_attr(wp_json_encode(array_map(fn($p) => [
                         "label"  => $p["label"],
                         "models" => $p["models"],
                     ], $providers))); ?>'
                     data-key-links='<?php echo esc_attr(wp_json_encode([
                         "openai"    => "https://platform.openai.com/api-keys",
                         "anthropic" => "https://console.anthropic.com",
                         "gemini"    => "https://aistudio.google.com/app/apikey",
                     ])); ?>'>
                </div>
            </div>
        </div>

        <!-- Sage Warehouses - full width -->
        <div class="llp-card">
            <div class="llp-card__header">
                <h3>🏭 <?php esc_html_e('Sage Warehouses / Stock Locations', 'lime-light-promotions'); ?></h3>
            </div>
            <div class="llp-card__body">
                <p style="color:#4b5563;margin:0 0 16px;font-size:13px;">
                    <?php esc_html_e('Define the Sage warehouse locations available for promotion restrictions. These appear as a dropdown when creating promotions. Format: Location Code and Display Name.', 'lime-light-promotions'); ?>
                </p>
                <div id="llp-warehouse-rows">
                    <?php
                    $warehouses = json_decode( get_option( 'llp_warehouses', '[]' ), true ) ?: [];
                    foreach ( $warehouses as $wh ) : ?>
                    <div class="llp-tier-row" style="margin-bottom:8px;">
                        <div class="llp-tier-row__fields">
                            <div class="llp-form-group">
                                <label><?php esc_html_e('Location Code', 'lime-light-promotions'); ?></label>
                                <input type="text" name="warehouses[][code]" class="llp-input" value="<?php echo esc_attr($wh['code']); ?>" placeholder="e.g. Location40">
                            </div>
                            <div class="llp-form-group" style="flex:2;">
                                <label><?php esc_html_e('Display Name', 'lime-light-promotions'); ?></label>
                                <input type="text" name="warehouses[][name]" class="llp-input" value="<?php echo esc_attr($wh['name']); ?>" placeholder="e.g. Johannesburg Warehouse">
                            </div>
                            <button type="button" class="llp-btn llp-btn--sm llp-btn--danger llp-wh-remove" title="Remove">✕</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm" id="llp-add-warehouse" style="margin-top:4px;">+ <?php esc_html_e('Add Warehouse', 'lime-light-promotions'); ?></button>
                <input type="hidden" name="warehouses_json" id="llp-warehouses-json" value="">
            </div>
        </div>

        <!-- Sage Codes - full width -->
        <div class="llp-card">
            <div class="llp-card__header">
                <h3>📋 <?php esc_html_e('Sage Codes', 'lime-light-promotions'); ?></h3>
            </div>
            <div class="llp-card__body">
                <p style="color:#4b5563;margin:0 0 16px;font-size:13px;">
                    <?php esc_html_e('Define the Sage codes available for promotions. When a promotion is applied the selected code is stamped on the order for Sage integration.', 'lime-light-promotions'); ?>
                </p>
                <div id="llp-sagecode-rows">
                    <?php
                    $sage_codes = json_decode( get_option( 'llp_sage_codes', '[]' ), true ) ?: [];
                    foreach ( $sage_codes as $sc ) : ?>
                    <div class="llp-tier-row" style="margin-bottom:8px;">
                        <div class="llp-tier-row__fields">
                            <div class="llp-form-group">
                                <label><?php esc_html_e('Sage Code', 'lime-light-promotions'); ?></label>
                                <input type="text" class="llp-input" value="<?php echo esc_attr($sc['code']); ?>" placeholder="e.g. SC001">
                            </div>
                            <div class="llp-form-group" style="flex:2;">
                                <label><?php esc_html_e('Description', 'lime-light-promotions'); ?></label>
                                <input type="text" class="llp-input" value="<?php echo esc_attr($sc['description']); ?>" placeholder="e.g. Trade Promotion 2025">
                            </div>
                            <button type="button" class="llp-btn llp-btn--sm llp-btn--danger llp-sc-remove" title="Remove">✕</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm" id="llp-add-sagecode" style="margin-top:4px;">+ <?php esc_html_e('Add Sage Code', 'lime-light-promotions'); ?></button>
                <input type="hidden" name="sage_codes_json" id="llp-sagecodes-json" value="">
            </div>
        </div>

        <div class="llp-row">
            <!-- Log Settings -->
            <div class="llp-card llp-col-6">
                <div class="llp-card__header"><h3>📋 <?php esc_html_e('Log Settings', 'lime-light-promotions'); ?></h3></div>
                <div class="llp-card__body">
                    <div class="llp-form-group">
                        <label for="s-log-days"><?php esc_html_e('Log retention (days)', 'lime-light-promotions'); ?></label>
                        <input type="number" id="s-log-days" name="log_retention_days" class="llp-input" min="1" value="<?php echo esc_attr(get_option('llp_log_retention_days', 30)); ?>">
                        <p class="llp-field-help"><?php esc_html_e('Log entries older than this will be automatically deleted.', 'lime-light-promotions'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Storefront Display -->
            <div class="llp-card llp-col-6">
                <div class="llp-card__header"><h3>🏷️ <?php esc_html_e('Storefront Display', 'lime-light-promotions'); ?></h3></div>
                <div class="llp-card__body">
                    <div class="llp-form-group">
                        <label class="llp-toggle-label" style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                            <input type="checkbox" id="llp-promo-tag-enabled" name="loop_promo_tag_enabled" value="1" <?php checked( 1, get_option( 'llp_loop_promo_tag_enabled', 1 ) ); ?>>
                            <span>
                                <strong><?php esc_html_e('Show promotion badge on product grid', 'lime-light-promotions'); ?></strong><br>
                                <small style="color:#6b7280;"><?php esc_html_e('Displays a "Buy 3 Get 1 Free", "20% Off" etc. tag on product cards in shop/category pages, styled to match your theme.', 'lime-light-promotions'); ?></small>
                            </span>
                        </label>
                    </div>
                    <div class="llp-form-group" id="llp-promo-tag-position-wrap" style="margin-top:12px;padding-top:12px;border-top:1px solid #f3f4f6;<?php echo get_option( 'llp_loop_promo_tag_enabled', 1 ) ? '' : 'display:none;'; ?>">
                        <label style="display:block;font-weight:600;margin-bottom:8px;font-size:13px;"><?php esc_html_e('Badge position', 'lime-light-promotions'); ?></label>
                        <?php $pos = get_option( 'llp_loop_promo_tag_position', 'below_title' ); ?>
                        <label style="display:flex;align-items:flex-start;gap:8px;margin-bottom:8px;cursor:pointer;">
                            <input type="radio" name="loop_promo_tag_position" value="below_title" <?php checked( $pos, 'below_title' ); ?> style="margin-top:3px;">
                            <span>
                                <strong><?php esc_html_e('Below title', 'lime-light-promotions'); ?></strong><br>
                                <small style="color:#6b7280;"><?php esc_html_e('Badge appears between the product title and price — always visible, works in every theme.', 'lime-light-promotions'); ?></small>
                            </span>
                        </label>
                        <label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;">
                            <input type="radio" name="loop_promo_tag_position" value="on_image" id="llp-pos-on-image" <?php checked( $pos, 'on_image' ); ?> style="margin-top:3px;">
                            <span>
                                <strong><?php esc_html_e('On image', 'lime-light-promotions'); ?></strong><br>
                                <small style="color:#6b7280;"><?php esc_html_e('Badge overlays the product image, similar to the "Sale" or "New" badge in WoodMart.', 'lime-light-promotions'); ?></small>
                            </span>
                        </label>

                        <?php
                        $corner = get_option( 'llp_loop_promo_tag_corner', 'top-left' );
                        $corners = [
                            'top-left'     => __( 'Top left', 'lime-light-promotions' ),
                            'top-right'    => __( 'Top right', 'lime-light-promotions' ),
                            'bottom-left'  => __( 'Bottom left', 'lime-light-promotions' ),
                            'bottom-right' => __( 'Bottom right', 'lime-light-promotions' ),
                        ];
                        ?>
                        <div id="llp-promo-tag-corner-wrap" style="margin-top:12px;padding:12px;background:#f9fafb;border-radius:6px;<?php echo $pos === 'on_image' ? '' : 'display:none;'; ?>">
                            <label style="display:block;font-weight:600;margin-bottom:10px;font-size:12px;color:#374151;"><?php esc_html_e('Corner', 'lime-light-promotions'); ?></label>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
                                <?php foreach ( $corners as $val => $label ) : ?>
                                <label style="display:flex;align-items:center;gap:6px;padding:7px 10px;background:#fff;border:2px solid <?php echo $corner === $val ? '#6366f1' : '#e5e7eb'; ?>;border-radius:6px;cursor:pointer;font-size:13px;" class="llp-corner-label">
                                    <input type="radio" name="loop_promo_tag_corner" value="<?php echo esc_attr( $val ); ?>" <?php checked( $corner, $val ); ?> style="margin:0;">
                                    <?php echo esc_html( $label ); ?>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <?php
                        $saved_color     = get_option( 'llp_loop_promo_tag_color', '' );
                        $use_custom      = $saved_color !== '';
                        $preview_color   = $use_custom ? $saved_color : '#6366f1';
                        ?>
                        <div style="margin-top:12px;padding:12px;background:#f9fafb;border-radius:6px;">
                            <label style="display:block;font-weight:600;margin-bottom:10px;font-size:12px;color:#374151;"><?php esc_html_e('Badge colour', 'lime-light-promotions'); ?></label>

                            <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;cursor:pointer;">
                                <input type="checkbox" id="llp-promo-tag-custom-color" <?php checked( $use_custom ); ?>>
                                <span style="font-size:13px;"><?php esc_html_e('Use a custom colour (overrides per-type colours)', 'lime-light-promotions'); ?></span>
                            </label>

                            <div id="llp-promo-tag-color-picker" style="display:flex;align-items:center;gap:12px;<?php echo $use_custom ? '' : 'display:none!important;'; ?>">
                                <input type="color" id="llp-promo-tag-color-input" name="loop_promo_tag_color"
                                    value="<?php echo esc_attr( $preview_color ); ?>"
                                    style="width:48px;height:36px;padding:2px;border:1px solid #d1d5db;border-radius:6px;cursor:pointer;">
                                <span id="llp-promo-tag-color-hex" style="font-size:13px;font-family:monospace;color:#374151;"><?php echo esc_html( strtoupper( $preview_color ) ); ?></span>
                                <span id="llp-promo-tag-color-preview" style="display:inline-flex;align-items:center;padding:4px 12px;border-radius:4px;font-size:11px;font-weight:700;color:#fff;letter-spacing:.4px;text-transform:uppercase;background:<?php echo esc_attr( $preview_color ); ?>;">
                                    <?php esc_html_e('Preview', 'lime-light-promotions'); ?>
                                </span>
                                <button type="button" id="llp-promo-tag-color-reset" class="llp-btn llp-btn--sm llp-btn--secondary" title="<?php esc_attr_e('Reset to type colours', 'lime-light-promotions'); ?>">
                                    <?php esc_html_e('Reset', 'lime-light-promotions'); ?>
                                </button>
                            </div>

                            <!-- Hidden field sent when custom colour is disabled -->
                            <input type="hidden" name="loop_promo_tag_color_enabled" id="llp-promo-tag-color-enabled" value="<?php echo $use_custom ? '1' : '0'; ?>">
                        </div>
                    </div>
                    <div class="llp-form-group" style="margin-top:16px;padding-top:16px;border-top:1px solid #f3f4f6;">
                        <label class="llp-toggle-label" style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                            <input type="checkbox" name="wizard_hints" value="1" <?php checked( 1, get_option( 'llp_wizard_hints', 1 ) ); ?>>
                            <span>
                                <strong><?php esc_html_e('Show wizard tutorial hints', 'lime-light-promotions'); ?></strong><br>
                                <small style="color:#6b7280;"><?php esc_html_e('Displays contextual tips and real-world examples in the promotion builder wizard for each type and step. Disable once your team is familiar with the system.', 'lime-light-promotions'); ?></small>
                            </span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="llp-card">
            <div class="llp-card__body">
                <div class="llp-form-row llp-align-center">
                    <span class="llp-save-status" id="llp-settings-status"></span>
                    <button type="submit" class="llp-btn llp-btn--primary llp-btn--lg">
                        💾 <?php esc_html_e('Save Settings', 'lime-light-promotions'); ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const meta        = document.getElementById('llp-provider-meta');
    const providers   = JSON.parse(meta.dataset.providers);
    const keyLinks    = JSON.parse(meta.dataset.keyLinks);
    const provSelect  = document.getElementById('s-ai-provider');
    const modelSelect = document.getElementById('s-ai-model');
    const keyHelp     = document.getElementById('llp-ai-key-help');

    function updateModels(provider, selectedModel) {
        modelSelect.innerHTML = '';
        if (!provider || !providers[provider]) {
            modelSelect.innerHTML = '<option value="">— Select a provider first —</option>';
            keyHelp.innerHTML = 'Select a provider to see where to get your API key.';
            return;
        }
        const models = providers[provider].models;
        Object.entries(models).forEach(([key, label]) => {
            const opt = document.createElement('option');
            opt.value = key;
            opt.textContent = label;
            if (key === selectedModel) opt.selected = true;
            modelSelect.appendChild(opt);
        });
        const link = keyLinks[provider] || '#';
        const name = providers[provider].label;
        keyHelp.innerHTML = `Get your key at <a href="${link}" target="_blank">${name} Dashboard →</a>`;
    }

    provSelect.addEventListener('change', function() {
        updateModels(this.value, '');
    });

    // Test connection
    document.getElementById('llp-test-ai').addEventListener('click', function() {
        const provider = provSelect.value;
        const model    = modelSelect.value;
        const apiKey   = document.getElementById('s-ai-key').value;
        const result   = document.getElementById('llp-ai-test-result');

        if (!provider || !model || !apiKey) {
            result.style.display = 'block';
            result.innerHTML = '<div class="llp-insight llp-insight--medium"><p>Please select a provider, model, and enter an API key first.</p></div>';
            return;
        }

        this.textContent = 'Testing…';
        this.disabled = true;
        const btn = this;

        jQuery.post(LLP.ajaxUrl, {
            action:   'llp_test_ai_connection',
            nonce:    LLP.nonce,
            provider: provider,
            model:    model,
            api_key:  apiKey,
        }, function(resp) {
            btn.textContent = '🔌 Test';
            btn.disabled = false;
            result.style.display = 'block';
            if (resp.success) {
                result.innerHTML = '<div class="llp-insight llp-insight--low"><strong>✅ Connected!</strong><p>' + resp.data.message + '</p></div>';
            } else {
                result.innerHTML = '<div class="llp-insight llp-insight--high"><strong>❌ Connection failed</strong><p>' + (resp.data.message || 'Check your API key and try again.') + '</p></div>';
            }
        });
    });

    // ── Email frequency: toggle weekly-day picker ────────────────────────────
    // Day picker is relevant for weekly and bi-weekly; not for immediate/monthly/disabled.
    const digestModesWithDay = ['weekly_digest', 'biweekly_digest'];
    document.querySelectorAll('.llp-schedule-new-promo').forEach(function(sel) {
        sel.addEventListener('change', function() {
            const role = this.dataset.role;
            const wrap = document.querySelector('.llp-weekly-day-wrap-' + role);
            if (!wrap) return;
            const active = digestModesWithDay.includes(this.value);
            wrap.style.opacity = active ? '1' : '.35';
            wrap.style.pointerEvents = active ? '' : 'none';
        });
    });

    // ── Warehouse row builder ────────────────────────────────────────────────
    function whRowHtml() {
        return `<div class="llp-tier-row" style="margin-bottom:8px;">
            <div class="llp-tier-row__fields">
                <div class="llp-form-group">
                    <label>Location Code</label>
                    <input type="text" name="warehouses[][code]" class="llp-input" placeholder="e.g. Location40">
                </div>
                <div class="llp-form-group" style="flex:2;">
                    <label>Display Name</label>
                    <input type="text" name="warehouses[][name]" class="llp-input" placeholder="e.g. Johannesburg Warehouse">
                </div>
                <button type="button" class="llp-btn llp-btn--sm llp-btn--danger llp-wh-remove" title="Remove">✕</button>
            </div>
        </div>`;
    }

    document.getElementById('llp-add-warehouse').addEventListener('click', function() {
        document.getElementById('llp-warehouse-rows').insertAdjacentHTML('beforeend', whRowHtml());
    });

    document.getElementById('llp-warehouse-rows').addEventListener('click', function(e) {
        if (e.target.classList.contains('llp-wh-remove')) {
            e.target.closest('.llp-tier-row').remove();
        }
    });

    // ── Sage Code row builder ────────────────────────────────────────────────
    function scRowHtml() {
        return `<div class="llp-tier-row" style="margin-bottom:8px;">
            <div class="llp-tier-row__fields">
                <div class="llp-form-group">
                    <label>Sage Code</label>
                    <input type="text" class="llp-input" placeholder="e.g. SC001">
                </div>
                <div class="llp-form-group" style="flex:2;">
                    <label>Description</label>
                    <input type="text" class="llp-input" placeholder="e.g. Trade Promotion 2025">
                </div>
                <button type="button" class="llp-btn llp-btn--sm llp-btn--danger llp-sc-remove" title="Remove">✕</button>
            </div>
        </div>`;
    }

    document.getElementById('llp-add-sagecode').addEventListener('click', function() {
        document.getElementById('llp-sagecode-rows').insertAdjacentHTML('beforeend', scRowHtml());
    });

    document.getElementById('llp-sagecode-rows').addEventListener('click', function(e) {
        if (e.target.classList.contains('llp-sc-remove')) {
            e.target.closest('.llp-tier-row').remove();
        }
    });

    // ── Promo tag enabled / position / corner toggles ───────────────────────
    const promoTagChk    = document.getElementById('llp-promo-tag-enabled');
    const promoTagPos    = document.getElementById('llp-promo-tag-position-wrap');
    const promoTagCorner = document.getElementById('llp-promo-tag-corner-wrap');
    const posOnImage     = document.getElementById('llp-pos-on-image');

    function syncCornerVisibility() {
        if (promoTagCorner) {
            promoTagCorner.style.display = (posOnImage && posOnImage.checked) ? '' : 'none';
        }
    }

    if (promoTagChk && promoTagPos) {
        promoTagChk.addEventListener('change', function() {
            promoTagPos.style.display = this.checked ? '' : 'none';
        });
    }

    // Show/hide corner picker when "On image" radio changes
    document.querySelectorAll('input[name="loop_promo_tag_position"]').forEach(function(radio) {
        radio.addEventListener('change', syncCornerVisibility);
    });

    // Highlight selected corner card
    document.querySelectorAll('input[name="loop_promo_tag_corner"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.llp-corner-label').forEach(function(lbl) {
                lbl.style.borderColor = '#e5e7eb';
            });
            this.closest('.llp-corner-label').style.borderColor = '#6366f1';
        });
    });

    // ── Badge colour picker ──────────────────────────────────────────────────
    const colorChk     = document.getElementById('llp-promo-tag-custom-color');
    const colorPicker  = document.getElementById('llp-promo-tag-color-picker');
    const colorInput   = document.getElementById('llp-promo-tag-color-input');
    const colorHex     = document.getElementById('llp-promo-tag-color-hex');
    const colorPreview = document.getElementById('llp-promo-tag-color-preview');
    const colorEnabled = document.getElementById('llp-promo-tag-color-enabled');
    const colorReset   = document.getElementById('llp-promo-tag-color-reset');

    if (colorChk) {
        colorChk.addEventListener('change', function() {
            colorPicker.style.display  = this.checked ? 'flex' : 'none';
            colorEnabled.value         = this.checked ? '1' : '0';
        });
    }

    if (colorInput) {
        colorInput.addEventListener('input', function() {
            colorHex.textContent           = this.value.toUpperCase();
            colorPreview.style.background  = this.value;
        });
    }

    if (colorReset) {
        colorReset.addEventListener('click', function() {
            colorChk.checked              = false;
            colorPicker.style.display     = 'none';
            colorEnabled.value            = '0';
        });
    }

    // Save form
    document.getElementById('llp-settings-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const data = new FormData(this);

        // Serialise warehouse rows into JSON before sending
        const wh = [];
        document.querySelectorAll('#llp-warehouse-rows .llp-tier-row').forEach(row => {
            const inputs = row.querySelectorAll('input.llp-input');
            const code = inputs[0] ? inputs[0].value.trim() : '';
            const name = inputs[1] ? inputs[1].value.trim() : '';
            if (code) wh.push({ code, name });
        });
        data.set('warehouses_json', JSON.stringify(wh));

        // Serialise Sage Code rows into JSON before sending
        const sc = [];
        document.querySelectorAll('#llp-sagecode-rows .llp-tier-row').forEach(row => {
            const inputs = row.querySelectorAll('input.llp-input');
            const code        = inputs[0] ? inputs[0].value.trim() : '';
            const description = inputs[1] ? inputs[1].value.trim() : '';
            if (code) sc.push({ code, description });
        });
        data.set('sage_codes_json', JSON.stringify(sc));

        data.append('action', 'llp_save_settings');
        data.append('nonce', LLP.nonce);
        const status = document.getElementById('llp-settings-status');
        status.textContent = LLP.i18n.loading;

        fetch(LLP.ajaxUrl, { method: 'POST', body: data })
            .then(r => r.json())
            .then(resp => {
                status.textContent = resp.success ? resp.data.message : LLP.i18n.error;
                status.style.color = resp.success ? '#10b981' : '#ef4444';
            });
    });
});
</script>
