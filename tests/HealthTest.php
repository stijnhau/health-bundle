<?php

declare(strict_types=1);

namespace Stijnhau\HealthBundle\Tests;

use PHPUnit\Framework\TestCase;
use Stijnhau\HealthBundle\Tests\App\TestKernel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class HealthTest extends TestCase
{
    protected function tearDown(): void
    {
        restore_exception_handler();
    }

    public function testHealthyWhenTheDatabaseAnswers(): void
    {
        $response = $this->get(new TestKernel());

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('{"status":"ok","checks":{"database":true}}', $response->getContent());
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertSame([], $response->headers->getCookies(), 'no session for a health check');
    }

    public function testUnhealthyWhenTheDatabaseIsGone(): void
    {
        $response = $this->get(new TestKernel(database: '/nowhere/at/all.db'));

        self::assertSame(503, $response->getStatusCode());
        self::assertSame('{"status":"unhealthy","checks":{"database":false}}', $response->getContent());
    }

    public function testUnhealthyWhenRedisIsGoneThoughTheDatabaseAnswers(): void
    {
        $response = $this->get(new TestKernel(['redis' => 'redis://127.0.0.1:1/2?persistent_id=app']));

        self::assertSame(503, $response->getStatusCode());
        self::assertSame('{"status":"unhealthy","checks":{"database":true,"redis":false}}', $response->getContent());
    }

    public function testAnAppAddsItsOwnCheckAndTheReasonStaysPrivate(): void
    {
        $response = $this->get(new TestKernel(['database' => false], ownCheck: true));

        self::assertSame(503, $response->getStatusCode());
        self::assertSame('{"status":"unhealthy","checks":{"disk":false}}', $response->getContent());
    }

    public function testWithoutChecksItOnlySaysTheAppAnswers(): void
    {
        self::assertSame('{"status":"ok","checks":{}}', $this->get(new TestKernel(['database' => false]))->getContent());
    }

    private function get(TestKernel $kernel): Response
    {
        return $kernel->handle(Request::create('/health'));
    }
}
