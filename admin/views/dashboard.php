<?php defined( 'ABSPATH' ) || exit; ?>
<div class="llp-wrap">
    <?php LLP_Admin::get_header( __( 'Dashboard', 'lime-light-promotions' ) ); ?>

    <?php
    $pm       = LLP_Promotion::get_instance();
    $an       = LLP_Analytics::get_instance();
    $ac       = LLP_Abandoned_Cart::get_instance();
    $rec      = LLP_Recommendations::get_stored();

    $all_promos   = $pm->get_all();
    $active       = array_filter( $all_promos, fn($p) => $p->status === 'active' );
    $scheduled    = array_filter( $all_promos, fn($p) => $p->status === 'scheduled' );
    $expired      = array_filter( $all_promos, fn($p) => $p->status === 'expired' );
    $summary_30   = $an->get_summary( null, date('Y-m-d', strtotime('-30 days')), date('Y-m-d') );
    $ac_summary   = $ac->get_summary();
    $timeline     = $an->get_uses_over_time( null, date('Y-m-d', strtotime('-30 days')), date('Y-m-d') );
    $top_promos   = $an->get_top_promotions( date('Y-m-d', strtotime('-30 days')), date('Y-m-d'), 5 );
    $top_roles    = $an->get_by_role( null, date('Y-m-d', strtotime('-30 days')), date('Y-m-d') );

    $timeline_labels  = wp_json_encode( array_column( $timeline, 'period' ) );
    $timeline_uses    = wp_json_encode( array_map('intval', array_column( $timeline, 'uses' ) ) );
    $timeline_revenue = wp_json_encode( array_map('floatval', array_column( $timeline, 'revenue' ) ) );
    ?>

    <!-- KPI Cards -->
    <div class="llp-kpi-grid">
        <div class="llp-kpi-card llp-kpi-card--green">
            <div class="llp-kpi-card__icon">🟢</div>
            <div class="llp-kpi-card__value"><?php echo count($active); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Active Promotions', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--blue">
            <div class="llp-kpi-card__icon">📊</div>
            <div class="llp-kpi-card__value"><?php echo intval($summary_30->total_uses ?? 0); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Promo Uses (30d)', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--purple">
            <div class="llp-kpi-card__icon">💰</div>
            <div class="llp-kpi-card__value">R<?php echo number_format($summary_30->total_revenue ?? 0, 2); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Revenue via Promos (30d)', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--orange">
            <div class="llp-kpi-card__icon">🛒</div>
            <div class="llp-kpi-card__value"><?php echo intval($ac_summary->pending ?? 0); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Abandoned Carts', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--teal">
            <div class="llp-kpi-card__icon">🎯</div>
            <div class="llp-kpi-card__value">R<?php echo number_format($summary_30->total_discount ?? 0, 2); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Total Discounts Given (30d)', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--red">
            <div class="llp-kpi-card__icon">⏳</div>
            <div class="llp-kpi-card__value"><?php echo count($scheduled); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Scheduled Promotions', 'lime-light-promotions'); ?></div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="llp-row">
        <div class="llp-card llp-col-8">
            <div class="llp-card__header">
                <h3><?php esc_html_e('Promotion Usage – Last 30 Days', 'lime-light-promotions'); ?></h3>
            </div>
            <div class="llp-card__body">
                <canvas id="llp-chart-timeline" height="120"></canvas>
            </div>
        </div>
        <div class="llp-card llp-col-4">
            <div class="llp-card__header">
                <h3><?php esc_html_e('Usage by Role', 'lime-light-promotions'); ?></h3>
            </div>
            <div class="llp-card__body">
                <canvas id="llp-chart-roles" height="220"></canvas>
            </div>
        </div>
    </div>

    <!-- Top Promotions & Recommendations -->
    <div class="llp-row">
        <div class="llp-card llp-col-6">
            <div class="llp-card__header">
                <h3><?php esc_html_e('Top Promotions (30d)', 'lime-light-promotions'); ?></h3>
            </div>
            <div class="llp-card__body">
                <table class="llp-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Name', 'lime-light-promotions'); ?></th>
                            <th><?php esc_html_e('Code', 'lime-light-promotions'); ?></th>
                            <th><?php esc_html_e('Uses', 'lime-light-promotions'); ?></th>
                            <th><?php esc_html_e('Revenue', 'lime-light-promotions'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_promos as $tp) : ?>
                            <tr>
                                <td><?php echo esc_html($tp->name); ?></td>
                                <td><code><?php echo esc_html($tp->promo_code); ?></code></td>
                                <td><?php echo intval($tp->uses); ?></td>
                                <td>R<?php echo number_format($tp->revenue, 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($top_promos)) : ?>
                            <tr><td colspan="4" class="llp-empty"><?php esc_html_e('No data yet.', 'lime-light-promotions'); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="llp-card llp-col-6">
            <div class="llp-card__header">
                <h3><?php esc_html_e('Insights & Recommendations', 'lime-light-promotions'); ?></h3>
                <button class="llp-btn llp-btn--sm llp-btn--secondary" id="llp-refresh-recommendations">
                    <?php esc_html_e('Refresh', 'lime-light-promotions'); ?>
                </button>
            </div>
            <div class="llp-card__body" id="llp-recommendations-container">
                <?php if (!empty($rec['insights'])) : ?>
                    <?php foreach ($rec['insights'] as $insight) : ?>
                        <div class="llp-insight llp-insight--<?php echo esc_attr($insight['priority'] ?? 'medium'); ?>">
                            <strong><?php echo esc_html($insight['title']); ?></strong>
                            <p><?php echo wp_kses_post($insight['message']); ?></p>
                        </div>
                    <?php endforeach; ?>
                    <p class="llp-text-muted"><?php printf(esc_html__('Last updated: %s', 'lime-light-promotions'), esc_html($rec['generated_at'] ?? '')); ?></p>
                <?php else : ?>
                    <p class="llp-empty"><?php esc_html_e('No recommendations yet. Click Refresh to generate insights.', 'lime-light-promotions'); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Active Promotions quick view -->
    <div class="llp-card">
        <div class="llp-card__header">
            <h3><?php esc_html_e('Active Promotions', 'lime-light-promotions'); ?></h3>
            <a href="<?php echo admin_url('admin.php?page=llp-promotions&action=new'); ?>" class="llp-btn llp-btn--primary llp-btn--sm">
                + <?php esc_html_e('New Promotion', 'lime-light-promotions'); ?>
            </a>
        </div>
        <div class="llp-card__body">
            <table class="llp-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Name', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Code', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Type', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Discount', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Uses', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Ends', 'lime-light-promotions'); ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($active as $p) :
                        $types = LLP_Promotion::get_promo_types();
                    ?>
                        <tr>
                            <td><?php echo esc_html($p->name); ?></td>
                            <td><code><?php echo esc_html($p->promo_code); ?></code></td>
                            <td><?php echo esc_html($types[$p->type] ?? $p->type); ?></td>
                            <td>
                                <?php if ($p->type === 'buy_x_get_y') : ?>
                                    <?php echo sprintf('Buy %d Get %d Free', $p->buy_quantity, $p->get_quantity); ?>
                                <?php elseif ($p->type === 'affiliate') : ?>
                                    <?php esc_html_e('No Discount', 'lime-light-promotions'); ?>
                                <?php elseif ($p->discount_type === 'percentage') : ?>
                                    <?php echo esc_html($p->discount_value); ?>%
                                <?php else : ?>
                                    R<?php echo number_format($p->discount_value, 2); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo intval($p->usage_count); ?><?php echo $p->usage_limit ? '/' . intval($p->usage_limit) : ''; ?></td>
                            <td><?php echo $p->is_unlimited ? '<span class="llp-badge llp-badge--green">Unlimited</span>' : esc_html(date_i18n(get_option('date_format'), strtotime($p->end_date ?? 'now'))); ?></td>
                            <td>
                                <a href="#" class="llp-action llp-edit-promo" data-id="<?php echo esc_attr($p->id); ?>"><?php esc_html_e('Edit', 'lime-light-promotions'); ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($active)) : ?>
                        <tr><td colspan="7" class="llp-empty"><?php esc_html_e('No active promotions.', 'lime-light-promotions'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Timeline chart
    const tlLabels  = <?php echo $timeline_labels; ?>;
    const tlUses    = <?php echo $timeline_uses; ?>;
    const tlRevenue = <?php echo $timeline_revenue; ?>;

    if (document.getElementById('llp-chart-timeline')) {
        new Chart(document.getElementById('llp-chart-timeline'), {
            type: 'bar',
            data: {
                labels: tlLabels,
                datasets: [
                    { label: 'Uses', data: tlUses, backgroundColor: 'rgba(99,102,241,0.7)', yAxisID: 'y' },
                    { label: 'Revenue (R)', data: tlRevenue, type: 'line', borderColor: '#10b981', backgroundColor: 'transparent', yAxisID: 'y1' }
                ]
            },
            options: {
                responsive: true,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: { type: 'linear', position: 'left', title: { display: true, text: 'Uses' } },
                    y1: { type: 'linear', position: 'right', title: { display: true, text: 'Revenue (R)' }, grid: { drawOnChartArea: false } }
                }
            }
        });
    }

    // Roles doughnut
    const roleData   = <?php echo wp_json_encode(array_map('intval', array_column($top_roles, 'uses'))); ?>;
    const roleLabels = <?php echo wp_json_encode(array_column($top_roles, 'user_role')); ?>;

    if (document.getElementById('llp-chart-roles') && roleData.length) {
        new Chart(document.getElementById('llp-chart-roles'), {
            type: 'doughnut',
            data: {
                labels: roleLabels,
                datasets: [{ data: roleData, backgroundColor: ['#6366f1','#10b981','#f59e0b','#ef4444','#3b82f6'] }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    }

    // Refresh recommendations
    document.getElementById('llp-refresh-recommendations')?.addEventListener('click', function(e) {
        e.preventDefault();
        this.textContent = LLP.i18n.loading;
        this.disabled = true;
        const btn = this;
        jQuery.post(LLP.ajaxUrl, { action: 'llp_refresh_recommendations', nonce: LLP.nonce }, function(resp) {
            if (resp.success) location.reload();
            else { btn.textContent = 'Refresh'; btn.disabled = false; }
        });
    });
});
</script>
