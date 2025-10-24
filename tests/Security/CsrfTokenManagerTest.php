<?php

namespace Tests\Security;

use App\Security\CsrfTokenManager;
use PHPUnit\Framework\TestCase;
use Tests\Support\ArraySessionStore;

class CsrfTokenManagerTest extends TestCase
{
    private ArraySessionStore $session;
    private CsrfTokenManager $tokenManager;
    
    protected function setUp(): void
    {
        $this->session = new ArraySessionStore();
        $this->tokenManager = new CsrfTokenManager($this->session);
    }
    
    public function testGenerateTokenCreatesValidToken(): void
    {
        $token = $this->tokenManager->generateToken();
        
        $this->assertNotEmpty($token);
        $this->assertEquals(64, strlen($token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
    }
    
    public function testGenerateTokenStoresInSession(): void
    {
        $token = $this->tokenManager->generateToken();
        
        $this->assertTrue($this->session->has('_csrf_token'));
        $this->assertEquals($token, $this->session->get('_csrf_token'));
    }
    
    public function testGetTokenReturnsExistingToken(): void
    {
        $token1 = $this->tokenManager->generateToken();
        $token2 = $this->tokenManager->getToken();
        
        $this->assertEquals($token1, $token2);
    }
    
    public function testGetTokenGeneratesTokenIfNotExists(): void
    {
        $this->assertFalse($this->session->has('_csrf_token'));
        
        $token = $this->tokenManager->getToken();
        
        $this->assertNotEmpty($token);
        $this->assertTrue($this->session->has('_csrf_token'));
    }
    
    public function testValidateTokenReturnsTrueForValidToken(): void
    {
        $token = $this->tokenManager->generateToken();
        
        $this->assertTrue($this->tokenManager->validateToken($token));
    }
    
    public function testValidateTokenReturnsFalseForInvalidToken(): void
    {
        $this->tokenManager->generateToken();
        
        $this->assertFalse($this->tokenManager->validateToken('invalid_token'));
        $this->assertFalse($this->tokenManager->validateToken(''));
    }
    
    public function testValidateTokenReturnsFalseForNullToken(): void
    {
        $this->tokenManager->generateToken();
        
        $this->assertFalse($this->tokenManager->validateToken(null));
    }
    
    public function testValidateTokenReturnsFalseWhenNoTokenInSession(): void
    {
        $this->assertFalse($this->tokenManager->validateToken('any_token'));
    }
    
    public function testRegenerateTokenCreatesNewToken(): void
    {
        $token1 = $this->tokenManager->generateToken();
        $token2 = $this->tokenManager->regenerateToken();
        
        $this->assertNotEquals($token1, $token2);
        $this->assertEquals($token2, $this->tokenManager->getToken());
    }
}
