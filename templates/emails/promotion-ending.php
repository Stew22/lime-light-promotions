<?php defined( 'ABSPATH' ) || exit;
$site_name = get_bloginfo( 'name' );
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{margin:0;padding:0;background:#f3f4f6;font-family:'Segoe UI',Arial,sans-serif;color:#1f2937;}
.wrapper{max-width:600px;margin:32px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);}
.header{background:linear-gradient(135deg,#f59e0b,#ef4444);padding:36px 40px;text-align:center;color:#fff;}
.header h1{margin:0 0 8px;font-size:26px;font-weight:800;}
.body{padding:32px 40px;}
.code-box{background:#fef3c7;border:2px dashed #f59e0b;border-radius:10px;text-align:center;padding:20px;margin:20px 0;}
.code-box .code{font-size:32px;font-weight:900;color:#92400e;letter-spacing:4px;font-family:monospace;}
.urgency{background:#fef2f2;border-left:4px solid #ef4444;padding:12px 16px;border-radius:0 8px 8px 0;margin:16px 0;font-size:14px;color:#991b1b;}
.cta{display:block;background:linear-gradient(135deg,#f59e0b,#ef4444);color:#fff;text-decoration:none;padding:14px 28px;border-radius:8px;font-size:16px;font-weight:700;text-align:center;margin:24px 0;}
.footer{background:#f9fafb;padding:20px 40px;text-align:center;font-size:11px;color:#9ca3af;}
</style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>⏰ Hurry! Offer Ending Soon!</h1>
        <p>Don't miss out – this promotion expires on <?php echo esc_html($end_date); ?></p>
    </div>
    <div class="body">
        <h2 style="margin-top:0;"><?php echo esc_html($promo->name); ?></h2>
        <?php if ($promo->description) : ?>
            <p style="color:#4b5563;"><?php echo wp_kses_post($promo->description); ?></p>
        <?php endif; ?>

        <div class="urgency">
            🚨 <strong>This offer ends on <?php echo esc_html($end_date); ?>.</strong> Don't miss your chance!
        </div>

        <?php if ($promo->type !== 'affiliate') : ?>
        <div class="code-box">
            <div style="font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:#92400e;margin-bottom:6px;">Use Code</div>
            <div class="code"><?php echo esc_html(strtoupper($promo->promo_code)); ?></div>
        </div>
        <?php endif; ?>

        <a href="<?php echo esc_url($shop_url); ?>" class="cta">🏃 Shop Now Before It's Gone!</a>
    </div>
    <div class="footer">
        <p>© <?php echo date('Y'); ?> <?php echo esc_html($site_name); ?>. All rights reserved.</p>
    </div>
</div>
</body>
</html>
