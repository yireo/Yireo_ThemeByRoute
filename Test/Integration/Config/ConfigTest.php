<?php
declare(strict_types=1);

namespace Yireo\ThemeByRoute\Test\Integration\Config;

use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\ThemeByRoute\Config\Config;
use Yireo\ThemeByRoute\Test\Integration\ThemeMapFile;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 */
class ConfigTest extends TestCase
{
    private ThemeMapFile $themeMapFile;

    protected function setUp(): void
    {
        $this->themeMapFile = ThemeMapFile::create();
    }

    protected function tearDown(): void
    {
        $this->themeMapFile->restore();
    }

    public function testIsEnabledByDefault(): void
    {
        $this->assertTrue($this->getConfig()->isEnabled());
    }

    /**
     * @magentoConfigFixture current_store system/yireo_themebyroute/enabled 0
     */
    public function testIsDisabledThroughStoreConfiguration(): void
    {
        $this->assertFalse($this->getConfig()->isEnabled());
    }

    public function testMissingFileReturnsEmptyMap(): void
    {
        $this->themeMapFile->delete();

        $this->assertSame([], $this->getConfig()->getMap());
    }

    public function testInvalidJsonReturnsEmptyMap(): void
    {
        $this->themeMapFile->write('{invalid');

        $this->assertSame([], $this->getConfig()->getMap());
    }

    public function testSimpleSyntax(): void
    {
        $this->themeMapFile->write(['Magento/blank' => ['cms/index/index']]);

        $this->assertSame(['Magento/blank' => ['cms/index/index']], $this->getConfig()->getMap());
    }

    public function testAdvancedSyntaxMatchesRealScopes(): void
    {
        $this->themeMapFile->write([
            ['scope_type' => 'website', 'scope_code' => 'base', 'theme' => 'Magento/blank', 'pages' => ['cms']],
            ['scope_type' => 'group', 'scope_code' => 'main_website_store', 'theme' => 'Magento/blank', 'pages' => ['customer']],
            ['scope_type' => 'store', 'scope_code' => 'default', 'theme' => 'Magento/luma', 'pages' => ['checkout']],
            ['scope_type' => 'store', 'scope_code' => 'other', 'theme' => 'Magento/luma', 'pages' => ['catalog']],
        ]);

        $this->assertSame(
            ['Magento/blank' => ['cms', 'customer'], 'Magento/luma' => ['checkout']],
            $this->getConfig()->getMap()
        );
    }

    private function getConfig(): Config
    {
        return Bootstrap::getObjectManager()->get(Config::class);
    }
}
