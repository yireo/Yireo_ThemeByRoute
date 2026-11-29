<?php
declare(strict_types=1);

namespace Yireo\ThemeByRoute\Test\Integration;

use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegisteredForReal;

class ModuleTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;
    use AssertModuleIsRegisteredForReal;

    public function testIfModuleIsEnabled(): void
    {
        $this->assertModuleIsEnabled('Yireo_ThemeByRoute');
        $this->assertModuleIsRegistered('Yireo_ThemeByRoute');
        $this->assertModuleIsRegisteredForReal('Yireo_ThemeByRoute');
    }
}
