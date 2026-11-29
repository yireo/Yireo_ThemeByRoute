<?php
declare(strict_types=1);

namespace Yireo\ThemeByRoute\Test\Integration\Config;

use Magento\Config\Model\Config\Structure;
use Magento\Config\Model\Config\Structure\Element\Field;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea adminhtml
 * @magentoAppIsolation enabled
 */
class SystemConfigTest extends TestCase
{
    public function testEnabledFieldIsAvailableInAllScopes(): void
    {
        $field = Bootstrap::getObjectManager()->get(Structure::class)
            ->getElementByConfigPath('system/yireo_themebyroute/enabled');

        $this->assertInstanceOf(Field::class, $field);
        $this->assertSame('Enabled', (string)$field->getLabel());
        $this->assertTrue($field->showInDefault());
        $this->assertTrue($field->showInWebsite());
        $this->assertTrue($field->showInStore());
    }
}
