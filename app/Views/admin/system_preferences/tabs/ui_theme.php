<?php
$presets = $uiThemePresets ?? [];
$resolved = $uiThemeResolved ?? ['preset' => 'elgu-default', 'config' => [], 'custom_templates' => []];
$activePreset = $resolved['preset'] ?? 'elgu-default';
$cfg = $resolved['config'] ?? [];
$customTemplates = $resolved['custom_templates'] ?? [];
$allTemplates = array_merge($presets, $customTemplates);

$colorFields = [
    'primary'       => 'Primary Brand',
    'primary_hover' => 'Primary Hover',
    'accent'        => 'Accent / Secondary',
    'accent_soft'   => 'Accent Soft Bg',
    'canvas'        => 'Page Canvas Bg',
    'card'          => 'Card Surface Bg',
    'ink'           => 'Primary Text Ink',
    'muted'         => 'Muted Text Ink',
    'border'        => 'Border / Divider',
    'success'       => 'Success State',
    'warning'       => 'Warning State',
    'danger'        => 'Danger State',
    'info'          => 'Info State',
];
?>
<div class="mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 mb-1">UI Theme &amp; Design Templates</h2>
            <p class="text-muted small mb-0">Customize application colors, layout density, and login showcase styling inspired by HRMIS KioskSystem.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#saveCustomTemplateModal" id="openSaveTemplateModalBtn">
                Save as Template
            </button>
            <a href="<?= base_url('system-preferences/ui-theme/export'); ?>" class="btn btn-outline-secondary btn-sm">
                Export JSON
            </a>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#importUiThemeModal">
                Import JSON
            </button>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <!-- Theme Templates Selection -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>Theme Templates</strong>
                    <span class="badge bg-light text-dark border">Active: <span id="activePresetLabel"><?= esc($allTemplates[$activePreset]['name'] ?? $activePreset); ?></span></span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php foreach ($allTemplates as $key => $tpl) :
                            $tc = $tpl['config'] ?? [];
                            $isSelected = ($key === $activePreset);
                            $isCustom = ! empty($tpl['is_custom']);
                        ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 p-3 ui-preset-card <?= $isSelected ? 'is-selected' : ''; ?>"
                                     role="button"
                                     tabindex="0"
                                     data-preset-key="<?= esc($key, 'attr'); ?>"
                                     data-preset-name="<?= esc($tpl['name'], 'attr'); ?>"
                                     data-preset-config="<?= esc(json_encode($tc, JSON_UNESCAPED_SLASHES), 'attr'); ?>">
                                    <div class="ui-swatch-strip mb-2">
                                        <span style="background: <?= esc($tc['primary'] ?? '#2878c7', 'attr'); ?>"></span>
                                        <span style="background: <?= esc($tc['accent'] ?? '#0f8aa5', 'attr'); ?>"></span>
                                        <span style="background: <?= esc($tc['canvas'] ?? '#f4f7f9', 'attr'); ?>"></span>
                                        <span style="background: <?= esc($tc['card'] ?? '#ffffff', 'attr'); ?>"></span>
                                        <span style="background: <?= esc($tc['ink'] ?? '#202b36', 'attr'); ?>"></span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-start gap-1">
                                        <strong class="small"><?= esc($tpl['name']); ?></strong>
                                        <?php if ($isCustom) : ?>
                                            <span class="badge bg-info text-dark" style="font-size: 0.65rem;">Custom</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-muted mb-2 mt-1" style="font-size: 0.76rem; line-height: 1.35;"><?= esc($tpl['description'] ?? ''); ?></p>
                                    <div class="mt-auto d-flex justify-content-between align-items-center pt-1">
                                        <span class="small fw-semibold text-primary js-preset-apply-label"><?= $isSelected ? 'Selected' : 'Select'; ?></span>
                                        <?php if ($isCustom) : ?>
                                            <form action="<?= base_url('system-preferences/ui-theme/templates/delete'); ?>" method="post" class="d-inline js-delete-template-form" data-confirm="Delete custom template '<?= esc($tpl['name'], 'attr'); ?>'?">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="template_key" value="<?= esc($key, 'attr'); ?>">
                                                <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none" title="Delete custom template">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Customization Form -->
            <form action="<?= base_url('system-preferences/ui-theme/save'); ?>" method="post" id="uiThemeForm">
                <?= csrf_field(); ?>
                <input type="hidden" name="ui_theme_preset" id="uiThemePresetInput" value="<?= esc($activePreset, 'attr'); ?>">

                <!-- Color Tokens -->
                <div class="card mb-4">
                    <div class="card-header"><strong>Color Token Customizer</strong></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($colorFields as $token => $label) :
                                $val = (string) ($cfg[$token] ?? '#2878c7');
                            ?>
                                <div class="col-sm-6 col-md-4">
                                    <label for="token_<?= esc($token, 'attr'); ?>" class="form-label small fw-semibold mb-1"><?= esc($label); ?></label>
                                    <div class="input-group input-group-sm">
                                        <input type="color" class="form-control form-control-color js-color-picker" id="picker_<?= esc($token, 'attr'); ?>" value="<?= esc($val, 'attr'); ?>" data-token="<?= esc($token, 'attr'); ?>" title="<?= esc($label, 'attr'); ?>">
                                        <input type="text" class="form-control font-monospace js-color-hex" id="token_<?= esc($token, 'attr'); ?>" name="<?= esc($token, 'attr'); ?>" value="<?= esc($val, 'attr'); ?>" data-token="<?= esc($token, 'attr'); ?>" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$" required>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Layout, Surface & Typography -->
                <div class="card mb-4">
                    <div class="card-header"><strong>Layout, Density &amp; Typography</strong></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="uiBorderRadius" class="form-label small fw-semibold">Border Radius</label>
                                <select class="form-select form-select-sm js-theme-control" id="uiBorderRadius" name="border_radius">
                                    <option value="sharp" <?= ($cfg['border_radius'] ?? '') === 'sharp' ? 'selected' : ''; ?>>Sharp (4px / 6px)</option>
                                    <option value="rounded" <?= ($cfg['border_radius'] ?? '') === 'rounded' ? 'selected' : ''; ?>>Rounded (Kiosk 6px / 10px)</option>
                                    <option value="pill" <?= ($cfg['border_radius'] ?? '') === 'pill' ? 'selected' : ''; ?>>Soft Pill (10px / 14px)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="uiShadowIntensity" class="form-label small fw-semibold">Card Shadow</label>
                                <select class="form-select form-select-sm js-theme-control" id="uiShadowIntensity" name="shadow_intensity">
                                    <option value="none" <?= ($cfg['shadow_intensity'] ?? '') === 'none' ? 'selected' : ''; ?>>None (Flat)</option>
                                    <option value="subtle" <?= ($cfg['shadow_intensity'] ?? '') === 'subtle' ? 'selected' : ''; ?>>Subtle</option>
                                    <option value="elevated" <?= ($cfg['shadow_intensity'] ?? '') === 'elevated' ? 'selected' : ''; ?>>Elevated (Kiosk)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="uiDensity" class="form-label small fw-semibold">Default Density Mode</label>
                                <select class="form-select form-select-sm js-theme-control" id="uiDensity" name="density">
                                    <option value="table" <?= ($cfg['density'] ?? '') === 'table' ? 'selected' : ''; ?>>Table (Standard)</option>
                                    <option value="compact" <?= ($cfg['density'] ?? '') === 'compact' ? 'selected' : ''; ?>>Compact</option>
                                    <option value="touch" <?= ($cfg['density'] ?? '') === 'touch' ? 'selected' : ''; ?>>Touchscreen (44px Targets)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="uiNavbarStyle" class="form-label small fw-semibold">Top Navbar Style</label>
                                <select class="form-select form-select-sm js-theme-control" id="uiNavbarStyle" name="navbar_style">
                                    <option value="light" <?= ($cfg['navbar_style'] ?? '') === 'light' ? 'selected' : ''; ?>>Light Surface</option>
                                    <option value="brand" <?= ($cfg['navbar_style'] ?? '') === 'brand' ? 'selected' : ''; ?>>Brand Gradient</option>
                                    <option value="dark" <?= ($cfg['navbar_style'] ?? '') === 'dark' ? 'selected' : ''; ?>>Dark Slate</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="uiSidebarStyle" class="form-label small fw-semibold">Sidebar Style</label>
                                <select class="form-select form-select-sm js-theme-control" id="uiSidebarStyle" name="sidebar_style">
                                    <option value="light" <?= ($cfg['sidebar_style'] ?? '') === 'light' ? 'selected' : ''; ?>>Light Surface</option>
                                    <option value="dark" <?= ($cfg['sidebar_style'] ?? '') === 'dark' ? 'selected' : ''; ?>>Dark Slate</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="uiFontFamily" class="form-label small fw-semibold">Font Family</label>
                                <select class="form-select form-select-sm js-theme-control" id="uiFontFamily" name="font_family">
                                    <option value="inter" <?= ($cfg['font_family'] ?? '') === 'inter' ? 'selected' : ''; ?>>Inter</option>
                                    <option value="system" <?= ($cfg['font_family'] ?? '') === 'system' ? 'selected' : ''; ?>>System UI (Segoe UI / San Francisco)</option>
                                    <option value="roboto" <?= ($cfg['font_family'] ?? '') === 'roboto' ? 'selected' : ''; ?>>Roboto</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="uiFontScale" class="form-label small fw-semibold">Default Root Font Scale (<span id="uiFontScaleReadout"><?= (int) ($cfg['font_scale'] ?? 100); ?>%</span>)</label>
                                <input type="range" class="form-range js-theme-control" id="uiFontScale" name="font_scale" min="90" max="115" step="5" value="<?= (int) ($cfg['font_scale'] ?? 100); ?>">
                            </div>
                            <div class="col-md-8 d-flex align-items-end">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="uiAllowUserOverride" name="allow_user_override" value="1" <?= ! empty($cfg['allow_user_override']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label small" for="uiAllowUserOverride">Allow users to override display density locally in the header menu</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Login / Portal Showcase Theme -->
                <div class="card mb-4">
                    <div class="card-header"><strong>Login &amp; Portal Showcase Theme</strong></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="uiLoginStyle" class="form-label small fw-semibold">Login Page Style</label>
                                <select class="form-select form-select-sm js-theme-control" id="uiLoginStyle" name="login_style">
                                    <option value="classic" <?= ($cfg['login_style'] ?? '') === 'classic' ? 'selected' : ''; ?>>Classic Light Card</option>
                                    <option value="kiosk-showcase" <?= ($cfg['login_style'] ?? '') === 'kiosk-showcase' ? 'selected' : ''; ?>>Kiosk Showcase (Gradient + Glow)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="token_login_bg_start" class="form-label small fw-semibold">Showcase Gradient Start</label>
                                <div class="input-group input-group-sm">
                                    <input type="color" class="form-control form-control-color js-color-picker" id="picker_login_bg_start" value="<?= esc($cfg['login_bg_start'] ?? '#071728', 'attr'); ?>" data-token="login_bg_start">
                                    <input type="text" class="form-control font-monospace js-color-hex" id="token_login_bg_start" name="login_bg_start" value="<?= esc($cfg['login_bg_start'] ?? '#071728', 'attr'); ?>" data-token="login_bg_start" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="token_login_bg_end" class="form-label small fw-semibold">Showcase Gradient End</label>
                                <div class="input-group input-group-sm">
                                    <input type="color" class="form-control form-control-color js-color-picker" id="picker_login_bg_end" value="<?= esc($cfg['login_bg_end'] ?? '#083b63', 'attr'); ?>" data-token="login_bg_end">
                                    <input type="text" class="form-control font-monospace js-color-hex" id="token_login_bg_end" name="login_bg_end" value="<?= esc($cfg['login_bg_end'] ?? '#083b63', 'attr'); ?>" data-token="login_bg_end" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="uiLoginBadgeText" class="form-label small fw-semibold">Showcase Badge Text</label>
                                <input type="text" class="form-control form-control-sm js-theme-control" id="uiLoginBadgeText" name="login_badge_text" maxlength="60" value="<?= esc($cfg['login_badge_text'] ?? 'Municipal Government Portal', 'attr'); ?>">
                            </div>
                            <div class="col-md-6 d-flex flex-column justify-content-end gap-1">
                                <div class="form-check form-switch">
                                    <input class="form-check-input js-theme-control" type="checkbox" role="switch" id="uiLoginGridOverlay" name="login_grid_overlay" value="1" <?= ! empty($cfg['login_grid_overlay']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label small" for="uiLoginGridOverlay">Ambient grid overlay</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input js-theme-control" type="checkbox" role="switch" id="uiLoginGlassCard" name="login_glass_card" value="1" <?= ! empty($cfg['login_glass_card']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label small" for="uiLoginGlassCard">Glassmorphic login panel</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Safe Custom CSS Variables -->
                <div class="card mb-4">
                    <div class="card-header"><strong>Advanced: Custom <code>--ui-*</code> Variable Overrides</strong></div>
                    <div class="card-body">
                        <textarea class="form-control form-control-sm font-monospace" name="custom_css_vars" id="uiCustomCssVars" rows="3" placeholder="--ui-radius-lg: 18px;"><?= esc($cfg['custom_css_vars'] ?? ''); ?></textarea>
                        <div class="form-text">Only validated <code>--ui-*</code> custom properties (hex colors, px/rem/%, numeric values) are applied.</div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Save UI Theme</button>
                    <button type="submit" formaction="<?= base_url('system-preferences/ui-theme/reset'); ?>" class="btn btn-outline-secondary" data-confirm="Reset all theme customizations back to the selected template defaults?">Reset to Template Default</button>
                </div>
            </form>
        </div>

        <!-- Sticky Live Preview Column -->
        <div class="col-xl-4">
            <div class="position-sticky" style="top: 84px;">
                <div class="card">
                    <div class="card-header"><strong>Live Theme Preview</strong></div>
                    <div class="card-body">
                        <div class="ui-live-preview-shell" id="uiLivePreview">
                            <div class="ui-live-preview-nav" id="pvNav">
                                <strong class="small" id="pvBrandTitle">eLGU Paete</strong>
                                <span class="badge rounded-pill" id="pvAccentBadge">Active</span>
                            </div>
                            <div class="p-3" id="pvBody">
                                <div class="p-3 mb-2 border" id="pvCard">
                                    <div class="small fw-bold mb-1" id="pvCardTitle">Sample Workspace Card</div>
                                    <div class="small mb-2" id="pvCardMuted">Secondary metadata and status indicators.</div>
                                    <div class="d-flex gap-2 align-items-center">
                                        <span class="btn btn-sm" id="pvPrimaryBtn">Primary Action</span>
                                        <span class="badge" id="pvSuccessPill">Approved</span>
                                    </div>
                                </div>
                                <div class="p-3 text-white small" id="pvLoginMini" style="border-radius: 8px;">
                                    <div class="fw-bold mb-1" id="pvLoginBadge" style="font-size: 0.7rem; opacity: 0.9;">PORTAL SHOWCASE</div>
                                    <div style="font-size: 0.75rem; opacity: 0.85;">Login background &amp; card preview</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Save as Custom Template Modal (per FORM_MODAL_PATTERN.md) -->
<div class="modal fade" id="saveCustomTemplateModal" tabindex="-1" aria-labelledby="saveCustomTemplateTitle" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form action="<?= base_url('system-preferences/ui-theme/templates/save'); ?>" method="post" id="saveCustomTemplateForm">
                <?= csrf_field(); ?>
                <input type="hidden" name="template_config_json" id="saveTemplateConfigJson" value="">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="saveCustomTemplateTitle">Save as Custom Theme Template</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="customTemplateName" class="form-label">Template name</label>
                        <input type="text" class="form-control" id="customTemplateName" name="template_name" maxlength="60" placeholder="e.g., Paete Fiesta Blue" required>
                    </div>
                    <div class="mb-0">
                        <label for="customTemplateDesc" class="form-label">Description</label>
                        <textarea class="form-control" id="customTemplateDesc" name="template_description" rows="2" maxlength="140" placeholder="Short note about where or when to use this theme."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Template</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Import Theme JSON Modal (per FORM_MODAL_PATTERN.md) -->
<div class="modal fade" id="importUiThemeModal" tabindex="-1" aria-labelledby="importUiThemeTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form action="<?= base_url('system-preferences/ui-theme/import'); ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="importUiThemeTitle">Import UI Theme JSON</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="themeJsonFile" class="form-label">Upload JSON file</label>
                        <input type="file" class="form-control" id="themeJsonFile" name="theme_json_file" accept=".json,application/json">
                    </div>
                    <div class="mb-0">
                        <label for="themeJsonPayload" class="form-label">Or paste theme JSON</label>
                        <textarea class="form-control font-monospace" id="themeJsonPayload" name="theme_json_payload" rows="7" placeholder='{"schema":"elgu-ui-theme/v1","preset":"kiosk-classic","config":{...}}'></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Import &amp; Apply</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script <?= csp_script_nonce() ?>>
(function () {
    const form = document.getElementById('uiThemeForm');
    if (!form) return;

    const readToken = (name, fallback) => {
        const el = document.getElementById('token_' + name);
        return el ? el.value : fallback;
    };

    function collectCurrentConfig() {
        const cfg = {};
        form.querySelectorAll('.js-color-hex').forEach((el) => {
            cfg[el.dataset.token] = el.value;
        });
        cfg.border_radius = document.getElementById('uiBorderRadius')?.value || 'rounded';
        cfg.shadow_intensity = document.getElementById('uiShadowIntensity')?.value || 'subtle';
        cfg.density = document.getElementById('uiDensity')?.value || 'table';
        cfg.navbar_style = document.getElementById('uiNavbarStyle')?.value || 'light';
        cfg.sidebar_style = document.getElementById('uiSidebarStyle')?.value || 'light';
        cfg.font_family = document.getElementById('uiFontFamily')?.value || 'inter';
        cfg.font_scale = parseInt(document.getElementById('uiFontScale')?.value || '100', 10);
        cfg.login_style = document.getElementById('uiLoginStyle')?.value || 'classic';
        cfg.login_badge_text = document.getElementById('uiLoginBadgeText')?.value || '';
        cfg.login_grid_overlay = !!document.getElementById('uiLoginGridOverlay')?.checked;
        cfg.login_glass_card = !!document.getElementById('uiLoginGlassCard')?.checked;
        cfg.allow_user_override = !!document.getElementById('uiAllowUserOverride')?.checked;
        cfg.custom_css_vars = document.getElementById('uiCustomCssVars')?.value || '';
        return cfg;
    }

    function updatePreview() {
        const primary = readToken('primary', '#2878c7');
        const accent = readToken('accent', '#0f8aa5');
        const accentSoft = readToken('accent_soft', '#e8f2fb');
        const canvas = readToken('canvas', '#f4f7f9');
        const card = readToken('card', '#ffffff');
        const ink = readToken('ink', '#202b36');
        const muted = readToken('muted', '#788694');
        const border = readToken('border', '#e7ebef');
        const success = readToken('success', '#10b981');
        const bgStart = readToken('login_bg_start', '#071728');
        const bgEnd = readToken('login_bg_end', '#083b63');
        const navStyle = document.getElementById('uiNavbarStyle')?.value || 'light';
        const radiusMode = document.getElementById('uiBorderRadius')?.value || 'rounded';
        const radiusPx = radiusMode === 'sharp' ? '5px' : (radiusMode === 'pill' ? '14px' : '10px');

        const shell = document.getElementById('uiLivePreview');
        if (shell) {
            shell.style.borderColor = border;
            shell.style.background = canvas;
            shell.style.color = ink;
            shell.style.borderRadius = radiusPx;
        }

        const pvNav = document.getElementById('pvNav');
        if (pvNav) {
            pvNav.style.borderBottomColor = border;
            if (navStyle === 'brand') {
                pvNav.style.background = primary;
                pvNav.style.color = '#ffffff';
            } else if (navStyle === 'dark') {
                pvNav.style.background = '#0f172a';
                pvNav.style.color = '#f8fafc';
            } else {
                pvNav.style.background = card;
                pvNav.style.color = ink;
            }
        }

        const pvAccentBadge = document.getElementById('pvAccentBadge');
        if (pvAccentBadge) {
            pvAccentBadge.style.background = accentSoft;
            pvAccentBadge.style.color = primary;
        }

        const pvCard = document.getElementById('pvCard');
        if (pvCard) {
            pvCard.style.background = card;
            pvCard.style.borderColor = border;
            pvCard.style.borderRadius = radiusPx;
        }

        const pvCardMuted = document.getElementById('pvCardMuted');
        if (pvCardMuted) pvCardMuted.style.color = muted;

        const pvPrimaryBtn = document.getElementById('pvPrimaryBtn');
        if (pvPrimaryBtn) {
            pvPrimaryBtn.style.background = primary;
            pvPrimaryBtn.style.color = '#ffffff';
            pvPrimaryBtn.style.borderRadius = radiusPx;
        }

        const pvSuccessPill = document.getElementById('pvSuccessPill');
        if (pvSuccessPill) {
            pvSuccessPill.style.background = success;
            pvSuccessPill.style.color = '#ffffff';
        }

        const pvLoginMini = document.getElementById('pvLoginMini');
        const loginStyle = document.getElementById('uiLoginStyle')?.value || 'classic';
        if (pvLoginMini) {
            pvLoginMini.style.background = loginStyle === 'kiosk-showcase'
                ? 'linear-gradient(135deg, ' + bgStart + ', ' + bgEnd + ')'
                : canvas;
            pvLoginMini.style.color = loginStyle === 'kiosk-showcase' ? '#ffffff' : ink;
            pvLoginMini.style.border = '1px solid ' + border;
        }

        const pvLoginBadge = document.getElementById('pvLoginBadge');
        const badgeText = document.getElementById('uiLoginBadgeText')?.value || 'PORTAL SHOWCASE';
        if (pvLoginBadge) pvLoginBadge.textContent = badgeText;

        const scaleReadout = document.getElementById('uiFontScaleReadout');
        const scaleInput = document.getElementById('uiFontScale');
        if (scaleReadout && scaleInput) {
            scaleReadout.textContent = scaleInput.value + '%';
        }
    }

    form.querySelectorAll('.js-color-picker').forEach((picker) => {
        picker.addEventListener('input', () => {
            const hex = document.getElementById('token_' + picker.dataset.token);
            if (hex) hex.value = picker.value;
            updatePreview();
        });
    });

    form.querySelectorAll('.js-color-hex').forEach((hex) => {
        hex.addEventListener('input', () => {
            if (/^#[0-9A-Fa-f]{6}$/.test(hex.value)) {
                const picker = document.getElementById('picker_' + hex.dataset.token);
                if (picker) picker.value = hex.value;
                updatePreview();
            }
        });
    });

    form.querySelectorAll('.js-theme-control').forEach((el) => {
        el.addEventListener('input', updatePreview);
        el.addEventListener('change', updatePreview);
    });

    document.querySelectorAll('.ui-preset-card').forEach((card) => {
        const selectPreset = () => {
            const key = card.dataset.presetKey;
            const name = card.dataset.presetName;
            const cfg = JSON.parse(card.dataset.presetConfig || '{}');

            document.getElementById('uiThemePresetInput').value = key;
            const label = document.getElementById('activePresetLabel');
            if (label) label.textContent = name;

            document.querySelectorAll('.ui-preset-card').forEach((c) => {
                c.classList.toggle('is-selected', c === card);
                const applySpan = c.querySelector('.js-preset-apply-label');
                if (applySpan) applySpan.textContent = c === card ? 'Selected' : 'Select';
            });

            Object.keys(cfg).forEach((token) => {
                const hex = document.getElementById('token_' + token);
                const picker = document.getElementById('picker_' + token);
                if (hex && typeof cfg[token] === 'string' && /^#[0-9A-Fa-f]{6}$/.test(cfg[token])) {
                    hex.value = cfg[token];
                    if (picker) picker.value = cfg[token];
                }
            });

            const map = {
                border_radius: 'uiBorderRadius',
                shadow_intensity: 'uiShadowIntensity',
                density: 'uiDensity',
                navbar_style: 'uiNavbarStyle',
                sidebar_style: 'uiSidebarStyle',
                font_family: 'uiFontFamily',
                font_scale: 'uiFontScale',
                login_style: 'uiLoginStyle',
                login_badge_text: 'uiLoginBadgeText',
            };
            Object.entries(map).forEach(([k, id]) => {
                const el = document.getElementById(id);
                if (el && cfg[k] !== undefined) el.value = cfg[k];
            });

            if (document.getElementById('uiLoginGridOverlay')) {
                document.getElementById('uiLoginGridOverlay').checked = !!cfg.login_grid_overlay;
            }
            if (document.getElementById('uiLoginGlassCard')) {
                document.getElementById('uiLoginGlassCard').checked = !!cfg.login_glass_card;
            }
            if (document.getElementById('uiAllowUserOverride')) {
                document.getElementById('uiAllowUserOverride').checked = !!cfg.allow_user_override;
            }

            updatePreview();
        };

        card.addEventListener('click', (e) => {
            if (e.target.closest('form')) return;
            selectPreset();
        });
        card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                selectPreset();
            }
        });
    });

    document.getElementById('openSaveTemplateModalBtn')?.addEventListener('click', () => {
        const hidden = document.getElementById('saveTemplateConfigJson');
        if (hidden) hidden.value = JSON.stringify(collectCurrentConfig());
    });

    updatePreview();
})();
</script>
