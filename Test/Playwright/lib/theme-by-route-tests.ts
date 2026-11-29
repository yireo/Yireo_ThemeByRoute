import {test, configure, requireTheme, writeThemeMap, removeThemeMap, expectThemeOnPage} from './theme-by-route';

/**
 * Scenarios shared by the Luma and Hyva spec files: The store runs `baseTheme`, the module switches to `mappedTheme`
 */
export function defineThemeByRouteTests(baseTheme: string, mappedTheme: string) {
    test.beforeEach(async function ({page}) {
        await requireTheme(page, mappedTheme);
        await configure(page, baseTheme);
    });

    test.afterEach(function () {
        removeThemeMap();
    });

    test('keeps the store theme without a theme map', async function ({page}) {
        removeThemeMap();

        await expectThemeOnPage(page, '/', baseTheme);
    });

    test('applies the theme to the homepage by full action name', async function ({page}) {
        writeThemeMap({[mappedTheme]: ['cms/index/index']});

        await expectThemeOnPage(page, '/', mappedTheme);
        await expectThemeOnPage(page, '/customer/account/login/', baseTheme);
    });

    test('applies the theme to all pages of a route name', async function ({page}) {
        writeThemeMap({[mappedTheme]: ['customer']});

        await expectThemeOnPage(page, '/customer/account/login/', mappedTheme);
        await expectThemeOnPage(page, '/customer/account/create/', mappedTheme);
        await expectThemeOnPage(page, '/', baseTheme);
    });

    test('applies the theme to a URL path', async function ({page}) {
        writeThemeMap({[mappedTheme]: ['customer/account/create']});

        await expectThemeOnPage(page, '/customer/account/create/', mappedTheme);
        await expectThemeOnPage(page, '/customer/account/login/', baseTheme);
    });

    test('applies the theme for the matching store with the advanced syntax', async function ({page}) {
        writeThemeMap([
            {scope_type: 'store', scope_code: 'default', theme: mappedTheme, pages: ['cms/index/index']},
        ]);

        await expectThemeOnPage(page, '/', mappedTheme);
    });

    test('ignores advanced entries of other scopes', async function ({page}) {
        writeThemeMap([
            {scope_type: 'website', scope_code: 'not_existing', theme: mappedTheme, pages: ['cms/index/index']},
        ]);

        await expectThemeOnPage(page, '/', baseTheme);
    });

    test('combines all advanced entries of the current scope', async function ({page}) {
        writeThemeMap([
            {scope_type: 'website', scope_code: 'base', theme: mappedTheme, pages: ['cms/index/index']},
            {scope_type: 'store', scope_code: 'default', theme: mappedTheme, pages: ['customer/account/create']},
            {scope_type: 'store', scope_code: 'default', theme: baseTheme, pages: ['customer/account/login']},
        ]);

        await expectThemeOnPage(page, '/', mappedTheme);
        await expectThemeOnPage(page, '/customer/account/create/', mappedTheme);
        await expectThemeOnPage(page, '/customer/account/login/', baseTheme);
    });

    test('does nothing when disabled', async function ({page}) {
        await configure(page, baseTheme, {'system/yireo_themebyroute/enabled': 0});
        writeThemeMap({[mappedTheme]: ['cms/index/index', 'customer']});

        await expectThemeOnPage(page, '/', baseTheme);
        await expectThemeOnPage(page, '/customer/account/login/', baseTheme);
    });

    test('keeps the store theme with an invalid theme map', async function ({page}) {
        writeThemeMap('{invalid');

        await expectThemeOnPage(page, '/', baseTheme);
    });
}
