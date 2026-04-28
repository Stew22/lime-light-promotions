# Lime Light Promotions

Advanced WooCommerce promotions and coupon management plugin with analytics, abandoned cart recovery, AI-powered coupon recommendations, and a modern admin dashboard.

## Features

- **Promotion Management** — Create, schedule, and manage WooCommerce coupons and promotional campaigns from a dedicated admin panel
- **Abandoned Cart Recovery** — Detects carts abandoned by logged-in users and triggers automated follow-up emails with personalised coupon codes
- **Analytics Dashboard** — Tracks coupon usage, conversion rates, revenue attributed to promotions, and customer engagement metrics
- **AI-Powered Recommendations** — Suggests optimal discount amounts and promotion timing based on purchase history and cart behaviour
- **Email Campaigns** — Send targeted promotional emails to customer segments directly from the plugin admin
- **Scheduled Promotions** — Set start/end dates for automatic promotion activation and deactivation
- **Role-Based Targeting** — Restrict promotions to specific WordPress user roles or CommerceBuild customer groups
- **Template Editor** — Customise promotional email templates with a visual editor

## Requirements

- WordPress 5.8+
- PHP 7.4+
- WooCommerce 6.0+

## Installation

1. Upload the `lime-light-promotions` folder to `/wp-content/plugins/`
2. Activate via **Plugins → Installed Plugins**
3. Go to **Lime Light Tool Box → Promotions** in the WordPress admin sidebar

## Plugin Structure

```
lime-light-promotions/
├── admin/
│   ├── class-llp-admin.php         — Admin panel controller
│   ├── css/llp-admin.css           — Admin styles
│   └── css/llp-template-editor.css — Template editor styles
├── includes/
│   ├── class-llp-abandoned-cart.php  — Abandoned cart detection and recovery
│   ├── class-llp-activator.php       — Activation/deactivation hooks
│   └── class-llp-analytics.php       — Promotion analytics engine
├── public/                           — Front-end assets
├── templates/                        — Email template files
└── lime-light-promotions.php         — Plugin bootstrap
```

## Configuration

### Abandoned Cart Recovery
Configure the delay before an abandoned cart email is sent, the coupon discount amount, and the email template in **Promotions → Abandoned Cart** settings.

### Analytics
View promotion performance under **Promotions → Analytics**. Metrics include total coupon uses, revenue impact, and per-promotion conversion rates.

## Author

Domonique Dantu
