<?php defined( 'ABSPATH' ) || exit; ?>
<form id="llp-promo-form" class="llp-builder-form" novalidate>
    <input type="hidden" name="id" id="llp-promo-id" value="">
    <?php wp_nonce_field( 'llp_nonce', '_llp_nonce', true, true ); ?>

    <!-- ══ MODE TOGGLE ═══════════════════════════════════════════════════════ -->
    <div class="llp-mode-toggle" id="llp-mode-toggle">
        <button type="button" class="llp-mode-btn llp-mode-btn--active" id="llp-mode-wizard" data-mode="wizard">
            🧙 Wizard
        </button>
        <button type="button" class="llp-mode-btn" id="llp-mode-advanced" data-mode="advanced">
            ⚙️ Advanced
        </button>
    </div>

    <!-- ════════════════════════════════════════════════════════════════════════
         WIZARD MODE
         ════════════════════════════════════════════════════════════════════════ -->
    <div id="llp-wizard" class="llp-wizard">

        <!-- Progress bar -->
        <div class="llp-wizard-progress">
            <div class="llp-wizard-steps-track">
                <?php
                $steps = [
                    ['icon' => '🎯', 'label' => 'Type'],
                    ['icon' => '📝', 'label' => 'Basics'],
                    ['icon' => '💰', 'label' => 'Discount'],
                    ['icon' => '📦', 'label' => 'Products'],
                    ['icon' => '👥', 'label' => 'Audience'],
                    ['icon' => '📅', 'label' => 'Schedule'],
                    ['icon' => '✅', 'label' => 'Review'],
                ];
                foreach ( $steps as $i => $step ) :
                    $num = $i + 1;
                ?>
                <div class="llp-wstep <?php echo $i === 0 ? 'llp-wstep--active' : ''; ?>" data-step="<?php echo $num; ?>">
                    <div class="llp-wstep__dot"><?php echo $step['icon']; ?></div>
                    <span class="llp-wstep__label"><?php echo esc_html( $step['label'] ); ?></span>
                </div>
                <?php if ( $num < count( $steps ) ) : ?>
                    <div class="llp-wstep__line"></div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── Tutorial Hint Bar ─────────────────────────────────────────── -->
        <?php if ( get_option( 'llp_wizard_hints', 1 ) ) : ?>
        <div id="llp-hint-bar" class="llp-hint-bar" style="display:none;">
            <div class="llp-hint-bar__header">
                <div class="llp-hint-bar__header-left">
                    <span class="llp-hint-bar__icon">💡</span>
                    <div>
                        <div class="llp-hint-bar__title" id="llp-hint-title"></div>
                        <div class="llp-hint-bar__progress" id="llp-hint-progress"></div>
                    </div>
                </div>
                <div class="llp-hint-bar__header-right">
                    <button type="button" class="llp-hint-nav-btn" id="llp-hint-prev" title="Previous field">←</button>
                    <button type="button" class="llp-hint-nav-btn" id="llp-hint-next" title="Next field">→</button>
                    <button type="button" class="llp-hint-bar__skip" id="llp-hint-skip"><?php esc_html_e('Skip Tour', 'lime-light-promotions'); ?></button>
                    <button type="button" class="llp-hint-bar__dismiss" id="llp-hint-dismiss" title="<?php esc_attr_e('Close', 'lime-light-promotions'); ?>">✕</button>
                </div>
            </div>
            <div class="llp-hint-bar__body">
                <div class="llp-hint-bar__tip" id="llp-hint-tip"></div>
                <div class="llp-hint-bar__what-wrap" id="llp-hint-what-wrap">
                    <span class="llp-hint-bar__what-label"><?php esc_html_e('What to enter:', 'lime-light-promotions'); ?></span>
                    <span class="llp-hint-bar__what" id="llp-hint-what"></span>
                </div>
            </div>
        </div>
        <button type="button" class="llp-hint-show-btn" id="llp-hint-show-btn" style="display:none;">💡 <?php esc_html_e('Resume Tour', 'lime-light-promotions'); ?></button>
        <?php endif; ?>

        <!-- ── Step 1: Choose Type ────────────────────────────────────────── -->
        <div class="llp-wstep-panel llp-wstep-panel--active" data-wstep="1">
            <h3 class="llp-wizard__heading">What kind of promotion do you want to create?</h3>
            <p class="llp-wizard__sub">Choose a type below — you can change it later.</p>

            <input type="hidden" name="type" id="llp-type" value="discount">

            <div class="llp-type-cards">
                <!-- Row 1: Original 4 -->
                <label class="llp-type-card llp-type-card--active">
                    <input type="radio" name="__type_visual" value="discount" checked>
                    <div class="llp-type-card__icon">🏷️</div>
                    <div class="llp-type-card__name">Discount</div>
                    <div class="llp-type-card__desc">Percentage or fixed Rand off the cart or specific products.</div>
                    <div class="llp-type-card__eg">e.g. 10% off all hair colours</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="amount">
                    <div class="llp-type-card__icon">🛒</div>
                    <div class="llp-type-card__name">Min Spend</div>
                    <div class="llp-type-card__desc">Fixed discount unlocked when cart reaches a minimum amount.</div>
                    <div class="llp-type-card__eg">e.g. R50 off orders over R500</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="buy_x_get_y">
                    <div class="llp-type-card__icon">🎁</div>
                    <div class="llp-type-card__name">Buy X Get Y</div>
                    <div class="llp-type-card__desc">Buy X qualifying items, choose a free item from the free list.</div>
                    <div class="llp-type-card__eg">e.g. Buy 6 colours → peroxide free</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="affiliate">
                    <div class="llp-type-card__icon">🔗</div>
                    <div class="llp-type-card__name">Affiliate</div>
                    <div class="llp-type-card__desc">No discount — tracking code only. Records which referrer drove an order.</div>
                    <div class="llp-type-card__eg">e.g. BLOGGERJANE tracks referrals</div>
                </label>
                <!-- Row 2: New 6 -->
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="tiered_volume">
                    <div class="llp-type-card__icon">📊</div>
                    <div class="llp-type-card__name">Tiered Volume</div>
                    <div class="llp-type-card__desc">Buy more, save more. Different discount tiers based on how many items are in the cart.</div>
                    <div class="llp-type-card__eg">e.g. 6+ units = 5%, 12+ = 10%</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="gift_with_purchase">
                    <div class="llp-type-card__icon">🎀</div>
                    <div class="llp-type-card__name">Gift with Purchase</div>
                    <div class="llp-type-card__desc">Spend over a threshold and a free gift is automatically added to the cart.</div>
                    <div class="llp-type-card__eg">e.g. Spend R750+ → free gift added</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="bundle">
                    <div class="llp-type-card__icon">📦</div>
                    <div class="llp-type-card__name">Bundle Discount</div>
                    <div class="llp-type-card__desc">All specified products must be in the cart together to unlock the discount.</div>
                    <div class="llp-type-card__eg">e.g. Colour + Developer + Gloves = 12% off</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="free_shipping">
                    <div class="llp-type-card__icon">🚚</div>
                    <div class="llp-type-card__name">Free Shipping</div>
                    <div class="llp-type-card__desc">Removes shipping cost when the code is applied. No product discount.</div>
                    <div class="llp-type-card__eg">e.g. Free delivery on all orders</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="loyalty">
                    <div class="llp-type-card__icon">⭐</div>
                    <div class="llp-type-card__name">Loyalty Reward</div>
                    <div class="llp-type-card__desc">Discount valid only on the customer's Nth order, rewarding repeat purchasers.</div>
                    <div class="llp-type-card__eg">e.g. 15% off on your 5th order</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="referral">
                    <div class="llp-type-card__icon">🤝</div>
                    <div class="llp-type-card__name">Referral</div>
                    <div class="llp-type-card__desc">A shareable code assigned to a referring customer. New customers get a discount; the referrer earns a reward.</div>
                    <div class="llp-type-card__eg">e.g. Share JANE10, friend saves 10%</div>
                </label>
                <!-- Row 3: B2B/Advanced types -->
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="moq_reward">
                    <div class="llp-type-card__icon">📦</div>
                    <div class="llp-type-card__name">MOQ Reward</div>
                    <div class="llp-type-card__desc">Flat discount or reward unlocked when a minimum order quantity is reached in a single order.</div>
                    <div class="llp-type-card__eg">e.g. Order 50+ units → 8% off</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="spend_save">
                    <div class="llp-type-card__icon">💳</div>
                    <div class="llp-type-card__name">Spend &amp; Save</div>
                    <div class="llp-type-card__desc">Tiered discounts based on cart total value — the more you spend, the higher the discount percentage.</div>
                    <div class="llp-type-card__eg">e.g. Spend R500 = 5%, R1000 = 10%</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="event_code">
                    <div class="llp-type-card__icon">🎪</div>
                    <div class="llp-type-card__name">Event Code</div>
                    <div class="llp-type-card__desc">Short-lived code for trade shows or events — single use per email, role-restricted, with a set expiry date.</div>
                    <div class="llp-type-card__eg">e.g. BEAUTYEXPO2026 (72hr, trade only)</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="buy_x_pay_y">
                    <div class="llp-type-card__icon">💰</div>
                    <div class="llp-type-card__name">Buy X Pay Y</div>
                    <div class="llp-type-card__desc">Customer adds X items but only pays for Y — the cheapest units are automatically discounted.</div>
                    <div class="llp-type-card__eg">e.g. Buy 3 Pay 2 → cheapest item free</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="buy_combo_get_y">
                    <div class="llp-type-card__icon">🧩</div>
                    <div class="llp-type-card__name">Buy Combo Get Y</div>
                    <div class="llp-type-card__desc">Buy X of Product A and Y of Product B (in separate qualifying groups) then get Z items free from a free list.</div>
                    <div class="llp-type-card__eg">e.g. Buy 3 colours + 1 developer → shampoo free</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="buy_x_pay_y_get_z">
                    <div class="llp-type-card__icon">💰🎁</div>
                    <div class="llp-type-card__name">Buy X Pay Y Get Z Free</div>
                    <div class="llp-type-card__desc">Buy X qualifying items at a fixed price AND choose free items from a chooser. Combines a fixed pay price with a free item picker (multiple free item groups supported).</div>
                    <div class="llp-type-card__eg">e.g. Buy 6 colours for R300 + choose a free peroxide</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="buy_x_get_same">
                    <div class="llp-type-card__icon">🔁</div>
                    <div class="llp-type-card__name">Buy X Get Same Free</div>
                    <div class="llp-type-card__desc">Buy X of the same qualifying item and receive the same product free. One code applies across multiple colour or variant SKUs — each SKU triggers independently.</div>
                    <div class="llp-type-card__eg">e.g. Buy 3 of any colour → get 1 of that colour free</div>
                </label>
                <!-- Row 5: New types -->
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="brand_gwp">
                    <div class="llp-type-card__icon">🏷️🎁</div>
                    <div class="llp-type-card__name">Brand Spend GWP</div>
                    <div class="llp-type-card__desc">Spend a set amount on specific brand products and receive a free gift — automatically added to cart.</div>
                    <div class="llp-type-card__eg">e.g. Spend R500 on Wella → free Wella shampoo</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="crosssell">
                    <div class="llp-type-card__icon">↔️</div>
                    <div class="llp-type-card__name">Cross-sell Discount</div>
                    <div class="llp-type-card__desc">If a trigger product is in the cart, target products receive a discount automatically.</div>
                    <div class="llp-type-card__eg">e.g. Buy hair colour → 10% off developer</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="category_discount">
                    <div class="llp-type-card__icon">🗂️</div>
                    <div class="llp-type-card__name">Category Discount</div>
                    <div class="llp-type-card__desc">Apply a discount to all products belonging to selected WooCommerce product categories — no SKU lists needed.</div>
                    <div class="llp-type-card__eg">e.g. 15% off everything in "Keratin Treatments"</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="flash_sale">
                    <div class="llp-type-card__icon">⚡</div>
                    <div class="llp-type-card__name">Flash Sale</div>
                    <div class="llp-type-card__desc">Discount active only on specific days of the week and/or within a defined time window. Auto-applies and auto-removes.</div>
                    <div class="llp-type-card__eg">e.g. 20% off every Tuesday 9am–12pm</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="exact_qty_deal">
                    <div class="llp-type-card__icon">🎯</div>
                    <div class="llp-type-card__name">Exact Quantity Deal</div>
                    <div class="llp-type-card__desc">Discount applies only when the cart contains exactly N qualifying items — not more, not less.</div>
                    <div class="llp-type-card__eg">e.g. Buy exactly 12 units → R8.50 each</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="cashback">
                    <div class="llp-type-card__icon">💸</div>
                    <div class="llp-type-card__name">Store Credit / Cashback</div>
                    <div class="llp-type-card__desc">No cart discount — instead, after the order completes a unique reward coupon is automatically generated and emailed to the customer.</div>
                    <div class="llp-type-card__eg">e.g. Earn 10% cashback on next order</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="birthday">
                    <div class="llp-type-card__icon">🎂</div>
                    <div class="llp-type-card__name">Birthday Discount</div>
                    <div class="llp-type-card__desc">Discount only valid in the customer's birthday month, verified against their stored birthday date.</div>
                    <div class="llp-type-card__eg">e.g. 15% off in your birthday month</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="progressive_loyalty">
                    <div class="llp-type-card__icon">📈</div>
                    <div class="llp-type-card__name">Progressive Loyalty</div>
                    <div class="llp-type-card__desc">Discount grows with the customer's lifetime order count — the more orders they've placed, the better the discount.</div>
                    <div class="llp-type-card__eg">e.g. 1–3 orders = 5%, 4–9 = 10%, 10+ = 15%</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="deposit">
                    <div class="llp-type-card__icon">🏦</div>
                    <div class="llp-type-card__name">Deposit / Pre-order</div>
                    <div class="llp-type-card__desc">Customer pays a set percentage of the order total at checkout. The outstanding balance is recorded in the order and due before dispatch.</div>
                    <div class="llp-type-card__eg">e.g. Pay 30% deposit, balance due before shipping</div>
                </label>
                <label class="llp-type-card">
                    <input type="radio" name="__type_visual" value="auto_sample">
                    <div class="llp-type-card__icon">🧪</div>
                    <div class="llp-type-card__name">Auto Sample</div>
                    <div class="llp-type-card__desc">Automatically adds a free sample product to the cart based on a trigger: always, new customers only, product affinity, or minimum spend.</div>
                    <div class="llp-type-card__eg">e.g. Always add a 50ml shampoo sachet to every order</div>
                </label>
            </div>

            <!-- Buy X Get Y / Buy X Pay Y quantities — shown only when those types are selected -->
            <div id="llp-wiz-bxgy" style="display:none;margin-top:20px;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-3">
                        <label for="llp-buy-qty">Buy Quantity</label>
                        <input type="number" id="llp-buy-qty" name="buy_quantity" class="llp-input" min="1" value="1">
                    </div>
                    <div class="llp-form-group llp-col-3" id="llp-get-qty-group">
                        <label for="llp-get-qty" id="llp-get-qty-label">Get Quantity (Free)</label>
                        <input type="number" id="llp-get-qty" name="get_quantity" class="llp-input" min="1" value="1">
                    </div>
                    <div class="llp-form-group llp-col-3" id="llp-pay-price-group" style="display:none;">
                        <label for="llp-pay-price">Fixed Price to Pay (R)</label>
                        <input type="number" id="llp-pay-price" name="pay_price" class="llp-input" min="0.01" step="0.01" placeholder="e.g. 150.00">
                        <p class="llp-field-help">Total rand amount the customer pays for the qualifying set of items.</p>
                    </div>
                </div>
                <div class="llp-form-group" style="margin-top:12px;">
                    <label class="llp-toggle-label">
                        <input type="checkbox" id="llp-allow-stacking" name="allow_stacking" value="1" class="llp-adv-mirror" data-mirror="llp-adv-allow-stacking">
                        <strong>Allow stacking</strong> — customers earn additional free items for every qualifying set
                        <span class="llp-hint">e.g. Buy 6 with "Buy 3 Get 1 Free" → 2 free items</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- ── Step 2: Basic Info ─────────────────────────────────────────── -->
        <div class="llp-wstep-panel" data-wstep="2">
            <h3 class="llp-wizard__heading">Name your promotion</h3>
            <p class="llp-wizard__sub">The name and description appear on banners shown to customers.</p>

            <div class="llp-form-row">
                <div class="llp-form-group llp-col-6">
                    <label for="llp-name">Promotion Name <span class="llp-required">*</span></label>
                    <input type="text" id="llp-name" name="name" class="llp-input" placeholder="e.g. Buy 6 Hair Colours Get Peroxide Free">
                </div>
                <div class="llp-form-group llp-col-3">
                    <label for="llp-promo-code">Promo Code <span class="llp-required">*</span></label>
                    <div class="llp-input-group">
                        <input type="text" id="llp-promo-code" name="promo_code" class="llp-input" placeholder="HAIR6FREE" style="text-transform:uppercase">
                        <button type="button" class="llp-btn llp-btn--secondary" id="llp-generate-code">Generate</button>
                    </div>
                </div>
                <div class="llp-form-group llp-col-3">
                    <label for="llp-sage-code">Sage Code <span class="llp-required">*</span></label>
                    <?php $sage_codes = json_decode( get_option( 'llp_sage_codes', '[]' ), true ) ?: []; ?>
                    <?php if ( $sage_codes ) : ?>
                    <select id="llp-sage-code" name="sage_code" class="llp-select" required>
                        <option value="">— Select Sage Code —</option>
                        <?php foreach ( $sage_codes as $sc ) : ?>
                            <option value="<?php echo esc_attr( $sc['code'] ); ?>">
                                <?php echo esc_html( $sc['code'] . ( $sc['description'] ? ' — ' . $sc['description'] : '' ) ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php else : ?>
                    <input type="text" id="llp-sage-code" name="sage_code" class="llp-input" placeholder="SAGE-001" required>
                    <p class="llp-field-help" style="color:#f59e0b;">⚠️ No Sage codes configured. <a href="<?php echo esc_url( admin_url( 'admin.php?page=llp-settings' ) ); ?>">Add them in Settings</a> to use a dropdown.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="llp-form-group">
                <label for="llp-description">Customer-Facing Description <span class="llp-field-opt">(optional)</span></label>
                <textarea id="llp-description" name="description" class="llp-textarea" rows="3" placeholder="Buy any 6 hair colours and receive a peroxide for free!"></textarea>
            </div>

            <div class="llp-form-group">
                <label for="llp-loop-tag-label">Product Grid Tag Label <span class="llp-field-opt">(optional — overrides the auto-generated tag on product cards)</span></label>
                <input type="text" id="llp-loop-tag-label" name="loop_tag_label" class="llp-input" placeholder="e.g. 3 for the price of 2!">
                <p class="llp-field-help">Leave blank to use the default label generated from the promotion type and values.</p>
            </div>

            <div class="llp-form-row" style="gap:16px;align-items:flex-start;">
                <div class="llp-form-group llp-col-4" style="margin-bottom:0;">
                    <label style="font-weight:600;margin-bottom:6px;display:block;">Tag Side</label>
                    <div style="display:flex;gap:10px;align-items:center;">
                        <label style="display:flex;align-items:center;gap:5px;font-weight:400;cursor:pointer;">
                            <input type="radio" id="llp-loop-tag-side-left" name="loop_tag_side" value="left" checked> Left
                        </label>
                        <label style="display:flex;align-items:center;gap:5px;font-weight:400;cursor:pointer;">
                            <input type="radio" id="llp-loop-tag-side-right" name="loop_tag_side" value="right"> Right
                        </label>
                    </div>
                    <p class="llp-field-help" style="margin-top:4px;">When two promos apply to the same product, one can sit on each side.</p>
                </div>
                <div class="llp-form-group llp-col-4" style="margin-bottom:0;">
                    <label style="font-weight:600;margin-bottom:6px;display:block;">Hide Tag</label>
                    <label style="display:flex;align-items:center;gap:6px;font-weight:400;cursor:pointer;">
                        <input type="checkbox" id="llp-loop-tag-disabled" name="loop_tag_disabled" value="1"> Hide the product grid tag for this promotion
                    </label>
                </div>
            </div>

            <div class="llp-form-row">
                <div class="llp-form-group llp-col-4">
                    <label for="llp-status">Status</label>
                    <select id="llp-status" name="status" class="llp-select llp-select--full">
                        <option value="active">Active (live now)</option>
                        <option value="scheduled">Scheduled (goes live on start date)</option>
                        <option value="inactive">Inactive / Draft</option>
                    </select>
                </div>
                <div class="llp-form-group llp-col-4">
                    <label for="llp-visibility">Who can see this?</label>
                    <select id="llp-visibility" name="visibility" class="llp-select llp-select--full">
                        <option value="all">Everyone (guests + logged-in)</option>
                        <option value="logged_in">Logged-in customers only</option>
                        <option value="guest">Guests only (not logged in)</option>
                        <optgroup label="Specific Role">
                            <?php foreach ( $GLOBALS['wp_roles']->roles as $slug => $role ) : ?>
                                <option value="role_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $role['name'] ); ?> only</option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>
            </div>
        </div>

        <!-- ── Step 3: Discount & Limits ─────────────────────────────────── -->
        <div class="llp-wstep-panel" data-wstep="3">
            <h3 class="llp-wizard__heading">Discount &amp; usage rules</h3>
            <p class="llp-wizard__sub">Set the discount amount and how many times this code can be used.</p>

            <div id="llp-wiz-discount-fields">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-4">
                        <label for="llp-discount-type">Discount Type</label>
                        <select id="llp-discount-type" name="discount_type" class="llp-select llp-select--full">
                            <option value="percentage">Percentage (% off)</option>
                            <option value="fixed">Fixed Amount (R off)</option>
                        </select>
                    </div>
                    <div class="llp-form-group llp-col-4">
                        <label for="llp-discount-value">Discount Amount</label>
                        <div class="llp-input-group">
                            <span class="llp-input-prefix" id="llp-discount-prefix">%</span>
                            <input type="number" id="llp-discount-value" name="discount_value" class="llp-input" min="0" step="0.01" value="0">
                        </div>
                    </div>
                    <div class="llp-form-group llp-col-4">
                        <label for="llp-discount-after">Minimum Cart (R)</label>
                        <input type="number" id="llp-discount-after" name="discount_after_amount" class="llp-input" min="0" step="0.01" value="0" placeholder="0 = no minimum">
                    </div>
                </div>
            </div>

            <div id="llp-wiz-affiliate-note" class="llp-info-box" style="display:none;">
                ℹ️ Affiliate promotions have no discount — they are tracking codes only. Skip to the next step.
            </div>
            <div id="llp-wiz-bxgy-note" class="llp-info-box" style="display:none;">
                ℹ️ The free item is added at R0 automatically. No discount amount needed — skip to the next step.
            </div>
            <div id="llp-wiz-pay-price-note" class="llp-info-box" style="display:none;">
                ℹ️ The fixed pay price was entered in Step 1. No further discount settings are needed here — skip to the next step.
            </div>

            <hr class="llp-divider">

            <!-- Tiered Volume – tier builder -->
            <div id="llp-wiz-tiered-fields" style="display:none;">
                <h4>Price Tiers <span class="llp-field-opt">(add as many as you need)</span></h4>
                <p style="font-size:13px;color:#4b5563;margin:0 0 12px;">Enter the quantity breakpoints and the discount for each tier. Tiers are matched by how many qualifying items are in the cart.</p>
                <div id="llp-tier-rows">
                    <!-- Rows added dynamically by JS -->
                </div>
                <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm" id="llp-add-tier">+ Add Tier</button>
                <p class="llp-field-help">Leave "Max Qty" empty on the last tier for an open-ended top tier (e.g. 24+).</p>
            </div>

            <!-- Gift with Purchase – threshold -->
            <div id="llp-wiz-gwp-fields" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-4">
                        <label for="llp-gift-threshold">Minimum Cart Spend (R) to Trigger Gift <span class="llp-required">*</span></label>
                        <input type="number" id="llp-gift-threshold" name="gift_threshold" class="llp-input" min="0" step="0.01" value="0" placeholder="e.g. 750">
                        <p class="llp-field-help">Set to 0 for no minimum (gift always added).</p>
                    </div>
                </div>
                <div class="llp-info-box">🎀 The free gift SKU(s) are added in the <strong>Products</strong> step under "Free Item SKUs". The first SKU is auto-added when the threshold is reached. If you have multiple gift options, customers can choose via the free item selector shortcode.</div>
            </div>

            <!-- Loyalty – Nth order -->
            <div id="llp-wiz-loyalty-fields" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-3">
                        <label for="llp-loyalty-nth">Reward on Which Order? <span class="llp-required">*</span></label>
                        <input type="number" id="llp-loyalty-nth" name="loyalty_nth_order" class="llp-input" min="2" value="5" placeholder="e.g. 5">
                        <p class="llp-field-help">e.g. 5 = discount valid on the customer's 5th order.</p>
                    </div>
                    <div class="llp-form-group llp-col-4">
                        <label for="llp-loyalty-window">Count Orders Within</label>
                        <select id="llp-loyalty-window" name="loyalty_window" class="llp-select llp-select--full">
                            <option value="all_time">All time (lifetime order count)</option>
                            <option value="monthly">This calendar month</option>
                            <option value="yearly">This calendar year</option>
                        </select>
                    </div>
                </div>
                <div class="llp-info-box">⭐ The customer enters this code at checkout. The system checks their order history and only allows it on the correct Nth order. Combine with "Single Use Per Email" usage type to prevent re-use.</div>
            </div>

            <!-- Referral – referrer details -->
            <div id="llp-wiz-referral-fields" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-5">
                        <label for="llp-referral-email">Referring Customer's Email <span class="llp-required">*</span></label>
                        <input type="email" id="llp-referral-email" name="referral_referrer_email" class="llp-input" placeholder="referrer@example.com">
                        <p class="llp-field-help">This is the customer who will share the code and receive the reward.</p>
                    </div>
                    <div class="llp-form-group llp-col-3">
                        <label for="llp-referral-reward-type">Referrer Reward Type</label>
                        <select id="llp-referral-reward-type" name="referral_reward_type" class="llp-select llp-select--full">
                            <option value="discount_code">Auto-generated discount code</option>
                            <option value="percentage">Percentage discount code</option>
                        </select>
                    </div>
                    <div class="llp-form-group llp-col-4">
                        <label for="llp-referral-reward-value">Referrer Reward Amount</label>
                        <div class="llp-input-group">
                            <span class="llp-input-prefix">R</span>
                            <input type="number" id="llp-referral-reward-value" name="referral_reward_value" class="llp-input" min="0" step="0.01" value="0" placeholder="e.g. 50">
                        </div>
                        <p class="llp-field-help">Rand or % value of the reward code emailed to the referrer.</p>
                    </div>
                </div>
                <div class="llp-info-box">🤝 The <strong>Discount</strong> settings above define what the <em>new customer</em> gets when they use this code. The <strong>reward value</strong> above is what the referrer receives (auto-emailed as a unique code) after the referred order completes.</div>
            </div>

            <!-- Free Shipping & Affiliate info boxes -->
            <div id="llp-wiz-freeshipping-note" class="llp-info-box" style="display:none;">
                🚚 Free Shipping promotions remove the shipping cost at checkout when the code is applied. Set a minimum cart amount below if desired. No product discount is applied.
            </div>

            <!-- MOQ Reward – min qty threshold -->
            <div id="llp-wiz-moq-fields" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-4">
                        <label for="llp-moq-min-qty">Minimum Order Quantity <span class="llp-required">*</span></label>
                        <input type="number" id="llp-moq-min-qty" name="moq_min_qty" class="llp-input" min="1" value="50" placeholder="e.g. 50">
                        <p class="llp-field-help">Customer's cart must contain at least this many qualifying units.</p>
                    </div>
                </div>
                <div class="llp-info-box">📦 Set the <strong>Discount Type</strong> and <strong>Discount Amount</strong> above — that is the reward applied when the minimum qty is met. Leave "Apply to all products" in the Products step to count every item, or specify qualifying SKUs to count only those.</div>
            </div>

            <!-- Spend & Save – value-based tier builder -->
            <div id="llp-wiz-spendsave-fields" style="display:none;">
                <h4>Spend Tiers <span class="llp-field-opt">(add as many as you need)</span></h4>
                <p style="font-size:13px;color:#4b5563;margin:0 0 12px;">Enter cart value breakpoints (in Rand) and the discount for each tier. The highest matching tier is applied.</p>
                <div id="llp-ss-tier-rows">
                    <!-- Rows added dynamically by JS -->
                </div>
                <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm" id="llp-add-ss-tier">+ Add Spend Tier</button>
                <p class="llp-field-help">Leave "Max Spend" empty on the last tier for an open-ended top tier (e.g. R2000+).</p>
            </div>

            <!-- Event Code – info and guidance -->
            <div id="llp-wiz-eventcode-note" class="llp-info-box" style="display:none;">
                🎪 <strong>Event codes</strong> are single-use per email address. Set a discount above, then:<br>
                &nbsp;• In <strong>Audience</strong>: restrict to the <em>Wholesale</em> role (or whichever role your trade guests have).<br>
                &nbsp;• In <strong>Schedule</strong>: set a short end date (e.g. 72 hours after the event).<br>
                Analytics will record how many event attendees converted, giving you direct ROI for the event.
            </div>

            <!-- Flash Sale – day picker + time range -->
            <div id="llp-wiz-flash-fields" style="display:none;">
                <h4>Flash Sale Schedule</h4>
                <div class="llp-form-group">
                    <label>Active Days <span class="llp-field-opt">(leave all unchecked = every day)</span></label>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px;">
                        <?php foreach ( ['mon'=>'Mon','tue'=>'Tue','wed'=>'Wed','thu'=>'Thu','fri'=>'Fri','sat'=>'Sat','sun'=>'Sun'] as $v => $l ) : ?>
                            <label class="llp-checkbox-label" style="min-width:60px;">
                                <input type="checkbox" name="flash_sale_days[]" value="<?php echo esc_attr($v); ?>" class="llp-flash-day">
                                <?php echo esc_html($l); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="llp-form-row" style="margin-top:12px;">
                    <div class="llp-form-group llp-col-3">
                        <label for="llp-flash-start">Start Time</label>
                        <input type="time" id="llp-flash-start" name="flash_sale_start_time" class="llp-input" placeholder="09:00">
                    </div>
                    <div class="llp-form-group llp-col-3">
                        <label for="llp-flash-end">End Time</label>
                        <input type="time" id="llp-flash-end" name="flash_sale_end_time" class="llp-input" placeholder="17:00">
                    </div>
                </div>
                <div class="llp-info-box">⚡ Set the <strong>Discount Type</strong> and <strong>Amount</strong> above. The flash sale auto-applies when the time window is active and auto-removes when it ends. Leave times blank for an all-day sale on selected days.</div>
            </div>

            <!-- Exact Quantity Deal -->
            <div id="llp-wiz-exact-qty-fields" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-3">
                        <label for="llp-exact-qty">Exact Quantity Required <span class="llp-required">*</span></label>
                        <input type="number" id="llp-exact-qty" name="exact_qty" class="llp-input" min="1" value="12" placeholder="e.g. 12">
                        <p class="llp-field-help">Customer must have exactly this many qualifying items — not more, not less.</p>
                    </div>
                </div>
                <div class="llp-info-box">🎯 Set the <strong>Discount Type</strong> and <strong>Amount</strong> above. The discount auto-applies when the cart has exactly the right quantity. Specify qualifying SKUs in the Products step.</div>
            </div>

            <!-- Category Discount – info -->
            <div id="llp-wiz-category-fields" style="display:none;">
                <div class="llp-info-box">🗂️ Set the <strong>Discount Type</strong> and <strong>Amount</strong> above. Select the qualifying product categories in the <strong>Products</strong> step below. The discount applies to all cart items belonging to those categories.</div>
            </div>

            <!-- Cross-sell Discount – info -->
            <div id="llp-wiz-crosssell-fields" style="display:none;">
                <div class="llp-info-box">↔️ Set the <strong>Discount Type</strong> and <strong>Amount</strong> above. In the <strong>Products</strong> step, enter <strong>Trigger SKUs</strong> (qualifying) — products that trigger the discount — and <strong>Target SKUs</strong> — the products that receive the discount when trigger items are in the cart.</div>
            </div>

            <!-- Brand GWP – threshold -->
            <div id="llp-wiz-brand-gwp-fields" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-4">
                        <label for="llp-brand-gwp-threshold">Minimum Brand Spend (R) to Trigger Gift <span class="llp-required">*</span></label>
                        <input type="number" id="llp-brand-gwp-threshold" name="gift_threshold" class="llp-input" min="0" step="0.01" value="0" placeholder="e.g. 500">
                        <p class="llp-field-help">Only spend on qualifying brand SKUs counts toward this threshold.</p>
                    </div>
                </div>
                <div class="llp-info-box">🏷️🎁 In the <strong>Products</strong> step, enter <strong>Qualifying SKUs</strong> (the brand products whose spend counts) and <strong>Free Item SKUs</strong> (the gift to auto-add). The gift is added automatically when the brand spend threshold is met.</div>
            </div>

            <!-- Birthday Discount -->
            <div id="llp-wiz-birthday-fields" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-5">
                        <label for="llp-birthday-field">User Meta Key for Birthday</label>
                        <input type="text" id="llp-birthday-field" name="birthday_field" class="llp-input" value="llp_birthday" placeholder="llp_birthday">
                        <p class="llp-field-help">The WordPress user meta key where the customer's birthday is stored (YYYY-MM-DD format). Default: <code>llp_birthday</code></p>
                    </div>
                </div>
                <div class="llp-info-box">🎂 Set the <strong>Discount Type</strong> and <strong>Amount</strong> above. The system checks the customer's birthday month against the stored user meta field. Set the birthday via WP Admin → Users → Edit User, or integrate with your account page.</div>
            </div>

            <!-- Progressive Loyalty – order count tiers -->
            <div id="llp-wiz-progressive-fields" style="display:none;">
                <h4>Loyalty Tiers <span class="llp-field-opt">(by lifetime order count)</span></h4>
                <p style="font-size:13px;color:#4b5563;margin:0 0 12px;">Each tier activates when the customer's order count reaches the minimum. The highest matching tier is applied.</p>
                <div id="llp-prog-tier-rows"></div>
                <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm" id="llp-add-prog-tier">+ Add Loyalty Tier</button>
            </div>

            <!-- Deposit / Pre-order -->
            <div id="llp-wiz-deposit-fields" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-3">
                        <label for="llp-deposit-pct">Deposit Percentage (%) <span class="llp-required">*</span></label>
                        <input type="number" id="llp-deposit-pct" name="deposit_percentage" class="llp-input" min="1" max="99" value="50" placeholder="e.g. 30">
                        <p class="llp-field-help">Percentage of cart total the customer pays now. e.g. 30 = pay 30% now.</p>
                    </div>
                </div>
                <div class="llp-info-box">🏦 The customer pays the deposit percentage at checkout. The outstanding balance is recorded in the order notes and can be collected before dispatch. No product restriction is applied — the deposit covers the entire cart.</div>
            </div>

            <!-- Cashback / Store Credit -->
            <div id="llp-wiz-cashback-fields" style="display:none;">
                <div class="llp-info-box">💸 Set the <strong>Discount Type</strong> and <strong>Amount</strong> above — this is the cashback value the customer receives. No discount is applied at checkout. After the order is completed, a unique coupon for the cashback amount is automatically generated and emailed to the customer (valid 90 days).</div>
            </div>

            <!-- Auto Sample -->
            <div id="llp-wiz-sample-fields" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-4">
                        <label for="llp-sample-trigger">When to Add Sample</label>
                        <select id="llp-sample-trigger" name="sample_trigger" class="llp-select llp-select--full">
                            <option value="always">Always (every order)</option>
                            <option value="new_customer">New customers only (first order)</option>
                            <option value="product_affinity">Product affinity (qualifying SKUs in cart)</option>
                            <option value="min_spend">Minimum cart spend</option>
                        </select>
                    </div>
                    <div class="llp-form-group llp-col-3" id="llp-sample-min-spend-wrap" style="display:none;">
                        <label for="llp-sample-min-spend">Minimum Spend (R)</label>
                        <input type="number" id="llp-sample-min-spend" name="sample_min_spend" class="llp-input" min="0" step="0.01" value="0" placeholder="e.g. 300">
                    </div>
                </div>
                <div class="llp-form-group">
                    <label class="llp-checkbox-label">
                        <input type="checkbox" name="sample_once_per_customer" id="llp-sample-once" value="1" checked>
                        Give sample only once per customer (tracked after first order)
                    </label>
                </div>
                <div class="llp-info-box">🧪 Enter the <strong>sample product SKU(s)</strong> in the Products step under "Free Item SKUs". For "Product Affinity" trigger, also add the trigger product SKUs under "Qualifying SKUs". The sample is automatically added to the cart at R0.</div>
            </div>

            <h4>Usage Limits</h4>
            <div class="llp-form-row">
                <div class="llp-form-group llp-col-6">
                    <label for="llp-usage-type">Usage Type</label>
                    <select id="llp-usage-type" name="usage_type" class="llp-select llp-select--full">
                        <?php foreach ( LLP_Promotion::get_usage_types() as $k => $v ) : ?>
                            <option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="llp-form-group llp-col-3 llp-show-on-limited" style="display:none;">
                    <label for="llp-usage-limit">Max Uses</label>
                    <input type="number" id="llp-usage-limit" name="usage_limit" class="llp-input" min="1" value="100">
                </div>
            </div>

            <div class="llp-form-row">
                <div class="llp-form-group llp-col-5">
                    <label class="llp-checkbox-label">
                        <input type="checkbox" name="conjunction" id="llp-conjunction" value="1">
                        Allow stacking with other promotions
                    </label>
                    <p class="llp-field-help">If unchecked, customers can only apply one code at checkout.</p>
                </div>
                <div class="llp-form-group llp-col-5">
                    <label class="llp-checkbox-label">
                        <input type="checkbox" name="free_shipping" id="llp-free-shipping" value="1">
                        Include free shipping with this promotion
                    </label>
                </div>
            </div>
        </div>

        <!-- ── Step 4: Products ───────────────────────────────────────────── -->
        <div class="llp-wstep-panel" data-wstep="4">
            <h3 class="llp-wizard__heading">Which products qualify?</h3>
            <p class="llp-wizard__sub">Leave "apply to all" checked for a site-wide promotion, or paste specific SKUs.</p>

            <div class="llp-form-group">
                <label class="llp-checkbox-label">
                    <input type="checkbox" name="applies_to_all" id="llp-applies-to-all" value="1" checked>
                    Apply to all products (no product restriction)
                </label>
            </div>

            <div id="llp-product-fields">
                <!-- Standard qualifying SKU field (hidden for buy_combo_get_y which uses groups below) -->
                <div class="llp-form-group" id="llp-wiz-qualifying-wrap">
                    <label for="llp-qualifying-skus">Qualifying Product SKUs <span class="llp-field-opt">(one per line or comma-separated)</span></label>
                    <textarea id="llp-qualifying-skus" name="qualifying_skus" class="llp-textarea" rows="4" placeholder="SKU001&#10;SKU002&#10;SKU003"></textarea>
                    <div class="llp-sku-actions">
                        <label class="llp-btn llp-btn--secondary llp-btn--sm">
                            📂 Import CSV / Excel
                            <input type="file" accept=".csv,.xlsx,.xls" style="display:none" data-target="llp-qualifying-skus">
                        </label>
                        <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm llp-download-template" data-filename="qualifying_skus_template">
                            ⬇ Template
                        </button>
                    </div>
                </div>

                <!-- Qualifying Groups (Buy Combo Get Y — each group has qty + SKU list) -->
                <div id="llp-wiz-qualifying-groups-wrap" style="display:none;">
                    <div class="llp-section-label" style="margin-bottom:8px;">
                        <strong>Qualifying Product Groups</strong>
                        <span class="llp-field-opt"> — each group must be satisfied independently</span>
                    </div>
                    <div id="llp-qualifying-groups-container"></div>
                    <button type="button" id="llp-add-qualifying-group" class="llp-btn llp-btn--secondary llp-btn--sm" style="margin-top:8px;">
                        + Add Another Qualifying Group
                    </button>
                </div>

                <!-- Target SKUs (Cross-sell Discount — products that receive the discount) -->
                <div id="llp-wiz-target-skus-wrap" style="display:none;">
                    <div class="llp-form-group">
                        <label for="llp-target-skus">Target Product SKUs <span class="llp-field-opt">(get discounted when trigger items are in cart)</span></label>
                        <textarea id="llp-target-skus" name="target_skus" class="llp-textarea" rows="4" placeholder="TARGET001&#10;TARGET002"></textarea>
                    </div>
                </div>

                <!-- Category Selector (Category Discount) -->
                <div id="llp-wiz-category-selector-wrap" style="display:none;">
                    <div class="llp-form-group">
                        <label for="llp-qualifying-categories">Qualifying Product Categories <span class="llp-required">*</span></label>
                        <select id="llp-qualifying-categories" name="qualifying_categories[]" class="llp-select llp-select--full" multiple>
                            <?php
                            $cats = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name' ] );
                            if ( ! is_wp_error( $cats ) ) {
                                foreach ( $cats as $cat ) {
                                    echo '<option value="' . esc_attr( $cat->term_id ) . '">' . esc_html( $cat->name ) . '</option>';
                                }
                            }
                            ?>
                        </select>
                        <p class="llp-field-help">Hold Ctrl/Cmd to select multiple categories.</p>
                    </div>
                </div>

                <!-- Brand GWP free items note -->
                <div id="llp-wiz-brand-gwp-products-note" style="display:none;" class="llp-info-box">
                    🏷️🎁 <strong>Qualifying SKUs</strong> = the brand products whose purchase value counts toward the threshold.<br>
                    <strong>Free Item SKUs</strong> = the gift product(s) auto-added when the threshold is met.
                </div>

                <!-- Free Item Groups (shown for BXgY + GWP + buy_combo_get_y; supports multiple groups with per-group qty) -->
                <div id="llp-wiz-free-skus-wrap" style="display:none;">
                    <div class="llp-section-label" style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                        <strong id="llp-free-skus-label-suffix">Free Item SKUs</strong>
                        <span class="llp-field-opt">(Buy X Get Y — one per line)</span>
                    </div>
                    <div id="llp-free-groups-container">
                        <!-- Groups rendered dynamically by JS; first group pre-rendered here -->
                    </div>
                    <button type="button" id="llp-add-free-group" class="llp-btn llp-btn--secondary llp-btn--sm" style="margin-top:8px;display:none;">
                        + Add Another Free Item Group
                    </button>
                    <!-- Hidden legacy field kept for backward compat / advanced mirror -->
                    <textarea id="llp-free-skus" name="free_skus" style="display:none;"></textarea>
                </div>
            </div>

            <div class="llp-form-group" style="margin-top:12px;">
                <label for="llp-excluded-skus">Excluded Product SKUs <span class="llp-field-opt">(promotion will NOT apply to these)</span></label>
                <textarea id="llp-excluded-skus" name="excluded_skus" class="llp-textarea" rows="3" placeholder="EXCLUDED001&#10;EXCLUDED002"></textarea>
                <div class="llp-sku-actions">
                    <label class="llp-btn llp-btn--secondary llp-btn--sm">
                        📂 Import CSV / Excel
                        <input type="file" accept=".csv,.xlsx,.xls" style="display:none" data-target="llp-excluded-skus">
                    </label>
                    <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm llp-download-template" data-filename="excluded_skus_template">
                        ⬇ Template
                    </button>
                </div>
            </div>
        </div>

        <!-- ── Step 5: Audience ───────────────────────────────────────────── -->
        <div class="llp-wstep-panel" data-wstep="5">
            <h3 class="llp-wizard__heading">Who is this promotion for?</h3>
            <p class="llp-wizard__sub">All filters work together (AND logic) — leave any section empty to skip that restriction.</p>

            <div class="llp-audience-grid">

                <!-- Role filter -->
                <div class="llp-audience-block">
                    <div class="llp-audience-block__header">
                        <span class="llp-audience-block__icon">🎭</span>
                        <div>
                            <strong>Customer Roles</strong>
                            <p>Limit to specific WooCommerce roles, e.g. Wholesale, Retailer.</p>
                        </div>
                    </div>
                    <select id="llp-roles" name="roles[]" class="llp-select llp-select--full llp-cblist-source" multiple style="display:none;">
                        <?php foreach ( $GLOBALS['wp_roles']->roles as $slug => $role ) : ?>
                            <option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $role['name'] ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="llp-field-help">Leave empty = all roles can use this promotion.</p>
                </div>

                <!-- Province filter -->
                <div class="llp-audience-block">
                    <div class="llp-audience-block__header">
                        <span class="llp-audience-block__icon">📍</span>
                        <div>
                            <strong>Provinces (South Africa)</strong>
                            <p>Restrict to customers shipping to selected provinces.</p>
                        </div>
                    </div>
                    <select id="llp-provinces" name="provinces[]" class="llp-select llp-select--full llp-cblist-source" multiple style="display:none;">
                        <?php foreach ( LLP_Promotion::get_south_african_provinces() as $code => $name ) : ?>
                            <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="llp-field-help">Leave empty = all provinces.</p>
                </div>

                <!-- Price list filter -->
                <div class="llp-audience-block">
                    <div class="llp-audience-block__header">
                        <span class="llp-audience-block__icon">💰</span>
                        <div>
                            <strong>Sage Price Lists</strong>
                            <p>Only customers on a matching Sage price list will see this promotion.</p>
                        </div>
                    </div>
                    <select id="llp-price-lists" name="price_lists[]" class="llp-select llp-select--full llp-cblist-source" multiple style="display:none;">
                        <?php
                        global $wpdb;
                        $available_price_lists = $wpdb->get_col(
                            "SELECT DISTINCT meta_value FROM {$wpdb->usermeta}
                             WHERE meta_key = 'price_list' AND meta_value != ''
                             ORDER BY meta_value ASC"
                        );
                        foreach ( $available_price_lists as $pl ) :
                        ?>
                            <option value="<?php echo esc_attr( $pl ); ?>"><?php echo esc_html( $pl ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="llp-field-help">Leave empty = all price lists. Price list is synced from Sage via the customer profile.</p>
                </div>

                <!-- Shipping methods -->
                <div class="llp-audience-block">
                    <div class="llp-audience-block__header">
                        <span class="llp-audience-block__icon">🚚</span>
                        <div>
                            <strong>Shipping Methods</strong>
                            <p>Only apply when a specific shipping method is chosen.</p>
                        </div>
                    </div>
                    <select id="llp-shipping-methods" name="shipping_methods[]" class="llp-select llp-select--full llp-cblist-source" multiple style="display:none;">
                        <?php
                        $zones = WC_Shipping_Zones::get_zones();
                        foreach ( $zones as $zone ) :
                            foreach ( $zone['shipping_methods'] as $method ) :
                        ?>
                            <option value="<?php echo esc_attr( $method->get_rate_id() ); ?>">
                                <?php echo esc_html( $zone['zone_name'] . ' – ' . $method->get_title() ); ?>
                            </option>
                        <?php endforeach; endforeach; ?>
                    </select>
                    <p class="llp-field-help">Leave empty = all shipping methods.</p>
                </div>

                <!-- Specific customers — live search chip input -->
                <div class="llp-audience-block llp-audience-block--full">
                    <div class="llp-audience-block__header">
                        <span class="llp-audience-block__icon">👤</span>
                        <div>
                            <strong>Specific Customers</strong>
                            <p>Target individual customers by name or email. Only these customers can use the promotion.</p>
                        </div>
                    </div>

                    <!-- Chip input wrapper -->
                    <div class="llp-chip-input" id="llp-customer-chip-wrap">
                        <div class="llp-chip-tags" id="llp-chip-tags"></div>
                        <input type="text" class="llp-chip-search" id="llp-customer-search"
                               placeholder="Search by name or email…" autocomplete="off">
                        <div class="llp-chip-dropdown" id="llp-customer-dropdown"></div>
                    </div>
                    <!-- Hidden field stores final comma-separated emails for submission -->
                    <textarea id="llp-customer-emails" name="customer_emails" class="llp-hidden-textarea" style="display:none;"></textarea>
                    <p class="llp-field-help">Leave empty = any customer can use this promotion (subject to role/province filters above).</p>
                </div>

                <!-- Warehouse restriction (always shown; options populated by JS from LLP.warehouses) -->
                <?php $warehouses = json_decode( get_option( 'llp_warehouses', '[]' ), true ) ?: []; ?>
                <div class="llp-audience-block llp-audience-block--full">
                    <div class="llp-audience-block__header">
                        <span class="llp-audience-block__icon">🏭</span>
                        <div>
                            <strong>Stock Warehouse / Sage Location</strong>
                            <p>Restrict fulfilment to a specific Sage warehouse. The location code will be stamped on the order so Sage pulls stock from the correct location.</p>
                        </div>
                    </div>
                    <?php if ( $warehouses ) : ?>
                    <select id="llp-warehouse-code" class="llp-select llp-select--full" multiple style="height:auto;">
                        <?php foreach ( $warehouses as $wh ) : ?>
                            <option value="<?php echo esc_attr( $wh['code'] ); ?>">
                                <?php echo esc_html( $wh['code'] . ' — ' . $wh['name'] ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="llp-field-help">Hold Ctrl / Cmd to select multiple. Leave empty for no warehouse restriction.</p>
                    <?php else : ?>
                    <p class="llp-field-help" style="color:#f59e0b;font-weight:600;">⚠️ No warehouses configured yet. Go to <a href="<?php echo esc_url( admin_url( 'admin.php?page=llp-settings' ) ); ?>">Settings → Sage Warehouses</a> to add your warehouse locations, then return here to restrict this promotion.</p>
                    <input type="hidden" id="llp-warehouse-code" value="">
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <!-- ── Step 6: Schedule ───────────────────────────────────────────── -->
        <div class="llp-wstep-panel" data-wstep="6">
            <h3 class="llp-wizard__heading">When does it run?</h3>
            <p class="llp-wizard__sub">Set a start date and an optional end date, or make it unlimited.</p>

            <div class="llp-form-row">
                <div class="llp-form-group llp-col-6">
                    <label for="llp-start-date">Start Date &amp; Time</label>
                    <input type="text" id="llp-start-date" name="start_date" class="llp-input llp-datepicker" placeholder="YYYY-MM-DD HH:MM">
                </div>
                <div class="llp-form-group llp-col-6" id="llp-end-date-group">
                    <label for="llp-end-date">End Date &amp; Time</label>
                    <input type="text" id="llp-end-date" name="end_date" class="llp-input llp-datepicker" placeholder="YYYY-MM-DD HH:MM">
                </div>
            </div>
            <div class="llp-form-group">
                <label class="llp-checkbox-label">
                    <input type="checkbox" name="is_unlimited" id="llp-is-unlimited" value="1">
                    No expiry date (runs until manually deactivated)
                </label>
            </div>
        </div>

        <!-- ── Step 7: Review ─────────────────────────────────────────────── -->
        <div class="llp-wstep-panel" data-wstep="7">
            <h3 class="llp-wizard__heading">Review &amp; save</h3>
            <p class="llp-wizard__sub">Check your settings before saving. Click any label to go back and edit.</p>

            <div class="llp-review-card" id="llp-review-card">
                <!-- Populated by JS -->
            </div>

            <div class="llp-info-box" style="margin-top:16px;">
                💡 Once saved, the promotion is instantly synced to WooCommerce and the shortcode <code>[llp_product_promo]</code> will start showing it on relevant product pages.
            </div>
        </div>

        <!-- Wizard nav -->
        <div class="llp-wizard-nav">
            <button type="button" class="llp-btn llp-btn--secondary" id="llp-wiz-back" style="display:none;">← Back</button>
            <span class="llp-save-status" id="llp-save-status"></span>
            <div class="llp-wizard-nav__right">
                <button type="button" class="llp-btn llp-btn--secondary" id="llp-cancel-promo">Cancel</button>
                <button type="button" class="llp-btn llp-btn--primary" id="llp-wiz-next">Next →</button>
                <button type="submit" class="llp-btn llp-btn--primary" id="llp-save-promo-btn" style="display:none;">
                    💾 Save Promotion
                </button>
            </div>
        </div>
    </div><!-- /.llp-wizard -->

    <!-- ════════════════════════════════════════════════════════════════════════
         ADVANCED (TAB) MODE
         ════════════════════════════════════════════════════════════════════════ -->
    <div id="llp-advanced" class="llp-advanced" style="display:none;">

        <!-- Builder Tabs -->
        <div class="llp-tabs">
            <button type="button" class="llp-tab llp-tab--active" data-tab="basic">Basic Info</button>
            <button type="button" class="llp-tab" data-tab="discount">Discount</button>
            <button type="button" class="llp-tab" data-tab="products">Products</button>
            <button type="button" class="llp-tab" data-tab="rules">Rules &amp; Restrictions</button>
            <button type="button" class="llp-tab" data-tab="shipping">Shipping</button>
            <button type="button" class="llp-tab" data-tab="schedule">Schedule</button>
        </div>

        <!-- Tab: Basic Info -->
        <div class="llp-tab-panel llp-tab-panel--active" data-panel="basic">
            <div class="llp-form-row">
                <div class="llp-form-group llp-col-6">
                    <label for="llp-adv-name">Promotion Name *</label>
                    <input type="text" id="llp-adv-name" class="llp-input llp-adv-mirror" data-mirror="llp-name" placeholder="e.g. Buy 6 Hair Colours Get Peroxide Free">
                </div>
                <div class="llp-form-group llp-col-3">
                    <label for="llp-adv-code">Promo Code *</label>
                    <div class="llp-input-group">
                        <input type="text" id="llp-adv-code" class="llp-input llp-adv-mirror" data-mirror="llp-promo-code" placeholder="HAIR6FREE" style="text-transform:uppercase">
                        <button type="button" class="llp-btn llp-btn--secondary llp-adv-generate">Generate</button>
                    </div>
                </div>
                <div class="llp-form-group llp-col-3">
                    <label for="llp-adv-sage">Sage Code <span class="llp-required">*</span></label>
                    <?php if ( $sage_codes ) : ?>
                    <select id="llp-adv-sage" class="llp-select llp-adv-mirror" data-mirror="llp-sage-code" required>
                        <option value="">— Select Sage Code —</option>
                        <?php foreach ( $sage_codes as $sc ) : ?>
                            <option value="<?php echo esc_attr( $sc['code'] ); ?>">
                                <?php echo esc_html( $sc['code'] . ( $sc['description'] ? ' — ' . $sc['description'] : '' ) ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php else : ?>
                    <input type="text" id="llp-adv-sage" class="llp-input llp-adv-mirror" data-mirror="llp-sage-code" placeholder="SAGE-001" required>
                    <?php endif; ?>
                </div>
            </div>
            <div class="llp-form-group">
                <label for="llp-adv-desc">Description</label>
                <textarea id="llp-adv-desc" class="llp-textarea llp-adv-mirror" data-mirror="llp-description" rows="3"></textarea>
            </div>
            <div class="llp-form-group">
                <label for="llp-adv-loop-tag-label">Product Grid Tag Label <span class="llp-field-opt">(optional — overrides the auto-generated tag on product cards)</span></label>
                <input type="text" id="llp-adv-loop-tag-label" class="llp-input llp-adv-mirror" data-mirror="llp-loop-tag-label" placeholder="e.g. 3 for the price of 2!">
                <p class="llp-field-help">Leave blank to use the default label generated from the promotion type and values.</p>
            </div>
            <div class="llp-form-row" style="gap:16px;align-items:flex-start;">
                <div class="llp-form-group llp-col-4" style="margin-bottom:0;">
                    <label style="font-weight:600;margin-bottom:6px;display:block;">Tag Side</label>
                    <div style="display:flex;gap:10px;align-items:center;">
                        <label style="display:flex;align-items:center;gap:5px;font-weight:400;cursor:pointer;">
                            <input type="radio" id="llp-adv-loop-tag-side-left" name="loop_tag_side" value="left"> Left
                        </label>
                        <label style="display:flex;align-items:center;gap:5px;font-weight:400;cursor:pointer;">
                            <input type="radio" id="llp-adv-loop-tag-side-right" name="loop_tag_side" value="right"> Right
                        </label>
                    </div>
                    <p class="llp-field-help" style="margin-top:4px;">When two promos apply to the same product, one can sit on each side.</p>
                </div>
                <div class="llp-form-group llp-col-4" style="margin-bottom:0;">
                    <label style="font-weight:600;margin-bottom:6px;display:block;">Hide Tag</label>
                    <label style="display:flex;align-items:center;gap:6px;font-weight:400;cursor:pointer;">
                        <input type="checkbox" id="llp-adv-loop-tag-disabled" class="llp-adv-mirror-check" data-mirror="llp-loop-tag-disabled" value="1"> Hide the product grid tag for this promotion
                    </label>
                </div>
            </div>
            <div class="llp-form-row">
                <div class="llp-form-group llp-col-4">
                    <label for="llp-adv-type">Promotion Type *</label>
                    <select id="llp-adv-type" class="llp-select llp-select--full llp-adv-mirror" data-mirror="llp-type">
                        <?php foreach ( LLP_Promotion::get_promo_types() as $k => $v ) : ?>
                            <option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="llp-form-group llp-col-4">
                    <label for="llp-adv-status">Status</label>
                    <select id="llp-adv-status" class="llp-select llp-select--full llp-adv-mirror" data-mirror="llp-status">
                        <option value="active">Active</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="inactive">Inactive (Draft)</option>
                    </select>
                </div>
                <div class="llp-form-group llp-col-4">
                    <label for="llp-adv-visibility">Visibility</label>
                    <select id="llp-adv-visibility" class="llp-select llp-select--full llp-adv-mirror" data-mirror="llp-visibility">
                        <option value="all">Everyone</option>
                        <option value="logged_in">Logged-in Only</option>
                        <option value="guest">Guests Only</option>
                        <optgroup label="Specific Role">
                            <?php foreach ( $GLOBALS['wp_roles']->roles as $slug => $role ) : ?>
                                <option value="role_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $role['name'] ); ?> only</option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>
            </div>
            <div class="llp-conditional llp-show-on-buy_x_get_y" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-3">
                        <label>Buy Quantity</label>
                        <input type="number" class="llp-input llp-adv-mirror" data-mirror="llp-buy-qty" min="1" value="1">
                    </div>
                    <div class="llp-form-group llp-col-3">
                        <label>Get Quantity (Free)</label>
                        <input type="number" class="llp-input llp-adv-mirror" data-mirror="llp-get-qty" min="1" value="1">
                    </div>
                </div>
                <div class="llp-form-group" style="margin-top:10px;">
                    <label class="llp-toggle-label">
                        <input type="checkbox" id="llp-adv-allow-stacking" name="allow_stacking" value="1">
                        <strong>Allow stacking</strong> — customers earn additional free items for every qualifying set
                    </label>
                </div>
            </div>
            <div class="llp-conditional llp-show-on-buy_x_pay_y" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-3">
                        <label>Buy Quantity</label>
                        <input type="number" class="llp-input llp-adv-mirror" data-mirror="llp-buy-qty" min="1" value="1">
                    </div>
                    <div class="llp-form-group llp-col-3">
                        <label>Fixed Price to Pay (R)</label>
                        <input type="number" class="llp-input llp-adv-mirror" data-mirror="llp-pay-price" min="0.01" step="0.01" placeholder="e.g. 150.00">
                    </div>
                </div>
                <div class="llp-form-group" style="margin-top:10px;">
                    <label class="llp-toggle-label">
                        <input type="checkbox" class="llp-adv-mirror-check" data-mirror="llp-allow-stacking">
                        <strong>Allow stacking</strong> — apply the fixed price for every complete set of items
                    </label>
                </div>
            </div>
            <div class="llp-conditional llp-show-on-buy_x_pay_y_get_z" style="display:none;">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-3">
                        <label>Buy Quantity</label>
                        <input type="number" class="llp-input llp-adv-mirror" data-mirror="llp-buy-qty" min="1" value="1">
                    </div>
                    <div class="llp-form-group llp-col-3">
                        <label>Fixed Price to Pay (R)</label>
                        <input type="number" class="llp-input llp-adv-mirror" data-mirror="llp-pay-price" min="0.01" step="0.01" placeholder="e.g. 150.00">
                    </div>
                    <div class="llp-form-group llp-col-3">
                        <label>Free Items to Choose</label>
                        <input type="number" class="llp-input llp-adv-mirror" data-mirror="llp-get-qty" min="1" value="1">
                    </div>
                </div>
                <div class="llp-form-group" style="margin-top:10px;">
                    <label class="llp-toggle-label">
                        <input type="checkbox" class="llp-adv-mirror-check" data-mirror="llp-allow-stacking">
                        <strong>Allow stacking</strong> — apply the fixed price and free items for every complete set
                    </label>
                </div>
            </div>
        </div>

        <!-- Tab: Discount -->
        <div class="llp-tab-panel" data-panel="discount">
            <div class="llp-conditional llp-hide-on-buy_x_get_y llp-hide-on-affiliate">
                <div class="llp-form-row">
                    <div class="llp-form-group llp-col-4">
                        <label>Discount Type</label>
                        <select class="llp-select llp-select--full llp-adv-mirror" data-mirror="llp-discount-type">
                            <option value="percentage">Percentage (% off)</option>
                            <option value="fixed">Fixed Amount (R off)</option>
                        </select>
                    </div>
                    <div class="llp-form-group llp-col-4">
                        <label>Discount Amount</label>
                        <div class="llp-input-group">
                            <span class="llp-input-prefix">%</span>
                            <input type="number" class="llp-input llp-adv-mirror" data-mirror="llp-discount-value" min="0" step="0.01" value="0">
                        </div>
                    </div>
                    <div class="llp-form-group llp-col-4">
                        <label>Minimum Cart (R)</label>
                        <input type="number" class="llp-input llp-adv-mirror" data-mirror="llp-discount-after" min="0" step="0.01" value="0">
                    </div>
                </div>
            </div>
            <hr class="llp-divider">
            <h4>Usage Limits</h4>
            <div class="llp-form-row">
                <div class="llp-form-group llp-col-6">
                    <label>Usage Type</label>
                    <select class="llp-select llp-select--full llp-adv-mirror" data-mirror="llp-usage-type">
                        <?php foreach ( LLP_Promotion::get_usage_types() as $k => $v ) : ?>
                            <option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="llp-form-group llp-col-3 llp-show-on-limited" style="display:none;">
                    <label>Max Uses</label>
                    <input type="number" class="llp-input llp-adv-mirror" data-mirror="llp-usage-limit" min="1" value="100">
                </div>
            </div>
            <div class="llp-form-row">
                <div class="llp-form-group llp-col-4">
                    <label class="llp-checkbox-label">
                        <input type="checkbox" class="llp-adv-mirror-check" data-mirror="llp-conjunction" value="1">
                        Use in Conjunction with Other Promotions?
                    </label>
                </div>
            </div>
        </div>

        <!-- Tab: Products -->
        <div class="llp-tab-panel" data-panel="products">
            <div class="llp-form-group">
                <label class="llp-checkbox-label">
                    <input type="checkbox" class="llp-adv-mirror-check" data-mirror="llp-applies-to-all" value="1" checked>
                    Apply to all products
                </label>
            </div>
            <!-- Qualifying Groups (bundle / buy_combo_get_y) — mirrors wizard groups section -->
            <div id="llp-adv-qualifying-groups-wrap" style="display:none;">
                <div class="llp-section-label" style="margin-bottom:8px;">
                    <strong id="llp-adv-qual-groups-label">Bundle Product Groups</strong>
                    <span class="llp-field-opt" id="llp-adv-qual-groups-sub"> — each group must have its required quantity in cart</span>
                </div>
                <div id="llp-adv-qualifying-groups-container"></div>
                <button type="button" id="llp-adv-add-qualifying-group" class="llp-btn llp-btn--secondary llp-btn--sm" style="margin-top:8px;">
                    + Add Another Group
                </button>
            </div>

            <div id="llp-adv-qualifying-skus-wrap">
            <div class="llp-form-group">
                <label>Qualifying SKUs</label>
                <textarea class="llp-textarea llp-adv-mirror" data-mirror="llp-qualifying-skus" rows="5" placeholder="SKU001&#10;SKU002"></textarea>
                <div class="llp-sku-actions">
                    <label class="llp-btn llp-btn--secondary llp-btn--sm">
                        📂 Import CSV / Excel
                        <input type="file" accept=".csv,.xlsx,.xls" style="display:none" data-target="llp-qualifying-skus">
                    </label>
                    <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm llp-download-template" data-filename="qualifying_skus_template">
                        ⬇ Template
                    </button>
                </div>
            </div>
            </div>
            <div class="llp-form-group llp-show-on-buy_x_get_y llp-show-on-gift_with_purchase" style="display:none;">
                <label>Free Item SKUs <span class="llp-field-opt">(groups managed in wizard tab — shown here for reference)</span></label>
                <div id="llp-adv-free-groups-container"></div>
                <button type="button" id="llp-adv-add-free-group" class="llp-btn llp-btn--secondary llp-btn--sm" style="margin-top:8px;">
                    + Add Another Free Item Group
                </button>
            </div>
            <div class="llp-form-group">
                <label>Excluded SKUs</label>
                <textarea class="llp-textarea llp-adv-mirror" data-mirror="llp-excluded-skus" rows="3"></textarea>
                <div class="llp-sku-actions">
                    <label class="llp-btn llp-btn--secondary llp-btn--sm">
                        📂 Import CSV / Excel
                        <input type="file" accept=".csv,.xlsx,.xls" style="display:none" data-target="llp-excluded-skus">
                    </label>
                    <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm llp-download-template" data-filename="excluded_skus_template">
                        ⬇ Template
                    </button>
                </div>
            </div>
        </div>

        <!-- Tab: Rules & Restrictions -->
        <div class="llp-tab-panel" data-panel="rules">
            <h4>Role Restrictions</h4>
            <div class="llp-form-group">
                <label>Allowed Roles (leave empty for all)</label>
                <select class="llp-select llp-select--full llp-adv-select2-mirror llp-cblist-source" data-mirror="llp-roles" multiple style="display:none;">
                    <?php foreach ( $GLOBALS['wp_roles']->roles as $slug => $role ) : ?>
                        <option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $role['name'] ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <hr class="llp-divider">
            <h4>Province Restrictions</h4>
            <div class="llp-form-group">
                <label>Allowed Provinces (leave empty for all)</label>
                <select class="llp-select llp-select--full llp-adv-select2-mirror llp-cblist-source" data-mirror="llp-provinces" multiple style="display:none;">
                    <?php foreach ( LLP_Promotion::get_south_african_provinces() as $code => $name ) : ?>
                        <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <hr class="llp-divider">
            <h4>Sage Price List Restrictions</h4>
            <div class="llp-form-group">
                <label>Allowed Price Lists (leave empty for all)</label>
                <select class="llp-select llp-select--full llp-adv-select2-mirror llp-cblist-source" data-mirror="llp-price-lists" multiple style="display:none;">
                    <?php
                    global $wpdb;
                    $available_price_lists = $wpdb->get_col(
                        "SELECT DISTINCT meta_value FROM {$wpdb->usermeta}
                         WHERE meta_key = 'price_list' AND meta_value != ''
                         ORDER BY meta_value ASC"
                    );
                    foreach ( $available_price_lists as $pl ) :
                    ?>
                        <option value="<?php echo esc_attr( $pl ); ?>"><?php echo esc_html( $pl ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <hr class="llp-divider">
            <h4>Specific Customers</h4>
            <div class="llp-audience-block llp-audience-block--full" style="border:none;padding:0;">
                <div class="llp-chip-input" id="llp-adv-customer-chip-wrap">
                    <div class="llp-chip-tags" id="llp-adv-chip-tags"></div>
                    <input type="text" class="llp-chip-search" id="llp-adv-customer-search"
                           placeholder="Search by name or email…" autocomplete="off">
                    <div class="llp-chip-dropdown" id="llp-adv-customer-dropdown"></div>
                </div>
                <p class="llp-field-help">Leave empty = any customer can use this promotion.</p>
            </div>
            <?php if ( $warehouses = json_decode( get_option( 'llp_warehouses', '[]' ), true ) ) : ?>
            <hr class="llp-divider">
            <h4>🏭 Warehouse / Sage Location</h4>
            <div class="llp-form-group">
                <label>Stock Location (leave empty for no restriction)</label>
                <select id="llp-adv-warehouse" class="llp-select llp-select--full" multiple style="height:auto;">
                    <?php foreach ( $warehouses as $wh ) : ?>
                        <option value="<?php echo esc_attr( $wh['code'] ); ?>">
                            <?php echo esc_html( $wh['code'] . ' — ' . $wh['name'] ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="llp-field-help">Hold Ctrl / Cmd to select multiple. Orders using this promotion will have the Sage location code(s) stamped on them for warehouse routing. Leave empty for no restriction.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Tab: Shipping -->
        <div class="llp-tab-panel" data-panel="shipping">
            <div class="llp-form-group">
                <label class="llp-checkbox-label">
                    <input type="checkbox" class="llp-adv-mirror-check" data-mirror="llp-free-shipping" value="1">
                    Allow Free Shipping with this promotion?
                </label>
            </div>
            <div class="llp-form-group">
                <label>Restrict to Shipping Methods (leave empty for all)</label>
                <select class="llp-select llp-select--full llp-adv-select2-mirror llp-cblist-source" data-mirror="llp-shipping-methods" multiple style="display:none;">
                    <?php
                    $zones = WC_Shipping_Zones::get_zones();
                    foreach ( $zones as $zone ) :
                        foreach ( $zone['shipping_methods'] as $method ) :
                    ?>
                        <option value="<?php echo esc_attr( $method->get_rate_id() ); ?>">
                            <?php echo esc_html( $zone['zone_name'] . ' – ' . $method->get_title() ); ?>
                        </option>
                    <?php endforeach; endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Tab: Schedule -->
        <div class="llp-tab-panel" data-panel="schedule">
            <div class="llp-form-row">
                <div class="llp-form-group llp-col-6">
                    <label>Start Date &amp; Time</label>
                    <input type="text" class="llp-input llp-datepicker llp-adv-mirror" data-mirror="llp-start-date" placeholder="YYYY-MM-DD HH:MM">
                </div>
                <div class="llp-form-group llp-col-6">
                    <label>End Date &amp; Time</label>
                    <input type="text" class="llp-input llp-datepicker llp-adv-mirror" data-mirror="llp-end-date" placeholder="YYYY-MM-DD HH:MM">
                </div>
            </div>
            <div class="llp-form-group">
                <label class="llp-checkbox-label">
                    <input type="checkbox" class="llp-adv-mirror-check" data-mirror="llp-is-unlimited" value="1">
                    Unlimited (no expiry date)
                </label>
            </div>
        </div>

        <!-- Advanced footer -->
        <div class="llp-builder-footer">
            <span class="llp-save-status" id="llp-adv-save-status"></span>
            <button type="button" class="llp-btn llp-btn--secondary" id="llp-cancel-promo">Cancel</button>
            <button type="submit" class="llp-btn llp-btn--primary" id="llp-adv-save-btn">
                💾 Save Promotion
            </button>
        </div>
    </div><!-- /.llp-advanced -->

</form>
