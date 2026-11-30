# Code inventory — 100% traceability

**Baseline spec**: [`spec.md`](spec.md)  
**Package**: `nowo-tech/php-quality-tools`  
**Last audited**: 2026-11-30 (post-1.15.0 `main`; 86/86 re-verified, `Gate/Filesystem/UnreadableDirectory.php` added)

This file proves that **every production source artifact** under `src/` is referenced by the baseline specification. PHPUnit tests under `tests/` and shipped config templates under `config/` are out of this inventory scope unless promoted in the spec.

## Composer plugin entry (`src/`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Plugin.php` | Composer plugin lifecycle | FR-PLUGIN-001, FR-PLUGIN-002, FR-PLUGIN-003, FR-PLUGIN-004, FR-PLUGIN-005, FR-PLUGIN-006 |

## Process runner (`src/Process/`, `@internal`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Process/CommandRunnerInterface.php` | Command execution seam for dependency install | FR-PLUGIN-006 |
| `Process/ExecCommandRunner.php` | Default `exec()` runner | FR-PLUGIN-006 |

## PHP-CS-Fixer custom fixers (`src/PhpCsFixer/Rules/`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `PhpCsFixer/Rules/ConsistentDocblockFixer.php` | Docblock normalization | FR-CSFIXER-001 |
| `PhpCsFixer/Rules/MultilineGroupedImportsFixer.php` | Grouped `use` multiline | FR-CSFIXER-001 |
| `PhpCsFixer/Rules/MultilineArrayFixer.php` | Array multiline | FR-CSFIXER-001 |

## PHP-CS-Fixer set registry (`src/PhpCsFixer/Set/`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `PhpCsFixer/Set/CustomFixersSet.php` | Fixer registration API | FR-CSFIXER-002 |

## Rector custom rules (`src/Rector/Rules/`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Rector/Rules/SplitLongGroupedImportsRector.php` | Long grouped imports marker | FR-RECTOR-001 |
| `Rector/Rules/SplitLongMethodCallRector.php` | Long method chain marker | FR-RECTOR-001 |
| `Rector/Rules/SplitLongConstructorParametersRector.php` | Long constructor signature marker | FR-RECTOR-001 |
| `Rector/Rules/AddMissingReturnTypeRector.php` | Return type inference | FR-RECTOR-002 |
| `Rector/Rules/RemoveUnusedUseStatementsRector.php` | Unused `use` stub (not in active set) | FR-RECTOR-002 |

## Rector set registry (`src/Rector/Set/`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Rector/Set/CustomRulesSet.php` | Rule list + dependency checks | FR-RECTOR-003 |

## Maintainer placeholders & docs (`src/**`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `PhpCsFixer/Rules/.gitkeep` | Directory placeholder | FR-DOC-001 |
| `PhpCsFixer/Rules/README.md` | Fixer authoring guide | FR-DOC-001 |
| `Rector/Rules/.gitkeep` | Directory placeholder | FR-DOC-001 |
| `Rector/Rules/README.md` | Rector rule authoring guide | FR-DOC-001 |


## Gate scripts and query budgets (`src/Gate/`, `src/Testing/`, since 1.2.0)

Specified in [`specs/002-gate-scripts/spec.md`](../002-gate-scripts/spec.md).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Gate/Coverage/CloverReport.php` | Clover statements / lines | FR-GATE-COV-001 |
| `Gate/Coverage/CloverException.php` | Report errors → exit codes | FR-GATE-COV-004 |
| `Gate/Coverage/CoverageThresholdCommand.php` | `bin/check-coverage-threshold` | FR-GATE-COV-002, FR-GATE-COV-003, FR-GATE-COV-004 |
| `Gate/ModuleBoundary/ModuleBoundaryConfig.php` | Config loading / validation | FR-GATE-MB-001, FR-GATE-MB-002 |
| `Gate/ModuleBoundary/ConfigException.php` | Config errors (exit 2) | FR-GATE-MB-002 |
| `Gate/ModuleBoundary/ForbiddenEdge.php` | Deny-list edge | FR-GATE-MB-002 |
| `Gate/ModuleBoundary/Rule.php` | Extra rule types | FR-GATE-MB-005 |
| `Gate/ModuleBoundary/ImportExtractor.php` | Token-based imports | FR-GATE-MB-004 |
| `Gate/ModuleBoundary/ModuleBoundaryChecker.php` | Edge + rule evaluation | FR-GATE-MB-003, FR-GATE-MB-005, FR-GATE-MB-006 |
| `Gate/ModuleBoundary/Violation.php` | Violation value | FR-GATE-MB-007 |
| `Gate/ModuleBoundary/ModuleBoundaryCommand.php` | `bin/check-module-boundaries` | FR-GATE-MB-001, FR-GATE-MB-007 |
| `Testing/QueryCounter.php` | Recorded SQL | FR-QB-001 |
| `Testing/QueryBudgetTrait.php` | PHPUnit assertions | FR-QB-002, FR-QB-003 |
| `Testing/Dbal/QueryCountingMiddleware.php` | DBAL 4 middleware | FR-QB-001 |
| `Testing/Dbal/QueryCountingDriver.php` | Driver wrapper (`@internal`) | FR-QB-001 |
| `Testing/Dbal/QueryCountingConnection.php` | Connection wrapper (`@internal`) | FR-QB-001 |
| `Testing/Dbal/QueryCountingStatement.php` | Statement wrapper (`@internal`) | FR-QB-001 |

## Release guards (`src/Gate/Release/`, since 1.3.0)

Specified in [`specs/003-release-guards/spec.md`](../003-release-guards/spec.md).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Gate/Release/LatestTagCommand.php` | `bin/assert-latest-tag` | FR-REL-001 – FR-REL-006 |
| `Gate/Release/ReleaseProofCommand.php` | `bin/assert-release-proof` (1.4.0) | none (CHANGELOG 1.4.0, docs/USAGE.md) |

## ParaTest isolation (`src/Testing/`, since 1.5.0)

Specified in [`specs/004-paratest-isolation/spec.md`](../004-paratest-isolation/spec.md).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Testing/Env/PidPathEnvVarProcessor.php` | `pid_path` env var processor | FR-PID-001 |
| `Testing/Pid/StalePidPathsCommand.php` | `bin/clean-stale-pid-paths` | FR-PID-002 – FR-PID-004 |

## Front-end and docs gates (`src/Gate/Svg/`, `src/Gate/Assets/`, `src/Gate/DocLinks/`, `resources/make/`, since 1.6.0)

Specified in [`specs/005-frontend-docs-gates/spec.md`](../005-frontend-docs-gates/spec.md).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Gate/Svg/NoInlineSvgCommand.php` | `bin/check-no-inline-svg` | FR-SVG-001, FR-SVG-002, FR-SVG-003 |
| `Gate/Assets/AssetBudgetCommand.php` | `bin/check-asset-budgets` | FR-AB-001, FR-AB-003 |
| `Gate/Assets/AssetBudgetConfig.php` | Budgets config / sizes | FR-AB-001 |
| `Gate/Assets/AssetBudgetException.php` | Errors → exit codes 1 / 2 | FR-AB-003 |
| `Gate/Assets/ViteManifest.php` | Entry + static imports | FR-AB-002 |
| `Gate/DocLinks/DocLinksCommand.php` | `bin/check-doc-links` | FR-DL-001, FR-DL-002, FR-DL-004 |
| `Gate/DocLinks/MarkdownAnchors.php` | GitHub heading slugs / HTML anchors | FR-DL-003 |
| `../resources/make/php-worker-reset.mk` | Makefile snippet | FR-MK-001 |

## Test helpers and CI log tools (`src/Testing/`, `src/Gate/Junit/`, since 1.7.0)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Testing/RouteQueryScalingTrait.php` | Route query budgets / N+1 scaling | FR-QB-004 |
| `Testing/MissingTranslationsTrait.php` | Missing translations of a request | FR-I18N-TEST-001 |
| `Gate/Junit/JunitFailuresCommand.php` | `bin/junit-failures` | FR-JUNIT-001 |

## Test hygiene gates (`src/Gate/Coverage/`, `src/Gate/WallClock/`, since 1.11.0)

Specified in [`specs/006-test-hygiene-gates/spec.md`](../006-test-hygiene-gates/spec.md); also changes `Gate/ModuleBoundary/ModuleBoundaryConfig.php` / `ModuleBoundaryChecker.php` (FR-MB-DECL-001) and `Gate/Assets/AssetBudgetConfig.php` / `AssetBudgetCommand.php` (FR-AB-WARN-001).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Gate/Coverage/CoverageAnnotationsCommand.php` | `bin/check-coverage-annotations` | FR-COVA-001 – FR-COVA-003 |
| `Gate/WallClock/WallClockScanner.php` | PHP / JS wall-clock detection | FR-WC-001, FR-WC-002, FR-WC-003 |
| `Gate/WallClock/WallClockFixturesCommand.php` | `bin/check-wallclock-fixtures` | FR-WC-004, FR-WC-005 |

## Coverage tools and module-boundary layers (since 1.12.0)

Coverage resume is specified in [`specs/008-coverage-resume/spec.md`](../008-coverage-resume/spec.md) (008 FR-001…FR-006) and layer rules in [`specs/007-module-boundary-layers/spec.md`](../007-module-boundary-layers/spec.md) (007 FR-001…FR-005).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Gate/Coverage/CoverageGapsCommand.php` | `bin/coverage-gaps` | FR-GATE-COV-005 |
| `Gate/Junit/SlowestTestsCommand.php` | `bin/slowest-tests` | FR-JUNIT-002 |
| `Gate/Coverage/Resume/CoverageFormat.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/Coverage/Resume/CoverageResumeCommand.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/Coverage/Resume/JunitTests.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/Coverage/Resume/LoadedCoverage.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/Coverage/Resume/PerTestCoverage.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/Coverage/Resume/PhpSkeleton.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/Coverage/Resume/ResumeDecision.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/Coverage/Resume/ResumeOptions.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/Coverage/Resume/ResumePlanner.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/Coverage/Resume/ResumeState.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/Coverage/Resume/Snapshot.php` | `bin/coverage-resume` | FR-COVR-001 (008 FR-001…FR-006) |
| `Gate/ModuleBoundary/LayerBaseline.php` | Module-boundary layers | FR-GATE-MB-009 (007 FR-001…FR-005) |
| `Gate/ModuleBoundary/LayerChecker.php` | Module-boundary layers (1.15: `{context}` placeholder and `@enforce` / `@warn` / `@all` context selectors) | FR-GATE-MB-009 (007 FR-001…FR-006) |
| `Gate/ModuleBoundary/LayerConfig.php` | Module-boundary layers (1.15: `{context}` placeholder and `@enforce` / `@warn` / `@all` context selectors) | FR-GATE-MB-009 (007 FR-001…FR-006) |
| `Gate/ModuleBoundary/LayerRule.php` | Module-boundary layers (1.15: `{context}` placeholder and `@enforce` / `@warn` / `@all` context selectors) | FR-GATE-MB-009 (007 FR-001…FR-006) |
| `Gate/ModuleBoundary/LayerViolation.php` | Module-boundary layers | FR-GATE-MB-009 (007 FR-001…FR-005) |
| `Gate/ModuleBoundary/ReferenceExtractor.php` | Module-boundary layers | FR-GATE-MB-009 (007 FR-001…FR-005) |

## Demo-lock, translation and Twig gates, concurrency and worker test helpers (since 1.14.0)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Gate/DemoLock/DemoLockCommand.php` | `bin/check-demo-lock`: each `demo/<name>/composer.lock` satisfies the bundle's `require` | FR-GATE-DL-001 |
| `Gate/DemoLock/ConstraintMatcher.php` | Composer constraint matcher without `composer/semver` | FR-GATE-DL-001 |
| `Gate/Translation/KeyParityCommand.php` | `bin/check-translation-key-parity`: same key set across locales, Twig literal keys exist (REQ-I18N-002) | FR-GATE-I18N-001 |
| `Gate/Twig/NoRawHtmlFormCommand.php` | `bin/check-no-raw-html-form`: no raw `<form>` / `<input>` markup in views (REQ-TWIG-005) | FR-GATE-TWIG-001 |
| `Gate/Twig/TwigExtraCommand.php` | `bin/check-twig-extra`: `twig/extra-bundle` ready in the package and the demos (REQ-TWIG-004) | FR-GATE-TWIG-002 |
| `Gate/Twig/TemplateFiles.php` | Finds the Twig files of a checkout for the Twig gates | FR-GATE-TWIG-001, FR-GATE-TWIG-002 |
| `Testing/Concurrency/RetainingRepositoryFactory.php` | Repository factory keeping one repository per manager, for reset tests | FR-TEST-CONC-001 |
| `Testing/Concurrency/SecondConnection.php` | Second database session in its own process for two-connection race and deadlock tests | FR-TEST-CONC-001 |
| `Testing/Concurrency/TestManagerRegistry.php` | Minimal `ManagerRegistry` whose `resetManager()` builds a new manager on the same connection | FR-TEST-CONC-001 |
| `Testing/SqliteManagerRegistry.php` | Real `ManagerRegistry` over in-memory SQLite managers | FR-TEST-CONC-001 |
| `Testing/WorkerMemoryAssertions.php` | Heap-growth assertions over one kept-alive kernel | FR-TEST-WORKER-001 |
| `Testing/RecordingLogger.php` | PSR-3 logger keeping every record for assertions | FR-TEST-HELP-001 |
| `Testing/TwigPathsPassTestCase.php` | Contract test case of a bundle's `TwigPathsPass` | FR-TEST-HELP-001 |
| `Testing/ConfigurationThreadStackTestCase.php` | Loads, builds and processes every configuration class with the FrankenPHP thread stack cap | FR-TEST-STACK-001 |
| `Testing/ConfigurationThreadStack.php` | What the child process computes about a configuration class | FR-TEST-STACK-001 |
| `Gate/Filesystem/UnreadableDirectory.php` | Names the first unreadable directory in a directory-walk error message (PHP 8.6 dropped the path from the iterator's message) | FR-GATE-FS-001 |

## Coverage summary

| Category | Files | Mapped |
| --- | ---: | ---: |
| Composer plugin entry (`src/`) | 1 | 1 |
| Process runner (`src/Process/`, `@internal`) | 2 | 2 |
| PHP-CS-Fixer custom fixers (`src/PhpCsFixer/Rules/`) | 3 | 3 |
| PHP-CS-Fixer set registry (`src/PhpCsFixer/Set/`) | 1 | 1 |
| Rector custom rules (`src/Rector/Rules/`) | 5 | 5 |
| Rector set registry (`src/Rector/Set/`) | 1 | 1 |
| Maintainer placeholders & docs (`src/**`) | 4 | 4 |
| Gate scripts and query budgets (`src/Gate/`, `src/Testing/`, since 1.2.0) | 17 | 17 |
| Release guards (`src/Gate/Release/`, since 1.3.0) | 2 | 2 |
| ParaTest isolation (`src/Testing/`, since 1.5.0) | 2 | 2 |
| Front-end and docs gates (`src/Gate/Svg/`, `src/Gate/Assets/`, `src/Gate/DocLinks/`, `resources/make/`, since 1.6.0) | 7 | 7 |
| Test helpers and CI log tools (`src/Testing/`, `src/Gate/Junit/`, since 1.7.0) | 3 | 3 |
| Test hygiene gates (`src/Gate/Coverage/`, `src/Gate/WallClock/`, since 1.11.0) | 3 | 3 |
| Coverage tools and module-boundary layers (since 1.12.0) | 19 | 19 |
| Demo-lock, translation and Twig gates, concurrency and worker test helpers (since 1.14.0; `Gate/Filesystem/` after 1.15.0) | 16 | 16 |
| **Total `src/` artifacts** | **86** | **86** |
