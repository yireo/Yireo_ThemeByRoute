<?php
declare(strict_types=1);

namespace Yireo\ThemeByRoute\Test\Integration\Controller;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\View\DesignInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\ThemeByRoute\Test\Integration\ThemeMapFile;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 * @magentoCache full_page disabled
 */
class ApplyThemeByRouteTest extends TestCase
{
    private const TARGET_THEME = 'Magento/blank';

    private ThemeMapFile $themeMapFile;
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        if ($this->objectManager instanceof TestObjectManager) {
            $this->objectManager->removeSharedInstance(RequestInterface::class);
            $this->objectManager->removeSharedInstance(ResponseInterface::class);
        }

        $this->themeMapFile = ThemeMapFile::create();
    }

    protected function tearDown(): void
    {
        $this->themeMapFile->restore();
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

    private function dispatch(string $uri): void
    {
        $request = $this->objectManager->get(RequestInterface::class);
        $this->assertInstanceOf(HttpRequest::class, $request);
        $request->setDispatched(false);
        $request->setRequestUri($uri);

        Bootstrap::getInstance()->runApp();
    }

    private function getResponse(): HttpResponse
    {
        $response = $this->objectManager->get(ResponseInterface::class);
        $this->assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }

    private function getCurrentThemeCode(): string
    {
        return (string)$this->objectManager->get(DesignInterface::class)->getDesignTheme()->getCode();
    }
}
