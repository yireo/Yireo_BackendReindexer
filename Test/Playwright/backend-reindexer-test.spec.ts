import {test, LUMA_THEME} from './lib/backend-reindexer';
import {defineBackendReindexerTests} from './lib/backend-reindexer-tests';

test.describe('Backend reindexer (Luma)', function () {
    defineBackendReindexerTests(LUMA_THEME);
});
