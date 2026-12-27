<?php
declare(strict_types=1);

namespace Yireo\BackendReindexer\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const DEFAULT_MAX_INDEXERS_PER_REQUEST = 5;

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function getMaxIndexersPerRequest(): int
    {
        $value = (int)$this->scopeConfig->getValue(
            'yireo_backendreindexer/settings/max_indexers_per_request',
            ScopeInterface::SCOPE_STORE
        );

        return $value > 0 ? $value : self::DEFAULT_MAX_INDEXERS_PER_REQUEST;
    }
}
