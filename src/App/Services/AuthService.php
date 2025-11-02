<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;
use App\Support\Config;

final class AuthService
{
    private UserRepository $users;
    private int $maxFailedAttempts;
    private int $lockMinutes;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->maxFailedAttempts = (int) Config::get('auth.max_failed_attempts', 5);
        $this->lockMinutes = (int) Config::get('auth.lock_minutes', 15);
    }

    public function attemptLogin(string $email, string $password): AuthResult
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            // Gracefully fail without revealing the account does not exist.
            return AuthResult::failed('账号或密码错误。');
        }

        if ($user['locked_until'] !== null) {
            $lockedUntil = (int) $user['locked_until'];
            if ($lockedUntil > time()) {
                return AuthResult::locked($lockedUntil);
            }

            // Lock expired, clear it before proceeding.
            $this->users->clearLockIfExpired((int) $user['id']);
            $user['failed_attempts'] = 0;
            $user['locked_until'] = null;
        }

        if (!password_verify($password, $user['password_hash'])) {
            $result = $this->users->incrementFailedAttempts((int) $user['id'], $this->maxFailedAttempts, $this->lockMinutes);

            if ($result['locked_until'] !== null) {
                return AuthResult::locked((int) $result['locked_until']);
            }

            return AuthResult::failed('账号或密码错误。');
        }

        $this->users->resetFailedAttempts((int) $user['id']);

        return AuthResult::success((int) $user['id']);
    }
}
