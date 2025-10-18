<?php

declare(strict_types=1);

namespace App\Http\Middleware;

final class ForceHttpsPolicy
{
    private const WARNING_MESSAGE = 'Force HTTPS is disabled while APP_ENV is production; this may expose users to insecure transport.';

    /**
     * @var callable
     */
    private $envResolver;

    /**
     * @param callable|null $envResolver function(string $key): (string|null)
     */
    public function __construct(?callable $envResolver = null)
    {
        $this->envResolver = $envResolver ?? [$this, 'defaultEnvResolver'];
    }

    public function decide(): ForceHttpsDecision
    {
        $appEnv = $this->readEnv('APP_ENV') ?? 'production';
        $forceValue = $this->readEnv('FORCE_HTTPS');

        if ($forceValue !== null) {
            $force = $this->toBool($forceValue);
            $warn = $this->isProduction($appEnv) && !$force;

            return new ForceHttpsDecision($force, $warn, $warn ? self::WARNING_MESSAGE : '');
        }

        $forceByDefault = $this->isProduction($appEnv);

        return new ForceHttpsDecision($forceByDefault, false, '');
    }

    private function isProduction(string $appEnv): bool
    {
        return strtolower($appEnv) === 'production';
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            if (in_array($normalized, ['1', 'true', 'on', 'yes', 'force', 'enabled', 'enable'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'off', 'no', 'disable', 'disabled'], true)) {
                return false;
            }
        }

        $filtered = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($filtered !== null) {
            return $filtered;
        }

        return (bool) $value;
    }

    private function readEnv(string $key): ?string
    {
        $resolver = $this->envResolver;
        $value = $resolver($key);

        if ($value === false) {
            return null;
        }

        return $value !== null ? (string) $value : null;
    }

    private function defaultEnvResolver(string $key): ?string
    {
        if (array_key_exists($key, $_ENV)) {
            $value = $_ENV[$key];
            if ($value === false) {
                return null;
            }

            return is_scalar($value) ? (string) $value : null;
        }

        $value = getenv($key);
        if ($value === false) {
            return null;
        }

        return $value;
    }
}
