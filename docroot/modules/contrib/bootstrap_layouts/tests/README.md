# Functional tests

A [webship-js](https://www.npmjs.com/package/webship-js) suite (Playwright and
Cucumber) with the
[Drupal core steps](https://www.npmjs.com/package/@webship-js/drupal-core-steps).
It installs the module on plain Drupal core and proves that its layouts are
offered and render in Layout Builder, and that it uninstalls.

## Run it on a local site

1. A Drupal 11 site with the module in it, and the fixtures recipe applied:
   `drush recipe modules/contrib/bootstrap_layouts/tests/recipes/bootstrap_layouts_test`.
2. An administrator `webmaster` with the password `dD.123123ddd`, or set
   `LOGIN_USER` and `LOGIN_PASS`.
3. From the module folder, with Node 24 and Yarn 4:

   ```bash
   yarn install
   LAUNCH_URL=https://your-site.ddev.site yarn test
   ```

`04-01-01-uninstall.feature` uninstalls the module, so run it last, or on its
own copy of the site, as CI does.

## Layout

- `features/drupal/`: the features, numbered in the order a site is built.
- `recipes/bootstrap_layouts_test/`: Article with Layout Builder and
  per-item overrides, and the module.
