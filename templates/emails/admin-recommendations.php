<?php defined( 'ABSPATH' ) || exit; ?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8">
<style>
body{margin:0;padding:0;background:#f3f4f6;font-family:'Segoe UI',Arial,sans-serif;color:#1f2937;}
.wrapper{max-width:640px;margin:32px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);}
.header{background:linear-gradient(135deg,#1f2937,#374151);padding:28px 36px;color:#fff;}
.header h1{margin:0;font-size:20px;}
.body{padding:28px 36px;}
.insight{padding:14px 16px;border-radius:8px;margin-bottom:12px;border-left:4px solid;}
.insight--high{background:#fef2f2;border-color:#ef4444;}
.insight--medium{background:#fffbeb;border-color:#f59e0b;}
.insight--low{background:#f0fdf4;border-color:#10b981;}
.insight strong{display:block;margin-bottom:4px;font-size:14px;}
.insight p{margin:0;font-size:13px;color:#4b5563;}
.cta{display:block;background:#6366f1;color:#fff;text-decoration:none;padding:12px 24px;border-radius:8px;font-size:14px;font-weight:700;text-align:center;margin:20px 0;}
.footer{background:#f9fafb;padding:16px 36px;text-align:center;font-size:11px;color:#9ca3af;}
</style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>📊 Lime Light Promotions – Insights & Recommendations</h1>
        <p style="margin:6px 0 0;opacity:.7;font-size:13px;"><?php echo esc_html($site_name); ?> · <?php echo esc_html(date_i18n('d F Y')); ?></p>
    </div>
    <div class="body">
        <p>Here are your latest promotion insights and recommendations:</p>

        <?php foreach ($recommendations as $rec) : ?>
            <div class="insight insight--<?php echo esc_attr($rec['priority'] ?? 'medium'); ?>">
                <strong><?php echo esc_html($rec['title']); ?></strong>
                <p><?php echo wp_kses_post($rec['message']); ?></p>
            </div>
        <?php endforeach; ?>

        <a href="<?php echo esc_url(admin_url('admin.php?page=llp-dashboard')); ?>" class="cta">View Full Dashboard →</a>
    </div>
    <div class="footer">
        <p>Automated notification from Lime Light Promotions plugin.</p>
    </div>
</div>
</body>
</html>
