<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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
     * Block destructive Artisan commands (migrate:fresh, db:wipe, ...) in production.
     */
    private function configureDatabase(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }
}
