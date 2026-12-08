<?php

namespace App\Services;

/**
 * Manages UI theme templates, token sanitization, CSS custom-property rendering,
 * custom template storage, and JSON import/export for System Preferences.
 */
class UiThemeService
{
    public const COLOR_TOKENS = [
        'primary',
        'primary_hover',
        'accent',
        'accent_soft',
        'canvas',
        'card',
        'ink',
        'muted',
        'border',
        'success',
        'warning',
        'danger',
        'info',
        'login_bg_start',
        'login_bg_end',
    ];

    public const BORDER_RADII = [
        'sharp'   => ['sm' => '4px', 'md' => '6px', 'lg' => '8px'],
        'rounded' => ['sm' => '6px', 'md' => '10px', 'lg' => '14px'],
        'pill'    => ['sm' => '10px', 'md' => '14px', 'lg' => '20px'],
    ];

    public const SHADOW_SCALES = [
        'none' => [
            'sm'    => 'none',
            'md'    => 'none',
            'hover' => 'none',
        ],
        'subtle' => [
            'sm'    => '0 1px 3px rgba(15, 23, 42, 0.05)',
            'md'    => '0 6px 18px rgba(15, 23, 42, 0.07)',
            'hover' => '0 12px 26px rgba(15, 23, 42, 0.11)',
        ],
        'elevated' => [
            'sm'    => '0 2px 6px rgba(15, 46, 77, 0.06)',
            'md'    => '0 8px 24px rgba(20, 70, 119, 0.10)',
            'hover' => '0 14px 32px rgba(20, 70, 119, 0.15)',
        ],
    ];

    public const FONT_FAMILIES = [
        'inter'  => 'Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        'system' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        'roboto' => 'Roboto, -apple-system, BlinkMacSystemFont, "Segoe UI", "Helvetica Neue", Arial, sans-serif',
    ];

    public const DENSITIES = ['table', 'compact', 'touch'];
    public const NAVBAR_STYLES = ['light', 'brand', 'dark'];
    public const SIDEBAR_STYLES = ['light', 'dark'];
    public const LOGIN_STYLES = ['classic', 'kiosk-showcase'];

    /**
     * Returns all built-in theme templates inspired by elguMAIN and HRMIS kiosksystem.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getBuiltInPresets(): array
    {
        return [
            'elgu-default' => [
                'key'         => 'elgu-default',
                'name'        => 'eLGU Classic Light',
                'description' => 'Default Paete administration palette with clean light surfaces.',
                'config'      => $this->baseConfig([
                    'primary'        => '#2878c7',
                    'primary_hover'  => '#1f62a5',
                    'accent'         => '#258b68',
                    'accent_soft'    => '#e8f2fb',
                    'canvas'         => '#f4f7f9',
                    'card'           => '#ffffff',
                    'ink'            => '#202b36',
                    'muted'          => '#788694',
                    'border'         => '#e7ebef',
                    'shadow_intensity' => 'subtle',
                    'border_radius'  => 'sharp',
                    'login_style'    => 'classic',
                ]),
            ],
            'kiosk-classic' => [
                'key'         => 'kiosk-classic',
                'name'        => 'Kiosk Classic Blue',
                'description' => 'HRMIS KioskSystem signature navy & cyan palette with elevated cards.',
                'config'      => $this->baseConfig([
                    'primary'          => '#144677',
                    'primary_hover'    => '#0e345a',
                    'accent'           => '#0f8aa5',
                    'accent_soft'      => '#e6f6f9',
                    'canvas'           => '#f4f7fa',
                    'card'             => '#ffffff',
                    'ink'              => '#1f2937',
                    'muted'            => '#5b6e7d',
                    'border'           => '#dce5ec',
                    'border_radius'    => 'rounded',
                    'shadow_intensity' => 'elevated',
                    'font_family'      => 'system',
                    'navbar_style'     => 'light',
                    'login_style'      => 'kiosk-showcase',
                    'login_bg_start'   => '#071728',
                    'login_bg_end'     => '#083b63',
                ]),
            ],
            'modern-ocean' => [
                'key'         => 'modern-ocean',
                'name'        => 'Modern Ocean Teal',
                'description' => 'Kiosk login showcase aesthetic with deep ocean blue and cyan-teal accents.',
                'config'      => $this->baseConfig([
                    'primary'          => '#0f6ca6',
                    'primary_hover'    => '#0b4f7a',
                    'accent'           => '#06b6d4',
                    'accent_soft'      => '#ecfeff',
                    'canvas'           => '#f0f7fa',
                    'card'             => '#ffffff',
                    'ink'              => '#0f172a',
                    'muted'            => '#475569',
                    'border'           => '#cfe3ee',
                    'border_radius'    => 'rounded',
                    'shadow_intensity' => 'elevated',
                    'navbar_style'     => 'brand',
                    'sidebar_style'    => 'dark',
                    'login_style'      => 'kiosk-showcase',
                    'login_bg_start'   => '#071728',
                    'login_bg_end'     => '#0d9488',
                ]),
            ],
            'civic-emerald' => [
                'key'         => 'civic-emerald',
                'name'        => 'Civic Emerald',
                'description' => 'Fresh municipal green theme suited for public service portals.',
                'config'      => $this->baseConfig([
                    'primary'          => '#065f46',
                    'primary_hover'    => '#064e3b',
                    'accent'           => '#10b981',
                    'accent_soft'      => '#ecfdf5',
                    'canvas'           => '#f3faf6',
                    'card'             => '#ffffff',
                    'ink'              => '#1c2b24',
                    'muted'            => '#526b60',
                    'border'           => '#d1e7dd',
                    'border_radius'    => 'rounded',
                    'shadow_intensity' => 'subtle',
                    'navbar_style'     => 'light',
                    'login_style'      => 'kiosk-showcase',
                    'login_bg_start'   => '#042f2e',
                    'login_bg_end'     => '#065f46',
                ]),
            ],
            'high-contrast' => [
                'key'         => 'high-contrast',
                'name'        => 'High-Contrast Accessible',
                'description' => 'Reinforced borders, crisp contrast ratios, and larger touch-friendly controls.',
                'config'      => $this->baseConfig([
                    'primary'          => '#0b2540',
                    'primary_hover'    => '#051526',
                    'accent'           => '#005fcc',
                    'accent_soft'      => '#e0efff',
                    'canvas'           => '#ffffff',
                    'card'             => '#ffffff',
                    'ink'              => '#0f172a',
                    'muted'            => '#334155',
                    'border'           => '#94a3b8',
                    'border_radius'    => 'sharp',
                    'shadow_intensity' => 'none',
                    'density'          => 'touch',
                    'font_scale'       => 105,
                    'navbar_style'     => 'dark',
                    'login_style'      => 'classic',
                ]),
            ],
            'dark-slate' => [
                'key'         => 'dark-slate',
                'name'        => 'Dark Slate',
                'description' => 'Low-glare dark workspace with slate cards and sky-blue accents.',
                'config'      => $this->baseConfig([
                    'primary'          => '#38bdf8',
                    'primary_hover'    => '#0ea5e9',
                    'accent'           => '#2dd4bf',
                    'accent_soft'      => '#1e293b',
                    'canvas'           => '#0f172a',
                    'card'             => '#1e293b',
                    'ink'              => '#e2e8f0',
                    'muted'            => '#94a3b8',
                    'border'           => '#334155',
                    'border_radius'    => 'rounded',
                    'shadow_intensity' => 'elevated',
                    'navbar_style'     => 'dark',
                    'sidebar_style'    => 'dark',
                    'login_style'      => 'kiosk-showcase',
                    'login_bg_start'   => '#020617',
                    'login_bg_end'     => '#0f172a',
                ]),
            ],
        ];
    }

    /**
     * Resolves the active preset key and sanitized theme configuration from system preferences.
     *
     * @param array<string, mixed> $preferences
     * @return array{preset: string, config: array<string, mixed>, custom_templates: array<string, array<string, mixed>>}
     */
    public function resolveFromPreferences(array $preferences): array
    {
        $presets = $this->getBuiltInPresets();
        $customTemplates = $this->parseCustomTemplates($preferences['ui_custom_templates_json'] ?? null);

        $presetKey = (string) ($preferences['ui_theme_preset'] ?? 'elgu-default');
        if (! isset($presets[$presetKey]) && ! isset($customTemplates[$presetKey])) {
            $presetKey = 'elgu-default';
        }

        $baseConfig = $presets[$presetKey]['config']
            ?? $customTemplates[$presetKey]['config']
            ?? $presets['elgu-default']['config'];

        $stored = [];
        $rawJson = $preferences['ui_theme_json'] ?? null;
        if (is_string($rawJson) && trim($rawJson) !== '') {
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                $stored = $decoded;
            }
        }

        $config = $this->sanitizeThemeConfig(array_merge($baseConfig, $stored), $baseConfig);

        return [
            'preset'           => $presetKey,
            'config'           => $config,
            'custom_templates' => $customTemplates,
        ];
    }

    /**
     * Sanitizes an incoming theme config payload against strict color, enum, and numeric rules.
     *
     * @param array<string, mixed>      $input
     * @param array<string, mixed>|null $fallback
     * @return array<string, mixed>
     */
    public function sanitizeThemeConfig(array $input, ?array $fallback = null): array
    {
        $defaults = $fallback ?? $this->baseConfig();
        $clean = $defaults;

        foreach (self::COLOR_TOKENS as $token) {
            if (isset($input[$token])) {
                $hex = $this->sanitizeHexColor((string) $input[$token]);
                if ($hex !== null) {
                    $clean[$token] = $hex;
                }
            }
        }

        $clean['border_radius'] = $this->sanitizeEnum(
            $input['border_radius'] ?? $defaults['border_radius'],
            array_keys(self::BORDER_RADII),
            $defaults['border_radius']
        );
        $clean['shadow_intensity'] = $this->sanitizeEnum(
            $input['shadow_intensity'] ?? $defaults['shadow_intensity'],
            array_keys(self::SHADOW_SCALES),
            $defaults['shadow_intensity']
        );
        $clean['density'] = $this->sanitizeEnum(
            $input['density'] ?? $defaults['density'],
            self::DENSITIES,
            $defaults['density']
        );
        $clean['navbar_style'] = $this->sanitizeEnum(
            $input['navbar_style'] ?? $defaults['navbar_style'],
            self::NAVBAR_STYLES,
            $defaults['navbar_style']
        );
        $clean['sidebar_style'] = $this->sanitizeEnum(
            $input['sidebar_style'] ?? $defaults['sidebar_style'],
            self::SIDEBAR_STYLES,
            $defaults['sidebar_style']
        );
        $clean['font_family'] = $this->sanitizeEnum(
            $input['font_family'] ?? $defaults['font_family'],
            array_keys(self::FONT_FAMILIES),
            $defaults['font_family']
        );
        $clean['login_style'] = $this->sanitizeEnum(
            $input['login_style'] ?? $defaults['login_style'],
            self::LOGIN_STYLES,
            $defaults['login_style']
        );

        $scale = (int) ($input['font_scale'] ?? $defaults['font_scale']);
        $clean['font_scale'] = max(90, min(115, $scale));

        $clean['login_grid_overlay'] = ! empty($input['login_grid_overlay']);
        $clean['login_glass_card'] = ! empty($input['login_glass_card']);
        $clean['allow_user_override'] = ! empty($input['allow_user_override']);

        $badgeText = trim(strip_tags((string) ($input['login_badge_text'] ?? $defaults['login_badge_text'])));
        $clean['login_badge_text'] = mb_substr($badgeText !== '' ? $badgeText : $defaults['login_badge_text'], 0, 60);

        $clean['custom_css_vars'] = $this->sanitizeCustomCssVars((string) ($input['custom_css_vars'] ?? ''));

        return $clean;
    }

    /**
     * Renders CSS custom property declarations for :root from resolved theme config.
     *
     * @param array<string, mixed> $config
     */
    public function renderCssVariables(array $config): string
    {
        $radius = self::BORDER_RADII[$config['border_radius'] ?? 'sharp'] ?? self::BORDER_RADII['sharp'];
        $shadow = self::SHADOW_SCALES[$config['shadow_intensity'] ?? 'subtle'] ?? self::SHADOW_SCALES['subtle'];
        $font = self::FONT_FAMILIES[$config['font_family'] ?? 'inter'] ?? self::FONT_FAMILIES['inter'];
        $scale = (int) ($config['font_scale'] ?? 100);
        $isDarkCanvas = $this->isDarkColor((string) ($config['canvas'] ?? '#f4f7f9'));

        $vars = [
            '--ui-primary'        => $config['primary'],
            '--ui-primary-hover'  => $config['primary_hover'],
            '--ui-accent'         => $config['accent'],
            '--ui-accent-soft'    => $config['accent_soft'],
            '--ui-canvas'         => $config['canvas'],
            '--ui-card'           => $config['card'],
            '--ui-ink'            => $config['ink'],
            '--ui-muted'          => $config['muted'],
            '--ui-border'         => $config['border'],
            '--ui-success'        => $config['success'],
            '--ui-warning'        => $config['warning'],
            '--ui-danger'         => $config['danger'],
            '--ui-info'           => $config['info'],
            '--ui-radius-sm'      => $radius['sm'],
            '--ui-radius'         => $radius['md'],
            '--ui-radius-lg'      => $radius['lg'],
            '--ui-shadow-sm'      => $shadow['sm'],
            '--ui-shadow'         => $shadow['md'],
            '--ui-shadow-hover'   => $shadow['hover'],
            '--ui-font-family'    => $font,
            '--ui-font-scale'     => ($scale / 100) . '',
            '--ui-login-bg-start' => $config['login_bg_start'],
            '--ui-login-bg-end'   => $config['login_bg_end'],
            '--ui-surface-subtle' => $isDarkCanvas ? '#273549' : '#f0f4f8',
            // Bridge directly to existing elguMAIN CSS tokens
            '--admin-primary'      => $config['primary'],
            '--admin-primary-soft' => $config['accent_soft'],
            '--admin-canvas'       => $config['canvas'],
            '--admin-ink'          => $config['ink'],
            '--admin-muted'        => $config['muted'],
            '--admin-line'         => $config['border'],
            '--admin-green'        => $config['success'],
            '--auth-primary'       => $config['primary'],
            '--auth-canvas'        => $config['canvas'],
            '--auth-ink'           => $config['ink'],
            '--auth-muted'         => $config['muted'],
            '--auth-border'        => $config['border'],
        ];

        if (! empty($config['custom_css_vars'])) {
            foreach (explode("\n", (string) $config['custom_css_vars']) as $line) {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $prop = trim($parts[0]);
                    $val = trim(rtrim(trim($parts[1]), ';'));
                    if ($prop !== '' && $val !== '') {
                        $vars[$prop] = $val;
                    }
                }
            }
        }

        $declarations = [];
        foreach ($vars as $name => $value) {
            $declarations[] = $name . ': ' . $value . ';';
        }

        return ':root { ' . implode(' ', $declarations) . ' }';
    }

    /**
     * Returns body CSS classes corresponding to density, navbar, and sidebar styles.
     *
     * @param array<string, mixed> $config
     */
    public function getBodyClasses(array $config): string
    {
        $classes = [
            'ui-theme-enabled',
            'ui-density-' . ($config['density'] ?? 'table'),
            'ui-navbar-' . ($config['navbar_style'] ?? 'light'),
            'ui-sidebar-' . ($config['sidebar_style'] ?? 'light'),
        ];

        if ($this->isDarkColor((string) ($config['canvas'] ?? '#f4f7f9'))) {
            $classes[] = 'ui-dark-surface';
        }

        return implode(' ', $classes);
    }

    /**
     * Parses custom templates JSON from system_preferences.
     *
     * @return array<string, array<string, mixed>>
     */
    public function parseCustomTemplates(?string $rawJson): array
    {
        if (! is_string($rawJson) || trim($rawJson) === '') {
            return [];
        }

        $decoded = json_decode($rawJson, true);
        if (! is_array($decoded)) {
            return [];
        }

        $templates = [];
        foreach ($decoded as $key => $item) {
            if (! is_array($item) || empty($item['name']) || ! is_array($item['config'] ?? null)) {
                continue;
            }
            $slug = $this->slugifyTemplateKey((string) $key);
            if ($slug === '' || isset($this->getBuiltInPresets()[$slug])) {
                continue;
            }
            $templates[$slug] = [
                'key'         => $slug,
                'name'        => mb_substr(trim(strip_tags((string) $item['name'])), 0, 60),
                'description' => mb_substr(trim(strip_tags((string) ($item['description'] ?? 'Custom saved theme template.'))), 0, 140),
                'config'      => $this->sanitizeThemeConfig($item['config']),
                'is_custom'   => true,
            ];
        }

        return $templates;
    }

    /**
     * Exports the current theme configuration as a portable JSON string.
     *
     * @param array<string, mixed> $config
     */
    public function exportJson(string $presetKey, array $config): string
    {
        return (string) json_encode([
            'schema'      => 'elgu-ui-theme/v1',
            'exported_at' => gmdate('c'),
            'preset'      => $presetKey,
            'config'      => $this->sanitizeThemeConfig($config),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Validates and parses an imported JSON theme payload.
     *
     * @return array{ok: bool, error?: string, preset?: string, config?: array<string, mixed>}
     */
    public function importJson(string $rawJson): array
    {
        if (trim($rawJson) === '') {
            return ['ok' => false, 'error' => 'Theme JSON payload is empty.'];
        }

        $decoded = json_decode($rawJson, true);
        if (! is_array($decoded)) {
            return ['ok' => false, 'error' => 'Invalid JSON format.'];
        }

        $configPayload = $decoded['config'] ?? $decoded;
        if (! is_array($configPayload)) {
            return ['ok' => false, 'error' => 'Theme JSON must contain a valid config object.'];
        }

        $preset = isset($decoded['preset']) && is_string($decoded['preset'])
            ? preg_replace('/[^a-z0-9_-]/i', '', $decoded['preset'])
            : 'elgu-default';

        return [
            'ok'     => true,
            'preset' => $preset !== '' ? $preset : 'elgu-default',
            'config' => $this->sanitizeThemeConfig($configPayload),
        ];
    }

    public function slugifyTemplateKey(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        return mb_substr($slug, 0, 48);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function baseConfig(array $overrides = []): array
    {
        return array_merge([
            'primary'             => '#2878c7',
            'primary_hover'       => '#1f62a5',
            'accent'              => '#0f8aa5',
            'accent_soft'         => '#e8f2fb',
            'canvas'              => '#f4f7f9',
            'card'                => '#ffffff',
            'ink'                 => '#202b36',
            'muted'               => '#788694',
            'border'              => '#e7ebef',
            'success'             => '#10b981',
            'warning'             => '#f59e0b',
            'danger'              => '#ef4444',
            'info'                => '#3b82f6',
            'login_bg_start'      => '#071728',
            'login_bg_end'        => '#083b63',
            'border_radius'       => 'rounded',
            'shadow_intensity'    => 'subtle',
            'density'             => 'table',
            'navbar_style'        => 'light',
            'sidebar_style'       => 'light',
            'font_family'         => 'inter',
            'font_scale'          => 100,
            'login_style'         => 'classic',
            'login_grid_overlay'  => true,
            'login_glass_card'    => true,
            'login_badge_text'    => 'Municipal Government Portal',
            'allow_user_override' => true,
            'custom_css_vars'     => '',
        ], $overrides);
    }

    private function sanitizeHexColor(string $value): ?string
    {
        $trimmed = trim($value);
        if (preg_match('/\A#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})\z/', $trimmed) !== 1) {
            return null;
        }

        if (strlen($trimmed) === 4) {
            $trimmed = '#' . $trimmed[1] . $trimmed[1] . $trimmed[2] . $trimmed[2] . $trimmed[3] . $trimmed[3];
        }

        return strtolower($trimmed);
    }

    /**
     * @param mixed         $value
     * @param list<string>  $allowed
     */
    private function sanitizeEnum($value, array $allowed, string $default): string
    {
        $str = is_string($value) ? trim($value) : '';

        return in_array($str, $allowed, true) ? $str : $default;
    }

    /**
     * Only permits safe `--ui-*` CSS custom property declarations (colors, px/rem/%, numbers).
     */
    private function sanitizeCustomCssVars(string $raw): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $safe = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, ':') === false) {
                continue;
            }
            [$prop, $val] = explode(':', $line, 2);
            $prop = trim($prop);
            $val = trim(rtrim(trim($val), ';'));

            if (preg_match('/\A--ui-[a-z0-9-]{2,40}\z/', $prop) !== 1) {
                continue;
            }
            if (preg_match('/\A(?:#[a-fA-F0-9]{3,8}|[0-9]+(?:\.[0-9]+)?(?:px|rem|em|%)|none|[0-9.\s]+)\z/', $val) !== 1) {
                continue;
            }

            $safe[] = $prop . ': ' . $val . ';';
        }

        return implode("\n", array_slice($safe, 0, 25));
    }

    private function isDarkColor(string $hex): bool
    {
        $clean = $this->sanitizeHexColor($hex);
        if ($clean === null) {
            return false;
        }

        $r = hexdec(substr($clean, 1, 2));
        $g = hexdec(substr($clean, 3, 2));
        $b = hexdec(substr($clean, 5, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance < 0.45;
    }
}
