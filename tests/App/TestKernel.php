<?php

declare(strict_types=1);

namespace Stijnhau\HealthBundle\Tests\App;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Psr\Log\NullLogger;
use Stijnhau\HealthBundle\StijnhauHealthBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/** An app with nothing but the bundle, and a database that is there or not. */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $config of stijnhau_health
     */
    public function __construct(private readonly array $config = [], private readonly string $database = ':memory:', private readonly bool $ownCheck = false)
    {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new StijnhauHealthBundle()];
    }

    public function getProjectDir(): string
    {
        return sys_get_temp_dir().'/health-bundle/'.md5(serialize([$this->config, $this->database, $this->ownCheck]));
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['test' => true, 'secret' => 'test', 'messenger' => true]);
        $container->extension('stijnhau_health', $this->config);
        $services = $container->services()->defaults()->autoconfigure();
        $services->set('logger', NullLogger::class);
        $services->set('database_connection', Connection::class)
            ->factory([DriverManager::class, 'getConnection'])
            ->args([['driver' => 'pdo_sqlite', 'path' => $this->database]]);
        if ($this->ownCheck) {
            $services->set(FullDiskCheck::class);
        }
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@StijnhauHealthBundle/config/routes.php');
    }
}
