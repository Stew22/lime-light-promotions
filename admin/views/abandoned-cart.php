<?php defined( 'ABSPATH' ) || exit;
$ac      = LLP_Abandoned_Cart::get_instance();
$summary = $ac->get_summary();
$carts   = $ac->get_all( [ 'limit' => 100 ] );
?>
<div class="llp-wrap">
    <?php LLP_Admin::get_header( __( 'Abandoned Carts', 'lime-light-promotions' ) ); ?>

    <!-- KPIs -->
    <div class="llp-kpi-grid">
        <div class="llp-kpi-card llp-kpi-card--orange">
            <div class="llp-kpi-card__value"><?php echo intval($summary->total ?? 0); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Total Abandoned', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--red">
            <div class="llp-kpi-card__value"><?php echo intval($summary->pending ?? 0); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Still Pending', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--green">
            <div class="llp-kpi-card__value"><?php echo intval($summary->recovered ?? 0); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Recovered', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--purple">
            <div class="llp-kpi-card__value">R<?php echo number_format($summary->total_cart_value ?? 0, 2); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Total Cart Value', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--teal">
            <div class="llp-kpi-card__value">R<?php echo number_format($summary->recovered_value ?? 0, 2); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Recovered Value', 'lime-light-promotions'); ?></div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="llp-toolbar">
        <div class="llp-toolbar__left">
            <a href="<?php echo admin_url('admin-ajax.php?action=llp_export_abandoned&nonce=' . wp_create_nonce('llp_nonce')); ?>"
               class="llp-btn llp-btn--secondary">
                📥 <?php esc_html_e('Export CSV', 'lime-light-promotions'); ?>
            </a>
        </div>
    </div>

    <!-- Table -->
    <div class="llp-card">
        <div class="llp-card__body llp-table-wrap">
            <table class="llp-table llp-table--hover">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Customer', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Cart Total', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Cart Items', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Notified', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Last Notified', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Promo Extended', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Status', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Abandoned', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Actions', 'lime-light-promotions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($carts as $cart) :
                        $items = json_decode($cart->cart_contents, true) ?: [];
                    ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html($cart->user_email ?: __('Guest', 'lime-light-promotions')); ?></strong>
                                <?php if ($cart->user_id) : ?>
                                    <span class="llp-text-muted llp-small">(<?php echo esc_html(get_userdata($cart->user_id)->display_name ?? ''); ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td><strong>R<?php echo number_format($cart->cart_total, 2); ?></strong></td>
                            <td>
                                <ul class="llp-cart-items">
                                    <?php foreach (array_slice($items, 0, 3) as $item) : ?>
                                        <li><?php echo esc_html($item['name']); ?> &times; <?php echo intval($item['quantity']); ?></li>
                                    <?php endforeach; ?>
                                    <?php if (count($items) > 3) : ?>
                                        <li class="llp-text-muted">+ <?php echo count($items) - 3; ?> more</li>
                                    <?php endif; ?>
                                </ul>
                            </td>
                            <td><?php echo intval($cart->notified_count); ?>×</td>
                            <td><?php echo $cart->last_notified ? esc_html(date_i18n(get_option('date_format'), strtotime($cart->last_notified))) : '–'; ?></td>
                            <td>
                                <?php if ($cart->promo_extended && $cart->promo_id) :
                                    $rp = LLP_Promotion::get_instance()->get($cart->promo_id);
                                ?>
                                    <span class="llp-badge llp-badge--purple">
                                        <?php echo $rp ? esc_html($rp->promo_code) : '✓'; ?>
                                    </span>
                                <?php else : ?>
                                    –
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="llp-status-badge llp-status-badge--<?php echo $cart->recovered ? 'active' : 'expired'; ?>">
                                    <?php echo $cart->recovered ? esc_html__('Recovered', 'lime-light-promotions') : esc_html__('Pending', 'lime-light-promotions'); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($cart->updated_at))); ?></td>
                            <td class="llp-actions-cell">
                                <?php if (!$cart->recovered && $cart->user_email) : ?>
                                    <button class="llp-btn llp-btn--sm llp-btn--secondary llp-send-abandoned-email"
                                        data-id="<?php echo esc_attr($cart->id); ?>"
                                        data-nonce="<?php echo esc_attr(wp_create_nonce('llp_nonce')); ?>">
                                        ✉ <?php esc_html_e('Send Email', 'lime-light-promotions'); ?>
                                    </button>
                                <?php endif; ?>
                                <button class="llp-btn llp-btn--sm llp-btn--danger llp-delete-abandoned"
                                    data-id="<?php echo esc_attr($cart->id); ?>"
                                    data-nonce="<?php echo esc_attr(wp_create_nonce('llp_nonce')); ?>">
                                    🗑
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($carts)) : ?>
                        <tr><td colspan="9" class="llp-empty"><?php esc_html_e('No abandoned carts tracked yet.', 'lime-light-promotions'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
