/* global LLP, jQuery, flatpickr */
(function($) {
    'use strict';

    // ── Init ──────────────────────────────────────────────────────────────────
    $(document).ready(function() {
        initDatePickers();
        initSelect2();
        initCheckboxMultiselects();
        initTabs();
        initPromoBuilder();
        initWizard();
        initCustomerChipInputs();
        initAdvancedMirrors();
        initCopyCode();
        initAbandonedCart();
        initTypeConditionals();
        initCSVImport();
        initFreeGroupButtons();
        initQualifyingGroupButtons();
        initProgTierButtons();
        initWizardHints();

        // Sample trigger min-spend toggle
        $(document).on('change', '#llp-sample-trigger', function() {
            $('#llp-sample-min-spend-wrap').toggle(this.value === 'min_spend');
        });
    });

    // ── Date pickers ──────────────────────────────────────────────────────────
    function initDatePickers() {
        document.querySelectorAll('.llp-datepicker').forEach(function(el) {
            flatpickr(el, {
                enableTime: true,
                dateFormat: 'Y-m-d H:i',
                allowInput: true,
            });
        });
    }

    // ── Select2 ───────────────────────────────────────────────────────────────
    function initSelect2() {
        if ($.fn.select2) {
            $('.llp-select[multiple]:not(.llp-cblist-source)').select2({ width: '100%', placeholder: '— Select —' });
        }
    }

    // ── Checkbox multiselects (replace Select2 for audience filters) ──────────
    function initCheckboxMultiselects() {
        $('.llp-cblist-source').each(function() {
            const $sel = $(this);

            // Build the visible checkbox list
            const $list = $('<div class="llp-checkbox-list"></div>');
            $sel.after($list);

            $sel.find('option').each(function() {
                const val  = this.value;
                const text = $(this).text();
                const id   = 'llp-cb-' + Math.random().toString(36).slice(2, 8);
                const $item = $(
                    '<label class="llp-checkbox-list__item">' +
                    '<input type="checkbox" id="' + id + '" value="' + val.replace(/"/g, '&quot;') + '">' +
                    '<span>' + $('<span>').text(text).html() + '</span>' +
                    '</label>'
                );
                $list.append($item);
            });

            // Checkbox → hidden select
            $list.on('change', 'input[type="checkbox"]', function() {
                const checked = $list.find('input:checked').map(function() { return this.value; }).get();
                $sel.val(checked);
                // Sync twin panel: if this is a wizard select, update adv mirror; if adv mirror, update wizard
                const id = $sel.attr('id');
                const mirror = $sel.data('mirror');
                if (id) {
                    // wizard select → sync adv mirror
                    const $twin = $('[data-mirror="' + id + '"].llp-cblist-source');
                    if ($twin.length) { $twin.val(checked).trigger('change.cblist'); }
                } else if (mirror) {
                    // adv mirror → sync wizard select
                    const $twin = $('#' + mirror + '.llp-cblist-source');
                    if ($twin.length) { $twin.val(checked).trigger('change.cblist'); }
                }
            });

            // Hidden select → checkboxes (called by setSelect2Values / loadPromo)
            $sel.on('change.cblist', function() {
                const vals = $sel.val() || [];
                $list.find('input[type="checkbox"]').each(function() {
                    this.checked = vals.indexOf(this.value) !== -1;
                });
            });
        });
    }

    // ── Tab switching ─────────────────────────────────────────────────────────
    function initTabs() {
        $(document).on('click', '.llp-tab', function() {
            const panel = $(this).data('tab');
            const $group = $(this).closest('[data-tab-group], .llp-builder-form, .llp-modal__body, .llp-card__body, .llp-card');

            $group.find('.llp-tab').removeClass('llp-tab--active');
            $group.find('.llp-tab-panel').removeClass('llp-tab-panel--active');
            $(this).addClass('llp-tab--active');
            $group.find('[data-panel="' + panel + '"]').addClass('llp-tab-panel--active');
        });
    }

    // ── Promotion Builder ─────────────────────────────────────────────────────
    function initPromoBuilder() {
        // Open modal – new promo (wizard mode)
        $(document).on('click', '#llp-new-promo-btn', function() {
            resetForm();
            switchMode('wizard');
            $('#llp-modal-title').text('Create Promotion');
            $('#llp-promo-modal').show();
            $('body').addClass('llp-modal-open');
        });

        // Open modal – edit promo (advanced mode)
        $(document).on('click', '.llp-edit-promo', function() {
            const id = $(this).data('id');
            loadPromo(id);
        });

        // Close modal
        $(document).on('click', '#llp-modal-close, #llp-cancel-promo', function() {
            closeModal();
        });

        // Backdrop click intentionally disabled — mis-clicking would lose unsaved data

        // Generate code
        $(document).on('click', '#llp-generate-code, .llp-adv-generate', function() {
            const code = 'PROMO-' + Math.random().toString(36).substring(2, 8).toUpperCase();
            $('#llp-promo-code').val(code);
            syncAdvMirror(document.getElementById('llp-promo-code'));
        });

        // Promo code auto-uppercase
        $(document).on('input', '#llp-promo-code', function() {
            this.value = this.value.toUpperCase();
        });

        // Discount type prefix
        $(document).on('change', '#llp-discount-type', function() {
            $('#llp-discount-prefix').text(this.value === 'percentage' ? '%' : 'R');
        });

        // Is unlimited toggle
        $(document).on('change', '#llp-is-unlimited', function() {
            $('#llp-end-date-group').toggle(!this.checked);
        });

        // Usage type toggle
        $(document).on('change', '#llp-usage-type', function() {
            $('.llp-show-on-limited').toggle(this.value === 'limited');
        });

        // Applies to all toggle
        $(document).on('change', '#llp-applies-to-all', function() {
            $('#llp-product-fields').toggle(!this.checked);
        });

        // Save promo (handles both wizard submit and advanced submit)
        $(document).on('submit', '#llp-promo-form', function(e) {
            e.preventDefault();
            // Sync customer emails textarea from chip input before sending
            syncCustomerEmailsFromChips();
            savePromo(new FormData(this));
        });

        // Delete promo
        $(document).on('click', '.llp-delete-promo', function() {
            const id = $(this).data('id');
            if (!confirm(LLP.i18n.confirm_delete)) return;
            $.post(LLP.ajaxUrl, { action: 'llp_delete_promo', nonce: LLP.nonce, id: id }, function(resp) {
                if (resp.success) {
                    $('[data-id="' + id + '"]').closest('tr').fadeOut(400, function() { $(this).remove(); });
                }
            });
        });

        // Mode toggle buttons
        $(document).on('click', '.llp-mode-btn', function() {
            switchMode($(this).data('mode'));
        });
    }

    // ── Wizard ────────────────────────────────────────────────────────────────
    var currentStep = 1;
    var totalSteps  = 7;

    function initWizard() {
        // Type card selection → update hidden #llp-type
        $(document).on('change', 'input[name="__type_visual"]', function() {
            const type = this.value;
            $('#llp-type').val(type).trigger('change');

            // Highlight selected card
            $('.llp-type-card').removeClass('llp-type-card--active');
            $(this).closest('.llp-type-card').addClass('llp-type-card--active');

            // Show Buy X Get Y / Buy X Pay Y quantity fields (step 1)
            // buy_combo_get_y and buy_x_get_same use per-group quantities; only get_qty is global
            const isBxgy = type === 'buy_x_get_y' || type === 'buy_x_pay_y' || type === 'buy_combo_get_y' || type === 'buy_x_get_same' || type === 'buy_x_pay_y_get_z';
            $('#llp-wiz-bxgy').toggle(isBxgy);
            // buy_x_pay_y / buy_x_pay_y_get_z show pay-price field; buy_x_pay_y hides get-qty, buy_x_pay_y_get_z shows both
            $('#llp-get-qty-group').toggle(type !== 'buy_x_pay_y');
            $('#llp-pay-price-group').toggle(type === 'buy_x_pay_y' || type === 'buy_x_pay_y_get_z');
            // Update "get quantity" label
            if (type === 'buy_combo_get_y') {
                $('#llp-get-qty-label').text('Free Quantity (total free items per set)');
            } else if (type === 'buy_x_get_same') {
                $('#llp-get-qty-label').text('Free Quantity (per matching SKU per trigger)');
            } else {
                $('#llp-get-qty-label').text('Get Quantity (Free)');
            }
            // Hide global "Buy Quantity" for combo and buy_x_get_same — each group has its own qty
            $('#llp-buy-qty').closest('.llp-form-group').toggle(type !== 'buy_combo_get_y' && type !== 'buy_x_get_same');

            // Step 3: show/hide discount fields and type-specific panels
            const noDiscount = ['affiliate', 'buy_x_get_y', 'buy_x_pay_y', 'buy_combo_get_y', 'buy_x_get_same', 'buy_x_pay_y_get_z', 'free_shipping', 'tiered_volume', 'gift_with_purchase', 'loyalty', 'referral', 'spend_save', 'brand_gwp', 'progressive_loyalty', 'deposit', 'auto_sample'];
            $('#llp-wiz-discount-fields').toggle(!noDiscount.includes(type));
            $('#llp-wiz-affiliate-note').toggle(type === 'affiliate');
            $('#llp-wiz-bxgy-note').toggle(type === 'buy_x_get_y' || type === 'buy_combo_get_y' || type === 'buy_x_get_same');
            $('#llp-wiz-pay-price-note').toggle(type === 'buy_x_pay_y' || type === 'buy_x_pay_y_get_z');
            $('#llp-wiz-tiered-fields').toggle(type === 'tiered_volume');
            $('#llp-wiz-gwp-fields').toggle(type === 'gift_with_purchase');
            $('#llp-wiz-loyalty-fields').toggle(type === 'loyalty');
            $('#llp-wiz-referral-fields').toggle(type === 'referral');
            $('#llp-wiz-freeshipping-note').toggle(type === 'free_shipping');
            $('#llp-wiz-moq-fields').toggle(type === 'moq_reward');
            $('#llp-wiz-spendsave-fields').toggle(type === 'spend_save');
            $('#llp-wiz-eventcode-note').toggle(type === 'event_code');

            $('#llp-wiz-flash-fields').toggle(type === 'flash_sale');
            $('#llp-wiz-exact-qty-fields').toggle(type === 'exact_qty_deal');
            $('#llp-wiz-category-fields').toggle(type === 'category_discount');
            $('#llp-wiz-crosssell-fields').toggle(type === 'crosssell');
            $('#llp-wiz-brand-gwp-fields').toggle(type === 'brand_gwp');
            $('#llp-wiz-birthday-fields').toggle(type === 'birthday');
            $('#llp-wiz-progressive-fields').toggle(type === 'progressive_loyalty');
            $('#llp-wiz-deposit-fields').toggle(type === 'deposit');
            $('#llp-wiz-cashback-fields').toggle(type === 'cashback');
            $('#llp-wiz-sample-fields').toggle(type === 'auto_sample');

            // Step 4: target SKUs (crosssell) and category selector
            $('#llp-wiz-target-skus-wrap').toggle(type === 'crosssell');
            $('#llp-wiz-category-selector-wrap').toggle(type === 'category_discount');
            $('#llp-wiz-brand-gwp-products-note').toggle(type === 'brand_gwp');

            // Step 4: qualifying groups vs standard qualifying field
            // buy_combo_get_y, bundle, and buy_x_get_same all use per-group SKU lists
            const isComboOrBundle = type === 'buy_combo_get_y' || type === 'bundle' || type === 'buy_x_get_same';
            $('#llp-wiz-qualifying-wrap').toggle(!isComboOrBundle);
            $('#llp-wiz-qualifying-groups-wrap').toggle(isComboOrBundle);
            // Advanced Products tab: show groups wrap, hide flat SKU field for combo/bundle/bxgs
            $('#llp-adv-qualifying-groups-wrap').toggle(isComboOrBundle);
            $('#llp-adv-qualifying-skus-wrap').toggle(!isComboOrBundle);
            // Update the section heading labels (wizard + advanced)
            if (type === 'bundle') {
                $('#llp-wiz-qualifying-groups-wrap .llp-section-label strong').first().text('Bundle Product Groups');
                $('#llp-wiz-qualifying-groups-wrap .llp-section-label span').first().text(' — each group must have its required quantity in cart');
                $('#llp-adv-qual-groups-label').text('Bundle Product Groups');
                $('#llp-adv-qual-groups-sub').text(' — each group must have its required quantity in cart');
            } else if (type === 'buy_x_get_same') {
                $('#llp-wiz-qualifying-groups-wrap .llp-section-label strong').first().text('Qualifying SKU Groups');
                $('#llp-wiz-qualifying-groups-wrap .llp-section-label span').first().text(' — add variant/colour SKUs per group; each SKU triggers independently when its group buy qty is met');
                $('#llp-adv-qual-groups-label').text('Qualifying SKU Groups');
                $('#llp-adv-qual-groups-sub').text(' — each SKU triggers independently when the group\'s buy qty is met');
            } else {
                $('#llp-wiz-qualifying-groups-wrap .llp-section-label strong').first().text('Qualifying Product Groups');
                $('#llp-wiz-qualifying-groups-wrap .llp-section-label span').first().text(' — each group must be satisfied independently');
                $('#llp-adv-qual-groups-label').text('Qualifying Product Groups');
                $('#llp-adv-qual-groups-sub').text(' — each group must be satisfied independently');
            }
            if (isComboOrBundle && $('#llp-qualifying-groups-container .llp-qual-group').length === 0) {
                addQualifyingGroup('#llp-qualifying-groups-container', null);
                if (type !== 'buy_x_get_same') {
                    addQualifyingGroup('#llp-qualifying-groups-container', null); // start with 2 groups for combo/bundle
                }
            }
            if (isComboOrBundle && $('#llp-adv-qualifying-groups-container .llp-qual-group').length === 0) {
                addQualifyingGroup('#llp-adv-qualifying-groups-container', null);
                if (type !== 'buy_x_get_same') {
                    addQualifyingGroup('#llp-adv-qualifying-groups-container', null);
                }
            }

            // Step 4: free SKU label + visibility
            // buy_x_get_same does NOT show a separate free-SKU list — it uses the qualifying SKUs
            const showFreeSkus = ['buy_x_get_y', 'buy_combo_get_y', 'gift_with_purchase', 'brand_gwp', 'auto_sample', 'buy_x_pay_y_get_z'].includes(type);
            $('#llp-wiz-free-skus-wrap').toggle(showFreeSkus);
            // "Add group" button only makes sense for BXgY, combo, and buy_x_pay_y_get_z (GWP auto-adds the first SKU)
            $('#llp-add-free-group').toggle(type === 'buy_x_get_y' || type === 'buy_combo_get_y' || type === 'buy_x_pay_y_get_z');
            if (type === 'gift_with_purchase') {
                $('#llp-free-skus-label-suffix').text('(Gift item SKUs — first is auto-added when threshold met)');
            } else {
                $('#llp-free-skus-label-suffix').text('(one per line)');
            }
            // Ensure at least one free group row is shown when the section becomes visible
            if (showFreeSkus && $('#llp-free-groups-container .llp-free-group').length === 0) {
                addFreeGroup('#llp-free-groups-container', null);
                addFreeGroup('#llp-adv-free-groups-container', null);
            }
        });

        // Tier builder (tiered volume): add/remove rows
        $(document).on('click', '#llp-add-tier', function() {
            addTierRow();
        });
        $(document).on('click', '.llp-tier-remove', function() {
            $(this).closest('.llp-tier-row').remove();
            reindexTiers();
        });

        // Spend & Save tier builder: add/remove rows
        $(document).on('click', '#llp-add-ss-tier', function() {
            addSSTierRow();
        });
        $(document).on('click', '.llp-ss-tier-remove', function() {
            $(this).closest('.llp-tier-row').remove();
            reindexSSTiers();
        });

        // Next button
        $(document).on('click', '#llp-wiz-next', function() {
            if (!validateWizardStep(currentStep)) return;
            if (currentStep < totalSteps) {
                goToStep(currentStep + 1);
            }
        });

        // Back button
        $(document).on('click', '#llp-wiz-back', function() {
            if (currentStep > 1) goToStep(currentStep - 1);
        });
    }

    // ── Tier row builder ──────────────────────────────────────────────────────
    function addTierRow( tier ) {
        const idx = $('#llp-tier-rows .llp-tier-row').length;
        const minQty  = tier ? tier.min_qty        : '';
        const maxQty  = tier ? (tier.max_qty !== null ? tier.max_qty : '') : '';
        const dType   = tier ? tier.discount_type   : 'percentage';
        const dVal    = tier ? tier.discount_value   : '';

        const $row = $('<div class="llp-tier-row">');
        $row.html(
            '<div class="llp-tier-row__fields">' +
            '<div class="llp-form-group">' +
              '<label>Min Qty</label>' +
              '<input type="number" name="tiers[' + idx + '][min_qty]" class="llp-input" min="0" value="' + esc(String(minQty)) + '" placeholder="e.g. 6" required>' +
            '</div>' +
            '<div class="llp-form-group">' +
              '<label>Max Qty <span class="llp-field-opt">(leave blank = open)</span></label>' +
              '<input type="number" name="tiers[' + idx + '][max_qty]" class="llp-input" min="0" value="' + esc(String(maxQty)) + '" placeholder="e.g. 11">' +
            '</div>' +
            '<div class="llp-form-group">' +
              '<label>Discount Type</label>' +
              '<select name="tiers[' + idx + '][discount_type]" class="llp-select">' +
                '<option value="percentage"' + (dType === 'percentage' ? ' selected' : '') + '>% Off</option>' +
                '<option value="fixed"' + (dType === 'fixed' ? ' selected' : '') + '>R Off</option>' +
              '</select>' +
            '</div>' +
            '<div class="llp-form-group">' +
              '<label>Discount Value</label>' +
              '<input type="number" name="tiers[' + idx + '][discount_value]" class="llp-input" min="0" step="0.01" value="' + esc(String(dVal)) + '" placeholder="e.g. 10" required>' +
            '</div>' +
            '<button type="button" class="llp-tier-remove llp-btn llp-btn--sm llp-btn--danger" title="Remove tier">✕</button>' +
            '</div>'
        );
        $('#llp-tier-rows').append($row);
    }

    function reindexTiers() {
        $('#llp-tier-rows .llp-tier-row').each(function(idx) {
            $(this).find('input, select').each(function() {
                const name = $(this).attr('name');
                if (name) $(this).attr('name', name.replace(/tiers\[\d+\]/, 'tiers[' + idx + ']'));
            });
        });
    }

    function getTiersData() {
        const tiers = [];
        $('#llp-tier-rows .llp-tier-row').each(function() {
            const $row = $(this);
            tiers.push({
                min_qty:        $row.find('[name*="min_qty"]').val(),
                max_qty:        $row.find('[name*="max_qty"]').val(),
                discount_type:  $row.find('[name*="discount_type"]').val(),
                discount_value: $row.find('[name*="discount_value"]').val(),
            });
        });
        return tiers;
    }

    // ── Spend & Save tier row builder ─────────────────────────────────────────
    function addSSTierRow( tier ) {
        const idx     = $('#llp-ss-tier-rows .llp-tier-row').length;
        const minVal  = tier ? tier.min_value  : '';
        const maxVal  = tier ? (tier.max_value !== null ? tier.max_value : '') : '';
        const dType   = tier ? tier.discount_type  : 'percentage';
        const dVal    = tier ? tier.discount_value : '';

        const $row = $('<div class="llp-tier-row">');
        $row.html(
            '<div class="llp-tier-row__fields">' +
            '<div class="llp-form-group">' +
              '<label>Min Spend (R)</label>' +
              '<input type="number" name="spend_save_tiers[' + idx + '][min_value]" class="llp-input" min="0" step="0.01" value="' + esc(String(minVal)) + '" placeholder="e.g. 500" required>' +
            '</div>' +
            '<div class="llp-form-group">' +
              '<label>Max Spend (R) <span class="llp-field-opt">(blank = open)</span></label>' +
              '<input type="number" name="spend_save_tiers[' + idx + '][max_value]" class="llp-input" min="0" step="0.01" value="' + esc(String(maxVal)) + '" placeholder="e.g. 999">' +
            '</div>' +
            '<div class="llp-form-group">' +
              '<label>Discount Type</label>' +
              '<select name="spend_save_tiers[' + idx + '][discount_type]" class="llp-select">' +
                '<option value="percentage"' + (dType === 'percentage' ? ' selected' : '') + '>% Off</option>' +
                '<option value="fixed"' + (dType === 'fixed' ? ' selected' : '') + '>R Off</option>' +
              '</select>' +
            '</div>' +
            '<div class="llp-form-group">' +
              '<label>Discount Value</label>' +
              '<input type="number" name="spend_save_tiers[' + idx + '][discount_value]" class="llp-input" min="0" step="0.01" value="' + esc(String(dVal)) + '" placeholder="e.g. 8" required>' +
            '</div>' +
            '<button type="button" class="llp-ss-tier-remove llp-btn llp-btn--sm llp-btn--danger" title="Remove tier">✕</button>' +
            '</div>'
        );
        $('#llp-ss-tier-rows').append($row);
    }

    function reindexSSTiers() {
        $('#llp-ss-tier-rows .llp-tier-row').each(function(idx) {
            $(this).find('input, select').each(function() {
                const name = $(this).attr('name');
                if (name) $(this).attr('name', name.replace(/spend_save_tiers\[\d+\]/, 'spend_save_tiers[' + idx + ']'));
            });
        });
    }

    function getSSTiersData() {
        const tiers = [];
        $('#llp-ss-tier-rows .llp-tier-row').each(function() {
            const $row = $(this);
            tiers.push({
                min_value:      $row.find('[name*="min_value"]').val(),
                max_value:      $row.find('[name*="max_value"]').val(),
                discount_type:  $row.find('[name*="discount_type"]').val(),
                discount_value: $row.find('[name*="discount_value"]').val(),
            });
        });
        return tiers;
    }

    function goToStep(step) {
        currentStep = step;

        // Panels
        $('.llp-wstep-panel').removeClass('llp-wstep-panel--active');
        $('.llp-wstep-panel[data-wstep="' + step + '"]').addClass('llp-wstep-panel--active');

        // Progress indicators
        $('.llp-wstep').removeClass('llp-wstep--active llp-wstep--done');
        $('.llp-wstep').each(function() {
            const s = parseInt($(this).data('step'));
            if (s < step)      $(this).addClass('llp-wstep--done');
            else if (s === step) $(this).addClass('llp-wstep--active');
        });

        // Nav buttons
        $('#llp-wiz-back').toggle(step > 1);
        const isLast = step === totalSteps;
        $('#llp-wiz-next').toggle(!isLast);
        $('#llp-save-promo-btn').toggle(isLast);

        // Build review on last step
        if (isLast) buildReviewCard();

        // Scroll modal body to top
        $('.llp-modal__body').scrollTop(0);

        $(document).trigger('llpWizardStep', [currentStep]);
    }

    function validateWizardStep(step) {
        let valid = true;
        let msg   = '';

        if (step === 2) {
            if (!$('#llp-name').val().trim()) {
                msg = 'Please enter a promotion name.';
                valid = false;
                $('#llp-name').focus();
            } else if (!$('#llp-promo-code').val().trim()) {
                msg = 'Please enter or generate a promo code.';
                valid = false;
                $('#llp-promo-code').focus();
            } else if (!$('#llp-sage-code').val().trim()) {
                msg = 'Sage Code is required. Please enter a Sage code before continuing.';
                valid = false;
                $('#llp-sage-code').focus();
            }
        }

        if (!valid) {
            $('#llp-save-status').text(msg).css('color', '#ef4444');
            setTimeout(() => $('#llp-save-status').text(''), 3000);
        } else {
            $('#llp-save-status').text('');
        }
        return valid;
    }

    function buildReviewCard() {
        const type    = $('#llp-type').val();
        const typeMap = {
            discount: '🏷️ Discount', amount: '🛒 Min Spend', buy_x_get_y: '🎁 Buy X Get Y',
            affiliate: '🔗 Affiliate', tiered_volume: '📊 Tiered Volume', gift_with_purchase: '🎀 Gift with Purchase',
            bundle: '📦 Bundle Discount', free_shipping: '🚚 Free Shipping', loyalty: '⭐ Loyalty Reward', referral: '🤝 Referral',
            moq_reward: '📦 MOQ Reward', spend_save: '💳 Spend & Save', event_code: '🎪 Event Code',
            buy_x_get_same: '🔁 Buy X Get Same Free', buy_x_pay_y_get_z: '💰🎁 Buy X Pay Y Get Z Free',
        };
        const usage   = $('#llp-usage-type').val();
        const usageMap= { unlimited: 'Unlimited', limited: 'Limited (' + ($('#llp-usage-limit').val() || '?') + ' uses)', first_order: 'First Order Only', single_use: 'Single Use Per Email' };

        const roles    = $('#llp-roles').val()            || [];
        const provs    = $('#llp-provinces').val()        || [];
        const emails   = getChipEmails('llp-chip-tags');

        let discount = '—';
        if (type === 'buy_x_pay_y_get_z') {
            const buyQ = $('#llp-buy-qty').val() || 1;
            const payP = parseFloat($('#llp-pay-price').val() || 0).toFixed(2);
            const getQ = $('#llp-get-qty').val() || 1;
            discount = 'Buy ' + buyQ + ' for R' + payP + ' + Get ' + getQ + ' Free';
        } else if (type === 'buy_x_get_y' || type === 'buy_x_get_same') {
            discount = 'Buy ' + ($('#llp-buy-qty').val()||1) + ', Get ' + ($('#llp-get-qty').val()||1) + (type === 'buy_x_get_same' ? ' of Same Free' : ' Free');
        } else if (type === 'affiliate') {
            discount = 'Tracking only';
        } else if (type === 'free_shipping') {
            discount = 'Free shipping applied';
        } else if (type === 'tiered_volume') {
            const tiers = getTiersData();
            discount = tiers.length ? tiers.map(t =>
                (t.min_qty || 0) + (t.max_qty ? '–' + t.max_qty : '+') + ' units → ' +
                t.discount_value + (t.discount_type === 'percentage' ? '%' : ' R') + ' off'
            ).join(' | ') : 'No tiers configured';
        } else if (type === 'gift_with_purchase') {
            const threshold = parseFloat($('#llp-gift-threshold').val() || 0);
            discount = threshold > 0 ? 'Free gift when cart ≥ R' + threshold.toFixed(2) : 'Free gift (no minimum)';
        } else if (type === 'loyalty') {
            const nth = $('#llp-loyalty-nth').val() || '?';
            const win = $('#llp-loyalty-window option:selected').text();
            discount = 'Valid on ' + nth + (parseInt(nth) === 2 ? 'nd' : parseInt(nth) === 3 ? 'rd' : 'th') + ' order (' + win + ')';
            const dt = $('#llp-discount-type').val(), dv = $('#llp-discount-value').val() || '0';
            discount += ' — ' + (dt === 'percentage' ? dv + '% off' : 'R' + parseFloat(dv).toFixed(2) + ' off');
        } else if (type === 'referral') {
            const ref = $('#llp-referral-email').val() || 'not set';
            const rv  = parseFloat($('#llp-referral-reward-value').val() || 0);
            const dt  = $('#llp-discount-type').val(), dv = $('#llp-discount-value').val() || '0';
            discount  = 'New customer gets ' + (dt === 'percentage' ? dv + '%' : 'R' + parseFloat(dv).toFixed(2)) + ' off';
            discount += ' | Referrer (' + ref + ') earns R' + rv.toFixed(2) + ' reward';
        } else if (type === 'moq_reward') {
            const minQ = $('#llp-moq-min-qty').val() || '?';
            const dt   = $('#llp-discount-type').val(), dv = $('#llp-discount-value').val() || '0';
            discount   = 'Order ' + minQ + '+ units → ' + (dt === 'percentage' ? dv + '% off' : 'R' + parseFloat(dv).toFixed(2) + ' off');
        } else if (type === 'spend_save') {
            const ssTiers = getSSTiersData();
            discount = ssTiers.length ? ssTiers.map(t =>
                'R' + (parseFloat(t.min_value)||0).toFixed(0) + (t.max_value ? '–R' + parseFloat(t.max_value).toFixed(0) : '+') + ' → ' +
                t.discount_value + (t.discount_type === 'percentage' ? '%' : ' R') + ' off'
            ).join(' | ') : 'No tiers configured';
        } else if (type === 'event_code') {
            const dt = $('#llp-discount-type').val(), dv = $('#llp-discount-value').val() || '0';
            discount = (dt === 'percentage' ? dv + '% off' : 'R' + parseFloat(dv).toFixed(2) + ' off') + ' | Single use per email';
        } else {
            const dt = $('#llp-discount-type').val();
            const dv = $('#llp-discount-value').val() || '0';
            discount = dt === 'percentage' ? dv + '% off' : 'R' + parseFloat(dv).toFixed(2) + ' off';
            const min = parseFloat($('#llp-discount-after').val()||0);
            if (min > 0) discount += ' (min cart R' + min.toFixed(2) + ')';
        }

        const startDate = $('#llp-start-date').val() || 'Immediately';
        const unlimited = $('#llp-is-unlimited').prop('checked');
        const endDate   = unlimited ? '∞ No expiry' : ($('#llp-end-date').val() || 'Not set');
        const shipping  = ($('#llp-shipping-methods').val()||[]).length ? ($('#llp-shipping-methods').val()||[]).join(', ') : 'Any';

        const row = (label, value) =>
            '<div class="llp-review-row"><span class="llp-review-label">' + label + '</span><span class="llp-review-value">' + value + '</span></div>';

        let html = '<div class="llp-review-section">';
        html += '<div class="llp-review-section__title">📝 Basic Info</div>';
        html += row('Name', esc($('#llp-name').val()));
        html += row('Code', '<strong>' + esc($('#llp-promo-code').val().toUpperCase()) + '</strong>');
        if ($('#llp-sage-code').val()) html += row('Sage Code', esc($('#llp-sage-code').val()));
        html += row('Type', typeMap[type] || type);
        html += row('Status', esc($('#llp-status').val()));
        html += row('Visibility', esc($('#llp-visibility').val()));
        html += '</div>';

        html += '<div class="llp-review-section">';
        html += '<div class="llp-review-section__title">💰 Discount & Usage</div>';
        html += row('Discount', discount);
        html += row('Usage', usageMap[usage] || usage);
        html += row('Stacking', $('#llp-conjunction').prop('checked') ? 'Allowed' : 'Not allowed');
        html += row('Free Shipping', $('#llp-free-shipping').prop('checked') ? 'Yes' : 'No');
        html += '</div>';

        const warehouseCodes = ($('#llp-warehouse-code').val() || []).filter(Boolean);
        let warehouseLabel = '';
        if (warehouseCodes.length && LLP.warehouses) {
            warehouseLabel = warehouseCodes.map(function(code) {
                const wh = LLP.warehouses.find(w => w.code === code);
                return wh ? code + ' — ' + wh.name : code;
            }).join(', ');
        }

        html += '<div class="llp-review-section">';
        html += '<div class="llp-review-section__title">👥 Audience</div>';
        html += row('Roles', roles.length ? roles.join(', ') : 'All roles');
        html += row('Provinces', provs.length ? provs.join(', ') : 'All provinces');
        html += row('Customers', emails.length ? emails.join(', ') : 'All customers');
        html += row('Shipping Method', shipping);
        if (warehouseLabel) html += row('🏭 Warehouse', esc(warehouseLabel));
        html += '</div>';

        html += '<div class="llp-review-section">';
        html += '<div class="llp-review-section__title">📅 Schedule</div>';
        html += row('Start', esc(startDate));
        html += row('End', esc(endDate));
        html += '</div>';

        $('#llp-review-card').html(html);
    }

    function esc(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    // ── Mode toggle ───────────────────────────────────────────────────────────
    function switchMode(mode) {
        if (mode === 'wizard') {
            $('#llp-wizard').show();
            $('#llp-advanced').hide();
            $('#llp-mode-wizard').addClass('llp-mode-btn--active');
            $('#llp-mode-advanced').removeClass('llp-mode-btn--active');
            // Reset to step 1
            currentStep = 1;
            goToStep(1);
        } else {
            $('#llp-wizard').hide();
            $('#llp-advanced').show();
            $('#llp-mode-advanced').addClass('llp-mode-btn--active');
            $('#llp-mode-wizard').removeClass('llp-mode-btn--active');
            // Init select2 on advanced mode selects
            if ($.fn.select2) {
                $('#llp-advanced .llp-select[multiple]').each(function() {
                    if (!$(this).hasClass('select2-hidden-accessible')) {
                        $(this).select2({ width: '100%', placeholder: '— Select —' });
                    }
                });
            }
        }
    }

    // ── Customer Chip Inputs ──────────────────────────────────────────────────
    // Supports both #llp-customer-chip-wrap (wizard) and #llp-adv-customer-chip-wrap (advanced)

    var chipSearchTimer = null;

    function initCustomerChipInputs() {
        // Delegate for both wizard and advanced chip inputs
        $(document).on('input', '.llp-chip-search', function() {
            const $input = $(this);
            const $dropdown = $input.siblings('.llp-chip-dropdown');
            const q = $input.val().trim();

            clearTimeout(chipSearchTimer);
            if (q.length < 2) { $dropdown.hide().empty(); return; }

            chipSearchTimer = setTimeout(function() {
                $.get(LLP.ajaxUrl, {
                    action: 'llp_get_customers_search',
                    nonce: LLP.nonce,
                    q: q
                })
                .done(function(resp) {
                    $dropdown.empty();
                    if (!resp || !resp.success || !resp.data || !resp.data.customers || !resp.data.customers.length) {
                        const errMsg = (resp && resp.data && resp.data.message) ? resp.data.message : 'No customers found for "' + q + '"';
                        $dropdown.append('<div class="llp-chip-option llp-chip-option--empty">' + esc(errMsg) + '</div>');
                        $dropdown.show();
                        return;
                    }
                    resp.data.customers.forEach(function(c) {
                        let label = c.name + ' — ' + c.email;
                        if (c.customer_code) label += ' [' + c.customer_code + ']';
                        else if (c.company)  label += ' (' + c.company + ')';
                        const $opt = $('<div class="llp-chip-option">')
                            .text(label)
                            .attr('data-email', c.email)
                            .attr('data-name', c.name);
                        $opt.on('click', function() {
                            addChip($input.closest('.llp-chip-input').find('.llp-chip-tags'), c.email, c.name + (c.customer_code ? ' [' + c.customer_code + ']' : ''));
                            $input.val('');
                            $dropdown.hide().empty();
                        });
                        $dropdown.append($opt);
                    });
                    $dropdown.show();
                })
                .fail(function(xhr) {
                    $dropdown.empty();
                    $dropdown.append('<div class="llp-chip-option llp-chip-option--empty">Search error (HTTP ' + xhr.status + ') — check browser console</div>');
                    $dropdown.show();
                });
            }, 300);
        });

        // Allow typing an email directly and pressing Enter/comma to add as chip
        $(document).on('keydown', '.llp-chip-search', function(e) {
            if (e.key === 'Enter' || e.key === ',') {
                e.preventDefault();
                const val = $(this).val().replace(',', '').trim();
                if (val && val.includes('@')) {
                    addChip($(this).closest('.llp-chip-input').find('.llp-chip-tags'), val, val);
                    $(this).val('');
                    $(this).siblings('.llp-chip-dropdown').hide().empty();
                }
            }
            // Backspace removes last chip when input is empty
            if (e.key === 'Backspace' && !$(this).val()) {
                const $tags = $(this).closest('.llp-chip-input').find('.llp-chip-tags');
                $tags.find('.llp-chip').last().remove();
            }
        });

        // Close dropdown on outside click
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.llp-chip-input').length) {
                $('.llp-chip-dropdown').hide().empty();
            }
        });
    }

    function addChip($tagContainer, email, name) {
        // Avoid duplicates
        let exists = false;
        $tagContainer.find('.llp-chip').each(function() {
            if ($(this).data('email') === email) exists = true;
        });
        if (exists) return;

        const $chip = $('<div class="llp-chip">')
            .attr('data-email', email)
            .attr('title', email);
        $chip.append($('<span>').text(name || email));
        $chip.append($('<button type="button" class="llp-chip__remove" aria-label="Remove">×</button>').on('click', function() {
            // Remove from both wizard and advanced panels so they stay in sync
            const removedEmail = $chip.data('email');
            $('#llp-chip-tags, #llp-adv-chip-tags').find('.llp-chip').filter(function() {
                return $(this).data('email') === removedEmail;
            }).remove();
        }));
        $tagContainer.append($chip);
    }

    function getChipEmails(tagContainerId) {
        const emails = [];
        $('#' + tagContainerId + ' .llp-chip').each(function() {
            const e = $(this).data('email');
            if (e) emails.push(e);
        });
        return emails;
    }

    function syncCustomerEmailsFromChips() {
        // Both panels are kept in sync on add/remove, so either is the authoritative source.
        // Use wizard panel; fall back to advanced panel if wizard is empty (edge case).
        const wizEmails = getChipEmails('llp-chip-tags');
        const advEmails = getChipEmails('llp-adv-chip-tags');
        const all = wizEmails.length ? wizEmails : advEmails;
        $('#llp-customer-emails').val(all.join('\n'));
    }

    // ── Advanced Mirror ───────────────────────────────────────────────────────
    // Advanced mode inputs are cosmetic duplicates that mirror into the real hidden fields

    function initAdvancedMirrors() {
        // Text/select mirrors: on change, update the real wizard field
        $(document).on('input change', '.llp-adv-mirror', function() {
            syncAdvMirror(this);
        });

        // Select2 multi-select mirrors (roles, provinces, shipping methods)
        $(document).on('change', '.llp-adv-select2-mirror', function() {
            const mirrorId = $(this).data('mirror');
            if (!mirrorId) return;
            const $target = $('#' + mirrorId);
            if ($target.length) {
                $target.val($(this).val()).trigger('change');
            }
        });

        // Checkbox mirrors
        $(document).on('change', '.llp-adv-mirror-check', function() {
            const mirrorId = $(this).data('mirror');
            const $target  = $('#' + mirrorId);
            if ($target.length) $target.prop('checked', this.checked).trigger('change');
        });

        // Advanced generate button for code
        $(document).on('click', '.llp-adv-generate', function() {
            const code = 'PROMO-' + Math.random().toString(36).substring(2, 8).toUpperCase();
            $('#llp-promo-code').val(code);
            // Update the adv input that mirrors it
            $('[data-mirror="llp-promo-code"]').val(code);
        });
    }

    function syncAdvMirror(el) {
        const mirrorId = el.dataset && el.dataset.mirror;
        if (!mirrorId) return;
        const $target = $('#' + mirrorId);
        if (!$target.length) return;
        $target.val(el.value);
        // Trigger change so conditionals fire
        if (el.tagName === 'SELECT') $target.trigger('change');
    }

    function loadPromo(id) {
        $('#llp-modal-title').text('Edit Promotion');
        switchMode('advanced');
        $('#llp-promo-modal').show();
        $('body').addClass('llp-modal-open');
        resetForm();

        $.get(LLP.ajaxUrl, { action: 'llp_get_promo', nonce: LLP.nonce, id: id }, function(resp) {
            if (!resp.success) return;
            const p = resp.data;

            // Real (wizard) fields
            $('#llp-promo-id').val(p.id);
            $('#llp-name').val(p.name);
            $('#llp-promo-code').val(p.promo_code);
            $('#llp-sage-code').val(p.sage_code);
            $('#llp-description').val(p.description);
            $('#llp-loop-tag-label').val(p.loop_tag_label || '');
            // All loop_tag_side radios share the same name so one call sets both wizard + advanced
            $('input[name="loop_tag_side"]').val([p.loop_tag_side || 'left']);
            const tagDisabled = parseInt(p.loop_tag_disabled, 10) === 1;
            $('#llp-loop-tag-disabled').prop('checked', tagDisabled);
            $('#llp-adv-loop-tag-disabled').prop('checked', tagDisabled);
            $('#llp-type').val(p.type).trigger('change');
            $('#llp-status').val(p.status);
            $('#llp-visibility').val(p.visibility);
            $('#llp-discount-type').val(p.discount_type).trigger('change');
            $('#llp-discount-value').val(p.discount_value);
            $('#llp-discount-after').val(p.discount_after_amount);
            $('#llp-usage-type').val(p.usage_type).trigger('change');
            $('#llp-usage-limit').val(p.usage_limit);
            $('#llp-buy-qty').val(p.buy_quantity);
            $('#llp-get-qty').val(p.get_quantity);
            $('#llp-allow-stacking').prop('checked', p.allow_stacking == 1);
            $('#llp-adv-allow-stacking').prop('checked', p.allow_stacking == 1);
            $('#llp-free-shipping').prop('checked', p.free_shipping == 1);
            $('#llp-conjunction').prop('checked', p.conjunction == 1);
            $('#llp-applies-to-all').prop('checked', p.applies_to_all == 1).trigger('change');
            $('#llp-is-unlimited').prop('checked', p.is_unlimited == 1).trigger('change');
            $('#llp-start-date').val(p.start_date || '');
            $('#llp-end-date').val(p.end_date || '');

            // Mirror values into advanced fields
            $('#llp-advanced input.llp-adv-mirror, #llp-advanced textarea.llp-adv-mirror, #llp-advanced select.llp-adv-mirror').each(function() {
                const mirrorId = this.dataset.mirror;
                if (mirrorId) $(this).val($('#' + mirrorId).val());
            });
            $('#llp-advanced .llp-adv-mirror-check').each(function() {
                const mirrorId = this.dataset.mirror;
                if (mirrorId) $(this).prop('checked', $('#' + mirrorId).prop('checked'));
            });

            // Re-init datepickers for filled values
            initDatePickers();

            // SKUs — set wizard fields then sync to advanced mirrors
            $('#llp-qualifying-skus').val(p.qualifying_skus ? p.qualifying_skus.join('\n') : '');
            $('#llp-excluded-skus').val(p.excluded_skus ? p.excluded_skus.join('\n') : '');
            $('[data-mirror="llp-qualifying-skus"]').val($('#llp-qualifying-skus').val());
            $('[data-mirror="llp-excluded-skus"]').val($('#llp-excluded-skus').val());

            // Qualifying groups (buy_combo_get_y, bundle, and buy_x_get_same)
            $('#llp-qualifying-groups-container').empty();
            $('#llp-adv-qualifying-groups-container').empty();
            if ((p.type === 'buy_combo_get_y' || p.type === 'bundle' || p.type === 'buy_x_get_same') && p.qualifying_groups && p.qualifying_groups.length > 0) {
                p.qualifying_groups.forEach(function(g) {
                    addQualifyingGroup('#llp-qualifying-groups-container', g);
                    addQualifyingGroup('#llp-adv-qualifying-groups-container', g);
                });
            }

            // Free item groups — populate dynamic group containers
            $('#llp-free-groups-container').empty();
            $('#llp-adv-free-groups-container').empty();
            const freeGroups = p.free_groups && p.free_groups.length ? p.free_groups : null;
            if (freeGroups) {
                freeGroups.forEach(function(g) {
                    addFreeGroup('#llp-free-groups-container', g);
                    addFreeGroup('#llp-adv-free-groups-container', g);
                });
            } else {
                // Legacy: single group from flat free_skus
                const legacySku = p.free_skus ? p.free_skus.join('\n') : '';
                addFreeGroup('#llp-free-groups-container', { quantity: parseInt(p.get_quantity, 10) || 1, skus: legacySku ? p.free_skus : [] });
                addFreeGroup('#llp-adv-free-groups-container', { quantity: parseInt(p.get_quantity, 10) || 1, skus: legacySku ? p.free_skus : [] });
            }
            // Keep hidden legacy field updated (used by advanced mirror pattern)
            $('#llp-free-skus').val(p.free_skus ? p.free_skus.join('\n') : '');
            // Wizard free-SKU wrapper: the wizard type-card handler isn't fired during loadPromo,
            // so explicitly sync its visibility so switching to wizard tab works correctly.
            const loadShowFreeSkus = ['buy_x_get_y', 'buy_combo_get_y', 'gift_with_purchase', 'brand_gwp', 'auto_sample', 'buy_x_pay_y_get_z'].includes(p.type);
            $('#llp-wiz-free-skus-wrap').toggle(loadShowFreeSkus);
            $('#llp-add-free-group').toggle(p.type === 'buy_x_get_y' || p.type === 'buy_combo_get_y' || p.type === 'buy_x_pay_y_get_z');

            // New fields
            if ($('#llp-gift-threshold').length) $('#llp-gift-threshold').val(p.gift_threshold || 0);
            if ($('#llp-loyalty-nth').length) $('#llp-loyalty-nth').val(p.loyalty_nth_order || '');
            if ($('#llp-loyalty-window').length) $('#llp-loyalty-window').val(p.loyalty_window || 'all_time');
            if ($('#llp-referral-email').length) $('#llp-referral-email').val(p.referral_referrer_email || '');
            if ($('#llp-referral-reward-type').length) $('#llp-referral-reward-type').val(p.referral_reward_type || 'discount_code');
            if ($('#llp-referral-reward-value').length) $('#llp-referral-reward-value').val(p.referral_reward_value || 0);

            // New B2B fields
            if ($('#llp-moq-min-qty').length) $('#llp-moq-min-qty').val(p.moq_min_qty || 0);

            // buy_x_pay_y / buy_x_pay_y_get_z: discount_value stores the fixed pay price
            if (p.type === 'buy_x_pay_y' || p.type === 'buy_x_pay_y_get_z') {
                $('#llp-pay-price').val(p.discount_value || '');
                // The generic mirror sync (line 827) ran before #llp-pay-price was set,
                // so explicitly re-sync the advanced mirror now.
                $('[data-mirror="llp-pay-price"]').val(p.discount_value || '');
            }

            // Tiers (tiered volume)
            $('#llp-tier-rows').empty();
            if (p.tiers && p.tiers.length) {
                p.tiers.forEach(function(t) { addTierRow(t); });
            }

            // Spend & Save tiers
            $('#llp-ss-tier-rows').empty();
            if (p.spend_save_tiers && p.spend_save_tiers.length) {
                p.spend_save_tiers.forEach(function(t) { addSSTierRow(t); });
            }

            // Customer emails → chips (both wizard + advanced panels)
            const emails = p.customers || [];
            $('#llp-chip-tags').empty();
            $('#llp-adv-chip-tags').empty();
            emails.forEach(function(email) {
                addChip($('#llp-chip-tags'),     email, email);
                addChip($('#llp-adv-chip-tags'), email, email);
            });
            $('#llp-customer-emails').val(emails.join('\n'));

            // Trigger type card visual update for the loaded type
            $('input[name="__type_visual"][value="' + (p.type || 'discount') + '"]').prop('checked', true).trigger('change');

            // Warehouse (multi-select — must use setSelect2Values so Select2 UI refreshes)
            var warehouseCodes = p.warehouse_codes || [];
            setSelect2Values('#llp-warehouse-code', warehouseCodes);
            setSelect2Values('#llp-adv-warehouse',  warehouseCodes);

            // Select2 multi-selects (wizard & advanced mirrors)
            setSelect2Values('#llp-roles', p.roles || []);
            setSelect2Values('#llp-provinces', p.provinces || []);
            setSelect2Values('#llp-shipping-methods', p.shipping_methods || []);
            setSelect2Values('#llp-price-lists', p.price_lists || []);
            // Sync advanced panel Select2 mirrors
            $('[data-mirror="llp-roles"]').filter('.llp-adv-select2-mirror').val(p.roles || []).trigger('change');
            $('[data-mirror="llp-provinces"]').filter('.llp-adv-select2-mirror').val(p.provinces || []).trigger('change');
            $('[data-mirror="llp-shipping-methods"]').filter('.llp-adv-select2-mirror').val(p.shipping_methods || []).trigger('change');
            $('[data-mirror="llp-price-lists"]').filter('.llp-adv-select2-mirror').val(p.price_lists || []).trigger('change');

            // Flash sale days
            $('.llp-flash-day').prop('checked', false);
            if (p.flash_sale_days && p.flash_sale_days.length) {
                p.flash_sale_days.forEach(function(d) {
                    $('input.llp-flash-day[value="' + d + '"]').prop('checked', true);
                });
            }
            // Flash times
            if (p.flash_sale_start_time) $('#llp-flash-start').val(p.flash_sale_start_time);
            if (p.flash_sale_end_time) $('#llp-flash-end').val(p.flash_sale_end_time);
            // Exact qty
            if (p.exact_qty) $('#llp-exact-qty').val(p.exact_qty);
            // Category selector
            if (p.qualifying_categories && p.qualifying_categories.length) {
                $('#llp-qualifying-categories').val(p.qualifying_categories.map(String));
            }
            // Target SKUs
            $('#llp-target-skus').val(p.target_skus ? p.target_skus.join('\n') : '');
            // Birthday field
            if (p.birthday_field) $('#llp-birthday-field').val(p.birthday_field);
            // Progressive tiers
            $('#llp-prog-tier-rows').empty();
            if (p.progressive_tiers && p.progressive_tiers.length) {
                p.progressive_tiers.forEach(function(t) { addProgTierRow(t); });
            } else if ($('#llp-wiz-progressive-fields').is(':visible')) {
                addProgTierRow(null);
            }
            // Deposit
            if (p.deposit_percentage) $('#llp-deposit-pct').val(p.deposit_percentage);
            // Sample fields
            if (p.sample_trigger) $('#llp-sample-trigger').val(p.sample_trigger).trigger('change');
            if (p.sample_once_per_customer) $('#llp-sample-once').prop('checked', !!parseInt(p.sample_once_per_customer));
            if (p.sample_min_spend) $('#llp-sample-min-spend').val(p.sample_min_spend);
        });
    }

    function setSelect2Values(selector, values) {
        const el = $(selector);
        if (!el.length) return;
        el.val(values);
        if (el.hasClass('llp-cblist-source')) {
            el.trigger('change.cblist');
        } else if ($.fn.select2) {
            el.trigger('change');
        }
    }

    function savePromo(formData) {
        formData.append('action', 'llp_save_promo');
        formData.append('nonce', LLP.nonce);

        // Free item groups — collect from whichever container has data
        const wizGroups = collectFreeGroups('#llp-free-groups-container');
        const advGroups = collectFreeGroups('#llp-adv-free-groups-container');
        // Use wizard groups if they have SKUs, otherwise fall back to advanced
        const activeGroups = wizGroups.some(g => g.skus.trim()) ? wizGroups : advGroups;
        formData.append('free_groups_json', JSON.stringify(activeGroups));

        // Qualifying groups (buy_combo_get_y and bundle) — prefer wizard container if it has data
        const wizQualGroups = collectQualifyingGroups('#llp-qualifying-groups-container');
        const advQualGroups = collectQualifyingGroups('#llp-adv-qualifying-groups-container');
        const activeQualGroups = wizQualGroups.some(g => g.skus.trim()) ? wizQualGroups : advQualGroups;
        if (activeQualGroups.some(g => g.skus.trim())) {
            formData.append('qualifying_groups_json', JSON.stringify(activeQualGroups));
        }

        // Multi-select roles, provinces, shipping_methods, price_lists
        const roles = $('#llp-roles').val() || [];
        const provinces = $('#llp-provinces').val() || [];
        const shippingMethods = $('#llp-shipping-methods').val() || [];
        const priceLists = $('#llp-price-lists').val() || [];

        roles.forEach(r => formData.append('roles[]', r));
        provinces.forEach(p => formData.append('provinces[]', p));
        shippingMethods.forEach(m => formData.append('shipping_methods[]', m));
        priceLists.forEach(pl => formData.append('price_lists[]', pl));

        // Warehouse (multi-select — merge wizard + advanced, deduplicate)
        const wizWh = Array.from(document.querySelectorAll('#llp-warehouse-code option:checked')).map(o => o.value).filter(Boolean);
        const advWh = Array.from(document.querySelectorAll('#llp-adv-warehouse option:checked')).map(o => o.value).filter(Boolean);
        const warehouseCodes = [...new Set([...wizWh, ...advWh])];
        warehouseCodes.forEach(wc => formData.append('warehouse_codes[]', wc));

        // Both save buttons + both status spans
        const $btns   = $('#llp-save-promo-btn, #llp-adv-save-btn');
        const $status = $('#llp-save-status, #llp-adv-save-status');

        $btns.prop('disabled', true).text(LLP.i18n.loading);
        $status.text('').css('color', '');

        fetch(LLP.ajaxUrl, { method: 'POST', body: formData })
            .then(r => r.json())
            .then(resp => {
                $btns.prop('disabled', false).text('💾 Save Promotion');
                if (resp.success) {
                    $status.text(resp.data.message).css('color', '#10b981');
                    setTimeout(() => { closeModal(); location.reload(); }, 1200);
                } else {
                    $status.text(resp.data.message || LLP.i18n.error).css('color', '#ef4444');
                }
            })
            .catch(function() {
                $btns.prop('disabled', false).text('💾 Save Promotion');
                $status.text(LLP.i18n.error).css('color', '#ef4444');
            });
    }

    function resetForm() {
        const form = document.getElementById('llp-promo-form');
        if (form) form.reset();
        $('#llp-promo-id').val('');
        $('#llp-save-status, #llp-adv-save-status').text('');
        // Clear chips
        $('#llp-chip-tags, #llp-adv-chip-tags').empty();
        $('#llp-customer-emails').val('');
        // Clear tiers
        $('#llp-tier-rows').empty();
        $('#llp-ss-tier-rows').empty();
        // Clear dynamic group containers so previous promo data is not carried over
        $('#llp-free-groups-container').empty();
        $('#llp-adv-free-groups-container').empty();
        $('#llp-qualifying-groups-container').empty();
        $('#llp-adv-qualifying-groups-container').empty();
        $('#llp-prog-tier-rows').empty();
        // Reset type card visual
        $('.llp-type-card').removeClass('llp-type-card--active');
        $('.llp-type-card').first().addClass('llp-type-card--active');
        $('input[name="__type_visual"]').first().prop('checked', true).trigger('change');
        // Reset wizard
        currentStep = 1;
        goToStep(1);
        // Reset advanced tabs
        $('#llp-advanced .llp-tab').first().trigger('click');
        // Reset Select2 multi-selects (wizard + advanced mirrors)
        setSelect2Values('#llp-roles', []);
        setSelect2Values('#llp-provinces', []);
        setSelect2Values('#llp-shipping-methods', []);
        $('[data-mirror="llp-roles"], [data-mirror="llp-provinces"], [data-mirror="llp-shipping-methods"]')
            .filter('.llp-adv-select2-mirror').val([]).trigger('change');
        // Reset conditionals
        initTypeConditionals();
    }

    function closeModal() {
        $('#llp-promo-modal').hide();
        $('body').removeClass('llp-modal-open');
    }

    // ── Promotion Type Conditionals ────────────────────────────────────────────
    function initTypeConditionals() {
        $(document).on('change', '#llp-type', function() {
            const type = this.value;
            // buy_x_get_same also shows buy/get qty fields (same as buy_x_get_y)
            const isBxgy = type === 'buy_x_get_y' || type === 'buy_x_get_same';
            document.querySelectorAll('.llp-show-on-buy_x_get_y').forEach(el => {
                el.style.display = isBxgy ? '' : 'none';
            });
            document.querySelectorAll('.llp-show-on-gift_with_purchase').forEach(el => {
                // show for buy_x_get_y, gift_with_purchase, buy_combo_get_y, and buy_x_pay_y_get_z (free SKU field)
                el.style.display = (type === 'buy_x_get_y' || type === 'gift_with_purchase' || type === 'buy_combo_get_y' || type === 'buy_x_pay_y_get_z') ? '' : 'none';
            });
            document.querySelectorAll('.llp-show-on-buy_x_pay_y').forEach(el => {
                el.style.display = type === 'buy_x_pay_y' ? '' : 'none';
            });
            document.querySelectorAll('.llp-show-on-buy_x_pay_y_get_z').forEach(el => {
                el.style.display = type === 'buy_x_pay_y_get_z' ? '' : 'none';
            });
            document.querySelectorAll('.llp-hide-on-buy_x_get_y').forEach(el => {
                el.style.display = isBxgy ? 'none' : '';
            });
            document.querySelectorAll('.llp-hide-on-affiliate').forEach(el => {
                el.style.display = type === 'affiliate' ? 'none' : '';
            });
        });

        const currentType = document.getElementById('llp-type');
        if (currentType) $(currentType).trigger('change');
    }

    // ── Copy Code ─────────────────────────────────────────────────────────────
    function initCopyCode() {
        $(document).on('click', '.llp-copy-code', function() {
            const code = $(this).data('code');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(code).then(() => {
                    const orig = $(this).text();
                    $(this).text(LLP.i18n.copied);
                    setTimeout(() => $(this).text(orig), 1500);
                });
            }
        });
    }

    // ── Free Item Groups ───────────────────────────────────────────────────────

    /**
     * Build the HTML for a single free-item group row.
     * @param {string} containerId  - '#llp-free-groups-container' or '#llp-adv-free-groups-container'
     * @param {object} data         - {quantity:1, skus:[]} optional pre-fill
     */
    function addFreeGroup(containerId, data) {
        const $container = $(containerId);

        // Make container a horizontal flex row (groups sit side-by-side)
        $container.css({
            display: 'flex',
            flexDirection: 'row',
            flexWrap: 'nowrap',
            overflowX: 'auto',
            gap: '12px',
            alignItems: 'flex-start',
            paddingBottom: '8px',
        });

        const idx     = $container.find('.llp-free-group').length;
        const qty     = (data && data.quantity) ? data.quantity : 1;
        const skuText = (data && data.skus && data.skus.length) ? data.skus.join('\n') : '';
        const label   = 'Group ' + (idx + 1);

        const html = `
            <div class="llp-free-group" data-group="${idx}" style="flex:0 0 240px;width:240px;min-width:220px;box-sizing:border-box;border:1px solid #e5e7eb;border-radius:8px;padding:14px;background:#f9fafb;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <strong style="font-size:13px;">🎁 ${label}</strong>
                    ${idx > 0 ? `<button type="button" class="llp-btn llp-btn--sm llp-remove-free-group" style="background:#fee2e2;color:#ef4444;border:none;cursor:pointer;padding:2px 8px;">✕</button>` : ''}
                </div>
                <div style="margin-bottom:8px;">
                    <label style="font-size:12px;display:block;margin-bottom:4px;">Qty to give</label>
                    <input type="number" class="llp-input llp-free-group-qty" min="1" value="${qty}" style="max-width:70px;padding:4px 6px;">
                </div>
                <textarea class="llp-textarea llp-free-group-skus" rows="4" placeholder="One SKU per line&#10;SHAMPOO001&#10;SHAMPOO002" style="width:100%;box-sizing:border-box;">${skuText}</textarea>
                <div class="llp-sku-actions" style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap;">
                    <label class="llp-btn llp-btn--secondary llp-btn--sm" style="cursor:pointer;">
                        📂 CSV
                        <input type="file" accept=".csv,.xlsx,.xls" style="display:none;" data-free-group="${idx}" data-container="${containerId}">
                    </label>
                    <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm llp-download-template" data-filename="free_skus_group_${idx + 1}_template">⬇ Template</button>
                </div>
            </div>`;
        $container.append(html);
        updateFreeGroupRemoveButtons(containerId);
    }

    function updateFreeGroupRemoveButtons(containerId) {
        const groups = $(containerId).find('.llp-free-group');
        groups.find('.llp-remove-free-group').toggle(groups.length > 1);
    }

    /** Collect all free groups from a container into [{quantity, skus:'...'}, ...] */
    function collectFreeGroups(containerId) {
        const groups = [];
        $(containerId).find('.llp-free-group').each(function() {
            const qty  = parseInt($(this).find('.llp-free-group-qty').val(), 10) || 1;
            const skus = $(this).find('.llp-free-group-skus').val().trim();
            groups.push({ quantity: qty, skus: skus });
        });
        return groups;
    }

    /** Wire up add/remove buttons for both wizard and advanced containers */
    function initFreeGroupButtons() {
        $(document).on('click', '#llp-add-free-group', function() {
            addFreeGroup('#llp-free-groups-container', null);
        });
        $(document).on('click', '#llp-adv-add-free-group', function() {
            addFreeGroup('#llp-adv-free-groups-container', null);
        });
        $(document).on('click', '.llp-remove-free-group', function() {
            const $group = $(this).closest('.llp-free-group');
            const containerId = '#' + $group.closest('[id$="-container"]').attr('id');
            $group.remove();
            // Re-number remaining group labels
            $(containerId).find('.llp-free-group').each(function(i) {
                $(this).attr('data-group', i).find('strong').text('🎁 Free Item Group ' + (i + 1));
            });
            updateFreeGroupRemoveButtons(containerId);
        });
        // File import inside free groups
        $(document).on('change', 'input[type="file"][data-free-group]', function() {
            const $textarea = $(this).closest('.llp-free-group').find('.llp-free-group-skus');
            const file = this.files[0];
            if (!file) return;
            const ext = file.name.split('.').pop().toLowerCase();
            const self = this;
            const appendSkus = function(skus) {
                const existing = $textarea.val().trim();
                $textarea.val((existing ? existing + '\n' : '') + skus.join('\n'));
                self.value = '';
            };
            if ((ext === 'xlsx' || ext === 'xls') && typeof XLSX !== 'undefined') {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const data = new Uint8Array(e.target.result);
                    const wb   = XLSX.read(data, { type: 'uint8array' });
                    const sheet = wb.Sheets[wb.SheetNames[0]];
                    const rows  = XLSX.utils.sheet_to_json(sheet, { header: 1 });
                    const skus  = [];
                    rows.forEach(function(row) {
                        const val = row[0] != null ? String(row[0]).trim() : '';
                        if (val && val.toLowerCase() !== 'sku') skus.push(val);
                    });
                    appendSkus(skus);
                };
                reader.readAsArrayBuffer(file);
            } else {
                const fd = new FormData();
                fd.append('action', 'llp_import_skus');
                fd.append('nonce', LLP.nonce);
                fd.append('sku_file', file);
                fetch(LLP.ajaxUrl, { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(resp => { if (resp.success && resp.data.skus) appendSkus(resp.data.skus); });
            }
        });
    }

    // ── Qualifying Groups (Buy Combo Get Y) ────────────────────────────────────

    function addQualifyingGroup(containerId, data) {
        const $container = $(containerId);
        const idx        = $container.find('.llp-qual-group').length;
        const qty        = (data && data.quantity) ? data.quantity : 1;
        const skuText    = (data && data.skus && data.skus.length) ? data.skus.join('\n') : '';
        const label      = 'Qualifying Group ' + (idx + 1);

        const html = `
            <div class="llp-qual-group" data-group="${idx}" style="border:1px solid #e5e7eb;border-radius:8px;padding:14px;margin-bottom:10px;background:#f9fafb;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <strong style="font-size:13px;">🧩 ${label}</strong>
                    ${idx > 0 ? `<button type="button" class="llp-btn llp-btn--sm llp-remove-qual-group" style="background:#fee2e2;color:#ef4444;border:none;cursor:pointer;">✕ Remove</button>` : ''}
                </div>
                <div class="llp-form-row" style="margin-bottom:8px;">
                    <div class="llp-form-group llp-col-3" style="margin-bottom:0;">
                        <label style="font-size:12px;">Required qty from this group</label>
                        <input type="number" class="llp-input llp-qual-group-qty" min="1" value="${qty}" style="max-width:80px;">
                    </div>
                </div>
                <textarea class="llp-textarea llp-qual-group-skus" rows="3" placeholder="One SKU per line&#10;COLOUR001&#10;COLOUR002">${skuText}</textarea>
            </div>`;
        $container.append(html);
        updateQualGroupRemoveButtons(containerId);
    }

    function updateQualGroupRemoveButtons(containerId) {
        const groups = $(containerId).find('.llp-qual-group');
        groups.find('.llp-remove-qual-group').toggle(groups.length > 1);
    }

    function collectQualifyingGroups(containerId) {
        const groups = [];
        $(containerId).find('.llp-qual-group').each(function() {
            const qty  = parseInt($(this).find('.llp-qual-group-qty').val(), 10) || 1;
            const skus = $(this).find('.llp-qual-group-skus').val().trim();
            groups.push({ quantity: qty, skus: skus });
        });
        return groups;
    }

    function initQualifyingGroupButtons() {
        $(document).on('click', '#llp-add-qualifying-group', function() {
            addQualifyingGroup('#llp-qualifying-groups-container', null);
        });
        $(document).on('click', '#llp-adv-add-qualifying-group', function() {
            addQualifyingGroup('#llp-adv-qualifying-groups-container', null);
        });
        $(document).on('click', '.llp-remove-qual-group', function() {
            const $group     = $(this).closest('.llp-qual-group');
            const $container = $group.closest('[id$="-qualifying-groups-container"]');
            const containerId = '#' + $container.attr('id');
            $group.remove();
            $container.find('.llp-qual-group').each(function(i) {
                $(this).attr('data-group', i).find('strong').text('🧩 Qualifying Group ' + (i + 1));
            });
            updateQualGroupRemoveButtons(containerId);
        });
    }

    // ── Progressive Loyalty Tiers ──────────────────────────────────────────────

    function addProgTierRow(data) {
        const idx = $('#llp-prog-tier-rows .llp-prog-tier').length;
        const minOrders    = (data && data.min_orders !== undefined) ? data.min_orders : (idx === 0 ? 1 : '');
        const discVal      = (data && data.discount_value !== undefined) ? data.discount_value : '';
        const discType     = (data && data.discount_type) ? data.discount_type : 'percentage';
        const html = `
            <div class="llp-prog-tier llp-tier-row" style="display:flex;gap:8px;align-items:center;margin-bottom:8px;">
                <div class="llp-form-group" style="flex:1;margin:0;">
                    <label style="font-size:12px;">Min Orders</label>
                    <input type="number" name="prog_tiers[${idx}][min_orders]" class="llp-input" min="0" value="${minOrders}" placeholder="e.g. 1">
                </div>
                <div class="llp-form-group" style="flex:1;margin:0;">
                    <label style="font-size:12px;">Discount</label>
                    <input type="number" name="prog_tiers[${idx}][discount_value]" class="llp-input" min="0" step="0.01" value="${discVal}" placeholder="e.g. 10">
                </div>
                <div class="llp-form-group" style="flex:1;margin:0;">
                    <label style="font-size:12px;">Type</label>
                    <select name="prog_tiers[${idx}][discount_type]" class="llp-select">
                        <option value="percentage" ${discType==='percentage'?'selected':''}>%</option>
                        <option value="fixed" ${discType==='fixed'?'selected':''}>R</option>
                    </select>
                </div>
                <button type="button" class="llp-btn llp-btn--sm llp-remove-prog-tier" style="background:#fee2e2;color:#ef4444;border:none;margin-top:18px;cursor:pointer;">✕</button>
            </div>`;
        $('#llp-prog-tier-rows').append(html);
    }

    function initProgTierButtons() {
        $(document).on('click', '#llp-add-prog-tier', function() {
            addProgTierRow(null);
        });
        $(document).on('click', '.llp-remove-prog-tier', function() {
            $(this).closest('.llp-prog-tier').remove();
            // Re-index
            $('#llp-prog-tier-rows .llp-prog-tier').each(function(i) {
                $(this).find('[name^="prog_tiers["]').each(function() {
                    const name = $(this).attr('name').replace(/prog_tiers\[\d+\]/, 'prog_tiers[' + i + ']');
                    $(this).attr('name', name);
                });
            });
        });
    }

    // ── CSV / Excel Import ─────────────────────────────────────────────────────
    function initCSVImport() {
        $(document).on('change', 'input[type="file"][data-target]', function() {
            const targetId = $(this).data('target');
            const file = this.files[0];
            if (!file) return;

            const ext = file.name.split('.').pop().toLowerCase();
            const self = this;

            if ((ext === 'xlsx' || ext === 'xls') && typeof XLSX !== 'undefined') {
                // Parse Excel in browser using SheetJS
                const reader = new FileReader();
                reader.onload = function(e) {
                    const data     = new Uint8Array(e.target.result);
                    const workbook = XLSX.read(data, { type: 'uint8array' });
                    const sheet    = workbook.Sheets[workbook.SheetNames[0]];
                    const rows     = XLSX.utils.sheet_to_json(sheet, { header: 1 });
                    const skus     = [];
                    rows.forEach(function(row) {
                        const val = row[0] != null ? String(row[0]).trim() : '';
                        if (val && val.toLowerCase() !== 'sku') skus.push(val);
                    });
                    populateSkuTarget(targetId, skus);
                };
                reader.readAsArrayBuffer(file);
            } else {
                // CSV — send to server
                const fd = new FormData();
                fd.append('action', 'llp_import_skus');
                fd.append('nonce', LLP.nonce);
                fd.append('sku_file', file);
                fetch(LLP.ajaxUrl, { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(resp => {
                        if (resp.success && resp.data.skus) {
                            populateSkuTarget(targetId, resp.data.skus);
                        }
                    });
            }
            self.value = '';
        });

        // Template download (requires SheetJS)
        $(document).on('click', '.llp-download-template', function() {
            const filename = $(this).data('filename') || 'sku_template';
            if (typeof XLSX === 'undefined') { alert('SheetJS not loaded yet. Please wait and try again.'); return; }
            const ws = XLSX.utils.aoa_to_sheet([['SKU'], ['SKU001'], ['SKU002'], ['SKU003']]);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'SKUs');
            XLSX.writeFile(wb, filename + '.xlsx');
        });
    }

    function populateSkuTarget(targetId, skus) {
        const target = document.getElementById(targetId);
        if (!target) return;
        const existing = target.value.trim();
        target.value = (existing ? existing + '\n' : '') + skus.join('\n');
        $(target).trigger('input'); // fires syncAdvMirror
        // Also sync the matching advanced mirror
        $('[data-mirror="' + targetId + '"]').val(target.value);
    }

    // ── Per-promotion AI Insight ──────────────────────────────────────────────
    $(document).on('click', '.llp-promo-ai-insight', function() {
        const id   = $(this).data('id');
        const name = $(this).data('name');

        $('#llp-ai-insight-promo-name').text('AI Insight – ' + name);
        $('#llp-ai-insight-body').html('<p class="llp-text-muted" style="margin:0;">⏳ Asking the AI agent…</p>');
        $('#llp-ai-insight-modal').show();
        $('body').addClass('llp-modal-open');

        $.post(LLP.ajaxUrl, { action: 'llp_get_promo_insight', nonce: LLP.nonce, promo_id: id }, function(resp) {
            if (resp.success && resp.data.insight) {
                const ins = resp.data.insight;
                $('#llp-ai-insight-body').html(
                    '<div class="llp-insight llp-insight--' + (ins.priority || 'medium') + '" style="width:100%;">' +
                    '<strong>' + ins.title + '</strong><p style="margin-top:8px;line-height:1.6;">' + ins.message + '</p></div>'
                );
            } else {
                const msg = (resp.data && resp.data.message) ? resp.data.message : LLP.i18n.error;
                $('#llp-ai-insight-body').html(
                    '<div class="llp-insight llp-insight--high" style="width:100%;"><strong>⚠️ Could not get insight</strong>' +
                    '<p>' + msg + '</p>' +
                    (msg.includes('Settings') ? '<p><a href="admin.php?page=llp-settings">Go to Settings →</a></p>' : '') +
                    '</div>'
                );
            }
        });
    });

    $(document).on('click', '#llp-ai-insight-close', function() {
        $('#llp-ai-insight-modal').hide();
        $('body').removeClass('llp-modal-open');
    });

    // ── Abandoned Cart Actions ────────────────────────────────────────────────
    function initAbandonedCart() {
        $(document).on('click', '.llp-send-abandoned-email', function() {
            const id = $(this).data('id');
            const btn = $(this);
            btn.prop('disabled', true).text('Sending…');
            $.post(LLP.ajaxUrl, { action: 'llp_send_abandoned_email', nonce: LLP.nonce, id: id }, function(resp) {
                btn.prop('disabled', false).text(resp.success ? '✓ Sent' : 'Error');
            });
        });

        $(document).on('click', '.llp-delete-abandoned', function() {
            if (!confirm('Remove this abandoned cart record?')) return;
            const id = $(this).data('id');
            $.post(LLP.ajaxUrl, { action: 'llp_delete_abandoned', nonce: LLP.nonce, id: id }, function(resp) {
                if (resp.success) $('[data-id="' + id + '"]').closest('tr').fadeOut(300, function() { $(this).remove(); });
            });
        });
    }

    // ── Wizard Field Tour ─────────────────────────────────────────────────────

    var llpTourStops = [
        // ── STEP 1 ─────────────────────────────────────────────────────────────
        { step:1, types:[],
          sel:'.llp-type-cards', hl:'.llp-type-cards',
          title:'Choose Your Promotion Type',
          tip:'Each card represents a different promotion mechanic. Hover over a card to read the description beneath it. Pick the one that best describes the deal you want to run — you can change it later by going back to Step 1.',
          what:'Click the card that matches your campaign goal (e.g. "Buy X Get Y" for a free-item deal, "Flash Sale" for a time-limited discount).' },
        { step:1, types:['buy_x_get_y','buy_x_pay_y','buy_combo_get_y','buy_x_pay_y_get_z'],
          sel:'#llp-buy-qty',
          title:'Buy Quantity',
          tip:'The number of qualifying items the customer must add to their cart. For Buy X Get Y: the minimum to unlock a free item. For Buy X Pay Y / Buy X Pay Y Get Z: the total set size (e.g. Buy 6 means any 6 qualifying items).',
          what:'e.g. 6 — customer must add at least 6 qualifying items to qualify.' },
        { step:1, types:['buy_x_get_y','buy_x_pay_y'],
          sel:'#llp-get-qty',
          title:'Get / Pay Quantity',
          tip:'For Buy X Get Y: how many free items the customer earns per qualifying set. For Buy X Pay Y: how many they actually pay for — the remaining cheapest items are discounted to zero automatically.',
          what:'B6G1: enter 1. B3P2: enter 2 (customer pays for 2 of the 3).' },
        { step:1, types:['buy_x_pay_y_get_z'],
          sel:'#llp-pay-price',
          title:'Fixed Price to Pay (R)',
          tip:'The total rand amount the customer pays for the qualifying set of items. The difference between the regular price and this amount is automatically discounted.',
          what:'e.g. 300.00 — customer pays R300 for the set of qualifying items.' },
        { step:1, types:['buy_x_pay_y_get_z'],
          sel:'#llp-get-qty',
          title:'Free Items to Choose',
          tip:'How many free items the customer can pick from the free item list per qualifying set. The customer chooses from the free item SKUs you define in Step 4.',
          what:'e.g. 1 — customer picks 1 free item per qualifying set.' },
        { step:1, types:['buy_x_get_y','buy_x_pay_y','buy_combo_get_y','buy_x_pay_y_get_z'],
          sel:'#llp-allow-stacking', hl:'#llp-allow-stacking',
          title:'Allow Stacking',
          tip:'When ticked, the deal repeats for every qualifying set in the cart. Buy 12 with B6G1 and stacking ON → 2 free items. With stacking OFF → only 1 free item no matter how many qualifying items are in the cart.',
          what:'Enable for volume buyers. Disable for one-free-item-only campaigns.' },

        // ── STEP 2 ─────────────────────────────────────────────────────────────
        { step:2, types:[],
          sel:'#llp-name',
          title:'Promotion Name',
          tip:'Your internal reference name — visible in the promotions list and all analytics reports. It also populates the title of the customer-facing promotion banner when shortcodes are used on product pages. Make it descriptive so your team knows at a glance what the deal is.',
          what:'e.g. "Buy 6 Colours Get Peroxide Free" or "April 20% Colour Sale 2026"' },
        { step:2, types:[],
          sel:'#llp-promo-code',
          title:'Promo Code',
          tip:'The code your customers type at checkout to redeem this promotion. Keep it short (under 15 chars), uppercase, and memorable. Click "Generate" for a random alphanumeric code, or create a branded one. This is also the code used in auto-apply logic and shortcode filters.',
          what:'e.g. HAIR6FREE, B3P2CLR, BDAY15, DEPOCT25 — short, memorable, uppercase.' },
        { step:2, types:[],
          sel:'#llp-sage-code',
          title:'Sage Code',
          tip:'Links this promotion to your Sage accounting system. When a customer uses this promotion, the selected Sage code is stamped on the WooCommerce order so Sage can assign the discount to the correct ledger. Configure available codes first in Settings → Sage Codes.',
          what:'Select from the dropdown. If empty, go to Settings → Sage Codes and add your codes first.' },
        { step:2, types:[],
          sel:'#llp-description',
          title:'Customer-Facing Description',
          tip:'Optional but recommended. This text appears in the promotion banner shown on product pages when you use the [llp_product_promo] shortcode. Write it from the customer\'s perspective — make it clear, enticing, and action-oriented.',
          what:'e.g. "Buy any 6 Wella hair colours and choose a free peroxide — mix and match any shades!"' },
        { step:2, types:[],
          sel:'#llp-status',
          title:'Status',
          tip:'"Active" makes the promotion live right now. "Scheduled" keeps it inactive until the start date you set in Step 6. "Inactive / Draft" saves it without publishing — useful while building or waiting for approval.',
          what:'Active for immediate launch. Scheduled to plan ahead. Inactive while setting up.' },
        { step:2, types:[],
          sel:'#llp-visibility',
          title:'Visibility',
          tip:'Controls who can see and use this promotion. "Everyone" = all customers including guests. "Logged-in only" = requires a WooCommerce account. Role-specific options lock it to one customer type. Note: role restriction in Step 5 gives more granular control with multiple roles.',
          what:'Trade promotions → Wholesale role. Public sales → Everyone. First-time deals → Logged-in only.' },

        // ── STEP 3 ─────────────────────────────────────────────────────────────
        { step:3, types:['discount','amount','bundle','loyalty','referral','moq_reward','event_code','flash_sale','exact_qty_deal','cashback','birthday','crosssell','category_discount','free_shipping','spend_save'],
          sel:'#llp-discount-type',
          title:'Discount Type',
          tip:'"Percentage (% off)" deducts a proportion of the qualifying cart value — scales with order size. "Fixed Amount (R off)" deducts a flat Rand amount regardless of cart size. Use percentage for proportional savings; use fixed for a clear, predictable Rand saving.',
          what:'% for proportional savings (10% off). Fixed R for flat deductions (R50 off).' },
        { step:3, types:['discount','amount','bundle','loyalty','referral','moq_reward','event_code','flash_sale','exact_qty_deal','cashback','birthday','crosssell','category_discount','free_shipping','spend_save'],
          sel:'#llp-discount-value',
          title:'Discount Amount',
          tip:'Enter the numeric value of the discount. If type is Percentage, enter the % (e.g. 10 for 10% off). If Fixed, enter the Rand value (e.g. 50 for R50 off). The prefix symbol updates to show which is active.',
          what:'e.g. 10 for 10% off, or 50 for R50 off. For cashback: this is the reward the customer earns post-order.' },
        { step:3, types:['discount','amount','moq_reward','free_shipping'],
          sel:'#llp-discount-after',
          title:'Minimum Cart Value (R)',
          tip:'Optional. The cart total must reach this Rand amount before the discount applies. Enter 0 for no minimum. Useful for encouraging higher basket sizes — e.g. "10% off only when you spend over R500".',
          what:'e.g. 500 for minimum spend R500. Leave 0 for no minimum.' },
        { step:3, types:['tiered_volume'],
          sel:'#llp-add-tier', hl:'#llp-wiz-tiered-fields',
          title:'Price Tiers',
          tip:'Define each quantity break. Click "+ Add Tier" and fill in: Min Qty (first quantity that qualifies), Max Qty (optional, leave blank for open top tier), and the discount % or Rand amount. The highest tier the cart qualifies for is applied. Add at least 2 tiers.',
          what:'e.g. Tier 1: Min 6, Max 11, 5% off. Tier 2: Min 12, Max 23, 10% off. Tier 3: Min 24, blank, 15% off.' },
        { step:3, types:['gift_with_purchase'],
          sel:'#llp-gift-threshold',
          title:'Spend Threshold (R)',
          tip:'The minimum cart subtotal before the free gift is auto-added. When the cart drops below this, the gift is automatically removed. Set to 0 to always add the gift regardless of cart total. The gift SKU is configured in the Products step.',
          what:'e.g. 750 — gift is auto-added when the customer\'s cart reaches R750.' },
        { step:3, types:['loyalty'],
          sel:'#llp-loyalty-nth',
          title:'Reward on Which Order?',
          tip:'Enter the order number that triggers this reward. Orders are counted by the customer\'s email address. e.g. 5 = this discount is only valid on their 5th ever order. Combine with "Single Use Per Email" in Usage Type to prevent double-dipping.',
          what:'e.g. 5 for a 5th-order reward. 10 for a 10th-order milestone.' },
        { step:3, types:['loyalty'],
          sel:'#llp-loyalty-window',
          title:'Order Count Window',
          tip:'"All time" counts every order the customer has ever placed. "Monthly" resets the counter on the 1st of each month. "Yearly" resets on 1 January. Use "All time" for simple lifetime loyalty, "Monthly" for monthly repeat-purchase incentives.',
          what:'All time for lifetime loyalty. Monthly/Yearly for recurring periodic rewards.' },
        { step:3, types:['referral'],
          sel:'#llp-referral-email',
          title:'Referring Customer Email',
          tip:'The email address of the person sharing this code — the referrer. When a new customer uses this code and their order completes, a unique reward coupon is automatically generated and emailed to THIS address. One referral code per referrer.',
          what:'e.g. jane@example.com — the person who will share the code and receive the reward.' },
        { step:3, types:['referral'],
          sel:'#llp-referral-reward-type',
          title:'Referrer Reward Type',
          tip:'"Auto-generated discount code" creates a unique one-time WooCommerce coupon for the referrer worth the reward value in Rand. "Percentage" creates a %-off coupon. The coupon is emailed automatically once the referred order is completed.',
          what:'"Auto-generated discount code" recommended — creates a clear Rand-value reward coupon.' },
        { step:3, types:['referral'],
          sel:'#llp-referral-reward-value',
          title:'Referrer Reward Amount',
          tip:'The monetary value of the reward coupon emailed to the referrer. If reward type is "Auto-generated", this is a Rand amount (e.g. 50 = R50 coupon). If "Percentage", this is the % off. The new customer\'s discount is set in the Discount Amount field above.',
          what:'e.g. 50 for a R50 reward coupon. The new customer\'s discount (above) is separate.' },
        { step:3, types:['moq_reward'],
          sel:'#llp-moq-min-qty',
          title:'Minimum Order Quantity',
          tip:'The minimum number of qualifying items that must be in the cart before the reward discount fires. There is only one threshold — unlike Tiered Volume which has multiple levels. You either hit the MOQ or you don\'t.',
          what:'e.g. 50 — discount fires when 50 or more qualifying items are in the cart.' },
        { step:3, types:['spend_save'],
          sel:'#llp-add-ss-tier', hl:'#llp-wiz-spendsave-fields',
          title:'Spend & Save Tiers',
          tip:'Define each Rand spend bracket. Click "+ Add Spend Tier" and fill in: Min Spend, Max Spend (leave blank for open top), and the discount %. The highest bracket the cart value reaches is applied. Add at least 2 tiers.',
          what:'e.g. R500–R999 = 5%. R1000–R1999 = 10%. R2000+ = 15% (Max blank).' },
        { step:3, types:['flash_sale'],
          sel:'.llp-flash-day', hl:'#llp-wiz-flash-fields .llp-form-group',
          title:'Flash Sale Active Days',
          tip:'Tick the days of the week the flash sale runs. The promotion auto-applies at the start time and auto-removes at the end time on these days. Leave all unticked for every day. Outside the selected days, the coupon is invalid even if manually entered.',
          what:'e.g. Tick "Wed" for a weekly Wednesday flash deal.' },
        { step:3, types:['flash_sale'],
          sel:'#llp-flash-start',
          title:'Flash Sale Start Time',
          tip:'The daily time the flash sale becomes active. Uses your WordPress site\'s configured timezone (Settings → General). The promotion auto-applies exactly at this time. Leave blank for midnight (00:00 start).',
          what:'e.g. 09:00 — flash sale starts at 9am on the selected days.' },
        { step:3, types:['flash_sale'],
          sel:'#llp-flash-end',
          title:'Flash Sale End Time',
          tip:'The daily time the flash sale closes. The promotion is automatically removed from qualifying carts at this time. Outside this window the code is completely invalid even if typed manually.',
          what:'e.g. 13:00 — flash sale ends at 1pm. Window: 09:00–13:00.' },
        { step:3, types:['exact_qty_deal'],
          sel:'#llp-exact-qty',
          title:'Exact Quantity Required',
          tip:'The customer must have EXACTLY this many qualifying items in their cart — not one more, not one less. Adding or removing a single item removes the discount. This enforces precise pack sizes unlike a minimum-quantity deal.',
          what:'e.g. 12 — only exactly 12 qualifying items qualifies. 11 or 13 = no discount.' },
        { step:3, types:['brand_gwp'],
          sel:'#llp-brand-gwp-threshold',
          title:'Brand Minimum Spend (R)',
          tip:'The minimum spend specifically on the brand\'s qualifying SKUs before the free gift is triggered. The full cart total is ignored — only spend on the SKUs listed in Qualifying Products below counts. Other brands\' products in the cart are excluded from this calculation.',
          what:'e.g. 500 — customer must spend R500 on the brand\'s qualifying SKUs.' },
        { step:3, types:['birthday'],
          sel:'#llp-birthday-field',
          title:'Birthday User Meta Key',
          tip:'The WordPress user meta key where the customer\'s date of birth is stored (format: YYYY-MM-DD). The default "llp_birthday" works with the built-in account field. If your theme or a WooCommerce account plugin stores the birthday under a different meta key, change it here.',
          what:'Leave as "llp_birthday" unless your system uses a different user meta field.' },
        { step:3, types:['progressive_loyalty'],
          sel:'#llp-add-prog-tier', hl:'#llp-wiz-progressive-fields',
          title:'Loyalty Tiers',
          tip:'Click "+ Add Loyalty Tier" for each tier. Each tier needs: Min Orders (lifetime order count threshold) and the discount % or Rand amount. The system finds the highest tier the customer qualifies for and applies it automatically as a cart fee.',
          what:'e.g. Tier 1: 5 orders → 5% off. Tier 2: 10 orders → 10% off. Tier 3: 20 orders → 15% off.' },
        { step:3, types:['deposit'],
          sel:'#llp-deposit-pct',
          title:'Deposit Percentage (%)',
          tip:'The percentage of the cart total the customer pays at checkout. The system reduces the payable amount to this percentage automatically as a negative cart fee. The outstanding balance (remainder) is saved to the order meta and shown in the order notes for your team to track and collect before dispatch.',
          what:'e.g. 30 — if cart = R1,000, customer pays R300 deposit. Balance R700 recorded on order.' },
        { step:3, types:['auto_sample'],
          sel:'#llp-sample-trigger',
          title:'When to Add Sample',
          tip:'"Always" adds the sample to every cart automatically. "New Customer" adds it only when the customer has no prior orders. "Product Affinity" adds it when a specific qualifying product is in the cart (set in Products step). "Min Spend" adds it when the cart reaches the minimum spend below.',
          what:'e.g. "Product Affinity" → sample fires when customer adds a trigger product.' },
        { step:3, types:['auto_sample'],
          sel:'#llp-sample-min-spend', hl:'#llp-sample-min-spend-wrap',
          title:'Min Spend for Sample',
          tip:'Only relevant when trigger is "Min Spend". The cart total must reach or exceed this Rand amount before the sample is auto-added. The sample is also auto-removed if the cart drops below this value.',
          what:'e.g. 300 — sample added when cart total is R300 or more.' },
        { step:3, types:['auto_sample'],
          sel:'#llp-sample-once', hl:'#llp-sample-once',
          title:'Once Per Customer',
          tip:'When ticked, each customer account or email receives the sample only once — tracked after their first qualifying order. On subsequent orders the sample is not added again. Untick to add the sample on every qualifying order (useful for ongoing sample strategies).',
          what:'Tick for one-per-customer sampling. Untick to add the sample every time.' },
        { step:3, types:[],
          sel:'#llp-usage-type',
          title:'Usage Type',
          tip:'"Unlimited" = anyone can use the code as many times as they like. "Limited" = caps total uses across all customers (set Max Uses below). "First Order Only" = only works if the customer has no previous orders. "Single Use Per Email" = each email can only redeem once, ever — tracked server-side.',
          what:'Trade/volume: Unlimited. Event codes: Single Use Per Email. Launch specials: Limited.' },
        { step:3, types:[],
          sel:'#llp-conjunction', hl:'#llp-conjunction',
          title:'Allow Stacking with Other Promotions',
          tip:'When ticked, customers can apply this code alongside other active promotion coupons in the same cart. When unticked, applying this code removes any other coupon already in the cart. Most promotions should not stack unless you intentionally want combinations.',
          what:'Usually leave unchecked. Only tick for promotions explicitly designed to combine.' },
        { step:3, types:[],
          sel:'#llp-free-shipping', hl:'#llp-free-shipping',
          title:'Include Free Shipping',
          tip:'Adds free shipping as a bonus when this promotion is applied — no separate shipping coupon needed. The shipping line is zeroed out automatically. A nice incentive to add to loyalty rewards, high-value deals, or event codes.',
          what:'Optional. Tick to include free delivery as part of this promotion.' },

        // ── STEP 4 ─────────────────────────────────────────────────────────────
        { step:4, types:['discount','amount','bundle','loyalty','referral','event_code','buy_x_get_y','buy_x_pay_y','buy_x_get_same','buy_x_pay_y_get_z','moq_reward','flash_sale','exact_qty_deal','cashback','birthday','free_shipping','spend_save','tiered_volume','progressive_loyalty','brand_gwp'],
          sel:'#llp-applies-to-all', hl:'#llp-applies-to-all',
          title:'Apply to All Products',
          tip:'When ticked, every product in the cart qualifies — no SKU list needed. When unticked, only the specific SKUs in the Qualifying Products list count toward the promotion criteria and receive the discount. Untick for brand-specific or product-line deals.',
          what:'Tick for site-wide sales. Untick and add SKUs for brand/product-specific promotions.' },
        { step:4, types:['discount','amount','bundle','loyalty','referral','event_code','buy_x_get_y','buy_x_pay_y','buy_x_get_same','buy_x_pay_y_get_z','moq_reward','flash_sale','exact_qty_deal','cashback','birthday','spend_save','tiered_volume','progressive_loyalty'],
          sel:'#llp-qualifying-skus',
          title:'Qualifying Product SKUs',
          tip:'Paste the SKU codes of products that count toward this promotion\'s criteria and receive the discount. One per line or comma-separated. For Buy X Get Y / Buy X Pay Y Get Z: these are the products the customer must buy. For Buy X Get Same Free: add all colour/variant SKUs — each one triggers independently when the buy qty is met. Use "Import CSV/Excel" for large lists.',
          what:'Paste SKUs one per line: HAIR-001, HAIR-002, COLOR-BLK-L. Use Import for large lists.' },
        { step:4, types:['buy_x_get_y','gift_with_purchase','buy_combo_get_y','brand_gwp','auto_sample','buy_x_pay_y_get_z'],
          sel:'#llp-wiz-free-skus-wrap', hl:'#llp-wiz-free-skus-wrap',
          title:'Free Item SKUs',
          tip:'The products the customer receives for free. For Buy X Get Y / Buy X Pay Y Get Z: the customer chooses from this list via the free item selector. For Gift with Purchase / Brand GWP: the first SKU is auto-added, or the customer chooses if multiple are listed. For Auto Sample: the sample product SKU.',
          what:'e.g. PX20, PX40, PX60 — customer picks one as their free item. One SKU per line.' },
        { step:4, types:['buy_combo_get_y'],
          sel:'#llp-add-qualifying-group', hl:'#llp-wiz-qualifying-groups-wrap',
          title:'Qualifying Product Groups',
          tip:'Each group represents a separate product category the customer must buy from — ALL groups must be satisfied. Click "+ Add Another Qualifying Group" to add groups. Each group needs: a Required Quantity and the qualifying SKUs for that group. You need at least 2 groups for a combo deal.',
          what:'e.g. Group 1: Qty 3, SKUs = Wella colours. Group 2: Qty 1, SKUs = Wella developers.' },
        { step:4, types:['crosssell'],
          sel:'#llp-qualifying-skus',
          title:'Trigger SKUs (Qualifying)',
          tip:'These are the "trigger" products — their presence in the cart activates the cross-sell discount on the Target SKUs below. The trigger items themselves do NOT get discounted. Any qualifying SKU in the cart fires the deal.',
          what:'e.g. Wella colour SKUs — when any colour is in cart, developers get discounted.' },
        { step:4, types:['crosssell'],
          sel:'#llp-wiz-target-skus-wrap', hl:'#llp-wiz-target-skus-wrap',
          title:'Target SKUs (Get Discounted)',
          tip:'The products that receive the cross-sell discount when a trigger item is in the cart. These are separate from the qualifying/trigger SKUs above. Add all SKUs that should be discounted when the trigger fires.',
          what:'e.g. Wella developer SKUs — these get 15% off when any Wella colour is in cart.' },
        { step:4, types:['category_discount'],
          sel:'#llp-wiz-category-selector-wrap', hl:'#llp-wiz-category-selector-wrap',
          title:'Qualifying Categories',
          tip:'Select the WooCommerce product categories to discount. Hold Ctrl/Cmd to select multiple. All products assigned to these categories — including any newly added products — automatically qualify. No individual SKUs needed.',
          what:'e.g. Select "Hair Colours" + "Peroxides & Developers" categories.' },
        { step:4, types:['brand_gwp'],
          sel:'#llp-qualifying-skus',
          title:'Brand SKUs (Spend Tracking)',
          tip:'Paste all SKUs belonging to the brand. ONLY spend on these SKUs counts toward the brand threshold. Non-brand items in the cart are completely ignored when calculating whether the threshold has been reached. Be thorough — if a SKU is missing it won\'t count.',
          what:'e.g. All Wella product SKUs: WELLA-001, WELLA-002, … WELLA-050.' },
        { step:4, types:['auto_sample'],
          sel:'#llp-qualifying-skus',
          title:'Trigger SKUs (Product Affinity)',
          tip:'Only needed when Trigger is "Product Affinity". When any of these qualifying SKUs appear in the cart, the sample is automatically added. Leave empty if using the Always, New Customer, or Min Spend triggers instead.',
          what:'e.g. Wella colour SKUs — sample fires when customer adds any Wella colour to cart.' },
        { step:4, types:[],
          sel:'#llp-excluded-skus',
          title:'Excluded Product SKUs',
          tip:'Paste SKUs of products that should NEVER qualify for or receive this promotion — even when "Apply to all products" is enabled. Useful to protect gift cards, services, high-margin lines, or clearance items from being discounted.',
          what:'e.g. GIFTCARD-50, SERVICE-COLOUR — always excluded from this promotion.' },

        // ── STEP 5 ─────────────────────────────────────────────────────────────
        { step:5, types:[],
          sel:'#llp-roles',
          title:'Customer Roles',
          tip:'Restrict this promotion to customers with specific WooCommerce roles. Hold Ctrl/Cmd to select multiple roles. Common roles include Wholesale, Retailer, Subscriber, and Customer. Leave empty to allow all roles.',
          what:'e.g. Select "Wholesale" for trade-only deals. Leave empty for all customers.' },
        { step:5, types:[],
          sel:'#llp-provinces',
          title:'Province Restriction',
          tip:'Only customers shipping to the selected South African provinces can use this promotion. The province is determined by the customer\'s shipping address at checkout. Leave empty for nationwide availability.',
          what:'e.g. Gauteng + Western Cape only. Leave empty = all provinces.' },
        { step:5, types:[],
          sel:'#llp-shipping-methods',
          title:'Shipping Method Restriction',
          tip:'The promotion only activates when the customer has selected one of these shipping methods at checkout. Useful for courier-exclusive deals or to incentivise in-store pickup. Leave empty for all shipping methods.',
          what:'Leave empty for most promotions. Use only for shipping-conditional deals.' },
        { step:5, types:[],
          sel:'#llp-customer-search', hl:'#llp-customer-chip-wrap',
          title:'Specific Customers',
          tip:'Target this promotion at individual customer accounts only. Type a name or email to search and click the result to add them as a chip. Only customers in this list can redeem the promotion. Leave empty for no individual restriction (subject to role/province filters).',
          what:'Search and add customer emails. Leave empty for any qualifying customer.' },
        { step:5, types:[],
          sel:'#llp-warehouse-code',
          title:'Warehouse / Sage Location',
          tip:'Optionally restrict fulfilment to a specific Sage stock location. When set, the warehouse code is stamped onto the WooCommerce order so Sage pulls stock from the correct location. Configure warehouses first in Settings → Sage Warehouses.',
          what:'Leave empty for no restriction. Select only when this deal draws from a specific warehouse.' },

        // ── STEP 6 ─────────────────────────────────────────────────────────────
        { step:6, types:[],
          sel:'#llp-start-date',
          title:'Start Date & Time',
          tip:'When should this promotion become active? Click the field to open the date picker. Uses your store\'s configured timezone. Leave blank to activate immediately when the status is "Active". For a future launch, set a date here and use "Scheduled" status.',
          what:'e.g. 2026-04-01 00:00 — goes live at midnight on 1 April.' },
        { step:6, types:[],
          sel:'#llp-end-date',
          title:'End Date & Time',
          tip:'When does the promotion expire? After this date and time the status automatically flips to "Expired" and the code becomes invalid. Leave blank or tick "No expiry" below for an unlimited run. Flash sale types also have a separate daily time window in Step 3.',
          what:'e.g. 2026-04-30 23:59 — expires at the end of April.' },
        { step:6, types:[],
          sel:'#llp-is-unlimited', hl:'#llp-is-unlimited',
          title:'No Expiry Date',
          tip:'Tick this for promotions that should run indefinitely — no end date is required. The promotion stays active until you manually change its status to "Inactive" from the Promotions list. Typical for standing trade deals, loyalty programmes, and always-on auto samples.',
          what:'Tick for permanent deals. Leave unticked for time-limited campaigns.' },

        // ── STEP 7 ─────────────────────────────────────────────────────────────
        { step:7, types:[],
          sel:'#llp-review-card', hl:'#llp-review-card',
          title:'Review Your Promotion',
          tip:'This summary shows every setting you have configured. Read it carefully before saving. Check the type, promo code, discount value, qualifying products, audience restrictions, and campaign dates. Click any section heading in the summary to jump back and edit that step.',
          what:'When everything looks correct, click "Save Promotion" below.' },
    ];

    function initWizardHints() {
        if (!LLP.wizardHints) return;

        var $bar      = $('#llp-hint-bar');
        var $showBtn  = $('#llp-hint-show-btn');
        var dismissed = false;
        var currentType = $('#llp-type').val() || 'discount';
        var currentStep = 1;
        var tourIdx     = 0;  // index within current step's stops
        var stepStops   = []; // stops for current step+type

        // Build the filtered list of stops for a given step and type
        function buildStops(step, type) {
            return llpTourStops.filter(function(s) {
                if (s.step !== step) return false;
                if (!s.types || s.types.length === 0) return true;
                return s.types.indexOf(type) !== -1;
            });
        }

        // Find the element to highlight and scroll to
        function getHighlightEl(stop) {
            var hl = stop.hl ? $(stop.hl) : null;
            if (hl && hl.length) return hl;
            var $sel = $(stop.sel);
            if (!$sel.length) return null;
            // Walk up to nearest .llp-form-group or .llp-audience-block
            var $group = $sel.closest('.llp-form-group, .llp-audience-block, .llp-type-cards');
            return $group.length ? $group : $sel;
        }

        function clearHighlight() {
            $('.llp-tour-highlight').removeClass('llp-tour-highlight');
        }

        function renderStop(idx) {
            if (!stepStops.length || dismissed) return;
            idx = Math.max(0, Math.min(idx, stepStops.length - 1));
            tourIdx = idx;
            var stop = stepStops[idx];

            // Update text
            $('#llp-hint-title').text(stop.title);
            $('#llp-hint-tip').text(stop.tip);
            if (stop.what) {
                $('#llp-hint-what').text(stop.what);
                $('#llp-hint-what-wrap').show();
            } else {
                $('#llp-hint-what-wrap').hide();
            }
            $('#llp-hint-progress').text('Field ' + (idx + 1) + ' of ' + stepStops.length);

            // Nav button states
            $('#llp-hint-prev').prop('disabled', idx === 0);
            $('#llp-hint-next').prop('disabled', idx === stepStops.length - 1);

            // Highlight
            clearHighlight();
            var $hl = getHighlightEl(stop);
            if ($hl && $hl.length) {
                $hl.addClass('llp-tour-highlight');
                // Scroll into view (smooth if supported)
                var el = $hl[0];
                if (el.scrollIntoView) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }

            $bar.show();
        }

        function loadStep(step, type) {
            currentStep = step;
            currentType = type || currentType;
            stepStops   = buildStops(step, currentType);
            tourIdx     = 0;
            if (!dismissed && stepStops.length) {
                renderStop(0);
            } else if (!stepStops.length) {
                $bar.hide();
            }
        }

        // Step change event (fired by goToStep in initWizard)
        $(document).on('llpWizardStep', function(e, step) {
            loadStep(step, currentType);
        });

        // Type change on step 1
        $(document).on('change', '[name="__type_visual"]', function() {
            currentType = $(this).val();
            loadStep(1, currentType);
        });

        // Prev/Next field navigation
        $(document).on('click', '#llp-hint-prev', function() {
            renderStop(tourIdx - 1);
        });
        $(document).on('click', '#llp-hint-next', function() {
            renderStop(tourIdx + 1);
        });

        // Skip tour
        $(document).on('click', '#llp-hint-skip', function() {
            dismissed = true;
            clearHighlight();
            $bar.hide();
            $showBtn.show();
        });

        // Dismiss (close for this step only — re-opens on next step)
        $(document).on('click', '#llp-hint-dismiss', function() {
            clearHighlight();
            $bar.hide();
            $showBtn.show();
        });

        // Resume tour
        $(document).on('click', '#llp-hint-show-btn', function() {
            dismissed = false;
            $showBtn.hide();
            stepStops = buildStops(currentStep, currentType);
            renderStop(tourIdx);
        });

        // Reset when modal opens (new promo or edit)
        $(document).on('click', '#llp-new-promo-btn, .llp-edit-promo', function() {
            dismissed   = false;
            currentStep = 1;
            currentType = $('#llp-type').val() || 'discount';
            $showBtn.hide();
            setTimeout(function() {
                currentType = $('#llp-type').val() || 'discount';
                loadStep(1, currentType);
            }, 100);
        });

        // Initial render
        loadStep(1, currentType);
    }

    // ── Inline tag label editing in promotions list ───────────────────────────
    $(document).on('click', '.llp-tag-label-display', function() {
        var $cell = $(this).closest('.llp-tag-label-cell');
        $(this).hide();
        $cell.find('.llp-tag-label-edit').show();
        $cell.find('.llp-tag-label-input').focus().select();
    });

    $(document).on('click', '.llp-tag-label-cancel', function() {
        var $cell = $(this).closest('.llp-tag-label-cell');
        $cell.find('.llp-tag-label-edit').hide();
        $cell.find('.llp-tag-label-display').show();
    });

    $(document).on('click', '.llp-tag-label-save', function() {
        var $cell  = $(this).closest('.llp-tag-label-cell');
        var id     = $cell.data('id');
        var label  = $cell.find('.llp-tag-label-input').val().trim();
        var $btn   = $(this);
        $btn.prop('disabled', true).text('…');

        $.post(ajaxurl, {
            action: 'llp_save_tag_label',
            nonce:  LLPAdmin.nonce,
            id:     id,
            label:  label,
        }, function(resp) {
            $btn.prop('disabled', false).text('✓');
            if (resp.success) {
                var $display = $cell.find('.llp-tag-label-display');
                $display.html(label ? label : '<em class="llp-text-muted">Auto</em>');
                $cell.find('.llp-tag-label-input').val(label);
                $cell.find('.llp-tag-label-edit').hide();
                $display.show();
            }
        });
    });

    $(document).on('keydown', '.llp-tag-label-input', function(e) {
        if (e.key === 'Enter')  $(this).closest('.llp-tag-label-cell').find('.llp-tag-label-save').trigger('click');
        if (e.key === 'Escape') $(this).closest('.llp-tag-label-cell').find('.llp-tag-label-cancel').trigger('click');
    });

})(jQuery);
