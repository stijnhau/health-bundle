<?php

declare(strict_types=1);

namespace Stijnhau\HealthBundle;

use Stijnhau\HealthBundle\Check\DatabaseCheck;
use Stijnhau\HealthBundle\Check\HealthCheck;
use Stijnhau\HealthBundle\Check\RedisCheck;
use Stijnhau\HealthBundle\Controller\HealthController;
use Stijnhau\HealthBundle\EventListener\WorkerHeartbeatListener;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

/**
 * stijnhau_health:
 *     database: true                                      # ask Doctrine's default connection
 *     redis: ~                                            # DSN of the Redis to ask, such as '%env(REDIS_URL)%'
 *     heartbeat_file: /tmp/messenger-worker-heartbeat     # null: none
 */
final class StijnhauHealthBundle extends AbstractBundle
{
    public const string CHECK_TAG = 'stijnhau_health.check';

    protected string $extensionAlias = 'stijnhau_health';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->booleanNode('database')->defaultTrue()->end()
                ->scalarNode('redis')->defaultNull()->end()
                ->scalarNode('heartbeat_file')->defaultValue('/tmp/messenger-worker-heartbeat')->end()
            ->end();
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->registerForAutoconfiguration(HealthCheck::class)->addTag(self::CHECK_TAG);
        $services = $container->services()->defaults()->private();

        if ($config['database']) {
            $services->set(DatabaseCheck::class)
                ->args([service('database_connection')])
                ->tag(self::CHECK_TAG);
        }
        if (null !== $config['redis']) {
            $services->set(RedisCheck::class)
                ->args([$config['redis']])
                ->tag(self::CHECK_TAG);
        }

        $services->set(HealthController::class)
            ->args([tagged_iterator(self::CHECK_TAG), service('logger')])
            ->tag('controller.service_arguments')
            ->public();

        if (null !== $config['heartbeat_file'] && class_exists(WorkerRunningEvent::class)) {
            $services->set(WorkerHeartbeatListener::class)
                ->args([$config['heartbeat_file']])
                ->tag('kernel.event_listener', ['event' => WorkerRunningEvent::class]);
        }
    }
}
