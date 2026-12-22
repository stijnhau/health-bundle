<?php

declare(strict_types=1);

namespace Stijnhau\HealthBundle\Check;

/**
 * Something the app can't do without. Implement it in the app to add a check to /health; with
 * autoconfiguration there is nothing else to set up.
 */
interface HealthCheck
{
    /** The name in the response, such as "database". Everybody can read it. */
    public function name(): string;

    /**
     * Returns when all is well. Keep it quick: it runs every few seconds.
     *
     * @throws \Throwable when it isn't; the reason is logged, not shown
     */
    public function check(): void;
}
