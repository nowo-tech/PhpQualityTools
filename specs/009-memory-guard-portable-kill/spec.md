# Maintainer: Héctor Franco Aceituno (@HecFranco)
# Organization: nowo-tech (https://github.com/nowo-tech)

# Feature Specification: Portable, loud memory-guard kill

**Feature Branch**: `feat/memory-guard-portable-kill`  
**Created**: 2026-12-01  
**Status**: Planned for 1.16.0  
**Input**: Symfony Beacon bug report (2026-12-01). `memory-guard --kill '<DC> exec -T php pkill -f paratest'` ran in a PHP image without procps: the kill exited 127 silently, make exited 130, and a full-coverage ParaTest run (4 processes) kept running in the container for over an hour, outside the heavy lock, sharing cache pool directories with later runs (query-budget drift, flaky tests, memory spikes).

**Related docs**: [`docs/USAGE.md`](../../docs/USAGE.md#memory-guard), [`docs/USAGE.md` — proc-kill](../../docs/USAGE.md#proc-kill), [`docs/UPGRADING.md`](../../docs/UPGRADING.md#unreleased)

---

## User Scenarios & Testing

### User Story 1 — Kill without procps (Priority: P1)

As a maintainer, memory-guard stops the suite's processes inside the container even when the image has no `pkill` / `pgrep` / `ps`.

**Acceptance Scenarios**:

1. **Given** a PATH without pkill and a process whose command line contains `<marker>`, **When** `proc-kill --grace 1 <marker>`, **Then** it is sent TERM, a survivor that ignores TERM is sent KILL after 1 s, both are gone and the exit code is 0.
2. **Given** nothing matches, **Then** exit 0 and `proc-kill: no process matches <pattern>.` on stderr.
3. **Given** `memory-guard --kill-exec '<prefix>' --kill-match <marker>` and MemAvailable below the minimum, **Then** `<prefix> sh -s -- <marker>` runs with proc-kill on stdin, the target is stopped and its output is prefixed with `[memory-guard]`.
4. The proc-kill shell and its ancestors (e.g. a `sh -c '… paratest'` wrapper) are never matched; zombies count as stopped.

### User Story 2 — Loud failures (Priority: P1)

As a maintainer, a kill that did not work is an error, not silence.

**Acceptance Scenarios**:

1. **Given** `--kill 'pkill -f paratest'` and no pkill, **Then** a start-up warning names the missing tool and the portable form; when the kill runs, `ERROR: the kill command exited 127`, a HINT, and memory-guard exits 3.
2. **Given** a process still alive after the kill (`proc-kill --no-kill` on a TERM-ignoring process), **Then** proc-kill exits 1 with `ERROR: still alive after the kill: <pid>` and memory-guard exits 3.
3. **Given** a prefix that finds pkill, **Then** no warning (`MEMGUARD_PREFLIGHT=0` skips the check).

### User Story 3 — Safe by default (Priority: P1) — audit ZGX

**Acceptance Scenarios**:

1. **Given** `php`, `sh`, `.`, `proc-kill`, `/bin/sh -c`, **Then** proc-kill (and memory-guard, before the suite starts) exits 2; `--force` accepts them. PID 1 and `memory-guard` / `proc-kill` processes are never matched.
2. **Given** a prefix that drops stdin (like `docker exec` without `-i`), **Then** no `proc-kill: done` line, memory-guard exits 3 with the `-i` hint.
3. **Given** `--kill-match -pqt-…` (leading dash), **Then** it is a pattern, not an option.
4. **Given** an empty `--kill-exec`, **Then** exit 2; `host` warns. The preflight never runs prefixes other than none / `env` / `docker exec` / `docker compose … exec`, and is bounded by `timeout`.
5. **Given** a respawning target, **Then** the bounded re-scans end in exit 1; a hung kill is bounded by `MEMGUARD_KILL_TIMEOUT`; pkill exit 1 is "nothing matched".

## Requirements

- **FR-MG-KILL-001**: `bin/proc-kill` is POSIX sh plus `tr`, reads only `/proc`, matches literal substrings of the space-joined command line, TERM → grace (`--grace` / `PROC_KILL_GRACE`, default 5) → KILL (unless `--no-kill`) → still-alive check; exit 0 / 1 / 2.
- **FR-MG-KILL-002**: `memory-guard --kill-exec <prefix> --kill-match <pattern>` (repeatable) pipes proc-kill over stdin; `--kill` and `--kill-match` are exclusive; `--kill-exec` without `--kill-match` is a usage error (2).
- **FR-MG-KILL-003**: a non-zero kill exit is printed with the kill output and makes memory-guard exit 3; a `<prefix> pkill|pgrep` kill whose prefix cannot find the tool prints a start-up warning.
- **FR-MG-KILL-005**: proc-kill never matches PID 1, its ancestors or other guards/kills (by argv: argv[0]/argv[1] named memory-guard / proc-kill, or `sh -s -- -- …`; never by substring); refuses broad patterns without `--force`; always prints `proc-kill: done rc=N`; caps the grace at 30 s; re-scans after KILL (bounded).
- **FR-MG-KILL-004**: no BC break: `--kill '<command>'` keeps working; only a failing kill changes the (already non-zero) exit code to 3.

## Success Criteria

- Tests in `tests/Integration/DevToolingScriptsTest.php` cover every acceptance scenario with a PATH without procps.
