import {test, HYVA_THEME, LUMA_THEME} from '@yireo-themebyroute/theme-by-route';
import {defineThemeByRouteTests} from '@yireo-themebyroute/theme-by-route-tests';

test.describe('Theme by route (Luma)', function () {
    defineThemeByRouteTests(HYVA_THEME, LUMA_THEME);
});
