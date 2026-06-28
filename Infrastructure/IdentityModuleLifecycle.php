<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure;

use App\Contracts\Modules\ModuleLifecycle;
use App\Contracts\Modules\ModuleLifecycleContext;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;

final class IdentityModuleLifecycle implements ModuleLifecycle
{
    private const REQUIRED_TABLES = [
        'users',
        'password_reset_tokens',
        'refresh_tokens',
        'identity_email_verifications',
        'identity_permissions',
        'identity_roles',
        'identity_role_permission',
        'identity_user_role',
        'identity_user_follows',
        'sessions',
    ];

    private string $keyDir;

    private string $publicKeyPath;

    private string $privateKeyPath;

    public function __construct()
    {
        $this->keyDir = storage_path('jwt');
        $this->publicKeyPath = $this->keyDir.'/jwt-public.pem';
        $this->privateKeyPath = $this->keyDir.'/jwt-private.pem';
    }

    // ──────────────────────────────────────────────
    //  Lifecycle: install
    // ──────────────────────────────────────────────

    public function install(ModuleLifecycleContext $context): void
    {
        $this->log('install:start', $context);

        $this->mergeConfigs();
        $this->generateJwtKeys(force: false);
        $this->runMigrations($context);

        $this->log('install:complete', $context);
    }

    // ──────────────────────────────────────────────
    //  Lifecycle: update
    // ──────────────────────────────────────────────

    public function update(ModuleLifecycleContext $context): void
    {
        $this->log('update:start', $context);

        $this->mergeConfigs();
        $this->generateJwtKeys(force: false);
        $this->runMigrations($context);

        $this->log('update:complete', $context);
    }

    // ──────────────────────────────────────────────
    //  Lifecycle: enable
    // ──────────────────────────────────────────────

    public function enable(ModuleLifecycleContext $context): void
    {
        $this->log('enable:start', $context);

        $errors = $this->validatePreEnable();

        if ($errors !== []) {
            throw new \RuntimeException(
                'Identity module cannot be enabled. Issues found: '.implode('; ', $errors)
            );
        }

        $this->configureAuthGuard();

        $this->log('enable:complete', $context);
    }

    // ──────────────────────────────────────────────
    //  Lifecycle: disable
    // ──────────────────────────────────────────────

    public function disable(ModuleLifecycleContext $context): void
    {
        $this->log('disable', $context);
        // No-op: Identity is the core auth service. Other modules depend on
        // it for user authentication, permission checks, and token validation.
        // Disabling the module does not tear down its infrastructure.
    }

    // ──────────────────────────────────────────────
    //  Lifecycle: uninstall
    // ──────────────────────────────────────────────

    public function uninstall(ModuleLifecycleContext $context): void
    {
        $this->log('uninstall:start', $context);

        // Remove JWT key files if they were generated
        if (File::exists($this->publicKeyPath)) {
            File::delete($this->publicKeyPath);
            File::delete($this->privateKeyPath);

            // Remove directory if empty
            if (File::isDirectory($this->keyDir) && count(File::files($this->keyDir)) === 0) {
                File::deleteDirectory($this->keyDir);
            }
        }

        // Clean up cached config entries
        $this->removeMergedConfigs();

        $this->log('uninstall:complete', $context);
    }

    // ──────────────────────────────────────────────
    //  Lifecycle: verify
    // ──────────────────────────────────────────────

    public function verify(ModuleLifecycleContext $context): void
    {
        $this->log('verify:start', $context);

        $errors = [];
        $warnings = [];

        // 1. Check JWT keys (critical — module won't function without these)
        $keyErrors = $this->validateJwtKeys();
        if ($keyErrors !== []) {
            $errors = array_merge($errors, $keyErrors);
        }

        // 2. Check database tables (warning only — tables may be provisioned via external migrations)
        $tableErrors = $this->validateDatabaseTables();
        if ($tableErrors !== []) {
            $warnings = array_merge($warnings, $tableErrors);
        }

        // 3. Check auth guard configuration
        $guardErrors = $this->validateAuthGuard();
        if ($guardErrors !== []) {
            $errors = array_merge($errors, $guardErrors);
        }

        // Log warnings for missing tables (non-blocking)
        if ($warnings !== []) {
            $this->log('verify:warnings — '.implode('; ', $warnings), $context);
        }

        if ($errors !== []) {
            throw new \RuntimeException(
                'Identity module verification failed: '.implode('; ', $errors)
            );
        }

        $this->log('verify:complete', $context);
    }

    // ──────────────────────────────────────────────
    //  Config management
    // ──────────────────────────────────────────────

    /**
     * Merge Identity module configs into the application config.
     */
    private function mergeConfigs(): void
    {
        $moduleConfigPath = dirname(__DIR__).'/Config';

        // Merge identity config
        $identityConfig = require $moduleConfigPath.'/identity.php';

        foreach ($identityConfig as $key => $value) {
            Config::set("modules.identity.{$key}", $value);
        }

        // Merge JWT config — placed under the 'jwt' config key for tymon/jwt-auth compatibility
        $jwtConfig = require $moduleConfigPath.'/jwt.php';
        Config::set('jwt', $jwtConfig);
    }

    /**
     * Remove merged configs from the application config cache.
     */
    private function removeMergedConfigs(): void
    {
        // Config facade stores are ephemeral — just clear the keys
        // The next config cache rebuild will reflect the removal
        Config::offsetUnset('jwt');
    }

    // ──────────────────────────────────────────────
    //  JWT key management
    // ──────────────────────────────────────────────

    /**
     * Generate RS256 key pair if not already present.
     */
    private function generateJwtKeys(bool $force = false): void
    {
        if (! $force && File::exists($this->privateKeyPath) && File::exists($this->publicKeyPath)) {
            // Keys already exist; verify they are valid
            $keyContents = File::get($this->privateKeyPath);

            if (str_contains($keyContents, 'PRIVATE KEY')) {
                return; // Valid key pair already in place
            }
        }

        File::ensureDirectoryExists($this->keyDir, 0700);

        // Generate private key (RSA 4096-bit)
        $process = Process::run([
            'openssl', 'genpkey',
            '-algorithm', 'RSA',
            '-out', $this->privateKeyPath,
            '-pkeyopt', 'rsa_keygen_bits:4096',
        ]);

        if (! $process->successful()) {
            throw new \RuntimeException('Failed to generate JWT private key: '.$process->errorOutput());
        }

        chmod($this->privateKeyPath, 0600);

        // Extract public key from private key
        $process = Process::run([
            'openssl', 'rsa',
            '-pubout',
            '-in', $this->privateKeyPath,
            '-out', $this->publicKeyPath,
        ]);

        if (! $process->successful()) {
            throw new \RuntimeException('Failed to extract JWT public key: '.$process->errorOutput());
        }

        chmod($this->publicKeyPath, 0644);
    }

    /**
     * Validate that JWT keys exist and are properly formatted.
     *
     * @return list<string>
     */
    private function validateJwtKeys(): array
    {
        $errors = [];

        if (! File::exists($this->privateKeyPath)) {
            $errors[] = 'JWT private key not found at '.$this->privateKeyPath;
        } else {
            $contents = File::get($this->privateKeyPath);

            if (! str_contains($contents, 'PRIVATE KEY')) {
                $errors[] = 'JWT private key is not a valid PEM key';
            }
        }

        if (! File::exists($this->publicKeyPath)) {
            $errors[] = 'JWT public key not found at '.$this->publicKeyPath;
        } else {
            $contents = File::get($this->publicKeyPath);

            if (! str_contains($contents, 'PUBLIC KEY')) {
                $errors[] = 'JWT public key is not a valid PEM key';
            }
        }

        return $errors;
    }

    // ──────────────────────────────────────────────
    //  Database
    // ──────────────────────────────────────────────

    /**
     * Run Identity module database migrations.
     */
    private function runMigrations(ModuleLifecycleContext $context): void
    {
        $migrationsPath = dirname(__DIR__).'/Database/Migrations';

        if (! File::isDirectory($migrationsPath)) {
            return; // No migrations to run
        }

        $migrationFiles = File::files($migrationsPath);

        if ($migrationFiles === []) {
            return;
        }

        // Run migrations one at a time with error isolation
        foreach ($migrationFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            try {
                $migration = require $file->getPathname();

                if (is_object($migration) && method_exists($migration, 'up')) {
                    $migration->up();
                } elseif (is_callable($migration)) {
                    $migration();
                }
            } catch (\Throwable $e) {
                $this->log(
                    "migration_error: {$file->getFilename()} — {$e->getMessage()}",
                    $context,
                );
            }
        }
    }

    /**
     * Validate that all required Identity database tables exist.
     *
     * @return list<string>
     */
    private function validateDatabaseTables(): array
    {
        $errors = [];

        foreach (self::REQUIRED_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                $errors[] = "Table [{$table}] does not exist";
            }
        }

        return $errors;
    }

    // ──────────────────────────────────────────────
    //  Auth guard
    // ──────────────────────────────────────────────

    /**
     * Register the JWT auth guard in the application config.
     */
    private function configureAuthGuard(): void
    {
        $guardName = Config::get('modules.identity.auth_guard', 'api');

        Config::set("auth.guards.{$guardName}", [
            'driver' => 'jwt',
            'provider' => 'users',
            'hash' => false,
        ]);

        Config::set('auth.providers.users', [
            'driver' => 'eloquent',
            'model' => Config::get('modules.identity.user_model', 'App\\Modules\\Identity\\Domain\\Models\\User'),
        ]);

        Config::set('auth.defaults.guard', $guardName);
    }

    /**
     * Validate the auth guard configuration.
     *
     * @return list<string>
     */
    private function validateAuthGuard(): array
    {
        $errors = [];
        $guardName = Config::get('modules.identity.auth_guard', 'api');

        $guards = Config::get('auth.guards', []);

        if (! isset($guards[$guardName])) {
            $errors[] = "Auth guard [{$guardName}] is not registered — run enable first";
        } elseif (($guards[$guardName]['driver'] ?? '') !== 'jwt') {
            $errors[] = "Auth guard [{$guardName}] does not use the JWT driver";
        }

        $providers = Config::get('auth.providers', []);

        if (! isset($providers['users'])) {
            $errors[] = 'Auth user provider [users] is not registered';
        }

        return $errors;
    }

    /**
     * Full pre-enable validation (keys + tables + guard).
     *
     * @return list<string>
     */
    private function validatePreEnable(): array
    {
        $errors = [];

        if (! File::exists($this->privateKeyPath) || ! File::exists($this->publicKeyPath)) {
            $errors[] = 'JWT keys missing — run install first to generate them';
        }

        // Check for at least the users table (non-blocking for other tables)
        if (! Schema::hasTable('users')) {
            $errors[] = 'Users table does not exist — run install first to run migrations';
        }

        return $errors;
    }

    // ──────────────────────────────────────────────
    //  Diagnostic logging
    // ──────────────────────────────────────────────

    private function log(string $stage, ModuleLifecycleContext $context): void
    {
        $dir = storage_path('framework/testing');

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents(
            $dir.'/lifecycle-identity.txt',
            json_encode([
                'stage' => $stage,
                'module' => $context->module,
                'requestId' => $context->requestId,
                'timestamp' => now()->toIso8601String(),
            ], JSON_THROW_ON_ERROR)."\n",
            FILE_APPEND | LOCK_EX,
        );
    }
}
