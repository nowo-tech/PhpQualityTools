# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Table of contents

- [[Unreleased]](#unreleased)
- [[1.16.0] - 2026-12-01](#1160---2026-12-01)
- [[1.15.0] - 2026-11-23](#1150---2026-11-23)
- [[1.14.0] - 2026-11-21](#1140---2026-11-21)
- [[1.13.0] - 2026-11-15](#1130---2026-11-15)
- [[1.12.0] - 2026-11-10](#1120---2026-11-10)
- [[1.11.0] - 2026-11-05](#1110---2026-11-05)
- [[1.10.1] - 2026-11-04](#1101---2026-11-04)
- [[1.10.0] - 2026-11-04](#1100---2026-11-04)
- [[1.9.0] - 2026-10-31](#190---2026-10-31)
- [[1.8.1] - 2026-10-22](#181---2026-10-22)
- [[1.8.0] - 2026-10-21](#180---2026-10-21)
- [[1.7.0] - 2026-10-18](#170---2026-10-18)
- [[1.6.1] - 2026-10-18](#161---2026-10-18)
- [[1.6.0] - 2026-10-17](#160---2026-10-17)
- [[1.5.0] - 2026-10-16](#150---2026-10-16)
- [[1.4.0] - 2026-10-15](#140---2026-10-15)
- [[1.3.0] - 2026-10-14](#130---2026-10-14)
- [[1.2.0] - 2026-10-13](#120---2026-10-13)
- [[1.1.0] - 2026-10-13](#110---2026-10-13)
- [[1.0.21] - 2026-10-09](#1021---2026-10-09)
- [[1.0.20] - 2026-10-09](#1020---2026-10-09)
- [[1.0.19] - 2026-10-09](#1019---2026-10-09)
- [[1.0.18] - 2026-09-27](#1018---2026-09-27)
- [[1.0.17] - 2026-08-24](#1017---2026-08-24)
- [[1.0.16] - 2026-08-19](#1016---2026-08-19)
- [[1.0.15] - 2026-08-04](#1015---2026-08-04)
- [[1.0.14] - 2026-07-29](#1014---2026-07-29)
- [[1.0.13] - 2026-07-16](#1013---2026-07-16)
- [[1.0.12] - 2026-07-09](#1012---2026-07-09)
- [[1.0.11] - 2026-04-15](#1011---2026-04-15)
- [[1.0.10] - 2025-03-06](#1010---2025-03-06)
- [[1.0.9] - 2024-12-19](#109---2024-12-19)
- [[1.0.8] - 2024-12-19](#108---2024-12-19)
- [[1.0.7] - 2024-12-19](#107---2024-12-19)
- [[1.0.6] - 2024-12-19](#106---2024-12-19)
- [[1.0.5] - 2024-12-19](#105---2024-12-19)
- [[1.0.4] - 2024-12-19](#104---2024-12-19)
- [[1.0.3] - 2024-12-19](#103---2024-12-19)
- [[1.0.2] - 2024-12-18](#102---2024-12-18)
- [[1.0.1] - 2024-12-XX](#101---2024-12-xx)
- [[1.0.0] - 2024-12-11](#100---2024-12-11)

## [Unreleased]

### Changed

- Dependency updates (2026-12) and the code/test fixes the new tool versions require; no runtime change.

## [1.16.0] - 2026-12-01

### Added

- **`bin/proc-kill`** (POSIX sh): a portable `pkill -f` for images without procps. Scans `/proc/<pid>/cmdline` for
  literal patterns, sends TERM, KILL after `--grace` / `PROC_KILL_GRACE` seconds (default 5, capped at 30;
  `--no-kill`: TERM only; each command line re-read before KILL), re-scans up to three times, and exits `1` when
  something matching is left (zombies count as stopped). Never matches PID 1, its own shell and ancestors, or any
  other guard or kill by argv (argv[0]/argv[1] named `memory-guard` / `proc-kill`, or a stdin-form
  `sh -s -- -- …` kill; a suite path merely containing those words is still a target); refuses patterns shorter than 4 characters or found in shell / PHP / init
  command lines unless `--force`; `--check` validates only, `--dry-run` lists matches. Always ends with
  `proc-kill: done rc=N` on stderr; exits `1` without `tr` / `sleep`. Runs inside a container piped over stdin
  (`sh -s -- -- <pattern> < bin/proc-kill`).
- `memory-guard --kill-exec '<prefix>' --kill-match <pattern>` (repeatable): stops the suite's processes inside the
  container with proc-kill over stdin (no procps, no vendor mount needed). Now the documented recommended form, e.g.
  `--kill-exec 'docker compose exec -T php' --kill-match paratest`. Patterns are validated before the suite starts; a
  missing `proc-kill: done` line (stdin never reached the container, e.g. `docker exec` without `-i`) is a failure;
  `--kill-exec host` (warned) runs it on this machine, an empty prefix is refused. `MEMGUARD_KILL_TIMEOUT` (90 s)
  bounds the kill command with `timeout`.

### Fixed

- `memory-guard`: a failing `--kill` command was silent. With an image without procps,
  `--kill 'docker compose exec -T php pkill -f paratest'` exited 127, the suite failed, and ParaTest kept running in
  the container (outside the heavy lock, sharing cache directories with later runs). The kill's output is now shown,
  a non-zero kill exit is reported as an error with a hint, and memory-guard exits `3` (still non-zero; was the
  suite's code). At start, a `--kill '<prefix> pkill …'` / `pgrep` whose prefix cannot find the tool prints a warning
  (`MEMGUARD_PREFLIGHT=0` skips the check; only none / `env` / `docker exec` / `docker compose … exec` prefixes are
  run, under `timeout`). pkill's exit 1 ("no process matched") counts as success.
- Docs and the `heavy.mk` / `test-coverage` recipes use `--kill-exec … --kill-match paratest`; the old `pkill` pattern
  is documented as needing procps in the image.

### Changed

- Dev: `composer.lock` refreshed (`composer update --with-all-dependencies`); `composer audit` was reporting Symfony and Twig advisories against the locked dev dependencies. Not shipped (library locks are dev-only).

- Docs: the baseline code inventory maps `Gate/Filesystem/UnreadableDirectory.php` (added after 1.15.0) to the new FR-GATE-FS-001; 86/86 `src/` artifacts mapped (REQ-SPECKIT-001, REQ-SPECKIT-003).
- PHP 8.6: `composer.json` allows PHP below 8.7 (was below 8.6). CI adds a forward-compatibility workflow with a
  PHP 8.6 cell and a Symfony 8.2 cell (both stable, no allowed failures).
- PHP 8.6: a test class constant named `NAMESPACE` is renamed (PHP 8.6 deprecates `namespace` as a class constant
  name).
- PHP 8.6: the Twig, wall-clock and coverage-annotation gates name the unreadable directory again. PHP 8.6 dropped
  the path from the directory iterator's error, so the first unreadable directory under the scanned paths is appended.

[1.16.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.16.0

## [1.15.0] - 2026-11-23

### Added

- `check-module-boundaries` (`layers`): a `{context}` placeholder in the `names` / `allow` of `forbid_names` rules (and in `domain_allow`), expanded to the context of the file being checked, so one rule such as `allow: ['App\{context}\Domain\', 'App\Shared\Domain\']` covers every bounded context instead of one rule per context.
- `check-module-boundaries` (`layers`): a context selector for a rule's `contexts`: `'@enforce'`, `'@warn'` or `'@all'`, read from each context's mode, so a module moved to `enforce` is covered without editing the rule. The explicit list of context names still works.
- Config validation: an unknown selector, a selector inside a list, an unknown placeholder (only `{context}` exists), or `{context}` with no context declared fails with a clear message (exit 2). Existing configs, findings, baseline keys and `--strict-baseline` are unchanged (see `docs/USAGE.md`).

### Changed

- Dev: Igor 0.11 (REQ-CS-008) — the `src/Testing` helpers and the `resources/testing` subprocess scripts carry documented `@igor-ignore` comments (false positives: test-support code, never run in a worker). `igor-php/igor-php` accepts `^0.11.0` (supersedes #85).
- `rector.php`: `InlineIfToExplicitIfRector` is skipped for `SecondConnection` (the explicit `if` adds failure-path statements that break the 100% coverage gate). No code change.

### Fixed

- Rector (`make rector-dry` failed on 6 files): `::class` instead of class-name strings, a De Morgan simplification in `TemplateFiles`, an arrow function in a test, and the private helpers `fail()` and `assertSingleLine()` of `SecondConnection` are instance methods. No public API or behaviour change.

[1.15.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.15.0

## [1.14.0] - 2026-11-21

Target 1.14.0 (minor, additive). Shared test helpers and repository checks that bundles used to copy from each other;
every addition is opt-in. See [Usage → Shared test helpers](USAGE.md#shared-test-helpers-since-1140) and
[Usage → Bundle repository checks](USAGE.md#bundle-repository-checks-since-1140).

### Added

- **`Testing\ConfigurationThreadStackTestCase`** (+ `Testing\ConfigurationThreadStack`, `resources/testing/configuration-thread-stack.php`):
  every configuration class must load, build, process its defaults and dump its references, and every source file must
  compile, in a PHP child process whose stack is capped at a FrankenPHP thread on Alpine (512 KiB). Derived from the most
  complete copy (several configuration classes per test case, required keys without defaults compared by message).
- **`Testing\WorkerMemoryAssertions`** (`sample`, `median`, `growth`, `collectedMemory`, `assertFlat`): flat-memory assertions
  over many requests through one kept-alive kernel, last sample minus first by default (as the copies), with an explicit
  median-halves mode (`medians: true`).
- **`Testing\RecordingLogger`**: in-memory PSR-3 logger with `messages()`, `levels()`, `lines()`, `recordsWithLevel()`,
  `has()`, `contextValues()` (objects that are not stringable appear as their type), `dump()` and `clear()`.
- **`Testing\SqliteManagerRegistry`**: a real `ManagerRegistry` over in-memory SQLite entity managers (one connection per
  manager, `resetManager()` keeps the connection, optional `loadClassMetadata` listeners, native lazy objects on PHP 8.4+).
- **`Testing\TwigPathsPassTestCase`**: the contract of a bundle's `TwigPathsPass` (loader lookup through alias chains,
  override directory prepended only when it exists, bundle views added last).
- **`Testing\Concurrency\SecondConnection`** (+ `resources/testing/second-connection.php`), **`RetainingRepositoryFactory`**
  and **`TestManagerRegistry`**: helpers for two-connection race and load tests (second session with `SQL` / `VAL` /
  `SLEEP` commands and bounded lock waits; repositories kept across manager resets; a registry whose reset builds a new
  manager on the same connection).
- **`bin/check-demo-lock`**: fails when a `demo/*/composer.lock` does not satisfy the bundle's own `composer.json` `require`
  (PHP port of a Python script; Composer-style caret / tilde / wildcard / `||` constraints without `composer/semver`).
- **`bin/check-no-raw-html-form`** (REQ-TWIG-005), **`bin/check-twig-extra`** (REQ-TWIG-004, optional `--forbid-raw`) and
  **`bin/check-translation-key-parity`** (REQ-I18N-002 plus the Twig usage check): PHP ports of the shell and Python
  repository scripts, with the options their variants needed. `check-no-raw-html-form` is strict by default (exceptions
  are opt-in: `--allow-form-themes`, `--allow-themes`, `--allow-ignore-marker`, `--allow`) and exits 2 when there is no
  Twig file to scan; `check-translation-key-parity` fails when catalogues exist without the reference locale and reads
  `.yml`; invalid JSON, an empty `--only=` and a missing `--forbid-raw` directory exit 2.
- `check-no-raw-html-form` reads only `src/Resources/views` and the `templates` directories of the demos (never the git-ignored
  container data folders), accepts `--allow=<glob>`, and exits 2 on an unreadable directory; `check-translation-key-parity`
  exits 2 when an explicit `--dir` / `--domain` points at a missing translations directory.
- `SecondConnection` passes the database URL to its helper process through the environment and rejects multi-line SQL.

### Changed (dev dependencies)

- `require-dev`: `doctrine/orm` ^3.0, `psr/log` ^3.0, `symfony/config` and `symfony/dependency-injection` (the helpers are
  tested against them); `suggest` lists the library each helper needs.

### Changed (tests)

- `phpunit.xml.dist` sets `SYMFONY_DEPRECATIONS_HELPER=max[direct]=0` (REQ-SF-005).

### Documentation

- Spec Kit baseline maps all 70 tracked `src/` files (coverage resume, coverage gaps, slowest tests, module-boundary layers); `spec.md` gains FR-GATE-COV-005, FR-JUNIT-002, FR-COVR-001, FR-GATE-MB-009 and FR-BIN-001 (REQ-SPECKIT-001/003).
- Tables of contents in `docs/INSTALLATION.md`, `docs/CONFIGURATION.md`, `docs/RELEASE.md`; `docs/SPEC-KIT.md` TOC lists the `###` sections (REQ-DOCS-005). `docs/RELEASE.md` names the current release.

### Changed (tooling)

- Makefile: `test-coverage-100` (alias `coverage-check`) runs `composer test-coverage-100` and fails below 100%; `release-check` uses it (REQ-TEST-006).

[1.14.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.14.0

## [1.13.0] - 2026-11-15

Target 1.13.0. Requested by Symfony Beacon (owner-approved): extend the release gate's coverage resume (decision
D-20261112-04, tests-only fixes) to small `src/` fixes, so a failed coverage gate fixed by a few lines no longer costs a
full run of 70–90 minutes. Opt-in: nothing changes until a host calls `bin/coverage-resume` or includes
`coverage-resume.mk`. See [Usage → `coverage-resume`](USAGE.md#coverage-resume-since-1130) and spec
[`specs/008-coverage-resume`](../specs/008-coverage-resume/spec.md).

### Added

- **`bin/coverage-resume`** (`plan`, `merge`, `save`, `status`, `forget`): after a coverage run, reruns only the test
  files a small change can affect and merges them into the kept run, from PHPUnit's per-test coverage
  (`--coverage-php`; php-code-coverage up to 11 and the serialized format of PHPUnit 12+).
  - Selection: tests that executed any line of a changed source file, tests of subclasses / implementations / trait
    users (transitively), test files naming a changed class (data providers run outside coverage), test files with
    no recorded line, changed / new / failed test files and `--always` gate tests.
  - Merge: drops the kept data of the changed source files **and every contribution of the rerun and deleted test
    classes on every file**, so a line only a rerun test reached before is uncovered, as in a full run; the merged
    `--coverage-php` file and Clover report are written by php-code-coverage itself.
  - Full suite instead (reasons printed) for: a new, deleted or renamed source file; a change outside function bodies
    (signature, constant, property default, attribute, doc comment, import, inheritance, generator); a changed
    function without an executable line in the kept run; DI / kernel / bundle / migrations / fixtures paths
    (`--full-glob`); any change outside the source and test directories (configuration, Composer files, installed
    packages, `.env*`, PHPUnit configuration…) or to a non-test file under the test directories; more than 10 source
    files (`--max-src-files`); another PHP, PHPUnit, php-code-coverage version or driver; and the marker policy: once
    a resumed run passed since the last full run (`--max-green-resumes=1`), or after 5 chained resumes, the next run
    is the full suite. `--force-full`, `FORCE_COVERAGE=1` or `COVERAGE_RESUME=0` force it (nightly / pre-release CI).
  - Changes are detected by file content, not by commit, so the fix-below-the-release-commit flow still resumes.
  - `status` prints the stamp of the last **saved** run (`coverage: full` or `coverage: resumed (k test files, m
    source files)`) only while it passed and the files are those it ran on; a plan never writes it.
  - A kept run whose tests failed runs the full suite, whatever the PHPUnit configuration: data provider errors,
    runner warnings and `failOn*` issues are not in the JUnit log, so they may sit next to the failing test cases in
    a file that is not rerun. `--trust-junit-failures` reruns only the failing files instead (never when the log
    names no failing test case). A run that failed only the coverage gate is not concerned. `save` takes the tests'
    status (`--tests-status`) apart from the overall one.
  - A test file that uses another test file's result (`#[DependsExternal]`, `#[DependsOnClass]`, cross-file
    `#[Depends]`, `@depends Other::test`) means the full suite on every resume, test-only included: rerun without its
    producer, PHPUnit skips the consumer and the run stays green. As a safety net, `merge` asks for the full suite
    (exit 3) when a test case the kept run ran, not skipped, comes back skipped in the rerun; the state keeps the
    skipped test cases for that.
  - On a source resume, test files the per-test data cannot attribute are always rerun: coverage metadata
    (`CoversClass`, `@covers`…, grouped attributes and their imports included, aliased too, also in a group `use`,
    which filters php-code-coverage's per-test data), `setUpBeforeClass()`, subprocesses
    (`Process::fromShellCommandline()`, `PhpProcess` and backticks included).
  - A changed function body that no test of the kept run executed (bootstrap, extension, warm-up code) means the full
    suite.
  - State files are written through a rename; `state.json` records the sha1 of `coverage.cov` and a mismatch is
    refused; counters out of range are refused; the recipe holds a per-project `flock`.
  - Documented as a fast pre-check, not a proof: the residual-risk list (static state and order, providers through a
    wrapper, base-class `setUpBeforeClass()`, `tearDownAfterClass()`, subprocesses through helpers or an aliased
    `Process`, cross-file dependencies through base classes or `@depends clone`, cached values) and "never restore the state directory from a shared CI cache".
- **`resources/make/coverage-resume.mk`**: target `php-coverage-resume` for `RELEASE_PHASES` (plan, run the host's
  files or full target, merge, gate, keep, stamp in `$(COVERAGE_RESUME_STAMP)` for the `release-check OK` line);
  optional history rule `COVERAGE_RESUME_MAX_COMMITS`; `coverage-resume-forget`.
- **`assert-release-proof`**: shows a `release-check coverage: …` line of the tag message with the result (the proof
  line itself is unchanged); `--require-coverage=full` also requires `release-check coverage: full`, recommended for
  deploy guards (a resumed run is a pre-check, not a proof).

### Tests

- One fixture per fallback rule, the stale-line merge, both data formats (the installed php-code-coverage and the
  PHPUnit 12+ payload with test doubles), the Makefile snippet with a stub, and an end-to-end run on a sample project
  (full run, source change, resume; the merged Clover report equals a full run's), and the audit QF scenarios end to
  end (`#[CoversClass]` callers and stale merged coverage, failOnDeprecation / setUpBeforeClass / data provider
  failures of the kept run, a body only the bootstrap runs) and the audit QF-2 ones (a real failure next to a provider
  error, grouped coverage attributes, a test-only `DependsExternal` producer) and QF-3 (a `DependsExternal` /
  `DependsOnClass` consumer that runs the changed code or was edited, a consumer the text rule misses caught by the
  merge, an aliased coverage attribute in a group `use`). Checked by hand on PHPUnit 13.4 / php-code-coverage 14.5
  too.

- CI: the coverage run is now `composer test-coverage-100` (new script, `.scripts/check-coverage.php`), so a pull request that drops statement or element coverage below **100%** fails the build; before, nothing in CI checked a threshold. The suite is already at 100%.

[1.13.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.13.0

## [1.12.0] - 2026-11-10

Layer rules per context in `check-module-boundaries`, requested by Symfony Beacon spec 225
(incremental DDD migration, step 0, T002). Opt-in: a map without a `layers` section behaves exactly as in 1.11.0. See
[UPGRADING](https://github.com/nowo-tech/PhpQualityTools/blob/v1.12.0/docs/UPGRADING.md#to-1120), [Usage → Layer rules per context](https://github.com/nowo-tech/PhpQualityTools/blob/v1.12.0/docs/USAGE.md#layer-rules-per-context-since-1120)
and spec [`specs/007-module-boundary-layers`](https://github.com/nowo-tech/PhpQualityTools/blob/v1.12.0/specs/007-module-boundary-layers/spec.md).

### Added

- **`check-module-boundaries` `layers` section** (`Gate\ModuleBoundary\LayerConfig`, `LayerChecker`, `LayerRule`,
  `LayerViolation`, `LayerBaseline`, `ReferenceExtractor`): layers inside declared contexts (default `Domain`,
  `Application`, `Infrastructure`, `UI` in `src/<Module>/<Layer>`; directory and namespace mapping configurable,
  globally and per context, several directories per layer), a mode per context (`enforce` fails the run, `warn`
  reports with exit 0) and a configurable rule list. Rule types `forbid_layers` / `allow_layers` (layer to layer, `scope`
  any / same / other context), `forbid_names` (exact, prefix or glob, with `allow`) and `forbid_calls` (`->method(`),
  each with `in` / `not_in` source layers and optional `contexts`. `'@default'` expands to `domain-layer-edges` (Domain
  uses no UI / Infrastructure of any context), `domain-framework-free` (no `Symfony\` / `Doctrine\` in Domain except
  `domain_allow`, default `Doctrine\Common\Collections\`), `ui-no-persistence` (no repositories, `EntityManagerInterface`
  / `ObjectManager` / `ManagerRegistry` in UI) and `flush-in-application` (no `->flush()` outside Application /
  Infrastructure).
- Detection is token based: `use` statements (grouped, aliased, `function` / `const`), fully-qualified names (also
  `::class` and attributes) and qualified names resolved through an imported alias (`use Doctrine\ORM;` +
  `ORM\EntityManagerInterface`) or against the namespace; comments and strings are never read, and files PHP cannot
  compile are still tokenized.
- **Layer baseline** (`layers.baseline`, default `config/quality/module-boundaries-baseline.txt`, or `--baseline`):
  listed findings do not fail; entries that no longer occur are reported, and fail with `--strict-baseline`.
  `--update-baseline` rewrites it: on an existing file it keeps the accepted findings that still occur and lists new
  ones without adding them (`--allow-grow` adds them). The write is atomic (temporary file + rename), only inside the
  project root and never through a symbolic link.

[Unreleased]: https://github.com/nowo-tech/PhpQualityTools/compare/v1.16.0...HEAD

[1.12.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.12.0

## [1.11.0] - 2026-11-05

Minor release: test hygiene gates and budget warnings from the Symfony Beacon 1.122.0 audit (KIT-76).
Every addition is opt-in: nothing runs or changes until a project calls the new scripts or sets the new keys. See
[UPGRADING](UPGRADING.md#to-1110), [Usage → Test hygiene gates](USAGE.md#test-hygiene-gates-since-1110) and spec
[`specs/006-test-hygiene-gates`](../specs/006-test-hygiene-gates/spec.md).

### Added

- **`bin/check-coverage-annotations`** (`Gate\Coverage\CoverageAnnotationsCommand`): fails on line annotations php-code-coverage silently ignores (`// @codeCoverageIgnore because …`, `#` / `/* */` comments, a double space: anything but exactly `// @codeCoverageIgnore[Start|End]`) and on `match (…)` after `?`, `?:`, `??` or `:`, which the coverage driver cannot map (`--no-match` skips that check). Token based; `--paths` (default `src/`), `--exclude`, `--root`.
- **`bin/check-wallclock-fixtures`** (`Gate\WallClock\WallClockFixturesCommand`, `Gate\WallClock\WallClockScanner`): fails on tests and fixtures that read the real clock in files without a frozen one: PHP `new DateTime[Immutable]()` / `new Carbon()` / `date_create()` without an argument or with a relative literal (`today`, `tomorrow`, `+1 day`, `next monday` …), `strtotime('<relative>')`, `time()`, `date()` without a timestamp, `Carbon::now()`; JS / TS `new Date()` in test files. Files that use `MockClock`, `ClockSensitiveTrait` / `mockTime()`, `ClockMock` / `time-sensitive`, `setTestNow()`, fake timers, `mockdate` or Playwright `clock.install()` are skipped; `--frozen-marker` adds project helpers. Inline opt-out `@wallclock-ignore`; ratchet `--baseline` (listed files warn, new files fail, fixed files must leave the list) with `--write-baseline` (inside the project root only, never through a symlink); `--warn-only`. Default path `tests/`. Start an existing suite with `--write-baseline` or `--warn-only`.
- Both new gates fail closed: an unreadable file or directory is `ERROR: cannot read …`, exit 2 (never a silent pass, never an uncaught exception). The wall-clock scan is linear in the file size (matching brackets are indexed once), so deeply nested or unclosed calls cannot stall it.
- **`check-module-boundaries`**: `require_all_declared: true` (or a list of roots) fails when a directory directly under `src/` is not a declared module path (or below one, or ignored). Default `false`.
- **`check-asset-budgets`**: `--warn-at=<percent>` / config key `warn_at` prints `WARN … (94.3% >= 90%)` for checks at or above that share of their budget, still exit 0; above 100 % fails as before. Without it the output is unchanged. Non-finite values (`.nan`) are rejected.

[1.11.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.11.0

## [1.10.1] - 2026-11-04

Patch release. See [UPGRADING](UPGRADING.md#to-1101).

### Fixed

- **`bin/heavy-lock`**: the holder left by a bare `acquire` again drops every caller descriptor above 9 when `acquire` runs under a shell other than `sh`. The holder always runs under `sh`, but whether `bash` had to close those descriptors first was decided from the calling shell: with `bash heavy-lock acquire …` on a host where `sh` is dash (Debian, Ubuntu, and the workspace's `bash docker-heavy-lock.sh acquire`), the dash holder kept them open for its whole life (up to `DOCKER_HEAVY_LOCK_MAXAGE`), so a pipe reader on such a descriptor never saw EOF. The check now asks `sh` itself. Locking was not affected. The vendored workspace copy `tests/Fixtures/heavy-lock/docker-heavy-lock.sh` is regenerated.

### Changed

- **`bin/heavy-lock`**: a queue or lock-file directory refused for being writable by other users (for example one created by an older copy under `umask 002`) now names the exact fix in the message: `run: chmod go-w '<dir>'`.

[1.10.1]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.10.1

## [1.10.0] - 2026-11-04

Multi-slot `heavy-lock` with resource gates and one job per group, interoperable with the workspace `docker-heavy-lock.sh`. See [UPGRADING](UPGRADING.md#to-1100).

### Changed

- **`bin/heavy-lock`**: up to `DOCKER_HEAVY_SLOTS` heavy jobs (default 4) run at once instead of one; slot 1 is `DOCKER_HEAVY_LOCK_DIR`, slot N is `DOCKER_HEAVY_LOCK_DIR.N`. A slot is handed out only while the 1-minute load average is below `DOCKER_HEAVY_MAXLOAD` (default now 10, was 6) and `MemAvailable` is at least `DOCKER_HEAVY_MIN_MEM_MB` (default 6144).
- **`bin/heavy-lock`**: groups — at most one job per group holds a slot. The group is `DOCKER_HEAVY_GROUP`, else the git repository of the current directory (worktrees resolve to the main repository; names in `DOCKER_HEAVY_IGNORE_REPOS` are skipped), else the label prefix before `:`. Tickets record label and group; slot `owner` files add the group as line 5. A holder without a group line is grouped by its PID's working directory, else its label.
- **`bin/heavy-lock`**: queue order — FIFO with priority tickets as before; a later ticket may pass tickets whose group is busy, and may take slots 2..N past tickets of older single-slot copies (no group line).
- **`bin/heavy-lock`**: `release [<pid>]` frees the slot held by `<pid>` (default: the parent process; `run` passes its own PID), else the oldest slot held without a PID. Output of `acquire`, `release` and `status` now names the slot and group; `status` also shows the memory gate.
- **`resources/make/heavy.mk`**: `heavy-<target>` and `heavy-status` use the slots and groups.
- **`bin/heavy-lock`**: mutual exclusion is now kernel locks (`flock(1)`, required by `run` and `acquire`): a job holds a lock on its group's file and one on a slot's file in the new `DOCKER_HEAVY_GROUP_DIR` (default `/tmp/docker-heavy.group`) for its whole life, so one job per group is guaranteed and a killed job (SIGKILL, OOM) frees both at once; there is no stale-holder logic for them. The queue only orders waiters. A bare `acquire` is kept by a background holder until `release`, until `DOCKER_HEAVY_LOCK_PID` exits, or for `DOCKER_HEAVY_LOCK_MAXAGE`.
- **`bin/heavy-lock`**: older mkdir-based copies (1.9, the previous workspace script) are honoured both ways: their slot directories with a live holder count as occupied slots of that holder's group, and every holder also creates `$DOCKER_HEAVY_LOCK_DIR(.N)` with its owner file (plus line 6, `run` / `bare:<pid>`) so older copies see it.
- **`bin/heavy-lock`**: a bare `acquire` hands over to its holder with an explicit acknowledgement written after `acquired by …` is printed; a caller that dies or is interrupted before it makes the holder give the slot up at once, and a caller that acknowledged never loses it. The holder keeps none of the caller's descriptors (above 9 through bash on dash) and cleans up its report files.
- **`bin/heavy-lock`**: the queue and lock-file directories are created `0700` and refused when other users can write to them; a live holder keeps its slot even when its slot lock file was unlinked (e.g. by a `/tmp` cleaner).
- **`bin/heavy-lock`**: every slot in use counts, whatever the local `DOCKER_HEAVY_SLOTS`; that setting only limits the slots this copy takes.
- **`bin/heavy-lock`**: an unknown load average or `MemAvailable` keeps the gates closed (set `DOCKER_HEAVY_MIN_MEM_MB=0` where `/proc/meminfo` is missing); invalid numbers in the `DOCKER_HEAVY_*` variables fall back to their defaults with a warning; `release <pid>` for a PID that holds nothing frees nothing; `release` of a `run` job is a no-op (it releases by ending).
- The workspace helper `docker-heavy-lock.sh` is now generated from `bin/heavy-lock` (vendored as `tests/Fixtures/heavy-lock/docker-heavy-lock.sh`, run by the interop tests).

### Security

- **`bin/heavy-lock`**: control characters (CR, LF, ESC, ...) in labels and groups are replaced before they are written, so a multi-line label can no longer shift the owner file and get a live holder removed; PID and epoch lines are validated (PIDs above 1 only; `EPERM` counts as alive) and never reach shell or awk arithmetic, so a forged owner file cannot run commands where `/bin/sh` is bash; threshold variables are passed to awk with `-v`.
- **`bin/heavy-lock`**: only the current user's legacy directories are removed, and only those that hold nothing but their `owner` file (a lock directory pointed at real data is no longer deleted); `status` and waiters only prune files named like tickets; queue and lock-file directories that are symlinks or another user's are refused, lock files that are symlinks or another user's are never opened, and the stale log is never written through a symlink (pre-existing since 1.9.0).
- **`resources/make/heavy.mk`**: the label and target reach the shell in single quotes, so a checkout directory, `HEAVY_LOCK_LABEL` or `T` holding `$(...)` or backticks no longer runs commands (pre-existing since 1.9.0).

[1.10.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.10.0

## [1.9.0] - 2026-10-31

Developer tooling: heavy-lock (shared machine-wide FIFO lock), release-phase runner, memory-guard, changed-src-tested gate, coverage-gaps and slowest-tests bins plus make snippets. See [UPGRADING](UPGRADING.md#to-190).

Developer tooling for long gates on shared machines (from Symfony Beacon, KIT-58). No change to the existing bins or snippets.

### Added

- **`bin/heavy-lock`** (POSIX sh): machine-wide FIFO lock for heavy jobs — `acquire <owner>` / `release` / `status` / `run <owner> <cmd>` (always releases, keeps the exit code); takes the lock only below a 1-minute load average (`DOCKER_HEAVY_MAXLOAD`, default 6), removes holders whose PID is gone (or without PID after `DOCKER_HEAVY_LOCK_MAXAGE`), priority tickets (`DOCKER_HEAVY_PRIORITY=1`), reentrant through `DOCKER_HEAVY_LOCK_HELD`. Same directories and variables as the workspace `docker-heavy-lock.sh`, so both share one lock.
- **`bin/memory-guard`** (POSIX sh): runs a suite, samples load / `MemAvailable` / the largest test processes every `MEMGUARD_INTERVAL` seconds and stops it (after a `--kill` command) below `MEMGUARD_MIN_MB` (default 4096); `MEMGUARD=0` or no meminfo runs unguarded. From Beacon's `scripts/memory-guard.sh`.
- **`bin/release-phase`** (POSIX sh): one phase of a multi-phase gate with its log in `RELEASE_PHASE_DIR` (default `var/quiet/release`) and an `OK` / `FAIL` line in `summary.txt`, printed (title `RELEASE_PHASE_TITLE`) when a phase fails; `--reset`, `--summary`. From Beacon's `scripts/release-phase.sh`.
- **`bin/check-changed-src-tested`** (POSIX sh + git): source classes changed since the last tag (`--base`, `COVERAGE_HINT_BASE`, `BASE`) that no test names; `--src` / `--tests` like `changed-tests`; hint (exit 0) unless `--strict`. From Beacon's `scripts/check-changed-src-tested.sh`.
- **`bin/coverage-gaps`** (`Gate\Coverage\CoverageGapsCommand`): files below 100 % of a Clover or LCOV report (detected from the content) with their uncovered lines as ranges, `--strip-prefix` (default the current directory). Exit 0 covered, 1 gaps listed, 2 error. From Beacon's `scripts/coverage-gaps.php`.
- **`bin/slowest-tests`** (`Gate\Junit\SlowestTestsCommand`): slowest test files of a JUnit log (default `var/coverage/junit.xml`), times summed per file, `--limit` (default 20), `--strip-prefix`. From Beacon's `scripts/slowest-tests.php`.
- **Makefile snippets** `resources/make/heavy.mk` (`heavy-<target>` through the lock, skipped on CI or with an empty `HEAVY_LOCK`; `heavy-status`; `MEMORY_GUARD`, `HEAVY_PROCESSES`), `resources/make/quiet.mk` (`quiet T=<target>`, `test-changed` with `QUALITY_PHP_EXEC` / `TEST_CHANGED_PHPUNIT`) and `resources/make/release-phases.mk` (`release-phases` over `RELEASE_PHASES` with per-phase `RELEASE_PHASE_FLAGS_<name>`, `check-changed-src-tested`, `coverage-gaps`, `test-slowest`).
- [Usage → Developer tooling for long gates](USAGE.md#developer-tooling-for-long-gates-since-190).

[1.9.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.9.0

## [1.8.1] - 2026-10-22

Wave-2 REQ compliance: full release-check chain with open-PR and Igor gates, Rector on PHP 8.2, pinned CI matrix. See [UPGRADING](UPGRADING.md#to-181).

### Changed

- `release-check` starts with `ensure-up` and runs `check-open-prs` (new `.scripts/check-open-prs.sh`) and `igor` (REQ-MAKE-002, REQ-CS-008, REQ-REL-003); Igor now also audits `src/Gate` and `src/Testing` (canonical excludes).
- Rector uses the PHP 8.2 sets (package floor) with at most 2 workers (REQ-CS-003, REQ-SF-001).
- CI: Symfony 8.0 cell dropped (end of maintenance, advisories) and every `symfony/*` dev package pinned to the cell minor (REQ-SF-002).
- `composer.json`: author e-mail `@nowo.tech`, keywords trimmed to 10 (REQ-PKG-004).
- Docs: coverage-ignore justification in README (REQ-TEST-003); AI-audit row in the 12.4.1 checklist (REQ-SEC-002).
- Rector PHP 8.2 findings applied (`readonly` value objects in `Gate/`); `@igor-ignore` reasons on the CLI gate and PHPUnit helper state (never worker services).
- `.scripts/check-no-cursor-coauthor.sh` accepts git worktrees (REQ-GIT-001).

[1.8.1]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.8.1

## [1.8.0] - 2026-10-21

Quiet gate runs and focused test runs. See [UPGRADING](UPGRADING.md#to-180).

### Added

- **`bin/quiet-run`** (POSIX sh + awk, runs on hosts without PHP): `quiet-run [options] <log> -- <command>` writes the command's full output to `<log>` (directory created; ANSI CSI / OSC / charset codes and carriage-return progress redraws stripped) and prints a summary: `OK <label> (<s>s)` plus the key result lines (`--summary` / `$QUIET_SUMMARY`, at most `--summary-lines` / `$QUIET_SUMMARY_LINES`, default 15), or `FAIL <label> (<s>s, exit <code>)`, the failed make targets, the failed PHPUnit tests of every `*junit*.xml` written during the run (`--junit-dir` / `$QUIET_JUNIT_DIRS`, default `var build` and the log's directory; `--junit-cmd` / `$QUIET_JUNIT_CMD`, e.g. through `docker compose exec`) and the last `--context` / `$QUIET_CONTEXT` (default 15) lines before the first error (`--error` / `$QUIET_ERROR`). `--label` / `$QUIET_LABEL`. Exits with the command's exit code (2 on a usage error). Generalises Symfony Beacon's `scripts/quiet-run.sh`.
- **`bin/junit-failures`** (`Gate\Junit\JunitFailuresCommand`): `junit-failures <junit.xml> [max] [lines]` (or `--max`, `--lines`) prints only the failed / errored tests of a PHPUnit / ParaTest JUnit log — `Class::method (file:line)` and the head of the message — with `--strip-prefix` (default the current directory). Exit 0 none failed (nothing printed), 1 failures listed, 2 usage error or missing / unreadable log. From Beacon's `scripts/junit-failures.php`.
- **`bin/changed-tests`** (POSIX sh + git): lists the test files changed since `--base` / `$BASE` (default the last tag) — committed, staged, working-tree and untracked — plus the test files naming (whole word) a changed or new source class; `--src` / `$CHANGED_TESTS_SRC` (default `src`), `--tests` / `$CHANGED_TESTS_DIRS` (default `tests`), `--suffix` / `$CHANGED_TESTS_SUFFIX` (default `Test.php`); works from any subdirectory. Exit 0 (also for an empty list), 2 on a usage or git error. From Beacon's `scripts/changed-tests.sh`.
- [Usage → Quiet runs and focused test runs](USAGE.md#quiet-runs-and-focused-test-runs-since-180) with `make quiet T=<target>` and `make test-changed` recipes.

[1.8.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.8.0

## [1.7.0] - 2026-10-18

Git hygiene for AI agent co-author trailers and two profiler-based PHPUnit helpers. See [UPGRADING](UPGRADING.md#to-170).

### Added

- **`bin/check-no-agent-coauthor`** (POSIX sh + git + awk, runs on hosts without PHP): fails when a commit reachable from a ref or in a range carries an AI agent attribution trailer (`Co-authored-by`, `Made-with`, `Generated-by`, `Generated-with`, `Assisted-by`, case-insensitive) naming one of `--agents` (default `cursor,claude,copilot,codex,gemini`; also `aider`, `devin`; `$AGENT_COAUTHOR_AGENTS`) or matching `--pattern` (`$AGENT_COAUTHOR_PATTERN`). `--since` / `--since-file` audit only `<sha>..<ref>` when the baseline is an ancestor (older history accepted as-is), `--message-file` checks one message (hooks, PR text). Exit 0 / 1 / 2 (usage or git error). Generalises Symfony Beacon's `check-no-cursor-coauthor.sh` + `check-no-claude-coauthor.sh`.
- **`bin/strip-agent-coauthor`**: commit-msg / prepare-commit-msg hook that removes those trailers (and the blank lines they leave at the end); human co-authors are kept.
- **`bin/install-git-hooks`**: copies the strip hook to `--hooks-dir` (default `.githooks`) as `commit-msg` (`--prepare-commit-msg` too), bakes `--agents` in, sets `core.hooksPath` (`--no-config` to skip); refuses to replace a foreign hook without `--force`.
- **`resources/make/git-hygiene.mk`**: `check-no-agent-coauthor` and `install-git-hooks` targets (`GIT_HYGIENE_REF`, `GIT_HYGIENE_AGENTS`, `GIT_HYGIENE_SINCE_FILE`, `GIT_HYGIENE_HOOKS_DIR`, `GIT_HYGIENE_HOOK_FLAGS`, `GIT_HYGIENE_BIN`).
- **`Testing\RouteQueryScalingTrait`**: route-level query counts from the profiler's `db` collector with a `KernelBrowser` — `measureRouteQueries()`, `assertRouteQueryBudget()` and `assertRouteQueriesIndependentOfRows($client, $path, $seed, small: 5, large: 50, rowMarker: …, tolerance: 0)` (seed `[0, small)`, unmeasured warm-up, measure, seed `[small, large)`, measure; the seed closure gets the ORM entity manager, flushed and cleared). From Beacon's duplicated `assertQueryCountIndependentOfRows()` / `measureQueries()`. Independent of `QueryBudgetTrait`; both can be used together.
- **`Testing\MissingTranslationsTrait`**: `collectMissingTranslations($client, $url)` returns the profiler's missing messages (`DataCollectorTranslator::MESSAGE_MISSING`, unique `locale` / `domain` / `id`) of one request; `assertNoMissingTranslations($client, $url, allowlist: [...])` fails listing them (`"locale domain: id"`, `"domain: id"` or `"id"` entries, trailing `*` prefix) and returns the allowlisted ones. From Beacon's `FormWidgetMissingTranslationsTest`.
- Dev dependencies `symfony/browser-kit` and `symfony/translation` (real-kernel tests of the traits).

[1.7.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.7.0

## [1.6.1] - 2026-10-18

php-worker-reset restarts PHP_WORKER_RESET_EXTRA_SERVICES (e.g. messenger workers) after php. See [UPGRADING](UPGRADING.md#to-161).

### Added

- **`PHP_WORKER_RESET_EXTRA_SERVICES`** in `resources/make/php-worker-reset.mk` (default empty = unchanged behaviour): space-separated Compose services restarted after the PHP service, in the main stack and in the extra stack when it is up, without `cache:clear`, then waited for like the PHP service (`healthy`, or at once without a healthcheck). For workers that share `var/cache` with PHP (e.g. Messenger consumers): a worker still holding the old container would rebuild the cache after the clear with unresolved `%parameters%` (e.g. `url_generating_routes.php`), causing intermittent 500s. A failed restart fails the target in the main stack and is ignored in the extra stack.

[1.6.1]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.6.1

## [1.6.0] - 2026-10-17

### Added

- **`bin/check-no-inline-svg`** (`Gate\Svg\NoInlineSvgCommand`): fails on `<svg` in templates (`templates/`, `.twig` by default) and on SVG markup strings (`<svg`, `<path`, `<circle`, `<rect`, `<polyline`, `<polygon`) in front-end scripts (`assets/`, `.ts` by default; `*.test.*`, `*.spec.*`, `*.d.ts`, `node_modules/` skipped), with line numbers; `--allow=<path>` for genuine non-icon SVG (a stale allow entry fails); `--templates`, `--scripts`, `--template-ext`, `--script-ext`, `--no-scripts`, `--root`. Ported from Symfony Beacon's `NoInlineSvgTemplatesTest` (OTHER REQ-ICON-001).
- **`bin/check-asset-budgets`** (`Gate\Assets\AssetBudgetCommand`, `AssetBudgetConfig`, `ViteManifest`): per-entry JS / CSS size budgets of a Vite production build (entry + statically imported chunks; lazy chunks not counted), raw and gzip sizes (`js`, `css`, `js_gzip`, `css_gzip`), from `config/quality/asset-budgets.{yaml,yml,json,php}` and/or `--budget=<entry>:<kind>=<size>` (`250kB`, `1.5KiB`, bytes); `OK  ` / `FAIL` lines. Ported from Beacon's `scripts/check-asset-budgets.mjs` (OTHER REQ-ASSETS-APP-002).
- **`bin/check-doc-links`** (`Gate\DocLinks\DocLinksCommand`, `MarkdownAnchors`): broken relative links and images in the tracked / new Markdown files (`git ls-files`, or a tree walk outside git), fenced and inline code skipped, `/root-relative` targets, nested brackets (`[![badge](img)](url)`), `--exclude`; opt-in `--check-anchors` checks `#fragments` against GitHub heading slugs, HTML anchors and `{#id}` heading attributes. Ported from Beacon's `scripts/check-doc-links.mjs` (OTHER REQ-DOCS-APP-001).
- **`resources/make/php-worker-reset.mk`**: Docker Compose Makefile snippet that clears the cache and restarts the PHP service (and an optional second stack, e.g. E2E, when it is up), then waits for `healthy`, so long-lived workers never serve stale Vite entrypoints after a build. Service names and commands are variables. Ported from Beacon's `php-worker-reset` target (OTHER REQ-ASSETS-APP-002 item 7).
- [Usage → Front-end and docs gates](USAGE.md#front-end-and-docs-gates-since-160) and spec [`specs/005-frontend-docs-gates`](../specs/005-frontend-docs-gates/spec.md).
- `make docs-links` in this repository (`check-doc-links --check-anchors`), part of `make release-check`.

### Fixed

- `docs/CONTRIBUTING.md`: table of contents entries pointing at headings inside a fenced example (found by `check-doc-links --check-anchors`).

### Changed

- `composer.json`: three new `bin` entries; `symfony/yaml` suggestion also covers the asset budgets config. Nothing added to `require`.

### Unchanged

- Composer plugin behaviour and the existing gates and helpers.

[1.6.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.6.0

## [1.5.0] - 2026-10-16

### Added

- **`Testing\Env\PidPathEnvVarProcessor`** (Symfony env var processor `pid_path`): appends `-<pid>` to a path (`%env(pid_path:default:app.test_dir:APP_TEST_DIR)%`) without mutating `$_ENV`, so each PHPUnit / ParaTest process gets its own marker files and scratch directories. Register it with the `container.env_var_processor` tag under `when@test`. Ported from Symfony Beacon (`App\Shared\Env\PidPathEnvVarProcessor`, Beacon spec 149 FR-003).
- **`bin/clean-stale-pid-paths`** (`Testing\Pid\StalePidPathsCommand`): removes files / directories matching `{pid}` patterns (`'/dev/shm/app-phpunit-{pid}.db*'`) whose process no longer exists (`/proc`, else `posix_kill`), keeping those of running processes; `--dry-run`, `--quiet`; exit 0 / 1 (removal failed) / 2 (usage). Replaces the shell loops of Beacon's `scripts/phpunit-reset.sh`.
- [Usage → Parallel PHPUnit isolation](USAGE.md#parallel-phpunit-isolation-since-150): registration, `default:` fallback, cleanup, and a ParaTest coverage gate recipe (`paratest --processes=N` + `check-coverage-threshold`).
- Spec [`specs/004-paratest-isolation`](../specs/004-paratest-isolation/spec.md).

### Changed

- `composer.json`: `bin/clean-stale-pid-paths`; `symfony/dependency-injection` and `brianium/paratest` suggested (nothing added to `require`).

### Unchanged

- Composer plugin behaviour and the existing gates (`check-coverage-threshold`, `check-module-boundaries`, `assert-latest-tag`, `assert-release-proof`), `QueryBudgetTrait`.

[1.5.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.5.0

## [1.4.0] - 2026-10-15

### Added

- **`bin/assert-release-proof`** (`Gate\Release\ReleaseProofCommand`): passes only when the annotated release tag records `release-check: OK <sha>` for its own commit (the local gate proof), with `--github-output` (`proof=true|false`) and an explicit, logged `--allow-skip` + `RELEASE_GATE=skip` override. Lets tag-triggered deploys stay gated by default while hosted CI is unavailable (Nowo REQ-RELEASE-003 item 6).

[1.4.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.4.0

## [1.3.0] - 2026-10-14

### Added

- **`bin/assert-latest-tag`** (Composer binary, plain PHP): exits 0 only when a tag (argument, default `GITHUB_REF_NAME`) is the highest semver release tag (`<prefix>MAJOR.MINOR.PATCH`, numeric order, pre-releases excluded), so a tag-triggered deploy of an older tag never rolls production back. Tags from `git tag --list` (optional `--fetch[=<remote>]`) or `--stdin`; `--prefix=` for other tag schemes; `--github-output` appends `deploy=true|false` and `latest=<tag>` to `$GITHUB_OUTPUT` (with a `::notice` when skipped) and exits 0. Exit 1 = not the latest (strict mode), 2 = usage / git / output error. Ported from Symfony Beacon's `deploy-on-tag.yml` guard step (KIT-EXTRACTION row #20).
- [Usage → Release guards](USAGE.md#release-guards-since-130): deploy workflow examples (guard job + self-hosted deploy job, single-job variant, `git ls-remote` variant) and the recommended local `make release-check` recipe (QA + coverage threshold + Gitleaks secrets scan) as the release gate while hosted CI is unavailable.
- Spec [`specs/003-release-guards`](../specs/003-release-guards/spec.md).

### Changed

- `bin/autoload.php`: when no Composer autoloader is found (bare `git clone` of the package), falls back to a PSR-4 loader for `src/` instead of exiting 2, so the dependency-free gates run without `composer install`.

### Unchanged

- Composer plugin behaviour; `check-coverage-threshold`, `check-module-boundaries` and `QueryBudgetTrait`.

[1.3.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.3.0

## [1.2.0] - 2026-10-13

### Added

- **`bin/check-coverage-threshold`** (Composer binary, plain PHP): reads a Clover report and fails (exit 1) when statement and/or line coverage is under a minimum (argument, `--min=N` or `COVERAGE_MIN`; informational exit 0 without one). `--metric=both|statements|lines`; exit 2 on usage / parse errors. Ported from Symfony Beacon's `.scripts/check-coverage-threshold.sh` (no `python3` fallback needed).
- **`bin/check-module-boundaries`** (Composer binary): checks a module-boundary map from `config/quality/module-boundaries.yaml` (`.yml` / `.php` or `--config`): `modules` (namespace prefix + path), `allowed_edges` (allow-list), `forbidden_edges` (deny-list with `except`), `ignore`, `references: use|all`, and extra `rules` (`forbid_path`, `require_path`, `forbid_import`, `forbid_pattern`, `require_pattern`, `require_near`). Token-based `use` detection (grouped imports, `use function` / `use const`). Exit 0 / 1 (violations) / 2 (config error). Expresses every rule of Beacon's `.scripts/check-module-boundaries.sh` (see `tests/Fixtures/module-boundaries/beacon.yaml`).
- **`Testing\QueryBudgetTrait`** (PHPUnit): `recordQueries()`, `countQueries()`, `assertQueryBudget(int $max, callable)` and `assertScalesWith($prepare, $operation, $sizes, $tolerance)` (anti N+1: the query count must not grow with N), fed by **`Testing\Dbal\QueryCountingMiddleware`** (Doctrine DBAL 4 middleware) and `Testing\QueryCounter`.
- Spec [`specs/002-gate-scripts`](../specs/002-gate-scripts/spec.md).

### Changed

- `composer.json`: `bin` entries; `symfony/yaml`, `doctrine/dbal` (^4) and `phpunit/phpunit` suggested (dev-only, nothing added to `require`); `doctrine/dbal` and `symfony/yaml` in `require-dev`; `dev-main` branch alias `1.x-dev`.

### Unchanged

- Composer plugin behaviour (config copy, dependency suggestions, script injection).

[1.2.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.2.0

## [1.1.0] - 2026-10-13

### Fixed

- `rector/rector-symfony`, `rector/rector-doctrine` and `rector/rector-phpunit` (with `^1.0` / `^0.16` constraints) are no longer suggested when Rector is not installed: Rector absent (or with an unparseable version) now counts as Rector 2.x, which bundles those rule sets. They are only suggested when Rector 1.x is installed.
- The `twig:fix:check` Composer script added by the plugin no longer passes `--fix` (it modified templates); it is now a read-only `twig-cs-fixer lint --config=.twig-cs-fixer.php`.
- `Plugin` class docblock: missing configuration files are created on both `composer install` and `composer update` (it said install only).

### Dependencies

- `actions/checkout` 6 → 7 (GitHub Actions; #56).
- `codecov/codecov-action` 5 → 7 (GitHub Actions).

[1.1.0]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.1.0

## [1.0.21] - 2026-10-09

### Fixed

- **Tests:** the PHPUnit suite no longer runs a real `composer require --dev --with-all-dependencies …` in the repository root. Several dependency-installation tests used to spawn Composer against this package's own `composer.json` / `composer.lock` (network access, ~45 s, and a successful resolution rewrote the files — the root cause of 1.0.19 shipping a `composer.json` out of sync with `composer.lock`).
- **Tests:** `Composer\Config::get()` mock maps used `null` instead of the default flags (`0`), so `vendor-dir` / `bin-dir` silently resolved to `null` and temp-dir fixtures were never read.

### Changed

- **Plugin (internal):** `installDependencies()` now delegates execution to an internal `Process\CommandRunnerInterface` (default `Process\ExecCommandRunner`, same `exec()` + `2>&1` behaviour). `Plugin` accepts an optional runner in its constructor; Composer still instantiates it without arguments. The executed command and console messages are unchanged.
- **Plugin (internal):** Rector optional-package constraint mapping (`rector-doctrine:^0.16`, `rector-symfony:^1.0`, `rector-phpunit:^1.0`) deduplicated into one helper; Rector `IfToNullCoalescingAssignRector` applied.

### Added

- **Tests:** `Tests\Support\RecordingCommandRunner` (asserts the exact escaped `composer require` command) and `Tests\Support\RepositoryIntegrityExtension` (PHPUnit extension: exits 1 if the suite modifies `composer.json` / `composer.lock`).
- **CI:** coverage job runs `git diff --exit-code -- composer.json composer.lock` after the suite.

[1.0.21]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.0.21

## [1.0.20] - 2026-10-09

### Fixed

- **CI:** `rector/rector` require-dev constraint set to `^2.7` so `composer.json` matches the committed `composer.lock` content-hash (`composer validate --strict` failed on 1.0.19).

[1.0.20]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.0.20

## [1.0.19] - 2026-10-09

### Fixed

- **PHPStan 2:** `SplitLongMethodCallRector::calculateArgumentsLength()` docblock accepts `Node\ArgPlaceholder` (PHP-Parser 5 / PHPStan 2 `MethodCall::$args` type).

### Changed

- **CI:** GitHub Actions bumped (`actions/cache` v6, `actions/github-script` v9, `actions/stale` v11).

### Dependencies

- `igor-php/igor-php` require-dev constraint bumped to `^0.10.0`; `nowo-tech/phpstan-frankenphp` 1.2.x Dependabot bumps.
- Dev lock refreshed: Symfony 7.4.20, PHPStan 2.3.1, Rector 2.7.0, PHPUnit 11.5.57, `nowo-tech/phpstan-frankenphp` 1.2.3.

[1.0.19]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.0.19

## [1.0.18] - 2026-09-27

### Added

- **REQ-CS-008:** `igor-php/igor-php` (require-dev only), root `igor.json`, Composer/`Makefile` `igor` target, and `release-check` wiring for FrankenPHP worker-state audit.

### Changed

- **Worker safety (Igor):** justified `// @igor-ignore` annotations and/or `ResetInterface` / request-scoped fixes so `make igor` passes on package `src/`.

[1.0.18]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.0.18

## [1.0.17] - 2026-08-24

### Changed

- Raise minimum PHP to **8.2** and sync README badge (REQ-SF-001).
- **QA:** add `phpstan-frankenphp` extension (REQ-CS-005).
- **Docs:** PHP-FIG PSR evaluation (REQ-CS-007).

### Notes

- **No API or configuration changes** for integrators unless noted above.

[1.0.17]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.0.17

## [1.0.16] - 2026-08-19

### Security

- **CI:** run `composer audit --locked` after dependency install (REQ-SEC / P3).

### Changed

- **Dependencies (dev):** `rector/rector` 2.6.2, `nowo-tech/phpstan-frankenphp` 1.1.0, `phpstan/phpstan` group bump.

## [1.0.15] - 2026-08-04

### Fixed
- **CI:** apply php-cs-fixer 3.95 style on PhpCsFixer rules + Rector coverage test; skip `AddParamTypeSplFixedArrayRector` (conflicts with `fully_qualified_strict_types`).

[1.0.15]: https://github.com/nowo-tech/PhpQualityTools/releases/tag/v1.0.15

## [1.0.14] - 2026-07-29

### Added

- FrankenPHP Friendly Worker Mode banner in README (REQ-DOCS-017).
- `make down-dev` (REQ-MAKE-007).
- PHPStan step in CI `code-style` job (REQ-CS-006).
- Packagist keyword `composer-plugin` (REQ-PKG-004).
- **REQ-CS-005:** `nowo-tech/phpstan-frankenphp` in `require-dev` with classic + worker rulesets in `phpstan.neon.dist`.

### Changed

- `Plugin` is `final` (REQ-PHP-001).
- PHPStan: `ignoreErrors: []`, baseline removed; fixed CustomRulesSet / coverage-test findings (REQ-CS-006).
- `docs/CUSTOM_RULES.md` translated to English (REQ-DOCS-016).

### Documentation

- [UPGRADING.md](UPGRADING.md), [RELEASE.md](RELEASE.md) updated for 1.0.14.

## [1.0.13] - 2026-07-16

### Fixed

- **Composer script opt-in flow**: `installComposerScripts()` now reads and parses `composer.json` once before evaluating `auto_add_scripts`, so unreadable or invalid manifests report `Failed to read` / `Failed to parse` instead of being treated as opt-in disabled.
- **Non-file `composer.json`**: Paths that exist but are not regular files (e.g. a directory named `composer.json`) are rejected with a clear error; tests no longer rely on `chmod 000` (unreliable under root in CI/containers).
- **CI Symfony matrix**: Override `platform.php` with the runner’s real PHP version and require `symfony/framework-bundle` with `--dev`, so Symfony 7.4+ / 8.x resolve correctly despite `config.platform.php` = `8.1.99` in this package.

### Added

- **REQ-GIT-001**: Scripts and hooks to keep Cursor `Co-authored-by` trailers out of git history (`check-no-cursor-coauthor`, `commit-msg` hook, CI `git-hygiene` job).
- **Code of Conduct**: Contributor Covenant at repository root; linked from README and CONTRIBUTING.
- **docs/GITHUB_CI.md**: Operator reference for GitHub Actions / REQ-GIT-001.

### Improved

- **Dev dependencies**: `rector/rector` raised to `^2.5`; Twig-CS-Fixer / Composer / PHPStan bumps via Dependabot and lock refresh.
- **Makefile**: `release-check` depends on `check-no-cursor-coauthor`; `setup-hooks` installs `commit-msg`.
- **Code style**: PHP CS Fixer cleanups in `Plugin.php` and coverage tests.

### Documentation

- **UPGRADING.md**: Section for 1.0.13; historical pre-release script notes clarified vs opt-in since 1.0.12.
- **README**: Links to GitHub CI requirements and Code of Conduct; compatibility table through 1.0.13.
- **RELEASE.md**: Reminder to re-run Cursor co-author check after the release commit.

## [1.0.12] - 2026-07-09

### Changed

- **Composer script injection is opt-in**: The plugin no longer adds quality scripts to `composer.json` by default. Set `"extra": { "php-quality-tools": { "auto_add_scripts": true } }` in your project to restore automatic script installation (`fix`, `rector`, `twig:*`, etc.).

### Added

- **Symfony 8 support**: CI validates PHP 8.2–8.5 against Symfony 7.4, 8.0, and 8.1; README compatibility table and badges updated accordingly.
- **Repository maintenance**: `.cursorignore`, Scrutinizer CI config, Dependabot dependency groups, PR title lint, stale issue/PR automation, and CodeRabbit workflow.
- **Spec-driven development docs**: `docs/SPEC-DRIVEN-DEVELOPMENT.md` and `docs/SPEC-KIT.md` with baseline inventory under `specs/001-baseline/`.

### Improved

- **CI matrix**: Replaced single PHP-only matrix with PHP × Symfony combinations aligned to supported Symfony minors.
- **Dev dependency constraints**: Pinned `friendsofphp/php-cs-fixer` (^3.95), `rector/rector` (^2.4), and `vincentlanglet/twig-cs-fixer` (^3.14) in this package’s `composer.json`.
- **Makefile**: Added `update-deps` target via shared Nowo bundle script include.

### Documentation

- **README**: Composer Scripts section documents opt-in `auto_add_scripts`; Symfony 8 compatibility reflected in badges and table.
- **CONFIGURATION.md** / **INSTALLATION.md**: Composer script opt-in documented.
- **CONTRIBUTING.md**: Corrected clone URL to `nowo-tech/PhpQualityTools`.
- **ENGRAM.md**: Cross-link to spec-driven development guide.

## [1.0.11] - 2026-04-15

### Fixed

- **Composer `test` script** (this package): `composer test` now runs `phpunit --colors=always` instead of passing `color=always` as a bogus test path (which broke the test command).
- **Composer plugin scripts**: Generated `composer.json` scripts now use `--config=` / `-c` pointing to **`.php-cs-fixer.php`**, **`.rector.php`**, and **`.twig-cs-fixer.php`** (and Blade scripts use `--config=.php-cs-fixer.php` with the same env flags as `fix`), matching the files installed by the plugin. Previously, commands referenced `*.dist.php` filenames that were never installed, breaking `composer fix` / `composer rector` / Twig scripts on a default setup.

### Improved

- **Tests and coverage**: PHPUnit suite reorganized under `tests/Unit` and `tests/Integration`; line/branch coverage for PHP source brought to **100%** (PCOV), with README badge and “Tests and coverage” section updated accordingly.
- **Tooling**: Makefile and CI workflows aligned with the test layout and quality checks where applicable.

### Documentation

- **README**: “Updating” section corrected — missing config files are created on **both** `install` and `update`; removed the incorrect claim that new configs are only created on install. **Manual scripts** JSON updated to use the same config filenames as the plugin.
- **UPGRADING.md**: **Upgrading to 1.0.11** section for script/config filename alignment; historical 1.0.7 script notes clarified vs installed filenames.

## [1.0.10] - 2025-03-06

### Fixed

- **PHPStan level 8**: Resolved all 43 PHPStan errors for strict static analysis compliance
  - Added proper type annotations for iterable/array parameters and return types (`@param array<string>`, `@return array<string, bool>`, etc.)
  - Validated `file_get_contents()` and `json_decode()` results before use (string|false handling) in Plugin and tests
  - Replaced `isset($scripts['test'])` with `array_key_exists('test', $scripts)` for correct offset checks in Plugin
  - Rector rules: removed obsolete `Node\Scalar\Bool_` reference (PHP-Parser 5 uses `ConstFetch` for bool); added PHPDoc/ignores for `removeNode()` and `VariadicPlaceholder` types; relaxed `@param` to `Node` where needed for PHPStan
  - Tests: added `assertNotFalse()` for file_get_contents results, `ReflectionNamedType` for getReturnType(), and PHPDoc `array<int, mixed>` for test helpers

### Improved

- Static analysis and type safety across `src/` and `tests/` with zero PHPStan errors at level 8

## [1.0.9] - 2024-12-19

### Changed

- **Rector configuration file naming**: Changed from `rector.php` to `.rector.php` for consistency
  - All Rector configuration files now use dot prefix (`.rector.php`, `.rector.custom.php`)
  - Maintains consistency with other configuration files (`.php-cs-fixer.php`, `.twig-cs-fixer.php`)
  - Scripts updated to reference `.rector.dist.php` configuration file
  - Updated all documentation, tests, and examples to reflect new naming convention

### Fixed

- Fixed inconsistency in configuration file naming across all tools
- All configuration files now follow consistent naming pattern with dot prefix

## [1.0.8] - 2024-12-19

### Added

- **Project custom fixers support**: PHP-CS-Fixer configuration now supports project-specific custom fixers
  - Add your own custom fixers via `project_custom_fixers` array in `.php-cs-fixer.custom.php`
  - Project fixers are registered in addition to PHP Quality Tools fixers
  - Allows extending functionality with project-specific code style rules
  - Example: `'project_custom_fixers' => [\App\Fixer\Custom\MyCustomFixer::class]`

### Improved

- **PHP-CS-Fixer configuration**: Enhanced custom configuration file
  - Added `cache_file` option in `.php-cs-fixer.custom.php` for custom cache location
  - Changed `line_ending` from hardcoded `"\n"` to `PHP_EOL` for better cross-platform compatibility
  - Improved code formatting and documentation in custom configuration files

### Fixed

- Fixed indentation issue in `.php-cs-fixer.custom.php` documentation comments

## [1.0.7] - 2024-12-19

### Changed

- **Composer scripts updated**: Improved script names and commands for better consistency
  - **PHP-CS-Fixer scripts**: Renamed from `cs-check`/`cs-fix` to `fix:check`/`fix`
    - Added `PHP_CS_FIXER_IGNORE_ENV=1` environment variable to ignore environment-specific config
    - Added `--allow-risky=yes` flag for risky rules
    - Scripts now reference `.php-cs-fixer.dist.php` configuration file
  - **Rector scripts**: Renamed from `rector:fix` to `rector:check` for clarity
    - `rector` now applies changes (removed dry-run)
    - `rector:check` is the dry-run version
    - Scripts now reference `.rector.dist.php` configuration file
  - **Twig-CS-Fixer scripts**: Renamed and expanded script names
    - `twig-check` → `twig:lint` (dry-run linting)
    - `twig-fix` → `twig:fix` (apply fixes)
    - Added `twig:fix:check` (check with fix option)
    - All scripts now reference `.twig-cs-fixer.dist.php` configuration file
    - Better namespace-style naming consistency with colons (`:`) separator

### Improved

- Script naming follows a more consistent pattern with namespace-style separators (`:`)
- Scripts use `.dist.php` suffix to indicate distribution configuration files
- PHP-CS-Fixer scripts ignore environment-specific configurations for consistent behavior

## [1.0.6] - 2024-12-19

### Fixed

- **JSON format preservation**: Plugin now preserves the original indentation format when adding scripts to `composer.json`
  - Detects original indentation (2 spaces, 4 spaces, or tabs)
  - Maintains the original format instead of forcing 4-space indentation
  - Prevents unnecessary formatting changes to `composer.json`
- **Scripts order preservation**: Plugin now preserves the original order of existing scripts in `composer.json`
  - New scripts are added at the beginning of the scripts section (instead of being sorted alphabetically)
  - Existing scripts maintain their original order (no alphabetical reordering)
  - Respects your preferred script organization
- **Configuration files installation**: Configuration files are now copied during both `composer install` and `composer update`
  - Previously, files were only copied during `composer install`
  - Now files are created automatically on first installation, regardless of command used
  - Existing files are still never overwritten (preserves customizations)
- **Duplicate scripts prevention**: Added robust duplicate detection when adding scripts
  - Uses `array_key_exists()` instead of `isset()` for more reliable duplicate detection
  - Double-checks scripts before merging to prevent any duplicates
  - Ensures scripts are never added if they already exist in `composer.json`

### Added

- **JSON indentation detection**: New method `detectJsonIndentation()` to detect original JSON formatting
- **JSON formatting preservation**: New method `encodeJsonWithIndentation()` to maintain original formatting
- **Test coverage**: Added `JsonFormatPreservationTest.php` with comprehensive tests for JSON format preservation

### Improved

- Better user experience when installing/updating the package
- Configuration files are automatically available after installation or update

## [1.0.5] - 2024-12-19

### Fixed

- **Rector 2.x compatibility**: Fixed compatibility issues with optional Rector packages
  - Plugin now detects Rector version and handles optional packages accordingly
  - **For Rector 1.x**: Optional packages (`rector-symfony`, `rector-doctrine`, `rector-phpunit`) are installed normally
  - **For Rector 2.x**: Optional packages are automatically skipped (not compatible with Rector 2.x yet)
  - These packages (`rector-symfony:^1.0`, `rector-doctrine:^0.16`, `rector-phpunit:^1.0`) conflict with Rector 2.x
  - Fixes installation errors when Rector 2.x is installed

### Documentation

- Updated README.md with Rector 2.x compatibility information
- Updated UPGRADING.md with instructions for Rector 2.x
- Updated CHANGELOG.md with detailed Rector 2.x compatibility notes

## [1.0.4] - 2024-12-19

### Added

- **Test coverage for Rector version detection**: Added comprehensive tests for `getRectorVersion()` method
  - 5 new test cases covering all scenarios (Rector 1.x, 2.x, not installed, invalid version)
  - New test file: `RectorVersionDetectionTest.php`
  - Improved test coverage for Plugin class

### Improved

- **Dockerfile**: Enhanced development container setup
  - Added `curl` to system dependencies
  - Container now fully ready for dependency installation and test execution
  - All necessary tools pre-installed (PHP, Composer, PCOV, Git, etc.)

## [1.0.3] - 2024-12-19

### Fixed

- **PHP 8.1 compatibility**: Removed typed constants (`private const int`) which require PHP 8.3+
  - All constants now use untyped syntax compatible with PHP 8.1+
  - Fixed PHPUnit code coverage HTML generation error
- **PHP-CS-Fixer configuration conflict**: Removed conflicting `single_blank_line_before_namespace` rule
  - This rule conflicts with `blank_lines_before_namespace` included in `@PSR12`
  - Configuration now works correctly without conflicts
- **Rector package version compatibility**: Fixed compatibility issues with Rector 2.x
  - Plugin now detects Rector version and handles optional packages accordingly
  - **For Rector 1.x**: Optional packages (`rector-symfony`, `rector-doctrine`, `rector-phpunit`) are installed normally
  - **For Rector 2.x**: Optional packages are automatically skipped (not compatible yet)
  - These packages (`rector-symfony:^1.0`, `rector-doctrine:^0.16`, `rector-phpunit:^1.0`) conflict with Rector 2.x
  - Fixes installation errors when Rector 2.x is installed

## [1.0.2] - 2024-12-18

### Changed

- **Configuration file naming**: Renamed `.php-cs-fixer.dist.php` to `.php-cs-fixer.php` for consistency with `.rector.php` naming
  - All configuration files now follow the same naming pattern (without `.dist` suffix)
  - Updated all references in documentation, tests, and examples
- **Template formatter installation**: Template formatter configurations are now only installed if their corresponding template engine dependencies are detected
  - Twig-CS-Fixer config is only installed if `twig/twig` package is present
  - Improved detection logic to work across all frameworks (not just Symfony/Generic)
  - Added informative messages when template engines are not detected

### Added

- **Automatic Composer Scripts Installation**: The plugin now automatically adds Composer scripts to your `composer.json` during installation. Scripts are added based on the detected framework and installed dependencies:
  - `cs-check` and `cs-fix` for PHP-CS-Fixer (all frameworks)
  - `rector` and `rector:fix` for Rector (all frameworks)
  - `twig-check` and `twig-fix` for Twig-CS-Fixer (if Twig is installed)
  - `blade-check` and `blade-fix` for Laravel Blade templates
  - `test` for PHPUnit (if installed)
  - Existing scripts are never overwritten
  - Scripts are sorted alphabetically for better readability
- **Template engine documentation**: Comprehensive documentation of template engines used by each framework
  - Added "Template Engines by Framework" section in README
  - Documented all template engines (Twig, Blade, Smarty, PHP native views, etc.)
  - Listed template engines without dedicated formatters yet
  - Added future template formatter support roadmap
- **Execution order documentation**: Added clear documentation about the correct order to run quality tools
  - PHP-CS-Fixer should run first
  - Rector should run second
  - Template formatters should run last
  - Added explanation of why order matters

### Improved

- **Plugin template detection**: Twig-CS-Fixer is now available for all frameworks if Twig is installed
  - Previously only available for Symfony and Generic
  - Now works with Laravel, Yii, CakePHP, Laminas, Slim, and Generic
  - Better framework-agnostic template engine detection
- **Code comments**: Enhanced code comments in Plugin.php with detailed template engine information
  - Documented template engines by framework
  - Added instructions for adding future template formatters
  - Improved code maintainability

## [1.0.1] - 2024-12-XX

### Fixed

- Minor bug fixes and improvements

## [1.0.0] - 2024-12-11

### Compatibility

- **PHP**: >= 8.1 (tested with 8.1, 8.2, 8.3, 8.4, 8.5)
- **Symfony**: 6.0 - 7.4
- **Laravel**: 9.0 - 11.0
- **Composer**: >= 2.0

### Added

- **Automatic dependency installation**: Plugin detects and offers to install suggested dependencies (Rector, PHP-CS-Fixer, Twig-CS-Fixer)
  - Interactive prompts for missing dependencies during installation
  - Framework-specific dependency suggestions
  - Non-interactive mode shows manual installation commands
- **Automatic framework detection** during installation:
  - Symfony: `symfony/framework-bundle` or `symfony/symfony`
  - Laravel: `laravel/framework`
  - Yii: `yiisoft/yii2`
  - CakePHP: `cakephp/cakephp`
  - Laminas: `laminas/laminas-mvc`
  - CodeIgniter: `codeigniter4/framework`
  - Slim: `slim/slim`
  - Generic: Fallback for any PHP project
- **Framework-specific configurations**:
  - **Symfony**: Full Rector with SymfonySetList, Doctrine, PHPUnit, Twig-CS-Fixer
    - Supports Symfony 6.0 - 7.4
    - PHP 8.1 - 8.5
    - Suggested packages: `rector/rector`, `rector/rector-symfony`, `rector/rector-doctrine`, `rector/rector-phpunit`, `friendsofphp/php-cs-fixer`, `vincentlanglet/twig-cs-fixer`
  - **Laravel**: Rector with Laravel sets, PHP-CS-Fixer
    - Supports Laravel 9.0 - 11.0
    - PHP 8.1 - 8.5
    - Suggested packages: `rector/rector`, `driftingly/rector-laravel`, `friendsofphp/php-cs-fixer`
  - **Generic**: Works with any PHP project
    - PHP 8.1 - 8.5
    - Suggested packages: `rector/rector`, `friendsofphp/php-cs-fixer`, `vincentlanglet/twig-cs-fixer`
- Rector configuration with customizable settings
  - PHP 8.1 - 8.5 support
  - Doctrine, PHPUnit integration
  - Configurable feature flags
  - Framework-specific rule sets
- PHP-CS-Fixer configuration
  - PSR-12 + Symfony standards
  - Comprehensive rule set
  - Customizable paths and rules
- Twig-CS-Fixer configuration (Symfony and Generic only)
  - Standard Twig formatting rules
  - Customizable paths and disabled rules
- Composer plugin for automatic file installation
- Files are NEVER overwritten after first install
- Separate `*.custom.php` files for project-specific settings
- PHPUnit tests
- GitHub Actions CI/CD pipeline
- PHP-CS-Fixer configuration (PSR-12)
- Comprehensive documentation
- Docker development environment
- Makefile for common development tasks
- Git pre-commit hooks

### Notes

- Configuration files are only copied on first install
- Custom files (`*.custom.php`) are never overwritten
- Main config files are never overwritten after installation
- Dependencies are suggested but not required (can be installed manually)
- Framework detection is automatic based on `composer.json` dependencies
