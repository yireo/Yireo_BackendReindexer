<?php
declare(strict_types=1);

namespace Yireo\BackendReindexer\Test\Integration;

use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Indexer\Block\Backend\Grid\ItemsUpdater;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Yireo\BackendReindexer\Controller\Adminhtml\Indexer\MassReindex;
use Yireo\BackendReindexer\Plugin\MassindexAcl;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertInterceptorPluginIsRegistered;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;

/**
 * @magentoAppArea adminhtml
 */
class ModuleTest extends TestCase
{
    use AssertModuleIsRegistered;
    use AssertModuleIsEnabled;
    use AssertInterceptorPluginIsRegistered;

    public function testModuleIsEnabled(): void
    {
        $this->assertModuleIsRegistered('Yireo_BackendReindexer');
        $this->assertModuleIsEnabled('Yireo_BackendReindexer');
    }

    public function testPluginIsRegistered(): void
    {
        $this->assertInterceptorPluginIsRegistered(
            ItemsUpdater::class,
            MassindexAcl::class,
            'Yireo_BackendReindexer_Plugin_MassindexAcl'
        );
    }

    public function testAclResourceIsNestedUnderIndexManagement(): void
    {
        $aclBuilder = Bootstrap::getObjectManager()->get(AclBuilder::class);
        $aclBuilder->resetRuntimeAcl();
        $acl = $aclBuilder->getAcl();

        $this->assertTrue($acl->hasResource(MassReindex::ADMIN_RESOURCE));
        $this->assertTrue($acl->inheritsResource(MassReindex::ADMIN_RESOURCE, 'Magento_Indexer::index', true));
    }

    public function testMaxIndexersPerRequestIsConfiguredViaDi(): void
    {
        $controller = Bootstrap::getObjectManager()->create(MassReindex::class);
        $property = new ReflectionProperty(MassReindex::class, 'maxIndexersPerRequest');

        $this->assertSame(5, $property->getValue($controller));
    }
}
