# Feature Specification: PhpQualityTools baseline (100% code coverage)

**Feature Branch**: `001-baseline`  
**Created**: 2026-07-07  
**Status**: Active  
**Input**: Backfill GitHub Spec Kit baseline documenting 100% of production code in `src/`.

**Related docs**: [`docs/SPEC-DRIVEN-DEVELOPMENT.md`](../../docs/SPEC-DRIVEN-DEVELOPMENT.md), [`docs/CONFIGURATION.md`](../../docs/CONFIGURATION.md), [`docs/USAGE.md`](../../docs/USAGE.md)  
**Code inventory (traceability)**: [`code-inventory.md`](code-inventory.md)

---

## User Scenarios & Testing

### User Story 1 — Auto-install quality configs on Composer update (Priority: P1)

As a PHP developer, I require `nowo-tech/php-quality-tools` and run `composer install` or `composer update`, so Rector, PHP-CS-Fixer, and (when Twig is present) Twig-CS-Fixer configs are copied into my project without overwriting existing files.

**Independent Test**: Fresh project with the plugin → post-install copies from `config/{framework}/` based on detected framework; re-run does not overwrite customized files.

**Acceptance Scenarios**:

1. **Given** Symfony is detected in `composer.json`, **When** post-install runs, **Then** Symfony-flavoured configs are copied from `config/symfony/` (fallback `config/generic/`).
2. **Given** `.php-cs-fixer.php` already exists, **When** post-install runs, **Then** the file is preserved.
3. **Given** `twig/twig` is not installed, **When** post-install runs, **Then** Twig-CS-Fixer config is skipped.

---

### User Story 2 — Apply Nowo custom PHP-CS-Fixer rules (Priority: P1)

As a maintainer, I import `CustomFixersSet` in my `.php-cs-fixer.php`, so docblocks, grouped imports, and long arrays are formatted consistently.

**Acceptance Scenarios**:

1. **Given** a file with misaligned multiline docblock, **When** `NowoTech/consistent_docblock` runs, **Then** lines are trimmed and aligned with ` * ` prefix.
2. **Given** a grouped import longer than 120 chars or with ≥3 items, **When** `NowoTech/multiline_grouped_imports` runs, **Then** imports break to multiline.
3. **Given** an inline array exceeding thresholds, **When** `NowoTech/multiline_array` runs, **Then** elements are one per line.

---

### User Story 3 — Apply Nowo custom Rector rules (Priority: P2)

As a maintainer, I enable rules from `CustomRulesSet`, so long lines are flagged for CS-Fixer follow-up and missing return types are inferred on public/protected methods.

**Acceptance Scenarios**:

1. **Given** a method chain ≥3 calls and >120 chars, **When** `SplitLongMethodCallRector` runs, **Then** the node is marked for multiline formatting (CS-Fixer completes layout).
2. **Given** a public method with only `return 'foo'`, **When** `AddMissingReturnTypeRector` runs, **Then** `: string` is added.
3. **Given** `RemoveUnusedUseStatementsRector`, **When** listed in `CustomRulesSet::getRules()`, **Then** it is **not** included in the default active set (stub only).

---

### User Story 4 — Optional Composer script injection (Priority: P3)

As an integrator, I set `extra.php-quality-tools.auto_add_scripts` to `true`, so standard QA scripts are appended to `composer.json` without manual editing.

---

## Requirements

### Composer plugin

- **FR-PLUGIN-001**: `Plugin` MUST subscribe to `POST_INSTALL_CMD` and `POST_UPDATE_CMD`.
- **FR-PLUGIN-002**: Framework detection MUST inspect `composer.json` require/require-dev for Symfony, Laravel, Yii, CakePHP, Laminas, CodeIgniter, Slim; default to `generic`.
- **FR-PLUGIN-003**: Config copy MUST be non-destructive (skip existing target files).
- **FR-PLUGIN-004**: Suggested packages (Rector 1.x/2.x, CS-Fixer, Twig-CS-Fixer) MAY be offered interactively on install.
- **FR-PLUGIN-005**: Script injection MUST only run when `extra.php-quality-tools.auto_add_scripts === true`.
- **FR-PLUGIN-006**: Installing suggested packages MUST go through the internal `Process\CommandRunnerInterface` (default `ExecCommandRunner`), so tests can assert the exact `composer require --dev --no-interaction --with-all-dependencies …` command with a fake runner and never execute Composer against the repository.

### PHP-CS-Fixer

- **FR-CSFIXER-001**: Custom fixers MUST register names `NowoTech/consistent_docblock`, `NowoTech/multiline_grouped_imports`, `NowoTech/multiline_array` with documented length/count thresholds (120 chars, ≥3 items where applicable).
- **FR-CSFIXER-002**: `CustomFixersSet` MUST expose `getFixers()`, `getRules()`, and `hasFixers()` for integrator configs.

### Rector

- **FR-RECTOR-001**: Format-marker rules (`SplitLongGroupedImportsRector`, `SplitLongMethodCallRector`, `SplitLongConstructorParametersRector`) MUST use 120-char threshold and delegate final layout to PHP-CS-Fixer where documented.
- **FR-RECTOR-002**: `AddMissingReturnTypeRector` MUST infer scalar/`void`/`array` from return statements; `RemoveUnusedUseStatementsRector` remains a customizable stub excluded from the default set.
- **FR-RECTOR-003**: `CustomRulesSet` MUST list four active rules, validate optional `symplify/rule-doc-generator-contracts`, and expose dependency helpers.

### Maintainer docs

- **FR-DOC-001**: README files under `PhpCsFixer/Rules/` and `Rector/Rules/` document how to add project-specific fixers/rules; `.gitkeep` preserves empty rule directories in VCS.

### Test helpers and CI log tools (1.7.0–1.8.0)

- **FR-QB-004**: `Testing\RouteQueryScalingTrait` measures route query counts from the profiler `db` collector (`measureRouteQueries()`, `assertRouteQueryBudget()`) and asserts N+1-free scaling (`assertRouteQueriesIndependentOfRows()`: seed, warm-up, measure small and large data sets, compare within a tolerance).
- **FR-I18N-TEST-001**: `Testing\MissingTranslationsTrait` returns the profiler's missing messages of one request (`collectMissingTranslations()`) and fails on them unless allowlisted (`assertNoMissingTranslations()`, `locale domain: id` / `domain: id` / `id` entries, trailing `*` prefix).
- **FR-JUNIT-001**: `bin/junit-failures` (`Gate\Junit\JunitFailuresCommand`) prints only the failed / errored tests of a JUnit log (`Class::method (file:line)` + message head; `--max`, `--lines`, `--strip-prefix`); exit 0 none failed, 1 failures listed, 2 usage error or unreadable log.

### Coverage, test-timing and layer tools (1.9.0–1.13.0)

- **FR-GATE-COV-005**: `bin/coverage-gaps` (`Gate\Coverage\CoverageGapsCommand`) lists the files below 100 % line coverage with their uncovered lines from a Clover report, so a failed coverage gate names what to test.
- **FR-JUNIT-002**: `bin/slowest-tests` (`Gate\Junit\SlowestTestsCommand`) prints the slowest test files (and test cases) of a JUnit log from PHPUnit or ParaTest.
- **FR-COVR-001**: `bin/coverage-resume` (`Gate\Coverage\Resume\*`) resumes a kept `--coverage-php` run after small `src/` or `tests/` changes: content snapshot, planner (full suite vs. rerun set), per-test merge written back by php-code-coverage — see [`008-coverage-resume`](../008-coverage-resume/spec.md).
- **FR-GATE-MB-009**: Optional `layers` section of the module-boundary map (`Gate\ModuleBoundary\Layer*`, `ReferenceExtractor`): per-context layer rules with a shrink-only `rule|file|subject` baseline — see [`007-module-boundary-layers`](../007-module-boundary-layers/spec.md).
- **FR-BIN-001**: Every `bin/` entry point (`assert-latest-tag`, `assert-release-proof`, `changed-tests`, `check-*`, `clean-stale-pid-paths`, `coverage-gaps`, `coverage-resume`, `heavy-lock`, `install-git-hooks`, `junit-failures`, `memory-guard`, `proc-kill`, `quiet-run`, `release-phase`, `slowest-tests`, `strip-agent-coauthor`) is documented in [`docs/USAGE.md`](../../docs/USAGE.md); shell entry points (`heavy-lock`, `memory-guard`, `proc-kill`, `release-phase`, `quiet-run`) are tooling outside `src/` and are covered by the shell tests under `tests/`.

### Gates and test helpers (1.14.0)

- **FR-GATE-DL-001**: `bin/check-demo-lock` (`Gate\DemoLock\DemoLockCommand`, `ConstraintMatcher`) checks that every `demo/<name>/composer.lock` satisfies the bundle's own `require` (caret, tilde, comparison, wildcard, `||` and AND constraints, no `composer/semver`); a demo without a lock is reported and passes. Exit codes: 0 OK, 1 stale lock, 2 usage error or invalid JSON.
- **FR-GATE-I18N-001**: `bin/check-translation-key-parity` (`Gate\Translation\KeyParityCommand`) fails when the translation YAML files of a domain do not share one nested key set across the required locales, or a Twig template translates a literal key the reference catalogue lacks (REQ-I18N-002). Exit codes: 0 OK, 1 mismatch, 2 usage error.
- **FR-GATE-TWIG-001**: `bin/check-no-raw-html-form` (`Gate\Twig\NoRawHtmlFormCommand`, `TemplateFiles`) fails on raw `<form>` / `<input>` / `<textarea>` / `<select>` markup in bundle views and demo templates (REQ-TWIG-005); strict by default, exceptions only through explicit opt-in flags.
- **FR-GATE-TWIG-002**: `bin/check-twig-extra` (`Gate\Twig\TwigExtraCommand`) fails when a bundle ships Twig templates but `twig/extra-bundle` and `twig/string-extra` (package) or `twig/extra-bundle` and `TwigExtraBundle` (demos) are missing; `--forbid-raw=<dir>` also fails on the `|raw` filter (REQ-TWIG-004).
- **FR-GATE-FS-001**: `Gate\Filesystem\UnreadableDirectory::message()` keeps the directory name in the error of a gate that walks the scanned paths (`WallClockFixturesCommand`, `CoverageAnnotationsCommand`, `TemplateFiles`). Up to PHP 8.5 the `RecursiveDirectoryIterator` message names the directory; PHP 8.6 dropped the path from it, so the first unreadable directory under the scanned paths (symbolic links not followed) is appended when the message does not already contain it.
- **FR-TEST-CONC-001**: `Testing\Concurrency\*` and `Testing\SqliteManagerRegistry` are concurrency test helpers (REQ-RUNTIME-003): `SecondConnection` (a second session in its own process for lock and deadlock races), `TestManagerRegistry` and `SqliteManagerRegistry` (a `ManagerRegistry` whose `resetManager()` replaces the manager as DoctrineBundle does in a worker), `RetainingRepositoryFactory` (proves a repository from before a reset is not reused).
- **FR-TEST-WORKER-001**: `Testing\WorkerMemoryAssertions` samples the post-GC heap while one kept-alive kernel handles many requests and asserts the growth stays small (REQ-RUNTIME-002).
- **FR-TEST-HELP-001**: `Testing\RecordingLogger` (PSR-3 logger keeping every record, with `dump()` / `contextValues()` for "nothing leaked" assertions) and `Testing\TwigPathsPassTestCase` (the contract of a bundle's `TwigPathsPass`).
- **FR-TEST-STACK-001**: `Testing\ConfigurationThreadStackTestCase` and `ConfigurationThreadStack` run every configuration class and source file of a package in a child PHP process with the stack capped at a FrankenPHP thread's 512 KiB (`zend.max_allowed_stack_size`).

---

## Success Criteria

- **SC-001**: **70/70** artifacts under `src/` mapped (`git ls-files src | wc -l`, 2026-11-16) in [`code-inventory.md`](code-inventory.md).
- **SC-002**: Shipped templates under `config/` match behaviour described in [`docs/USAGE.md`](../../docs/USAGE.md).
- **SC-003**: PHPUnit and PHPStan pass in CI (`composer qa`).
- **SC-004**: No Packagist-visible behaviour change without spec + test updates.

---

## Out of scope

- Config templates under `config/` (documented in integrator docs, not counted in `src/` inventory).
- Demo trees unless promoted as stable API.
