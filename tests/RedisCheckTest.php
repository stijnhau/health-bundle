<?php

declare(strict_types=1);

namespace Stijnhau\HealthBundle\Tests;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Stijnhau\HealthBundle\Check\RedisCheck;

#[RequiresPhpExtension('redis')]
final class RedisCheckTest extends TestCase
{
    /** @var resource */
    private $server;
    private string $log;
    private string $address;

    /** A tiny Redis that says yes to everything and writes down what it is asked. */
    protected function setUp(): void
    {
        $this->log = (string) tempnam(sys_get_temp_dir(), 'redis');
        $server = proc_open([\PHP_BINARY, __DIR__.'/App/fake-redis.php', $this->log], [1 => ['pipe', 'w']], $pipes);
        \assert(\is_resource($server));
        $this->server = $server;
        $this->address = trim((string) fgets($pipes[1]));
    }

    protected function tearDown(): void
    {
        proc_terminate($this->server);
        unlink($this->log);
    }

    #[TestWith(['', ''])]
    #[TestWith(['/3?persistent_id=app', 'SELECT 3'])]
    #[TestWith(['/3?persistent_id=app&prefix=x', 'SELECT 3'])]
    #[TestWith(['?persistent=1', ''])]
    public function testAnAnswerIsEnough(string $dsn, string $expected): void
    {
        new RedisCheck('redis://'.$this->address.$dsn)->check();

        $commands = (string) file_get_contents($this->log);
        self::assertStringContainsString('PING', $commands);
        self::assertStringContainsString($expected, $commands);
    }

    public function testNoAnswerIsAFailure(): void
    {
        $this->expectException(\Throwable::class);

        new RedisCheck('redis://127.0.0.1:1')->check();
    }
}
