<?php

declare(strict_types=1);

namespace Tests\Unit\Providers;

use App\Foundation\Application;
use App\Http\Kernel;
use App\Providers\DatabaseServiceProvider;
use App\Providers\RouteServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use PDO;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class DatabaseServiceProviderTest extends TestCase
{
    use ThrowawayDatabase {
        tearDown as dropThrowawayDatabase;
    }

    protected function tearDown(): void
    {
        $this->dropThrowawayDatabase();
        Container::setInstance(null);
    }

    public function test_the_connections_read_like_app_query(): void
    {
        $config = DatabaseServiceProvider::connectionConfig(['host' => 'db', 'port' => 3307, 'database' => 'cubarral', 'username' => 'u', 'password' => 'p']);

        $this->assertSame(['driver' => 'mysql', 'host' => 'db', 'port' => 3307, 'database' => 'cubarral', 'username' => 'u', 'password' => 'p'], array_slice($config, 0, 6));
        $this->assertSame('utf8', $config['charset']);
        $this->assertFalse($config['options'][PDO::ATTR_STRINGIFY_FETCHES]);
        $this->assertFalse($config['options'][PDO::ATTR_EMULATE_PREPARES]);
    }

    public function test_booting_opens_no_connection_and_eloquent_resolves_through_the_capsule(): void
    {
        $app = new Application('/srv/app');
        $app->register(DatabaseServiceProvider::class);
        $app->boot();

        $this->assertSame([], $app->make('db')->getConnections());
        $this->assertSame('tenant', $app->make('db')->getDefaultConnection());
        $this->assertSame($app->make('db'), Model::getConnectionResolver());
    }

    #[RunInSeparateProcess]
    public function test_route_model_binding_finds_the_row_or_goes_home(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE almbodegas (codigo INT PRIMARY KEY, nombre VARCHAR(40))');
        $con->query("INSERT INTO almbodegas VALUES (3, 'Principal')");
        if (! defined('URL')) {
            define('URL', 'http://app');
        }

        $app = new Application(dirname(__DIR__, 3));
        $app->register(DatabaseServiceProvider::class);
        $app->register(RouteServiceProvider::class);
        $app->boot();
        $credentials = [
            'host' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            'port' => (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306),
            'database' => (string) $this->database,
            'username' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            'password' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
        ];
        $factory = new ConnectionFactory($app);
        $app->make(Capsule::class)->getDatabaseManager()->extend('tenant', fn ($config, $name) => $factory->make(DatabaseServiceProvider::connectionConfig($credentials), $name));
        $app->make('router')->middleware('web')->get('demo/bodegas/{bodega}', fn (Bodega $bodega) => $bodega);

        $found = $this->handle($app, 'demo/bodegas/3');
        $this->assertSame(['codigo' => 3, 'nombre' => 'Principal'], json_decode((string) $found->getContent(), true), 'Eloquent casts an incrementing key');
        $this->assertSame(3, $app->make('db')->selectOne('SELECT codigo FROM almbodegas')->codigo, 'an INT column reads as int, as App\Query reads it');

        $missing = $this->handle($app, 'demo/bodegas/4');
        $this->assertSame('http://app/principal/inicio', $missing->headers->get('Location'));
    }

    private function handle(Application $app, string $url): \Symfony\Component\HttpFoundation\Response
    {
        $request = Request::create('/'.$url);
        $request->attributes->set(Kernel::LEGACY_URL, $url);

        return $app->make(Kernel::class)->handle($request);
    }
}

final class Bodega extends Model
{
    protected $table = 'almbodegas';

    protected $primaryKey = 'codigo';

    public $timestamps = false;
}
