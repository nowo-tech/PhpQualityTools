# Upgrade Guide

## Table of contents

- [Unreleased](#unreleased)
- [To 1.16.0](#to-1160)
- [To 1.15.0](#to-1150)
- [To 1.14.0](#to-1140)
  - [Differences from the copies](#differences-from-the-copies)
- [To 1.13.0](#to-1130)
- [To 1.12.0](#to-1120)
- [To 1.11.0](#to-1110)
- [To 1.10.1](#to-1101)
- [To 1.10.0](#to-1100)
- [To 1.9.0](#to-190)
- [To 1.8.1](#to-181)
- [To 1.8.0](#to-180)
- [To 1.7.0](#to-170)
- [To 1.6.1](#to-161)
- [To 1.6.0](#to-160)
- [To 1.5.0](#to-150)
- [To 1.4.0](#to-140)
- [To 1.3.0](#to-130)
- [To 1.2.0](#to-120)
- [To 1.1.0](#to-110)
- [To 1.0.21](#to-1021)
- [To 1.0.20](#to-1020)
- [To 1.0.19](#to-1019)
- [To 1.0.18](#to-1018)
- [General Upgrade Process](#general-upgrade-process)
  - [1. Update the Package](#1-update-the-package)
  - [2. Review Configuration Files](#2-review-configuration-files)
  - [3. Get Latest Base Configurations (Optional)](#3-get-latest-base-configurations-optional)
  - [4. Check for Missing Dependencies](#4-check-for-missing-dependencies)
  - [5. Review Changelog](#5-review-changelog)
- [Version-Specific Upgrade Notes](#version-specific-upgrade-notes)
  - [Upgrading to 1.0.16](#upgrading-to-1016)
  - [Upgrading to 1.0.15](#upgrading-to-1015)
  - [Upgrading to 1.0.14](#upgrading-to-1014)
  - [Upgrading to 1.0.13](#upgrading-to-1013)
  - [Upgrading to 1.0.12](#upgrading-to-1012)
  - [Upgrading to 1.0.11](#upgrading-to-1011)
  - [Upgrading to 1.0.10](#upgrading-to-1010)
  - [Upgrading to 1.0.9](#upgrading-to-109)
  - [Upgrading to 1.0.8](#upgrading-to-108)
  - [Upgrading to 1.0.7](#upgrading-to-107)
  - [Upgrading to 1.0.6](#upgrading-to-106)
  - [Upgrading to 1.0.4](#upgrading-to-104)
  - [Upgrading to 1.0.3](#upgrading-to-103)
  - [Upgrading from Pre-Release to Latest](#upgrading-from-pre-release-to-latest)
  - [Upgrading to 1.0.0](#upgrading-to-100)
- [Breaking Changes](#breaking-changes)
  - [PHP Version Requirements](#php-version-requirements)
  - [Composer Version](#composer-version)
- [Framework-Specific Considerations](#framework-specific-considerations)
  - [Symfony Projects](#symfony-projects)
  - [Laravel Projects](#laravel-projects)
  - [Generic PHP Projects](#generic-php-projects)
- [Troubleshooting](#troubleshooting)
  - [Configuration Files Not Updated](#configuration-files-not-updated)
  - [Missing Dependencies](#missing-dependencies)
  - [Framework Detection Issues](#framework-detection-issues)
- [Best Practices](#best-practices)
- [Getting Help](#getting-help)
- [Related Documentation](#related-documentation)

## Unreleased

## To 1.16.0

From **1.15.0**:

```bash
composer update nowo-tech/php-quality-tools
```

Minor release, nothing breaks. `memory-guard` now exits `3` (instead of the suite's non-zero code) when the suite was
stopped and the `--kill` command failed, and prints the kill's output and errors on stderr.

Recommended: replace the procps-dependent kill in your Makefiles

```make
$(MEMORY_GUARD) --kill '$(DC) exec -T php pkill -f paratest' -- …
```

with the portable form (a `/proc` scan with TERM, KILL and a still-alive check; the image needs only `sh`):

```make
$(MEMORY_GUARD) --kill-exec '$(DC) exec -T php' --kill-match paratest -- …
```

Images without procps (no `pkill`: `php:*`, FrankenPHP, Debian-slim, …) silently left ParaTest running with the old
form; memory-guard now warns about it at start. With plain `docker exec`, pass `-i` in the prefix so proc-kill reaches
the container on stdin (otherwise memory-guard now fails with exit 3 and says so). `--kill-match` refuses patterns
shorter than 4 characters or found in shell / PHP command lines (`php`, `sh`, …): use the test runner's name
(`paratest`, `vendor/bin/phpunit`). Never use `--kill-exec host` on a shared machine.

## To 1.15.0

From **1.14.0**:

```bash
composer update nowo-tech/php-quality-tools
```

From **1.14.0** (minor release, nothing to change): existing `layers` configs behave exactly as before. Optional: replace
one `forbid_names` rule per context with a single rule using `{context}` in `names` / `allow` and `contexts: '@enforce'`
(see "One rule for every context" in [USAGE.md](USAGE.md)). A rule that literally contains `{...}` in `names` / `allow` now
fails validation (`{context}` is expanded, anything else is rejected); no PHP class name contains braces.

## To 1.14.0

From **1.13.0** (minor release, nothing to change):

```bash
composer update nowo-tech/php-quality-tools
```

Every addition is opt-in: no existing class, bin or Makefile snippet changes. A repository that wants the new test
helpers (`Testing\ConfigurationThreadStackTestCase`, `WorkerMemoryAssertions`, `RecordingLogger`, `SqliteManagerRegistry`,
`TwigPathsPassTestCase`, `Testing\Concurrency\*`) or the new bins (`check-demo-lock`, `check-no-raw-html-form`,
`check-twig-extra`, `check-translation-key-parity`) adopts them per helper, see
[Usage → Shared test helpers](USAGE.md#shared-test-helpers-since-1140):

1. Require the package as a development dependency with the plugin disabled, so it installs no configuration file:
   `"config": {"allow-plugins": {"nowo-tech/php-quality-tools": false}}`.
2. Require the libraries of the helpers you use (`doctrine/orm` ^3.0, `psr/log`, `symfony/config`, `symfony/dependency-injection`,
   `doctrine/dbal` ^4.0): they are `suggest` here, not requirements.
3. Replace the repository's copy by the shared class (`use` change, or a thin subclass of a `*TestCase`) and delete the
   copy; replace the script that ran a check by the bin (exit codes: 0 OK, 1 violations, 2 usage error, invalid input
   such as malformed JSON, an unreadable directory, or nothing to scan: a CI step that used to pass silently on a wrong
   path now fails).

### Differences from the copies

Every remaining behaviour difference from the per-bundle copies these helpers replace, so that nothing gets weaker
unnoticed:

- `check-no-raw-html-form`: strict by default (the strictest copy's behaviour); the form-theme directories, the
  `*theme*` file names and the `twig-005-ignore` marker are opt-in (`--allow-form-themes`, `--allow-themes`,
  `--allow-ignore-marker`, which now requires `: <reason>`). A copy with no exception: no flags; with `Form/` themes
  only: `--allow-form-themes`; the theme + marker copies: `--allow-form-themes --allow-themes --allow-ignore-marker`.
  A copy that exempts a directory of the demos (the PhoneInput copy exempts `demo/*/templates/form/`) needs `--allow=<glob>`, e.g.
  `--allow='demo/*/templates/form/*'` (`*` also crosses `/`; an entry matching nothing is a warning).
  It exits 2 when there is no `*.twig` file in the scanned directories or a directory cannot be read (copies printed OK).
  It reads `src/Resources/views` and the `templates` directories of `demo/<name>/` and `demo/<a>/<b>/` only, so the
  git-ignored container data folders of the demos are never entered. Tag names match
  case-insensitively (copies were case-sensitive), and the demo templates are found at any depth under `demo/`.
- `check-twig-extra`: same checks as the shared copies (a text search for the package names in `composer.json`, not a
  `require` parse); `--forbid-raw=<dir>` is new, and a missing directory exits 2.
- `check-translation-key-parity`: without `--domain` it checks every domain that has a reference-locale file (a copy
  checked its own fixed domains); recommended in CI: `--domain=<each domain>` so a renamed or missing file cannot
  shrink the set. A translations directory with catalogues but none for the reference locale exits 1 (copies skipped),
  and an explicit `--dir` or `--domain` whose translations directory is missing exits 2 (without options it is a skip).
  `.yml` is read like `.yaml`. Keys are still flattened from indentation (no YAML parser), as in the copies.
- `check-demo-lock`: `^0.0.3` is bounded at `<0.0.4` and `^0.3.5` at `<0.4.0` as Composer does (the script allowed
  `<0.1.0`), `1.2.*` wildcards and `>= 1.0` with a blank are understood, `<=` is supported; invalid JSON and an empty
  `--only=` exit 2 (the script crashed or ignored them); a demo without a lock passes, as in the newest copy.
- `WorkerMemoryAssertions::assertFlat`: last sample minus first, like the copies, margin 4 MiB over the sampled
  requests; the median-halves comparison needs `medians: true`.
- `SecondConnection`: the URL travels in the `PQT_SECOND_CONNECTION_URL` environment variable (copies: argument);
  multi-line SQL throws. The helper process gets 15 s lock waits on MySQL and PostgreSQL, as in the newest copy, and
  accepts `postgres` / `postgresql` / `sqlite` URL schemes.
- `ConfigurationThreadStackTestCase`: runs the stack-capped child on every PHP version (the copies were skipped before
  8.3; the cap is then ignored and only load, build, process and compile are checked) and compares the child's output
  with the parent's.
- `TwigPathsPassTestCase`, `RecordingLogger`, `SqliteManagerRegistry`, `TestManagerRegistry`: the superset of the copies'
  features, nothing removed; `TestManagerRegistry` is the reset-counting variant, the minimal static registries stay in
  the bundles that need them.

## To 1.13.0

From **1.12.0**:

```bash
composer update nowo-tech/php-quality-tools
```

Target 1.13.0, from **1.12.0** (minor release, nothing to change): `bin/coverage-resume` and `coverage-resume.mk` are
new and opt-in. To use them in a release gate, see [Usage → `coverage-resume.mk`](USAGE.md#makefile-snippet-coverage-resumemk-since-1130):
the full suite must also write `--coverage-php` (per-test data) and a JUnit log, and a second target runs a list of test
files. The first run after enabling it is the full suite.

## To 1.12.0

From **1.11.0** (minor release, nothing to change):

```bash
composer update nowo-tech/php-quality-tools
```

`check-module-boundaries` maps without a `layers` section behave exactly as before: same output and exit codes for
every run (only the usage text printed by `--help` and on argument errors has 5 new lines, for the new options). To
adopt the layer rules (see [Usage → Layer rules per context](USAGE.md#layer-rules-per-context-since-1120)):

1. Add a `layers` section to `config/quality/module-boundaries.yaml` with every context in `warn` (map today's
   directories to the layers per context if they do not live in `src/<Module>/<Layer>` yet).
2. Run `vendor/bin/check-module-boundaries --update-baseline` once and commit
   `config/quality/module-boundaries-baseline.txt`.
3. Call `vendor/bin/check-module-boundaries --strict-baseline` in CI, so a fixed finding must leave the baseline.
4. Per migrated context: switch it to `enforce` and run `--update-baseline`. It drops fixed lines and never adds a
   line to an existing baseline (new findings, enforce or warn, are listed and left out); `--allow-grow` adds them.

Code that constructs `ModuleBoundaryConfig` directly gains an optional last argument `?LayerConfig $layers = null`;
`check-module-boundaries` arguments that were unknown before (`--baseline=`, `--strict-baseline`, `--update-baseline`,
`--allow-grow`) still exit 2 on a map without `layers`, with a clearer message.

## To 1.11.0

From **1.10.1** (minor release, nothing to change):

```bash
composer update nowo-tech/php-quality-tools
```

Every addition is opt-in, so no existing CI changes on upgrade. To enable them (see
[Usage → Test hygiene gates](USAGE.md#test-hygiene-gates-since-1110)):

- **Coverage annotations:** call `vendor/bin/check-coverage-annotations` in `make qa` / `check-fast`. Rewrite each
  reported comment to exactly `// @codeCoverageIgnore` (or `Start` / `End`), with the reason on the line above, and
  assign each reported `match` to a variable first (or pass `--no-match`).
- **Wall-clock fixtures:** start with the baseline (or `--warn-only`), never the plain gate: an existing suite usually
  has many findings (Symfony Beacon: 666). Run `vendor/bin/check-wallclock-fixtures --baseline=tests/wallclock-baseline.txt --write-baseline`
  once, commit the baseline, then call `vendor/bin/check-wallclock-fixtures --baseline=tests/wallclock-baseline.txt`
  (add `--paths=tests --paths=assets` for JS / TS tests next to the sources, `--paths=src/DataFixtures` for fixtures,
  to both calls). Freeze the
  clock in a listed file, or mark a deliberate wall-clock read with `// @wallclock-ignore <reason>`, and delete its line.
- **Module declarations:** add `require_all_declared: true` to `config/quality/module-boundaries.yaml` once every
  `src/*` directory is a module (or in `ignore`).
- **Budget warnings:** add `--warn-at=90` to the `check-asset-budgets` call, or `warn_at: 90` to the budgets file. A
  project that greps the output for `OK  ` lines should also accept `WARN`.

## To 1.10.1

From **1.10.0**; no configuration change.

```bash
composer update nowo-tech/php-quality-tools
```

- **Bare `acquire` from bash on a dash `sh`:** the holder no longer keeps the caller's descriptors above 9 open, so a
  pipe read by another process now ends when `acquire` returns. Copies of the workspace helper `docker-heavy-lock.sh`
  should be regenerated from this version (`tests/Fixtures/heavy-lock/docker-heavy-lock.sh`).
- **Group-writable lock directories:** the refusal message now prints the command to run, e.g.
  `chmod go-w '/tmp/docker-heavy.queue'`; nothing else changes (such directories are still refused).

## To 1.10.0

From **1.9.0** — `heavy-lock` becomes multi-slot (minor release).

```bash
composer update nowo-tech/php-quality-tools
```

- **Several heavy jobs at once:** up to 4 jobs of different groups now run in parallel, while two jobs of one group (by
  default one git repository, so one test database, coverage files and e2e stack) never overlap. To keep the 1.9
  behaviour of one heavy job per machine, set `DOCKER_HEAVY_SLOTS=1` for **every** copy on the machine (the shared
  environment, not one project): a copy honours every slot that exists, so `DOCKER_HEAVY_SLOTS=1` in one project only
  stops that project from taking slots 2..N, while others still run beside it.
- **New gates:** the default load threshold is now 10 (was 6); set `DOCKER_HEAVY_MAXLOAD=6` to keep the old one. A slot
  also needs 6144 MB of `MemAvailable` (`DOCKER_HEAVY_MIN_MEM_MB`, `0` disables it). Where `MemAvailable` is unknown
  (macOS, no `/proc/meminfo`) the gate stays closed: set `DOCKER_HEAVY_MIN_MEM_MB=0` there.
- **`flock(1)` required:** `run` and `acquire` now use kernel locks and exit 1 without `flock` (util-linux on Linux,
  busybox `flock` on Alpine; `brew install flock` on macOS). The lock files live in `DOCKER_HEAVY_GROUP_DIR` (default
  `/tmp/docker-heavy.group`), created on first use.
- **Bare `acquire`:** it now leaves a background holder process that keeps the slot until `release`, until the process in
  `DOCKER_HEAVY_LOCK_PID` exits, or for `DOCKER_HEAVY_LOCK_MAXAGE` seconds (default 3600). Prefer
  `heavy-lock run <owner> <cmd>`, which releases however the command ends; `release` of a `run` job is a no-op.
- **Private lock directories:** `DOCKER_HEAVY_QUEUE_DIR` and `DOCKER_HEAVY_GROUP_DIR` are created `0700`, and an
  existing one that other users can write to is refused (`chmod go-w` it).
- **Stricter input:** invalid numbers in the `DOCKER_HEAVY_*` variables now fall back to their defaults with a warning
  (`DOCKER_HEAVY_SLOTS` and `DOCKER_HEAVY_MIN_MEM_MB` used to exit 2). `release <pid>` with a PID that holds nothing no
  longer frees another bare `acquire`'s slot, and `release` needs a PID above 1. Lock directories that hold more than
  an `owner` file, other users' entries and files of the queue directory that are not tickets are never removed.
- **`heavy.mk`:** the label and the target are passed in single quotes, so a directory name, `HEAVY_LOCK_LABEL` or `T`
  holding `$(...)`, backticks or quotes is only text.
- **Groups:** jobs started outside a git repository are grouped by the label prefix before `:` (`HEAVY_LOCK_LABEL` in
  `heavy.mk`). Set `DOCKER_HEAVY_GROUP` to force a group, and `DOCKER_HEAVY_IGNORE_REPOS` for a repository (e.g. a
  workspace of clones) whose directory must not group the jobs started from it.
- **Output:** scripts that parse `heavy-lock` output must expect `acquired by <owner> (slot N/M, group G)`,
  `released slot N`, `free (0/M slots held)` and one `held (slot N/M, group G): <owner> since <time> pid <pid>` line per
  slot in `status`.
- **Mixed versions:** 1.10 honours the slot directories of 1.9.x and of the previous workspace `docker-heavy-lock.sh`,
  and writes its own so they see 1.10 jobs. An older copy still decides by check-then-act and a 1.9.x copy knows no
  groups, so two jobs of one group can overlap while an older copy runs on the machine: update every project that shares
  it (`composer update nowo-tech/php-quality-tools`) and the workspace script.

## To 1.9.0

From **1.8.1**:

```bash
composer update nowo-tech/php-quality-tools
```

## To 1.8.1

From **1.8.0**:

```bash
composer update nowo-tech/php-quality-tools
```

## To 1.8.0

From **1.7.0** — opt-in, no behaviour change for existing gates.

```bash
composer update nowo-tech/php-quality-tools
```

- No breaking changes; nothing runs unless you call the new binaries.
- **Own `scripts/quiet-run.sh`** (e.g. Symfony Beacon): call `vendor/bin/quiet-run <log> -- <command>` instead. Same `OK` / `FAIL` summary; differences: the command's real exit code is returned (the script always exited 1 on failure), the `FAIL` line also shows it, JUnit files are searched in `var`, `build` and the log's directory (add `--junit-dir=var/coverage` or `QUIET_JUNIT_DIRS` for other places), and the JUnit command is `QUIET_JUNIT_CMD` (e.g. `docker compose exec -T php vendor/bin/junit-failures`) instead of a built-in Docker fallback.
- **Own `scripts/junit-failures.php`**: call `vendor/bin/junit-failures <junit.xml> [max] [lines]`. It now exits 1 when it lists failures (append `|| true` where the old exit 0 was relied upon) and 2 for a missing log; paths are stripped of the current directory (`--strip-prefix=/app` for the old behaviour outside the container).
- **Own `scripts/changed-tests.sh`**: call `vendor/bin/changed-tests` (same `BASE` variable and output). Exit 2 (not 1) without a base or tag; `--src`, `--tests` and `--suffix` cover other layouts.
- See [Usage → Quiet runs and focused test runs](USAGE.md#quiet-runs-and-focused-test-runs-since-180) for `make quiet` / `make test-changed` recipes.

## To 1.7.0

From **1.6.1** — opt-in, no behaviour change for existing gates.

```bash
composer update nowo-tech/php-quality-tools
```

- Replace hand-written co-author checks / hooks with `vendor/bin/check-no-agent-coauthor` and `vendor/bin/install-git-hooks` (or `-include vendor/nowo-tech/php-quality-tools/resources/make/git-hygiene.mk`). Keep an accepted-history baseline with `--since-file`. A versioned `commit-msg` you wrote yourself is only replaced with `--force`.
- `RouteQueryScalingTrait` / `MissingTranslationsTrait` need `symfony/browser-kit` (and `symfony/translation` for the second) plus `framework.profiler` in the test environment.

## To 1.6.1

From **1.6.0**:

```bash
composer update nowo-tech/php-quality-tools
```

## To 1.6.0

From **1.5.0** — opt-in front-end and docs gates.

```bash
composer update nowo-tech/php-quality-tools
```

- No breaking changes; nothing runs unless you call the new binaries or include the Makefile snippet.
- **Own SVG guard test** (e.g. Symfony Beacon's `NoInlineSvgTemplatesTest`): replace it with `vendor/bin/check-no-inline-svg --allow=<sprite template>` in `make qa` / `release-check`, or keep a thin PHPUnit test that runs the command and asserts exit 0. Allow entries are paths relative to the project root (`templates/…`), not to `templates/`.
- **`scripts/check-asset-budgets.mjs`**: move the `BUDGETS` map to `config/quality/asset-budgets.yaml` (`budgets: { assets/app.ts: { js: 200kB, css: 250kB } }`; the script's `200_000` bytes are `200kB`) and call `vendor/bin/check-asset-budgets` after the build. Same `OK  ` / `FAIL` lines; a summary line is added; exit 2 (not 1) on configuration errors.
- **`scripts/check-doc-links.mjs`**: call `vendor/bin/check-doc-links`. Same file set (`git ls-files --cached --others --exclude-standard`) and `OK: doc links (…)` line. Differences: `/path` targets are now checked against the repository root (the script skipped them), and links with nested brackets (`[[1.0] - date](#x)`, `[![badge](img)](url)`) are parsed. Add `--check-anchors` once the `#fragments` are clean.
- **Own `php-worker-reset` target**: `-include vendor/nowo-tech/php-quality-tools/resources/make/php-worker-reset.mk` after setting `PHP_WORKER_RESET_COMPOSE` (and `PHP_WORKER_RESET_EXTRA_COMPOSE` for an E2E stack); remove the local target. See [Usage → Front-end and docs gates](USAGE.md#front-end-and-docs-gates-since-160).

## To 1.5.0

From **1.4.0** — opt-in ParaTest isolation helpers.

```bash
composer update nowo-tech/php-quality-tools
```

- No breaking changes; nothing runs or registers itself.
- **Own `pid_path` processor:** an application that ships its own `pid_path` env var processor (e.g. Symfony Beacon's `App\Shared\Env\PidPathEnvVarProcessor`) can delete it (and its test) and register `NowoTech\PhpQualityTools\Testing\Env\PidPathEnvVarProcessor` with the `container.env_var_processor` tag under `when@test`. Same prefix, same output; keep only one of them registered (with two, Symfony silently uses the last one registered for the prefix). `%env(pid_path:…)%` usages stay unchanged.
- **Stale per-process paths:** replace shell loops that delete per-PID files / directories of dead processes with `vendor/bin/clean-stale-pid-paths --quiet '<path-with-{pid}>' …`. See [Usage → Parallel PHPUnit isolation](USAGE.md#parallel-phpunit-isolation-since-150).

## To 1.4.0

## To 1.3.0

From **1.2.0** — opt-in deploy guard.

```bash
composer update nowo-tech/php-quality-tools
```

- No breaking changes; nothing runs unless you call the new binary.
- **Deploy guard:** replace an inline "deploy only the latest tag" shell step (`git tag --list 'v*' | grep -E … | sort -V | tail -n 1`) with `vendor/bin/assert-latest-tag --github-output` (same `deploy=true|false` output; keep `if: steps.<id>.outputs.deploy == 'true'` on the deploy steps). On a runner without the project's `vendor/`, use the guard-job example in [Usage → Release guards](USAGE.md#release-guards-since-130) (bare clone of the package, no Composer needed).
- Workflows using another output name (e.g. `skip=true|false`): switch the condition to `deploy != 'true'` / `deploy == 'true'`.

## To 1.2.0

From **1.1.0** — opt-in gate scripts and query-budget trait.

```bash
composer update nowo-tech/php-quality-tools
```

- No breaking changes; the Composer plugin behaves as before. Nothing runs unless you call the new tools.
- **Coverage gate:** replace a custom Clover script with `vendor/bin/check-coverage-threshold <clover.xml>` (same `COVERAGE_MIN` variable, same exit codes 0 / 1 / 2). It checks statements **and** lines by default; add `--metric=statements` to keep a statements-only gate.
- **Module boundaries:** move your rules to `config/quality/module-boundaries.yaml` and call `vendor/bin/check-module-boundaries`. YAML needs `symfony/yaml` (`composer require --dev symfony/yaml`), or use a `.php` file returning the same array.
- **Query budgets:** `composer require --dev doctrine/dbal:^4` if not installed, register `Testing\Dbal\QueryCountingMiddleware` with the `doctrine.middleware` tag in the test environment and `use QueryBudgetTrait` (implement `getQueryCounter()`). A test class that already defines its own `assertQueryBudget()` / `countQueries()` must rename them or drop them for the trait's. See [Usage](USAGE.md#query-budgets-in-phpunit-since-120).

## To 1.1.0

From **1.0.21** — no Rector 1.x add-on suggestions by default; read-only twig:fix:check.

```bash
composer update nowo-tech/php-quality-tools
```

- **`twig:fix:check`:** projects where the plugin already added this script keep the old command (existing scripts are never overwritten). Change it to `twig-cs-fixer lint --config=.twig-cs-fixer.php` in your `composer.json` so a "check" does not rewrite templates.
- **Rector add-ons:** if you installed `rector/rector-symfony` / `rector-doctrine` / `rector-phpunit` next to Rector 2.x because the plugin suggested them, you can remove them — Rector 2.x ships those rules.

## To 1.0.21

From **1.0.20** — test-suite isolation (no real `composer require` against the repo) and internal command-runner refactor.

```bash
composer update nowo-tech/php-quality-tools
```

- No breaking changes. No application upgrade steps. `Process\CommandRunnerInterface` / `ExecCommandRunner` are `@internal`; the plugin's behaviour and messages are unchanged.

## To 1.0.20

From **1.0.19** — dev-only lock/constraint sync.

```bash
composer update nowo-tech/php-quality-tools
```

- No breaking changes. No application upgrade steps.

## To 1.0.19

From **1.0.18** — PHPStan 2 docblock fix and dependency refresh.

```bash
composer update nowo-tech/php-quality-tools
```

- No breaking changes. No application upgrade steps.

## To 1.0.18

From **1.0.17** — REQ-CS-008 Igor FrankenPHP worker audit (igor-php require-dev, igor.json, make igor).

```bash
composer update nowo-tech/php-quality-tools
php bin/console cache:clear
```

- No application upgrade steps for require-dev Igor tooling (REQ-CS-008). Consumers do not pull `igor-php/igor-php` transitively.

This guide helps you upgrade between versions of PHP Quality Tools.

## General Upgrade Process

### 1. Update the Package

```bash
composer update nowo-tech/php-quality-tools
```

### 2. Review Configuration Files

**Important**: Configuration files are **never overwritten** during updates. This means:

- ✅ Your customizations in `*.custom.php` files are **always preserved**
- ✅ Main config files (`.rector.php`, `.php-cs-fixer.php`, etc.) are **not modified**
- ✅ New configuration files are **automatically created** during updates if they don't exist (starting from version 1.0.6)

### 3. Get Latest Base Configurations (Optional)

If you want to update to the latest base configurations:

```bash
# Backup your custom files first
cp .rector.custom.php .rector.custom.php.backup
cp .php-cs-fixer.custom.php .php-cs-fixer.custom.php.backup

# Remove main config files (they will be recreated)
rm .rector.php .php-cs-fixer.php .twig-cs-fixer.php

# Reinstall to get latest base configs (works with both install and update)
composer install
# OR
composer update
```

**Note**: Your `*.custom.php` files will remain untouched.

**Note**: Starting from version 1.0.6, configuration files are copied during both `composer install` and `composer update`, so you can use either command.

### 4. Check for Missing Dependencies

The plugin will automatically detect and offer to install missing suggested dependencies during updates (in interactive mode).

If you're in non-interactive mode, install dependencies manually:

**Note**: The plugin automatically detects your Rector version and handles optional packages accordingly:

- **For Rector 1.x**: Optional packages (`rector-symfony`, `rector-doctrine`, `rector-phpunit`) are installed normally
- **For Rector 2.x**: Optional packages are automatically skipped (not compatible with Rector 2.x yet)

If you install manually:

```bash
# For Symfony projects (Rector 1.x)
composer require --dev rector/rector rector/rector-symfony:^1.0 rector/rector-doctrine:^0.16 rector/rector-phpunit:^1.0 friendsofphp/php-cs-fixer vincentlanglet/twig-cs-fixer

# For Symfony projects (Rector 2.x)
# Note: Optional Rector packages are NOT compatible with Rector 2.x
# The plugin will automatically skip them. Install only:
composer require --dev rector/rector friendsofphp/php-cs-fixer vincentlanglet/twig-cs-fixer

# For Laravel projects
composer require --dev rector/rector driftingly/rector-laravel friendsofphp/php-cs-fixer

# For generic PHP projects
composer require --dev rector/rector friendsofphp/php-cs-fixer vincentlanglet/twig-cs-fixer
```

### 5. Review Changelog

Always check [CHANGELOG.md](CHANGELOG.md) for:
- New features
- Breaking changes
- Compatibility updates
- Deprecations

## Version-Specific Upgrade Notes

### Upgrading to 1.0.16

**No action required** for typical consumers. CI runs `composer audit --locked`; dev dependency bumps only.

```bash
composer update nowo-tech/php-quality-tools
```

### Upgrading to 1.0.15

**No action required** for typical consumers — CS-only fixes on PhpCsFixer custom rules and a Rector coverage test import style. Continue requiring `nowo-tech/php-quality-tools: ^1.0`.

```bash
composer update nowo-tech/php-quality-tools
```

### Upgrading to 1.0.14

**No action required** for typical consumers — configs, scripts, and the `auto_add_scripts` opt-in contract are unchanged. Continue requiring `nowo-tech/php-quality-tools: ^1.0`.

**Contributors:** PHPStan now loads FrankenPHP classic + worker rulesets (`composer install` so `vendor/nowo-tech/phpstan-frankenphp` is present). `make down-dev` stops root compose. CI runs PHPStan in the `code-style` job.

### Upgrading to 1.0.13

**Plugin robustness (composer scripts opt-in):**
- Invalid or unreadable `composer.json` now yields an explicit error when the plugin tries to inject scripts (with `auto_add_scripts` enabled), instead of silently skipping.
- No change to the opt-in contract introduced in 1.0.12: set `extra.php-quality-tools.auto_add_scripts` to `true` only if you want automatic script keys.

**No action required** for typical consumers — existing configs and scripts are unchanged. Contributors should run `make setup-hooks` once per clone (REQ-GIT-001).

### Upgrading to 1.0.12

**Composer script injection (opt-in):**
- Starting in 1.0.12, the plugin **does not** add quality scripts to `composer.json` unless you opt in.
- Previously (1.0.0–1.0.11), missing scripts were added automatically on install/update.

**Action required (only if you want automatic scripts):**
- Add the following to your project `composer.json`, then run `composer update nowo-tech/php-quality-tools` (or `composer install`):

```json
{
  "extra": {
    "php-quality-tools": {
      "auto_add_scripts": true
    }
  }
}
```

- Existing scripts are still never overwritten. If you already have the scripts from an earlier version, **no action is required**.
- If you prefer manual control, copy the script definitions from [README.md](../README.md#manual-scripts-optional) instead of enabling `auto_add_scripts`.

**Symfony 8:**
- Symfony **8.0** and **8.1** are supported alongside 6.x and 7.x. No config changes are required for Symfony projects.

**No change** to config file names, `*.custom.php` customization workflow, or non-destructive file installation behavior.

### Upgrading to 1.0.11

**Composer scripts (automatically added by the plugin):**
- Script commands now pass `--config=` / `-c` to **`.php-cs-fixer.php`**, **`.rector.php`**, and **`.twig-cs-fixer.php`**, matching the filenames the plugin installs.
- Previously, generated scripts referenced `*.dist.php` files that are **not** created by the installer, which could make `composer fix` / `composer rector` fail on a fresh setup.

**Action required (only if you rely on the generated scripts):**
- The plugin **does not overwrite** existing `scripts` entries in your `composer.json`. If you still have old commands pointing to `*.dist.php`, update them to the filenames above, or remove those keys and let the plugin add the defaults on the next run (only for keys that are missing).

**No change** to config file names or to `*.custom.php` customization workflow.

**Contributors / CI only:** Tests were reorganized into `tests/Unit` and `tests/Integration` and PHP coverage was raised to 100%; this does not change how the Composer plugin behaves in your project. The root package `composer test` script was corrected so `composer test` runs PHPUnit (not a stray `color=always` path).

### Upgrading to 1.0.10

**Code quality and static analysis:**
- PHPStan level 8 compliance: type annotations and strict checks added across the codebase
- No configuration or API changes

**No action required** – Internal improvements only. Existing configurations and usage remain unchanged.

### Upgrading to 1.0.9

**Configuration File Naming Change:**
- **Rector configuration files renamed**: Changed from `rector.php` to `.rector.php`
  - Main config: `rector.php` → `.rector.php`
  - Custom config: `rector.custom.php` → `.rector.custom.php`
  - This maintains consistency with other configuration files (`.php-cs-fixer.php`, `.twig-cs-fixer.php`)

**Action Required:**
- If you have existing `rector.php` or `rector.custom.php` files, rename them:
  ```bash
  mv rector.php .rector.php
  mv rector.custom.php .rector.custom.php
  ```
- The plugin will automatically install the new `.rector.php` files on next install/update
- Your existing customizations in `rector.custom.php` should be moved to `.rector.custom.php`
- Update any scripts or CI/CD configurations that reference the old filenames

**Note**: This change ensures all configuration files follow a consistent naming convention with dot prefix.

### Upgrading to 1.0.8

**New Features:**
- **Project custom fixers support**: You can now add your own project-specific PHP-CS-Fixer fixers
  - Add fixers via `project_custom_fixers` array in `.php-cs-fixer.custom.php`
  - Project fixers are registered automatically alongside PHP Quality Tools fixers
  - Example: `'project_custom_fixers' => [\App\Fixer\Custom\MyCustomFixer::class]`

**Improvements:**
- **PHP-CS-Fixer configuration**: Enhanced custom configuration options
  - Added `cache_file` option for custom cache location
  - Changed `line_ending` to use `PHP_EOL` for better cross-platform compatibility

**No action required** - These are new features and improvements. Existing configurations continue to work.

### Upgrading to 1.0.7

**Script Names Changed:**
- **PHP-CS-Fixer scripts**: Renamed for consistency
  - `cs-check` → `fix:check` (check code style)
  - `cs-fix` → `fix` (fix code style)
  - Scripts now include `PHP_CS_FIXER_IGNORE_ENV=1` and `--allow-risky=yes` flags
  - Scripts were documented as referencing `.php-cs-fixer.dist.php`; installed configs use **`.php-cs-fixer.php`** (see **Upgrading to 1.0.11** for script command alignment).
- **Rector scripts**: Improved naming for clarity
  - `rector` now applies changes (was `rector:fix`)
  - `rector:check` is the new dry-run version (was just `rector`)
  - Scripts were documented as referencing `.rector.dist.php`; installed configs use **`.rector.php`** (see **Upgrading to 1.0.11**).
- **Twig-CS-Fixer scripts**: Renamed for consistency and expanded
  - `twig-check` → `twig:lint` (lint templates, dry-run)
  - `twig-fix` → `twig:fix` (fix templates)
  - Added `twig:fix:check` (check and fix templates)
  - Scripts were documented as referencing `.twig-cs-fixer.dist.php`; installed configs use **`.twig-cs-fixer.php`** (see **Upgrading to 1.0.11**).

**Action Required:**
- If you have custom scripts that reference the old script names, update them to use the new names
- If you're using the automatically installed scripts, they will be updated automatically on next install/update
- Existing scripts in your `composer.json` are never overwritten, so old scripts remain until you manually update them

**Note**: The old script names will continue to work if you haven't removed them, but we recommend updating to the new names for consistency.

### Upgrading to 1.0.6

**Bug Fixes:**
- **JSON format preservation**: The plugin now preserves your `composer.json` indentation format when adding scripts
  - If your `composer.json` uses 2 spaces, it will remain 2 spaces
  - If it uses 4 spaces, it will remain 4 spaces
  - If it uses tabs, it will remain tabs
  - No more forced formatting changes to your `composer.json`
- **Configuration files installation**: Configuration files are now copied during both `composer install` and `composer update`
  - Previously, new files were only created during `composer install`
  - Now files are created automatically regardless of which command you use
  - This fixes the issue where files weren't copied when using `composer update` or `composer require`

**No action required** - These are bug fixes that improve the installation experience.

### Upgrading to 1.0.4

**Test Coverage Improvements:**
- **Rector version detection tests**: Added comprehensive test coverage for `getRectorVersion()` method
  - 5 new test cases covering all scenarios (Rector 1.x, 2.x, not installed, invalid version)
  - Improved overall test coverage for Plugin class
  - New test file: `RectorVersionDetectionTest.php`

**Development Environment:**
- **Dockerfile enhancements**: Improved development container setup
  - Added `curl` to system dependencies
  - Container now fully ready for dependency installation and test execution
  - All necessary tools pre-installed

**No action required** - These are improvements to test coverage and development environment.

### Upgrading to 1.0.3

**Bug Fixes:**
- **PHP 8.1 compatibility**: Fixed typed constants that required PHP 8.3+
  - All constants now use untyped syntax compatible with PHP 8.1+
  - Fixes PHPUnit code coverage HTML generation errors
- **PHP-CS-Fixer configuration**: Removed conflicting `single_blank_line_before_namespace` rule
  - This rule conflicts with `blank_lines_before_namespace` included in `@PSR12`
  - Configuration now works correctly without conflicts
- **Rector package compatibility**: Added automatic Rector version detection
  - Plugin now detects installed Rector version (1.x or 2.x)
  - Automatically uses compatible versions of optional Rector packages
  - Fixes installation errors when Rector 2.x is installed

**No action required** - These are bug fixes that improve compatibility.

### Upgrading from Pre-Release to Latest

If you're upgrading from a version that used `.php-cs-fixer.dist.php`:

1. **Configuration File Rename**: The file `.php-cs-fixer.dist.php` has been renamed to `.php-cs-fixer.php`
   - If you have an old `.php-cs-fixer.dist.php` file, you can safely delete it
   - The new `.php-cs-fixer.php` will be created on next install
   - Update any scripts or references that use the old filename
   - Composer scripts in README have been updated with the new filename

2. **Template Formatter Detection**: Template formatter configs are now only installed if dependencies are detected
   - If you had Twig-CS-Fixer config but don't have `twig/twig` installed, it won't be installed automatically
   - Install `twig/twig` if you want Twig-CS-Fixer configuration
   - This prevents unnecessary config files

3. **Execution Order**: Follow the documented order when running quality tools
   - Run PHP-CS-Fixer first
   - Run Rector second
   - Run template formatters last

4. **Composer Scripts** (historical — see **Upgrading to 1.0.12** for current behavior): From 1.0.2 through 1.0.11, the plugin added quality scripts automatically when missing. Since **1.0.12**, script injection is **opt-in** via `extra.php-quality-tools.auto_add_scripts`.
   - Legacy script names evolved over time (`cs-check`/`cs-fix` → `fix:check`/`fix`, etc.)
   - Twig, Blade, and `test` scripts follow the same opt-in rule since 1.0.12
   - Existing scripts are never overwritten

### Upgrading to 1.0.0

This is the initial release. If you're upgrading from a pre-release version:

1. **PHP Version Requirement**: Ensure you're using PHP >= 8.1
2. **Composer Version**: Requires Composer >= 2.0
3. **Configuration Files**: All configuration files will be created on first install
4. **Dependencies**: Install suggested dependencies as needed

## Breaking Changes

### PHP Version Requirements

- **PHP 8.1+** is required starting from version 1.0.0
- If you're using PHP 8.0 or earlier, you'll need to upgrade PHP first

### Composer Version

- **Composer 2.0+** is required
- Upgrade Composer if you're using version 1.x:
  ```bash
  composer self-update
  ```

## Framework-Specific Considerations

### Symfony Projects

- **Symfony 6.0 - 8.1** are supported
- Ensure your Symfony version is compatible
- Twig-CS-Fixer is included for Symfony projects

### Laravel Projects

- **Laravel 9.0 - 11.0** are supported
- **Blade templates**: Formatted using PHP-CS-Fixer (`.blade.php` files included automatically)
- **Twig support**: Twig-CS-Fixer config will be installed if `twig/twig` is detected (optional, via twigbridge)
- Uses `driftingly/rector-laravel` for Laravel-specific Rector rules

### Generic PHP Projects

- Works with any PHP 8.1+ project
- **Twig support**: Twig-CS-Fixer config will be installed if `twig/twig` is detected
- Supports any template engine that has a dedicated formatter

## Troubleshooting

### Configuration Files Not Updated

If you need the latest base configurations:

1. **Backup your customizations**:
   ```bash
   cp .rector.custom.php .rector.custom.php.backup
   cp .php-cs-fixer.custom.php .php-cs-fixer.custom.php.backup
   ```

2. **Remove and reinstall**:
   ```bash
   rm .rector.php .php-cs-fixer.php .twig-cs-fixer.php
   composer install
   ```

3. **Restore your customizations** from the backup files

### Missing Dependencies

If you see errors about missing dependencies:

1. Check the [README.md](../README.md) for framework-specific dependencies
2. Install them manually:
   ```bash
   composer require --dev <package-name>
   ```

### Framework Detection Issues

If the wrong framework is detected:

1. Check your `composer.json` for framework packages
2. The plugin detects frameworks based on these packages:
   - Symfony: `symfony/framework-bundle` or `symfony/symfony`
   - Laravel: `laravel/framework`
   - Yii: `yiisoft/yii2`
   - CakePHP: `cakephp/cakephp`
   - Laminas: `laminas/laminas-mvc`
   - CodeIgniter: `codeigniter4/framework`
   - Slim: `slim/slim`
   - Generic: Fallback for any other project

## Best Practices

1. **Always backup** your `*.custom.php` files before major updates
2. **Review the changelog** before upgrading
3. **Test in a development environment** first
4. **Keep dependencies up to date** for best compatibility
5. **Use version constraints** in `composer.json`:
   ```json
   {
     "require-dev": {
       "nowo-tech/php-quality-tools": "^1.0"
     }
   }
   ```

## Getting Help

If you encounter issues during upgrade:

1. Check the [CHANGELOG.md](CHANGELOG.md) for known issues
2. Review the [README.md](../README.md) for usage instructions
3. Open an issue on [GitHub](https://github.com/nowo-tech/PhpQualityTools/issues)
4. Include:
   - PHP version
   - Framework and version
   - Composer version
   - Error messages
   - Steps to reproduce

## Related Documentation

- [README.md](../README.md) - Installation and usage
- [CHANGELOG.md](CHANGELOG.md) - Version history and changes
- [CONTRIBUTING.md](CONTRIBUTING.md) - Contributing guidelines
- [CUSTOM_RULES.md](CUSTOM_RULES.md) - Custom rules documentation

