<?php

declare(strict_types=1);

namespace App\Services;

final class PasswordResetToken
{
    public function __construct(
        private int $id,
        private int $userId,
        private string $token,
        private int $expiresAt
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getExpiresAt(): int
    {
        return $this->expiresAt;
    }
}
