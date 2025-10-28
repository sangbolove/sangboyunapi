# A1 Composer PSR-4 Skeleton

A PHP 8.1 project skeleton configured with Composer, PSR-4 autoloading, and Slim 4 framework.

## Requirements

- PHP 8.1 or higher
- Composer

## Installation

1. Install dependencies:
```bash
composer install
```

2. Create environment file:
```bash
cp .env.example .env
```

## Running the Application

Start the PHP built-in server:

```bash
composer start
```

Or manually:

```bash
php -S localhost:8080 -t public public/index.php
```

Visit:
- `http://localhost:8080/` - Main endpoint
- `http://localhost:8080/health` - Health check endpoint

## Project Structure

```
.
├── bootstrap/
│   └── app.php          # Application bootstrap and DI container setup
├── public/
│   └── index.php        # Application entry point
├── src/
│   └── Application/
│       └── Services/    # Application services
├── vendor/              # Composer dependencies
├── .env.example         # Environment variables template
├── .gitignore          # Git ignore file
├── composer.json       # Composer configuration
└── README.md           # This file
```

## Dependencies

- **slim/slim** ^4.10 - Slim framework
- **slim/psr7** ^1.5 - PSR-7 implementation
- **php-di/php-di** ^7.0 - Dependency injection container
- **illuminate/database** ^10.0 - Eloquent ORM
- **vlucas/phpdotenv** ^5.6 - Environment configuration

## PSR-4 Autoloading

The project uses PSR-4 autoloading with the `App\` namespace mapped to the `src/` directory.

Example:
- `App\Application\Services\GreetingService` → `src/Application/Services/GreetingService.php`

## Development

Run Composer's dump-autoload after adding new classes:

```bash
composer dump-autoload
```
