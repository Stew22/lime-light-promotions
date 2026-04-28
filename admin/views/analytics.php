<?php defined( 'ABSPATH' ) || exit;
$an        = LLP_Analytics::get_instance();
$pm        = LLP_Promotion::get_instance();
$all_promos= $pm->get_all( [ 'limit' => 200 ] );

$promo_id  = isset( $_GET['promo_id'] )  ? (int) $_GET['promo_id']                     : null;
$date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( $_GET['date_from'] )    : date( 'Y-m-d', strtotime( '-30 days' ) );
$date_to   = isset( $_GET['date_to'] )   ? sanitize_text_field( $_GET['date_to'] )      : date( 'Y-m-d' );

// Guard against null returns from empty tables (fresh install / no orders yet)
$summary  = $an->get_summary( $promo_id, $date_from, $date_to );
$timeline = $an->get_uses_over_time( $promo_id, $date_from, $date_to ) ?: [];
$by_role  = $an->get_by_role( $promo_id, $date_from, $date_to )        ?: [];
$by_prov  = $an->get_by_province( $promo_id, $date_from, $date_to )    ?: [];
$top_cust = $an->get_top_customers( $promo_id, $date_from, $date_to )  ?: [];
$products = $an->get_product_analytics( $promo_id, $date_from, $date_to ) ?: [];
$hourly   = $an->get_hourly_distribution( $promo_id )                   ?: [];
$provinces= LLP_Promotion::get_south_african_provinces();

$has_data = ! empty( $timeline );

$tl_labels  = wp_json_encode( array_column( $timeline, 'period' ) );
$tl_uses    = wp_json_encode( array_map( 'intval',   array_column( $timeline, 'uses' ) ) );
$tl_revenue = wp_json_encode( array_map( 'floatval', array_column( $timeline, 'revenue' ) ) );

$prov_labels = wp_json_encode( array_map( fn($r) => $provinces[ $r->province ] ?? $r->province, $by_prov ) );
$prov_uses   = wp_json_encode( array_map( 'intval', array_column( $by_prov, 'uses' ) ) );

$role_labels = wp_json_encode( array_column( $by_role, 'user_role' ) );
$role_uses   = wp_json_encode( array_map( 'intval', array_column( $by_role, 'uses' ) ) );

$hour_labels    = wp_json_encode( range( 0, 23 ) );
$hour_data      = array_fill( 0, 24, 0 );
foreach ( $hourly as $h ) { $hour_data[ (int) $h->hour ] = (int) $h->uses; }
$hour_data_json = wp_json_encode( $hour_data );
?>
<div class="llp-wrap">
    <?php LLP_Admin::get_header( __( 'Analytics', 'lime-light-promotions' ) ); ?>

    <!-- Filters -->
    <div class="llp-card llp-card--filter">
        <form method="get" class="llp-filter-form">
            <input type="hidden" name="page" value="llp-analytics">
            <div class="llp-form-row llp-align-end">
                <div class="llp-form-group llp-col-3">
                    <label><?php esc_html_e('Promotion', 'lime-light-promotions'); ?></label>
                    <select name="promo_id" class="llp-select llp-select--full">
                        <option value=""><?php esc_html_e('All Promotions', 'lime-light-promotions'); ?></option>
                        <?php foreach ($all_promos as $p) : ?>
                            <option value="<?php echo esc_attr($p->id); ?>" <?php selected($promo_id, $p->id); ?>>
                                <?php echo esc_html($p->name . ' (' . $p->promo_code . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="llp-form-group llp-col-2">
                    <label><?php esc_html_e('Date From', 'lime-light-promotions'); ?></label>
                    <input type="text" name="date_from" value="<?php echo esc_attr($date_from); ?>" class="llp-input llp-datepicker">
                </div>
                <div class="llp-form-group llp-col-2">
                    <label><?php esc_html_e('Date To', 'lime-light-promotions'); ?></label>
                    <input type="text" name="date_to" value="<?php echo esc_attr($date_to); ?>" class="llp-input llp-datepicker">
                </div>
                <div class="llp-form-group">
                    <button type="submit" class="llp-btn llp-btn--primary"><?php esc_html_e('Apply', 'lime-light-promotions'); ?></button>
                    <a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=llp_export_analytics&nonce=' . wp_create_nonce('llp_nonce') . ($promo_id ? '&promo_id=' . $promo_id : '') . '&date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to) ) ); ?>" class="llp-btn llp-btn--secondary">
                        📥 <?php esc_html_e('Export CSV', 'lime-light-promotions'); ?>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <?php if ( ! $has_data ) : ?>
    <!-- Empty state -->
    <div class="llp-card">
        <div class="llp-card__body" style="text-align:center;padding:60px 40px;">
            <div style="font-size:64px;margin-bottom:16px;">📊</div>
            <h3 style="margin:0 0 8px;color:#1f2937;"><?php esc_html_e('No analytics data yet', 'lime-light-promotions'); ?></h3>
            <p style="color:#6b7280;max-width:420px;margin:0 auto 24px;">
                <?php esc_html_e('Analytics are recorded automatically when a customer uses a promotion at checkout. Create a promotion, share the code, and data will appear here once orders come in.', 'lime-light-promotions'); ?>
            </p>
            <a href="<?php echo admin_url('admin.php?page=llp-promotions'); ?>" class="llp-btn llp-btn--primary">
                + <?php esc_html_e('Create a Promotion', 'lime-light-promotions'); ?>
            </a>
        </div>
    </div>
    <?php else : ?>

    <!-- KPI Summary -->
    <div class="llp-kpi-grid">
        <div class="llp-kpi-card llp-kpi-card--blue">
            <div class="llp-kpi-card__value"><?php echo intval($summary->total_uses ?? 0); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Total Uses', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--green">
            <div class="llp-kpi-card__value"><?php echo intval($summary->unique_users ?? 0); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Unique Customers', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--purple">
            <div class="llp-kpi-card__value">R<?php echo number_format($summary->total_revenue ?? 0, 2); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Total Revenue', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--orange">
            <div class="llp-kpi-card__value">R<?php echo number_format($summary->total_discount ?? 0, 2); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Total Discounts', 'lime-light-promotions'); ?></div>
        </div>
        <div class="llp-kpi-card llp-kpi-card--teal">
            <div class="llp-kpi-card__value">R<?php echo number_format($summary->avg_order_value ?? 0, 2); ?></div>
            <div class="llp-kpi-card__label"><?php esc_html_e('Avg Order Value', 'lime-light-promotions'); ?></div>
        </div>
    </div>

    <!-- Charts Row 1 -->
    <div class="llp-row">
        <div class="llp-card llp-col-8">
            <div class="llp-card__header"><h3><?php esc_html_e('Usage Over Time', 'lime-light-promotions'); ?></h3></div>
            <div class="llp-card__body"><canvas id="llp-an-timeline" height="120"></canvas></div>
        </div>
        <div class="llp-card llp-col-4">
            <div class="llp-card__header"><h3><?php esc_html_e('By Province', 'lime-light-promotions'); ?></h3></div>
            <div class="llp-card__body">
                <?php if (!empty($by_prov)) : ?>
                    <canvas id="llp-an-province" height="220"></canvas>
                <?php else : ?>
                    <p class="llp-empty"><?php esc_html_e('No province data in range.', 'lime-light-promotions'); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Charts Row 2 -->
    <div class="llp-row">
        <div class="llp-card llp-col-4">
            <div class="llp-card__header"><h3><?php esc_html_e('By Customer Role', 'lime-light-promotions'); ?></h3></div>
            <div class="llp-card__body">
                <?php if (!empty($by_role)) : ?>
                    <canvas id="llp-an-roles" height="220"></canvas>
                <?php else : ?>
                    <p class="llp-empty"><?php esc_html_e('No role data in range.', 'lime-light-promotions'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="llp-card llp-col-8">
            <div class="llp-card__header"><h3><?php esc_html_e('Peak Hours', 'lime-light-promotions'); ?></h3></div>
            <div class="llp-card__body"><canvas id="llp-an-hours" height="120"></canvas></div>
        </div>
    </div>

    <!-- Tables Row -->
    <div class="llp-row">
        <div class="llp-card llp-col-6">
            <div class="llp-card__header"><h3><?php esc_html_e('Top Customers', 'lime-light-promotions'); ?></h3></div>
            <div class="llp-card__body">
                <table class="llp-table">
                    <thead><tr>
                        <th><?php esc_html_e('Email', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Role', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Uses', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Revenue', 'lime-light-promotions'); ?></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($top_cust as $c) : ?>
                            <tr>
                                <td><?php echo esc_html($c->user_email ?: __('Guest', 'lime-light-promotions')); ?></td>
                                <td><?php echo esc_html($c->user_role ?: '–'); ?></td>
                                <td><?php echo intval($c->uses); ?></td>
                                <td>R<?php echo number_format($c->revenue, 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($top_cust)) : ?>
                            <tr><td colspan="4" class="llp-empty"><?php esc_html_e('No data.', 'lime-light-promotions'); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="llp-card llp-col-6">
            <div class="llp-card__header"><h3><?php esc_html_e('Top Products', 'lime-light-promotions'); ?></h3></div>
            <div class="llp-card__body">
                <table class="llp-table">
                    <thead><tr>
                        <th><?php esc_html_e('Product', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('SKU', 'lime-light-promotions'); ?></th>
                        <th><?php esc_html_e('Qty Sold', 'lime-light-promotions'); ?></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach (array_slice($products, 0, 10) as $prod) : ?>
                            <tr>
                                <td><?php echo esc_html($prod['name']); ?></td>
                                <td><code><?php echo esc_html($prod['sku']); ?></code></td>
                                <td><?php echo intval($prod['qty']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($products)) : ?>
                            <tr><td colspan="3" class="llp-empty"><?php esc_html_e('No data.', 'lime-light-promotions'); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php endif; // has_data ?>
</div>

<?php if ($has_data) : ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const colors = ['#6366f1','#10b981','#f59e0b','#ef4444','#3b82f6','#8b5cf6','#ec4899','#14b8a6'];

    new Chart(document.getElementById('llp-an-timeline'), {
        type: 'line',
        data: {
            labels: <?php echo $tl_labels; ?>,
            datasets: [
                { label: 'Uses', data: <?php echo $tl_uses; ?>, borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.1)', fill: true, yAxisID: 'y' },
                { label: 'Revenue (R)', data: <?php echo $tl_revenue; ?>, borderColor: '#10b981', backgroundColor: 'transparent', yAxisID: 'y1' }
            ]
        },
        options: { responsive: true, interaction: { mode: 'index', intersect: false },
            scales: { y: { position: 'left' }, y1: { position: 'right', grid: { drawOnChartArea: false } } } }
    });

    <?php if (!empty($by_prov)) : ?>
    new Chart(document.getElementById('llp-an-province'), {
        type: 'bar',
        data: { labels: <?php echo $prov_labels; ?>, datasets: [{ label: 'Uses', data: <?php echo $prov_uses; ?>, backgroundColor: colors }] },
        options: { responsive: true, indexAxis: 'y', plugins: { legend: { display: false } } }
    });
    <?php endif; ?>

    <?php if (!empty($by_role)) : ?>
    new Chart(document.getElementById('llp-an-roles'), {
        type: 'doughnut',
        data: { labels: <?php echo $role_labels; ?>, datasets: [{ data: <?php echo $role_uses; ?>, backgroundColor: colors }] },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
    <?php endif; ?>

    new Chart(document.getElementById('llp-an-hours'), {
        type: 'bar',
        data: {
            labels: <?php echo $hour_labels; ?>.map(h => h + ':00'),
            datasets: [{ label: 'Uses', data: <?php echo $hour_data_json; ?>, backgroundColor: 'rgba(99,102,241,0.6)' }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });
});
</script>
<?php endif; ?>
