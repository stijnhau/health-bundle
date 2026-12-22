<?php

declare(strict_types=1);

namespace Stijnhau\HealthBundle\Tests\App;

use Stijnhau\HealthBundle\Check\HealthCheck;

final class FullDiskCheck implements HealthCheck
{
    public function name(): string
    {
        return 'disk';
    }

    public function check(): void
    {
        throw new \RuntimeException('No space left on /secret/path');
    }
}
