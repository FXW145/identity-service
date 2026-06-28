<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Enable foreign key support in SQLite
        if (config('database.default') === 'sqlite') {
            Schema::getConnection()->statement('PRAGMA foreign_keys = ON');
        }

        // --------------------------------------------------
        // 1. users — the canonical user table
        // --------------------------------------------------
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->string('role')->default('user');
                $table->string('locale', 5)->default('en');
                $table->string('avatar_path')->nullable();
                $table->text('bio')->nullable();
                $table->string('website')->nullable();
                $table->string('location')->nullable();
                $table->text('notification_settings')->nullable();
                $table->text('chat_settings')->nullable();
                $table->text('two_factor_secret')->nullable();
                $table->text('two_factor_recovery_codes')->nullable();
                $table->boolean('two_factor_enabled')->default(false);
                $table->timestamp('two_factor_confirmed_at')->nullable();
                $table->timestamp('email_verified_at')->nullable();
                $table->unsignedInteger('jwt_version')->default(1);
                $table->boolean('is_suspended')->default(false);
                $table->boolean('is_banned')->default(false);
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip', 45)->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->index('role');
                $table->index('is_banned');
                $table->index('last_login_at');
            });
        }

        // --------------------------------------------------
        // 2. password_reset_tokens — canonical Laravel
        // --------------------------------------------------
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table): void {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        // --------------------------------------------------
        // 3. sessions — canonical Laravel
        // --------------------------------------------------
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table): void {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        // --------------------------------------------------
        // 4. refresh_tokens — JWT refresh token rotation
        // --------------------------------------------------
        if (! Schema::hasTable('refresh_tokens')) {
            Schema::create('refresh_tokens', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('token_hash', 128)->unique();
                $table->timestamp('expires_at');
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('replaced_by')->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index('user_id');
                $table->index('expires_at');

                $table->foreign('replaced_by')
                    ->references('id')
                    ->on('refresh_tokens')
                    ->nullOnDelete();
            });
        }

        // --------------------------------------------------
        // 5. identity_roles — RBAC roles
        // --------------------------------------------------
        if (! Schema::hasTable('identity_roles')) {
            Schema::create('identity_roles', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('description')->nullable();
                $table->boolean('is_system')->default(false);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        // --------------------------------------------------
        // 6. identity_permissions — RBAC permissions
        // --------------------------------------------------
        if (! Schema::hasTable('identity_permissions')) {
            Schema::create('identity_permissions', function (Blueprint $table): void {
                $table->id();
                $table->string('module');
                $table->string('key')->unique();
                $table->string('name');
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        // --------------------------------------------------
        // 7. identity_role_permission — pivot
        // --------------------------------------------------
        if (! Schema::hasTable('identity_role_permission')) {
            Schema::create('identity_role_permission', function (Blueprint $table): void {
                $table->foreignId('role_id')->constrained('identity_roles')->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained('identity_permissions')->cascadeOnDelete();
                $table->timestamp('created_at')->nullable();

                $table->primary(['role_id', 'permission_id']);
            });
        }

        // --------------------------------------------------
        // 8. identity_user_role — user-to-role assignment
        // --------------------------------------------------
        if (! Schema::hasTable('identity_user_role')) {
            Schema::create('identity_user_role', function (Blueprint $table): void {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('role_id')->constrained('identity_roles')->cascadeOnDelete();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->primary(['user_id', 'role_id']);
            });
        }

        // --------------------------------------------------
        // 9. identity_user_follows — social follows
        // --------------------------------------------------
        if (! Schema::hasTable('identity_user_follows')) {
            Schema::create('identity_user_follows', function (Blueprint $table): void {
                $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('following_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('created_at')->nullable();

                $table->primary(['follower_id', 'following_id']);
            });
        }

        // --------------------------------------------------
        // 10. identity_email_verifications — audit log
        // --------------------------------------------------
        if (! Schema::hasTable('identity_email_verifications')) {
            Schema::create('identity_email_verifications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('old_email')->nullable();
                $table->string('new_email');
                $table->string('token_hash', 128);
                $table->string('type')->default('email_verification');
                $table->timestamp('verified_at')->nullable();
                $table->timestamp('expires_at');
                $table->timestamp('created_at')->nullable();

                $table->index('user_id');
                $table->index('token_hash');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_email_verifications');
        Schema::dropIfExists('identity_user_follows');
        Schema::dropIfExists('identity_user_role');
        Schema::dropIfExists('identity_role_permission');
        Schema::dropIfExists('identity_permissions');
        Schema::dropIfExists('identity_roles');
        Schema::dropIfExists('refresh_tokens');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
