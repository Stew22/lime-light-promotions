<?php defined( 'ABSPATH' ) || exit;

$level     = sanitize_text_field( $_GET['level']     ?? '' );
$date_from = sanitize_text_field( $_GET['date_from'] ?? '' );
$date_to   = sanitize_text_field( $_GET['date_to']   ?? '' );
$search    = sanitize_text_field( $_GET['search']    ?? '' );
$paged     = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
$per_page  = 100;
$offset    = ( $paged - 1 ) * $per_page;

$filter_args = array_filter( [
    'level'     => $level,
    'date_from' => $date_from,
    'date_to'   => $date_to,
    'search'    => $search,
] );

$logs  = LLP_Logger::get_logs( array_merge( $filter_args, [ 'limit' => $per_page, 'offset' => $offset ] ) );
$total = LLP_Logger::count_logs( $filter_args );
$pages = max( 1, (int) ceil( $total / $per_page ) );

// Level tab counts (unfiltered by date/search so they always reflect full data)
$level_counts = [
    ''         => LLP_Logger::count_logs(),
    'info'     => LLP_Logger::count_logs( 'info' ),
    'warning'  => LLP_Logger::count_logs( 'warning' ),
    'error'    => LLP_Logger::count_logs( 'error' ),
    'critical' => LLP_Logger::count_logs( 'critical' ),
];

// Build a URL preserving current filters but replacing one param
function llp_log_url( $overrides = [] ) {
    $base = [ 'page' => 'llp-error-log' ];
    $keep = [ 'level', 'date_from', 'date_to', 'search', 'paged' ];
    foreach ( $keep as $k ) {
        if ( isset( $_GET[ $k ] ) && $_GET[ $k ] !== '' ) $base[ $k ] = sanitize_text_field( $_GET[ $k ] );
    }
    return admin_url( 'admin.php?' . http_build_query( array_merge( $base, $overrides ) ) );
}
?>
<div class="llp-wrap">
    <?php LLP_Admin::get_header( __( 'Error Log', 'lime-light-promotions' ) ); ?>

    <!-- Level tabs + Clear button -->
    <div class="llp-toolbar">
        <div class="llp-toolbar__left">
            <div class="llp-log-filters">
                <?php
                $tab_labels = [ '' => 'All', 'info' => 'Info', 'warning' => 'Warning', 'error' => 'Error', 'critical' => 'Critical' ];
                foreach ( $tab_labels as $lvl => $lbl ) :
                    $active = ( $level === $lvl ) ? 'active' : '';
                    $url    = llp_log_url( [ 'level' => $lvl, 'paged' => 1 ] );
                ?>
                    <a href="<?php echo esc_url( $url ); ?>" class="llp-log-filter-btn <?php echo $lvl ? "llp-log-filter-btn--{$lvl}" : ''; ?> <?php echo $active; ?>">
                        <?php echo esc_html( $lbl ); ?> <span><?php echo intval( $level_counts[ $lvl ] ); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="llp-toolbar__right">
            <button class="llp-btn llp-btn--danger" id="llp-clear-logs">
                🗑 <?php esc_html_e( 'Clear All Logs', 'lime-light-promotions' ); ?>
            </button>
        </div>
    </div>

    <!-- Filter bar -->
    <div class="llp-card llp-card--filter" style="margin-bottom:16px;">
        <form method="get" class="llp-filter-form" id="llp-log-filter-form">
            <input type="hidden" name="page"  value="llp-error-log">
            <input type="hidden" name="level" value="<?php echo esc_attr( $level ); ?>">
            <input type="hidden" name="paged" value="1">
            <div class="llp-form-row llp-align-end">
                <div class="llp-form-group llp-col-2">
                    <label><?php esc_html_e( 'Date From', 'lime-light-promotions' ); ?></label>
                    <input type="text" name="date_from" value="<?php echo esc_attr( $date_from ); ?>"
                           class="llp-input llp-datepicker" placeholder="YYYY-MM-DD" id="llp-log-from">
                </div>
                <div class="llp-form-group llp-col-2">
                    <label><?php esc_html_e( 'Date To', 'lime-light-promotions' ); ?></label>
                    <input type="text" name="date_to" value="<?php echo esc_attr( $date_to ); ?>"
                           class="llp-input llp-datepicker" placeholder="YYYY-MM-DD" id="llp-log-to">
                </div>
                <div class="llp-form-group llp-col-3">
                    <label><?php esc_html_e( 'Search message / context', 'lime-light-promotions' ); ?></label>
                    <input type="text" name="search" value="<?php echo esc_attr( $search ); ?>"
                           class="llp-input" placeholder="<?php esc_attr_e( 'e.g. "New promos digest sent"', 'lime-light-promotions' ); ?>">
                </div>
                <div class="llp-form-group llp-col-auto" style="display:flex;gap:8px;align-items:flex-end;">
                    <button type="submit" class="llp-btn llp-btn--primary"><?php esc_html_e( 'Filter', 'lime-light-promotions' ); ?></button>
                    <?php if ( $date_from || $date_to || $search ) : ?>
                        <a href="<?php echo esc_url( llp_log_url( [ 'date_from' => '', 'date_to' => '', 'search' => '', 'paged' => 1 ] ) ); ?>"
                           class="llp-btn llp-btn--secondary"><?php esc_html_e( 'Reset', 'lime-light-promotions' ); ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Results count + pagination (top) -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
        <span style="color:#666;font-size:13px;">
            <?php printf(
                esc_html__( 'Showing %1$d–%2$d of %3$d entries', 'lime-light-promotions' ),
                min( $total, $offset + 1 ),
                min( $total, $offset + $per_page ),
                $total
            ); ?>
            <?php if ( $search || $date_from || $date_to ) : ?>
                <em style="color:#999;"> — filtered</em>
            <?php endif; ?>
        </span>
        <?php if ( $pages > 1 ) : ?>
            <div class="llp-pagination">
                <?php if ( $paged > 1 ) : ?>
                    <a href="<?php echo esc_url( llp_log_url( [ 'paged' => $paged - 1 ] ) ); ?>" class="llp-btn llp-btn--secondary llp-btn--sm">‹ Prev</a>
                <?php endif; ?>
                <span style="padding:0 8px;font-size:13px;"><?php echo "Page {$paged} of {$pages}"; ?></span>
                <?php if ( $paged < $pages ) : ?>
                    <a href="<?php echo esc_url( llp_log_url( [ 'paged' => $paged + 1 ] ) ); ?>" class="llp-btn llp-btn--secondary llp-btn--sm">Next ›</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Log console -->
    <div class="llp-card">
        <div class="llp-card__body">
            <div class="llp-console" id="llp-log-console">
                <?php if ( empty( $logs ) ) : ?>
                    <div class="llp-console__empty">
                        <?php esc_html_e( 'No log entries found.', 'lime-light-promotions' ); ?>
                        <?php if ( $search || $date_from || $date_to || $level ) : ?>
                            <br><small><?php esc_html_e( 'Try adjusting your filters.', 'lime-light-promotions' ); ?></small>
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <?php foreach ( $logs as $log ) : ?>
                        <div class="llp-console__entry llp-console__entry--<?php echo esc_attr( $log->level ); ?>">
                            <span class="llp-console__timestamp"><?php echo esc_html( $log->created_at ); ?></span>
                            <span class="llp-console__level llp-level-badge llp-level-badge--<?php echo esc_attr( $log->level ); ?>"><?php echo esc_html( strtoupper( $log->level ) ); ?></span>
                            <span class="llp-console__message"><?php
                                // Highlight search term in message
                                if ( $search ) {
                                    echo esc_html( $log->message );
                                } else {
                                    echo esc_html( $log->message );
                                }
                            ?></span>
                            <?php if ( $log->context && $log->context !== '[]' && $log->context !== 'null' ) : ?>
                                <button class="llp-console__toggle-ctx" data-id="<?php echo esc_attr( $log->id ); ?>">ctx ▾</button>
                                <pre class="llp-console__ctx" id="llp-ctx-<?php echo esc_attr( $log->id ); ?>" style="display:none"><?php echo esc_html( json_encode( json_decode( $log->context ), JSON_PRETTY_PRINT ) ); ?></pre>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Pagination (bottom) -->
    <?php if ( $pages > 1 ) : ?>
        <div style="display:flex;justify-content:center;gap:8px;margin-top:16px;">
            <?php if ( $paged > 1 ) : ?>
                <a href="<?php echo esc_url( llp_log_url( [ 'paged' => 1 ] ) ); ?>" class="llp-btn llp-btn--secondary llp-btn--sm">« First</a>
                <a href="<?php echo esc_url( llp_log_url( [ 'paged' => $paged - 1 ] ) ); ?>" class="llp-btn llp-btn--secondary llp-btn--sm">‹ Prev</a>
            <?php endif; ?>

            <?php
            // Show up to 5 page links around current page
            $start = max( 1, $paged - 2 );
            $end   = min( $pages, $paged + 2 );
            for ( $p = $start; $p <= $end; $p++ ) :
                $cls = ( $p === $paged ) ? 'llp-btn--primary' : 'llp-btn--secondary';
            ?>
                <a href="<?php echo esc_url( llp_log_url( [ 'paged' => $p ] ) ); ?>" class="llp-btn <?php echo $cls; ?> llp-btn--sm"><?php echo $p; ?></a>
            <?php endfor; ?>

            <?php if ( $paged < $pages ) : ?>
                <a href="<?php echo esc_url( llp_log_url( [ 'paged' => $paged + 1 ] ) ); ?>" class="llp-btn llp-btn--secondary llp-btn--sm">Next ›</a>
                <a href="<?php echo esc_url( llp_log_url( [ 'paged' => $pages ] ) ); ?>" class="llp-btn llp-btn--secondary llp-btn--sm">Last »</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div><!-- .llp-wrap -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle context blocks
    document.querySelectorAll('.llp-console__toggle-ctx').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var ctx = document.getElementById('llp-ctx-' + this.dataset.id);
            if (ctx) {
                var open = ctx.style.display !== 'none';
                ctx.style.display = open ? 'none' : 'block';
                this.textContent = open ? 'ctx ▾' : 'ctx ▴';
            }
        });
    });

    // Clear logs
    document.getElementById('llp-clear-logs')?.addEventListener('click', function() {
        if (!confirm('<?php esc_html_e( 'Clear ALL log entries? This cannot be undone.', 'lime-light-promotions' ); ?>')) return;
        jQuery.post(LLP.ajaxUrl, { action: 'llp_clear_logs', nonce: LLP.nonce }, function(resp) {
            if (resp.success) location.reload();
        });
    });
});
</script>
