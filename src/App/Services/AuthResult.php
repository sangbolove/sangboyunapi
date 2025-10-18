<?php

declare(strict_types=1);

namespace App\Services;

final class AuthResult
{
    public function __construct(
        private bool $success,
        private ?int $userId = null,
        private ?string $message = null,
        private ?int $lockedUntil = null
    ) {
    }

    public static function success(int $userId): self
    {
        return new self(true, $userId);
    }

    public static function failed(string $message): self
    {
        return new self(false, null, $message);
    }

    public static function locked(int $lockedUntil): self
    {
        $message = sprintf('账户已锁定，解锁时间：%s。', date('Y-m-d H:i:s', $lockedUntil));

        return new self(false, null, $message, $lockedUntil);
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getLockedUntil(): ?int
    {
        return $this->lockedUntil;
    }
}
