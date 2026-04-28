<?php defined( 'ABSPATH' ) || exit; ?>
<div class="llp-wrap">
    <?php LLP_Admin::get_header( __( 'Help & Tutorial', 'lime-light-promotions' ) ); ?>

    <!-- Intro -->
    <div class="llp-card" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;">
        <div class="llp-card__body" style="display:flex;align-items:center;gap:24px;">
            <div style="font-size:60px;">🚀</div>
            <div>
                <h2 style="margin:0 0 6px;color:#fff;">Welcome to Lime Light Promotions</h2>
                <p style="margin:0;opacity:.9;">Follow this guide to set up your first promotion in minutes. Use the tabs below to learn each feature.</p>
            </div>
        </div>
    </div>

    <!-- Tutorial tabs -->
    <div class="llp-card" id="llp-help-card">
        <div class="llp-card__body">
            <div class="llp-tabs" style="margin-bottom:28px;">
                <button type="button" class="llp-tab llp-tab--active" data-tab="quickstart">⚡ Quick Start</button>
                <button type="button" class="llp-tab" data-tab="promotions">🎯 Promotions</button>
                <button type="button" class="llp-tab" data-tab="products">📦 Products & SKUs</button>
                <button type="button" class="llp-tab" data-tab="analytics">📊 Analytics</button>
                <button type="button" class="llp-tab" data-tab="abandoned">🛒 Abandoned Cart</button>
                <button type="button" class="llp-tab" data-tab="shortcodes">🔧 Shortcodes</button>
                <button type="button" class="llp-tab" data-tab="growth">🚀 Grow Basket Size</button>
                <button type="button" class="llp-tab" data-tab="faq">❓ FAQ</button>
            </div>

            <!-- ══ Quick Start ══════════════════════════════════════════════ -->
            <div class="llp-tab-panel llp-tab-panel--active" data-panel="quickstart">
                <h3><?php esc_html_e('Set up your first promotion in 5 steps', 'lime-light-promotions'); ?></h3>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">1</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Go to Promotions → New Promotion', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('Click the "+ New Promotion" button from the Promotions page. This opens the Promotion Builder modal.', 'lime-light-promotions'); ?></p>
                        <a href="<?php echo admin_url('admin.php?page=llp-promotions'); ?>" class="llp-btn llp-btn--primary llp-btn--sm" style="margin-top:8px;display:inline-flex;">Go to Promotions →</a>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">2</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Fill in Basic Info', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('Enter a promotion name, a unique promo code (e.g. HAIR6FREE), an optional Sage code for your accounting system, and a description that will be displayed to customers. Choose the promotion type:', 'lime-light-promotions'); ?></p>
                        <ul style="margin:8px 0 0 20px;font-size:13px;color:#4b5563;">
                            <li><strong>Discount</strong> – percentage or fixed rand off</li>
                            <li><strong>Amount</strong> – discount after a minimum spend</li>
                            <li><strong>Buy X Get Y Free</strong> – add qualifying items, get free items</li>
                            <li><strong>Affiliate</strong> – no discount, tracking only</li>
                            <li><strong>Tiered Volume</strong> – buy-more-save-more quantity tiers</li>
                            <li><strong>Gift with Purchase</strong> – free gift auto-added at spend threshold</li>
                            <li><strong>Bundle Discount</strong> – all specified SKUs must be in cart together</li>
                            <li><strong>Free Shipping</strong> – removes shipping cost on code apply</li>
                            <li><strong>Loyalty Reward</strong> – discount valid only on Nth order</li>
                            <li><strong>Referral</strong> – new customer discount + referrer auto-reward</li>
                            <li><strong>MOQ Reward</strong> – flat reward when minimum order quantity is hit</li>
                            <li><strong>Spend &amp; Save</strong> – tiered discount by cart value (Rand)</li>
                            <li><strong>Event Code</strong> – short-lived trade show code, single use per email</li>
                            <li><strong>Buy X Pay Y</strong> – buy X, cheapest units auto-discounted so you only pay for Y</li>
                            <li><strong>Buy Combo Get Y</strong> – buy set quantities from multiple product groups, earn free items</li>
                            <li><strong>Brand Spend GWP</strong> – spend threshold on brand SKUs triggers a free gift</li>
                            <li><strong>Cross-sell Discount</strong> – trigger SKU in cart → target SKUs get discounted</li>
                            <li><strong>Category Discount</strong> – % off all products in selected WooCommerce categories</li>
                            <li><strong>Flash Sale</strong> – discount active only on set days/times</li>
                            <li><strong>Exact Quantity Deal</strong> – discount only at a precise qualifying item count</li>
                            <li><strong>Cashback / Store Credit</strong> – post-order reward coupon emailed automatically</li>
                            <li><strong>Birthday Discount</strong> – discount valid only in customer's birthday month</li>
                            <li><strong>Progressive Loyalty</strong> – tiered discount by lifetime order count</li>
                            <li><strong>Deposit / Pre-order</strong> – customer pays deposit %, balance recorded on order</li>
                            <li><strong>Auto Sample</strong> – free sample auto-added by trigger rule, no code needed</li>
                        </ul>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">3</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Set Discount & Usage Rules', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('Under the Discount tab, set the discount type (%), amount, minimum cart value, and usage limits. You can allow single-use per email, first-order only, or unlimited use.', 'lime-light-promotions'); ?></p>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">4</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Assign Products', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('Under the Products tab, paste or import SKU codes. For Buy X Get Y, also paste the free item SKUs. You can exclude specific SKUs from the promotion. Upload a CSV file with one SKU per row.', 'lime-light-promotions'); ?></p>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">5</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Set Schedule & Save', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('Under the Schedule tab, set a start and end date, or tick "Unlimited" for no expiry. Click Save — the promotion is instantly synced to WooCommerce and customer emails are sent automatically.', 'lime-light-promotions'); ?></p>
                    </div>
                </div>

                <div style="background:#f0fdf4;border:1px solid #6ee7b7;border-radius:10px;padding:16px;margin-top:20px;">
                    <strong>✅ That's it!</strong> Your promotion is live. Use the shortcodes below to display it on your product pages and homepage.
                </div>
            </div>

            <!-- ══ Promotions ═══════════════════════════════════════════════ -->
            <div class="llp-tab-panel" data-panel="promotions">
                <h3><?php esc_html_e('Promotion Types Explained', 'lime-light-promotions'); ?></h3>

                <table class="llp-table">
                    <thead><tr><th>Type</th><th>How it works</th><th>Example</th></tr></thead>
                    <tbody>
                        <tr>
                            <td><strong>🏷️ Discount</strong></td>
                            <td>Percentage or fixed Rand off the cart or specific products. Apply a coupon code at checkout.</td>
                            <td>10% off all hair colours with code HAIR10.</td>
                        </tr>
                        <tr>
                            <td><strong>🛒 Min Spend</strong></td>
                            <td>Discount activates only when the cart total meets a minimum threshold.</td>
                            <td>R50 off when you spend over R500.</td>
                        </tr>
                        <tr>
                            <td><strong>🎁 Buy X Get Y</strong></td>
                            <td>Customer buys X qualifying items and picks a free item from the free items list. Free item added at R0.</td>
                            <td>Buy 6 hair colours → choose 1 peroxide free.</td>
                        </tr>
                        <tr>
                            <td><strong>🔗 Affiliate</strong></td>
                            <td>No discount. Tracking code only — records which referrer drove the order for commission or reporting.</td>
                            <td>Code BLOGGERJANE tracks referrals.</td>
                        </tr>
                        <tr>
                            <td><strong>📊 Tiered Volume</strong></td>
                            <td>Buy-more-save-more. You define price break tiers (e.g. 1–5 = standard, 6–11 = 5% off, 12+ = 10% off). Discount is applied automatically as a cart fee when the qualifying quantity is reached.</td>
                            <td>6+ units = 5% off, 12+ units = 10% off, 24+ = 15% off.</td>
                        </tr>
                        <tr>
                            <td><strong>🎀 Gift with Purchase</strong></td>
                            <td>A free gift SKU is <em>automatically added to cart</em> when the cart subtotal reaches the threshold. No code needed — it fires on every qualifying cart. Optionally, a code can also be used to trigger it manually.</td>
                            <td>Spend R750 → free travel pouch auto-added.</td>
                        </tr>
                        <tr>
                            <td><strong>📦 Bundle Discount</strong></td>
                            <td>All specified qualifying SKUs must be in the cart together before the discount applies. Great for cross-sell sets.</td>
                            <td>Buy Colour + Developer + Gloves → 12% off the bundle.</td>
                        </tr>
                        <tr>
                            <td><strong>🚚 Free Shipping</strong></td>
                            <td>Removes the shipping cost when the code is applied. No product discount. Can be combined with a min-spend requirement.</td>
                            <td>Free delivery on orders over R300.</td>
                        </tr>
                        <tr>
                            <td><strong>⭐ Loyalty Reward</strong></td>
                            <td>Code is only valid on the customer's Nth order (e.g. 5th). Tracks order count by email, with optional monthly or yearly window. Combine with "Single Use" to prevent multiple redemptions.</td>
                            <td>15% off on your 5th order ever.</td>
                        </tr>
                        <tr>
                            <td><strong>🤝 Referral</strong></td>
                            <td>A code assigned to a specific referrer. A new customer uses it for their first order and gets a discount. Once their order completes, a reward code is <em>automatically generated and emailed</em> to the referrer.</td>
                            <td>Customer Jane shares JANE10 — friend gets 10% off first order, Jane gets R50 reward.</td>
                        </tr>
                        <tr>
                            <td><strong>📦 MOQ Reward</strong></td>
                            <td>Flat reward (% or fixed off) triggered when the order quantity hits a minimum threshold in a single order. Unlike Tiered Volume there is only one reward level — you either hit the MOQ or you don't. Great for trade accounts with a volume floor.</td>
                            <td>Order 50+ units of any colour → flat 8% off the whole cart.</td>
                        </tr>
                        <tr>
                            <td><strong>💳 Spend &amp; Save</strong></td>
                            <td>Tiered discounts based on cart <em>value</em> (not quantity). Each tier specifies a Rand spend range and the discount that applies. Ideal for mixed carts where unit count is less meaningful than total spend.</td>
                            <td>Spend R500–R999 = 5% off, R1000–R1999 = 10% off, R2000+ = 15% off.</td>
                        </tr>
                        <tr>
                            <td><strong>🎪 Event Code</strong></td>
                            <td>A short-lived, single-use-per-email code designed for trade shows, expos, or events. Enforces role restriction and a tight expiry window. Analytics track which event attendees converted so you can calculate event ROI directly in the plugin.</td>
                            <td>BEAUTYEXPO2026 — 10% off, wholesale role only, expires 72 hours after the show.</td>
                        </tr>
                        <tr>
                            <td><strong>💰 Buy X Pay Y</strong></td>
                            <td>Customer adds X qualifying items to the cart but only pays for Y — the cheapest units are automatically discounted as a cart fee. No free item selection required; the saving is calculated instantly. Enable "Allow Stacking" to repeat the discount for every additional set (e.g. Buy 6 Pay 4 → 2 items free, Buy 9 Pay 6 → 4 items free).</td>
                            <td>Buy 3 pay for 2 — cheapest item is automatically deducted.</td>
                        </tr>
                        <tr>
                            <td><strong>🧩 Buy Combo Get Y</strong></td>
                            <td>Customer must buy specific quantities from two or more separate product groups (e.g. 3 colours AND 1 developer) to unlock free items. Each qualifying group has its own required quantity and SKU list. Free items are selected by the customer using the standard free item selector. Ideal for brand combo deals.</td>
                            <td>Buy 3 Wella colours + 1 Wella developer → choose 1 Wella shampoo free.</td>
                        </tr>
                        <tr>
                            <td><strong>🏷️🎁 Brand Spend GWP</strong></td>
                            <td>A free gift is auto-added to cart when the customer's spend on a specific brand's SKUs reaches a threshold — not the full cart value. Add qualifying brand SKUs in the Products tab and set the threshold. The free gift is auto-added and zeroed out like a standard GWP.</td>
                            <td>Spend R500 on Wella products → free Wella travel kit auto-added.</td>
                        </tr>
                        <tr>
                            <td><strong>↔️ Cross-sell Discount</strong></td>
                            <td>Discounts a set of "target" products only when one or more qualifying "trigger" SKUs are already in the cart. The qualifying SKUs are the triggers; Target SKUs are what gets discounted. Applies as a cart fee automatically.</td>
                            <td>Add any Wella colour → 15% off all Wella developers (target SKUs).</td>
                        </tr>
                        <tr>
                            <td><strong>🗂️ Category Discount</strong></td>
                            <td>Discounts all products from selected WooCommerce categories without needing individual SKUs. Choose categories in the Products step. Applied as an automatic cart fee when qualifying category items are in the cart.</td>
                            <td>10% off everything in the "Hair Colours" category.</td>
                        </tr>
                        <tr>
                            <td><strong>⚡ Flash Sale</strong></td>
                            <td>Time-limited discount that only activates on specific days of the week and/or within a set time window. Validates at coupon apply and auto-applies/removes as the window opens and closes. Great for same-day trade specials.</td>
                            <td>Every Wednesday 9am–1pm — 20% off qualifying SKUs with code FLASHWED.</td>
                        </tr>
                        <tr>
                            <td><strong>🎯 Exact Quantity Deal</strong></td>
                            <td>Discount applies only when the cart contains an <em>exact</em> quantity of qualifying items (not a minimum — exactly that number). Applied as a cart fee. Useful for enforcing specific pack deals.</td>
                            <td>Buy exactly 12 colours → 10% off. 11 or 13 items? No discount.</td>
                        </tr>
                        <tr>
                            <td><strong>💸 Cashback / Store Credit</strong></td>
                            <td>Customer enters the code at checkout (0-amount coupon). After their order is completed, a unique WooCommerce coupon worth the cashback amount is generated and emailed to them automatically. The reward coupon is valid for 90 days.</td>
                            <td>Use code CASHBACK10 — earn 10% of your order value back as a store credit coupon.</td>
                        </tr>
                        <tr>
                            <td><strong>🎂 Birthday Discount</strong></td>
                            <td>Discount is valid only during the customer's birthday month. The birthday is read from a user meta field (default: <code>llp_birthday</code>, format YYYY-MM-DD). Set on the customer's WP profile. Validated at coupon apply and auto-checked if the date matches.</td>
                            <td>15% off in your birthday month — code BDAY15.</td>
                        </tr>
                        <tr>
                            <td><strong>📈 Progressive Loyalty</strong></td>
                            <td>Multiple discount tiers based on the customer's total lifetime order count. The highest tier the customer qualifies for is applied automatically as a cart fee. Define tiers in the builder (e.g. 5+ orders = 5%, 10+ = 10%, 20+ = 15%).</td>
                            <td>After 5 orders: 5% off. After 10 orders: 10% off. After 20 orders: 15% off — all automatic.</td>
                        </tr>
                        <tr>
                            <td><strong>🏦 Deposit / Pre-order</strong></td>
                            <td>Customer pays a deposit percentage of the cart total instead of the full amount. The remainder is recorded as order meta (<code>_llp_deposit_balance</code>) for your records. Ideal for pre-orders, custom orders, or layaways.</td>
                            <td>Pay 30% deposit now with code DEPOCT25 — balance due before dispatch.</td>
                        </tr>
                        <tr>
                            <td><strong>🧪 Auto Sample</strong></td>
                            <td>Automatically adds a free sample product to the cart at R0 without a coupon code. Trigger options: <em>Always</em> (every cart), <em>New Customer</em> (first-time buyer), <em>Product Affinity</em> (when a qualifying SKU is in the cart), or <em>Minimum Spend</em> (cart total threshold). Optionally limited to once per customer lifetime.</td>
                            <td>Add any colour to cart → free sachet of Wella conditioner auto-added (once per customer).</td>
                        </tr>
                    </tbody>
                </table>

                <h3 style="margin-top:28px;"><?php esc_html_e('Usage Limit Types', 'lime-light-promotions'); ?></h3>
                <table class="llp-table">
                    <thead><tr><th>Type</th><th>Behaviour</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Unlimited</strong></td><td>Anyone can use the code as many times as they like.</td></tr>
                        <tr><td><strong>Limited</strong></td><td>A set number of total uses across all customers. Once used up, code deactivates.</td></tr>
                        <tr><td><strong>First Order</strong></td><td>Only applies if the customer has never ordered before.</td></tr>
                        <tr><td><strong>Single Use</strong></td><td>Each email address can only use the code once, ever. Tracked server-side.</td></tr>
                    </tbody>
                </table>

                <h3 style="margin-top:28px;"><?php esc_html_e('Visibility Options', 'lime-light-promotions'); ?></h3>
                <table class="llp-table">
                    <thead><tr><th>Setting</th><th>Who sees the promotion?</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Everyone</strong></td><td>Both logged-in users and guests (B2C). Code works for all.</td></tr>
                        <tr><td><strong>Logged-in Only</strong></td><td>Guests cannot use or see the promotion. Great for member-exclusive deals.</td></tr>
                        <tr><td><strong>Guest Only</strong></td><td>Only non-logged-in customers. Useful for first-visit incentives.</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- ══ Products & SKUs ══════════════════════════════════════════ -->
            <div class="llp-tab-panel" data-panel="products">
                <h3><?php esc_html_e('Managing Products & SKUs', 'lime-light-promotions'); ?></h3>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">📋</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Paste SKUs directly', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('In the Products tab of the builder, paste your SKU codes one per line, or comma-separated. These are matched against WooCommerce product SKUs.', 'lime-light-promotions'); ?></p>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">📂</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Import from CSV', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('Click "Import from CSV" and upload a file. The CSV should have one SKU per row (no header row needed, or if there is a header, make sure the first column is the SKU). All SKUs in the file will be imported.', 'lime-light-promotions'); ?></p>
                        <p><strong>Example CSV format:</strong></p>
                        <pre style="background:#f3f4f6;padding:10px;border-radius:6px;font-family:monospace;font-size:12px;">HAIR-001
HAIR-002
HAIR-003
COLOR-BLACK-L</pre>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">🚫</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Excluded Products', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('SKUs in the Excluded Products box will be removed from the promotion even if "Apply to all products" is enabled. Use this to protect specific items from being discounted.', 'lime-light-promotions'); ?></p>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">🎁</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Free Items (Buy X Get Y)', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('When the promotion type is "Buy X Get Y Free", an extra field appears for Free Item SKUs. These are the products the customer can choose from as their free item. They will be added to cart at R0.', 'lime-light-promotions'); ?></p>
                    </div>
                </div>
            </div>

            <!-- ══ Analytics ════════════════════════════════════════════════ -->
            <div class="llp-tab-panel" data-panel="analytics">
                <h3><?php esc_html_e('Understanding Analytics', 'lime-light-promotions'); ?></h3>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">📈</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('What is tracked?', 'lime-light-promotions'); ?></h4>
                        <ul style="margin:8px 0 0 20px;font-size:13px;color:#4b5563;">
                            <li>Which promotion was used on each order</li>
                            <li>Customer email, user role, province</li>
                            <li>Products purchased in that order</li>
                            <li>Discount amount and order total</li>
                            <li>Time and date of redemption</li>
                        </ul>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">🤖</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Recommendations Engine', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('The built-in statistical engine analyses your data daily and generates insights such as peak usage hours, top customer roles, underperforming promotions, and province opportunities. Configure an AI provider (OpenAI, Anthropic, or Google Gemini) in Settings to enrich these with AI-powered suggestions. You can also get on-demand per-promotion insights using the 🤖 AI Insight button on the Promotions page.', 'lime-light-promotions'); ?></p>
                        <a href="<?php echo admin_url('admin.php?page=llp-settings'); ?>" class="llp-btn llp-btn--sm llp-btn--secondary" style="margin-top:8px;display:inline-flex;">Configure AI →</a>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">📥</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Exporting to Excel', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('On the Analytics page, click "Export CSV" to download all analytics data for the selected filters. The CSV file can be opened directly in Microsoft Excel or Google Sheets.', 'lime-light-promotions'); ?></p>
                    </div>
                </div>
            </div>

            <!-- ══ Abandoned Cart ═══════════════════════════════════════════ -->
            <div class="llp-tab-panel" data-panel="abandoned">
                <h3><?php esc_html_e('Abandoned Cart Recovery', 'lime-light-promotions'); ?></h3>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">🕐</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('How it works', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('The plugin tracks all shopping carts. If a customer does not complete their order within the configured number of days, an email is automatically sent to remind them.', 'lime-light-promotions'); ?></p>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">✉</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Email sequence', 'lime-light-promotions'); ?></h4>
                        <ol style="margin:8px 0 0 20px;font-size:13px;color:#4b5563;">
                            <li><strong>Email 1:</strong> Sent after X days (default: 3). Friendly reminder with cart contents.</li>
                            <li><strong>Email 2:</strong> Sent after Y days (default: 7) with no purchase. If cart value exceeds minimum (default: R1,000), a unique discount code is generated automatically and included.</li>
                        </ol>
                    </div>
                </div>

                <div class="llp-tutorial-step">
                    <div class="llp-tutorial-step__num">🔒</div>
                    <div class="llp-tutorial-step__body">
                        <h4><?php esc_html_e('Cooldown / Frequency Limit', 'lime-light-promotions'); ?></h4>
                        <p><?php esc_html_e('A customer will not receive abandoned cart emails more than once within the cooldown period (default: 180 days = 6 months). This can be changed in Settings.', 'lime-light-promotions'); ?></p>
                        <a href="<?php echo admin_url('admin.php?page=llp-settings'); ?>" class="llp-btn llp-btn--sm llp-btn--secondary" style="margin-top:8px;display:inline-flex;">Configure Settings →</a>
                    </div>
                </div>
            </div>

            <!-- ══ Shortcodes ═══════════════════════════════════════════════ -->
            <div class="llp-tab-panel" data-panel="shortcodes">
                <h3><?php esc_html_e('Available Shortcodes', 'lime-light-promotions'); ?></h3>
                <p><?php esc_html_e('Embed these shortcodes on any page, post, or product description.', 'lime-light-promotions'); ?></p>

                <!-- Recommended: auto-detect -->
                <div style="background:#f5f3ff;border:1px solid #c4b5fd;border-radius:10px;padding:18px;margin-bottom:20px;">
                    <h4 style="margin:0 0 8px;color:#5b21b6;">⭐ Recommended for Product Pages</h4>
                    <div class="llp-shortcode-ref" style="margin:0;">
                        <code>[llp_product_promo]</code>
                        <p style="margin:8px 0 0;font-size:13px;color:#4b5563;">
                            <strong>Auto-detect shortcode.</strong> Place this once in your WoodMart product page template. It automatically finds the active promotion for the current product and displays the banner. If the product is not on promotion it outputs <em>absolutely nothing</em> — no blank space, no empty wrapper, no text. Safe to leave in the template permanently.
                        </p>
                        <p style="margin:8px 0 0;font-size:13px;color:#4b5563;"><strong>Optional attributes:</strong></p>
                        <ul style="margin:4px 0 0 20px;font-size:13px;color:#4b5563;">
                            <li><code>show_products="1"</code> — also show a mini grid of other products in the same promotion</li>
                            <li><code>limit="6"</code> — number of products in the mini grid (default 6)</li>
                            <li><code>columns="3"</code> — columns in the mini grid (default 4)</li>
                        </ul>
                        <p style="margin:10px 0 0;font-size:13px;"><strong>How to add in WoodMart:</strong> Edit any product → WoodMart Builder → add a <em>Custom HTML</em> element → paste <code>[llp_product_promo]</code>. Do this on your product <em>template</em>, not per-product. Or add it via functions.php:</p>
                        <pre style="background:#ede9fe;padding:10px;border-radius:6px;font-size:12px;margin:8px 0 0;">add_action( 'woocommerce_before_add_to_cart_button', function() {
    echo do_shortcode( '[llp_product_promo]' );
});</pre>
                    </div>
                </div>

                <div class="llp-shortcode-ref">
                    <h4>1. Auto Product Promo <span style="font-weight:400;color:#6b7280;">(recommended)</span></h4>
                    <code>[llp_product_promo]</code><br>
                    <code>[llp_product_promo show_products="1" limit="6" columns="3"]</code>
                    <p style="margin:6px 0 0;font-size:13px;color:#4b5563;">
                        Auto-detects the current product's promotion. Shows banner + free item selector for Buy X Get Y. Shows nothing if not on promotion.
                    </p>
                </div>

                <div class="llp-shortcode-ref">
                    <h4>2. Promotion Banner <span style="font-weight:400;color:#6b7280;">(specific code)</span></h4>
                    <code>[llp_promo_banner code="YOUR_CODE"]</code>
                    <p style="margin:6px 0 0;font-size:13px;color:#4b5563;">
                        Displays the promotion banner for a specific promo code. Use this on campaign landing pages or in email content where you know the exact code. Returns nothing if the code is not active.
                    </p>
                </div>

                <div class="llp-shortcode-ref">
                    <h4>3. Promotion Products Grid</h4>
                    <code>[llp_promo_products code="YOUR_CODE" limit="12" columns="4"]</code>
                    <p style="margin:6px 0 0;font-size:13px;color:#4b5563;">
                        Displays a responsive grid of qualifying products with quick-add-to-cart buttons. Use on landing pages or homepage promotional sections.
                    </p>
                </div>

                <div class="llp-shortcode-ref">
                    <h4>4. Free Item Selector <span style="font-weight:400;color:#6b7280;">(Buy X Get Y only)</span></h4>
                    <code>[llp_free_item_selector code="YOUR_CODE"]</code>
                    <p style="margin:6px 0 0;font-size:13px;color:#4b5563;">
                        Shows the free item picker widget. Customer selects their free item and it is added to cart at R0. Only renders for Buy X Get Y promotions — returns nothing for all other types.
                    </p>
                </div>

                <h3 style="margin-top:28px;"><?php esc_html_e('Automatic Product Page Badge', 'lime-light-promotions'); ?></h3>
                <p><?php esc_html_e('Even without any shortcode, a small promotion badge is automatically injected above the Add to Cart button on single product pages when that product\'s SKU is part of an active promotion. This works with no configuration — it is always on.', 'lime-light-promotions'); ?></p>
            </div>

            <!-- ══ Grow Basket Size ════════════════════════════════════════ -->
            <div class="llp-tab-panel" data-panel="growth">
                <h3><?php esc_html_e('Strategies to Grow Your Average Basket Size', 'lime-light-promotions'); ?></h3>
                <p style="font-size:13px;color:#4b5563;margin-bottom:4px;"><?php esc_html_e('Each strategy maps directly to a feature in this plugin. Implement them in minutes — no developer needed.', 'lime-light-promotions'); ?></p>

                <div class="llp-strategy-grid">

                    <div class="llp-strategy-card llp-strategy-card--green">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🛒</div>
                            <div class="llp-strategy-card__title">Spend Threshold Discount</div>
                        </div>
                        <p class="llp-strategy-card__desc">Set a minimum cart value before the discount activates. Customers naturally add more items to "unlock" the deal.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Min Spend</em> promotion. Set "Minimum Cart Amount" to e.g. R500 and offer R50 off. Display it with <code>[llp_promo_banner code="SPEND500"]</code> on your homepage.
                        </div>
                        <span class="llp-strategy-lift">Typical lift: 15–25% AOV</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--purple">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🎁</div>
                            <div class="llp-strategy-card__title">Buy X Get Y Free</div>
                        </div>
                        <p class="llp-strategy-card__desc">One of the most powerful basket builders. Customers buy more to qualify for the free item — even if they didn't need the extra products initially.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Buy X Get Y</em> promotion. Set qualifying SKUs (e.g. 6 hair colours) and free item SKUs (e.g. peroxide). Use <code>[llp_product_promo]</code> on product pages so customers see it while shopping.
                        </div>
                        <span class="llp-strategy-lift">Typical lift: 20–40% on qualifying lines</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--orange">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">👑</div>
                            <div class="llp-strategy-card__title">Wholesale / Trade Exclusive Deals</div>
                        </div>
                        <p class="llp-strategy-card__desc">Give your trade or wholesale customers a better rate to encourage them to consolidate orders with you instead of splitting across suppliers.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Discount</em> promotion, set a higher % off, then in the Audience step select only the "Wholesale" or "Trade" role. Set Visibility to "Logged-in Only" so the code doesn't leak.
                        </div>
                        <span class="llp-strategy-lift">Typical lift: 30–60% per order from trade</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--teal">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">📍</div>
                            <div class="llp-strategy-card__title">Province-Specific Promotions</div>
                        </div>
                        <p class="llp-strategy-card__desc">Target low-performing regions with a time-limited deal to stimulate demand without discounting everywhere. Great for seasonal or stock-clearance campaigns.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a promotion and in the Audience step select specific provinces (e.g. Eastern Cape, Limpopo). Send a targeted email to those customers with the code. The AI Recommendations will flag underperforming provinces automatically.
                        </div>
                        <span class="llp-strategy-lift">Opens new demand in untapped regions</span>
                    </div>

                    <div class="llp-strategy-card">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🔁</div>
                            <div class="llp-strategy-card__title">First-Order Incentive</div>
                        </div>
                        <p class="llp-strategy-card__desc">Convert fence-sitters and new sign-ups with a first-order discount. Once they've experienced your service, retention is far cheaper than acquisition.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Discount</em> promotion. Set Usage Type to <strong>First Order Only</strong> and Visibility to <strong>Logged-in Only</strong> or <strong>Guest Only</strong>. Embed the banner on your homepage or new-account email.
                        </div>
                        <span class="llp-strategy-lift">Reduces acquisition cost by 30–50%</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--red">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🛒</div>
                            <div class="llp-strategy-card__title">Abandoned Cart Recovery with Incentive</div>
                        </div>
                        <p class="llp-strategy-card__desc">Automatically email customers who left high-value carts. Email 2 sends a unique discount code — this alone can recover 10–15% of abandoned carts.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Enable Abandoned Cart in Settings. Set the minimum cart value for Email 2 (default R1,000). The plugin automatically creates a unique single-use recovery promo per customer — no manual work.
                        </div>
                        <span class="llp-strategy-lift">Recovers 10–15% of lost revenue</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--purple">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">⏰</div>
                            <div class="llp-strategy-card__title">Flash / Limited-Use Urgency</div>
                        </div>
                        <p class="llp-strategy-card__desc">Scarcity and time pressure are the two strongest conversion levers. A limited-use code that expires soon forces action and larger baskets.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a promotion with Usage Type = <strong>Limited</strong> (e.g. 50 uses) and set an end date 48–72 hours away. The banner automatically shows the expiry date. Use it in a "flash sale" email blast.
                        </div>
                        <span class="llp-strategy-lift">Conversion spike of 2–4× during window</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--teal">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">📦</div>
                            <div class="llp-strategy-card__title">Category Bundle Deals</div>
                        </div>
                        <p class="llp-strategy-card__desc">Encourage customers to round out a category purchase. If they're buying hair colour, they likely need developer, gloves, and bowl — bundle deals make it easy to say yes.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Discount</em> promotion with the category's SKUs as qualifying products. Use <code>[llp_promo_products code="BUNDLE10"]</code> on the category page to show all qualifying items in one grid with quick-add buttons.
                        </div>
                        <span class="llp-strategy-lift">Increases units per transaction</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--green">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🤝</div>
                            <div class="llp-strategy-card__title">Stacking Promotions (Conjunction)</div>
                        </div>
                        <p class="llp-strategy-card__desc">Allow customers to combine a product promotion with a free-shipping code. The free shipping threshold pushes them to add one more item to qualify — a classic basket builder.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Enable "Use in Conjunction with Other Promotions" on both promotions. Create a free-shipping-only promotion with a minimum cart amount and let customers stack it on top of product deals.
                        </div>
                        <span class="llp-strategy-lift">Increases qualifying order rate by 18%</span>
                    </div>

                    <div class="llp-strategy-card">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🤖</div>
                            <div class="llp-strategy-card__title">AI-Guided Optimisation</div>
                        </div>
                        <p class="llp-strategy-card__desc">Let the AI recommendations engine tell you which promotions are underperforming, which customer segments are untapped, and what time of day to send your emails.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Configure an AI provider in Settings (OpenAI / Anthropic / Gemini). Check the Dashboard weekly for recommendations. Use the 🤖 AI Insight button on each active promotion for on-demand analysis.
                        </div>
                        <span class="llp-strategy-lift">Compounds gains across all other strategies</span>
                    </div>

                </div>

                    <div class="llp-strategy-card llp-strategy-card--purple">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">📊</div>
                            <div class="llp-strategy-card__title">Tiered Volume for B2B / Wholesale</div>
                        </div>
                        <p class="llp-strategy-card__desc">Your bread and butter for trade customers. The more they buy, the better their rate — encouraging them to consolidate orders and hit the next tier.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Tiered Volume</em> promotion. Add tiers in the Discount step: e.g. 1–5 units = 0% (standard), 6–11 = 5%, 12–23 = 10%, 24+ = 15%. Restrict to Wholesale/Trade role in Audience. Apply to specific SKU ranges or all products.
                        </div>
                        <span class="llp-strategy-lift">Converts single-pack buyers into case buyers</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--teal">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🎀</div>
                            <div class="llp-strategy-card__title">Gift with Purchase (Auto)</div>
                        </div>
                        <p class="llp-strategy-card__desc">No friction — the free gift appears in the cart automatically once the spend threshold is reached. Customers add more items just to see the gift appear.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Gift with Purchase</em> promotion. Set the threshold (e.g. R750). Add the gift item SKU in the Products step under "Free Item SKUs". The gift is auto-added the moment the cart crosses the threshold — no code required.
                        </div>
                        <span class="llp-strategy-lift">Increases AOV by 18–28%</span>
                    </div>

                    <div class="llp-strategy-card">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🤝</div>
                            <div class="llp-strategy-card__title">Referral Program for Salon Clients</div>
                        </div>
                        <p class="llp-strategy-card__desc">Turn your existing trade customers into a sales force. Each salon owner gets a unique referral code to share — when a new salon signs up, both parties benefit.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Referral</em> promotion per referring customer. Enter their email as the referrer. Set the new-customer discount (e.g. 10% off first order). Set the referrer reward (e.g. R100 credit code auto-emailed). Repeat per top customer.
                        </div>
                        <span class="llp-strategy-lift">Customer acquisition cost near R0</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--green">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">⭐</div>
                            <div class="llp-strategy-card__title">Loyalty Reward for Repeat B2C Orders</div>
                        </div>
                        <p class="llp-strategy-card__desc">Reward retail customers on their 3rd or 5th order to build habit and prevent churn to competitors. Loyalty codes are personal and per-email, so they cannot be shared.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Loyalty Reward</em> promotion. Set "Reward on which order?" to 5. Set usage type to "Single Use Per Email". Send the code via email after their 4th order using your CRM/email platform (manually or via automation).
                        </div>
                        <span class="llp-strategy-lift">Lifts customer lifetime value 20–35%</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--orange">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">📦</div>
                            <div class="llp-strategy-card__title">Colour + Developer Bundle (Wholesale)</div>
                        </div>
                        <p class="llp-strategy-card__desc">A B2B-specific bundle: salons that buy colour always need developer. Bundle them together at a slight discount to capture both SKUs per order instead of just one.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Bundle Discount</em> promotion. Add colour SKUs AND developer SKUs as qualifying products — all must be in the cart. Set a 5–8% discount. The system validates all are present before applying.
                        </div>
                        <span class="llp-strategy-lift">Increases units per trade order</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--red">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🚚</div>
                            <div class="llp-strategy-card__title">Free Shipping Threshold</div>
                        </div>
                        <p class="llp-strategy-card__desc">The #1 reason customers add one more item. Set free shipping at a spend level slightly above your average order value to pull most customers up to it.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Free Shipping</em> promotion with a minimum cart amount (e.g. R450). Leave conjunction enabled so it stacks with product promos. Display a "You're R80 away from free shipping!" message via your theme's cart widget.
                        </div>
                        <span class="llp-strategy-lift">12–18% AOV lift in most stores</span>
                    </div>

                </div>

                <!-- ── B2B Strategy Section ──────────────────────────────── -->
                <h3 style="margin-top:36px;">🏭 B2B / Wholesale Strategies</h3>
                <p style="color:#4b5563;margin:0 0 20px;font-size:14px;">These strategies are purpose-built for trade accounts — wholesalers, salon owners, and business buyers who order in volume.</p>

                <div class="llp-strategy-grid">

                    <div class="llp-strategy-card llp-strategy-card--green">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">📦</div>
                            <div class="llp-strategy-card__title">MOQ Reward (Minimum Order Quantity)</div>
                        </div>
                        <p class="llp-strategy-card__desc">Consolidate trade orders. A flat reward kicks in the moment the order hits a volume floor — no complex tier math, just "order 50+ and get 8% off".</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create an <em>MOQ Reward</em> promotion. Enter the minimum quantity (e.g. 50 units). Set the Discount Type and Amount (e.g. 8% off). Restrict to Wholesale role in the Audience step. Customers see a "50-unit minimum" message if they try the code early.
                        </div>
                        <span class="llp-strategy-lift">Pushes trade buyers to consolidate into single larger orders</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--purple">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">💳</div>
                            <div class="llp-strategy-card__title">Spend &amp; Save (Value-Based Tiers)</div>
                        </div>
                        <p class="llp-strategy-card__desc">When trade carts mix many SKU types, unit count is less meaningful than total spend. Spend &amp; Save rewards the overall cart value instead — a natural basket grower for mixed orders.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Spend &amp; Save</em> promotion. Add tiers in the Discount step: e.g. R500–R999 = 5% off, R1000–R1999 = 8% off, R2000+ = 12% off. Restrict to Wholesale role. Leave conjunction enabled so it stacks with free-shipping thresholds.
                        </div>
                        <span class="llp-strategy-lift">Converts a R900 cart into a R1000 cart with a tier bump</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--orange">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🗓️</div>
                            <div class="llp-strategy-card__title">Early Pay / Pre-Season Discount</div>
                        </div>
                        <p class="llp-strategy-card__desc">Trade customers who pre-order next season's stock get an extra 5–10% off. You secure forward revenue; they get a better price. A win on both sides.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Discount</em> promotion (e.g. 8% off). Set a Start Date to today and an End Date to the pre-order deadline. Restrict to Wholesale role. Name it clearly — "Pre-Season 2026 Early Order". Email your trade list with the code.
                        </div>
                        <span class="llp-strategy-lift">Locks in forward revenue before season starts</span>
                    </div>

                    <div class="llp-strategy-card">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🆕</div>
                            <div class="llp-strategy-card__title">New Account Welcome Credit</div>
                        </div>
                        <p class="llp-strategy-card__desc">Lower the barrier to switching suppliers. A first-order fixed credit (e.g. R100 off a R500+ order) removes the risk for a trade account testing you for the first time.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Discount</em> promotion with a Fixed Amount (e.g. R100 off). Set Usage Type to <strong>First Order Only</strong>. Set Minimum Cart to R500. Restrict to Wholesale role. Include this code in your trade account welcome email.
                        </div>
                        <span class="llp-strategy-lift">Converts competitor clients into first-time buyers</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--red">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🎪</div>
                            <div class="llp-strategy-card__title">Trade Show / Event Code</div>
                        </div>
                        <p class="llp-strategy-card__desc">Hand out a unique event code at industry expos. It tracks which attendees actually converted online, giving you a hard ROI number for each event you attend.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create an <em>Event Code</em> promotion. Set usage type to Single Use Per Email. Set the end date 72 hours after the event. Restrict to Wholesale role. Print the code on your expo stand card. Check Analytics after the event — every use is logged by attendee email.
                        </div>
                        <span class="llp-strategy-lift">Proves event ROI with per-attendee conversion tracking</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--teal">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🎓</div>
                            <div class="llp-strategy-card__title">Educator / Student Discount</div>
                        </div>
                        <p class="llp-strategy-card__desc">Beauty school instructors and students become brand advocates before they enter the workforce. A standing discount keeps them loyal before they have a salon budget.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a WooCommerce role called "Educator" (or "Student") in your user management. Create a <em>Discount</em> promotion (e.g. 15% off). Restrict to Educator role in Audience. Set no expiry. Give schools a dedicated landing page with the code pre-filled.
                        </div>
                        <span class="llp-strategy-lift">Builds brand loyalty before salon career begins</span>
                    </div>

                </div>

                <!-- ── Retail Strategy Section ──────────────────────────────── -->
                <h3 style="margin-top:36px;">🛍️ Retail / General Public Strategies</h3>
                <p style="color:#4b5563;margin:0 0 20px;font-size:14px;">These strategies are optimised for direct-to-consumer retail customers, including walk-ins and online shoppers.</p>

                <div class="llp-strategy-grid">

                    <div class="llp-strategy-card llp-strategy-card--green">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🎀</div>
                            <div class="llp-strategy-card__title">First Purchase Kit Incentive (GWP)</div>
                        </div>
                        <p class="llp-strategy-card__desc">New retail buyers are highest-risk for churn. A free sample kit auto-added to their first cart over R60 removes hesitation and introduces them to a wider product range immediately.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Gift with Purchase</em> promotion. Set Threshold to R60. Add the sample kit SKU under "Free Item SKUs". Set Usage Type to First Order Only. The kit auto-appears in cart — no code needed. Customer delight, zero friction.
                        </div>
                        <span class="llp-strategy-lift">Turns single-product buyers into multi-range explorers</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--purple">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🤝</div>
                            <div class="llp-strategy-card__title">Refer a Friend (Salon Client)</div>
                        </div>
                        <p class="llp-strategy-card__desc">Your happiest retail customers become your cheapest acquisition channel. A word-of-mouth referral converts 3–5× better than paid ads — and the reward only pays out on a real purchase.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Referral</em> promotion. Enter the referring customer's email. Set the new customer's discount (e.g. 15% off first order). Set the referrer's reward (e.g. R50 credit — auto-emailed as a unique code). Send the referrer their link / code via email.
                        </div>
                        <span class="llp-strategy-lift">Zero ad spend acquisition — reward only on real conversion</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--orange">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🏷️</div>
                            <div class="llp-strategy-card__title">End-of-Line / Clearance Batch</div>
                        </div>
                        <p class="llp-strategy-card__desc">Move discontinued shades and old formulations before they become dead stock. A deep discount on specific SKUs with a tight expiry window creates urgency without devaluing your main range.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Discount</em> promotion (e.g. 30% off). List only the clearance SKUs under "Qualifying Products". Set an end date 7–14 days away. Email your retail list with the subject "Clearing Out — Up to 30% Off While Stocks Last". Check Analytics to see which SKUs moved.
                        </div>
                        <span class="llp-strategy-lift">Converts dead stock into cash without a blanket sale</span>
                    </div>

                    <div class="llp-strategy-card">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🔁</div>
                            <div class="llp-strategy-card__title">Subscription / Standing Order Reward</div>
                        </div>
                        <p class="llp-strategy-card__desc">Retail customers who commit to regular monthly orders deserve a loyalty rate. Reward every 3rd subscription renewal with a bonus gift or credit to keep them on your platform.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Install WooCommerce Subscriptions for recurring billing. Create a <em>Loyalty Reward</em> promotion set to the 3rd order. Email the code to subscribers after their 2nd renewal. Set usage type to Single Use Per Email so it can only be redeemed once per renewal cycle.
                        </div>
                        <span class="llp-strategy-lift">Reduces subscription churn at the most common drop-off point</span>
                    </div>

                </div>

                <!-- ── Real-World Promotion Examples ──────────────────────────── -->
                <h3 style="margin-top:36px;">📋 Real-World Promotion Examples</h3>
                <p style="color:#4b5563;margin:0 0 20px;font-size:14px;">Ready-to-use examples based on actual promotions. Use these as a starting point when creating your own.</p>

                <div class="llp-strategy-grid">

                    <div class="llp-strategy-card llp-strategy-card--purple">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🎁</div>
                            <div class="llp-strategy-card__title">Buy 24 XY Tints + 2 Peroxides, Get 2 Shampoos + 2 Conditioners Free</div>
                        </div>
                        <p class="llp-strategy-card__desc">Classic high-volume BXgY — qualifiers are mixed SKUs and the reward splits into two separate product categories. Code: <strong>XYA024</strong></p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Buy X Get Y</em> promotion. Set Buy Quantity = 26 (24 tints + 2 peroxides combined). In Products → Free Items, add <strong>Group 1</strong>: Qty = 2, SKUs = your 500ml Shampoo SKUs. Add <strong>Group 2</strong>: Qty = 2, SKUs = your 500ml Conditioner SKUs. Customers must choose exactly 2 from each group — they cannot substitute conditioners for shampoos.
                        </div>
                        <span class="llp-strategy-lift">Clears ancillary stock while driving large colour orders</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--teal">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🎁</div>
                            <div class="llp-strategy-card__title">Buy 12 Dikson Tints, Get 2 Shampoos + 1 Mask Free</div>
                        </div>
                        <p class="llp-strategy-card__desc">Three free items split across two product types — shampoos and a mask. The group system ensures the customer cannot take 3 shampoos instead of the intended mix.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Buy X Get Y</em> promotion. Buy Quantity = 12. Add <strong>Group 1</strong>: Qty = 2, SKUs = DIKSOPRIME-SHAMPOO-300ML (and any variants). Add <strong>Group 2</strong>: Qty = 1, SKUs = DIKSOPRIME-MASK-500ML. Qualifying SKUs = all Dikson Tint SKUs.
                        </div>
                        <span class="llp-strategy-lift">Introduces customers to the DIKSOPRIME aftercare range</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--green">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">💊</div>
                            <div class="llp-strategy-card__title">Buy 15+ Cartridges, Get 15% Off — DEPOCT25</div>
                        </div>
                        <p class="llp-strategy-card__desc">Volume-triggered discount for salon consumables. The MOQ Reward type ensures the discount only applies once the minimum is met.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create an <em>MOQ Reward</em> promotion with code <strong>DEPOCT25</strong>. Set Minimum Quantity = 15. Set Discount Type = Percentage, Value = 15%. Add all Cartridge SKUs as qualifying products. Set an end date if it is seasonal.
                        </div>
                        <span class="llp-strategy-lift">Encourages bulk consumable orders — reduces reorder frequency</span>
                    </div>

                    <div class="llp-strategy-card llp-strategy-card--orange">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">🎀</div>
                            <div class="llp-strategy-card__title">Buy R500+ Barbepil, Get Barbepil Plastic Cape Free — DEPBRB25</div>
                        </div>
                        <p class="llp-strategy-card__desc">Spend-threshold GWP that rewards Barbepil buyers with a branded accessory. The cape is auto-added when the cart crosses R500 in Barbepil products.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Gift with Purchase</em> promotion with code <strong>DEPBRB25</strong>. Set Gift Threshold = R500. Add the Plastic Cape SKU as the free item. Add all Barbepil product SKUs as qualifying products (so only Barbepil spend counts toward the threshold). Leave Applies to All unchecked.
                        </div>
                        <span class="llp-strategy-lift">Increases Barbepil basket size and introduces branded accessories</span>
                    </div>

                    <div class="llp-strategy-card">
                        <div class="llp-strategy-card__header">
                            <div class="llp-strategy-card__icon">💅</div>
                            <div class="llp-strategy-card__title">Buy Full Cover Tips, Get 20% Off 2-in-1 — NLZFULL25</div>
                        </div>
                        <p class="llp-strategy-card__desc">Cross-category discount: buying one product line unlocks a discount on a complementary line. Drives attachment of gel and tip products together.</p>
                        <div class="llp-strategy-card__how">
                            <strong>How to set up</strong>
                            Create a <em>Discount</em> promotion with code <strong>NLZFULL25</strong>. Set Discount Type = Percentage, Value = 20. Add Full Cover Tip SKUs as qualifying products. Add 2-in-1 product SKUs as the discounted products (use the Excluded SKUs field in reverse — or restrict qualifying to the 2-in-1 SKUs only and set a conjunction with the Tips promo). Check "Use in Conjunction" so customers can apply both the qualifying and discount codes together.
                        </div>
                        <span class="llp-strategy-lift">Drives cross-category sell-through on complementary nail lines</span>
                    </div>

                </div>

                <div style="background:#f0fdf4;border:1px solid #6ee7b7;border-radius:10px;padding:16px;margin-top:24px;font-size:13px;color:#065f46;">
                    <strong>💡 Pro tip for beauty B2B + B2C:</strong> Use <strong>Role restrictions</strong> to run parallel promotions — trade customers see MOQ Reward + Spend &amp; Save + Tiered Volume deals, retail customers see Gift with Purchase + Loyalty + Clearance — all from the same store, no separate sites needed. The AI Insight button tracks performance per promotion so you know which strategy wins in your specific market.
                </div>
            </div>

            <!-- ══ FAQ ══════════════════════════════════════════════════════ -->
            <div class="llp-tab-panel" data-panel="faq">
                <h3><?php esc_html_e('Frequently Asked Questions', 'lime-light-promotions'); ?></h3>

                <details class="llp-faq-item">
                    <summary>Will this plugin conflict with WooCommerce's built-in coupons?</summary>
                    <p>No. Lime Light Promotions <em>creates</em> native WooCommerce coupons under the hood when you save a promotion. All WooCommerce coupon rules still apply. You can manage promotions from our dashboard without touching the default WooCommerce coupon screen.</p>
                </details>

                <details class="llp-faq-item">
                    <summary>Why isn't the promotion applying at checkout?</summary>
                    <p>Check: (1) The promotion status is "Active", (2) The start date has passed, (3) The cart total meets the minimum amount, (4) The customer's role or province isn't being excluded, (5) The customer hasn't already used a single-use code.</p>
                </details>

                <details class="llp-faq-item">
                    <summary>How does the Sage Code work?</summary>
                    <p>The Sage Code field is a reference field only — it stores the code used in your Sage accounting system so you can cross-reference orders. There is no automatic Sage API integration; you configure this manually per promotion.</p>
                </details>

                <details class="llp-faq-item">
                    <summary>How do abandoned cart emails know the customer's email?</summary>
                    <p>For logged-in users, their account email is used. For guests, the email is captured once the customer starts the checkout process and enters their email. Carts with no email are tracked but not emailed.</p>
                </details>

                <details class="llp-faq-item">
                    <summary>Can I use multiple promotions at the same time?</summary>
                    <p>Yes. By default each promotion is "individual use" (no conjunction). Enable "Use in Conjunction with Other Promotions" to allow stacking. WooCommerce will handle the stacking order.</p>
                </details>

                <details class="llp-faq-item">
                    <summary>How do I set up AI-powered recommendations?</summary>
                    <p>Go to <strong>Settings → AI Recommendations</strong>. Choose your AI provider (OpenAI, Anthropic/Claude, or Google Gemini), then select a model from the dropdown. Paste your API key for the chosen provider and click <strong>💾 Save Settings</strong>. Use the <strong>🔌 Test Connection</strong> button to verify it works before saving. The next time the daily cron runs, AI-enriched recommendations will appear on the Dashboard.</p>
                    <ul style="margin:8px 0 0 20px;font-size:13px;color:#4b5563;">
                        <li><strong>OpenAI</strong> — key starts with <code>sk-</code>. Recommended model: <code>gpt-4o-mini</code> (fast, cheap).</li>
                        <li><strong>Anthropic / Claude</strong> — key starts with <code>sk-ant-</code>. Recommended model: <code>claude-haiku-4-5-20251001</code>.</li>
                        <li><strong>Google Gemini</strong> — get your key from Google AI Studio. Recommended model: <code>gemini-1.5-flash</code>.</li>
                    </ul>
                </details>

                <details class="llp-faq-item">
                    <summary>What is the "🤖 AI Insight" button on the Promotions page?</summary>
                    <p>Each active promotion has an <strong>🤖 AI Insight</strong> button. Clicking it sends that promotion's live performance data (uses, revenue, role breakdown, top customers) to your configured AI provider and returns an on-demand, plain-English recommendation — without waiting for the daily cron. The insight is displayed in a popup immediately. You must have an AI provider configured in Settings for this to work.</p>
                </details>

                <details class="llp-faq-item">
                    <summary>The "Refresh" recommendations button isn't doing anything.</summary>
                    <p>Make sure: (1) You have saved an AI provider and a valid API key in Settings, (2) Your server has outbound HTTPS access, (3) WordPress cron is functioning. The <strong>🔌 Test Connection</strong> button in Settings will tell you immediately if the API key and model are working. Check the <strong>Error Log</strong> page for any detailed error messages from the API call.</p>
                </details>

                <details class="llp-faq-item">
                    <summary>Why does [llp_product_promo] show nothing on my product page?</summary>
                    <p>This is intentional — the shortcode outputs <em>absolutely nothing</em> when the current product has no active promotion. There is no blank space, no wrapper div, no hidden element. If it is not showing, check: (1) The promotion status is "Active", (2) The product's SKU is listed in the promotion's qualifying SKUs (or "Apply to all products" is checked), (3) The start date has passed and the end date has not.</p>
                </details>

                <details class="llp-faq-item">
                    <summary>How do I style the shortcodes to match my WoodMart theme?</summary>
                    <p>The plugin's CSS uses CSS custom properties (variables) and is designed to work with WoodMart. You can override any styles by adding custom CSS in WoodMart's Custom CSS field (Appearance → Customize → Additional CSS). All plugin classes are prefixed with <code>.llp-</code>.</p>
                </details>
            </div>

        </div><!-- .llp-card__body -->
    </div><!-- .llp-card -->
</div><!-- .llp-wrap -->

<script>
(function() {
    var card = document.getElementById('llp-help-card');
    if (!card) return;

    var tabs   = card.querySelectorAll('.llp-tab');
    var panels = card.querySelectorAll('.llp-tab-panel');

    tabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            var target = this.dataset.tab;

            // Deactivate all
            tabs.forEach(function(t) { t.classList.remove('llp-tab--active'); });
            panels.forEach(function(p) { p.classList.remove('llp-tab-panel--active'); });

            // Activate clicked tab and matching panel
            this.classList.add('llp-tab--active');
            var panel = card.querySelector('[data-panel="' + target + '"]');
            if (panel) panel.classList.add('llp-tab-panel--active');
        });
    });
})();
</script>
