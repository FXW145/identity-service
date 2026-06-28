<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $role
 * @property int $jwt_version
 */
final class User extends Model
{
    use SoftDeletes;

    protected $table = 'users';

    protected $attributes = [
        'role' => 'user',
        'jwt_version' => 1,
        'locale' => 'en',
        'is_suspended' => false,
        'is_banned' => false,
        'two_factor_enabled' => false,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'locale',
        'avatar_path',
        'bio',
        'website',
        'location',
        'notification_settings',
        'chat_settings',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_enabled',
        'two_factor_confirmed_at',
        'email_verified_at',
        'jwt_version',
        'is_suspended',
        'is_banned',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'two_factor_confirmed_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'is_suspended' => 'boolean',
        'is_banned' => 'boolean',
        'jwt_version' => 'integer',
        'notification_settings' => 'array',
        'chat_settings' => 'array',
        'last_login_at' => 'datetime',
    ];
}
