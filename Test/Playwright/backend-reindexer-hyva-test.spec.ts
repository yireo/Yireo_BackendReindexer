import {test, HYVA_THEME} from './lib/backend-reindexer';
import {defineBackendReindexerTests} from './lib/backend-reindexer-tests';

test.describe('Backend reindexer (Hyva)', function () {
    defineBackendReindexerTests(HYVA_THEME);
});
