<?php

declare(strict_types=1);

namespace App\Security;

use App\Support\Session;

class CsrfTokenManager
{
    private Session $session;

    private string $sessionKey;

    public function __construct(Session $session, string $sessionKey = '_csrf_token')
    {
        $this->session = $session;
        $this->sessionKey = $sessionKey;
    }

    public function getToken(): string
    {
        if (! $this->session->has($this->sessionKey)) {
            return $this->regenerateToken();
        }

        $token = $this->session->get($this->sessionKey);
        if (! is_string($token) || $token === '') {
            return $this->regenerateToken();
        }

        return $token;
    }

    public function regenerateToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set($this->sessionKey, $token);

        return $token;
    }

    public function validateToken(?string $token): bool
    {
        if ($token === null) {
            return false;
        }

        $storedToken = $this->getToken();

        return hash_equals($storedToken, $token);
    }
}
