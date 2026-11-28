import {test, expect, Page} from '@playwright/test';

export {test, expect};

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const GRID_PATH = 'indexer/indexer/list';
export const MASS_REINDEX_PATH = 'reindexer/indexer/massReindex';
export const REINDEX_OPTION = 'Reindex Data';
export const MAX_INDEXERS = 5;

export type AdminUser = {
    username: string;
    password: string;
    email: string;
    firstname: string;
    lastname: string;
    resources: string[];
};

const baseResources = [
    'Magento_Backend::admin',
    'Magento_Backend::system',
    'Magento_Backend::tools',
    'Magento_Indexer::index',
];

const password = (): string => process.env.BACKENDREINDEXER_ADMIN_PASSWORD || 'P@ssw0rd1234x';

export const REINDEX_ADMIN: AdminUser = {
    username: 'backendreindexer_admin',
    password: password(),
    email: 'backendreindexer_admin@example.com',
    firstname: 'Backend',
    lastname: 'Reindexer',
    resources: [...baseResources, 'Yireo_BackendReindexer::reindex'],
};

export const RESTRICTED_ADMIN: AdminUser = {
    username: 'backendreindexer_restricted',
    password: password(),
    email: 'backendreindexer_restricted@example.com',
    firstname: 'Restricted',
    lastname: 'Reindexer',
    resources: baseResources,
};

export const adminPath = (): string => (process.env.ADMIN_PATH ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

/**
 * Activate the theme and create the admin users; tests are skipped when the theme is not installed
 */
export async function configure(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + process.env.TEST_TOKEN, {
        form: {
            config: JSON.stringify({
                theme,
                adminUser: [REINDEX_ADMIN, RESTRICTED_ADMIN],
                config: {
                    'admin/security/use_form_key': 0,
                    'admin/captcha/enable': 0,
                },
            }),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);

    const adminUserErrors = (data.result?.adminUser ?? []).flatMap((result: any) => result.errors ?? []);
    expect(adminUserErrors, 'Configure admin user errors').toEqual([]);
}

export async function loginAsAdmin(page: Page, user: AdminUser) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(user.username);
    await page.locator('#login').fill(user.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), 'Admin login failed').toHaveCount(0);
}

/**
 * Open System > Index Management via the admin menu, so that this works with secret keys in URLs as well
 */
export async function gotoIndexManagement(page: Page, user: AdminUser = REINDEX_ADMIN) {
    await loginAsAdmin(page, user);

    const menuLink = page.locator(`a[href*="${GRID_PATH}"]`).first();
    await expect(menuLink, 'Menu item "Index Management" not found').toBeAttached();
    await page.goto((await menuLink.getAttribute('href'))!);
    await expect(getMassActionSelect(page)).toBeVisible();
}

export const getMassActionSelect = (page: Page) => page.locator('select[id$="_massaction-select"]');

export const getIndexerCheckbox = (page: Page, indexerId: string) =>
    page.locator(`input[name="indexer_ids"][value="${indexerId}"]`);

export const getIndexerRow = (page: Page, indexerId: string) =>
    page.locator('tr').filter({has: getIndexerCheckbox(page, indexerId)});

export async function selectIndexers(page: Page, indexerIds: string[]) {
    for (const indexerId of indexerIds) {
        await getIndexerCheckbox(page, indexerId).check();
    }
}

export async function selectAllIndexers(page: Page) {
    await page.locator('select[id$="_massaction-mass-select"]').selectOption('selectAll');
}

export async function submitMassAction(page: Page, label: string = REINDEX_OPTION) {
    await getMassActionSelect(page).selectOption({label});
    await page.locator('[id$="_massaction-form"]').getByRole('button', {name: 'Submit'}).click();
}

export async function expectMessage(page: Page, type: 'success' | 'error' | 'warning', text: string | RegExp) {
    await expect(page.locator(`.message-${type}`).filter({hasText: text}).first()).toBeVisible();
}
