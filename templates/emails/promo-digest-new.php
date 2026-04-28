<?php defined( 'ABSPATH' ) || exit;
$site_name = get_bloginfo( 'name' );
$logo_url  = get_site_icon_url( 64 );
$count     = count( $promo_items );
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{margin:0;padding:0;background:#f3f4f6;font-family:'Segoe UI',Arial,sans-serif;color:#1f2937;}
.wrapper{max-width:620px;margin:32px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);}
.header{background:linear-gradient(135deg,#6366f1,#8b5cf6);padding:36px 40px;text-align:center;color:#fff;}
.header h1{margin:0 0 8px;font-size:26px;font-weight:800;}
.header p{margin:0;opacity:.85;font-size:15px;}
.body{padding:28px 40px;}
.promo-card{background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:20px;margin:0 0 20px;}
.promo-card h3{margin:0 0 8px;font-size:17px;font-weight:700;color:#1f2937;}
.promo-card p{margin:0 0 12px;font-size:13px;color:#4b5563;}
.code-box{background:#f5f3ff;border:2px dashed #c4b5fd;border-radius:8px;text-align:center;padding:14px 20px;margin:12px 0;}
.code-box .label{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:#7c3aed;margin-bottom:4px;}
.code-box .code{font-size:28px;font-weight:900;color:#4c1d95;letter-spacing:4px;font-family:monospace;}
.badge{display:inline-block;background:#d1fae5;color:#065f46;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;margin-top:6px;}
.expiry{color:#ef4444;font-size:12px;margin:6px 0 0;}
.cta{display:inline-block;background:#6366f1;color:#fff;text-decoration:none;padding:10px 22px;border-radius:8px;font-size:14px;font-weight:700;margin-top:12px;}
.footer{background:#f9fafb;padding:20px 40px;text-align:center;font-size:11px;color:#9ca3af;border-top:1px solid #e5e7eb;}
.footer a{color:#9ca3af;}
</style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <?php if ( $logo_url ) : ?><img src="<?php echo esc_url( $logo_url ); ?>" alt="" style="width:48px;border-radius:8px;margin-bottom:12px;"><br><?php endif; ?>
        <h1>🎉 <?php echo $count === 1 ? esc_html__( 'New Promotion is LIVE!', 'lime-light-promotions' ) : sprintf( esc_html__( '%d New Promotions Are LIVE!', 'lime-light-promotions' ), $count ); ?></h1>
        <p><?php echo esc_html( $site_name ); ?> – <?php esc_html_e( 'Special offers just for you', 'lime-light-promotions' ); ?></p>
    </div>
    <div class="body">
        <p style="margin-top:0;color:#4b5563;"><?php esc_html_e( 'The following promotions are now active. Use the codes at checkout to claim your discount.', 'lime-light-promotions' ); ?></p>

        <?php foreach ( $promo_items as $item ) :
            $promo    = $item['promo'];
            $shop_url = $item['shop_url'];
        ?>
        <div class="promo-card">
            <h3><?php echo esc_html( $promo->name ); ?></h3>
            <?php if ( $promo->description ) : ?>
                <p><?php echo wp_kses_post( $promo->description ); ?></p>
            <?php endif; ?>

            <?php if ( $promo->type !== 'affiliate' ) : ?>
            <div class="code-box">
                <div class="label"><?php esc_html_e( 'Promotion Code', 'lime-light-promotions' ); ?></div>
                <div class="code"><?php echo esc_html( strtoupper( $promo->promo_code ) ); ?></div>
                <?php if ( $promo->type === 'buy_x_get_y' ) : ?>
                    <div class="badge">Buy <?php echo intval( $promo->buy_quantity ); ?> – Get <?php echo intval( $promo->get_quantity ); ?> FREE</div>
                <?php elseif ( $promo->discount_value > 0 ) : ?>
                    <div class="badge"><?php echo $promo->discount_type === 'percentage' ? esc_html( $promo->discount_value ) . '% OFF' : 'R' . number_format( $promo->discount_value, 2 ) . ' OFF'; ?></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ( ! $promo->is_unlimited && $promo->end_date ) : ?>
                <div class="expiry">⏰ <?php esc_html_e( 'Offer ends:', 'lime-light-promotions' ); ?> <strong><?php echo esc_html( date_i18n( 'd F Y', strtotime( $promo->end_date ) ) ); ?></strong></div>
            <?php endif; ?>

            <a href="<?php echo esc_url( $shop_url ); ?>" class="cta">🛍 <?php esc_html_e( 'Shop Now', 'lime-light-promotions' ); ?></a>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="footer">
        <p>
            <?php echo esc_html( $site_name ); ?> &copy; <?php echo date( 'Y' ); ?><br>
            <?php esc_html_e( 'You received this because you are a customer of', 'lime-light-promotions' ); ?> <?php echo esc_html( $site_name ); ?>.<br>
            <a href="<?php echo esc_url( $unsubscribe_url ); ?>"><?php esc_html_e( 'Unsubscribe from promotional emails', 'lime-light-promotions' ); ?></a>
        </p>
    </div>
</div>
</body>
</html>
