<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Contracts\Translation\Translator as TranslatorContract;
use Illuminate\Contracts\Validation\Factory as FactoryContract;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\DatabasePresenceVerifier;
use Illuminate\Validation\Factory;

/**
 * illuminate/validation with Spanish messages (lang/es/validation.php), the
 * language financiero staff read. Controllers validate with
 * Controller::validate(); a failure answers 422 (see App\Http\Kernel).
 */
final class ValidationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('translator', fn ($app) => new Translator(
            new FileLoader(new Filesystem(), $app->basePath('lang')),
            'es',
        ));
        $this->app->alias('translator', TranslatorContract::class);

        $this->app->singleton('validation', function ($app): Factory {
            $factory = new Factory($app->make('translator'), $app);
            // exists/unique query the tenant DB through illuminate/database.
            if ($app->bound('db')) {
                $factory->setPresenceVerifier(new DatabasePresenceVerifier($app->make('db')));
            }

            return $factory;
        });
        $this->app->alias('validation', FactoryContract::class);
        $this->app->alias('validation', Factory::class);
    }
}
