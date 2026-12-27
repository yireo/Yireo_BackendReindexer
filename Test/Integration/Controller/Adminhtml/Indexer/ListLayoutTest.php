<?php
declare(strict_types=1);

namespace Yireo\BackendReindexer\Test\Integration\Controller\Adminhtml\Indexer;

use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\BackendReindexer\Controller\Adminhtml\Indexer\MassReindex;

/**
 * @magentoAppArea adminhtml
 */
class ListLayoutTest extends AbstractBackendController
{
    private const URI = 'backend/indexer/indexer/list';

    protected $resource = 'Magento_Indexer::index';

    protected $uri = self::URI;

    protected function tearDown(): void
    {
        $this->_objectManager->get(AclBuilder::class)->resetRuntimeAcl();
        parent::tearDown();
    }

    public function testGridShowsReindexMassAction(): void
    {
        $this->dispatch(self::URI);
        $body = $this->getResponseBody();

        $this->assertStringContainsString('Reindex Data', $body);
        $this->assertStringContainsString('massReindex', $body);
        $this->assertStringContainsString('Invalidate index', $body);
    }

    public function testGridHidesReindexMassActionWithoutAclResource(): void
    {
        $acl = $this->_objectManager->get(AclBuilder::class)->getAcl();
        /** @var \Magento\User\Model\User $user */
        $user = $this->_auth->getUser();
        $acl->deny($user->getRoles(), MassReindex::ADMIN_RESOURCE);

        $this->dispatch(self::URI);
        $body = $this->getResponseBody();

        $this->assertStringNotContainsString('Reindex Data', $body);
        $this->assertStringNotContainsString('massReindex', $body);
        $this->assertStringContainsString('Invalidate index', $body);
    }

    public function testGridShowsReindexRowAction(): void
    {
        $this->dispatch(self::URI);
        $body = $this->getResponseBody();

        $this->assertStringContainsString('indexer-reindex', $body);
        $this->assertStringContainsString('>Reindex</a>', $body);
    }

    public function testGridHidesReindexRowActionWithoutAclResource(): void
    {
        $acl = $this->_objectManager->get(AclBuilder::class)->getAcl();
        /** @var \Magento\User\Model\User $user */
        $user = $this->_auth->getUser();
        $acl->deny($user->getRoles(), MassReindex::ADMIN_RESOURCE);

        $this->dispatch(self::URI);
        $body = $this->getResponseBody();

        $this->assertStringNotContainsString('indexer-reindex', $body);
        $this->assertStringNotContainsString('>Reindex</a>', $body);
    }

    private function getResponseBody(): string
    {
        $response = $this->getResponse();
        $this->assertInstanceOf(HttpResponse::class, $response);

        return (string)$response->getBody();
    }
}
