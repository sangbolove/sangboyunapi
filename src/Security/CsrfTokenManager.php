<?php

namespace App\Security;

use App\Session\SessionStoreInterface;

class CsrfTokenManager
{
    private const TOKEN_NAME = '_csrf_token';
    private const TOKEN_LENGTH = 32;
    
    public function __construct(private SessionStoreInterface $session)
    {
    }
    
    public function generateToken(): string
    {
        $token = bin2hex(random_bytes(self::TOKEN_LENGTH));
        $this->session->set(self::TOKEN_NAME, $token);
        return $token;
    }
    
    public function getToken(): ?string
    {
        if (!$this->session->has(self::TOKEN_NAME)) {
            return $this->generateToken();
        }
        
        return $this->session->get(self::TOKEN_NAME);
    }
    
    public function validateToken(?string $token): bool
    {
        if ($token === null) {
            return false;
        }
        
        $sessionToken = $this->session->get(self::TOKEN_NAME);
        
        if ($sessionToken === null) {
            return false;
        }
        
        return hash_equals($sessionToken, $token);
    }
    
    public function regenerateToken(): string
    {
        return $this->generateToken();
    }
}
