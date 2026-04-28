<?php defined( 'ABSPATH' ) || exit;
$site_name  = get_bloginfo( 'name' );
$cart_items = json_decode( $cart->cart_contents, true ) ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{margin:0;padding:0;background:#f3f4f6;font-family:'Segoe UI',Arial,sans-serif;color:#1f2937;}
.wrapper{max-width:600px;margin:32px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);}
.header{background:linear-gradient(135deg,#3b82f6,#6366f1);padding:36px 40px;text-align:center;color:#fff;}
.header h1{margin:0 0 8px;font-size:24px;font-weight:800;}
.body{padding:32px 40px;}
.cart-items{background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;margin:16px 0;}
.cart-item{display:flex;justify-content:space-between;padding:12px 16px;border-bottom:1px solid #e5e7eb;font-size:13px;}
.cart-item:last-child{border-bottom:none;}
.cart-total{background:#f3f4f6;padding:12px 16px;text-align:right;font-weight:700;font-size:15px;}
.cta{display:block;background:#3b82f6;color:#fff;text-decoration:none;padding:14px 28px;border-radius:8px;font-size:16px;font-weight:700;text-align:center;margin:24px 0;}
.promo-box{background:#f0fdf4;border:2px solid #10b981;border-radius:10px;text-align:center;padding:16px;margin:16px 0;}
.promo-box .code{font-size:28px;font-weight:900;color:#065f46;letter-spacing:4px;font-family:monospace;}
.footer{background:#f9fafb;padding:20px 40px;text-align:center;font-size:11px;color:#9ca3af;}
</style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <?php if ($is_followup) : ?>
            <h1>🎁 A Special Gift to Bring You Back!</h1>
            <p>We saved your cart and have a special offer waiting for you.</p>
        <?php else : ?>
            <h1>🛒 You Left Something Behind!</h1>
            <p>Your cart is waiting for you at <?php echo esc_html($site_name); ?></p>
        <?php endif; ?>
    </div>
    <div class="body">
        <?php if ($cart_items) : ?>
        <h3>Your Cart:</h3>
        <div class="cart-items">
            <?php foreach ($cart_items as $item) : ?>
                <div class="cart-item">
                    <span><?php echo esc_html($item['name']); ?> × <?php echo intval($item['quantity']); ?></span>
                    <span>R<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                </div>
            <?php endforeach; ?>
            <div class="cart-total">
                Cart Total: R<?php echo number_format($cart->cart_total, 2); ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($is_followup && $promo) : ?>
        <p>As a thank you for being a valued customer, here's an exclusive discount just for you:</p>
        <div class="promo-box">
            <div style="font-size:12px;font-weight:600;color:#065f46;margin-bottom:4px;">YOUR EXCLUSIVE CODE</div>
            <div class="code"><?php echo esc_html(strtoupper($promo->promo_code)); ?></div>
            <p style="color:#065f46;font-weight:600;margin:8px 0 0;">
                <?php echo $promo->discount_type === 'percentage' ? esc_html($promo->discount_value) . '% OFF' : 'R' . number_format($promo->discount_value, 2) . ' OFF'; ?>
                – valid for 30 days!
            </p>
        </div>
        <?php elseif ($is_followup) : ?>
        <p>We noticed you still haven't completed your purchase. Your items are still waiting!</p>
        <?php endif; ?>

        <a href="<?php echo esc_url($cart_url); ?>" class="cta">
            <?php echo $is_followup ? '🎁 Claim Your Discount & Complete Order' : '👉 Return to My Cart'; ?>
        </a>

        <p style="font-size:13px;color:#6b7280;">If you have any questions, reply to this email and we'll be happy to help.</p>
    </div>
    <div class="footer">
        <p>© <?php echo date('Y'); ?> <?php echo esc_html($site_name); ?>. All rights reserved.</p>
        <p>You received this email because you left items in your cart on our website.</p>
    </div>
</div>
</body>
</html>
