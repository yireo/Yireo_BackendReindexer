<?php
declare(strict_types=1);

namespace Yireo\BackendReindexer\Test\Integration;

use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Indexer\Block\Backend\Grid\ItemsUpdater;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;
use Yireo\BackendReindexer\Config\Config;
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

    public function testMaxIndexersPerRequestDefaultsToFive(): void
    {
        $this->assertSame(5, Bootstrap::getObjectManager()->get(Config::class)->getMaxIndexersPerRequest());
    }

    public function testMaxIndexersPerRequestIsConfigurable(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(MutableScopeConfigInterface::class)->setValue(
            'yireo_backendreindexer/settings/max_indexers_per_request',
            2,
            ScopeInterface::SCOPE_STORE
        );

        $this->assertSame(2, $objectManager->get(Config::class)->getMaxIndexersPerRequest());
        $objectManager->get(MutableScopeConfigInterface::class)->setValue(
            'yireo_backendreindexer/settings/max_indexers_per_request',
            5,
            ScopeInterface::SCOPE_STORE
        );
    }

    public function testConfigAclResourceIsRegistered(): void
    {
        $aclBuilder = Bootstrap::getObjectManager()->get(AclBuilder::class);
        $aclBuilder->resetRuntimeAcl();

        $this->assertTrue($aclBuilder->getAcl()->hasResource('Yireo_BackendReindexer::config'));
    }
}
