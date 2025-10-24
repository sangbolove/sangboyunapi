<?php

use App\Security\CsrfTokenManager;
use App\Session\PhpSessionStore;

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        static $manager;
        
        if (!$manager instanceof CsrfTokenManager) {
            $manager = new CsrfTokenManager(new PhpSessionStore());
        }
        
        return $manager->getToken() ?? '';
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        $token = csrf_token();
        return sprintf('<input type="hidden" name="_token" value="%s">', htmlspecialchars($token, ENT_QUOTES, 'UTF-8'));
    }
}
