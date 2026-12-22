<?php

declare(strict_types=1);

namespace Stijnhau\HealthBundle\Tests;

use PHPUnit\Framework\TestCase;
use Stijnhau\HealthBundle\Tests\App\TestKernel;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Worker;

final class WorkerHeartbeatTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir().'/health-bundle-heartbeat';
        @unlink($this->file);
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        restore_exception_handler();
    }

    public function testARunningWorkerKeepsTheFileFresh(): void
    {
        touch($this->file, time() - 600);

        $this->runWorker(['heartbeat_file' => $this->file]);

        clearstatcache();
        self::assertGreaterThan(time() - 60, filemtime($this->file));
    }

    public function testItCanBeSwitchedOff(): void
    {
        $this->runWorker(['heartbeat_file' => null]);

        self::assertFileDoesNotExist($this->file);
    }

    public function testAFileThatCannotBeWrittenDoesNotStopTheWorker(): void
    {
        $this->runWorker(['heartbeat_file' => '/nowhere/at/all']);

        self::assertFileDoesNotExist('/nowhere/at/all');
    }

    /**
     * @param array<string, mixed> $config
     */
    private function runWorker(array $config): void
    {
        $kernel = new TestKernel($config);
        $kernel->boot();
        $dispatcher = $kernel->getContainer()->get('event_dispatcher');
        \assert($dispatcher instanceof EventDispatcherInterface);
        $dispatcher->dispatch(new WorkerRunningEvent(new Worker([], new MessageBus()), true));
    }
}
