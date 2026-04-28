/* global LLPPublic, jQuery */
// NOTE: Quick-add-to-cart handling lives in the inline <script> output by
// LLP_Public::output_quick_add_capture_script() at wp_head priority -9999.
// That script registers window capture listeners before ANY external script loads,
// which is the only way to guarantee we beat WoodMart's own capture handlers.
(function($) {
    'use strict';

    // ── Everything else runs after DOM is ready ─────────────────────────────────
    $(document).ready(function() {
        initCopyCode();
        initFreeItemAdd();
        initBxgyRealtime();
        initDealCompleter();
        initBundleCompleter();
        fixSingleProductDataAttr();
        forceFreeItemSelectorFlex();
        initRotatingTags();
    });

    // After WC fragment refresh, re-apply the flex fix on any new selector HTML
    $(document.body).on('wc_fragments_refreshed wc_fragments_loaded', function() {
        forceFreeItemSelectorFlex();
    });

    // ── Copy promo code ────────────────────────────────────────────────────────
    function initCopyCode() {
        $(document).on('click', '.llp-copy-code', function() {
            const code = $(this).data('code');
            if (!code) return;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(code).then(() => {
                    const orig = $(this).text();
                    $(this).text(LLPPublic.i18n.copied);
                    setTimeout(() => $(this).text(orig), 2000);
                });
            }
        });
    }

    // ── Free item add ──────────────────────────────────────────────────────────
    function initFreeItemAdd() {
        $(document).on('click', '.llp-add-free-item', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            const btn       = $(this);
            if (btn.hasClass('llp-busy') || btn.hasClass('llp-done')) return;
            const productId = btn.data('product-id');
            const promoId   = btn.data('promo-id');
            const groupIdx  = btn.data('group') !== undefined ? btn.data('group') : 0;
            const nonce     = btn.data('nonce');
            const selector  = btn.closest('.llp-free-item-selector');
            const notice    = selector.find('.llp-free-item-selector__notice');

            btn.addClass('llp-busy').text(LLPPublic.i18n.adding);

            $.post(LLPPublic.ajaxUrl, {
                action:     'llp_add_free_item',
                nonce:      nonce,
                product_id: productId,
                promo_id:   promoId,
                group:      groupIdx,
            }, function(resp) {
                if (resp.success) {
                    btn.removeClass('llp-busy').addClass('llp-done').text('\u2713 ' + LLPPublic.i18n.added);

                    const remaining = typeof resp.data.remaining_free !== 'undefined'
                        ? resp.data.remaining_free : 0;

                    if (remaining > 0) {
                        const heading = btn.closest('.llp-free-item-group').find('.llp-free-item-group__heading');
                        if (heading.length) {
                            heading.text(
                                remaining === 1
                                    ? LLPPublic.i18n.choose_one
                                    : LLPPublic.i18n.choose_more.replace('%d', remaining)
                            );
                        }
                        notice.html(
                            '<span style="color:#10b981;font-weight:600;">\u2713 ' +
                            LLPPublic.i18n.free_added + ' &mdash; ' +
                            (remaining === 1
                                ? LLPPublic.i18n.one_more
                                : LLPPublic.i18n.more_remaining.replace('%d', remaining)) +
                            '</span>'
                        );
                        forceFreeItemSelectorFlex();
                    } else {
                        notice.html(
                            '<span style="color:#10b981;font-weight:600;">\u2713 ' +
                            LLPPublic.i18n.free_added +
                            ' <a href="' + resp.data.cart_url + '">' + LLPPublic.i18n.view_cart + '</a></span>'
                        );
                        $(document.body).trigger('wc_fragment_refresh');
                    }
                } else {
                    btn.removeClass('llp-busy').text(LLPPublic.i18n.add_free);
                    notice.html('<span style="color:#ef4444;">' + (resp.data.message || LLPPublic.i18n.error) + '</span>');
                }
            });
        });
    }

    // ── Single product page: ensure data-product_id is set for WoodMart compat ─
    function fixSingleProductDataAttr() {
        if ( ! $('body').hasClass('single-product') ) return;
        $('.single_add_to_cart_button').each(function() {
            var $btn = $(this);
            if ( ! $btn.data('product_id') ) {
                var id = $btn.val();
                if ( id ) {
                    $btn.attr('data-product_id', id);
                }
            }
        });
    }

    // ── Deal Completer ──────────────────────────────────────────────────────────
    function initDealCompleter() {
        // Refresh the completer when any add-to-cart fires (including native WC button)
        $(document.body).on('added_to_cart', function() {
            refreshDealCompleter();
        });

        // Handle "+ Add" button clicks on deal completer cards.
        // NOTE: these buttons deliberately do NOT have the .llp-quick-add class so they
        // are never caught by the global capture interceptor. jQuery handles them here.
        $(document).on('click', '.llp-dc-add', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            var $btn      = $(this);
            if ($btn.hasClass('llp-busy') || $btn.hasClass('llp-done')) return;
            var productId = $btn.data('product-id');
            var nonce     = $btn.data('nonce');
            if (!productId) return;

            $btn.addClass('llp-busy').text(LLPPublic.i18n.adding);

            $.post(LLPPublic.ajaxUrl, {
                action:     'llp_quick_add_product',
                product_id: productId,
                nonce:      nonce,
            }, function(resp) {
                if (resp && resp.success) {
                    $btn.removeClass('llp-busy').addClass('llp-done')
                        .html('&#10003; ' + LLPPublic.i18n.added);
                    // Trigger WC fragment refresh so mini-cart updates
                    $(document.body).trigger('wc_fragment_refresh');
                    // Trigger added_to_cart so refreshDealCompleter() updates progress bar
                    $(document.body).trigger('added_to_cart');
                } else {
                    $btn.removeClass('llp-busy').text('+ ' + LLPPublic.i18n.add_to_cart);
                    var msg = (resp && resp.data && resp.data.message) ? resp.data.message : LLPPublic.i18n.error;
                    alert(msg);
                }
            });
        });
    }

    function refreshDealCompleter() {
        var $wrap = $('.llp-deal-completer');
        if (!$wrap.length) return;
        var productId = $wrap.data('product-id');
        if (!productId) return;
        $.post(LLPPublic.ajaxUrl, {
            action:     'llp_get_deal_completer',
            nonce:      LLPPublic.nonce,
            product_id: productId,
        }, function(resp) {
            if (!resp.success) return;
            if (resp.data.has_content) {
                $wrap.replaceWith(resp.data.html);
            } else {
                $wrap.remove();
            }
        });
    }

    // ── Bundle Completer ───────────────────────────────────────────────────────
    function initBundleCompleter() {
        $(document.body).on('added_to_cart', function() {
            refreshBundleCompleter();
        });

        // "+ Add" buttons on bundle completer cards
        $(document).on('click', '.llp-bc-add', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            var $btn = $(this);
            if ($btn.hasClass('llp-busy') || $btn.hasClass('llp-done')) return;
            var productId = $btn.data('product-id');
            var nonce     = $btn.data('nonce');
            if (!productId) return;

            $btn.addClass('llp-busy').text(LLPPublic.i18n.adding);

            $.post(LLPPublic.ajaxUrl, {
                action:     'llp_quick_add_product',
                product_id: productId,
                nonce:      nonce,
            }, function(resp) {
                if (resp && resp.success) {
                    $btn.removeClass('llp-busy').addClass('llp-done')
                        .html('&#10003; ' + LLPPublic.i18n.added);
                    $(document.body).trigger('wc_fragment_refresh');
                    $(document.body).trigger('added_to_cart');
                } else {
                    $btn.removeClass('llp-busy').text('+ ' + LLPPublic.i18n.add_to_cart);
                    var msg = (resp && resp.data && resp.data.message) ? resp.data.message : LLPPublic.i18n.error;
                    alert(msg);
                }
            });
        });
    }

    function refreshBundleCompleter() {
        $.post(LLPPublic.ajaxUrl, {
            action: 'llp_get_bundle_completer',
            nonce:  LLPPublic.nonce,
        }, function(resp) {
            if (!resp.success) return;
            var $wrap = $('.llp-bundle-completer');
            if ($wrap.length) {
                $wrap.html(resp.data.html);
            } else if (resp.data.has_content) {
                var $insertAfter = $('.woocommerce-variation-add-to-cart, form.cart').first();
                var $existing    = $('#llp-bundle-completer-inline');
                if ($existing.length) {
                    $existing.html(resp.data.html);
                } else if ($insertAfter.length) {
                    $insertAfter.after('<div id="llp-bundle-completer-inline" class="llp-bundle-completer">' + resp.data.html + '</div>');
                }
            }
        });
    }

    // ── Real-time BXgY notice (product pages) ──────────────────────────────────
    function initBxgyRealtime() {
        $(document.body).on('added_to_cart', function() {
            refreshBxgyNotice();
        });
    }

    function refreshBxgyNotice() {
        $.post(LLPPublic.ajaxUrl, {
            action: 'llp_get_bxgy_notice',
            nonce:  LLPPublic.nonce,
        }, function(resp) {
            if (!resp.success) return;
            const $wrap = $('.llp-bxgy-cart-notices');
            if ($wrap.length) {
                $wrap.html(resp.data.html);
            } else if (resp.data.has_content) {
                const $insertAfter = $('.woocommerce-variation-add-to-cart, form.cart').first();
                const $existing    = $('#llp-bxgy-inline-notice');
                if ($existing.length) {
                    $existing.html(resp.data.html);
                } else if ($insertAfter.length) {
                    $insertAfter.after('<div id="llp-bxgy-inline-notice" class="llp-bxgy-cart-notices">' + resp.data.html + '</div>');
                }
            }
            forceFreeItemSelectorFlex();
        });
    }

    // ── Force horizontal flex on free item grids ───────────────────────────────
    function forceHScrollGrid(wrapSel, gridSel, cardSel) {
        document.querySelectorAll(wrapSel).forEach(function(wrap) {
            wrap.style.setProperty('overflow-x', 'auto',    'important');
            wrap.style.setProperty('overflow-y', 'visible', 'important');
            wrap.style.setProperty('width',      '100%',    'important');
        });
        document.querySelectorAll(gridSel).forEach(function(grid) {
            grid.style.setProperty('display',        'flex',        'important');
            grid.style.setProperty('flex-direction', 'row',         'important');
            grid.style.setProperty('flex-wrap',      'nowrap',      'important');
            grid.style.setProperty('width',          'max-content', 'important');
            grid.style.setProperty('min-width',      '100%',        'important');
            grid.style.setProperty('align-items',    'stretch',     'important');
            grid.style.setProperty('gap',            '16px',        'important');
        });
        document.querySelectorAll(cardSel).forEach(function(card) {
            card.style.setProperty('width',       '190px',      'important');
            card.style.setProperty('min-width',   '190px',      'important');
            card.style.setProperty('max-width',   '190px',      'important');
            card.style.setProperty('flex-shrink', '0',          'important');
            card.style.setProperty('flex-grow',   '0',          'important');
            card.style.setProperty('box-sizing',  'border-box', 'important');
        });
    }

    function forceFreeItemSelectorFlex() {
        // Groups carousel (outer layer — groups side by side)
        document.querySelectorAll('.llp-free-item-groups-scroll-wrap').forEach(function(wrap) {
            wrap.style.setProperty('overflow-x', 'auto',    'important');
            wrap.style.setProperty('overflow-y', 'visible', 'important');
            wrap.style.setProperty('width',      '100%',    'important');
        });
        document.querySelectorAll('.llp-free-item-groups-track').forEach(function(track) {
            track.style.setProperty('display',        'flex',        'important');
            track.style.setProperty('flex-direction', 'row',         'important');
            track.style.setProperty('flex-wrap',      'nowrap',      'important');
            track.style.setProperty('width',          'max-content', 'important');
            track.style.setProperty('min-width',      '100%',        'important');
            track.style.setProperty('align-items',    'flex-start',  'important');
            track.style.setProperty('gap',            '20px',        'important');
        });

        // Ensure each group card sits side-by-side without shrinking.
        document.querySelectorAll('.llp-free-item-groups-track .llp-free-item-group').forEach(function(group) {
            group.style.setProperty('flex',          '0 0 auto',       'important');
            group.style.setProperty('width',         'auto',           'important');
            group.style.setProperty('min-width',     '220px',          'important');
            group.style.setProperty('max-width',     '340px',          'important');
            group.style.setProperty('box-sizing',    'border-box',     'important');
        });

        // Items grid inside each group (inner layer — cards side by side)
        forceHScrollGrid(
            '.llp-free-item-selector__scroll-wrap',
            '.llp-free-item-selector__grid',
            '.llp-free-item-selector__grid > .llp-free-item-card'
        );
        forceHScrollGrid(
            '.llp-promo-products__scroll-wrap',
            '.llp-promo-products__grid',
            '.llp-promo-products__grid > .llp-promo-product-card'
        );
    }

    // ── Rotating promo tags ────────────────────────────────────────────────────
    // Cycles through labels/colours on any .llp-rotating-tag element.
    // Each promo shows for 3 s; a 350 ms opacity fade separates them.
    function initRotatingTags() {
        document.querySelectorAll('.llp-rotating-tag').forEach(function(tag) {
            var labels = [];
            var colors = [];
            try {
                labels = JSON.parse(tag.dataset.labels || '[]');
                colors = JSON.parse(tag.dataset.colors || '[]');
            } catch (e) { return; }
            if (labels.length < 2) return;

            var idx = 0;
            setInterval(function() {
                idx = (idx + 1) % labels.length;
                tag.style.transition = 'opacity 0.35s ease';
                tag.style.opacity    = '0';
                setTimeout(function() {
                    tag.textContent      = labels[idx];
                    tag.style.background = colors[idx];
                    tag.style.opacity    = '1';
                }, 380);
            }, 3000);
        });
    }

})(jQuery);
