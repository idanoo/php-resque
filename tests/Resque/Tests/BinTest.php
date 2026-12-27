<?php

declare(strict_types=1);

namespace Resque\Test;

/**
 * bin/resque tests, run as a real process so that signals and the environment are too.
 *
 * @package        Resque/Tests
 * @author         Daniel Mason <daniel@m2.nz>
 * @license        http://www.opensource.org/licenses/mit-license.php
 */

class BinTest extends TestCase
{
    /** @var resource|null */
    private $worker = null;

    private string $log = '';

    public function setUp(): void
    {
        if (!function_exists('pcntl_fork')) {
            static::markTestSkipped('pcntl is required to signal a worker');
        }

        parent::setUp();
    }

    public function tearDown(): void
    {
        if (is_resource($this->worker)) {
            proc_terminate($this->worker, SIGKILL);
            proc_close($this->worker);
        }
    }

    public function testStartsWithoutALogLevel()
    {
        $this->startWorker();
        \Resque\Resque::enqueue('jobs', '\Resque\Test\TestJob');

        $this->waitUntil(static fn() => \Resque\Stat::get('processed') === 1);
        static::assertSame(0, $this->signalAndWait(SIGQUIT), $this->workerOutput());
    }

    public function testUsr1KillsTheRunningJobAndKeepsTheWorker()
    {
        $this->startWorkerOnALongJob(seconds: 10);

        proc_terminate($this->worker, SIGUSR1);
        $this->waitUntil(static fn() => \Resque\Stat::get('failed') === 1);
        static::assertStringContainsString('killed by signal 9', $this->redis->lindex('resque:failed', 0));

        \Resque\Resque::enqueue('jobs', '\Resque\Test\TestJob');
        $this->waitUntil(static fn() => \Resque\Stat::get('processed') === 2);
    }

    public function testTermKillsTheRunningJobAndExits()
    {
        $this->startWorkerOnALongJob(seconds: 10);

        static::assertSame(0, $this->signalAndWait(SIGTERM), $this->workerOutput());
        static::assertEquals('started', $this->redis->get('resque:long-job'));
        static::assertEquals(1, \Resque\Stat::get('failed'));
    }

    public function testQuitLetsTheRunningJobFinish()
    {
        $this->startWorkerOnALongJob(seconds: 1);

        static::assertSame(0, $this->signalAndWait(SIGQUIT), $this->workerOutput());
        static::assertEquals('finished', $this->redis->get('resque:long-job'));
        static::assertEquals(0, \Resque\Stat::get('failed'));
    }

    public function testSignalDoesNotDisturbAWorkerBlockedOnRedis()
    {
        $this->startWorker(['BLOCKING' => '1', 'INTERVAL' => '2']);
        $this->waitUntil(fn() => (int)$this->redis->info()['blocked_clients'] === 1);

        proc_terminate($this->worker, SIGCONT);
        \Resque\Resque::enqueue('jobs', '\Resque\Test\TestJob');

        $this->waitUntil(static fn() => \Resque\Stat::get('processed') === 1);
        static::assertSame('', $this->workerOutput());
    }

    private function startWorkerOnALongJob(int $seconds): void
    {
        \Resque\Resque::enqueue('jobs', '\Resque\Test\LongRunningJob', ['seconds' => $seconds]);
        $this->startWorker();
        $this->waitUntil(fn() => $this->redis->get('resque:long-job') === 'started');
    }

    private function startWorker(array $environment = []): void
    {
        $this->log = tempnam(sys_get_temp_dir(), prefix: 'resque');
        $environment += ['QUEUE' => 'jobs', 'INTERVAL' => '1', 'REDIS_BACKEND' => RESQUE_TEST_SERVER];
        $environment += getenv();
        unset($environment['LOGLEVEL']);

        $this->worker = proc_open(
            [PHP_BINARY, dirname(__DIR__, levels: 3) . '/bin/resque'],
            [1 => ['file', $this->log, 'a'], 2 => ['file', $this->log, 'a']],
            $pipes,
            env_vars: $environment
        );
    }

    /**
     * Signal the worker and return its exit code, which has to come well before a long job would end
     */
    private function signalAndWait(int $signal): int
    {
        proc_terminate($this->worker, $signal);
        $this->waitUntil(fn() => !proc_get_status($this->worker)['running']);

        return proc_get_status($this->worker)['exitcode'];
    }

    private function waitUntil(callable $condition): void
    {
        $deadline = microtime(true) + 5;
        while (!$condition()) {
            if (microtime(true) > $deadline) {
                static::fail('Timed out. Worker output: ' . $this->workerOutput());
            }

            usleep(20_000);
        }
    }

    private function workerOutput(): string
    {
        return (string)file_get_contents($this->log);
    }
}
