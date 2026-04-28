<?php defined( 'ABSPATH' ) || exit;
$site_name = get_bloginfo( 'name' );
$logo_url  = get_site_icon_url( 64 );
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{margin:0;padding:0;background:#f3f4f6;font-family:'Segoe UI',Arial,sans-serif;color:#1f2937;}
.wrapper{max-width:600px;margin:32px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);}
.header{background:linear-gradient(135deg,#6366f1,#8b5cf6);padding:36px 40px;text-align:center;color:#fff;}
.header h1{margin:0 0 8px;font-size:26px;font-weight:800;}
.header p{margin:0;opacity:.85;font-size:15px;}
.body{padding:32px 40px;}
.promo-code-box{background:#f5f3ff;border:2px dashed #c4b5fd;border-radius:10px;text-align:center;padding:20px;margin:20px 0;}
.promo-code-box .label{font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:#7c3aed;margin-bottom:6px;}
.promo-code-box .code{font-size:36px;font-weight:900;color:#4c1d95;letter-spacing:5px;font-family:monospace;}
.cta{display:block;background:#6366f1;color:#fff;text-decoration:none;padding:14px 28px;border-radius:8px;font-size:16px;font-weight:700;text-align:center;margin:24px 0;}
.products{margin:20px 0;}
.products h3{font-size:16px;margin-bottom:12px;}
.product-list{display:flex;gap:12px;flex-wrap:wrap;}
.product-item{background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:10px;font-size:12px;text-align:center;min-width:80px;}
.footer{background:#f9fafb;padding:20px 40px;text-align:center;font-size:11px;color:#9ca3af;}
.badge{display:inline-block;background:#d1fae5;color:#065f46;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:600;}
</style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <?php if ($logo_url) : ?><img src="<?php echo esc_url($logo_url); ?>" alt="" style="width:48px;border-radius:8px;margin-bottom:12px;"><br><?php endif; ?>
        <h1>🎉 New Promotion is LIVE!</h1>
        <p><?php echo esc_html($site_name); ?> – Special offer just for you</p>
    </div>
    <div class="body">
        <h2 style="margin-top:0;"><?php echo esc_html($promo->name); ?></h2>
        <?php if ($promo->description) : ?>
            <p style="color:#4b5563;"><?php echo wp_kses_post($promo->description); ?></p>
        <?php endif; ?>

        <?php if ($promo->type !== 'affiliate') : ?>
        <div class="promo-code-box">
            <div class="label">Your Promotion Code</div>
            <div class="code"><?php echo esc_html(strtoupper($promo->promo_code)); ?></div>
            <?php if ($promo->type === 'buy_x_get_y') : ?>
                <p style="color:#7c3aed;font-weight:600;margin:8px 0 0;">Buy <?php echo intval($promo->buy_quantity); ?> – Get <?php echo intval($promo->get_quantity); ?> FREE!</p>
            <?php elseif ($promo->discount_type === 'percentage') : ?>
                <span class="badge"><?php echo esc_html($promo->discount_value); ?>% OFF</span>
            <?php else : ?>
                <span class="badge">R<?php echo number_format($promo->discount_value, 2); ?> OFF</span>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!$promo->is_unlimited && $promo->end_date) : ?>
            <p style="color:#ef4444;font-size:13px;">⏰ Offer ends: <strong><?php echo esc_html(date_i18n('d F Y', strtotime($promo->end_date))); ?></strong></p>
        <?php endif; ?>

        <a href="<?php echo esc_url($shop_url); ?>" class="cta">🛍 Shop the Sale Now</a>

        <?php if (!empty($products)) : ?>
        <div class="products">
            <h3>Featured Products on Promotion:</h3>
            <div class="product-list">
                <?php foreach (array_slice($products, 0, 6) as $prod) :
                    $pid = wc_get_product_id_by_sku($prod->sku);
                    $p   = $pid ? wc_get_product($pid) : null;
                ?>
                    <div class="product-item">
                        <?php if ($p) : ?>
                            <div style="font-weight:600;"><?php echo esc_html(wp_trim_words($p->get_name(), 4)); ?></div>
                            <div style="color:#6366f1;"><?php echo wp_kses_post($p->get_price_html()); ?></div>
                        <?php else : ?>
                            <div><code><?php echo esc_html($prod->sku); ?></code></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div class="footer">
        <p>You received this because you are a customer of <?php echo esc_html($site_name); ?>.<br>
        © <?php echo date('Y'); ?> <?php echo esc_html($site_name); ?>. All rights reserved.</p>
    </div>
</div>
</body>
</html>
