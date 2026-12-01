# PHP Quality Tools

[![CI](https://github.com/nowo-tech/PhpQualityTools/actions/workflows/ci.yml/badge.svg)](https://github.com/nowo-tech/PhpQualityTools/actions/workflows/ci.yml) [![Packagist Version](https://img.shields.io/packagist/v/nowo-tech/php-quality-tools.svg?style=flat)](https://packagist.org/packages/nowo-tech/php-quality-tools) [![Packagist Downloads](https://img.shields.io/packagist/dt/nowo-tech/php-quality-tools.svg)](https://packagist.org/packages/nowo-tech/php-quality-tools) [![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE) [![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php)](https://php.net) [![Symfony](https://img.shields.io/badge/Symfony-6.0%2B%20%7C%207.4%2B%20%7C%208.0%20%7C%208.1%2B-000000?logo=symfony)](https://symfony.com) [![GitHub stars](https://img.shields.io/github/stars/nowo-tech/PhpQualityTools.svg?style=social&label=Star)](https://github.com/nowo-tech/PhpQualityTools) [![Coverage](https://img.shields.io/badge/Coverage-100%25-brightgreen)](#tests-and-coverage)

> ⭐ **Found this useful?** Give it a star on GitHub! It helps us maintain and improve the project.

Pre-configured quality tools for PHP projects. Includes ready-to-use configurations for:
- **Rector** - Automated code refactoring
- **PHP-CS-Fixer** - Code style fixing (PSR-12 + Symfony)
- **Twig-CS-Fixer** - Twig template style fixing

Plus opt-in CI gates (since 1.2.0): `vendor/bin/check-coverage-threshold`, `vendor/bin/check-module-boundaries`
and a PHPUnit `QueryBudgetTrait` (SQL query budgets / N+1 scaling checks), and a deploy guard (since 1.3.0):
`vendor/bin/assert-latest-tag` (only the highest semver tag deploys), and ParaTest isolation helpers (since 1.5.0):
the `pid_path` Symfony env var processor and `vendor/bin/clean-stale-pid-paths`, and front-end / docs gates (since 1.6.0):
`vendor/bin/check-no-inline-svg`, `vendor/bin/check-asset-budgets` (Vite), `vendor/bin/check-doc-links` and a
`php-worker-reset` Makefile snippet, and quiet-run helpers (since 1.8.0): `vendor/bin/quiet-run` (full output in a
log, a short summary on screen), `vendor/bin/junit-failures` and `vendor/bin/changed-tests`, and test hygiene gates
(since 1.11.0): `vendor/bin/check-coverage-annotations` and `vendor/bin/check-wallclock-fixtures`.

![FrankenPHP Friendly Worker Mode](docs/images/frankenphp-friendly.png)

This bundle is **FrankenPHP worker mode friendly**.

## Table of contents

- [Features](#features)
- [Installation](#installation)
  - [Automatic Dependency Installation](#automatic-dependency-installation)
  - [Manual Installation](#manual-installation)
- [Quick Start](#quick-start)
  - [Rector](#rector)
  - [PHP-CS-Fixer](#php-cs-fixer)
  - [Template Formatters](#template-formatters)
- [Automatic Framework Detection](#automatic-framework-detection)
- [Compatibility](#compatibility)
  - [PHP Versions](#php-versions)
  - [Symfony Versions](#symfony-versions)
  - [Laravel Versions](#laravel-versions)
- [Composer Scripts](#composer-scripts)
  - [Manual Scripts (Optional)](#manual-scripts-optional)
  - [Using the Scripts](#using-the-scripts)
- [Gate Scripts and Query Budgets](#gate-scripts-and-query-budgets)
- [Customization](#customization)
  - [Rector Customization](#rector-customization)
  - [PHP-CS-Fixer Customization](#php-cs-fixer-customization)
  - [Twig-CS-Fixer Customization](#twig-cs-fixer-customization)
- [Required Dependencies](#required-dependencies)
  - [Automatic Installation (Recommended)](#automatic-installation-recommended)
  - [Manual Installation](#manual-installation-1)
- [Makefile Integration](#makefile-integration)
- [CI Integration](#ci-integration)
  - [GitHub Actions](#github-actions)
- [Updating](#updating)
- [Template Engines by Framework](#template-engines-by-framework)
  - [Supported Template Formatters](#supported-template-formatters)
  - [Template Engines Without Dedicated Formatters](#template-engines-without-dedicated-formatters)
  - [Future Template Formatter Support](#future-template-formatter-support)
- [Custom Rules](#custom-rules)
  - [Included Custom Rules](#included-custom-rules)
- [Upgrade Guide](#upgrade-guide)
- [Development](#development)
  - [Using Docker (Recommended)](#using-docker-recommended)
  - [Without Docker](#without-docker)
- [Documentation](#documentation)
  - [Additional documentation](#additional-documentation)
- [Tests and coverage](#tests-and-coverage)
- [License](#license)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [Author](#author)

## Features

- ✅ **Automatic framework detection** during installation
- ✅ **Automatic dependency installation** (Rector, PHP-CS-Fixer, etc.)
- ✅ Framework-specific configurations (Symfony, Laravel)
- ✅ Customizable without losing base settings
- ✅ Files are **NEVER overwritten** after first install
- ✅ Separate `*.custom.php` files for project-specific settings
- ✅ PHP 8.2+ support
- ✅ PSR-12 and Symfony coding standards
- ✅ Gate scripts: Clover coverage threshold (statements + lines) and module boundaries (YAML map of modules and forbidden / allowed import edges)
- ✅ Release guard: `assert-latest-tag` refuses to deploy a tag that is not the highest semver release (no rollback when an old tag is pushed), with a `$GITHUB_OUTPUT` mode
- ✅ `Testing\QueryBudgetTrait`: `assertQueryBudget()` / `assertScalesWith()` on top of a Doctrine DBAL 4 counting middleware
- ✅ Parallel PHPUnit (ParaTest) isolation: `pid_path` env var processor (one path per test process) and `clean-stale-pid-paths` (removes the paths of dead processes)
- ✅ Since 1.7.0: `Testing\RouteQueryScalingTrait` (route query budgets / N+1 scaling through the profiler's `db` collector), `Testing\MissingTranslationsTrait` (profiler missing translations with an allowlist), and `check-no-agent-coauthor` / `strip-agent-coauthor` / `install-git-hooks` + `git-hygiene.mk` (no AI agent co-author trailers; POSIX sh)
- ✅ Since 1.8.0: `quiet-run` (a command's full output in a log, `OK` / `FAIL` summary with failed make targets, failed PHPUnit tests and the lines before the first error; real exit code), `junit-failures` (only the failed tests of a JUnit log) and `changed-tests` (test files covering the changes since the last tag)
- ✅ Since 1.9.0: developer tooling for long gates on shared machines — `heavy-lock` (machine-wide FIFO heavy-job lock with a load threshold), `memory-guard` (stops a suite before memory runs out; since 1.16.0 with `proc-kill`, a portable `/proc`-scan kill for images without procps), `release-phase` (one log and an `OK` / `FAIL` summary line per gate phase), `check-changed-src-tested`, `coverage-gaps` (uncovered lines of a Clover / LCOV report) and `slowest-tests`, plus the `heavy.mk`, `quiet.mk` and `release-phases.mk` Makefile snippets
- ✅ Since 1.10.0: `heavy-lock` hands out up to `DOCKER_HEAVY_SLOTS` (4) slots, one job per group (the git repository, so two jobs of one project never share its test database), gated by load (`DOCKER_HEAVY_MAXLOAD`, 10) and free memory (`DOCKER_HEAVY_MIN_MEM_MB`, 6144); see [`heavy-lock`](docs/USAGE.md#heavy-lock)
- ✅ Since 1.13.0: `coverage-resume` — after a coverage run, rerun only the tests a small change can affect (tests-only fixes and small `src/` fixes inside function bodies) and merge them into the kept run with PHPUnit's per-test coverage; stale lines dropped, guarded fallbacks to the full suite, `coverage-resume.mk` for release gates; see [`coverage-resume`](docs/USAGE.md#coverage-resume-since-1130)
- ✅ Front-end and docs gates: no inline SVG in templates / scripts, per-entry Vite JS / CSS size budgets (raw and gzip), broken relative Markdown links and images (optionally GitHub heading anchors), and a Docker Compose `php-worker-reset` Makefile snippet

## Installation

```bash
composer require --dev nowo-tech/php-quality-tools
```

### Automatic Dependency Installation

During installation, the plugin will:

1. ✅ **Detect your framework** automatically
2. ✅ **Install configuration files** for your framework
3. ✅ **Check for template engine dependencies** (e.g., Twig for Twig-CS-Fixer)
4. ✅ **Install template formatter configs only if dependencies are present**
5. ✅ **Check for suggested dependencies** (Rector, PHP-CS-Fixer, etc.)
6. ✅ **Ask if you want to install them** (in interactive mode)

**Example output:**

```
php-quality-tools: Detected framework: symfony
php-quality-tools: Installing .rector.php
php-quality-tools: Installing .rector.custom.php
php-quality-tools: Installing .php-cs-fixer.php
php-quality-tools: Installing .php-cs-fixer.custom.php
php-quality-tools: Installing .twig-cs-fixer.php
php-quality-tools: Installing .twig-cs-fixer.custom.php
php-quality-tools: Installed 6 file(s) for symfony
```

**Note**: If Twig is not installed, you'll see:
```
php-quality-tools: Twig not detected, skipping Twig-CS-Fixer configuration
```

Then you may see:
```
php-quality-tools: Missing suggested dependencies detected:
 - rector/rector: Rector for automated code refactoring
 - rector/rector-symfony: Rector rules for Symfony (only for Rector 1.x)
 - rector/rector-doctrine: Rector rules for Doctrine (only for Rector 1.x)
 - rector/rector-phpunit: Rector rules for PHPUnit (only for Rector 1.x)
 - friendsofphp/php-cs-fixer: PHP-CS-Fixer for code style fixing
 - vincentlanglet/twig-cs-fixer: Twig-CS-Fixer for Twig template style fixing

Would you like to install these dependencies now? (yes/no) [yes]: yes

php-quality-tools: Installing dependencies...
php-quality-tools: Dependencies installed successfully!
```

**Note**: The optional packages (`rector-symfony`, `rector-doctrine`, `rector-phpunit`) are only suggested when Rector **1.x** is installed. Rector 2.x bundles the Symfony, Doctrine and PHPUnit rule sets, so they are skipped when Rector 2.x is installed **and** when Rector is not installed yet (a fresh `composer require rector/rector` gets 2.x).

If you choose **yes**, dependencies will be installed automatically. If **no**, you can install them manually later.

### Manual Installation

If you prefer to install dependencies manually or in non-interactive mode:

**Note**: The plugin automatically detects your Rector version:
- **For Rector 1.x**: Optional packages are suggested with constraints that target Rector 1.x
- **For Rector 2.x or no Rector yet**: Optional packages are skipped (Rector 2.x already bundles those rules)

```bash
# For Symfony projects (Rector 1.x)
composer require --dev rector/rector rector/rector-symfony:^1.0 rector/rector-doctrine:^0.16 rector/rector-phpunit:^1.0 friendsofphp/php-cs-fixer vincentlanglet/twig-cs-fixer

# For Symfony projects (Rector 2.x — Symfony/Doctrine/PHPUnit rules are bundled in rector/rector)
composer require --dev rector/rector friendsofphp/php-cs-fixer vincentlanglet/twig-cs-fixer

# For Laravel projects
composer require --dev rector/rector driftingly/rector-laravel friendsofphp/php-cs-fixer

# For generic PHP projects
composer require --dev rector/rector friendsofphp/php-cs-fixer vincentlanglet/twig-cs-fixer
```

After installation, the following files are created in your project root:

| File | Purpose | Overwritten on update? |
|------|---------|------------------------|
| `.rector.php` | Rector main config | ❌ Never |
| `.rector.custom.php` | Your customizations | ❌ Never |
| `.php-cs-fixer.php` | PHP-CS-Fixer main config | ❌ Never |
| `.php-cs-fixer.custom.php` | Your customizations | ❌ Never |
| `.twig-cs-fixer.php` | Twig-CS-Fixer main config (if `twig/twig` installed) | ❌ Never |
| `.twig-cs-fixer.custom.php` | Your customizations (if `twig/twig` installed) | ❌ Never |

**Template Engine Support:**

- **Twig**: Configuration installed automatically if `twig/twig` is detected (works with Symfony, Laravel, Yii, CakePHP, Laminas, Slim, Generic)
- **Blade (Laravel)**: Formatted via PHP-CS-Fixer (`.blade.php` files included automatically)
- **PHP Native Views** (Yii, CakePHP, CodeIgniter): Can be partially formatted with PHP-CS-Fixer, but template-specific syntax may need manual review
- **Smarty** (Laminas): No dedicated formatter available yet
- **CakePHP Templates (.ctp)**: No dedicated formatter available yet

## Quick Start
### Rector

```bash
# Preview changes
./vendor/bin/rector process --dry-run

# Apply changes
./vendor/bin/rector process
```

### PHP-CS-Fixer

```bash
# Preview changes
./vendor/bin/php-cs-fixer fix --dry-run --diff

# Apply changes
./vendor/bin/php-cs-fixer fix
```

### Template Formatters

#### Twig-CS-Fixer (All frameworks with Twig)

**Note**: Twig-CS-Fixer configuration is automatically installed if `twig/twig` is detected in your project dependencies, regardless of framework.

**Supported frameworks**: Symfony (default), Laravel (optional), Yii (optional), CakePHP (optional), Laminas (optional), Slim (optional), Generic

```bash
# Check for issues
./vendor/bin/twig-cs-fixer lint templates/

# Fix issues
./vendor/bin/twig-cs-fixer lint --fix templates/
```

#### Blade Templates (Laravel)

Laravel Blade templates (`.blade.php` files) are PHP files with special syntax and can be formatted using PHP-CS-Fixer. The Laravel configuration includes `.blade.php` files automatically.

```bash
# Format Blade templates (included in PHP-CS-Fixer)
./vendor/bin/php-cs-fixer fix resources/views --dry-run --diff
./vendor/bin/php-cs-fixer fix resources/views
```

**Note**: Some Blade-specific directives (like `@if`, `@foreach`, etc.) may need manual review after formatting, as PHP-CS-Fixer treats them as PHP code.

## Automatic Framework Detection

The package **automatically detects** your framework and installs the appropriate configuration:

| Framework | Detection | Rector | PHP-CS-Fixer | Template Engine | Template Formatter |
|-----------|-----------|--------|--------------|----------------|-------------------|
| **Symfony** | `symfony/framework-bundle` | ✅ Symfony-specific | ✅ | Twig (default) | ✅ Twig-CS-Fixer (if `twig/twig` installed) |
| **Laravel** | `laravel/framework` | ✅ Laravel-specific | ✅ (includes Blade) | Blade (default), Twig (optional) | ✅ PHP-CS-Fixer for Blade |
| **Yii** | `yiisoft/yii2` | ✅ Generic | ✅ | PHP native views, Twig (optional) | ✅ Twig-CS-Fixer (if `twig/twig` installed) |
| **CakePHP** | `cakephp/cakephp` | ✅ Generic | ✅ | PHP native (.ctp files), Twig (optional) | ✅ Twig-CS-Fixer (if `twig/twig` installed) |
| **Laminas** | `laminas/laminas-mvc` | ✅ Generic | ✅ | PHP native, Twig (optional), Smarty (optional) | ✅ Twig-CS-Fixer (if `twig/twig` installed) |
| **CodeIgniter** | `codeigniter4/framework` | ✅ Generic | ✅ | PHP native views | ❌ No formatter available |
| **Slim** | `slim/slim` | ✅ Generic | ✅ | PHP native, Twig (optional) | ✅ Twig-CS-Fixer (if `twig/twig` installed) |
| **Other** | - | ✅ Generic | ✅ | Varies (Twig, PHP native, etc.) | ✅ Twig-CS-Fixer (if `twig/twig` installed) |

**Note**: Template formatter configurations are only installed if the corresponding template engine is detected in your dependencies. For example, Twig-CS-Fixer config is only installed if `twig/twig` is present in your `composer.json`.

## Compatibility

| Version | PHP | Symfony | Laravel | Composer |
|---------|-----|---------|---------|----------|
| **1.0.x** (1.0.0 – 1.0.13) | >= 8.1 | 6.0 - 8.1 | 9.0 - 11.0 | >= 2.0 |

### PHP Versions

- **PHP 8.1**: ✅ Fully supported
- **PHP 8.2**: ✅ Fully supported
- **PHP 8.3**: ✅ Fully supported
- **PHP 8.4**: ✅ Fully supported
- **PHP 8.5**: ✅ Fully supported

### Symfony Versions

- **Symfony 6.0 - 6.4**: ✅ Supported
- **Symfony 7.0 - 7.4**: ✅ Supported
- **Symfony 8.0 - 8.1**: ✅ Supported

### Laravel Versions

- **Laravel 9.0**: ✅ Supported
- **Laravel 10.0**: ✅ Supported
- **Laravel 11.0**: ✅ Supported

## Composer Scripts

**Opt-in installation**: By default, the plugin **does not** modify your `composer.json`. To have quality scripts added automatically (only missing keys; existing scripts are never overwritten), enable:

```json
{
  "extra": {
    "php-quality-tools": {
      "auto_add_scripts": true
    }
  }
}
```

Then run `composer update nowo-tech/php-quality-tools` or `composer install`. You will see a confirmation when scripts are added.

The following scripts can be added (if they don't already exist):

**All frameworks:**
- `fix:check` - Check code style with PHP-CS-Fixer (dry-run)
- `fix` - Fix code style with PHP-CS-Fixer
- `rector:check` - Preview Rector changes (dry-run)
- `rector` - Apply Rector changes
- `test` - Run PHPUnit tests (if phpunit is installed)

**If Twig is installed:**
- `twig:lint` - Lint Twig templates (dry-run)
- `twig:fix` - Fix Twig templates
- `twig:fix:check` - Check Twig templates without modifying them (same as `twig:lint`)

**Laravel only:**
- `blade-check` - Check Blade templates (dry-run)
- `blade-fix` - Fix Blade templates

**Note**: Existing scripts in your `composer.json` are never overwritten. The plugin only adds missing scripts when `auto_add_scripts` is `true`.

**Note**: The plugin preserves your `composer.json` formatting (2 spaces, 4 spaces, or tabs) when adding scripts. Your original indentation style is maintained.

**Note**: The plugin preserves the original order of your existing scripts. New scripts are added at the beginning of the scripts section, so your preferred organization is maintained.

### Manual Scripts (Optional)

If you prefer different script names or commands, you can manually add them to your `composer.json`:

```json
{
 "scripts": {
  "fix": "PHP_CS_FIXER_IGNORE_ENV=1 php-cs-fixer fix --config=.php-cs-fixer.php --allow-risky=yes",
  "fix:check": "PHP_CS_FIXER_IGNORE_ENV=1 php-cs-fixer fix --config=.php-cs-fixer.php --dry-run --diff --allow-risky=yes",
  "rector": "rector process -c .rector.php",
  "rector:check": "rector process -c .rector.php --dry-run",
  "twig:fix": "twig-cs-fixer fix --config=.twig-cs-fixer.php",
  "twig:lint": "twig-cs-fixer lint --config=.twig-cs-fixer.php",
  "twig:fix:check": "twig-cs-fixer lint --config=.twig-cs-fixer.php",
  "blade-check": "PHP_CS_FIXER_IGNORE_ENV=1 php-cs-fixer fix resources/views --config=.php-cs-fixer.php --dry-run --diff --allow-risky=yes",
  "blade-fix": "PHP_CS_FIXER_IGNORE_ENV=1 php-cs-fixer fix resources/views --config=.php-cs-fixer.php --allow-risky=yes"
 }
}
```

### Using the Scripts

After enabling `auto_add_scripts` (or adding scripts manually), you can run:

```bash
# PHP-CS-Fixer (automatically installed)
composer fix:check  # Check code style (dry-run)
composer fix     # Fix code style

# Rector (automatically installed)
composer rector:check # Preview changes (dry-run)
composer rector    # Apply changes

# Template Formatters (if dependencies are installed)
# Twig-CS-Fixer (automatically installed if Twig is present)
composer twig:lint   # Lint Twig templates (dry-run)
composer twig:fix    # Fix Twig templates
composer twig:fix:check # Check Twig templates (dry-run)

# Blade Templates (Laravel only, automatically installed)
composer blade-check # Check Blade templates (dry-run)
composer blade-fix  # Fix Blade templates

# Tests (automatically installed if PHPUnit is present)
composer test     # Run PHPUnit tests
```

**Note**: Enable `auto_add_scripts` or add scripts manually (see sections above). If you rely on the plugin defaults, set `extra.php-quality-tools.auto_add_scripts` to `true`.

## Gate Scripts and Query Budgets

Opt-in tools for CI; the Composer plugin does not call them.

```bash
# Fail under 95 % statements and lines (minimum also from COVERAGE_MIN)
vendor/bin/check-coverage-threshold var/coverage/clover.xml 95

# Fail on forbidden imports between modules (config/quality/module-boundaries.yaml)
vendor/bin/check-module-boundaries
vendor/bin/check-module-boundaries --strict-baseline                       # since 1.12.0: layer rules per context ("layers" section)

# Deploy guard (since 1.3.0): exit 1 unless the tag is the highest vX.Y.Z tag;
# --github-output writes deploy=true|false to $GITHUB_OUTPUT instead
vendor/bin/assert-latest-tag v1.6.0

# ParaTest isolation (since 1.5.0): remove per-process test paths of processes that are gone
vendor/bin/clean-stale-pid-paths '/dev/shm/app-markers-{pid}'

# Front-end and docs gates (since 1.6.0)
vendor/bin/check-no-inline-svg --allow=templates/vendor-sprite.html.twig   # no <svg> in templates/, no SVG strings in assets/*.ts
vendor/bin/check-asset-budgets --budget=assets/app.ts:css=250kB           # or config/quality/asset-budgets.yaml
vendor/bin/check-doc-links --check-anchors                                 # broken relative links, images and #anchors in *.md
vendor/bin/check-asset-budgets --warn-at=90                                # since 1.11.0: WARN at >= 90 % of a budget

# Test hygiene gates (since 1.11.0)
vendor/bin/check-coverage-annotations                                      # "// @codeCoverageIgnore reason" and other ignored forms in src/
vendor/bin/check-wallclock-fixtures --baseline=tests/wallclock-baseline.txt # tests reading the real clock without a frozen one

# Bundle repository checks (since 1.14.0; test helpers: docs/USAGE.md "Shared test helpers")
vendor/bin/check-demo-lock                                                 # demo/*/composer.lock satisfies the bundle's own require
vendor/bin/check-no-raw-html-form                                          # no raw <form> / <input> in Twig (REQ-TWIG-005)
vendor/bin/check-twig-extra                                                # twig/extra-bundle ready when Twig applies (REQ-TWIG-004)
vendor/bin/check-translation-key-parity                                    # same keys in every locale + Twig keys exist (REQ-I18N-002)

# Git hygiene (since 1.7.0, POSIX sh): no AI agent co-author trailers
vendor/bin/check-no-agent-coauthor --since-file .scripts/agent-coauthor-baseline
vendor/bin/install-git-hooks --hooks-dir .githooks                         # commit-msg hook that strips them

# Quiet runs and focused test runs (since 1.8.0)
vendor/bin/quiet-run var/quiet/release-check.log -- make release-check     # OK / FAIL summary, full log in the file
vendor/bin/junit-failures var/coverage/junit.xml                           # only the failed / errored tests
vendor/bin/phpunit $(vendor/bin/changed-tests)                             # tests covering the changes since the last tag

# Developer tooling for long gates (since 1.9.0)
vendor/bin/heavy-lock run "my-app: release-check" make release-check       # FIFO slots, one heavy job per repository
vendor/bin/coverage-gaps var/coverage/clover.xml                           # uncovered lines (Clover or LCOV)
vendor/bin/slowest-tests var/coverage/junit.xml 10                         # slowest test files
vendor/bin/coverage-resume plan                                            # since 1.13.0: test files a small change can affect
```

```yaml
# config/quality/module-boundaries.yaml (needs symfony/yaml; a .php file returning an array works too)
modules:
  Shared: { namespace: 'App\Shared', path: src/Shared }
  Project: { namespace: 'App\Project', path: src/Project }
forbidden_edges:
  - { from: Shared, to: Project, except: [src/Shared/Listing/] }
```

```php
use NowoTech\PhpQualityTools\Testing\QueryBudgetTrait;

$this->assertQueryBudget(60, fn () => $client->request('GET', '/issues'));
$this->assertScalesWith(fn (int $n, int $previous) => $this->seed($previous, $n), fn () => $client->request('GET', '/issues'));
```

See [docs/USAGE.md](docs/USAGE.md#gate-scripts-since-120) for every option, exit code, rule type and the Symfony wiring of the DBAL middleware, and [Release guards](docs/USAGE.md#release-guards-since-130) for the deploy workflow and the recommended local `make release-check` gate, and [Parallel PHPUnit isolation](docs/USAGE.md#parallel-phpunit-isolation-since-150) for the `pid_path` processor registration and a ParaTest coverage gate recipe, and [Front-end and docs gates](docs/USAGE.md#front-end-and-docs-gates-since-160) for the SVG, asset budget and doc link gates and the `php-worker-reset` Makefile snippet, and (since 1.7.0) [Route query scaling](docs/USAGE.md#route-query-scaling-through-the-profiler-since-170), [Missing translations](docs/USAGE.md#missing-translations-of-rendered-pages-since-170) and [AI agent co-author trailers](docs/USAGE.md#ai-agent-co-author-trailers-since-170), and (since 1.8.0) [Quiet runs and focused test runs](docs/USAGE.md#quiet-runs-and-focused-test-runs-since-180) for the options, exit codes and `make quiet` / `make test-changed` recipes, and (since 1.9.0) [Developer tooling for long gates](docs/USAGE.md#developer-tooling-for-long-gates-since-190) for `heavy-lock`, `memory-guard`, `release-phase`, the coverage reports and the `heavy.mk` / `quiet.mk` / `release-phases.mk` snippets.

## Customization

All customizations go in the `*.custom.php` files. These files are never overwritten.

### Rector Customization

Edit `.rector.custom.php`:

```php
<?php
return [
  'paths' => [
    __DIR__ . '/src',
    __DIR__ . '/tests',
  ],
  
  'skip' => [
    __DIR__ . '/src/Legacy/*',
    \Rector\DeadCode\Rector\Property\RemoveUnusedPrivatePropertyRector::class,
  ],
  
  'php_version' => 'php84',
  'symfony_version' => 74, // For Symfony projects
  
  'features' => [
    'type_declarations' => true,
    'dead_code' => true,
    'code_quality' => true,
    'early_return' => true,
    'naming' => true,
    'privatization' => true,
  ],
];
```

### PHP-CS-Fixer Customization

Edit `.php-cs-fixer.custom.php`:

**Project Custom Fixers:**

You can add your own project-specific custom fixers by adding them to the `project_custom_fixers` array:

```php
return [
  // ... other settings ...
  
  'project_custom_fixers' => [
    \App\Fixer\Custom\MyCustomFixer::class,
    // Add more custom fixers here
  ],
];
```

Your project custom fixers will be automatically registered alongside PHP Quality Tools fixers. This allows you to extend functionality with project-specific code style rules.

```php
<?php
return [
  'paths' => [
    __DIR__ . '/src',
    __DIR__ . '/tests',
  ],
  
  'exclude' => [
    'vendor',
    'var',
    'src/Legacy',
  ],
  
  'rules' => [
    // Override or add rules
    'concat_space' => ['spacing' => 'none'],
    'yoda_style' => true,
  ],
];
```

### Twig-CS-Fixer Customization

Edit `.twig-cs-fixer.custom.php`:

```php
<?php
return [
  'paths' => [
    __DIR__ . '/templates',
    __DIR__ . '/src/Resources/views',
  ],
  
  'exclude' => [
    'vendor',
  ],
  
  'disabled_rules' => [
    // Disable specific rules
  ],
];
```

## Required Dependencies

This package provides configurations and can **automatically install** the required tools during installation.

### Automatic Installation (Recommended)

The plugin will detect missing dependencies and offer to install them automatically. Just answer **yes** when prompted.

### Manual Installation

If you prefer to install manually or the automatic installation didn't work:

#### Symfony Projects

```bash
# Rector 2.x bundles the Symfony, Doctrine and PHPUnit rule sets
composer require --dev \
  rector/rector \
  friendsofphp/php-cs-fixer \
  vincentlanglet/twig-cs-fixer
```

#### Laravel Projects

```bash
composer require --dev \
  rector/rector \
  driftingly/rector-laravel \
  friendsofphp/php-cs-fixer
```

#### Generic PHP Projects

```bash
composer require --dev \
  rector/rector \
  friendsofphp/php-cs-fixer \
  vincentlanglet/twig-cs-fixer
```

## Makefile Integration

Add to your `Makefile`:

```makefile
.PHONY: cs cs-fix rector rector-fix lint

# Check code style
cs:
	./vendor/bin/php-cs-fixer fix --dry-run --diff

# Fix code style
cs-fix:
	./vendor/bin/php-cs-fixer fix

# Preview Rector changes
rector:
	./vendor/bin/rector process --dry-run

# Apply Rector changes
rector-fix:
	./vendor/bin/rector process

# Template Formatters
# Check Twig templates
twig-lint:
	./vendor/bin/twig-cs-fixer lint templates/

# Fix Twig templates
twig-fix:
	./vendor/bin/twig-cs-fixer lint --fix templates/

# Check Blade templates (Laravel)
blade-lint:
	./vendor/bin/php-cs-fixer fix resources/views --dry-run --diff

# Fix Blade templates (Laravel)
blade-fix:
	./vendor/bin/php-cs-fixer fix resources/views

# Run all checks
lint: cs rector twig-lint
```

## CI Integration
### GitHub Actions

```yaml
name: Code Quality

on: [push, pull_request]

jobs:
 quality:
  runs-on: ubuntu-latest
  steps:
   - uses: actions/checkout@v4
   - uses: shivammathur/setup-php@v2
    with:
     php-version: '8.2'
   
   - run: composer install
   
   - name: PHP-CS-Fixer
    run: ./vendor/bin/php-cs-fixer fix --dry-run --diff
   
   - name: Rector
    run: ./vendor/bin/rector process --dry-run
```

## Updating

When you update this package:

```bash
composer update nowo-tech/php-quality-tools
```

- ✅ Your custom files (`*.custom.php`) are **preserved**
- ✅ Main config files are **NOT overwritten**
- ✅ **Missing** main config files (`.rector.php`, `.php-cs-fixer.php`, etc.) are **created on both** `composer install` and `composer update` if they do not exist yet
- ✅ Missing dependencies will be detected and offered for installation (on update, only in **interactive** mode)
- ℹ️ Check the [CHANGELOG](docs/CHANGELOG.md) for new features and compatibility updates

**Important**: Existing files are never overwritten. The plugin only copies a template when the target file is absent. To replace a main config with a fresh template from the package, remove that file and run `composer install` or `composer update`:

```bash
rm .rector.php .php-cs-fixer.php .twig-cs-fixer.php
composer install
```

For detailed upgrade instructions, breaking changes, and version-specific notes, see the [UPGRADE Guide](docs/UPGRADING.md).

## Template Engines by Framework

Each framework uses different template engines. Here's a complete overview:

### Supported Template Formatters

| Framework | Default Template Engine | Optional Engines | Formatter Available |
|-----------|------------------------|------------------|---------------------|
| **Symfony** | Twig | - | ✅ Twig-CS-Fixer |
| **Laravel** | Blade | Twig (via twigbridge) | ✅ PHP-CS-Fixer (Blade), Twig-CS-Fixer (if Twig installed) |
| **Yii** | PHP native views | Twig | ✅ Twig-CS-Fixer (if Twig installed) |
| **CakePHP** | PHP native (.ctp) | Twig | ✅ Twig-CS-Fixer (if Twig installed) |
| **Laminas** | PHP native | Twig, Smarty | ✅ Twig-CS-Fixer (if Twig installed) |
| **CodeIgniter** | PHP native views | - | ❌ No formatter (PHP-CS-Fixer can format PHP code) |
| **Slim** | PHP native | Twig | ✅ Twig-CS-Fixer (if Twig installed) |

### Template Engines Without Dedicated Formatters

The following template engines are used but don't have dedicated formatters yet:

- **CakePHP Templates (.ctp)**: PHP native template files
 - Can be partially formatted with PHP-CS-Fixer
 - Template-specific syntax may need manual review

- **Yii Views**: PHP native template files
 - Can be partially formatted with PHP-CS-Fixer
 - Template-specific syntax may need manual review

- **CodeIgniter Views**: PHP native template files
 - Can be partially formatted with PHP-CS-Fixer
 - Template-specific syntax may need manual review

- **Smarty Templates (.tpl)**: Used by Laminas and other frameworks
 - No dedicated formatter available
 - Future: May support Smarty-CS-Fixer or similar tool
 - Package detection: `smarty/smarty`

**Note**: PHP native template files can be formatted using PHP-CS-Fixer, but template-specific directives and syntax may require manual review.

### Future Template Formatter Support

The following template formatters are planned for future releases:

- **Smarty-CS-Fixer**: For Smarty templates (`.tpl` files)
 - Will be automatically installed if `smarty/smarty` is detected
 - Framework support: Laminas, Generic

- **CakePHP Template Formatter**: For CakePHP template files (`.ctp`)
 - Will be automatically installed if `cakephp/cakephp` is detected
 - Framework support: CakePHP

- **Yii View Formatter**: For Yii PHP native views
 - Will be automatically installed if `yiisoft/yii2` is detected
 - Framework support: Yii

- **CodeIgniter View Formatter**: For CodeIgniter PHP native views
 - Will be automatically installed if `codeigniter4/framework` is detected
 - Framework support: CodeIgniter

**Contributing**: If you know of formatters for these template engines or would like to contribute support, please open an issue or pull request on GitHub.

## Custom Rules

PHP Quality Tools includes several custom rules for both Rector and PHP-CS-Fixer to improve code quality and formatting.

### Included Custom Rules

**Rector Rules:**
- `SplitLongGroupedImportsRector` - Formats long grouped imports multiline
- `SplitLongConstructorParametersRector` - Splits long constructor parameters multiline
- `AddMissingReturnTypeRector` - Adds missing return types to public/protected methods
- `SplitLongMethodCallRector` - Identifies long method call chains for multiline formatting

**PHP-CS-Fixer Fixers:**
- `MultilineGroupedImportsFixer` - Formats long grouped imports multiline
- `MultilineArrayFixer` - Formats long arrays multiline
- `ConsistentDocblockFixer` - Ensures consistent docblock formatting

See [docs/CUSTOM_RULES.md](docs/CUSTOM_RULES.md) for details on how to use these rules and create your own.

**Note**: Custom Rector rules require an additional dependency: `symplify/rule-doc-generator-contracts`. Install it with:
```bash
composer require --dev symplify/rule-doc-generator-contracts
```

If you use the custom rules without this dependency, you'll see an informative message indicating what's missing.

## Upgrade Guide

For upgrade instructions, breaking changes, and troubleshooting, see [docs/UPGRADING.md](docs/UPGRADING.md).

## Development
### Using Docker (Recommended)

```bash
# Start the container
make up

# Install dependencies
make install

# Run tests
make test

# Run all QA checks
make qa
```

### Without Docker

```bash
composer install
composer test
composer qa
```

## Documentation

- [Installation](docs/INSTALLATION.md)
- [Configuration](docs/CONFIGURATION.md)
- [Usage](docs/USAGE.md)
- [Contributing](docs/CONTRIBUTING.md)
- [Code of Conduct](CODE_OF_CONDUCT.md)
- [Changelog](docs/CHANGELOG.md)
- [Upgrading](docs/UPGRADING.md)
- [Release](docs/RELEASE.md)
- [Security](docs/SECURITY.md)
- [Engram](docs/ENGRAM.md)
- [Spec-driven development](docs/SPEC-DRIVEN-DEVELOPMENT.md)
- [GitHub Spec Kit](docs/SPEC-KIT.md)

### Additional documentation

- [GitHub Actions CI requirements](docs/GITHUB_CI.md)
- [PSR evaluation (REQ-CS-007)](docs/PSR.md)
- [Branching](docs/BRANCHING.md)
- [Custom Rules](docs/CUSTOM_RULES.md)

## Tests and coverage

- Tests: PHPUnit (PHP)
- PHP: 100.00%
- TS/JS: N/A
- Python: N/A

Justified exclusions (REQ-TEST-003): the `@codeCoverageIgnore` blocks in `src/` only wrap branches the test
environment cannot reach — filesystem / `file_get_contents` failures in the Composer plugin (`Plugin`), defensive
returns in Rector / PHP-CS-Fixer rules for AST shapes the engines never hand over, and config value objects'
fallbacks for invalid YAML already rejected upstream. New markers need the same justification in review.

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
## Contributing

Please see [docs/CONTRIBUTING.md](docs/CONTRIBUTING.md) for details.

For branching strategy, see [docs/BRANCHING.md](docs/BRANCHING.md).

## Changelog

Please see [docs/CHANGELOG.md](docs/CHANGELOG.md) for version history and compatibility information.

## Author

Created by [Héctor Franco Aceituno](https://github.com/HecFranco) at [Nowo.tech](https://nowo.tech)

