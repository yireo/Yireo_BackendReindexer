%title: Reindex indexers from the Admin Panel
%status: complete
---

**As a** store administrator,  
**I want to** reindex one or more indexers from Index Management,  
**So that** I can refresh stale data without access to the command line.

## Acceptance Criteria

### when-indexers-are-selected-in-mass-action

**Given** I am logged in with access to Index Management and the Backend Reindexer  
**When** I select one or more indexers and submit the mass action "Reindex Data"  
**Then** every selected indexer is reindexed  
**And** I am redirected to Index Management  
**And** I see a success message with the title of each indexer and the duration.

_Tests: `MassReindexTest::testValidIndexerIsReindexed`, `testMultipleIndexersAreReindexed`, `testInvalidIndexerIsValidAfterReindexing`, Playwright "reindexes a selected indexer with a POST request" and "reindexes multiple selected indexers"._

### when-row-action-is-used

**Given** I am logged in with access to Index Management and the Backend Reindexer  
**When** I click the "Reindex" link in the row of an indexer  
**Then** only that indexer is reindexed using a POST request with a form key  
**And** I see a success message for that indexer.

_Tests: `ListLayoutTest::testGridShowsReindexRowAction`, Playwright "reindexes a single indexer with the row action"._

### when-no-indexer-is-selected

**Given** I am on Index Management  
**When** I submit the mass action "Reindex Data" without selecting an indexer  
**Then** no request is sent  
**And** I am told that an item needs to be selected.

_Tests: Playwright "does not submit without a selected indexer"; server side `MassReindexTest::testInvalidIndexerIdsShowError`._

### when-indexer-is-already-running

**Given** an indexer is currently being reindexed  
**When** I reindex that indexer  
**Then** it is not reindexed again  
**And** I see a warning that it is already being reindexed.

_Tests: `MassReindexTest::testRunningIndexerIsNotReindexedAgain`, `testRunningIndexerIsSkippedWithoutCallingReindexAll`._

### when-reindexing-fails

**Given** an indexer throws an exception while reindexing  
**When** I reindex that indexer  
**Then** the exception is logged as critical  
**And** I see a generic error message without exception details.

_Tests: `MassReindexTest::testFailingReindexShowsGenericError`, `testFailingReindexIsLogged`._
