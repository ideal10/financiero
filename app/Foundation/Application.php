<?php

declare(strict_types=1);

namespace App\Foundation;

use App\Providers\DatabaseServiceProvider;
use App\Providers\RouteServiceProvider;
use App\Providers\ValidationServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Support\ServiceProvider;

/**
 * The service container of a request or a command, Laravel style: it knows the
 * project root, registers the service providers (register(), then boot() once
 * every provider is registered) and is the global container instance, so
 * app(), the facades and Container::getInstance() all resolve from it.
 */
final class Application extends Container
{
    /**
     * @var list<class-string<ServiceProvider>>
     */
    public const array PROVIDERS = [
        DatabaseServiceProvider::class,
        ValidationServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /** @var array<class-string<ServiceProvider>, ServiceProvider> */
    private array $providers = [];

    private bool $booted = false;

    public function __construct(private readonly string $basePath)
    {
        static::setInstance($this);
        $this->instance('app', $this);
        $this->instance(Container::class, $this);
        $this->instance(self::class, $this);
        $this->instance('path.base', $basePath);
    }

    /**
     * An application with the providers of PROVIDERS registered and booted.
     */
    public static function configure(string $basePath): self
    {
        $app = new self($basePath);
        foreach (self::PROVIDERS as $provider) {
            $app->register($provider);
        }
        $app->boot();

        return $app;
    }

    public function basePath(string $path = ''): string
    {
        return $this->basePath.($path !== '' ? '/'.ltrim($path, '/') : '');
    }

    /**
     * @param  ServiceProvider|class-string<ServiceProvider>  $provider
     */
    public function register(ServiceProvider|string $provider): ServiceProvider
    {
        $name = is_string($provider) ? $provider : $provider::class;
        if (isset($this->providers[$name])) {
            return $this->providers[$name];
        }

        $provider = is_string($provider) ? new $provider($this) : $provider;
        $provider->register();
        $this->providers[$name] = $provider;

        if ($this->booted) {
            $this->bootProvider($provider);
        }

        return $provider;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        foreach ($this->providers as $provider) {
            $this->bootProvider($provider);
        }
        $this->booted = true;
    }

    public function isBooted(): bool
    {
        return $this->booted;
    }

    /**
     * Asked by illuminate/console's prompts; there is no testing mode to report.
     */
    public function runningUnitTests(): bool
    {
        return false;
    }

    private function bootProvider(ServiceProvider $provider): void
    {
        if (method_exists($provider, 'boot')) {
            $this->call([$provider, 'boot']);
        }
    }
}
