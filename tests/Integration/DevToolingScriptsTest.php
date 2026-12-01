<?php

declare(strict_types=1);

namespace NowoTech\PhpQualityTools\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * bin/heavy-lock, bin/release-phase, bin/memory-guard, bin/proc-kill, bin/check-changed-src-tested and the heavy.mk, quiet.mk and
 * release-phases.mk snippets, in temporary directories (lock and queue directories included: never the machine's).
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 *
 * @see    https://github.com/HecFranco
 */
final class DevToolingScriptsTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    private string $dir;

    /** @var array<string, string|bool> */
    private array $env;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/pqt-devtools-' . bin2hex(random_bytes(4));
        (new Filesystem())->mkdir($this->dir);
        $this->env = [
            'DOCKER_HEAVY_LOCK_DIR' => $this->dir . '/heavy.lock',
            'DOCKER_HEAVY_QUEUE_DIR' => $this->dir . '/heavy.queue',
            'DOCKER_HEAVY_STALE_LOG' => $this->dir . '/heavy.stale.log',
            'DOCKER_HEAVY_MAXLOAD' => '100000', 'DOCKER_HEAVY_POLL' => '1', 'DOCKER_HEAVY_LOCK_MAXAGE' => false,
            'DOCKER_HEAVY_SLOTS' => '1', 'DOCKER_HEAVY_MIN_MEM_MB' => '0', 'DOCKER_HEAVY_GROUP' => false, 'DOCKER_HEAVY_IGNORE_REPOS' => false,
            'DOCKER_HEAVY_PRIORITY' => false, 'DOCKER_HEAVY_LOCK_PID' => false, 'DOCKER_HEAVY_LOCK_HELD' => false,
            'MAXLOAD' => false, 'POLL' => false, 'CI' => false, 'MAKEFLAGS' => false, 'MFLAGS' => false, 'MAKELEVEL' => false,
            'RELEASE_PHASE_DIR' => false, 'RELEASE_PHASE_TITLE' => false,
            'MEMGUARD' => false, 'MEMGUARD_MIN_MB' => false, 'MEMGUARD_INTERVAL' => false, 'MEMGUARD_MEMINFO' => false,
            'MEMGUARD_PREFLIGHT' => false, 'MEMGUARD_PROC_KILL' => false, 'PROC_KILL_GRACE' => false,
            'COVERAGE_HINT_BASE' => false, 'BASE' => false, 'CHANGED_TESTS_SRC' => false, 'CHANGED_TESTS_DIRS' => false,
            'QUIET_JUNIT_CMD' => false, 'QUIET_JUNIT_DIRS' => false,
            'GIT_CEILING_DIRECTORIES' => \dirname($this->dir),
        ];
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->dir);
    }

    public function testHeavyLockAcquireStatusRelease(): void
    {
        self::assertSame([0, "free (0/1 slots held)\n"], $this->firstLine($this->bin('heavy-lock', ['status'])));

        $process = $this->bin('heavy-lock', ['acquire', 'app: test'], ['DOCKER_HEAVY_LOCK_PID' => (string) getmypid()]);
        self::assertSame([0, "acquired by app: test (slot 1/1, group app)\n"], [$process->getExitCode(), $process->getOutput()]);
        $owner = explode("\n", (string) file_get_contents($this->dir . '/heavy.lock/owner'));
        // Line 3 is the background holder that keeps the kernel locks; line 6 says it watches this process.
        self::assertSame(['app: test', 'app', 'bare:' . getmypid()], [$owner[0], $owner[4], $owner[5]]);
        self::assertMatchesRegularExpression('#^\d+$#', $owner[2]);
        $status = $this->bin('heavy-lock', ['status'])->getOutput();
        self::assertMatchesRegularExpression('#^held \(slot 1/1, group app\): app: test since \d{4}-\d\d-\d\dT[\d:]+Z pid ' . $owner[2] . "\nload: [\\d. ]+ \\(max 100000\\), mem available: \\w+ MB \\(min 0\\)\n$#", $status);
        self::assertSame([], glob($this->dir . '/heavy.queue/*'));

        $process = $this->bin('heavy-lock', ['release']);
        self::assertSame([0, "released slot 1\n"], [$process->getExitCode(), $process->getOutput()]);
        self::assertDirectoryDoesNotExist($this->dir . '/heavy.lock');
    }

    public function testHeavyLockRunKeepsTheExitCodeReleasesAndIsReentrant(): void
    {
        $script = 'echo "held=$DOCKER_HEAVY_LOCK_HELD"; test -d "$DOCKER_HEAVY_LOCK_DIR" && echo locked; '
            . 'sh ' . escapeshellarg(self::ROOT . '/bin/heavy-lock') . ' run inner sh -c "echo inner"; '
            . 'sh ' . escapeshellarg(self::ROOT . '/bin/heavy-lock') . ' release; exit 5';
        $process = $this->bin('heavy-lock', ['run', 'app: suite', 'sh', '-c', $script]);

        self::assertSame(5, $process->getExitCode(), $process->getErrorOutput());
        self::assertSame("acquired by app: suite (slot 1/1, group app)\nheld=1\nlocked\ninner\nlock already held by an outer run (DOCKER_HEAVY_LOCK_HELD)\n", $process->getOutput());
        self::assertDirectoryDoesNotExist($this->dir . '/heavy.lock');

        $process = $this->bin('heavy-lock', ['acquire', 'x'], ['DOCKER_HEAVY_LOCK_HELD' => '1']);
        self::assertSame([0, "lock already held by an outer run (DOCKER_HEAVY_LOCK_HELD)\n"], [$process->getExitCode(), $process->getOutput()]);
    }

    public function testHeavyLockWaitsForTheHolderAndTheLoadAndRemovesStaleHolders(): void
    {
        // A live holder: the waiter queues (ticket visible in status) until the lock is released.
        (new Filesystem())->mkdir($this->dir . '/heavy.lock');
        file_put_contents($this->dir . '/heavy.lock/owner', "other: e2e\n2026-01-01T00:00:00Z\n" . getmypid() . "\n" . time() . "\n");
        $waiter = $this->start(['sh', self::ROOT . '/bin/heavy-lock', 'acquire', 'app: waiter']);
        $this->waitFor(fn (): bool => [] !== glob($this->dir . '/heavy.queue/*'));
        usleep(1_200_000);
        self::assertTrue($waiter->isRunning());
        self::assertStringContainsString("queue (oldest first):\n  app: waiter [group app] [", $this->bin('heavy-lock', ['status'])->getOutput());
        $this->bin('heavy-lock', ['release']);
        $waiter->wait();
        self::assertSame([0, "acquired by app: waiter (slot 1/1, group app)\n"], [$waiter->getExitCode(), $waiter->getOutput()]);
        self::assertSame([], glob($this->dir . '/heavy.queue/*'));
        $this->bin('heavy-lock', ['release']);

        // Load above the threshold: no lock is taken.
        $waiter = $this->start(['sh', self::ROOT . '/bin/heavy-lock', 'acquire', 'app: load'], ['DOCKER_HEAVY_MAXLOAD' => '0']);
        usleep(1_500_000);
        self::assertTrue($waiter->isRunning());
        self::assertDirectoryDoesNotExist($this->dir . '/heavy.lock');
        $waiter->stop(1);

        // A holder whose PID is gone, and one without PID older than the maximum age, are removed and logged.
        foreach (["gone: job\n2026-01-01T00:00:00Z\n" . $this->deadPid() . "\n" . time() . "\n", "old: job\n2026-01-01T00:00:00Z\n-\n" . (time() - 7200) . "\n"] as $owner) {
            (new Filesystem())->mkdir($this->dir . '/heavy.lock');
            file_put_contents($this->dir . '/heavy.lock/owner', $owner);
            self::assertStringContainsString('(stale: ', $this->bin('heavy-lock', ['status'])->getOutput());
            $process = $this->bin('heavy-lock', ['acquire', 'app: next']);
            self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
            self::assertMatchesRegularExpression('#stale lock of "(gone|old): job" \\(slot 1\\) removed by "app: next" \((pid \d+ gone|held 120 min without a live PID)\)#', $process->getErrorOutput());
            $this->bin('heavy-lock', ['release']);
        }
        self::assertCount(2, file($this->dir . '/heavy.stale.log') ?: []);

        // A recent holder without PID is not stale.
        (new Filesystem())->mkdir($this->dir . '/heavy.lock');
        file_put_contents($this->dir . '/heavy.lock/owner', "recent: job\n2026-01-01T00:00:00Z\n-\n" . time() . "\n");
        self::assertStringContainsString("pid -\n", $this->bin('heavy-lock', ['status'])->getOutput());
    }

    public function testHeavyLockFifoAndPriorityTickets(): void
    {
        (new Filesystem())->mkdir([$this->dir . '/heavy.lock', $this->dir . '/heavy.queue']);
        file_put_contents($this->dir . '/heavy.lock/owner', "holder\n2026-01-01T00:00:00Z\n" . getmypid() . "\n" . time() . "\n");
        // A dead waiter's ticket is pruned; a priority ticket sorts before normal ones.
        $deadTicket = $this->dir . '/heavy.queue/1-' . $this->deadPid();
        file_put_contents($deadTicket, "dead\n");
        $normal = $this->start(['sh', self::ROOT . '/bin/heavy-lock', 'acquire', 'normal']);
        $this->waitFor(fn (): bool => !is_file($deadTicket) && 1 === \count(glob($this->dir . '/heavy.queue/*') ?: []));
        $priority = $this->start(['sh', self::ROOT . '/bin/heavy-lock', 'acquire', 'priority'], ['DOCKER_HEAVY_PRIORITY' => '1']);
        $this->waitFor(fn (): bool => [] !== glob($this->dir . '/heavy.queue/0-*'));
        $status = $this->bin('heavy-lock', ['status'])->getOutput();
        self::assertMatchesRegularExpression("#queue \\(oldest first\\):\n  priority \\[group priority\\] \\[0-\\d+-\\d+\\]\n  normal \\[group normal\\] \\[\\d+-\\d+\\]\n#", $status);

        $this->bin('heavy-lock', ['release']);
        $priority->wait();
        self::assertSame("acquired by priority (slot 1/1, group priority)\n", $priority->getOutput());
        usleep(1_200_000);
        self::assertTrue($normal->isRunning());
        $this->bin('heavy-lock', ['release']);
        $normal->wait();
        self::assertSame("acquired by normal (slot 1/1, group normal)\n", $normal->getOutput());
        $this->bin('heavy-lock', ['release']);
    }

    public function testHeavyLockGroupsShareTheSlotsOneJobPerGroup(): void
    {
        $slots = ['DOCKER_HEAVY_SLOTS' => '3'];
        $lock = fn (int $n): string => $this->dir . '/heavy.lock' . (1 === $n ? '' : '.' . $n);

        // Two groups run in parallel: the second one takes slot 2 at once.
        $process = $this->bin('heavy-lock', ['acquire', 'a: one'], [...$slots, 'DOCKER_HEAVY_LOCK_PID' => (string) getmypid()]);
        self::assertSame([0, "acquired by a: one (slot 1/3, group a)\n"], [$process->getExitCode(), $process->getOutput()]);
        $process = $this->bin('heavy-lock', ['acquire', 'b: two'], [...$slots, 'DOCKER_HEAVY_GROUP' => 'beta']);
        self::assertSame([0, "acquired by b: two (slot 2/3, group beta)\n"], [$process->getExitCode(), $process->getOutput()]);
        self::assertSame('beta', explode("\n", (string) file_get_contents($lock(2) . '/owner'))[4]);

        // The same group is serialised although a slot is free; a later ticket of another group passes it.
        $same = $this->start(['sh', self::ROOT . '/bin/heavy-lock', 'acquire', 'a: three'], $slots);
        $this->waitFor(fn (): bool => 1 === \count(glob($this->dir . '/heavy.queue/*') ?: []));
        $other = $this->bin('heavy-lock', ['acquire', 'c: four'], $slots);
        self::assertSame([0, "acquired by c: four (slot 3/3, group c)\n"], [$other->getExitCode(), $other->getOutput()]);
        usleep(1_200_000);
        self::assertTrue($same->isRunning());
        $status = $this->bin('heavy-lock', ['status'], $slots)->getOutput();
        self::assertMatchesRegularExpression('#^held \(slot 1/3, group a\): a: one since \S+ pid \d+' . "\nheld \\(slot 2/3, group beta\\): b: two since \\S+ pid \\d+\nheld \\(slot 3/3, group c\\): c: four since \\S+ pid \\d+\nqueue \\(oldest first\\):\n  a: three \\[group a\\] \\[\\d+-\\d+\\]\nload: #", $status);

        // An unknown PID frees nothing; a release without a PID match frees the oldest bare-acquire slot (here slot 2), which
        // does not let group a in; releasing its own group's slot does.
        self::assertSame("nothing to release\n", $this->bin('heavy-lock', ['release', '999999'], $slots)->getOutput());
        $process = $this->exec(['sh', '-c', 'sh "$0" release; true', self::ROOT . '/bin/heavy-lock'], $slots);
        self::assertSame("released heavy.lock.2\n", $process->getOutput(), $process->getErrorOutput());
        usleep(1_200_000);
        self::assertTrue($same->isRunning());
        self::assertSame("released slot 1\n", $this->bin('heavy-lock', ['release'], $slots)->getOutput());
        $same->wait();
        self::assertSame("acquired by a: three (slot 1/3, group a)\n", $same->getOutput());
    }

    public function testHeavyLockGatesBlockFreeSlots(): void
    {
        foreach ([['DOCKER_HEAVY_MAXLOAD' => '0'], ['DOCKER_HEAVY_MIN_MEM_MB' => '999999999'], ['MAXLOAD' => '0', 'DOCKER_HEAVY_MAXLOAD' => false]] as $gate) {
            $waiter = $this->start(['sh', self::ROOT . '/bin/heavy-lock', 'acquire', 'app: gated'], ['DOCKER_HEAVY_SLOTS' => '4', ...$gate]);
            $this->waitFor(fn (): bool => [] !== glob($this->dir . '/heavy.queue/*'));
            usleep(1_500_000);
            self::assertTrue($waiter->isRunning(), (string) json_encode($gate));
            self::assertSame([], glob($this->dir . '/heavy.lock*'));
            $waiter->stop(1);
            // The background holder notices within a poll and removes its ticket.
            $this->waitFor(fn (): bool => '' !== $this->bin('heavy-lock', ['status'])->getOutput() && [] === glob($this->dir . '/heavy.queue/*'));
        }
        self::assertStringContainsString('(min 999999999)', $this->bin('heavy-lock', ['status'], ['DOCKER_HEAVY_MIN_MEM_MB' => '999999999'])->getOutput());
    }

    public function testHeavyLockUsage(): void
    {
        $process = $this->bin('heavy-lock', ['--help']);
        self::assertSame(0, $process->getExitCode());
        self::assertStringContainsString('Usage: heavy-lock run <owner> <cmd> [...]', $process->getOutput());

        foreach (['DOCKER_HEAVY_SLOTS' => '0', 'DOCKER_HEAVY_MIN_MEM_MB' => 'lots', 'DOCKER_HEAVY_POLL' => '0', 'DOCKER_HEAVY_LOCK_MAXAGE' => '1h', 'DOCKER_HEAVY_MAXLOAD' => '1+system("touch AWK")'] as $name => $value) {
            $process = $this->bin('heavy-lock', ['status'], [$name => $value]);
            self::assertSame(0, $process->getExitCode(), $name);
            self::assertStringContainsString("heavy-lock: ignoring {$name}=", $process->getErrorOutput());
        }
        self::assertFileDoesNotExist($this->dir . '/AWK');
        self::assertSame(2, $this->bin('heavy-lock', ['release', '1'])->getExitCode());
        foreach ([[], ['nope'], ['acquire'], ['run', 'owner']] as $args) {
            $process = $this->bin('heavy-lock', $args);
            self::assertSame(2, $process->getExitCode(), implode(' ', $args));
            self::assertStringStartsWith('ERROR: ', $process->getErrorOutput());
        }
        $process = $this->bin('heavy-lock', ['run', 'owner'], ['DOCKER_HEAVY_LOCK_HELD' => '1']);
        self::assertSame(2, $process->getExitCode());
        $process = $this->bin('heavy-lock', ['run', 'owner', 'sh', '-c', 'exit 3'], ['DOCKER_HEAVY_LOCK_HELD' => '1']);
        self::assertSame([3, ''], [$process->getExitCode(), $process->getOutput()]);
    }

    public function testReleasePhaseLogsEachPhaseAndNamesTheFailingOne(): void
    {
        self::assertSame(0, $this->bin('release-phase', ['--reset'])->getExitCode());
        $process = $this->bin('release-phase', ['lint', 'sh', '-c', 'echo linted; echo warn >&2']);
        self::assertSame([0, "linted\nwarn\n"], [$process->getExitCode(), $process->getOutput()]);
        self::assertSame("linted\nwarn\n", file_get_contents($this->dir . '/var/quiet/release/lint.log'));

        $process = $this->bin('release-phase', ['php-coverage', 'sh', '-c', 'echo boom; exit 4']);
        self::assertSame(4, $process->getExitCode());
        self::assertMatchesRegularExpression("#^boom\n\nrelease-check phases:\n  OK   lint \\d+s\n  FAIL php-coverage \\d+s — log: var/quiet/release/php-coverage\\.log\n$#", $process->getOutput());

        $process = $this->bin('release-phase', ['--summary', 'precheck']);
        self::assertMatchesRegularExpression("#^precheck phases:\n  OK   lint \\d+s\n  FAIL php-coverage#", $process->getOutput());

        // Own directory and title; a missing command keeps the shell's exit code; --reset empties the summary.
        $env = ['RELEASE_PHASE_DIR' => 'build/phases', 'RELEASE_PHASE_TITLE' => 'gate'];
        $process = $this->bin('release-phase', ['missing', 'pqt-no-such-command-xyz'], $env);
        self::assertSame(127, $process->getExitCode());
        self::assertStringContainsString("gate phases:\n  FAIL missing", $process->getOutput());
        $this->bin('release-phase', ['--reset'], $env);
        self::assertSame("gate phases:\n", $this->bin('release-phase', ['--summary'], $env)->getOutput());
    }

    public function testReleasePhaseUsage(): void
    {
        $process = $this->bin('release-phase', ['-h']);
        self::assertSame(0, $process->getExitCode());
        self::assertStringContainsString('Usage: release-phase <phase> <command>', $process->getOutput());

        foreach ([[], ['only-phase'], ['--bogus'], ['bad/name', 'true']] as $args) {
            $process = $this->bin('release-phase', $args);
            self::assertSame(2, $process->getExitCode(), implode(' ', $args));
            self::assertStringStartsWith('ERROR: ', $process->getErrorOutput());
        }
    }

    public function testMemoryGuardStopsTheSuiteBelowTheMinimum(): void
    {
        file_put_contents($this->dir . '/meminfo', "MemTotal: 16000000 kB\nMemAvailable: 1048576 kB\n");
        $env = ['MEMGUARD_MEMINFO' => $this->dir . '/meminfo', 'MEMGUARD_INTERVAL' => '1'];

        $process = $this->bin('memory-guard', ['--kill', 'touch killed', '--', 'sleep', '30'], $env);
        self::assertNotSame(0, $process->getExitCode());
        self::assertStringContainsString('[memory-guard] load ', $process->getErrorOutput());
        self::assertStringContainsString('MemAvailable 1024 MB < 4096 MB: stopping the suite.', $process->getErrorOutput());
        self::assertFileExists($this->dir . '/killed');

        // Enough memory: the suite's exit code and output.
        $process = $this->bin('memory-guard', ['--kill=touch killed2', 'sh', '-c', 'echo ran; exit 6'], [...$env, 'MEMGUARD_MIN_MB' => '512']);
        self::assertSame([6, "ran\n"], [$process->getExitCode(), $process->getOutput()]);
        self::assertFileDoesNotExist($this->dir . '/killed2');

        // Unguarded: MEMGUARD=0 or no meminfo file.
        foreach ([['MEMGUARD' => '0'], ['MEMGUARD_MEMINFO' => $this->dir . '/none']] as $unguarded) {
            $process = $this->bin('memory-guard', ['sh', '-c', 'echo plain; exit 3'], [...$env, ...$unguarded]);
            self::assertSame([3, "plain\n", ''], [$process->getExitCode(), $process->getOutput(), $process->getErrorOutput()]);
        }
    }

    public function testMemoryGuardUsage(): void
    {
        $process = $this->bin('memory-guard', ['--help']);
        self::assertSame(0, $process->getExitCode());
        self::assertStringContainsString("Usage: memory-guard [--kill-exec '<prefix>' --kill-match <pattern> | --kill '<command>']", $process->getOutput());

        file_put_contents($this->dir . '/meminfo', "MemAvailable: 1 kB\n");
        foreach ([[[], []], [['--kill'], []], [['--'], []], [['true'], ['MEMGUARD_MEMINFO' => $this->dir . '/meminfo', 'MEMGUARD_MIN_MB' => 'x']]] as [$args, $env]) {
            $process = $this->bin('memory-guard', $args, $env);
            self::assertSame(2, $process->getExitCode(), implode(' ', $args));
            self::assertStringStartsWith('ERROR: ', $process->getErrorOutput());
        }
    }

    public function testProcKillStopsMatchingProcessesThroughProcWithoutPkill(): void
    {
        $marker = 'pqt-target-' . bin2hex(random_bytes(4));
        $path = $this->pathWithoutProcps();
        self::assertNotSame(0, $this->exec(['sh', '-c', 'command -v pkill || command -v pgrep'], ['PATH' => $path])->getExitCode());

        $plain = $this->target($marker);
        $stubborn = $this->stubbornTarget($marker . '-hard');
        [$plainPid, $stubbornPid] = [$plain->getPid(), $stubborn->getPid()];
        $process = $this->bin('proc-kill', ['--grace', '1', $marker], ['PATH' => $path]);

        $err = $process->getErrorOutput();
        self::assertSame(0, $process->getExitCode(), $err);
        self::assertStringContainsString('proc-kill: TERM ' . $plainPid . ': ', $err);
        self::assertStringContainsString('proc-kill: KILL ' . $stubbornPid . ' (still alive 1s after TERM)', $err);
        self::assertStringContainsString('proc-kill: stopped ', $err);
        self::assertStringEndsWith("proc-kill: done rc=0\n", $err);
        $this->waitFor(static fn (): bool => !$plain->isRunning() && !$stubborn->isRunning());

        // Nothing left to match: success, and said so.
        $process = $this->bin('proc-kill', [$marker], ['PATH' => $path]);
        self::assertSame([0, "proc-kill: no process matches {$marker}.\nproc-kill: done rc=0\n"], [$process->getExitCode(), $process->getErrorOutput()]);
    }

    public function testProcKillFailsLoudlyWhenAProcessIsStillAlive(): void
    {
        $marker = 'pqt-target-' . bin2hex(random_bytes(4));
        $stubborn = $this->stubbornTarget($marker);

        try {
            $process = $this->bin('proc-kill', ['--no-kill', '--grace=1', $marker], ['PATH' => $this->pathWithoutProcps()]);
            self::assertSame(1, $process->getExitCode(), $process->getErrorOutput());
            self::assertStringContainsString('proc-kill: ERROR: still alive after the kill: ' . $stubborn->getPid() . " (matching {$marker}).", $process->getErrorOutput());
            self::assertStringEndsWith("proc-kill: done rc=1\n", $process->getErrorOutput());
            self::assertTrue($stubborn->isRunning());
        } finally {
            $stubborn->stop(0);
        }
    }

    public function testProcKillReScansAfterKillAndFailsOnARespawningTarget(): void
    {
        $marker = 'pqt-target-' . bin2hex(random_bytes(4));
        // The parent does not match (the marker is in its environment only); it respawns a matching child (which
        // inherits the ignored TERM) as soon as one dies.
        $respawner = $this->start(['sh', '-c', 'trap "" TERM; while :; do sh -c "sleep 5; :" "$PQT_CHILD"; done'], ['PQT_CHILD' => $marker . '-child']);

        try {
            $this->waitFor(fn (): bool => str_contains($this->bin('proc-kill', ['--dry-run', $marker])->getErrorOutput(), 'proc-kill: match '));
            $process = $this->bin('proc-kill', ['--grace', '0', $marker], ['PATH' => $this->pathWithoutProcps()]);
            $err = $process->getErrorOutput();
            self::assertSame(1, $process->getExitCode(), $err);
            self::assertStringContainsString('proc-kill: re-scan ', $err);
            self::assertStringContainsString('proc-kill: ERROR: still alive after the kill: ', $err);
            self::assertStringNotContainsString(' ' . $respawner->getPid() . ':', $err);
        } finally {
            $respawner->stop(0);
            $this->bin('proc-kill', ['--grace', '0', $marker]);
        }
    }

    public function testProcKillNeverMatchesPidOneOtherGuardsOrItself(): void
    {
        $marker = 'pqt-target-' . bin2hex(random_bytes(4));
        // Another guard (argv[1] named memory-guard) and another guard's stdin-form kill are spared.
        file_put_contents($this->dir . '/memory-guard', ": > \"\$2\"\nsleep 30\n:\n");
        $guard = $this->start(['sh', $this->dir . '/memory-guard', $marker, $this->dir . '/' . $marker . '.ready']);
        $stdinKill = new Process(['sh', '-s', '--', '--', $marker], $this->dir, $this->env, "sleep 30\n:\n", 60.0);
        $stdinKill->start();
        // A real suite whose path merely contains "memory-guard" is a target.
        $suite = $this->target('/app/memory-guard-demo/vendor/bin/paratest-' . $marker);

        try {
            $this->waitFor(fn (): bool => is_file($this->dir . '/' . $marker . '.ready') && str_contains((string) @file_get_contents('/proc/' . $stdinKill->getPid() . '/cmdline'), $marker));
            $process = $this->bin('proc-kill', ['--dry-run', $marker]);
            self::assertSame('proc-kill: match ' . $suite->getPid() . ': ' . \PHP_BINARY . " -r sleep(60); -- /app/memory-guard-demo/vendor/bin/paratest-{$marker} \nproc-kill: done rc=0\n", $process->getErrorOutput());
            self::assertSame([true, true], [$guard->isRunning(), $stdinKill->isRunning()]);

            $process = $this->bin('proc-kill', ['--grace', '1', $marker]);
            self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
            $this->waitFor(static fn (): bool => !$suite->isRunning());
            self::assertSame([true, true], [$guard->isRunning(), $stdinKill->isRunning()]);

            // PID 1's whole command line, accepted with --force: listed nowhere (dry run, nothing is signalled).
            $init = trim(str_replace("\0", ' ', (string) @file_get_contents('/proc/1/cmdline')));
            if ('' !== $init) {
                $process = $this->bin('proc-kill', ['--force', '--dry-run', '--', $init]);
                self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
                self::assertStringNotContainsString('proc-kill: match 1: ', $process->getErrorOutput());
            }
        } finally {
            $guard->stop(0);
            $stdinKill->stop(0);
            $suite->stop(0);
        }
    }

    public function testProcKillRefusesBroadPatterns(): void
    {
        foreach (['php', 'sh', '.', 'proc-kill', 'memory-guard', '/bin/sh -c', 'frankenphp', '/usr/local/bin/php'] as $pattern) {
            $process = $this->bin('proc-kill', ['--', $pattern]);
            self::assertSame(2, $process->getExitCode(), $pattern);
            self::assertStringStartsWith("ERROR: pattern '{$pattern}' ", $process->getErrorOutput());
            self::assertStringContainsString('--force accepts it', $process->getErrorOutput());
            self::assertStringEndsWith("proc-kill: done rc=2\n", $process->getErrorOutput());

            self::assertSame(0, $this->bin('proc-kill', ['--force', '--check', '--', $pattern])->getExitCode(), $pattern);
        }
        // A pattern starting with - after --; the grace is capped at 30 s.
        $process = $this->bin('proc-kill', ['--check', '--grace', '99', '--', '-pqt-dash']);
        self::assertSame([0, "proc-kill: note: --grace 99 capped at 30 s.\nproc-kill: done rc=0\n"], [$process->getExitCode(), $process->getErrorOutput()]);
    }

    public function testProcKillNeedsTrAndSleep(): void
    {
        $bin = $this->dir . '/shonly';
        mkdir($bin);
        symlink(trim($this->exec(['sh', '-c', 'command -v sh'])->getOutput()), $bin . '/sh');
        $process = $this->bin('proc-kill', ['pqt-anything'], ['PATH' => $bin]);
        self::assertSame(1, $process->getExitCode());
        self::assertSame("proc-kill: ERROR: 'tr' is missing here.\nproc-kill: done rc=1\n", $process->getErrorOutput());
    }

    public function testProcKillUsage(): void
    {
        $process = $this->bin('proc-kill', ['--help']);
        self::assertSame(0, $process->getExitCode());
        self::assertStringContainsString('Usage: proc-kill [--grace <seconds>] [--no-kill] [--force]', $process->getOutput());

        foreach ([[], ['--'], [''], ['--grace'], ['--grace', 'x', 'pqt-a'], ['--bogus', 'pqt-a'], ['-pqt-dash']] as $args) {
            $process = $this->bin('proc-kill', $args);
            self::assertSame(2, $process->getExitCode(), implode(' ', $args));
            self::assertStringStartsWith('ERROR: ', $process->getErrorOutput());
        }
    }

    public function testMemoryGuardKillMatchStopsTheTargetWithoutPkill(): void
    {
        // A pattern starting with - (sh -s takes the first --, proc-kill the second).
        $marker = '-pqt-target-' . bin2hex(random_bytes(4));
        $target = $this->target($marker);
        $pid = $target->getPid();
        file_put_contents($this->dir . '/meminfo', "MemAvailable: 1048576 kB\n");
        $env = ['MEMGUARD_MEMINFO' => $this->dir . '/meminfo', 'MEMGUARD_INTERVAL' => '1', 'PATH' => $this->pathWithoutProcps(), 'PROC_KILL_GRACE' => '1'];

        // `host` runs proc-kill here (with a warning); in a Makefile it is the container's exec prefix.
        $process = $this->bin('memory-guard', ['--kill-exec', 'host', '--kill-match', $marker, '--', 'sleep', '30'], $env);

        $err = $process->getErrorOutput();
        self::assertNotContains($process->getExitCode(), [0, 3], $err);
        self::assertStringContainsString('[memory-guard] WARNING: --kill-exec host scans every process on this machine', $err);
        self::assertStringContainsString('[memory-guard]   proc-kill: TERM ' . $pid . ': ', $err);
        self::assertStringContainsString('[memory-guard]   proc-kill: done rc=0', $err);
        self::assertStringNotContainsString('ERROR', $err);
        $this->waitFor(static fn (): bool => !$target->isRunning());
    }

    public function testMemoryGuardFailsWhenProcKillNeverRan(): void
    {
        $marker = 'pqt-target-' . bin2hex(random_bytes(4));
        $target = $this->target($marker);

        try {
            file_put_contents($this->dir . '/meminfo', "MemAvailable: 1048576 kB\n");
            // Like `docker exec` without -i: the program runs, but its stdin is empty, so `sh -s` exits 0 doing nothing.
            $process = $this->bin('memory-guard', ['--kill-exec', 'sh -c \'"$@" </dev/null\' no-stdin', '--kill-match', $marker, '--', 'sleep', '30'], ['MEMGUARD_MEMINFO' => $this->dir . '/meminfo', 'MEMGUARD_INTERVAL' => '1']);

            $err = $process->getErrorOutput();
            self::assertSame(3, $process->getExitCode(), $err);
            self::assertStringContainsString('[memory-guard] ERROR: the kill command failed (nosentinel)', $err);
            self::assertStringContainsString('stdin did not reach the container. `docker exec` needs -i in --kill-exec.', $err);
            self::assertTrue($target->isRunning());
        } finally {
            $target->stop(0);
        }
    }

    public function testMemoryGuardFailsLoudlyWhenTheKillFails(): void
    {
        file_put_contents($this->dir . '/meminfo', "MemAvailable: 1048576 kB\n");
        $env = ['MEMGUARD_MEMINFO' => $this->dir . '/meminfo', 'MEMGUARD_INTERVAL' => '1', 'PATH' => $this->pathWithoutProcps()];

        // The old pattern in an image without procps: warned at start, reported and exit 3 when it runs.
        $process = $this->bin('memory-guard', ['--kill', 'pkill -f paratest', '--', 'sleep', '30'], $env);
        self::assertSame(3, $process->getExitCode(), $process->getErrorOutput());
        $err = $process->getErrorOutput();
        self::assertStringContainsString("[memory-guard] WARNING: 'pkill' was not found by 'this shell'", $err);
        self::assertStringContainsString('[memory-guard] ERROR: the kill command failed (127): pkill -f paratest', $err);
        self::assertStringContainsString('[memory-guard] HINT: no pkill (procps) there?', $err);
        self::assertMatchesRegularExpression('/the suite was stopped \(exit \d+\) but the kill failed \(127\): exiting 3\./', $err);

        // A process still alive after proc-kill: its error is shown and the exit code is 3.
        $marker = 'pqt-target-' . bin2hex(random_bytes(4));
        $stubborn = $this->stubbornTarget($marker);

        try {
            $kill = 'sh ' . escapeshellarg(self::ROOT . '/bin/proc-kill') . ' --no-kill --grace 1 ' . $marker;
            $process = $this->bin('memory-guard', ['--kill', $kill, '--', 'sleep', '30'], [...$env, 'MEMGUARD_PREFLIGHT' => '0']);
            self::assertSame(3, $process->getExitCode(), $process->getErrorOutput());
            self::assertStringContainsString('[memory-guard]   proc-kill: ERROR: still alive after the kill: ' . $stubborn->getPid(), $process->getErrorOutput());
            self::assertStringContainsString('[memory-guard] ERROR: the kill command failed (1): ', $process->getErrorOutput());
            self::assertStringNotContainsString('HINT', $process->getErrorOutput());
        } finally {
            $stubborn->stop(0);
        }

        // A kill that hangs is bounded by MEMGUARD_KILL_TIMEOUT.
        $process = $this->bin('memory-guard', ['--kill', 'sleep 20', '--', 'sleep', '30'], [...$env, 'MEMGUARD_KILL_TIMEOUT' => '1']);
        self::assertSame(3, $process->getExitCode(), $process->getErrorOutput());
        self::assertStringContainsString('[memory-guard] HINT: the kill command did not finish within 1s (MEMGUARD_KILL_TIMEOUT).', $process->getErrorOutput());
    }

    public function testMemoryGuardPkillNoMatchAndPreflightScope(): void
    {
        $this->pathWithoutProcps();
        file_put_contents($this->dir . '/meminfo', "MemAvailable: 1048576 kB\n");
        $path = $this->dir . '/withpkill:' . $this->pathWithoutProcps();

        // pkill exit 1 = nothing matched: a note, not a failure. An `env` prefix that finds pkill: no warning.
        $process = $this->bin('memory-guard', ['--kill', 'env pkill -f nothing', '--', 'sleep', '30'], ['MEMGUARD_MEMINFO' => $this->dir . '/meminfo', 'MEMGUARD_INTERVAL' => '1', 'PATH' => $path]);
        self::assertNotContains($process->getExitCode(), [0, 3], $process->getErrorOutput());
        self::assertStringContainsString('[memory-guard] note: pkill exited 1: no process matched (nothing to stop).', $process->getErrorOutput());
        self::assertStringNotContainsString('WARNING', $process->getErrorOutput());

        // Prefixes other than none / env / docker exec / docker compose … exec are never run by the preflight.
        foreach (['touch ran-1 pkill -f x', 'docker compose run --rm php pkill -f x'] as $kill) {
            $process = $this->bin('memory-guard', ['--kill', $kill, 'true'], ['MEMGUARD_MEMINFO' => $this->dir . '/meminfo', 'MEMGUARD_MIN_MB' => '0']);
            self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
            self::assertStringNotContainsString('WARNING', $process->getErrorOutput());
        }
        self::assertFileDoesNotExist($this->dir . '/ran-1');
    }

    public function testMemoryGuardKillOptionErrors(): void
    {
        foreach ([
            [['--kill-exec', 'env', 'true'], [], 'needs at least one --kill-match'],
            [['--kill-match', 'pqt-x', 'true'], [], 'needs --kill-exec'],
            [['--kill-exec', '', '--kill-match', 'pqt-x', 'true'], [], "'host' to scan this machine"],
            [['--kill-exec=env', '--kill-match', 'php', 'true'], [], "pattern 'php' is shorter than 4 characters"],
            [['--kill-exec=env', '--kill-match', '/bin/sh -c', 'true'], [], "pattern '/bin/sh -c' is part of shell"],
            [['--kill-match', '', 'true'], [], 'non-empty'],
            [['--kill-match=', 'true'], [], 'non-empty'],
            [['--kill-match'], [], 'non-empty'],
            [['--kill-exec'], [], 'needs a value'],
            [['--kill', 'true', '--kill-match', 'pqt-x', 'true'], [], 'not both'],
            [['--kill-exec=env', '--kill-match=pqt-x', 'true'], ['MEMGUARD_PROC_KILL' => $this->dir . '/none'], 'proc-kill not found'],
        ] as [$args, $env, $message]) {
            $process = $this->bin('memory-guard', $args, $env);
            self::assertSame(2, $process->getExitCode(), implode(' ', $args));
            self::assertStringStartsWith('ERROR: ', $process->getErrorOutput());
            self::assertStringContainsString($message, $process->getErrorOutput());
            self::assertStringNotContainsString('done rc=', $process->getErrorOutput());
        }
    }

    public function testCheckChangedSrcTestedListsUntestedClasses(): void
    {
        // Outside a repository, or without a tag: nothing to compare.
        self::assertSame([0, ''], $this->outcome($this->bin('check-changed-src-tested', [])));
        $this->git('init', '-q', '-b', 'main');
        $this->dump(['src/Billing/Invoice.php' => "<?php\n", 'src/Billing/Refund.php' => "<?php\n", 'tests/InvoiceTest.php' => "<?php\n// Invoice\n"]);
        $this->git('add', '.');
        $this->git('commit', '-qm', 'init');
        self::assertSame([0, ''], $this->outcome($this->bin('check-changed-src-tested', [])));
        $this->git('tag', 'v1.0.0');

        // Committed changes since the tag only (the working tree is ignored); deleted files are ignored.
        $this->dump(['src/Billing/Invoice.php' => "<?php\n// v2\n", 'src/Billing/Credit.php' => "<?php\n", 'src/Billing/CreditTest.txt' => "x\n", 'lib/Mailer.php' => "<?php\n", 'tests/Unit/CreditNoteTest.php' => "<?php\n// CreditNote only\n"]);
        $this->git('rm', '-q', 'src/Billing/Refund.php');
        $this->git('add', '.');
        $this->git('commit', '-qm', 'feat');
        $this->dump(['src/Billing/Draft.php' => "<?php\n"]);

        $hint = "Coverage hint: source classes changed since v1.0.0 that no test names (check them first if the coverage gate fails):\n  src/Billing/Credit.php\n";
        self::assertSame([0, $hint], $this->outcome($this->bin('check-changed-src-tested', [])));
        self::assertSame([1, $hint], $this->outcome($this->bin('check-changed-src-tested', ['--strict'])));

        // Options and environment: base, source and test directories.
        self::assertSame([0, ''], $this->outcome($this->bin('check-changed-src-tested', ['--base=HEAD'])));
        $lib = "Coverage hint: source classes changed since v1.0.0 that no test names (check them first if the coverage gate fails):\n  lib/Mailer.php\n";
        self::assertSame([0, $lib], $this->outcome($this->bin('check-changed-src-tested', ['--src', 'lib', '--tests=tests/'])));
        self::assertSame([0, $lib], $this->outcome($this->bin('check-changed-src-tested', [], ['COVERAGE_HINT_BASE' => 'v1.0.0', 'CHANGED_TESTS_SRC' => 'lib'])));
        $both = "Coverage hint: source classes changed since v1.0.0 that no test names (check them first if the coverage gate fails):\n  src/Billing/Credit.php\n  src/Billing/Invoice.php\n";
        self::assertSame([0, $both], $this->outcome($this->bin('check-changed-src-tested', [], ['BASE' => 'v1.0.0', 'CHANGED_TESTS_DIRS' => 'missing-dir'])));
    }

    public function testCheckChangedSrcTestedUsage(): void
    {
        $process = $this->bin('check-changed-src-tested', ['--help']);
        self::assertSame(0, $process->getExitCode());
        self::assertStringContainsString('Usage: check-changed-src-tested [options]', $process->getOutput());

        $this->git('init', '-q', '-b', 'main');
        $this->git('commit', '-q', '--allow-empty', '-m', 'init');
        foreach ([['--base'], ['--src='], ['--nope'], ['--base=v9.9.9']] as $args) {
            $process = $this->bin('check-changed-src-tested', $args);
            self::assertSame(2, $process->getExitCode(), implode(' ', $args));
            self::assertStringStartsWith('ERROR: ', $process->getErrorOutput());
        }
    }

    public function testMakeSnippets(): void
    {
        $bin = 'QUALITY_TOOLS_BIN=' . realpath(self::ROOT . '/bin');
        $mk = realpath(self::ROOT . '/resources/make');
        file_put_contents($this->dir . '/Makefile', "RELEASE_PHASES := lint=a b\nRELEASE_PHASE_FLAGS_b := -k\n"
            . "include {$mk}/heavy.mk\ninclude {$mk}/quiet.mk\ninclude {$mk}/release-phases.mk\n"
            . "a:\n\t@echo in-a lock=\$\$DOCKER_HEAVY_LOCK_HELD\nb:\n\t@echo in-b \$(findstring k,\$(firstword \$(MAKEFLAGS))); exit \$(FAILB)\n");
        $make = fn (array $args, array $env = []): Process => $this->exec(['make', '-s', '--no-print-directory', $bin, 'FAILB=0', ...$args], $env);

        // heavy-<target>: through the lock (released after), without it on CI or with HEAVY_LOCK empty.
        $process = $make(['heavy-a', 'HEAVY_LOCK_LABEL=app']);
        self::assertSame([0, "acquired by app: a (slot 1/1, group app)\nin-a lock=1\n"], $this->outcome($process));
        self::assertDirectoryDoesNotExist($this->dir . '/heavy.lock');
        self::assertSame([0, "in-a lock=\n"], $this->outcome($make(['heavy-a'], ['CI' => 'true'])));
        self::assertSame([0, "in-a lock=\n"], $this->outcome($make(['heavy-a', 'HEAVY_LOCK='])));
        self::assertSame([0, "in-a lock=1\n"], $this->outcome($make(['heavy-a'], ['DOCKER_HEAVY_LOCK_HELD' => '1'])));
        self::assertSame([0, "free (0/1 slots held)\n"], $this->firstLine($make(['heavy-status'])));
        self::assertSame([0, "heavy-status: HEAVY_LOCK is empty (no lock)\n"], $this->outcome($make(['heavy-status', 'HEAVY_LOCK='])));

        // release-phases: every phase in order, flags per phase, stop at the failing phase with the summary.
        $process = $make(['release-phases']);
        self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        self::assertMatchesRegularExpression("#^in-a lock=\nin-b k\nrelease-check phases:\n  OK   lint \\d+s\n  OK   b \\d+s\n$#", $process->getOutput());
        $process = $make(['release-phases', 'FAILB=3', 'RELEASE_PHASES_TITLE=gate', 'RELEASE_PHASE_DIR=out']);
        self::assertNotSame(0, $process->getExitCode());
        self::assertStringContainsString("gate phases:\n  OK   lint", $process->getOutput());
        self::assertStringContainsString('FAIL b', (string) file_get_contents($this->dir . '/out/summary.txt'));
        $process = $make(['release-phases', 'RELEASE_PHASES=']);
        self::assertSame(2, $process->getExitCode());
        self::assertStringContainsString('release-phases: set RELEASE_PHASES', $process->getOutput());

        // quiet: summary on screen, log in QUIET_LOG_DIR; the JUnit command is passed through.
        $process = $make(['quiet', 'T=a']);
        self::assertMatchesRegularExpression('#^OK a \(\d+s\) — full log: var/quiet/a\.log\n$#', $process->getOutput());
        $process = $make(['quiet', 'T=b', 'FAILB=2', 'QUIET_LOG_DIR=logs', 'QUIET_JUNIT_CMD=echo J', 'QUIET_JUNIT_DIRS=reports']);
        self::assertNotSame(0, $process->getExitCode());
        self::assertStringContainsString('FAIL b (', $process->getOutput());
        self::assertFileExists($this->dir . '/logs/b.log');
        self::assertSame(2, $make(['quiet'])->getExitCode());

        // check-changed-src-tested outside a repository: nothing to compare.
        self::assertSame([0, ''], $this->outcome($make(['check-changed-src-tested', 'COVERAGE_HINT_STRICT=1'])));
    }

    public function testMakeTestChanged(): void
    {
        $mk = realpath(self::ROOT . '/resources/make');
        file_put_contents($this->dir . '/Makefile', "include {$mk}/quiet.mk\n");
        $this->git('init', '-q', '-b', 'main');
        $this->dump(['src/Invoice.php' => "<?php\n", 'tests/InvoiceTest.php' => "<?php\n// Invoice\n"]);
        $this->git('add', '.');
        $this->git('commit', '-qm', 'init');
        $this->git('tag', 'v1.0.0');
        $make = fn (array $args): Process => $this->exec(['make', '-s', '--no-print-directory', 'QUALITY_TOOLS_BIN=' . realpath(self::ROOT . '/bin'), ...$args]);

        self::assertSame([0, "test-changed: no test covers the changes since the last tag\n"], $this->outcome($make(['test-changed'])));

        file_put_contents($this->dir . '/src/Invoice.php', "<?php\n// changed\n");
        // A fake PHPUnit (QUALITY_PHP_EXEC prefix + TEST_CHANGED_PHPUNIT) that writes no JUnit log and fails.
        $process = $make(['test-changed', 'QUALITY_PHP_EXEC=env', "TEST_CHANGED_PHPUNIT=sh -c 'echo phpunit \"\$\$@\"; exit 1' sh"]);
        // make exits 2 when the recipe fails (the fake PHPUnit exit code 1 is the recipe's).
        self::assertSame(2, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());
        self::assertStringStartsWith("test-changed: 1 test files\nphpunit --log-junit var/quiet/test-changed.junit.xml tests/InvoiceTest.php\n", $process->getOutput());
    }

    /**
     * @return array{int, string}
     */
    private function outcome(Process $process): array
    {
        return [(int) $process->getExitCode(), $process->getOutput()];
    }

    /**
     * @return array{int, string}
     */
    private function firstLine(Process $process): array
    {
        return [(int) $process->getExitCode(), strtok($process->getOutput(), "\n") . "\n"];
    }

    /**
     * @param list<string>               $args
     * @param array<string, string|bool> $env
     */
    private function bin(string $script, array $args, array $env = []): Process
    {
        return $this->exec(['sh', self::ROOT . '/bin/' . $script, ...$args], $env);
    }

    /**
     * @param array<int|string, string>  $command
     * @param array<string, string|bool> $env
     */
    private function exec(array $command, array $env = [], ?string $cwd = null): Process
    {
        $process = new Process(array_values($command), $cwd ?? $this->dir, [...$this->env, ...$env], null, 60.0);
        $process->run();

        return $process;
    }

    /**
     * @param list<string>               $command
     * @param array<string, string|bool> $env
     */
    private function start(array $command, array $env = [], ?string $cwd = null): Process
    {
        $process = new Process($command, $cwd ?? $this->dir, [...$this->env, ...$env], null, 60.0);
        $process->start();

        return $process;
    }

    /**
     * A PATH with the tools the shell helpers use but no procps (pkill, pgrep, ps), like a slim PHP image; a
     * `withpkill` directory next to it holds a fake pkill for the preflight check.
     */
    private function pathWithoutProcps(): string
    {
        $bin = $this->dir . '/noprocps';
        if (!is_dir($bin)) {
            mkdir($bin);
            foreach (['sh', 'tr', 'sleep', 'awk', 'cut', 'sort', 'head', 'sed', 'cat', 'mktemp', 'dirname', 'rm', 'env', 'grep', 'timeout', 'touch', 'date'] as $tool) {
                $found = trim($this->exec(['sh', '-c', 'command -v ' . $tool])->getOutput());
                if (str_starts_with($found, '/')) {
                    symlink($found, $bin . '/' . $tool);
                }
            }
            mkdir($this->dir . '/withpkill');
            file_put_contents($this->dir . '/withpkill/pkill', "#!/bin/sh\nexit 1\n");
            chmod($this->dir . '/withpkill/pkill', 0o755);
        }

        return $bin;
    }

    /** A process whose command line contains $marker, started and visible in /proc. */
    private function target(string $marker): Process
    {
        $process = $this->start([\PHP_BINARY, '-r', 'sleep(60);', '--', $marker]);
        $this->waitFor(static fn (): bool => str_contains((string) @file_get_contents('/proc/' . $process->getPid() . '/cmdline'), $marker));

        return $process;
    }

    /** A process ($0 = $marker) that ignores TERM: only KILL stops it. */
    private function stubbornTarget(string $marker): Process
    {
        $ready = $this->dir . '/' . $marker . '.ready';
        $process = $this->start(['sh', '-c', 'trap "" TERM; : > "$1"; while :; do sleep 1; done', $marker, $ready]);
        $this->waitFor(static fn (): bool => is_file($ready));

        return $process;
    }

    private function waitFor(callable $condition): void
    {
        for ($i = 0; $i < 100 && !$condition(); ++$i) {
            usleep(50_000);
            clearstatcache();
        }
        self::assertTrue($condition(), 'condition not reached');
    }

    private function deadPid(): int
    {
        $process = new Process(['sh', '-c', 'echo $$']);
        $process->run();

        return (int) trim($process->getOutput());
    }

    /**
     * @param array<string, string> $files
     */
    private function dump(array $files): void
    {
        foreach ($files as $path => $content) {
            (new Filesystem())->dumpFile($this->dir . '/' . $path, $content);
        }
    }

    private function git(string ...$args): void
    {
        $process = $this->exec(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', '-c', 'commit.gpgsign=false', ...$args]);
        self::assertTrue($process->isSuccessful(), $process->getErrorOutput());
    }
}
