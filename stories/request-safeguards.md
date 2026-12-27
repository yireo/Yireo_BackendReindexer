%title: Safeguards for reindex requests
%status: complete
---

**As a** store owner,  
**I want** reindex requests to be validated and limited,  
**So that** the Admin Panel cannot be abused or overloaded by long-running requests.

## Acceptance Criteria

### when-request-is-not-post

**Given** a reindex request is sent with GET  
**When** the request is dispatched  
**Then** the request is rejected as not found  
**And** nothing is reindexed.

_Tests: `MassReindexTest::testGetRequestIsRejected`, Playwright "does not expose the mass action on the storefront"._

### when-form-key-is-invalid

**Given** a reindex request is sent with an invalid form key  
**When** the request is dispatched  
**Then** nothing is reindexed.

_Tests: `MassReindexTest::testPostWithInvalidFormKeyIsRejected`._

### when-indexer-ids-are-invalid

**Given** the request contains no indexer IDs, non-array input, nested arrays, empty strings or unknown indexer IDs  
**When** the request is dispatched  
**Then** I see the error "Please select one or more indexers."

_Tests: `MassReindexTest::testInvalidIndexerIdsShowError`._

### when-too-many-indexers-are-selected

**Given** the maximum number of indexers per request is 5  
**When** I select 6 indexers  
**Then** no indexer is reindexed  
**And** I see the error "Please select at most 5 indexers at once."

_Tests: `MassReindexTest::testTooManyIndexersAreRefused`, `testMaximumNumberOfIndexersIsAllowed`, Playwright "refuses to reindex more than 5 indexers at once"._

### when-maximum-is-configured

**Given** I set "Maximum indexers per request" to 1 under Stores > Configuration > Yireo > Yireo Backend Reindexer  
**When** I select 2 indexers  
**Then** no indexer is reindexed  
**And** I see the error "Please select at most 1 indexers at once."

_Tests: `MassReindexTest::testConfiguredLimitIsApplied`, `ModuleTest::testMaxIndexersPerRequestIsConfigurable`, `ConfigTest`._

### when-maximum-is-not-configured

**Given** the maximum is not configured or has an invalid value  
**When** I reindex indexers  
**Then** the default maximum of 5 indexers per request is used.

_Tests: `ModuleTest::testMaxIndexersPerRequestDefaultsToFive`, `ConfigTest`._

### when-duplicate-indexer-ids-are-submitted

**Given** the same indexer ID is submitted multiple times  
**When** the request is dispatched  
**Then** the indexer is reindexed only once.

_Tests: `MassReindexTest::testValidIndexerIsReindexed`._
