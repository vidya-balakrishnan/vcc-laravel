<?php

declare(strict_types=1);

namespace App\Providers;

use App\Exceptions\ProtectedDatabaseException;
use Carbon\CarbonImmutable;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Artisan commands that can create, alter, seed or wipe schema or data.
     */
    private const array SCHEMA_CHANGING_COMMANDS = [
        'migrate',
        'migrate:install',
        'migrate:fresh',
        'migrate:refresh',
        'migrate:reset',
        'migrate:rollback',
        'db:wipe',
        'db:seed',
    ];

    /**
     * Contract-to-implementation bindings for the service container.
     *
     * Add an entry only when an Application\Contracts interface has a concrete
     * Infrastructure implementation, e.g. PaymentGateway::class => StripeGateway::class.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [];

    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDates();
        $this->configureModels();
        $this->configureDatabase();
    }

    /**
     * Use immutable dates so values cannot be mutated by reference.
     */
    private function configureDates(): void
    {
        Date::use(CarbonImmutable::class);
    }

    /**
     * Outside production, fail loudly on lazy loading, missing attributes and
     * silently discarded (non-fillable) attributes.
     */
    private function configureModels(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
    }

    /**
     * Block destructive Artisan commands in production, and every schema- or
     * data-changing command while the shared VCC database is protected.
     */
    private function configureDatabase(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());

        Event::listen(CommandStarting::class, static function (CommandStarting $event): void {
            if (
                config()->boolean('database.protected')
                && in_array($event->command, self::SCHEMA_CHANGING_COMMANDS, true)
            ) {
                throw ProtectedDatabaseException::forCommand((string) $event->command);
            }
        });
    }
}
