# GEO my WP development tools

## Requirements and installation

Install the locked PHP code-quality dependencies separately from the plugin's
runtime dependencies. Use Composer and a PHP version supported by
[tools/composer.json](composer.json) and its lockfile.

From the plugin root, run:

```sh
composer --working-dir=tools install
```

## Coding standards and compatibility

```sh
composer --working-dir=tools phpcs
composer --working-dir=tools phpcompat
```

[phpcs.xml.dist](phpcs.xml.dist) defines the WordPress coding checks. The
[root ruleset](../phpcs.xml.dist) forwards to it.
[phpcompat.xml.dist](phpcompat.xml.dist) checks compatibility with PHP 7.4 and later.
The rulesets define the maintained source directories and exclude bundled
third-party libraries and dependency directories.

Review findings in their source context. A compatibility check does not replace
running the plugin on the supported PHP and WordPress versions. Apply formatting
only to the files being worked on and review the resulting diff; avoid an
unreviewed whole-plugin PHPCBF pass.

## Settings regression check

When tools/places-api-setting.test.php is present in the checkout, run it with
PHP 7.4 and PHP 8.3:

```sh
php tools/places-api-setting.test.php
```

The script checks settings defaults, activation, checkbox validation and saving
with isolated option storage. Coverage includes fresh and upgraded installations,
repeated initialization, checked/unchecked values, malformed storage and
preservation of unrelated settings. It does not load or write a WordPress site.

## Autocomplete asset build

From the plugin root, install the locked Node dependencies and run the build.

```sh
npm ci
npm run build
```

On the 4.x maintenance branch, `npm run build` runs `npm run build:autocomplete`.
Both commands build the autocomplete JavaScript and CSS and minify the core
and Location Form scripts that call autocomplete. They leave all other assets
untouched. Review generated changes before committing.

## Editor integration

The shared [.vscode configuration](../.vscode/) uses the local PHP checking
binaries for diagnostics on save. Automatic fixing is disabled. Personal editor
state and machine-specific configuration should remain outside Git.

## Runtime and distribution

Use the tools manifest and lockfile for PHP code-quality dependencies. The root
Composer files describe runtime dependencies. Installing or updating development
tools must not implicitly update runtime dependencies.

Development tooling, its documentation and tools/vendor/ are excluded from
installable plugin packages. End users do not need these dependencies to run
GEO my WP. Build and verify release packages through the project's packaging process.
