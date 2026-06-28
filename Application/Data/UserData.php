<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Data;

final readonly class UserData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $role,
        public ?string $locale,
        public ?string $bio,
        public bool $isSuspended,
        public bool $isBanned,
        public ?string $emailVerifiedAt,
        public ?string $lastLoginAt,
        public string $createdAt,
        public ?string $updatedAt = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            name: (string) $data['name'],
            email: (string) $data['email'],
            role: (string) ($data['role'] ?? 'user'),
            locale: isset($data['locale']) ? (string) $data['locale'] : null,
            bio: isset($data['bio']) ? (string) $data['bio'] : null,
            isSuspended: (bool) ($data['isSuspended'] ?? $data['is_suspended'] ?? false),
            isBanned: (bool) ($data['isBanned'] ?? $data['is_banned'] ?? false),
            emailVerifiedAt: isset($data['emailVerifiedAt'], $data['email_verified_at'])
                ? (string) ($data['emailVerifiedAt'] ?? $data['email_verified_at'])
                : null,
            lastLoginAt: isset($data['lastLoginAt'], $data['last_login_at'])
                ? (string) ($data['lastLoginAt'] ?? $data['last_login_at'])
                : null,
            createdAt: (string) ($data['createdAt'] ?? $data['created_at'] ?? ''),
            updatedAt: isset($data['updatedAt'], $data['updated_at'])
                ? (string) ($data['updatedAt'] ?? $data['updated_at'])
                : null,
        );
    }
}
