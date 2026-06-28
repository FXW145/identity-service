<?php

declare(strict_types=1);

/**
 * JWT (JSON Web Token) Configuration
 *
 * Used by the Identity module for authentication tokens.
 * Based on tymon/jwt-auth with microservice-specific defaults.
 */
return [
    /*
    |--------------------------------------------------------------------------
    | JWT Secret
    |--------------------------------------------------------------------------
    |
    | The signing key used to create and verify JWT tokens. In production,
    | this is loaded from a file for security (never hardcoded in env).
    | For local development, falls back to APP_KEY.
    |
    */
    'secret' => env('JWT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | JWT Signing Keys
    |--------------------------------------------------------------------------
    |
    | Paths to the asymmetric key pair. When both are present, RS256 is used
    | instead of the symmetric HS256 algorithm.
    |
    */
    'keys' => [
        'public' => env('JWT_PUBLIC_KEY'),
        'private' => env('JWT_PRIVATE_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Key Passphrase
    |--------------------------------------------------------------------------
    |
    | Passphrase for the private key, if one was set during generation.
    |
    */
    'passphrase' => env('JWT_PASSPHRASE'),

    /*
    |--------------------------------------------------------------------------
    | Token TTL (Time to Live)
    |--------------------------------------------------------------------------
    |
    | Access token lifetime in minutes. Default 15 minutes for microservice
    | security best practice — short-lived tokens reduce blast radius.
    |
    */
    'ttl' => (int) env('JWT_TTL', 15),

    /*
    |--------------------------------------------------------------------------
    | Refresh Token TTL
    |--------------------------------------------------------------------------
    |
    | Refresh token lifetime in minutes. Default 14 days. Refresh tokens
    | can be revoked individually or by incrementing jwt_version on the user.
    |
    */
    'refresh_ttl' => (int) env('JWT_REFRESH_TTL', 20160), // 14 days

    /*
    |--------------------------------------------------------------------------
    | Hashing Algorithm
    |--------------------------------------------------------------------------
    |
    | Algorithm for token signature. Options: HS256, HS384, HS512, RS256,
    | RS384, RS512, ES256, ES384, ES512. RS256 (asymmetric) is preferred
    | for microservices so other services can verify tokens without the secret.
    |
    */
    'algo' => env('JWT_ALGO', 'RS256'),

    /*
    |--------------------------------------------------------------------------
    | Required Claims
    |--------------------------------------------------------------------------
    |
    | Claims that must exist in any token. Standard JWT registered claims
    | plus custom claims for microservice authorization.
    |
    */
    'required_claims' => [
        'iss',
        'iat',
        'exp',
        'nbf',
        'sub',
        'jti',
    ],

    /*
    |--------------------------------------------------------------------------
    | Persistent Claims
    |--------------------------------------------------------------------------
    |
    | Claims that persist across token refreshes (not regenerated).
    |
    */
    'persistent_claims' => [
        // 'foo', 'bar'
    ],

    /*
    |--------------------------------------------------------------------------
    | Lock Subject
    |--------------------------------------------------------------------------
    |
    | When true, the 'sub' claim is locked to the authenticated user's
    | identifier and cannot be overridden.
    |
    */
    'lock_subject' => true,

    /*
    |--------------------------------------------------------------------------
    | Leeway
    |--------------------------------------------------------------------------
    |
    | Clock skew tolerance in seconds. Useful when microservices run on
    | machines with slightly desynchronized clocks.
    |
    */
    'leeway' => (int) env('JWT_LEEWAY', 30),

    /*
    |--------------------------------------------------------------------------
    | Blacklist
    |--------------------------------------------------------------------------
    |
    | Enable token blacklisting. When enabled, invalidated tokens are stored
    | so they cannot be replayed even before their natural expiry.
    |
    */
    'blacklist_enabled' => env('JWT_BLACKLIST_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Blacklist Grace Period
    |--------------------------------------------------------------------------
    |
    | Seconds a token can still be used after being blacklisted. Set to 0
    | for strict enforcement. Non-zero values reduce race conditions in
    | concurrent requests.
    |
    */
    'blacklist_grace_period' => (int) env('JWT_BLACKLIST_GRACE_PERIOD', 5),

    /*
    |--------------------------------------------------------------------------
    | Blacklist Storage
    |--------------------------------------------------------------------------
    |
    | Driver for storing blacklisted tokens. 'database' stores revocation
    | records in a table; 'file' uses the local filesystem.
    |
    */
    'blacklist_storage' => env('JWT_BLACKLIST_STORAGE', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Decryption Cookies
    |--------------------------------------------------------------------------
    |
    | Cookie-based token support (optional — not recommended for microservices).
    |
    */
    'decrypt_cookies' => false,

    /*
    |--------------------------------------------------------------------------
    | Providers
    |--------------------------------------------------------------------------
    |
    | Map the JWT user provider and auth implementation.
    |
    */
    'providers' => [
        'user' => 'Tymon\JWTAuth\Providers\User\EloquentUserAdapter',
        'auth' => 'Tymon\JWTAuth\Providers\Auth\IlluminateAuthAdapter',
        'storage' => 'Tymon\JWTAuth\Providers\Storage\IlluminateCacheAdapter',
    ],

    /*
    |--------------------------------------------------------------------------
    | Show Error Cause
    |--------------------------------------------------------------------------
    |
    | Include the root cause of JWT errors in the response. Turn off in
    | production to avoid leaking internal implementation details.
    |
    */
    'show_error_cause' => env('APP_DEBUG', false),
];
