<?php

declare(strict_types=1);

namespace Stijnhau\HealthBundle\EventListener;

use Symfony\Component\Messenger\Event\WorkerRunningEvent;

/**
 * Touches a file each time a messenger:consume worker goes round, about once a second when idle. A worker has no web
 * server to ask, so its container's healthcheck looks at how old the file is: a worker that hangs stops touching it.
 */
final readonly class WorkerHeartbeatListener
{
    public function __construct(private string $file)
    {
    }

    public function __invoke(WorkerRunningEvent $event): void
    {
        // Silenced: a file that can't be written must make the container unhealthy, not stop the worker.
        @touch($this->file);
    }
}
