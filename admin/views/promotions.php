<?php defined( 'ABSPATH' ) || exit;
$pm     = LLP_Promotion::get_instance();
$search = sanitize_text_field( $_GET['s'] ?? '' );
$status = sanitize_text_field( $_GET['status'] ?? '' );
$promos = $pm->get_all( [ 'search' => $search, 'status' => $status, 'limit' => 100 ] );
$types  = LLP_Promotion::get_promo_types();
?>
<div class="llp-wrap">
    <?php LLP_Admin::get_header( __( 'Promotions', 'lime-light-promotions' ) ); ?>

    <!-- Toolbar -->
    <div class="llp-toolbar">
        <div class="llp-toolbar__left">
            <form method="get" class="llp-search-form">
                <input type="hidden" name="page" value="llp-promotions">
                <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Search promos…', 'lime-light-promotions'); ?>" class="llp-search-input">
                <select name="status" class="llp-select">
                    <option value=""><?php esc_html_e('All Statuses', 'lime-light-promotions'); ?></option>
                    <?php foreach (['active','scheduled','expired','inactive'] as $s) : ?>
                        <option value="<?php echo esc_attr($s); ?>" <?php selected($status, $s); ?>><?php echo esc_html(ucfirst($s)); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="llp-btn llp-btn--secondary"><?php esc_html_e('Filter', 'lime-light-promotions'); ?></button>
            </form>
        </div>
        <div class="llp-toolbar__right">
            <button class="llp-btn llp-btn--primary" id="llp-new-promo-btn">
                + <?php esc_html_e('New Promotion', 'lime-light-promotions'); ?>
            </button>
        </div>
    </div>

    <!-- Promotions table -->
    <div class="llp-card">
        <div class="llp-card__body llp-table-wrap">
            <table class="llp-table llp-table--hover" id="llp-promotions-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Name / Description', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Code', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Sage Code', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Type', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Discount', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Usage', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Tag Label', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Status', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Start', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('End', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Actions', 'lime-light-promotions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($promos as $p) : ?>
                        <tr data-id="<?php echo esc_attr($p->id); ?>">
                            <td>
                                <strong><?php echo esc_html($p->name); ?></strong>
                                <?php if ($p->description) : ?>
                                    <p class="llp-text-muted llp-small"><?php echo esc_html(wp_trim_words($p->description, 10)); ?></p>
                                <?php endif; ?>
                            </td>
                            <td>
                                <code class="llp-code"><?php echo esc_html(strtoupper($p->promo_code)); ?></code>
                                <button class="llp-icon-btn llp-copy-code" data-code="<?php echo esc_attr($p->promo_code); ?>" title="Copy">📋</button>
                            </td>
                            <td><?php echo $p->sage_code ? '<code>' . esc_html($p->sage_code) . '</code>' : '–'; ?></td>
                            <td><?php echo esc_html($types[$p->type] ?? $p->type); ?></td>
                            <td>
                                <?php if ($p->type === 'buy_x_get_y') : ?>
                                    B<?php echo intval($p->buy_quantity); ?>G<?php echo intval($p->get_quantity); ?>F
                                <?php elseif ($p->type === 'buy_x_pay_y') : ?>
                                    Buy <?php echo intval($p->buy_quantity); ?> → R<?php echo number_format($p->discount_value, 2); ?>
                                <?php elseif ($p->type === 'buy_x_pay_y_get_z') : ?>
                                    Buy <?php echo intval($p->buy_quantity); ?> → R<?php echo number_format($p->discount_value, 2); ?> + G<?php echo intval($p->get_quantity); ?>F
                                <?php elseif ($p->type === 'buy_combo_get_y') : ?>
                                    ComboG<?php echo intval($p->get_quantity); ?>F
                                <?php elseif ($p->type === 'flash_sale') : ?>
                                    ⚡ <?php echo esc_html($p->discount_value); ?><?php echo $p->discount_type === 'percentage' ? '%' : ' R'; ?>
                                <?php elseif ($p->type === 'exact_qty_deal') : ?>
                                    Qty<?php echo intval($p->exact_qty); ?>→<?php echo esc_html($p->discount_value); ?><?php echo $p->discount_type === 'percentage' ? '%' : ' R'; ?>
                                <?php elseif ($p->type === 'cashback') : ?>
                                    💸 <?php echo esc_html($p->discount_value); ?><?php echo $p->discount_type === 'percentage' ? '%' : ' R'; ?> back
                                <?php elseif ($p->type === 'birthday') : ?>
                                    🎂 <?php echo esc_html($p->discount_value); ?><?php echo $p->discount_type === 'percentage' ? '%' : ' R'; ?>
                                <?php elseif ($p->type === 'deposit') : ?>
                                    🏦 <?php echo intval($p->deposit_percentage); ?>% now
                                <?php elseif (in_array($p->type, ['brand_gwp', 'auto_sample', 'crosssell', 'category_discount', 'progressive_loyalty'], true)) : ?>
                                    –
                                <?php elseif ($p->type === 'affiliate') : ?>
                                    –
                                <?php elseif ($p->discount_type === 'percentage') : ?>
                                    <?php echo esc_html($p->discount_value); ?>%
                                <?php else : ?>
                                    R<?php echo number_format($p->discount_value, 2); ?>
                                <?php endif; ?>
                                <?php if ($p->discount_after_amount > 0) : ?>
                                    <span class="llp-badge llp-badge--gray">after R<?php echo number_format($p->discount_after_amount, 2); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo intval($p->usage_count); ?>
                                <?php if ($p->usage_limit) echo '/' . intval($p->usage_limit); ?>
                                <div class="llp-text-muted llp-small">
                                    <?php echo esc_html(ucfirst(str_replace('_', ' ', $p->usage_type))); ?>
                                </div>
                            </td>
                            <td class="llp-tag-label-cell" data-id="<?php echo esc_attr($p->id); ?>">
                                <span class="llp-tag-label-display" title="<?php esc_attr_e('Click to edit', 'lime-light-promotions'); ?>">
                                    <?php if ( ! empty( $p->loop_tag_label ) ) : ?>
                                        <?php echo esc_html( $p->loop_tag_label ); ?>
                                    <?php else : ?>
                                        <em class="llp-text-muted"><?php esc_html_e('Auto', 'lime-light-promotions'); ?></em>
                                    <?php endif; ?>
                                </span>
                                <span class="llp-tag-label-edit" style="display:none;">
                                    <input type="text" class="llp-tag-label-input llp-input" value="<?php echo esc_attr($p->loop_tag_label ?? ''); ?>" placeholder="<?php esc_attr_e('Auto-generated', 'lime-light-promotions'); ?>" style="width:140px;padding:3px 6px;font-size:12px;">
                                    <button class="llp-btn llp-btn--sm llp-btn--primary llp-tag-label-save" style="padding:3px 8px;font-size:11px;">✓</button>
                                    <button class="llp-btn llp-btn--sm llp-btn--secondary llp-tag-label-cancel" style="padding:3px 6px;font-size:11px;">✕</button>
                                </span>
                            </td>
                            <td>
                                <span class="llp-status-badge llp-status-badge--<?php echo esc_attr($p->status); ?>">
                                    <?php echo esc_html(ucfirst($p->status)); ?>
                                </span>
                            </td>
                            <td><?php echo $p->start_date ? esc_html(date_i18n(get_option('date_format'), strtotime($p->start_date))) : '–'; ?></td>
                            <td><?php echo $p->is_unlimited ? '<span class="llp-badge llp-badge--green">∞</span>' : ($p->end_date ? esc_html(date_i18n(get_option('date_format'), strtotime($p->end_date))) : '–'); ?></td>
                            <td class="llp-actions-cell">
                                <button class="llp-btn llp-btn--sm llp-btn--secondary llp-edit-promo" data-id="<?php echo esc_attr($p->id); ?>">✏️ <?php esc_html_e('Edit', 'lime-light-promotions'); ?></button>
                                <?php if ($p->status === 'active') : ?>
                                <button class="llp-btn llp-btn--sm llp-btn--ai llp-promo-ai-insight" data-id="<?php echo esc_attr($p->id); ?>" data-name="<?php echo esc_attr($p->name); ?>" title="Get AI insight for this promotion">🤖 <?php esc_html_e('AI Insight', 'lime-light-promotions'); ?></button>
                                <?php endif; ?>
                                <button class="llp-btn llp-btn--sm llp-btn--danger llp-delete-promo" data-id="<?php echo esc_attr($p->id); ?>">🗑 <?php esc_html_e('Delete', 'lime-light-promotions'); ?></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($promos)) : ?>
                        <tr><td colspan="11" class="llp-empty"><?php esc_html_e('No promotions found. Create your first promotion!', 'lime-light-promotions'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- AI Insight Modal -->
<div class="llp-modal-overlay" id="llp-ai-insight-modal" style="display:none;">
    <div class="llp-modal">
        <div class="llp-modal__header">
            <h2 class="llp-modal__title">🤖 <span id="llp-ai-insight-promo-name"></span></h2>
            <button class="llp-modal__close" id="llp-ai-insight-close">✕</button>
        </div>
        <div class="llp-modal__body">
            <div id="llp-ai-insight-body" style="min-height:120px;display:flex;align-items:center;justify-content:center;">
                <p class="llp-text-muted"><?php esc_html_e('Loading AI insight…', 'lime-light-promotions'); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Promotion Builder Modal -->
<div class="llp-modal-overlay" id="llp-promo-modal" style="display:none;">
    <div class="llp-modal llp-modal--wide">
        <div class="llp-modal__header">
            <h2 class="llp-modal__title" id="llp-modal-title"><?php esc_html_e('Create Promotion', 'lime-light-promotions'); ?></h2>
            <button class="llp-modal__close" id="llp-modal-close">✕</button>
        </div>
        <div class="llp-modal__body">
            <?php include LLP_PLUGIN_DIR . 'admin/views/promotion-builder.php'; ?>
        </div>
    </div>
</div>
