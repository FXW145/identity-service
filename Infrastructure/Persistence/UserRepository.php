<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Persistence;

use App\Modules\Identity\Application\Data\UserData;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;

final class UserRepository
{
    public function create(array $data): UserData
    {
        $model = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'] ?? bcrypt('password'),
            'role' => $data['role'] ?? 'user',
            'locale' => $data['locale'] ?? 'en',
            'bio' => $data['bio'] ?? null,
        ]);

        return $this->toData($model);
    }

    public function find(int $id): ?UserData
    {
        $model = User::query()->find($id);

        return $model instanceof User ? $this->toData($model) : null;
    }

    /**
     * @return list<UserData>
     */
    public function listAll(int $limit = 20, int $offset = 0): array
    {
        $models = User::query()
            ->orderBy('id')
            ->limit(min($limit, 100))
            ->offset(max($offset, 0))
            ->get();

        return $models->map(fn (User $m): UserData => $this->toData($m))->all();
    }

    public function update(int $id, array $data): ?UserData
    {
        $model = User::query()->find($id);

        if (! $model instanceof User) {
            return null;
        }

        $allowed = ['name', 'email', 'role', 'locale', 'bio', 'is_suspended', 'is_banned'];

        $updates = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = $data[$field];
            }
        }

        if ($updates !== []) {
            $model->update($updates);
        }

        return $this->toData($model->fresh() ?? $model);
    }

    public function delete(int $id): bool
    {
        $model = User::query()->find($id);

        if (! $model instanceof User) {
            return false;
        }

        return (bool) $model->delete(); // soft-delete
    }

    public function exists(int $id): bool
    {
        return User::query()->where('id', $id)->exists();
    }

    /**
     * Resolve user for cross-module calls (internal use only).
     * Returns minimal safe fields — no password or private data.
     */
    public function resolve(int $id): ?array
    {
        $model = User::query()->find($id);

        if (! $model instanceof User) {
            return null;
        }

        return [
            'id' => (int) $model->getKey(),
            'name' => (string) $model->getAttribute('name'),
            'email' => (string) $model->getAttribute('email'),
            'role' => (string) $model->getAttribute('role'),
            'isBanned' => (bool) $model->getAttribute('is_banned'),
            'isSuspended' => (bool) $model->getAttribute('is_suspended'),
        ];
    }

    private function toData(User $model): UserData
    {
        return new UserData(
            id: (int) $model->getKey(),
            name: (string) $model->getAttribute('name'),
            email: (string) $model->getAttribute('email'),
            role: (string) $model->getAttribute('role'),
            locale: $model->getAttribute('locale') !== null ? (string) $model->getAttribute('locale') : null,
            bio: $model->getAttribute('bio') !== null ? (string) $model->getAttribute('bio') : null,
            isSuspended: (bool) $model->getAttribute('is_suspended'),
            isBanned: (bool) $model->getAttribute('is_banned'),
            emailVerifiedAt: $model->getAttribute('email_verified_at') !== null
                ? (string) $model->getAttribute('email_verified_at')
                : null,
            lastLoginAt: $model->getAttribute('last_login_at') !== null
                ? (string) $model->getAttribute('last_login_at')
                : null,
            createdAt: (string) ($model->getAttribute('created_at') ?? ''),
            updatedAt: $model->getAttribute('updated_at') !== null
                ? (string) $model->getAttribute('updated_at')
                : null,
        );
    }
}
