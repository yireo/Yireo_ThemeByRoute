<?php
declare(strict_types=1);

namespace Yireo\ThemeByRoute\Test\Integration\Observer;

use Magento\Framework\Event\ConfigInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\ThemeByRoute\Observer\ApplyThemeByRoute;

/**
 * @magentoAppIsolation enabled
 */
class EventRegistrationTest extends TestCase
{
    private const OBSERVER_NAME = 'Yireo_ThemeByRoute::applyThemeByRoute';

    /**
     * @magentoAppArea frontend
     */
    public function testObserverIsRegisteredInFrontend(): void
    {
        $observers = $this->getObservers();

        $this->assertArrayHasKey(self::OBSERVER_NAME, $observers);
        $this->assertSame(ApplyThemeByRoute::class, ltrim($observers[self::OBSERVER_NAME]['instance'], '\\'));
        $this->assertInstanceOf(
            ApplyThemeByRoute::class,
            Bootstrap::getObjectManager()->get($observers[self::OBSERVER_NAME]['instance'])
        );
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testObserverIsNotRegisteredInAdminhtml(): void
    {
        $this->assertArrayNotHasKey(self::OBSERVER_NAME, $this->getObservers());
    }

    private function getObservers(): array
    {
        return Bootstrap::getObjectManager()->get(ConfigInterface::class)
            ->getObservers('controller_action_predispatch');
    }
}
