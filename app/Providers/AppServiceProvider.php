<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\CallLog;
use App\Application\Contracts\CallMessages;
use App\Application\Contracts\CallScripts;
use App\Application\Contracts\DirectoryAuthenticator;
use App\Application\Contracts\MessageMinders;
use App\Application\Contracts\OnCallDirectory;
use App\Application\Contracts\RecordingSource;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Application\Contracts\SecretCipher;
use App\Application\Contracts\SiteAccountDirectory;
use App\Exceptions\ProtectedDatabaseException;
use App\Infrastructure\Auth\VccUserProvider;
use App\Infrastructure\ExternalServices\HttpRecordingSource;
use App\Infrastructure\ExternalServices\LdapDirectoryAuthenticator;
use App\Infrastructure\ExternalServices\NullReportingUserProvisioner;
use App\Infrastructure\ExternalServices\PentahoReportingUserProvisioner;
use App\Infrastructure\Persistence\LegacySiteAccountDirectory;
use App\Infrastructure\Persistence\OpenAnswerCallMessages;
use App\Infrastructure\Persistence\OpenAnswerMessageMinders;
use App\Infrastructure\Persistence\OpenAnswerOnCall;
use App\Infrastructure\Persistence\ReplicationCallLog;
use App\Infrastructure\Persistence\SqlServerCallScripts;
use App\Infrastructure\Security\LegacyCipher;
use App\Infrastructure\Security\LegacyPasswordHasher;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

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
    public function register(): void
    {
        $this->app->singleton(DirectoryAuthenticator::class, static fn(Application $app): DirectoryAuthenticator => new LdapDirectoryAuthenticator(
            host: config()->string('services.ldap.host'),
            domain: config()->string('services.ldap.domain'),
            logger: $app->make(LoggerInterface::class),
            timeoutSeconds: config()->integer('services.ldap.timeout'),
        ));

        $this->app->singleton(LegacyCipher::class, static fn(): LegacyCipher => new LegacyCipher(config()->string('hashing.vcc.salt')));
        $this->app->alias(LegacyCipher::class, SecretCipher::class);
        $this->app->singleton(SiteAccountDirectory::class, LegacySiteAccountDirectory::class);
        $this->app->singleton(CallLog::class, ReplicationCallLog::class);
        $this->app->singleton(CallMessages::class, OpenAnswerCallMessages::class);
        $this->app->singleton(CallScripts::class, SqlServerCallScripts::class);
        $this->app->singleton(MessageMinders::class, OpenAnswerMessageMinders::class);
        $this->app->singleton(OnCallDirectory::class, OpenAnswerOnCall::class);
        $this->app->singleton(RecordingSource::class, static fn(Application $app): RecordingSource => new HttpRecordingSource(
            http: $app->make(HttpFactory::class),
            logger: $app->make(LoggerInterface::class),
            timeoutSeconds: config()->integer('vcc.calls.recording_timeout'),
        ));

        // Pentaho sync stays off unless explicitly enabled, so local reviews never touch live reporting.
        $this->app->singleton(ReportingUserProvisioner::class, static fn(Application $app): ReportingUserProvisioner => config()->boolean('services.pentaho.enabled')
            ? new PentahoReportingUserProvisioner(
                http: $app->make(HttpFactory::class),
                baseUrl: config()->string('services.pentaho.url'),
                basicAuth: config()->string('services.pentaho.auth'),
                logger: $app->make(LoggerInterface::class),
                timeoutSeconds: config()->integer('services.pentaho.timeout'),
            )
            : new NullReportingUserProvisioner($app->make(LoggerInterface::class)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('use-tools', static fn(User $user): bool => $user->canUseTools());
        $this->configureUrls();
        $this->configureDates();
        $this->configureModels();
        $this->configureDatabase();
        $this->configurePasswordHashing();
        $this->configureAuthentication();
    }

    private function configureAuthentication(): void
    {
        Auth::provider('vcc', static fn(Application $app): VccUserProvider => new VccUserProvider(
            $app->make('hash'),
            $app->make(DirectoryAuthenticator::class),
        ));
    }

    /**
     * Passwords stay readable by the legacy .NET portal while both share `users`.
     */
    private function configurePasswordHashing(): void
    {
        Hash::extend('vcc', static fn(): LegacyPasswordHasher => new LegacyPasswordHasher(
            salt: config()->string('hashing.vcc.salt'),
            writeLegacy: config()->boolean('hashing.vcc.write_legacy'),
            bcryptRounds: config()->integer('hashing.bcrypt.rounds'),
        ));
    }

    /**
     * Use immutable dates so values cannot be mutated by reference.
     */
    /**
     * The .NET portal forced HTTPS ([RequiresSSL]); do the same outside local development.
     */
    private function configureUrls(): void
    {
        URL::forceHttps($this->app->isProduction());
    }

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
