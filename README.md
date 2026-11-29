# Yireo_ThemeByRoute

<!-- badges.specs.start -->
<div class="github-specs-badges">

![Magento version](https://img.shields.io/badge/Magento-2.4.6%20%7C%202.4.9-orange)
![PHP version](https://img.shields.io/badge/PHP-8.2%E2%80%938.5-777BB4)
![License](https://img.shields.io/badge/License-OSL--3.0-blue)
![Latest Version](https://img.shields.io/packagist/v/yireo/magento2-theme-by-route)

</div>
<!-- badges.specs.end -->


**Magento 2 module to allow a file `app/etc/theme-by-route.json` to determine which theme needs to be loaded for which route.**

## Installation
```bash
composer require yireo/magento2-theme-by-route
bin/magento module:enable Yireo_ThemeByRoute
```

## Configuration
Create a file `app/etc/theme-by-route.json` similar to the following:

```json
{
  "Loki/luma": [
    "cms/index/index"
  ]
}
```

Now, the `Loki/luma` theme is applied to the homepage (`cms/index/index`), while all other pages keep the theme that is configured for the store.

Each entry in the list of pages is matched against the current request in three ways:

- **Route name** (an entry without a slash, like `checkout` or `customer`): applies to all pages of that route.
- **Full action name** (like `cms/index/index` or `cms_index_index`): applies to a single controller action. Matching is case-insensitive.
- **URL path** (like `about-us` or `customer/account/login`): matched against the path of the URL, without the base URL, the store code and the query string.

If you want to control under which circumstances which theme is applied, there is an advanced syntax as well:


```json
[
  {
    "scope_type": "website",
    "scope_code": "base",
    "theme": "Loki/luma",
    "pages": [
      "cms/index/index"
    ]
  }
]
```

The `scope_type` is either `website`, `group` or `store`, and `scope_code` is the code of that website, store group or store view. All entries that match the current scope are combined. When multiple themes match the same request, the first theme in the file wins.

## Notes
- After changing `app/etc/theme-by-route.json` (or the **Enabled** setting under **Stores > Configuration > Advanced > System > Yireo ThemeByRoute**), flush the Full Page Cache: `bin/magento cache:clean full_page`.
- Design changes (scheduled designs) and user-agent design exceptions are applied after this module and therefore take precedence.
- Make sure that the static content of every theme in the file is deployed.

## Current status

<!-- badges.test.start -->
<div class="github-pipeline-badges">

![Static Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_ThemeByRoute/static-tests.yml?label=static-tests)
![Unit Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_ThemeByRoute/unit-tests.yml?label=unit-tests)
![Integration Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_ThemeByRoute/integration-tests.yml?label=integration-tests)
![Playwright](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_ThemeByRoute/playwright.yml?label=playwright)
![DI Compilation](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_ThemeByRoute/compile.yml?label=compile)

</div>
<!-- badges.test.end -->
