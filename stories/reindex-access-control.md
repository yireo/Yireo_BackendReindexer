%title: Restrict reindexing to authorized administrators
%status: complete
---

**As a** store owner,  
**I want to** control which administrators can reindex from the Admin Panel,  
**So that** only trusted users can start heavy, synchronous tasks.

## Acceptance Criteria

### when-admin-has-reindex-resource

**Given** an administrator has the ACL resources `Magento_Indexer::index` and `Yireo_BackendReindexer::reindex`  
**When** the administrator opens Index Management  
**Then** the mass action "Reindex Data" and the row action "Reindex" are available.

_Tests: `ListLayoutTest::testGridShowsReindexMassAction`, `testGridShowsReindexRowAction`, `MassReindexTest::testMassActionOptionIsShownWithAclResource`._

### when-admin-lacks-reindex-resource

**Given** an administrator lacks the ACL resource `Yireo_BackendReindexer::reindex`  
**When** the administrator opens Index Management  
**Then** the mass action "Reindex Data" and the row action "Reindex" are not shown  
**And** the other mass actions remain available  
**And** a direct request to the reindex URL is denied.

_Tests: `ListLayoutTest::testGridHidesReindexMassActionWithoutAclResource`, `testGridHidesReindexRowActionWithoutAclResource`, `MassReindexTest::testMassActionOptionIsRemovedWithoutAclResource`, `MassindexAclTest`, Playwright "hides the mass action and denies access without the ACL resource" and "hides the row action without the ACL resource"._

### when-admin-lacks-index-management-resource

**Given** an administrator has `Yireo_BackendReindexer::reindex` but not `Magento_Indexer::index`  
**When** the administrator sends a reindex request  
**Then** access is denied with HTTP status 403.

_Tests: `MassReindexTest::testAccessDeniedWithoutIndexManagementResource`._

### when-reindex-resource-is-managed-in-role-editor

**Given** I edit an administrator role  
**When** I open the resource tree  
**Then** "Yireo Backend Reindexer" is nested under Index Management.

_Tests: `ModuleTest::testAclResourceIsNestedUnderIndexManagement`._
