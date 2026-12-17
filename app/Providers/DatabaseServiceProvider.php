<?php

declare(strict_types=1);

namespace App\Providers;

use App\CentralDatabase;
use App\Database;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use PDO;

/**
 * illuminate/database over financiero's connections: `tenant` (the request's
 * tenant DB, App\Database::configFor()) is the default, `central` is the
 * tenant registry (only with TENANCY_ENABLED=true). Their credentials are read
 * when a connection is first used, so a request that never queries through
 * Illuminate does not resolve or open anything.
 *
 * The PDO options are the legacy Conexion's (string fetches, emulated
 * prepares), so a query moved to the builder reads the same values.
 */
final class DatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Capsule::class, function ($app): Capsule {
            $capsule = new Capsule($app);
            $capsule->addConnection(['driver' => 'mysql'], 'tenant');
            $capsule->addConnection(['driver' => 'mysql'], 'central');
            $capsule->getDatabaseManager()->setDefaultConnection('tenant');

            $factory = new ConnectionFactory($app);
            $capsule->getDatabaseManager()->extend('tenant', fn () => $factory->make(self::connectionConfig(Database::configFor()), 'tenant'));
            $capsule->getDatabaseManager()->extend('central', fn () => $factory->make(self::connectionConfig(CentralDatabase::config()), 'central'));

            $capsule->setEventDispatcher($app->bound('events') ? $app['events'] : new Dispatcher($app));
            $capsule->setAsGlobal();
            $capsule->bootEloquent();

            return $capsule;
        });
        $this->app->singleton('db', fn ($app) => $app->make(Capsule::class)->getDatabaseManager());
        $this->app->alias('db', DatabaseManager::class);
    }

    public function boot(): void
    {
        // Eloquent models resolve their connection through the capsule.
        $this->app->make(Capsule::class);
    }

    /**
     * @param  array{host: string, port: int, database: string, username: string, password: string}  $credentials
     * @return array<string, mixed>
     */
    public static function connectionConfig(array $credentials): array
    {
        return [
            'driver' => 'mysql',
            'host' => $credentials['host'],
            'port' => $credentials['port'],
            'database' => $credentials['database'],
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'charset' => 'utf8',
            'collation' => null,
            'prefix' => '',
            'options' => [
                PDO::ATTR_STRINGIFY_FETCHES => true,
                PDO::ATTR_EMULATE_PREPARES => true,
            ],
        ];
    }
}
