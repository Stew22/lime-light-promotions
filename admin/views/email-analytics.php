<?php defined( 'ABSPATH' ) || exit;

// Get all WP roles for filter dropdown
$wp_roles   = wp_roles()->get_names();
$date_from  = isset( $_GET['date_from'] ) ? sanitize_text_field( $_GET['date_from'] ) : date( 'Y-m-d', strtotime( '-30 days' ) );
$date_to    = isset( $_GET['date_to'] )   ? sanitize_text_field( $_GET['date_to'] )   : date( 'Y-m-d' );
$role_filter = isset( $_GET['role'] ) ? sanitize_key( $_GET['role'] ) : '';
?>
<div class="llp-wrap">
    <?php LLP_Admin::get_header( __( 'Email Analytics', 'lime-light-promotions' ) ); ?>

    <!-- Filters -->
    <div class="llp-card llp-card--filter">
        <form method="get" class="llp-filter-form" id="llp-ea-filter-form">
            <input type="hidden" name="page" value="llp-email-analytics">
            <div class="llp-form-row llp-align-end">
                <div class="llp-form-group llp-col-3">
                    <label><?php esc_html_e( 'Role', 'lime-light-promotions' ); ?></label>
                    <select name="role" class="llp-select llp-select--full" id="llp-ea-role">
                        <option value=""><?php esc_html_e( 'All Roles', 'lime-light-promotions' ); ?></option>
                        <?php foreach ( $wp_roles as $slug => $label ) : ?>
                            <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $role_filter, $slug ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="llp-form-group llp-col-2">
                    <label><?php esc_html_e( 'Date From', 'lime-light-promotions' ); ?></label>
                    <input type="text" name="date_from" id="llp-ea-from" value="<?php echo esc_attr( $date_from ); ?>" class="llp-input llp-datepicker">
                </div>
                <div class="llp-form-group llp-col-2">
                    <label><?php esc_html_e( 'Date To', 'lime-light-promotions' ); ?></label>
                    <input type="text" name="date_to" id="llp-ea-to" value="<?php echo esc_attr( $date_to ); ?>" class="llp-input llp-datepicker">
                </div>
                <div class="llp-form-group llp-col-auto">
                    <button type="submit" class="llp-btn llp-btn--primary"><?php esc_html_e( 'Filter', 'lime-light-promotions' ); ?></button>
                    <a href="<?php echo esc_url( wp_nonce_url(
                        admin_url( 'admin-ajax.php?action=llp_export_email_analytics&date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to) . ( $role_filter ? '&role=' . urlencode($role_filter) : '' ) ),
                        'llp_nonce', 'nonce'
                    ) ); ?>" class="llp-btn llp-btn--secondary" style="margin-left:8px;">
                        ⬇ <?php esc_html_e( 'Export CSV', 'lime-light-promotions' ); ?>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Summary Cards (loaded via AJAX) -->
    <div id="llp-ea-loading" style="text-align:center;padding:40px 0;display:none;">
        <span class="llp-spinner"></span> <?php esc_html_e( 'Loading…', 'lime-light-promotions' ); ?>
    </div>

    <div id="llp-ea-content">
        <!-- Summary cards -->
        <div class="llp-stats-grid" id="llp-ea-summary-cards">
            <div class="llp-stat-card">
                <div class="llp-stat-card__value" id="llp-ea-total-sent">—</div>
                <div class="llp-stat-card__label"><?php esc_html_e( 'Emails Sent', 'lime-light-promotions' ); ?></div>
            </div>
            <div class="llp-stat-card">
                <div class="llp-stat-card__value" id="llp-ea-total-clicked">—</div>
                <div class="llp-stat-card__label"><?php esc_html_e( 'Link Clicks', 'lime-light-promotions' ); ?></div>
            </div>
            <div class="llp-stat-card">
                <div class="llp-stat-card__value" id="llp-ea-click-rate">—</div>
                <div class="llp-stat-card__label"><?php esc_html_e( 'Click Rate', 'lime-light-promotions' ); ?></div>
            </div>
            <div class="llp-stat-card">
                <div class="llp-stat-card__value" id="llp-ea-total-optouts">—</div>
                <div class="llp-stat-card__label"><?php esc_html_e( 'Opt-Outs', 'lime-light-promotions' ); ?></div>
            </div>
        </div>

        <!-- Charts row -->
        <div class="llp-grid llp-grid--2" style="margin-top:20px;">
            <div class="llp-card">
                <h3 class="llp-card__title"><?php esc_html_e( 'Daily Send Volume', 'lime-light-promotions' ); ?></h3>
                <div style="position:relative;height:260px;">
                    <canvas id="llp-ea-timeline-chart"></canvas>
                </div>
            </div>
            <div class="llp-card">
                <h3 class="llp-card__title"><?php esc_html_e( 'Events by Type', 'lime-light-promotions' ); ?></h3>
                <div style="position:relative;height:260px;">
                    <canvas id="llp-ea-type-chart"></canvas>
                </div>
            </div>
        </div>

        <!-- Per-role table -->
        <div class="llp-card" style="margin-top:20px;">
            <h3 class="llp-card__title"><?php esc_html_e( 'Breakdown by Role', 'lime-light-promotions' ); ?></h3>
            <div class="llp-table-wrap">
                <table class="llp-table llp-table--striped" id="llp-ea-role-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Role', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Sent', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Clicked', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Click Rate', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Opt-Outs', 'lime-light-promotions' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="5" style="text-align:center;color:#999;"><?php esc_html_e( 'Loading…', 'lime-light-promotions' ); ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Per-email-type table -->
        <div class="llp-card" style="margin-top:20px;">
            <h3 class="llp-card__title"><?php esc_html_e( 'Breakdown by Email Type', 'lime-light-promotions' ); ?></h3>
            <div class="llp-table-wrap">
                <table class="llp-table llp-table--striped" id="llp-ea-type-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Email Type', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Sent', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Clicked', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Click Rate', 'lime-light-promotions' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="4" style="text-align:center;color:#999;"><?php esc_html_e( 'Loading…', 'lime-light-promotions' ); ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Opt-out breakdown -->
        <div class="llp-card" style="margin-top:20px;">
            <h3 class="llp-card__title"><?php esc_html_e( 'Opt-Outs by Role', 'lime-light-promotions' ); ?></h3>
            <div class="llp-table-wrap">
                <table class="llp-table llp-table--striped" id="llp-ea-optout-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Role', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Unique Opt-Outs', 'lime-light-promotions' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="2" style="text-align:center;color:#999;"><?php esc_html_e( 'Loading…', 'lime-light-promotions' ); ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div><!-- #llp-ea-content -->
</div><!-- .llp-wrap -->

<script>
(function($){
    var timelineChart = null;
    var typeChart     = null;

    var TYPE_LABELS = {
        new_promo:      'New Promo',
        ending_soon:    'Ending Soon',
        abandoned_cart: 'Abandoned Cart',
        digest:         'Digest',
    };

    function loadAnalytics() {
        $('#llp-ea-loading').show();
        $('#llp-ea-content').css('opacity', 0.4);

        $.post(ajaxurl, {
            action:    'llp_email_analytics',
            nonce:     '<?php echo esc_js( wp_create_nonce('llp_nonce') ); ?>',
            date_from: $('#llp-ea-from').val(),
            date_to:   $('#llp-ea-to').val(),
            role:      $('#llp-ea-role').val(),
        }, function(resp) {
            $('#llp-ea-loading').hide();
            $('#llp-ea-content').css('opacity', 1);
            if (!resp.success) return;
            renderAll(resp.data);
        });
    }

    function getEvent(arr, evt) {
        var row = arr.find(function(r){ return r.event === evt; });
        return row ? parseInt(row.cnt) : 0;
    }

    function pct(clicks, sent) {
        if (!sent) return '0%';
        return (clicks / sent * 100).toFixed(1) + '%';
    }

    function renderAll(data) {
        // Summary cards
        var sent    = getEvent(data.totals, 'sent');
        var clicked = getEvent(data.totals, 'clicked');
        var optout  = getEvent(data.totals, 'optout');
        $('#llp-ea-total-sent').text(sent.toLocaleString());
        $('#llp-ea-total-clicked').text(clicked.toLocaleString());
        $('#llp-ea-click-rate').text(pct(clicked, sent));
        $('#llp-ea-total-optouts').text(optout.toLocaleString());

        // By-role table
        var roleMap = {};
        data.by_role.forEach(function(r){
            if (!roleMap[r.role]) roleMap[r.role] = {sent:0,clicked:0,optout:0};
            roleMap[r.role][r.event] = parseInt(r.cnt);
        });
        var roleTbody = '';
        var roleKeys = Object.keys(roleMap);
        if (!roleKeys.length) {
            roleTbody = '<tr><td colspan="5" style="text-align:center;color:#999;">No data</td></tr>';
        } else {
            roleKeys.sort().forEach(function(role){
                var d = roleMap[role];
                roleTbody += '<tr>' +
                    '<td>' + escHtml(role) + '</td>' +
                    '<td>' + (d.sent||0).toLocaleString() + '</td>' +
                    '<td>' + (d.clicked||0).toLocaleString() + '</td>' +
                    '<td>' + pct(d.clicked||0, d.sent||0) + '</td>' +
                    '<td>' + (d.optout||0).toLocaleString() + '</td>' +
                '</tr>';
            });
        }
        $('#llp-ea-role-table tbody').html(roleTbody);

        // By-type table
        var typeMap = {};
        data.by_type.forEach(function(r){
            if (!typeMap[r.email_type]) typeMap[r.email_type] = {sent:0,clicked:0};
            typeMap[r.email_type][r.event] = parseInt(r.cnt);
        });
        var typeTbody = '';
        var typeKeys = Object.keys(typeMap);
        if (!typeKeys.length) {
            typeTbody = '<tr><td colspan="4" style="text-align:center;color:#999;">No data</td></tr>';
        } else {
            typeKeys.sort().forEach(function(t){
                var d = typeMap[t];
                typeTbody += '<tr>' +
                    '<td>' + escHtml(TYPE_LABELS[t] || t) + '</td>' +
                    '<td>' + (d.sent||0).toLocaleString() + '</td>' +
                    '<td>' + (d.clicked||0).toLocaleString() + '</td>' +
                    '<td>' + pct(d.clicked||0, d.sent||0) + '</td>' +
                '</tr>';
            });
        }
        $('#llp-ea-type-table tbody').html(typeTbody);

        // Opt-out table
        var optoutTbody = '';
        if (!data.optouts.length) {
            optoutTbody = '<tr><td colspan="2" style="text-align:center;color:#999;">No opt-outs in this period</td></tr>';
        } else {
            data.optouts.forEach(function(r){
                optoutTbody += '<tr><td>' + escHtml(r.role) + '</td><td>' + parseInt(r.cnt).toLocaleString() + '</td></tr>';
            });
        }
        $('#llp-ea-optout-table tbody').html(optoutTbody);

        // Timeline chart
        var tlLabels = data.timeline.map(function(r){ return r.day; });
        var tlData   = data.timeline.map(function(r){ return parseInt(r.cnt); });
        if (timelineChart) timelineChart.destroy();
        timelineChart = new Chart(document.getElementById('llp-ea-timeline-chart'), {
            type: 'line',
            data: {
                labels: tlLabels,
                datasets: [{
                    label: 'Emails Sent',
                    data:  tlData,
                    borderColor: '#7cb342',
                    backgroundColor: 'rgba(124,179,66,0.1)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 3,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });

        // Type doughnut chart (sent by type)
        var sentByType = {};
        data.by_type.forEach(function(r){
            if (r.event === 'sent') sentByType[r.email_type] = parseInt(r.cnt);
        });
        var typeChartLabels = Object.keys(sentByType).map(function(k){ return TYPE_LABELS[k] || k; });
        var typeChartData   = Object.values(sentByType);
        if (typeChart) typeChart.destroy();
        typeChart = new Chart(document.getElementById('llp-ea-type-chart'), {
            type: 'doughnut',
            data: {
                labels: typeChartLabels,
                datasets: [{
                    data: typeChartData,
                    backgroundColor: ['#7cb342','#1e88e5','#fb8c00','#8e24aa'],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // Auto-load on page ready
    $(function(){
        loadAnalytics();

        $('#llp-ea-filter-form').on('submit', function(e){
            e.preventDefault();
            loadAnalytics();
        });
    });
})(jQuery);
</script>
