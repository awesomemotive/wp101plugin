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
$ npm run build
$ npm run zip
```

This creates `wp101.zip` with only the files listed under `files` in `package.json`. Its contents can be copied into the `trunk` directory of the plugin's Subversion repo.
