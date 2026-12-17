<?php

declare(strict_types=1);

namespace Tests\Unit\Foundation;

use App\Foundation\Application;
use Illuminate\Container\Container;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\TestCase;

final class ApplicationTest extends TestCase
{
    protected function tearDown(): void
    {
        Container::setInstance(null);
        RecordingProvider::$calls = [];
    }

    public function test_it_is_the_global_container_and_knows_the_project_root(): void
    {
        $app = new Application('/srv/app');

        $this->assertSame($app, Container::getInstance());
        $this->assertSame($app, $app->make('app'));
        $this->assertSame($app, $app->make(Container::class));
        $this->assertSame('/srv/app', $app->make('path.base'));
        $this->assertSame('/srv/app/routes/x.php', $app->basePath('/routes/x.php'));
        $this->assertSame('/srv/app', $app->basePath());
        $this->assertFalse($app->runningUnitTests());
    }

    public function test_providers_register_first_and_boot_once_with_injection(): void
    {
        $app = new Application('/srv/app');
        $app->register(RecordingProvider::class);
        $app->register(RecordingProvider::class);
        $this->assertSame(['register'], RecordingProvider::$calls, 'registered once, not booted yet');

        $app->boot();
        $app->boot();

        $this->assertSame(['register', 'boot:/srv/app'], RecordingProvider::$calls);
        $this->assertTrue($app->isBooted());
    }

    public function test_a_provider_registered_after_boot_boots_at_once(): void
    {
        $app = new Application('/srv/app');
        $app->boot();

        $app->register(new RecordingProvider($app));

        $this->assertSame(['register', 'boot:/srv/app'], RecordingProvider::$calls);
    }

    public function test_configure_registers_and_boots_the_application_providers(): void
    {
        $app = Application::configure(dirname(__DIR__, 3));

        $this->assertTrue($app->isBooted());
        foreach (['router', 'url', 'db', 'validation', 'translator', 'events'] as $service) {
            $this->assertTrue($app->bound($service), $service);
        }
    }
}

final class RecordingProvider extends ServiceProvider
{
    /** @var list<string> */
    public static array $calls = [];

    public function register(): void
    {
        self::$calls[] = 'register';
    }

    public function boot(Application $app): void
    {
        self::$calls[] = 'boot:'.$app->basePath();
    }
}
