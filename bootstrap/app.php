<?php

declare(strict_types=1);

// Application bootstrap: loads environment variables, reads config files,
// and builds a PHP-DI container with configuration entries.

$basePath = dirname(__DIR__);

$autoload = $basePath . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

require_once $basePath . '/src/helpers.php';

// Load environment variables
if (class_exists(\Dotenv\Dotenv::class)) {
    $dotenv = \Dotenv\Dotenv::createImmutable($basePath);
    // safeLoad won't throw if the .env file is missing
    $dotenv->safeLoad();
} else {
    // Fallback to a minimal loader if vlucas/phpdotenv is not installed yet
    $envFile = $basePath . '/.env';
    if (is_file($envFile)) {
        foreach (parse_simple_env_file($envFile) as $k => $v) {
            if (!array_key_exists($k, $_ENV) && !array_key_exists($k, $_SERVER)) {
                $_ENV[$k] = $v;
                $_SERVER[$k] = $v;
                putenv($k . '=' . $v);
            }
        }
    }
}

// Load configuration files
$config = [];
$configDir = $basePath . '/config';
if (is_dir($configDir)) {
    foreach (glob($configDir . '/*.php') as $file) {
        $key = basename($file, '.php');
        $config[$key] = require $file;
    }
}

// Build DI container
if (class_exists(\DI\ContainerBuilder::class)) {
    $builder = new \DI\ContainerBuilder();
    $definitions = [
        'config' => $config,
    ];

    foreach ($config as $key => $value) {
        $definitions["config.$key"] = $value;
    }

    $builder->addDefinitions($definitions);
    $container = $builder->build();
} else {
    // Lightweight key-value container for environments without php-di
    $container = new class($config) {
        private array $entries;
        public function __construct(array $config)
        {
            $this->entries = ['config' => $config];
            foreach ($config as $k => $v) {
                $this->entries["config.$k"] = $v;
            }
        }
        public function get(string $id)
        {
            if (!array_key_exists($id, $this->entries)) {
                throw new InvalidArgumentException("Entry not found: $id");
            }
            return $this->entries[$id];
        }
        public function has(string $id): bool
        {
            return array_key_exists($id, $this->entries);
        }
    };
}

return $container;
