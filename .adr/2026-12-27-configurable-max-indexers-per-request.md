# Make the maximum number of indexers per request configurable in the Admin Panel

- Date: 2026-12-27
- Status: Accepted

## Context
The limit of 5 indexers per reindex request could only be changed with the DI argument `maxIndexersPerRequest` of `Yireo\BackendReindexer\Controller\Adminhtml\Indexer\MassReindex`. Store owners without a developer could not tune it.

## Decision
The limit is now a store configuration value read by the new class `Yireo\BackendReindexer\Config\Config::getMaxIndexersPerRequest()`. Missing, zero or negative values fall back to the default of 5. The DI argument stays available as an optional override (`?int`, default `null`), so existing `di.xml` customizations keep working.

## Consequences
- Backward compatibility: DI overrides of `maxIndexersPerRequest` still win over the configuration. The module's own `etc/adminhtml/di.xml` no longer sets the argument.
- Changed method signatures: `MassReindex::__construct()` gets a new required argument `Config $config` before the optional `?int $maxIndexersPerRequest` (previously `int $maxIndexersPerRequest = 5`). Classes extending the controller must be updated.
- Configuration, DI, ACL: new config path `yireo_backendreindexer/settings/max_indexers_per_request` (default 5 in `etc/config.xml`), new section in `etc/adminhtml/system.xml` under the Yireo tab, new ACL resource `Yireo_BackendReindexer::config`. `etc/module.xml` and `composer.json` now depend on `Magento_Config` and `Magento_Store`.
- Behavior: the limit is changed under Stores > Configuration > Yireo > Yireo Backend Reindexer.

## Upgrade notes
Grant the ACL resource `Yireo_BackendReindexer::config` to roles that need to change the limit.
