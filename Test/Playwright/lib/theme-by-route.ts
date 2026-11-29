import {test, expect, Page} from '@playwright/test';
import {spawnSync} from 'child_process';
import {existsSync, rmSync, writeFileSync} from 'node:fs';

export {test, expect};

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

const THEME_MAP_FILE = 'app/etc/theme-by-route.json';

const env = (name: string): string => (process.env[name] ?? '').trim();

const magentoRoot = (): string => env('MAGENTO_ROOT') || '/tmp/magento';

/**
 * Configure the store via the Loki_FunctionalTests endpoint
 *
 * The endpoint resets the theme to Magento/luma whenever `theme` is missing, so the theme is passed with every call
 */
export async function configure(page: Page, theme: string, config: Record<string, any> = {}) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + env('TEST_TOKEN'), {
        form: {config: JSON.stringify({theme, config: {'system/yireo_themebyroute/enabled': 1, ...config}})},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

/**
 * Skip the test when a theme is not installed, by configuring it once
 */
export async function requireTheme(page: Page, theme: string) {
    await configure(page, theme);
}

/**
 * Run a command in the Magento root: Through `docker exec` when PHP lives in another container (PHP_CONTAINER,
 * GitHub Actions), otherwise directly (Hersir, where the Playwright container shares the Magento volume)
 */
function runInMagento(command: string, args: string[], input?: string): string {
    const phpContainer = env('PHP_CONTAINER');
    const result = phpContainer
        ? spawnSync('docker', ['exec', '-i', '-u', 'root', '-w', magentoRoot(), phpContainer, command, ...args], {encoding: 'utf8', input})
        : spawnSync(command, args, {encoding: 'utf8', cwd: magentoRoot(), input});

    if (result.error) {
        throw result.error;
    }

    const output = (result.stdout ?? '') + (result.stderr ?? '');
    expect(result.status, `${command} ${args.join(' ')}: ${output}`).toBe(0);

    return output;
}

function cleanPageCache() {
    runInMagento('php', ['-d', 'memory_limit=-1', 'bin/magento', 'cache:clean', 'full_page', '--no-ansi']);
}

/**
 * Write app/etc/theme-by-route.json (an object or array is JSON encoded, a string is written as-is)
 */
export function writeThemeMap(data: object | string) {
    const content = typeof data === 'string' ? data : JSON.stringify(data);
    if (env('PHP_CONTAINER')) {
        runInMagento('sh', ['-c', `cat > ${THEME_MAP_FILE}`], content);
    } else {
        writeFileSync(magentoRoot() + '/' + THEME_MAP_FILE, content);
    }

    cleanPageCache();
}

export function removeThemeMap() {
    if (env('PHP_CONTAINER')) {
        runInMagento('rm', ['-f', THEME_MAP_FILE]);
    } else if (existsSync(magentoRoot() + '/' + THEME_MAP_FILE)) {
        rmSync(magentoRoot() + '/' + THEME_MAP_FILE);
    }

    cleanPageCache();
}

/**
 * Open a page and assert which theme rendered it, by its static assets and its JavaScript bootstrap
 */
export async function expectThemeOnPage(page: Page, path: string, theme: string) {
    const response = await page.goto(path);
    expect(response?.status(), `HTTP status of ${path}`).toBeLessThan(400);

    const assets = page.locator(`link[rel="stylesheet"][href*="/frontend/${theme}/"], script[src*="/frontend/${theme}/"]`);
    expect(await assets.count(), `Static assets of theme ${theme} on ${path}`).toBeGreaterThan(0);

    for (const otherTheme of [HYVA_THEME, LUMA_THEME].filter(code => code !== theme)) {
        const otherAssets = page.locator(`link[rel="stylesheet"][href*="/frontend/${otherTheme}/"]`);
        expect(await otherAssets.count(), `Static assets of theme ${otherTheme} on ${path}`).toBe(0);
    }

    const isHyva = await page.evaluate(() => typeof (window as any).hyva === 'object');
    expect(isHyva, `Hyva frontend on ${path}`).toBe(theme === HYVA_THEME);
}
