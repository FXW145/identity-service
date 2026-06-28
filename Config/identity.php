<?php

declare(strict_types=1);

/**
 * Identity Module Configuration
 *
 * Controls the behavior of the Identity microservice — authentication,
 * authorization, user management, and JWT token lifecycle.
 */
return [
    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    */
    'user_model' => env('IDENTITY_USER_MODEL', 'App\\Modules\\Identity\\Domain\\Models\\User'),

    /*
    |--------------------------------------------------------------------------
    | User Table
    |--------------------------------------------------------------------------
    */
    'user_table' => env('IDENTITY_USER_TABLE', 'users'),

    /*
    |--------------------------------------------------------------------------
    | Password Broker Table
    |--------------------------------------------------------------------------
    */
    'password_reset_table' => env('IDENTITY_PASSWORD_RESET_TABLE', 'password_reset_tokens'),

    /*
    |--------------------------------------------------------------------------
    | Refresh Token Table
    |--------------------------------------------------------------------------
    */
    'refresh_token_table' => env('IDENTITY_REFRESH_TOKEN_TABLE', 'refresh_tokens'),

    /*
    |--------------------------------------------------------------------------
    | Auth Guard
    |--------------------------------------------------------------------------
    |
    | The auth guard name registered by this module for JWT-based authentication.
    |
    */
    'auth_guard' => env('IDENTITY_AUTH_GUARD', 'api'),

    /*
    |--------------------------------------------------------------------------
    | Registration
    |--------------------------------------------------------------------------
    */
    'registration' => [
        'enabled' => env('IDENTITY_REGISTRATION_ENABLED', true),
        'require_email_verification' => env('IDENTITY_REQUIRE_EMAIL_VERIFICATION', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Login
    |--------------------------------------------------------------------------
    */
    'login' => [
        'max_attempts' => (int) env('IDENTITY_LOGIN_MAX_ATTEMPTS', 5),
        'decay_minutes' => (int) env('IDENTITY_LOGIN_DECAY_MINUTES', 1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Two-Factor Authentication
    |--------------------------------------------------------------------------
    */
    'two_factor' => [
        'enabled' => env('IDENTITY_2FA_ENABLED', true),
        'issuer' => env('IDENTITY_2FA_ISSUER', 'Microservice'),
        'window' => (int) env('IDENTITY_2FA_WINDOW', 1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    */
    'rate_limiting' => [
        'login' => [
            'max_attempts' => (int) env('IDENTITY_RATE_LIMIT_LOGIN', 5),
            'decay_minutes' => (int) env('IDENTITY_RATE_LIMIT_LOGIN_DECAY', 1),
        ],
        'register' => [
            'max_attempts' => (int) env('IDENTITY_RATE_LIMIT_REGISTER', 3),
            'decay_minutes' => (int) env('IDENTITY_RATE_LIMIT_REGISTER_DECAY', 60),
        ],
        'forgot_password' => [
            'max_attempts' => (int) env('IDENTITY_RATE_LIMIT_FORGOT_PASSWORD', 3),
            'decay_minutes' => (int) env('IDENTITY_RATE_LIMIT_FORGOT_PASSWORD_DECAY', 60),
        ],
        'verify_email' => [
            'max_attempts' => (int) env('IDENTITY_RATE_LIMIT_VERIFY_EMAIL', 5),
            'decay_minutes' => (int) env('IDENTITY_RATE_LIMIT_VERIFY_EMAIL_DECAY', 15),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Policy
    |--------------------------------------------------------------------------
    */
    'password' => [
        'min_length' => (int) env('IDENTITY_PASSWORD_MIN_LENGTH', 8),
        'require_mixed_case' => env('IDENTITY_PASSWORD_MIXED_CASE', true),
        'require_numbers' => env('IDENTITY_PASSWORD_NUMBERS', true),
        'require_symbols' => env('IDENTITY_PASSWORD_SYMBOLS', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logout Everywhere
    |--------------------------------------------------------------------------
    |
    | When a user logs out everywhere, the jwt_version column in the users
    | table is incremented. Any JWT token with an older jwt_version claim
    | is rejected. This provides instant global session invalidation.
    |
    */
    'jwt_version_enabled' => env('IDENTITY_JWT_VERSION_ENABLED', true),
];
