<?php

declare(strict_types=1);

use App\Security\CsrfTokenManager;
use App\Support\ApplicationContext;

if (! function_exists('app')) {
    function app(string $key): mixed
    {
        return ApplicationContext::get($key);
    }
}

if (! function_exists('csrf_token')) {
    function csrf_token(): string
    {
        /** @var CsrfTokenManager|null $manager */
        $manager = ApplicationContext::get('csrf');

        if ($manager instanceof CsrfTokenManager) {
            return $manager->getToken();
        }

        throw new \RuntimeException('CSRF token manager is not available.');
    }
}

if (! function_exists('csrf_field')) {
    function csrf_field(string $fieldName = '_token'): string
    {
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8')
        );
    }
}
