import {
    test,
    expect,
    configure,
    adminPath,
    gotoIndexManagement,
    getMassActionSelect,
    getIndexerRow,
    selectIndexers,
    selectAllIndexers,
    submitMassAction,
    expectMessage,
    GRID_PATH,
    MASS_REINDEX_PATH,
    MAX_INDEXERS,
    REINDEX_OPTION,
    RESTRICTED_ADMIN,
} from './backend-reindexer';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineBackendReindexerTests(theme: string) {
    test.beforeEach(async function ({page}) {
        await configure(page, theme);
    });

    test('offers the "Reindex Data" mass action in Index Management', async function ({page}) {
        await gotoIndexManagement(page);

        await expect(getMassActionSelect(page).locator('option', {hasText: REINDEX_OPTION})).toHaveCount(1);
    });

    test('reindexes a selected indexer with a POST request', async function ({page}) {
        await gotoIndexManagement(page);
        await selectIndexers(page, ['design_config_grid']);

        const request = page.waitForRequest(request => request.url().includes(MASS_REINDEX_PATH));
        await submitMassAction(page);

        expect((await request).method()).toBe('POST');
        expect((await request).postData()).toContain('form_key=');
        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        await expectMessage(page, 'success', /^Design Config Grid was reindexed in [0-9.]+ seconds$/);
        await expect(getIndexerRow(page, 'design_config_grid')).toContainText('Ready');
    });

    test('reindexes multiple selected indexers', async function ({page}) {
        await gotoIndexManagement(page);
        await selectIndexers(page, ['design_config_grid', 'customer_grid']);
        await submitMassAction(page);

        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        await expect(page.locator('.message-success').filter({hasText: /was reindexed in/})).toHaveCount(2);
        await expect(page.locator('.message-error')).toHaveCount(0);
    });

    test('reindexes a single indexer with the row action', async function ({page}) {
        await gotoIndexManagement(page);

        const request = page.waitForRequest(request => request.url().includes(MASS_REINDEX_PATH));
        await getIndexerRow(page, 'design_config_grid').getByRole('link', {name: 'Reindex', exact: true}).click();

        expect((await request).method()).toBe('POST');
        expect((await request).postData()).toContain('form_key=');
        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        await expectMessage(page, 'success', /^Design Config Grid was reindexed in [0-9.]+ seconds$/);
        await expect(page.locator('.message-success').filter({hasText: /was reindexed in/})).toHaveCount(1);
    });

    test('hides the row action without the ACL resource', async function ({page}) {
        await gotoIndexManagement(page, RESTRICTED_ADMIN);

        await expect(getIndexerRow(page, 'design_config_grid').getByRole('link', {name: 'Reindex', exact: true})).toHaveCount(0);
    });

    test('does not submit without a selected indexer', async function ({page}) {
        await gotoIndexManagement(page);

        let submitted = false;
        page.on('request', request => {
            if (request.url().includes(MASS_REINDEX_PATH)) {
                submitted = true;
            }
        });

        await submitMassAction(page);

        await expect(page.getByText('An item needs to be selected. Select and try again.')).toBeVisible();
        expect(submitted, 'The mass action was submitted without a selection').toBeFalsy();
    });

    test(`refuses to reindex more than ${MAX_INDEXERS} indexers at once`, async function ({page}) {
        await gotoIndexManagement(page);
        await selectAllIndexers(page);
        await submitMassAction(page);

        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        await expectMessage(page, 'error', `Please select at most ${MAX_INDEXERS} indexers at once.`);
        await expect(page.locator('.message-success').filter({hasText: /was reindexed in/})).toHaveCount(0);
    });

    test('hides the mass action and denies access without the ACL resource', async function ({page}) {
        await gotoIndexManagement(page, RESTRICTED_ADMIN);

        await expect(getMassActionSelect(page).locator('option', {hasText: REINDEX_OPTION})).toHaveCount(0);
        await expect(getMassActionSelect(page).locator('option', {hasText: 'Invalidate index'})).toHaveCount(1);

        const formKey = await page.evaluate(() => (window as any).FORM_KEY as string);
        const response = await page.request.post(`/${adminPath()}/${MASS_REINDEX_PATH}/`, {
            form: {form_key: formKey, 'indexer_ids[]': 'design_config_grid'},
        });

        expect(response.status()).toBe(403);
        expect(await response.text()).not.toContain('was reindexed in');
    });

    test('does not expose the mass action on the storefront', async function ({page}) {
        const response = await page.request.post('/' + MASS_REINDEX_PATH, {
            form: {'indexer_ids[]': 'design_config_grid'},
        });
        expect(response.status()).toBe(404);

        const homepage = await page.goto('/');
        expect(homepage?.status()).toBe(200);
    });
}
