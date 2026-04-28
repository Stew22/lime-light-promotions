<?php defined( 'ABSPATH' ) || exit;
$templates = LLP_Admin::get_template_labels();
?>
<div class="llp-wrap" id="llp-tpl-wrap">
    <?php LLP_Admin::get_header( __( 'Email Templates', 'lime-light-promotions' ) ); ?>

    <!-- ── Template list ──────────────────────────────────────────────────── -->
    <div id="llp-tpl-list">
        <div class="llp-card">
            <div class="llp-card__header">
                <h3>✉ <?php esc_html_e( 'Email Templates', 'lime-light-promotions' ); ?></h3>
                <p style="margin:4px 0 0;font-size:13px;color:#6b7280;"><?php esc_html_e( 'Customise the HTML emails your store sends. Changes are saved to the database and override the default template files.', 'lime-light-promotions' ); ?></p>
            </div>
            <div class="llp-card__body" style="padding:0;">
                <table class="llp-table llp-table--hover">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Template', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Description', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'lime-light-promotions' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'lime-light-promotions' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $templates as $slug => $info ) :
                            $is_custom = (bool) get_option( 'llp_template_' . $slug, '' );
                            $file_exists = file_exists( LLP_PLUGIN_DIR . "templates/emails/{$slug}.php" );
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html( $info['icon'] . ' ' . $info['label'] ); ?></strong>
                                <div style="font-size:11px;color:#9ca3af;margin-top:2px;font-family:monospace;"><?php echo esc_html( $slug . '.php' ); ?></div>
                            </td>
                            <td style="font-size:13px;color:#4b5563;"><?php echo esc_html( $info['desc'] ); ?></td>
                            <td>
                                <?php if ( $is_custom ) : ?>
                                    <span class="llp-badge llp-badge--purple">✏ Custom</span>
                                <?php elseif ( $file_exists ) : ?>
                                    <span class="llp-badge llp-badge--gray">Default</span>
                                <?php else : ?>
                                    <span class="llp-badge llp-badge--red">Missing</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ( $file_exists || $is_custom ) : ?>
                                <button class="llp-btn llp-btn--sm llp-btn--primary llp-tpl-edit-btn" data-slug="<?php echo esc_attr( $slug ); ?>">
                                    ✏️ <?php esc_html_e( 'Edit', 'lime-light-promotions' ); ?>
                                </button>
                                <?php if ( $is_custom ) : ?>
                                <button class="llp-btn llp-btn--sm llp-btn--secondary llp-tpl-reset-btn" data-slug="<?php echo esc_attr( $slug ); ?>">
                                    ↺ <?php esc_html_e( 'Reset to Default', 'lime-light-promotions' ); ?>
                                </button>
                                <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="llp-card" style="margin-top:20px;">
            <div class="llp-card__header"><h3>ℹ️ <?php esc_html_e( 'How It Works', 'lime-light-promotions' ); ?></h3></div>
            <div class="llp-card__body">
                <div class="llp-row" style="gap:16px;">
                    <div style="flex:1;min-width:200px;">
                        <h4 style="margin:0 0 8px;font-size:13px;">🎨 Visual Editor</h4>
                        <p style="font-size:13px;color:#4b5563;margin:0;">Drag blocks to reorder sections. Edit colours, text and styles with the property panels. No coding required.</p>
                    </div>
                    <div style="flex:1;min-width:200px;">
                        <h4 style="margin:0 0 8px;font-size:13px;">💻 HTML Code Editor</h4>
                        <p style="font-size:13px;color:#4b5563;margin:0;">Full HTML/CSS editing with syntax highlighting. Changes sync to the live preview instantly. PHP template variables are shown for reference.</p>
                    </div>
                    <div style="flex:1;min-width:200px;">
                        <h4 style="margin:0 0 8px;font-size:13px;">👁 Live Preview</h4>
                        <p style="font-size:13px;color:#4b5563;margin:0;">The right panel shows a real-time preview of your email as it will appear to customers. Send a test email to any address to verify.</p>
                    </div>
                    <div style="flex:1;min-width:200px;">
                        <h4 style="margin:0 0 8px;font-size:13px;">↺ Reset Anytime</h4>
                        <p style="font-size:13px;color:#4b5563;margin:0;">Custom templates are saved to the database. Click "Reset to Default" to restore the original template file at any time.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Template editor (hidden until Edit clicked) ──────────────────────── -->
    <div id="llp-tpl-editor" style="display:none;">
        <!-- Toolbar -->
        <div class="llp-tpl-toolbar">
            <div class="llp-tpl-toolbar__left">
                <button type="button" class="llp-btn llp-btn--secondary llp-btn--sm" id="llp-tpl-back">← <?php esc_html_e( 'All Templates', 'lime-light-promotions' ); ?></button>
                <div class="llp-tpl-breadcrumb">
                    <span id="llp-tpl-current-icon"></span>
                    <strong id="llp-tpl-current-label"></strong>
                    <span class="llp-badge" id="llp-tpl-status-badge"></span>
                </div>
            </div>
            <div class="llp-tpl-toolbar__right">
                <span class="llp-tpl-save-msg" id="llp-tpl-save-msg"></span>
                <button type="button" class="llp-btn llp-btn--sm llp-btn--secondary" id="llp-tpl-test-btn">📧 <?php esc_html_e( 'Send Test', 'lime-light-promotions' ); ?></button>
                <button type="button" class="llp-btn llp-btn--sm llp-btn--secondary" id="llp-tpl-reset-editor-btn">↺ <?php esc_html_e( 'Reset Default', 'lime-light-promotions' ); ?></button>
                <button type="button" class="llp-btn llp-btn--sm llp-btn--primary" id="llp-tpl-save-btn">💾 <?php esc_html_e( 'Save Template', 'lime-light-promotions' ); ?></button>
            </div>
        </div>

        <!-- Split pane -->
        <div class="llp-tpl-split">
            <!-- Left: editor tabs -->
            <div class="llp-tpl-left" id="llp-tpl-left">
                <div class="llp-tpl-tabs">
                    <button type="button" class="llp-tpl-tab llp-tpl-tab--active" data-tpl-tab="visual">🎨 <?php esc_html_e( 'Visual Editor', 'lime-light-promotions' ); ?></button>
                    <button type="button" class="llp-tpl-tab" data-tpl-tab="code">💻 <?php esc_html_e( 'HTML Code', 'lime-light-promotions' ); ?></button>
                    <button type="button" class="llp-tpl-tab" data-tpl-tab="variables">📋 <?php esc_html_e( 'Variables', 'lime-light-promotions' ); ?></button>
                </div>

                <!-- Visual tab -->
                <div class="llp-tpl-tab-panel llp-tpl-tab-panel--active" data-tpl-panel="visual">
                    <div class="llp-tpl-instructions">
                        <strong>💡 <?php esc_html_e( 'Drag blocks to reorder. Click ✏ to edit properties.', 'lime-light-promotions' ); ?></strong>
                    </div>

                    <!-- Global style controls -->
                    <div class="llp-tpl-section">
                        <div class="llp-tpl-section__header" id="llp-tpl-global-toggle">
                            <span>🌐 <?php esc_html_e( 'Global Styles', 'lime-light-promotions' ); ?></span>
                            <span class="llp-tpl-chevron">▾</span>
                        </div>
                        <div class="llp-tpl-section__body" id="llp-tpl-global-body">
                            <div class="llp-tpl-prop-row">
                                <label><?php esc_html_e( 'Page Background', 'lime-light-promotions' ); ?></label>
                                <input type="color" class="llp-tpl-color" data-css-prop="body{background" data-default="#f3f4f6" id="llp-tpl-bg">
                            </div>
                            <div class="llp-tpl-prop-row">
                                <label><?php esc_html_e( 'Email Background', 'lime-light-promotions' ); ?></label>
                                <input type="color" class="llp-tpl-color" data-css-prop=".wrapper{background" data-default="#ffffff" id="llp-tpl-email-bg">
                            </div>
                            <div class="llp-tpl-prop-row">
                                <label><?php esc_html_e( 'Body Text Colour', 'lime-light-promotions' ); ?></label>
                                <input type="color" class="llp-tpl-color" data-css-prop="body{color" data-default="#1f2937" id="llp-tpl-text-color">
                            </div>
                            <div class="llp-tpl-prop-row">
                                <label><?php esc_html_e( 'Font Family', 'lime-light-promotions' ); ?></label>
                                <select class="llp-select llp-tpl-font" id="llp-tpl-font">
                                    <option value="'Segoe UI',Arial,sans-serif">Segoe UI (default)</option>
                                    <option value="Arial,Helvetica,sans-serif">Arial</option>
                                    <option value="Georgia,'Times New Roman',serif">Georgia (serif)</option>
                                    <option value="'Courier New',Courier,monospace">Courier New (mono)</option>
                                    <option value="Verdana,Geneva,sans-serif">Verdana</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Block list (drag-and-drop) -->
                    <div class="llp-tpl-section">
                        <div class="llp-tpl-section__header">
                            <span>📦 <?php esc_html_e( 'Email Blocks', 'lime-light-promotions' ); ?></span>
                            <small style="color:#9ca3af;font-weight:400;"><?php esc_html_e( 'Drag to reorder', 'lime-light-promotions' ); ?></small>
                        </div>
                        <div class="llp-tpl-section__body" style="padding:0;">
                            <div id="llp-tpl-block-list" class="llp-tpl-block-list">
                                <!-- Populated by JS based on loaded template -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Code tab -->
                <div class="llp-tpl-tab-panel" data-tpl-panel="code">
                    <div class="llp-tpl-instructions">
                        <strong>💻 <?php esc_html_e( 'Edit the full HTML source. Preview updates automatically.', 'lime-light-promotions' ); ?></strong>
                        <span style="margin-left:10px;font-size:12px;color:#9ca3af;"><?php esc_html_e( 'PHP template variables are preserved — only edit HTML/CSS.', 'lime-light-promotions' ); ?></span>
                    </div>
                    <div id="llp-tpl-codemirror-wrap">
                        <textarea id="llp-tpl-code"></textarea>
                    </div>
                </div>

                <!-- Variables tab -->
                <div class="llp-tpl-tab-panel" data-tpl-panel="variables">
                    <div class="llp-tpl-instructions">
                        <strong>📋 <?php esc_html_e( 'Available template variables for this template:', 'lime-light-promotions' ); ?></strong>
                    </div>
                    <div id="llp-tpl-vars-panel" style="padding:16px;">
                        <!-- Populated by JS -->
                    </div>
                </div>
            </div>

            <!-- Resize handle -->
            <div class="llp-tpl-resize" id="llp-tpl-resize"></div>

            <!-- Right: preview -->
            <div class="llp-tpl-right" id="llp-tpl-right">
                <div class="llp-tpl-preview-toolbar">
                    <span class="llp-tpl-preview-label">👁 <?php esc_html_e( 'Live Preview', 'lime-light-promotions' ); ?></span>
                    <div class="llp-tpl-preview-size-btns">
                        <button type="button" class="llp-tpl-size-btn llp-tpl-size-btn--active" data-width="100%">🖥</button>
                        <button type="button" class="llp-tpl-size-btn" data-width="620px">📧</button>
                        <button type="button" class="llp-tpl-size-btn" data-width="375px">📱</button>
                    </div>
                </div>
                <div class="llp-tpl-preview-frame-wrap">
                    <iframe id="llp-tpl-preview" class="llp-tpl-preview-frame" sandbox="allow-same-origin"></iframe>
                </div>
            </div>
        </div>

        <!-- Test email modal -->
        <div class="llp-modal-overlay" id="llp-tpl-test-modal" style="display:none;">
            <div class="llp-modal" style="max-width:400px;">
                <div class="llp-modal__header">
                    <h2 class="llp-modal__title">📧 <?php esc_html_e( 'Send Test Email', 'lime-light-promotions' ); ?></h2>
                    <button type="button" class="llp-modal__close" id="llp-tpl-test-close">✕</button>
                </div>
                <div class="llp-modal__body" style="padding:20px;">
                    <div class="llp-form-group">
                        <label for="llp-tpl-test-email"><?php esc_html_e( 'Send test to:', 'lime-light-promotions' ); ?></label>
                        <input type="email" id="llp-tpl-test-email" class="llp-input" placeholder="admin@example.com">
                        <p class="llp-field-help"><?php esc_html_e( 'A test email with dummy data will be sent to this address.', 'lime-light-promotions' ); ?></p>
                    </div>
                    <button type="button" class="llp-btn llp-btn--primary" id="llp-tpl-test-send-btn" style="width:100%;">
                        📤 <?php esc_html_e( 'Send Test Email', 'lime-light-promotions' ); ?>
                    </button>
                    <div id="llp-tpl-test-result" style="margin-top:12px;display:none;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
