/* global LLPTE, jQuery, CodeMirror */
(function($) {
    'use strict';

    var currentSlug        = '';
    var currentHtml        = '';
    var cm                 = null;   // CodeMirror instance
    var previewTimer       = null;
    var blockPropTimer     = null;
    var dragSrc            = null;
    var blockTextOverrides = {};     // { '.header h1': 'My Title' } — applied to iframe only

    // Template variable documentation
    var varDocs = {
        'promo-digest-new': [
            { var: '$promo_items', type: 'array', desc: 'Array of promo items. Each has: promo (object), shop_url (string).' },
            { var: '$promo_items[promo]->name', type: 'string', desc: 'Promotion name.' },
            { var: '$promo_items[promo]->description', type: 'string', desc: 'Promotion description.' },
            { var: '$promo_items[promo]->promo_code', type: 'string', desc: 'The promotion code.' },
            { var: '$promo_items[promo]->type', type: 'string', desc: 'Promotion type slug (e.g. buy_x_get_y).' },
            { var: '$promo_items[promo]->discount_value', type: 'string', desc: 'Discount amount (% or R).' },
            { var: '$promo_items[promo]->end_date', type: 'string|null', desc: 'End date string or null.' },
            { var: '$promo_items[shop_url]', type: 'string', desc: 'URL to the shop filtered for this promo.' },
            { var: '$site_name', type: 'string', desc: 'Your WooCommerce store name.' },
            { var: '$logo_url', type: 'string', desc: 'URL to the site icon/logo (64px).' },
            { var: '$count', type: 'int', desc: 'Number of promotions in this email.' },
            { var: '$unsubscribe_url', type: 'string', desc: 'One-click unsubscribe URL for this customer.' },
        ],
        'promo-digest-ending': [
            { var: '$promo_items', type: 'array', desc: 'Array of promo items. Each has: promo, shop_url, end_date.' },
            { var: '$promo_items[end_date]', type: 'string', desc: 'Formatted end date string for this promo.' },
            { var: '$site_name', type: 'string', desc: 'Your WooCommerce store name.' },
            { var: '$count', type: 'int', desc: 'Number of promotions in this email.' },
            { var: '$unsubscribe_url', type: 'string', desc: 'One-click unsubscribe URL.' },
        ],
        'abandoned-cart': [
            { var: '$cart->user_email', type: 'string', desc: 'The customer\'s email address.' },
            { var: '$cart->cart_total', type: 'float', desc: 'Cart total in Rand.' },
            { var: '$cart->cart_contents', type: 'json', desc: 'JSON array of cart items (name, quantity, price).' },
            { var: '$is_followup', type: 'bool', desc: 'True if this is the follow-up email with promo offer.' },
            { var: '$promo->promo_code', type: 'string', desc: 'Recovery promo code (only on follow-up).' },
            { var: '$promo->discount_value', type: 'string', desc: 'Recovery promo discount value.' },
            { var: '$cart_url', type: 'string', desc: 'URL to the WooCommerce cart page.' },
            { var: '$site_name', type: 'string', desc: 'Your WooCommerce store name.' },
            { var: '$unsubscribe_url', type: 'string', desc: 'One-click unsubscribe URL.' },
        ],
        'admin-recommendations': [
            { var: '$recommendations', type: 'array', desc: 'Array of recommendation objects.' },
            { var: '$recommendations[type]', type: 'string', desc: 'Priority: high / medium / low / info.' },
            { var: '$recommendations[title]', type: 'string', desc: 'Recommendation title.' },
            { var: '$recommendations[message]', type: 'string', desc: 'Recommendation detail message.' },
            { var: '$site_name', type: 'string', desc: 'Your WooCommerce store name.' },
        ],
        'promotion-live': [
            { var: '$promo->name', type: 'string', desc: 'Promotion name.' },
            { var: '$promo->promo_code', type: 'string', desc: 'The promotion code.' },
            { var: '$promo->description', type: 'string', desc: 'Promotion description.' },
            { var: '$promo->discount_value', type: 'string', desc: 'Discount amount.' },
            { var: '$promo->end_date', type: 'string|null', desc: 'End date or null.' },
            { var: '$shop_url', type: 'string', desc: 'Shop URL filtered for this promo.' },
            { var: '$site_name', type: 'string', desc: 'Your store name.' },
            { var: '$unsubscribe_url', type: 'string', desc: 'One-click unsubscribe URL.' },
        ],
        'promotion-ending': [
            { var: '$promo->name', type: 'string', desc: 'Promotion name.' },
            { var: '$promo->promo_code', type: 'string', desc: 'The promotion code.' },
            { var: '$end_date', type: 'string', desc: 'Formatted end date string.' },
            { var: '$shop_url', type: 'string', desc: 'Shop URL for this promo.' },
            { var: '$site_name', type: 'string', desc: 'Your store name.' },
            { var: '$unsubscribe_url', type: 'string', desc: 'One-click unsubscribe URL.' },
        ],
    };

    // Block definitions for visual editor — parsed from HTML classes
    var blockDefs = [
        { cls: 'header',      icon: '🏔',  name: 'Header',        desc: 'Gradient banner with title and subtitle',
          props: [
            { key: 'bg1',     label: 'Gradient Start',  type: 'color',  css: '.header{background' },
            { key: 'title',   label: 'Title Text',      type: 'text',   selector: '.header h1' },
            { key: 'subtitle',label: 'Subtitle Text',   type: 'text',   selector: '.header p' },
          ]},
        { cls: 'body',        icon: '📝',  name: 'Body Content',  desc: 'Main content area with promo details',
          props: [
            { key: 'intro',   label: 'Intro Paragraph', type: 'textarea', selector: '.body > p:first-of-type' },
          ]},
        { cls: 'promo-card',  icon: '🃏',  name: 'Promo Card',    desc: 'Repeating promo deal card (dynamic)',
          props: [
            { key: 'cardbg',  label: 'Card Background', type: 'color', css: '.promo-card{background' },
            { key: 'ctacol',  label: 'CTA Button Colour',type: 'color',css: '.cta{background' },
            { key: 'ctatxt',  label: 'CTA Button Text', type: 'text', selector: '.cta' },
          ]},
        { cls: 'code-box',    icon: '🔖',  name: 'Code Box',      desc: 'Promo code display box',
          props: [
            { key: 'codebg',  label: 'Box Background',  type: 'color', css: '.code-box{background' },
            { key: 'codecol', label: 'Code Text Colour', type: 'color', css: '.code-box .code{color' },
          ]},
        { cls: 'footer',      icon: '📋',  name: 'Footer',        desc: 'Copyright and unsubscribe link',
          props: [
            { key: 'footerbg',label: 'Footer Background',type: 'color',css: '.footer{background' },
            { key: 'footertxt',label: 'Footer Text',     type: 'textarea', selector: '.footer p:first-child' },
          ]},
    ];

    // ── Initialise ────────────────────────────────────────────────────────────
    $(document).ready(function() {
        initListButtons();
        initEditorTabs();
        initToolbarButtons();
        initResizeHandle();
        initPreviewSizeBtns();
        initGlobalStyleControls();
        initTestModal();
    });

    // ── Template list buttons ─────────────────────────────────────────────────
    function initListButtons() {
        // Edit button
        $(document).on('click', '.llp-tpl-edit-btn', function() {
            var slug = $(this).data('slug');
            openEditor(slug);
        });

        // Quick reset from list
        $(document).on('click', '.llp-tpl-reset-btn', function() {
            var slug  = $(this).data('slug');
            var label = LLPTE.templates[slug] ? LLPTE.templates[slug].label : slug;
            if (!confirm('Reset "' + label + '" to the default template? Your customisations will be lost.')) return;
            resetTemplate(slug, function() {
                window.location.reload();
            });
        });
    }

    // ── Open editor ───────────────────────────────────────────────────────────
    function openEditor(slug) {
        currentSlug = slug;
        var info    = LLPTE.templates[slug] || {};

        $('#llp-tpl-current-icon').text(info.icon || '✉');
        $('#llp-tpl-current-label').text(info.label || slug);

        $('#llp-tpl-list').hide();
        $('#llp-tpl-editor').show();

        // Load template HTML from server
        $.post(LLPTE.ajaxUrl, { action: 'llp_get_template', nonce: LLPTE.nonce, slug: slug }, function(resp) {
            if (!resp.success) { alert('Could not load template.'); return; }
            currentHtml = resp.data.html;

            // Status badge
            var badge = $('#llp-tpl-status-badge');
            if (resp.data.is_custom) {
                badge.text('Custom').removeClass('llp-badge--gray').addClass('llp-badge--purple');
            } else {
                badge.text('Default').removeClass('llp-badge--purple').addClass('llp-badge--gray');
            }

            // Load into code editor
            if (cm) {
                cm.setValue(currentHtml);
                cm.refresh();
            } else {
                initCodeMirror(currentHtml);
            }

            // Build visual blocks
            buildBlockList(currentHtml);

            // Build variables panel
            buildVarsPanel(slug);

            // Initial preview
            updatePreview(currentHtml);

            // Pre-fill test email
            $('#llp-tpl-test-email').val(LLPTE.adminEmail);
        });
    }

    // ── CodeMirror ────────────────────────────────────────────────────────────
    function initCodeMirror(content) {
        var el = document.getElementById('llp-tpl-code');
        if (!el || typeof CodeMirror === 'undefined') return;

        cm = CodeMirror.fromTextArea(el, {
            mode: 'htmlmixed',
            theme: 'dracula',
            lineNumbers: true,
            lineWrapping: true,
            autoCloseTags: true,
            matchBrackets: true,
            indentUnit: 4,
            tabSize: 4,
            extraKeys: { 'Ctrl-Space': 'autocomplete' },
        });

        cm.setValue(content);

        // Live preview on change (debounced 400ms)
        cm.on('change', function() {
            currentHtml = cm.getValue();
            clearTimeout(previewTimer);
            previewTimer = setTimeout(function() {
                updatePreview(currentHtml);
            }, 400);
        });
    }

    // ── Visual block list ─────────────────────────────────────────────────────
    function buildBlockList(html) {
        var $list = $('#llp-tpl-block-list');
        $list.empty();

        blockDefs.forEach(function(def) {
            // Check if this class exists in the template HTML
            var exists = html.indexOf('class="' + def.cls + '"') !== -1 ||
                         html.indexOf("class='" + def.cls + "'") !== -1 ||
                         html.indexOf('class="' + def.cls + ' ') !== -1 ||
                         html.indexOf(' ' + def.cls + '"') !== -1;

            if (!exists) return; // Skip blocks not in this template

            var propsHtml = '';
            if (def.props && def.props.length) {
                propsHtml = '<div class="llp-tpl-block-props" data-block="' + def.cls + '">';
                def.props.forEach(function(p) {
                    propsHtml += '<div class="llp-tpl-block-prop">';
                    propsHtml += '<label>' + p.label + '</label>';
                    if (p.type === 'color') {
                        propsHtml += '<input type="color" class="llp-tpl-color llp-block-prop-color" data-block="' + def.cls + '" data-prop="' + p.key + '" data-css="' + (p.css || '') + '" data-sel="' + (p.selector || '') + '" value="#6366f1">';
                    } else if (p.type === 'textarea') {
                        propsHtml += '<textarea class="llp-input llp-block-prop-text" data-block="' + def.cls + '" data-prop="' + p.key + '" data-sel="' + (p.selector || '') + '" rows="2"></textarea>';
                    } else {
                        propsHtml += '<input type="text" class="llp-input llp-tpl-text-input llp-block-prop-text" data-block="' + def.cls + '" data-prop="' + p.key + '" data-sel="' + (p.selector || '') + '">';
                    }
                    propsHtml += '</div>';
                });
                propsHtml += '</div>';
            }

            var $block = $([
                '<div class="llp-tpl-block" draggable="true" data-block="' + def.cls + '">',
                '  <span class="llp-tpl-block__handle">⠿</span>',
                '  <span class="llp-tpl-block__icon">' + def.icon + '</span>',
                '  <div class="llp-tpl-block__info">',
                '    <div class="llp-tpl-block__name">' + def.name + '</div>',
                '    <div class="llp-tpl-block__desc">' + def.desc + '</div>',
                '  </div>',
                '  <div class="llp-tpl-block__actions">',
                '    <button type="button" class="llp-tpl-block__edit-btn">✏ Edit</button>',
                '  </div>',
                '</div>',
                propsHtml,
            ].join(''));

            $list.append($block);
        });

        initBlockDragDrop();
        initBlockPropControls();
    }

    // ── Block drag-and-drop ───────────────────────────────────────────────────
    function initBlockDragDrop() {
        var $list = document.getElementById('llp-tpl-block-list');
        if (!$list) return;

        $list.addEventListener('dragstart', function(e) {
            dragSrc = e.target.closest('.llp-tpl-block');
            if (!dragSrc) return;
            dragSrc.classList.add('llp-dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', dragSrc.dataset.block);
        });

        $list.addEventListener('dragover', function(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            var target = e.target.closest('.llp-tpl-block');
            if (target && target !== dragSrc) {
                $list.querySelectorAll('.llp-tpl-block').forEach(function(b) { b.classList.remove('llp-drag-over'); });
                target.classList.add('llp-drag-over');
            }
        });

        $list.addEventListener('drop', function(e) {
            e.preventDefault();
            var target = e.target.closest('.llp-tpl-block');
            if (!target || !dragSrc || target === dragSrc) return;

            // Move dragSrc before target in DOM
            $list.insertBefore(dragSrc, target);

            // Reorder the corresponding sections in the HTML
            reorderBlocksInHtml();
        });

        $list.addEventListener('dragend', function() {
            $list.querySelectorAll('.llp-tpl-block').forEach(function(b) {
                b.classList.remove('llp-dragging', 'llp-drag-over');
            });
            dragSrc = null;
        });
    }

    function reorderBlocksInHtml() {
        // Get the new order from the DOM
        var order = [];
        $('#llp-tpl-block-list .llp-tpl-block').each(function() {
            order.push($(this).data('block'));
        });

        // Strip PHP to safe placeholders before DOMParser sees the HTML
        var stripped = phpStrip(currentHtml);
        var parser   = new DOMParser();
        var doc      = parser.parseFromString(stripped.safe, 'text/html');
        var wrapper  = doc.querySelector('.wrapper');
        if (!wrapper) { updatePreview(currentHtml); return; }

        var sections = {};
        order.forEach(function(cls) {
            var el = wrapper.querySelector('.' + cls);
            if (el) sections[cls] = el.outerHTML;
        });

        // Rebuild wrapper innerHTML in new order
        var newInner = '';
        order.forEach(function(cls) {
            if (sections[cls]) newInner += sections[cls];
        });
        wrapper.innerHTML = newInner;

        // Restore PHP tags before saving / previewing
        var newHtml = phpRestore(doc.documentElement.outerHTML, stripped.tags);
        currentHtml = newHtml;
        if (cm) cm.setValue(newHtml);
        updatePreview(newHtml);
    }

    // ── Block property controls ───────────────────────────────────────────────
    function initBlockPropControls() {
        // Edit button toggles props panel
        $(document).on('click', '.llp-tpl-block__edit-btn', function() {
            var $block = $(this).closest('.llp-tpl-block');
            var $props = $block.next('.llp-tpl-block-props');
            $props.toggleClass('open');
            $(this).text($props.hasClass('open') ? '✕ Close' : '✏ Edit');
        });

        // Live preview — update as the user types or picks a colour (debounced)
        $(document).on('input change', '.llp-block-prop-text, .llp-block-prop-color', function() {
            var blockCls = $(this).data('block');
            clearTimeout(blockPropTimer);
            blockPropTimer = setTimeout(function() {
                applyBlockProps(blockCls);
            }, 280);
        });
    }

    function applyBlockProps(blockCls) {
        // Color props — safe to apply directly to HTML string via CSS regex
        $('.llp-block-prop-color[data-block="' + blockCls + '"]').each(function() {
            var cssTarget = $(this).data('css');
            var val       = $(this).val();
            if (cssTarget) {
                currentHtml = updateCSSProp(currentHtml, cssTarget, val);
            }
        });

        // Text props — store overrides separately so we never run DOMParser on
        // PHP-containing HTML (DOMParser mangles <?php...?> blocks).
        // They are applied directly to the iframe DOM after the preview loads.
        $('.llp-block-prop-text[data-block="' + blockCls + '"]').each(function() {
            var sel = $(this).data('sel');
            var val = $(this).val();
            if (sel) {
                blockTextOverrides[sel] = val; // empty string clears the override
            }
        });

        updatePreview(currentHtml);

        // Sync CodeMirror after a short delay so keystrokes feel instant
        clearTimeout(previewTimer);
        previewTimer = setTimeout(function() {
            if (cm) cm.setValue(currentHtml);
        }, 600);
    }

    function updateCSSProp(html, cssProp, val) {
        // Simple approach: find pattern in <style> block and replace colour values
        // cssProp format: ".selector{property"
        var parts = cssProp.split('{');
        if (parts.length < 2) return html;
        // Not a full CSS parser — just update inline style values in the <style> tag
        // Replace the first occurrence of property:color in that selector context
        var re = new RegExp('(' + escapeRegex(parts[0]) + '[^}]*?' + escapeRegex(parts[1]) + ':\\s*)(#[0-9a-fA-F]{3,8}|rgba?\\([^)]+\\))', 'g');
        return html.replace(re, '$1' + val);
    }

    // ── PHP-safe DOM helpers ──────────────────────────────────────────────────
    // DOMParser mangles <?php...?> blocks (bogus-comment rule stops at first >).
    // Replace them with unique placeholders before parsing, restore afterwards.
    function phpStrip(html) {
        var tags = [];
        var safe = html.replace(/<\?php[\s\S]*?\?>/g, function(match) {
            var idx = tags.length;
            tags.push(match);
            return '<!--PHPBLOCK' + idx + '-->';
        });
        return { safe: safe, tags: tags };
    }

    function phpRestore(html, tags) {
        return html.replace(/<!--PHPBLOCK(\d+)-->/g, function(_, i) {
            return tags[parseInt(i, 10)] || '';
        });
    }

    function updateElementText(html, selector, val) {
        var stripped = phpStrip(html);
        var parser   = new DOMParser();
        var doc      = parser.parseFromString(stripped.safe, 'text/html');
        var el       = doc.querySelector(selector);
        if (el) el.textContent = val;
        return phpRestore(doc.documentElement.outerHTML, stripped.tags);
    }

    function escapeRegex(s) {
        return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    // ── Global style controls ─────────────────────────────────────────────────
    function initGlobalStyleControls() {
        // Section toggle
        $('#llp-tpl-global-toggle').on('click', function() {
            $(this).toggleClass('collapsed');
            $('#llp-tpl-global-body').slideToggle(200);
        });

        // Color pickers
        $(document).on('change input', '.llp-tpl-color[data-css-prop]', function() {
            if (!currentHtml) return;
            var css = $(this).data('css-prop');
            var val = $(this).val();
            currentHtml = updateCSSProp(currentHtml, css, val);
            if (cm) cm.setValue(currentHtml);
            clearTimeout(previewTimer);
            previewTimer = setTimeout(function() { updatePreview(currentHtml); }, 300);
        });

        // Font
        $(document).on('change', '#llp-tpl-font', function() {
            if (!currentHtml) return;
            var font = $(this).val();
            currentHtml = currentHtml.replace(/(font-family:\s*)(['"][^'"]+['"],?\s*)+/g, '$1' + font + ';');
            if (cm) cm.setValue(currentHtml);
            updatePreview(currentHtml);
        });
    }

    // ── Live preview ──────────────────────────────────────────────────────────
    // PHP stripping map: order matters — more specific checks first.
    var phpPreviewMap = [
        { key: '$site_name',      val: 'My Store' },
        { key: '$count',          val: '2' },
        { key: 'promo_code',      val: 'HAIR6FREE' },
        { key: 'discount_value',  val: '10%' },
        { key: 'end_date',        val: '30 April 2026' },
        { key: 'buy_quantity',    val: '6' },
        { key: 'get_quantity',    val: '1' },
        { key: 'description',     val: 'Buy any 6 Wella hair colours and choose a free peroxide!' },
        { key: 'name',            val: 'Buy 6 Get 1 Free' },
        { key: 'shop_url',        val: '#' },
        { key: 'cart_url',        val: '#' },
        { key: 'unsubscribe_url', val: '#' },
        { key: 'logo_url',        val: '' },
        { key: 'date(',           val: '2026' },
    ];

    function stripPhpForPreview(html) {
        return html.replace(/<\?php[\s\S]*?\?>/g, function(match) {
            // Control structures — produce no output
            if (/\b(foreach|endforeach|endif|elseif|else)\b/.test(match)) return '';
            if (/^\s*<\?php\s+if\s*\(/.test(match))                        return '';
            // Echo statements — replace with sample data
            for (var i = 0; i < phpPreviewMap.length; i++) {
                if (match.indexOf(phpPreviewMap[i].key) !== -1) return phpPreviewMap[i].val;
            }
            return ''; // hide anything else (defined(), exit, variable assignments)
        });
    }

    function updatePreview(html) {
        var frame = document.getElementById('llp-tpl-preview');
        if (!frame) return;

        var clean = stripPhpForPreview(html);

        // Inject a sample promo card if the template expects one but PHP stripped it
        if (html.indexOf('class="promo-card"') !== -1 && clean.indexOf('class="promo-card"') === -1) {
            clean = clean.replace(/<div class="body">/, '<div class="body">' +
                '<div class="promo-card">' +
                  '<h3>Buy 6 Get 1 Free</h3>' +
                  '<p>Buy any 6 Wella hair colours and choose a free peroxide!</p>' +
                  '<div class="code-box"><div class="label">Promotion Code</div>' +
                    '<div class="code">HAIR6FREE</div>' +
                    '<div class="badge">Buy 6 \u2013 Get 1 FREE</div></div>' +
                  '<div class="expiry">\u23F0 Offer ends: 30 April 2026</div>' +
                  '<a href="#" class="cta">\uD83D\uDED2 Shop Now</a>' +
                '</div>');
        }

        frame.srcdoc = clean;

        // After the iframe loads: apply text overrides directly to its DOM,
        // then resize. This avoids DOMParser ever seeing PHP-containing HTML.
        frame.onload = function() {
            try {
                var fdoc = frame.contentDocument;
                Object.keys(blockTextOverrides).forEach(function(sel) {
                    var val = blockTextOverrides[sel];
                    if (!val) return;
                    var el = fdoc.querySelector(sel);
                    if (el) el.textContent = val;
                });
                frame.style.height = Math.max(400, fdoc.body.scrollHeight + 40) + 'px';
            } catch(e) {}
        };
    }

    // ── Build final HTML for saving ───────────────────────────────────────────
    // Bakes blockTextOverrides into the HTML string without corrupting PHP.
    // Strategy: split off the pre-DOCTYPE PHP preamble (<?php defined()...?>),
    // use phpStrip on the HTML-only portion, DOMParser it safely, apply text
    // overrides, phpRestore, then prepend the preamble again.
    function buildFinalHtml() {
        var html = cm ? cm.getValue() : currentHtml;

        if (!Object.keys(blockTextOverrides).length) return html;

        // Preserve any PHP before <!DOCTYPE html>
        var preDoc   = '';
        var docStart = html.indexOf('<!DOCTYPE');
        if (docStart === -1) docStart = html.indexOf('<html');
        if (docStart > 0) {
            preDoc = html.substring(0, docStart);
            html   = html.substring(docStart);
        }

        // DOMParser-safe: swap PHP blocks for HTML comment placeholders
        var stripped = phpStrip(html);
        var parser   = new DOMParser();
        var doc      = parser.parseFromString(stripped.safe, 'text/html');

        Object.keys(blockTextOverrides).forEach(function(sel) {
            var val = blockTextOverrides[sel];
            if (!val) return;
            var el = doc.querySelector(sel);
            if (el) el.textContent = val;
        });

        return preDoc + phpRestore(doc.documentElement.outerHTML, stripped.tags);
    }

    // ── Preview size buttons ──────────────────────────────────────────────────
    function initPreviewSizeBtns() {
        $(document).on('click', '.llp-tpl-size-btn', function() {
            $('.llp-tpl-size-btn').removeClass('llp-tpl-size-btn--active');
            $(this).addClass('llp-tpl-size-btn--active');
            var w = $(this).data('width');
            $('#llp-tpl-preview').css('max-width', w);
        });
    }

    // ── Editor tabs ───────────────────────────────────────────────────────────
    function initEditorTabs() {
        $(document).on('click', '.llp-tpl-tab', function() {
            var tab = $(this).data('tpl-tab');
            $('.llp-tpl-tab').removeClass('llp-tpl-tab--active');
            $(this).addClass('llp-tpl-tab--active');
            $('.llp-tpl-tab-panel').removeClass('llp-tpl-tab-panel--active');
            $('[data-tpl-panel="' + tab + '"]').addClass('llp-tpl-tab-panel--active');
            if (tab === 'code' && cm) {
                cm.refresh();
            }
        });
    }

    // ── Toolbar buttons ───────────────────────────────────────────────────────
    function initToolbarButtons() {
        // Back to list
        $('#llp-tpl-back').on('click', function() {
            $('#llp-tpl-editor').hide();
            $('#llp-tpl-list').show();
            currentSlug        = '';
            currentHtml        = '';
            blockTextOverrides = {};
        });

        // Save — bake any visual text overrides into the HTML before posting
        $('#llp-tpl-save-btn').on('click', function() {
            if (!currentSlug) return;
            var html = buildFinalHtml();
            var $btn = $(this).prop('disabled', true).text('Saving\u2026');
            $.post(LLPTE.ajaxUrl, {
                action: 'llp_save_template',
                nonce:  LLPTE.nonce,
                slug:   currentSlug,
                html:   html,
            }, function(resp) {
                $btn.prop('disabled', false).text('\uD83D\uDCBE Save Template');
                var msg = resp.success ? '\u2713 Saved!' : '\u2717 Error';
                var col = resp.success ? '#10b981' : '#ef4444';
                $('#llp-tpl-save-msg').text(msg).css('color', col).show();
                setTimeout(function() { $('#llp-tpl-save-msg').fadeOut(); }, 3000);
                if (resp.success) {
                    $('#llp-tpl-status-badge').text('Custom').removeClass('llp-badge--gray').addClass('llp-badge--purple');
                }
            });
        });

        // Reset from editor toolbar
        $('#llp-tpl-reset-editor-btn').on('click', function() {
            if (!currentSlug) return;
            var label = (LLPTE.templates[currentSlug] || {}).label || currentSlug;
            if (!confirm('Reset "' + label + '" to the default template? All your changes will be lost.')) return;
            resetTemplate(currentSlug, function(html) {
                currentHtml        = html;
                blockTextOverrides = {};
                if (cm) cm.setValue(html);
                buildBlockList(html);
                updatePreview(html);
                $('#llp-tpl-status-badge').text('Default').removeClass('llp-badge--purple').addClass('llp-badge--gray');
                $('#llp-tpl-save-msg').text('\u2713 Reset to default').css('color', '#10b981').show();
                setTimeout(function() { $('#llp-tpl-save-msg').fadeOut(); }, 3000);
            });
        });

        // Open test modal
        $('#llp-tpl-test-btn').on('click', function() {
            $('#llp-tpl-test-modal').show();
            $('body').addClass('llp-modal-open');
        });
    }

    // ── Test email modal ──────────────────────────────────────────────────────
    function initTestModal() {
        $('#llp-tpl-test-close').on('click', function() {
            $('#llp-tpl-test-modal').hide();
            $('body').removeClass('llp-modal-open');
        });

        $('#llp-tpl-test-send-btn').on('click', function() {
            var email = $('#llp-tpl-test-email').val().trim();
            if (!email) { alert('Please enter an email address.'); return; }
            var $btn = $(this).prop('disabled', true).text('Sending\u2026');
            $('#llp-tpl-test-result').hide();

            $.post(LLPTE.ajaxUrl, {
                action: 'llp_send_test_email',
                nonce:  LLPTE.nonce,
                slug:   currentSlug,
                email:  email,
            }, function(resp) {
                $btn.prop('disabled', false).text('\uD83D\uDCE4 Send Test Email');
                var col = resp.success ? '#10b981' : '#ef4444';
                $('#llp-tpl-test-result')
                    .text(resp.data ? resp.data.message : 'Error sending email.')
                    .css('color', col)
                    .show();
            });
        });
    }

    // ── Variables panel ───────────────────────────────────────────────────────
    function buildVarsPanel(slug) {
        var vars = varDocs[slug] || [];
        var html = '';

        if (!vars.length) {
            html = '<p style="color:#9ca3af;font-size:13px;">No variable documentation available for this template.</p>';
        } else {
            html += '<div class="llp-tpl-var-group">';
            html += '<p style="font-size:13px;color:#4b5563;margin:0 0 12px;">These PHP variables are available inside the template. Use them inside <code>&lt;?php echo ... ?&gt;</code> tags.</p>';
            html += '<table class="llp-tpl-var-table"><thead><tr><th>Variable</th><th>Type</th><th>Description</th></tr></thead><tbody>';
            vars.forEach(function(v) {
                html += '<tr>';
                html += '<td>' + v['var'] + '<button class="llp-tpl-var-copy" data-copy="' + v['var'].replace(/"/g, '&quot;') + '">Copy</button></td>';
                html += '<td>' + v.type + '</td>';
                html += '<td>' + v.desc + '</td>';
                html += '</tr>';
            });
            html += '</tbody></table></div>';
        }

        $('#llp-tpl-vars-panel').html(html);

        // Copy buttons
        $(document).on('click', '.llp-tpl-var-copy', function() {
            var text = $(this).data('copy');
            navigator.clipboard && navigator.clipboard.writeText(text);
            $(this).text('\u2713').prop('disabled', true);
            var self = this;
            setTimeout(function() { $(self).text('Copy').prop('disabled', false); }, 1500);
        });
    }

    // ── Resize handle ─────────────────────────────────────────────────────────
    function initResizeHandle() {
        var $handle = $('#llp-tpl-resize');
        var $left   = $('#llp-tpl-left');
        var $split  = $('.llp-tpl-split');
        var resizing = false;
        var startX, startW;

        $handle.on('mousedown', function(e) {
            resizing = true;
            startX   = e.clientX;
            startW   = $left.width();
            $handle.addClass('llp-tpl-resize--active');
            $('body').css('cursor', 'col-resize').css('user-select', 'none');
            e.preventDefault();
        });

        $(document).on('mousemove', function(e) {
            if (!resizing) return;
            var dx    = e.clientX - startX;
            var total = $split.width();
            var newW  = Math.max(260, Math.min(total * 0.75, startW + dx));
            $left.css('width', newW + 'px').css('max-width', '75%');
        });

        $(document).on('mouseup', function() {
            if (resizing) {
                resizing = false;
                $handle.removeClass('llp-tpl-resize--active');
                $('body').css('cursor', '').css('user-select', '');
                if (cm) cm.refresh();
            }
        });
    }

    // ── Helpers ───────────────────────────────────────────────────────────────
    function resetTemplate(slug, callback) {
        $.post(LLPTE.ajaxUrl, { action: 'llp_reset_template', nonce: LLPTE.nonce, slug: slug }, function(resp) {
            if (resp.success && callback) callback(resp.data.html || '');
        });
    }

})(jQuery);
