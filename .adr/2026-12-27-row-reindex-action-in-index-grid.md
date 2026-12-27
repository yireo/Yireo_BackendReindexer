# Add a per-row "Reindex" action to Index Management

- Date: 2026-12-27
- Status: Accepted

## Context
Reindexing a single indexer required selecting it and using the mass action. A direct link per row is quicker. A "Reindex all" button was considered and rejected, because it conflicts with the safeguard that limits the number of synchronous reindexes per request.

## Decision
A column "Action" is added to the indexer grid in `view/adminhtml/layout/indexer_indexer_list_grid.xml`, rendered by `Yireo\BackendReindexer\Block\Adminhtml\Grid\Column\Renderer\Reindex`. The link submits a POST with the form key and one `indexer_ids[]` to `reindexer/indexer/massReindex`, so the existing validation, ACL checks and limit apply unchanged. The column block uses the layout attribute `aclResource="Yireo_BackendReindexer::reindex"`, so it is not rendered without that resource. The click handler is registered through `SecureHtmlRenderer`, which keeps it compatible with the Content Security Policy.

## Consequences
- Backward compatibility: none broken; one extra grid column is shown to authorized administrators.
- Templates and layout: `indexer_indexer_list_grid.xml` references `adminhtml.indexer.grid.columnSet` and adds the block `adminhtml.indexer.grid.columnSet.yireo_reindex`.
- Behavior: no "Reindex all" action exists by design.
