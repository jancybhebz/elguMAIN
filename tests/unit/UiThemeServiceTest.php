<?php

namespace Tests\Unit;

use App\Services\UiThemeService;
use CodeIgniter\Test\CIUnitTestCase;

class UiThemeServiceTest extends CIUnitTestCase
{
    public function testBuiltInPresetsIncludeKioskClassicAndDefaults(): void
    {
        $service = new UiThemeService();
        $presets = $service->getBuiltInPresets();

        $this->assertArrayHasKey('elgu-default', $presets);
        $this->assertArrayHasKey('kiosk-classic', $presets);
        $this->assertArrayHasKey('modern-ocean', $presets);
        $this->assertArrayHasKey('civic-emerald', $presets);
        $this->assertArrayHasKey('high-contrast', $presets);
        $this->assertArrayHasKey('dark-slate', $presets);

        $this->assertSame('#144677', $presets['kiosk-classic']['config']['primary']);
        $this->assertSame('#0f8aa5', $presets['kiosk-classic']['config']['accent']);
    }

    public function testSanitizeThemeConfigRejectsInvalidColorsAndClampsScale(): void
    {
        $service = new UiThemeService();
        $clean = $service->sanitizeThemeConfig([
            'primary'         => 'javascript:alert(1)',
            'accent'          => '#0f8',
            'border_radius'   => 'invalid-radius',
            'density'         => 'touch',
            'font_scale'      => 200,
            'login_badge_text'=> '<b>Municipal</b> Portal',
            'custom_css_vars' => "--ui-gap: 12px;\n--evil-prop: url(http://x);\ncolor: red;",
        ]);

        $this->assertSame('#2878c7', $clean['primary']);
        $this->assertSame('#00ff88', $clean['accent']);
        $this->assertSame('rounded', $clean['border_radius']);
        $this->assertSame('touch', $clean['density']);
        $this->assertSame(115, $clean['font_scale']);
        $this->assertSame('Municipal Portal', $clean['login_badge_text']);
        $this->assertSame('--ui-gap: 12px;', $clean['custom_css_vars']);
    }

    public function testRenderCssVariablesBridgesUiAndAdminTokens(): void
    {
        $service = new UiThemeService();
        $resolved = $service->resolveFromPreferences([
            'ui_theme_preset' => 'kiosk-classic',
            'ui_theme_json'   => null,
        ]);

        $css = $service->renderCssVariables($resolved['config']);

        $this->assertStringContainsString('--ui-primary: #144677;', $css);
        $this->assertStringContainsString('--admin-primary: #144677;', $css);
        $this->assertStringContainsString('--auth-primary: #144677;', $css);
        $this->assertStringContainsString(':root {', $css);
    }

    public function testExportAndImportJsonRoundTrip(): void
    {
        $service = new UiThemeService();
        $presets = $service->getBuiltInPresets();
        $json = $service->exportJson('modern-ocean', $presets['modern-ocean']['config']);

        $imported = $service->importJson($json);
        $this->assertTrue($imported['ok']);
        $this->assertSame('modern-ocean', $imported['preset']);
        $this->assertSame('#0f6ca6', $imported['config']['primary']);

        $bad = $service->importJson('{not valid json');
        $this->assertFalse($bad['ok']);
    }
}
