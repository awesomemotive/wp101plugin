# Contributing to the development of the WP101 Plugin

The WP101 Plugin is the client-facing end of [the WP101 Plugin SaaS](https://app.wp101plugin.com) and is used to present video training right within WordPress.

## Branching strategy

All new branches should be branched off of `develop`, which is the default branch for the repo. The `master` branch represents the latest stable release.

## Installing dependencies

After cloning the repository, development dependencies are installed via [npm](https://npmjs.com) and [Composer](https://getcomposer.org):

```sh
# Install JavaScript dependencies
$ npm install

# Install PHP dependencies
$ composer install
```

## Coding standards

This plugin uses [the WordPress coding standards](https://make.wordpress.org/core/handbook/best-practices/coding-standards/php/), which are enforced via [PHP_CodeSniffer](https://github.com/PHPCSStandards/PHP_CodeSniffer).

## Compiling assets

Assets are built with [@wordpress/scripts](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-scripts/). Sources live in `src/` and compile to `build/` (JS, CSS, RTL CSS and `*.asset.php` dependency files):

```sh
# One-off build.
$ npm run build

# Rebuild on change.
$ npm start

# Lint JavaScript and SCSS.
$ npm run lint:js
$ npm run lint:css
```

## Running tests

JavaScript tests use Vitest (via `wp-scripts test-unit-js`). `npm test` runs them, then builds and checks that every asset the PHP loads exists in `build/`:

```sh
$ npm test
```

PHP tests use [the WordPress core test suite](https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/), installed through Composer (`wp-phpunit/wp-phpunit` and `johnpbloch/wordpress-core`). They need an empty MySQL database. **Every table in it is dropped on each run**, so never point it at a real site:

```sh
$ export WP_TESTS_DB_NAME=wp101_tests WP_TESTS_DB_USER=root WP_TESTS_DB_PASSWORD=secret WP_TESTS_DB_HOST=127.0.0.1
$ composer test
```

All settings are optional and default to the values in `tests/wp-tests-config.php`.

When contributing code, please include appropriate tests!

## Building a release

```sh
$ bash bin/build-release.sh
```

This builds the assets and copies only the files listed under `files` in `package.json` into `dist/staging/wp101/`, then zips that folder to `dist/wp101-VERSION.zip`. The version comes from `WP101_VERSION` in `wp101.php`; pass one (`bash bin/build-release.sh 5.6.0`) to stamp a different version into the built copy only.

## Shipping to WordPress.org

Releases ship from GitHub Actions, never from a laptop. All three workflows below are started by hand from the **Actions** tab and read from `master`. They need two repository secrets, `SVN_USERNAME` and `SVN_PASSWORD`, for a WordPress.org account with commit access to the plugin.

1. Open a release PR into `develop` that bumps `Version` and `WP101_VERSION` in `wp101.php`, `Stable tag` (and `Tested up to`, if needed) in `readme.txt`, and adds the changelog to `readme.txt` and `CHANGELOG.md`. See #97 for an example.
2. Merge it, then merge `develop` into `master`. `master` needs an approving review.
3. Run **Ship to wp.org** with **Dry run** ticked and the new version, e.g. `5.6.0`. It checks `master` carries that version in all three places, builds the zip and runs the checks and Plugin Check, but tags and deploys nothing.
4. Run it again without **Dry run**. After the checks pass it tags `v5.6.0`, deploys to SVN `trunk` and `tags/5.6.0` (plus `plugin-repo-assets/`), and creates a GitHub release with the zip. A version with a suffix such as `5.6.0-beta.1` makes a GitHub prerelease only and skips WordPress.org; `Stable tag` stays at the last stable version. Leave the version empty to re-ship the latest stable tag.

The workflows never commit to `master`. If the version doesn't match, Ship stops and asks for a release PR.

The other two update the plugin page without shipping code:

- **Update wp.org readme** pushes `master`'s `readme.txt` to SVN `trunk`. Change it in a PR first, for example to bump "Tested up to" after a WordPress release.
- **Update wp.org assets** pushes `plugin-repo-assets/` (banners, icons, screenshots) to SVN `assets/`.

Every pull request into `develop` or `master` runs **Validate PR**: PHP 7.4 compatibility, PHPUnit on PHP 7.4 and 8.3, JS lint and tests, the build check and Plugin Check. It also comments with WordPress Playground links that install the plugin built from the branch.
