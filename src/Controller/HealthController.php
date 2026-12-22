<?php

declare(strict_types=1);

namespace Stijnhau\HealthBundle\Controller;

use Psr\Log\LoggerInterface;
use Stijnhau\HealthBundle\Check\HealthCheck;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * 200 when every check passes, 503 when one doesn't. A web server that runs but can't reach its database is as good
 * as down for every real page, which "is the process running" doesn't notice.
 */
final readonly class HealthController
{
    public const string ROUTE = 'stijnhau_health';

    /**
     * @param iterable<HealthCheck> $checks
     */
    public function __construct(private iterable $checks, private LoggerInterface $logger)
    {
    }

    public function __invoke(): JsonResponse
    {
        $results = [];
        foreach ($this->checks as $check) {
            try {
                $check->check();
                $results[$check->name()] = true;
            } catch (\Throwable $e) {
                $results[$check->name()] = false;
                $this->logger->error('Health check "{check}" failed: {reason}', [
                    'check' => $check->name(),
                    'reason' => $e->getMessage(),
                    'exception' => $e,
                ]);
            }
        }
        $healthy = !\in_array(false, $results, true);

        return new JsonResponse(
            ['status' => $healthy ? 'ok' : 'unhealthy', 'checks' => (object) $results],
            $healthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE,
            ['Cache-Control' => 'no-store'],
        );
    }
}
