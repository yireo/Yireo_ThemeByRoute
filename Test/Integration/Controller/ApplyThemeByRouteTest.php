<?php
declare(strict_types=1);

namespace Yireo\ThemeByRoute\Test\Integration\Controller;

use Magento\Framework\View\DesignInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Yireo\ThemeByRoute\Test\Integration\ThemeMapFile;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 * @magentoCache full_page disabled
 */
class ApplyThemeByRouteTest extends AbstractController
{
    private const TARGET_THEME = 'Magento/blank';

    private ThemeMapFile $themeMapFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->themeMapFile = ThemeMapFile::create();
    }

    protected function tearDown(): void
    {
        $this->themeMapFile->restore();
        parent::tearDown();
    }

    public function testDefaultThemeIsNotTheTargetTheme(): void
    {
        $this->dispatch('/');

        $this->assertNotSame(self::TARGET_THEME, $this->getCurrentThemeCode());
    }

    public function testThemeIsAppliedByFullActionName(): void
    {
        $this->themeMapFile->write([self::TARGET_THEME => ['cms/index/index']]);
        $this->dispatch('/');

        $this->assertSame(self::TARGET_THEME, $this->getCurrentThemeCode());
        $this->assertStringContainsString('/frontend/'.self::TARGET_THEME.'/', $this->getResponse()->getBody());
    }

    public function testThemeIsAppliedByRouteName(): void
    {
        $this->themeMapFile->write([self::TARGET_THEME => ['customer']]);
        $this->dispatch('/customer/account/login/');

        $this->assertSame(self::TARGET_THEME, $this->getCurrentThemeCode());
    }

    public function testThemeIsAppliedByUrlPath(): void
    {
        $this->themeMapFile->write([self::TARGET_THEME => ['customer/account/login']]);
        $this->dispatch('/customer/account/login/');

        $this->assertSame(self::TARGET_THEME, $this->getCurrentThemeCode());
    }

    /**
     * @magentoConfigFixture default/web/url/use_store 1
     */
    public function testThemeIsAppliedByUrlPathWithStoreCodeInUrl(): void
    {
        $this->themeMapFile->write([self::TARGET_THEME => ['customer/account/login']]);
        $this->dispatch('/default/customer/account/login/');

        $this->assertSame(self::TARGET_THEME, $this->getCurrentThemeCode());
    }

    public function testThemeIsNotAppliedToOtherRoutes(): void
    {
        $this->themeMapFile->write([self::TARGET_THEME => ['cms/index/index']]);
        $this->dispatch('/customer/account/login/');

        $this->assertNotSame(self::TARGET_THEME, $this->getCurrentThemeCode());
    }

    /**
     * @magentoConfigFixture current_store system/yireo_themebyroute/enabled 0
     */
    public function testThemeIsNotAppliedWhenDisabled(): void
    {
        $this->themeMapFile->write([self::TARGET_THEME => ['cms/index/index']]);
        $this->dispatch('/');

        $this->assertNotSame(self::TARGET_THEME, $this->getCurrentThemeCode());
    }

    public function testUnknownThemeIsIgnored(): void
    {
        $this->themeMapFile->write(['Foo/bar' => ['cms/index/index']]);
        $this->dispatch('/');

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertNotSame('Foo/bar', $this->getCurrentThemeCode());
    }

    public function testAdvancedSyntaxIsAppliedForCurrentStore(): void
    {
        $this->themeMapFile->write([
            ['scope_type' => 'store', 'scope_code' => 'other', 'theme' => 'Magento/luma', 'pages' => ['customer']],
            ['scope_type' => 'store', 'scope_code' => 'default', 'theme' => self::TARGET_THEME, 'pages' => ['customer']],
        ]);
        $this->dispatch('/customer/account/login/');

        $this->assertSame(self::TARGET_THEME, $this->getCurrentThemeCode());
    }

    private function getCurrentThemeCode(): string
    {
        return (string)$this->_objectManager->get(DesignInterface::class)->getDesignTheme()->getCode();
    }
}
