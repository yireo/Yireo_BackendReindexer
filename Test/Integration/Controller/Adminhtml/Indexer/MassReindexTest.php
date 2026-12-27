<?php
declare(strict_types=1);

namespace Yireo\BackendReindexer\Test\Integration\Controller\Adminhtml\Indexer;

use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Escaper;
use Magento\Framework\Indexer\ConfigInterface as IndexerConfig;
use Magento\Framework\Indexer\IndexerInterface;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Indexer\StateInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\Framework\ObjectManager\ConfigInterface as ObjectManagerConfig;
use Magento\Indexer\Block\Backend\Grid\ItemsUpdater;
use Magento\Indexer\Model\Indexer\StateFactory;
use Magento\Indexer\Model\ResourceModel\Indexer\State as StateResource;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * @magentoAppArea adminhtml
 */
class MassReindexTest extends AbstractBackendController
{
    private const URI = 'backend/reindexer/indexer/massReindex';

    protected $resource = 'Yireo_BackendReindexer::reindex';

    protected $uri = self::URI;

    protected $httpMethod = HttpRequest::METHOD_POST;

    private const INDEXER_ID = 'design_config_grid';

    private ?string $originalIndexerStatus = null;

    protected function tearDown(): void
    {
        if ($this->originalIndexerStatus !== null) {
            $this->setIndexerStatus(self::INDEXER_ID, $this->originalIndexerStatus);
            $this->originalIndexerStatus = null;
        }

        $this->_objectManager->get(MutableScopeConfigInterface::class)->setValue(
            'yireo_backendreindexer/settings/max_indexers_per_request',
            5,
            ScopeInterface::SCOPE_STORE
        );
        $this->_objectManager->removeSharedInstance(IndexerRegistry::class);
        $this->_objectManager->removeSharedInstance($this->getLoggerType());
        $this->_objectManager->get(AclBuilder::class)->resetRuntimeAcl();
        parent::tearDown();
    }

    public function testGetRequestIsRejected(): void
    {
        $this->getHttpRequest()->setMethod(HttpRequest::METHOD_GET);
        $this->getHttpRequest()->setParam('indexer_ids', ['design_config_grid']);
        $this->dispatch(self::URI);

        $this->assertSame('noroute', $this->getHttpRequest()->getControllerName());
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_SUCCESS);
    }

    public function testPostWithInvalidFormKeyIsRejected(): void
    {
        $this->getHttpRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getHttpRequest()->setPostValue(['form_key' => 'invalid', 'indexer_ids' => ['design_config_grid']]);
        $this->dispatch(self::URI);

        $this->assertRedirect();
        $this->assertSessionMessages(
            $this->logicalNot($this->stringContains('was reindexed')),
            MessageInterface::TYPE_SUCCESS
        );
    }

    public function testAccessDeniedWithoutIndexManagementResource(): void
    {
        $acl = $this->_objectManager->get(AclBuilder::class)->getAcl();
        $roles = $this->getAdminRoles();
        $acl->deny($roles, 'Magento_Indexer::index');
        $acl->allow($roles, $this->resource);

        $this->postIndexerIds(['design_config_grid']);

        $this->assertSame(403, $this->getHttpResponse()->getHttpResponseCode());
    }

    /**
     * @dataProvider getInvalidIndexerIds
     */
    public function testInvalidIndexerIdsShowError(mixed $indexerIds): void
    {
        $this->postIndexerIds($indexerIds);

        $this->assertRedirect($this->stringContains('indexer/indexer/list'));
        $this->assertSessionMessages(
            $this->equalTo([(string)__('Please select one or more indexers.')]),
            MessageInterface::TYPE_ERROR
        );
    }

    public static function getInvalidIndexerIds(): array
    {
        return [
            'missing' => [null],
            'string' => ['design_config_grid'],
            'nested array' => [[['design_config_grid']]],
            'unknown indexer' => [['unknown_indexer']],
            'empty string' => [['']],
        ];
    }

    public function testTooManyIndexersAreRefused(): void
    {
        $indexerIds = array_map('strval', array_keys($this->_objectManager->get(IndexerConfig::class)->getIndexers()));
        if (count($indexerIds) < 6) {
            $this->markTestSkipped('At least 6 indexers are needed for this test');
        }

        $this->postIndexerIds(array_slice($indexerIds, 0, 6));

        $this->assertSessionMessages(
            $this->equalTo([(string)__('Please select at most %1 indexers at once.', 5)]),
            MessageInterface::TYPE_ERROR
        );
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_SUCCESS);
    }

    public function testConfiguredLimitIsApplied(): void
    {
        $this->_objectManager->get(MutableScopeConfigInterface::class)->setValue(
            'yireo_backendreindexer/settings/max_indexers_per_request',
            1,
            ScopeInterface::SCOPE_STORE
        );

        $this->postIndexerIds([self::INDEXER_ID, 'customer_grid']);

        $this->assertSessionMessages(
            $this->equalTo([(string)__('Please select at most %1 indexers at once.', 1)]),
            MessageInterface::TYPE_ERROR
        );
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_SUCCESS);
    }

    public function testValidIndexerIsReindexed(): void
    {
        $this->postIndexerIds(['design_config_grid', 'design_config_grid', 'unknown_indexer']);

        $this->assertRedirect($this->stringContains('indexer/indexer/list'));
        $this->assertSessionMessages(
            $this->callback(
                fn (array $messages) => count($messages) === 1
                    && preg_match('/^.+ was reindexed in [0-9.]+ seconds$/', (string)$messages[0]) === 1
            ),
            MessageInterface::TYPE_SUCCESS
        );
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_ERROR);
    }

    public function testFailingReindexShowsGenericError(): void
    {
        $indexer = $this->createMock(IndexerInterface::class);
        $indexer->method('reindexAll')->willThrowException(new RuntimeException('Internal SQL details'));
        $indexerRegistry = $this->createMock(IndexerRegistry::class);
        $indexerRegistry->method('get')->willReturn($indexer);
        $this->_objectManager->addSharedInstance($indexerRegistry, IndexerRegistry::class);

        $this->postIndexerIds(['design_config_grid']);

        $this->assertSessionMessages(
            $this->equalTo([
                $this->_objectManager->get(Escaper::class)->escapeHtml(
                    (string)__('Reindexing "%1" failed. Check the logs for details.', 'design_config_grid')
                ),
            ]),
            MessageInterface::TYPE_ERROR
        );
    }

    public function testMultipleIndexersAreReindexed(): void
    {
        $this->postIndexerIds([self::INDEXER_ID, 'customer_grid']);

        $this->assertSessionMessages(
            $this->callback(fn (array $messages) => count($messages) === 2),
            MessageInterface::TYPE_SUCCESS
        );
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_ERROR);
    }

    public function testInvalidIndexerIsValidAfterReindexing(): void
    {
        $this->rememberIndexerStatus();
        $this->setIndexerStatus(self::INDEXER_ID, StateInterface::STATUS_INVALID);

        $this->postIndexerIds([self::INDEXER_ID]);

        $this->assertSame(StateInterface::STATUS_VALID, $this->getIndexerStatus(self::INDEXER_ID));
    }

    public function testMaximumNumberOfIndexersIsAllowed(): void
    {
        $indexerIds = array_map('strval', array_keys($this->_objectManager->get(IndexerConfig::class)->getIndexers()));
        if (count($indexerIds) < 5) {
            $this->markTestSkipped('At least 5 indexers are needed for this test');
        }

        $indexer = $this->createMock(IndexerInterface::class);
        $indexer->method('getTitle')->willReturn('Mocked indexer');
        $indexer->expects($this->exactly(5))->method('reindexAll');
        $this->addIndexerRegistry($indexer);

        $this->postIndexerIds(array_slice($indexerIds, 0, 5));

        $this->assertSessionMessages(
            $this->callback(fn (array $messages) => count($messages) === 5),
            MessageInterface::TYPE_SUCCESS
        );
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_ERROR);
    }

    public function testRunningIndexerIsNotReindexedAgain(): void
    {
        $this->rememberIndexerStatus();
        $this->setIndexerStatus(self::INDEXER_ID, StateInterface::STATUS_WORKING);

        $this->postIndexerIds([self::INDEXER_ID]);

        $this->assertSessionMessages(
            $this->callback(fn (array $messages) => $this->countRunningWarnings($messages) === 1),
            MessageInterface::TYPE_WARNING
        );
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_SUCCESS);
        $this->assertSame(StateInterface::STATUS_WORKING, $this->getIndexerStatus(self::INDEXER_ID));
    }

    public function testRunningIndexerIsSkippedWithoutCallingReindexAll(): void
    {
        $indexer = $this->createMock(IndexerInterface::class);
        $indexer->method('isWorking')->willReturn(true);
        $indexer->method('getTitle')->willReturn('Mocked indexer');
        $indexer->expects($this->never())->method('reindexAll');
        $this->addIndexerRegistry($indexer);

        $this->postIndexerIds([self::INDEXER_ID]);

        $this->assertSessionMessages(
            $this->callback(fn (array $messages) => $this->countRunningWarnings($messages, 'Mocked indexer') === 1),
            MessageInterface::TYPE_WARNING
        );
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_SUCCESS);
    }

    public function testFailingReindexIsLogged(): void
    {
        $exception = new RuntimeException('Internal SQL details');
        $indexer = $this->createMock(IndexerInterface::class);
        $indexer->method('reindexAll')->willThrowException($exception);
        $this->addIndexerRegistry($indexer);

        $criticalCalls = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('critical')->willReturnCallback(
            function ($message, array $context = []) use (&$criticalCalls) {
                $criticalCalls[] = [(string)$message, $context];
            }
        );
        $this->_objectManager->addSharedInstance($logger, $this->getLoggerType());

        $this->postIndexerIds([self::INDEXER_ID]);

        $this->assertContains(['Internal SQL details', ['exception' => $exception]], $criticalCalls);
    }

    public function testMassActionOptionIsShownWithAclResource(): void
    {
        $result = $this->_objectManager->get(ItemsUpdater::class)->update(['reindex' => ['label' => 'Reindex']]);

        $this->assertArrayHasKey('reindex', $result);
    }

    public function testMassActionOptionIsRemovedWithoutAclResource(): void
    {
        $acl = $this->_objectManager->get(AclBuilder::class)->getAcl();
        $acl->deny($this->getAdminRoles(), $this->resource);

        $result = $this->_objectManager->get(ItemsUpdater::class)->update(['reindex' => ['label' => 'Reindex']]);

        $this->assertArrayNotHasKey('reindex', $result);
    }

    private function countRunningWarnings(array $messages, string $title = ''): int
    {
        $suffix = 'is already being reindexed. Please try again later.';

        return count(array_filter(
            $messages,
            fn ($message) => str_contains((string)$message, $title) && str_ends_with((string)$message, $suffix)
        ));
    }

    private function postIndexerIds(mixed $indexerIds): void
    {
        $this->getHttpRequest()->setMethod(HttpRequest::METHOD_POST);
        if ($indexerIds !== null) {
            $this->getHttpRequest()->setPostValue('indexer_ids', $indexerIds);
        }

        $this->dispatch(self::URI);
    }

    private function addIndexerRegistry(IndexerInterface $indexer): void
    {
        $indexerRegistry = $this->createMock(IndexerRegistry::class);
        $indexerRegistry->method('get')->willReturn($indexer);
        $this->_objectManager->addSharedInstance($indexerRegistry, IndexerRegistry::class);
    }

    private function getLoggerType(): string
    {
        return $this->_objectManager->get(ObjectManagerConfig::class)->getPreference(LoggerInterface::class);
    }

    private function rememberIndexerStatus(): void
    {
        $this->originalIndexerStatus = $this->getIndexerStatus(self::INDEXER_ID);
    }

    private function getIndexerStatus(string $indexerId): string
    {
        return (string)$this->_objectManager->get(StateFactory::class)->create()->loadByIndexer($indexerId)->getStatus();
    }

    private function setIndexerStatus(string $indexerId, string $status): void
    {
        $state = $this->_objectManager->get(StateFactory::class)->create()->loadByIndexer($indexerId);
        $state->setStatus($status);
        $this->_objectManager->get(StateResource::class)->save($state);
    }

    private function getHttpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        $this->assertInstanceOf(HttpRequest::class, $request);

        return $request;
    }

    private function getHttpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        $this->assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }

    private function getAdminRoles(): array
    {
        /** @var \Magento\User\Model\User $user */
        $user = $this->_auth->getUser();

        return $user->getRoles();
    }
}
