<?php

declare(strict_types=1);

// Helper functions used across the application

if (!function_exists('value')) {
    function value($value) {
        return $value instanceof \Closure ? $value() : $value;
    }
}

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle !== '' && substr($haystack, 0, strlen($needle)) === $needle || ($needle === '' && true);
    }
}

if (!function_exists('env')) {
    /**
     * Retrieve an environment variable with optional default and common casts.
     * Supports: true/false, (true)/(false), null/(null), empty/(empty)
     */
    function env(string $key, $default = null)
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null) {
            return value($default);
        }

        $value = (string) $value;
        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'empty':
            case '(empty)':
                return '';
            case 'null':
            case '(null)':
                return null;
        }

        if (strlen($value) > 1 && ($value[0] === "'" || $value[0] === '"') && $value[0] === $value[strlen($value) - 1]) {
            $value = substr($value, 1, -1);
        }

        return $value;
    }
}

if (!function_exists('parse_simple_env_file')) {
    /**
     * Minimal .env parser to be used when vlucas/phpdotenv is not available.
     */
    function parse_simple_env_file(string $path): array
    {
        $vars = [];
        if (!is_file($path) || !is_readable($path)) {
            return $vars;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if ($trimmed === '' || $trimmed[0] === '#') {
                continue;
            }

            if (str_starts_with($line, 'export ')) {
                $line = substr($line, 7);
            }

            $len = strlen($line);
            $inSingle = false;
            $inDouble = false;
            $pos = null;
            for ($i = 0; $i < $len; $i++) {
                $ch = $line[$i];
                if ($ch === "'" && !$inDouble) {
                    $inSingle = !$inSingle;
                } elseif ($ch === '"' && !$inSingle) {
                    $inDouble = !$inDouble;
                } elseif ($ch === '=' && !$inSingle && !$inDouble) {
                    $pos = $i;
                    break;
                }
            }
            if ($pos === null) {
                continue;
            }

            $name = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));

            // Strip inline comments outside of quotes
            $inSingle = false;
            $inDouble = false;
            $result = '';
            $vlen = strlen($value);
            for ($i = 0; $i < $vlen; $i++) {
                $ch = $value[$i];
                if ($ch === "'" && !$inDouble) {
                    $inSingle = !$inSingle;
                    $result .= $ch;
                } elseif ($ch === '"' && !$inSingle) {
                    $inDouble = !$inDouble;
                    $result .= $ch;
                } elseif ($ch === '#' && !$inSingle && !$inDouble) {
                    break;
                } else {
                    $result .= $ch;
                }
            }
            $value = trim($result);

            if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
                $quote = $value[0];
                if ($value[strlen($value) - 1] === $quote) {
                    $value = substr($value, 1, -1);
                }
                if ($quote === '"') {
                    $value = str_replace(['\\n', '\\r', '\\t', '\\v', '\\e'], ["\n", "\r", "\t", "\v", "\e"], $value);
                }
            }

            $vars[$name] = $value;
        }

        return $vars;
    }
}
