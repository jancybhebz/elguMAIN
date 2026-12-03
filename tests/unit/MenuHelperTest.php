<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class MenuHelperTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('menu');
    }

    public function testNormalizeFeatherIconHandlesAliasesPrefixesAndFallbacks(): void
    {
        $this->assertSame('home', normalizeFeatherIcon('home'));
        $this->assertSame('dollar-sign', normalizeFeatherIcon('landmark'));
        $this->assertSame('folder', normalizeFeatherIcon('files'));
        $this->assertSame('settings', normalizeFeatherIcon('fas fa-cog'));
        $this->assertSame('users', normalizeFeatherIcon('feather-users'));
        $this->assertSame('circle', normalizeFeatherIcon(''));
        $this->assertSame('circle', normalizeFeatherIcon(null));
        $this->assertSame('circle', normalizeFeatherIcon('invalid icon!'));
    }

    public function testGetMenuAndSubmenuReturnEmptyForInvalidInputs(): void
    {
        $this->assertSame([], getMenu(0, 1));
        $this->assertSame([], getMenu(1, 0));
        $this->assertSame([], getSubMenu(0, 1));
        $this->assertSame([], getSubMenu(1, 0));
    }
}
