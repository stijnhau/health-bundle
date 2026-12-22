<?php

declare(strict_types=1);

namespace Stijnhau\HealthBundle\Check;

use Symfony\Component\Cache\Adapter\RedisAdapter;

/** Also for Valkey. */
final readonly class RedisCheck implements HealthCheck
{
    private const float TIMEOUT = 1.0;

    public function __construct(#[\SensitiveParameter] private string $dsn)
    {
    }

    public function name(): string
    {
        return 'redis';
    }

    public function check(): void
    {
        // A connection of its own: the short timeouts must not end up on one the app keeps open and shares.
        $dsn = rtrim((string) preg_replace('/(?<=[?&])persistent(_id)?=[^&]*(&|$)/', '', $this->dsn), '?&');

        RedisAdapter::createConnection($dsn, ['timeout' => self::TIMEOUT, 'read_timeout' => self::TIMEOUT, 'lazy' => false])->ping();
    }
}
