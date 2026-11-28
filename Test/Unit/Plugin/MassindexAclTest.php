<?php
declare(strict_types=1);

namespace Yireo\BackendReindexer\Test\Unit\Plugin;

use Magento\Framework\AuthorizationInterface;
use Magento\Indexer\Block\Backend\Grid\ItemsUpdater;
use PHPUnit\Framework\TestCase;
use Yireo\BackendReindexer\Controller\Adminhtml\Indexer\MassReindex;
use Yireo\BackendReindexer\Plugin\MassindexAcl;

class MassindexAclTest extends TestCase
{
    private const OPTIONS = [
        'change_mode_onthefly' => ['label' => 'Update on Save'],
        'change_mode_changelog' => ['label' => 'Update by Schedule'],
        'invalidate_index' => ['label' => 'Invalidate index'],
        'reindex' => ['label' => 'Reindex Data'],
    ];

    public function testKeepsOptionsWhenAllowed(): void
    {
        $result = $this->createPlugin(true)->afterUpdate($this->createMock(ItemsUpdater::class), self::OPTIONS);

        $this->assertSame(self::OPTIONS, $result);
    }

    public function testRemovesOnlyReindexOptionWhenDenied(): void
    {
        $result = $this->createPlugin(false)->afterUpdate($this->createMock(ItemsUpdater::class), self::OPTIONS);

        $expected = self::OPTIONS;
        unset($expected['reindex']);
        $this->assertSame($expected, $result);
    }

    public function testHandlesMissingReindexOptionWhenDenied(): void
    {
        $options = ['invalidate_index' => ['label' => 'Invalidate index']];

        $result = $this->createPlugin(false)->afterUpdate($this->createMock(ItemsUpdater::class), $options);

        $this->assertSame($options, $result);
    }

    private function createPlugin(bool $isAllowed): MassindexAcl
    {
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->expects($this->once())
            ->method('isAllowed')
            ->with(MassReindex::ADMIN_RESOURCE)
            ->willReturn($isAllowed);

        return new MassindexAcl($authorization);
    }
}
