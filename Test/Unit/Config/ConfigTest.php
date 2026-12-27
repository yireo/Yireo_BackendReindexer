<?php
declare(strict_types=1);

namespace Yireo\BackendReindexer\Test\Unit\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;
use Yireo\BackendReindexer\Config\Config;

class ConfigTest extends TestCase
{
    /**
     * @dataProvider getValues
     */
    public function testGetMaxIndexersPerRequest(mixed $value, int $expected): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn($value);

        $this->assertSame($expected, (new Config($scopeConfig))->getMaxIndexersPerRequest());
    }

    public static function getValues(): array
    {
        return [
            'configured number' => ['3', 3],
            'integer' => [10, 10],
            'null' => [null, Config::DEFAULT_MAX_INDEXERS_PER_REQUEST],
            'empty string' => ['', Config::DEFAULT_MAX_INDEXERS_PER_REQUEST],
            'zero' => ['0', Config::DEFAULT_MAX_INDEXERS_PER_REQUEST],
            'negative' => ['-2', Config::DEFAULT_MAX_INDEXERS_PER_REQUEST],
            'non-numeric' => ['abc', Config::DEFAULT_MAX_INDEXERS_PER_REQUEST],
        ];
    }
}
