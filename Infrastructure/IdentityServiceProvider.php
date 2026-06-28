<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure;

use App\Modules\Identity\Application\Actions\CreateUserAction;
use App\Modules\Identity\Application\Actions\DeleteUserAction;
use App\Modules\Identity\Application\Actions\ListUsersAction;
use App\Modules\Identity\Application\Actions\PingIdentityAction;
use App\Modules\Identity\Application\Actions\ResolveUserAction;
use App\Modules\Identity\Application\Actions\ShowUserAction;
use App\Modules\Identity\Application\Actions\UpdateUserAction;
use App\Modules\Identity\Application\IdentityClient;
use App\Modules\Identity\Application\IdentityServiceFacade;
use App\Modules\Identity\Infrastructure\Persistence\UserRepository;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(IdentityServiceFacade::class);
        $this->app->singleton(IdentityClient::class);

        // Repository
        $this->app->singleton(UserRepository::class);

        // Actions
        $this->app->singleton(PingIdentityAction::class);
        $this->app->singleton(CreateUserAction::class);
        $this->app->singleton(ShowUserAction::class);
        $this->app->singleton(ListUsersAction::class);
        $this->app->singleton(UpdateUserAction::class);
        $this->app->singleton(DeleteUserAction::class);
        $this->app->singleton(ResolveUserAction::class);

        $this->mergeModuleConfigs();
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Api/routes.php');

        if ($this->app->runningInConsole()) {
            $this->loadMigrations();
        }

        $this->configureJwtGuard();
    }

    /**
     * Merge Identity module configs (jwt.php, identity.php) into application config.
     */
    private function mergeModuleConfigs(): void
    {
        $configPath = dirname(__DIR__).'/Config';

        // Merge identity config
        $identityConfigPath = $configPath.'/identity.php';

        if (File::exists($identityConfigPath)) {
            /** @var array<string, mixed> $identityConfig */
            $identityConfig = require $identityConfigPath;

            foreach ($identityConfig as $key => $value) {
                Config::set("modules.identity.{$key}", $value);
            }
        }

        // Merge JWT config — placed at root 'jwt' key for tymon/jwt-auth compatibility
        $jwtConfigPath = $configPath.'/jwt.php';

        if (File::exists($jwtConfigPath)) {
            /** @var array<string, mixed> $jwtConfig */
            $jwtConfig = require $jwtConfigPath;

            // Only set if not already configured (allow env override)
            foreach ($jwtConfig as $key => $value) {
                Config::set("jwt.{$key}", $value);
            }
        }
    }

    /**
     * Register the JWT auth guard for the Identity module.
     */
    private function configureJwtGuard(): void
    {
        $guardName = Config::get('modules.identity.auth_guard', 'api');

        // Register JWT guard only if not already set
        $existingGuard = Config::get("auth.guards.{$guardName}");

        if ($existingGuard === null) {
            Config::set("auth.guards.{$guardName}", [
                'driver' => 'jwt',
                'provider' => 'users',
                'hash' => false,
            ]);
        }

        // Register user provider for JWT
        $existingProvider = Config::get('auth.providers.users');

        if ($existingProvider === null) {
            Config::set('auth.providers.users', [
                'driver' => 'eloquent',
                'model' => Config::get(
                    'modules.identity.user_model',
                    'App\\Modules\\Identity\\Domain\\Models\\User',
                ),
            ]);
        }
    }

    /**
     * Register module database migrations.
     */
    private function loadMigrations(): void
    {
        $migrationsPath = dirname(__DIR__).'/Database/Migrations';

        if (File::isDirectory($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }
}
