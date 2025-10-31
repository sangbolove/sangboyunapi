<?php

namespace App\Config;

class Config
{
    public static function load(?string $path = null): array
    {
        $default = [
            'database' => [
                'path' => realpath(__DIR__ . '/../../../data') !== false
                    ? realpath(__DIR__ . '/../../../data') . '/reminders.sqlite'
                    : __DIR__ . '/../../../data/reminders.sqlite',
            ],
            'notification' => [
                'from_email' => 'no-reply@example.com',
                'log_file' => realpath(__DIR__ . '/../../../data') !== false
                    ? realpath(__DIR__ . '/../../../data') . '/notifications.log'
                    : __DIR__ . '/../../../data/notifications.log',
            ],
            'domains' => [],
        ];

        $configFile = $path ?? __DIR__ . '/../../../config/config.php';
        $sampleFile = __DIR__ . '/../../../config/config.sample.php';

        $userConfig = [];
        if ($configFile && file_exists($configFile)) {
            $userConfig = require $configFile;
        } elseif (file_exists($sampleFile)) {
            $userConfig = require $sampleFile;
        }

        if (!is_array($userConfig)) {
            $userConfig = [];
        }

        return self::mergeRecursiveDistinct($default, $userConfig);
    }

    private static function mergeRecursiveDistinct(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key])) {
                $base[$key] = self::mergeRecursiveDistinct($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }
}
